        <!-- Modal 4: Buat Surat Perintah Tugas (SPT) -->
        <div class="modal-overlay" id="modalSpt"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 650px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 24px;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <h4
                        style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-file-contract text-primary"></i> Terbitkan Surat Perintah Tugas (SPT)
                    </h4>
                    <button type="button" id="btnCloseModalSpt"
                        style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
                </div>

                <form action="{{ route('dashboard.persuratan.keluar.spt.store') }}" method="POST" id="formSpt">
                    @csrf
                    <!-- Seksi 0: Klasifikasi Indeks & Nomor SPT -->
                    <div style="background: rgba(99,102,241,0.04); border: 1px solid rgba(99,102,241,0.15); border-radius: var(--radius-lg, 10px); padding: 12px 14px; margin-bottom: 14px;">
                        <div style="font-weight: 700; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-hashtag"></i> 1. Klasifikasi Indeks &amp; Nomor SPT
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                    Kode Indeks Klasifikasi: <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <select name="kode_indeks" id="selectKodeIndeksSpt" class="form-control" data-searchable required
                                    style="width: 100%; height: 38px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                    @foreach ($indeksList as $idx)
                                        <option value="{{ $idx->kode }}" {{ $idx->kode === 'KPG.11.01' ? 'selected' : '' }}>{{ $idx->kode }} - {{ $idx->judul }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                    Nomor SPT:
                                </label>
                                <div style="display: flex; gap: 6px;">
                                    <input type="text" name="nomor_spt" id="inputNomorSpt" class="form-control"
                                        placeholder="Otomatis mengikuti template pengaturan..."
                                        style="flex: 1; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-family: monospace; font-size: var(--text-base, 0.875rem);">
                                    <button type="button" class="btn btn-outline" id="btnAutoNumberSpt"
                                        style="padding: 0 10px; height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);"
                                        title="Generate ulang nomor SPT">
                                        <i class="fas fa-arrows-rotate"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Seksi 1: Dasar Penugasan -->
                    <div style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 10px); padding: 12px 14px; margin-bottom: 14px;">
                        <div style="font-weight: 700; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-scale-balanced"></i> 2. Dasar Penugasan Dinas
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label
                                style="display: block; font-size: var(--text-xs, 0.75rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">Dasar
                                Surat / Landasan Penugasan (Opsional)</label>
                            <textarea name="dasar_penugasan" class="form-control" rows="2"
                                placeholder="Contoh: Surat Undangan Kepala Cabang Dinas Pendidikan Wilayah XIII Nomor 421/123-Cadisdik.Wil.XIII tanggal 15 September 2026..."
                                style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"></textarea>
                        </div>
                    </div>

                    <!-- Seksi 2: Tujuan & Rincian Tugas -->
                    <div style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 10px); padding: 12px 14px; margin-bottom: 14px;">
                        <div style="font-weight: 700; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-bullseye"></i> 3. Pokok Tugas &amp; Tujuan Penugasan
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Nama
                                Kegiatan / Tugas Dinas <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="nama_kegiatan" class="form-control"
                                placeholder="Contoh: Mengikuti Bimtek Implementasi Kurikulum Merdeka" required
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Lokasi
                                / Tempat Tujuan <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="text" name="lokasi_tujuan" class="form-control"
                                placeholder="Contoh: Hotel Grand Sahid / BBGP Provinsi" required
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 4px;">
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Tanggal
                                    Berangkat <span style="color: var(--danger, #ef4444);">*</span></label>
                                <input type="date" name="tanggal_berangkat" class="form-control" required
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Tanggal
                                    Kembali <span style="color: var(--danger, #ef4444);">*</span></label>
                                <input type="date" name="tanggal_kembali" class="form-control" required
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>
                    </div>

                    <!-- Seksi 3: Personel & Administrasi SPPD -->
                    <div style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-lg, 10px); padding: 12px 14px; margin-bottom: 18px;">
                        <div style="font-weight: 700; font-size: var(--text-xs, 0.75rem); text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 8px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-users"></i> 4. Personel Ditugaskan &amp; Beban Anggaran
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Pilih
                                GTK Yang Ditugaskan <span style="color: var(--danger, #ef4444);">*</span></label>
                            <input type="search" id="searchGtkSpt" class="form-control"
                                placeholder="Cari nama, NIP, NUPTK, atau NIK..." autocomplete="off"
                                data-people-search="{{ route('dashboard.people.search') }}" data-people-kind="gtk"
                                data-people-multiple-target="#selectedGtkSpt" data-people-multiple-name="daftar_ptk_id[]"
                                data-people-multiple-required="true"
                                style="background: var(--card-bg);">
                            <div id="selectedGtkSpt" class="people-autocomplete-selected-list"></div>
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Beban
                                Anggaran <span style="color: var(--danger, #ef4444);">*</span></label>
                            <select name="beban_anggaran" class="form-control" required data-searchable
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <option value="BOS Reguler">BOS Reguler</option>
                                <option value="BOS Kinerja">BOS Kinerja</option>
                                <option value="Komite Sekolah">Komite Sekolah</option>
                                <option value="Penyelenggara / Panitia">Biaya Penyelenggara / Gratis</option>
                                <option value="Mandiri">Mandiri</option>
                            </select>
                        </div>

                        <!-- Pejabat Penandatangan / Kepala Sekolah (Otomatis & Bisa Disesuaikan) -->
                        <div style="background: rgba(0,0,0,0.02); border: 1px dashed var(--border-color); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 12px;">
                            <div style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); margin-bottom: 8px; text-transform: uppercase; display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-signature text-primary"></i> Pejabat Penandatangan / KPA (SPPD)
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px;">
                                <div>
                                    <label style="display: block; font-size: var(--text-xs, 0.75rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                        Nama Pejabat:
                                    </label>
                                    <input type="text" name="pejabat_nama" id="sptPejabatNama" class="form-control"
                                        placeholder="Nama Kepala Sekolah / Pejabat..."
                                        value="{{ $defaultKepsek->nama ?? '' }}"
                                        style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                    <input type="hidden" name="pejabat_penandatangan_ptk_id" value="{{ $defaultKepsek->ptk_id ?? '' }}">
                                </div>
                                <div>
                                    <label style="display: block; font-size: var(--text-xs, 0.75rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                        NIP Pejabat:
                                    </label>
                                    <input type="text" name="pejabat_nip" id="sptPejabatNip" class="form-control"
                                        placeholder="NIP Pejabat (Contoh: 19700101...)"
                                        value="{{ $defaultKepsek->nip ?? '' }}"
                                        style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                </div>
                            </div>
                            <div>
                                <label style="display: block; font-size: var(--text-xs, 0.75rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                    Pangkat / Golongan Pejabat:
                                </label>
                                <input type="text" name="pejabat_pangkat_golongan" id="sptPejabatPangkat" class="form-control"
                                    placeholder="Contoh: Pembina/ IV.a atau Penata Tk.I/ III.d"
                                    value="{{ !empty($defaultKepsekPangkat) && $defaultKepsekPangkat !== '-' ? $defaultKepsekPangkat : '' }}"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 10px;">
                            <label
                                style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">Detail
                                Perjalanan Dinas (SPPD) <span
                                    style="font-weight: 400; color: var(--text-muted);">— opsional, mengisi lembar SPPD</span></label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                <input type="text" name="waktu_pelaksanaan" class="form-control"
                                    placeholder="Waktu: 11.00 WIB s.d. selesai"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <input type="text" name="alat_angkutan" class="form-control"
                                    placeholder="Alat angkutan: Kendaraan Darat"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <input type="text" name="tingkat_biaya" class="form-control"
                                    placeholder="Tingkat biaya perjalanan dinas"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <input type="text" name="tempat_berangkat" class="form-control"
                                    placeholder="Tempat berangkat (default: sekolah)"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div class="form-group" style="margin-bottom: 10px;">
                                <input type="text" name="alamat_tujuan" class="form-control"
                                    placeholder="Alamat lengkap lokasi tujuan (opsional)"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 10px;">
                                <input type="text" name="instansi_pembebanan" class="form-control"
                                    placeholder="Instansi pembebanan anggaran (default: sekolah)"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <input type="text" name="akun_kodering" class="form-control"
                                    placeholder="Akun / kodering anggaran"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <textarea name="pengikut" class="form-control" rows="2"
                                    placeholder="Pengikut (nama & tanggal lahir, satu per baris) — opsional"
                                    style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"></textarea>
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" id="btnCancelModalSpt" class="btn btn-outline"
                            style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 18px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"><i
                                class="fas fa-floppy-disk me-1"></i> Simpan SPT</button>
                    </div>
                </form>
            </div>
        </div>
