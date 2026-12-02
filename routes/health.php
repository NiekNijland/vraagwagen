<?php

declare(strict_types=1);

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

// Deliberately outside the `web` group: no session, cookies, locale or Inertia. /up stays the shallow
// framework check used by deploy tooling; /health is the deep check for uptime monitoring.
Route::get('health', HealthController::class)->name('health');
