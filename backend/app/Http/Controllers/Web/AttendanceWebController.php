<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\AttendanceReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class AttendanceWebController extends Controller
{
    public function dashboard(Request $request, AttendanceReportService $reports): View
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = isset($data['date']) ? CarbonImmutable::parse($data['date'], 'Asia/Jayapura')
            : CarbonImmutable::now('Asia/Jayapura');
        $rows = $reports->rows($date, $date);
        $trendRows = $reports->rows($date->subDays(6), $date);
        $trend = collect(range(6, 0))->map(function ($offset) use ($date, $trendRows) {
            $day = $date->subDays($offset);
            $items = $trendRows->where('date', $day->toDateString());
            return ['date' => $day, 'scheduled' => $items->count(),
                'present' => $items->whereIn('status', ['present', 'late'])->count()];
        });
        $monthRows = $request->user()->role->code === 'super_admin'
            ? $reports->rows($date->startOfMonth(), $date) : collect();

        return view('dashboard', [
            'date' => $date, 'rows' => $rows->take(10),
            'totalScheduled' => $rows->count(),
            'totalEmployees' => Employee::where('is_active', true)->count(),
            'totalInactiveEmployees' => Employee::where('is_active', false)->count(),
            'employees' => Employee::with(['user', 'department', 'position'])
                ->orderByDesc('is_active')->orderBy('id')->get(),
            'totalAdmins' => User::whereHas('role', fn ($query) => $query->where('code', 'admin'))->where('is_active', true)->count(),
            'counts' => $rows->countBy('status'),
            'departments' => $rows->groupBy('department')->map(fn ($items) => $items->count()),
            'recentAudit' => AuditLog::with('actor')->latest()->limit(5)->get(),
            'trend' => $trend, 'monthCounts' => $monthRows->countBy('status'),
        ]);
    }

    public function attendance(Request $request, AttendanceReportService $reports): View
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', 'in:present,late,leave,absent,not_arrived'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $date = isset($data['date']) ? CarbonImmutable::parse($data['date'], 'Asia/Jayapura')
            : CarbonImmutable::now('Asia/Jayapura');
        $rows = $reports->rows($date, $date, null, $data['department_id'] ?? null);
        if (! empty($data['status'])) { $rows = $rows->where('status', $data['status']); }
        if (! empty($data['q'])) {
            $needle = mb_strtolower($data['q']);
            $rows = $rows->filter(fn ($row) => str_contains(mb_strtolower($row['name'].' '.$row['employee_code']), $needle));
        }

        return view('attendance.index', ['date' => $date, 'rows' => $this->paginate($rows->values(), $request),
            'departments' => Department::orderBy('name')->get()]);
    }

    public function audit(): View
    {
        return view('audit.index', ['logs' => AuditLog::with('actor')->latest()->paginate(20)]);
    }

    private function paginate($rows, Request $request): LengthAwarePaginator
    {
        $page = LengthAwarePaginator::resolveCurrentPage();
        return new LengthAwarePaginator($rows->forPage($page, 20)->values(), $rows->count(), 20, $page,
            ['path' => $request->url(), 'query' => $request->query()]);
    }
}
