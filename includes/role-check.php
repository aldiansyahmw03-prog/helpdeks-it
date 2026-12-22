<?php
/**
 * Pembatasan akses berdasarkan role (admin, technician, employee).
 */

/** Halaman utama untuk tiap role setelah login. */
function home_path(string $role): string
{
    switch ($role) {
        case 'admin':      return 'admin/dashboard.php';
        case 'technician': return 'technician/dashboard.php';
        default:           return 'employee/index.php';
    }
}

/** Tolak (403) jika role pengguna tidak termasuk daftar yang diizinkan. */
function require_role($roles): void
{
    $roles = (array) $roles;
    $user  = current_user();
    if (!$user || !in_array($user['role'], $roles, true)) {
        abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
    }
}
