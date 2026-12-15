{{--
    Kotak pencarian untuk tabel di panel yang sama.
    Baris yang dapat dicari diberi atribut data-search-row; yang dicari adalah tiga kolom pertama.

    placeholder : teks petunjuk
    form        : (opsional) id form filter, supaya kata kunci ikut terkirim
--}}
<div style="position:relative;margin-bottom:14px">
    <svg
        aria-hidden="true"
        viewBox="0 0 24 24"
        width="18"
        height="18"
        fill="none"
        stroke="#6b7f75"
        stroke-width="2"
        stroke-linecap="round"
        style="position:absolute;left:14px;top:50%;transform:translateY(-50%);pointer-events:none"
    >
        <circle cx="11" cy="11" r="7" />
        <path d="m20 20-4-4" />
    </svg>
    <input
        type="search"
        class="input"
        id="table-search"
        name="q"
        @isset($form) form="{{ $form }}" @endisset
        value="{{ is_string(request()->query('q')) ? request()->query('q') : '' }}"
        placeholder="{{ $placeholder }}"
        aria-label="Cari data"
        autocomplete="off"
        style="padding-left:42px"
    >
</div>

<script>
    // Saring baris saat mengetik: semua kata harus ada di baris tersebut
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('table-search');
        const clean = function (s) { return s.toLowerCase().replace(/[_\s]+/g, ' ').trim(); };

        const rows = Array.from(document.querySelectorAll('[data-search-row]')).map(function (tr) {
            const text = Array.from(tr.cells).slice(0, 3).map(function (td) { return td.textContent; });
            return { tr: tr, text: clean(text.join(' ')) };
        });

        if (rows.length === 0) return;

        const empty = rows[0].tr.parentNode.insertRow();
        const cell = empty.insertCell();
        cell.colSpan = rows[0].tr.cells.length;
        cell.className = 'muted';
        cell.textContent = 'Tidak ada data yang cocok dengan pencarian.';

        function search() {
            const words = clean(input.value).split(' ');
            let found = 0;

            rows.forEach(function (row) {
                const match = words.every(function (w) { return row.text.includes(w); });
                row.tr.hidden = !match;
                if (match) found++;
            });

            empty.hidden = found > 0;
        }

        input.addEventListener('input', search);
        search();
    });
</script>
