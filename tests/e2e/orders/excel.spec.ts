import { test, expect } from '@playwright/test';

test('seller dapat mengunduh rekap penjualan Excel', async ({ page }) => {
    const sellerEmail =
        process.env.E2E_SELLER_EMAIL ?? 'seller1@tokokita.test';

    const testPassword =
        process.env.E2E_PASSWORD ?? 'password123';

    await page.goto('/login');

    await page.getByLabel(/email/i).fill(sellerEmail);
    await page.getByLabel(/password/i).fill(testPassword);

    await page.getByRole('button', {
        name: /log in|masuk/i,
    }).click();

    await expect(page).toHaveURL(/seller/);

    await page.goto('/seller/orders');

    const downloadPromise = page.waitForEvent('download');

    await page.getByRole('link', {
        name: /export excel/i,
    }).click();

    const download = await downloadPromise;

    expect(download.suggestedFilename()).toMatch(
        /^Rekap-Penjualan-\d{4}-\d{2}-\d{2}\.xlsx$/
    );

    await download.saveAs(
        'docs/testing/spreadsheet-output/' +
        download.suggestedFilename()
    );
});
