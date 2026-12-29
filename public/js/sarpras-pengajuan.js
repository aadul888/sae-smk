/**
 * SAE - Pengajuan Barang Sarpras: buka/tutup modal pengajuan, verifikasi, BAST.
 */
document.addEventListener('DOMContentLoaded', function () {
    var openers = document.querySelectorAll('[data-open-modal]');
    var closers = document.querySelectorAll('[data-close-modal]');

    function closeAll() {
        document.querySelectorAll('.modal-backdrop').forEach(function (m) {
            m.style.display = 'none';
        });
    }

    openers.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.dataset.openModal;
            var modal = document.getElementById(id);
            if (!modal) return;

            if (id === 'modalCatatanSarpras') {
                var form = document.getElementById('formCatatanSarpras');
                if (form) form.action = btn.dataset.action || '#';
                var title = document.getElementById('catatanSarprasTitle');
                if (title) title.textContent = btn.dataset.title || 'Verifikasi Pengajuan';
                var input = document.getElementById('catatanSarprasInput');
                if (input) {
                    input.value = '';
                    input.required = btn.dataset.mode === 'tolak';
                }
            }

            if (id === 'modalBastSarpras') {
                var formBast = document.getElementById('formBastSarpras');
                if (formBast) formBast.action = btn.dataset.action || '#';
                var penerima = document.getElementById('bastPenerimaNama');
                if (penerima) penerima.value = btn.dataset.penerima || '';
            }

            modal.style.display = 'flex';
        });
    });

    closers.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = btn.dataset.closeModal;
            var modal = id ? document.getElementById(id) : null;
            if (modal) modal.style.display = 'none';
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.style.display = 'none';
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') closeAll();
    });
});
