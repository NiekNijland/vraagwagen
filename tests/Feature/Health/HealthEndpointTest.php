<?php

declare(strict_types=1);

namespace Tests\Feature\Health;

use App\Services\Health\CacheCheck;
use Illuminate\Contracts\Cache\Factory;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function test_it_reports_ok_when_every_dependency_is_healthy(): void
    {
        $this->getJson('/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok'])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_it_sets_no_cookies_and_starts_no_session(): void
    {
        $response = $this->get('/health');

        $response->assertOk();
        self::assertSame([], $response->headers->getCookies());
    }

    public function test_the_shallow_up_route_is_untouched(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_it_reports_a_failing_database(): void
    {
        config([
            'health.timeout_ms' => 500,
            'database.connections.mongodb.dsn' => 'mongodb://127.0.0.1:1/?directConnection=true',
        ]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'failing' => ['database']])
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_it_reports_a_failing_cache(): void
    {
        $factory = self::createStub(Factory::class);
        $factory->method('store')->willThrowException(new RuntimeException('redis://secret-host:6379 refused'));
        $this->app->instance(Factory::class, $factory);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'failing' => ['cache']]);
    }

    public function test_it_reports_unwritable_storage(): void
    {
        config(['health.storage_paths' => ['does-not-exist']]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'failing' => ['storage']]);
    }

    public function test_it_reports_low_disk_space(): void
    {
        config(['health.min_free_disk_mb' => PHP_INT_MAX / 1024 / 1024 / 2]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'failing' => ['disk']]);
    }

    public function test_it_reports_every_failing_check_and_isolates_them(): void
    {
        config([
            'health.storage_paths' => ['does-not-exist'],
            'health.min_free_disk_mb' => PHP_INT_MAX / 1024 / 1024 / 2,
        ]);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertExactJson(['status' => 'degraded', 'failing' => ['storage', 'disk']]);
    }

    public function test_it_does_not_leak_details_but_logs_them_server_side(): void
    {
        config([
            'health.timeout_ms' => 500,
            'database.connections.mongodb.dsn' => 'mongodb://dbuser:s3cr3tpass@secret-db-host.internal:1/?directConnection=true',
        ]);
        $factory = self::createStub(Factory::class);
        $factory->method('store')->willThrowException(new RuntimeException('redis://secret-cache-host:6379 refused'));
        $this->app->instance(Factory::class, $factory);

        Log::shouldReceive('error')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'Health check failed' && $context['check'] === 'cache',
        );
        Log::shouldReceive('error')->once()->withArgs(
            static fn (string $message, array $context): bool => $message === 'Health check failed' && $context['check'] === 'database',
        );

        $content = json_encode($this->getJson('/health')->assertStatus(503)->json());

        self::assertIsString($content);
        foreach (['secret-db-host', 's3cr3tpass', 'dbuser', 'secret-cache-host', 'RuntimeException', 'MongoDB', 'Exception'] as $needle) {
            self::assertStringNotContainsString($needle, $content);
        }
    }

    public function test_the_cache_check_round_trips_through_the_default_store(): void
    {
        $this->app->make(CacheCheck::class)();

        $this->addToAssertionCount(1);
    }
}
