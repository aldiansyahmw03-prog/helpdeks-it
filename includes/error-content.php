<?php
/** Isi halaman error. Variabel: $errorCode, $pageTitle, $errorMessage. */
$u = current_user();
$backUrl = $u ? url(home_path($u['role'])) : url('auth/login.php');
$wrap = ($u && $u['role'] === 'employee') ? 'container py-5' : '';
?>
<div class="<?= e($wrap) ?>">
    <div class="error-box text-center">
        <div class="error-code"><?= (int) $errorCode ?></div>
        <h1 class="h4 mb-2"><?= e($pageTitle) ?></h1>
        <p class="text-secondary mb-4"><?= e($errorMessage) ?></p>
        <a class="btn btn-primary" href="<?= e($backUrl) ?>"><?= $u ? 'Kembali ke beranda' : 'Ke halaman login' ?></a>
    </div>
</div>
