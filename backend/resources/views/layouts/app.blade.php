<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Artha Buana Presence</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/abp.css') }}">
    <link rel="stylesheet" href="{{ asset('css/abp-detail.css') }}">
</head>
<body>
<svg class="icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2H3ZM17 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5v1h-4"/></symbol>
    <symbol id="icon-document" viewBox="0 0 24 24"><path d="M6 2h8l5 5v15H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm8 0v5h5M8 12h8M8 16h8"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M3 21h18M6 17v-5m6 5V5m6 12V9"/></symbol>
    <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="icon-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1 1 0 0 0 .2 1.1l-1.5 2.6a1 1 0 0 0-1.1.2l-1.1-.6a8 8 0 0 1-2 .8l-.4 1.2h-3l-.4-1.2a8 8 0 0 1-2-.8l-1.1.6a1 1 0 0 0-1.1-.2l-1.5-2.6A1 1 0 0 0 4.6 15l.1-1.3a8 8 0 0 1 0-2.2L4.6 10a1 1 0 0 0-.2-1.1l1.5-2.6a1 1 0 0 0 1.1-.2l1.1.6a8 8 0 0 1 2-.8l.4-1.2h3l.4 1.2a8 8 0 0 1 2 .8l1.1-.6a1 1 0 0 0 1.1.2l1.5 2.6A1 1 0 0 0 19.4 10l-.1 1.3a8 8 0 0 1 0 2.2l.1 1.5Z"/></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5-3.4 8.7-8 11-4.6-2.3-8-6-8-11V5l8-3Zm-3 9 2 2 4-4"/></symbol>
    <symbol id="icon-activity" viewBox="0 0 24 24"><path d="M3 12h4l3-6 4 12 3-6h4"/></symbol>
</svg>
<div class="app-shell">
    <aside class="sidebar" id="app-sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark"><img src="{{ asset('images/logo-mark-artha-2026.png') }}" alt="Logo Artha Buana"></span><span class="brand-copy"><strong>Artha Buana</strong><small>Presence workspace</small></span></a>
        <div class="sidebar-caption">MENU UTAMA</div>
        <nav aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-dashboard"/></svg>Dashboard</a>
            <a href="{{ route('attendance.index') }}" @class(['active' => request()->routeIs('attendance.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-clock"/></svg>Kehadiran</a>
            <a href="{{ route('employees.index') }}" @class(['active' => request()->routeIs('employees.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-users"/></svg>Karyawan</a>
            <a href="{{ route('leaves.index') }}" @class(['active' => request()->routeIs('leaves.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-document"/></svg>Pengajuan Izin</a>
            <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-chart"/></svg>Laporan</a>
            @if (auth()->user()->role->code === 'super_admin')
                <div class="nav-label">PENGELOLAAN</div>
                <a href="{{ route('admins.index') }}" @class(['active' => request()->routeIs('admins.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-shield"/></svg>Akun Admin</a>
                @foreach (['departments' => 'Departemen', 'positions' => 'Jabatan', 'office_locations' => 'Lokasi Kantor', 'work_schedules' => 'Jadwal Kerja', 'holidays' => 'Hari Libur', 'leave_types' => 'Jenis Izin'] as $key => $label)
                    <a href="{{ route('master.index', $key) }}" @class(['active' => request()->route('resource') === $key])><svg class="nav-icon" aria-hidden="true"><use href="#icon-grid"/></svg>{{ $label }}</a>
                @endforeach
                <div class="nav-label">SISTEM</div>
                <a href="{{ route('settings.edit') }}" @class(['active' => request()->routeIs('settings.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-settings"/></svg>Pengaturan</a>
                <a href="{{ route('audit.index') }}" @class(['active' => request()->routeIs('audit.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-activity"/></svg>Audit Log</a>
            @endif
        </nav>
        <div class="sidebar-footer"><span class="online-dot"></span> Sistem aktif <small>Artha Buana Presence</small></div>
    </aside>
    <button class="menu-scrim" type="button" aria-label="Tutup menu" onclick="document.body.classList.remove('menu-open'); document.querySelector('.sidebar-toggle').setAttribute('aria-expanded', 'false')"></button>
    <div class="main-shell">
        @php
            $headerDescription = match (true) {
                request()->routeIs('dashboard') => 'Ringkasan kehadiran dan aktivitas tim',
                request()->routeIs('attendance.*') => 'Pantau absensi harian karyawan',
                request()->routeIs('employees.*') => 'Kelola akun dan penempatan karyawan',
                request()->routeIs('leaves.*') => 'Tinjau dan proses pengajuan izin',
                request()->routeIs('reports.*') => 'Analisis dan ekspor data kehadiran',
                request()->routeIs('admins.*') => 'Kelola akun pengelola sistem',
                request()->routeIs('master.*') => 'Atur data referensi operasional',
                request()->routeIs('settings.*') => 'Konfigurasi kebijakan aplikasi',
                request()->routeIs('audit.*') => 'Lacak aktivitas pengelolaan sistem',
                default => 'Artha Buana Presence',
            };
        @endphp
        <header class="topbar"><div class="topbar-leading"><button class="sidebar-toggle" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false" onclick="document.body.classList.toggle('menu-open'); this.setAttribute('aria-expanded', document.body.classList.contains('menu-open'))">☰</button><span class="topbar-page-icon"><img src="{{ asset('images/logo-mark-artha-2026.png') }}" alt="Logo Artha Buana"></span><span class="topbar-page-copy"><strong>@yield('title')</strong><small>{{ $headerDescription }}</small></span></div><div class="topbar-user"><span class="topbar-date">{{ now('Asia/Jakarta')->translatedFormat('d F Y') }}</span><span class="topbar-role">{{ auth()->user()->role->code === 'super_admin' ? 'Super Admin' : 'Admin' }}</span><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><strong>{{ auth()->user()->name }}</strong><form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form></div></header>
        <main class="main-content">
            @if (session('success')) <div class="alert alert-success" role="status">{{ session('success') }}</div> @endif
            @if ($errors->any()) <div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
</body>
</html>
