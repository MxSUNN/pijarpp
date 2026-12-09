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

    <style>
        html,
        body {
            height: 100%;
            margin: 0;
        }

        .shell {
            display: flex;
            min-height: 100vh;
            align-items: stretch;
        }

        .sidebar {
            flex-shrink: 0;
            align-self: stretch;
            min-height: 100vh;
            max-height: 100vh;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .sidebar > .nav {
            flex-shrink: 0;
        }

        /* Maskot di pojok kiri bawah sidebar */
        .sidebar-mascot {
            width: 170px;
            height: auto;
            margin: auto 0 -26px 0px;
            padding-top: 24px;
            align-self: flex-start;
            flex-shrink: 0;
            pointer-events: none;
            user-select: none;
        }

        .main {
            flex: 1;
            min-width: 0;
            overflow-x: auto;
        }
    </style>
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
                $urlUsers = route('portal.administration', 'users');
                $urlRecap = route('portal.administration', 'recap');

                // Hak akses per grup
                $canLihatDosenPraktisi = in_array($role, ['super_admin', 'admin_pijar_suar']);
                $canLihatMitra = in_array($role, ['super_admin', 'admin_kerma']);
                $canKelolaUser = $role === 'super_admin';
                $canLihatRekap = $role === 'super_admin';
                $canLihatMateri = $role !== 'admin_kerma';
                $canLihatAkun = $canLihatDosenPraktisi || $canLihatMitra || $canKelolaUser;

                // Dropdown otomatis terbuka kalau sedang di salah satu halaman di dalamnya
                $monitoringOpen = request()->routeIs('portal.submissions', 'portal.submissions.show', 'portal.materials*')
                    || $urlNow === $urlRecap;

                $akunOpen = in_array($urlNow, [$urlLecturers, $urlPractitioners, $urlPartners, $urlUsers], true);
            @endphp

            <nav class="nav">

                {{-- 1. Dashboard --}}
                <a
                    class="{{ request()->routeIs('portal.dashboard*') ? 'active' : '' }}"
                    href="{{ route('portal.dashboard') }}"
                >
                    Dashboard
                </a>

                {{-- 2. Monitoring Pengajuan (dropdown) --}}
                <details class="nav-group" @if($monitoringOpen) open @endif>
                    <summary>Monitoring Pengajuan</summary>

                    <div class="nav-sub">

                        <a
                            class="{{ request()->routeIs('portal.submissions', 'portal.submissions.show') ? 'active' : '' }}"
                            href="{{ route('portal.submissions') }}"
                        >
                            Daftar Pengajuan
                        </a>

                        {{-- Pelaporan Bahan Mengajar (khusus Kerma tidak ada) --}}
                        @if($canLihatMateri)
                            <a
                                class="{{ request()->routeIs('portal.materials*') ? 'active' : '' }}"
                                href="{{ route('portal.materials') }}"
                            >
                                Pelaporan Bahan Mengajar
                            </a>
                        @endif

                        {{-- Rekapitulasi (khusus Super Admin) --}}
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

                {{-- 3. Akun & User (dropdown) --}}
                @if($canLihatAkun)
                    <details class="nav-group" @if($akunOpen) open @endif>
                        <summary>Akun &amp; User</summary>

                        <div class="nav-sub">

                            {{-- Khusus Super Admin --}}
                            @if($canKelolaUser)
                                <a
                                    class="{{ $urlNow === $urlUsers ? 'active' : '' }}"
                                    href="{{ $urlUsers }}"
                                >
                                    Pengguna &amp; Role
                                </a>
                            @endif

                            {{-- Super Admin dan Admin PIJAR-SUAR --}}
                            @if($canLihatDosenPraktisi)
                                <a
                                    class="{{ $urlNow === $urlLecturers ? 'active' : '' }}"
                                    href="{{ $urlLecturers }}"
                                >
                                    Data Dosen
                                </a>

                                <a
                                    class="{{ $urlNow === $urlPractitioners ? 'active' : '' }}"
                                    href="{{ $urlPractitioners }}"
                                >
                                    Data Praktisi
                                </a>
                            @endif

                            {{-- Super Admin dan Admin KERMA --}}
                            @if($canLihatMitra)
                                <a
                                    class="{{ $urlNow === $urlPartners ? 'active' : '' }}"
                                    href="{{ $urlPartners }}"
                                >
                                    Data Mitra
                                </a>
                            @endif

                        </div>
                    </details>
                @endif

                {{-- Jadwal Perkuliahan --}}
                <a
                    class="{{ request()->routeIs('portal.schedules') ? 'active' : '' }}"
                    href="{{ route('portal.schedules') }}"
                >
                    Jadwal Perkuliahan
                </a>

                {{-- Buat Pengajuan (khusus Kaprodi) --}}
                @if($role === 'kaprodi')
                    <a
                        class="{{ request()->routeIs('portal.submissions.create') ? 'active' : '' }}"
                        href="{{ route('portal.submissions.create') }}"
                    >
                        Buat Pengajuan
                    </a>
                @endif

                {{-- Panduan --}}
                <a
                    class="{{ request()->routeIs('portal.documents*') ? 'active' : '' }}"
                    href="{{ route('portal.documents') }}"
                >
                    Panduan
                </a>

                {{-- Khusus Super Admin --}}
                @if($role === 'super_admin')
                    <a
                        class="{{ $urlNow === route('portal.administration', 'master') ? 'active' : '' }}"
                        href="{{ route('portal.administration', 'master') }}"
                    >
                        Data Master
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
                    <button class="topbar-menu mobile" data-menu aria-label="Buka menu">
                        <span aria-hidden="true">☰</span>
                    </button>

                    <div class="topbar-page">
                        <span>PIJAR-HUB</span>
                        <strong>@yield('title', 'Dashboard')</strong>
                    </div>
                </div>

                <div class="topbar-user">
                    <div class="topbar-avatar" aria-hidden="true">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </div>

                    <div class="topbar-profile">
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ ucwords(str_replace('_', ' ', auth()->user()->role)) }}</small>
                    </div>

                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="topbar-logout" type="submit">Logout</button>
                    </form>
                </div>

            </header>

            {{-- PAGE CONTENT --}}
            <div class="content">

                @if(session('success'))
                    <div class="flash">
                        {{session('success')}}
                    </div>
                @endif

                {{-- Pesan Error Validasi --}}
                @if($errors->any())
                    <div class="flash" style="background:#fdecea;color:#b42318">
                        @foreach($errors->all() as $e)
                            <div>{{$e}}</div>
                        @endforeach
                    </div>
                @endif

                @yield('content')

            </div>

        </main>

    </div>

</body>

</html>
