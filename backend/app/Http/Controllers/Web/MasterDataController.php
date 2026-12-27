<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Holiday;
use App\Models\LeaveType;
use App\Models\OfficeLocation;
use App\Models\Position;
use App\Models\WorkSchedule;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    private const RESOURCES = [
        'departments' => ['model' => Department::class, 'title' => 'Lokasi Kerja',
            'fields' => ['name' => 'Nama', 'is_active' => 'Aktif']],
        'positions' => ['model' => Position::class, 'title' => 'Jabatan',
            'fields' => ['name' => 'Nama', 'department_id' => 'Lokasi Kerja', 'is_active' => 'Aktif']],
        'office_locations' => ['model' => OfficeLocation::class, 'title' => 'Lokasi Absen',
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
                'late_tolerance_minutes' => 'Toleransi Terlambat (menit)', 'work_days' => 'Hari Kerja',
                'office_location_ids' => 'Lokasi Absen', 'is_active' => 'Aktif']],
        'leave_types' => ['model' => LeaveType::class, 'title' => 'Jenis Izin',
            'fields' => ['name' => 'Nama', 'requires_attachment' => 'Wajib Lampiran', 'is_active' => 'Aktif']],
        'holidays' => ['model' => Holiday::class, 'title' => 'Hari Libur',
            'fields' => ['holiday_date' => 'Tanggal', 'name' => 'Nama', 'office_location_id' => 'Lokasi Absen (opsional)']],
    ];

    public function index(string $resource): View
    {
        $config = $this->config($resource);
        $query = $config['model']::query();
        if ($resource === 'work_schedules') {
            $query->with('officeLocations');
        }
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

    public function resolveMapCoordinates(Request $request): JsonResponse
    {
        $data = $request->validate(['maps_url' => ['required', 'url', 'max:2048']]);
        $coordinates = $this->coordinatesFromMapUrl($data['maps_url']);

        if (! $coordinates) {
            return response()->json([
                'message' => 'Koordinat tidak ditemukan. Pastikan link Google Maps mengarah ke pin/lokasi yang spesifik.',
            ], 422);
        }

        return response()->json($coordinates);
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

    public function destroy(string $resource, int $id): RedirectResponse
    {
        $model = $this->config($resource)['model']::findOrFail($id);
        $before = $model->getAttributes();

        if ($resource === 'work_schedules' && SystemSetting::defaultWorkScheduleId() === $model->id) {
            SystemSetting::where('key', 'default_work_schedule_id')->delete();
        }
        if ($resource === 'office_locations' && SystemSetting::defaultOfficeLocationId() === $model->id) {
            SystemSetting::where('key', 'default_office_location_id')->delete();
        }

        $model->delete();
        AuditService::record($resource.'.delete', $model, $before);

        return back()->with('success', 'Data berhasil dihapus.');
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
            'departments' => ['name' => ['required', 'max:120']],
            'positions' => ['name' => ['required', 'max:120'],
                'department_id' => ['nullable', Rule::exists('departments', 'id')->where('is_active', true)]],
            'office_locations' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120'],
                'address' => ['nullable', 'max:255'], 'maps_url' => ['nullable', 'url', 'max:2048'],
                'latitude' => ['nullable', 'numeric', 'between:-90,90'],
                'longitude' => ['nullable', 'numeric', 'between:-180,180'], 'radius_m' => ['required', 'integer', 'between:1,10000'],
                'max_accuracy_m' => ['required', 'integer', 'between:1,1000']],
            'work_schedules' => ['code' => ['required', 'max:32', 'alpha_dash', $unique('code')], 'name' => ['required', 'max:120'],
                'starts_at' => ['required', 'date_format:H:i'], 'ends_at' => ['required', 'date_format:H:i'],
                'end_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_in_opens_at' => ['required', 'date_format:H:i'], 'check_in_open_day_offset' => ['required', 'integer', 'between:-1,1'],
                'check_in_closes_at' => ['required', 'date_format:H:i'], 'check_in_close_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_out_opens_at' => ['required', 'date_format:H:i'], 'check_out_open_day_offset' => ['required', 'integer', 'between:0,1'],
                'check_out_closes_at' => ['required', 'date_format:H:i'], 'check_out_close_day_offset' => ['required', 'integer', 'between:0,2'],
                'checkout_follows_end' => ['required', 'boolean'],
                'late_tolerance_minutes' => ['required', 'integer', 'between:0,240'],
                'work_days' => ['required', 'array', 'min:1'], 'work_days.*' => ['integer', 'between:1,7'],
                'office_location_ids' => ['nullable', 'array'],
                'office_location_ids.*' => [Rule::exists('office_locations', 'id')->where('is_active', true)]],
            'leave_types' => ['name' => ['required', 'max:120']],
            'holidays' => ['holiday_date' => ['required', 'date'], 'name' => ['required', 'max:160'],
                'office_location_id' => ['nullable', Rule::exists('office_locations', 'id')]],
        };

        $data = $request->validate($rules);
        if ($resource === 'office_locations') {
            if ((! isset($data['latitude']) || ! isset($data['longitude'])) && ! empty($data['maps_url'])) {
                $coordinates = $this->coordinatesFromMapUrl($data['maps_url']);
                if ($coordinates) {
                    $data['latitude'] = $coordinates['latitude'];
                    $data['longitude'] = $coordinates['longitude'];
                }
            }
            if (! isset($data['latitude']) || ! isset($data['longitude'])) {
                throw ValidationException::withMessages([
                    'maps_url' => 'Masukkan link Google Maps yang berisi pin lokasi atau isi latitude dan longitude secara manual.',
                ]);
            }
            unset($data['maps_url']);
        }
        if (in_array($resource, ['departments', 'positions', 'leave_types'], true)) {
            $data['code'] = $row?->code ?: $this->generatedCode($config['model'], $data['name'], $resource);
        }
        if ($resource === 'work_schedules') {
            $data['work_days'] = array_values(array_unique(array_map('intval', $data['work_days'])));
            $officeLocationIds = array_values(array_unique(array_map('intval', $data['office_location_ids'] ?? [])));
            unset($data['office_location_ids']);

            // By default the attendance checkout window follows the end of the
            // work schedule. This prevents an edited schedule (for example
            // 07:00-23:00) from still being locked to the old default 17:00.
            // Admins can turn this off in the form when a custom checkout
            // closing time is required.
            if ($data['checkout_follows_end']) {
                $data['check_out_closes_at'] = $data['ends_at'];
                $data['check_out_close_day_offset'] = $data['end_day_offset'];
            }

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
        if ($resource === 'work_schedules') {
            $model->officeLocations()->sync($officeLocationIds);
        }
        AuditService::record($resource.($row ? '.update' : '.create'), $model, $before);

        return redirect()->route('master.index', $resource)->with('success', 'Data berhasil disimpan.');
    }

    private function minuteOffset(string $time, int $offset): int
    {
        [$hours, $minutes] = array_map('intval', explode(':', $time));
        return $offset * 1440 + $hours * 60 + $minutes;
    }

    private function generatedCode(string $model, string $name, string $resource): string
    {
        $base = Str::upper(Str::slug($name, '-')) ?: Str::upper(Str::singular($resource));
        $base = substr($base, 0, 32);
        $candidate = $base;
        $suffix = 2;

        while ($model::withTrashed()->where('code', $candidate)->exists()) {
            $ending = '-'.$suffix++;
            $candidate = substr($base, 0, 32 - strlen($ending)).$ending;
        }

        return $candidate;
    }

    private function coordinatesFromMapUrl(string $url): ?array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $allowedHost = $host === 'google.com' || str_ends_with($host, '.google.com')
            || $host === 'google.co.id' || str_ends_with($host, '.google.co.id')
            || $host === 'goo.gl' || str_ends_with($host, '.goo.gl');
        if (! $allowedHost) {
            return null;
        }

        if ($coordinates = $this->extractCoordinates($url)) {
            return $coordinates;
        }

        $effectiveUrl = $url;
        try {
            $response = Http::timeout(10)->withOptions([
                'allow_redirects' => true,
                'on_stats' => function ($stats) use (&$effectiveUrl): void {
                    $effectiveUrl = (string) $stats->getEffectiveUri();
                },
            ])->get($url);

            return $this->extractCoordinates($effectiveUrl."\n".$response->body());
        } catch (\Throwable) {
            return null;
        }
    }

    private function extractCoordinates(string $value): ?array
    {
        $value = urldecode($value);
        $patterns = [
            '/@(-?\d+(?:\.\d+)?),\s*(-?\d+(?:\.\d+)?)/',
            '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',
            '/(?:[?&](?:q|query|ll|center|destination)=)(-?\d+(?:\.\d+)?)[,%\s]+(-?\d+(?:\.\d+)?)/i',
        ];

        foreach ($patterns as $pattern) {
            if (! preg_match($pattern, $value, $matches)) {
                continue;
            }

            $latitude = (float) $matches[1];
            $longitude = (float) $matches[2];
            if ($latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                return ['latitude' => $latitude, 'longitude' => $longitude];
            }
        }

        return null;
    }

    private function config(string $resource): array
    {
        abort_unless(isset(self::RESOURCES[$resource]), 404);
        return self::RESOURCES[$resource];
    }
}
