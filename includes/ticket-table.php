<?php
/**
 * Tabel daftar tiket (dipakai semua role).
 * Variabel: $rows (array hasil search_tickets), $detailPath (contoh 'technician/tickets/detail.php'),
 * $cols (opsional): reporter, priority, technician, category => true/false.
 */
$cols = array_merge(['reporter' => false, 'priority' => false, 'technician' => false, 'actions' => true], $cols ?? []);
$colCount = 3 + ($cols['actions'] ? 1 : 0) + ($cols['reporter'] ? 1 : 0) + ($cols['priority'] ? 1 : 0) + ($cols['technician'] ? 1 : 0);
?>
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 ticket-table">
        <thead>
            <tr>
                <th>No. Tiket</th>
                <th>Judul</th>
                <?php if ($cols['reporter']): ?><th>Pelapor</th><?php endif; ?>
                <?php if ($cols['priority']): ?><th>Prioritas</th><?php endif; ?>
                <?php if ($cols['technician']): ?><th>Teknisi</th><?php endif; ?>
                <th>Dibuat</th>
                <th>Status</th>
                <?php if ($cols['actions']): ?><th class="text-end no-print">Aksi</th><?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (!$rows): ?>
            <tr><td colspan="<?= (int) $colCount ?>"><div class="empty-state"><?= icon('inbox', 28) ?><div class="mt-2">Tidak ada tiket yang cocok.</div></div></td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $r): ?>
            <?php $detailUrl = url($detailPath . '?id=' . (int) $r['id']); ?>
            <tr>
                <td class="text-nowrap"><a class="ticket-number" href="<?= e($detailUrl) ?>"><?= e($r['ticket_number']) ?></a></td>
                <td class="ticket-title-cell">
                    <a class="ticket-title-link" href="<?= e($detailUrl) ?>"><?= e($r['title']) ?></a>
                    <div class="small text-secondary"><?= e($r['category_name']) ?></div>
                </td>
                <?php if ($cols['reporter']): ?><td><?= e($r['reporter_name']) ?></td><?php endif; ?>
                <?php if ($cols['priority']): ?><td><?= priority_badge($r['priority']) ?></td><?php endif; ?>
                <?php if ($cols['technician']): ?><td><?= $r['technician_name'] ? e($r['technician_name']) : '<span class="text-secondary">-</span>' ?></td><?php endif; ?>
                <td class="text-nowrap"><?= e(format_datetime($r['created_at'])) ?></td>
                <td><?= status_badge($r['status']) ?></td>
                <?php if ($cols['actions']): ?><td class="text-end no-print"><a class="btn btn-sm btn-outline-primary" href="<?= e($detailUrl) ?>">Detail</a></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
