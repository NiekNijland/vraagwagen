<?php

declare(strict_types=1);

namespace App\Services\Health;

use RuntimeException;

/**
 * Proves the runtime directories (file sessions, views, file cache, logs) accept writes by creating and
 * removing a probe file in each. is_writable() alone is not enough: it ignores full disks and read-only mounts.
 */
final class StorageWritableCheck implements HealthCheck
{
    public function name(): string
    {
        return 'storage';
    }

    public function __invoke(): void
    {
        /** @var list<string> $paths */
        $paths = (array) config('health.storage_paths');

        foreach ($paths as $path) {
            $this->probe(storage_path($path));
        }
    }

    private function probe(string $directory): void
    {
        $file = $directory . DIRECTORY_SEPARATOR . '.health-' . bin2hex(random_bytes(8));

        if (! is_dir($directory) || @file_put_contents($file, 'ok') === false) {
            throw new RuntimeException('Directory is not writable: ' . $directory);
        }

        if (! @unlink($file)) {
            throw new RuntimeException('Probe file could not be removed from: ' . $directory);
        }
    }
}
