<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MasterDataController extends Controller
{
    private const RESOURCES = [
        'departments' => ['model' => Department::class, 'title' => 'Departemen',
            'fields' => ['code' => 'Kode', 'name' => 'Nama', 'is_active' => 'Aktif']],
        'positions' => ['model' => Position::class, 'title' => 'Jabatan',
            'fields' => ['code' => 'Kode', 'name' => 'Nama', 'department_id' => 'Departemen', 'is_active' => 'Aktif']],
        'office_locations' => ['model' => OfficeLocation::class, 'title' => 'Lokasi Kantor',
            'fields' => ['code' => 'Kode', 'name' => 'Nama', 'address' => 'Alamat',
                'latitude' => 'Latitude', 'longitude' => 'Longitude', 'radius_m' => 'Radius (m)',
                'max_accuracy_m' => 'Akurasi Maks. (m)', 'is_active' => 'Aktif']],
        'work_schedules' => ['model' => WorkSchedule::class, 'title' => 'Jadwal Kerja',
            'fields' => ['code' => 'Kode', 'name' => 'Nama', 'starts_at' => 'Jam Mulai', 'ends_at' => 'Jam Selesai',
                'end_day_offset' => 'Offset Hari Selesai', 'check_in_opens_at' => 'Masuk Dibuka',
                'check_in_open_day_offset' => 'Offset Buka Masuk', 'check_in_closes_at' => 'Masuk Ditutup',
                'check_in_close_day_offset' => 'Offset Tutup Masuk', 'check_out_opens_at' => 'Pulang Dibuka',
                'check_out_open_day_offset' => 'Offset Buka Pulang', 'check_out_closes_at' => 'Pulang Ditutup',
                'check_out_close_day_offset' => 'Offset Tutup Pulang',
                'late_tolerance_minutes' => 'Toleransi Terlambat (menit)', 'work_days' => 'Hari Kerja', 'is_active' => 'Aktif']],
        'leave_types' => ['model' => LeaveType::class, 'title' => 'Jenis Izin',
            'fields' => ['code' => 'Kode', 'name' => 'Nama', 'requires_attachment' => 'Wajib Lampiran', 'is_active' => 'Aktif']],
        'holidays' => ['model' => Holiday::class, 'title' => 'Hari Libur',
            'fields' => ['holiday_date' => 'Tanggal', 'name' => 'Nama', 'office_location_id' => 'Lokasi (opsional)']],
    ];

    public function index(string $resource): View
    {
        $config = $this->config($resource);
        $query = $config['model']::query();
        if (request('q')) {
            $query->where('name', 'like', '%'.request('q').'%');
        }
        return view('master.index', ['resource' => $resource, 'config' => $config,
            'rows' => $query->latest()->paginate(15)->withQueryString()]);
    }

    public function create(string $resource): View
    {
        return $this->form($resource);
    }

    public function edit(string $resource, int $id): View
    {
        return $this->form($resource, $this->config($resource)['model']::findOrFail($id));
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        return $this->save($request, $resource);
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        return $this->save($request, $resource, $this->config($resource)['model']::findOrFail($id));
    }

    public function toggle(string $resource, int $id): RedirectResponse
    {
        $model = $this->config($resource)['model']::findOrFail($id);
        if ($resource === 'holidays') {
            $before = $model->getAttributes();
            AuditService::record('holiday.delete', $model, $before);
            $model->delete();
        } else {
            $before = $model->getAttributes();
            $model->update(['is_active' => ! $model->is_active]);
            AuditService::record($resource.'.toggle', $model, $before);
        }
        return back()->with('success', 'Data berhasil diperbarui.');
    }

    private function form(string $resource, $row = null): View
    {
        return view('master.form', ['resource' => $resource, 'config' => $this->config($resource),
            'row' => $row, 'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'offices' => OfficeLocation::where('is_active', true)->orderBy('name')->get()]);
    }

    private function save(Request $request, string $resource, $row = null): RedirectResponse
    {
        $config = $this->config($resource);
        $unique = fn (string $column) => Rule::unique($resource, $column)->ignore($row?->id);
        $rules = match ($resource) {
            'departments' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120']],
            'positions' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120'],
                'department_id' => ['nullable', Rule::exists('departments', 'id')->where('is_active', true)]],
            'office_locations' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120'],
                'address' => ['nullable', 'max:255'], 'latitude' => ['required', 'numeric', 'between:-90,90'],
                'longitude' => ['required', 'numeric', 'between:-180,180'], 'radius_m' => ['required', 'integer', 'between:1,10000'],
                'max_accuracy_m' => ['required', 'integer', 'between:1,1000']],
            'work_schedules' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120'],
                'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'],
                'end_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_in_opens_at' => ['required', 'date_format:H:i'], 'check_in_open_day_offset' => ['required', 'integer', 'between:-1,1'],
                'check_in_closes_at' => ['required', 'date_format:H:i'], 'check_in_close_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_out_opens_at' => ['required', 'date_format:H:i'], 'check_out_open_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_out_closes_at' => ['required', 'date_format:H:i'], 'check_out_close_day_offset' => ['required', 'integer', 'between:0,2'],
                'late_tolerance_minutes' => ['required', 'integer', 'between:0,240'],
                'work_days' => ['required', 'array', 'min:1'], 'work_days.*' => ['integer', 'between:1,7']],
            'leave_types' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120']],
            'holidays' => ['holiday_date' => ['required', 'date'], 'name' => ['required', 'max:160'],
                'office_location_id' => ['nullable', Rule::exists('office_locations', 'id')]],
        };

        $data = $request->validate($rules);
        if ($resource === 'work_schedules') {
            $data['work_days'] = array_values(array_unique(array_map('intval', $data['work_days'])));
            foreach (['check_in', 'check_out'] as $kind) {
                $open = $this->minuteOffset($data[$kind.'_opens_at'], $data[$kind.'_open_day_offset']);
                $close = $this->minuteOffset($data[$kind.'_closes_at'], $data[$kind.'_close_day_offset']);
                if ($open >= $close) {
                    throw \Illuminate\Validation\ValidationException::withMessages([$kind.'_closes_at' => 'Waktu tutup harus setelah waktu buka.']);
                }
            }
            if ($this->minuteOffset($data['starts_at'], 0) >= $this->minuteOffset($data['ends_at'], $data['end_day_offset'])) {
                throw \Illuminate\Validation\ValidationException::withMessages(['ends_at' => 'Jam selesai harus setelah jam mulai.']);
            }
        }
        if ($resource !== 'holidays') {
            $data['is_active'] = $request->boolean('is_active');
        }
        if ($resource === 'leave_types') {
            $data['requires_attachment'] = $request->boolean('requires_attachment');
        }

        $model = $row ?: new $config['model'];
        $before = $row?->getAttributes();
        $model->fill($data)->save();
        AuditService::record($resource.($row ? '.update' : '.create'), $model, $before);

        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil disimpan.');
    }

    private function minuteOffset(string $time, int $offset): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));
        return $offset * 1440 + $hours * 60 + $minutes;
    }

    private function config(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        return self::RESOURCES[$resource];
    }
}
