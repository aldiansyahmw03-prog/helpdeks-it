<?php
/**
 * Pengaturan umum aplikasi.
 * Pengaturan koneksi database ada di config/database.php.
 */

define('APP_NAME', 'Helpdesk IT Support');
define('APP_TAGLINE', 'Layanan pelaporan kendala teknologi informasi');

// false  = pengguna hanya melihat pesan error umum (disarankan).
// true   = tampilkan detail error. Pakai HANYA saat belajar/debug di komputer sendiri.
define('APP_DEBUG', false);

define('APP_TIMEZONE', 'Asia/Jakarta');

// Lampiran foto tiket
define('UPLOAD_DIR', dirname(__DIR__) . '/uploads');
define('UPLOAD_MAX_BYTES', 2 * 1024 * 1024); // 2 MB
define('UPLOAD_EXT_MIME', ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png']);

define('PER_PAGE', 10);                       // jumlah baris per halaman pada daftar
define('SESSION_IDLE_TIMEOUT', 2 * 60 * 60);  // logout otomatis setelah 2 jam tanpa aktivitas
define('MIN_PASSWORD_LENGTH', 8);

/*
 * URL dasar aplikasi, dihitung otomatis dari lokasi folder proyek.
 * Contoh: folder C:\xampp\htdocs\helpdesk-it  ->  BASE_URL = /helpdesk-it
 * Jika link/gambar rusak, isi manual dengan menghapus komentar baris di bawah:
 */
// define('BASE_URL', '/helpdesk-it');
if (!defined('BASE_URL')) {
    $docRoot = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $appRoot = rtrim(str_replace('\\', '/', (string) realpath(dirname(__DIR__))), '/');
    $base = ($docRoot !== '' && strpos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
    define('BASE_URL', $base);
}

return [];
