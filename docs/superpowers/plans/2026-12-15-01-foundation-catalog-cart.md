# Plan 01 — Fondasi, Auth, Katalog, Cart Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Membangun fondasi Laravel production-ready dengan katalog publik, product detail, autentikasi customer, profil/alamat, dan cart berbasis session yang tervalidasi server-side.

**Architecture:** Laravel 13 monolith berjalan native di PHP 8.4 dengan MariaDB lokal (CI memakai PostgreSQL). UI server-rendered Blade + Tailwind, controller tipis, logika katalog/cart di service (`ProductCatalog`, `CartService`), uang sebagai integer rupiah. Auth memakai Laravel Fortify dengan view Blade kustom.

**Tech Stack:** Laravel 13, PHP 8.4, MariaDB 10.4 lokal / PostgreSQL 17 di CI, Blade, Tailwind CSS (Vite), Alpine.js (bila perlu), Laravel Fortify, PHPUnit, Pint, Larastan.

**Spec:** `SPEC.md` (bagian 5, 6, 7, 11, 13, 14, 15, 17 Epic A/B/C, 18), `architecture.md`, `AGENTS.md`

## Global Constraints

- Runtime lokal: PHP 8.4.28 di `C:\php84` dan MariaDB 10.4 (XAMPP) di `127.0.0.1:3306`, user `root`, password kosong. Docker/Sail tidak dipakai (terlalu berat saat live streaming).
- Setiap perintah PHP/composer/npm dijalankan dengan `$env:PATH = "C:\php84;" + $env:PATH` lebih dulu. PHP XAMPP 8.2 tidak boleh dipakai.
- Database test lokal: MariaDB `thrifting_test`. CI: PostgreSQL 17 `thrifting_test`. SQLite tidak dipakai. Kode harus kompatibel dengan keduanya: jangan pakai SQL khusus PostgreSQL (mis. `ilike`); gunakan `whereLike`/query builder.
- PHP 8.4 lokal dan CI; production floor PHP 8.4+.
- Money disimpan sebagai integer rupiah. Format tampilan: `Rp 469.000`. Tidak ada float untuk uang.
- Test runner: PHPUnit. Semua test feature memakai `RefreshDatabase`.
- Checkout wajib login; guest hanya browse + cart. Route `/checkout` baru dibuat di Plan 02.
- Copy UI berbahasa Indonesia dengan string yang dipatok di test (mis. `Tambah ke keranjang`, `Stok habis`, `Keranjang masih kosong`, `Lanjut ke checkout`).
- Jangan menyalin branding, teks, gambar, atau aset MTJ. Nama brand sementara dari `config('app.name')`.
- Tidak ada secret di repo; `.env` tidak di-commit. `.env.example` hanya berisi nilai kosong/placeholder.
- Commit kecil per task dengan pesan conventional commit.
- Semua output user di-escape; JSON-LD di-encode dengan `JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT`.
- Route `cart.*`, `account.*`, dan auth memakai `noindex`.

## Review Focus

1. Produk unpublished atau sold-out muncul di home/search/related/produk terkait, atau cart line yang dibuat sebelum produk berubah tetap dianggap tersedia — harus tersembunyi/ditandai issue dan tidak dihitung di subtotal. (Test di Task 4, 5, 8)
2. Parameter query/filter aneh: sort tidak dikenal, q sangat panjang, kategori/collection tidak ada, condition asing, product_id bukan angka — harus fallback/404/validasi, bukan 500. (Test di Task 4, 9)
3. Tampering cart: menambah produk one-of-one dua kali, qty melebihi stok, qty 0/negatif, qty 99 — ditolak dengan pesan jelas, stok tidak pernah terlampaui. (Test di Task 8, 9)
4. IDOR alamat milik user lain dan email duplikat saat update profil — 403/validasi, bukan ubahan data. (Test di Task 7)
5. XSS di nama produk/deskripsi dan JSON-LD (`</script>` di nama produk) harus ter-escape di HTML dan tetap JSON valid. (Test di Task 5, 10)

---

### Task 1: Scaffold Laravel 13 + environment native (PHP 8.4, MariaDB, CI PostgreSQL)

**Files:**
- Create: seluruh skeleton Laravel 13 di root repo (hasil `create-project`)
- Create: `.env.example` (DB mysql)
- Modify: `phpunit.xml`, `tests/TestCase.php`, `app/Http/Controllers/Controller.php`, `routes/web.php`
- Test: `tests/Feature/ExampleTest.php` (bawaan)

**Interfaces:**
- Consumes: tidak ada
- Produces: aplikasi Laravel berjalan di PHP 8.4 native dengan MariaDB lokal; base `Controller` memakai `AuthorizesRequests` dan `ValidatesRequests`; `TestCase::setUp()` memanggil `$this->withoutVite()`; PHPUnit terhubung ke MariaDB `thrifting_test`.

- [ ] **Step 1: Scaffold Laravel (sudah dijalankan sebelum restart, commit `4595eb4`)**

Repo sudah berisi skeleton Laravel 13 dan `vendor/`. Jangan scaffold ulang dan jangan `git init`. Jika perlu verifikasi:

```powershell
$env:PATH = "C:\php84;" + $env:PATH
php artisan --version
```

Expected: `Laravel Framework 13.x`.

- [ ] **Step 2: Siapkan database lokal dan hapus Sail**

```powershell
& "C:\xampp\mysql\bin\mysql.exe" -u root -e "CREATE DATABASE IF NOT EXISTS thrifting CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS thrifting_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
$env:PATH = "C:\php84;" + $env:PATH
composer remove laravel/sail --dev --no-interaction
Remove-Item compose.yaml -ErrorAction SilentlyContinue
php artisan migrate:fresh
```

Expected: MariaDB merespons, Sail dihapus dari `composer.json`, `compose.yaml` hilang, migrasi sukses.

- [ ] **Step 3: Konfigurasi `.env`, PHPUnit, dan base controller**

`.env` (jangan di-commit): `APP_NAME="Thrift"`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=thrifting`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong), `CACHE_STORE=file`, `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync`, `REDIS_HOST=127.0.0.1`.

Di `phpunit.xml` (dalam `<php>`), tambahkan. Pakai `<server>`, bukan `<env>`: PHPUnit `<env>` hanya menulis `$_ENV`/`putenv`, sedangkan Laravel membaca `$_SERVER` lebih dulu (`ServerConstAdapter`), sehingga `<env>` kalah kalau variabel sudah ada di environment proses — akibatnya test jalan di database dev dan `RefreshDatabase` menghapus isinya.

```xml
<server name="APP_ENV" value="testing"/>
<server name="DB_CONNECTION" value="mysql"/>
<server name="DB_HOST" value="127.0.0.1"/>
<server name="DB_PORT" value="3306"/>
<server name="DB_DATABASE" value="thrifting_test"/>
<server name="DB_USERNAME" value="root"/>
<server name="DB_PASSWORD" value=""/>
<server name="CACHE_STORE" value="array"/>
<server name="SESSION_DRIVER" value="array"/>
<server name="QUEUE_CONNECTION" value="sync"/>
<server name="MAIL_MAILER" value="array"/>
```

Di `tests/TestCase.php`, tambah:

```php
protected function setUp(): void
{
    parent::setUp();
    $this->withoutVite();
}
```

Di `app/Http/Controllers/Controller.php`, isi abstract class dengan:

```php
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Foundation\Validation\ValidatesRequests;

abstract class Controller
{
    use AuthorizesRequests, ValidatesRequests;
}
```

- [ ] **Step 4: Verifikasi test bawaan lulus di MariaDB**

Run: `$env:PATH = "C:\php84;" + $env:PATH; php artisan test`
Expected: PASS (2 test bawaan), output bersih.

- [ ] **Step 5: Commit**

```powershell
git add -A
git commit -m "chore: configure native PHP and MariaDB environment"
```

---

### Task 2: Money value object + komponen harga

**Files:**
- Create: `app/Support/Money.php`
- Create: `resources/views/components/price.blade.php`
- Test: `tests/Unit/MoneyTest.php`

**Interfaces:**
- Consumes: tidak ada
- Produces:
  - `final readonly class App\Support\Money` — `__construct(public int $rupiah)`, `static fromRupiah(int $rupiah): self`, `format(): string`, `add(Money $other): self`, `multiply(int $quantity): self`, `equals(Money $other): bool`. Konstruktor melempar `InvalidArgumentException` jika `$rupiah < 0`.
  - Blade component `<x-price :amount="469000" />` merender `Rp 469.000`; prop opsional `class`.

- [ ] **Step 1: Write the failing test**

`tests/Unit/MoneyTest.php`:

```php
<?php

namespace Tests\Unit;

use App\Support\Money;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_formats_rupiah_with_dot_thousands_separator(): void
    {
        $this->assertSame('Rp 469.000', Money::fromRupiah(469000)->format());
        $this->assertSame('Rp 0', Money::fromRupiah(0)->format());
    }

    public function test_adds_and_multiplies_integer_rupiah(): void
    {
        $a = Money::fromRupiah(150000);
        $b = Money::fromRupiah(50000);

        $this->assertSame(200000, $a->add($b)->rupiah);
        $this->assertSame(450000, $a->multiply(3)->rupiah);
        $this->assertTrue($a->equals(Money::fromRupiah(150000)));
    }

    public function test_rejects_negative_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Money::fromRupiah(-1);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Unit/MoneyTest.php`
Expected: FAIL — class `App\Support\Money` not found.

- [ ] **Step 3: Implement `Money` dan komponen `price`**

`app/Support/Money.php`: implementasikan sesuai Interfaces. `__construct` melempar `InvalidArgumentException('Amount must not be negative.')` bila negatif; `format()` mengembalikan `'Rp '.number_format($this->rupiah, 0, ',', '.')`; `add`, `multiply` mengembalikan instance baru.

`resources/views/components/price.blade.php`:

```blade
@props(['amount', 'class' => ''])
<span {{ $attributes->merge(['class' => $class]) }}>{{ \App\Support\Money::fromRupiah((int) $amount)->format() }}</span>
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Unit/MoneyTest.php`
Expected: PASS (3 tests).

- [ ] **Step 5: Commit**

```powershell
git add app/Support/Money.php resources/views/components/price.blade.php tests/Unit/MoneyTest.php
git commit -m "feat: add Money value object and price component"
```

---

### Task 3: Skema katalog, enum kondisi, model, dan factory

**Files:**
- Create migrations (tanggal prefix `2026_12_15_`):
  - `..._100001_create_categories_table.php`
  - `..._100002_create_collections_table.php`
  - `..._100003_create_products_table.php`
  - `..._100004_create_category_product_table.php`
  - `..._100005_create_collection_product_table.php`
  - `..._100006_create_product_images_table.php`
- Create: `app/Enums/ProductCondition.php`
- Create: `app/Models/Category.php`, `app/Models/Collection.php`, `app/Models/Product.php`, `app/Models/ProductImage.php`
- Create: `database/factories/CategoryFactory.php`, `CollectionFactory.php`, `ProductFactory.php`, `ProductImageFactory.php`
- Test: `tests/Feature/Catalog/ProductModelTest.php`

**Interfaces:**
- Consumes: `App\Support\Money`
- Produces:
  - `App\Enums\ProductCondition` (string enum): `New = 'new'`, `LikeNew = 'like_new'`, `Excellent = 'excellent'`, `Good = 'good'`, `Fair = 'fair'`; method `label(): string` (New, Like New, Excellent, Good, Fair).
  - `App\Models\Product` (pakai `SoftDeletes`): casts `price`/`compare_at_price` int, `measurements` array, `condition` `ProductCondition::class`, `is_one_of_one`/`is_published` bool, `published_at` datetime. Relasi `categories(): BelongsToMany`, `collections(): BelongsToMany`, `images(): HasMany` (order `sort_order`). Scope `scopePublished(Builder $query): void` (is_published true, published_at tidak null dan `<= now()`). Scope `scopeAvailable(Builder $query): void` (`quantity > 0`). Method `availableQuantity(): int`, `isPurchasable(): bool`, `isSoldOut(): bool`, `priceMoney(): Money`, `primaryImage(): ?ProductImage`.
  - `App\Models\ProductImage`: `url(): string` memakai disk `config('filesystems.product_media_disk')`.
  - `ProductFactory` state: `unpublished()`, `soldOut()`, `oneOfOne()`, `limited(int $quantity = 3)`. Default: published, available, `quantity = 1`, `is_one_of_one = true`, `price = 150000`, `condition = Good`.
  - `CategoryFactory` (name + slug unik), `CollectionFactory` (default `is_published = true`, `is_featured = false`), `ProductImageFactory` (default `is_primary = false`, `sort_order = 0`, `alt_text` terisi).

- [ ] **Step 1: Write the failing test**

`tests/Feature/Catalog/ProductModelTest.php`:

```php
<?php

namespace Tests\Feature\Catalog;

use App\Enums\ProductCondition;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_published_purchasable_one_of_one_product(): void
    {
        $product = Product::factory()->create(['price' => 469000, 'condition' => ProductCondition::Good]);

        $this->assertTrue($product->isPurchasable());
        $this->assertFalse($product->isSoldOut());
        $this->assertSame(1, $product->availableQuantity());
        $this->assertSame('Rp 469.000', $product->priceMoney()->format());
        $this->assertSame(ProductCondition::Good, $product->condition);
    }

    public function test_published_scope_excludes_drafts_and_future_products(): void
    {
        $visible = Product::factory()->create();
        Product::factory()->unpublished()->create();
        Product::factory()->create(['is_published' => true, 'published_at' => now()->addDay()]);

        $this->assertSame([$visible->id], Product::published()->pluck('id')->all());
    }

    public function test_sold_out_and_unpublished_products_are_not_purchasable(): void
    {
        $this->assertFalse(Product::factory()->soldOut()->create()->isPurchasable());
        $this->assertFalse(Product::factory()->unpublished()->create()->isPurchasable());
        $this->assertTrue(Product::factory()->limited(3)->create()->isPurchasable());
    }

    public function test_measurements_are_cast_to_array_and_categories_attachable(): void
    {
        $category = Category::factory()->create();
        $product = Product::factory()->create(['measurements' => ['chest_cm' => 56, 'length_cm' => 70]]);
        $product->categories()->attach($category);

        $this->assertSame(56, $product->fresh()->measurements['chest_cm']);
        $this->assertTrue($product->categories->contains($category));
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Catalog/ProductModelTest.php`
Expected: FAIL — tabel/model belum ada.

- [ ] **Step 3: Implementasi skema, enum, model, factory**

Kolom migration:

- `categories`: `id`, `name`, `slug` unique, `description` text nullable, timestamps.
- `collections`: `id`, `name`, `slug` unique, `description` text nullable, `is_published` bool default false, `is_featured` bool default false, timestamps.
- `products`: `id`, `name`, `slug` unique, `description` text, `price` unsignedInteger, `compare_at_price` unsignedInteger nullable, `brand` nullable, `size_label` string(50) nullable, `measurements` json nullable, `material` nullable, `color` nullable, `condition` string(20), `defects` text nullable, `care_instructions` text nullable, `is_one_of_one` bool default true, `quantity` unsignedInteger default 1, `is_published` bool default false, `published_at` timestamp nullable, `seo_title` nullable, `seo_description` string(500) nullable, `softDeletes()`, timestamps; index `['is_published', 'published_at']` dan `condition`. Tambah check constraint via `DB::statement`: `ALTER TABLE products ADD CONSTRAINT products_price_non_negative CHECK (price >= 0)` dan `products_quantity_non_negative CHECK (quantity >= 0)` (di method `down` drop table saja).
- `category_product` dan `collection_product`: `product_id` + `category_id`/`collection_id` foreign key cascade, primary composite.
- `product_images`: `id`, `product_id` FK cascade, `path`, `alt_text`, `sort_order` unsignedSmallInteger default 0, `is_primary` bool default false, timestamps.

Di `config/filesystems.php` tambahkan key disk: `'product_media_disk' => env('PRODUCT_MEDIA_DISK', 'public')`. `ProductImage::url()` = `Storage::disk(config('filesystems.product_media_disk'))->url($this->path)`.

`Product::isPurchasable()`: published (`is_published && published_at?->isPast()`) dan `availableQuantity() > 0`. `availableQuantity()` di plan ini mengembalikan `(int) $this->quantity`. `primaryImage()`: `$this->images->firstWhere('is_primary', true) ?? $this->images->first()`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Catalog/ProductModelTest.php`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```powershell
git add database/migrations database/factories app/Enums app/Models config/filesystems.php tests/Feature/Catalog/ProductModelTest.php
git commit -m "feat: add catalog schema, models, factories and condition enum"
```

---

### Task 4: Halaman katalog publik (home, collections, category, search)

**Files:**
- Create: `app/Services/Catalog/ProductCatalog.php`
- Create: `app/Http/Requests/Storefront/ProductSearchRequest.php`
- Create: `app/Http/Controllers/Storefront/HomeController.php`, `CollectionController.php`, `CategoryController.php`, `ProductSearchController.php`
- Create: `resources/views/components/layouts/storefront.blade.php` (layout sementara; disempurnakan Task 10), `resources/views/components/product-card.blade.php`
- Create: `resources/views/storefront/home.blade.php`, `resources/views/storefront/collections/index.blade.php`, `resources/views/storefront/collections/show.blade.php`, `resources/views/storefront/categories/show.blade.php`, `resources/views/storefront/search.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Storefront/CatalogPagesTest.php` (hapus `tests/Feature/ExampleTest.php`)

**Interfaces:**
- Consumes: `Product::published()`, `Product::available()`, `Product::primaryImage()`, `<x-price>`
- Produces:
  - `App\Services\Catalog\ProductCatalog`:
    - `paginate(array $filters): LengthAwarePaginator` — key filter: `q`, `category`, `collection`, `size`, `condition`, `sort`, `per_page` (default 12). Sort valid: `newest` (default, `published_at desc`), `price_asc`, `price_desc`, `name_asc`; nilai lain fallback ke `newest`. `q` mencari case-insensitive di `name`, `brand`, `description` (escape `%`, `_`, `\` di term). Eager load `images`, `categories`. `withQueryString()`.
    - `related(Product $product, int $limit = 4): Collection` — hanya published + available, bukan produk sendiri, prioritaskan kategori yang sama lalu lengkapi dari produk tersedia lain.
  - Route name: `home`, `collections.index`, `collections.show` (`/collections/{slug}`), `categories.show` (`/categories/{slug}`), `search` (`/search`).
  - `CollectionController::show(string $slug)` hanya collection `is_published = true`, lainnya 404. `CategoryController::show(string $slug)` 404 bila tidak ada.
  - Komponen `<x-product-card :product="$product" />` menampilkan link ke `route('products.show', $product->slug)`, nama, `<x-price :amount="$product->price" />`, label `Stok habis` bila `$product->isSoldOut()`.

- [ ] **Step 1: Write the failing test**

`tests/Feature/Storefront/CatalogPagesTest.php`:

```php
<?php

namespace Tests\Feature\Storefront;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_shows_featured_collections_and_available_published_products(): void
    {
        $featured = Collection::factory()->create(['name' => 'Drop Klasik', 'is_published' => true, 'is_featured' => true]);
        Collection::factory()->create(['name' => 'Draft Drop', 'is_published' => false, 'is_featured' => true]);
        Product::factory()->create(['name' => 'Jaket Visible']);
        Product::factory()->unpublished()->create(['name' => 'Jaket Hidden']);
        Product::factory()->soldOut()->create(['name' => 'Jaket SoldOut']);

        $this->get('/')->assertOk()
            ->assertSee('Drop Klasik')
            ->assertDontSee('Draft Drop')
            ->assertSee('Jaket Visible')
            ->assertDontSee('Jaket Hidden')
            ->assertDontSee('Jaket SoldOut');
    }

    public function test_unpublished_collection_and_missing_category_return_404(): void
    {
        Collection::factory()->create(['slug' => 'rahasia', 'is_published' => false]);

        $this->get('/collections/rahasia')->assertNotFound();
        $this->get('/categories/tidak-ada')->assertNotFound();
    }

    public function test_collection_page_lists_its_published_products(): void
    {
        $collection = Collection::factory()->create(['slug' => 'denim', 'is_published' => true]);
        $in = Product::factory()->create(['name' => 'Celana Denim']);
        $in->collections()->attach($collection);
        Product::factory()->create(['name' => 'Kemeja Lain']);

        $this->get('/collections/denim')->assertOk()
            ->assertSee('Celana Denim')->assertDontSee('Kemeja Lain');
    }

    public function test_collections_index_and_category_page_only_show_published_content(): void
    {
        Collection::factory()->create(['name' => 'Koleksi Publik', 'is_published' => true]);
        Collection::factory()->create(['name' => 'Koleksi Draft', 'is_published' => false]);
        $category = Category::factory()->create(['name' => 'Outerwear', 'slug' => 'outerwear']);
        $product = Product::factory()->create(['name' => 'Jaket Kategori']);
        $product->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Draft Kategori'])->categories()->attach($category);

        $this->get('/collections')->assertOk()->assertSee('Koleksi Publik')->assertDontSee('Koleksi Draft');
        $this->get('/categories/outerwear')->assertOk()->assertSee('Jaket Kategori')->assertDontSee('Jaket Draft Kategori');
    }

    public function test_search_filters_and_sorts_without_leaking_unpublished_products(): void
    {
        $category = Category::factory()->create(['slug' => 'outerwear']);
        $cheap = Product::factory()->create(['name' => 'Jaket Murah', 'price' => 100000, 'size_label' => 'M']);
        $pricey = Product::factory()->create(['name' => 'Jaket Mahal', 'price' => 400000, 'size_label' => 'L']);
        $cheap->categories()->attach($category);
        $pricey->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Hidden']);

        $this->get('/search?q=Jaket')->assertOk()
            ->assertSee('Jaket Murah')->assertSee('Jaket Mahal')->assertDontSee('Jaket Hidden');

        $this->get('/search?category=outerwear&sort=price_asc')->assertOk()
            ->assertSeeInOrder(['Jaket Murah', 'Jaket Mahal']);

        $this->get('/search?size=L')->assertOk()->assertSee('Jaket Mahal')->assertDontSee('Jaket Murah');
    }

    public function test_search_handles_unknown_sort_missing_filter_and_empty_result(): void
    {
        Product::factory()->create(['name' => 'Jaket Biasa']);

        $this->get('/search?sort=drop_table;--')->assertOk()->assertSee('Jaket Biasa');
        $this->get('/search?category=tidak-ada')->assertOk()->assertSee('Produk tidak ditemukan');
        $this->get('/search?q='.str_repeat('a', 101))->assertStatus(302)->assertSessionHasErrors('q');
    }
}
```

Tambahkan `CollectionFactory` di Task 3 (default `is_published = true`, `is_featured = false`).

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Storefront/CatalogPagesTest.php`
Expected: FAIL — route `/` masih mengembalikan view welcome / route belum ada.

- [ ] **Step 3: Implementasi service, controller, route, view**

`ProductSearchRequest`: `authorize(): true`; rules: `q` nullable|string|max:100, `category` nullable|string|max:100, `collection` nullable|string|max:100, `size` nullable|string|max:50, `condition` nullable|string|max:20, `sort` nullable|string|max:20.

Routes di `routes/web.php`:

```php
Route::get('/', HomeController::class)->name('home');
Route::get('/collections', [CollectionController::class, 'index'])->name('collections.index');
Route::get('/collections/{slug}', [CollectionController::class, 'show'])->name('collections.show');
Route::get('/categories/{slug}', [CategoryController::class, 'show'])->name('categories.show');
Route::get('/search', ProductSearchController::class)->name('search');
```

Controllers mengembalikan view dengan data yang dibutuhkan; `HomeController` menampilkan koleksi `is_published && is_featured`, 8 produk terbaru published+available, dan link ke `/collections` dan `/search`. Semua halaman memakai `<x-layouts.storefront>` dengan heading `<h1>` tunggal. Layout storefront memuat `@vite(['resources/css/app.css', 'resources/js/app.js'])`, navigasi ke Home, Collections, Search, Cart (`route('cart.index')`), Login/Register atau link akun nanti (pakai `Route::has()` agar aman sebelum task auth), dan footer dengan link policy (route `policies.show` dibuat Task 10; pakai `url('/policies/shipping')` dulu).

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Storefront/CatalogPagesTest.php`
Expected: PASS (6 tests).

- [ ] **Step 5: Commit**

```powershell
git add app/Services/Catalog app/Http/Requests/Storefront app/Http/Controllers/Storefront routes/web.php resources/views tests/Feature/Storefront
git commit -m "feat: add public catalog pages with search, filters and sorting"
```

---

### Task 5: Product detail page + structured data

**Files:**
- Create: `app/Http/Controllers/Storefront/ProductController.php`
- Create: `app/Support/Seo/ProductSchema.php`
- Create: `resources/views/storefront/products/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Storefront/ProductPageTest.php`

**Interfaces:**
- Consumes: `ProductCatalog::related()`, `<x-product-card>`, `<x-price>`, `<x-layouts.storefront>`
- Produces:
  - Route `GET /products/{slug}` name `products.show` → `ProductController::show(string $slug): View`; hanya produk published (selain itu 404).
  - `App\Support\Seo\ProductSchema`: `product(Product $product): array` (schema.org Product: `@context`, `@type`, `name`, `description`, `sku` = id string, `brand`, `image` = array URL absolut, `offers` = `@type Offer`, `url` = `route('products.show', $slug)`, `priceCurrency` `IDR`, `price` int, `availability` `InStock`/`OutOfStock`); `breadcrumbs(Product $product): array` (BreadcrumbList: Home → Product).

- [ ] **Step 1: Write the failing test**

`tests/Feature/Storefront/ProductPageTest.php`:

```php
<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_pdp_shows_thrift_disclosure_fields_and_product_json_ld(): void
    {
        $product = Product::factory()->create([
            'name' => 'Jaket Vintage 90s',
            'slug' => 'jaket-vintage-90s',
            'price' => 469000,
            'compare_at_price' => 599000,
            'brand' => 'Levi\'s',
            'size_label' => 'L',
            'measurements' => ['chest_cm' => 56, 'length_cm' => 70],
            'material' => 'Denim',
            'color' => 'Biru',
            'defects' => 'Ada noda kecil di bagian manset kanan.',
            'care_instructions' => 'Cuci tangan dengan air dingin.',
        ]);
        ProductImage::factory()->create(['product_id' => $product->id, 'alt_text' => 'Foto depan jaket', 'is_primary' => true]);

        $response = $this->get('/products/jaket-vintage-90s')->assertOk()
            ->assertSee('Jaket Vintage 90s')
            ->assertSee('Rp 469.000')
            ->assertSee('One of One')
            ->assertSee('Good')
            ->assertSee('L')
            ->assertSee('56')
            ->assertSee('Denim')
            ->assertSee('Ada noda kecil di bagian manset kanan.')
            ->assertSee('Cuci tangan dengan air dingin.')
            ->assertSee('Tambah ke keranjang')
            ->assertSee('alt="Foto depan jaket"', false);

        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $response->getContent(), $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Product', $schema['@type']);
        $this->assertSame(469000, $schema['offers']['price']);
        $this->assertSame('IDR', $schema['offers']['priceCurrency']);
        $this->assertSame('InStock', $schema['offers']['availability']);
    }

    public function test_pdp_sold_out_state_and_related_products_hide_unavailable_items(): void
    {
        $soldOut = Product::factory()->soldOut()->create(['name' => 'Kemeja SoldOut', 'slug' => 'kemeja-soldout']);
        $product = Product::factory()->create(['name' => 'Jaket Utama', 'slug' => 'jaket-utama']);
        $category = \App\Models\Category::factory()->create();
        foreach ([$product, $soldOut] as $item) {
            $item->categories()->attach($category);
        }
        Product::factory()->create(['name' => 'Jaket Related Available'])->categories()->attach($category);
        Product::factory()->unpublished()->create(['name' => 'Jaket Related Draft'])->categories()->attach($category);

        $this->get('/products/kemeja-soldout')->assertOk()
            ->assertSee('Stok habis')
            ->assertDontSee('Tambah ke keranjang');

        $this->get('/products/jaket-utama')->assertOk()
            ->assertSee('Jaket Related Available')
            ->assertDontSee('Kemeja SoldOut')
            ->assertDontSee('Jaket Related Draft');
    }

    public function test_unpublished_product_returns_404(): void
    {
        Product::factory()->unpublished()->create(['slug' => 'draft-item']);

        $this->get('/products/draft-item')->assertNotFound();
    }

    public function test_product_name_with_script_tag_is_escaped_in_html_and_json_ld(): void
    {
        $product = Product::factory()->create(['name' => 'Jaket </script><script>alert(1)</script>', 'slug' => 'xss-test']);

        $response = $this->get('/products/xss-test')->assertOk();
        $html = $response->getContent();

        $this->assertStringNotContainsString('</script><script>alert(1)</script>', $html);
        preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
        $schema = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($product->name, $schema['name']);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Storefront/ProductPageTest.php`
Expected: FAIL — route `/products/...` 404.

- [ ] **Step 3: Implementasi PDP**

PDP menampilkan: galeri gambar (alt text, `loading="lazy"` kecuali gambar utama, `width`/`height` atau `aspect-[3/4]`), nama produk, harga + compare-at price (dicoret bila ada), label `One of One` bila `is_one_of_one` atau `Limited` + jumlah tersedia, kondisi (`$product->condition->label()`), brand, size label, semua measurements (label + nilai cm), material, color, defects (atau `Tidak ada cacat tercatat.`), care instructions, info pengiriman (`Pengiriman`) dan kebijakan pengembalian (`Pengembalian`) dengan link ke `/policies/shipping` dan `/policies/refund`, form Add to cart `POST route('cart.items.store')` dengan `product_id` dan `quantity` (disabled + teks `Stok habis` bila `!$product->isPurchasable()`), serta produk terkait dari `ProductCatalog::related()`.

JSON-LD dirender di view memakai `json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)` di dalam `<script type="application/ld+json">`, untuk `ProductSchema::product()` dan `ProductSchema::breadcrumbs()`.

`ProductController::show`: `Product::published()->where('slug', $slug)->with(['images', 'categories'])->firstOrFail()`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Storefront/ProductPageTest.php`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```powershell
git add app/Http/Controllers/Storefront/ProductController.php app/Support/Seo resources/views/storefront/products routes/web.php tests/Feature/Storefront/ProductPageTest.php
git commit -m "feat: add product detail page with disclosure fields and JSON-LD"
```

---

### Task 6: Autentikasi customer (Fortify)

**Files:**
- Create via composer: `laravel/fortify`, `config/fortify.php`, `app/Actions/Fortify/CreateNewUser.php`, `app/Providers/FortifyServiceProvider.php` (registered di `bootstrap/providers.php`)
- Create: `resources/views/auth/login.blade.php`, `register.blade.php`, `forgot-password.blade.php`, `reset-password.blade.php`, `resources/views/components/layouts/auth.blade.php`
- Create: `app/Http/Controllers/Account/AccountController.php`
- Create: `resources/views/account/index.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/Auth/RegistrationTest.php`, `LoginTest.php`, `PasswordResetTest.php`, `tests/Feature/Account/AccountAccessTest.php`

**Interfaces:**
- Consumes: layout & komponen dari Task 4
- Produces:
  - Route Fortify bernama: `login` (GET/POST), `logout` (POST), `register` (GET/POST), `password.request`, `password.email`, `password.reset`, `password.store`.
  - Setelah login/register redirect ke `/account` (`config('fortify.home') = '/account'`).
  - `GET /account` name `account.index` (middleware `auth`) → `AccountController::index(Request $request): View`.
  - `App\Actions\Fortify\CreateNewUser::create(array $input): User`.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/Auth/RegistrationTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_is_redirected_to_account(): void
    {
        $response = $this->post('/register', [
            'name' => 'Siti',
            'email' => 'siti@example.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect('/account');
        $this->assertAuthenticated();
        $user = User::where('email', 'siti@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_registration_rejects_duplicate_email_and_short_password(): void
    {
        User::factory()->create(['email' => 'ada@example.test']);

        $this->post('/register', [
            'name' => 'A', 'email' => 'ada@example.test',
            'password' => '123', 'password_confirmation' => '123',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }
}
```

`tests/Feature/Auth/LoginTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertRedirect('/account');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_fails_and_login_is_throttled(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'rahasia123'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
```

`tests/Feature/Auth/PasswordResetTest.php`:

```php
<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_only_for_existing_email_but_response_is_identical(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.test']);

        $existing = $this->post('/forgot-password', ['email' => $user->email]);
        $unknown = $this->post('/forgot-password', ['email' => 'tidak-ada@example.test']);

        $existing->assertSessionHas('status');
        $unknown->assertSessionHas('status');
        $this->assertSame($existing->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.test']);
        $this->post('/forgot-password', ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;
            return true;
        });

        $this->post('/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'barubaru123',
            'password_confirmation' => 'barubaru123',
        ])->assertRedirect('/login');

        $this->assertTrue(Hash::check('barubaru123', $user->fresh()->password));
    }
}
```

`tests/Feature/Account/AccountAccessTest.php`:

```php
<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/account')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_open_account_page(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/account')->assertOk()->assertSee($user->name);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Auth tests/Feature/Account/AccountAccessTest.php`
Expected: FAIL — route `/register`, `/login`, `/account` belum ada.

- [ ] **Step 3: Implementasi Fortify dan view auth**

```powershell
composer require laravel/fortify
php artisan vendor:publish --provider="Laravel\Fortify\FortifyServiceProvider"
```

`config/fortify.php`: `'home' => '/account'`; `'features' => [Features::registration(), Features::resetPasswords()]`; biarkan view default (controller Fortify akan memakai `Fortify::loginView` dsb).

`app/Providers/FortifyServiceProvider.php` (`boot`):
```php
Fortify::createUsersUsing(CreateNewUser::class);
Fortify::loginView(fn () => view('auth.login'));
Fortify::registerView(fn () => view('auth.register'));
Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
Fortify::resetPasswordView(fn (\Illuminate\Http\Request $request) => view('auth.reset-password', ['request' => $request]));
```

`CreateNewUser::create(array $input): User`: validasi `name` required|string|max:255, `email` required|string|email|max:255|unique:users, `password` required|string|`Password::min(8)`|confirmed; buat `User::create` dengan `Hash::make`.

View auth: form dengan `@csrf`, label eksplisit, error `@error`, tombol submit; login juga punya link ke register dan forgot-password. Layout `components/layouts/auth.blade.php` dengan judul unik dan `noindex`.

Route `/account` di `routes/web.php`:
```php
Route::middleware('auth')->prefix('account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'index'])->name('index');
});
```
`AccountController::index(Request $request): View` → `view('account.index', ['user' => $request->user()])`. View menampilkan nama user dan link ke Profil (`url('/account/profile')`) dan Alamat (`url('/account/addresses')`), serta form logout `POST route('logout')`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Auth tests/Feature/Account/AccountAccessTest.php`
Expected: PASS (7 tests).

- [ ] **Step 5: Commit**

```powershell
git add -A
git commit -m "feat: add customer authentication with Fortify"
```

---

### Task 7: Profil dan buku alamat customer

**Files:**
- Create: `database/migrations/2026_12_15_100007_create_addresses_table.php`
- Create: `app/Models/Address.php`, `database/factories/AddressFactory.php`
- Create: `app/Policies/AddressPolicy.php`
- Create: `app/Http/Requests/Account/UpdateProfileRequest.php`, `StoreAddressRequest.php`, `UpdateAddressRequest.php`
- Create: `app/Http/Controllers/Account/ProfileController.php`, `AddressController.php`
- Create: `resources/views/account/profile.blade.php`, `addresses/index.blade.php`, `create.blade.php`, `edit.blade.php`, `resources/views/components/layouts/account.blade.php`
- Modify: `app/Models/User.php` (relasi `addresses()`), `routes/web.php`
- Test: `tests/Feature/Account/ProfileTest.php`, `AddressTest.php`

**Interfaces:**
- Consumes: auth Task 6, `AccountController`
- Produces:
  - Tabel `addresses`: `id`, `user_id` FK cascade, `label` nullable, `recipient_name`, `phone` string(30), `line1`, `line2` nullable, `city`, `province`, `postal_code` string(10), `country` string(2) default `ID`, `is_default` bool default false, timestamps; index `user_id`.
  - `User::addresses(): HasMany`.
  - `App\Policies\AddressPolicy`: `create(User): bool` true; `update`/`delete(User, Address): bool` hanya pemilik; method lain (`viewAny`) true.
  - Route name: `account.profile.edit` (GET `/account/profile`), `account.profile.update` (PATCH `/account/profile`), `account.addresses.index|create|store|edit|update|destroy` (`/account/addresses`, parameter `{address}`).
  - `AddressController` wajib `$this->authorize('create', Address::class)` di `store`, `$this->authorize('update', $address)` di `edit`/`update`, `$this->authorize('delete', $address)` di `destroy`. Alamat pertama user otomatis `is_default = true`. Jika menyimpan `is_default = true`, alamat lain user di-set `is_default = false` dalam transaction. `index` hanya menampilkan `$request->user()->addresses()->orderByDesc('is_default')->get()`. `edit`/`destroy` untuk alamat milik orang lain → 403.
  - `UpdateProfileRequest`: `name` required|string|max:255, `email` required|string|email|max:255|unique:users,email,{id user login}. Update juga me-reset `email_verified_at` menjadi null bila email berubah.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/Account/ProfileTest.php`:

```php
<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_profile_but_cannot_take_another_users_email(): void
    {
        User::factory()->create(['email' => 'dipakai@example.test']);
        $user = User::factory()->create(['name' => 'Lama', 'email' => 'lama@example.test']);

        $this->actingAs($user)->patch('/account/profile', ['name' => 'Baru', 'email' => 'baru@example.test'])
            ->assertRedirect('/account/profile');
        $this->assertSame('Baru', $user->fresh()->name);
        $this->assertSame('baru@example.test', $user->fresh()->email);

        $this->actingAs($user)->patch('/account/profile', ['name' => 'Baru', 'email' => 'dipakai@example.test'])
            ->assertSessionHasErrors('email');
        $this->assertSame('baru@example.test', $user->fresh()->email);
    }

    public function test_guest_cannot_update_profile(): void
    {
        $this->patch('/account/profile', ['name' => 'X', 'email' => 'x@example.test'])
            ->assertRedirect('/login');
    }
}
```

`tests/Feature/Account/AddressTest.php`:

```php
<?php

namespace Tests\Feature\Account;

use App\Models\Address;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Rumah',
            'recipient_name' => 'Siti',
            'phone' => '081234567890',
            'line1' => 'Jl. Merdeka No. 1',
            'line2' => null,
            'city' => 'Bandung',
            'province' => 'Jawa Barat',
            'postal_code' => '40111',
            'is_default' => false,
        ], $overrides);
    }

    public function test_user_can_create_update_list_and_delete_own_addresses(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', $this->payload())->assertRedirect('/account/addresses');
        $address = $user->addresses()->firstOrFail();
        $this->assertTrue($address->is_default);

        $this->actingAs($user)->post('/account/addresses', $this->payload(['label' => 'Kantor', 'city' => 'Jakarta', 'is_default' => true]))
            ->assertRedirect('/account/addresses');
        $office = $user->addresses()->where('label', 'Kantor')->firstOrFail();
        $this->assertTrue($office->is_default);
        $this->assertFalse($address->fresh()->is_default);

        $this->actingAs($user)->get('/account/addresses')->assertOk()->assertSee('Rumah')->assertSee('Kantor');

        $this->actingAs($user)->patch("/account/addresses/{$address->id}", $this->payload(['city' => 'Bogor']))
            ->assertRedirect('/account/addresses');
        $this->assertSame('Bogor', $address->fresh()->city);

        $this->actingAs($user)->delete("/account/addresses/{$office->id}")->assertRedirect('/account/addresses');
        $this->assertNull($office->fresh());
    }

    public function test_user_cannot_modify_or_delete_another_users_address(): void
    {
        $owner = User::factory()->create();
        $address = Address::factory()->create(['user_id' => $owner->id]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get('/account/addresses')->assertOk()->assertDontSee($address->recipient_name);
        $this->actingAs($intruder)->get("/account/addresses/{$address->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->patch("/account/addresses/{$address->id}", $this->payload())->assertForbidden();
        $this->actingAs($intruder)->delete("/account/addresses/{$address->id}")->assertForbidden();
        $this->assertNotNull($address->fresh());
    }

    public function test_address_validation_rejects_invalid_payload(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/account/addresses', ['recipient_name' => '', 'phone' => '', 'email' => 'bukan-email'])
            ->assertSessionHasErrors(['recipient_name', 'phone', 'line1', 'city', 'province', 'postal_code']);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Account/ProfileTest.php tests/Feature/Account/AddressTest.php`
Expected: FAIL — route dan tabel belum ada.

- [ ] **Step 3: Implementasi model, policy, request, controller, view**

Migration & model `Address` (`$fillable`: semua kolom; cast `is_default` bool). `AddressFactory` membuat alamat valid milik `User::factory()`.

Request rules: `recipient_name` required|string|max:255, `phone` required|string|max:30 (regex `/^[0-9+\-\s]{8,30}$/`), `line1` required|string|max:255, `line2` nullable|string|max:255, `city` required|string|max:100, `province` required|string|max:100, `postal_code` required|string|max:10, `label` nullable|string|max:50, `is_default` sometimes|boolean.

`AddressController` resource methods sesuai Interfaces, memakai `DB::transaction` untuk logika default. View mensyaratkan: form alamat dengan field di atas, tombol simpan, daftar alamat dengan tombol edit/hapus (`@method('delete')` + `@csrf`), dan pesan `@if (session('status'))`.

Layout `components/layouts/account.blade.php`: navigasi ke Profil, Alamat, Kembali ke toko; logout form; `noindex`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Account`
Expected: PASS (semua test account: access, profile, address).

- [ ] **Step 5: Commit**

```powershell
git add app database tests/Feature/Account resources/views/account resources/views/components/layouts/account.blade.php routes/web.php
git commit -m "feat: add customer profile and address book with ownership policy"
```

---

### Task 8: `CartService` berbasis session

**Files:**
- Create: `app/Exceptions/ProductUnavailableException.php`
- Create: `app/Data/CartLine.php`
- Create: `app/Services/Cart/CartService.php`
- Test: `tests/Feature/Cart/CartServiceTest.php`

**Interfaces:**
- Consumes: `Product::isPurchasable()`, `Product::availableQuantity()`, `Product::isSoldOut()`
- Produces:
  - `App\Exceptions\ProductUnavailableException extends \RuntimeException`.
  - `final readonly class App\Data\CartLine` — `__construct(public int $productId, public ?Product $product, public int $quantity, public ?string $issue = null)`; `isAvailable(): bool`, `unitPrice(): int`, `lineTotal(): int`, `productName(): string`.
  - `App\Services\Cart\CartService` dengan constructor `__construct(private readonly \Illuminate\Contracts\Session\Session $session)`:
    - `raw(): array` — `array<int,int>` product_id => quantity dari session key `cart`.
    - `add(Product $product, int $quantity = 1): void` — lempar `ProductUnavailableException` bila produk tidak purchasable (`'Produk tidak tersedia.'`) atau total qty (existing + baru) > `availableQuantity()` (`'Stok tidak mencukupi.'`).
    - `update(Product $product, int $quantity): void` — `$quantity < 1` lempar `\InvalidArgumentException`; qty > available lempar `ProductUnavailableException`.
    - `remove(int $productId): void`, `clear(): void`, `count(): int` (total kuantitas).
    - `lines(): Collection<int, CartLine>` — urutan sesuai `raw()`. Produk diambil ulang dari DB. Issue: produk hilang/soft-deleted atau tidak published → `'unavailable'`; `availableQuantity() <= 0` → `'sold_out'`; `quantity > availableQuantity()` → `'insufficient_stock'`.
    - `subtotal(): int` — total `lineTotal()` hanya untuk line `isAvailable()`.
    - `hasIssues(): bool` — ada line dengan issue.

- [ ] **Step 1: Write the failing test**

`tests/Feature/Cart/CartServiceTest.php`:

```php
<?php

namespace Tests\Feature\Cart;

use App\Exceptions\ProductUnavailableException;
use App\Models\Product;
use App\Services\Cart\CartService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartServiceTest extends TestCase
{
    use RefreshDatabase;

    private function cart(): CartService
    {
        return app(CartService::class);
    }

    public function test_add_update_remove_and_subtotal_use_server_prices(): void
    {
        $product = Product::factory()->limited(3)->create(['price' => 125000]);

        $this->cart()->add($product, 2);
        $this->assertSame(2, $this->cart()->count());
        $this->assertSame(250000, $this->cart()->subtotal());

        $this->cart()->update($product, 3);
        $this->assertSame(375000, $this->cart()->subtotal());

        $this->cart()->remove($product->id);
        $this->assertSame(0, $this->cart()->count());
    }

    public function test_one_of_one_cannot_be_added_twice_or_updated_beyond_stock(): void
    {
        $product = Product::factory()->oneOfOne()->create();
        $this->cart()->add($product, 1);

        try {
            $this->cart()->add($product, 1);
            $this->fail('Expected ProductUnavailableException');
        } catch (ProductUnavailableException $e) {
            $this->assertSame('Stok tidak mencukupi.', $e->getMessage());
        }

        $this->expectException(ProductUnavailableException::class);
        $this->cart()->update($product, 2);
    }

    public function test_rejects_unpublished_sold_out_and_invalid_quantity(): void
    {
        foreach ([Product::factory()->unpublished()->create(), Product::factory()->soldOut()->create()] as $product) {
            try {
                $this->cart()->add($product);
                $this->fail('Expected ProductUnavailableException');
            } catch (ProductUnavailableException $e) {
                $this->assertSame('Produk tidak tersedia.', $e->getMessage());
            }
        }

        $product = Product::factory()->create();
        $this->expectException(\InvalidArgumentException::class);
        $this->cart()->update($product, 0);
    }

    public function test_stale_lines_are_flagged_and_excluded_from_subtotal(): void
    {
        $available = Product::factory()->create(['price' => 100000]);
        $soldLater = Product::factory()->limited(2)->create(['price' => 50000]);
        $unpublishedLater = Product::factory()->create(['price' => 70000]);

        $this->cart()->add($available);
        $this->cart()->add($soldLater, 2);
        $this->cart()->add($unpublishedLater);

        $soldLater->update(['quantity' => 1]);
        $unpublishedLater->update(['is_published' => false]);

        $lines = $this->cart()->lines()->keyBy('productId');
        $this->assertTrue($lines[$available->id]->isAvailable());
        $this->assertSame('insufficient_stock', $lines[$soldLater->id]->issue);
        $this->assertSame('unavailable', $lines[$unpublishedLater->id]->issue);
        $this->assertTrue($this->cart()->hasIssues());
        $this->assertSame(100000, $this->cart()->subtotal());
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Cart/CartServiceTest.php`
Expected: FAIL — class `CartService` tidak ada.

- [ ] **Step 3: Implementasi `CartService`, `CartLine`, exception**

Session disimpan sebagai `array<int,int>` di key `cart` (`$this->session->get('cart', [])`). `add` menggabungkan quantity existing. `lines()` memuat `Product::with('images')->whereIn('id', array_keys($raw))->get()->keyBy('id')`. `CartLine::productName()` → nama produk atau `'Produk tidak tersedia'`; `unitPrice()` → `$this->product?->price ?? 0`; `lineTotal()` → `$this->isAvailable() ? $this->unitPrice() * $this->quantity : 0`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Cart/CartServiceTest.php`
Expected: PASS (4 tests).

- [ ] **Step 5: Commit**

```powershell
git add app/Exceptions app/Data app/Services/Cart tests/Feature/Cart/CartServiceTest.php
git commit -m "feat: add session cart service with server-side stock validation"
```

---

### Task 9: Halaman cart dan endpoint cart

**Files:**
- Create: `app/Http/Requests/Storefront/AddToCartRequest.php`, `UpdateCartRequest.php`
- Create: `app/Http/Controllers/Storefront/CartController.php`
- Create: `resources/views/storefront/cart/index.blade.php`
- Modify: `resources/views/storefront/products/show.blade.php` (form Add to cart mengarah ke route), `routes/web.php`
- Test: `tests/Feature/Cart/CartHttpTest.php`

**Interfaces:**
- Consumes: `CartService`, `CartLine`, `ProductUnavailableException`, `<x-price>`
- Produces:
  - Route name: `cart.index` (GET `/cart`), `cart.items.store` (POST `/cart/items`), `cart.items.update` (PATCH `/cart/items/{product}`), `cart.items.destroy` (DELETE `/cart/items/{product}`).
  - `AddToCartRequest`: `product_id` required|integer, `quantity` required|integer|min:1|max:10.
  - `UpdateCartRequest`: `quantity` required|integer|min:1|max:10.
  - `CartController`: method `index()`, `store(AddToCartRequest)`, `update(UpdateCartRequest, int $product)`, `destroy(int $product)` — semua mengembalikan `RedirectResponse` kecuali `index` `View`. Sukses `store` → redirect back dengan flash `status` `'Produk ditambahkan ke keranjang.'`. Gagal `ProductUnavailableException` → redirect back dengan flash `error` berisi pesan exception. `product` tidak ditemukan → 404.

- [ ] **Step 1: Write the failing test**

`tests/Feature/Cart/CartHttpTest.php`:

```php
<?php

namespace Tests\Feature\Cart;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartHttpTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cart_page_shows_empty_state(): void
    {
        $this->get('/cart')->assertOk()->assertSee('Keranjang masih kosong');
    }

    public function test_guest_can_add_update_and_remove_item(): void
    {
        $product = Product::factory()->limited(3)->create(['name' => 'Jaket Denim', 'price' => 120000]);

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect()->assertSessionHas('status', 'Produk ditambahkan ke keranjang.');

        $this->get('/cart')->assertOk()
            ->assertSee('Jaket Denim')
            ->assertSee('Rp 240.000')
            ->assertSee('Lanjut ke checkout');

        $this->patch("/cart/items/{$product->id}", ['quantity' => 3])->assertRedirect();
        $this->get('/cart')->assertSee('Rp 360.000');

        $this->delete("/cart/items/{$product->id}")->assertRedirect();
        $this->get('/cart')->assertSee('Keranjang masih kosong');
    }

    public function test_adding_unavailable_item_or_exceeding_stock_is_rejected_with_message(): void
    {
        $oneOfOne = Product::factory()->oneOfOne()->create();
        $this->post('/cart/items', ['product_id' => $oneOfOne->id, 'quantity' => 1])->assertRedirect();

        $this->post('/cart/items', ['product_id' => $oneOfOne->id, 'quantity' => 1])
            ->assertSessionHas('error', 'Stok tidak mencukupi.');
        $this->get('/cart')->assertSee('Rp '.number_format($oneOfOne->price, 0, ',', '.'));

        $soldOut = Product::factory()->soldOut()->create();
        $this->post('/cart/items', ['product_id' => $soldOut->id, 'quantity' => 1])
            ->assertSessionHas('error', 'Produk tidak tersedia.');
    }

    public function test_cart_rejects_tampered_quantity_and_non_numeric_product(): void
    {
        $product = Product::factory()->create();

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 0])->assertSessionHasErrors('quantity');
        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 99])->assertSessionHasErrors('quantity');
        $this->post('/cart/items', ['product_id' => 'abc', 'quantity' => 1])->assertSessionHasErrors('product_id');
        $this->patch('/cart/items/999999', ['quantity' => 1])->assertNotFound();
    }

    public function test_cart_survives_login_and_stale_line_is_marked_in_ui(): void
    {
        $product = Product::factory()->create(['name' => 'Kemeja Flanel', 'price' => 90000]);
        $user = User::factory()->create();

        $this->post('/cart/items', ['product_id' => $product->id, 'quantity' => 1]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/account');

        $this->get('/cart')->assertOk()->assertSee('Kemeja Flanel');

        $product->update(['quantity' => 0]);
        $this->get('/cart')->assertOk()->assertSee('Stok habis')->assertSee('Rp 0');
    }
}
```

Catatan: `UserFactory` default password harus `'password'` (sudah default Laravel).

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Cart/CartHttpTest.php`
Expected: FAIL — route `/cart` belum ada.

- [ ] **Step 3: Implementasi controller, request, view, route**

`CartController::store`: cari `Product::find($request->validated('product_id'))`; bila null atau `ProductUnavailableException` tertangkap → redirect back dengan flash `error` (null → `'Produk tidak tersedia.'`). `update`/`destroy` menerima `int $product` (route tidak memakai model binding agar produk soft-deleted tidak 404 saat hapus? gunakan `Product::withTrashed()->findOrFail($product)` untuk destroy, dan `Product::findOrFail($product)` untuk update sebelum memanggil service).

View cart: judul `Keranjang`, daftar line (nama, gambar utama dengan alt, `<x-price :amount="...">` untuk harga satuan dan line total, form update qty, tombol hapus), pesan issue per line (`Stok habis`, `Stok tidak mencukupi`, `Produk tidak tersedia`), total subtotal `<x-price :amount="$subtotal" />`, tombol/link `Lanjut ke checkout` ke `/checkout`, empty state `Keranjang masih kosong` dengan link belanja. Tampilkan flash `status` dan `error`. Layout memakai `noindex`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Cart`
Expected: PASS (semua test cart: service + http).

- [ ] **Step 5: Commit**

```powershell
git add app/Http/Controllers/Storefront/CartController.php app/Http/Requests/Storefront routes/web.php resources/views/storefront/cart resources/views/storefront/products/show.blade.php tests/Feature/Cart/CartHttpTest.php
git commit -m "feat: add cart page and endpoints"
```

---

### Task 10: Halaman statis, contact, SEO, dan layout storefront final

**Files:**
- Create: `config/policies.php`
- Create: `app/Http/Controllers/Storefront/ContactController.php`, `PolicyPageController.php`
- Create: `app/Http/Requests/Storefront/StoreContactRequest.php`
- Create: `app/Mail/ContactMessage.php`, `resources/views/emails/contact.blade.php`
- Create: `resources/views/storefront/contact.blade.php`, `resources/views/storefront/policies/show.blade.php`
- Modify: `app/Providers/AppServiceProvider.php` (rate limiter `contact`), `config/mail.php` (key `contact_address`), `routes/web.php`, `resources/views/components/layouts/storefront.blade.php` (meta SEO lengkap + footer)
- Modify semua view storefront untuk memakai props SEO yang benar
- Test: `tests/Feature/Storefront/ContactTest.php`, `StaticPagesTest.php`, `SeoTest.php`

**Interfaces:**
- Consumes: layout storefront, auth routes (Task 6), cart routes (Task 9)
- Produces:
  - `config/policies.php`: array slug => `['title' => string, 'body' => string]` untuk `shipping`, `refund`, `privacy`, `terms`. `PolicyPageController::show(string $slug): View` → 404 bila slug tidak ada.
  - Route `contact.show` (GET `/contact`), `contact.store` (POST `/contact`, middleware `throttle:contact`), `policies.show` (GET `/policies/{slug}`, name `policies.show`).
  - Rate limiter `contact`: `Limit::perMinute(3)->by($request->ip())` didaftarkan di `AppServiceProvider::boot()`.
  - `App\Mail\ContactMessage` (implements `ShouldQueue`): constructor `(public readonly string $senderName, public readonly string $senderEmail, public readonly string $subjectLine, public readonly string $bodyText)`; envelope subject `'Pesan kontak: '.$this->subjectLine`, replyTo pengirim; content view `emails.contact`. Dikirim ke `config('mail.contact_address')` (`env('MAIL_CONTACT_ADDRESS', 'hello@example.test')`).
  - `StoreContactRequest`: `name` required|string|max:100, `email` required|email|max:255, `subject` required|string|max:150, `message` required|string|max:5000.
  - Layout `<x-layouts.storefront :title :description :canonical="null" :noindex="false">` merender `<title>`, `<meta name="description">`, `<link rel="canonical">`, `<meta name="robots" content="noindex,nofollow">` bila `noindex`, Open Graph dasar. Semua nama route di navigasi memakai `Route::has()` bila route belum tersedia.
  - Halaman `noindex`: cart, account, auth. Canonical: `url()->current()` tanpa query string.

- [ ] **Step 1: Write the failing tests**

`tests/Feature/Storefront/ContactTest.php`:

```php
<?php

namespace Tests\Feature\Storefront;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_validates_and_queues_message(): void
    {
        Mail::fake();
        config(['mail.contact_address' => 'admin@example.test']);

        $this->get('/contact')->assertOk()->assertSee('Hubungi Kami');

        $this->post('/contact', ['name' => '', 'email' => 'salah', 'subject' => '', 'message' => ''])
            ->assertSessionHasErrors(['name', 'email', 'subject', 'message']);

        $this->post('/contact', [
            'name' => 'Siti', 'email' => 'siti@example.test',
            'subject' => 'Tanya ukuran', 'message' => 'Apakah masih ada?',
        ])->assertRedirect('/contact')->assertSessionHas('status');

        Mail::assertQueued(ContactMessage::class, fn (ContactMessage $mail) => $mail->senderEmail === 'siti@example.test' && $mail->hasTo('admin@example.test'));
    }

    public function test_contact_submissions_are_rate_limited(): void
    {
        Mail::fake();
        $payload = ['name' => 'Siti', 'email' => 'siti@example.test', 'subject' => 'Halo', 'message' => 'Pesan'];

        for ($i = 0; $i < 3; $i++) {
            $this->post('/contact', $payload)->assertRedirect();
        }

        $this->post('/contact', $payload)->assertStatus(429);
    }
}
```

`tests/Feature/Storefront/StaticPagesTest.php`:

```php
<?php

namespace Tests\Feature\Storefront;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StaticPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_policy_pages_render_and_unknown_slug_is_404(): void
    {
        foreach (['shipping', 'refund', 'privacy', 'terms'] as $slug) {
            $this->get("/policies/{$slug}")->assertOk();
        }

        $this->get('/policies/tidak-ada')->assertNotFound();
    }

    public function test_storefront_has_no_dead_hash_links_and_footer_policy_links_resolve(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertStringContainsString(url('/policies/shipping'), $html);
    }
}
```

`tests/Feature/Storefront/SeoTest.php`:

```php
<?php

namespace Tests\Feature\Storefront;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_have_unique_title_meta_description_and_canonical_without_query(): void
    {
        Product::factory()->create(['name' => 'Jaket SEO', 'slug' => 'jaket-seo']);

        $home = $this->get('/')->assertOk();
        $home->assertSee('<link rel="canonical" href="'.url('/').'">', false);
        $home->assertSee('<meta name="description"', false);
        $this->assertMatchesRegularExpression('/<title>[^<]+<\/title>/', $home->getContent());

        $search = $this->get('/search?q=jaket')->assertOk();
        $search->assertSee('<link rel="canonical" href="'.url('/search').'">', false);

        $this->get('/cart')->assertOk()->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $this->get('/login')->assertOk()->assertSee('<meta name="robots" content="noindex,nofollow">', false);
        $this->get('/products/jaket-seo')->assertOk()->assertSee('<meta name="robots" content="index,follow">', false);
    }
}
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Storefront/ContactTest.php tests/Feature/Storefront/StaticPagesTest.php tests/Feature/Storefront/SeoTest.php`
Expected: FAIL — route `/contact` dan `/policies/...` belum ada; layout belum punya meta.

- [ ] **Step 3: Implementasi contact, policy pages, rate limiter, layout SEO**

`ContactController::store`: `Mail::to(config('mail.contact_address'))->queue(new ContactMessage(...))`, redirect back to `route('contact.show')` dengan flash `status` `'Pesan berhasil dikirim.'`.

Tulis konten policy orisinal berbahasa Indonesia (minimal 2 paragraf per halaman, tidak menyalin teks MTJ) di `config/policies.php`.

Layout storefront final: header dengan link Home, Collections, Search, Contact, Cart (dengan badge jumlah item dari `app(CartService::class)->count()`), link Masuk/Daftar atau link Akun + logout; footer dengan link `route('policies.show', 'shipping')` dst., kontak, dan copyright. Kelas Tailwind mobile-first: container `mx-auto max-w-6xl px-4`, grid produk `grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-4`, hindari lebar tetap yang menyebabkan overflow 360px (`overflow-x-hidden` tidak dipakai untuk menutupi bug, gunakan `min-w-0`/`break-words`). Tiap halaman storefront memberi props `title`, `description`, `noindex` yang sesuai; halaman cart memakai `noindex: true` lewat layout; halaman auth layout juga merender robots noindex. Halaman indexable (home, collections, search, products, contact, policies) merender `index,follow`.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test tests/Feature/Storefront`
Expected: PASS (semua test storefront).

- [ ] **Step 5: Commit**

```powershell
git add -A
git commit -m "feat: add contact, policy pages and SEO meta"
```

---

### Task 11: Quality gate — Pint, Larastan, CI, full suite

**Files:**
- Create: `phpstan.neon`, `.github/workflows/tests.yml`
- Modify: file yang perlu dirapikan hasil Pint/PHPStan
- Test: seluruh suite

**Interfaces:**
- Consumes: seluruh kode Task 1–10
- Produces: perintah verifikasi `php vendor/bin/pint --test`, `php vendor/bin/phpstan analyse`, `php artisan test`; CI GitHub Actions dengan PostgreSQL + Redis service.

- [ ] **Step 1: Install tool kualitas**

```powershell
composer require --dev laravel/pint larastan/larastan --with-all-dependencies
```

`phpstan.neon`:

```neon
includes:
    - vendor/larastan/larastan/extension.neon

parameters:
    paths:
        - app
    level: 5
```

- [ ] **Step 2: Jalankan Pint untuk merapikan format**

Run: `php vendor/bin/pint`
Expected: file PHP diformat; lalu `php vendor/bin/pint --test` → PASS.

- [ ] **Step 3: Jalankan Larastan dan perbaiki temuan**

Run: `php vendor/bin/phpstan analyse --memory-limit=1G`
Expected: `No errors`. Perbaiki tipe/relasi yang dilaporkan (mis. tambahkan PHPDoc relasi di model) tanpa menurunkan level.

- [ ] **Step 4: Tambah CI**

`.github/workflows/tests.yml`:

```yaml
name: tests

on:
  push:
  pull_request:

jobs:
  tests:
    runs-on: ubuntu-latest
    services:
      postgres:
        image: postgres:17
        env:
          POSTGRES_DB: thrifting_test
          POSTGRES_USER: sail
          POSTGRES_PASSWORD: password
        ports: ['5432:5432']
        options: >-
          --health-cmd="pg_isready -U sail -d thrifting_test"
          --health-interval=5s --health-timeout=5s --health-retries=10
      redis:
        image: redis:7
        ports: ['6379:6379']
        options: >-
          --health-cmd="redis-cli ping"
          --health-interval=5s --health-timeout=5s --health-retries=10
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with:
          php-version: '8.4'
          extensions: pdo_pgsql, pgsql, redis, mbstring, bcmath, intl, zip
          coverage: none
      - run: composer install --no-interaction --prefer-dist --no-progress
      - run: cp .env.example .env && php artisan key:generate
      - run: vendor/bin/pint --test
      - run: vendor/bin/phpstan analyse --memory-limit=1G
      - run: php artisan test
        env:
          DB_CONNECTION: pgsql
          DB_HOST: 127.0.0.1
          DB_PORT: 5432
          DB_DATABASE: thrifting_test
          DB_USERNAME: sail
          DB_PASSWORD: password
          REDIS_HOST: 127.0.0.1
```

- [ ] **Step 5: Verifikasi penuh dan commit**

Run: `php artisan test`
Expected: seluruh test PASS, 0 failure.

```powershell
git add -A
git commit -m "chore: add quality gate and CI workflow"
```

---

## Self-Review Plan 01

- **Spec coverage:** Storefront home/collections/category/search/PDP (Task 4–5), disclosure kondisi/ukuran/defect/shipping/return (Task 5, 10), cart + empty/unavailable state (Task 8–9), auth register/login/logout/reset/throttle (Task 6), profil & alamat + policy (Task 7), SEO/canonical/noindex/JSON-LD/dead link (Task 5, 10), security escaping + upload belum relevan (Task 5, 10), test MariaDB lokal + CI PostgreSQL (Task 1). Wishlist/newsletter tetap opsional (open decision). Checkout/order/Midtrans/admin sengaja di Plan 02–03.
- **Type consistency:** `Money::fromRupiah`, `Product::availableQuantity/isPurchasable/isSoldOut/published/available`, `ProductCatalog::paginate/related`, `ProductSchema::product/breadcrumbs`, `CartService::add/update/remove/lines/subtotal/count/hasIssues`, `CartLine::issue/isAvailable/productName/unitPrice/lineTotal`, `ProductUnavailableException` dipakai konsisten di Task 2–11.
- **Review Focus:** tiap butir dipetakan ke test: (1) Task 4, 5, 8, 9; (2) Task 4, 9; (3) Task 8, 9; (4) Task 7; (5) Task 5, 10.
- **Keterbatasan yang diketahui:** `Route::has('checkout.index')` belum ada; tombol checkout di cart mengarah ke `/checkout` dan baru berfungsi di Plan 02. Pemeriksaan visual 360/390/414/768px dan keyboard dilakukan manual setelah Task 10 (tidak ada browser test otomatis di plan ini; ditambahkan di Plan 03).
