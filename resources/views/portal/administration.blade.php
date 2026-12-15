@extends('layouts.portal')

@section('title', 'Administrasi Sistem')

@php
    use App\Support\DateId;

    $judulHalaman = [
        'users'  => 'Pengguna & Role',
        'master' => 'Data Referensi',
        'audit'  => 'Audit Log',
        'recap'  => 'Rekap Pengajuan per Program Studi',
    ][$type] ?? ucfirst($type);

    $namaRole = [
        'super_admin'      => 'Super Admin',
        'admin_pijar_suar' => 'Admin PIJAR SUAR',
        'admin_kerma'      => 'Admin Kerma',
        'kaprodi'          => 'Kaprodi',
        'dosen'            => 'Dosen',
    ];
@endphp

@section('content')
    <p class="eyebrow">ADMINISTRASI SISTEM</p>

    <h1 class="title">{{ $judulHalaman }}</h1>

    <section class="panel">

        @if($type === 'users')

            {{-- Pencarian langsung; ikut terkirim bersama filter role --}}
            @include('portal.partials.table-search', [
                'placeholder' => 'Cari nama, email, atau role...',
                'form' => 'role-filter',
            ])

            {{-- Tabel khusus Pengguna & Role --}}
            <div style="overflow:auto">
                <table data-col-filter>
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Terakhir online</th>
                            <th>
                                <div style="display:flex;align-items:center;justify-content:space-between;gap:12px">
                                    <span>Aksi</span>

                                    <form id="role-filter" method="get" action="{{ route('portal.administration', 'users') }}">
                                        <select
                                            class="input"
                                            name="role"
                                            aria-label="Filter role"
                                            onchange="this.form.submit()"
                                            style="width:auto;padding:8px 10px;font-size:13px;letter-spacing:normal;text-transform:none"
                                        >
                                            <option value="">Semua role</option>
                                            @foreach([
                                                'super_admin' => 'Super Admin',
                                                'admin_pijar_suar' => 'Admin PIJAR SUAR',
                                                'kaprodi' => 'Kaprodi',
                                                'dosen' => 'Dosen',
                                                'admin_kerma' => 'Admin Kerma',
                                            ] as $value => $label)
                                                <option value="{{ $value }}" @selected($roleFilter === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $x)
                            <tr data-search-row @if(!$x->is_active) style="opacity:.6" @endif>
                                <td><strong>{{ $x->name }}</strong></td>
                                <td>{{ $x->email }}</td>
                                <td>{{ $namaRole[$x->role] ?? $x->role }}</td>
                                <td>
                                    <span class="badge">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="time-cell">
                                    @php
                                        $onlineNow = $x->last_seen_at && \Carbon\Carbon::parse($x->last_seen_at)->gte(now()->subMinutes(\App\Http\Controllers\ActivityController::ONLINE_MINUTES));
                                    @endphp

                                    @if($onlineNow)
                                        <span class="chip chip--online"><span class="dot"></span> Online</span>
                                    @elseif($x->last_seen_at)
                                        {{ DateId::ago($x->last_seen_at) }}
                                        <small>{{ DateId::dateTime($x->last_seen_at, false) }}</small>
                                    @else
                                        <span class="muted">Belum pernah masuk</span>
                                    @endif
                                </td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap">
                                        <a
                                            class="btn secondary"
                                            href="{{ route('portal.administration.edit', ['users', $x->id]) }}"
                                        >
                                            Edit
                                        </a>

                                        <a class="btn secondary" href="{{ route('portal.activity.show', $x->id) }}">
                                            <x-icon name="activity" /> Riwayat
                                        </a>

                                        {{-- Akun sendiri tidak boleh dinonaktifkan atau dihapus --}}
                                        @if((int) $x->id !== (int) auth()->id())
                                            <form
                                                method="post"
                                                action="{{ route('portal.administration.toggle', ['users', $x->id]) }}"
                                            >
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    class="btn secondary"
                                                    type="submit"
                                                    onclick="return confirm('Yakin ubah status akun ini?')"
                                                >
                                                    {{ $x->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>

                                            <form
                                                method="post"
                                                action="{{ route('portal.administration.destroy', ['users', $x->id]) }}"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    class="btn"
                                                    type="submit"
                                                    style="background:#fdecea;color:#b42318"
                                                    aria-label="Delete akun {{ $x->name }}"
                                                    onclick="return confirm({{ Js::from('Hapus permanen akun ' . $x->name . ' (' . $x->email . ')? Tindakan ini tidak dapat dibatalkan.') }})"
                                                >
                                                    DELETE
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach

                        @if($items->isEmpty())
                            <tr>
                                <td colspan="6" class="muted">Tidak ada pengguna dengan role ini.</td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

        @elseif($type === 'audit')

            {{-- Audit log lengkap: waktu, pelaku, aksi, objek, rincian, alamat IP --}}
            <form class="filter-bar" method="get" action="{{ route('portal.administration', 'audit') }}">
                <label>
                    Cari
                    <input type="search" name="q" value="{{ $auditFilters['q'] }}" placeholder="Objek, rincian, atau nama pelaku">
                </label>

                <label>
                    Pelaku
                    <select name="user" data-native>
                        <option value="">Semua akun</option>
                        @foreach($auditUsers as $au)
                            <option value="{{ $au->id }}" @selected((string) $auditFilters['user'] === (string) $au->id)>
                                {{ $au->name }} ({{ $namaRole[$au->role] ?? $au->role }})
                            </option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Jenis aksi
                    <select name="action" data-native>
                        <option value="">Semua aksi</option>
                        @foreach($auditActions as $act)
                            <option value="{{ $act }}" @selected($auditFilters['action'] === $act)>{{ $act }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    Dari tanggal
                    <input type="date" name="from" value="{{ $auditFilters['from'] }}" data-native>
                </label>

                <label>
                    Sampai tanggal
                    <input type="date" name="to" value="{{ $auditFilters['to'] }}" data-native>
                </label>

                <button class="btn primary" type="submit">Terapkan</button>
                <a class="btn secondary" href="{{ route('portal.administration', 'audit') }}">Atur ulang</a>
            </form>

            <div style="overflow:auto">
                <table>
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pelaku</th>
                            <th>Aksi</th>
                            <th>Objek</th>
                            <th>Rincian</th>
                            <th>Alamat IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $x)
                            <tr>
                                <td class="time-cell">{{ DateId::dateTime($x->created_at) }}</td>
                                <td>
                                    @if($x->user_id)
                                        <a href="{{ route('portal.activity.show', $x->user_id) }}">{{ $x->user_name ?? 'Akun #' . $x->user_id }}</a>
                                        <small class="muted" style="display:block">{{ $namaRole[$x->user_role] ?? $x->user_role }}</small>
                                    @else
                                        <span class="muted">Sistem / akun dihapus</span>
                                    @endif
                                </td>
                                <td><span class="badge">{{ $x->action }}</span></td>
                                <td>{{ $x->subject ?? '-' }}</td>
                                <td>{{ $x->details ?? '-' }}</td>
                                <td>{{ $x->ip_address ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="muted">Tidak ada catatan audit yang sesuai.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div style="margin-top:14px">{{ $items->links() }}</div>

        @elseif($type === 'recap')

            <div style="overflow:auto">
                <table data-col-filter>
                    <thead>
                        <tr>
                            <th>Program studi</th>
                            <th>Total pengajuan</th>
                            <th>Pengajuan disetujui</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $x)
                            <tr>
                                <td><strong>{{ $x->study_program }}</strong></td>
                                <td>{{ $x->total }}</td>
                                <td>{{ $x->approved }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada pengajuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @else

            {{-- Data referensi (master) --}}
            <div style="overflow:auto">
                <table data-col-filter>
                    <thead>
                        <tr>
                            <th>Nama data</th>
                            <th>Kategori</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($items as $x)
                            <tr>
                                <td><strong>{{ $x->name }}</strong></td>
                                <td>{{ $x->category }}</td>
                                <td>{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="muted">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        @endif

    </section>

    @if(in_array($type, ['users', 'master']))
        <form class="panel form-grid" method="post" action="{{ route('portal.administration.save', $type) }}">
            @csrf

            <h2 class="wide">Tambah {{ $type === 'users' ? 'Pengguna' : 'Data Referensi' }}</h2>

            @if($type === 'users')
                @foreach([
                    'name' => 'Nama',
                    'email' => 'Email',
                    'password' => 'Password awal',
                ] as $k => $l)
                    <label>
                        <span>{{ $l }}</span>
                        <input
                            class="input"
                            name="{{ $k }}"
                            value="{{ $k === 'password' ? '' : old($k) }}"
                            required
                        >
                    </label>
                @endforeach

                <label>
                    <span>Role</span>
                    <select name="role" id="new-role">
                        @foreach(['super_admin', 'admin_pijar_suar', 'admin_kerma', 'kaprodi', 'dosen'] as $r)
                            <option value="{{ $r }}" @selected(old('role') === $r)>{{ $namaRole[$r] ?? $r }}</option>
                        @endforeach
                    </select>
                </label>

                {{-- Hanya tampil untuk role kaprodi dan dosen --}}
                <label id="field-prodi" style="display:none">
                    <span>Program studi</span>
                    <select class="input" name="study_program" disabled>
                        <option value="">-- Pilih Program Studi --</option>
                        @foreach($studyPrograms as $sp)
                            <option value="{{ $sp }}" @selected(old('study_program') === $sp)>{{ $sp }}</option>
                        @endforeach
                    </select>
                    <small class="muted">Wajib untuk Kaprodi dan Dosen.</small>
                </label>

                {{-- Hanya tampil untuk role dosen --}}
                <label id="field-lecturer" style="display:none">
                    <span>ID dosen (opsional)</span>
                    <input class="input" name="lecturer_id" value="{{ old('lecturer_id') }}" disabled>
                    <small class="muted">Kosongkan saja. Data dosen dibuat atau dihubungkan otomatis lewat email.</small>
                </label>
            @else
                <label>
                    <span>Kategori</span>
                    <input class="input" name="category" required>
                </label>

                <label>
                    <span>Nama</span>
                    <input class="input" name="name" required>
                </label>

                <label class="wide">
                    <span>Deskripsi</span>
                    <textarea name="description"></textarea>
                </label>
            @endif

            <div class="wide">
                <button class="btn primary">Simpan</button>
            </div>
        </form>

        @if($type === 'users')
            <script>
                // Kolom program studi dan ID dosen menyesuaikan role yang dipilih
                (function () {
                    const role = document.getElementById('new-role');
                    const prodi = document.getElementById('field-prodi');
                    const lecturer = document.getElementById('field-lecturer');

                    function toggle(el, show) {
                        el.style.display = show ? '' : 'none';
                        el.querySelectorAll('input, select').forEach(function (i) { i.disabled = !show; });
                    }

                    function sync() {
                        const r = role.value;
                        const needProdi = r === 'kaprodi' || r === 'dosen';

                        toggle(prodi, needProdi);
                        toggle(lecturer, r === 'dosen');
                        prodi.querySelector('select').required = needProdi;
                    }

                    role.addEventListener('change', sync);
                    sync();
                })();
            </script>
        @endif
    @endif
@endsection
