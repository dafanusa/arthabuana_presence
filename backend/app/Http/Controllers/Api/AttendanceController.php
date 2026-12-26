<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Services\AttendanceReportService;
use App\Services\AttendanceService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    public function dashboard(Request $request, AttendanceService $service, AttendanceReportService $reports): JsonResponse
    {
        $employee = $request->user()->employee;
        $now = CarbonImmutable::now('Asia/Jayapura');
        $rows = $reports->rows($now->startOfMonth(), $now, $employee->id);
        $today = $service->preview($employee);
        $todayOffices = $today['offices'] ?? ($today['office'] ? [$today['office']] : []);
        $officeLocation = $todayOffices[0] ?? null;
        if (count($todayOffices) > 1) {
            $officeLocation['id'] = null;
            $officeLocation['name'] = 'Beberapa lokasi absensi';
            $officeLocation['offices'] = $todayOffices;
        }
        if (! $officeLocation) {
            $date = $now->toDateString();
            $assignment = $employee->schedules()->with(['officeLocation', 'workSchedule.officeLocations'])
                ->whereDate('effective_from', '<=', $date)
                ->where(fn ($query) => $query->whereNull('effective_until')
                    ->orWhereDate('effective_until', '>=', $date))
                ->latest('effective_from')->first();
            $offices = $assignment?->workSchedule?->officeLocations;
            if (! $offices || $offices->isEmpty()) {
                $office = $assignment?->officeLocation ?? $employee->primaryOfficeLocation;
                $offices = $office ? collect([$office]) : collect();
            }
            $officeLocation = $offices->isNotEmpty() ? [
                'id' => $offices->count() === 1 ? $offices->first()->id : null,
                'name' => $offices->count() === 1 ? $offices->first()->name : 'Beberapa lokasi absensi',
                'latitude' => (float) $offices->first()->latitude,
                'longitude' => (float) $offices->first()->longitude,
                'radius_m' => $offices->first()->radius_m,
                'max_accuracy_m' => $offices->first()->max_accuracy_m,
                'offices' => $offices->map(fn ($item) => [
                    'id' => $item->id, 'name' => $item->name,
                    'latitude' => (float) $item->latitude, 'longitude' => (float) $item->longitude,
                    'radius_m' => $item->radius_m, 'max_accuracy_m' => $item->max_accuracy_m,
                ])->values()->all(),
            ] : null;
        }

        return response()->json([
            'today' => $today,
            'office_location' => $officeLocation,
            'month' => [
                'present' => $rows->whereIn('status', ['present', 'late'])->count(),
                'late' => $rows->where('status', 'late')->count(),
                'leave' => $rows->where('status', 'leave')->count(),
                'absent' => $rows->where('status', 'absent')->count(),
            ],
            'recent' => $employee->attendanceRecords()->latest('work_date')->limit(5)->get()
                ->map(fn ($record) => $this->record($record)),
        ]);
    }

    public function checkIn(Request $request, AttendanceService $service): JsonResponse
    {
        $record = $service->checkIn($request->user()->employee, $this->position($request));
        return response()->json(['message' => 'Absensi masuk berhasil.', 'attendance' => $this->record($record)], 201);
    }

    public function checkOut(Request $request, AttendanceService $service): JsonResponse
    {
        $record = $service->checkOut($request->user()->employee, $this->position($request));
        return response()->json(['message' => 'Absensi pulang berhasil.', 'attendance' => $this->record($record)]);
    }

    public function history(Request $request, AttendanceReportService $reports): JsonResponse
    {
        $data = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = isset($data['month']) ? \Carbon\CarbonImmutable::createFromFormat('!Y-m', $data['month'], 'Asia/Jayapura')
            : \Carbon\CarbonImmutable::now('Asia/Jayapura')->startOfMonth();

        $records = $request->user()->employee->attendanceRecords()
            ->whereBetween('work_date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('work_date')->get()->map(fn ($record) => $this->record($record));

        $end = $month->endOfMonth()->min(\Carbon\CarbonImmutable::now('Asia/Jayapura'));
        $days = $reports->rows($month->startOfMonth(), $end, $request->user()->employee->id)
            ->sortByDesc('date')->values();

        return response()->json(['month' => $month->format('Y-m'), 'days' => $days, 'records' => $records]);
    }

    private function position(Request $request): array
    {
        return $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'accuracy_m' => ['required', 'numeric', 'between:0,1000'],
            'is_mocked' => ['required', 'boolean'],
        ]);
    }

    private function record(AttendanceRecord $record): array
    {
        return [
            'id' => $record->id,
            'work_date' => $record->work_date->toDateString(),
            'check_in_at' => $record->check_in_at?->toIso8601String(),
            'check_out_at' => $record->check_out_at?->toIso8601String(),
            'is_late' => $record->is_late,
            'late_minutes' => $record->late_minutes,
            'check_in_distance_m' => (float) $record->check_in_distance_m,
            'check_out_distance_m' => $record->check_out_distance_m !== null ? (float) $record->check_out_distance_m : null,
        ];
    }
}
