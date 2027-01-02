@extends('layouts.dashboard')

@section('title', 'Pengajuan Pembuatan Surat - SAE')
@section('dash_title', 'Pengajuan Pembuatan Surat')

@section('content')
    <div class="dash-content-inner">
        <div class="dash-banner">
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    {{ $canManage ? 'Verifikasi Pengajuan Pembuatan Surat' : 'Pengajuan Pembuatan Surat' }}
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    {{ $canManage ? 'Setujui atau tolak permintaan pembuatan surat dari guru/tendik. Penerbitan surat tetap dilakukan di menu Surat Keluar.' : 'Ajukan permintaan pembuatan surat ke administrasi persuratan dan pantau statusnya.' }}
                </p>
            </div>
        </div>

        @include('dashboard.persuratan.partials.tab-nav')

        {{-- Nomor surat masuk & keluar terakhir --}}
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div class="card" style="padding: 14px 18px; border-radius: var(--radius-lg, 12px); display: flex; align-items: center; gap: 12px;">
                <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(59,130,246,0.15); color: var(--primary, #3b82f6); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                    <i class="fas fa-inbox"></i>
                </div>
                <div style="min-width: 0;">
                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                        No. Surat Masuk Terakhir
                    </div>
                    <div style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--primary-hover, #2563eb); font-family: monospace; overflow-wrap: anywhere;">
                        {{ $stats['no_surat_masuk_terakhir'] ?? '-' }}
                    </div>
                </div>
            </div>
            <div class="card" style="padding: 14px 18px; border-radius: var(--radius-lg, 12px); display: flex; align-items: center; gap: 12px;">
                <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(16,185,129,0.15); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); flex-shrink: 0;">
                    <i class="fas fa-paper-plane"></i>
                </div>
                <div style="min-width: 0;">
                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                        No. Surat Keluar Terakhir
                    </div>
                    <div style="font-size: var(--text-md, 1rem); font-weight: 800; color: var(--success, #10b981); font-family: monospace; overflow-wrap: anywhere;">
                        {{ $stats['no_surat_keluar_terakhir'] ?? '-' }}
                    </div>
                </div>
            </div>
        </div>

        <div class="dash-stat-grid" style="margin-bottom: 20px; gap: 14px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(99,102,241,0.15); color: var(--primary);"><i class="fas fa-file-lines"></i></div>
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
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.15); color: var(--success, #10b981);"><i class="fas fa-check"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['disetujui'] }}</div>
                    <div class="dash-stat-label">Disetujui</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(239,68,68,0.15); color: #ef4444;"><i class="fas fa-xmark"></i></div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ $stats['ditolak'] }}</div>
                    <div class="dash-stat-label">Ditolak</div>
                </div>
            </div>
        </div>

        @if ($canSubmit)
            <div class="card" style="padding: 18px; border-radius: var(--radius-xl, 16px); margin-bottom: 20px;">
                <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0 0 12px 0;">
                    <i class="fas fa-file-circle-plus text-primary"></i> Buat Pengajuan Surat
                </h3>
                <form method="POST" action="{{ route('dashboard.persuratan.pengajuan.store') }}">
                    @csrf
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Jenis Surat <span style="color: var(--danger, #ef4444);">*</span></label>
                            <select name="jenis_surat" class="form-control" required>
                                <option value="">— Pilih jenis surat —</option>
                                @foreach (['Surat Keterangan', 'Surat Undangan', 'Surat Tugas', 'Surat Rekomendasi', 'Surat Pengantar', 'Lainnya'] as $jenis)
                                    <option value="{{ $jenis }}" {{ old('jenis_surat') === $jenis ? 'selected' : '' }}>{{ $jenis }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Tanggal Dibutuhkan</label>
                            <input type="date" name="tanggal_dibutuhkan" class="form-control" value="{{ old('tanggal_dibutuhkan') }}">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Perihal <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="perihal" class="form-control" required maxlength="200" value="{{ old('perihal') }}" placeholder="Contoh: Surat Keterangan Aktif Mengajar">
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Keterangan / Isi yang Diminta <span style="color: var(--danger, #ef4444);">*</span></label>
                            <textarea name="keterangan" class="form-control" rows="3" required maxlength="2000" placeholder="Jelaskan keperluan, tujuan surat, dan data pendukung">{{ old('keterangan') }}</textarea>
                        </div>
                    </div>
                    <div style="display: flex; justify-content: flex-end; margin-top: 12px;">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Kirim Pengajuan</button>
                    </div>
                </form>
            </div>
        @endif

        <div class="card" style="padding: 16px; border-radius: var(--radius-xl, 16px);">
            <form method="GET" action="{{ route('dashboard.persuratan.pengajuan.index') }}"
                style="display: flex; gap: 10px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 14px;">
                <div style="min-width: 180px;">
                    <label style="display:block;font-size:var(--text-xs,0.75rem);color:var(--text-muted);margin-bottom:4px;">Status</label>
                    <select name="status" class="toolbar-filter-select">
                        <option value="">Semua Status</option>
                        @foreach (['diajukan' => 'Diajukan', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'] as $val => $lbl)
                            <option value="{{ $val }}" {{ $status === $val ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-primary" style="height: 38px;">Filter</button>
            </form>

            <div style="overflow-x: auto;">
                <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 8px 10px;">Nomor / Tanggal</th>
                            @if ($canManage)
                                <th style="padding: 8px 10px;">Pengaju</th>
                            @endif
                            <th style="padding: 8px 10px;">Surat</th>
                            <th style="padding: 8px 10px;">Kebutuhan</th>
                            <th style="padding: 8px 10px;">Status</th>
                            @if ($canManage)
                                <th style="padding: 8px 10px; text-align: center;">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $row)
                            @php
                                $badge = match ($row->status) {
                                    'disetujui' => 'badge-success',
                                    'ditolak' => 'badge-danger',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 700; color: var(--text-color);">{{ $row->nomor_pengajuan ?: 'PSR-' . $row->id }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}</div>
                                </td>
                                @if ($canManage)
                                    <td style="padding: 8px 10px;">
                                        <div style="font-weight: 600; color: var(--text-color);">{{ $row->pengaju_nama }}</div>
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ ucfirst($row->pengaju_role ?: '-') }}</div>
                                    </td>
                                @endif
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 600; color: var(--text-color);">{{ $row->jenis_surat }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ $row->perihal }}</div>
                                </td>
                                <td style="padding: 8px 10px; max-width: 320px;">
                                    <div style="color: var(--text-color);">{{ \Illuminate\Support\Str::limit($row->keterangan, 140) }}</div>
                                    @if ($row->tanggal_dibutuhkan)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Dibutuhkan: {{ \Carbon\Carbon::parse($row->tanggal_dibutuhkan)->format('d/m/Y') }}</div>
                                    @endif
                                    @if ($row->catatan_persuratan)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Catatan Persuratan: {{ $row->catatan_persuratan }}</div>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px;">
                                    <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                                </td>
                                @if ($canManage)
                                    <td style="padding: 8px 10px; text-align: center; min-width: 170px;">
                                        @if ($row->status === 'diajukan')
                                            <form method="POST" action="{{ route('dashboard.persuratan.pengajuan.setujui', $row->id) }}" style="display: inline;">
                                                @csrf
                                                <button type="submit" class="btn btn-outline" style="width: 34px; height: 34px; padding: 0;" title="Setujui" aria-label="Setujui">
                                                    <i class="fas fa-check text-success"></i>
                                                </button>
                                            </form>
                                            <details style="display: inline-block; vertical-align: middle;">
                                                <summary class="btn btn-outline" style="width: 34px; height: 34px; padding: 0; list-style: none; display: inline-flex; align-items: center; justify-content: center;" title="Tolak" aria-label="Tolak">
                                                    <i class="fas fa-xmark text-danger"></i>
                                                </summary>
                                                <form method="POST" action="{{ route('dashboard.persuratan.pengajuan.tolak', $row->id) }}" style="margin-top: 6px;">
                                                    @csrf
                                                    <textarea name="catatan_persuratan" class="form-control" rows="2" maxlength="2000" placeholder="Alasan penolakan (opsional)"></textarea>
                                                    <button type="submit" class="btn btn-primary" style="margin-top: 4px; padding: 4px 10px; font-size: var(--text-xs, 0.75rem);">Tolak</button>
                                                </form>
                                            </details>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $canManage ? 6 : 4 }}" style="padding: 24px; text-align: center; color: var(--text-muted);">Belum ada pengajuan pembuatan surat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 12px;">{{ $list->links() }}</div>
        </div>
    </div>
@endsection
