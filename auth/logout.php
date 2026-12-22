<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Logout hanya lewat tombol (POST + token CSRF), supaya tidak bisa dipicu oleh link dari luar
if (!is_post()) {
    redirect('index.php');
}
csrf_verify();

$user = current_user();
if ($user) {
    log_activity((int) $user['id'], 'logout', 'Logout');
}

// Kosongkan session dan buat ID baru; pesan di bawah ditampilkan di halaman login
$_SESSION = [];
session_regenerate_id(true);
flash_set('success', 'Anda telah keluar.');
redirect('auth/login.php');
