    <!-- MODAL 1: ATURAN TATA TERTIB -->
    <div id="modalTataTertib" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 500px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Tambah Aturan Tata
                    Tertib</h3>
                <button type="button" class="close-modal" data-target="#modalTataTertib"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formTataTertib" method="POST"
                action="{{ route('dashboard.kesiswaan.kedisiplinan.tatib.store') }}"
                data-next-kode-url="{{ route('dashboard.kesiswaan.kedisiplinan.tatib.next_kode') }}">
                @csrf
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Kode
                            Aturan <small style="font-weight: 500; color: var(--primary);">(Otomatis)</small></label>
                        <input type="text" id="inputTatibKode" name="kode" class="form-control" placeholder="Otomatis"
                            style="width: 100%; border-radius: var(--radius-md, 8px); font-family: monospace; font-weight: 700;">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tingkat
                            <span class="text-danger">*</span></label>
                        <select name="tingkat" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="ringan">Ringan</option>
                            <option value="sedang">Sedang</option>
                            <option value="berat">Berat</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Kategori
                            <span class="text-danger">*</span></label>
                        <select id="selectTatibKategori" name="kategori" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="kerapian">Kerapian</option>
                            <option value="kehadiran">Kehadiran</option>
                            <option value="perilaku">Perilaku</option>
                            <option value="larangan_berat">Larangan Berat</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Uraian
                        Pelanggaran <span class="text-danger">*</span></label>
                    <input type="text" name="nama_aturan" class="form-control"
                        placeholder="Tuliskan nama pelanggaran" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: grid; grid-template-columns: 100px 1fr; gap: 12px; margin-bottom: 18px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Poin
                            <span class="text-danger">*</span></label>
                        <input type="number" name="bobot_poin" class="form-control" value="5" min="1"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Sanksi
                            Rekomendasi</label>
                        <input type="text" name="sanksi_rekomendasi" class="form-control"
                            placeholder="Contoh: Teguran lisan" style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalTataTertib"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Aturan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: CATAT PELANGGARAN POIN -->
    <div id="modalPoin" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 560px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-triangle-exclamation text-danger"></i> Catat Pelanggaran Poin Siswa
                </h3>
                <button type="button" class="close-modal" data-target="#modalPoin"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formPoin" method="POST"
                action="{{ route('dashboard.kesiswaan.kedisiplinan.pelanggaran.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Pilih
                        Siswa <span class="text-danger">*</span></label>
                    <input type="search" id="poinSiswaLookup" class="form-control"
                        placeholder="Cari nama, NISN, atau NIPD..." autocomplete="off"
                        data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="siswa"
                        data-people-target="#poinSiswaId" data-people-require-selection="true" required
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <input type="hidden" id="poinSiswaId" name="peserta_didik_id">
                </div>
                <!-- Aturan Tata Tertib (Bisa Pilih Multi Aturan dengan Pencarian Ketik) -->
                <div class="form-group" style="margin-bottom: 14px; position: relative;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label
                            style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin: 0;">Aturan Tata Tertib (Bisa > 1 Aturan) <span class="text-danger">*</span></label>
                        <span id="poin_tatib_total_label" style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--danger, #ef4444);">0 Poin Terpilih</span>
                    </div>
                    <input type="search" id="poin_tatib_search" class="form-control"
                        placeholder="Ketik kode atau nama aturan untuk menambahkan..." autocomplete="off"
                        data-search-url="{{ route('dashboard.kesiswaan.kedisiplinan.tatib.search') }}"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">

                    <!-- Dropdown Hasil Pencarian Aturan -->
                    <div id="poin_tatib_results"
                        style="display: none; position: absolute; left: 0; right: 0; top: 100%; background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); box-shadow: 0 4px 16px rgba(0,0,0,0.15); max-height: 220px; overflow-y: auto; z-index: 1000; margin-top: 4px;">
                    </div>

                    <!-- Container Daftar Aturan Terpilih (Chips / Tags Multi Aturan) -->
                    <div id="poin_tatib_selected_container"
                        style="display: flex; flex-direction: column; gap: 6px; margin-top: 8px;">
                    </div>
                    <!-- Hidden input penampung array ID -->
                    <div id="poin_tatib_hidden_inputs"></div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Kejadian <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_kejadian" class="form-control" value="{{ date('Y-m-d') }}"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tempat
                            Kejadian</label>
                        <input type="text" name="tempat_kejadian" class="form-control"
                            placeholder="Contoh: Depan Gerbang / Kantin" style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Keterangan
                        / Catatan Tambahan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Rincian kronologi singkat"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Unggah
                        Foto Bukti (Opsional)</label>
                    <input type="file" name="foto_bukti" class="form-control" accept="image/*"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalPoin"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary"
                        style="border-radius: var(--radius-md, 8px); background: var(--danger, #ef4444); border-color: var(--danger, #ef4444);"><i
                            class="fas fa-save"></i> Catat Poin</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: PEMBINAAN SISWA -->
    <div id="modalPembinaan" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 520px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Catat Sesi Pembinaan
                    Konseling</h3>
                <button type="button" class="close-modal" data-target="#modalPembinaan"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formPembinaan" method="POST"
                action="{{ route('dashboard.kesiswaan.kedisiplinan.pembinaan.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin: 0;">
                            Pilih Siswa (Dari Kasus Poin &amp; Sanggah) <span class="text-danger">*</span>
                        </label>
                        <span style="font-size: var(--text-2xs, 0.7rem); color: var(--text-muted);">{{ count($siswaPoinList ?? []) }} siswa terdata</span>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <input type="search" id="pembinaanSiswaSearch" class="form-control"
                            placeholder="Ketik untuk mencari / filter nama atau NISN siswa..." autocomplete="off"
                            style="width: 100%; font-size: var(--text-xs, 0.75rem); padding: 7px 12px; border-radius: var(--radius-md, 8px);">
                        <select id="pembinaanSiswaSelect" name="peserta_didik_id" class="form-control" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="">-- Pilih Siswa yang Memiliki Kasus Pelanggaran --</option>
                            @foreach ($siswaPoinList ?? [] as $sp)
                                <option value="{{ $sp->peserta_didik_id }}"
                                    data-nama="{{ strtolower($sp->nama) }}"
                                    data-nisn="{{ $sp->nisn }}"
                                    data-aturan="{{ $sp->nama_aturan }}"
                                    data-poin="{{ $sp->poin }}">
                                    {{ $sp->nama }} [{{ $sp->rombel_nama ?? 'Siswa' }}] &bull; {{ $sp->nama_aturan }} (+{{ $sp->poin }} Poin)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="pembinaanSiswaDetail" style="margin-top: 6px; font-size: var(--text-xs, 0.75rem); color: #059669; display: none;"></div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Pembinaan <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_pembinaan" class="form-control" value="{{ date('Y-m-d') }}"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Bentuk
                            Pembinaan <span class="text-danger">*</span></label>
                        <select name="bentuk_pembinaan" class="form-control" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="Konseling Individual BK">Konseling Individual BK</option>
                            <option value="Peringatan Lisan & Refleksi">Peringatan Lisan & Refleksi</option>
                            <option value="Surat Perjanjian Bermaterai">Surat Perjanjian Bermaterai</option>
                            <option value="Restorative Justice / Kerja Sosial">Restorative Justice / Kerja Sosial</option>
                        </select>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Hasil
                        / Komitmen Siswa <span class="text-danger">*</span></label>
                    <textarea name="hasil_pembinaan" class="form-control" rows="3"
                        placeholder="Tuliskan hasil sesi konseling dan komitmen siswa..." required
                        style="width: 100%; border-radius: var(--radius-md, 8px);"></textarea>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Status
                            Kasus <span class="text-danger">*</span></label>
                        <select name="status" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="selesai">Selesai / Tuntas</option>
                            <option value="proses">Masih Dalam Pemantauan</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">File
                            Surat Perjanjian (Jika Ada)</label>
                        <input type="file" name="surat_perjanjian_file" class="form-control" accept=".pdf,image/*"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalPembinaan"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-save"></i> Simpan Pembinaan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 4: PEMANGGILAN ORANG TUA / WALI -->
    <div id="modalPanggilan" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 520px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <h3 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">Terbitkan Surat
                    Panggilan Orang Tua</h3>
                <button type="button" class="close-modal" data-target="#modalPanggilan"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup"><i
                        class="fas fa-times"></i></button>
            </div>
            <form id="formPanggilan" method="POST"
                action="{{ route('dashboard.kesiswaan.kedisiplinan.panggilan-wali.store') }}">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 6px;">
                        <label style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin: 0;">
                            Pilih Siswa (Dari Kasus Poin &amp; Sanggah) <span class="text-danger">*</span>
                        </label>
                        <span style="font-size: var(--text-2xs, 0.7rem); color: var(--text-muted);">{{ count($siswaPoinList ?? []) }} siswa terdata</span>
                    </div>
                    <div style="display: flex; flex-direction: column; gap: 6px;">
                        <input type="search" id="panggilanSiswaSearch" class="form-control"
                            placeholder="Ketik untuk mencari / filter nama atau NISN siswa..." autocomplete="off"
                            style="width: 100%; font-size: var(--text-xs, 0.75rem); padding: 7px 12px; border-radius: var(--radius-md, 8px);">
                        <select id="panggilanSiswaSelect" name="peserta_didik_id" class="form-control" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                            <option value="">-- Pilih Siswa yang Perlu Pemanggilan Ortu --</option>
                            @foreach ($siswaPoinList ?? [] as $sp)
                                <option value="{{ $sp->peserta_didik_id }}"
                                    data-nama="{{ strtolower($sp->nama) }}"
                                    data-nisn="{{ $sp->nisn }}"
                                    data-aturan="{{ $sp->nama_aturan }}"
                                    data-poin="{{ $sp->poin }}">
                                    {{ $sp->nama }} [{{ $sp->rombel_nama ?? 'Siswa' }}] &bull; {{ $sp->nama_aturan }} (+{{ $sp->poin }} Poin)
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="panggilanSiswaDetail" style="margin-top: 6px; font-size: var(--text-xs, 0.75rem); color: #dc2626; display: none;"></div>
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Surat <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_surat" class="form-control" value="{{ date('Y-m-d') }}"
                            required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                            Hadir Ortu <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_hadir" class="form-control"
                            value="{{ date('Y-m-d', strtotime('+1 day')) }}" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div style="display: grid; grid-template-columns: 120px 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Pukul
                            / Jam <span class="text-danger">*</span></label>
                        <input type="time" name="jam_hadir" class="form-control" value="08:30" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Ruang
                            / Tempat <span class="text-danger">*</span></label>
                        <input type="text" name="tempat" class="form-control"
                            value="Ruang Bimbingan Konseling / Kesiswaan" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                </div>
                <div class="form-group" style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Alasan
                        Pemanggilan <span class="text-danger">*</span></label>
                    <input type="text" name="alasan" class="form-control"
                        placeholder="Contoh: Akumulasi poin pelanggaran mencapai 50 poin" required
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div class="form-group" style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Menghadap
                        Ke <span class="text-danger">*</span></label>
                    <input type="text" name="menghadap_ke" class="form-control"
                        value="Guru BK / Waka Bidang Kesiswaan" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>
                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalPanggilan"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px);"><i
                            class="fas fa-paper-plane"></i> Terbitkan Surat</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 5: IMPORT TATA TERTIB -->
    @if ($canCreate)
        <div id="modalImportTataTertib" class="modal-backdrop"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
            <div class="card" style="width: 100%; max-width: 520px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 38px; height: 38px; border-radius: var(--radius-md, 8px); background: rgba(16,185,129,0.12); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-lg, 1.125rem);">
                            <i class="fas fa-file-excel"></i>
                        </div>
                        <div>
                            <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0;">Import Aturan Tata Tertib</h3>
                            <p style="margin: 2px 0 0 0; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Unggah berkas Excel / CSV aturan tata tertib &amp; poin</p>
                        </div>
                    </div>
                    <button type="button" class="close-modal" data-target="#modalImportTataTertib"
                        style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px;" aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <div style="margin-bottom: 14px; padding: 12px 14px; border-radius: var(--radius-md, 8px); background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.2); font-size: var(--text-xs, 0.75rem); color: var(--text-color);">
                    <div style="font-weight: 700; color: var(--primary); margin-bottom: 4px;">
                        <i class="fas fa-circle-info"></i> Format Kolom Excel:
                    </div>
                    <div><code>kode</code>, <code>tingkat</code>, <code>kategori</code>, <code>nama_aturan</code>, <code>bobot_poin</code>, <code>sanksi_rekomendasi</code></div>
                    <div style="margin-top: 4px; color: var(--text-muted);">Tingkat: <em>ringan</em>, <em>sedang</em>, <em>berat</em> (otomatis terdeteksi jika kosong). Kategori: <em>kerapian</em>, <em>kehadiran</em>, <em>perilaku</em>, <em>larangan_berat</em>. Aturan dengan kode yang sama akan diperbarui otomatis.</div>
                </div>

                <div style="margin-bottom: 16px; padding: 10px 14px; border-radius: var(--radius-md, 8px); background: rgba(255,255,255,0.02); border: 1px dashed var(--border-color); display: flex; align-items: center; justify-content: space-between; gap: 10px;">
                    <div>
                        <div style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color);">Belum punya format?</div>
                        <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Unduh template contoh resmi (.xlsx)</div>
                    </div>
                    <a href="{{ route('dashboard.kesiswaan.kedisiplinan.tatib.template') }}" class="btn btn-outline"
                        style="padding: 6px 12px; font-size: var(--text-xs, 0.75rem); display: inline-flex; align-items: center; gap: 6px; border-color: var(--success, #10b981); color: var(--success, #10b981); text-decoration: none;">
                        <i class="fas fa-download"></i> Unduh Template
                    </a>
                </div>

                <form id="formImportTataTertib" method="POST" action="{{ route('dashboard.kesiswaan.kedisiplinan.tatib.import') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group" style="margin-bottom: 18px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Pilih Berkas Excel / CSV <span class="text-danger">*</span>
                        </label>
                        <input type="file" name="file_excel" class="form-control" accept=".xlsx,.xls,.csv,.txt" required
                            style="width: 100%; border-radius: var(--radius-md, 8px); padding: 8px 12px;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" class="btn btn-outline close-modal" data-target="#modalImportTataTertib"
                            style="border-radius: var(--radius-md, 8px);">Batal</button>
                        <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px); background: var(--success, #10b981); border-color: var(--success, #10b981);">
                            <i class="fas fa-cloud-arrow-up"></i> Unggah &amp; Import
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL 6: SANGGAH / KOMPENSASI PELANGGARAN POIN SISWA -->
    <div id="modalSanggah" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 520px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px; max-height: 90vh; overflow-y: auto;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 38px; height: 38px; border-radius: var(--radius-md, 8px); background: rgba(16,185,129,0.12); color: #059669; display: flex; align-items: center; justify-content: center; font-size: var(--text-lg, 1.125rem);">
                        <i class="fas fa-scale-balanced"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0;">Sanggah / Kompensasi Poin</h3>
                        <p style="margin: 2px 0 0 0; font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Penebusan pelanggaran siswa melalui bakti sekolah / literasi</p>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalSanggah"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Detail Pelanggaran Target -->
            <div style="padding: 12px 14px; border-radius: var(--radius-md, 8px); background: rgba(0,0,0,0.03); border: 1px solid var(--border-color); margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                    <div style="font-weight: 800; font-size: var(--text-sm, 0.875rem); color: var(--text-color);" id="sanggahNamaSiswa">-</div>
                    <span class="badge badge-danger" id="sanggahPoinAwal">+0 Poin</span>
                </div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);" id="sanggahNamaAturan">-</div>
            </div>

            <form id="formSanggah" method="POST" action="" enctype="multipart/form-data">
                @csrf
                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                        Jenis Sanggah / Bentuk Kompensasi <span class="text-danger">*</span>
                    </label>
                    <input type="text" name="sanggah_jenis" id="sanggahJenisInput" list="sanggahJenisList" class="form-control" required
                        placeholder="Pilih dari daftar rekomendasi atau ketik manual..."
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                    <datalist id="sanggahJenisList">
                        <option value="Bakti Lingkungan &amp; Sosial Sekolah (Kerja bakti taman, perpustakaan, pilah sampah)">
                        <option value="Tugas Akademik &amp; Literasi (Resume buku BK / makalah tata tertib)">
                        <option value="Klarifikasi / Pembatalan Sah (Salah identifikasi / memiliki izin resmi)">
                        <option value="Pembiasaan &amp; Pembinaan Karakter (Piket ibadah, pembiasaan pagi)">
                    </datalist>
                    <div id="sanggahRekomendasiInfo" style="margin-top: 6px; font-size: var(--text-xs, 0.75rem); color: #059669; display: none;">
                        <i class="fas fa-hand-holding-hand me-1"></i> Rekomendasi Sanksi: <strong id="sanggahRekomendasiText">-</strong>
                        <button type="button" id="btnGunakanRekomendasi" class="btn btn-sm btn-outline" style="padding: 1px 8px; font-size: var(--text-2xs, 0.7rem); margin-left: 6px; border-radius: var(--radius-xs, 4px); border-color: #059669; color: #059669;">
                            Gunakan Rekomendasi
                        </button>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                        Status Sanggah &amp; Alur SOP <span class="text-danger">*</span>
                    </label>
                    <select name="sanggah_status_opsi" id="sanggahStatusOpsi" class="form-control" style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <option value="proses" selected>Dalam Proses &mdash; Masuk ke Pembinaan Konseling / Pengerjaan Kompensasi (SOP)</option>
                        <option value="selesai">Langsung Selesai &mdash; Poin Langsung Diputihkan &amp; Pindah ke Riwayat</option>
                    </select>
                </div>

                <div style="display: grid; grid-template-columns: 140px 1fr; gap: 12px; margin-bottom: 14px;">
                    <div class="form-group">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Poin Diputihkan <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="sanggah_poin_potong" id="sanggahPoinPotong" class="form-control" min="1" required
                            style="width: 100%; border-radius: var(--radius-md, 8px); font-weight: 800; color: #059669;">
                    </div>
                    <div class="form-group">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Guru / Pembina Validasi
                        </label>
                        <input type="search" id="sanggahValidatorLookup" class="form-control"
                            placeholder="Ketik nama Guru BK / Pembina..." autocomplete="off"
                            data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                            data-people-name-target="#sanggahValidatorName"
                            value="{{ session('user.nama') ?? '' }}"
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <input type="hidden" id="sanggahValidatorName" name="sanggah_validator"
                            value="{{ session('user.nama') ?? '' }}">
                    </div>
                </div>

                <div class="form-group" style="margin-bottom: 14px;">
                    <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                        Uraian Kegiatan Bakti / Catatan Sanggahan <span class="text-danger">*</span>
                    </label>
                    <textarea name="sanggah_keterangan" rows="3" class="form-control" required
                        placeholder="Contoh: Siswa telah menyelesaikan kerja bakti pembersihan area taman sekolah selama 60 menit dengan tertib..."
                        style="width: 100%; border-radius: var(--radius-md, 8px);"></textarea>
                </div>

                <div class="form-group" style="margin-bottom: 18px;">
                    <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                        Foto Bukti Kegiatan / Dokumen Pendukung <small class="text-muted">(Opsional, maks 5 MB)</small>
                    </label>
                    <input type="file" name="sanggah_bukti" class="form-control" accept="image/*,.pdf"
                        style="width: 100%; border-radius: var(--radius-md, 8px);">
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" class="btn btn-outline close-modal" data-target="#modalSanggah"
                        style="border-radius: var(--radius-md, 8px);">Batal</button>
                    <button type="submit" class="btn btn-primary" style="border-radius: var(--radius-md, 8px); background: #059669; border-color: #059669;">
                        <i class="fas fa-check-circle"></i> Simpan Sanggahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 7: DETAIL SANGGAHAN / KOMPENSASI -->
    <div id="modalDetailSanggah" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div class="card" style="width: 100%; max-width: 480px; padding: 24px; border-radius: var(--radius-lg, 12px); margin: 16px;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    <i class="fas fa-circle-check text-success me-1"></i> Informasi Sanggahan
                </h3>
                <button type="button" class="close-modal" data-target="#modalDetailSanggah"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div id="detailSanggahBody" style="font-size: var(--text-sm, 0.875rem);">
                <!-- Dynamic injected via JS -->
            </div>
            <div style="display: flex; justify-content: flex-end; margin-top: 18px;">
                <button type="button" class="btn btn-outline close-modal" data-target="#modalDetailSanggah"
                    style="border-radius: var(--radius-md, 8px);">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal Preview Foto Bukti Pelanggaran --}}
    <div id="modalFotoPelanggaran" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.78); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px); padding: 20px;">
        <div class="card" style="width: 100%; max-width: 640px; padding: 20px; border-radius: var(--radius-xl, 16px); margin: 16px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px; margin-bottom: 14px;">
                <div style="min-width: 0;">
                    <h3 id="modalFotoPelanggaranTitle" style="font-size: var(--text-base, 1rem); font-weight: 800; margin: 0; color: var(--text-color);">
                        Foto Bukti Pelanggaran
                    </h3>
                    <div id="modalFotoPelanggaranMeta" style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;"></div>
                </div>
                <button type="button" class="close-modal-foto"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-2xl, 1.5rem); line-height: 1; padding: 0;" aria-label="Tutup">
                    &times;
                </button>
            </div>
            <div style="max-height: 70vh; overflow: auto; border-radius: var(--radius-md, 8px); background: #000; display: flex; align-items: center; justify-content: center;">
                <img id="modalFotoPelanggaranImg" src="" alt="Foto Bukti Pelanggaran" style="max-width: 100%; max-height: 70vh; object-fit: contain; display: block;">
            </div>
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-top: 14px;">
                <a id="modalFotoPelanggaranOpen" href="#" target="_blank" rel="noopener" class="btn btn-outline"
                    style="font-size: var(--text-xs, 0.75rem); border-radius: var(--radius-md, 8px); display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-up-right-from-square"></i> Buka di Tab Baru
                </a>
                <button type="button" class="btn btn-outline close-modal-foto"
                    style="font-size: var(--text-xs, 0.75rem); border-radius: var(--radius-md, 8px);">Tutup</button>
            </div>
        </div>
    </div>
