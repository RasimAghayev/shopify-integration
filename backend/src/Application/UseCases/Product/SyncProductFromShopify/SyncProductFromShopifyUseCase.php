<?php

declare(strict_types=1);

namespace Src\Application\UseCases\Product\SyncProductFromShopify;

use Src\Application\Contracts\CacheInterface;
use Src\Application\Contracts\EventDispatcherInterface;
use Src\Application\Contracts\LoggerInterface;
use Src\Application\Contracts\ShopifyClientInterface;
use Src\Application\Services\CacheKeyGenerator;
use Src\Domain\Product\Entities\Product;
use Src\Domain\Product\Events\ProductSynced;
use Src\Domain\Product\Repositories\ProductRepositoryInterface;
use Throwable;

final readonly class SyncProductFromShopifyUseCase
{
    public function __construct(
        private ShopifyClientInterface $shopifyClient,
        private ProductRepositoryInterface $productRepository,
        private EventDispatcherInterface $eventDispatcher,
        private LoggerInterface $logger,
        private CacheInterface $cache,
        private CacheKeyGenerator $cacheKeyGenerator,
    ) {}

    public function execute(SyncProductDTO $dto): Product
    {
        $this->logger->info('Starting product sync', [
            'shopify_id' => $dto->shopifyId,
        ]);

        try {
            // Check if product exists and skip if not forcing update
            $existingProduct = $this->productRepository->findByShopifyId($dto->shopifyId);

            if ($existingProduct !== null && ! $dto->forceUpdate) {
                $this->logger->info('Product already exists, skipping sync', [
                    'shopify_id' => $dto->shopifyId,
                    'sku' => $existingProduct->sku->value,
                ]);

                return $existingProduct;
            }

            // Fetch product from Shopify
            $shopifyData = $this->shopifyClient->getProduct($dto->shopifyId);

            // Create or update product entity
            $product = Product::fromShopifyData($shopifyData);

            // If updating existing product, preserve the ID
            if ($existingProduct !== null) {
                $product = $this->mergeWithExisting($product, $existingProduct);
            }

            // Save to repository
            $savedProduct = $this->productRepository->save($product);

            $this->logger->info('Product synced successfully', [
                'shopify_id' => $dto->shopifyId,
                'sku' => $savedProduct->sku->value,
            ]);

            // Cache invalidation and events run after the save, outside the
            // failure mapping below: a throwing listener/cache must not turn
            // a successful sync into a reported failure.
            try {
                $this->invalidateProductCaches($savedProduct);
                $this->eventDispatcher->dispatch(new ProductSynced($savedProduct));
            } catch (Throwable $sideEffectError) {
                $this->logger->error('Post-sync side effects failed', [
                    'shopify_id' => $dto->shopifyId,
                    'sku' => $savedProduct->sku->value,
                    'error' => $sideEffectError->getMessage(),
                ]);
            }

            return $savedProduct;

        } catch (Throwable $e) {
            $this->logger->error('Product sync failed', [
                'shopify_id' => $dto->shopifyId,
                'error' => $e->getMessage(),
            ]);

            throw ProductSyncFailedException::fromShopifyError($dto->shopifyId, $e);
        }
    }

    private function mergeWithExisting(Product $newProduct, Product $existingProduct): Product
    {
        // Updated data, but preserve identity fields from the existing record.
        return Product::create(
            sku: $newProduct->sku,
            title: $newProduct->title,
            price: $newProduct->price,
            description: $newProduct->description,
            status: $newProduct->status,
            shopifyId: $newProduct->shopifyId,
            inventoryQuantity: $newProduct->inventoryQuantity,
            id: $existingProduct->id,
            variants: $newProduct->variants,
            createdAt: $existingProduct->createdAt,
        );
    }

    private function invalidateProductCaches(Product $product): void
    {
        $this->cache->flushTags([$this->cacheKeyGenerator->getProductsTag()]);
        $this->cache->forget($this->cacheKeyGenerator->productBySkuKey($product->sku->value));

        if ($product->shopifyId !== null) {
            $this->cache->forget($this->cacheKeyGenerator->productByShopifyIdKey($product->shopifyId));
        }

        if ($product->id !== null) {
            $this->cache->forget($this->cacheKeyGenerator->productByIdKey($product->id));
        }
    }
}
