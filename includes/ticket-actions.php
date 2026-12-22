<?php
/**
 * Potongan form tindakan tiket yang dipakai halaman teknisi dan admin.
 * Semua form dikirim (POST) ke halaman detail yang sama dan diproses di halaman tersebut.
 */

/** Form ubah prioritas. */
function render_priority_form(array $ticket): void
{
    ?>
    <form method="post" data-once>
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="priority">
        <label class="form-label" for="priority_select">Prioritas tiket</label>
        <div class="input-group">
            <select class="form-select" id="priority_select" name="priority">
                <?php foreach (PRIORITY_LABELS as $k => $v): ?>
                    <option value="<?= e($k) ?>"<?= $ticket['priority'] === $k ? ' selected' : '' ?>><?= e($v) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline-primary">Simpan</button>
        </div>
    </form>
    <?php
}

/** Tombol dan form penolakan tiket (alasan wajib diisi). */
function render_reject_form(array $ticket): void
{
    $open = post_str('action') === 'reject';
    ?>
    <button class="btn btn-outline-danger w-100" type="button" data-bs-toggle="collapse" data-bs-target="#rejectBox"
            aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="rejectBox">
        <?= icon('x-circle', 16) ?> Tolak tiket
    </button>
    <div class="collapse mt-3<?= $open ? ' show' : '' ?>" id="rejectBox">
        <form method="post" data-confirm="Tolak tiket ini? Tiket yang ditolak tidak dapat diproses lagi dan alasannya akan terlihat oleh pelapor.">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="reject">
            <label class="form-label" for="reason">Alasan penolakan <span class="text-danger">*</span></label>
            <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="1000" required
                      placeholder="Jelaskan mengapa laporan ini tidak dapat diproses"><?= old('reason') ?></textarea>
            <div class="form-text mb-3">Alasan ini akan terlihat oleh pelapor.</div>
            <button type="submit" class="btn btn-danger w-100">Tolak tiket</button>
        </form>
    </div>
    <?php
}
