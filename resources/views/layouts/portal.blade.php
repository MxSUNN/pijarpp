
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>@yield('title','PIJAR–HUB')</title>

    @vite([
        'resources/css/app.css',
        'resources/js/app.js'
    ])
</head>

<body>

    <div class="shell">

        {{-- SIDEBAR --}}
        <aside class="sidebar">

            <div class="brand">
                PIJAR<span>-HUB</span>
            </div>

            <p style="color:#a9c4b4;font-size:12px">
                Sistem Informasi Praktisi Mengajar
            </p>

            @php
                $role = auth()->user()->role;
                $urlNow = request()->url();

                $urlLecturers = route('portal.directory', 'lecturers');
                $urlPractitioners = route('portal.directory', 'practitioners');
                $urlPartners = route('portal.directory', 'partners');
                $urlStudyPrograms = route('portal.directory', 'study_programs');
                $urlCourses = route('portal.courses.index');
                $urlUsers = route('portal.administration', 'users');
                $urlRecap = route('portal.administration', 'recap');

                // Hak akses per grup
                $canLihatDosenPraktisi = in_array($role, [
                    'super_admin',
                    'admin_pijar_suar'
                ]);

                // Admin kerma ikut mengelola Data Praktisi
                $canLihatPraktisi = in_array($role, [
                    'super_admin',
                    'admin_pijar_suar',
                    'admin_kerma'
                ]);

                $canLihatMitra = in_array($role, [
                    'super_admin',
                    'admin_kerma'
                ]);

                $canKelolaUser = $role === 'super_admin';
                $canLihatRekap = $role === 'super_admin';
                $canLihatLaporan = in_array($role, ['super_admin', 'admin_pijar_suar']);
                $canLihatMateri = $role !== 'admin_kerma';

                // Dropdown Data Master: dosen, praktisi, mitra
                $canLihatAkun =
                    $canLihatDosenPraktisi ||
                    $canLihatMitra;

                // Dropdown otomatis terbuka
                $monitoringOpen =
                    request()->routeIs(
                        'portal.submissions',
                        'portal.submissions.show',
                        'portal.materials*',
                        'portal.reports*'
                    ) || $urlNow === $urlRecap;

                $akunOpen = in_array($urlNow, [
                    $urlLecturers,
                    $urlPractitioners,
                    $urlPartners,
                    $urlStudyPrograms
                ], true) || request()->routeIs('portal.courses*', 'portal.kaprodi*');
            @endphp

            <nav class="nav">

                {{-- DASHBOARD --}}
                <a
                    class="{{ request()->routeIs('portal.dashboard*') ? 'active' : '' }}"
                    href="{{ route('portal.dashboard') }}"
                >
                    Dashboard
                </a>

                {{-- SUPER ADMIN: Pengguna & Role dan Jadwal di atas Monitoring Pengajuan --}}
                @if($role === 'super_admin')
                    <a
                        class="{{ $urlNow === $urlUsers ? 'active' : '' }}"
                        href="{{ $urlUsers }}"
                    >
                        Pengguna &amp; Role
                    </a>

                    <a
                        class="{{ request()->routeIs('portal.schedules') ? 'active' : '' }}"
                        href="{{ route('portal.schedules') }}"
                    >
                        Jadwal Perkuliahan
                    </a>
                @endif

                {{-- MONITORING PENGAJUAN --}}
                <details class="nav-group" @if($monitoringOpen) open @endif>

                    <summary>
                        Monitoring Pengajuan
                    </summary>

                    <div class="nav-sub">

                        <a
                            class="{{ request()->routeIs('portal.submissions', 'portal.submissions.show') ? 'active' : '' }}"
                            href="{{ route('portal.submissions') }}"
                        >
                            Daftar Pengajuan
                        </a>

                        @if($canLihatMateri)
                            <a
                                class="{{ request()->routeIs('portal.materials*') ? 'active' : '' }}"
                                href="{{ route('portal.materials') }}"
                            >
                                Pelaporan Bahan Mengajar
                            </a>
                        @endif

                        @if($canLihatLaporan)
                            <a
                                class="{{ request()->routeIs('portal.reports*') ? 'active' : '' }}"
                                href="{{ route('portal.reports.index') }}"
                            >
                                Laporan Kelas
                            </a>
                        @endif

                        @if($canLihatRekap)
                            <a
                                class="{{ $urlNow === $urlRecap ? 'active' : '' }}"
                                href="{{ $urlRecap }}"
                            >
                                Rekapitulasi
                            </a>
                        @endif

                    </div>

                </details>


                {{-- DATA MASTER --}}
                @if($canLihatAkun)

                    <details class="nav-group" @if($akunOpen) open @endif>

                        <summary>
                            Data Master
                        </summary>

                        <div class="nav-sub">


                            @if($canLihatDosenPraktisi)

                                <a
                                    class="{{ $urlNow === $urlLecturers ? 'active' : '' }}"
                                    href="{{ $urlLecturers }}"
                                >
                                    Data Dosen
                                </a>

                            @endif

                            @if($canLihatPraktisi)
                                <a
                                    class="{{ $urlNow === $urlPractitioners ? 'active' : '' }}"
                                    href="{{ $urlPractitioners }}"
                                >
                                    Data Praktisi
                                </a>
                            @endif

                            @if($canLihatMitra)
                                <a
                                    class="{{ $urlNow === $urlPartners ? 'active' : '' }}"
                                    href="{{ $urlPartners }}"
                                >
                                    Data Mitra
                                </a>
                            @endif

                            @if($role === 'super_admin')
                                <a
                                    class="{{ request()->routeIs('portal.kaprodi*') ? 'active' : '' }}"
                                    href="{{ route('portal.kaprodi.index') }}"
                                >
                                    Data Kaprodi
                                </a>
                            @endif

                            @if($canLihatDosenPraktisi)
                                <a
                                    class="{{ $urlNow === $urlStudyPrograms ? 'active' : '' }}"
                                    href="{{ $urlStudyPrograms }}"
                                >
                                    Data Program Studi
                                </a>

                                <a
                                    class="{{ request()->routeIs('portal.courses*') ? 'active' : '' }}"
                                    href="{{ $urlCourses }}"
                                >
                                    Data Mata Kuliah
                                </a>
                            @endif

                        </div>

                    </details>

                @endif

                {{-- JADWAL PERKULIAHAN (role lain; super admin di atas) --}}
                @if($role !== 'super_admin')
                    <a
                        class="{{ request()->routeIs('portal.schedules') ? 'active' : '' }}"
                        href="{{ route('portal.schedules') }}"
                    >
                        Jadwal Perkuliahan
                    </a>
                @endif

                {{-- BUAT PENGAJUAN --}}
                @if($role === 'kaprodi')
                    <a
                        class="{{ request()->routeIs('portal.submissions.create') ? 'active' : '' }}"
                        href="{{ route('portal.submissions.create') }}"
                    >
                        Buat Pengajuan
                    </a>
                @endif

                

                {{-- SUPER ADMIN --}}
                @if($role === 'super_admin')

                    <a
                        class="{{ request()->routeIs('portal.periods*') ? 'active' : '' }}"
                        href="{{ route('portal.periods.index') }}"
                    >
                        Periode Akademik
                    </a>

                    <a
                        class="{{ request()->routeIs('portal.import*') ? 'active' : '' }}"
                        href="{{ route('portal.import') }}"
                    >
                        Impor Data
                    </a>

                    <a
                        class="{{ $urlNow === route('portal.administration', 'audit') ? 'active' : '' }}"
                        href="{{ route('portal.administration', 'audit') }}"
                    >
                        Audit Log
                    </a>

                    <a
                        class="{{ request()->routeIs('portal.activity*') ? 'active' : '' }}"
                        href="{{ route('portal.activity.index') }}"
                    >
                        Aktivitas Akun
                    </a>

                {{-- PANDUAN --}}
                    <a
                        class="{{ request()->routeIs('portal.documents*') ? 'active' : '' }}"
                        href="{{ route('portal.documents') }}"
                    >
                        Panduan
                    </a>

                @endif

            </nav>

            {{-- MASKOT --}}
            <img
                class="sidebar-mascot"
                src="{{ asset('images/adita.gif') }}"
                alt=""
                aria-hidden="true"
            >

        </aside>

        {{-- MAIN CONTENT --}}
        <main class="main">

            {{-- TOPBAR --}}
            <header class="topbar">

                <div class="topbar-left">

                    <button
                        class="topbar-menu mobile"
                        data-menu
                        aria-label="Buka menu"
                    >
                        <span aria-hidden="true">☰</span>
                    </button>

                    <div class="topbar-page">

                        <span>
                            <span class="brand-pijar">PIJAR</span><span class="brand-hub">-HUB</span>
                        </span>

                        <strong>
                            @yield('title', 'Dashboard')
                        </strong>

                    </div>

                </div>

                <div class="topbar-user">

                    {{-- LONCENG NOTIFIKASI --}}
                    @include('portal.partials.notif-bell')

                    <div class="topbar-avatar" aria-hidden="true">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="topbar-profile">
                        <strong>{{ auth()->user()->name }}</strong>

                        <small>
                            {{ ucwords(str_replace('_', ' ', auth()->user()->role)) }}
                        </small>
                    </div>

                    {{-- LOGOUT --}}
                    <form method="post" action="{{ route('logout') }}">
                        @csrf

                        <button
                            class="topbar-logout"
                            type="submit"
                        >
                            Logout
                        </button>
                    </form>

                </div>

            </header>

            {{-- PAGE CONTENT --}}
            <div class="content">

                {{-- SUCCESS MESSAGE --}}
                @if(session('success'))
                    <div class="flash">
                        {{ session('success') }}
                    </div>
                @endif

                {{-- VALIDATION ERRORS --}}
                @if($errors->any())
                    <div
                        class="flash"
                        style="background:#fdecea;color:#b42318"
                    >
                        @foreach($errors->all() as $e)
                            <div>{{ $e }}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')

            </div>

        </main>

    </div>

    @include('portal.partials.notif-assets')
    @include('portal.partials.column-filters')

</body>

</html>
