-- ============================================================
-- Database  : helpdesk_it
-- Aplikasi  : Sistem Informasi Helpdesk IT Support
-- Lokasi    : helpdesk-it/database/helpdesk_it.sql
-- Cara pakai: phpMyAdmin (XAMPP) > tab Import > pilih file ini > Go
--             atau: mysql -u root < helpdesk_it.sql
--
-- Catatan   : skrip memakai CREATE TABLE IF NOT EXISTS, jadi aman
--             dijalankan ulang dan tidak menghapus data yang ada.
--             Untuk mengulang dari nol, hapus database helpdesk_it
--             lebih dulu (DROP DATABASE helpdesk_it;), lalu import lagi.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `helpdeks-it`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `helpdeks-it`;

SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Tabel users
--    Menyimpan akun semua pengguna (admin, teknisi, karyawan).
--    Akun tidak pernah dihapus, hanya dinonaktifkan (is_active = 0)
--    supaya riwayat tiket tetap utuh.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    employee_id VARCHAR(30)  NOT NULL COMMENT 'ID pegawai',
    name        VARCHAR(100) NOT NULL,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL COMMENT 'Hasil password_hash(), bukan teks biasa',
    role        ENUM('admin','technician','employee') NOT NULL DEFAULT 'employee',
    department  VARCHAR(100) NOT NULL COMMENT 'Unit kerja',
    phone       VARCHAR(20)  NULL,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = aktif, 0 = nonaktif',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_employee_id (employee_id),
    UNIQUE KEY uq_users_username (username),
    KEY idx_users_role_active (role, is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel categories
--    Kategori kendala. Kategori nonaktif tidak muncul di formulir
--    tiket baru, tetapi tiket lama tetap menampilkan namanya.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categories (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_name VARCHAR(50)  NOT NULL,
    description   VARCHAR(255) NULL,
    is_active     TINYINT(1)   NOT NULL DEFAULT 1 COMMENT '1 = aktif, 0 = nonaktif',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (category_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel tickets
--    Laporan kendala IT.
--    status   : pending (Menunggu), in_progress (Diproses),
--               completed (Selesai), rejected (Ditolak)
--    priority : low (Rendah), medium (Sedang), high (Tinggi),
--               urgent (Mendesak)
--    technician_id kosong (NULL) sampai teknisi mengambil tiket.
--    Semua foreign key memakai ON DELETE RESTRICT: data induk
--    tidak bisa dihapus selama masih dipakai tiket.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tickets (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_number    VARCHAR(20)  NOT NULL COMMENT 'Contoh: TKT-20261218-0001',
    user_id          INT UNSIGNED NOT NULL COMMENT 'Pelapor',
    technician_id    INT UNSIGNED NULL COMMENT 'Teknisi penangan, NULL = belum diambil',
    category_id      INT UNSIGNED NOT NULL,
    title            VARCHAR(150) NOT NULL,
    description      TEXT         NOT NULL,
    location         VARCHAR(150) NOT NULL COMMENT 'Lokasi atau unit kerja',
    attachment       VARCHAR(255) NULL COMMENT 'Nama file acak di folder uploads/',
    priority         ENUM('low','medium','high','urgent') NOT NULL DEFAULT 'medium',
    status           ENUM('pending','in_progress','completed','rejected') NOT NULL DEFAULT 'pending',
    rejection_reason TEXT         NULL COMMENT 'Wajib diisi jika status rejected',
    resolution_notes TEXT         NULL COMMENT 'Hasil penanganan, terlihat oleh pelapor',
    created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at     DATETIME     NULL COMMENT 'Terisi saat status completed',
    PRIMARY KEY (id),
    UNIQUE KEY uq_tickets_number (ticket_number),
    KEY idx_tickets_status (status),
    KEY idx_tickets_priority (priority),
    KEY idx_tickets_created (created_at),
    KEY idx_tickets_user_status (user_id, status),
    KEY idx_tickets_tech_status (technician_id, status),
    KEY idx_tickets_category (category_id),
    CONSTRAINT fk_tickets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_technician
        FOREIGN KEY (technician_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_tickets_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel ticket_history
--    Riwayat tiket. Hanya ditambah (INSERT), tidak pernah diubah
--    atau dihapus oleh aplikasi.
--    Untuk catatan tanpa perubahan status, old_status = new_status.
--    is_internal = 1 : catatan teknis, hanya terlihat teknisi dan admin.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ticket_history (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    ticket_id   INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL COMMENT 'Pelaku perubahan',
    old_status  ENUM('pending','in_progress','completed','rejected') NOT NULL,
    new_status  ENUM('pending','in_progress','completed','rejected') NOT NULL,
    notes       TEXT         NULL,
    is_internal TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = catatan teknis (tidak terlihat karyawan)',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_history_ticket_created (ticket_id, created_at),
    KEY idx_history_user (user_id),
    CONSTRAINT fk_history_ticket
        FOREIGN KEY (ticket_id) REFERENCES tickets (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_history_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 5. Tabel activity_logs
--    Log aktivitas penting: login, logout, perubahan pengguna
--    dan kategori. Hanya ditambah, tidak dihapus oleh aplikasi.
--    user_id boleh NULL untuk login gagal dengan username tak dikenal.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id     INT UNSIGNED NULL,
    action      VARCHAR(50)  NOT NULL COMMENT 'Contoh: login_success, login_failed, logout, user_created',
    description VARCHAR(255) NULL,
    ip_address  VARCHAR(45)  NULL COMMENT 'Muat IPv4 dan IPv6',
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_logs_user_created (user_id, created_at),
    KEY idx_logs_action (action),
    KEY idx_logs_created (created_at),
    CONSTRAINT fk_logs_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA AWAL
-- ============================================================

-- Kategori awal (dapat diubah admin lewat aplikasi)
INSERT IGNORE INTO categories (category_name, description) VALUES
    ('Hardware', 'Komputer, laptop, atau perangkat keras lain yang rusak atau tidak dapat digunakan'),
    ('Software', 'Aplikasi atau software yang error atau tidak dapat dibuka'),
    ('Jaringan', 'Gangguan internet atau perangkat jaringan'),
    ('Printer',  'Printer tidak dapat mencetak atau mengalami kendala'),
    ('Lainnya',  'Kendala perangkat IT di luar kategori lain');

-- Akun DUMMY untuk pengembangan dan pengujian.
-- Hanya data contoh, bukan data pegawai sungguhan.
-- Password: admin123 / teknisi123 / karyawan123
-- (hash dibuat dengan password_hash() PHP). Hapus atau ganti
-- akun ini sebelum aplikasi dipakai sungguhan.
INSERT IGNORE INTO users (employee_id, name, username, password, role, department, phone) VALUES
    ('ADM001', 'Admin Contoh',    'admin',    '$2y$10$KZz5MPUVeSnzoWCaFQts.O6Wsj3gvugYwcyzDGffRXpZV.Bfq3ETu', 'admin',      'IT Support',   NULL),
    ('TEK001', 'Teknisi Contoh',  'teknisi1', '$2y$10$CiWYePpX5VgAqpQvI7rAhOAH76WWD.jPA/x4C.GB8ZjR43RNA9gF.', 'technician', 'IT Support',   NULL),
    ('KRY001', 'Karyawan Contoh', 'karyawan1','$2y$10$YKyKU3l6nurzfBEa8jVtdO2Y5QnJJR3z5Q87jo2r0zqenyVsvt1Uq', 'employee',   'Administrasi', NULL);
