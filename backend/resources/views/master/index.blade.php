@extends('layouts.app')
@section('title', $config['title'])
@section('content')
<div class="page-heading"><div><h1>{{ $config['title'] }}</h1><p>Kelola data referensi untuk operasional kehadiran.</p></div><a class="btn btn-primary" href="{{ route('master.create', $resource) }}">Tambah Data</a></div>
<section class="content-section">
    <div class="section-heading"><h2>Daftar {{ $config['title'] }}</h2><span class="list-count">{{ $rows->total() }} data</span></div>
    <form method="get" class="row g-2 mb-4 align-items-end"><div class="col-md-4"><label class="form-label" for="master-search">Cari data</label><input id="master-search" class="form-control" name="q" value="{{ request('q') }}" placeholder="Cari nama"></div><div class="col-auto"><button class="btn btn-outline-primary">Cari</button></div></form>
    <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>{{ $resource === 'holidays' ? 'Tanggal' : (in_array($resource, ['departments', 'positions', 'leave_types']) ? 'No.' : 'Kode') }}</th><th>Nama</th><th>Detail</th><th>Status</th><th class="text-end">Tindakan</th></tr></thead>
        <tbody>@forelse ($rows as $row)<tr>
            <td>{{ $resource === 'holidays' ? $row->holiday_date->format('d/m/Y') : (in_array($resource, ['departments', 'positions', 'leave_types']) ? (($rows->currentPage() - 1) * $rows->perPage() + $loop->iteration) : $row->code) }}</td><td>{{ $row->name }}</td>
            <td>@if ($resource === 'office_locations') {{ $row->radius_m }} m · {{ $row->latitude }}, {{ $row->longitude }}
                @elseif ($resource === 'work_schedules') {{ substr($row->starts_at, 0, 5) }}–{{ substr($row->ends_at, 0, 5) }}{{ $row->end_day_offset ? ' (+1 hari)' : '' }}<small class="d-block text-secondary">Masuk {{ substr($row->check_in_opens_at, 0, 5) }}–{{ substr($row->check_in_closes_at, 0, 5) }} · Pulang {{ substr($row->check_out_opens_at, 0, 5) }}–{{ $row->checkout_follows_end ? substr($row->ends_at, 0, 5) : substr($row->check_out_closes_at, 0, 5) }}{{ $row->checkout_follows_end ? ' (otomatis)' : '' }}</small><small class="d-block text-secondary">{{ $row->officeLocations->pluck('name')->join(', ') ?: 'Lokasi mengikuti penugasan karyawan' }}</small>
                @elseif ($resource === 'positions') {{ $row->department?->name ?? 'Lintas lokasi kerja' }}
                @elseif ($resource === 'holidays') {{ $row->officeLocation?->name ?? 'Semua lokasi absen' }}
                @elseif ($resource === 'leave_types') {{ $row->requires_attachment ? 'Wajib lampiran' : 'Lampiran opsional' }}
                @else — @endif</td>
            <td><span class="status {{ $resource === 'holidays' ? 'status-leave' : ($row->is_active ? 'status-present' : 'status-scheduled') }}">{{ $resource === 'holidays' ? 'Terjadwal' : ($row->is_active ? 'Aktif' : 'Nonaktif') }}</span></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route('master.edit', [$resource, $row->id]) }}">Edit</a>
                @if ($resource !== 'holidays')<form method="post" action="{{ route('master.toggle', [$resource, $row->id]) }}" class="d-inline" data-confirm="Ubah status data ini?" data-confirm-title="Ubah status data" data-confirm-submit="Ya, ubah status">@csrf<button class="btn btn-sm btn-outline-secondary" type="submit">{{ $row->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>@endif
                <form method="post" action="{{ route('master.destroy', [$resource, $row->id]) }}" class="d-inline" data-confirm="Data ini akan dihapus dan tidak tampil lagi." data-confirm-title="Hapus data" data-confirm-submit="Ya, hapus" data-confirm-danger="true">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form></td>
        </tr>@empty <tr><td colspan="5" class="text-center text-secondary py-4">Belum ada data.</td></tr> @endforelse</tbody>
    </table></div><div class="mt-3">{{ $rows->links() }}</div>
</section>
@endsection
