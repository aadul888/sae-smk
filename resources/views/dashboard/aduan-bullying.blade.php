@extends('layouts.dashboard')

@section('title', 'Aduan Bullying - SAE')
@section('dash_title', 'Aduan Bullying')

@section('content')
    <div class="dash-content-inner">
        <div class="dash-banner">
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    Aduan Bullying / Perundungan
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    Laporkan tindak perundungan kepada Kesiswaan dan Guru BK (BP/BK). Identitas dapat dirahasiakan.
                </p>
            </div>
            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                @if ($canManage)
                    <a href="{{ route('dashboard.kesiswaan.aduan.index') }}" class="btn btn-outline"
                        style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                        title="Kelola Semua Aduan" aria-label="Kelola Semua Aduan">
                        <i class="fas fa-list-check"></i>
                    </a>
                @endif
                <button type="button" class="btn btn-primary" data-open-modal="modalAduanBullying"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    title="Buat Aduan Baru" aria-label="Buat Aduan Baru">
                    <i class="fas fa-plus"></i>
                </button>
            </div>
        </div>

        <div class="card" style="padding: 16px; border-radius: var(--radius-xl, 16px);">
            <div style="font-weight: 800; color: var(--text-color); margin-bottom: 12px;">Aduan Saya</div>
            <div class="table-responsive-stack" style="overflow-x: auto;">
                <table class="table table-pd mb-0" style="width: 100%; border-collapse: collapse; font-size: var(--text-sm, 0.8125rem);">
                    <thead>
                        <tr style="background: var(--bg-hover); border-bottom: 1px solid var(--border-color);">
                            <th style="padding: 8px 10px;">Kode / Tanggal</th>
                            <th style="padding: 8px 10px;">Jenis</th>
                            <th style="padding: 8px 10px;">Korban / Terlapor</th>
                            <th style="padding: 8px 10px;">Kronologi</th>
                            <th style="padding: 8px 10px;">Status &amp; Tindak Lanjut</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($list as $row)
                            @php
                                $badge = match ($row->status) {
                                    'ditangani' => 'badge-info',
                                    'selesai' => 'badge-success',
                                    'ditolak' => 'badge-danger',
                                    default => 'badge-warning',
                                };
                            @endphp
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 8px 10px;">
                                    <div style="font-weight: 700; color: var(--text-color);">{{ $row->kode ?: 'ADU-' . $row->id }}</div>
                                    <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">{{ \Carbon\Carbon::parse($row->created_at)->format('d/m/Y H:i') }}</div>
                                </td>
                                <td style="padding: 8px 10px;">{{ $jenisList[$row->jenis] ?? $row->jenis }}</td>
                                <td style="padding: 8px 10px;">
                                    <div>Korban: {{ $row->korban_nama ?: '-' }} {{ $row->korban_kelas ? '(' . $row->korban_kelas . ')' : '' }}</div>
                                    <div style="color: var(--text-muted);">Terlapor: {{ $row->terlapor_nama ?: '-' }} {{ $row->terlapor_kelas ? '(' . $row->terlapor_kelas . ')' : '' }}</div>
                                </td>
                                <td style="padding: 8px 10px; max-width: 320px;">
                                    <div>{{ \Illuminate\Support\Str::limit($row->kronologi, 140) }}</div>
                                    @if ($row->tanggal_kejadian)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Kejadian: {{ \Carbon\Carbon::parse($row->tanggal_kejadian)->format('d/m/Y') }} {{ $row->lokasi ? '· ' . $row->lokasi : '' }}</div>
                                    @endif
                                </td>
                                <td style="padding: 8px 10px;">
                                    <span class="badge {{ $badge }}">{{ ucfirst($row->status) }}</span>
                                    @if ($row->penanganan_catatan)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 4px;">{{ $row->penanganan_catatan }}</div>
                                    @endif
                                    @if ($row->tindak_lanjut)
                                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-color); margin-top: 4px;">Tindak lanjut: {{ $row->tindak_lanjut }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" style="padding: 24px; text-align: center; color: var(--text-muted);">Belum ada aduan yang Anda kirim.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top: 12px;">{{ $list->links() }}</div>
        </div>
    </div>

    {{-- Modal Form Aduan --}}
    <div id="modalAduanBullying" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 680px; max-height: 92vh; overflow-y: auto; padding: 22px; border-radius: var(--radius-lg, 12px);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
                <h3 style="margin: 0; font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color);">Form Aduan Bullying</h3>
                <button type="button" data-close-modal="modalAduanBullying" style="background: none; border: none; font-size: 1.4rem; color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>
            <form method="POST" action="{{ route('dashboard.aduan-bullying.store') }}" enctype="multipart/form-data">
                @csrf
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px;">
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Jenis Aduan <span style="color: var(--danger, #ef4444);">*</span></label>
                        <select name="jenis" class="form-control" required>
                            @foreach ($jenisList as $val => $lbl)
                                <option value="{{ $val }}" {{ $val === 'bullying' ? 'selected' : '' }}>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Kategori / Bentuk</label>
                        <input type="text" name="kategori" class="form-control" maxlength="100" placeholder="Contoh: ejekan, kekerasan fisik, online">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Tanggal Kejadian <span style="color: var(--danger, #ef4444);">*</span></label>
                        <input type="date" name="tanggal_kejadian" class="form-control" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Lokasi Kejadian</label>
                        <input type="text" name="lokasi" class="form-control" maxlength="200" placeholder="Contoh: kelas XI TKJ, kantin, media sosial">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nama Korban</label>
                        <input type="text" name="korban_nama" class="form-control" maxlength="200">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Kelas Korban</label>
                        <input type="text" name="korban_kelas" class="form-control" maxlength="100">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Nama Terlapor</label>
                        <input type="text" name="terlapor_nama" class="form-control" maxlength="200">
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Kelas Terlapor</label>
                        <input type="text" name="terlapor_kelas" class="form-control" maxlength="100">
                    </div>
                    <div style="grid-column: 1 / -1;">
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Kronologi Kejadian <span style="color: var(--danger, #ef4444);">*</span></label>
                        <textarea name="kronologi" class="form-control" rows="4" required maxlength="5000" placeholder="Ceritakan kejadian secara jelas: waktu, tempat, pihak yang terlibat, dan apa yang terjadi."></textarea>
                    </div>
                    <div>
                        <label style="display:block;font-size:var(--text-sm);font-weight:600;margin-bottom:4px;">Bukti (opsional)</label>
                        <input type="file" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <small style="color: var(--text-muted); font-size: var(--text-xs, 0.75rem);">JPG/PNG/PDF, maks 5 MB</small>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px; padding-top: 22px;">
                        <input type="checkbox" name="anonim" value="1" id="aduanAnonim" style="width: 18px; height: 18px;">
                        <label for="aduanAnonim" style="font-size: var(--text-sm); color: var(--text-color);">Kirim sebagai anonim (identitas pelapor disembunyikan)</label>
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 16px;">
                    <button type="button" class="btn btn-outline" data-close-modal="modalAduanBullying">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane me-1"></i> Kirim Aduan</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/kesiswaan-aduan.js') }}?v={{ file_exists(public_path('js/kesiswaan-aduan.js')) ? filemtime(public_path('js/kesiswaan-aduan.js')) : time() }}"></script>
@endpush
