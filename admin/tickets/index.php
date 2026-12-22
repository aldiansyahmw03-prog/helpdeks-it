<?php
/** Daftar seluruh tiket (admin). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$filters = [
    'q'        => mb_substr(get_str('q'), 0, 100),
    'status'   => isset(STATUS_LABELS[get_str('status')]) ? get_str('status') : '',
    'category' => get_int('category'),
    'priority' => isset(PRIORITY_LABELS[get_str('priority')]) ? get_str('priority') : '',
    'from'     => valid_date(get_str('from')) ? get_str('from') : '',
    'to'       => valid_date(get_str('to')) ? get_str('to') : '',
];
$result     = search_tickets($pdo, $filters, get_int('page', 1));
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY category_name')->fetchAll();

$pageTitle    = 'Daftar Seluruh Tiket';
$pageSubtitle = 'Pantau semua laporan kendala dan proses penanganannya.';
$activeMenu   = 'tickets';
$pageActions  = '<a class="btn btn-primary" href="' . e(url('admin/tickets/create.php')) . '">' . icon('plus-lg', 16) . ' Buat Tiket</a>';
require ROOT_PATH . '/includes/header.php';

$opts = [];
require ROOT_PATH . '/includes/ticket-filters.php';
?>
<div class="card table-card">
    <?php
    $rows = $result['rows'];
    $detailPath = 'admin/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true, 'technician' => true];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
    <div class="table-footer">
        <span><?= e(pagination_info($result['pg'])) ?></span>
        <?= pagination_html($result['pg']) ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
