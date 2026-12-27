@extends('layouts.app')
@section('title', ($row ? 'Edit ' : 'Tambah ').$config['title'])
@section('content')
<div class="page-heading"><div><h1>{{ $row ? 'Edit' : 'Tambah' }} {{ $config['title'] }}</h1><p>Isi informasi sesuai kebijakan perusahaan.</p></div><a href="{{ route('master.index', $resource) }}">Kembali</a></div>
<section class="content-section" style="max-width:860px">
    <form method="post" action="{{ $row ? route('master.update', [$resource, $row->id]) : route('master.store', $resource) }}">
        @csrf @if ($row) @method('PUT') @endif
        <div class="row g-3">
        @if ($resource === 'office_locations')
            <div class="col-12">
                <label class="form-label" for="maps_url">Link Google Maps</label>
                <div class="input-group">
                    <input class="form-control" id="maps_url" name="maps_url" type="url" value="{{ old('maps_url') }}" placeholder="Tempel link Google Maps lokasi absen">
                    <button class="btn btn-outline-primary" type="button" id="detect-map-coordinates">Deteksi koordinat</button>
                </div>
                <div id="map-coordinate-status" class="form-text">Tempel link pin Google Maps. Latitude dan longitude akan terisi otomatis.</div>
            </div>
        @endif
        @foreach ($config['fields'] as $field => $label)
            @if ($field === 'is_active' || $field === 'requires_attachment')
                <div class="col-md-6"><div class="form-check mt-3"><input type="checkbox" class="form-check-input" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field, $row?->$field ?? true))><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div></div>
            @elseif ($field === 'work_days')
                <div class="col-12"><label class="form-label d-block">{{ $label }}</label>@foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $day => $dayName)
                    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, old('work_days', $row?->work_days ?? [1,2,3,4,5])))><span class="form-check-label">{{ $dayName }}</span></label>
                @endforeach</div>
            @elseif ($field === 'office_location_ids')
                @php $selectedOfficeIds = old('office_location_ids', $row ? $row->officeLocations->pluck('id')->all() : []); @endphp
                <div class="col-12"><label class="form-label" for="office_location_ids">{{ $label }}</label>
                    <select class="form-select" id="office_location_ids" name="office_location_ids[]" multiple size="{{ min(max($offices->count(), 2), 6) }}">
                        @foreach ($offices as $option)<option value="{{ $option->id }}" @selected(in_array($option->id, (array) $selectedOfficeIds))>{{ $option->name }}</option>@endforeach
                    </select>
                    <div class="form-text">Pilih semua lokasi yang boleh digunakan untuk absen pada jadwal ini. Tahan Ctrl untuk memilih lebih dari satu lokasi.</div>
                </div>
            @elseif ($field === 'check_out_closes_at')
                @php
                    $checkoutClose = old($field, $row?->$field ? substr((string) $row->$field, 0, 5) : null);
                @endphp
                <div class="col-md-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="time" value="{{ $checkoutClose }}" required>
                    <div class="form-text">Jika otomatis aktif, nilainya akan mengikuti Jam Selesai.</div>
                </div>
            @elseif ($field === 'department_id' || $field === 'office_location_id')
                <div class="col-md-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><select class="form-select" id="{{ $field }}" name="{{ $field }}"><option value="">{{ $field === 'department_id' ? 'Lintas lokasi kerja' : 'Semua lokasi absen' }}</option>
                    @foreach ($field === 'department_id' ? $departments : $offices as $option)<option value="{{ $option->id }}" @selected(old($field, $row?->$field) == $option->id)>{{ $option->name }}</option>@endforeach</select></div>
            @else
                @php
                    $type = str_ends_with($field, '_at') || str_ends_with($field, '_opens_at') || str_ends_with($field, '_closes_at')
                        ? 'time'
                        : ($field === 'holiday_date' ? 'date' : (str_contains($field, 'offset') || str_ends_with($field, '_m') || str_contains($field, 'minutes') || in_array($field, ['latitude','longitude']) ? 'number' : 'text'));
                @endphp
                <div class="col-md-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" @if (in_array($field, ['latitude','longitude'])) step="0.0000001" @elseif ($type === 'number') step="1" @endif value="{{ old($field, $row?->$field instanceof \Carbon\CarbonInterface ? $row->$field->format('Y-m-d') : ($type === 'time' ? substr((string) $row?->$field, 0, 5) : $row?->$field)) }}" {{ in_array($field, ['address']) ? '' : 'required' }}></div>
            @endif
        @endforeach
        @if ($resource === 'work_schedules')
            <div class="col-12">
                <div class="form-check">
                    <input type="hidden" name="checkout_follows_end" value="0">
                    <input class="form-check-input" type="checkbox" name="checkout_follows_end" id="checkout_follows_end" value="1" @checked(old('checkout_follows_end', $row?->checkout_follows_end ?? true))>
                    <label class="form-check-label" for="checkout_follows_end">Batas pulang otomatis mengikuti Jam Selesai</label>
                </div>
                <div class="form-text">Contoh: Jam Selesai 23:00 membuat absen pulang tetap terbuka sampai 23:00. Matikan opsi ini bila ingin memakai jam tutup pulang khusus.</div>
            </div>
        @endif
        </div>
        <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('master.index', $resource) }}">Batal</a></div>
    </form>
    @if ($resource === 'office_locations' && $row)
        @php $lat = (float) $row->latitude; $lon = (float) $row->longitude; $bbox = ($lon-.005).','.($lat-.005).','.($lon+.005).','.($lat+.005); @endphp
        <div class="mt-4"><h2 class="h6">Peta lokasi</h2><iframe title="Peta {{ $row->name }}" width="100%" height="280" loading="lazy" style="border:1px solid #e2e8f0;border-radius:6px" src="https://www.openstreetmap.org/export/embed.html?bbox={{ urlencode($bbox) }}&amp;layer=mapnik&amp;marker={{ $lat }}%2C{{ $lon }}"></iframe></div>
    @endif
</section>
@if ($resource === 'office_locations')
    <script>
        (() => {
            const input = document.getElementById('maps_url');
            const button = document.getElementById('detect-map-coordinates');
            const status = document.getElementById('map-coordinate-status');
            const latitude = document.getElementById('latitude');
            const longitude = document.getElementById('longitude');
            let timer;

            const detect = async () => {
                const url = input.value.trim();
                if (!url) return;
                button.disabled = true;
                status.textContent = 'Sedang membaca koordinat dari link...';
                status.classList.remove('text-danger', 'text-success');
                try {
                    const response = await fetch('{{ route('master.office-locations.resolve') }}', {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ maps_url: url }),
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Koordinat tidak ditemukan.');
                    latitude.value = data.latitude;
                    longitude.value = data.longitude;
                    status.textContent = `Koordinat ditemukan: ${data.latitude}, ${data.longitude}`;
                    status.classList.add('text-success');
                } catch (error) {
                    status.textContent = error.message || 'Link tidak dapat dibaca. Isi koordinat secara manual.';
                    status.classList.add('text-danger');
                } finally {
                    button.disabled = false;
                }
            };

            button.addEventListener('click', detect);
            input.addEventListener('blur', detect);
            input.addEventListener('input', () => {
                clearTimeout(timer);
                timer = setTimeout(detect, 700);
            });
        })();
    </script>
@endif
@endsection
