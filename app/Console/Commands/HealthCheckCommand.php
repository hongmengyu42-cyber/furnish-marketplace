<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class HealthCheckCommand extends Command
{
    protected $signature = 'app:health {--json : Output machine-readable JSON}';

    protected $description = 'Verify runtime dependencies, migrations, permissions, storage symlink, and GD codecs.';

    public function handle(): int
    {
        $checks = [];
        $ok = true;

        $hasKey = filled(config('app.key'));
        $checks['app_key'] = $hasKey ? 'ok' : 'missing';
        $ok = $ok && $hasKey;

        try {
            DB::connection()->getPdo();
            DB::select('SELECT 1');
            $hasMigrations = Schema::hasTable('migrations');
            $checks['database'] = $hasMigrations ? 'ok' : 'unmigrated';
            $ok = $ok && $hasMigrations;
        } catch (Throwable $e) {
            $checks['database'] = 'error: '.$e->getMessage();
            $ok = false;
        }

        try {
            Cache::store()->has('furnish:health-probe');
            $checks['cache'] = 'ok';
        } catch (Throwable $e) {
            $checks['cache'] = 'error: '.$e->getMessage();
            $ok = false;
        }

        $storageWritable = is_writable(storage_path('logs'))
            && is_writable(storage_path('framework'))
            && is_writable(base_path('bootstrap/cache'));
        $checks['writable_dirs'] = $storageWritable ? 'ok' : 'not_writable';
        $ok = $ok && $storageWritable;

        $checks['storage_link'] = file_exists(public_path('storage')) ? 'ok' : 'missing';

        if (extension_loaded('gd') && function_exists('gd_info')) {
            $gd = gd_info();
            $checks['gd_jpeg'] = ! empty($gd['JPEG Support']) ? 'ok' : 'missing';
            $checks['gd_png'] = ! empty($gd['PNG Support']) ? 'ok' : 'missing';
            $checks['gd_webp'] = ! empty($gd['WebP Support']) ? 'ok' : 'missing';
        } else {
            $checks['gd'] = 'missing';
            $ok = false;
        }

        if ($this->option('json')) {
            $this->line(json_encode([
                'status' => $ok ? 'ok' : 'unhealthy',
                'environment' => config('app.env'),
                'checks' => $checks,
            ], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));

            return $ok ? self::SUCCESS : self::FAILURE;
        }

        foreach ($checks as $name => $status) {
            $label = str_pad($name, 16);
            if ($status === 'ok') {
                $this->info("[OK]   {$label} {$status}");
            } elseif ($name === 'storage_link' || str_starts_with($name, 'gd_')) {
                $this->warn("[WARN] {$label} {$status}");
            } else {
                $this->error("[FAIL] {$label} {$status}");
            }
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
