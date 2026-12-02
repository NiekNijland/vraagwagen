<?php

declare(strict_types=1);

namespace App\Services\Health;

interface HealthCheck
{
    /**
     * Short, stable identifier exposed in the /health response. Never include hostnames or other details.
     */
    public function name(): string;

    /**
     * Throws when the dependency is not healthy. The exception message is only logged server-side.
     */
    public function __invoke(): void;
}
