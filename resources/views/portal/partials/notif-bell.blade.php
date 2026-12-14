{{-- Lonceng notifikasi di topbar --}}
<div class="notif" id="notif">
    <button type="button" class="notif-btn" id="notif-btn" aria-label="Notifikasi" aria-expanded="false">
        <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M6 9a6 6 0 1 1 12 0c0 5 2 6.5 2 6.5H4S6 14 6 9z"/><path d="M10 19a2 2 0 0 0 4 0"/>
        </svg>
        <span class="notif-badge" id="notif-badge" @if(empty($notifUnread)) hidden @endif>{{ ($notifUnread ?? 0) > 99 ? '99+' : ($notifUnread ?? 0) }}</span>
    </button>

    <div class="notif-menu" id="notif-menu" hidden>
        <div class="notif-head">
            <strong>Notifikasi</strong>
            <form method="post" action="{{ route('portal.notifications.readall') }}">
                @csrf
                <button type="submit">Tandai semua dibaca</button>
            </form>
        </div>

        @forelse(($notifLatest ?? collect()) as $n)
            <a class="notif-item {{ $n->read_at ? '' : 'is-unread' }}" href="{{ route('portal.notifications.open', $n->id) }}">
                <strong>{{ $n->title }}</strong>
                @if($n->body)<span>{{ \Illuminate\Support\Str::limit($n->body, 110) }}</span>@endif
                <em>{{ \Carbon\Carbon::parse($n->created_at)->locale('id')->diffForHumans() }}</em>
            </a>
        @empty
            <p class="notif-empty">Belum ada notifikasi.</p>
        @endforelse

        <a class="notif-all" href="{{ route('portal.notifications.index') }}">Lihat semua notifikasi</a>
    </div>
</div>
