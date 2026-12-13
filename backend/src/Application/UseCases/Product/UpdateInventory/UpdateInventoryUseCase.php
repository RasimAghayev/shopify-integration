<?php

declare(strict_types=1);

namespace Src\Application\UseCases\Product\UpdateInventory;

use Src\Application\Contracts\CacheInterface;
use Src\Application\Contracts\EventDispatcherInterface;
use Src\Application\Contracts\LoggerInterface;
use Src\Application\Services\CacheKeyGenerator;
use Src\Domain\Product\Events\InventoryUpdated;
use Src\Domain\Product\Exceptions\ProductNotFoundException;
use Src\Domain\Product\Repositories\ProductRepositoryInterface;
use Src\Domain\Product\ValueObjects\Sku;

final readonly class UpdateInventoryUseCase
{
    public function __construct(
        private ProductRepositoryInterface $productRepository,
        private EventDispatcherInterface $eventDispatcher,
        private LoggerInterface $logger,
        private ?CacheInterface $cache = null,
        private ?CacheKeyGenerator $cacheKeyGenerator = null,
    ) {}

    public function execute(UpdateInventoryDTO $dto): void
    {
        $sku = new Sku($dto->sku);

        $this->logger->info('Updating inventory', [
            'sku' => $dto->sku,
            'quantity' => $dto->quantity,
            'reason' => $dto->reason,
        ]);

        $product = $this->productRepository->findBySku($sku);

        if ($product === null) {
            throw ProductNotFoundException::withSku($dto->sku);
        }

        $previousQuantity = $product->inventoryQuantity;

        $updatedProduct = $product->withInventoryQuantity($dto->quantity);

        $this->productRepository->save($updatedProduct);

        // Invalidate cached reads (list + detail) — best-effort, after save.
        try {
            if ($this->cache !== null && $this->cacheKeyGenerator !== null) {
                $this->cache->flushTags([$this->cacheKeyGenerator->getProductsTag()]);
                $this->cache->forget($this->cacheKeyGenerator->productBySkuKey($sku->value));

                if ($updatedProduct->shopifyId !== null) {
                    $this->cache->forget($this->cacheKeyGenerator->productByShopifyIdKey($updatedProduct->shopifyId));
                }

                if ($updatedProduct->id !== null) {
                    $this->cache->forget($this->cacheKeyGenerator->productByIdKey($updatedProduct->id));
                }
            }
        } catch (\Throwable $cacheError) {
            $this->logger->error('Inventory cache invalidation failed', [
                'sku' => $sku->value,
                'error' => $cacheError->getMessage(),
            ]);
        }

        $this->eventDispatcher->dispatch(new InventoryUpdated(
            sku: $sku,
            previousQuantity: $previousQuantity,
            newQuantity: $dto->quantity,
            reason: $dto->reason,
        ));

        $this->logger->info('Inventory updated successfully', [
            'sku' => $dto->sku,
            'previous_quantity' => $previousQuantity,
            'new_quantity' => $dto->quantity,
        ]);
    }
}
