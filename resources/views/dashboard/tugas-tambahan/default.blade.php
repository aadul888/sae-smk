@extends('layouts.dashboard')

@section('title', 'Dashboard ' . $duty->nama . ' — SAE')
@section('dash_title', $duty->nama)

@section('content')
    <!-- Banner Header Tugas Tambahan -->
    <div class="dash-banner" style="margin-bottom: 24px; padding: 22px 26px; border-radius: var(--radius-xl, 16px); background: linear-gradient(135deg, rgba(99, 102, 241, 0.12) 0%, rgba(16, 185, 129, 0.08) 100%); border: 1px solid rgba(99, 102, 241, 0.25);">
        <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 16px;">
            <div style="display: flex; align-items: flex-start; gap: 16px; flex: 1; min-width: 280px;">
                <div style="width: 52px; height: 52px; border-radius: var(--radius-xl, 16px); background: rgba(99, 102, 241, 0.2); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-2xl, 1.5rem); flex-shrink: 0; box-shadow: 0 4px 14px rgba(99, 102, 241, 0.2);">
                    <i class="fas {{ $duty->icon ?? 'fa-briefcase' }}"></i>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                        <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; font-weight: 700;">
                            TUGAS TAMBAHAN
                        </span>
                        <span class="badge badge-accent" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; font-weight: 600;">
                            {{ $duty->bidang }}
                        </span>
                        <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                            {{ $duty->kode }}
                        </span>
                    </div>
                    <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin: 0 0 6px 0;">
                        {{ $duty->nama }}
                    </h2>
                    <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0; line-height: 1.5;">
                        Portal kerja &amp; pemantauan operasional tugas tambahan. Seluruh modul di bawah ini otomatis terhubung sesuai kewenangan tugas Anda.
                    </p>
                </div>
            </div>

            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                @php
                    $baseRole = is_array($sessionUser) ? ($sessionUser['role'] ?? 'guru') : ($sessionUser->role ?? 'guru');
                    $canPrint = in_array($duty->kode, ['WAKA_KURIKULUM', 'WAKA_KESISWAAN', 'WAKA_HUBIN', 'WAKA_SARPRAS', 'KAPROG'], true);
                @endphp
                @if ($canPrint)
                    <a href="{{ route('dashboard.tugas-tambahan.cetak', ['kode' => \Illuminate\Support\Str::slug($duty->kode)]) }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                        title="Cetak Laporan Pemantauan" aria-label="Cetak Laporan Pemantauan">
                        <i class="fas fa-print"></i>
                    </a>
                @endif
                <a href="{{ route('dashboard.' . ($baseRole === 'peserta_didik' ? 'peserta-didik' : $baseRole)) }}" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                    title="Kembali ke Dashboard Pokok" aria-label="Kembali ke Dashboard Pokok">
                    <i class="fas fa-arrow-left"></i>
                </a>
            </div>
        </div>

        <!-- Meta Summary Badges -->
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; margin-top: 18px; padding-top: 14px; border-top: 1px solid rgba(255, 255, 255, 0.08); font-size: var(--text-sm, 0.8125rem);">
            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                <i class="fas fa-clock me-1 text-primary"></i> Beban: {{ $duty->ekuivalensi_jam > 0 ? $duty->ekuivalensi_jam . ' Jam / Minggu' : 'Reguler' }}
            </span>
            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                <i class="fas fa-users-gear me-1 text-primary"></i> Kelompok: {{ ucfirst($duty->kelompok) }}
            </span>
            @if ($userAssignment)
                <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                    <i class="fas fa-check-circle me-1"></i> SK: {{ $userAssignment->nomor_sk ?: 'Aktif' }}
                </span>
            @endif
            <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px; margin-left: auto;">
                <i class="fas fa-layer-group me-1 text-primary"></i> {{ count($grantedModules) }} Modul Berwenang
            </span>
        </div>
    </div>

    @php
        $statCards = $statCards ?? [];
        $metricTable = $metricTable ?? null;
        $scopeBadge = $scopeBadge ?? null;
        $highlights = $highlights ?? [];
        $charts = $charts ?? [];
        $toneMap = [
            'primary' => ['rgba(99, 102, 241, 0.15)', 'var(--primary)'],
            'success' => ['rgba(16, 185, 129, 0.15)', 'var(--success, #10b981)'],
            'warning' => ['rgba(245, 158, 11, 0.15)', 'var(--warning, #f59e0b)'],
            'danger'  => ['rgba(239, 68, 68, 0.15)', 'var(--danger, #ef4444)'],
            'info'    => ['rgba(6, 182, 212, 0.15)', 'var(--accent, #06b6d4)'],
        ];
    @endphp

    @if (!empty($statCards) || $scopeBadge)
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 14px;">
            <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-gauge-high text-primary"></i> Ringkasan Kinerja Bidang
            </h3>
            @if ($scopeBadge)
                <span class="badge badge-{{ $scopeBadge['tone'] ?? 'primary' }}" style="font-size: var(--text-xs, 0.75rem); padding: 4px 10px;">
                    <i class="fas {{ $scopeBadge['icon'] ?? 'fa-circle-info' }} me-1"></i> {{ $scopeBadge['label'] }}
                </span>
            @endif
        </div>

        @if (!empty($statCards))
            <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); margin-bottom: 22px;">
                @foreach ($statCards as $card)
                    @php $tone = $toneMap[$card['tone'] ?? 'primary'] ?? $toneMap['primary']; @endphp
                    <div class="dash-stat-card">
                        <div class="dash-stat-icon" style="background: {{ $tone[0] }}; color: {{ $tone[1] }};">
                            <i class="fas {{ $card['icon'] ?? 'fa-chart-simple' }}"></i>
                        </div>
                        <div class="dash-stat-info">
                            <div class="dash-stat-value" style="color: {{ $tone[1] }};">{{ $card['value'] }}</div>
                            <div class="dash-stat-label">{{ $card['label'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif

    @if ($metricTable && !empty($metricTable['rows']))
        <div class="card" style="padding: 18px 22px; border-radius: var(--radius-lg, 12px); margin-bottom: 24px;">
            <h3 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-table-list text-primary"></i> {{ $metricTable['title'] }}
                <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem);">{{ count($metricTable['rows']) }}</span>
            </h3>
            <div class="table-responsive-stack" style="max-height: 420px; overflow-y: auto;">
                <table class="table" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead style="position: sticky; top: 0; background: var(--card-bg, #1e293b); z-index: 2;">
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 9px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 44px; text-align: center;">No</th>
                            @foreach ($metricTable['columns'] as $col)
                                <th style="padding: 9px 12px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: {{ $col['align'] ?? 'left' }};">{{ $col['label'] }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($metricTable['rows'] as $i => $row)
                            <tr style="border-bottom: 1px solid var(--border-color); font-size: var(--text-sm, 0.8125rem);">
                                <td style="padding: 8px 12px; text-align: center; color: var(--text-muted); font-weight: 600;">{{ $i + 1 }}</td>
                                @foreach ($metricTable['columns'] as $col)
                                    <td style="padding: 8px 12px; text-align: {{ $col['align'] ?? 'left' }};">{{ $row[$col['key']] ?? '-' }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (!empty($highlights))
        <div class="card" style="padding: 18px 22px; border-radius: var(--radius-lg, 12px); margin-bottom: 24px;">
            <h3 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-chart-line text-primary"></i> Indikator Pemantauan Bidang
            </h3>
            <div class="dash-stat-grid" style="grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));">
                @foreach ($highlights as $h)
                    @php $tone = $toneMap[$h['tone'] ?? 'primary'] ?? $toneMap['primary']; @endphp
                    <div class="dash-stat-card">
                        <div class="dash-stat-icon" style="background: {{ $tone[0] }}; color: {{ $tone[1] }};">
                            <i class="fas {{ $h['icon'] ?? 'fa-chart-simple' }}"></i>
                        </div>
                        <div class="dash-stat-info">
                            <div class="dash-stat-value" style="color: {{ $tone[1] }};">{{ $h['value'] }}</div>
                            <div class="dash-stat-label">{{ $h['label'] }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if (!empty($charts))
        <div class="dash-chart-grid">
            @foreach ($charts as $chart)
                @php
                    $chartSpan = (int) ($chart['col_span'] ?? 1);
                    $chartCardClass = 'card chart-card'
                        . (! empty($chart['full_width']) ? ' chart-card--full chart-card--tall' : '')
                        . (! empty($chart['col_span']) && $chartSpan > 1 ? ' chart-card--span' : '');
                @endphp
                <div class="{{ $chartCardClass }}"
                    @if (! empty($chart['col_span']) && $chartSpan > 1) style="--chart-span: {{ $chartSpan }};" @endif>
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin: 0 0 {{ (!empty($chart['subtitle']) || !empty($chart['action_route'])) ? '2' : '14' }}px 0;">
                        <h3 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-chart-{{ $chart['type'] === 'doughnut' ? 'pie' : ($chart['type'] === 'line' ? 'area' : 'column') }} text-primary"></i> {{ $chart['title'] }}
                        </h3>
                        @if (!empty($chart['action_route']) && \Illuminate\Support\Facades\Route::has($chart['action_route']))
                            <a href="{{ route($chart['action_route']) }}" class="btn btn-outline"
                                style="font-size: var(--text-sm, 0.8125rem); padding: 6px 12px; text-decoration: none;">
                                <i class="fas fa-up-right-from-square me-1"></i> Buka Detail
                            </a>
                        @endif
                    </div>
                    @if (!empty($chart['subtitle']))
                        <p style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin: 0 0 14px 0;">{{ $chart['subtitle'] }}</p>
                    @endif
                    <div class="chart-canvas-wrap">
                        <canvas id="{{ $chart['id'] }}"></canvas>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <!-- Modul-Modul Kewenangan Tugas Tambahan Ini -->
    <div style="margin-bottom: 20px;">
        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0 0 6px 0; display: flex; align-items: center; gap: 8px;">
            <i class="fas fa-cubes-stacked text-primary"></i> Akses Cepat Modul &amp; Fitur Tugas
        </h3>
        <p style="color: var(--text-muted); font-size: var(--text-sm, 0.8125rem); margin: 0;">
            Pintasan langsung ke seluruh fitur operasional yang diberikan khusus untuk pemegang tugas {{ $duty->nama }}.
        </p>
    </div>

    <div class="kepegawaian-quick-grid" data-quick-title="Akses Cepat Modul {{ $duty->nama }}">
        @forelse ($grantedModules as $mod)
            @php
                $modRoute = $mod['route'] ?? null;
                // Lewati modul tanpa halaman pendarat (kartu penanda dashboard tugas).
                if (!$modRoute || !\Illuminate\Support\Facades\Route::has($modRoute)) {
                    continue;
                }
                $url = route($modRoute);
            @endphp
            <a href="{{ $url }}" class="kepegawaian-quick-btn"
               style="--quick-color: var(--primary, #3b82f6);"
               title="{{ $mod['label'] }}{{ isset($mod['group']) ? ' — ' . $mod['group'] : '' }}">
                <div class="kepegawaian-quick-icon"
                     style="background: rgba(99, 102, 241, 0.12); color: var(--primary, #6366f1);">
                    <i class="fas {{ $mod['icon'] ?? 'fa-cube' }}"></i>
                </div>
                <span class="kepegawaian-quick-label">{{ $mod['label'] }}</span>
            </a>
        @empty
            <div class="card" style="grid-column: 1 / -1; padding: 30px; text-align: center; color: var(--text-muted);">
                <i class="fas fa-key mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4;"></i>
                <div>Belum ada modul spesifik yang dikonfigurasi untuk tugas tambahan ini. Admin dapat mengaturnya pada menu Hak Akses &gt; Tab Tugas Tambahan.</div>
            </div>
        @endforelse
    </div>

    <!-- Rekan Personel Pemegang Tugas Serupa -->
    @if ($teamMembers->isNotEmpty())
        <div class="card" style="padding: 20px 24px; border-radius: var(--radius-lg, 12px); margin-bottom: 24px;">
            <h3 style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0 0 14px 0; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-users text-primary"></i> Personel Pemegang Tugas {{ $duty->nama }} ({{ $teamMembers->count() }} Orang)
            </h3>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px;">
                @foreach ($teamMembers as $tm)
                    <div style="display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-radius: var(--radius-md, 8px); background: var(--bg-hover); border: 1px solid var(--border-color);">
                        <div style="width: 34px; height: 34px; border-radius: 50%; background: rgba(99, 102, 241, 0.15); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-base, 0.875rem); font-weight: 700;">
                            {{ strtoupper(substr($tm->nama, 0, 1)) }}
                        </div>
                        <div style="flex: 1; min-width: 0;">
                            <div style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $tm->nama }}
                            </div>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                {{ $tm->rombel_nama ? 'Kelas: ' . $tm->rombel_nama : ($tm->keterangan ?: 'NIP: ' . $tm->nip) }}
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function () {
            if (typeof Chart === 'undefined') return;
            const charts = @json($charts ?? []);
            const gridColor = 'rgba(148, 163, 184, 0.18)';
            const tickColor = '#94a3b8';
            const isLight = document.documentElement.getAttribute('data-theme') === 'light';
            const labelColor = isLight ? '#0f172a' : '#f8fafc';
            const fmt = (v, unit) => Number(v).toLocaleString('id-ID') + (unit || '');
            const hexToRgba = (hex, alpha) => {
                const h = (hex || '#6366f1').replace('#', '');
                const n = parseInt(h.length === 3 ? h.split('').map(c => c + c).join('') : h, 16);
                return 'rgba(' + ((n >> 16) & 255) + ', ' + ((n >> 8) & 255) + ', ' + (n & 255) + ', ' + alpha + ')';
            };

            // Plugin: tulis nilai di atas elemen (bar/line) atau tengah irisan (doughnut).
            const dataLabels = {
                id: 'dutyDataLabels',
                afterDatasetsDraw(chart) {
                    const { ctx, data } = chart;
                    const unit = chart.__unit || '';
                    const isDoughnut = chart.config.type === 'doughnut';
                    const total = isDoughnut
                        ? (data.datasets[0].data || []).reduce((a, b) => a + Number(b || 0), 0)
                        : 0;

                    ctx.save();
                    const narrow = chart.width < 400;
                    data.datasets.forEach(function (dataset, dIdx) {
                        const meta = chart.getDatasetMeta(dIdx);
                        if (!meta || meta.hidden) return;
                        meta.data.forEach(function (el, i) {
                            const val = dataset.data[i];
                            if (val === undefined || val === null) return;
                            if (isDoughnut && (!val || val <= 0)) return;

                            if (isDoughnut) {
                                const pct = total > 0 ? (val / total) * 100 : 0;
                                // Irisan terlalu kecil → lewati agar tidak tumpang tindih.
                                if (pct < 5) return;
                                const pos = el.tooltipPosition();
                                ctx.fillStyle = '#ffffff';
                                ctx.font = 'bold ' + (narrow ? 10 : 12) + 'px Plus Jakarta Sans, sans-serif';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'middle';
                                ctx.fillText(fmt(val), pos.x, pos.y - 6);
                                ctx.font = '600 ' + (narrow ? 9 : 10) + 'px Plus Jakarta Sans, sans-serif';
                                ctx.fillText(Math.round(pct) + '%', pos.x, pos.y + 8);
                                return;
                            }

                            ctx.fillStyle = labelColor;
                            ctx.font = 'bold ' + (narrow ? 9 : 11) + 'px Plus Jakarta Sans, sans-serif';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'bottom';
                            // Dua garis: dataset ke-2 digeser lebih atas agar tak bertabrakan.
                            const lineYOffset = (chart.config.type === 'line' && data.datasets.length > 1 && dIdx === 1) ? -24 : -6;
                            ctx.fillText(fmt(val, unit), el.x, el.y + lineYOffset);
                        });
                    });

                    // Total di tengah donat.
                    if (isDoughnut && total > 0 && chart.chartArea) {
                        const cx = (chart.chartArea.left + chart.chartArea.right) / 2;
                        const cy = (chart.chartArea.top + chart.chartArea.bottom) / 2;
                        ctx.textAlign = 'center';
                        ctx.textBaseline = 'middle';
                        ctx.fillStyle = tickColor;
                        ctx.font = '700 9px Plus Jakarta Sans, sans-serif';
                        ctx.fillText('TOTAL', cx, cy - 12);
                        ctx.fillStyle = labelColor;
                        ctx.font = '800 ' + (narrow ? 16 : 20) + 'px Plus Jakarta Sans, sans-serif';
                        ctx.fillText(fmt(total), cx, cy + 5);
                    }
                    ctx.restore();
                }
            };

            charts.forEach(function (cfg) {
                const el = document.getElementById(cfg.id);
                if (!el) return;
                const isLine = cfg.type === 'line';
                const isDoughnut = cfg.type === 'doughnut';
                const isNarrow = (el.parentElement ? el.parentElement.clientWidth : window.innerWidth) < 520;
                const ds = (cfg.datasets || []).map(function (d) {
                    return {
                        label: d.label,
                        data: d.data,
                        borderColor: isDoughnut ? (isLight ? '#ffffff' : '#0f172a') : (d.color || '#6366f1'),
                        backgroundColor: isDoughnut
                            ? (d.colors || ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#06b6d4'])
                            : (isLine ? hexToRgba(d.color || '#6366f1', 0.14) : (d.color || '#6366f1') + '40'),
                        borderWidth: isDoughnut ? 2 : 1,
                        borderRadius: isDoughnut || isLine ? 0 : 6,
                        fill: isLine,
                        tension: 0.35,
                        pointBackgroundColor: d.color || '#6366f1',
                        pointBorderColor: labelColor,
                        pointBorderWidth: isLine ? 2 : 0,
                        pointRadius: isLine ? 4 : 0,
                        pointHoverRadius: isLine ? 6 : 0
                    };
                });
                const chart = new Chart(el.getContext('2d'), {
                    type: cfg.type || 'bar',
                    data: { labels: cfg.labels, datasets: ds },
                    plugins: [dataLabels],
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        layout: { padding: { top: isDoughnut ? 0 : 18, bottom: isLine ? 5 : 0 } },
                        plugins: {
                            legend: { position: 'bottom', labels: { color: tickColor, boxWidth: 12, font: { size: isNarrow ? 10 : 12 } } },
                            tooltip: {
                                callbacks: {
                                    label: isDoughnut
                                        ? function (c) {
                                            const t = (c.dataset.data || []).reduce((a, b) => a + Number(b || 0), 0);
                                            const pct = t > 0 ? Math.round((Number(c.parsed) / t) * 100) : 0;
                                            return ' ' + c.label + ': ' + fmt(c.parsed) + ' (' + pct + '%)';
                                        }
                                        : function (c) {
                                            const v = c.parsed.y !== undefined ? c.parsed.y : c.parsed;
                                            return ' ' + c.dataset.label + ': ' + fmt(v, cfg.unit || '');
                                        }
                                }
                            }
                        },
                        scales: isDoughnut ? {} : {
                            y: {
                                beginAtZero: true,
                                max: cfg.unit === '%' ? 100 : undefined,
                                ticks: { color: tickColor, precision: 0, font: { size: isNarrow ? 9 : 11 }, callback: (v) => fmt(v, cfg.unit || '') },
                                grid: { color: gridColor }
                            },
                            x: {
                                ticks: {
                                    color: tickColor,
                                    font: { size: isNarrow ? 9 : 11 },
                                    autoSkip: isNarrow,
                                    maxRotation: isNarrow ? 60 : 0,
                                    minRotation: isNarrow ? 45 : 0
                                },
                                grid: { display: false }
                            }
                        }
                    }
                });
                chart.__unit = cfg.unit || '';
            });
        })();
    </script>
@endpush
