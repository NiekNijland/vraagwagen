<?php

declare(strict_types=1);

namespace App\Services\Health;

use RuntimeException;

final class DiskSpaceCheck implements HealthCheck
{
    public function name(): string
    {
        return 'disk';
    }

    public function __invoke(): void
    {
        $free = @disk_free_space(storage_path());

        if ($free === false) {
            throw new RuntimeException('Free disk space could not be determined.');
        }

        $minimum = (int) config('health.min_free_disk_mb') * 1024 * 1024;

        if ($free < $minimum) {
            throw new RuntimeException(sprintf('Only %d MB free, minimum is %d MB.', intdiv((int) $free, 1048576), (int) config('health.min_free_disk_mb')));
        }
    }
}
