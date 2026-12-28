        <!-- Modal 2: Pembuatan Surat Keterangan Siswa Aktif Otomatis -->
        <div class="modal-overlay" id="modalSuratKeterangan"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 580px; box-shadow: 0 20px 40px rgba(0,0,0,0.3); overflow: hidden; max-height: 90vh; display: flex; flex-direction: column;">
                <div
                    style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center; flex-shrink: 0;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div
                            style="width: 36px; height: 36px; border-radius: var(--radius-md, 8px); background: rgba(99,102,241,0.12); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-lg, 1.125rem);">
                            <i class="fas fa-file-signature"></i>
                        </div>
                        <div>
                            <h4 id="modalKetTitle"
                                style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0;">
                                Terbitkan Surat Keterangan / Panggilan Siswa
                            </h4>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">
                                Terintegrasi dengan data induk siswa Dapodik, Kedisiplinan &amp; QR Code verifikasi.
                            </div>
                        </div>
                    </div>
                    <button type="button" id="btnCloseModalKet"
                        style="background: none; border: none; font-size: var(--text-lg, 1.125rem); color: var(--text-muted); cursor: pointer;" aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form id="formSuratKeterangan" action="{{ route('dashboard.persuratan.keterangan.store') }}"
                    method="POST" style="overflow-y: auto; flex: 1;">
                    @csrf
                    <input type="hidden" name="peserta_didik_id" id="inputPesertaDidikId" required>

                    <div style="padding: 20px; display: flex; flex-direction: column; gap: 14px;">
                        <!-- 1. Pilihan Jenis Surat -->
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Jenis Surat yang Diterbitkan: <span class="text-danger">*</span>
                            </label>
                            <select name="jenis_surat" id="selectJenisSuratKet" data-searchable
                                style="width: 100%; height: 38px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); font-weight: 600;"
                                required>
                                <option value="siswa_aktif">Surat Keterangan Siswa Aktif</option>
                                <option value="kelakuan_baik">Surat Keterangan Berkelakuan Baik</option>
                                <option value="panggilan_ortu">Surat Panggilan Orang Tua / Wali (Integrasi BK &amp; Kedisiplinan)</option>
                                <option value="rekomendasi">Surat Rekomendasi Siswa</option>
                            </select>
                        </div>

                        <!-- Autocomplete Siswa Dapodik -->
                        <div style="position: relative;">
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Cari Peserta Didik (Nama / NISN / NIPD): <span class="text-danger">*</span>
                            </label>
                            <div style="position: relative;">
                                <input type="search" id="searchSiswaInput"
                                    placeholder="Ketik nama, NISN, atau NIPD..." autocomplete="off" required
                                    data-people-search="{{ route('dashboard.people.search') }}"
                                    data-people-kind="siswa" data-people-target="#inputPesertaDidikId"
                                    data-people-require-selection="true"
                                    style="width: 100%; height: 40px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            </div>
                        </div>

                        <!-- Kartu Info Siswa Terpilih -->
                        <div id="selectedSiswaCard"
                            style="display: none; background: rgba(99,102,241,0.06); border: 1px solid rgba(99,102,241,0.2); border-radius: var(--radius-lg, 12px); padding: 12px 14px;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start;">
                                <div>
                                    <div
                                        style="font-size: var(--text-xs, 0.75rem); text-transform: uppercase; font-weight: 700; color: var(--primary);">
                                        <i class="fas fa-check-circle me-1"></i> Peserta Didik Terpilih
                                    </div>
                                    <div id="selectedSiswaNama"
                                        style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--text-color); margin: 2px 0;">
                                        -</div>
                                    <div style="font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                                        Identitas: <strong id="selectedSiswaNisn">-</strong> | Kelas: <strong
                                            id="selectedSiswaKelas">-</strong>
                                    </div>
                                </div>
                                <button type="button" id="btnChangeSiswa" class="btn btn-outline"
                                    style="padding: 4px 8px; font-size: var(--text-xs, 0.75rem); border-radius: var(--radius-sm, 6px);">
                                    Ganti
                                </button>
                            </div>
                        </div>

                        <!-- Kode Indeks Klasifikasi Surat -->
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Kode Indeks Klasifikasi Surat: <span class="text-danger">*</span>
                            </label>
                            <select name="kode_indeks" id="selectKodeIndeksKet" data-searchable
                                style="width: 100%; height: 38px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                                @foreach ($indeksList as $idx)
                                    <option value="{{ $idx->kode }}" {{ $idx->kode === 'KS.02.23' ? 'selected' : '' }}>{{ $idx->kode }} - {{ $idx->judul }} ({{ $idx->kategori }})</option>
                                @endforeach
                            </select>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                Pilih klasifikasi indeks surat. Nomor surat otomatis akan menyesuaikan format indeks
                                ini.
                            </div>
                        </div>

                        <!-- Nomor Surat Keterangan -->
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Nomor Surat Keterangan:
                            </label>
                            <div style="display: flex; gap: 8px;">
                                <input type="text" name="nomor_surat" id="inputNomorSuratKet"
                                    value="{{ $suggestedKetNumber }}"
                                    placeholder="Otomatis mengikuti template indeks..."
                                    style="flex: 1; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-family: monospace; font-size: var(--text-base, 0.875rem);">
                                <button type="button" class="btn btn-outline" id="btnAutoNumberKet"
                                    style="padding: 0 12px; height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);"
                                    title="Generate ulang nomor">
                                    <i class="fas fa-arrows-rotate"></i>
                                </button>
                            </div>
                            <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin-top: 3px;">
                                Format standar mengikuti template pengaturan:
                                <code>{kode_indeks}/{nomor}/{sekolah_kode}/{romawi_bulan}/{tahun}</code>.
                            </div>
                        </div>

                        <!-- Keperluan Surat -->
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Keperluan Penerbitan Surat: <span class="text-danger">*</span>
                            </label>
                            <select id="selectKeperluanPreset" data-searchable
                                style="width: 100%; height: 38px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem); margin-bottom: 6px;">
                                <option value="">-- Pilih Contoh Keperluan / Ketik Sendiri --</option>
                                <option value="Kelengkapan Berkas Tunjangan Gaji / Anak Orang Tua">Kelengkapan Berkas Tunjangan Gaji / Anak Orang Tua</option>
                                <option value="Pengurusan Beasiswa PIP / Prestasi">Pengurusan Beasiswa PIP / Prestasi</option>
                                <option value="Pembukaan Rekening Tabungan Bank">Pembukaan Rekening Tabungan Bank</option>
                                <option value="Pendaftaran BPJS / Asuransi Kesehatan">Pendaftaran BPJS / Asuransi Kesehatan</option>
                                <option value="Melanjutkan Studi / Pindah Sekolah">Melanjutkan Studi / Pindah Sekolah</option>
                                <option value="Pengurusan Visa / Paspor Kedutaan">Pengurusan Visa / Paspor Kedutaan</option>
                            </select>
                            <input type="text" name="keperluan" id="inputKeperluan"
                                placeholder="Tuliskan keperluan lengkap..."
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                        </div>

                        <!-- Rincian Khusus Surat Panggilan Orang Tua (Integrasi BK & Kedisiplinan) -->
                        <div id="sectionPanggilanOrtu"
                            style="display: none; background: rgba(239,68,68,0.05); border: 1px solid rgba(239,68,68,0.25); border-radius: var(--radius-lg, 12px); padding: 12px 14px; flex-direction: column; gap: 10px;">
                            <div
                                style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--danger, #ef4444); display: flex; align-items: center; gap: 6px;">
                                <i class="fas fa-calendar-check"></i> Rincian Jadwal &amp; Agenda Pertemuan dengan
                                Orang
                                Tua:
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 3px; color: var(--text-color);">Hari/Tanggal
                                        Menghadap:</label>
                                    <input type="date" name="tanggal_agenda" id="inputTanggalAgenda"
                                        value="{{ date('Y-m-d', strtotime('+1 day')) }}"
                                        style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 3px; color: var(--text-color);">Waktu
                                        / Pukul:</label>
                                    <input type="text" name="waktu_agenda" id="inputWaktuAgenda"
                                        value="08:30 WIB" placeholder="08:30 WIB"
                                        style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                            </div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 3px; color: var(--text-color);">Tempat:</label>
                                    <input type="text" name="tempat_agenda" id="inputTempatAgenda"
                                        value="Ruang Bimbingan Konseling (BK)" placeholder="Ruang BK / Ruang TAS"
                                        style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                                <div>
                                    <label
                                        style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 3px; color: var(--text-color);">Menghadap
                                        Kepada:</label>
                                    <input type="text" name="menghadap_agenda" id="inputMenghadapAgenda"
                                        value="Guru BK & Wali Kelas" placeholder="Guru BK / Wali Kelas"
                                        style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                                </div>
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; margin-bottom: 3px; color: var(--text-color);">Catatan
                                    Khusus Pembinaan (Opsional):</label>
                                <input type="text" name="catatan_khusus" id="inputCatatanKhusus"
                                    placeholder="Misal: Harap didampingi orang tua kandung..."
                                    style="width: 100%; height: 36px; padding: 0 10px; border: 1px solid var(--border-color); background: var(--card-bg); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                            </div>
                        </div>

                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Tanggal Surat:
                            </label>
                            <input type="date" name="tanggal_surat" value="{{ date('Y-m-d') }}"
                                style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid var(--border-color); background: var(--bg-hover); color: var(--text-color); border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);"
                                required>
                        </div>
                    </div>

                    <div
                        style="padding: 14px 20px; border-top: 1px solid var(--border-color); background: rgba(0,0,0,0.02); display: flex; justify-content: flex-end; gap: 10px; flex-shrink: 0;">
                        <button type="button" id="btnCancelModalKet" class="btn btn-outline"
                            style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            Batal
                        </button>
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 18px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            <i class="fas fa-floppy-disk me-1"></i> Simpan Surat Keterangan
                        </button>
                    </div>
                </form>
            </div>
        </div>
