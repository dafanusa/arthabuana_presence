<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\EmployeeSchedule;
use App\Models\Notification;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);
        return view('attendance-corrections.index', [
            'requests' => AttendanceCorrectionRequest::with(['employee.user', 'reviewer'])
                ->when($data['status'] ?? null, fn ($query) => $query->where('status', $data['status']))
                ->latest()->paginate(20)->withQueryString(),
        ]);
    }

    public function review(Request $request, AttendanceCorrectionRequest $correction): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($correction, $data, $request): void {
            $item = AttendanceCorrectionRequest::with(['employee', 'attendanceRecord', 'employee.schedules.workSchedule', 'employee.schedules.officeLocation'])
                ->whereKey($correction->id)->lockForUpdate()->firstOrFail();
            if ($item->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => 'Koreksi ini sudah diproses.']);
            }

            if ($data['decision'] === 'approved') {
                $this->applyCorrection($item);
            }
            $item->update([
                'status' => $data['decision'], 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'rejection_reason' => $data['decision'] === 'rejected' ? $data['rejection_reason'] : null,
            ]);
            if ($item->employee?->user_id) {
                Notification::create([
                    'user_id' => $item->employee->user_id, 'type' => 'attendance_correction',
                    'title' => $data['decision'] === 'approved' ? 'Koreksi absensi disetujui' : 'Koreksi absensi ditolak',
                    'body' => $data['decision'] === 'approved'
                        ? 'Koreksi absensi tanggal '.$item->work_date->format('d/m/Y').' telah disetujui.'
                        : 'Koreksi absensi tanggal '.$item->work_date->format('d/m/Y').' ditolak: '.$data['rejection_reason'],
                    'data' => ['attendance_correction_id' => $item->id],
                ]);
            }
            AuditService::record('attendance.correction.'.$data['decision'], $item);
        });

        return back()->with('success', 'Koreksi absensi berhasil diproses.');
    }

    private function applyCorrection(AttendanceCorrectionRequest $item): void
    {
        $schedule = EmployeeSchedule::with(['workSchedule', 'officeLocation'])
            ->where('employee_id', $item->employee_id)->whereDate('effective_from', '<=', $item->work_date)
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $item->work_date))
            ->latest('effective_from')->first();
        $record = $item->attendanceRecord;
        if (! $schedule && ! $record?->workSchedule) {
            throw ValidationException::withMessages(['decision' => 'Jadwal kerja karyawan tidak ditemukan pada tanggal tersebut.']);
        }
        $workSchedule = $schedule?->workSchedule ?: $record->workSchedule;
        $office = $record?->officeLocation ?: $schedule?->officeLocation ?: $workSchedule->officeLocations()->first();
        if (! $office && $workSchedule) {
            $office = $workSchedule->officeLocations()->first();
        }
        if (! $office) {
            throw ValidationException::withMessages(['decision' => 'Lokasi kantor karyawan belum tersedia.']);
        }
        $checkIn = $item->requested_check_in_at ?: $record?->check_in_at;
        $checkOut = $item->requested_check_out_at ?: $record?->check_out_at;
        if (! $checkIn) {
            throw ValidationException::withMessages(['decision' => 'Waktu masuk koreksi belum diisi.']);
        }

        $lateStart = CarbonImmutable::parse($item->work_date->toDateString().' '.$workSchedule->starts_at, 'Asia/Jayapura')
            ->addMinutes($workSchedule->late_tolerance_minutes);
        $lateMinutes = $checkIn->greaterThan($lateStart) ? (int) ceil($lateStart->diffInSeconds($checkIn) / 60) : 0;
        $values = [
            'employee_id' => $item->employee_id, 'employee_schedule_id' => $schedule?->id,
            'work_schedule_id' => $schedule?->work_schedule_id ?: $record?->work_schedule_id, 'office_location_id' => $office->id,
            'work_date' => $item->work_date, 'check_in_at' => $checkIn,
            'check_in_latitude' => $office->latitude, 'check_in_longitude' => $office->longitude,
            'check_in_accuracy_m' => 0, 'check_in_distance_m' => 0,
            'check_out_at' => $checkOut, 'is_late' => $lateMinutes > 0, 'late_minutes' => min($lateMinutes, 65535),
            'employee_name_snapshot' => $item->employee_name_snapshot,
            'employee_code_snapshot' => $item->employee_code_snapshot,
            'department_snapshot' => $item->department_snapshot,
        ];
        if ($record) {
            $record->update($values);
        } else {
            AttendanceRecord::create($values);
        }
    }
}
