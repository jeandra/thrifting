<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectionRequest;
use App\Models\Collection;
use App\Services\Audit\AuditLogger;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CollectionController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Collection::class);

        return view('admin.collections.index', [
            'collections' => Collection::query()->withCount('products')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Collection::class);

        return view('admin.collections.create', ['collection' => new Collection]);
    }

    public function store(CollectionRequest $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Collection::class);

        $data = $request->validated();

        $collection = new Collection;
        $collection->name = (string) $data['name'];
        $collection->description = $data['description'] ?? null;
        $collection->is_published = (bool) ($data['is_published'] ?? false);
        $collection->is_featured = (bool) ($data['is_featured'] ?? false);
        $collection->slug = UniqueSlug::for(Collection::class, (string) ($data['slug'] ?? '') ?: $collection->name);
        $collection->save();

        $audit->record($request->user(), 'collection.created', $collection, [
            'name' => $collection->name,
            'slug' => $collection->slug,
            'is_published' => $collection->is_published,
        ], $request->ip());

        return redirect()->route('admin.collections.index')->with('status', 'Koleksi ditambahkan.');
    }

    public function edit(Collection $collection): View
    {
        $this->authorize('update', $collection);

        return view('admin.collections.edit', ['collection' => $collection]);
    }

    public function update(CollectionRequest $request, Collection $collection, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $collection);

        $data = $request->validated();

        $collection->name = (string) $data['name'];
        $collection->description = $data['description'] ?? null;
        $collection->is_published = (bool) ($data['is_published'] ?? false);
        $collection->is_featured = (bool) ($data['is_featured'] ?? false);

        $requestedSlug = trim((string) ($data['slug'] ?? ''));

        if ($requestedSlug !== '' && $requestedSlug !== $collection->slug) {
            $collection->slug = UniqueSlug::for(Collection::class, $requestedSlug, $collection->getKey());
        }

        $collection->save();

        $changes = $collection->getChanges();
        unset($changes['updated_at']);

        $audit->record($request->user(), 'collection.updated', $collection, $changes, $request->ip());

        return redirect()->route('admin.collections.index')->with('status', 'Koleksi diperbarui.');
    }

    public function destroy(Request $request, Collection $collection, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $collection);

        $collection->delete();

        $audit->record($request->user(), 'collection.deleted', $collection, ['name' => $collection->name], $request->ip());

        return redirect()->route('admin.collections.index')->with('status', 'Koleksi dihapus.');
    }
}
