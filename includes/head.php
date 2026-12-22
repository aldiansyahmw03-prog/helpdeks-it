<?php
/** Bagian <head> HTML yang dipakai semua halaman. Variabel: $pageTitle. */
$pageTitle = $pageTitle ?? APP_NAME;
$cssFile   = ROOT_PATH . '/assets/css/style.css';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($pageTitle) ?> · <?= e(APP_NAME) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=<?= is_file($cssFile) ? filemtime($cssFile) : 1 ?>">
</head>
