    <!-- MODAL 1: CATAT MUTASI SISWA -->
    <div id="modalMutasi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 520px; width: 92%; max-height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(239,68,68,0.15); display: flex; align-items: center; justify-content: center; color: var(--danger, #ef4444);">
                        <i class="fas fa-person-walking-dashed-line-arrow-right"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">Catat Mutasi
                            Siswa</h3>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalMutasi"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="overflow-y: auto; flex: 1; padding-right: 4px;">
                <form id="formMutasi" method="POST" enctype="multipart/form-data"
                    action="{{ route('dashboard.kesiswaan.administrasi.mutasi.store') }}">
                    @csrf
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Pilih
                            Peserta Didik <span class="text-danger">*</span></label>
                        <input type="search" id="mutasiSiswaLookup" class="form-control"
                            placeholder="Cari nama, NISN, atau NIPD (termasuk siswa yang sudah keluar)..." autocomplete="off"
                            data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="siswa"
                            data-people-target="#mutasiSiswaId" data-people-require-selection="true"
                            data-people-include-inactive="true" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <input type="hidden" id="mutasiSiswaId" name="peserta_didik_id">
                        <p style="margin: 4px 0 0 0; font-size: var(--text-2xs, 11px); color: var(--text-muted);">
                            <i class="fas fa-info-circle"></i> Daftar mencakup siswa aktif dan yang sudah keluar/mutasi/pindah. Alumni tidak ditampilkan.
                        </p>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Jenis
                                Mutasi/Keluar <span class="text-danger">*</span></label>
                            <select name="jenis_mutasi" class="form-control" required
                                style="width: 100%; border-radius: var(--radius-md, 8px);">
                                <option value="Mutasi">Mutasi (Pindah Sekolah)</option>
                                <option value="Dikeluarkan">Dikeluarkan</option>
                                <option value="Mengundurkan diri">Mengundurkan diri</option>
                                <option value="Putus Sekolah">Putus Sekolah</option>
                                <option value="Wafat">Wafat</option>
                                <option value="Hilang">Hilang</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tanggal
                                Mutasi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mutasi" class="form-control"
                                value="{{ date('Y-m-d') }}" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Nomor Surat Permohonan / Sekolah Tujuan <span class="text-danger">*</span>
                        </label>
                        <input type="text" name="nomor_surat_penerimaan" class="form-control"
                            placeholder="Contoh: 421.5/089/SMKN2-BDG/2026 atau No. Permohonan Ortu" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <p style="margin: 4px 0 0 0; font-size: var(--text-2xs, 11px); color: var(--text-muted);">
                            <i class="fas fa-info-circle"></i> Nomor ini otomatis dicatat sebagai nomor surat pada modul <strong>Surat Masuk</strong> persuratan.
                        </p>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Sekolah
                            Tujuan / Instansi Asal Pengirim</label>
                        <input type="text" name="sekolah_tujuan_asal" class="form-control"
                            placeholder="Contoh: SMKN 1 Pagelaran / Orang Tua Siswa" style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Alasan
                            Mutasi / Keluar <span class="text-danger">*</span></label>
                        <input type="text" name="alasan" class="form-control"
                            placeholder="Contoh: Mengikuti domisili orang tua / pindah tugas kerja" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div class="form-group" style="margin-bottom: 18px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">
                            Berkas Surat Bersedia Menerima / Permohonan (Wajib PDF) <span class="text-danger">*</span>
                        </label>
                        <p style="margin: 0 0 6px 0; font-size: var(--text-2xs, 11px); color: var(--text-muted);">
                            Hanya berkas format PDF (maksimal 5 MB). Berkas otomatis diarsipkan ke sistem persuratan.
                        </p>
                        <input type="file" name="file_surat_penerimaan" class="form-control" accept="application/pdf,.pdf" required
                            style="width: 100%; border-radius: var(--radius-md, 8px); padding: 6px 10px;">
                    </div>
                    <div
                        style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; border-top: 1px solid var(--border-color); padding-top: 14px;">
                        <button type="button" class="btn btn-outline close-modal" data-target="#modalMutasi"
                            style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);"><i
                                class="fas fa-save me-1"></i> Simpan Mutasi (Tahap 1)</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 2: CATAT KELULUSAN SISWA -->
    <div id="modalKelulusan" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 520px; width: 92%; max-height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(245,158,11,0.15); display: flex; align-items: center; justify-content: center; color: var(--warning, #f59e0b);">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">Penetapan
                            Kelulusan &amp; SKL</h3>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalKelulusan"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="overflow-y: auto; flex: 1; padding-right: 4px;">
                <form id="formKelulusan" method="POST"
                    action="{{ route('dashboard.kesiswaan.administrasi.kelulusan.store') }}">
                    @csrf
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Pilih
                            Peserta Didik <span class="text-danger">*</span></label>
                        <input type="search" id="kelulusanSiswaLookup" class="form-control"
                            placeholder="Cari nama, NISN, atau NIPD..." autocomplete="off"
                            data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="siswa"
                            data-people-target="#kelulusanSiswaId" data-people-require-selection="true" required
                            style="width: 100%; border-radius: var(--radius-md, 8px);">
                        <input type="hidden" id="kelulusanSiswaId" name="peserta_didik_id">
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Tahun
                                Ajaran <span class="text-danger">*</span></label>
                            <input type="text" name="tahun_ajaran" class="form-control"
                                value="{{ date('n') >= 7 ? date('Y') . '/' . (date('Y') + 1) : date('Y') - 1 . '/' . date('Y') }}"
                                required style="width: 100%; border-radius: var(--radius-md, 8px);">
                        </div>
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">Status
                                Kelulusan <span class="text-danger">*</span></label>
                            <select name="status_kelulusan" class="form-control" required
                                style="width: 100%; border-radius: var(--radius-md, 8px);">
                                <option value="lulus">Lulus</option>
                                <option value="tidak_lulus">Tidak Lulus</option>
                                <option value="ditunda">Ditunda</option>
                            </select>
                        </div>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">No.
                                Peserta Ujian</label>
                            <input type="text" name="nomor_peserta_ujian" class="form-control"
                                placeholder="Contoh: 04-001-001-8" style="width: 100%; border-radius: var(--radius-md, 8px);">
                        </div>
                        <div class="form-group">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">No.
                                Ijazah Nasional</label>
                            <input type="text" name="nomor_ijazah" class="form-control"
                                placeholder="Contoh: M-SMK/06-000123" style="width: 100%; border-radius: var(--radius-md, 8px);">
                        </div>
                    </div>
                    <div
                        style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; border-top: 1px solid var(--border-color); padding-top: 14px;">
                        <button type="button" class="btn btn-outline close-modal" data-target="#modalKelulusan"
                            style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);"><i
                                class="fas fa-save me-1"></i> Simpan Kelulusan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 3: UNGGAH SURAT MUTASI DAPODIK (TAHAP 2) -->
    <div id="modalUploadSuratDapodik" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 500px; width: 92%; max-height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(16,185,129,0.15); display: flex; align-items: center; justify-content: center; color: var(--success, #10b981);">
                        <i class="fas fa-file-circle-check"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">Unggah Surat Mutasi Dapodik</h3>
                        <div style="font-size: var(--text-2xs, 11px); color: var(--text-muted); margin-top: 2px;">Tahap 2: Arsip resmi setelah mutasi disetujui & disinkronkan</div>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalUploadSuratDapodik"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center; transition: color 0.2s ease;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="overflow-y: auto; flex: 1; padding-right: 4px;">
                <form id="formUploadSuratDapodik" method="POST" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" id="uploadMutasiId" name="mutasi_id">

                    <div style="background: rgba(59,130,246,0.06); border: 1px solid rgba(59,130,246,0.15); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 14px;">
                        <div style="font-size: var(--text-2xs, 11px); text-transform: uppercase; font-weight: 700; color: var(--text-muted);">Siswa Mutasi / Keluar</div>
                        <div id="uploadMutasiSiswaNama" style="font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--text-color); margin-top: 2px;">-</div>
                        <div id="uploadMutasiNoSurat" style="font-size: var(--text-2xs, 11px); font-family: monospace; color: var(--primary); margin-top: 2px;">-</div>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Nomor Surat Mutasi Dapodik / Registrasi Keluar <span class="badge badge-secondary" style="font-size: var(--text-2xs, 10px); font-weight: 600; padding: 2px 6px;">Otomatis Modul Persuratan</span>
                        </label>
                        <input type="text" id="uploadMutasiNoDapodik" name="nomor_surat_dapodik" class="form-control"
                            readonly
                            style="width: 100%; border-radius: var(--radius-md, 8px); background-color: var(--bg-hover, rgba(0,0,0,0.04)); cursor: not-allowed; font-family: monospace; font-weight: 700; color: var(--primary);">
                        <p style="margin: 4px 0 0 0; font-size: var(--text-2xs, 11px); color: var(--text-muted);">
                            <i class="fas fa-lock"></i> Terbaca otomatis dari antrean nomor Surat Keluar yang belum digunakan.
                        </p>
                    </div>

                    <div class="form-group" style="margin-bottom: 18px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">
                            Berkas Surat Mutasi Dapodik (Wajib PDF) <span class="text-danger">*</span>
                        </label>
                        <p style="margin: 0 0 6px 0; font-size: var(--text-2xs, 11px); color: var(--text-muted);">
                            Hanya format PDF (maks. 5 MB). Berkas otomatis tercatat di <strong>Surat Keluar</strong> persuratan.
                        </p>
                        <input type="file" name="file_surat_mutasi" class="form-control" accept="application/pdf,.pdf" required
                            style="width: 100%; border-radius: var(--radius-md, 8px); padding: 6px 10px;">
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 18px; border-top: 1px solid var(--border-color); padding-top: 14px;">
                        <button type="button" class="btn btn-outline close-modal" data-target="#modalUploadSuratDapodik"
                            style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem); background: var(--success); border-color: var(--success);">
                            <i class="fas fa-upload me-1"></i> Simpan Arsip Dapodik
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL 4: REVIEW & UPDATE DOKUMEN MUTASI LANGSUNG (SURAT 1 ATAU SURAT 2) -->
    <div id="modalReviewDokumenMutasi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 820px; width: 94%; height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 20px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(59,130,246,0.15); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                        <i class="fas fa-file-pdf"></i>
                    </div>
                    <div>
                        <h3 id="reviewDokumenJudul" style="font-size: var(--text-base, 1rem); font-weight: 700; color: var(--text-color); margin: 0;">Pratinjau Dokumen</h3>
                        <div id="reviewDokumenSub" style="font-size: var(--text-2xs, 11px); color: var(--text-muted); margin-top: 2px;">-</div>
                    </div>
                </div>
                <div style="display: flex; gap: 8px; align-items: center;">
                    <a id="reviewDokumenDownloadBtn" href="#" target="_blank" class="btn btn-outline"
                       style="padding: 5px 10px; font-size: var(--text-xs, 12px); display: inline-flex; align-items: center; gap: 4px;">
                        <i class="fas fa-external-link-alt"></i> Tab Baru
                    </a>
                    <button type="button" class="close-modal" data-target="#modalReviewDokumenMutasi"
                        style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center;" aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>

            <!-- PDF Viewer Frame -->
            <div style="flex: 1; min-height: 250px; background: #2d3748; border-radius: var(--radius-md, 8px); overflow: hidden; margin-bottom: 12px; position: relative;">
                <iframe id="reviewDokumenIframe" src="about:blank" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>

            <!-- Form Ganti / Perbarui Berkas Dokumen -->
            <form id="formUpdateBerkasMutasi" method="POST" enctype="multipart/form-data"
                  style="border-top: 1px solid var(--border-color); padding-top: 12px;">
                @csrf
                <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between;">
                    <div style="flex: 1; min-width: 250px;">
                        <label style="display: block; font-size: var(--text-2xs, 11px); font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">
                            Ganti / Unggah Ulang Dokumen (Hanya PDF, maks 5 MB):
                        </label>
                        <input type="file" id="reviewDokumenFileInput" name="file_dokumen" class="form-control" accept="application/pdf,.pdf" required
                               style="width: 100%; font-size: var(--text-xs, 12px); padding: 5px 8px; border-radius: var(--radius-md, 8px);">
                    </div>
                    <div style="display: flex; gap: 8px; align-items: flex-end;">
                        <button type="submit" class="btn btn-primary" style="padding: 7px 16px; font-size: var(--text-xs, 12px); white-space: nowrap;">
                            <i class="fas fa-sync-alt me-1"></i> Perbarui Dokumen
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    <!-- MODAL 5: EDIT DATA MUTASI & BERKAS (S-1 / S-2) -->
    <div id="modalEditMutasi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(5px);">
        <div class="card"
            style="max-width: 560px; width: 92%; max-height: 90vh; display: flex; flex-direction: column; margin: 0; border-radius: var(--radius-xl, 16px); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; padding-bottom: 12px; border-bottom: 1px solid var(--border-color);">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div
                        style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(245,158,11,0.15); display: flex; align-items: center; justify-content: center; color: var(--warning, #f59e0b);">
                        <i class="fas fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0;">Ubah Data Mutasi</h3>
                        <div id="editMutasiSiswaSub" style="font-size: var(--text-2xs, 11px); color: var(--text-muted); margin-top: 2px;">-</div>
                    </div>
                </div>
                <button type="button" class="close-modal" data-target="#modalEditMutasi"
                    style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px; display: inline-flex; align-items: center; justify-content: center;" aria-label="Tutup">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div style="overflow-y: auto; flex: 1; padding-right: 4px;">
                <form id="formEditMutasi" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')
                    <input type="hidden" id="editMutasiId" name="mutasi_id">

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px;">
                        <div class="form-group">
                            <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                                Jenis Mutasi/Keluar <span class="text-danger">*</span>
                            </label>
                            <select id="editMutasiJenis" name="jenis_mutasi" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                                <option value="Mutasi">Mutasi (Pindah Sekolah)</option>
                                <option value="Dikeluarkan">Dikeluarkan</option>
                                <option value="Mengundurkan diri">Mengundurkan diri</option>
                                <option value="Putus Sekolah">Putus Sekolah</option>
                                <option value="Wafat">Wafat</option>
                                <option value="Hilang">Hilang</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                                Tanggal Mutasi <span class="text-danger">*</span>
                            </label>
                            <input type="date" id="editMutasiTanggal" name="tanggal_mutasi" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Nomor Surat Permohonan / Sekolah Tujuan <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="editMutasiNoPenerimaan" name="nomor_surat_penerimaan" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Sekolah Tujuan / Instansi Asal Pengirim
                        </label>
                        <input type="text" id="editMutasiSekolah" name="sekolah_tujuan_asal" class="form-control" style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Alasan Mutasi / Keluar <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="editMutasiAlasan" name="alasan" class="form-control" required style="width: 100%; border-radius: var(--radius-md, 8px);">
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); margin-bottom: 6px;">
                            Catatan Tambahan
                        </label>
                        <textarea id="editMutasiCatatan" name="catatan" rows="2" class="form-control" style="width: 100%; border-radius: var(--radius-md, 8px);"></textarea>
                    </div>

                    <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 16px;">
                        <div style="font-size: var(--text-xs, 12px); font-weight: 700; color: var(--text-color); margin-bottom: 10px;">
                            <i class="fas fa-paperclip"></i> Perbarui Lampiran Berkas (Opsional - Hanya PDF)
                        </div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label style="display: flex; justify-content: space-between; font-size: var(--text-2xs, 11px); font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">
                                <span>Surat 1 (Penerimaan / Permohonan)</span>
                                <span id="editMutasiS1Status" class="badge badge-secondary" style="font-size: var(--text-2xs, 10px); padding: 1px 5px;">-</span>
                            </label>
                            <input type="file" name="file_surat_penerimaan" class="form-control" accept="application/pdf,.pdf" style="width: 100%; font-size: var(--text-xs, 12px); padding: 4px 8px; border-radius: var(--radius-md, 8px);">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label style="display: flex; justify-content: space-between; font-size: var(--text-2xs, 11px); font-weight: 700; color: var(--text-muted); margin-bottom: 4px;">
                                <span>Surat 2 (Surat Mutasi Dapodik)</span>
                                <span id="editMutasiS2Status" class="badge badge-secondary" style="font-size: var(--text-2xs, 10px); padding: 1px 5px;">-</span>
                            </label>
                            <input type="file" name="file_surat_mutasi" class="form-control" accept="application/pdf,.pdf" style="width: 100%; font-size: var(--text-xs, 12px); padding: 4px 8px; border-radius: var(--radius-md, 8px);">
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-color); padding-top: 14px;">
                        <button type="button" class="btn btn-outline close-modal" data-target="#modalEditMutasi" style="padding: 8px 16px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                        <button type="submit" class="btn btn-primary" style="padding: 8px 18px; font-size: var(--text-sm, 0.8125rem);">
                            <i class="fas fa-save me-1"></i> Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
