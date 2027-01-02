-- =====================================================================
-- USER MANAGEMENT & HAK AKSES DATABASE: dental_clinic
--
-- Jalankan sebagai root di XAMPP/Laragon LOKAL (phpMyAdmin > tab SQL, atau
-- terminal: mysql -u root < user_management.sql). Tidak untuk hosting gratis
-- karena hosting tidak mengizinkan CREATE USER / GRANT.
-- Jalankan SETELAH dental_clinic.sql dan fitur_lanjutan.sql.
--
-- Prinsip: hak akses seminimal mungkin (least privilege). Karena procedure
-- dan view berjalan dengan hak pembuatnya (SQL SECURITY DEFINER), user
-- terbatas cukup diberi EXECUTE / SELECT pada objek itu, tanpa akses tabel.
-- =====================================================================

DROP USER IF EXISTS 'dental_admin'@'localhost';
DROP USER IF EXISTS 'dental_app'@'localhost';
DROP USER IF EXISTS 'dental_dokter'@'localhost';
DROP USER IF EXISTS 'dental_kasir'@'localhost';
DROP USER IF EXISTS 'dental_laporan'@'localhost';

-- 1. Administrator database: kendali penuh atas database dental_clinic saja
CREATE USER 'dental_admin'@'localhost' IDENTIFIED BY 'Admin#Klinik2027';
GRANT ALL PRIVILEGES ON dental_clinic.* TO 'dental_admin'@'localhost';

-- 2. Akun aplikasi web (dipakai config/database.php): baca-tulis data + jalankan
--    procedure, tetapi TIDAK boleh DROP / ALTER / CREATE / GRANT
CREATE USER 'dental_app'@'localhost' IDENTIFIED BY 'App#Klinik2027';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE ON dental_clinic.* TO 'dental_app'@'localhost';

-- 3. Dokter: hanya melihat jadwal, janji temu, riwayat medis, dan menyimpan
--    rekam medis lewat procedure. Tidak bisa membaca tabel users/password.
CREATE USER 'dental_dokter'@'localhost' IDENTIFIED BY 'Dokter#Klinik2027';
GRANT SELECT ON dental_clinic.v_janji_temu    TO 'dental_dokter'@'localhost';
GRANT SELECT ON dental_clinic.v_jadwal_dokter TO 'dental_dokter'@'localhost';
GRANT SELECT ON dental_clinic.v_riwayat_medis TO 'dental_dokter'@'localhost';
GRANT EXECUTE ON PROCEDURE dental_clinic.sp_simpan_rekam_medis TO 'dental_dokter'@'localhost';

-- 4. Kasir / resepsionis: melihat tagihan dan mencatat pembayaran saja
CREATE USER 'dental_kasir'@'localhost' IDENTIFIED BY 'Kasir#Klinik2027';
GRANT SELECT ON dental_clinic.v_tagihan    TO 'dental_kasir'@'localhost';
GRANT SELECT ON dental_clinic.v_janji_temu TO 'dental_kasir'@'localhost';
GRANT EXECUTE ON PROCEDURE dental_clinic.sp_catat_pembayaran TO 'dental_kasir'@'localhost';

-- 5. Pimpinan / laporan: hanya baca ringkasan dan laporan
CREATE USER 'dental_laporan'@'localhost' IDENTIFIED BY 'Laporan#Klinik2027';
GRANT SELECT ON dental_clinic.mv_ringkasan_bulanan   TO 'dental_laporan'@'localhost';
GRANT SELECT ON dental_clinic.v_statistik_dashboard  TO 'dental_laporan'@'localhost';
GRANT EXECUTE ON PROCEDURE dental_clinic.sp_laporan_periode TO 'dental_laporan'@'localhost';

FLUSH PRIVILEGES;

-- ---------------------------------------------------------------------
-- Peragaan (jalankan satu per satu saat presentasi)
-- ---------------------------------------------------------------------
-- Melihat daftar user dan hak aksesnya:
--   SELECT user, host FROM mysql.user WHERE user LIKE 'dental_%';
--   SHOW GRANTS FOR 'dental_dokter'@'localhost';
--   SHOW GRANTS FOR 'dental_kasir'@'localhost';
--
-- Mencabut hak akses (REVOKE) dan menghapus user:
--   REVOKE EXECUTE ON PROCEDURE dental_clinic.sp_catat_pembayaran FROM 'dental_kasir'@'localhost';
--   DROP USER 'dental_laporan'@'localhost';
--
-- Uji penolakan dari terminal (harus muncul "command denied"):
--   mysql -u dental_dokter -p dental_clinic -e "SELECT * FROM users"
--   mysql -u dental_dokter -p dental_clinic -e "DELETE FROM patients"
--   mysql -u dental_kasir  -p dental_clinic -e "CALL sp_simpan_rekam_medis(1,1,'','x','x','','','')"
--   mysql -u dental_laporan -p dental_clinic -e "UPDATE payments SET amount=1"
