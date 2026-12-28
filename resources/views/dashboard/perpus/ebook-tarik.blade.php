@extends('layouts.dashboard')

@section('title', 'Tarik E-Book Gratis & Terbuka')

@section('content')
    <div class="dash-content-inner">
        <!-- 1. Header Banner & Actions (Baku SAE) -->
        <div class="dash-banner">
            <div>
                <div>
                    <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                        Tarik E-Book
                    </h2>
                    <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                        Repositori e-book gratis dari sumber resmi.
                    </p>
                </div>
            </div>
            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <button type="button" class="btn btn-primary" onclick="openModalEbookManual()"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    title="Tambah E-Book Mandiri" aria-label="Tambah E-Book Mandiri">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>

        @include('dashboard.perpus.partials.tab-nav')

        @if (session('error'))
            <div class="alert alert-danger" style="margin-bottom:16px;"><i class="fas fa-circle-exclamation"></i> {{ session('error') }}</div>
        @endif
        @if (session('success'))
            <div class="alert alert-success" style="margin-bottom:16px;"><i class="fas fa-circle-check"></i> {{ session('success') }}</div>
        @endif

        {{-- Statistik Ringkas Baku SAE: 4 Kartu Rekap --}}
        <div class="dash-stat-grid" style="margin-bottom: 20px;">
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(59,130,246,0.12); color: var(--primary, #3b82f6);">
                    <i class="fas fa-book-bookmark"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($totalEbookKatalog, 0, ',', '.') }}</div>
                    <div class="dash-stat-label">E-Book di Katalog</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
                    <i class="fas fa-eye"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($totalDibaca, 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Total Dibaca Siswa/Guru</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(139,92,246,0.12); color: var(--purple, #8b5cf6);">
                    <i class="fas fa-layer-group"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format($totalTersediaRepo ?? count($items), 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Master di Repositori</div>
                </div>
            </div>
            <div class="dash-stat-card">
                <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
                    <i class="fas fa-cloud-arrow-down"></i>
                </div>
                <div class="dash-stat-info">
                    <div class="dash-stat-value">{{ number_format(count($items), 0, ',', '.') }}</div>
                    <div class="dash-stat-label">Hasil Filter Siap Tarik</div>
                </div>
            </div>
        </div>

        {{-- Filter & Pencarian --}}
        <div class="card" style="padding:16px 20px;margin-bottom:20px;border-radius:var(--radius-lg);">
            <form method="GET" action="{{ route('dashboard.perpustakaan.ebook.index') }}"
                style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,180px),1fr));gap:12px;align-items:end;">
                <div>
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;color:var(--text-muted);">
                        Kata Kunci Pencarian:
                    </label>
                    <input type="text" name="q" value="{{ $q }}" class="form-control"
                        placeholder="Judul, mapel, jurusan, penulis..." style="width:100%;">
                </div>
                <div>
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;color:var(--text-muted);">
                        Tingkat / Kelas:
                    </label>
                    <select name="kelas" class="form-control" style="width:100%;">
                        <option value="">Semua Tingkat</option>
                        <option value="10" {{ $kelas === '10' ? 'selected' : '' }}>Kelas X (Fase E)</option>
                        <option value="11" {{ $kelas === '11' ? 'selected' : '' }}>Kelas XI (Fase F)</option>
                        <option value="12" {{ $kelas === '12' ? 'selected' : '' }}>Kelas XII (Fase F)</option>
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;color:var(--text-muted);">
                        Kategori / Bidang:
                    </label>
                    <select name="kategori" class="form-control" style="width:100%;">
                        <option value="">Semua Kategori</option>
                        @foreach ($daftarKategori as $kat)
                            <option value="{{ $kat }}" {{ $kategori === $kat ? 'selected' : '' }}>{{ $kat }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;color:var(--text-muted);">
                        Sumber Repositori:
                    </label>
                    <select name="sumber" class="form-control" style="width:100%;">
                        <option value="">Semua Sumber Terbuka</option>
                        @foreach ($daftarSumber as $key => $lbl)
                            <option value="{{ $key }}" {{ $sumber === $key ? 'selected' : '' }}>{{ $lbl }}</option>
                        @endforeach
                    </select>
                </div>
                <div style="display:flex;gap:8px;">
                    <button type="submit" class="btn btn-primary" style="flex:1;display:inline-flex;align-items:center;justify-content:center;gap:6px;">
                        <i class="fas fa-magnifying-glass"></i> Filter
                    </button>
                    @if ($q || $kelas || $kategori || $sumber)
                        <a href="{{ route('dashboard.perpustakaan.ebook.index') }}" class="btn btn-outline" title="Reset Filter">
                            <i class="fas fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Form Tarik Banyak --}}
        <form method="POST" action="{{ route('dashboard.perpustakaan.ebook.tarik-banyak') }}" id="formTarikBanyak" style="min-width:0;width:100%;box-sizing:border-box;">
            @csrf
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px;flex-wrap:wrap;background:var(--card-bg);border:1px solid var(--border-color);border-radius:var(--radius-lg);padding:12px 16px;min-width:0;box-sizing:border-box;">
                <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;min-width:0;">
                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:var(--text-xs);cursor:pointer;user-select:none;font-weight:700;margin:0;">
                        <input type="checkbox" id="checkAllEbook" onchange="togglePilihSemua(this)" style="accent-color:var(--primary);width:16px;height:16px;cursor:pointer;">
                        <span>Pilih Semua</span>
                    </label>

                    <button type="button" class="btn btn-outline" onclick="pilihKhusus('belum_pdf')"
                        style="font-size:var(--text-2xs);padding:3px 9px;border-radius:var(--radius-pill);display:inline-flex;align-items:center;gap:4px;"
                        title="Pilih semua e-book yang berkas PDF-nya belum tersimpan di server sekolah">
                        <i class="fas fa-file-arrow-down text-warning"></i> Belum Ada PDF Server
                    </button>

                    <button type="button" class="btn btn-outline" onclick="pilihKhusus('belum_katalog')"
                        style="font-size:var(--text-2xs);padding:3px 9px;border-radius:var(--radius-pill);display:inline-flex;align-items:center;gap:4px;"
                        title="Pilih semua e-book yang belum masuk katalog perpustakaan">
                        <i class="fas fa-plus text-primary"></i> Belum Masuk Katalog
                    </button>

                    <span id="labelTerpilih" style="font-size:var(--text-xs);color:var(--primary);font-weight:700;display:none;"></span>
                </div>

                <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;min-width:0;">
                    <label style="display:inline-flex;align-items:center;gap:6px;font-size:var(--text-xs);cursor:pointer;margin:0;user-select:none;" title="Centang untuk sekaligus mengunduh berkas fisik PDF ke penyimpanan server sekolah">
                        <input type="checkbox" name="unduh_pdf" value="1" id="checkBatchUnduhPdf" style="accent-color:var(--success,#10b981);width:16px;height:16px;cursor:pointer;">
                        <span style="color:var(--text-color);font-weight:600;"><i class="fas fa-hard-drive text-success me-1"></i> Unduh Berkas PDF ke Server (Offline)</span>
                    </label>

                    <button type="submit" id="btnTarikTerpilih" class="btn btn-success" disabled
                        style="display:inline-flex;align-items:center;gap:6px;font-size:var(--text-xs);padding:7px 16px;">
                        <i class="fas fa-cloud-arrow-down"></i> <span id="textBtnTarik">Tarik Terpilih ke Katalog</span>
                    </button>
                </div>
            </div>

            {{-- Grid E-Book Responsif --}}
            <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(min(100%,280px),1fr));gap:16px;margin-bottom:30px;min-width:0;width:100%;box-sizing:border-box;">
                @forelse ($items as $item)
                    @php
                        $sudahAda = $item['sudah_ada'] ?? false;
                        $hasFileEbook = $item['has_file_ebook'] ?? false;
                        $hasPdfUrl = !empty($item['file_pdf_url']);
                        $sumberKey = $item['sumber_ebook'] ?? '';
                        $theme = \App\Services\PerpustakaanEbookService::coverTheme($item['kategori'] ?? '', $item['judul'] ?? '');
                        $labelSumber = \App\Services\PerpustakaanEbookService::labelSumber($sumberKey);
                        $badgeClass = match($sumberKey) {
                            'sibi' => 'badge-primary',
                            'ditjen_smk' => 'badge-info',
                            'kemenag' => 'badge-success',
                            'badan_bahasa' => 'badge-warning',
                            'perpusnas' => 'badge-purple',
                            'bse' => 'badge-outline',
                            default => 'badge-secondary',
                        };
                    @endphp
                    <div class="card"
                        style="display:flex;flex-direction:column;justify-content:space-between;border-radius:var(--radius-lg);border:1px solid {{ $sudahAda ? 'rgba(16,185,129,0.35)' : 'var(--border-color)' }};padding:14px;position:relative;background:{{ $sudahAda ? 'rgba(16,185,129,0.02)' : 'var(--card-bg)' }};min-width:0;max-width:100%;box-sizing:border-box;overflow:hidden;word-break:break-word;overflow-wrap:anywhere;">
                        <div style="min-width:0;">
                            {{-- Cover / Thumbnail Buku Ringkas & Proporsional --}}
                            <div style="height:82px;background:{{ $theme['gradient'] }};border-radius:var(--radius-md);margin-bottom:12px;padding:8px 10px;display:flex;flex-direction:column;justify-content:space-between;position:relative;overflow:hidden;box-shadow:inset 4px 0 0 rgba(255,255,255,0.25), 0 2px 6px rgba(0,0,0,0.08);color:#fff;min-width:0;">
                                {{-- Background watermark icon --}}
                                <i class="fas {{ $theme['icon'] }}" style="position:absolute;right:-6px;bottom:-6px;font-size:var(--text-4xl);opacity:0.18;pointer-events:none;"></i>

                                <div style="display:flex;justify-content:space-between;align-items:flex-start;position:relative;z-index:2;gap:6px;min-width:0;">
                                    <div style="display:flex;align-items:center;gap:6px;min-width:0;flex-wrap:wrap;">
                                        <input type="checkbox" name="kode_buku[]" value="{{ $item['kode_buku'] }}"
                                            class="check-ebook"
                                            data-sudah-ada="{{ $sudahAda ? '1' : '0' }}"
                                            data-has-file="{{ $hasFileEbook ? '1' : '0' }}"
                                            data-has-pdf="{{ $hasPdfUrl ? '1' : '0' }}"
                                            onchange="hitungTerpilih()"
                                            style="accent-color:var(--primary);width:16px;height:16px;cursor:pointer;">

                                        @if ($hasFileEbook)
                                            <span style="background:rgba(255,255,255,0.95);color:#059669;font-size:var(--text-2xs);padding:2px 7px;border-radius:var(--radius-pill);font-weight:800;display:inline-flex;align-items:center;gap:3px;" title="Berkas PDF sudah tersimpan offline di server">
                                                <i class="fas fa-circle-check"></i> PDF Server
                                            </span>
                                        @elseif ($sudahAda)
                                            <span style="background:rgba(255,255,255,0.95);color:#0284c7;font-size:var(--text-2xs);padding:2px 7px;border-radius:var(--radius-pill);font-weight:800;display:inline-flex;align-items:center;gap:3px;" title="Sudah ada di katalog sebagai tautan baca online (PDF belum di server)">
                                                <i class="fas fa-link"></i> Di Katalog
                                            </span>
                                        @endif
                                        <span style="font-size:var(--text-2xs);font-weight:800;letter-spacing:0.04em;background:rgba(0,0,0,0.35);backdrop-filter:blur(4px);padding:2px 7px;border-radius:var(--radius-pill);color:#fff;">
                                            <i class="fas fa-bolt me-1 text-warning"></i>E-BOOK
                                        </span>
                                    </div>
                                    <span style="font-size:var(--text-2xs);font-weight:700;background:rgba(255,255,255,0.92);color:#0f172a;padding:2px 8px;border-radius:var(--radius-pill);flex-shrink:0;">
                                        Kelas {{ $item['kelas'] ?? 'Umum' }}
                                    </span>
                                </div>

                                <div style="position:relative;z-index:2;min-width:0;">
                                    <div style="font-size:var(--text-2xs);text-transform:uppercase;letter-spacing:0.05em;opacity:0.9;font-weight:700;">
                                        <i class="fas {{ $theme['icon'] }} me-1"></i>{{ $theme['label'] }}
                                    </div>
                                </div>
                            </div>

                            {{-- Sub-Header: Badge Sumber & DDC --}}
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;min-width:0;flex-wrap:wrap;">
                                <span class="badge {{ $badgeClass }}"
                                    style="font-size:var(--text-2xs);font-weight:700;padding:2px 8px;">
                                    {{ $labelSumber }}
                                </span>
                                @if (!empty($item['klasifikasi_ddc']))
                                    <span style="font-size:var(--text-2xs);color:var(--text-muted);">
                                        DDC {{ $item['klasifikasi_ddc'] }}
                                    </span>
                                @endif
                            </div>

                            {{-- Judul & Penulis --}}
                            <h4 style="margin:0 0 6px;font-size:var(--text-sm);font-weight:800;color:var(--text-color);line-height:1.35;word-break:break-word;overflow-wrap:anywhere;">
                                {{ $item['judul'] }}
                            </h4>
                            <div style="font-size:var(--text-xs);color:var(--text-muted);margin-bottom:8px;word-break:break-word;">
                                <i class="fas fa-user-pen me-1"></i> {{ $item['penulis'] ?: 'Penyusun Resmi' }} &bull;
                                <span>{{ $item['tahun_terbit'] ?? '-' }}</span>
                            </div>

                            {{-- Tag Kategori & Jurusan --}}
                            <div style="display:flex;flex-wrap:wrap;gap:5px;margin-bottom:10px;min-width:0;">
                                <span style="font-size:var(--text-2xs);padding:2px 7px;border-radius:var(--radius-pill);background:rgba(59,130,246,0.08);color:var(--primary);font-weight:700;">
                                    <i class="fas fa-tag"></i> {{ $item['kategori'] ?? 'Pelajaran' }}
                                </span>
                                @if (!empty($item['jurusan']) && $item['jurusan'] !== 'Umum')
                                    <span style="font-size:var(--text-2xs);padding:2px 7px;border-radius:var(--radius-pill);background:rgba(139,92,246,0.08);color:var(--purple,#8b5cf6);font-weight:700;">
                                        <i class="fas fa-graduation-cap"></i> {{ $item['jurusan'] }}
                                    </span>
                                @endif
                                @if ($hasPdfUrl)
                                    <span style="font-size:var(--text-2xs);padding:2px 7px;border-radius:var(--radius-pill);background:rgba(16,185,129,0.08);color:var(--success,#10b981);font-weight:700;">
                                        <i class="fas fa-file-pdf"></i> PDF Siap Unduh
                                    </span>
                                @endif
                            </div>

                            {{-- Sinopsis singkat --}}
                            @if (!empty($item['sinopsis']))
                                <p style="font-size:var(--text-xs);color:var(--text-muted);margin:0 0 12px;line-height:1.45;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;word-break:break-word;">
                                    {{ $item['sinopsis'] }}
                                </p>
                            @endif
                        </div>

                        {{-- Footer Aksi (Mobile Responsive & Anti Overflow) --}}
                        <div style="border-top:1px solid var(--border-color);padding-top:12px;display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;min-width:0;">
                            @if (!empty($item['tautan_baca']))
                                <a href="{{ $item['tautan_baca'] }}" target="_blank" rel="noopener noreferrer"
                                    class="btn btn-outline" style="font-size:var(--text-xs);padding:5px 10px;display:inline-flex;align-items:center;gap:5px;flex-shrink:0;">
                                    <i class="fas fa-arrow-up-right-from-square"></i> Preview
                                </a>
                            @else
                                <span></span>
                            @endif

                            <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:flex-end;min-width:0;">
                                @if ($sudahAda)
                                    @if ($hasFileEbook)
                                        <span style="font-size:var(--text-2xs);font-weight:700;color:var(--success,#10b981);background:rgba(16,185,129,0.1);padding:4px 9px;border-radius:var(--radius-pill);display:inline-flex;align-items:center;gap:4px;" title="Berkas PDF tersimpan lokal di server">
                                            <i class="fas fa-hard-drive"></i> PDF di Server
                                        </span>
                                    @else
                                        <span style="font-size:var(--text-2xs);font-weight:700;color:var(--primary);background:rgba(59,130,246,0.1);padding:4px 9px;border-radius:var(--radius-pill);display:inline-flex;align-items:center;gap:4px;">
                                            <i class="fas fa-link"></i> Link di Katalog
                                        </span>
                                        @if ($hasPdfUrl && !empty($item['koleksi_id']))
                                            <button type="button" class="btn btn-outline" onclick="unduhPdfKoleksi({{ $item['koleksi_id'] }})"
                                                style="font-size:var(--text-2xs);padding:4px 8px;display:inline-flex;align-items:center;gap:4px;"
                                                title="Unduh fisik PDF ke server sekolah untuk pembacaan offline">
                                                <i class="fas fa-download"></i> Unduh PDF
                                            </button>
                                        @endif
                                    @endif
                                @else
                                    <button type="button" class="btn btn-outline" onclick="tarikSatu('{{ $item['kode_buku'] }}', 0)"
                                        style="font-size:var(--text-xs);padding:5px 9px;display:inline-flex;align-items:center;gap:4px;"
                                        title="Tarik tautan ke katalog sekolah tanpa unduh file PDF">
                                        <i class="fas fa-link"></i> Tarik Link
                                    </button>
                                    @if ($hasPdfUrl)
                                        <button type="button" class="btn btn-primary" onclick="tarikSatu('{{ $item['kode_buku'] }}', 1)"
                                            style="font-size:var(--text-xs);padding:5px 10px;display:inline-flex;align-items:center;gap:4px;"
                                            title="Tarik ke katalog dan langsung unduh berkas PDF ke server">
                                            <i class="fas fa-cloud-arrow-down"></i> Tarik &amp; Unduh PDF
                                        </button>
                                    @else
                                        <button type="button" class="btn btn-primary" onclick="tarikSatu('{{ $item['kode_buku'] }}', 0)"
                                            style="font-size:var(--text-xs);padding:5px 10px;display:inline-flex;align-items:center;gap:4px;">
                                            <i class="fas fa-plus"></i> Tarik
                                        </button>
                                    @endif
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div style="grid-column:1/-1;text-align:center;padding:40px 20px;color:var(--text-muted);">
                        <i class="fas fa-book-open" style="font-size:var(--text-3xl);opacity:0.4;margin-bottom:10px;display:block;"></i>
                        <div>Tidak ada e-book yang cocok dengan filter pencarian.</div>
                    </div>
                @endforelse
            </div>
        </form>

        {{-- Form Hidden untuk Tarik Satu --}}
        <form method="POST" action="{{ route('dashboard.perpustakaan.ebook.tarik') }}" id="formTarikSatu" style="display:none;">
            @csrf
            <input type="hidden" name="kode_buku" id="inputKodeBukuSatu" value="">
            <input type="hidden" name="unduh_pdf" id="inputUnduhPdfSatu" value="0">
        </form>

        {{-- Form Hidden untuk Unduh PDF Koleksi --}}
        <form method="POST" action="" id="formUnduhPdfKoleksi" style="display:none;">
            @csrf
        </form>
    </div>

    {{-- Modal Tambah E-Book Mandiri (Lokal / Upload) --}}
    <div id="modalEbookManual"
        style="display:none;position:fixed;inset:0;background:rgba(0,0,0,0.55);z-index:9999;align-items:center;justify-content:center;padding:16px;">
        <div class="card"
            style="width:100%;max-width:540px;max-height:92vh;overflow-y:auto;padding:24px;border-radius:var(--radius-lg);">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
                <h3 style="margin:0;font-size:var(--text-md);font-weight:800;color:var(--text-color);">
                    <i class="fas fa-file-circle-plus text-primary me-2"></i>Tambah E-Book Mandiri
                </h3>
                <button type="button" class="btn-icon" onclick="closeModalEbookManual()" style="color:var(--text-muted);" title="Tutup Modal" aria-label="Tutup"><i class="fas fa-xmark"></i></button>
            </div>

            <form method="POST" action="{{ route('dashboard.perpustakaan.ebook.manual') }}" enctype="multipart/form-data">
                @csrf
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">
                        Judul E-Book <span style="color:var(--danger,#ef4444);">*</span>
                    </label>
                    <input type="text" name="judul" class="form-control" required placeholder="Contoh: Modul Praktikum Perakitan Komputer">
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,200px),1fr));gap:12px;margin-bottom:12px;">
                    <div>
                        <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Penulis / Penyusun</label>
                        <input type="text" name="penulis" class="form-control" placeholder="Nama Guru / Tim MGMP">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Penerbit / Sumber</label>
                        <input type="text" name="penerbit" class="form-control" placeholder="Internal Sekolah">
                    </div>
                </div>
                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,160px),1fr));gap:12px;margin-bottom:12px;">
                    <div>
                        <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Kategori <span style="color:var(--danger,#ef4444);">*</span></label>
                        <select name="kategori" class="form-control" required>
                            @foreach ($daftarKategori as $kat)
                                <option value="{{ $kat }}">{{ $kat }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Tingkat / Kelas</label>
                        <select name="kelas" class="form-control">
                            <option value="Semua Kelas">Semua Kelas</option>
                            <option value="10">Kelas 10</option>
                            <option value="11">Kelas 11</option>
                            <option value="12">Kelas 12</option>
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Konsentrasi / Jurusan</label>
                        <input type="text" name="jurusan" class="form-control" placeholder="Umum / TJKT / RPL / TKRO">
                    </div>
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">
                        Berkas PDF (Upload Langsung ke Server)
                    </label>
                    <input type="file" name="berkas_pdf" class="form-control" accept="application/pdf">
                    <small style="color:var(--text-muted);font-size:var(--text-2xs);">Format: PDF, maks. 25 MB.</small>
                </div>
                <div style="margin-bottom:12px;">
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">
                        Atau Tautan Baca Eksternal (URL)
                    </label>
                    <input type="url" name="tautan_baca" class="form-control" placeholder="https://drive.google.com/... atau https://...">
                </div>
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:var(--text-xs);font-weight:700;margin-bottom:4px;">Sinopsis / Deskripsi Singkat</label>
                    <textarea name="sinopsis" rows="3" class="form-control" placeholder="Ringkasan materi atau tujuan modul e-book ini..."></textarea>
                </div>
                <div style="display:flex;justify-content:flex-end;gap:8px;">
                    <button type="button" class="btn btn-outline" onclick="closeModalEbookManual()">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan E-Book</button>
                </div>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            function openModalEbookManual() {
                var modal = document.getElementById('modalEbookManual');
                if (modal) modal.style.display = 'flex';
            }

            function closeModalEbookManual() {
                var modal = document.getElementById('modalEbookManual');
                if (modal) modal.style.display = 'none';
            }

            function tarikSatu(kodeBuku, unduhPdf) {
                document.getElementById('inputKodeBukuSatu').value = kodeBuku;
                document.getElementById('inputUnduhPdfSatu').value = unduhPdf ? '1' : '0';
                document.getElementById('formTarikSatu').submit();
            }

            function unduhPdfKoleksi(id) {
                if (!id) return;
                var form = document.getElementById('formUnduhPdfKoleksi');
                form.action = '{{ url('/dashboard/perpustakaan/ebook') }}/' + id + '/unduh-pdf';
                form.submit();
            }

            function togglePilihSemua(el) {
                var checkboxes = document.querySelectorAll('.check-ebook');
                checkboxes.forEach(function (cb) {
                    cb.checked = el.checked;
                });
                hitungTerpilih();
            }

            function pilihKhusus(mode) {
                var checkboxes = document.querySelectorAll('.check-ebook');
                checkboxes.forEach(function (cb) {
                    if (mode === 'belum_pdf') {
                        cb.checked = (cb.dataset.hasFile === '0' && cb.dataset.hasPdf === '1');
                    } else if (mode === 'belum_katalog') {
                        cb.checked = (cb.dataset.sudahAda === '0');
                    }
                });

                if (mode === 'belum_pdf') {
                    var optUnduh = document.getElementById('checkBatchUnduhPdf');
                    if (optUnduh) optUnduh.checked = true;
                }

                hitungTerpilih();
            }

            function hitungTerpilih() {
                var checked = document.querySelectorAll('.check-ebook:checked');
                var totalBoxes = document.querySelectorAll('.check-ebook');
                var count = checked.length;
                var btn = document.getElementById('btnTarikTerpilih');
                var label = document.getElementById('labelTerpilih');
                var textBtn = document.getElementById('textBtnTarik');
                var checkAll = document.getElementById('checkAllEbook');
                var unduhPdfChecked = document.getElementById('checkBatchUnduhPdf') ? document.getElementById('checkBatchUnduhPdf').checked : false;

                if (checkAll) {
                    checkAll.checked = (totalBoxes.length > 0 && count === totalBoxes.length);
                }

                if (count > 0) {
                    btn.disabled = false;
                    label.style.display = 'inline';
                    label.textContent = count + ' e-book dipilih';

                    if (unduhPdfChecked) {
                        textBtn.textContent = 'Unduh PDF & Tarik (' + count + ')';
                    } else {
                        textBtn.textContent = 'Tarik Terpilih (' + count + ')';
                    }
                } else {
                    btn.disabled = true;
                    label.style.display = 'none';
                    if (unduhPdfChecked) {
                        textBtn.textContent = 'Unduh PDF Terpilih ke Server';
                    } else {
                        textBtn.textContent = 'Tarik Terpilih ke Katalog';
                    }
                }
            }

            document.addEventListener('DOMContentLoaded', function () {
                var checkUnduhPdf = document.getElementById('checkBatchUnduhPdf');
                if (checkUnduhPdf) {
                    checkUnduhPdf.addEventListener('change', function () {
                        var checkedCount = document.querySelectorAll('.check-ebook:checked').length;
                        if (this.checked && checkedCount === 0) {
                            pilihKhusus('belum_pdf');
                        } else {
                            hitungTerpilih();
                        }
                    });
                }

                var form = document.getElementById('formTarikBanyak');
                if (form) {
                    form.addEventListener('submit', function () {
                        var btn = document.getElementById('btnTarikTerpilih');
                        if (btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses Unduhan...';
                        }
                    });
                }
            });
        </script>
    @endpush
@endsection
