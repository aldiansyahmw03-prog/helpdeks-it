<?php
/** Tambah atau edit pengguna (edit jika ada ?id=). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$id      = get_int('id');
$editing = $id > 0;
$target  = ['employee_id' => '', 'name' => '', 'username' => '', 'role' => 'employee', 'department' => '', 'phone' => '', 'is_active' => 1];

if ($editing) {
    $stmt = $pdo->prepare('SELECT id, employee_id, name, username, role, department, phone, is_active FROM users WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        abort(404, 'Pengguna tidak ditemukan.');
    }
    $target = $found;
}
$isSelf = $editing && $id === (int) $user['id'];
$errors = [];

if (is_post()) {
    csrf_verify();
    $employeeId = post_str('employee_id');
    $name       = post_str('name');
    $username   = post_str('username');
    $password   = $_POST['password'] ?? '';
    $password   = is_string($password) ? $password : '';
    $role       = post_str('role');
    $department = post_str('department');
    $phone      = post_str('phone');
    $isActive   = isset($_POST['is_active']) ? 1 : 0;

    // Admin tidak boleh mengubah role atau menonaktifkan akunnya sendiri (supaya tidak terkunci)
    if ($isSelf) {
        $role     = $target['role'];
        $isActive = 1;
    }

    if (!preg_match('/^[A-Za-z0-9._-]{3,30}$/', $employeeId)) {
        $errors['employee_id'] = 'ID pegawai 3-30 karakter: huruf, angka, titik, garis bawah, atau strip.';
    }
    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors['name'] = 'Nama harus 3 sampai 100 karakter.';
    }
    if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $errors['username'] = 'Username 3-50 karakter: huruf, angka, titik, garis bawah, atau strip (tanpa spasi).';
    }
    if (!isset(ROLE_LABELS[$role])) {
        $errors['role'] = 'Pilih role pengguna.';
    }
    if (mb_strlen($department) < 2 || mb_strlen($department) > 100) {
        $errors['department'] = 'Unit kerja harus 2 sampai 100 karakter.';
    }
    if ($phone !== '' && !preg_match('/^[0-9+\-\s()]{6,20}$/', $phone)) {
        $errors['phone'] = 'Nomor telepon tidak valid.';
    }
    if (!$editing && mb_strlen($password) < MIN_PASSWORD_LENGTH) {
        $errors['password'] = 'Password minimal ' . MIN_PASSWORD_LENGTH . ' karakter.';
    } elseif ($editing && $password !== '' && mb_strlen($password) < MIN_PASSWORD_LENGTH) {
        $errors['password'] = 'Password baru minimal ' . MIN_PASSWORD_LENGTH . ' karakter (kosongkan jika tidak diubah).';
    }

    // ID pegawai dan username harus unik
    if (!isset($errors['employee_id'])) {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE employee_id = ? AND id <> ?');
        $dup->execute([$employeeId, $id]);
        if ((int) $dup->fetchColumn() > 0) { $errors['employee_id'] = 'ID pegawai sudah dipakai pengguna lain.'; }
    }
    if (!isset($errors['username'])) {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?');
        $dup->execute([$username, $id]);
        if ((int) $dup->fetchColumn() > 0) { $errors['username'] = 'Username sudah dipakai pengguna lain.'; }
    }

    if (!$errors) {
        try {
            if ($editing) {
                $sql = 'UPDATE users SET employee_id = ?, name = ?, username = ?, role = ?, department = ?, phone = ?, is_active = ?';
                $params = [$employeeId, $name, $username, $role, $department, $phone !== '' ? $phone : null, $isActive];
                if ($password !== '') {
                    $sql .= ', password = ?';
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id = ?';
                $params[] = $id;
                $pdo->prepare($sql)->execute($params);

                log_activity((int) $user['id'], 'user_updated', 'Data pengguna ' . $username . ' diperbarui' . ($password !== '' ? ' (password direset)' : ''));
                if ((int) $target['is_active'] !== $isActive) {
                    log_activity((int) $user['id'], $isActive ? 'user_activated' : 'user_deactivated', 'Akun ' . $username . ($isActive ? ' diaktifkan' : ' dinonaktifkan'));
                }
                flash_set('success', 'Data pengguna berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO users (employee_id, name, username, password, role, department, phone, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
                    ->execute([$employeeId, $name, $username, password_hash($password, PASSWORD_DEFAULT), $role, $department, $phone !== '' ? $phone : null, $isActive]);
                log_activity((int) $user['id'], 'user_created', 'Pengguna ' . $username . ' (' . role_label($role) . ') dibuat');
                flash_set('success', 'Pengguna baru berhasil ditambahkan.');
            }
            redirect('admin/users/index.php');
        } catch (PDOException $e) {
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }
            $errors['username'] = 'ID pegawai atau username sudah dipakai pengguna lain.';
        }
    }
    // Validasi gagal: tampilkan kembali isian
    $target = ['employee_id' => $employeeId, 'name' => $name, 'username' => $username, 'role' => $role, 'department' => $department, 'phone' => $phone, 'is_active' => $isActive];
}

$pageTitle   = $editing ? 'Edit Pengguna' : 'Tambah Pengguna';
$activeMenu  = 'users';
$breadcrumbs = [['Pengguna', 'admin/users/index.php'], [$pageTitle, null]];
require ROOT_PATH . '/includes/header.php';

$inv = function (string $f) use ($errors) { return isset($errors[$f]) ? ' is-invalid' : ''; };
$fb  = function (string $f) use ($errors) { return isset($errors[$f]) ? '<div class="invalid-feedback">' . e($errors[$f]) . '</div>' : ''; };
?>
<div class="card" style="max-width: 820px;">
    <div class="card-body">
        <?php if ($errors): ?><div class="alert alert-danger">Data belum dapat disimpan. Periksa isian yang ditandai merah.</div><?php endif; ?>
        <form method="post" novalidate data-once autocomplete="off">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="employee_id">ID pegawai <span class="text-danger">*</span></label>
                    <input type="text" class="form-control<?= $inv('employee_id') ?>" id="employee_id" name="employee_id" maxlength="30" required value="<?= e($target['employee_id']) ?>">
                    <?= $fb('employee_id') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="name">Nama lengkap <span class="text-danger">*</span></label>
                    <input type="text" class="form-control<?= $inv('name') ?>" id="name" name="name" maxlength="100" required value="<?= e($target['name']) ?>">
                    <?= $fb('name') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="username">Username <span class="text-danger">*</span></label>
                    <input type="text" class="form-control<?= $inv('username') ?>" id="username" name="username" maxlength="50" required value="<?= e($target['username']) ?>">
                    <?= $fb('username') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="password">Password <?= $editing ? '' : '<span class="text-danger">*</span>' ?></label>
                    <input type="password" class="form-control<?= $inv('password') ?>" id="password" name="password" autocomplete="new-password" <?= $editing ? '' : 'required' ?>>
                    <div class="form-text"><?= $editing ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal ' . (int) MIN_PASSWORD_LENGTH . ' karakter.' ?></div>
                    <?= $fb('password') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="role">Role <span class="text-danger">*</span></label>
                    <select class="form-select<?= $inv('role') ?>" id="role" name="role" <?= $isSelf ? 'disabled' : 'required' ?>>
                        <?php foreach (ROLE_LABELS as $k => $v): ?>
                            <option value="<?= e($k) ?>"<?= $target['role'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?= $fb('role') ?>
                    <?php if ($isSelf): ?><div class="form-text">Anda tidak dapat mengubah role akun Anda sendiri.</div><?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="department">Unit kerja <span class="text-danger">*</span></label>
                    <input type="text" class="form-control<?= $inv('department') ?>" id="department" name="department" maxlength="100" required value="<?= e($target['department']) ?>">
                    <?= $fb('department') ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Nomor telepon</label>
                    <input type="text" class="form-control<?= $inv('phone') ?>" id="phone" name="phone" maxlength="20" value="<?= e((string) $target['phone']) ?>">
                    <?= $fb('phone') ?>
                </div>
                <div class="col-md-6 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= (int) $target['is_active'] === 1 ? ' checked' : '' ?><?= $isSelf ? ' disabled' : '' ?>>
                        <label class="form-check-label" for="is_active">Akun aktif</label>
                    </div>
                </div>
            </div>
            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a class="btn btn-light" href="<?= e(url('admin/users/index.php')) ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
