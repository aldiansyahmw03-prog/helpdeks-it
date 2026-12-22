<?php
/** Detail tiket untuk teknisi, lengkap dengan tindakan: ambil, catat, prioritas, selesaikan, tolak. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('technician');
require_once ROOT_PATH . '/includes/ticket-actions.php';
$pdo = db();
$id  = get_int('id');

if (is_post()) {
    csrf_verify();
    $action = post_str('action');
    $okMsg  = '';
    switch ($action) {
        case 'take':
            $priority = post_str('priority');
            $res = take_ticket($pdo, $id, $user, $priority !== '' ? $priority : null);
            $okMsg = 'Tiket berhasil diambil dan kini berstatus Diproses.';
            break;
        case 'note':
            $res = add_inspection_note($pdo, $id, $user, post_str('note'));
            $okMsg = 'Catatan pemeriksaan disimpan.';
            break;
        case 'priority':
            $res = set_priority($pdo, $id, $user, post_str('priority'));
            $okMsg = 'Prioritas tiket diperbarui.';
            break;
        case 'complete':
            $res = complete_ticket($pdo, $id, $user, post_str('result'));
            $okMsg = 'Tiket ditandai selesai.';
            break;
        case 'reject':
            $res = reject_ticket($pdo, $id, $user, post_str('reason'));
            $okMsg = 'Tiket ditolak.';
            break;
        default:
            abort(400, 'Tindakan tidak dikenal.');
    }
    if ($res['ok']) {
        flash_set('success', $okMsg);
        redirect('technician/tickets/detail.php?id=' . $id);
    }
    // Gagal: tampilkan pesan dan isian tetap terisi (tidak redirect)
    flash_set('danger', $res['error']);
}

$ticket = get_ticket($pdo, $id);
if (!$ticket) {
    abort(404, 'Tiket tidak ditemukan.');
}
$history  = get_ticket_history($pdo, $id, true);
$isHolder = $ticket['technician_id'] !== null && (int) $ticket['technician_id'] === (int) $user['id'];
$isIT     = true;

// Kolom kanan: panel tindakan sesuai status tiket
ob_start();
if ($ticket['status'] === 'pending'): ?>
    <div class="card mb-3">
        <div class="card-header">Tindakan</div>
        <div class="card-body">
            <form method="post" data-once>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="take">
                <label class="form-label" for="take_priority">Prioritas tiket</label>
                <select class="form-select" id="take_priority" name="priority">
                    <?php foreach (PRIORITY_LABELS as $k => $v): ?>
                        <option value="<?= e($k) ?>"<?= $ticket['priority'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text mb-3">Sesuaikan dengan dampak kendala sebelum tiket diambil.</div>
                <button type="submit" class="btn btn-primary w-100"><?= icon('check-lg', 16) ?> Ambil dan proses tiket</button>
            </form>
            <hr>
            <?php render_reject_form($ticket); ?>
        </div>
    </div>
<?php elseif ($ticket['status'] === 'in_progress' && $isHolder): ?>
    <div class="card mb-3">
        <div class="card-header">Catatan pemeriksaan</div>
        <div class="card-body">
            <form method="post" data-once>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="note">
                <textarea class="form-control" name="note" rows="3" maxlength="2000" required aria-label="Catatan pemeriksaan"
                          placeholder="Tuliskan hasil pemeriksaan atau langkah yang sudah dilakukan"><?= old('note') ?></textarea>
                <div class="form-text mb-3">Catatan ini internal: hanya terlihat oleh teknisi dan admin.</div>
                <button type="submit" class="btn btn-outline-primary w-100">Simpan catatan</button>
            </form>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-body"><?php render_priority_form($ticket); ?></div>
    </div>
    <div class="card mb-3">
        <div class="card-header">Selesaikan tiket</div>
        <div class="card-body">
            <form method="post" data-confirm="Tandai tiket ini selesai? Tiket yang sudah selesai tidak dapat diubah lagi.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="complete">
                <label class="form-label" for="result">Hasil penanganan <span class="text-danger">*</span></label>
                <textarea class="form-control" id="result" name="result" rows="3" maxlength="3000" required
                          placeholder="Jelaskan apa yang sudah dilakukan dan hasilnya"><?= old('result') ?></textarea>
                <div class="form-text mb-3">Hasil ini akan dibaca oleh pelapor.</div>
                <button type="submit" class="btn btn-success w-100"><?= icon('check-circle', 16) ?> Tandai selesai</button>
            </form>
        </div>
    </div>
    <div class="card mb-3">
        <div class="card-body"><?php render_reject_form($ticket); ?></div>
    </div>
<?php elseif ($ticket['status'] === 'in_progress'): ?>
    <div class="alert alert-info">
        Tiket ini sedang ditangani oleh <strong><?= e($ticket['technician_name']) ?></strong>. Anda hanya dapat melihatnya.
    </div>
<?php else: ?>
    <div class="alert alert-secondary">
        Tiket ini sudah <?= $ticket['status'] === 'completed' ? 'selesai' : 'ditolak' ?> dan tidak dapat diubah lagi.
    </div>
<?php endif;
$sideExtra = ob_get_clean();

$pageTitle   = 'Detail Tiket';
$activeMenu  = 'tickets-all';
$breadcrumbs = [['Tiket', 'technician/tickets/index.php'], [$ticket['ticket_number'], null]];
require ROOT_PATH . '/includes/header.php';
require ROOT_PATH . '/includes/ticket-detail.php';
require ROOT_PATH . '/includes/footer.php';
