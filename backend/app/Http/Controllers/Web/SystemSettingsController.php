<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemSettingsController extends Controller
{
    public function edit(): View
    {
        return view('settings.edit', ['maxLeaveDays' => SystemSetting::maxLeaveDays()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['max_leave_days' => ['required', 'integer', 'between:1,90']]);
        $setting = SystemSetting::firstOrNew(['key' => 'max_leave_days']);
        $before = $setting->exists ? $setting->getAttributes() : null;
        $setting->value = (string) $data['max_leave_days'];
        $setting->save();
        AuditService::record('system_settings.update', $setting, $before);

        return back()->with('success', 'Pengaturan sistem disimpan.');
    }
}
