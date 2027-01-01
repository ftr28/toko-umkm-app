import { test, expect } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const buyerEmail = process.env.E2E_BUYER_EMAIL ?? 'buyer1@tokokita.test';
const sellerEmail = process.env.E2E_SELLER_EMAIL ?? 'seller1@tokokita.test';
const testPassword = process.env.E2E_PASSWORD ?? 'password123';

const orderId = 1765;
const outputDir = path.join(process.cwd(), 'docs/testing/pdf-output');

async function login(page: any, email: string) {
    await page.goto('/login');
    await page.getByLabel(/email/i).fill(email);
    await page.getByLabel(/password/i).fill(testPassword);
    await page.getByRole('button', { name: /log in|masuk/i }).click();
}

test.describe('PDF Reports - Invoice and Surat Jalan', () => {
    test.beforeAll(() => {
        fs.mkdirSync(outputDir, { recursive: true });
    });

    test('Buyer can download Invoice PDF', async ({ page }) => {
        await login(page, buyerEmail);

        const downloadPromise = page.waitForEvent('download');
        await page.evaluate((url) => {
    window.location.href = url;
}, `/buyer/orders/${orderId}/invoice`);

        const download = await downloadPromise;
        const filename = download.suggestedFilename();

        expect(filename).toMatch(/^Invoice-.*\.pdf$/i);

        const filePath = path.join(outputDir, filename);
        await download.saveAs(filePath);

        expect(fs.existsSync(filePath)).toBeTruthy();

        const content = fs.readFileSync(filePath);
        expect(content.subarray(0, 5).toString()).toBe('%PDF-');
    });

    test('Seller can download Surat Jalan PDF', async ({ page }) => {
        await login(page, sellerEmail);

        const downloadPromise = page.waitForEvent('download');
        await page.evaluate((url) => {
    window.location.href = url;
}, `/seller/orders/${orderId}/delivery-note`);

        const download = await downloadPromise;
        const filename = download.suggestedFilename();

        expect(filename).toMatch(/^Surat-Jalan-.*\.pdf$/i);

        const filePath = path.join(outputDir, filename);
        await download.saveAs(filePath);

        expect(fs.existsSync(filePath)).toBeTruthy();

        const content = fs.readFileSync(filePath);
        expect(content.subarray(0, 5).toString()).toBe('%PDF-');
    });
});