<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_one_of_one_product_and_slug_is_generated(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.products.store'), [
            'name' => 'Jaket Vintage', 'description' => 'Deskripsi', 'price' => 250000,
            'condition' => 'good', 'is_one_of_one' => '1', 'quantity' => 99,
        ])->assertRedirect();

        $product = Product::query()->where('name', 'Jaket Vintage')->firstOrFail();
        $this->assertSame(1, $product->quantity);
        $this->assertSame('jaket-vintage', $product->slug);
        $this->assertDatabaseHas('audit_logs', ['action' => 'product.created']);
    }

    public function test_admin_can_update_publish_and_archive_product(): void
    {
        $admin = User::factory()->admin()->create();
        $product = Product::factory()->unpublished()->create();

        $this->actingAs($admin)->patch(route('admin.products.update', $product), [
            'name' => 'Updated', 'description' => 'Updated', 'price' => 300000,
            'condition' => 'excellent', 'is_one_of_one' => '1', 'quantity' => 4, 'is_published' => '1',
        ])->assertRedirect();

        $this->assertTrue($product->fresh()->is_published);
        $this->assertNotNull($product->fresh()->published_at);

        $this->actingAs($admin)->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertTrue(AuditLog::query()->where('action', 'product.archived')->exists());
    }
}
