<?php

declare(strict_types=1);

namespace App\Services\Health;

use MongoDB\Client;

/**
 * Pings the MongoDB connection the models use ('mongodb'). A dedicated client with short driver timeouts
 * is built from the same DSN so a hung server cannot stall the endpoint for the default 30 seconds.
 */
final class DatabaseCheck implements HealthCheck
{
    public function name(): string
    {
        return 'database';
    }

    public function __invoke(): void
    {
        $timeout = (int) config('health.timeout_ms');

        $client = new Client((string) config('database.connections.mongodb.dsn'), [
            'serverSelectionTimeoutMS' => $timeout,
            'connectTimeoutMS' => $timeout,
            'socketTimeoutMS' => $timeout,
        ]);

        $client->selectDatabase((string) config('database.connections.mongodb.database'))->command(['ping' => 1]);
    }
}
