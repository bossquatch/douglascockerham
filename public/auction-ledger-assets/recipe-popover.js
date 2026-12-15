
(() => {
    const host = document.querySelector('[data-recipe-popover-host]');
    if (!host) return;

    const panel = host.querySelector('[role="dialog"]');
    const cache = new Map();
    let active, showTimer, closeTimer, pinned = false, requestId = 0;
    let restoreFocus = false;

    function position() {
        if (!active || panel.hidden) return;
        const anchor = active.getBoundingClientRect();
        const width = panel.offsetWidth;
        const height = panel.offsetHeight;
        const left = Math.max(8, Math.min(anchor.left, window.innerWidth - width - 8));
        const below = anchor.bottom + 6;
        const top = below + height <= window.innerHeight - 8 ? below : Math.max(8, anchor.top - height - 6);
        Object.assign(panel.style, {left: left + 'px', top: top + 'px'});
    }

    function close(focus = false) {
        clearTimeout(showTimer);
        clearTimeout(closeTimer);
        requestId++;
        const trigger = active;
        trigger?.setAttribute('aria-expanded', 'false');
        active = null;
        pinned = false;
        panel.hidden = panel.inert = true;
        if (focus && trigger) {
            restoreFocus = true;
            trigger.focus({preventScroll: true});
            restoreFocus = false;
        }
    }

    function message(text) {
        const status = document.createElement('p');
        status.setAttribute('role', 'status');
        status.textContent = text;
        panel.replaceChildren(status);
        position();
    }

    async function open(trigger) {
        if (active === trigger) return;
        active?.setAttribute('aria-expanded', 'false');
        active = trigger;
        const id = ++requestId;
        const {recipeProfession, recipeName, recipeSpell} = trigger.dataset;
        const key = JSON.stringify([recipeProfession, recipeName, recipeSpell]);
        panel.hidden = panel.inert = false;
        trigger.setAttribute('aria-expanded', 'true');
        panel.setAttribute('aria-label', recipeName + ' recipe details');
        message('Loading recipe details…');

        try {
            if (!cache.has(key)) {
                const wire = window.Livewire.find(host.getAttribute('wire:id'));
                const pending = wire.details(recipeProfession, recipeName, recipeSpell ? Number(recipeSpell) : null);
                cache.set(key, pending);
                pending.catch(() => cache.delete(key));
            }
            const html = await cache.get(key);
            if (id !== requestId) return;
            panel.innerHTML = html;
            panel.scrollTop = 0;
            position();
        } catch {
            if (id === requestId) message('Recipe details unavailable. Close and reopen to retry.');
        }
    }

    const triggerFor = node => node instanceof Element ? node.closest('[data-recipe-name]') : null;
    function scheduleClose() {
        clearTimeout(showTimer);
        clearTimeout(closeTimer);
        if (!pinned) closeTimer = setTimeout(() => close(), 180);
    }

    document.addEventListener('pointerover', event => {
        if (event.pointerType === 'touch' || pinned) return;
        if (panel.contains(event.target)) return clearTimeout(closeTimer);
        const trigger = triggerFor(event.target);
        if (!trigger) return;
        clearTimeout(closeTimer);
        if (trigger === triggerFor(event.relatedTarget)) return;
        clearTimeout(showTimer);
        showTimer = setTimeout(() => open(trigger), 150);
    });
    document.addEventListener('pointerout', event => {
        const trigger = triggerFor(event.target);
        if (trigger && trigger !== triggerFor(event.relatedTarget)) scheduleClose();
        if (panel.contains(event.target) && !panel.contains(event.relatedTarget)) scheduleClose();
    });
    document.addEventListener('focusin', event => {
        if (panel.contains(event.target)) return clearTimeout(closeTimer);
        const trigger = triggerFor(event.target);
        if (trigger && !restoreFocus && !pinned && trigger.matches(':focus-visible')) {
            clearTimeout(closeTimer);
            open(trigger);
        } else if (!trigger && active) {
            close();
        }
    });
    document.addEventListener('click', event => {
        const trigger = triggerFor(event.target);
        if (trigger) {
            if (active === trigger && pinned) return close(true);
            clearTimeout(showTimer);
            clearTimeout(closeTimer);
            pinned = true;
            open(trigger);
            panel.focus({preventScroll: true});
        } else if (!panel.contains(event.target)) {
            close();
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && active) {
            event.preventDefault();
            close(pinned || panel.contains(document.activeElement));
        }
    });
    window.addEventListener('resize', position);
    window.addEventListener('scroll', position, {capture: true, passive: true});
})();
