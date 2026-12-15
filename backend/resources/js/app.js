import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Theme toggle persisted per browser
const applyTheme = (t) => document.documentElement.classList.toggle('dark', t === 'dark');
applyTheme(localStorage.getItem('hgrm-theme') ?? 'dark');
window.toggleTheme = () => {
    const next = document.documentElement.classList.contains('dark') ? 'light' : 'dark';
    localStorage.setItem('hgrm-theme', next);
    applyTheme(next);
};

// Client-side idle warning mirrors the server session timeout (NFFRQ010)
const idleMinutes = Number(document.querySelector('meta[name="idle-minutes"]')?.content ?? 0);
if (idleMinutes > 0 && document.querySelector('form#logout-form')) {
    let timer;
    const reset = () => {
        clearTimeout(timer);
        timer = setTimeout(() => document.querySelector('form#logout-form').submit(), idleMinutes * 60 * 1000);
    };
    ['click', 'keydown', 'mousemove', 'touchstart'].forEach((e) => window.addEventListener(e, reset, { passive: true }));
    reset();
}

const palette = ['#14b88a', '#6f5cf6', '#38bdf8', '#f59e0b', '#f43f5e', '#a3e635', '#e879f9', '#94a3b8'];
window.hgrmChart = (el, type, labels, datasets, opts = {}) => {
    const dark = document.documentElement.classList.contains('dark');
    const grid = dark ? 'rgba(255,255,255,0.06)' : 'rgba(15,23,42,0.06)';
    const text = dark ? '#94a3b8' : '#64748b';
    return new Chart(el, {
        type,
        data: {
            labels,
            datasets: datasets.map((d, i) => ({
                borderWidth: type === 'line' ? 2 : 0,
                tension: 0.35,
                fill: type === 'line',
                pointRadius: 0,
                borderRadius: 6,
                backgroundColor: type === 'doughnut' ? palette : (type === 'line' ? palette[i] + '22' : palette[i]),
                borderColor: palette[i],
                ...d,
            })),
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: type === 'doughnut' ? '72%' : undefined,
            plugins: { legend: { display: type === 'doughnut' || datasets.length > 1, position: 'bottom', labels: { color: text, boxWidth: 10, usePointStyle: true } } },
            scales: type === 'doughnut' ? {} : {
                x: { grid: { display: false }, ticks: { color: text } },
                y: { grid: { color: grid }, ticks: { color: text, precision: 0 }, beginAtZero: true },
            },
            ...opts,
        },
    });
};

Alpine.start();

// Case map (Leaflet). District circles scale with case counts; colour shows the overdue share.
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

window.hgrmMap = (el, { districts, points, tileUrl, attribution }) => {
    const map = L.map(el, { scrollWheelZoom: true }).setView([-13.25, 34.3], 6);
    L.tileLayer(tileUrl, { maxZoom: 18, attribution }).addTo(map);
    const max = Math.max(1, ...districts.map((d) => d.total));
    const bounds = [];
    districts.forEach((d) => {
        const share = d.open ? d.overdue / d.open : 0;
        const color = d.overdue === 0 ? '#10b981' : share > 0.2 ? '#f43f5e' : '#f59e0b';
        L.circleMarker([d.lat, d.lng], { radius: 8 + 22 * Math.sqrt(d.total / max), color, weight: 2, fillColor: color, fillOpacity: 0.35 })
            .bindPopup(`<strong>${d.name}</strong><br>${d.total} case(s), ${d.open} open, ${d.overdue} overdue<br><a href="/cases?district_id=${d.id}">Open case list</a>`)
            .addTo(map);
        bounds.push([d.lat, d.lng]);
    });
    points.forEach((p) => {
        const link = document.createElement('a');
        link.href = p.url;
        link.textContent = p.ref;
        const box = document.createElement('div');
        box.append(link, document.createElement('br'), p.status.replace(/_/g, ' '));
        L.circleMarker([p.lat, p.lng], { radius: 4, color: '#38bdf8', weight: 1, fillOpacity: 0.8 }).bindPopup(box).addTo(map);
        bounds.push([p.lat, p.lng]);
    });
    if (bounds.length > 1) map.fitBounds(bounds, { padding: [30, 30], maxZoom: 9 });
    return map;
};
