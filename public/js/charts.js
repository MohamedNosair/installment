/* Shared Chart.js setup for the dashboards (RTL, Arabic, light theme). */
(function () {
    if (!window.Chart) return;

    const css = getComputedStyle(document.documentElement);
    const font = css.getPropertyValue('--bs-body-font-family').trim() || 'IBM Plex Sans Arabic, sans-serif';

    Chart.defaults.font.family = font;
    Chart.defaults.font.size = 12;
    Chart.defaults.color = '#64748b';

    const fmt = (v, money) => money
        ? new Intl.NumberFormat('en-US', { maximumFractionDigits: 0 }).format(v) + ' ج.م'
        : new Intl.NumberFormat('en-US').format(v);

    /**
     * renderBarChart('canvasId', { labels, datasets: [{ label, data, color }], money, stacked, horizontal, emptyText })
     * Bars on one shared value axis, laid out right-to-left.
     */
    window.renderBarChart = function (id, cfg) {
        const el = document.getElementById(id);
        if (!el) return;
        const multi = cfg.datasets.length > 1;

        // Nothing to plot yet: say so instead of drawing an empty grid.
        if (cfg.datasets.every(d => d.data.every(v => !v))) {
            el.parentElement.innerHTML = '<div class="chart-empty"><i class="bi bi-bar-chart"></i><div>' +
                (cfg.emptyText || 'لا توجد بيانات في آخر 6 شهور') + '</div></div>';
            return;
        }

        const stacked = !!cfg.stacked;
        const horizontal = !!cfg.horizontal;
        const grouped = multi && !stacked;
        const last = cfg.datasets.length - 1;
        // Category axis = months / names; value axis = amounts. RTL: categories and growth run right-to-left.
        const cat = { reverse: !horizontal, stacked, grid: { display: false }, border: { color: '#e5e7eb' },
            position: horizontal ? 'right' : 'bottom', ticks: { color: '#334155', font: { weight: 500 }, autoSkip: false } };
        const val = { reverse: horizontal, stacked, beginAtZero: true, position: horizontal ? 'bottom' : 'right',
            grid: { color: '#eef0f4', drawTicks: false }, border: { display: false },
            ticks: { padding: 8, maxTicksLimit: 5, precision: cfg.money ? undefined : 0, callback: v => fmt(v, false) } };

        new Chart(el, {
            type: 'bar',
            data: {
                labels: cfg.labels,
                datasets: cfg.datasets.map((d, i) => ({
                    label: d.label,
                    data: d.data,
                    backgroundColor: d.color,
                    hoverBackgroundColor: d.color,
                    // Rounded data-end only; stacked segments get a 2px surface gap and only the top one is rounded.
                    borderRadius: stacked && i !== last ? 0 : 4,
                    borderSkipped: 'start',
                    borderWidth: stacked && i > 0 ? 2 : 0,
                    borderColor: '#ffffff',
                    maxBarThickness: grouped ? 22 : (horizontal ? 22 : 32),
                    categoryPercentage: grouped ? 0.62 : (horizontal ? 0.7 : 0.55),
                    barPercentage: grouped ? 0.86 : 1,
                })),
            },
            options: {
                indexAxis: horizontal ? 'y' : 'x',
                // Bars only grow along the value axis; no sideways slide on first paint.
                animations: { x: { duration: horizontal ? 600 : 0 }, y: { duration: horizontal ? 0 : 600 }, base: { duration: 0 } },
                responsive: true,
                maintainAspectRatio: false,
                locale: 'en-US',
                interaction: { mode: 'index', intersect: false, axis: horizontal ? 'y' : 'x' },
                layout: { padding: { top: 8 } },
                scales: horizontal ? { y: cat, x: val } : { x: cat, y: val },
                plugins: {
                    legend: {
                        display: multi,
                        position: 'top',
                        align: 'start',
                        rtl: true,
                        labels: { usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, boxHeight: 10, padding: 16, color: '#334155' },
                    },
                    tooltip: {
                        rtl: true,
                        textDirection: 'rtl',
                        backgroundColor: '#0f172a',
                        titleColor: '#fff',
                        bodyColor: '#e2e8f0',
                        padding: 12,
                        cornerRadius: 8,
                        boxPadding: 6,
                        usePointStyle: true,
                        callbacks: {
                            label: c => ` ${c.dataset.label}: ${fmt(horizontal ? c.parsed.x : c.parsed.y, cfg.money)}`,
                            footer: items => stacked && items.length > 1
                                ? 'الإجمالي: ' + fmt(items.reduce((t, it) => t + (horizontal ? it.parsed.x : it.parsed.y), 0), cfg.money)
                                : '',
                        },
                        footerColor: '#fff',
                        footerFont: { weight: 600 },
                    },
                },
            },
        });
    };

    /**
     * renderDonutChart('canvasId', { slices: [{ label, value, color }], money: true })
     * Ring with a 2px surface gap between slices; the center text is HTML laid over it.
     */
    window.renderDonutChart = function (id, cfg) {
        const el = document.getElementById(id);
        if (!el) return;
        const slices = cfg.slices.filter(s => s.value > 0);
        const empty = slices.length === 0;

        new Chart(el, {
            type: 'doughnut',
            data: {
                labels: empty ? ['—'] : slices.map(s => s.label),
                datasets: [{
                    data: empty ? [1] : slices.map(s => s.value),
                    backgroundColor: empty ? ['#eef0f4'] : slices.map(s => s.color),
                    hoverBackgroundColor: empty ? ['#eef0f4'] : slices.map(s => s.color),
                    borderColor: '#ffffff',
                    borderWidth: slices.length > 1 ? 2 : 0,
                    borderRadius: slices.length > 1 ? 4 : 0,
                    hoverOffset: 4,
                }],
            },
            options: {
                cutout: '74%',
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: 6 },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        enabled: !empty,
                        rtl: true,
                        textDirection: 'rtl',
                        backgroundColor: '#0f172a',
                        bodyColor: '#e2e8f0',
                        padding: 10,
                        cornerRadius: 8,
                        boxPadding: 6,
                        usePointStyle: true,
                        callbacks: { label: c => ` ${c.label}: ${fmt(c.parsed, cfg.money)}` },
                    },
                },
            },
        });
    };
})();
