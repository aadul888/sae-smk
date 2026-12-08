@extends('layouts.dashboard')

@section('title', 'Wali Kelas — Kartu Pelajar — SAE')
@section('dash_title', 'Wali Kelas — Kartu Pelajar')

@section('content')
    <!-- Header Banner -->
    <div class="dash-banner">
        <div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin-bottom: 4px;">
                <i class="fas fa-address-card text-primary me-2"></i> Kartu Pelajar Kelas Binaan
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0;">
                @if ($hasRombel && $activeRombel)
                    Kelas Binaan: <strong style="color: var(--text-color);">{{ $activeRombel->nama }}</strong>
                    &bull; Wali Kelas: <strong style="color: var(--primary);">{{ $waliNama }}</strong>
                    &bull; Status pembayaran, pengajuan cetak, hasil cetak, dan garansi kartu peserta didik.
                @else
                    Status pembayaran, pengajuan cetak, hasil cetak, dan garansi kartu peserta didik kelas binaan.
                @endif
            </p>
        </div>
        <div class="dash-banner-actions" style="display: flex; gap: 10px; align-items: center;">
            @if ($isAdmin && $rombelList->isNotEmpty())
                <div style="display: flex; align-items: center; gap: 8px;">
                    <label for="adminRombelSelect"
                        style="font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-muted); margin: 0; white-space: nowrap;">
                        <i class="fas fa-filter me-1"></i> Pilih Rombel:
                    </label>
                    <select id="adminRombelSelect" class="form-control"
                        style="font-size: var(--text-base, 0.875rem); padding: 6px 12px; border-radius: var(--radius-md, 8px); border: 1px solid var(--border-color); background: var(--bg-card); color: var(--text-color); min-width: 170px;">
                        @foreach ($rombelList as $r)
                            <option value="{{ $r->rombongan_belajar_id }}"
                                {{ $activeRombel?->rombongan_belajar_id === $r->rombongan_belajar_id ? 'selected' : '' }}>
                                {{ $r->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    @if (!$hasRombel)
        <div class="card" style="padding: 40px 20px; text-align: center; margin-top: 20px;">
            <div
                style="width: 70px; height: 70px; border-radius: 50%; background: rgba(245, 158, 11, 0.15); color: var(--warning, #f59e0b); display: inline-flex; align-items: center; justify-content: center; font-size: var(--text-3xl, 1.875rem); margin-bottom: 16px;">
                <i class="fas fa-triangle-exclamation"></i>
            </div>
            <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 700; color: var(--text-color); margin-bottom: 8px;">
                Belum Ada Rombel Binaan Terdaftar</h3>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); max-width: 540px; margin: 0 auto;">
                Akun Anda belum terikat dengan rombongan belajar aktif sebagai Wali Kelas pada data Dapodik sekolah.
            </p>
        </div>
    @else
        <!-- Kartu Ringkasan -->
        <div class="dash-stat-grid"
            style="grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 20px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
                    <i class="fas fa-users"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--primary);">
                        {{ number_format($stats['total'], 0, ',', '.') }}
                    </div>
                    <div class="dash-stat-label">Total Peserta Didik</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                    <i class="fas fa-print"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--success, #10b981);">
                        {{ number_format($stats['sudah_cetak'], 0, ',', '.') }}<span
                            style="font-size: var(--text-base, 0.875rem); color: var(--text-muted); font-weight: 700;"> /
                            {{ number_format($stats['belum_cetak'], 0, ',', '.') }}</span>
                    </div>
                    <div class="dash-stat-label">Berhasil Cetak / Belum</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent);">
                    <i class="fas fa-money-bill-wave"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--accent);">
                        {{ number_format($stats['lunas'], 0, ',', '.') }}<span
                            style="font-size: var(--text-base, 0.875rem); color: var(--text-muted); font-weight: 700;"> /
                            {{ number_format($stats['belum_bayar'], 0, ',', '.') }}</span>
                    </div>
                    <div class="dash-stat-label">Lunas / Belum Bayar</div>
                </div>
            </div>

            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--warning, #f59e0b);">
                        {{ number_format($stats['klaim'], 0, ',', '.') }}
                    </div>
                    <div class="dash-stat-label">Klaim Garansi</div>
                </div>
            </div>
        </div>

        <!-- Tabel Kartu Pelajar -->
        <div class="card datatable-card-wrapper">
            <div style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                            <th style="padding: 12px 10px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 46px;">No</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Peserta Didik</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Status</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Request Cetak</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Berhasil Cetak</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Status Pembayaran</th>
                            <th style="padding: 12px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Garansi Kartu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $idx => $s)
                            @php
                                $isLunas = $s->status_pembayaran === 'lunas';
                                $isCetak = $s->status_cetak === 'sudah_cetak';
                                $req = $s->request;

                                // Status keseluruhan (ringkas satu kolom).
                                if ($isCetak) {
                                    $statusTxt = 'Sudah Cetak';
                                    $statusColor = 'var(--success, #10b981)';
                                    $statusBg = 'rgba(16,185,129,0.12)';
                                } elseif ($req && in_array($req->status, ['menunggu', 'diproses'], true)) {
                                    $statusTxt = $req->status === 'diproses' ? 'Diproses' : 'Menunggu Cetak';
                                    $statusColor = 'var(--accent)';
                                    $statusBg = 'rgba(6,182,212,0.12)';
                                } elseif ($req && $req->status === 'ditolak') {
                                    $statusTxt = 'Request Ditolak';
                                    $statusColor = 'var(--danger, #ef4444)';
                                    $statusBg = 'rgba(239,68,68,0.12)';
                                } else {
                                    $statusTxt = $isLunas ? 'Siap Cetak' : 'Belum Bayar';
                                    $statusColor = $isLunas ? 'var(--primary)' : 'var(--warning, #f59e0b)';
                                    $statusBg = $isLunas ? 'rgba(99,102,241,0.12)' : 'rgba(245,158,11,0.12)';
                                }

                                $sisaKartu = max(0, (int) ($settings->kuota_ganti_kartu_full ?? 1) - (int) $s->klaim_ganti_kartu);
                                $sisaStiker = max(0, (int) ($settings->kuota_ganti_stiker ?? 3) - (int) $s->klaim_stiker);
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px 10px; text-align: center; color: var(--text-muted); font-size: var(--text-sm, 0.8125rem);">
                                    {{ $students->firstItem() + $idx }}
                                </td>
                                <td style="padding: 12px 14px;">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <img src="{{ $s->foto_url ?: asset('img/logo-dark.png') }}" alt="{{ $s->nama }}"
                                            style="width: 36px; height: 36px; border-radius: 50%; object-fit: cover; border: 1.5px solid var(--border-color); flex-shrink: 0;"
                                            onerror="this.src='/img/logo-dark.png'">
                                        <div>
                                            <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">{{ $s->nama }}</div>
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace;">
                                                NISN: {{ $s->nisn ?: '-' }} &bull; NIPD: {{ $s->nipd ?: '-' }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 14px; text-align: center;">
                                    <span class="badge"
                                        style="display: inline-block; font-size: var(--text-xs, 0.75rem); padding: 4px 9px; border-radius: var(--radius-pill, 99px); font-weight: 700; color: {{ $statusColor }}; background: {{ $statusBg }};">
                                        {{ $statusTxt }}
                                    </span>
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($req)
                                        <div style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color);">
                                            {{ $jenisLabels[$req->jenis_request] ?? $req->jenis_request }}
                                        </div>
                                        @php
                                            $reqColor = match ($req->status) {
                                                'selesai' => 'var(--success, #10b981)',
                                                'ditolak' => 'var(--danger, #ef4444)',
                                                'diproses' => 'var(--accent)',
                                                default => 'var(--warning, #f59e0b)',
                                            };
                                        @endphp
                                        <div style="font-size: var(--text-xs, 0.75rem); color: {{ $reqColor }}; font-weight: 700; margin-top: 2px;">
                                            {{ $statusLabels[$req->status] ?? $req->status }}
                                            @if ($req->request_date)
                                                &bull; {{ \Carbon\Carbon::parse($req->request_date)->translatedFormat('d/m/Y') }}
                                            @endif
                                        </div>
                                    @else
                                        <span style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">Tidak ada request</span>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($isCetak)
                                        <span class="badge badge-primary" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                                            <i class="fas fa-print me-1"></i> Sudah Dicetak
                                        </span>
                                        @if ($s->tanggal_cetak)
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                                {{ \Carbon\Carbon::parse($s->tanggal_cetak)->translatedFormat('d/m/Y H:i') }}
                                            </div>
                                        @endif
                                    @else
                                        <span class="badge badge-outline" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px; color: var(--text-muted);">
                                            Belum Dicetak
                                        </span>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($isLunas)
                                        <span class="badge badge-success" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                                            <i class="fas fa-check-circle me-1"></i> LUNAS
                                        </span>
                                        <div style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color); margin-top: 3px;">
                                            Rp {{ number_format($s->nominal, 0, ',', '.') }}
                                        </div>
                                    @else
                                        <span class="badge badge-warning" style="font-size: var(--text-xs, 0.75rem); padding: 3px 8px;">
                                            <i class="fas fa-clock me-1"></i> BELUM BAYAR
                                        </span>
                                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 3px;">
                                            Tagihan: Rp {{ number_format($s->nominal, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 12px 14px;">
                                    @if ($isCetak)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--success, #10b981); font-weight: 600; display: flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-shield-alt"></i>
                                            <span>{{ $sisaKartu }} Kartu &bull; {{ $sisaStiker }} Stiker</span>
                                        </div>
                                        @if ((int) $s->klaim_ganti_kartu > 0 || (int) $s->klaim_stiker > 0)
                                            <div style="font-size: var(--text-xs, 0.72rem); color: var(--text-muted); margin-top: 2px;">
                                                Terpakai: {{ (int) $s->klaim_ganti_kartu }} kartu, {{ (int) $s->klaim_stiker }} stiker
                                            </div>
                                        @endif
                                    @else
                                        <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                            <i class="fas fa-shield-alt" style="opacity: 0.4;"></i> Garansi belum aktif
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" style="padding: 30px 16px; text-align: center; color: var(--text-muted);">
                                    Belum ada peserta didik pada rombel binaan ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($students->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $students])
                </div>
            @endif
        </div>
    @endif
@endsection

@section('scripts')
    @if ($isAdmin && $rombelList->isNotEmpty())
        <script>
            document.getElementById('adminRombelSelect')?.addEventListener('change', function() {
                const url = new URL(window.location.href);
                url.searchParams.set('rombel_id', this.value);
                url.searchParams.delete('page');
                window.location.href = url.toString();
            });
        </script>
    @endif
@endsection
