<?php
/** Tambah atau edit kategori (edit jika ada ?id=). */
require_once __DIR__ . '/../../includes/bootstrap.php';
$user = require_login();
require_role('admin');
$pdo = db();

$id      = get_int('id');
$editing = $id > 0;
$cat     = ['category_name' => '', 'description' => '', 'is_active' => 1];
if ($editing) {
    $stmt = $pdo->prepare('SELECT id, category_name, description, is_active FROM categories WHERE id = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();
    if (!$found) {
        abort(404, 'Kategori tidak ditemukan.');
    }
    $cat = $found;
}
$errors = [];

if (is_post()) {
    csrf_verify();
    $name        = post_str('category_name');
    $description = post_str('description');
    $isActive    = isset($_POST['is_active']) ? 1 : 0;

    if (mb_strlen($name) < 2 || mb_strlen($name) > 50) {
        $errors['category_name'] = 'Nama kategori harus 2 sampai 50 karakter.';
    }
    if (mb_strlen($description) > 255) {
        $errors['description'] = 'Deskripsi maksimal 255 karakter.';
    }
    if (!isset($errors['category_name'])) {
        $dup = $pdo->prepare('SELECT COUNT(*) FROM categories WHERE category_name = ? AND id <> ?');
        $dup->execute([$name, $id]);
        if ((int) $dup->fetchColumn() > 0) {
            $errors['category_name'] = 'Nama kategori sudah ada.';
        }
    }
    if (!$errors) {
        try {
            if ($editing) {
                $pdo->prepare('UPDATE categories SET category_name = ?, description = ?, is_active = ? WHERE id = ?')
                    ->execute([$name, $description !== '' ? $description : null, $isActive, $id]);
                log_activity((int) $user['id'], 'category_updated', 'Kategori ' . $name . ' diperbarui');
                flash_set('success', 'Kategori berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO categories (category_name, description, is_active) VALUES (?, ?, ?)')
                    ->execute([$name, $description !== '' ? $description : null, $isActive]);
                log_activity((int) $user['id'], 'category_created', 'Kategori ' . $name . ' dibuat');
                flash_set('success', 'Kategori baru berhasil ditambahkan.');
            }
            redirect('admin/categories/index.php');
        } catch (PDOException $e) {
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }
            $errors['category_name'] = 'Nama kategori sudah ada.';
        }
    }
    $cat = ['category_name' => $name, 'description' => $description, 'is_active' => $isActive];
}

$pageTitle   = $editing ? 'Edit Kategori' : 'Tambah Kategori';
$activeMenu  = 'categories';
$breadcrumbs = [['Kategori', 'admin/categories/index.php'], [$pageTitle, null]];
require ROOT_PATH . '/includes/header.php';
?>
<div class="card" style="max-width: 620px;">
    <div class="card-body">
        <form method="post" novalidate data-once>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="category_name">Nama kategori <span class="text-danger">*</span></label>
                <input type="text" class="form-control<?= isset($errors['category_name']) ? ' is-invalid' : '' ?>" id="category_name" name="category_name" maxlength="50" required value="<?= e($cat['category_name']) ?>">
                <?php if (isset($errors['category_name'])): ?><div class="invalid-feedback"><?= e($errors['category_name']) ?></div><?php endif; ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Deskripsi</label>
                <textarea class="form-control<?= isset($errors['description']) ? ' is-invalid' : '' ?>" id="description" name="description" rows="3" maxlength="255"><?= e((string) $cat['description']) ?></textarea>
                <?php if (isset($errors['description'])): ?><div class="invalid-feedback"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1"<?= (int) $cat['is_active'] === 1 ? ' checked' : '' ?>>
                <label class="form-check-label" for="is_active">Kategori aktif (tampil di formulir laporan)</label>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Simpan</button>
                <a class="btn btn-light" href="<?= e(url('admin/categories/index.php')) ?>">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php require ROOT_PATH . '/includes/footer.php'; ?>
