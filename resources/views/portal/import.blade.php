@extends('layouts.portal')

@section('title', 'Impor Data')

@section('content')
    <p class="eyebrow">ADMINISTRASI SISTEM</p>

    <h1 class="title">Impor Data</h1>

    <p class="muted">
        Unggah data program studi, mata kuliah, dosen, dan pengampu memakai template.
        File diperiksa terlebih dahulu tanpa menyimpan data apa pun, kemudian data disimpan setelah Anda menekan Konfirmasi.
    </p>

    {{-- 1. TEMPLATE --}}
    <section class="panel">
        <h2 style="margin-top:0">1. Unduh template</h2>

        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
            <a class="btn primary" href="{{ route('portal.import.template', 'xlsx') }}">
                Template Excel (.xlsx)
            </a>
            <span class="muted">satu file, berisi sheet petunjuk dan empat sheet data</span>
        </div>

        <p class="muted" style="margin:16px 0 8px">Atau pakai CSV (satu file untuk tiap jenis data):</p>

        <div style="display:flex;gap:8px;flex-wrap:wrap">
            @foreach($sheets as $sheet)
                <a class="btn secondary" href="{{ route('portal.import.template', ['csv', $sheet]) }}">
                    {{ $sheet }}.csv
                </a>
            @endforeach
        </div>
    </section>

    {{-- 2. ISI KOLOM --}}
    <section class="panel">
        <h2 style="margin-top:0">2. Isi kolom</h2>

        <div style="overflow:auto">
            <table>
                <thead>
                    <tr>
                        <th>Sheet / file</th>
                        <th>Kolom</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>program_studi</strong></td>
                        <td>nama_prodi</td>
                        <td>Daftar nama program studi yang baku. Nama pada mata kuliah dan dosen harus sama persis.</td>
                    </tr>
                    <tr>
                        <td><strong>matkul</strong></td>
                        <td>kode_matkul, nama_matkul, sks, program_studi</td>
                        <td>Kunci: kode_matkul. SKS berupa angka 1 sampai 10.</td>
                    </tr>
                    <tr>
                        <td><strong>dosen</strong></td>
                        <td>nama, email_kampus, program_studi, institusi, kontak, nidn, aktif</td>
                        <td>Kunci: email_kampus. Kolom institusi, kontak, nidn, dan aktif boleh kosong.</td>
                    </tr>
                    <tr>
                        <td><strong>pengampu</strong></td>
                        <td>email_dosen, kode_matkul</td>
                        <td>Satu baris per pasangan. Maksimal 4 mata kuliah per dosen, dengan program studi yang sama.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="muted" style="margin-bottom:0">
            Impor ulang aman: data yang sudah ada diperbarui, bukan digandakan.
            Untuk dosen yang tercantum pada sheet pengampu, daftar mata kuliahnya diganti sesuai isi file.
        </p>
    </section>

    {{-- 3. UNGGAH --}}
    <section class="panel">
        <h2 style="margin-top:0">3. Unggah dan periksa</h2>

        <form method="post"
              action="{{ route('portal.import.preview') }}"
              enctype="multipart/form-data">
            @csrf

            <label>
                <span>File (boleh pilih lebih dari satu: .xlsx, .xls, atau .csv)</span>
                <input class="input" type="file" name="files[]" multiple accept=".xlsx,.xls,.csv,.txt" required>
            </label>

            <div style="margin-top:16px">
                <button class="btn primary" type="submit">Periksa file</button>
            </div>
        </form>
    </section>

    {{-- 4. HASIL PEMERIKSAAN --}}
    @if($report)
        <section class="panel">
            <h2 style="margin-top:0">4. Hasil pemeriksaan</h2>

            @if(!empty($report['errors']))
                <div class="flash" style="background:#fdecea;color:#b42318">
                    <strong>{{ count($report['errors']) }} masalah ditemukan. Belum ada data yang disimpan.</strong>
                    <div style="margin-top:8px">
                        @foreach(array_slice($report['errors'], 0, 100) as $e)
                            <div>{{ $e }}</div>
                        @endforeach

                        @if(count($report['errors']) > 100)
                            <div>... dan {{ count($report['errors']) - 100 }} masalah lain.</div>
                        @endif
                    </div>
                </div>

                <p class="muted">Perbaiki file, lalu unggah dan periksa lagi.</p>
            @else
                <div class="flash">
                    <strong>File lolos pemeriksaan.</strong> Ringkasan yang akan disimpan:
                </div>

                <div style="overflow:auto">
                    <table>
                        <tbody>
                            @foreach($report['summary'] as $label => $value)
                                <tr>
                                    <td>{{ $label }}</td>
                                    <td><strong>{{ $value }}</strong></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if(!empty($report['warnings']))
                <div style="margin-top:16px">
                    <strong>Catatan ({{ count($report['warnings']) }})</strong>
                    <div class="muted">
                        @foreach(array_slice($report['warnings'], 0, 100) as $w)
                            <div>{{ $w }}</div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if(!empty($report['can_save']))
                <form method="post" action="{{ route('portal.import.commit') }}" style="margin-top:20px">
                    @csrf
                    <button class="btn primary"
                            type="submit"
                            onclick="return confirm('Simpan data ini ke sistem?')">
                        Konfirmasi dan simpan
                    </button>
                </form>
            @endif
        </section>
    @endif
@endsection
