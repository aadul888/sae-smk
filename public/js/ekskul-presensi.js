/**
 * Modul JavaScript: Presensi & Jurnal Ekstrakurikuler (SAE Standardized)
 * Catat kehadiran anggota per pertemuan, lalu isi jurnal (materi/uraian).
 */
document.addEventListener('DOMContentLoaded', () => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const config = document.getElementById('tableDataContainer') || document.body;
    const urls = {
        store: config.dataset.presensiStore || '',
        base: config.dataset.presensiBase || '',
    };

    const esc = (v) =>
        String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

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

    const form = document.getElementById('formPresensiEkskul');
    const modalTitle = document.getElementById('presensiModalTitle');

    const statusSelects = () => Array.from(document.querySelectorAll('.presensi-status-select'));
    const ketInputs = () => Array.from(document.querySelectorAll('.presensi-ket-input'));

    const resetForm = () => {
        if (!form) return;
        form.reset();
        document.getElementById('presensiId').value = '';
        document.getElementById('presensiTanggal').value = new Date().toISOString().slice(0, 10);
        statusSelects().forEach((s) => (s.value = 'H'));
        ketInputs().forEach((i) => (i.value = ''));
    };

    const setPresensi = (rows) => {
        statusSelects().forEach((s) => (s.value = 'H'));
        ketInputs().forEach((i) => (i.value = ''));
        (rows || []).forEach((row) => {
            const s = document.querySelector(`.presensi-status-select[data-pd="${CSS.escape(String(row.peserta_didik_id))}"]`);
            const k = document.querySelector(`.presensi-ket-input[data-pd="${CSS.escape(String(row.peserta_didik_id))}"]`);
            if (s) s.value = row.status || 'H';
            if (k) k.value = row.keterangan || '';
        });
    };

    document.getElementById('btnOpenPresensiModal')?.addEventListener('click', () => {
        resetForm();
        if (modalTitle) modalTitle.innerHTML = '<i class="fas fa-clipboard-check text-primary"></i> Presensi &amp; Jurnal Pertemuan';
        openModal('modalPresensiEkskul');
        document.getElementById('presensiMateri')?.focus();
    });

    const loadDetail = async (id) => {
        const res = await fetch(`${urls.base}/${id}`, { headers: { Accept: 'application/json' } });
        const data = await res.json();
        return data.status === 'success' ? data : null;
    };

    document.querySelectorAll('.btn-edit-presensi').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const data = await loadDetail(btn.dataset.id);
            if (!data) return toast('Gagal memuat data pertemuan.', 'danger');
            const p = data.pertemuan;
            resetForm();
            document.getElementById('presensiId').value = p.id;
            document.getElementById('presensiTanggal').value = p.tanggal || '';
            document.getElementById('presensiKe').value = p.pertemuan_ke || '';
            document.getElementById('presensiJamMulai').value = p.jam_mulai || '';
            document.getElementById('presensiJamSelesai').value = p.jam_selesai || '';
            document.getElementById('presensiMateri').value = p.materi || '';
            document.getElementById('presensiUraian').value = p.uraian || '';
            document.getElementById('presensiCatatan').value = p.catatan || '';
            setPresensi(data.presensi);
            if (modalTitle) modalTitle.innerHTML = '<i class="fas fa-pen-to-square text-primary"></i> Ubah Presensi &amp; Jurnal';
            openModal('modalPresensiEkskul');
        });
    });

    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const id = document.getElementById('presensiId').value;
        const fd = new FormData(form);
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
                closeModal('modalPresensiEkskul');
                setTimeout(() => window.location.reload(), 600);
            } else {
                toast(data.message || 'Gagal menyimpan data.', 'danger');
            }
        } catch (err) {
            toast('Terjadi kesalahan koneksi server.', 'danger');
        }
    });

    document.querySelectorAll('.btn-delete-presensi').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const id = btn.dataset.id;
            const label = btn.dataset.label || 'pertemuan ini';
            let confirmed = false;
            if (window.SAE && typeof window.SAE.confirm === 'function') {
                confirmed = await window.SAE.confirm(`Hapus pertemuan tanggal ${label}?`, 'Hapus Data?', 'warning');
            } else if (typeof Swal !== 'undefined') {
                const r = await Swal.fire({
                    title: 'Hapus Data?',
                    text: `Hapus pertemuan tanggal ${label}?`,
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
                    toast(data.message || 'Pertemuan dihapus.');
                    setTimeout(() => window.location.reload(), 600);
                } else {
                    toast(data.message || 'Gagal menghapus pertemuan.', 'danger');
                }
            } catch (err) {
                toast('Terjadi kesalahan koneksi server.', 'danger');
            }
        });
    });

    const STATUS_META = {
        H: { label: 'Hadir', color: 'var(--success, #10b981)', bg: 'rgba(16,185,129,0.15)' },
        I: { label: 'Izin', color: 'var(--primary, #3b82f6)', bg: 'rgba(59,130,246,0.15)' },
        S: { label: 'Sakit', color: 'var(--purple, #8b5cf6)', bg: 'rgba(139,92,246,0.15)' },
        A: { label: 'Alpa', color: 'var(--danger, #ef4444)', bg: 'rgba(239,68,68,0.15)' },
    };

    document.querySelectorAll('.btn-detail-presensi').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const data = await loadDetail(btn.dataset.id);
            if (!data) return toast('Gagal memuat data pertemuan.', 'danger');
            const p = data.pertemuan;
            const rows = (data.presensi || []).map((r, i) => {
                const m = STATUS_META[r.status] || STATUS_META.H;
                return `<tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 8px 12px; text-align: center; color: var(--text-muted);">${i + 1}</td>
                    <td style="padding: 8px 12px; font-weight: 600;">${esc(r.nama || '-')}</td>
                    <td style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">${esc(r.nisn || r.nipd || '-')}</td>
                    <td style="padding: 8px 12px; text-align: center;">
                        <span style="display: inline-block; padding: 3px 10px; border-radius: var(--radius-sm, 6px); font-weight: 700; font-size: var(--text-xs, 0.75rem); color: ${m.color}; background: ${m.bg};">${m.label}</span>
                    </td>
                    <td style="padding: 8px 12px; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">${esc(r.keterangan || '-')}</td>
                </tr>`;
            }).join('');

            const body = document.getElementById('detailPresensiBody');
            if (body) {
                body.innerHTML = `
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px;">
                        <div><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Tanggal</div><div style="font-weight: 700;">${esc(p.tanggal || '-')}</div></div>
                        <div><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Pertemuan Ke</div><div style="font-weight: 700;">#${esc(p.pertemuan_ke || '-')}</div></div>
                        <div><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Jam</div><div style="font-weight: 700;">${esc(p.jam_mulai || '—')} – ${esc(p.jam_selesai || '—')}</div></div>
                    </div>
                    <div style="margin-bottom: 8px;"><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Materi / Kegiatan</div><div style="font-weight: 700;">${esc(p.materi || '-')}</div></div>
                    ${p.uraian ? `<div style="margin-bottom: 8px;"><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Uraian</div><div>${esc(p.uraian)}</div></div>` : ''}
                    ${p.catatan ? `<div style="margin-bottom: 8px;"><div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Catatan</div><div>${esc(p.catatan)}</div></div>` : ''}
                    <div style="font-weight: 700; margin: 12px 0 6px;">Presensi (${(data.presensi || []).length})</div>
                    <div style="overflow-x: auto; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px);">
                        <table style="width: 100%; border-collapse: collapse; font-size: var(--text-sm, 0.8125rem);">
                            <thead><tr style="border-bottom: 1px solid var(--border-color);">
                                <th style="padding: 8px 12px; width: 40px; text-align: center; color: var(--text-muted);">No</th>
                                <th style="padding: 8px 12px; text-align: left; color: var(--text-muted);">Nama</th>
                                <th style="padding: 8px 12px; text-align: left; color: var(--text-muted);">NISN</th>
                                <th style="padding: 8px 12px; text-align: center; color: var(--text-muted);">Status</th>
                                <th style="padding: 8px 12px; text-align: left; color: var(--text-muted);">Keterangan</th>
                            </tr></thead>
                            <tbody>${rows || '<tr><td colspan="5" style="padding: 16px; text-align: center; color: var(--text-muted);">Tidak ada data presensi.</td></tr>'}</tbody>
                        </table>
                    </div>`;
            }
            openModal('modalDetailPresensi');
        });
    });
});
