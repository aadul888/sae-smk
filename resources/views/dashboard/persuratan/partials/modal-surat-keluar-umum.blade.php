        <!-- Modal 1: Catat / Edit Surat Keluar Umum -->
        <div class="modal-overlay" id="modalSuratKeluar"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 600px; box-shadow: 0 20px 40px rgba(0,0,0,0.3); overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
                <div
                    style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
                    <h4 id="modalKeluarTitle"
                        style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0;">
                        Catat Surat Keluar Baru
                    </h4>
                    <button type="button" id="btnCloseModalKeluar"
                        style="background: none; border: none; font-size: var(--text-lg, 1.125rem); color: var(--text-muted); cursor: pointer;" aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="formSuratKeluar" action="" method="POST" enctype="multipart/form-data"
                    style="overflow-y: auto; flex: 1;">
                    @csrf
                    <input type="hidden" name="_method" id="methodSpoofKeluar" value="POST">

                    <div style="padding: 20px; display: flex; flex-direction: column; gap: 14px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Kode Indeks Klasifikasi: <span class="text-danger">*</span>
                            </label>
                            <select name="kode_indeks" id="selectKodeIndeksKeluar" data-searchable
                                style="width: 100%; height: 38px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                                @foreach ($indeksList as $idx)
                                    <option value="{{ $idx->kode }}">{{ $idx->kode }} - {{ $idx->judul }} ({{ $idx->kategori }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Nomor Surat Keluar:
                            </label>
                            <div style="display: flex; gap: 8px;">
                                <input type="text" name="nomor_surat" id="inputNomorSuratKeluar"
                                    value="{{ $suggestedNumber }}"
                                    placeholder="Otomatis digenerate sistem jika dikosongkan..."
                                    style="flex: 1; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-family: monospace; font-size: var(--text-base, 0.875rem);">
                                <button type="button" class="btn btn-outline" id="btnAutoNumberKeluar"
                                    style="padding: 0 12px; height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);"
                                    title="Generate ulang nomor">
                                    <i class="fas fa-arrows-rotate"></i>
                                </button>
                            </div>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                Sistem akan otomatis menghitung nomor urut selanjutnya jika Anda tidak mengubahnya.
                            </div>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Tujuan Penerima: <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="tujuan_penerima" id="inputTujuanKeluar"
                                placeholder="Contoh: Kepala Balai Besar Penjaminan Mutu Pendidikan"
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Perihal Surat: <span class="text-danger">*</span>
                            </label>
                            <input type="text" name="perihal" id="inputPerihalKeluar"
                                placeholder="Contoh: Permohonan Narasumber Workshop Digitalisasi"
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                        </div>

                        <div style="display: flex; gap: 12px;">
                            <div style="flex: 1;">
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                    Tanggal Surat: <span class="text-danger">*</span>
                                </label>
                                <input type="date" name="tanggal_surat" id="inputTanggalSuratKeluar"
                                    value="{{ date('Y-m-d') }}"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                    required>
                            </div>
                            <div style="flex: 1;">
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                    Status Surat:
                                </label>
                                <select name="status" id="selectStatusKeluar" data-searchable
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                    <option value="selesai">Selesai / Terbit</option>
                                    <option value="draf">Draf</option>
                                    <option value="diarsipkan">Diarsipkan</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Unggah Dokumen Final / Scan Bertanda Tangan (Disimpan ke HDD):
                            </label>
                            <input type="file" name="file_arsip" accept=".pdf,.jpg,.jpeg,.png"
                                style="width: 100%; padding: 6px 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                            <div id="fileInfoExistingKeluar"
                                style="display: none; font-size: var(--text-xs, 0.75rem); margin-top: 4px;">
                            </div>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                Maksimal 25MB (PDF, JPG, PNG). Berkas fisik disimpan langsung di partisi harddisk.
                            </div>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Keterangan Tambahan:
                            </label>
                            <textarea name="keterangan" id="inputKeteranganKeluar" rows="2" placeholder="Catatan perihal surat..."
                                style="width: 100%; padding: 8px 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);"></textarea>
                        </div>
                    </div>

                    <div
                        style="padding: 14px 20px; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.02); display: flex; justify-content: flex-end; gap: 10px; flex-shrink: 0;">
                        <button type="button" id="btnCancelModalKeluar" class="btn btn-outline"
                            style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 18px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            <i class="fas fa-save me-1"></i> Simpan Surat Keluar
                        </button>
                    </div>
                </form>
            </div>
        </div>
