@extends('layouts.portal')

@section('title', 'Periode Akademik')

@section('content')
    @php
        // Isian form tambah hanya dipulihkan kalau yang gagal memang form tambah
        $old = fn ($key) => old('_form') === 'add' ? old($key) : '';
        $active = $periods->firstWhere('is_active', true);
        $dateText = fn ($d) => $d ? $d->locale('id')->translatedFormat('d M Y') : '—';
    @endphp

    <p class="eyebrow">DATA MASTER</p>

    <h1 class="title">Periode Akademik</h1>

    <p class="muted" style="margin-top:-8px">
        Daftar semester dan tahun ajaran. Periode yang aktif dipakai sebagai pilihan awal di form pengajuan
        serta sebagai tampilan awal laporan dan dashboard.
    </p>

    {{-- PERIODE AKTIF --}}
    <section class="panel">
        <small class="muted">Periode aktif saat ini</small>

        @if($active)
            <p style="margin:6px 0 0;font-size:22px"><strong>{{ $active->label }}</strong></p>
        @else
            <p style="margin:6px 0 0"><strong>Belum ada periode aktif.</strong> Tambahkan periode di bawah, lalu aktifkan.</p>
        @endif

        @if($withoutPeriod > 0)
            <p class="muted" style="margin:10px 0 0">
                Ada {{ $withoutPeriod }} pengajuan lama yang belum punya periode.
                @if($active)
                    Gunakan tombol "Masukkan pengajuan lama" pada baris {{ $active->label }} di tabel.
                @endif
            </p>
        @endif
    </section>

    {{-- DAFTAR PERIODE --}}
    <section class="panel">
        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Periode</th>
                        <th>Tanggal</th>
                        <th>Pengajuan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($periods as $p)
                        <tr>
                            <td><strong>{{ $p->label }}</strong></td>
                            <td>
                                {{ $dateText($p->start_date) }} – {{ $dateText($p->end_date) }}
                            </td>
                            <td>{{ $usage[$p->id] ?? 0 }}</td>
                            <td>
                                <span class="badge">{{ $p->is_active ? 'Aktif' : 'Tidak aktif' }}</span>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:flex-start">

                                    @unless($p->is_active)
                                        <form method="post" action="{{ route('portal.periods.activate', $p) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                class="btn secondary"
                                                type="submit"
                                                onclick="return confirm({{ Js::from('Jadikan ' . $p->label . ' sebagai periode aktif?') }})"
                                            >
                                                Jadikan Aktif
                                            </button>
                                        </form>
                                    @endunless

                                    @if($p->is_active && $withoutPeriod > 0)
                                        <form method="post" action="{{ route('portal.periods.adopt', $p) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button
                                                class="btn secondary"
                                                type="submit"
                                                onclick="return confirm({{ Js::from('Masukkan ' . $withoutPeriod . ' pengajuan lama ke ' . $p->label . '?') }})"
                                            >
                                                Masukkan pengajuan lama ({{ $withoutPeriod }})
                                            </button>
                                        </form>
                                    @endif

                                    {{-- Edit: form kecil yang bisa dibuka --}}
                                    <details>
                                        <summary class="btn secondary" style="cursor:pointer;list-style:none">Edit</summary>

                                        <form
                                            method="post"
                                            action="{{ route('portal.periods.update', $p) }}"
                                            style="display:grid;gap:8px;margin-top:8px;min-width:240px"
                                        >
                                            @csrf
                                            @method('PUT')
                                            <input type="hidden" name="_form" value="edit-{{ $p->id }}">

                                            <label>
                                                <span>Tahun ajaran</span>
                                                <input
                                                    class="input"
                                                    name="academic_year"
                                                    value="{{ $p->academic_year }}"
                                                    placeholder="2026/2027"
                                                    required
                                                >
                                            </label>

                                            <label>
                                                <span>Periode</span>
                                                <select class="input" name="term" required>
                                                    <option value="ganjil" @selected($p->term === 'ganjil')>Ganjil</option>
                                                    <option value="genap" @selected($p->term === 'genap')>Genap</option>
                                                </select>
                                            </label>

                                            <label>
                                                <span>Tanggal mulai</span>
                                                <input class="input" type="date" name="start_date" value="{{ $p->start_date?->format('Y-m-d') }}">
                                            </label>

                                            <label>
                                                <span>Tanggal selesai</span>
                                                <input class="input" type="date" name="end_date" value="{{ $p->end_date?->format('Y-m-d') }}">
                                            </label>

                                            <button class="btn primary" type="submit">Simpan perubahan</button>
                                        </form>
                                    </details>

                                    <form method="post" action="{{ route('portal.periods.destroy', $p) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            class="btn"
                                            type="submit"
                                            style="background:#fdecea;color:#b42318"
                                            onclick="return confirm({{ Js::from('Hapus periode ' . $p->label . '? Tindakan ini tidak bisa dibatalkan.') }})"
                                        >
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="muted">Belum ada periode. Tambahkan yang pertama di bawah.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- TAMBAH PERIODE --}}
    <form class="panel form-grid" method="post" action="{{ route('portal.periods.store') }}">
        @csrf
        <input type="hidden" name="_form" value="add">

        <h2 class="wide">Tambah periode</h2>

        <label>
            <span>Tahun ajaran</span>
            <input
                class="input"
                name="academic_year"
                value="{{ $old('academic_year') }}"
                placeholder="2026/2027"
                required
            >
            <small class="muted">Dua tahun berurutan, contoh 2026/2027.</small>
        </label>

        <label>
            <span>Periode</span>
            <select class="input" name="term" required>
                <option value="ganjil" @selected($old('term') === 'ganjil')>Ganjil</option>
                <option value="genap" @selected($old('term') === 'genap')>Genap</option>
            </select>
        </label>

        <label>
            <span>Tanggal mulai (opsional)</span>
            <input class="input" type="date" name="start_date" value="{{ $old('start_date') }}">
        </label>

        <label>
            <span>Tanggal selesai (opsional)</span>
            <input class="input" type="date" name="end_date" value="{{ $old('end_date') }}">
        </label>

        <div class="wide">
            <button class="btn primary" type="submit">Simpan</button>
        </div>
    </form>
@endsection
