    <style>
        .kedisiplinan-stat-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr) !important;
            gap: 14px;
            margin-bottom: 20px;
        }
        @media (max-width: 1200px) {
            .kedisiplinan-stat-grid {
                grid-template-columns: repeat(2, 1fr) !important;
            }
        }
        @media (max-width: 640px) {
            .kedisiplinan-stat-grid {
                grid-template-columns: repeat(2, 1fr) !important;
                gap: 10px;
            }
        }
        .rekap-charts-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 18px;
            margin-bottom: 24px;
        }
        .periode-nav-desktop {
            scrollbar-width: none !important;
            -ms-overflow-style: none !important;
        }
        .periode-nav-desktop::-webkit-scrollbar {
            display: none !important;
            width: 0 !important;
            height: 0 !important;
        }
        .table-responsive-stack {
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.15) transparent;
        }
        .table-responsive-stack::-webkit-scrollbar {
            height: 6px;
        }
        .table-responsive-stack::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.15);
            border-radius: var(--radius-xs, 4px);
        }
        @media (max-width: 900px) {
            .rekap-charts-grid {
                grid-template-columns: 1fr !important;
                gap: 14px;
                margin-bottom: 18px;
            }
        }
        @media (max-width: 767px) {
            /* Responsivitas Kartu Mobile Stack Kedisiplinan */
            .table-responsive-stack tbody tr {
                display: flex !important;
                flex-direction: column !important;
                padding: 10px 14px !important;
                margin-bottom: 10px !important;
            }
            .table-responsive-stack tbody tr td.cell-card-header {
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                font-weight: 800 !important;
                font-size: var(--text-base, 0.9375rem) !important;
                padding: 4px 0 8px 0 !important;
                border-bottom: 1px solid var(--border-color) !important;
                margin-bottom: 6px !important;
                text-align: left !important;
                order: -1 !important;
            }
            .table-responsive-stack tbody tr td.cell-card-header::before {
                content: none !important;
            }
            .table-responsive-stack tbody tr td.cell-card-header > * {
                max-width: 100% !important;
                text-align: left !important;
            }
            .table-responsive-stack tbody tr td.cell-card-header .cell-col-right {
                text-align: left !important;
            }
            .rekap-charts-container {
                padding: 12px 10px 0 10px !important;
            }
            .rekap-chart-card {
                padding: 14px !important;
            }
            .rekap-leaderboard-header {
                padding: 0 10px 10px 10px !important;
            }

            /* Navigasi Mobile: Cukup Dropdown Saja */
            .periode-nav-desktop {
                display: none !important;
            }
            .periode-nav-mobile {
                display: block !important;
                margin-bottom: 16px !important;
            }

            /* Seluruh Modal Kedisiplinan Responsif Mobile */
            .modal-backdrop {
                padding: 10px !important;
                align-items: center !important;
                justify-content: center !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch !important;
            }
            .modal-backdrop .card {
                max-width: 100% !important;
                width: 100% !important;
                max-height: calc(100vh - 24px) !important;
                overflow-y: auto !important;
                -webkit-overflow-scrolling: touch !important;
                padding: 18px 14px !important;
                margin: auto !important;
                box-sizing: border-box !important;
            }
            .modal-backdrop form div[style*="grid-template-columns"] {
                grid-template-columns: 1fr !important;
                gap: 10px !important;
            }
            .modal-backdrop form div[style*="justify-content: flex-end"],
            .modal-backdrop div[style*="justify-content: flex-end"] {
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 8px !important;
                width: 100% !important;
            }
            .modal-backdrop form div[style*="justify-content: flex-end"] > *,
            .modal-backdrop div[style*="justify-content: flex-end"] > * {
                flex: 1 1 calc(50% - 6px) !important;
                min-height: 38px !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                text-align: center !important;
            }
        }
        @media (max-width: 480px) {
            .modal-backdrop form div[style*="justify-content: flex-end"] > *,
            .modal-backdrop div[style*="justify-content: flex-end"] > * {
                flex: 1 1 100% !important;
            }
        }
    </style>
