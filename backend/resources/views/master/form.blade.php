@extends('layouts.app')
@section('title', ($row ? 'Edit ' : 'Tambah ').$config['title'])
@section('content')
<div class="page-heading"><div><h1>{{ $row ? 'Edit' : 'Tambah' }} {{ $config['title'] }}</h1><p>Isi informasi sesuai kebijakan perusahaan.</p></div><a href="{{ route('master.index', $resource) }}">Kembali</a></div>
<section class="content-section" style="max-width:860px">
    <form method="post" action="{{ $row ? route('master.update', [$resource, $row->id]) : route('master.store', $resource) }}">
        @csrf @if ($row) @method('PUT') @endif
        <div class="row g-3">
        @foreach ($config['fields'] as $field => $label)
            @if ($field === 'is_active' || $field === 'requires_attachment')
                <div class="col-md-6"><div class="form-check mt-3"><input type="checkbox" class="form-check-input" name="{{ $field }}" id="{{ $field }}" value="1" @checked(old($field, $row?->$field ?? true))><label class="form-check-label" for="{{ $field }}">{{ $label }}</label></div></div>
            @elseif ($field === 'work_days')
                <div class="col-12"><label class="form-label d-block">{{ $label }}</label>@foreach ([1=>'Senin',2=>'Selasa',3=>'Rabu',4=>'Kamis',5=>'Jumat',6=>'Sabtu',7=>'Minggu'] as $day => $dayName)
                    <label class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="work_days[]" value="{{ $day }}" @checked(in_array($day, old('work_days', $row?->work_days ?? [1,2,3,4,5])))><span class="form-check-label">{{ $dayName }}</span></label>
                @endforeach</div>
            @elseif ($field === 'department_id' || $field === 'office_location_id')
                <div class="col-md-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><select class="form-select" id="{{ $field }}" name="{{ $field }}"><option value="">{{ $field === 'department_id' ? 'Lintas departemen' : 'Semua kantor' }}</option>
                    @foreach ($field === 'department_id' ? $departments : $offices as $option)<option value="{{ $option->id }}" @selected(old($field, $row?->$field) == $option->id)>{{ $option->name }}</option>@endforeach</select></div>
            @else
                @php $type = str_ends_with($field, '_at') || str_ends_with($field, '_opens_at') || str_ends_with($field, '_closes_at') ? 'time' : ($field === 'holiday_date' ? 'date' : (str_contains($field, 'offset') || str_ends_with($field, '_m') || str_contains($field, 'minutes') || in_array($field, ['latitude','longitude']) ? 'number' : 'text')); @endphp
                <div class="col-md-6"><label class="form-label" for="{{ $field }}">{{ $label }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $type }}" @if (in_array($field, ['latitude','longitude'])) step="0.0000001" @elseif ($type === 'number') step="1" @endif value="{{ old($field, $row?->$field instanceof \Carbon\CarbonInterface ? $row->$field->format('Y-m-d') : ($type === 'time' ? substr((string) $row?->$field, 0, 5) : $row?->$field)) }}" {{ in_array($field, ['address']) ? '' : 'required' }}></div>
            @endif
        @endforeach
        </div>
        <div class="mt-4 d-flex gap-2"><button class="btn btn-primary">Simpan</button><a class="btn btn-outline-secondary" href="{{ route('master.index', $resource) }}">Batal</a></div>
    </form>
    @if ($resource === 'office_locations' && $row)
        @php $lat = (float) $row->latitude; $lon = (float) $row->longitude; $bbox = ($lon-.005).','.($lat-.005).','.($lon+.005).','.($lat+.005); @endphp
        <div class="mt-4"><h2 class="h6">Peta lokasi</h2><iframe title="Peta {{ $row->name }}" width="100%" height="280" loading="lazy" style="border:1px solid #e2e8f0;border-radius:6px" src="https://www.openstreetmap.org/export/embed.html?bbox={{ urlencode($bbox) }}&amp;layer=mapnik&amp;marker={{ $lat }}%2C{{ $lon }}"></iframe></div>
    @endif
</section>
@endsection
