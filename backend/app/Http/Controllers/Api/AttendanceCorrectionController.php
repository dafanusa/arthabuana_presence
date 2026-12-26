<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AttendanceCorrectionRequest;
use App\Models\EmployeeSchedule;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AttendanceCorrectionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(AttendanceCorrectionRequest::where('employee_id', $request->user()->employee->id)
            ->latest()->paginate(20)->through(fn ($item) => $this->format($item)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'work_date' => ['required', 'date_format:Y-m-d'],
            'check_in' => ['nullable', 'date_format:H:i'],
            'check_out' => ['nullable', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        if (empty($data['check_in']) && empty($data['check_out'])) {
            throw ValidationException::withMessages(['check_in' => 'Isi minimal waktu masuk atau waktu pulang.']);
        }

        $employee = $request->user()->employee;
        $schedule = EmployeeSchedule::with(['workSchedule', 'officeLocation'])
            ->where('employee_id', $employee->id)->whereDate('effective_from', '<=', $data['work_date'])
            ->where(fn ($query) => $query->whereNull('effective_until')->orWhereDate('effective_until', '>=', $data['work_date']))
            ->latest('effective_from')->first();
        if (! $schedule) {
            throw ValidationException::withMessages(['work_date' => 'Tidak ada jadwal kerja pada tanggal tersebut.']);
        }

        $record = $employee->attendanceRecords()->whereDate('work_date', $data['work_date'])->latest()->first();
        if (AttendanceCorrectionRequest::where('employee_id', $employee->id)->whereDate('work_date', $data['work_date'])
            ->where('status', 'pending')->exists()) {
            throw ValidationException::withMessages(['work_date' => 'Koreksi untuk tanggal tersebut masih menunggu persetujuan admin.']);
        }

        $requestItem = AttendanceCorrectionRequest::create([
            'employee_id' => $employee->id, 'attendance_record_id' => $record?->id,
            'work_date' => $data['work_date'],
            'requested_check_in_at' => $this->dateTime($data['work_date'], $data['check_in'] ?? null),
            'requested_check_out_at' => $this->dateTime($data['work_date'], $data['check_out'] ?? null),
            'reason' => $data['reason'], 'status' => 'pending',
            'employee_name_snapshot' => $employee->user?->name ?: 'Karyawan sudah dihapus',
            'employee_code_snapshot' => $employee->employee_code ?: '-',
            'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
        ]);

        return response()->json(['message' => 'Koreksi absensi berhasil dikirim ke admin.', 'correction' => $this->format($requestItem)], 201);
    }

    private function dateTime(string $date, ?string $time): ?string
    {
        return $time ? CarbonImmutable::createFromFormat('Y-m-d H:i', $date.' '.$time, 'Asia/Jayapura')->format('Y-m-d H:i:s') : null;
    }

    private function format(AttendanceCorrectionRequest $item): array
    {
        return [
            'id' => $item->id, 'work_date' => $item->work_date->toDateString(),
            'check_in' => $item->requested_check_in_at?->format('H:i'),
            'check_out' => $item->requested_check_out_at?->format('H:i'),
            'reason' => $item->reason, 'status' => $item->status,
            'rejection_reason' => $item->rejection_reason,
        ];
    }
}
