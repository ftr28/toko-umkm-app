import { test, expect } from '@playwright/test';

test('halaman login menampilkan form email, password, dan tombol masuk', async ({ page }) => {
    await page.goto('/login');

    await expect(page).toHaveURL(/\/login$/);
    await expect(page.getByLabel(/email/i)).toBeVisible();
    await expect(page.getByLabel(/password/i)).toBeVisible();
    await expect(page.getByRole('button', { name: /log in|masuk/i })).toBeVisible();
});
