import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, settle, test } from './support/a11y';

/** E16 (ADR-0021): exports screen (admin) and notification preferences (tutor), with axe and at 320 px. */
test.describe('admin · exports', () => {
    test.use({ storageState: authFile('admin') });

    test('requests a tutor workload export and gets a download link', async ({ page }) => {
        await page.goto('/admin/exports');
        await expect(page.locator('h1')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'exports screen');

        // The e2e server runs the queue synchronously: the export is ready at once.
        await page.locator('[data-export-kind="tutor_workload"]').click();
        await settle(page);
        const download = page.locator('[data-exports-list] a[href*="/admin/exports/"]').first();
        await expect(download).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'exports screen with an export');

        const [file] = await Promise.all([page.waitForEvent('download'), download.click()]);
        expect(file.suggestedFilename()).toMatch(/^tutoreen-karga-\d{8}-\d{6}\.xlsx$/);

        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'exports screen 320px');
    });
});

test.describe('tutor · notification preferences', () => {
    test.use({ storageState: authFile('tutor') });

    test('opts out of the weekly digest and back in', async ({ page }) => {
        await page.goto('/tutor/tasks');
        await page.locator('[data-digest-link]').click();
        await expect(page).toHaveURL(/\/tutor\/notifications$/);
        const checkbox = page.locator('#weekly-digest');
        await expect(checkbox).toBeChecked();
        await expectNoSeriousA11yViolations(page, 'notification preferences');

        await checkbox.uncheck();
        await page.locator('[data-digest-preferences] button[type=submit]').click();
        await settle(page);
        await page.reload();
        await expect(page.locator('#weekly-digest')).not.toBeChecked();

        await page.locator('#weekly-digest').check();
        await page.locator('[data-digest-preferences] button[type=submit]').click();
        await settle(page);

        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'notification preferences 320px');
    });
});
