    <style>
        .cal-legend-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px 14px;
            padding: 10px 14px;
            background: var(--bg-card, rgba(255, 255, 255, 0.03));
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg, 12px);
            margin-bottom: 16px;
            font-size: var(--text-xs, 0.75rem);
            color: var(--text-muted);
        }
        .cal-legend-item {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-weight: 600;
        }
        .cal-legend-dot {
            width: 10px;
            height: 10px;
            border-radius: 50%;
            display: inline-block;
        }
        .cal-table-wrap {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 10px;
            -webkit-overflow-scrolling: touch;
        }
        .cal-table {
            width: 100%;
            min-width: 660px;
            border-collapse: separate;
            border-spacing: 3px;
            table-layout: fixed;
        }
        .cal-th {
            padding: 5px 2px;
            text-align: center;
            font-size: var(--text-xs, 0.75rem);
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted);
        }
        .cal-day-cell {
            position: relative;
            padding: 5px 6px;
            border-radius: var(--radius-md, 8px);
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            min-height: 54px;
            vertical-align: top;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: flex-start;
            gap: 2px;
            box-sizing: border-box;
        }
        .cal-day-cell:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }
        .cal-day-cell.is-selected {
            outline: 2px solid var(--primary);
            outline-offset: 1px;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.25);
        }
        .cal-day-num {
            font-size: var(--text-sm, 0.8125rem);
            font-weight: 800;
            line-height: 1;
        }
        .cal-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: var(--text-2xs, 0.65rem);
            font-weight: 700;
            padding: 1px 5px;
            border-radius: var(--radius-sm, 5px);
            width: fit-content;
            max-width: 100%;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            margin-top: 1px;
        }
        .cal-time {
            font-size: var(--text-2xs, 0.625rem);
            color: var(--text-muted);
            margin-top: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .cal-detail-card {
            background: var(--bg-card);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg, 12px);
            padding: 10px 14px;
            margin-top: 10px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            transition: all 0.2s ease;
        }
        .cal-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
            flex-wrap: wrap;
        }
        .cal-header-title {
            font-weight: 700;
            font-size: var(--text-base, 0.875rem);
            color: var(--text-color);
        }
        .cal-text-desktop {
            display: inline;
            margin-left: 3px;
        }
        .cal-dot-mobile {
            display: none;
        }
        .cal-toolbar-group {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: nowrap !important;
        }
        .cal-tabs-segmented {
            display: inline-flex;
            align-items: center;
            background: var(--bg-card, rgba(255, 255, 255, 0.04));
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg, 10px);
            padding: 3px;
            gap: 4px;
        }
        .cal-tab-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 12px;
            border: none;
            background: transparent;
            color: var(--text-muted);
            border-radius: var(--radius-md, 7px);
            font-size: var(--text-xs, 0.75rem);
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }
        .cal-tab-btn:hover {
            color: var(--text-color);
            background: rgba(255, 255, 255, 0.06);
        }
        .cal-tab-btn.active {
            background: var(--primary, #3b82f6);
            color: #fff;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.35);
        }
        .cal-btn-nav {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 32px;
            padding: 0 8px;
            border-radius: var(--radius-md, 7px);
            border: 1px solid var(--border-color);
            background: var(--bg-card);
            color: var(--text-color);
            text-decoration: none;
            font-size: var(--text-sm, 0.8125rem);
            transition: all 0.15s ease;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .cal-btn-nav:hover {
            background: var(--bg-hover, rgba(255,255,255,0.06));
            border-color: var(--primary);
            color: var(--primary);
        }
        .cal-badge-text {
            display: inline;
        }
        .cal-indicators {
            display: flex;
            gap: 2px;
            flex-wrap: wrap;
            margin-top: 2px;
        }

        /* Mode Filter Kalender berdasarkan Dropdown Tampilkan */
        .cal-filter-izin-keluar .cal-day-cell:not([data-has-izin-keluar="1"]) {
            opacity: 0.22 !important;
            filter: grayscale(80%);
        }
        .cal-filter-izin-keluar .cal-day-cell[data-has-izin-keluar="1"] {
            border-color: #f59e0b !important;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.5) !important;
            background: rgba(245, 158, 11, 0.18) !important;
            transform: scale(1.03);
            position: relative;
            z-index: 2;
        }

        .cal-filter-surat-izin .cal-day-cell:not([data-has-surat-izin="1"]) {
            opacity: 0.22 !important;
            filter: grayscale(80%);
        }
        .cal-filter-surat-izin .cal-day-cell[data-has-surat-izin="1"] {
            border-color: #6366f1 !important;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.5) !important;
            background: rgba(99, 102, 241, 0.18) !important;
            transform: scale(1.03);
            position: relative;
            z-index: 2;
        }

        .cal-filter-kedisiplinan .cal-day-cell:not([data-has-kedisiplinan="1"]) {
            opacity: 0.22 !important;
            filter: grayscale(80%);
        }
        .cal-filter-kedisiplinan .cal-day-cell[data-has-kedisiplinan="1"] {
            border-color: #ef4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.5) !important;
            background: rgba(239, 68, 68, 0.18) !important;
            transform: scale(1.03);
            position: relative;
            z-index: 2;
        }

        .cal-filter-mapel .cal-day-cell:not([data-has-mapel="1"]) {
            opacity: 0.22 !important;
            filter: grayscale(80%);
        }
        .cal-filter-mapel .cal-day-cell[data-has-mapel="1"] {
            border-color: #10b981 !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.5) !important;
            background: rgba(16, 185, 129, 0.18) !important;
            transform: scale(1.03);
            position: relative;
            z-index: 2;
        }

        /* Mobile / Compact Mode (< 768px): Minimalisir teks, icon & warna saja, toolbar sejajar */
        @media (max-width: 768px) {
            .cal-text-desktop {
                display: none !important;
            }
            .cal-dot-mobile {
                display: inline-block;
                width: 6px;
                height: 6px;
                border-radius: 50%;
                background: #fff;
                vertical-align: middle;
            }
            .cal-header-bar {
                flex-direction: column;
                align-items: center;
                gap: 8px;
                margin-bottom: 12px;
            }
            .cal-header-title {
                text-align: center;
            }
            .cal-tabs-segmented {
                margin: 0 auto;
            }
            .cal-tab-btn {
                width: 40px;
                height: 32px;
                padding: 0;
                font-size: var(--text-base, 0.9rem);
            }
            /* Sejajarkan maju mundur, dropdown, dan reset dalam 1 baris tanpa wrap */
            .cal-toolbar-group {
                width: 100% !important;
                max-width: 360px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 4px !important;
                flex-wrap: nowrap !important;
                margin: 0 auto;
            }
            .cal-btn-nav {
                width: 32px !important;
                min-width: 32px !important;
                height: 32px !important;
                padding: 0 !important;
                flex: 0 0 32px !important;
            }
            #selectBulanKalender {
                flex: 1 1 auto !important;
                min-width: 0 !important;
                width: auto !important;
                height: 32px !important;
                font-size: var(--text-sm, 0.78rem) !important;
                padding: 2px 4px !important;
                text-align: center !important;
            }
            .cal-table {
                min-width: 480px;
                border-spacing: 2px;
            }
            .cal-day-cell {
                min-height: 48px;
                padding: 3px 2px;
                text-align: center;
                align-items: center;
            }
            .cal-day-num {
                font-size: var(--text-sm, 0.78rem);
            }
            /* Minimalisir teks: hanya warna dan icon saja */
            .cal-badge-text {
                display: none !important;
            }
            .cal-time {
                display: none !important;
            }
            .cal-badge {
                width: 22px;
                height: 22px;
                border-radius: 50%;
                padding: 0;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: var(--text-2xs, 0.65rem);
                margin: 1px auto 0 auto;
            }
            .cal-indicators {
                justify-content: center;
                margin-top: 1px;
                gap: 2px;
            }
            .cal-indicator-badge {
                padding: 1px 3px !important;
                font-size: var(--text-2xs, 0.55rem) !important;
            }
        }

        @media (max-width: 576px) {
            .dash-stat-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 8px !important;
                margin-bottom: 14px !important;
            }
            .dash-stat-card {
                padding: 10px 12px !important;
            }
            .dash-stat-card .dash-stat-icon {
                width: 34px !important;
                height: 34px !important;
                font-size: var(--text-base, 0.875rem) !important;
            }
            .dash-stat-card .dash-stat-value {
                font-size: var(--text-md, 1.05rem) !important;
            }
            .dash-stat-card .dash-stat-label {
                font-size: var(--text-2xs, 0.6875rem) !important;
            }
            .dash-banner {
                padding: 12px 14px !important;
                gap: 12px !important;
                margin-bottom: 14px !important;
            }
            .cal-table-wrap {
                margin-left: -4px;
                margin-right: -4px;
                width: calc(100% + 8px);
                margin-bottom: 10px;
            }
            .cal-table {
                min-width: 420px;
                border-spacing: 2px;
            }
            .cal-th {
                padding: 6px 1px;
                font-size: var(--text-2xs, 0.6875rem);
            }
            .cal-day-cell {
                min-height: 48px;
                padding: 3px 2px;
                border-radius: var(--radius-sm, 6px);
            }
            .cal-day-num {
                font-size: var(--text-xs, 0.75rem);
            }
            .cal-legend-bar {
                gap: 4px 8px;
                padding: 4px 0;
                font-size: var(--text-2xs, 0.6875rem);
                margin-bottom: 10px;
            }
            .cal-detail-card {
                padding: 12px 14px;
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .cal-detail-body {
                display: grid !important;
                grid-template-columns: repeat(2, 1fr);
                gap: 8px !important;
                width: 100%;
            }
            #selectBulanKalender {
                font-size: var(--text-xs, 0.75rem) !important;
                height: 32px !important;
            }
            #selectKategoriKehadiran {
                min-width: 100% !important;
                width: 100% !important;
                font-size: var(--text-sm, 0.8125rem) !important;
            }
            .table-pd th, .table-pd td {
                padding: 8px 10px !important;
                font-size: var(--text-xs, 0.75rem) !important;
            }
        }

        @media (max-width: 420px) {
            .cal-table {
                min-width: 360px;
            }
            .cal-day-cell {
                min-height: 44px;
                padding: 2px 1px;
            }
            .cal-badge {
                width: 22px;
                height: 22px;
                font-size: var(--text-2xs, 0.65rem);
            }
        }
    </style>
