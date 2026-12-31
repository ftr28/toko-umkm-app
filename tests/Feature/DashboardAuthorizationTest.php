<?php

/**
 * Tujuan: Feature Test untuk memverifikasi role middleware, status akun aktif, redirect dashboard, dan isolasi data.
 * Menggunakan DatabaseTransactions agar aman dijalankan tanpa mengubah atau menghapus data seeder pada tokokita_db.
 */

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DashboardAuthorizationTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role, bool $isActive = true): User
    {
        return User::create([
            'name' => 'Test ' . ucfirst($role),
            'email' => $role . '-' . uniqid() . '@tokokita.test',
            'password' => Hash::make('secret-test-pass'),
            'role' => $role,
            'is_active' => $isActive,
        ]);
    }

    public function test_guest_is_redirected_to_login_from_protected_dashboards(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/seller/dashboard')->assertRedirect('/login');
        $this->get('/buyer/dashboard')->assertRedirect('/login');
    }

    public function test_admin_can_only_access_admin_dashboard(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->assertSee('Dashboard Admin');
        $this->actingAs($admin)->get('/seller/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/buyer/dashboard')->assertForbidden();
        $this->actingAs($admin)->get('/dashboard')->assertRedirect('/admin/dashboard');
    }

    public function test_seller_can_only_access_seller_dashboard_even_without_store(): void
    {
        $seller = $this->makeUser('seller');

        $this->actingAs($seller)
            ->get('/seller/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Seller')
            ->assertSee('Toko Belum Tersedia');

        $this->actingAs($seller)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($seller)->get('/buyer/dashboard')->assertForbidden();
        $this->actingAs($seller)->get('/dashboard')->assertRedirect('/seller/dashboard');
    }

    public function test_buyer_can_only_access_buyer_dashboard(): void
    {
        $buyer = $this->makeUser('buyer');

        $this->actingAs($buyer)
            ->get('/buyer/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Buyer')
            ->assertSee('Anda belum memiliki pesanan.');

        $this->actingAs($buyer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/dashboard')->assertForbidden();
        $this->actingAs($buyer)->get('/dashboard')->assertRedirect('/buyer/dashboard');
    }

    public function test_login_redirects_each_role_to_its_own_dashboard(): void
    {
        $admin = $this->makeUser('admin');
        $seller = $this->makeUser('seller');
        $buyer = $this->makeUser('buyer');

        $this->post('/login', ['email' => $admin->email, 'password' => 'secret-test-pass'])
            ->assertRedirect('/admin/dashboard');
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', ['email' => $seller->email, 'password' => 'secret-test-pass'])
            ->assertRedirect('/seller/dashboard');
        $this->post('/logout')->assertRedirect('/');

        $this->post('/login', ['email' => $buyer->email, 'password' => 'secret-test-pass'])
            ->assertRedirect('/buyer/dashboard');
        $this->post('/logout')->assertRedirect('/');
    }

    public function test_register_creates_active_buyer_and_redirects_to_buyer_dashboard(): void
    {
        $email = 'new-buyer-' . uniqid() . '@tokokita.test';

        $response = $this->post('/register', [
            'name' => 'Pembeli Baru Test',
            'email' => $email,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertDatabaseHas('users', [
            'email' => $email,
            'role' => 'buyer',
            'is_active' => 1,
        ]);

        $this->get('/dashboard')->assertRedirect('/buyer/dashboard');
    }

    public function test_inactive_user_cannot_login_or_access_dashboard(): void
    {
        $inactive = $this->makeUser('buyer', false);

        $this->post('/login', ['email' => $inactive->email, 'password' => 'secret-test-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($inactive)
            ->get('/buyer/dashboard')
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_seller_and_buyer_dashboards_are_isolated_to_authenticated_owner(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $otherSeller = User::where('email', 'seller2@tokokita.test')->firstOrFail();

        $this->actingAs($seller)
            ->get('/seller/dashboard')
            ->assertOk()
            ->assertSee($seller->store->name)
            ->assertDontSee($otherSeller->store->name);

        $buyer = User::where('email', 'buyer1@tokokita.test')->firstOrFail();
        $otherOrder = \App\Models\Order::where('buyer_id', '!=', $buyer->id)->latest()->firstOrFail();

        $this->actingAs($buyer)
            ->get('/buyer/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Buyer')
            ->assertDontSee($otherOrder->order_number);
    }
}
