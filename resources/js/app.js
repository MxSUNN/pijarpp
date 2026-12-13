import './bootstrap';
import './ui-modern';
import Chart, { Tooltip } from 'chart.js/auto';

Chart.defaults.font.family = '"Titillium Web", ui-sans-serif, system-ui, sans-serif';

/*
 * Posisi tooltip "samping": gelembung muncul di sebelah kelompok batang,
 * tidak menutupi batangnya. Di kanan kalau muat, kalau tidak di kiri.
 */
Tooltip.positioners.samping = function (items) {
    const batang = items
        .map((i) => i.element)
        .filter((b) => Number.isFinite(b.x) && Number.isFinite(b.y) && Number.isFinite(b.base));
    if (!batang.length) return false;

    const kanan = Math.max(...batang.map((b) => b.x + b.width / 2));
    const kiri = Math.min(...batang.map((b) => b.x - b.width / 2));
    const atas = Math.min(...batang.map((b) => b.y));
    const y = (atas + batang[0].base) / 2; // tengah batang tertinggi

    const area = this.chart.chartArea;
    const lebarTooltip = this.width || 170;
    const jarak = 10;

    return kanan + jarak + lebarTooltip <= area.right + 30
        ? { x: kanan + jarak, y, xAlign: 'left', yAlign: 'center' }
        : { x: kiri - jarak, y, xAlign: 'right', yAlign: 'center' };
};

/* ==========================================================
   Grafik dashboard (lihat dashboard/partials/charts.blade.php)
========================================================== */

// Satu warna per status, dipakai bersama oleh pie dan bar supaya keduanya cocok.
// Isi transparan + garis tepi solid. "Perlu revisi" oranye, sisanya nuansa hijau muda.
const warnaStatus = {
    approved:          '74, 196, 120',  // hijau muda   - Disetujui
    revision_required: '232, 137, 58',  // oranye       - Perlu revisi
    submitted:         '120, 205, 160', // hijau pucat  - Diajukan
    under_review:      '46, 150, 100',  // hijau tua    - Ditinjau
    rejected:          '200, 80, 70',   // merah bata   - Ditolak
    assigned:          '74, 196, 120',  // hijau muda   - Sudah ada mitra
    not_assigned:      '232, 137, 58',  // oranye       - Belum ada mitra
};
const hijau = warnaStatus.approved;
const warnaCadangan = [0.7, 0.5, 0.35, 0.25, 0.17, 0.1].map((a) => `rgba(${hijau}, ${a})`);

const isi = (key, i, a = 0.45) => (warnaStatus[key] ? `rgba(${warnaStatus[key]}, ${a})` : warnaCadangan[i % warnaCadangan.length]);
const garis = (key) => `rgb(${warnaStatus[key] ?? hijau})`;

document.querySelectorAll('canvas[data-chart]').forEach((canvas) => {
    const jenis = canvas.dataset.chart;
    const labels = JSON.parse(canvas.dataset.labels || '[]');
    const data = JSON.parse(canvas.dataset.values || '[]');
    const keys = JSON.parse(canvas.dataset.keys || '[]');
    const series = JSON.parse(canvas.dataset.series || '[]');
    const bertumpuk = jenis === 'bar' && series.length > 0;

    // Lebar kelompok batang disesuaikan dengan jumlah batangnya, supaya batang-batang
    // satu kelompok berdampingan rapat di bawah labelnya (tidak terpencar jauh).
    const lebarBatang = 40;
    const jarakBatang = 90; // jarak lega antar batang status, seperti grafik Kaprodi
    const jumlahBatang = bertumpuk ? series.length : 1;
    const lebarKelompok = (lebarArea) => {
        const ruangPerLabel = Math.max(lebarArea, 1) / Math.max(labels.length, 1);
        return Math.min(0.9, (jumlahBatang * (lebarBatang + jarakBatang)) / ruangPerLabel);
    };
    const lebarAwal = (canvas.parentElement?.clientWidth || 600) - 50; // kurangi sumbu Y

    const datasets = jenis === 'bar'
        // Bar: satu batang per status di setiap kelompok.
        ? (bertumpuk ? series : [{ key: 'approved', label: 'Pengajuan', data }]).map((s, i) => ({
            label: s.label,
            // 0 → null + skipNull: status yang kosong tidak memakan tempat,
            // jadi batang yang ada tetap di tengah di bawah labelnya.
            data: s.data.map((v) => (v > 0 ? v : null)),
            skipNull: true,
            backgroundColor: isi(s.key, i),
            borderColor: garis(s.key),
            borderWidth: 2,
            borderRadius: 6,
            maxBarThickness: lebarBatang,
            barPercentage: lebarBatang / (lebarBatang + jarakBatang), // sisa ruang = jarak antar batang status
            categoryPercentage: lebarKelompok(lebarAwal),              // dihitung ulang saat ukuran berubah
            hoverBackgroundColor: isi(s.key, i, 0.75), // lebih pekat saat disorot
        }))
        : [{
            data,
            backgroundColor: keys.map((k, i) => isi(k, i, 0.6)),
            borderColor: keys.map((k) => garis(k)),
            borderWidth: 1.5,
            hoverOffset: 14,                            // irisan menonjol saat disorot
            hoverBorderWidth: 2.5,
        }];

    new Chart(canvas, {
        type: jenis,
        data: { labels, datasets },
        options: {
            maintainAspectRatio: false,
            // Saat layar / zoom berubah, hitung ulang lebar kelompok batang.
            onResize: (chart, ukuran) => {
                if (jenis !== 'bar') return;
                chart.data.datasets.forEach((d) => { d.categoryPercentage = lebarKelompok(ukuran.width - 50); });
            },
            animation: {
                duration: 900,
                easing: 'easeOutQuart',
                animateRotate: true,                    // pie berputar saat dibuka
                animateScale: true,
            },
            hover: { animationDuration: 250 },
            // Bar: tooltip menampilkan semua status dalam satu batang sekaligus.
            interaction: jenis === 'bar' ? { mode: 'index', intersect: false } : { mode: 'nearest', intersect: true },
            onHover: (e, aktif) => {
                e.native.target.style.cursor = aktif.length ? 'pointer' : 'default';
            },
            plugins: {
                legend: {
                    display: jenis !== 'bar' || bertumpuk,
                    position: 'bottom',
                    labels: { usePointStyle: true, pointStyle: 'circle', boxWidth: 8, boxHeight: 8 }, // titik, bukan kotak
                },
                tooltip: {
                    position: jenis === 'bar' ? 'samping' : 'average', // bar: di samping batang
                    caretSize: 7,
                    backgroundColor: '#173226',
                    padding: 10,
                    cornerRadius: 10,
                    displayColors: true,
                    usePointStyle: true,
                    // Sembunyikan status yang nilainya 0 di batang itu.
                    filter: (item) => jenis !== 'bar' || item.raw > 0,
                    callbacks: jenis === 'bar' && bertumpuk
                        ? { footer: (items) => `Total: ${data[items[0]?.dataIndex] ?? 0}` }
                        : {},
                },
            },
            scales: jenis === 'bar'
                ? {
                    // Batang per status berdiri sendiri-sendiri (berdampingan), tidak ditumpuk.
                    x: { stacked: false },
                    y: { stacked: false, beginAtZero: true, ticks: { precision: 0 } },
                }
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

/* Keping kaca langsung meluncur ke menu yang diklik */
const sidebarEl = document.querySelector('.sidebar');

const bersihkanPindah = () => {
    document.body.classList.remove('is-leaving');
    document.querySelector('.nav-pill')?.remove();
    sidebarEl?.querySelectorAll('.pill-pergi, .pill-tujuan')
        .forEach((el) => el.classList.remove('pill-pergi', 'pill-tujuan'));
};

sidebarEl?.querySelectorAll('.nav a').forEach((link) => {
    link.addEventListener('click', (event) => {
        // Ctrl/Shift/klik tengah membuka tab baru, jadi tidak perlu animasi
        if (event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
            return;
        }

        bersihkanPindah();
        document.body.classList.add('is-leaving');

        const asal = sidebarEl.querySelector('.nav a.active');

        if (!asal || asal === link || !asal.offsetHeight || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const posisi = (el) => {
            const m = el.getBoundingClientRect();
            const s = sidebarEl.getBoundingClientRect();

            return {
                left: `${m.left - s.left}px`,
                top: `${m.top - s.top + sidebarEl.scrollTop}px`,
                width: `${m.width}px`,
                height: `${m.height}px`,
            };
        };

        const dari = posisi(asal);
        const ke = posisi(link);
        const keping = document.createElement('span');

        keping.className = 'nav-pill';
        keping.setAttribute('aria-hidden', 'true');
        sidebarEl.appendChild(keping);
        asal.classList.add('pill-pergi');
        link.classList.add('pill-tujuan');

        keping.animate([dari, ke], { duration: 220, easing: 'ease-out', fill: 'forwards' });
    });
});

// Saat kembali lewat tombol Back, kembalikan tampilan semula
window.addEventListener('pageshow', bersihkanPindah);
