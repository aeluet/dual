import AxeBuilder from '@axe-core/playwright';
import { expect, type Page, test as base } from '@playwright/test';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

/** WCAG 2.2 AA (spec §10). The suite fails on serious and critical violations (plan §11). */
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];

export async function expectNoSeriousA11yViolations(page: Page, label: string): Promise<void> {
    // After a redirect the URL can match before the stylesheet has applied (flaky target-size on bare inputs).
    await page.waitForLoadState('load');
    const results = await new AxeBuilder({ page }).withTags(TAGS).analyze();
    const serious = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    const report = serious
        .map((v) => `[${v.impact}] ${v.id}: ${v.help}\n` + v.nodes.slice(0, 5).map((n) => `    ${n.target.join(' ')} — ${n.failureSummary?.split('\n').join(' ')}`).join('\n'))
        .join('\n');
    expect(report, `axe on ${label}`).toBe('');
}

/** No horizontal page scroll (SC 1.4.10, UX-07). */
export async function expectNoHorizontalScroll(page: Page, label: string): Promise<void> {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow, `horizontal overflow on ${label}`).toBeLessThanOrEqual(0);
}

/**
 * Test fixture that records CSP violations (ADR-0004) and uncaught page errors; every test
 * fails if any happened.
 */
export const test = base.extend<{ cspGuard: void }>({
    cspGuard: [
        async ({ page }, use) => {
            const problems: string[] = [];
            page.on('console', (msg) => {
                if (msg.type() === 'error' && /Content Security Policy|unsafe-eval|unsafe-inline/i.test(msg.text())) {
                    problems.push(`CSP: ${msg.text()}`);
                }
            });
            page.on('pageerror', (error) => problems.push(`page error: ${error.message}`));
            await use();
            expect(problems, problems.join('\n')).toEqual([]);
        },
        { auto: true },
    ],
});

export { expect };

export type SeedData = { url: string; email: string; mikel: number; leire: number; sample: number; ane: number };

export function seedData(): SeedData {
    return JSON.parse(readFileSync(join(process.cwd(), 'storage', 'app', 'e2e', 'invitation.json'), 'utf8')) as SeedData;
}

export const PASSWORD = 'dual-garapena-2026';

export const authFile = (role: string): string => join(process.cwd(), 'e2e', '.auth', `${role}.json`);

/** Waits for Livewire to finish the requests in flight. */
export async function settle(page: Page): Promise<void> {
    await page.waitForLoadState('networkidle');
}
