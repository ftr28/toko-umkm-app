<?php

/**
 * Tujuan: Mengisi data keranjang belanja aktif pembeli (10 carts, 20 cart_items) tanpa duplikasi pada variant_id NULL.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CartSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $buyers = DB::table('users')->where('role', 'buyer')->orderBy('id')->take(10)->get();
        $products = DB::table('products')->orderBy('id')->get();

        foreach ($buyers as $idx => $buyer) {
            DB::table('carts')->updateOrInsert(
                ['user_id' => $buyer->id],
                ['created_at' => $now, 'updated_at' => $now]
            );
            $cartId = DB::table('carts')->where('user_id', $buyer->id)->value('id');

            // 2 item per keranjang (total 20 cart_items): 1 produk non-varian + 1 produk varian
            $nonVarProd = $products->where('has_variants', 0)->values()[$idx % 20];
            $varProd = $products->where('has_variants', 1)->values()[$idx % 16];
            $variantId = DB::table('product_variants')->where('product_id', $varProd->id)->value('id');

            // Penanganan eksplisit variant_id IS NULL agar idempoten di MySQL
            $existingNull = DB::table('cart_items')
                ->where('cart_id', $cartId)
                ->where('product_id', $nonVarProd->id)
                ->whereNull('variant_id')
                ->first();

            if ($existingNull) {
                DB::table('cart_items')->where('id', $existingNull->id)->update(['quantity' => 2, 'updated_at' => $now]);
            } else {
                DB::table('cart_items')->insert([
                    'cart_id' => $cartId,
                    'product_id' => $nonVarProd->id,
                    'variant_id' => null,
                    'quantity' => 2,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            DB::table('cart_items')->updateOrInsert(
                ['cart_id' => $cartId, 'product_id' => $varProd->id, 'variant_id' => $variantId],
                ['quantity' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}
