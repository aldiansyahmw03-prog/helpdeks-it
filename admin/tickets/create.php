<?php
/** Admin membuat tiket (misalnya laporan yang diterima lewat telepon). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$categories = $pdo->query('SELECT id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name')->fetchAll();
$errors = [];

if (is_post()) {
    csrf_verify();
    // Tiket admin dibuat atas nama admin yang sedang login.
    $reporterId = (int) $user['id'];
    $result = create_ticket($pdo, $reporterId, $_POST, $_FILES['attachment'] ?? null);
    if ($result['ok']) {
        flash_set('success', 'Tiket ' . $result['ticket_number'] . ' berhasil dibuat.');
        redirect('admin/tickets/detail.php?id=' . $result['id']);
    }
    $errors = $result['errors'];
}

$pageTitle   = 'Buat Tiket';
$activeMenu  = 'tickets';
$showDateTime = true;
$breadcrumbs = [['Tiket', 'admin/tickets/index.php'], ['Buat Tiket', null]];
require ROOT_PATH . '/includes/header.php';

ob_start(); ?>
    <div class="mb-3">
        <label class="form-label">Pelapor</label>
        <input type="text" class="form-control" value="<?= e($user['name']) ?> (Admin)" disabled>
        <div class="form-text">Tiket akan tercatat atas nama admin yang sedang login.</div>
    </div>
<?php $extraFields = ob_get_clean(); ?>
<div class="card" style="max-width: 760px;">
    <div class="card-body">
        <?php require ROOT_PATH . '/includes/ticket-form.php'; ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
