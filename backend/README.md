# Backend ABP

Laravel menyediakan website Admin/Super Admin dan API karyawan. Perintah setup lengkap tersedia di [README proyek](../README.md).

## Peta kode

- `routes/web.php`: login, dashboard, kehadiran, CRUD, izin, laporan, audit, pengaturan.
- `routes/api.php`: login token karyawan, dashboard, GPS check-in/out, riwayat, izin, profil.
- `app/Services/AttendanceService.php`: aturan jadwal, shift malam, GPS, Haversine, duplikasi absensi.
- `app/Services/AttendanceReportService.php`: status harian dan alpha dari jadwal, hari libur, izin.
- `app/Http/Middleware/EnsureRole.php`: akses berdasarkan role dan status aktif.
- `app/Http/Controllers/Web/ReportController.php`: XLSX asli dan PDF.
- `app/Services/AuditService.php`: catatan perubahan penting.
- `database/migrations/`: tabel, relasi, indeks, dan pengaturan sistem.
- `resources/views/`: antarmuka Blade dengan Bootstrap lokal dan warna ABP.

## Perintah

```powershell
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan abp:bootstrap-admin superadmin admin@perusahaan.com
php artisan storage:link
php artisan route:list
php artisan test
```

`db:seed` hanya membuat tiga role. Akun pertama dibuat interaktif; tidak ada password bawaan. Konfigurasi izin maksimal hari dapat diubah Super Admin melalui menu Pengaturan. Database dan aturan relasi dijelaskan di [database/README.md](database/README.md).
