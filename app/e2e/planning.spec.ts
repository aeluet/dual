import type { Page } from '@playwright/test';
import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, settle, test } from './support/a11y';

/*
| E11 · individual plan: editor wizard (keyboard only), Plan tab with the matrix, IE + degree
| block in the follow-ups, and the student's read-only plan. axe: no serious/critical.
*/

async function press(page: Page, selector: string, key = 'Enter'): Promise<void> {
    await page.locator(selector).first().focus();
    await page.keyboard.press(key);
    await settle(page);
}

test.describe('planning · tutor', () => {
    test.use({ storageState: authFile('tutor') });

    test('Plan tab with matrix and coverage, also at 320 px', async ({ page }) => {
        const { sample } = seedData();
        await page.goto(`/placements/${sample}?tab=plan`);
        const panel = page.locator('#placement-panel-plan');
        await expect(panel).toBeVisible();
        await expect(panel.locator('[data-plan-matrix] table')).toBeVisible();
        await expect(panel.locator('th[scope="col"]').first()).toBeVisible();
        await expect(panel.locator('.degree').first()).toBeVisible();
        await expect(panel.locator('[data-coverage]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'plan tab (tutor)');

        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'plan tab 320px');
    });

    test('keyboard only: the 2-step wizard, activities, reorder and activation', async ({ page }) => {
        const { mikel } = seedData();
        await page.goto(`/tutor/placements/${mikel}/plan`);
        await expect(page.locator('#step-1-title')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'plan editor · step 1');

        // Step 1: tick the first module with Space, submit with Enter.
        await press(page, 'input[id^="f-module-"]', 'Space');
        await expect(page.locator('input[id^="f-module-"]').first()).toBeChecked();
        await press(page, 'form[wire\\:submit="saveModules"] button[type=submit]');
        await expect(page.locator('#step-2-title')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'plan editor · step 2');

        // Step 2: tick the first IE.
        await press(page, 'input[id^="f-outcome-"]', 'Space');
        await press(page, 'form[wire\\:submit="saveOutcomes"] button[type=submit]');
        await expect(page.locator('#step-3-title')).toBeVisible();

        // Step 3: two activities typed with the keyboard.
        for (const text of ['Formularioak diseinatu', 'Balidazioa programatu']) {
            const field = page.locator('textarea[id^="f-drafts-"]').first();
            await field.focus();
            await page.keyboard.type(text);
            await press(page, 'form[wire\\:submit^="addActivity"] button[type=submit]');
            await expect(page.locator('li[wire\\:key^="act-"]', { hasText: text })).toBeVisible();
        }
        await expectNoSeriousA11yViolations(page, 'plan editor · step 3');

        // Reorder with the "down" button (no drag and drop, SC 2.5.7).
        const items = page.locator('li[wire\\:key^="act-"] > p.whitespace-pre-line');
        await expect(items.first()).toHaveText('Formularioak diseinatu');
        await press(page, 'button[wire\\:click$=", 1)"]:not([disabled])');
        await expect(items.first()).toHaveText('Balidazioa programatu');

        // Activate: the confirmation dialog takes the focus, Tab to confirm, Enter.
        await press(page, 'button[wire\\:click="askActivate"]');
        const dialog = page.locator('dialog#activate-plan');
        await expect(dialog).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'activate dialog');
        await page.keyboard.press('Tab');
        await page.keyboard.press('Enter');
        await expect(dialog).toBeHidden();
        await expect(page.locator('#activate-title').locator('..').locator('.chip')).toBeVisible();

        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'plan editor 320px');
    });

    test('follow-up form lists the plan IE with degree 1–5', async ({ page }) => {
        const { sample } = seedData();
        await page.goto(`/placements/${sample}?tab=follow_ups`);
        const panel = page.locator('#placement-panel-follow_ups');
        await panel.locator('button[wire\\:click="edit(3)"]').click();
        await expect(panel.locator('[data-block="outcomes"] input[type=radio]').first()).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'follow-up with IE block');
        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'follow-up IE block 320px');
    });
});

test.describe('planning · student', () => {
    test.use({ storageState: authFile('student') });

    test('reaches the read-only plan from the start page (RF-PLA-07)', async ({ page }) => {
        await page.goto('/');
        await page.locator('a[data-plan-link]').first().click();
        const panel = page.locator('#placement-panel-plan');
        await expect(panel).toBeVisible();
        await expect(panel.locator('[data-plan-matrix] table')).toBeVisible();
        await expect(panel.locator('a[href*="/tutor/placements/"]')).toHaveCount(0);
        await expectNoSeriousA11yViolations(page, 'plan tab (student)');

        const { sample } = seedData();
        expect((await page.goto(`/tutor/placements/${sample}/plan`))?.status()).toBe(403);
    });
});
