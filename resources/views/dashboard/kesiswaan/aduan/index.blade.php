@extends('layouts.dashboard')

@section('title', 'Kelola Aduan Bullying - SAE')
@section('dash_title', 'Aduan Bullying Kesiswaan & BK')

@section('content')
    <div class="dash-content-inner">
        <div class="dash-banner">
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    Aduan Bullying Kesiswaan &amp; BP/BK
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    Kelola laporan perundungan dari siswa, guru, dan tenaga kependidikan.
                </p>
            </div>
        </div>

        <div class="dash-stat-grid" style="margin-bottom: 20px; gap: 14px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);"><i class="fas fa-inbox"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['total'] }}</div>
                    <div class="dash-stat-label">Total Aduan</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(239,68,68,0.15); color: #dc2626;"><i class="fas fa-bell"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['baru'] }}</div>
                    <div class="dash-stat-label">Aduan Baru</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);"><i class="fas fa-hourglass-half"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['ditangani'] }}</div>
                    <div class="dash-stat-label">Ditangani</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);"><i class="fas fa-circle-check"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['selesai'] }}</div>
                    <div class="dash-stat-label">Selesai</div>
                </div>
            </div>
        </div>

        <div class="card" style="padding: 16px; border-radius: var(--radius-xl, 16px);">
            <form method="GET" action="{{ route('dashboard.kesiswaan.aduan.index') }}"
                style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 14px;">
                <div style="min-width: 160px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Status</label>
                    <select name="status" class="toolbar-filter-select">
                        <option value="">Semua Status</option>
                        @foreach (['baru' => 'Baru', 'ditangani' => 'Ditangani', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="min-width: 180px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Jenis</label>
                    <select name="jenis" class="toolbar-filter-select">
                        <option value="">Semua Jenis</option>
                        @foreach ($jenisList as $val => $lbl)
                            <option value="{{ $val }}" {{ $jenis === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Cari</label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Kode, korban, terlapor, kronologi...">
                </div>
                <button type="submit" class="btn btn-primary" style="height: 38px;">Filter</button>
            </form>

            <div class="table-responsive-stack" style="overflow-x: auto;">
                <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 8px 10px;">Kode / Pelapor</th>
                            <th style="padding: 8px 10px;">Jenis &amp; Kejadian</th>
                            <th style="padding: 8px 10px;">Korban / Terlapor</th>
                            <th style="padding: 8px 10px;">Kronologi &amp; Bukti</th>
                            <th style="padding: 8px 10px;">Status</th>
                            <th style="padding: 8px 10px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $row)
                            @php
                                $badge = match ($row->status) {
                                    'ditangani' => 'badge-info',
                                    'selesai' => 'badge-success',
                                    'ditolak' => 'badge-danger',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 700; color: var(--text-color);">{{ $row->kode ?: 'ADU-' . $row->id }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                        {{ $row->anonim ? 'Anonim' : $row->pelapor_nama }}
                                        ({{ ucfirst(str_replace('_', ' ', $row->pelapor_role ?: '-')) }})
                                    </div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}</div>
                                </td>
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 600; color: var(--text-color);">{{ $jenisList[$row->jenis] ?? $row->jenis }}</div>
                                    @if ($row->kategori)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ $row->kategori }}</div>
                                    @endif
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                        {{ $row->tanggal_kejadian ? \Carbon\Carbon::parse($row->tanggal_kejadian)->format('d/m/Y') : '-' }}
                                        {{ $row->lokasi ? '· ' . $row->lokasi : '' }}
                                    </div>
                                </td>
                                <td style="padding: 8px 10px;">
                                    <div>Korban: {{ $row->korban_nama ?: '-' }} {{ $row->korban_kelas ? '(' . $row->korban_kelas . ')' : '' }}</div>
                                    <div style="color: var(--text-muted);">Terlapor: {{ $row->terlapor_nama ?: '-' }} {{ $row->terlapor_kelas ? '(' . $row->terlapor_kelas . ')' : '' }}</div>
                                </td>
                                <td style="padding: 8px 10px; max-width: 340px;">
                                    <div style="color: var(--text-color); white-space: pre-line;">{{ \Illuminate\Support\Str::limit($row->kronologi, 200) }}</div>
                                    @if ($row->bukti_path)
                                        <a href="{{ asset('storage/' . ltrim($row->bukti_path, '/')) }}" target="_blank" rel="noopener"
                                            style="font-size: var(--text-xs, 0.75rem);">Lihat bukti</a>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px;">
                                    <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                                    @if ($row->penanganan_catatan)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">{{ $row->penanganan_catatan }}</div>
                                    @endif
                                    @if ($row->tindak_lanjut)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-color); margin-top: 4px;">Tindak lanjut: {{ $row->tindak_lanjut }}</div>
                                    @endif
                                    @if ($row->ditangani_oleh)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">Oleh: {{ $row->ditangani_oleh }}</div>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px; text-align: center;">
                                    <button type="button" class="btn btn-primary" data-open-modal="modalTindakLanjutAduan"
                                        data-action="{{ route('dashboard.kesiswaan.aduan.update', $row->id) }}"
                                        data-status="{{ $row->status }}"
                                        data-catatan="{{ $row->penanganan_catatan }}"
                                        data-tindak="{{ $row->tindak_lanjut }}"
                                        style="width: 34px; height: 34px; padding: 0;" title="Tindak Lanjut" aria-label="Tindak Lanjut">
                                        <i class="fas fa-pen-to-square"></i>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 24px; text-align: center; color: var(--text-muted);">Belum ada aduan masuk.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 12px;">{{ $list->links() }}</div>
        </div>
    </div>

    <div id="modalTindakLanjutAduan" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 560px; padding: 22px; border-radius: var(--radius-lg, 12px);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Tindak Lanjut Aduan</h3>
                <button type="button" data-close-modal="modalTindakLanjutAduan" style="background: none; border: none; font-size: 1.4rem; color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>
            <form method="POST" id="formTindakLanjutAduan" action="#">
                @csrf
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Status Penanganan <span style="color: var(--danger, #ef4444);">*</span></label>
                    <select name="status" id="aduanStatusInput" class="form-control" required>
                        <option value="baru">Baru</option>
                        <option value="ditangani">Ditangani</option>
                        <option value="selesai">Selesai</option>
                        <option value="ditolak">Ditolak</option>
                    </select>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Catatan Penanganan</label>
                    <textarea name="penanganan_catatan" id="aduanCatatanInput" class="form-control" rows="3" maxlength="5000"></textarea>
                </div>
                <div style="margin-bottom: 12px;">
                    <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Tindak Lanjut</label>
                    <textarea name="tindak_lanjut" id="aduanTindakInput" class="form-control" rows="3" maxlength="5000" placeholder="Contoh: mediasi, panggilan orang tua, pembinaan, rujukan BK"></textarea>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline" data-close-modal="modalTindakLanjutAduan">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-floppy-disk me-1"></i> Simpan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/kesiswaan-aduan.js') }}?v={{ file_exists(public_path('js/kesiswaan-aduan.js')) ? filemtime(public_path('js/kesiswaan-aduan.js')) : time() }}"></script>
@endpush
