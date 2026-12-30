# Admin 2FA & Security Hardening — Design Singkat

Tanggal: 2026-12-21
Status: menunggu approval

## Tujuan

Mengamankan area admin dan mengurangi risiko kebocoran data/secret dengan:

1. 2FA TOTP wajib untuk admin (authenticator app + recovery codes).
2. Rate limit khusus mutation admin.
3. Redaksi otomatis data sensitif sebelum masuk audit log.
4. Security headers + penguncian cookie/HTTPS production.
5. Audit dependency (Composer & NPM).

## Keputusan yang sudah dipilih

- Metode 2FA: **TOTP wajib untuk admin** memakai fitur bawaan Laravel Fortify.
- Cakupan: **paket lengkap** (2FA, rate limit mutation, audit redaction, security headers/cookie/HTTPS, dependency audit).

## Desain

### 1. 2FA admin (Fortify TOTP)

- Aktifkan `Features::twoFactorAuthentication(['confirm' => true, 'confirmPassword' => true])`.
- Tambah kolom `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` ke `users`.
- `User` memakai trait `Laravel\Fortify\TwoFactorAuthenticatable`; secret & recovery codes masuk `$hidden`.
- Login admin:
  - Password benar → jika 2FA confirmed, Fortify mengarahkan ke halaman challenge TOTP (`/two-factor-challenge`).
  - Challenge menerima kode TOTP atau recovery code; recovery code yang dipakai langsung diganti.
- Halaman admin `/admin/security` (auth + admin + `password.confirm`):
  - Belum setup: tombol aktifkan → tampilkan QR SVG + secret manual → form konfirmasi kode.
  - Sudah aktif: status aktif, daftar recovery codes, tombol generate ulang recovery codes.
  - Aksi memakai action Fortify (`EnableTwoFactorAuthentication`, `ConfirmTwoFactorAuthentication`, `GenerateNewRecoveryCodes`) dan dicatat ke audit log.
- Middleware baru `EnsureAdminHasTwoFactor` (alias `admin.2fa`):
  - Admin yang belum punya 2FA confirmed diarahkan ke `/admin/security`.
  - Semua route admin lain berada di belakang middleware ini.
  - Route `/admin/security` sendiri tidak memakai `admin.2fa` (tetapi tetap auth + admin + password.confirm).
- View baru: `auth/two-factor-challenge.blade.php`, `auth/confirm-password.blade.php`, `admin/security.blade.php`.
- Customer tidak wajib 2FA dan tidak diberi menu 2FA; tidak ada perubahan alur customer.

### 2. Rate limit mutation admin

- RateLimiter `admin-mutations`: 60 request/menit per user admin (fallback IP).
- Diterapkan hanya ke route admin non-GET (create/update/delete produk, kategori, koleksi, media, fulfillment, security actions).
- Route GET admin tidak ikut dihitung.

### 3. Redaksi audit log

- `AuditLogger` meredaksi rekursif key sensitif sebelum disimpan (`password`, `secret`, `token`, `signature`, `authorization`, `cvv`, `card`, `two_factor_recovery_codes`, `server_key`, `client_key`, dll) menjadi `[REDACTED]`.
- Key yang tidak sensitif tetap tersimpan apa adanya.

### 4. Security headers, cookie, HTTPS production

- Middleware global `SecurityHeaders`:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy: camera=(), microphone=(), geolocation=()`
  - `Content-Security-Policy: frame-ancestors 'self'`
  - `Strict-Transport-Security` hanya saat production + request HTTPS.
- Di production:
  - URL dipaksa HTTPS.
  - Session cookie `secure=true`, `http_only=true`, `same_site=lax`.
- Tidak menambahkan CSP ketat yang berisiko memblokir Midtrans Snap/inline script yang sudah ada.

### 5. Dependency audit

- Jalankan `composer audit` dan `npm audit`; perbaiki jika aman, atau catat temuan di `note.md` bila butuh keputusan manual.

### 6. Desain UI admin (referensi Jobie Admin)

- Referensi visual: `public/build/assets/Jobie Admin_ Dashboard UI Kit (PSD)_.jpg`.
- Refactor layout admin bersama (`resources/views/components/layouts/admin.blade.php`):
  - Sidebar ungu/indigo dengan brand mark dan item navigasi berikon.
  - Item aktif berbentuk pill putih dengan teks indigo.
  - Topbar putih berisi tombol menu mobile, pencarian cepat ke produk, identitas admin, dan tombol keluar.
  - Background konten abu-abu lembut dengan kartu rounded-2xl dan shadow halus.
- Dashboard memakai kartu metrik berwarna pastel (indigo, biru, hijau, lime) seperti referensi.
- Halaman `/admin/security` memakai bahasa desain yang sama.
- Semua halaman admin lain otomatis mengikuti layout baru; label, teks, dan fungsi yang diuji tetap dipertahankan.
- Responsive: sidebar menjadi drawer di layar kecil dengan tombol toggle yang accessible (`aria-expanded`, `aria-controls`).

## Test yang ditambahkan/diperbarui

- Admin tanpa 2FA diarahkan ke `/admin/security`; admin dengan 2FA confirmed bisa mengakses halaman admin.
- Setup 2FA: enable → secret/QR muncul → konfirmasi kode valid → `two_factor_confirmed_at` terisi.
- Login admin dengan 2FA: password → challenge → kode TOTP valid → authenticated; kode salah ditolak.
- Recovery code valid bisa login dan terganti; kode invalid ditolak.
- Customer tetap tidak bisa mengakses route admin maupun halaman security.
- Security page butuh password confirmation.
- Rate limit mutation: melebihi batas → 429; GET tidak terblokir.
- AuditLogger meredaksi key sensitif.
- Security headers muncul di response; konfigurasi cookie/HTTPS production teruji lewat environment test.
- Full suite + Pint + PHPStan + build tetap hijau.

## Non-goals

- 2FA untuk customer (tidak diwajibkan).
- Passkeys/WebAuthn.
- Perubahan pada alur pembayaran Midtrans atau inventory.
