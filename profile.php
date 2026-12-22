<?php
/** Profil pengguna dan ubah password (semua role). */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();
$pdo  = db();

$errors    = [];
$pwErrors  = [];

if (is_post()) {
    csrf_verify();
    $action = post_str('action');

    if ($action === 'profile') {
        $name  = post_str('name');
        $phone = post_str('phone');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors['name'] = 'Nama harus 3 sampai 100 karakter.';
        }
        if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
            $errors['phone'] = 'Nomor telepon tidak valid (6-20 karakter: angka, spasi, +, -, atau tanda kurung).';
        }
        if (!$errors) {
            $pdo->prepare('UPDATE users SET name = ?, phone = ? WHERE id = ?')
                ->execute([$name, $phone !== '' ? $phone : null, $user['id']]);
            log_activity((int) $user['id'], 'profile_updated', 'Profil diperbarui');
            flash_set('success', 'Profil berhasil diperbarui.');
            redirect('profile.php');
        }
    } elseif ($action === 'password') {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $current = is_string($current) ? $current : '';
        $new     = is_string($new) ? $new : '';
        $confirm = is_string($confirm) ? $confirm : '';

        $row = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $row->execute([$user['id']]);
        $hash = (string) $row->fetchColumn();

        if ($current === '' || !password_verify($current, $hash)) {
            $pwErrors['current_password'] = 'Password saat ini salah.';
        }
        if (mb_strlen($new) < MIN_PASSWORD_LENGTH) {
            $pwErrors['new_password'] = 'Password baru minimal ' . MIN_PASSWORD_LENGTH . ' karakter.';
        } elseif ($new === $current) {
            $pwErrors['new_password'] = 'Password baru harus berbeda dari password saat ini.';
        }
        if ($new !== $confirm) {
            $pwErrors['confirm_password'] = 'Konfirmasi password tidak sama.';
        }
        if (!$pwErrors) {
            $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            log_activity((int) $user['id'], 'password_changed', 'Password diubah oleh pengguna');
            flash_set('success', 'Password berhasil diubah.');
            redirect('profile.php');
        }
    }
}

$stmt = $pdo->prepare('SELECT employee_id, name, username, role, department, phone, created_at FROM users WHERE id = ?');
$stmt->execute([$user['id']]);
$me = $stmt->fetch();

$pageTitle   = 'Profil dan Password';
$activeMenu  = 'profile';
$breadcrumbs = [['Beranda', home_path($user['role'])], ['Profil', null]];
require ROOT_PATH . '/includes/header.php';

$isEmployee = $user['role'] === 'employee';
?>
<?php if ($isEmployee): ?><div class="container page-section"><h1 class="page-title mb-3"><?= e($pageTitle) ?></h1><?php endif; ?>
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card h-100">
            <div class="card-header">Data profil</div>
            <div class="card-body">
                <form method="post" novalidate data-once>
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="profile">
                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label class="form-label">ID pegawai</label>
                            <input type="text" class="form-control" value="<?= e($me['employee_id']) ?>" disabled>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control" value="<?= e($me['username']) ?>" disabled>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Role</label>
                            <input type="text" class="form-control" value="<?= e(role_label($me['role'])) ?>" disabled>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label">Unit kerja</label>
                            <input type="text" class="form-control" value="<?= e($me['department']) ?>" disabled>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="name">Nama lengkap</label>
                            <input type="text" class="form-control<?= isset($errors['name']) ? ' is-invalid' : '' ?>" id="name" name="name" maxlength="100" required
                                   value="<?= old('name', $me['name']) ?>">
                            <?php if (isset($errors['name'])): ?><div class="invalid-feedback"><?= e($errors['name']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="phone">Nomor telepon</label>
                            <input type="text" class="form-control<?= isset($errors['phone']) ? ' is-invalid' : '' ?>" id="phone" name="phone" maxlength="20"
                                   value="<?= old('phone', (string) $me['phone']) ?>">
                            <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
                        </div>
                    </div>
                    <p class="form-text mt-3 mb-3">ID pegawai, username, role, dan unit kerja hanya dapat diubah oleh admin.</p>
                    <button type="submit" class="btn btn-primary">Simpan profil</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-6" id="password">
        <div class="card h-100">
            <div class="card-header">Ubah password</div>
            <div class="card-body">
                <form method="post" novalidate data-once autocomplete="off">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="mb-3">
                        <label class="form-label" for="current_password">Password saat ini</label>
                        <input type="password" class="form-control<?= isset($pwErrors['current_password']) ? ' is-invalid' : '' ?>" id="current_password" name="current_password" autocomplete="current-password" required>
                        <?php if (isset($pwErrors['current_password'])): ?><div class="invalid-feedback"><?= e($pwErrors['current_password']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="new_password">Password baru</label>
                        <input type="password" class="form-control<?= isset($pwErrors['new_password']) ? ' is-invalid' : '' ?>" id="new_password" name="new_password" autocomplete="new-password" minlength="<?= (int) MIN_PASSWORD_LENGTH ?>" required>
                        <div class="form-text">Minimal <?= (int) MIN_PASSWORD_LENGTH ?> karakter.</div>
                        <?php if (isset($pwErrors['new_password'])): ?><div class="invalid-feedback d-block"><?= e($pwErrors['new_password']) ?></div><?php endif; ?>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="confirm_password">Ulangi password baru</label>
                        <input type="password" class="form-control<?= isset($pwErrors['confirm_password']) ? ' is-invalid' : '' ?>" id="confirm_password" name="confirm_password" autocomplete="new-password" required>
                        <?php if (isset($pwErrors['confirm_password'])): ?><div class="invalid-feedback"><?= e($pwErrors['confirm_password']) ?></div><?php endif; ?>
                    </div>
                    <button type="submit" class="btn btn-primary">Ubah password</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php if ($isEmployee): ?></div><?php endif; ?>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
