<?php

/**
 * Tujuan: Mengisi data master kategori global, kurir ekspedisi, layanan kurir, dan matriks tarif ongkos kirim.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');

        $categories = [
            ['name' => 'Makanan & Camilan', 'slug' => 'makanan-camilan', 'icon' => 'utensils'],
            ['name' => 'Minuman & Kopi', 'slug' => 'minuman-kopi', 'icon' => 'coffee'],
            ['name' => 'Fashion & Batik', 'slug' => 'fashion-batik', 'icon' => 'shirt'],
            ['name' => 'Kerajinan Tangan', 'slug' => 'kerajinan-tangan', 'icon' => 'palette'],
            ['name' => 'Kesehatan & Herbal', 'slug' => 'kesehatan-herbal', 'icon' => 'heart'],
            ['name' => 'Kecantikan Alami', 'slug' => 'kecantikan-alami', 'icon' => 'sparkles'],
            ['name' => 'Perlengkapan Rumah', 'slug' => 'perlengkapan-rumah', 'icon' => 'home'],
            ['name' => 'Bumbu & Sambal', 'slug' => 'bumbu-sambal', 'icon' => 'flame'],
            ['name' => 'Tas & Aksesoris', 'slug' => 'tas-aksesoris', 'icon' => 'shopping-bag'],
            ['name' => 'Kue & Bakery', 'slug' => 'kue-bakery', 'icon' => 'cake'],
        ];

        $catRows = array_map(fn ($c) => [
            'name' => $c['name'],
            'slug' => $c['slug'],
            'icon' => $c['icon'],
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $categories);

        DB::table('categories')->upsert($catRows, ['slug'], ['name', 'icon', 'is_active', 'updated_at']);

        $couriers = [
            ['code' => 'jne', 'name' => 'JNE Express'],
            ['code' => 'jnt', 'name' => 'J&T Express'],
            ['code' => 'sicepat', 'name' => 'SiCepat Ekspres'],
            ['code' => 'pos', 'name' => 'POS Indonesia'],
            ['code' => 'anteraja', 'name' => 'AnterAja'],
        ];

        $courierRows = array_map(fn ($c) => [
            'code' => $c['code'],
            'name' => $c['name'],
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ], $couriers);

        DB::table('couriers')->upsert($courierRows, ['code'], ['name', 'is_active', 'updated_at']);

        $courierIds = DB::table('couriers')->pluck('id', 'code');

        $servicesMap = [
            'jne' => [
                ['code' => 'REG', 'name' => 'JNE Reguler', 'price' => 12000, 'etd' => '2-3 hari'],
                ['code' => 'YES', 'name' => 'JNE Yakin Esok Sampai', 'price' => 24000, 'etd' => '1 hari'],
                ['code' => 'OKE', 'name' => 'JNE Ongkos Kirim Ekonomis', 'price' => 9000, 'etd' => '3-5 hari'],
            ],
            'jnt' => [
                ['code' => 'EZ', 'name' => 'J&T Reguler EZ', 'price' => 11000, 'etd' => '2-3 hari'],
                ['code' => 'JSD', 'name' => 'J&T Super', 'price' => 22000, 'etd' => '1-2 hari'],
                ['code' => 'ECO', 'name' => 'J&T Economy', 'price' => 8500, 'etd' => '4-6 hari'],
            ],
            'sicepat' => [
                ['code' => 'REG', 'name' => 'SiCepat Reguler', 'price' => 11500, 'etd' => '2-3 hari'],
                ['code' => 'BEST', 'name' => 'SiCepat Besok Sampai Tujuan', 'price' => 21000, 'etd' => '1 hari'],
                ['code' => 'HALU', 'name' => 'SiCepat Harga Mulai Lima Ribu', 'price' => 8000, 'etd' => '3-5 hari'],
            ],
            'pos' => [
                ['code' => 'PKH', 'name' => 'POS Kilat Khusus', 'price' => 10000, 'etd' => '2-4 hari'],
                ['code' => 'EXP', 'name' => 'POS Express Next Day', 'price' => 23000, 'etd' => '1 hari'],
                ['code' => 'JMB', 'name' => 'POS Jumbo Ekonomi', 'price' => 7500, 'etd' => '4-7 hari'],
            ],
            'anteraja' => [
                ['code' => 'REG', 'name' => 'AnterAja Reguler', 'price' => 10500, 'etd' => '2-3 hari'],
                ['code' => 'ND', 'name' => 'AnterAja Next Day', 'price' => 20000, 'etd' => '1 hari'],
                ['code' => 'SD', 'name' => 'AnterAja Same Day', 'price' => 28000, 'etd' => '0-1 hari'],
            ],
        ];

        $serviceRows = [];
        foreach ($servicesMap as $courierCode => $items) {
            foreach ($items as $srv) {
                $serviceRows[] = [
                    'courier_id' => $courierIds[$courierCode],
                    'code' => $srv['code'],
                    'name' => $srv['name'],
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('courier_services')->upsert(
            $serviceRows,
            ['courier_id', 'code'],
            ['name', 'is_active', 'updated_at']
        );

        $allServices = DB::table('courier_services')
            ->join('couriers', 'couriers.id', '=', 'courier_services.courier_id')
            ->select('courier_services.id', 'couriers.code as courier_code', 'courier_services.code as service_code')
            ->get();

        $routePairs = [
            ['orig_prov' => 32, 'orig_city' => 3273, 'dest_prov' => 31, 'dest_city' => 3171, 'mult' => 1.0],
            ['orig_prov' => 33, 'orig_city' => 3372, 'dest_prov' => 35, 'dest_city' => 3578, 'mult' => 1.1],
        ];

        foreach ($allServices as $srv) {
            $meta = collect($servicesMap[$srv->courier_code])->firstWhere('code', $srv->service_code);
            foreach ($routePairs as $rp) {
                DB::table('shipping_rates')->updateOrInsert(
                    [
                        'courier_service_id' => $srv->id,
                        'origin_city_id' => $rp['orig_city'],
                        'destination_city_id' => $rp['dest_city'],
                        'is_default' => 0,
                    ],
                    [
                        'origin_province_id' => $rp['orig_prov'],
                        'destination_province_id' => $rp['dest_prov'],
                        'price_per_kg' => round($meta['price'] * $rp['mult'], 2),
                        'etd_days' => $meta['etd'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }

            // Tarif fallback default per layanan (total 15 * 2 + 15 = 45 baris >= 30)
            DB::table('shipping_rates')->updateOrInsert(
                [
                    'courier_service_id' => $srv->id,
                    'origin_city_id' => null,
                    'destination_city_id' => null,
                    'is_default' => 1,
                ],
                [
                    'origin_province_id' => null,
                    'destination_province_id' => null,
                    'price_per_kg' => $meta['price'] + 2000,
                    'etd_days' => $meta['etd'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}
