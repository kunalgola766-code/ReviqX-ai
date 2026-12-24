<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * manual_upi.php
 * Admin Panel Module: Manual UPI Payments Verification Queue.
 * All Manual UPI payment requests ("I Paid") must be manually approved or rejected here.
 */

require_once __DIR__ . '/../../modules/manual_upi/ManualUpiController.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$adminId = (int)$_SESSION['user']['id'];
$success = '';
$error   = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh and try again.';
    } elseif ($_POST['action'] === 'approve_manual_upi') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $utr   = trim($_POST['utr_reference'] ?? '');
        $note  = trim($_POST['admin_note'] ?? '');

        $res = ManualUpiController::approveRequest($db, $reqId, $adminId, $note, $utr);
        if (!empty($res['success'])) {
            SecurityHelper::logAdminAction('approve_manual_upi', "Request #{$reqId}", ['order_id' => $res['order_id'], 'user_id' => $res['user_id'], 'plan' => $res['plan'], 'utr' => $res['utr']]);
            $success = "Approved Manual UPI Order #{$res['order_id']}! Plan '{$res['plan']}' activated for User #{$res['user_id']} (Ref: {$res['utr']}).";
        } else {
            $error = $res['error'] ?? 'Could not approve request.';
        }
    } elseif ($_POST['action'] === 'reject_manual_upi') {
        $reqId = (int)($_POST['request_id'] ?? 0);
        $note  = trim($_POST['admin_note'] ?? '');

        $res = ManualUpiController::rejectRequest($db, $reqId, $adminId, $note);
        if (!empty($res['success'])) {
            SecurityHelper::logAdminAction('reject_manual_upi', "Request #{$reqId}", ['order_id' => $res['order_id'], 'note' => $note]);
            $success = "Rejected Manual UPI Order #{$res['order_id']}. No subscription plan was activated.";
        } else {
            $error = $res['error'] ?? 'Could not reject request.';
        }
    }
}

$statusFilter = isset($_GET['status']) ? trim($_GET['status']) : '';
$search       = isset($_GET['search']) ? trim($_GET['search']) : '';

$allRequests = ManualUpiController::getRequests($db, '', '');
$filteredRequests = ($statusFilter === '' && $search === '')
    ? $allRequests
    : ManualUpiController::getRequests($db, $statusFilter, $search);

// Summary statistics
$totalCount    = count($allRequests);
$pendingCount  = 0;
$approvedCount = 0;
$rejectedCount = 0;
$approvedAmount = 0.0;

foreach ($allRequests as $r) {
    $st = $r['status'] ?? 'pending';
    if ($st === 'pending') {
        $pendingCount++;
    } elseif ($st === 'approved') {
        $approvedCount++;
        $approvedAmount += (float)($r['amount'] ?? 0);
    } elseif ($st === 'rejected') {
        $rejectedCount++;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manual UPI Payments | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF3C7; --amber-200: #FDE68A;
            --amber-600: #D97706; --amber-700: #B45309; --amber-800: #92400E;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-200: #FECACA;
            --red-600: #DC2626; --red-700: #B91C1C;
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border);
            --gray-300: var(--rx-border); --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy); --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 16px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50); color: var(--gray-900); font-size: 14px; line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .layout-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 2rem 2.5rem; overflow-x: hidden; }
        @media(max-width:768px){ .main-content { padding: 1.25rem; } }

        .page-header-banner {
            background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md); padding: 1.25rem 1.5rem; margin-bottom: 1.5rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,.08);
        }
        .header-banner-left { display: flex; align-items: center; gap: 1rem; }
        .header-banner-icon {
            width: 48px; height: 48px; border-radius: 14px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,.25); color: var(--rx-white);
        }
        .header-banner-info h1 { font-size: 1.25rem; font-weight: 800; color: var(--gray-900); letter-spacing: -.02em; line-height: 1.2; }
        .header-banner-info p { font-size: .8rem; color: var(--green-700); font-weight: 500; margin-top: .15rem; }

        .stats-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        @media(max-width:1024px){ .stats-row { grid-template-columns: repeat(2, 1fr); } }
        @media(max-width:560px){ .stats-row { grid-template-columns: 1fr; } }

        .stat-card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-md);
            padding: 1.15rem 1.25rem; box-shadow: var(--shadow-sm);
        }
        .stat-label { font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: var(--gray-500); }
        .stat-val { font-size: 1.65rem; font-weight: 800; color: var(--gray-900); margin-top: 0.25rem; line-height: 1.1; }
        .stat-sub { font-size: 0.74rem; color: var(--gray-400); margin-top: 0.25rem; }

        .alert {
            padding: 1rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.25rem;
            font-size: 0.85rem; font-weight: 500; display: flex; align-items: center; gap: 0.65rem;
        }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-600); color: var(--red-700); }

        .card {
            background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg);
            box-shadow: var(--shadow-sm); overflow: hidden;
        }
        .card-header {
            padding: 1.15rem 1.5rem; border-bottom: 1px solid var(--gray-100);
            display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;
        }
        .card-header h3 { font-size: 1rem; font-weight: 800; color: var(--gray-900); }
        .card-header p { font-size: 0.78rem; color: var(--gray-500); margin-top: 0.1rem; }

        .filter-bar {
            padding: 0.9rem 1.5rem; background: var(--gray-50); border-bottom: 1px solid var(--gray-100);
            display: flex; align-items: center; justify-content: space-between; gap: 0.85rem; flex-wrap: wrap;
        }
        .filter-pills { display: flex; gap: 0.45rem; flex-wrap: wrap; }
        .filter-pill {
            text-decoration: none; font-size: 0.76rem; padding: 0.32rem 0.8rem; border-radius: 999px;
            border: 1px solid var(--gray-200); background: var(--white); color: var(--gray-700); font-weight: 600;
        }
        .filter-pill.active { background: var(--green-500); border-color: var(--green-500); color: var(--rx-white); font-weight: 700; }
        .filter-pill.pending.active { background: var(--amber-600); border-color: var(--amber-600); color: var(--rx-white); }

        .table-wrapper { width: 100%; overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 860px; }
        th {
            background: var(--gray-50); text-align: left; padding: 0.75rem 1rem;
            font-size: 0.72rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em;
            color: var(--gray-500); border-bottom: 1px solid var(--gray-200);
        }
        td { padding: 0.9rem 1rem; border-bottom: 1px solid var(--gray-100); vertical-align: middle; font-size: 0.84rem; }
        tr:hover td { background: var(--rx-cloud-white); }

        .badge {
            display: inline-flex; align-items: center; gap: 0.3rem;
            padding: 0.22rem 0.65rem; border-radius: 999px; font-size: 0.72rem; font-weight: 700;
        }
        .badge-pending { background: var(--amber-100); color: var(--amber-800); border: 1px solid var(--amber-200); }
        .badge-approved { background: var(--green-100); color: var(--green-800); border: 1px solid var(--green-200); }
        .badge-rejected { background: var(--red-100); color: var(--red-700); border: 1px solid var(--red-200); }

        .btn-xs {
            display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.42rem 0.8rem;
            border-radius: 8px; font-size: 0.76rem; font-weight: 700; border: none; cursor: pointer;
            font-family: inherit; text-decoration: none; transition: all 0.15s;
        }
        .btn-approve { background: var(--green-gradient); color: var(--rx-white); }
        .btn-approve:hover { box-shadow: 0 3px 10px rgba(52,168,83,0.3); transform: translateY(-1px); }
        .btn-reject { background: var(--red-50); color: var(--red-700); border: 1px solid var(--red-200); }
        .btn-reject:hover { background: var(--red-100); }

        /* Modal */
        .modal-backdrop {
            display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.5);
            z-index: 9999; align-items: center; justify-content: center; padding: 1rem;
        }
        .modal-backdrop.open { display: flex; }
        .modal-card {
            background: var(--rx-white); border-radius: 16px; width: 100%; max-width: 440px;
            padding: 1.5rem; box-shadow: 0 20px 50px rgba(0,0,0,0.2); border: 1px solid var(--gray-200);
        }
        .modal-title { font-size: 1.05rem; font-weight: 800; color: var(--gray-900); margin-bottom: 0.3rem; }
        .modal-sub { font-size: 0.8rem; color: var(--gray-500); margin-bottom: 1rem; }
        .form-label { display: block; font-size: 0.76rem; font-weight: 700; color: var(--gray-700); margin-bottom: 0.3rem; }
        .form-control {
            width: 100%; padding: 0.6rem 0.85rem; border: 1px solid var(--gray-300); border-radius: 8px;
            font-family: inherit; font-size: 0.84rem; margin-bottom: 0.9rem; outline: none;
        }
        .form-control:focus { border-color: var(--green-500); box-shadow: 0 0 0 3px rgba(52,168,83,0.1); }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header-banner">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
                            <rect x="3" y="14" width="7" height="7"/><path d="M14 14h3v3h-3z"/><path d="M20 14v7h-6"/>
                        </svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Manual UPI Payments</h1>
                        <p>Review and manually verify UPI payments submitted via "I Paid" before activating subscription plans.</p>
                    </div>
                </div>
                <a href="index.php?route=admin/payment-gateway" class="btn-xs" style="background:var(--rx-white); border:1px solid var(--green-200); color:var(--green-700); padding:0.55rem 1rem;">
                    Configure UPI ID &amp; QR
                </a>
            </div>

            <?php
if (!empty($success)): ?>
                <div class="alert alert-success"><?php
echo htmlspecialchars($success); ?></div>
            <?php
endif; ?>
            <?php
if (!empty($error)): ?>
                <div class="alert alert-error"><?php
echo htmlspecialchars($error); ?></div>
            <?php
endif; ?>

            <div class="stats-row">
                <div class="stat-card" style="border-left: 4px solid var(--amber-600);">
                    <div class="stat-label">Pending Verification</div>
                    <div class="stat-val" style="color: var(--amber-700);"><?php
echo $pendingCount; ?></div>
                    <div class="stat-sub">Awaiting manual admin review</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid var(--green-500);">
                    <div class="stat-label">Approved Payments</div>
                    <div class="stat-val" style="color: var(--green-700);"><?php
echo $approvedCount; ?></div>
                    <div class="stat-sub">Verified &amp; activated manually</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid var(--rx-steel-blue);">
                    <div class="stat-label">Verified UPI Volume</div>
                    <div class="stat-val">₹<?php
echo number_format($approvedAmount, 2); ?></div>
                    <div class="stat-sub">Total manual UPI revenue</div>
                </div>
                <div class="stat-card" style="border-left: 4px solid var(--red-600);">
                    <div class="stat-label">Rejected Requests</div>
                    <div class="stat-val" style="color: var(--red-600);"><?php
echo $rejectedCount; ?></div>
                    <div class="stat-sub">Out of <?php
echo $totalCount; ?> total requests</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <div>
                        <h3>Manual UPI Verification Requests</h3>
                        <p>No Manual UPI transaction is processed automatically. Check your bank/UPI app and click Approve or Reject.</p>
                    </div>
                </div>

                <div class="filter-bar">
                    <div class="filter-pills">
                        <a href="index.php?route=admin/manual-upi<?php
echo $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-pill <?php
echo ($statusFilter === '') ? 'active' : ''; ?>">All (<?php
echo $totalCount; ?>)</a>
                        <a href="index.php?route=admin/manual-upi&status=pending<?php
echo $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-pill pending <?php
echo ($statusFilter === 'pending') ? 'active' : ''; ?>">Pending (<?php
echo $pendingCount; ?>)</a>
                        <a href="index.php?route=admin/manual-upi&status=approved<?php
echo $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-pill <?php
echo ($statusFilter === 'approved') ? 'active' : ''; ?>">Approved (<?php
echo $approvedCount; ?>)</a>
                        <a href="index.php?route=admin/manual-upi&status=rejected<?php
echo $search ? '&search=' . urlencode($search) : ''; ?>" class="filter-pill <?php
echo ($statusFilter === 'rejected') ? 'active' : ''; ?>">Rejected (<?php
echo $rejectedCount; ?>)</a>
                    </div>

                    <form method="GET" action="index.php" style="display:flex; gap:0.5rem; align-items:center;">
                        <input type="hidden" name="route" value="admin/manual-upi">
                        <?php
if ($statusFilter !== ''): ?>
                            <input type="hidden" name="status" value="<?php
echo htmlspecialchars($statusFilter); ?>">
                        <?php
endif; ?>
                        <input type="text" name="search" value="<?php
echo htmlspecialchars($search); ?>" placeholder="Search Order ID, UTR, Name, Email..." style="padding:0.42rem 0.75rem; border:1px solid var(--gray-300); border-radius:8px; font-size:0.8rem; width:240px;">
                        <button type="submit" class="btn-xs btn-approve">Search</button>
                        <?php
if ($search !== '' || $statusFilter !== ''): ?>
                            <a href="index.php?route=admin/manual-upi" class="btn-xs" style="background:var(--rx-white); border:1px solid var(--gray-300); color:var(--gray-700);">Reset</a>
                        <?php
endif; ?>
                    </form>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Order &amp; Date</th>
                                <th>User</th>
                                <th>Plan &amp; Amount</th>
                                <th>UPI ID &amp; UTR Ref</th>
                                <th>Status</th>
                                <th>Admin Actions / Review</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
if (empty($filteredRequests)): ?>
                                <tr>
                                    <td colspan="6" style="text-align:center; padding:2.5rem; color:var(--gray-400);">
                                        No Manual UPI payment verification requests found.
                                    </td>
                                </tr>
                            <?php
else: ?>
                                <?php
foreach ($filteredRequests as $req):
                                    $st = $req['status'] ?? 'pending';
                                    $reqId = (int)$req['id'];
                                    $uName = $req['resolved_name'] ?? ('User #' . $req['user_id']);
                                    $uEmail = $req['resolved_email'] ?? '';
                                    $uPhone = $req['resolved_phone'] ?? '';
                                ?>
                                <tr>
                                    <td>
                                        <code style="font-size:0.78rem; font-weight:700; background:var(--gray-100); padding:2px 6px; border-radius:5px;"><?php
echo htmlspecialchars($req['order_id']); ?></code>
                                        <div style="font-size:0.74rem; color:var(--gray-500); margin-top:4px;"><?php
echo date('d M Y, H:i', strtotime($req['created_at'])); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-weight:700; color:var(--gray-900);">
                                            <?php
if (!empty($req['active_user_id'])): ?>
                                                <a href="index.php?route=admin/user-detail&id=<?php
echo (int)$req['active_user_id']; ?>" style="color:var(--gray-900); text-decoration:none;"><?php
echo htmlspecialchars($uName); ?></a>
                                            <?php
else: ?>
                                                <?php
echo htmlspecialchars($uName); ?>
                                            <?php
endif; ?>
                                        </div>
                                        <?php
if ($uEmail !== ''): ?>
                                            <div style="font-size:0.74rem; color:var(--gray-500);"><?php
echo htmlspecialchars($uEmail); ?></div>
                                        <?php
endif; ?>
                                        <?php
if ($uPhone !== ''): ?>
                                            <div style="font-size:0.72rem; color:var(--gray-400);"><?php
echo htmlspecialchars($uPhone); ?></div>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-weight:700; color:var(--gray-900);"><?php
echo htmlspecialchars($req['plan']); ?></div>
                                        <div style="font-weight:800; color:var(--green-700); font-size:0.9rem;">₹<?php
echo number_format((float)$req['amount'], 2); ?></div>
                                        <?php
if (!empty($req['coupon_code'])): ?>
                                            <div style="font-size:0.7rem; color:var(--green-600);">Coupon: <?php
echo htmlspecialchars($req['coupon_code']); ?> (-₹<?php
echo number_format((float)$req['discount_amount'], 2); ?>)</div>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <div style="font-size:0.74rem; color:var(--gray-500);">To: <code><?php
echo htmlspecialchars($req['upi_id_used'] ?: '—'); ?></code></div>
                                        <div style="margin-top:4px;">
                                            <?php
if (!empty($req['utr_reference'])): ?>
                                                <code style="background:var(--green-50); color:var(--green-800); border:1px solid var(--green-200); padding:2px 7px; border-radius:5px; font-weight:700; font-size:0.78rem;"><?php
echo htmlspecialchars($req['utr_reference']); ?></code>
                                            <?php
else: ?>
                                                <span style="font-size:0.75rem; color:var(--gray-400); font-style:italic;">No UTR entered</span>
                                            <?php
endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?php
if ($st === 'pending'): ?>
                                            <span class="badge badge-pending">● Pending Verification</span>
                                        <?php
elseif ($st === 'approved'): ?>
                                            <span class="badge badge-approved">● Approved</span>
                                        <?php
else: ?>
                                            <span class="badge badge-rejected">● Rejected</span>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <?php
if ($st === 'pending'): ?>
                                            <div style="display:flex; gap:0.45rem; flex-wrap:wrap;">
                                                <button type="button" class="btn-xs btn-approve"
                                                    onclick="openApproveModal(<?php
echo $reqId; ?>, '<?php
echo htmlspecialchars(addslashes($req['order_id'])); ?>', '<?php
echo htmlspecialchars(addslashes($req['utr_reference'] ?? '')); ?>', '₹<?php
echo number_format((float)$req['amount'], 2); ?>')">
                                                    Approve
                                                </button>
                                                <button type="button" class="btn-xs btn-reject"
                                                    onclick="openRejectModal(<?php
echo $reqId; ?>, '<?php
echo htmlspecialchars(addslashes($req['order_id'])); ?>')">
                                                    Reject
                                                </button>
                                            </div>
                                        <?php
else: ?>
                                            <div style="font-size:0.76rem; color:var(--gray-600); max-width:220px;">
                                                <?php
echo htmlspecialchars($req['admin_note'] ?? '—'); ?>
                                            </div>
                                            <?php
if (!empty($req['reviewed_at'])): ?>
                                                <div style="font-size:0.7rem; color:var(--gray-400); margin-top:2px;">Reviewed: <?php
echo date('d M Y, H:i', strtotime($req['reviewed_at'])); ?></div>
                                            <?php
endif; ?>
                                        <?php
endif; ?>
                                    </td>
                                </tr>
                                <?php
endforeach; ?>
                            <?php
endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Approve Modal -->
    <div id="approveModal" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-title">Approve Manual UPI Payment</div>
            <div class="modal-sub">Verify you have received <strong id="approveAmountText"></strong> for order <code id="approveOrderText"></code> before activating the subscription.</div>
            <form method="POST">
                <?php
echo Csrf::renderToken(); ?>
                <input type="hidden" name="action" value="approve_manual_upi">
                <input type="hidden" name="request_id" id="approveRequestId" value="">

                <label class="form-label" for="approveUtrInput">Bank UTR / Transaction Reference (Optional)</label>
                <input type="text" class="form-control" name="utr_reference" id="approveUtrInput" placeholder="e.g. 423891234567">

                <label class="form-label" for="approveNoteInput">Admin Verification Note (Optional)</label>
                <input type="text" class="form-control" name="admin_note" id="approveNoteInput" placeholder="e.g. Confirmed in HDFC UPI statement">

                <div style="display:flex; gap:0.6rem; justify-content:flex-end;">
                    <button type="button" class="btn-xs" style="background:var(--gray-100); color:var(--gray-700); padding:0.55rem 1rem;" onclick="closeModals()">Cancel</button>
                    <button type="submit" class="btn-xs btn-approve" style="padding:0.55rem 1.2rem;">Confirm &amp; Activate Plan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reject Modal -->
    <div id="rejectModal" class="modal-backdrop">
        <div class="modal-card">
            <div class="modal-title" style="color:var(--red-700);">Reject Manual UPI Payment</div>
            <div class="modal-sub">Reject payment request for order <code id="rejectOrderText"></code>. No plan will be activated.</div>
            <form method="POST">
                <?php
echo Csrf::renderToken(); ?>
                <input type="hidden" name="action" value="reject_manual_upi">
                <input type="hidden" name="request_id" id="rejectRequestId" value="">

                <label class="form-label" for="rejectNoteInput">Rejection Reason</label>
                <input type="text" class="form-control" name="admin_note" id="rejectNoteInput" value="Payment not received in UPI account" required>

                <div style="display:flex; gap:0.6rem; justify-content:flex-end;">
                    <button type="button" class="btn-xs" style="background:var(--gray-100); color:var(--gray-700); padding:0.55rem 1rem;" onclick="closeModals()">Cancel</button>
                    <button type="submit" class="btn-xs btn-reject" style="background:var(--red-600); color:var(--rx-white); padding:0.55rem 1.2rem;">Confirm Rejection</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openApproveModal(id, orderId, utr, amount) {
            document.getElementById('approveRequestId').value = id;
            document.getElementById('approveOrderText').textContent = orderId;
            document.getElementById('approveAmountText').textContent = amount;
            document.getElementById('approveUtrInput').value = utr || '';
            document.getElementById('approveModal').classList.add('open');
        }
        function openRejectModal(id, orderId) {
            document.getElementById('rejectRequestId').value = id;
            document.getElementById('rejectOrderText').textContent = orderId;
            document.getElementById('rejectModal').classList.add('open');
        }
        function closeModals() {
            document.getElementById('approveModal').classList.remove('open');
            document.getElementById('rejectModal').classList.remove('open');
        }
        document.querySelectorAll('.modal-backdrop').forEach(function(m) {
            m.addEventListener('click', function(e) {
                if (e.target === m) closeModals();
            });
        });
    </script>
</body>
</html>
