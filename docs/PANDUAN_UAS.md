# Panduan Presentasi UAS ISDB201 - Manajemen Sistem Basis Data

Ujian: Senin, 11 Januari 2027, 13.30-15.30, ruang Technofest (sifat: Open).
Soal 1 (70): rancangan dan implementasi. Soal 2 (30): presentasi.

## 1. Peta rubrik ke proyek

| Rubrik | Bobot | Di mana dalam proyek | Yang ditunjukkan |
|---|---|---|---|
| ERD | 20 | `docs/erd.mmd` (tempel di mermaid.live) | 10 tabel inti + `audit_log` dan `mv_ringkasan_bulanan`, relasi dan FK |
| Use Case Diagram | 10 | daftar di bagian 3 | 3 aktor: pasien, dokter, admin |
| Rancangan + implementasi tiap use case, CRUD | 10 | aplikasi web | tunjukkan halaman tiap use case |
| View + Materialized View | 10 | `fitur_lanjutan.sql` bagian B dan tabel MV | 5 view; MV ditiru dengan tabel + procedure |
| Stored Procedure | 5 | `fitur_lanjutan.sql` bagian C | 5 procedure, 3 dipakai langsung aplikasi |
| Trigger | 5 | `fitur_lanjutan.sql` bagian D | 4 trigger, hasilnya terlihat di menu Log |
| User Management dan Hak Akses | 10 | `user_management.sql` + role aplikasi | 5 user DB, uji penolakan `command denied` |

## 2. Urutan demo yang disarankan

1. **Aplikasi (CRUD + use case):** login pasien, booking; login admin, konfirmasi; login dokter, isi rekam medis; admin, bayar dan cetak kwitansi.
2. **Trigger:** buka menu **Log**. Status janji temu dan pembayaran tercatat otomatis. Jelaskan juga invoice yang muncul sendiri saat rekam medis disimpan.
3. **Stored procedure:** di phpMyAdmin tab SQL jalankan
   `CALL sp_laporan_periode('2026-11-01','2027-01-31','bulanan');`
   dan `CALL sp_jadwal_kosong(CURDATE());`
4. **View:** `SELECT * FROM v_janji_temu;` lalu `SELECT * FROM v_statistik_dashboard;`
5. **Materialized view:** buka Laporan, lihat waktu "terakhir diperbarui", tambah data, klik **Perbarui ringkasan**, angka berubah. Bandingkan dengan view biasa yang selalu terkini.
6. **Penolakan trigger/procedure (tunjukkan error):**
   - `INSERT INTO appointments (patient_id,doctor_id,service_id,appointment_date,appointment_time) VALUES (1,1,1,'2020-01-01','09:00:00');` (tanggal lampau)
   - `UPDATE payments SET status='belum_bayar' WHERE status='lunas' LIMIT 1;` (lunas dilindungi)
   - `CALL sp_catat_pembayaran(1,'kartu');` (metode tidak valid)
7. **User management:** jalankan perintah uji di bagian bawah `user_management.sql`. `dental_dokter` tidak bisa `SELECT * FROM users`, `dental_kasir` tidak bisa menjalankan `sp_simpan_rekam_medis`, dan `dental_app` tidak bisa `DROP TABLE`.

## 3. Use case (untuk digambar di draw.io)

- **Pasien:** registrasi/login, booking janji temu, lihat status janji, batal/reschedule, lihat riwayat dan tagihan, ubah profil.
- **Dokter:** lihat jadwal, lihat daftar pasien, input rekam medis, lihat riwayat rekam medis.
- **Admin:** kelola data master (pasien, dokter, layanan, jadwal), konfirmasi janji temu, kelola pembayaran, cetak kwitansi, lihat laporan, kelola konten website, lihat log aktivitas.

## 4. Pertanyaan yang mungkin muncul (pahami jawabannya)

- **Kenapa materialized view "ditiru"?** MySQL/MariaDB tidak punya `CREATE MATERIALIZED VIEW` (ada di PostgreSQL/Oracle). Solusinya tabel hasil agregasi + procedure refresh, bisa dijadwalkan dengan `EVENT` (ada di bagian F `fitur_lanjutan.sql`, dinonaktifkan secara bawaan).
- **Apa beda view dan materialized view?** View hanya menyimpan query dan selalu menghitung ulang. Materialized view menyimpan hasilnya, cepat dibaca tetapi bisa basi sampai di-refresh.
- **Kenapa invoice dibuat trigger, bukan PHP?** Supaya aturan bisnis konsisten di level database, siapa pun yang mengubah status menjadi `completed` (aplikasi, procedure, atau SQL manual).
- **Kenapa procedure memakai transaksi?** Insert rekam medis, ubah status janji, dan invoice harus sukses bersama atau gagal bersama (ACID). Jika error, `ROLLBACK` lalu `RESIGNAL`.
- **Bagaimana double booking dicegah?** Kolom `active_slot` (generated column) + `UNIQUE (doctor_id, tanggal, jam, active_slot)`. Janji `cancelled` bernilai NULL sehingga slotnya bisa dipakai lagi.
- **Kenapa dokter cukup diberi EXECUTE, tanpa akses tabel?** Procedure dan view berjalan dengan hak pembuatnya (`SQL SECURITY DEFINER`), sehingga akses ke data bisa dibatasi lewat pintu yang terkendali (prinsip least privilege).
- **Kenapa `SET time_zone = '+07:00'` di `includes/auth.php`?** Agar `CURDATE()` dan `NOW()` di view, procedure, dan trigger memakai WIB walau server database berzona UTC.
