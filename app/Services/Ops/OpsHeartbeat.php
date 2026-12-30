<?php

namespace App\Services\Ops;

use Illuminate\Support\Facades\Cache;

class OpsHeartbeat
{
    public const WORKER_KEY = 'ops:heartbeat:queue-worker';

    public const SCHEDULER_KEY = 'ops:heartbeat:scheduler';

    public function workerPing(): void
    {
        $this->ping(self::WORKER_KEY);
    }

    public function schedulerPing(): void
    {
        $this->ping(self::SCHEDULER_KEY);
    }

    public function isWorkerAlive(): bool
    {
        return $this->isFresh(self::WORKER_KEY);
    }

    public function isSchedulerAlive(): bool
    {
        return $this->isFresh(self::SCHEDULER_KEY);
    }

    private function ping(string $key): void
    {
        Cache::put($key, now()->timestamp, max(600, $this->maxAge() * 2));
    }

    private function isFresh(string $key): bool
    {
        $timestamp = Cache::get($key);

        if (! is_numeric($timestamp)) {
            return false;
        }

        $age = now()->timestamp - (int) $timestamp;

        return $age >= 0 && $age <= $this->maxAge();
    }

    private function maxAge(): int
    {
        return max(1, (int) config('ops.heartbeat_max_age', 180));
    }
}
