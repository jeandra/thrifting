<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_mutations_are_rate_limited_but_get_pages_are_not(): void
    {
        $admin = User::factory()->admin()->create();

        for ($i = 0; $i < 60; $i++) {
            $response = $this->actingAs($admin)->post(route('admin.categories.store'), []);
            $this->assertNotSame(429, $response->getStatusCode());
        }

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [])
            ->assertStatus(429);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertOk();
    }
}
