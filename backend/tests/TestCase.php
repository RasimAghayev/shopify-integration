<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public const string TEST_API_TOKEN = 'test-api-token';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.api.admin_token' => self::TEST_API_TOKEN]);

        $this->withHeader('Authorization', 'Bearer '.self::TEST_API_TOKEN);
    }
}
