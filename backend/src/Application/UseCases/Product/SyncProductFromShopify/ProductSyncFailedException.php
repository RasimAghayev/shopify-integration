<?php

declare(strict_types=1);

namespace Src\Application\UseCases\Product\SyncProductFromShopify;

use RuntimeException;
use Throwable;

final class ProductSyncFailedException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?string $shopifyId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromShopifyError(string $shopifyId, Throwable $exception): self
    {
        // Generic message for callers: upstream bodies/statuses are kept in
        // the chained previous exception (logged server-side), not leaked.
        return new self(
            message: 'Failed to sync product from Shopify',
            shopifyId: $shopifyId,
            previous: $exception,
        );
    }

    /**
     * HTTP status to surface for this failure, derived from the upstream
     * exception code (e.g. ShopifyApiException carries the Shopify status).
     */
    public function statusCode(): int
    {
        $code = (int) $this->getPrevious()?->getCode();

        return match (true) {
            $code === 404 => 404,
            $code === 429 => 429,
            $code === 401, $code === 403 => 502,
            $code >= 500 => 502,
            default => 400,
        };
    }
}
