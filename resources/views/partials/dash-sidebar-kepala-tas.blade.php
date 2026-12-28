        {{-- Tugas Tambahan / Modul: Tendik (Superadmin) atau Kepala TAS (Guru/Tendik yang bertugas Koordinator) --}}
        @if ($hasKepalaTas)
            <div class="dash-nav-group {{ $isKepalaTasActive ? 'open active-group' : '' }}">
                <button type="button" class="dash-nav-toggle">
                    <div class="dash-nav-toggle-main">
                        <span class="nav-icon"><i
                                class="fas fa-fw {{ $role === 'admin' ? 'fa-id-badge' : 'fa-user-tie' }}"></i></span>
                        <span class="nav-label">{{ $role === 'admin' ? 'Tendik' : 'Kepala TAS' }}</span>
                        @if ($role !== 'admin')
                            <span class="badge badge-primary"
                                style="font-size: var(--text-2xs, 0.6875rem); padding: 2px 6px; margin-left: 6px; border-radius: var(--radius-xs, 4px); font-weight: 700;">
                                Koordinator
                            </span>
                        @endif
                    </div>
                    <i class="fas fa-chevron-right arrow-icon"></i>
                </button>
                <div class="dash-nav-submenu">
                    @if ($can('menu_kepala_tas'))
                        <a href="{{ $role === 'admin' ? route('dashboard.tendik') : route('dashboard.tendik', ['bidang' => 'kepala-tas']) }}"
                            class="dash-nav-sublink {{ request()->routeIs('dashboard.tendik') && ($role === 'admin' ? !request()->has('bidang') || request()->query('bidang') === 'umum' || request()->query('bidang') === 'kepala-tas' : request()->query('bidang') === 'kepala-tas') ? 'active' : '' }}">
                            <span class="nav-icon sub-icon"><i class="fas fa-fw fa-gauge-high"></i></span>
                            <span
                                class="nav-label">{{ $role === 'admin' ? 'Dashboard' : 'Dashboard Kepala TAS' }}</span>
                        </a>
                    @endif

                    @include('partials.dash-sidebar-persuratan')

                    @include('partials.dash-sidebar-kesiswaan')

                    @include('partials.dash-sidebar-kepegawaian')

                    @include('partials.dash-sidebar-sarpras')

                    @include('partials.dash-sidebar-laboran')

                    @include('partials.dash-sidebar-perpustakaan')

                    @include('partials.dash-sidebar-teknisi')

                    @include('partials.dash-sidebar-keamanan')

                    @include('partials.dash-sidebar-fasilitas')
    </div>
    </div>
    @endif

