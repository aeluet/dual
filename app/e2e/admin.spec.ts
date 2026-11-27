import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, test } from './support/a11y';

test.describe('admin', () => {
    test.use({ storageState: authFile('admin') });

    test('start page (RF-DSH-03)', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('[data-dashboard="admin"]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'admin home');
        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'admin home 320px');
    });

    test('placements list and file without tutoring tabs (C-10)', async ({ page }) => {
        await page.goto('/placements');
        await expectNoSeriousA11yViolations(page, 'admin placements list');

        const { leire } = seedData();
        await page.goto(`/placements/${leire}`);
        await expect(page.locator('#placement-tab-follow_ups')).toHaveCount(0);
        await expectNoSeriousA11yViolations(page, 'admin file · data');
        for (const tab of ['documents', 'history']) {
            await page.locator(`#placement-tab-${tab}`).click();
            await expect(page.locator(`#placement-panel-${tab}`)).toBeVisible();
            await expectNoSeriousA11yViolations(page, `admin file · ${tab}`);
        }
    });

    for (const [path, label] of [
        ['/admin/placements/create', 'manual placement'],
        ['/admin/tutors', 'tutors'],
        ['/admin/tutors/assign', 'tutor assignment'],
        ['/admin/users', 'staff users'],
        ['/admin/tasks', 'admin pending lists'],
        ['/dev/styleguide', 'styleguide'],
        ['/dev/csp-spike', 'CSP spike'],
    ]) {
        test(`${label} screen`, async ({ page }) => {
            const response = await page.goto(path);
            expect(response?.status()).toBe(200);
            await expectNoSeriousA11yViolations(page, label);
        });
    }

    test('keyboard only: a confirm dialog on the styleguide returns the focus', async ({ page }) => {
        await page.goto('/dev/styleguide');
        const opener = page.locator('[data-dialog-open]').first();
        await opener.focus();
        await page.keyboard.press('Enter');
        const id = await opener.getAttribute('data-dialog-open');
        const dialog = page.locator(`dialog#${id}`);
        await expect(dialog).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(opener).toBeFocused();
    });
});

test.describe('admin without 2FA', () => {
    test.use({ storageState: authFile('admin2') });

    test('is held on the 2FA set-up page (SEC-09)', async ({ page }) => {
        await page.goto('/');
        await expect(page).toHaveURL(/two-factor$/);
        await expectNoSeriousA11yViolations(page, '2FA set-up');
    });
});
