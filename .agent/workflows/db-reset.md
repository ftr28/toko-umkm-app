# Workflow: Database Reset Development TokoKita

**File:** `.agent/workflows/db-reset.md`  
**Tujuan:** Prosedur aman untuk mereset, memigrasi ulang, mengisi data dummy (seeding), dan memvalidasi database development `tokokita_db`.

> [!CAUTION]
> **PERINGATAN TINDAKAN DESTRUKTIF:** Prosedur reset (`migrate:fresh`) akan **menghapus seluruh tabel dan data** di dalam database target. **Jangan pernah** menjalankan workflow ini pada database produksi atau sebelum memastikan target `DB_DATABASE` adalah `tokokita_db` (development/testing).

---

## Langkah 1 — Pemeriksaan Environment
Pastikan PHP, Composer, `artisan`, dan `.env` tersedia pada root workspace `d:\laragon\www\toko-umkm-app`:
```powershell
php -v
php artisan --version
```

## Langkah 2 — Pemeriksaan Koneksi Database & Target
Periksa konfigurasi database aktif tanpa mencetak password/rahasia:
```powershell
php artisan tinker --execute="dump(config('database.default'), config('database.connections.mysql.host'), config('database.connections.mysql.port'), config('database.connections.mysql.database'));"
```
Pastikan output database adalah **`tokokita_db`** dan `APP_ENV` adalah `local` atau `testing`.

## Langkah 3 — Konfirmasi Database Development/Testing
Verifikasi bahwa tidak ada data penting pengguna nyata di dalam `tokokita_db`:
```powershell
D:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root -e "SELECT DATABASE(); SHOW TABLES FROM tokokita_db;"
```

## Langkah 4 — Backup Database Sebelum Reset (Opsional / Jika Diperlukan)
Jika ada data pengujian yang ingin disimpan sebelum reset, lakukan dump terlebih dahulu ke folder `storage/app/backups/`:
```powershell
D:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe -h 127.0.0.1 -P 3306 -u root tokokita_db > storage/app/backups/tokokita_db_backup.sql
```

## Langkah 5 — Peringatan Sebelum Tindakan Destruktif
Konfirmasi ulang bahwa:
- Target `APP_ENV=local` (bukan `production`).
- Target `DB_DATABASE=tokokita_db`.
- Pengguna menyetujui penghapusan seluruh data lama pada `tokokita_db`.

## Langkah 6 — Pemeriksaan Daftar & Sintaks Migration
Periksa status migration saat ini dan validasi sintaks PHP seluruh file di `database/migrations/`:
```powershell
php artisan migrate:status
Get-ChildItem database/migrations/*.php | ForEach-Object { php -l $_.FullName }
```

## Langkah 7 & 8 — Reset Database dan Migration Ulang
Jalankan penghapusan seluruh tabel dan jalankan ulang seluruh 30 migration dari awal:
```powershell
php artisan migrate:fresh --force
```
*(Alternatif sekali jalan dengan seeder: `php artisan migrate:fresh --seed` hanya setelah memastikan konfirmasi lingkungan development.)*

## Langkah 9 — Menjalankan Seeder Ulang
Jalankan `DatabaseSeeder` untuk mengisi data realistis UMKM TokoKita:
```powershell
php artisan db:seed
```
Untuk memverifikasi idempotensi seeder, jalankan sekali lagi:
```powershell
php artisan db:seed
```

## Langkah 10–13 — Validasi Hasil (Jumlah Tabel, Jumlah Data, & Foreign Key)
Jalankan skrip validasi SQL pada [validasi-database.sql](file:///d:/laragon/www/toko-umkm-app/docs/database/validasi-database.sql):
```powershell
Get-Content docs/database/validasi-database.sql | D:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysql.exe -h 127.0.0.1 -P 3306 -u root tokokita_db
```
Verifikasi:
- **Jumlah tabel:** `31` tabel (`30` tabel domain/summary TokoKita + `1` tabel sistem `migrations`).
- **Jumlah data:** Memenuhi target dummy (`users >= 30`, `stores >= 8`, `products >= 50`, `orders >= 50`, `order_items >= 100`, dst.).
- **Foreign Key & Orphan Data:** Seluruh query pengecekan orphan FK dan konsistensi transaksi bernilai `0` error/selisih.

## Langkah 14 — Penanganan Error
- **Error `SQLSTATE[HY000] [1049] Unknown database 'tokokita_db'`:** Buat database terlebih dahulu dengan charset `utf8mb4` dan collation `utf8mb4_unicode_ci`.
- **Error Foreign Key saat migration (`errno: 150` / `Cannot add foreign key constraint`):** Periksa urutan timestamp file migration di `database/migrations/` dan pastikan tipe PK/FK sama-sama `BIGINT UNSIGNED`.
- **Error Duplicate Entry saat seeder dijalankan ulang:** Periksa penggunaan `upsert()` / `updateOrInsert()` dan pastikan kolom unique key sudah sesuai.

## Langkah 15 — Ringkasan Hasil Akhir
Catat hasil eksekusi ke dalam log/laporan pengujian: status `migrate:fresh`, status `db:seed` (run 1 & run 2), jumlah tabel terpasang, dan hasil query `docs/database/validasi-database.sql`.
