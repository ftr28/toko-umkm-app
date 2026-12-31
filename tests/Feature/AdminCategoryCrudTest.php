<?php

/**
 * Tujuan: Feature Test untuk CRUD kategori global oleh Admin menggunakan DatabaseTransactions (aman bagi tokokita_db).
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role): User
    {
        return User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '-' . uniqid() . '@tokokita.test',
            'password' => Hash::make('secret-test-pass'),
            'role' => $role,
            'is_active' => true,
        ]);
    }

    public function test_guest_is_redirected_to_login_from_admin_categories(): void
    {
        $this->get('/admin/categories')->assertRedirect('/login');
        $this->get('/admin/categories/create')->assertRedirect('/login');
    }

    public function test_seller_and_buyer_cannot_access_admin_categories(): void
    {
        $seller = $this->makeUser('seller');
        $buyer = $this->makeUser('buyer');

        $this->actingAs($seller)->get('/admin/categories')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/categories')->assertForbidden();
        $this->actingAs($buyer)->post('/admin/categories', ['name' => 'Ilegal'])->assertForbidden();
    }

    public function test_admin_can_list_search_and_paginate_categories(): void
    {
        $admin = $this->makeUser('admin');
        $uniqueName = 'KategoriUnik' . uniqid();
        Category::create(['name' => $uniqueName, 'slug' => strtolower($uniqueName), 'is_active' => true]);

        $this->actingAs($admin)
            ->get('/admin/categories?search=' . $uniqueName)
            ->assertOk()
            ->assertSee($uniqueName);
    }

    public function test_admin_can_create_update_show_and_delete_unused_category(): void
    {
        $admin = $this->makeUser('admin');
        $name = 'Kerajinan Baru ' . uniqid();
        $slug = 'kerajinan-baru-' . uniqid();

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => $name,
            'slug' => $slug,
            'icon' => 'tag',
            'is_active' => '1',
        ])->assertRedirect('/admin/categories');

        $category = Category::where('slug', $slug)->firstOrFail();

        $this->actingAs($admin)->get("/admin/categories/{$category->id}")
            ->assertOk()
            ->assertSee($name);

        $updatedName = $name . ' Updated';
        $this->actingAs($admin)->put("/admin/categories/{$category->id}", [
            'name' => $updatedName,
            'slug' => $slug,
            'is_active' => '0',
        ])->assertRedirect('/admin/categories');

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => $updatedName,
            'is_active' => 0,
        ]);

        $this->actingAs($admin)->delete("/admin/categories/{$category->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_validation_requires_name_and_enforces_unique_slug(): void
    {
        $admin = $this->makeUser('admin');
        $existing = Category::firstOrFail();

        $this->actingAs($admin)->post('/admin/categories', [
            'name' => '',
            'slug' => $existing->slug,
        ])->assertSessionHasErrors(['name', 'slug']);
    }

    public function test_admin_cannot_delete_category_that_has_products(): void
    {
        $admin = $this->makeUser('admin');
        $usedCategory = Category::has('products')->firstOrFail();

        $this->actingAs($admin)->delete("/admin/categories/{$usedCategory->id}")
            ->assertRedirect('/admin/categories')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('categories', ['id' => $usedCategory->id]);
    }
}
