<?php

/**
 * Tujuan: Feature Test untuk CRUD produk milik Seller, otorisasi lintas toko, validasi, stok, dan gambar utama.
 * Menggunakan DatabaseTransactions dan Storage::fake('public') agar tokokita_db dan disk nyata tetap aman.
 */

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\StockMutation;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerProductCrudTest extends TestCase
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

    private function fakePng(string $name, int $extraBytes = 0): UploadedFile
    {
        // PNG 1x1 valid agar pengujian upload berjalan tanpa ekstensi GD.
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        if ($extraBytes > 0) {
            $png .= str_repeat("\0", $extraBytes);
        }

        return UploadedFile::fake()->createWithContent($name, $png);
    }

    private function validPayload(int $categoryId, array $overrides = []): array
    {
        $unique = uniqid();

        return array_merge([
            'name' => 'Produk Uji ' . $unique,
            'slug' => 'produk-uji-' . $unique,
            'category_id' => $categoryId,
            'sku' => 'SKU-' . $unique,
            'description' => 'Deskripsi produk pengujian otomatis.',
            'price' => 45000,
            'discount_price' => 40000,
            'stock' => 12,
            'min_stock' => 3,
            'weight_gram' => 250,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_guest_and_buyer_and_admin_cannot_access_seller_products(): void
    {
        $this->get('/seller/products')->assertRedirect('/login');
        $this->get('/seller/products/create')->assertRedirect('/login');

        $buyer = $this->makeUser('buyer');
        $this->actingAs($buyer)->get('/seller/products')->assertForbidden();
        $this->actingAs($buyer)->get('/seller/products/create')->assertForbidden();

        $admin = User::where('email', 'admin1@tokokita.test')->firstOrFail();
        $this->actingAs($admin)->get('/seller/products')->assertForbidden();
    }

    public function test_seller_index_shows_only_own_store_products(): void
    {
        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();
        $ownProduct = $seller1->store->products()->firstOrFail();
        $otherProduct = $seller2->store->products()->firstOrFail();

        $this->actingAs($seller1)
            ->get('/seller/products')
            ->assertOk()
            ->assertSee('Produk Saya')
            ->assertSee($ownProduct->name)
            ->assertDontSee($otherProduct->name);
    }

    public function test_seller_can_create_product_and_ignores_manipulated_store_id(): void
    {
        Storage::fake('public');

        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();
        $category = Category::firstOrFail();

        $this->actingAs($seller1)->get('/seller/products/create')->assertOk();

        $payload = $this->validPayload($category->id, [
            'store_id' => $seller2->store->id,
            'primary_image' => $this->fakePng('produk.png'),
        ]);

        $this->actingAs($seller1)
            ->post('/seller/products', $payload)
            ->assertRedirect('/seller/products')
            ->assertSessionHas('success');

        $product = Product::where('slug', $payload['slug'])->firstOrFail();
        $this->assertSame($seller1->store->id, $product->store_id);
        $this->assertNotSame($seller2->store->id, $product->store_id);
        $this->assertSame(12, $product->stock);

        $this->assertDatabaseHas('stock_mutations', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 12,
            'stock_before' => 0,
            'stock_after' => 12,
        ]);

        $image = ProductImage::where('product_id', $product->id)->where('is_primary', true)->firstOrFail();
        Storage::disk('public')->assertExists($image->image_path);
    }

    public function test_product_validation_rejects_invalid_fields(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $category = Category::firstOrFail();

        $this->actingAs($seller)->post('/seller/products', $this->validPayload($category->id, [
            'name' => '',
            'category_id' => 999999,
            'price' => -1000,
            'stock' => -5,
            'weight_gram' => -10,
        ]))->assertSessionHasErrors(['name', 'category_id', 'price', 'stock', 'weight_gram']);

        $this->actingAs($seller)->post('/seller/products', $this->validPayload($category->id, [
            'stock' => 2.5,
        ]))->assertSessionHasErrors(['stock']);
    }

    public function test_product_image_validation_rejects_non_image_and_oversized_file(): void
    {
        Storage::fake('public');

        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $category = Category::firstOrFail();

        $this->actingAs($seller)->post('/seller/products', $this->validPayload($category->id, [
            'primary_image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors(['primary_image']);

        $this->actingAs($seller)->post('/seller/products', $this->validPayload($category->id, [
            'primary_image' => $this->fakePng('besar.png', 2200 * 1024),
        ]))->assertSessionHasErrors(['primary_image']);
    }

    public function test_seller_can_view_edit_update_and_replace_image_on_own_product(): void
    {
        Storage::fake('public');

        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $category = Category::firstOrFail();
        $createPayload = $this->validPayload($category->id, [
            'primary_image' => $this->fakePng('lama.png'),
        ]);

        $this->actingAs($seller)->post('/seller/products', $createPayload)->assertRedirect('/seller/products');
        $product = Product::where('slug', $createPayload['slug'])->firstOrFail();
        $oldImagePath = $product->primaryImage->image_path;

        $this->actingAs($seller)->get("/seller/products/{$product->id}")->assertOk()->assertSee($product->name);
        $this->actingAs($seller)->get("/seller/products/{$product->id}/edit")->assertOk();

        $newName = $product->name . ' Updated';
        $this->actingAs($seller)->put("/seller/products/{$product->id}", [
            'name' => $newName,
            'slug' => $product->slug,
            'category_id' => $category->id,
            'description' => 'Deskripsi terbaru.',
            'price' => 55000,
            'min_stock' => 4,
            'weight_gram' => 300,
            'is_active' => '0',
            'primary_image' => $this->fakePng('baru.png'),
        ])->assertRedirect("/seller/products/{$product->id}");

        $product->refresh()->load('primaryImage');
        $this->assertSame($newName, $product->name);
        $this->assertFalse($product->is_active);
        $this->assertNotSame($oldImagePath, $product->primaryImage->image_path);
        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists($product->primaryImage->image_path);
    }

    public function test_seller_cannot_access_modify_or_delete_other_sellers_product(): void
    {
        $seller1 = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $seller2 = User::where('email', 'seller2@tokokita.test')->firstOrFail();
        $otherProduct = $seller2->store->products()->firstOrFail();

        $this->actingAs($seller1)->get("/seller/products/{$otherProduct->id}")->assertForbidden();
        $this->actingAs($seller1)->get("/seller/products/{$otherProduct->id}/edit")->assertForbidden();
        $this->actingAs($seller1)->put("/seller/products/{$otherProduct->id}", [
            'name' => 'Hack',
            'category_id' => $otherProduct->category_id,
            'description' => 'Hack',
            'price' => 1000,
            'weight_gram' => 100,
        ])->assertForbidden();
        $this->actingAs($seller1)->patch("/seller/products/{$otherProduct->id}/stock", [
            'type' => 'in',
            'quantity' => 5,
        ])->assertForbidden();
        $this->actingAs($seller1)->delete("/seller/products/{$otherProduct->id}")->assertForbidden();
    }

    public function test_seller_can_soft_delete_own_product(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $product = $seller->store->products()->firstOrFail();

        $this->actingAs($seller)
            ->delete("/seller/products/{$product->id}")
            ->assertRedirect('/seller/products')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('products', ['id' => $product->id]);
    }

    public function test_seller_can_search_and_filter_products(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $category = Category::firstOrFail();
        $uniqueName = 'ProdukFilterUnik' . uniqid();

        $product = Product::create([
            'store_id' => $seller->store->id,
            'category_id' => $category->id,
            'name' => $uniqueName,
            'slug' => strtolower($uniqueName),
            'description' => 'Produk untuk uji filter.',
            'price' => 75000,
            'stock' => 10,
            'min_stock' => 2,
            'weight_gram' => 500,
            'is_active' => false,
        ]);

        $this->actingAs($seller)
            ->get("/seller/products?search={$uniqueName}&category_id={$category->id}&status=inactive")
            ->assertOk()
            ->assertSee($product->name);

        $this->actingAs($seller)
            ->get("/seller/products?search={$uniqueName}&status=active")
            ->assertOk()
            ->assertSee('Belum ada produk yang sesuai filter.');
    }

    public function test_seller_can_adjust_stock_and_rejects_negative_result(): void
    {
        $seller = User::where('email', 'seller1@tokokita.test')->firstOrFail();
        $product = $seller->store->products()->firstOrFail();
        $initialStock = $product->stock;

        $this->actingAs($seller)->patch("/seller/products/{$product->id}/stock", [
            'type' => 'in',
            'quantity' => 5,
            'notes' => 'Tambah stok uji',
        ])->assertRedirect("/seller/products/{$product->id}")->assertSessionHas('success');

        $this->assertSame($initialStock + 5, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_mutations', [
            'product_id' => $product->id,
            'type' => 'in',
            'quantity' => 5,
            'stock_before' => $initialStock,
            'stock_after' => $initialStock + 5,
        ]);

        $this->actingAs($seller)->patch("/seller/products/{$product->id}/stock", [
            'type' => 'out',
            'quantity' => $initialStock + 999,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame($initialStock + 5, $product->fresh()->stock);
        $this->assertSame(
            StockMutation::where('product_id', $product->id)->count() > 0,
            true
        );
    }
}
