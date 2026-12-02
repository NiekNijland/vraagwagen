<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\Health\RunHealthChecks;
use Illuminate\Http\JsonResponse;

final class HealthController extends Controller
{
    public function __invoke(RunHealthChecks $runHealthChecks): JsonResponse
    {
        $failing = $runHealthChecks();

        $response = $failing === []
            ? response()->json(['status' => 'ok'])
            : response()->json(['status' => 'degraded', 'failing' => $failing], 503);

        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
