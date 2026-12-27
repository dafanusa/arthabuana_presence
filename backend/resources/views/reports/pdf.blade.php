<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body { font-family:DejaVu Sans,sans-serif; font-size:9px; color:#243247; } h1 { color:#203050; font-size:16px; margin-bottom:3px; } p { color:#718096; margin-top:0; } table { width:100%; border-collapse:collapse; margin-top:18px; } th,td { border-bottom:1px solid #e2e8f0; padding:5px; text-align:left; } th { background:#eaf0f7; color:#203050; }
</style></head><body>
<h1>PT Artha Buana Primacoal · Laporan Kehadiran</h1><p>Periode {{ $start->format('d/m/Y') }} – {{ $end->format('d/m/Y') }} · Dicetak {{ now('Asia/Jayapura')->format('d/m/Y H:i') }} WIT</p>
<table><thead><tr><th>Tanggal</th><th>ID Karyawan</th><th>Nama</th><th>Lokasi Kerja</th><th>Jadwal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead><tbody>
@foreach ($rows as $row)<tr><td>{{ $row['date'] }}</td><td>{{ $row['employee_code'] }}</td><td>{{ $row['name'] }}</td><td>{{ $row['department'] }}</td><td>{{ $row['schedule'] }}</td><td>{{ $row['check_in_at'] ?? '—' }}</td><td>{{ $row['check_out_at'] ?? '—' }}</td><td>{{ __('status.'.$row['status']) }}</td></tr>@endforeach
</tbody></table>
<h2 style="margin-top:24px;font-size:13px;page-break-before:always">Rekap per Karyawan</h2>
<table><thead><tr><th>ID Karyawan</th><th>Nama</th><th>Lokasi Kerja</th><th>Hadir</th><th>Terlambat</th><th>Alpa</th><th>Izin</th><th>Sakit</th><th>Belum Absen</th><th>Total Terjadwal</th></tr></thead><tbody>
@foreach ($summary as $item)<tr><td>{{ $item['employee_code'] }}</td><td>{{ $item['name'] }}</td><td>{{ $item['department'] }}</td><td>{{ $item['present'] }}</td><td>{{ $item['late'] }}</td><td>{{ $item['absent'] }}</td><td>{{ $item['leave'] }}</td><td>{{ $item['sick'] }}</td><td>{{ $item['not_arrived'] }}</td><td>{{ $item['total'] }}</td></tr>@endforeach
</tbody></table></body></html>
