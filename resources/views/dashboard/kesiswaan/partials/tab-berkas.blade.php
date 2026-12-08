            <!-- TAB 3: VERIFIKASI BERKAS FISIK & DIGITAL -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            @php
                                $colsBerkas = [
                                    ['nama', 'Nama Siswa'],
                                    ['nisn', 'NISN / NIPD'],
                                    ['nama_rombel', 'Rombel'],
                                ];
                            @endphp
                            @foreach ($colsBerkas as [$key, $label])
                                <th class="sortable-th {{ $sort === $key ? 'sorted' : '' }}"
                                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;"
                                    data-sort="{{ $key }}">
                                    {{ $label }}
                                    <span class="sort-icon">{!! $sort === $key ? ($sortDir === 'asc' ? '&#9650;' : '&#9660;') : '&#9650;&#9660;' !!}</span>
                                </th>
                            @endforeach
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                KK</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                Ijazah</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                Akte</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                KIP/KKS</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                KTP</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                                KIS</th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right;">
                                Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($berkasList as $item)
                            <tr style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                                <td class="cell-pd-nama"
                                    style="padding: 14px 18px; font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                    data-label="Nama Siswa">
                                    <div class="pd-main-wrapper" style="display: flex; align-items: center; gap: 12px;">
                                        @if (!empty($item->foto_url))
                                            <div class="pd-foto-thumb" data-biodata-id="{{ $item->peserta_didik_id }}"
                                                role="button" tabindex="0"
                                                title="Klik untuk melihat biodata lengkap {{ $item->nama }}"
                                                style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: repeating-conic-gradient(#2a3447 0% 25%, #182030 0% 50%) 50% / 8px 8px; border: 1.5px solid var(--border-color); display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; box-shadow: 0 2px 6px rgba(0,0,0,0.25); cursor: pointer; transition: all 0.2s ease;">
                                                <img src="{{ $item->foto_url }}" alt="Foto {{ $item->nama }}"
                                                    style="width: 100%; height: 100%; object-fit: cover;">
                                            </div>
                                        @else
                                            <div class="pd-foto-thumb empty"
                                                data-biodata-id="{{ $item->peserta_didik_id }}" role="button"
                                                tabindex="0"
                                                title="Klik untuk melihat biodata lengkap {{ $item->nama }}"
                                                style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.08); border: 1.5px dashed rgba(99,102,241,0.4); display: flex; align-items: center; justify-content: center; color: var(--primary); font-size: var(--text-lg, 1.125rem); flex-shrink: 0; cursor: pointer; transition: all 0.2s ease;">
                                                <i class="fas fa-user-graduate" style="opacity: 0.7;"></i>
                                            </div>
                                        @endif
                                        <div class="pd-info">
                                            <div class="pd-title-row"
                                                style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                                <span class="pd-nama" data-biodata-id="{{ $item->peserta_didik_id }}"
                                                    role="button" tabindex="0"
                                                    title="Klik untuk melihat biodata lengkap {{ $item->nama }}"
                                                    style="font-weight: 700; color: var(--text-color); cursor: pointer; transition: color 0.2s ease;">{{ $item->nama }}</span>
                                            </div>
                                            @if (!empty($item->nik))
                                                <div
                                                    style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace; margin-top: 2px;">
                                                    <span class="copyable" data-copy="{{ $item->nik }}"
                                                        data-label="NIK" title="Klik untuk salin NIK">
                                                        NIK: {{ $item->nik }}
                                                    </span>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="cell-pd-nisn"
                                    style="padding: 14px 18px; font-family: monospace; font-size: var(--text-base, 0.875rem); color: var(--primary);"
                                    data-label="NISN/NIPD">
                                    <div class="cell-col-right">
                                        <div>
                                            @if ($item->nisn)
                                                <span class="copyable" data-copy="{{ $item->nisn }}"
                                                    data-label="NISN"
                                                    title="Klik untuk salin NISN">{{ $item->nisn }}</span>
                                            @else
                                                -
                                            @endif
                                        </div>
                                        @if (!empty($item->nipd))
                                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                                <span class="copyable" data-copy="{{ $item->nipd }}"
                                                    data-label="NIPD" title="Klik untuk salin NIPD">NIPD:
                                                    {{ $item->nipd }}</span>
                                            </div>
                                        @endif
                                    </div>
                                </td>
                                <td class="cell-pd-rombel"
                                    style="padding: 14px 18px; font-weight: 600; color: var(--text-color); font-size: var(--text-base, 0.875rem); order: 3;"
                                    data-label="Rombel">
                                    <span class="badge badge-outline" style="font-size: var(--text-sm, 0.8125rem); padding: 3px 8px;">
                                        {{ $item->rombel_nama ?: '-' }}
                                    </span>
                                </td>
                                @php
                                    $aktaF = $item->files['akta_kelahiran'] ?? null;
                                    $kkF = $item->files['kartu_keluarga'] ?? null;
                                    $ijzF = $item->files['ijazah_smp'] ?? null;
                                    $ktpF = $item->files['ktp_orang_tua'] ?? null;
                                    $kipF = $item->files['kip_pip'] ?? null;
                                    $kisF = $item->files['lainnya'] ?? null;

                                    $renderBerkasIcon = function ($file, $fallbackBool, $title) {
                                        $st = $file ? $file->status : ($fallbackBool ? 'valid' : 'belum');
                                        $icon = match ($st) {
                                            'valid' => 'fa-circle-check',
                                            'tidak_valid' => 'fa-circle-xmark',
                                            'menunggu' => 'fa-clock',
                                            default => 'fa-minus',
                                        };
                                        $color = match ($st) {
                                            'valid' => 'var(--success, #10b981)',
                                            'tidak_valid' => 'var(--danger, #ef4444)',
                                            'menunggu' => 'var(--warning, #f59e0b)',
                                            default => 'var(--text-muted)',
                                        };
                                        $text = match ($st) {
                                            'valid' => 'Valid / Sesuai',
                                            'tidak_valid' => 'Ditolak / Tidak Sesuai',
                                            'menunggu' => 'Menunggu Verifikasi',
                                            default => 'Belum Diunggah',
                                        };

                                        $class = match ($st) {
                                            'valid' => 'valid',
                                            'tidak_valid' => 'tidak_valid',
                                            'menunggu' => 'menunggu',
                                            default => 'belum',
                                        };

                                        $html = '<span title="' . e($title . ': ' . $text) . '" style="display:inline-flex;align-items:center;justify-content:center;">'
                                            . '<i class="fas ' . $icon . '" style="font-size:13px;"></i></span>';

                                        if (!empty($file?->file_path)) {
                                            $html .= '<button type="button" class="btn-preview-pdf-inline berkas-chip-eye"'
                                                . ' data-url="' . route('dashboard.berkas.preview', $file->id) . '"'
                                                . ' data-title="' . e($title . ' - ' . ($file->nama_berkas ?: '')) . '"'
                                                . ' title="Lihat Dokumen PDF ' . e($title) . '"'
                                                . ' style="width:24px;height:24px;padding:0;border:0;background:transparent;color:var(--primary);cursor:pointer;">'
                                                . '<i class="fas fa-eye" style="font-size:12px;"></i></button>';
                                        } elseif ($fallbackBool) {
                                            $html .= '<i class="fas fa-check" style="color:var(--success, #10b981);font-size:12px;" title="Fisik Terverifikasi"></i>';
                                        }

                                        return '<div class="berkas-chip berkas-chip--' . $class . '" title="' . e($title . ': ' . $text) . '" style="gap:4px;padding:3px 6px;">' . $html . '</div>';
                                    };
                                @endphp
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="KK">
                                    {!! $renderBerkasIcon($kkF, $item->kartu_keluarga, 'Kartu Keluarga') !!}
                                </td>
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="Ijazah">
                                    {!! $renderBerkasIcon($ijzF, $item->ijazah_smp, 'Ijazah SMP') !!}
                                </td>
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="Akte">
                                    {!! $renderBerkasIcon($aktaF, $item->akta_kelahiran, 'Akta Lahir') !!}
                                </td>
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="KIP/KKS">
                                    {!! $renderBerkasIcon($kipF, $item->kip_pip, 'KIP / PIP') !!}
                                </td>
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="KTP">
                                    {!! $renderBerkasIcon($ktpF, $item->ktp_orang_tua, 'KTP Orang Tua') !!}
                                </td>
                                <td class="cell-pd-berkas-item" style="padding: 14px 10px; text-align: center;" data-label="KIS">
                                    {!! $renderBerkasIcon($kisF, false, 'Kartu Indonesia Sehat (KIS)') !!}
                                </td>
                                <td class="cell-pd-aksi"
                                    style="padding: 14px 18px; text-align: right; order: 10 !important;"
                                    data-label="Aksi">
                                    <div class="table-actions" style="justify-content: flex-end;">
                                        <button type="button" class="btn-icon btn-validasi-berkas-detail"
                                            data-id="{{ $item->peserta_didik_id }}" data-nama="{{ $item->nama }}"
                                            title="Validasi Dokumen Siswa">
                                            <i class="fas fa-check-double" style="color: var(--primary);"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10"
                                    style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                    <i class="fas fa-folder-open mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                    <div>Belum ada data berkas siswa.</div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($berkasList->hasPages())
                <div class="datatable-footer">
                    @include('partials.datatable-pagination', ['paginator' => $berkasList])
                </div>
            @endif
