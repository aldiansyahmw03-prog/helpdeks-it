<?php
/** Detail tiket untuk admin: memantau, mengatur prioritas, dan menolak tiket. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
require_once ROOT_PATH . '/includes/ticket-actions.php';
$pdo = db();
$id  = get_int('id');

if (is_post()) {
    csrf_verify();
    $action = post_str('action');
    if ($action === 'priority') {
        $res   = set_priority($pdo, $id, $user, post_str('priority'));
        $okMsg = 'Prioritas tiket diperbarui.';
    } elseif ($action === 'reject') {
        $res   = reject_ticket($pdo, $id, $user, post_str('reason'));
        $okMsg = 'Tiket ditolak.';
    } else {
        abort(400, 'Tindakan tidak dikenal.');
    }
    if ($res['ok']) {
        flash_set('success', $okMsg);
        redirect('admin/tickets/detail.php?id=' . $id);
    }
    flash_set('danger', $res['error']);
}

$ticket = get_ticket($pdo, $id);
if (!$ticket) {
    abort(404, 'Tiket tidak ditemukan.');
}
$history = get_ticket_history($pdo, $id, true);
$isIT    = true;

ob_start();
if (!is_final_status($ticket['status'])): ?>
    <div class="card mb-3">
        <div class="card-body"><?php render_priority_form($ticket); ?></div>
    </div>
    <div class="card mb-3">
        <div class="card-body">
            <?php render_reject_form($ticket); ?>
            <div class="form-text mt-2">Status Diproses dan Selesai dikerjakan oleh teknisi.</div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-secondary">
        Tiket ini sudah <?= $ticket['status'] === 'completed' ? 'selesai' : 'ditolak' ?> dan tidak dapat diubah lagi.
    </div>
<?php endif;
$sideExtra = ob_get_clean();

$pageTitle   = 'Detail Tiket';
$activeMenu  = 'tickets';
$breadcrumbs = [['Tiket', 'admin/tickets/index.php'], [$ticket['ticket_number'], null]];
require ROOT_PATH . '/includes/header.php';
require ROOT_PATH . '/includes/ticket-detail.php';
require ROOT_PATH . '/includes/footer.php';
