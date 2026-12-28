        <!-- Modal 3: Pratinjau Dokumen Berkas dari HDD Komputer -->
        <div class="modal-overlay" id="modalPreviewDokumen"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.65); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center; padding: 20px;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 900px; height: 85vh; box-shadow: 0 25px 50px rgba(0,0,0,0.4); display: flex; flex-direction: column; overflow: hidden;">
                <div
                    style="padding: 14px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.02); flex-shrink: 0;">
                    <div
                        style="display: flex; align-items: center; gap: 8px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 70%;">
                        <i class="fas fa-file-lines text-success"></i>
                        <span id="previewTitle"
                            style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color); overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                            Pratinjau Dokumen Arsip
                        </span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <a href="#" id="previewDownloadBtn" class="btn btn-outline"
                            style="padding: 6px 12px; font-size: var(--text-sm, 0.8125rem); border-radius: var(--radius-sm, 6px);"
                            title="Unduh Berkas ke Komputer">
                            <i class="fas fa-download me-1"></i> Unduh
                        </a>
                        <button type="button" id="btnClosePreview"
                            style="background: none; border: none; font-size: var(--text-xl, 1.25rem); color: var(--text-muted); cursor: pointer; padding: 4px 8px;" aria-label="Tutup">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>

                <div
                    style="flex: 1; background: #525659; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    <iframe id="previewIframe" src="about:blank"
                        style="width: 100%; height: 100%; border: none; display: none;"></iframe>
                    <img id="previewImage" src="" alt="Preview Berkas"
                        style="max-width: 100%; max-height: 100%; object-fit: contain; display: none;">
                </div>
            </div>
        </div>
