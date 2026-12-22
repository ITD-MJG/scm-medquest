import "basecoat-css/all";

const initBasecoat = () => {
    if (!window.basecoat) {
        return;
    }

    window.basecoat.initAll();
};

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
