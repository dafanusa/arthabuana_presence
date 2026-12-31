@extends('layouts.app')
@section('title', 'Pengajuan Izin')
@section('content')
<div class="page-heading">
    <div>
        <h1>Pengajuan Izin</h1>
        <p>Tinjau pengajuan dan kelola keputusan izin karyawan.</p>
    </div>
</div>

<section class="content-section leave-list-section">
    <div class="section-heading">
        <div>
            <h2>Daftar pengajuan</h2>
            <p class="leave-section-subtitle">Perubahan izin yang disetujui akan memengaruhi rekap kehadiran.</p>
        </div>
        <span class="list-count">{{ $requests->total() }} pengajuan</span>
    </div>

    <form method="get" class="leave-filter" aria-label="Filter pengajuan izin">
        <label for="leaveStatusFilter">Tampilkan status</label>
        <select class="form-select" id="leaveStatusFilter" name="status">
            <option value="">Semua status</option>
            @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $code => $label)
                <option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary" type="submit">Terapkan</button>
    </form>

    <div class="table-responsive leave-table-wrap">
        <table class="table align-middle leave-table">
            <thead>
                <tr><th>Karyawan</th><th>Pengajuan</th><th>Tanggal izin</th><th>Status</th><th>Tindakan</th></tr>
            </thead>
            <tbody>
                @forelse ($requests as $item)
                    @php($employeeName = $item->employee?->user?->name ?: ($item->employee_name_snapshot ?: 'Karyawan sudah dihapus'))
                    @php($employeeCode = $item->employee?->employee_code ?: ($item->employee_code_snapshot ?: '-'))
                    <tr>
                        <td data-label="Karyawan">
                            <span class="table-person leave-person">
                                <span class="person-avatar">{{ mb_strtoupper(mb_substr($employeeName, 0, 1)) }}</span>
                                <span><strong>{{ $employeeName }}</strong><small>{{ $employeeCode }}</small></span>
                            </span>
                        </td>
                        <td data-label="Pengajuan">
                            <strong class="leave-type">{{ $item->leaveType?->name ?: 'Jenis izin tidak tersedia' }}</strong>
                            <p class="leave-reason">{{ $item->reason }}</p>
                            <small class="leave-muted">Diajukan {{ $item->created_at->format('d/m/Y') }}</small>
                        </td>
                        <td data-label="Tanggal izin">
                            <span class="leave-date">
                                {{ $item->starts_on->format('d/m/Y') }}
                                @if (! $item->starts_on->isSameDay($item->ends_on))
                                    <span aria-hidden="true">→</span> {{ $item->ends_on->format('d/m/Y') }}
                                @endif
                            </span>
                            @if ($item->starts_on->isSameDay($item->ends_on))<small class="leave-muted">1 hari</small>@endif
                        </td>
                        <td data-label="Status">
                            <span class="status status-{{ $item->status }}">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'][$item->status] ?? $item->status }}</span>
                            @if ($item->rejection_reason)<p class="leave-status-note">Alasan penolakan: {{ $item->rejection_reason }}</p>@endif
                            @if ($item->cancellation_reason)<p class="leave-status-note">Alasan pembatalan: {{ $item->cancellation_reason }}</p>@endif
                        </td>
                        <td data-label="Tindakan">
                            <div class="leave-actions">
                                @if ($item->status === 'pending')
                                    <form method="post" action="{{ route('leaves.review', $item) }}" data-confirm="Setujui pengajuan izin ini?" data-confirm-title="Setujui pengajuan izin" data-confirm-submit="Ya, setujui">
                                        @csrf
                                        <input type="hidden" name="decision" value="approved">
                                        <button class="btn btn-sm btn-primary" type="submit">Setujui</button>
                                    </form>
                                    <form method="post" action="{{ route('leaves.review', $item) }}" data-confirm="Pengajuan izin ini akan ditolak. Berikan alasan untuk karyawan." data-confirm-title="Tolak pengajuan izin" data-confirm-submit="Ya, tolak" data-confirm-danger="true" data-confirm-input="true" data-confirm-input-required="true" data-confirm-input-label="Alasan penolakan" data-confirm-input-target="rejectReason{{ $item->id }}">
                                        @csrf
                                        <input type="hidden" name="decision" value="rejected">
                                        <input type="hidden" id="rejectReason{{ $item->id }}" name="rejection_reason">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                                    </form>
                                @endif
                                @if (in_array($item->status, ['pending', 'approved'], true))
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('leaves.edit', $item) }}">Edit</a>
                                    <form method="post" action="{{ route('leaves.cancel', $item) }}" data-confirm="Izin ini akan dibatalkan dan tidak lagi dihitung sebagai izin dalam rekap kehadiran." data-confirm-title="Batalkan izin" data-confirm-submit="Ya, batalkan" data-confirm-danger="true" data-confirm-input="true" data-confirm-input-required="true" data-confirm-input-label="Alasan pembatalan (minimal 5 karakter)" data-confirm-input-target="cancelReason{{ $item->id }}">
                                        @csrf
                                        <input type="hidden" id="cancelReason{{ $item->id }}" name="cancellation_reason">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Batalkan</button>
                                    </form>
                                @endif
                                @if ($item->attachment_path)
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('leaves.attachment', $item) }}" target="_blank" rel="noopener">Lampiran</a>
                                @endif
                                @if (! in_array($item->status, ['pending', 'approved'], true) && ! $item->attachment_path)
                                    <span class="leave-muted">Tidak ada tindakan</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada pengajuan izin.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $requests->links() }}</div>
</section>
@endsection
