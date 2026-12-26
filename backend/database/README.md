# Database ABP

Database development: `abp_attendance` pada MySQL Laragon. Migration ada di folder `migrations/`; jalankan dengan `php artisan migrate` dari folder `backend`.

## Kelompok tabel

- Identitas: `roles`, `users`, `employees`, `departments`, `positions`.
- Lokasi dan waktu: `office_locations`, `work_schedules`, `employee_schedules`, `holidays`.
- Aktivitas: `attendance_records`, `leave_types`, `leave_requests`, `notifications`, `audit_logs`.
- Konfigurasi: `system_settings` (kebijakan maksimal lama pengajuan izin).

Satu `employee_schedule` menetapkan jadwal dan lokasi kantor untuk satu karyawan dalam rentang tanggal efektif. Riwayat penetapan disimpan; perubahan jadwal dibuat sebagai penetapan baru.

`attendance_records.work_date` adalah tanggal mulai shift, termasuk shift yang berakhir pada hari berikutnya. Kolom `*_day_offset` pada `work_schedules` menyatakan selisih hari terhadap `work_date`: `0` untuk hari yang sama dan `1` untuk hari berikutnya. Nilai negatif dapat dipakai bila jendela absensi dibuka pada hari sebelumnya. Waktu absensi disimpan dari server dengan zona aplikasi `Asia/Jakarta`.

Indeks unik `attendance_employee_date_schedule_unique` membatasi satu catatan absensi per karyawan, tanggal kerja, dan jadwal. Check-out berada di baris yang sama dan baru diisi setelah check-in.

Izin dihitung sebagai izin hanya ketika `leave_requests.status` bernilai `approved`. Alpha dihitung dari jadwal efektif, hari kerja, hari libur, izin yang disetujui, dan catatan kehadiran. Alpha dan izin tidak dibuat sebagai check-in palsu pada `attendance_records`.

Validasi rentang tanggal, benturan penetapan jadwal, radius GPS, akurasi, izin, dan aturan jam dilakukan pada layanan backend pada tahap fitur terkait. Migration menyediakan foreign key dan indeks dasar untuk aturan tersebut.
