<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = config('database.default');
        $database = config("database.connections.{$connection}.database");

        if ($database !== 'tokokita_test') {
            throw new RuntimeException(
                "PENGAMAN TESTING: Database aktif adalah '{$database}', bukan 'tokokita_test'. Pengujian dihentikan untuk melindungi database utama."
            );
        }

        // Pastikan koneksi aktual juga mengarah ke tokokita_test
        if (DB::connection()->getDatabaseName() !== 'tokokita_test') {
            throw new RuntimeException(
                "PENGAMAN TESTING: Koneksi DB aktual bukan 'tokokita_test'. Pengujian dihentikan."
            );
        }

        // Pastikan fixture pengujian tersedia pada tokokita_test jika belum ada
        // (misalnya setelah test Breeze menjalankan RefreshDatabase).
        if (
            in_array(\Illuminate\Foundation\Testing\DatabaseTransactions::class, class_uses_recursive(static::class), true)
            && ! \App\Models\User::where('email', 'admin1@tokokita.test')->exists()
        ) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }
    }
}
