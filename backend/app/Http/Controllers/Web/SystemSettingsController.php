<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OfficeLocation;
use App\Models\SystemSetting;
use App\Models\WorkSchedule;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class SystemSettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', [
            'maxLeaveDays' => SystemSetting::maxLeaveDays(),
            'defaultWorkScheduleId' => SystemSetting::defaultWorkScheduleId(),
            'defaultOfficeLocationId' => SystemSetting::defaultOfficeLocationId(),
            'schedules' => WorkSchedule::where('is_active', true)->orderBy('name')->get(),
            'offices' => OfficeLocation::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'max_leave_days' => ['required', 'integer', 'between:1,90'],
            'default_work_schedule_id' => ['nullable', Rule::exists('work_schedules', 'id')->where('is_active', true)],
            'default_office_location_id' => ['nullable', Rule::exists('office_locations', 'id')->where('is_active', true)],
        ]);

        $this->saveSetting('max_leave_days', (string) $data['max_leave_days']);
        $this->saveSetting('default_work_schedule_id', $data['default_work_schedule_id'] ?? null);
        $this->saveSetting('default_office_location_id', $data['default_office_location_id'] ?? null);

        return back()->with('success', 'Pengaturan sistem disimpan.');
    }

    private function saveSetting(string $key, mixed $value): void
    {
        $setting = SystemSetting::firstOrNew(['key' => $key]);
        $before = $setting->exists ? $setting->getAttributes() : null;

        if ($value === null || $value === '') {
            if ($setting->exists) {
                $setting->delete();
            }

            return;
        }

        $setting->value = (string) $value;
        $setting->save();
        AuditService::record('system_settings.update', $setting, $before);
    }
}
