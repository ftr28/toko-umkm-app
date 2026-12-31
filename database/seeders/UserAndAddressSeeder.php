<?php

/**
 * Tujuan: Mengisi data dummy pengguna (Admin, Seller, Buyer) dan alamat pengiriman pembeli secara idempoten.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserAndAddressSeeder extends Seeder
{
    public function run(): void
    {
        $now = now()->format('Y-m-d H:i:s');
        $passwordHash = Hash::make('password123');

        $admins = [
            ['name' => 'Ahmad Fauzi', 'email' => 'admin1@tokokita.test', 'phone' => '081100000001'],
            ['name' => 'Ratna Dewi Kusuma', 'email' => 'admin2@tokokita.test', 'phone' => '081100000002'],
        ];

        $sellers = [
            ['name' => 'Budi Santoso', 'email' => 'seller1@tokokita.test', 'phone' => '081200000101'],
            ['name' => 'Siti Aminah', 'email' => 'seller2@tokokita.test', 'phone' => '081200000102'],
            ['name' => 'Hendra Wijaya', 'email' => 'seller3@tokokita.test', 'phone' => '081200000103'],
            ['name' => 'Rini Astuti', 'email' => 'seller4@tokokita.test', 'phone' => '081200000104'],
            ['name' => 'Lalu Muhammad', 'email' => 'seller5@tokokita.test', 'phone' => '081200000105'],
            ['name' => 'Nurul Hidayah', 'email' => 'seller6@tokokita.test', 'phone' => '081200000106'],
            ['name' => 'Dian Anggraini', 'email' => 'seller7@tokokita.test', 'phone' => '081200000107'],
            ['name' => 'Agus Salim', 'email' => 'seller8@tokokita.test', 'phone' => '081200000108'],
        ];

        $buyerNames = [
            'Rizky Pratama', 'Putri Maharani', 'Dimas Saputra', 'Fitriani Rahma',
            'Bagus Kurniawan', 'Nadia Kartika', 'Fajar Nugroho', 'Maya Puspitasari',
            'Ilham Ramadhan', 'Intan Permata', 'Galih Pradipta', 'Yuniarti Safitri',
            'Reza Mahendra', 'Aulia Zahra', 'Taufik Hidayat', 'Lestari Wulandari',
            'Andi Firmansyah', 'Citra Melati', 'Yoga Setiawan', 'Salsa Nabila',
        ];

        $userRows = [];
        foreach ($admins as $a) {
            $userRows[] = [
                'name' => $a['name'],
                'email' => $a['email'],
                'password' => $passwordHash,
                'phone' => $a['phone'],
                'role' => 'admin',
                'avatar' => null,
                'is_active' => 1,
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach ($sellers as $s) {
            $userRows[] = [
                'name' => $s['name'],
                'email' => $s['email'],
                'password' => $passwordHash,
                'phone' => $s['phone'],
                'role' => 'seller',
                'avatar' => null,
                'is_active' => 1,
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        foreach ($buyerNames as $idx => $name) {
            $num = $idx + 1;
            $userRows[] = [
                'name' => $name,
                'email' => "buyer{$num}@tokokita.test",
                'password' => $passwordHash,
                'phone' => sprintf('08130000%04d', $num),
                'role' => 'buyer',
                'avatar' => null,
                'is_active' => 1,
                'email_verified_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('users')->upsert(
            $userRows,
            ['email'],
            ['name', 'phone', 'role', 'is_active', 'updated_at']
        );

        $buyerIds = DB::table('users')
            ->where('role', 'buyer')
            ->orderBy('email')
            ->pluck('id', 'email');

        $cities = [
            ['province_id' => 32, 'city_id' => 3273, 'district' => 'Coblong', 'postal' => '40132', 'street' => 'Jl. Dago Asri No.'],
            ['province_id' => 31, 'city_id' => 3171, 'district' => 'Menteng', 'postal' => '10310', 'street' => 'Jl. Cut Meutia No.'],
            ['province_id' => 35, 'city_id' => 3578, 'district' => 'Gubeng', 'postal' => '60281', 'street' => 'Jl. Airlangga No.'],
            ['province_id' => 34, 'city_id' => 3471, 'district' => 'Gondokusuman', 'postal' => '55224', 'street' => 'Jl. Kaliurang KM 4 No.'],
            ['province_id' => 33, 'city_id' => 3372, 'district' => 'Laweyan', 'postal' => '57148', 'street' => 'Jl. Slamet Riyadi No.'],
        ];

        $buyers = DB::table('users')->where('role', 'buyer')->orderBy('id')->get();
        foreach ($buyers as $i => $buyer) {
            $c = $cities[$i % count($cities)];
            // Alamat utama setiap pembeli (20 alamat)
            DB::table('user_addresses')->updateOrInsert(
                ['user_id' => $buyer->id, 'label' => 'Rumah'],
                [
                    'recipient_name' => $buyer->name,
                    'phone' => $buyer->phone,
                    'province_id' => $c['province_id'],
                    'city_id' => $c['city_id'],
                    'district' => $c['district'],
                    'postal_code' => $c['postal'],
                    'address_detail' => $c['street'] . ' ' . ($i + 10) . ', RT 02/RW 05',
                    'is_default' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );

            // Alamat kedua untuk 5 pembeli pertama (total 25 alamat)
            if ($i < 5) {
                $c2 = $cities[($i + 1) % count($cities)];
                DB::table('user_addresses')->updateOrInsert(
                    ['user_id' => $buyer->id, 'label' => 'Kantor'],
                    [
                        'recipient_name' => $buyer->name,
                        'phone' => $buyer->phone,
                        'province_id' => $c2['province_id'],
                        'city_id' => $c2['city_id'],
                        'district' => $c2['district'],
                        'postal_code' => $c2['postal'],
                        'address_detail' => $c2['street'] . ' ' . ($i + 55) . ', Gedung Niaga Lt. 2',
                        'is_default' => 0,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }
    }
}
