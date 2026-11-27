import { expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, PASSWORD, seedData, test } from './support/a11y';

test.describe('public screens', () => {
    test('login, with and without errors', async ({ page }) => {
        await page.goto('/login');
        await expect(page.locator('html')).toHaveAttribute('lang', 'eu');
        await expectNoSeriousA11yViolations(page, 'login');

        await page.locator('#f-email').fill('nobody@dual.test');
        await page.locator('#f-password').fill('wrong-password-123');
        await page.locator('#f-password').press('Enter');
        await expect(page.locator('[role=alert]').first()).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'login with errors');

        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'login 320px');
    });

    test('forgot password and legal notice', async ({ page }) => {
        await page.goto('/forgot-password');
        await expectNoSeriousA11yViolations(page, 'forgot password');
        await page.goto('/legal');
        await expectNoSeriousA11yViolations(page, 'legal');
    });

    test('student activates the invitation and lands on their start page (RF-AUT-04)', async ({ page }) => {
        const { url } = seedData();
        await page.goto(url);
        await expectNoSeriousA11yViolations(page, 'invitation activation');

        await page.locator('#f-password').fill(PASSWORD);
        await page.locator('#f-password_confirmation').fill(PASSWORD);
        await page.locator('#f-password').press('Enter');
        await expect(page).toHaveURL(/\/login$/);
        await expectNoSeriousA11yViolations(page, 'login after activation');

        await page.locator('#f-email').fill(seedData().email);
        await page.locator('#f-password').fill(PASSWORD);
        await page.locator('#f-password').press('Enter');
        await expect(page.locator('[data-dashboard="student"]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'new student start page');

        // The link is single-use: back to the login with an error.
        await page.context().clearCookies();
        await page.goto(url);
        await expect(page.locator('#f-password_confirmation')).toHaveCount(0);
    });
});
