<?php

namespace Tests\Feature\Ops;

use App\Services\Ops\OpsHeartbeat;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        config(['filesystems.product_media_disk' => 'public']);
    }

    public function test_health_endpoint_returns_ok_when_all_checks_pass(): void
    {
        $this->pingHeartbeats();

        $this->getJson('/health')
            ->assertOk()
            ->assertExactJson([
                'status' => 'ok',
                'checks' => [
                    'database' => true,
                    'cache' => true,
                    'storage' => true,
                    'queue_worker' => true,
                    'scheduler' => true,
                    'webhook_route' => true,
                ],
            ])
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertCookieMissing(config('session.cookie'));
    }

    public function test_health_endpoint_returns_unhealthy_when_heartbeats_are_missing_or_stale(): void
    {
        $heartbeat = app(OpsHeartbeat::class);
        $heartbeat->schedulerPing();
        Cache::put(OpsHeartbeat::WORKER_KEY, now()->subSeconds(181)->timestamp, 600);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertJson([
                'status' => 'unhealthy',
                'checks' => [
                    'database' => true,
                    'cache' => true,
                    'storage' => true,
                    'queue_worker' => false,
                    'scheduler' => true,
                    'webhook_route' => true,
                ],
            ]);
    }

    public function test_health_endpoint_reports_storage_failure_without_leaking_error_details(): void
    {
        $this->pingHeartbeats();

        $rootFile = tempnam(sys_get_temp_dir(), 'thrift-health-');
        $this->assertIsString($rootFile);
        config([
            'filesystems.product_media_disk' => 'broken',
            'filesystems.disks.broken' => ['driver' => 'local', 'root' => $rootFile],
        ]);

        try {
            $response = $this->getJson('/health');

            $response->assertStatus(503)
                ->assertJsonPath('status', 'unhealthy')
                ->assertJsonPath('checks.storage', false)
                ->assertJsonPath('checks.database', true)
                ->assertJsonPath('checks.cache', true)
                ->assertJsonPath('checks.queue_worker', true)
                ->assertJsonPath('checks.scheduler', true)
                ->assertJsonPath('checks.webhook_route', true);

            $this->assertStringNotContainsString($rootFile, $response->getContent());
            $this->assertStringNotContainsString('Exception', $response->getContent());
        } finally {
            @unlink($rootFile);
        }
    }

    public function test_health_endpoint_returns_503_when_cache_store_is_unavailable(): void
    {
        $this->pingHeartbeats();
        config(['cache.default' => 'missing-store']);

        $this->getJson('/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'unhealthy')
            ->assertJsonPath('checks.cache', false)
            ->assertJsonPath('checks.queue_worker', false)
            ->assertJsonPath('checks.scheduler', false)
            ->assertJsonPath('checks.database', true)
            ->assertJsonPath('checks.webhook_route', true);
    }

    private function pingHeartbeats(): void
    {
        $heartbeat = app(OpsHeartbeat::class);
        $heartbeat->workerPing();
        $heartbeat->schedulerPing();
    }
}
