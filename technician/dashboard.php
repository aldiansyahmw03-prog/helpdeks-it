<?php
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('technician');
$pdo = db();

$counts = ticket_counts($pdo);
$urgent = urgent_open_count($pdo);
$mine   = ticket_counts($pdo, ['handled_by' => (int) $user['id']]);
$avg    = average_resolution_minutes($pdo, ['handled_by' => (int) $user['id']]);
$recent = search_tickets($pdo, [], 1, 8)['rows'];

$pageTitle    = 'Dashboard Teknisi';
$pageSubtitle = 'Ringkasan tiket masuk dan penanganan Anda.';
$activeMenu   = 'dashboard';
require ROOT_PATH . '/includes/header.php';

$stats = [
    ['Total tiket masuk', $counts['total'],       'ticket-detailed', '',               'technician/tickets/index.php'],
    ['Menunggu',          $counts['pending'],     'hourglass-split', 'tone-warning',   'technician/tickets/index.php?status=pending'],
    ['Diproses',          $counts['in_progress'], 'arrow-clockwise', '',               'technician/tickets/index.php?status=in_progress'],
    ['Selesai',           $counts['completed'],   'check-circle',    'tone-success',   'technician/tickets/index.php?status=completed'],
    ['Mendesak (belum selesai)', $urgent,         'exclamation-triangle', 'tone-danger', 'technician/tickets/index.php?priority=urgent'],
];
?>
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-3">
    <?php foreach ($stats as $s): ?>
        <div class="col">
            <a class="card stat-card <?= e($s[3]) ?> text-decoration-none" href="<?= e(url($s[4])) ?>">
                <span class="stat-icon"><?= icon($s[2], 20) ?></span>
                <span>
                    <span class="stat-value d-block"><?= (int) $s[1] ?></span>
                    <span class="stat-label"><?= e($s[0]) ?></span>
                </span>
            </a>
        </div>
    <?php endforeach; ?>
</div>

<div class="card mb-3">
    <div class="card-header">Statistik penanganan saya</div>
    <div class="card-body">
        <div class="row g-3 text-center text-sm-start">
            <div class="col-6 col-md-3"><div class="stat-label">Sedang saya tangani</div><div class="stat-value"><?= (int) $mine['in_progress'] ?></div></div>
            <div class="col-6 col-md-3"><div class="stat-label">Selesai saya tangani</div><div class="stat-value"><?= (int) $mine['completed'] ?></div></div>
            <div class="col-6 col-md-3"><div class="stat-label">Ditolak</div><div class="stat-value"><?= (int) $mine['rejected'] ?></div></div>
            <div class="col-6 col-md-3"><div class="stat-label">Rata-rata waktu penyelesaian</div><div class="stat-value fs-4"><?= e(format_duration($avg)) ?></div></div>
        </div>
    </div>
</div>

<div class="card table-card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Tiket terbaru</span>
        <a class="small" href="<?= e(url('technician/tickets/index.php')) ?>">Lihat semua</a>
    </div>
    <?php
    $rows = $recent;
    $detailPath = 'technician/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
