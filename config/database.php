<?php
/**
 * Koneksi database (PDO).
 * Default XAMPP: user "root" dengan password kosong. Sesuaikan jika berbeda.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'helpdeks-it');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Mengembalikan satu koneksi PDO yang dipakai bersama selama satu request.
 * Semua query di aplikasi memakai prepared statement.
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        // Samakan zona waktu MySQL dengan zona waktu aplikasi agar jam yang tampil konsisten
        $offset = (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('P');
        $pdo->exec("SET time_zone = '" . $offset . "'");
    } catch (PDOException $e) {
        error_log('Koneksi database gagal: ' . $e->getMessage());
        // Detail error sengaja tidak ditampilkan ke pengguna
        throw new RuntimeException('DB_CONNECT_FAILED');
    }
    return $pdo;
}

return [];
