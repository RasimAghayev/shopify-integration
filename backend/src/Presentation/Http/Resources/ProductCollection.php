<?php

declare(strict_types=1);

namespace Src\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Src\Domain\Product\Entities\Product;

final class ProductCollection extends ResourceCollection
{
    /**
     * @param  array{data: array<int, Product>, meta: array{total: int, page: int, per_page: int, last_page: int}}  $resource
     */
    public function __construct(array $resource)
    {
        parent::__construct($resource['data']);

        $this->additional([
            'meta' => [
                'total' => $resource['meta']['total'],
                'page' => $resource['meta']['page'],
                'per_page' => max(1, $resource['meta']['per_page']),
                'last_page' => $resource['meta']['last_page'],
            ],
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'data' => ProductResource::collection($this->collection),
        ];
    }
}
