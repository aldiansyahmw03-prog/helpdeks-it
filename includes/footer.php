<?php
/** Akhir tata letak halaman setelah login (menutup struktur yang dibuka header.php). */
$user = $user ?? current_user();
if ($user && $user['role'] === 'employee'):
?>
</main>
<footer class="site-footer no-print">
    <div class="container">&copy; <?= date('Y') ?> <?= e(APP_NAME) ?></div>
</footer>
<?php else: ?>
        </main>
    </div>
</div>
<?php endif; ?>

<!-- Dialog konfirmasi (dipakai form dengan atribut data-confirm) -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="confirmTitle">Konfirmasi</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="confirmMessage"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary" id="confirmOk">Ya, lanjutkan</button>
            </div>
        </div>
    </div>
</div>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/script.js')) ?>?v=<?= is_file(ROOT_PATH . '/assets/js/script.js') ? filemtime(ROOT_PATH . '/assets/js/script.js') : 1 ?>"></script>
</body>
</html>
