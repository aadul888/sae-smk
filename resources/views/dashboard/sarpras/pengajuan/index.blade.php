@extends('layouts.dashboard')

@section('title', 'Pengajuan Barang - Sarpras SAE')
@section('dash_title', 'Pengajuan Barang Sarpras')

@section('content')
    <div class="dash-content-inner">
        <div class="dash-banner">
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    {{ $canManage ? 'Pengajuan Barang & BAST' : 'Pengajuan Barang ke Sarpras' }}
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    {{ $canManage ? 'Verifikasi pengajuan guru/TU, serah terima barang, dan cetak BAST lokal.' : 'Ajukan kebutuhan barang/sarana ke Sarpras dan pantau status persetujuannya.' }}
                </p>
            </div>
            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                @if ($canCreate)
                    <button type="button" class="btn btn-primary" data-open-modal="modalPengajuanSarpras"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Buat Pengajuan Barang" aria-label="Buat Pengajuan Barang">
                        <i class="fas fa-plus"></i>
                    </button>
                @endif
            </div>
        </div>

        <div class="dash-stat-grid" style="margin-bottom: 20px; gap: 14px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);"><i class="fas fa-clipboard-list"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['total'] }}</div>
                    <div class="dash-stat-label">Total Pengajuan</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.15); color: var(--warning, #f59e0b);"><i class="fas fa-clock"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['diajukan'] }}</div>
                    <div class="dash-stat-label">Menunggu Verifikasi</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(59,130,246,0.15); color: #2563eb;"><i class="fas fa-check"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['disetujui'] }}</div>
                    <div class="dash-stat-label">Disetujui</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);"><i class="fas fa-file-signature"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['diserahkan'] }}</div>
                    <div class="dash-stat-label">Diserahkan (BAST)</div>
                </div>
            </div>
        </div>

        <div class="card" style="padding: 16px; border-radius: var(--radius-xl, 16px);">
            <form method="GET" action="{{ route('dashboard.sarpras.pengajuan.index') }}"
                style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 14px;">
                <div style="min-width: 180px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Status</label>
                    <select name="status" class="toolbar-filter-select">
                        <option value="">Semua Status</option>
                        @foreach (['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'diserahkan' => 'Diserahkan'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="flex: 1; min-width: 200px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Cari</label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control" placeholder="Nomor, barang, pengaju, unit...">
                </div>
                <button type="submit" class="btn btn-primary" style="height: 38px;">Filter</button>
            </form>

            <div class="table-responsive-stack" style="overflow-x: auto;">
                <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 8px 10px;">Nomor / Tanggal</th>
                            <th style="padding: 8px 10px;">Pengaju</th>
                            <th style="padding: 8px 10px;">Barang</th>
                            <th style="padding: 8px 10px;">Kebutuhan</th>
                            <th style="padding: 8px 10px;">Status</th>
                            <th style="padding: 8px 10px; text-align: center;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $row)
                            @php
                                $badge = match ($row->status) {
                                    'disetujui' => 'badge-info',
                                    'ditolak' => 'badge-danger',
                                    'diserahkan' => 'badge-success',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 700; color: var(--text-color);">{{ $row->nomor_pengajuan ?: 'PGJ-' . $row->id }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}</div>
                                </td>
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 600; color: var(--text-color);">{{ $row->pengaju_nama }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ $row->bagian_unit ?: ucfirst($row->pengaju_role ?: '-') }}</div>
                                </td>
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 600; color: var(--text-color);">{{ $row->nama_barang }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                        {{ rtrim(rtrim(number_format((float) $row->jumlah, 2, ',', '.'), '0'), ',') }} {{ $row->satuan }}
                                        @if ($row->spesifikasi) · {{ \Illuminate\Support\Str::limit($row->spesifikasi, 60) }} @endif
                                    </div>
                                </td>
                                <td style="padding: 8px 10px; max-width: 280px;">
                                    <div style="color: var(--text-color);">{{ \Illuminate\Support\Str::limit($row->alasan, 120) }}</div>
                                    @if ($row->tanggal_dibutuhkan)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Dibutuhkan: {{ \Carbon\Carbon::parse($row->tanggal_dibutuhkan)->format('d/m/Y') }}</div>
                                    @endif
                                    @if ($row->catatan_sarpras)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Catatan Sarpras: {{ $row->catatan_sarpras }}</div>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px;">
                                    <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                                    @if ($row->nomor_bast)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">BAST: {{ $row->nomor_bast }}</div>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px; text-align: center; white-space: nowrap;">
                                    @if ($canManage && $row->status === 'diajukan')
                                        <button type="button" class="btn btn-outline" data-open-modal="modalCatatanSarpras"
                                            data-action="{{ route('dashboard.sarpras.pengajuan.setujui', $row->id) }}"
                                            data-mode="setujui" data-title="Setujui Pengajuan"
                                            style="width: 34px; height: 34px; padding: 0;" title="Setujui" aria-label="Setujui">
                                            <i class="fas fa-check text-success"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline" data-open-modal="modalCatatanSarpras"
                                            data-action="{{ route('dashboard.sarpras.pengajuan.tolak', $row->id) }}"
                                            data-mode="tolak" data-title="Tolak Pengajuan"
                                            style="width: 34px; height: 34px; padding: 0;" title="Tolak" aria-label="Tolak">
                                            <i class="fas fa-xmark text-danger"></i>
                                        </button>
                                    @endif
                                    @if ($canManage && $row->status === 'disetujui')
                                        <button type="button" class="btn btn-primary" data-open-modal="modalBastSarpras"
                                            data-action="{{ route('dashboard.sarpras.pengajuan.serahkan', $row->id) }}"
                                            data-penerima="{{ $row->pengaju_nama }}"
                                            style="width: 34px; height: 34px; padding: 0;" title="Serah Terima & BAST" aria-label="Serah Terima & BAST">
                                            <i class="fas fa-file-signature"></i>
                                        </button>
                                    @endif
                                    @if ($row->status === 'diserahkan' && $row->nomor_bast)
                                        <a href="{{ route('dashboard.sarpras.pengajuan.bast', $row->id) }}" target="_blank"
                                            class="btn btn-outline" style="width: 34px; height: 34px; padding: 0; display: inline-flex; align-items: center; justify-content: center;"
                                            title="Cetak BAST" aria-label="Cetak BAST">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" style="padding: 24px; text-align: center; color: var(--text-muted);">Belum ada pengajuan barang.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 12px;">{{ $list->links() }}</div>
        </div>
    </div>

    @if ($canCreate)
        {{-- Modal Pengajuan Barang --}}
        <div id="modalPengajuanSarpras" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="width: 100%; max-width: 620px; max-height: 92vh; overflow-y: auto; padding: 22px; border-radius: var(--radius-lg, 12px);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Buat Pengajuan Barang</h3>
                    <button type="button" data-close-modal="modalPengajuanSarpras" style="background: none; border: none; font-size: 1.4rem; color: var(--text-muted); cursor: pointer;">&times;</button>
                </div>
                <form method="POST" action="{{ route('dashboard.sarpras.pengajuan.store') }}">
                    @csrf
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nama Barang <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="nama_barang" class="form-control" required maxlength="200" placeholder="Contoh: Kertas HVS A4 80 gsm">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Bagian / Unit</label>
                            <input type="text" name="bagian_unit" class="form-control" maxlength="150" placeholder="Contoh: TU / Guru Produktif TKJ">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Jumlah <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="number" name="jumlah" class="form-control" required min="0.01" step="0.01" value="1">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Satuan <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="satuan" class="form-control" required maxlength="50" value="unit" placeholder="rim / unit / buah">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Tanggal Dibutuhkan</label>
                            <input type="date" name="tanggal_dibutuhkan" class="form-control">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Spesifikasi</label>
                            <textarea name="spesifikasi" class="form-control" rows="2" maxlength="2000" placeholder="Merek/tipe/ukuran bila ada"></textarea>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Alasan / Kebutuhan <span style="color: var(--danger, #ef4444);">*</span></label>
                            <textarea name="alasan" class="form-control" rows="3" required maxlength="2000" placeholder="Jelaskan keperluan dan urgensinya"></textarea>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                        <button type="button" class="btn btn-outline" data-close-modal="modalPengajuanSarpras">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($canManage)
        {{-- Modal Setujui / Tolak --}}
        <div id="modalCatatanSarpras" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="width: 100%; max-width: 520px; padding: 22px; border-radius: var(--radius-lg, 12px);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 id="catatanSarprasTitle" style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Verifikasi Pengajuan</h3>
                    <button type="button" data-close-modal="modalCatatanSarpras" style="background: none; border: none; font-size: 1.4rem; color: var(--text-muted); cursor: pointer;">&times;</button>
                </div>
                <form method="POST" id="formCatatanSarpras" action="#">
                    @csrf
                    <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Catatan Sarpras</label>
                    <textarea name="catatan_sarpras" id="catatanSarprasInput" class="form-control" rows="3" maxlength="2000"></textarea>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                        <button type="button" class="btn btn-outline" data-close-modal="modalCatatanSarpras">Batal</button>
                        <button type="submit" class="btn btn-primary" id="catatanSarprasSubmit">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal Serah Terima / BAST --}}
        <div id="modalBastSarpras" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="width: 100%; max-width: 620px; max-height: 92vh; overflow-y: auto; padding: 22px; border-radius: var(--radius-lg, 12px);">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                    <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Serah Terima Barang (BAST)</h3>
                    <button type="button" data-close-modal="modalBastSarpras" style="background: none; border: none; font-size: 1.4rem; color: var(--text-muted); cursor: pointer;">&times;</button>
                </div>
                <form method="POST" id="formBastSarpras" action="#">
                    @csrf
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nomor BAST <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="nomor_bast" class="form-control" required maxlength="100" placeholder="BAST/001/SARPRAS/2026">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Tanggal BAST <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="date" name="tanggal_bast" class="form-control" required value="{{ now()->toDateString() }}">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nama Pejabat Penyerah <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="pejabat_penyerah_nama" class="form-control" required maxlength="200">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">NIP Pejabat Penyerah</label>
                            <input type="text" name="pejabat_penyerah_nip" class="form-control" maxlength="50">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nama Penerima <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="penerima_nama" id="bastPenerimaNama" class="form-control" required maxlength="200">
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">NIP Penerima</label>
                            <input type="text" name="penerima_nip" class="form-control" maxlength="50">
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                        <button type="button" class="btn btn-outline" data-close-modal="modalBastSarpras">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="fas fa-file-signature me-1"></i> Simpan & Terbitkan BAST</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script src="{{ asset('js/sarpras-pengajuan.js') }}?v={{ file_exists(public_path('js/sarpras-pengajuan.js')) ? filemtime(public_path('js/sarpras-pengajuan.js')) : time() }}"></script>
@endpush
