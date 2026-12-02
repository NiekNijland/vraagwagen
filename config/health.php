<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Deep health endpoint (GET /health)
    |--------------------------------------------------------------------------
    |
    | Only genuine hard dependencies belong here. Third-party APIs (RDW open
    | data, OpenAI) are deliberately NOT checked: their outages must not page.
    |
    */

    // Per-check time budget in milliseconds. A check that fails or takes longer counts as failing.
    'timeout_ms' => (int) env('HEALTH_TIMEOUT_MS', 2000),

    // Minimum free space (in MB) on the volume that holds storage/ before the disk check fails.
    'min_free_disk_mb' => (int) env('HEALTH_MIN_FREE_DISK_MB', 512),

    // Directories that must be writable (sessions, compiled views, file cache and logs live here).
    // Relative to storage_path().
    'storage_paths' => ['framework/cache', 'framework/sessions', 'framework/views', 'logs'],

    'checks' => [
        App\Services\Health\DatabaseCheck::class,
        App\Services\Health\CacheCheck::class,
        App\Services\Health\StorageWritableCheck::class,
        App\Services\Health\DiskSpaceCheck::class,
    ],

];
