@php($editing = $collection->exists)
<form method="POST" action="{{ $editing ? route('admin.collections.update', $collection) : route('admin.collections.store') }}" class="mt-6 max-w-2xl space-y-5 rounded-lg border border-neutral-200 bg-white p-6">
    @csrf
    @if ($editing) @method('PATCH') @endif
    <div><label for="collection-name" class="block text-sm font-medium">Nama *</label><input id="collection-name" name="name" value="{{ old('name', $collection->name) }}" required maxlength="120" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2"></div>
    <div><label for="collection-slug" class="block text-sm font-medium">Slug</label><input id="collection-slug" name="slug" value="{{ old('slug', $collection->slug) }}" maxlength="140" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2"></div>
    <div><label for="collection-description" class="block text-sm font-medium">Deskripsi</label><textarea id="collection-description" name="description" rows="3" class="mt-1 w-full rounded-md border border-neutral-300 px-3 py-2">{{ old('description', $collection->description) }}</textarea></div>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $collection->is_published))> Published</label>
    <label class="flex items-center gap-2"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $collection->is_featured))> Featured</label>
    <div class="flex gap-3"><button class="rounded-md bg-neutral-900 px-4 py-2 text-sm font-medium text-white">Simpan</button><a href="{{ route('admin.collections.index') }}" class="rounded-md border border-neutral-300 px-4 py-2 text-sm">Batal</a></div>
</form>
