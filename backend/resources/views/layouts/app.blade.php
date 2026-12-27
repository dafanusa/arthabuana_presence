<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') · Artha Buana Presence</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/abp.css') }}">
    <link rel="stylesheet" href="{{ asset('css/abp-detail.css') }}?v=20261227-2">
</head>
<body>
<svg class="icon-sprite" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="icon-dashboard" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></symbol>
    <symbol id="icon-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></symbol>
    <symbol id="icon-users" viewBox="0 0 24 24"><circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2H3ZM17 5a3 3 0 0 1 0 6m1 3a5 5 0 0 1 3 5v1h-4"/></symbol>
    <symbol id="icon-document" viewBox="0 0 24 24"><path d="M6 2h8l5 5v15H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm8 0v5h5M8 12h8M8 16h8"/></symbol>
    <symbol id="icon-edit" viewBox="0 0 24 24"><path d="m4 20 4.2-1 10.7-10.7a2 2 0 0 0-2.8-2.8L5.4 16.2 4 20Zm10.7-13.3 2.8 2.8M13 20h7"/></symbol>
    <symbol id="icon-chart" viewBox="0 0 24 24"><path d="M3 21h18M6 17v-5m6 5V5m6 12V9"/></symbol>
    <symbol id="icon-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></symbol>
    <symbol id="icon-settings" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1 1 0 0 0 .2 1.1l-1.5 2.6a1 1 0 0 0-1.1.2l-1.1-.6a8 8 0 0 1-2 .8l-.4 1.2h-3l-.4-1.2a8 8 0 0 1-2-.8l-1.1.6a1 1 0 0 0-1.1-.2l-1.5-2.6A1 1 0 0 0 4.6 15l.1-1.3a8 8 0 0 1 0-2.2L4.6 10a1 1 0 0 0-.2-1.1l1.5-2.6a1 1 0 0 0 1.1-.2l1.1.6a8 8 0 0 1 2-.8l.4-1.2h3l.4 1.2a8 8 0 0 1 2 .8l1.1-.6a1 1 0 0 0 1.1.2l1.5 2.6A1 1 0 0 0 19.4 10l-.1 1.3a8 8 0 0 1 0 2.2l.1 1.5Z"/></symbol>
    <symbol id="icon-shield" viewBox="0 0 24 24"><path d="M12 2 20 5v6c0 5-3.4 8.7-8 11-4.6-2.3-8-6-8-11V5l8-3Zm-3 9 2 2 4-4"/></symbol>
    <symbol id="icon-activity" viewBox="0 0 24 24"><path d="M3 12h4l3-6 4 12 3-6h4"/></symbol>
    <symbol id="icon-building" viewBox="0 0 24 24"><path d="M4 21V5l8-3 8 3v16M8 9h2m4 0h2m-8 4h2m4 0h2m-8 4h2m4 0h2M10 21v-4h4v4"/></symbol>
    <symbol id="icon-briefcase" viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"/></symbol>
    <symbol id="icon-location" viewBox="0 0 24 24"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></symbol>
    <symbol id="icon-calendar" viewBox="0 0 24 24"><rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18M8 13h3m-3 4h3m3-4h3m-3 4h3"/></symbol>
    <symbol id="icon-sun" viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/></symbol>
    <symbol id="icon-leave" viewBox="0 0 24 24"><path d="M6 3h9l4 4v14H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm9 0v5h5M8 12h8M8 16h6"/></symbol>
</svg>
<div class="app-shell">
    <aside class="sidebar" id="app-sidebar">
        <a class="brand" href="{{ route('dashboard') }}"><span class="brand-mark"><img src="{{ asset('images/logo-mark-artha-2026.png') }}" alt="Logo Artha Buana"></span><span class="brand-copy"><strong>Artha Buana</strong><small>Presence workspace</small></span></a>
        <div class="sidebar-caption">MENU UTAMA</div>
        <nav aria-label="Navigasi utama">
            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-dashboard"/></svg>Dashboard</a>
            <a href="{{ route('attendance.index') }}" @class(['active' => request()->routeIs('attendance.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-clock"/></svg>Kehadiran</a>
            <a href="{{ route('attendance-corrections.index') }}" @class(['active' => request()->routeIs('attendance-corrections.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-edit"/></svg>Koreksi Absensi</a>
            <a href="{{ route('employees.index') }}" @class(['active' => request()->routeIs('employees.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-users"/></svg>Karyawan</a>
            <a href="{{ route('employee-registrations.index') }}" @class(['active' => request()->routeIs('employee-registrations.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-users"/></svg>Pendaftaran Karyawan</a>
            <a href="{{ route('leaves.index') }}" @class(['active' => request()->routeIs('leaves.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-document"/></svg>Pengajuan Izin</a>
            <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-chart"/></svg>Laporan</a>
            @if (auth()->user()->role->code === 'super_admin')
                <div class="nav-label">PENGELOLAAN</div>
                <a href="{{ route('admins.index') }}" @class(['active' => request()->routeIs('admins.*')])><svg class="nav-icon" aria-hidden="true"><use href="#icon-shield"/></svg>Akun Admin</a>
                @foreach ([
                    'departments' => ['label' => 'Lokasi Kerja', 'icon' => 'icon-building'],
                    'positions' => ['label' => 'Jabatan', 'icon' => 'icon-briefcase'],
                    'office_locations' => ['label' => 'Lokasi Absen', 'icon' => 'icon-location'],
                    'work_schedules' => ['label' => 'Jadwal Kerja', 'icon' => 'icon-calendar'],
                    'holidays' => ['label' => 'Hari Libur', 'icon' => 'icon-sun'],
                    'leave_types' => ['label' => 'Jenis Izin', 'icon' => 'icon-leave'],
                ] as $key => $item)
                    <a href="{{ route('master.index', $key) }}" @class(['active' => request()->route('resource') === $key])><svg class="nav-icon" aria-hidden="true"><use href="#{{ $item['icon'] }}"/></svg>{{ $item['label'] }}</a>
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
                request()->routeIs('attendance-corrections.*') => 'Tinjau permintaan koreksi absensi',
                request()->routeIs('employees.*') => 'Kelola akun dan penempatan karyawan',
                request()->routeIs('employee-registrations.*') => 'Verifikasi pendaftaran akun karyawan',
                request()->routeIs('leaves.*') => 'Tinjau dan proses pengajuan izin',
                request()->routeIs('reports.*') => 'Analisis dan ekspor data kehadiran',
                request()->routeIs('admins.*') => 'Kelola akun pengelola sistem',
                request()->routeIs('master.*') => 'Atur data referensi operasional',
                request()->routeIs('settings.*') => 'Konfigurasi kebijakan aplikasi',
                request()->routeIs('audit.*') => 'Lacak aktivitas pengelolaan sistem',
                default => 'Artha Buana Presence',
            };
        @endphp
        <header class="topbar"><div class="topbar-leading"><button class="sidebar-toggle" type="button" aria-label="Buka menu" aria-controls="app-sidebar" aria-expanded="false" onclick="document.body.classList.toggle('menu-open'); this.setAttribute('aria-expanded', document.body.classList.contains('menu-open'))">☰</button><span class="topbar-page-icon"><img src="{{ asset('images/logo-mark-artha-2026.png') }}" alt="Logo Artha Buana"></span><span class="topbar-page-copy"><strong>@yield('title')</strong><small>{{ $headerDescription }}</small></span></div><div class="topbar-user"><span class="topbar-date">{{ now('Asia/Jayapura')->translatedFormat('d F Y') }} WIT</span><span class="topbar-role">{{ auth()->user()->role->code === 'super_admin' ? 'Super Admin' : 'Admin' }}</span><span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><strong>{{ auth()->user()->name }}</strong><form action="{{ route('logout') }}" method="post">@csrf<button type="submit">Keluar</button></form></div></header>
        <main class="main-content">
            @if (session('success'))
                <div class="abp-toast-stack" aria-live="polite" aria-atomic="true"><div class="abp-toast abp-toast-success" data-auto-dismiss="true"><span class="abp-toast-icon">✓</span><div><strong>Berhasil</strong><p>{{ session('success') }}</p></div><button type="button" class="abp-toast-close" aria-label="Tutup">×</button></div></div>
            @endif
            @if ($errors->any())
                <div class="abp-toast-stack" aria-live="assertive" aria-atomic="true"><div class="abp-toast abp-toast-error" data-auto-dismiss="false"><span class="abp-toast-icon">!</span><div><strong>Perlu diperiksa</strong><p>@foreach ($errors->all() as $error){{ $error }}@if (! $loop->last)<br>@endif @endforeach</p></div><button type="button" class="abp-toast-close" aria-label="Tutup">×</button></div></div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<div class="abp-confirm-backdrop" id="abp-confirm-modal" hidden>
    <div class="abp-confirm-dialog" role="alertdialog" aria-modal="true" aria-labelledby="abp-confirm-title" aria-describedby="abp-confirm-message">
        <div class="abp-confirm-icon" id="abp-confirm-icon">?</div>
        <div class="abp-confirm-content">
            <h2 id="abp-confirm-title">Konfirmasi tindakan</h2>
            <p id="abp-confirm-message"></p>
            <div id="abp-confirm-input-wrap" hidden>
                <label for="abp-confirm-input" id="abp-confirm-input-label">Keterangan</label>
                <textarea id="abp-confirm-input" rows="3" placeholder="Tulis keterangan jika diperlukan"></textarea>
            </div>
            <div class="abp-confirm-actions">
                <button type="button" class="btn btn-outline-secondary" id="abp-confirm-cancel">Batal</button>
                <button type="button" class="btn btn-primary" id="abp-confirm-submit">Lanjutkan</button>
            </div>
        </div>
    </div>
</div>
<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script>
(() => {
    const modal = document.getElementById('abp-confirm-modal');
    const title = document.getElementById('abp-confirm-title');
    const message = document.getElementById('abp-confirm-message');
    const icon = document.getElementById('abp-confirm-icon');
    const inputWrap = document.getElementById('abp-confirm-input-wrap');
    const input = document.getElementById('abp-confirm-input');
    const inputLabel = document.getElementById('abp-confirm-input-label');
    const cancel = document.getElementById('abp-confirm-cancel');
    const submit = document.getElementById('abp-confirm-submit');
    let pending = null;

    const bindToast = (stack) => {
        const item = stack.querySelector('.abp-toast');
        stack.querySelector('.abp-toast-close')?.addEventListener('click', () => stack.remove());
        if (item?.dataset.autoDismiss === 'true') setTimeout(() => stack.remove(), 5500);
    };
    document.querySelectorAll('.abp-toast-stack').forEach(bindToast);

    const toast = (text, type = 'error') => {
        const stack = document.createElement('div');
        stack.className = 'abp-toast-stack';
        stack.setAttribute('aria-live', 'polite');
        stack.innerHTML = `<div class="abp-toast abp-toast-${type}" data-auto-dismiss="true"><span class="abp-toast-icon">${type === 'success' ? '✓' : '!'}</span><div><strong>${type === 'success' ? 'Berhasil' : 'Tidak dapat diproses'}</strong><p></p></div><button type="button" class="abp-toast-close" aria-label="Tutup">×</button></div>`;
        stack.querySelector('p').textContent = text;
        document.body.appendChild(stack);
        bindToast(stack);
    };
    const closeModal = () => { modal.hidden = true; document.body.classList.remove('abp-modal-open'); pending = null; };
    const openModal = (target, options = {}) => {
        pending = { target, options };
        title.textContent = options.title || 'Konfirmasi tindakan';
        message.textContent = options.message || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        icon.textContent = options.danger ? '!' : '?';
        icon.classList.toggle('danger', Boolean(options.danger));
        submit.textContent = options.submitLabel || 'Lanjutkan';
        submit.classList.toggle('btn-danger', Boolean(options.danger));
        submit.classList.toggle('btn-primary', !options.danger);
        inputWrap.hidden = !options.input;
        input.value = '';
        inputLabel.textContent = options.inputLabel || 'Keterangan';
        modal.hidden = false;
        document.body.classList.add('abp-modal-open');
        (options.input ? input : cancel).focus();
    };
    const submitTarget = () => {
        if (!pending) return;
        const { target, options } = pending;
        if (options.input && options.inputRequired && !input.value.trim()) { input.focus(); toast('Alasan atau keterangan wajib diisi.'); return; }
        if (options.input && options.inputTarget) { const targetInput = document.getElementById(options.inputTarget); if (targetInput) targetInput.value = input.value.trim(); }
        closeModal();
        if (target.form) {
            if (target.dataset.formaction) target.form.action = target.dataset.formaction;
            target.form.dataset.confirmed = 'true';
            target.form.requestSubmit();
        } else if (target.requestSubmit) {
            target.dataset.confirmed = 'true';
            target.requestSubmit();
        }
        else if (target.submit) target.submit();
    };
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmed === 'true') return;
        event.preventDefault();
        openModal(form, { message: form.dataset.confirm, title: form.dataset.confirmTitle, danger: form.dataset.confirmDanger === 'true', submitLabel: form.dataset.confirmSubmit, input: form.dataset.confirmInput === 'true', inputLabel: form.dataset.confirmInputLabel, inputRequired: form.dataset.confirmInputRequired === 'true', inputTarget: form.dataset.confirmInputTarget });
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-confirm]');
        if (!button) return;
        event.preventDefault();
        const form = button.form || (button.dataset.formId ? document.getElementById(button.dataset.formId) : null);
        if (!form) return;
        if (button.dataset.requireSelection === 'true' && !form.querySelector('.registration-checkbox:checked')) { toast(button.dataset.emptyMessage || 'Pilih minimal satu data terlebih dahulu.'); return; }
        openModal({ form, dataset: button.dataset }, { message: button.dataset.confirm, title: button.dataset.confirmTitle, danger: button.dataset.confirmDanger === 'true', submitLabel: button.dataset.confirmSubmit, input: button.dataset.confirmInput === 'true', inputLabel: button.dataset.confirmInputLabel, inputRequired: button.dataset.confirmInputRequired === 'true', inputTarget: button.dataset.confirmInputTarget });
    });
    submit.addEventListener('click', submitTarget);
    cancel.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });
})();
</script>
</body>
</html>
