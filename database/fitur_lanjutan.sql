-- =====================================================================
-- FITUR LANJUTAN DATABASE: dental_clinic  (ISDB201 - Manajemen Sistem Basis Data)
--
-- Isi   : 5 View, 1 Materialized View (ditiru dengan tabel + procedure),
--         5 Stored Procedure, 4 Trigger, 1 tabel audit_log.
-- Cara  : jalankan SETELAH dental_clinic.sql (atau dental_clinic_hosting.sql).
--         Aman dijalankan berulang kali (idempotent), data tidak terhapus.
-- phpMyAdmin: pilih database dulu, lalu tab Import (DELIMITER didukung).
-- =====================================================================

-- ---------------------------------------------------------------------
-- A. TABEL PENDUKUNG
-- ---------------------------------------------------------------------

-- Catatan perubahan data (diisi otomatis oleh TRIGGER)
CREATE TABLE IF NOT EXISTS audit_log (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    table_name  VARCHAR(50)  NOT NULL,
    record_id   INT UNSIGNED NOT NULL,
    action      VARCHAR(30)  NOT NULL,
    old_value   VARCHAR(100) NULL,
    new_value   VARCHAR(100) NULL,
    changed_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_audit_table (table_name, record_id)
) ENGINE=InnoDB;

-- "Materialized view": hasil agregasi disimpan fisik di tabel ini,
-- diperbarui hanya saat sp_refresh_mv_ringkasan() dipanggil.
CREATE TABLE IF NOT EXISTS mv_ringkasan_bulanan (
    periode       CHAR(7) NOT NULL PRIMARY KEY,      -- format YYYY-MM
    total_janji   INT NOT NULL DEFAULT 0,
    selesai       INT NOT NULL DEFAULT 0,
    batal         INT NOT NULL DEFAULT 0,
    pendapatan    DECIMAL(14,2) NOT NULL DEFAULT 0,
    refreshed_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- B. VIEW  (query gabungan yang dipakai berulang oleh aplikasi)
-- ---------------------------------------------------------------------

-- 1. Janji temu lengkap (pasien + dokter + layanan + status tagihan)
CREATE OR REPLACE VIEW v_janji_temu AS
SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.complaint,
       a.patient_id, up.name AS patient_name, p.medical_no, p.user_id AS patient_user_id,
       a.doctor_id,  ud.name AS doctor_name,
       a.service_id, s.name  AS service_name, s.price AS service_price,
       pay.id AS payment_id, pay.status AS payment_status, pay.amount AS payment_amount
FROM appointments a
JOIN patients p  ON p.id  = a.patient_id
JOIN users up    ON up.id = p.user_id
JOIN doctors d   ON d.id  = a.doctor_id
JOIN users ud    ON ud.id = d.user_id
JOIN services s  ON s.id  = a.service_id
LEFT JOIN payments pay ON pay.appointment_id = a.id;

-- 2. Tagihan / invoice lengkap
CREATE OR REPLACE VIEW v_tagihan AS
SELECT pay.id, pay.invoice_number, pay.amount, pay.method, pay.status, pay.paid_at, pay.created_at,
       a.id AS appointment_id, a.appointment_date, a.appointment_time,
       s.name AS service_name,
       up.name AS patient_name, p.medical_no, p.user_id AS patient_user_id,
       ud.name AS doctor_name
FROM payments pay
JOIN appointments a ON a.id = pay.appointment_id
JOIN services s     ON s.id = a.service_id
JOIN patients p     ON p.id = a.patient_id
JOIN users up       ON up.id = p.user_id
JOIN doctors d      ON d.id = a.doctor_id
JOIN users ud       ON ud.id = d.user_id;

-- 3. Riwayat rekam medis beserta tagihannya
CREATE OR REPLACE VIEW v_riwayat_medis AS
SELECT mr.id, mr.appointment_id, a.appointment_date,
       a.patient_id, p.user_id AS patient_user_id, up.name AS patient_name, p.medical_no,
       mr.doctor_id, ud.name AS doctor_name, s.name AS service_name,
       mr.complaint, mr.diagnosis, mr.treatment, mr.tooth_number, mr.prescription, mr.notes,
       pay.id AS payment_id, pay.invoice_number, pay.amount, pay.status AS payment_status
FROM medical_records mr
JOIN appointments a ON a.id = mr.appointment_id
JOIN patients p     ON p.id = a.patient_id
JOIN users up       ON up.id = p.user_id
JOIN doctors d      ON d.id = mr.doctor_id
JOIN users ud       ON ud.id = d.user_id
JOIN services s     ON s.id = a.service_id
LEFT JOIN payments pay ON pay.appointment_id = a.id;

-- 4. Jadwal praktik dokter
CREATE OR REPLACE VIEW v_jadwal_dokter AS
SELECT sc.id, sc.doctor_id, u.name AS doctor_name, d.specialization, d.is_active,
       sc.day_of_week, sc.start_time, sc.end_time
FROM schedules sc
JOIN doctors d ON d.id = sc.doctor_id
JOIN users u   ON u.id = d.user_id;

-- 5. Statistik ringkas untuk dashboard admin (satu baris)
CREATE OR REPLACE VIEW v_statistik_dashboard AS
SELECT
  (SELECT COUNT(*) FROM patients)                                                   AS total_pasien,
  (SELECT COUNT(*) FROM doctors WHERE is_active = 1)                                AS total_dokter,
  (SELECT COUNT(*) FROM appointments WHERE appointment_date = CURDATE() AND status <> 'cancelled') AS janji_hari_ini,
  (SELECT COUNT(*) FROM appointments WHERE status = 'pending')                      AS janji_pending,
  (SELECT COALESCE(SUM(amount), 0) FROM payments
     WHERE status = 'lunas' AND DATE_FORMAT(paid_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')) AS pendapatan_bulan_ini,
  (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'belum_bayar')      AS tagihan_belum_bayar;

-- ---------------------------------------------------------------------
-- C. STORED PROCEDURE
-- ---------------------------------------------------------------------
DELIMITER //

DROP PROCEDURE IF EXISTS sp_simpan_rekam_medis//
-- Menyimpan rekam medis dalam satu transaksi. Jika belum ada: INSERT lalu status
-- janji menjadi 'completed' (TRIGGER membuat invoice). Jika sudah ada: UPDATE.
CREATE PROCEDURE sp_simpan_rekam_medis(
    IN p_appointment_id INT UNSIGNED, IN p_doctor_id INT UNSIGNED,
    IN p_complaint TEXT, IN p_diagnosis TEXT, IN p_treatment TEXT,
    IN p_tooth VARCHAR(50), IN p_prescription TEXT, IN p_notes TEXT)
BEGIN
    DECLARE v_patient INT UNSIGNED DEFAULT NULL;
    DECLARE v_status  VARCHAR(20)  DEFAULT NULL;
    DECLARE v_record  INT UNSIGNED DEFAULT NULL;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;
    SELECT patient_id, status INTO v_patient, v_status
      FROM appointments WHERE id = p_appointment_id AND doctor_id = p_doctor_id FOR UPDATE;
    IF v_patient IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Janji temu tidak ditemukan untuk dokter ini.';
    END IF;
    IF v_status NOT IN ('confirmed', 'completed') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Janji temu belum dikonfirmasi admin.';
    END IF;
    IF TRIM(IFNULL(p_diagnosis, '')) = '' OR TRIM(IFNULL(p_treatment, '')) = '' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Diagnosis dan tindakan wajib diisi.';
    END IF;

    SELECT id INTO v_record FROM medical_records WHERE appointment_id = p_appointment_id;
    IF v_record IS NULL THEN
        INSERT INTO medical_records (appointment_id, patient_id, doctor_id, complaint, diagnosis, treatment, tooth_number, prescription, notes)
        VALUES (p_appointment_id, v_patient, p_doctor_id, NULLIF(p_complaint, ''), p_diagnosis, p_treatment,
                NULLIF(p_tooth, ''), NULLIF(p_prescription, ''), NULLIF(p_notes, ''));
        UPDATE appointments SET status = 'completed' WHERE id = p_appointment_id;
    ELSE
        UPDATE medical_records
           SET complaint = NULLIF(p_complaint, ''), diagnosis = p_diagnosis, treatment = p_treatment,
               tooth_number = NULLIF(p_tooth, ''), prescription = NULLIF(p_prescription, ''), notes = NULLIF(p_notes, '')
         WHERE id = v_record;
    END IF;
    COMMIT;
END//

DROP PROCEDURE IF EXISTS sp_catat_pembayaran//
-- Menandai invoice lunas dengan validasi metode dan status.
CREATE PROCEDURE sp_catat_pembayaran(IN p_payment_id INT UNSIGNED, IN p_method VARCHAR(10))
BEGIN
    DECLARE v_status VARCHAR(20) DEFAULT NULL;
    IF p_method NOT IN ('tunai', 'transfer', 'qris') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Metode pembayaran tidak valid.';
    END IF;
    SELECT status INTO v_status FROM payments WHERE id = p_payment_id;
    IF v_status IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan tidak ditemukan.';
    END IF;
    IF v_status = 'lunas' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tagihan ini sudah lunas.';
    END IF;
    UPDATE payments SET status = 'lunas', method = p_method, paid_at = NOW() WHERE id = p_payment_id;
END//

DROP PROCEDURE IF EXISTS sp_refresh_mv_ringkasan//
-- Membangun ulang "materialized view" ringkasan bulanan.
CREATE PROCEDURE sp_refresh_mv_ringkasan()
BEGIN
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;
    START TRANSACTION;
    DELETE FROM mv_ringkasan_bulanan;
    INSERT INTO mv_ringkasan_bulanan (periode, total_janji, selesai, batal, pendapatan, refreshed_at)
    SELECT DATE_FORMAT(a.appointment_date, '%Y-%m'),
           COUNT(*),
           SUM(a.status = 'completed'),
           SUM(a.status = 'cancelled'),
           COALESCE(SUM(CASE WHEN pay.status = 'lunas' THEN pay.amount END), 0),
           NOW()
    FROM appointments a
    LEFT JOIN payments pay ON pay.appointment_id = a.id
    GROUP BY DATE_FORMAT(a.appointment_date, '%Y-%m');
    COMMIT;
END//

DROP PROCEDURE IF EXISTS sp_laporan_periode//
-- Laporan janji temu dan pendapatan per hari atau per bulan.
CREATE PROCEDURE sp_laporan_periode(IN p_from DATE, IN p_to DATE, IN p_mode VARCHAR(10))
BEGIN
    IF p_mode = 'bulanan' THEN
        SELECT DATE_FORMAT(a.appointment_date, '%Y-%m') AS periode, COUNT(*) AS total,
               SUM(a.status = 'completed') AS selesai, SUM(a.status = 'cancelled') AS batal,
               COALESCE(SUM(CASE WHEN pay.status = 'lunas' THEN pay.amount END), 0) AS pendapatan
        FROM appointments a LEFT JOIN payments pay ON pay.appointment_id = a.id
        WHERE a.appointment_date BETWEEN p_from AND p_to
        GROUP BY DATE_FORMAT(a.appointment_date, '%Y-%m') ORDER BY periode;
    ELSE
        SELECT DATE_FORMAT(a.appointment_date, '%Y-%m-%d') AS periode, COUNT(*) AS total,
               SUM(a.status = 'completed') AS selesai, SUM(a.status = 'cancelled') AS batal,
               COALESCE(SUM(CASE WHEN pay.status = 'lunas' THEN pay.amount END), 0) AS pendapatan
        FROM appointments a LEFT JOIN payments pay ON pay.appointment_id = a.id
        WHERE a.appointment_date BETWEEN p_from AND p_to
        GROUP BY DATE_FORMAT(a.appointment_date, '%Y-%m-%d') ORDER BY periode;
    END IF;
END//

DROP PROCEDURE IF EXISTS sp_jadwal_kosong//
-- Jumlah janji aktif per dokter pada satu tanggal (bahan info kapasitas).
CREATE PROCEDURE sp_jadwal_kosong(IN p_date DATE)
BEGIN
    SELECT d.id AS doctor_id, u.name AS doctor_name, COUNT(a.id) AS janji_aktif
    FROM doctors d
    JOIN users u ON u.id = d.user_id
    LEFT JOIN appointments a ON a.doctor_id = d.id AND a.appointment_date = p_date AND a.status <> 'cancelled'
    WHERE d.is_active = 1
    GROUP BY d.id, u.name
    ORDER BY u.name;
END//

-- ---------------------------------------------------------------------
-- D. TRIGGER
-- ---------------------------------------------------------------------

DROP TRIGGER IF EXISTS trg_appointments_bi//
-- Validasi di level database: tanggal tidak boleh lampau, dokter harus aktif.
CREATE TRIGGER trg_appointments_bi BEFORE INSERT ON appointments
FOR EACH ROW
BEGIN
    IF NEW.appointment_date < CURDATE() THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Tanggal janji temu tidak boleh di masa lalu.';
    END IF;
    IF (SELECT is_active FROM doctors WHERE id = NEW.doctor_id) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Dokter yang dipilih sedang tidak aktif.';
    END IF;
END//

DROP TRIGGER IF EXISTS trg_appointments_au//
-- Setiap perubahan status dicatat ke audit_log; saat menjadi 'completed'
-- invoice dibuat otomatis sesuai harga layanan.
CREATE TRIGGER trg_appointments_au AFTER UPDATE ON appointments
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO audit_log (table_name, record_id, action, old_value, new_value)
        VALUES ('appointments', NEW.id, 'STATUS', OLD.status, NEW.status);

        IF NEW.status = 'completed' THEN
            INSERT IGNORE INTO payments (appointment_id, invoice_number, amount)
            SELECT NEW.id, CONCAT('INV-', DATE_FORMAT(NOW(), '%Y%m%d'), '-', LPAD(NEW.id, 4, '0')), s.price
            FROM services s WHERE s.id = NEW.service_id;
        END IF;
    END IF;
END//

DROP TRIGGER IF EXISTS trg_payments_bu//
-- Melindungi pembayaran lunas dan mengisi paid_at otomatis.
CREATE TRIGGER trg_payments_bu BEFORE UPDATE ON payments
FOR EACH ROW
BEGIN
    IF OLD.status = 'lunas' AND (NEW.status <> 'lunas' OR NEW.amount <> OLD.amount) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Pembayaran yang sudah lunas tidak dapat diubah.';
    END IF;
    IF NEW.status = 'lunas' AND OLD.status <> 'lunas' AND NEW.paid_at IS NULL THEN
        SET NEW.paid_at = NOW();
    END IF;
END//

DROP TRIGGER IF EXISTS trg_payments_au//
-- Mencatat perubahan status pembayaran ke audit_log.
CREATE TRIGGER trg_payments_au AFTER UPDATE ON payments
FOR EACH ROW
BEGIN
    IF NEW.status <> OLD.status THEN
        INSERT INTO audit_log (table_name, record_id, action, old_value, new_value)
        VALUES ('payments', NEW.id, 'STATUS', OLD.status, NEW.status);
    END IF;
END//

DELIMITER ;

-- ---------------------------------------------------------------------
-- E. ISI AWAL MATERIALIZED VIEW
-- ---------------------------------------------------------------------
CALL sp_refresh_mv_ringkasan();

-- ---------------------------------------------------------------------
-- F. OPSIONAL: penjadwalan refresh otomatis (butuh hak EVENT dan
--    event_scheduler=ON; umumnya hanya tersedia di XAMPP/Laragon lokal).
--    Hapus tanda komentar jika ingin dipakai.
-- ---------------------------------------------------------------------
-- SET GLOBAL event_scheduler = ON;
-- CREATE EVENT IF NOT EXISTS ev_refresh_mv_ringkasan
--   ON SCHEDULE EVERY 1 DAY STARTS (CURRENT_DATE + INTERVAL 1 DAY)
--   DO CALL sp_refresh_mv_ringkasan();
