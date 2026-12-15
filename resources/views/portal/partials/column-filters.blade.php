{{--
    Filter per kolom untuk tabel bertanda data-col-filter.
    Tiap kolom otomatis mendapat pilihan nilai (bila nilainya sedikit) atau kotak cari.
    Kolom "Aksi" dan kolom tombol dilewati. Tidak mengganggu pencarian teks di atas tabel.
--}}
<script>
    (function () {
        const norm = (t) => (t || '').replace(/\s+/g, ' ').trim();

        function init(table) {
            const head = table.tHead && table.tHead.rows[0];
            const body = table.tBodies[0];
            if (!head || !body) return;

            const rows = Array.from(body.rows).filter((r) => r.cells.length === head.cells.length);
            if (rows.length < 2) return;

            const filterRow = document.createElement('tr');
            filterRow.className = 'col-filters';
            const state = [];

            Array.from(head.cells).forEach((th, i) => {
                const cell = document.createElement('th');
                filterRow.appendChild(cell);

                const title = norm(th.childNodes.length ? th.querySelector('span')?.textContent || th.textContent : '');
                const hasControls = rows.some((r) => r.cells[i].querySelector('form, button, a.btn'));

                if (!title || /^aksi$/i.test(title) || th.hasAttribute('data-nofilter') || hasControls) return;

                const values = new Map();
                rows.forEach((r) => {
                    // Teks kolom: baris pertama dari isi sel (nama / label utama)
                    const text = norm(r.cells[i].innerText.split('\n')[0] || r.cells[i].textContent);
                    r.cells[i].dataset.fv = text;
                    if (text) values.set(text, true);
                });

                let control;

                if (values.size >= 1 && values.size <= 25) {
                    control = document.createElement('select');
                    control.setAttribute('data-native', '');
                    control.setAttribute('aria-label', 'Filter ' + title);
                    control.innerHTML = '<option value="">Semua</option>';
                    Array.from(values.keys()).sort((a, b) => a.localeCompare(b, 'id')).forEach((v) => {
                        const o = document.createElement('option');
                        o.value = v;
                        o.textContent = v.length > 48 ? v.slice(0, 47) + '…' : v;
                        control.appendChild(o);
                    });
                } else {
                    control = document.createElement('input');
                    control.type = 'search';
                    control.placeholder = 'Cari ' + title.toLowerCase() + '…';
                    control.setAttribute('aria-label', 'Filter ' + title);
                }

                control.addEventListener('input', apply);
                control.addEventListener('change', apply);
                cell.appendChild(control);
                state.push({ index: i, control, exact: control.tagName === 'SELECT' });
            });

            if (!state.length) return;

            head.parentNode.appendChild(filterRow);

            const info = document.createElement('div');
            info.className = 'col-filter-info';
            info.innerHTML = '<span></span><button type="button" class="col-filter-reset" hidden>Hapus semua filter</button>';
            (table.closest('div[style*="overflow"]') || table).insertAdjacentElement('afterend', info);

            const label = info.querySelector('span');
            const reset = info.querySelector('button');

            function apply() {
                let shown = 0;
                let active = 0;

                state.forEach((s) => {
                    const on = s.control.value.trim() !== '';
                    s.control.classList.toggle('is-active', on);
                    if (on) active++;
                });

                rows.forEach((r) => {
                    const ok = state.every((s) => {
                        const v = s.control.value.trim();
                        if (!v) return true;
                        const cellText = r.cells[s.index].dataset.fv || '';
                        return s.exact ? cellText === v : cellText.toLowerCase().includes(v.toLowerCase())
                            || norm(r.cells[s.index].textContent).toLowerCase().includes(v.toLowerCase());
                    });

                    r.style.display = ok ? '' : 'none';
                    if (ok) shown++;
                });

                label.textContent = active
                    ? 'Menampilkan ' + shown + ' dari ' + rows.length + ' baris (filter kolom aktif)'
                    : '';
                reset.hidden = !active;
            }

            reset.addEventListener('click', () => {
                state.forEach((s) => (s.control.value = ''));
                apply();
            });
        }

        document.querySelectorAll('table[data-col-filter]').forEach(init);
    })();
</script>
