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
    if ($action === 'take') {
        $res = take_ticket($pdo, $id, $user, post_str('priority') ?: null);
        $okMsg = 'Tiket diterima dan kini berstatus Diproses.';
    } elseif ($action === 'note') {
        $res = add_inspection_note($pdo, $id, $user, post_str('note'));
        $okMsg = 'Catatan pemeriksaan disimpan.';
    } elseif ($action === 'complete') {
        $res = complete_ticket($pdo, $id, $user, post_str('result'));
        $okMsg = 'Tiket ditandai selesai.';
    } elseif ($action === 'priority') {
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
    <?php if ($ticket['status'] === 'pending'): ?>
        <div class="card mb-3"><div class="card-header">Tindakan Admin</div><div class="card-body">
            <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="action" value="take">
                <label class="form-label">Prioritas tiket</label><select class="form-select mb-3" name="priority">
                <?php foreach (PRIORITY_LABELS as $k => $v): ?><option value="<?= e($k) ?>"<?= $ticket['priority'] === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
                <button class="btn btn-primary w-100">Terima dan proses tiket</button>
            </form><hr><?php render_reject_form($ticket); ?>
        </div></div>
    <?php elseif ($ticket['status'] === 'in_progress'): ?>
        <div class="card mb-3"><div class="card-header">Penanganan Admin</div><div class="card-body">
            <form method="post" data-once><?= csrf_field() ?><input type="hidden" name="action" value="note"><textarea class="form-control mb-3" name="note" rows="3" required placeholder="Catatan pemeriksaan"><?= old('note') ?></textarea><button class="btn btn-outline-primary w-100">Simpan catatan</button></form><hr>
            <form method="post" data-confirm="Tandai tiket ini selesai?"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><textarea class="form-control mb-3" name="result" rows="3" required placeholder="Hasil penanganan"><?= old('result') ?></textarea><button class="btn btn-success w-100">Tandai selesai</button></form><hr><?php render_reject_form($ticket); ?>
        </div></div>
    <?php endif; ?>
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
