<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use Tests\TestCase;

final class ApiAuthTest extends TestCase
{
    public function test_rejects_request_with_wrong_token(): void
    {
        $this->withHeader('Authorization', 'Bearer wrong-token')
            ->getJson('/api/v1/products')
            ->assertUnauthorized();
    }

    public function test_rejects_when_no_token_is_configured(): void
    {
        config(['services.api.admin_token' => '']);

        $this->getJson('/api/v1/products')
            ->assertUnauthorized();
    }

    public function test_health_endpoint_is_public(): void
    {
        $this->withHeader('Authorization', '')
            ->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok');
    }

    public function test_write_requires_authentication(): void
    {
        $this->withHeader('Authorization', 'Bearer wrong-token')
            ->postJson('/api/v1/sync/product', ['shopify_id' => '123'])
            ->assertUnauthorized();
    }
}
