<?php
/**
 * Awal tata letak halaman setelah login.
 * - Karyawan : navbar atas (tampilan landing page).
 * - Teknisi/Admin : sidebar kiri + topbar (tampilan dashboard).
 *
 * Variabel yang bisa diisi halaman sebelum memanggil file ini:
 * $pageTitle, $pageSubtitle, $activeMenu, $breadcrumbs (array [label, path|null]),
 * $pageActions (HTML tombol di kanan judul), $skipFlash (true = halaman menampilkan flash sendiri).
 */
$user         = $user ?? current_user();
$pageTitle    = $pageTitle ?? APP_NAME;
$pageSubtitle = $pageSubtitle ?? '';
$activeMenu   = $activeMenu ?? '';
$breadcrumbs  = $breadcrumbs ?? [];
$pageActions  = $pageActions ?? '';
$skipFlash    = $skipFlash ?? false;

require ROOT_PATH . '/includes/head.php';

if ($user['role'] === 'employee'):
?>
<body class="site-body">
<nav class="site-nav no-print" aria-label="Navigasi utama">
    <div class="container site-nav-inner">
        <a class="site-brand" href="<?= e(url('employee/index.php')) ?>">
            <span class="brand-mark"><?= icon('headset', 18) ?></span>
            <span class="site-brand-text"><?= e(APP_NAME) ?></span>
        </a>
        <div class="site-links">
            <a class="site-link<?= $activeMenu === 'my-tickets' ? ' active' : '' ?>" href="<?= e(url('employee/my-tickets.php')) ?>">Tiket Saya</a>
        </div>
        <div class="dropdown">
            <button class="btn btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="avatar"><?= e(initials($user['name'])) ?></span>
                <span class="d-none d-sm-inline user-name"><?= e($user['name']) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li class="dropdown-header">
                    <div class="fw-semibold text-body"><?= e($user['name']) ?></div>
                    <div class="small"><?= e($user['department']) ?></div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>">Profil dan password</a></li>
                <li>
                    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                        <?= csrf_field() ?>
                        <button type="submit" class="dropdown-item">Keluar</button>
                    </form>
                </li>
            </ul>
        </div>
    </div>
</nav>
<main class="site-main">
<?php if (!$skipFlash) { $flashHtml = flash_render(); if ($flashHtml !== '') { echo '<div class="container pt-3">' . $flashHtml . '</div>'; } } ?>
<?php else: ?>
<body class="app-body">
<div class="app-shell">
    <?php require ROOT_PATH . '/includes/sidebar.php'; ?>
    <div class="app-main">
        <header class="topbar no-print">
            <button class="btn btn-icon d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#appSidebar" aria-controls="appSidebar" aria-label="Buka menu">
                <?= icon('list', 22) ?>
            </button>
            <span class="topbar-title d-lg-none"><?= e(APP_NAME) ?></span>
            <div class="dropdown ms-auto">
                <button class="btn btn-user dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar"><?= e(initials($user['name'])) ?></span>
                    <span class="d-none d-sm-inline user-name"><?= e($user['name']) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="dropdown-header">
                        <div class="fw-semibold text-body"><?= e($user['name']) ?></div>
                        <div class="small"><?= e(role_label($user['role'])) ?></div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item" href="<?= e(url('profile.php')) ?>">Profil dan password</a></li>
                    <li>
                        <form method="post" action="<?= e(url('auth/logout.php')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="dropdown-item">Keluar</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>
        <main class="app-content">
            <div class="page-header">
                <div>
                    <?php if ($breadcrumbs): ?>
                        <nav aria-label="breadcrumb" class="no-print">
                            <ol class="breadcrumb">
                                <?php foreach ($breadcrumbs as $i => $crumb): ?>
                                    <?php if ($crumb[1] !== null && $i < count($breadcrumbs) - 1): ?>
                                        <li class="breadcrumb-item"><a href="<?= e(url($crumb[1])) ?>"><?= e($crumb[0]) ?></a></li>
                                    <?php else: ?>
                                        <li class="breadcrumb-item active" aria-current="page"><?= e($crumb[0]) ?></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </ol>
                        </nav>
                    <?php endif; ?>
                    <h1 class="page-title"><?= e($pageTitle) ?></h1>
                    <?php if ($pageSubtitle !== ''): ?><p class="page-subtitle"><?= e($pageSubtitle) ?></p><?php endif; ?>
                </div>
                <?php if ($pageActions !== ''): ?><div class="page-actions no-print"><?= $pageActions ?></div><?php endif; ?>
            </div>
            <?= $skipFlash ? '' : flash_render() ?>
<?php endif; ?>
