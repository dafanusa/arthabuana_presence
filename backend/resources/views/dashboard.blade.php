@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
<div class="dashboard-hero">
    <div><span class="eyebrow">SELAMAT DATANG, {{ mb_strtoupper(auth()->user()->name) }}</span><h2>Dashboard Kehadiran</h2><p>Pantau kehadiran tim untuk {{ $date->translatedFormat('d F Y') }}.</p></div>
    <form method="get"><label class="visually-hidden" for="dashboard-date">Tanggal</label><input id="dashboard-date" class="form-control" type="date" name="date" value="{{ $date->toDateString() }}"><button class="btn" type="submit">Terapkan</button></form>
</div>

<div class="summary-strip">
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-users"/></svg></span><small>Karyawan Aktif</small><strong>{{ $totalEmployees }}</strong><em>Total karyawan</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-users"/></svg></span><small>Karyawan Nonaktif</small><strong>{{ $totalInactiveEmployees }}</strong><em>Tetap tersimpan</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-shield"/></svg></span><small>Hadir</small><strong>{{ ($counts['present'] ?? 0) + ($counts['late'] ?? 0) }}</strong><em>Tercatat hadir</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-clock"/></svg></span><small>Belum Hadir</small><strong>{{ $counts['not_arrived'] ?? 0 }}</strong><em>Menunggu absensi</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-clock"/></svg></span><small>Terlambat</small><strong>{{ $counts['late'] ?? 0 }}</strong><em>Lewat jam masuk</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-document"/></svg></span><small>Izin</small><strong>{{ $counts['leave'] ?? 0 }}</strong><em>Izin disetujui</em></div>
    <div><span class="metric-icon"><svg aria-hidden="true"><use href="#icon-activity"/></svg></span><small>Alpha</small><strong>{{ $counts['absent'] ?? 0 }}</strong><em>Tanpa keterangan</em></div>
</div>

<div class="dashboard-shortcuts" aria-label="Akses cepat">
    <a href="{{ route('attendance.index', ['date' => $date->toDateString()]) }}"><span class="shortcut-icon"><svg aria-hidden="true"><use href="#icon-clock"/></svg></span><span><strong>Kehadiran</strong><small>Lihat absensi harian</small></span><b aria-hidden="true">›</b></a>
    <a href="{{ route('employees.index') }}"><span class="shortcut-icon"><svg aria-hidden="true"><use href="#icon-users"/></svg></span><span><strong>Karyawan</strong><small>Data dan penempatan</small></span><b aria-hidden="true">›</b></a>
    <a href="{{ route('leaves.index') }}"><span class="shortcut-icon"><svg aria-hidden="true"><use href="#icon-document"/></svg></span><span><strong>Pengajuan izin</strong><small>Tinjau permintaan</small></span><b aria-hidden="true">›</b></a>
    <a href="{{ route('reports.index') }}"><span class="shortcut-icon"><svg aria-hidden="true"><use href="#icon-chart"/></svg></span><span><strong>Laporan</strong><small>Rekap dan ekspor data</small></span><b aria-hidden="true">›</b></a>
</div>

<section class="content-section">
    <div class="section-heading"><div><h2>Status karyawan</h2><small class="text-secondary">Karyawan nonaktif tetap tampil dan dapat diaktifkan kembali.</small></div><a href="{{ route('employees.index') }}">Kelola karyawan</a></div>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Nama</th><th>ID Karyawan</th><th>Lokasi Kerja</th><th>Jabatan</th><th>Status</th></tr></thead>
        <tbody>@forelse ($employees as $employee)
            @php
                $employeeName = $employee->user?->name ?: 'Karyawan sudah dihapus';
            @endphp
            <tr><td><span class="table-person"><span class="person-avatar">{{ mb_strtoupper(mb_substr($employeeName, 0, 1)) }}</span><strong>{{ $employeeName }}</strong></span></td><td>{{ $employee->employee_code ?: '-' }}</td><td>{{ $employee->department?->name ?: 'Data tidak tersedia' }}</td><td>{{ $employee->position?->name ?: 'Data tidak tersedia' }}</td><td><span class="status {{ $employee->is_active ? 'status-present' : 'status-scheduled' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
        @empty <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data karyawan.</td></tr>@endforelse</tbody>
    </table></div>
</section>

@php
    $presentToday = ($counts['present'] ?? 0) + ($counts['late'] ?? 0);
    $pendingToday = $counts['not_arrived'] ?? 0;
    $leaveToday = $counts['leave'] ?? 0;
    $absentToday = $counts['absent'] ?? 0;
    $attendanceRate = $totalScheduled ? round($presentToday / $totalScheduled * 100) : 0;
@endphp
<section class="content-section attendance-progress">
    <div class="section-heading"><div><h2>Progres absensi hari ini</h2><small class="text-secondary">{{ $totalScheduled }} karyawan terjadwal pada {{ $date->translatedFormat('d F Y') }}</small></div><a href="{{ route('attendance.index', ['date' => $date->toDateString()]) }}">Detail kehadiran</a></div>
    <div class="attendance-progress-body">
        <div class="progress-donut" style="--progress:{{ $attendanceRate }}%" role="img" aria-label="{{ $attendanceRate }} persen karyawan terjadwal hadir">
            <div class="progress-donut-inner"><strong>{{ $attendanceRate }}%</strong><span>Hadir</span></div>
        </div>
        <div class="progress-breakdown">
            @foreach ([
                ['Hadir', $presentToday, 'present'],
                ['Belum hadir', $pendingToday, 'pending'],
                ['Izin', $leaveToday, 'leave'],
                ['Alpha', $absentToday, 'absent'],
            ] as [$label, $count, $kind])
                <div class="progress-row">
                    <div class="progress-row-heading"><span>{{ $label }}</span><strong>{{ $count }} / {{ $totalScheduled }}</strong></div>
                    <div class="progress-track"><div class="progress-fill progress-{{ $kind }}" style="width:{{ $totalScheduled ? round($count / $totalScheduled * 100) : 0 }}%"></div></div>
                </div>
            @endforeach
        </div>
    </div>
    <p class="progress-note">Persentase dihitung dari karyawan yang memiliki jadwal kerja hari ini. Terlambat termasuk dalam jumlah hadir.</p>
</section>

<div class="dashboard-overview-grid">
<section class="content-section">
    <div class="section-heading"><h2>Kehadiran hari ini</h2><a href="{{ route('attendance.index', ['date' => $date->toDateString()]) }}">Lihat semua</a></div>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Nama</th><th>ID Karyawan</th><th>Lokasi Kerja</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
        <tbody>@forelse ($rows as $row)
            <tr><td><span class="table-person"><span class="person-avatar">{{ mb_strtoupper(mb_substr($row['name'], 0, 1)) }}</span><strong>{{ $row['name'] }}</strong></span></td><td>{{ $row['employee_code'] }}</td><td>{{ $row['department'] }}</td>
                <td>{{ $row['check_in_at'] ?? '—' }}</td><td>{{ $row['check_out_at'] ?? '—' }}</td>
                <td><span class="status status-{{ $row['status'] }}">{{ __('status.'.$row['status']) }}</span></td></tr>
        @empty <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada jadwal kerja untuk tanggal ini.</td></tr> @endforelse</tbody>
    </table></div>
</section>

<section class="content-section">
    <div class="section-heading"><h2>Tren Kehadiran 7 Hari</h2><small class="text-secondary">Karyawan hadir dibanding jadwal</small></div>
    <div class="trend-chart">
        @foreach ($trend as $day)
            <div class="trend-day" title="{{ $day['present'] }} dari {{ $day['scheduled'] }} terjadwal">
                <small>{{ $day['present'] }}/{{ $day['scheduled'] }}</small>
                <div class="trend-bar-slot"><div class="trend-bar" style="height:{{ $day['scheduled'] ? max(4, round($day['present'] / $day['scheduled'] * 96)) : 4 }}px"></div></div>
                <small>{{ $day['date']->translatedFormat('D') }}</small>
            </div>
        @endforeach
    </div>
</section>
</div>

@if (auth()->user()->role?->code === 'super_admin')
<section class="content-section">
    <div class="section-heading"><h2>Rekap {{ $date->translatedFormat('F Y') }}</h2><a href="{{ route('reports.index', ['period' => 'monthly', 'date' => $date->toDateString()]) }}">Laporan lengkap</a></div>
    <div class="monthly-counters">
        <div><span class="status status-present">Hadir</span><strong>{{ ($monthCounts['present'] ?? 0) + ($monthCounts['late'] ?? 0) }}</strong></div>
        <div><span class="status status-leave">Izin</span><strong>{{ $monthCounts['leave'] ?? 0 }}</strong></div>
        <div><span class="status status-absent">Alpha</span><strong>{{ $monthCounts['absent'] ?? 0 }}</strong></div>
        <div><span class="status status-late">Terlambat</span><strong>{{ $monthCounts['late'] ?? 0 }}</strong></div>
    </div>
</section>
<div class="row g-4 mt-1">
    <div class="col-lg-6"><section class="content-section h-100"><div class="section-heading"><h2>Per Lokasi Kerja</h2></div>
        @forelse ($departments as $name => $count)
            <div class="department-line"><span>{{ $name }}</span><div class="bar-track"><div class="bar-fill" style="width:{{ $totalScheduled ? round($count / $totalScheduled * 100) : 0 }}%"></div></div><strong>{{ $count }}</strong></div>
        @empty <p class="text-secondary mb-0">Belum ada data lokasi kerja.</p> @endforelse
    </section></div>
    <div class="col-lg-6"><section class="content-section h-100"><div class="section-heading"><h2>Aktivitas Terbaru</h2><a href="{{ route('audit.index') }}">Audit log</a></div>
        <p class="text-secondary mb-3">{{ $totalAdmins }} akun Admin aktif</p>
        @forelse ($recentAudit as $log)<div class="activity-line"><span>{{ $log->action }}</span><small>{{ $log->actor?->name ?? 'Sistem' }} · {{ $log->created_at->format('d/m H:i') }}</small></div>
        @empty <p class="text-secondary mb-0">Belum ada aktivitas.</p> @endforelse
    </section></div>
</div>
@endif
@endsection
