
import { test, expect } from '@playwright/test';

const adminEmail = process.env.E2E_ADMIN_EMAIL!;
const sellerEmail = process.env.E2E_SELLER_EMAIL!;
const testPassword = process.env.E2E_PASSWORD!;

test.describe('Admin - Categories & Stores', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(adminEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/admin/);
    });

    test('admin dapat melihat daftar kategori', async ({ page }) => {
        await page.goto('/admin/categories');

        await expect(
            page.getByRole('heading', {
                name: 'Manajemen Kategori Global'
            })
        ).toBeVisible();

        await expect(
            page.getByRole('button', { name: 'Filter' })
        ).toBeVisible();
    });

    test('admin dapat mencari kategori', async ({ page }) => {
        await page.goto('/admin/categories');

        await page.locator('input[name="search"]').fill('Makanan');
        await page.getByRole('button', { name: 'Filter' }).click();

        await expect(page.getByText('Makanan & Camilan')).toBeVisible();
    });

    test('admin dapat menambah, mengedit, dan menghapus kategori E2E', async ({ page }) => {
        const categoryName = `Kategori E2E ${Date.now()}`;
        const updatedName = `${categoryName} Edit`;

        await page.goto('/admin/categories/create');

        await page.locator('input[name="name"]').fill(categoryName);

        await page.getByRole('button', { name: 'Simpan' }).click();

        await expect(page.getByText(categoryName)).toBeVisible();

        const row = page.getByRole('row').filter({ hasText: categoryName });

        await row.getByRole('link', { name: 'Edit' }).click();

        await page.locator('input[name="name"]').fill(updatedName);

        await page.getByRole('button', { name: 'Simpan' }).click();

        await expect(page.getByText(updatedName)).toBeVisible();

        const updatedRow = page.getByRole('row').filter({ hasText: updatedName });

        page.once('dialog', dialog => dialog.accept());
        await updatedRow.getByRole('button', { name: 'Hapus' }).click();

        await expect(page.getByText(updatedName)).toHaveCount(0);
    });

    test('admin dapat melihat daftar toko', async ({ page }) => {
        await page.goto('/admin/stores');

        await expect(
            page.getByRole('heading', {
                name: 'Manajemen Toko UMKM'
            })
        ).toBeVisible();

        await expect(page.locator('select[name="status"]')).toBeVisible();
    });

    test('admin dapat membuka detail toko', async ({ page }) => {
        await page.goto('/admin/stores');

        await page.getByRole('link', { name: /detail \/ verifikasi/i }).first().click();

        await expect(
            page.getByRole('heading', { name: /detail toko:/i })
        ).toBeVisible();

        await expect(
            page.getByRole('button', { name: 'Simpan Status' })
        ).toBeVisible();
    });
});

test.describe('Seller - Store Profile', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(sellerEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/seller/);
    });

    test('seller dapat melihat profil toko', async ({ page }) => {
        await page.goto('/seller/store');

        await expect(
            page.getByRole('heading', { name: 'Profil Toko Saya' })
        ).toBeVisible();

        await expect(
            page.getByRole('heading', { name: 'Keripik Nusantara Jaya' })
        ).toBeVisible();
    });

    test('seller dapat membuka halaman edit toko', async ({ page }) => {
        await page.goto('/seller/store');

        await page.getByRole('link', { name: 'Edit Toko' }).click();

        await expect(page).toHaveURL(/seller\/store\/.*\/edit/);
    });
});