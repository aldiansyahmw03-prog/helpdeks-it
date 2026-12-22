<?php
/**
 * File awal yang dipanggil di setiap halaman:
 * memuat konfigurasi, memulai session, dan memuat semua fungsi bantu.
 */

define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/config/config.php';
require_once ROOT_PATH . '/config/database.php';

date_default_timezone_set(APP_TIMEZONE);
error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');

// Header keamanan dasar
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

require_once ROOT_PATH . '/includes/functions.php';
require_once ROOT_PATH . '/includes/icons.php';

// Semua error yang tidak tertangani ditampilkan sebagai halaman error umum
set_exception_handler(function ($e) {
    error_log((string) $e);
    show_fatal_error($e);
});

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

// Session dipisahkan per hostname. Dengan demikian admin.example.test dan
// teknisi.example.test dapat login sebagai akun berbeda dalam satu browser.
// Cookie tidak diberi Domain agar tetap host-only dan tidak dibagikan ke
// subdomain lain. Nama juga dibuat unik untuk mencegah benturan bila aplikasi
// dibuka melalui beberapa virtual host.
$sessionHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
$sessionHost = preg_replace('/[^a-z0-9]+/i', '_', $sessionHost) ?: 'localhost';
$sessionHost = substr($sessionHost, 0, 40);
session_name('HELPDESK_' . $sessionHost);
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => BASE_URL === '' ? '/' : BASE_URL,
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// Logout otomatis jika terlalu lama tidak ada aktivitas
if (isset($_SESSION['user'])) {
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int) $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        unset($_SESSION['user'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        flash_set('warning', 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan login kembali.');
    } else {
        $_SESSION['last_activity'] = $now;
    }
}

require_once ROOT_PATH . '/includes/auth-check.php';
require_once ROOT_PATH . '/includes/role-check.php';
require_once ROOT_PATH . '/includes/ticket-service.php';
