<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Holiday;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    public function rows(CarbonImmutable $start, CarbonImmutable $end, ?int $employeeId = null, ?int $departmentId = null, bool $includeInactive = false): Collection
    {
        $employeeQuery = Employee::with([
            'user', 'department', 'schedules.workSchedule.officeLocations', 'schedules.officeLocation',
            'attendanceRecords' => fn ($query) => $query->whereBetween('work_date', [$start->toDateString(), $end->toDateString()]),
            'leaveRequests' => fn ($query) => $query->with('leaveType')->where('status', 'approved')
                ->whereDate('starts_on', '<=', $end->toDateString())->whereDate('ends_on', '>=', $start->toDateString()),
        ]);
        if ($includeInactive) {
            $employeeQuery->withTrashed();
        } else {
            $employeeQuery->where('is_active', true);
        }
        $employees = $employeeQuery
            ->when($employeeId, fn ($query) => $query->whereKey($employeeId))
            ->when($departmentId, fn ($query) => $query->where('department_id', $departmentId))
            ->orderBy('employee_code')->get();

        $holidays = Holiday::whereBetween('holiday_date', [$start->toDateString(), $end->toDateString()])->get();
        $now = CarbonImmutable::now('Asia/Jayapura');
        $rows = collect();

        for ($day = $start->startOfDay(); $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $date = $day->toDateString();
            foreach ($employees as $employee) {
                $assignment = $employee->schedules->filter(fn ($item) =>
                    $item->effective_from->toDateString() <= $date
                    && ($item->effective_until === null || $item->effective_until->toDateString() >= $date))
                    ->sortByDesc('effective_from')->first();

                $offices = $assignment?->workSchedule?->officeLocations;
                if (! $offices || $offices->isEmpty()) {
                    $offices = $assignment?->officeLocation ? collect([$assignment->officeLocation]) : collect();
                }
                $availableOfficeIds = $offices->filter(fn ($office) => $office->is_active
                    && ! $holidays->contains(fn ($holiday) => $holiday->holiday_date->toDateString() === $date
                        && $holiday->office_location_id === $office->id))->pluck('id');

                if (! $assignment || ! $assignment->workSchedule
                    || ! in_array($day->isoWeekday(), $assignment->workSchedule->work_days ?? [], true)
                    || $holidays->contains(fn ($holiday) => $holiday->holiday_date->toDateString() === $date
                        && $holiday->office_location_id === null)
                    || $availableOfficeIds->isEmpty()) {
                    continue;
                }

                $attendance = $employee->attendanceRecords->first(fn ($item) =>
                    $item->work_date->toDateString() === $date && $item->work_schedule_id === $assignment->work_schedule_id);
                $leave = $employee->leaveRequests->first(fn ($item) =>
                    $item->starts_on->toDateString() <= $date && $item->ends_on->toDateString() >= $date);

                $status = $attendance ? ($attendance->is_late ? 'late' : 'present') : ($leave ? 'leave' : 'scheduled');
                if (! $attendance && ! $leave) {
                    $close = CarbonImmutable::parse($date.' '.$assignment->workSchedule->check_in_closes_at, 'Asia/Jayapura')
                        ->addDays($assignment->workSchedule->check_in_close_day_offset);
                    $status = $now->greaterThan($close) ? 'absent' : 'not_arrived';
                }

                $rows->push([
                    'date' => $date, 'employee_id' => $employee->id,
                    'employee_code' => $employee->employee_code ?: '-',
                    'name' => $employee->user?->name ?: 'Karyawan sudah dihapus',
                    'department' => $employee->department?->name ?: 'Data tidak tersedia', 'department_id' => $employee->department_id,
                    'schedule' => $assignment->workSchedule->name, 'status' => $status,
                    'check_in_at' => $attendance?->check_in_at?->format('H:i'),
                    'check_out_at' => $attendance?->check_out_at?->format('H:i'),
                    'late_minutes' => $attendance?->late_minutes ?? 0,
                    'leave_type' => $leave?->leaveType?->name, 'leave_type_code' => $leave?->leaveType?->code,
                ]);
            }
        }

        if ($includeInactive && ! $employeeId) {
            AttendanceRecord::with(['workSchedule', 'officeLocation'])
                ->whereNull('employee_id')
                ->whereBetween('work_date', [$start->toDateString(), $end->toDateString()])
                ->orderBy('work_date')->get()
                ->each(function (AttendanceRecord $attendance) use ($rows): void {
                    $rows->push([
                        'date' => $attendance->work_date->toDateString(), 'employee_id' => null,
                        'employee_code' => $attendance->employee_code_snapshot ?: '-',
                        'name' => $attendance->employee_name_snapshot ?: 'Karyawan sudah dihapus',
                        'department' => $attendance->department_snapshot ?: 'Data tidak tersedia', 'department_id' => null,
                        'schedule' => $attendance->workSchedule?->name ?: 'Jadwal tidak tersedia',
                        'status' => $attendance->is_late ? 'late' : 'present',
                        'check_in_at' => $attendance->check_in_at?->format('H:i'),
                        'check_out_at' => $attendance->check_out_at?->format('H:i'),
                        'late_minutes' => $attendance->late_minutes ?? 0, 'leave_type' => null, 'leave_type_code' => null,
                    ]);
                });
        }

        return $rows;
    }
}
