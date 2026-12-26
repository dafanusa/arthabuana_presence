# Aplikasi Android ABP

`lib/main.dart` mengatur splash, login, tema, dan navigasi. `lib/core/` berisi klien Dio dengan token Sanctum di secure storage, formatter, tema, dan pembacaan GPS. `lib/screens/` memuat Beranda, Riwayat, Izin, dan Profil.

```powershell
cd C:\laragon\www\arthabuana_presence\mobile_app
..\tools\flutter.cmd pub get
..\tools\flutter.cmd analyze
..\tools\flutter.cmd test
..\tools\flutter.cmd run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api
..\tools\flutter.cmd build apk --debug
```

Untuk ponsel fisik, ganti API_BASE_URL dengan IP LAN server. Login memakai akun karyawan yang dibuat Super Admin. Aplikasi meminta izin lokasi saat membuka Beranda. Tombol absensi hanya aktif ketika jadwal server terbuka dan hasil GPS berada dalam radius dengan akurasi yang cukup. Server tetap memvalidasi ulang lokasi dan waktu.

## Peta lokasi kerja

Beranda menampilkan lokasi kantor dari jadwal aktif karyawan, atau lokasi penugasan yang masih berlaku bila hari itu tidak ada jadwal. Pintasan **Cek lokasi** menuju kartu lokasi di bagian bawah, dan tombol **Buka petunjuk arah di Google Maps** membuka rute ke koordinat kantor. Tanpa API key Google, pratinjau memakai peta OpenStreetMap dengan atribusi; tombol rute tetap membuka Google Maps.

Untuk menampilkan pratinjau peta Google di dalam aplikasi Android, aktifkan **Maps SDK for Android** dan billing pada proyek Google Cloud, lalu buat API key dengan pembatasan aplikasi Android untuk package `com.arthabuanaprimacoal.abp_mobile` dan SHA-1 sertifikat APK yang digunakan. Tambahkan baris berikut ke `android/local.properties` (file ini diabaikan Git), lalu build ulang APK:

```properties
MAPS_API_KEY=isi_api_key_anda
```

Gunakan SHA-1 debug saat menguji APK debug dan SHA-1 release untuk APK produksi. Jika jadwal aktif tidak memiliki lokasi kantor, atur penugasan lokasi dan jadwal karyawan di Super Admin. Pratinjau OpenStreetMap memerlukan internet dan memakai layanan tile publik; untuk penggunaan produksi skala besar, sediakan penyedia tile sendiri sesuai kebijakan OpenStreetMap.

## Release

Gunakan URL API HTTPS dan keystore perusahaan sendiri. Salin `android/key.properties.example` menjadi `android/key.properties`, lalu isi lokasi dan kredensial keystore milik perusahaan. Kedua file rahasia itu diabaikan Git. Ikuti [panduan penandatanganan Flutter](https://docs.flutter.dev/deployment/android), lalu build:

```powershell
..\tools\flutter.cmd build apk --release --dart-define=API_BASE_URL=https://api.example.com/api
```

Ganti domain contoh dengan domain produksi. Jangan mendistribusikan APK debug sebagai aplikasi produksi.
