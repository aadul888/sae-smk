/**
 * SAE - Aduan Bullying: modal form pelapor & modal tindak lanjut Kesiswaan/BK.
 */
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-open-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.getElementById(btn.dataset.openModal);
            if (!modal) return;

            if (modal.id === 'modalTindakLanjutAduan') {
                var form = document.getElementById('formTindakLanjutAduan');
                if (form) form.action = btn.dataset.action || '#';
                var status = document.getElementById('aduanStatusInput');
                if (status) status.value = btn.dataset.status || 'baru';
                var catatan = document.getElementById('aduanCatatanInput');
                if (catatan) catatan.value = btn.dataset.catatan || '';
                var tindak = document.getElementById('aduanTindakInput');
                if (tindak) tindak.value = btn.dataset.tindak || '';
            }

            modal.style.display = 'flex';
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = document.getElementById(btn.dataset.closeModal);
            if (modal) modal.style.display = 'none';
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(function (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target === modal) modal.style.display = 'none';
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-backdrop').forEach(function (m) {
                m.style.display = 'none';
            });
        }
    });
});
