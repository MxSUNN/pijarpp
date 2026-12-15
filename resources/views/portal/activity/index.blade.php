@extends('layouts.portal')

@section('title', 'Aktivitas Akun')

@php
    use App\Support\DateId;

    $isOnline = fn ($u) => $u->last_seen_at && \Carbon\Carbon::parse($u->last_seen_at)->gte($onlineSince);
@endphp

@section('content')
    <p class="eyebrow">PEMANTAUAN</p>
    <h1 class="title">Aktivitas Akun</h1>
    <p class="muted">
        Memantau siapa yang pernah masuk, kapan terakhir online, dan apa saja yang dikerjakan setiap akun.
        Akun dinyatakan <strong>online</strong> bila aktif dalam {{ \App\Http\Controllers\ActivityController::ONLINE_MINUTES }} menit terakhir.
    </p>

    <div class="mini-stats">
        <div class="mini-stat"><b>{{ $stats['total'] }}</b><span>Total akun</span></div>
        <div class="mini-stat"><b>{{ $stats['online'] }}</b><span>Sedang online</span></div>
        <div class="mini-stat"><b>{{ $stats['never'] }}</b><span>Belum pernah masuk</span></div>
        <div class="mini-stat"><b>{{ $stats['failed24h'] }}</b><span>Gagal masuk (24 jam terakhir)</span></div>
    </div>

    <section class="panel">
        <form class="filter-bar" method="get" action="{{ route('portal.activity.index') }}">
            <label>
                Cari akun
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Nama, email, atau program studi">
            </label>

            <label>
                Role
                <select name="role" data-native>
                    <option value="">Semua role</option>
                    @foreach($roleLabels as $value => $label)
                        <option value="{{ $value }}" @selected($filters['role'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                Status
                <select name="status" data-native>
                    <option value="">Semua status</option>
                    <option value="online" @selected($filters['status'] === 'online')>Sedang online</option>
                    <option value="offline" @selected($filters['status'] === 'offline')>Offline</option>
                    <option value="never" @selected($filters['status'] === 'never')>Belum pernah masuk</option>
                </select>
            </label>

            <button class="btn primary" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route('portal.activity.index') }}">Atur ulang</a>
        </form>

        <div style="overflow:auto">
            <table data-col-filter>
                <thead>
                    <tr>
                        <th>Akun</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Terakhir online</th>
                        <th>Masuk terakhir</th>
                        <th>Aktivitas terakhir</th>
                        <th>Aksi hari ini</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $u)
                        @php $last = $lastActivity->get($u->id); @endphp
                        <tr @if(!$u->is_active) style="opacity:.65" @endif>
                            <td>
                                <strong>{{ $u->name }}</strong>
                                <br><small class="muted">{{ $u->email }}</small>
                            </td>
                            <td>{{ $roleLabels[$u->role] ?? $u->role }}</td>
                            <td>
                                @if(!$u->last_login_at)
                                    <span class="chip chip--idle">Belum pernah masuk</span>
                                @elseif($isOnline($u))
                                    <span class="chip chip--online"><span class="dot"></span> Online</span>
                                @else
                                    <span class="chip chip--offline">Offline</span>
                                @endif

                                @if(!$u->is_active)
                                    <br><small class="muted">Akun nonaktif</small>
                                @endif
                            </td>
                            <td class="time-cell">
                                @if($u->last_seen_at)
                                    {{ DateId::ago($u->last_seen_at) }}
                                    <small>{{ DateId::dateTime($u->last_seen_at, false) }}</small>
                                @else
                                    <span class="muted">Belum pernah</span>
                                @endif
                            </td>
                            <td class="time-cell">
                                @if($u->last_login_at)
                                    {{ DateId::dateTime($u->last_login_at, false) }}
                                    <small>IP {{ $u->last_login_ip ?? '-' }}</small>
                                @else
                                    <span class="muted">—</span>
                                @endif
                            </td>
                            <td>
                                @if($last)
                                    {{ $last->description }}
                                    <small class="muted" style="display:block">{{ DateId::dateTime($last->created_at, false) }}</small>
                                @else
                                    <span class="muted">Belum ada</span>
                                @endif
                            </td>
                            <td>{{ $todayActions[$u->id] ?? 0 }}</td>
                            <td>
                                <a class="btn secondary" href="{{ route('portal.activity.show', $u->id) }}">
                                    <x-icon name="activity" /> Lihat riwayat
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="muted">Tidak ada akun yang sesuai dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="panel">
        <h2>Aktivitas terbaru seluruh akun</h2>
        <p class="muted">25 kejadian terakhir. Riwayat lengkap tersedia pada halaman tiap akun.</p>

        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Akun</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Alamat IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recent as $r)
                        <tr>
                            <td class="time-cell">{{ DateId::dateTime($r->created_at) }}</td>
                            <td>
                                @if($r->user_id)
                                    <a href="{{ route('portal.activity.show', $r->user_id) }}">{{ $r->user_name }}</a>
                                    <small class="muted" style="display:block">{{ $roleLabels[$r->user_role] ?? $r->user_role }}</small>
                                @else
                                    <span class="muted">{{ $r->email ?? 'Tidak dikenal' }}</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $cls = match ($r->event) {
                                        'login' => 'chip--done',
                                        'login_failed', 'login_locked' => 'chip--danger',
                                        'action' => 'chip--info',
                                        default => 'chip--idle',
                                    };
                                @endphp
                                <span class="chip {{ $cls }}">{{ $eventLabels[$r->event] ?? $r->event }}</span>
                            </td>
                            <td>{{ $r->description }}</td>
                            <td>{{ $r->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada aktivitas yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
