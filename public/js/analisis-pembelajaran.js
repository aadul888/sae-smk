/**
 * Modul Analisis Pembelajaran — SAE
 * AJAX: tambah baris, simpan sel input analisis,
 * simpan sel struktur kurikulum, dan CRUD referensi kelompok/mapel.
 */

document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '/dashboard/master-data/analisis-pembelajaran';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // Tab versi mobile (select) → pindah halaman.
    document.getElementById('tabAnalisisMobile')?.addEventListener('change', function () {
        if (this.value) window.location.href = this.value;
    });

    const jsonHeaders = {
        'X-CSRF-TOKEN': csrfToken,
        'Accept': 'application/json',
        'Content-Type': 'application/json',
    };

    function postJson(url, payload) {
        return fetch(url, { method: 'POST', headers: jsonHeaders, body: JSON.stringify(payload) })
            .then(async (res) => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Permintaan gagal.');
                return data;
            });
    }

    function deleteJson(url) {
        return fetch(url, { method: 'DELETE', headers: jsonHeaders })
            .then(async (res) => {
                const data = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(data.message || 'Gagal menghapus.');
                return data;
            });
    }

    function toggle(el, show) {
        if (el) el.style.display = show ? 'flex' : 'none';
    }

    function toast(type, text) {
        return Swal.fire({ icon: type, title: type === 'success' ? 'Tersimpan' : 'Gagal', text, timer: 1400, showConfirmButton: false });
    }

    // ---------- Modal tambah baris analisis ----------
    const modal = document.getElementById('modalAnalisis');
    const form = document.getElementById('formAnalisis');
    const selectRombel = document.getElementById('analisisRombel');
    const selectMapel = document.getElementById('analisisMapel');
    const selectGuru = document.getElementById('analisisGuru');

    function loadOpsi() {
        selectMapel.innerHTML = '<option value="">Memuat mata pelajaran...</option>';
        selectMapel.disabled = true;

        fetch(`${baseUrl}/opsi`, { headers: { Accept: 'application/json' } })
            .then((res) => res.json())
            .then((data) => {
                selectMapel.innerHTML = '<option value="">-- Pilih Mata Pelajaran --</option>';
                (data.mapel || []).forEach((m) => {
                    const opt = document.createElement('option');
                    opt.value = m.mata_pelajaran_id;
                    opt.dataset.nama = m.nama_mata_pelajaran;
                    opt.textContent = m.nama_mata_pelajaran;
                    selectMapel.appendChild(opt);
                });
                selectMapel.disabled = false;

                selectGuru.innerHTML = '<option value="">Belum Ditugaskan</option>';
                (data.guru || []).forEach((g) => {
                    const opt = document.createElement('option');
                    opt.value = g.ptk_id;
                    opt.textContent = g.nama + (g.nip ? ` (NIP ${g.nip})` : '');
                    selectGuru.appendChild(opt);
                });
                selectGuru.disabled = false;
            })
            .catch(() => {
                selectMapel.innerHTML = '<option value="">Gagal memuat mata pelajaran</option>';
            });
    }

    document.getElementById('btnTambahAnalisis')?.addEventListener('click', function () {
        form?.reset();
        toggle(modal, true);
        loadOpsi();
    });

    document.querySelectorAll('[data-analisis-close]').forEach((btn) => {
        btn.addEventListener('click', () => toggle(modal, false));
    });

    form?.addEventListener('submit', function (event) {
        event.preventDefault();

        const selected = selectMapel?.selectedOptions[0];
        const payload = {
            rombongan_belajar_id: selectRombel?.value || '',
            mata_pelajaran_id: selectMapel?.value || '',
            nama_mata_pelajaran: selected?.dataset?.nama || selected?.textContent || '',
            ptk_id: selectGuru?.value || null,
            jam: parseInt(document.getElementById('analisisJam')?.value, 10) || 0,
        };

        if (!payload.rombongan_belajar_id || !payload.mata_pelajaran_id) {
            Swal.fire({ icon: 'warning', title: 'Lengkapi dulu', text: 'Rombel dan mata pelajaran wajib dipilih.' });
            return;
        }

        postJson(`${baseUrl}/grid`, payload)
            .then(() => {
                toggle(modal, false);
                return Swal.fire({ icon: 'success', title: 'Tersimpan', timer: 1200, showConfirmButton: false });
            })
            .then(() => window.location.reload())
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
    });

    // ---------- Struktur kurikulum: simpan sel ----------
    const strukturGrid = document.querySelector('.struktur-grid-wrap');

    // Ganti jurusan → muat ulang struktur jurusan tersebut.
    document.getElementById('jurusanStruktur')?.addEventListener('change', function () {
        this.form?.submit();
    });

    function recalcStruktur(input) {
        const field = input.dataset.field;
        const bucket = input.dataset.subtotal;

        let sub = 0;
        strukturGrid.querySelectorAll(`input.sk-cell[data-subtotal="${bucket}"][data-field="${field}"]`).forEach((el) => {
            sub += parseInt(el.value, 10) || 0;
        });
        const subCell = strukturGrid.querySelector(`[data-subtotal-cell="${bucket}"][data-field="${field}"]`);
        if (subCell) subCell.textContent = sub;

        let grand = 0;
        strukturGrid.querySelectorAll(`input.sk-cell[data-field="${field}"]`).forEach((el) => {
            grand += parseInt(el.value, 10) || 0;
        });
        const grandCell = strukturGrid.querySelector(`[data-grand="${field}"]`);
        if (grandCell) grandCell.textContent = grand;
    }

    strukturGrid?.addEventListener('focusin', function (event) {
        const input = event.target.closest('input.sk-cell');
        if (input) input.select();
    });

    // Navigasi cepat: panah / Enter pindah sel, jadi pengisian tidak perlu klik.
    strukturGrid?.addEventListener('keydown', function (event) {
        const input = event.target.closest('input.sk-cell');
        if (!input) return;

        const row = input.closest('tr');
        const rowInputs = row ? [...row.querySelectorAll('input.sk-cell')] : [];
        const col = rowInputs.indexOf(input);
        const dataRows = [...strukturGrid.querySelectorAll('tr')]
            .filter((tr) => tr.querySelector('input.sk-cell'));
        const rowIndex = dataRows.indexOf(row);

        let target = null;
        if (event.key === 'ArrowRight') target = rowInputs[col + 1];
        else if (event.key === 'ArrowLeft') target = rowInputs[col - 1];
        else if (event.key === 'ArrowDown' || event.key === 'Enter') {
            target = dataRows[rowIndex + 1]?.querySelectorAll('input.sk-cell')[col];
        } else if (event.key === 'ArrowUp') {
            target = dataRows[rowIndex - 1]?.querySelectorAll('input.sk-cell')[col];
        }

        if (target) {
            event.preventDefault();
            target.focus();
            target.select();
        }
    });

    strukturGrid?.addEventListener('change', function (event) {
        const input = event.target.closest('input.sk-cell');
        if (!input) return;

        postJson(`${baseUrl}/struktur`, {
            mapel_id: input.dataset.mapel,
            field: input.dataset.field,
            jam: parseInt(input.value, 10) || 0,
            jurusan_id: strukturGrid.dataset.jurusan || null,
        })
            .then(() => {
                recalcStruktur(input);
                input.classList.add('is-saved');
                setTimeout(() => input.classList.remove('is-saved'), 700);
            })
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.message }));
    });

    // ---------- Referensi: kelompok mapel ----------
    const modalKelompok = document.getElementById('modalKelompok');
    const formKelompok = document.getElementById('formKelompok');

    function resetKelompok() {
        formKelompok?.reset();
        if (document.getElementById('kelompokId')) document.getElementById('kelompokId').value = '';
        if (document.getElementById('kelompokUrutan')) document.getElementById('kelompokUrutan').value = '';
        const wrap = document.getElementById('kelompokUrutanWrap');
        if (wrap) wrap.style.display = 'none';
    }

    document.getElementById('btnTambahKelompok')?.addEventListener('click', function () {
        resetKelompok();
        toggle(modalKelompok, true);
    });

    document.querySelectorAll('[data-kelompok-close]').forEach((btn) => {
        btn.addEventListener('click', () => toggle(modalKelompok, false));
    });

    document.querySelectorAll('[data-kelompok-edit]').forEach((btn) => {
        btn.addEventListener('click', function () {
            resetKelompok();
            document.getElementById('kelompokId').value = this.dataset.id;
            document.getElementById('kelompokKode').value = this.dataset.kode || '';
            document.getElementById('kelompokNama').value = this.dataset.nama || '';
            document.getElementById('kelompokUrutan').value = this.dataset.urutan || '';
            const wrap = document.getElementById('kelompokUrutanWrap');
            if (wrap) wrap.style.display = 'block';
            toggle(modalKelompok, true);
        });
    });

    formKelompok?.addEventListener('submit', function (event) {
        event.preventDefault();

        postJson(`${baseUrl}/referensi/kelompok`, {
            id: document.getElementById('kelompokId')?.value || null,
            kode: document.getElementById('kelompokKode')?.value || '',
            nama: document.getElementById('kelompokNama')?.value || '',
            urutan: document.getElementById('kelompokUrutan')?.value
                ? parseInt(document.getElementById('kelompokUrutan').value, 10)
                : null,
        })
            .then(() => {
                toggle(modalKelompok, false);
                return toast('success');
            })
            .then(() => window.location.reload())
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
    });

    document.querySelectorAll('[data-kelompok-hapus]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nama = this.dataset.nama || 'kelompok ini';

            window.SAE.confirm(`Hapus kelompok <strong>${nama}</strong>? Mapel di dalamnya ikut terhapus.`, 'Hapus Kelompok', 'warning', 'Ya, Hapus', 'Batal')
                .then((ok) => {
                    if (!ok) return;
                    deleteJson(`${baseUrl}/referensi/kelompok/${id}`)
                        .then(() => toast('success'))
                        .then(() => window.location.reload())
                        .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
                });
        });
    });

    // ---------- Referensi: mata pelajaran ----------
    const modalMapelRef = document.getElementById('modalMapelRef');
    const formMapelRef = document.getElementById('formMapelRef');

    function resetMapelRef() {
        formMapelRef?.reset();
        if (document.getElementById('mapelRefId')) document.getElementById('mapelRefId').value = '';
        if (document.getElementById('mapelRefUrutan')) document.getElementById('mapelRefUrutan').value = '';
        const wrap = document.getElementById('mapelRefUrutanWrap');
        if (wrap) wrap.style.display = 'none';
    }

    document.getElementById('btnTambahMapelRef')?.addEventListener('click', function () {
        resetMapelRef();
        toggle(modalMapelRef, true);
    });

    document.querySelectorAll('[data-mapel-ref-close]').forEach((btn) => {
        btn.addEventListener('click', () => toggle(modalMapelRef, false));
    });

    document.querySelectorAll('[data-mapel-ref-edit]').forEach((btn) => {
        btn.addEventListener('click', function () {
            resetMapelRef();
            document.getElementById('mapelRefId').value = this.dataset.id;
            document.getElementById('mapelRefKelompok').value = this.dataset.kelompok || '';
            document.getElementById('mapelRefNama').value = this.dataset.nama || '';
            document.getElementById('mapelRefUrutan').value = this.dataset.urutan || '';
            const wrap = document.getElementById('mapelRefUrutanWrap');
            if (wrap) wrap.style.display = 'block';
            toggle(modalMapelRef, true);
        });
    });

    formMapelRef?.addEventListener('submit', function (event) {
        event.preventDefault();

        postJson(`${baseUrl}/referensi/mapel`, {
            id: document.getElementById('mapelRefId')?.value || null,
            kelompok_id: document.getElementById('mapelRefKelompok')?.value || '',
            nama: document.getElementById('mapelRefNama')?.value || '',
            urutan: document.getElementById('mapelRefUrutan')?.value
                ? parseInt(document.getElementById('mapelRefUrutan').value, 10)
                : null,
        })
            .then(() => {
                toggle(modalMapelRef, false);
                return toast('success');
            })
            .then(() => window.location.reload())
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
    });

    document.querySelectorAll('[data-mapel-ref-hapus]').forEach((btn) => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id;
            const nama = this.dataset.nama || 'mapel ini';

            window.SAE.confirm(`Hapus mata pelajaran <strong>${nama}</strong>?`, 'Hapus Mapel', 'warning', 'Ya, Hapus', 'Batal')
                .then((ok) => {
                    if (!ok) return;
                    deleteJson(`${baseUrl}/referensi/mapel/${id}`)
                        .then(() => toast('success'))
                        .then(() => window.location.reload())
                        .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal', text: err.message }));
                });
        });
    });

    // ---------- Input analisis: simpan sel ----------
    const container = document.querySelector('.analisis-grid-wrap:not(.struktur-grid-wrap)');
    if (!container) return;

    function recalcRow(row) {
        let total = 0;
        row.querySelectorAll('input.ag-cell').forEach((input) => {
            total += parseInt(input.value, 10) || 0;
        });
        const jml = row.querySelector('.ag-total');
        if (jml) jml.textContent = total;
        return total;
    }

    function recalcTotals() {
        const totals = new Map();

        container.querySelectorAll('tbody tr').forEach((row) => {
            row.querySelectorAll('input.ag-cell').forEach((input) => {
                const key = input.dataset.rombel;
                totals.set(key, (totals.get(key) || 0) + (parseInt(input.value, 10) || 0));
            });
        });

        let grand = 0;
        container.querySelectorAll('tfoot th[data-rombel]').forEach((cell) => {
            const sum = totals.get(cell.dataset.rombel) || 0;
            cell.textContent = sum;
            grand += sum;
        });

        const grandCell = document.getElementById('gridGrandTotal');
        if (grandCell) grandCell.textContent = grand;
    }

    container.addEventListener('change', function (event) {
        const input = event.target.closest('input.ag-cell');
        if (!input) return;

        const row = input.closest('tr');
        const payload = {
            rombongan_belajar_id: input.dataset.rombel,
            mata_pelajaran_id: input.dataset.mapel,
            nama_mata_pelajaran: input.dataset.namaMapel,
            ptk_id: input.dataset.ptk || null,
            jam: parseInt(input.value, 10) || 0,
        };

        postJson(`${baseUrl}/grid`, payload)
            .then((data) => {
                input.classList.toggle('over', !!data.over);
                recalcRow(row);
                recalcTotals();
            })
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.message }));
    });
});
