@extends('nutrition-panel.layouts.main-layout')

@section('page-title', 'Dish Types | ' . __('language.page_main_title'))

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

    /* KPI Strip */
    .dish-stats-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 1199px) {
        .dish-stats-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 575px) {
        .dish-stats-grid {
            grid-template-columns: 1fr;
        }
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
    .dish-stat-sync {
        flex-direction: column;
        align-items: flex-start;
        justify-content: center;
        gap: 6px;
        background: linear-gradient(135deg, #f8fafc 0%, #f0fdf4 100%);
        border-color: #dcfce7;
    }
    .badge-sync-pill {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        background: #ecfdf5;
        border: 1px solid #bbf7d0;
        color: #15803d;
        padding: 4px 11px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
    }
    .sync-dot-pulse {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: #16a34a;
        box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.18);
    }
    .sync-subtext {
        font-size: 12px;
        color: #64748b;
        line-height: 1.35;
    }

    /* Main Catalogue Card */
    .dish-catalogue-card {
        background: #ffffff;
        border: 1px solid #e8edf5;
        border-radius: 16px;
        padding: 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        margin-bottom: 20px;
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

    /* Search & Filter Toolbar */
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
        flex: 1 1 220px !important;
        min-width: 160px !important;
        max-width: 280px !important;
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
        transition: all 0.15s ease;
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
        transition: all 0.15s ease;
        white-space: nowrap !important;
        flex: 0 0 auto !important;
    }
    .btn-reset-filters:hover {
        background: #f1f5f9 !important;
        color: #0f172a !important;
        border-color: #cbd5e1 !important;
    }

    /* Bulk Actions Bar */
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

    @media (max-width: 1199px) {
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
        min-width: 680px;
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
        padding: 13px 14px !important;
        vertical-align: middle !important;
        font-size: 13.5px !important;
        color: #334155 !important;
        border-bottom: 1px solid #f1f5f9 !important;
    }
    #dataTable tbody tr:last-child td {
        border-bottom: none !important;
    }
    #dataTable tbody tr:hover td {
        background-color: #f8fafc !important;
    }
    #dataTable tbody tr.selected td {
        background-color: #eff6ff !important;
    }
    .dish-row-name {
        font-weight: 700;
        color: #0f172a;
        font-size: 14px;
    }
    .dish-type-order-input {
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
    .dish-type-order-input:focus {
        border-color: #3b46f1 !important;
        box-shadow: 0 0 0 3px rgba(59, 70, 241, 0.1) !important;
    }

    /* Badges */
    .badge-app-published {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #ecfdf5;
        border: 1px solid #a7f3d0;
        color: #059669;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
    }
    .badge-app-hidden {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        padding: 4px 10px;
        border-radius: 999px;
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
    .status-dot-active {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #10b981;
    }
    .status-dot-inactive {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #f59e0b;
    }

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
    .btn-dish-toggle {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        color: #475569;
    }
    .btn-dish-toggle:hover {
        background: #e2e8f0;
        color: #0f172a;
    }
    .btn-dish-delete {
        background: #fef2f2;
        border: 1px solid #fecaca;
        color: #dc2626;
    }
    .btn-dish-delete:hover {
        background: #dc2626;
        border-color: #dc2626;
        color: #ffffff;
    }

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
    div.dataTables_wrapper div.dataTables_paginate ul.pagination {
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
        margin: 0 !important;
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
        position: relative;
    }
    .empty-title {
        font-size: 17px;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 6px;
    }
    .empty-desc {
        font-size: 13px;
        color: #64748b;
        max-width: 420px;
        margin: 0 auto 18px;
        line-height: 1.5;
    }

    /* Workflow Card */
    .dish-workflow-card {
        background: #ffffff;
        border: 1px solid #e8edf5;
        border-radius: 14px;
        padding: 18px 22px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
    }
    .workflow-steps-wrap {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 10px;
    }
    .workflow-step {
        display: flex;
        align-items: center;
        gap: 9px;
    }
    .step-icon-bubble {
        width: 32px;
        height: 32px;
        border-radius: 9px;
        background: #eff2fe;
        color: #3b46f1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 800;
    }
    .step-text {
        font-size: 13px;
        font-weight: 600;
        color: #334155;
    }
    .step-arrow-icon {
        color: #cbd5e1;
        font-size: 15px;
    }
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
        <span class="crumb-active">Dish Types</span>
    </div>

    <!-- Header -->
    <div class="dish-header-section">
        <div>
            <h1 class="dish-title">Dish types</h1>
            <p class="dish-subtitle">Create and organize dish categories that members can browse in the mobile app.</p>
        </div>

        <a href="{{ route('nutritionPanel.dish-types.create') }}" class="btn btn-add-dish">
            <i class="fa fa-plus"></i>
            <span>Add dish type</span>
        </a>
    </div>

    <!-- KPI Cards -->
    <div class="dish-stats-grid">
        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-blue">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                    <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                    <line x1="6" y1="2" x2="6" y2="4"></line>
                    <line x1="10" y1="2" x2="10" y2="4"></line>
                    <line x1="14" y1="2" x2="14" y2="4"></line>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricTotal">{{ $totalDishTypes ?? 0 }}</div>
                <div class="stat-label">Total dish types</div>
            </div>
        </div>

        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-green">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                    <polyline points="9 11 12 14 16 9"></polyline>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricPublished">{{ $publishedDishTypes ?? 0 }}</div>
                <div class="stat-label">Published to app</div>
            </div>
        </div>

        <div class="dish-stat-card">
            <div class="stat-icon-circle stat-icon-amber">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                    <line x1="1" y1="1" x2="23" y2="23"></line>
                </svg>
            </div>
            <div>
                <div class="stat-number" id="metricHidden">{{ $hiddenDishTypes ?? 0 }}</div>
                <div class="stat-label">Hidden</div>
            </div>
        </div>

        <div class="dish-stat-card dish-stat-sync">
            <span class="badge-sync-pill">
                <span class="sync-dot-pulse"></span>
                Member app synced
            </span>
            <div class="sync-subtext">Published dish types appear live in the app recipe list.</div>
        </div>
    </div>

    <!-- Main Catalogue Card -->
    <div class="dish-catalogue-card">
        <div class="catalogue-title-bar">
            <div>
                <div class="catalogue-heading-wrap">
                    <span class="title-accent-pill"></span>
                    <h2 class="catalogue-heading">Dish type catalogue</h2>
                </div>
                <p class="catalogue-subheading">Manage category names, app visibility and display order.</p>
            </div>
            <span class="table-count-pill"><span id="tableDishCount">{{ $totalDishTypes ?? 0 }}</span> dish types</span>
        </div>

        <!-- Unified Filter & Bulk Action Toolbar -->
        <div class="catalogue-toolbar">
            <div class="toolbar-left">
                <div class="filter-search-wrap">
                    <i class="fa fa-search filter-search-icon"></i>
                    <input type="text" id="customSearchInput" placeholder="Search dish types..." autocomplete="off">
                </div>

                <select id="filterStatus" class="form-select filter-select">
                    <option value="all">All statuses</option>
                    <option value="1">Published / Active</option>
                    <option value="0">Hidden / Inactive</option>
                </select>

                <select id="customPageLength" class="form-select filter-select" style="min-width: 120px;">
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
            data-url="{{ route('nutritionPanel.dish-types.getDishTypes') }}"
            data-change-status-url="{{ route('nutritionPanel.dish-types.changeStatus') }}"
            data-destroy-url="{{ route('nutritionPanel.dish-types.destroy') }}"
            data-update-order-url="{{ route('nutritionPanel.dish-types.updateOrder') }}">
            <thead>
                <tr>
                    <th class="checkbox-column" style="width: 44px;">#</th>
                    <th>Dish type name</th>
                    <th style="width: 140px;">App visibility</th>
                    <th style="width: 100px;">Order</th>
                    <th style="width: 120px;">Status</th>
                    <th class="text-end" style="width: 170px;">Action</th>
                </tr>
            </thead>
        </table>

        <!-- Empty State -->
        <div class="custom-empty-state-wrap" id="dishEmptyState">
            <div class="empty-illustration-badge">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#3b46f1" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                    <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                    <line x1="6" y1="2" x2="6" y2="4"></line>
                    <line x1="10" y1="2" x2="10" y2="4"></line>
                    <line x1="14" y1="2" x2="14" y2="4"></line>
                </svg>
            </div>
            <h3 class="empty-title">No dish types found</h3>
            <p class="empty-desc">Create your first dish category or adjust your search/filter to view existing categories.</p>
            <a href="{{ route('nutritionPanel.dish-types.create') }}" class="btn btn-add-dish">
                <i class="fa fa-plus"></i>
                <span>Add dish type</span>
            </a>
        </div>
    </div>

    <!-- Compact Workflow Guide -->
    <div class="dish-workflow-card">
        <div>
            <div class="catalogue-heading-wrap">
                <span class="title-accent-pill"></span>
                <h4 class="catalogue-heading" style="font-size: 14.5px;">Quick workflow</h4>
            </div>
            <div class="workflow-steps-wrap">
                <div class="workflow-step">
                    <span class="step-icon-bubble">1</span>
                    <span class="step-text">Create dish type</span>
                </div>
                <span class="step-arrow-icon">&rarr;</span>
                <div class="workflow-step">
                    <span class="step-icon-bubble">2</span>
                    <span class="step-text">Set display order</span>
                </div>
                <span class="step-arrow-icon">&rarr;</span>
                <div class="workflow-step">
                    <span class="step-icon-bubble">3</span>
                    <span class="step-text">Publish to members</span>
                </div>
            </div>
        </div>
        <a href="{{ route('nutritionPanel.custom-dishes.index') }}" class="btn btn-status-change btn-action-tool" style="text-decoration: none;">
            <span>Go to Custom Dishes</span>
            <i class="fa fa-arrow-right"></i>
        </a>
    </div>

</div>
@endsection

@push('scripts')
<script src="{{ asset('admin-assets/js/plugins/table/datatable/datatables.js') }}"></script>
<script src="{{ asset('admin-assets/js/components.js') }}"></script>
<script src="{{ asset('admin-assets/js/dish-types/view.js') }}?v={{ file_exists(public_path('admin-assets/js/dish-types/view.js')) ? filemtime(public_path('admin-assets/js/dish-types/view.js')) : time() }}"></script>
@endpush
