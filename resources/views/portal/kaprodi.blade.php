@extends('layouts.portal')

@section('title', 'Data Kaprodi')

@section('content')
    <p class="eyebrow">DATA REFERENSI</p>

    <h1 class="title">Data Kaprodi</h1>

    <section class="panel">
        @include('portal.partials.table-search', [
            'placeholder' => 'Cari nama, email, atau program studi...',
        ])

        <div style="overflow:auto">
            <table data-col-filter>
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Program studi</th>
                        <th>Fakultas / Kode</th>
                        <th>Status</th>
                        <th>Terakhir online</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $x)
                        @php $prodi = $programs[$x->study_program] ?? null; @endphp
                        <tr data-search-row @if(!$x->is_active) style="opacity:.6" @endif>
                            <td>
                                <strong>{{ $x->name }}</strong>
                                <br>
                                <small>{{ $x->email }}</small>
                            </td>
                            <td>{{ $x->study_program ?? '-' }}</td>
                            <td>
                                {{ $prodi ? (collect([$prodi->code, $prodi->faculty])->filter()->implode(' · ') ?: '-') : '-' }}
                            </td>
                            <td>
                                <span class="badge">{{ $x->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td>
                                {{ \App\Support\DateId::ago($x->last_seen_at, 'Belum pernah masuk') }}
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;flex-wrap:wrap">
                                    <a
                                        class="btn secondary"
                                        href="{{ route('portal.administration.edit', ['users', $x->id]) }}"
                                    >
                                        Edit
                                    </a>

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
                                </div>
                            </td>
                        </tr>
                    @endforeach

                    @if($items->isEmpty())
                        <tr>
                            <td colspan="6" class="muted">Belum ada akun Kaprodi.</td>
                        </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </section>

    @if($withoutKaprodi->isNotEmpty())
        <section class="panel">
            <h2>Program studi belum punya Kaprodi aktif</h2>
            <p class="muted">
                {{ $withoutKaprodi->pluck('name')->implode(', ') }}
            </p>
        </section>
    @endif

    <section class="panel">
        <p class="muted">
            Kaprodi adalah akun dengan role Kaprodi. Untuk menambahkan Kaprodi baru, buat akun pada menu
            <a href="{{ route('portal.administration', ['type' => 'users', 'role' => 'kaprodi']) }}">Pengguna &amp; Role</a>
            kemudian pilih role Kaprodi beserta program studinya.
        </p>
    </section>
@endsection
