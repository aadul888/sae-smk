        <!-- Modal 5: Buat Surat Keluar dari Template Dinamis -->
        <div class="modal-overlay" id="modalTemplateSurat"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 720px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 24px;">
                <div
                    style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <h4 id="lblTitleModalTemplate"
                            style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-file-pen text-primary"></i> <span id="lblTextModalTemplate">Buat Surat Keluar dari Template</span>
                        </h4>
                        <span id="badgeIndeksModalTemplate" class="badge-compact"
                            style="background: rgba(99,102,241,0.15); color: var(--primary); font-family: monospace; font-size: var(--text-xs, 0.75rem); padding: 3px 8px; border-radius: var(--radius-xs, 4px); display: none;"></span>
                    </div>
                    <button type="button" id="btnCloseModalTemplate"
                        style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
                </div>

                <form action="{{ route('dashboard.persuratan.keluar.template.store') }}" method="POST"
                    id="formTemplateSurat">
                    @csrf

                    <!-- 1. Dasar Surat / Klasifikasi & Template -->
                    <div style="background: rgba(99,102,241,0.04); border: 1px solid rgba(99,102,241,0.15); border-radius: var(--radius-lg, 12px); padding: 14px; margin-bottom: 16px;">
                        <div style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--primary); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-layer-group"></i> 1. Dasar Klasifikasi &amp; Naskah
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px;">
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Pilihan Template Naskah <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <select name="template_type" id="selectTemplateType" class="form-control" required data-searchable
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                    @foreach ($templatePresets as $tKey => $tVal)
                                        <option value="{{ $tKey }}" data-indeks="{{ $tVal['indeks'] }}"
                                            data-perihal="{{ $tVal['perihal'] }}" data-salam="{{ $tVal['salam'] }}"
                                            data-pembuka="{{ $tVal['pembuka'] }}" data-penutup="{{ $tVal['penutup'] }}">{{ $tVal['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Kode Indeks Klasifikasi <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <select name="kode_indeks" id="inputTmplKodeIndeks" class="form-control" required data-searchable
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                    @foreach ($indeksList as $idx)
                                        <option value="{{ $idx->kode }}" {{ $idx->kode === 'HM.01.02' ? 'selected' : '' }}>{{ $idx->kode }} - {{ $idx->judul }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 12px;">
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Nomor Surat Resmi
                                </label>
                                <input type="text" name="nomor_surat" id="inputTmplNomorSurat" class="form-control"
                                    placeholder="Diterbitkan otomatis saat naskah dikirim ke Surat Keluar..." readonly
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: rgba(0,0,0,0.03); color: var(--text-muted); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); font-family: monospace; cursor: not-allowed;">
                                <div style="font-size: var(--text-xs, 0.72rem); color: var(--text-muted); margin-top: 3px;">
                                    <i class="fas fa-info-circle me-1"></i> Disimpan sebagai <strong>Draf</strong>. Nomor resmi terbit saat dikirim ke Surat Keluar.
                                </div>
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Tanggal Surat <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <input type="date" name="tanggal_surat" class="form-control"
                                    value="{{ date('Y-m-d') }}" required
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Tujuan & Pokok Surat -->
                    <div style="background: rgba(16,185,129,0.04); border: 1px solid rgba(16,185,129,0.18); border-radius: var(--radius-lg, 12px); padding: 14px; margin-bottom: 16px;">
                        <div style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--success, #10b981); text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-location-arrow"></i> 2. Tujuan &amp; Pokok Perihal
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px;">
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Kepada Yth. (Tujuan Penerima) <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <input type="text" name="tujuan_penerima" class="form-control" required
                                    placeholder="Contoh: Bapak / Ibu Orang Tua / Wali Murid Kelas X"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Lokasi / Alamat Tujuan
                                </label>
                                <input type="text" name="tujuan_lokasi" class="form-control" value="Di Tempat"
                                    placeholder="Contoh: Di Tempat / Pandeglang"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 3fr 1fr; gap: 12px;">
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Hal / Perihal Surat <span style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <input type="text" name="perihal" id="inputTmplPerihal" class="form-control" required
                                    value="{{ $templatePresets['undangan']['perihal'] ?? '' }}"
                                    placeholder="Contoh: Undangan Rapat Evaluasi Belajar Semester Genap"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                    Lampiran
                                </label>
                                <input type="text" name="lampiran" class="form-control" value="-"
                                    placeholder="Misal: 1 Berkas"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>
                    </div>

                    <!-- 3. Isi Naskah & Rincian Agenda -->
                    <div style="background: rgba(245,158,11,0.04); border: 1px solid rgba(245,158,11,0.2); border-radius: var(--radius-lg, 12px); padding: 14px; margin-bottom: 16px;">
                        <div style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: #d97706; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; gap: 6px;">
                            <i class="fas fa-file-lines"></i> 3. Isi Naskah &amp; Pelaksanaan
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                Salam &amp; Paragraf Pembuka
                            </label>
                            <input type="text" name="salam_pembuka" id="inputTmplSalam" class="form-control mb-2"
                                value="Dengan hormat,"
                                style="width: 100%; height: 36px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            <textarea name="paragraf_pembuka" id="inputTmplPembuka" class="form-control" rows="2"
                                style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">{{ $templatePresets['undangan']['pembuka'] ?? '' }}</textarea>
                        </div>

                        {{-- Form Rincian Acara / Kegiatan --}}
                        <div id="sectionRincianKegiatanTemplate"
                            style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 12px;">
                            <div
                                style="font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-color); margin-bottom: 8px;">
                                <i class="fas fa-calendar-check text-primary me-1"></i> Rincian Hari, Waktu &amp; Tempat Kegiatan (Jika Ada)
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 8px;">
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-bottom: 4px;">Hari
                                        / Tanggal</label>
                                    <input type="text" name="hari_tanggal_kegiatan"
                                        placeholder="Contoh: Senin, 20 Oktober 2026"
                                        style="width: 100%; height: 34px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-bottom: 4px;">Waktu
                                        / Pukul</label>
                                    <input type="text" name="waktu_kegiatan"
                                        placeholder="Contoh: 08.00 WIB s.d. Selesai"
                                        style="width: 100%; height: 34px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-bottom: 4px;">Tempat
                                        Pelaksanaan</label>
                                    <input type="text" name="tempat_kegiatan"
                                        placeholder="Contoh: Aula Serbaguna Sekolah"
                                        style="width: 100%; height: 34px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-bottom: 4px;">Agenda
                                        / Acara</label>
                                    <input type="text" name="agenda_kegiatan"
                                        placeholder="Contoh: Rapat Komite &amp; Sosialisasi Program"
                                        style="width: 100%; height: 34px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 12px;">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                Isi Tambahan / Uraian Bebas (Opsional)
                            </label>
                            <textarea name="isi_surat" class="form-control" rows="2"
                                placeholder="Tuliskan poin-poin tambahan atau isi bebas lainnya jika diperlukan..."
                                style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"></textarea>
                        </div>

                        <div class="form-group" style="margin-bottom: 0;">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 5px; color: var(--text-color);">
                                Paragraf Penutup
                            </label>
                            <textarea name="paragraf_penutup" id="inputTmplPenutup" class="form-control" rows="2"
                                style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">{{ $templatePresets['undangan']['penutup'] ?? '' }}</textarea>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 6px; color: var(--text-color);">
                            Tembusan (Opsional)
                        </label>
                        <textarea name="tembusan" class="form-control" rows="1" placeholder="1. Ketua Komite Sekolah&#10;2. Arsip"
                            style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"></textarea>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 8px;">
                        <button type="button" id="btnCancelModalTemplate" class="btn btn-outline"
                            style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 20px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); background: linear-gradient(135deg, #4f46e5 0%, var(--purple, #7c3aed) 100%); border: none;">
                            <i class="fas fa-floppy-disk me-1"></i> Simpan Draf Surat
                        </button>
                    </div>
                </form>
            </div>
        </div>
