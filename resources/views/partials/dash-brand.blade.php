@php
    $brandNamaSekolah = 'Sistem Aplikasi Edukasi';
    $brandLogoUrl = null;
    try {
        $brandSekolah = \Illuminate\Support\Facades\DB::table('sekolah')->select('nama')->first();
        if ($brandSekolah && !empty($brandSekolah->nama)) {
            $brandNamaSekolah = $brandSekolah->nama;
        }

        $brandMeta = \App\Models\SekolahMeta::query()
            ->whereNotNull('logo_path')
            ->where('logo_path', '!=', '')
            ->first();
        if ($brandMeta && !empty($brandMeta->logo_path)) {
            $brandLogoUrl = asset('storage/' . ltrim($brandMeta->logo_path, '/'));
        }

        // Fallback: pakai file logo sekolah terbaru yang sudah diunggah (bukan logo SAE).
        if (!$brandLogoUrl) {
            $logoDir = storage_path('app/public/assets/sekolah');
            $logoFiles = glob($logoDir . DIRECTORY_SEPARATOR . 'logo_sekolah_*') ?: [];
            if (!empty($logoFiles)) {
                usort($logoFiles, function ($a, $b) {
                    return (filemtime($b) <=> filemtime($a)) ?: strcmp($b, $a);
                });
                $brandLogoUrl = asset('storage/assets/sekolah/' . basename($logoFiles[0]));
            }
        }
    } catch (\Throwable $e) {
        // Pakai nilai bawaan bila data sekolah belum tersedia.
    }
@endphp
<div class="dash-brand" role="banner" aria-label="Identitas sekolah">
    @if ($brandLogoUrl)
        <img src="{{ $brandLogoUrl }}" alt="Logo {{ $brandNamaSekolah }}" class="dash-brand-logo">
    @else
        <span class="dash-brand-logo dash-brand-logo-fallback" aria-hidden="true"><i class="fas fa-school"></i></span>
    @endif
    <div class="dash-brand-text">
        <div class="dash-brand-name">{{ $brandNamaSekolah }}</div>
        <div class="dash-brand-sub">Sistem Aplikasi Edukasi</div>
    </div>
</div>
