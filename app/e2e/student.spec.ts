import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, test } from './support/a11y';

test.use({ storageState: authFile('student') });

test.describe('student', () => {
    test('start page (RF-DSH-02)', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('[data-dashboard="student"]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'student home');
        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'student home 320px');
    });

    test('own file, no tutoring tabs, and no list (RF-LST-04)', async ({ page }) => {
        const { sample, mikel } = seedData();
        await page.goto(`/placements/${sample}`);
        await expect(page.locator('#placement-tab-follow_ups')).toHaveCount(0);
        await expectNoSeriousA11yViolations(page, 'student file');

        expect((await page.goto('/placements'))?.status()).toBe(403);
        // Someone else's placement does not exist for the student (ADR-0017: 404, not 403).
        expect((await page.goto(`/placements/${mikel}`))?.status()).toBe(404);
        await expectNoSeriousA11yViolations(page, '404 page');
    });

    test('switches the interface to Spanish (UX-11)', async ({ page }) => {
        await page.goto('/');
        await page.locator('button[name="locale"][value="es"]:visible').first().click();
        await expect(page.locator('html')).toHaveAttribute('lang', 'es');
        await expectNoSeriousA11yViolations(page, 'student home (es)');
        await page.locator('button[name="locale"][value="eu"]:visible').first().click();
        await expect(page.locator('html')).toHaveAttribute('lang', 'eu');
    });
});
