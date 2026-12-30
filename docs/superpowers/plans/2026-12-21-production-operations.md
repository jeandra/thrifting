# Production Operations Readiness Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking. User rule: do not commit without explicit instruction — skip any commit step.

**Goal:** Membuat aplikasi siap dioperasikan di production: health check `/health`, heartbeat queue worker/scheduler, monitoring failed jobs dengan alert, retry/backoff job, contoh config Supervisor/Nginx/cron, dan runbook deploy/backup/rollback.

**Architecture:** Service `OpsHeartbeat` menyimpan heartbeat di cache; worker ping lewat event `Queue::looping`, scheduler ping lewat command `ops:monitor` yang dijadwalkan tiap menit. `HealthChecker` memeriksa database, cache, storage, heartbeat, dan route webhook tanpa membocorkan detail error. `ops:monitor` membandingkan ID baris failed jobs dengan daftar yang sudah di-alert di cache, lalu log critical + email sinkron bila `OPS_ALERT_EMAIL` diisi. Job antrean diberi `$tries`/`$backoff`. Template deploy dan runbook melengkapi operasional production.

**Tech Stack:** Laravel 13, PHP 8.4+, PHPUnit 12, MariaDB lokal / PostgreSQL production, Redis queue/cache production, Supervisor, Nginx, cron, S3-compatible storage.

**Spec:** `docs/superpowers/specs/2026-12-21-production-operations-design.md`

## Global Constraints

- Framework Laravel 13, PHP 8.4+; semua command PHP memakai `C:\xampp\php\php.exe`.
- Lokal MariaDB (test DB `thrifting_test`), production PostgreSQL; test berurutan, bukan paralel.
- Test lokal tidak boleh bergantung pada Redis, S3, atau layanan eksternal; `phpunit.xml` memakai cache array, queue sync, mail array, session array.
- Health check publik hanya boolean; tanpa credential, host internal, pesan exception, atau stack trace.
- Alert email dan log tidak boleh memuat payload/exception failed job.
- Jangan menambah dependency baru dan jangan menambah migrasi.
- Jangan commit perubahan tanpa instruksi user; lewati langkah commit.
- Jangan menyentuh perilaku customer/checkout/payment/inventory/2FA.
- Production hardening yang sudah ada (`SecurityHeaders` global, forced HTTPS, cookie aman) tetap berlaku untuk route baru.

## Review Focus

- Job gagal tepat setelah `ops:monitor` berjalan (detik yang sama) — tetap ter-alert pada run berikutnya (state daftar ID baris `failed_jobs`, bukan timestamp). Test di Task 3.
- Cache/Redis dibersihkan atau restart saat ada failed jobs — monitor meng-alert backlog sekali lagi lalu kembali dedup, tidak crash. Test di Task 3.
- Pengiriman email alert gagal (SMTP error) — command tetap sukses, heartbeat scheduler tercatat, error dicatat tanpa detail sensitif. Test di Task 3.
- Cache/Redis mati saat `/health` dipanggil — response JSON 503 dengan boolean, bukan 500 atau stack trace. Test di Task 1.
- Payload/exception failed job berisi token/secret — tidak pernah muncul di email atau konteks log; hanya jumlah kegagalan. Test di Task 3.

---

### Task 1: Health endpoint, heartbeat service, dan config ops

**Files:**
- Create: `config/ops.php`
- Create: `app/Services/Ops/OpsHeartbeat.php`
- Create: `app/Services/Ops/HealthChecker.php`
- Create: `app/Http/Controllers/HealthController.php`
- Modify: `bootstrap/app.php`
- Test: `tests/Feature/Ops/HealthEndpointTest.php`

**Interfaces:**
- Consumes: cache store default, DB connection default, disk `config('filesystems.product_media_disk')`, route bernama `webhooks.midtrans`.
- Produces:
  - `OpsHeartbeat::WORKER_KEY = 'ops:heartbeat:queue-worker'`, `OpsHeartbeat::SCHEDULER_KEY = 'ops:heartbeat:scheduler'`, `workerPing(): void`, `schedulerPing(): void`, `isWorkerAlive(): bool`, `isSchedulerAlive(): bool`.
  - `HealthChecker::checks(): array<string, bool>` dengan key berurutan: `database`, `cache`, `storage`, `queue_worker`, `scheduler`, `webhook_route`.
  - Route `GET /health` nama `health` → `HealthController`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Ops/HealthEndpointTest.php`:

```php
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
            ->assertHeader('Cache-Control', 'no-store')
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
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/HealthEndpointTest.php`
Expected: FAIL (route `/health` 404 / class `OpsHeartbeat` belum ada).

- [ ] **Step 3: Implementasi config, heartbeat, checker, controller, route**

`config/ops.php`:
```php
<?php

return [
    'alert_email' => env('OPS_ALERT_EMAIL'),
    'heartbeat_max_age' => (int) env('OPS_HEARTBEAT_MAX_AGE', 180),
];
```

`app/Services/Ops/OpsHeartbeat.php`: konstanta `WORKER_KEY`/`SCHEDULER_KEY` sesuai Interfaces; `ping()` menyimpan `now()->timestamp` dengan TTL `max(600, maxAge() * 2)`; `isFresh()` membaca cache, mengembalikan `false` bila nilai bukan numeric, lalu `true` bila `0 <= age <= maxAge()` dengan `maxAge() = max(1, (int) config('ops.heartbeat_max_age', 180))`.

`app/Services/Ops/HealthChecker.php`: constructor `public function __construct(private readonly OpsHeartbeat $heartbeat)`; `checks(): array` mengembalikan keenam key. Semua pengecekan (termasuk heartbeat) dijalankan lewat helper privat `check(callable $callback): bool` yang menangkap `Throwable` menjadi `false`:
- `database`: `DB::select('select 1') !== []`.
- `cache`: key acak `ops:healthcheck:<random>`, `Cache::put($key, 'ok', 10)`, cek `Cache::get($key) === 'ok'`, lalu `Cache::forget($key)`.
- `storage`: disk `config('filesystems.product_media_disk', 'public')`, path `healthchecks/<random>.txt`, `put($path, 'ok')`, cek `get($path) === 'ok'`, `delete($path)` di `finally`.
- `queue_worker`: `$this->heartbeat->isWorkerAlive()`.
- `scheduler`: `$this->heartbeat->isSchedulerAlive()`.
- `webhook_route`: route bernama `webhooks.midtrans` ada, `POST` ada di `methods()`, dan `uri() === 'webhooks/midtrans'`.

`app/Http/Controllers/HealthController.php`: `__invoke(HealthChecker $health): JsonResponse` mengambil `$checks = $health->checks()`, `$healthy = ! in_array(false, $checks, true)`, mengembalikan `response()->json(['status' => $healthy ? 'ok' : 'unhealthy', 'checks' => $checks], $healthy ? 200 : 503)->header('Cache-Control', 'no-store')`.

`bootstrap/app.php`: import `App\Http\Controllers\HealthController`; di closure `then` tambahkan `Route::get('/health', HealthController::class)->name('health');` (tanpa middleware `web`, sebelum group webhooks).

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/HealthEndpointTest.php`
Expected: PASS semua.

---

### Task 2: Heartbeat queue worker lewat event Looping

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Test: `tests/Feature/Ops/QueueOperationsTest.php`

**Interfaces:**
- Consumes: `OpsHeartbeat::workerPing()` dari Task 1, `OpsHeartbeat::WORKER_KEY`.
- Produces: listener event `Illuminate\Queue\Events\Looping` yang memanggil `workerPing()`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Ops/QueueOperationsTest.php`:

```php
<?php

namespace Tests\Feature\Ops;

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
}
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/QueueOperationsTest.php`
Expected: FAIL karena heartbeat worker belum terdaftar.

- [ ] **Step 3: Implementasi listener**

Di `app/Providers/AppServiceProvider.php` import `App\Services\Ops\OpsHeartbeat` dan `Illuminate\Support\Facades\Queue`; di `boot()` tambahkan `Queue::looping(fn () => app(OpsHeartbeat::class)->workerPing());`. Jangan ubah logika rate limiter/hardening production yang sudah ada.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/QueueOperationsTest.php`
Expected: PASS.

---

### Task 3: Command `ops:monitor`, email alert failed jobs, dan jadwal scheduler

**Files:**
- Create: `app/Console/Commands/MonitorOps.php`
- Create: `app/Mail/OpsFailedJobsAlert.php`
- Create: `resources/views/emails/ops/failed-jobs-alert.blade.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/Ops/OpsMonitorTest.php`

**Interfaces:**
- Consumes: `OpsHeartbeat::schedulerPing()`, `Cache`, `DB`, `Mail`, `Log`, config `ops.alert_email`.
- Produces:
  - Command `ops:monitor` (`MonitorOps::ALERTED_KEY = 'ops:monitor:alerted-failed-jobs'`).
  - Mailable `App\Mail\OpsFailedJobsAlert(public readonly int $failedJobCount, public readonly string $detectedAt)` dengan subject `'Peringatan: '.$failedJobCount.' failed queue job'` dan view `emails.ops.failed-jobs-alert`.
  - Scheduler: `Schedule::command('ops:monitor')->everyMinute()->withoutOverlapping();`.

- [ ] **Step 1: Tulis test yang gagal**

Buat `tests/Feature/Ops/OpsMonitorTest.php`:

```php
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

        $this->assertMatchesRegularExpression('/\* \* \* \* \*[^\n]*ops:monitor/', $output);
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
```

Catatan implementer: bila format `schedule:list` menampilkan command tanpa prefix `* * * * *` persis seperti regex di atas, sesuaikan regex hanya sebatas mencocokkan jadwal tiap menit dan nama `ops:monitor`; jangan melonggarkan assertion lain.

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/OpsMonitorTest.php`
Expected: FAIL (command `ops:monitor` belum ada).

- [ ] **Step 3: Implementasi command, mailable, view, dan jadwal**

`app/Console/Commands/MonitorOps.php`: extends `Command`; `public const ALERTED_KEY = 'ops:monitor:alerted-failed-jobs';`, `protected $signature = 'ops:monitor';`, `protected $description` singkat; `handle(OpsHeartbeat $heartbeat): int`:
1. `$heartbeat->schedulerPing();`
2. `$current = DB::table((string) config('queue.failed.table', 'failed_jobs'))->pluck('id')->map(fn ($id): string => (string) $id)->all();`
3. `$alerted = Cache::get(self::ALERTED_KEY, []);` anggap array kosong bila bukan array; normalisasi string.
4. `$new = array_values(array_diff($current, $alerted));`
5. Bila `$new !== []`: `Log::critical('Failed queue jobs detected.', ['count' => count($new)]);` lalu bila `config('ops.alert_email')` string non-kosong, `try { Mail::to($email)->send(new OpsFailedJobsAlert(count($new), now()->toDateTimeString())); } catch (Throwable) { Log::error('Failed to send ops failed jobs alert email.'); }`.
6. `Cache::forever(self::ALERTED_KEY, $current);`
7. `return self::SUCCESS;`

`app/Mail/OpsFailedJobsAlert.php`: ikuti pola `OrderShipped`; `build(): Mailable` mengembalikan `$this->subject('Peringatan: '.$this->failedJobCount.' failed queue job')->view('emails.ops.failed-jobs-alert')->with(['failedJobCount' => $this->failedJobCount, 'detectedAt' => $this->detectedAt]);`.

`resources/views/emails/ops/failed-jobs-alert.blade.php`: HTML sederhana (UTF-8) yang menampilkan jumlah failed job, waktu deteksi, dan arahan menjalankan `php artisan queue:failed` / `php artisan queue:retry`; tidak ada payload/exception.

`routes/console.php`: tambahkan `Schedule::command('ops:monitor')->everyMinute()->withoutOverlapping();` tanpa mengubah dua `Schedule::job` yang ada.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/OpsMonitorTest.php`
Expected: PASS semua.

---

### Task 4: Retry dan backoff job antrean

**Files:**
- Modify: `app/Jobs/SendOrderNotification.php`
- Modify: `app/Jobs/ReconcilePendingPayments.php`
- Modify: `app/Jobs/ReleaseExpiredReservations.php`
- Test: `tests/Feature/Ops/QueueOperationsTest.php` (extend)

**Interfaces:**
- Consumes: tiga kelas job yang sudah ada.
- Produces: properti publik `$tries` dan `$backoff` pada tiap job.

- [ ] **Step 1: Tambah test yang gagal**

Tambahkan method berikut ke `tests/Feature/Ops/QueueOperationsTest.php` (import `App\Jobs\ReconcilePendingPayments`, `App\Jobs\ReleaseExpiredReservations`, `App\Jobs\SendOrderNotification`):

```php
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
```

- [ ] **Step 2: Jalankan test untuk memastikan gagal**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/QueueOperationsTest.php`
Expected: FAIL (properti belum ada / nilainya null).

- [ ] **Step 3: Implementasi properti retry/backoff**

- `SendOrderNotification`: `public int $tries = 5;` dan `/** @var array<int, int> */ public array $backoff = [30, 120, 300, 900];`.
- `ReconcilePendingPayments` dan `ReleaseExpiredReservations`: `public int $tries = 3;` dan `/** @var array<int, int> */ public array $backoff = [60, 300];`.

Jangan mengubah payload, idempotensi, atau logika handle.

- [ ] **Step 4: Jalankan test untuk memastikan lulus**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Ops/QueueOperationsTest.php`
Expected: PASS semua (heartbeat + retry/backoff).

---

### Task 5: `.env.example` dan template deployment

**Files:**
- Modify: `.env.example`
- Create: `deploy/supervisor/thrift-worker.conf`
- Create: `deploy/nginx/thrift.conf`
- Create: `deploy/cron/thrift-scheduler`

**Interfaces:**
- Tidak ada kode aplikasi baru; file ini adalah template yang dirujuk runbook Task 6.

- [ ] **Step 1: Update `.env.example`**

Tambahkan `PRODUCT_MEDIA_DISK=public` (dekat `FILESYSTEM_DISK`) dan `OPS_ALERT_EMAIL=`; tambahkan `AWS_ENDPOINT=` dan `AWS_URL=` di dekat variabel AWS lain. Jangan menaruh kredensial atau nilai production nyata.

- [ ] **Step 2: Buat template Supervisor, Nginx, dan cron**

`deploy/supervisor/thrift-worker.conf`:
- `[program:thrift-worker]`, `process_name=%(program_name)s_%(process_num)02d`
- `command=/usr/bin/php /var/www/thrift/artisan queue:work redis --sleep=3 --tries=5 --max-time=3600 --max-jobs=1000`
- `user=www-data`, `numprocs=1`, `autostart=true`, `autorestart=true`, `stopasgroup=true`, `killasgroup=true`, `stopwaitsecs=60`, `redirect_stderr=true`
- `stdout_logfile=/var/www/thrift/storage/logs/worker.log`, `stdout_logfile_maxbytes=10MB`, `stdout_logfile_backups=5`

`deploy/nginx/thrift.conf`:
- Server port 80 → `return 301 https://$host$request_uri;`
- Server port 443 `ssl http2`, `root /var/www/thrift/public;`, `index index.php;`, `charset utf-8;`, `client_max_body_size 12m;`, placeholder `ssl_certificate`/`ssl_certificate_key` `/etc/letsencrypt/live/example.com/...`, `ssl_protocols TLSv1.2 TLSv1.3;`.
- `location / { try_files $uri $uri/ /index.php?$query_string; }`
- Static assets `/build/` dan ekstensi `js|css|png|jpg|jpeg|gif|svg|webp|woff2` dengan `expires 1y` + `Cache-Control "public, immutable"` dan `try_files $uri =404`.
- `location = /favicon.ico` dan `location = /robots.txt` tanpa log.
- `location ~ /\.(?!well-known).* { deny all; }`
- `location ~ \.php$` dengan `fastcgi_pass unix:/run/php/php8.4-fpm.sock;`, `fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;`, `fastcgi_param HTTPS $https if_not_empty;`, `include fastcgi_params;`, `fastcgi_read_timeout 60s;`.
- Comment bahwa header keamanan lain dipasang middleware aplikasi dan domain/path/socket harus disesuaikan.

`deploy/cron/thrift-scheduler`:
```cron
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
* * * * * www-data /usr/bin/php /var/www/thrift/artisan schedule:run >> /dev/null 2>&1
```

- [ ] **Step 3: Verifikasi file**

Run: `Get-Content deploy\supervisor\thrift-worker.conf, deploy\nginx\thrift.conf, deploy\cron\thrift-scheduler; Select-String -Path .env.example -Pattern 'OPS_ALERT_EMAIL|PRODUCT_MEDIA_DISK|AWS_ENDPOINT|AWS_URL'`
Expected: semua file ada, tidak ada secret nyata, path/command konsisten dengan runbook.

---

### Task 6: Runbook operasional production

**Files:**
- Create: `docs/operations/production-runbook.md`

**Interfaces:**
- Merujuk konfigurasi dari Task 1–5: `/health`, `ops:monitor`, heartbeat, `OPS_ALERT_EMAIL`, `deploy/*`.

- [ ] **Step 1: Tulis runbook**

Buat `docs/operations/production-runbook.md` (bahasa Indonesia, UTF-8) dengan bagian:
1. Ringkasan komponen: Nginx, PHP-FPM, PostgreSQL, Redis, Supervisor worker, cron scheduler, S3-compatible storage, mail provider, Midtrans.
2. Environment production wajib: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `APP_KEY`, `DB_CONNECTION=pgsql` + kredensial DB, `REDIS_HOST`/`REDIS_PASSWORD`/`REDIS_PORT`, `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis`, `SESSION_DRIVER=redis` (atau database), `FILESYSTEM_DISK=s3`, `PRODUCT_MEDIA_DISK=s3`, `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT`, `MAIL_*`, `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_MERCHANT_ID`, `MIDTRANS_IS_PRODUCTION=true`, `OPS_ALERT_EMAIL`. Tegaskan tidak ada secret di repo; `config:cache` membutuhkan env tersedia saat cache dibuat.
3. Instalasi server: permission `storage/` dan `bootstrap/cache/`, pasang template Supervisor (`/etc/supervisor/conf.d/thrift-worker.conf`), Nginx (`/etc/nginx/sites-available/thrift.conf` + symlink + reload), cron (`/etc/cron.d/thrift-scheduler`), PHP-FPM 8.4.
4. Alur deploy: backup DB, maintenance mode opsional, ambil kode, `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`, `php artisan optimize`, `php artisan queue:restart`, keluar maintenance, verifikasi `php artisan schedule:list`, `curl -fsS https://<domain>/health`, smoke test webhook/guest/customer/admin.
5. Rollback: kembalikan rilis kode sebelumnya, `composer install --no-dev --optimize-autoloader`, rebuild cache, `queue:restart`; rollback migrasi hanya bila aman dan setelah backup (`migrate:rollback --step=N`), utamakan perbaikan forward; restore DB backup sebagai upaya terakhir dengan downtime.
6. Queue, scheduler, failed jobs: `supervisorctl status/restart thrift-worker:*`, `php artisan queue:restart` setelah deploy, `php artisan queue:failed`, `queue:retry all`, `queue:forget <id>`, `queue:flush` (hati-hati), log worker `storage/logs/worker.log`, `php artisan schedule:list`, cron scheduler, penjelasan heartbeat dan alert `OPS_ALERT_EMAIL`.
7. Health check: `/up` liveness vs `/health` readiness, arti tiap boolean, contoh response sehat/tidak sehat, saran monitor eksternal tiap menit yang alert bila non-200, larangan menambah detail sensitif ke response.
8. Backup dan restore: PostgreSQL `pg_dump -Fc` harian + retensi/offsite, S3 versioning/lifecycle, `.env`/`APP_KEY` di secret manager, Redis bukan source of truth, langkah restore DB (`pg_restore`) dan verifikasi.
9. Monitoring: `/health` eksternal, alert failed jobs, log aplikasi (`LOG_LEVEL=warning`/`error`), disk space, sertifikat TLS, Redis/Postgres/worker.
10. Checklist verifikasi production nyata (yang belum bisa dijalankan lokal): Redis cache/queue/session, S3 upload + `checks.storage=true`, Supervisor auto-restart, cron scheduler heartbeat, `/health` 200 lewat HTTPS dengan HSTS/secure cookie, mail provider kirim email + alert ops, PostgreSQL clean migration, backup/restore rehearsal. Sebutkan bahwa topologi default TLS di Nginx; bila TLS di load balancer, pastikan Nginx meneruskan HTTPS/IP klien atau konfigurasi trusted proxies saat deployment.

- [ ] **Step 2: Review konsistensi**

Periksa bahwa semua nama command/env/path di runbook sama dengan kode dan template Task 1–5: `/health`, `/up`, `ops:monitor`, `OPS_ALERT_EMAIL`, `deploy/supervisor/thrift-worker.conf`, `deploy/nginx/thrift.conf`, `deploy/cron/thrift-scheduler`.

---

### Task 7: Verifikasi penuh dan update `note.md`

**Files:**
- Modify: `note.md`

**Interfaces:**
- Tidak ada interface baru.

- [ ] **Step 1: Jalankan verifikasi standar berurutan**

Run:
```powershell
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe vendor\bin\pint --test
C:\xampp\php\php.exe vendor\bin\phpstan analyse --no-progress
npm run build
```
Expected: semua test lulus, Pint passed, PHPStan 0 errors, build passed. Jika Pint melaporkan file baru, jalankan `C:\xampp\php\php.exe vendor\bin\pint <file>` lalu ulangi `pint --test`.

- [ ] **Step 2: Verifikasi manual lokal**

Run:
```powershell
C:\xampp\php\php.exe artisan schedule:list
C:\xampp\php\php.exe artisan ops:monitor
C:\xampp\php\php.exe artisan route:list --path=health
curl.exe -s -i http://127.0.0.1:8000/health
```
Expected: `schedule:list` memuat `ops:monitor` tiap menit + dua job; `ops:monitor` sukses dan mengisi heartbeat scheduler; `route:list` menunjukkan `GET health`; `/health` mengembalikan JSON dari `HealthChecker` (200 bila worker+scheduler hidup; 503 dengan `scheduler=true` dan `queue_worker=false` bila hanya scheduler ping yang dijalankan lokal — catat hasil nyata, jangan mengklaim 200 bila worker lokal tidak berjalan).

- [ ] **Step 3: Update `note.md`**

Tambahkan bagian `### Operasional production` di `Yang sudah dilakukan` yang merangkum: `/health` + 6 pengecekan boolean, heartbeat worker (`Queue::looping`) dan scheduler (`ops:monitor` tiap menit), monitoring failed jobs dengan alert email sinkron `OPS_ALERT_EMAIL` tanpa payload/secret, retry/backoff job (`SendOrderNotification` 5/[30,120,300,900]; `ReconcilePendingPayments` dan `ReleaseExpiredReservations` 3/[60,300]), `config/ops.php`, template `deploy/` Supervisor/Nginx/cron, dan runbook `docs/operations/production-runbook.md`. Perbarui jumlah test/assertions di `Verifikasi terakhir` sesuai hasil nyata. Di `Yang belum dilakukan` bagian `Queue dan production operations`, tandai bagian yang sudah disiapkan (kode, config, runbook) dan sisakan dengan jelas verifikasi infrastructure production nyata (Redis, S3, Nginx/PHP-FPM, Supervisor/cron berjalan, mail provider, PostgreSQL clean migration, backup/restore rehearsal). Perbarui `Urutan pekerjaan berikutnya` agar tidak lagi menempatkan pekerjaan yang sudah selesai sebagai item berikutnya.

- [ ] **Step 4: Review fresh-context (opsional tapi disarankan)**

Minta subagent reviewer memeriksa perubahan baru terhadap spec/plan; tindak lanjuti temuan blocking, lalu ulangi verifikasi Step 1 bila ada perubahan kode.
