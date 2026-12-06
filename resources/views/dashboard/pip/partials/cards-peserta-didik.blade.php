<div class="dash-stat-grid"
    style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px;">
    <!-- 1. Total Peserta Didik -->
    <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background: rgba(99,102,241,0.12); color: var(--primary);">
            <i class="fas fa-users"></i>
        </div>
        <div class="dash-stat-info">
            <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--primary);">
                {{ number_format($pesertaDidikStats['total_siswa'] ?? 0, 0, ',', '.') }}
            </div>
            <div class="dash-stat-label">
                Total Peserta Didik{{ $activeRombel ? ' ' . $activeRombel->nama : '' }}
            </div>
        </div>
    </div>

    <!-- 2. Sudah Menerima PIP -->
    <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background: rgba(16,185,129,0.12); color: var(--success, #10b981);">
            <i class="fas fa-circle-check"></i>
        </div>
        <div class="dash-stat-info">
            <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--success, #10b981);">
                {{ number_format($pesertaDidikStats['sudah_menerima'] ?? 0, 0, ',', '.') }}
            </div>
            <div class="dash-stat-label">Sudah Menerima PIP</div>
        </div>
    </div>

    <!-- 3. Belum Menerima PIP -->
    <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background: rgba(245,158,11,0.12); color: var(--warning, #f59e0b);">
            <i class="fas fa-hourglass-half"></i>
        </div>
        <div class="dash-stat-info">
            <div class="dash-stat-value" style="font-size: var(--text-2xl, 1.5rem); color: var(--warning, #f59e0b);">
                {{ number_format($pesertaDidikStats['belum_menerima'] ?? 0, 0, ',', '.') }}
            </div>
            <div class="dash-stat-label">Belum Menerima PIP</div>
        </div>
    </div>

    <!-- 4. Total Nominal Diterima -->
    <div class="dash-stat-card">
        <div class="dash-stat-icon" style="background: rgba(6,182,212,0.12); color: var(--accent);">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="dash-stat-info">
            <div class="dash-stat-value" style="font-size: var(--text-xl, 1.25rem); color: var(--accent);">
                Rp {{ number_format($pesertaDidikStats['total_nominal'] ?? 0, 0, ',', '.') }}
            </div>
            <div class="dash-stat-label">Total Dana Diterima</div>
        </div>
    </div>
</div>
