<?php
require_once __DIR__ . '/../includes/bootstrap.php';

// Sudah login? langsung ke halaman utamanya
if (current_user()) {
    redirect(home_path(current_user()['role']));
}

// Hash palsu: menjaga waktu proses tetap mirip ketika username tidak ditemukan
const DUMMY_HASH = '$2y$10$MynXXf7tveW7KcU8O1RQ2OhKgFF8Xqx6aQXkfOqHe5aOgNrYhKuKS';

$error    = '';
$username = '';

if (is_post()) {
    csrf_verify();
    $username = post_str('username');
    $password = $_POST['password'] ?? '';
    if (!is_string($password)) {
        $password = '';
    }

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT id, employee_id, name, username, password, role, department, phone, is_active FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $found = $stmt->fetch();

        $passwordOk = password_verify($password, $found ? $found['password'] : DUMMY_HASH);

        if ($found && $passwordOk && (int) $found['is_active'] === 1) {
            // Login berhasil: buat session baru agar tidak bisa dibajak (session fixation)
            session_regenerate_id(true);
            $_SESSION['csrf']          = bin2hex(random_bytes(32));
            $_SESSION['last_activity'] = time();
            $_SESSION['user'] = [
                'id'          => (int) $found['id'],
                'employee_id' => $found['employee_id'],
                'name'        => $found['name'],
                'username'    => $found['username'],
                'role'        => $found['role'],
                'department'  => $found['department'],
                'phone'       => $found['phone'],
            ];
            if (password_needs_rehash($found['password'], PASSWORD_DEFAULT)) {
                db()->prepare('UPDATE users SET password = ? WHERE id = ?')
                    ->execute([password_hash($password, PASSWORD_DEFAULT), $found['id']]);
            }
            log_activity((int) $found['id'], 'login_success', 'Login berhasil');
            redirect(home_path($found['role']));
        }

        // Username yang diketik TIDAK dicatat (bisa saja pengguna salah mengetik password di kolom username)
        log_activity($found ? (int) $found['id'] : null, 'login_failed', $found ? 'Password salah atau akun nonaktif' : 'Username tidak dikenal');
        $error = 'Username atau password salah, atau akun tidak aktif.';
    }
}

$pageTitle = 'Login';
require ROOT_PATH . '/includes/head.php';
?>
<body class="auth-body">
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-brand">
            <span class="brand-mark"><?= icon('headset', 22) ?></span>
            <div>
                <h1 class="auth-title"><?= e(APP_NAME) ?></h1>
                <div class="auth-sub"><?= e(APP_TAGLINE) ?></div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-4">
                <h2 class="h5 mb-1">Masuk</h2>
                <p class="text-secondary small mb-3">Gunakan akun yang diberikan oleh administrator.</p>

                <?= flash_render() ?>
                <?php if ($error !== ''): ?>
                    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" novalidate data-once>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="username">Username</label>
                        <input type="text" class="form-control" id="username" name="username" value="<?= e($username) ?>"
                               autocomplete="username" autofocus required maxlength="50">
                    </div>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <label class="form-label" for="password">Password</label>
                            <button type="button" class="btn btn-link btn-sm p-0 mb-1" data-toggle-password="password">Tampilkan</button>
                        </div>
                        <input type="password" class="form-control" id="password" name="password"
                               autocomplete="current-password" required maxlength="200">
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><?= icon('lock', 16) ?> Masuk</button>
                </form>
            </div>
        </div>
        <p class="text-center text-secondary small mt-3 mb-0">Lupa password? Hubungi administrator.</p>
    </div>
</div>
<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/script.js')) ?>"></script>
</body>
</html>
