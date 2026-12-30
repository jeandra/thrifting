<?php

namespace Tests\Feature\Ops;

use App\Console\Commands\MonitorOps;
use App\Mail\OpsFailedJobsAlert;
use App\Services\Ops\OpsHeartbeat;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class OpsMonitorTest extends TestCase
{
    use RefreshDatabase;

    public function test_monitor_records_scheduler_heartbeat(): void
    {
        Mail::fake();
        config(['ops.alert_email' => null]);

        $this->artisan('ops:monitor')->assertSuccessful();

        $this->assertTrue(app(OpsHeartbeat::class)->isSchedulerAlive());
    }

    public function test_monitor_alerts_once_for_new_failed_jobs_and_not_for_already_alerted_rows(): void
    {
        config(['ops.alert_email' => 'ops@example.test']);
        Mail::fake();
        Log::spy();

        $this->insertFailedJob('uuid-1', '{"secret":"payload-token"}', 'Sensitive exception detail');
        $this->insertFailedJob('uuid-2');

        $this->artisan('ops:monitor')->assertSuccessful();

        Log::shouldHaveReceived('critical')
            ->with('Failed queue jobs detected.', ['count' => 2])
            ->once();
        Mail::assertSent(OpsFailedJobsAlert::class, function (OpsFailedJobsAlert $mail): bool {
            return $mail->hasTo('ops@example.test') && $mail->failedJobCount === 2;
        });
        Mail::assertNotQueued(OpsFailedJobsAlert::class);

        $rendered = (new OpsFailedJobsAlert(2, now()->toDateTimeString()))->render();
        $this->assertStringContainsString('2', $rendered);
        $this->assertStringNotContainsString('payload-token', $rendered);
        $this->assertStringNotContainsString('Sensitive exception detail', $rendered);

        $this->artisan('ops:monitor')->assertSuccessful();

        Log::shouldHaveReceived('critical')->once();
        Mail::assertSent(OpsFailedJobsAlert::class, 1);

        $this->insertFailedJob('uuid-3');

        $this->artisan('ops:monitor')->assertSuccessful();

        Log::shouldHaveReceived('critical')
            ->with('Failed queue jobs detected.', ['count' => 1])
            ->once();
        Mail::assertSent(OpsFailedJobsAlert::class, function (OpsFailedJobsAlert $mail): bool {
            return $mail->failedJobCount === 1;
        });
        Mail::assertSent(OpsFailedJobsAlert::class, 2);
    }

    public function test_monitor_only_logs_when_alert_email_is_not_configured(): void
    {
        config(['ops.alert_email' => null]);
        Mail::fake();
        Log::spy();
        $this->insertFailedJob('uuid-1');

        $this->artisan('ops:monitor')->assertSuccessful();

        Log::shouldHaveReceived('critical')
            ->with('Failed queue jobs detected.', ['count' => 1])
            ->once();
        Mail::assertNothingSent();
    }

    public function test_monitor_keeps_running_and_logs_when_alert_email_fails(): void
    {
        config(['ops.alert_email' => 'ops@example.test']);
        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('SMTP unavailable'));
        $this->insertFailedJob('uuid-1');

        $this->artisan('ops:monitor')->assertSuccessful();

        Log::shouldHaveReceived('error')
            ->with('Failed to send ops failed jobs alert email.')
            ->once();
        $this->assertTrue(app(OpsHeartbeat::class)->isSchedulerAlive());
    }

    public function test_monitor_re_alerts_existing_failed_jobs_once_after_cache_flush(): void
    {
        config(['ops.alert_email' => 'ops@example.test']);
        Mail::fake();
        $this->insertFailedJob('uuid-1');

        $this->artisan('ops:monitor')->assertSuccessful();
        Mail::assertSent(OpsFailedJobsAlert::class, 1);

        Cache::forget(MonitorOps::ALERTED_KEY);

        $this->artisan('ops:monitor')->assertSuccessful();
        Mail::assertSent(OpsFailedJobsAlert::class, 2);

        $this->artisan('ops:monitor')->assertSuccessful();
        Mail::assertSent(OpsFailedJobsAlert::class, 2);
    }

    public function test_scheduler_registers_monitor_and_existing_jobs(): void
    {
        Artisan::call('schedule:list');
        $output = Artisan::output();

        $this->assertMatchesRegularExpression('/^\s*\*\s+\*\s+\*\s+\*\s+\*.*ops:monitor/m', $output);
        $this->assertStringContainsString('App\\Jobs\\ReleaseExpiredReservations', $output);
        $this->assertStringContainsString('App\\Jobs\\ReconcilePendingPayments', $output);
    }

    private function insertFailedJob(string $uuid, string $payload = '{}', string $exception = 'Exception'): void
    {
        DB::table('failed_jobs')->insert([
            'uuid' => $uuid ?: (string) Str::uuid(),
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => $payload,
            'exception' => $exception,
            'failed_at' => now(),
        ]);
    }
}
