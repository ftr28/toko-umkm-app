<?php

/**
 * Tujuan: Orkestrator utama DatabaseSeeder untuk menjalankan seluruh seeder TokoKita sesuai urutan dependensi tabel.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserAndAddressSeeder::class,
            MasterDataSeeder::class,
            StoreAndCatalogSeeder::class,
            CartSeeder::class,
            OrderAndFulfillmentSeeder::class,
            ReportingSummarySeeder::class,
        ]);
    }
}
