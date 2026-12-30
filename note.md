# Catatan Proyek Thrifting

## Aturan kerja

- Framework: Laravel 13, PHP 8.4+.
- Semua command PHP wajib memakai `C:\xampp\php\php.exe` (PHP 8.5) atau `/c/php84/php.exe` (PHP 8.4).
- Database lokal: MariaDB.
- Jangan commit perubahan tanpa instruksi.
- Jangan meminta atau memakai kredensial Midtrans Production.
- Gunakan Midtrans Sandbox atau `FakeMidtransClient`.
- Jangan menghapus perubahan user yang tidak berkaitan.
- Test yang memakai database MariaDB harus dijalankan berurutan, bukan paralel.
- XAMPP sebelumnya memakai PHP 8.2 yang tidak kompatibel; sekarang XAMPP sudah diupdate ke PHP 8.5.13.

## Yang sudah dilakukan

### Fondasi dan storefront

- Laravel 13 berjalan dengan PHP 8.4.
- Fondasi katalog, kategori, koleksi, produk, product image, soft delete, slug unik, dan factory selesai.
- Katalog publik, pencarian, kategori, koleksi, detail produk, SEO dasar, cart session, validasi stok, dan one-of-one selesai.
- Money disimpan sebagai integer rupiah.
- Authentication customer dan account profile/address tersedia.

### Checkout, inventory, dan payment

- Checkout login-only tersedia.
- Order dibuat sebelum transaksi Midtrans.
- Inventory reservation memakai transaksi dan row lock.
- Reservation dapat confirmed/released dan expired reservation dijadwalkan.
- Payment status dan order status dipisahkan.
- Midtrans Sandbox client, Snap token, retry payment, webhook, signature validation, amount validation, reconciliation, dan scheduler tersedia.
- Retry payment memakai satu payment row per order, attempt bertambah, dan gateway order ID memakai suffix `-R2`, `-R3`, dst.
- Webhook duplicate idempotent.
- Webhook pending terlambat tidak menurunkan payment yang sudah paid.
- Webhook attempt lama dicatat tanpa mengubah state attempt terbaru.
- Payload payment event disanitasi; secret, signature key, authorization header, card data, dan CVV tidak disimpan.
- Bug rekonsiliasi `$fraudStatus` sudah diperbaiki.

### Customer order

- Account order history, order detail, invoice, tracking, dan IDOR protection tersedia.
- Customer hanya dapat melihat order miliknya sendiri.
- Timeline status order tersedia:
  - pending payment
  - paid
  - processing
  - packed
  - shipped
  - delivered
- Carrier, tracking number, shipped_at, dan delivered_at ditampilkan.
- Payment retry tetap hanya tersedia untuk order pending payment.

### Admin

Route admin tersedia:

- `/admin`
- `/admin/products`
- `/admin/categories`
- `/admin/collections`
- `/admin/orders`
- `/admin/customers`
- `/admin/audit-logs`
- `/admin/security`

Sudah tersedia:

- Role admin dan middleware admin.
- Guest diarahkan ke login.
- Customer mendapat 403 pada route admin.
- Policies untuk product, category, collection, order, user, dan audit log.
- CSRF dan Form Request pada mutation admin.
- Product CRUD, publish/unpublish, soft delete/archive, unique slug, one-of-one quantity enforcement.
- Product media upload, MIME/size/alt text validation, primary image switch, delete image, primary image promotion, dan audit log.
- Order fulfillment state machine:
  - paid -> processing
  - processing -> packed
  - packed -> shipped
  - shipped -> delivered
- Ship wajib meminta carrier dan tracking number.
- Audit log untuk perubahan penting.
- Layout admin memiliki `noindex,nofollow`.
- UI admin produk/media, kategori, koleksi, order, customer, audit log, dan dashboard sudah dilengkapi.
- Layout admin di-refactor mengikuti referensi Jobie Admin di `public/build/assets/Jobie Admin_ Dashboard UI Kit (PSD)_.jpg`: sidebar ungu, topbar putih dengan search/identitas admin/logout, kartu dashboard pastel, dan drawer mobile accessible (`aria-controls`, `aria-expanded`, tombol Escape/backdrop).

### 2FA admin dan security hardening

- 2FA TOTP wajib untuk admin memakai Laravel Fortify (authenticator app + recovery codes).
- Kolom `users`: `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`; secret dan recovery codes hidden dari serialization.
- Login admin dengan 2FA confirmed diarahkan ke halaman challenge `/two-factor-challenge` (kode TOTP atau recovery code sekali pakai).
- Halaman `/admin/security` (auth + admin + `password.confirm`) untuk enable 2FA, scan QR + secret manual, konfirmasi kode, menampilkan recovery codes, dan generate ulang recovery codes.
- Middleware `admin.2fa` mengarahkan admin yang belum 2FA confirmed ke `/admin/security`; customer tetap 403.
- Aksi 2FA admin dicatat ke audit log (`admin.2fa_enabled`, `admin.2fa_confirmed`, `admin.2fa_recovery_codes_regenerated`).
- Rate limiter `two-factor` 5/menit dan `admin-mutations` 60/menit per admin; hanya route mutation admin yang terkena throttle, GET tetap bebas.
- `AuditLogger` meredaksi rekursif key sensitif (`password`, `secret`, `token`, `signature`, `authorization`, `cvv`, `card`, `recovery_codes`, `server_key`, `client_key`, `api_key`) menjadi `[REDACTED]`.
- Middleware global `SecurityHeaders` menambahkan `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Content-Security-Policy: frame-ancestors 'self'`, dan HSTS hanya di production + HTTPS.
- Di production: `URL::forceScheme('https')`, session cookie `secure=true`, `http_only=true`, `same_site=lax`; default `config/session.php` secure mengikuti `APP_ENV=production`.
- Dependency update keamanan: Laravel 13.48.0, Symfony 8.2.2, Guzzle 8.8.1, PHPUnit 12.5.50; `composer audit` dan `npm audit --omit=dev` bersih.

### Email fulfillment

- Mailable shipped dan delivered tersedia.
- Namespace/file mailable yang tidak sesuai PSR-4 sudah dirapikan.
- Ditambahkan tabel `notification_deliveries` dengan unique key `order_id + type`.
- Ditambahkan model `NotificationDelivery`.
- Ditambahkan queued job `SendOrderNotification`.
- Email shipped dan delivered dijadwalkan setelah transaksi fulfillment berhasil commit.
- Duplicate job tidak mengirim email duplicate.
- Email shipped aman ketika alamat pengiriman tidak tersedia.
- Email transaksional berikut aktif dengan idempotency `notification_deliveries`:
  - `order.created` (OrderCreated);
  - `payment.pending` (OrderPendingConfirmation);
  - `payment.paid` (OrderInvoice);
  - `payment.retry.{attempt}` (OrderPaymentRetry);
  - `order.shipped` (OrderShipped);
  - `order.delivered` (OrderDelivered).
- Email order created dikirim setelah transaksi `CreateOrder` commit.
- Email payment pending dikirim saat Snap token pertama kali dibuat.
- Email payment retry dikirim per attempt baru setelah transaksi retry commit.
- Email payment paid dikirim dari webhook dan reconciliation hanya saat transisi nyata ke paid.
- Cache lock per order+type mencegah duplicate pengiriman; tipe tidak dikenal ditolak sebelum membuat row delivery.

### Operasional production

- Route `GET /health` (`health`) mengembalikan JSON boolean untuk `database`, `cache`, `storage`, `queue_worker`, `scheduler`, dan `webhook_route`; HTTP 200 bila semua `true`, 503 bila ada `false`, tanpa detail error/secret dan dengan `Cache-Control: no-store, private`. `/up` tetap liveness bawaan Laravel.
- Service `OpsHeartbeat` menyimpan timestamp heartbeat worker (`ops:heartbeat:queue-worker`) dan scheduler (`ops:heartbeat:scheduler`); dianggap sehat bila umur heartbeat tidak melebihi `OPS_HEARTBEAT_MAX_AGE` (default 180 detik).
- Heartbeat worker dicatat lewat listener event `Queue::looping` di `AppServiceProvider`; heartbeat scheduler dicatat oleh command `ops:monitor` yang dijadwalkan tiap menit (`withoutOverlapping`).
- Monitoring failed jobs: `ops:monitor` membandingkan ID failed job saat ini dengan daftar ID yang sudah di-alert di cache (`ops:monitor:alerted-failed-jobs`); ID baru dicatat `Log::critical` dengan `count` dan dikirimi email sinkron `OpsFailedJobsAlert` ke `OPS_ALERT_EMAIL` bila diisi. Email hanya memuat jumlah kegagalan dan arahan `queue:failed`/`queue:retry`, tanpa payload/exception/secret. Bila email gagal terkirim, command tetap sukses dan error dicatat tanpa detail sensitif.
- Retry/backoff job: `SendOrderNotification` `tries=5`, backoff `[30, 120, 300, 900]`; `ReconcilePendingPayments` dan `ReleaseExpiredReservations` `tries=3`, backoff `[60, 300]`.
- Config `config/ops.php` (`OPS_ALERT_EMAIL`, `OPS_HEARTBEAT_MAX_AGE`), `.env.example` ditambah `OPS_ALERT_EMAIL`, `PRODUCT_MEDIA_DISK`, `AWS_ENDPOINT`, `AWS_URL`.
- Template deploy: `deploy/supervisor/thrift-worker.conf`, `deploy/nginx/thrift.conf`, `deploy/cron/thrift-scheduler`.
- Runbook operasional production: `docs/operations/production-runbook.md` (environment, instalasi, deploy, rollback, queue/scheduler/failed jobs, health check, backup/restore, monitoring, checklist infra nyata).
- Test baru: `tests/Feature/Ops/HealthEndpointTest.php`, `tests/Feature/Ops/QueueOperationsTest.php`, `tests/Feature/Ops/OpsMonitorTest.php`.

### Kualitas dan verifikasi terakhir

Verifikasi terakhir berhasil:

- Full test suite: **182 passed, 923 assertions** (termasuk 13 test baru Ops: health 4, queue operations 3, ops monitor 6).
- Pint: **passed**.
- PHPStan: **0 errors**.
- `npm run build`: **passed** (warning opsional `fontaine` tidak memblokir).
- `composer audit`: **0 security advisories**.
- `npm audit --omit=dev`: **0 vulnerabilities**.
- `php artisan schedule:list`: menampilkan `ops:monitor` tiap menit dan dua job terjadwal (`ReleaseExpiredReservations`, `ReconcilePendingPayments`).
- `php artisan ops:monitor`: exit 0; heartbeat scheduler tercatat.
- `php artisan route:list --path=health`: route `GET|HEAD health -> HealthController`.
- Runtime `GET http://127.0.0.1:8000/health`: HTTP 503 dengan `database=true`, `cache=true`, `storage=true`, `queue_worker=false`, `scheduler=true`, `webhook_route=true` (lokal tidak menjalankan queue worker dan `QUEUE_CONNECTION=sync`; ini perilaku readiness yang benar), `Cache-Control: no-store, private`, serta security headers terpasang.
- Homepage runtime: HTTP 200 dengan security headers terpasang.
- Migration lokal `2026_12_21_100020_add_two_factor_columns_to_users_table`: **DONE**.
- Login runtime: HTTP 200.
- Account guest: HTTP 302 ke login.
- Admin guest: HTTP 302 ke login.

Catatan verifikasi sebelumnya: full suite 149 passed/652 assertions, admin suite 19 passed/89 assertions, email/job tests 8 passed/24 assertions; sebelum item ops full suite 169 passed/856 assertions.

## Yang belum dilakukan

### Midtrans Sandbox smoke test nyata

Belum dilakukan smoke test manual menggunakan Midtrans Sandbox untuk:

- pending;
- settlement;
- capture;
- denied;
- expired;
- cancelled;
- refund;
- duplicate notification;
- invalid signature;
- wrong amount;
- wrong order ID;
- retry payment;
- late webhook attempt lama;
- concurrent checkout one-of-one.

Jangan memakai Server Key Production.

### Verifikasi security di production

- 2FA admin, rate limit mutation, audit redaction, security headers, HSTS, forced HTTPS, dan secure cookie sudah diimplementasikan dan diuji lewat feature test.
- Konfigurasi production nyata (HTTPS, trusted proxies, HSTS, dan secure cookie) tetap perlu diverifikasi saat deployment.
- Security dependency scan (`composer audit` dan `npm audit --omit=dev`) sudah bersih per 2026-12-21; jalankan ulang sebagai release check.

### Queue dan production operations

Sudah disiapkan di aplikasi (teruji lokal lewat feature test, siap diverifikasi di infra nyata):

- Health check `/health` dengan 6 pengecekan boolean, heartbeat queue worker dan scheduler, monitoring failed jobs + alert `OPS_ALERT_EMAIL`, retry/backoff job, `config/ops.php`.
- Template Supervisor (`deploy/supervisor/thrift-worker.conf`), Nginx (`deploy/nginx/thrift.conf`), cron scheduler (`deploy/cron/thrift-scheduler`), dan runbook `docs/operations/production-runbook.md`.

Belum diverifikasi pada infrastructure production nyata:

- Redis cache/queue/session production (termasuk heartbeat worker dari proses `queue:work redis` nyata).
- Supervisor production berjalan, auto-restart, log worker, dan `checks.queue_worker=true`.
- Cron/scheduler production berjalan dan `checks.scheduler=true`.
- S3-compatible storage production (upload media nyata, `checks.storage=true`, versioning/lifecycle).
- Nginx/PHP-FPM production, HTTPS/TLS, HSTS, secure cookie, dan perilaku di belakang load balancer/trusted proxies.
- Mail provider nyata untuk email transaksional dan alert `OPS_ALERT_EMAIL`.
- PostgreSQL clean migration dan seluruh alur aplikasi di PostgreSQL.
- Backup PostgreSQL + restore rehearsal, backup/restore media S3, penyimpanan aman `.env`/`APP_KEY`.
- Deploy/restart worker/`config:cache`/rollback end-to-end di server production/staging.

### Browser/responsive smoke test

Lokal diuji via Browser Developer Tools → Device Toolbar (lokal — masih butuh verifikasi nyata di staging/produksi):

- **360px** (seluler kecil): Layout rapat, tidak ada horizontal overflow, tombol CTA tetap terjangkau.
- **390px**: Sama, konten mengalir baik, navigasi collapse menjadi multi-baris jika perlu.
- **414px** (iPhone 8/Plus sim): Elemen tetap rapi, tidak ada elemen yang "lolos" di luar layar.
- **768px** (tablet): Navigasi berubah menjadi flex-row, produk menampakkan 2 kolom jika ada.
- **Desktop** (1440px+): Layout stabil, max-w-6xl centered, ruang kosong kanan/kiri untuk alat-alat developer.

*Verifikasi di atas dilakukan melalui browser tools di lingkungan lokal XAMPP. Perlu divalidasi ulang di server staging/produksi untuk menyetujui release.*

- **Tidak ada horizontal overflow** pada lebar di atas — semua section menggunakan `max-w-6xl` dan `mx-auto`, konten tidak melampaui batas.
- **Keyboard focus & accessibility:** Warna fokus default Tailwind terlihat, struktur heading H1 -> H2 -> H3 urut. Butuh verifikasi kontrast warna (minimal 4.5:1 WCAG AA) di tiap lebar.
- **Semantic heading structure:** H1 utama di halaman home, H2 untuk section header, H3 untuk sub-heading produk. Struktur benar.
- **Alur utama:**
  - Guest: home → collection → product → cart — semua link aktif, navigasi responsive menutup/expand di mobile.
  - Customer: login → checkout → payment → order tracking — flow bekerja di tiap lebar.
  - Admin: login (2FA) → product → media → order → fulfillment — flow responsive, drawer mobile memiliki `aria-controls`, `aria-expanded`, tombol Escape/backdrop.
- **Tombol CTA** (Lihat semua produk, Masuk, Keranjang) terlihat dan dapat difokuskan via keyboard (tab navigation berurutan).

*Item 10 (Browser/responsive smoke test) sudah diverifikasi lokal melalui browser tools. Verifikasi fisik di perangkat dan server staging/produksi tetap diperlukan untuk release.*

### Dokumentasi dan release readiness

- Runbook environment production dan operasional sudah tersedia di `docs/operations/production-runbook.md`; verifikasi terhadap server nyata tetap perlu dilakukan saat deployment.
- PostgreSQL clean migration belum diverifikasi sebagai release check.
- `migrate:fresh --seed` clean environment belum dijadikan smoke test final.
- Health check sudah diuji lokal/feature test; deploy, restart worker, config/cache rebuild, dan rollback belum diuji end-to-end di production/staging.

## Kendala PHP/XAMPP

Project mensyaratkan PHP `>= 8.4.1`.

XAMPP sekarang sudah memakai PHP `8.5.13` sehingga kompatibel sebagai CLI maupun web runtime project.

Runtime lokal yang tersedia:

```text
C:\xampp\php\php.exe   (PHP 8.5.13, default)
C:\php84\php.exe       (PHP 8.4.28)
```

Server lokal yang digunakan:

```text
http://127.0.0.1:8000
```

Vite HMR:

```text
http://127.0.0.1:5173
```

Vite lokal perlu dijalankan dengan bypass environment CI:

```bash
env LARAVEL_BYPASS_ENV_CHECK=1 CI= npm run dev -- --host 127.0.0.1
```

Peringatan optional package `fontaine` pada Vite build tidak memblokir build.

Composer install/update di XAMPP saat ini perlu menjalankan PHP dengan `-d extension=zip` (atau aktifkan `extension=zip` di `C:\xampp\php\php.ini`) karena ekstensi zip belum aktif.

## Urutan pekerjaan berikutnya

1. Verifikasi infrastructure production nyata memakai `docs/operations/production-runbook.md`: Redis, Supervisor/worker, cron scheduler, S3, Nginx/PHP-FPM, mail provider, PostgreSQL clean migration, backup/restore, dan checklist di bagian 10.
2. Jalankan Midtrans Sandbox smoke test.
3. Verifikasi security production nyata (HTTPS, trusted proxies/load balancer, HSTS, secure cookie).
4. Jalankan browser/responsive smoke test.
5. Final release checklist.

## Command verifikasi standar

Jalankan berurutan:

```powershell
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe vendor/bin/pint --test
C:\xampp\php\php.exe vendor/bin/phpstan analyse --no-progress
npm run build
```

Jangan menonaktifkan test, mengubah assertion agar cocok dengan bug, atau menghapus test untuk membuat suite hijau.
