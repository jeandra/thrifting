# Roadmap Implementasi Thrift E-Commerce MVP

**Spec:** `SPEC.md` · **Arsitektur:** `architecture.md` · **Aturan proyek:** `AGENTS.md`

**Keputusan lingkungan (2026-12-15, direvisi):**
- Runtime lokal: PHP 8.4 native (`C:\php84`) + MariaDB 10.4 XAMPP. Docker/Sail tidak dipakai karena terlalu berat saat live streaming.
- CI memakai PHP 8.4 + PostgreSQL 17 + Redis. Kode harus kompatibel dengan MariaDB lokal dan PostgreSQL CI.
- Checkout wajib login. Guest tetap boleh browse dan mengisi cart; cart bertahan setelah login.
- Implementasi dipecah menjadi tiga plan yang masing-masing menghasilkan software yang bisa diuji sendiri.

---

## Urutan Plan

| Plan | Cakupan | Hasil yang bisa diuji |
|---|---|---|
| **01** — Fondasi, Auth, Katalog, Cart | Scaffold Laravel, design system dasar, katalog publik, PDP, auth, profil, alamat, cart | Guest bisa browse → produk → cart; user bisa register/login/logout/reset password dan mengelola alamat. Belum ada pembayaran. |
| **02** — Checkout, Inventory, Midtrans | Order, order item snapshot, reservation stok, Midtrans Snap, webhook, rekonsiliasi, retry pembayaran | User login bisa checkout produk one-of-one, membayar di Sandbox, order berubah status hanya dari webhook tervalidasi, stok tidak pernah oversold. |
| **03** — Customer Orders, Admin, Operasional | Riwayat/tracking order, admin dashboard, CRUD produk + media, fulfillment, audit log, queue/scheduler/health check, dokumentasi deploy | Admin bisa mengelola katalog dan pesanan; customer hanya melihat order sendiri; sistem siap production checklist. |

Plan 02 dan 03 ditulis setelah plan sebelumnya selesai direview, karena keduanya memakai interface yang didefinisikan plan sebelumnya.

---

## Plan 01 — Fondasi, Auth, Katalog, Cart

File: `docs/superpowers/plans/2026-12-15-01-foundation-catalog-cart.md`

Task:
1. Scaffold Laravel 13 + Sail (PHP 8.4, PostgreSQL, Redis), Vite/Tailwind, PHPUnit.
2. Value object `Money` + komponen harga `Rp 469.000`.
3. Skema katalog: categories, collections, products, product_images + model, enum kondisi, factory.
4. Halaman katalog: home, collections, category, search/filter/sort/pagination.
5. Product detail page: disclosure kondisi/ukuran/defect, JSON-LD Product + Breadcrumb.
6. Auth (Fortify): register, login, logout, forgot/reset password, throttling, view kustom.
7. Profil dan buku alamat customer dengan policy kepemilikan.
8. `CartService` berbasis session dengan validasi stok server-side.
9. Halaman cart + endpoint add/update/remove, empty/unavailable state.
10. Halaman statis (contact + policy), SEO/canonical/noindex, layout storefront.
11. Quality gate: Pint, Larastan, GitHub Actions (Postgres + Redis), full test run.

Interface yang akan dipakai Plan 02:
- `Product::availableQuantity(): int`, `Product::isPurchasable(): bool`, scope `published()` / `available()`.
- `CartService::lines()`, `CartService::subtotal()`, `CartLine::isAvailable()`.
- `User` + `Address` (sudah ada CRUD dan policy), route `account.addresses.*`.
- Layout storefront dan komponen `x-price`, `x-product-card`.

---

## Plan 02 — Checkout, Inventory, Midtrans

Rencana isi (detail ditulis di plan terpisah):
- Migration: orders, order_items, order_addresses, inventory_reservations, payments, payment_events.
- Enum `OrderStatus`, `PaymentStatus`, `ReservationStatus` + `OrderStateMachine` (transisi valid saja).
- `CreateOrder` (transaction + `lockForUpdate`, snapshot item/alamat, reservation expiry 30 menit).
- `ReserveStock`, `ConfirmStockSale`, `ReleaseReservation` — idempotent.
- `MidtransClient` (Snap), `MidtransSignatureVerifier`, `HandleMidtransNotification`.
- Route `POST /webhooks/midtrans` (rate limit, tanpa session, response cepat).
- Checkout page + `GET /checkout/success/{order}` dan retry pembayaran.
- `ReleaseExpiredReservations` + `ReconcilePendingPayments` scheduler.
- Test wajib: signature invalid, amount salah, order ID salah, duplicate webhook, settlement/pending/deny/expire/cancel/refund, concurrent checkout quantity 1 (PostgreSQL).

Prasyarat dari Plan 01: auth aktif, alamat customer, `CartService`, `Product::availableQuantity()`.

---

## Plan 03 — Customer Orders, Admin, Operasional

Rencana isi (detail ditulis di plan terpisah):
- Halaman customer: daftar order, detail order, status pembayaran, tracking, invoice.
- Admin: role/permission, middleware + policy, dashboard metrik, CRUD produk, upload media (S3-compatible), kategori/collection, order & payment history, fulfillment + nomor resi, customer lookup, audit log.
- Livewire untuk tabel admin, filter order, dan manajemen media.
- Shipment notification, email transaksional.
- Health check, failed job monitoring, backup/rollback + release checklist.
- Admin test: unauthorized ditolak, policy per resource, audit log tercatat, 2FA opsional.

---

## Aturan Lintas Plan

- Money integer rupiah; tidak ada float untuk uang.
- Semua mutasi divalidasi di server dan diotorisasi policy.
- Test inventory dan Midtrans berjalan di MariaDB lokal (InnoDB `SELECT ... FOR UPDATE`) dan PostgreSQL di CI; SQLite tidak dipakai.
- Tidak ada secret di repo, log, Blade, atau payload Livewire.
- Copy, aset, dan brand orisinal; MTJ hanya referensi alur.
- Setiap task berakhir dengan commit kecil dan test lulus.
