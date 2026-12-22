<?php
/**
 * Menampilkan foto lampiran tiket.
 * Folder uploads/ ditutup dari akses langsung; foto hanya bisa dibuka lewat file ini,
 * dan hanya oleh pelapor, teknisi, atau admin.
 */
require_once __DIR__ . '/includes/bootstrap.php';
$user = require_login();

$ticket = get_ticket(db(), get_int('id'));
if (!$ticket || empty($ticket['attachment']) || !can_view_ticket($user, $ticket)) {
    abort(404, 'Lampiran tidak ditemukan.');
}

$name = $ticket['attachment'];
if (!preg_match('/^[a-f0-9]{32}\.(jpg|png)$/', $name)) {
    abort(404, 'Lampiran tidak ditemukan.');
}
$path = UPLOAD_DIR . '/' . $name;
if (!is_file($path)) {
    abort(404, 'Lampiran tidak ditemukan.');
}

header('Content-Type: ' . (substr($name, -4) === '.png' ? 'image/png' : 'image/jpeg'));
header('Content-Length: ' . filesize($path));
header('Content-Disposition: inline; filename="lampiran-' . $ticket['ticket_number'] . substr($name, -4) . '"');
header('Cache-Control: private, max-age=3600');
readfile($path);
exit;
