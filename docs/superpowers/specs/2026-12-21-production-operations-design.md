# Production Operations Readiness — Design

**Tanggal:** 2026-12-21
**Status:** Menunggu approval
**Item roadmap:** Queue, scheduler, failed jobs, health check, storage, dan deployment operations (SPEC Epic F; `architecture.md` §11 dan §15)

## Intent dan Why

Sistem sudah memiliki queue job (email transaksional, release reservation, rekonsiliasi pembayaran), scheduler, dan tabel `failed_jobs`, tetapi belum bisa dioperasikan dengan aman di production:

- Belum ada readiness check yang membuktikan database, cache/Redis, storage, queue worker, scheduler, dan route webhook benar-benar hidup.
- Tidak ada heartbeat, sehingga worker atau scheduler yang mati tidak terdeteksi.
- Failed jobs tersimpan tetapi tidak ada monitoring atau alert.
- Job antrean belum mendeklarasikan retry dan backoff.
- Belum ada contoh konfigurasi Supervisor/Nginx/cron maupun runbook deploy, backup, dan rollback.

Tujuan item ini adalah membuat aplikasi siap dioperasikan di production dan menyediakan konfigurasi serta runbook yang bisa dijalankan tim ops.

## Goals

1. Endpoint `GET /health` (readiness) yang mengembalikan status boolean untuk database, cache, storage media produk, heartbeat queue worker, heartbeat scheduler, dan keberadaan route webhook Midtrans.
2. Heartbeat queue worker dan scheduler yang bisa diverifikasi health check.
3. Monitoring failed jobs terjadwal: log critical dan email alert ke alamat ops bila dikonfigurasi, tanpa payload atau detail sensitif, dan tidak spam untuk kegagalan yang sama.
4. Retry dan backoff eksplisit pada seluruh job antrean aplikasi.
5. Contoh konfigurasi production: Supervisor untuk queue worker, Nginx + PHP-FPM, dan cron scheduler.
6. Runbook production: environment variables, langkah deploy, verifikasi scheduler dan health check, triage failed jobs, backup/restore, rollback, dan daftar verifikasi yang harus dilakukan di environment production nyata.
7. Test otomatis untuk health check, heartbeat, monitoring failed jobs, konfigurasi retry job, dan registrasi scheduler.

## Non-goals

- Tidak melakukan deployment atau provisioning server nyata (tidak ada Ansible/Terraform/Docker).
- Tidak mengubah Redis/S3/Nginx/mail provider di mesin lokal; Redis tidak berjalan lokal dan tetap begitu.
- Tidak menambah dependency baru (tanpa Sentry, Pulse, atau package monitoring lain).
- Tidak membuat UI admin untuk failed jobs; operasional memakai Artisan dan endpoint health.
- Tidak menghapus failed jobs otomatis.
- Tidak menyentuh alur checkout, inventory, payment, Midtrans, atau 2FA yang sudah ada.
- Tidak melakukan Midtrans Sandbox smoke test atau browser/responsive smoke test (item roadmap terpisah).

## Constraints

- Laravel 13, PHP 8.4+; lokal MariaDB, production PostgreSQL; cache/queue/lock Redis di production; Nginx + PHP-FPM + Supervisor.
- Test lokal tidak boleh bergantung pada Redis atau layanan eksternal (`phpunit.xml`: cache array, queue sync, mail array, DB test MariaDB).
- Health check publik tidak boleh menampilkan credential, nama host internal, pesan exception, atau detail konfigurasi.
- Alert email dan log tidak boleh memuat payload failed job atau pesan exception yang mungkin berisi data sensitif.
- Perubahan tidak boleh merusak perilaku customer/checkout/Midtrans/inventory dan tidak boleh ada commit tanpa instruksi user.

## Approaches

1. **Aplikasi siap-ops + config deploy + runbook (dipilih)** — health endpoint, heartbeat, monitor failed jobs, retry/backoff job, contoh config Supervisor/Nginx/cron, runbook, dan test. Tanpa dependency baru, bisa diverifikasi lokal; Redis/S3/Nginx nyata diverifikasi saat deployment.
2. **Monitoring eksternal saja** — uptime monitor/Sentry + checklist. Tidak menambah kode, tetapi kriteria SPEC (health check database/Redis/storage, monitor failed jobs) tidak terpenuhi dari aplikasi dan butuh akun eksternal.
3. **Otomasi provisioning penuh** — Ansible/Terraform/Docker Compose. Bertentangan dengan keputusan proyek (tanpa Docker/Sail), scope besar, dan tidak bisa diuji tanpa server.

## Desain

### 1. Health endpoint

- Route `GET /health` bernama `health`, didaftarkan di `bootstrap/app.php` pada closure `then` (di luar middleware `web`) agar probe tidak membuat session/cookie.
- Single-action controller memakai service `App\Services\Ops\HealthChecker`.
- Response JSON:
  - Sehat: HTTP 200 `{"status":"ok","checks":{"database":true,"cache":true,"storage":true,"queue_worker":true,"scheduler":true,"webhook_route":true}}`
  - Tidak sehat: HTTP 503 `{"status":"unhealthy","checks":{...}}`
- Hanya boolean; tidak ada pesan error, nama koneksi, host, credential, atau stack trace. Header `Cache-Control: no-store`.
- Pengecekan:
  - `database`: query ringan `select 1` pada koneksi default.
  - `cache`: tulis/baca/hapus key acak pada cache store default (di production berarti Redis).
  - `storage`: tulis/baca/hapus file sementara pada disk `config('filesystems.product_media_disk')` (S3 di production, public/local di lokal).
  - `queue_worker`: heartbeat worker masih segar.
  - `scheduler`: heartbeat scheduler masih segar.
  - `webhook_route`: route bernama `webhooks.midtrans` ada dengan method POST dan URI `webhooks/midtrans`.
- Semua pengecekan dibungkus try/catch; kegagalan apa pun menjadi `false`.
- `/up` bawaan Laravel tetap ada sebagai liveness check.

### 2. Heartbeat worker dan scheduler

- Service `App\Services\Ops\OpsHeartbeat` mengelola key cache `ops:heartbeat:queue-worker` dan `ops:heartbeat:scheduler`, berisi timestamp Unix, dengan method `workerPing()`, `schedulerPing()`, `isWorkerAlive()`, `isSchedulerAlive()`.
- Batas umur heartbeat default 180 detik (bisa dioverride lewat `config('ops.heartbeat_max_age')`). Heartbeat dianggap hidup bila timestamp ada dan `now - timestamp <= max_age`.
- Worker: listener `Queue::looping` didaftarkan di `AppServiceProvider::boot()`; setiap iterasi loop `queue:work` memanggil `workerPing()`. Worker idle tetap ping karena `Looping` dipancarkan setiap siklus polling.
- Scheduler: command `ops:monitor` dijalankan scheduler setiap menit dengan `withoutOverlapping()`; setiap eksekusi memanggil `schedulerPing()`. Karena command berjalan langsung di proses scheduler (bukan di-queue), heartbeat tetap terkirim walaupun queue worker mati.

### 3. Monitoring failed jobs (`ops:monitor`)

- Command `App\Console\Commands\MonitorOps` dengan signature `ops:monitor`.
- Selalu memanggil `schedulerPing()`.
- State disimpan di cache key `ops:monitor:alerted-failed-jobs` berisi daftar ID baris (`failed_jobs.id`) failed job yang sudah di-alert; setiap run menyimpan daftar ID yang saat ini ada di tabel failed jobs, sehingga ID yang sudah dihapus otomatis hilang dari state.
- Alur:
  1. Ambil `$current` = seluruh ID baris di tabel failed jobs (`config('queue.failed.table')`).
  2. `$alerted` = daftar ID di cache (array kosong pada run pertama); `$new` = ID di `$current` yang tidak ada di `$alerted`.
  3. Bila `$new` tidak kosong: `Log::critical('Failed queue jobs detected.', ['count' => $count])` lalu, bila `config('ops.alert_email')` terisi, kirim `App\Mail\OpsFailedJobsAlert` secara sinkron (bukan di-queue) ke alamat tersebut. Isi email hanya jumlah kegagalan dan arahan menjalankan `php artisan queue:failed`; tidak memuat payload, exception, atau secret.
  4. Simpan `$current` ke cache.
- Memakai daftar ID baris (bukan timestamp) agar kegagalan yang tercatat pada detik yang sama dengan pengecekan tetap terdeteksi dan tidak terlewat. Retry yang gagal lagi menghasilkan baris failed job baru dengan ID baru sehingga kembali ter-alert.
- Kegagalan mengirim email ditangkap, dicatat sebagai error tanpa detail sensitif, dan tidak menghentikan scheduler.
- Run pertama menganggap seluruh failed job yang ada sebagai baru dan mengirim satu alert bila ada; run berikutnya hanya untuk ID baris baru. Jika cache dibersihkan, satu alert ulang untuk backlog yang ada dapat terjadi (dapat diterima).
- Bila `OPS_ALERT_EMAIL` kosong, hanya log critical yang dicatat.

### 4. Retry dan backoff job

- `SendOrderNotification`: `$tries = 5`, `$backoff = [30, 120, 300, 900]`.
- `ReconcilePendingPayments` dan `ReleaseExpiredReservations`: `$tries = 3`, `$backoff = [60, 300]`.
- Payload job tetap hanya ID/tipe atau parameter non-sensitif; tidak ada secret yang ditambahkan.
- Idempotensi yang sudah ada (delivery record + lock, transaksi inventory, rekonsiliasi) tetap menjadi pengaman retry.

### 5. Konfigurasi dan config aplikasi

- `config/ops.php`: `alert_email` (`OPS_ALERT_EMAIL`, default null) dan `heartbeat_max_age` (default 180).
- `.env.example`: tambah `OPS_ALERT_EMAIL=`, `PRODUCT_MEDIA_DISK=public`, `AWS_ENDPOINT=`, `AWS_URL=`; nilai production didokumentasikan di runbook, bukan dijadikan default `.env.example` lokal.
- `routes/console.php`: tambah `Schedule::command('ops:monitor')->everyMinute()->withoutOverlapping();` di samping dua jadwal yang sudah ada.
- Contoh file:
  - `deploy/supervisor/thrift-worker.conf` — program `queue:work redis` dengan autostart/autorestart, opsi aman untuk graceful restart, log terotasi.
  - `deploy/nginx/thrift.conf` — redirect HTTP ke HTTPS, TLS, root `public`, front controller Laravel, `fastcgi_param HTTPS $https if_not_empty`, blokir file tersembunyi, cache aset build.
  - `deploy/cron/thrift-scheduler` — `schedule:run` setiap menit.
- Runbook `docs/operations/production-runbook.md` memuat: daftar environment variable production, instalasi komponen, langkah deploy dan rollback, backup/restore (PostgreSQL, S3, `.env`/`APP_KEY`), operasi queue/scheduler/failed jobs, health check, monitoring, dan checklist verifikasi infrastructure nyata yang belum bisa dijalankan lokal.
- Jika TLS berakhir di load balancer, runbook mewajibkan Nginx meneruskan skema HTTPS/IP klien dengan benar atau konfigurasi trusted proxies saat deployment; topologi default adalah TLS langsung di Nginx.

### 6. Test

- `tests/Feature/Ops/HealthEndpointTest.php`: response sehat 200 dengan semua check true; 503 saat heartbeat worker/scheduler hilang atau basi; storage gagal terdeteksi; response tanpa session cookie, tanpa detail error/secret, `Cache-Control: no-store`.
- `tests/Feature/Ops/OpsMonitorTest.php`: command mengirim heartbeat scheduler; failed job baru memicu log critical dan email ke `OPS_ALERT_EMAIL`; run kedua tidak mengirim ulang; failed job baru berikutnya memicu alert baru; email/log tidak memuat payload/exception sensitif; tanpa email hanya log.
- `tests/Feature/Ops/QueueOperationsTest.php`: event `Looping` memperbarui heartbeat worker; ketiga job memiliki `$tries`/`$backoff` sesuai; `schedule:list` memuat `ops:monitor` dan dua job scheduler yang sudah ada; heartbeat basi dianggap mati.
- Full verification: `artisan test`, `pint --test`, `phpstan`, `npm run build`; cek manual lokal `php artisan schedule:list`, `php artisan ops:monitor`, dan request `/health` pada server lokal.

## Keputusan yang Diambil

- Health check publik hanya boolean; tanpa token terpisah agar mudah dipakai uptime monitor eksternal dan tidak membuka detail internal.
- Alert failed jobs dikirim sinkron dari scheduler agar tetap terkirim walau queue worker bermasalah.
- Monitoring memakai cache untuk state deduplikasi; tidak menambah tabel/migrasi baru.
- Contoh config memakai path `/var/www/thrift`, user `www-data`, PHP-FPM socket `/run/php/php8.4-fpm.sock`, dan domain placeholder yang harus disesuaikan saat deployment.

## Yang Perlu Diverifikasi di Production (di luar lokal)

- Redis nyata: cache, queue, session (bila dipilih), dan lock berjalan; heartbeat worker/scheduler terisi.
- S3-compatible storage: upload media dan pemeriksaan storage di `/health` berhasil.
- Nginx + PHP-FPM + HTTPS: forced HTTPS, HSTS, secure cookie, dan `/health` dapat diakses monitor.
- Supervisor dan cron benar-benar menjalankan worker/scheduler setelah reboot.
- Mail provider mengirim email transaksional dan alert ops.
- PostgreSQL clean migration, backup, dan restore rehearsal.
