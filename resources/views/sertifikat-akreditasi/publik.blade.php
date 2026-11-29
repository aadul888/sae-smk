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
        <section class="hero" style="grid-template-columns: 1fr 360px; align-items: stretch;">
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

            <div class="card" style="padding: var(--space-8); display: flex; flex-direction: column; gap: var(--space-6);">
                <div style="display: flex; align-items: center; gap: var(--space-6);">
                    @if ($logo)
                        <img src="{{ $logo }}" alt="Logo {{ $namaSekolah }}" style="width: 48px; height: 48px; object-fit: contain;">
                    @else
                        <div style="width: 48px; height: 48px; border-radius: var(--radius-lg); background: rgba(59, 130, 246, 0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl);">
                            <i class="fas fa-school"></i>
                        </div>
                    @endif
                    <div>
                        <div style="font-size: var(--text-md); font-weight: 800; color: var(--text-main);">{{ $namaSekolah }}</div>
                        <div style="font-size: var(--text-xs); color: var(--text-muted);">
                            @if ($npsn) NPSN: {{ $npsn }} @else Arsip Sertifikat Akreditasi @endif
                        </div>
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: var(--space-4);">
                    <div style="text-align: center; padding: var(--space-4); background: var(--input-bg); border-radius: var(--radius-md);">
                        <div style="font-size: var(--text-lg); font-weight: 800; color: var(--text-main);">{{ number_format($stats['total']) }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Sertifikat</div>
                    </div>
                    <div style="text-align: center; padding: var(--space-4); background: var(--input-bg); border-radius: var(--radius-md);">
                        <div style="font-size: var(--text-lg); font-weight: 800; color: var(--text-main);">{{ number_format($stats['diunduh']) }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Unduhan</div>
                    </div>
                    <div style="text-align: center; padding: var(--space-4); background: var(--input-bg); border-radius: var(--radius-md);">
                        <div style="font-size: var(--text-lg); font-weight: 800; color: var(--text-main);">{{ $stats['peringkat'] }}</div>
                        <div style="font-size: var(--text-2xs); color: var(--text-muted);">Peringkat</div>
                    </div>
                </div>
            </div>
        </section>

        {{-- ===== Pencarian ===== --}}
        <div class="card-nisn" style="margin-bottom: var(--space-10);">
            <div class="card-nisn-head">
                <span class="card-nisn-title"><i class="fas fa-magnifying-glass text-primary"></i> Cari Sertifikat Akreditasi</span>
            </div>
            <p style="font-size: var(--text-sm); color: var(--text-muted); margin-bottom: var(--space-6);">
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
                <div style="margin-top: var(--space-6); font-size: var(--text-sm); color: var(--text-muted);">
                    @if ($sertifikat->isEmpty())
                        <i class="fas fa-circle-info" style="color: var(--primary);"></i>
                        Tidak ada sertifikat akreditasi yang berlaku untuk tahun lulus <strong>{{ $tahunLulusInput }}</strong>.
                        Coba tahun lain atau hubungi Tata Usaha sekolah.
                    @else
                        <i class="fas fa-circle-check" style="color: var(--success);"></i>
                        Ditemukan <strong>{{ $sertifikat->count() }}</strong> sertifikat untuk tahun lulus <strong>{{ $tahunLulusInput }}</strong>.
                    @endif
                </div>
            @endif
        </div>

        {{-- ===== Hasil ===== --}}
        @if ($sertifikat->isEmpty())
            @if (empty($tahunLulusInput))
                <div class="card" style="padding: var(--space-12) var(--space-8); text-align: center;">
                    <i class="fas fa-magnifying-glass" style="font-size: var(--text-3xl); color: var(--text-muted); opacity: 0.5; margin-bottom: var(--space-4); display: block;"></i>
                    <div style="font-size: var(--text-md); font-weight: 700; color: var(--text-main); margin-bottom: var(--space-2);">Mulai Pencarian</div>
                    <div style="font-size: var(--text-sm); color: var(--text-muted);">Masukkan tahun lulus Anda pada kolom pencarian di atas.</div>
                </div>
            @endif
        @else
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: var(--space-4); margin-bottom: var(--space-6);">
                <h2 style="font-size: var(--text-xl); font-weight: 800; color: var(--text-main); margin: 0;">
                    @if (!empty($tahunLulusInput)) Hasil Pencarian @else Daftar Sertifikat Akreditasi @endif
                </h2>
                <span style="font-size: var(--text-xs); font-weight: 700; color: var(--primary); background: rgba(59, 130, 246, 0.1); padding: 4px 12px; border-radius: var(--radius-pill);">
                    <i class="fas fa-folder-open"></i> {{ $sertifikat->count() }} berkas
                </span>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-8); margin-bottom: var(--space-10);">
                @foreach ($sertifikat as $item)
                    @php $badge = $item->peringkat_badge; @endphp
                    <div class="card" style="padding: var(--space-8); display: flex; flex-direction: column; gap: var(--space-6);">
                        <div style="display: flex; align-items: center; justify-content: space-between; gap: var(--space-4);">
                            <div style="width: 40px; height: 40px; border-radius: var(--radius-lg); background: rgba(245, 158, 11, 0.12); color: var(--warning); display: flex; align-items: center; justify-content: center; font-size: var(--text-lg); flex-shrink: 0;">
                                <i class="fas fa-certificate"></i>
                            </div>
                            <span style="padding: 4px 12px; border-radius: var(--radius-pill); font-size: var(--text-xs); font-weight: 800; background: {{ $badge['bg'] }}; color: {{ $badge['color'] }};">
                                {{ $badge['label'] }}
                            </span>
                        </div>

                        <h3 style="font-size: var(--text-md); font-weight: 800; color: var(--text-main); margin: 0; line-height: 1.4;">{{ $item->judul }}</h3>

                        <div style="display: flex; flex-direction: column; gap: 6px; font-size: var(--text-xs); color: var(--text-muted);">
                            @if ($item->nomor_sertifikat)
                                <span><i class="fas fa-hashtag" style="color: var(--primary); width: 14px; text-align: center;"></i> {{ $item->nomor_sertifikat }}</span>
                            @endif
                            <span><i class="fas fa-building-columns" style="color: var(--primary); width: 14px; text-align: center;"></i> {{ $item->lembaga ?: 'BAN-S/M' }}</span>
                            @if ($item->tahun_akreditasi)
                                <span><i class="fas fa-calendar" style="color: var(--primary); width: 14px; text-align: center;"></i> Akreditasi Tahun {{ $item->tahun_akreditasi }}</span>
                            @endif
                            <span><i class="fas fa-hourglass-half" style="color: var(--primary); width: 14px; text-align: center;"></i> Berlaku: {{ $item->masa_berlaku_label }}</span>
                            <span><i class="fas fa-file" style="color: var(--primary); width: 14px; text-align: center;"></i> {{ $item->ukuran_label }}</span>
                        </div>

                        @if ($item->keterangan)
                            <p style="font-size: var(--text-sm); color: var(--text-muted); line-height: 1.6; margin: 0;">{{ $item->keterangan }}</p>
                        @endif

                        <div style="display: flex; align-items: center; justify-content: space-between; gap: var(--space-4); flex-wrap: wrap; padding-top: var(--space-6); border-top: 1px solid var(--border-color); margin-top: auto;">
                            <span style="font-size: var(--text-xs); color: var(--text-muted); display: inline-flex; align-items: center; gap: 6px;">
                                <i class="fas fa-download"></i> {{ number_format($item->diunduh) }} unduhan
                            </span>
                            <a href="{{ route('sertifikat-akreditasi.download', $item->id) }}" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: var(--space-4); padding: 8px 16px; font-size: var(--text-sm); border-radius: var(--radius-lg); white-space: nowrap;">
                                <i class="fas fa-download"></i> Unduh
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        <div class="card" style="padding: var(--space-8); margin-bottom: var(--space-12);">
            <div style="display: flex; align-items: flex-start; gap: var(--space-4); color: var(--text-muted); font-size: var(--text-sm); line-height: 1.6;">
                <i class="fas fa-circle-info" style="color: var(--primary); margin-top: 3px;"></i>
                <div>
                    <strong style="color: var(--text-main);">Catatan:</strong> Sertifikat akreditasi diterbitkan oleh Badan Akreditasi Nasional
                    Sekolah/Madrasah (BAN-S/M) dan berlaku pada rentang waktu tertentu. Apabila berkas tidak
                    dapat diunduh atau terdapat kekeliruan data, silakan hubungi Tata Usaha {{ $namaSekolah }}.
                </div>
            </div>
        </div>
    </div>
@endsection