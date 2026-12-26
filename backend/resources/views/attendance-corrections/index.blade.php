@extends('layouts.app')
@section('title', 'Koreksi Absensi')
@section('content')
<div class="page-heading"><div><h1>Koreksi Absensi</h1><p>Periksa permintaan perbaikan waktu absensi karyawan.</p></div></div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar koreksi</h2><span class="list-count">{{ $requests->total() }} permintaan</span></div>
    <form method="get" class="row g-2 mb-4 align-items-end"><div class="col-md-3"><label class="form-label">Status</label><select class="form-select" name="status"><option value="">Semua status</option>@foreach(['pending'=>'Menunggu','approved'=>'Disetujui','rejected'=>'Ditolak'] as $value => $label)<option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>@endforeach</select></div><div class="col-auto"><button class="btn btn-outline-primary">Filter</button></div></form>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Karyawan</th><th>Tanggal</th><th>Waktu yang diminta</th><th>Alasan</th><th>Status</th><th class="text-end">Tindakan</th></tr></thead>
        <tbody>@forelse($requests as $item)<tr>
            <td><strong>{{ $item->employee?->user?->name ?: ($item->employee_name_snapshot ?: 'Karyawan sudah dihapus') }}</strong><small class="d-block text-secondary">{{ $item->employee?->employee_code ?: ($item->employee_code_snapshot ?: '-') }}</small></td>
            <td>{{ $item->work_date->format('d/m/Y') }}</td>
            <td>Masuk {{ $item->requested_check_in_at?->format('H:i') ?: '—' }}<small class="d-block text-secondary">Pulang {{ $item->requested_check_out_at?->format('H:i') ?: '—' }}</small></td>
            <td style="max-width:260px">{{ $item->reason }}</td>
            <td><span class="status {{ $item->status === 'approved' ? 'status-present' : ($item->status === 'pending' ? 'status-scheduled' : 'status-absent') }}">{{ $item->status === 'pending' ? 'Menunggu' : ($item->status === 'approved' ? 'Disetujui' : 'Ditolak') }}</span></td>
            <td class="text-end">@if($item->status === 'pending')<form method="post" action="{{ route('attendance-corrections.review', $item) }}" class="d-inline" data-confirm="Setujui permintaan koreksi absensi ini?" data-confirm-title="Setujui koreksi absensi" data-confirm-submit="Ya, setujui">@csrf<input type="hidden" name="decision" value="approved"><button class="btn btn-sm btn-primary" type="submit">Setujui</button></form><button class="btn btn-sm btn-outline-danger" type="button" data-confirm="Tolak permintaan koreksi absensi ini dan simpan alasannya?" data-confirm-title="Tolak koreksi absensi" data-confirm-submit="Ya, tolak" data-confirm-danger="true" data-form-id="reject-{{ $item->id }}" data-confirm-input="true" data-confirm-input-label="Alasan penolakan" data-confirm-input-target="reject-{{ $item->id }}-reason" data-confirm-input-required="true">Tolak</button><form id="reject-{{ $item->id }}" method="post" action="{{ route('attendance-corrections.review', $item) }}" class="d-none">@csrf<input type="hidden" name="decision" value="rejected"><input id="reject-{{ $item->id }}-reason" type="hidden" name="rejection_reason"></form>@else<span class="text-secondary">Selesai</span>@endif</td>
        </tr>@empty<tr><td colspan="6" class="text-center text-secondary py-4">Belum ada permintaan koreksi.</td></tr>@endforelse</tbody>
    </table></div><div class="mt-3">{{ $requests->links() }}</div>
</section>
@endsection
