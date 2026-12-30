<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductMediaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    public function test_admin_can_upload_image_and_first_image_becomes_primary(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $file = UploadedFile::fake()->image('jacket.jpg', 1200, 800);

        $this->actingAs($admin)->post(route('admin.products.images.store', $product), [
            'image' => $file,
            'alt_text' => 'Jaket denim tampak depan',
        ])->assertRedirect(route('admin.products.edit', $product));

        $image = $product->images()->firstOrFail();
        $this->assertTrue($image->is_primary);
        $this->assertSame('Jaket denim tampak depan', $image->alt_text);
        Storage::disk('public')->assertExists($image->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.media_added']);
    }

    public function test_invalid_image_and_missing_alt_text_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin)->post(route('admin.products.images.store', $product), [
            'image' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['image', 'alt_text']);

        $this->assertDatabaseCount('product_images', 0);
    }

    public function test_admin_can_switch_primary_image(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $first = ProductImage::factory()->for($product)->create(['is_primary' => true, 'sort_order' => 0]);
        $second = ProductImage::factory()->for($product)->create(['is_primary' => false, 'sort_order' => 1]);

        $this->actingAs($admin)->patch(route('admin.products.images.primary', [$product, $second]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertFalse($first->fresh()->is_primary);
        $this->assertTrue($second->fresh()->is_primary);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.media_primary']);
    }

    public function test_deleting_primary_promotes_next_image(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->create();
        $first = ProductImage::factory()->for($product)->create(['is_primary' => true, 'sort_order' => 0, 'path' => 'products/first.jpg']);
        $second = ProductImage::factory()->for($product)->create(['is_primary' => false, 'sort_order' => 1, 'path' => 'products/second.jpg']);
        Storage::disk('public')->put($first->path, 'first');
        Storage::disk('public')->put($second->path, 'second');

        $this->actingAs($admin)->delete(route('admin.products.images.destroy', [$product, $first]))
            ->assertRedirect(route('admin.products.edit', $product));

        $this->assertTrue($second->fresh()->is_primary);
        Storage::disk('public')->assertMissing($first->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.media_removed']);
    }

    public function test_customer_cannot_manage_product_media(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create();
        $image = ProductImage::factory()->for($product)->create();

        $this->actingAs($customer)->post(route('admin.products.images.store', $product), [
            'image' => UploadedFile::fake()->image('jacket.jpg'),
            'alt_text' => 'Jaket',
        ])->assertForbidden();
        $this->actingAs($customer)->delete(route('admin.products.images.destroy', [$product, $image]))->assertForbidden();
    }
}
