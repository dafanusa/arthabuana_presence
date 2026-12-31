@extends('layouts.app')
@section('title', 'Karyawan')
@section('content')
<div class="page-heading">
    <div><h1>Karyawan</h1><p>Data akun, lokasi kerja, jabatan, dan penempatan tim.</p></div>
    @if (auth()->user()->role->code === 'super_admin')
        <a class="btn btn-primary" href="{{ route('employees.create') }}">+ Tambah Karyawan</a>
    @endif
</div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar karyawan</h2><span class="list-count">{{ $employees->total() }} karyawan</span></div>
    <form method="get" class="row g-2 mb-4 align-items-end">
        <div class="col-md-4"><label class="form-label" for="employee-search">Cari karyawan</label><input id="employee-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Nama karyawan"></div>
        <div class="col-md-3"><label class="form-label" for="employee-department">Lokasi Kerja</label><select id="employee-department" class="form-select" name="department_id"><option value="">Semua lokasi kerja</option>@foreach ($departments as $department)<option value="{{ $department->id }}" @selected(request('department_id') == $department->id)>{{ $department->name }}</option>@endforeach</select></div>
        <div class="col-auto"><button class="btn btn-outline-primary">Terapkan filter</button></div>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Nama</th><th>ID Karyawan</th><th>Lokasi Kerja</th><th>Jabatan</th><th>Status</th><th class="text-end">Tindakan</th></tr></thead>
        <tbody>
        @forelse ($employees as $employee)
            <tr>
                @php($employeeName = $employee->user?->name ?: 'Karyawan sudah dihapus')
                <td><span class="table-person"><span class="person-avatar">{{ mb_strtoupper(mb_substr($employeeName, 0, 1)) }}</span><strong>{{ $employeeName }}</strong></span></td>
                <td>{{ $employee->employee_code ?: '-' }}</td><td>{{ $employee->department?->name ?: 'Data tidak tersedia' }}</td><td>{{ $employee->position?->name ?: 'Data tidak tersedia' }}</td>
                <td><span class="status {{ $employee->is_active ? 'status-present' : 'status-scheduled' }}">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('employees.show', $employee) }}">Lihat detail</a>@if (auth()->user()->role->code === 'super_admin') <a class="btn btn-sm btn-outline-primary" href="{{ route('employees.edit', $employee) }}">Edit</a> <form class="d-inline" method="post" action="{{ route('employees.toggle', $employee) }}" data-confirm="{{ $employee->is_active ? 'Nonaktifkan karyawan ini? Karyawan tetap tersimpan dan dapat diaktifkan kembali.' : 'Aktifkan karyawan ini kembali?' }}" data-confirm-title="{{ $employee->is_active ? 'Nonaktifkan karyawan' : 'Aktifkan karyawan' }}" data-confirm-submit="Ya, {{ $employee->is_active ? 'nonaktifkan' : 'aktifkan' }}"><input type="hidden" name="_token" value="{{ csrf_token() }}"><button class="btn btn-sm btn-outline-warning" type="submit">{{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form> <form class="d-inline" method="post" action="{{ route('employees.destroy', $employee) }}" data-confirm="Data karyawan ini akan dihapus." data-confirm-title="Hapus data karyawan" data-confirm-submit="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>@endif</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada karyawan untuk filter ini.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $employees->links() }}</div>
</section>
@endsection
