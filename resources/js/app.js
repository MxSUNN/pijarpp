import './bootstrap';
import Chart from 'chart.js/auto';

/* ==========================================================
   Grafik dashboard (lihat dashboard/partials/charts.blade.php)
========================================================== */

// Hijau muda transparan: isi semi-transparan, garis tepi hijau muda solid.
const hijau = '74, 196, 120'; // #4AC478
const hijauIsi = `rgba(${hijau}, 0.4)`;
const hijauGaris = `rgb(${hijau})`;
// Irisan pie: hijau muda yang sama dengan tingkat transparansi berbeda supaya tetap bisa dibedakan.
const warnaGrafik = [0.7, 0.5, 0.35, 0.25, 0.17, 0.1].map((a) => `rgba(${hijau}, ${a})`);

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const jenis = canvas.dataset.chart;
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const data = JSON.parse(canvas.dataset.values || '[]');

    const dataset = jenis === 'bar'
        ? {
            label: 'Pengajuan',
            data,
            backgroundColor: hijauIsi,
            borderColor: hijauGaris,
            borderWidth: 2,
            borderRadius: 6,
            maxBarThickness: 48,
            hoverBackgroundColor: `rgba(${hijau}, 0.75)`, // batang lebih pekat saat disorot
        }
        : {
            data,
            backgroundColor: warnaGrafik,
            borderColor: hijauGaris,
            borderWidth: 1.5,
            hoverOffset: 14,                              // irisan menonjol saat disorot
            hoverBorderWidth: 2.5,
        };

    new Chart(canvas, {
        type: jenis,
        data: { labels, datasets: [dataset] },
        options: {
            maintainAspectRatio: false,
            animation: {
                duration: 900,
                easing: 'easeOutQuart',
                animateRotate: true,                      // pie berputar saat dibuka
                animateScale: true,
            },
            hover: { animationDuration: 250 },
            interaction: { mode: 'nearest', intersect: true },
            onHover: (e, aktif) => {
                e.native.target.style.cursor = aktif.length ? 'pointer' : 'default';
            },
            plugins: {
                legend: { display: jenis !== 'bar', position: 'bottom' },
                tooltip: {
                    backgroundColor: '#173226',
                    padding: 10,
                    cornerRadius: 10,
                    displayColors: jenis !== 'bar',
                },
            },
            scales: jenis === 'bar'
                ? { y: { beginAtZero: true, ticks: { precision: 0 } } }
                : {},
        },
    });
});

/* ==========================================================
   Menu sidebar (mobile)
========================================================== */

document.querySelector('[data-menu]')?.addEventListener('click', () => {
    document.querySelector('.sidebar')?.classList.toggle('open');
});

/* ==========================================================
   Preferensi perangkat
========================================================== */

const bisaHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
const kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/* ==========================================================
   Angka kartu statistik menghitung naik
========================================================== */

if (!kurangiGerak) {
    document.querySelectorAll('.stats .card strong, .stat-card__value').forEach((el) => {
        const teks = el.textContent.trim();
        if (!/^\d+$/.test(teks)) return;

        const target = parseInt(teks, 10);
        if (target === 0) return;

        const durasi = 700;
        const mulai = performance.now();

        function tick(sekarang) {
            const p = Math.min((sekarang - mulai) / durasi, 1);
            const halus = 1 - Math.pow(1 - p, 3);
            el.textContent = Math.round(target * halus);
            if (p < 1) requestAnimationFrame(tick);
        }

        el.textContent = '0';
        requestAnimationFrame(tick);
    });
}

/* ==========================================================
   Kartu interaktif: miring + cahaya mengikuti kursor
========================================================== */

if (bisaHover && !kurangiGerak) {
    document.querySelectorAll('.card, .stat-card, .panel').forEach((el) => {
        const bolehMiring = !el.classList.contains('panel');
        let frame = null;

        el.addEventListener('pointermove', (e) => {
            if (frame) return;

            frame = requestAnimationFrame(() => {
                frame = null;
                const r = el.getBoundingClientRect();
                const x = e.clientX - r.left;
                const y = e.clientY - r.top;

                el.style.setProperty('--mx', x + 'px');
                el.style.setProperty('--my', y + 'px');

                if (bolehMiring) {
                    el.style.setProperty('--rx', ((y / r.height - 0.5) * -8) + 'deg');
                    el.style.setProperty('--ry', ((x / r.width - 0.5) * 8) + 'deg');
                }
            });
        });

        el.addEventListener('pointerleave', () => {
            el.style.setProperty('--rx', '0deg');
            el.style.setProperty('--ry', '0deg');
        });
    });
}
