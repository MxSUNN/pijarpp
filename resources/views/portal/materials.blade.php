
@extends('layouts.portal')

@section('title', 'Bahan Mengajar')

@section('content')
    <p class="eyebrow">PELAPORAN</p>

    <h1 class="title">Kelengkapan Bahan Mengajar</h1>

    <section class="panel">
        <table data-col-filter>
            <thead>
                <tr>
                    <th>Mata kuliah</th>
                    <th>Program studi</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $x)
                    <tr>
                        <td>
                            <strong>{{ $x->course_name }}</strong>
                            <br>
                            <small>{{ $x->code }}</small>
                        </td>
                        <td>{{ $x->study_program }}</td>
                        <td>
                            <span class="badge">{{ [
                                'draft' => 'Draf',
                                'submitted' => 'Menunggu peninjauan',
                                'revision_required' => 'Perlu revisi',
                                'complete' => 'Lengkap',
                            ][$x->material_status ?? ''] ?? 'Belum diisi' }}</span>
                        </td>
                        <td>
                            @if(in_array(auth()->user()->role, ['dosen', 'kaprodi']))
                                <a class="btn secondary" href="{{ route('portal.materials.edit', $x->id) }}">
                                    Buka
                                </a>
                            @endif

                            @if(in_array(auth()->user()->role, ['super_admin', 'admin_pijar_suar']) && $x->material_status === 'submitted')
                                <a class="btn orange" href="{{ route('portal.materials.review', $x->id) }}">
                                    Tinjau
                                </a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
