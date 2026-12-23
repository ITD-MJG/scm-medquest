import "basecoat-css/all";
import "./signature-pad";

const initBasecoat = () => {
    if (!window.basecoat) {
        return;
    }

    window.basecoat.initAll();

    document.querySelectorAll('.combobox').forEach((root) => root.refresh?.());
};

// A combobox reports its choice on the wrapper; Livewire listens on the hidden input.
document.addEventListener('change', (event) => {
    const root = event.target instanceof Element && event.target.matches('.combobox') ? event.target : null;
    const hidden = root?.querySelector(':scope > input[type="hidden"]');

    hidden?.dispatchEvent(new Event('input', { bubbles: true }));
    hidden?.dispatchEvent(new Event('change', { bubbles: true }));
});

const bindSidebarTriggers = () => {
    if (document.documentElement.dataset.sidebarTriggersBound === 'true') {
        return;
    }

    document.documentElement.dataset.sidebarTriggersBound = 'true';

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        const trigger = target?.closest('[data-sidebar-toggle]');

        if (!trigger) {
            return;
        }

        const targetId = trigger.dataset.sidebarToggle || trigger.getAttribute('aria-controls');
        const sidebar = targetId ? document.getElementById(targetId) : null;

        if (!sidebar) {
            return;
        }

        if (!sidebar.dataset.sidebarInitialized) {
            initBasecoat();
        }

        if (typeof sidebar.toggle === 'function') {
            event.preventDefault();
            sidebar.toggle();
        }
    });
};

const registerLivewireHooks = () => {
    if (!window.Livewire || document.documentElement.dataset.livewireHooksBound === 'true') {
        return;
    }

    document.documentElement.dataset.livewireHooksBound = 'true';

    window.Livewire.hook('morphed', () => {
        initBasecoat();
    });
};

const boot = () => {
    bindSidebarTriggers();
    initBasecoat();
    registerLivewireHooks();
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
} else {
    boot();
}

document.addEventListener('livewire:init', registerLivewireHooks);

document.addEventListener('livewire:navigated', () => {
    initBasecoat();
    registerLivewireHooks();
});

document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('[data-theme-toggle]')) {
        return;
    }

    const isDark = document.documentElement.classList.toggle('dark');
    localStorage.setItem('theme', isDark ? 'dark' : 'light');
});

window.addEventListener('toast', ({ detail }) => {
    document.querySelector('ol.toaster')?.toast?.({
        category: detail.type === 'failed' ? 'error' : detail.type,
        title: detail.body ? detail.message : undefined,
        description: detail.body || detail.message,
        duration: detail.persistent ? -1 : 5000,
    });
});

// Remembered server-side so the reminder stays closed on the next page.
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-signature-reminder-close]');

    if (button) {
        fetch(button.dataset.signatureReminderClose, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
            keepalive: true,
        });
    }
});

// Rows open their view page; controls and dialogs inside them keep their own clicks.
document.addEventListener('click', (event) => {
    const row = event.target.closest('tr[data-row-href]');

    if (!row || event.target.closest('a, button, input, label, dialog, td:has(> input[type="checkbox"])') || window.getSelection().toString()) {
        return;
    }

    if (event.ctrlKey || event.metaKey) {
        window.open(row.dataset.rowHref, '_blank', 'noopener');
    } else {
        window.location.assign(row.dataset.rowHref);
    }
});
