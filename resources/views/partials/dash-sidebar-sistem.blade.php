    {{-- Konfigurasi & Pengaturan Sistem (Collapsible) --}}
    @if ($hasSistem)
        <span class="nav-section-label">Sistem</span>

        @if ($hasPengaturan)
            @php
                $isSistemGroupActive =
                    request()->routeIs('dashboard.pengguna.*') ||
                    request()->routeIs('dashboard.pengguna') ||
                    request()->routeIs('dashboard.hak-akses.*') ||
                    request()->routeIs('dashboard.hak-akses') ||
                    request()->routeIs('dashboard.identitas-sekolah.*') ||
                    request()->routeIs('dashboard.identitas-sekolah') ||
                    request()->routeIs('dashboard.maintenance.*') ||
                    request()->routeIs('dashboard.maintenance');
            @endphp
            <div class="dash-nav-group {{ $isSistemGroupActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i class="fas fa-fw fa-sliders"></i></span>
                        <span class="nav-label">Pengaturan</span>
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">
                    @if ($can('menu_pengguna'))
                        <a href="{{ route('dashboard.pengguna.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.pengguna*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-users-gear"></i></span>
                            <span class="nav-label">Pengguna</span>
                        </a>
                    @endif

                    @if ($can('menu_hak_akses'))
                        <a href="{{ route('dashboard.hak-akses.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.hak-akses*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-shield-halved"></i></span>
                            <span class="nav-label">Hak Akses</span>
                        </a>
                    @endif

                    @if ($can('menu_pengaturan'))
                        <a href="{{ route('dashboard.identitas-sekolah.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.identitas-sekolah*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-school"></i></span>
                            <span class="nav-label">Identitas Sekolah</span>
                        </a>
                    @endif

                    @if ($can('menu_maintenance'))
                        <a href="{{ route('dashboard.maintenance.index') }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.maintenance*') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-server"></i></span>
                            <span class="nav-label">Arsip & Maintenance</span>
                        </a>
                    @endif
                </div>
            </div>
        @endif

        @if ($can('menu_update'))
            <a href="{{ route('dashboard.update') }}"
                class="dash-nav-link {{ request()->routeIs('dashboard.update*') ? 'active' : '' }}">
                <span class="nav-icon"><i class="fas fa-fw fa-arrows-rotate"></i></span>
                <span class="nav-label">Update Sistem</span>
                {{-- Badge "Baru": server memakai cache hasil cek terakhir (tanpa
                     git fetch); public/js/update-badge.js menyegarkan bila kosong. --}}
                @php($updatePending = \App\Services\UpdateService::cachedPendingUpdate())
                <span class="dash-nav-count" id="saeNavUpdateBadge" @if (!$updatePending) hidden @endif
                    title="Pembaruan tersedia"
                    data-check-url="{{ route('dashboard.update.check') }}">Baru</span>
            </a>
        @endif

        <a href="{{ route('about') }}"
            class="dash-nav-link {{ request()->routeIs('about') ? 'active' : '' }}">
            <span class="nav-icon"><i class="fas fa-fw fa-circle-info"></i></span>
            <span class="nav-label">Tentang Aplikasi</span>
        </a>

        @if ($role === 'admin')
            <a href="https://t.me/+CLDfb8uBIqQwNzg1" target="_blank" rel="noopener"
                class="dash-nav-link">
                <span class="nav-icon"><i class="fas fa-fw fa-paper-plane"></i></span>
                <span class="nav-label">Gabung Grup Telegram</span>
            </a>
        @endif
    @endif
