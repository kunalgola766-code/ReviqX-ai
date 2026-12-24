<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * sidebar.php
 * Reusable sidebar navigation component for the Admin Console.
 */
$activeRoute = isset($_GET['route']) ? $_GET['route'] : 'admin/dashboard';

// Admin avatar initials
$rawAdminName = (string)($_SESSION['user']['name'] ?? 'Super Admin');
$adminName = htmlspecialchars(strcasecmp($rawAdminName, 'Platform Admin') === 0 ? 'Super Admin' : $rawAdminName, ENT_QUOTES, 'UTF-8');
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', trim($adminName)), 0, 2))));
?>

<style>
    /* Admin panel only */
    .layout-container:has(.admin-bar) {
        --admin-ink: var(--rx-navy);
        --admin-muted: var(--rx-deep-blue);
        --admin-surface: var(--rx-cloud-white);
        --admin-line: var(--rx-cloud-white);
        --admin-shadow: 0 2px 4px #141b3704, 0 9px 26px #2229500a;
        --admin-height: 76px;
        --admin-width: clamp(244px, 16vw, 300px);
        padding-top: var(--admin-height);
        background: var(--admin-surface);
        color: var(--admin-ink);
    }
    .admin-bar, .sidebar {
        font-family: var(--rx-font-body);
        background: white;
    }
    .admin-bar {
        position: fixed;
        inset: 0 0 auto;
        z-index: 100;
        display: flex;
        align-items: center;
        justify-content: space-between;
        height: var(--admin-height);
        padding: 0 clamp(16px, 2vw, 36px);
        border-bottom: 1px solid var(--admin-line);
        box-shadow: 0 4px 18px #161b410a;
    }
    .admin-bar a, .sidebar .sb-link {
        display: flex;
        align-items: center;
        text-decoration: none;
        color: var(--rx-deep-blue);
    }
    .sb-logo, .sb-logo > div:last-child, .sb-footer {
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .sb-logo-icon, .sb-avatar {
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        background: var(--admin-ink);
        border-radius: 11px;
    }
    .sb-logo-text { font-size: 1.12rem; font-weight: 700; letter-spacing: -.035em; }
    .sb-logo-sub, .sb-logout, .sb-live, .sb-avatar {
        color: var(--rx-deep-blue);
        background: var(--rx-cloud-white);
        border-radius: 30px;
        font-size: .74rem;
        font-weight: 600;
    }
    .sb-logo-sub { padding: 4px 10px; text-transform: uppercase; letter-spacing: .04em; }
    .sb-user-card { gap: 10px; text-align: right; line-height: 1.35; }
    .sb-user-name { font-size: .9rem; font-weight: 600; text-transform: uppercase; }
    .sb-user-role { font-size: .8rem; color: var(--rx-deep-blue); }
    .sb-user-details > div { max-width: 30vw; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
    .sb-user-card > svg { display: none; }
    .sb-logout, .sb-live { padding: 8px 16px; gap: 7px; font-size: .86rem; white-space: nowrap; }
    .sb-live svg { flex: none; }
    .sb-logout-icon { display: flex; }
    .sb-logout:hover, .sb-live:hover, .sb-user-card:hover .sb-avatar { background: var(--rx-ice-blue); }
    .sidebar {
        width: var(--admin-width);
        flex: none;
        position: sticky;
        top: var(--admin-height);
        align-self: flex-start;
        height: calc(100vh - var(--admin-height));
        padding: 0;
        border-right: 1px solid var(--admin-line);
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--rx-soft-blue) transparent;
    }
    .sb-menu { margin: 0; padding: 8px 12px 12px; list-style: none; }
    .sb-section-label {
        color: var(--rx-deep-blue);
        font-size: .73rem;
        text-transform: uppercase;
        font-weight: 600;
        letter-spacing: .055em;
        padding: 12px 10px 5px;
    }
    .sidebar .sb-link {
        font-size: .94rem;
        font-weight: 500;
        padding: 8px 10px;
        gap: 10px;
        min-height: 40px;
        margin: 1px 0;
        border-radius: 14px;
        transition: background .16s, color .16s;
    }
    .sb-icon { display: flex; color: var(--rx-deep-blue); flex: none; }
    .sb-icon svg { width: 17px; height: 17px; stroke-width: 1.7; }
    .sb-link:hover { background: var(--admin-surface); }
    .sb-item.active .sb-link {
        background: var(--admin-ink);
        color: white;
        box-shadow: 0 6px 16px #10153010;
    }
    .sb-item.active .sb-icon { color: white; }
    .sb-badge { margin-left: auto; background: #ffeef2; color: #b5224a; padding: 2px 7px; border-radius: 20px; font-size: .75rem; }

    .sidebar ~ .main-content {
        min-width: 0;
        background: var(--admin-surface);
        padding: clamp(20px, 1.65vw, 32px);
        --gray-900: var(--admin-ink);
        --gray-600: var(--admin-muted);
        --gray-200: var(--admin-line);
        --green-gradient: linear-gradient(var(--admin-ink),var(--admin-ink));
    }
    .main-content :is(.page-header-banner, .analytics-hero-banner) {
        background: transparent;
        border: 0;
        box-shadow: none;
        padding: 0;
        margin-bottom: 24px;
        flex-wrap: wrap;
        overflow: visible;
    }
    .main-content :is(.page-header-banner, .analytics-hero-banner)::before,
    .main-content :is(.header-banner-icon, .hero-icon-wrap, .decorative-circle) { display: none; }
    .main-content :is(.header-banner-info, .hero-titles) h1 {
        font-size: 1.42rem;
        letter-spacing: -.025em;
        color: var(--admin-ink);
    }
    .main-content :is(.header-subtitle, .hero-subtitle, .header-banner-info p) { color: var(--admin-muted); }
    .main-content :is(.section-card, .card, .metric-tile, .conv-card, .filter-control-card, .chart-card, .settings-card, .stat-card) {
        border-radius: 20px;
        border: 1px solid var(--admin-line);
        box-shadow: var(--admin-shadow);
    }
    .main-content :is(.metric-card, .metric-tile, .conv-card) { background: var(--rx-white); min-width: 0; }
    .main-content .metric-card {
        display: grid;
        grid-template-columns: 46px minmax(0, 1fr);
        grid-template-rows: auto auto auto;
        align-content: center;
        gap: 2px 14px;
        padding: 18px;
    }
    .main-content .metric-card .icon-box {
        grid-area: 1 / 1 / 4 / 2;
        align-self: center;
        width: 46px;
        height: 46px;
        margin: 0;
        border-radius: 15px;
        background: var(--rx-cloud-white) !important;
        color: var(--rx-deep-blue);
    }
    .main-content .metric-card:nth-child(4n+2) .icon-box { background: var(--rx-cloud-white) !important; color: var(--rx-deep-blue); }
    .main-content .metric-card:nth-child(4n+3) .icon-box { background: var(--rx-cloud-white) !important; color: var(--rx-deep-blue); }
    .main-content .metric-card:nth-child(4n) .icon-box { background: #fff7e5 !important; color: #df8207; }
    .metric-card .icon-box svg { stroke: currentColor; stroke-width: 1.75; }
    .main-content .metric-card .metric-value {
        grid-area: 1 / 2;
        background: none;
        -webkit-text-fill-color: var(--admin-ink);
        font-size: 1.42rem;
        line-height: 1.2;
        overflow-wrap: anywhere;
        margin: 0;
    }
    .main-content .metric-card .metric-label {
        grid-area: 2 / 2;
        color: var(--rx-deep-blue);
        font-size: .86rem;
        font-weight: 500;
        text-transform: none;
        letter-spacing: normal;
        margin: 0;
    }
    .main-content .metric-card .metric-sub { grid-area: 3 / 2; color: var(--rx-text-secondary); margin: 0; line-height: 1.35; }
    .main-content .metric-tile { align-items: center; padding: 18px; }
    .metric-tile .tile-body { display: flex; flex-direction: column; }
    .metric-tile .tile-val { order: -1; color: var(--admin-ink); }
    .main-content .day-filter-group, .main-content .tabs-container {
        background: var(--rx-cloud-white);
        padding: 5px !important;
        border: none !important;
        border-radius: 12px;
    }
    .main-content .day-pill-btn, .main-content .tab-btn {
        border: none !important;
        background: transparent !important;
        color: var(--rx-deep-blue) !important;
        margin: 0 !important;
        border-radius: 9px;
    }
    .main-content .day-pill-btn.active, .main-content .tab-btn.active {
        background: white !important;
        color: var(--admin-ink) !important;
        box-shadow: 0 2px 6px #171e4110;
    }
    @media (max-width: 850px) {
        .layout-container:has(.admin-bar) { --admin-height: 62px; flex-direction: column; }
        .sidebar { width: 100%; height: auto; z-index: 50; border-bottom: 1px solid var(--admin-line); }
        .sb-menu { display: flex; gap: 4px; overflow-x: auto; padding: 5px 10px; scrollbar-width: thin; }
        .sidebar .sb-link { white-space: nowrap; font-size: .85rem; min-height: 38px; padding: 8px 12px; gap: 8px; }
        .sb-section-label, .sb-user-details, .sb-logo-sub { display: none; }
        .sidebar ~ .main-content { padding: 16px; }
    }
    @media (max-width: 520px) {
        .sb-logo, .sb-footer { gap: 7px; }
        .sb-logout, .sb-live { padding: 7px 10px; }
        .main-content .metrics-grid { grid-template-columns: 1fr !important; }
    }
    @media (max-width: 380px) {
        .admin-bar { padding-inline: 10px; }
        .sb-logout-label { display: none; }
    }
</style>

<div class="admin-bar">
    <!-- Logo -->
    <a href="index.php?route=admin/dashboard" class="sb-logo" style="text-decoration:none;">
        <div class="sb-logo-icon">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
            </svg>
        </div>
        <div>
            <div class="sb-logo-text">Reviqx AI</div>
            <div class="sb-logo-sub">Super Admin Panel</div>
        </div>
    </a>

    <!-- Footer: Admin Account card and Logout -->
    <div class="sb-footer">
        <a href="<?php
echo htmlspecialchars(rtrim($config['app_url'], '/'), ENT_QUOTES, 'UTF-8'); ?>/?live=1" class="sb-live" title="View live website">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20"/></svg>
            Live
        </a>
        <a href="index.php?route=admin/account" class="sb-user-card <?php
echo ($activeRoute === 'admin/account') ? 'active' : ''; ?>" title="Admin Account Settings">
            <div class="sb-avatar"><?php
echo $initials; ?></div>
            <div class="sb-user-details">
                <div class="sb-user-name"><?php
echo $adminName; ?></div>
                <div class="sb-user-role"><?php
echo htmlspecialchars($_SESSION['user']['email'] ?? 'Admin Account', ENT_QUOTES, 'UTF-8'); ?></div>
            </div>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.65)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>

        <a href="index.php?route=logout" class="sb-logout" aria-label="Sign out" title="Sign out">
            <span class="sb-logout-icon">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            </span>
            <span class="sb-logout-label">Sign out</span>
        </a>
    </div>

</div>

<aside class="sidebar">
    <!-- All nav items in one menu -->
    <ul class="sb-menu">

        <li class="sb-section-label">Overview</li>
        <li class="sb-item <?php
echo ($activeRoute === 'admin/dashboard') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/dashboard" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                </span>
                <span class="sb-link-label">Dashboard</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/analytics') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/analytics" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                </span>
                <span class="sb-link-label">Analytics</span>
            </a>
        </li>

        <li class="sb-section-label">Customers</li>
        <li class="sb-item <?php
echo in_array($activeRoute, ['admin/stores', 'admin/users', 'admin/user-detail', 'admin/businesses', 'admin/business-detail'], true) ? 'active' : ''; ?>">
            <a href="index.php?route=admin/stores" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </span>
                <span class="sb-link-label">Stores</span>
            </a>
        </li>

        <li class="sb-section-label">Payments &amp; orders</li>
        <li class="sb-item <?php
echo ($activeRoute === 'admin/coupons') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/coupons" class="sb-link">
                <span class="sb-icon"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l9-9h8v8l-9 9-8-8z"/><circle cx="16" cy="7" r="1.5"/></svg></span>
                <span class="sb-link-label">Coupons</span>
            </a>
        </li>
        <li class="sb-item <?php
echo ($activeRoute === 'admin/payments') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/payments" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </span>
                <span class="sb-link-label">Payments</span>
            </a>
        </li>

        <?php
$pendingManualUpiCount = 0;
        if (isset($db) && method_exists($db, 'getPdo')) {
            try {
                require_once __DIR__ . '/../../modules/manual_upi/ManualUpiController.php';
                $pendingManualUpiCount = ManualUpiController::getPendingCount($db);
            } catch (\Throwable $e) {
                $pendingManualUpiCount = 0;
            }
        }
        ?>
        <li class="sb-item <?php
echo ($activeRoute === 'admin/manual-upi') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/manual-upi" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v7h-6"/></svg>
                </span>
                <span class="sb-link-label">Manual UPI Payments</span>
                <?php
if ($pendingManualUpiCount > 0): ?>
                    <span class="sb-badge"><?php
echo $pendingManualUpiCount; ?></span>
                <?php
endif; ?>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/payment-gateway') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/payment-gateway" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <span class="sb-link-label">Payment Gateway</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/referrals') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/referrals" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                </span>
                <span class="sb-link-label">Referrals</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/physical-orders') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/physical-orders" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </span>
                <span class="sb-link-label">Physical QR Orders</span>
            </a>
        </li>

        <li class="sb-section-label">Administration</li>
        <li class="sb-item <?php
echo ($activeRoute === 'admin/api-settings' || $activeRoute === 'admin/api-monitor') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/api-settings" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                </span>
                <span class="sb-link-label">API Settings</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/mails' || $activeRoute === 'admin/mail-debug') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/mails" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </span>
                <span class="sb-link-label">Mails</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/debug-center') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/debug-center" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                </span>
                <span class="sb-link-label">Debug Center</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/settings') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/settings" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83-2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </span>
                <span class="sb-link-label">Settings</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/database' || $activeRoute === 'admin/database-health') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/database" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/></svg>
                </span>
                <span class="sb-link-label">Database Health</span>
            </a>
        </li>

        <li class="sb-item <?php
echo ($activeRoute === 'admin/exports') ? 'active' : ''; ?>">
            <a href="index.php?route=admin/exports" class="sb-link">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                </span>
                <span class="sb-link-label">Export Data</span>
            </a>
        </li>

    </ul>
</aside>

<?php
global $db;
$hasRecentErrors = false;
$errorCount = 0;
$maxErrId = 0;
if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin' && isset($db)) {
    try {
        $pdo = $db->getPdo();
        if ($pdo) {
            // Count unresolved real system errors (excluding notices, informational logs, and throttles)
            $errQuery = "SELECT COUNT(*), COALESCE(MAX(id), 0) FROM debug_logs 
                         WHERE category IN ('Error', 'Exception', 'Critical', 'Fatal Error', 'DB Error', 'AI API Error', 'Sync Error')
                         AND (is_fixed IS NULL OR is_fixed = 0)
                         AND category NOT LIKE '%Notice%'
                         AND category NOT LIKE '%Info%'
                         AND message NOT LIKE '%Google Business%429%'
                         AND message NOT LIKE '%Google Business%403%'
                         AND message NOT LIKE '%active error cooldown%'
                         AND created_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)";
            $stmtErr = $pdo->query($errQuery);
            $rowErr = $stmtErr->fetch(PDO::FETCH_NUM);
            if ($rowErr) {
                $errorCount = (int)$rowErr[0];
                $maxErrId = (int)$rowErr[1];
                $hasRecentErrors = ($errorCount > 0);
            }
        }
    } catch (Exception $ex) {
        // fail silently
    }
}
?>
<?php
if ($hasRecentErrors && $errorCount > 0): ?>
<div class="admin-error-notification" id="admin-err-toast" data-max-error-id="<?php
echo $maxErrId; ?>" style="display: none; position: fixed; top: 1.25rem; right: 1.25rem; z-index: 9999; max-width: 380px; background: #FEF2F2; border: 1.5px solid #FEE2E2; border-left: 4px solid #EF4444; border-radius: 12px; padding: 1rem; box-shadow: 0 10px 25px rgba(239, 68, 68, 0.15); font-family: var(--rx-font-body); gap: 0.75rem; align-items: flex-start; animation: slideInRight 0.3s cubic-bezier(0.4, 0, 0.2, 1);">
    <div style="color: #EF4444; font-size: 1.2rem; line-height: 1; margin-top: 2px;">⚠️</div>
    <div style="flex: 1;">
        <div style="font-weight: 800; color: #991B1B; font-size: 0.85rem; margin-bottom: 0.15rem; text-transform: uppercase; letter-spacing: 0.03em;">System Errors Detected</div>
        <p style="font-size: 0.78rem; color: #B91C1C; margin: 0 0 0.5rem; line-height: 1.4; font-weight: 550;"><?php
echo $errorCount; ?> unresolved error(s) logged in the last 24 hours.</p>
        <a href="index.php?route=admin/debug-center" style="font-size: 0.76rem; font-weight: 700; color: #EF4444; text-decoration: none; display: inline-flex; align-items: center; gap: 0.25rem;">View in Debug Center &rarr;</a>
    </div>
    <button onclick="dismissAdminError(<?php
echo $maxErrId; ?>)" style="background: none; border: none; color: #F87171; cursor: pointer; padding: 0.2rem; font-size: 1.2rem; line-height: 1; margin-top: -4px;">&times;</button>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const toast = document.getElementById('admin-err-toast');
    if (toast) {
        const maxId = parseInt(toast.getAttribute('data-max-error-id') || '0');
        const dismissedId = parseInt(localStorage.getItem('dismissed_error_id') || '0');
        if (maxId > 0 && maxId > dismissedId) {
            toast.style.display = 'flex';
        }
    }
});

function dismissAdminError(maxId) {
    localStorage.setItem('dismissed_error_id', maxId);
    const toast = document.getElementById('admin-err-toast');
    if (toast) {
        toast.style.display = 'none';
    }
}
</script>
<style>
@keyframes slideInRight {
    from { transform: translateX(110%); opacity: 0; }
    to { transform: translateX(0); opacity: 1; }
}
</style>
<?php
endif; ?>
<?php
if (class_exists('Csrf')) { echo Csrf::renderClientScript(); } ?>
