<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Contracts\Cache\Factory;
use RuntimeException;

/**
 * Round-trips a value through the default cache store (rate limiting and query-plan caching depend on it).
 */
final readonly class CacheCheck implements HealthCheck
{
    public function __construct(private Factory $cache)
    {
    }

    public function name(): string
    {
        return 'cache';
    }

    public function __invoke(): void
    {
        $store = $this->cache->store();
        $key = 'health:probe:' . bin2hex(random_bytes(8));
        $value = bin2hex(random_bytes(8));

        $store->put($key, $value, 10);
        $read = $store->get($key);
        $store->forget($key);

        if ($read !== $value) {
            throw new RuntimeException('Cache round trip returned an unexpected value.');
        }
    }
}
