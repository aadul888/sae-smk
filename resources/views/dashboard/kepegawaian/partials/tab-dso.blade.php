{{-- TAB DSO: Daftar Statistik Organisasi --}}
<div style="padding: 12px 18px; border-bottom: 1px solid var(--border-color); background: rgba(6,182,212,0.06); font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.5;">
    <i class="fas fa-circle-info text-primary me-1"></i>
    Rekap statistik organisasi berdasarkan data GTK (Dapodik): jumlah pegawai menurut status kepegawaian, jenis PTK,
    jabatan, pangkat/golongan, dan pendidikan terakhir.
</div>

<div style="padding: 18px;">
    <div class="dash-stat-grid" style="margin-bottom: 18px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                <i class="fas fa-users"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($dsoData['total'] ?? 0) }}</div>
                <div class="dash-stat-label">Total GTK</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($dsoData['asn'] ?? 0) }}</div>
                <div class="dash-stat-label">ASN (PNS / PPPK)</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-user-clock"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($dsoData['non_asn'] ?? 0) }}</div>
                <div class="dash-stat-label">Non-ASN</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent);">
                <i class="fas fa-venus-mars"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">
                    {{ number_format($dsoData['laki'] ?? 0) }} / {{ number_format($dsoData['perempuan'] ?? 0) }}
                </div>
                <div class="dash-stat-label">Laki-laki / Perempuan</div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 18px;">
        @foreach (($dsoData['tables'] ?? []) as $tableKey => $table)
            <div style="border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); overflow: hidden;">
                <div
                    style="padding: 12px 16px; background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                    {{ $table['title'] }}
                </div>
                <div style="overflow-x: auto;">
                    <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                        <thead>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                @foreach ($table['headers'] as $header)
                                    <th
                                        style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: {{ $loop->first ? 'left' : 'right' }};">
                                        {{ $header }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($table['rows'] as $row)
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td data-label="{{ $table['headers'][0] ?? 'Kategori' }}"
                                        style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color);">
                                        {{ $row['label'] }}
                                    </td>
                                    @if (!empty($table['gender']))
                                        <td data-label="L"
                                            style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">
                                            {{ number_format($row['l'] ?? 0) }}
                                        </td>
                                        <td data-label="P"
                                            style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">
                                            {{ number_format($row['p'] ?? 0) }}
                                        </td>
                                    @endif
                                    <td data-label="Jumlah"
                                        style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); font-weight: 700; text-align: right;">
                                        {{ number_format($row['jumlah'] ?? 0) }}
                                    </td>
                                    <td data-label="%"
                                        style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); text-align: right;">
                                        {{ number_format($row['persen'] ?? 0, 1) }}%
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($table['headers']) }}"
                                        style="text-align: center; padding: 24px 14px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">
                                        Belum ada data.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    @php
        $analysis = $dsoData['analysis'] ?? [];
        $statusBadge = function (string $status) {
            $map = [
                'kurang' => ['Kekurangan', 'rgba(239,68,68,0.12)', 'var(--danger, #ef4444)'],
                'cukup' => ['Cukup', 'rgba(16,185,129,0.12)', 'var(--success, #10b981)'],
                'lebih' => ['Kelebihan', 'rgba(245,158,11,0.12)', 'var(--warning, #f59e0b)'],
                'ideal' => ['Ideal', 'rgba(16,185,129,0.12)', 'var(--success, #10b981)'],
            ];
            [$label, $bg, $color] = $map[$status] ?? [$status, 'rgba(0,0,0,0.06)', 'var(--text-muted)'];

            return '<span class="badge-compact" style="background: ' . $bg . '; color: ' . $color . ';">' . $label . '</span>';
        };
        $ringkasan = $analysis['ringkasan'] ?? [];
    @endphp

    <div class="section-title" style="margin: 24px 0 12px 0; border-bottom: 2px solid var(--border-color); padding-bottom: 8px;">
        <span style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--text-color);">
            Analisis Kekurangan &amp; Kelebihan Guru dan Tenaga Kependidikan
        </span>
    </div>

    <div style="padding: 12px 16px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.06); border-left: 4px solid var(--primary); font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.6; margin-bottom: 16px;">
        <i class="fas fa-scale-balanced text-primary me-1"></i>
        Dasar analisis: <strong>UU No. 14 Tahun 2005 Pasal 35</strong> jo. <strong>Permendikbud No. 15 Tahun 2018</strong>
        (beban kerja guru 24&ndash;40 JP tatap muka/minggu, kebutuhan guru per mapel = total JP mapel &divide; 24),
        <strong>Permendiknas No. 24/2008</strong> (tenaga administrasi), <strong>Permendiknas No. 25/2008</strong>
        (tenaga perpustakaan), <strong>Permendiknas No. 26/2008</strong> (tenaga laboratorium), dan
        <strong>Permendikbud No. 111/2014</strong> (rasio guru BK 1:150 peserta didik).
        Sumber data: jadwal KBM yang diberlakukan saat ini (<strong>{{ $analysis['mode_label'] ?? '-' }}</strong>).
    </div>

    <div class="dash-stat-grid" style="margin-bottom: 18px;">
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(239,68,68,0.12); color: var(--danger, #ef4444);">
                <i class="fas fa-arrow-trend-down"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($ringkasan['guru_kurang'] ?? 0) }}</div>
                <div class="dash-stat-label">Guru Kurang Beban (&lt; 24 JP)</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                <i class="fas fa-arrow-trend-up"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($ringkasan['guru_lebih'] ?? 0) }}</div>
                <div class="dash-stat-label">Guru Kelebihan Beban (&gt; 40 JP)</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                <i class="fas fa-book"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format(($ringkasan['mapel_kurang'] ?? 0) + ($ringkasan['mapel_lebih'] ?? 0)) }}</div>
                <div class="dash-stat-label">Mapel Tidak Ideal ({{ number_format($ringkasan['mapel_kurang'] ?? 0) }} kurang / {{ number_format($ringkasan['mapel_lebih'] ?? 0) }} lebih)</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent);">
                <i class="fas fa-user-tie"></i>
            </div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format(($ringkasan['tenaga_kurang'] ?? 0) + ($ringkasan['tenaga_lebih'] ?? 0)) }}</div>
                <div class="dash-stat-label">Tenaga Kependidikan Tidak Ideal ({{ number_format($ringkasan['tenaga_kurang'] ?? 0) }} kurang / {{ number_format($ringkasan['tenaga_lebih'] ?? 0) }} lebih)</div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 18px;">
        <div style="border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); overflow: hidden;">
            <div style="padding: 12px 16px; background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                Analisis Guru per Mata Pelajaran
            </div>
            <div style="overflow-x: auto; max-height: 460px; overflow-y: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: left;">Mata Pelajaran</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Total JP</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Kebutuhan Guru</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Guru Tersedia</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Selisih</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($analysis['mapel'] ?? []) as $row)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td data-label="Mata Pelajaran" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color);">{{ $row['mapel'] }}</td>
                                <td data-label="Total JP" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">{{ number_format($row['total_jp']) }}</td>
                                <td data-label="Kebutuhan Guru" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">{{ number_format($row['kebutuhan']) }}</td>
                                <td data-label="Guru Tersedia" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">{{ number_format($row['tersedia']) }}</td>
                                <td data-label="Selisih" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right; font-weight: 700;">{{ $row['selisih'] > 0 ? '+' : '' }}{{ number_format($row['selisih']) }}</td>
                                <td data-label="Status" style="padding: 10px 14px; text-align: right;">{!! $statusBadge($row['status']) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" style="text-align: center; padding: 24px 14px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">Belum ada jadwal mengajar aktif.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div style="border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); overflow: hidden;">
            <div style="padding: 12px 16px; background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
                Beban Kerja Guru (24&ndash;40 JP/Minggu)
            </div>
            <div style="overflow-x: auto; max-height: 460px; overflow-y: auto;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: left;">Nama Guru</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Total JP</th>
                            <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($analysis['beban_guru'] ?? []) as $guru)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td data-label="Nama Guru" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color);">
                                    <div style="font-weight: 600;">{{ $guru['nama'] }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">NIP: {{ $guru['nip'] ?: '-' }}</div>
                                </td>
                                <td data-label="Total JP" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right; font-weight: 700;">{{ number_format($guru['jp']) }}</td>
                                <td data-label="Status" style="padding: 10px 14px; text-align: right;">{!! $statusBadge($guru['status']) !!}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" style="text-align: center; padding: 24px 14px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">Belum ada data guru.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div style="margin-top: 18px; border: 1px solid var(--border-color); border-radius: var(--radius-lg, 12px); overflow: hidden;">
        <div style="padding: 12px 16px; background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color); font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color);">
            Kebutuhan Tenaga Kependidikan &amp; Tenaga Khusus Lainnya
        </div>
        <div style="overflow-x: auto;">
            <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: left;">Kategori</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: left;">Dasar Aturan / Perhitungan</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Kebutuhan</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Tersedia</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Selisih</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse (($analysis['lainnya'] ?? []) as $row)
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td data-label="Kategori" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); font-weight: 600;">{{ $row['kategori'] }}</td>
                            <td data-label="Dasar Aturan" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">{{ $row['dasar'] }}</td>
                            <td data-label="Kebutuhan" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">{{ number_format($row['kebutuhan']) }}</td>
                            <td data-label="Tersedia" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right;">{{ number_format($row['tersedia']) }}</td>
                            <td data-label="Selisih" style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color); text-align: right; font-weight: 700;">{{ $row['selisih'] > 0 ? '+' : '' }}{{ number_format($row['selisih']) }}</td>
                            <td data-label="Status" style="padding: 10px 14px; text-align: right;">{!! $statusBadge($row['status']) !!}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" style="text-align: center; padding: 24px 14px; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div style="margin-top: 12px; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); line-height: 1.6;">
        Catatan: analisis guru per mapel dan beban kerja dihitung dari jadwal KBM yang sedang diberlakukan
        (<strong>{{ $analysis['mode_label'] ?? '-' }}</strong>: {{ number_format($analysis['jadwal_aktif'] ?? 0) }} slot mengajar,
        {{ number_format($analysis['slot_tanpa_guru'] ?? 0) }} slot belum memiliki guru). Lengkapi dan berlakukan jadwal mengajar agar hasil analisis akurat.
    </div>
</div>
