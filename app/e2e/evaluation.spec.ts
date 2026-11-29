import type { Page } from '@playwright/test';
import { join } from 'node:path';
import { writeFileSync, mkdirSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { authFile, expect, expectNoHorizontalScroll, expectNoSeriousA11yViolations, seedData, settle, test } from './support/a11y';

/*
| E13 · final evaluation (form in sections, live calculation, complete, close with the signed ficha
| in a keyboard-driven dialog) and E14 · student report (queued; sync in e2e) and RF-PLA-08 · matrix
| PDF. axe: no serious/critical; 320 px without horizontal scroll; no CSP violation (fixture).
*/

async function press(page: Page, selector: string, key = 'Enter'): Promise<void> {
    await page.locator(selector).first().focus();
    await page.keyboard.press(key);
    await settle(page);
}

async function type(page: Page, selector: string, value: string): Promise<void> {
    const field = page.locator(selector).first();
    await field.focus();
    await field.fill(value);
    await field.blur();
    await settle(page);
}

function signedFicha(): string {
    const dir = join(tmpdir(), 'dual-e2e');
    mkdirSync(dir, { recursive: true });
    const file = join(dir, 'fitxa-sinatua.pdf');
    writeFileSync(file, '%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<<>>\n%%EOF\n');
    return file;
}

test.describe('evaluation · tutor', () => {
    test.use({ storageState: authFile('tutor') });

    test('fills the evaluation, sees the live calculation, completes and closes it with the keyboard', async ({ page }) => {
        const { ane } = seedData();
        await page.goto(`/placements/${ane}?tab=evaluation`);
        const panel = page.locator('#placement-panel-evaluation');
        await expect(panel).toBeVisible();

        await press(page, '[data-evaluation] button[wire\\:click="start"]');
        await expect(panel.locator('[data-sheet="1"]')).toBeVisible();
        await expect(panel.locator('[data-instructor]')).toContainText('Itziar');
        await expectNoSeriousA11yViolations(page, 'evaluation form (draft)');

        // Sheet 2: one grade per plan module; sheet 3: the 5 competencies (spec §8.4 example).
        const outcomes = panel.locator('input[id^="f-outcome-"]');
        const count = await outcomes.count();
        expect(count).toBeGreaterThan(0);
        for (let i = 0; i < count; i++) {
            await type(page, `#${await outcomes.nth(i).getAttribute('id')}`, '8');
        }
        const competencies = ['7', '8', '6', '9', '7'];
        const fields = panel.locator('input[id^="f-competency-"]');
        await expect(fields).toHaveCount(5);
        for (let i = 0; i < 5; i++) {
            await type(page, `#${await fields.nth(i).getAttribute('id')}`, competencies[i]);
        }
        await expect(panel.locator('[data-average]')).toHaveText('7,4');
        await expect(panel.locator('[data-company]').first()).toHaveText('7,8');
        await expect(panel.locator('[data-contribution]').first()).toHaveText('1,9');

        // Reference degrees of the follow-ups (RF-EVA-08).
        await panel.locator('details[data-reference] summary').first().click();
        await expect(panel.locator('details[data-reference] .degree').first()).toBeVisible();

        await type(page, '#f-global_comment', 'Lan bikaina egin du. / Ha hecho un trabajo excelente.');
        const today = new Date().toISOString().slice(0, 10);
        await type(page, '#f-evaluated_on', today);
        await press(page, '[data-evaluation] form button[type=submit]');
        await press(page, '[data-evaluation] button[wire\\:click="complete"]');
        await expect(page.locator('[data-evaluation] .chip').first()).toBeVisible();
        await expect(page.locator('[data-close-evaluation]')).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'evaluation form (completed)');

        // UX-04: the close dialog opens with Enter, Esc closes it and the focus returns to the opener.
        await press(page, '[data-close-evaluation]');
        const dialog = page.locator('dialog#close-evaluation');
        await expect(dialog).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'close evaluation dialog');
        await page.keyboard.press('Escape');
        await expect(dialog).toBeHidden();
        await expect(page.locator('[data-close-evaluation]')).toBeFocused();

        // Open again, attach the signed ficha and confirm from the keyboard.
        await page.keyboard.press('Enter');
        await settle(page);
        await expect(dialog).toBeVisible();
        const uploaded = page.waitForResponse((r) => r.url().includes('/livewire/update') && (r.request().postData() ?? '').includes('_finishUpload'));
        await dialog.locator('#f-signed').setInputFiles(signedFicha());
        await uploaded;
        await settle(page);
        await dialog.locator('[data-confirm-close]').focus();
        await page.keyboard.press('Enter');
        await settle(page);
        await expect(dialog).toBeHidden();
        await expect(panel.locator('.alert-success')).toBeVisible();
        await expect(panel.locator('input[id^="f-competency-"]').first()).toBeDisabled();

        // The ficha PDF can be downloaded.
        const pdf = await page.request.get(`/tutor/placements/${ane}/evaluation.pdf`);
        expect(pdf.status()).toBe(200);
        expect(pdf.headers()['content-type']).toBe('application/pdf');

        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'evaluation form 320px');
    });

    test('generates the student report from the file; it lands in Documents', async ({ page }) => {
        const { ane } = seedData();
        await page.goto(`/placements/${ane}?tab=documents`);
        const report = page.locator('[data-report]');
        await expect(report).toBeVisible();
        await expectNoSeriousA11yViolations(page, 'report button');

        await press(page, '[data-report] input[type=checkbox]', 'Space');
        await press(page, '[data-report] button[type=submit]');
        await expect(page.locator('#app-announcer')).not.toBeEmpty();

        await page.reload();
        const panel = page.locator('#placement-panel-documents');
        await expect(panel.getByText(/txostena-\d+-/).first()).toBeVisible();

        await page.setViewportSize({ width: 320, height: 700 });
        await expectNoHorizontalScroll(page, 'documents with report 320px');
    });

    test('downloads the plan matrix as PDF from the Plan tab', async ({ page }) => {
        const { sample } = seedData();
        await page.goto(`/placements/${sample}?tab=plan`);
        const link = page.locator('a[data-matrix-pdf]');
        await expect(link).toBeVisible();
        const response = await page.request.get((await link.getAttribute('href')) ?? '');
        expect(response.status()).toBe(200);
        expect(response.headers()['content-type']).toBe('application/pdf');
    });
});

test.describe('evaluation · admin and student', () => {
    test('the admin generates the report without the reflections box and never sees the evaluation tab', async ({ browser }) => {
        const context = await browser.newContext({ storageState: authFile('admin') });
        const page = await context.newPage();
        const { ane } = seedData();
        await page.goto(`/placements/${ane}`);
        await expect(page.locator('[data-report]')).toBeVisible();
        await expect(page.locator('[data-report] input[type=checkbox]')).toHaveCount(0);
        await expect(page.locator('#placement-tab-evaluation')).toHaveCount(0);
        await expectNoSeriousA11yViolations(page, 'placement file (admin) with report');
        expect((await page.request.get(`/tutor/placements/${ane}/evaluation.pdf`)).status()).toBe(403);
        await context.close();
    });

    test('the student gets the matrix PDF of their active plan but no report button', async ({ browser }) => {
        const context = await browser.newContext({ storageState: authFile('student') });
        const page = await context.newPage();
        const { sample } = seedData();
        await page.goto(`/placements/${sample}?tab=plan`);
        await expect(page.locator('a[data-matrix-pdf]')).toBeVisible();
        await expect(page.locator('[data-report]')).toHaveCount(0);
        expect((await page.request.get(`/placements/${sample}/plan/matrix.pdf`)).status()).toBe(200);
        await context.close();
    });
});
