<?php

/**
 * Tujuan: Mengisi data toko UMKM, etalase toko, produk, multi-foto, varian produk, dan voucher toko secara idempoten.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StoreAndCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $sellers = DB::table('users')->where('role', 'seller')->orderBy('email')->get()->values();
        $categories = DB::table('categories')->pluck('id', 'slug');

        $storeDefs = [
            ['slug' => 'keripik-nusantara-jaya', 'name' => 'Keripik Nusantara Jaya', 'cat' => 'makanan-camilan', 'prov' => 35, 'city' => 3573, 'addr' => 'Jl. Soekarno Hatta No. 18, Malang', 'bank' => 'BCA', 'rek' => '1122334401'],
            ['slug' => 'batik-sekar-solo', 'name' => 'Batik Sekar Solo', 'cat' => 'fashion-batik', 'prov' => 33, 'city' => 3372, 'addr' => 'Jl. Dr. Rajiman No. 45, Laweyan, Surakarta', 'bank' => 'BRI', 'rek' => '1122334402'],
            ['slug' => 'kopi-gayo-mandiri', 'name' => 'Kopi Gayo Mandiri', 'cat' => 'minuman-kopi', 'prov' => 11, 'city' => 1106, 'addr' => 'Jl. Pasar Inpres No. 7, Takengon', 'bank' => 'Mandiri', 'rek' => '1122334403'],
            ['slug' => 'sambal-bu-rini', 'name' => 'Sambal Bu Rini', 'cat' => 'bumbu-sambal', 'prov' => 35, 'city' => 3578, 'addr' => 'Jl. Dharmawangsa No. 22, Surabaya', 'bank' => 'BNI', 'rek' => '1122334404'],
            ['slug' => 'tenun-sasak-indah', 'name' => 'Tenun Sasak Indah', 'cat' => 'kerajinan-tangan', 'prov' => 52, 'city' => 5271, 'addr' => 'Jl. Pejanggik No. 31, Mataram', 'bank' => 'BRI', 'rek' => '1122334405'],
            ['slug' => 'madu-hutan-sumbawa', 'name' => 'Madu Hutan Sumbawa', 'cat' => 'kesehatan-herbal', 'prov' => 52, 'city' => 5204, 'addr' => 'Jl. Garuda No. 14, Sumbawa Besar', 'bank' => 'BSI', 'rek' => '1122334406'],
            ['slug' => 'rajut-bandung-asri', 'name' => 'Rajut Bandung Asri', 'cat' => 'tas-aksesoris', 'prov' => 32, 'city' => 3273, 'addr' => 'Jl. Binong Jati No. 9, Bandung', 'bank' => 'BCA', 'rek' => '1122334407'],
            ['slug' => 'roti-kampung-hangat', 'name' => 'Roti Kampung Hangat', 'cat' => 'kue-bakery', 'prov' => 34, 'city' => 3471, 'addr' => 'Jl. Prawirotaman No. 12, Yogyakarta', 'bank' => 'Mandiri', 'rek' => '1122334408'],
        ];

        $storeRows = [];
        foreach ($storeDefs as $i => $st) {
            $owner = $sellers[$i];
            $storeRows[] = [
                'user_id' => $owner->id,
                'name' => $st['name'],
                'slug' => $st['slug'],
                'business_category' => $st['cat'],
                'description' => 'Toko UMKM resmi ' . $st['name'] . ' menyediakan produk lokal berkualitas.',
                'logo' => 'stores/logos/' . $st['slug'] . '.png',
                'banner' => 'stores/banners/' . $st['slug'] . '.jpg',
                'phone' => $owner->phone,
                'operating_hours' => '08:00 - 21:00 WIB',
                'province_id' => $st['prov'],
                'city_id' => $st['city'],
                'address' => $st['addr'],
                'bank_name' => $st['bank'],
                'bank_account_number' => $st['rek'],
                'bank_account_name' => $owner->name,
                'verification_doc' => 'store-docs/' . $st['slug'] . '-nib.pdf',
                'status' => 'active',
                'rejection_reason' => null,
                'is_open' => 1,
                'balance' => 0.00,
                'verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('stores')->upsert(
            $storeRows,
            ['slug'],
            ['name', 'business_category', 'operating_hours', 'status', 'is_open', 'updated_at']
        );

        $storeIds = DB::table('stores')->pluck('id', 'slug');

        // 16 Etalase Toko (2 per toko, >= 15)
        $etalaseRows = [];
        foreach ($storeDefs as $st) {
            $sid = $storeIds[$st['slug']];
            $etalaseRows[] = ['store_id' => $sid, 'name' => 'Produk Unggulan', 'slug' => 'produk-unggulan', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now];
            $etalaseRows[] = ['store_id' => $sid, 'name' => 'Paket Hemat & Oleh-Oleh', 'slug' => 'paket-hemat', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now];
        }
        DB::table('store_categories')->upsert($etalaseRows, ['store_id', 'slug'], ['name', 'sort_order', 'updated_at']);

        // 56 Produk UMKM (7 per toko, >= 50), 16 produk bervarian (32 varian >= 30)
        $catalogTemplates = [
            'keripik-nusantara-jaya' => [
                ['Keripik Tempe Sagu Renyah', 18000, 15000, 200, true],
                ['Keripik Singkong Balado Pedas', 16000, null, 250, true],
                ['Keripik Pisang Kepok Manis', 22000, 19500, 250, false],
                ['Basreng Daun Jeruk Gurih', 20000, null, 200, false],
                ['Keripik Nangka Madu Malang', 32000, null, 150, false],
                ['Makaroni Bantat Bumbu Rujak', 15000, null, 200, false],
                ['Paket Hampers 5 Keripik Nusantara', 95000, 88000, 1000, false],
            ],
            'batik-sekar-solo' => [
                ['Kemeja Batik Tulis Parang Modern', 185000, 165000, 350, true],
                ['Blouse Batik Cap Motif Kawung', 145000, null, 300, true],
                ['Kain Jarik Batik Sogan Halus', 120000, null, 400, false],
                ['Outer Batik Kombinasi Linen', 175000, 159000, 350, false],
                ['Sarung Batik Nusantara Premium', 130000, null, 450, false],
                ['Selendang Batik Sutera Viscose', 95000, null, 150, false],
                ['Couple Set Batik Sekar', 295000, 270000, 650, false],
            ],
            'kopi-gayo-mandiri' => [
                ['Arabika Gayo Specialty Roast Bean', 85000, 78000, 250, true],
                ['Kopi Gayo Wine Process Bubuk', 110000, null, 250, true],
                ['Robusta Gayo Dark Roast Espresso', 65000, null, 500, false],
                ['Drip Bag Coffee Gayo Isi 10', 75000, 69000, 200, false],
                ['Cold Brew Concentrate Gayo 500ml', 60000, null, 600, false],
                ['Green Bean Arabika Gayo Grade 1', 125000, null, 1000, false],
                ['Paket Starter Seduh V60 Gayo', 165000, 150000, 700, false],
            ],
            'sambal-bu-rini' => [
                ['Sambal Cumi Asin Pedas Mantap', 34000, 29900, 220, true],
                ['Sambal Bawang Original Bu Rini', 26000, null, 200, true],
                ['Sambal Teri Medan Crispy', 35000, null, 220, false],
                ['Sambal Roa Asap Manado', 42000, 38000, 220, false],
                ['Bumbu Pecel Madiun Kacang Sangrai', 28000, null, 300, false],
                ['Bumbu Rendang Siap Masak Padang', 32000, null, 250, false],
                ['Paket Trio Sambal Favorit', 89000, 82000, 650, false],
            ],
            'tenun-sasak-indah' => [
                ['Syal Tenun Ikat Lombok Asli', 95000, 85000, 200, true],
                ['Kain Tenun Songket Sasak 2 Meter', 320000, null, 500, true],
                ['Taplak Meja Tenun Etnik', 115000, null, 300, false],
                ['Dompet Pouch Tenun Lombok', 55000, 49000, 120, false],
                ['Ikat Kepala / Udeng Tenun', 65000, null, 100, false],
                ['Sarung Bantal Sofa Tenun 2 Pcs', 140000, null, 400, false],
                ['Hiasan Dinding Tenun Bingkai Kayu', 180000, null, 800, false],
            ],
            'madu-hutan-sumbawa' => [
                ['Madu Hutan Asli Sumbawa 500ml', 125000, 115000, 700, true],
                ['Madu Hitam Pahit Propolis', 140000, null, 700, true],
                ['Madu Sarang Lebah Murni 350gr', 98000, null, 450, false],
                ['Jahe Merah Instan Gula Aren', 45000, 39000, 300, false],
                ['Minyak Kayu Putih Suling Alami', 58000, null, 200, false],
                ['Teh Daun Kelor Organik', 35000, null, 150, false],
                ['Paket Imunitas Madu + Jahe Merah', 160000, 149000, 950, false],
            ],
            'rajut-bandung-asri' => [
                ['Tas Selempang Rajut Wanita', 88000, 79000, 350, true],
                ['Cardigan Rajut Cable Knit Tebal', 135000, null, 450, true],
                ['Tote Bag Rajut Katun Premium', 95000, null, 400, false],
                ['Topi Kupluk Rajut Hangat', 42000, null, 150, false],
                ['Dompet Koin Rajut Handmade', 30000, 25000, 100, false],
                ['Sweater Rajut Kerah Bulat', 125000, null, 420, false],
                ['Set Tas + Dompet Rajut Bandung', 115000, 105000, 450, false],
            ],
            'roti-kampung-hangat' => [
                ['Roti Sobek Cokelat Keju Lumer', 38000, 34000, 450, true],
                ['Kue Lapis Legit Pandan Kukus', 75000, null, 600, true],
                ['Nastar Wisman Selai Nanas', 95000, 88000, 500, false],
                ['Kastengel Keju Edam Renyah', 105000, null, 500, false],
                ['Bolu Pisang Panggang Jadul', 55000, null, 550, false],
                ['Brownies Fudge Almond Panggang', 68000, null, 500, false],
                ['Parcel Kue Kering Spesial Lebaran', 245000, 225000, 1500, false],
            ],
        ];

        $productRows = [];
        $prodCounter = 0;
        foreach ($storeDefs as $st) {
            $sid = $storeIds[$st['slug']];
            $cid = $categories[$st['cat']];
            $etalaseIds = DB::table('store_categories')->where('store_id', $sid)->orderBy('sort_order')->pluck('id')->values();
            foreach ($catalogTemplates[$st['slug']] as $idx => $item) {
                $prodCounter++;
                [$pname, $price, $disc, $weight, $hasVar] = $item;
                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $pname), '-')) . '-' . $prodCounter;
                $productRows[] = [
                    'store_id' => $sid,
                    'category_id' => $cid,
                    'store_category_id' => $etalaseIds[$idx < 5 ? 0 : 1],
                    'name' => $pname,
                    'slug' => $slug,
                    'sku' => sprintf('TK-%02d-%03d', $sid, $idx + 1),
                    'description' => $pname . ' diproduksi langsung oleh ' . $st['name'] . ' dengan bahan pilihan.',
                    'price' => $price,
                    'discount_price' => $disc,
                    'stock' => $hasVar ? 60 : (35 + ($idx * 5)),
                    'min_stock' => 10,
                    'weight_gram' => $weight,
                    'has_variants' => $hasVar ? 1 : 0,
                    'is_active' => 1,
                    'sold_count' => 0,
                    'rating_avg' => 0.00,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('products')->upsert(
            $productRows,
            ['slug'],
            ['name', 'price', 'discount_price', 'min_stock', 'weight_gram', 'has_variants', 'is_active', 'updated_at']
        );

        // Gambar produk (56 utama + 16 tambahan = 72 gambar >= 60) dan 32 varian produk (>= 30)
        $allProducts = DB::table('products')->orderBy('id')->get();
        foreach ($allProducts as $pIdx => $prod) {
            DB::table('product_images')->updateOrInsert(
                ['product_id' => $prod->id, 'image_path' => 'products/' . $prod->slug . '-main.jpg'],
                ['is_primary' => 1, 'created_at' => $now, 'updated_at' => $now]
            );
            if ($pIdx < 16) {
                DB::table('product_images')->updateOrInsert(
                    ['product_id' => $prod->id, 'image_path' => 'products/' . $prod->slug . '-detail.jpg'],
                    ['is_primary' => 0, 'created_at' => $now, 'updated_at' => $now]
                );
            }

            if ($prod->has_variants) {
                $v1Stock = 30;
                $v2Stock = 30;
                $v1Price = $prod->price;
                $v2Price = $prod->price + 10000;
                DB::table('product_variants')->updateOrInsert(
                    ['product_id' => $prod->id, 'name' => 'Varian Standar / M'],
                    ['sku' => $prod->sku . '-V1', 'price' => $v1Price, 'stock' => $v1Stock, 'created_at' => $now, 'updated_at' => $now]
                );
                DB::table('product_variants')->updateOrInsert(
                    ['product_id' => $prod->id, 'name' => 'Varian Besar / L'],
                    ['sku' => $prod->sku . '-V2', 'price' => $v2Price, 'stock' => $v2Stock, 'created_at' => $now, 'updated_at' => $now]
                );
                $totalVarStock = DB::table('product_variants')->where('product_id', $prod->id)->sum('stock');
                DB::table('products')->where('id', $prod->id)->update(['stock' => $totalVarStock]);
            }
        }

        // 10 Voucher Toko
        $voucherDefs = [
            ['slug' => 'keripik-nusantara-jaya', 'code' => 'RENYAH10', 'type' => 'percent', 'val' => 10, 'min' => 50000, 'max' => 15000],
            ['slug' => 'batik-sekar-solo', 'code' => 'BATIK25K', 'type' => 'fixed', 'val' => 25000, 'min' => 150000, 'max' => null],
            ['slug' => 'kopi-gayo-mandiri', 'code' => 'NGOPI15', 'type' => 'percent', 'val' => 15, 'min' => 80000, 'max' => 20000],
            ['slug' => 'sambal-bu-rini', 'code' => 'PEDAS10K', 'type' => 'fixed', 'val' => 10000, 'min' => 60000, 'max' => null],
            ['slug' => 'tenun-sasak-indah', 'code' => 'SASAK20K', 'type' => 'fixed', 'val' => 20000, 'min' => 120000, 'max' => null],
            ['slug' => 'madu-hutan-sumbawa', 'code' => 'SEHAT10', 'type' => 'percent', 'val' => 10, 'min' => 100000, 'max' => 25000],
            ['slug' => 'rajut-bandung-asri', 'code' => 'RAJUT15K', 'type' => 'fixed', 'val' => 15000, 'min' => 90000, 'max' => null],
            ['slug' => 'roti-kampung-hangat', 'code' => 'ROTI12', 'type' => 'percent', 'val' => 12, 'min' => 70000, 'max' => 18000],
            ['slug' => 'keripik-nusantara-jaya', 'code' => 'HEMAT5K', 'type' => 'fixed', 'val' => 5000, 'min' => 40000, 'max' => null],
            ['slug' => 'batik-sekar-solo', 'code' => 'SOLO10', 'type' => 'percent', 'val' => 10, 'min' => 100000, 'max' => 30000],
        ];

        $starts = now()->subMonths(4)->format('Y-m-d H:i:s');
        $ends = now()->addMonths(3)->format('Y-m-d H:i:s');
        $voucherRows = [];
        foreach ($voucherDefs as $v) {
            $voucherRows[] = [
                'store_id' => $storeIds[$v['slug']],
                'code' => $v['code'],
                'type' => $v['type'],
                'value' => $v['val'],
                'min_purchase' => $v['min'],
                'max_discount' => $v['max'],
                'quota' => 100,
                'used_count' => 0,
                'starts_at' => $starts,
                'ends_at' => $ends,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('vouchers')->upsert(
            $voucherRows,
            ['store_id', 'code'],
            ['type', 'value', 'min_purchase', 'max_discount', 'quota', 'starts_at', 'ends_at', 'is_active', 'updated_at']
        );
    }
}
