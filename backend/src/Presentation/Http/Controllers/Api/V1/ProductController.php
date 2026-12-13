<?php

declare(strict_types=1);

namespace Src\Presentation\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Src\Application\Contracts\CacheInterface;
use Src\Application\Services\CacheKeyGenerator;
use Src\Application\UseCases\Product\GetProductDetails\GetProductDetailsUseCase;
use Src\Application\UseCases\Product\GetProductDetails\GetProductDTO;
use Src\Domain\Product\Exceptions\ProductNotFoundException;
use Src\Domain\Product\Repositories\ProductRepositoryInterface;
use Src\Domain\Product\ValueObjects\Sku;
use Src\Presentation\Http\Resources\ProductCollection;
use Src\Presentation\Http\Resources\ProductResource;

final class ProductController extends Controller
{
    private const int CACHE_TTL = 300; // 5 minutes

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly GetProductDetailsUseCase $getProductUseCase,
        private readonly CacheInterface $cache,
        private readonly CacheKeyGenerator $cacheKeyGenerator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $page = (int) ($validated['page'] ?? 1);
        $perPage = (int) ($validated['per_page'] ?? 10);

        $cacheKey = $this->cacheKeyGenerator->productsListKey($page, $perPage);
        $tags = [$this->cacheKeyGenerator->getProductsTag()];

        $responseData = $this->cache->rememberWithTags(
            $tags,
            $cacheKey,
            self::CACHE_TTL,
            function () use ($page, $perPage) {
                $result = $this->productRepository->findAll($page, $perPage);
                $collection = new ProductCollection($result);

                return $collection->response()->getData(true);
            },
        );

        return response()->json($responseData);
    }

    public function show(string $sku): ProductResource|JsonResponse
    {
        try {
            $dto = GetProductDTO::fromSku($sku);
            $product = $this->getProductUseCase->execute($dto);

            return new ProductResource($product);

        } catch (ProductNotFoundException $e) {
            return response()->json([
                'error' => 'Product not found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    public function destroy(string $sku): JsonResponse
    {
        try {
            $skuVo = new Sku($sku);
            $this->productRepository->delete($skuVo);
            $this->invalidateProductCaches($skuVo);

            return response()->json([
                'message' => 'Product deleted successfully',
            ]);

        } catch (ProductNotFoundException $e) {
            return response()->json([
                'error' => 'Product not found',
                'message' => $e->getMessage(),
            ], 404);
        }
    }

    private function invalidateProductCaches(Sku $sku): void
    {
        try {
            $this->cache->forget($this->cacheKeyGenerator->productBySkuKey($sku->value));
            $this->cache->flushTags([$this->cacheKeyGenerator->getProductsTag()]);
        } catch (\Throwable) {
            // Cache invalidation is best-effort; TTL expiry is the backstop.
        }
    }
}
