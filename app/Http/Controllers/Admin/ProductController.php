<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Support\UniqueSlug;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Product::class);

        $status = (string) $request->query('status', '');
        $term = trim((string) $request->query('q', ''));

        $query = Product::query()->with(['images', 'categories'])->latest('id');

        match ($status) {
            'archived' => $query->onlyTrashed(),
            'published' => $query->where('is_published', true),
            'draft' => $query->where('is_published', false),
            default => null,
        };

        if ($term !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
            $query->where(fn (Builder $builder) => $builder
                ->whereLike('name', $like)
                ->orWhereLike('brand', $like)
                ->orWhereLike('slug', $like));
        }

        return view('admin.products.index', [
            'products' => $query->paginate(15)->withQueryString(),
            'q' => $term,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Product::class);

        return view('admin.products.create', [
            'product' => new Product(['is_one_of_one' => true, 'quantity' => 1, 'condition' => 'good']),
            'categories' => Category::query()->orderBy('name')->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreProductRequest $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Product::class);

        $data = $request->validated();
        unset($data['image'], $data['image_url']);

        try {
            \Log::info('=== PRODUCT CREATION START ===', ['user_id' => $request->user()?->id]);
            
            $product = DB::transaction(function () use ($data, $request, $audit): Product {
                \Log::info('Starting transaction', ['data_keys' => array_keys($data)]);
                
                $product = new Product;
                $this->fill($product, $data);
                $product->slug = UniqueSlug::for(Product::class, (string) ($data['slug'] ?? '') ?: (string) $data['name']);
                
                \Log::info('Product before save', ['name' => $product->name, 'slug' => $product->slug]);
                $product->save();
                \Log::info('Product saved', ['product_id' => $product->getKey()]);
                
                $product->categories()->sync($data['category_ids'] ?? []);
                $product->collections()->sync($data['collection_ids'] ?? []);

                if ($request->hasFile('image')) {
                    $file = $request->file('image');
                    try {
                        $path = $file->store('products/'.$product->getKey(), 'public');
                        if (!$path) {
                            \Log::error('File store returned false', [
                                'product_id' => $product->getKey(),
                                'filename' => $file->getClientOriginalName(),
                            ]);
                            throw new \Exception('File store returned false');
                        }
                        $product->images()->create([
                            'path' => $path,
                            'alt_text' => $product->name,
                            'is_primary' => true,
                            'sort_order' => 1,
                        ]);
                        \Log::info('Product image uploaded successfully', [
                            'product_id' => $product->getKey(),
                            'path' => $path,
                            'filename' => $file->getClientOriginalName(),
                        ]);
                    } catch (\Exception $e) {
                        \Log::error('Product image upload failed', [
                            'product_id' => $product->getKey(),
                            'error' => $e->getMessage(),
                            'filename' => $file->getClientOriginalName(),
                        ]);
                    }
                } elseif ($request->input('image_url')) {
                    $product->images()->create([
                        'path' => $request->input('image_url'),
                        'alt_text' => $product->name,
                        'is_primary' => true,
                        'sort_order' => 1,
                    ]);
                }

                $audit->record($request->user(), 'product.created', $product, [
                    'name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $product->quantity,
                    'is_published' => $product->is_published,
                ], $request->ip());

                return $product;
            });

            \Log::info('=== PRODUCT CREATION SUCCESS ===', ['product_id' => $product->getKey(), 'name' => $product->name]);
            return redirect()->route('admin.products.edit', $product)->with('status', 'Produk disimpan.');
        } catch (\Throwable $e) {
            \Log::error('=== PRODUCT CREATION FAILED ===', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'user_id' => $request->user()?->id,
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return back()->withErrors(['product' => 'Gagal menyimpan produk: ' . $e->getMessage()])->withInput();
        }
    }

    public function edit(Product $product): View
    {
        $this->authorize('update', $product);

        $product->load(['images', 'categories', 'collections']);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::query()->orderBy('name')->get(),
            'collections' => Collection::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $product);

        $data = $request->validated();

        DB::transaction(function () use ($product, $data, $request, $audit): void {
            $locked = Product::query()->lockForUpdate()->findOrFail($product->getKey());

            $this->fill($locked, $data);

            $requestedSlug = trim((string) ($data['slug'] ?? ''));

            if ($requestedSlug !== '' && $requestedSlug !== $locked->slug) {
                $locked->slug = UniqueSlug::for(Product::class, $requestedSlug, $locked->getKey());
            }

            $locked->save();
            $locked->categories()->sync($data['category_ids'] ?? []);
            $locked->collections()->sync($data['collection_ids'] ?? []);

            $changes = $locked->getChanges();
            unset($changes['updated_at']);

            $audit->record($request->user(), 'product.updated', $locked, $changes, $request->ip());
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Perubahan produk disimpan.');
    }

    public function destroy(Request $request, Product $product, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('delete', $product);

        $product->delete();

        $audit->record($request->user(), 'product.archived', $product, ['name' => $product->name], $request->ip());

        return redirect()->route('admin.products.index')->with('status', 'Produk diarsipkan. Riwayat pesanan tetap menyimpan datanya.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(Product $product, array $data): void
    {
        $isOneOfOne = (bool) ($data['is_one_of_one'] ?? false);
        $isPublished = (bool) ($data['is_published'] ?? false);

        $product->fill([
            'name' => $data['name'],
            'description' => $data['description'],
            'price' => (int) $data['price'],
            'compare_at_price' => isset($data['compare_at_price']) ? (int) $data['compare_at_price'] : null,
            'condition' => $data['condition'],
            'brand' => $data['brand'] ?? null,
            'size_label' => $data['size_label'] ?? null,
            'material' => $data['material'] ?? null,
            'color' => $data['color'] ?? null,
            'defects' => $data['defects'] ?? null,
            'care_instructions' => $data['care_instructions'] ?? null,
            'is_one_of_one' => $isOneOfOne,
            'quantity' => $isOneOfOne ? 1 : (int) $data['quantity'],
            'is_published' => $isPublished,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
        ]);

        if ($isPublished && $product->published_at === null) {
            $product->published_at = now();
        }
    }
}
