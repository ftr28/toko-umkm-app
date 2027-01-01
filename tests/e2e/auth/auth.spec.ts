
import { test, expect } from '@playwright/test';

const adminEmail = process.env.E2E_ADMIN_EMAIL ?? 'admin1@tokokita.test';
const sellerEmail = process.env.E2E_SELLER_EMAIL ?? 'seller1@tokokita.test';
const buyerEmail = process.env.E2E_BUYER_EMAIL ?? 'buyer1@tokokita.test';
const testPassword = process.env.E2E_PASSWORD ?? '';

test.describe('Authentication E2E', () => {
    test('guest diarahkan ke login dari dashboard yang dilindungi', async ({ page }) => {
        for (const path of ['/dashboard', '/admin/dashboard', '/seller/dashboard', '/buyer/dashboard']) {
            await page.goto(path);
            await expect(page).toHaveURL(/\/login$/);
        }
    });

    test('login dengan password salah ditolak', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(buyerEmail);
        await page.getByLabel(/password/i).fill('wrong-password-e2e');
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/\/login$/);
        await expect(page.locator('form')).toBeVisible();
    });

    test('login admin berhasil dan diarahkan ke admin dashboard', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(adminEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/\/admin\/dashboard$/);
        await expect(page.getByText('Dashboard Admin')).toBeVisible();
    });

    test('login seller berhasil dan diarahkan ke seller dashboard', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(sellerEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/\/seller\/dashboard$/);
        await expect(page.getByText('Dashboard Seller')).toBeVisible();
    });

    test('login buyer berhasil dan dapat logout', async ({ page }) => {
        await page.goto('/login');
        await page.getByLabel(/email/i).fill(buyerEmail);
        await page.getByLabel(/password/i).fill(testPassword);
        await page.getByRole('button', { name: /log in|masuk/i }).click();

        await expect(page).toHaveURL(/\/buyer\/dashboard$/);

        // Buka dropdown pengguna
        await page.locator('nav').getByRole('button').click();

        // Klik logout
        await page.getByRole('link', { name: /log out/i }).click();

        // Pastikan logout berhasil
        await expect(page).toHaveURL(/\/$/);
    });
});