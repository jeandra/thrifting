# Architecture — Thrift E-Commerce Production

## 1. Tujuan

Dokumen ini mendefinisikan arsitektur teknis website thrift production dengan karakter katalog fashion editorial dan produk limited/one-of-one.

Platform ini memiliki tiga area utama:

1. **Storefront publik** untuk browsing dan pembelian.
2. **Customer account** untuk autentikasi dan pengelolaan pesanan.
3. **Admin dashboard** untuk operasional katalog, stok, pesanan, pembayaran, dan pengiriman.

Payment gateway yang digunakan hanya **Midtrans**.

> Status saat ini: repository baru memiliki dokumen aturan proyek. Struktur Laravel dan implementasi aplikasi belum dibuat. Dokumen ini adalah target architecture, bukan klaim bahwa seluruh modul sudah tersedia.

---

## 2. Prinsip Arsitektur

- Laravel monolith sebagai satu aplikasi utama.
- Server-rendered UI dengan Blade dan Livewire.
- Alpine.js hanya untuk interaksi ringan di browser.
- Semua keputusan penting tentang harga, stok, order, dan pembayaran dilakukan di server.
- PostgreSQL menjadi sumber kebenaran data transaksi.
- Redis digunakan untuk cache, queue, rate limiting, dan lock tambahan.
- Midtrans tidak dipercaya hanya berdasarkan callback frontend.
- Produk one-of-one harus aman terhadap pembelian bersamaan.
- Admin dan customer memiliki boundary otorisasi yang berbeda.
- Semua integrasi eksternal dapat diaudit dan di-retry dengan aman.
- Kode dibuat sederhana untuk kebutuhan production tahap awal; jangan membuat microservices sebelum ada kebutuhan nyata.

---

## 3. Diagram Tingkat Tinggi

```text
                         Internet
                             |
                         HTTPS / CDN
                             |
                         Nginx
                             |
                     Laravel Application
              +--------------+---------------+
              |              |               |
        Blade/Livewire   Auth & Policies   Webhook API
              |              |               |
              +--------------+---------------+
                             |
          +------------------+------------------+
          |                  |                 |
     PostgreSQL           Redis            Object Storage
   source of truth     cache/queue/lock    product media
          |
          +------------------+
                             |
                         Midtrans
                   payment token + webhook
```

### Boundary utama

```text
Guest/Customer Browser
        |
        | HTTPS, CSRF, session cookie
        v
Laravel Web Layer
        |
        +--> Application Actions/Services
        |          |
        |          +--> Domain rules
        |          +--> Database transaction
        |          +--> Midtrans client
        |          +--> Queue jobs
        |
        +--> PostgreSQL
        +--> Redis
        +--> S3-compatible storage
```

---

## 4. Struktur Aplikasi Laravel

Struktur awal yang disarankan:

```text
app/
├── Actions/
│   ├── Checkout/
│   │   ├── CreateOrder.php
│   │   ├── CreatePayment.php
│   │   └── CompleteCheckout.php
│   ├── Inventory/
│   │   ├── ReserveStock.php
│   │   ├── ReleaseReservation.php
│   │   └── ConfirmStockSale.php
│   ├── Orders/
│   │   ├── CancelOrder.php
│   │   ├── MarkOrderPacked.php
│   │   └── MarkOrderShipped.php
│   └── Payments/
│       ├── HandleMidtransNotification.php
│       ├── ReconcilePayment.php
│       └── RefundPayment.php
├── Console/
│   └── Commands/
├── Domain/
│   ├── Catalog/
│   ├── Inventory/
│   ├── Orders/
│   └── Payments/
├── Enums/
│   ├── OrderStatus.php
│   ├── PaymentStatus.php
│   ├── ProductCondition.php
│   └── ReservationStatus.php
├── Events/
├── Exceptions/
├── Http/
│   ├── Controllers/
│   │   ├── Admin/
│   │   ├── Auth/
│   │   ├── Customer/
│   │   ├── Storefront/
│   │   └── Webhooks/
│   ├── Requests/
│   └── Middleware/
├── Jobs/
│   ├── ProcessMidtransNotification.php
│   ├── ReleaseExpiredReservations.php
│   └── ReconcilePendingPayments.php
├── Livewire/
│   ├── Admin/
│   ├── Cart/
│   ├── Customer/
│   └── Storefront/
├── Models/
├── Notifications/
├── Policies/
├── Services/
│   ├── Payments/
│   │   ├── MidtransClient.php
│   │   └── MidtransSignatureVerifier.php
│   ├── Media/
│   └── Shipping/
└── Support/
```

### Tanggung jawab lapisan

| Lapisan | Tanggung jawab |
|---|---|
| Route | Memetakan URL ke controller/Livewire; tidak berisi business logic |
| Controller | Menerima request, memanggil action/service, mengembalikan response |
| Form Request | Validasi dan normalisasi input |
| Livewire | State UI server-rendered dan interaksi halaman |
| Action | Satu use case bisnis yang dapat diuji |
| Service | Integrasi atau proses lintas domain |
| Model | Relasi, cast, scope, dan representasi data |
| Policy | Otorisasi resource |
| Job | Proses asynchronous dan retry-safe |
| Event/Listener | Side effect yang tidak perlu menghalangi request utama |

Jangan menaruh logika Midtrans, pengurangan stok, atau otorisasi langsung di Blade.

---

## 5. Modul Sistem

### 5.1 Storefront

Fitur:

- Home page
- Kategori dan koleksi
- Search, filter, sort
- Detail produk
- Wishlist opsional
- Cart
- Checkout
- Policy, contact, shipping, refund

Storefront harus dapat digunakan tanpa login sampai tahap checkout. Produk dan stok tetap divalidasi ulang saat checkout.

### 5.2 Catalog

Catalog mengelola:

- Produk
- Kategori
- Koleksi
- Foto/video
- Harga
- Ukuran dan pengukuran aktual
- Kondisi dan defect
- Material/warna
- Status publish
- SEO metadata

Produk yang sudah pernah masuk order tidak boleh dihapus secara destruktif. Gunakan archive/soft delete.

### 5.3 Cart

Cart dapat menggunakan:

- Session cart untuk guest.
- Cart database untuk customer yang login.
- Mekanisme merge saat guest login.

Cart bukan sumber kebenaran harga atau stok. Semua item harus divalidasi ulang oleh server sebelum order dibuat.

### 5.4 Checkout

Checkout melakukan:

1. Validasi customer dan alamat.
2. Validasi ulang item, harga, dan availability.
3. Mengunci inventory.
4. Membuat order pending payment.
5. Membuat payment request Midtrans.
6. Mengembalikan Snap token/redirect yang aman.
7. Menunggu status pembayaran dari webhook Midtrans.

### 5.5 Customer Account

Customer dapat:

- Melihat profil.
- Mengelola alamat.
- Melihat daftar pesanan.
- Membuka detail pesanan.
- Melihat status payment dan fulfillment.
- Melihat nomor tracking.

Policy harus memastikan customer hanya dapat membaca resource miliknya sendiri.

### 5.6 Admin

Admin dashboard dipisahkan secara route, layout, navigation, middleware, dan policy.

Modul:

- Dashboard metrics
- Product management
- Media management
- Collection/category management
- Inventory
- Order management
- Payment notification history
- Customer lookup
- Shipping/tracking
- Discount/promotion
- Audit log

Admin tidak boleh mengubah payment menjadi paid secara bebas. Koreksi manual harus menggunakan permission khusus, alasan, audit log, dan tidak boleh menggantikan rekonsiliasi Midtrans.

---

## 6. Model Data Utama

```text
User
 ├── hasMany Addresses
 ├── hasMany Orders
 └── hasOne/hasMany AdminRole assignments

Product
 ├── belongsToMany Categories
 ├── belongsToMany Collections
 ├── hasMany ProductImages
 ├── hasMany InventoryReservations
 └── hasMany OrderItems

Cart
 └── hasMany CartItems

Order
 ├── belongsTo User nullable for guest checkout policy
 ├── hasMany OrderItems
 ├── hasMany Payments
 ├── hasMany OrderEvents
 ├── hasOne ShippingAddress snapshot
 └── hasMany InventoryReservations

Payment
 ├── belongsTo Order
 └── hasMany PaymentEvents

InventoryReservation
 ├── belongsTo Product
 └── belongsTo Order

Shipment
 └── belongsTo Order
```

### Tabel minimum

- `users`
- `roles` / permission tables jika memakai package authorization
- `addresses`
- `products`
- `product_images`
- `categories`
- `collections`
- pivot tables product-category/product-collection
- `carts`
- `cart_items`
- `orders`
- `order_items`
- `order_addresses` atau snapshot alamat pada order
- `payments`
- `payment_events`
- `inventory_reservations`
- `shipments`
- `discounts`
- `audit_logs`
- `failed_jobs`

### Aturan data

- Harga disimpan sebagai integer minor unit atau decimal yang konsisten; jangan gunakan float.
- `products.slug` unique.
- Midtrans `order_id` unique.
- Midtrans notification/event identifier dibuat idempotent.
- Order item menyimpan snapshot nama, SKU/identifier, harga, dan atribut produk saat pembelian.
- Alamat order disimpan sebagai snapshot agar perubahan alamat customer tidak mengubah riwayat.
- Timestamps disimpan UTC.
- Tambahkan index untuk status, slug, email, order number, Midtrans transaction ID, dan expired reservation.

---

## 7. Alur Order dan Inventory

### 7.1 Guest sampai checkout

```text
Guest membuka produk
    -> Add to cart
    -> Server validasi produk published dan tersedia
    -> Cart tersimpan di session
    -> Checkout
    -> Login/register atau guest policy
    -> Server validasi ulang cart
```

### 7.2 Membuat order

```text
BEGIN TRANSACTION
  lock product/inventory rows FOR UPDATE
  validate quantity and current price
  create order: pending_payment
  create order item snapshots
  create inventory reservation
  create payment: pending
COMMIT

Create Midtrans transaction
Store token/reference
Return payment continuation
```

Jika pembuatan Midtrans gagal, order tetap tercatat sebagai pending/failure sesuai aturan retry dan reservation dilepas atau diberi expiry yang jelas.

### 7.3 Pembayaran berhasil

```text
Midtrans webhook
    -> Verify signature
    -> Validate order ID and amount
    -> Check current local state
    -> Idempotency check
    -> Persist payment event
    -> Mark payment paid
    -> Confirm reservation / finalize stock
    -> Mark order paid
    -> Queue confirmation email
```

Semua perubahan penting berada dalam transaction. Side effect eksternal dikirim melalui queue setelah state database aman.

### 7.4 Pembayaran gagal/expired

```text
Midtrans notification or scheduled reconciliation
    -> Verify and persist event
    -> Mark payment failed/expired/denied/cancelled
    -> Mark order cancelled when appropriate
    -> Release reservation
    -> Allow safe payment retry if eligible
```

### 7.5 Concurrent checkout

Dua request yang membeli produk one-of-one secara bersamaan harus menghasilkan:

- Satu request berhasil membuat reservation/order.
- Request kedua mendapat error availability yang jelas.
- Tidak ada negative stock.
- Tidak ada dua order paid untuk item yang sama.

---

## 8. Integrasi Midtrans

### Komponen

```text
Checkout Action
    -> MidtransClient
        -> Snap/API request

POST /webhooks/midtrans
    -> SignatureVerifier
    -> HandleMidtransNotification
    -> PaymentEvent persistence
    -> Queue side effects
```

### Konfigurasi

```env
MIDTRANS_SERVER_KEY=
MIDTRANS_CLIENT_KEY=
MIDTRANS_IS_PRODUCTION=false
MIDTRANS_MERCHANT_ID=
MIDTRANS_NOTIFICATION_URL=https://example.com/webhooks/midtrans
```

Nilai sebenarnya hanya berada di environment production/secrets manager. Jangan commit `.env`.

### Validasi notification

Handler wajib memvalidasi:

- Signature key.
- Internal/Midtrans order ID.
- Transaction status.
- Fraud status jika relevan.
- Gross amount dengan total order lokal.
- Transaction ID dan event yang belum diproses.
- Status order saat ini agar transisi ilegal ditolak.

Frontend callback hanya digunakan untuk memperbarui UI atau mengarahkan customer. Ia bukan sumber kebenaran pembayaran.

### Idempotency

Gunakan kombinasi unik yang sesuai, misalnya:

```text
midtrans_transaction_id + transaction_status
```

atau event identifier yang tersedia. Notification yang sama harus menghasilkan response aman tanpa:

- Mengurangi stok dua kali.
- Mengirim email dua kali.
- Membuat payment record ganda.
- Mengubah order ke state yang tidak valid.

### Rekonsiliasi

Scheduler memeriksa payment pending yang melewati ambang waktu dan mengambil status dari Midtrans. Proses ini harus aman jika dijalankan berulang.

---

## 9. Autentikasi dan Otorisasi

### Authentication

Gunakan Laravel Fortify/Breeze atau stack Laravel resmi yang setara untuk:

- Login
- Register
- Logout
- Password reset
- Email verification bila diaktifkan
- Login throttling

### Authorization

- `AdminMiddleware` hanya menjadi lapisan awal.
- Setiap resource admin tetap harus melewati Policy/permission.
- `OrderPolicy` membatasi customer pada order sendiri.
- `ProductPolicy`, `UserPolicy`, dan `PaymentPolicy` membatasi admin berdasarkan permission.
- Admin role tidak boleh dianggap hanya dari field yang dikirim browser.

### Session

- Secure cookie di production.
- HTTP-only.
- SameSite sesuai kebutuhan checkout.
- Session regeneration setelah login.
- Logout menghapus session dengan benar.

---

## 10. Routing

Contoh pemisahan route:

```text
routes/
├── web.php
├── auth.php
├── customer.php
├── admin.php
└── webhooks.php
```

### Public

```text
GET  /
GET  /collections/{collection:slug}
GET  /search
GET  /products/{product:slug}
GET  /cart
POST /cart/items
PATCH /cart/items/{item}
DELETE /cart/items/{item}
GET  /checkout
POST /checkout
```

### Customer

```text
GET  /account
GET  /account/orders
GET  /account/orders/{order}
GET  /account/addresses
POST /account/addresses
```

### Admin

```text
GET    /admin
resource /admin/products
resource /admin/collections
GET    /admin/orders
GET    /admin/orders/{order}
PATCH  /admin/orders/{order}/fulfillment
resource /admin/customers
GET    /admin/audit-logs
```

### Webhook

```text
POST /webhooks/midtrans
```

Webhook tidak menggunakan session customer. Ia memakai signature verification, rate limiting yang sesuai, dan logging aman.

---

## 11. Queue dan Scheduler

### Queue jobs

- `ProcessMidtransNotification`
- `SendOrderConfirmation`
- `SendPaymentFailureNotification`
- `GenerateInvoice`
- `ProcessProductImage`
- `SendShipmentNotification`
- `ReconcilePendingPayment`

Jobs wajib retry-safe, memiliki backoff, dan tidak menyimpan secret di payload.

### Scheduler

- Lepas inventory reservation yang expired.
- Rekonsiliasi pembayaran pending.
- Bersihkan cart/checkout yang abandoned sesuai kebijakan.
- Monitor failed jobs.
- Jalankan housekeeping audit/event sesuai retention policy.

Contoh konseptual:

```php
Schedule::job(new ReleaseExpiredReservations)->everyMinute();
Schedule::job(new ReconcilePendingPayments)->everyTenMinutes();
```

---

## 12. Media Storage

Product media disimpan di S3-compatible object storage, bukan sebagai binary di PostgreSQL.

Alur upload:

```text
Admin upload
    -> Form Request validation
    -> MIME/size/dimension validation
    -> Safe generated path
    -> Object storage
    -> Image processing/thumbnail queue
    -> ProductImage record
```

Aturan:

- Jangan percaya extension atau nama file.
- Generate nama/path sendiri.
- Batasi ukuran dan dimensi.
- Simpan alt text.
- Gunakan responsive image sizes.
- Hapus media lama secara terkontrol setelah referensi tidak digunakan.

---

## 13. UI Architecture

### Layout

```text
resources/views/
├── layouts/
│   ├── app.blade.php
│   ├── storefront.blade.php
│   ├── customer.blade.php
│   └── admin.blade.php
├── components/
│   ├── product-card.blade.php
│   ├── price.blade.php
│   ├── status-badge.blade.php
│   ├── form-error.blade.php
│   └── pagination.blade.php
├── pages/
│   ├── home.blade.php
│   ├── collection.blade.php
│   ├── product.blade.php
│   ├── cart.blade.php
│   └── checkout.blade.php
└── admin/
```

Livewire digunakan untuk:

- Filter/sort katalog.
- Cart updates.
- Checkout state yang tidak sensitif.
- Admin table/search/filter.
- Product image management.
- Order status operations.

Jangan mengirim secret, server key, raw payment credentials, atau data internal sensitif sebagai Livewire property.

### Product page minimum

- Foto utama dan gallery.
- Nama dan harga.
- Kondisi.
- Ukuran label dan ukuran aktual.
- Material/warna.
- Defect disclosure.
- Availability.
- Shipping/return information.
- Add to cart.
- Wishlist opsional.
- Produk terkait yang tersedia.

---

## 14. Security Boundary

### Browser tidak boleh menentukan

- Harga final.
- Total order.
- Stok.
- Status pembayaran.
- Hak akses admin.
- Nomor order yang valid.
- Redirect URL arbitrer.

### Proteksi wajib

- CSRF untuk form/session browser.
- Authorization Policy untuk resource.
- Rate limit login, reset password, checkout, search abuse, contact, dan webhook sesuai kebutuhan.
- Secure cookies.
- Output escaping.
- Rich text sanitization.
- Upload validation.
- Secret management.
- `APP_DEBUG=false` production.
- Logging dengan redaction.

---

## 15. Deployment Production

```text
Git repository
    -> CI: install, lint, static analysis, tests
    -> Build assets
    -> Deploy application
    -> Run migrations with controlled process
    -> Cache config/routes/views
    -> Restart queue workers
    -> Verify scheduler
    -> Health check
    -> Smoke test Midtrans environment
```

### Komponen server

- Nginx
- PHP-FPM
- PHP 8.3+
- PostgreSQL
- Redis
- Supervisor
- HTTPS certificate
- S3-compatible object storage
- Mail provider

### Health checks

Minimal health check harus memastikan:

- Application dapat boot.
- Database dapat diakses.
- Redis dapat diakses.
- Queue worker aktif.
- Storage dapat digunakan.
- Webhook endpoint ter-route.

Jangan menampilkan credential atau detail internal dari endpoint health check publik.

---

## 16. Testing Architecture

### Unit tests

- Money calculation.
- State transition.
- Signature verification.
- Reservation expiry.
- Product availability.
- Discount rules.

### Feature tests

- Guest browse/cart.
- Register/login/logout.
- Customer order authorization.
- Admin authorization.
- Checkout creation.
- Midtrans webhook.
- Duplicate webhook.
- Payment retry.
- Shipment update.

### Concurrency tests

- Dua checkout untuk produk quantity 1.
- Dua webhook identik.
- Webhook datang sebelum/after browser callback.
- Reservation expiry bersamaan dengan checkout baru.

### Browser/smoke tests

- Home → collection → product → cart.
- Customer register/login → checkout sandbox.
- Admin product/order flow.
- Mobile viewport tanpa horizontal overflow.
- Empty, loading, error, dan success state.

---

## 17. Non-Goals

Arsitektur awal ini tidak mencakup:

- Mobile native app.
- Multi-vendor marketplace penuh.
- Microservices.
- Multi-gateway payment.
- International tax engine kompleks.
- Realtime chat.
- Headless SPA terpisah.
- Menyalin branding atau source code MTJ.

Fitur tersebut dapat dipertimbangkan setelah kebutuhan dan volume operasional membenarkannya.

---

## 18. Keputusan yang Masih Perlu Ditentukan

Hal berikut tidak boleh ditebak saat implementasi production:

1. Nama brand dan domain production.
2. Apakah guest checkout diperbolehkan.
3. Durasi reservation produk saat checkout.
4. Aturan refund dan retur.
5. Provider email transactional.
6. Provider object storage.
7. Provider shipping dan format tracking.
8. Role admin yang diperlukan.
9. Apakah customer wajib email verification.
10. Detail Midtrans methods yang diaktifkan merchant.
11. Kebijakan pajak dan invoice.
12. Target timezone dan format mata uang.

Keputusan ini harus tercermin di konfigurasi, policy, UI, test, dan dokumentasi sebelum production launch.

---

## 19. Definition of Done Production

Sistem dapat dianggap siap production jika:

- Guest, customer, dan admin flow telah diuji.
- Product one-of-one tidak dapat oversold pada concurrent checkout.
- Midtrans webhook signature dan idempotency telah diuji.
- Order tidak pernah berstatus paid hanya karena frontend.
- Duplicate notification aman.
- Stok dan reservation dapat direkonsiliasi.
- Semua admin mutation memiliki authorization dan audit yang sesuai.
- Tidak ada secret di repository atau client bundle.
- Policies, refund, shipping, dan condition disclosure telah tersedia.
- Mobile critical paths tidak overflow.
- Queue, scheduler, backup, monitoring, dan rollback telah diverifikasi.
- Test suite dan smoke test berhasil di environment yang sesuai.
