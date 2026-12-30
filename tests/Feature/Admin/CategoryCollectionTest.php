<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Collection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryCollectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_category_and_collection(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Jaket', 'description' => 'Pakaian'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.collections.store'), ['name' => 'Drop 01', 'description' => 'Drop pertama'])->assertRedirect();

        $this->assertDatabaseHas('categories', ['slug' => 'jaket']);
        $this->assertDatabaseHas('collections', ['slug' => 'drop-01']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'category.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'collection.created']);
    }

    public function test_duplicate_slugs_are_made_unique(): void
    {
        $admin = User::factory()->admin()->create();
        Category::factory()->create(['slug' => 'jaket']);
        Collection::factory()->create(['slug' => 'drop-01']);

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Jaket'])->assertRedirect();
        $this->actingAs($admin)->post(route('admin.collections.store'), ['name' => 'Drop 01'])->assertRedirect();

        $this->assertSame(2, Category::query()->where('slug', 'like', 'jaket%')->count());
        $this->assertSame(2, Collection::query()->where('slug', 'like', 'drop-01%')->count());
    }
}
