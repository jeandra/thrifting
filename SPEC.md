# SPEC.md — Thrift E-Commerce Production

**Status:** Draft implementation specification  
**Target:** Production  
**Framework:** Laravel monolith  
**Payment:** Midtrans only  
**Last updated:** 2026-12-14

---

## 1. Ringkasan Produk

Website ini adalah toko thrift fashion online dengan katalog produk unik, reworked, limited drop, dan one-of-one. Pengalaman publik mengambil inspirasi dari pola storefront editorial seperti MTJ: navigasi kategori, product storytelling, koleksi drop, detail ukuran/kondisi, cart, checkout, dan customer account.

Website harus memiliki identitas brand, konten, aset visual, dan implementasi yang orisinal. Tidak boleh menyalin logo, foto, copywriting, source code, atau aset khas situs referensi.

Aplikasi memiliki tiga area:

1. **Storefront publik** — browsing dan pembelian.
2. **Customer account** — login, registrasi, profil, order, pembayaran, dan tracking.
3. **Admin dashboard** — operasional produk, stok, order, pembayaran, customer, dan pengiriman.

---

## 2. Tujuan dan Ukuran Keberhasilan

### Tujuan

- Pengunjung dapat menemukan produk dengan cepat.
- Detail kondisi dan ukuran produk thrift transparan.
- Produk one-of-one tidak dapat terjual ke dua customer.
- Pembayaran Midtrans aman dan dapat direkonsiliasi.
- Customer dapat melihat status pesanan tanpa menghubungi admin untuk informasi dasar.
- Admin dapat menjalankan katalog dan fulfillment tanpa akses database langsung.
- Website nyaman digunakan pada mobile.

### Indikator keberhasilan

- Guest dapat menyelesaikan alur home → product → cart.
- Customer dapat register/login dan melihat order miliknya.
- Admin dapat membuat produk, mengubah stok, memproses order, dan menambahkan tracking.
- Pembayaran settlement Midtrans mengubah order secara otomatis setelah webhook tervalidasi.
- Duplicate/invalid webhook tidak menggandakan payment, stok, atau email.
- Concurrent checkout produk quantity 1 hanya mengizinkan satu reservation.
- Tidak ada secret payment di browser atau repository.
- Critical flow tidak memiliki horizontal overflow pada viewport 360–1440px.

---

## 3. Scope MVP Production

### In scope

- Home page editorial.
- Kategori dan collection.
- Search, filter, sort, pagination.
- Product detail.
- Cart guest dan customer.
- Registrasi, login, logout, password reset.
- Customer profile dan alamat.
- Checkout.
- Midtrans Snap/API sesuai metode merchant.
- Midtrans webhook dan rekonsiliasi.
- Order history dan detail order.
- Admin dashboard.
- Product/category/collection CRUD.
- Product media upload.
- Inventory one-of-one/limited quantity.
- Order/payment management.
- Shipment/tracking number.
- Contact dan policy pages.
- Email transactional dasar.
- Audit log untuk tindakan admin penting.
- Queue, scheduler, rate limiting, logging, dan health check.

### Out of scope MVP

- Mobile native app.
- Multi-vendor marketplace.
- Payment gateway selain Midtrans.
- Microservices atau frontend SPA terpisah.
- Realtime chat.
- Advanced tax engine multi-negara.
- Loyalty points kompleks.
- Automated shipping-label provider.
- AI recommendation engine.
- Multi-warehouse inventory.

---

## 4. Teknologi dan Constraint

| Area | Pilihan |
|---|---|
| Backend | Laravel, PHP 8.3+ |
| UI | Blade + Livewire |
| Browser interaction | Alpine.js |
| CSS | Tailwind CSS |
| Database | PostgreSQL |
| Cache/queue/lock | Redis |
| Auth | Laravel Fortify/Breeze-compatible |
| Payment | Midtrans |
| Media | S3-compatible object storage |
| Web server | Nginx + PHP-FPM |
| Worker | Supervisor + Laravel Queue |
| Scheduler | Laravel Scheduler |

Aplikasi tetap monolith. Jangan membuat API service, SPA, atau adapter payment kedua tanpa keputusan eksplisit pemilik proyek.

---

## 5. Peran dan Hak Akses

### Guest

- Melihat halaman publik.
- Mencari dan memfilter produk.
- Menambahkan produk tersedia ke cart.
- Registrasi/login sebelum checkout (guest diarahkan ke login saat menekan checkout).

### Customer

Semua kemampuan guest, ditambah:

- Mengelola profil.
- Mengelola alamat pengiriman.
- Melihat order milik sendiri.
- Melihat status pembayaran dan fulfillment.
- Melihat nomor tracking.
- Mengajukan permintaan bantuan melalui contact/support.

Customer tidak boleh membaca order, alamat, payment, atau data customer lain.

### Admin

- Melihat dashboard operasional.
- CRUD product, category, collection, media.
- Mengatur publish state dan inventory.
- Melihat/mengelola order.
- Melihat status dan histori Midtrans.
- Mengatur fulfillment dan tracking.
- Melihat customer secara terbatas.
- Mengelola promo/discount jika modul diaktifkan.
- Melihat audit log.

Admin harus melewati authentication, middleware, policy/permission, CSRF, dan rate limiting. Hiding menu bukan authorization.

---

## 6. Struktur Halaman dan Route

### Storefront

| Route | Tujuan | Akses |
|---|---|---|
| `/` | Home, featured collection, value proposition | Publik |
| `/collections` | Daftar collection | Publik |
| `/collections/{slug}` | Produk dalam collection | Publik |
| `/categories/{slug}` | Produk dalam kategori | Publik |
| `/search` | Search/filter/sort | Publik |
| `/products/{slug}` | Detail produk | Publik |
| `/cart` | Cart dan total | Publik |
| `/checkout` | Validasi dan mulai pembayaran | Guest/customer sesuai policy |
| `/contact` | Form kontak | Publik |
| `/policies/{slug}` | Policy | Publik |

### Auth dan customer

| Route | Tujuan |
|---|---|
| `/login` | Login |
| `/register` | Registrasi |
| `/forgot-password` | Request reset password |
| `/reset-password/{token}` | Reset password |
| `/account` | Ringkasan akun |
| `/account/profile` | Profil |
| `/account/addresses` | Alamat |
| `/account/orders` | Daftar order |
| `/account/orders/{order}` | Detail order dan tracking |

### Admin

| Route | Tujuan |
|---|---|
| `/admin` | Dashboard |
| `/admin/products` | Product CRUD |
| `/admin/products/{product}/media` | Media produk |
| `/admin/categories` | Category CRUD |
| `/admin/collections` | Collection CRUD |
| `/admin/orders` | Daftar order |
| `/admin/orders/{order}` | Detail/order action |
| `/admin/customers` | Customer lookup |
| `/admin/discounts` | Promo/discount |
| `/admin/audit-logs` | Audit trail |

### Webhook

```text
POST /webhooks/midtrans
```

Webhook tidak memakai session customer. Signature, amount, order ID, transaction status, dan idempotency wajib diverifikasi server-side.

---

## 7. Requirement Storefront

### 7.1 Home

Home minimal menampilkan:

- Brand/value proposition.
- Featured/limited drop.
- CTA menuju collection.
- Shop by category/collection.
- New arrivals.
- Best seller atau curated products.
- Penjelasan condition/one-of-one.
- Shipping/return information.
- Review/social proof hanya jika datanya nyata.
- Newsletter opsional.
- Footer dengan contact, policy, social, dan payment information.

Jangan menggunakan fake visitor count, fake scarcity, atau urgency yang menyesatkan.

### 7.2 Collection dan search

Harus mendukung:

- Grid produk responsive.
- Filter category, size, condition, availability, price jika relevan.
- Sort featured, terbaru, harga rendah/tinggi.
- Pagination atau load more yang dapat diakses.
- Empty state dengan CTA kembali ke katalog.
- Sold-out state yang jelas.
- Query parameter yang stabil dan canonicalizable.

Search tidak boleh mengembalikan produk unpublished kepada guest.

### 7.3 Product detail

Setiap PDP harus menampilkan:

- Nama produk.
- Harga dan compare price bila ada.
- Galeri gambar dengan alt text.
- Availability dan quantity.
- Label one-of-one/limited jika benar.
- Brand/source jika relevan.
- Size label dan pengukuran aktual.
- Material dan warna.
- Condition grade.
- Defect/flaw disclosure.
- Care instructions.
- Shipping expectation.
- Return/refund policy.
- Add to cart.
- Feedback loading/error/success.
- Produk terkait yang tersedia.

PDP tidak boleh menjanjikan stok tanpa validasi server.

### 7.4 Cart

Cart harus dapat:

- Menampilkan item, image, harga, quantity, subtotal.
- Mengubah quantity atau menghapus item.
- Menampilkan item unavailable dengan instruksi jelas.
- Menghitung subtotal server-side.
- Menampilkan shipping/tax/disclaimer sesuai policy.
- Mengarahkan ke checkout.
- Menampilkan empty state.

Harga cart harus divalidasi ulang sebelum order dibuat.

---

## 8. Checkout dan Order

### 8.1 Create checkout

Server harus:

1. Membaca cart server-side.
2. Memastikan produk published dan purchasable.
3. Mengunci inventory row dengan database transaction.
4. Memvalidasi quantity, harga, discount, dan total.
5. Membuat order dengan status `pending_payment`.
6. Menyimpan snapshot order item dan alamat.
7. Membuat inventory reservation dengan expiry.
8. Membuat payment record `pending`.
9. Memanggil Midtrans.
10. Menyimpan payment token/reference.
11. Mengembalikan payment continuation yang aman.

Jika salah satu validasi gagal, jangan membuat order parsial yang tidak dapat ditangani.

### 8.2 Order item snapshot

Order item wajib menyimpan minimal:

- Product ID nullable jika product kemudian diarsipkan.
- Product name saat checkout.
- Slug/SKU atau identifier.
- Unit price saat checkout.
- Quantity.
- Line total.
- Atribut penting saat pembelian.

### 8.3 Order states

```text
pending_payment -> paid -> processing -> packed -> shipped -> delivered
pending_payment -> cancelled
paid -> refunded
processing -> cancelled hanya jika policy mengizinkan
```

Transisi invalid harus ditolak dan dicatat.

---

## 9. Midtrans Specification

### 9.1 Configuration

```env
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_MERCHANT_ID=
MIDTRANS_NOTIFICATION_URL=https://domain.example/webhooks/midtrans
```

Server key hanya backend. Sandbox dan production memakai environment berbeda.

### 9.2 Payment states

```text
pending
paid
failed
denied
expired
cancelled
refunded
partially_refunded
```

### 9.3 Webhook behavior

Webhook handler harus:

1. Menerima payload Midtrans.
2. Memastikan signature valid.
3. Mencari order berdasarkan internal/Midtrans order ID.
4. Memvalidasi gross amount terhadap order lokal.
5. Memvalidasi transaction/fraud status.
6. Mengecek event/idempotency key.
7. Menyimpan payment event yang telah disanitasi.
8. Menjalankan state transition valid dalam transaction.
9. Mengonfirmasi/mengembalikan reservation sesuai status.
10. Mengantrekan email atau side effect.
11. Mengembalikan response sukses hanya setelah event diterima dengan aman.

Frontend Snap callback tidak boleh mengubah order menjadi `paid`.

### 9.4 Idempotency

Callback yang sama atau callback ulang tidak boleh:

- Mengurangi stok dua kali.
- Membuat payment ganda.
- Mengirim email ganda.
- Mengubah order ke status invalid.

Gunakan unique key/event record dan transaction.

### 9.5 Retry dan reconciliation

Customer dapat mengulang pembayaran untuk order yang eligible. Scheduler memeriksa transaksi pending/uncertain dan mencocokkan status Midtrans dengan database lokal.

---

## 10. Inventory Specification

### Product quantity

- One-of-one: quantity biasanya `1`.
- Limited: quantity integer positif.
- Sold out: quantity available `0` atau seluruh stok telah di-reserve.
- Product unpublished tidak dapat dipesan.

### Reservation

Reservation wajib memiliki:

- Product ID.
- Order ID.
- Quantity.
- Status.
- Expiry timestamp.
- Confirmed/released timestamp.
- Unique/idempotency reference.

### Reservation lifecycle

```text
active -> confirmed
active -> released
active -> expired -> released
```

Gunakan PostgreSQL row lock untuk mencegah overselling. Redis lock hanya pelengkap.

### Expiry

Job scheduler melepas reservation yang expired. Job harus aman jika dijalankan ulang.

---

## 11. Authentication Specification

Fitur minimum:

- Register dengan email, password, nama.
- Login dengan throttling.
- Logout.
- Forgot/reset password.
- Session regeneration setelah login.
- Password hashing Laravel.
- Email verification bila kebijakan production mengharuskannya.
- Optional remember-me dengan cookie aman.

Keamanan:

- Jangan mengungkap apakah email ada saat reset password.
- Customer hanya mengakses data sendiri.
- Admin membutuhkan role/permission eksplisit.
- Admin 2FA direkomendasikan.

---

## 12. Admin Dashboard Specification

### Dashboard

Tampilkan:

- Penjualan periodik.
- Order baru.
- Pending payment.
- Produk low stock.
- Reservation aktif/expired.
- Order yang perlu diproses.
- Order terbaru.

### Product management

Admin dapat:

- Membuat/mengedit/arsip produk.
- Mengelola image dan alt text.
- Mengatur harga dan availability.
- Mengatur kondisi, size, measurements, defect, material.
- Menentukan collection/category.
- Publish/unpublish.
- Melihat riwayat perubahan penting.

### Order management

Admin dapat:

- Search/filter order.
- Melihat customer dan item snapshot.
- Melihat payment status/reference.
- Memproses order.
- Mengubah fulfillment status sesuai permission.
- Menambahkan carrier dan tracking number.
- Mengirim status notification.
- Memproses refund melalui flow yang aman dan teraudit.

Admin tidak boleh menghapus historical order secara permanen.

---

## 13. Database Requirements

### Minimum tables

```text
users
addresses
roles / permissions
products
product_images
categories
collections
category_product
collection_product
carts
cart_items
orders
order_items
order_addresses
payments
payment_events
inventory_reservations
shipments
discounts
order_events
audit_logs
failed_jobs
```

### Constraints

- Unique product slug.
- Unique internal order number.
- Unique Midtrans order/transaction reference sesuai model integrasi.
- Foreign key untuk relasi utama.
- Index pada status, slug, email, expired_at, tracking number, dan created_at.
- Money tidak menggunakan floating point.
- Timestamp UTC.
- Historical order menyimpan snapshot data.
- Product yang direferensikan order tidak dihapus destruktif.

---

## 14. Security Requirements

Wajib:

- `APP_DEBUG=false` production.
- HTTPS.
- CSRF protection.
- Secure, HTTP-only, SameSite cookies.
- Form Request validation.
- Policy/Gate authorization.
- Rate limiting login, reset, contact, search abuse, checkout, dan webhook.
- Escaped output.
- Rich text sanitization.
- Upload MIME/size/dimension validation.
- Generated storage path; jangan percaya filename.
- Redaction secret di log.
- Tidak menyimpan card number/CVV.
- Tidak mengirim server key ke client.
- Tidak menerima arbitrary redirect URL.
- Tidak menampilkan stack trace production.

---

## 15. UX, Accessibility, dan SEO

### UX

- Mobile-first pada 360, 390, 414, 768, dan desktop.
- CTA Add to cart/Checkout selalu jelas.
- Loading, empty, error, dan success state wajib ada.
- Tidak ada dead link `#` untuk navigasi.
- Tidak ada popup region yang memblokir CTA tanpa close/dismiss path.
- Tidak ada horizontal overflow pada critical pages.

### Accessibility

- Semantic heading.
- Satu H1 bermakna per halaman.
- Label form yang eksplisit.
- Keyboard navigation.
- Focus state.
- Dialog memiliki role dan focus management.
- Contrast yang cukup.
- Alt text produk.
- Error message terkait field.

### SEO

- Unique title/meta description.
- Canonical URL.
- HTTPS Open Graph image.
- Product structured data yang akurat.
- Breadcrumb structured data.
- Admin, cart, checkout, dan account tidak diindex.
- Tidak ada collection test/placeholder yang dipublikasi.

---

## 16. Notification dan Background Jobs

### Jobs

- Process Midtrans notification.
- Send order confirmation.
- Send payment status notification.
- Generate invoice.
- Process product image.
- Send shipment notification.
- Release expired reservation.
- Reconcile pending payment.

### Aturan jobs

- Retry-safe.
- Idempotent.
- Memiliki backoff.
- Tidak menyimpan secret pada payload.
- Failed jobs disimpan dan dimonitor.

---

## 17. Acceptance Criteria per Epic

### Epic A — Public catalog

- Guest dapat melihat home dan collection.
- Produk unpublished tidak terlihat publik.
- Search/filter/sort berjalan dan memiliki empty state.
- PDP menampilkan harga, stok, kondisi, ukuran, defect, dan shipping.
- Gambar memiliki alt text dan tidak menyebabkan layout shift.

### Epic B — Cart dan checkout

- Guest dapat menambah/mengubah/menghapus item.
- Cart menghitung subtotal berdasarkan data server.
- Checkout menolak item sold out.
- Order pending payment dibuat satu kali.
- Reservation dibuat dengan expiry.

### Epic C — Auth dan customer account

- Customer dapat register/login/reset password.
- Customer hanya melihat order miliknya.
- Customer dapat melihat payment dan fulfillment status.
- Customer dapat melihat tracking number.

### Epic D — Midtrans

- Snap/payment continuation dibuat dari backend.
- Server key tidak muncul di browser.
- Settlement tervalidasi dari webhook.
- Invalid signature ditolak.
- Nominal mismatch ditolak.
- Duplicate callback idempotent.
- Payment failed/expired melepaskan reservation.
- Pending payment dapat direkonsiliasi.

### Epic E — Admin

- Unauthorized user tidak dapat membuka admin.
- Admin dapat mengelola produk dan media.
- Admin dapat melihat order/payment.
- Admin dapat memperbarui fulfillment dan tracking.
- Tindakan penting tercatat di audit log.

### Epic F — Production readiness

- Queue worker dan scheduler aktif.
- Health check database/Redis/storage tersedia.
- Backup dan rollback terdokumentasi.
- Test suite lulus.
- Mobile critical path tidak overflow.
- Tidak ada secret dalam repository.

---

## 18. Test Matrix Minimum

| Area | Test |
|---|---|
| Catalog | Published/unpublished, empty search, sold-out display |
| Cart | Add/update/delete, stale price, stale stock |
| Inventory | Concurrent quantity 1, reservation expiry, duplicate confirmation |
| Auth | Register, login throttle, reset, authorization |
| Checkout | Valid total, invalid cart, duplicate request |
| Midtrans | Settlement, pending, denied, expired, cancelled, refund |
| Webhook | Invalid signature, wrong amount, wrong order ID, duplicate event |
| Admin | Role, policy, CRUD, audit log |
| Security | CSRF, upload validation, rate limits, secret redaction |
| UI | 360/390/414/768/desktop, keyboard, empty/loading/error |

Tidak boleh memakai transaksi production nyata untuk automated test. Gunakan Midtrans Sandbox/fixtures signed yang aman.

---

## 19. Environment dan Release

### Environment variables

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://example.com

DB_CONNECTION=pgsql
REDIS_HOST=...
QUEUE_CONNECTION=redis

FILESYSTEM_DISK=s3
AWS_ACCESS_KEY_ID=...
AWS_SECRET_ACCESS_KEY=...
AWS_BUCKET=...

MIDTRANS_SERVER_KEY=...
MIDTRANS_CLIENT_KEY=...
MIDTRANS_IS_PRODUCTION=true
MIDTRANS_MERCHANT_ID=...

MAIL_MAILER=...
```

`.env`, credentials, payment payload sensitif, private certificate, dan dump customer tidak boleh masuk repository.

### Release checklist

1. Review migration dan backup.
2. Install locked dependencies.
3. Run formatter/static analysis.
4. Run unit dan feature tests.
5. Run migration terkontrol.
6. Cache config/routes/views.
7. Restart queue workers.
8. Verify scheduler.
9. Verify health check.
10. Test webhook di environment yang sesuai.
11. Smoke test guest/customer/admin.
12. Siapkan rollback.

---

## 20. Open Decisions sebelum Implementasi Final

Keputusan berikut harus dikonfirmasi sebelum production launch:

1. Nama brand dan domain.
2. ~~Guest checkout boleh atau wajib login.~~ **Diputuskan 2026-12-15: wajib login sebelum checkout; guest cart tetap diizinkan dan tetap ada setelah login.**
3. Durasi inventory reservation.
4. Kebijakan refund/retur.
5. Provider email transactional.
6. Provider object storage.
7. Carrier dan aturan shipping.
8. Role admin yang dibutuhkan.
9. Wajib email verification atau tidak.
10. Midtrans payment methods yang diaktifkan.
11. Pajak/invoice.
12. Timezone dan format mata uang.
13. Apakah wishlist dan newsletter masuk MVP.

Jika belum diputuskan, builder harus menandai sebagai `TODO` atau mengambil keputusan lokal yang terdokumentasi; jangan menyembunyikan asumsi di dalam kode.

---

## 21. Definition of Done

Fitur dianggap selesai jika:

- Requirement dan acceptance criteria terpenuhi.
- Validasi dan authorization berada di server.
- Test relevan ditambahkan dan lulus.
- Error/loading/empty state tersedia.
- Tidak ada secret atau data sensitif pada client/log.
- Responsive dan keyboard behavior diperiksa.
- Dokumentasi/configuration diperbarui.
- Perubahan Midtrans/inventory diuji untuk duplicate dan concurrency.
- Hasil verifikasi dilaporkan dengan jelas.
