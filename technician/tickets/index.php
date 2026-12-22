<?php
/** Daftar tiket untuk teknisi: semua, menunggu, diproses, selesai, ditolak. */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('technician');
$pdo = db();

$status = isset(STATUS_LABELS[get_str('status')]) ? get_str('status') : '';
$filters = [
    'q'        => mb_substr(get_str('q'), 0, 100),
    'status'   => $status,
    'category' => get_int('category'),
    'priority' => isset(PRIORITY_LABELS[get_str('priority')]) ? get_str('priority') : '',
    'from'     => valid_date(get_str('from')) ? get_str('from') : '',
    'to'       => valid_date(get_str('to')) ? get_str('to') : '',
    // Tiket menunggu diurutkan dari prioritas tertinggi dan yang paling lama
    'sort'     => $status === 'pending' ? 'priority' : '',
];
$result     = search_tickets($pdo, $filters, get_int('page', 1));
$counts     = ticket_counts($pdo);
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();

$titles = ['' => 'Semua Tiket', 'pending' => 'Tiket Menunggu', 'in_progress' => 'Tiket Diproses', 'completed' => 'Tiket Selesai', 'rejected' => 'Tiket Ditolak'];
$menus  = ['' => 'tickets-all', 'pending' => 'tickets-pending', 'in_progress' => 'tickets-progress', 'completed' => 'tickets-done', 'rejected' => 'tickets-all'];
$pageTitle  = $titles[$status];
$activeMenu = $menus[$status];
require ROOT_PATH . '/includes/header.php';

$tabs = ['' => ['Semua', $counts['total']], 'pending' => ['Menunggu', $counts['pending']], 'in_progress' => ['Diproses', $counts['in_progress']],
         'completed' => ['Selesai', $counts['completed']], 'rejected' => ['Ditolak', $counts['rejected']]];
?>
<div class="status-tabs no-print">
    <?php foreach ($tabs as $key => $tab): ?>
        <a class="status-tab<?= $status === (string) $key ? ' active' : '' ?>" href="?<?= e(http_build_query(array_filter(['status' => $key], 'strlen'))) ?>">
            <?= e($tab[0]) ?><span class="tab-count"><?= (int) $tab[1] ?></span>
        </a>
    <?php endforeach; ?>
</div>

<?php
$opts = ['status' => false];
require ROOT_PATH . '/includes/ticket-filters.php';
?>
<div class="card table-card">
    <?php
    $rows = $result['rows'];
    $detailPath = 'technician/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true, 'technician' => true];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
    <div class="table-footer">
        <span><?= e(pagination_info($result['pg'])) ?></span>
        <?= pagination_html($result['pg']) ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
