import type { Page } from '@playwright/test';
import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, settle, test } from './support/a11y';

test.use({ storageState: authFile('tutor') });

async function openTab(page: Page, name: string): Promise<void> {
    await page.locator(`#placement-tab-${name}`).click();
    await expect(page.locator(`#placement-panel-${name}`)).toBeVisible();
}

test.describe('tutor', () => {
    test('start page (RF-DSH-01)', async ({ page }) => {
        await page.goto('/');
        await expect(page.locator('[data-dashboard="tutor"]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'tutor home');
        await page.setViewportSize({ width: 320, height: 640 });
        await expectNoHorizontalScroll(page, 'tutor home 320px');
    });

    test('my students list', async ({ page }) => {
        await page.goto('/placements');
        await expect(page.locator('table, [role=list]').first()).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'tutor placements list');
    });

    test('placement file, every tab', async ({ page }) => {
        const { sample } = seedData();
        await page.goto(`/placements/${sample}`);
        await expectNoSeriousA11yViolations(page, 'file · data');
        for (const tab of ['plan', 'follow_ups', 'reflections', 'documents', 'history']) {
            await openTab(page, tab);
            await expectNoSeriousA11yViolations(page, `file · ${tab}`);
        }
    });

    test('fills in a follow-up on a 320 px phone (UX-07)', async ({ page }) => {
        const { mikel } = seedData();
        await page.setViewportSize({ width: 320, height: 700 });
        await page.goto(`/placements/${mikel}`);
        await openTab(page, 'follow_ups');
        const panel = page.locator('#placement-panel-follow_ups');
        await panel.locator('li').first().getByRole('button').first().click();
        await expect(page.locator('#f-held_on')).toBeVisible();
        await expectNoHorizontalScroll(page, 'follow-up form 320px');
        await expectNoSeriousA11yViolations(page, 'follow-up form');

        await page.locator('#f-observations').fill('Lehen bilera ondo joan da.');
        await panel.locator('form button[type=submit]').click();
        await settle(page);
        await expect(page.locator('#f-observations')).toHaveValue('Lehen bilera ondo joan da.');

        // Closing without date/type shows the error summary, still accessible.
        await panel.locator('form').getByRole('button').nth(1).click();
        await expect(panel.locator('[role=alert]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'follow-up form with errors');
        await expectNoHorizontalScroll(page, 'follow-up errors 320px');
    });

    test('keyboard only: reopen dialog opens, Esc closes it and focus returns (spec §10.2)', async ({ page }) => {
        const { leire } = seedData();
        await page.goto(`/placements/${leire}`);

        // Tabs with the keyboard: focus the selected tab and move with the arrows.
        await page.locator('#placement-tab-data').focus();
        await page.keyboard.press('ArrowRight');
        await expect(page.locator('#placement-tab-plan')).toBeFocused(); // E11: Plan comes first
        await page.keyboard.press('ArrowRight');
        await expect(page.locator('#placement-tab-follow_ups')).toBeFocused();
        await page.keyboard.press('Enter');
        await expect(page.locator('#placement-panel-follow_ups')).toBeVisible();

        const reopen = page.locator('#placement-panel-follow_ups button[wire\\:click^="askReopen"]').first();
        await reopen.focus();
        await page.keyboard.press('Enter');
        const dialog = page.locator('dialog#reopen-follow-up');
        await expect(dialog).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'reopen dialog');
        const focusInside = await page.evaluate(() => !!document.activeElement?.closest('dialog#reopen-follow-up'));
        expect(focusInside).toBe(true);

        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(reopen).toBeFocused();
    });

    test('my tasks and the move-date dialog with the keyboard', async ({ page }) => {
        await page.goto('/tutor/tasks');
        await expectNoSeriousA11yViolations(page, 'my tasks');

        const move = page.locator('button[wire\\:click^="editDate"]').first();
        await move.focus();
        await page.keyboard.press('Enter');
        const dialog = page.locator('dialog#reschedule-task');
        await expect(dialog).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'move date dialog');
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(move).toBeFocused();
    });

    test('reads and comments the student reflection; latest one next to the follow-up form (E12)', async ({ page }) => {
        const { sample } = seedData();
        await page.goto(`/placements/${sample}`);
        await openTab(page, 'reflections');
        const panel = page.locator('#placement-panel-reflections');
        await expect(panel.getByText('Web orri baten formularioak egin ditut.')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'file · reflections');

        const comment = panel.locator('textarea[id^="f-comment-"]').first();
        await comment.fill('Oso ondo, jarraitu horrela.');
        await comment.locator('xpath=ancestor::form').locator('button[type=submit]').click();
        await settle(page);
        await expect(panel.getByText(/Iruzkina: /).first()).toBeVisible();

        await openTab(page, 'follow_ups');
        const followUps = page.locator('#placement-panel-follow_ups');
        await followUps.locator('li').first().getByRole('button').first().click();
        await expect(followUps.locator('[data-block="latest-reflection"]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'follow-up form with the latest reflection');
        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'follow-up + reflection 320px');
    });

    test('student access screen', async ({ page }) => {
        await page.goto('/tutor/student-access');
        await expectNoSeriousA11yViolations(page, 'student access');
    });

    test('catalogue of my cycles', async ({ page }) => {
        await page.goto('/tutor/catalog');
        await expectNoSeriousA11yViolations(page, 'tutor catalogue');
        await page.goto('/tutor/catalog/import');
        await expectNoSeriousA11yViolations(page, 'tutor catalogue import');
    });

    test('does not see the admin screens', async ({ page }) => {
        const response = await page.goto('/admin/tasks');
        expect(response?.status()).toBe(403);
        await expectNoSeriousA11yViolations(page, '403 page');
    });
});
