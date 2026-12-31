@extends('layouts.app')
@section('title', 'Pengajuan Izin')
@section('content')
<div class="page-heading"><div><h1>Pengajuan Izin</h1><p>Persetujuan izin berlaku untuk perhitungan kehadiran.</p></div></div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar pengajuan</h2><span class="list-count">{{ $requests->total() }} pengajuan</span></div>
    <form method="get" class="d-flex gap-2 mb-4" style="max-width:360px">
        <select class="form-select" name="status" aria-label="Filter status">
            <option value="">Semua status</option>
            @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'] as $code => $label)
                <option value="{{ $code }}" @selected(request('status') === $code)>{{ $label }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-primary">Terapkan</button>
    </form>
    <div class="table-responsive"><table class="table table-hover align-middle">
        <thead><tr><th>Karyawan</th><th>Jenis</th><th>Diajukan</th><th>Tanggal izin</th><th>Keterangan</th><th>Lampiran</th><th>Status / Tindakan</th></tr></thead>
        <tbody>
        @forelse ($requests as $item)
            @php($employeeName = $item->employee?->user?->name ?: ($item->employee_name_snapshot ?: 'Karyawan sudah dihapus'))
            @php($employeeCode = $item->employee?->employee_code ?: ($item->employee_code_snapshot ?: '-'))
            <tr>
                <td><span class="table-person"><span class="person-avatar">{{ mb_strtoupper(mb_substr($employeeName, 0, 1)) }}</span><strong>{{ $employeeName }}</strong><small class="d-block text-secondary">{{ $employeeCode }}</small></span></td>
                <td>{{ $item->leaveType?->name ?: 'Jenis izin tidak tersedia' }}</td>
                <td>{{ $item->created_at->format('d/m/Y') }}</td>
                <td>{{ $item->starts_on->format('d/m/Y') }}@if (! $item->starts_on->isSameDay($item->ends_on)) - {{ $item->ends_on->format('d/m/Y') }}@endif</td>
                <td style="min-width:200px">{{ $item->reason }}</td>
                <td>@if ($item->attachment_path)<button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#attachmentModal{{ $item->id }}">Lihat lampiran</button>@else - @endif</td>
                <td style="min-width:210px">
                    @if ($item->status === 'pending')
                        <span class="status status-pending mb-2">Menunggu</span>
                        <form method="post" action="{{ route('leaves.review', $item) }}" class="mb-2" data-confirm="Setujui pengajuan izin ini?" data-confirm-title="Setujui pengajuan izin" data-confirm-submit="Ya, setujui">
                            @csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-primary" type="submit">Setujui</button>
                        </form>
                        <form method="post" action="{{ route('leaves.review', $item) }}" data-confirm="Tolak pengajuan izin ini dengan alasan yang sudah diisi?" data-confirm-title="Tolak pengajuan izin" data-confirm-submit="Ya, tolak" data-confirm-danger="true">
                            @csrf<input type="hidden" name="decision" value="rejected"><input class="form-control form-control-sm mb-1" name="rejection_reason" placeholder="Alasan penolakan" required maxlength="2000"><button class="btn btn-sm btn-outline-danger" type="submit">Tolak</button>
                        </form>
                    @else
                        <span class="status status-{{ $item->status }}">{{ ['approved' => 'Disetujui', 'rejected' => 'Ditolak', 'cancelled' => 'Dibatalkan'][$item->status] ?? $item->status }}</span>
                        @if ($item->rejection_reason)<div class="text-secondary small mt-2">Alasan penolakan: {{ $item->rejection_reason }}</div>@endif
                        @if ($item->cancellation_reason)<div class="text-secondary small mt-2">Alasan pembatalan: {{ $item->cancellation_reason }}</div>@endif
                    @endif
                    @if (in_array($item->status, ['pending', 'approved'], true))
                        <div class="d-flex gap-2 mt-2"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editLeave{{ $item->id }}">Edit</button><button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelLeave{{ $item->id }}">Batalkan</button></div>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-secondary py-4">Belum ada pengajuan izin.</td></tr>
        @endforelse
        </tbody>
    </table></div>
    <div class="mt-3">{{ $requests->links() }}</div>
</section>

@foreach ($requests as $item)
    @php($employeeName = $item->employee?->user?->name ?: ($item->employee_name_snapshot ?: 'Karyawan sudah dihapus'))
    @if ($item->attachment_path)
        <div class="modal fade" id="attachmentModal{{ $item->id }}" tabindex="-1" aria-labelledby="attachmentLabel{{ $item->id }}" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
                <div class="modal-header"><h5 class="modal-title" id="attachmentLabel{{ $item->id }}">Lampiran {{ $employeeName }} - {{ $item->leaveType?->name ?: 'Izin' }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                <div class="modal-body text-center" style="min-height:300px"><iframe src="{{ route('leaves.attachment', $item) }}" title="Preview lampiran" style="width:100%;height:70vh;border:0"></iframe></div>
                <div class="modal-footer"><a class="btn btn-outline-secondary" href="{{ route('leaves.attachment', $item) }}" target="_blank" rel="noopener">Buka di tab baru</a><button type="button" class="btn btn-primary" data-bs-dismiss="modal">Tutup</button></div>
            </div></div>
        </div>
    @endif
    @if (in_array($item->status, ['pending', 'approved'], true))
        <div class="modal fade" id="editLeave{{ $item->id }}" tabindex="-1" aria-labelledby="editLeaveLabel{{ $item->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form method="post" action="{{ route('leaves.update', $item) }}">
                    @csrf @method('PUT')
                    <div class="modal-header"><h5 class="modal-title" id="editLeaveLabel{{ $item->id }}">Edit izin {{ $employeeName }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body">
                        <label class="form-label" for="leaveType{{ $item->id }}">Jenis izin</label>
                        <select class="form-select mb-3" id="leaveType{{ $item->id }}" name="leave_type_id" required>
                            @foreach ($leaveTypes as $type)<option value="{{ $type->id }}" @selected($item->leave_type_id === $type->id)>{{ $type->name }}</option>@endforeach
                            @if ($item->leaveType && ! $item->leaveType->is_active)<option value="{{ $item->leaveType->id }}" selected>{{ $item->leaveType->name }} (tidak aktif)</option>@endif
                        </select>
                        <div class="row g-2 mb-3">
                            <div class="col-sm-6"><label class="form-label" for="leaveStart{{ $item->id }}">Tanggal mulai</label><input class="form-control" id="leaveStart{{ $item->id }}" name="starts_on" type="date" value="{{ $item->starts_on->toDateString() }}" required></div>
                            <div class="col-sm-6"><label class="form-label" for="leaveEnd{{ $item->id }}">Tanggal selesai</label><input class="form-control" id="leaveEnd{{ $item->id }}" name="ends_on" type="date" value="{{ $item->ends_on->toDateString() }}" required></div>
                        </div>
                        <label class="form-label" for="leaveReason{{ $item->id }}">Keterangan</label>
                        <textarea class="form-control" id="leaveReason{{ $item->id }}" name="reason" rows="3" minlength="10" maxlength="2000" required>{{ $item->reason }}</textarea>
                        <small class="text-secondary">Untuk izin satu hari, isi tanggal mulai dan selesai yang sama.</small>
                    </div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary">Simpan perubahan</button></div>
                </form>
            </div></div>
        </div>
        <div class="modal fade" id="cancelLeave{{ $item->id }}" tabindex="-1" aria-labelledby="cancelLeaveLabel{{ $item->id }}" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
                <form method="post" action="{{ route('leaves.cancel', $item) }}" data-confirm="Batalkan pengajuan izin ini? Izin yang sudah disetujui akan berhenti dihitung pada rekap kehadiran." data-confirm-title="Batalkan izin" data-confirm-submit="Ya, batalkan" data-confirm-danger="true">
                    @csrf
                    <div class="modal-header"><h5 class="modal-title" id="cancelLeaveLabel{{ $item->id }}">Batalkan izin {{ $employeeName }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
                    <div class="modal-body"><label class="form-label" for="cancelReason{{ $item->id }}">Alasan pembatalan</label><textarea class="form-control" id="cancelReason{{ $item->id }}" name="cancellation_reason" rows="3" minlength="5" maxlength="2000" required></textarea></div>
                    <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-danger">Batalkan izin</button></div>
                </form>
            </div></div>
        </div>
    @endif
@endforeach
@endsection
