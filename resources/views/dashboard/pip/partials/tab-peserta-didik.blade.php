<!-- Datatable Peserta Didik PIP (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
<div class="card datatable-card-wrapper" id="tableDataContainer">
    <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
    <div class="datatable-toolbar">
        <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
            <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                <div class="toolbar-entries">
                    <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                    <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                        @foreach ([10, 15, 25, 50, 100] as $n)
                            <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>{{ $n }}
                            </option>
                        @endforeach
                    </select>
                    <span>entri</span>
                </div>

                @if ($isAdmin)
                    <select id="filterRombel" name="rombel_id" class="toolbar-filter-select" style="height: 38px;">
                        <option value="">Semua Kelas</option>
                        @foreach ($rombelList as $r)
                            <option value="{{ $r->rombongan_belajar_id }}"
                                {{ $activeRombel?->rombongan_belajar_id === $r->rombongan_belajar_id ? 'selected' : '' }}>
                                {{ $r->nama }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select id="filterStatusMenerima" name="status_menerima" class="toolbar-filter-select" style="height: 38px;">
                    <option value="semua" {{ ($statusMenerima ?? 'semua') === 'semua' ? 'selected' : '' }}>Semua Status PIP
                    </option>
                    <option value="belum" {{ ($statusMenerima ?? 'semua') === 'belum' ? 'selected' : '' }}>Belum Menerima
                    </option>
                    <option value="sudah" {{ ($statusMenerima ?? 'semua') === 'sudah' ? 'selected' : '' }}>Sudah Menerima
                    </option>
                </select>

                @if ($q || ($isAdmin && $activeRombel) || ($statusMenerima ?? 'semua') !== 'semua')
                    <a href="{{ route('dashboard.pip.index', array_filter(['tab' => 'peserta_didik', 'tahun' => $activeTahun])) }}"
                        class="btn btn-outline btn-reset-filter"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                        title="Reset filter" data-live-reset>
                        <i class="fas fa-undo"></i>
                    </a>
                @endif
            </div>

            <div class="live-search-wrap" style="height: 38px;">
                <i class="fas fa-search search-icon"></i>
                <input type="text" id="searchPip" name="q" placeholder="Cari nama / NISN / NIPD / ibu..."
                    value="{{ $q }}" autocomplete="off">
                <button type="button" id="clearSearchPip" class="clear-search {{ !empty($q) ? 'visible' : '' }}"
                    title="Hapus pencarian">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- 2. Konten Datatable Responsive Stack -->
    <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
        <table class="table table-pd table-pip-riwayat" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
            <thead>
                <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                    <th class="d-none-mobile"
                        style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); width: 48px; text-align: center;"
                        data-no-sort>
                        No</th>
                    <th class="sortable-th {{ $sort === 'nama' ? 'sorted' : '' }}" data-sort="nama"
                        style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); min-width: 220px;">
                        Peserta Didik
                        <span class="sort-icon">{!! $sort === 'nama' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th class="sortable-th {{ $sort === 'kelas' ? 'sorted' : '' }}" data-sort="kelas"
                        style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); min-width: 120px;">
                        Kelas
                        <span class="sort-icon">{!! $sort === 'kelas' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                    </th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); min-width: 150px;"
                        data-no-sort>
                        Status PIP</th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); min-width: 240px;"
                        data-no-sort>
                        Riwayat PIP</th>
                    <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; color: var(--text-muted); text-align: center; width: 100px;"
                        data-no-sort>
                        Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesertaDidikList as $pd)
                    @php
                        $namaSiswa = $pd->nama_pd ?: 'Peserta Didik';
                        $itemIndex = ($pesertaDidikList->firstItem() ?: 1) + $loop->index;
                    @endphp
                    <tr class="pip-riwayat-row" style="border-bottom: 1px solid var(--border-color);">
                        <td class="cell-pd-no d-none-mobile"
                            style="text-align: center; color: var(--text-muted); font-weight: 700;" data-label="No">
                            {{ $itemIndex }}
                        </td>
                        <td class="cell-pd-nama" style="padding: 12px 14px;" data-label="Peserta Didik">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <img src="{{ $pd->foto_url ?: asset('img/logo-dark.png') }}" alt="{{ $namaSiswa }}"
                                    style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--border-color); flex-shrink: 0;"
                                    onerror="this.src='/img/logo-dark.png'">
                                <div style="min-width: 0;">
                                    <div style="font-weight: 700; font-size: var(--text-base, 0.875rem);">
                                        {{ $namaSiswa }}</div>
                                    <div
                                        style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace;">
                                        NISN: {{ $pd->nisn ?: '-' }} &bull; {{ $pd->nipd ?: '-' }}
                                    </div>
                                    @if ($pd->nama_ibu)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                            Ibu: {{ $pd->nama_ibu }}</div>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="cell-pd-kelas" style="padding: 12px 14px;" data-label="Kelas">
                            <span class="badge badge-outline"
                                style="font-size: var(--text-sm, 0.8125rem); padding: 3px 8px;">{{ $pd->nama_rombel ?: '-' }}</span>
                        </td>
                        <td class="cell-pd-status" style="padding: 12px 14px;" data-label="Status PIP">
                            @if ($pd->sudah_menerima)
                                <span class="badge badge-success"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="fas fa-circle-check"></i> Sudah Menerima
                                </span>
                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                    Rp {{ number_format($pd->total_nominal, 0, ',', '.') }}
                                </div>
                            @else
                                <span class="badge badge-warning"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="fas fa-minus-circle"></i> Belum Menerima
                                </span>
                            @endif
                        </td>
                        <td class="cell-pd-riwayat" style="padding: 12px 14px;" data-label="Riwayat PIP">
                            @if ($pd->riwayat_list->isNotEmpty())
                                <div style="display: flex; flex-direction: column; gap: 6px;">
                                    @foreach ($pd->riwayat_list as $r)
                                        @php
                                            $isNominasi = ($r->jenis_sk ?? 'pemberian') === 'nominasi';
                                            $cleanTahap = $r->tahap_id ?: (preg_match('/(?:tahap\s*)?(\d+)/i', (string) $r->tahap, $m) ? $m[1] : null);
                                            $tahapLabel = $cleanTahap
                                                ? 'Tahap ' . preg_replace('/^tahap\s*/i', '', (string) $cleanTahap)
                                                : ($r->tahap ? trim(explode('-', (string) $r->tahap)[0]) : '-');
                                        @endphp
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <span class="badge {{ $isNominasi ? 'badge-warning' : 'badge-success' }}"
                                                style="font-size: var(--text-2xs, 0.6875rem); padding: 1px 6px;">
                                                {{ $isNominasi ? 'Nominasi' : 'Pemberian' }}
                                            </span>
                                            <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                                Th {{ $r->tahun ?: '-' }} &bull; {{ $tahapLabel }}
                                                @if ($r->nominal !== null)
                                                    &bull; Rp {{ number_format($r->nominal, 0, ',', '.') }}
                                                @endif
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                    Belum ada riwayat PIP
                                </span>
                            @endif
                        </td>
                        <td class="cell-pd-aksi" style="padding: 12px 14px; text-align: center;" data-label="Aksi">
                            @if ($pd->sudah_menerima)
                                <span class="badge badge-outline text-success"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 2px 6px;">
                                    <i class="fas fa-check me-1"></i> Terdata
                                </span>
                            @elseif (!$isAdmin && !empty($isWaliLocked))
                                <span class="badge badge-danger" title="Pengusulan PIP sedang ditutup"
                                    style="font-size: var(--text-xs, 0.75rem); padding: 2px 6px;">
                                    <i class="fas fa-lock"></i>
                                </span>
                            @else
                                <button type="button" class="btn-icon btn-usulkan-pip"
                                    onclick="openTambahUsulanSiswa('{{ $pd->peserta_didik_id }}', @js($namaSiswa), @js($pd->nama_rombel), @js($pd->nisn))"
                                    title="Ajukan Usulan PIP Siswa Ini" style="color: var(--primary);">
                                    <i class="fas fa-plus"></i>
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="padding: 35px; text-align: center; color: var(--text-muted);">
                            <i class="fas fa-users mb-2"
                                style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4; display: block;"></i>
                            Belum ada data peserta didik pada kelas ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <!-- 3. Footer Paginasi Terpadu Datatable -->
    @if ($pesertaDidikList->hasPages())
        <div class="datatable-footer">
            @include('partials.datatable-pagination', ['paginator' => $pesertaDidikList])
        </div>
    @endif
</div>
