/**
 * Modul Analisis Pembelajaran — SAE
 * AJAX: tambah baris, simpan sel input analisis,
 * simpan sel input analisis, dan CRUD referensi kelompok/mapel.
 */

document.addEventListener('DOMContentLoaded', function () {
    const baseUrl = '/dashboard/master-data/analisis-pembelajaran';
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

    // Tab versi mobile (select) → pindah halaman.
    document.getElementById('tabAnalisisMobile')?.addEventListener('change', function () {
        if (this.value) window.location.href = this.value;
    });

    // ---------- Ringkasan Analisis: grafik dari Input Analisis ----------
    const chartPayloadEl = document.getElementById('analisisChartPayload');
    if (chartPayloadEl && typeof Chart !== 'undefined') {
        let payload = null;
        try {
            payload = JSON.parse(chartPayloadEl.textContent || '{}');
        } catch (err) {
            payload = null;
        }

        if (payload && payload.total > 0) {
            const styles = getComputedStyle(document.documentElement);
            const textColor = styles.getPropertyValue('--text-color').trim() || '#e2e8f0';
            const gridColor = 'rgba(148, 163, 184, 0.18)';
            const palette = ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#06b6d4', '#ec4899', '#84cc16'];

            Chart.defaults.color = textColor;
            Chart.defaults.font.family = styles.getPropertyValue('--font-family').trim() || 'inherit';

            const baseOpts = {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { labels: { color: textColor, boxWidth: 12, padding: 12 } },
                },
            };

            const statusColors = { lebih: '#ef4444', pas: '#10b981', kurang: '#f59e0b' };

            // Plugin kecil: angka dalam badge solid agar jelas di tema terang/gelap.
            const badgeBg = styles.getPropertyValue('--bg-card').trim() || '#ffffff';
            const valueLabels = {
                id: 'valueLabels',
                afterDatasetsDraw(chart) {
                    const meta = chart.getDatasetMeta(0);
                    if (!meta || meta.hidden) return;
                    const data = chart.data.datasets[0]?.data || [];
                    const type = chart.config.type;
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.textBaseline = 'middle';
                    ctx.font = '700 12px ' + (Chart.defaults.font.family || 'sans-serif');

                    const badge = (text, x, y, align) => {
                        const w = ctx.measureText(text).width + 10;
                        const h = 18;
                        const left = align === 'left' ? x : x - w / 2;
                        const top = y - h / 2;
                        ctx.fillStyle = badgeBg;
                        ctx.strokeStyle = 'rgba(148, 163, 184, 0.45)';
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        if (ctx.roundRect) {
                            ctx.roundRect(left, top, w, h, 6);
                        } else {
                            ctx.rect(left, top, w, h);
                        }
                        ctx.fill();
                        ctx.stroke();
                        ctx.fillStyle = textColor;
                        ctx.textAlign = 'center';
                        ctx.fillText(text, left + w / 2, y + 1);
                    };

                    meta.data.forEach((el, i) => {
                        const val = data[i];
                        if (val == null) return;
                        if (type === 'doughnut' || type === 'pie') {
                            if (el.endAngle - el.startAngle < 0.35) return;
                            const mid = (el.startAngle + el.endAngle) / 2;
                            const r = (el.innerRadius + el.outerRadius) / 2;
                            const x = el.x + Math.cos(mid) * r;
                            const y = el.y + Math.sin(mid) * r;
                            ctx.save();
                            ctx.fillStyle = '#fff';
                            ctx.font = '800 13px ' + (Chart.defaults.font.family || 'sans-serif');
                            ctx.shadowColor = 'rgba(0, 0, 0, 0.55)';
                            ctx.shadowBlur = 4;
                            ctx.textAlign = 'center';
                            ctx.fillText(val, x, y);
                            ctx.restore();
                            return;
                        }
                        if (type === 'bar' && chart.options.indexAxis === 'y') {
                            badge(val, el.x + 6, el.y, 'left');
                        } else {
                            badge(val, el.x, el.y - (type === 'line' ? 15 : 13), 'center');
                        }
                    });
                    ctx.restore();
                },
            };

            const ctxGuru = document.getElementById('chartBebanGuru')?.getContext('2d');
            if (ctxGuru) {
                new Chart(ctxGuru, {
                    type: 'bar',
                    plugins: [valueLabels],
                    data: {
                        labels: payload.guru.labels || [],
                        datasets: [{
                            label: 'Total JP/minggu',
                            data: payload.guru.data || [],
                            backgroundColor: (payload.guru.status || []).map((s) => statusColors[s] || '#6366f1'),
                            borderRadius: 6,
                            maxBarThickness: 38,
                        }],
                    },
                    options: {
                        ...baseOpts,
                        plugins: { ...baseOpts.plugins, legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor, maxRotation: 40, minRotation: 0 } },
                            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                        },
                    },
                });
            }

            const ctxStatus = document.getElementById('chartStatusGuru')?.getContext('2d');
            if (ctxStatus) {
                new Chart(ctxStatus, {
                    type: 'doughnut',
                    plugins: [valueLabels],
                    data: {
                        labels: payload.statusGuru.labels || [],
                        datasets: [{
                            data: payload.statusGuru.data || [],
                            backgroundColor: ['#ef4444', '#10b981', '#f59e0b'],
                            borderColor: 'transparent',
                            hoverOffset: 6,
                        }],
                    },
                    options: {
                        ...baseOpts,
                        cutout: '58%',
                        plugins: { ...baseOpts.plugins, legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12, padding: 12 } } },
                    },
                });
            }

            const ctxLinier = document.getElementById('chartLinier')?.getContext('2d');
            if (ctxLinier) {
                new Chart(ctxLinier, {
                    type: 'pie',
                    plugins: [valueLabels],
                    data: {
                        labels: payload.linier.labels || [],
                        datasets: [{
                            data: payload.linier.data || [],
                            backgroundColor: ['#10b981', '#ef4444'],
                            borderColor: 'transparent',
                            hoverOffset: 6,
                        }],
                    },
                    options: {
                        ...baseOpts,
                        plugins: { ...baseOpts.plugins, legend: { position: 'bottom', labels: { color: textColor, boxWidth: 12, padding: 12 } } },
                    },
                });
            }

            const ctxTingkat = document.getElementById('chartJamTingkat')?.getContext('2d');
            if (ctxTingkat) {
                new Chart(ctxTingkat, {
                    type: 'line',
                    plugins: [valueLabels],
                    data: {
                        labels: payload.tingkat.labels || [],
                        datasets: [{
                            label: 'Total JP/minggu',
                            data: payload.tingkat.data || [],
                            borderColor: '#10b981',
                            backgroundColor: 'rgba(16, 185, 129, 0.16)',
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 5,
                            pointBackgroundColor: '#10b981',
                        }],
                    },
                    options: {
                        ...baseOpts,
                        plugins: { ...baseOpts.plugins, legend: { display: false } },
                        scales: {
                            x: { grid: { display: false }, ticks: { color: textColor } },
                            y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                        },
                    },
                });
            }

            const ctxMapel = document.getElementById('chartTopMapel')?.getContext('2d');
            if (ctxMapel) {
                new Chart(ctxMapel, {
                    type: 'bar',
                    plugins: [valueLabels],
                    data: {
                        labels: payload.mapel.labels || [],
                        datasets: [{
                            label: 'Total JP/minggu',
                            data: payload.mapel.data || [],
                            backgroundColor: palette,
                            borderRadius: 6,
                            maxBarThickness: 26,
                        }],
                    },
                    options: {
                        ...baseOpts,
                        indexAxis: 'y',
                        plugins: { ...baseOpts.plugins, legend: { display: false } },
                        scales: {
                            x: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: textColor, precision: 0 } },
                            y: {
                                grid: { display: false },
                                ticks: {
                                    color: textColor,
                                    callback(value) {
                                        const label = this.getLabelForValue(value);
                                        return label.length > 32 ? label.slice(0, 31) + '…' : label;
                                    },
                                },
                            },
                        },
                    },
                });
            }
        }
    }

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
                selectMapel.innerHTML = '<option value="">— Mapel belum diisi —</option>';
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
            mata_pelajaran_id: selectMapel?.value || null,
            nama_mata_pelajaran: selectMapel?.value ? (selected?.dataset?.nama || selected?.textContent || '') : '',
            ptk_id: selectGuru?.value || null,
            jam: parseInt(document.getElementById('analisisJam')?.value, 10) || 0,
        };

        if (!payload.rombongan_belajar_id) {
            Swal.fire({ icon: 'warning', title: 'Lengkapi dulu', text: 'Rombel wajib dipilih.' });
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
        if (document.getElementById('mapelRefLokal')) document.getElementById('mapelRefLokal').value = '';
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
            if (document.getElementById('mapelRefLokal')) document.getElementById('mapelRefLokal').value = this.dataset.lokal || '';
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
            nama_lokal: document.getElementById('mapelRefLokal')?.value || '',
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
    const container = document.querySelector('.analisis-grid-wrap');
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

    container.addEventListener('click', function (event) {
        const tombolTambah = event.target.closest('.ag-mapel-add');
        if (tombolTambah) {
            tombolTambah.disabled = true;
            postJson(`${baseUrl}/grid-mapel-tambah`, { ptk_id: tombolTambah.dataset.ptk || '' })
                .then(() => window.location.reload())
                .catch((err) => {
                    tombolTambah.disabled = false;
                    Swal.fire({ icon: 'error', title: 'Gagal menambah mapel', text: err.message });
                });
            return;
        }

        const tombolHapus = event.target.closest('.ag-mapel-delete');
        if (tombolHapus) {
            Swal.fire({
                icon: 'warning',
                title: 'Hapus mata pelajaran?',
                text: 'Jam dan jadwal untuk mapel ini ikut terhapus.',
                showCancelButton: true,
                confirmButtonText: 'Hapus',
                cancelButtonText: 'Batal',
            }).then((hasil) => {
                if (!hasil.isConfirmed) return;
                tombolHapus.disabled = true;
                postJson(`${baseUrl}/grid-mapel-hapus`, {
                    ptk_id: tombolHapus.dataset.ptk || '',
                    mapel_id: tombolHapus.dataset.mapel || null,
                    plan_id: tombolHapus.dataset.planId ? parseInt(tombolHapus.dataset.planId, 10) : null,
                })
                    .then(() => window.location.reload())
                    .catch((err) => {
                        tombolHapus.disabled = false;
                        Swal.fire({ icon: 'error', title: 'Gagal menghapus mapel', text: err.message });
                    });
            });
        }
    });

    container.addEventListener('change', function (event) {
        const mapelSelect = event.target.closest('select.ag-mapel-select');
        if (mapelSelect) {
            const row = mapelSelect.closest('tr');
            const lama = mapelSelect.dataset.oldMapel || '';
            const baru = mapelSelect.value || '';
            const opt = mapelSelect.selectedOptions[0];
            const nama = baru ? (opt?.dataset?.nama || opt?.textContent?.trim() || '') : '';

            mapelSelect.disabled = true;
            postJson(`${baseUrl}/grid-mapel`, {
                ptk_id: mapelSelect.dataset.ptk || '',
                mapel_lama: lama || null,
                mapel_baru: baru || null,
                nama_mata_pelajaran: nama,
                plan_id: mapelSelect.dataset.planId ? parseInt(mapelSelect.dataset.planId, 10) : null,
            })
                .then((data) => {
                    mapelSelect.dataset.oldMapel = baru;
                    mapelSelect.dataset.planId = data.plan_id ? String(data.plan_id) : '';
                    row.querySelectorAll('input.ag-cell').forEach((input) => {
                        input.dataset.mapel = baru;
                        input.dataset.namaMapel = nama;
                    });
                    mapelSelect.disabled = false;
                })
                .catch((err) => {
                    mapelSelect.value = lama;
                    mapelSelect.disabled = false;
                    Swal.fire({ icon: 'error', title: 'Gagal menyimpan mapel', text: err.message });
                });
            return;
        }

        const input = event.target.closest('input.ag-cell');
        if (!input) return;

        const row = input.closest('tr');
        const jam = parseInt(input.value, 10) || 0;
        input.classList.toggle('is-zero', jam === 0);
        const payload = {
            rombongan_belajar_id: input.dataset.rombel,
            mata_pelajaran_id: input.dataset.mapel || null,
            nama_mata_pelajaran: input.dataset.namaMapel || '',
            ptk_id: input.dataset.ptk || null,
            jam: jam,
        };

        postJson(`${baseUrl}/grid`, payload)
            .then((data) => {
                const over = !!data.over;
                const pesan = over
                    ? (data.message || `Total ${data.total} JP melebihi ketentuan ${data.max} JP.`)
                    : '';

                // Tandai semua sel dengan rombel + mapel yang sama (bisa lintas guru).
                container.querySelectorAll('input.ag-cell').forEach((cell) => {
                    if (cell.dataset.rombel !== payload.rombongan_belajar_id) return;
                    if ((cell.dataset.mapel || '') !== (payload.mata_pelajaran_id || '')) return;
                    cell.classList.toggle('over', over);
                    cell.title = pesan;
                });

                recalcRow(row);
                recalcTotals();

                if (over) {
                    Swal.fire({ icon: 'warning', title: 'Melebihi ketentuan', text: pesan });
                }
            })
            .catch((err) => Swal.fire({ icon: 'error', title: 'Gagal menyimpan', text: err.message }));
    });
});
