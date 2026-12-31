---
name: laravel-e2e-testing
description: Panduan standar pengujian End-to-End (E2E) aplikasi Laravel 10 TokoKita menggunakan Playwright TypeScript, Page Object Model, fixture role, dan isolasi database testing.
---

# Skill: Laravel E2E Testing (Playwright TypeScript) — TokoKita

## A. Tujuan
Menjamin pengujian End-to-End (E2E) aplikasi Laravel TokoKita melalui browser Chromium berjalan konsisten, aman, dapat diulang, dan menghasilkan bukti dokumentasi (screenshot, video, trace, HTML report).

## B. Struktur Folder & Konvensi File
Gunakan `tests/e2e/` dengan pemisahan folder:
- `auth/` — `auth.spec.ts`, `login-page.spec.ts`
- `dashboard/` — `dashboard.spec.ts`
- `products/` — `products.spec.ts`
- `orders/` — `orders.spec.ts`
- `payments/` — `payments.spec.ts`
- `users/` — `users.spec.ts`
- `fixtures/` — helper autentikasi & data testing
- `helpers/` — utilitas bersama
- `pages/` — Page Object Model (`LoginPage`, `DashboardPage`, `ProductPage`, `OrderPage`, `PaymentPage`, `UserPage`)

## C. Role Pengguna & Kredensial
Sediakan fixture login untuk `admin`, `seller`, dan `buyer` melalui environment variable (mis. `E2E_ADMIN_EMAIL`, `E2E_ADMIN_PASSWORD`, dst.).
- **Jangan** hardcode password asli di source code atau file test.
- **Jangan** menyimpan `storageState.json` atau sesi login ke Git.

## D. Page Object & Prioritas Locator
Gunakan locator yang stabil dengan urutan prioritas:
1. `page.getByRole()`
2. `page.getByLabel()`
3. `page.getByText()` yang spesifik
4. `page.getByTestId()` jika diperlukan

Hindari selector CSS panjang atau selector berbasis posisi DOM.

## E. Assertion & Auto-Wait
Gunakan assertion resmi Playwright:
- `toBeVisible()`, `toHaveURL()`, `toHaveText()`, `toContainText()`, `toHaveValue()`, `toBeEnabled()`, `toBeDisabled()`
- Hindari `page.waitForTimeout()` sebagai solusi utama; manfaatkan auto-wait bawaan Playwright.

## F. Pengujian Autentikasi
- Login berhasil & gagal.
- Logout.
- Redirect sesuai role (`admin.dashboard`, `seller.dashboard`, `buyer.dashboard`).
- Penolakan akses lintas role (`403`) dan redirect guest ke `/login`.
- Validasi input form login.

## G. Pengujian CRUD & Berdasarkan Role Aktual (75 Route)
- **Admin:** Dashboard, Kategori Global (`admin.categories.*`), Toko UMKM (`admin.stores.*`), Pembayaran (`admin.payments.*`), Manajemen Pengguna (`admin.users.*`).
- **Seller:** Dashboard, Toko Saya (`seller.store.*`), Etalase Toko (`seller.store-categories.*`), Produk & Stok (`seller.products.*`), Pesanan (`seller.orders.*`).
- **Buyer:** Dashboard, Pesanan Saya (`buyer.orders.*`), Pembayaran Saya (`buyer.payments.*`).

Uji daftar, pencarian/filter, pagination, tambah, detail, edit, hapus/nonaktifkan (bila tersedia), validasi error, flash message, dan empty state. **Jangan** menguji operasi yang tidak memiliki route.

## H. Keamanan Database E2E
> **PENTING:** `php artisan serve` tidak otomatis membaca `phpunit.xml`.
- **Jangan** menjalankan skenario tambah/edit/hapus terhadap `tokokita_db`.
- Pastikan server Laravel yang melayani E2E terhubung ke database testing terisolasi (`tokokita_test`) sebelum melakukan operasi tulis.
- **Jangan** menjalankan `migrate:fresh`, `db:wipe`, atau mengubah `.env` utama.
- Jika isolasi database browser belum siap, jalankan **hanya** pengujian read-only.

## I. Data & Cleanup
- Gunakan data unik per skenario (`uniqid`/timestamp) agar tidak bentrok dengan unique constraint.
- Jangan bergantung pada urutan eksekusi test.
- Lakukan cleanup hanya pada database testing.

## J. Screenshot, Video, Trace & HTML Report
Konfigurasi default di `playwright.config.ts`:
- `trace: 'on'`
- `screenshot: 'only-on-failure'`
- `video: 'on'`
- Report HTML: `docs/testing/playwright-report/`
- Artefak hasil: `docs/testing/test-results/`

Folder output telah diabaikan pada `.gitignore`.

## K. Perintah Menjalankan Test
```powershell
npx playwright test
npx playwright test --project=chromium
npx playwright show-report docs/testing/playwright-report
```

## L. Debugging & Laporan Pengujian
Saat gagal: periksa server Laravel (`baseURL`), koneksi database testing, route/role, locator, lalu buka trace/screenshot/video di `docs/testing/`. Jangan langsung mengubah backend bila masalah hanya pada locator atau UI.

Setiap laporan pengujian wajib mencantumkan: modul, role, skenario, jumlah test (`passed`/`failed`/`skipped`), durasi, lokasi screenshot/video/trace/HTML report, database yang digunakan, kendala, dan daftar file yang diubah.
