<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Models\LeaveType;
use App\Models\SystemSetting;
use App\Services\AuditService;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LeaveReviewController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected,cancelled']]);
        return view('leaves.index', ['requests' => LeaveRequest::with(['employee.user', 'leaveType', 'reviewer'])
            ->when($data['status'] ?? null, fn ($query) => $query->where('status', $data['status']))
            ->latest()->paginate(20)->withQueryString()]);
    }

    public function edit(LeaveRequest $leaveRequest): View
    {
        abort_unless(in_array($leaveRequest->status, ['pending', 'approved'], true), 404);

        return view('leaves.edit', [
            'leave' => $leaveRequest->load(['employee.user', 'leaveType', 'reviewer']),
            'leaveTypes' => LeaveType::where('is_active', true)->orderBy('name')->get(['id', 'name', 'requires_attachment']),
        ]);
    }

    public function review(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'rejection_reason' => ['required_if:decision,rejected', 'nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $data, $request) {
            $leave = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if ($leave->status !== 'pending') {
                throw \Illuminate\Validation\ValidationException::withMessages(['decision' => 'Pengajuan ini sudah diproses.']);
            }
            $before = $leave->getAttributes();
            $leave->update([
                'status' => $data['decision'], 'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(), 'rejection_reason' => $data['decision'] === 'rejected' ? $data['rejection_reason'] : null,
            ]);
            if ($leave->employee?->user_id) {
                Notification::create([
                    'user_id' => $leave->employee->user_id, 'type' => 'leave_review',
                    'title' => $data['decision'] === 'approved' ? 'Izin disetujui' : 'Izin ditolak',
                    'body' => $data['decision'] === 'approved' ? 'Pengajuan izin Anda telah disetujui.'
                        : 'Pengajuan izin Anda ditolak: '.$data['rejection_reason'],
                    'data' => ['leave_request_id' => $leave->id],
                ]);
            }
            AuditService::record('leave.'.$data['decision'], $leave, $before);
        });

        return back()->with('success', 'Keputusan izin berhasil disimpan.');
    }

    public function attachment(LeaveRequest $leaveRequest)
    {
        abort_unless($leaveRequest->attachment_path, 404);
        return response()->file(storage_path('app/private/'.$leaveRequest->attachment_path));
    }

    public function update(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'leave_type_id' => ['required', Rule::exists('leave_types', 'id')],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $days = CarbonImmutable::parse($data['starts_on'])->diffInDays(CarbonImmutable::parse($data['ends_on'])) + 1;
        $maxDays = SystemSetting::maxLeaveDays();
        if ($days > $maxDays) {
            throw ValidationException::withMessages(['ends_on' => "Satu pengajuan maksimal {$maxDays} hari."]);
        }

        DB::transaction(function () use ($leaveRequest, $data) {
            $leave = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if (! in_array($leave->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages(['leave' => 'Hanya pengajuan menunggu atau disetujui yang dapat diedit.']);
            }

            $type = LeaveType::findOrFail($data['leave_type_id']);
            if (! $type->is_active && $type->id !== $leave->leave_type_id) {
                throw ValidationException::withMessages(['leave_type_id' => 'Jenis izin ini sudah tidak aktif.']);
            }
            if ($type->requires_attachment && ! $leave->attachment_path) {
                throw ValidationException::withMessages(['leave_type_id' => 'Jenis izin ini memerlukan lampiran pada pengajuan.']);
            }
            if ($leave->employee_id && LeaveRequest::where('employee_id', $leave->employee_id)
                ->where('id', '!=', $leave->id)->whereIn('status', ['pending', 'approved'])
                ->whereDate('starts_on', '<=', $data['ends_on'])
                ->whereDate('ends_on', '>=', $data['starts_on'])->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'Tanggal ini sudah memiliki pengajuan izin lain.']);
            }

            $before = $leave->getAttributes();
            $leave->update($data);
            AuditService::record('leave.updated', $leave, $before);
            $this->notifyEmployee($leave, 'Pengajuan izin diperbarui', 'Rincian pengajuan izin Anda telah diperbarui oleh admin.');
        });

        return redirect()->route('leaves.index')->with('success', 'Pengajuan izin berhasil diperbarui.');
    }

    public function cancel(Request $request, LeaveRequest $leaveRequest): RedirectResponse
    {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        DB::transaction(function () use ($leaveRequest, $data, $request) {
            $leave = LeaveRequest::whereKey($leaveRequest->id)->lockForUpdate()->firstOrFail();
            if (! in_array($leave->status, ['pending', 'approved'], true)) {
                throw ValidationException::withMessages(['leave' => 'Pengajuan ini tidak dapat dibatalkan.']);
            }

            $before = $leave->getAttributes();
            $leave->update([
                'status' => 'cancelled',
                'cancellation_reason' => $data['cancellation_reason'],
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);
            AuditService::record('leave.cancelled', $leave, $before);
            $this->notifyEmployee($leave, 'Izin dibatalkan', 'Pengajuan izin Anda dibatalkan: '.$data['cancellation_reason']);
        });

        return back()->with('success', 'Pengajuan izin berhasil dibatalkan.');
    }

    private function notifyEmployee(LeaveRequest $leave, string $title, string $body): void
    {
        if (! $leave->employee?->user_id) {
            return;
        }

        Notification::create([
            'user_id' => $leave->employee->user_id,
            'type' => 'leave_review',
            'title' => $title,
            'body' => $body,
            'data' => ['leave_request_id' => $leave->id],
        ]);
    }
}
