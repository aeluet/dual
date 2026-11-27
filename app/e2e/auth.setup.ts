import { expect, test as setup, type Page } from '@playwright/test';
import { authFile, PASSWORD } from './support/a11y';
import { totp } from './support/totp';

/** Logs every role in once (login is throttled to 5/min, TOTP codes are single-use). */
async function login(page: Page, email: string): Promise<void> {
    await page.goto('/login');
    await page.locator('#f-email').fill(email);
    await page.locator('#f-password').fill(PASSWORD);
    await page.locator('#f-password').press('Enter');
}

setup('tutor', async ({ page }) => {
    await login(page, 'tutor1@dual.test');
    await expect(page.locator('[data-dashboard="tutor"]')).toBeVisible();
    await page.context().storageState({ path: authFile('tutor') });
});

setup('student', async ({ page }) => {
    await login(page, 'ikaslea@dual.test');
    await expect(page.locator('[data-dashboard="student"]')).toBeVisible();
    await page.context().storageState({ path: authFile('student') });
});

setup('admin with TOTP (SEC-09)', async ({ page }) => {
    await login(page, 'admin@dual.test');
    await expect(page).toHaveURL(/two-factor-challenge/);
    await page.locator('#f-code').fill(totp());
    await page.locator('#f-code').press('Enter');
    await expect(page.locator('[data-dashboard="admin"]')).toBeVisible();
    await page.context().storageState({ path: authFile('admin') });
});

setup('admin without 2FA is sent to the set-up page', async ({ page }) => {
    await login(page, 'admin2@dual.test');
    await expect(page).toHaveURL(/two-factor$/);
    await page.context().storageState({ path: authFile('admin2') });
});
