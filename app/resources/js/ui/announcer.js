/**
 * Global aria-live region (UX-09, SC 4.1.3).
 * From Livewire: $this->dispatch('announce', message: __('...'), level: 'success'|'error'|'info');
 */
export function announce(message, level = 'info') {
    const region = document.getElementById('app-announcer');
    if (!region) return;
    region.dataset.level = level;
    region.textContent = '';
    window.setTimeout(() => {
        region.textContent = message;
    }, 50);
}

export function initAnnouncer() {
    window.addEventListener('announce', (event) => announce(event.detail.message, event.detail.level));
}
