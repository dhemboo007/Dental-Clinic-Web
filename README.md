# Dental Clinic Web

Sistem informasi klinik gigi: halaman publik, panel pasien, panel dokter, dan panel admin.
Teknologi: HTML, CSS, JavaScript (vanilla), PHP native (PDO), MySQL/MariaDB.

## Instalasi (XAMPP / Laragon)

1. Salin folder project ke `htdocs` (XAMPP) atau `www` (Laragon), misalnya `htdocs/Dental-Clinic-Web`.
2. Nyalakan **Apache** dan **MySQL**.
3. Buka `http://localhost/phpmyadmin` > tab **Import** > pilih `database/dental_clinic.sql` > **Go**.
   (Perhatian: skrip ini menghapus dan membuat ulang database `dental_clinic`.)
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
- Double booking dicegah di level database (UNIQUE) dan di PHP.
- Unggahan gambar divalidasi tipe MIME-nya dan dinamai acak; folder upload tidak menjalankan PHP.

## Catatan untuk tim

- Gunakan satu branch per issue, buka Pull Request, dan tulis `Closes #nomor` di deskripsinya.
- Jangan commit isi `assets/img/gallery/` dan `assets/img/doctors/` (sudah ada di `.gitignore`).
