        <!-- TAB: Request Cetak Kartu Pelajar -->
        <div
            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Antrean Request
                    Cetak Kartu</h3>
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                    Catat permintaan cetak baru / penggantian kartu. Status "Selesai" otomatis menandai kartu sudah
                    dicetak.
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <button type="button" class="btn btn-outline" onclick="openModalScanRfidSelesai()"
                    style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); font-weight: 700; display: inline-flex; align-items: center; gap: 6px; border-color: var(--success, #059669); color: var(--success, #059669); background: var(--card-bg);"
                    title="Pilih Siswa &amp; Tap Kartu RFID Fisik untuk Verifikasi Selesai &amp; Registrasi Presensi">
                    <i class="fas fa-satellite-dish"></i> Tap RFID Selesai Cetak
                </button>
                <button type="button" class="btn btn-primary" onclick="openTambahRequest()"
                    style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-plus-circle"></i> Tambah Request
                </button>
            </div>
        </div>

        <!-- Unified Datatable Request Cetak (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
            <div class="datatable-toolbar">
                <div
                    style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                        <div class="toolbar-entries">
                            <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                            <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                                @foreach ([10, 15, 25, 50, 100] as $n)
                                    <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                                        {{ $n }}
                                    </option>
                                @endforeach
                            </select>
                            <span>entri</span>
                        </div>

                        <select id="filterRombel" name="rombel" class="toolbar-filter-select" style="height: 38px;">
                            <option value="">Semua Rombel</option>
                            @foreach ($rombelList as $r)
                                <option value="{{ $r->nama }}" {{ $rombel === $r->nama ? 'selected' : '' }}>
                                    {{ $r->nama }}
                                </option>
                            @endforeach
                        </select>

                        <select id="filterStatusBayar" name="status_pembayaran" class="toolbar-filter-select"
                            style="height: 38px;">
                            <option value="">Semua Status Pembayaran</option>
                            <option value="lunas" {{ $statusBayar === 'lunas' ? 'selected' : '' }}>Lunas</option>
                            <option value="belum_bayar" {{ $statusBayar === 'belum_bayar' ? 'selected' : '' }}>Belum
                                Bayar
                            </option>
                        </select>

                        <select id="filterReqStatus" name="req_status" class="toolbar-filter-select"
                            style="height: 38px;">
                            <option value="">Semua Status Request</option>
                            @foreach (\App\Models\KartuPelajarRequest::STATUS as $stKey => $stLabel)
                                <option value="{{ $stKey }}" {{ $reqStatus === $stKey ? 'selected' : '' }}>
                                    {{ $stLabel }}
                                </option>
                            @endforeach
                        </select>

                        @if ($q || $rombel || $statusBayar || $reqStatus)
                            <a href="{{ route('dashboard.kartu-pelajar.index', ['tab' => 'request']) }}"
                                class="btn btn-outline btn-reset-filter"
                                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                                title="Reset filter" data-live-reset>
                                <i class="fas fa-undo"></i>
                            </a>
                        @endif
                    </div>

                    <div class="live-search-wrap" style="height: 38px;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="searchKartuPelajar" name="q"
                            placeholder="Cari nama / NISN / NIPD / alasan..." value="{{ $q }}"
                            autocomplete="off">
                        <button type="button" id="clearSearchKartuPelajar"
                            class="clear-search {{ !empty($q) ? 'visible' : '' }}" title="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <!-- Floating Multi-Select Bulk Actions Bar untuk Request Cetak -->
                <div id="bulkActionRequestBar"
                    style="display: none; margin-top: 14px; padding: 10px 14px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.25); align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div
                        style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <span style="display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-check-square"></i>
                            <span><span id="bulkRequestSelectedCount">0</span> antrean dipilih</span>
                        </span>
                    </div>
                    <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                        <button type="button" class="btn btn-outline btn-sm" onclick="executeCetakSelectedRequests()"
                            style="border-color: var(--accent, #0284c7); color: var(--accent, #0284c7); background: #ffffff; font-weight: 700; padding: 5px 12px; font-size: var(--text-sm, 0.8125rem);"
                            title="Buka Lembar Cetak Masal Khusus Antrean Terpilih">
                            <i class="fas fa-print me-1"></i> Cetak Antrean Terpilih
                        </button>
                        <button type="button" class="btn btn-outline btn-sm"
                            onclick="executeBulkRequestAction('set_diproses')"
                            style="border-color: var(--primary-hover, #2563eb); color: var(--primary-hover, #2563eb); font-weight: 600; padding: 5px 12px; font-size: var(--text-sm, 0.8125rem);">
                            <i class="fas fa-gears me-1"></i> Set Diproses
                        </button>
                        <button type="button" class="btn btn-primary btn-sm"
                            onclick="executeBulkRequestAction('set_selesai')"
                            style="background: var(--success, #10b981); border-color: var(--success, #10b981); font-weight: 700; padding: 5px 12px; font-size: var(--text-sm, 0.8125rem);">
                            <i class="fas fa-circle-check me-1"></i> Set Selesai (Cetak)
                        </button>
                        <button type="button" class="btn btn-outline btn-sm"
                            onclick="executeBulkRequestAction('set_ditolak')"
                            style="border-color: var(--danger, #ef4444); color: var(--danger, #ef4444); font-weight: 600; padding: 5px 12px; font-size: var(--text-sm, 0.8125rem);">
                            <i class="fas fa-ban me-1"></i> Tolak
                        </button>
                        <button type="button" class="btn btn-outline btn-sm"
                            onclick="executeBulkRequestAction('delete')"
                            style="border-color: var(--text-muted, #94a3b8); color: #475569; font-weight: 600; padding: 5px 10px; font-size: var(--text-sm, 0.8125rem);"
                            title="Hapus antrean terpilih">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. Table Datatable Request Cetak -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                            <th style="width: 40px; text-align: center; padding: 12px 10px;">
                                <input type="checkbox" id="checkAllRequests"
                                    title="Pilih Semua Antrean di Halaman Ini">
                            </th>
                            <th
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 50px; text-align: center;">
                                No</th>
                            <th class="sortable-th {{ $sort === 'nama' ? 'sorted' : '' }}" data-sort="nama"
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Peserta Didik
                                <span class="sort-icon">{!! $sort === 'nama' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'nama_rombel' ? 'sorted' : '' }}"
                                data-sort="nama_rombel"
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Rombel / Kelas
                                <span class="sort-icon">{!! $sort === 'nama_rombel' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ in_array($sort, ['created_at', 'tanggal']) ? 'sorted' : '' }}"
                                data-sort="created_at"
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Tanggal Request
                                <span class="sort-icon">{!! in_array($sort, ['created_at', 'tanggal']) ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'jenis_request' ? 'sorted' : '' }}"
                                data-sort="jenis_request"
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Jenis &amp; Alasan
                                <span class="sort-icon">{!! $sort === 'jenis_request' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'status_pembayaran' ? 'sorted' : '' }}"
                                data-sort="status_pembayaran"
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Pembayaran
                                <span class="sort-icon">{!! $sort === 'status_pembayaran' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Verifikasi Portal
                            </th>
                            <th class="sortable-th {{ $sort === 'status' ? 'sorted' : '' }}" data-sort="status"
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Status Request
                                <span class="sort-icon">{!! $sort === 'status' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 170px;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse (($requestList ?? []) as $ri => $rq)
                            @php
                                $rqColor =
                                    [
                                        'menunggu' => 'badge-warning',
                                        'diproses' => 'badge-primary',
                                        'selesai' => 'badge-success',
                                        'ditolak' => 'badge-danger',
                                    ][$rq->status] ?? 'badge-outline';
                            @endphp
                            <tr
                                style="border-bottom: 1px solid var(--border-color); transition: background 0.15s ease;">
                                <td style="text-align: center; padding: 12px 10px;" data-label="Pilih">
                                    <input type="checkbox" class="check-request-row" value="{{ $rq->id }}">
                                </td>
                                <td style="text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);"
                                    data-label="No">
                                    {{ $requestList->firstItem() + $ri }}</td>
                                <td style="padding: 12px 16px;" data-label="Peserta Didik">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="{{ $rq->foto_url ?: asset('img/logo-dark.png') }}"
                                            alt="{{ $rq->nama }}"
                                            style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--border-color); flex-shrink: 0;"
                                            onerror="this.src='/img/logo-dark.png'">
                                        <div>
                                            <div
                                                style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                                                {{ $rq->nama }}
                                            </div>
                                            <div
                                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace;">
                                                NISN: {{ $rq->nisn ?: '-' }} &bull; NIPD: {{ $rq->nipd ?: '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Kelas">
                                    <span class="badge badge-outline" style="font-size: var(--text-sm, 0.8125rem); padding: 3px 8px;">
                                        {{ $rq->nama_rombel ?: '-' }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); white-space: nowrap;"
                                    data-label="Tanggal">
                                    {{ \Carbon\Carbon::parse($rq->created_at)->translatedFormat('d M Y H:i') }}
                                    <div>oleh {{ $rq->diminta_oleh ?: 'Admin' }}</div>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Jenis">
                                    <span class="badge badge-outline"
                                        style="font-size: var(--text-xs, 0.75rem);">{{ \App\Models\KartuPelajarRequest::JENIS[$rq->jenis_request] ?? $rq->jenis_request }}</span>
                                    @if ($rq->alasan)
                                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 3px;">
                                            {{ $rq->alasan }}</div>
                                    @endif
                                    @if ($rq->catatan_admin)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--primary); margin-top: 2px;"><i
                                                class="fas fa-comment-dots me-1"></i>{{ $rq->catatan_admin }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;" data-label="Pembayaran">
                                    <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 2px 7px;">
                                        {{ \App\Models\KartuPelajarRequest::METODE_PEMBAYARAN[$rq->metode_pembayaran_aktif] ?? strtoupper($rq->metode_pembayaran_aktif ?: 'Belum diisi') }}
                                    </span>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                        {{ $rq->status_pembayaran_aktif === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                                    </div>
                                </td>
                                @php
                                    $verifPay = $rq->status_verifikasi_pembayaran ?? 'belum_upload';
                                    $verifPayBadge =
                                        [
                                            'belum_upload' => 'badge-outline',
                                            'menunggu' => 'badge-warning',
                                            'disetujui' => 'badge-success',
                                            'ditolak' => 'badge-danger',
                                        ][$verifPay] ?? 'badge-outline';
                                    $verifFoto = $rq->foto_usulan_status ?? 'tidak_ada';
                                    $verifFotoBadge =
                                        [
                                            'tidak_ada' => 'badge-outline',
                                            'menunggu' => 'badge-warning',
                                            'disetujui' => 'badge-success',
                                            'ditolak' => 'badge-danger',
                                        ][$verifFoto] ?? 'badge-outline';
                                @endphp
                                <td style="padding: 12px 14px;" data-label="Verifikasi Portal">
                                    <div style="display: flex; flex-direction: column; gap: 6px; font-size: var(--text-xs, 0.75rem);">
                                        <div>
                                            <span class="badge {{ $verifPayBadge }}" style="padding: 2px 7px;">
                                                <i class="fas fa-receipt me-1"></i>
                                                {{ \App\Models\KartuPelajarPembayaran::STATUS_VERIFIKASI[$verifPay] ?? $verifPay }}
                                            </span>
                                            @if (!empty($rq->metode_detail))
                                                <div style="color: var(--text-muted); margin-top: 2px;">{{ $rq->metode_detail }}</div>
                                            @endif
                                            <div style="display: flex; gap: 4px; align-items: center; margin-top: 4px; flex-wrap: wrap;">
                                                @if (!empty($rq->bukti_pembayaran_url))
                                                    <a href="{{ $rq->bukti_pembayaran_url }}" target="_blank" rel="noopener"
                                                        class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem);"
                                                        title="Lihat bukti pembayaran">
                                                        <i class="fas fa-paperclip me-1"></i> Bukti
                                                    </a>
                                                @endif
                                                @if ($verifPay === 'menunggu')
                                                    <button type="button" class="btn btn-primary btn-sm js-kp-verif-pembayaran"
                                                        data-url="{{ route('dashboard.kartu-pelajar.verifikasi-pembayaran', $rq->peserta_didik_id) }}"
                                                        data-keputusan="disetujui"
                                                        style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem);"
                                                        title="Setujui bukti pembayaran">
                                                        <i class="fas fa-check me-1"></i> Setujui
                                                    </button>
                                                    <button type="button" class="btn btn-outline btn-sm js-kp-verif-pembayaran"
                                                        data-url="{{ route('dashboard.kartu-pelajar.verifikasi-pembayaran', $rq->peserta_didik_id) }}"
                                                        data-keputusan="ditolak"
                                                        style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem); border-color: var(--danger, #ef4444); color: var(--danger, #ef4444);"
                                                        title="Tolak bukti pembayaran">
                                                        <i class="fas fa-times me-1"></i> Tolak
                                                    </button>
                                                @endif
                                            </div>
                                            @if (!empty($rq->catatan_verifikasi))
                                                <div style="color: var(--text-muted); margin-top: 2px;">Catatan:
                                                    {{ $rq->catatan_verifikasi }}</div>
                                            @endif
                                        </div>
                                        <div style="border-top: 1px dashed var(--border-color); padding-top: 6px;">
                                            <span class="badge {{ $verifFotoBadge }}" style="padding: 2px 7px;">
                                                <i class="fas fa-image me-1"></i> Foto:
                                                {{ \App\Models\KartuPelajarRequest::FOTO_USULAN_STATUS[$verifFoto] ?? $verifFoto }}
                                            </span>
                                            @if (!empty($rq->foto_usulan_url))
                                                <div style="display: flex; gap: 4px; align-items: center; margin-top: 4px; flex-wrap: wrap;">
                                                    <a href="{{ $rq->foto_usulan_url }}" target="_blank" rel="noopener"
                                                        class="btn btn-outline btn-sm" style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem);"
                                                        title="Lihat foto usulan">
                                                        <i class="fas fa-image me-1"></i> Foto Usulan
                                                    </a>
                                                    @if ($verifFoto === 'menunggu')
                                                        <button type="button" class="btn btn-primary btn-sm js-kp-verif-foto"
                                                            data-url="{{ route('dashboard.kartu-pelajar.verifikasi-foto', $rq->id) }}"
                                                            data-keputusan="disetujui"
                                                            style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem);"
                                                            title="Setujui foto usulan sebagai foto resmi">
                                                            <i class="fas fa-check me-1"></i> Setujui
                                                        </button>
                                                        <button type="button" class="btn btn-outline btn-sm js-kp-verif-foto"
                                                            data-url="{{ route('dashboard.kartu-pelajar.verifikasi-foto', $rq->id) }}"
                                                            data-keputusan="ditolak"
                                                            style="padding: 3px 8px; font-size: var(--text-xs, 0.75rem); border-color: var(--danger, #ef4444); color: var(--danger, #ef4444);"
                                                            title="Tolak foto usulan">
                                                            <i class="fas fa-times me-1"></i> Tolak
                                                        </button>
                                                    @endif
                                                </div>
                                            @endif
                                            @if (!empty($rq->foto_usulan_catatan))
                                                <div style="color: var(--text-muted); margin-top: 2px;">Catatan:
                                                    {{ $rq->foto_usulan_catatan }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px;" data-label="Status">
                                    <span class="badge {{ $rqColor }}"
                                        style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">{{ \App\Models\KartuPelajarRequest::STATUS[$rq->status] ?? $rq->status }}</span>
                                    @if ($rq->selesai_at)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                            {{ \Carbon\Carbon::parse($rq->selesai_at)->translatedFormat('d M Y H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px; text-align: center;" data-label="Aksi">
                                    <div class="table-actions"
                                        style="display: flex; gap: 4px; justify-content: center; align-items: center;">
                                        {{-- Tombol Tap RFID untuk Selesaikan & Registrasi --}}
                                        <button type="button" class="btn-icon" style="color: var(--success, #059669);"
                                            title="Pilih Siswa &amp; Tap Kartu RFID Selesai Cetak"
                                            onclick="openModalScanRfidSelesai('{{ $rq->nisn }}', '{{ addslashes($rq->nama) }}', '{{ $rq->id }}', '{{ $rq->peserta_didik_id }}')">
                                            <i class="fas fa-satellite-dish"></i>
                                        </button>

                                        {{-- Tombol Pratinjau / Cetak Kartu Digital --}}
                                        @if (!empty($rq->nisn))
                                            <button type="button" class="btn-icon" style="color: var(--accent, #0284c7);"
                                                title="Pratinjau / Cetak Kartu Pelajar Digital"
                                                onclick="openKartuPelajarModal('{{ $rq->nisn }}')">
                                                <i class="fas fa-address-card"></i>
                                            </button>
                                        @endif

                                        <form action="{{ route('dashboard.kartu-pelajar.update-request', $rq->id) }}"
                                            method="POST" class="form-update-request-status"
                                            style="margin: 0; display: inline-flex;">
                                            @csrf
                                            <select name="status" class="form-control select-request-status"
                                                data-current="{{ $rq->status }}" title="Ubah Status Request"
                                                style="width: 105px; height: 30px; padding: 2px 6px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-sm, 6px); font-weight: 600;">
                                                @foreach (\App\Models\KartuPelajarRequest::STATUS as $stKey => $stLabel)
                                                    <option value="{{ $stKey }}"
                                                        {{ $rq->status === $stKey ? 'selected' : '' }}>
                                                        {{ $stLabel }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </form>
                                        <form action="{{ route('dashboard.kartu-pelajar.destroy-request', $rq->id) }}"
                                            method="POST" class="delete-request-form form-destroy-request"
                                            style="margin: 0; display: inline-flex;">
                                            @csrf
                                            <button type="submit" class="btn-icon" style="color: var(--danger, #ef4444);"
                                                title="Hapus Request"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9"
                                    style="padding: 35px; text-align: center; color: var(--text-muted);">
                                    <i class="fas fa-paper-plane mb-2"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4; display: block;"></i>
                                    Belum ada request cetak kartu.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if (!empty($requestList) && $requestList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $requestList])
                </div>
            @endif
        </div>
