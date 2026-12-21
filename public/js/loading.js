/*
 * Loading feedback for the whole site, so nobody clicks twice:
 *  - a form being sent locks its submit button(s) and shows a spinner on the one that was pressed;
 *  - leaving the page (form or link) shows a thin progress bar at the top.
 * A form can opt out with data-no-loading. Everything is undone if the page comes back from the back/forward cache.
 */
(function () {
    const bar = document.createElement('div');
    bar.className = 'page-progress';
    bar.innerHTML = '<span></span>';
    document.addEventListener('DOMContentLoaded', () => document.body.appendChild(bar));

    const startBar = () => { bar.classList.remove('is-done'); bar.classList.add('is-loading'); };
    const stopBar = () => { bar.classList.remove('is-loading'); };

    let lastClicked = null;
    document.addEventListener('click', e => {
        const btn = e.target.closest('button[type=submit], button:not([type]), input[type=submit]');
        if (btn && btn.form) lastClicked = btn;
    }, true);

    function lock(form, pressed) {
        const buttons = form.querySelectorAll('button[type=submit], button:not([type]), input[type=submit]');
        const outside = form.id ? document.querySelectorAll(`[form="${form.id}"][type=submit]`) : [];
        [...buttons, ...outside].forEach(b => {
            if (b.dataset.loadingLocked) return;
            b.dataset.loadingLocked = '1';
            b.disabled = true;
            if (b === pressed && b.tagName === 'BUTTON') {
                b.dataset.loadingHtml = b.innerHTML;
                b.style.minWidth = b.offsetWidth + 'px';
                const label = b.dataset.loadingText || (b.textContent.trim() ? 'جاري التنفيذ...' : '');
                b.innerHTML = '<span class="spinner-border spinner-border-sm" aria-hidden="true"></span>' + (label ? ' ' + label : '');
            }
        });
        form.setAttribute('aria-busy', 'true');
    }

    function unlockAll() {
        document.querySelectorAll('[data-loading-locked]').forEach(b => {
            b.disabled = false;
            if (b.dataset.loadingHtml !== undefined) { b.innerHTML = b.dataset.loadingHtml; b.style.minWidth = ''; }
            delete b.dataset.loadingLocked; delete b.dataset.loadingHtml;
        });
        document.querySelectorAll('form[aria-busy]').forEach(f => f.removeAttribute('aria-busy'));
        stopBar();
    }

    // Bubble phase: runs after inline onsubmit="return confirm(...)", so a cancelled confirm is respected.
    document.addEventListener('submit', e => {
        const form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-loading')) return;
        if (form.getAttribute('aria-busy') === 'true') { e.preventDefault(); return; } // second click: ignore
        const pressed = e.submitter || (lastClicked && lastClicked.form === form ? lastClicked : null);
        // Disable on the next tick so the pressed button's name/value still goes with the request.
        setTimeout(() => lock(form, pressed), 0);
        if ((form.target || '_self') === '_self') startBar();
        // Safety net: if nothing navigates (e.g. a file download), give the buttons back.
        setTimeout(unlockAll, 15000);
    });

    // Progress bar for ordinary links that leave the page.
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== '_self') return;
        if (a.hasAttribute('download') || a.dataset.bsToggle) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
        if (a.getAttribute('href').startsWith('#') || a.getAttribute('href').startsWith('javascript:')) return;
        startBar();
    });

    window.addEventListener('pageshow', e => { if (e.persisted) unlockAll(); });
})();
