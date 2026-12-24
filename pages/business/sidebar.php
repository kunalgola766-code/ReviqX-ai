<?php
/**
 * sidebar.php
 * Premium, collapsible sidebar navigation component for the Business Owner Console.
 * Restored original Google Green gradient theme (#6446df -> #2D9248 -> #1e6b32)
 * with refined left padding, single mini/large toggle, and optimized mobile UX.
 */
$activeRoute = isset($_GET['route']) ? $_GET['route'] : 'business/dashboard';

// User avatar initials
$storeDisplayName = trim($_SESSION['user']['name'] ?? '');
if ($storeDisplayName === '' || strcasecmp($storeDisplayName, 'Platform Admin') === 0) {
    $storeDisplayName = 'Store Admin';
}
$userName = htmlspecialchars($storeDisplayName, ENT_QUOTES, 'UTF-8');
$nameParts = preg_split('/\s+/', trim($userName));
$storeInitials = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    if (!empty($part)) {
        $storeInitials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
if (empty($storeInitials)) {
    $storeInitials = 'B';
}

global $db;
$ownerId = $_SESSION['user']['id'] ?? 0;
$currentUser = isset($user) && is_array($user) ? $user : ($db && $ownerId ? $db->getUserById($ownerId) : ($_SESSION['user'] ?? []));
$isSuspended = ($currentUser['status'] ?? '') === 'suspended';
$isExpired = ($currentUser['plan_status'] ?? '') === 'expired' || ($currentUser['status'] ?? '') === 'inactive' || $isSuspended;
$awaitingPayment = class_exists('AuthController') && AuthController::requiresInitialPayment($currentUser);
$currentPlanName = $currentUser['payment_plan'] ?? 'Free Trial';
$ownerStores = [];
try {
    $storeList = $db->getPdo()->prepare('SELECT id,business_name FROM businesses WHERE owner_id=? AND archived_at IS NULL ORDER BY id ASC');
    $storeList->execute([(int)$ownerId]);
    $ownerStores = $storeList->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $storeListError) {
    $ownerStores = [];
}
$activeBusinessId = (int)($_SESSION['active_business_id'] ?? ($ownerStores[0]['id'] ?? 0));
?>

<script>
    /* Prevent layout shift: apply mini sidebar state before render on desktop */
    (function() {
        try {
            if (window.innerWidth > 900 && localStorage.getItem('rf_business_sidebar_mini') === '1') {
                document.documentElement.classList.add('sb-mini-active');
            }
        } catch(e) {}
    })();
</script>

<style>
    /* ── Sidebar Shell (Original Color Theme) ── */
    .sidebar {
        width: 240px;
        min-height: 100vh;
        background: linear-gradient(165deg, var(--rx-navy), var(--rx-navy) 70%);
        border-right: none;
        display: flex;
        flex-direction: column;
        padding: 0;
        flex-shrink: 0;
        position: sticky;
        top: 0;
        height: 100vh;
        height: 100dvh;
        align-self: flex-start;
        overflow: hidden;
        overflow-x: hidden;
        scrollbar-width: none;
        font-family: var(--rx-font-body);
        transition: width 0.22s cubic-bezier(0.4, 0, 0.2, 1), transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        box-shadow: 2px 0 16px rgba(0, 0, 0, 0.1);
    }

    .sidebar::-webkit-scrollbar {
        display: none;
    }

    /* Ambient background shapes from original theme */
    .sidebar::before {
        content: '';
        position: absolute;
        top: -70px;
        right: -55px;
        width: 200px;
        height: 200px;
        background: rgba(255, 255, 255, 0.07);
        border-radius: 50%;
        pointer-events: none;
        z-index: 0;
    }

    .sidebar::after {
        content: '';
        position: absolute;
        bottom: -55px;
        left: -40px;
        width: 170px;
        height: 170px;
        background: rgba(0, 0, 0, 0.09);
        border-radius: 50%;
        pointer-events: none;
        z-index: 0;
    }

    /* ── Sidebar Header Area (With extra left padding) ── */
    .sb-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0.85rem 0.85rem 0.75rem 1.05rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        position: relative;
        z-index: 2;
        min-height: 52px;
        box-sizing: border-box;
    }

    .sb-logo {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        text-decoration: none;
        min-width: 0;
        flex: 1;
    }

    .sb-logo-icon {
        width: 30px;
        height: 30px;
        background: rgba(255, 255, 255, 0.22);
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, 0.28);
        backdrop-filter: blur(4px);
        box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
        transition: transform 0.15s ease;
    }

    .sb-logo:hover .sb-logo-icon {
        transform: scale(1.04);
    }

    .sb-logo-details {
        display: flex;
        flex-direction: column;
        min-width: 0;
        white-space: nowrap;
        overflow: hidden;
    }

    .sb-logo-text {
        font-size: 0.875rem;
        font-weight: 800;
        color: var(--rx-white);
        letter-spacing: -0.025em;
        line-height: 1.15;
    }

    .sb-logo-sub {
        font-size: 0.62rem;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.65);
        letter-spacing: 0.06em;
        text-transform: uppercase;
        margin-top: 1px;
    }

    /* ── Single Toggle Button (Desktop Mini / Large) ── */
    .sb-toggle-btn {
        background: rgba(255, 255, 255, 0.16);
        border: 1px solid rgba(255, 255, 255, 0.24);
        border-radius: 7px;
        width: 28px;
        height: 28px;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: var(--rx-white);
        transition: background 0.15s ease, transform 0.15s ease, border-color 0.15s ease;
        flex-shrink: 0;
        padding: 0;
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.08);
    }

    .sb-toggle-btn:hover {
        background: rgba(255, 255, 255, 0.28);
        border-color: rgba(255, 255, 255, 0.38);
        transform: scale(1.06);
    }

    .sb-toggle-icon {
        transition: transform 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .sb-icon-expand {
        display: none;
    }

    .sb-close-btn {
        display: none;
        background: rgba(255, 255, 255, 0.18);
        border: 1px solid rgba(255, 255, 255, 0.25);
        border-radius: 8px;
        width: 32px;
        height: 32px;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: var(--rx-white);
        margin-left: auto;
        transition: background 0.15s ease, transform 0.15s ease;
    }

    .sb-close-btn:active {
        transform: scale(0.92);
    }

    /* ── Warning & Notice Card ── */
    .sb-warning-card {
        background: rgba(239, 68, 68, 0.22);
        border: 1px solid rgba(254, 202, 202, 0.38);
        border-radius: 8px;
        margin: 0.5rem 0.65rem 0 1rem;
        padding: 0.5rem 0.6rem;
        text-align: center;
        color: var(--rx-white);
        position: relative;
        z-index: 1;
    }

    .sb-warning-mini {
        display: none;
        margin: 0.4rem auto 0;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        background: rgba(239, 68, 68, 0.35);
        border: 1px solid rgba(254, 202, 202, 0.45);
        align-items: center;
        justify-content: center;
        color: var(--rx-white);
        font-size: 0.9rem;
        text-decoration: none;
    }

    /* ── Section Dividers & Labels ── */
    .sb-section-label {
        font-size: 0.62rem;
        font-weight: 800;
        color: rgba(255, 255, 255, 0.7);
        text-transform: uppercase;
        letter-spacing: 0.1em;
        padding: 0.75rem 0.65rem 0.28rem 0.65rem;
        position: relative;
        z-index: 1;
        user-select: none;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .sb-section-label::after {
        content: '';
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, rgba(255, 255, 255, 0.22) 0%, rgba(255, 255, 255, 0.02) 100%);
    }

    .sb-section-divider {
        display: none;
        height: 1px;
        background: rgba(255, 255, 255, 0.12);
        margin: 0.4rem 0.6rem;
    }

    /* ── Nav Menu Container (Enhanced Left Padding) ── */
    .sb-menu {
        list-style: none;
        padding: 0.3rem 0.65rem 0.5rem 0.55rem;
        margin: 0;
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        scrollbar-width: none;
        position: relative;
        z-index: 1;
    }

    .sb-menu::-webkit-scrollbar {
        display: none;
    }

    /* ── Nav Item & Link ── */
    .sb-item {
        margin-bottom: 2px;
        position: relative;
    }

    .sb-link {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        padding: 0.42rem 0.65rem;
        border-radius: 8px;
        text-decoration: none;
        color: rgba(255, 255, 255, 0.82);
        font-size: 0.82rem;
        font-weight: 500;
        transition: background 0.15s ease, color 0.15s ease, transform 0.12s ease;
        position: relative;
        outline: none;
    }

    .sb-link:hover {
        background: rgba(255, 255, 255, 0.13);
        color: var(--rx-white);
        transform: translateX(2px);
    }

    .sb-link:hover .sb-icon {
        background: rgba(255, 255, 255, 0.22);
        color: var(--rx-white);
        transform: scale(1.05);
    }

    .sb-item.active .sb-link {
        background: var(--rx-deep-blue);
        color: var(--rx-white);
        font-weight: 700;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.12);
    }

    .sb-item.active .sb-icon {
        background: rgba(255, 255, 255, 0.28);
        color: var(--rx-white);
        box-shadow: 0 1px 4px rgba(0, 0, 0, 0.1);
    }

    .sb-item.active .sb-link::before {
        content: '';
        position: absolute;
        left: 0;
        top: 20%;
        bottom: 20%;
        width: 3px;
        background: var(--rx-white);
        border-radius: 0 3px 3px 0;
    }

    /* ── Icon ── */
    .sb-icon {
        width: 27px;
        height: 27px;
        border-radius: 7px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        background: rgba(255, 255, 255, 0.11);
        color: rgba(255, 255, 255, 0.85);
        font-size: 0.85rem;
        transition: background 0.15s ease, color 0.15s ease, transform 0.15s ease;
    }

    .sb-link-label {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.25;
    }

    /* ── Badges ── */
    .sb-badge {
        margin-left: auto;
        font-size: 0.58rem;
        font-weight: 700;
        padding: 0.08rem 0.4rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.2);
        color: var(--rx-white);
        letter-spacing: 0.02em;
        border: 1px solid rgba(255, 255, 255, 0.26);
        line-height: 1.2;
    }

    .sb-badge.gold {
        background: rgba(251, 188, 5, 0.26);
        border-color: rgba(251, 188, 5, 0.5);
        color: #FEF08A;
    }

    /* ── Footer / User Area (With Left Padding) ── */
    .sb-footer {
        padding: 0.6rem 0.65rem 0.7rem 0.95rem;
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        position: relative;
        z-index: 2;
        flex-shrink: 0;
        margin-top: auto;
        box-sizing: border-box;
    }

    .sb-user-card {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.4rem 0.55rem;
        border-radius: 8px;
        background: rgba(255, 255, 255, 0.09);
        margin-bottom: 0.35rem;
        text-decoration: none;
        transition: background 0.15s ease, transform 0.12s ease;
    }
    .sb-store-switcher { position: relative; z-index: 2; margin: 0.6rem 0.8rem; padding: 0.65rem; border: 1px solid rgba(255,255,255,.18); border-radius: 10px; color: var(--rx-white); }
    .sb-store-switcher label { display:block; margin-bottom:.35rem; font-size:.7rem; font-weight:700; opacity:.8; }
    .sb-store-switcher select { width:100%; min-width:0; border:1px solid rgba(255,255,255,.25); border-radius:7px; padding:.45rem; background:#fff; color:#071a36; font:inherit; font-size:.75rem; }

    .sb-user-card:hover {
        background: rgba(255, 255, 255, 0.17);
        transform: translateX(1px);
    }

    .sb-avatar {
        width: 27px;
        height: 27px;
        border-radius: 7px;
        background: rgba(255, 255, 255, 0.22);
        color: var(--rx-white);
        font-weight: 800;
        font-size: 0.74rem;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        border: 1px solid rgba(255, 255, 255, 0.3);
    }

    .sb-user-details {
        min-width: 0;
        flex: 1;
    }

    .sb-user-name {
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--rx-white);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.2;
    }

    .sb-user-role {
        font-size: 0.58rem;
        color: rgba(255, 255, 255, 0.65);
        text-transform: uppercase;
        letter-spacing: 0.04em;
        line-height: 1.2;
    }

    .sb-logout {
        display: flex;
        align-items: center;
        gap: 0.55rem;
        padding: 0.38rem 0.6rem;
        border-radius: 7px;
        font-size: 0.8rem;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.74);
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease;
        width: 100%;
        box-sizing: border-box;
    }

    .sb-logout:hover {
        background: rgba(255, 255, 255, 0.14);
        color: #fecaca;
    }

    .sb-admin-switch-btn {
        width: 100%;
        font-size: 0.74rem;
        padding: 0.38rem 0;
        text-decoration: none;
        background: var(--rx-steel-blue);
        color: var(--rx-white);
        font-weight: 700;
        border-radius: 6px;
        display: flex;
        justify-content: center;
        align-items: center;
        gap: 0.3rem;
        margin-bottom: 0.35rem;
        transition: background 0.15s ease;
    }

    .sb-admin-switch-btn:hover {
        background: var(--rx-steel-blue);
    }

    /* ══════════════════════════════════════════════════
       MINI SIDEBAR STYLES (Desktop Only: width > 900px)
       ══════════════════════════════════════════════════ */
    @media (min-width: 901px) {
        html.sb-mini-active .sidebar,
        .sidebar.mini {
            width: 68px !important;
        }

        html.sb-mini-active .sidebar .sb-header,
        .sidebar.mini .sb-header {
            flex-direction: column;
            align-items: center;
            padding: 0.7rem 0.35rem 0.55rem;
            gap: 0.45rem;
        }

        html.sb-mini-active .sidebar .sb-logo,
        .sidebar.mini .sb-logo {
            justify-content: center;
            width: 100%;
        }

        html.sb-mini-active .sidebar .sb-logo-details,
        .sidebar.mini .sb-logo-details {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-toggle-btn,
        .sidebar.mini .sb-toggle-btn {
            width: 26px;
            height: 26px;
            margin: 0 auto;
        }

        html.sb-mini-active .sidebar .sb-icon-collapse,
        .sidebar.mini .sb-icon-collapse {
            display: none;
        }

        html.sb-mini-active .sidebar .sb-icon-expand,
        .sidebar.mini .sb-icon-expand {
            display: block;
        }

        html.sb-mini-active .sidebar .sb-section-label,
        .sidebar.mini .sb-section-label {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-section-divider,
        .sidebar.mini .sb-section-divider {
            display: block !important;
        }

        html.sb-mini-active .sidebar .sb-link-label,
        .sidebar.mini .sb-link-label {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-badge,
        .sidebar.mini .sb-badge {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-menu,
        .sidebar.mini .sb-menu {
            padding-left: 0.4rem !important;
            padding-right: 0.4rem !important;
        }

        html.sb-mini-active .sidebar .sb-link,
        .sidebar.mini .sb-link {
            justify-content: center;
            padding: 0.45rem 0;
            gap: 0;
        }

        html.sb-mini-active .sidebar .sb-icon,
        .sidebar.mini .sb-icon {
            margin: 0 auto;
        }

        html.sb-mini-active .sidebar .sb-item.active .sb-link::before,
        .sidebar.mini .sb-item.active .sb-link::before {
            left: 2px;
            top: 15%;
            bottom: 15%;
            width: 3px;
        }

        html.sb-mini-active .sidebar .sb-warning-card,
        .sidebar.mini .sb-warning-card {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-warning-mini,
        .sidebar.mini .sb-warning-mini {
            display: flex !important;
        }

        html.sb-mini-active .sidebar .sb-footer,
        .sidebar.mini .sb-footer {
            padding: 0.5rem 0.3rem 0.55rem;
        }

        html.sb-mini-active .sidebar .sb-user-card,
        .sidebar.mini .sb-user-card {
            justify-content: center;
            padding: 0.35rem 0;
        }

        html.sb-mini-active .sidebar .sb-user-details,
        .sidebar.mini .sb-user-details,
        html.sb-mini-active .sidebar .sb-user-card svg:last-child,
        .sidebar.mini .sb-user-card svg:last-child {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-logout,
        .sidebar.mini .sb-logout {
            justify-content: center;
            padding: 0.35rem 0;
        }

        html.sb-mini-active .sidebar .sb-logout span,
        .sidebar.mini .sb-logout span {
            display: none !important;
        }

        html.sb-mini-active .sidebar .sb-admin-switch-btn span,
        .sidebar.mini .sb-admin-switch-btn span {
            display: none !important;
        }
    }

    /* ── Global Floating Tooltip for Mini Sidebar ── */
    .sb-global-tooltip {
        position: fixed;
        background: var(--rx-navy);
        color: var(--rx-white);
        font-size: 0.73rem;
        font-weight: 600;
        padding: 0.3rem 0.6rem;
        border-radius: 6px;
        pointer-events: none;
        white-space: nowrap;
        z-index: 99999;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.28);
        border: 1px solid rgba(255, 255, 255, 0.12);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-50%) translateX(-4px);
        transition: opacity 0.12s ease, transform 0.12s ease;
    }

    .sb-global-tooltip.show {
        opacity: 1;
        visibility: visible;
        transform: translateY(-50%) translateX(0);
    }

    .sb-global-tooltip::before {
        content: '';
        position: absolute;
        right: 100%;
        top: 50%;
        transform: translateY(-50%);
        border: 4px solid transparent;
        border-right-color: var(--rx-navy);
    }

    /* ══════════════════════════════════════════════════
       OPTIMIZED MOBILE DRAWER & TOUCH EXPERIENCE (<= 900px)
       ══════════════════════════════════════════════════ */
    .mobile-admin-header {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        height: 56px;
        background: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--rx-border);
        z-index: 990;
        padding: 0 1rem;
        align-items: center;
        justify-content: space-between;
        box-shadow: 0 1px 6px rgba(0, 0, 0, 0.05);
    }

    .hamburger-btn {
        background: none;
        border: none;
        cursor: pointer;
        padding: 0.45rem;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--rx-navy);
        border-radius: 8px;
        transition: background 0.15s ease, transform 0.1s ease;
        -webkit-tap-highlight-color: transparent;
    }

    .hamburger-btn:active {
        background: var(--rx-cloud-white);
        transform: scale(0.92);
    }

    .sidebar-overlay {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(0, 0, 0, 0.52);
        backdrop-filter: blur(4px);
        -webkit-backdrop-filter: blur(4px);
        z-index: 9998;
        opacity: 0;
        transition: opacity 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        -webkit-tap-highlight-color: transparent;
    }

    .sidebar-overlay.open {
        display: block;
        opacity: 1;
    }

    @media (max-width: 900px) {
        .mobile-admin-header {
            display: flex;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 275px !important;
            max-width: 84vw;
            height: 100vh;
            height: 100dvh;
            z-index: 10000;
            transform: translateX(-100%);
            box-shadow: 4px 0 28px rgba(0, 0, 0, 0.32);
            -webkit-overflow-scrolling: touch;
        }

        .sidebar.open {
            transform: translateX(0);
        }

        /* Mobile drawer header */
        .sidebar .sb-header {
            padding: 1rem 0.95rem 0.85rem 1.15rem !important;
        }

        .sidebar .sb-logo-details {
            display: flex !important;
        }

        .sidebar .sb-section-label {
            display: flex !important;
            padding: 0.85rem 0.85rem 0.28rem 0.85rem !important;
            font-size: 0.64rem !important;
            color: rgba(255, 255, 255, 0.75) !important;
        }

        .sidebar .sb-section-divider {
            display: none !important;
        }

        .sidebar .sb-link-label {
            display: block !important;
            font-size: 0.86rem !important;
        }

        .sidebar .sb-badge {
            display: inline-block !important;
        }

        .sidebar .sb-menu {
            padding: 0.4rem 0.85rem 1.25rem 1.1rem !important;
        }

        /* Comfortable touch targets on mobile (min 42px touch height) */
        .sidebar .sb-link {
            justify-content: flex-start !important;
            padding: 0.52rem 0.75rem !important;
            gap: 0.7rem !important;
            border-radius: 9px !important;
            min-height: 42px;
            box-sizing: border-box;
            -webkit-tap-highlight-color: transparent;
        }

        .sidebar .sb-link:active {
            transform: scale(0.98);
        }

        .sidebar .sb-icon {
            width: 28px !important;
            height: 28px !important;
        }

        .sidebar .sb-user-card {
            padding: 0.5rem 0.7rem !important;
            border-radius: 9px !important;
            min-height: 44px;
        }

        .sidebar .sb-user-details,
        .sidebar .sb-user-card svg:last-child {
            display: block !important;
        }

        .sidebar .sb-footer {
            padding: 0.7rem 0.85rem 0.9rem 1.1rem !important;
        }

        .sidebar .sb-logout {
            padding: 0.48rem 0.75rem !important;
            min-height: 42px;
        }

        .sidebar .sb-logout span {
            display: inline !important;
        }

        .sidebar .sb-toggle-btn {
            display: none !important; /* Hide mini toggle on mobile drawer */
        }

        .sidebar .sb-close-btn {
            display: flex !important;
        }

        .layout-container {
            flex-direction: column !important;
        }

        .main-content {
            margin-top: 56px !important;
            padding: 1.15rem 0.95rem !important;
            padding-bottom: 80px !important;
        }

        body {
            padding-bottom: 68px !important;
        }

        .wa-float-btn {
            bottom: 74px !important;
            right: 16px !important;
        }

        .wa-float-tooltip {
            bottom: 130px !important;
            right: 16px !important;
        }
    }

    /* ── Sticky Mobile Footer Menu ── */
    .rf-mobile-footer {
        display: none;
    }

    @media (max-width: 900px) {
        .rf-mobile-footer {
            display: flex;
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 58px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-top: 1px solid var(--rx-ice-blue);
            box-shadow: 0 -3px 12px rgba(0, 0, 0, 0.06);
            z-index: 9980;
            align-items: center;
            justify-content: space-around;
            padding: 0 4px;
            padding-bottom: max(4px, env(safe-area-inset-bottom, 0px));
            box-sizing: border-box;
        }

        .rf-mobile-footer-item {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            text-decoration: none;
            color: var(--rx-text-secondary);
            font-size: 0.65rem;
            font-weight: 600;
            padding: 5px 2px;
            transition: color 0.15s ease;
            position: relative;
            -webkit-tap-highlight-color: transparent;
        }

        .rf-mobile-footer-item svg {
            width: 20px;
            height: 20px;
            stroke: currentColor;
            stroke-width: 2.2;
            transition: transform 0.15s ease, stroke 0.15s ease;
        }

        .rf-mobile-footer-item.active {
            color: var(--rx-deep-blue);
            font-weight: 700;
        }

        .rf-mobile-footer-item.active svg {
            stroke: var(--rx-deep-blue);
        }

        .rf-mobile-footer-item.active::after {
            content: '';
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 24px;
            height: 3px;
            background: var(--rx-deep-blue);
            border-radius: 0 0 3px 3px;
        }
    }
    .sidebar .sb-menu { padding-top: 18px; }
    .sidebar .sb-item { margin-bottom: 5px; }
    .sidebar ~ .main-content { min-width: 0; background: var(--rx-cloud-white); }
    .owner-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
    .owner-actions a, .owner-button {
        display: inline-flex; align-items: center; justify-content: center; gap: 9px;
        padding: 11px 17px; border-radius: 12px; background: var(--rx-deep-blue); color: white;
        text-decoration: none; font-size: 14px; font-weight: 600;
    }
    .owner-actions a:hover, .owner-button:hover { background: var(--rx-deep-blue); color: white; }
    .owner-stats { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: 14px; margin: 0 0 22px; }
    .owner-stat, .owner-panel {
        background: white; border: 1px solid var(--rx-ice-blue); border-radius: 18px;
        padding: clamp(16px,2vw,26px); box-shadow: 0 5px 16px #15174205;
    }
    .owner-stat { display: grid; align-content: start; gap: 7px; font-size: 14px; color: var(--rx-deep-blue); }
    .owner-stat strong { font-size: clamp(24px,2.4vw,36px); color: var(--rx-navy); line-height: 1.2; }
    .owner-stat small { color: var(--rx-text-secondary); font-size: 12px; }
    @media(max-width: 1080px) {
        .owner-stats { grid-template-columns: repeat(2,minmax(0,1fr)); gap: 10px; }
    }
    @media(max-width: 768px) {
        .rf-mobile-footer-item { flex: 1; min-width: 0; padding-inline: 1px; text-align: center; line-height: 1.1; }
        .rf-mobile-footer-item span { font-size: 10px; }
    }
</style>

<aside class="sidebar" id="businessSidebar">

    <!-- Header area with Logo and Single Toggle Button -->
    <div class="sb-header">
        <a href="index.php?route=business/dashboard" class="sb-logo" title="Reviqx AI - Store Admin">
            <div class="sb-logo-icon">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                </svg>
            </div>
            <div class="sb-logo-details">
                <div class="sb-logo-text">Reviqx <span style="color:var(--rx-white); font-weight:900;">AI</span></div>
                <div class="sb-logo-sub">Store Admin</div>
            </div>
        </a>

        <!-- Desktop Mini / Large Toggle Button -->
        <button type="button" class="sb-toggle-btn" id="sbToggleBtn" onclick="toggleMiniSidebar()" data-tooltip="Toggle Mini Sidebar" title="Toggle Mini Sidebar" aria-label="Toggle Mini Sidebar">
            <!-- Collapse Icon (shows when large) -->
            <svg class="sb-toggle-icon sb-icon-collapse" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="15 18 9 12 15 6"></polyline>
            </svg>
            <!-- Expand Icon (shows when mini) -->
            <svg class="sb-toggle-icon sb-icon-expand" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="9 18 15 12 9 6"></polyline>
            </svg>
        </button>

        <!-- Mobile Drawer Close Button -->
        <button type="button" class="sb-close-btn" onclick="toggleSidebar()" aria-label="Close Sidebar">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>

    <!-- Account Warning Banner (If Suspended / Expired) -->
    <?php if ($awaitingPayment): ?>
        <div class="sb-warning-card"><strong>Payment required</strong><p>Complete checkout to activate your store.</p></div>
    <?php elseif ($isSuspended): ?>
    <div class="sb-warning-card">
        <div style="font-size: 0.72rem; font-weight: 800; color: #fecaca; text-transform: uppercase;">⚠️ Account Suspended</div>
        <p style="font-size: 0.67rem; margin: 0.15rem 0 0.4rem; opacity: 0.9;">Features locked.</p>
        <a href="index.php?route=business/billing" style="background: var(--rx-white); color: #DC2626; font-size: 0.7rem; padding: 0.3rem 0.5rem; font-weight: 800; border-radius: 6px; display: block; text-decoration: none;">Upgrade Plan</a>
    </div>
    <a href="index.php?route=business/billing" class="sb-warning-mini" data-tooltip="⚠️ Account Suspended - Upgrade Plan" title="⚠️ Account Suspended - Upgrade Plan">⚠️</a>
    <?php elseif ($isExpired): ?>
    <div class="sb-warning-card">
        <div style="font-size: 0.72rem; font-weight: 800; color: #fecaca; text-transform: uppercase;">⚠️ Plan Expired</div>
        <p style="font-size: 0.67rem; margin: 0.15rem 0 0.4rem; opacity: 0.9;">Features locked.</p>
        <a href="index.php?route=business/billing" style="background: var(--rx-white); color: #DC2626; font-size: 0.7rem; padding: 0.3rem 0.5rem; font-weight: 800; border-radius: 6px; display: block; text-decoration: none;">Upgrade Plan</a>
    </div>
    <a href="index.php?route=business/billing" class="sb-warning-mini" data-tooltip="⚠️ Plan Expired - Upgrade Plan" title="⚠️ Plan Expired - Upgrade Plan">⚠️</a>
    <?php endif; ?>

    <!-- Nav List with Logical Sections & Refined Spacing -->
    <ul class="sb-menu">
        <li class="sb-item <?php echo ($activeRoute === 'business/dashboard') ? 'active' : ''; ?>">
            <a href="index.php?route=business/dashboard" class="sb-link" data-tooltip="Dashboard" title="Dashboard">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                </span>
                <span class="sb-link-label">Dashboard</span>
            </a>
        </li>
        <li class="sb-item <?php echo ($activeRoute === 'business/analytics') ? 'active' : ''; ?>">
            <a href="index.php?route=business/analytics" class="sb-link" data-tooltip="Analytics" title="Analytics">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                </span>
                <span class="sb-link-label">Analytics</span>
            </a>
        </li>
        <li class="sb-item <?php echo (in_array($activeRoute, ['business/profile', 'business/qr'], true)) ? 'active' : ''; ?>">
            <a href="index.php?route=business/profile" class="sb-link" data-tooltip="Review Settings" title="Review Settings">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </span>
                <span class="sb-link-label">Review Settings</span>
            </a>
        </li>
        <li class="sb-item <?php echo (in_array($activeRoute, ['business/billing', 'business/plan-payment'], true)) ? 'active' : ''; ?>">
            <a href="index.php?route=business/billing" class="sb-link" data-tooltip="Payment" title="Payment">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                </span>
                <span class="sb-link-label">Payment</span>
                
            </a>
        </li>
        <li class="sb-item <?php echo ($activeRoute === 'business/settings') ? 'active' : ''; ?>">
            <a href="index.php?route=business/settings" class="sb-link" data-tooltip="Settings" title="Settings">
                <span class="sb-icon">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1 2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                </span>
                <span class="sb-link-label">Settings</span>
            </a>
        </li>
    </ul>

    <?php if (count($ownerStores) > 1): ?>
        <form method="post" action="index.php?route=business/select-store" class="sb-store-switcher">
            <?= Csrf::inputField() ?>
            <label for="sbStoreSelect">Your stores</label>
            <select id="sbStoreSelect" name="store_id" onchange="this.form.submit()">
                <?php foreach ($ownerStores as $storeOption): ?>
                    <option value="<?= (int)$storeOption['id'] ?>" <?= (int)$storeOption['id']===$activeBusinessId?'selected':'' ?>><?= htmlspecialchars((string)$storeOption['business_name'],ENT_QUOTES,'UTF-8') ?></option>
                <?php endforeach ?>
            </select>
        </form>
    <?php endif ?>

    <!-- Footer: User card and Logout -->
    <div class="sb-footer">
        <a href="index.php?route=business/settings" class="sb-user-card" data-tooltip="Profile Settings (<?php echo $userName; ?>)" title="Open Profile Settings">
            <div class="sb-avatar"><?php echo $storeInitials; ?></div>
            <div class="sb-user-details">
                <div class="sb-user-name"><?php echo $userName; ?></div>
                <div class="sb-user-role"><?= $storeDisplayName === 'Store Admin' ? 'Profile settings' : 'Store Admin' ?></div>
            </div>
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.6)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
        </a>

        <?php if (isset($_SESSION['original_admin'])): ?>
            <a href="index.php?route=admin/switch-back" class="sb-admin-switch-btn" data-tooltip="Switch Back to Admin" title="Switch Back to Admin">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <span>Back to Super Admin</span>
            </a>
        <?php endif; ?>

        <a href="index.php?route=logout" class="sb-logout" data-tooltip="Sign out" title="Sign out">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
            <span>Sign out</span>
        </a>
    </div>

</aside>

<!-- Floating Tooltip Element (Used by Mini Sidebar Hover) -->
<div id="sbGlobalTooltip" class="sb-global-tooltip" role="tooltip"></div>

<!-- Mobile Header Banner -->
<div class="mobile-admin-header">
    <button class="hamburger-btn" onclick="toggleSidebar()" aria-label="Toggle Navigation">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="4" y1="12" x2="20" y2="12"></line>
            <line x1="4" y1="6" x2="20" y2="6"></line>
            <line x1="4" y1="18" x2="20" y2="18"></line>
        </svg>
    </button>
    <div style="display: flex; align-items: center; gap: 0.45rem;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6446df" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
        </svg>
        <span style="font-weight: 800; color: var(--rx-navy); font-size: 0.95rem;">Reviqx <span style="color: var(--rx-deep-blue);">AI</span></span>
    </div>
    <a href="index.php?route=business/settings" aria-label="Profile and settings" title="Profile and settings" <?= $activeRoute === 'business/settings' ? 'aria-current="page"' : '' ?> style="width: 36px; height: 36px; border-radius: 50%; background: var(--rx-deep-blue); color: var(--rx-white); display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 800; text-decoration: none;">
        <?php echo $storeInitials; ?>
    </a>
</div>

<!-- Sidebar Overlay for Mobile Drawer -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- Sticky Footer Mobile Menu -->
<nav class="rf-mobile-footer" aria-label="Mobile Navigation">
    <a href="index.php?route=business/dashboard" class="rf-mobile-footer-item <?php echo ($activeRoute === 'business/dashboard') ? 'active' : ''; ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
        <span>Dashboard</span>
    </a>
    <a href="index.php?route=business/analytics" class="rf-mobile-footer-item <?php echo ($activeRoute === 'business/analytics') ? 'active' : ''; ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
        <span>Analytics</span>
    </a>
    <a href="index.php?route=business/profile" class="rf-mobile-footer-item <?php echo ($activeRoute === 'business/profile') ? 'active' : ''; ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
        <span>Review Settings</span>
    </a>
    <a href="index.php?route=business/billing" class="rf-mobile-footer-item <?php echo (in_array($activeRoute, ['business/billing', 'business/plan-payment'], true)) ? 'active' : ''; ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
        <span>Payment</span>
    </a>
    <a href="index.php?route=business/qr" class="rf-mobile-footer-item <?= $activeRoute === 'business/qr' ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linejoin="round" aria-hidden="true">
            <path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM21 14v7h-7"/>
        </svg>
        <span>Review QR</span>
    </a>
</nav>

<!-- Toggle Sidebar Menu & Mini Toggle Scripts -->
<script>
    /**
     * Mobile Drawer Toggle
     */
    function toggleSidebar() {
        const sidebar = document.getElementById('businessSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        
        if (sidebar && overlay) {
            const isOpen = sidebar.classList.contains('open');
            
            if (!isOpen) {
                sidebar.classList.add('open');
                overlay.classList.add('open');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.remove('open');
                overlay.classList.remove('open');
                document.body.style.overflow = '';
            }
        }
    }

    /**
     * Desktop Mini vs Large Sidebar Toggle (Single Button)
     */
    function toggleMiniSidebar() {
        const sidebar = document.getElementById('businessSidebar');
        const toggleBtn = document.getElementById('sbToggleBtn');
        if (!sidebar) return;

        const isCurrentlyMini = sidebar.classList.contains('mini') || document.documentElement.classList.contains('sb-mini-active');
        
        if (isCurrentlyMini) {
            // Expand to Large Sidebar
            sidebar.classList.remove('mini');
            document.documentElement.classList.remove('sb-mini-active');
            try { localStorage.setItem('rf_business_sidebar_mini', '0'); } catch(e) {}
            if (toggleBtn) {
                toggleBtn.setAttribute('title', 'Collapse to Mini Sidebar');
                toggleBtn.setAttribute('data-tooltip', 'Collapse to Mini Sidebar');
            }
        } else {
            // Collapse to Mini Sidebar
            sidebar.classList.add('mini');
            document.documentElement.classList.add('sb-mini-active');
            try { localStorage.setItem('rf_business_sidebar_mini', '1'); } catch(e) {}
            if (toggleBtn) {
                toggleBtn.setAttribute('title', 'Expand to Large Sidebar');
                toggleBtn.setAttribute('data-tooltip', 'Expand to Large Sidebar');
            }
        }
    }

    /**
     * Initialize Floating Tooltips on Hover in Mini Mode & Mobile Touch Gestures
     */
    (function initSidebarInteractions() {
        const tooltip = document.getElementById('sbGlobalTooltip');
        const sidebar = document.getElementById('businessSidebar');
        const overlay = document.getElementById('sidebarOverlay');
        if (!sidebar) return;

        // Apply initial class on sidebar if root has sb-mini-active
        if (document.documentElement.classList.contains('sb-mini-active')) {
            sidebar.classList.add('mini');
            const toggleBtn = document.getElementById('sbToggleBtn');
            if (toggleBtn) {
                toggleBtn.setAttribute('title', 'Expand to Large Sidebar');
                toggleBtn.setAttribute('data-tooltip', 'Expand to Large Sidebar');
            }
        }

        // Hover tooltips for desktop mini mode
        if (tooltip) {
            const hoverElements = sidebar.querySelectorAll('.sb-link, .sb-user-card, .sb-logout, .sb-admin-switch-btn, .sb-warning-mini, .sb-toggle-btn');
            
            hoverElements.forEach(el => {
                el.addEventListener('mouseenter', function() {
                    if (window.innerWidth <= 900) return;
                    const isMini = sidebar.classList.contains('mini') || document.documentElement.classList.contains('sb-mini-active');
                    if (!isMini) return;

                    const text = this.getAttribute('data-tooltip') || this.getAttribute('title');
                    if (!text) return;

                    tooltip.textContent = text;
                    const rect = this.getBoundingClientRect();
                    tooltip.style.top = (rect.top + rect.height / 2) + 'px';
                    tooltip.style.left = (rect.right + 10) + 'px';
                    tooltip.classList.add('show');
                });

                el.addEventListener('mouseleave', function() {
                    tooltip.classList.remove('show');
                });
            });
        }

        // Close mobile sidebar automatically when any navigation link is clicked
        sidebar.querySelectorAll('.sb-link, .sb-user-card, .sb-logout').forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
                    toggleSidebar();
                }
            });
        });

        // Swipe left to close mobile drawer
        let touchStartX = 0;
        let touchCurrentX = 0;

        sidebar.addEventListener('touchstart', function(e) {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
                touchStartX = e.touches[0].clientX;
            }
        }, { passive: true });

        sidebar.addEventListener('touchmove', function(e) {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
                touchCurrentX = e.touches[0].clientX;
            }
        }, { passive: true });

        sidebar.addEventListener('touchend', function() {
            if (window.innerWidth <= 900 && sidebar.classList.contains('open')) {
                // If swiped left by more than 50px, close drawer
                if (touchStartX > 0 && touchCurrentX > 0 && (touchStartX - touchCurrentX > 50)) {
                    toggleSidebar();
                }
                touchStartX = 0;
                touchCurrentX = 0;
            }
        }, { passive: true });
    })();
</script>

<?php
// Global WhatsApp Support Widget loader for Business Panel
global $db, $config;
$waEnabled = '0'; 
$waNumber = ''; 
$waMessage = 'Hi! I need help with Reviqx AI.';
if ($db) {
    try {
        $waEnabled = $db->getAppSetting('whatsapp_support_enabled') ?? '0';
        $waNumber  = $db->getAppSetting('whatsapp_support_number') ?? '';
        $waMessage = $db->getAppSetting('whatsapp_support_message') ?? 'Hi! I need help with Reviqx AI.';
    } catch (Exception $e) {}
}
?>
<script>
window.WA_CONFIG = {
    enabled: <?php echo $waEnabled === '1' ? 'true' : 'false'; ?>,
    number: '<?php echo htmlspecialchars($waNumber); ?>',
    message: '<?php echo htmlspecialchars($waMessage); ?>'
};
</script>
<script src="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/assets/js/whatsapp-widget.js" defer></script>
<?php if (class_exists('Csrf')) { echo Csrf::renderClientScript(); } ?>
