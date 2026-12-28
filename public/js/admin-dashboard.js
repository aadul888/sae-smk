/**
 * Dashboard Administrator — SAE Interactive Charts & Log Datatable Module
 */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Inisialisasi Seluruh Chart Interaktif
    initAdminCharts();

    // 2. Inisialisasi Filter & Live Search Log Aktivitas Administrator
    initAdminActivityDatatable();

    // 3. Lipat grafik di ponsel (viewport <=768px)
    initAdminChartsToggle();
});

/**
 * Ponsel: lipat bagian grafik dashboard agar halaman tidak sepanjang ±5.000px.
 * Status lipat hanya diatur CSS @media (max-width:768px); di desktop semua
 * grafik tetap tampil dan tombolnya disembunyikan (.d-md-none).
 */
function initAdminChartsToggle() {
    const section = document.getElementById('dashChartsSection');
    if (!section) return;

    const toggle = section.querySelector('.dash-charts-toggle');
    if (!toggle) return;

    const label = toggle.querySelector('.dash-charts-toggle-label');

    const setOpen = (open) => {
        section.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (label) {
            label.textContent = open ? 'Tutup grafik' : 'Grafik';
        }
        if (open) {
            // Canvas di dalam wadah display:none diinisialisasi berukuran 0.
            // Setelah wadah terlihat, hitung ulang tiap chart (Chart.js v4).
            // Sengaja tanpa requestAnimationFrame: tab latar belakang menunda
            // rAF sehingga chart tetap 0 sampai tab dibuka.
            const resizeCharts = () => {
                if (typeof Chart !== 'undefined' && typeof Chart.getChart === 'function') {
                    section.querySelectorAll('.dash-charts-body canvas').forEach((canvas) => {
                        const chart = Chart.getChart(canvas);
                        if (chart) chart.resize();
                    });
                }
                window.dispatchEvent(new Event('resize'));
            };

            resizeCharts();
            window.setTimeout(resizeCharts, 80);
        }
    };

    toggle.addEventListener('click', () => setOpen(!section.classList.contains('is-open')));
    setOpen(false);
}

/**
 * Visualisasi Interaktif Campuran (Garis, Lingkaran/Doughnut, Batang, Polar Area)
 */
function initAdminCharts() {
    if (typeof Chart === 'undefined') return;

    const dataEl = document.getElementById('adminChartPayload');
    if (!dataEl) return;

    let payload = {};
    try {
        payload = JSON.parse(dataEl.textContent);
    } catch (e) {
        console.error('Gagal parsing data chart admin:', e);
        return;
    }

    const isLight = document.documentElement.getAttribute('data-theme') === 'light';
    const textColor = isLight ? '#0f172a' : '#f8fafc';
    const textMuted = isLight ? '#64748b' : '#94a3b8';
    const gridColor = isLight ? 'rgba(0, 0, 0, 0.06)' : 'rgba(255, 255, 255, 0.07)';
    const cardBg = isLight ? '#ffffff' : '#1e293b';

    // Global default font
    Chart.defaults.font.family = 'Plus Jakarta Sans, sans-serif';
    Chart.defaults.color = textMuted;

    // =============================================================
    // PLUGIN CUSTOM DATA LABELS UNTUK SETIAP JENIS CHART
    // =============================================================

    // 1. Plugin Angka Langsung pada Chart Garis (Line)
    const lineDataLabelsPlugin = {
        id: 'adminLineDataLabels',
        afterDatasetsDraw(chart) {
            const { ctx, data } = chart;
            ctx.save();

            data.datasets.forEach((dataset, dIdx) => {
                const meta = chart.getDatasetMeta(dIdx);
                if (!meta || meta.hidden) return;

                meta.data.forEach((point, pIdx) => {
                    const val = dataset.data[pIdx];
                    if (val === undefined || val === null) return;

                    const isPercentage = chart.canvas.id === 'chartPresensiTrend';
                    const text = isPercentage ? (val + '%') : Number(val).toLocaleString('id-ID');
                    ctx.font = 'bold 10px Plus Jakarta Sans, sans-serif';
                    const textWidth = ctx.measureText(text).width;

                    // Posisi label: Siswa ke atas (-13px), Guru sedikit lebih atas (-28px) agar tidak bertabrakan jika dua garis
                    const yOffset = dIdx === 1 ? -28 : -13;
                    const posX = point.x;
                    const posY = point.y + yOffset;

                    // Badge pill background
                    const padH = 4;
                    const padV = 2;
                    const bgX = posX - (textWidth / 2) - padH;
                    const bgY = posY - 8 - padV;
                    const bgW = textWidth + (padH * 2);
                    const bgH = 13 + (padV * 2);

                    ctx.fillStyle = dIdx === 0 ? 'rgba(99, 102, 241, 0.92)' : 'rgba(16, 185, 129, 0.92)';
                    if (typeof ctx.roundRect === 'function') {
                        ctx.beginPath();
                        ctx.roundRect(bgX, bgY, bgW, bgH, 4);
                        ctx.fill();
                    } else {
                        ctx.fillRect(bgX, bgY, bgW, bgH);
                    }

                    // Teks persentase
                    ctx.fillStyle = '#ffffff';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'middle';
                    ctx.fillText(text, posX, posY - 1);
                });
            });

            ctx.restore();
        }
    };

    // 2. Plugin Angka Langsung pada Chart Lingkaran / Donat (Doughnut)
    const doughnutDataLabelsPlugin = {
        id: 'adminDoughnutDataLabels',
        afterDatasetsDraw(chart) {
            const { ctx, data } = chart;
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data || !meta.data.length) return;

            const dataset = data.datasets[0];
            const total = dataset.data.reduce((a, b) => a + Number(b || 0), 0);

            ctx.save();
            meta.data.forEach((element, index) => {
                const val = dataset.data[index];
                if (!val || val <= 0) return;

                const pos = element.tooltipPosition();
                const pct = total > 0 ? Math.round((val / total) * 100) : 0;

                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 12px Plus Jakarta Sans, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(Number(val).toLocaleString('id-ID'), pos.x, pos.y - 6);

                ctx.font = '600 10px Plus Jakarta Sans, sans-serif';
                ctx.fillStyle = 'rgba(255, 255, 255, 0.92)';
                ctx.fillText(pct + '%', pos.x, pos.y + 8);
            });

            // Angka Total di Tengah Donat
            if (total > 0 && meta.data[0]) {
                const centerX = (chart.chartArea.left + chart.chartArea.right) / 2;
                const centerY = (chart.chartArea.top + chart.chartArea.bottom) / 2;

                ctx.fillStyle = isLight ? '#64748b' : '#94a3b8';
                ctx.font = '700 9px Plus Jakarta Sans, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText('TOTAL GTK', centerX, centerY - 10);

                ctx.fillStyle = isLight ? '#0f172a' : '#f8fafc';
                ctx.font = '800 17px Plus Jakarta Sans, sans-serif';
                ctx.fillText(Number(total).toLocaleString('id-ID'), centerX, centerY + 8);
            }
            ctx.restore();
        }
    };

    // 3. Plugin Angka Langsung di Atas Batang (Bar)
    const barDataLabelsPlugin = {
        id: 'adminBarDataLabels',
        afterDatasetsDraw(chart) {
            const { ctx, data } = chart;
            ctx.save();
            chart.getDatasetMeta(0).data.forEach((bar, index) => {
                const val = data.datasets[0].data[index];
                if (val !== undefined && val !== null && val > 0) {
                    ctx.fillStyle = isLight ? '#0f172a' : '#f8fafc';
                    ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(Number(val).toLocaleString('id-ID'), bar.x, bar.y - 4);
                }
            });
            ctx.restore();
        }
    };

    // 4. Plugin Angka Langsung pada Chart Polar Area
    const polarDataLabelsPlugin = {
        id: 'adminPolarDataLabels',
        afterDatasetsDraw(chart) {
            const { ctx, data } = chart;
            const meta = chart.getDatasetMeta(0);
            if (!meta || !meta.data || !meta.data.length) return;

            const dataset = data.datasets[0];
            const total = dataset.data.reduce((a, b) => a + Number(b || 0), 0);

            ctx.save();
            meta.data.forEach((element, index) => {
                const val = dataset.data[index];
                if (!val || val <= 0) return;

                const pos = element.tooltipPosition();
                const pct = total > 0 ? Math.round((val / total) * 100) : 0;

                ctx.fillStyle = '#ffffff';
                ctx.font = 'bold 11px Plus Jakarta Sans, sans-serif';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(Number(val).toLocaleString('id-ID'), pos.x, pos.y - 5);

                ctx.font = '600 9px Plus Jakarta Sans, sans-serif';
                ctx.fillStyle = 'rgba(255, 255, 255, 0.9)';
                ctx.fillText(pct + '%', pos.x, pos.y + 7);
            });
            ctx.restore();
        }
    };

    // -------------------------------------------------------------
    // 1. CHART GARIS (LINE): Tren Presensi Siswa & Guru 7 Hari Terakhir
    // -------------------------------------------------------------
    const ctxTrend = document.getElementById('chartPresensiTrend')?.getContext('2d');
    if (ctxTrend && payload.trend) {
        // Gradient fill untuk Siswa
        const gradientSiswa = ctxTrend.createLinearGradient(0, 0, 0, 240);
        gradientSiswa.addColorStop(0, 'rgba(99, 102, 241, 0.32)');
        gradientSiswa.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

        // Gradient fill untuk Guru
        const gradientGtk = ctxTrend.createLinearGradient(0, 0, 0, 240);
        gradientGtk.addColorStop(0, 'rgba(16, 185, 129, 0.25)');
        gradientGtk.addColorStop(1, 'rgba(16, 185, 129, 0.0)');

        window.adminChartTrend = new Chart(ctxTrend, {
            type: 'line',
            data: {
                labels: payload.trend.labels || [],
                datasets: [
                    {
                        label: 'Peserta Didik (%)',
                        data: payload.trend.siswa || [],
                        borderColor: '#6366f1',
                        backgroundColor: gradientSiswa,
                        fill: true,
                        tension: 0.38,
                        pointBackgroundColor: '#6366f1',
                        pointBorderColor: cardBg,
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    },
                    {
                        label: 'Guru (%)',
                        data: payload.trend.guru || payload.trend.gtk || [],
                        borderColor: '#10b981',
                        backgroundColor: gradientGtk,
                        fill: true,
                        tension: 0.38,
                        pointBackgroundColor: '#10b981',
                        pointBorderColor: cardBg,
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                    }
                ]
            },
            plugins: [lineDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                layout: {
                    padding: {
                        top: 25,
                        bottom: 5
                    }
                },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                            color: textColor,
                            font: { size: 11, weight: '600' }
                        }
                    },
                    tooltip: {
                        backgroundColor: isLight ? '#0f172a' : '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        borderColor: isLight ? '#334155' : '#475569',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function (ctx) {
                                return ` ${ctx.dataset.label}: ${ctx.parsed.y}% Kehadiran`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textMuted, font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        suggestedMin: 0,
                        suggestedMax: 100,
                        min: 0,
                        max: 100,
                        grid: { color: gridColor },
                        ticks: {
                            color: textMuted,
                            font: { size: 11 },
                            callback: v => v + '%'
                        }
                    }
                }
            }
        });

        // Filter Toggle Handler: Semua, Siswa, Guru
        const filterButtons = document.querySelectorAll('.btn-trend-filter');
        filterButtons.forEach(btn => {
            btn.addEventListener('click', function () {
                filterButtons.forEach(b => {
                    b.classList.remove('active');
                    b.style.background = 'transparent';
                    b.style.color = 'var(--text-muted)';
                    b.style.fontWeight = '600';
                });
                this.classList.add('active');
                this.style.background = 'var(--primary)';
                this.style.color = '#ffffff';
                this.style.fontWeight = '700';

                const filterType = this.getAttribute('data-filter');
                if (window.adminChartTrend) {
                    if (filterType === 'all') {
                        window.adminChartTrend.setDatasetVisibility(0, true);
                        window.adminChartTrend.setDatasetVisibility(1, true);
                    } else if (filterType === 'siswa') {
                        window.adminChartTrend.setDatasetVisibility(0, true);
                        window.adminChartTrend.setDatasetVisibility(1, false);
                    } else if (filterType === 'guru') {
                        window.adminChartTrend.setDatasetVisibility(0, false);
                        window.adminChartTrend.setDatasetVisibility(1, true);
                    }
                    window.adminChartTrend.update();
                }
            });
        });
    }

    // -------------------------------------------------------------
    // 2. CHART LINGKARAN (DOUGHNUT): Komposisi GTK Guru vs Tendik
    // -------------------------------------------------------------
    const ctxGtk = document.getElementById('chartGtkComposition')?.getContext('2d');
    if (ctxGtk && payload.gtk) {
        const totalGtk = (payload.gtk.guru || 0) + (payload.gtk.tendik || 0);

        window.adminChartGtk = new Chart(ctxGtk, {
            type: 'doughnut',
            data: {
                labels: ['Guru & Pendidik', 'Tenaga Kependidikan'],
                datasets: [{
                    data: [payload.gtk.guru || 0, payload.gtk.tendik || 0],
                    backgroundColor: ['#6366f1', '#06b6d4'],
                    borderColor: cardBg,
                    borderWidth: 3,
                    hoverOffset: 6
                }]
            },
            plugins: [doughnutDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '66%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                            color: textColor,
                            font: { size: 11, weight: '600' },
                            padding: 14
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) {
                                const val = ctx.parsed;
                                const pct = totalGtk > 0 ? Math.round((val / totalGtk) * 100) : 0;
                                return ` ${ctx.label}: ${val} Orang (${pct}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 3. CHART BATANG (BAR): Sebaran Siswa per Konsentrasi Keahlian
    // -------------------------------------------------------------
    const ctxJurusan = document.getElementById('chartJurusan')?.getContext('2d');
    if (ctxJurusan && payload.jurusan) {
        const labels = payload.jurusan.map(j => {
            let name = j.jurusan;
            if (name.length > 24) {
                return name.substring(0, 22) + '…';
            }
            return name;
        });
        const values = payload.jurusan.map(j => j.total);
        const palette = [
            'rgba(99, 102, 241, 0.85)',
            'rgba(6, 182, 212, 0.85)',
            'rgba(16, 185, 129, 0.85)',
            'rgba(245, 158, 11, 0.85)',
            'rgba(168, 85, 247, 0.85)',
            'rgba(236, 72, 153, 0.85)'
        ];

        const maxVal = Math.max(...values, 0);

        window.adminChartJurusan = new Chart(ctxJurusan, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Jumlah Siswa',
                    data: values,
                    backgroundColor: palette.slice(0, values.length),
                    borderRadius: 6,
                    maxBarThickness: 34
                }]
            },
            plugins: [barDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: {
                    padding: {
                        top: 20
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function (items) {
                                if (!items || !items.length) return '';
                                const idx = items[0].dataIndex;
                                const item = payload.jurusan[idx];
                                return item && item.nama_lengkap ? item.nama_lengkap : items[0].label;
                            },
                            label: function (ctx) {
                                const idx = ctx.dataIndex;
                                const item = payload.jurusan[idx];
                                const shortStr = item && item.jurusan && item.jurusan !== item.nama_lengkap ? ` (${item.jurusan})` : '';
                                return ` Jumlah: ${ctx.parsed.y} Peserta Didik${shortStr}`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textMuted, font: { size: 10 } }
                    },
                    y: {
                        max: Math.ceil((maxVal * 1.15) / 50) * 50,
                        grid: { color: gridColor },
                        ticks: { color: textMuted, font: { size: 10 }, stepSize: 50 },
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 4. CHART POLAR AREA: Distribusi Siswa per Tingkat Kelas
    // -------------------------------------------------------------
    const ctxTingkat = document.getElementById('chartTingkat')?.getContext('2d');
    if (ctxTingkat && payload.tingkat) {
        const labels = payload.tingkat.map(t => 'Kelas ' + t.tingkat);
        const values = payload.tingkat.map(t => t.total);

        window.adminChartTingkat = new Chart(ctxTingkat, {
            type: 'polarArea',
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: [
                        'rgba(59, 130, 246, 0.75)',
                        'rgba(16, 185, 129, 0.75)',
                        'rgba(245, 158, 11, 0.75)'
                    ],
                    borderColor: cardBg,
                    borderWidth: 2
                }]
            },
            plugins: [polarDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    r: {
                        grid: { color: gridColor },
                        ticks: { display: false },
                        angleLines: { color: gridColor }
                    }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                            color: textColor,
                            font: { size: 11, weight: '600' }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.label}: ${ctx.parsed.r} Peserta Didik`
                        }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 5. CHART GARIS (LINE FULL WIDTH): Siswa per Bulan (1 Tahun Pelajaran)
    // -------------------------------------------------------------
    const ctxSiswaBulanan = document.getElementById('chartSiswaBulanan')?.getContext('2d');
    if (ctxSiswaBulanan && payload.siswaBulanan) {
        const gradientBulanan = ctxSiswaBulanan.createLinearGradient(0, 0, 0, 240);
        gradientBulanan.addColorStop(0, 'rgba(99, 102, 241, 0.35)');
        gradientBulanan.addColorStop(1, 'rgba(99, 102, 241, 0.0)');

        const valuesBulanan = payload.siswaBulanan.data || [];
        const nonZeroValues = valuesBulanan.filter(v => v > 0);
        const minVal = nonZeroValues.length ? Math.min(...nonZeroValues) : 0;
        const maxVal = valuesBulanan.length ? Math.max(...valuesBulanan) : 1000;

        window.adminChartSiswaBulanan = new Chart(ctxSiswaBulanan, {
            type: 'line',
            data: {
                labels: payload.siswaBulanan.labels || [],
                datasets: [{
                    label: 'Jumlah Peserta Didik',
                    data: valuesBulanan,
                    borderColor: '#6366f1',
                    backgroundColor: gradientBulanan,
                    fill: true,
                    tension: 0.35,
                    pointBackgroundColor: '#6366f1',
                    pointBorderColor: cardBg,
                    pointBorderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                }]
            },
            plugins: [lineDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                layout: {
                    padding: {
                        top: 25,
                        bottom: 5
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: isLight ? '#0f172a' : '#1e293b',
                        titleColor: '#ffffff',
                        bodyColor: '#e2e8f0',
                        borderColor: isLight ? '#334155' : '#475569',
                        borderWidth: 1,
                        padding: 10,
                        callbacks: {
                            label: function (ctx) {
                                return ` Siswa Aktif: ${Number(ctx.parsed.y).toLocaleString('id-ID')} Peserta Didik`;
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textMuted, font: { size: 11 } }
                    },
                    y: {
                        suggestedMin: Math.max(0, Math.floor((minVal * 0.95) / 50) * 50),
                        suggestedMax: Math.ceil((maxVal * 1.05) / 50) * 50,
                        grid: { color: gridColor },
                        ticks: {
                            color: textMuted,
                            font: { size: 11 },
                            callback: v => Number(v).toLocaleString('id-ID')
                        }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 6. CHART BATANG (BAR): Statistik Usia Peserta Didik
    // -------------------------------------------------------------
    const ctxUsia = document.getElementById('chartUsiaPd')?.getContext('2d');
    if (ctxUsia && payload.usia) {
        const usiaValues = payload.usia.data || [];
        const usiaMax = Math.max(...usiaValues, 0);
        window.adminChartUsia = new Chart(ctxUsia, {
            type: 'bar',
            data: {
                labels: payload.usia.labels || [],
                datasets: [{
                    label: 'Jumlah Peserta Didik',
                    data: usiaValues,
                    backgroundColor: [
                        'rgba(99, 102, 241, 0.85)',
                        'rgba(6, 182, 212, 0.85)',
                        'rgba(59, 130, 246, 0.85)',
                        'rgba(16, 185, 129, 0.85)',
                        'rgba(245, 158, 11, 0.85)',
                        'rgba(236, 72, 153, 0.85)'
                    ].slice(0, usiaValues.length),
                    borderRadius: 6,
                    maxBarThickness: 46
                }]
            },
            plugins: [barDataLabelsPlugin],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: items => (items && items.length ? 'Usia ' + items[0].label + ' Tahun' : ''),
                            label: ctx => ` Jumlah: ${Number(ctx.parsed.y).toLocaleString('id-ID')} Peserta Didik`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textMuted, font: { size: 11 } },
                        title: { display: true, text: 'Kelompok Usia (Tahun)', color: textMuted, font: { size: 10 } }
                    },
                    y: {
                        beginAtZero: true,
                        max: Math.max(10, Math.ceil((usiaMax * 1.15) / 10) * 10),
                        grid: { color: gridColor },
                        ticks: { color: textMuted, font: { size: 10 }, precision: 0 }
                    }
                }
            }
        });
    }

    // -------------------------------------------------------------
    // 7. CHART BATANG (BAR): Kondisi & Jumlah Ruangan dan Aset
    // -------------------------------------------------------------
    const ctxRuangAset = document.getElementById('chartRuangAset')?.getContext('2d');
    if (ctxRuangAset && payload.ruangAset) {
        const raData = [payload.ruangAset.ruangan || [], payload.ruangAset.aset || []];
        const raMax = Math.max(...raData[0], ...raData[1], 0);
        window.adminChartRuangAset = new Chart(ctxRuangAset, {
            type: 'bar',
            data: {
                labels: payload.ruangAset.labels || [],
                datasets: [
                    {
                        label: 'Ruangan',
                        data: raData[0],
                        backgroundColor: 'rgba(6, 182, 212, 0.85)',
                        borderRadius: 6,
                        maxBarThickness: 40
                    },
                    {
                        label: 'Aset',
                        data: raData[1],
                        backgroundColor: 'rgba(245, 158, 11, 0.85)',
                        borderRadius: 6,
                        maxBarThickness: 40
                    }
                ]
            },
            plugins: [{
                id: 'adminRuangAsetLabels',
                afterDatasetsDraw(chart) {
                    const { ctx, data } = chart;
                    ctx.save();
                    data.datasets.forEach((dataset, dIdx) => {
                        const meta = chart.getDatasetMeta(dIdx);
                        if (!meta || meta.hidden) return;
                        meta.data.forEach((bar, index) => {
                            const val = dataset.data[index];
                            if (val === undefined || val === null || val <= 0) return;
                            ctx.fillStyle = isLight ? '#0f172a' : '#f8fafc';
                            ctx.font = 'bold 10px Plus Jakarta Sans, sans-serif';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            ctx.fillText(Number(val).toLocaleString('id-ID'), bar.x, bar.y - 3);
                        });
                    });
                    ctx.restore();
                }
            }],
            options: {
                responsive: true,
                maintainAspectRatio: false,
                layout: { padding: { top: 20 } },
                plugins: {
                    legend: {
                        position: 'top',
                        align: 'end',
                        labels: {
                            boxWidth: 12,
                            boxHeight: 12,
                            usePointStyle: true,
                            color: textColor,
                            font: { size: 11, weight: '600' }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` ${ctx.dataset.label}: ${Number(ctx.parsed.y).toLocaleString('id-ID')}`
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: textMuted, font: { size: 11 } }
                    },
                    y: {
                        beginAtZero: true,
                        max: Math.max(5, Math.ceil((raMax * 1.15) / 5) * 5),
                        grid: { color: gridColor },
                        ticks: { color: textMuted, font: { size: 10 }, precision: 0 }
                    }
                }
            }
        });
    }
}

/**
 * Filter, Pencarian Live Search, dan Pagination AJAX untuk Datatable Log Administrator (Realtime & Delegated)
 */
function initAdminActivityDatatable() {
    let debounceTimer = null;

    const applyFilter = () => {
        const url = new URL(window.location.href);
        const liveSearch = document.getElementById('liveSearchAdmin');
        const filterModul = document.getElementById('filterModulAdmin');
        const perPageSelect = document.getElementById('perPageSelectAdmin');

        // Search
        if (liveSearch) {
            const query = liveSearch.value.trim();
            if (query) {
                url.searchParams.set('q', query);
            } else {
                url.searchParams.delete('q');
            }
        }

        // Modul
        if (filterModul) {
            const mod = filterModul.value;
            if (mod) {
                url.searchParams.set('modul', mod);
            } else {
                url.searchParams.delete('modul');
            }
        }

        // Per Page
        if (perPageSelect) {
            url.searchParams.set('perPage', perPageSelect.value);
        }

        url.searchParams.set('page', '1');

        if (typeof window.refreshLiveTable === 'function') {
            window.refreshLiveTable(url.toString());
        } else {
            window.location.href = url.toString();
        }
    };

    // 1. Delegated Live Search Input
    document.addEventListener('input', function (e) {
        if (e.target && e.target.id === 'liveSearchAdmin') {
            const clearBtn = document.getElementById('clearSearchAdmin');
            if (clearBtn) {
                clearBtn.classList.toggle('visible', e.target.value.trim().length > 0);
            }
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(applyFilter, 450);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.target && e.target.id === 'liveSearchAdmin' && e.key === 'Enter') {
            e.preventDefault();
            clearTimeout(debounceTimer);
            applyFilter();
        }
    });

    // 2. Delegated Clear Search & Reset Filter
    document.addEventListener('click', function (e) {
        const clearBtn = e.target.closest('#clearSearchAdmin');
        if (clearBtn) {
            e.preventDefault();
            const liveSearch = document.getElementById('liveSearchAdmin');
            if (liveSearch) liveSearch.value = '';
            clearBtn.classList.remove('visible');
            applyFilter();
            return;
        }

        const resetBtn = e.target.closest('#resetFilterAdmin, [data-live-reset="true"], .btn-reset-filter');
        if (resetBtn && resetBtn.href) {
            e.preventDefault();
            if (typeof window.refreshLiveTable === 'function') {
                window.refreshLiveTable(resetBtn.href);
            } else {
                window.location.href = resetBtn.href;
            }
        }
    });

    // 3. Delegated Dropdown Changes (Filter Modul & Entries Per Page)
    document.addEventListener('change', function (e) {
        if (e.target && (e.target.id === 'filterModulAdmin' || e.target.id === 'perPageSelectAdmin')) {
            applyFilter();
        }
    });
}
