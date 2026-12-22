<?php
/**
 * Tampilan detail tiket (dipakai semua role).
 * Variabel: $ticket, $history, $isIT (true untuk teknisi/admin: tampilkan data pelapor dan catatan internal),
 * $sideExtra (HTML tambahan di kolom kanan, mis. form tindakan).
 */
$sideExtra = $sideExtra ?? '';
?>
<div class="row g-3">
    <div class="col-lg-8">
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <div class="section-label">Nomor tiket</div>
                        <div class="ticket-number fs-5"><?= e($ticket['ticket_number']) ?></div>
                    </div>
                    <div><?= status_badge($ticket['status']) ?></div>
                </div>
                <h2 class="h5 ticket-heading"><?= e($ticket['title']) ?></h2>
                <div class="text-secondary small mb-3">
                    <?= e($ticket['category_name']) ?> &middot; <?= e($ticket['location']) ?>
                </div>

                <div class="section-label">Penjelasan kendala</div>
                <p class="ticket-text mb-0"><?= nl2br(e($ticket['description'])) ?></p>

                <?php if (!empty($ticket['attachment'])): ?>
                    <div class="section-label mt-4"><?= icon('paperclip', 14) ?> Foto pendukung</div>
                    <a href="<?= e(url('attachment.php?id=' . (int) $ticket['id'])) ?>" target="_blank" rel="noopener">
                        <img class="attachment-img" src="<?= e(url('attachment.php?id=' . (int) $ticket['id'])) ?>" alt="Foto pendukung laporan <?= e($ticket['ticket_number']) ?>">
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($ticket['status'] === 'completed' && !empty($ticket['resolution_notes'])): ?>
            <div class="alert alert-success">
                <div class="fw-semibold mb-1"><?= icon('check-circle', 16) ?> Hasil penanganan</div>
                <div class="ticket-text"><?= nl2br(e($ticket['resolution_notes'])) ?></div>
                <div class="small mt-2 opacity-75">Selesai pada <?= e(format_datetime($ticket['completed_at'])) ?></div>
            </div>
        <?php elseif ($ticket['status'] === 'rejected' && !empty($ticket['rejection_reason'])): ?>
            <div class="alert alert-danger">
                <div class="fw-semibold mb-1"><?= icon('x-circle', 16) ?> Alasan penolakan</div>
                <div class="ticket-text"><?= nl2br(e($ticket['rejection_reason'])) ?></div>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">Riwayat tiket</div>
            <div class="card-body">
                <ul class="timeline">
                    <li>
                        <div class="timeline-title">Tiket dibuat</div>
                        <div class="timeline-meta"><?= e($ticket['reporter_name']) ?> &middot; <?= e(format_datetime($ticket['created_at'])) ?></div>
                    </li>
                    <?php foreach ($history as $h): ?>
                        <li>
                            <div class="timeline-title">
                                <?php if ($h['old_status'] !== $h['new_status']): ?>
                                    <?= e(status_label($h['old_status'])) ?> &rarr; <?= e(status_label($h['new_status'])) ?>
                                <?php else: ?>
                                    Catatan
                                <?php endif; ?>
                                <?php if ($isIT && (int) $h['is_internal'] === 1): ?>
                                    <span class="badge badge-status priority-low ms-1">Internal</span>
                                <?php endif; ?>
                            </div>
                            <div class="timeline-meta"><?= e($h['user_name']) ?> (<?= e(role_label($h['user_role'])) ?>) &middot; <?= e(format_datetime($h['created_at'])) ?></div>
                            <?php if (!empty($h['notes'])): ?>
                                <div class="timeline-note"><?= nl2br(e($h['notes'])) ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Informasi tiket</div>
            <div class="card-body info-list">
                <div class="info-row"><span>Status</span><span><?= status_badge($ticket['status']) ?></span></div>
                <div class="info-row"><span>Prioritas</span><span><?= priority_badge($ticket['priority']) ?></span></div>
                <div class="info-row"><span>Kategori</span><span><?= e($ticket['category_name']) ?></span></div>
                <div class="info-row"><span>Lokasi</span><span><?= e($ticket['location']) ?></span></div>
                <?php if ($isIT): ?>
                    <div class="info-row"><span>Pelapor</span><span><?= e($ticket['reporter_name']) ?></span></div>
                    <div class="info-row"><span>ID pegawai</span><span><?= e($ticket['reporter_employee_id']) ?></span></div>
                    <div class="info-row"><span>Unit kerja</span><span><?= e($ticket['reporter_department']) ?></span></div>
                    <?php if (!empty($ticket['reporter_phone'])): ?>
                        <div class="info-row"><span>Telepon</span><span><?= e($ticket['reporter_phone']) ?></span></div>
                    <?php endif; ?>
                <?php endif; ?>
                <div class="info-row"><span>Ditangani oleh</span><span><?= $ticket['technician_name'] ? e($ticket['technician_name']) : '<span class="text-secondary">Belum ada</span>' ?></span></div>
                <div class="info-row"><span>Dibuat</span><span><?= e(format_datetime($ticket['created_at'])) ?></span></div>
                <?php if ($ticket['status'] === 'completed'): ?>
                    <div class="info-row"><span>Selesai</span><span><?= e(format_datetime($ticket['completed_at'])) ?></span></div>
                    <div class="info-row"><span>Jam selesai</span><span><?= e(date('H:i', strtotime($ticket['completed_at']))) ?> WIB</span></div>
                    <div class="info-row"><span>Lama penanganan</span><span><?= e(format_duration((strtotime($ticket['completed_at']) - strtotime($ticket['created_at'])) / 60)) ?></span></div>
                <?php endif; ?>
            </div>
        </div>
        <?= $sideExtra ?>
    </div>
</div>
