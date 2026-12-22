<?php
/** Pintu masuk aplikasi: arahkan ke login atau ke halaman utama sesuai role. */
require_once __DIR__ . '/includes/bootstrap.php';

$user = current_user();
redirect($user ? home_path($user['role']) : 'auth/login.php');
