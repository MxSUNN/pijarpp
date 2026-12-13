/* Dropdown & kalender modern. Elemen asli tetap dipakai, jadi nilai form tidak berubah. */
(function () {
  const BULAN = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
  const HARI = ['Min','Sen','Sel','Rab','Kam','Jum','Sab'];
  const CHEVRON = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>';
  const CAL = '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/></svg>';
  let open = null, uid = 0;

  const h = (tag, cls, text) => { const e = document.createElement(tag); if (cls) e.className = cls; if (text != null) e.textContent = text; return e; };
  const iso = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  const parse = s => { if (!s) return null; const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
  const pretty = s => { const d = parse(s); return d.getDate() + ' ' + BULAN[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear(); };
  const emit = el => ['input', 'change'].forEach(t => el.dispatchEvent(new Event(t, { bubbles: true })));

  function place() {
    if (!open) return;
    const { pop, btn } = open;
    pop.style.maxHeight = ''; pop.style.left = '0px'; pop.style.top = '0px';
    if (open.match) pop.style.minWidth = btn.offsetWidth + 'px';
    pop.style.maxWidth = (innerWidth - 16) + 'px';
    const r = btn.getBoundingClientRect(), base = pop.getBoundingClientRect();
    const below = innerHeight - r.bottom - 16, above = r.top - 16, need = pop.scrollHeight + 2;
    const up = need > below && above > below;
    const height = Math.min(need, up ? above : below);
    pop.style.maxHeight = height + 'px';
    const x = Math.max(8, Math.min(r.left, innerWidth - pop.offsetWidth - 8));
    const y = up ? r.top - height - 8 : r.bottom + 8;
    // base dipakai agar posisi tetap benar di dalam modal yang memakai transform
    pop.style.left = (x - base.left) + 'px';
    pop.style.top = (y - base.top) + 'px';
  }
  function close(focus) {
    if (!open) return;
    open.pop.remove(); open.btn.setAttribute('aria-expanded', 'false');
    if (focus) open.btn.focus();
    open = null;
  }
  function show(btn, pop, match) {
    close();
    (btn.closest('dialog') || document.body).appendChild(pop);
    btn.setAttribute('aria-expanded', 'true');
    open = { pop, btn, match }; place();
  }
  document.addEventListener('pointerdown', e => { if (open && !open.pop.contains(e.target) && !open.btn.contains(e.target)) close(); });
  addEventListener('resize', place);
  addEventListener('scroll', e => { if (open && !open.pop.contains(e.target)) place(); }, true);
  document.addEventListener('keydown', e => {
    if (!open) return;
    if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); close(true); }
    else if (e.key === 'Tab') close(true);
  }, true);

  function shell(el, kind, icon) {
    const parentW = el.parentElement.clientWidth, w = el.offsetWidth;
    const wrap = h('span', 'md-wrap md-' + kind), btn = h('button', 'md-trigger'), label = h('span');
    btn.type = 'button'; btn.setAttribute('aria-expanded', 'false');
    btn.append(label); btn.insertAdjacentHTML('beforeend', icon);
    if (!w || w >= parentW * 0.9) wrap.style.width = '100%'; else wrap.style.minWidth = Math.max(w, 180) + 'px';
    wrap.style.flexGrow = getComputedStyle(el).flexGrow;
    el.before(wrap); wrap.append(el, btn);
    el.classList.add('md-native'); el.tabIndex = -1;
    const names = [...(el.labels || [])];
    names.forEach(l => l.addEventListener('click', e => { if (wrap.contains(e.target)) return; e.preventDefault(); btn.focus(); }));
    const name = el.getAttribute('aria-label') || names.map(l => { const c = l.cloneNode(true); c.querySelectorAll('select,input,.md-wrap').forEach(x => x.remove()); return c.textContent.trim(); }).join(' ');
    const sync = text => {
      label.textContent = text; btn.disabled = el.disabled;
      if (name) btn.setAttribute('aria-label', name + ': ' + text);
    };
    return { btn, sync };
  }

  function select(el) {
    const { btn, sync } = shell(el, 'select', CHEVRON);
    const id = 'md-list-' + (++uid);
    btn.setAttribute('aria-haspopup', 'listbox');
    const render = () => sync(el.options[el.selectedIndex]?.text || 'Pilih...');

    function openList() {
      const pop = h('div', 'md-pop'), list = h('div', 'md-list');
      list.id = id; list.tabIndex = -1; list.setAttribute('role', 'listbox');
      const items = [];
      let group = null, active = -1, typed = '', timer;
      [...el.options].forEach((o, i) => {
        if (o.hidden) return;
        const g = o.parentElement.tagName === 'OPTGROUP' ? o.parentElement.label : null;
        if (g && g !== group) list.append(h('div', 'md-group', g));
        group = g;
        const item = h('div', 'md-opt'), off = o.disabled || !!o.parentElement.disabled;
        item.id = id + '-' + i; item.setAttribute('role', 'option');
        item.setAttribute('aria-selected', i === el.selectedIndex);
        item.setAttribute('aria-disabled', off);
        item.append(h('span', null, o.text), h('i', null, '✓'));
        const n = items.length;
        item.onpointermove = () => { if (!off) mark(n); };
        item.onclick = () => { if (!off) choose(n); };
        items.push({ item, i, off, text: o.text.toLowerCase() });
        list.append(item);
      });
      function mark(n) {
        items[active]?.item.classList.remove('md-active');
        active = n;
        const it = items[n]?.item;
        if (it) { it.classList.add('md-active'); list.setAttribute('aria-activedescendant', it.id); it.scrollIntoView({ block: 'nearest' }); }
      }
      function choose(n) {
        if (el.selectedIndex !== items[n].i) { el.selectedIndex = items[n].i; emit(el); }
        render(); close(true);
      }
      function step(from, dir) {
        for (let n = from + dir; n >= 0 && n < items.length; n += dir) if (!items[n].off) return mark(n);
      }
      list.onkeydown = e => {
        if (e.key === 'ArrowDown') step(active, 1);
        else if (e.key === 'ArrowUp') step(active, -1);
        else if (e.key === 'Home') step(-1, 1);
        else if (e.key === 'End') step(items.length, -1);
        else if (e.key === 'Enter' || e.key === ' ') { if (items[active] && !items[active].off) choose(active); }
        else if (e.key.length === 1) {
          typed += e.key.toLowerCase(); clearTimeout(timer); timer = setTimeout(() => typed = '', 600);
          const n = items.findIndex(x => !x.off && x.text.startsWith(typed)); if (n > -1) mark(n);
        } else return;
        e.preventDefault();
      };
      pop.append(list); show(btn, pop, true);
      list.focus({ preventScroll: true });
      mark(items.findIndex(x => x.i === el.selectedIndex));
    }
    btn.onclick = () => open?.btn === btn ? close() : openList();
    btn.onkeydown = e => { if (e.key === 'ArrowDown' || e.key === 'ArrowUp') { e.preventDefault(); openList(); } };
    el.addEventListener('change', render);
    el.form?.addEventListener('reset', () => setTimeout(render));
    new MutationObserver(render).observe(el, { childList: true, subtree: true, attributes: true });
    el.mdRefresh = render; render();
  }

  /* Tanggal tunggal. Tambahkan data-range-end="#idInputAkhir" untuk mode rentang 2 bulan. */
  function date(el) {
    const end = el.dataset.rangeEnd ? document.querySelector(el.dataset.rangeEnd) : null;
    const { btn, sync } = shell(el, 'date', CAL);
    if (end) { end.classList.add('md-native'); end.tabIndex = -1; btn.parentElement.append(end); }
    btn.setAttribute('aria-haspopup', 'dialog');
    const weekStart = Number(el.dataset.weekStart || 0);
    const render = () => {
      const a = el.value, b = end?.value;
      btn.classList.toggle('md-empty', !a);
      sync(!a ? (end ? 'Tanggal mulai - selesai' : 'Pilih tanggal') : end ? pretty(a) + ' - ' + (b ? pretty(b) : '...') : pretty(a));
    };

    function openCal() {
      const pop = h('div', 'md-pop md-cal'); pop.setAttribute('role', 'dialog');
      let focus = parse(el.value) || new Date();
      if (el.min && iso(focus) < el.min) focus = parse(el.min);
      if (el.max && iso(focus) > el.max) focus = parse(el.max);
      let view = new Date(focus.getFullYear(), focus.getMonth(), 1), mode = 'day';
      const count = end && innerWidth > 660 ? 2 : 1;
      const off = s => (el.min && s < el.min) || (el.max && s > el.max);
      const go = (y, m) => { view = new Date(y, m, 1); draw(); };
      const button = (cls, text, fn) => { const b = h('button', cls, text); b.type = 'button'; b.onclick = fn; return b; };

      function pick(s) {
        if (!end) { el.value = s; emit(el); render(); return close(true); }
        if (!el.value || end.value || s < el.value) { el.value = s; end.value = ''; emit(el); emit(end); render(); focus = parse(s); draw(true); }
        else { end.value = s; emit(end); render(); close(true); }
      }
      function draw(refocus) {
        pop.textContent = '';
        const months = h('div', 'md-months'), y = view.getFullYear(), m = view.getMonth();
        for (let k = 0; k < (mode === 'day' ? count : 1); k++) {
          const first = new Date(y, m + k, 1), box = h('div', 'md-month'), head = h('div', 'md-head');
          const prev = button('md-nav', '‹', () => mode === 'day' ? go(y, m - 1) : go(y + (mode === 'year' ? -12 : -1), m));
          const next = button('md-nav', '›', () => mode === 'day' ? go(y, m + 1) : go(y + (mode === 'year' ? 12 : 1), m));
          prev.setAttribute('aria-label', 'Sebelumnya'); next.setAttribute('aria-label', 'Berikutnya');
          if (k > 0) prev.setAttribute('data-off', '');
          if (mode === 'day' && k < count - 1) next.setAttribute('data-off', '');
          const title = mode === 'day' ? BULAN[first.getMonth()] + ' ' + first.getFullYear() : mode === 'month' ? String(y) : 'Pilih tahun';
          head.append(prev, button('md-title', title, () => { mode = mode === 'day' ? 'month' : 'year'; draw(); }), next);
          box.append(head);
          if (mode !== 'day') {
            const grid = h('div', 'md-pick');
            for (let i = 0; i < 12; i++) {
              const val = mode === 'month' ? i : y - (y % 12) + i;
              const cur = mode === 'month' ? val === m : val === y;
              grid.append(button('md-day' + (cur ? ' md-selected' : ''), mode === 'month' ? BULAN[i].slice(0, 3) : String(val), () => {
                if (mode === 'month') { mode = 'day'; go(y, val); } else { mode = 'month'; go(val, m); }
              }));
            }
            box.append(grid);
          } else {
            const grid = h('div', 'md-grid');
            for (let i = 0; i < 7; i++) grid.append(h('div', 'md-dow', HARI[(i + weekStart) % 7]));
            for (let i = (first.getDay() - weekStart + 7) % 7; i > 0; i--) grid.append(h('span'));
            const total = new Date(first.getFullYear(), first.getMonth() + 1, 0).getDate();
            for (let d = 1; d <= total; d++) {
              const s = iso(new Date(first.getFullYear(), first.getMonth(), d));
              const day = button('md-day', String(d), () => pick(s));
              day.dataset.date = s; day.disabled = off(s);
              if (s === iso(new Date())) day.classList.add('md-today');
              if (end && el.value && end.value && s > el.value && s < end.value) day.classList.add('md-range');
              if (s === el.value || s === end?.value) day.classList.add('md-selected');
              day.setAttribute('aria-label', d + ' ' + BULAN[first.getMonth()] + ' ' + first.getFullYear());
              grid.append(day);
            }
            box.append(grid);
          }
          months.append(box);
        }
        const foot = h('div', 'md-foot'), today = iso(new Date());
        const now = button(null, 'Hari ini', () => pick(today)); now.disabled = off(today);
        foot.append(button(null, 'Hapus', () => {
          el.value = ''; emit(el); if (end) { end.value = ''; emit(end); } render(); close(true);
        }), now);
        pop.append(months, foot);
        place();
        if (refocus) pop.querySelector('[data-date="' + iso(focus) + '"]')?.focus({ preventScroll: true });
      }
      pop.onkeydown = e => {
        const move = { ArrowLeft: -1, ArrowRight: 1, ArrowUp: -7, ArrowDown: 7 }[e.key];
        if (!move || !e.target.dataset.date) return;
        e.preventDefault();
        const d = parse(e.target.dataset.date); d.setDate(d.getDate() + move);
        if (off(iso(d))) return;
        focus = d;
        if (!pop.querySelector('[data-date="' + iso(d) + '"]')) view = new Date(d.getFullYear(), d.getMonth(), 1);
        draw(true);
      };
      show(btn, pop, false); draw(true);
    }
    btn.onclick = () => open?.btn === btn ? close() : openCal();
    el.addEventListener('change', render); end?.addEventListener('change', render);
    el.form?.addEventListener('reset', () => setTimeout(render));
    el.mdRefresh = render; render();
  }

  function init(root = document) {
    root.querySelectorAll('select:not([multiple]):not([size]):not(.md-native):not([data-native])').forEach(select);
    const ends = [...root.querySelectorAll('input[data-range-end]')].map(i => i.dataset.rangeEnd);
    root.querySelectorAll('input[type=date]:not(.md-native):not([data-native])').forEach(i => {
      if (!ends.some(s => i.matches(s))) date(i);
    });
  }
  window.ModernUI = { init };
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', () => init()); else init();
})();
