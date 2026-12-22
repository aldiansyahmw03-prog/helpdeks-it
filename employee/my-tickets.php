<?php
/** Tiket Saya: daftar semua laporan milik karyawan yang sedang login (termasuk yang sudah selesai atau ditolak). */
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('employee');
$pdo = db();

$filters = [
    'q'       => mb_substr(get_str('q'), 0, 100),
    'status'  => isset(STATUS_LABELS[get_str('status')]) ? get_str('status') : '',
    'user_id' => (int) $user['id'],   // karyawan hanya boleh melihat tiket miliknya sendiri
];
$result = search_tickets($pdo, $filters, get_int('page', 1));
$counts = ticket_counts($pdo, ['user_id' => (int) $user['id']]);

$pageTitle  = 'Tiket Saya';
$activeMenu = 'my-tickets';
require ROOT_PATH . '/includes/header.php';

$tabs = ['' => ['Semua', $counts['total']], 'pending' => ['Menunggu', $counts['pending']], 'in_progress' => ['Diproses', $counts['in_progress']],
         'completed' => ['Selesai', $counts['completed']], 'rejected' => ['Ditolak', $counts['rejected']]];
?>
<div class="container page-section">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="page-title">Tiket Saya</h1>
            <p class="page-subtitle">Pantau perkembangan laporan kendala yang pernah Anda kirim.</p>
        </div>
        <a class="btn btn-primary" href="<?= e(url('employee/index.php#lapor')) ?>"><?= icon('plus-lg', 16) ?> Lapor Kendala</a>
    </div>

    <div class="status-tabs no-print">
        <?php foreach ($tabs as $key => $tab): ?>
            <a class="status-tab<?= $filters['status'] === (string) $key ? ' active' : '' ?>"
               href="?<?= e(http_build_query(array_filter(['status' => $key, 'q' => $filters['q']], 'strlen'))) ?>">
                <?= e($tab[0]) ?><span class="tab-count"><?= (int) $tab[1] ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <?php
    $opts = ['status' => false, 'priority' => false, 'category' => false, 'dates' => false, 'searchHint' => 'Nomor tiket atau judul laporan'];
    $categories = [];
    require ROOT_PATH . '/includes/ticket-filters.php';
    ?>

    <div class="card table-card">
        <?php
        $rows = $result['rows'];
        $detailPath = 'employee/ticket-detail.php';
        $cols = ['technician' => true];
        require ROOT_PATH . '/includes/ticket-table.php';
        ?>
        <div class="table-footer">
            <span><?= e(pagination_info($result['pg'])) ?></span>
            <?= pagination_html($result['pg']) ?>
        </div>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
