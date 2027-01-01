@extends('nutrition-panel.layouts.main-layout')

@section('page-title', 'Custom Dishes | ' . __('language.page_main_title'))

@push('styles')
<link href="{{ asset('admin-assets/css/forms/theme-checkbox-radio.css') }}" rel="stylesheet">
<link href="{{ asset('admin-assets/css/plugins/table/datatable/datatables.css') }}" rel="stylesheet">
<link href="{{ asset('admin-assets/css/plugins/table/datatable/dt-global_style.css') }}" rel="stylesheet">

<style>
    .dish-page-wrapper {
        padding: 4px 6px 40px 6px;
        color: #1e293b;
        font-family: 'Plus Jakarta Sans', 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
    }

    /* Breadcrumb */
    .dish-breadcrumb {
        font-size: 12.5px;
        font-weight: 500;
        color: #64748b;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .dish-breadcrumb a {
        color: #64748b;
        text-decoration: none;
        transition: color 0.15s ease;
    }
    .dish-breadcrumb a:hover {
        color: #3b46f1;
    }
    .dish-breadcrumb .crumb-sep {
        color: #cbd5e1;
    }
    .dish-breadcrumb .crumb-active {
        color: #3b46f1;
        font-weight: 600;
    }

    /* Header */
    .dish-header-section {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 14px;
        margin-bottom: 20px;
    }
    .dish-title {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        letter-spacing: -0.025em;
        margin: 0;
        line-height: 1.2;
    }
    .dish-subtitle {
        font-size: 13.5px;
        color: #64748b;
        margin: 4px 0 0 0;
    }
    .dish-header-actions {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
    }
    .btn-secondary-dish {
        background: #ffffff;
        color: #334155 !important;
        border: 1.5px solid #e2e8f0;
        border-radius: 10px;
        padding: 9px 16px;
        font-size: 13px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 7px;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .btn-secondary-dish:hover {
        background: #f8fafc;
        border-color: #cbd5e1;
        color: #0f172a !important;
    }
    .btn-add-dish {
        background: linear-gradient(135deg, #3b46f1 0%, #2563eb 100%);
        color: #ffffff !important;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-size: 13.5px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        text-decoration: none !important;
        box-shadow: 0 4px 14px rgba(59, 70, 241, 0.28);
    }
    .btn-add-dish:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 18px rgba(59, 70, 241, 0.36);
        color: #ffffff !important;
    }

    /* KPI Grid */
    .dish-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 1199px) {
        .dish-stats-grid { grid-template-columns: repeat(2, 1fr); }
    }
    @media (max-width: 575px) {
        .dish-stats-grid { grid-template-columns: 1fr; }
    }
    .dish-stat-card {
        background: #ffffff;
        border: 1px solid #e8edf5;
        border-radius: 14px;
        padding: 16px 18px;
        display: flex;
        align-items: center;
        gap: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .dish-stat-card:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.05);
    }
    .stat-icon-circle {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .stat-icon-blue { background: #eff2fe; color: #3b46f1; }
    .stat-icon-green { background: #ecfdf5; color: #059669; }
    .stat-icon-amber { background: #fffbeb; color: #d97706; }
    .stat-icon-purple { background: #f3e8ff; color: #7c3aed; }
    .stat-number {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
        letter-spacing: -0.02em;
    }
    .stat-label {
        font-size: 12.5px;
        font-weight: 500;
        color: #64748b;
        margin-top: 3px;
    }

    /* Main Catalogue Card */
    .dish-catalogue-card {
        background: #ffffff;
        border: 1px solid #e8edf5;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
    }
    .catalogue-title-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
    }
    .catalogue-heading-wrap {
        display: flex;
        align-items: center;
        gap: 9px;
    }
    .title-accent-pill {
        width: 4px;
        height: 18px;
        background: #3b46f1;
        border-radius: 99px;
        flex-shrink: 0;
    }
    .catalogue-heading {
        font-size: 17px;
        font-weight: 700;
        color: #0f172a;
        margin: 0;
    }
    .catalogue-subheading {
        font-size: 12.5px;
        color: #64748b;
        margin: 3px 0 0 13px;
    }
    .table-count-pill {
        background: #f1f5f9;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        padding: 5px 12px;
        border-radius: 999px;
    }

    /* Unified Toolbar */
    .catalogue-toolbar {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        flex-wrap: nowrap !important;
        gap: 10px !important;
        padding: 10px 12px !important;
        background: #f8fafc;
        border: 1px solid #edf2f7;
        border-radius: 12px;
        margin-bottom: 16px;
    }
    .toolbar-left {
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
        flex: 1 1 auto !important;
        min-width: 0 !important;
    }
    .filter-search-wrap {
        position: relative !important;
        flex: 1 1 200px !important;
        min-width: 150px !important;
        max-width: 260px !important;
    }
    .filter-search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        color: #94a3b8;
        font-size: 13px;
        pointer-events: none;
        z-index: 2;
    }
    #customSearchInput {
        width: 100% !important;
        height: 38px !important;
        border-radius: 9px !important;
        border: 1.5px solid #e2e8f0 !important;
        padding: 0 12px 0 34px !important;
        font-size: 13px !important;
        font-weight: 500 !important;
        color: #0f172a !important;
        background: #ffffff !important;
        box-shadow: none !important;
        outline: none !important;
    }
    #customSearchInput:focus {
        border-color: #3b46f1 !important;
        box-shadow: 0 0 0 3px rgba(59, 70, 241, 0.1) !important;
    }
    .catalogue-toolbar select.filter-select {
        width: auto !important;
        flex: 0 0 auto !important;
        height: 38px !important;
        border-radius: 9px !important;
        border: 1.5px solid #e2e8f0 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        color: #334155 !important;
        background-color: #ffffff !important;
        padding: 0 30px 0 12px !important;
        cursor: pointer;
        box-shadow: none !important;
        margin: 0 !important;
        white-space: nowrap !important;
    }
    .catalogue-toolbar select.filter-select:focus {
        border-color: #3b46f1 !important;
        box-shadow: 0 0 0 3px rgba(59, 70, 241, 0.1) !important;
    }
    .btn-reset-filters {
        height: 38px !important;
        padding: 0 12px !important;
        border-radius: 9px !important;
        border: 1.5px solid #e2e8f0 !important;
        background: #ffffff !important;
        color: #475569 !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        cursor: pointer;
        white-space: nowrap !important;
        flex: 0 0 auto !important;
    }
    .btn-reset-filters:hover {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
    }

    /* Bulk Actions */
    .toolbar-right {
        display: flex !important;
        align-items: center !important;
        flex-wrap: nowrap !important;
        gap: 8px !important;
        flex: 0 0 auto !important;
    }
    .selected-count-tag {
        font-size: 12px;
        font-weight: 700;
        color: #3b46f1;
        background: #eff2fe;
        padding: 6px 10px;
        border-radius: 8px;
        white-space: nowrap;
        display: none;
    }
    .btn-action-tool {
        height: 38px !important;
        border-radius: 9px !important;
        padding: 0 13px !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        transition: all 0.15s ease;
        cursor: pointer;
        border: 1.5px solid transparent !important;
        white-space: nowrap !important;
        flex: 0 0 auto !important;
        box-shadow: none !important;
    }
    .btn-order-update {
        color: #3b46f1 !important;
        border-color: #c7d2fe !important;
        background: #eff2fe !important;
    }
    .btn-order-update:hover:not(:disabled) {
        background: #3b46f1 !important;
        border-color: #3b46f1 !important;
        color: #ffffff !important;
    }
    .btn-status-change {
        color: #334155 !important;
        border-color: #e2e8f0 !important;
        background: #ffffff !important;
    }
    .btn-status-change:hover:not(:disabled) {
        background: #f1f5f9 !important;
        color: #0f172a !important;
    }
    .btn-tool-delete {
        color: #dc2626 !important;
        border-color: #fecaca !important;
        background: #fef2f2 !important;
    }
    .btn-tool-delete:hover:not(:disabled) {
        background: #dc2626 !important;
        border-color: #dc2626 !important;
        color: #ffffff !important;
    }
    .btn-action-tool:disabled {
        opacity: 0.45 !important;
        cursor: not-allowed !important;
    }

    @media (max-width: 1299px) {
        .catalogue-toolbar,
        .toolbar-left,
        .toolbar-right {
            flex-wrap: wrap !important;
        }
        .filter-search-wrap {
            max-width: none !important;
            flex: 1 1 100% !important;
        }
        .toolbar-right {
            width: 100%;
            justify-content: flex-end;
        }
    }

    @media (max-width: 575px) {
        .catalogue-toolbar select.filter-select {
            flex: 1 1 calc(50% - 4px) !important;
        }
        .toolbar-right {
            justify-content: stretch;
        }
        .toolbar-right .btn-action-tool {
            flex: 1 1 auto !important;
            justify-content: center !important;
        }
    }

    /* DataTable */
    .dish-table-scroll {
        width: 100%;
        overflow-x: auto;
        border: 1px solid #edf2f7;
        border-radius: 12px;
        background: #ffffff;
    }
    .dataTables_wrapper > .row:first-child,
    .dataTables_wrapper .dataTables_filter,
    .dataTables_wrapper .dataTables_length,
    .dataTables_wrapper .dt-buttons {
        display: none !important;
    }
    #dataTable {
        border-collapse: separate !important;
        border-spacing: 0 !important;
        width: 100% !important;
        min-width: 780px;
        margin-bottom: 0 !important;
    }
    #dataTable thead th {
        background-color: #f8fafc !important;
        color: #475569 !important;
        font-size: 11.5px !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
        border-top: none !important;
        border-bottom: 1px solid #e2e8f0 !important;
        padding: 12px 14px !important;
        white-space: nowrap !important;
    }
    #dataTable tbody td {
        padding: 12px 14px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        color: #334155 !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    #dataTable tbody tr:last-child td { border-bottom: none !important; }
    #dataTable tbody tr:hover td { background-color: #f8fafc !important; }
    #dataTable tbody tr.selected td { background-color: #eff6ff !important; }

    /* Name & Thumbnail */
    .dish-name-cell {
        display: flex;
        align-items: center;
        gap: 11px;
    }
    .dish-thumb {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        flex-shrink: 0;
        background: #f8fafc;
    }
    .dish-thumb-fallback {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        background: #eff2fe;
        color: #3b46f1;
        border: 1px solid #dbeafe;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
    }
    .dish-row-name {
        font-weight: 700;
        color: #0f172a;
        font-size: 14px;
    }

    /* Badges & Controls */
    .badge-dish-category {
        display: inline-flex;
        align-items: center;
        background: #eff2fe;
        border: 1px solid #dbeafe;
        color: #3b46f1;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
        white-space: nowrap;
    }
    .btn-view-desc {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #334155;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 11px;
        border-radius: 8px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-view-desc:hover {
        background: #eff2fe;
        border-color: #c7d2fe;
        color: #3b46f1;
    }
    .custom-dish-order-input {
        width: 72px;
        height: 34px !important;
        border-radius: 8px !important;
        border: 1.5px solid #e2e8f0 !important;
        font-weight: 700 !important;
        font-size: 13px !important;
        color: #0f172a !important;
        text-align: center;
        padding: 0 6px !important;
        box-shadow: none !important;
    }
    .custom-dish-order-input:focus {
        border-color: #3b46f1 !important;
        box-shadow: 0 0 0 3px rgba(59, 70, 241, 0.1) !important;
    }
    .badge-status-active {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #059669;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .badge-status-inactive {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #fffbeb;
        border: 1px solid #fde68a;
        color: #b45309;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .status-dot-active { width: 6px; height: 6px; border-radius: 50%; background: #10b981; }
    .status-dot-inactive { width: 6px; height: 6px; border-radius: 50%; background: #f59e0b; }

    /* Row Actions */
    .dish-row-actions {
        display: inline-flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
    }
    .btn-dish-edit {
        background: #eff2fe;
        color: #3b46f1 !important;
        border: 1px solid #c7d2fe;
        border-radius: 8px;
        padding: 5px 11px;
        font-size: 12px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        text-decoration: none !important;
        transition: all 0.15s ease;
    }
    .btn-dish-edit:hover {
        background: #3b46f1;
        border-color: #3b46f1;
        color: #ffffff !important;
    }
    .btn-dish-toggle,
    .btn-dish-delete {
        width: 30px;
        height: 30px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        cursor: pointer;
        transition: all 0.15s ease;
    }
    .btn-dish-toggle { background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; }
    .btn-dish-toggle:hover { background: #e2e8f0; color: #0f172a; }
    .btn-dish-delete { background: #fef2f2; border: 1px solid #fecaca; color: #dc2626; }
    .btn-dish-delete:hover { background: #dc2626; border-color: #dc2626; color: #ffffff; }

    /* Footer */
    .dish-dt-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 12px;
        padding-top: 14px;
    }
    div.dataTables_wrapper div.dataTables_info {
        border: none !important;
        background: transparent !important;
        padding: 0 !important;
        font-size: 12.5px !important;
        color: #64748b !important;
        font-weight: 500 !important;
    }

    /* Empty State */
    .custom-empty-state-wrap {
        padding: 52px 20px;
        text-align: center;
        display: none;
    }
    .empty-illustration-badge {
        width: 82px;
        height: 82px;
        border-radius: 50%;
        background: #eff2fe;
        border: 2px solid #dbeafe;
        margin: 0 auto 16px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .empty-title { font-size: 17px; font-weight: 700; color: #0f172a; margin-bottom: 6px; }
    .empty-desc { font-size: 13px; color: #64748b; max-width: 420px; margin: 0 auto 18px; line-height: 1.5; }
</style>
@endpush

@section('content')
<div class="dish-page-wrapper data-table-container">

    <!-- Breadcrumb -->
    <div class="dish-breadcrumb">
        <a href="{{ route('nutritionPanel.dashboard') }}">Dashboard</a>
        <span class="crumb-sep">/</span>
        <span>Meals &amp; Nutrition</span>
        <span class="crumb-sep">/</span>
        <span class="crumb-active">Custom Dishes</span>
    </div>

    <!-- Header -->
    <div class="dish-header-section">
        <div>
            <h1 class="dish-title">Custom dishes</h1>
            <p class="dish-subtitle">Manage recipes, photos, descriptions and categories shown in the mobile app.</p>
        </div>

        <div class="dish-header-actions">
            <a href="{{ route('nutritionPanel.dish-types.index') }}" class="btn-secondary-dish">
                <i class="fa fa-tags"></i>
                <span>Manage Dish Types</span>
            </a>
            <a href="{{ route('nutritionPanel.custom-dishes.create') }}" class="btn btn-add-dish">
                <i class="fa fa-plus"></i>
                <span>Add custom dish</span>
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="dish-stats-grid">
        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-blue">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path>
                    <path d="M7 2v20"></path>
                    <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"></path>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricTotal">{{ $totalDishes ?? 0 }}</div>
                <div class="stat-label">Total dishes</div>
            </div>
        </div>

        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-green">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                    <polyline points="22 4 12 14.01 9 11.01"></polyline>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricActive">{{ $activeDishes ?? 0 }}</div>
                <div class="stat-label">Active in app</div>
            </div>
        </div>

        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-amber">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricInactive">{{ $inactiveDishes ?? 0 }}</div>
                <div class="stat-label">Inactive</div>
            </div>
        </div>

        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-purple">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
                    <line x1="7" y1="7" x2="7.01" y2="7"></line>
                </svg>
            </div>
            <div>
                <div class="stat-number">{{ isset($dishTypes) ? $dishTypes->count() : 0 }}</div>
                <div class="stat-label">Dish categories</div>
            </div>
        </div>
    </div>

    <!-- Main Catalogue Card -->
    <div class="dish-catalogue-card">
        <div class="catalogue-title-bar">
            <div>
                <div class="catalogue-heading-wrap">
                    <span class="title-accent-pill"></span>
                    <h2 class="catalogue-heading">Recipe &amp; dish catalogue</h2>
                </div>
                <p class="catalogue-subheading">Filter by category or status, update display order, and preview descriptions.</p>
            </div>
            <span class="table-count-pill"><span id="tableDishCount">{{ $totalDishes ?? 0 }}</span> dishes</span>
        </div>

        <!-- Unified Toolbar -->
        <div class="catalogue-toolbar">
            <div class="toolbar-left">
                <div class="filter-search-wrap">
                    <i class="fa fa-search filter-search-icon"></i>
                    <input type="text" id="customSearchInput" placeholder="Search dishes or category..." autocomplete="off">
                </div>

                <select id="filterDishType" class="form-select filter-select">
                    <option value="all">All categories</option>
                    @if(isset($dishTypes))
                        @foreach($dishTypes as $dt)
                            <option value="{{ $dt->id }}">{{ $dt->name }}</option>
                        @endforeach
                    @endif
                </select>

                <select id="filterStatus" class="form-select filter-select">
                    <option value="all">All statuses</option>
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                </select>

                <select id="customPageLength" class="form-select filter-select" style="min-width: 118px;">
                    <option value="20" selected>20 per page</option>
                    <option value="50">50 per page</option>
                    <option value="100">100 per page</option>
                </select>

                <button type="button" id="resetFiltersBtn" class="btn-reset-filters" title="Reset filters">
                    <i class="fa fa-undo"></i>
                    <span>Reset</span>
                </button>
            </div>

            <div class="toolbar-right">
                <span class="selected-count-tag" id="selectedCountTag">0 selected</span>

                <button type="button" class="btn-action-tool btn-order-update update-order">
                    <i class="fa fa-sort-numeric-asc"></i>
                    <span>Update order</span>
                </button>

                <button type="button" class="btn-action-tool btn-status-change change-status" disabled>
                    <i class="fa fa-exchange"></i>
                    <span>Toggle status</span>
                </button>

                <button type="button" class="btn-action-tool btn-tool-delete dt-delete" disabled>
                    <i class="fa fa-trash-o"></i>
                    <span>Delete</span>
                </button>
            </div>
        </div>

        <!-- Table -->
        <table id="dataTable" class="table table-hover"
            data-url="{{ route('nutritionPanel.custom-dishes.getCustomDishes') }}"
            data-change-status-url="{{ route('nutritionPanel.custom-dishes.changeStatus') }}"
            data-destroy-url="{{ route('nutritionPanel.custom-dishes.destroy') }}"
            data-update-order-url="{{ route('nutritionPanel.custom-dishes.updateOrder') }}">
            <thead>
                <tr>
                    <th class="checkbox-column" style="width: 44px;">#</th>
                    <th style="width: 160px;">Dish Type</th>
                    <th>Dish Name</th>
                    <th style="width: 130px;">Description</th>
                    <th style="width: 100px;">Order</th>
                    <th style="width: 115px;">Status</th>
                    <th class="text-end" style="width: 170px;">Action</th>
                </tr>
            </thead>
        </table>

        <!-- Empty State -->
        <div class="custom-empty-state-wrap" id="dishEmptyState">
            <div class="empty-illustration-badge">
                <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#3b46f1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 2v7c0 1.1.9 2 2 2h4a2 2 0 0 0 2-2V2"></path>
                    <path d="M7 2v20"></path>
                    <path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3zm0 0v7"></path>
                </svg>
            </div>
            <h3 class="empty-title">No custom dishes found</h3>
            <p class="empty-desc">Add your first recipe or adjust your category/status filters to see existing dishes.</p>
            <a href="{{ route('nutritionPanel.custom-dishes.create') }}" class="btn btn-add-dish">
                <i class="fa fa-plus"></i>
                <span>Add custom dish</span>
            </a>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('admin-assets/js/plugins/table/datatable/datatables.js') }}"></script>
<script src="{{ asset('admin-assets/js/components.js') }}"></script>
<script src="{{ asset('admin-assets/js/custom-dishes/view.js') }}?v={{ file_exists(public_path('admin-assets/js/custom-dishes/view.js')) ? filemtime(public_path('admin-assets/js/custom-dishes/view.js')) : time() }}"></script>
@endpush
