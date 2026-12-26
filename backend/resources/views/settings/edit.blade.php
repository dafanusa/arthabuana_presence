@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="page-heading"><div><h1>Pengaturan Sistem</h1><p>Kebijakan operasional yang berlaku untuk aplikasi karyawan.</p></div></div>
<section class="content-section" style="max-width:640px">
    <form action="{{ route('settings.update') }}" method="post">
        @csrf @method('PUT')
        <label class="form-label" for="max_leave_days">Maksimal hari per pengajuan izin</label>
        <input class="form-control" id="max_leave_days" name="max_leave_days" type="number" min="1" max="90" required value="{{ old('max_leave_days', $maxLeaveDays) }}">
        <p class="form-text">Periode izin dihitung inklusif dari tanggal mulai sampai tanggal selesai.</p>
        <button class="btn btn-primary mt-3" type="submit">Simpan pengaturan</button>
    </form>
</section>
@endsection
