@php
    $infoRole = $infoRole ?? 'semua';
    $infoItems = collect();
    try {
        $infoItems = \App\Models\Pengumuman::forUserRole($infoRole)->take(1)->get();
    } catch (\Throwable $e) {
        $infoItems = collect();
    }
    $infoSekolah = null;
    try {
        $infoSekolah = \Illuminate\Support\Facades\DB::table('sekolah')
            ->select('nama', 'alamat_jalan', 'desa_kelurahan', 'kecamatan', 'kabupaten_kota', 'nomor_telepon', 'website')
            ->first();
    } catch (\Throwable $e) {
        $infoSekolah = null;
    }
@endphp
<div class="dash-slide dash-slide-info" data-slide>
    @forelse ($infoItems as $info)
        @php
            $infoText = trim(preg_replace('/\s+/', ' ', strip_tags(html_entity_decode((string) $info->isi))));
            $infoExcerpt = \Illuminate\Support\Str::limit($infoText, 190);
            $infoDate = $info->created_at
                ? \Illuminate\Support\Carbon::parse($info->created_at)->format('d/m/Y H:i')
                : null;
            $infoAuthor = trim((string) ($info->penulis_nama ?? '')) ?: 'Sekolah';
        @endphp
        <div class="dash-slide-info-item">
            <span class="badge badge-info dash-slide-badge">
                <i class="fas fa-bullhorn"></i> Informasi Sekolah
            </span>
            <div class="dash-slide-title">{{ $info->judul }}</div>
            <p class="dash-slide-desc">{{ $infoExcerpt }}</p>
            <div class="dash-slide-info-meta">
                @if ($infoDate)
                    <span class="dash-slide-info-date">
                        <i class="fas fa-calendar-day"></i> {{ $infoDate }}
                    </span>
                @endif
                <span class="dash-slide-info-date">
                    <i class="fas fa-user-pen"></i> {{ $infoAuthor }}
                </span>
            </div>
        </div>
    @empty
        <div class="dash-slide-info-item">
            <span class="badge badge-info dash-slide-badge">
                <i class="fas fa-school"></i> Informasi Sekolah
            </span>
            <div class="dash-slide-title">{{ $infoSekolah->nama ?? 'Informasi Sekolah' }}</div>
            <p class="dash-slide-desc">
                Belum ada informasi terbaru dari sekolah.
                @if (!empty($infoSekolah?->alamat_jalan))
                    {{ $infoSekolah->alamat_jalan }}, {{ $infoSekolah->desa_kelurahan ?? '' }} {{ $infoSekolah->kecamatan ?? '' }}
                @endif
                @if (!empty($infoSekolah?->nomor_telepon))
                    &bull; Telp {{ $infoSekolah->nomor_telepon }}
                @endif
            </p>
        </div>
    @endforelse
    <a href="{{ route('dashboard.informasi.index') }}" class="dash-slide-more"
        title="Semua Info" aria-label="Semua informasi sekolah">
        <i class="fas fa-arrow-right" aria-hidden="true"></i>
    </a>
</div>
