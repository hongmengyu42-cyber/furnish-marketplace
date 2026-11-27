<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthCheckController extends Controller
{
    /**
     * Report runtime readiness across database, cache, and writable framework storage.
     */
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => 'ok',
            'cache' => 'ok',
            'storage' => 'ok',
        ];
        $healthy = true;

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
        } catch (Throwable $e) {
            report($e);
            $checks['database'] = 'error';
            $healthy = false;
        }

        try {
            Cache::store()->has('furnish:health-probe');
        } catch (Throwable $e) {
            report($e);
            $checks['cache'] = 'error';
            $healthy = false;
        }

        if (! is_writable(storage_path('framework')) || ! is_writable(storage_path('logs'))) {
            $checks['storage'] = 'error';
            $healthy = false;
        }

        return response()->json([
            'status' => $healthy ? 'ok' : 'degraded',
            'service' => config('app.name'),
            'environment' => config('app.env'),
            'checks' => $checks,
            'timestamp' => now()->toIso8601String(),
        ], $healthy ? 200 : 503);
    }
}
