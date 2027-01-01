
import { test, expect } from '@playwright/test';

const sellerEmail = process.env.E2E_SELLER_EMAIL ?? 'seller1@tokokita.test';
const testPassword = process.env.E2E_PASSWORD ?? 'password123';

test.describe('Seller - Products and Stock', () => {
    test.beforeEach(async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(sellerEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();
        await expect(page).toHaveURL(/seller/);
    });

    test('seller dapat melihat daftar produk', async ({ page }) => {
        await page.goto('/seller/products');

        await expect(
            page.getByRole('heading', { name: 'Produk Saya' })
        ).toBeVisible();

        await expect(
            page.getByRole('link', { name: 'Tambah Produk' })
        ).toBeVisible();
    });

    test('seller dapat membuka halaman tambah produk', async ({ page }) => {
        await page.goto('/seller/products/create');

        await expect(
            page.getByLabel(/nama produk/i)
        ).toBeVisible();

        await expect(
            page.getByLabel(/kategori global/i)
        ).toBeVisible();

        await expect(
            page.getByLabel(/stok awal/i)
        ).toBeVisible();
    });

    test('seller dapat membuat, mencari, mengedit, menyesuaikan stok, dan menghapus produk', async ({ page }) => {
        const productName = `Produk E2E ${Date.now()}`;
        const updatedName = `${productName} Edit`;

        // Membuat produk
        await page.goto('/seller/products/create');

        await page.getByLabel(/nama produk/i).fill(productName);
        await page.locator('#category_id').selectOption({ index: 1 });
        await page.getByLabel(/berat \(gram\)/i).fill('500');
        await page.getByLabel(/harga normal/i).fill('25000');
        await page.getByLabel(/stok awal/i).fill('10');
        await page.getByLabel(/batas stok minimum/i).fill('2');
        await page.getByLabel(/deskripsi produk/i).fill('Produk khusus pengujian E2E.');

        await page.getByRole('button', { name: 'Simpan Produk' }).click();

await expect(page).toHaveURL(/seller\/products$/);

const productRow = page.getByRole('row').filter({
    hasText: productName
});

await expect(productRow).toBeVisible();

await productRow.getByRole('link', { name: 'Detail' }).click();

await expect(
    page.getByRole('heading', { name: `Detail Produk: ${productName}` })
).toBeVisible();

        // Mengedit produk
        await page.getByRole('link', { name: 'Edit Produk' }).click();

        await page.getByLabel(/nama produk/i).fill(updatedName);
        await page.getByLabel(/deskripsi produk/i).fill('Deskripsi produk setelah diedit.');

        await page.getByRole('button', { name: 'Simpan Perubahan' }).click();

        await expect(
            page.getByRole('heading', { name: `Detail Produk: ${updatedName}` })
        ).toBeVisible();

        // Menambah stok sebanyak 3 unit
        await page.locator('#type').selectOption('in');
        await page.locator('#quantity').fill('3');
        await page.locator('#notes').fill('Pengujian stok masuk E2E');

        await page.getByRole('button', { name: 'Simpan Stok' }).click();

        await expect(page.locator('body')).toContainText('13');
        await expect(page.locator('body')).toContainText('Pengujian stok masuk E2E');

        // Menghapus produk pengujian
        page.once('dialog', dialog => dialog.accept());

        await page.getByRole('button', { name: 'Hapus' }).click();

        await expect(page).toHaveURL(/seller\/products$/);

        await page.getByPlaceholder('Cari nama produk...').fill(updatedName);
        await page.getByRole('button', { name: 'Filter' }).click();

        await expect(page.locator('body')).toContainText(
            'Belum ada produk yang sesuai filter.'
        );
    });
});
