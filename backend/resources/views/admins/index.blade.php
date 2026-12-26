@extends('layouts.app')
@section('title', 'Akun Admin')
@section('content')
<div class="page-heading">
    <div><h1>Akun Admin</h1><p>Kelola akses admin operasional dengan aman.</p></div>
    <a class="btn btn-primary" href="{{ route('admins.create') }}">+ Tambah Admin</a>
</div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar akun</h2><span class="list-count">{{ $admins->total() }} akun admin</span></div>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Nama</th><th>Username</th><th>Email</th><th>Status</th><th class="text-end">Tindakan</th></tr></thead>
        <tbody>
        @forelse ($admins as $admin)
            <tr>
                <td><span class="table-person"><span class="person-avatar">{{ mb_strtoupper(mb_substr($admin->name, 0, 1)) }}</span><strong>{{ $admin->name }}</strong></span></td>
                <td>{{ $admin->username }}</td><td>{{ $admin->email }}</td>
                <td><span class="status {{ $admin->is_active ? 'status-present' : 'status-scheduled' }}">{{ $admin->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admins.edit', $admin) }}">Edit</a>
                    <form class="d-inline" method="post" action="{{ route('admins.toggle', $admin) }}" onsubmit="return confirm('Ubah status Admin ini?')">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary">{{ $admin->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada akun Admin.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $admins->links() }}</div>
</section>
@endsection
