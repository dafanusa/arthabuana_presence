@extends('layouts.app')
@section('title', $admin ? 'Edit Admin' : 'Tambah Admin')
@section('content')
<div class="page-heading"><div><h1>{{ $admin ? 'Edit' : 'Tambah' }} Admin</h1><p>Akun ini hanya mendapat akses operasional.</p></div><a href="{{ route('admins.index') }}">Kembali</a></div>
<section class="content-section" style="max-width:780px"><form method="post" action="{{ $admin ? route('admins.update', $admin) : route('admins.store') }}">@csrf @if ($admin) @method('PUT') @endif
    <div class="row g-3"><div class="col-md-6"><label class="form-label">Nama</label><input class="form-control" name="name" value="{{ old('name', $admin?->name) }}" required></div>
    <div class="col-md-6"><label class="form-label">Username</label><input class="form-control" name="username" value="{{ old('username', $admin?->username) }}" required></div>
    <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" name="email" type="email" value="{{ old('email', $admin?->email) }}" required></div>
    <div class="col-md-6"><label class="form-label">Password {{ $admin ? 'baru (opsional)' : '' }}</label><input class="form-control" name="password" type="password" minlength="12" {{ $admin ? '' : 'required' }}></div>
    <div class="col-md-6"><label class="form-label">Konfirmasi password</label><input class="form-control" name="password_confirmation" type="password" minlength="12" {{ $admin ? '' : 'required' }}></div></div>
    <button class="btn btn-primary mt-4">Simpan</button>
</form></section>
@endsection
