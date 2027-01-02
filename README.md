# Dental Clinic Web

Sistem informasi klinik gigi: halaman publik, panel pasien, panel dokter, dan panel admin.
Teknologi: HTML, CSS, JavaScript (vanilla), PHP native (PDO), MySQL/MariaDB.

## Instalasi (XAMPP / Laragon)

1. Salin folder project ke `htdocs` (XAMPP) atau `www` (Laragon), misalnya `htdocs/Dental-Clinic-Web`.
2. Nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > tab **Import**, lalu import **berurutan**:
   1. `database/dental_clinic.sql` (tabel + data dummy; menghapus dan membuat ulang database `dental_clinic`)
   2. `database/fitur_lanjutan.sql` (view, materialized view, stored procedure, trigger; **wajib**, aplikasi memakainya)
   3. `database/user_management.sql` (opsional, hanya lokal: membuat user database berhak akses terbatas)
4. Buka `config/database.php`, sesuaikan `DB_USER`, `DB_PASS`, dan `BASE_URL`
   (isi `'/Dental-Clinic-Web'` jika URL-nya `http://localhost/Dental-Clinic-Web`).
5. Buka `http://localhost/Dental-Clinic-Web/`.

Kebutuhan: PHP 7.4 atau lebih baru, ekstensi `pdo_mysql` dan `fileinfo` (aktif secara bawaan di XAMPP).

## Akun demo (password semua: `password123`)

| Role   | Email                    |
|--------|--------------------------|
| Admin  | admin@dentalclinic.test  |
| Dokter | rina@dentalclinic.test   |
| Dokter | budi@dentalclinic.test   |
| Pasien | sari@mail.test           |
| Pasien | andi@mail.test           |

## Struktur folder

```
config/         koneksi database
includes/       auth, fungsi bantu, header, footer
pasien/         panel pasien (booking, janji temu, riwayat, profil)
dokter-panel/   panel dokter (jadwal, pasien, rekam medis)
admin/          panel admin (CRUD pasien, dokter, layanan, jadwal, konten, pembayaran, laporan)
api/            endpoint AJAX (cek-slot.php)
database/       dental_clinic.sql
assets/         css, js, img (unggahan foto masuk ke img/gallery dan img/doctors)
```

## Fitur database (ISDB201)

| Komponen | Isi | Dipakai oleh aplikasi di |
|---|---|---|
| View (5) | `v_janji_temu`, `v_tagihan`, `v_riwayat_medis`, `v_jadwal_dokter`, `v_statistik_dashboard` | dashboard admin, janji temu admin, pembayaran, kwitansi, riwayat pasien, halaman dokter, jadwal admin |
| Materialized view | tabel `mv_ringkasan_bulanan` + `sp_refresh_mv_ringkasan()` | halaman Laporan (tombol Perbarui ringkasan) |
| Stored procedure (5) | `sp_simpan_rekam_medis`, `sp_catat_pembayaran`, `sp_refresh_mv_ringkasan`, `sp_laporan_periode`, `sp_jadwal_kosong` | form rekam medis, pembayaran, laporan |
| Trigger (4) | validasi booking, invoice otomatis + audit status janji, proteksi pembayaran lunas, audit pembayaran | berjalan otomatis; hasil audit di menu **Log** |
| User management | 5 user database dengan hak akses berbeda (`user_management.sql`) | aplikasi dapat memakai `dental_app` |

Untuk memakai akun `dental_app` (bukan root), ubah `DB_USER` menjadi `'dental_app'` dan `DB_PASS` menjadi `'App#Klinik2027'` di `config/database.php`.
Panduan presentasi dan perintah demo ada di `docs/PANDUAN_UAS.md`.

## Alur utama

1. Pasien daftar, login, booking (pilih layanan, dokter, tanggal, lalu jam kosong). Status: `pending`.
2. Admin mengonfirmasi janji temu. Status: `confirmed`.
3. Pada hari janji, dokter mengisi rekam medis. Status: `completed`, invoice dibuat otomatis.
4. Admin mencatat pembayaran (tunai/transfer/QRIS) dan kwitansi bisa dicetak.
5. Admin melihat laporan harian/bulanan.

## Keamanan yang diterapkan

- Password di-hash (`password_hash`), seluruh query memakai prepared statement PDO.
- Token CSRF di semua form POST, `session_regenerate_id` saat login.
- Output di-escape (`e()`), proteksi halaman per role, validasi di client dan server.
- Double booking dicegah di level database (UNIQUE + trigger) dan di PHP.
- Unggahan gambar divalidasi tipe MIME-nya dan dinamai acak; folder upload tidak menjalankan PHP.

## Catatan untuk tim

- Gunakan satu branch per issue, buka Pull Request, dan tulis `Closes #nomor` di deskripsinya.
- Jangan commit isi `assets/img/gallery/` dan `assets/img/doctors/` (sudah ada di `.gitignore`).
