<?php

/**
 * Tujuan: Feature Test untuk manajemen pengguna (User) oleh Admin Platform.
 * Menggunakan DatabaseTransactions agar data asli tokokita_db tetap aman.
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authorization_blocks_guest_inactive_admin_seller_and_buyer(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/users/create')->assertRedirect('/login');

        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();

        $this->actingAs($seller)->get('/admin/users')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/users')->assertForbidden();

        $inactiveAdmin = User::create([
            'name' => 'Inactive Admin',
            'email' => 'inactive-admin-' . uniqid() . '@tokokita.test',
            'password' => Hash::make('secret123'),
            'role' => 'admin',
            'is_active' => false,
        ]);

        $this->actingAs($inactiveAdmin)->get('/admin/users')->assertRedirect('/login');
    }

    public function test_admin_can_list_view_create_user_and_validates_fields(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Manajemen Pengguna');
        $this->actingAs($admin)->get('/admin/users/create')->assertOk();

        // Validasi email duplikat & role tidak valid.
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Duplikat',
            'email' => $admin->email,
            'role' => 'superadmin',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ])->assertSessionHasErrors(['email', 'role']);

        $email = 'user-baru-' . uniqid() . '@tokokita.test';
        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'User Baru Test',
            'email' => $email,
            'phone' => '081234567899',
            'role' => 'seller',
            'is_active' => '1',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'email_verified_at' => '2099-01-01 00:00:00',
        ])->assertRedirect('/admin/users')->assertSessionHas('success');

        $created = User::where('email', $email)->firstOrFail();
        $this->assertSame('seller', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertNull($created->email_verified_at);
        $this->assertTrue(Hash::check('Password123!', $created->password));

        $this->actingAs($admin)->get("/admin/users/{$created->id}")
            ->assertOk()
            ->assertSee($created->name)
            ->assertDontSee($created->password);
    }

    public function test_admin_can_update_user_with_optional_password_and_email_rules(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $target = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $other = User::where('email', 'buyer2@tokokita.test')->firstOrFail();
        $oldHash = $target->password;

        // Email milik user lain ditolak.
        $this->actingAs($admin)->put("/admin/users/{$target->id}", [
            'name' => $target->name,
            'email' => $other->email,
        ])->assertSessionHasErrors('email');

        // Email sama milik user sendiri boleh, password kosong tidak mengubah hash lama.
        $this->actingAs($admin)->put("/admin/users/{$target->id}", [
            'name' => 'Rizky Pratama Edit',
            'email' => $target->email,
            'phone' => '081399998888',
            'role' => 'admin', // harus diabaikan di update umum
            'is_active' => '0', // harus diabaikan di update umum
        ])->assertRedirect("/admin/users/{$target->id}")->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('Rizky Pratama Edit', $target->name);
        $this->assertSame('buyer', $target->role);
        $this->assertTrue($target->is_active);
        $this->assertSame($oldHash, $target->password);

        // Password baru diisi -> ter-hash dan diperbarui.
        $this->actingAs($admin)->put("/admin/users/{$target->id}", [
            'name' => 'Rizky Pratama Edit',
            'email' => $target->email,
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect("/admin/users/{$target->id}");

        $this->assertTrue(Hash::check('NewPassword123!', $target->fresh()->password));
    }

    public function test_admin_can_toggle_status_and_change_role_but_cannot_target_self(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $target = User::where('email', 'buyer1@tokokita.test')->firstOrFail();

        // Admin tidak boleh menonaktifkan atau mengubah role dirinya sendiri.
        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/status", [
            'is_active' => '0',
        ])->assertForbidden();

        $this->actingAs($admin)->patch("/admin/users/{$admin->id}/role", [
            'role' => 'buyer',
        ])->assertForbidden();

        // Validasi status & role tidak valid.
        $this->actingAs($admin)->patch("/admin/users/{$target->id}/status", [
            'is_active' => 'bukan-boolean',
        ])->assertSessionHasErrors('is_active');

        $this->actingAs($admin)->patch("/admin/users/{$target->id}/role", [
            'role' => 'owner',
        ])->assertSessionHasErrors('role');

        // Nonaktifkan & aktifkan kembali user lain.
        $this->actingAs($admin)->patch("/admin/users/{$target->id}/status", [
            'is_active' => '0',
        ])->assertRedirect("/admin/users/{$target->id}")->assertSessionHas('success');
        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($target->fresh())->get('/buyer/dashboard')->assertRedirect('/login');

        $this->actingAs($admin)->patch("/admin/users/{$target->id}/status", [
            'is_active' => '1',
        ])->assertRedirect("/admin/users/{$target->id}")->assertSessionHas('success');
        $this->assertTrue($target->fresh()->is_active);

        // Ubah role user lain.
        $this->actingAs($admin)->patch("/admin/users/{$target->id}/role", [
            'role' => 'seller',
        ])->assertRedirect("/admin/users/{$target->id}")->assertSessionHas('success');
        $this->assertSame('seller', $target->fresh()->role);
    }

    public function test_destroy_route_is_not_exposed_to_protect_transactions(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();

        $response = $this->actingAs($admin)->delete("/admin/users/{$buyer->id}");
        $this->assertSame(405, $response->getStatusCode());
        $this->assertDatabaseHas('users', ['id' => $buyer->id]);
    }
}
