<?php

declare(strict_types=1);

namespace App\Services\Health;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs every configured check in isolation and returns the names of the failing ones. Exception details
 * are logged server-side only.
 */
final readonly class RunHealthChecks
{
    public function __construct(private Container $container)
    {
    }

    /**
     * @return list<string>
     */
    public function __invoke(): array
    {
        $budgetMs = (int) config('health.timeout_ms');
        $failing = [];

        /** @var list<class-string<HealthCheck>> $classes */
        $classes = (array) config('health.checks');

        foreach ($classes as $class) {
            $name = $class;
            $started = hrtime(true);

            try {
                $check = $this->container->make($class);
                $name = $check->name();
                $check();

                $elapsedMs = (hrtime(true) - $started) / 1_000_000;

                if ($elapsedMs > $budgetMs) {
                    $failing[] = $name;
                    $this->log($name, sprintf('Check took %d ms, budget is %d ms.', (int) $elapsedMs, $budgetMs), null);
                }
            } catch (Throwable $e) {
                $failing[] = $name;
                $this->log($name, $e->getMessage(), $e);
            }
        }

        return $failing;
    }

    private function log(string $check, string $message, ?Throwable $exception): void
    {
        try {
            Log::error('Health check failed', [
                'check' => $check,
                'message' => $message,
                'exception' => $exception instanceof Throwable ? $exception::class : null,
            ]);
        } catch (Throwable) {
            // Logging may be the very thing that is broken (unwritable log dir); never let it mask the result.
        }
    }
}
