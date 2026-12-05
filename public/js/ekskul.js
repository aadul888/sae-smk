/**
 * Modul JavaScript: Ekstrakurikuler (SAE Standardized)
 * CRUD ekskul, kelola anggota, dan pencarian pembina.
 */
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const config = document.getElementById('tableDataContainer') || document.body;
    const urls = {
        store: config.dataset.ekskulStore || '',
        base: config.dataset.ekskulBase || '',
    };

    const toast = (message, type = 'success') => {
        if (window.SAE && typeof window.SAE.toast === 'function') {
            window.SAE.toast(message, type);
        } else if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: type === 'danger' ? 'error' : type,
                title: message,
                showConfirmButton: false,
                timer: 3000,
            });
        }
    };

    const openModal = (id) => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'flex';
    };
    const closeModal = (id) => {
        const el = document.getElementById(id);
        if (el) el.style.display = 'none';
    };

    document.querySelectorAll('[data-close-modal]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
    });
    document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
        backdrop.addEventListener('click', (e) => {
            if (e.target === backdrop) backdrop.style.display = 'none';
        });
    });

    // -----------------------------------------------------------------
    // Form ekskul
    // -----------------------------------------------------------------
    const modalForm = document.getElementById('modalFormEkskul');
    const formEkskul = document.getElementById('formEkskul');
    const modalTitle = document.getElementById('ekskulModalTitle');

    const resetForm = () => {
        if (!formEkskul) return;
        formEkskul.reset();
        document.getElementById('ekskulId').value = '';
        const hidden = document.getElementById('ekskulPembinaUserId');
        if (hidden) hidden.value = '';
        const aktif = document.getElementById('ekskulAktif');
        if (aktif) aktif.checked = true;
    };

    document.getElementById('btnOpenCreateModal')?.addEventListener('click', () => {
        resetForm();
        if (modalTitle) modalTitle.innerHTML = '<i class="fas fa-plus-circle text-primary"></i> Tambah Ekstrakurikuler';
        openModal('modalFormEkskul');
        document.getElementById('ekskulNama')?.focus();
    });

    document.querySelectorAll('.btn-edit-ekskul').forEach((btn) => {
        btn.addEventListener('click', () => {
            resetForm();
            const d = btn.dataset;
            document.getElementById('ekskulId').value = d.id || '';
            document.getElementById('ekskulNama').value = d.nama || '';
            document.getElementById('ekskulJenis').value = d.jenis || '';
            document.getElementById('ekskulRuang').value = d.ruang || '';
            document.getElementById('ekskulNomorSk').value = d.sk || '';
            document.getElementById('ekskulTanggalSk').value = d.tanggal || '';
            document.getElementById('ekskulJam').value = d.jam || '';
            document.getElementById('ekskulKeterangan').value = d.keterangan || '';
            document.getElementById('ekskulAktif').checked = d.active === '1';

            const pembinaSearch = document.getElementById('ekskulPembinaSearch');
            const pembinaHidden = document.getElementById('ekskulPembinaUserId');
            if (pembinaSearch) pembinaSearch.value = d.pembinaNama || '';
            if (pembinaHidden) pembinaHidden.value = d.pembinaUser || '';

            if (modalTitle) modalTitle.innerHTML = '<i class="fas fa-pen-to-square text-primary"></i> Ubah Ekstrakurikuler';
            openModal('modalFormEkskul');
        });
    });

    formEkskul?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('ekskulId').value;
        const fd = new FormData(formEkskul);
        if (id) fd.append('_method', 'PUT');
        const url = id ? `${urls.base}/${id}` : urls.store;

        try {
            const res = await fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: fd,
            });
            const data = await res.json();
            if (data.status === 'success') {
                toast(data.message || 'Data tersimpan.');
                closeModal('modalFormEkskul');
                setTimeout(() => window.location.reload(), 600);
            } else {
                toast(data.message || 'Gagal menyimpan data.', 'danger');
            }
        } catch (err) {
            toast('Terjadi kesalahan koneksi server.', 'danger');
        }
    });

    document.querySelectorAll('.btn-delete-ekskul').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const name = btn.dataset.nama || 'ekskul ini';
            let confirmed = false;
            if (window.SAE && typeof window.SAE.confirm === 'function') {
                confirmed = await window.SAE.confirm(`Yakin ingin menghapus "${name}"?`, 'Hapus Data?', 'warning');
            } else if (typeof Swal !== 'undefined') {
                const r = await Swal.fire({
                    title: 'Hapus Data?',
                    text: `Yakin ingin menghapus "${name}"?`,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal',
                });
                confirmed = r.isConfirmed;
            }
            if (!confirmed) return;

            try {
                const res = await fetch(`${urls.base}/${id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                });
                const data = await res.json();
                if (data.status === 'success') {
                    toast(data.message || 'Data dihapus.');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    toast(data.message || 'Gagal menghapus data.', 'danger');
                }
            } catch (err) {
                toast('Terjadi kesalahan koneksi server.', 'danger');
            }
        });
    });

    // -----------------------------------------------------------------
    // Kelola anggota
    // -----------------------------------------------------------------
    const anggotaBody = document.getElementById('anggotaEkskulTableBody');

    const renderAnggota = (rows) => {
        if (!anggotaBody) return;
        if (!rows.length) {
            anggotaBody.innerHTML = `<tr><td colspan="5" style="padding: 24px; text-align: center; color: var(--text-muted);">Belum ada anggota.</td></tr>`;
            return;
        }
        anggotaBody.innerHTML = rows.map((a, i) => {
            const ident = [a.nisn ? `NISN: ${a.nisn}` : '', a.nipd ? `NIPD: ${a.nipd}` : ''].filter(Boolean).join(' | ') || '-';
            return `<tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 10px 14px; text-align: center;">${i + 1}</td>
                <td style="padding: 10px 14px; font-weight: 600;">${a.nama || '-'}</td>
                <td style="padding: 10px 14px;">${ident}</td>
                <td style="padding: 10px 14px;">${a.nama_rombel || '-'}</td>
                <td style="padding: 10px 14px; text-align: right;">
                    <button type="button" class="btn-icon danger btn-remove-anggota" data-anggota="${a.id}" title="Hapus Anggota">
                        <i class="fas fa-user-minus"></i>
                    </button>
                </td>
            </tr>`;
        }).join('');
    };

    const loadAnggota = async (ekskulId) => {
        if (anggotaBody) {
            anggotaBody.innerHTML = `<tr><td colspan="5" style="padding: 24px; text-align: center; color: var(--text-muted);"><i class="fas fa-spinner fa-spin me-2"></i> Memuat...</td></tr>`;
        }
        try {
            const res = await fetch(`${urls.base}/${ekskulId}`, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            if (data.status === 'success') {
                renderAnggota(data.anggota || []);
            } else {
                renderAnggota([]);
            }
        } catch (err) {
            renderAnggota([]);
        }
    };

    document.querySelectorAll('.btn-kelola-anggota').forEach((btn) => {
        btn.addEventListener('click', () => {
            const id = btn.dataset.id;
            document.getElementById('anggotaEkskulId').value = id;
            document.getElementById('anggotaEkskulNama').textContent = btn.dataset.nama || '-';
            const selected = document.getElementById('ekskulAnggotaSelected');
            if (selected) selected.replaceChildren();
            const search = document.getElementById('ekskulAnggotaSearch');
            if (search) search.value = '';
            openModal('modalAnggotaEkskul');
            loadAnggota(id);
        });
    });

    document.getElementById('formAnggotaEkskul')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('anggotaEkskulId').value;
        const form = e.currentTarget;
        const fd = new FormData(form);
        if (!fd.getAll('peserta_didik_id[]').length) {
            toast('Pilih minimal satu peserta didik dari pencarian.', 'danger');
            return;
        }
        try {
            const res = await fetch(`${urls.base}/${id}/anggota`, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                body: fd,
            });
            const data = await res.json();
            if (data.status === 'success') {
                toast(data.message || 'Anggota ditambahkan.');
                document.getElementById('ekskulAnggotaSelected')?.replaceChildren();
                const search = document.getElementById('ekskulAnggotaSearch');
                if (search) search.value = '';
                loadAnggota(id);
            } else {
                toast(data.message || 'Gagal menambahkan anggota.', 'danger');
            }
        } catch (err) {
            toast('Terjadi kesalahan koneksi server.', 'danger');
        }
    });

    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-remove-anggota');
        if (!btn) return;
        const ekskulId = document.getElementById('anggotaEkskulId').value;
        try {
            const res = await fetch(`${urls.base}/${ekskulId}/anggota/${btn.dataset.anggota}`, {
                method: 'DELETE',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
            });
            const data = await res.json();
            if (data.status === 'success') {
                toast(data.message || 'Anggota dihapus.');
                loadAnggota(ekskulId);
            } else {
                toast(data.message || 'Gagal menghapus anggota.', 'danger');
            }
        } catch (err) {
            toast('Terjadi kesalahan koneksi server.', 'danger');
        }
    });
});
