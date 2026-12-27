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
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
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
        $sheet->setTitle('Matriks');
        $this->buildMonthlyMatrix($sheet, $rows, $start, $end);

        $detailSheet = $spreadsheet->createSheet();
        $detailSheet->setTitle('Detail Kehadiran');
        $detailSheet->fromArray(['Tanggal', 'ID Karyawan', 'Nama', 'Lokasi Kerja', 'Jadwal', 'Masuk', 'Pulang', 'Status', 'Terlambat (menit)'], null, 'A1');
        foreach ($rows->values() as $index => $row) {
            $detailSheet->fromArray([$row['date'], $row['employee_code'], $row['name'], $row['department'],
                $row['schedule'], $row['check_in_at'], $row['check_out_at'], __('status.'.$row['status']), $row['late_minutes']],
                null, 'A'.($index + 2));
        }
        $detailSheet->getStyle('A1:I1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $detailSheet->getStyle('A1:I1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('203050');
        foreach (range('A', 'I') as $column) { $detailSheet->getColumnDimension($column)->setAutoSize(true); }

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

    private function buildMonthlyMatrix($sheet, Collection $rows, CarbonImmutable $start, CarbonImmutable $end): void
    {
        if ($start->startOfMonth()->lessThan($end->startOfMonth())) {
            $row = 1;
            for ($month = $start->startOfMonth(); $month->lessThanOrEqualTo($end); $month = $month->addMonth()) {
                $monthStart = $month->greaterThan($start) ? $month : $start;
                $monthEnd = $month->endOfMonth()->lessThan($end) ? $month->endOfMonth() : $end;
                $monthRows = $rows->filter(fn (array $item) => $item['date'] >= $monthStart->toDateString()
                    && $item['date'] <= $monthEnd->toDateString())->values();
                $this->buildMatrixBlock($sheet, $monthRows, $monthStart, $monthEnd, $row);
                $row += $monthRows->groupBy(fn (array $item) => $item['employee_id'] ?? $item['employee_code'].'|'.$item['name'])->count() + 5;
            }
            return;
        }

        $this->buildMatrixBlock($sheet, $rows, $start, $end, 1);
    }

    private function buildMatrixBlock($sheet, Collection $rows, CarbonImmutable $start, CarbonImmutable $end, int $startRow): void
    {
        $days = [];
        for ($date = $start->startOfDay(); $date->lessThanOrEqualTo($end); $date = $date->addDay()) {
            $days[] = $date;
        }

        $firstDayColumn = 3;
        $lastDayColumn = $firstDayColumn + count($days) - 1;
        $firstTotalColumn = $lastDayColumn + 1;
        $lastColumn = $firstTotalColumn + 4;
        $firstDayLetter = Coordinate::stringFromColumnIndex($firstDayColumn);
        $lastDayLetter = Coordinate::stringFromColumnIndex($lastDayColumn);
        $firstTotalLetter = Coordinate::stringFromColumnIndex($firstTotalColumn);
        $lastLetter = Coordinate::stringFromColumnIndex($lastColumn);
        $monthTitle = count($days) <= 31 && $start->isSameMonth($end)
            ? 'BULAN: '.mb_strtoupper($start->locale('id')->translatedFormat('F Y'))
            : 'REKAP KEHADIRAN: '.$start->format('d/m/Y').' - '.$end->format('d/m/Y');

        $titleRow = $startRow;
        $groupHeaderRow = $startRow + 1;
        $dateHeaderRow = $startRow + 2;
        $dataStartRow = $startRow + 3;
        $sheet->mergeCells("A{$titleRow}:{$lastLetter}{$titleRow}");
        $sheet->setCellValue("A{$titleRow}", $monthTitle);
        $sheet->mergeCells("A{$groupHeaderRow}:A{$dateHeaderRow}");
        $sheet->mergeCells("B{$groupHeaderRow}:B{$dateHeaderRow}");
        $sheet->setCellValue("A{$groupHeaderRow}", 'NO');
        $sheet->setCellValue("B{$groupHeaderRow}", 'NAMA');
        $sheet->mergeCells("{$firstDayLetter}{$groupHeaderRow}:{$lastDayLetter}{$groupHeaderRow}");
        $sheet->setCellValue("{$firstDayLetter}{$groupHeaderRow}", mb_strtoupper($start->locale('id')->translatedFormat('F')));
        $sheet->mergeCells("{$firstTotalLetter}{$groupHeaderRow}:{$lastLetter}{$groupHeaderRow}");
        $sheet->setCellValue("{$firstTotalLetter}{$groupHeaderRow}", 'JUMLAH');

        foreach ($days as $index => $date) {
            $column = Coordinate::stringFromColumnIndex($firstDayColumn + $index);
            $sheet->setCellValue("{$column}{$dateHeaderRow}", $date->day);
        }
        foreach (['H', 'S', 'I', 'A', 'C'] as $index => $code) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($firstTotalColumn + $index).$dateHeaderRow, $code);
        }

        $daily = $rows->keyBy(fn (array $row) => ($row['employee_id'] ?? $row['employee_code'].'|'.$row['name']).'|'.$row['date']);
        $employees = $rows->groupBy(fn (array $row) => $row['employee_id'] ?? $row['employee_code'].'|'.$row['name']);
        foreach ($employees as $employeeRows) {
            $employeeRows->sortBy('date');
        }
        $employees = $employees->sortBy(fn (Collection $items) => $items->first()['employee_code'])->values();

        foreach ($employees as $employeeIndex => $employeeRows) {
            $first = $employeeRows->first();
            $excelRow = $employeeIndex + $dataStartRow;
            $employeeKey = $first['employee_id'] ?? $first['employee_code'].'|'.$first['name'];
            $sheet->setCellValue("A{$excelRow}", $employeeIndex + 1);
            $sheet->setCellValue("B{$excelRow}", $first['name']);
            $counts = ['H' => 0, 'S' => 0, 'I' => 0, 'A' => 0, 'C' => 0];
            foreach ($days as $dayIndex => $date) {
                $column = Coordinate::stringFromColumnIndex($firstDayColumn + $dayIndex);
                $row = $daily->get($employeeKey.'|'.$date->toDateString());
                $code = $row ? $this->attendanceCode($row) : '';
                if ($code !== '') {
                    $sheet->setCellValue("{$column}{$excelRow}", $code);
                    $counts[$code === 'HL' ? 'H' : $code]++;
                    $color = match ($code) {
                        'S' => 'FFF200',
                        'I' => 'A9D5F2',
                        'A' => 'F21B1B',
                        'C' => 'B9D99B',
                        'HL' => 'F4B183',
                        default => null,
                    };
                    if ($color !== null) {
                        $sheet->getStyle("{$column}{$excelRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
                        if ($code === 'A') {
                            $sheet->getStyle("{$column}{$excelRow}")->getFont()->getColor()->setRGB('FFFFFF');
                        }
                    }
                }
            }
            foreach (array_keys($counts) as $countIndex => $code) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($firstTotalColumn + $countIndex).$excelRow, $counts[$code]);
            }
        }

        $lastDataRow = max($dateHeaderRow, $employees->count() + $dataStartRow - 1);
        $sheet->getStyle("A{$titleRow}:{$lastLetter}{$lastDataRow}")->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);
        $sheet->getStyle("A{$groupHeaderRow}:{$lastLetter}{$dateHeaderRow}")->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("A{$titleRow}:{$lastLetter}{$titleRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FFFFFF');
        $font = $sheet->getStyle("A{$titleRow}:{$lastLetter}{$titleRow}")->getFont();
        $font->getColor()->setRGB('172b4d');
        $font->setBold(true);
        $font->setSize(14);
        $sheet->getStyle("A{$groupHeaderRow}:{$lastDayLetter}{$groupHeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('08A9E6');
        $sheet->getStyle("A{$dateHeaderRow}:B{$dateHeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('08A9E6');
        $sheet->getStyle("{$firstDayLetter}{$dateHeaderRow}:{$lastDayLetter}{$dateHeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('59636E');
        $sheet->getStyle("{$firstDayLetter}{$dateHeaderRow}:{$lastDayLetter}{$dateHeaderRow}")->getFont()->getColor()->setRGB('FFFFFF');
        $sheet->getStyle("{$firstTotalLetter}{$groupHeaderRow}:{$lastLetter}{$dateHeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('082C69');
        $sheet->getStyle("A{$titleRow}:{$lastLetter}{$lastDataRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('777777');
        $sheet->getStyle("A{$groupHeaderRow}:{$lastLetter}{$dateHeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$firstDayLetter}{$dataStartRow}:{$lastDayLetter}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("{$firstTotalLetter}{$dateHeaderRow}:{$lastLetter}{$lastDataRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getColumnDimension('A')->setWidth(7);
        $sheet->getColumnDimension('B')->setWidth(32);
        for ($index = 0; $index < count($days); $index++) {
            $column = Coordinate::stringFromColumnIndex($firstDayColumn + $index);
            $sheet->getColumnDimension($column)->setWidth(4.5);
            if ($days[$index]->isSunday()) {
                $sheet->getStyle("{$column}{$dateHeaderRow}:{$column}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('C00000');
                $sheet->getStyle("{$column}{$dateHeaderRow}:{$column}{$lastDataRow}")->getFont()->getColor()->setRGB('FFFFFF');
            }
        }
        foreach (['H' => '164F9C', 'S' => 'FFF200', 'I' => 'A9D5F2', 'A' => 'F21B1B', 'C' => 'B9D99B'] as $code => $color) {
            $column = Coordinate::stringFromColumnIndex($firstTotalColumn + array_search($code, ['H', 'S', 'I', 'A', 'C'], true));
            $sheet->getStyle("{$column}{$dataStartRow}:{$column}{$lastDataRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(match ($code) {
                'H' => 'FFFFFF', 'S' => 'FFF2CC', 'I' => 'BDD7EE', 'A' => 'E6B8E8', 'C' => 'C6E0B4',
            });
        }
        if ($startRow === 1) {
            $sheet->freezePane('C4');
        }
    }

    private function attendanceCode(array $row): string
    {
        return match ($row['status']) {
            'present' => 'H',
            'late' => 'HL',
            'absent' => 'A',
            'leave' => $this->leaveCode($row),
            default => '',
        };
    }

    private function leaveCode(array $row): string
    {
        $type = mb_strtolower((string) ($row['leave_type'] ?? '').' '.($row['leave_type_code'] ?? ''));
        if (str_contains($type, 'sakit') || str_contains($type, 'sick')) {
            return 'S';
        }
        if (str_contains($type, 'cuti') || str_contains($type, 'annual')) {
            return 'C';
        }
        return 'I';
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
