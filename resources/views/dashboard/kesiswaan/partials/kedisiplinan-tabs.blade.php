        @if ($activeTab === 'tata_tertib')
            <!-- TAB 1: MASTER TATA TERTIB -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Uraian Tata Tertib &amp; Pelanggaran</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 95px;">
                                Kode</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px; text-align: center;">
                                Tingkat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                Kategori</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 110px;">
                                Bobot Poin</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 220px;">
                                Sanksi Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tataTertibList as $item)
                            @php
                                $tingkat = $item->tingkat;
                                $tingkatStyle = match ($tingkat) {
                                    'ringan' => 'background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25);',
                                    'sedang' => 'background: rgba(245, 158, 11, 0.12); color: #d97706; border: 1px solid rgba(245, 158, 11, 0.25);',
                                    'berat'  => 'background: rgba(239, 68, 68, 0.12); color: #dc2626; border: 1px solid rgba(239, 68, 68, 0.25);',
                                    default  => 'background: rgba(100, 116, 139, 0.12); color: #475569; border: 1px solid rgba(100, 116, 139, 0.25);',
                                };
                                $tingkatIcon = match ($tingkat) {
                                    'ringan' => 'fa-circle-check',
                                    'sedang' => 'fa-triangle-exclamation',
                                    'berat'  => 'fa-circle-radiation',
                                    default  => 'fa-circle',
                                };
                                $borderAccent = match ($tingkat) {
                                    'ringan' => 'border-left: 3px solid #10b981;',
                                    'sedang' => 'border-left: 3px solid #f59e0b;',
                                    'berat'  => 'border-left: 3px solid #ef4444;',
                                    default  => '',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color); {{ $borderAccent }}">
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Uraian Aturan">
                                    {{ $item->nama_aturan }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500; font-family: monospace; margin-top: 2px;">
                                        Kode: <strong style="color: var(--primary);">{{ $item->kode }}</strong>
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-family: monospace; font-weight: 700; color: var(--primary);" data-label="Kode">
                                    {{ $item->kode }}
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Tingkat">
                                    <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 10px; border-radius: var(--radius-pill, 9999px); font-size: var(--text-xs, 0.75rem); font-weight: 700; text-transform: uppercase; letter-spacing: 0.03em; {{ $tingkatStyle }}">
                                        <i class="fas {{ $tingkatIcon }}"></i> {{ strtoupper($tingkat) }}
                                    </span>
                                </td>
                                <td style="padding: 12px 16px;" data-label="Kategori">
                                    @php
                                        $katColor = match ($item->kategori) {
                                            'kerapian' => 'badge-outline',
                                            'kehadiran' => 'badge-primary',
                                            'perilaku' => 'badge-warning',
                                            'larangan_berat' => 'badge-danger',
                                            default => 'badge-outline',
                                        };
                                    @endphp
                                    <span
                                        class="badge {{ $katColor }}">{{ strtoupper(str_replace('_', ' ', $item->kategori)) }}</span>
                                </td>
                                <td
                                    style="padding: 12px 16px; text-align: center; font-weight: 800; font-size: var(--text-lg, 1.125rem); {{ $tingkat === 'berat' ? 'color: var(--danger, #ef4444);' : ($tingkat === 'sedang' ? 'color: var(--warning, #f59e0b);' : 'color: var(--success, #10b981);') }}"
                                    data-label="Bobot Poin">
                                    +{{ $item->bobot_poin }}
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem); color: var(--text-muted);" data-label="Sanksi Rekomendasi">
                                    {{ $item->sanksi_rekomendasi ?: '-' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada aturan tata tertib yang cocok dengan pencarian.
                                    @if ($canCreate)
                                        <div style="margin-top: 14px; display: flex; gap: 8px; justify-content: center;">
                                            <button type="button" class="btn btn-outline" onclick="document.getElementById('btnOpenImportTatibModal')?.click()" style="border-radius: var(--radius-md, 8px);">
                                                <i class="fas fa-file-excel text-success"></i> Import Excel / CSV
                                            </button>
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Footer Paginasi Tata Tertib -->
            @if (method_exists($tataTertibList, 'hasPages') && $tataTertibList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $tataTertibList])
                </div>
            @endif
        @elseif ($activeTab === 'poin')
            <!-- TAB: POIN & SANGGAH SISWA AKTIF (PENDING & PROSES) -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 100px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Pelanggaran Tata Tertib</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 95px;">
                                Poin</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 130px;">
                                Pelapor</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px; text-align: center;">
                                Status &amp; SOP</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 150px; text-align: center;">
                                Aksi Tindakan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($poinList as $item)
                            @php
                                $isLewat7Hari = ($item->status_tindak_lanjut === 'pending') && empty($item->sanggah_status) && strtotime($item->tanggal_kejadian) <= strtotime(now()->subDays(7)->toDateString());
                                $selisihHari = (int) now()->diffInDays(\Carbon\Carbon::parse($item->tanggal_kejadian));
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color); {{ $isLewat7Hari ? 'background: rgba(239,68,68,0.03);' : '' }}">
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Nama Siswa">
                                    {{ $item->siswa?->nama ?: 'Siswa #' . $item->peserta_didik_id }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500;">
                                        NISN: {{ $item->siswa?->nisn ?: '-' }} &bull; Tanggal: {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Tanggal">
                                    {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                    <div style="font-size: var(--text-2xs, 0.7rem); color: var(--text-muted);">{{ $selisihHari }} hari lalu</div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Pelanggaran">
                                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                                        @if ($item->foto_bukti)
                                            <button type="button" class="btn-foto-bukti"
                                                data-foto="{{ asset($item->foto_bukti) }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                data-tanggal="{{ $item->tanggal_kejadian ? date('d/m/Y', strtotime($item->tanggal_kejadian)) : '-' }}"
                                                data-lokasi="{{ $item->tempat_kejadian ?: '-' }}"
                                                title="Klik untuk melihat foto bukti pelanggaran"
                                                style="background: none; border: none; padding: 0; cursor: zoom-in; line-height: 0; flex-shrink: 0;">
                                                <img src="{{ asset($item->foto_bukti) }}"
                                                    alt="Foto bukti {{ $item->siswa?->nama }}"
                                                    loading="lazy"
                                                    style="width: 48px; height: 48px; object-fit: cover; border-radius: var(--radius-md, 8px); border: 2px solid rgba(239,68,68,0.35); box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
                                            </button>
                                        @endif
                                        <div style="min-width: 0;">
                                            <strong>{{ $item->aturan?->nama_aturan ?: 'Pelanggaran Khusus' }}</strong>
                                            @if ($item->aturan?->tingkat)
                                                <span class="badge {{ $item->aturan->tingkat === 'berat' ? 'badge-danger' : ($item->aturan->tingkat === 'sedang' ? 'badge-warning' : 'badge-success') }}" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">
                                                    {{ strtoupper($item->aturan->tingkat) }}
                                                </span>
                                            @endif
                                            @if ($item->aturan?->sanksi_rekomendasi)
                                                <div style="font-size: var(--text-xs, 0.75rem); color: #059669; margin-top: 2px;">
                                                    <i class="fas fa-hand-holding-hand me-1"></i>Sanksi: {{ $item->aturan->sanksi_rekomendasi }}
                                                </div>
                                            @endif
                                            @if ($item->keterangan)
                                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">Ket:
                                                    {{ $item->keterangan }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Poin">
                                    <div style="font-weight: 800; color: var(--danger, #ef4444); font-size: var(--text-lg, 1.125rem);">
                                        +{{ $item->poin }}
                                    </div>
                                    @if ($item->sanggah_status === 'proses')
                                        <div style="font-size: var(--text-2xs, 0.7rem); color: #d97706; font-weight: 700;">Rencana Potong -{{ $item->sanggah_poin_potong }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);" data-label="Pelapor">
                                    {{ $item->pelapor_nama ?: 'Guru/Piket' }}
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Status &amp; SOP">
                                    @if ($item->sanggah_status === 'proses')
                                        <span class="badge badge-warning" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; font-size: var(--text-xs, 0.75rem);">
                                            <i class="fas fa-hourglass-half"></i> PROSES SANGGAH
                                        </span>
                                        <div style="font-size: var(--text-2xs, 0.7rem); color: #d97706; font-weight: 700; margin-top: 3px;">
                                            Masuk Pembinaan
                                        </div>
                                    @elseif ($isLewat7Hari)
                                        <span class="badge badge-danger" style="display: inline-flex; align-items: center; gap: 4px; padding: 4px 8px; font-size: var(--text-xs, 0.75rem);">
                                            <i class="fas fa-triangle-exclamation"></i> LEWAT 7 HARI
                                        </span>
                                        <div style="font-size: var(--text-2xs, 0.7rem); color: var(--danger); font-weight: 700; margin-top: 3px;">
                                            Wajib Panggil Ortu
                                        </div>
                                    @else
                                        <span class="badge badge-danger">PENDING</span>
                                        <div style="font-size: var(--text-2xs, 0.7rem); color: var(--text-muted); margin-top: 3px;">
                                            Sisa: {{ max(1, 7 - $selisihHari) }} Hari Sanggah
                                        </div>
                                    @endif
                                </td>
                                <td class="cell-aksi" style="padding: 12px 16px; text-align: center;" data-label="Aksi">
                                    <div style="display: flex; gap: 4px; justify-content: center; flex-wrap: wrap;">
                                        @if ($item->sanggah_status === 'proses')
                                            <button type="button" class="btn btn-sm btn-success btn-verifikasi-sanggah"
                                                data-id="{{ $item->id }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                title="Selesaikan & Putihkan Poin Sekarang"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-check-circle"></i> Selesai
                                            </button>
                                            <button type="button" class="btn btn-sm btn-outline btn-detail-sanggah"
                                                data-sanggah-jenis="{{ $item->sanggah_jenis }}"
                                                data-sanggah-ket="{{ $item->sanggah_keterangan }}"
                                                data-sanggah-potong="{{ $item->sanggah_poin_potong }}"
                                                data-sanggah-validator="{{ $item->sanggah_validator }}"
                                                data-sanggah-tanggal="{{ $item->sanggah_tanggal ? date('d/m/Y', strtotime($item->sanggah_tanggal)) : '-' }}"
                                                data-sanggah-bukti="{{ $item->sanggah_bukti ? asset($item->sanggah_bukti) : '' }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                title="Lihat Detail Sanggah"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-eye"></i> Detail
                                            </button>
                                        @elseif ($canUpdate)
                                            <button type="button" class="btn btn-sm btn-outline btn-open-sanggah"
                                                data-id="{{ $item->id }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-nisn="{{ $item->siswa?->nisn }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                data-poin="{{ $item->poin }}"
                                                data-sanksi="{{ $item->aturan?->sanksi_rekomendasi }}"
                                                title="Ajukan Sanggah / Kompensasi"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px; border-color: var(--primary); color: var(--primary);">
                                                <i class="fas fa-scale-balanced"></i> Sanggah
                                            </button>
                                            @if ($isLewat7Hari)
                                                <button type="button" class="btn btn-sm btn-danger btn-panggil-ortu-cepat"
                                                    data-siswa-id="{{ $item->peserta_didik_id }}"
                                                    data-siswa-nama="{{ $item->siswa?->nama }}"
                                                    data-alasan="Pelanggaran {{ $item->aturan?->nama_aturan }} (Lewat 7 hari tanpa sanggah)"
                                                    title="Terbitkan Surat Pemanggilan Orang Tua"
                                                    style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                    <i class="fas fa-envelope"></i> Panggil Ortu
                                                </button>
                                            @endif
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" class="btn btn-sm btn-outline btn-hapus-pelanggaran"
                                                data-id="{{ $item->id }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                title="Hapus Data Pelanggaran Secara Total"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px; border-color: #ef4444; color: #ef4444;">
                                                <i class="fas fa-trash-can"></i> Hapus
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-circle-check text-success"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5; margin-bottom: 10px; display: block;"></i>
                                    Tidak ada pelanggaran aktif yang menunggu sanggah / tindak lanjut.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($poinList, 'hasPages') && $poinList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $poinList])
                </div>
            @endif
        @elseif ($activeTab === 'riwayat')
            <!-- TAB: RIWAYAT PELANGGARAN SELESAI / BERHASIL DISANGGAH -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 100px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Pelanggaran Tata Tertib</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 100px;">
                                Poin Netto</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Resolusi / Kompensasi Sanggahan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Validator</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 100px; text-align: center;">
                                Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($riwayatList as $item)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Nama Siswa">
                                    {{ $item->siswa?->nama ?: 'Siswa #' . $item->peserta_didik_id }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500;">
                                        NISN: {{ $item->siswa?->nisn ?: '-' }} &bull; Tanggal: {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Tanggal">
                                    {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                    @if ($item->sanggah_tanggal)
                                        <div style="font-size: var(--text-2xs, 0.7rem); color: #059669;">Selesai: {{ date('d/m/Y', strtotime($item->sanggah_tanggal)) }}</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Pelanggaran">
                                    <div style="display: flex; gap: 10px; align-items: flex-start;">
                                        @if ($item->foto_bukti)
                                            <button type="button" class="btn-foto-bukti"
                                                data-foto="{{ asset($item->foto_bukti) }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                data-tanggal="{{ $item->tanggal_kejadian ? date('d/m/Y', strtotime($item->tanggal_kejadian)) : '-' }}"
                                                data-lokasi="{{ $item->tempat_kejadian ?: '-' }}"
                                                title="Klik untuk melihat foto bukti pelanggaran"
                                                style="background: none; border: none; padding: 0; cursor: zoom-in; line-height: 0; flex-shrink: 0;">
                                                <img src="{{ asset($item->foto_bukti) }}"
                                                    alt="Foto bukti {{ $item->siswa?->nama }}"
                                                    loading="lazy"
                                                    style="width: 48px; height: 48px; object-fit: cover; border-radius: var(--radius-md, 8px); border: 2px solid rgba(239,68,68,0.35); box-shadow: 0 2px 6px rgba(0,0,0,0.15);">
                                            </button>
                                        @endif
                                        <div style="min-width: 0;">
                                            <strong>{{ $item->aturan?->nama_aturan ?: 'Pelanggaran Khusus' }}</strong>
                                            @if ($item->aturan?->tingkat)
                                                <span class="badge {{ $item->aturan->tingkat === 'berat' ? 'badge-danger' : ($item->aturan->tingkat === 'sedang' ? 'badge-warning' : 'badge-success') }}" style="font-size: var(--text-2xs, 0.65rem); margin-left: 4px;">
                                                    {{ strtoupper($item->aturan->tingkat) }}
                                                </span>
                                            @endif
                                            @if ($item->keterangan)
                                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">Ket:
                                                    {{ $item->keterangan }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Poin Netto">
                                    @if ($item->sanggah_status)
                                        <div style="font-size: var(--text-xs, 0.75rem); text-decoration: line-through; color: var(--text-muted);">+{{ $item->poin }}</div>
                                        <div style="font-weight: 800; font-size: var(--text-base, 0.875rem); color: #059669;">
                                            +{{ $item->poin_netto }}
                                        </div>
                                    @else
                                        <div style="font-weight: 800; color: var(--success, #10b981); font-size: var(--text-base, 0.875rem);">
                                            +{{ $item->poin }}
                                        </div>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px;" data-label="Resolusi / Sanggah">
                                    @if ($item->sanggah_status)
                                        <div style="display: flex; align-items: center; gap: 6px;">
                                            <span class="badge badge-success" style="font-size: var(--text-2xs, 0.7rem);"><i class="fas fa-circle-check"></i> DISANGGAH</span>
                                            <span style="font-weight: 700; color: #059669; font-size: var(--text-sm, 0.8125rem);">{{ $item->sanggah_jenis }}</span>
                                        </div>
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                            Diputihkan: <strong>-{{ $item->sanggah_poin_potong }} Poin</strong> &bull; {{ \Illuminate\Support\Str::limit($item->sanggah_keterangan, 60) }}
                                        </div>
                                    @else
                                        <span class="badge badge-success">SELESAI BIASA</span>
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">Telah ditindaklanjuti tanpa sanggah</div>
                                    @endif
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);" data-label="Validator">
                                    {{ $item->sanggah_validator ?: ($item->pelapor_nama ?: 'BK / Kesiswaan') }}
                                </td>
                                <td class="cell-aksi" style="padding: 12px 16px; text-align: center;" data-label="Aksi">
                                    <div style="display: flex; gap: 6px; justify-content: center; align-items: center; flex-wrap: wrap;">
                                        @if ($item->sanggah_status)
                                            <button type="button" class="btn btn-sm btn-outline btn-detail-sanggah"
                                                data-sanggah-jenis="{{ $item->sanggah_jenis }}"
                                                data-sanggah-ket="{{ $item->sanggah_keterangan }}"
                                                data-sanggah-potong="{{ $item->sanggah_poin_potong }}"
                                                data-sanggah-validator="{{ $item->sanggah_validator }}"
                                                data-sanggah-tanggal="{{ $item->sanggah_tanggal ? date('d/m/Y', strtotime($item->sanggah_tanggal)) : '-' }}"
                                                data-sanggah-bukti="{{ $item->sanggah_bukti ? asset($item->sanggah_bukti) : '' }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                title="Lihat Detail Resolusi Sanggahan"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 10px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px; border-color: #059669; color: #059669;">
                                                <i class="fas fa-eye"></i> Detail
                                            </button>
                                        @endif
                                        @if ($canDelete)
                                            <button type="button" class="btn btn-sm btn-outline btn-hapus-pelanggaran"
                                                data-id="{{ $item->id }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                data-aturan="{{ $item->aturan?->nama_aturan }}"
                                                title="Hapus Data Pelanggaran Secara Total"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 8px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px; border-color: #ef4444; color: #ef4444;">
                                                <i class="fas fa-trash-can"></i> Hapus
                                            </button>
                                        @endif
                                        @if (!$item->sanggah_status && !$canDelete)
                                            <span class="text-muted" style="font-size: var(--text-xs, 0.75rem);">-</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada riwayat pelanggaran yang disanggah atau diselesaikan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if (method_exists($riwayatList, 'hasPages') && $riwayatList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $riwayatList])
                </div>
            @endif
        @elseif ($activeTab === 'tindak_lanjut')
            <!-- TAB: TINDAK LANJUT ESKALASI SOP KEDISIPLINAN -->
            <div style="padding: 20px;">
                <!-- Eskalasi 1: Siswa Tidak Menyanggah > 7 Hari (Wajib Panggil Ortu) -->
                <div style="margin-bottom: 24px; border: 1px solid rgba(239,68,68,0.2); border-radius: var(--radius-md, 10px); background: rgba(239,68,68,0.02); overflow: hidden;">
                    <div style="padding: 12px 18px; background: rgba(239,68,68,0.08); border-bottom: 1px solid rgba(239,68,68,0.15); display: flex; align-items: center; justify-content: space-between;">
                        <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--danger, #ef4444); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-triangle-exclamation"></i>
                            Antrean Surat Pemanggilan Ortu (Tidak Menyanggah > 7x24 Jam)
                        </div>
                        <span class="badge badge-danger">{{ count($tindakLanjutList['kasus_lewat_sanggah'] ?? []) }} Kasus</span>
                    </div>
                    <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                        <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Tanggal Kejadian</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Nama Siswa</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Pelanggaran</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Poin</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Aksi SOP</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tindakLanjutList['kasus_lewat_sanggah'] ?? [] as $item)
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                            <div style="font-size: var(--text-2xs, 0.7rem); color: var(--danger); font-weight: 700;">Lewat {{ (int) now()->diffInDays(\Carbon\Carbon::parse($item->tanggal_kejadian)) }} hari</div>
                                        </td>
                                        <td style="padding: 10px 14px; font-weight: 700; font-size: var(--text-sm, 0.8125rem);">
                                            {{ $item->siswa?->nama }}
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">NISN: {{ $item->siswa?->nisn }}</div>
                                        </td>
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            {{ $item->aturan?->nama_aturan }}
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center; font-weight: 800; color: var(--danger);">
                                            +{{ $item->poin }}
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <button type="button" class="btn btn-sm btn-danger btn-panggil-ortu-cepat"
                                                data-siswa-id="{{ $item->peserta_didik_id }}"
                                                data-siswa-nama="{{ $item->siswa?->nama }}"
                                                data-alasan="Pelanggaran {{ $item->aturan?->nama_aturan }} (Lewat 7 hari tanpa sanggah)"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 10px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-envelope-open-text"></i> Terbitkan Panggilan Ortu
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 24px; color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">
                                            <i class="fas fa-check-circle text-success me-1"></i> Tidak ada pelanggaran yang menunggak sanggah lewat dari 7 hari.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Eskalasi 2: Wali Murid Tidak Hadir > 2 Hari (Eskalasi Tahap 2) -->
                <div style="margin-bottom: 24px; border: 1px solid rgba(245,158,11,0.25); border-radius: var(--radius-md, 10px); background: rgba(245,158,11,0.02); overflow: hidden;">
                    <div style="padding: 12px 18px; background: rgba(245,158,11,0.08); border-bottom: 1px solid rgba(245,158,11,0.2); display: flex; align-items: center; justify-content: space-between;">
                        <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--warning, #f59e0b); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-user-xmark"></i>
                            Panggilan Wali Tidak Hadir (> 2x24 Jam dari Jadwal)
                        </div>
                        <span class="badge badge-warning">{{ count($tindakLanjutList['kasus_wali_absen'] ?? []) }} Surat</span>
                    </div>
                    <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                        <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">No. Surat</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Nama Siswa</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Jadwal Panggilan</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Alasan Panggilan</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Aksi Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tindakLanjutList['kasus_wali_absen'] ?? [] as $item)
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 10px 14px; font-family: monospace; font-weight: 700; color: var(--primary); font-size: var(--text-xs, 0.75rem);">
                                            {{ $item->nomor_surat }}
                                        </td>
                                        <td style="padding: 10px 14px; font-weight: 700; font-size: var(--text-sm, 0.8125rem);">
                                            {{ $item->siswa?->nama }}
                                        </td>
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            {{ date('d/m/Y', strtotime($item->tanggal_hadir)) }}
                                            <div style="font-size: var(--text-2xs, 0.7rem); color: var(--danger); font-weight: 700;">Lewat {{ (int) now()->diffInDays(\Carbon\Carbon::parse($item->tanggal_hadir)) }} hari tanpa hadir</div>
                                        </td>
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            {{ $item->alasan }}
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <a href="{{ route('dashboard.kesiswaan.kedisiplinan.panggilan-wali.cetak', $item->id) }}" target="_blank" class="btn btn-sm btn-outline" style="border-radius: var(--radius-md, 8px); padding: 4px 10px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-print"></i> Cetak Ulang / Panggilan 2
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 24px; color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">
                                            <i class="fas fa-check-circle text-success me-1"></i> Tidak ada pemanggilan orang tua yang terlewat tanpa kehadiran.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Eskalasi 3: Pelanggaran Sedang Dalam Proses Sanggah / Pembinaan -->
                <div style="border: 1px solid var(--border-color); border-radius: var(--radius-md, 10px); background: var(--bg-card, #fff); overflow: hidden;">
                    <div style="padding: 12px 18px; background: rgba(59,130,246,0.06); border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between;">
                        <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--primary); display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-hourglass-half"></i>
                            Pelanggaran Dalam Proses Pembinaan / Kompensasi Sanggahan
                        </div>
                        <span class="badge badge-primary">{{ count($tindakLanjutList['kasus_proses'] ?? []) }} Kasus</span>
                    </div>
                    <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                        <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                            <thead>
                                <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Tanggal</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Nama Siswa</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Aturan &amp; Bentuk Sanggah</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Poin</th>
                                    <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tindakLanjutList['kasus_proses'] ?? [] as $item)
                                    <tr style="border-bottom: 1px solid var(--border-color);">
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            {{ date('d/m/Y', strtotime($item->tanggal_kejadian)) }}
                                        </td>
                                        <td style="padding: 10px 14px; font-weight: 700; font-size: var(--text-sm, 0.8125rem);">
                                            {{ $item->siswa?->nama }}
                                        </td>
                                        <td style="padding: 10px 14px; font-size: var(--text-sm, 0.8125rem);">
                                            <strong>{{ $item->aturan?->nama_aturan }}</strong>
                                            <div style="font-size: var(--text-xs, 0.75rem); color: #059669; margin-top: 2px;">
                                                <i class="fas fa-hand-holding-hand me-1"></i>{{ $item->sanggah_jenis }} &bull; {{ \Illuminate\Support\Str::limit($item->sanggah_keterangan, 50) }}
                                            </div>
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center; font-weight: 800; color: var(--warning, #d97706);">
                                            +{{ $item->poin }} (-{{ $item->sanggah_poin_potong }})
                                        </td>
                                        <td style="padding: 10px 14px; text-align: center;">
                                            <button type="button" class="btn btn-sm btn-success btn-verifikasi-sanggah"
                                                data-id="{{ $item->id }}"
                                                data-siswa="{{ $item->siswa?->nama }}"
                                                style="border-radius: var(--radius-md, 8px); padding: 4px 10px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 4px;">
                                                <i class="fas fa-check-circle"></i> Selesai &amp; Putihkan
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" style="text-align: center; padding: 24px; color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">
                                            <i class="fas fa-check-circle text-success me-1"></i> Tidak ada sanggah yang sedang menunggu penyelesaian kompensasi.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @elseif ($activeTab === 'pembinaan')
            <!-- TAB 4: SESI PEMBINAAN KONSELING -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px;">
                                Tanggal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                                Bentuk Pembinaan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Hasil / Catatan Konseling</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 150px;">
                                Pembina</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 110px; text-align: center;">
                                Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pembinaanList as $item)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Nama Siswa">
                                    {{ $item->siswa?->nama ?: '-' }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500;">
                                        Tanggal Sesi: {{ date('d/m/Y', strtotime($item->tanggal_pembinaan)) }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Tanggal">
                                    {{ date('d/m/Y', strtotime($item->tanggal_pembinaan)) }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Bentuk Pembinaan"><span
                                        class="badge badge-primary">{{ $item->bentuk_pembinaan }}</span></td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Hasil Konseling">{{ $item->hasil_pembinaan }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);" data-label="Pembina">
                                    {{ $item->guruBk?->nama ?: ($item->waliKelas?->nama ?: 'Guru BK / Wali') }}</td>
                                <td style="padding: 12px 16px; text-align: center;" data-label="Status">
                                    <span
                                        class="badge {{ $item->status === 'selesai' ? 'badge-success' : 'badge-warning' }}">{{ strtoupper($item->status) }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada sesi pembinaan konseling yang cocok dengan filter pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if (method_exists($pembinaanList, 'hasPages') && $pembinaanList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $pembinaanList])
                </div>
            @endif
        @elseif ($activeTab === 'pemanggilan')
            <!-- TAB 5: SURAT PEMANGGILAN WALI MURID -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 160px;">
                                No. Surat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 170px;">
                                Jadwal Kehadiran Ortu</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Alasan Pemanggilan</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                Menghadap Ke</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 90px; text-align: center;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pemanggilanList as $item)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Nama Siswa">
                                    {{ $item->siswa?->nama ?: '-' }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500;">
                                        No. Surat: <span style="font-family: monospace; color: var(--primary);">{{ $item->nomor_surat }}</span>
                                    </div>
                                </td>
                                <td
                                    style="padding: 12px 16px; font-family: monospace; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--primary);" data-label="No. Surat">
                                    {{ $item->nomor_surat }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Jadwal Kehadiran">
                                    <strong>{{ date('d/m/Y', strtotime($item->tanggal_hadir)) }}</strong> pk
                                    {{ substr($item->jam_hadir, 0, 5) }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Tempat: {{ $item->tempat }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Alasan">{{ $item->alasan }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Menghadap Ke">{{ $item->menghadap_ke }}</td>
                                <td class="cell-aksi" style="padding: 12px 16px; text-align: center;" data-label="Aksi">
                                    <div class="table-actions" style="display: flex; gap: 4px; justify-content: center;">
                                        <a href="{{ route('dashboard.kesiswaan.kedisiplinan.panggilan-wali.cetak', $item->id) }}"
                                            target="_blank" class="btn-icon" title="Cetak Surat Pemanggilan">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Belum ada surat pemanggilan wali murid yang cocok dengan pencarian.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            @if (method_exists($pemanggilanList, 'hasPages') && $pemanggilanList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $pemanggilanList])
                </div>
            @endif
        @elseif ($activeTab === 'rekap')
            <!-- TAB 1: REKAPITULASI & CHART INFORMATIF KEDISIPLINAN -->
            <div class="rekap-charts-container" style="padding: 16px 20px 0 20px;">
                <!-- Grid 4 Chart Informatif Kedisiplinan (2x2 Sejajar Rapi) -->
                <div class="rekap-charts-grid">
                    <!-- Chart 1: Tren Kasus Pelanggaran -->
                    <div class="rekap-chart-card" style="background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                            <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-chart-line" style="color: var(--primary);"></i> Tren Pelanggaran (6 Bulan)
                            </div>
                            <span class="badge badge-primary" style="font-size: var(--text-2xs, 0.7rem);">Realtime</span>
                        </div>
                        <div style="height: 220px; position: relative; width: 100%; min-width: 0;">
                            <canvas id="chartTrenPelanggaran"></canvas>
                        </div>
                    </div>

                    <!-- Chart 2: Proporsi Tingkat Keparahan -->
                    <div class="rekap-chart-card" style="background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                            <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-chart-pie" style="color: var(--warning, #f59e0b);"></i> Tingkat Keparahan
                            </div>
                            <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Ringan vs Sedang vs Berat</span>
                        </div>
                        <div style="height: 220px; position: relative; width: 100%; min-width: 0;">
                            <canvas id="chartTingkatPelanggaran"></canvas>
                        </div>
                    </div>

                    <!-- Chart 3: Kategori Pelanggaran -->
                    <div class="rekap-chart-card" style="background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                            <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-chart-column" style="color: #6366f1;"></i> Distribusi Kategori Aturan
                            </div>
                            <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">4 Kategori</span>
                        </div>
                        <div style="height: 220px; position: relative; width: 100%; min-width: 0;">
                            <canvas id="chartKategoriPelanggaran"></canvas>
                        </div>
                    </div>

                    <!-- Chart 4: Status & Sanggah Resolusi -->
                    <div class="rekap-chart-card" style="background: var(--bg-card, #fff); border: 1px solid var(--border-color, #e2e8f0); border-radius: var(--radius-md, 10px); padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 14px;">
                            <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--text-color); display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-hand-holding-hand" style="color: var(--success, #10b981);"></i> Status &amp; Sanggah Bakti
                            </div>
                            <span style="font-size: var(--text-xs, 0.75rem); color: #10b981; font-weight: 700;">{{ $stats['total_disanggah'] ?? 0 }} Sanggah</span>
                        </div>
                        <div style="height: 220px; position: relative; width: 100%; min-width: 0;">
                            <canvas id="chartStatusPelanggaran"></canvas>
                        </div>
                    </div>
                </div>

                <!-- Top 5 Pelanggaran Terbanyak -->
                @if (isset($topAturan) && count($topAturan) > 0)
                    <div style="margin-bottom: 24px; padding: 16px 18px; border-radius: var(--radius-md, 10px); background: rgba(59,130,246,0.04); border: 1px solid rgba(59,130,246,0.15);">
                        <div style="font-weight: 800; font-size: var(--text-sm, 0.875rem); color: var(--text-color); margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-fire text-danger"></i> Top 5 Aturan Paling Sering Dilanggar:
                        </div>
                        <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                            @foreach ($topAturan as $top)
                                <div style="display: flex; align-items: center; gap: 8px; padding: 6px 12px; border-radius: var(--radius-md, 8px); background: var(--bg-card, #fff); border: 1px solid var(--border-color); font-size: var(--text-xs, 0.75rem); max-width: 100%; box-sizing: border-box;">
                                    <span style="font-family: monospace; font-weight: 700; color: var(--primary);">{{ $top->kode }}</span>
                                    <span style="font-weight: 600; color: var(--text-color); max-width: 220px; min-width: 0; flex: 0 1 auto; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="{{ $top->nama_aturan }}">{{ $top->nama_aturan }}</span>
                                    <span class="badge {{ $top->tingkat === 'berat' ? 'badge-danger' : ($top->tingkat === 'sedang' ? 'badge-warning' : 'badge-success') }}" style="font-size: var(--text-2xs, 0.65rem);">
                                        {{ strtoupper($top->tingkat) }}
                                    </span>
                                    <span style="font-weight: 800; color: var(--danger, #ef4444); background: rgba(239,68,68,0.1); padding: 2px 6px; border-radius: var(--radius-xs, 4px);">
                                        {{ $top->total_pelanggaran }}x
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- TABEL AKUMULASI POIN SISWA -->
            <div class="rekap-leaderboard-header" style="padding: 0 20px 10px 20px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
                    <div style="font-weight: 800; font-size: var(--text-base, 0.9375rem); color: var(--text-color); display: flex; align-items: center; gap: 6px;">
                        <i class="fas fa-trophy" style="color: var(--warning, #f59e0b);"></i> Leaderboard Akumulasi Poin Siswa (Netto)
                    </div>
                    <span style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Akumulasi poin setelah dikurangi kompensasi sanggah/bakti sekolah</span>
                </div>
            </div>

            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="background: rgba(0,0,0,0.02); border-bottom: 1px solid var(--border-color);">
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 70px; text-align: center;">
                                Peringkat</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                                Nama Siswa</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 140px;">
                                NISN</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 120px;">
                                Rombel</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 100px;">
                                Total Kasus</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 110px;">
                                Poin Awal</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 110px;">
                                Sanggah/Bakti</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 110px;">
                                Poin Netto</th>
                            <th
                                style="padding: 12px 16px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 220px;">
                                Tindakan Rekomendasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rekapSiswa as $idx => $sw)
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td
                                    style="padding: 12px 16px; font-weight: 800; color: var(--text-muted); text-align: center;" data-label="Peringkat">
                                    <span class="badge badge-secondary" style="font-size: var(--text-xs, 0.75rem);">#{{ $idx + 1 }}</span>
                                </td>
                                <td class="cell-card-header" style="padding: 12px 16px; font-weight: 700; color: var(--text-color);" data-label="Nama Siswa">
                                    {{ $sw->nama }}
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-weight: 500;">
                                        Peringkat #{{ $idx + 1 }} &bull; {{ $sw->rombel_nama ?: 'Siswa' }}
                                    </div>
                                </td>
                                <td style="padding: 12px 16px; font-family: monospace; font-size: var(--text-sm, 0.8125rem);" data-label="NISN">
                                    {{ $sw->nisn ?: '-' }}</td>
                                <td style="padding: 12px 16px; font-size: var(--text-base, 0.875rem);" data-label="Rombel">{{ $sw->rombel_nama ?: '-' }}</td>
                                <td style="padding: 12px 16px; text-align: center; font-weight: 700;" data-label="Total Kasus">
                                    {{ $sw->total_kasus }}x
                                </td>
                                <td style="padding: 12px 16px; text-align: center; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);" data-label="Poin Kotor">
                                    +{{ $sw->total_poin_kotor ?? $sw->total_poin }}
                                </td>
                                <td style="padding: 12px 16px; text-align: center; font-size: var(--text-sm, 0.8125rem); color: #059669; font-weight: 700;" data-label="Sanggah/Bakti">
                                    {{ ($sw->total_disanggah ?? 0) > 0 ? '-' . $sw->total_disanggah : '-' }}
                                </td>
                                <td
                                    style="padding: 12px 16px; text-align: center; font-weight: 800; font-size: var(--text-lg, 1.125rem); color: {{ $sw->total_poin >= 50 ? '#ef4444' : ($sw->total_poin >= 25 ? '#f59e0b' : 'var(--text-color)') }};" data-label="Poin Netto">
                                    {{ $sw->total_poin }}
                                </td>
                                <td style="padding: 12px 16px;" data-label="Rekomendasi">
                                    @if ($sw->total_poin >= 100)
                                        <span class="badge badge-danger">Dikeluarkan / SP 3</span>
                                    @elseif ($sw->total_poin >= 50)
                                        <span class="badge badge-danger">Panggilan Ortu &amp; Skorsing (SP 2)</span>
                                    @elseif ($sw->total_poin >= 25)
                                        <span class="badge badge-warning">Peringatan Tertulis &amp; SP 1</span>
                                    @elseif ($sw->total_poin > 0)
                                        <span class="badge badge-primary">Pembinaan Wali Kelas &amp; BK</span>
                                    @else
                                        <span class="badge badge-success"><i class="fas fa-shield-heart"></i> Bersih (Disanggah)</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9"
                                    style="text-align: center; padding: 40px 16px; color: var(--text-muted);">
                                    <i class="fas fa-folder-open"
                                        style="font-size: var(--text-3xl, 1.875rem); opacity: 0.3; margin-bottom: 10px; display: block;"></i>
                                    Tidak ada rekaman pelanggaran poin. Seluruh siswa bersih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
