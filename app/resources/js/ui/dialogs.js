/**
 * <x-confirm-dialog>: native <dialog> (modal, inert background, Esc closes).
 * Open:  <button type="button" data-dialog-open="dialog-id">
 * Close: any element with [data-dialog-close] inside the dialog.
 * Focus returns to the opener when the dialog closes (spec §10.2).
 * Delegated listeners: survive Livewire DOM morphs.
 */
const openers = new WeakMap();

export function openDialog(dialog, opener = document.activeElement) {
    if (!dialog || dialog.open) return;
    openers.set(dialog, opener);
    dialog.showModal();
    const initial = dialog.querySelector('[autofocus], [data-dialog-initial]') ?? dialog.querySelector('button, [href], input, select, textarea');
    initial?.focus();
}

export function initDialogs() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-dialog-open]');
        if (opener) {
            event.preventDefault();
            openDialog(document.getElementById(opener.dataset.dialogOpen), opener);
            return;
        }

        const closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            closer.closest('dialog')?.close();
        }
    });

    document.addEventListener(
        'close',
        (event) => {
            const dialog = event.target;
            if (!(dialog instanceof HTMLDialogElement)) return;
            const opener = openers.get(dialog);
            if (opener && document.contains(opener)) {
                opener.focus();
            }
        },
        true,
    );

    // Livewire components can open/close dialogs: $this->dispatch('dialog-open', id: '...')
    window.addEventListener('dialog-open', (event) => openDialog(document.getElementById(event.detail.id)));
    window.addEventListener('dialog-close', (event) => document.getElementById(event.detail.id)?.close());
}
