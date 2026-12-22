/* Helpdesk IT Support - skrip antarmuka.
   Semua validasi penting tetap dilakukan di server; skrip ini hanya memperbaiki kenyamanan. */
(function () {
    'use strict';

    /* 1. Dialog konfirmasi untuk form dengan atribut data-confirm="pesan" */
    var modalEl = document.getElementById('confirmModal');
    if (modalEl && window.bootstrap) {
        var modal = new bootstrap.Modal(modalEl);
        var pendingForm = null;
        document.addEventListener('submit', function (ev) {
            var form = ev.target;
            if (form.matches && form.matches('form[data-confirm]') && !form.dataset.confirmed) {
                ev.preventDefault();
                pendingForm = form;
                document.getElementById('confirmMessage').textContent = form.getAttribute('data-confirm');
                modal.show();
            }
        });
        document.getElementById('confirmOk').addEventListener('click', function () {
            if (pendingForm) {
                pendingForm.dataset.confirmed = '1';
                modal.hide();
                pendingForm.submit();
            }
        });
    }

    /* 2. Tombol lihat/sembunyikan password */
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-toggle-password'));
            if (!input) { return; }
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
        });
    });

    /* 3. Periksa ukuran dan jenis foto sebelum diunggah */
    document.querySelectorAll('input[type="file"][data-max-bytes]').forEach(function (input) {
        input.addEventListener('change', function () {
            var file = input.files && input.files[0];
            var box = input.parentNode.querySelector('.js-file-error');
            var message = '';
            if (file) {
                var max = parseInt(input.getAttribute('data-max-bytes'), 10);
                if (!/^image\/(jpeg|png)$/.test(file.type)) {
                    message = 'Format foto harus JPG atau PNG.';
                } else if (file.size > max) {
                    message = 'Ukuran foto melebihi ' + Math.round(max / 1048576) + ' MB.';
                }
            }
            if (message) {
                input.value = '';
                input.classList.add('is-invalid');
                if (box) { box.textContent = message; box.classList.add('d-block'); }
            } else {
                input.classList.remove('is-invalid');
                if (box) { box.textContent = ''; box.classList.remove('d-block'); }
            }
        });
    });

    /* 4. Cegah klik ganda pada tombol kirim (form dengan atribut data-once) */
    document.addEventListener('submit', function (ev) {
        var form = ev.target;
        if (!(form.matches && form.matches('form[data-once]')) || ev.defaultPrevented) { return; }
        var btn = form.querySelector('button[type="submit"]');
        if (btn) {
            setTimeout(function () { btn.disabled = true; btn.textContent = 'Memproses...'; }, 0);
        }
    });
})();
