<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Employee;
use App\Services\AttendanceReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportController extends Controller
{
    public function index(Request $request, AttendanceReportService $service): View
    {
        [$start, $end, $data] = $this->filters($request);
        $rows = $this->filteredRows($service, $start, $end, $data);
        $summary = $this->summary($rows);
        $page = LengthAwarePaginator::resolveCurrentPage();
        $pagination = new LengthAwarePaginator($rows->forPage($page, 25)->values(), $rows->count(), 25, $page,
            ['path' => $request->url(), 'query' => $request->query()]);

        return view('reports.index', ['rows' => $pagination, 'start' => $start, 'end' => $end,
            'departments' => Department::orderBy('name')->get(),
            'employees' => Employee::withTrashed()->with('user')->orderBy('employee_code')->get(),
            'totals' => $rows->countBy('status'), 'summary' => $summary]);
    }

    public function excel(Request $request, AttendanceReportService $service)
    {
        [$start, $end, $data] = $this->filters($request);
        $rows = $this->filteredRows($service, $start, $end, $data);
        $summary = $this->summary($rows);
        $this->limit($rows);
        $this->audit('report.export.excel', $start, $end);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kehadiran');
        $sheet->fromArray(['Tanggal', 'ID Karyawan', 'Nama', 'Lokasi Kerja', 'Jadwal', 'Masuk', 'Pulang', 'Status', 'Terlambat (menit)'], null, 'A1');
        foreach ($rows->values() as $index => $row) {
            $sheet->fromArray([$row['date'], $row['employee_code'], $row['name'], $row['department'],
                $row['schedule'], $row['check_in_at'], $row['check_out_at'], __('status.'.$row['status']), $row['late_minutes']],
                null, 'A'.($index + 2));
        }
        $sheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('203050');
        foreach (range('A', 'I') as $column) { $sheet->getColumnDimension($column)->setAutoSize(true); }

        $summarySheet = $spreadsheet->createSheet();
        $summarySheet->setTitle('Rekap Karyawan');
        $summarySheet->fromArray(['ID Karyawan', 'Nama', 'Lokasi Kerja', 'Hadir', 'Terlambat', 'Alpa', 'Izin', 'Sakit', 'Belum Absen', 'Total Terjadwal'], null, 'A1');
        foreach ($summary as $index => $item) {
            $summarySheet->fromArray([$item['employee_code'], $item['name'], $item['department'], $item['present'],
                $item['late'], $item['absent'], $item['leave'], $item['sick'], $item['not_arrived'], $item['total']],
                null, 'A'.($index + 2));
        }
        $summarySheet->getStyle('A1:J1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $summarySheet->getStyle('A1:J1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('087F6B');
        foreach (range('A', 'J') as $column) { $summarySheet->getColumnDimension($column)->setAutoSize(true); }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'abp-kehadiran-'.$start->format('Ymd').'-'.$end->format('Ymd').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function pdf(Request $request, AttendanceReportService $service)
    {
        [$start, $end, $data] = $this->filters($request);
        $rows = $this->filteredRows($service, $start, $end, $data);
        $summary = $this->summary($rows);
        $this->limit($rows, 2000);
        $this->audit('report.export.pdf', $start, $end);

        return Pdf::loadView('reports.pdf', compact('rows', 'summary', 'start', 'end'))
            ->setPaper('a4', 'landscape')
            ->download('abp-kehadiran-'.$start->format('Ymd').'-'.$end->format('Ymd').'.pdf');
    }

    private function filters(Request $request): array
    {
        $data = $request->validate([
            'period' => ['nullable', 'in:daily,weekly,monthly,yearly,custom'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'start_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'end_date' => ['required_if:period,custom', 'nullable', 'date_format:Y-m-d'],
            'employee_id' => ['nullable', 'integer', 'exists:employees,id'],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'status' => ['nullable', 'in:present,late,leave,absent,not_arrived'],
        ]);
        $base = CarbonImmutable::parse($data['date'] ?? now('Asia/Jayapura')->toDateString(), 'Asia/Jayapura');
        [$start, $end] = match ($data['period'] ?? 'monthly') {
            'daily' => [$base, $base],
            'weekly' => [$base->startOfWeek(), $base->endOfWeek()],
            'yearly' => [$base->startOfYear(), $base->endOfYear()],
            'custom' => [CarbonImmutable::parse($data['start_date'], 'Asia/Jayapura'), CarbonImmutable::parse($data['end_date'], 'Asia/Jayapura')],
            default => [$base->startOfMonth(), $base->endOfMonth()],
        };
        if ($start->greaterThan($end) || $start->diffInDays($end) > 366) {
            throw ValidationException::withMessages(['end_date' => 'Rentang laporan maksimal 367 hari dan tanggal akhir harus setelah tanggal awal.']);
        }
        return [$start, $end, $data];
    }

    private function filteredRows(AttendanceReportService $service, CarbonImmutable $start, CarbonImmutable $end, array $data): Collection
    {
        $rows = $service->rows($start, $end, $data['employee_id'] ?? null, $data['department_id'] ?? null, true);
        return ! empty($data['status']) ? $rows->where('status', $data['status'])->values() : $rows;
    }

    private function summary(Collection $rows): Collection
    {
        return $rows->groupBy(fn (array $row) => $row['employee_id'] ?? ($row['employee_code'].'|'.$row['name']))
            ->map(function (Collection $items): array {
                $first = $items->first();
                $leaveRows = $items->where('status', 'leave');
                $sick = $leaveRows->filter(function (array $row): bool {
                    $type = mb_strtolower((string) ($row['leave_type'] ?? '').' '.($row['leave_type_code'] ?? ''));
                    return str_contains($type, 'sakit') || str_contains($type, 'sick');
                })->count();

                return [
                    'employee_code' => $first['employee_code'], 'name' => $first['name'], 'department' => $first['department'],
                    'present' => $items->whereIn('status', ['present', 'late'])->count(), 'late' => $items->where('status', 'late')->count(),
                    'absent' => $items->where('status', 'absent')->count(), 'leave' => $leaveRows->count() - $sick,
                    'sick' => $sick, 'not_arrived' => $items->where('status', 'not_arrived')->count(), 'total' => $items->count(),
                ];
            })->values();
    }

    private function limit(Collection $rows, int $max = 20000): void
    {
        if ($rows->count() > $max) {
            throw ValidationException::withMessages(['period' => 'Terlalu banyak baris. Persempit filter laporan.']);
        }
    }

    private function audit(string $action, CarbonImmutable $start, CarbonImmutable $end): void
    {
        AuditLog::create(['actor_user_id' => auth()->id(), 'action' => $action,
            'after_data' => ['start' => $start->toDateString(), 'end' => $end->toDateString()],
            'ip_address' => request()->ip(), 'user_agent' => request()->userAgent()]);
    }
}
