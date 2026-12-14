{{-- Gaya dan skrip lonceng + pop-up notifikasi --}}
<div class="toast-stack" id="toast-stack" aria-live="polite"></div>

<style>
    .notif { position: relative; }
    .notif-btn { position: relative; width: 42px; height: 42px; border-radius: 50%; border: 1px solid var(--line, #d9e0d9); background: #fff; color: var(--primary, #166534); display: grid; place-items: center; cursor: pointer; }
    .notif-btn:hover { background: var(--primary-light, #e7f4ea); }
    .notif-badge { position: absolute; top: -4px; right: -4px; min-width: 20px; height: 20px; padding: 0 5px; border-radius: 10px; background: var(--accent, #f97316); color: #fff; font-size: 11px; font-weight: 700; display: grid; place-items: center; }
    .notif-badge[hidden], .notif-menu[hidden] { display: none; }
    .notif-menu { position: absolute; right: 0; top: 52px; width: 360px; max-width: 92vw; background: #fff; border: 1px solid var(--line, #d9e0d9); border-radius: 18px; box-shadow: 0 18px 44px rgba(16, 40, 24, .18); z-index: 80; overflow: hidden; }
    .notif-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; border-bottom: 1px solid var(--line, #d9e0d9); }
    .notif-head button { background: none; border: 0; color: var(--primary, #166534); cursor: pointer; font-size: 13px; }
    .notif-item { display: block; padding: 12px 16px; text-decoration: none; color: inherit; border-bottom: 1px solid #eef2ee; }
    .notif-item:hover { background: #f7faf7; }
    .notif-item.is-unread { background: #f1f8f2; }
    .notif-item.is-unread strong::before { content: ""; display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: var(--accent, #f97316); margin-right: 8px; }
    .notif-item span { display: block; font-size: 13px; color: var(--text-muted, #56625a); margin-top: 2px; }
    .notif-item em { display: block; font-size: 12px; color: #8a978f; margin-top: 4px; font-style: normal; }
    .notif-empty { padding: 18px 16px; color: var(--text-muted, #56625a); margin: 0; }
    .notif-all { display: block; text-align: center; padding: 12px; font-weight: 600; color: var(--primary, #166534); text-decoration: none; }

    .toast-stack { position: fixed; right: 18px; bottom: 18px; display: flex; flex-direction: column; gap: 10px; z-index: 120; }
    .toast { display: block; width: 330px; max-width: 90vw; padding: 14px 16px; border-radius: 16px; background: #fff; border-left: 5px solid var(--accent, #f97316); box-shadow: 0 14px 36px rgba(16, 40, 24, .22); color: inherit; text-decoration: none; animation: toast-in .25s ease-out; }
    .toast strong { display: block; }
    .toast span { display: block; font-size: 13px; color: var(--text-muted, #56625a); margin-top: 3px; }
    @keyframes toast-in { from { transform: translateY(12px); opacity: 0; } to { transform: none; opacity: 1; } }
</style>

<script>
    (function () {
        const btn = document.getElementById('notif-btn');
        const menu = document.getElementById('notif-menu');
        const badge = document.getElementById('notif-badge');
        const stack = document.getElementById('toast-stack');
        if (!btn || !menu || !badge || !stack) return;

        btn.addEventListener('click', function (e) {
            e.stopPropagation();
            menu.hidden = !menu.hidden;
            btn.setAttribute('aria-expanded', String(!menu.hidden));
        });

        document.addEventListener('click', function (e) {
            if (!menu.hidden && !menu.contains(e.target)) menu.hidden = true;
        });

        function setBadge(n) {
            badge.hidden = n <= 0;
            badge.textContent = n > 99 ? '99+' : String(n);
        }

        function toast(n) {
            const a = document.createElement('a');
            a.className = 'toast';
            a.href = n.open_url;
            const t = document.createElement('strong');
            t.textContent = n.title;
            a.appendChild(t);
            if (n.body) {
                const b = document.createElement('span');
                b.textContent = n.body;
                a.appendChild(b);
            }
            stack.appendChild(a);
            setTimeout(function () { a.remove(); }, 9000);
        }

        function poll() {
            fetch(@json(route('portal.notifications.poll')), {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) {
                    if (!d) return;
                    setBadge(d.unread);
                    d.fresh.forEach(toast);
                })
                .catch(function () {});
        }

        poll();
        setInterval(poll, 30000);
    })();
</script>
