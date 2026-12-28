@extends('layouts.dashboard')

@section('title', 'Identitas Lengkap Peserta Didik — SAE')
@section('dash_title', 'Identitas Siswa')

@section('content')
    @php
        $studentPhoto = $pd->foto_url ?? null;
    @endphp

    {{-- Switcher Siswa Khusus Administrator --}}
    @if ($userRole === 'admin' && !empty($allPdList) && $allPdList->isNotEmpty())
        <div class="card"
            style="margin-bottom: 20px; padding: 12px 18px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.06); border: 1px dashed rgba(99,102,241,0.3);">
            <form method="GET" action="{{ route('dashboard.peserta-didik.identitas') }}"
                style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                <div
                    style="font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--primary); display: flex; align-items: center; gap: 6px;">
                    <i class="fas fa-user-shield"></i> Mode Administrator: Pratinjau Identitas Siswa
                </div>
                <div style="display: flex; align-items: center; gap: 8px;">
                    <select name="peserta_didik_id" onchange="this.form.submit()" class="form-control"
                        style="font-size: var(--text-sm, 0.8125rem); height: 36px; border-radius: var(--radius-md, 8px); min-width: 240px;">
                        @foreach ($allPdList as $item)
                            <option value="{{ $item->peserta_didik_id }}"
                                {{ $pd && $pd->peserta_didik_id === $item->peserta_didik_id ? 'selected' : '' }}>
                                {{ $item->nama }} ({{ $item->nama_rombel ?: 'Tanpa Kelas' }}) - NISN: {{ $item->nisn }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </form>
        </div>
    @endif

    <!-- 1. Header Banner Baku SAE -->
    <div class="dash-banner">
        <div style="display: flex; align-items: center; gap: 14px; min-width: 0;">
            @if ($studentPhoto)
                <div
                    style="flex-shrink: 0; width: 52px; height: 68px; border-radius: var(--radius-md, 8px); overflow: hidden;">
                    <img src="{{ $studentPhoto }}" alt="{{ $pd->nama ?? 'Siswa' }}"
                        style="width: 100%; height: 100%; object-fit: cover;"
                        onerror="this.style.display='none'; this.parentElement.style.display='none';">
                </div>
            @else
                <div
                    style="flex-shrink: 0; width: 52px; height: 52px; border-radius: var(--radius-lg, 12px); background: rgba(99,102,241,0.15); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem); font-weight: 800;">
                    {{ mb_substr($pd->nama ?? 'S', 0, 1) }}
                </div>
            @endif

            <div style="flex: 1; min-width: 0;">
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    Identitas Peserta Didik
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    {{ $pd->nama ?? 'Peserta Didik' }} &bull; {{ $pd->nama_rombel ?? 'Reguler' }}
                </p>
                <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-top: 6px;">
                    <span class="badge badge-primary">NISN {{ $pd->nisn ?? '-' }}</span>
                    <span class="badge badge-outline">NIK {{ $pd->nik ?? '-' }}</span>
                    @if ($waliKelas)
                        <span class="badge badge-outline">Wali: {{ $waliKelas['nama'] }}</span>
                    @endif
                    <span class="badge badge-success">Aktif</span>
                    <span class="badge badge-primary">{{ $pd->kurikulum_id_str ?: 'Kurikulum Merdeka' }}</span>
                </div>
            </div>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            @if ($userRole === 'orang_tua')
                <a href="{{ route('dashboard.orang-tua') }}" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                    title="Beranda Orang Tua" aria-label="Beranda Orang Tua">
                    <i class="fas fa-house"></i>
                </a>
            @else
                <a href="{{ route('dashboard.peserta-didik') }}" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                    title="Beranda Siswa" aria-label="Beranda Siswa">
                    <i class="fas fa-house"></i>
                </a>
            @endif

            @if (!empty($pd->nisn))
                <button type="button" class="btn btn-primary" onclick="openKartuPelajarModal('{{ $pd->nisn }}')"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    title="Kartu Pelajar Digital" aria-label="Kartu Pelajar Digital">
                    <i class="fas fa-qrcode"></i>
                </button>
            @endif
        </div>
    </div>

    <!-- 2. Formulir Biodata Lengkap Peserta Didik -->
    <div class="card"
        style="padding: 24px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color); background: var(--card-bg); margin-bottom: 24px;">
        @if ($pd)
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 24px;">
                <!-- Kolom 1: Data Pribadi Siswa -->
                <div
                    style="background: var(--bg-hover); padding: 20px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color);">
                    <div
                        style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--primary); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                        <i class="fas fa-user"></i> Data Pribadi Peserta Didik
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 10px; font-size: var(--text-sm, 0.8125rem);">
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Nama Lengkap:</span>
                            <strong style="color: var(--text-color);">{{ $pd->nama }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">NISN:</span>
                            <strong
                                style="color: var(--text-color); font-family: monospace;">{{ $pd->nisn ?: '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">NIK:</span>
                            <strong
                                style="color: var(--text-color); font-family: monospace;">{{ $pd->nik ?: '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">NIPD:</span>
                            <strong
                                style="color: var(--text-color); font-family: monospace;">{{ $pd->nipd ?: '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Tempat, Tanggal Lahir:</span>
                            <strong style="color: var(--text-color);">{{ $pd->tempat_lahir ?: '-' }},
                                {{ !empty($pd->tanggal_lahir) ? \Carbon\Carbon::parse($pd->tanggal_lahir)->translatedFormat('d F Y') : '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Jenis Kelamin:</span>
                            <strong
                                style="color: var(--text-color);">{{ $pd->jenis_kelamin === 'L' ? 'Laki-laki (L)' : 'Perempuan (P)' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Agama:</span>
                            <strong style="color: var(--text-color);">{{ $pd->agama_id_str ?: 'Islam' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Anak Ke-:</span>
                            <strong style="color: var(--text-color);">{{ $pd->anak_keberapa ?: '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Tinggi / Berat Badan:</span>
                            <strong
                                style="color: var(--text-color);">{{ $pd->tinggi_badan ? $pd->tinggi_badan . ' cm' : '-' }}
                                / {{ $pd->berat_badan ? $pd->berat_badan . ' kg' : '-' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Kebutuhan Khusus:</span>
                            <strong style="color: var(--text-color);">{{ $pd->kebutuhan_khusus ?: 'Tidak Ada' }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">No. Telepon / HP:</span>
                            <strong
                                style="color: var(--text-color);">{{ $pd->nomor_telepon_seluler ?: ($pd->nomor_telepon_rumah ?: '-') }}</strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span style="color: var(--text-muted);">Email Siswa:</span>
                            <strong style="color: var(--text-color);">{{ $pd->email ?: '-' }}</strong>
                        </div>
                        <div style="border-top: 1px solid var(--border-color); padding-top: 8px; margin-top: 4px;">
                            <div style="color: var(--text-muted); margin-bottom: 2px;">Alamat Tempat Tinggal:</div>
                            <div style="color: var(--text-color); font-weight: 600; line-height: 1.4;">
                                {{ $pd->alamat_jalan ?: 'Data alamat terdaftar di basis data Dapodik sekolah' }}</div>
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Data Akademik & Orang Tua -->
                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <!-- Data Akademik -->
                    <div
                        style="background: var(--bg-hover); padding: 20px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color);">
                        <div
                            style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--success, #10b981); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                            <i class="fas fa-graduation-cap"></i> Data Akademik &amp; Rombel Belajar
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px; font-size: var(--text-sm, 0.8125rem);">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Rombongan Belajar (Kelas):</span>
                                <strong style="color: var(--primary, #3b82f6);">{{ $pd->nama_rombel ?: '-' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Tingkat Pendidikan:</span>
                                <strong style="color: var(--text-color);">Kelas
                                    {{ $pd->tingkat_pendidikan_id ?: '-' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Kurikulum Pembelajaran:</span>
                                <strong
                                    style="color: var(--text-color);">{{ $pd->kurikulum_id_str ?: 'Kurikulum Merdeka' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Sekolah Asal:</span>
                                <strong style="color: var(--text-color);">{{ $pd->sekolah_asal ?: '-' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Tanggal Masuk Sekolah:</span>
                                <strong
                                    style="color: var(--text-color);">{{ !empty($pd->tanggal_masuk_sekolah) ? \Carbon\Carbon::parse($pd->tanggal_masuk_sekolah)->translatedFormat('d F Y') : '-' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Guru Wali Kelas:</span>
                                <strong style="color: var(--success, #10b981);">{{ $waliKelas['nama'] ?? 'Guru Wali Kelas' }}</strong>
                            </div>
                        </div>
                    </div>

                    <!-- Data Orang Tua & Wali -->
                    <div
                        style="background: var(--bg-hover); padding: 20px; border-radius: var(--radius-xl, 16px); border: 1px solid var(--border-color);">
                        <div
                            style="font-weight: 800; font-size: var(--text-md, 1rem); color: var(--warning, #f59e0b); margin-bottom: 14px; display: flex; align-items: center; gap: 8px; border-bottom: 1px solid var(--border-color); padding-bottom: 8px;">
                            <i class="fas fa-people-roof"></i> Data Orang Tua / Wali Murid
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px; font-size: var(--text-sm, 0.8125rem);">
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Nama Ayah Kandung:</span>
                                <strong style="color: var(--text-color);">
                                    {{ $pd->nama_ayah ?: '-' }}
                                    @if (str_contains(strtolower($pd->pekerjaan_ayah_id_str ?? ''), 'meninggal'))
                                        <span class="badge badge-danger"
                                            style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 4px;">Alm.</span>
                                    @endif
                                </strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Pekerjaan Ayah:</span>
                                <strong style="color: var(--text-color);">{{ $pd->pekerjaan_ayah_id_str ?: '-' }}</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Nama Ibu Kandung:</span>
                                <strong style="color: var(--text-color);">
                                    {{ $pd->nama_ibu ?: '-' }}
                                    @if (str_contains(strtolower($pd->pekerjaan_ibu_id_str ?? ''), 'meninggal'))
                                        <span class="badge badge-danger"
                                            style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 4px;">Almh.</span>
                                    @endif
                                </strong>
                            </div>
                            <div style="display: flex; justify-content: space-between;">
                                <span style="color: var(--text-muted);">Pekerjaan Ibu:</span>
                                <strong style="color: var(--text-color);">{{ $pd->pekerjaan_ibu_id_str ?: '-' }}</strong>
                            </div>
                            @if (!empty($pd->nama_wali))
                                <div
                                    style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-color); padding-top: 8px;">
                                    <span style="color: var(--text-muted);">Nama Wali Murid:</span>
                                    <strong style="color: var(--text-color);">{{ $pd->nama_wali }}
                                        ({{ $pd->pekerjaan_wali_id_str ?: 'Wali' }})</strong>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div style="padding: 32px 16px; text-align: center; color: var(--text-muted);">
                Data identitas peserta didik belum dimuat.
            </div>
        @endif
    </div>

    <!-- Modal Pratinjau Kartu Pelajar Digital (Layar Penuh, Bisa Digeser) -->
    @include('kartu-pelajar.modal-fullscreen')
@endsection

@push('scripts')
    <script src="{{ asset('js/html2canvas.min.js') }}"></script>
    <script
        src="{{ asset('js/peserta-didik.js') }}?v={{ file_exists(public_path('js/peserta-didik.js')) ? filemtime(public_path('js/peserta-didik.js')) : '1' }}">
    </script>
@endpush
