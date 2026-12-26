# Artha Buana Presence (ABP)

Sistem kehadiran PT Artha Buana Primacoal: Laravel 12 + MySQL untuk website Admin/Super Admin dan REST API; Flutter untuk karyawan Android. Kedua aplikasi memakai database yang sama. Logo resmi tersedia tanpa perubahan di `backend/public/images/` dan `mobile_app/assets/branding/`.

## Struktur dan tahapan

| Tahap | Lokasi utama | Status |
| --- | --- | --- |
| 1–3 Setup Laravel, Flutter, MySQL dan migration | `backend/`, `mobile_app/`, `backend/database/migrations/` | Selesai |
| 4–5 Login, Sanctum, pembatasan role | `backend/app/Http/Controllers/Auth/`, `Api/AuthController.php`, `backend/app/Http/Middleware/` | Selesai |
| 6–7 Website Admin dan Super Admin | `backend/app/Http/Controllers/Web/`, `backend/resources/views/` | Selesai |
| 8 REST API | `backend/routes/api.php`, `backend/app/Http/Controllers/Api/` | Selesai |
| 9–12 Flutter, GPS, absensi, izin | `mobile_app/lib/`, `backend/app/Services/` | Implementasi selesai; verifikasi perangkat fisik masih diperlukan |
| 13 Excel dan PDF | `backend/app/Http/Controllers/Web/ReportController.php` | Selesai |
| 14 Pengujian otomatis | `backend/tests/`, `mobile_app/test/` | Lulus; uji lapangan GPS masih diperlukan |
| 15 Hostinger Cloud Startup | `docs/DEPLOYMENT.md` | Panduan disiapkan; memerlukan domain dan akses hosting |

## Menjalankan di Laragon

Pastikan PHP, Composer, MySQL Laragon, dan ekstensi PHP `zip`, `gd`, `mbstring`, `xml`, `pdo_mysql` aktif. Dari PowerShell:

```powershell
cd C:\laragon\www\arthabuana_presence\backend
Copy-Item .env.example .env
composer install
php artisan key:generate
mysql -u root -e "CREATE DATABASE IF NOT EXISTS abp_attendance CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan migrate
php artisan db:seed --class=RoleSeeder
php artisan storage:link
php artisan abp:bootstrap-admin superadmin admin@perusahaan.com
php artisan serve --host=127.0.0.1 --port=8000
```

Sesuaikan `.env` bila password MySQL berbeda. Perintah `abp:bootstrap-admin` meminta password awal melalui terminal. Setelah itu masuk ke `http://127.0.0.1:8000/login`. Super Admin perlu membuat departemen, jabatan, lokasi kantor, jadwal, jenis izin, dan akun karyawan sebelum absensi dapat dipakai. Tidak ada data karyawan contoh.

## Menjalankan Flutter

Flutter SDK lokal disimpan di `.tooling/flutter`. Jika belum ada, unduh Flutter stable sesuai panduan resmi lalu arahkan wrapper `tools/flutter.cmd`. Android SDK dan Java 17 diperlukan.

```powershell
cd C:\laragon\www\arthabuana_presence\mobile_app
..\tools\flutter.cmd pub get
..\tools\flutter.cmd analyze
..\tools\flutter.cmd test
..\tools\flutter.cmd run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
```

`10.0.2.2` adalah alamat komputer host dari Android Emulator. Pada perangkat fisik, jalankan Laravel dengan `php artisan serve --host=0.0.0.0 --port=8000`, gunakan alamat IP LAN komputer, dan pastikan ponsel berada di jaringan yang sama. Contoh: `--dart-define=API_BASE_URL=http://192.168.1.10:8000/api`. HTTP hanya diizinkan dalam build debug; build produksi harus memakai HTTPS.

APK debug dibuat dengan `..\tools\flutter.cmd build apk --debug`; hasilnya di `mobile_app/build/app/outputs/flutter-apk/app-debug.apk`. Release memerlukan keystore milik perusahaan dan URL API HTTPS. Lihat [panduan Android](mobile_app/README.md).

## Aturan utama

Backend menyimpan waktu server zona Asia/Jakarta, menghitung jarak Haversine, memeriksa radius dan akurasi GPS, menolak flag lokasi simulasi, memeriksa jadwal termasuk shift malam, serta membatasi satu check-in/check-out per jadwal. Izin baru dihitung setelah disetujui. Hari libur tidak dihitung alpha. Deteksi lokasi simulasi adalah lapisan tambahan, bukan bukti lokasi yang tidak dapat dipalsukan.

Pengujian backend memakai database `abp_attendance_test` yang terpisah dari database development. Jalankan `php artisan test` dari `backend`. Petunjuk hosting ada di [DEPLOYMENT.md](docs/DEPLOYMENT.md).
