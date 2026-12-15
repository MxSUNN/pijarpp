{{--
    Pemilih mata kuliah dosen (chip + dropdown pencarian).
    Perlu variabel:
      $courses  = semua mata kuliah (koleksi dari tabel courses)
      $selected = array id mata kuliah yang sudah terpilih
    Mengirim: course_ids[] (satu input tersembunyi per mata kuliah) dan has_courses=1
--}}
@php
    $courseData = $courses->map(fn ($c) => [
        'id'      => (int) $c->id,
        'code'    => $c->course_code,
        'name'    => $c->course_name,
        'credits' => $c->credits,
        'program' => $c->study_program,
    ])->values();

    $selectedIds = collect(old('course_ids', $selected))->map(fn ($v) => (int) $v)->values();
@endphp

<div class="wide" id="lecturer-courses">
    <h3 class="cp-title">Mata kuliah yang diampu</h3>
    <p class="muted cp-hint">Cari lalu pilih mata kuliah. Daftar menyesuaikan program studi yang dipilih di atas.</p>

    <input type="hidden" name="has_courses" value="1">
    <div id="cp-values"></div>

    <div class="cp-wrap">
        <div class="cp-box" id="cp-box">
            <div class="cp-chips" id="cp-chips"></div>
            <input type="text"
                   id="cp-search"
                   class="cp-search"
                   autocomplete="off"
                   placeholder="Cari dan tambah mata kuliah...">
        </div>

        <div class="cp-menu" id="cp-menu" hidden></div>
    </div>

    <div class="cp-meta">
        <small class="muted" id="cp-note"></small>
        <small class="cp-count" id="cp-count">0 / 4</small>
    </div>

    @error('course_ids')
        <small class="error">{{ $message }}</small>
    @enderror
</div>

<style>
    #lecturer-courses {
        border-top: 1px solid var(--color-line, #dce5df);
        padding-top: 18px;
        margin-top: 6px;
    }
    #lecturer-courses .cp-title { margin: 0 0 4px; }
    #lecturer-courses .cp-hint { margin: 0 0 12px; }
    #lecturer-courses .cp-wrap { position: relative; }

    #lecturer-courses .cp-box {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        min-height: 52px;
        padding: 8px 12px;
        background: #fff;
        border: 1px solid var(--color-line, #dce5df);
        border-radius: 14px;
        cursor: text;
        transition: border-color 0.2s, box-shadow 0.2s;
    }
    #lecturer-courses .cp-box:focus-within {
        border-color: var(--color-pijar, #194D35);
        box-shadow: 0 0 0 4px rgba(25, 77, 53, 0.12);
    }

    #lecturer-courses .cp-chips { display: contents; }

    #lecturer-courses .cp-chip {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 6px 8px 6px 12px;
        background: #e8f1ec;
        color: var(--color-pijar, #194D35);
        border-radius: 999px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.2;
    }
    #lecturer-courses .cp-chip small {
        font-weight: 500;
        opacity: 0.7;
    }
    #lecturer-courses .cp-chip button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 20px;
        height: 20px;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: transparent;
        color: inherit;
        font-size: 14px;
        line-height: 1;
        cursor: pointer;
        transition: background 0.15s, color 0.15s;
    }
    #lecturer-courses .cp-chip button:hover {
        background: var(--color-suar, #E98A35);
        color: #fff;
    }

    #lecturer-courses .cp-search {
        flex: 1;
        min-width: 180px;
        padding: 6px 4px;
        border: 0;
        outline: none;
        background: transparent;
        font: inherit;
        color: inherit;
    }
    #lecturer-courses .cp-search:disabled { cursor: not-allowed; }

    #lecturer-courses .cp-menu {
        position: absolute;
        left: 0;
        right: 0;
        top: calc(100% + 6px);
        z-index: 20;
        max-height: 260px;
        overflow-y: auto;
        padding: 6px;
        background: #fff;
        border: 1px solid var(--color-line, #dce5df);
        border-radius: 14px;
        box-shadow: 0 14px 34px rgba(23, 50, 38, 0.14);
    }
    #lecturer-courses .cp-menu[hidden] { display: none; }

    #lecturer-courses .cp-option {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        cursor: pointer;
        font-size: 14px;
    }
    #lecturer-courses .cp-option small { opacity: 0.65; white-space: nowrap; }
    #lecturer-courses .cp-option.is-active,
    #lecturer-courses .cp-option:hover {
        background: #f1f7f3;
        box-shadow: inset 3px 0 0 var(--color-suar, #E98A35);
    }
    #lecturer-courses .cp-empty {
        padding: 12px;
        font-size: 13px;
        color: var(--color-muted, #68786f);
    }

    #lecturer-courses .cp-meta {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        margin-top: 8px;
    }
    #lecturer-courses .cp-count { font-weight: 700; color: var(--color-muted, #68786f); }
    #lecturer-courses .cp-count.is-full { color: var(--color-suar-dark, #d87520); }
</style>

<script>
    (function () {
        const MAX = 4;

        const courses = @json($courseData);
        let selected = @json($selectedIds);

        const wrap = document.getElementById('lecturer-courses');
        const form = wrap.closest('form');
        const prodi = form.querySelector('[name="study_program"]');

        const box = document.getElementById('cp-box');
        const chips = document.getElementById('cp-chips');
        const search = document.getElementById('cp-search');
        const menu = document.getElementById('cp-menu');
        const values = document.getElementById('cp-values');
        const note = document.getElementById('cp-note');
        const count = document.getElementById('cp-count');

        let activeIndex = 0;
        let visibleOptions = [];

        const norm = function (v) { return (v || '').trim().toLowerCase(); };
        const byId = function (id) { return courses.find(function (c) { return c.id === id; }); };
        const prodiOf = function (c) { return norm(c.program) === norm(prodi.value); };

        // Buang pilihan yang bukan milik program studi yang sedang dipilih
        function dropForeign() {
            selected = selected.filter(function (id) {
                const c = byId(id);
                return c && prodiOf(c);
            });
        }

        function renderChips() {
            chips.innerHTML = '';
            values.innerHTML = '';

            selected.forEach(function (id) {
                const c = byId(id);
                if (!c) return;

                const chip = document.createElement('span');
                chip.className = 'cp-chip';

                const label = document.createElement('span');
                label.textContent = c.name;

                const sks = document.createElement('small');
                sks.textContent = c.credits + ' SKS';

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.setAttribute('aria-label', 'Hapus ' + c.name);
                remove.textContent = '\u00d7';
                remove.addEventListener('click', function (e) {
                    e.stopPropagation();
                    selected = selected.filter(function (x) { return x !== id; });
                    refresh();
                    search.focus();
                });

                chip.appendChild(label);
                chip.appendChild(sks);
                chip.appendChild(remove);
                chips.appendChild(chip);

                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'course_ids[]';
                input.value = id;
                values.appendChild(input);
            });

            count.textContent = selected.length + ' / ' + MAX;
            count.classList.toggle('is-full', selected.length >= MAX);
        }

        function renderMenu() {
            const q = norm(search.value);

            visibleOptions = courses.filter(function (c) {
                if (!prodiOf(c)) return false;
                if (selected.indexOf(c.id) !== -1) return false;
                if (!q) return true;
                return norm(c.name).indexOf(q) !== -1 || norm(c.code).indexOf(q) !== -1;
            });

            if (activeIndex >= visibleOptions.length) activeIndex = 0;

            menu.innerHTML = '';

            if (!visibleOptions.length) {
                const empty = document.createElement('div');
                empty.className = 'cp-empty';
                empty.textContent = q
                    ? 'Tidak ada mata kuliah yang cocok.'
                    : 'Semua mata kuliah program studi ini sudah dipilih.';
                menu.appendChild(empty);
                return;
            }

            visibleOptions.forEach(function (c, i) {
                const opt = document.createElement('div');
                opt.className = 'cp-option' + (i === activeIndex ? ' is-active' : '');

                const name = document.createElement('span');
                name.textContent = c.name;

                const meta = document.createElement('small');
                meta.textContent = c.code + ' \u00b7 ' + c.credits + ' SKS';

                opt.appendChild(name);
                opt.appendChild(meta);

                // mousedown (bukan click) supaya kolom pencarian tidak kehilangan fokus dulu
                opt.addEventListener('mousedown', function (e) {
                    e.preventDefault();
                    add(c.id);
                });
                menu.appendChild(opt);
            });
        }

        function refreshState() {
            const hasProdi = norm(prodi.value) !== '';
            const full = selected.length >= MAX;

            search.disabled = !hasProdi || full;

            if (!hasProdi) {
                search.placeholder = 'Pilih program studi terlebih dahulu...';
                note.textContent = '';
            } else if (full) {
                search.placeholder = '';
                note.textContent = 'Batas maksimal ' + MAX + ' mata kuliah tercapai. Hapus salah satu untuk menambah lainnya.';
            } else {
                search.placeholder = selected.length ? 'Tambah mata kuliah lain...' : 'Cari dan tambah mata kuliah...';
                note.textContent = '';
            }
        }

        function openMenu() {
            if (search.disabled) return;
            renderMenu();
            menu.hidden = false;
        }

        function closeMenu() {
            menu.hidden = true;
        }

        function refresh() {
            renderChips();
            refreshState();
            if (menu.hidden || search.disabled) {
                closeMenu();
            } else {
                renderMenu();
            }
        }

        function add(id) {
            if (selected.length >= MAX || selected.indexOf(id) !== -1) return;
            selected.push(id);
            search.value = '';
            activeIndex = 0;
            refresh();
            if (selected.length >= MAX) closeMenu();
        }

        box.addEventListener('click', function () { search.focus(); });
        search.addEventListener('focus', openMenu);
        search.addEventListener('input', function () { activeIndex = 0; openMenu(); });

        search.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown') {
                e.preventDefault();
                openMenu();
                if (visibleOptions.length) activeIndex = (activeIndex + 1) % visibleOptions.length;
                renderMenu();
            } else if (e.key === 'ArrowUp') {
                e.preventDefault();
                openMenu();
                if (visibleOptions.length) activeIndex = (activeIndex - 1 + visibleOptions.length) % visibleOptions.length;
                renderMenu();
            } else if (e.key === 'Enter') {
                e.preventDefault(); // jangan kirim form
                if (!menu.hidden && visibleOptions[activeIndex]) add(visibleOptions[activeIndex].id);
            } else if (e.key === 'Escape') {
                closeMenu();
            } else if (e.key === 'Backspace' && search.value === '' && selected.length) {
                selected.pop();
                refresh();
            }
        });

        document.addEventListener('click', function (e) {
            if (!wrap.contains(e.target)) closeMenu();
        });

        function onProdiChange() {
            dropForeign();
            search.value = '';
            refresh();
        }
        prodi.addEventListener('input', onProdiChange);
        prodi.addEventListener('change', onProdiChange);

        dropForeign();
        refresh();
    })();
</script>
