<?php

declare(strict_types=1);

namespace Src\Infrastructure\Persistence\Repositories;

use Illuminate\Support\Facades\DB;
use Src\Domain\Product\Entities\Product;
use Src\Domain\Product\Entities\ProductVariant;
use Src\Domain\Product\Exceptions\ProductNotFoundException;
use Src\Domain\Product\Repositories\ProductRepositoryInterface;
use Src\Domain\Product\ValueObjects\Currency;
use Src\Domain\Product\ValueObjects\Price;
use Src\Domain\Product\ValueObjects\ProductStatus;
use Src\Domain\Product\ValueObjects\Sku;
use Src\Infrastructure\Persistence\Eloquent\ProductModel;
use Src\Infrastructure\Persistence\Eloquent\ProductVariantModel;

final class EloquentProductRepository implements ProductRepositoryInterface
{
    public function save(Product $product): Product
    {
        // Use shopify_id for matching if available, otherwise use sku
        $matchCriteria = $product->shopifyId !== null
            ? ['shopify_id' => $product->shopifyId]
            : ['sku' => $product->sku->value];

        return DB::transaction(function () use ($product, $matchCriteria): Product {
            // Include soft-deleted rows so re-syncing a previously deleted
            // product resurrects it instead of violating the unique indexes.
            $model = ProductModel::withTrashed()
                ->where($matchCriteria)
                ->first();

            if ($model === null) {
                $model = new ProductModel;
            }

            if ($model->trashed()) {
                $model->restore();
            }

            $model->fill([
                'sku' => $product->sku->value,
                'title' => $product->title,
                'description' => $product->description,
                'price' => $product->price->amount,
                'currency' => $product->price->currency->value,
                'status' => $product->status->value,
                'inventory_quantity' => $product->inventoryQuantity,
                'shopify_id' => $product->shopifyId,
            ]);
            $model->save();

            // Save variants
            $variantSkus = [];
            foreach ($product->variants as $variant) {
                $variantSkus[] = $variant->sku->value;

                ProductVariantModel::updateOrCreate(
                    [
                        'product_id' => $model->id,
                        'sku' => $variant->sku->value,
                    ],
                    [
                        'price' => $variant->price->amount,
                        'currency' => $variant->price->currency->value,
                        'inventory_quantity' => $variant->inventoryQuantity,
                        'shopify_variant_id' => $variant->shopifyVariantId,
                        'weight' => $variant->weight,
                        'weight_unit' => $variant->weightUnit,
                    ],
                );
            }

            // Reconcile: variants absent from a (non-empty) payload were
            // removed upstream and must not linger. An empty payload means
            // "variants not loaded" (e.g. inventory-only saves) — leave them.
            if ($variantSkus !== []) {
                ProductVariantModel::where('product_id', $model->id)
                    ->whereNotIn('sku', $variantSkus)
                    ->delete();
            }

            return $this->toEntity($model->fresh(['variants']));
        });
    }

    public function findBySku(Sku $sku): ?Product
    {
        $model = ProductModel::with('variants')
            ->where('sku', $sku->value)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findByShopifyId(string $shopifyId): ?Product
    {
        $model = ProductModel::with('variants')
            ->where('shopify_id', $shopifyId)
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findById(int $id): ?Product
    {
        $model = ProductModel::with('variants')->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    /**
     * @return array{data: array<Product>, meta: array{total: int, page: int, per_page: int, last_page: int}}
     */
    public function findAll(int $page = 1, int $perPage = 10): array
    {
        $page = max(1, $page);
        $perPage = min(100, max(1, $perPage));

        $paginator = ProductModel::with('variants')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage, ['*'], 'page', $page);

        $products = collect($paginator->items())
            ->map(fn (ProductModel $model) => $this->toEntity($model))
            ->all();

        return [
            'data' => $products,
            'meta' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
            ],
        ];
    }

    public function delete(Sku $sku): void
    {
        // Hard delete (including any soft-deleted row): frees the unique
        // sku/shopify_id so the product can be re-synced later.
        $deleted = ProductModel::withTrashed()
            ->where('sku', $sku->value)
            ->forceDelete();

        if ($deleted === 0) {
            throw ProductNotFoundException::withSku($sku->value);
        }
    }

    public function deleteById(int $id): void
    {
        ProductModel::withTrashed()->where('id', $id)->forceDelete();
    }

    public function existsBySku(Sku $sku): bool
    {
        return ProductModel::where('sku', $sku->value)->exists();
    }

    public function existsByShopifyId(string $shopifyId): bool
    {
        return ProductModel::where('shopify_id', $shopifyId)->exists();
    }

    public function count(): int
    {
        return ProductModel::count();
    }

    private function toEntity(ProductModel $model): Product
    {
        $variants = $model->variants->map(function (ProductVariantModel $variantModel) {
            return ProductVariant::create(
                sku: new Sku($variantModel->sku),
                price: new Price($variantModel->price, Currency::tryFromString($variantModel->currency) ?? Currency::USD),
                inventoryQuantity: $variantModel->inventory_quantity,
                id: $variantModel->id,
                shopifyVariantId: $variantModel->shopify_variant_id,
                weight: $variantModel->weight !== null ? (float) $variantModel->weight : null,
                weightUnit: $variantModel->weight_unit,
            );
        })->all();

        return Product::create(
            sku: new Sku($model->sku),
            title: $model->title,
            price: new Price($model->price, Currency::tryFromString($model->currency) ?? Currency::USD),
            description: $model->description,
            status: ProductStatus::tryFrom(strtolower($model->status)) ?? ProductStatus::DRAFT,
            shopifyId: $model->shopify_id,
            inventoryQuantity: $model->inventory_quantity,
            id: $model->id,
            variants: $variants,
            createdAt: \DateTimeImmutable::createFromInterface($model->created_at),
            updatedAt: \DateTimeImmutable::createFromInterface($model->updated_at),
        );
    }
}
