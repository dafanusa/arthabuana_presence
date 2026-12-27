@extends('layouts.app')
@section('title', 'Laporan')
@section('content')
<div class="page-heading"><div><h1>Laporan Kehadiran</h1><p>{{ $start->format('d/m/Y') }} – {{ $end->format('d/m/Y') }} · {{ $rows->total() }} baris</p></div><div class="d-flex gap-2"><a class="btn btn-outline-primary" href="{{ route('reports.excel', request()->query()) }}">Export Excel</a><a class="btn btn-outline-primary" href="{{ route('reports.pdf', request()->query()) }}">Export PDF</a></div></div>
<section class="content-section"><form method="get" class="row g-2 align-items-end mb-4">
    <div class="col-md-2"><label class="form-label">Periode</label><select class="form-select" name="period">@foreach (['daily'=>'Harian','weekly'=>'Mingguan','monthly'=>'Bulanan','yearly'=>'Tahunan','custom'=>'Rentang tanggal'] as $key=>$label)<option value="{{ $key }}" @selected(request('period','monthly') === $key)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Tanggal acuan (WIT)</label><input class="form-control" type="date" name="date" value="{{ request('date', now('Asia/Jayapura')->toDateString()) }}"></div>
    <div class="col-md-2"><label class="form-label">Mulai (rentang)</label><input class="form-control" type="date" name="start_date" value="{{ request('start_date') }}"></div>
    <div class="col-md-2"><label class="form-label">Selesai (rentang)</label><input class="form-control" type="date" name="end_date" value="{{ request('end_date') }}"></div>
    <div class="col-md-2"><label class="form-label">Lokasi Kerja</label><select class="form-select" name="department_id"><option value="">Semua</option>@foreach ($departments as $item)<option value="{{ $item->id }}" @selected(request('department_id') == $item->id)>{{ $item->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Karyawan</label><select class="form-select" name="employee_id"><option value="">Semua</option>@foreach ($employees as $item)<option value="{{ $item->id }}" @selected(request('employee_id') == $item->id)>{{ $item->user?->name ?: ($item->employee_code ?: 'Karyawan sudah dihapus') }}</option>@endforeach</select></div>
    <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Semua</option>@foreach (['present','late','leave','absent','not_arrived'] as $item)<option value="{{ $item }}" @selected(request('status') === $item)>{{ __('status.'.$item) }}</option>@endforeach</select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Terapkan</button></div>
</form>
<div class="report-totals mb-3">
    <div><span class="status status-present">Hadir</span><strong>{{ ($totals['present'] ?? 0) + ($totals['late'] ?? 0) }}</strong></div>
    <div><span class="status status-late">Terlambat</span><strong>{{ $totals['late'] ?? 0 }}</strong></div>
    <div><span class="status status-leave">Izin</span><strong>{{ $summary->sum('leave') }}</strong></div>
    <div><span class="status status-leave">Sakit</span><strong>{{ $summary->sum('sick') }}</strong></div>
    <div><span class="status status-absent">Alpa</span><strong>{{ $totals['absent'] ?? 0 }}</strong></div>
</div>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Tanggal</th><th>ID</th><th>Nama</th><th>Lokasi Kerja</th><th>Jadwal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead><tbody>
@forelse ($rows as $row)<tr><td>{{ $row['date'] }}</td><td>{{ $row['employee_code'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['department'] }}</td><td>{{ $row['schedule'] }}</td><td>{{ $row['check_in_at'] ?? '—' }}</td><td>{{ $row['check_out_at'] ?? '—' }}</td><td><span class="status status-{{ $row['status'] }}">{{ __('status.'.$row['status']) }}</span></td></tr>
@empty <tr><td colspan="8" class="text-center text-secondary py-4">Tidak ada data untuk filter ini.</td></tr> @endforelse
</tbody></table></div><div class="mt-3">{{ $rows->links() }}</div>
<hr class="my-4"><div class="section-heading"><div><h2>Rekap per karyawan</h2><small class="text-secondary">Otomatis mengikuti filter periode dan filter lainnya.</small></div></div>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>ID</th><th>Nama</th><th>Lokasi Kerja</th><th>Hadir</th><th>Terlambat</th><th>Alpa</th><th>Izin</th><th>Sakit</th><th>Belum Absen</th><th>Total</th></tr></thead><tbody>
@forelse ($summary as $item)<tr><td>{{ $item['employee_code'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['department'] }}</td><td>{{ $item['present'] }}</td><td>{{ $item['late'] }}</td><td>{{ $item['absent'] }}</td><td>{{ $item['leave'] }}</td><td>{{ $item['sick'] }}</td><td>{{ $item['not_arrived'] }}</td><td>{{ $item['total'] }}</td></tr>
@empty <tr><td colspan="10" class="text-center text-secondary py-4">Tidak ada rekap untuk filter ini.</td></tr>@endforelse
</tbody></table></div></section>
@endsection
