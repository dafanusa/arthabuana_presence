@extends('layouts.app')
@section('title', $employee->user->name)
@section('content')
<div class="page-heading"><div><h1>{{ $employee->user->name }}</h1><p>{{ $employee->employee_code }} · {{ $employee->department->name }} · {{ $employee->position->name }}</p></div><a href="{{ route('employees.index') }}">Kembali</a></div>
<div class="row g-4"><div class="col-lg-5"><section class="content-section h-100">
    <div class="section-heading"><h2>Profil</h2>@if (auth()->user()->role->code === 'super_admin')<a href="{{ route('employees.edit', $employee) }}">Edit data</a>@endif</div>
    @if ($employee->photo_path)<img src="{{ asset('storage/'.$employee->photo_path) }}" alt="Foto {{ $employee->user->name }}" style="width:90px;height:90px;object-fit:cover;border-radius:6px" class="mb-3">@endif
    <dl class="row mb-0"><dt class="col-5">Username</dt><dd class="col-7">{{ $employee->user->username }}</dd><dt class="col-5">Email</dt><dd class="col-7">{{ $employee->user->email }}</dd><dt class="col-5">Telepon</dt><dd class="col-7">{{ $employee->phone ?: '—' }}</dd><dt class="col-5">Status</dt><dd class="col-7">{{ $employee->is_active ? 'Aktif' : 'Nonaktif' }}</dd></dl>
    @if (auth()->user()->role->code === 'super_admin')<div class="d-flex gap-2"><form method="post" action="{{ route('employees.toggle', $employee) }}" data-confirm="Ubah status karyawan ini?" data-confirm-title="Ubah status karyawan" data-confirm-submit="Ya, ubah status">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">{{ $employee->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form><form method="post" action="{{ route('employees.destroy', $employee) }}" data-confirm="Data karyawan ini akan dihapus." data-confirm-title="Hapus data karyawan" data-confirm-submit="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form></div>@endif
</section></div>
<div class="col-lg-7"><section class="content-section h-100"><div class="section-heading"><h2>Riwayat Penugasan</h2></div>
    <div class="table-responsive"><table class="table"><thead><tr><th>Jadwal</th><th>Lokasi absensi</th><th>Berlaku</th></tr></thead><tbody>@forelse ($employee->schedules->sortByDesc('effective_from') as $assignment)<tr><td>{{ $assignment->workSchedule->name }}</td><td>{{ $assignment->workSchedule->officeLocations->pluck('name')->join(', ') ?: $assignment->officeLocation->name }}</td><td>{{ $assignment->effective_from->format('d/m/Y') }} – {{ $assignment->effective_until?->format('d/m/Y') ?? 'sekarang' }}</td></tr>@empty <tr><td colspan="3">Belum ada penugasan.</td></tr>@endforelse</tbody></table></div>
    @if (auth()->user()->role->code === 'super_admin')<hr><h3 class="h6">Penugasan baru</h3><form method="post" action="{{ route('employees.assign', $employee) }}" class="row g-2">@csrf
        <div class="col-md-4"><select class="form-select" name="work_schedule_id" required><option value="">Jadwal</option>@foreach ($schedules as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><select class="form-select" name="office_location_id" required><option value="">Kantor</option>@foreach ($offices as $item)<option value="{{ $item->id }}">{{ $item->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><input class="form-control" type="date" name="effective_from" min="{{ now('Asia/Jayapura')->toDateString() }}" required></div><div class="col-12"><button class="btn btn-sm btn-primary">Simpan penugasan</button></div>
    </form>@endif
</section></div></div>
@endsection
