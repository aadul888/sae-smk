        <!-- TAB: Request Cetak Kartu Pelajar -->
        <div
            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
            <div>
                <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Antrean Request</h3>
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                    Permintaan cetak baru atau penggantian kartu.
                </div>
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
                <button type="button" class="btn btn-outline" onclick="openModalScanRfidSelesai()"
                    style="width: 38px; height: 38px; padding: 0; border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; justify-content: center; border-color: var(--success, #059669); color: var(--success, #059669); background: var(--card-bg);"
                    title="Tap RFID Selesai Cetak" aria-label="Tap RFID Selesai Cetak">
                    <i class="fas fa-satellite-dish"></i>
                </button>
                <button type="button" class="btn btn-primary" onclick="openTambahRequest()"
                    style="width: 38px; height: 38px; padding: 0; border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; justify-content: center;"
                    title="Tambah Request" aria-label="Tambah Request">
                    <i class="fas fa-plus-circle"></i>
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
                        <button type="button" class="btn btn-outline" onclick="executeCetakSelectedRequests()"
                            style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm, 6px); border-color: var(--accent, #0284c7); color: var(--accent, #0284c7); background: #ffffff;"
                            title="Cetak Antrean Terpilih" aria-label="Cetak Antrean Terpilih">
                            <i class="fas fa-print"></i>
                        </button>
                        <button type="button" class="btn btn-outline"
                            onclick="executeBulkRequestAction('set_diproses')"
                            style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm, 6px); border-color: var(--primary-hover, #2563eb); color: var(--primary-hover, #2563eb);"
                            title="Set Diproses" aria-label="Set Diproses">
                            <i class="fas fa-gears"></i>
                        </button>
                        <button type="button" class="btn btn-primary"
                            onclick="executeBulkRequestAction('set_selesai')"
                            style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm, 6px); background: var(--success, #10b981); border-color: var(--success, #10b981);"
                            title="Set Selesai (Cetak)" aria-label="Set Selesai (Cetak)">
                            <i class="fas fa-circle-check"></i>
                        </button>
                        <button type="button" class="btn btn-outline"
                            onclick="executeBulkRequestAction('set_ditolak')"
                            style="width: 32px; height: 32px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm, 6px); border-color: var(--danger, #ef4444); color: var(--danger, #ef4444);"
                            title="Tolak" aria-label="Tolak">
                            <i class="fas fa-ban"></i>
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
                <table class="table table-pd kp-req-table"
                    style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                            <th style="width: 42px; text-align: center; padding-left: 10px; padding-right: 10px;">
                                <input type="checkbox" id="checkAllRequests"
                                    title="Pilih Semua Antrean di Halaman Ini">
                            </th>
                            <th style="width: 48px; text-align: center;">No</th>
                            <th class="sortable-th {{ $sort === 'nama' ? 'sorted' : '' }}" data-sort="nama">
                                Peserta Didik
                                <span class="sort-icon">{!! $sort === 'nama' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'nama_rombel' ? 'sorted' : '' }}"
                                data-sort="nama_rombel">
                                Rombel / Kelas
                                <span class="sort-icon">{!! $sort === 'nama_rombel' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ in_array($sort, ['created_at', 'tanggal']) ? 'sorted' : '' }}"
                                data-sort="created_at">
                                Tanggal Request
                                <span class="sort-icon">{!! in_array($sort, ['created_at', 'tanggal']) ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'jenis_request' ? 'sorted' : '' }}"
                                data-sort="jenis_request">
                                Jenis &amp; Alasan
                                <span class="sort-icon">{!! $sort === 'jenis_request' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th class="sortable-th {{ $sort === 'status_pembayaran' ? 'sorted' : '' }}"
                                data-sort="status_pembayaran">
                                Pembayaran
                                <span class="sort-icon">{!! $sort === 'status_pembayaran' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th>Verifikasi Portal</th>
                            <th class="sortable-th {{ $sort === 'status' ? 'sorted' : '' }}" data-sort="status">
                                Status Request
                                <span class="sort-icon">{!! $sort === 'status' ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                            <th style="text-align: center; width: 165px;">Aksi</th>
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
                            <tr>
                                <td style="text-align: center; padding: 14px 10px;" data-label="Pilih">
                                    <input type="checkbox" class="check-request-row" value="{{ $rq->id }}">
                                </td>
                                <td style="text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);"
                                    data-label="No">
                                    {{ $requestList->firstItem() + $ri }}</td>
                                <td data-label="Peserta Didik">
                                    <div class="kp-req-person">
                                        <img src="{{ $rq->foto_url ?: asset('img/logo-dark.png') }}"
                                            alt="{{ $rq->nama }}" class="kp-req-avatar"
                                            onerror="this.src='/img/logo-dark.png'">
                                        <div class="kp-req-person-info">
                                            <div class="kp-req-name copyable" data-copy="{{ $rq->nama }}"
                                                data-label="Nama" title="Klik untuk menyalin nama">{{ $rq->nama }}</div>
                                            <div class="kp-req-ids">
                                                <span class="kp-req-id">
                                                    <span class="kp-req-id-key">NISN</span>
                                                    @if (!empty($rq->nisn))
                                                        <span class="kp-req-id-val copyable"
                                                            data-copy="{{ $rq->nisn }}" data-label="NISN"
                                                            title="Klik untuk menyalin NISN">{{ $rq->nisn }}</span>
                                                    @else
                                                        <span class="kp-req-id-val">-</span>
                                                    @endif
                                                </span>
                                                <span class="kp-req-id">
                                                    <span class="kp-req-id-key">NIPD</span>
                                                    @if (!empty($rq->nipd))
                                                        <span class="kp-req-id-val copyable"
                                                            data-copy="{{ $rq->nipd }}" data-label="NIPD"
                                                            title="Klik untuk menyalin NIPD">{{ $rq->nipd }}</span>
                                                    @else
                                                        <span class="kp-req-id-val">-</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Kelas">
                                    @if (!empty($rq->nama_rombel))
                                        <span class="badge badge-info copyable kp-req-rombel"
                                            data-copy="{{ $rq->nama_rombel }}" data-label="Rombel"
                                            title="Klik untuk menyalin rombel">{{ $rq->nama_rombel }}</span>
                                    @else
                                        <span class="badge badge-neutral">-</span>
                                    @endif
                                </td>
                                <td data-label="Tanggal">
                                    <div class="kp-req-stack">
                                        <span class="kp-req-date">
                                            {{ \Carbon\Carbon::parse($rq->created_at)->translatedFormat('d M Y H:i') }}
                                        </span>
                                        <span class="kp-req-muted">oleh {{ $rq->diminta_oleh ?: 'Admin' }}</span>
                                    </div>
                                </td>
                                <td data-label="Jenis">
                                    <div class="kp-req-stack">
                                        <span class="badge badge-primary"
                                            style="font-size: var(--text-xs, 0.75rem); padding: 2px 8px;">
                                            {{ \App\Models\KartuPelajarRequest::JENIS[$rq->jenis_request] ?? $rq->jenis_request }}
                                        </span>
                                        @if ($rq->alasan)
                                            <span class="kp-req-muted">{{ $rq->alasan }}</span>
                                        @endif
                                        @if ($rq->catatan_admin)
                                            <span class="kp-req-note"><i class="fas fa-comment-dots"></i><span>{{ $rq->catatan_admin }}</span></span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="Pembayaran">
                                    <div class="kp-req-stack">
                                        <span class="badge badge-accent" style="font-size: var(--text-xs, 0.75rem); padding: 2px 8px;">
                                            {{ \App\Models\KartuPelajarRequest::METODE_PEMBAYARAN[$rq->metode_pembayaran_aktif] ?? strtoupper($rq->metode_pembayaran_aktif ?: 'Belum diisi') }}
                                        </span>
                                        <span class="kp-req-muted">
                                            <i class="fas {{ $rq->status_pembayaran_aktif === 'lunas' ? 'fa-circle-check' : 'fa-hourglass-half' }} me-1"></i>
                                            {{ $rq->status_pembayaran_aktif === 'lunas' ? 'Lunas' : 'Belum Bayar' }}
                                        </span>
                                    </div>
                                </td>
                                @php
                                    $verifPay = $rq->status_verifikasi_pembayaran ?? 'belum_upload';
                                    $verifPayBadge =
                                        [
                                            'belum_upload' => 'badge-neutral',
                                            'menunggu' => 'badge-warning',
                                            'disetujui' => 'badge-success',
                                            'ditolak' => 'badge-danger',
                                        ][$verifPay] ?? 'badge-outline';
                                    $verifFoto = $rq->foto_usulan_status ?? 'tidak_ada';
                                    $verifFotoBadge =
                                        [
                                            'tidak_ada' => 'badge-neutral',
                                            'menunggu' => 'badge-warning',
                                            'disetujui' => 'badge-success',
                                            'ditolak' => 'badge-danger',
                                        ][$verifFoto] ?? 'badge-outline';
                                @endphp
                                <td data-label="Verifikasi Portal">
                                    <div class="kp-req-verif">
                                        <div class="kp-req-verif-block">
                                            <div class="kp-req-verif-head">
                                                <span class="badge {{ $verifPayBadge }}">
                                                    <i class="fas fa-receipt me-1"></i>
                                                    {{ \App\Models\KartuPelajarPembayaran::STATUS_VERIFIKASI[$verifPay] ?? $verifPay }}
                                                </span>
                                            </div>
                                            @if (!empty($rq->metode_detail))
                                                <div class="kp-req-muted copyable"
                                                    data-copy="{{ $rq->metode_detail }}"
                                                    data-label="Detail Pembayaran"
                                                    title="Klik untuk menyalin detail pembayaran">
                                                    {{ $rq->metode_detail }}
                                                </div>
                                            @endif
                                            @if (!empty($rq->bukti_pembayaran_url))
                                                <div class="kp-req-verif-actions">
                                                    <button type="button"
                                                        class="btn btn-outline btn-sm js-kp-open-bukti-review"
                                                        data-bukti-url="{{ $rq->bukti_pembayaran_url }}"
                                                        data-url="{{ route('dashboard.kartu-pelajar.verifikasi-pembayaran', $rq->peserta_didik_id) }}"
                                                        data-nisn="{{ $rq->nisn }}"
                                                        data-nama="{{ $rq->nama }}"
                                                        data-status="{{ $verifPay }}"
                                                        data-status-label="{{ \App\Models\KartuPelajarPembayaran::STATUS_VERIFIKASI[$verifPay] ?? $verifPay }}"
                                                        data-catatan="{{ $rq->catatan_verifikasi }}"
                                                        data-metode="{{ \App\Models\KartuPelajarRequest::METODE_PEMBAYARAN[$rq->metode_pembayaran_aktif] ?? strtoupper($rq->metode_pembayaran_aktif ?: 'Belum diisi') }}"
                                                        data-metode-detail="{{ $rq->metode_detail }}"
                                                        style="width: 30px; height: 30px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-sm, 6px);"
                                                        title="Review Bukti" aria-label="Review Bukti">
                                                        <i class="fas fa-paperclip"></i>
                                                    </button>
                                                </div>
                                            @endif
                                            @if (!empty($rq->catatan_verifikasi))
                                                <div class="kp-req-muted">Catatan: {{ $rq->catatan_verifikasi }}</div>
                                            @endif
                                        </div>
                                        <div class="kp-req-verif-block">
                                            <div class="kp-req-verif-head">
                                                <span class="badge {{ $verifFotoBadge }}">
                                                    <i class="fas fa-image me-1"></i> Foto:
                                                    {{ \App\Models\KartuPelajarRequest::FOTO_USULAN_STATUS[$verifFoto] ?? $verifFoto }}
                                                </span>
                                            </div>
                                            @if (!empty($rq->foto_usulan_url))
                                                <div class="kp-req-verif-actions">
                                                    <button type="button"
                                                        class="btn btn-outline btn-sm js-kp-open-foto-review"
                                                        data-foto-url="{{ $rq->foto_usulan_url }}"
                                                        data-url="{{ route('dashboard.kartu-pelajar.verifikasi-foto', $rq->id) }}"
                                                        data-nisn="{{ $rq->nisn }}"
                                                        data-nama="{{ $rq->nama }}"
                                                        data-status="{{ $verifFoto }}"
                                                        data-status-label="{{ \App\Models\KartuPelajarRequest::FOTO_USULAN_STATUS[$verifFoto] ?? $verifFoto }}"
                                                        data-catatan="{{ $rq->foto_usulan_catatan }}"
                                                        title="Review foto usulan di modal">
                                                        <i class="fas fa-image me-1"></i> Review Foto
                                                    </button>
                                                </div>
                                            @endif
                                            @if (!empty($rq->foto_usulan_catatan))
                                                <div class="kp-req-muted">Catatan: {{ $rq->foto_usulan_catatan }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Status">
                                    <div class="kp-req-stack">
                                        <span class="badge {{ $rqColor }}"
                                            style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">{{ \App\Models\KartuPelajarRequest::STATUS[$rq->status] ?? $rq->status }}</span>
                                        @if ($rq->selesai_at)
                                            <span class="kp-req-muted">
                                                <i class="fas fa-flag-checkered me-1"></i>
                                                {{ \Carbon\Carbon::parse($rq->selesai_at)->translatedFormat('d M Y H:i') }}
                                            </span>
                                        @endif
                                    </div>
                                </td>
                                <td style="text-align: center;" data-label="Aksi">
                                    <div class="kp-req-actions">
                                        <div class="table-actions kp-req-action-icons">
                                            {{-- Tombol Tap RFID untuk Selesaikan & Registrasi --}}
                                            <button type="button" class="btn-icon" style="color: var(--success, #059669);"
                                                title="Pilih Siswa &amp; Tap Kartu RFID Selesai Cetak"
                                                onclick="openModalScanRfidSelesai('{{ $rq->nisn }}', '{{ addslashes($rq->nama) }}', '{{ $rq->id }}', '{{ $rq->peserta_didik_id }}')">
                                                <i class="fas fa-satellite-dish"></i>
                                            </button>

                                            {{-- Tombol Pratinjau / Cetak Kartu Digital --}}
                                            @if (!empty($rq->nisn))
                                                <button type="button" class="btn-icon"
                                                    style="color: var(--accent, #0284c7);"
                                                    title="Pratinjau / Cetak Kartu Pelajar Digital"
                                                    onclick="openKartuPelajarModal('{{ $rq->nisn }}')">
                                                    <i class="fas fa-address-card"></i>
                                                </button>
                                            @endif

                                            <form action="{{ route('dashboard.kartu-pelajar.destroy-request', $rq->id) }}"
                                                method="POST" class="delete-request-form form-destroy-request"
                                                style="margin: 0; display: inline-flex;">
                                                @csrf
                                                <button type="submit" class="btn-icon"
                                                    style="color: var(--danger, #ef4444);" title="Hapus Request"><i
                                                        class="fas fa-trash-alt"></i></button>
                                            </form>
                                        </div>
                                        <div class="kp-req-action-status">
                                            <form action="{{ route('dashboard.kartu-pelajar.update-request', $rq->id) }}"
                                                method="POST" class="form-update-request-status"
                                                style="margin: 0; display: flex;">
                                                @csrf
                                                <select name="status"
                                                    class="form-control select-request-status kp-req-action-select"
                                                    data-current="{{ $rq->status }}" title="Ubah Status Request">
                                                    @foreach (\App\Models\KartuPelajarRequest::STATUS as $stKey => $stLabel)
                                                        <option value="{{ $stKey }}"
                                                            {{ $rq->status === $stKey ? 'selected' : '' }}>
                                                            {{ $stLabel }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10"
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
