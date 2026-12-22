<?php
/** Riwayat penanganan: tiket yang sudah selesai atau ditolak dan pernah ditangani teknisi ini. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('technician');
$pdo = db();

$status = in_array(get_str('status'), ['completed', 'rejected'], true) ? get_str('status') : '';
$filters = [
    'q'          => mb_substr(get_str('q'), 0, 100),
    'category'   => get_int('category'),
    'from'       => valid_date(get_str('from')) ? get_str('from') : '',
    'to'         => valid_date(get_str('to')) ? get_str('to') : '',
    'handled_by' => (int) $user['id'],
    'status'     => $status,
];
if ($status === '') {
    $filters['statuses'] = ['completed', 'rejected'];
}
$result     = search_tickets($pdo, $filters, get_int('page', 1));
$mine       = ticket_counts($pdo, ['handled_by' => (int) $user['id']]);
$avg        = average_resolution_minutes($pdo, ['handled_by' => (int) $user['id']]);
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();

$pageTitle    = 'Riwayat Penanganan';
$pageSubtitle = 'Tiket yang pernah Anda tangani dan sudah final.';
$activeMenu   = 'history';
require ROOT_PATH . '/includes/header.php';

$tabs = ['' => ['Semua', $mine['completed'] + $mine['rejected']], 'completed' => ['Selesai', $mine['completed']], 'rejected' => ['Ditolak', $mine['rejected']]];
?>
<div class="row g-3 mb-3">
    <div class="col-sm-6 col-xl-3"><div class="card stat-card tone-success"><span class="stat-icon"><?= icon('check-circle', 20) ?></span><span><span class="stat-value d-block"><?= (int) $mine['completed'] ?></span><span class="stat-label">Tiket selesai</span></span></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card stat-card tone-danger"><span class="stat-icon"><?= icon('x-circle', 20) ?></span><span><span class="stat-value d-block"><?= (int) $mine['rejected'] ?></span><span class="stat-label">Tiket ditolak</span></span></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card stat-card"><span class="stat-icon"><?= icon('clock-history', 20) ?></span><span><span class="stat-value d-block fs-5"><?= e(format_duration($avg)) ?></span><span class="stat-label">Rata-rata waktu penyelesaian</span></span></div></div>
</div>

<div class="status-tabs no-print">
    <?php foreach ($tabs as $key => $tab): ?>
        <a class="status-tab<?= $status === (string) $key ? ' active' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => $key], 'strlen'))) ?>">
            <?= e($tab[0]) ?><span class="tab-count"><?= (int) $tab[1] ?></span>
        </a>
    <?php endforeach; ?>
</div>
<?php
$opts = ['status' => false, 'priority' => false];
require ROOT_PATH . '/includes/ticket-filters.php';
?>
<div class="card table-card">
    <?php
    $rows = $result['rows'];
    $detailPath = 'technician/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
    <div class="table-footer">
        <span><?= e(pagination_info($result['pg'])) ?></span>
        <?= pagination_html($result['pg']) ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
