@php($editing = $category->exists)
<form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="mt-6 max-w-2xl space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
    @csrf
    @if ($editing) @method('PATCH') @endif
    <div><label for="category-name" class="block text-sm font-medium">Nama *</label><input id="category-name" name="name" value="{{ old('name', $category->name) }}" required maxlength="120" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2"></div>
    <div><label for="category-slug" class="block text-sm font-medium">Slug</label><input id="category-slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="140" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2"></div>
    <div><label for="category-description" class="block text-sm font-medium">Deskripsi</label><textarea id="category-description" name="description" rows="3" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2">{{ old('description', $category->description) }}</textarea></div>
    <div class="flex gap-3"><button class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white">Simpan</button><a href="{{ route('admin.categories.index') }}" class="rounded-md border border-neutral-300 px-4 py-2 text-sm">Batal</a></div>
</form>
