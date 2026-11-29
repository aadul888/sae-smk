@extends('layouts.app')

@php
    $namaSekolah = $sekolah->nama ?? 'Sekolah';
    $npsn = $sekolah->npsn ?? null;
    $logo = $sekolahMeta->logo_url ?? ($sekolah->logo_url ?? null);
@endphp

@section('title', 'Sertifikat Akreditasi — ' . $namaSekolah)
@section('meta_description', 'Cari dan unduh sertifikat akreditasi ' . $namaSekolah . ' berdasarkan tahun lulus.')

@section('content')
    <div class="container">
        {{-- ===== Hero ===== --}}
        <section class="hero" style="grid-template-columns: 1fr 320px; align-items: stretch;">
            <div>
                <span class="hero-kicker"><i class="fas fa-certificate"></i> Arsip Resmi Akreditasi Sekolah</span>
                <h1 class="hero-title">Sertifikat Akreditasi<br><span>{{ $namaSekolah }}</span></h1>
                <p class="hero-desc">
                    Alumni dapat mencari sertifikat akreditasi berdasarkan <strong>tahun lulus</strong>,
                    lalu mengunduh berkas resmi yang berlaku pada tahun tersebut. Tidak perlu masuk akun.
                </p>
                <div class="hero-badges">
                    <span class="tech-pill"><i class="fas fa-file-pdf"></i> Berkas Resmi</span>
                    <span class="tech-pill"><i class="fas fa-shield-halved"></i> Terverifikasi</span>
                    <span class="tech-pill"><i class="fas fa-clock"></i> Unduh Kapan Saja</span>
                </div>
            </div>

            <div class="card" style="padding: var(--space-6); display: flex; flex-direction: column; gap: var(--space-4);">
                <div style="display: flex; align-items: center; gap: var(--space-4);">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo {{ $namaSekolah }}" style="width: 40px; height: 40px; object-fit: contain;">
                    @else
                        <div style="width: 40px; height: 40px; border-radius: var(--radius-md); background: rgba(59, 130, 246, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-school"></i>
                        </div>
                    @endif
                    <div>
                        <div style="font-size: var(--text-sm); font-weight: 800; color: var(--text-main);">{{ $namaSekolah }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">@if ($npsn) NPSN: {{ $npsn }} @else Arsip Sertifikat @endif</div>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-3);">
                    <div style="text-align: center; padding: var(--space-3); background: var(--input-bg); border-radius: var(--radius-sm);">
                        <div style="font-size: var(--text-md); font-weight: 800; color: var(--text-main);">{{ number_format($stats['total']) }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Sertifikat</div>
                    </div>
                    <div style="text-align: center; padding: var(--space-3); background: var(--input-bg); border-radius: var(--radius-sm);">
                        <div style="font-size: var(--text-md); font-weight: 800; color: var(--text-main);">{{ number_format($stats['diunduh']) }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Unduhan</div>
                    </div>
                    <div style="text-align: center; padding: var(--space-3); background: var(--input-bg); border-radius: var(--radius-sm);">
                        <div style="font-size: var(--text-md); font-weight: 800; color: var(--text-main);">{{ $stats['peringkat'] }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Peringkat</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Pencarian ===== --}}
        <div class="card-nisn" style="margin-bottom: var(--space-8);">
            <div class="card-nisn-head">
                <span class="card-nisn-title"><i class="fas fa-magnifying-glass text-primary"></i> Cari Sertifikat Akreditasi</span>
            </div>
            <p style="font-size: var(--text-sm); color: var(--text-muted); margin-bottom: var(--space-4);">
                Masukkan tahun lulus Anda. Sertifikat yang berlaku pada tahun tersebut akan ditampilkan.
            </p>
            <form method="GET" action="{{ route('sertifikat-akreditasi.public') }}" class="filter-strip" style="margin-bottom: 0;">
                <input type="number" name="tahun_lulus" value="{{ $tahunLulusInput ?? '' }}"
                    class="filter-select" placeholder="Tahun lulus, contoh: {{ date('Y') }}"
                    min="1990" max="{{ date('Y') + 1 }}" style="flex: 2 1 200px;" inputmode="numeric" autocomplete="off">
                <button type="submit" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;">
                    <i class="fas fa-magnifying-glass"></i> Cari
                </button>
                @if (!empty($tahunLulusInput))
                    <a href="{{ route('sertifikat-akreditasi.public') }}" class="btn btn-outline" style="display: inline-flex; align-items: center; gap: 8px; white-space: nowrap;">
                        <i class="fas fa-rotate-left"></i> Reset
                    </a>
                @endif
            </form>

            @if (!empty($tahunLulusInput))
                <div style="margin-top: var(--space-4); font-size: var(--text-sm); color: var(--text-muted);">
                    @if ($sertifikat->isEmpty())
                        <i class="fas fa-circle-info" style="color: var(--primary);"></i>
                        Tidak ada sertifikat akreditasi yang berlaku untuk tahun lulus <strong>{{ $tahunLulusInput }}</strong>.
                    @else
                        <i class="fas fa-circle-check" style="color: var(--success);"></i>
                        Ditemukan <strong>{{ $sertifikat->count() }}</strong> sertifikat untuk tahun lulus <strong>{{ $tahunLulusInput }}</strong>.
                    @endif
                </div>
            @endif
        </div>

        {{-- ===== Hasil (ringkas) ===== --}}
        @if ($sertifikat->isEmpty())
            @if (empty($tahunLulusInput))
                <div class="card" style="padding: var(--space-10) var(--space-8); text-align: center;">
                    <i class="fas fa-magnifying-glass" style="font-size: var(--text-2xl); color: var(--text-muted); opacity: 0.5; margin-bottom: var(--space-3); display: block;"></i>
                    <div style="font-size: var(--text-md); font-weight: 700; color: var(--text-main); margin-bottom: var(--space-2);">Mulai Pencarian</div>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">Masukkan tahun lulus Anda pada kolom pencarian di atas.</div>
                </div>
            @endif
        @else
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: var(--space-3); margin-bottom: var(--space-4);">
                <h2 style="font-size: var(--text-lg); font-weight: 800; color: var(--text-main); margin: 0;">
                    @if (!empty($tahunLulusInput)) Hasil Pencarian @else Daftar Sertifikat @endif
                </h2>
                <span style="font-size: var(--text-xs); font-weight: 700; color: var(--primary); background: rgba(59, 130, 246, 0.1); padding: 4px 10px; border-radius: var(--radius-pill);">
                    {{ $sertifikat->count() }} berkas
                </span>
            </div>

            <div style="display: flex; flex-direction: column; gap: var(--space-4); margin-bottom: var(--space-10);">
                @foreach ($sertifikat as $item)
                    @php $badge = $item->peringkat_badge; @endphp
                    <div class="card" style="padding: var(--space-4); display: flex; align-items: center; gap: var(--space-4); flex-wrap: wrap;">
                        {{-- Thumbnail --}}
                        <div style="width: 64px; height: 64px; flex-shrink: 0; border-radius: var(--radius-md); overflow: hidden; background: var(--input-bg); display: flex; align-items: center; justify-content: center; border: 1px solid var(--border-color);">
                            @if ($item->thumbnail_url)
                                <img src="{{ $item->thumbnail_url }}" alt="Thumbnail {{ $item->judul }}" style="width: 100%; height: 100%; object-fit: cover;">
                            @else
                                <i class="fas fa-file-pdf" style="font-size: var(--text-2xl); color: var(--danger);"></i>
                            @endif
                        </div>

                        {{-- Ringkas --}}
                        <div style="flex: 1 1 200px; min-width: 0;">
                            <div style="display: flex; align-items: center; gap: var(--space-3); flex-wrap: wrap; margin-bottom: 2px;">
                                <h3 style="font-size: var(--text-sm); font-weight: 800; color: var(--text-main); margin: 0; line-height: 1.3;">{{ $item->judul }}</h3>
                                <span style="padding: 2px 8px; border-radius: var(--radius-pill); font-size: var(--text-2xs); font-weight: 800; background: {{ $badge['bg'] }}; color: {{ $badge['color'] }};">
                                    {{ $badge['label'] }}
                                </span>
                            </div>
                            <div style="font-size: var(--text-2xs); color: var(--text-muted);">
                                {{ $item->lembaga ?: 'BAN-S/M' }}
                                @if ($item->tahun_akreditasi) &bull; Tahun {{ $item->tahun_akreditasi }} @endif
                                &bull; {{ $item->ukuran_label }}
                            </div>
                        </div>

                        {{-- Aksi --}}
                        <div style="display: flex; align-items: center; gap: var(--space-3); flex-shrink: 0;">
                            <details style="position: relative;">
                                <summary style="list-style: none; cursor: pointer; font-size: var(--text-xs); color: var(--primary); font-weight: 600; padding: 6px 10px; border-radius: var(--radius-md); border: 1px solid var(--border-color); background: var(--input-bg);">
                                    <i class="fas fa-circle-info"></i> Detail
                                </summary>
                                <div style="position: absolute; right: 0; top: calc(100% + 6px); z-index: 20; min-width: 260px; max-width: 320px; padding: var(--space-6); background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); box-shadow: 0 8px 24px rgba(0,0,0,0.15); font-size: var(--text-xs); color: var(--text-muted); line-height: 1.6;">
                                    @if ($item->nomor_sertifikat)
                                        <div><strong style="color: var(--text-main);">Nomor:</strong> {{ $item->nomor_sertifikat }}</div>
                                    @endif
                                    <div><strong style="color: var(--text-main);">Berlaku:</strong> {{ $item->masa_berlaku_label }}</div>
                                    @if ($item->keterangan)
                                        <div style="margin-top: 4px;">{{ $item->keterangan }}</div>
                                    @endif
                                    <div style="margin-top: 4px;"><strong style="color: var(--text-main);">Unduhan:</strong> {{ number_format($item->diunduh) }}</div>
                                </div>
                            </details>
                            <a href="{{ route('sertifikat-akreditasi.download', $item->id) }}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: var(--text-xs); border-radius: var(--radius-md); white-space: nowrap;">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="card" style="padding: var(--space-6); margin-bottom: var(--space-10);">
            <div style="display: flex; align-items: flex-start; gap: var(--space-3); color: var(--text-muted); font-size: var(--text-xs); line-height: 1.6;">
                <i class="fas fa-circle-info" style="color: var(--primary); margin-top: 2px;"></i>
                <div>
                    <strong style="color: var(--text-main);">Catatan:</strong> Sertifikat akreditasi diterbitkan oleh BAN-S/M dan berlaku pada rentang waktu tertentu.
                    Apabila berkas tidak dapat diunduh, hubungi Tata Usaha {{ $namaSekolah }}.
                </div>
            </div>
        </div>
    </div>
@endsection