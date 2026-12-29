{{-- TAB DUK: Daftar Urut Kepangkatan --}}
<div style="padding: 12px 18px; border-bottom: 1px solid var(--border-color); background: rgba(99,102,241,0.06); font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); line-height: 1.5;">
    <i class="fas fa-circle-info text-primary me-1"></i>
    <strong>Kepala Sekolah</strong> ditempatkan pada urutan nomor 1. Selanjutnya diurutkan per kelompok status:
    <strong>PNS</strong> &rarr; <strong>PPPK</strong> &rarr; <strong>PPPK Paruh Waktu (PPPK PW)</strong> &rarr;
    <strong>Non-ASN</strong>, lalu berdasarkan pendidikan tertinggi, pangkat/golongan, TMT, jabatan, masa kerja, dan
    usia sesuai pedoman <strong>PP No. 15 Tahun 1979</strong> tentang Daftar Urut Kepangkatan Pegawai Negeri Sipil.
</div>

<div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
    <table class="table table-pd" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
        <thead>
            <tr style="border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.02);">
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 60px; text-align: center;">
                    No</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Nama Pegawai</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Pangkat / Golongan</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Masa Kerja</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Jabatan</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Pendidikan</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">
                    Usia</th>
                <th
                    style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">
                    Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($dukList as $idx => $row)
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td data-label="No"
                        style="padding: 12px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-muted); text-align: center;">
                        <strong>{{ $dukList->firstItem() + $idx }}</strong>
                    </td>
                    <td data-label="Nama Pegawai" style="padding: 12px 18px;">
                        <div style="font-weight: 700; color: var(--text-color); font-size: var(--text-base, 0.875rem);">
                            {{ $row->nama }}</div>
                        <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                            NIP: {{ $row->nip ?: '-' }}
                        </div>
                    </td>
                    <td data-label="Pangkat / Golongan" style="padding: 12px 18px;">
                        <span class="badge-compact"
                            style="background: rgba(99,102,241,0.1); color: var(--primary);">{{ $row->pangkat }}</span>
                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">
                            TMT: {{ $row->tmt_pangkat ? \Carbon\Carbon::parse($row->tmt_pangkat)->format('d/m/Y') : '-' }}
                        </div>
                    </td>
                    <td data-label="Masa Kerja"
                        style="padding: 12px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                        {{ $row->masa_kerja }}
                    </td>
                    <td data-label="Jabatan"
                        style="padding: 12px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                        {{ $row->jabatan }}
                    </td>
                    <td data-label="Pendidikan"
                        style="padding: 12px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                        {{ $row->pendidikan }}
                    </td>
                    <td data-label="Usia"
                        style="padding: 12px 18px; font-size: var(--text-base, 0.875rem); color: var(--text-color); text-align: center;">
                        {{ $row->usia !== null ? $row->usia . ' th' : '-' }}
                    </td>
                    <td data-label="Status" style="padding: 12px 18px;">
                        <span class="badge-compact"
                            style="background: rgba(6,182,212,0.12); color: var(--accent);">{{ $row->status }}</span>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 36px 16px; color: var(--text-muted);">
                        <i class="fas fa-layer-group mb-2"
                            style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5; display: block;"></i>
                        <div>Belum ada data pegawai yang sesuai untuk Daftar Urut Kepangkatan.</div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@if ($dukList->hasPages())
    <div class="datatable-footer">
        @include('partials.datatable-pagination', ['paginator' => $dukList])
    </div>
@endif
