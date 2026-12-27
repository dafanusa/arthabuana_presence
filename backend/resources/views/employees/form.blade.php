@extends('layouts.app')
@section('title', $employee ? 'Edit Karyawan' : 'Tambah Karyawan')
@section('content')
<div class="page-heading"><div><h1>{{ $employee ? 'Edit' : 'Tambah' }} Karyawan</h1><p>{{ $employee ? 'Perbarui data akun dan penempatan karyawan.' : 'Buat akun karyawan secara langsung dari panel admin.' }}</p></div><a href="{{ route('employees.index') }}">Kembali</a></div>
<section class="content-section" style="max-width:940px"><form method="post" enctype="multipart/form-data" action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}">
    @csrf @if ($employee) @method('PUT') @endif
    <h2 class="h6 mb-3">Identitas dan akun</h2><div class="row g-3">
        <div class="col-md-6"><label class="form-label">Nama lengkap</label><input class="form-control" name="name" value="{{ old('name', $employee?->user?->name) }}" required></div>
        <div class="col-md-6"><label class="form-label">ID karyawan</label><input class="form-control" name="employee_code" value="{{ old('employee_code', $employee?->employee_code) }}" required></div>
        <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" value="{{ old('username', $employee?->user?->username) }}" required></div>
        <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" value="{{ old('email', $employee?->user?->email) }}" required></div>
        <div class="col-md-6"><label class="form-label">Password {{ $employee ? 'baru (opsional)' : '' }}</label><input class="form-control" type="password" name="password" {{ $employee ? '' : 'required' }} minlength="6"><div class="form-text">Minimal 6 karakter, tanpa aturan simbol atau huruf besar.</div></div>
        <div class="col-md-6"><label class="form-label">Konfirmasi password</label><input class="form-control" type="password" name="password_confirmation" {{ $employee ? '' : 'required' }} minlength="6"></div>
        <div class="col-md-6"><label class="form-label">Nomor telepon</label><input class="form-control" name="phone" value="{{ old('phone', $employee?->phone) }}"></div>
        <div class="col-md-6"><label class="form-label">Tanggal masuk kerja</label><input class="form-control" type="date" name="hired_on" value="{{ old('hired_on', $employee?->hired_on?->toDateString()) }}"></div>
        <div class="col-md-6"><label class="form-label">Lokasi Kerja</label><select class="form-select" name="department_id" required><option value="">Pilih</option>@foreach ($departments as $item)<option value="{{ $item->id }}" @selected(old('department_id', $employee?->department_id) == $item->id)>{{ $item->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Jabatan</label><select class="form-select" name="position_id" required><option value="">Pilih</option>@foreach ($positions as $item)<option value="{{ $item->id }}" @selected(old('position_id', $employee?->position_id) == $item->id)>{{ $item->name }}</option>@endforeach</select></div>
        <div class="col-md-6"><label class="form-label">Foto profil (JPG, PNG, WebP; maks. 2 MB)</label><input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
    </div>
    @if (! $employee)
        <hr class="my-4"><h2 class="h6 mb-3">Penugasan awal</h2><div class="row g-3">
            <div class="col-md-4"><label class="form-label">Jadwal kerja</label><select class="form-select" name="work_schedule_id" required><option value="">Pilih</option>@foreach ($schedules as $item)<option value="{{ $item->id }}" @selected(old('work_schedule_id', $defaultScheduleId) == $item->id)>{{ $item->name }}</option>@endforeach</select><div class="form-text">Otomatis terpilih dari default sistem.</div></div>
            <div class="col-md-4"><label class="form-label">Lokasi Absen</label><select class="form-select" name="office_location_id" required><option value="">Pilih</option>@foreach ($offices as $item)<option value="{{ $item->id }}" @selected(old('office_location_id', $defaultOfficeLocationId) == $item->id)>{{ $item->name }}</option>@endforeach</select><div class="form-text">Otomatis terpilih dari default sistem.</div></div>
            <div class="col-md-4"><label class="form-label">Berlaku sejak (WIT)</label><input class="form-control" type="date" name="effective_from" value="{{ old('effective_from', now('Asia/Jayapura')->toDateString()) }}" required></div>
        </div>
    @endif
    <div class="mt-4"><button class="btn btn-primary">Simpan</button></div>
</form></section>
@endsection
