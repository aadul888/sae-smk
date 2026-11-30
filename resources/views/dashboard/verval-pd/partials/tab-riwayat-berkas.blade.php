{{-- TAB RIWAYAT BERKAS: satu kartu = satu siswa (NISN), berisi jejak berkas siswa tersebut --}}
@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $riwayatSiswa */
    $aksiOptions = ['' => 'Semua Aktivitas'] + \App\Services\VervalPdBerkasRiwayatService::AKSI;

    $metaAksi = [
        'upload' => ['fa-arrow-up-from-bracket', 'var(--accent, #0284c7)', 'rgba(2,132,199,0.12)'],
        'verifikasi' => ['fa-circle-check', 'var(--success, #10b981)', 'rgba(16,185,129,0.12)'],
        'hapus' => ['fa-trash-can', 'var(--danger, #ef4444)', 'rgba(239,68,68,0.12)'],
        'konfirmasi' => ['fa-id-card', 'var(--warning, #f59e0b)', 'rgba(245,158,11,0.12)'],
    ];

    $statusLabel = [
        'menunggu' => 'Menunggu',
        'valid' => 'Valid',
        'tidak_valid' => 'Tidak Valid',
        'belum_konfirmasi' => 'Belum Dikonfirmasi',
        'sesuai' => 'Sesuai',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'diverifikasi' => 'Diverifikasi',
        'disinkronkan_dapodik' => 'Tersinkron Dapodik',
    ];

    // Peran pelaku → ikon + warna, agar jelas siapa yang memvalidasi.
    $roleMeta = [
        'Administrator' => ['fa-user-shield', '#7c3aed', 'rgba(124,58,237,0.12)'],
        'Wali Kelas' => ['fa-chalkboard-user', '#0284c7', 'rgba(2,132,199,0.12)'],
        'Koordinator Kelas' => ['fa-users-rectangle', '#0d9488', 'rgba(13,148,136,0.12)'],
        'Administrasi Kesiswaan' => ['fa-user-tie', '#d97706', 'rgba(217,119,6,0.12)'],
        'Peserta Didik' => ['fa-user-graduate', '#64748b', 'rgba(100,116,139,0.12)'],
        'Orang Tua' => ['fa-user-group', '#64748b', 'rgba(100,116,139,0.12)'],
    ];
    $roleDefault = ['fa-user', 'var(--text-muted)', 'rgba(148,163,184,0.15)'];
@endphp

<div class="datatable-toolbar">
    <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
            <div class="toolbar-entries">
                <label for="berkasRiwayatPerPage" style="margin: 0;">Tampilkan</label>
                <select id="berkasRiwayatPerPage" name="rperPage" class="per-page-select" style="height: 38px;"
                    data-riwayat-perpage>
                    @foreach ([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ ($riwayatPerPage ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
                <span>siswa</span>
            </div>

            <select id="berkasRiwayatAksi" name="raksi" class="toolbar-filter-select" style="height: 38px;"
                data-riwayat-aksi>
                @foreach ($aksiOptions as $val => $label)
                    <option value="{{ $val }}" {{ ($riwayatAksi ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            @if (!empty($riwayatQ) || !empty($riwayatAksi))
                <a href="{{ route('dashboard.verval-pd.berkas', ['tab' => 'riwayat']) }}" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                    title="Reset filter riwayat">
                    <i class="fas fa-undo"></i>
                </a>
            @endif
        </div>

        <div class="live-search-wrap" style="height: 38px;">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="berkasRiwayatSearch" name="rq" placeholder="Cari nama / NISN..." autocomplete="off"
                value="{{ $riwayatQ ?? '' }}" data-riwayat-search>
        </div>
    </div>
</div>

<div class="table-responsive-stack" style="width: 100%;">
    <div style="display: flex; flex-direction: column; gap: 10px;">
        @forelse ($riwayatSiswa as $row)
            @php
                $lastMeta = $metaAksi[$row->aksi_terakhir] ?? ['fa-circle-info', 'var(--text-muted)', 'rgba(148,163,184,0.15)'];
            @endphp
            <div class="card riwayat-siswa-card"
                style="border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 0; overflow: hidden; margin: 0;">
                <button type="button" class="riwayat-siswa-head"
                    style="width: 100%; text-align: left; background: var(--bg-hover); border: 0; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 16px;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <div
                            style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(6,182,212,0.12); color: var(--accent); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div
                                style="font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $row->nama ?: '-' }}
                            </div>
                            <div
                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: var(--font-family-mono, monospace);">
                                NISN: <strong style="color: var(--text-color);">{{ $row->nisn ?: '-' }}</strong>
                                &bull; {{ $row->total }} peristiwa berkas
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="badge"
                            style="background: {{ $lastMeta[2] }}; color: {{ $lastMeta[1] }}; font-size: var(--text-xs, 0.75rem); padding: 3px 10px; border-radius: var(--radius-pill, 999px); font-weight: 700;">
                            <i class="fas {{ $lastMeta[0] }} me-1"></i>
                            {{ \App\Services\VervalPdBerkasRiwayatService::AKSI[$row->aksi_terakhir] ?? 'Aktivitas' }}
                        </span>
                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                            Terakhir:
                            {{ $row->update_terakhir ? \Illuminate\Support\Carbon::parse($row->update_terakhir)->format('d/m/Y H:i') : '-' }}
                        </span>
                        <i class="fas fa-chevron-down riwayat-siswa-caret"
                            style="color: var(--text-muted); transition: transform 0.2s ease;"></i>
                    </div>
                </button>

                <div class="riwayat-siswa-body" style="display: none; padding: 8px 16px 16px 16px;">
                    <div
                        style="display: flex; flex-wrap: wrap; gap: 16px; margin: 4px 0 12px 0; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                        <span><i class="fas fa-fingerprint me-1"></i> Identitas riwayat:
                            <strong style="color: var(--text-color); font-family: var(--font-family-mono, monospace);">NISN {{ $row->nisn ?: '-' }}</strong>
                        </span>
                        <span><i class="fas fa-list-check me-1"></i> Total peristiwa:
                            <strong style="color: var(--text-color);">{{ $row->total }}</strong>
                        </span>
                    </div>

                    <div
                        style="border-left: 2px solid var(--border-color); margin-left: 8px; padding-left: 16px; display: flex; flex-direction: column; gap: 12px;">
                        @foreach ($row->events as $ev)
                            @php
                                [$icon, $color] = $metaAksi[$ev->aksi] ?? ['fa-circle-info', 'var(--text-muted)'];
                                $aksiLabel = \App\Services\VervalPdBerkasRiwayatService::AKSI[$ev->aksi] ?? ucfirst((string) $ev->aksi);
                                $lama = $ev->status_lama ? ($statusLabel[$ev->status_lama] ?? $ev->status_lama) : null;
                                $baru = $ev->status_baru ? ($statusLabel[$ev->status_baru] ?? $ev->status_baru) : null;
                            @endphp
                            <div style="position: relative;">
                                <span
                                    style="position: absolute; left: -25px; top: 2px; width: 18px; height: 18px; border-radius: 50%; background: {{ $color }}; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: var(--text-2xs, 0.6875rem);">
                                    <i class="fas {{ $icon }}"></i>
                                </span>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span
                                        style="font-weight: 700; color: {{ $color }}; font-size: var(--text-xs, 0.75rem); text-transform: uppercase;">{{ $aksiLabel }}</span>
                                    @if ($ev->jenis_label)
                                        <span
                                            style="font-weight: 600; color: var(--text-color); font-size: var(--text-xs, 0.75rem);">{{ $ev->jenis_label }}</span>
                                    @endif
                                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                        {{ $ev->created_at ? \Illuminate\Support\Carbon::parse($ev->created_at)->format('d/m/Y H:i') : '-' }}
                                    </span>
                                </div>

                                {{-- Tanda berkas: nama file asli + ukuran yang diunggah/diverifikasi/dihapus --}}
                                @if (!empty($ev->file_name))
                                    @php
                                        $bytes = (int) $ev->file_size;
                                        $ukuran = $bytes > 0
                                            ? ($bytes >= 1048576
                                                ? number_format($bytes / 1048576, 1, ',', '.') . ' MB'
                                                : number_format(max(1, (int) round($bytes / 1024)), 0, ',', '.') . ' KB')
                                            : null;
                                    @endphp
                                    <div
                                        style="display: inline-flex; align-items: center; gap: 6px; margin-top: 4px; padding: 3px 8px; border-radius: var(--radius-sm, 6px); background: var(--bg-hover); border: 1px solid var(--border-color); font-size: var(--text-xs, 0.75rem); color: var(--text-color); max-width: 100%;">
                                        <i class="fas fa-paperclip" style="color: var(--text-muted);"></i>
                                        <span
                                            style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 320px;"
                                            title="{{ $ev->file_name }}">{{ $ev->file_name }}</span>
                                        @if ($ukuran)
                                            <span
                                                style="color: var(--text-muted); font-family: var(--font-family-mono, monospace);">{{ $ukuran }}</span>
                                        @endif
                                    </div>
                                @endif

                                @if ($lama || $baru)
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                        Status:
                                        @if ($lama)
                                            <span style="text-decoration: line-through;">{{ $lama }}</span>
                                        @endif
                                        @if ($lama && $baru) &rarr; @endif
                                        @if ($baru)
                                            <strong style="color: var(--text-color);">{{ $baru }}</strong>
                                        @endif
                                    </div>
                                @endif

                                <div
                                    style="font-size: var(--text-sm, 0.8125rem); color: var(--text-color); margin-top: 2px; white-space: pre-wrap; word-break: break-word;">
                                    {{ $ev->catatan ?: $aksiLabel }}
                                </div>

                                @if ($ev->admin_name || $ev->oleh_role)
                                    @php
                                        $roleInfo = $roleMeta[$ev->oleh_role ?? ''] ?? $roleDefault;
                                    @endphp
                                    <div
                                        style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                                        <span>
                                            <i class="fas fa-user-shield me-1"></i> oleh
                                            <strong style="color: var(--text-color);">{{ $ev->admin_name ?: 'Pengguna' }}</strong>
                                        </span>
                                        @if ($ev->oleh_role)
                                            <span class="badge"
                                                style="background: {{ $roleInfo[2] }}; color: {{ $roleInfo[1] }}; font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-pill, 999px); font-weight: 700;">
                                                <i class="fas {{ $roleInfo[0] }} me-1"></i>{{ $ev->oleh_role }}
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <div style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                <i class="fas fa-clock-rotate-left mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                <div>Belum ada riwayat berkas per siswa. Riwayat tercatat otomatis saat berkas diunggah, divalidasi, atau dihapus.</div>
            </div>
        @endforelse
    </div>
</div>

@if ($riwayatSiswa->hasPages())
    <div class="datatable-footer">
        @include('partials.datatable-pagination', ['paginator' => $riwayatSiswa])
    </div>
@endif
