
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">

    <title>@yield('title','PIJAR–SUAR')</title>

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
                PIJAR<span>-SUAR</span>
            </div>

            <p style="color:#a9c4b4;font-size:12px">
                Sistem Informasi Praktisi Mengajar
            </p>

            <nav class="nav">

                {{-- Dashboard --}}
                <a
                    class="{{ request()->routeIs('portal.dashboard*') ? 'active' : '' }}"
                    href="{{ route('portal.dashboard') }}"
                >
                    Dashboard
                </a>

                {{-- Jadwal Perkuliahan --}}
                <a
                    class="{{ request()->routeIs('portal.schedules') ? 'active' : '' }}"
                    href="{{ route('portal.schedules') }}"
                >
                    Jadwal Perkuliahan
                </a>

                {{-- Buat Pengajuan (khusus Kaprodi) --}}
                @if(auth()->user()->role === 'kaprodi')
                    <a
                        class="{{ request()->routeIs('portal.submissions.create') ? 'active' : '' }}"
                        href="{{ route('portal.submissions.create') }}"
                    >
                        Buat Pengajuan
                    </a>
                @endif

        
       {{-- Pelaporan Bahan Mengajar & khusus kerma ngga ada--}}
                  @if (auth()->user()->role !== 'admin_kerma')
                <a
              
                    class="{{ request()->routeIs('portal.materials*') ? 'active' : '' }}"
                    href="{{ route('portal.materials') }}"
                >
                    Pelaporan Bahan Mengajar
                </a>
                 @endif

                {{-- Monitoring Pengajuan --}}
                <a

                    class="{{ request()->routeIs('portal.submissions') || request()->routeIs('portal.submissions.show') ? 'active' : '' }}"
                    href="{{ route('portal.submissions') }}"
                >
                    Monitoring Pengajuan
                </a>

                {{-- Panduan --}}
                <a
                    class="{{ request()->routeIs('portal.documents*') ? 'active' : '' }}"
                    href="{{ route('portal.documents') }}"
                >
                    Panduan
                </a>
                {{-- Super Admin dan Admin PIJAR-SUAR --}}
                @if(in_array(auth()->user()->role, ['super_admin', 'admin_pijar_suar']))
                    <a href="{{ route('portal.directory', 'lecturers') }}">
                        Data Dosen
                    </a>

                    <a href="{{ route('portal.directory', 'practitioners') }}">
                        Data Praktisi
                    </a>
                @endif

                {{-- Super Admin dan Admin KERMA --}}
                @if(in_array(auth()->user()->role, ['super_admin', 'admin_kerma']))
                    <a href="{{ route('portal.directory', 'partners') }}">
                        Data Mitra
                    </a>
                @endif

                {{-- Khusus Super Admin --}}
                @if(auth()->user()->role === 'super_admin')
                    <a href="{{ route('portal.administration', 'users') }}">
                        Pengguna & Role
                    </a>

                    <a href="{{ route('portal.administration', 'master') }}">
                        Data Master
                    </a>

                    <a href="{{ route('portal.administration', 'recap') }}">
                        Rekapitulasi
                    </a>

                    <a href="{{ route('portal.administration', 'audit') }}">
                        Audit Log
                    </a>
                @endif

            </nav>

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
                        <span>PIJAR-SUAR</span>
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
                        <button class="topbar-logout" type="submit">Log out</button>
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
