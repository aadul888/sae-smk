    <style>
        .btn-photo-tab.active {
            background: var(--primary, #0ea5e9) !important;
            color: #fff !important;
            border-color: var(--primary, #0ea5e9) !important;
        }
        .category-step {
            border: 2px solid rgba(14, 165, 233, 0.45);
            background: linear-gradient(180deg, rgba(14, 165, 233, 0.12), rgba(14, 165, 233, 0.03));
            border-radius: var(--radius-xl, 16px);
            padding: 16px;
            margin-bottom: 1.25rem;
            position: relative;
            box-shadow: 0 8px 24px rgba(14, 165, 233, 0.15);
        }
        .category-step.answered {
            border-color: rgba(16, 185, 129, 0.5);
            background: linear-gradient(180deg, rgba(16, 185, 129, 0.10), rgba(16, 185, 129, 0.02));
            box-shadow: 0 8px 24px rgba(16, 185, 129, 0.12);
        }
        .category-step-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 14px;
        }
        .category-step-num {
            flex: 0 0 auto;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: var(--text-md, 1rem);
            color: #fff;
            background: linear-gradient(135deg, #0ea5e9, #06b6d4);
            box-shadow: 0 4px 12px rgba(14, 165, 233, 0.4);
        }
        .category-step-title {
            font-weight: 800;
            font-size: var(--text-md, 1rem);
            color: var(--text-heading);
            line-height: 1.2;
        }
        .category-step-sub {
            font-size: var(--text-xs, 0.75rem);
            color: var(--text-muted);
            margin-top: 2px;
        }
        .category-step-tag {
            margin-left: auto;
            align-self: flex-start;
            font-size: var(--text-2xs, 0.65rem);
            font-weight: 800;
            letter-spacing: 0.06em;
            color: #fff;
            background: linear-gradient(135deg, #f59e0b, #f97316);
            padding: 4px 10px;
            border-radius: var(--radius-full, 999px);
            white-space: nowrap;
        }
        .etamu-category-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 10px;
        }
        @media (min-width: 520px) {
            .etamu-category-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        .category-option {
            cursor: pointer;
            border: 2px solid var(--border-glass, rgba(255, 255, 255, 0.12));
            border-radius: var(--radius-lg, 12px);
            padding: 14px 10px;
            text-align: center;
            transition: all 0.18s ease;
            background: var(--card-bg, rgba(255, 255, 255, 0.04));
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 6px;
            position: relative;
            user-select: none;
        }
        .category-option:hover {
            border-color: var(--primary, #0ea5e9);
            transform: translateY(-2px);
            background: rgba(14, 165, 233, 0.08);
        }
        .category-option input[type="radio"] {
            position: absolute;
            opacity: 0;
            width: 0;
            height: 0;
            pointer-events: none;
        }
        .category-option.active {
            border-color: var(--primary, #0ea5e9);
            background: rgba(14, 165, 233, 0.16);
            color: var(--primary, #0ea5e9);
            font-weight: 700;
            transform: translateY(-2px);
            box-shadow: 0 6px 18px rgba(14, 165, 233, 0.25);
        }
        .category-option.active::after {
            content: "\f058";
            font-family: "Font Awesome 6 Free", "Font Awesome 6 Pro", "FontAwesome";
            font-weight: 900;
            position: absolute;
            top: 6px;
            right: 8px;
            font-size: var(--text-md, 0.95rem);
            color: var(--primary, #0ea5e9);
        }
        .category-icon {
            font-size: var(--text-2xl, 1.6rem);
            line-height: 1;
            margin-bottom: 2px;
        }
        .category-label {
            font-size: var(--text-xs, 0.8rem);
            line-height: 1.2;
            font-weight: 700;
            color: var(--text-heading);
        }
        .category-option.active .category-label {
            color: var(--primary, #0ea5e9);
        }
        .category-hint {
            font-size: var(--text-2xs, 0.68rem);
            color: var(--text-muted);
            line-height: 1.1;
        }
        .student-lookup-box {
            background: rgba(14, 165, 233, 0.05);
            border: 1px solid rgba(14, 165, 233, 0.2);
            border-radius: var(--radius-lg, 12px);
            padding: 12px 14px;
            margin-bottom: 12px;
        }
        .student-search-wrapper {
            position: relative;
            margin-bottom: 6px;
        }
        .student-search-input-wrap {
            position: relative;
        }
        .student-search-spinner {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary, #0ea5e9);
        }
        .student-dropdown-results {
            position: absolute;
            top: calc(100% + 4px);
            left: 0;
            right: 0;
            background: var(--card-bg, #1e293b);
            border: 1.5px solid var(--primary, #0ea5e9);
            border-radius: var(--radius-lg, 12px);
            box-shadow: 0 12px 28px rgba(0, 0, 0, 0.35);
            z-index: 1000;
            max-height: 240px;
            overflow-y: auto;
        }
        .student-search-item {
            padding: 10px 14px;
            border-bottom: 1px solid var(--border-glass, rgba(255, 255, 255, 0.08));
            cursor: pointer;
            transition: background 0.15s ease;
            text-align: left;
            width: 100%;
            display: block;
            background: none;
            border-left: none;
            border-right: none;
            border-top: none;
            color: inherit;
        }
        .student-search-item:last-child {
            border-bottom: none;
        }
        .student-search-item:hover, .student-search-item:focus {
            background: rgba(14, 165, 233, 0.15);
            outline: none;
        }
        .student-item-main {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 700;
            font-size: var(--text-sm, 0.85rem);
            color: var(--text-heading, #fff);
        }
        .student-item-meta {
            font-size: var(--text-xs, 0.72rem);
            color: var(--text-muted, #94a3b8);
            margin-top: 2px;
        }
        .student-selected-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.15), rgba(16, 185, 129, 0.05));
            border: 1.5px solid rgba(16, 185, 129, 0.4);
            border-radius: var(--radius-lg, 12px);
            padding: 10px 14px;
        }
        .student-selected-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: rgba(16, 185, 129, 0.2);
            color: #10b981;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: var(--text-lg, 1.1rem);
            flex-shrink: 0;
        }
        .student-selected-info {
            flex: 1;
        }
        .student-selected-name {
            font-weight: 800;
            font-size: var(--text-sm, 0.875rem);
            color: var(--text-heading, #fff);
        }
        .student-selected-sub {
            font-size: var(--text-xs, 0.72rem);
            color: var(--text-muted, #94a3b8);
        }
        .btn-clear-student {
            background: rgba(239, 68, 68, 0.15);
            color: #ef4444;
            border: none;
            border-radius: var(--radius-sm, 6px);
            padding: 4px 8px;
            font-size: var(--text-xs, 0.75rem);
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 4px;
            transition: background 0.15s ease;
        }
        .btn-clear-student:hover {
            background: rgba(239, 68, 68, 0.25);
        }
    </style>
