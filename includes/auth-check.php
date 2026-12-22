<?php
/**
 * Pemeriksaan login.
 * Panggil require_login() di awal setiap halaman yang hanya boleh dibuka setelah login.
 */

/**
 * Pastikan pengguna sudah login dan akunnya masih aktif.
 * Data akun dibaca ulang dari database setiap request, sehingga akun yang
 * dinonaktifkan admin langsung tidak bisa dipakai lagi.
 */
function require_login(): array
{
    $sessionUser = $_SESSION['user'] ?? null;
    if (!$sessionUser) {
        redirect('auth/login.php');
    }

    $stmt = db()->prepare('SELECT id, employee_id, name, username, role, department, phone, is_active FROM users WHERE id = ?');
    $stmt->execute([(int) $sessionUser['id']]);
    $row = $stmt->fetch();

    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user'], $_SESSION['last_activity']);
        session_regenerate_id(true);
        flash_set('warning', 'Akun Anda tidak aktif atau tidak ditemukan. Hubungi administrator.');
        redirect('auth/login.php');
    }

    $_SESSION['user'] = [
        'id'          => (int) $row['id'],
        'employee_id' => $row['employee_id'],
        'name'        => $row['name'],
        'username'    => $row['username'],
        'role'        => $row['role'],
        'department'  => $row['department'],
        'phone'       => $row['phone'],
    ];
    return $_SESSION['user'];
}
