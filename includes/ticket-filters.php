<?php
/**
 * Form filter daftar tiket (metode GET).
 * Variabel: $filters (nilai saat ini), $categories (id, category_name),
 * $opts: status, priority, category, dates => true/false, searchHint => teks placeholder.
 */
$opts = array_merge(['status' => true, 'priority' => true, 'category' => true, 'dates' => true, 'searchHint' => 'Nomor tiket, judul, atau pelapor'], $opts ?? []);
$resetUrl = '?' . (!$opts['status'] && !empty($filters['status']) ? http_build_query(['status' => $filters['status']]) : '');
?>
<form method="get" class="filter-bar no-print">
    <?php if (!$opts['status'] && !empty($filters['status'])): ?>
        <input type="hidden" name="status" value="<?= e($filters['status']) ?>">
    <?php endif; ?>
    <div class="row g-2 align-items-end">
        <div class="col-12 col-lg-3">
            <label class="form-label" for="f_q">Cari</label>
            <input type="search" class="form-control" id="f_q" name="q" value="<?= e($filters['q'] ?? '') ?>" placeholder="<?= e($opts['searchHint']) ?>" maxlength="100">
        </div>
        <?php if ($opts['status']): ?>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="f_status">Status</label>
            <select class="form-select" id="f_status" name="status">
                <option value="">Semua</option>
                <?php foreach (STATUS_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= ($filters['status'] ?? '') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($opts['category']): ?>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="f_category">Kategori</label>
            <select class="form-select" id="f_category" name="category">
                <option value="">Semua</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id'] ?>"<?= (int) ($filters['category'] ?? 0) === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($opts['priority']): ?>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="f_priority">Prioritas</label>
            <select class="form-select" id="f_priority" name="priority">
                <option value="">Semua</option>
                <?php foreach (PRIORITY_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= ($filters['priority'] ?? '') === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <?php endif; ?>
        <?php if ($opts['dates']): ?>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="f_from">Dari tanggal</label>
            <input type="date" class="form-control" id="f_from" name="from" value="<?= e($filters['from'] ?? '') ?>">
        </div>
        <div class="col-6 col-md-3 col-lg-2">
            <label class="form-label" for="f_to">Sampai tanggal</label>
            <input type="date" class="form-control" id="f_to" name="to" value="<?= e($filters['to'] ?? '') ?>">
        </div>
        <?php endif; ?>
        <div class="col-12 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-primary"><?= icon('search', 16) ?> Terapkan</button>
            <a class="btn btn-light" href="<?= e($resetUrl) ?>">Reset</a>
        </div>
    </div>
</form>
