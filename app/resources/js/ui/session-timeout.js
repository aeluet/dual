/**
 * UX-03 / SC 2.2.1: warn N minutes before the session expires and offer to extend it.
 * Reads <meta name="session-lifetime"> (minutes) and <meta name="session-warning"> (minutes).
 * Any Livewire request or the "extend" button resets the timer.
 */
import { openDialog } from './dialogs';

export function initSessionTimeout(Livewire) {
    const lifetime = Number(document.querySelector('meta[name="session-lifetime"]')?.content ?? 0);
    const warning = Number(document.querySelector('meta[name="session-warning"]')?.content ?? 5);
    const dialog = document.getElementById('session-timeout-dialog');
    if (!lifetime || !dialog) return;

    let warnTimer;
    let expireTimer;

    const schedule = () => {
        window.clearTimeout(warnTimer);
        window.clearTimeout(expireTimer);
        warnTimer = window.setTimeout(() => openDialog(dialog, document.activeElement), Math.max(lifetime - warning, 0) * 60_000);
        expireTimer = window.setTimeout(() => {
            dialog.querySelector('[data-session-active]').hidden = true;
            dialog.querySelector('[data-session-expired]').hidden = false;
        }, lifetime * 60_000);
    };

    dialog.querySelector('[data-session-extend]')?.addEventListener('click', async () => {
        const token = document.querySelector('meta[name="csrf-token"]')?.content;
        const response = await fetch(dialog.dataset.keepaliveUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': token, 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (response.ok) {
            dialog.close();
            schedule();
        }
    });

    Livewire?.hook('request', () => schedule());
    schedule();
}
