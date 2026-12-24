<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

require_once __DIR__ . '/../../modules/coupons/CouponService.php';
if (($_SESSION['user']['role'] ?? '') !== 'admin') redirect('/?route=login');
$pdo = $db->getPdo();
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security session expired. Refresh and try again.';
    } else {
        try {
            $action = $_POST['action'] ?? '';
            if ($action === 'save') CouponService::save($db, $_POST);
            elseif (in_array($action, ['activate', 'deactivate', 'archive'], true))
                CouponService::changeStatus($db, (int)($_POST['id'] ?? 0), $action);
            else throw new CouponException('Invalid action.');
            $_SESSION['coupon_admin_notice'] = 'Coupon updated.';
            redirect('/?route=admin/coupons');
        } catch (CouponException $e) {
            $error = $e->getMessage();
        } catch (Throwable $e) {
            $error = 'Could not save the coupon. Please try again.';
        }
    }
}
$notice = $_SESSION['coupon_admin_notice'] ?? '';
unset($_SESSION['coupon_admin_notice']);
$stats = $pdo->query("SELECT COUNT(*) total,
    COALESCE(SUM(status='active' AND archived_at IS NULL AND starts_at <= UTC_TIMESTAMP() AND expires_at > UTC_TIMESTAMP()),0) active,
    COALESCE(SUM(archived_at IS NULL AND expires_at <= UTC_TIMESTAMP()),0) expired FROM coupons")->fetch(PDO::FETCH_ASSOC);
$sales = $pdo->query("SELECT COUNT(*) redemptions, COALESCE(SUM(discount_amount),0) discounts,
    COALESCE(SUM(payable_amount),0) revenue FROM coupon_redemptions WHERE status='completed'")->fetch(PDO::FETCH_ASSOC);
$search = is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '';
$filter = $_GET['status'] ?? '';
$filters = [
    'active' => "c.status='active' AND c.archived_at IS NULL AND c.starts_at <= UTC_TIMESTAMP() AND c.expires_at > UTC_TIMESTAMP()",
    'inactive' => "c.status='inactive' AND c.archived_at IS NULL",
    'scheduled' => "c.status='active' AND c.archived_at IS NULL AND c.starts_at > UTC_TIMESTAMP()",
    'expired' => "c.archived_at IS NULL AND c.expires_at <= UTC_TIMESTAMP()",
    'archived' => "c.archived_at IS NOT NULL"
];
$where = []; $args = [];
if ($search !== '') {
    $like = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    $where[] = "(c.code LIKE ? ESCAPE '!' OR c.name LIKE ? ESCAPE '!')";
    $args = [$like, $like];
}
if (isset($filters[$filter])) $where[] = '(' . $filters[$filter] . ')';
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$count = $pdo->prepare('SELECT COUNT(*) FROM coupons c' . $whereSql);
$count->execute($args);
$pages = max(1, (int)ceil($count->fetchColumn() / 25));
$page = max(1, min($pages, (int)($_GET['page'] ?? 1)));
$offset = ($page - 1) * 25;
$q = $pdo->prepare("SELECT c.*, (SELECT COUNT(*) FROM coupon_redemptions r
    WHERE r.coupon_id=c.id AND r.status='completed') AS used
    FROM coupons c" . $whereSql . " ORDER BY c.id DESC LIMIT 25 OFFSET " . $offset);
$q->execute($args); $rows = $q->fetchAll(PDO::FETCH_ASSOC);
$editing = null;
if (!empty($_GET['edit'])) {
    $q = $pdo->prepare('SELECT * FROM coupons WHERE id=? AND archived_at IS NULL');
    $q->execute([(int)$_GET['edit']]); $editing = $q->fetch(PDO::FETCH_ASSOC) ?: null;
}
$form = $editing ?: ['id'=>0, 'name'=>'', 'code'=>'', 'discount_type'=>'percent', 'discount_value'=>'',
    'max_discount'=>'', 'min_purchase'=>'', 'plans'=>implode(',', CouponService::PLANS), 'purchases'=>'both',
    'starts_at'=>gmdate('Y-m-d H:i:s'), 'expires_at'=>gmdate('Y-m-d H:i:s', time()+2592000),
    'usage_limit'=>null, 'customer_limit'=>1, 'status'=>'active'];
$h = static fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
$dateInput = static fn($v) => str_replace(' ', 'T', substr((string)$v, 0, 16));
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Coupons | Reviqx AI</title><link rel="stylesheet" href="assets/css/style.css">
<style>
body{margin:0;background:#f5faff;color:#021024;font:15px/1.5 var(--rx-font-body,Arial,sans-serif)}
.cp-main{padding:24px 28px 40px;min-width:0}
.cp-main h1,.cp-main h2{font-family:Georgia,serif;line-height:1.2;margin:0 0 10px}
.cp-main h1{font-size:36px}.cp-main h2{font-size:23px}
.cp-muted{color:#45607b}.cp-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:12px;margin:24px 0}
.cp-box{background:white;border:1px solid #d4e4f2;border-radius:16px;padding:18px;box-shadow:0 5px 18px #05265909}
.cp-stat strong{display:block;color:#052659;font-size:25px}.cp-stat span{color:#45607b;font-size:13px}
.cp-main details,.cp-table-wrap{margin:16px 0}.cp-main summary{cursor:pointer;font-weight:700;color:#052659}
.cp-form{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px;margin-top:18px}
.cp-main label{display:grid;gap:5px;font-weight:600;font-size:14px}
.cp-main input:not([type=checkbox]),.cp-main select,.cp-main button,.cp-action{font:inherit;border:1px solid #c6dbea;border-radius:9px;padding:9px 11px;background:white;color:#052659}
.cp-main button,.cp-action{cursor:pointer;text-decoration:none;display:inline-block;font-weight:600}
.cp-main .cp-primary{background:#052659;color:white;border-color:#052659}
.cp-checks{display:flex;gap:14px;flex-wrap:wrap;align-items:center}.cp-checks label{display:flex;align-items:center;gap:4px}
.cp-table-wrap{overflow:auto}.cp-main table{border-collapse:collapse;width:100%;min-width:760px;text-align:left}
.cp-main th,.cp-main td{padding:11px 8px;border-bottom:1px solid #dbe8f2;vertical-align:top}
.cp-actions{display:flex;gap:5px;flex-wrap:wrap}.cp-actions form{margin:0}.cp-actions button,.cp-actions a{font-size:12px;padding:5px 8px}
.cp-status{border-radius:20px;background:#e4f2fd;padding:3px 8px;white-space:nowrap}
.cp-alert{padding:12px;border:1px solid #bcd8ed;border-radius:10px;margin:12px 0}
@media(max-width:900px){.cp-main{padding:24px 16px 30px}.cp-stats{margin:16px 0}}
</style></head><body>
<div class="layout-container">
<?php
include __DIR__ . '/sidebar.php'; ?>
<main class="cp-main">
<h1>Coupons</h1><p class="cp-muted">Manage subscription discounts and track redemptions.</p>
<?php
if ($error || $notice): ?><div class="cp-alert" role="status"><?= $h($error ?: $notice) ?></div><?php
endif; ?>
<div class="cp-stats">
<?php
foreach (['Total coupons'=>$stats['total'], 'Active coupons'=>$stats['active'], 'Expired coupons'=>$stats['expired'],
    'Successful redemptions'=>$sales['redemptions'], 'Discounts provided'=>'₹'.number_format($sales['discounts'],2),
    'Coupon revenue'=>'₹'.number_format($sales['revenue'],2)] as $label=>$value): ?>
    <div class="cp-box cp-stat"><strong><?= $h($value) ?></strong><span><?= $h($label) ?></span></div>
<?php
endforeach; ?>
</div>
<details class="cp-box" id="coupon-form" <?= $editing || $error ? 'open' : '' ?>>
<summary><?= $editing ? 'Edit coupon' : 'Create coupon' ?></summary>
<form method="post" class="cp-form">
<?= Csrf::renderToken() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$form['id'] ?>">
<label>Coupon name<input name="name" required maxlength="150" value="<?= $h($form['name']) ?>"></label>
<label>Code <small>Leave blank to generate</small><input name="code" maxlength="50" value="<?= $h($form['code']) ?>"></label>
<label>Discount type<select name="discount_type">
<?php
foreach (['percent'=>'Percentage','fixed'=>'Fixed amount (₹)'] as $v=>$l): ?><option value="<?= $v ?>" <?= $form['discount_type']===$v?'selected':'' ?>><?= $l ?></option><?php
endforeach; ?>
</select></label>
<label>Discount value<input type="number" step="0.01" min="0.01" required name="discount_value" value="<?= $h($form['discount_value']) ?>"></label>
<label>Maximum discount (₹, optional)<input type="number" step="0.01" min="0" name="max_discount" value="<?= $h($form['max_discount']) ?>"></label>
<label>Minimum purchase (₹, optional)<input type="number" step="0.01" min="0" name="min_purchase" value="<?= $h($form['min_purchase']) ?>"></label>
<label>Applicable purchases<select name="purchases">
<?php
foreach (['both'=>'Both','first'=>'First purchase','renewal'=>'Renewal'] as $v=>$l): ?><option value="<?= $v ?>" <?= $form['purchases']===$v?'selected':'' ?>><?= $l ?></option><?php
endforeach; ?>
</select></label>
<label>Status<select name="status"><option value="active" <?= $form['status']==='active'?'selected':'' ?>>Active</option>
<option value="inactive" <?= $form['status']==='inactive'?'selected':'' ?>>Inactive</option></select></label>
<label>Starts (UTC)<input type="datetime-local" name="starts_at" required value="<?= $h($dateInput($form['starts_at'])) ?>"></label>
<label>Expires (UTC)<input type="datetime-local" name="expires_at" required value="<?= $h($dateInput($form['expires_at'])) ?>"></label>
<label>Total usage limit<input type="number" min="1" name="usage_limit" value="<?= $h($form['usage_limit']) ?>"></label>
<label>Per-customer limit<input type="number" min="1" required name="customer_limit" value="<?= $h($form['customer_limit']) ?>"></label>
<div class="cp-checks"><label><input type="checkbox" name="unlimited" value="1" <?= $form['usage_limit']===null?'checked':'' ?>> Unlimited total usage</label></div>
<fieldset class="cp-checks"><legend>Applicable plans</legend>
<label><input type="checkbox" id="cp-all"> All plans</label>
<?php
foreach (CouponService::PLANS as $i=>$plan): ?><label><input class="cp-plan" type="checkbox" name="plans[]" value="<?= $plan ?>" <?= in_array($plan,explode(',',$form['plans']),true)?'checked':'' ?>><?= ['Monthly','Quarterly','Annual'][$i] ?></label><?php
endforeach; ?>
</fieldset>
<div><button class="cp-primary" type="submit">Save coupon</button></div>
</form></details>
<section class="cp-box cp-table-wrap">
<h2>Coupon codes</h2>
<form method="get" class="cp-actions"><input type="hidden" name="route" value="admin/coupons">
<input name="q" placeholder="Search code or name" value="<?= $h($search) ?>" aria-label="Search coupons">
<select name="status" aria-label="Filter status"><option value="">All statuses</option>
<?php
foreach ($filters as $v=>$unused): ?><option value="<?= $v ?>" <?= $filter===$v?'selected':'' ?>><?= ucfirst($v) ?></option><?php
endforeach; ?></select>
<button>Filter</button></form>
<table><thead><tr><th>Code</th><th>Discount</th><th>Plans</th><th>Usage</th><th>Expires (UTC)</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php
foreach ($rows as $r):
    $state = $r['archived_at'] ? 'archived' : ($r['expires_at'] <= gmdate('Y-m-d H:i:s') ? 'expired' :
        ($r['status']==='inactive' ? 'inactive' : ($r['starts_at'] > gmdate('Y-m-d H:i:s') ? 'scheduled' : 'active')));
?>
<tr><td><strong><?= $h($r['code']) ?></strong><br><span class="cp-muted"><?= $h($r['name']) ?></span></td>
<td><?= $r['discount_type']==='percent' ? $h(rtrim(rtrim($r['discount_value'],'0'),'.')).'%' : '₹'.number_format($r['discount_value'],2) ?></td>
<td><?= $h(str_replace(['Pro_','Yearly'],['','Annual'],$r['plans'])) ?></td>
<td><?= (int)$r['used'] ?> / <?= $r['usage_limit']===null?'∞':(int)$r['usage_limit'] ?></td>
<td><?= $h($r['expires_at']) ?></td><td><span class="cp-status"><?= $h(ucfirst($state)) ?></span></td>
<td><div class="cp-actions"><button type="button" data-copy="<?= $h($r['code']) ?>">Copy</button>
<?php
if (!$r['archived_at']): ?><a class="cp-action" href="?route=admin/coupons&amp;edit=<?= (int)$r['id'] ?>#coupon-form">Edit</a>
<?php
foreach ([$r['status']==='active'?'deactivate':'activate','archive'] as $action): ?>
<form method="post" <?= $action==='archive'?'onsubmit="return confirm(\'Archive this coupon?\')"':'' ?>>
<?= Csrf::renderToken() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button name="action" value="<?= $action ?>"><?= ucfirst($action) ?></button></form><?php
endforeach; ?>
<?php
endif; ?></div></td></tr>
<?php
endforeach; ?>
<?php
if (!$rows): ?><tr><td colspan="7">No matching coupons.</td></tr><?php
endif; ?>
</tbody></table>
<p class="cp-muted">Page <?= $page ?> of <?= $pages ?>
<?php
if ($page>1): ?><a href="?<?= $h(http_build_query(['route'=>'admin/coupons','q'=>$search,'status'=>$filter,'page'=>$page-1])) ?>">Previous</a><?php
endif; ?>
<?php
if ($page<$pages): ?><a href="?<?= $h(http_build_query(['route'=>'admin/coupons','q'=>$search,'status'=>$filter,'page'=>$page+1])) ?>">Next</a><?php
endif; ?></p>
</section></main>
</div>
<script>
const plans=[...document.querySelectorAll('.cp-plan')], all=document.getElementById('cp-all');
function updateAll(){all.checked=plans.every(p=>p.checked);all.indeterminate=!all.checked&&plans.some(p=>p.checked)}
all.addEventListener('change',()=>{plans.forEach(p=>p.checked=all.checked);updateAll()});
plans.forEach(p=>p.addEventListener('change',updateAll));updateAll();
document.querySelectorAll('[data-copy]').forEach(b=>b.addEventListener('click',async()=>{
    try {await navigator.clipboard.writeText(b.dataset.copy);b.textContent='Copied';}
    catch(e){b.textContent='Copy unavailable';}
    setTimeout(()=>b.textContent='Copy',1500);
}));
</script></body></html>
