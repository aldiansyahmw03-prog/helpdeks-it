<?php
/**
 * Formulir laporan kendala (dipakai landing page karyawan dan admin).
 * Variabel: $categories, $errors, $defaultLocation, $extraFields (HTML tambahan di atas form, opsional).
 */
$errors          = $errors ?? [];
$extraFields     = $extraFields ?? '';
$defaultLocation = $defaultLocation ?? '';
$showDateTime    = $showDateTime ?? false;

$invalid = function (string $field) use ($errors) {
    return isset($errors[$field]) ? ' is-invalid' : '';
};
$feedback = function (string $field) use ($errors) {
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
};
?>
<?php if (!empty($errors['general'])): ?>
    <div class="alert alert-danger"><?= e($errors['general']) ?></div>
<?php endif; ?>
<?php if ($errors && empty($errors['general'])): ?>
    <div class="alert alert-danger">Laporan belum dapat dikirim. Periksa isian yang ditandai merah.</div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" novalidate data-once>
    <?= csrf_field() ?>
    <?= $extraFields ?>

    <?php if ($showDateTime): ?>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label" for="report_date">Tanggal laporan <span class="text-danger">*</span></label>
            <input type="date" class="form-control<?= $invalid('report_date') ?>" id="report_date" name="report_date" required value="<?= e(old('report_date', date('Y-m-d'))) ?>">
            <?= $feedback('report_date') ?>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="report_time">Jam laporan <span class="text-danger">*</span></label>
            <input type="time" class="form-control<?= $invalid('report_time') ?>" id="report_time" name="report_time" required value="<?= e(old('report_time', date('H:i'))) ?>">
            <?= $feedback('report_time') ?>
        </div>
    </div>
    <?php endif; ?>

    <div class="mb-3">
        <label class="form-label" for="category_id">Kategori kendala <span class="text-danger">*</span></label>
        <select class="form-select<?= $invalid('category_id') ?>" id="category_id" name="category_id" required>
            <option value="">Pilih kategori</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= (string) ($_POST['category_id'] ?? '') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['category_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= $feedback('category_id') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="title">Judul laporan <span class="text-danger">*</span></label>
        <input type="text" class="form-control<?= $invalid('title') ?>" id="title" name="title" maxlength="150" required
               value="<?= old('title') ?>" placeholder="Contoh: Printer tidak dapat mencetak">
        <?= $feedback('title') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="description">Penjelasan kendala <span class="text-danger">*</span></label>
        <textarea class="form-control<?= $invalid('description') ?>" id="description" name="description" rows="5" maxlength="3000" required
                  placeholder="Ceritakan apa yang terjadi, sejak kapan, dan pesan error yang muncul (jika ada)"><?= old('description') ?></textarea>
        <?= $feedback('description') ?>
    </div>

    <div class="mb-3">
        <label class="form-label" for="location">Lokasi atau unit kerja <span class="text-danger">*</span></label>
        <input type="text" class="form-control<?= $invalid('location') ?>" id="location" name="location" maxlength="150" required
               value="<?= old('location', $defaultLocation) ?>" placeholder="Contoh: Ruang Administrasi Lt. 2">
        <?= $feedback('location') ?>
    </div>

    <div class="mb-4">
        <label class="form-label" for="attachment">Foto pendukung <span class="text-secondary fw-normal">(opsional)</span></label>
        <input type="file" class="form-control<?= $invalid('attachment') ?>" id="attachment" name="attachment"
               accept="image/jpeg,image/png" data-max-bytes="<?= (int) UPLOAD_MAX_BYTES ?>">
        <div class="form-text">Format JPG atau PNG, maksimal 2 MB.</div>
        <div class="invalid-feedback js-file-error"></div>
        <?= $feedback('attachment') ?>
    </div>

    <button type="submit" class="btn btn-primary btn-lg px-4"><?= icon('send', 16) ?> Kirim Laporan</button>
</form>
