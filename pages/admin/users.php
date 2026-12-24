<?php
/**
 * users.php
 * Administrative users directory list — Improved UI/UX.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/mail/mail_manager.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

/**
 * Format timestamp into readable relative format with time in Asia/Kolkata timezone.
 * Examples: Today, 2:30 PM | 1 day ago, 10:15 AM | 5 days ago, 6:40 PM | 20 days ago, 11:05 AM
 */
function formatLastLoginRelative($dateTimeStr) {
    if (empty($dateTimeStr)) {
        return 'Never';
    }
    try {
        $tz = new DateTimeZone('Asia/Kolkata');
        $now = new DateTime('now', $tz);
        $dt = new DateTime($dateTimeStr);
        $dt->setTimezone($tz);
        
        $todayStr = $now->format('Y-m-d');
        $dtDateStr = $dt->format('Y-m-d');
        
        $todayMidnight = new DateTime($todayStr, $tz);
        $dtMidnight = new DateTime($dtDateStr, $tz);
        $diffDays = (int)round(($todayMidnight->getTimestamp() - $dtMidnight->getTimestamp()) / 86400);
        $timeFormatted = $dt->format('g:i A');
        
        if ($diffDays <= 0 && $dtDateStr === $todayStr) {
            return 'Today, ' . $timeFormatted;
        } elseif ($diffDays === 1) {
            return '1 day ago, ' . $timeFormatted;
        } elseif ($diffDays > 1) {
            return $diffDays . ' days ago, ' . $timeFormatted;
        } else {
            return 'Today, ' . $timeFormatted;
        }
    } catch (Exception $e) {
        return $dateTimeStr;
    }
}

global $db;
$success = '';

// Admin Login As User Quick Access handler
if (isset($_GET['login_as_id'])) {
    $loginAsId = (int)$_GET['login_as_id'];
    $targetUser = $db->getUserById($loginAsId);
    if ($targetUser) {
        SecurityHelper::logAdminAction('impersonate_user', "User #{$targetUser['id']}", ['email' => $targetUser['email'], 'name' => $targetUser['name']]);
        $_SESSION['original_admin'] = $_SESSION['user'];
        $_SESSION['original_admin_referrer'] = '/?route=admin/users';
        $_SESSION['user'] = ['id' => $targetUser['id'], 'email' => $targetUser['email'], 'role' => $targetUser['role'], 'name' => $targetUser['name']];
        redirect('/?route=business/dashboard');
    }
}

// Toggle status handler
if (isset($_GET['toggle_id']) && isset($_GET['status'])) {
    $targetId = (int)$_GET['toggle_id'];
    $currentStatus = trim($_GET['status']);
    $targetUser = $db->getUserById($targetId);
    if ($targetUser && ($targetUser['role'] ?? '') !== 'admin' && $targetId !== (int)$_SESSION['user']['id']) {
        $newStatus = ($currentStatus === 'active') ? 'suspended' : 'active';
        $db->updateUserStatus($targetId, $newStatus);
        SecurityHelper::logAdminAction('toggle_user_status', "User #{$targetId}", ['old_status' => $currentStatus, 'new_status' => $newStatus, 'email' => $targetUser['email']]);
        if ($newStatus === 'suspended') {
            try { MailManager::sendAccountDeactivated($targetUser); } catch (Exception $mailEx) { $db->logDebug('Mail Error', 'Deactivation email failed: ' . $mailEx->getMessage()); }
        }
        $success = "User status updated successfully.";
    }
}

// Delete user handler
if (isset($_GET['delete_id'])) {
    $deleteId = (int)$_GET['delete_id'];
    $targetUser = $db->getUserById($deleteId);
    if ($targetUser && ($targetUser['role'] ?? '') !== 'admin' && $deleteId !== (int)$_SESSION['user']['id']) {
        $email = $targetUser['email']; $name = $targetUser['name'];
        SecurityHelper::logAdminAction('delete_user', "User #{$deleteId}", ['email' => $email, 'name' => $name]);
        $db->deleteUser($deleteId);
        try { MailManager::sendAccountDeleted($email, $name); } catch (Exception $mailEx) { $db->logDebug('Mail Error', 'Deletion email failed: ' . $mailEx->getMessage()); }
        $success = "User account and all associated business data permanently deleted.";
    }
}

// Disconnect business handler
if (isset($_GET['disconnect_id'])) {
    $disconnectId = (int)$_GET['disconnect_id'];
    $targetUser = $db->getUserById($disconnectId);
    if ($targetUser) {
        SecurityHelper::logAdminAction('disconnect_business', "User #{$disconnectId}", ['email' => $targetUser['email']]);
        $db->disconnectBusinessByOwnerId($disconnectId);
        $success = "Business disconnected successfully for user '" . htmlspecialchars($targetUser['name']) . "'. Onboarding status has been reset.";
    }
}

// Retrieve search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterPlan = isset($_GET['filter_plan']) ? trim($_GET['filter_plan']) : '';
$filterStatus = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';
$filterOnboarding = isset($_GET['filter_onboarding']) ? trim($_GET['filter_onboarding']) : '';

// Retrieve all users with joined businesses (eliminates 3*N queries)
$allUsersRaw = method_exists($db, 'getAllUsersWithBusinesses') ? $db->getAllUsersWithBusinesses() : $db->getAllUsers();
$allUsers = [];
$seenUserIds = [];

// Strictly deduplicate users by user id so that no user account is ever duplicated
foreach ($allUsersRaw as $u) {
    $uid = (int)($u['id'] ?? 0);
    if ($uid > 0 && isset($seenUserIds[$uid])) {
        if (isset($allUsers[$uid])) {
            $allUsers[$uid]['business_count'] = ((int)($allUsers[$uid]['business_count'] ?? 1)) + 1;
        }
        continue;
    }
    $seenUserIds[$uid] = true;
    $u['business_count'] = (int)($u['business_count'] ?? 1);
    $allUsers[$uid] = $u;
}
$allUsers = array_values($allUsers);
$users = [];

foreach ($allUsers as $u) {
    if (!empty($search)) {
        $nameMatch = stripos($u['name'] ?? '', $search) !== false;
        $emailMatch = stripos($u['email'] ?? '', $search) !== false;
        if (!$nameMatch && !$emailMatch) continue;
    }
    $plan = $u['payment_plan'] ?? 'Free Plan';
    $status = $u['status'] ?? 'active';
    $planStatus = $u['plan_status'] ?? 'active';
    $expiresAt = !empty($u['plan_expires_at']) ? strtotime($u['plan_expires_at']) : null;
    $u['payment_plan'] = $plan;
    $u['status'] = $status;
    $u['plan_status'] = $planStatus;

    $isUserExpired = ($planStatus === 'expired') || ($status === 'inactive') || ($status === 'suspended') || ($expiresAt !== null && $expiresAt < time()) || strcasecmp($plan, 'Expired') === 0;
    $u['is_expired'] = $isUserExpired;

    $hasOnboarded = !empty($u['business_name']);
    $u['has_onboarded'] = $hasOnboarded;

    if (!empty($filterPlan)) {
        if ($filterPlan === 'Expired') {
            if (!$isUserExpired) continue;
        } else {
            if ($plan !== $filterPlan) continue;
        }
    }
    if (!empty($filterStatus) && $status !== $filterStatus) continue;
    if (!empty($filterOnboarding)) { if ($filterOnboarding === 'completed' && !$hasOnboarded) continue; if ($filterOnboarding === 'pending' && $hasOnboarded) continue; }
    $users[] = $u;
}

// Ensure Admin is always shown last on the list
usort($users, function($a, $b) {
    $aAdmin = (($a['role'] ?? '') === 'admin') ? 1 : 0;
    $bAdmin = (($b['role'] ?? '') === 'admin') ? 1 : 0;
    if ($aAdmin !== $bAdmin) {
        return $aAdmin <=> $bAdmin;
    }
    return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
});

// Pagination setup
$limit = isset($_GET['limit']) ? max(5, min(100, (int)$_GET['limit'])) : 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$totalFilteredUsers = count($users);
$totalPages = ceil($totalFilteredUsers / $limit);
if ($totalPages < 1) $totalPages = 1;
if ($page > $totalPages) $page = $totalPages;
$offset = ($page - 1) * $limit;
$paginatedUsers = array_slice($users, $offset, $limit);

function getUsersPageUrl($pageNum) {
    $params = $_GET;
    $params['page'] = $pageNum;
    return 'index.php?' . http_build_query($params);
}

// Stats (excluding admin)
$realUsers = array_filter($allUsers, fn($u) => ($u['role'] ?? '') !== 'admin');
$totalUsers = count($realUsers);
$activeUsers = count(array_filter($realUsers, function($u) {
    $planStatus = $u['plan_status'] ?? 'active';
    $status = $u['status'] ?? 'active';
    $expiresAt = !empty($u['plan_expires_at']) ? strtotime($u['plan_expires_at']) : null;
    $isExpired = ($planStatus === 'expired') || ($status === 'inactive') || ($status === 'suspended') || ($expiresAt !== null && $expiresAt < time());
    return !$isExpired;
}));
$onboardedUsers = 0;
foreach ($realUsers as $u) {
    if (!empty($u['business_name'])) {
        $onboardedUsers++;
    }
}
$unonboardedUsersCount = max(0, $totalUsers - $onboardedUsers);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users Directory | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-500: #F59E0B; --amber-600: #CA8A04; --amber-700: #B45309;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-200: #FECACA; --red-500: #DC2626; --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --teal-50: var(--rx-cloud-white); --teal-100: var(--rx-ice-blue); --teal-500: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 18px; --radius-xl: 22px; --radius-full: 999px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: var(--rx-font-body); background: var(--gray-50); color: var(--gray-900); font-size: 14px; line-height: 1.6; -webkit-font-smoothing: antialiased; }
        .layout-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 1.5rem 2rem; width: 100%; overflow-x: hidden; }
        @media (max-width: 1024px) { .main-content { padding: 1.25rem 1.5rem; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; } }
        @media (max-width: 480px) { .main-content { padding: 0.75rem; } }

        /* ── Page Header ── */
        .page-header {
            background: var(--white); border: 1px solid var(--gray-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 1rem 1.4rem; margin-bottom: 1.25rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }
        @media (max-width: 640px) { .page-header { flex-direction: column; align-items: flex-start; } }
        .header-left { display: flex; align-items: center; gap: 0.85rem; }
        .header-icon { width: 42px; height: 42px; border-radius: 12px; background: var(--green-gradient); display: flex; align-items: center; justify-content: center; flex-shrink: 0; box-shadow: 0 4px 10px rgba(52,168,83,0.2); }
        .header-icon svg { color: var(--rx-white); width: 18px; height: 18px; }
        .header-text h1 { font-size: 1.15rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; margin: 0; }
        .header-text span { font-size: 0.76rem; color: var(--gray-500); font-weight: 500; }

        /* ── Stats Row ── */
        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; margin-bottom: 1.25rem; }
        @media (max-width: 900px) { .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 500px) { .stats-row { grid-template-columns: 1fr; } }
        .stat-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 1rem 1.25rem; box-shadow: var(--shadow-sm); display: flex; align-items: center; gap: 0.85rem;
            transition: var(--transition);
        }
        .stat-card:hover { box-shadow: var(--shadow-md); transform: translateY(-1px); }
        .stat-icon { width: 38px; height: 38px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
        .stat-icon.green { background: var(--green-50); border: 1px solid var(--green-200); }
        .stat-icon.blue { background: var(--blue-50); border: 1px solid var(--blue-100); }
        .stat-icon.teal { background: var(--teal-50); border: 1px solid var(--teal-100); }
        .stat-icon.amber { background: var(--amber-50); border: 1px solid var(--amber-200); }
        .stat-info { display: flex; flex-direction: column; }
        .stat-value { font-size: 1.3rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; line-height: 1; }
        .stat-label { font-size: 0.7rem; font-weight: 600; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.04em; }

        /* ── Alerts ── */
        .alert { padding: 0.75rem 1rem; border-radius: var(--radius-md); margin-bottom: 1.25rem; font-size: 0.8rem; font-weight: 500; display: flex; align-items: center; gap: 0.5rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }

        /* ── Search/Filter Bar ── */
        .filter-bar {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            padding: 0.75rem 1rem; margin-bottom: 1.25rem; box-shadow: var(--shadow-sm);
            display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;
        }
        @media (max-width: 640px) { .filter-bar { flex-direction: column; } .filter-bar > * { width: 100%; } }
        .filter-input {
            flex: 1; min-width: 180px; padding: 0.5rem 0.75rem; border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm); font-family: inherit; font-size: 0.82rem; color: var(--gray-900);
            background: var(--white); outline: none; transition: var(--transition);
        }
        .filter-input:focus { border-color: var(--green-500); box-shadow: 0 0 0 3px rgba(52,168,83,0.06); }
        .filter-select {
            padding: 0.5rem 2rem 0.5rem 0.75rem; border: 1.5px solid var(--gray-200); border-radius: var(--radius-sm);
            font-family: inherit; font-size: 0.8rem; color: var(--gray-700); background: var(--white); outline: none;
            cursor: pointer; appearance: none; transition: var(--transition);
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 0.6rem center;
        }
        .filter-select:focus { border-color: var(--green-500); }

        /* ── Table Card ── */
        .table-card { background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm); }
        .table-card-header { padding: 1rem 1.25rem; border-bottom: 1px solid var(--gray-100); display: flex; align-items: center; justify-content: space-between; }
        .table-card-header h3 { font-size: 0.9rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.01em; }
        .table-card-header .result-count { font-size: 0.72rem; font-weight: 600; color: var(--gray-400); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; min-width: 800px; }
        th, td { padding: 0.75rem 1rem; border-bottom: 1px solid var(--gray-100); font-size: 0.82rem; }
        th { font-weight: 600; color: var(--gray-400); font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.05em; padding-top: 0; background: var(--white); }
        tbody tr { transition: background 0.1s ease; }
        tbody tr:hover td { background: var(--gray-50); }
        tbody tr:last-child td { border-bottom: none; }

        /* ── User Cell ── */
        .user-cell { display: flex; align-items: center; gap: 0.6rem; }
        .user-avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--green-gradient); display: flex; align-items: center; justify-content: center; font-size: 0.72rem; font-weight: 700; color: var(--rx-white); flex-shrink: 0; }
        .user-info { display: flex; flex-direction: column; }
        .user-name { font-weight: 600; color: var(--gray-900); font-size: 0.84rem; line-height: 1.2; }
        .user-email { font-size: 0.7rem; color: var(--gray-400); font-family: 'SF Mono', 'Fira Code', monospace; }

        /* ── Badges ── */
        .badge { font-size: 0.62rem; padding: 0.2rem 0.6rem; border-radius: var(--radius-full); font-weight: 700; display: inline-block; letter-spacing: 0.04em; text-transform: uppercase; white-space: nowrap; }
        .badge-green { background: var(--green-100); color: var(--green-700); }
        .badge-red { background: var(--red-100); color: var(--red-600); }
        .badge-blue { background: var(--blue-50); color: var(--blue-600); border: 1px solid var(--blue-100); }
        .badge-purple { background: var(--rx-cloud-white); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .badge-gray { background: var(--gray-100); color: var(--gray-500); }
        .badge-amber { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }

        /* ── Last Login ── */
        .login-active { display: inline-flex; align-items: center; gap: 0.35rem; background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); padding: 0.25rem 0.6rem; border-radius: var(--radius-full); font-size: 0.7rem; font-weight: 600; }
        .login-dot { width: 6px; height: 6px; border-radius: 50%; background: var(--green-500); box-shadow: 0 0 0 2px rgba(52,168,83,0.2); }
        .login-inactive { display: inline-flex; align-items: center; gap: 0.35rem; background: var(--gray-100); border: 1px solid var(--gray-200); color: var(--gray-400); padding: 0.25rem 0.6rem; border-radius: var(--radius-full); font-size: 0.7rem; font-weight: 600; }

        /* ── Actions ── */
        .actions-cell { display: flex; gap: 0.3rem; align-items: center; }
        .btn-icon {
            display: inline-flex; align-items: center; justify-content: center;
            width: 30px; height: 30px; border-radius: 7px; border: 1.5px solid var(--gray-200);
            background: var(--white); cursor: pointer; transition: var(--transition); text-decoration: none;
            position: relative;
        }
        .btn-icon svg { width: 13px; height: 13px; }
        .btn-icon:hover { border-color: var(--green-300); background: var(--green-50); }
        .btn-icon[data-tooltip]:hover::after {
            content: attr(data-tooltip); position: absolute; bottom: -28px; left: 50%; transform: translateX(-50%);
            background: var(--gray-900); color: var(--rx-white); font-size: 0.64rem; font-weight: 600; padding: 0.2rem 0.55rem;
            border-radius: 4px; white-space: nowrap; z-index: 20; pointer-events: none;
        }
        .btn-icon.view { color: var(--blue-500); border-color: var(--blue-200); background: var(--blue-50); }
        .btn-icon.login { color: var(--amber-600); border-color: var(--amber-200); background: var(--amber-50); }
        .btn-icon.disconnect { color: #D97706; border-color: #FDE68A; background: #FFFBEB; }
        .btn-icon.suspend { color: var(--red-500); border-color: var(--red-200); background: var(--red-50); }
        .btn-icon.activate { color: var(--green-600); border-color: var(--green-200); background: var(--green-50); }
        .btn-icon.delete { color: var(--red-600); border-color: var(--red-200); background: var(--red-50); }

        /* ── Empty State ── */
        .empty-state { text-align: center; padding: 3rem 1.5rem; color: var(--gray-400); }
        .empty-state-icon { width: 48px; height: 48px; border-radius: 50%; background: var(--gray-100); display: flex; align-items: center; justify-content: center; margin: 0 auto 0.75rem; font-size: 1.3rem; }

        /* ── Buttons ── */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.5rem 1rem; font-size: 0.8rem; font-weight: 600; border-radius: var(--radius-sm); cursor: pointer; text-decoration: none; transition: var(--transition); border: none; font-family: inherit; white-space: nowrap; }
        .btn-primary { background: var(--green-gradient); color: var(--rx-white); }
        .btn-primary:hover { box-shadow: 0 4px 12px rgba(52,168,83,0.3); transform: translateY(-1px); }
        /* ── Pagination ── */
        .pagination-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid var(--gray-200);
            flex-wrap: wrap;
            gap: 1rem;
        }
        .pagination-info {
            font-size: 0.8rem;
            color: var(--gray-500);
            font-weight: 500;
        }
        .pagination-info strong {
            color: var(--gray-800);
            font-weight: 700;
        }
        .pagination-links {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
        }
        .pagination-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 32px;
            height: 32px;
            padding: 0 0.55rem;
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
            color: var(--green-700);
            background: var(--green-50);
        }
        .pagination-link.active {
            background: var(--green-gradient);
            border-color: var(--green-500);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(52,168,83,0.3);
        }
        .pagination-link.disabled {
            background: var(--gray-50);
            border-color: var(--gray-100);
            color: var(--gray-300);
            cursor: not-allowed;
            pointer-events: none;
        }
        .pagination-ellipsis {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 24px;
            color: var(--gray-400);
            font-size: 0.85rem;
        }

        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-in { animation: fadeUp 0.35s ease both; }
        .delay-1 { animation-delay: 0.05s; } .delay-2 { animation-delay: 0.1s; } .delay-3 { animation-delay: 0.15s; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>
        <main class="main-content">

            <!-- ═══════ PAGE HEADER ═══════ -->
            <div class="page-header animate-in">
                <div class="header-left">
                    <div class="header-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    </div>
                    <div class="header-text">
                        <h1>User Accounts</h1>
                        <span>Manage users, subscriptions, and account status</span>
                    </div>
                </div>
            </div>

            <!-- ═══════ STATS ROW ═══════ -->
            <div class="stats-row animate-in delay-1">
                <div class="stat-card">
                    <div class="stat-icon blue">👥</div>
                    <div class="stat-info"><span class="stat-value"><?php echo $totalUsers; ?></span><span class="stat-label">Total Users</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon green">✅</div>
                    <div class="stat-info"><span class="stat-value"><?php echo $activeUsers; ?></span><span class="stat-label">Active</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon teal">🏢</div>
                    <div class="stat-info"><span class="stat-value"><?php echo $onboardedUsers; ?></span><span class="stat-label">Onboarded</span></div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon amber">⏳</div>
                    <div class="stat-info"><span class="stat-value"><?php echo $unonboardedUsersCount; ?></span><span class="stat-label">Unonboarded</span></div>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success animate-in">✅ <?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <!-- ═══════ SEARCH & FILTER BAR ═══════ -->
            <div class="filter-bar animate-in delay-2">
                <form method="GET" action="index.php" style="display:contents;">
                    <input type="hidden" name="route" value="admin/users">
                    <input type="text" name="search" class="filter-input" placeholder="🔍 Search by name or email..." value="<?php echo htmlspecialchars($search); ?>">
                    <select name="filter_plan" onchange="this.form.submit()" class="filter-select">
                        <option value="">All Plans</option>
                        <option value="Free Plan" <?php echo ($filterPlan === 'Free Plan') ? 'selected' : ''; ?>>Legacy access (older)</option>
                        <option value="Unpaid" <?= $filterPlan === 'Unpaid' ? 'selected' : '' ?>>Awaiting payment</option>
                        <option value="Free Trial" <?php echo ($filterPlan === 'Free Trial') ? 'selected' : ''; ?>>Legacy access</option>
                        <option value="Starter" <?php echo ($filterPlan === 'Starter') ? 'selected' : ''; ?>>Starter</option>
                        <option value="Individual" <?php echo ($filterPlan === 'Individual') ? 'selected' : ''; ?>>Individual</option>
                        <option value="Pro_Monthly" <?php echo ($filterPlan === 'Pro_Monthly') ? 'selected' : ''; ?>>Pro Monthly</option>
                        <option value="Pro_Quarterly" <?php echo ($filterPlan === 'Pro_Quarterly') ? 'selected' : ''; ?>>Pro Quarterly</option>
                        <option value="Pro_Yearly" <?php echo ($filterPlan === 'Pro_Yearly') ? 'selected' : ''; ?>>Pro Yearly</option>
                        <option value="Expired" <?php echo ($filterPlan === 'Expired') ? 'selected' : ''; ?>>Expired</option>
                    </select>
                    <select name="filter_status" onchange="this.form.submit()" class="filter-select">
                        <option value="">All Status</option>
                        <option value="active" <?php echo ($filterStatus === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo ($filterStatus === 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                    <select name="filter_onboarding" onchange="this.form.submit()" class="filter-select">
                        <option value="">All Onboarding</option>
                        <option value="completed" <?php echo ($filterOnboarding === 'completed') ? 'selected' : ''; ?>>Completed</option>
                        <option value="pending" <?php echo ($filterOnboarding === 'pending') ? 'selected' : ''; ?>>Pending</option>
                    </select>
                    <?php if (!empty($search) || !empty($filterPlan) || !empty($filterStatus) || !empty($filterOnboarding)): ?>
                        <a href="index.php?route=admin/users" class="btn btn-outline" style="height:38px;">Clear Filters</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- ═══════ USERS TABLE ═══════ -->
            <div class="table-card animate-in delay-3">
                <div class="table-card-header">
                    <h3>User Directory</h3>
                    <span class="result-count"><?php echo $totalFilteredUsers; ?> user<?php echo $totalFilteredUsers !== 1 ? 's' : ''; ?></span>
                </div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>User</th>
                                <th>Plan</th>
                                <th>Onboarding</th>
                                <th>Referral</th>
                                <th>Registered</th>
                                <th>Last Login</th>
                                <th style="width:180px;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($paginatedUsers)): ?>
                                <tr>
                                    <td colspan="7">
                                        <div class="empty-state">
                                            <div class="empty-state-icon">📭</div>
                                            <p style="font-weight:600;color:var(--gray-500);">No users found</p>
                                            <p style="font-size:0.78rem;color:var(--gray-400);">Try adjusting your search or filters</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($paginatedUsers as $user): ?>
                                    <?php $isAdmin = (($user['role'] ?? '') === 'admin'); ?>
                                    <tr>
                                        <!-- User -->
                                        <td>
                                            <div class="user-cell">
                                                <div class="user-avatar" <?php echo $isAdmin ? 'style="background: linear-gradient(135deg, var(--rx-navy) 0%, var(--rx-navy) 100%);"' : ''; ?>>
                                                    <?php echo strtoupper(substr($user['name'] ?? 'U', 0, 1)); ?>
                                                </div>
                                                <div class="user-info">
                                                    <span class="user-name"><?php echo htmlspecialchars($user['name']); ?></span>
                                                    <span class="user-email"><?php echo htmlspecialchars($user['email']); ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <?php if ($isAdmin): ?>
                                            <!-- System Admin - clean and without extra options or information -->
                                            <td colspan="5">
                                                <span class="badge" style="background: var(--rx-navy); color: var(--rx-white); padding: 0.3rem 0.8rem; font-size: 0.72rem; letter-spacing: 0.06em;">System Admin</span>
                                            </td>
                                            <!-- Actions: No options -->
                                            <td>
                                                <span style="color: var(--gray-400); font-size: 0.75rem; font-weight: 500;">&mdash;</span>
                                            </td>
                                        <?php else: ?>
                                            <!-- Plan -->
                                            <td>
                                                <?php if (!empty($user['is_expired'])): ?>
                                                    <span class="badge badge-red" title="Subscription Expired"> Expired</span>
                                                <?php elseif ($user['payment_plan'] === 'Starter'): ?>
                                                    <span class="badge badge-purple"><?php echo htmlspecialchars($user['payment_plan']); ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-blue"><?php echo htmlspecialchars($user['payment_plan']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Onboarding -->
                                            <td>
                                                <?php 
                                                $bizCount = (int)($user['business_count'] ?? 1);
                                                if (!empty($user['has_onboarded'])): ?>
                                                    <span class="badge badge-green"><?php echo $bizCount > 1 ? 'Done (' . $bizCount . ' Biz)' : 'Done'; ?></span>
                                                <?php else: ?>
                                                    <span class="badge badge-red">Pending</span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Referral Information (Replaces Status) -->
                                            <td>
                                                <?php if (!empty($user['referred_by_code'])): ?>
                                                    <span class="badge badge-purple" style="font-family:monospace;letter-spacing:0.04em;font-weight:700;"><?php echo htmlspecialchars($user['referred_by_code']); ?></span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Registered -->
                                            <td style="color:var(--gray-500);font-size:0.8rem;white-space:nowrap;"><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                            <!-- Last Login -->
                                            <td style="white-space:nowrap;">
                                                <?php if (!empty($user['last_login_at'])): ?>
                                                    <span class="login-active"><span class="login-dot"></span><?php echo htmlspecialchars(formatLastLoginRelative($user['last_login_at'])); ?></span>
                                                <?php else: ?>
                                                    <span class="login-inactive">Never</span>
                                                <?php endif; ?>
                                            </td>
                                            <!-- Actions -->
                                            <td>
                                                <div class="actions-cell">
                                                    <a href="index.php?route=admin/user-detail&id=<?php echo $user['id']; ?>" class="btn-icon view" data-tooltip="View Details">
                                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    </a>
                                                    <?php if ($user['email'] !== $_SESSION['user']['email']): ?>
                                                        <a href="index.php?route=admin/users&login_as_id=<?php echo $user['id']; ?>" class="btn-icon login" data-tooltip="Login as User">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/></svg>
                                                        </a>
                                                        <?php if (!empty($user['has_onboarded'])): ?>
                                                            <a href="index.php?route=admin/users&disconnect_id=<?php echo $user['id']; ?>" class="btn-icon disconnect" data-tooltip="Disconnect Business"
                                                               onclick="return confirm('Disconnect business for <?php echo htmlspecialchars(addslashes($user['name'])); ?>?\n\nThis resets their onboarding so they can connect a new business. The account will NOT be deleted.');">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18.84 8.16a6 6 0 0 0-8.49 0L7.47 11.04a6 6 0 0 0 0 8.49l1.41 1.41M5.16 15.84a6 6 0 0 0 8.49 0l2.88-2.88a6 6 0 0 0 0-8.49L15.12 3.06"/></svg>
                                                            </a>
                                                        <?php endif; ?>
                                                        <?php if ($user['status'] === 'active'): ?>
                                                            <a href="index.php?route=admin/users&toggle_id=<?php echo $user['id']; ?>&status=<?php echo $user['status']; ?>" class="btn-icon suspend" data-tooltip="Suspend">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="index.php?route=admin/users&toggle_id=<?php echo $user['id']; ?>&status=<?php echo $user['status']; ?>" class="btn-icon activate" data-tooltip="Activate">
                                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="20 6 9 17 4 12"/></svg>
                                                            </a>
                                                        <?php endif; ?>
                                                        <a href="index.php?route=admin/users&delete_id=<?php echo $user['id']; ?>" class="btn-icon delete" data-tooltip="Delete"
                                                           onclick="return confirm('Permanently delete <?php echo htmlspecialchars(addslashes($user['name'])); ?> and all data? This CANNOT be undone.');">
                                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($totalPages > 1): ?>
                    <div class="pagination-container">
                        <div class="pagination-info">
                            Showing <strong><?php echo $totalFilteredUsers > 0 ? ($offset + 1) : 0; ?></strong> to <strong><?php echo min($offset + $limit, $totalFilteredUsers); ?></strong> of <strong><?php echo $totalFilteredUsers; ?></strong> users
                        </div>
                        <div class="pagination-links">
                            <a href="<?php echo ($page > 1) ? getUsersPageUrl($page - 1) : '#'; ?>" class="pagination-link <?php echo ($page <= 1) ? 'disabled' : ''; ?>" aria-label="Previous Page">
                                &laquo; Prev
                            </a>
                            <?php
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);

                            if ($startPage > 1) {
                                echo '<a href="' . getUsersPageUrl(1) . '" class="pagination-link">1</a>';
                                if ($startPage > 2) {
                                    echo '<span class="pagination-ellipsis">&hellip;</span>';
                                }
                            }

                            for ($i = $startPage; $i <= $endPage; $i++) {
                                $activeClass = ($page == $i) ? 'active' : '';
                                echo '<a href="' . getUsersPageUrl($i) . '" class="pagination-link ' . $activeClass . '">' . $i . '</a>';
                            }

                            if ($endPage < $totalPages) {
                                if ($endPage < $totalPages - 1) {
                                    echo '<span class="pagination-ellipsis">&hellip;</span>';
                                }
                                echo '<a href="' . getUsersPageUrl($totalPages) . '" class="pagination-link">' . $totalPages . '</a>';
                            }
                            ?>
                            <a href="<?php echo ($page < $totalPages) ? getUsersPageUrl($page + 1) : '#'; ?>" class="pagination-link <?php echo ($page >= $totalPages) ? 'disabled' : ''; ?>" aria-label="Next Page">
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