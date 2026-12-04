import './bootstrap';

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