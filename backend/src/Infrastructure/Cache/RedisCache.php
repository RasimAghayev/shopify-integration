<?php

declare(strict_types=1);

namespace Src\Infrastructure\Cache;

use Illuminate\Support\Facades\Cache;
use Src\Application\Contracts\CacheInterface;

final readonly class RedisCache implements CacheInterface
{
    public function __construct(
        private string $prefix = 'shopify:',
    ) {}

    public function get(string $key): mixed
    {
        return Cache::get($this->prefixKey($key));
    }

    public function set(string $key, mixed $value, int $ttl = 3600): void
    {
        Cache::put($this->prefixKey($key), $value, $ttl);
    }

    public function forget(string $key): void
    {
        Cache::forget($this->prefixKey($key));
    }

    /**
     * @template TCacheValue
     *
     * @param  callable(): TCacheValue  $callback
     * @return TCacheValue
     */
    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        // Manual get/compute/put (instead of Cache::remember) so the
        // generic callback type resolves cleanly under PHPStan/Larastan.
        $value = Cache::get($this->prefixKey($key));

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        Cache::put($this->prefixKey($key), $value, $ttl);

        return $value;
    }

    public function has(string $key): bool
    {
        return Cache::has($this->prefixKey($key));
    }

    public function flush(): void
    {
        // Laravel's Cache::flush() wipes the entire store (other apps, OAuth
        // tokens, locks) — refuse rather than silently destroy shared state.
        // Use flushTags() for scoped invalidation.
        throw new \BadMethodCallException('Cache::flush() is disabled; use flushTags() for scoped invalidation.');
    }

    public function setWithTags(array $tags, string $key, mixed $value, int $ttl = 3600): void
    {
        Cache::tags($tags)->put($this->prefixKey($key), $value, $ttl);
    }

    /**
     * @template TCacheValue
     *
     * @param  array<int, string>  $tags
     * @param  callable(): TCacheValue  $callback
     * @return TCacheValue
     */
    public function rememberWithTags(array $tags, string $key, int $ttl, callable $callback): mixed
    {
        $value = Cache::tags($tags)->get($this->prefixKey($key));

        if ($value !== null) {
            return $value;
        }

        $value = $callback();
        Cache::tags($tags)->put($this->prefixKey($key), $value, $ttl);

        return $value;
    }

    public function flushTags(array $tags): void
    {
        Cache::tags($tags)->flush();
    }

    private function prefixKey(string $key): string
    {
        return $this->prefix.$key;
    }
}
