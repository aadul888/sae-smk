/**
 * Modul JavaScript: Sertifikat Akreditasi Sekolah (SAE Standardized)
 * Menangani modal unggah/edit, publikasi, hapus, dan live search datatable.
 */
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modalSertifikat');
    const form = document.getElementById('formSertifikat');
    const titleEl = document.getElementById('modalSertifikatTitle');
    const methodEl = document.getElementById('sertifikatMethod');
    const fileInput = document.getElementById('sertifikatFile');
    const fileRequired = document.getElementById('sertifikatFileRequired');
    const fileCurrent = document.getElementById('sertifikatFileCurrent');
    const fileCurrentName = document.getElementById('sertifikatFileCurrentName');
    const storeAction = form ? form.getAttribute('action') : '';

    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const escapeHtml = (value) =>
        String(value ?? '').replace(/[&<>"']/g, (char) => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#39;',
        }[char]));

    const openModal = () => {
        if (!modal) return;
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    };

    const closeModal = () => {
        if (!modal) return;
        modal.style.display = 'none';
        document.body.style.overflow = '';
    };

    const resetForm = () => {
        if (!form) return;
        form.reset();
        form.setAttribute('action', storeAction);
        methodEl.value = 'POST';
        titleEl.textContent = 'Unggah Sertifikat Akreditasi';
        document.getElementById('sertifikatLembaga').value = 'BAN-S/M';
        document.getElementById('sertifikatAktif').checked = true;
        fileInput.required = true;
        fileRequired.style.display = '';
        fileCurrent.style.display = 'none';
        fileCurrentName.textContent = '';
    };

    // 1. Buka modal tambah
    document.getElementById('btnOpenCreateModal')?.addEventListener('click', () => {
        resetForm();
        openModal();
        document.getElementById('sertifikatJudul')?.focus();
    });

    // 2. Tutup modal
    document.getElementById('btnCloseModalSertifikat')?.addEventListener('click', closeModal);
    document.getElementById('btnCancelModalSertifikat')?.addEventListener('click', closeModal);
    modal?.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && modal.style.display === 'flex') closeModal();
    });

    // 3. Buka modal edit
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-edit-item');
        if (!btn) return;

        resetForm();
        const d = btn.dataset;

        titleEl.textContent = 'Edit Sertifikat Akreditasi';
        form.setAttribute('action', d.action || storeAction);
        methodEl.value = 'PUT';

        document.getElementById('sertifikatJudul').value = d.judul || '';
        document.getElementById('sertifikatNomor').value = d.nomor || '';
        document.getElementById('sertifikatLembaga').value = d.lembaga || 'BAN-S/M';
        document.getElementById('sertifikatPeringkat').value = d.peringkat || '';
        document.getElementById('sertifikatTahun').value = d.tahun || '';
        document.getElementById('sertifikatMulai').value = d.mulai || '';
        document.getElementById('sertifikatTanggal').value = d.tanggal || '';
        document.getElementById('sertifikatKeterangan').value = d.keterangan || '';
        document.getElementById('sertifikatAktif').checked = d.active === '1';

        fileInput.required = false;
        fileRequired.style.display = 'none';
        if (d.file) {
            fileCurrentName.textContent = d.file;
            fileCurrent.style.display = '';
        }

        openModal();
        document.getElementById('sertifikatJudul')?.focus();
    });

    // 4. Hapus sertifikat
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-delete-item');
        if (!btn) return;

        const judul = escapeHtml(btn.dataset.judul || 'sertifikat ini');
        const confirmed = await window.SAE.confirm(
            `Sertifikat <strong>${judul}</strong> beserta berkasnya akan dihapus permanen.`,
            'Hapus Sertifikat Akreditasi?',
            'danger',
            'Ya, Hapus',
            'Batal'
        );
        if (!confirmed) return;

        btn.disabled = true;
        try {
            const res = await fetch(btn.dataset.url, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || 'Gagal menghapus sertifikat.');
            }
            window.SAE.toast(data.message || 'Sertifikat berhasil dihapus.', 'success');
            setTimeout(() => window.location.reload(), 600);
        } catch (err) {
            btn.disabled = false;
            window.SAE.toast(err.message || 'Gagal menghapus sertifikat.', 'error');
        }
    });

    // 5. Publikasikan / sembunyikan sertifikat
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-toggle-status');
        if (!btn) return;

        const isActive = btn.dataset.active === '1';
        const confirmed = await window.SAE.confirm(
            isActive
                ? 'Sertifikat ini akan disembunyikan dari halaman publik alumni.'
                : 'Sertifikat ini akan dipublikasikan dan dapat diunduh alumni.',
            isActive ? 'Sembunyikan Sertifikat?' : 'Publikasikan Sertifikat?',
            'info',
            isActive ? 'Ya, Sembunyikan' : 'Ya, Publikasikan',
            'Batal'
        );
        if (!confirmed) return;

        btn.disabled = true;
        try {
            const res = await fetch(btn.dataset.url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrfToken(),
                    Accept: 'application/json',
                },
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) {
                throw new Error(data.message || 'Gagal mengubah status publikasi.');
            }
            window.SAE.toast(data.message || 'Status publikasi diperbarui.', 'success');
            setTimeout(() => window.location.reload(), 600);
        } catch (err) {
            btn.disabled = false;
            window.SAE.toast(err.message || 'Gagal mengubah status publikasi.', 'error');
        }
    });

    // 6. Live search, filter, dan jumlah entri
    let debounceTimer = null;

    const buildUrl = (overrides = {}) => {
        const url = new URL(window.location.href);
        const searchInput = document.getElementById('liveSearch');
        const filterStatus = document.getElementById('filterStatus');
        const perPageSelect = document.getElementById('perPageSelect');

        const q = overrides.q !== undefined ? overrides.q : (searchInput?.value || '').trim();
        const status = overrides.status !== undefined ? overrides.status : (filterStatus?.value || '');
        const perPage = overrides.per_page !== undefined ? overrides.per_page : (perPageSelect?.value || '10');

        if (q) {
            url.searchParams.set('q', q);
        } else {
            url.searchParams.delete('q');
        }

        if (status) {
            url.searchParams.set('status', status);
        } else {
            url.searchParams.delete('status');
        }

        url.searchParams.set('per_page', perPage);
        url.searchParams.delete('page');

        return url.toString();
    };

    const triggerRefresh = (targetUrl) => {
        if (typeof window.refreshLiveTable === 'function') {
            window.refreshLiveTable(targetUrl);
        } else {
            window.location.href = targetUrl;
        }
    };

    document.addEventListener('input', (e) => {
        if (!e.target || e.target.id !== 'liveSearch') return;

        const clearBtn = document.getElementById('clearSearch');
        if (clearBtn) {
            clearBtn.classList.toggle('visible', e.target.value.trim().length > 0);
        }

        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            triggerRefresh(buildUrl({ q: e.target.value.trim() }));
        }, 350);
    });

    document.addEventListener('click', (e) => {
        const clearBtn = e.target.closest('#clearSearch');
        if (!clearBtn) return;

        const searchInput = document.getElementById('liveSearch');
        if (searchInput) {
            searchInput.value = '';
            clearBtn.classList.remove('visible');
            triggerRefresh(buildUrl({ q: '' }));
        }
    });

    document.addEventListener('change', (e) => {
        if (e.target && e.target.id === 'filterStatus') {
            triggerRefresh(buildUrl({ status: e.target.value }));
        }
        if (e.target && e.target.id === 'perPageSelect') {
            triggerRefresh(buildUrl({ per_page: e.target.value }));
        }
    });
});
