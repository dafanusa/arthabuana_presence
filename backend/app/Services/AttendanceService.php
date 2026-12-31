<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\AuditLog;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\Holiday;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\OfficeLocation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    private const TIMEZONE = 'Asia/Jayapura';

    public function preview(Employee $employee): array
    {
        $now = CarbonImmutable::now(self::TIMEZONE);
        $open = AttendanceRecord::with([
            'workSchedule', 'officeLocation',
            'employeeSchedule.workSchedule.officeLocations', 'employeeSchedule.officeLocation',
        ])
            ->where('employee_id', $employee->id)
            ->whereNull('check_out_at')
            ->whereBetween('work_date', [$now->subDay()->toDateString(), $now->toDateString()])
            ->latest('work_date')->first();

        if ($open) {
            $office = $open->officeLocation;
            $schedule = $open->workSchedule;
            $offices = $open->employeeSchedule
                ? $this->officesFor($open->employeeSchedule, $open->work_date->toDateString())
                : ($office ? collect([$office]) : collect());
            $canOut = $offices->isNotEmpty()
                && $this->inWindow($now, $open->work_date->toDateString(), $schedule, 'check_out');
            return $this->formatPreview($now, $open->work_date->toDateString(), $schedule, $offices, $open, false, $canOut);
        }

        $fallback = null;
        foreach ([$now->subDay()->toDateString(), $now->toDateString()] as $workDate) {
            $assignment = $this->assignmentFor($employee, $workDate);
            if (! $assignment) {
                continue;
            }

            $schedule = $assignment->workSchedule;
            $record = AttendanceRecord::where('employee_id', $employee->id)
                ->where('work_date', $workDate)->where('work_schedule_id', $schedule->id)->first();
            $offices = $this->officesFor($assignment, $workDate);
            $canIn = ! $record && $offices->isNotEmpty() && $this->inWindow($now, $workDate, $schedule, 'check_in');
            if ($canIn || ($record && $workDate === $now->toDateString())) {
                return $this->formatPreview($now, $workDate, $schedule, $offices, $record, $canIn, false);
            }
            if ($workDate === $now->toDateString()) {
                $fallback = $this->formatPreview($now, $workDate, $schedule, $offices, null, false, false);
            }
        }

        if ($fallback) {
            return $fallback;
        }

        return ['server_time' => $now->toIso8601String(), 'work_date' => $now->toDateString(),
            'schedule' => null, 'office' => null, 'attendance' => null,
            'can_check_in' => false, 'can_check_out' => false];
    }

    public function locationEligibility(Employee $employee, array $position): array
    {
        $officeIds = collect($this->preview($employee)['offices'] ?? [])->pluck('id')->filter();
        if ($officeIds->isEmpty()) {
            return ['within_area' => false, 'message' => 'Area absensi belum tersedia untuk jadwal saat ini.'];
        }

        try {
            $this->matchOfficeCollection(OfficeLocation::whereIn('id', $officeIds)->get(), $position);
            return ['within_area' => true, 'message' => 'Lokasi memenuhi syarat absensi.'];
        } catch (ValidationException $exception) {
            return ['within_area' => false, 'message' => $exception->errors()['attendance'][0]];
        }
    }

    public function checkIn(Employee $employee, array $position): AttendanceRecord
    {
        return DB::transaction(function () use ($employee, $position) {
            Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now(self::TIMEZONE);

            foreach ([$now->toDateString(), $now->subDay()->toDateString()] as $workDate) {
                $assignment = $this->assignmentFor($employee, $workDate);
                if (! $assignment || ! $this->inWindow($now, $workDate, $assignment->workSchedule, 'check_in')) {
                    continue;
                }

                if (AttendanceRecord::where('employee_id', $employee->id)->where('work_date', $workDate)
                    ->where('work_schedule_id', $assignment->work_schedule_id)->exists()) {
                    $this->reject('Absensi masuk untuk jadwal ini sudah tercatat.');
                }

                $match = $this->matchingOffice($assignment, $position, $workDate);
                $office = $match['office'];
                $distance = $match['distance'];
                $start = $this->at($workDate, $assignment->workSchedule->starts_at, 0)
                    ->addMinutes($assignment->workSchedule->late_tolerance_minutes);
                $lateMinutes = $now->greaterThan($start)
                    ? (int) ceil($start->diffInSeconds($now) / 60) : 0;

                $record = AttendanceRecord::create([
                    'employee_id' => $employee->id,
                    'employee_schedule_id' => $assignment->id,
                    'work_schedule_id' => $assignment->work_schedule_id,
                    'office_location_id' => $office->id,
                    'work_date' => $workDate,
                    'check_in_at' => $now,
                    'check_in_latitude' => $position['latitude'],
                    'check_in_longitude' => $position['longitude'],
                    'check_in_accuracy_m' => $position['accuracy_m'],
                    'check_in_distance_m' => $distance,
                    'is_late' => $lateMinutes > 0,
                    'late_minutes' => min($lateMinutes, 65535),
                    'employee_name_snapshot' => $employee->user?->name ?: 'Karyawan sudah dihapus',
                    'employee_code_snapshot' => $employee->employee_code ?: '-',
                    'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
                ]);

                $this->audit($employee, 'attendance.check_in', $record);
                Notification::create([
                    'user_id' => $employee->user_id, 'type' => 'attendance',
                    'title' => 'Absensi masuk berhasil',
                    'body' => 'Absensi masuk Anda tercatat pukul '.$now->format('H:i').' WIT.',
                    'data' => ['attendance_record_id' => $record->id],
                ]);
                return $record;
            }

            $this->reject('Jadwal absensi masuk sedang tidak terbuka.');
        });
    }

    public function checkOut(Employee $employee, array $position): AttendanceRecord
    {
        return DB::transaction(function () use ($employee, $position) {
            Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            $now = CarbonImmutable::now(self::TIMEZONE);
            $record = AttendanceRecord::with([
                'workSchedule', 'officeLocation',
                'employeeSchedule.workSchedule.officeLocations', 'employeeSchedule.officeLocation',
            ])
                ->where('employee_id', $employee->id)->whereNull('check_out_at')
                ->whereBetween('work_date', [$now->subDay()->toDateString(), $now->toDateString()])
                ->latest('work_date')->lockForUpdate()->first();

            if (! $record) {
                $this->reject('Absensi masuk belum ditemukan untuk jadwal aktif.');
            }
            if (! $this->inWindow($now, $record->work_date->toDateString(), $record->workSchedule, 'check_out')) {
                $this->reject('Jadwal absensi pulang sedang tidak terbuka.');
            }

            $assignment = $record->employeeSchedule;
            $distance = $assignment
                ? $this->matchingOffice($assignment, $position, $record->work_date->toDateString())['distance']
                : $this->validatePosition($record->officeLocation, $position);
            $record->update([
                'check_out_at' => $now,
                'check_out_latitude' => $position['latitude'],
                'check_out_longitude' => $position['longitude'],
                'check_out_accuracy_m' => $position['accuracy_m'],
                'check_out_distance_m' => $distance,
            ]);

            $this->audit($employee, 'attendance.check_out', $record);
            Notification::create([
                'user_id' => $employee->user_id, 'type' => 'attendance',
                'title' => 'Absensi pulang berhasil',
                'body' => 'Absensi pulang Anda tercatat pukul '.$now->format('H:i').' WIT.',
                'data' => ['attendance_record_id' => $record->id],
            ]);
            return $record->refresh();
        });
    }

    public static function distanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $latDelta = deg2rad($lat2 - $lat1);
        $lonDelta = deg2rad($lon2 - $lon1);
        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($lonDelta / 2) ** 2;
        return 6371000 * 2 * atan2(sqrt($a), sqrt(max(0, 1 - $a)));
    }

    private function assignmentFor(Employee $employee, string $workDate): ?EmployeeSchedule
    {
        $assignment = EmployeeSchedule::with(['workSchedule.officeLocations', 'officeLocation'])
            ->where('employee_id', $employee->id)
            ->whereDate('effective_from', '<=', $workDate)
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $workDate))
            ->latest('effective_from')->first();

        if (! $assignment || ! $assignment->workSchedule?->is_active) {
            return null;
        }

        $date = CarbonImmutable::parse($workDate, self::TIMEZONE);
        if (! in_array($date->isoWeekday(), $assignment->workSchedule->work_days ?? [], true)) {
            return null;
        }

        if (Holiday::whereDate('holiday_date', $workDate)->whereNull('office_location_id')->exists()) {
            return null;
        }

        if (LeaveRequest::where('employee_id', $employee->id)->where('status', 'approved')
            ->whereDate('starts_on', '<=', $workDate)->whereDate('ends_on', '>=', $workDate)->exists()) {
            return null;
        }

        return $assignment;
    }

    private function officesFor(EmployeeSchedule $assignment, string $workDate)
    {
        $offices = $assignment->workSchedule?->officeLocations;
        if (! $offices || $offices->isEmpty()) {
            $offices = $assignment->officeLocation ? collect([$assignment->officeLocation]) : collect();
        }

        $holidayOfficeIds = Holiday::whereDate('holiday_date', $workDate)
            ->whereNotNull('office_location_id')->pluck('office_location_id');

        return $offices->filter(fn ($office) => $office->is_active && ! $holidayOfficeIds->contains($office->id))->values();
    }

    private function matchingOffice(EmployeeSchedule $assignment, array $position, string $workDate): array
    {
        return $this->matchOfficeCollection($this->officesFor($assignment, $workDate), $position);
    }

    private function matchOfficeCollection($offices, array $position): array
    {
        if ($position['is_mocked']) {
            $this->reject('Lokasi simulasi terdeteksi. Gunakan GPS perangkat yang sebenarnya.');
        }

        $hasAccurateOffice = false;
        foreach ($offices as $office) {
            if ($position['accuracy_m'] > $office->max_accuracy_m) {
                continue;
            }
            $hasAccurateOffice = true;
            $distance = self::distanceMeters(
                (float) $position['latitude'], (float) $position['longitude'],
                (float) $office->latitude, (float) $office->longitude,
            );
            if ($distance <= $office->radius_m) {
                return ['office' => $office, 'distance' => round($distance, 2)];
            }
        }

        if (! $hasAccurateOffice) {
            $this->reject('Akurasi GPS belum cukup. Coba lagi di area terbuka.');
        }
        $this->reject('Lokasi berada di luar area absensi yang diizinkan.');
    }

    private function inWindow(CarbonImmutable $now, string $workDate, $schedule, string $kind): bool
    {
        $open = $this->at($workDate, $schedule->{$kind.'_opens_at'}, $schedule->{$kind.'_open_day_offset'});
        $close = $kind === 'check_out' && $schedule->checkout_follows_end
            ? $this->at($workDate, $schedule->ends_at, $schedule->end_day_offset)
            : $this->at($workDate, $schedule->{$kind.'_closes_at'}, $schedule->{$kind.'_close_day_offset'});
        return $now->betweenIncluded($open, $close);
    }

    private function at(string $workDate, string $time, int $offset): CarbonImmutable
    {
        return CarbonImmutable::parse($workDate.' '.$time, self::TIMEZONE)->addDays($offset);
    }

    private function validatePosition($office, array $position): float
    {
        if ($position['is_mocked']) {
            $this->reject('Lokasi simulasi terdeteksi. Gunakan GPS perangkat yang sebenarnya.');
        }
        if ($position['accuracy_m'] > $office->max_accuracy_m) {
            $this->reject('Akurasi GPS belum cukup. Coba lagi di area terbuka.');
        }

        $distance = self::distanceMeters(
            (float) $position['latitude'], (float) $position['longitude'],
            (float) $office->latitude, (float) $office->longitude,
        );
        if ($distance > $office->radius_m) {
            $this->reject('Lokasi berada di luar area absensi yang diizinkan.');
        }
        return round($distance, 2);
    }

    private function formatPreview($now, string $workDate, $schedule, $offices, $record, bool $canIn, bool $canOut): array
    {
        $officePayload = collect($offices)->map(fn ($office) => [
            'id' => $office->id, 'name' => $office->name,
            'latitude' => (float) $office->latitude, 'longitude' => (float) $office->longitude,
        ])->values()->all();

        return [
            'server_time' => $now->toIso8601String(), 'work_date' => $workDate,
            'schedule' => ['id' => $schedule->id, 'name' => $schedule->name,
                'starts_at' => $schedule->starts_at, 'ends_at' => $schedule->ends_at],
            'office' => $officePayload[0] ?? null,
            'offices' => $officePayload,
            'attendance' => $record ? ['id' => $record->id,
                'check_in_at' => $record->check_in_at?->toIso8601String(),
                'check_out_at' => $record->check_out_at?->toIso8601String(),
                'is_late' => $record->is_late, 'late_minutes' => $record->late_minutes] : null,
            'can_check_in' => $canIn, 'can_check_out' => $canOut,
        ];
    }

    private function audit(Employee $employee, string $action, AttendanceRecord $record): void
    {
        AuditLog::create(['actor_user_id' => $employee->user_id, 'action' => $action,
            'subject_type' => AttendanceRecord::class, 'subject_id' => $record->id,
            'after_data' => ['work_date' => $record->work_date->toDateString()]]);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['attendance' => $message]);
    }
}
