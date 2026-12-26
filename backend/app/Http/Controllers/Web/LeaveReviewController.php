<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Notification;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveReviewController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate(['status' => ['nullable', 'in:pending,approved,rejected']]);
        return view('leaves.index', ['requests' => LeaveRequest::with(['employee.user', 'leaveType', 'reviewer'])
            ->when($data['status'] ?? null, fn ($query) => $query->where('status', $data['status']))
            ->latest()->paginate(20)->withQueryString()]);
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
}
