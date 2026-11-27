/**
 * <x-tabs>: WAI-ARIA tabs with automatic activation and arrow/Home/End keys.
 */
function activate(tablist, tab, focus = true) {
    tablist.querySelectorAll('[role="tab"]').forEach((t) => {
        const selected = t === tab;
        t.setAttribute('aria-selected', selected ? 'true' : 'false');
        t.tabIndex = selected ? 0 : -1;
        const panel = document.getElementById(t.getAttribute('aria-controls'));
        if (panel) panel.hidden = !selected;
    });
    if (focus) tab.focus();
}

export function initTabs() {
    document.addEventListener('click', (event) => {
        const tab = event.target.closest('[role="tab"][data-tabs]');
        if (tab) activate(tab.closest('[role="tablist"]'), tab, false);
    });

    document.addEventListener('keydown', (event) => {
        const tab = event.target.closest('[role="tab"][data-tabs]');
        if (!tab) return;
        const tablist = tab.closest('[role="tablist"]');
        const tabs = [...tablist.querySelectorAll('[role="tab"]')];
        const i = tabs.indexOf(tab);
        const next = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[event.key];
        if (next === undefined) return;
        event.preventDefault();
        activate(tablist, tabs[(next + tabs.length) % tabs.length]);
    });
}
