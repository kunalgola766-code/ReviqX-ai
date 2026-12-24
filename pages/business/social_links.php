<?php
/**
 * social_links.php
 * Business Owner Social Media Links Management Console.
 * Allows businesses to connect all their social profiles and display
 * clickable rounded icons at the bottom of their Google Review Funnel.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/business/social_platforms.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$allPlatforms = SocialPlatforms::getAll();
$groupedPlatforms = SocialPlatforms::getGrouped();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed. Please refresh the page and try again.';
    } else {
        $action = isset($_POST['action']) ? $_POST['action'] : '';

        if ($action === 'save_social_links') {
            $submitted = isset($_POST['social']) && is_array($_POST['social']) ? $_POST['social'] : [];
            $cleanedLinks = [];

            foreach ($allPlatforms as $key => $meta) {
                $raw = isset($submitted[$key]) ? trim($submitted[$key]) : '';
                if ($raw !== '') {
                    $normalized = SocialPlatforms::normalizeUrl($key, $raw);
                    if (!empty($normalized)) {
                        $cleanedLinks[$key] = $normalized;
                    }
                }
            }

            try {
                $jsonToSave = !empty($cleanedLinks) ? json_encode($cleanedLinks, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : null;
                $db->updateBusiness($business['place_id'], [
                    'social_links' => $jsonToSave
                ]);

                $success = 'Social media links successfully updated! Your review page is now showing your active profiles.';
                $business['social_links'] = $jsonToSave;
            } catch (Exception $e) {
                $error = 'Failed to save social media links: ' . $e->getMessage();
            }
        } elseif ($action === 'clear_all_social_links') {
            try {
                $db->updateBusiness($business['place_id'], [
                    'social_links' => null
                ]);
                $success = 'All social media links have been cleared. The social icons section is now hidden on your review page.';
                $business['social_links'] = null;
            } catch (Exception $e) {
                $error = 'Failed to clear social media links: ' . $e->getMessage();
            }
        }
    }
}

// Current saved links
$savedSocialLinks = [];
if (!empty($business['social_links'])) {
    $decoded = json_decode($business['social_links'], true);
    if (is_array($decoded)) {
        $savedSocialLinks = $decoded;
    } else {
        // Regex recovery fallback for legacy truncated rows
        if (preg_match_all('/"([a-zA-Z0-9_\-]+)"\s*:\s*(?:"([^"]+)"|{\s*"url"\s*:\s*"([^"]+)")/', $business['social_links'], $m, PREG_SET_ORDER)) {
            foreach ($m as $match) {
                $pKey = $match[1];
                $pUrl = !empty($match[2]) ? $match[2] : (!empty($match[3]) ? $match[3] : '');
                if (!empty($pUrl)) {
                    $savedSocialLinks[$pKey] = stripslashes($pUrl);
                }
            }
        }
    }
}

$activeLinks = SocialPlatforms::getActiveLinks($savedSocialLinks);
$activeCount = count($activeLinks);

$userName = htmlspecialchars($_SESSION['user']['name'] ?? 'Business Owner');
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', trim($userName)), 0, 2))));
if (empty($initials)) { $initials = 'B'; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Social Media Links | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-200: #FDE68A;
            --amber-400: #FBBC05;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-full: 9999px;
            --shadow-sm: 0 1px 3px rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 12px rgba(0, 0, 0, 0.08);
            --shadow-lg: 0 8px 24px rgba(0, 0, 0, 0.1);
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white);
            color: var(--gray-800);
            margin: 0;
            padding: 0;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container {
            display: flex;
            min-height: 100vh;
        }

        /* ── Full Width Main Content (No Max Width Restriction) ── */
        .main-content {
            flex: 1;
            padding: 1.75rem 2.25rem 4rem;
            width: 100%;
            min-width: 0;
            overflow-x: hidden;
            background: var(--rx-cloud-white);
        }

        @media (max-width: 1024px) {
            .main-content {
                padding: 1.5rem 1.5rem 4rem;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem 1rem 5rem;
            }
        }

        /* ── Page Header Banner (Matches reviews.php & profile.php) ── */
        .page-header-banner {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-left: 4px solid var(--green-600);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.6rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1.1rem;
            min-width: 0;
        }

        .header-banner-icon {
            width: 50px;
            height: 50px;
            border-radius: var(--radius-md);
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 18px rgba(52, 168, 83, 0.25);
            color: var(--rx-white);
        }

        .header-banner-icon svg {
            width: 26px;
            height: 26px;
        }

        .header-banner-info h1 {
            font-size: 1.35rem;
            font-weight: 800;
            color: var(--gray-900);
            margin: 0;
            letter-spacing: -0.02em;
            line-height: 1.25;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            flex-wrap: wrap;
        }

        .header-badge {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.2rem 0.65rem;
            border-radius: var(--radius-full);
            letter-spacing: 0;
        }

        .header-badge-active {
            background: var(--green-100);
            color: var(--green-800);
            border: 1px solid var(--green-200);
        }

        .header-banner-info .header-subtitle {
            font-size: 0.83rem;
            color: var(--gray-500);
            font-weight: 500;
            margin: 0.25rem 0 0;
            line-height: 1.5;
        }

        .header-banner-right {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .business-info-chip {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-radius: var(--radius-md);
            padding: 0.5rem 0.95rem;
            box-shadow: var(--shadow-sm);
        }

        .business-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.2);
            flex-shrink: 0;
        }

        .business-chip-label {
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            font-weight: 700;
            color: var(--gray-500);
            display: block;
            line-height: 1.1;
        }

        .business-chip-name {
            font-size: 0.83rem;
            font-weight: 700;
            color: var(--gray-900);
            display: block;
            max-width: 190px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .btn-preview-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--white);
            color: var(--green-700);
            border: 1.5px solid var(--green-500);
            padding: 0.55rem 1.1rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: var(--shadow-sm);
            white-space: nowrap;
        }

        .btn-preview-link:hover {
            background: var(--green-50);
            color: var(--green-800);
            transform: translateY(-1px);
            box-shadow: var(--shadow-md);
        }

        /* ── Alerts ── */
        .alert {
            padding: 0.95rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            font-size: 0.86rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            box-shadow: var(--shadow-sm);
        }

        .alert-success {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            border-left: 4px solid var(--green-500);
            color: var(--rx-deep-blue);
        }

        .alert-danger {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            border-left: 4px solid #DC2626;
            color: #991B1B;
        }

        /* ── Review Page Bottom Bar Preview ── */
        .preview-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.35rem 1.6rem;
            margin-bottom: 1.75rem;
            box-shadow: var(--shadow-sm);
        }

        .preview-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .preview-title-wrap {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .preview-title-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--green-50);
            color: var(--green-600);
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--green-200);
        }

        .preview-title {
            font-size: 0.98rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
        }

        .preview-subtitle {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin: 0.15rem 0 0;
        }

        .preview-live-pill {
            font-size: 0.75rem;
            padding: 0.3rem 0.8rem;
            border-radius: var(--radius-full);
            font-weight: 700;
        }

        .preview-live-pill.active {
            background: var(--green-100);
            color: var(--green-800);
            border: 1px solid var(--green-200);
        }

        .preview-live-pill.empty {
            background: var(--gray-100);
            color: var(--gray-600);
            border: 1px solid var(--gray-200);
        }

        /* Realistic Preview Bar (Matches funnel.php) */
        .funnel-preview-frame {
            width: 100%;
            background: radial-gradient(circle at 50% 0%, rgba(255, 255, 255, 0.16), transparent 75%),
                        linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 60%, var(--rx-navy) 100%);
            border-radius: var(--radius-md);
            padding: 0.5rem 0.75rem;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            box-sizing: border-box;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.18);
            position: relative;
            overflow: hidden;
            min-height: auto;
        }

        .funnel-preview-frame::before {
            content: "";
            position: absolute;
            top: -20px;
            right: -20px;
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.06);
            border-radius: 50%;
            pointer-events: none;
        }

        .preview-icons-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            flex-wrap: wrap;
            width: 100%;
            margin: 0;
            padding: 0;
        }

        .preview-icon-circle {
            width: 30px;
            height: 30px;
            border-radius: 50%;
            border: 1px solid rgba(255, 255, 255, 0.85);
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(8px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--rx-white);
            text-decoration: none;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            margin: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
        }

        .preview-icon-circle:hover {
            background: var(--rx-white);
            color: var(--rx-navy);
            border-color: var(--rx-white);
            transform: translateY(-2px) scale(1.08);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .preview-icon-circle svg {
            width: 15px;
            height: 15px;
            fill: currentColor;
            display: block;
        }

        .preview-empty-text {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.84rem;
            text-align: center;
            font-style: italic;
        }

        /* ── Controls Filter Bar ── */
        .controls-filter-bar {
            display: flex;
            flex-direction: column;
            gap: 0.9rem;
            margin-bottom: 1.5rem;
            padding-top: 1rem;
            width: 100%;
            box-sizing: border-box;
        }

        .filter-tabs {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.5rem 0.6rem;
            box-shadow: var(--shadow-sm);
            flex-wrap: wrap;
            box-sizing: border-box;
        }

        .filter-tab-btn {
            background: transparent;
            border: none;
            color: var(--gray-600);
            font-size: 0.82rem;
            font-weight: 600;
            padding: 0.6rem 1.15rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            transition: all 0.18s ease;
            white-space: nowrap;
            flex: 1 1 auto;
            text-align: center;
        }

        .filter-tab-btn:hover {
            color: var(--gray-900);
            background: var(--gray-100);
        }

        .filter-tab-btn.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(52, 168, 83, 0.25);
        }

        .search-box-wrap {
            position: relative;
            width: 100%;
            box-sizing: border-box;
        }

        .search-input {
            width: 100%;
            padding: 0.65rem 0.95rem 0.65rem 2.4rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-md);
            background: var(--white);
            font-size: 0.85rem;
            color: var(--gray-900);
            outline: none;
            transition: all 0.15s ease;
            box-shadow: var(--shadow-sm);
            box-sizing: border-box;
        }

        .search-input:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12);
        }

        .search-icon {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gray-400);
            pointer-events: none;
        }

        /* ── Full Width Category Cards & Responsive Grid ── */
        .category-group-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem 1.6rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            transition: transform 0.2s ease;
        }

        .category-group-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.85rem;
            margin-bottom: 1.25rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .category-group-title {
            font-size: 1.08rem;
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
            letter-spacing: -0.01em;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .category-group-badge {
            font-size: 0.72rem;
            font-weight: 700;
            background: var(--gray-100);
            color: var(--gray-600);
            padding: 0.2rem 0.6rem;
            border-radius: var(--radius-full);
        }

        /* Expansive Grid (Spans full available width) */
        .platforms-cards-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.15rem;
        }

        @media (max-width: 640px) {
            .platforms-cards-grid {
                grid-template-columns: 1fr;
            }
        }

        .platform-card {
            background: var(--rx-cloud-white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.15rem;
            transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .platform-card:hover {
            border-color: var(--rx-ice-blue);
            background: var(--white);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
        }

        .platform-card.has-data {
            background: var(--white);
            border-color: var(--green-200);
            border-left: 3.5px solid var(--green-500);
        }

        .platform-card:focus-within {
            border-color: var(--green-500);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12);
        }

        .platform-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.75rem;
        }

        .platform-identity {
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .platform-avatar-icon {
            width: 32px;
            height: 32px;
            border-radius: 9px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: var(--rx-white);
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.1);
        }

        .platform-avatar-icon svg {
            width: 17px;
            height: 17px;
        }

        .platform-title-text {
            font-size: 0.88rem;
            font-weight: 700;
            color: var(--gray-900);
            line-height: 1.2;
        }

        .platform-category-label {
            font-size: 0.68rem;
            color: var(--gray-400);
            font-weight: 500;
        }

        .platform-status-tag {
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            letter-spacing: 0.02em;
        }

        .platform-status-tag.active {
            background: var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }

        .platform-status-tag.inactive {
            background: var(--gray-100);
            color: var(--gray-500);
            border: 1px solid var(--gray-200);
        }

        .platform-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .platform-field {
            width: 100%;
            padding: 0.68rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-size: 0.83rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: all 0.15s ease;
            box-sizing: border-box;
            font-family: inherit;
        }

        .platform-field:focus {
            border-color: var(--green-500);
        }

        .platform-field-clear {
            position: absolute;
            right: 0.6rem;
            background: none;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            padding: 0.2rem;
            display: none;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
        }

        .platform-field-clear:hover {
            color: var(--gray-700);
            background: var(--gray-100);
        }

        .platform-helper {
            font-size: 0.72rem;
            color: var(--gray-500);
            margin-top: 0.45rem;
            line-height: 1.4;
        }

        /* ── Sticky Full-Width Action Bar at Bottom ── */
        .bottom-action-bar {
            position: sticky;
            bottom: 1.25rem;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.1rem 1.6rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.2rem;
            box-shadow: 0 12px 36px rgba(0, 0, 0, 0.1);
            z-index: 50;
            flex-wrap: wrap;
            margin-top: 2rem;
        }

        .action-bar-info {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.84rem;
            color: var(--gray-600);
        }

        .action-bar-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.2);
            flex-shrink: 0;
        }

        .action-buttons-wrap {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .btn-clear-links {
            background: transparent;
            color: var(--gray-600);
            border: 1px solid var(--gray-300);
            padding: 0.68rem 1.2rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }

        .btn-clear-links:hover {
            background: #FEF2F2;
            color: #DC2626;
            border-color: #FECACA;
        }

        .btn-save-social {
            background: var(--green-gradient);
            color: var(--rx-white);
            border: none;
            padding: 0.75rem 1.85rem;
            border-radius: var(--radius-sm);
            font-size: 0.88rem;
            font-weight: 800;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.3);
            transition: all 0.2s ease;
        }

        .btn-save-social:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(52, 168, 83, 0.4);
        }

        .btn-save-social:active {
            transform: translateY(0);
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="18" cy="5" r="3"/>
                            <circle cx="6" cy="12" r="3"/>
                            <circle cx="18" cy="19" r="3"/>
                            <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/>
                            <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/>
                        </svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>
                            Social Media Links
                            <span class="header-badge header-badge-active" id="header-counter-badge">
                                <?php echo $activeCount; ?> Active Profile<?php echo $activeCount === 1 ? '' : 's'; ?>
                            </span>
                        </h1>
                        <p class="header-subtitle">Connect your business profiles to show clickable rounded icons at the bottom of your Google Review Funnel.</p>
                    </div>
                </div>

                <div class="header-banner-right">
                    <div class="business-info-chip">
                        <span class="business-dot"></span>
                        <div class="business-details">
                            <span class="business-chip-label">Active Business</span>
                            <strong class="business-chip-name"><?php echo htmlspecialchars($business['business_name']); ?></strong>
                        </div>
                    </div>
                    <a href="<?php echo htmlspecialchars($business['funnel_link']); ?>" target="_blank" rel="noopener noreferrer" class="btn-preview-link" title="Open Public Review Flow in New Tab">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                        View Review Page ↗
                    </a>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div><?php echo htmlspecialchars($success); ?></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div><?php echo htmlspecialchars($error); ?></div>
                </div>
            <?php endif; ?>

            <!-- ═══════ INTERACTIVE REVIEW FUNNEL BOTTOM PREVIEW ═══════ -->
            <div class="preview-card">
                <div class="preview-header-row">
                    <div class="preview-title-wrap">
                        <div class="preview-title-icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        </div>
                        <div>
                            <h3 class="preview-title">Live Review Flow Bottom Bar Preview</h3>
                            <p class="preview-subtitle">This is how your social media icons section appears at the bottom of your customer review page.</p>
                        </div>
                    </div>

                    <?php if ($activeCount > 0): ?>
                        <span class="preview-live-pill active" id="preview-status-pill"><?php echo $activeCount; ?> Active Profile<?php echo $activeCount === 1 ? '' : 's'; ?> Live</span>
                    <?php else: ?>
                        <span class="preview-live-pill empty" id="preview-status-pill">Optional Section Hidden (No Links Added)</span>
                    <?php endif; ?>
                </div>

                <div class="funnel-preview-frame" id="live-funnel-frame">
                    <div class="preview-icons-row" id="live-icons-row">
                        <?php if ($activeCount > 0): ?>
                            <?php foreach ($activeLinks as $aKey => $aItem): ?>
                                <a href="<?php echo htmlspecialchars($aItem['url']); ?>" target="_blank" rel="noopener noreferrer" class="preview-icon-circle" title="<?php echo htmlspecialchars($aItem['name']); ?>" aria-label="<?php echo htmlspecialchars($aItem['name']); ?>">
                                    <?php echo $aItem['svg']; ?>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="preview-empty-text" id="preview-empty-notice">
                                Fill in any social media link below to see your live preview here.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ═══════ CONTROLS FILTER & SEARCH BAR ═══════ -->
            <div class="controls-filter-bar">
                <div class="filter-tabs">
                    <button type="button" class="filter-tab-btn active" data-filter="all">All Platforms (<?php echo count($allPlatforms); ?>)</button>
                    <?php foreach ($groupedPlatforms as $catName => $pList): ?>
                        <button type="button" class="filter-tab-btn" data-filter="<?php echo htmlspecialchars(strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $catName))); ?>">
                            <?php echo htmlspecialchars($catName); ?> (<?php echo count($pList); ?>)
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="search-box-wrap">
                    <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                    <input type="text" id="platform-search" class="search-input" placeholder="Search platforms by name...">
                </div>
            </div>

            <!-- ═══════ SOCIAL LINKS CONFIGURATION FORM ═══════ -->
            <form method="POST" action="index.php?route=business/social-links" id="social-links-form">
                <?php echo Csrf::inputField(); ?>
                <input type="hidden" name="action" id="form-action" value="save_social_links">

                <?php foreach ($groupedPlatforms as $categoryName => $platforms): ?>
                    <?php $catSlug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $categoryName)); ?>
                    <div class="category-group-card" data-category="<?php echo $catSlug; ?>">
                        <div class="category-group-header">
                            <h2 class="category-group-title">
                                <span><?php echo htmlspecialchars($categoryName); ?></span>
                            </h2>
                            <span class="category-group-badge"><?php echo count($platforms); ?> Platforms</span>
                        </div>

                        <div class="platforms-cards-grid">
                            <?php foreach ($platforms as $key => $meta): ?>
                                <?php
                                    $currentVal = $savedSocialLinks[$key] ?? '';
                                    if (is_array($currentVal)) {
                                        $currentVal = $currentVal['url'] ?? '';
                                    }
                                    $hasVal = !empty(trim((string)$currentVal));
                                ?>
                                <div class="platform-card <?php echo $hasVal ? 'has-data' : ''; ?>" id="card-<?php echo $key; ?>" data-name="<?php echo htmlspecialchars(strtolower($meta['name'])); ?>" data-category="<?php echo $catSlug; ?>">
                                    <div class="platform-card-header">
                                        <div class="platform-identity">
                                            <span class="platform-avatar-icon" style="background: <?php echo htmlspecialchars($meta['brand_color'] ?? '#34A853'); ?>;">
                                                <?php echo $meta['svg']; ?>
                                            </span>
                                            <div>
                                                <div class="platform-title-text"><?php echo htmlspecialchars($meta['name']); ?></div>
                                                <span class="platform-category-label"><?php echo htmlspecialchars($categoryName); ?></span>
                                            </div>
                                        </div>

                                        <span class="platform-status-tag <?php echo $hasVal ? 'active' : 'inactive'; ?>" id="tag-<?php echo $key; ?>">
                                            <?php echo $hasVal ? '● Active' : '○ Not set'; ?>
                                        </span>
                                    </div>

                                    <div class="platform-input-wrapper">
                                        <input
                                            type="text"
                                            class="platform-field"
                                            id="input-<?php echo $key; ?>"
                                            name="social[<?php echo $key; ?>]"
                                            value="<?php echo htmlspecialchars((string)$currentVal); ?>"
                                            placeholder="<?php echo htmlspecialchars($meta['placeholder']); ?>"
                                            data-key="<?php echo $key; ?>"
                                            data-name="<?php echo htmlspecialchars($meta['name']); ?>"
                                            autocomplete="off"
                                        >
                                    </div>

                                    <div class="platform-helper"><?php echo htmlspecialchars($meta['hint']); ?></div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- ═══════ STICKY FULL WIDTH ACTIONS BAR ═══════ -->
                <div class="bottom-action-bar">
                    <div class="action-bar-info">
                        <span class="action-bar-dot"></span>
                        <span><strong>Tip:</strong> Empty platform fields are automatically hidden. Only filled links will show icons at the bottom of your review page.</span>
                    </div>

                    <div class="action-buttons-wrap">
                        <?php if ($activeCount > 0): ?>
                            <button type="button" class="btn-clear-links" onclick="confirmClearAll()">
                                Clear All Links
                            </button>
                        <?php endif; ?>

                        <button type="submit" class="btn-save-social">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                            Save Social Media Links
                        </button>
                    </div>
                </div>
            </form>

        </main>
    </div>

    <script>
        // Platform SVGs for interactive client-side preview updates
        const platformSvgs = <?php 
            $svgMap = [];
            foreach ($allPlatforms as $k => $m) {
                $svgMap[$k] = $m['svg'];
            }
            echo json_encode($svgMap);
        ?>;

        const inputs = document.querySelectorAll('.platform-field');
        const iconsRow = document.getElementById('live-icons-row');
        const statusPill = document.getElementById('preview-status-pill');
        const headerBadge = document.getElementById('header-counter-badge');

        function updateLivePreview() {
            let activeItems = [];

            inputs.forEach(input => {
                const val = input.value.trim();
                const key = input.getAttribute('data-key');
                const name = input.getAttribute('data-name');
                const card = document.getElementById('card-' + key);
                const tag = document.getElementById('tag-' + key);

                if (val !== '') {
                    if (card) card.classList.add('has-data');
                    if (tag) {
                        tag.className = 'platform-status-tag active';
                        tag.textContent = '● Active';
                    }
                    activeItems.push({
                        key: key,
                        name: name,
                        val: val,
                        svg: platformSvgs[key] || ''
                    });
                } else {
                    if (card) card.classList.remove('has-data');
                    if (tag) {
                        tag.className = 'platform-status-tag inactive';
                        tag.textContent = '○ Not set';
                    }
                }
            });

            if (activeItems.length > 0) {
                let html = '';
                activeItems.forEach(item => {
                    let dest = item.val;
                    if (!dest.match(/^https?:\/\//i)) {
                        dest = 'https://' + dest.replace(/^\/+/, '');
                    }
                    html += `<a href="${dest}" target="_blank" rel="noopener noreferrer" class="preview-icon-circle" title="${item.name}" aria-label="${item.name}">${item.svg}</a>`;
                });
                iconsRow.innerHTML = html;
                statusPill.className = 'preview-live-pill active';
                statusPill.textContent = `${activeItems.length} Active Profile${activeItems.length === 1 ? '' : 's'} Live`;
                if (headerBadge) {
                    headerBadge.textContent = `${activeItems.length} Active Profile${activeItems.length === 1 ? '' : 's'}`;
                }
            } else {
                iconsRow.innerHTML = '<div class="preview-empty-text">Fill in any social media link below to see your live preview here.</div>';
                statusPill.className = 'preview-live-pill empty';
                statusPill.textContent = 'Optional Section Hidden (No Links Added)';
                if (headerBadge) {
                    headerBadge.textContent = '0 Active Profiles';
                }
            }
        }

        inputs.forEach(input => {
            input.addEventListener('input', updateLivePreview);
        });

        // Filter tabs
        const filterBtns = document.querySelectorAll('.filter-tab-btn');
        const categoryCards = document.querySelectorAll('.category-group-card');

        filterBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                filterBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');

                const filter = this.getAttribute('data-filter');
                categoryCards.forEach(card => {
                    if (filter === 'all' || card.getAttribute('data-category') === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });

        // Search input
        const searchInput = document.getElementById('platform-search');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const query = this.value.toLowerCase().trim();
                const platformCards = document.querySelectorAll('.platform-card');

                platformCards.forEach(card => {
                    const name = card.getAttribute('data-name') || '';
                    if (query === '' || name.includes(query)) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                });

                categoryCards.forEach(card => {
                    const visibleChildren = card.querySelectorAll('.platform-card[style="display: block;"], .platform-card:not([style*="display: none"])');
                    const hasVisible = Array.from(card.querySelectorAll('.platform-card')).some(c => c.style.display !== 'none');
                    card.style.display = hasVisible ? 'block' : 'none';
                });
            });
        }

        function confirmClearAll() {
            if (confirm("Are you sure you want to clear all social media links? The social media icons section will be hidden on your review page.")) {
                document.getElementById('form-action').value = 'clear_all_social_links';
                document.getElementById('social-links-form').submit();
            }
        }
    </script>
</body>
</html>
