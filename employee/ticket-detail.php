<?php
/** Detail tiket untuk karyawan (hanya tiket miliknya). Catatan teknis internal tidak ditampilkan. */
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('employee');
$pdo = db();

$ticket = get_ticket($pdo, get_int('id'));
// Tiket milik orang lain diperlakukan seperti tidak ada (tidak membocorkan keberadaannya)
if (!$ticket || !can_view_ticket($user, $ticket)) {
    abort(404, 'Tiket tidak ditemukan.');
}
$history = get_ticket_history($pdo, (int) $ticket['id'], false);

$pageTitle  = 'Detail Tiket';
$activeMenu = 'my-tickets';
$isIT       = false;
require ROOT_PATH . '/includes/header.php';
?>
<div class="container page-section">
    <a class="btn btn-sm btn-light mb-3 no-print" href="<?= e(url('employee/my-tickets.php')) ?>"><?= icon('arrow-left', 14) ?> Kembali ke Tiket Saya</a>
    <?php require ROOT_PATH . '/includes/ticket-detail.php'; ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
