@extends('layouts.dashboard')

@section('title', 'Presensi & Jurnal Ekskul — ' . $ekskul->nama_ekskul . ' — SAE')
@section('dash_title', 'Presensi & Jurnal Ekstrakurikuler')

@section('content')
    {{-- 1. Header Banner --}}
    <div class="dash-banner dash-banner--tight">
        <div class="dash-banner-head">
            <a href="{{ route('dashboard.ekskul.index') }}" class="dash-banner-icon dash-banner-icon--primary"
                title="Kembali ke daftar ekstrakurikuler" style="text-decoration: none;">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div>
                <h2 class="dash-banner-title">Presensi &amp; Jurnal — {{ $ekskul->nama_ekskul }}</h2>
                <p class="dash-banner-desc">
                    {{ $ekskul->jenis }}
                    @if ($ekskul->pembina_nama)
                        &bull; Pembina: <strong>{{ $ekskul->pembina_nama }}</strong>
                    @endif
                </p>
            </div>
        </div>
        <div class="dash-banner-actions">
            @if ($canCreate)
                <button type="button" class="btn btn-primary btn-icon-square" id="btnOpenPresensiModal"
                    title="Tambah Pertemuan" aria-label="Tambah Pertemuan">
                    <i class="fas fa-plus"></i>
                </button>
            @endif
        </div>
    </div>

    {{-- 2. Stat Grid --}}
    <div class="dash-stat-grid dash-stat-grid--dense mb-20">
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-primary"><i class="fas fa-user-graduate"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['anggota']) }}</div>
                <div class="dash-stat-label">Anggota</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-accent"><i class="fas fa-calendar-check"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['pertemuan']) }}</div>
                <div class="dash-stat-label">Pertemuan</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-success"><i class="fas fa-user-check"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['hadir']) }}</div>
                <div class="dash-stat-label">Total Hadir</div>
            </div>
        </div>
        <div class="dash-stat-card">
            <div class="dash-stat-icon icon-danger"><i class="fas fa-user-xmark"></i></div>
            <div class="dash-stat-info">
                <div class="dash-stat-value">{{ number_format($stats['alpa']) }}</div>
                <div class="dash-stat-label">Total Alpa</div>
            </div>
        </div>
    </div>

    @if ($anggota->isEmpty())
        <div class="card" style="padding: 30px 20px; text-align: center;">
            <div style="font-size: var(--text-3xl, 1.875rem); opacity: 0.4; margin-bottom: 8px;"><i
                    class="fas fa-users-slash"></i></div>
            <div style="font-weight: 700; color: var(--text-color); margin-bottom: 4px;">Belum Ada Anggota</div>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0 0 14px;">
                Tambahkan anggota terlebih dahulu pada menu Ekstrakurikuler sebelum mencatat presensi.
            </p>
            <a href="{{ route('dashboard.ekskul.index') }}" class="btn btn-primary">
                <i class="fas fa-users me-1"></i> Kelola Anggota
            </a>
        </div>
    @else
        {{-- 3. Datatable Pertemuan --}}
        <div class="card datatable-card-wrapper" id="tableDataContainer"
            data-presensi-store="{{ route('dashboard.ekskul.presensi.store', $ekskul->id) }}"
            data-presensi-base="{{ url('/dashboard/master-data/ekskul/' . $ekskul->id . '/presensi') }}">
            <div class="datatable-toolbar">
                <div class="table-toolbar-row">
                    <div class="table-toolbar-col">
                        <div class="toolbar-entries">
                            <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                            <select id="perPageSelect" name="perPage" class="per-page-select" style="height: 38px;">
                                @foreach ([10, 15, 25, 50, 100] as $n)
                                    <option value="{{ $n }}" {{ $perPage == $n ? 'selected' : '' }}>
                                        {{ $n }}</option>
                                @endforeach
                            </select>
                            <span>entri</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 14px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 48px; text-align: center;">
                                No</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; min-width: 150px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 90px;">
                                Pertemuan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; min-width: 130px;">
                                Jam</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; min-width: 190px;">
                                Kehadiran</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; min-width: 220px;">
                                Jurnal / Materi</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right; width: 150px;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pertemuan as $index => $p)
                            @php
                                $r = $rekap[$p->id] ?? collect();
                                $rowNum = ($pertemuan->currentPage() - 1) * $pertemuan->perPage() + $index + 1;
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 14px; text-align: center; color: var(--text-muted); font-weight: 700;"
                                    data-label="No">{{ $rowNum }}</td>
                                <td style="padding: 12px 18px; font-weight: 700; color: var(--text-color);"
                                    data-label="Tanggal">
                                    {{ $p->tanggal ? $p->tanggal->format('d/m/Y') : '-' }}
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Pertemuan">
                                    <span class="badge badge-outline" style="padding: 3px 10px;">#{{ $p->pertemuan_ke ?? $rowNum }}</span>
                                </td>
                                <td style="padding: 12px 16px; text-align: center; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);"
                                    data-label="Jam">
                                    {{ $p->jam_mulai ? substr($p->jam_mulai, 0, 5) : '—' }}
                                    &ndash;
                                    {{ $p->jam_selesai ? substr($p->jam_selesai, 0, 5) : '—' }}
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Kehadiran">
                                    <span class="badge badge-success" style="padding: 3px 8px; margin: 1px;">H {{ $r['H'] ?? 0 }}</span>
                                    <span class="badge badge-primary" style="padding: 3px 8px; margin: 1px;">I {{ $r['I'] ?? 0 }}</span>
                                    <span class="badge" style="padding: 3px 8px; margin: 1px; background: rgba(139,92,246,0.15); color: var(--purple, #8b5cf6);">S {{ $r['S'] ?? 0 }}</span>
                                    <span class="badge badge-danger" style="padding: 3px 8px; margin: 1px;">A {{ $r['A'] ?? 0 }}</span>
                                </td>
                                <td style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); color: var(--text-color);"
                                    data-label="Jurnal">
                                    {{ \Illuminate\Support\Str::limit($p->materi, 70) }}
                                </td>
                                <td style="padding: 12px 18px; text-align: right;" data-label="Aksi">
                                    <div class="table-actions">
                                        <button type="button" class="btn-icon btn-detail-presensi" data-id="{{ $p->id }}"
                                            title="Lihat Rincian" aria-label="Lihat Rincian">
                                            <i class="fas fa-eye text-primary"></i>
                                        </button>
                                        @if ($canUpdate)
                                            <button type="button" class="btn-icon btn-edit-presensi" data-id="{{ $p->id }}"
                                                title="Ubah" aria-label="Ubah">
                                                <i class="fas fa-pen-to-square text-primary"></i>
                                            </button>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" class="btn-icon danger btn-delete-presensi"
                                                data-id="{{ $p->id }}" data-label="{{ $p->tanggal?->format('d/m/Y') }}"
                                                title="Hapus" aria-label="Hapus">
                                                <i class="fas fa-trash-can"></i>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 30px; text-align: center; color: var(--text-muted);">
                                    <div style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5; margin-bottom: 8px;"><i
                                            class="fas fa-clipboard-list"></i></div>
                                    Belum ada pertemuan. Tekan tombol <strong>+</strong> untuk mencatat presensi &amp; jurnal.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($pertemuan->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $pertemuan])
                </div>
            @endif
        </div>
    @endif

    {{-- 4. Modal Presensi & Jurnal --}}
    <div id="modalPresensiEkskul" class="modal-backdrop">
        <div class="card" style="max-width: 820px; width: 95%;">
            <div class="modal-head">
                <h3 id="presensiModalTitle" class="modal-title">
                    <i class="fas fa-clipboard-check text-primary"></i> Presensi &amp; Jurnal Pertemuan
                </h3>
                <button type="button" class="modal-close" data-close-modal="modalPresensiEkskul" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="formPresensiEkskul" style="overflow-y: auto;">
                @csrf
                <input type="hidden" id="presensiId">

                <div style="display: grid; grid-template-columns: 1fr 0.7fr 0.7fr 0.7fr; gap: var(--space-6, 12px);">
                    <div class="form-group">
                        <label class="form-label">Tanggal <span class="req">*</span></label>
                        <input type="date" id="presensiTanggal" name="tanggal" class="form-control" required
                            value="{{ date('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Pertemuan Ke</label>
                        <input type="number" id="presensiKe" name="pertemuan_ke" class="form-control" min="1"
                            max="200" value="{{ $nextPertemuan }}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam Mulai</label>
                        <input type="time" id="presensiJamMulai" name="jam_mulai" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Jam Selesai</label>
                        <input type="time" id="presensiJamSelesai" name="jam_selesai" class="form-control">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-clipboard-user text-primary me-1"></i> Presensi Anggota
                    </label>
                    <div style="overflow-x: auto; max-height: 38vh; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px);">
                        <table class="table" style="width: 100%; border-collapse: collapse; margin-bottom: 0; font-size: var(--text-sm, 0.8125rem);">
                            <thead>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <th style="padding: 8px 12px; font-weight: 700; color: var(--text-muted); width: 40px; text-align: center;">No</th>
                                    <th style="padding: 8px 12px; font-weight: 700; color: var(--text-muted);">Nama Anggota</th>
                                    <th style="padding: 8px 12px; font-weight: 700; color: var(--text-muted); width: 130px; text-align: center;">Status</th>
                                    <th style="padding: 8px 12px; font-weight: 700; color: var(--text-muted); min-width: 160px;">Keterangan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($anggota as $i => $a)
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 8px 12px; text-align: center; color: var(--text-muted);">{{ $i + 1 }}</td>
                                        <td style="padding: 8px 12px;">
                                            <div style="font-weight: 600; color: var(--text-color);">{{ $a->nama }}</div>
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                                NISN: {{ $a->nisn ?: '-' }}@if ($a->nama_rombel) &bull; {{ $a->nama_rombel }}@endif
                                            </div>
                                        </td>
                                        <td style="padding: 8px 12px; text-align: center;">
                                            <select name="presensi[{{ $a->peserta_didik_id }}]" class="form-control presensi-status-select"
                                                data-pd="{{ $a->peserta_didik_id }}" style="height: 34px;">
                                                <option value="H">Hadir</option>
                                                <option value="I">Izin</option>
                                                <option value="S">Sakit</option>
                                                <option value="A">Alpa</option>
                                            </select>
                                        </td>
                                        <td style="padding: 8px 12px;">
                                            <input type="text" name="keterangan[{{ $a->peserta_didik_id }}]"
                                                class="form-control presensi-ket-input" data-pd="{{ $a->peserta_didik_id }}"
                                                placeholder="Opsional..." style="height: 34px;">
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">
                        <i class="fas fa-book-open-reader text-primary me-1"></i> Jurnal — Materi / Kegiatan <span class="req">*</span>
                    </label>
                    <input type="text" id="presensiMateri" name="materi" class="form-control" required
                        placeholder="Contoh: Latihan dasar baris-berbaris, teknik PBB...">
                </div>

                <div class="form-group">
                    <label class="form-label">Uraian Aktivitas</label>
                    <textarea id="presensiUraian" name="uraian" class="form-control" rows="2"
                        placeholder="Uraian kegiatan, capaian, refleksi..."></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label">Catatan / Kendala</label>
                    <textarea id="presensiCatatan" name="catatan" class="form-control" rows="2"
                        placeholder="Opsional..."></textarea>
                </div>

                <div class="modal-foot">
                    <button type="button" class="btn btn-outline" data-close-modal="modalPresensiEkskul">Batal</button>
                    <button type="submit" id="btnSavePresensi" class="btn btn-primary">
                        <i class="fas fa-check"></i> Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- 5. Modal Detail --}}
    <div id="modalDetailPresensi" class="modal-backdrop">
        <div class="card" style="max-width: 720px; width: 95%;">
            <div class="modal-head">
                <h3 class="modal-title"><i class="fas fa-clipboard-list text-primary"></i> Rincian Pertemuan</h3>
                <button type="button" class="modal-close" data-close-modal="modalDetailPresensi" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="detailPresensiBody" style="overflow-y: auto; font-size: var(--text-base, 0.875rem);"></div>
            <div class="modal-foot">
                <button type="button" class="btn btn-outline" data-close-modal="modalDetailPresensi">Tutup</button>
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="{{ asset('js/ekskul-presensi.js') }}?v={{ file_exists(public_path('js/ekskul-presensi.js')) ? filemtime(public_path('js/ekskul-presensi.js')) : time() }}"></script>
    @endpush
@endsection
