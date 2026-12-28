        <!-- Modal 5: Filter & Cetak Buku Agenda Surat Keluar -->
        <div class="modal-overlay" id="modalAgendaKeluar"
            style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.55); backdrop-filter: blur(4px); z-index: 99999 !important; align-items: center; justify-content: center;">
            <div class="modal-container"
                style="background: var(--card-bg); border: 1px solid var(--border-color); border-radius: var(--radius-xl, 16px); width: 100%; max-width: 480px; box-shadow: 0 20px 40px rgba(0,0,0,0.3); overflow: hidden;">
                <div
                    style="padding: 16px 20px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
                    <h4
                        style="font-size: var(--text-md, 1rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-print text-primary"></i> Cetak Buku Agenda Surat Keluar
                    </h4>
                    <button type="button" id="btnCloseModalAgendaKeluar"
                        style="background: none; border: none; font-size: var(--text-lg, 1.125rem); color: var(--text-muted); cursor: pointer;" aria-label="Tutup">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                {{-- data-no-ajax: halaman indeks punya datatable, sehingga
                     dashboard-live-search.js meng-intersep submit GET dan
                     membatalkannya (lembar cetak tak terbuka). --}}
                <form action="{{ route('dashboard.persuratan.keluar.agenda.cetak') }}" method="GET"
                    target="_blank" data-no-ajax
                    style="padding: 20px; display: flex; flex-direction: column; gap: 14px;">
                    <div>
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                            Rentang Tanggal Surat (Opsional):
                        </label>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                            <input type="date" name="tanggal_mulai" class="form-control"
                                style="height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                            <input type="date" name="tanggal_selesai" class="form-control"
                                style="height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-sm, 0.8125rem);">
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Tahun:
                            </label>
                            <select name="tahun" class="form-control" data-searchable
                                style="height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                @for ($y = date('Y'); $y >= 2024; $y--)
                                    <option value="{{ $y }}">{{ $y }}</option>
                                @endfor
                            </select>
                        </div>
                        <div>
                            <label
                                style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                                Bulan (Opsional):
                            </label>
                            <select name="bulan" class="form-control" data-searchable
                                style="height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                                <option value="">Semua Bulan (1 Tahun)</option>
                                @foreach ([1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'] as $mNum => $mName)
                                    <option value="{{ $mNum }}">{{ $mName }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label
                            style="display: block; font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-color); margin-bottom: 4px;">
                            Kode Indeks Klasifikasi (Opsional):
                        </label>
                        <select name="kode_indeks" class="form-control" data-searchable
                            style="height: 38px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">
                            <option value="">Semua Indeks Klasifikasi</option>
                            @foreach ($indeksList as $idx)
                                <option value="{{ $idx->kode }}">{{ $idx->kode }} - {{ $idx->judul }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 6px;">
                        <button type="button" id="btnCancelModalAgendaKeluar" class="btn btn-outline"
                            style="padding: 8px 16px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem);">Batal</button>
                        <button type="submit" class="btn btn-primary"
                            style="padding: 8px 18px; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); display: inline-flex; align-items: center; gap: 6px;">
                            <i class="fas fa-print"></i> Buka Lembar Cetak
                        </button>
                    </div>
                </form>
            </div>
        </div>
