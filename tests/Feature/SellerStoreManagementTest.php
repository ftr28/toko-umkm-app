<?php

/**
 * Tujuan: Feature Test untuk pengelolaan toko UMKM, etalase toko (StoreCategory), dan verifikasi Admin.
 * Menggunakan DatabaseTransactions agar aman bagi data seeder tokokita_db.
 */

namespace Tests\Feature;

use App\Models\Store;
use App\Models\StoreCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SellerStoreManagementTest extends TestCase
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

    public function test_guest_and_buyer_cannot_access_seller_store_routes(): void
    {
        $this->get('/seller/store')->assertRedirect('/login');
        $this->get('/seller/store-categories')->assertRedirect('/login');

        $buyer = $this->makeUser('buyer');
        $this->actingAs($buyer)->get('/seller/store')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/store/create')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/store-categories')->assertForbidden();
    }

    public function test_seller_without_store_sees_empty_state_and_can_register_only_one_store(): void
    {
        $seller = $this->makeUser('seller');
        $otherUser = $this->makeUser('seller');

        $this->actingAs($seller)
            ->get('/seller/store')
            ->assertOk()
            ->assertSee('Toko Belum Terdaftar');

        $slug = 'toko-uji-' . uniqid();
        // Mencoba mengirim user_id milik pengguna lain & status active -> harus diabaikan server.
        $this->actingAs($seller)->post('/seller/store', [
            'user_id' => $otherUser->id,
            'status' => 'active',
            'name' => 'Toko Uji Mandiri',
            'slug' => $slug,
            'business_category' => 'Kuliner',
            'phone' => '081234567890',
            'operating_hours' => '08:00 - 17:00',
            'province_id' => 32,
            'city_id' => 3273,
            'address' => 'Jl. Pengujian No. 1',
            'bank_name' => 'BCA',
            'bank_account_number' => '1234567890',
            'bank_account_name' => 'Test Seller',
            'is_open' => '1',
        ])->assertRedirect('/seller/store');

        $store = Store::where('slug', $slug)->firstOrFail();
        $this->assertSame($seller->id, $store->user_id);
        $this->assertSame('pending', $store->status);

        // Seller tidak boleh membuat toko kedua.
        $this->actingAs($seller)->get('/seller/store/create')->assertRedirect('/seller/store');
        $this->actingAs($seller)->post('/seller/store', [
            'name' => 'Toko Kedua',
            'phone' => '081234567891',
            'province_id' => 32,
            'city_id' => 3273,
            'address' => 'Jl. Kedua No. 2',
            'bank_name' => 'BRI',
            'bank_account_number' => '9876543210',
            'bank_account_name' => 'Test Seller',
        ])->assertForbidden();
    }

    public function test_seller_can_update_own_store_but_cannot_access_other_sellers_store(): void
    {
        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();
        $ownStore = $seller1->store;
        $otherStore = $seller2->store;

        $this->actingAs($seller1)->get("/seller/store/{$ownStore->id}/edit")->assertOk();
        $this->actingAs($seller1)->put("/seller/store/{$ownStore->id}", [
            'name' => $ownStore->name . ' Revisi',
            'slug' => $ownStore->slug,
            'business_category' => 'Makanan Ringan',
            'phone' => $ownStore->phone,
            'operating_hours' => '09:00 - 18:00',
            'province_id' => $ownStore->province_id,
            'city_id' => $ownStore->city_id,
            'address' => $ownStore->address,
            'bank_name' => $ownStore->bank_name,
            'bank_account_number' => $ownStore->bank_account_number,
            'bank_account_name' => $ownStore->bank_account_name,
            'is_open' => '1',
        ])->assertRedirect('/seller/store');

        // Akses lintas toko wajib 403.
        $this->actingAs($seller1)->get("/seller/store/{$otherStore->id}/edit")->assertForbidden();
        $this->actingAs($seller1)->put("/seller/store/{$otherStore->id}", [
            'name' => 'Hack Toko',
            'phone' => '081111111111',
            'province_id' => 31,
            'city_id' => 3171,
            'address' => 'Alamat Palsu',
            'bank_name' => 'BCA',
            'bank_account_number' => '0000',
            'bank_account_name' => 'Hacker',
        ])->assertForbidden();
    }

    public function test_store_validation_rejects_missing_required_fields(): void
    {
        $seller = $this->makeUser('seller');

        $this->actingAs($seller)->post('/seller/store', [])
            ->assertSessionHasErrors([
                'name', 'phone', 'province_id', 'city_id', 'address',
                'bank_name', 'bank_account_number', 'bank_account_name',
            ]);
    }

    public function test_admin_can_view_stores_and_update_status(): void
    {
        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $store = Store::firstOrFail();

        $this->actingAs($admin)->get('/admin/stores')->assertOk()->assertSee($store->name);
        $this->actingAs($admin)->get("/admin/stores/{$store->id}")->assertOk();

        $this->actingAs($admin)->patch("/admin/stores/{$store->id}/status", [
            'status' => 'rejected',
            'rejection_reason' => 'Dokumen kurang jelas',
        ])->assertRedirect("/admin/stores/{$store->id}");

        $this->assertDatabaseHas('stores', [
            'id' => $store->id,
            'status' => 'rejected',
            'rejection_reason' => 'Dokumen kurang jelas',
        ]);
    }

    public function test_seller_can_manage_own_store_categories_and_cannot_touch_others(): void
    {
        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();

        $this->actingAs($seller1)->get('/seller/store-categories')->assertOk();

        $slug = 'etalase-uji-' . uniqid();
        $this->actingAs($seller1)->post('/seller/store-categories', [
            'name' => 'Etalase Uji',
            'slug' => $slug,
            'sort_order' => 5,
        ])->assertRedirect('/seller/store-categories');

        $cat = StoreCategory::where('slug', $slug)->firstOrFail();
        $this->assertSame($seller1->store->id, $cat->store_id);

        $this->actingAs($seller1)->put("/seller/store-categories/{$cat->id}", [
            'name' => 'Etalase Uji Edit',
            'slug' => $slug,
            'sort_order' => 2,
        ])->assertRedirect('/seller/store-categories');

        // Seller 2 tidak boleh mengubah atau menghapus etalase milik Seller 1.
        $this->actingAs($seller2)->get("/seller/store-categories/{$cat->id}/edit")->assertForbidden();
        $this->actingAs($seller2)->delete("/seller/store-categories/{$cat->id}")->assertForbidden();

        $this->actingAs($seller1)->delete("/seller/store-categories/{$cat->id}")
            ->assertRedirect('/seller/store-categories');
        $this->assertDatabaseMissing('store_categories', ['id' => $cat->id]);
    }
}
