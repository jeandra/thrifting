<x-layouts.admin title="Produk">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold tracking-tight">Produk</h1>
        <a href="{{ route('admin.products.create') }}" class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white hover:bg-neutral-800">
            Tambah produk
        </a>
    </div>

    <form method="GET" action="{{ route('admin.products.index') }}" class="mt-6 flex flex-wrap items-end gap-3">
        <label class="text-sm">
            <span class="block text-neutral-600">Cari</span>
            <input type="search" name="q" value="{{ $q }}" placeholder="Nama, brand, slug" class="mt-1 w-56 rounded-md border border-neutral-300 px-3 py-2 text-sm">
        </label>

        <label class="text-sm">
            <span class="block text-neutral-600">Status</span>
            <select name="status" class="mt-1 rounded-md border border-neutral-300 px-3 py-2 text-sm">
                <option value="" @selected($status === '')>Semua</option>
                <option value="published" @selected($status === 'published')>Published</option>
                <option value="draft" @selected($status === 'draft')>Draft</option>
                <option value="archived" @selected($status === 'archived')>Diarsipkan</option>
            </select>
        </label>

        <button type="submit" class="rounded-md border border-neutral-300 px-4 py-2 text-sm hover:border-neutral-900">Terapkan</button>
    </form>

    @if ($products->isEmpty())
        <p class="mt-8 rounded-lg border border-dashed border-neutral-300 p-6 text-sm text-neutral-600">
            Tidak ada produk yang cocok.
        </p>
    @else
        <div class="mt-6 overflow-x-auto rounded-lg border border-neutral-200 bg-white">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-neutral-200 text-xs uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-3 py-2 font-semibold">Produk</th>
                        <th class="px-3 py-2 font-semibold">Harga</th>
                        <th class="px-3 py-2 font-semibold">Stok</th>
                        <th class="px-3 py-2 font-semibold">Status</th>
                        <th class="px-3 py-2 font-semibold"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @foreach ($products as $product)
                        @php($primary = $product->primaryImage())
                        <tr>
                            <td class="px-3 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($primary)
                                        <img src="{{ $primary->url() }}" alt="" class="h-12 w-12 rounded object-cover">
                                    @else
                                        <span class="flex h-12 w-12 items-center justify-center rounded bg-neutral-100 text-xs text-neutral-500">—</span>
                                    @endif
                                    <span>
                                        <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold hover:underline">{{ $product->name }}</a>
                                        <span class="block text-xs text-neutral-500">{{ $product->slug }}</span>
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-3"><x-price :amount="$product->price" /></td>
                            <td class="px-3 py-3">
                                {{ $product->quantity }}
                                @if ($product->is_one_of_one)
                                    <span class="ml-1 rounded border border-neutral-300 px-1.5 py-0.5 text-xs">one-of-one</span>
                                @endif
                            </td>
                            <td class="px-3 py-3">
                                @if ($product->trashed())
                                    <span class="text-neutral-500">Diarsipkan</span>
                                @elseif ($product->is_published)
                                    <span class="text-green-700">Published</span>
                                @else
                                    <span class="text-neutral-500">Draft</span>
                                @endif
                            </td>
                            <td class="px-3 py-3 text-right">
                                @unless ($product->trashed())
                                    <a href="{{ route('admin.products.edit', $product) }}" class="underline">Edit</a>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-6">{{ $products->links() }}</div>
    @endif
</x-layouts.admin>
