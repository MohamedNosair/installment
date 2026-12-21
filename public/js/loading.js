/*
 * Site-wide loading screen, so nobody clicks twice.
 * Workshop-themed: two workers carry a box from the ground onto a truck, in the middle of the page.
 *  - Submitting a form locks its buttons and shows the screen.
 *  - Following a link to another page shows it too (after a short pause, so fast pages don't flash).
 * Opt out per form with data-no-loading; set the message with data-loading-text on the form or the button.
 */
(function () {
    const TIPS = ['بنجهّز طلبك', 'بنحمّل البضاعة', 'بنراجع المخزون', 'ثواني ونخلص'];

    const overlay = document.createElement('div');
    overlay.className = 'app-loader';
    overlay.setAttribute('role', 'status');
    overlay.setAttribute('aria-live', 'polite');
    overlay.hidden = true;
    overlay.innerHTML = `
        <div class="app-loader-card">
            <svg class="app-loader-art" viewBox="0 52 200 58" aria-hidden="true">
                <line x1="2" y1="104.5" x2="198" y2="104.5" stroke="#e2e8f0" stroke-width="2" stroke-linecap="round"/>
                <!-- truck (facing left, loading platform on the right) -->
                <g class="truck">
                    <path d="M6 96 V74 q0-6 6-6 h18 l6 10 v18 z" fill="#257de0"/>
                    <path d="M12 72 h15 l4 7 h-19 z" fill="#dbeafe"/>
                    <rect x="36" y="84" width="54" height="12" rx="2" fill="#1e3a8a"/>
                    <rect x="36" y="78" width="3" height="6" fill="#1e3a8a"/>
                    <rect x="87" y="78" width="3" height="6" fill="#1e3a8a"/>
                    <circle class="wheel" cx="22" cy="98" r="7" fill="#0f172a"/><circle cx="22" cy="98" r="2.6" fill="#cbd5e1"/>
                    <circle class="wheel" cx="74" cy="98" r="7" fill="#0f172a"/><circle cx="74" cy="98" r="2.6" fill="#cbd5e1"/>
                    <circle class="puff" cx="3" cy="92" r="3" fill="#cbd5e1"/>
                </g>
                <!-- box already loaded -->
                <g transform="translate(42 72)">
                    <rect width="16" height="12" rx="1.5" fill="#c08a4c"/><rect x="6.5" width="3" height="12" fill="#f3e2c7"/>
                </g>
                <!-- the box being carried -->
                <g class="carry-box">
                    <rect width="16" height="12" rx="1.5" fill="#d6a76c"/>
                    <rect width="16" height="3.5" rx="1.5" fill="#c08a4c"/>
                    <rect x="6.5" width="3" height="12" fill="#f3e2c7"/>
                </g>
                <!-- two workers carrying it between them -->
                <g class="crew">
                    <line x1="2" y1="81" x2="9" y2="80" stroke="#f2c6a0" stroke-width="2.4" stroke-linecap="round"/>
                    <line x1="28" y1="81" x2="21" y2="80" stroke="#f2c6a0" stroke-width="2.4" stroke-linecap="round"/>
                    <g transform="translate(0 0)">
                        <rect class="leg leg-a" x="-2.5" y="92" width="3.2" height="12" rx="1.6" fill="#334155"/>
                        <rect class="leg leg-b" x="-0.7" y="92" width="3.2" height="12" rx="1.6" fill="#475569"/>
                        <rect x="-4" y="77" width="8" height="16" rx="3" fill="#257de0"/>
                        <circle cx="0" cy="71" r="5" fill="#f2c6a0"/>
                        <path d="M-5.6 70.5 a5.6 5.6 0 0 1 11.2 0 z" fill="#f59e0b"/>
                        <rect x="-6.5" y="69.6" width="13" height="1.8" rx=".9" fill="#d97706"/>
                    </g>
                    <g transform="translate(30 0)">
                        <rect class="leg leg-a" x="-2.5" y="92" width="3.2" height="12" rx="1.6" fill="#334155"/>
                        <rect class="leg leg-b" x="-0.7" y="92" width="3.2" height="12" rx="1.6" fill="#475569"/>
                        <rect x="-4" y="77" width="8" height="16" rx="3" fill="#16a34a"/>
                        <circle cx="0" cy="71" r="5" fill="#f2c6a0"/>
                        <path d="M-5.6 70.5 a5.6 5.6 0 0 1 11.2 0 z" fill="#f59e0b"/>
                        <rect x="-6.5" y="69.6" width="13" height="1.8" rx=".9" fill="#d97706"/>
                    </g>
                </g>
            </svg>
            <div class="app-loader-title">لحظة واحدة...</div>
            <div class="app-loader-tip"></div>
        </div>`;
    document.addEventListener('DOMContentLoaded', () => document.body.appendChild(overlay));

    const tipEl = () => overlay.querySelector('.app-loader-tip');
    let showTimer = null, tipTimer = null, safety = null;

    function show(message, delay = 0) {
        clearTimeout(showTimer);
        showTimer = setTimeout(() => {
            let i = 0;
            tipEl().textContent = message || TIPS[0];
            clearInterval(tipTimer);
            if (!message) tipTimer = setInterval(() => { tipEl().textContent = TIPS[++i % TIPS.length]; }, 1600);
            overlay.hidden = false;
            requestAnimationFrame(() => overlay.classList.add('is-visible'));
        }, delay);
        // If nothing navigates (e.g. a file download), give the page back.
        clearTimeout(safety);
        safety = setTimeout(reset, 15000);
    }

    function reset() {
        clearTimeout(showTimer); clearInterval(tipTimer); clearTimeout(safety);
        overlay.classList.remove('is-visible');
        overlay.hidden = true;
        document.querySelectorAll('[data-loading-locked]').forEach(b => { b.disabled = false; delete b.dataset.loadingLocked; });
        document.querySelectorAll('form[aria-busy]').forEach(f => f.removeAttribute('aria-busy'));
    }

    function lock(form) {
        const own = form.querySelectorAll('button[type=submit], button:not([type]), input[type=submit]');
        const outside = form.id ? document.querySelectorAll(`[form="${form.id}"][type=submit]`) : [];
        [...own, ...outside].forEach(b => {
            if (b.disabled) return;
            b.dataset.loadingLocked = '1';
            b.disabled = true;
        });
        form.setAttribute('aria-busy', 'true');
    }

    // Bubble phase: runs after inline onsubmit="return confirm(...)" and page scripts, so a cancel is respected.
    document.addEventListener('submit', e => {
        const form = e.target;
        if (e.defaultPrevented || form.hasAttribute('data-no-loading')) return;
        if (form.getAttribute('aria-busy') === 'true') { e.preventDefault(); return; } // already sending
        const pressed = e.submitter;
        const message = (pressed && pressed.dataset.loadingText) || form.dataset.loadingText || '';
        // Disable on the next tick so the pressed button's name/value still goes with the request.
        setTimeout(() => lock(form), 0);
        if ((form.target || '_self') === '_self') show(message, 120);
    });

    // Links that leave the page.
    document.addEventListener('click', e => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if ((a.target && a.target !== '_self') || a.hasAttribute('download') || a.dataset.bsToggle || a.hasAttribute('data-no-loading')) return;
        const href = a.getAttribute('href');
        if (href.startsWith('#') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
        show('', 350);
    });

    window.addEventListener('pageshow', e => { if (e.persisted) reset(); });
    window.appLoader = { show, hide: reset };
})();
