# Admin 2FA, Security Hardening & Admin UI Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [x]`) syntax for tracking.

**Goal:** Wajibkan 2FA TOTP untuk admin, perkuat hardening (rate limit, audit redaction, headers/HTTPS/cookie, dependency audit), dan samakan UI admin dengan referensi Jobie Admin di `public/build/assets/Jobie Admin_ Dashboard UI Kit (PSD)_.jpg`.

**Architecture:** Memakai fitur 2FA bawaan Laravel Fortify (TOTP + recovery codes) dengan middleware admin tambahan dan halaman `/admin/security`. Hardening ditambahkan sebagai middleware/service terpisah. Layout admin bersama direfactor agar semua halaman admin mengikuti gaya referensi.

**Tech Stack:** Laravel 13, PHP 8.5 (XAMPP), Blade, Tailwind CSS 4, Alpine/vanilla JS, Fortify 1.45, MariaDB test DB `thrifting_test`.

**Spec:** `docs/superpowers/specs/2026-12-21-admin-2fa-hardening-design.md`

## Global Constraints

- Semua command PHP wajib memakai `C:\xampp\php\php.exe` (PHP 8.5.13, GD sudah aktif).
- Test yang memakai MariaDB dijalankan berurutan, bukan paralel.
- Jangan commit perubahan tanpa instruksi user.
- Jangan mengubah assertion test lama kecuali perilakunya memang sengaja berubah sesuai spec (mis. admin tanpa 2FA sekarang diarahkan ke `/admin/security`).
- Jangan menyimpan secret 2FA, recovery codes, atau data sensitif ke audit log/log biasa.
- Jangan merusak alur customer, checkout, Midtrans, atau inventory.
- Semua route admin memakai `noindex,nofollow` dan tetap di belakang auth + role admin.
- View harus mobile-first dan tidak menambah horizontal overflow.

## Review Focus

- Admin yang sudah login tapi belum 2FA tidak boleh bisa membuka resource admin lain (langsung URL pun harus redirect ke `/admin/security`).
- Recovery code hanya boleh terpakai sekali lalu diganti, dan kode TOTP invalid tidak boleh membuat user authenticated.
- Password confirmation tidak boleh membuat admin terkunci di loop redirect ketika pertama kali setup 2FA.
- Rate limit mutation admin tidak boleh memblokir navigasi GET admin normal.
- Layout admin baru tidak boleh menghilangkan `noindex,nofollow`, form logout, atau link navigasi yang dipakai test/operator.

---

### Task 1: Security headers + production HTTPS/cookie hardening

**Files:**
- Create: `app/Http/Middleware/SecurityHeaders.php`
- Modify: `bootstrap/app.php`
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `config/session.php`
- Test: `tests/Feature/Security/SecurityHeadersTest.php`

**Interfaces:**
- Produces: middleware global `SecurityHeaders` yang menambahkan header ke semua response; konfigurasi production di `AppServiceProvider::boot()`.

- [x] **Step 1: Write the failing test**

Buat `tests/Feature/Security/SecurityHeadersTest.php`:
- GET `/` → assert header `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy: camera=(), microphone=(), geolocation=()`, `Content-Security-Policy: frame-ancestors 'self'`.
- Dengan `$this->app['env'] = 'production'` dan request HTTPS (`$this->get('https://localhost/')` atau header `X-Forwarded-Proto` bila perlu) → assert `Strict-Transport-Security` ada dan mengandung `max-age=`.
- Di environment testing/local → `Strict-Transport-Security` tidak ada.

- [x] **Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Security/SecurityHeadersTest.php`
Expected: FAIL karena header belum ada.

- [x] **Step 3: Implement**

- `SecurityHeaders::handle(Request $request, Closure $next): Response` set header dasar; tambahkan HSTS hanya jika `app()->isProduction() && $request->isSecure()`.
- Register global di `bootstrap/app.php`: `$middleware->append(SecurityHeaders::class);`.
- `AppServiceProvider::boot()`: jika `$this->app->isProduction()`, panggil `URL::forceScheme('https')` dan set config session `secure=true`, `http_only=true`, `same_site='lax'`.
- `config/session.php`: default `secure` menjadi `env('SESSION_SECURE_COOKIE', env('APP_ENV') === 'production')`; pertahankan default `http_only=true`, `same_site=lax`.

- [x] **Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Security/SecurityHeadersTest.php`
Expected: PASS.

---

### Task 2: Audit log redaction for sensitive keys

**Files:**
- Modify: `app/Services/Audit/AuditLogger.php`
- Test: `tests/Feature/Admin/AuditLogRedactionTest.php`

**Interfaces:**
- Produces: `AuditLogger::record(...)` tetap signature sama; nilai pada key sensitif diganti string `[REDACTED]` secara rekursif sebelum disimpan ke kolom `changes`.

- [x] **Step 1: Write failing test**

Test membuat admin dan memanggil `AuditLogger::record($admin, 'test.redaction', null, [...])` dengan key nested:
`password`, `password_confirmation`, `token`, `snap_token`, `secret`, `two_factor_secret`, `two_factor_recovery_codes`, `signature_key`, `server_key`, `client_key`, `authorization`, `cvv`, `card_number`, `recovery_codes`.
Assert DB `audit_logs.changes` JSON: semua nilai sensitif = `[REDACTED]`; key aman seperti `name`, `status`, `note` tetap utuh. Test juga nested array.

- [x] **Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AuditLogRedactionTest.php`
Expected: FAIL karena nilai sensitif masih tersimpan.

- [x] **Step 3: Implement**

Di `AuditLogger`, tambah `private function redact(array $values): array` rekursif. Key dianggap sensitif jika lowercase-nya cocok daftar/contains: `password`, `secret`, `token`, `signature`, `authorization`, `cvv`, `card`, `recovery_codes`, `server_key`, `client_key`, `api_key`. Panggil `$this->redact($changes)` sebelum create.

- [x] **Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AuditLogRedactionTest.php`
Expected: PASS.

---

### Task 3: 2FA foundation (migration, User trait, Fortify config, auth views)

**Files:**
- Create: `database/migrations/2026_12_21_100020_add_two_factor_columns_to_users_table.php`
- Create: `resources/views/auth/two-factor-challenge.blade.php`
- Create: `resources/views/auth/confirm-password.blade.php`
- Modify: `app/Models/User.php`
- Modify: `config/fortify.php`
- Modify: `app/Providers/FortifyServiceProvider.php`
- Modify: `database/factories/UserFactory.php`
- Test: `tests/Feature/Auth/TwoFactorLoginTest.php`

**Interfaces:**
- Produces: user punya kolom `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at`; `User` memakai `TwoFactorAuthenticatable` dan `hasEnabledTwoFactorAuthentication()` tersedia; route Fortify `two-factor.login`, `two-factor.login.store`, `password.confirm`, `password.confirm.store` mengembalikan view aplikasi.

- [x] **Step 1: Write failing test**

Buat `tests/Feature/Auth/TwoFactorLoginTest.php` dengan helper `adminWithConfirmedTwoFactor()`:
- buat user admin password `rahasia123`; panggil `app(EnableTwoFactorAuthentication::class)($user)`; set `two_factor_confirmed_at = now()`; simpan.
- dapatkan secret: `Fortify::currentEncrypter()->decrypt($user->fresh()->two_factor_secret)`.
- kode TOTP valid: `app(\PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($secret)`.

Test:
1. `test_admin_login_with_confirmed_two_factor_redirects_to_challenge`: POST `/login` kredensial benar → redirect `/two-factor-challenge`, `assertGuest()`.
2. `test_admin_can_complete_two_factor_challenge_with_totp`: POST login lalu GET `/two-factor-challenge` 200; POST `/two-factor-challenge` dengan `code` valid → redirect `/account`/intended, `assertAuthenticatedAs($user)`.
3. `test_invalid_two_factor_code_is_rejected`: challenge dengan `code` `000000` → session error `code`, `assertGuest()`.
4. `test_recovery_code_can_be_used_once`: ambil `$user->recoveryCodes()[0]`, POST challenge `recovery_code` → authenticated; logout; coba kode sama lagi → gagal.
5. `test_confirm_password_view_is_available`: user login GET `/user/confirm-password` → 200 (setelah binding view).

- [x] **Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Auth/TwoFactorLoginTest.php`
Expected: FAIL (route challenge/view/kolom belum ada).

- [x] **Step 3: Implement**

- Migration: tambah kolom nullable text `two_factor_secret`, `two_factor_recovery_codes`, timestamp `two_factor_confirmed_at` ke `users`; `down()` drop ketiganya.
- `User`: `use ...TwoFactorAuthenticatable;` di class; `#[Hidden([... 'two_factor_secret', 'two_factor_recovery_codes'])]`; cast `two_factor_confirmed_at` datetime.
- `config/fortify.php`: tambah `Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])` di `features`.
- `FortifyServiceProvider::boot()`: `Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));` dan `Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));`.
- View challenge: layout `x-layouts.auth`, judul "Verifikasi dua langkah", error `code`/`recovery_code`, form POST `route('two-factor.login.store')` dengan field `code` (inputmode numeric, autocomplete one-time-code) dan form terpisah/alternatif field `recovery_code`; tombol kirim accessible.
- View confirm password: form POST `route('password.confirm.store')` field `password`, error, tombol "Konfirmasi".
- `UserFactory::admin()`: set `two_factor_secret` dan `two_factor_confirmed_at` terisi dummy agar admin test lama dianggap sudah 2FA; tambah state `adminWithoutTwoFactor()` yang mengosongkan keduanya.

- [x] **Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Auth/TwoFactorLoginTest.php tests/Feature/Auth/LoginTest.php`
Expected: PASS.

---

### Task 4: Mandatory admin 2FA middleware + `/admin/security` page

**Files:**
- Create: `app/Http/Middleware/EnsureAdminHasTwoFactor.php`
- Create: `app/Http/Controllers/Admin/SecurityController.php`
- Create: `resources/views/admin/security.blade.php`
- Modify: `bootstrap/app.php`
- Modify: `routes/admin.php`
- Test: `tests/Feature/Admin/AdminTwoFactorTest.php`
- Modify: `tests/Feature/Admin/AdminAccessTest.php`

**Interfaces:**
- Produces: alias middleware `admin.2fa`; route names `admin.security.show`, `admin.security.enable`, `admin.security.confirm`, `admin.security.recovery-codes`; audit actions `admin.2fa_enabled`, `admin.2fa_confirmed`, `admin.2fa_recovery_codes_regenerated`.

- [x] **Step 1: Write failing tests**

`AdminTwoFactorTest`:
1. `test_admin_without_two_factor_is_redirected_to_security_setup`: admin via `adminWithoutTwoFactor()`, GET `route('admin.dashboard')` → redirect `route('admin.security.show')`; GET `route('admin.products.index')` juga redirect.
2. `test_customer_cannot_open_admin_security`: customer GET `route('admin.security.show')` → 403.
3. `test_security_page_requires_password_confirmation`: admin login tanpa session `auth.password_confirmed_at` GET `/admin/security` → redirect ke `/user/confirm-password`.
4. `test_admin_can_enable_and_confirm_two_factor`: dengan session `auth.password_confirmed_at => now()->unix()`, POST `admin.security.enable` → user `two_factor_secret` terisi, halaman security menampilkan QR/secret; ambil secret dekripsi, POST `admin.security.confirm` dengan kode TOTP valid → `two_factor_confirmed_at` terisi, audit `admin.2fa_confirmed` ada; lalu GET `admin.dashboard` → 200.
5. `test_invalid_confirmation_code_keeps_two_factor_unconfirmed`: POST confirm dengan `000000` → session error, `two_factor_confirmed_at` null.
6. `test_confirmed_admin_can_regenerate_recovery_codes`: admin confirmed, GET security 200 menampilkan kode; POST `admin.security.recovery-codes` → recovery codes berubah, audit `admin.2fa_recovery_codes_regenerated` ada.
7. `test_admin_with_two_factor_can_access_admin_pages`: `User::factory()->admin()` (confirmed) GET semua admin route 200 dan lihat `noindex,nofollow`.

Update `AdminAccessTest`: sesuaikan test admin pages dengan admin factory yang sudah confirmed; tambah kasus admin tanpa 2FA redirect ke security.

- [x] **Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminTwoFactorTest.php tests/Feature/Admin/AdminAccessTest.php`
Expected: FAIL (middleware/controller/routes belum ada).

- [x] **Step 3: Implement**

- `EnsureAdminHasTwoFactor::handle`: jika `$request->user()?->isAdmin()` dan `! $request->user()->hasEnabledTwoFactorAuthentication()` → `redirect()->route('admin.security.show')->with('error', 'Aktifkan 2FA terlebih dahulu.')`; selain itu lanjut.
- `bootstrap/app.php`: alias `'admin.2fa' => EnsureAdminHasTwoFactor::class`.
- `routes/admin.php`: route `/security` GET `SecurityController@show` name `security.show` dengan middleware `['password.confirm']` (grup admin sudah auth+admin); route mutation security `/security/enable`, `/security/confirm`, `/security/recovery-codes` di grup yang sama (dan kena throttle mutation Task 6). Semua route admin lain dibungkus middleware `admin.2fa`.
- `SecurityController`:
  - `show(Request $request): View`: pass `user`, `qrCodeSvg` (jika secret ada: `$user->twoFactorQrCodeSvg()`), `manualSecret` (decrypt via `Fortify::currentEncrypter()`), `recoveryCodes` (jika confirmed: `$user->recoveryCodes()`), `confirmed` (`$user->hasEnabledTwoFactorAuthentication()`).
  - `enable(Request $request, EnableTwoFactorAuthentication $enable, AuditLogger $audit): RedirectResponse`: authorize admin; `$enable($user)`; audit `admin.2fa_enabled` dengan `['two_factor' => 'enabled']`; redirect back status.
  - `confirm(Request $request, ConfirmTwoFactorAuthentication $confirm, AuditLogger $audit): RedirectResponse`: validate `code` required string max 10; panggil `$confirm($user, $code)`; audit `admin.2fa_confirmed`; redirect back status. Jika action melempar ValidationException error bag `confirmTwoFactorAuthentication`, biarkan Laravel redirect back dengan error.
  - `regenerateRecoveryCodes(Request $request, GenerateNewRecoveryCodes $generate, AuditLogger $audit): RedirectResponse`: pastikan user confirmed (`abort(409)` jika belum), panggil `$generate($user)`, audit `admin.2fa_recovery_codes_regenerated`, redirect back status.
- View `admin/security.blade.php`: x-layouts.admin, jelaskan langkah setup; jika belum secret tampilkan tombol form POST enable; jika secret ada belum confirmed tampilkan QR SVG (`{!! $qrCodeSvg !!}`), manual secret `font-mono`, form POST confirm `code`; jika sudah confirmed tampilkan status aktif, daftar recovery codes dalam `<pre>`/list, tombol POST regenerate dengan konfirmasi JS sederhana; error messages accessible.

- [x] **Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminTwoFactorTest.php tests/Feature/Admin/AdminAccessTest.php`
Expected: PASS.

---

### Task 5: Rate limit mutation admin

**Files:**
- Modify: `app/Providers/AppServiceProvider.php`
- Modify: `routes/admin.php`
- Test: `tests/Feature/Admin/AdminRateLimitTest.php`

**Interfaces:**
- Produces: RateLimiter `admin-mutations` (60/menit per id admin, fallback IP), hanya pada route admin non-GET.

- [x] **Step 1: Write failing test**

Test:
1. Admin confirmed login; panggil POST `route('admin.categories.store')` dengan payload valid berulang 60 kali (atau payload kosong; middleware throttle berjalan sebelum validasi) → 60 request pertama bukan 429; request ke-61 → 429.
2. Setelah kena 429, GET `route('admin.dashboard')` dan `route('admin.categories.index')` tetap 200 (tidak terkena limiter mutation).
3. Clear rate limiter di `setUp`/`tearDown` agar tidak bocor antar test (`RateLimiter::clear('admin-mutations')` atau key sesuai implementasi).

- [x] **Step 2: Run test to verify it fails**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminRateLimitTest.php`
Expected: FAIL (request ke-61 tidak 429).

- [x] **Step 3: Implement**

- `AppServiceProvider::boot()`: `RateLimiter::for('admin-mutations', fn (Request $request) => Limit::perMinute(60)->by('admin:'.($request->user()?->getKey() ?: $request->ip())));`.
- `routes/admin.php`: kelompokkan route GET (dashboard, index/create/edit, show, customers, audit logs) tanpa throttle; kelompokkan semua route mutation (resource `store/update/destroy` untuk products/categories/collections, media store/destroy/primary, fulfillment patch, security enable/confirm/recovery-codes) dengan `->middleware('throttle:admin-mutations')`. Pastikan nama route tidak berubah dan tetap di belakang `auth`, `admin`, dan `admin.2fa` (kecuali security route yang memang tidak memakai `admin.2fa`).

- [x] **Step 4: Run test to verify it passes**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminRateLimitTest.php`
Expected: PASS.

---

### Task 6: Admin UI redesign mengikuti referensi Jobie Admin

**Files:**
- Modify: `resources/views/components/layouts/admin.blade.php`
- Modify: `resources/views/admin/dashboard.blade.php`
- Modify: `resources/views/admin/security.blade.php` (dari Task 4, samakan style)
- Modify: `resources/js/app.js`
- Test: `tests/Feature/Admin/AdminUiTest.php` (tambah assertion struktur/layout)
- Referensi visual: `public/build/assets/Jobie Admin_ Dashboard UI Kit (PSD)_.jpg`

**Interfaces:**
- Layout `x-layouts.admin` tetap menerima prop `title` dan slot konten; tetap memuat `@vite`, meta `noindex,nofollow`, semua link nav lama, form logout; tambah sidebar/topbar baru.

- [x] **Step 1: Tambah test yang relevan**

Di `AdminUiTest`, tambah test:
- Admin confirmed GET dashboard 200, lihat nav utama (`Dashboard`, `Produk`, `Kategori`, `Koleksi`, `Pesanan`, `Pelanggan`, `Audit log`, `Keamanan`), tombol menu mobile dengan `aria-controls`/`aria-expanded`, form logout, input search admin.
- Semua link menu memakai `route(...)` yang valid (assert lihat URL route admin utama).
- `noindex,nofollow` tetap ada di layout.

- [x] **Step 2: Run test untuk memastikan kondisi awal**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminUiTest.php`
Expected: test baru FAIL karena elemen baru belum ada.

- [x] **Step 3: Implement layout & dashboard**

- Layout admin:
  - Wrapper `min-h-screen bg-[#f4f5fb]`.
  - Sidebar `<aside id="admin-sidebar">`: gradient indigo/ungu (`bg-gradient-to-b from-indigo-600 via-indigo-700 to-violet-900`), brand "Thrift Admin" + logo mark bulat, nav items dengan ikon SVG inline sederhana dan label; item aktif dideteksi `request()->routeIs('admin.dashboard')`, `admin.products.*`, `admin.categories.*`, `admin.collections.*`, `admin.orders.*`, `admin.customers.*`, `admin.audit-logs.*`, `admin.security.*`; item aktif pill putih `bg-white text-indigo-700 shadow`, nonaktif `text-indigo-100 hover:bg-white/10`; footer sidebar teks kecil.
  - Mobile: tombol toggle di topbar (`data-admin-nav-toggle`, `aria-controls="admin-sidebar"`, `aria-expanded="false"`), sidebar default tersembunyi di bawah `lg`, script vanilla di `resources/js/app.js` toggle class `hidden` dan update aria-expanded.
  - Topbar putih sticky: judul halaman/`$title`, form search GET `route('admin.products.index')` name `q` dengan placeholder "Cari produk...", identitas admin (avatar inisial + nama + email), tombol/logout.
  - Main content `mx-auto w-full max-w-6xl px-4 py-8` dengan flash status/error mempertahankan teks/class feedback.
  - Pastikan `@vite(['resources/css/app.css', 'resources/js/app.js'])` dan meta robots tetap.
- Dashboard:
  - Heading + subjudul.
  - 4 kartu metrik grid `sm:grid-cols-2 lg:grid-cols-4` dengan warna pastel/gradient seperti referensi (indigo, sky/blue, emerald/teal, lime) dan ikon bulat; label dan nilai tetap sama (`Penjualan terbayar`, `Pesanan dibayar`, `Menunggu pembayaran`, `Stok menipis (<= 1)`).
  - Section pesanan terbaru & stok menipis dalam kartu putih rounded-2xl shadow-sm border halus.
- Security page: gunakan kartu putih rounded-2xl, heading, badge status, tombol utama indigo/neutral konsisten.
- Halaman admin lain otomatis mengikuti sidebar/topbar/background baru; rapikan kelas kartu utama bila perlu agar seragam (rounded-2xl shadow-sm) tanpa mengubah teks/fungsi.

- [x] **Step 4: Run test & build**

Run: `C:\xampp\php\php.exe artisan test tests/Feature/Admin/AdminUiTest.php` → PASS.
Run: `npm run build` → sukses.

---

### Task 7: Dependency audit + full verification + update note.md

**Files:**
- Modify: `note.md`

- [x] **Step 1: Jalankan dependency audit**

Run: `composer audit` dan `npm audit --omit=dev` (atau `npm audit` jika perlu).
Catat hasil; jika ada temuan yang bisa diperbaiki aman tanpa breaking change, perbaiki dan jalankan ulang test. Jika tidak, catat di `note.md` sebagai temuan manual.

- [x] **Step 2: Full verification berurutan**

Run:
```powershell
C:\xampp\php\php.exe artisan test
C:\xampp\php\php.exe vendor\bin\pint --test
C:\xampp\php\php.exe vendor\bin\phpstan analyse --no-progress
npm run build
```
Expected: semua PASS, 0 error PHPStan, build sukses.

- [x] **Step 3: Update note.md**

Tandai 2FA admin, rate limit mutation, audit redaction, security headers/HTTPS/cookie, dependency audit, dan redesign admin selesai; perbarui jumlah test/assertions; perbarui urutan pekerjaan berikutnya (hapus item 2FA/hardening yang sudah selesai).
