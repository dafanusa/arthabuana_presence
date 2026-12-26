@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="page-heading"><div><h1>Pengaturan Sistem</h1><p>Kebijakan operasional yang berlaku untuk aplikasi karyawan.</p></div></div>
<section class="content-section" style="max-width:760px">
    <form action="{{ route('settings.update') }}" method="post">
        @csrf @method('PUT')
        <h2 class="h5 mb-3">Default operasional karyawan baru</h2>
        <p class="text-secondary">Jadwal dan lokasi ini otomatis dipakai saat membuat atau menyetujui akun karyawan baru. Admin tetap bisa menggantinya untuk karyawan tertentu.</p>
        <div class="row g-3 mb-4">
            <div class="col-md-6"><label class="form-label" for="default_work_schedule_id">Jadwal kerja default</label><select class="form-select" id="default_work_schedule_id" name="default_work_schedule_id"><option value="">Belum ditentukan</option>@foreach($schedules as $schedule)<option value="{{ $schedule->id }}" @selected(old('default_work_schedule_id', $defaultWorkScheduleId) == $schedule->id)>{{ $schedule->name }} ({{ substr($schedule->starts_at, 0, 5) }}–{{ substr($schedule->ends_at, 0, 5) }})</option>@endforeach</select><div class="form-text">Buat jadwal satu kali di menu Jadwal Kerja, lalu pilih di sini.</div></div>
            <div class="col-md-6"><label class="form-label" for="default_office_location_id">Lokasi kantor default</label><select class="form-select" id="default_office_location_id" name="default_office_location_id"><option value="">Belum ditentukan</option>@foreach($offices as $office)<option value="{{ $office->id }}" @selected(old('default_office_location_id', $defaultOfficeLocationId) == $office->id)>{{ $office->name }}</option>@endforeach</select><div class="form-text">Dipakai sebagai titik validasi GPS absensi.</div></div>
        </div>
        <hr class="my-4"><h2 class="h5 mb-3">Kebijakan izin</h2>
        <label class="form-label" for="max_leave_days">Maksimal hari per pengajuan izin</label><input class="form-control" id="max_leave_days" name="max_leave_days" type="number" min="1" max="90" required value="{{ old('max_leave_days', $maxLeaveDays) }}">
        <p class="form-text">Periode izin dihitung inklusif dari tanggal mulai sampai tanggal selesai.</p>
        <button class="btn btn-primary mt-3" type="submit">Simpan pengaturan</button>
    </form>
</section>
@endsection
