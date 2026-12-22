<?php
/** Log aktivitas penting (hanya dibaca; tidak ada fitur hapus). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$actionLabels = [
    'login_success'        => 'Login berhasil',
    'login_failed'         => 'Login gagal',
    'logout'               => 'Logout',
    'profile_updated'      => 'Profil diperbarui',
    'password_changed'     => 'Password diubah',
    'user_created'         => 'Pengguna dibuat',
    'user_updated'         => 'Pengguna diperbarui',
    'user_activated'       => 'Akun diaktifkan',
    'user_deactivated'     => 'Akun dinonaktifkan',
    'category_created'     => 'Kategori dibuat',
    'category_updated'     => 'Kategori diperbarui',
    'category_activated'   => 'Kategori diaktifkan',
    'category_deactivated' => 'Kategori dinonaktifkan',
    'report_exported'      => 'Laporan diunduh',
];

$action = get_str('action');
$from   = valid_date(get_str('from')) ? get_str('from') : '';
$to     = valid_date(get_str('to')) ? get_str('to') : '';
$q      = mb_substr(get_str('q'), 0, 100);

$where = [];
$params = [];
if ($action !== '' && isset($actionLabels[$action])) { $where[] = 'l.action = ?'; $params[] = $action; }
if ($from !== '') { $where[] = 'l.created_at >= ?'; $params[] = $from . ' 00:00:00'; }
if ($to !== '')   { $where[] = 'l.created_at <= ?'; $params[] = $to . ' 23:59:59'; }
if ($q !== '')    { $where[] = '(u.name LIKE ? OR u.username LIKE ? OR l.description LIKE ?)'; $like = '%' . like_escape($q) . '%'; array_push($params, $like, $like, $like); }
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count = $pdo->prepare('SELECT COUNT(*) FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id' . $whereSql);
$count->execute($params);
$pg = paginate((int) $count->fetchColumn(), get_int('page', 1), 20);
$stmt = $pdo->prepare('SELECT l.created_at, l.action, l.description, l.ip_address, u.name AS user_name, u.username
                       FROM activity_logs l LEFT JOIN users u ON u.id = l.user_id' . $whereSql
    . ' ORDER BY l.created_at DESC, l.id DESC LIMIT ' . (int) $pg['per_page'] . ' OFFSET ' . (int) $pg['offset']);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$pageTitle    = 'Log Aktivitas';
$pageSubtitle = 'Catatan login dan perubahan pengguna atau kategori. Log tidak dapat dihapus.';
$activeMenu   = 'logs';
require ROOT_PATH . '/includes/header.php';
?>
<form method="get" class="filter-bar no-print">
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <label class="form-label" for="f_q">Cari</label>
            <input type="search" class="form-control" id="f_q" name="q" value="<?= e($q) ?>" placeholder="Nama pengguna atau keterangan" maxlength="100">
        </div>
        <div class="col-12 col-md-4 col-lg-3">
            <label class="form-label" for="f_action">Aktivitas</label>
            <select class="form-select" id="f_action" name="action">
                <option value="">Semua</option>
                <?php foreach ($actionLabels as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= $action === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label" for="f_from">Dari tanggal</label>
            <input type="date" class="form-control" id="f_from" name="from" value="<?= e($from) ?>">
        </div>
        <div class="col-6 col-md-4 col-lg-2">
            <label class="form-label" for="f_to">Sampai tanggal</label>
            <input type="date" class="form-control" id="f_to" name="to" value="<?= e($to) ?>">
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
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>Alamat IP</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5"><div class="empty-state"><?= icon('inbox', 28) ?><div class="mt-2">Tidak ada log yang cocok.</div></div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-nowrap"><?= e(format_datetime($r['created_at'])) ?></td>
                    <td><?= $r['user_name'] ? e($r['user_name']) . ' <span class="text-secondary">(' . e($r['username']) . ')</span>' : '<span class="text-secondary">-</span>' ?></td>
                    <td class="text-nowrap"><?= e($actionLabels[$r['action']] ?? $r['action']) ?></td>
                    <td><?= e($r['description'] ?? '') ?></td>
                    <td class="text-nowrap"><?= e($r['ip_address'] ?? '-') ?></td>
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
