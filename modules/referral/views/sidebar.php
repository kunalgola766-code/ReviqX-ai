<?php
/**
 * sidebar.php
 * Reusable, premium sidebar navigation component for the Referral/Affiliate Partner Console.
 * Standardized with the Business Owner and Admin Console design system.
 */

$activeRoute = isset($_GET['route']) ? $_GET['route'] : 'referral/dashboard';
$isPartnerAuth = isset($_SESSION['referral_partner']);
$partnerData = $_SESSION['referral_partner'] ?? ($_SESSION['user'] ?? []);
$userName = htmlspecialchars($partnerData['name'] ?? 'Referral Partner');
$partnerCode = htmlspecialchars($partnerData['referral_code'] ?? '');

$nameParts = preg_split('/\s+/', trim($userName));
$initials = '';
foreach (array_slice($nameParts, 0, 2) as $part) {
    if (!empty($part)) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
}
if (empty($initials)) {
    $initials = 'RP';
}

global $config;
$appUrl = !empty($config['app_url']) ? rtrim($config['app_url'], '/') : '';
?>

<style>
    /* ── Affiliate Sidebar Shell matching Business Panel ── */
    .sidebar {
        width: 240px;
        min-height: 100vh;
        background: linear-gradient(160deg, #34A853 0%, #2D9248 55%, #1e6b32 100%);
        border-right: none;
        display: flex;
        flex-direction: column;
        padding: 0;
        flex-shrink: 0;
        position: sticky;
        top: 0;
        height: 100vh;
        align-self: flex-start;
        overflow: hidden;
        overflow-x: hidden;
        scrollbar-width: none;
        font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        transition: left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        z-index: 1000;
        color: #fff;
    }

    .sidebar::-webkit-scrollbar {
        display: none;
    }

    .sidebar::before {
        content: '';
        position: absolute;
        top: -80px;
        right: -60px;
        width: 220px;
        height: 220px;
        background: rgba(255, 255, 255, 0.06);
        border-radius: 50%;
        pointer-events: none;
        z-index: 0;
    }

    .sidebar::after {
        content: '';
        position: absolute;
        bottom: -60px;
        left: -40px;
        width: 180px;
        height: 180px;
        background: rgba(0, 0, 0, 0.08);
        border-radius: 50%;
        pointer-events: none;
        z-index: 0;
    }

    /* ── Logo area ── */
    .sb-logo {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 1.4rem 1.25rem 1rem;
        border-bottom: 1px solid rgba(255, 255, 255, 0.12);
        text-decoration: none;
        position: relative;
        z-index: 1;
    }

    .sb-logo-icon {
        width: 34px;
        height: 34px;
        background: rgba(255, 255, 255, 0.2);
        border-radius: 9px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid rgba(255, 255, 255, 0.3);
        flex-shrink: 0;
        color: #fff;
        font-size: 0.95rem;
    }

    .sb-logo-text {
        font-size: 0.95rem;
        font-weight: 800;
        color: #FFFFFF;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }

    .sb-logo-text span {
        color: #BBF7D0;
    }

    .sb-role-badge {
        display: inline-block;
        font-size: 0.58rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #DCFCE7;
        background: rgba(255, 255, 255, 0.15);
        border: 1px solid rgba(255, 255, 255, 0.25);
        padding: 0.12rem 0.45rem;
        border-radius: 999px;
        margin-top: 0.15rem;
    }



    /* ── Section Titles ── */
    .sb-section-title {
        font-size: 0.62rem;
        font-weight: 700;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.55);
        padding: 0.95rem 1.25rem 0.35rem;
        position: relative;
        z-index: 1;
    }

    /* ── Navigation Menu ── */
    .sb-menu {
        list-style: none;
        padding: 0.35rem 0.65rem;
        margin: 0;
        display: flex;
        flex-direction: column;
        gap: 0.22rem;
        position: relative;
        z-index: 1;
        flex: 1;
    }

    .sb-item {
        position: relative;
    }

    .sb-link {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.55rem 0.85rem;
        border-radius: 8px;
        font-size: 0.82rem;
        font-weight: 500;
        color: rgba(255, 255, 255, 0.88);
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease, transform 0.15s ease;
        position: relative;
    }

    .sb-link:hover {
        background: rgba(255, 255, 255, 0.14);
        color: #FFFFFF;
        transform: translateX(2px);
    }

    .sb-item.active .sb-link {
        background: rgba(255, 255, 255, 0.22);
        color: #FFFFFF;
        font-weight: 700;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .sb-item.active .sb-link::before {
        content: '';
        position: absolute;
        left: -0.65rem;
        top: 20%;
        bottom: 20%;
        width: 3.5px;
        background: #FFFFFF;
        border-radius: 0 3px 3px 0;
    }

    .sb-icon {
        width: 20px;
        height: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.85rem;
        opacity: 0.95;
    }

    .sb-link-label {
        flex: 1;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sb-badge {
        font-size: 0.62rem;
        font-weight: 700;
        padding: 0.12rem 0.45rem;
        border-radius: 999px;
        background: rgba(255, 255, 255, 0.2);
        color: #FFFFFF;
    }

    /* ── Footer / Partner Account ── */
    .sb-footer {
        padding: 0.95rem 1.15rem;
        border-top: 1px solid rgba(255, 255, 255, 0.12);
        display: flex;
        align-items: center;
        gap: 0.65rem;
        position: relative;
        z-index: 1;
        background: rgba(0, 0, 0, 0.06);
    }

    .sb-avatar {
        width: 34px;
        height: 34px;
        border-radius: 9px;
        background: rgba(255, 255, 255, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.3);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.82rem;
        font-weight: 800;
        color: #FFFFFF;
        flex-shrink: 0;
    }

    .sb-user-info {
        flex: 1;
        min-width: 0;
    }

    .sb-user-name {
        display: block;
        font-size: 0.78rem;
        font-weight: 700;
        color: #FFFFFF;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        line-height: 1.2;
    }

    .sb-user-role {
        display: block;
        font-size: 0.65rem;
        color: #BBF7D0;
        letter-spacing: 0.02em;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .sb-logout-btn {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: rgba(255, 255, 255, 0.85);
        text-decoration: none;
        transition: background 0.15s ease, color 0.15s ease;
        flex-shrink: 0;
        font-size: 0.78rem;
    }

    .sb-logout-btn:hover {
        background: rgba(239, 68, 68, 0.35);
        color: #FFFFFF;
        border-color: rgba(239, 68, 68, 0.5);
    }
</style>

<aside class="sidebar" aria-label="Partner Sidebar Navigation">

    <!-- Logo / Brand Header -->
    <a href="index.php?route=referral/dashboard" class="sb-logo">
        <div class="sb-logo-icon">
            <i class="fa-solid fa-handshake"></i>
        </div>
        <div>
            <div class="sb-logo-text">Reviqx <span>AI</span></div>
            <span class="sb-role-badge">Affiliate Partner</span>
        </div>
    </a>



    <!-- Main Navigation Menu -->
    <ul class="sb-menu">
        <li class="sb-section-title">Navigation</li>

        <li class="sb-item <?php echo ($activeRoute === 'referral/dashboard') ? 'active' : ''; ?>">
            <a href="index.php?route=referral/dashboard" class="sb-link">
                <span class="sb-icon"><i class="fa-solid fa-chart-pie"></i></span>
                <span class="sb-link-label">Dashboard</span>
            </a>
        </li>

        <li class="sb-item <?php echo ($activeRoute === 'referral/links') ? 'active' : ''; ?>">
            <a href="index.php?route=referral/links" class="sb-link">
                <span class="sb-icon"><i class="fa-solid fa-link"></i></span>
                <span class="sb-link-label">Referral Links</span>
                <?php if (!empty($partnerCode)): ?>
                    <span class="sb-badge"><?php echo htmlspecialchars($partnerCode); ?></span>
                <?php endif; ?>
            </a>
        </li>

        <li class="sb-item <?php echo ($activeRoute === 'referral/earnings') ? 'active' : ''; ?>">
            <a href="index.php?route=referral/earnings" class="sb-link">
                <span class="sb-icon"><i class="fa-solid fa-wallet"></i></span>
                <span class="sb-link-label">Commissions</span>
            </a>
        </li>

        <li class="sb-item <?php echo ($activeRoute === 'referral/withdraw') ? 'active' : ''; ?>">
            <a href="index.php?route=referral/withdraw" class="sb-link">
                <span class="sb-icon"><i class="fa-solid fa-money-bill-transfer"></i></span>
                <span class="sb-link-label">Withdrawals</span>
            </a>
        </li>
    </ul>

    <!-- Footer: Partner user card and Logout -->
    <div class="sb-footer">
        <div class="sb-avatar">
            <?php echo htmlspecialchars($initials); ?>
        </div>
        <div class="sb-user-info">
            <span class="sb-user-name" title="<?php echo $userName; ?>"><?php echo $userName; ?></span>
            <span class="sb-user-role"><?php echo !empty($partnerCode) ? 'Code: ' . htmlspecialchars($partnerCode) : 'Partner Account'; ?></span>
        </div>
        <a href="index.php?route=referral/logout" class="sb-logout-btn" title="Sign Out">
            <i class="fa-solid fa-arrow-right-from-bracket"></i>
        </a>
    </div>

</aside>
<?php if (class_exists('Csrf')) { echo Csrf::renderClientScript(); } ?>
