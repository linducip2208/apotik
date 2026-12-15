<script>
(function () {
    const root = document.documentElement;
    const cssVar = (name, fallback) => (getComputedStyle(root).getPropertyValue(name) || '').trim() || fallback;
    const hexToRgba = (color, alpha) => {
        const c = String(color || '').trim();
        if (/^#[0-9a-fA-F]{3}$/.test(c)) {
            const r = parseInt(c[1] + c[1], 16), g = parseInt(c[2] + c[2], 16), b = parseInt(c[3] + c[3], 16);
            return `rgba(${r},${g},${b},${alpha})`;
        }
        if (/^#[0-9a-fA-F]{6}$/.test(c)) {
            const n = parseInt(c.slice(1), 16);
            return `rgba(${(n >> 16) & 255},${(n >> 8) & 255},${n & 255},${alpha})`;
        }
        return c;
    };
    const fmtRp = v => 'Rp ' + Number(v || 0).toLocaleString('id-ID');
    const brand = cssVar('--app-primary', '#4F46E5');
    const accent = cssVar('--app-accent', '#06B6D4');
    const teal = cssVar('--app-teal', '#0D9488');
    const warning = cssVar('--app-warning', '#D97706');
    const violet = cssVar('--app-violet', '#7C3AED');
    const border = cssVar('--app-border', '#E6EAF4');
    const muted = cssVar('--app-muted', '#64748B');

    if (window.Chart) {
        Chart.defaults.font.family = "'Inter', system-ui, sans-serif";
        Chart.defaults.color = muted;

        const c1 = document.getElementById('dashRevenue');
        if (c1) {
            const ctx = c1.getContext('2d');
            const g = ctx.createLinearGradient(0, 0, 0, 340);
            g.addColorStop(0, hexToRgba(brand, 0.22));
            g.addColorStop(1, hexToRgba(brand, 0));
            new Chart(c1, {
                type: 'line',
                data: {
                    labels: @json($labels),
                    datasets: [
                        { label: 'Periode ini', data: @json($thisPeriod), borderColor: brand, backgroundColor: g, fill: true, tension: 0.4, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 4, borderWidth: 2.5 },
                        { label: 'Periode lalu', data: @json($prevPeriod), borderColor: '#94A3B8', borderDash: [5, 5], fill: false, tension: 0.4, cubicInterpolationMode: 'monotone', pointRadius: 0, borderWidth: 1.5 }
                    ]
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { intersect: false, mode: 'index' },
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: c => ' ' + c.dataset.label + ': ' + fmtRp(c.parsed.y) } }
                    },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 8, font: { size: 10 } }, border: { display: false } },
                        y: { grid: { color: border }, border: { display: false }, ticks: { font: { size: 10 }, callback: v => (v >= 1e6 ? (v / 1e6).toFixed(1).replace('.0', '') + 'jt' : (v >= 1e3 ? (v / 1e3) + 'rb' : v)) } }
                    }
                }
            });
        }

        const c2 = document.getElementById('salesByOutlet');
        if (c2) {
            const names = @json($outletNames);
            const totals = @json($outletTotals);
            new Chart(c2, {
                type: 'doughnut',
                data: {
                    labels: names.length ? names : ['Belum ada data'],
                    datasets: [{
                        data: totals.length ? totals : [1],
                        backgroundColor: totals.length ? [brand, accent, teal, warning, violet] : [border],
                        borderWidth: 0,
                        hoverOffset: totals.length ? 4 : 0
                    }]
                },
                options: { maintainAspectRatio: false, cutout: '72%', plugins: { legend: { display: false }, tooltip: { enabled: totals.length > 0, callbacks: { label: c => ' ' + c.label + ': ' + fmtRp(c.parsed) } } } }
            });
        }

        const c3 = document.getElementById('hourlySales');
        if (c3) {
            new Chart(c3, {
                type: 'bar',
                data: {
                    labels: @json($hourLabels),
                    datasets: [{ data: @json($hourData), backgroundColor: hexToRgba(brand, 0.82), hoverBackgroundColor: brand, borderRadius: 6, maxBarThickness: 18 }]
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => ' ' + fmtRp(c.parsed.y) } } },
                    scales: {
                        x: { grid: { display: false }, ticks: { font: { size: 9 }, maxRotation: 0, autoSkip: true, maxTicksLimit: 7 }, border: { display: false } },
                        y: { grid: { color: border }, border: { display: false }, ticks: { font: { size: 10 }, callback: v => (v >= 1e6 ? (v / 1e6) + 'jt' : (v >= 1e3 ? (v / 1e3) + 'rb' : v)) } }
                    }
                }
            });
        }

        const spark = (id, data, color) => {
            const el = document.getElementById(id);
            if (!el) return;
            const ctx = el.getContext('2d');
            const g = ctx.createLinearGradient(0, 0, 0, 46);
            g.addColorStop(0, hexToRgba(color, 0.2));
            g.addColorStop(1, hexToRgba(color, 0));
            new Chart(el, {
                type: 'line',
                data: { labels: data.map((_, i) => i), datasets: [{ data, borderColor: color, backgroundColor: g, fill: true, tension: 0.35, borderWidth: 2, pointRadius: 0 }] },
                options: { maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: false } }, scales: { x: { display: false }, y: { display: false } }, animation: false }
            });
        };
        spark('sparkRev', @json(array_values($sparkRev ?: [0])), brand);
        spark('sparkCount', @json(array_values($thisPeriod ?: [0])).slice(-10), accent);
        spark('sparkAvg', @json(array_values($thisPeriod ?: [0])).slice(-10).map(v => v > 0 ? v / Math.max(1, @json($todayCount)) : 0), teal);
        spark('sparkMargin', @json(array_values($marginSpark ?? [0])), warning);
    }

    // Toggle terang/gelap tanpa menghapus preferensi customizer lain.
    document.querySelectorAll('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
        const next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-bs-theme', next);
        try {
            const prefs = JSON.parse(localStorage.getItem('posretail.theme') || '{}');
            prefs.mode = next;
            localStorage.setItem('posretail.theme', JSON.stringify(prefs));
        } catch (e) {}
    }));
})();
</script>
