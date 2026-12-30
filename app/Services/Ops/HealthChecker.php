<?php

namespace App\Services\Ops;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class HealthChecker
{
    public function __construct(private readonly OpsHeartbeat $heartbeat) {}

    /**
     * @return array<string, bool>
     */
    public function checks(): array
    {
        return [
            'database' => $this->check(fn (): bool => DB::select('select 1') !== []),
            'cache' => $this->check(fn (): bool => $this->cacheWorks()),
            'storage' => $this->check(fn (): bool => $this->storageWorks()),
            'queue_worker' => $this->check(fn (): bool => $this->heartbeat->isWorkerAlive()),
            'scheduler' => $this->check(fn (): bool => $this->heartbeat->isSchedulerAlive()),
            'webhook_route' => $this->check(fn (): bool => $this->webhookRouteAvailable()),
        ];
    }

    private function check(Closure $callback): bool
    {
        try {
            return $callback();
        } catch (Throwable) {
            return false;
        }
    }

    private function cacheWorks(): bool
    {
        $key = 'ops:healthcheck:'.Str::random(16);
        Cache::put($key, 'ok', 10);

        try {
            return Cache::get($key) === 'ok';
        } finally {
            Cache::forget($key);
        }
    }

    private function storageWorks(): bool
    {
        $disk = Storage::disk((string) config('filesystems.product_media_disk', 'public'));
        $path = 'healthchecks/'.Str::random(16).'.txt';

        try {
            $disk->put($path, 'ok');

            return $disk->get($path) === 'ok';
        } finally {
            $disk->delete($path);
        }
    }

    private function webhookRouteAvailable(): bool
    {
        $route = Route::getRoutes()->getByName('webhooks.midtrans');

        return $route !== null
            && in_array('POST', $route->methods(), true)
            && $route->uri() === 'webhooks/midtrans';
    }
}
