<?php
/**
 * businesses.php
 * Administrative connected businesses directory.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;

// Retrieve search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort_by = isset($_GET['sort_by']) ? trim($_GET['sort_by']) : '';
$sort_order = isset($_GET['sort_order']) ? trim($_GET['sort_order']) : 'desc';

// Retrieve all businesses
$allBusinesses = $db->getAllBusinesses();
$businesses = [];

foreach ($allBusinesses as $bus) {
    if (!empty($search)) {
        $nameMatch = stripos($bus['business_name'], $search) !== false;
        $ownerMatch = stripos($bus['owner_name'], $search) !== false;
        $emailMatch = stripos($bus['owner_email'], $search) !== false;
        if (!$nameMatch && !$ownerMatch && !$emailMatch) {
            continue;
        }
    }
    
    $placeId = $bus['place_id'];
    $metrics = $db->getMetricsByPlaceId($placeId);
    $bus['clicks'] = isset($metrics['clicks']) ? (int)$metrics['clicks'] : 0;
    $bus['redirects'] = isset($metrics['redirects']) ? (int)$metrics['redirects'] : 0;
    $bus['conversion_rate'] = isset($metrics['conversion_rate']) ? (float)$metrics['conversion_rate'] : 0.0;
    
    $reviews = $db->getReviewsByPlaceId($placeId);
    $bus['total_reviews'] = is_array($reviews) ? count($reviews) : 0;
    
    $businesses[] = $bus;
}

// Apply selected sorting to the complete list
if (in_array($sort_by, ['clicks', 'redirects', 'conversion', 'reviews'])) {
    usort($businesses, function($a, $b) use ($sort_by, $sort_order) {
        $valA = 0;
        $valB = 0;
        if ($sort_by === 'clicks') {
            $valA = $a['clicks'];
            $valB = $b['clicks'];
        } elseif ($sort_by === 'redirects') {
            $valA = $a['redirects'];
            $valB = $b['redirects'];
        } elseif ($sort_by === 'conversion') {
            $valA = $a['conversion_rate'];
            $valB = $b['conversion_rate'];
        } elseif ($sort_by === 'reviews') {
            $valA = $a['total_reviews'];
            $valB = $b['total_reviews'];
        }

        if ($valA == $valB) return 0;
        if ($sort_order === 'asc') {
            return ($valA < $valB) ? -1 : 1;
        } else {
            return ($valA > $valB) ? -1 : 1;
        }
    });
}

// Pagination logic
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$totalItems = count($businesses);
$totalPages = ceil($totalItems / $limit);
if ($totalPages < 1) $totalPages = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;
$paginatedBusinesses = array_slice($businesses, $offset, $limit);

function getPageUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return 'index.php?' . http_build_query($params);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connected Businesses | Admin Console</title>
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
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
            --radius-full: 999px;
            --teal-50: var(--rx-cloud-white);
            --teal-100: var(--rx-ice-blue);
            --teal-600: var(--rx-deep-blue);
            --indigo-50: var(--rx-cloud-white);
            --indigo-100: var(--rx-cloud-white);
            --indigo-600: var(--rx-steel-blue);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-banner-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* ── Search Bar ── */
        .search-bar {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1rem 1.25rem;
            margin-bottom: 1.25rem;
            box-shadow: var(--shadow-sm);
        }

        .form-control {
            padding: 0.6rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }

        /* ── Table Card ── */
        .table-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .table-card h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        /* ── Table ── */
        .table-wrapper {
            overflow-x: auto;
            margin-top: 1rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th, td {
            padding: 0.75rem 0.9rem;
            border-bottom: 1px solid var(--gray-100);
            font-size: 0.84rem;
        }

        th {
            font-weight: 600;
            color: var(--gray-400);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            background: transparent;
            padding-top: 0;
        }

        tbody tr { transition: background 0.1s ease; }
        tbody tr:hover td { background: var(--gray-50); }
        tbody tr:last-child td { border-bottom: none; }

        .biz-name {
            font-weight: 700;
            color: var(--gray-900);
        }

        .place-id-mono {
            font-size: 0.7rem;
            color: var(--gray-400);
            font-family: 'SF Mono', 'Fira Code', monospace;
            margin-top: 0.15rem;
        }

        .owner-email {
            font-size: 0.75rem;
            color: var(--gray-400);
        }

        /* ── Badges ── */
        .badge {
            font-size: 0.65rem;
            padding: 0.18rem 0.55rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            display: inline-block;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); }
        .badge-info    { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-danger  { background: var(--red-100); color: var(--red-600); }
        .badge-free    { background: var(--blue-50); color: var(--blue-700); border: 1px solid var(--blue-100); }
        .badge-starter { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .badge-indiv   { background: var(--teal-50); color: var(--teal-600); border: 1px solid var(--teal-100); }
        .badge-agency  { background: var(--indigo-50); color: var(--indigo-600); border: 1px solid var(--indigo-100); }
        .badge-active  { background: var(--green-100); color: var(--green-700); }
        .badge-inactive{ background: var(--red-100); color: var(--red-600); }
        .badge-expired { background: var(--amber-100); color: var(--amber-700); }

        /* ── Stat text ── */
        .stat-clicks { color: var(--blue-500); font-weight: 600; }
        .stat-redirects { color: var(--green-500); font-weight: 600; }
        .stat-conversion { font-weight: 700; color: var(--gray-900); }
        .stat-reviews { color: var(--amber-600); font-weight: 600; }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.55rem 1.1rem;
            font-size: 0.82rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
            white-space: nowrap;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        .btn-outline {
            background: var(--rx-white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        .btn-outline:hover {
            border-color: var(--green-500);
            color: var(--green-500);
        }

        .actions-cell {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            justify-content: flex-end;
        }

        .btn-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid var(--gray-200);
            background: var(--white);
            color: var(--gray-500);
            cursor: pointer;
            transition: all 0.15s ease;
            text-decoration: none;
        }

        .btn-icon:hover {
            border-color: var(--green-500);
            color: var(--green-600);
            background: var(--green-50);
        }

        .btn-icon svg { width: 14px; height: 14px; }

        .btn-sm { padding: 0.35rem 0.75rem; font-size: 0.75rem; }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 3rem 1.5rem;
            color: var(--gray-400);
        }
        .empty-state-icon {
            display: block;
            margin: 0 auto 0.75rem;
            color: var(--gray-200);
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
        .animate-fade.d1 { animation-delay: 0.05s; }
        .animate-fade.d2 { animation-delay: 0.1s; }

        /* ── Pagination ── */
        .pagination-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-100);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .pagination-info {
            font-size: 0.8rem;
            color: var(--gray-500);
            font-weight: 500;
        }
        .pagination-links {
            display: flex;
            gap: 0.35rem;
        }
        .pagination-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 0.5rem;
            border-radius: 6px;
            border: 1px solid var(--gray-200);
            background: var(--white);
            color: var(--gray-700);
            font-size: 0.82rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .pagination-link:hover {
            border-color: var(--green-500);
            color: var(--green-500);
        }
        .pagination-link.active {
            background: var(--green-gradient);
            border-color: var(--green-500);
            color: var(--rx-white);
        }
        .pagination-link.disabled {
            background: var(--gray-50);
            border-color: var(--gray-100);
            color: var(--gray-300);
            cursor: not-allowed;
            pointer-events: none;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Connected Businesses</h1>
                        <p class="header-subtitle">View Google profiles, Place IDs, and funnel conversion stats across all locations.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--green-500);display:inline-block;box-shadow:0 0 0 2px rgba(52,168,83,0.2);"></span>
                    <?php echo count($businesses); ?> Locations
                </div>
            </div>

            <!-- ═══════ SEARCH & FILTER BAR ═══════ -->
            <div class="search-bar animate-fade d1">
                <form method="GET" action="index.php" style="display: flex; flex-wrap: wrap; gap: 0.75rem; width: 100%; align-items: center;">
                    <input type="hidden" name="route" value="admin/businesses">
                    <input type="text" name="search" class="form-control" placeholder="Search by business name, owner name, or email..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 250px;">
                    
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <select name="sort_by" class="form-control" style="font-size: 0.85rem; height: 38px;">
                            <option value="">-- Sort by Metric --</option>
                            <option value="clicks" <?php echo ($sort_by === 'clicks') ? 'selected' : ''; ?>>Clicks</option>
                            <option value="redirects" <?php echo ($sort_by === 'redirects') ? 'selected' : ''; ?>>Redirects</option>
                            <option value="conversion" <?php echo ($sort_by === 'conversion') ? 'selected' : ''; ?>>Conversion Rate</option>
                            <option value="reviews" <?php echo ($sort_by === 'reviews') ? 'selected' : ''; ?>>Reviews</option>
                        </select>
                        
                        <select name="sort_order" class="form-control" style="font-size: 0.85rem; height: 38px;">
                            <option value="desc" <?php echo ($sort_order === 'desc') ? 'selected' : ''; ?>>Highest to lowest</option>
                            <option value="asc" <?php echo ($sort_order === 'asc') ? 'selected' : ''; ?>>Lowest to highest</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm" style="height: 38px;">Apply Filters</button>
                    <?php if (!empty($search) || !empty($sort_by)): ?>
                        <a href="index.php?route=admin/businesses" class="btn btn-outline btn-sm" style="height: 38px; display: inline-flex; align-items: center;">Reset</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- ═══════ BUSINESSES TABLE ═══════ -->
            <div class="table-card animate-fade d2">
                <h3>Locations Directory</h3>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Business</th>
                                <th>Owner</th>
                                <th>Account Plan</th>
                                <th>Clicks</th>
                                <th>Redirects</th>
                                <th>Conv.</th>
                                <th>Reviews</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($paginatedBusinesses)): ?>
                                <tr>
                                    <td colspan="9">
                                        <div class="empty-state">
                                            <svg class="empty-state-icon" width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                                            <p>No businesses found matching your search.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($paginatedBusinesses as $bus): 
                                    $analyzerScore = null;
                                    if (!empty($bus['analyzer_data'])) {
                                        $analyzerData = json_decode($bus['analyzer_data'], true);
                                        if (isset($analyzerData['report']['scores']['overall_health_score'])) {
                                            $analyzerScore = (int)$analyzerData['report']['scores']['overall_health_score'];
                                        } elseif (isset($analyzerData['scores']['overall_health_score'])) {
                                            $analyzerScore = (int)$analyzerData['scores']['overall_health_score'];
                                        }
                                    }
                                ?>
                                    <tr>
                                        <td>
                                            <div class="biz-name"><?php echo htmlspecialchars($bus['business_name']); ?></div>
                                            <div class="place-id-mono"><?php echo htmlspecialchars(substr($bus['place_id'], 0, 24)); ?>…</div>
                                        </td>
                                        <td>
                                            <div style="font-weight: 600; color: var(--gray-900);"><?php echo htmlspecialchars($bus['owner_name']); ?></div>
                                            <div class="owner-email"><?php echo htmlspecialchars($bus['owner_email']); ?></div>
                                        </td>
                                        <td>
                                            <?php 
                                            // Get the owner plan details
                                            $ownerUser = $db->getUserById($bus['owner_id']);
                                            $planName = $ownerUser['payment_plan'] ?? 'Free Trial';
                                            $planStatus = $ownerUser['plan_status'] ?? 'active';
                                            $expiresAt  = $ownerUser['plan_expires_at'] ?? null;
                                            $isExpired  = !empty($expiresAt) && strtotime($expiresAt) < time();
                                            $computedStatus = $isExpired ? 'expired' : $planStatus;

                                            // Determine badge classes
                                            $planBadgeClass = 'badge-free';
                                            if ($planName === 'Starter')    $planBadgeClass = 'badge-starter';
                                            if ($planName === 'Individual') $planBadgeClass = 'badge-indiv';
                                            if ($planName === 'Agency')     $planBadgeClass = 'badge-agency';

                                            $statusBadgeClass = ($computedStatus === 'active') ? 'badge-active' : ($computedStatus === 'expired' ? 'badge-expired' : 'badge-inactive');
                                            $statusLabel = ($computedStatus === 'expired') ? 'Expired' : ucfirst($computedStatus);
                                            ?>
                                            <div style="display: flex; flex-direction: column; gap: 0.25rem;">
                                                <span class="badge <?php echo $planBadgeClass; ?>" style="width: fit-content;"><?php echo htmlspecialchars($planName); ?></span>
                                                <span class="badge <?php echo $statusBadgeClass; ?>" style="width: fit-content;"><?php echo $statusLabel; ?></span>
                                            </div>
                                        </td>
                                        <td><span class="stat-clicks"><?php echo number_format($bus['clicks']); ?></span></td>
                                        <td><span class="stat-redirects"><?php echo number_format($bus['redirects']); ?></span></td>
                                        <td><span class="stat-conversion"><?php echo $bus['conversion_rate']; ?>%</span></td>
                                        <td><span class="stat-reviews"><?php echo $bus['total_reviews']; ?></span></td>
                                        <td>
                                            <div class="actions-cell">
                                                <a href="index.php?route=admin/business-detail&place_id=<?php echo $bus['place_id']; ?>" class="btn-icon" style="background:var(--blue-50);border-color:var(--blue-100);color:var(--blue-500);" title="View Business Details">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $limit, $totalItems); ?> of <?php echo $totalItems; ?> businesses
                        </div>
                        <div class="pagination-links">
                            <a href="<?php echo ($page > 1) ? getPageUrl($page - 1) : '#'; ?>" class="pagination-link <?php echo ($page <= 1) ? 'disabled' : ''; ?>">
                                &laquo; Prev
                            </a>
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                                <a href="<?php echo getPageUrl($i); ?>" class="pagination-link <?php echo ($page == $i) ? 'active' : ''; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                            <a href="<?php echo ($page < $totalPages) ? getPageUrl($page + 1) : '#'; ?>" class="pagination-link <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>">
                                Next &raquo;
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>