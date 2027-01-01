import { test, expect, Page } from '@playwright/test';

const adminEmail = process.env.E2E_ADMIN_EMAIL ?? 'admin1@tokokita.test';
const sellerEmail = process.env.E2E_SELLER_EMAIL ?? 'seller1@tokokita.test';
const buyerEmail = process.env.E2E_BUYER_EMAIL ?? 'buyer1@tokokita.test';
const testPassword = process.env.E2E_PASSWORD ?? '';

async function loginAs(page: Page, email: string) {
    await page.goto('/login');
    await page.getByLabel(/email/i).fill(email);
    await page.getByLabel(/password/i).fill(testPassword);
    await page.getByRole('button', { name: /log in|masuk/i }).click();
}

test.describe('Dashboard & Role Isolation E2E', () => {
    test('admin dapat membuka dashboard admin dan diblokir dari dashboard lain', async ({ page }) => {
        await loginAs(page, adminEmail);
        await expect(page).toHaveURL(/\/admin\/dashboard$/);
        await expect(page.getByText('Dashboard Admin')).toBeVisible();
        await expect(page.getByText('Total Pengguna')).toBeVisible();

        const sellerRes = await page.goto('/seller/dashboard');
        expect(sellerRes?.status()).toBe(403);

        const buyerRes = await page.goto('/buyer/dashboard');
        expect(buyerRes?.status()).toBe(403);
    });

    test('seller dapat membuka dashboard seller dan diblokir dari dashboard lain', async ({ page }) => {
        await loginAs(page, sellerEmail);
        await expect(page).toHaveURL(/\/seller\/dashboard$/);
        await expect(page.getByText('Dashboard Seller')).toBeVisible();
        await expect(page.getByText('Total Produk')).toBeVisible();

        const adminRes = await page.goto('/admin/dashboard');
        expect(adminRes?.status()).toBe(403);

        const buyerRes = await page.goto('/buyer/dashboard');
        expect(buyerRes?.status()).toBe(403);
    });

    test('buyer dapat membuka dashboard buyer dan diblokir dari dashboard lain', async ({ page }) => {
        await loginAs(page, buyerEmail);
        await expect(page).toHaveURL(/\/buyer\/dashboard$/);
        await expect(page.getByText('Dashboard Buyer')).toBeVisible();
        await expect(page.getByText('Total Pesanan')).toBeVisible();

        const adminRes = await page.goto('/admin/dashboard');
        expect(adminRes?.status()).toBe(403);

        const sellerRes = await page.goto('/seller/dashboard');
        expect(sellerRes?.status()).toBe(403);
    });
});
