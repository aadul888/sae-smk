{{-- Partial: blok tanda tangan dokumen cetak perpustakaan. --}}
@php
    $kepalaSekolah = $kepalaSekolah ?? \DB::table('gtk')
        ->where(function ($w) {
            $w->where('jenis_ptk_id_str', 'like', '%Kepala Sekolah%')
              ->orWhere('jabatan_ptk_id_str', 'like', '%Kepala Sekolah%');
        })->first();
    $pustakawan = $pustakawan ?? \DB::table('ptk_tugas_tambahan as ptt')
        ->join('ref_tugas_tambahan as rtt', 'ptt.tugas_tambahan_id', '=', 'rtt.id')
        ->join('gtk', 'ptt.ptk_id', '=', 'gtk.ptk_id')
        ->where('rtt.kode', 'PUSTAKAWAN')
        ->where('ptt.is_active', true)
        ->select('gtk.ptk_id', 'gtk.nama', 'gtk.nip')
        ->first();

    $metaGtk = app(\App\Services\GtkMetaService::class);
    $namaKepala = $metaGtk->namaLengkapPtk($kepalaSekolah->nama ?? null, $kepalaSekolah->ptk_id ?? null);
    $namaPustakawan = $metaGtk->namaLengkapPtk($pustakawan->nama ?? null, $pustakawan->ptk_id ?? null);
@endphp

<table style="width: 100%; border: none; font-size: 9pt; text-align: center; margin-top: 22px;">
    <tr>
        <td style="width: 50%; vertical-align: top;">
            Mengetahui,<br>
            <strong>Kepala Sekolah</strong>
            <div style="height: 48px;"></div>
            <strong><u>{{ $namaKepala ?: '( .............................................. )' }}</u></strong><br>
            <span>NIP. {{ $kepalaSekolah->nip ?? '......................' }}</span>
        </td>
        <td style="width: 50%; vertical-align: top;">
            {{ config('app.kota_sekolah', 'Sekolah') }}, {{ now()->translatedFormat('d F Y') }}<br>
            <strong>Pustakawan / Pengelola Perpustakaan</strong>
            <div style="height: 48px;"></div>
            <strong><u>{{ $namaPustakawan ?: '( .............................................. )' }}</u></strong><br>
            <span>NIP. {{ $pustakawan->nip ?? '......................' }}</span>
        </td>
    </tr>
</table>
