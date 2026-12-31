-- =====================================================
-- DATABASE: dental_clinic
-- Kompatibel: MySQL 5.7+ / MariaDB 10.2+ (XAMPP / Laragon)
-- Password semua akun dummy: password123
-- =====================================================

DROP DATABASE IF EXISTS dental_clinic;
CREATE DATABASE dental_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dental_clinic;

-- -----------------------------------------------------
-- 1. users : akun login semua role
-- -----------------------------------------------------
CREATE TABLE users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    email       VARCHAR(100) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,
    phone       VARCHAR(20)  NULL,
    role        ENUM('pasien','dokter','admin') NOT NULL DEFAULT 'pasien',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 2. patients : data detail pasien (1 user = 1 pasien)
-- -----------------------------------------------------
CREATE TABLE patients (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id        INT UNSIGNED NOT NULL UNIQUE,
    medical_no     VARCHAR(20)  NOT NULL UNIQUE,
    birth_date     DATE NULL,
    gender         ENUM('L','P') NULL,
    address        TEXT NULL,
    CONSTRAINT fk_patients_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 3. doctors : data detail dokter (1 user = 1 dokter)
-- -----------------------------------------------------
CREATE TABLE doctors (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL UNIQUE,
    specialization  VARCHAR(100) NOT NULL,
    bio             TEXT NULL,
    photo           VARCHAR(255) NULL,
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_doctors_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 4. services : layanan klinik + harga
-- -----------------------------------------------------
CREATE TABLE services (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(100) NOT NULL,
    description       TEXT NULL,
    price             DECIMAL(12,2) NOT NULL DEFAULT 0,
    duration_minutes  SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    is_active         TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 5. schedules : jadwal praktik dokter per hari
-- -----------------------------------------------------
CREATE TABLE schedules (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    doctor_id    INT UNSIGNED NOT NULL,
    day_of_week  ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu') NOT NULL,
    start_time   TIME NOT NULL,
    end_time     TIME NOT NULL,
    UNIQUE KEY uq_schedule (doctor_id, day_of_week, start_time),
    CONSTRAINT fk_schedules_doctor FOREIGN KEY (doctor_id)
        REFERENCES doctors(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 6. appointments : janji temu
--    active_slot = 1 selama janji tidak dibatalkan, NULL jika
--    dibatalkan. UNIQUE pada kolom ini mencegah double booking
--    tapi tetap mengizinkan slot dipakai ulang setelah batal.
-- -----------------------------------------------------
CREATE TABLE appointments (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id        INT UNSIGNED NOT NULL,
    doctor_id         INT UNSIGNED NOT NULL,
    service_id        INT UNSIGNED NOT NULL,
    appointment_date  DATE NOT NULL,
    appointment_time  TIME NOT NULL,
    status            ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    complaint         TEXT NULL,
    created_at        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    active_slot       TINYINT GENERATED ALWAYS AS (IF(status = 'cancelled', NULL, 1)) STORED,
    UNIQUE KEY uq_no_double_booking (doctor_id, appointment_date, appointment_time, active_slot),
    CONSTRAINT fk_appt_patient FOREIGN KEY (patient_id)
        REFERENCES patients(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_appt_doctor FOREIGN KEY (doctor_id)
        REFERENCES doctors(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_appt_service FOREIGN KEY (service_id)
        REFERENCES services(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 7. medical_records : rekam medis (1 janji temu = 1 rekam)
-- -----------------------------------------------------
CREATE TABLE medical_records (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT UNSIGNED NOT NULL UNIQUE,
    patient_id     INT UNSIGNED NOT NULL,
    doctor_id      INT UNSIGNED NOT NULL,
    complaint      TEXT NULL,
    diagnosis      TEXT NOT NULL,
    treatment      TEXT NOT NULL,
    tooth_number   VARCHAR(50) NULL,
    prescription   TEXT NULL,
    notes          TEXT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_mr_appt FOREIGN KEY (appointment_id)
        REFERENCES appointments(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mr_patient FOREIGN KEY (patient_id)
        REFERENCES patients(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mr_doctor FOREIGN KEY (doctor_id)
        REFERENCES doctors(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 8. payments : invoice & pembayaran (1 janji temu = 1 invoice)
-- -----------------------------------------------------
CREATE TABLE payments (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    appointment_id  INT UNSIGNED NOT NULL UNIQUE,
    invoice_number  VARCHAR(30)  NOT NULL UNIQUE,
    amount          DECIMAL(12,2) NOT NULL,
    method          ENUM('tunai','transfer','qris') NULL,
    status          ENUM('belum_bayar','lunas') NOT NULL DEFAULT 'belum_bayar',
    paid_at         DATETIME NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_appt FOREIGN KEY (appointment_id)
        REFERENCES appointments(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 9. testimonials : testimoni di landing page
-- -----------------------------------------------------
CREATE TABLE testimonials (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id    INT UNSIGNED NULL,
    name          VARCHAR(100) NOT NULL,
    content       TEXT NOT NULL,
    rating        TINYINT UNSIGNED NOT NULL DEFAULT 5,
    is_published  TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_testi_patient FOREIGN KEY (patient_id)
        REFERENCES patients(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB;

-- -----------------------------------------------------
-- 10. gallery : galeri foto (tambahan untuk fitur kelola konten)
-- -----------------------------------------------------
CREATE TABLE gallery (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title       VARCHAR(100) NOT NULL,
    image       VARCHAR(255) NOT NULL,
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =====================================================
-- DATA DUMMY (password semua akun: password123)
-- =====================================================

INSERT INTO users (id, name, email, password, phone, role) VALUES
(1, 'Admin Klinik',     'admin@dentalclinic.test',   '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081200000001', 'admin'),
(2, 'drg. Rina Aulia',  'rina@dentalclinic.test',    '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081200000002', 'dokter'),
(3, 'drg. Budi Santoso','budi@dentalclinic.test',    '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081200000003', 'dokter'),
(4, 'Sari Wulandari',   'sari@mail.test',            '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081300000004', 'pasien'),
(5, 'Andi Pratama',     'andi@mail.test',            '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081300000005', 'pasien'),
(6, 'Maya Lestari',     'maya@mail.test',            '$2y$10$Snxph/t3IgxLa3K8cOaCcuVLhDXBLjWxWBzq5gMxvacjpiCRfSN/.', '081300000006', 'pasien');

INSERT INTO patients (id, user_id, medical_no, birth_date, gender, address) VALUES
(1, 4, 'RM-0001', '1998-04-12', 'P', 'Jl. Melati No. 10, Jakarta'),
(2, 5, 'RM-0002', '1995-09-30', 'L', 'Jl. Kenanga No. 5, Bekasi'),
(3, 6, 'RM-0003', '2001-01-18', 'P', 'Jl. Mawar No. 22, Depok');

INSERT INTO doctors (id, user_id, specialization, bio, photo, is_active) VALUES
(1, 2, 'Dokter Gigi Umum',   'Berpengalaman 8 tahun dalam perawatan gigi umum dan estetika.', 'dokter-rina.jpg', 1),
(2, 3, 'Ortodonti (Behel)',  'Spesialis perawatan kawat gigi dan perapian susunan gigi.',     'dokter-budi.jpg', 1);

INSERT INTO services (id, name, description, price, duration_minutes, is_active) VALUES
(1, 'Konsultasi & Pemeriksaan', 'Pemeriksaan kondisi gigi dan mulut secara menyeluruh.', 100000, 30, 1),
(2, 'Scaling (Pembersihan Karang Gigi)', 'Membersihkan karang gigi dan plak.',           250000, 45, 1),
(3, 'Tambal Gigi',              'Menambal gigi berlubang dengan komposit.',              300000, 45, 1),
(4, 'Cabut Gigi',               'Pencabutan gigi dengan anestesi lokal.',                350000, 45, 1),
(5, 'Pemasangan Behel',         'Pemasangan kawat gigi (belum termasuk kontrol).',       5000000, 90, 1),
(6, 'Bleaching',                'Pemutihan gigi untuk warna lebih cerah.',               1500000, 60, 1);

INSERT INTO schedules (doctor_id, day_of_week, start_time, end_time) VALUES
(1, 'Senin',  '09:00:00', '15:00:00'),
(1, 'Rabu',   '09:00:00', '15:00:00'),
(1, 'Jumat',  '09:00:00', '15:00:00'),
(2, 'Selasa', '10:00:00', '17:00:00'),
(2, 'Kamis',  '10:00:00', '17:00:00'),
(2, 'Sabtu',  '09:00:00', '13:00:00');

INSERT INTO appointments (id, patient_id, doctor_id, service_id, appointment_date, appointment_time, status, complaint) VALUES
(1, 1, 1, 2, '2026-11-30', '09:00:00', 'completed', 'Karang gigi menumpuk'),
(2, 2, 1, 3, '2026-12-02', '10:00:00', 'completed', 'Gigi geraham berlubang'),
(3, 3, 2, 5, '2026-12-10', '11:00:00', 'confirmed', 'Ingin konsultasi pemasangan behel'),
(4, 1, 1, 1, '2026-12-11', '09:30:00', 'pending',   'Gusi sering berdarah'),
(5, 2, 2, 6, '2026-12-12', '10:00:00', 'cancelled', 'Pemutihan gigi');

INSERT INTO medical_records (appointment_id, patient_id, doctor_id, complaint, diagnosis, treatment, tooth_number, prescription, notes) VALUES
(1, 1, 1, 'Karang gigi menumpuk', 'Kalkulus supragingiva', 'Scaling seluruh rahang', 'Semua gigi', 'Obat kumur chlorhexidine', 'Kontrol 6 bulan lagi'),
(2, 2, 1, 'Gigi geraham berlubang', 'Karies profunda', 'Penambalan komposit', '46', 'Paracetamol 500 mg bila nyeri', 'Hindari makanan keras 24 jam');

INSERT INTO payments (appointment_id, invoice_number, amount, method, status, paid_at) VALUES
(1, 'INV-20261130-001', 250000, 'tunai',    'lunas',       '2026-11-30 10:00:00'),
(2, 'INV-20261202-001', 300000, 'qris',     'lunas',       '2026-12-02 11:00:00'),
(3, 'INV-20261210-001', 5000000, NULL,      'belum_bayar', NULL);

INSERT INTO testimonials (patient_id, name, content, rating, is_published) VALUES
(1, 'Sari Wulandari', 'Pelayanan ramah dan dokternya sangat sabar. Scaling tidak sakit sama sekali!', 5, 1),
(2, 'Andi Pratama',   'Klinik bersih, proses booking online sangat mudah.', 5, 1),
(3, 'Maya Lestari',   'Dokter menjelaskan perawatan dengan jelas sebelum mulai.', 4, 1);

INSERT INTO gallery (title, image) VALUES
('Ruang Tunggu', 'ruang-tunggu.jpg'),
('Ruang Praktik', 'ruang-praktik.jpg'),
('Peralatan Steril', 'peralatan.jpg');
