<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LeaveController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['types' => LeaveType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_attachment']),
            'requests' => $request->user()->employee->leaveRequests()->with('leaveType')
                ->latest()->paginate(20)->through(fn ($leave) => $this->format($leave))]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')->where('is_active', true)],
            'starts_on' => ['required', 'date'], 'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $start = \Carbon\CarbonImmutable::parse($data['starts_on']);
        $end = \Carbon\CarbonImmutable::parse($data['ends_on']);
        $maxDays = SystemSetting::maxLeaveDays();
        if ($start->diffInDays($end) + 1 > $maxDays) {
            throw ValidationException::withMessages(['ends_on' => "Satu pengajuan maksimal {$maxDays} hari."]);
        }
        $type = LeaveType::findOrFail($data['leave_type_id']);
        if ($type->requires_attachment && ! $request->hasFile('attachment')) {
            throw ValidationException::withMessages(['attachment' => 'Lampiran wajib untuk jenis izin ini.']);
        }
        $employee = $request->user()->employee;
        $overlap = $employee->leaveRequests()->whereIn('status', ['pending', 'approved'])
            ->whereDate('starts_on', '<=', $data['ends_on'])->whereDate('ends_on', '>=', $data['starts_on'])->exists();
        if ($overlap) {
            throw ValidationException::withMessages(['starts_on' => 'Periode ini sudah memiliki pengajuan izin.']);
        }

        $leave = DB::transaction(function () use ($request, $employee, $data) {
            $leave = LeaveRequest::create([
                'employee_id' => $employee->id, 'leave_type_id' => $data['leave_type_id'],
                'starts_on' => $data['starts_on'], 'ends_on' => $data['ends_on'],
                'reason' => $data['reason'], 'status' => 'pending',
                'attachment_path' => $request->file('attachment')?->store('leave-attachments'),
                'employee_name_snapshot' => $employee->user?->name ?: 'Karyawan sudah dihapus',
                'employee_code_snapshot' => $employee->employee_code ?: '-',
                'department_snapshot' => $employee->department?->name ?: 'Data tidak tersedia',
            ]);
            AuditService::record('leave.request', $leave);
            return $leave;
        });

        return response()->json(['message' => 'Pengajuan izin berhasil dikirim.', 'request' => $this->format($leave->load('leaveType'))], 201);
    }

    public function attachment(Request $request, LeaveRequest $leaveRequest)
    {
        abort_unless($leaveRequest->employee_id === $request->user()->employee->id && $leaveRequest->attachment_path, 404);
        return response()->file(storage_path('app/private/'.$leaveRequest->attachment_path));
    }

    private function format(LeaveRequest $leave): array
    {
        return ['id' => $leave->id, 'type' => $leave->leaveType->name,
            'starts_on' => $leave->starts_on->toDateString(), 'ends_on' => $leave->ends_on->toDateString(),
            'reason' => $leave->reason, 'status' => $leave->status,
            'rejection_reason' => $leave->rejection_reason,
            'cancellation_reason' => $leave->cancellation_reason,
            'has_attachment' => (bool) $leave->attachment_path];
    }
}
