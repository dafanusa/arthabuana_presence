@extends('layouts.app')
@section('title', 'Edit Pengajuan Izin')
@section('content')
@php
    $employeeName = $leave->employee?->user?->name ?: ($leave->employee_name_snapshot ?: 'Karyawan sudah dihapus');
    $employeeCode = $leave->employee?->employee_code ?: ($leave->employee_code_snapshot ?: '-');
    $startsOn = old('starts_on', $leave->starts_on->toDateString());
    $endsOn = old('ends_on', $leave->ends_on->toDateString());
    $durationMode = old('duration_mode', $startsOn === $endsOn ? 'single' : 'range');
@endphp

<div class="page-heading leave-edit-heading">
    <div>
        <a class="leave-back-link" href="{{ route('leaves.index') }}">← Kembali ke pengajuan</a>
        <h1>Edit Pengajuan Izin</h1>
        <p>Perbarui data izin {{ $employeeName }}.</p>
    </div>
    <span class="status status-{{ $leave->status }}">{{ $leave->status === 'approved' ? 'Disetujui' : 'Menunggu' }}</span>
</div>

<div class="leave-edit-layout">
    <section class="content-section leave-edit-form">
        <div class="section-heading">
            <div><h2>Rincian pengajuan</h2><p class="leave-section-subtitle">Periksa kembali data sebelum menyimpan perubahan.</p></div>
        </div>
        <form method="post" action="{{ route('leaves.update', $leave) }}" id="leaveEditForm">
            @csrf @method('PUT')
            <div class="leave-field">
                <label class="form-label" for="leaveType">Jenis izin</label>
                <select class="form-select @error('leave_type_id') is-invalid @enderror" id="leaveType" name="leave_type_id" required>
                    @foreach ($leaveTypes as $type)
                        <option value="{{ $type->id }}" @selected((int) old('leave_type_id', $leave->leave_type_id) === $type->id)>{{ $type->name }}{{ $type->requires_attachment ? ' · lampiran wajib' : '' }}</option>
                    @endforeach
                    @if ($leave->leaveType && ! $leave->leaveType->is_active)
                        <option value="{{ $leave->leaveType->id }}" @selected((int) old('leave_type_id', $leave->leave_type_id) === $leave->leaveType->id)>{{ $leave->leaveType->name }} (tidak aktif)</option>
                    @endif
                </select>
                @error('leave_type_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            <fieldset class="leave-field">
                <legend class="form-label">Durasi izin</legend>
                <div class="leave-duration-options">
                    <label class="leave-duration-option"><input type="radio" name="duration_mode" value="single" @checked($durationMode === 'single')><span>1 hari</span></label>
                    <label class="leave-duration-option"><input type="radio" name="duration_mode" value="range" @checked($durationMode === 'range')><span>Beberapa hari</span></label>
                </div>
            </fieldset>

            <div class="leave-date-fields" id="leaveDateFields">
                <div class="leave-field">
                    <label class="form-label" for="leaveStart">Tanggal mulai</label>
                    <input class="form-control @error('starts_on') is-invalid @enderror" id="leaveStart" name="starts_on" type="date" value="{{ $startsOn }}" required>
                    @error('starts_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="leave-field" id="leaveEndField">
                    <label class="form-label" for="leaveEnd">Tanggal selesai</label>
                    <input class="form-control @error('ends_on') is-invalid @enderror" id="leaveEnd" name="ends_on" type="date" value="{{ $endsOn }}" required>
                    @error('ends_on')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <p class="leave-field-hint" id="leaveDateHint">Untuk izin 1 hari, tanggal selesai otomatis mengikuti tanggal mulai.</p>

            <div class="leave-field">
                <label class="form-label" for="leaveReason">Keterangan</label>
                <textarea class="form-control @error('reason') is-invalid @enderror" id="leaveReason" name="reason" rows="5" minlength="10" maxlength="2000" required>{{ old('reason', $leave->reason) }}</textarea>
                @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <p class="leave-field-hint">Minimal 10 karakter. Karyawan akan menerima pemberitahuan setelah perubahan disimpan.</p>
            </div>

            <div class="leave-edit-footer">
                <a class="btn btn-outline-secondary" href="{{ route('leaves.index') }}">Kembali</a>
                <button class="btn btn-primary" type="submit">Simpan perubahan</button>
            </div>
        </form>
    </section>

    <aside class="leave-edit-aside">
        <section class="content-section leave-summary-card">
            <div class="section-heading"><h2>Ringkasan izin</h2></div>
            <div class="leave-summary-person">
                <span class="person-avatar">{{ mb_strtoupper(mb_substr($employeeName, 0, 1)) }}</span>
                <span><strong>{{ $employeeName }}</strong><small>{{ $employeeCode }}</small></span>
            </div>
            <dl class="leave-summary-list">
                <div><dt>Jenis saat ini</dt><dd>{{ $leave->leaveType?->name ?: 'Tidak tersedia' }}</dd></div>
                <div><dt>Tanggal saat ini</dt><dd>{{ $leave->starts_on->format('d/m/Y') }}@if (! $leave->starts_on->isSameDay($leave->ends_on)) – {{ $leave->ends_on->format('d/m/Y') }}@endif</dd></div>
                <div><dt>Diajukan</dt><dd>{{ $leave->created_at->format('d/m/Y H:i') }} WIT</dd></div>
                @if ($leave->reviewed_at)<div><dt>Diproses oleh</dt><dd>{{ $leave->reviewer?->name ?: 'Admin' }}</dd></div>@endif
                <div><dt>Lampiran</dt><dd>@if ($leave->attachment_path)<a href="{{ route('leaves.attachment', $leave) }}" target="_blank" rel="noopener">Lihat lampiran ↗</a>@else Tidak ada @endif</dd></div>
            </dl>
            @if (! $leave->attachment_path)<p class="leave-summary-note">Jenis izin yang mewajibkan lampiran hanya dapat dipilih jika pengajuan sudah memiliki lampiran.</p>@endif
        </section>
        <section class="leave-impact-note">
            <strong>Perubahan izin disetujui</strong>
            <p>Jika tanggal izin yang sudah disetujui diubah, rekap kehadiran akan mengikuti tanggal yang baru.</p>
        </section>
    </aside>
</div>

<script>
(() => {
    const form = document.getElementById('leaveEditForm');
    const start = document.getElementById('leaveStart');
    const end = document.getElementById('leaveEnd');
    const endField = document.getElementById('leaveEndField');
    const dateFields = document.getElementById('leaveDateFields');
    const hint = document.getElementById('leaveDateHint');
    const singleDay = () => form.querySelector('input[name="duration_mode"]:checked')?.value === 'single';
    const syncDates = () => {
        const oneDay = singleDay();
        endField.hidden = oneDay;
        dateFields.classList.toggle('is-single', oneDay);
        hint.hidden = !oneDay;
        if (oneDay) end.value = start.value;
    };
    form.querySelectorAll('input[name="duration_mode"]').forEach((input) => input.addEventListener('change', syncDates));
    start.addEventListener('change', () => { if (singleDay()) end.value = start.value; });
    form.addEventListener('submit', () => { if (singleDay()) end.value = start.value; });
    syncDates();
})();
</script>
@endsection
