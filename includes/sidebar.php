<?php
/** Sidebar navigasi (teknisi dan admin). Menu menyesuaikan role. Variabel: $user, $activeMenu. */

if ($user['role'] === 'admin') {
    $menu = [
        ['Utama', [
            ['dashboard',  'Dashboard',     'admin/dashboard.php',          'speedometer2'],
            ['tickets',    'Tiket',         'admin/tickets/index.php',      'ticket-detailed'],
        ]],
        ['Pengelolaan', [
            ['users',      'Admin',         'admin/users/index.php',        'people'],
            ['categories', 'Kategori',      'admin/categories/index.php',   'tags'],
        ]],
        ['Pemantauan', [
            ['reports',    'Laporan',       'admin/reports/index.php',      'bar-chart-line'],
            ['logs',       'Log Aktivitas', 'admin/logs/index.php',         'activity'],
        ]],
        ['Akun', [
            ['profile',    'Profil',        'profile.php',                  'person-circle'],
        ]],
    ];
} else {
    $menu = [
        ['Utama', [
            ['dashboard',       'Dashboard',          'technician/dashboard.php',                    'speedometer2'],
        ]],
        ['Tiket', [
            ['tickets-all',     'Semua Tiket',        'technician/tickets/index.php',                'ticket-detailed'],
            ['tickets-pending', 'Menunggu',           'technician/tickets/index.php?status=pending',     'hourglass-split'],
            ['tickets-progress','Diproses',           'technician/tickets/index.php?status=in_progress', 'arrow-clockwise'],
            ['tickets-done',    'Selesai',            'technician/tickets/index.php?status=completed',   'check-circle'],
            ['history',         'Riwayat Penanganan', 'technician/history/index.php',                'clock-history'],
        ]],
        ['Akun', [
            ['profile',         'Profil',             'profile.php',                                 'person-circle'],
        ]],
    ];
}
?>
<aside class="sidebar offcanvas-lg offcanvas-start no-print" tabindex="-1" id="appSidebar" aria-label="Menu utama">
    <div class="sidebar-inner">
        <div class="sidebar-brand">
            <span class="brand-mark"><?= icon('headset', 20) ?></span>
            <span>
                <span class="sidebar-brand-text d-block"><?= e(APP_NAME) ?></span>
                <span class="sidebar-brand-sub"><?= e(role_label($user['role'])) ?></span>
            </span>
            <button type="button" class="btn-close btn-close-white ms-auto d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#appSidebar" aria-label="Tutup menu"></button>
        </div>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $section): ?>
                <div class="nav-section"><?= e($section[0]) ?></div>
                <?php foreach ($section[1] as $item): ?>
                    <a class="sidebar-link<?= $activeMenu === $item[0] ? ' active' : '' ?>"
                       href="<?= e(url($item[2])) ?>"<?= $activeMenu === $item[0] ? ' aria-current="page"' : '' ?>>
                        <?= icon($item[3], 18) ?><span><?= e($item[1]) ?></span>
                    </a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-footer"><?= e($user['name']) ?></div>
    </div>
</aside>
