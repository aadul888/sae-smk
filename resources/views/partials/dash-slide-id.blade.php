@php
    $isPelajar = ($cardType ?? 'pelajar') === 'pelajar';
    $cardLabel = $isPelajar ? 'Kartu Pelajar Digital' : 'Kartu Pegawai Digital';
    $openFn = $isPelajar ? 'openKartuPelajarModal' : 'openKartuPegawaiModal';
    $cardDesc = $isPelajar
        ? 'Kartu identitas resmi siswa berisi NISN, nama, dan foto. Gunakan untuk presensi, perpustakaan, serta layanan sekolah.'
        : 'Kartu identitas resmi pegawai berisi NIP/NUPTK, nama, dan foto. Gunakan untuk presensi, verifikasi, serta layanan sekolah.';
@endphp
<div class="dash-slide dash-slide-id" data-slide>
    <div class="dash-slide-id-body">
        <span class="badge badge-primary dash-slide-badge">
            <i class="fas {{ $isPelajar ? 'fa-id-card-clip' : 'fa-id-card' }}"></i> {{ $cardLabel }}
        </span>
        <div class="dash-slide-title">Lihat &amp; Cetak {{ $cardLabel }}</div>
        <p class="dash-slide-desc">{{ $cardDesc }}</p>
    </div>
    <button type="button" class="btn btn-primary dash-slide-cta"
        onclick="{{ $openFn }}('{{ $cardId }}')"
        title="Lihat / Cetak {{ $cardLabel }}" aria-label="Lihat / Cetak {{ $cardLabel }}">
        <i class="fas fa-id-card" aria-hidden="true"></i>
    </button>
</div>
