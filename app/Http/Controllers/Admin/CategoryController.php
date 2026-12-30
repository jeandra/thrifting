<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\Audit\AuditLogger;
use App\Support\UniqueSlug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Category::class);

        return view('admin.categories.index', [
            'categories' => Category::query()->withCount('products')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Category::class);

        return view('admin.categories.create', ['category' => new Category]);
    }

    public function store(CategoryRequest $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Category::class);

        $data = $request->validated();

        $category = new Category;
        $category->name = (string) $data['name'];
        $category->description = $data['description'] ?? null;
        $category->slug = UniqueSlug::for(Category::class, (string) ($data['slug'] ?? '') ?: $category->name);
        $category->save();

        $audit->record($request->user(), 'category.created', $category, ['name' => $category->name, 'slug' => $category->slug], $request->ip());

        return redirect()->route('admin.categories.index')->with('status', 'Kategori ditambahkan.');
    }

    public function edit(Category $category): View
    {
        $this->authorize('update', $category);

        return view('admin.categories.edit', ['category' => $category]);
    }

    public function update(CategoryRequest $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $category);

        $data = $request->validated();

        $category->name = (string) $data['name'];
        $category->description = $data['description'] ?? null;

        $requestedSlug = trim((string) ($data['slug'] ?? ''));

        if ($requestedSlug !== '' && $requestedSlug !== $category->slug) {
            $category->slug = UniqueSlug::for(Category::class, $requestedSlug, $category->getKey());
        }

        $category->save();

        $changes = $category->getChanges();
        unset($changes['updated_at']);

        $audit->record($request->user(), 'category.updated', $category, $changes, $request->ip());

        return redirect()->route('admin.categories.index')->with('status', 'Kategori diperbarui.');
    }

    public function destroy(Request $request, Category $category, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $category);

        $category->delete();

        $audit->record($request->user(), 'category.deleted', $category, ['name' => $category->name], $request->ip());

        return redirect()->route('admin.categories.index')->with('status', 'Kategori dihapus.');
    }
}
