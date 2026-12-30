@php
    $selectedCategories = $product->exists ? $product->categories->pluck('id')->all() : [];
    $selectedCollections = $product->exists ? $product->collections->pluck('id')->all() : [];
    $selectedCondition = $product->exists ? $product->condition->value : 'good';
    $isPublished = $product->exists ? $product->is_published : false;
    $isOneOfOne = $product->exists ? $product->is_one_of_one : true;
    $quantity = $product->exists ? $product->quantity : 1;
    $primaryImageUrl = $product->primaryImage()?->url() ?? null;
@endphp

<div class="mx-auto max-w-4xl">
    @unless ($product->exists)
        <h1 class="text-2xl font-semibold tracking-tight">Produk baru</h1>
    @else
        <h1 class="text-2xl font-semibold tracking-tight">Edit produk</h1>
    @endunless

    @if (session('error'))
        <p class="mt-2 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <form method="POST" action="{{ $product->exists ? route('admin.products.update', $product) : route('admin.products.store') }}"
          enctype="multipart/form-data"
          class="space-y-6">
        @csrf
        @method($product->exists ? 'PATCH' : 'POST')

        <!-- Name -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Nama *</label>
            <input type="text" name="name" value="{{ old('name', $product->name) }}" required
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="120">
        </div>

        <!-- Slug -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Slug *</label>
            <input type="text" name="slug" value="{{ old('slug', $product->slug ?? \App\Support\UniqueSlug::for(\App\Models\Product::class, (string) $product->name)) }}" required
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="140"
                   aria-describedby="slug-help">
            <p id="slug-help" class="mt-1 text-xs text-neutral-500">
                Otomatis dibuat dari nama jika kosong. Gunakan hanya huruf, angka, dan tanda hubung.
            </p>
        </div>

        <!-- Description -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Deskripsi *</label>
            <textarea name="description" rows="3" required
                      class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm resize-none">
                {{ old('description', $product->description ?? '') }}
            </textarea>
        </div>

        <!-- Price -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Harga * (rupiah)</label>
            <input type="number" name="price" value="{{ old('price', $product->price ?? 0) }}" required
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   min="0" max="1000000000"
                   aria-describedby="price-help">
            <p id="price-help" class="mt-1 text-xs text-neutral-500">Masukkan harga tanpa pemisah ribuan.</p>
        </div>

        <!-- Compare at price -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Harga asosiasi (opsional)</label>
            <input type="number" name="compare_at_price" value="{{ old('compare_at_price', $product->compare_at_price ?? null) }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   min="0" max="1000000000"
                   aria-describedby="compare-help">
            <p id="compare-help" class="mt-1 text-xs text-neutral-500">
                Harga awal jika ada; jika diisi minimal lebih besar dari harga.
            </p>
        </div>

        <!-- Condition -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Kondisi *</label>
            <select name="condition" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm">
                @foreach (\App\Enums\ProductCondition::cases() as $condition)
                    <option value="{{ $condition->value }}" @selected($selectedCondition === $condition->value)
                            >{{ $condition->label() }}</option>
                @endforeach
            </select>
        </div>

        <!-- Brand -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Brand (opsional)</label>
            <input type="text" name="brand" value="{{ old('brand', $product->brand ?? '') }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="80"
                   aria-describedby="brand-help">
            <p id="brand-help" class="mt-1 text-xs text-neutral-500">Nama merek distributor.</p>
        </div>

        <!-- Size label -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Label ukuran (opsional)</label>
            <input type="text" name="size_label" value="{{ old('size_label', $product->size_label ?? '') }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="50"
                   aria-describedby="size-help">
            <p id="size-help" class="mt-1 text-xs text-neutral-500">Contoh: M, L, One Size.</p>
        </div>

        <!-- Material -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Material (opsional)</label>
            <input type="text" name="material" value="{{ old('material', $product->material ?? '') }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="80"
                   aria-describedby="material-help">
        </div>

        <!-- Color -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Warna (opsional)</label>
            <input type="text" name="color" value="{{ old('color', $product->color ?? '') }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="50"
                   aria-describedby="color-help">
        </div>

        <!-- Defects -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Defek (opsional)</label>
            <textarea name="defects" rows="2"
                      class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm resize-none">
                {{ old('defects', $product->defects ?? '') }}
            </textarea>
        </div>

        <!-- Care instructions -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Instruksi perawatan (opsional)</label>
            <textarea name="care_instructions" rows="2"
                      class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm resize-none">
                {{ old('care_instructions', $product->care_instructions ?? '') }}
            </textarea>
        </div>

        <!-- One-of-one -->
        <div class="flex items-center gap-3">
            <input type="checkbox" name="is_one_of_one"
                   {{ old('is_one_of_one', $isOneOfOne) ? 'checked' : '' }}
                   class="rounded border border-neutral-300 w-5 h-5">
            <span class="text-sm text-neutral-600">One-of-one (qty dipaksa 1)</span>
        </div>

        <!-- Quantity -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Stok *</label>
            <input type="number" name="quantity" value="{{ old('quantity', $quantity) }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   min="0" max="999"
                   aria-describedby="qty-help">
            <p id="qty-help" class="mt-1 text-xs text-neutral-500">
                0 = tidak dijual. Untuk one-of-one stok akan dipaksa 1.
            </p>
        </div>

        <!-- Published status -->
        <div class="flex items-center gap-3">
            <input type="checkbox" name="is_published"
                   {{ old('is_published', $isPublished) ? 'checked' : '' }}
                   class="rounded border border-neutral-300 w-5 h-5">
            <span class="text-sm text-neutral-600">Tampilkan di toko (dibuka paling lama tanggal published_at)</span>
        </div>

        <!-- Categories -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Kategori</label>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Category::query()->orderBy('name')->get() as $cat)
                    <label class="flex items-center gap-1 px-3 py-1 rounded border border-neutral-300 cursor-pointer
                                   {{$selectedCategories && in_array($cat->id, $selectedCategories) ? 'bg-neutral-100' : ''}}
                                   {{$product->exists && in_array($cat->id, $selectedCategories) ? 'text-neutral-600' : ''}}">
                        <input type="checkbox"
                               name="category_ids[]"
                               value="{{ $cat->id }}"
                               {{ in_array($cat->id, $selectedCategories) ? 'checked' : '' }}
                               class="hidden peer">
                        {{ $cat->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <!-- Collections -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">Koleksi</label>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Models\Collection::query()->orderBy('name')->get() as $col)
                    <label class="flex items-center gap-1 px-3 py-1 rounded border border-neutral-300 cursor-pointer
                                   {{$selectedCollections && in_array($col->id, $selectedCollections) ? 'bg-neutral-100' : ''}}
                                   {{$product->exists && in_array($col->id, $selectedCollections) ? 'text-neutral-600' : ''}}">
                        <input type="checkbox"
                               name="collection_ids[]"
                               value="{{ $col->id }}"
                               {{ in_array($col->id, $selectedCollections) ? 'checked' : '' }}
                               class="hidden peer">
                        {{ $col->name }}
                    </label>
                @endforeach
            </div>
        </div>

        <!-- SEO -->
        <div>
            <label class="text-sm block text-neutral-600 mb-1">SEO title (opsional)</label>
            <input type="text" name="seo_title" value="{{ old('seo_title', $product->seo_title ?? '') }}"
                   class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm"
                   maxlength="255"
                   aria-describedby="seo-help">
            <p id="seo-help" class="mt-1 text-xs text-neutral-500">Gunakan maksimum 70 karakter untuk hasil search.</p>
        </div>

        <div>
            <label class="text-sm block text-neutral-600 mb-1">SEO description (opsional)</label>
            <textarea name="seo_description" rows="2"
                      class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm resize-none">
                {{ old('seo_description', $product->seo_description ?? '') }}
            </textarea>
        </div>

        <!-- Image Upload -->
        <div class="border-t border-neutral-200 pt-6 space-y-4">
            <div>
                <label class="text-sm block font-medium text-neutral-800 mb-1">Foto Produk (Upload File)</label>
                <input type="file" name="image" accept="image/png,image/jpeg,image/webp"
                       class="mt-1 w-full text-sm text-neutral-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-neutral-900 file:text-white hover:file:bg-neutral-800">
                <p class="mt-1 text-xs text-neutral-500">Format: JPG, PNG, WebP (Maks. 4MB).</p>
            </div>
            <div>
                <label class="text-sm block font-medium text-neutral-800 mb-1">Atau Masukkan URL Gambar (Opsional)</label>
                <input type="url" name="image_url" value="{{ old('image_url') }}" placeholder="https://images.unsplash.com/..."
                       class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2 text-sm">
                <p class="mt-1 text-xs text-neutral-500">Jika upload file di server cloud terkendala, Anda bisa langsung masukkan link gambar langsung di sini (misal dari Unsplash).</p>
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit"
                    class="rounded-md bg-neutral-900 px-5 py-2.5 text-sm font-medium text-white hover:bg-neutral-800 flex-1">
                Simpan produk
            </button>
            <a href="{{ route('admin.products.index') }}"
               class="rounded-md border border-neutral-300 px-5 py-2.5 text-sm font-medium text-neutral-600 hover:bg-neutral-50">
                Batal
            </a>
        </div>
    </form>

@if ($product->exists)
    <section class="mt-8 border-t border-neutral-200 pt-6" aria-labelledby="media-heading">
        <h2 id="media-heading" class="text-lg font-semibold">Media produk</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @forelse ($product->images as $image)
                <article class="rounded-lg border border-neutral-200 bg-white p-3">
                    <img src="{{ $image->url() }}" alt="{{ $image->alt_text }}" class="aspect-square w-full rounded object-cover">
                    <p class="mt-2 text-sm">{{ $image->alt_text }}</p>
                    @if ($image->is_primary)
                        <span class="mt-1 inline-block text-xs font-semibold text-green-700">Foto utama</span>
                    @else
                        <form method="POST" action="{{ route('admin.products.images.primary', [$product, $image]) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="text-xs underline">Jadikan utama</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('admin.products.images.destroy', [$product, $image]) }}" class="mt-1" onsubmit="return confirm('Yakin menghapus foto ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-xs text-red-700 underline">Hapus</button>
                    </form>
                </article>
            @empty
                <p class="text-sm text-neutral-600">Belum ada foto produk.</p>
            @endforelse
        </div>
        <form method="POST" action="{{ route('admin.products.images.store', $product) }}" enctype="multipart/form-data" class="mt-6 rounded-lg border border-dashed border-neutral-300 bg-white p-4">
            @csrf
            <label class="block text-sm font-medium" for="image-upload">Upload foto</label>
            <input id="image-upload" type="file" name="image" accept="image/jpeg,image/png,image/webp" required class="mt-2 block w-full text-sm">
            <label class="mt-3 block text-sm font-medium" for="image-alt-text">Teks alternatif</label>
            <input id="image-alt-text" type="text" name="alt_text" maxlength="255" required class="mt-1 block w-full rounded-md border border-neutral-300 px-3 py-2 text-sm">
            <button type="submit" class="mt-3 rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white">Unggah foto</button>
        </form>
    </section>
@endif
</div>
