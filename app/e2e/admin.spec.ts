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
        ['/admin/imports', 'imports history'],
        ['/admin/imports/new/placements', 'placements import upload'],
        ['/admin/imports/new/calendar', 'calendar import upload'],
        ['/admin/catalog', 'catalogue'],
        ['/admin/catalog/import', 'catalogue import'],
        ['/dev/styleguide', 'styleguide'],
        ['/dev/csp-spike', 'CSP spike'],
    ]) {
        test(`${label} screen`, async ({ page }) => {
            const response = await page.goto(path);
            expect(response?.status()).toBe(200);
            await expectNoSeriousA11yViolations(page, label);
        });
    }

    test('drill-down screens: catalogue cycle and tutor cycles', async ({ page }) => {
        await page.goto('/admin/catalog');
        await page.locator('main a[href*="/admin/catalog/"]:not([href$="/import"])').first().click();
        await expect(page).toHaveURL(/\/admin\/catalog\/\d+$/);
        await expectNoSeriousA11yViolations(page, 'catalogue cycle');

        await page.goto('/admin/tutors');
        await page.locator('main a[href*="/cycles"]').first().click();
        await expect(page).toHaveURL(/\/admin\/tutors\/\d+\/cycles$/);
        await expectNoSeriousA11yViolations(page, 'tutor cycles');
    });

    test('uploads the sample .xlsm and reviews the import preview (§12.3 #1)', async ({ page }) => {
        await page.goto('/admin/imports/new/placements');
        await page.locator('#import-file').setInputFiles('tests/Fixtures/datosAlumnos-motza.xlsm');
        await page.waitForLoadState('networkidle');
        await page.locator('main form button[type=submit]').click();
        await expect(page).toHaveURL(/\/admin\/imports\/\d+$/, { timeout: 30_000 });
        await page.waitForLoadState('networkidle');
        await expectNoSeriousA11yViolations(page, 'import preview');
    });

    test('keyboard only: a confirm dialog returns the focus to its opener', async ({ page }) => {
        await page.goto('/dev/csp-spike');
        const opener = page.getByTestId('open-dialog');
        await opener.focus();
        await page.keyboard.press('Enter');
        const dialog = page.locator('dialog#spike-dialog');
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
