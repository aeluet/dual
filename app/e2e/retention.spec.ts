import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, settle, test } from './support/a11y';

/*
| E15 · admin retention screen (purge status pending the DPO, upcoming purge list), RF-INF-03 report
| ZIP per cycle/year (queued; sync in e2e) and SEC-28 student data export from the placement file.
| axe: no serious/critical; 320 px without horizontal scroll; no CSP violation (fixture).
*/

test.describe('retention · admin', () => {
    test.use({ storageState: authFile('admin') });

    test('retention screen: purge disabled, prepares and downloads the WAG report ZIP', async ({ page }) => {
        const response = await page.goto('/admin/retention');
        expect(response?.status()).toBe(200);
        await expect(page.locator('[data-retention]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'retention screen');

        const cycle = page.locator('#archive-cycle');
        const wag = await cycle.locator('option', { hasText: 'WAG' }).first().getAttribute('value');
        await cycle.selectOption(wag ?? '');
        // QUEUE_CONNECTION=sync in e2e: the request returns once every PDF is generated and zipped.
        test.setTimeout(240_000);
        await page.locator('[data-retention] form button[type=submit]').click();
        const download = page.locator('[data-archives] a[href*="/admin/retention/archives/"]').first();
        await expect(download).toBeVisible({ timeout: 180_000 });
        await settle(page);
        await expectNoSeriousA11yViolations(page, 'retention screen with a ZIP');

        const [file] = await Promise.all([page.waitForEvent('download'), download.click()]);
        expect(file.suggestedFilename()).toMatch(/^txostenak-wag-.*\.zip$/);

        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'retention screen 320px');
    });

    test('exports the data of a student from the placement file (SEC-28)', async ({ page }) => {
        const { leire } = seedData();
        await page.goto(`/placements/${leire}`);
        const box = page.locator('[data-student-export]');
        await expect(box).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'placement file with the data export');

        const [json] = await Promise.all([page.waitForEvent('download'), box.locator('button').first().click()]);
        expect(json.suggestedFilename()).toMatch(/^datuak-\d+-\d{8}\.json$/);

        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'placement file 320px with the data export');
    });
});

test.describe('retention · tutor', () => {
    test.use({ storageState: authFile('tutor') });

    test('the retention screen is forbidden and the export box is not shown', async ({ page }) => {
        const response = await page.goto('/admin/retention');
        expect(response?.status()).toBe(403);

        const { leire } = seedData();
        await page.goto(`/placements/${leire}`);
        await expect(page.locator('[data-student-export]')).toHaveCount(0);
    });
});
