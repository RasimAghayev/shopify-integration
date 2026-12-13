<?php

declare(strict_types=1);

namespace Src\Presentation\Http\Controllers\Api\V1;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Src\Application\UseCases\Product\BulkImportProducts\BulkImportDTO;
use Src\Application\UseCases\Product\BulkImportProducts\BulkImportProductsUseCase;
use Src\Application\UseCases\Product\SyncProductFromShopify\ProductSyncFailedException;
use Src\Application\UseCases\Product\SyncProductFromShopify\SyncProductDTO;
use Src\Application\UseCases\Product\SyncProductFromShopify\SyncProductFromShopifyUseCase;
use Src\Infrastructure\Queue\Jobs\SyncProductJob;
use Src\Presentation\Http\Requests\BulkSyncRequest;
use Src\Presentation\Http\Requests\SyncProductRequest;
use Src\Presentation\Http\Resources\ProductResource;
use Symfony\Component\HttpFoundation\Response;

final class SyncController extends Controller
{
    public function __construct(
        private readonly SyncProductFromShopifyUseCase $syncUseCase,
        private readonly BulkImportProductsUseCase $bulkImportUseCase,
    ) {}

    public function syncProduct(SyncProductRequest $request): JsonResponse
    {
        try {
            $dto = new SyncProductDTO(
                shopifyId: $request->validated('shopify_id'),
                forceUpdate: $request->validated('force_update', true),
            );

            $product = $this->syncUseCase->execute($dto);

            return response()->json([
                'message' => 'Product synced successfully',
                'data' => (new ProductResource($product))->resolve(),
            ], Response::HTTP_CREATED);

        } catch (ProductSyncFailedException $e) {
            $status = $e->statusCode();

            $response = response()->json([
                'error' => 'Sync failed',
                'message' => $e->getMessage(),
            ], $status);

            return $status === Response::HTTP_TOO_MANY_REQUESTS
                ? $response->header('Retry-After', '60')
                : $response;
        }
    }

    public function bulkSync(BulkSyncRequest $request): JsonResponse
    {
        /** @var array<int, string> $shopifyIds */
        $shopifyIds = array_values(array_unique($request->validated('shopify_ids')));
        $skipDuplicates = (bool) $request->validated('skip_duplicates', false);

        // Queue jobs for async processing
        foreach ($shopifyIds as $shopifyId) {
            SyncProductJob::dispatch($shopifyId, forceUpdate: ! $skipDuplicates);
        }

        return response()->json([
            'message' => 'Sync jobs queued',
            'queued_count' => count($shopifyIds),
            'count' => count($shopifyIds),
        ], Response::HTTP_ACCEPTED);
    }

    public function bulkSyncImmediate(BulkSyncRequest $request): JsonResponse
    {
        $dto = new BulkImportDTO(
            shopifyIds: $request->validated('shopify_ids'),
            skipDuplicates: $request->validated('skip_duplicates', true),
        );

        $result = $this->bulkImportUseCase->execute($dto);

        return response()->json($result->toArray());
    }
}
