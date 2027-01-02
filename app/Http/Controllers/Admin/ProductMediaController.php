<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductImageRequest;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductMediaController extends Controller
{
    public function store(StoreProductImageRequest $request, Product $product, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $product);

        $file = $request->file('image');
        if (!$file instanceof UploadedFile) {
            return back()->withErrors(['image' => 'File gambar tidak ditemukan atau tidak valid.']);
        }

        \Log::info('Uploading image', [
            'product_id' => $product->getKey(),
            'filename' => $file->getClientOriginalName(),
            'size' => $file->getSize(),
            'mime' => $file->getMimeType(),
        ]);

        $path = $file->store('products/'.$product->getKey(), 'public');
        
        \Log::info('Upload result', [
            'product_id' => $product->getKey(),
            'path' => $path,
            'success' => $path !== false,
        ]);

        if ($path === false) {
            return back()->withErrors(['image' => 'Gagal mengunggah file gambar ke penyimpanan.']);
        }

        $image = DB::transaction(function () use ($product, $path, $request, $audit): ProductImage {
            $hasImages = $product->images()->exists();

            $image = $product->images()->create([
                'path' => $path,
                'alt_text' => (string) $request->validated('alt_text'),
                'sort_order' => ((int) $product->images()->max('sort_order')) + 1,
                'is_primary' => ! $hasImages,
            ]);

            $audit->record($request->user(), 'product.media_added', $product, [
                'image_id' => $image->getKey(),
                'path' => $image->path,
            ], $request->ip());

            return $image;
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Foto ditambahkan.');
    }

    public function destroy(Request $request, Product $product, ProductImage $image, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $product);

        abort_unless($image->product_id === $product->getKey(), 404);

        DB::transaction(function () use ($product, $image, $request, $audit): void {
            $wasPrimary = $image->is_primary;

            Storage::disk($this->disk())->delete($image->path);
            $image->delete();

            if ($wasPrimary) {
                $product->images()->first()?->forceFill(['is_primary' => true])->save();
            }

            $audit->record($request->user(), 'product.media_removed', $product, [
                'image_id' => $image->getKey(),
                'path' => $image->path,
            ], $request->ip());
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Foto dihapus.');
    }

    public function primary(Request $request, Product $product, ProductImage $image, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $product);

        abort_unless($image->product_id === $product->getKey(), 404);

        DB::transaction(function () use ($product, $image, $request, $audit): void {
            $product->images()->update(['is_primary' => false]);
            $image->forceFill(['is_primary' => true])->save();

            $audit->record($request->user(), 'product.media_primary', $product, [
                'image_id' => $image->getKey(),
            ], $request->ip());
        });

        return redirect()->route('admin.products.edit', $product)->with('status', 'Foto utama diperbarui.');
    }

    private function disk(): string
    {
        return 'public';
    }
}
