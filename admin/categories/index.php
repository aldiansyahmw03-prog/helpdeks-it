<?php
/** Manajemen kategori kendala: daftar, aktifkan/nonaktifkan. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

if (is_post()) {
    csrf_verify();
    if (post_str('action') === 'toggle') {
        $targetId = (int) post_str('id');
        $stmt = $pdo->prepare('SELECT id, category_name, is_active FROM categories WHERE id = ?');
        $stmt->execute([$targetId]);
        $cat = $stmt->fetch();
        if (!$cat) {
            flash_set('danger', 'Kategori tidak ditemukan.');
        } else {
            $new = (int) $cat['is_active'] === 1 ? 0 : 1;
            $pdo->prepare('UPDATE categories SET is_active = ? WHERE id = ?')->execute([$new, $targetId]);
            log_activity((int) $user['id'], $new ? 'category_activated' : 'category_deactivated', 'Kategori ' . $cat['category_name'] . ($new ? ' diaktifkan' : ' dinonaktifkan'));
            flash_set('success', 'Kategori ' . $cat['category_name'] . ($new ? ' diaktifkan.' : ' dinonaktifkan.'));
        }
    }
    redirect('admin/categories/index.php');
}

$rows = $pdo->query('SELECT c.id, c.category_name, c.description, c.is_active, c.created_at,
                            (SELECT COUNT(*) FROM tickets t WHERE t.category_id = c.id) AS ticket_count
                     FROM categories c ORDER BY c.is_active DESC, c.category_name')->fetchAll();

$pageTitle    = 'Manajemen Kategori';
$pageSubtitle = 'Kategori nonaktif tidak muncul di formulir laporan baru, tetapi tiket lama tetap menampilkannya.';
$activeMenu   = 'categories';
$pageActions  = '<a class="btn btn-primary" href="' . e(url('admin/categories/form.php')) . '">' . icon('plus-lg', 16) . ' Tambah Kategori</a>';
require ROOT_PATH . '/includes/header.php';
?>
<div class="card table-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Nama kategori</th><th>Deskripsi</th><th class="text-end">Jumlah tiket</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="5"><div class="empty-state"><?= icon('inbox', 28) ?><div class="mt-2">Belum ada kategori.</div></div></td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="fw-medium"><?= e($r['category_name']) ?></td>
                    <td class="text-secondary"><?= e($r['description'] ?? '') ?></td>
                    <td class="text-end"><?= (int) $r['ticket_count'] ?></td>
                    <td><?= active_badge((int) $r['is_active'] === 1) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-primary" href="<?= e(url('admin/categories/form.php?id=' . (int) $r['id'])) ?>">Edit</a>
                        <form method="post" class="d-inline"
                              data-confirm="<?= (int) $r['is_active'] === 1 ? 'Nonaktifkan kategori ' . e($r['category_name']) . '? Kategori ini tidak akan muncul di formulir laporan baru.' : 'Aktifkan kembali kategori ' . e($r['category_name']) . '?' ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="toggle">
                            <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                            <button type="submit" class="btn btn-sm <?= (int) $r['is_active'] === 1 ? 'btn-outline-secondary' : 'btn-outline-primary' ?>">
                                <?= (int) $r['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
