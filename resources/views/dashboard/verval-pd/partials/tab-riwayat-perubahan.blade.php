{{-- TAB RIWAYAT PERUBAHAN: satu kartu = satu siswa, berisi jejak usulan perubahan data --}}
@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $riwayatSiswa */
    $statusOptions = [
        '' => 'Semua Status',
        'menunggu' => 'Menunggu Review',
        'disetujui' => 'Disetujui (Siap Dapodik)',
        'sudah_ke_dapodik' => 'Selesai di Dapodik',
        'ditolak' => 'Ditolak',
    ];

    $metaStatus = [
        'menunggu' => ['fa-clock', 'badge-warning'],
        'disetujui' => ['fa-circle-check', 'badge-success'],
        'ditolak' => ['fa-circle-xmark', 'badge-danger'],
        'sudah_ke_dapodik' => ['fa-cloud-arrow-up', 'badge-primary'],
    ];
    $labelStatus = [
        'menunggu' => 'Menunggu',
        'disetujui' => 'Disetujui',
        'ditolak' => 'Ditolak',
        'sudah_ke_dapodik' => 'Selesai Dapodik',
    ];

    // Peran pengusul → ikon + warna kartu.
    $roleMeta = [
        'Peserta Didik' => ['fa-user-graduate', '#64748b'],
        'Orang Tua' => ['fa-user-group', '#64748b'],
    ];
@endphp

<div class="datatable-toolbar">
    <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
        <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
            <div class="toolbar-entries">
                <label for="perubahanRiwayatPerPage" style="margin: 0;">Tampilkan</label>
                <select id="perubahanRiwayatPerPage" name="rperPage" class="per-page-select" style="height: 38px;"
                    data-riwayat-perpage>
                    @foreach ([10, 15, 25, 50, 100] as $n)
                        <option value="{{ $n }}" {{ ($riwayatPerPage ?? 15) == $n ? 'selected' : '' }}>{{ $n }}</option>
                    @endforeach
                </select>
                <span>siswa</span>
            </div>

            <select id="perubahanRiwayatStatus" name="rstatus" class="toolbar-filter-select" style="height: 38px;"
                data-riwayat-filter>
                @foreach ($statusOptions as $val => $label)
                    <option value="{{ $val }}" {{ ($riwayatStatus ?? '') === $val ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select>

            @if (!empty($riwayatQ) || !empty($riwayatStatus))
                <a href="{{ route('dashboard.verval-pd.perubahan', ['tab' => 'riwayat']) }}" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                    title="Reset filter riwayat">
                    <i class="fas fa-undo"></i>
                </a>
            @endif
        </div>

        <div class="live-search-wrap" style="height: 38px;">
            <i class="fas fa-search search-icon"></i>
            <input type="text" id="perubahanRiwayatSearch" name="rq" placeholder="Cari nama / NISN..." autocomplete="off"
                value="{{ $riwayatQ ?? '' }}" data-riwayat-search>
        </div>
    </div>
</div>

<div class="table-responsive-stack" style="width: 100%;">
    <div style="display: flex; flex-direction: column; gap: 10px;">
        @forelse ($riwayatSiswa as $row)
            @php
                $agMeta = $metaStatus[$row->status_agregat] ?? ['fa-circle-info', 'badge-outline'];
                $agLabel = $labelStatus[$row->status_agregat] ?? 'Menunggu';
            @endphp
            <div class="card riwayat-siswa-card"
                style="border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 0; overflow: hidden; margin: 0;">
                <button type="button" class="riwayat-siswa-head"
                    style="width: 100%; text-align: left; background: var(--bg-hover); border: 0; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 16px;">
                    <div style="display: flex; align-items: center; gap: 12px; min-width: 0;">
                        <div
                            style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-file-pen"></i>
                        </div>
                        <div style="min-width: 0;">
                            <div
                                style="font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                {{ $row->nama ?: '-' }}
                            </div>
                            <div
                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: var(--font-family-mono, monospace);">
                                NISN: <strong style="color: var(--text-color);">{{ $row->nisn ?: '-' }}</strong>
                                @if ($row->rombel)
                                    &bull; <span class="badge badge-outline" style="font-family: var(--font-family); padding: 1px 7px;">{{ $row->rombel }}</span>
                                @endif
                                &bull; {{ $row->total }} butir usulan
                            </div>
                        </div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="badge {{ $agMeta[1] }}"
                            style="font-size: var(--text-xs, 0.75rem); padding: 3px 10px; border-radius: var(--radius-pill, 999px); font-weight: 700;">
                            <i class="fas {{ $agMeta[0] }} me-1"></i>{{ $agLabel }}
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
                        <span><i class="fas fa-list-check me-1"></i> Total butir:
                            <strong style="color: var(--text-color);">{{ $row->total }}</strong>
                        </span>
                    </div>

                    <div
                        style="border-left: 2px solid var(--border-color); margin-left: 8px; padding-left: 16px; display: flex; flex-direction: column; gap: 12px;">
                        @foreach ($row->events as $ev)
                            @php
                                $evMeta = $metaStatus[$ev->status] ?? ['fa-circle-info', 'badge-outline'];
                                $evLabel = $labelStatus[$ev->status] ?? ucfirst((string) $ev->status);
                                $iconColor = match ($ev->status) {
                                    'disetujui' => 'var(--success, #10b981)',
                                    'ditolak' => 'var(--danger, #ef4444)',
                                    'sudah_ke_dapodik' => 'var(--primary, #3b82f6)',
                                    default => 'var(--warning, #f59e0b)',
                                };
                            @endphp
                            <div style="position: relative;">
                                <span
                                    style="position: absolute; left: -25px; top: 2px; width: 18px; height: 18px; border-radius: 50%; background: {{ $iconColor }}; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: var(--text-2xs, 0.6875rem);">
                                    <i class="fas {{ $evMeta[0] }}"></i>
                                </span>
                                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                    <span
                                        style="font-weight: 700; color: var(--text-color); font-size: var(--text-sm, 0.8125rem);">{{ $ev->kolom_label ?? ucwords(str_replace('_', ' ', (string) $ev->kolom_perubahan)) }}</span>
                                    <span class="badge {{ $evMeta[1] }}"
                                        style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 8px; border-radius: var(--radius-pill, 999px); font-weight: 700;">{{ $evLabel }}</span>
                                </div>

                                {{-- Nilai lama → nilai baru (yang diusulkan) --}}
                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                    <span style="text-decoration: line-through;">{{ $ev->nilai_lama ? $ev->nilaiTampilan($ev->nilai_lama) : '(Kosong)' }}</span>
                                    &rarr;
                                    <strong style="color: var(--text-color);">{{ $ev->nilaiTampilan($ev->nilai_baru) ?: '(Kosong)' }}</strong>
                                </div>

                                @if ($ev->catatan_verifikasi)
                                    <div
                                        style="font-size: var(--text-sm, 0.8125rem); color: var(--text-color); margin-top: 2px; white-space: pre-wrap; word-break: break-word;">
                                        {{ $ev->catatan_verifikasi }}
                                    </div>
                                @endif

                                @if ($ev->verified_by || $ev->verified_at)
                                    <div
                                        style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                                        <span>
                                            <i class="fas fa-user-shield me-1"></i> diverifikasi oleh
                                            <strong style="color: var(--text-color);">{{ $ev->verified_by ?: 'Tim Kesiswaan' }}</strong>
                                        </span>
                                        @if ($ev->verified_at)
                                            <span>
                                                <i class="fas fa-clock me-1"></i>
                                                {{ \Illuminate\Support\Carbon::parse($ev->verified_at)->translatedFormat('d M Y, H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                @else
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                                        <i class="fas fa-hourglass-half me-1"></i> Menunggu keputusan verifikator.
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
                <div>Belum ada riwayat usulan perubahan data per siswa.</div>
            </div>
        @endforelse
    </div>
</div>

@if ($riwayatSiswa->hasPages())
    <div class="datatable-footer">
        @include('partials.datatable-pagination', ['paginator' => $riwayatSiswa])
    </div>
@endif
