@extends('web::layouts.grids.12')

@section('title', trans('mining-manager::help.help_documentation'))
@section('page_header', trans('mining-manager::help.help_documentation'))

@push('head')
<link rel="stylesheet" href="{{ asset('vendor/mining-manager/css/mining-manager-dashboard.css') }}?v=11">
<style>
    .help-wrapper {
        display: flex;
        gap: 20px;
    }

    .help-sidebar {
        flex: 0 0 280px;
        position: sticky;
        top: 20px;
        max-height: calc(100vh - 120px);
        overflow-y: auto;
    }

    .help-content {
        flex: 1;
        min-width: 0;
        color: #d1d5db !important;
    }

    .help-nav .nav-link {
        color: #e2e8f0 !important;
        border-radius: 5px;
        margin-bottom: 5px;
        padding: 10px 15px;
        transition: all 0.3s;
        font-size: 0.95rem;
    }

    .help-nav .nav-link:hover {
        background: rgba(102, 126, 234, 0.2);
    }

    .help-nav .nav-link.active {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }

    .help-nav .nav-link i {
        width: 24px;
        text-align: center;
        margin-right: 10px;
    }

    .help-section {
        display: none;
        animation: fadeIn 0.3s;
    }

    .help-section.active {
        display: block;
    }

    /* While searching, every section is open, so a match anywhere shows. */
    .help-content.help-searching .help-section {
        display: block;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .help-card {
        background: #2d3748;
        border-radius: 10px;
        padding: 25px;
        margin-bottom: 20px;
        border: 1px solid rgba(102, 126, 234, 0.2);
    }

    .help-card h3 {
        color: #667eea !important;
        margin-bottom: 15px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .help-card h4 {
        color: #9ca3af !important;
        margin-top: 20px;
        margin-bottom: 10px;
        font-size: 1.1rem;
    }

    .help-card h5 {
        color: #e2e8f0 !important;
        margin-top: 15px;
        margin-bottom: 8px;
    }

    .help-card p {
        color: #d1d5db !important;
        line-height: 1.6;
    }

    .help-card ul, .help-card ol {
        color: #d1d5db !important;
        line-height: 1.8;
        margin-left: 20px;
    }

    .help-card strong {
        color: #e2e8f0 !important;
    }

    .help-card li {
        color: #d1d5db !important;
    }

    .help-card code {
        background: rgba(0, 0, 0, 0.3);
        padding: 2px 6px;
        border-radius: 3px;
        color: #fbbf24 !important;
        font-size: 0.9em;
    }

    .help-card pre {
        background: rgba(0, 0, 0, 0.3);
        padding: 15px;
        border-radius: 5px;
        overflow-x: auto;
        color: #d1d5db !important;
    }

    .step-by-step {
        counter-reset: step-counter;
        list-style: none;
        padding-left: 0;
    }

    .step-by-step li {
        counter-increment: step-counter;
        margin-bottom: 20px;
        padding-left: 50px;
        position: relative;
        color: #d1d5db !important;
    }

    .step-by-step li::before {
        content: counter(step-counter);
        position: absolute;
        left: 0;
        top: 0;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        width: 35px;
        height: 35px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.1rem;
    }

    .info-box,
    .warning-box,
    .success-box {
        padding: 15px;
        margin: 15px 0;
        border-radius: 5px;
        color: #d1d5db !important;
        display: flex;
        align-items: flex-start;
        gap: 10px;
        flex-wrap: wrap;
    }

    .info-box {
        background: rgba(23, 162, 184, 0.15);
        border-left: 4px solid #17a2b8;
    }

    .warning-box {
        background: rgba(255, 193, 7, 0.15);
        border-left: 4px solid #ffc107;
    }

    .success-box {
        background: rgba(28, 200, 138, 0.15);
        border-left: 4px solid #1cc88a;
    }

    .info-box > i,
    .warning-box > i,
    .success-box > i {
        margin-top: 3px;
        flex-shrink: 0;
    }

    .info-box > i { color: #17a2b8; }
    .warning-box > i { color: #ffc107; }
    .success-box > i { color: #1cc88a; }

    /* Override the inherited .help-card h4/h5/p/ul/ol/small/strong colours
       so text inside a tinted box has high contrast. The default
       .help-card h4 (#9ca3af medium grey) is barely readable on a
       green/blue/yellow 15%-opacity tint background; this lifts every
       text element inside a tinted box to a near-white that pops against
       any of the three background tints uniformly.
       NB: covers BOTH our custom .info-box/.warning-box/.success-box
       classes AND Bootstrap's .alert.alert-info/.alert-secondary/etc.
       (the help blade uses both patterns in practice). */
    .info-box h3, .info-box h4, .info-box h5,
    .warning-box h3, .warning-box h4, .warning-box h5,
    .success-box h3, .success-box h4, .success-box h5,
    .alert h3, .alert h4, .alert h5 {
        color: #f9fafb !important;
    }
    .info-box p, .info-box ul, .info-box ol, .info-box li, .info-box small,
    .warning-box p, .warning-box ul, .warning-box ol, .warning-box li, .warning-box small,
    .success-box p, .success-box ul, .success-box ol, .success-box li, .success-box small,
    .alert p, .alert ul, .alert ol, .alert li, .alert small {
        color: #f3f4f6 !important;
    }
    .info-box strong, .warning-box strong, .success-box strong,
    .alert strong {
        color: #ffffff !important;
    }
    /* Bootstrap's `.text-muted` is `color: #6c757d !important` and ties
       on specificity with the box overrides above, so cascade order
       decides which wins — and Bootstrap usually loads later. Force
       text-muted inside tinted boxes to respect the box's contrast
       baseline by bumping specificity (chained class selector). */
    .info-box .text-muted,
    .warning-box .text-muted,
    .success-box .text-muted,
    .alert .text-muted,
    .info-box small.text-muted,
    .warning-box small.text-muted,
    .success-box small.text-muted,
    .alert small.text-muted {
        color: #d1d5db !important;
        opacity: 0.95;
    }

    .feature-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 15px;
        margin: 20px 0;
    }

    .feature-item {
        background: rgba(102, 126, 234, 0.1);
        padding: 15px;
        border-radius: 8px;
        border: 1px solid rgba(102, 126, 234, 0.3);
    }

    /* Scoped to direct-child icons only (the big feature-card top icon).
       Without the "> i" combinator this selector also hits nested <i>
       elements inside badges, forcing badge icons to render indigo
       regardless of the badge background — barely visible on a green
       badge-success or red badge-danger. Direct-child leaves badge /
       inline icons alone so they inherit the badge's white text. */
    .feature-item > i {
        font-size: 2rem;
        color: #667eea;
        margin-bottom: 10px;
    }

    .feature-item h5 {
        color: #e2e8f0 !important;
        margin-bottom: 8px;
    }

    .feature-item p {
        color: #9ca3af !important;
        font-size: 0.9rem;
        margin: 0;
    }

    .search-box {
        position: relative;
        margin-bottom: 20px;
    }

    .search-box input {
        width: 100%;
        padding: 12px 45px 12px 15px;
        background: #2d3748;
        border: 1px solid rgba(102, 126, 234, 0.3);
        border-radius: 8px;
        color: #e2e8f0 !important;
    }

    .search-box i {
        position: absolute;
        right: 15px;
        top: 50%;
        transform: translateY(-50%);
        color: #9ca3af;
    }

    .quick-links {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
        gap: 10px;
        margin: 20px 0;
    }

    .quick-link {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        padding: 15px;
        border-radius: 8px;
        text-align: center;
        color: white;
        text-decoration: none;
        transition: transform 0.2s;
    }

    .quick-link:hover {
        transform: translateY(-2px);
        color: white;
        text-decoration: none;
    }

    .quick-link i {
        font-size: 2rem;
        display: block;
        margin-bottom: 8px;
    }

    .faq-item {
        background: rgba(0, 0, 0, 0.2);
        border-radius: 8px;
        margin-bottom: 10px;
        overflow: hidden;
    }

    .faq-question {
        padding: 15px;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: background 0.2s;
        color: #e2e8f0 !important;
    }

    .faq-question:hover {
        background: rgba(102, 126, 234, 0.1);
    }

    .faq-question i {
        transition: transform 0.3s;
    }

    .faq-item.open .faq-question i {
        transform: rotate(180deg);
    }

    .faq-answer {
        padding: 0 15px;
        max-height: 0;
        overflow: hidden;
        transition: all 0.3s;
        color: #d1d5db !important;
    }

    .faq-item.open .faq-answer {
        padding: 15px;
        max-height: 500px;
    }

    .plugin-info-table {
        width: 100%;
        color: #d1d5db !important;
    }

    .plugin-info-table td {
        padding: 8px 12px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .plugin-info-table td:first-child {
        color: #9ca3af !important;
        width: 120px;
        font-weight: 600;
    }

    .plugin-info-table td:last-child {
        color: #e2e8f0 !important;
    }

    /* Ore classification flow: plain boxes and arrows, so it needs no
       diagram library and still reads on a narrow screen. */
    .ore-flow {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 6px;
        margin: 20px 0;
    }

    .ore-flow-node {
        background: rgba(102, 126, 234, 0.1);
        border: 1px solid rgba(102, 126, 234, 0.35);
        border-radius: 8px;
        padding: 10px 14px;
        text-align: center;
        width: 100%;
        max-width: 420px;
    }

    .ore-flow-node strong {
        display: block;
        color: #e2e8f0 !important;
    }

    .ore-flow-node span {
        display: block;
        margin-top: 2px;
        font-size: 0.85rem;
        color: #9ca3af !important;
    }

    .ore-flow-arrow {
        color: #667eea;
        line-height: 1;
    }

    .ore-flow-row,
    .ore-flow-branches {
        display: grid;
        gap: 10px;
        width: 100%;
    }

    .ore-flow-row {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        max-width: 700px;
    }

    .ore-flow-branches {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .ore-flow-row .ore-flow-node,
    .ore-flow-branches .ore-flow-node {
        max-width: none;
    }

    .ore-flow-registry {
        background: rgba(28, 200, 138, 0.1);
        border-color: rgba(28, 200, 138, 0.5);
    }

    .ore-flow-ledger {
        background: rgba(102, 126, 234, 0.2);
        border-color: rgba(102, 126, 234, 0.7);
    }

    .ore-flow-skip {
        background: rgba(220, 53, 69, 0.1);
        border: 1px dashed rgba(220, 53, 69, 0.6);
    }

    .ore-flow-unknown {
        background: rgba(255, 193, 7, 0.1);
        border-color: rgba(255, 193, 7, 0.55);
    }

    @media (max-width: 768px) {
        .ore-flow-row,
        .ore-flow-branches {
            grid-template-columns: 1fr;
        }
    }

    /* Earlier updates of the same major version, folded away under the latest
       one in the Recent changes box. */
    .recent-changes-box details {
        margin-top: 18px;
        padding-top: 10px;
        border-top: 1px solid rgba(139, 156, 247, 0.25);
    }

    .recent-changes-box summary {
        color: #8b9cf7 !important;
        font-weight: 600;
        cursor: pointer;
    }

    /* The What's New pill carries the major release's name, and the Recent
       changes pill the latest update's. When a heading and its pill do not fit
       on one row, the pill moves under the heading rather than squeezing it or
       running out of the box. */
    .whats-new-box h3,
    .recent-changes-box h4 {
        flex-wrap: wrap;
        justify-content: space-between;
        row-gap: 8px;
    }

    .whats-new-box h3 .whats-new-tag {
        margin-left: 0;
        white-space: normal;
    }

    .mm-new-badge {
        display: inline-block;
        margin-left: 8px;
        padding: 2px 8px;
        border-radius: 10px;
        background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
        color: #fff !important;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        vertical-align: middle;
    }

    .recent-changes-box h4 .recent-changes-tag {
        font-size: 0.6em;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
        color: #c7d2fe !important;
        background: rgba(102, 126, 234, 0.22);
        border: 1px solid rgba(139, 156, 247, 0.4);
        border-radius: 20px;
        padding: 3px 12px;
    }

    /* Features and plugins that need another plugin. Red: a crucial plugin is
       missing. Yellow: only an optional one is missing. Each pulses a few
       times as it comes into view and then stays marked, so it is noticed
       without blinking beside the text being read. */
    .help-card h4.eco-heading {
        margin-top: 30px;
    }

    .feature-item.eco-box {
        position: relative;
        overflow: hidden;
    }

    .feature-item.eco-hub {
        grid-column: 1 / -1;
    }

    .feature-item.eco-on {
        border-color: rgba(28, 200, 138, 0.55);
    }

    .feature-item.eco-red {
        border: 2px solid #dc3545;
        background: rgba(220, 53, 69, 0.12);
    }

    .feature-item.eco-yellow {
        border: 2px solid #ffc107;
        background: rgba(255, 193, 7, 0.1);
    }

    .feature-item.eco-red > i { color: #f87171; }
    .feature-item.eco-yellow > i { color: #fbbf24; }

    /* The tint darkens the box enough that the usual grey falls below
       readable contrast, on yellow most of all. */
    .feature-item.eco-red h5,
    .feature-item.eco-yellow h5 {
        color: #f9fafb !important;
    }

    .feature-item.eco-red p,
    .feature-item.eco-yellow p {
        color: #f3f4f6 !important;
    }

    .eco-banner {
        display: block;
        margin: -15px -15px 12px;
        padding: 5px 15px;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
    }

    .eco-red .eco-banner {
        background: #dc3545;
        color: #ffffff !important;
    }

    .eco-yellow .eco-banner {
        background: #ffc107;
        color: #1f2937 !important;
    }

    .feature-item p.eco-note {
        color: #f3f4f6 !important;
        font-weight: 600;
        margin-top: 10px;
    }

    /* A badge stays on one line and the box clips whatever runs past its
       edge, so a tag naming two plugins wraps inside the box instead. */
    .feature-item .eco-tag {
        display: inline-block;
        max-width: 100%;
        margin-top: 10px;
        white-space: normal;
        text-align: left;
        line-height: 1.4;
    }

    .eco-group {
        margin-top: 10px;
    }

    .help-card p.eco-group-line {
        color: #9ca3af !important;
        margin-top: -4px;
    }

    .eco-divider {
        border: 0;
        border-top: 2px dashed rgba(139, 156, 247, 0.35);
        margin: 28px 0 18px;
    }

    .eco-plugin {
        background: rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(102, 126, 234, 0.25);
        border-radius: 8px;
        padding: 15px;
        margin-bottom: 12px;
    }

    .eco-plugin-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-bottom: 8px;
    }

    .eco-plugin-head > i {
        color: #667eea;
        width: 20px;
        text-align: center;
    }

    .eco-plugin-head strong {
        font-size: 1.05rem;
    }

    .eco-badges {
        margin-left: auto;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
    }

    .eco-badges .badge {
        font-size: 0.8rem;
    }

    .eco-plugin p {
        margin-bottom: 6px;
    }

    .eco-link {
        color: #8b9cf7 !important;
        font-size: 0.9rem;
    }

    .eco-red.eco-pulsing,
    .badge-danger.eco-pulsing {
        animation: eco-pulse-red 1.6s ease-out 3;
    }

    .eco-yellow.eco-pulsing {
        animation: eco-pulse-yellow 1.6s ease-out 3;
    }

    @keyframes eco-pulse-red {
        0% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0.75); }
        70% { box-shadow: 0 0 0 12px rgba(220, 53, 69, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 53, 69, 0); }
    }

    @keyframes eco-pulse-yellow {
        0% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0.75); }
        70% { box-shadow: 0 0 0 12px rgba(255, 193, 7, 0); }
        100% { box-shadow: 0 0 0 0 rgba(255, 193, 7, 0); }
    }

    @media (prefers-reduced-motion: reduce) {
        .eco-pulsing {
            animation: none !important;
        }
    }

    @media (max-width: 768px) {
        .help-wrapper {
            flex-direction: column;
        }

        .help-sidebar {
            position: relative;
            max-height: none;
        }

        .feature-grid {
            grid-template-columns: 1fr;
        }
    }
</style>
@endpush

@section('full')
<div class="mining-manager-wrapper mining-dashboard help-page">

    <div class="help-wrapper">
        {{-- Sidebar Navigation --}}
        <div class="help-sidebar">
            <div class="card card-dark">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-compass"></i>
                        {{ trans('mining-manager::help.navigation') }}
                    </h3>
                </div>
                <div class="card-body p-0">
                    <ul class="nav nav-pills flex-column help-nav">
                        <li class="nav-item">
                            <a href="#" class="nav-link active" data-section="overview">
                                <i class="fas fa-info-circle"></i>
                                {{ trans('mining-manager::help.overview') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="getting-started">
                                <i class="fas fa-rocket"></i>
                                {{ trans('mining-manager::help.getting_started') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="plugins">
                                <i class="fas fa-puzzle-piece"></i>
                                {{ trans('mining-manager::help.plugins') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="dashboard">
                                <i class="fas fa-tachometer-alt"></i>
                                {{ trans('mining-manager::help.dashboard') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="tax-system">
                                <i class="fas fa-coins"></i>
                                {{ trans('mining-manager::help.tax_system') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="ore-classification">
                                <i class="fas fa-gem"></i>
                                Ore Classification
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="how-to-pay">
                                <i class="fas fa-hand-holding-usd"></i>
                                {{ trans('mining-manager::help.how_to_pay') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="how-to-collect">
                                <i class="fas fa-file-invoice-dollar"></i>
                                {{ trans('mining-manager::help.how_to_collect') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="webhooks-notifications">
                                <i class="fas fa-bell"></i>
                                {{ trans('mining-manager::help.webhooks_notifications') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="events">
                                <i class="fas fa-calendar-alt"></i>
                                {{ trans('mining-manager::help.mining_events') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="moon-mining">
                                <i class="fas fa-moon"></i>
                                {{ trans('mining-manager::help.moon_mining') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="moon-planner">
                                <i class="fas fa-calendar-check"></i>
                                Moon Planner
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="find-moons">
                                <i class="fas fa-search-location"></i>
                                Find Moons
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="theft-detection">
                                <i class="fas fa-user-secret"></i>
                                {{ trans('mining-manager::help.theft_detection') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="analytics">
                                <i class="fas fa-chart-line"></i>
                                {{ trans('mining-manager::help.analytics_reports') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="settings">
                                <i class="fas fa-cog"></i>
                                {{ trans('mining-manager::help.settings') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="commands">
                                <i class="fas fa-terminal"></i>
                                {{ trans('mining-manager::help.cli_commands') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="permissions">
                                <i class="fas fa-shield-alt"></i>
                                {{ trans('mining-manager::help.permissions') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="faq">
                                <i class="fas fa-question-circle"></i>
                                {{ trans('mining-manager::help.faq') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="custom-styling">
                                <i class="fas fa-paint-brush"></i>
                                {{ trans('mining-manager::help.custom_styling') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="#" class="nav-link" data-section="troubleshooting">
                                <i class="fas fa-wrench"></i>
                                {{ trans('mining-manager::help.troubleshooting') }}
                            </a>
                        </li>
                        @can('mining-manager.admin')
                            <li class="nav-item">
                                <a href="#" class="nav-link" data-section="admin-diagnostics">
                                    <i class="fas fa-stethoscope"></i>
                                    {{ trans('mining-manager::help.admin_diagnostics') }}
                                </a>
                            </li>
                        @endcan
                    </ul>
                </div>
            </div>
        </div>

        {{-- Content Area --}}
        <div class="help-content">

            {{-- Search Box --}}
            <div class="search-box">
                <input type="text"
                       id="helpSearch"
                       placeholder="{{ trans('mining-manager::help.search_placeholder') }}"
                       class="form-control">
                <i class="fas fa-search"></i>
            </div>

            {{-- Overview Section --}}
            <div id="overview" class="help-section active">
                {{-- Plugin Information --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-info-circle"></i>
                        {{ trans('mining-manager::help.plugin_information') }}
                    </h3>
                    <p>
                        Version: <img src="https://img.shields.io/packagist/v/mattfalahe/mining-manager?label=release&color=667eea" alt="version" style="vertical-align: middle;">
                        <img src="https://img.shields.io/badge/SeAT-5.0-764ba2" alt="SeAT 5.0" style="vertical-align: middle;">
                    </p>
                    <p>License: {{ trans('mining-manager::help.plugin_license') }}</p>
                    <p>
                        <i class="fas fa-user"></i> Author: {{ trans('mining-manager::help.plugin_author') }}<br>
                        <i class="fas fa-envelope"></i> <a href="mailto:{{ trans('mining-manager::help.plugin_author_email') }}" style="color: #667eea;">{{ trans('mining-manager::help.plugin_author_email') }}</a>
                    </p>

                    <div class="quick-links" style="margin-top: 15px;">
                        <a href="https://github.com/MattFalahe/Mining-Manager" class="quick-link" target="_blank" rel="noopener" style="padding: 10px;">
                            <i class="fas fa-code-branch" style="font-size: 1rem; margin-bottom: 4px;"></i>
                            {{ trans('mining-manager::help.github_repository') }}
                        </a>
                        <a href="https://github.com/MattFalahe/Mining-Manager/blob/main/CHANGELOG.md" class="quick-link" target="_blank" rel="noopener" style="padding: 10px;">
                            <i class="fas fa-list" style="font-size: 1rem; margin-bottom: 4px;"></i>
                            {{ trans('mining-manager::help.full_changelog') }}
                        </a>
                        <a href="https://github.com/MattFalahe/Mining-Manager/issues" class="quick-link" target="_blank" rel="noopener" style="padding: 10px;">
                            <i class="fas fa-bug" style="font-size: 1rem; margin-bottom: 4px;"></i>
                            {{ trans('mining-manager::help.report_issues') }}
                        </a>
                        <a href="https://github.com/MattFalahe/Mining-Manager/blob/main/README.md" class="quick-link" target="_blank" rel="noopener" style="padding: 10px;">
                            <i class="fas fa-book" style="font-size: 1rem; margin-bottom: 4px;"></i>
                            {{ trans('mining-manager::help.readme') }}
                        </a>
                        @can('mining-manager.admin')
                            <a href="{{ route('mining-manager.diagnostic.index') }}" class="quick-link" style="padding: 10px;">
                                <i class="fas fa-stethoscope" style="font-size: 1rem; margin-bottom: 4px;"></i>
                                {{ trans('mining-manager::help.open_diagnostics') }}
                            </a>
                        @endcan
                    </div>

                    <div class="success-box" style="margin-top: 20px;">
                        <i class="fas fa-heart"></i>
                        <div>
                            <strong>{{ trans('mining-manager::help.support_the_project') }}:</strong>
                            <ul style="margin-top: 8px; margin-bottom: 0;">
                            <li>&#11088; {{ trans('mining-manager::help.support_star') }}</li>
                            <li>&#128295; {{ trans('mining-manager::help.support_issues') }}</li>
                            <li>&#128161; {{ trans('mining-manager::help.support_features') }}</li>
                            <li>&#128295; {{ trans('mining-manager::help.support_contribute') }}</li>
                            <li>&#127775; {{ trans('mining-manager::help.support_share') }}</li>
                            </ul>
                        </div>
                    </div>
                </div>

                @include('mining-manager::help.partials.partner-card')

                {{-- Version Status — installed vs latest on Packagist.
                     Ported from Structure Manager / SeAT Broadcast (same
                     VersionChecker pattern); shape is stable so subsequent
                     plugins can reuse this markup verbatim with their own
                     service. --}}
                @php
                    $vs = $versionStatus ?? ['current' => '?', 'current_source' => 'config', 'is_dev_branch' => false, 'latest' => null, 'status' => 'unknown', 'message' => '', 'release_url' => null];
                    $statusBadgeClass = [
                        'current'    => 'badge-success',
                        'outdated'   => 'badge-warning',
                        'ahead'      => 'badge-info',
                        'dev_branch' => 'badge-info',
                        'unknown'    => 'badge-secondary',
                    ][$vs['status']] ?? 'badge-secondary';
                    $statusLabel = [
                        'current'    => '&#10003; Up to date',
                        'outdated'   => '&#9888; Update available',
                        'ahead'      => '&#128640; Pre-release',
                        'dev_branch' => '&#127793; Development branch',
                        'unknown'    => '&mdash; Unable to check',
                    ][$vs['status']] ?? '&mdash; Unknown';
                    // Show the raw branch ref as-is (no 'v' prefix); tagged versions get the v.
                    $installedDisplay = $vs['is_dev_branch'] ? $vs['current'] : ('v' . $vs['current']);
                    $sourceHint = $vs['current_source'] === 'composer'
                        ? "resolved via Composer's installed.json"
                        : 'resolved via mining-manager.config.php (fallback, Composer metadata unavailable)';
                @endphp
                <div class="help-card">
                    <h3><i class="fas fa-tag"></i> Version Status</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem; align-items: center; margin: 0.5rem 0;">
                        <div>
                            <strong>Installed:</strong>
                            <span class="badge badge-secondary" style="font-size: 0.9rem;" title="{{ $sourceHint }}">
                                {{ $installedDisplay }}
                            </span>
                        </div>
                        <div>
                            <strong>Latest release:</strong>
                            @if($vs['latest'])
                                <span class="badge badge-secondary" style="font-size: 0.9rem;">v{{ $vs['latest'] }}</span>
                            @else
                                <span class="badge badge-secondary" style="font-size: 0.9rem;">unknown</span>
                            @endif
                        </div>
                        <div>
                            <span class="badge {{ $statusBadgeClass }}" style="font-size: 0.9rem;">{!! $statusLabel !!}</span>
                        </div>
                        @if($vs['release_url'])
                            <div>
                                <a href="{{ $vs['release_url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-mm-primary">
                                    <i class="fas fa-external-link-alt"></i> View release notes
                                </a>
                            </div>
                        @endif
                    </div>
                    <small class="text-muted">{{ $vs['message'] }}</small>
                    @if($vs['is_dev_branch'] ?? false)
                        @php($commit = $vs['commit'] ?? null)
                        @if($commit)
                            {{-- A branch name says nothing about what is actually deployed, and a
                                 production stack cannot be rebooted per commit, so name the commit.
                                 .info-box lays its children out in a row, so each line needs its own
                                 block and the box has to be told to stack them. --}}
                            <div class="info-box" style="margin-top: 0.75rem; flex-direction: column; align-items: flex-start; min-height: 0;">
                                <div>
                                    <i class="fas fa-code-branch"></i>
                                    <strong>Running commit:</strong>
                                    <a href="{{ $commit['url'] }}" target="_blank" rel="noopener"><code>{{ $commit['short'] }}</code></a>
                                    @if($commit['subject'])
                                        &mdash; {{ $commit['subject'] }}
                                    @endif
                                    @if($commit['date'])
                                        <small class="text-muted">({{ \Carbon\Carbon::parse($commit['date'])->format('Y-m-d H:i') }} EVE time)</small>
                                    @endif
                                </div>
                                <div style="margin-top: 0.4rem;">
                                    @if($commit['behind'] === null)
                                        <small class="text-muted">Could not reach GitHub to see what has landed since. The commit id above still tells you exactly what is deployed.</small>
                                    @elseif($commit['behind'] === 0)
                                        <small class="text-muted">Nothing newer on <code>{{ $commit['branch'] }}</code>: this install is at the head of the branch.</small>
                                    @else
                                        <a href="{{ $commit['compare_url'] }}" target="_blank" rel="noopener" class="btn btn-sm btn-mm-primary">
                                            <i class="fas fa-list"></i> {{ $commit['behind'] }} commit(s) on {{ $commit['branch'] }} since this one
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endif
                    @if($vs['status'] === 'outdated')
                        <div class="info-box" style="margin-top: 0.75rem; flex-direction: column; align-items: stretch; min-height: 0;">
                            <div>
                                <i class="fas fa-arrow-circle-up"></i>
                                <strong>Upgrade recipe (SeAT Docker stack):</strong>
                            </div>
                            <pre style="margin-top: 0.4rem; margin-bottom: 0;"><code>docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml down
docker compose -f docker-compose.yml -f docker-compose.mariadb.yml -f docker-compose.traefik.yml up -d</code></pre>
                            <small class="text-muted" style="display: block; margin-top: 0.4rem;">
                                Container boot pulls the latest plugin via composer, runs new migrations, and re-seeds schedules automatically.
                            </small>
                        </div>
                    @endif
                    <small class="text-muted" style="display: block; margin-top: 0.4rem; font-size: 0.75rem;">
                        <i class="fas fa-info-circle"></i>
                        Installed version {{ $sourceHint }}. Latest checked via Packagist's public API (6h cache, safe on outages).
                        @if($vs['is_dev_branch'] ?? false)
                            The running commit comes from Composer and what has landed since from GitHub's public API, both cached for 6 hours.
                        @endif
                    </small>
                </div>

                {{-- Welcome --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-gem"></i>
                        {{ trans('mining-manager::help.welcome_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.welcome_desc') }}</p>
                </div>

                {{-- What's New in v3 is the picture of the whole major version, so it never
                     names a point release. What a later update changes goes in a Recent
                     changes box underneath, and the changelog keeps the full record. --}}
                <div class="whats-new-box">
                    <h3>
                        <span><i class="fas fa-percent"></i> What's New in v3</span>
                        <span class="whats-new-tag">The Ecosystem Era: Eclipse</span>
                    </h3>
                    <p>
                        Version 3 changes how Mining Manager decides who pays what. Every setting either applies
                        to the whole install or belongs to a tax profile, and the settings pages are laid out the
                        same way, so what a page shows is what the plugin uses.
                    </p>

                    <h4><i class="fas fa-users"></i> A tax profile for each corporation, and Global for everyone else</h4>
                    <ul>
                        <li>
                            A <strong>tax profile</strong> decides how often bills go out, the prefix on their
                            payment codes, and what is taxed at which rate. Each corporation you configure has its
                            own, and the <strong>Global</strong> profile taxes everyone else.
                        </li>
                        <li>
                            A day's mining is taxed by the profile of the corporation the pilot was in that day,
                            and an account's bills follow the corporation of its main character, so one
                            corporation can be billed monthly and another twice a month.
                        </li>
                        <li>
                            A configured corporation never falls back to Global. Adding one starts it with a copy
                            of the Moon Owner's profile, to change from there.
                        </li>
                    </ul>

                    <h4><i class="fas fa-user-shield"></i> Global's moon rates decide what non-members may do</h4>
                    <ul>
                        <li>
                            Non-members are taxed only for their mining at your refineries, never for their own
                            mining elsewhere.
                        </li>
                        <li>
                            Between 0% and 100% they pay those rates, and a bill they leave unpaid too long counts
                            as theft.
                        </li>
                        <li>
                            At <strong>100%</strong> only your configured corporations may mine your moons. A
                            non-member's mining there is billed in full and flagged as theft as soon as it is
                            imported, and paying the bill closes the incident.
                        </li>
                        <li>
                            At <strong>0%</strong> they mine for free, and theft detection cannot flag anyone who
                            never owes anything.
                        </li>
                    </ul>

                    <h4><i class="fas fa-calendar-alt"></i> Tax periods and tax on every page</h4>
                    <ul>
                        <li>
                            My Mining, the Mining Summary, a character's ledger and the dashboards follow tax
                            periods. On twice-a-month billing they show half a month at a time, and My Mining opens
                            on <strong>This period</strong> and <strong>Last period</strong>.
                        </li>
                        <li>
                            A character's ledger shows the tax on each row, and a <strong>Tax on this mining</strong>
                            card says what was taxed, what was not, and why.
                        </li>
                        <li>
                            An invoice lists only the mining it taxed, with a <strong>Tax by category</strong> card
                            adding it up by kind of ore.
                        </li>
                    </ul>

                    <h4><i class="fas fa-user-secret"></i> Theft detection follows players</h4>
                    <ul>
                        <li>
                            A player, main and alts together, has one incident, and each night adds the day's
                            mining to it.
                        </li>
                        <li>
                            A bill counts as theft once it is <strong>Days Overdue Before Theft</strong> past its
                            due date, set under Settings, Features. Members are never flagged.
                        </li>
                    </ul>

                    <h4><i class="fas fa-sliders-h"></i> Settings say where they apply</h4>
                    <ul>
                        <li>
                            <strong>Setup</strong> holds the Moon Owner Corporation and the corporations you
                            configure. <strong>Tax profiles</strong> shows every profile side by side.
                            <strong>Billing</strong> and <strong>Payments</strong> hold everything else about bills
                            and paying them, once for the whole install.
                        </li>
                        <li>
                            There is no corporation switcher to set a value somewhere nothing reads it, and each
                            switch on Features says what it does.
                        </li>
                        <li>
                            Settings files exported from v3 import on v3 and later only, and 2.x refuses them.
                            Webhooks and API keys go into one only when you tick <strong>Include webhooks and API
                            keys</strong>, locked with a passphrase the import asks for.
                        </li>
                    </ul>

                    <h4><i class="fas fa-flag"></i> Events count what you say, for whom you say</h4>
                    <ul>
                        <li>
                            A moon event is set in whole EVE days and can be narrowed to some of your refineries,
                            so it counts one chunk when several arrive the same day. It can count only some
                            rarities, and a special event the ore you pick.
                        </li>
                        <li>
                            An event is for everyone, for the members of your corporations, or for one
                            corporation. Everyone who mines within its rules gets its rate, or only those who
                            <strong>sign up</strong>, from when they sign up. Signing up covers every character
                            on the account.
                        </li>
                        <li>
                            The event page lists people by account with the discount each one got, and an
                            extraction's page can start an event on its chunk. Pings say what an event counts,
                            and its final results are posted once the last refinery reports are in.
                        </li>
                        <li>
                            <strong>Moon managers</strong> can set up events ahead of time; the ones that cut tax far
                            enough wait for a director's approval. An event for days that have passed is held before
                            it applies, and every event keeps a <strong>history</strong> of who did what, and locks
                            once its figures are final. See Settings, Events.
                        </li>
                    </ul>

                    <h4><i class="fas fa-broadcast-tower"></i> Other plugins hear about bills, events and reports</h4>
                    <ul>
                        <li>
                            With Manager Core installed, plugins such as HR Manager are told when a bill is paid or
                            goes overdue, when an invoice goes out, when an event is announced, starts or completes,
                            when a report is made and when a jackpot turns up. Published Events lists them all.
                        </li>
                    </ul>

                    <h4><i class="fas fa-shield-alt"></i> Nothing set before is lost, and nothing taxed before changes</h4>
                    <ul>
                        <li>
                            When the plugin updated, every setting moved into place by itself, and a copy of every
                            row as it was is kept. <strong>Settings, Maintenance</strong> shows what moved, why,
                            and what works differently since.
                        </li>
                        <li>
                            Mining from before the update stays taxed the way it was, whatever works it out again,
                            and every ore is valued one way: by the minerals it refines into, gas at its own price.
                        </li>
                    </ul>
                </div>

                {{-- What the latest update of v3 changed that you can see on screen. Earlier updates
                     of v3 fold away inside it, until the next What's New is written. --}}
                <div class="recent-changes-box">
                    <h4>
                        <span><i class="fas fa-history"></i> In this update (3.0.1)</span>
                        <span class="recent-changes-tag">Fixes and Improvements</span>
                    </h4>
                    <p>
                        The changes in this release you will notice without going looking.
                        <a href="https://github.com/MattFalahe/Mining-Manager/blob/main/CHANGELOG.md" target="_blank" rel="noopener">The changelog</a>
                        has the complete record.
                    </p>
                    <h5>Mining Ledger and moons</h5>
                    <ul>
                        <li>
                            <strong>My Performance.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            A new tab on the Mining Ledger with Analytics' performance charts for your own
                            characters, all of them or one. See Analytics in this Help.
                        </li>
                        <li>
                            <strong>Best Day on My Mining.</strong> It was the best day of any one character, so
                            with several characters it could come out below the Daily Average. It is the best day
                            of all the characters in view together now. Reported by Kei Katsushika.
                        </li>
                        <li>
                            <strong>Mining at other corporations' refineries.</strong> Top Miners, the dashboards
                            and My Mining left it out, so a player could come out lower there than on the Mining
                            Ledger. They count it from this update on, and earlier days stay as they were. Tax
                            and bills don't change. Reported by Axel Odinson.
                        </li>
                        <li>
                            <strong>Cancelled pulls.</strong> A pull cancelled in game no longer shows on All
                            Extractions or in Moon Analytics as still on its way, and a pull replaced by a newer
                            one on the same refinery is marked cancelled even when nobody's notifications show
                            the cancellation. On the Moon Planner, Realign and Ignore settle a pull cancelled in game
                            and started again at another time, and the next pull named for its refinery is the real
                            one. A planner page older than your last sign-in says it has expired instead of failing
                            to save.
                        </li>
                        <li>
                            <strong>Missed pulls on the planner.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            A planned pull nobody started in game in time stayed on the planner as if it were
                            still coming, and the reminders kept pointing at it. It is marked missed now, red and
                            struck through on the calendar, and Next Extraction Planned says so once with the
                            refinery's next planned pull. See the Moon Planner in this Help.
                        </li>
                        <li>
                            <strong>Export our moons.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            The Moon Compositions tab exports every moon the corporation holds to Excel, PDF or CSV,
                            with its structure, composition and the refined value of a 30 and a 56 day extraction,
                            without a yield rig and with one. Metenox drills can be added with their fuel and profit
                            after fuel. Directors, admins and moon managers. See Moon Mining in this Help.
                        </li>
                        <li>
                            <strong>Moon value by timezone.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            Set your timezones at Settings &rarr; Features. The Moon Planner adds up what its pulls
                            are worth per timezone, week and day, the Blueprints tab projects a pattern over two to
                            six cycles as you edit it, and Moon Analytics has a By Timezone view of what the chunks
                            really brought in. See the Moon Planner in this Help.
                        </li>
                        <li>
                            <strong>The simulator starts at the whole chunk.</strong> Its mined-share slider started
                            at the moon's average share mined, so a moon nobody had mined well came out worse than
                            it is. It starts at 100% now, with that average shown under it.
                        </li>
                    </ul>
                    <h5>Prices</h5>
                    <ul>
                        <li>
                            <strong>Buy Orders and Average from Manager Core.</strong> Buy Orders was read at the
                            lowest buy order on the market, often a bid of 0.01 ISK, and Average halfway between
                            that and the sell price. Buy Orders is now the highest buy order, and Average halfway
                            between that and the lowest sell order. If you price either way through Manager Core,
                            expect ore values and the tax on them to go up from this update on. Sell Orders
                            through Manager Core has not changed.
                        </li>
                        <li>
                            <strong>Janice at Amarr.</strong> With Janice's market set to Amarr, Mining Manager
                            asked Janice for The Forge region by mistake, which Janice never answered, so Amarr
                            prices came from the fallback price provider. Janice prices Amarr itself now. Janice
                            at Jita has not changed.
                        </li>
                        <li>
                            <strong>Fuzzwork at the hub.</strong> Fuzzwork was asked about a hub's whole region,
                            so Sell Orders could come from a cheaper order systems away from the hub, and Buy
                            Orders from a higher bid elsewhere. It now prices at the hub's own station (Jita 4-4,
                            Amarr VIII and the other three). From this update on, expect Fuzzwork's Sell Orders to
                            come out the same or higher and Buy Orders the same or lower. The fallback price
                            provider is Fuzzwork unless you picked another, so this reaches it too.
                        </li>
                        <li>
                            <strong>Price type with Manager Core.</strong> With Manager Core as the price provider,
                            Buy, Sell or Average is the one set on Manager Core's Pricing Preferences page, as the
                            pricing tab always said. Mining Manager used its own hidden setting before, so if the
                            two differed, expect values and the tax on them to move from this update on.
                        </li>
                    </ul>
                    <h5>Notifications</h5>
                    <ul>
                        <li>
                            <strong>Plugin Health Report.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            A new alert in the Plugin Health group on the webhook form, off until you tick it. Once a
                            day it looks for alerts switched on but bound to no webhook that would get them, alerts
                            bound here that need Manager Core or Structure Manager while one is not installed, and
                            webhooks whose last delivery failed. The list goes out when it changes and weekly while
                            anything is left, with one all-clear once it empties. Diagnostics shows the same list
                            under System Validation, ticked or not.
                        </li>
                        <li>
                            <strong>Moon and planner alerts try again.</strong> Moon Ready, Moon Chunk Unstable,
                            Extraction Started, Next Extraction Planned, Schedule Mismatch and the planner's
                            reminders had one attempt, so a Discord outage at that minute lost them. One Discord
                            refuses is tried again while it still applies, and one whose webhook is switched off
                            waits for you to switch it back on.
                        </li>
                        <li>
                            <strong>Extraction Started with Manager Core.</strong> An alert fast-poll could not get
                            to Discord used to be lost. The plugin's own check now sends it, from 15 minutes after
                            the extraction started, and switching Detection Speed to SeAT-native no longer
                            announces a recent start twice.
                        </li>
                        <li>
                            <strong>The Discord role picker.</strong> Narrowing the list to SeAT Connector or SeAT
                            Broadcast now shows every role that source has, including the ones both sources have,
                            and the counts above the list include them too. Role names show exactly as Discord has
                            them, as plain text.
                        </li>
                    </ul>
                    <h5>Payments</h5>
                    <ul>
                        <li>
                            <strong>Waive a bill.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            A bill the corporation will not collect can be waived with a reason, on its page or
                            several at once on Tax Overview. Unlike Mark as Paid it records no ISK as received, so
                            Collected stays what reached the wallet. Anything already paid on the bill goes back to
                            the member's balance, and exempting a bill now does the same. Tax Overview shows what
                            was waived this month, and reports show it on a line of its own. A waived or exempted
                            bill can't be marked paid or sent a reminder. You can waive 25%, 50% or 75% of a bill
                            instead of all of it: the member owes the rest, and their bill, My Taxes, the invoice and
                            reminders show what was waived and what is left to pay. Mining Summary, Tax Overview's
                            Total Owed and Overdue, the income chart on the dashboard and My Taxes' banner and Tax
                            Trend show what was waived too. See Waiving a bill in this Help.
                        </li>
                        <li>
                            <strong>Assign to invoice.</strong> Assigning a wallet payment to a bill by hand answered
                            "Could not assign this payment" on every assignment after the first an install ever made,
                            although the payment had gone onto the bill. It answers correctly now. If you saw that
                            error before, the payment was applied: check the bill before assigning anything again.
                        </li>
                        <li>
                            <strong>A payment quoting an exempted bill's code.</strong> A bill set to Exempted keeps
                            its payment code, and a payment quoting it used to land on that bill and leave it
                            Partial, owed again. It now goes to the member's other open bills, oldest first, and
                            anything left is held as credit. The exempted bill stays as it is.
                        </li>
                        <li>
                            <strong>Change Status to Unpaid or Overdue.</strong> This is how you undo Mark as Paid,
                            and it used to change the label only, leaving the bill showing everything as paid. It
                            now takes off what was recorded by hand and makes the payment code live again. Wallet
                            payments and held credit move to the member's balance, and the next wallet check pays
                            their oldest open bill with it, which can be the same bill. The page tells you what came
                            off and what moved.
                        </li>
                        <li>
                            <strong>Undo assignment.</strong> Wallet Transactions on Wallet Verification has a Pending
                            and an All switch. Under All, a payment assigned by hand has an Undo assignment button,
                            which puts it back on the pending list.
                        </li>
                    </ul>
                    <h5>Reports and pages</h5>
                    <ul>
                        <li>
                            <strong>Reports count players.</strong> A member mining on several characters counts
                            once in a report's miner count and top miners, under their main, the way Analytics
                            counts them. Reports already generated keep their figures.
                        </li>
                        <li>
                            <strong>Help search.</strong> The search box looks through every section of this page,
                            not only the open one.
                        </li>
                        <li>
                            <strong>Plugins &amp; Ecosystem.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            A new page in this Help lists the plugins Mining Manager works with and whether this
                            server has each one, and Key Features shows what each feature that needs another plugin
                            is missing.
                        </li>
                        <li>
                            <strong>Tax Trace by bill.</strong> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                            On Diagnostics, Tax Trace can follow one bill, picked from a character's bills or by
                            its ID or payment code, and covers exactly the days that bill was billed for. A
                            character can be found by name, a trace can be one of the account's tax periods, and
                            Download CSV saves the trace.
                        </li>
                        <li>
                            <strong>Dialogs.</strong> Investigate and Resolve on Theft Detection, New Schedule,
                            Send to Discord, Generate Code and the webhook dialog open on top of the page and take
                            clicks.
                        </li>
                        <li>
                            <strong>Info boxes on a phone.</strong> On a narrow screen the boxes on the Dashboard,
                            My Mining, the ledger, tax, event, moon and theft pages and this Help showed their icon
                            and no text. The icon sits above the label and the number now. The Extraction
                            Simulator's four quick stats sit two to a row, so a long ore name no longer breaks.
                        </li>
                    </ul>
                </div>

                {{-- What is Mining Manager? --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-info-circle"></i>
                        {{ trans('mining-manager::help.what_is_mining_manager') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.what_is_mining_manager_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-lightbulb"></i>
                        <strong>{{ trans('mining-manager::help.key_benefits') }}:</strong> {{ trans('mining-manager::help.key_benefits_desc') }}
                    </div>
                </div>

                {{-- Core Features --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-star"></i>
                        {{ trans('mining-manager::help.core_features') }}
                    </h3>
                    <div class="feature-grid">
                        <div class="feature-item">
                            <i class="fas fa-book"></i>
                            <h5>{{ trans('mining-manager::help.feature_ledger') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_ledger_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-coins"></i>
                            <h5>{{ trans('mining-manager::help.feature_tax') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_tax_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-moon"></i>
                            <h5>{{ trans('mining-manager::help.feature_moon') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_moon_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-calendar-check"></i>
                            <h5>Moon Planner</h5>
                            <p>Plan and stagger your refinery pulls across a three-month calendar so chunks don't
                               land on top of each other. Lay a repeating blueprint over it or project each moon's
                               next pull from its own history, get warned when pulls fall too close together, and
                               hear about moons scheduled off-plan, drills left idle and moons with nothing planned.</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-calendar-alt"></i>
                            <h5>{{ trans('mining-manager::help.feature_events') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_events_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-chart-bar"></i>
                            <h5>{{ trans('mining-manager::help.feature_analytics') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_analytics_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-user-secret"></i>
                            <h5>{{ trans('mining-manager::help.feature_theft') }}</h5>
                            <p>{{ trans('mining-manager::help.feature_theft_desc') }}</p>
                        </div>
                        <div class="feature-item">
                            <i class="fas fa-rocket"></i>
                            <h5>Master Test Diagnostic</h5>
                            <p>A one-click, read-only check of the whole install on the Diagnostic page: schema, settings, cross-plugin integration, pricing, notifications, the mining imports, the moon lifecycle, the tax pipeline, payments and refunds, and security. Run it after an update or a settings change rather than reading logs.</p>
                        </div>
                    </div>

                    @include('mining-manager::help.partials.ecosystem-features')
                </div>
            </div>

            {{-- Getting Started Section --}}
            <div id="getting-started" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-rocket"></i>
                        {{ trans('mining-manager::help.getting_started') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.getting_started_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.quick_start_guide') }}</h4>
                    <ol class="step-by-step">
                        <li>
                            <strong>{{ trans('mining-manager::help.step_1_title') }}</strong><br>
                            {{ trans('mining-manager::help.step_1_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.step_2_title') }}</strong><br>
                            {{ trans('mining-manager::help.step_2_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.step_3_title') }}</strong><br>
                            {{ trans('mining-manager::help.step_3_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.step_4_title') }}</strong><br>
                            {{ trans('mining-manager::help.step_4_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.step_5_title') }}</strong><br>
                            {{ trans('mining-manager::help.step_5_desc') }}
                        </li>
                    </ol>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.tip') }}:</strong> {{ trans('mining-manager::help.getting_started_tip') }}
                    </div>
                </div>
            </div>

            {{-- Plugins & Ecosystem --}}
            <div id="plugins" class="help-section">
                @include('mining-manager::help.partials.ecosystem-plugins')
            </div>

            {{-- Dashboard Section --}}
            <div id="dashboard" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-tachometer-alt"></i>
                        {{ trans('mining-manager::help.dashboard_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.dashboard_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.member_dashboard') }}</h4>
                    <p>{{ trans('mining-manager::help.member_dashboard_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.personal_stats') }}:</strong> {{ trans('mining-manager::help.personal_stats_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.tax_status') }}:</strong> {{ trans('mining-manager::help.tax_status_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.recent_activity') }}:</strong> {{ trans('mining-manager::help.recent_activity_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.upcoming_events') }}:</strong> {{ trans('mining-manager::help.upcoming_events_desc') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.director_dashboard') }}</h4>
                    <p>{{ trans('mining-manager::help.director_dashboard_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.corp_overview') }}:</strong> {{ trans('mining-manager::help.corp_overview_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.top_miners') }}:</strong> {{ trans('mining-manager::help.top_miners_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.tax_collection') }}:</strong> {{ trans('mining-manager::help.tax_collection_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.active_events') }}:</strong> {{ trans('mining-manager::help.active_events_desc') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.dashboard_charts') }}</h4>
                    <p>{{ trans('mining-manager::help.dashboard_charts_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.chart_mining_tax') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.chart_mining_performance') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.chart_moon_mining') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.chart_event_tax') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.chart_mining_by_group') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.chart_mining_by_type') }}</strong></li>
                    </ul>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.dashboard_note') }}
                    </div>
                </div>
            </div>

            {{-- Tax System Section --}}
            <div id="tax-system" class="help-section">
                {{-- Overview & Chain --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-coins"></i>
                        {{ trans('mining-manager::help.tax_system_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.tax_system_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.how_taxes_work') }}</h4>
                    <p>{{ trans('mining-manager::help.tax_chain_intro') }}</p>
                    <ol class="step-by-step">
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_1_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_1_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_2_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_2_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_3_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_3_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_4_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_4_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_5_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_5_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_6_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_6_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_7_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_7_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_8_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_8_desc') }}
                        </li>
                        <li>
                            <strong>{{ trans('mining-manager::help.tax_step_9_title') }}</strong><br>
                            {{ trans('mining-manager::help.tax_step_9_desc') }}
                        </li>
                    </ol>
                </div>

                {{-- Tax Calculation Periods --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-calendar-alt"></i>
                        {{ trans('mining-manager::help.tax_periods_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.tax_periods_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.tax_period_monthly') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_period_biweekly') }}</strong></li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong>
                        Period changes are <strong>queued to take effect on day 3 of the next calendar month</strong> &mdash; this lets the current scheme's final calculation run under the old rules before the new scheme takes over, avoiding collisions on <code>mining_taxes (character_id, period_start)</code>. A yellow banner appears on every tax page while a switch is pending.
                    </div>
                    <div class="alert alert-secondary">
                        <h5><i class="fas fa-archive"></i> Weekly period type &mdash; <span class="text-muted">legacy, removed in v2.0.0</span></h5>
                        <p class="mb-2">
                            Weekly (one tax bill per ISO Mon&ndash;Sun week) used to be a supported option. It was removed because:
                        </p>
                        <ul class="mb-2">
                            <li><strong>Weeks don't align to calendar months.</strong> A week starting Apr 27 ends May 3, so its tax row covered mining from April 27&ndash;30 AND May 1&ndash;3.</li>
                            <li><strong>Double-tax at the boundary.</strong> When switching weekly &rarr; anything, the straddling row's May days overlapped with the first new-scheme row covering May.</li>
                            <li><strong>Charts were distorted.</strong> Monthly dashboards had to smear weekly row totals across adjacent months.</li>
                        </ul>
                        <p class="mb-2"><strong>Biweekly</strong> (1st&ndash;14th, 15th&ndash;end) covers the sub-monthly use case cleanly without any of these issues.</p>

                        <h6 class="mt-3"><i class="fas fa-life-ring"></i> If your install was previously running weekly</h6>
                        <p class="mb-2">Upgrading is automatic and non-destructive:</p>
                        <ol class="mb-2">
                            <li>On the first tax-page load or daily cron after upgrading, the <code>tax_calculation_period</code> setting is rewritten from <code>weekly</code> to <code>monthly</code> automatically. A warning line is written to the log explaining why.</li>
                            <li>Any <strong>historical</strong> <code>mining_taxes</code> rows with <code>period_type='weekly'</code> stay in the database forever. They remain visible in Tax History, Tax Details, My Taxes breakdown, and CSV exports &mdash; rendered with their original weekly labels (e.g. "Mar 3&ndash;9, 2026").</li>
                            <li>Going forward, the plugin writes only <code>monthly</code> or <code>biweekly</code> rows. No new weekly rows are created.</li>
                            <li>If you want biweekly instead of monthly, open <em>Settings &rarr; Tax profiles</em> and change the profile's billing period. The change starts on the 3rd, after the month&rsquo;s monthly bills have gone out, or on the day if you make it between the 3rd and the 15th, before any of the month is billed.</li>
                        </ol>
                        <p class="mb-0 text-muted small">
                            No database migration, no data loss, no downtime &mdash; the settings key-value store handles the legacy value at read time.
                        </p>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-chart-bar"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.tax_periods_charts') }}
                    </div>

                    <p>{{ trans('mining-manager::help.tax_periods_due_date') }}</p>
                    <p>{{ trans('mining-manager::help.tax_periods_codes') }}</p>
                </div>

                {{-- Nightly Pipeline --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-cogs"></i>
                        {{ trans('mining-manager::help.nightly_pipeline_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.nightly_pipeline_desc') }}</p>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.pipeline_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_4') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_5') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_6') }}</li>
                        <li>{{ trans('mining-manager::help.pipeline_step_7') }}</li>
                    </ol>
                    <p>{{ trans('mining-manager::help.pipeline_other') }}</p>
                </div>

                {{-- Triggered By / Audit Trail --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-history"></i>
                        {{ trans('mining-manager::help.triggered_by_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.triggered_by_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.triggered_by_scheduled') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.triggered_by_manual') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.triggered_by_regenerate') }}</strong></li>
                    </ul>
                </div>

                {{-- Admin Tax Controls --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-user-shield"></i>
                        {{ trans('mining-manager::help.admin_controls_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.admin_controls_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.admin_control_delete') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.admin_control_mark_paid') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.admin_control_status') }}</strong></li>
                    </ul>
                </div>

                {{-- Daily Summaries --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-database"></i>
                        {{ trans('mining-manager::help.daily_summaries_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.daily_summaries_desc') }}</p>
                    <p>{{ trans('mining-manager::help.daily_summaries_when_generated') }}</p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.daily_summaries_settings') }}
                    </div>

                    <div class="info-box">
                        <i class="fas fa-sync-alt"></i>
                        <strong>{{ trans('mining-manager::help.daily_summaries_reconciliation_title') }}</strong> {{ trans('mining-manager::help.daily_summaries_reconciliation_desc') }}
                    </div>
                </div>

                {{-- Corporation Tax Model --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-sitemap"></i>
                        {{ trans('mining-manager::help.corp_tax_model_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.corp_tax_model_intro') }}</p>

                    <h4><i class="fas fa-building text-primary"></i> {{ trans('mining-manager::help.corp_model_moon_owner_title') }}</h4>
                    <p>{{ trans('mining-manager::help.corp_model_moon_owner_desc') }}</p>

                    <h4><i class="fas fa-exchange-alt text-info"></i> {{ trans('mining-manager::help.corp_model_configured_title') }}</h4>
                    <p>{{ trans('mining-manager::help.corp_model_configured_desc') }}</p>

                    <h4><i class="fas fa-route text-warning"></i> {{ trans('mining-manager::help.corp_model_flow_title') }}</h4>
                    <p>{{ trans('mining-manager::help.corp_model_flow_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <thead>
                                <tr>
                                    <th style="color: #9ca3af;">{{ trans('mining-manager::help.corp_model_col_situation') }}</th>
                                    <th style="color: #9ca3af;">{{ trans('mining-manager::help.corp_model_col_source') }}</th>
                                    <th style="color: #9ca3af;">{{ trans('mining-manager::help.corp_model_col_result') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>{{ trans('mining-manager::help.corp_model_row1_situation') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row1_source') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row1_result') }}</td>
                                </tr>
                                <tr>
                                    <td>{{ trans('mining-manager::help.corp_model_row2_situation') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row2_source') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row2_result') }}</td>
                                </tr>
                                <tr>
                                    <td>{{ trans('mining-manager::help.corp_model_row3_situation') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row3_source') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row3_result') }}</td>
                                </tr>
                                <tr>
                                    <td>{{ trans('mining-manager::help.corp_model_row4_situation') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row4_source') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row4_result') }}</td>
                                </tr>
                                <tr>
                                    <td>{{ trans('mining-manager::help.corp_model_row5_situation') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row5_source') }}</td>
                                    <td>{{ trans('mining-manager::help.corp_model_row5_result') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4><i class="fas fa-puzzle-piece text-success"></i> {{ trans('mining-manager::help.corp_model_multicorp_title') }}</h4>
                    <p>{{ trans('mining-manager::help.corp_model_multicorp_desc') }}</p>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.corp_model_observer_warning') }}
                    </div>
                </div>

                {{-- Tax Rates & Categories --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-percentage"></i>
                        {{ trans('mining-manager::help.tax_rates_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.tax_rates_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_moon_ore') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_regular_ore') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_ice') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_gas') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_abyssal') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_rate_triglavian') }}</strong></li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.tax_selector_explained') }}</h4>
                    <p>{{ trans('mining-manager::help.tax_selector_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.tax_selector_all_moon') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_selector_corp_moon') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.tax_selector_no_moon') }}</strong></li>
                    </ul>
                    <p>{{ trans('mining-manager::help.tax_selector_toggles') }}</p>

                    <h4><i class="fas fa-skull"></i> Abyssal Ore and Triglavian Ore, which is which</h4>
                    <p>
                        These two names cause more confusion than any other pair of settings here, and the
                        confusion runs the wrong way round: the valuable ore is under <strong>Abyssal</strong>,
                        not under Triglavian.
                    </p>
                    <div class="table-responsive">
                    <table class="table table-sm" style="color: #d1d5db;">
                        <thead>
                            <tr><th>Category</th><th>What is in it</th><th>Worth anything?</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Abyssal Ore</strong></td>
                                <td>
                                    Bezdnacine, Rakovene and Talassonite. Every grade, plus the compressed
                                    forms and Nesosilicate Rakovene. This is the border ore from nullsec and
                                    wormhole space, including Ore Prospecting Array escalations.
                                </td>
                                <td>Yes. It has a market price and it reprocesses.</td>
                            </tr>
                            <tr>
                                <td><strong>Triglavian Ore</strong></td>
                                <td>
                                    Banidine, Augumene, Mercium, Lyavite, Pithix, Green Arisite, Oeryl,
                                    Geodite and Polygypsum. Objective ore that missions and sites ask you to
                                    mine and hand in.
                                </td>
                                <td>No, and it never will be.</td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                    <p>
                        Nothing belongs to both, and if you mine ore from an escalation it is billed at your
                        <strong>Abyssal Ore</strong> rate.
                    </p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>Why the objective ore is always worth zero.</strong>
                        Those nine have no market group in EVE, so they cannot be listed or sold and no price
                        exists to look up, from any provider. They also have no reprocessing output, so there is
                        no refined value to fall back on. Both routes to a value are closed by the game itself.
                        They still count towards mined volume, so a member's m&sup3; can include them, but they
                        never add ISK and they are never taxed whatever you set that rate to.
                    </div>

                    <p>
                        <strong>Where the Abyssal name came from.</strong> The three grades used to be called
                        Bezdnacine, <em>Abyssal</em> Bezdnacine and <em>Hadal</em> Bezdnacine, and the same for
                        the other two. CCP later dropped those adjectives across the whole game in favour of
                        II-Grade and III-Grade, which is why the SDE now says Rakovene II-Grade where the old
                        name was Abyssal Rakovene. The category kept the old adjective. It is not a reference to
                        Abyssal Deadspace, whatever the name suggests.
                    </p>
                </div>

                {{-- Guest Mining --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-user-friends"></i>
                        {{ trans('mining-manager::help.guest_mining_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.guest_mining_desc') }}</p>
                    <p>{{ trans('mining-manager::help.guest_rates_config') }}</p>
                    <p>{{ trans('mining-manager::help.guest_mining_switch') }}</p>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.guest_zero_rate') }}
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.guest_detection') }}
                    </div>
                </div>

                {{-- Event Tax Modifiers --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-calendar-check"></i>
                        {{ trans('mining-manager::help.event_modifiers_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.event_modifiers_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.event_modifier_range') }}</li>
                        <li>{{ trans('mining-manager::help.event_modifier_calc') }}</li>
                        <li>{{ trans('mining-manager::help.event_modifier_overlap') }}</li>
                        <li>{{ trans('mining-manager::help.event_modifier_daily') }}</li>
                    </ul>
                </div>

                {{-- Calculate Taxes Buttons --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-calculator"></i>
                        {{ trans('mining-manager::help.calculation_methods') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.calculation_methods_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.calc_calculate') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.calc_recalculate') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.calc_assign_codes') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.calc_refresh_tracking') }}</strong></li>
                    </ul>
                </div>

                {{-- Exemptions and Minimum Tax --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-shield-alt"></i>
                        {{ trans('mining-manager::help.exemptions_explained') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.exemptions_desc') }}</p>

                    <h4><i class="fas fa-ban"></i> {{ trans('mining-manager::help.exemption_threshold') }}</h4>
                    <p>{{ trans('mining-manager::help.exemption_threshold_desc') }}</p>

                    <h4><i class="fas fa-coins"></i> {{ trans('mining-manager::help.minimum_tax') }}</h4>
                    <p>{{ trans('mining-manager::help.minimum_tax_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.minimum_tax_behavior_exempt') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.minimum_tax_behavior_enforce') }}</strong></li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        {{ trans('mining-manager::help.minimum_tax_default') }}
                    </div>

                    <h4><i class="fas fa-project-diagram"></i> {{ trans('mining-manager::help.exemption_flow_title') }}</h4>
                    <ol>
                        <li>{{ trans('mining-manager::help.exemption_flow_step1') }}</li>
                        <li>{{ trans('mining-manager::help.exemption_flow_step2') }}</li>
                        <li>{{ trans('mining-manager::help.exemption_flow_step3') }}</li>
                        <li>{{ trans('mining-manager::help.exemption_flow_step4') }}</li>
                    </ol>

                    <h4><i class="fas fa-lightbulb"></i> {{ trans('mining-manager::help.exemption_example_title') }}</h4>
                    <p><em>{{ trans('mining-manager::help.exemption_example') }}</em></p>
                    <ul>
                        <li>{{ trans('mining-manager::help.exemption_example_1') }}</li>
                        <li>{{ trans('mining-manager::help.exemption_example_2') }}</li>
                        <li>{{ trans('mining-manager::help.exemption_example_3') }}</li>
                    </ul>
                    <p><em>{{ trans('mining-manager::help.exemption_example_enforce') }}</em></p>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.exemption_note') }}
                    </div>
                </div>

                {{-- Payment & Tax Codes --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-barcode"></i>
                        {{ trans('mining-manager::help.tax_codes') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.tax_codes_desc') }}</p>
                    <p>{{ trans('mining-manager::help.tax_codes_usage') }}</p>
                    <pre>{{ trans('mining-manager::help.tax_code_example') }}</pre>

                    <h4>{{ trans('mining-manager::help.payment_methods') }}</h4>
                    <p><strong>{{ trans('mining-manager::help.wallet_method_title') }}</strong></p>
                    <p>{{ trans('mining-manager::help.wallet_method_desc') }}</p>
                    <ol>
                        <li>{{ trans('mining-manager::help.wallet_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.wallet_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.wallet_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.wallet_step_4') }}</li>
                    </ol>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.tax_warning') }}
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.tax_code_prefix_note') }}
                    </div>

                    <h5 class="mt-3"><i class="fas fa-bolt text-warning"></i> Auto-match Wallet Payments</h5>
                    <p>The <em>Apply matched payments as soon as they are found</em> switch, under Settings, Payments, decides what happens to a payment once it is matched. On (the default), it is applied to the bill as the wallet data arrives, and paid bills show up without anyone doing anything. Off, matches are listed on the Wallet Verification page and wait for someone to confirm them before any bill changes.</p>
                    <p>Useful for installs that want a human-review step before any tax balance moves on the books — for example, multi-corp setups where the director wants to verify each match before crediting, or environments with strict audit requirements. Recommended for most installs to leave ON.</p>
                    <div class="info-box">
                        <i class="fas fa-shield-alt"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> Even with auto-match OFF, the wallet listener still runs and detects matches. The toggle only controls whether the matched payment is APPLIED automatically — the dedup tracking (<code>mining_manager_processed_transactions</code>) still records every match so the same transaction never re-credits.
                    </div>

                    <h4><i class="fas fa-ruler-horizontal"></i> {{ trans('mining-manager::help.tax_code_length_title') }}</h4>
                    <p>{{ trans('mining-manager::help.tax_code_length_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-sync-alt"></i>
                        <strong>{{ trans('mining-manager::help.tax_code_length_change_title') }}:</strong>
                        {{ trans('mining-manager::help.tax_code_length_change_desc') }}
                    </div>

                    <h4><i class="fas fa-search-dollar"></i> {{ trans('mining-manager::help.tax_code_matching_title') }}</h4>
                    <p>{{ trans('mining-manager::help.tax_code_matching_desc') }}</p>
                </div>

                {{-- Alt Grouping --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-users"></i>
                        {{ trans('mining-manager::help.accumulated_mode') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.accumulated_mode_desc') }}</p>
                </div>

                {{-- Wallet Verification --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-check-circle"></i>
                        {{ trans('mining-manager::help.wallet_verification') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.wallet_verification_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.wallet_verification_member') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.wallet_verification_director') }}</strong></li>
                    </ul>
                </div>

                {{-- Assigning a payment that arrived without a tax code --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-link"></i>
                        {{ trans('mining-manager::help.assign_payment') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.assign_payment_desc') }}</p>
                    <p>{{ trans('mining-manager::help.assign_payment_how') }}</p>
                    <p><strong>{{ trans('mining-manager::help.assign_payment_what_happens') }}</strong></p>
                    <ul>
                        <li>{{ trans('mining-manager::help.assign_payment_effect_1') }}</li>
                        <li>{{ trans('mining-manager::help.assign_payment_effect_2') }}</li>
                        <li>{{ trans('mining-manager::help.assign_payment_effect_3') }}</li>
                        <li>{{ trans('mining-manager::help.assign_payment_effect_4') }}</li>
                        <li>{{ trans('mining-manager::help.assign_payment_effect_5') }}</li>
                    </ul>
                    <p>{{ trans('mining-manager::help.assign_payment_vs_mark_paid') }}</p>
                    <p>
                        {{ trans('mining-manager::help.assign_payment_undo') }}
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </p>
                </div>

                {{-- Waiving a bill. The Mark as Paid windows link here by this id. --}}
                <div class="help-card" id="waiving-a-bill">
                    <h3>
                        <i class="fas fa-hand-holding-usd"></i>
                        Waiving a bill
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </h3>
                    <p>
                        When the corporation decides not to collect a bill, waive it. Don't mark it paid: Mark as
                        Paid records ISK as received, so the corporation wallet comes up short of what Mining
                        Manager says came in, and other plugins can flag the gap as possible fraud. Waive records
                        nothing as received. Admins only.
                    </p>
                    <h5>One bill</h5>
                    <ol class="step-by-step">
                        <li>On Tax Overview, find the bill and open it with the eye button. The rows on Tax Overview have no Waive button of their own.</li>
                        <li>On the bill's page, press <strong>Waive</strong>, under Mark as Paid.</li>
                        <li>Pick how much of the bill to waive: 25%, 50%, 75% or 100%. The window says what the member will still owe.</li>
                        <li>Give a reason and press <strong>Waive</strong>.</li>
                    </ol>
                    <h5>Several at once</h5>
                    <ol class="step-by-step">
                        <li>On Tax Overview, tick the bills in the first column. A bar with the number selected appears under the table.</li>
                        <li>Press <strong>Waive</strong> in that bar, pick one share and give one reason for them all, and press <strong>Waive</strong>.</li>
                        <li>A bill paid or let off already is left as it is, and the message says how many were. So is one already waived by the share you picked.</li>
                    </ol>
                    <h5>Waiving part of a bill</h5>
                    <ul>
                        <li>The share is of the whole bill, whatever was paid on it. Waiving 50% of a 100M bill with 30M paid lets 50M off and leaves 20M to pay.</li>
                        <li>The bill stays open for the rest. It gets reminders, turns overdue if the rest isn't paid by its due date, and the wallet check pays it as usual. When the rest comes in it is paid.</li>
                        <li>If more was paid than is now due, the bill is paid and what was paid beyond it goes back to the member's balance, as for a bill waived whole.</li>
                        <li>The member sees the share waived and what is left to pay on the bill's page and My Taxes, and how much was waived in the tax banner on their dashboard and on My Mining. The invoice, reminders and the overdue notice ask for what is left and say how much was waived, on Discord, Slack and EVE mail.</li>
                        <li>Tax Overview's Total Owed and Overdue say what their bills were for, how much of that was waived and how much is paid.</li>
                        <li>Wherever a member looks back, waived tax shows beside the rest, whole or in part: Total Tax on Mining Summary, a Tax Waived bar on the dashboard's income chart, and on My Taxes a banner with everything waived on their bills and an Amount Waived line on Tax Trend.</li>
                        <li>While the bill is open, open Waive again to change the share either way, or pick None to take it off. Once it is paid, set it back to Unpaid with Change Status first.</li>
                        <li>100% lets off whatever is left, as below. A bill waived in part is not let off: Manager Core hears <code>mining.tax_paid</code> once it is settled, not <code>mining.tax_written_off</code>.</li>
                        <li>Like a bill with money on it, it keeps what it was for. Recalculating its period doesn't work it out again.</li>
                    </ul>
                    <h5>What happens to a bill waived whole</h5>
                    <ul>
                        <li>The whole bill is let off. Whatever was paid on it, from the wallet, from the member's balance or recorded by hand, goes back to the member's balance. The next wallet check pays their oldest open bill with it; with nothing open, their next bill draws it down.</li>
                        <li>The bill keeps who waived it, when and why, on its page, in its notes and in Tax Trace on the Diagnostic page.</li>
                        <li>It drops out of Owed and Overdue, gets no reminders and is never worked out again. A payment quoting its code goes to the member's other open bills, then to their balance.</li>
                        <li>Collected on Tax Overview shows what was waived this month underneath, the tax chart on the director dashboard has a Waived bar, and reports show Waived on a line of its own, outside what is outstanding and the collection rate.</li>
                        <li>It can't be marked paid or sent a reminder. To undo it, set it back to Unpaid with Change Status. If the money comes in after all, do that first, then mark it paid.</li>
                    </ul>
                    <p>
                        Exempted, under Change Status, works the same way for a bill that should never have been
                        raised, without asking for a reason, and gives back what was paid on it too. Both count as
                        let off: Manager Core hears <code>mining.tax_written_off</code>, and Corp Wallet Manager
                        leaves the bill out of tax compliance.
                    </p>
                    <h5>When Mark as Paid is right</h5>
                    <p>
                        Only for ISK that reached the moon owner's wallet by a route the wallet check can't see,
                        such as a member who sent the payment to the wrong character, which passed it on. If the
                        ISK never reached the wallet, the bill isn't paid: waive it.
                    </p>
                </div>

                {{-- Verification cutover --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-flag-checkered"></i>
                        {{ trans('mining-manager::help.verification_cutover') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.verification_cutover_desc') }}</p>
                    <p>{{ trans('mining-manager::help.verification_cutover_why') }}</p>
                    <p>{{ trans('mining-manager::help.verification_cutover_manual') }}</p>
                </div>

                {{-- Account balance and paying ahead --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-piggy-bank"></i>
                        Account balance and paying ahead
                    </h3>
                    <p>
                        When a payment is worth more than the invoice it settles, the remainder is not
                        discarded. It cascades onto the next unpaid invoice, oldest first, and anything
                        still left over is held as <strong>account balance</strong> for that member.
                        Balance is drawn down automatically the next time an invoice is generated, so
                        nobody is billed for money you are already holding.
                    </p>

                    <p>
                        Setting a paid or part-paid bill back to Unpaid or Overdue with Change Status moves its
                        wallet payments and held credit to the member's balance too. That balance doesn't wait
                        for the next invoice: the next wallet check pays their oldest open bill with it, which
                        can be the bill you just changed. With automatic matching switched off on Settings,
                        Payments, the next invoice draws it down instead.
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </p>

                    <h4><i class="fas fa-hand-holding-usd"></i> Paying ahead</h4>
                    <p>
                        With <em>Let members pay ahead of being billed</em> switched on (Settings, Payments), a member can pay
                        before being invoiced by putting a standing keyword in the transfer reason. The
                        default is <code>MM-UPFRONT</code> and you can change it under Settings, Payments.
                        Unlike a tax code it never expires and is the same for everyone, so it is safe to
                        put in the corp MOTD.
                    </p>
                    <p>
                        The payment settles whatever that member already owes, oldest invoice first, and
                        the rest becomes balance. If someone quotes both a tax code and the keyword, the
                        tax code wins: they asked for something specific.
                    </p>
                    <p>
                        The keyword and the on/off switch are set once for the whole install, on Settings,
                        Payments. There is one tax program reading one wallet, so one keyword serves every
                        configured corporation. The keyword also cannot overlap any profile's tax code
                        prefix, because both are read from the same field and an overlap would make a
                        payment readable as either.
                    </p>

                    <h4><i class="fas fa-wallet"></i> The Balances tab</h4>
                    <p>
                        Directors see everyone currently holding a balance, the corporation total, and how
                        much has already been applied to invoices. A member sees their own, counted across
                        their alts. Every balance lists what it has been spent on, linked to the invoices
                        it went to, so "where did my 1.2 billion go" has an answer on one page.
                    </p>
                    <p>
                        While upfront payments are on, members get the steps for paying ahead there as well:
                        which corporation to pay and how, the keyword with a copy button, and what happens to
                        the money.
                    </p>
                    <p>
                        The tab stays hidden until somebody holds a balance or upfront payments are
                        switched on, so an install that does not use it never sees it.
                    </p>

                    <h4><i class="fas fa-undo-alt"></i> Giving a balance back</h4>
                    <p>
                        Somebody sent 50b when they meant 5b, or is leaving and the balance is theirs.
                        Directors have a <strong>Refund</strong> action on each held balance on the Balances
                        tab. Enter an amount, or leave it empty to refund everything left, and give a reason:
                        it is required, because it is the only record of why.
                    </p>
                    <p>
                        The plugin cannot send ISK, so you make the transfer in game. The refund comes off the
                        balance as soon as you record it and reads <strong>Awaiting transfer</strong> until
                        the ISK is seen leaving the corporation wallet. Put the refund keyword
                        (<code>MM-REFUND</code> by default, set under Settings, Payments) in the transfer
                        reason and it confirms itself as <strong>Sent</strong>. The keyword is what tells a
                        refund apart from an SRP payout of the same amount to the same person. Every wallet
                        division is checked, and with <em>Treat a player's characters as one account</em>
                        switched on, the ISK can go to any of that player's characters. If two transfers fit
                        equally well, neither is picked and the refund waits for a person to look at it.
                    </p>
                    <p>
                        A transfer that will never match (the keyword left off, paid by contract, or sent from
                        a wallet the plugin cannot read) is closed with <strong>Mark as sent</strong>, which
                        asks for a note. It then reads <strong>Sent (by hand)</strong> rather than
                        <strong>Sent</strong>, so a refund resting on a director's word never looks the same
                        as one backed by a real transaction. <strong>Undo</strong> puts a refund closed by
                        hand back on the pending list.
                    </p>

                    <h4><i class="fas fa-exclamation-triangle"></i> Switching upfront payments off</h4>
                    <p>
                        Balances already held are never touched. They stay spendable and keep coming
                        off invoices automatically, because the money is the member's and turning off a
                        feature is not a reason to take it. What stops is members adding to a balance
                        with the keyword.
                    </p>
                    <p>
                        Two routes stay open, and it is worth knowing about both.
                        <strong>Keep anything left over as credit against the next bill</strong> (Settings, Payments) is a separate
                        switch: with it on, somebody can still build up a balance by overpaying an
                        invoice, even with upfront payments off. Turn that off too if you want the
                        route closed completely. And a <strong>director can still bank a payment by
                        hand</strong> from Wallet Verification, which is deliberate: a transfer with no
                        tax code from somebody who owes nothing has nowhere else to go. The dialog says
                        plainly that you are overriding a setting when you do it.
                    </p>
                </div>

                {{-- Ore classification has its own page --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-gem"></i>
                        Ore classification
                    </h3>
                    <p>
                        Which tax rate a piece of mining attracts depends on what the ore is. How that is decided,
                        what is left out, and why mining already in the ledger keeps its old rate are all on the
                        <a href="#ore-classification" data-section-link="ore-classification" style="color: #667eea;">Ore Classification</a>
                        page.
                    </p>
                </div>

                {{-- Manual Payment Entry --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-hand-holding-usd"></i>
                        Manual Payment Entry
                    </h3>
                    <p>
                        The <strong>Manual Entry</strong> button on the Wallet Verification page allows directors to record payments
                        outside the normal tax code flow. It has two modes:
                    </p>

                    <h4><i class="fas fa-check-circle text-success"></i> Record Payment (Existing Invoice)</h4>
                    <p>
                        Use this to mark an existing unpaid or overdue invoice as paid when the payment was made outside the tax code system
                        (e.g., a direct ISK transfer without a tax code in the reason field).
                    </p>
                    <ul>
                        <li>Select from a dropdown of all unpaid, part-paid and overdue invoices</li>
                        <li>Amount auto-fills with the remaining balance but can be adjusted for <strong>partial payments</strong></li>
                        <li>Partial payments accumulate — the invoice shows as "Partial" until the full amount is reached</li>
                        <li>Any active tax codes for the invoice are automatically marked as used to prevent double-processing</li>
                    </ul>

                    <h4><i class="fas fa-edit text-info"></i> Manual Entry (Ad-Hoc / Mid-Period)</h4>
                    <p>
                        Use this when a member pays you outside the wallet before a bill exists for it:
                    </p>
                    <ul>
                        <li><strong>Character leaving corporation</strong>: they settle up before they go, without waiting for the next billing cycle</li>
                        <li><strong>Mid-period settlement</strong>: they pay towards mining in the current period, which has not been billed yet</li>
                    </ul>
                    <p>
                        Enter the character and the ISK you received. It works like an upfront payment: it pays off anything
                        they still owe, oldest bill first, and the rest is held on their balance on the Balances tab. When
                        their next bill is raised it is taken off that bill. If they leave for good with some still held,
                        refund it from the Balances tab.
                    </p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>Wallet Verification:</strong> nothing recorded here goes through the wallet or a tax code,
                        so automatic matching never sees it.
                    </div>
                </div>
            </div>

            {{-- Ore Classification Section --}}
            <div id="ore-classification" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-gem"></i>
                        How ore classification works
                    </h3>
                    <p>
                        Every piece of mining in the ledger carries a category, and the category decides which of your
                        tax rates applies to it. That is decided once, when the mining is imported, and it follows the
                        same path for character mining and for moon observer data.
                    </p>

                    <div class="ore-flow">
                        <div class="ore-flow-node">
                            <strong>EVE ESI</strong>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-node">
                            <strong>SeAT</strong>
                            <span>Character mining and moon observer data, stored exactly as received</span>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-node">
                            <strong>Mining Manager imports</strong>
                            <span>The personal mining import and the observer import</span>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-row">
                            <div class="ore-flow-node ore-flow-registry">
                                <strong>TypeIdRegistry</strong>
                                <span>Knows every mining type ID, by family. Can be checked against the SDE</span>
                            </div>
                            <div class="ore-flow-node">
                                <strong>OreClassifier</strong>
                                <span>Decides what each type ID means: skip it, or which category it gets</span>
                            </div>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-branches">
                            <div class="ore-flow-node ore-flow-skip">
                                <strong><i class="fas fa-ban"></i> Skipped</strong>
                                <span>Event ore, quest ore, Mutanite and Zuthrine. They never reach the ledger</span>
                            </div>
                            <div class="ore-flow-node ore-flow-ledger">
                                <strong><i class="fas fa-book"></i> Mining ledger</strong>
                                <span>Moon ore R4 to R64, ice, gas, abyssal, triglavian or regular ore</span>
                            </div>
                            <div class="ore-flow-node ore-flow-unknown">
                                <strong><i class="fas fa-question-circle"></i> Not in the registry</strong>
                                <span>Goes into the ledger as regular ore, and the Master Test lists it</span>
                            </div>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-row">
                            <div class="ore-flow-node">
                                <strong>Ore values</strong>
                                <span>From your price provider, with reprocessing yields from the SDE</span>
                            </div>
                            <div class="ore-flow-node">
                                <strong>Your tax rates</strong>
                                <span>One rate per category. The tax selector decides which are charged</span>
                            </div>
                        </div>
                        <div class="ore-flow-arrow"><i class="fas fa-arrow-down"></i></div>
                        <div class="ore-flow-row">
                            <div class="ore-flow-node">
                                <strong>Daily summaries, then tax invoices</strong>
                            </div>
                            <div class="ore-flow-node">
                                <strong>Dashboard, analytics and reports</strong>
                            </div>
                        </div>
                    </div>

                    <h4><i class="fas fa-sitemap"></i> The three parts</h4>
                    <ul>
                        <li>
                            <strong>TypeIdRegistry</strong> is the single source of truth. It lists every type ID the
                            plugin knows, grouped by family: moon ore by rarity, ice, gas, abyssal, triglavian, regular
                            ore, the compressed forms, event and quest ore, and Mutanite. It holds data only, no rules,
                            and it is the one place to update when CCP releases new ore.
                        </li>
                        <li>
                            <strong>OreClassifier</strong> is the one place that decides what a type ID means for the
                            plugin: whether it is skipped, and which ledger category and tax category it gets. Both
                            imports, the mining event tally, daily summaries, tax calculation, the dashboard and
                            analytics all ask it, so they cannot disagree.
                        </li>
                        <li>
                            <strong>SeAT's static data (SDE)</strong> supports the registry but never decides a
                            category. It supplies type names, the reprocessing yields behind refined ore values and the
                            reprocessing calculator, and a way to check that every registry ID really exists. Moon
                            rarity tiers and tax categories are Mining Manager ideas rather than EVE ones, and CCP's
                            own groups do not line up with them.
                        </li>
                    </ul>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-tags"></i>
                        Categories and the tax rate each uses
                    </h3>
                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <thead>
                                <tr>
                                    <th style="color: #9ca3af;">Category</th>
                                    <th style="color: #9ca3af;">What it covers</th>
                                    <th style="color: #9ca3af;">Rate used</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Moon ore R4 to R64</td>
                                    <td>Moon ore, by rarity</td>
                                    <td>The moon ore rate for that rarity</td>
                                </tr>
                                <tr>
                                    <td>Ice</td>
                                    <td>Ice and compressed ice</td>
                                    <td>Ice</td>
                                </tr>
                                <tr>
                                    <td>Gas</td>
                                    <td>Harvested gas, fullerites included</td>
                                    <td>Gas</td>
                                </tr>
                                <tr>
                                    <td>Abyssal</td>
                                    <td>Bezdnacine, Rakovene and Talassonite</td>
                                    <td>Abyssal ore</td>
                                </tr>
                                <tr>
                                    <td>Triglavian</td>
                                    <td>The registry's Triglavian ore list</td>
                                    <td>Triglavian ore</td>
                                </tr>
                                <tr>
                                    <td>Regular ore</td>
                                    <td>Every other registered ore, including the Deep Space Survey and Ore Prospecting Array families</td>
                                    <td>Regular ore</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p>
                        Rates are set per tax profile under Settings, Tax profiles, which also decides which kinds
                        of ore each profile charges at all. Moon ore is decided first, so a moon rock counts as moon
                        ore whatever else it might also be.
                    </p>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-ban"></i>
                        What is left out
                    </h3>
                    <p>
                        Ore that only exists through limited-time events, quests and mission content is left out
                        entirely: Tyranite, Nephrite, Dense Moissanite, Amethystic Crystallite, Hiemal Tricarboxyl
                        Condensate, Volatile Ice and Veldspar Isotope. It is not imported, taxed, valued or charted.
                        One-off spikes would distort the figures used to judge normal activity, and on an install that
                        taxes regular ore they would end up on members' bills.
                    </p>
                    <p>
                        All six kinds of Mutanite are left out too: Amperum, Peregrinus, Conflagrati, Solis, Tenebraet
                        and Admixti (<code>77118</code>, <code>77418</code> to <code>77421</code> and <code>77524</code>).
                        Homefront Operations run permanently, so it is not event ore, but it cannot be reprocessed and
                        price sources often have no price for it. Counted, it only sat in the ledger as regular ore
                        worth nothing.
                    </p>
                    <p>
                        <strong>Zuthrine</strong> (<code>28626</code>) is left out as well. EVE gives it full flavour
                        text, a Mercoxit-family rock full of Morphite that needs deep core mining, but it has no
                        market group, so it cannot be sold, and no reprocessing output, so it cannot be refined.
                        There is no route to a value for it and there never will be. It appears to be objective ore
                        that something asks you to mine and hand in.
                    </p>
                    <p>
                        All three are skipped when mining is imported and when mining events are tallied, so nothing
                        further along ever sees them. Rows of any of these already in your ledger are left as they
                        were.
                    </p>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-question-circle"></i>
                        Types the registry does not know
                    </h3>
                    <p>
                        When CCP releases a new ore before the plugin has caught up, that mining is not skipped. It goes
                        into the ledger as regular ore, which is right for most new ore, and is taxed at your regular ore
                        rate. Skipping it would lose it for good: the imports only read recent days, so nothing goes
                        back for it once the registry is updated.
                    </p>
                    <p>
                        The Master Test on the Diagnostic page has an <strong>Unrecognised ore types</strong> check. It
                        lists any type mined in the last 30 days that the registry does not know, with its name from the
                        SDE. Anything it shows needs adding to the registry in a plugin update.
                    </p>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-history"></i>
                        Why old mining keeps its old rate
                    </h3>
                    <p>
                        Recognising more ore is an improvement, but applying it backwards is not. If a type moves from an
                        untaxed category into a taxed one, everybody who mined it would watch a historical bill grow for
                        work they finished weeks ago. So classification changes apply <strong>from the moment you upgrade
                        and no earlier</strong>. Mining already in the ledger keeps the categories and the rate it was
                        billed on, and an invoice that has gone out never changes.
                    </p>
                    <p>
                        The same principle covers mining that turns up late. Corporation observer data does not always
                        arrive before the period it belongs to has been invoiced. When it lands afterwards it is recorded
                        in full, with its real quantity and value, but marked <strong>not taxed</strong> with a note
                        saying why. If more turns up for mining that was already on the bill, only the extra is added,
                        with a note, and the value and tax the row was billed at stay as they were. The ISK is not
                        chased. Re-opening a settled invoice, or going back to somebody for
                        more on a bill they have paid, is worse than letting it go.
                    </p>
                    <p>
                        Character mining that SeAT saves late is handled differently again. The scheduled personal import
                        reads the last two days of mining, by the day it was mined, and SeAT sometimes saves a day's
                        mining a week or more after it happened. That mining is not imported at all, so days that have
                        already been invoiced and summarised never change underneath anybody.
                    </p>

                    <h4><i class="fas fa-tools"></i> The backfill command keeps to the cutover</h4>
                    <p>
                        <code>mining-manager:backfill-ore-types</code> stops at the cutover by default, so it never
                        re-classifies mining that has already been billed. <code>--dry-run</code> reports every category
                        movement it would make, and each one of those is a change of tax rate. <code>--scope=all</code>
                        ignores the cutover and would make past invoices disagree with the rows behind them.
                    </p>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-stethoscope"></i>
                        Checking it on your install
                    </h3>
                    <ul>
                        <li>
                            <strong>Master Test, Unrecognised ore types:</strong> ore mined in the last 30 days that the
                            registry does not know.
                        </li>
                        <li>
                            <strong>Master Test, Ignored ore left out:</strong> warns if event ore, quest ore, Mutanite or
                            Zuthrine still reaches the ledger.
                        </li>
                        <li>
                            <code>mining-manager:diagnose-type-ids --verify-db</code> checks every registry ID against
                            your SDE. Add <code>--category=event</code> or <code>--category=mutanite</code> to check one
                            list.
                        </li>
                    </ul>
                </div>
            </div>

            {{-- How to Pay Your Taxes (Member Guide) --}}
            <div id="how-to-pay" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-hand-holding-usd"></i>
                        {{ trans('mining-manager::help.how_to_pay_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.how_to_pay_intro') }}</p>

                    <h4><i class="fas fa-route text-primary"></i> {{ trans('mining-manager::help.pay_timeline_title') }}</h4>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.pay_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_4') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_5') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_6') }}</li>
                        <li>{{ trans('mining-manager::help.pay_step_7') }}</li>
                    </ol>

                    <h4><i class="fas fa-wallet text-success"></i> {{ trans('mining-manager::help.pay_ingame_title') }}</h4>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.pay_ingame_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.pay_ingame_step_4') }}</li>
                        <li>{{ trans('mining-manager::help.pay_ingame_step_5') }}</li>
                    </ol>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.pay_reason_warning') }}
                    </div>

                    <h4><i class="fas fa-puzzle-piece text-info"></i> {{ trans('mining-manager::help.pay_partial_title') }}</h4>
                    <p>{{ trans('mining-manager::help.pay_partial_desc') }}</p>

                    <h4><i class="fas fa-check-double text-success"></i> {{ trans('mining-manager::help.pay_verification_title') }}</h4>
                    <p>{{ trans('mining-manager::help.pay_verification_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.tip') }}:</strong> {{ trans('mining-manager::help.pay_tip') }}
                    </div>
                </div>
            </div>

            {{-- How to Collect Taxes (Director Guide) --}}
            <div id="how-to-collect" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-file-invoice-dollar"></i>
                        {{ trans('mining-manager::help.how_to_collect_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.how_to_collect_intro') }}</p>

                    <h4><i class="fas fa-cogs text-warning"></i> {{ trans('mining-manager::help.collect_setup_title') }}</h4>
                    <p>{{ trans('mining-manager::help.collect_setup_desc') }}</p>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.collect_setup_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.collect_setup_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.collect_setup_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.collect_setup_step_4') }}</li>
                    </ol>

                    <h4><i class="fas fa-route text-primary"></i> {{ trans('mining-manager::help.collect_timeline_title') }}</h4>
                    <p>{{ trans('mining-manager::help.collect_timeline_desc') }}</p>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.collect_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_4') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_5') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_6') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_7') }}</li>
                        <li>{{ trans('mining-manager::help.collect_step_8') }}</li>
                    </ol>

                    <h4><i class="fas fa-bullhorn text-danger"></i> {{ trans('mining-manager::help.collect_reminders_title') }}</h4>
                    <p>{{ trans('mining-manager::help.collect_reminders_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.collect_reminder_auto') }}</li>
                        <li>{{ trans('mining-manager::help.collect_reminder_individual') }}</li>
                        <li>{{ trans('mining-manager::help.collect_reminder_bulk') }}</li>
                    </ul>

                    <h4><i class="fas fa-search-dollar text-info"></i> {{ trans('mining-manager::help.collect_verify_title') }}</h4>
                    <p>{{ trans('mining-manager::help.collect_verify_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.collect_verify_auto') }}</li>
                        <li>{{ trans('mining-manager::help.collect_verify_manual') }}</li>
                        <li>{{ trans('mining-manager::help.collect_verify_reset') }}</li>
                    </ul>

                    <h4><i class="fas fa-stethoscope text-warning"></i> {{ trans('mining-manager::help.collect_troubleshoot_title') }}</h4>
                    <p>{{ trans('mining-manager::help.collect_troubleshoot_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.tip') }}:</strong> {{ trans('mining-manager::help.collect_tip') }}
                    </div>
                </div>
            </div>

            {{-- Webhooks & Notifications --}}
            <div id="webhooks-notifications" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-bell"></i>
                        {{ trans('mining-manager::help.webhooks_notifications_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.webhooks_notifications_intro') }}</p>

                    {{-- Architecture explanation: two decoupled systems --}}
                    <h4><i class="fas fa-sitemap text-info"></i> How Moon Arrival Notifications Work</h4>
                    <p>Mining Manager uses <strong>two decoupled systems</strong> for moon arrival notifications:</p>
                    <div class="feature-grid" style="grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));">
                        <div class="feature-item" style="border-left: 4px solid #17a2b8;">
                            <h5><i class="fas fa-satellite-dish text-info"></i> State System (ESI-driven)</h5>
                            <ul class="mb-2">
                                <li><code>update-extractions</code> runs every 2h</li>
                                <li>Pulls from ESI and updates <code>chunk_arrival_time</code>, <code>natural_decay_time</code>, <code>fractured_at</code>, status</li>
                                <li>Answers: <em>"what does EVE say is happening?"</em></li>
                            </ul>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #28a745;">
                            <h5><i class="fas fa-clock text-success"></i> Notification System (time-driven)</h5>
                            <ul class="mb-2">
                                <li><code>check-extraction-arrivals</code> runs every 1 min</li>
                                <li>Reads stored <code>chunk_arrival_time</code>, compares to <code>now()</code></li>
                                <li>Answers: <em>"has arrival time passed and we haven't notified yet?"</em></li>
                                <li>Idempotent via <code>notification_sent</code> flag</li>
                            </ul>
                        </div>
                    </div>
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-lightbulb"></i>
                        <strong>Mental model:</strong> ESI tells us <em>what</em> is happening. The clock tells us <em>when</em> to notify.
                        <br><small>Arrivals notify within ~60 seconds of actual chunk arrival, regardless of ESI refresh timing or outages. The <code>chunk_arrival_time</code> is known the moment an extraction is first imported (days or weeks before arrival); the notification watchdog just compares it to the current time.</small>
                    </div>

                    <div class="alert alert-secondary mt-2">
                        <i class="fas fa-ban text-warning"></i>
                        <strong>Cancellation handling:</strong> If a director cancels an extraction in-game before chunk arrival, EVE sends a <code>MoonminingExtractionCancelled</code> character notification. The state system picks this up on its next 2h ESI poll and marks the extraction as <code>cancelled</code>. The notification watchdog then skips it — no false "Moon Chunk Ready" alert fires at the originally scheduled arrival time. Webhooks with <strong>Moon Extraction Cancelled</strong> ticked are told, with who cancelled it and when the chunk was due. A refinery runs one pull at a time, so a pull is also marked cancelled once a newer one has been under way on the same refinery for an hour, for when no character with notification access saw the cancellation; that alert has no name on it. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span> A cancelled pull is left off All Extractions and Moon Analytics and shows as Cancelled in its moon's history.
                    </div>

                    <div class="alert alert-secondary mt-2">
                        <i class="fas fa-hammer text-info"></i>
                        <strong>Extraction Started:</strong> fires when a refinery starts an extraction, and names the pilot who started it, with the main of their account when that pilot is on SeAT. With <strong>Manager Core</strong> installed, its ESI fast-poll picks up the in-game notification in about two minutes and the name comes with it. Without Manager Core the extraction is picked up from SeAT's moon extraction data on the plugin's regular schedule, and the alert then waits for the in-game notification to reach SeAT so it can say who started it. If that notification has still not arrived six hours after the extraction started, the alert goes out without the name: a slow notification can delay the alert but never lose it. With Manager Core, the plugin's own check still runs behind fast-poll and sends an alert fast-poll could not deliver, so a Discord outage at that moment does not lose it. The <em>Detection Speed</em> setting for Extraction Started, under Settings &rarr; Notifications, chooses between the two.
                    </div>

                    <div class="alert alert-secondary mt-2">
                        <i class="fas fa-archive text-info"></i>
                        <strong>Past Extractions (Archived) table:</strong> The main Moon Extractions page shows a sortable/filterable DataTables view of all archived extraction cycles. Includes columns for Moon, Structure (station name), Chunk Arrival, Status, Value at Arrival, Actual Mined, Completion %, and Archived time. Scoped to the Moon Owner Corporation only — other corps' private moons on the same SeAT install are excluded. Use the Status filter dropdown to view only cancelled or expired/fractured cycles. Default sort: chunk arrival descending (newest first).
                    </div>

                    <div class="alert alert-secondary mt-2">
                        <i class="fas fa-redo text-info"></i>
                        <strong>When Discord refuses an alert:</strong> Moon Ready, Moon Chunk Unstable, Extraction Started, Next Extraction Planned, Schedule Mismatch, Moon Not Rescheduled, Moons Need Planning and the planner's start reminders are tried again after 5, 15 and 30 minutes, then hourly, for as long as they still apply. An alert whose webhook is switched off waits until you switch one bound to it back on. An alert type you switched off, or one no webhook is bound to, isn't kept back.
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </div>

                    <h4><i class="fas fa-plug text-info"></i> {{ trans('mining-manager::help.webhook_setup_title') }}</h4>
                    <p>{{ trans('mining-manager::help.webhook_setup_desc') }}</p>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.webhook_setup_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.webhook_setup_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.webhook_setup_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.webhook_setup_step_4') }}</li>
                    </ol>

                    <h4><i class="fas fa-layer-group text-primary"></i> {{ trans('mining-manager::help.webhook_multiple_title') }}</h4>
                    <p>{{ trans('mining-manager::help.webhook_multiple_desc') }}</p>

                    <div class="feature-grid" style="grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));">
                        <div class="feature-item" style="border-left: 4px solid #dc3545;">
                            <h5><i class="fas fa-hashtag text-danger"></i> {{ trans('mining-manager::help.webhook_example_theft') }}</h5>
                            <p>{{ trans('mining-manager::help.webhook_example_theft_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #f39c12;">
                            <h5><i class="fas fa-hashtag text-warning"></i> {{ trans('mining-manager::help.webhook_example_tax') }}</h5>
                            <p>{{ trans('mining-manager::help.webhook_example_tax_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #17a2b8;">
                            <h5><i class="fas fa-hashtag text-info"></i> {{ trans('mining-manager::help.webhook_example_officers') }}</h5>
                            <p>{{ trans('mining-manager::help.webhook_example_officers_desc') }}</p>
                        </div>
                    </div>

                    <h4><i class="fas fa-check-square text-success"></i> {{ trans('mining-manager::help.webhook_toggles_title') }}</h4>
                    <p>{{ trans('mining-manager::help.webhook_toggles_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <thead>
                                <tr>
                                    <th style="color: #9ca3af;">{{ trans('mining-manager::help.webhook_toggle_category') }}</th>
                                    <th style="color: #9ca3af;">{{ trans('mining-manager::help.webhook_toggle_events') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><i class="fas fa-user-secret text-danger"></i> {{ trans('mining-manager::help.webhook_cat_theft') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_theft_events') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-moon text-warning"></i> {{ trans('mining-manager::help.webhook_cat_moon') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_moon_events') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-shield-alt text-danger"></i> {{ trans('mining-manager::help.webhook_cat_structure_alerts') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_structure_alerts_events') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-calendar-alt text-info"></i> {{ trans('mining-manager::help.webhook_cat_events') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_events_list') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-coins text-success"></i> {{ trans('mining-manager::help.webhook_cat_tax') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_tax_events') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-chart-bar text-primary"></i> {{ trans('mining-manager::help.webhook_cat_reports') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_reports_events') }}</td>
                                </tr>
                                <tr>
                                    <td><i class="fas fa-heartbeat text-danger"></i> {{ trans('mining-manager::help.webhook_cat_health') }}</td>
                                    <td>{{ trans('mining-manager::help.webhook_cat_health_events') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4><i class="fas fa-at text-warning"></i> {{ trans('mining-manager::help.webhook_role_ping_title') }}</h4>
                    <p>{{ trans('mining-manager::help.webhook_role_ping_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.webhook_role_ping_note') }}
                    </div>
                </div>

                {{-- Custom Webhooks --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-code"></i>
                        {{ trans('mining-manager::help.custom_webhook_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.custom_webhook_desc') }}</p>
                </div>

                {{-- Per-Type Notification Settings --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-sliders-h"></i>
                        {{ trans('mining-manager::help.per_type_settings_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.per_type_settings_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.per_type_ping_role') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.per_type_ping_user') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.per_type_show_amount') }}</strong></li>
                        <li><strong>{{ trans('mining-manager::help.per_type_corporations') }}</strong></li>
                    </ul>
                </div>

                {{-- Tax Announcement Notifications --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-bullhorn"></i>
                        {{ trans('mining-manager::help.tax_announcement_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.tax_announcement_desc') }}</p>
                </div>

                {{-- EVE Mail Status --}}
                <div class="warning-box">
                    <i class="fas fa-envelope"></i>
                    <div>
                        <strong>EVE Mail:</strong> {{ trans('mining-manager::help.evemail_status') }}
                    </div>
                </div>
            </div>

            {{-- Mining Events Section --}}
            <div id="events" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-calendar-alt"></i>
                        {{ trans('mining-manager::help.mining_events_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.events_intro') }}</p>

                    <h4><i class="fas fa-globe"></i> Time display &amp; timezones</h4>
                    <p>
                        All times across Mining Manager are stored and displayed in <strong>EVE Time (UTC)</strong>
                        as the single source of truth. Every timestamp also carries a live local-time tooltip and,
                        on high-priority surfaces (calendar, active extractions, upcoming events),
                        an inline " &middot; HH:MM local" pill so you can read both at a glance without thinking.
                        Countdowns ("starts in 2h 15m") tick live every second &mdash; no need to refresh the page.
                    </p>
                    <div class="info-box">
                        <p>
                            <i class="fas fa-globe"></i>
                            <strong>Your browser timezone (right now):</strong>
                            <code id="detected-tz-name">detecting&hellip;</code>
                            &mdash; sample conversion: <code id="detected-tz-sample">&hellip;</code>
                        </p>
                        <p class="text-muted" style="font-size: 0.85em; margin-bottom: 0;">
                            If this doesn't match your physical timezone, check your operating
                            system's Date &amp; Time settings &mdash; the browser inherits its
                            timezone from there (same mechanism Discord and Google Calendar use).
                            DST changes are handled automatically.
                        </p>
                    </div>
                    <p>
                        When <strong>creating or editing</strong> an event, the date/time inputs default to EVE / UTC.
                        Flip the "Enter time in: EVE / UTC &middot; My local time" toggle to enter times in
                        your local timezone instead &mdash; we convert to EVE on submit. The live confirmation box
                        below the inputs shows both interpretations side by side so you always see what the server
                        will record. A moon event takes a first and last day instead, in EVE time.
                    </p>
                    <script>
                        (function () {
                            try {
                                var tz = Intl.DateTimeFormat().resolvedOptions().timeZone || 'unknown';
                                var nowSample = new Intl.DateTimeFormat(undefined, {
                                    year: 'numeric', month: '2-digit', day: '2-digit',
                                    hour: '2-digit', minute: '2-digit', timeZoneName: 'short'
                                }).format(new Date());
                                var elTz     = document.getElementById('detected-tz-name');
                                var elSample = document.getElementById('detected-tz-sample');
                                if (elTz)     elTz.textContent = tz;
                                if (elSample) elSample.textContent = nowSample;
                            } catch (e) {
                                // Old browser — leave placeholders.
                            }
                        })();
                    </script>

                    <h4>{{ trans('mining-manager::help.creating_events') }}</h4>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.event_create_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.event_create_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.event_create_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.event_create_step_4') }}</li>
                        <li>{{ trans('mining-manager::help.event_create_step_5') }}</li>
                    </ol>

                    <h4>{{ trans('mining-manager::help.participating_events') }}</h4>
                    <p>{{ trans('mining-manager::help.participating_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.participate_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.participate_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.participate_step_3') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.event_who_sets_up') }}</h4>
                    <ul>
                        <li>{{ trans('mining-manager::help.event_who_directors') }}</li>
                        <li>{{ trans('mining-manager::help.event_who_managers') }}</li>
                        <li>{{ trans('mining-manager::help.event_who_approval') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.event_past_title') }}</h4>
                    <ul>
                        <li>{{ trans('mining-manager::help.event_past_limit') }}</li>
                        <li>{{ trans('mining-manager::help.event_past_hold') }}</li>
                        <li>{{ trans('mining-manager::help.event_past_apply') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.event_history_title') }}</h4>
                    <ul>
                        <li>{{ trans('mining-manager::help.event_history_desc') }}</li>
                        <li>{{ trans('mining-manager::help.event_lock_desc') }}</li>
                    </ul>

                    <div class="info-box">
                        <p class="mb-0">
                            <i class="fas fa-user-check"></i>
                            {{ trans('mining-manager::help.event_review_desc') }}
                        </p>
                    </div>

                    <div class="success-box">
                        <i class="fas fa-gift"></i>
                        <strong>{{ trans('mining-manager::help.bonus_tip') }}:</strong> {{ trans('mining-manager::help.event_bonus_desc') }}
                    </div>

                    <h4><i class="fas fa-filter text-warning"></i> Event Type &rarr; Tax Modifier Scope</h4>
                    <p>The event type controls <strong>which ore categories</strong> the tax modifier applies to. This prevents accidental scope creep &mdash; a "Moon Extraction" event won't silently discount belt mining too.</p>
                    <table class="table table-dark table-bordered table-sm">
                        <thead>
                            <tr>
                                <th width="25%">Event Type</th>
                                <th>Modifier Applies To</th>
                                <th width="15%">Use For</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Mining Operation</strong></td>
                                <td><code>ore</code> &mdash; regular asteroid ore (belt mining)</td>
                                <td>Belt ops</td>
                            </tr>
                            <tr>
                                <td><strong>Moon Extraction</strong></td>
                                <td><code>moon_r4</code> to <code>moon_r64</code>: every moon ore rarity, or only the ones you tick</td>
                                <td>Moon chunk fractures</td>
                            </tr>
                            <tr>
                                <td><strong>Ice Mining</strong></td>
                                <td><code>ice</code> only</td>
                                <td>Ice belt ops</td>
                            </tr>
                            <tr>
                                <td><strong>Gas Huffing</strong></td>
                                <td><code>gas</code> only</td>
                                <td>Gas site ops</td>
                            </tr>
                            <tr class="bg-dark">
                                <td><strong class="text-warning">Special Event</strong></td>
                                <td><strong>The ore you tick</strong>, all of it unless you narrow it, as far as your tax settings tax it. If the plugin doesn't tax gas, a Special Event won't credit gas mining either.</td>
                                <td>Holidays, incentives, tax-free weekends, competitions</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-muted">
                        <i class="fas fa-lightbulb"></i>
                        <strong>Example:</strong> Setting up a "Tax-Free Friday" where everything's free? Use <strong>Special Event</strong> with <code>-100%</code> tax modifier. A moon chunk is fracturing and you want to incentivise full participation? Use <strong>Moon Extraction</strong> &mdash; miners who also do belt mining that day still pay normal tax on their belt ore.
                    </p>

                    <div class="alert alert-info">
                        <strong><i class="fas fa-bullseye"></i> How narrowly the tax modifier applies (per-row attribution):</strong>
                        <p class="mb-2 mt-2">The event modifier applies <em>only to mining that actually overlaps the event window</em> &mdash; not to the participant's entire day.</p>
                        <p class="mb-2"><strong>Example:</strong> A 2-hour gas event from 19:00 to 21:00 UTC. Miner X does 10 hours of gas mining that day &mdash; 1 hour before the event, 2 hours during, 7 hours after.</p>
                        <ul class="mb-2">
                            <li>Only the 2h during the event gets the tax discount.</li>
                            <li>The other 8h pays normal base tax.</li>
                            <li>The daily tax summary shows a blended effective rate and a line item "incl. &minus;X ISK event discount" so the organiser and miner can see what got waived.</li>
                        </ul>
                        <p class="mb-0 small text-muted">This is powered by the <code>event_mining_records</code> table, which captures the exact subset of mining that qualifies for each event. For moon events the slice is day-level (per ESI); for belt/ice/gas events the slice is time-precise.</p>
                    </div>

                    <h4 class="mt-4"><i class="fas fa-industry text-info"></i> Refineries and chunks</h4>
                    <p>
                        A moon event can be narrowed to some of your refineries: tick them on the form, which shows
                        each refinery's chunks and the days their belts can last. Only those refineries' mining
                        counts, wherever they are. A refinery has one belt at a time, so its mining on the event's
                        days is exactly that chunk's, even when other chunks arrive the same day. Leave them all
                        unticked to count every refinery in the event's location.
                    </p>
                    <p>
                        <strong>Make an Event</strong> on an extraction's page opens the form with that refinery
                        ticked and the days set from the chunk's arrival to the latest its belt can last. Only your
                        own refineries can be picked: refinery reports only exist for your structures, so for
                        somebody else's moon use its system instead.
                    </p>

                    <h4 class="mt-4"><i class="fas fa-link text-info"></i> Events mirror your Tax Settings</h4>
                    <p>Event participation tracks only ore categories the plugin is <em>currently taxing</em>: a corporation's event counts what that corporation's profile taxes, and an event open to everyone counts what any profile taxes. Each miner's discount is worked out by their own profile. There's no point running a "Gas Huffing" event if none of your profiles tax gas, because the tax modifier would have a 0% rate to modify.</p>

                    <div class="alert alert-info">
                        <strong>The Event Creation / Edit form now shows this coupling live:</strong>
                        <ul class="mb-0 mt-1">
                            <li>A <span class="badge badge-secondary">grey badge row</span> lists which ore categories you're currently taxing.</li>
                            <li>A dynamic status block reacts as you change the event type:
                                <ul>
                                    <li><span class="badge badge-success">All set</span> &mdash; every category in scope is taxed.</li>
                                    <li><span class="badge badge-warning">Partial</span> &mdash; some categories in scope are taxed; others are not (Special Event typically falls here).</li>
                                    <li><span class="badge badge-danger">Empty</span> &mdash; none of the scope categories are taxed; event will produce no participant data.</li>
                                </ul>
                            </li>
                            <li>A "Suggested event types" list ranks event types by how well they fit your current tax settings.</li>
                        </ul>
                    </div>

                    <h5>Moon-specific tax coupling</h5>
                    <p>Moon events follow each profile's moon ore choice, under Settings, Tax profiles:</p>
                    <table class="table table-dark table-sm">
                        <thead>
                            <tr><th>Moon ore choice</th><th>Moon event data pool</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Not taxed</td>
                                <td><span class="badge badge-danger">Empty</span>: the profile doesn't tax moon ore, so moon events produce nothing for it.</td>
                            </tr>
                            <tr>
                                <td>Only at your refineries</td>
                                <td>Only observer rows from the Moon Owner Corporation. Matches what the tax engine uses.</td>
                            </tr>
                            <tr>
                                <td>All moon ore</td>
                                <td>Every observer row from every corporation's moons the plugin has data for.</td>
                            </tr>
                        </tbody>
                    </table>

                    <h5 class="mt-3">Who an event is for</h5>
                    <p>The form's <strong>Whose mining counts</strong> field decides <em>which miners</em> the event counts, apart from which ore:</p>
                    <ul>
                        <li><strong>One corporation</strong>: pilots who were in it on the day they mined. A member who leaves keeps the event mining they did as a member.</li>
                        <li><strong>Members of our corporations</strong>: pilots who were in any configured corporation that day.</li>
                        <li><strong>Everyone</strong>: every miner in the plugin's data, members and non-members.</li>
                    </ul>
                    <p>Then <strong>Who gets the event's rate</strong>: everyone who mines within the rules, who the event adds by itself, or only those who sign up. On a sign-up event, anyone else's mining still shows on the event page, marked as mined without signing up, and pays the normal rate.</p>
                    <p class="text-muted small">Cross-corp moon mining is allowed: a Corp B miner mining at Corp A's moon counts for a Corp B event (because the miner is in Corp B) and for any event for everyone. Corp A's ownership of the moon doesn't block that: the filter is on who mined, not on whose moon.</p>

                    <h4 class="mt-4"><i class="fas fa-clock text-warning"></i> Time Granularity</h4>
                    <p>How precisely the plugin can attribute mining activity to an event window depends on the source table each event type reads from:</p>
                    <table class="table table-dark table-sm mb-2">
                        <thead>
                            <tr><th>Event Type</th><th>Source</th><th>Precision</th></tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><strong>Moon Extraction</strong><br><em>(and moon half of Special)</em></td>
                                <td><code>corporation_industry_mining_observer_data</code><br>→ stored in <code>mining_ledger</code></td>
                                <td><span class="badge badge-warning">Day only</span> &mdash; EVE aggregates moon drill observer data per calendar day. Fundamental ESI limitation; cannot be improved on our side.</td>
                            </tr>
                            <tr>
                                <td><strong>Mining Operation</strong><br><strong>Ice Mining</strong><br><strong>Gas Huffing</strong><br><em>(and non-moon half of Special)</em></td>
                                <td>SeAT's <code>character_minings</code> table</td>
                                <td><span class="badge badge-success">Sub-day (fetch time)</span> &mdash; uses SeAT's <code>time</code> column as a proxy for when mining happened. This reflects when SeAT <em>fetched</em> the data, not the literal EVE moment, but it's usable for events spanning several hours within a day.</td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="mb-0"><strong>Practical guidance:</strong></p>
                    <ul class="mb-2">
                        <li><strong>Moon events are set in whole EVE days</strong>, because that is how refineries report. Narrowing one to a refinery makes the days exactly that chunk's.</li>
                        <li><strong>Non-moon events</strong> benefit from SeAT's fetch-time granularity &mdash; a 4-hour gas event won't pull in gas mining from the same day that happened before or after the window (provided SeAT fetched within a reasonable cadence).</li>
                        <li>When only the people who turn up should get the rate, make it a <strong>sign-up</strong> event: an account's mining counts from when it signs up, moon mining from that day.</li>
                        <li><strong>Mining reported late still counts.</strong> A refinery reports a day's mining only after the day is over, so the last day of an event always arrives after it has ended. An event keeps gathering for four days after it ends, and each day its mining reaches has its tax worked out again at once. A day already on an issued bill keeps what it was billed.</li>
                        <li>When those four days are over, the webhooks that take <strong>Event Completed</strong> get the event's final results: what was mined, by how many pilots, the discount given and the top miners.</li>
                        <li>Cancelling or deleting an event takes its discount off every day not billed yet.</li>
                    </ul>
                </div>
            </div>

            {{-- Moon Mining Section --}}
            <div id="moon-mining" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-moon"></i>
                        {{ trans('mining-manager::help.moon_mining_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.moon_intro') }}</p>

                    <h4><i class="fas fa-box-open"></i> Metenox cargo readout
                        <span class="badge badge-info ml-1" style="font-size: 0.6em;">Director</span>
                    </h4>
                    <p>
                        The <strong>Metenox Cargo</strong> page (sidebar &rarr; Moon Extractions &rarr;
                        Metenox Cargo, or the tab on any moon page) shows what's currently sitting
                        in every Metenox Moon Drill's cargo bay owned by the
                        <strong>Moon Owner Corporation</strong> (Settings &rarr; Setup). One card per drill, ore composition
                        table with per-ore ISK valuation and percent-of-cargo bars, structure state
                        pill, and a last-polled timestamp so you know how fresh the data is.
                    </p>
                    <div class="info-box">
                        <p>
                            <i class="fas fa-info-circle"></i>
                            <strong>Data source &amp; refresh cadence.</strong> The page reads from
                            SeAT's existing <code>corporation_assets</code> table, which is
                            populated by SeAT's standard corp-assets ESI poller. ESI caches the
                            corp-assets endpoint for ~1 hour, so don't expect sub-minute freshness.
                            The "Last polled" timestamp on each card tells you the actual sample
                            time; values older than 2 hours are highlighted in yellow.
                        </p>
                        <p class="text-muted" style="font-size: 0.85em; margin-bottom: 0;">
                            No new ESI scopes required &mdash; the standard
                            <code>esi-assets.read_corporation_assets.v1</code> scope (granted to
                            SeAT by any Director-roled character on the corp) is sufficient. If a
                            corp's drills appear empty when you know they shouldn't be, the most
                            common cause is that no Director ESI token has been registered for
                            that corp.
                        </p>
                    </div>
                    <h5>Permission model</h5>
                    <ul>
                        <li><strong>Director-only.</strong> The page is gated by the
                            <code>mining-manager.director</code> permission. Members and accountants
                            cannot see it (no sidebar entry, no route access).</li>
                        <li><strong>Scoped to Moon Owner Corporation (directors).</strong> Directors
                            see only Metenoxes owned by the corp set as Moon Owner in Settings &rarr;
                            General. Same convention as the Past Extractions table. Member corps'
                            drills (if any) are intentionally hidden so the page and the
                            <code>metenox_cargo_full</code> notification cron stay aligned (both
                            scan the same set of drills, so there's no scenario where an alert fires
                            for a drill that doesn't appear on the page). If the Moon Owner Corp
                            isn't configured, the page shows a warning with a one-click link to
                            Settings.</li>
                        <li><strong>Admin bypass + corp picker.</strong> Operators with the
                            <code>mining-manager.admin</code> permission land on the same Moon Owner
                            Corp view that directors see, so the default landing scope is identical
                            regardless of role. The header dropdown lets admins switch to any other
                            corporation with a Metenox, or to the install-wide <em>All corps</em>
                            aggregate view (handy on multi-corp installs where you need to spot-
                            check drills outside the Moon Owner Corp). The
                            <code>metenox_cargo_full</code> notification scope is unchanged: alerts
                            still fire for the Moon Owner Corp only, so the picker is a read-side
                            convenience and never generates extra alert traffic.</li>
                        <li><strong>No write surface.</strong> The page is purely informational
                            &mdash; no cleanup buttons, no recalculation actions, no exports. Use
                            the in-game asset browser if you need to actually move ore.</li>
                    </ul>
                    <h5>ISK valuation</h5>
                    <p>
                        ISK values are computed at page render using the plugin's configured price
                        provider (Manager Core's pricing service when available, with Jita /
                        Fuzzwork fallback). Prices are fetched in a single batch for every ore type
                        across every visible drill, so adding more Metenoxes doesn't multiply the
                        pricing cost. If pricing is unavailable for any reason, the page renders
                        the quantity columns only and shows "pricing unavailable" in the header.
                    </p>
                    <h5>Cross-plugin contract</h5>
                    <p class="text-muted" style="font-size: 0.88em;">
                        For plugin developers: Mining Manager exposes
                        <code>mining.metenox.cargoSnapshot($structureId)</code> through Manager
                        Core's PluginBridge. Returns <code>[type_id =&gt; quantity]</code> for any
                        Metenox structure the plugin can see, or <code>null</code> for non-Metenox
                        structures. Lets Structure Manager (or future consumers) render the drill's
                        contents on its structure detail page without round-tripping through MM's
                        UI.
                    </p>

                    <h4>{{ trans('mining-manager::help.moon_tracking') }}</h4>
                    <p>{{ trans('mining-manager::help.moon_tracking_desc') }}</p>

                    <h4><i class="fas fa-calendar-alt"></i> The extraction calendar</h4>
                    <p>
                        <strong>Extraction Calendar</strong> shows three months at a time, the one you are on and
                        the two after it, each as its own grid. Prev and next move that window a month at a time and
                        <strong>Today</strong> brings it back. <strong>Week</strong> and <strong>List</strong> swap
                        in when you want a closer look at one week.
                    </p>
                    <p>
                        Every chunk carries the tier of its moon, R4 to R64, worked out from that extraction's own
                        ore rather than whatever the refinery pulled last, so an unusual chunk is labelled for what
                        it actually is. Hovering gives the full refinery name and its moon, which the cells are too
                        narrow to show. The colour is the chunk's state, as the legend above the grid says, and the
                        grid runs on EVE time (UTC) like everything else here.
                    </p>

                    <h4>{{ trans('mining-manager::help.moon_compositions') }}</h4>
                    <p>{{ trans('mining-manager::help.moon_compositions_desc') }}</p>

                    <h4 id="moon-export"><i class="fas fa-file-export"></i> Export our moons
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </h4>
                    <p>
                        <strong>Export our moons</strong>, on the Moon Compositions tab, gives every moon the Moon
                        Owner Corporation holds as an Excel file, a PDF or a CSV: region, system, planet, moon, the
                        full moon name, the structure on it, what the moon is made of, and the refined value of one
                        30 day and one 56 day extraction. Directors, admins and moon managers can export, and Allow
                        Data Export under Settings, Features switches it off with every other export.
                    </p>
                    <ul>
                        <li>
                            <strong>Rigs.</strong> Each refinery is valued twice, without a yield rig and with one,
                            and the file says whether one is fitted. The with-rig value uses the rig seen fitted
                            (Moon Drilling Efficiency on an Athanor, Proficiency on a Tatara). Where none is seen, or
                            SeAT can't see the refinery's rig slots, it assumes a Tech I rig, +2%, so the two values
                            show what fitting one would add. SeAT sees the rig slots through a Director token with
                            the corporation assets scope; without one, a Tatara's last chunk still tells.
                        </li>
                        <li>
                            <strong>Metenox drills.</strong> Tick Include Metenox drills to add them. A Metenox keeps
                            only the moon materials, reprocessed at 40%, and fits no rig, so it gets its bay value,
                            the fuel over the same 30 and 56 days and its profit after fuel. Fuel comes from
                            Structure Manager through Manager Core; without both, or with Structure Manager's
                            Economics switched off, the fuel and profit columns stay empty.
                        </li>
                        <li>
                            <strong>Moons nobody scanned</strong> are listed with the composition and values left
                            empty until the moon's survey scan is in SeAT.
                        </li>
                        <li>
                            A value is the whole chunk at today's prices. Members rarely mine a chunk out, so what the
                            corporation actually earns is usually less; the Extraction Simulator works that out moon
                            by moon.
                        </li>
                    </ul>

                    <h4><i class="fas fa-coins"></i> What a chunk is worth</h4>
                    <p>
                        A chunk's value is its ore, as the game last reported it, at the prices in your price cache.
                        It is priced while the chunk is on its way, again when it arrives, and one last time when it
                        fractures, by the laser or on its own. From then on it keeps that value: the extraction page,
                        the lists, the calendar, Moon Analytics and the archive all show what the chunk was worth
                        while it could be mined, not what its ore would fetch today. When no fracture notice turns up,
                        EVE's auto-fracture time stands in. A jackpot found afterwards still doubles the value shown.
                    </p>

                    <h4>{{ trans('mining-manager::help.extraction_notifications') }}</h4>
                    <p>{{ trans('mining-manager::help.extraction_notifications_desc') }}</p>

                    <div class="info-box">
                        <i class="fas fa-calculator"></i>
                        <strong>{{ trans('mining-manager::help.moon_value') }}:</strong> {{ trans('mining-manager::help.moon_value_desc') }}
                    </div>
                </div>

                {{-- Moon Extraction Lifecycle --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-sync-alt"></i>
                        {{ trans('mining-manager::help.moon_lifecycle') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.moon_lifecycle_intro') }}</p>

                    <div class="feature-grid">
                        <div class="feature-item" style="border-left: 4px solid #f39c12;">
                            <h5><span class="badge badge-warning">{{ trans('mining-manager::help.moon_status_extracting') }}</span></h5>
                            <p>{{ trans('mining-manager::help.moon_status_extracting_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #28a745;">
                            <h5><span class="badge badge-success">{{ trans('mining-manager::help.moon_status_ready') }}</span></h5>
                            <p>{{ trans('mining-manager::help.moon_status_ready_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #dc3545;">
                            <h5><span class="badge badge-danger">{{ trans('mining-manager::help.moon_status_unstable') }}</span></h5>
                            <p>{{ trans('mining-manager::help.moon_status_unstable_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #6c757d;">
                            <h5><span class="badge badge-secondary">{{ trans('mining-manager::help.moon_status_expired') }}</span></h5>
                            <p>{{ trans('mining-manager::help.moon_status_expired_desc') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Moon drilling rigs --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-cog"></i>
                        Moon Drilling Rigs
                    </h3>
                    <p>
                        A refinery's moon drilling rigs change how long its chunks can be mined and how much ore they
                        hold. The chunk cycle above stays the same, fracture, the mining window, then 2 hours
                        unstable; the rigs only stretch the window and add to the yield.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-sm table-dark">
                            <thead>
                                <tr><th>Refinery</th><th>Rig</th><th>What it does</th></tr>
                            </thead>
                            <tbody>
                                <tr><td>Athanor</td><td>Standup M-Set Moon Drilling Efficiency I / II</td><td>+2% / +2.4% ore in each chunk</td></tr>
                                <tr><td>Athanor</td><td>Standup M-Set Moon Drilling Stability I / II</td><td>a 72 / 96 hour mining window instead of 48, and 3h 36m / 3h 43m before the chunk fractures on its own instead of 3h</td></tr>
                                <tr><td>Tatara</td><td>Standup L-Set Moon Drilling Proficiency I / II</td><td>both of the above from one rig</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <p>
                        <strong>Which rig a chunk had comes from the chunk itself.</strong> EVE times every chunk to
                        fracture on its own after it arrives, and that time already includes the rig: 3 hours with
                        none, 3h 36m with Tech I, 3h 43m with Tech II. Mining Manager reads the rig from that time,
                        chunk by chunk, so swapping a rig never changes a chunk already pulled, and it works for any
                        refinery, another corporation's included.
                    </p>
                    <p>
                        <strong>What is fitted now</strong> comes from the refinery's rig slots in SeAT's copy of the
                        corporation assets, which needs a Director token with the corporation assets scope. Each
                        extraction keeps a record of the rigs seen while its chunk was on its way. On an Athanor that
                        record is the only way to know the yield rig, so where SeAT cannot see the fittings the
                        extraction page says the yield is unknown rather than guessing.
                    </p>
                    <p>
                        <strong>The game's own figures win.</strong> EVE reports a chunk's ore volumes when the
                        extraction starts, when the chunk arrives, and when it is fractured, by the laser or on its
                        own. Mining Manager uses the newest of these, so the extraction's value and Moon Analytics
                        follow what is really in the chunk, and the extraction page lists each report and whether the
                        figure changed. The extra a yield rig added is worked back out of those figures.
                    </p>
                    <p>
                        <strong>In the simulator</strong>, pick an Athanor or a Tatara and each rig at none, Tech I or
                        Tech II. It starts from what is fitted on our refinery at that moon; choose something else and
                        a banner says what is really fitted. Both Tech II rigs fit an Athanor together, using 300 of
                        its 400 calibration and leaving room for one more Tech I rig. Find Moons and the quality
                        ratings still value the moon on its own.
                    </p>
                    <p>
                        <strong>In Moon Analytics</strong>, a cog after a refinery's name shows the moon rigs fitted on
                        it now, and a cog beside the extraction count shows how many of the month's chunks were pulled
                        with rigs. Hover either for the detail. Each chunk is marked from its own timer and the record
                        kept with it, so fitting or pulling a rig later never changes how an older chunk is shown.
                    </p>
                    <p>
                        <code>mining-manager:diagnose-extractions</code> lists each refinery's drill and moon rigs, and
                        Diagnostics compares the rigs SeAT can see with what each refinery's latest chunk was timed with.
                    </p>
                </div>

                {{-- Cross-Plugin Threat Alerts (v2.0.0+) --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-shield-alt text-danger"></i>
                        Cross-Plugin Threat Alerts
                    </h3>
                    <p>When <strong>Manager Core</strong> and <strong>Structure Manager</strong> are both installed, Mining Manager subscribes to SM's <code>structure.alert.*</code> event family via MC's EventBus and dispatches notifications when an active extraction's refinery is at risk or destroyed. The relevant webhook toggles auto-disable when either plugin is missing — no operator action needed.</p>

                    <div class="feature-grid">
                        <div class="feature-item" style="border-left: 4px solid #f39c12;">
                            <h5><i class="fas fa-fire"></i> Extraction At Risk &mdash; Fuel Critical</h5>
                            <p>Structure Manager reports the refinery's fuel as critical, under 7 days left. Embed shows days remaining + fuel-expires timestamp. Severity-aware embed color (info/warning/critical based on SM's severity field).</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #e67e22;">
                            <h5><i class="fas fa-bolt"></i> Extraction At Risk &mdash; Shield Reinforced</h5>
                            <p>Refinery shield went down (early warning). Embed shows timer end + hostile force corp name when SM resolved one. Operators can mobilise a defense fleet before the strategic timer.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #c0392b;">
                            <h5><i class="fas fa-exclamation-triangle"></i> Extraction At Risk &mdash; Armor Reinforced</h5>
                            <p>Strategic timer started. Same data shape as Shield, different embed color tier. Final-stage warning before potential destruction.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #2c3e50;">
                            <h5><i class="fas fa-skull-crossbones"></i> Extraction Lost &mdash; Destroyed</h5>
                            <p>Refinery destroyed. Embed shows destroyed-at timestamp, outcome, chunk value lost (using <code>estimated_value_pre_arrival</code> snapshot when available), killer attribution, and killmail link if SM resolved one.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #27ae60;">
                            <h5><i class="fas fa-thumbs-up"></i> Fuel Recovered (silent state cleanup)</h5>
                            <p>SM detects an operator topped off the refinery. MM clears its <code>alert_fuel_critical_sent</code> dedup latch so a future re-critical event fires fresh. No notification dispatched on this flavor — pure state hygiene.</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>Idempotent dispatch:</strong> each extraction has 5 boolean dedup columns (<code>alert_fuel_critical_sent</code>, <code>alert_shield_reinforced_sent</code>, <code>alert_armor_reinforced_sent</code>, <code>alert_hull_reinforced_sent</code>, <code>alert_destroyed_sent</code>) latched via atomic compare-and-swap. SM polls every 10 minutes; without the latch every poll would re-fire the notification until fuel/timer cleared.
                    </div>

                    <div class="info-box">
                        <i class="fas fa-link"></i>
                        <strong>Structure Board deeplink:</strong> every embed includes a one-click "Open in Structure Manager" link to SM's Structure Board scoped to the affected refinery. Operators pivot from the Discord ping straight to SM's full structure context (timers, fuel curve, history) without searching.
                    </div>
                </div>

                {{-- Published Events (v2.0.1+) --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-broadcast-tower text-info"></i>
                        Published Events (EventBus)
                    </h3>
                    <p>From <strong>v2.0.1</strong>, Mining Manager <em>publishes</em> moon-extraction lifecycle events to Manager Core's EventBus in addition to subscribing to Structure Manager's threat alerts. Other plugins can subscribe to these events instead of polling MM's tables. <strong>SeAT Broadcast v2.0.0</strong> is the first known consumer (FC Opportunities mining category).</p>

                    <p>Events are fired exactly once per extraction per lifecycle stage by the <code>mining-manager:scan-extraction-events</code> cron command (every 5 minutes). Per-stage dedup is enforced via the <code>moon_extraction_event_log</code> table. Without Manager Core installed, the scanner is a no-op.</p>

                    <div class="feature-grid">
                        <div class="feature-item" style="border-left: 4px solid #17a2b8;">
                            <h5><code>mining.extraction_ready</code></h5>
                            <p>Chunk has fractured and its mining window opens: 48 hours, or 72 / 96 with a Moon Drilling Stability or Proficiency rig. Payload includes window_opens_at, window_closes_at, mining_window_hours, timer_rig_tier, is_jackpot, estimated_value.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #f39c12;">
                            <h5><code>mining.extraction_unstable</code></h5>
                            <p>The final 2 hours before expiry, after the mining window. Use for last-call FC reminders.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #6c757d;">
                            <h5><code>mining.extraction_expired</code></h5>
                            <p>Window closed, no more mining (past the mining window and its 2 hour tail). Consumers should drop the extraction from active views.</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-shield-alt"></i>
                        <strong>Catch-up logic:</strong> if the scanner first observes an extraction already in the unstable or expired state (Manager Core was down, cron paused, fresh install with already-active moons), earlier stages are back-filled so subscribers see a complete lifecycle picture.
                    </div>

                    <h4 class="mt-4">Bills, events, reports and jackpots</h4>
                    <p>Each of these goes out once, as it happens, and only once the change behind it is saved. Without Manager Core nothing is sent.</p>
                    <ul>
                        <li><code>mining.tax_created</code>: a bill was raised, with what held credit paid of it and what is left to pay.</li>
                        <li><code>mining.tax_paid</code>: a bill was paid in full, from the wallet, held credit or by a director, and whether it was late.</li>
                        <li><code>mining.tax_overdue</code>: a bill went past its due date with money still owed. <code>part_paid</code> says whether some of it was paid. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                        <li><code>mining.tax_written_off</code>: a director let a bill off, waived or exempted. Nothing is left to pay on it.</li>
                        <li><code>mining.tax_reopened</code>: a bill that was paid or let off is open again, with the status it had. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                        <li><code>mining.invoice_sent</code>: an invoice for a bill was raised. It goes out for every invoice, so <code>sent_at</code> says whether a webhook took it: when one did, or empty when none did. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                        <li><code>mining.event_created</code>, <code>mining.event_started</code> and <code>mining.event_completed</code>: an event was announced, started or completed. One set up without notifications is not announced here either.</li>
                        <li><code>mining.report_generated</code>: a report was made.</li>
                        <li><code>mining.jackpot_detected</code>: jackpot ore turned up in a chunk's mining, found by the import or bearing out a member's report.</li>
                        <li><code>mining.theft_detected</code>: a theft incident was opened.</li>
                        <li><code>mining.theft_resolved</code>: a theft incident closed: resolved, called a false alarm, or taken off the list once nothing was overdue.</li>
                    </ul>
                    <p><code>mining.tax_written_off</code> and <code>mining.theft_resolved</code> need a Manager Core newer than 1.0.3. An older one does not know them, so they are not sent, and nothing is logged. <code>mining.tax_reopened</code> waits the same way for a Manager Core that knows it.</p>

                    <h4 class="mt-4">Questions other plugins can ask</h4>
                    <p>Other plugins can also ask Mining Manager through Manager Core's bridge. Each answer is worked out from Mining Manager's own tables when asked, and nothing is stored or sent for it. Mining at a moon means mining at one of the corporation's refineries.</p>
                    <ul>
                        <li><code>mining.getCharacterTaxStatus</code>: a character's latest bill, or the bill for a month.</li>
                        <li><code>mining.getCharacterRecentMining</code>: a character's mining over the last days asked for.</li>
                        <li><code>mining.getCharacterMoonMining</code>: a player's mining at the corporation's moons, for all the characters passed: moons and refineries mined at, chunks mined, mining days, ISK and the last day. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                        <li><code>mining.getRefineryMiners</code>: for each refinery passed, how many characters and players mined there, a main and their alts counted once. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                        <li><code>mining.getRefineryChunkState</code>: for each refinery passed, where its chunk is (none, drilling, ready or unstable), with its arrival, fracture and end times and the share mined so far, counted the way the archive records a chunk's completion. <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                    </ul>
                </div>

                {{-- Moon Classification --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-gem"></i>
                        {{ trans('mining-manager::help.moon_classification') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.moon_classification_desc') }}</p>
                    <ul>
                        <li><span class="badge badge-r64">R64</span> {{ trans('mining-manager::help.moon_r64') }}</li>
                        <li><span class="badge badge-r32">R32</span> {{ trans('mining-manager::help.moon_r32') }}</li>
                        <li><span class="badge badge-r16">R16</span> {{ trans('mining-manager::help.moon_r16') }}</li>
                        <li><span class="badge badge-r8">R8</span> {{ trans('mining-manager::help.moon_r8') }}</li>
                        <li><span class="badge badge-r4">R4</span> {{ trans('mining-manager::help.moon_r4') }}</li>
                    </ul>

                    <h4 class="mt-4">{{ trans('mining-manager::help.moon_quality') }}</h4>
                    <p>{{ trans('mining-manager::help.moon_quality_desc') }}</p>
                    <ul>
                        <li><span class="badge" style="background: linear-gradient(135deg, #9b59b6, #8e44ad);">Exceptional</span> {{ trans('mining-manager::help.moon_quality_exceptional') }}</li>
                        <li><span class="badge badge-success">Excellent</span> {{ trans('mining-manager::help.moon_quality_excellent') }}</li>
                        <li><span class="badge badge-info">Good</span> {{ trans('mining-manager::help.moon_quality_good') }}</li>
                        <li><span class="badge badge-warning">Average</span> {{ trans('mining-manager::help.moon_quality_average') }}</li>
                        <li><span class="badge badge-secondary">Poor</span> {{ trans('mining-manager::help.moon_quality_poor') }}</li>
                    </ul>
                </div>

                {{-- Extraction Simulator and Find Moons --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-flask"></i>
                        Extraction Simulator and Find Moons
                    </h3>
                    <p>
                        The <strong>Extraction Simulator</strong> tab, in the Moon Planner section of the sidebar,
                        estimates what a scanned moon yields over an extraction of 6 to 56 days: the volume of each
                        ore, its value as ore and reprocessed at your refining efficiency, the moon's class and its
                        quality. Type part of a moon's name to pick it. It is for the people who decide which moons
                        to drill, Directors, Admins, Moon Managers and Moon Finders, and members do not see it.
                    </p>
                    <p>
                        <strong>Refined value leads.</strong> Raw moon ore barely trades, so one thin sell order
                        can put a silly price on a moon, while what the ore reprocesses into holds steady. Both
                        figures are always shown and both are named, and refined value leads, since it is also
                        what mining tax is worked out on.
                    </p>
                    <p>
                        Prices come from the price cache that the scheduled price refresh keeps, never from a live
                        lookup, so simulating costs your price provider nothing.
                    </p>
                    <p>
                        <strong>The figure tax uses.</strong> Which value leads and which one tax is worked out
                        from are separate settings, so they can disagree. When the value on screen is not the one
                        tax uses, the simulation says so and offers a button that switches to it. A missing price
                        is named only where it changes the figure on screen. A raw ore with no market price counts
                        as 0 in the ore value, which is normal: raw ore mostly trades compressed or refined, and
                        the refined value is unaffected. A refined material with no price leaves the refined value
                        short by that much, and is named when refined value is on screen.
                    </p>
                    <p>
                        <strong>Corporation income, for Directors and admins.</strong> Under each simulation a card
                        sets a refinery against a Metenox Moon Drill on the same moon over the same days. A
                        refinery earns the tax members pay on what they mine, at the members' rates, with the tax
                        selector, Moon Owner Corporation and value that the invoices use. A Metenox keeps
                        everything it drills: the same extraction rate, reprocessed on the spot at 40%, and only
                        the moon materials, since the minerals in moon ore never reach its bay and no rig fits one.
                        Tax exemptions and minimum tax amounts depend on who mines, so they are left out.
                    </p>
                    <p>
                        Only part of a chunk is ever mined, so a slider sets the share. It starts at the whole
                        chunk, and beside it the card gives the average share mined of the moon's last six archived
                        chunks, or the corporation's last twenty when the moon has none, to move it to. The card
                        names the share at which the refinery comes out ahead. Fuel comes from Structure Manager through Manager Core, at
                        its Fuel Economics prices: the Moon Drill burns 5 fuel blocks an hour, the Metenox 5 blocks
                        and 200 Magmatic Gas. Without them, or with Structure Manager's Economics switched off, both
                        sides are shown before fuel. Moon Managers and Moon Finders do not see the card.
                    </p>

                    <h4><i class="fas fa-search-location"></i> Find Moons</h4>
                    <p>
                        Searches every scanned moon at once. Filter by region, constellation and system, security
                        band, class, moon ore share, ores a moon must contain, composition rules such as
                        <em>R16 at least 20%</em>, value over a chosen number of days (<code>1.5b</code> and
                        <code>800m</code> work) and quality. Region, constellation and system can be picked in any
                        order, and picking a system fills in the other two. Results are sorted by value, and
                        clicking a column heading sorts by that column instead. <strong>Simulate</strong>
                        on a row opens that moon in the simulator, and <strong>Export CSV</strong> downloads every
                        match while Allow Data Export is on.
                    </p>
                    <p>
                        <strong>Moons somebody else holds.</strong> ESI only reports your own structures, so the
                        plugin cannot know which moons are already taken. Mark one with the <i class="fas fa-flag"></i>
                        button on its row or in the simulator, naming the corporation or alliance if you know it,
                        and it carries a <strong>Claimed</strong> badge from then on, with who reported it and when
                        in the tooltip. <strong>Claimed moons</strong> in the filters shows only those or hides
                        them. When a moon turns out to be free, <strong>Moon is free</strong> clears it, and the
                        old report is kept rather than deleted. Marking and clearing need Find Moons; every member
                        sees the badge.
                    </p>
                    <p>
                        A claim also clears itself. If you buy the structure or anchor your own, the moon reads as
                        <strong>Ours</strong> straight away, and the report is closed on the next extraction
                        update with the reason recorded, so nobody has to remember to tidy it up.
                    </p>
                    <p>
                        <strong>The watchlist.</strong> A moon worth having that you cannot have today, because
                        somebody else is on it or you have no refinery spare, can be starred with a note saying
                        why. The list is shared, so anyone searching sees it, <strong>Watchlist</strong> in the
                        filters shows only those moons or hides them, and a moon drops off the list by itself once
                        one of your refineries drills it. <strong>Moon name</strong> finds a single moon: type any
                        part of its name.
                    </p>
                    <p>
                        A moon one of your refineries still sits on is marked <strong>Ours</strong>, with the
                        refinery and the corporation holding it named in the tooltip, and <strong>Our
                        refineries</strong> can show only those moons or hide them while you look for new ground.
                        The link comes from extractions and planned pulls, which name both the moon and the
                        refinery, so a refinery that has been unanchored leaves its moon free again. Metenox drills
                        are not covered: ESI never says which moon a drill sits on.
                    </p>
                    <p>
                        When a moon is simulated, Find Moons users also see up to three better scanned moons of the
                        same class nearby: in the constellation or region they searched, or else in the moon's own
                        constellation, then its region.
                    </p>

                    <div class="info-box">
                        <i class="fas fa-key"></i>
                        <strong>Who can use the simulator and Find Moons:</strong> directors, admins, moon managers
                        and anyone given the <code>mining-manager.moon_finder</code> permission. Find Moons can list
                        every valuable moon in a region at once, which is why neither is open to every member. A
                        Moon Finder has no planner, so Moon Planner in the sidebar opens straight onto the simulator
                        for them.
                    </div>
                </div>

                {{-- Jackpot Detection --}}
                <div class="help-card">
                    <h3>
                        <i class="fas fa-star" style="color: #ffd700;"></i>
                        {{ trans('mining-manager::help.jackpot_title') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.jackpot_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.jackpot_auto_title') }}</h4>
                    <p>{{ trans('mining-manager::help.jackpot_auto_desc') }}</p>

                    <h4>{{ trans('mining-manager::help.jackpot_manual_title') }}</h4>
                    <p>{{ trans('mining-manager::help.jackpot_manual_desc') }}</p>

                    <h4>{{ trans('mining-manager::help.jackpot_verification_title') }}</h4>
                    <p>{{ trans('mining-manager::help.jackpot_verification_desc') }}</p>

                    <div class="feature-grid">
                        <div class="feature-item" style="border-left: 4px solid #28a745;">
                            <h5><span class="badge badge-success"><i class="fas fa-check-circle"></i> {{ trans('mining-manager::help.jackpot_status_verified') }}</span></h5>
                            <p>{{ trans('mining-manager::help.jackpot_status_verified_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #6c757d;">
                            <h5><span class="badge badge-secondary"><i class="fas fa-hourglass-half"></i> {{ trans('mining-manager::help.jackpot_status_awaiting') }}</span></h5>
                            <p>{{ trans('mining-manager::help.jackpot_status_awaiting_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #dc3545;">
                            <h5><span class="badge badge-danger"><i class="fas fa-times-circle"></i> {{ trans('mining-manager::help.jackpot_status_unverified') }}</span></h5>
                            <p>{{ trans('mining-manager::help.jackpot_status_unverified_desc') }}</p>
                        </div>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.jackpot_note_title') }}:</strong> {{ trans('mining-manager::help.jackpot_note_desc') }}
                    </div>
                </div>
            </div>

            {{-- Moon Planner Section --}}
            <div id="moon-planner" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-calendar-check"></i>
                        Moon Planner
                    </h3>
                    <p>
                        A calendar for deciding <em>when</em> each refinery should pull, so arrivals are spread out
                        instead of landing on top of each other. Chunks that aren't mined promptly are wasted, so for
                        a smaller crew the spacing matters as much as the schedule itself.
                    </p>
                    <p>
                        The Moon Planner section also holds the <strong>Extraction Simulator</strong>, for deciding
                        <em>which</em> moons to drill and with what rigs. See
                        <a href="#moon-mining" data-section-link="moon-mining">Extraction Simulator and Find Moons</a>.
                    </p>

                    <p>
                        Each pull on the calendar carries the tier of its moon, R4 to R64, the same badge the
                        Blueprints grid and the refinery cards use, and hovering one gives the full refinery name
                        and its moon. Today is picked out in amber.
                    </p>

                    <p>
                        <strong>Only refineries with a moon drill count.</strong> An Athanor or Tatara with no Moon
                        Drilling service fitted is a reprocessing or reaction station, so it is left out of the
                        refinery list, Auto-fill, the blueprint picker, the reminders and the counts. A drill that is
                        offline, out of fuel for example, is still fitted, and its refinery stays.
                        <code>mining-manager:diagnose-extractions</code> shows which of your refineries have one.
                    </p>

                    <p>
                        <strong>Nothing is taken away while the structure is still there.</strong> Planned pulls and
                        blueprint slots only go once a refinery has left your corporation: unanchored, destroyed or
                        handed over. Until then the planner and the Blueprints grid put a <strong>!</strong> on it.
                        Hover it for the reason:
                    </p>
                    <ul>
                        <li>
                            <strong>Yellow, Unanchoring in progress.</strong> The unanchor timer is running. Cancel it
                            and the mark goes after the next structure sync.
                        </li>
                        <li>
                            <strong>Yellow, No moon drill fitted.</strong> The drill has been unfitted. Its pulls and
                            slots stay in case it goes back on, but nothing new is planned on it.
                        </li>
                        <li>
                            <strong>Red, Structure gone, not cleared yet.</strong> It has left your corporation. Its
                            pulls come off once that is certain, as described under Blueprints below.
                        </li>
                    </ul>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>The planner does not control your structures.</strong>
                        SeAT can only read the extractions a director fires in-game. The planner is a coordination
                        tool: it records what's already scheduled, and lets you plan what <em>should</em> happen next.
                        Firing the drill is still done in EVE.
                    </div>

                    <h4><i class="fas fa-key"></i> Who can use it</h4>
                    <p>
                        The <strong>Moon Planner</strong> page appears in the sidebar for anyone with the
                        <code>mining-manager.moon_manager</code> permission. Directors and admins have access as well.
                        Grant <code>moon_manager</code> on its own when you want someone scheduling moon pulls without
                        giving them full director rights.
                    </p>
                    <p>
                        Moon managers can also open <strong>Moon Analytics</strong> (Analytics in the sidebar), which
                        shows how each moon and ore has been mined, by month or by extraction. The rest of Analytics
                        stays with directors. The <strong>Extraction Simulator</strong>, with Find Moons, sits in the
                        same section as the planner.
                    </p>

                    <h4><i class="fas fa-clock"></i> Everything is EVE time</h4>
                    <p>
                        The calendar runs on <strong>EVE time (UTC)</strong> &mdash; the same clock the in-game
                        structure scheduler uses &mdash; so what you plan matches what you type into the drill. When
                        you add or edit a pull you enter EVE time and the form shows what that is in your own
                        timezone underneath, as a sanity check.
                    </p>

                    <h4><i class="fas fa-magic"></i> Auto-fill from history</h4>
                    <p>
                        Rather than placing everything by hand, <strong>Auto-fill from History</strong> works out each
                        refinery's natural rhythm from its past arrivals and lays the upcoming pulls onto the
                        calendar. A refinery needs at least two recorded arrivals for this; with three or more the
                        median interval is used so one unusual cycle doesn't skew it. Refineries without enough
                        history of their own borrow the typical cadence of your other moons and are marked as
                        estimates. It never places a pull closer than the refinery spacing (7 days by default) to
                        another pull on the same refinery, real or planned.
                    </p>
                    <p>
                        If a refinery is missing history, run
                        <code>mining-manager:backfill-extraction-history</code> &mdash; it reconstructs past cycles
                        from your in-game notifications.
                    </p>

                    <h4><i class="fas fa-drafting-compass"></i> Blueprints</h4>
                    <p>
                        Auto-fill guesses from history. A <strong>blueprint</strong> is the other way round: you say
                        what the rotation should be, and the planner lays it down. It is a pattern of pulls over one
                        to eight weeks &mdash; which refinery, which weekday, what EVE time &mdash; on the
                        <strong>Blueprints</strong> tab next to the planner.
                    </p>
                    <p>
                        Build it on the grid: a row per week, a column per weekday, and a <code>+</code> in any cell
                        to drop a refinery and a time into it. Save it, then apply it, either from this tab or with
                        <strong>Plan from Blueprint</strong> on the planner itself: pick the blueprint, the date to
                        start from and how many cycles to write, and you get the full list before anything is saved. Each line says whether it will be planned, skipped and why (before your
                        start date, already in the past, or that refinery is already planned within half an hour),
                        or planned but landing inside the minimum gap of another moon, or closer than the refinery
                        spacing to another pull on the same refinery.
                    </p>
                    <p>
                        <strong>Make this blueprint the plan for these weeks</strong> is the tick box on that
                        dialog. Left alone, a day that already has a pull on it is skipped and kept. Ticked, the
                        blueprint takes the weeks over: everything else planned in them is removed first,
                        including the days the pattern does not use at all. Swapping a Monday to Friday rotation
                        for a Monday, Wednesday, Friday one takes the Tuesday and Thursday pulls with it, instead
                        of leaving both patterns on the calendar at once. You get the full list of what would go,
                        and where each one came from, before you confirm. A pull that is already running, one
                        already matched to an extraction, and anything outside the weeks you are applying are
                        never touched.
                    </p>
                    <p>
                        The pattern keeps its weekdays. Starting a blueprint on a Friday runs whatever is left of
                        that week first, then carries on from the Monday, so a moon you put on Monday stays on
                        Monday.
                    </p>
                    <p>
                        <strong>A refinery belongs to a blueprint once.</strong> The picker only offers the ones
                        the pattern does not already use, and the count above the grid says how many are placed
                        and how many are still to go, so nothing gets scheduled twice or quietly left out. Each
                        one is labelled with its moon's tier, R4 to R64, so the rich moons are easy to spot.
                        Click any pull in the grid to change its refinery or time, or to remove it.
                    </p>
                    <p>
                        <strong>A refinery that is unanchored, destroyed or handed to someone else</strong> is flagged
                        in red wherever it appears, and applying never plans a pull on it. The pulls planned on it
                        come off the calendar by themselves, whether a blueprint wrote them or somebody planned them
                        by hand, but only once it has been missing on three sightings at least twelve hours apart. A
                        structure can vanish from SeAT for an afternoon when ESI or the server has a bad day, and
                        being seen again in between starts the count over. Each refinery that goes sends its own
                        <strong>Refinery Gone</strong> notification, saying which blueprints still hold it, how many
                        pulls went, and why, if the game reported it.
                    </p>
                    <p>
                        A refinery that is still there keeps its slots and its pulls. With its drill unfitted it is
                        marked in yellow and applying skips it until the drill is back. Being unanchored, it is
                        marked in yellow and planned as usual, since the unanchor can still be cancelled.
                    </p>
                    <p>
                        The blueprint slots themselves stay until you press the button that clears them out of every
                        blueprint. That part is deliberately yours: a pattern is cheap to keep and annoying to
                        rebuild.
                    </p>

                    <div class="info-box">
                        <i class="fas fa-shield-alt"></i>
                        <strong>A blueprint never touches what has already happened.</strong>
                        Editing one offers to carry the change to the pulls it already wrote: slots that moved move,
                        slots you removed are taken off the calendar, slots you added appear in every cycle still
                        ahead. Pulls in the past, and pulls already matched to a real extraction, stay exactly as
                        they are. The same goes for moving or deleting a single pull: the planner asks whether to
                        carry it to that moon's later pulls in the rotation, and carrying a move shifts them by the
                        same amount so the spacing survives.
                    </div>

                    <h4>
                        <i class="fas fa-globe"></i> Value by timezone
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </h4>
                    <p>
                        Your timezones are windows of EVE time, set at Settings &rarr; Features under
                        <strong>Moon value by timezone</strong>: EUTZ 14:00 to 22:00, USTZ 22:00 to 06:00 and AUTZ
                        06:00 to 14:00 to start with. Rename them, move them or add your own, up to eight, as long
                        as no two overlap. A pull counts in the timezone its chunk <em>arrives</em> in, since that
                        is when someone has to be online to fire it. Hours no window covers show as
                        <strong>Outside windows</strong>, so nothing goes missing. Switch it off and the figures
                        stay, in one column instead of one per timezone.
                    </p>
                    <p>
                        The <strong>Value by timezone</strong> card under the calendar adds up every pull in the
                        three months on screen, planned, running or arrived: per timezone, per week with a chart,
                        and per day, where clicking a day lists its pulls. Below them are the ore those pulls hold
                        and the materials it refines into.
                    </p>
                    <ul>
                        <li>
                            <strong>A planned pull</strong> is valued from its moon scan for the time it gets to run:
                            from when its drill is free, which is when the refinery's previous chunk arrives or now,
                            to its arrival. A fitted yield rig counts. A moon nobody has scanned is valued from its
                            refinery's last real chunk, that chunk's ores at the rate it really grew.
                        </li>
                        <li>
                            <strong>A running or arrived pull</strong> carries its own chunk's value, the jackpot
                            included once it is known.
                        </li>
                        <li>
                            An extraction runs 6 to 56 days, so a pull more than 56 days after the one before is
                            valued at 56 and marked, with the drill idle for the rest. A moon with neither a scan
                            nor a real chunk is counted but not valued, and the card names it.
                        </li>
                    </ul>
                    <p>
                        The <strong>Blueprints</strong> tab has a <strong>Projection</strong> card for the pattern
                        on screen, saved or not. Pick the start week and two to six cycles, and every change you
                        make to the grid works it out again: each cycle, each weekday of the last cycle and each
                        week per timezone, the ore and materials per cycle, every pull, and any left out and why.
                        Cycle 1 starts from when each moon last arrived, so it often comes out smaller. From cycle 2
                        every pull runs the length of the blueprint, which is what the pattern settles into.
                        Applying a blueprint shows what at least two of its cycles are worth before you confirm.
                    </p>
                    <p>
                        A longer blueprint doesn't bring in more per week. A drill grows its chunk at the same
                        rate however long it runs, so a longer pattern means bigger chunks, less often. What it
                        changes is when they land, and in which timezone.
                    </p>
                    <p>
                        What the chunks really brought in, per timezone, is under <strong>By Timezone</strong> on
                        Moon Analytics. See <a href="#analytics" data-section-link="analytics">Analytics</a>.
                    </p>

                    <h4><i class="fas fa-arrows-alt-h"></i> Moving pulls, and the gap warning</h4>
                    <p>
                        Move a pull to a different day and it stays there &mdash; later projections follow the new
                        day rather than snapping back to the old one. That's how you shift a moon that has always
                        landed on a Monday onto a Tuesday.
                    </p>
                    <p>
                        If a pull lands within the <strong>minimum gap</strong> of another moon's arrival (24 hours by
                        default, configurable at Settings &rarr; Moon Planner) you'll get a confirmation listing the
                        moons it clashes with and how far apart they are. You can still go ahead &mdash; it's a
                        warning, not a block &mdash; but nothing gets saved past the gap without you agreeing to it.
                    </p>
                    <p>
                        Pulls on the <strong>same refinery</strong> get their own check. An extraction takes at least
                        6 days, and the next one can only be started once the chunk is in, so two pulls on one
                        refinery closer together than the <strong>refinery spacing</strong> (7 days by default,
                        arrival to arrival, at Settings &rarr; Moon Planner) are unlikely to both happen as planned.
                        The same confirmation lists them, the blueprint preview marks them, and the planner shows a
                        <strong>Pulls too close together</strong> banner, with a yellow <strong>!</strong> on each
                        planned pull involved, however it got onto the calendar. Exactly the spacing apart is fine:
                        at 7 days, a pull on the 1st at 17:00 leaves the 8th at 17:00 clear. Like the gap, it is a
                        warning, not a block.
                    </p>

                    <h4><i class="fas fa-lock"></i> Locked entries</h4>
                    <p>
                        Extractions that are live, finished, or archived are shown with a padlock and can't be edited.
                        They were set in EVE, so the planner only records them. Clicking one explains why it's locked.
                    </p>

                    <h4><i class="fas fa-exclamation-triangle"></i> Moons scheduled off-plan</h4>
                    <p>
                        When a plan and the real extraction for the same refinery are within 30 minutes of each other
                        they're treated as the same pull, so it appears once. If they're further apart than that but
                        still in the same cycle, the drill was fired on a different timer than planned: the real pull
                        is highlighted, it's listed in a <em>Scheduling mismatches</em> banner at the top of the page,
                        and a <strong>Moon Scheduled Off-Plan</strong> notification fires once.
                    </p>
                    <p>
                        Each mismatch on the banner has two buttons. <strong>Realign</strong> moves the plan to the time
                        the drill was actually set for in-game. <strong>Ignore</strong> keeps the plan's time and records
                        that the pull went ahead off-plan. Both clear the warning, both ask for a reason, and both are
                        saved to the planner history with your name. Neither moves later planned pulls for that
                        refinery, and the in-game extraction isn't touched.
                    </p>
                    <p>
                        A pull cancelled in game and started again at another time goes back to planned, and the
                        banner lists it against the pull started in its place, ready for Realign or Ignore. The
                        notification already sent for it doesn't go out again, and a final pull stays final.
                    </p>
                    <p>
                        A planner page left open since before you last signed in, or past your session, can't save
                        any more. It says the page has expired: reload it and try again.
                    </p>

                    <h4>
                        <i class="fas fa-times-circle"></i> Missed pulls
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </h4>
                    <p>
                        An extraction runs at least 6 days, so a planned pull has to be started in game at least 6 days
                        before it is due. Once that moment has passed with nothing started, the pull can no longer
                        arrive on plan. From then on Moon Not Rescheduled, Next Extraction Planned and Resend Next-Pull
                        Notices skip it and name the refinery's next pull that can still happen, and the
                        <code>Not planned</code> badge stops counting it.
                    </p>
                    <p>
                        Four hours after that moment, the time an extraction set just before it can take to reach
                        SeAT, the pull is marked <strong>missed</strong>:
                    </p>
                    <ul>
                        <li>
                            It stays on the calendar, red and struck through, so the gap it leaves is still visible.
                            Clicking it says when it had to be started by. It can't be moved: plan a new pull instead.
                        </li>
                        <li>
                            While its arrival is still ahead, a <em>Missed pulls</em> note at the top of the planner
                            lists it with the refinery's next planned pull and when to start that one by, or says
                            nothing else is planned. A drill already running in game on another timer is named
                            there, with when its chunk is due.
                        </li>
                        <li>
                            <strong>Next Extraction Planned</strong> says so once, to the same webhooks, as
                            <strong>Planned Pull Missed</strong>: the pull missed, when it had to be started by, and the
                            next planned pull with the time to start it by, or that it is already running in game.
                            A drill set on another timer is named with its chunk time. With nothing else planned it
                            gives the earliest a chunk could arrive if one were started now.
                        </li>
                        <li>The planner history records it, with nobody named.</li>
                    </ul>
                    <p>
                        If the pull turns up in game after all, it is matched as usual. One set late for about the same
                        time went ahead off-plan, and the banner above takes it with Realign and Ignore. Pulls already
                        past their arrival when you update are left as they were.
                    </p>

                    <h4><i class="fas fa-bell"></i> Planner reminders</h4>
                    <p>Three notifications cover what nobody has done yet. Each is off until you tick it on a webhook.</p>
                    <ul>
                        <li>
                            <strong>Moon Extraction Cancelled</strong> says when somebody stops an extraction in game
                            before its chunk arrives, with who did it and when the chunk was due.
                        </li>
                        <li>
                            <strong>Moon Not Rescheduled</strong> goes out when a chunk arrived a while ago and no new
                            extraction has been started on that refinery since: 48 hours by default, then again every 48
                            hours until one starts. It waits while the drill is offline, since there is nothing you
                            could start, and while the next planned pull is more than 56 days ahead (see below).
                        </li>
                        <li>
                            <strong>Moons Need Planning</strong> is one message listing every refinery with fewer pulls
                            planned ahead than you ask for, counted like the <code>Not planned</code> badge below, with
                            the total at the end. A long list stops at 25 and counts the rest, so it always arrives.
                            A refinery whose drill is offline stays on the list, marked <code>drill offline</code>:
                            the drill is still fitted, and pulls can be planned for when the fuel is back.
                        </li>
                    </ul>
                    <p>
                        <strong>Which refineries they leave out.</strong> Moon Not Rescheduled and Moons Need Planning
                        only speak about refineries that can pull a chunk. Every refinery is checked again before each
                        message, and one is left out when:
                    </p>
                    <ul>
                        <li>
                            <strong>It has no moon drill.</strong> An Athanor or Tatara with no Moon Drilling service is
                            a reprocessing or reaction station. Unfitting the drill to give a refinery another job takes
                            it out of both reminders at the next structure sync. Pulls already planned on it stay,
                            marked in yellow.
                        </li>
                        <li>
                            <strong>It is no longer yours.</strong> Unanchored, destroyed or handed to another
                            corporation, it drops out of your corporation's structures when SeAT next syncs them.
                        </li>
                        <li>
                            <strong>The game has reported it destroyed.</strong> The Structure Destroyed notification
                            counts straight away, even before SeAT's structure list has caught up.
                        </li>
                        <li>
                            <strong>It is unanchoring with no extraction running.</strong> Unanchoring takes seven
                            days, too short for a new pull to arrive and be mined before the structure goes, so there
                            is nothing to plan. A refinery that is still extracting while it unanchors is treated as
                            usual until that extraction ends. Cancel the unanchor and the reminders pick it up again
                            after the next structure sync.
                        </li>
                    </ul>
                    <p>
                        Leaving a refinery out never resets its reminders. If it drops out of SeAT for a sync, or its
                        drill comes back online, or an unanchor is cancelled, Moon Not Rescheduled carries on with the
                        next reminder instead of starting again at the first, so a bad day for ESI cannot turn into a
                        repeat. The count is only forgotten when an extraction starts, or once the refinery is
                        certainly gone: confirmed by the Refinery Gone check, or reported destroyed.
                    </p>
                    <p>
                        The hours, the repeat, how many pulls to plan ahead and how often the list goes are all under
                        <strong>Settings, Moon Planner</strong>.
                    </p>

                    <h4><i class="fas fa-hourglass-start"></i> Pulls planned more than 56 days ahead</h4>
                    <p>
                        The planner takes a pull any distance ahead. An extraction runs at most 56 days, though, so a
                        pull planned further ahead than that cannot be set up in game yet. When the chunk before it
                        arrives, <strong>Next Extraction Planned</strong> says so and gives the time the pull can be
                        started from, 56 days before it is due, then posts again at that time as
                        <strong>Next Pull Can Be Started</strong>. Starting it then gives the longest extraction that
                        still arrives on plan, and so the biggest chunk.
                    </p>
                    <p>
                        Moon Not Rescheduled waits for the same moment and counts its hours from there rather than from
                        the arrival, so nobody is reminded about a pull that cannot be started yet. The second message
                        also waits while the drill is offline or the refinery is unanchoring, and is dropped if the pull
                        could no longer arrive on time. A pull that was within reach all along gets no second message.
                    </p>

                    <h4><i class="fas fa-paper-plane"></i> Sending the next-pull notices again</h4>
                    <p>
                        <strong>Resend Next-Pull Notices</strong> on the planner sends Next Extraction Planned again for
                        every refinery whose chunk has arrived and whose next extraction has not been started in game,
                        one message each, to the webhooks that take it. Useful after ticking the notice on a new
                        webhook, or to remind the channel what is waiting. It lists the refineries first, with each one's
                        next pull, and nothing goes until you press Send.
                    </p>
                    <ul>
                        <li>
                            A pull planned more than 56 days ahead says from when it can be started, the same as the
                            message sent when the chunk arrived. Where nothing is planned, the message gives the
                            planner's projection from the refinery's history and says it is one.
                        </li>
                        <li>
                            Refineries it has nothing to send for are listed with the reason and left out: moon drill
                            offline, reported destroyed, being unanchored with nothing running, past its final pull, or
                            nothing planned and no history to project from.
                        </li>
                        <li>
                            It changes nothing else. A far pull still gets its Next Pull Can Be Started message when the
                            time comes, and Moon Not Rescheduled keeps its own count.
                        </li>
                    </ul>

                    <h4><i class="fas fa-flag-checkered"></i> A refinery's final pull</h4>
                    <p>
                        When a refinery is going to be relocated or unanchored, click its last pull on the planner, or
                        the extraction already set in game, and choose <strong>Mark as final pull</strong>. Pulls
                        planned after it are listed first and only removed once you confirm. The final pull shows in
                        orange with a flag, and the refinery's card says when it is.
                    </p>
                    <ul>
                        <li>
                            Nothing can be planned after it, by hand, by auto-fill or by a blueprint. Pulls before it
                            can still be added and moved, one at a time.
                        </li>
                        <li>Moons Need Planning and Moon Not Rescheduled leave the refinery out.</li>
                        <li>
                            When its last chunk arrives, <strong>Next Extraction Planned</strong> says that was the last
                            pull and nothing is planned after it, instead of announcing a next one.
                        </li>
                        <li>
                            If somebody starts an extraction there anyway, the same webhooks are told, and the card is
                            marked until the refinery is resumed.
                        </li>
                        <li>
                            A final pull nobody starts in time is marked missed like any other, and then no longer ends
                            the refinery's plan: its reminders start again. Mark another pull final if the refinery is
                            still winding down.
                        </li>
                        <li>Arrival, fracture, jackpot, unstable and the other chunk alerts go out as usual.</li>
                    </ul>
                    <p>
                        Only the planner shows any of this. The extraction pages and calendar look as they always do,
                        since where a refinery goes next is not for every member to read. A blueprint holding the
                        refinery is marked, and cannot be applied until you resume the refinery or take it out of the
                        blueprint. If the plans change, <strong>Resume normal operations</strong> on the refinery's
                        card clears the mark after asking, and planning and reminders carry on. Pulls removed when it
                        was marked are not brought back.
                    </p>

                    <h4><i class="fas fa-industry"></i> The refinery panel</h4>
                    <p>
                        Down the right-hand side, each refinery shows its cadence, last arrival and next projected
                        pull, plus two badges:
                    </p>
                    <ul>
                        <li>
                            A <strong>coverage badge</strong> &mdash; <code>Planned 2&times;</code> when upcoming pulls
                            are booked, or an amber <code>Not planned</code> when none are. That's your "did I skip a
                            moon?" check, counted across the whole horizon rather than just the visible months, and
                            uncovered refineries sort to the top.
                        </li>
                        <li>
                            An <strong>ore tier badge</strong> (R4 through R64) taken from the moon's most recent
                            composition, so you can see at a glance which refineries are sitting on the valuable
                            moons.
                        </li>
                    </ul>

                    <h4><i class="fas fa-history"></i> Change history</h4>
                    <p>
                        The <strong>History</strong> button lists who created, moved or removed each planned pull and
                        what the times were before and after. Auto-fill runs are recorded as a single entry.
                    </p>

                    <div class="info-box">
                        <i class="fas fa-lightbulb"></i>
                        <strong>Getting started:</strong> open the Moon Planner, press
                        <strong>Auto-fill from History</strong>, then adjust anything that looks wrong. Refineries
                        flagged <code>Not planned</code> or "not enough history" are the ones needing a manual slot.
                    </div>
                </div>
            </div>

            {{-- Find Moons Section --}}
            <div id="find-moons" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-search-location"></i>
                        Find Moons
                    </h3>
                    <p>
                        Find Moons sits at the top of the <strong>Extraction Simulator</strong> and searches every moon
                        SeAT has a scan for, rather than making you look them up one at a time. It answers questions
                        like "which R32 moons in this region are worth anchoring on", "is there anything better than
                        this moon nearby", and "which moons did we already decide were taken".
                    </p>

                    <div class="info-box">
                        <i class="fas fa-key"></i>
                        <strong>Who can use it:</strong> Directors, Moon Managers, and anyone with the standalone
                        <code>mining-manager.moon_finder</code> permission. Listing every valuable moon in a region at
                        once is stronger intel than a single lookup, so it is gated separately. Members keep the
                        simulator underneath it.
                    </div>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-map-marked-alt"></i>
                        Where to look
                    </h3>
                    <ul>
                        <li>
                            <strong>Moon name.</strong> Any part of a moon's name finds it on its own, so
                            <code>9OLQ-6 V - Moon 15</code> or just <code>9OLQ-6</code> both work. Use this when you
                            already know the moon and want its class, value and quality.
                        </li>
                        <li>
                            <strong>Region, Constellation and System.</strong> Pick them in any order. Choosing a
                            system fills in the constellation and region for you, so you never have to drill down from
                            the top if you already know where you are going. Each box searches as you type.
                        </li>
                        <li>
                            <strong>Security.</strong> High, low or null security. Worth pairing with class, since the
                            rarest ores only occur in the lower bands.
                        </li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-eraser"></i>
                        <strong>Clearing a place filter:</strong> each box has a small red cross on the right once
                        something is chosen. Use that rather than deleting the text, which leaves the choice behind.
                    </div>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-gem"></i>
                        What the moon has to contain
                    </h3>
                    <ul>
                        <li>
                            <strong>Class</strong> is a moon's rarest ore, not its average. A moon holding a sliver of
                            R64 alongside three common ores is an R64 moon. It is the quickest way to cut a region down
                            to the moons worth reading.
                        </li>
                        <li>
                            <strong>Moon ore share</strong> is how much of the chunk is moon ore rather than regular
                            asteroid ore: the moon ores in the scan added together, with the rest being Veldspar and
                            its like. A high-class moon with a thin share can be worth less per pull than a plainer
                            moon that is mostly moon ore, which is why this is a filter and not just a column.
                        </li>
                        <li>
                            <strong>Required ores</strong> narrows to moons containing specific ores, for when you are
                            chasing a reaction chain rather than ISK.
                        </li>
                        <li>
                            <strong>Composition rules</strong> set a minimum share for a rarity, such as R16 at least
                            20%. Use it to rule out moons where the valuable ore is technically present but not in
                            enough quantity to be worth the cycle.
                        </li>
                    </ul>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-coins"></i>
                        Value and quality
                    </h3>
                    <ul>
                        <li>
                            <strong>Value by</strong> switches between refined value and raw ore value for this search.
                            Refined leads by default: raw moon ore barely trades, so a single thin sell order can put a
                            silly price on a moon, while what the ore reprocesses into is steady. Both numbers are
                            always shown and both are labelled, so they can never be read as the same figure. The
                            default for the whole plugin is under <strong>Settings, Pricing</strong>. If the figure
                            you pick is not the one tax on this install is worked out from, the results say so, with
                            a button to switch.
                        </li>
                        <li>
                            <strong>Days</strong> is the extraction window the value is worked out over. It has to
                            match what you actually pull: a value over 28 days is four times a weekly one, and
                            comparing the two will mislead you.
                        </li>
                        <li>
                            <strong>Value range</strong> filters on that figure once it is calculated.
                        </li>
                        <li>
                            <strong>Quality</strong> ranks a moon against every scanned moon <em>of its own class</em>,
                            not against all moons. Exceptional is the top 10%, Excellent the top 25%, Good the top
                            half, Average the top 75% and Poor the rest. So an Exceptional R4 is a very good R4 and
                            still worth far less than an average R64. The results say where a moon sits, such as
                            "top 38% of 1,204 R4 moons". A class needs at least five scanned moons before anything in
                            it is rated.
                        </li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-database"></i>
                        <strong>Where the prices come from:</strong> the price cache your scheduled refresh keeps, not
                        a live lookup per search. Simulate a moon to see whether any of its prices are missing.
                    </div>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-flag"></i>
                        Marking moons: ours, theirs, and worth a look
                    </h3>
                    <p>
                        ESI only reports structures your own corporation owns, so nothing in the game tells you which
                        moons somebody else is already drilling. These three marks are how the page remembers what your
                        corp has worked out between searches.
                    </p>
                    <ul>
                        <li>
                            <strong>Ours</strong> is automatic. A moon one of your refineries still sits on is marked
                            for you, using your own extraction history. Nothing to maintain.
                        </li>
                        <li>
                            <strong>Claimed</strong> is something a person records: the corporation or alliance holding
                            the moon, and a note if there is anything worth remembering. The badge names who reported
                            it and when, so an old claim can be judged on its age. <strong>Moon is free</strong> clears
                            it when the moon comes back on the market, closing the report rather than deleting it, so a
                            moon that changes hands keeps its history. A claim also clears itself once one of your own
                            refineries starts drilling that moon.
                        </li>
                        <li>
                            <strong>Watchlist</strong> is the shared "come back to this one" list, with a note saying
                            why. Star a moon you cannot take today and the next person searching picks up where you
                            left off instead of rediscovering it. A watched moon drops off by itself once you put a
                            refinery on it.
                        </li>
                    </ul>
                    <p>
                        Each of the three has its own filter, and each can <em>show only</em> those moons or
                        <em>hide</em> them. Hiding all three is how you look for free ground you have not already
                        assessed.
                    </p>
                    <div class="info-box">
                        <i class="fas fa-user-shield"></i>
                        <strong>Who can mark:</strong> claiming and watching need Director, Moon Manager or Moon
                        Finder. Anyone who can open the simulator sees the badges.
                    </div>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-table"></i>
                        Reading the results
                    </h3>
                    <ul>
                        <li>
                            Results list each moon's location, class, ores, value and quality, with whatever is flagged
                            on it. <strong>Click any column heading to sort by it, and click it again to turn it
                            around.</strong>
                        </li>
                        <li>
                            <strong>Simulate</strong> opens that moon in the simulator below, with its full ore
                            breakdown and both value figures.
                        </li>
                        <li>
                            When you simulate a moon, Find Moons also lists up to three <strong>better scanned moons of
                            the same class</strong> in the constellation or region you searched, or around the moon
                            itself. That is the answer to "is this the best we can do here".
                        </li>
                        <li>
                            <strong>Export CSV</strong> downloads every match, not just the page you are looking at,
                            carrying the marks with it. Note that this respects <strong>Allow Data Export</strong> in
                            Settings, Features.
                        </li>
                    </ul>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-lightbulb"></i>
                        Two searches worth knowing
                    </h3>
                    <div class="info-box">
                        <strong>Free ground worth taking.</strong> Pick a region, set class to R32 or R64, hide Ours,
                        hide Claimed, and sort by value. What is left is the moons nobody has assessed and nobody is
                        known to hold.
                    </div>
                    <div class="info-box" style="margin-top: 0.75rem;">
                        <strong>Is this refinery in the right place.</strong> Search the system you are in, sort by
                        value, and see where your own moon lands. Simulate it and read the better moons of the same
                        class nearby.
                    </div>
                </div>
            </div>

            {{-- Theft Detection Section --}}
            <div id="theft-detection" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-user-secret"></i>
                        {{ trans('mining-manager::help.theft_detection_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.theft_detection_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.how_theft_detection_works') }}</h4>
                    <ol class="step-by-step">
                        <li>{{ trans('mining-manager::help.theft_step_1') }}</li>
                        <li>{{ trans('mining-manager::help.theft_step_2') }}</li>
                        <li>{{ trans('mining-manager::help.theft_step_3') }}</li>
                        <li>{{ trans('mining-manager::help.theft_step_4') }}</li>
                    </ol>

                    <h4>{{ trans('mining-manager::help.theft_commands') }}</h4>
                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 50%;"><code>mining-manager:detect-theft</code></td>
                                    <td>{{ trans('mining-manager::help.theft_detect_desc') }}</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:monitor-active-thefts</code></td>
                                    <td>{{ trans('mining-manager::help.theft_monitor_desc') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.tip') }}:</strong> {{ trans('mining-manager::help.theft_dry_run') }}
                    </div>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.theft_note') }}
                    </div>
                </div>
            </div>

            {{-- Analytics & Reports Section --}}
            <div id="analytics" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-chart-line"></i>
                        {{ trans('mining-manager::help.analytics_reports_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.analytics_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.available_reports') }}</h4>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.report_monthly') }}:</strong> {{ trans('mining-manager::help.report_monthly_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.report_member') }}:</strong> {{ trans('mining-manager::help.report_member_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.report_event') }}:</strong> {{ trans('mining-manager::help.report_event_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.report_moon') }}:</strong> {{ trans('mining-manager::help.report_moon_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.report_comparison') }}:</strong> {{ trans('mining-manager::help.report_comparison_desc') }}</li>
                    </ul>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-chart-line"></i>
                        Performance Charts
                    </h3>
                    <p>
                        Analytics pages open on your own corporation. <em>All Corporations</em> is still in the
                        dropdown when you want every corporation on the install, but it is a choice you make
                        rather than where you land.
                    </p>
                    <p>
                        Every miner counts, whether SeAT has a record of the character or not. One of your own
                        corporations means the same here as on the dashboard: its members SeAT knows, members only
                        the background lookups know, and anyone whose mining was recorded under it, less anyone
                        known to be in another corporation. Pick a corporation of non-members and you get the characters
                        placed in it, by SeAT or by the lookups.
                    </p>
                    <p>On top of the dates and corporation, Performance Charts can be narrowed three ways:</p>
                    <ul>
                        <li><strong>Source:</strong> all mining, my moons only, all moon ore, or other moons only. <em>My moons</em> reads your corporation's moon observers, so it means what it says.</li>
                        <li><strong>Ore:</strong> regular ore, moon ore, ice, gas, abyssal or triglavian.</li>
                        <li><strong>Player:</strong> picked by main character, and counted across every character that player mines on.</li>
                    </ul>
                    <p>
                        The export button carries the same filters, so a downloaded file matches the page.
                        <em>Other moons</em> is worked out rather than recorded: it is moon ore none of your
                        observers saw, which usually means somebody else's moon and occasionally one of yours
                        without an observer. Filters that read ore categories say so, because mining from before
                        the classification cutover keeps the categories it was billed on. When the filters find
                        nothing, the page says why instead of showing empty charts.
                    </p>
                    <p>
                        Moon managers can open <strong>Moon Analytics</strong>, below. The rest of Analytics is
                        for directors.
                    </p>

                    <h4>
                        <i class="fas fa-chart-line"></i> My Performance
                        <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span>
                    </h4>
                    <p>
                        Every member gets the same charts for their own characters, on the Mining Ledger's
                        <strong>My Performance</strong> tab. The corporation list holds only the corporations
                        their characters are in, and instead of a player they pick all their characters or one of
                        them. Miner Activity becomes each of their characters, and the week by day can be split
                        by character. Nothing on it shows anyone else's mining.
                    </p>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-moon"></i>
                        {{ trans('mining-manager::help.moon_analytics') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.moon_analytics_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.moon_analytics_utilization') }}</li>
                        <li>{{ trans('mining-manager::help.moon_analytics_pool_vs_mined') }}</li>
                        <li>{{ trans('mining-manager::help.moon_analytics_per_extraction') }}</li>
                        <li>{{ trans('mining-manager::help.moon_analytics_rigs') }}</li>
                        <li>{{ trans('mining-manager::help.moon_analytics_popularity') }}</li>
                        <li>{{ trans('mining-manager::help.moon_analytics_by_timezone') }} <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></li>
                    </ul>
                </div>

                <div class="help-card">
                    <h3>
                        <i class="fas fa-file-export"></i>
                        {{ trans('mining-manager::help.exporting_data') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.exporting_desc') }}</p>
                    <p>
                        The Export page makes CSV, JSON or PDF files. A PDF holds up to 200 rows, and a bigger
                        export is turned down with its row count, so a long period goes to CSV or JSON.
                    </p>
                    <p>
                        Exporting can be switched off under Settings, Features, <strong>Allow Data Export</strong>.
                        Off means off for everyone, directors and admins included, and it covers tax records,
                        members' own exports, analytics, Find Moons, theft incidents and report downloads. The check sits on the downloads themselves, so an old export link stops
                        working too. Your settings backup is separate and stays available.
                    </p>
                </div>
            </div>

            {{-- Settings Section --}}
            <div id="settings" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-cog"></i>
                        {{ trans('mining-manager::help.settings_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.settings_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.settings_tabs') }}</h4>

                    <h5><i class="fas fa-flag text-primary"></i> {{ trans('mining-manager::help.settings_setup') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_setup_desc') }}</p>

                    <h5><i class="fas fa-percent text-danger"></i> {{ trans('mining-manager::help.settings_profiles') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_profiles_desc') }}</p>

                    <h5><i class="fas fa-file-invoice-dollar text-warning"></i> {{ trans('mining-manager::help.settings_billing') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_billing_desc') }}</p>

                    <h5><i class="fas fa-wallet text-success"></i> {{ trans('mining-manager::help.settings_payments') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_payments_desc') }}</p>

                    <h5><i class="fas fa-calendar-day text-info"></i> {{ trans('mining-manager::help.settings_events') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_events_desc') }}</p>

                    <h5><i class="fas fa-calendar-check text-primary"></i> {{ trans('mining-manager::help.settings_planner') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_planner_desc') }}</p>

                    <h5><i class="fas fa-tags text-danger"></i> {{ trans('mining-manager::help.settings_pricing') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_pricing_desc') }}</p>

                    <h5><i class="fas fa-satellite-dish text-info"></i> {{ trans('mining-manager::help.settings_webhooks') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_webhooks_desc') }}</p>

                    <h5><i class="fas fa-bell text-warning"></i> {{ trans('mining-manager::help.settings_notifications') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_notifications_desc') }}</p>

                    <h5><i class="fas fa-project-diagram text-info"></i> {{ trans('mining-manager::help.settings_routing_map') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_routing_map_desc') }}</p>

                    <h5><i class="fas fa-toggle-on text-success"></i> {{ trans('mining-manager::help.settings_features') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_features_desc') }}</p>

                    <h5><i class="fas fa-tachometer-alt text-primary"></i> {{ trans('mining-manager::help.settings_dashboard') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_dashboard_desc') }}</p>

                    <h5><i class="fas fa-tools text-warning"></i> {{ trans('mining-manager::help.settings_maintenance') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_maintenance_desc') }}</p>

                    <h5><i class="fas fa-question-circle text-info"></i> {{ trans('mining-manager::help.settings_help') }}</h5>
                    <p>{{ trans('mining-manager::help.settings_help_desc') }}</p>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ trans('mining-manager::help.settings_warning') }}:</strong> {{ trans('mining-manager::help.settings_warning_desc') }}
                    </div>
                </div>
            </div>

            {{-- CLI Commands Section --}}
            <div id="commands" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-terminal"></i>
                        {{ trans('mining-manager::help.cli_commands') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.cli_intro') }}</p>

                    {{-- Scheduled Commands --}}
                    <h4><i class="fas fa-clock text-primary"></i> {{ trans('mining-manager::help.cli_scheduled') }}</h4>
                    <p>{{ trans('mining-manager::help.cli_scheduled_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <thead>
                                <tr>
                                    <th>Command</th>
                                    <th>Schedule</th>
                                    <th>Description &amp; Options</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><code>mining-manager:process-ledger</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_30min') }}</span></td>
                                    <td>Process corporation observer mining data from ESI. Creates mining ledger entries with ore type flags, prices, and generates daily summaries.<br>
                                        <small class="text-muted">Options: <code>--observer_id=</code> specific structure, <code>--character_id=</code> specific character, <code>--days=30</code> lookback period, <code>--recalculate</code> recalc existing entries</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:import-character-mining</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_30min') }}</span></td>
                                    <td>Import personal mining data from SeAT's ESI cache (belt, anomaly, ice, gas mining). Each run covers the last two days of mining. Mining SeAT only saves after that is left out on purpose, so days already billed and summarised don't change.<br>
                                        <small class="text-muted">Options: <code>--character_id=</code> specific character, <code>--days=30</code> lookback by mining date, <code>--force</code> re-import existing entries, <code>--dry-run</code> show what it would change without writing anything</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:resolve-characters</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_1min') }}</span></td>
                                    <td>Looks up names and corporations for characters SeAT does not know, such as visiting miners, and keeps them for every page to read, so no page ever waits on ESI. Every minute it takes the characters pages have asked for, which show as <em>Character info in progress</em> until then, and the page refreshes once they are in. Every 10 minutes it also takes miners SeAT has no affiliation for, which is how the dashboard tells a visiting miner from a member. ESI comes first, then EVEWho and zKillboard when ESI is down, and it stops calling ESI while the error budget it shares with SeAT is low.<br>
                                        <small class="text-muted">Options: <code>--requested</code> only the characters pages asked for, <code>--stats</code> what the table holds</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:cache-prices</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_4hours') }}</span></td>
                                    <td>Cache market price data from your configured price provider for all ore types.
                                        Prices are asked for in one request per hundred types, and a type nothing came
                                        back for keeps the price it had rather than being zeroed. When the provider fails
                                        outright, the fallback price provider from Settings, Pricing prices instead, and
                                        when that cannot help either every cached price is kept.<br>
                                        <small class="text-muted">Options: <code>--type=all</code> (ore|compressed-ore|moon|materials|minerals|ice|gas|all), <code>--region=10000002</code> region ID, <code>--force</code> refresh even if cache is fresh</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:update-ledger-prices</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 1:00 AM</td>
                                    <td>Lock in current market prices on mining ledger entries. Also regenerates affected daily summaries. First step in the nightly pipeline.<br>
                                        <small class="text-muted">Options: <code>--days=1</code> days to re-price, <code>--all-unpriced</code> all entries with 0 value, <code>--force</code> re-price even if value > 0, <code>--character_id=</code> specific character</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:update-daily-summaries</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 1:30 AM</td>
                                    <td>Safety net: catches non-observer mining (belt mining) and late ESI data. Generates/updates daily summaries with per-ore tax breakdown. Also runs a <strong>reconciliation step</strong> over the last 4 days, leaving today out: each character-imported moon ore entry is worked out again from SeAT's full figure for that pilot, ore, day and system, because refinery reports can arrive 12-24h late and keep growing. An entry is removed when refineries reported all of it and set to the rest when they reported part of it. Days already invoiced are left alone. <code>mining-manager:reconcile-personal-mining</code> runs the same step on demand.<br>
                                        <small class="text-muted">Options: <code>--days=2</code> days back, <code>--date=YYYY-MM-DD</code> specific date, <code>--month=YYYY-MM</code> entire month, <code>--today-only</code> fast mode, <code>--character_id=</code> specific character</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:update-events</code></td>
                                    <td><span class="badge badge-danger">Every minute</span></td>
                                    <td>Auto-transition event status (planned &rarr; active &rarr; completed) with Discord/Slack notifications on each transition. Also updates participant data by auto-detecting miners from the mining ledger whose activity falls within the event's time window and location scope (system, constellation, region, or global).<br>
                                        <small class="text-muted">Options: <code>--event_id=</code> specific event, <code>--active</code> only active events</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:update-extractions</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_2hours') }}</span></td>
                                    <td><strong>State system</strong> — refreshes moon extraction data from corporation structure ESI endpoints. Detects manual and auto-fracture notifications (<code>MoonminingLaserFired</code>, <code>MoonminingAutomaticFracture</code>) and director cancellations (<code>MoonminingExtractionCancelled</code>) — cancelled extractions are flagged so the notification watchdog skips them, and so is a pull a newer one on the same refinery has replaced. Answers the question "what does EVE say is happening?". Does <em>not</em> fire moon arrival notifications — that's the notification system below. The same run sends Moon Extraction Cancelled, the Moon Not Rescheduled and Moons Need Planning reminders, Next Pull Can Be Started and Moon Scan Missing, marks planned pulls nobody started in time as missed and sends Planned Pull Missed, and takes planned pulls off refineries confirmed gone (Refinery Gone).<br>
                                        <small class="text-muted">Options: <code>--structure_id=</code> specific structure, <code>--corporation_id=</code> specific corp, <code>--active-only</code> only active extractions</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:check-extraction-arrivals</code></td>
                                    <td><span class="badge badge-danger">Every minute</span></td>
                                    <td><strong>Notification system</strong> — fires <code>moon_arrival</code> Discord/Slack notifications based on the stored <code>chunk_arrival_time</code>. Pure time arithmetic — does not call ESI. Answers the question "has arrival time passed and we haven't notified yet?". Idempotent via the <code>notification_sent</code> flag — safe to re-run, handles missed cron ticks, handles extractions imported directly as 'ready'. The same run sends Moon Chunk Unstable before a chunk goes unstable, and Extraction Started for any start Manager Core's fast-poll did not announce, each once per extraction. An alert Discord refuses is tried again on a later run while it still applies.<br>
                                        <small class="text-muted">Options: <code>--hours-back=72</code> only notify for arrivals within this window (safety on historical data), <code>--limit=50</code> max dispatches per run, <code>--unstable-warning-hours=2</code> how long before a chunk turns unstable to warn, <code>--dry-run</code> preview without firing</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:scan-extraction-events</code></td>
                                    <td><span class="badge badge-info">Every 5 min</span></td>
                                    <td>Publishes <code>mining.extraction_ready</code>, <code>mining.extraction_unstable</code> and <code>mining.extraction_expired</code> on Manager Core's EventBus, once per extraction per stage. Does nothing without Manager Core.<br>
                                        <small class="text-muted">Options: <code>--limit=200</code> extractions per run, <code>--dry-run</code> show what would be published without sending it</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:scan-metenox-cargo-fill</code></td>
                                    <td><span class="badge badge-info">Every 5 min</span></td>
                                    <td>Sends Metenox Cargo Bay Full when a drill's bay crosses the threshold set under Settings, Notifications (85% by default), once until the bay is emptied again.</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:validate-lifecycle-integrity</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 3:00 AM</td>
                                    <td>Warns when a stored extraction status has drifted from what the chunk's own times say it should be. Read-only unless asked.<br>
                                        <small class="text-muted">Options: <code>--fix</code> correct the rows it finds, <code>--days=14</code> how far back to look, <code>--quiet-ok</code> say nothing when all is well</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:plugin-health</code> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 4:43 AM</td>
                                    <td>Sends the Plugin Health Report to the webhooks that take it: alerts switched on but reaching nobody, alerts waiting on a plugin that is not installed, and webhooks refusing messages. Sends only when that list changes, and weekly while anything is left, with one all-clear once it empties. Does nothing while no webhook takes it.<br>
                                        <small class="text-muted">Options: <code>--show</code> print the list here and send nothing, <code>--force</code> send even if nothing has changed</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:verify-payments</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_6hours') }}</span></td>
                                    <td>Scan corporation wallet journal and match payments against issued tax codes.<br>
                                        <small class="text-muted">Options: <code>--days=7</code> days to check back, <code>--character_id=</code> specific character, <code>--auto-match</code> automatically match payments, <code>--ignore-cutover</code> include payments from before the verification cutover, <code>--reset-month=2026-03</code> undo a month's automatic matches and match them again, leaving anything done by hand (with <code>--dry-run</code> to see what it would undo first)</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:monitor-active-thefts</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_6hours') }}</span></td>
                                    <td>Fast check: sends an Active Theft alert when a player already on the theft list mines again.<br>
                                        <small class="text-muted">Options: <code>--hours=6</code> how far back to look for newly recorded mining, <code>--notify</code> send notifications</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:recalculate-extraction-values</code></td>
                                    <td><span class="badge badge-info">{{ trans('mining-manager::help.schedule_twice_daily') }}</span></td>
                                    <td>Recalculate moon extraction values based on current prices. Useful for extractions arriving soon.<br>
                                        <small class="text-muted">Options: <code>--hours=4</code> arrival window, <code>--force</code> recalculate even if recently done</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:calculate-taxes</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily_smart') }}</span> 2:15 AM</td>
                                    <td>Calculate tax obligations by summing daily summaries. Creates MiningTax records per main character for the previous completed period. <strong>Smart scheduling:</strong> only acts on period boundary days (2nd for monthly, 2nd/16th for biweekly). The 1-day shift allows late-arriving observer data to settle before calculating. Every night, boundary day or not, it first marks bills overdue once their due date is over.<br>
                                        <small class="text-muted">Options: <code>--month=YYYY-MM</code> legacy monthly, <code>--period-start=YYYY-MM-DD</code> specific period, <code>--period-type=</code> override (monthly|biweekly), <code>--character_id=</code> one character's account (its main and alts, billed exactly as the nightly run bills them), <code>--corporation_id=</code> specific corp, <code>--recalculate</code> overwrite existing, <code>--force</code> run even if not a boundary day</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:calculate-monthly-stats</code></td>
                                    <td><span class="badge badge-success">{{ trans('mining-manager::help.schedule_monthly') }}</span> 3:00 AM + <span class="badge badge-info">{{ trans('mining-manager::help.schedule_30min') }}</span></td>
                                    <td>Pre-calculate and store dashboard statistics. Full run on the 2nd of each month at 3:00 AM for the closed month. Fast <code>--current-month</code> mode runs every 30 minutes to keep live dashboard data current.<br>
                                        <small class="text-muted">Options: <code>--month=YYYY-MM</code> specific month, <code>--user_id=</code> specific user, <code>--recalculate</code> recalculate existing, <code>--current-month</code> fast mode, <code>--all-history</code> all historical months</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:detect-jackpots</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span></td>
                                    <td>Detect jackpot moon extractions from mining data and verify manual reports. Auto-detected jackpots are immediately verified. Manual reports are confirmed when jackpot ores appear in mining data, or marked unverified if the extraction expires with no data.<br>
                                        <small class="text-muted">Options: <code>--all</code> check all extractions, <code>--days=30</code> lookback period, <code>--rerun-failed</code> check members' reports that were marked unverified again, under the current rules</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:archive-extractions</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span></td>
                                    <td>Archive completed moon extractions to history table and calculate actual mined values. Handles three terminal states: <code>expired</code> and <code>fractured</code> extractions are archived 7 days after <code>natural_decay_time</code>; <code>cancelled</code> extractions are archived 7 days after <code>updated_at</code> (cancellation detection time), since their originally planned <code>natural_decay_time</code> may still be in the future.<br>
                                        <small class="text-muted">Options: <code>--days=7</code> archive older than N days, <code>--keep-months=12</code> keep history for N months, <code>--dry-run</code> preview without changes</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:generate-reports</code></td>
                                    <td><span class="badge badge-success">{{ trans('mining-manager::help.schedule_monthly') }}</span> Day 9 @ 4:05 AM</td>
                                    <td>Generate previous month's mining report. Runs on day 9 (7 days after finalize-month) so collection % is meaningful. Dedup guard: skips if a report for the same period+type already exists. Tax codes are auto-generated when invoices are created (separate command).<br>
                                        <small class="text-muted">Options: <code>--type=monthly</code> (daily|weekly|monthly|custom), <code>--start=YYYY-MM-DD</code>, <code>--end=YYYY-MM-DD</code>, <code>--format=json</code> (json|csv|pdf), <code>--force</code> regenerate even if report exists, <code>--scheduled</code> process user-defined report schedules (runs hourly)</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:detect-theft</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 3:40 AM</td>
                                    <td>Full scan: adds the previous day's mining to open incidents, takes players with nothing overdue off the list, and opens incidents for non-members mining with tax too long overdue, or at all while non-members may not mine.<br>
                                        <small class="text-muted">Options: <code>--days=15</code> how far back a new incident may reach, <code>--notify</code> send notifications for new incidents</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:send-reminders</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 10:00 AM</td>
                                    <td>Send tax payment reminder notifications to characters with unpaid taxes. Finds taxes within the reminder window (configurable, default 3 days before due date) or already overdue. Groups by character — one notification per player even if they owe multiple periods.<br>
                                        <small class="text-muted">Options: <code>--overdue-only</code> only overdue taxes, <code>--days-overdue=7</code> days threshold, <code>--dry-run</code> preview without sending</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:send-outstanding-digest</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily') }}</span> 10:30 AM</td>
                                    <td>Posts the Outstanding Mining Tax digest for directors: who still owes, how much is left and how far through they are. Checks daily, sends once invoices are past due, then every 7 days until everything is paid. Lists only the members of the corporations picked on its card under Settings, Notifications, when any are, and does nothing while that card is switched off.<br>
                                        <small class="text-muted">Options: <code>--limit=25</code> most members to name, <code>--force</code> send even if the last digest was under a week ago, <code>--dry-run</code> print the digest without sending it</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:generate-invoices</code></td>
                                    <td><span class="badge badge-primary">{{ trans('mining-manager::help.schedule_daily_smart') }}</span> 2:30 AM</td>
                                    <td>Generate invoice records for unpaid taxes with completed periods. Smart: only creates invoices for taxes that don't already have one. Runs daily so biweekly periods get invoices promptly after each period ends.<br>
                                        <small class="text-muted">Options: <code>--month=YYYY-MM</code> specific month, <code>--character_id=</code> specific character, <code>--dry-run</code> preview without creating</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:generate-tax-codes</code></td>
                                    <td><span class="badge badge-warning">{{ trans('mining-manager::help.schedule_manual') }}</span></td>
                                    <td>Generate payment codes for unpaid tax records without recalculating taxes. <strong>Tax codes are now auto-generated when invoices are created</strong>, so this is a manual fallback for edge cases or to catch any invoices that were created before the auto-generation feature.<br>
                                        <small class="text-muted">Options: <code>--month=YYYY-MM</code> specific month. Without <code>--month</code>, scans ALL unpaid taxes missing active codes (any period).</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:finalize-month</code></td>
                                    <td><span class="badge badge-success">{{ trans('mining-manager::help.schedule_monthly') }}</span> 2:00 AM</td>
                                    <td>Lock previous month's daily summaries as final so they won't be regenerated. Runs on the 2nd at 2:00 AM to allow late-arriving observer data (12-24h ESI lag) to settle. Refuses to finalize the current or future months.<br>
                                        <small class="text-muted">Arguments: <code>{month?}</code> optional month in YYYY-MM format (defaults to previous month)</small>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Diagnostic Commands --}}
                    <h4 class="mt-4"><i class="fas fa-wrench text-info"></i> {{ trans('mining-manager::help.cli_diagnostic') }}</h4>
                    <p>{{ trans('mining-manager::help.cli_diagnostic_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 45%;"><code>mining-manager:diagnose-character {character_id}</code></td>
                                    <td>Diagnose a specific character's corporation lookup, affiliation data, and mining records. Requires the character ID as an argument.</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:diagnose-affiliation</code></td>
                                    <td>Check character affiliations and alt grouping. Verifies CharacterInfo relationships are working correctly.</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:diagnose-extractions</code></td>
                                    <td>Diagnose moon extraction data issues. Checks for missing or incomplete extraction records from ESI.</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:diagnose-prices</code></td>
                                    <td>Test price provider connectivity, cache health, and pricing accuracy.<br>
                                        <small class="text-muted">Options: <code>--detailed</code> full breakdown, <code>--test-provider</code> test current provider, <code>--show-missing</code> list items without prices, <code>--show-sources</code> cache vs fallback, <code>--show-coverage</code> coverage stats for every tracked type</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:diagnose-type-ids</code></td>
                                    <td>Verify ore type ID mappings against ESI API or local database.<br>
                                        <small class="text-muted">Options: <code>--category=</code> one category, such as ore, moon, ice, gas, event, mutanite or all, <code>--include-abyssal</code> include Pochven ores, <code>--test-jackpot</code> test jackpot detection, <code>--verify-db</code> verify against local DB</small>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    @can('mining-manager.admin')
                        <p>The same checks and more are on the Diagnostic page. See <a href="#" data-section-link="admin-diagnostics">{{ trans('mining-manager::help.admin_diagnostics') }}</a>.</p>
                    @endcan

                    {{-- Initialize Command --}}
                    <h4 class="mt-4"><i class="fas fa-magic text-success"></i> {{ trans('mining-manager::help.cli_initialize') }}</h4>
                    <div class="help-card" style="border-left: 4px solid #28a745;">
                        <p>{{ trans('mining-manager::help.cli_initialize_desc') }}</p>
                        <p><code>docker exec -it seat-docker-front-1 php artisan mining-manager:initialize</code></p>

                        <h5>{{ trans('mining-manager::help.cli_initialize_phase1') }}</h5>
                        <p>{{ trans('mining-manager::help.cli_initialize_phase1_desc') }}</p>

                        <h5>{{ trans('mining-manager::help.cli_initialize_phase2') }}</h5>
                        <p>{{ trans('mining-manager::help.cli_initialize_phase2_desc') }}</p>
                        <ol>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_prices') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_observer') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_character') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_flags') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_price_entries') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_summaries') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_extractions') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_jackpots') }}</li>
                            <li>{{ trans('mining-manager::help.cli_initialize_step_stats') }}</li>
                        </ol>

                        <h5>{{ trans('mining-manager::help.cli_initialize_phase3') }}</h5>
                        <p>{{ trans('mining-manager::help.cli_initialize_phase3_desc') }}</p>

                        <div class="warning-box">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>{{ trans('mining-manager::help.important') }}:</strong> {{ trans('mining-manager::help.cli_initialize_warning') }}
                        </div>

                        <p class="mt-2"><small class="text-muted">{{ trans('mining-manager::help.cli_initialize_options') }}</small></p>
                    </div>

                    {{-- Data Management Commands --}}
                    <h4 class="mt-4"><i class="fas fa-database text-warning"></i> {{ trans('mining-manager::help.cli_data_management') }}</h4>
                    <p>{{ trans('mining-manager::help.cli_data_management_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 45%;"><code>mining-manager:settings-transfer</code></td>
                                    <td>Shows how settings were moved into tax profiles on this install: every value written and why, the copies the plugin stopped reading, and what changed in effect. It is the same report as Settings, Maintenance. The plugin's migrations do the move, so this only ever shows it.<br>
                                        <small class="text-muted">Options: <code>--dry-run</code> on an install that has not moved yet, what the move would write, writing nothing</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:backfill-ore-types</code></td>
                                    <td>Re-stamps the ore classification on existing mining ledger rows. By default it stops at the classification cutover, so mining already billed keeps the categories and rates it was billed on.<br>
                                        <small class="text-muted">Options: <code>--scope=epoch</code> (default) or <code>--scope=all</code> to ignore the cutover deliberately, <code>--dry-run</code> report every category it would move (each one is a change of tax rate), <code>--batch=1000</code> records per batch</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:reconcile-personal-mining</code></td>
                                    <td>Works personal moon mining rows out again from SeAT's full figure for that pilot, ore, day and system. A row is removed when refineries reported all of it and set to the rest when they reported part of it, and a row with no report in its system is left alone, so mining no refinery saw is never taken off. Days covered by an issued invoice are left alone, and each day it changes has its daily summary rebuilt. The nightly summary run does the last 4 days by itself, leaving today out; use this to reach further back.<br>
                                        <small class="text-muted">Options: <code>--days=4</code> how far back to look, <code>--dry-run</code> report what would change and write nothing</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:backfill-event-records</code></td>
                                    <td>Fills in the mining that counts towards each event for events that predate that record.<br>
                                        <small class="text-muted">Options: <code>--event=</code> one event, <code>--status=</code> only active, completed or planned events, <code>--fresh</code> rebuild from scratch after changing an event's scope</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:backfill-extraction-notifications</code></td>
                                    <td>Backfill ore composition data from character notifications for existing moon extractions. A chunk already priced at its fracture is left as it is.<br>
                                        <small class="text-muted">Options: <code>--limit=100</code> max extractions, <code>--structure=</code> specific structure, <code>--days=90</code> lookback, <code>--dry-run</code> preview, <code>--force</code> overwrite existing</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:backfill-extraction-history</code></td>
                                    <td><strong>Reconstruct historical extraction records</strong> from <code>MoonminingExtractionStarted</code> EVE notifications. When you install Mining Manager on a corp that already has months of mining history, ESI only returns active/upcoming extractions — completed cycles are not retrievable. But character notifications retain that history for as long as SeAT keeps them. This command parses those notifications, dedupes by (structure, ready time), matches each to its corresponding fracture/cancel notification, calculates actual mined values from <code>mining_ledger</code> where available, and inserts rows into <code>moon_extraction_history</code> so the moon detail pages show full historical context. <strong>Scoped to Moon Owner Corporation only</strong> — pre-loads the set of structures owned by MOC from <code>corporation_structures</code> and skips notifications for any other structure (reports the skipped count). Shows <strong>progress bars</strong> for both the dedup pass (YAML parsing) and the main processing pass (DB queries per extraction) — with thousands of notifications this can take a few minutes. Automatically invoked by <code>mining-manager:initialize</code> during Phase 3 historical backfill if the admin opts in.<br>
                                        <small class="text-muted">Options: <code>--structure=ID</code> single structure scope (must belong to MOC), <code>--days=365</code> lookback window, <code>--limit=1000</code> max per run, <code>--dry-run</code> preview without writing, <code>--force</code> recreate existing history rows (destructive)</small>
                                        <br><small class="text-warning"><i class="fas fa-info-circle"></i> Historical ISK prices are unknown, so <code>estimated_value_at_arrival</code> is left NULL for backfilled rows — new extractions going forward will have it populated properly. <code>actual_mined_value</code> is computed from <code>mining_ledger</code> where data exists for the structure during the extraction window.</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:backup-data</code></td>
                                    <td><strong>Export plugin data to JSON</strong> for offline backup, migration to another SeAT install, or disaster recovery. Writes one JSON file for every table the plugin owns (settings, webhooks, events, moon extractions and their history, the planner and blueprints, the mining ledger and summaries, taxes and tax codes, payments, balances and refunds, theft incidents and more) into a timestamped folder, plus a <code>.tar.gz</code> of it. Both sit in SeAT's storage folder inside the container, and the command prints how to copy them to the host. The files hold your webhook addresses, so keep them private. Run before major version upgrades or settings changes you want to be able to undo. Companion to <code>restore-data</code> below.<br>
                                        <small class="text-muted">Options: <code>--path=</code> custom backup directory (defaults to <code>storage/mining-manager-backup</code> inside the container), <code>--tables=a,b,c</code> backup only specific tables, <code>--no-ledger</code> skip <code>mining_ledger</code> (the largest table; can be regenerated from observer data)</small>
                                    </td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:restore-data</code></td>
                                    <td><strong>Restore plugin data from a <code>backup-data</code> export</strong>. Reads the JSON files from a backup folder or its <code>.tar.gz</code> and puts the rows back, with foreign-key checks off while it runs and back on however it ends. Useful for moving the plugin between SeAT installs, recovering from a bad settings change, or seeding a development environment from production data. Auto-detects the latest backup if no path is given. Every file is read before any table is touched, and each table is emptied and refilled in one transaction, so a table that refuses a row keeps what it had. <code>--no-truncate</code> adds the rows to what is there instead.<br>
                                        <small class="text-muted">Options: <code>path</code> (positional argument — backup folder or archive; defaults to the latest in <code>storage/mining-manager-backup</code> inside the container), <code>--tables=a,b,c</code> restore only specific tables, <code>--force</code> skip confirmation prompts, <code>--no-truncate</code> append rather than replace (use with caution — can cause unique-constraint violations)</small>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Common Manual Commands --}}
                    <h4 class="mt-4"><i class="fas fa-sync text-success"></i> {{ trans('mining-manager::help.cli_manual') }}</h4>
                    <p>{{ trans('mining-manager::help.cli_manual_desc') }}</p>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 55%;"><code>mining-manager:update-daily-summaries --month=2026-03</code></td>
                                    <td>Regenerate all daily summaries for March 2026 with current prices and tax rates. Days that have been invoiced keep the tax they were billed at</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:update-ledger-prices --force --days=30</code></td>
                                    <td>Force re-price entries from the last 30 days and regenerate their daily summaries. Days that have been invoiced are skipped</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:calculate-taxes --month=2026-03 --recalculate</code></td>
                                    <td>Recalculate taxes for March 2026 (monthly mode). Invoices that have already gone out keep their totals</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:calculate-taxes --period-start=2026-03-15 --period-type=biweekly</code></td>
                                    <td>Calculate biweekly taxes for the period containing March 15 (Mar 15-31)</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:calculate-taxes --force</code></td>
                                    <td>Force tax calculation today even if it's not a period boundary day</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:cache-prices --force</code></td>
                                    <td>Force refresh all cached prices even if cache is fresh</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:cache-prices --manager-core-only</code> <span class="mm-new-badge">{{ trans('mining-manager::help.new_badge') }}</span></td>
                                    <td>Copy prices from Manager Core and stop. If they can't be copied, nothing else is asked and the cached prices stay</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:process-ledger --recalculate</code></td>
                                    <td>Reprocess all mining data, recalculating prices and taxes</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:generate-tax-codes --month=2026-03</code></td>
                                    <td>Generate payment codes for March 2026 unpaid taxes (manual fallback — codes are auto-generated on invoice creation)</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:import-character-mining --dry-run</code></td>
                                    <td>Show what the next personal mining import would add or change, without writing anything</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:detect-theft --days=30 --notify</code></td>
                                    <td>Run theft detection, letting new incidents reach back 30 days, and send notifications for them</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:send-reminders --dry-run</code></td>
                                    <td>Preview which tax reminders would be sent without actually sending them</td>
                                </tr>
                                <tr>
                                    <td><code>mining-manager:diagnose-prices --detailed --show-missing</code></td>
                                    <td>Full price diagnostic showing all categories and missing items</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Test Commands --}}
                    <h4 class="mt-4"><i class="fas fa-flask text-danger"></i> {{ trans('mining-manager::help.cli_test') }}</h4>
                    <p>{{ trans('mining-manager::help.cli_test_desc') }}</p>

                    <div class="warning-box">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Warning:</strong> Test commands should only be used in development environments. They create fake data that should not be mixed with real production data.
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 45%;"><code>mining-manager:generate-test-data</code></td>
                                    <td>Generate fake corporations, characters, and mining ledger entries for testing.<br>
                                        <small class="text-muted">Options: <code>--corporations=3</code> number of corps, <code>--characters=5</code> per corp, <code>--days=30</code> of mining data, <code>--entries=10</code> per day per character, <code>--cleanup</code> remove existing test data first</small>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> All commands should be run from your SeAT installation directory. For Docker: <code>docker exec -it seat-docker-front-1 php artisan command-name</code>. For bare-metal: <code>php artisan command-name</code>.
                    </div>
                </div>
            </div>

            {{-- Permissions Section --}}
            <div id="permissions" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-shield-alt"></i>
                        {{ trans('mining-manager::help.permissions_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.permissions_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.available_permissions') }}</h4>

                    <div class="feature-grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));">
                        <div class="feature-item" style="border-left: 4px solid #6c757d;">
                            <h5><span class="badge badge-secondary">{{ trans('mining-manager::help.perm_view') }}</span></h5>
                            <p>{{ trans('mining-manager::help.perm_view_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #17a2b8;">
                            <h5><span class="badge badge-info">{{ trans('mining-manager::help.perm_member') }}</span></h5>
                            <p>{{ trans('mining-manager::help.perm_member_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #f39c12;">
                            <h5><span class="badge badge-warning">{{ trans('mining-manager::help.perm_director') }}</span></h5>
                            <p>{{ trans('mining-manager::help.perm_director_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #dc3545;">
                            <h5><span class="badge badge-danger">{{ trans('mining-manager::help.perm_admin') }}</span></h5>
                            <p>{{ trans('mining-manager::help.perm_admin_desc') }}</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #9b59b6;">
                            <h5><span class="badge" style="background:#9b59b6;">Moon Manager</span> <small class="text-muted">(capability)</small></h5>
                            <p><code>mining-manager.moon_manager</code> &mdash; a <strong>standalone capability</strong>, not a tier. Grants access to the <strong>Moon Extraction Planner</strong> (assign / move / auto-fill planned moon pulls to stagger arrivals), to <strong>Moon Analytics</strong> and to the <strong>Extraction Simulator</strong> with <strong>Find Moons</strong>, and lets them set up <strong>mining events</strong> ahead of time, as far as Settings, Events allows. Directors and admins already have this access; grant <code>moon_manager</code> to delegate moon-pull scheduling to someone who isn't a full director.</p>
                        </div>
                        <div class="feature-item" style="border-left: 4px solid #17a2b8;">
                            <h5><span class="badge badge-info">Moon Finder</span> <small class="text-muted">(capability)</small></h5>
                            <p><code>mining-manager.moon_finder</code>, a <strong>standalone capability</strong>: the <strong>Extraction Simulator</strong> and <strong>Find Moons</strong> on it, searching every scanned moon by location, composition, value and quality. Directors, admins and moon managers already have it. Grant it on its own to someone who should search moons without planning pulls or seeing analytics; Moon Planner in the sidebar opens straight onto the simulator for them.</p>
                        </div>
                    </div>

                    <h4>{{ trans('mining-manager::help.setting_permissions') }}</h4>
                    <p>{{ trans('mining-manager::help.setting_permissions_desc') }}</p>
                </div>
            </div>

            {{-- FAQ Section --}}
            <div id="faq" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-question-circle"></i>
                        {{ trans('mining-manager::help.frequently_asked') }}
                    </h3>

                    @foreach(range(1, 15) as $i)
                    <div class="faq-item">
                        <div class="faq-question">
                            <strong>{{ trans("mining-manager::help.faq_q{$i}") }}</strong>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="faq-answer">
                            <p>{{ trans("mining-manager::help.faq_a{$i}") }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            {{-- Custom Styling Section --}}
            <div id="custom-styling" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-paint-brush"></i>
                        {{ trans('mining-manager::help.custom_styling_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.custom_styling_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.css_class_hierarchy') }}</h4>
                    <p>{{ trans('mining-manager::help.css_class_hierarchy_desc') }}</p>
                    <ul>
                        <li><code>{{ trans('mining-manager::help.css_base_class') }}</code></li>
                        <li><code>{{ trans('mining-manager::help.css_tab_class') }}</code></li>
                        <li><code>{{ trans('mining-manager::help.css_page_class') }}</code></li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.css_available_pages') }}</h4>
                    <ul>
                        <li>{{ trans('mining-manager::help.css_analytics_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_dashboard_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_diagnostic_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_events_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_ledger_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_moon_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_reports_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_settings_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_taxes_pages') }}</li>
                        <li>{{ trans('mining-manager::help.css_theft_pages') }}</li>
                    </ul>

                    <h4>{{ trans('mining-manager::help.css_example_title') }}</h4>

                    <h5>{{ trans('mining-manager::help.css_example_global') }}</h5>
                    <pre>{{ trans('mining-manager::help.css_example_global_code') }}</pre>

                    <h5>{{ trans('mining-manager::help.css_example_specific') }}</h5>
                    <pre>{{ trans('mining-manager::help.css_example_specific_code') }}</pre>

                    <h5>{{ trans('mining-manager::help.css_example_all') }}</h5>
                    <pre>{{ trans('mining-manager::help.css_example_all_code') }}</pre>

                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.css_where_to_add') }}:</strong> {{ trans('mining-manager::help.css_where_to_add_desc') }}
                    </div>
                </div>
            </div>

            {{-- Troubleshooting Section --}}
            <div id="troubleshooting" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-wrench"></i>
                        {{ trans('mining-manager::help.troubleshooting_guide') }}
                    </h3>
                    <p>{{ trans('mining-manager::help.troubleshooting_intro') }}</p>

                    <h4>{{ trans('mining-manager::help.common_issues') }}</h4>

                    <h5>{{ trans('mining-manager::help.issue_1_title') }}</h5>
                    <p>{{ trans('mining-manager::help.issue_1_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.issue_1_solution_1') }}</li>
                        <li>{{ trans('mining-manager::help.issue_1_solution_2') }}</li>
                        <li>{{ trans('mining-manager::help.issue_1_solution_3') }}</li>
                        <li><code>{{ trans('mining-manager::help.issue_1_solution_4') }}</code></li>
                    </ul>

                    <h5>{{ trans('mining-manager::help.issue_2_title') }}</h5>
                    <p>{{ trans('mining-manager::help.issue_2_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.issue_2_solution_1') }}</li>
                        <li><code>{{ trans('mining-manager::help.issue_2_solution_2') }}</code></li>
                        <li><code>{{ trans('mining-manager::help.issue_2_solution_3') }}</code></li>
                    </ul>

                    <h5>{{ trans('mining-manager::help.issue_3_title') }}</h5>
                    <p>{{ trans('mining-manager::help.issue_3_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.issue_3_solution_1') }}</li>
                        <li>{{ trans('mining-manager::help.issue_3_solution_2') }}</li>
                        <li>{{ trans('mining-manager::help.issue_3_solution_3') }}</li>
                    </ul>

                    <h5>{{ trans('mining-manager::help.issue_4_title') }}</h5>
                    <p>{{ trans('mining-manager::help.issue_4_desc') }}</p>
                    <ul>
                        <li>{{ trans('mining-manager::help.issue_4_solution_1') }}</li>
                        <li><code>{{ trans('mining-manager::help.issue_4_solution_2') }}</code></li>
                        <li><code>{{ trans('mining-manager::help.issue_4_solution_3') }}</code></li>
                    </ul>

                    <div class="info-box">
                        <i class="fas fa-life-ring"></i>
                        <strong>{{ trans('mining-manager::help.need_help') }}:</strong> {{ trans('mining-manager::help.support_message') }}
                    </div>
                </div>
            </div>

            {{-- Admin Diagnostics, for the only people who can open the page --}}
            @can('mining-manager.admin')
            <div id="admin-diagnostics" class="help-section">
                <div class="help-card">
                    <h3>
                        <i class="fas fa-stethoscope"></i>
                        {{ trans('mining-manager::help.admin_diagnostics') }}
                    </h3>
                    <p>Admins have a Diagnostic page for checking the plugin's health, following one account's tax from its mining to its bills, and testing notifications. Most of it only reads. Notification Testing sends real posts, Warm Cache fills the price cache, and the Moon Extractions check can record a fracture SeAT already has a notification for. Test Data writes fake records, so it belongs on a test install only.</p>

                    <h4>Where to find it</h4>
                    <p>The page is at <code>/mining-manager/diagnostic</code> on your SeAT. It is not in the menu, and only admins can open it, so only admins see this section.</p>
                    <div class="quick-links" style="margin-bottom: 15px;">
                        <a href="{{ route('mining-manager.diagnostic.index') }}" class="quick-link" style="padding: 10px;">
                            <i class="fas fa-stethoscope" style="font-size: 1rem; margin-bottom: 4px;"></i>
                            {{ trans('mining-manager::help.open_diagnostics') }}
                        </a>
                    </div>

                    <h4>What each tab does</h4>
                    <div class="table-responsive">
                        <table class="table table-sm" style="color: #d1d5db;">
                            <tbody>
                                <tr>
                                    <td style="width: 25%;"><strong>Health Checks</strong></td>
                                    <td>How the plugin is running right now: how fresh the daily summaries and the price cache are, the tax profiles, when each scheduled job last did anything, and how many rows each table holds. <em>Start here when something looks stale.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Master Test</strong></td>
                                    <td>Runs 39 checks over the whole install: the database tables, settings, Manager Core and Structure Manager, pricing, notifications, the schedule, the mining imports, moon notifications, ore classification, the tax pipeline, and payments and refunds. It only reads. <em>Run it after every update and every settings change.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>System Validation</strong></td>
                                    <td>Checks what is built into the plugin rather than stored: its ore type IDs, the SDE tables it needs, the SeAT version, and what it uses from Manager Core. Its Plugin Health Report card lists alerts reaching nobody and webhooks refusing messages, whether or not a webhook takes the report. <em>After updating SeAT or its SDE, or when an alert never arrives.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Settings Health</strong></td>
                                    <td>Every setting as the plugin reads it: which corporations are configured, which profile taxes whom, each profile's rates, moon ore choice, billing period and code prefix, and each settings row against where it belongs. <em>When a rate or a bill is not what you expected.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Data Integrity</strong></td>
                                    <td>Rows that cannot be right: unknown ore, zero quantities, negative tax, characters nobody knows, duplicate ledger rows, broken settings, balances that do not add up, and refunds whose balance is gone. <em>When two pages disagree about the same figures.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Tax Trace</strong></td>
                                    <td>One bill, or a character by name or ID over a tax period or a month: each daily summary with the profile that taxed the day, the same days worked out again now, the bills, and anything that does not add up. Download CSV saves it. It only reads. <em>When a member asks why their bill says what it does.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Notification Testing</strong></td>
                                    <td>Sends a sample of a notification to one webhook, fires one through the real pipeline to every webhook that takes it, or fires them all in turn. These are real posts. <em>After setting up or changing a webhook.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Tax Pipeline</strong></td>
                                    <td>Follows a month from the daily summaries to the tax, the payment codes, payment matching and overdue bills. <em>When a month's bills or payments look wrong.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Moon Extractions</strong></td>
                                    <td>Fracture detection, status changes, jackpot detection and values, for one extraction or the last five at a structure. If SeAT has a fracture notification the extraction has not picked up yet, it records the fracture, as opening the extraction does. <em>When an extraction shows the wrong status or value.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Theft Detection</strong></td>
                                    <td>The theft rules in force and who the next nightly run would take off the list. Give it a character and it says whether their mining would open an incident, and why. Nothing is recorded. <em>When someone was flagged, or was not, and you want to know why.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Event Lifecycle</strong></td>
                                    <td>Event status, participants and progress, for one event or all of them. <em>When an event's figures or status look wrong.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Analytics &amp; Reports</strong></td>
                                    <td>The dashboard figures, mining analytics and report figures for a date range. <em>When a chart or a report disagrees with the ledger.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Price Provider</strong></td>
                                    <td>Asks a price provider for prices and shows what came back, without switching the plugin over to it. <em>Before changing provider, or when prices look wrong.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Price Cache Health</strong></td>
                                    <td>How fresh the cached prices are. Warm Cache fetches prices into the cache, as the scheduled price update does. <em>When values show as zero or out of date.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Valuation Test</strong></td>
                                    <td>Values one ore and quantity step by step: the settings used, the price, the value and what each tax profile would charge on it. The price is asked for from your provider at that moment, so it can differ from what a ledger row was valued at; the trace says who gave it and lists the cached price beside it. It saves no prices, values or taxes. <em>When one ore's value looks wrong.</em></td>
                                </tr>
                                <tr>
                                    <td><strong>Test Data</strong> <span class="badge badge-danger ml-1">DEV</span></td>
                                    <td>Makes fake corporations, characters and mining for trying out tax settings, and removes them again. <em>Only on a test install, never one with real members.</em></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <h4>{{ trans('mining-manager::help.tax_trace_title') }}</h4>
                    <p>{{ trans('mining-manager::help.tax_trace_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.tax_trace_section_1') }}:</strong> {{ trans('mining-manager::help.tax_trace_section_1_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.tax_trace_section_2') }}:</strong> {{ trans('mining-manager::help.tax_trace_section_2_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.tax_trace_section_3') }}:</strong> {{ trans('mining-manager::help.tax_trace_section_3_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.tax_trace_section_4') }}:</strong> {{ trans('mining-manager::help.tax_trace_section_4_desc') }}</li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-info-circle"></i>
                        <strong>{{ trans('mining-manager::help.note') }}:</strong> {{ trans('mining-manager::help.tax_trace_note') }}
                    </div>

                    <h4>{{ trans('mining-manager::help.notif_test_title') }}</h4>
                    <p>{{ trans('mining-manager::help.notif_test_desc') }}</p>
                    <ul>
                        <li><strong>{{ trans('mining-manager::help.notif_test_preview') }}:</strong> {{ trans('mining-manager::help.notif_test_preview_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.notif_test_live') }}:</strong> {{ trans('mining-manager::help.notif_test_live_desc') }}</li>
                        <li><strong>{{ trans('mining-manager::help.notif_test_chain') }}:</strong> {{ trans('mining-manager::help.notif_test_chain_desc') }}</li>
                    </ul>
                    <div class="info-box">
                        <i class="fas fa-bolt"></i>
                        <strong>{{ trans('mining-manager::help.tip') }}:</strong> {{ trans('mining-manager::help.notif_test_chain_tip') }}
                    </div>
                </div>
            </div>
            @endcan

        </div>
    </div>

</div>

@push('javascript')
<script>
$(document).ready(function() {
    // Everything a search shows or hides: the boxes that sit straight inside a section.
    const searchable = '.help-section > .help-card, .help-section > .whats-new-box, .help-section > .recent-changes-box, .help-section > .warning-box';

    // Navigation
    $('.help-nav .nav-link').on('click', function(e) {
        e.preventDefault();

        const section = $(this).data('section');

        // Update nav
        $('.help-nav .nav-link').removeClass('active');
        $(this).addClass('active');

        // Update content
        $('.help-section').removeClass('active');
        $(`#${section}`).addClass('active');

        // Update URL hash
        window.location.hash = section;

        // Picking a section ends a search.
        $('#helpSearch').val('');
        $('.help-content').removeClass('help-searching');
        $(searchable).show();

        // Scroll to top of content
        $('.help-content').scrollTop(0);
    });

    // Load section from URL hash. A card's id opens the section holding it
    // and scrolls to the card, so other pages can link straight to one.
    if (window.location.hash) {
        const hash = window.location.hash.substring(1);
        const $nav = $('.help-nav .nav-link').filter(function () { return $(this).data('section') === hash; });

        if ($nav.length) {
            $nav.click();
        } else {
            const card = document.getElementById(hash);
            const section = card ? $(card).closest('.help-section').attr('id') : null;

            if (section) {
                $('.help-nav .nav-link').filter(function () { return $(this).data('section') === section; }).click();
                window.location.hash = hash;
                card.scrollIntoView();
            }
        }
    }

    // Links inside a section that open another section
    $('.help-content').on('click', 'a[data-section-link]', function(e) {
        e.preventDefault();
        $(`.help-nav .nav-link[data-section="${$(this).data('section-link')}"]`).click();
        window.scrollTo(0, 0);
    });

    // FAQ Accordion
    $('.faq-question').on('click', function() {
        $(this).closest('.faq-item').toggleClass('open');
    });

    // A missing plugin pulses a few times as it comes into view, then stays
    // marked. A section is hidden until it is picked, so each box waits
    // until it can be seen.
    if ('IntersectionObserver' in window) {
        const pulse = new IntersectionObserver(function(entries) {
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('eco-pulsing');
                    pulse.unobserve(entry.target);
                }
            });
        }, { threshold: 0.5 });
        document.querySelectorAll('.eco-pulse').forEach(function(el) {
            pulse.observe(el);
        });
    }

    // Search. Every section is searched, not only the open one.
    let searchTimeout;
    $('#helpSearch').on('input', function() {
        clearTimeout(searchTimeout);
        const query = $(this).val().toLowerCase();

        searchTimeout = setTimeout(() => {
            if (query.length < 2) {
                $('.help-content').removeClass('help-searching');
                $(searchable).show();
                return;
            }

            $('.help-content').addClass('help-searching');
            $(searchable).each(function() {
                $(this).toggle($(this).text().toLowerCase().includes(query));
            });
        }, 300);
    });
});
</script>
@endpush
@endsection
