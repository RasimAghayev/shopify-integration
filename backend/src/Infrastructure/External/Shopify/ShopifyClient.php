<?php

declare(strict_types=1);

namespace Src\Infrastructure\External\Shopify;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Src\Application\Contracts\LoggerInterface;
use Src\Application\Contracts\ShopifyClientInterface;

final class ShopifyClient implements ShopifyClientInterface
{
    private const string MCP_ENDPOINT = 'https://discover.shopifyapps.com/global/mcp';

    private string $adminApiBaseUrl;

    private string $oauthEndpoint;

    public function __construct(
        private readonly string $shopDomain,
        private readonly string $accessToken,
        private readonly LoggerInterface $logger,
        private readonly string $apiVersion = '2026-01',
        private readonly string $clientId = '',
        private readonly string $clientSecret = '',
        private readonly string $savedCatalog = '',
    ) {
        $this->adminApiBaseUrl = "https://{$this->shopDomain}/admin/api/{$this->apiVersion}";
        $this->oauthEndpoint = "https://{$this->shopDomain}/admin/oauth/access_token";
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws \JsonException
     */
    public function getProduct(string $shopifyId): array
    {
        if ($this->canUseAdminApi()) {
            $result = $this->adminApiRequest('GET', 'products/'.rawurlencode($shopifyId).'.json');

            if (! isset($result['product'])) {
                throw new ShopifyApiException(
                    "Product not found with ID: {$shopifyId}",
                    404,
                );
            }

            return $result['product'];
        }

        // Fallback to MCP API (for global catalog browsing)
        $result = $this->mcpRequest('tools/call', [
            'name' => 'search_global_products',
            'query' => $shopifyId,
            'context' => '',
            'limit' => 1,
            'saved_catalog' => $this->savedCatalog,
        ]);

        $this->logger->debug('getProduct raw result', [
            'shopify_id' => $shopifyId,
            'result' => $result,
        ]);

        $products = $this->extractProductsFromMcpResponse($result);

        $this->logger->debug('getProduct extracted products', [
            'count' => count($products),
            'products' => $products,
        ]);

        if (empty($products)) {
            throw new ShopifyApiException(
                "Product not found with ID: {$shopifyId}",
                404,
            );
        }

        return $products[0];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProducts(int $page = 1, int $limit = 50): array
    {
        if ($this->canUseAdminApi()) {
            // Shopify REST pagination is cursor-based (Link header page_info),
            // not offset-based. Follow cursors until $limit items are
            // collected, the cursor is exhausted, or a safety cap is hit.
            // $page is honoured by slicing the collected stream (legacy
            // offset semantics) — prefer requesting a larger $limit.
            $products = [];
            $pageInfo = null;
            $maxPages = 40;

            for ($i = 0; $i < $maxPages; $i++) {
                $query = ['limit' => min(250, max(1, $limit))];
                if ($pageInfo !== null) {
                    $query['page_info'] = $pageInfo;
                }

                [$result, $headers] = $this->adminApiRequestRaw('GET', 'products.json', $query);
                $products = array_merge($products, $result['products'] ?? []);
                $pageInfo = $this->nextPageInfo($headers['Link'] ?? null);

                if ($pageInfo === null || count($products) >= $limit) {
                    break;
                }
            }

            $offset = max(0, $page - 1) * $limit;

            return array_slice($products, $offset, $limit);
        }

        // Fallback to MCP API
        $result = $this->mcpRequest('tools/call', [
            'name' => 'search_global_products',
            'query' => '',
            'context' => '',
            'limit' => $limit,
            'saved_catalog' => $this->savedCatalog,
        ]);

        return $this->extractProductsFromMcpResponse($result);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ConnectionException|\JsonException
     */
    public function updateProduct(string $shopifyId, array $data): array
    {
        if ($this->canUseAdminApi()) {
            $result = $this->adminApiRequest('PUT', 'products/'.rawurlencode($shopifyId).'.json', [
                'product' => $data,
            ]);

            return $result['product'] ?? [];
        }

        // MCP API is read-only for the global catalog — fail loudly instead
        // of pretending the update happened.
        throw new ShopifyApiException('updateProduct is not supported via the MCP API', 400);
    }

    /**
     * @throws ConnectionException
     */
    public function getProductsCount(): int
    {
        if ($this->canUseAdminApi()) {
            $result = $this->adminApiRequest('GET', 'products/count.json');

            return $result['count'] ?? 0;
        }

        $products = $this->getProducts(1, 250);

        return count($products);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     */
    public function updateInventory(string $inventoryItemId, int $quantity): array
    {
        if ($this->canUseAdminApi()) {
            // First get the inventory level to find location_id
            $inventoryLevels = $this->adminApiRequest('GET', 'inventory_levels.json', [
                'inventory_item_ids' => $inventoryItemId,
            ]);

            if (empty($inventoryLevels['inventory_levels'])) {
                throw new ShopifyApiException(
                    "No inventory levels found for inventory item {$inventoryItemId}",
                    404,
                );
            }

            $locationId = $inventoryLevels['inventory_levels'][0]['location_id'];

            $result = $this->adminApiRequest('POST', 'inventory_levels/set.json', [
                'location_id' => $locationId,
                'inventory_item_id' => $inventoryItemId,
                'available' => $quantity,
            ]);

            return $result['inventory_level'] ?? [];
        }

        // MCP API doesn't support inventory updates — fail loudly.
        throw new ShopifyApiException('updateInventory is not supported via the MCP API', 400);
    }

    /**
     * Check if we have a static access token (shpat_*)
     */
    private function hasStaticToken(): bool
    {
        return ! empty($this->accessToken)
            && $this->accessToken !== 'your-access-token'
            && str_starts_with($this->accessToken, 'shpat_');
    }

    /**
     * Check if we can use OAuth client credentials
     */
    private function canUseOAuth(): bool
    {
        return ! empty($this->clientId)
            && ! empty($this->clientSecret)
            && $this->clientId !== 'your-api-key'
            && $this->clientSecret !== 'your-api-secret';
    }

    /**
     * Get access token - either static or via OAuth
     *
     * @throws ConnectionException
     */
    private function getAccessToken(): string
    {
        // If we have a static token, use it
        if ($this->hasStaticToken()) {
            return $this->accessToken;
        }

        // Otherwise try OAuth client credentials flow
        if ($this->canUseOAuth()) {
            return $this->getOAuthToken();
        }

        throw new ShopifyApiException(
            'No valid Shopify credentials configured. Provide either SHOPIFY_ACCESS_TOKEN (shpat_*) or SHOPIFY_API_KEY + SHOPIFY_API_SECRET.',
            401,
        );
    }

    /**
     * @throws ConnectionException
     */
    private function getOAuthToken(): string
    {
        $cacheKey = "shopify_oauth_token_{$this->shopDomain}";

        if ($token = Cache::get($cacheKey)) {
            $this->logger->debug('Using cached OAuth token');

            return $token;
        }

        $this->logger->debug('Requesting new OAuth token', [
            'endpoint' => $this->oauthEndpoint,
            'client_id' => $this->clientId,
        ]);

        // Use form-urlencoded as per Shopify docs
        $response = $this->http()->asForm()->post($this->oauthEndpoint, [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if ($response->failed()) {
            $body = $response->body();

            // Check for common OAuth errors
            if (str_contains($body, 'app_not_installed')) {
                $this->logger->error('OAuth failed: App not installed on store', [
                    'shop_domain' => $this->shopDomain,
                ]);

                throw new ShopifyApiException(
                    'Shopify app is not installed on this store. Please use Admin API access token (shpat_*) from a Custom App instead. '.
                    'Go to Shopify Admin → Settings → Apps → Develop apps → Create app → Install → Get Admin API access token.',
                    401,
                );
            }

            $this->logger->error('OAuth token request failed', [
                'status' => $response->status(),
                'body' => $body,
            ]);

            // Body is logged above; keep it out of the exception message.
            throw new ShopifyApiException(
                'Failed to obtain OAuth token',
                $response->status(),
            );
        }

        $data = $response->json();
        if (! is_array($data) || empty($data['access_token']) || ! is_string($data['access_token'])) {
            throw new ShopifyApiException('Malformed OAuth token response from Shopify', 502);
        }
        $token = $data['access_token'];
        $expiresIn = $data['expires_in'] ?? 3600; // Default 1 hour

        // Cache for expires_in - 60 seconds (safety margin)
        $cacheMinutes = max(1, (int) (($expiresIn - 60) / 60));
        Cache::put($cacheKey, $token, now()->addMinutes($cacheMinutes));

        $this->logger->debug('OAuth token obtained and cached', [
            'expires_in' => $expiresIn,
            'cache_minutes' => $cacheMinutes,
        ]);

        return $token;
    }

    /**
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     * @throws \JsonException
     */
    private function mcpRequest(string $method, array $arguments = []): array
    {
        if (! $this->canUseOAuth()) {
            throw new ShopifyApiException(
                'Shopify MCP API requires configured OAuth credentials (SHOPIFY_API_KEY + SHOPIFY_API_SECRET)',
                401,
            );
        }

        $token = $this->getOAuthToken();

        $this->logger->debug('Shopify MCP request', [
            'method' => $method,
            'arguments' => $arguments,
        ]);

        $response = $this->http()->withHeaders([
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$token}",
        ])->post(self::MCP_ENDPOINT, [
            'jsonrpc' => '2.0',
            'method' => $method,
            'id' => 1,
            'params' => [
                'name' => $arguments['name'] ?? $method,
                'arguments' => $arguments,
            ],
        ]);

        if ($response->failed()) {
            $this->logger->error('Shopify MCP error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            throw new ShopifyApiException(
                "Shopify MCP API returned error: {$response->status()}",
                $response->status(),
            );
        }

        $result = $response->json();

        $this->logger->debug('Shopify MCP response', [
            'result' => $result,
        ]);

        if (! is_array($result)) {
            throw new ShopifyApiException('Malformed MCP response from Shopify', 502);
        }

        if (isset($result['error'])) {
            throw new ShopifyApiException('Shopify MCP error', 400);
        }

        $unwrapped = $result['result'] ?? $result;

        return is_array($unwrapped) ? $unwrapped : [];
    }

    /**
     * HTTP client factory: bounded timeouts and retries only on transient
     * failures (connection errors, 429, 5xx). Callers still inspect the
     * final response for non-retryable statuses.
     */
    private function http(): PendingRequest
    {
        return Http::timeout(10)
            ->connectTimeout(3)
            ->retry(3, 200, function (\Throwable $exception): bool {
                // Connection failures (no response) are transient; HTTP
                // failures only retry on 429/5xx.
                $status = $exception instanceof RequestException
                    ? $exception->response->status()
                    : null;

                return $status === null || $status === 429 || $status >= 500;
            }, throw: false);
    }

    /**
     * Extract the cursor for the next page from a Shopify Link header.
     *
     * @param  array<int, string>|string|null  $linkHeader
     */
    private function nextPageInfo(array|string|null $linkHeader): ?string
    {
        if ($linkHeader === null) {
            return null;
        }

        $link = is_array($linkHeader) ? implode(', ', $linkHeader) : $linkHeader;

        if (preg_match('/<[^>]*[?&]page_info=([^>&"]+)[^>]*>;\s*rel="next"/', $link, $matches) === 1) {
            return urldecode($matches[1]);
        }

        return null;
    }

    /**
     * Make Admin REST API request
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ConnectionException
     */
    private function adminApiRequest(string $method, string $endpoint, array $data = []): array
    {
        [$result] = $this->adminApiRequestRaw($method, $endpoint, $data);

        return $result;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     *
     * @throws ConnectionException
     */
    private function adminApiRequestRaw(string $method, string $endpoint, array $data = []): array
    {
        $url = "{$this->adminApiBaseUrl}/{$endpoint}";
        $token = $this->getAccessToken();

        $this->logger->debug('Shopify Admin API request', [
            'method' => $method,
            'url' => $url,
            'data' => $data,
        ]);

        $request = $this->http()->withHeaders([
            'Content-Type' => 'application/json',
            'X-Shopify-Access-Token' => $token,
        ]);

        try {
            $response = match (strtoupper($method)) {
                'GET' => $request->get($url, $data),
                'POST' => $request->post($url, $data),
                'PUT' => $request->put($url, $data),
                'DELETE' => $request->delete($url),
                default => throw new ShopifyApiException("Unsupported HTTP method: {$method}", 400),
            };
        } catch (ConnectionException $e) {
            throw new ShopifyApiException('Shopify API unreachable', 502, $e);
        }

        if ($response->failed()) {
            $this->logger->error('Shopify Admin API error', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);

            // Status only in the exception — the body stays in server logs.
            throw new ShopifyApiException(
                "Shopify Admin API returned error: {$response->status()}",
                $response->status(),
            );
        }

        $result = $response->json();

        $this->logger->debug('Shopify Admin API response', [
            'result' => $result,
        ]);

        $headers = [];
        foreach ($response->headers() as $name => $values) {
            $headers[$name] = implode(', ', $values);
        }

        return [is_array($result) ? $result : [], $headers];
    }

    /**
     * Check if Admin API is available (via static token or OAuth)
     */
    private function canUseAdminApi(): bool
    {
        return $this->hasStaticToken() || $this->canUseOAuth();
    }

    /**
     * @param  array<array-key, mixed>  $result
     * @return array<int, array<string, mixed>>
     */
    private function extractProductsFromMcpResponse(array $result): array
    {
        $this->logger->debug('Extracting products from MCP response', [
            'result_type' => gettype($result),
            'is_list' => array_is_list($result),
        ]);

        $products = [];

        // MCP returns array of products directly or in 'content' wrapper
        $items = $result;
        if (isset($result['content']) && is_array($result['content'])) {
            $items = $result['content'];
        }

        // Check if it's a direct array of products
        if (! empty($items) && isset($items[0]['id'])) {
            foreach ($items as $item) {
                $product = $this->transformMcpProduct($item);
                if ($product) {
                    $products[] = $product;
                }
            }
        }

        $this->logger->debug('Extracted products', ['count' => count($products)]);

        return $products;
    }

    /**
     * Transform MCP product format to standard Shopify Admin API format
     *
     * @param  array<string, mixed>  $mcpProduct
     * @return array<string, mixed>|null
     */
    private function transformMcpProduct(array $mcpProduct): ?array
    {
        if (empty($mcpProduct['variants'])) {
            $this->logger->warning('MCP product has no variants', ['product_id' => $mcpProduct['id'] ?? 'unknown']);

            return null;
        }

        $firstVariant = $mcpProduct['variants'][0];

        // Extract numeric product ID from productId like "gid://shopify/Product/15348106133888"
        $shopifyProductId = null;
        if (isset($firstVariant['productId']) && preg_match('/Product\/(\d+)/', $firstVariant['productId'], $matches)) {
            $shopifyProductId = $matches[1];
        }

        // Build variants array in standard format. Variants without a real
        // SKU are skipped — never fabricate one that would later persist
        // as if it were the merchant's SKU.
        $variants = [];
        foreach ($mcpProduct['variants'] as $index => $variant) {
            if (empty($variant['sku'])) {
                continue;
            }

            $variantPrice = '0.00';
            if (isset($variant['price']['amount'])) {
                $variantPrice = number_format($variant['price']['amount'] / 100, 2, '.', '');
            }

            // Extract variant ID number
            $variantId = null;
            if (isset($variant['id']) && preg_match('/ProductVariant\/(\d+)/', $variant['id'], $matches)) {
                $variantId = $matches[1];
            }

            $variants[] = [
                'id' => $variantId ?? ($index + 1),
                'price' => $variantPrice,
                'sku' => $variant['sku'],
                'inventory_quantity' => $variant['inventory_quantity'] ?? 0,
                'title' => $variant['displayName'] ?? $mcpProduct['title'] ?? 'Default',
            ];
        }

        if ($variants === []) {
            $this->logger->warning('MCP product has no variants with SKUs', ['product_id' => $mcpProduct['id'] ?? 'unknown']);

            return null;
        }

        // Generate handle from title
        $handle = '';
        if (! empty($mcpProduct['title'])) {
            $handle = strtolower(preg_replace('/[^a-z0-9]+/', '-', strtolower($mcpProduct['title'])));
            $handle = trim($handle, '-');
        }

        return [
            'id' => $shopifyProductId,
            'title' => $mcpProduct['title'] ?? 'Untitled Product',
            'body_html' => $mcpProduct['description'] ?? '',
            'handle' => $handle,
            'status' => 'active',
            'variants' => $variants,
        ];
    }
}
