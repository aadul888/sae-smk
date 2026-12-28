@extends('layouts.dashboard')

@section('title', 'Guru Piket — SAE')
@section('dash_title', 'Guru Piket')

@section('content')
    <!-- Banner Header Piket -->
    <div class="dash-banner">
        <div>
            <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 4px;">
                <span class="badge badge-primary">Guru Piket</span>
                <span class="badge badge-outline">{{ date('l, d F Y') }}</span>
            </div>
            <h2 style="font-size: var(--text-2xl, 1.5rem); font-weight: 800; color: var(--text-color); margin: 0 0 4px 0;">
                Guru Piket
            </h2>
            <p style="color: var(--text-muted); font-size: var(--text-base, 0.875rem); margin: 0;">
                Monitoring KBM dan izin siswa harian.
            </p>
        </div>

        <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
            <a href="{{ route('dashboard.guru') }}" class="btn btn-outline"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); text-decoration: none;"
                title="Dashboard Pokok Guru" aria-label="Dashboard Pokok Guru">
                <i class="fas fa-arrow-left"></i>
            </a>
            <a href="{{ route('dashboard.piket.izin.index') }}" class="btn btn-primary"
                style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); background: var(--purple, #8b5cf6); border-color: var(--purple, #8b5cf6); text-decoration: none;"
                title="Buat Surat Izin Siswa" aria-label="Buat Surat Izin Siswa">
                <i class="fas fa-ticket-alt"></i>
            </a>
        </div>
    </div>

    <!-- Quick Shortcuts Modul Guru Piket -->
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 16px; margin-bottom: 26px;">
        <a href="{{ route('dashboard.piket.izin.index') }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(139, 92, 246, 0.15); color: var(--purple, #8b5cf6); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-ticket-alt"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">e-Izin Keluar/Masuk</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Penerbitan dispensasi siswa</div>
            </div>
        </a>

        <a href="{{ route('dashboard.piket.jurnal.index') }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(59, 130, 246, 0.15); color: var(--primary, #3b82f6); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-clipboard-list"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Jurnal Guru Piket</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Catatan kejadian &amp; KBM</div>
            </div>
        </a>

        <a href="{{ route('dashboard.presensi-mengajar.index') }}" class="card" style="padding: 16px 20px; border-radius: var(--radius-lg, 12px); margin: 0; text-decoration: none; color: inherit; border: 1px solid var(--border-color); display: flex; align-items: center; gap: 14px; transition: all 0.2s ease;">
            <div style="width: 42px; height: 42px; border-radius: var(--radius-lg, 12px); background: rgba(16, 185, 129, 0.15); color: var(--success, #10b981); display: flex; align-items: center; justify-content: center; font-size: var(--text-xl, 1.25rem);">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div>
                <div style="font-weight: 700; font-size: var(--text-base, 0.875rem); color: var(--text-color);">Presensi Guru Mengajar</div>
                <div style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted);">Monitoring kehadiran KBM</div>
            </div>
        </a>
    </div>

    <!-- Jadwal KBM Hari Ini -->
    <div class="card" style="padding: 20px 24px; border-radius: var(--radius-lg, 12px); margin-bottom: 24px;">
        <h3 style="font-size: var(--text-lg, 1.125rem); font-weight: 800; color: var(--text-color); margin: 0 0 14px 0;">
            Jadwal KBM Terjadwal
        </h3>
        <div class="table-responsive-stack">
            <table class="table" style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Mata Pelajaran</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Kelas / Rombel</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase;">Guru Pengampu</th>
                        <th style="padding: 10px 14px; font-size: var(--text-xs, 0.75rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center;">Beban Jam</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($jadwalHariIni as $j)
                        <tr style="border-bottom: 1px solid var(--border-color); font-size: var(--text-base, 0.875rem);">
                            <td style="padding: 10px 14px; font-weight: 700; color: var(--text-color);">{{ $j->nama_mata_pelajaran }}</td>
                            <td style="padding: 10px 14px;"><span class="badge badge-accent">{{ $j->rombel_nama }}</span></td>
                            <td style="padding: 10px 14px; color: var(--text-color);">{{ $j->guru_nama ?: '-' }}</td>
                            <td style="padding: 10px 14px; text-align: center; font-weight: 700;">{{ $j->jam_mengajar_per_minggu }} JP</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" style="padding: 24px; text-align: center; color: var(--text-muted);">
                                Belum ada data pembelajaran tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
