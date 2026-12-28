    <!-- MODAL 1: Catat / Edit Pembayaran Kartu Pelajar -->
    <div id="modalEditPembayaran" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
        <div class="card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h4
                    style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-wallet text-primary"></i> Catat / Edit Pembayaran Kartu Pelajar
                </h4>
                <button type="button" onclick="closeEditPembayaran()"
                    style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>

            <!-- Student Summary Info -->
            <div
                style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 10px 14px; margin-bottom: 14px;">
                <div id="bayarPdNama" style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--text-color);">-</div>
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                    NISN: <span id="bayarPdNisn">-</span> &bull; Kelas: <span id="bayarPdRombel">-</span>
                </div>
            </div>

            <form id="formEditPembayaran" method="POST" data-no-ajax="true">
                <input type="hidden" name="peserta_didik_id" id="bayarPdId">

                <!-- Status Pembayaran Radio -->
                <div style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Status Pembayaran <span style="color: var(--danger, #ef4444);">*</span>
                    </label>
                    <div style="display: flex; gap: 18px; align-items: center;">
                        <label
                            style="display: flex; align-items: center; gap: 6px; font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--success, #10b981); cursor: pointer;">
                            <input type="radio" name="status_pembayaran" value="lunas">
                            <i class="fas fa-check-circle"></i> LUNAS
                        </label>
                        <label
                            style="display: flex; align-items: center; gap: 6px; font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--warning, #f59e0b); cursor: pointer;">
                            <input type="radio" name="status_pembayaran" value="belum_bayar">
                            <i class="fas fa-clock"></i> BELUM BAYAR
                        </label>
                    </div>
                </div>

                <!-- Rincian Biaya & Metode (Toggle display if Lunas) -->
                <div id="bayarDetailFieldsWrap">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Nominal / Biaya (Rp)
                            </label>
                            <input type="number" name="nominal" id="bayarNominal" class="form-control" value="25000"
                                min="0" step="1000"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                        </div>
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Metode Pembayaran
                            </label>
                            <select name="metode_pembayaran" id="bayarMetode" class="form-control"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                                <option value="tunai">Tunai / Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS / Digital</option>
                            </select>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Tanggal Pembayaran
                            </label>
                            <input type="date" name="tanggal_bayar" id="bayarTanggal" class="form-control"
                                value="{{ date('Y-m-d') }}"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                        </div>
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Status Fisik Kartu
                            </label>
                            <select name="status_cetak" id="bayarStatusCetak" class="form-control"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                                <option value="belum_cetak">Belum Dicetak</option>
                                <option value="sudah_cetak">Sudah Dicetak</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 12px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                        Nomor Handphone / WhatsApp Orang Tua atau Siswa
                    </label>
                    <input type="text" name="nomor_wa" id="bayarNomorWa" class="form-control"
                        placeholder="Contoh: 08123456789"
                        style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                </div>

                <div style="margin-bottom: 16px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                        Catatan Khusus (Opsional)
                    </label>
                    <textarea name="catatan" id="bayarCatatan" rows="2" class="form-control"
                        placeholder="Catatan bukti kwitansi / serah terima kartu..."
                        style="width: 100%; padding: 8px 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);"></textarea>
                </div>

                <!-- Checkbox Auto-Kirim WhatsApp -->
                <div
                    style="background: rgba(34,197,94,0.08); border: 1px solid rgba(34,197,94,0.3); border-radius: var(--radius-md, 8px); padding: 10px 14px; margin-bottom: 16px;">
                    <label
                        style="display: flex; align-items: center; gap: 8px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: #15803d; cursor: pointer; margin: 0;">
                        <input type="checkbox" id="chkKirimWaAuto" checked>
                        <span><i class="fab fa-whatsapp me-1"></i> Buka WhatsApp &amp; Kirim Bukti beserta QR Code
                            setelah
                            disimpan</span>
                    </label>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeEditPembayaran()" class="btn btn-outline"
                        style="padding: 7px 14px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                    <button type="submit" id="btnSubmitPembayaran" class="btn btn-primary"
                        style="padding: 7px 18px; font-size: var(--text-sm, 0.8125rem);">
                        <i class="fas fa-check me-1"></i> Simpan Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 1B: Penyesuaian Data Pembayaran & Cetak Masal (Bulk Action) -->
    <div id="modalBulkPembayaran" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
        <div class="card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 540px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h4
                    style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-tasks text-primary"></i> Penyesuaian Data Pembayaran Masal
                </h4>
                <button type="button" onclick="closeModalBulkPembayaran()"
                    style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>

            <!-- Summary Count Alert -->
            <div
                style="background: rgba(99,102,241,0.08); border: 1px solid rgba(99,102,241,0.25); border-radius: var(--radius-md, 8px); padding: 10px 14px; margin-bottom: 16px; font-size: var(--text-base, 0.875rem); color: var(--primary); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-check-square"></i>
                <span>Menyesuaikan data untuk <strong id="bulkModalSelectedCount">0</strong> peserta didik terpilih
                    sekaligus.</span>
            </div>

            <form id="formBulkPembayaran" method="POST" data-no-ajax="true">
                <input type="hidden" name="action" id="bulkModalAction" value="custom_bulk">
                <input type="hidden" name="apply_all_filtered" id="bulkModalApplyAll" value="0">
                <input type="hidden" name="filter_q" id="bulkModalFilterQ" value="">
                <input type="hidden" name="filter_rombel" id="bulkModalFilterRombel" value="">
                <input type="hidden" name="filter_status_bayar" id="bulkModalFilterStatusBayar" value="">

                <!-- 1. Status Pembayaran -->
                <div style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Status Pembayaran:
                    </label>
                    <div style="display: flex; gap: 16px; align-items: center; flex-wrap: wrap;">
                        <label
                            style="display: flex; align-items: center; gap: 6px; font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--success, #10b981); cursor: pointer;">
                            <input type="radio" name="bulk_status_pembayaran" value="lunas">
                            <i class="fas fa-check-circle"></i> Lunas
                        </label>
                        <label
                            style="display: flex; align-items: center; gap: 6px; font-size: var(--text-base, 0.875rem); font-weight: 700; color: var(--warning, #f59e0b); cursor: pointer;">
                            <input type="radio" name="bulk_status_pembayaran" value="belum_bayar">
                            <i class="fas fa-clock"></i> Belum Bayar
                        </label>
                        <label
                            style="display: flex; align-items: center; gap: 6px; font-size: var(--text-base, 0.875rem); font-weight: 600; color: var(--text-muted); cursor: pointer;">
                            <input type="radio" name="bulk_status_pembayaran" value="keep" checked>
                            <span>Tetap (Jangan Ubah)</span>
                        </label>
                    </div>
                </div>

                <!-- Detail Pembayaran (Aktif saat Lunas) -->
                <div id="bulkBayarDetailWrap"
                    style="display: none; background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 14px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Nominal / Biaya (Rp)
                            </label>
                            <input type="number" name="bulk_nominal" id="bulkNominal" class="form-control"
                                value="{{ $settings->biaya_standar ?? 25000 }}" min="0" step="1000"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                        </div>
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                                Metode Pembayaran
                            </label>
                            <select name="bulk_metode_pembayaran" id="bulkMetode" class="form-control"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                                <option value="tunai">Tunai / Cash</option>
                                <option value="transfer">Transfer Bank</option>
                                <option value="qris">QRIS / Digital</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                            Tanggal Pembayaran
                        </label>
                        <input type="date" name="bulk_tanggal_bayar" id="bulkTanggalBayar" class="form-control"
                            value="{{ date('Y-m-d') }}"
                            style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                    </div>
                </div>

                <!-- 2. Status Fisik Kartu -->
                <div
                    style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 12px; margin-bottom: 14px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; margin-bottom: 4px; color: var(--text-color);">
                                Status Fisik Kartu:
                            </label>
                            <select name="bulk_status_cetak" id="bulkStatusCetak" class="form-control"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                                <option value="keep">Tetap (Jangan Ubah)</option>
                                <option value="sudah_cetak">Sudah Dicetak (Garansi Aktif)</option>
                                <option value="belum_cetak">Belum Dicetak</option>
                            </select>
                        </div>
                        <div id="bulkTanggalCetakWrap" style="display: none;">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; margin-bottom: 4px; color: var(--text-color);">
                                Tanggal Selesai Dicetak:
                            </label>
                            <input type="date" name="bulk_tanggal_cetak" id="bulkTanggalCetak"
                                class="form-control" value="{{ date('Y-m-d') }}"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem);">
                        </div>
                    </div>
                </div>

                <!-- 3. Catatan Khusus Massal (Opsional) -->
                <div style="margin-bottom: 18px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                        Catatan Khusus Massal (Opsional)
                    </label>
                    <textarea name="bulk_catatan" id="bulkCatatan" rows="2" class="form-control"
                        placeholder="Tambahkan catatan khusus untuk seluruh siswa terpilih..."
                        style="width: 100%; padding: 8px 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeModalBulkPembayaran()" class="btn btn-outline"
                        style="padding: 7px 14px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                    <button type="submit" id="btnSubmitBulkPembayaran" class="btn btn-primary"
                        style="padding: 7px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-check-double"></i> Terapkan ke Semua Terpilih
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: Kirim Notifikasi WhatsApp & QR Code Langsung -->
    <div id="modalKirimWa" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
        <div class="card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h4
                    style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fab fa-whatsapp text-success" style="font-size: var(--text-xl, 1.25rem);"></i> Kirim Informasi
                    Pembayaran
                    &amp; QR Code
                </h4>
                <button type="button" onclick="closeModalWa()"
                    style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>

            <div id="waModalLoading" style="text-align: center; padding: 40px; color: var(--text-muted);">
                <i class="fas fa-spinner fa-spin me-2" style="font-size: var(--text-2xl, 1.5rem);"></i>
                <div>Memuat rincian pembayaran &amp; QR Code siswa...</div>
            </div>

            <div id="waModalBody" style="display: none;">
                <div style="display: grid; grid-template-columns: 1fr 180px; gap: 16px; margin-bottom: 14px;">
                    <div>
                        <!-- Student Summary -->
                        <div
                            style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 8px 12px; margin-bottom: 12px;">
                            <div id="waTargetNama"
                                style="font-weight: 800; font-size: var(--text-base, 0.875rem); color: var(--text-color);">-</div>
                            <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                                NISN: <span id="waTargetNisn">-</span> &bull; Kelas: <span
                                    id="waTargetRombel">-</span>
                            </div>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color); margin-bottom: 4px;">
                                Nomor WhatsApp Tujuan:
                            </label>
                            <input type="text" id="waInputPhone" class="form-control"
                                placeholder="Contoh: 08123456789 atau 628123456789"
                                style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-base, 0.875rem); font-family: monospace;">
                        </div>
                    </div>

                    <!-- Visual QR Code Card -->
                    <div
                        style="text-align: center; background: #ffffff; border: 1px solid #cbd5e1; border-radius: var(--radius-lg, 12px); padding: 10px; display: flex; flex-direction: column; align-items: center; justify-content: center;">
                        <div id="waQrSvgContainer"
                            style="width: 140px; height: 140px; display: flex; align-items: center; justify-content: center; margin-bottom: 4px;">
                            <!-- Live SVG QR Code rendered here -->
                        </div>
                        <div style="font-size: var(--text-2xs, 0.6875rem); color: #475569; font-weight: 700; margin-bottom: 6px;">
                            QR Code Kartu Siswa
                        </div>
                        <button type="button" class="btn btn-outline btn-sm" onclick="unduhQrCodeSvg()"
                            style="font-size: var(--text-xs, 0.75rem); padding: 2px 8px; border-radius: var(--radius-xs, 4px);"
                            title="Unduh File QR SVG">
                            <i class="fas fa-download me-1"></i> Unduh QR
                        </button>
                    </div>
                </div>

                <!-- Teks Pesan Otomatis -->
                <div style="margin-bottom: 14px;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                        <label style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-color); margin: 0;">
                            Pesan Otomatis WhatsApp (Dapat Diedit):
                        </label>
                        <button type="button" class="btn btn-outline btn-sm" onclick="salinTeksPesanWa()"
                            style="padding: 2px 8px; font-size: var(--text-xs, 0.75rem); border-radius: var(--radius-sm, 6px);">
                            <i class="fas fa-copy me-1"></i> Salin Teks
                        </button>
                    </div>
                    <textarea id="waTextPesan" rows="9" class="form-control"
                        style="width: 100%; padding: 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem); font-family: monospace; line-height: 1.45;"></textarea>
                </div>

                <div
                    style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-bottom: 16px; display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-info-circle text-primary"></i>
                    <span>Tautan QR Code resmi yang dilampirkan: <a href="#" id="waVerifyLinkText"
                            target="_blank" style="color: var(--primary); text-decoration: underline;"></a></span>
                </div>

                <div
                    style="display: flex; justify-content: flex-end; gap: 8px; border-top: 1px solid var(--border-color); padding-top: 14px;">
                    <button type="button" onclick="closeModalWa()" class="btn btn-outline"
                        style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">Tutup</button>
                    <button type="button" onclick="kirimPesanWaSekarang()" class="btn"
                        style="background: #22c55e; color: #ffffff; padding: 8px 18px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); font-weight: 700; border: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fab fa-whatsapp" style="font-size: var(--text-md, 1rem);"></i> Buka Chat WhatsApp &amp; Kirim
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL 3: Klaim Garansi Kartu Pelajar (1x Ganti Kartu Full, 3x Stiker) -->
    <div id="modalKlaimGaransi" class="modal-backdrop"
        style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
        <div class="card"
            style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 520px; max-height: 90vh; overflow-y: auto; box-shadow: 0 25px 50px rgba(0,0,0,0.4); padding: 22px;">
            <div
                style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;">
                <h4
                    style="margin: 0; font-size: var(--text-lg, 1.125rem); color: var(--text-color); font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-shield-alt text-warning"></i> Klaim Garansi Kartu Pelajar
                </h4>
                <button type="button" onclick="closeKlaimGaransi()"
                    style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer;">&times;</button>
            </div>

            <!-- Student Summary Info -->
            <div
                style="background: var(--bg-hover); border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); padding: 10px 14px; margin-bottom: 14px;">
                <div id="garansiPdNama" style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--text-color);">-
                </div>
                <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); margin-top: 2px;">
                    NISN: <span id="garansiPdNisn">-</span> &bull; Kelas: <span id="garansiPdRombel">-</span>
                </div>
            </div>

            <!-- Banner Garansi Aktif (Jika status sudah cetak) -->
            <div id="garansiActiveNotice"
                style="display: none; background: rgba(16,185,129,0.1); border: 1px solid rgba(16,185,129,0.25); color: var(--success, #059669); padding: 10px 14px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem); margin-bottom: 14px; align-items: center; gap: 8px;">
                <i class="fas fa-check-circle" style="font-size: var(--text-lg, 1.125rem); flex-shrink: 0;"></i>
                <div>
                    <strong>Status Kartu: Sudah Dicetak</strong><br>
                    Garansi resmi otomatis berlaku untuk kedua fasilitas (Ganti Kartu Penuh &amp; Cetak Stiker).
                </div>
            </div>

            <!-- Banner Garansi Belum Aktif (Jika status belum cetak) -->
            <div id="garansiNotActiveNotice"
                style="display: none; background: rgba(245,158,11,0.12); border: 1px solid rgba(245,158,11,0.3); color: var(--warning, #d97706); padding: 10px 14px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem); margin-bottom: 14px; align-items: center; gap: 8px;">
                <i class="fas fa-exclamation-triangle" style="font-size: var(--text-lg, 1.125rem); flex-shrink: 0;"></i>
                <div>
                    <strong>Garansi Belum Berlaku:</strong> Kartu fisik belum dicetak (Status: Belum Dicetak). Garansi
                    resmi
                    baru otomatis berlaku setelah kartu berstatus Sudah Dicetak.
                </div>
            </div>

            <form id="formKlaimGaransi" method="POST" data-no-ajax="true">
                <input type="hidden" name="peserta_didik_id" id="garansiPdId">

                <div style="margin-bottom: 14px;">
                    <label
                        style="display: block; font-size: var(--text-base, 0.875rem); font-weight: 700; margin-bottom: 6px; color: var(--text-color);">
                        Pilih Fasilitas Garansi yang Diklaim <span style="color: var(--danger, #ef4444);">*</span>
                    </label>
                    <div style="display: flex; flex-direction: column; gap: 10px;">
                        <label
                            style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); cursor: pointer; background: var(--bg-hover);">
                            <input type="radio" name="jenis_klaim" id="optGaransiKartu" value="ganti_kartu_full"
                                style="margin-top: 3px;">
                            <div>
                                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                                    <i class="fas fa-id-card me-1 text-primary"></i> Ganti Kartu Penuh (Fisik PVC/RFID
                                    &amp; Stiker Baru)
                                </div>
                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                    Sisa kuota: <strong id="garansiSisaKartu" style="color: var(--primary);">0
                                        kali</strong>
                                </div>
                            </div>
                        </label>

                        <label
                            style="display: flex; align-items: flex-start; gap: 10px; padding: 12px; border: 1px solid var(--border-color); border-radius: var(--radius-md, 8px); cursor: pointer; background: var(--bg-hover);">
                            <input type="radio" name="jenis_klaim" id="optGaransiStiker" value="cetak_stiker"
                                style="margin-top: 3px;">
                            <div>
                                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">
                                    <i class="fas fa-sticky-note me-1 text-warning"></i> Cetak Ulang Stiker Kartu
                                    Pelajar
                                    Saja
                                </div>
                                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 2px;">
                                    Sisa kuota: <strong id="garansiSisaStiker" style="color: var(--primary);">0
                                        kali</strong>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <label
                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 4px; color: var(--text-color);">
                        Alasan / Kendala Klaim <span style="color: var(--danger, #ef4444);">*</span>
                    </label>
                    <textarea name="alasan" id="garansiAlasan" rows="3" required class="form-control"
                        placeholder="Contoh: Kartu fisik patah / chip RFID rusak tidak terbaca / stiker pudar..."
                        style="width: 100%; padding: 8px 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem);"></textarea>
                </div>

                <div style="display: flex; justify-content: flex-end; gap: 8px;">
                    <button type="button" onclick="closeKlaimGaransi()" class="btn btn-outline"
                        style="padding: 7px 14px; font-size: var(--text-sm, 0.8125rem);">Batal</button>
                    <button type="submit" id="btnSubmitGaransi" class="btn btn-primary"
                        style="padding: 7px 18px; font-size: var(--text-sm, 0.8125rem);">
                        <i class="fas fa-check me-1"></i> Simpan Klaim Garansi
                    </button>
                </div>
            </form>
        </div>
    </div>

