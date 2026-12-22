<?php
/** Manajemen pengguna: daftar, cari, aktifkan/nonaktifkan. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

// Aktifkan / nonaktifkan akun
if (is_post()) {
    csrf_verify();
    if (post_str('action') === 'toggle') {
        $targetId = (int) post_str('id');
        $stmt = $pdo->prepare('SELECT id, name, username, is_active FROM users WHERE id = ?');
        $stmt->execute([$targetId]);
        $target = $stmt->fetch();
        if (!$target) {
            flash_set('danger', 'Pengguna tidak ditemukan.');
        } elseif ((int) $target['id'] === (int) $user['id']) {
            flash_set('danger', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        } else {
            $new = (int) $target['is_active'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$new, $targetId]);
            log_activity((int) $user['id'], $new ? 'user_activated' : 'user_deactivated', 'Akun ' . $target['username'] . ($new ? ' diaktifkan' : ' dinonaktifkan'));
            flash_set('success', 'Akun ' . $target['name'] . ($new ? ' diaktifkan.' : ' dinonaktifkan.'));
        }
    }
    redirect('admin/users/index.php' . ($_GET ? '?' . http_build_query($_GET) : ''));
}

$q      = mb_substr(get_str('q'), 0, 100);
$role   = isset(ROLE_LABELS[get_str('role')]) ? get_str('role') : '';
$active = in_array(get_str('active'), ['0', '1'], true) ? get_str('active') : '';

$where = [];
$params = [];
if ($q !== '') {
    $like = '%' . like_escape($q) . '%';
    $where[] = '(name LIKE ? OR username LIKE ? OR employee_id LIKE ? OR department LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
if ($role !== '')   { $where[] = 'role = ?';      $params[] = $role; }
if ($active !== '') { $where[] = 'is_active = ?'; $params[] = (int) $active; }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count = $pdo->prepare('SELECT COUNT(*) FROM users' . $whereSql);
$count->execute($params);
$pg = paginate((int) $count->fetchColumn(), get_int('page', 1));
$stmt = $pdo->prepare('SELECT id, employee_id, name, username, role, department, is_active FROM users' . $whereSql
    . ' ORDER BY is_active DESC, role, name LIMIT ' . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset']);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle    = 'Manajemen Pengguna';
$pageSubtitle = 'Kelola akun karyawan, teknisi, dan admin.';
$activeMenu   = 'users';
$pageActions  = '<a class="btn btn-primary" href="' . e(url('admin/users/form.php')) . '">' . icon('plus-lg', 16) . ' Tambah Pengguna</a>';
require ROOT_PATH . '/includes/header.php';
?>
<form method="get" class="filter-bar no-print">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-4">
            <label class="form-label" for="f_q">Cari</label>
            <input type="search" class="form-control" id="f_q" name="q" value="<?= e($q) ?>" placeholder="Nama, username, ID pegawai, atau unit kerja" maxlength="100">
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="f_role">Role</label>
            <select class="form-select" id="f_role" name="role">
                <option value="">Semua</option>
                <?php foreach (ROLE_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= $role === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-lg-2">
            <label class="form-label" for="f_active">Status akun</label>
            <select class="form-select" id="f_active" name="active">
                <option value="">Semua</option>
                <option value="1"<?= $active === '1' ? ' selected' : '' ?>>Aktif</option>
                <option value="0"<?= $active === '0' ? ' selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-12 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary"><?= icon('search', 16) ?> Terapkan</button>
            <a class="btn btn-light" href="?">Reset</a>
        </div>
    </div>
</form>

<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr><th>ID Pegawai</th><th>Nama</th><th>Username</th><th>Role</th><th>Unit kerja</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7"><div class="empty-state"><?= icon('inbox', 28) ?><div class="mt-2">Tidak ada pengguna yang cocok.</div></div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <?php $isSelf = (int) $r['id'] === (int) $user['id']; ?>
                <tr>
                    <td class="text-nowrap"><?= e($r['employee_id']) ?></td>
                    <td class="fw-medium"><?= e($r['name']) ?><?= $isSelf ? ' <span class="text-secondary fw-normal">(Anda)</span>' : '' ?></td>
                    <td><?= e($r['username']) ?></td>
                    <td><?= e(role_label($r['role'])) ?></td>
                    <td><?= e($r['department']) ?></td>
                    <td><?= active_badge((int) $r['is_active'] === 1) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/users/form.php?id=' . (int) $r['id'])) ?>">Edit</a>
                        <?php if (!$isSelf): ?>
                            <form method="post" class="d-inline"
                                  data-confirm="<?= (int) $r['is_active'] === 1 ? 'Nonaktifkan akun ' . e($r['name']) . '? Pengguna tidak dapat login lagi, riwayat tiketnya tetap tersimpan.' : 'Aktifkan kembali akun ' . e($r['name']) . '?' ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                                <button type="submit" class="btn btn-sm <?= (int) $r['is_active'] === 1 ? 'btn-outline-secondary' : 'btn-outline-primary' ?>">
                                    <?= (int) $r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="table-footer">
        <span><?= e(pagination_info($pg)) ?></span>
        <?= pagination_html($pg) ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
