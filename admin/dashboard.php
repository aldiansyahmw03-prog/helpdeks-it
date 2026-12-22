<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$counts = ticket_counts($pdo);
$users  = $pdo->query("SELECT role, COUNT(*) AS c FROM users WHERE is_active = 1 GROUP BY role")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalUsers = array_sum($users);

// Grafik: jumlah tiket per bulan, 6 bulan terakhir (bulan tanpa tiket tetap ditampilkan = 0)
$months = [];
$months6 = indo_months();
for ($i = 5; $i >= 0; $i--) {
    $ts = strtotime(date('Y-m-01') . " -$i months");
    $months[date('Y-m', $ts)] = ['label' => $months6[(int) date('n', $ts)] . ' ' . date('y', $ts), 'count' => 0];
}
$stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM tickets WHERE created_at >= ? GROUP BY ym");
$stmt->execute([date('Y-m-01', strtotime('-5 months')) . ' 00:00:00']);
foreach ($stmt->fetchAll() as $row) {
    if (isset($months[$row['ym']])) {
        $months[$row['ym']]['count'] = (int) $row['c'];
    }
}
$recent = search_tickets($pdo, [], 1, 8)['rows'];

$pageTitle    = 'Dashboard Admin';
$pageSubtitle = 'Ringkasan pengguna dan seluruh tiket.';
$activeMenu   = 'dashboard';
require ROOT_PATH . '/includes/header.php';

$userStats = [
    ['Total pengguna aktif', $totalUsers,                       'people',       '', 'admin/users/index.php'],
    ['Karyawan',             (int) ($users['employee'] ?? 0),   'person',       '', 'admin/users/index.php?role=employee'],
    ['Teknisi',              (int) ($users['technician'] ?? 0), 'person-badge', '', 'admin/users/index.php?role=technician'],
];
$ticketStats = [
    ['Total tiket', $counts['total'],       'ticket-detailed', '',             'admin/tickets/index.php'],
    ['Menunggu',    $counts['pending'],     'hourglass-split', 'tone-warning', 'admin/tickets/index.php?status=pending'],
    ['Diproses',    $counts['in_progress'], 'arrow-clockwise', '',             'admin/tickets/index.php?status=in_progress'],
    ['Selesai',     $counts['completed'],   'check-circle',    'tone-success', 'admin/tickets/index.php?status=completed'],
    ['Ditolak',     $counts['rejected'],    'x-circle',        'tone-danger',  'admin/tickets/index.php?status=rejected'],
];
?>
<div class="row row-cols-1 row-cols-sm-3 g-3 mb-3">
    <?php foreach ($userStats as $s): ?>
        <div class="col">
            <a class="card stat-card <?= e($s[3]) ?> text-decoration-none" href="<?= e(url($s[4])) ?>">
                <span class="stat-icon"><?= icon($s[2], 20) ?></span>
                <span><span class="stat-value d-block"><?= (int) $s[1] ?></span><span class="stat-label"><?= e($s[0]) ?></span></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <?php foreach ($ticketStats as $s): ?>
        <div class="col">
            <a class="card stat-card <?= e($s[3]) ?> text-decoration-none" href="<?= e(url($s[4])) ?>">
                <span class="stat-icon"><?= icon($s[2], 20) ?></span>
                <span><span class="stat-value d-block"><?= (int) $s[1] ?></span><span class="stat-label"><?= e($s[0]) ?></span></span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-7">
        <div class="card h-100">
            <div class="card-header">Tiket per bulan (6 bulan terakhir)</div>
            <div class="card-body">
                <?= bar_chart_html(array_column($months, 'label'), array_column($months, 'count'), 'Belum ada tiket dalam 6 bulan terakhir') ?>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card h-100">
            <div class="card-header">Komposisi status tiket</div>
            <div class="card-body">
                <?php $maxStatus = max(1, $counts['pending'], $counts['in_progress'], $counts['completed'], $counts['rejected']); ?>
                <?php foreach (STATUS_LABELS as $k => $label): ?>
                    <div class="progress-row">
                        <span class="progress-name"><?= e($label) ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= (int) round($counts[$k] / $maxStatus * 100) ?>%"></div></div>
                        <span class="progress-num"><?= (int) $counts[$k] ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if ($counts['total'] === 0): ?><div class="text-secondary small mt-2">Belum ada tiket.</div><?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Laporan terbaru</span>
        <a class="small" href="<?= e(url('admin/tickets/index.php')) ?>">Lihat semua</a>
    </div>
    <?php
    $rows = $recent;
    $detailPath = 'admin/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
