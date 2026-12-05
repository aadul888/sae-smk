@extends('layouts.dashboard')

@section('title', 'Ekstrakurikuler — SAE (Sistem Aplikasi Edukasi)')
@section('dash_title', 'Ekstrakurikuler')

@section('content')
    {{-- 1. Header Banner --}}
    <div class="dash-banner dash-banner--tight">
        <div class="dash-banner-head">
            <div class="dash-banner-icon dash-banner-icon--primary">
                <i class="fas fa-futbol"></i>
            </div>
            <div>
                <h2 class="dash-banner-title">Ekstrakurikuler</h2>
                <p class="dash-banner-desc">
                    {{ $isAdmin
                        ? 'Daftar seluruh ekstrakurikuler yang diinput pembina. Admin dapat menambah data dan pembina luar sekolah secara manual.'
                        : 'Kelola ekstrakurikuler yang Anda bina beserta anggotanya.' }}
                </p>
            </div>
        </div>
        <div class="dash-banner-actions">
            @if ($canCreate)
                <button type="button" class="btn btn-primary btn-icon-square" id="btnOpenCreateModal"
                    title="Tambah Ekstrakurikuler Baru" aria-label="Tambah Ekstrakurikuler Baru">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. Stat Grid --}}
    <div class="dash-stat-grid dash-stat-grid--dense mb-20">
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-primary"><i class="fas fa-futbol"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['total']) }}</div>
                <div class="dash-stat-label">Total Ekskul</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-success"><i class="fas fa-circle-check"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['aktif']) }}</div>
                <div class="dash-stat-label">Ekskul Aktif</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-warning"><i class="fas fa-user-tie"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['pembina']) }}</div>
                <div class="dash-stat-label">Pembina</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-accent"><i class="fas fa-user-graduate"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['anggota']) }}</div>
                <div class="dash-stat-label">Total Anggota</div>
            </div>
        </div>
    </div>

    {{-- 3. Tab Navigasi (di bawah stat grid) --}}
    <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
        <div class="periode-nav-desktop">
            @if ($canRombel)
                <a href="{{ route('dashboard.rombel.reguler') }}" class="periode-nav-tab">
                    <i class="fas fa-users-rectangle"></i> Kelas (Reguler)
                </a>
                <a href="{{ route('dashboard.rombel.matpel') }}" class="periode-nav-tab">
                    <i class="fas fa-book-open"></i> Matpel Pilihan
                </a>
            @endif
            <a href="{{ route('dashboard.ekskul.index') }}" class="periode-nav-tab active">
                <i class="fas fa-futbol"></i> Ekstrakurikuler
            </a>
        </div>
        <div class="periode-nav-mobile">
            <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                <label><i class="fas fa-filter text-primary me-1"></i> Pilih Kategori:</label>
                <select class="periode-mobile-select form-select"
                    onchange="if(this.value) window.location.href=this.value;">
                    @if ($canRombel)
                        <option value="{{ route('dashboard.rombel.reguler') }}">Kelas (Reguler)</option>
                        <option value="{{ route('dashboard.rombel.matpel') }}">Matpel Pilihan</option>
                    @endif
                    <option value="{{ route('dashboard.ekskul.index') }}" selected>Ekstrakurikuler</option>
                </select>
            </div>
        </div>
    </div>

    {{-- 4. Datatable --}}
    <div class="card datatable-card-wrapper" id="tableDataContainer"
        data-ekskul-store="{{ route('dashboard.ekskul.store') }}"
        data-ekskul-base="{{ url('/dashboard/master-data/ekskul') }}">
        <div class="datatable-toolbar">
            <div style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                    <div class="toolbar-entries">
                        <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                        <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                            @foreach ([10, 15, 25, 50, 100] as $n)
                                <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>{{ $n }}</option>
                            @endforeach
                        </select>
                        <span>entri</span>
                    </div>

                    <select id="filterJenis" name="jenis" class="toolbar-filter-select" style="height: 38px; min-width: 180px;">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisList as $j)
                            <option value="{{ $j }}" {{ $jenis === $j ? 'selected' : '' }}>{{ $j }}</option>
                        @endforeach
                    </select>

                    @if ($q || $jenis)
                        <a href="{{ route('dashboard.ekskul.index') }}" class="btn btn-outline btn-reset-filter"
                            style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px);"
                            title="Reset filter" data-live-reset>
                            <i class="fas fa-undo"></i>
                        </a>
                    @endif
                </div>

                <div class="live-search-wrap" style="height: 38px;">
                    <i class="fas fa-search search-icon"></i>
                    <input type="text" id="liveSearch" name="q" placeholder="Cari ekskul / pembina / SK..."
                        value="{{ $q }}" autocomplete="off">
                    <button type="button" id="clearSearch" class="clear-search {{ $q ? 'visible' : '' }}"
                        title="Hapus pencarian"><i class="fas fa-times"></i></button>
                </div>
            </div>
        </div>

        <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
            <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        @php
                            $cols = [
                                ['nama_ekskul', 'Nama Ekskul'],
                                ['jenis', 'Jenis'],
                                ['pembina_nama', 'Pembina'],
                                ['jam_per_minggu', 'Jam / Mg'],
                                ['is_active', 'Status'],
                            ];
                        @endphp
                        @foreach ($cols as [$key, $label])
                            <th class="sortable-th {{ $sort === $key ? 'sorted' : '' }}"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; {{ in_array($key, ['jam_per_minggu', 'is_active'], true) ? 'text-align: center;' : '' }}"
                                data-sort="{{ $key }}">
                                {{ $label }}
                                <span class="sort-icon">{!! $sort === $key ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                            </th>
                        @endforeach
                        <th style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                            Prasarana
                        </th>
                        <th style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                            Anggota
                        </th>
                        <th style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">
                            Aksi
                        </th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($list as $item)
                        @php
                            $ruang = $item->prasarana_ruang_id ? ($ruangNames[$item->prasarana_ruang_id]->nama_ruang ?? null) : null;
                        @endphp
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 14px 18px; font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                data-label="Ekskul">
                                {{ $item->nama_ekskul }}
                                @if ($item->nomor_sk)
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                        SK: {{ $item->nomor_sk }}{{ $item->tanggal_sk ? ' • ' . $item->tanggal_sk->format('d/m/Y') : '' }}
                                    </div>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem);" data-label="Jenis">
                                <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">{{ $item->jenis }}</span>
                            </td>
                            <td style="padding: 14px 18px; font-size: var(--text-base, 0.875rem);" data-label="Pembina">
                                @if ($item->pembina_nama)
                                    <div style="display: flex; align-items: center; gap: 6px;">
                                        <i class="fas fa-user-tie" style="color: var(--primary); opacity: 0.7;"></i>
                                        <span>{{ $item->pembina_nama }}</span>
                                    </div>
                                @else
                                    <span style="color: var(--text-muted);">-</span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; text-align: center; font-weight: 700; font-size: var(--text-base, 0.875rem);"
                                data-label="Jam/Minggu">{{ $item->jam_per_minggu ?? '-' }}</td>
                            <td style="padding: 14px 18px; text-align: center;" data-label="Status">
                                @if ($item->is_active)
                                    <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 10px;">Aktif</span>
                                @else
                                    <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 10px;">Nonaktif</span>
                                @endif
                            </td>
                            <td style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);" data-label="Prasarana">
                                {{ $ruang ?: '-' }}
                            </td>
                            <td style="padding: 14px 18px; text-align: center; font-weight: 700; font-size: var(--text-base, 0.875rem);" data-label="Anggota">
                                <span class="badge" style="background: rgba(var(--rgb-success, 16,185,129), 0.12); color: var(--success, #10b981); font-size: var(--text-sm, 0.8125rem); padding: 3px 10px;">
                                    <i class="fas fa-user-graduate me-1"></i>{{ number_format($item->anggota_count) }}
                                </span>
                            </td>
                            <td style="padding: 14px 18px; text-align: right;" data-label="Aksi">
                                <div class="table-actions">
                                    <a href="{{ route('dashboard.ekskul.presensi.index', $item->id) }}" class="btn-icon"
                                        title="Presensi &amp; Jurnal" aria-label="Presensi &amp; Jurnal">
                                        <i class="fas fa-clipboard-check text-primary"></i>
                                    </a>
                                    <button type="button" class="btn-icon btn-kelola-anggota"
                                        data-id="{{ $item->id }}" data-nama="{{ $item->nama_ekskul }}"
                                        title="Kelola Anggota" aria-label="Kelola Anggota">
                                        <i class="fas fa-users"></i>
                                    </button>
                                    @if ($canUpdate)
                                        <button type="button" class="btn-icon btn-edit-ekskul"
                                            data-id="{{ $item->id }}"
                                            data-nama="{{ $item->nama_ekskul }}"
                                            data-jenis="{{ $item->jenis }}"
                                            data-pembina-user="{{ $item->pembina_user_id }}"
                                            data-pembina-nama="{{ $item->pembina_nama }}"
                                            data-ruang="{{ $item->prasarana_ruang_id }}"
                                            data-sk="{{ $item->nomor_sk }}"
                                            data-tanggal="{{ $item->tanggal_sk ? $item->tanggal_sk->format('Y-m-d') : '' }}"
                                            data-jam="{{ $item->jam_per_minggu }}"
                                            data-keterangan="{{ $item->keterangan }}"
                                            data-active="{{ $item->is_active ? '1' : '0' }}"
                                            title="Ubah" aria-label="Ubah">
                                            <i class="fas fa-pen-to-square text-primary"></i>
                                        </button>
                                    @endif
                                    @if ($canDelete)
                                        <button type="button" class="btn-icon danger btn-delete-ekskul"
                                            data-id="{{ $item->id }}" data-nama="{{ $item->nama_ekskul }}"
                                            title="Hapus" aria-label="Hapus">
                                            <i class="fas fa-trash-can"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-folder-open mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                <div>Belum ada data ekstrakurikuler.</div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($list->hasPages())
            <div class="datatable-footer">
                @include('partials.datatable-pagination', ['paginator' => $list])
            </div>
        @endif
    </div>

    {{-- 5. Modal Form Ekskul --}}
    <div id="modalFormEkskul" class="modal-backdrop">
        <div class="card modal-card-sm">
            <div class="modal-head">
                <h3 id="ekskulModalTitle" class="modal-title">
                    <i class="fas fa-plus-circle text-primary"></i> Tambah Ekstrakurikuler
                </h3>
                <button type="button" class="modal-close" data-close-modal="modalFormEkskul" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formEkskul" style="overflow-y: auto;">
                @csrf
                <input type="hidden" id="ekskulId" name="id">

                <div class="form-group">
                    <label class="form-label">Nama Ekskul <span class="req">*</span></label>
                    <input type="text" id="ekskulNama" name="nama_ekskul" class="form-control" required
                        placeholder="Contoh: Pramuka, Futsal, Rohis...">
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-6, 12px);">
                    <div class="form-group">
                        <label class="form-label">Jenis Ekskul <span class="req">*</span></label>
                        <select id="ekskulJenis" name="jenis" class="form-control" required>
                            <option value="">Pilih jenis...</option>
                            @foreach ($jenisList as $j)
                                <option value="{{ $j }}">{{ $j }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Prasarana / Ruang</label>
                        <select id="ekskulRuang" name="prasarana_ruang_id" class="form-control">
                            <option value="">- Tidak dipilih -</option>
                            @foreach ($ruangList as $r)
                                <option value="{{ $r->id }}">{{ $r->nama_ruang }}{{ $r->gedung ? ' (' . $r->gedung . ')' : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Pembina <span class="req">*</span></label>
                    @if ($isAdmin)
                        <input type="text" id="ekskulPembinaSearch" name="pembina_nama" class="form-control"
                            autocomplete="off"
                            placeholder="Ketik nama pengguna ber-tugas Pembina Ekskul, atau isi nama manual (pembina luar sekolah)..."
                            data-people-search="{{ route('dashboard.ekskul.search-pembina') }}"
                            data-people-target="#ekskulPembinaUserId">
                        <input type="hidden" id="ekskulPembinaUserId" name="pembina_user_id">
                        <small style="color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">
                            Pilih dari hasil pencarian agar tertaut ke akun pengguna, atau ketik bebas untuk pembina luar sekolah.
                        </small>
                    @else
                        <input type="text" class="form-control" value="{{ $selfName }}" readonly disabled>
                    @endif
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: var(--space-6, 12px);">
                    <div class="form-group">
                        <label class="form-label">Nomor SK</label>
                        <input type="text" id="ekskulNomorSk" name="nomor_sk" class="form-control" placeholder="Opsional">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Tanggal SK</label>
                        <input type="date" id="ekskulTanggalSk" name="tanggal_sk" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam / Minggu</label>
                        <input type="number" id="ekskulJam" name="jam_per_minggu" class="form-control" min="0" max="200"
                            placeholder="0">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Keterangan</label>
                    <textarea id="ekskulKeterangan" name="keterangan" class="form-control" rows="2"
                        placeholder="Opsional..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                        <input type="checkbox" id="ekskulAktif" name="is_active" value="1" checked> Aktif
                    </label>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-close-modal="modalFormEkskul">Batal</button>
                    <button type="submit" id="btnSaveEkskul" class="btn btn-primary">
                        <i class="fas fa-check"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 6. Modal Kelola Anggota --}}
    <div id="modalAnggotaEkskul" class="modal-backdrop">
        <div class="card" style="max-width: 760px;">
            <div class="modal-head">
                <h3 class="modal-title">
                    <i class="fas fa-users text-primary"></i> Anggota: <span id="anggotaEkskulNama">-</span>
                </h3>
                <button type="button" class="modal-close" data-close-modal="modalAnggotaEkskul" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            @if ($canUpdate)
                <form id="formAnggotaEkskul" style="margin-bottom: 14px;">
                    @csrf
                    <input type="hidden" id="anggotaEkskulId">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Tambah Anggota (ketik nama / NISN / NIPD peserta didik)</label>
                        <input type="search" id="ekskulAnggotaSearch" autocomplete="off"
                            placeholder="Ketik minimal 2 huruf..."
                            data-people-search="{{ route('dashboard.people.search') }}"
                            data-people-kind="siswa"
                            data-people-multiple-target="#ekskulAnggotaSelected"
                            data-people-multiple-name="peserta_didik_id[]">
                        <div id="ekskulAnggotaSelected" class="people-autocomplete-selected-list"></div>
                    </div>
                    <div style="text-align: right; margin-top: 10px;">
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);">
                            <i class="fas fa-user-plus"></i> Tambah ke Daftar
                        </button>
                    </div>
                </form>
            @endif

            <div id="anggotaEkskulTableWrap" style="overflow-x: auto; max-height: 45vh;">
                <table class="table" style="width: 100%; border-collapse: collapse; margin-bottom: 0; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted); width: 40px; text-align: center;">No</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Nama</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">NISN / NIPD</th>
                            <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted);">Kelas</th>
                            @if ($canUpdate)
                                <th style="padding: 10px 14px; font-weight: 700; color: var(--text-muted); text-align: right;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody id="anggotaEkskulTableBody">
                        <tr>
                            <td colspan="5" style="padding: 24px; text-align: center; color: var(--text-muted);">
                                <i class="fas fa-spinner fa-spin me-2"></i> Memuat...
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div style="display: flex; justify-content: flex-end; margin-top: 14px; padding-top: 12px; border-top: 1px solid var(--border-color);">
                <button type="button" class="btn btn-outline" data-close-modal="modalAnggotaEkskul"
                    style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);">Tutup</button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/ekskul.js') }}?v={{ file_exists(public_path('js/ekskul.js')) ? filemtime(public_path('js/ekskul.js')) : time() }}"></script>
    @endpush
@endsection
