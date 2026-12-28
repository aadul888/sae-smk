@extends('layouts.dashboard')

@section('title', 'Hak Akses & Peran — SAE')
@section('dash_title', 'Hak Akses & Peran')

@section('content')
    <div id="hakAksesContainer" data-active-role="{{ $activeRole }}"
        data-role-name="{{ $roles[$activeRole]['name'] ?? ucfirst($activeRole) }}"
        data-toggle-url="{{ route('dashboard.hak-akses.toggle') }}" data-sync-url="{{ route('dashboard.hak-akses.sync') }}"
        data-reset-url="{{ route('dashboard.hak-akses.reset') }}"
        data-add-module-url="{{ route('dashboard.hak-akses.add-module') }}"
        data-remove-module-url="{{ route('dashboard.hak-akses.remove-module') }}">

        <!-- Banner Header -->
        <div class="dash-banner">
            <div>
                <h2 style="font-size: var(--text-xl, 1.25rem); font-weight: 800; color: var(--text-color); margin: 0;">
                    Hak Akses &amp; Peran
                </h2>
                <p style="margin: 2px 0 0 0; font-size: var(--text-sm, 0.8125rem); color: var(--text-muted);">
                    Atur modul, menu sidebar, dan izin CRUD peran
                    <strong>{{ $roles[$activeRole]['name'] ?? ucfirst($activeRole) }}</strong>.
                </p>
            </div>
            <div class="dash-banner-actions" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                <button type="button" id="btnSyncModules" class="btn btn-primary"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem);"
                    title="Sinkronkan Modul Sistem &amp; Database" aria-label="Sinkronkan Modul Sistem & Database">
                    <i class="fas fa-arrows-rotate"></i>
                </button>
                <button type="button" id="btnResetDefault" class="btn btn-outline"
                    style="width: 38px; height: 38px; padding: 0; display: inline-flex; align-items: center; justify-content: center; border-radius: var(--radius-md, 8px); font-size: var(--text-md, 1rem); border-color: rgba(239, 68, 68, 0.4); color: var(--danger, #ef4444);"
                    title="Reset Default Matrix Izin ({{ $roles[$activeRole]['name'] ?? ucfirst($activeRole) }})" aria-label="Reset Default Matrix Izin">
                    <i class="fas fa-rotate-left"></i>
                </button>
            </div>
        </div>

        <!-- Tab Navigasi Baku SAE (.periode-nav-wrapper) -->
        <div class="periode-nav-wrapper" style="margin-bottom: 20px;">
            <div class="periode-nav-desktop">
                @foreach ($roles as $rKey => $rMeta)
                    <a href="{{ route('dashboard.hak-akses.index', ['role' => $rKey]) }}"
                        class="periode-nav-tab {{ $activeRole === $rKey ? 'active' : '' }}">
                        <i class="fas {{ $rMeta['icon'] }}"></i> {{ $rMeta['name'] }} ({{ $counts[$rKey] ?? 0 }})
                    </a>
                @endforeach
            </div>

            {{-- Mobile Responsive Dropdown Switcher --}}
            <div class="periode-nav-mobile">
                <div class="periode-mobile-select-box" style="margin-bottom: 0;">
                    <label><i class="fas fa-shield-halved text-primary me-1"></i> Pilih Peran / Bidang:</label>
                    <select class="periode-mobile-select form-select"
                        onchange="if(this.value) window.location.href=this.value;"
                        style="font-size: var(--text-base, 0.875rem); height: 42px; border-radius: var(--radius-lg, 12px); width: 100%; background: var(--bg-card, #131b2e); color: var(--text-color); border: 1px solid var(--border-color);">
                        @foreach ($roles as $rKey => $rMeta)
                            <option value="{{ route('dashboard.hak-akses.index', ['role' => $rKey]) }}"
                                {{ $activeRole === $rKey ? 'selected' : '' }}>
                                {{ $rMeta['name'] }} ({{ $counts[$rKey] ?? 0 }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <!-- Unified Datatable Hak Akses (Toolbar + Table + Pagination dalam 1 Card Terpadu) -->
        <div class="card datatable-card-wrapper" id="tableDataContainer">
            <!-- 1. Toolbar Header (Entries, Filters & Live Search) -->
            <div class="datatable-toolbar">
                <div
                    style="display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; align-items: center;">
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; align-items: center;">
                        <div class="toolbar-entries">
                            <label for="perPageSelect" style="margin: 0;">Tampilkan</label>
                            <select id="perPageSelect" class="per-page-select" style="height: 38px;">
                                <option value="10">10</option>
                                <option value="25" selected>25</option>
                                <option value="50">50</option>
                                <option value="all">Semua</option>
                            </select>
                            <span>entri</span>
                        </div>

                        <select id="filterGroup" class="toolbar-filter-select" style="min-width: 170px; height: 38px;">
                            <option value="">Semua Kelompok ({{ count($tableModules) }})</option>
                            @foreach ($groups as $g)
                                <option value="{{ $g }}">{{ $g }} ({{ $groupCounts[$g] ?? 0 }})
                                </option>
                            @endforeach
                        </select>

                        <button type="button" id="btnOpenAddModule" class="btn btn-primary"
                            style="padding: 7px 14px; font-size: var(--text-sm, 0.8125rem); height: 38px;">
                            <i class="fas fa-plus me-1"></i> Tambah Modul ke Peran
                        </button>

                        <span class="badge badge-outline" id="totalBadge" style="font-size: var(--text-xs, 0.75rem);">
                            Total: {{ count($tableModules) }} Modul
                        </span>
                    </div>

                    <div class="live-search-wrap" style="height: 38px;">
                        <i class="fas fa-search search-icon"></i>
                        <input type="text" id="liveSearch" placeholder="Cari nama modul / fitur..." autocomplete="off">
                        <button type="button" id="clearSearch" class="clear-search" title="Hapus pencarian" aria-label="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 2. Konten Datatable Responsive Stack -->
            <div class="table-responsive-stack" style="overflow-x: auto; width: 100%;">
                <table class="table table-hover table-hak-akses" id="hakAksesTable"
                    style="width: 100%; border-collapse: collapse; margin-bottom: 0;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <th class="module-th sortable-th" data-col="no"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 60px; text-align: center; cursor: pointer;">
                                No <span class="sort-icon">&#9650;&#9660;</span>
                            </th>
                            <th class="module-th sortable-th" data-col="modul"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; cursor: pointer;">
                                Modul &amp; Fitur Sistem <span class="sort-icon">&#9650;&#9660;</span>
                            </th>
                            <th class="module-th sortable-th" data-col="kelompok"
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; width: 170px; cursor: pointer;">
                                Kelompok <span class="sort-icon">&#9650;&#9660;</span>
                            </th>

                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: right; min-width: 270px;">
                                <div style="display: inline-flex; align-items: center; gap: 14px;">
                                    <span>Aksi:</span>
                                    <span style="color: var(--primary, #3b82f6); font-size: var(--text-xs, 0.75rem);" title="Tambah (Create)"><i
                                            class="fas fa-plus-circle me-1"></i>Tambah</span>
                                    <span style="color: var(--success, #10b981); font-size: var(--text-xs, 0.75rem);" title="Lihat (Read)"><i
                                            class="fas fa-eye me-1"></i>Lihat</span>
                                    <span style="color: var(--warning, #f59e0b); font-size: var(--text-xs, 0.75rem);" title="Ubah (Update)"><i
                                            class="fas fa-pen-to-square me-1"></i>Ubah</span>
                                    <span style="color: var(--danger, #ef4444); font-size: var(--text-xs, 0.75rem);" title="Hapus (Delete)"><i
                                            class="fas fa-trash me-1"></i>Hapus</span>
                                </div>
                            </th>
                            <th
                                style="padding: 12px 18px; font-size: var(--text-sm, 0.8125rem); font-weight: 700; color: var(--text-muted); text-transform: uppercase; text-align: center; width: 75px;">
                                Kelola
                            </th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        @forelse ($tableModules as $index => $item)
                            <tr class="module-row" data-modul="{{ strtolower($item['label']) }}"
                                data-kelompok="{{ strtolower($item['group']) }}"
                                data-name="{{ strtolower($item['label'] . ' ' . $item['key']) }}"
                                data-group="{{ $item['group'] }}"
                                style="border-bottom: 1px solid var(--border-color); transition: background 0.2s ease;">
                                <td class="row-number"
                                    style="padding: 14px 18px; font-weight: 600; color: var(--text-muted); text-align: center; font-size: var(--text-base, 0.875rem);"
                                    data-label="No">
                                    {{ $index + 1 }}
                                </td>
                                <td style="padding: 14px 18px; font-weight: 600; color: var(--text-color); font-size: var(--text-base, 0.875rem);"
                                    data-label="Modul">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <div
                                            style="width: 34px; height: 34px; border-radius: var(--radius-md, 8px); background: rgba(99, 102, 241, 0.1); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: var(--text-md, 1rem); flex-shrink: 0;">
                                            <i class="fas {{ $item['icon'] }}"></i>
                                        </div>
                                        <div style="display: flex; flex-direction: column; gap: 2px;">
                                            <span style="font-weight: 700;">{{ $item['label'] }}</span>
                                            <span
                                                style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); font-family: monospace;">{{ $item['key'] }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 14px 18px; font-size: var(--text-sm, 0.8125rem);" data-label="Kelompok">
                                    <span class="badge badge-primary"
                                        style="font-size: var(--text-xs, 0.75rem); padding: 4px 8px; border-radius: var(--radius-sm, 6px);">
                                        {{ $item['group'] }}
                                    </span>
                                </td>

                                <td style="padding: 14px 18px; text-align: right;" data-label="Aksi">
                                    <div class="table-actions"
                                        style="display: inline-flex; align-items: center; gap: 16px; justify-content: flex-end;">
                                        <!-- Tambah (Create) -->
                                        <div style="display: flex; align-items: center; gap: 6px;"
                                            title="Tambah (Create)">
                                            <i class="fas fa-plus-circle" style="color: var(--primary, #3b82f6); font-size: var(--text-md, 1rem);"></i>
                                            <label class="switch-container"
                                                style="position: relative; display: inline-block; width: 36px; height: 20px; margin: 0; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }};">
                                                <input type="checkbox" class="crud-toggle"
                                                    data-role="{{ $activeRole }}" data-key="{{ $item['key'] }}"
                                                    data-action="create" data-color="#3b82f6"
                                                    {{ $item['can_create'] ? 'checked' : '' }}
                                                    {{ $item['is_locked'] ? 'disabled' : '' }}
                                                    style="opacity: 0; width: 0; height: 0;">
                                                <span class="slider-toggle-crud"
                                                    style="position: absolute; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }}; inset: 0; background-color: {{ $item['can_create'] ? 'var(--primary, #3b82f6)' : '#64748b' }}; transition: .3s; border-radius: var(--radius-2xl, 20px);"></span>
                                            </label>
                                        </div>

                                        <!-- Lihat (Read) -->
                                        <div style="display: flex; align-items: center; gap: 6px;" title="Lihat (Read)">
                                            <i class="fas fa-eye" style="color: var(--success, #10b981); font-size: var(--text-md, 1rem);"></i>
                                            <label class="switch-container"
                                                style="position: relative; display: inline-block; width: 36px; height: 20px; margin: 0; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }};">
                                                <input type="checkbox" class="crud-toggle"
                                                    data-role="{{ $activeRole }}" data-key="{{ $item['key'] }}"
                                                    data-action="read" data-color="#10b981"
                                                    {{ $item['can_read'] ? 'checked' : '' }}
                                                    {{ $item['is_locked'] ? 'disabled' : '' }}
                                                    style="opacity: 0; width: 0; height: 0;">
                                                <span class="slider-toggle-crud"
                                                    style="position: absolute; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }}; inset: 0; background-color: {{ $item['can_read'] ? 'var(--success, #10b981)' : '#64748b' }}; transition: .3s; border-radius: var(--radius-2xl, 20px);"></span>
                                            </label>
                                        </div>

                                        <!-- Ubah (Update) -->
                                        <div style="display: flex; align-items: center; gap: 6px;" title="Ubah (Update)">
                                            <i class="fas fa-pen-to-square" style="color: var(--warning, #f59e0b); font-size: var(--text-md, 1rem);"></i>
                                            <label class="switch-container"
                                                style="position: relative; display: inline-block; width: 36px; height: 20px; margin: 0; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }};">
                                                <input type="checkbox" class="crud-toggle"
                                                    data-role="{{ $activeRole }}" data-key="{{ $item['key'] }}"
                                                    data-action="update" data-color="#f59e0b"
                                                    {{ $item['can_update'] ? 'checked' : '' }}
                                                    {{ $item['is_locked'] ? 'disabled' : '' }}
                                                    style="opacity: 0; width: 0; height: 0;">
                                                <span class="slider-toggle-crud"
                                                    style="position: absolute; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }}; inset: 0; background-color: {{ $item['can_update'] ? 'var(--warning, #f59e0b)' : '#64748b' }}; transition: .3s; border-radius: var(--radius-2xl, 20px);"></span>
                                            </label>
                                        </div>

                                        <!-- Hapus (Delete) -->
                                        <div style="display: flex; align-items: center; gap: 6px;" title="Hapus (Delete)">
                                            <i class="fas fa-trash" style="color: var(--danger, #ef4444); font-size: var(--text-md, 1rem);"></i>
                                            <label class="switch-container"
                                                style="position: relative; display: inline-block; width: 36px; height: 20px; margin: 0; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }};">
                                                <input type="checkbox" class="crud-toggle"
                                                    data-role="{{ $activeRole }}" data-key="{{ $item['key'] }}"
                                                    data-action="delete" data-color="#ef4444"
                                                    {{ $item['can_delete'] ? 'checked' : '' }}
                                                    {{ $item['is_locked'] ? 'disabled' : '' }}
                                                    style="opacity: 0; width: 0; height: 0;">
                                                <span class="slider-toggle-crud"
                                                    style="position: absolute; cursor: {{ $item['is_locked'] ? 'not-allowed' : 'pointer' }}; inset: 0; background-color: {{ $item['can_delete'] ? 'var(--danger, #ef4444)' : '#64748b' }}; transition: .3s; border-radius: var(--radius-2xl, 20px);"></span>
                                            </label>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 14px 18px; text-align: center;" data-label="Kelola">
                                    @if (!$item['is_locked'])
                                        <button type="button" class="btn-icon btn-remove-module"
                                            data-key="{{ $item['key'] }}" data-name="{{ $item['label'] }}"
                                            title="Hapus Modul {{ $item['label'] }} dari Peran {{ $roles[$activeRole]['name'] ?? ucfirst($activeRole) }}" aria-label="Hapus Modul {{ $item['label'] }} dari Peran {{ $roles[$activeRole]['name'] ?? ucfirst($activeRole) }}"
                                            style="background: rgba(239, 68, 68, 0.1); color: var(--danger, #ef4444); border: 1px solid rgba(239, 68, 68, 0.2); width: 32px; height: 32px; border-radius: var(--radius-md, 8px); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: all 0.2s;">
                                            <i class="fas fa-trash-can" style="font-size: var(--text-sm, 0.8125rem);"></i>
                                        </button>
                                    @else
                                        <span
                                            style="width: 32px; height: 32px; display: inline-flex; align-items: center; justify-content: center; color: var(--text-muted); opacity: 0.4;"
                                            title="Modul ini dikunci sistem">
                                            <i class="fas fa-lock" style="font-size: var(--text-sm, 0.8125rem);"></i>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5"
                                    style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                    <i class="fas fa-folder-open mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                    <div>Tidak ada modul yang tersedia untuk peran ini.</div>
                                </td>
                            </tr>
                        @endforelse
                        <tr id="noSearchResultRow" style="display: none;">
                            <td colspan="5"
                                style="padding: 30px; text-align: center; color: var(--text-muted); font-size: var(--text-base, 0.875rem);">
                                <i class="fas fa-magnifying-glass mb-2" style="font-size: var(--text-3xl, 1.875rem); opacity: 0.5;"></i>
                                <div>Tidak ada modul yang cocok dengan filter pencarian.</div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- 3. Footer Paginasi Terpadu Datatable -->
            <div class="datatable-footer">
                <div id="tablePaginationWrap" class="custom-pagination" style="margin: 0; padding: 0;"></div>
            </div>
        </div>

        <!-- Modal Tambah Modul ke Peran -->
        <div>
            <div id="modalAddModule" class="modal-backdrop"
                style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.6); z-index: 99999 !important; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
                <div class="card"
                    style="max-width: 520px; width: 92%; margin: 0; border-radius: var(--radius-xl, 16px); padding: 24px; box-shadow: 0 10px 30px rgba(0,0,0,0.4); border: 1px solid var(--border-color); background: var(--card-bg, #1e293b);">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid var(--border-color); padding-bottom: 12px;">
                        <h3
                            style="font-size: var(--text-lg, 1.125rem); font-weight: 700; color: var(--text-color); margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fas fa-plus-circle text-primary"></i> Tambah Modul ke
                            {{ $roles[$activeRole]['name'] ?? ucfirst(str_replace('_', ' ', $activeRole)) }}
                        </h3>
                        <button type="button" id="btnCloseAddModule"
                            style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: var(--text-lg, 1.125rem); padding: 4px;" aria-label="Tutup">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <form id="formAddModule">
                        <input type="hidden" name="role" value="{{ $activeRole }}">
                        <div class="form-group-compact" style="margin-bottom: 18px;">
                            <label
                                style="font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: var(--text-muted); margin-bottom: 6px; display: block;">
                                Pilih Modul Sistem <span style="color: var(--danger, #ef4444);">*</span>
                            </label>
                            <div style="position: relative; margin-bottom: 8px;">
                                <i class="fas fa-search"
                                    style="position: absolute; left: 12px; top: 50%; transform: translateY(-50%); font-size: var(--text-sm, 0.8125rem); color: var(--text-muted); pointer-events: none;"></i>
                                <input type="text" id="filterModuleOptions" placeholder="Ketik untuk mencari modul..."
                                    style="width: 100%; height: 36px; padding: 0 12px 0 34px; border: 1px solid rgba(255,255,255,0.15); background-color: var(--input-bg); color: var(--text-main); border-radius: var(--radius-sm, 6px); font-size: var(--text-sm, 0.8125rem); box-sizing: border-box;"
                                    autocomplete="off">
                            </div>
                            <select name="permission_key" id="selectAddModule" required
                                style="width: 100%; height: 42px; padding: 0 12px; border: 1px solid rgba(255,255,255,0.15); background-color: var(--card-bg) !important; color: var(--text-main) !important; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); box-sizing: border-box;">
                                <option value="" style="background-color: #1e293b; color: var(--text-muted, #94a3b8);">-- Pilih Modul
                                    untuk Ditambahkan --</option>
                                @forelse ($availableModulesToAdd as $groupName => $groupModules)
                                    <optgroup label="ðŸ“‚ {{ $groupName }}"
                                        style="color: var(--text-muted, #94a3b8); background-color: var(--dropdown-bg); font-size: var(--text-sm, 0.8125rem); font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;">
                                        @foreach ($groupModules as $mVal)
                                            <option value="{{ $mVal['key'] }}"
                                                style="background-color: #1e293b; color: #f8fafc; padding: 8px 12px;">
                                                {{ $mVal['label'] }} ({{ $mVal['key'] }})</option>
                                        @endforeach
                                    </optgroup>
                                @empty
                                    <option disabled style="background-color: #1e293b; color: var(--text-muted, #94a3b8);">Semua modul sistem
                                        sudah aktif untuk peran ini</option>
                                @endforelse
                                <optgroup label="─────────────────────"
                                    style="color: var(--text-muted); background-color: var(--dropdown-bg);"></optgroup>
                                <option value="__NEW_CUSTOM_MODULE__"
                                    style="background-color: var(--dropdown-bg); color: var(--primary); font-weight: 600; padding: 8px 12px;">
                                    + Daftarkan Modul Baru / Mendatang...</option>
                            </select>

                            <!-- Input Dinamis jika Mendaftarkan Modul Baru / Mendatang -->
                            <div id="customModuleFields"
                                style="display: none; flex-direction: column; gap: 8px; margin-top: 14px; padding: 14px; background: rgba(56, 189, 248, 0.06); border: 1px dashed rgba(56, 189, 248, 0.35); border-radius: var(--radius-lg, 12px);">
                                <label style="font-size: var(--text-sm, 0.8125rem); font-weight: 600; color: #38bdf8; display: block;">
                                    <i class="fas fa-sparkles me-1"></i> Nama Modul Baru / Mendatang <span
                                        style="color: var(--danger, #ef4444);">*</span>
                                </label>
                                <input type="text" id="inputCustomModuleName" name="custom_name"
                                    placeholder="Contoh: Perpustakaan Digital, Bimbingan Konseling"
                                    style="width: 100%; height: 38px; padding: 0 12px; border: 1px solid rgba(255,255,255,0.18); background-color: #1e293b; color: #f8fafc; border-radius: var(--radius-md, 8px); font-size: var(--text-base, 0.875rem); box-sizing: border-box;">
                                <p style="font-size: var(--text-xs, 0.75rem); color: var(--text-muted); margin: 2px 0 0 0;">
                                    Sistem akan otomatis membuat izin RBAC dan merefleksikannya di matriks hak akses serta
                                    sidebar.
                                </p>
                            </div>
                        </div>

                        <div
                            style="display: flex; justify-content: flex-end; gap: 10px; border-top: 1px solid var(--border-color); padding-top: 16px;">
                            <button type="button" id="btnCancelAddModule" class="btn btn-outline"
                                style="padding: 9px 18px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px);">Batal</button>
                            <button type="submit" id="btnSubmitAddModule" class="btn btn-primary"
                                style="padding: 9px 20px; font-size: var(--text-base, 0.875rem); border-radius: var(--radius-md, 8px); font-weight: 600;">
                                <i class="fas fa-plus me-1"></i> Tambahkan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script
        src="{{ asset('js/hak-akses.js') }}?v={{ file_exists(public_path('js/hak-akses.js')) ? filemtime(public_path('js/hak-akses.js')) : time() }}">
    </script>
@endpush
