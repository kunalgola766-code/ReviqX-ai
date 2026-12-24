<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

if (($_SESSION['user']['role'] ?? '') !== 'admin') redirect('/?route=login');

global $db;
$pdo = $db->getPdo();
$notice = '';
$error = '';
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed. Refresh and try again.';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));
        $storeId = (int)($_POST['store_id'] ?? 0);
        $ownerId = (int)($_POST['owner_id'] ?? 0);
        try {
            if ($action === 'archive_store' && $storeId > 0) {
                $stmt = $pdo->prepare('UPDATE businesses SET archived_at = UTC_TIMESTAMP() WHERE id = ? AND archived_at IS NULL');
                $stmt->execute([$storeId]);
                if ($stmt->rowCount() !== 1) throw new RuntimeException('Store could not be archived. Refresh the page and try again.');
                SecurityHelper::logAdminAction('archive_store', 'business #' . $storeId);
                $_SESSION['store_admin_notice'] = 'Store archived. Its payment and activity history remain available.';
            } elseif ($action === 'restore_store' && $storeId > 0) {
                $stmt = $pdo->prepare('UPDATE businesses SET archived_at = NULL WHERE id = ? AND archived_at IS NOT NULL');
                $stmt->execute([$storeId]);
                if ($stmt->rowCount() !== 1) throw new RuntimeException('Store could not be restored. Refresh the page and try again.');
                SecurityHelper::logAdminAction('restore_store', 'business #' . $storeId);
                $_SESSION['store_admin_notice'] = 'Store restored.';
            } elseif ($action === 'toggle_owner' && $ownerId > 0) {
                $user = $db->getUserById($ownerId);
                if (!$user || ($user['role'] ?? '') !== 'business') throw new RuntimeException('Store owner account was not found.');
                $nextStatus = ($user['status'] ?? '') === 'suspended' ? 'active' : 'suspended';
                $db->updateUserStatus($ownerId, $nextStatus);
                SecurityHelper::logAdminAction($nextStatus === 'suspended' ? 'suspend_store_owner' : 'activate_store_owner', 'user #' . $ownerId);
                $_SESSION['store_admin_notice'] = $nextStatus === 'suspended'
                    ? 'Owner access suspended for this account and its connected stores.'
                    : 'Owner access reactivated for this account and its connected stores.';
            } elseif ($action === 'preview_owner' && $ownerId > 0) {
                $owner = $db->getUserById($ownerId);
                if (!$owner || ($owner['role'] ?? '') !== 'business') {
                    throw new RuntimeException('Store owner account was not found.');
                }
                $storeCheck = $pdo->prepare('SELECT id FROM businesses WHERE id=? AND owner_id=? AND archived_at IS NULL');
                $storeCheck->execute([$storeId,$ownerId]);
                if (!$storeId || !$storeCheck->fetchColumn()) throw new RuntimeException('Choose an active store owned by this account.');
                $_SESSION['original_admin'] = $_SESSION['user'];
                $_SESSION['original_admin_referrer'] = '/?route=admin/stores';
                $_SESSION['admin_preview_mode'] = true;
                $_SESSION['user'] = [
                    'id' => (int)$owner['id'],
                    'email' => (string)$owner['email'],
                    'role' => 'business',
                    'name' => (string)$owner['name'],
                    'onboarding_completed' => (int)($owner['onboarding_completed'] ?? 0),
                ];
                $_SESSION['active_business_id'] = $storeId;
                SecurityHelper::logAdminAction('preview_store_panel', 'store #' . $storeId . ', user #' . $ownerId);
                redirect('/?route=business/dashboard');
            } else {
                throw new RuntimeException('Invalid store action.');
            }
            redirect('/?route=admin/stores' . (!empty($_GET['status']) ? '&status=' . rawurlencode((string)$_GET['status']) : ''));
        } catch (Throwable $e) {
            $error = $e instanceof RuntimeException ? $e->getMessage() : 'The store action could not be completed.';
        }
    }
}

$notice = $_SESSION['store_admin_notice'] ?? '';
unset($_SESSION['store_admin_notice']);
$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$categoryFilter = trim((string)($_GET['category'] ?? ''));
$planFilter = trim((string)($_GET['plan'] ?? ''));
$paymentFilter = trim((string)($_GET['payment'] ?? ''));
$dateType = ($_GET["date_type"] ?? "") === "expiry" ? "expiry" : "registered";
$dateFrom = trim((string)($_GET["date_from"] ?? ""));
$dateTo = trim((string)($_GET["date_to"] ?? ""));
$dateField = $dateType === "expiry" ? "s.plan_expires_at" : "s.created_at";
$sort = trim((string)($_GET['sort'] ?? 'newest'));
$sortSql = [
    'newest' => 's.created_at DESC, s.store_id DESC',
    'oldest' => 's.created_at ASC, s.store_id ASC',
    'expiry_asc' => 's.plan_expires_at IS NULL, s.plan_expires_at ASC, s.created_at DESC',
    'expiry_desc' => 's.plan_expires_at DESC, s.created_at DESC',
    'name' => 's.business_name ASC, s.owner_name ASC'
][$sort] ?? 's.created_at DESC, s.store_id DESC';
$limit = (int)($_GET['limit'] ?? 25);
if (!in_array($limit, [10, 25, 50, 100], true)) $limit = 25;
$page = max(1, (int)($_GET['page'] ?? 1));

$storeRowsSql = "SELECT 'store' AS record_type, b.id AS store_id, b.place_id, b.business_name,
        b.address AS business_address, b.business_type, b.custom_category, b.funnel_link, b.qr_code_path,
        b.logo_path, b.custom_review_link, b.ai_review_info, b.created_at, b.archived_at,
        u.id AS owner_id, u.name AS owner_name, u.email AS owner_email, COALESCE(NULLIF(b.phone,''), u.phone) AS owner_phone,
        u.status AS owner_status, u.payment_plan, u.plan_status, u.plan_expires_at,
        lp.order_id, lp.status AS payment_status, lp.amount AS payment_amount, lp.gateway AS payment_method, lp.created_at AS payment_date
    FROM businesses b
    JOIN users u ON u.id = b.owner_id AND u.role = 'business'
    LEFT JOIN payments lp ON lp.id = (SELECT MAX(p2.id) FROM payments p2 WHERE p2.user_id = u.id)
    UNION ALL
    SELECT 'pending' AS record_type, NULL AS store_id, NULL AS place_id, NULL AS business_name,
        NULL AS business_address, NULL AS business_type, NULL AS custom_category, NULL AS funnel_link,
        NULL AS qr_code_path, NULL AS logo_path, NULL AS custom_review_link, NULL AS ai_review_info,
        u.created_at, NULL AS archived_at, u.id AS owner_id, u.name AS owner_name, u.email AS owner_email,
        u.phone AS owner_phone, u.status AS owner_status, u.payment_plan, u.plan_status, u.plan_expires_at,
        lp.order_id, lp.status AS payment_status, lp.amount AS payment_amount, lp.gateway AS payment_method, lp.created_at AS payment_date
    FROM users u
    LEFT JOIN payments lp ON lp.id = (SELECT MAX(p2.id) FROM payments p2 WHERE p2.user_id = u.id)
    WHERE u.role = 'business'
      AND EXISTS (SELECT 1 FROM payments pc WHERE pc.user_id = u.id AND pc.status = 'completed')
      AND NOT EXISTS (SELECT 1 FROM businesses bx WHERE bx.owner_id = u.id)";
$baseSql = "SELECT s.*, CASE
    WHEN s.record_type = 'pending' THEN 'Pending activation'
    WHEN s.archived_at IS NOT NULL THEN 'Archived'
    WHEN s.owner_status = 'suspended' THEN 'Suspended'
    WHEN s.plan_status = 'expired' OR (s.plan_expires_at IS NOT NULL AND s.plan_expires_at <= UTC_TIMESTAMP()) THEN 'Expired'
    WHEN s.owner_status = 'active' AND s.plan_status = 'active' THEN 'Active'
    ELSE 'Inactive' END AS store_status
    FROM ({$storeRowsSql}) s";
$conditions = [];
$params = [];
if ($search !== '') {
    $conditions[] = "(COALESCE(s.business_name,'') LIKE ? OR s.owner_name LIKE ? OR s.owner_email LIKE ? OR COALESCE(s.owner_phone,'') LIKE ? OR CAST(COALESCE(s.store_id,s.owner_id) AS CHAR) LIKE ? OR COALESCE(s.place_id,'') LIKE ?)";
    $needle = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    array_push($params, $needle, $needle, $needle, $needle, $needle, $needle);
}
if ($statusFilter === 'archived') $conditions[] = "s.record_type='store' AND s.archived_at IS NOT NULL";
elseif ($statusFilter !== "") { $conditions[] = "store_status = ?"; $params[] = ucfirst(str_replace("_", " ", $statusFilter)); }
if ($categoryFilter !== '') { $conditions[] = "COALESCE(NULLIF(s.custom_category,''),s.business_type,'') = ?"; $params[] = $categoryFilter; }
if ($planFilter !== '') { $conditions[] = 's.payment_plan = ?'; $params[] = $planFilter; }
if ($paymentFilter !== '') { if ($paymentFilter === 'none') $conditions[] = 's.payment_status IS NULL'; else { $conditions[] = 's.payment_status = ?'; $params[] = $paymentFilter; } }
foreach ([[$dateFrom, ">="], [$dateTo, "<="]] as [$value, $operator]) {
    $field = $dateField;
    if ($value !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        $conditions[] = "{$field} {$operator} ?";
        $params[] = $value . ($operator === '<=' ? ' 23:59:59' : ' 00:00:00');
    }
}
$whereSql = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';
$countStmt = $pdo->prepare('SELECT COUNT(*) FROM (' . $baseSql . ') s' . $whereSql);
$countStmt->execute($params);
$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $limit));
$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;
$rowsStmt = $pdo->prepare($baseSql . $whereSql . " ORDER BY {$sortSql} LIMIT {$limit} OFFSET {$offset}");
$rowsStmt->execute($params);
$stores = $rowsStmt->fetchAll(PDO::FETCH_ASSOC);

$stats = $pdo->query("SELECT
    (SELECT COUNT(*) FROM businesses b WHERE b.archived_at IS NULL) AS total_stores,
    (SELECT COUNT(*) FROM businesses b JOIN users u ON u.id=b.owner_id WHERE b.archived_at IS NULL AND u.status='active' AND u.plan_status='active' AND (u.plan_expires_at IS NULL OR u.plan_expires_at > UTC_TIMESTAMP())) AS active_stores,
    (SELECT COUNT(DISTINCT b.owner_id) FROM businesses b JOIN users u ON u.id=b.owner_id WHERE b.archived_at IS NULL AND (u.plan_status='expired' OR (u.plan_expires_at IS NOT NULL AND u.plan_expires_at <= UTC_TIMESTAMP()))) AS expired_subscriptions,
    (SELECT COUNT(*) FROM users u WHERE u.role='business' AND EXISTS (SELECT 1 FROM payments p WHERE p.user_id=u.id AND p.status='completed') AND NOT EXISTS (SELECT 1 FROM businesses b WHERE b.owner_id=u.id)) AS pending_activations,
    (SELECT COALESCE(SUM(amount),0) FROM payments WHERE status='completed') AS revenue,
    (SELECT COUNT(*) FROM analytics_events WHERE event_type='generate_review') AS ai_review_drafts")->fetch(PDO::FETCH_ASSOC);
$categories = array_values(array_filter(array_unique(array_merge(require __DIR__ . "/../../modules/business/categories.php", $pdo->query("SELECT DISTINCT COALESCE(NULLIF(custom_category,''), business_type) FROM businesses WHERE archived_at IS NULL ORDER BY 1 LIMIT 200")->fetchAll(PDO::FETCH_COLUMN)))));
$plans = $pdo->query("SELECT DISTINCT payment_plan FROM users WHERE role='business' AND payment_plan IS NOT NULL AND payment_plan<>'' ORDER BY payment_plan LIMIT 100")->fetchAll(PDO::FETCH_COLUMN);
$pageParams = $_GET;
$pageUrl = static function (int $pageNumber) use ($pageParams): string { $pageParams['page'] = $pageNumber; return 'index.php?' . http_build_query($pageParams); };
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Store Management | Reviqx AI</title>
<link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/design-system.css">
<style>
.stores-page{min-width:0;padding:26px clamp(16px,2.2vw,34px) 38px}.stores-head{display:flex;align-items:flex-end;justify-content:space-between;gap:18px;margin-bottom:20px}.stores-head h1{font-family:var(--rx-font-heading);font-size:clamp(1.7rem,2.5vw,2.15rem);line-height:1.15;margin:0 0 6px}.stores-head p{color:var(--rx-text-secondary);margin:0}.stores-stats{display:grid;grid-template-columns:repeat(6,minmax(130px,1fr));gap:12px;margin:0 0 18px}.stores-stat{background:var(--rx-white);border:1px solid var(--rx-border);border-radius:14px;padding:15px 16px;min-width:0}.stores-stat strong{display:block;color:var(--rx-navy);font-size:1.35rem;line-height:1.2;overflow:hidden;text-overflow:ellipsis}.stores-stat span{display:block;color:var(--rx-text-secondary);font-size:.8rem;margin-top:4px}.stores-panel{background:var(--rx-white);border:1px solid var(--rx-border);border-radius:16px;overflow:hidden}.stores-filter{display:grid;grid-template-columns:minmax(220px,1.7fr) repeat(4,minmax(120px,1fr));gap:10px;padding:14px;border-bottom:1px solid var(--rx-border);align-items:center}.stores-filter input,.stores-filter select{width:100%;min-width:0;height:40px;border:1px solid var(--rx-border);border-radius:9px;padding:0 11px;font:inherit;color:var(--rx-navy);background:white}.stores-filter-extra{grid-column:1/-1;display:grid;grid-template-columns:repeat(4,minmax(130px,1fr)) auto auto;gap:10px;align-items:center}.stores-filter button,.stores-reset,.store-action,.store-menu summary{height:39px;padding:0 13px;border-radius:9px;border:1px solid var(--rx-border);background:var(--rx-white);color:var(--rx-deep-blue);font:600 .86rem var(--rx-font-body);cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}.stores-filter .filter-submit{background:var(--rx-deep-blue);color:white;border-color:var(--rx-deep-blue)}.stores-table-wrap{overflow:auto}.stores-table{border-collapse:collapse;width:100%;min-width:1050px}.stores-table th,.stores-table td{padding:12px 12px;text-align:left;border-bottom:1px solid #e7eff6;vertical-align:middle}.stores-table th{background:#f8fbfe;color:var(--rx-text-secondary);font-size:.73rem;text-transform:uppercase;letter-spacing:.04em;white-space:nowrap}.stores-table td{font-size:.86rem;color:var(--rx-navy)}.store-identity{display:flex;align-items:center;gap:10px;min-width:200px}.store-avatar{width:36px;height:36px;border:1px solid var(--rx-border);border-radius:10px;object-fit:cover;background:#eff7fd;display:grid;place-items:center;color:var(--rx-deep-blue);font-weight:700;flex:none}.store-identity strong,.store-identity small{display:block}.store-identity small{max-width:220px;color:var(--rx-text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.store-badge{display:inline-flex;align-items:center;border-radius:30px;padding:4px 9px;font-size:.75rem;font-weight:650;white-space:nowrap;background:#eef6fc;color:#315879}.store-badge.active{background:#e8f7f0;color:#176a48}.store-badge.expired,.store-badge.suspended{background:#fff0ef;color:#a83b35}.store-badge.pending{background:#fff6df;color:#855f00}.store-row-actions{display:flex;align-items:center;gap:7px;white-space:nowrap}.store-menu{position:relative}.store-menu summary{width:36px;padding:0;font-size:1.2rem;list-style:none}.store-menu summary::-webkit-details-marker{display:none}.store-menu[open] .store-menu-items{position:absolute;right:0;z-index:10;min-width:170px;padding:6px;background:white;border:1px solid var(--rx-border);border-radius:10px;box-shadow:0 10px 25px #02102418}.store-menu-items form{margin:0}.store-menu-items button,.store-menu-items a{display:block;width:100%;padding:9px 10px;border:0;border-radius:7px;background:transparent;text-align:left;color:var(--rx-navy);font:500 .84rem var(--rx-font-body);text-decoration:none;cursor:pointer}.store-menu-items button:hover,.store-menu-items a:hover{background:#f1f7fc}.stores-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 16px;color:var(--rx-text-secondary);font-size:.82rem}.stores-pager{display:flex;gap:6px}.stores-pager a,.stores-pager span{min-width:34px;height:34px;padding:0 9px;border:1px solid var(--rx-border);border-radius:8px;display:grid;place-items:center;text-decoration:none;color:var(--rx-deep-blue)}.stores-pager .current{background:var(--rx-deep-blue);color:white;border-color:var(--rx-deep-blue)}.stores-alert{padding:11px 14px;margin:0 0 14px;border:1px solid var(--rx-border);border-radius:10px;background:white}.stores-empty{padding:32px;text-align:center;color:var(--rx-text-secondary)}
@media(max-width:1100px){.stores-stats{grid-template-columns:repeat(3,minmax(130px,1fr))}.stores-filter{grid-template-columns:repeat(3,minmax(130px,1fr))}.stores-filter-extra{grid-template-columns:repeat(3,minmax(130px,1fr))}}
@media(max-width:640px){.stores-page{padding:18px 12px 28px}.stores-head{align-items:flex-start}.stores-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.stores-stat{padding:12px}.stores-stat strong{font-size:1.16rem}.stores-filter{grid-template-columns:1fr 1fr;padding:11px}.stores-filter input[type=search],.stores-filter-extra{grid-column:1/-1}.stores-filter-extra{grid-template-columns:1fr 1fr}.stores-footer{align-items:flex-start;flex-direction:column}}
</style></head><body>
<div class="layout-container"><?php
include __DIR__ . '/sidebar.php'; ?><main class="main-content stores-page">
<header class="stores-head" style="justify-content:flex-end"><a class="store-action" style="background:#052659;color:white" href="index.php?route=admin/create-store">+ Create New Store</a></header>
<?php
if ($notice !== ''): ?><div class="stores-alert" role="status"><?= $escape($notice) ?></div><?php
endif; ?>
<?php
if ($error !== ''): ?><div class="stores-alert" role="alert"><?= $escape($error) ?></div><?php
endif; ?>
<section class="stores-stats" aria-label="Store overview">
<?php
foreach ([['Total Stores',(int)$stats['total_stores']],['Active Stores',(int)$stats['active_stores']],['Expired Subscriptions',(int)$stats['expired_subscriptions']],['Pending Activations',(int)$stats['pending_activations']],['Total Revenue','₹'.number_format((float)$stats['revenue'],2)],['AI Review Drafts',number_format((int)$stats['ai_review_drafts'])]] as [$label,$value]): ?>
<div class="stores-stat"><strong><?= $escape($value) ?></strong><span><?= $escape($label) ?></span></div>
<?php
endforeach; ?></section>
<?php
$drafts = [];
try {
    $pending = $pdo->prepare("SELECT d.id, d.data, p.status FROM admin_store_drafts d LEFT JOIN payments p ON p.order_id=d.order_id
        WHERE d.admin_id=? AND d.store_id IS NULL AND (d.data<>'{}' OR d.order_id IS NOT NULL) ORDER BY d.updated_at DESC LIMIT 25");
    $pending->execute([(int)$_SESSION['user']['id']]);
    $drafts = $pending->fetchAll();
} catch (Throwable $e) {
    // Pending drafts are optional; a missing drafts table must not break store management.
    if (function_exists('write_debug_log')) {
        write_debug_log('Admin Stores', 'Pending store drafts are unavailable; the store list remains available.');
    }
}
?>
<?php
if ($drafts): ?>
<section class="stores-panel" style="margin-bottom:18px;padding:16px">
<h2>Pending stores</h2>
<?php
foreach ($drafts as $item): $info=json_decode($item['data'],true); ?>
<div class="stores-footer">
<span><?= $escape(($info['name'] ?? '') ?: ($info['email'] ?? 'New store')) ?> · <?= $escape($item['status'] ? ucfirst($item['status']).' payment' : 'Draft') ?></span>
<a class="store-action" href="index.php?route=admin/create-store&amp;id=<?= $escape($item['id']) ?>">Resume</a>
</div>
<?php
endforeach ?>
</section>
<?php
endif ?>
<section class="stores-panel">
<form class="stores-filter" method="get" action="index.php">
<input type="hidden" name="route" value="admin/stores">
<input type="search" name="q" value="<?= $escape($search) ?>" placeholder="Search store, owner, email, phone or ID" aria-label="Search stores">
<select name="status" aria-label="Store status"><option value="">All store statuses</option><?php
foreach (['Active','Expired','Suspended','Inactive','Pending activation','Archived'] as $v): ?><option value="<?= $escape(strtolower(str_replace(' ','_',$v))) ?>" <?= $statusFilter===strtolower(str_replace(' ','_',$v))?'selected':'' ?>><?= $escape($v) ?></option><?php
endforeach; ?></select>
<select name="category" aria-label="Category"><option value="">All categories</option><?php
foreach ($categories as $category): ?><option value="<?= $escape($category) ?>" <?= $categoryFilter===$category?'selected':'' ?>><?= $escape($category) ?></option><?php
endforeach; ?></select>
<select name="plan" aria-label="Subscription plan"><option value="">All plans</option><?php
foreach ($plans as $planOption): ?><option value="<?= $escape($planOption) ?>" <?= $planFilter===$planOption?'selected':'' ?>><?= $escape($planOption) ?></option><?php
endforeach; ?></select>
<select name="payment" aria-label="Payment status"><option value="">All payment statuses</option><?php
foreach (['completed'=>'Completed','pending'=>'Pending','failed'=>'Failed','cancelled'=>'Cancelled','none'=>'No payment'] as $v=>$label): ?><option value="<?= $v ?>" <?= $paymentFilter===$v?'selected':'' ?>><?= $escape($label) ?></option><?php
endforeach; ?></select>
<div class="stores-filter-extra" style="grid-template-columns:repeat(auto-fit,minmax(140px,1fr))">
<fieldset style="grid-column:1/-1;display:flex;align-items:flex-end;flex-wrap:wrap;gap:10px;border:0;padding:0;margin:0;min-width:0"><legend class="sr-only">Date range</legend><select style="flex:1 1 140px" name="date_type" aria-label="Date type"><option value="registered">Registered</option><option value="expiry" <?= $dateType==="expiry"?"selected":"" ?>>Expires</option></select>
<label style="flex:1 1 160px">From<input type="date" name="date_from" value="<?= $escape($dateFrom) ?>"></label>
<label style="flex:1 1 160px">To<input type="date" name="date_to" value="<?= $escape($dateTo) ?>"></label></fieldset>

<select name="sort" aria-label="Sort stores"><option value="newest" <?= $sort==='newest'?'selected':'' ?>>Newest</option><option value="oldest" <?= $sort==='oldest'?'selected':'' ?>>Oldest</option><option value="expiry_asc" <?= $sort==='expiry_asc'?'selected':'' ?>>Expiry soonest</option><option value="expiry_desc" <?= $sort==='expiry_desc'?'selected':'' ?>>Expiry latest</option><option value="name" <?= $sort==='name'?'selected':'' ?>>Business name</option></select>
<select name="limit" aria-label="Rows per page"><?php
foreach ([10,25,50,100] as $size): ?><option value="<?= $size ?>" <?= $limit===$size?'selected':'' ?>><?= $size ?> per page</option><?php
endforeach; ?></select>
<button class="filter-submit" type="submit">Apply filters</button><a class="stores-reset" href="index.php?route=admin/stores">Reset</a>
</div></form>
<div class="stores-table-wrap"><table class="stores-table"><thead><tr><th>Store ID</th><th>Business</th><th>Owner</th><th>Mobile</th><th>Category</th><th>Plan</th><th>Status</th><th>Expires</th><th>Payment</th><th>Actions</th></tr></thead><tbody>
<?php
if (!$stores): ?><tr><td colspan="10" class="stores-empty">No stores match these filters.</td></tr><?php
endif; ?>
<?php
foreach ($stores as $store):
    $isPending = $store['record_type'] === 'pending';
    $statusClass = strtolower(str_replace(' ', '-', (string)$store['store_status']));
    $category = $store['custom_category'] ?: ($store['business_type'] ?: '—');
    $logoPath = (string)($store['logo_path'] ?? '');
    $logoPath = (preg_match('~^(?:uploads/|/uploads/)~', $logoPath) && !str_contains($logoPath, '..')) ? $logoPath : '';
?>
<tr><td><?= $isPending ? '—' : '#'.(int)$store['store_id'] ?></td>
<td><div class="store-identity"><div class="store-avatar"><?php
if ($logoPath !== ''): ?><img src="<?= $escape($logoPath) ?>" alt="" class="store-avatar"><?php
else: ?><?= $escape(strtoupper(substr((string)($store['business_name'] ?: $store['owner_name']),0,1))) ?><?php
endif; ?></div><div><strong><?= $escape($store['business_name'] ?: 'Awaiting store setup') ?></strong><small><?= $escape($store['place_id'] ?: 'Paid account · setup pending') ?></small></div></div></td>
<td><strong><?= $escape($store['owner_name']) ?></strong><small style="display:block;color:var(--rx-text-secondary)"><?= $escape($store['owner_email']) ?></small></td>
<td><?= $escape($store['owner_phone'] ?: '—') ?></td><td><?= $escape($category) ?></td><td><?= $escape($store['payment_plan'] ?: 'Unassigned') ?></td>
<td><span class="store-badge <?= $escape($statusClass) ?>"><?= $escape($store['store_status']) ?></span></td><td><?= $store['plan_expires_at'] ? $escape(date('d M Y',strtotime($store['plan_expires_at']))) : '—' ?></td>
<td><?= $escape(ucfirst((string)($store['payment_status'] ?: 'none'))) ?></td>
<td><div class="store-row-actions">
<?php
if (!$isPending): ?><a class="store-action" href="index.php?route=admin/business-detail&amp;place_id=<?= rawurlencode((string)$store['place_id']) ?>">View details</a><?php
else: ?><a class="store-action" href="index.php?route=admin/user-detail&amp;id=<?= (int)$store['owner_id'] ?>">View details</a><?php
endif; ?>
<?php
if (!$isPending): ?><form method="post" action="index.php?route=admin/stores" class="store-preview-form" style="margin:0"><?= Csrf::inputField() ?><input type="hidden" name="action" value="preview_owner"><input type="hidden" name="owner_id" value="<?= (int)$store['owner_id'] ?>"><input type="hidden" name="store_id" value="<?= (int)$store['store_id'] ?>"><button class="store-action" type="submit">Preview owner panel</button></form><?php
endif; ?>
<details class="store-menu"><summary aria-label="More store actions">⋯</summary><div class="store-menu-items">
<?php
if (!$isPending): ?><?php
if ($store['archived_at']): ?><form method="post"><?= Csrf::inputField() ?><input type="hidden" name="action" value="restore_store"><input type="hidden" name="store_id" value="<?= (int)$store['store_id'] ?>"><button>Restore store</button></form><?php
else: ?><form method="post" onsubmit="return confirm('Archive this store? Its history will be preserved.')"><?= Csrf::inputField() ?><input type="hidden" name="action" value="archive_store"><input type="hidden" name="store_id" value="<?= (int)$store['store_id'] ?>"><button>Archive store</button></form><?php
endif; ?><?php
endif; ?>
<form method="post" onsubmit="return confirm('This changes access for every store connected to this owner account.')"><?= Csrf::inputField() ?><input type="hidden" name="action" value="toggle_owner"><input type="hidden" name="owner_id" value="<?= (int)$store['owner_id'] ?>"><button><?= $store['owner_status']==='suspended'?'Reactivate owner':'Suspend owner' ?></button></form>
</div></details></div></td></tr>
<?php
endforeach; ?>
</tbody></table></div>
<footer class="stores-footer"><span>Showing <?= $totalRows ? $offset+1 : 0 ?>–<?= min($offset+$limit,$totalRows) ?> of <?= number_format($totalRows) ?> records</span><nav class="stores-pager" aria-label="Store pages"><?php
if ($page>1): ?><a href="<?= $escape($pageUrl($page-1)) ?>" aria-label="Previous page">‹</a><?php
endif; ?><span class="current"><?= $page ?> / <?= $totalPages ?></span><?php
if ($page<$totalPages): ?><a href="<?= $escape($pageUrl($page+1)) ?>" aria-label="Next page">›</a><?php
endif; ?></nav></footer>
</section></main></div>
<script>document.querySelectorAll('.store-menu').forEach(menu=>menu.addEventListener('toggle',()=>{if(menu.open)document.querySelectorAll('.store-menu[open]').forEach(other=>{if(other!==menu)other.open=false})}));</script>
</body></html>
