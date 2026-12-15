@extends('layouts.portal')

@section('title', 'Riwayat Aktivitas ' . $user->name)

@php
    use App\Support\DateId;

    $online = $user->last_seen_at && \Carbon\Carbon::parse($user->last_seen_at)->gte($onlineSince);
@endphp

@section('content')
    <p>
        <a href="{{ route('portal.activity.index') }}">← Kembali ke Aktivitas Akun</a>
    </p>

    <p class="eyebrow">RIWAYAT AKTIVITAS</p>
    <h1 class="title">{{ $user->name }}</h1>

    <p class="muted">
        {{ $user->email }} &middot; {{ $roleLabels[$user->role] ?? $user->role }}
        @if($user->study_program) &middot; {{ $user->study_program }} @endif
        &middot; Akun {{ $user->is_active ? 'aktif' : 'nonaktif' }}
    </p>

    <div class="mini-stats">
        <div class="mini-stat">
            <b style="font-size:17px">
                @if(!$user->last_login_at)
                    <span class="chip chip--idle">Belum pernah masuk</span>
                @elseif($online)
                    <span class="chip chip--online"><span class="dot"></span> Online</span>
                @else
                    <span class="chip chip--offline">Offline</span>
                @endif
            </b>
            <span>Status saat ini</span>
        </div>
        <div class="mini-stat">
            <b style="font-size:15px">{{ DateId::dateTime($user->last_seen_at, false, 'Belum pernah') }}</b>
            <span>Terakhir online</span>
        </div>
        <div class="mini-stat">
            <b style="font-size:15px">{{ DateId::dateTime($user->last_login_at, false, 'Belum pernah') }}</b>
            <span>Masuk terakhir (IP {{ $user->last_login_ip ?? '-' }})</span>
        </div>
        <div class="mini-stat"><b>{{ $summary['logins'] }}</b><span>Total masuk</span></div>
        <div class="mini-stat"><b>{{ $summary['failed'] }}</b><span>Gagal masuk</span></div>
        <div class="mini-stat"><b>{{ $summary['actions'] }}</b><span>Aksi simpan / ubah / hapus</span></div>
        <div class="mini-stat"><b>{{ $summary['views'] }}</b><span>Halaman dibuka</span></div>
    </div>

    <section class="panel">
        <h2>Riwayat aktivitas</h2>

        <form class="filter-bar" method="get" action="{{ route('portal.activity.show', $user->id) }}">
            <label>
                Jenis
                <select name="event" data-native>
                    <option value="">Semua jenis</option>
                    @foreach($eventLabels as $value => $label)
                        <option value="{{ $value }}" @selected($filters['event'] === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>

            <label>
                Dari tanggal
                <input type="date" name="from" value="{{ $filters['from'] }}" data-native>
            </label>

            <label>
                Sampai tanggal
                <input type="date" name="to" value="{{ $filters['to'] }}" data-native>
            </label>

            <label>
                Cari keterangan
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Contoh: pengajuan">
            </label>

            <button class="btn primary" type="submit">Terapkan</button>
            <a class="btn secondary" href="{{ route('portal.activity.show', $user->id) }}">Atur ulang</a>
        </form>

        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th>Alamat IP</th>
                        <th>Perangkat</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $r)
                        @php
                            $cls = match ($r->event) {
                                'login' => 'chip--done',
                                'login_failed', 'login_locked' => 'chip--danger',
                                'action' => 'chip--info',
                                default => 'chip--idle',
                            };
                        @endphp
                        <tr>
                            <td class="time-cell">{{ DateId::dateTime($r->created_at) }}</td>
                            <td><span class="chip {{ $cls }}">{{ $eventLabels[$r->event] ?? $r->event }}</span></td>
                            <td>{{ $r->description }}</td>
                            <td>{{ $r->ip_address ?? '-' }}</td>
                            <td><small class="muted">{{ \Illuminate\Support\Str::limit($r->user_agent, 60) }}</small></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="muted">Belum ada riwayat yang sesuai.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div style="margin-top:14px">{{ $logs->links() }}</div>
    </section>

    <section class="panel">
        <h2>Catatan audit oleh akun ini</h2>
        <p class="muted">20 catatan audit terakhir yang dibuat oleh akun ini.</p>

        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Aksi</th>
                        <th>Objek</th>
                        <th>Rincian</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($audit as $a)
                        <tr>
                            <td class="time-cell">{{ DateId::dateTime($a->created_at) }}</td>
                            <td><span class="badge">{{ $a->action }}</span></td>
                            <td>{{ $a->subject }}</td>
                            <td>{{ $a->details }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted">Belum ada catatan audit.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
