<?php
/** Laporan dan statistik tiket berdasarkan periode (bisa dicetak atau diunduh CSV). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

// Periode: default dari tanggal 1 bulan ini sampai hari ini
$from = valid_date(get_str('from')) ? get_str('from') : date('Y-m-01');
$to   = valid_date(get_str('to')) ? get_str('to') : date('Y-m-d');
if ($from > $to) {
    [$from, $to] = [$to, $from];
}
$rangeNote = '';
if ((strtotime($to) - strtotime($from)) > 366 * 86400) {
    $from = date('Y-m-d', strtotime($to . ' -366 days'));
    $rangeNote = 'Periode dibatasi maksimal 1 tahun.';
}
$start = $from . ' 00:00:00';
$end   = $to . ' 23:59:59';

/* ---------- Unduh CSV ---------- */
if (get_str('export') === 'csv') {
    $detail = $pdo->prepare(
        'SELECT t.ticket_number, t.title, c.category_name, r.name AS reporter, r.department, t.priority, t.status,
                tech.name AS technician, t.created_at, t.completed_at
         FROM tickets t JOIN categories c ON c.id = t.category_id JOIN users r ON r.id = t.user_id
         LEFT JOIN users tech ON tech.id = t.technician_id
         WHERE t.created_at BETWEEN ? AND ? ORDER BY t.created_at ASC LIMIT 5000'
    );
    $detail->execute([$start, $end]);

    // Cegah "CSV injection": sel yang diawali = + - @ diberi tanda petik
    $safe = function ($v) {
        $v = (string) $v;
        return ($v !== '' && strpos("=+-@\t\r", $v[0]) !== false) ? "'" . $v : $v;
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="laporan-tiket-' . $from . '_sd_' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // agar Excel membaca UTF-8 dengan benar
    fputcsv($out, ['No. Tiket', 'Judul', 'Kategori', 'Pelapor', 'Unit Kerja', 'Prioritas', 'Status', 'Teknisi', 'Dibuat', 'Selesai', 'Lama Penyelesaian (menit)']);
    foreach ($detail->fetchAll() as $r) {
        $minutes = $r['completed_at'] ? (int) round((strtotime($r['completed_at']) - strtotime($r['created_at'])) / 60) : '';
        fputcsv($out, [$r['ticket_number'], $safe($r['title']), $safe($r['category_name']), $safe($r['reporter']), $safe($r['department']),
            priority_label($r['priority']), status_label($r['status']), $safe($r['technician'] ?? ''), $r['created_at'], $r['completed_at'] ?? '', $minutes]);
    }
    fclose($out);
    log_activity((int) $user['id'], 'report_exported', 'Laporan CSV periode ' . $from . ' s.d. ' . $to);
    exit;
}

/* ---------- Data laporan ---------- */
$counts = ticket_counts($pdo, ['from' => $from, 'to' => $to]);
$avg    = average_resolution_minutes($pdo, ['from' => $from, 'to' => $to]);

$stmt = $pdo->prepare('SELECT c.category_name AS name, COUNT(*) AS c FROM tickets t JOIN categories c ON c.id = t.category_id
                       WHERE t.created_at BETWEEN ? AND ? GROUP BY c.id, c.category_name ORDER BY c DESC');
$stmt->execute([$start, $end]);
$byCategory = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT priority, COUNT(*) AS c FROM tickets WHERE created_at BETWEEN ? AND ? GROUP BY priority');
$stmt->execute([$start, $end]);
$prioMap = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

$stmt = $pdo->prepare(
    "SELECT u.name, COUNT(*) AS total,
            SUM(t.status = 'in_progress') AS in_progress,
            SUM(t.status = 'completed') AS completed,
            SUM(t.status = 'rejected') AS rejected,
            AVG(CASE WHEN t.status = 'completed' THEN TIMESTAMPDIFF(MINUTE, t.created_at, t.completed_at) END) AS avg_minutes
     FROM tickets t JOIN users u ON u.id = t.technician_id
     WHERE t.created_at BETWEEN ? AND ? GROUP BY u.id, u.name ORDER BY total DESC"
);
$stmt->execute([$start, $end]);
$byTech = $stmt->fetchAll();

// Grafik: per hari jika periode <= 31 hari, selain itu per bulan
$days = (int) round((strtotime($to) - strtotime($from)) / 86400) + 1;
$labels = [];
$series = [];
if ($days <= 31) {
    $stmt = $pdo->prepare('SELECT DATE(created_at) AS d, COUNT(*) AS c FROM tickets WHERE created_at BETWEEN ? AND ? GROUP BY d');
    $stmt->execute([$start, $end]);
    $map = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    for ($i = 0; $i < $days; $i++) {
        $d = date('Y-m-d', strtotime($from . " +$i days"));
        $labels[] = date('j', strtotime($d));
        $series[] = (int) ($map[$d] ?? 0);
    }
    $chartTitle = 'Tiket per hari';
} else {
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS c FROM tickets WHERE created_at BETWEEN ? AND ? GROUP BY ym");
    $stmt->execute([$start, $end]);
    $map = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $m = indo_months();
    $cursor = strtotime(date('Y-m-01', strtotime($from)));
    $last   = strtotime(date('Y-m-01', strtotime($to)));
    while ($cursor <= $last) {
        $labels[] = $m[(int) date('n', $cursor)] . ' ' . date('y', $cursor);
        $series[] = (int) ($map[date('Y-m', $cursor)] ?? 0);
        $cursor = strtotime('+1 month', $cursor);
    }
    $chartTitle = 'Tiket per bulan';
}

$list = search_tickets($pdo, ['from' => $from, 'to' => $to], 1, 500);

$pageTitle    = 'Laporan dan Statistik';
$pageSubtitle = 'Periode ' . format_date($from) . ' sampai ' . format_date($to);
$activeMenu   = 'reports';
$pageActions  = '<button type="button" class="btn btn-light" onclick="window.print()">' . icon('printer', 16) . ' Cetak</button>'
              . '<a class="btn btn-primary" href="?' . e(http_build_query(['from' => $from, 'to' => $to, 'export' => 'csv'])) . '">' . icon('download', 16) . ' Unduh CSV</a>';
require ROOT_PATH . '/includes/header.php';
?>
<form method="get" class="filter-bar no-print">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="from">Dari tanggal</label>
            <input type="date" class="form-control" id="from" name="from" value="<?= e($from) ?>" required>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="to">Sampai tanggal</label>
            <input type="date" class="form-control" id="to" name="to" value="<?= e($to) ?>" required>
        </div>
        <div class="col-12 col-md-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary"><?= icon('funnel', 16) ?> Tampilkan</button>
            <a class="btn btn-light" href="?">Bulan ini</a>
        </div>
    </div>
    <?php if ($rangeNote !== ''): ?><div class="form-text mt-2"><?= e($rangeNote) ?></div><?php endif; ?>
</form>

<div class="row row-cols-2 row-cols-md-3 row-cols-xxl-6 g-3 mb-3">
    <?php
    $cards = [
        ['Total tiket', $counts['total'], 'ticket-detailed', ''],
        ['Menunggu', $counts['pending'], 'hourglass-split', 'tone-warning'],
        ['Diproses', $counts['in_progress'], 'arrow-clockwise', ''],
        ['Selesai', $counts['completed'], 'check-circle', 'tone-success'],
        ['Ditolak', $counts['rejected'], 'x-circle', 'tone-danger'],
    ];
    foreach ($cards as $c): ?>
        <div class="col"><div class="card stat-card <?= e($c[3]) ?>"><span class="stat-icon"><?= icon($c[2], 20) ?></span>
            <span><span class="stat-value d-block"><?= (int) $c[1] ?></span><span class="stat-label"><?= e($c[0]) ?></span></span></div></div>
    <?php endforeach; ?>
    <div class="col"><div class="card stat-card"><span class="stat-icon"><?= icon('clock-history', 20) ?></span>
        <span><span class="stat-value d-block fs-5"><?= e(format_duration($avg)) ?></span><span class="stat-label">Rata-rata penyelesaian</span></span></div></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-7">
        <div class="card h-100">
            <div class="card-header"><?= e($chartTitle) ?></div>
            <div class="card-body"><?= bar_chart_html($labels, $series, 'Belum ada tiket pada periode ini', count($series) > 12) ?></div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="card mb-3">
            <div class="card-header">Berdasarkan kategori</div>
            <div class="card-body">
                <?php if (!$byCategory): ?>
                    <div class="chart-empty" style="height:60px">Belum ada data</div>
                <?php endif; ?>
                <?php $maxCat = $byCategory ? max(array_column($byCategory, 'c')) : 1; ?>
                <?php foreach ($byCategory as $r): ?>
                    <div class="progress-row">
                        <span class="progress-name" title="<?= e($r['name']) ?>"><?= e($r['name']) ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= (int) round($r['c'] / $maxCat * 100) ?>%"></div></div>
                        <span class="progress-num"><?= (int) $r['c'] ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Berdasarkan prioritas</div>
            <div class="card-body">
                <?php $maxPrio = max(1, max(array_merge([0], array_map('intval', $prioMap)))); ?>
                <?php foreach (array_reverse(PRIORITY_LABELS, true) as $k => $label): ?>
                    <div class="progress-row">
                        <span class="progress-name"><?= e($label) ?></span>
                        <div class="progress"><div class="progress-bar" style="width: <?= (int) round((int) ($prioMap[$k] ?? 0) / $maxPrio * 100) ?>%"></div></div>
                        <span class="progress-num"><?= (int) ($prioMap[$k] ?? 0) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<div class="card table-card mb-3">
    <div class="card-header">Kinerja teknisi (tiket yang ditangani pada periode ini)</div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Teknisi</th><th class="text-end">Total</th><th class="text-end">Diproses</th><th class="text-end">Selesai</th><th class="text-end">Ditolak</th><th class="text-end">Rata-rata penyelesaian</th></tr></thead>
            <tbody>
            <?php if (!$byTech): ?>
                <tr><td colspan="6"><div class="empty-state">Belum ada tiket yang ditangani teknisi pada periode ini.</div></td></tr>
            <?php endif; ?>
            <?php foreach ($byTech as $r): ?>
                <tr>
                    <td class="fw-medium"><?= e($r['name']) ?></td>
                    <td class="text-end"><?= (int) $r['total'] ?></td>
                    <td class="text-end"><?= (int) $r['in_progress'] ?></td>
                    <td class="text-end"><?= (int) $r['completed'] ?></td>
                    <td class="text-end"><?= (int) $r['rejected'] ?></td>
                    <td class="text-end"><?= e(format_duration($r['avg_minutes'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card table-card">
    <div class="card-header">Daftar tiket pada periode ini</div>
    <?php
    $rows = $list['rows'];
    $detailPath = 'admin/tickets/detail.php';
    $cols = ['reporter' => true, 'priority' => true, 'technician' => true, 'actions' => false];
    require ROOT_PATH . '/includes/ticket-table.php';
    ?>
    <div class="table-footer">
        <span><?= e(pagination_info(['total' => min($list['pg']['total'], 500), 'offset' => 0, 'per_page' => 500])) ?></span>
        <?php if ($list['pg']['total'] > 500): ?><span>Hanya 500 tiket pertama yang ditampilkan di layar. Unduh CSV untuk data lengkap.</span><?php endif; ?>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
