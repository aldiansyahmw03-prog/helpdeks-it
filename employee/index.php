<?php
/**
 * Landing page karyawan: hanya berisi fitur Lapor Kendala.
 * Setelah laporan dikirim, karyawan bisa memantaunya di menu Tiket Saya.
 */
require_once __DIR__ . '/../includes/bootstrap.php';
$user = require_login();
require_role('employee');

$pdo = db();
$categories = $pdo->query('SELECT id, category_name FROM categories WHERE is_active = 1 ORDER BY category_name')->fetchAll();
$errors = [];

if (is_post()) {
    csrf_verify();
    $result = create_ticket($pdo, (int) $user['id'], $_POST, $_FILES['attachment'] ?? null);
    if ($result['ok']) {
        // Pola Post/Redirect/Get: mencegah laporan terkirim dua kali saat halaman di-refresh
        $_SESSION['ticket_created'] = ['id' => $result['id'], 'number' => $result['ticket_number']];
        redirect('employee/index.php#lapor');
    }
    $errors = $result['errors'];
}

$created = $_SESSION['ticket_created'] ?? null;
unset($_SESSION['ticket_created']);

$pageTitle  = 'Lapor Kendala';
$activeMenu = 'report';
$skipFlash  = true;
require ROOT_PATH . '/includes/header.php';
?>
<section class="hero">
    <div class="container">
        <span class="hero-eyebrow">Layanan IT Support</span>
        <h1>Ada kendala pada komputer, printer, atau jaringan?</h1>
        <p>Laporkan kendala IT Anda melalui formulir di bawah ini. Tim IT Support akan menindaklanjuti laporan Anda, dan perkembangannya dapat dipantau di menu Tiket Saya.</p>
        <a href="#lapor" class="btn btn-hero btn-lg">Lapor Kendala</a>
    </div>
</section>

<section class="report-section" id="lapor">
    <div class="container">
        <?= ($flashHtml = flash_render()) !== '' ? '<div class="report-heading">' . $flashHtml . '</div>' : '' ?>

        <?php if ($created): ?>
            <div class="success-card" role="status">
                <?= icon('check-circle', 22) ?>
                <div>
                    <div class="fw-semibold">Laporan berhasil dikirim.</div>
                    <div>Nomor tiket Anda: <strong><?= e($created['number']) ?></strong>. Simpan nomor ini untuk memudahkan pengecekan.</div>
                    <a class="fw-semibold" href="<?= e(url('employee/ticket-detail.php?id=' . (int) $created['id'])) ?>">Lihat tiket saya &rarr;</a>
                </div>
            </div>
        <?php endif; ?>

        <div class="report-heading">
            <h2>Lapor Kendala</h2>
            <p>Isi data berikut selengkapnya agar petugas IT dapat segera memeriksa.</p>
        </div>

        <div class="card report-card">
            <div class="card-body">
                <?php
                $defaultLocation = $user['department'];
                require ROOT_PATH . '/includes/ticket-form.php';
                ?>
            </div>
        </div>
    </div>
</section>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
