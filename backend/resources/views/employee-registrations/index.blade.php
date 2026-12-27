@extends('layouts.app')
@section('title', 'Pendaftaran Karyawan')
@section('content')
<div class="page-heading"><div><h1>Pendaftaran Karyawan</h1><p>Periksa data pendaftar sebelum akun karyawan dibuat.</p></div></div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar pendaftaran</h2><span class="list-count">{{ $requests->total() }} pendaftaran</span></div>
    <form method="post" action="{{ route('employee-registrations.bulk-approve') }}" id="bulk-registration-form">
        @csrf
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
            <label class="form-check mb-0"><input class="form-check-input" type="checkbox" id="select-all-registrations"><span class="form-check-label">Pilih semua</span></label>
            <button class="btn btn-sm btn-primary" type="submit" data-formaction="{{ route('employee-registrations.bulk-approve') }}" data-confirm="Setujui semua pendaftaran yang dipilih dan buat akun karyawan?" data-confirm-title="Setujui pendaftaran" data-confirm-submit="Ya, setujui" data-require-selection="true" data-empty-message="Pilih minimal satu pendaftaran terlebih dahulu.">Setujui yang dipilih</button>
            <button class="btn btn-sm btn-outline-danger" type="submit" data-formaction="{{ route('employee-registrations.bulk-delete') }}" data-confirm="Riwayat pendaftaran yang dipilih akan dihapus. Pendaftaran pending akan dilewati." data-confirm-title="Hapus riwayat pendaftaran" data-confirm-submit="Ya, hapus" data-confirm-danger="true" data-require-selection="true" data-empty-message="Pilih minimal satu pendaftaran terlebih dahulu.">Hapus yang dipilih</button>
            <small class="text-secondary">Pendaftaran pending harus disetujui atau ditolak terlebih dahulu sebelum dihapus.</small>
        </div>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th><span class="visually-hidden">Pilih</span></th><th>Pendaftar</th><th>ID Karyawan</th><th>Lokasi Kerja/Jabatan</th><th>Kontak</th><th>Status</th><th>Waktu</th><th class="text-end">Tindakan</th></tr></thead>
        <tbody>@forelse ($requests as $registration)<tr>
            <td><input class="form-check-input registration-checkbox" type="checkbox" name="registration_ids[]" value="{{ $registration->id }}"></td>
            <td><strong>{{ $registration->name }}</strong><small class="d-block text-secondary">{{ $registration->username }}</small></td>
            <td>{{ $registration->employee_code }}</td>
            <td>{{ $registration->department?->name ?: '—' }}<small class="d-block text-secondary">{{ $registration->position?->name ?: '—' }}</small></td>
            <td>{{ $registration->email }}<small class="d-block text-secondary">{{ $registration->phone ?: 'Tanpa nomor telepon' }}</small></td>
            <td><span class="status {{ $registration->status === 'approved' ? 'status-present' : ($registration->status === 'pending' ? 'status-scheduled' : 'status-absent') }}">{{ ucfirst($registration->status) }}</span></td>
            <td>{{ $registration->created_at->format('d/m/Y H:i') }}</td>
            <td class="text-end"><a class="btn btn-sm {{ $registration->status === 'pending' ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('employee-registrations.show', $registration) }}">{{ $registration->status === 'pending' ? 'Proses' : 'Lihat detail' }}</a></td>
        </tr>@empty
            <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pendaftaran.</td></tr>
        @endforelse</tbody>
    </table></div>
    </form>
    <div class="mt-3">{{ $requests->links() }}</div>
</section>
    <script>
    (() => {
        const selectAll = document.getElementById('select-all-registrations');
        const checks = () => [...document.querySelectorAll('.registration-checkbox')];
        selectAll?.addEventListener('change', () => checks().forEach((checkbox) => checkbox.checked = selectAll.checked));
    })();
    </script>
@endsection
