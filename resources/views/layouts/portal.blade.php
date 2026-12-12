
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
        /* ==================================================
           LAYOUT DASAR
        ================================================== */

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
            background: #133F2C;
        }

        .sidebar > .nav {
            flex-shrink: 0;
        }

        .sidebar-mascot {
            width: 170px;
            height: auto;
            margin: auto 0 -26px 0;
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

        /* ==================================================
           BRANDING PIJAR-HUB
        ================================================== */

        .sidebar .brand {
            color: #FFFFFF;
        }

        .sidebar .brand span {
            color: #E98A35 !important;
        }

        .topbar-page .brand-pijar {
            color: #194D35;
        }

        .topbar-page .brand-hub {
            color: #E98A35 !important;
        }

        /* ==================================================
           SEMUA MENU SIDEBAR
           HIJAU GELAP DENGAN TEKS PUTIH
        ================================================== */

        .nav > a,
        .nav > .nav-group > summary {
            background: #133F2C !important;
            border: 1px solid transparent !important;
            color: #FFFFFF !important;
            font-weight: 600;
            border-radius: 10px;
            transition:
                background-color 0.2s ease,
                color 0.2s ease,
                border-color 0.2s ease;
        }

        /* Hover menu utama */
        .nav > a:hover,
        .nav > .nav-group > summary:hover {
            background: #133F2C !important;
            border-color: transparent !important;
            color: #FFFFFF !important;
        }

        /* Menu utama aktif */
        .nav > a.active {
            background: #133F2C !important;
            border-color: transparent !important;
            color: #FFFFFF !important;
            font-weight: 700;
        }

        /* Dropdown terbuka */
        .nav > .nav-group[open] > summary {
            background: #133F2C !important;
            border-color: transparent !important;
            color: #FFFFFF !important;
            font-weight: 700;
        }

        /* ==================================================
           SUBMENU
           HIJAU GELAP + BORDER ORANYE
        ================================================== */

        .nav-sub {
            display: grid;
            gap: 5px;
            margin: 6px 0 8px 14px;
            padding-left: 10px;
            border-left: 2px solid rgba(233, 138, 53, 0.45);
        }

        .nav-sub a {
            display: block;
            padding: 10px 12px;
            margin-bottom: 2px;
            background: #133F2C !important;
            border: 1px solid #E98A35 !important;
            border-radius: 9px;
            color: #FFFFFF !important;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition:
                background-color 0.2s ease,
                border-color 0.2s ease;
        }

        /* Hover submenu */
        .nav-sub a:hover {
            background: #133F2C !important;
            border-color: #FFC16B !important;
            color: #FFFFFF !important;
        }

        /* Submenu aktif */
        .nav-sub a.active {
            background: #133F2C !important;
            border: 2px solid #E98A35 !important;
            color: #FFFFFF !important;
            font-weight: 700;
        }

        /* ==================================================
           TOPBAR
        ================================================== */

        .topbar {
            background: #FFFFFF;
        }

        /* ==================================================
           RESPONSIVE
        ================================================== */

        @media (max-width: 900px) {
            .shell {
                display: block;
            }

            .sidebar {
                position: fixed;
                z-index: 20;
                width: 270px;
                transform: translateX(-100%);
                transition: transform 0.2s ease;
            }

            .sidebar.open {
                transform: none;
            }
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
                $canLihatDosenPraktisi = in_array($role, [
                    'super_admin',
                    'admin_pijar_suar'
                ]);

                $canLihatMitra = in_array($role, [
                    'super_admin',
                    'admin_kerma'
                ]);

                $canKelolaUser = $role === 'super_admin';
                $canLihatRekap = $role === 'super_admin';
                $canLihatLaporan = in_array($role, ['super_admin', 'admin_pijar_suar']);
                $canLihatMateri = $role !== 'admin_kerma';

                $canLihatAkun =
                    $canLihatDosenPraktisi ||
                    $canLihatMitra ||
                    $canKelolaUser;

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
                    $urlUsers
                ], true);
            @endphp

            <nav class="nav">

                {{-- DASHBOARD --}}
                <a
                    class="{{ request()->routeIs('portal.dashboard*') ? 'active' : '' }}"
                    href="{{ route('portal.dashboard') }}"
                >
                    Dashboard
                </a>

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

                {{-- AKUN & USER --}}
                @if($canLihatAkun)

                    <details class="nav-group" @if($akunOpen) open @endif>

                        <summary>
                            Akun &amp; User
                        </summary>

                        <div class="nav-sub">

                            @if($canKelolaUser)
                                <a
                                    class="{{ $urlNow === $urlUsers ? 'active' : '' }}"
                                    href="{{ $urlUsers }}"
                                >
                                    Pengguna &amp; Role
                                </a>
                            @endif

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

                {{-- JADWAL PERKULIAHAN --}}
                <a
                    class="{{ request()->routeIs('portal.schedules') ? 'active' : '' }}"
                    href="{{ route('portal.schedules') }}"
                >
                    Jadwal Perkuliahan
                </a>

                {{-- BUAT PENGAJUAN --}}
                @if($role === 'kaprodi')
                    <a
                        class="{{ request()->routeIs('portal.submissions.create') ? 'active' : '' }}"
                        href="{{ route('portal.submissions.create') }}"
                    >
                        Buat Pengajuan
                    </a>
                @endif

                {{-- PANDUAN --}}
                <a
                    class="{{ request()->routeIs('portal.documents*') ? 'active' : '' }}"
                    href="{{ route('portal.documents') }}"
                >
                    Panduan
                </a>

                {{-- SUPER ADMIN --}}
                @if($role === 'super_admin')

                    <a
                        class="{{ request()->routeIs('portal.import*') ? 'active' : '' }}"
                        href="{{ route('portal.import') }}"
                    >
                        Import Data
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

</body>

</html>
