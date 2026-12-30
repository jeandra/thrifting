<?php

namespace Tests\Feature\Ops;

use App\Jobs\ReconcilePendingPayments;
use App\Jobs\ReleaseExpiredReservations;
use App\Jobs\SendOrderNotification;
use App\Services\Ops\OpsHeartbeat;
use Illuminate\Queue\Events\Looping;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class QueueOperationsTest extends TestCase
{
    public function test_queue_looping_event_records_worker_heartbeat(): void
    {
        $this->assertFalse(app(OpsHeartbeat::class)->isWorkerAlive());

        event(new Looping('redis', 'default'));

        $this->assertTrue(app(OpsHeartbeat::class)->isWorkerAlive());
    }

    public function test_heartbeat_is_unhealthy_when_missing_or_older_than_threshold(): void
    {
        $heartbeat = app(OpsHeartbeat::class);

        $this->assertFalse($heartbeat->isWorkerAlive());

        Cache::put(OpsHeartbeat::WORKER_KEY, now()->subSeconds(181)->timestamp, 600);
        $this->assertFalse($heartbeat->isWorkerAlive());

        Cache::put(OpsHeartbeat::WORKER_KEY, now()->subSeconds(180)->timestamp, 600);
        $this->assertTrue($heartbeat->isWorkerAlive());
    }

    public function test_queued_jobs_declare_retry_and_backoff_policies(): void
    {
        $notification = new SendOrderNotification(1, 'order.created');
        $this->assertSame(5, $notification->tries);
        $this->assertSame([30, 120, 300, 900], $notification->backoff);

        $reconcile = new ReconcilePendingPayments;
        $this->assertSame(3, $reconcile->tries);
        $this->assertSame([60, 300], $reconcile->backoff);

        $release = new ReleaseExpiredReservations;
        $this->assertSame(3, $release->tries);
        $this->assertSame([60, 300], $release->backoff);
    }
}
