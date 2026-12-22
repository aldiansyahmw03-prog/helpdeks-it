-- ============================================================
-- Data contoh (DUMMY) untuk mencoba dashboard, daftar tiket, dan laporan.
-- Lokasi : helpdesk-it/database/data_contoh.sql
-- Syarat : helpdesk_it.sql sudah diimpor lebih dulu.
-- Catatan: JALANKAN SEKALI SAJA, dan JANGAN dipakai di data sungguhan.
--          Semua nama, unit, dan laporan di bawah hanya contoh rekaan.
-- Password akun tambahan: teknisi2 = teknisi123, karyawan2 / karyawan3 = karyawan123
-- ============================================================

USE `helpdeks-it`;
SET NAMES utf8mb4;

INSERT IGNORE INTO users (employee_id, name, username, password, role, department, phone) VALUES
    ('TEK002', 'Teknisi Contoh Dua',   'teknisi2',  '$2y$10$CiWYePpX5VgAqpQvI7rAhOAH76WWD.jPA/x4C.GB8ZjR43RNA9gF.', 'technician', 'IT Support',      NULL),
    ('KRY002', 'Karyawan Contoh Dua',  'karyawan2', '$2y$10$YKyKU3l6nurzfBEa8jVtdO2Y5QnJJR3z5Q87jo2r0zqenyVsvt1Uq', 'employee',   'Unit Contoh A',   NULL),
    ('KRY003', 'Karyawan Contoh Tiga', 'karyawan3', '$2y$10$YKyKU3l6nurzfBEa8jVtdO2Y5QnJJR3z5Q87jo2r0zqenyVsvt1Uq', 'employee',   'Unit Contoh B',   NULL);

SET @k1 = (SELECT id FROM users WHERE username = 'karyawan1');
SET @k2 = (SELECT id FROM users WHERE username = 'karyawan2');
SET @k3 = (SELECT id FROM users WHERE username = 'karyawan3');
SET @t1 = (SELECT id FROM users WHERE username = 'teknisi1');
SET @t2 = (SELECT id FROM users WHERE username = 'teknisi2');

-- Tiket contoh 1
SET @c = NOW() - INTERVAL 40 DAY - INTERVAL 2 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(1, 4, '0')), @k1, @t1, (SELECT id FROM categories WHERE category_name = 'Printer'), 'Printer tidak dapat mencetak', 'Printer menampilkan pesan offline dan dokumen tertahan di antrean cetak.', 'Ruang Administrasi', 'medium', 'completed', 'Kabel USB dilonggarkan dan driver dipasang ulang. Printer kembali online dan dapat mencetak.', NULL, @c, @c + INTERVAL 180 MINUTE, @c + INTERVAL 180 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t1, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t1, 'in_progress', 'in_progress', 'Cek kabel dan status driver, antrean cetak dibersihkan.', 1, @c + INTERVAL 30 MINUTE),
    (@tid, @t1, 'in_progress', 'completed', 'Kabel USB dilonggarkan dan driver dipasang ulang. Printer kembali online dan dapat mencetak.', 0, @c + INTERVAL 180 MINUTE);

-- Tiket contoh 2
SET @c = NOW() - INTERVAL 34 DAY - INTERVAL 3 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(2, 4, '0')), @k2, @t2, (SELECT id FROM categories WHERE category_name = 'Jaringan'), 'Internet lambat di ruang rapat', 'Koneksi internet sangat lambat saat rapat, halaman sering gagal dimuat.', 'Ruang Rapat Lt. 2', 'high', 'completed', 'Access point diatur ulang dan kanal Wi-Fi diganti. Kecepatan kembali normal.', NULL, @c, @c + INTERVAL 240 MINUTE, @c + INTERVAL 240 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t2, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t2, 'in_progress', 'in_progress', 'Ditemukan banyak perangkat pada kanal yang sama.', 1, @c + INTERVAL 30 MINUTE),
    (@tid, @t2, 'in_progress', 'completed', 'Access point diatur ulang dan kanal Wi-Fi diganti. Kecepatan kembali normal.', 0, @c + INTERVAL 240 MINUTE);

-- Tiket contoh 3
SET @c = NOW() - INTERVAL 28 DAY - INTERVAL 1 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(3, 4, '0')), @k3, @t1, (SELECT id FROM categories WHERE category_name = 'Hardware'), 'Komputer sering restart sendiri', 'Komputer restart tanpa peringatan beberapa kali sehari.', 'Unit Contoh B', 'medium', 'completed', 'Kipas prosesor dibersihkan dan pasta termal diganti. Komputer stabil setelah diuji 1 hari.', NULL, @c, @c + INTERVAL 1500 MINUTE, @c + INTERVAL 1500 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t1, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t1, 'in_progress', 'in_progress', 'Suhu prosesor tinggi saat beban ringan.', 1, @c + INTERVAL 30 MINUTE),
    (@tid, @t1, 'in_progress', 'completed', 'Kipas prosesor dibersihkan dan pasta termal diganti. Komputer stabil setelah diuji 1 hari.', 0, @c + INTERVAL 1500 MINUTE);

-- Tiket contoh 4
SET @c = NOW() - INTERVAL 21 DAY - INTERVAL 4 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(4, 4, '0')), @k1, @t2, (SELECT id FROM categories WHERE category_name = 'Software'), 'Aplikasi tidak dapat dibuka setelah update', 'Setelah pembaruan sistem, aplikasi kerja menampilkan pesan error saat dibuka.', 'Ruang Administrasi', 'low', 'completed', 'Aplikasi dipasang ulang dan pembaruan yang bermasalah dibatalkan.', NULL, @c, @c + INTERVAL 120 MINUTE, @c + INTERVAL 120 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t2, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t2, 'in_progress', 'completed', 'Aplikasi dipasang ulang dan pembaruan yang bermasalah dibatalkan.', 0, @c + INTERVAL 120 MINUTE);

-- Tiket contoh 5
SET @c = NOW() - INTERVAL 17 DAY - INTERVAL 5 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(5, 4, '0')), @k2, @t1, (SELECT id FROM categories WHERE category_name = 'Hardware'), 'Minta pemasangan monitor tambahan', 'Mohon dipasangkan satu monitor tambahan di meja kerja.', 'Unit Contoh A', 'low', 'rejected', NULL, 'Permintaan perangkat tambahan bukan kendala teknis. Silakan ajukan melalui atasan unit.', @c, @c + INTERVAL 20 MINUTE, NULL);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t1, 'pending', 'rejected', 'Permintaan perangkat tambahan bukan kendala teknis. Silakan ajukan melalui atasan unit.', 0, @c + INTERVAL 20 MINUTE);

-- Tiket contoh 6
SET @c = NOW() - INTERVAL 12 DAY - INTERVAL 2 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(6, 4, '0')), @k3, @t2, (SELECT id FROM categories WHERE category_name = 'Jaringan'), 'Kabel LAN putus, komputer tidak terhubung', 'Kabel LAN ke komputer putus sehingga tidak dapat mengakses jaringan.', 'Unit Contoh B', 'urgent', 'completed', 'Kabel LAN diganti baru dan konektor dipasang ulang. Jaringan kembali normal.', NULL, @c, @c + INTERVAL 90 MINUTE, @c + INTERVAL 90 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t2, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t2, 'in_progress', 'in_progress', 'Kabel terjepit pintu ruangan.', 1, @c + INTERVAL 30 MINUTE),
    (@tid, @t2, 'in_progress', 'completed', 'Kabel LAN diganti baru dan konektor dipasang ulang. Jaringan kembali normal.', 0, @c + INTERVAL 90 MINUTE);

-- Tiket contoh 7
SET @c = NOW() - INTERVAL 9 DAY - INTERVAL 3 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(7, 4, '0')), @k2, @t1, (SELECT id FROM categories WHERE category_name = 'Printer'), 'Hasil cetak pudar dan bergaris', 'Hasil cetak terlihat pudar dengan garis putih memanjang.', 'Unit Contoh A', 'medium', 'completed', 'Cartridge dibersihkan dan diganti. Hasil cetak kembali jelas.', NULL, @c, @c + INTERVAL 200 MINUTE, @c + INTERVAL 200 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t1, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t1, 'in_progress', 'completed', 'Cartridge dibersihkan dan diganti. Hasil cetak kembali jelas.', 0, @c + INTERVAL 200 MINUTE);

-- Tiket contoh 8
SET @c = NOW() - INTERVAL 6 DAY - INTERVAL 1 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(8, 4, '0')), @k3, @t2, (SELECT id FROM categories WHERE category_name = 'Software'), 'Tidak bisa login ke komputer', 'Muncul pesan profil pengguna tidak dapat dimuat saat login.', 'Unit Contoh B', 'medium', 'completed', 'Profil pengguna diperbaiki dan komputer di-restart. Login kembali normal.', NULL, @c, @c + INTERVAL 150 MINUTE, @c + INTERVAL 150 MINUTE);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t2, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t2, 'in_progress', 'in_progress', 'Profil sementara terbentuk, profil asli dipulihkan.', 1, @c + INTERVAL 30 MINUTE),
    (@tid, @t2, 'in_progress', 'completed', 'Profil pengguna diperbaiki dan komputer di-restart. Login kembali normal.', 0, @c + INTERVAL 150 MINUTE);

-- Tiket contoh 9
SET @c = NOW() - INTERVAL 3 DAY - INTERVAL 2 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(9, 4, '0')), @k1, @t1, (SELECT id FROM categories WHERE category_name = 'Hardware'), 'Monitor tidak menyala', 'Monitor tidak menampilkan gambar, lampu indikator berkedip oranye.', 'Ruang Administrasi', 'high', 'in_progress', NULL, NULL, @c, @c + INTERVAL 20 MINUTE, NULL);
SET @tid = LAST_INSERT_ID();
INSERT INTO ticket_history (ticket_id, user_id, old_status, new_status, notes, is_internal, created_at) VALUES
    (@tid, @t1, 'pending', 'in_progress', 'Tiket diambil oleh teknisi.', 0, @c + INTERVAL 10 MINUTE),
    (@tid, @t1, 'in_progress', 'in_progress', 'Kabel video sudah ditukar, masih tidak menyala. Akan diuji dengan monitor lain.', 1, @c + INTERVAL 30 MINUTE);

-- Tiket contoh 10
SET @c = NOW() - INTERVAL 2 DAY - INTERVAL 4 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(10, 4, '0')), @k2, NULL, (SELECT id FROM categories WHERE category_name = 'Jaringan'), 'Wi-Fi tidak terdeteksi di lantai 2', 'Jaringan Wi-Fi tidak muncul di laptop sejak pagi.', 'Lantai 2 Unit Contoh A', 'medium', 'pending', NULL, NULL, @c, @c, NULL);
SET @tid = LAST_INSERT_ID();

-- Tiket contoh 11
SET @c = NOW() - INTERVAL 1 DAY - INTERVAL 3 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(11, 4, '0')), @k3, NULL, (SELECT id FROM categories WHERE category_name = 'Lainnya'), 'Scanner tidak terdeteksi komputer', 'Scanner tidak dikenali meskipun kabel sudah dicabut dan dipasang ulang.', 'Unit Contoh B', 'urgent', 'pending', NULL, NULL, @c, @c, NULL);
SET @tid = LAST_INSERT_ID();

-- Tiket contoh 12
SET @c = NOW() - INTERVAL 4 HOUR;
INSERT INTO tickets (ticket_number, user_id, technician_id, category_id, title, description, location, priority, status, resolution_notes, rejection_reason, created_at, updated_at, completed_at) VALUES (CONCAT('TKT-', DATE_FORMAT(@c, '%Y%m%d'), '-', LPAD(12, 4, '0')), @k1, NULL, (SELECT id FROM categories WHERE category_name = 'Printer'), 'Kertas sering tersangkut di printer', 'Kertas tersangkut hampir di setiap pencetakan lebih dari 5 lembar.', 'Ruang Administrasi', 'medium', 'pending', NULL, NULL, @c, @c, NULL);
SET @tid = LAST_INSERT_ID();
