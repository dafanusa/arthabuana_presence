# Deployment ABP ke Hostinger Cloud Startup

Panduan ini menyiapkan Laravel untuk paket Hostinger Cloud. Deployment aktual memerlukan akses hPanel/SSH, domain, database produksi, dan keystore Android perusahaan. Referensi: [panduan Laravel Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/), [Composer di Hostinger](https://www.hostinger.com/support/5792078-how-to-use-composer-at-hostinger/), dan [rilis Android Flutter](https://docs.flutter.dev/deployment/android).

## 1. Siapkan hosting

1. Tambahkan domain/subdomain ABP di hPanel, aktifkan SSL/HTTPS, dan pilih PHP 8.3 atau yang lebih baru. Pastikan ekstensi `pdo_mysql`, `mbstring`, `xml`, `zip`, dan `gd` tersedia.
2. Buat database MySQL dan pengguna khusus ABP. Catat nama database aktual dari hPanel; hosting mungkin menambahkan prefix akun.
3. Aktifkan SSH. Unggah isi folder `backend/` saja ke lokasi aplikasi website. Jangan unggah `.env` development, database lokal, `.tooling`, atau APK.
4. Arahkan document root ke folder `public/` jika konfigurasi website mengizinkan. Jika memakai tata letak Hostinger yang menaruh Laravel di `public_html`, ikuti aturan rewrite resmi Hostinger ke `public/`. Pastikan permintaan ke `/.env`, `/vendor/`, dan `/storage/logs/` ditolak setelah konfigurasi.

## 2. Konfigurasi Laravel melalui SSH

Jalankan dari direktori Laravel di hosting:

```bash
composer install --no-dev --prefer-dist --optimize-autoloader
cp .env.example .env
php artisan key:generate
php artisan migrate --force
php artisan db:seed --class=RoleSeeder --force
php artisan storage:link
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Sebelum migration, isi `.env` produksi dengan nilai nyata:

```dotenv
APP_NAME="Artha Buana Presence"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://abp.example.com
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=NAMA_DATABASE_DARI_HPANEL
DB_USERNAME=USER_DATABASE_DARI_HPANEL
DB_PASSWORD=PASSWORD_DATABASE
SESSION_SECURE_COOKIE=true
LOG_LEVEL=warning
```

Ganti domain dan kredensial contoh. Pertahankan `APP_KEY` setelah dibuat; simpan cadangan secara aman. Pastikan direktori `storage/` dan `bootstrap/cache/` dapat ditulis oleh proses PHP. Jalankan perintah `php artisan abp:bootstrap-admin superadmin email@perusahaan.com` melalui SSH untuk membuat akun pertama dengan password yang dimasukkan interaktif.

## 3. Verifikasi

1. Buka `https://abp.example.com/login` dan masuk sebagai Super Admin.
2. Buat satu departemen, jabatan, lokasi, jadwal, jenis izin, dan akun karyawan nyata.
3. Pastikan `/api/login` hanya menerima akun karyawan dan semua API karyawan membutuhkan token.
4. Jalankan ekspor XLSX dan PDF serta uji lampiran izin.
5. Uji absensi di perangkat Android pada kantor: dalam radius, luar radius, akurasi rendah, jadwal tertutup, check-in duplikat, check-out, dan shift malam bila dipakai.
6. Periksa waktu server Asia/Jakarta, HTTPS, audit log, dan backup MySQL rutin.

Hostinger Cloud mendukung Laravel manual pada web/cloud hosting, tetapi tidak menyediakan akses root untuk worker kustom. ABP memakai queue `sync`, sehingga tidak memerlukan proses worker permanen. Jika kelak memakai job terjadwal, atur Cron Job di hPanel sesuai [petunjuk Hostinger](https://www.hostinger.com/support/6152127-how-to-deploy-laravel-at-hostinger/).

## 4. Aplikasi Android produksi

Konfigurasi keystore release milik perusahaan dan build dengan URL HTTPS sebenarnya:

```powershell
cd C:\laragon\www\arthabuana_presence\mobile_app
..\tools\flutter.cmd build apk --release --dart-define=API_BASE_URL=https://abp.example.com/api
```

Isi `mobile_app/android/key.properties` berdasarkan `key.properties.example` sebelum build. Simpan file kunci dan password di luar repository. Sebarkan APK yang telah ditandatangani melalui kanal internal perusahaan.
