@extends('layouts.app')
@section('title', 'Kehadiran')
@section('content')
<div class="page-heading"><div><h1>Kehadiran Harian</h1><p>Data kehadiran berdasarkan jadwal dan izin yang disetujui.</p></div></div>
<section class="content-section">
    <form method="get" class="row g-2 align-items-end mb-4">
        <div class="col-md-2"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="date" value="{{ $date->toDateString() }}"></div>
        <div class="col-md-3"><label class="form-label">Lokasi Kerja</label><select class="form-select" name="department_id"><option value="">Semua</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select></div>
        <div class="col-md-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Semua</option>@foreach (['present','late','leave','absent','not_arrived'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ __('status.'.$status) }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Nama atau ID</label><input class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari karyawan"></div>
        <div class="col-md-2"><button class="btn btn-primary w-100">Terapkan</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Nama</th><th>ID Karyawan</th><th>Lokasi Kerja</th><th>Jadwal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead>
        <tbody>@forelse ($rows as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $row['employee_code'] }}</td><td>{{ $row['department'] }}</td><td>{{ $row['schedule'] }}</td><td>{{ $row['check_in_at'] ?? '—' }}</td><td>{{ $row['check_out_at'] ?? '—' }}</td><td><span class="status status-{{ $row['status'] }}">{{ __('status.'.$row['status']) }}</span></td></tr>
        @empty <tr><td colspan="7" class="text-center text-secondary py-4">Tidak ada data untuk filter ini.</td></tr> @endforelse</tbody></table></div>
    <div class="mt-3">{{ $rows->links() }}</div>
</section>
@endsection
