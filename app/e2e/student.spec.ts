import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, settle, test } from './support/a11y';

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

    test('reflection of the month: writes, saves a draft and submits it on a 320 px phone (E12)', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('[data-block="reflection-of-the-month"]')).toBeVisible();

        await page.goto('/student/reflections');
        await expectNoSeriousA11yViolations(page, 'my reflections');
        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'my reflections 320px');

        await page.locator('a.btn-primary[href*="/student/reflections/"]').first().click();
        await expect(page.locator('#f-done')).toBeVisible();
        await expectNoHorizontalScroll(page, 'reflection form 320px');
        await expectNoSeriousA11yViolations(page, 'reflection form');

        // Submitting an empty form shows the accessible error summary.
        await page.locator('form[wire\\:submit="submit"] button[type=submit]').click();
        await expect(page.locator('form[wire\\:submit="submit"] [role=alert]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'reflection form with errors');
        await expectNoHorizontalScroll(page, 'reflection errors 320px');

        await page.locator('#f-done').fill('Datu-baseko kontsultak egin ditut.');
        await page.locator('form[wire\\:submit="submit"] button[wire\\:click="saveDraft"]').click();
        await settle(page);
        await page.locator('#f-learned').fill('Indizeak erabiltzen.');
        await page.locator('#f-difficulties').fill('Ez dut zailtasun handirik izan.');
        await page.locator('label[for="f-rating-4"]').click();
        await page.locator('label[for="f-wants_meeting-no"]').click();
        await page.locator('form[wire\\:submit="submit"] button[type=submit]').click();
        await settle(page);
        await expect(page.locator('header .chip-good')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'reflection submitted');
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
