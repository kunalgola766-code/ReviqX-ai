<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * physical_orders.php
 * Administrative panel to manage physical QR stand/tent orders.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
require_once __DIR__ . '/../../modules/physical-qr/physical_qr_manager.php';
$manager = new PhysicalQRManager($db);

$success = '';
$error   = '';

// Handle Status Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_full_order_status') {
    $orderId = (int)($_POST['order_id'] ?? 0);
    $paymentStatus = trim($_POST['payment_status'] ?? '');
    $orderStatus = trim($_POST['order_status'] ?? '');
    $utr = trim($_POST['transaction_number'] ?? '');
    $adminNotes = trim($_POST['admin_notes'] ?? '');
    
    if ($orderId > 0) {
        try {
            $manager->updateFullOrderStatus($orderId, $paymentStatus, $orderStatus, $utr, $adminNotes);
            SecurityHelper::logAdminAction('update_physical_order', "Order #{$orderId}", ['payment_status' => $paymentStatus, 'order_status' => $orderStatus]);
            $success = "Order #{$orderId} updated successfully.";
        } catch (Exception $e) {
            write_debug_log('Physical Order Error', $e->getMessage());
            $error = "Failed to update order.";
        }
    }
}

// Fetch all physical orders
$orders = $manager->getAllOrders();

// Stats calculations
$totalOrders = count($orders);
$pendingPayments = 0;
$paidProcessing = 0;
$shippedDelivered = 0;
$totalRevenue = 0.0;

foreach ($orders as $ord) {
    if ($ord['payment_status'] === 'Payment Pending' || $ord['payment_status'] === 'Verification Pending') {
        $pendingPayments++;
    }
    if ($ord['order_status'] === 'Paid' || $ord['order_status'] === 'Processing') {
        $paidProcessing++;
    }
    if ($ord['order_status'] === 'Shipped' || $ord['order_status'] === 'Delivered') {
        $shippedDelivered++;
    }
    if ($ord['payment_status'] === 'Paid') {
        $totalRevenue += (float)$ord['total_amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Physical QR Orders | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A;
            --amber-400: #FBBC05; --amber-600: #CA8A04; --amber-700: #B45309;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-550: #EF4444; --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue); --blue-700: var(--rx-deep-blue);
            --indigo-50: var(--rx-cloud-white); --indigo-100: var(--rx-cloud-white); --indigo-600: var(--rx-steel-blue);
            --teal-50: var(--rx-cloud-white); --teal-100: var(--rx-ice-blue); --teal-600: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border);
            --gray-300: var(--rx-border); --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy); --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.08);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 16px; --radius-full: 999px;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50); color: var(--gray-900); font-size: 14px; line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .layout-container { display: flex; min-height: 100vh; }
        .main-content { flex: 1; padding: 2rem 2.5rem; overflow-x: hidden; }
        @media(max-width:768px){.main-content{padding:1.25rem;}}

        /* Header Banner */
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
            box-shadow: 0 4px 12px rgba(52,168,83,.25);
        }
        .header-banner-icon svg { color: var(--rx-white); }
        .header-banner-info h1 { font-size: 1.25rem; font-weight: 800; color: var(--gray-900); letter-spacing: -.02em; line-height: 1.2; }
        .header-banner-info p { font-size: .8rem; color: var(--green-700); font-weight: 500; margin-top: .15rem; }

        /* Stats Row */
        .stats-row { display: grid; grid-template-columns: repeat(5, 1fr); gap: 1rem; margin-bottom: 1.5rem; }
        @media(max-width: 1100px){.stats-row{grid-template-columns: repeat(3, 1fr);}}
        @media(max-width: 768px){.stats-row{grid-template-columns: repeat(2, 1fr);}}
        @media(max-width: 500px){.stats-row{grid-template-columns: 1fr;}}
        .stat-card { background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-md); padding: 1.1rem 1.25rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: .25rem; }
        .stat-card .label { font-size: .72rem; font-weight: 700; color: var(--gray-400); text-transform: uppercase; letter-spacing: .05em; }
        .stat-card .value { font-size: 1.75rem; font-weight: 900; color: var(--gray-900); letter-spacing: -.03em; line-height: 1; }
        .stat-card.green .value { color: var(--green-600); }
        .stat-card.blue .value { color: var(--blue-600); }
        .stat-card.indigo .value { color: var(--indigo-600); }
        .stat-card.amber .value { color: var(--amber-600); }

        /* Card */
        .card { background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-lg); box-shadow: var(--shadow-sm); overflow: hidden; }
        .card-header { padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--gray-100); display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
        .card-header h3 { font-size: .95rem; font-weight: 700; color: var(--gray-900); letter-spacing: -.01em; margin: 0; }

        /* Table */
        .table-wrapper { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th, td { padding: 0.85rem 1rem; border-bottom: 1px solid var(--gray-100); font-size: .82rem; vertical-align: middle; }
        th { font-weight: 600; color: var(--gray-400); font-size: .7rem; text-transform: uppercase; letter-spacing: .05em; background: var(--gray-50); }
        tbody tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: var(--rx-cloud-white); }

        /* Badges */
        .badge { font-size: .65rem; padding: .2rem .6rem; border-radius: var(--radius-full); font-weight: 700; display: inline-block; letter-spacing: .04em; text-transform: uppercase; }
        .badge-pending { background: var(--amber-50); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .badge-verifying { background: var(--blue-50); color: var(--blue-600); border: 1px solid var(--blue-100); }
        .badge-paid { background: var(--green-100); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-failed { background: var(--red-50); color: var(--red-700); border: 1px solid var(--red-100); }
        
        .badge-processing { background: var(--indigo-50); color: var(--indigo-600); border: 1px solid var(--indigo-100); }
        .badge-shipped { background: var(--teal-50); color: var(--teal-600); border: 1px solid var(--teal-100); }
        .badge-delivered { background: var(--green-50); color: var(--green-600); border: 1px solid var(--green-200); }
        .badge-cancelled { background: var(--gray-100); color: var(--gray-500); border: 1px solid var(--gray-200); }

        /* Alerts */
        .alert { padding: .75rem 1rem; border-radius: var(--radius-sm); font-size: .82rem; font-weight: 600; margin-bottom: 1.25rem; display: flex; align-items: center; gap: .6rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); }
        .alert-danger { background: var(--red-50); border: 1px solid var(--red-100); color: var(--red-600); }

        /* Action Buttons */
        .action-btn-group { display: flex; gap: 0.5rem; }
        .btn-action { padding: 0.35rem 0.7rem; font-size: 0.74rem; font-weight: 700; border-radius: 6px; cursor: pointer; transition: all 0.15s; text-decoration: none; border: 1px solid transparent; }
        .btn-action-view { background: var(--blue-50); color: var(--blue-600); border-color: var(--blue-100); }
        .btn-action-view:hover { background: var(--blue-100); }
        .btn-action-status { background: var(--green-50); color: var(--green-600); border-color: var(--green-100); }
        .btn-action-status:hover { background: var(--green-100); }

        /* Modern Modal System */
        .modal-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0, 0, 0, 0.4); backdrop-filter: blur(4px);
            display: none; align-items: center; justify-content: center;
            z-index: 1000; padding: 1rem;
        }
        .modal-content {
            background: var(--white); border-radius: var(--radius-lg); width: 100%;
            max-width: 620px; box-shadow: var(--shadow-md); overflow: hidden;
            animation: modalFadeIn 0.22s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes modalFadeIn {
            from { opacity: 0; transform: scale(0.96) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .modal-header {
            padding: 1.1rem 1.5rem; border-bottom: 1px solid var(--gray-100);
            display: flex; align-items: center; justify-content: space-between;
        }
        .modal-header h3 { margin: 0; font-size: 1.05rem; font-weight: 800; color: var(--gray-900); }
        .modal-close-btn { background: none; border: none; font-size: 1.4rem; cursor: pointer; color: var(--gray-400); transition: color 0.15s; line-height: 1; }
        .modal-close-btn:hover { color: var(--gray-700); }
        
        .modal-body { padding: 1.5rem; max-height: 70vh; overflow-y: auto; }
        .modal-footer { padding: 1rem 1.5rem; border-top: 1px solid var(--gray-100); background: var(--gray-50); display: flex; justify-content: flex-end; gap: 0.75rem; }

        /* Form styling inside modals */
        .modal-form-group { margin-bottom: 1.25rem; }
        .modal-form-label { display: block; font-size: 0.78rem; font-weight: 700; color: var(--gray-700); margin-bottom: 6px; }
        .modal-form-control { width: 100%; padding: 0.6rem 0.8rem; border-radius: 8px; border: 1px solid var(--gray-300); font-family: inherit; font-size: 0.86rem; font-weight: 600; color: var(--gray-900); transition: border-color 0.15s; }
        .modal-form-control:focus { outline: none; border-color: var(--green-500); }
        textarea.modal-form-control { resize: vertical; min-height: 80px; }

        /* View Modal Grid */
        .view-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
        @media(max-width: 500px){.view-grid { grid-template-columns: 1fr; }}
        .view-item { display: flex; flex-direction: column; gap: 2px; border-bottom: 1px solid var(--gray-50); padding-bottom: 6px; }
        .view-item.full-width { grid-column: span 2; }
        @media(max-width: 500px){.view-item.full-width { grid-column: span 1; }}
        .view-label { font-size: 0.68rem; font-weight: 800; color: var(--gray-400); text-transform: uppercase; letter-spacing: 0.04em; }
        .view-val { font-size: 0.86rem; font-weight: 600; color: var(--gray-900); word-break: break-word; }
        .view-val-highlight { font-weight: 800; color: var(--green-600); }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>

<div class="layout-container">
    <?php
include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        
        <!-- Header -->
        <div class="page-header-banner">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2.5"><rect x="6" y="2" width="12" height="20" rx="2"/><line x1="12" y1="18" x2="12.01" y2="18"/></svg>
                </div>
                <div class="header-banner-info">
                    <h1>Physical QR Product Orders</h1>
                    <p>Fulfill stands, wooden stands, paper tents, and verify manual UTR payments.</p>
                </div>
            </div>
        </div>

        <?php
if (!empty($success)): ?>
            <div class="alert alert-success animate-fade">
                <span><?php
echo htmlspecialchars($success); ?></span>
            </div>
        <?php
endif; ?>
        <?php
if (!empty($error)): ?>
            <div class="alert alert-danger animate-fade">
                <span><?php
echo htmlspecialchars($error); ?></span>
            </div>
        <?php
endif; ?>

        <!-- Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <span class="label">Total Orders</span>
                <span class="value"><?php
echo $totalOrders; ?></span>
            </div>
            <div class="stat-card amber">
                <span class="label">Pending Verification</span>
                <span class="value"><?php
echo $pendingPayments; ?></span>
            </div>
            <div class="stat-card blue">
                <span class="label">Paid/Processing</span>
                <span class="value"><?php
echo $paidProcessing; ?></span>
            </div>
            <div class="stat-card green">
                <span class="label">Shipped/Delivered</span>
                <span class="value"><?php
echo $shippedDelivered; ?></span>
            </div>
            <div class="stat-card indigo">
                <span class="label">Total Revenue</span>
                <span class="value">₹<?php
echo number_format($totalRevenue); ?></span>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="card animate-fade">
            <div class="card-header">
                <h3>Physical QR Stands & Tents Order Log</h3>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>User Name</th>
                            <th>Product Name</th>
                            <th style="text-align: center;">Quantity</th>
                            <th>Amount</th>
                            <th>Payment Status</th>
                            <th>Order Status</th>
                            <th>UTR Reference</th>
                            <th style="text-align: center;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
if (empty($orders)): ?>
                            <tr>
                                <td colspan="8" style="text-align: center; color: var(--gray-400); padding: 3rem;">No physical QR orders have been placed yet.</td>
                            </tr>
                        <?php
else: ?>
                            <?php
foreach ($orders as $ord): ?>
                                <tr>
                                    <td>
                                        <div style="font-weight: 700; color: var(--gray-900);"><?php
echo htmlspecialchars($ord['user_name']); ?></div>
                                        <div style="font-size: 0.72rem; color: var(--gray-400);"><?php
echo htmlspecialchars($ord['user_email']); ?></div>
                                    </td>
                                    <td>
                                        <span style="font-weight: 600;"><?php
echo htmlspecialchars($ord['product_name']); ?></span>
                                    </td>
                                    <td style="font-weight: 700; text-align: center;"><?php
echo (int)$ord['quantity']; ?></td>
                                    <td style="font-weight: 800; color: var(--gray-900);">₹<?php
echo number_format($ord['total_amount'], 2); ?></td>
                                    <td>
                                        <?php
if ($ord['payment_status'] === 'Payment Pending'): ?>
                                            <span class="badge badge-pending">Pending</span>
                                        <?php
elseif ($ord['payment_status'] === 'Verification Pending'): ?>
                                            <span class="badge badge-verifying">Verifying</span>
                                        <?php
elseif ($ord['payment_status'] === 'Paid'): ?>
                                            <span class="badge badge-paid">Paid</span>
                                        <?php
else: ?>
                                            <span class="badge badge-failed"><?php
echo htmlspecialchars($ord['payment_status']); ?></span>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <?php
if ($ord['order_status'] === 'Payment Pending'): ?>
                                            <span class="badge badge-pending">Unpaid</span>
                                        <?php
elseif ($ord['order_status'] === 'Paid'): ?>
                                            <span class="badge badge-verifying">Paid</span>
                                        <?php
elseif ($ord['order_status'] === 'Processing'): ?>
                                            <span class="badge badge-processing">Processing</span>
                                        <?php
elseif ($ord['order_status'] === 'Shipped'): ?>
                                            <span class="badge badge-shipped">Shipped</span>
                                        <?php
elseif ($ord['order_status'] === 'Delivered'): ?>
                                            <span class="badge badge-delivered">Delivered</span>
                                        <?php
else: ?>
                                            <span class="badge badge-cancelled"><?php
echo htmlspecialchars($ord['order_status']); ?></span>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <?php
if (!empty($ord['transaction_number'])): ?>
                                            <code style="background: var(--gray-100); padding: 0.2rem 0.4rem; border-radius: 4px; font-weight: 700; font-size: 0.78rem;">
                                                <?php
echo htmlspecialchars($ord['transaction_number']); ?>
                                            </code>
                                        <?php
else: ?>
                                            <span style="color: var(--gray-400); font-style: italic; font-size: 0.78rem;">None</span>
                                        <?php
endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-btn-group" style="justify-content: center;">
                                            <button type="button" class="btn-action btn-action-view" onclick='showOrderDetails(<?php
echo json_encode($ord, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>View</button>
                                            <button type="button" class="btn-action btn-action-status" onclick="openStatusModal(<?php
echo $ord['id']; ?>, '<?php
echo htmlspecialchars($ord['payment_status']); ?>', '<?php
echo htmlspecialchars($ord['order_status']); ?>', '<?php
echo htmlspecialchars($ord['transaction_number'] ?? ''); ?>', '<?php
echo htmlspecialchars($ord['admin_notes'] ?? ''); ?>')">Change Status</button>
                                        </div>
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

<!-- Modal 1: View Order Details -->
<div class="modal-overlay" id="viewModalOverlay" onclick="closeViewModal(event)">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Detailed Order Information</h3>
            <button type="button" class="modal-close-btn" onclick="closeViewModalDirect()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="view-grid">
                <div class="view-item">
                    <span class="view-label">Order ID</span>
                    <span class="view-val" id="v-order-id"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Order Date</span>
                    <span class="view-val" id="v-order-date"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">User Name</span>
                    <span class="view-val" id="v-user-name"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">User Email</span>
                    <span class="view-val" id="v-user-email"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Business Name</span>
                    <span class="view-val" id="v-business-name"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Customer Mobile</span>
                    <span class="view-val" id="v-customer-mobile"></span>
                </div>
                <div class="view-item full-width">
                    <span class="view-label">Complete Delivery Address</span>
                    <span class="view-val" id="v-delivery-address" style="white-space: pre-line;"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Product Name</span>
                    <span class="view-val" id="v-product-name"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Product Type</span>
                    <span class="view-val" id="v-product-type"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Quantity</span>
                    <span class="view-val" id="v-quantity"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Unit Price</span>
                    <span class="view-val" id="v-unit-price"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Total Amount</span>
                    <span class="view-val view-val-highlight" id="v-total-amount"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Payment Method</span>
                    <span class="view-val">Prepaid UPI</span>
                </div>
                <div class="view-item">
                    <span class="view-label">Payment Status</span>
                    <span class="view-val" id="v-payment-status"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">UTR Reference</span>
                    <span class="view-val" id="v-utr-reference"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Payment Date</span>
                    <span class="view-val" id="v-payment-date"></span>
                </div>
                <div class="view-item">
                    <span class="view-label">Order Status</span>
                    <span class="view-val" id="v-order-status"></span>
                </div>
                <div class="view-item full-width">
                    <span class="view-label">Admin Notes</span>
                    <span class="view-val" id="v-admin-notes" style="font-style: italic; color: var(--gray-500);"></span>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button type="button" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.8rem; border-radius: 6px;" onclick="closeViewModalDirect()">Close</button>
        </div>
    </div>
</div>

<!-- Modal 2: Change Status Form -->
<div class="modal-overlay" id="statusModalOverlay" onclick="closeStatusModal(event)">
    <div class="modal-content" style="max-width: 500px;">
        <div class="modal-header">
            <h3>Update Order & Payment Status</h3>
            <button type="button" class="modal-close-btn" onclick="closeStatusModalDirect()">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update_full_order_status">
            <input type="hidden" name="order_id" id="status-order-id">
            
            <div class="modal-body">
                <div class="modal-form-group">
                    <label class="modal-form-label" for="status-payment">Payment Status</label>
                    <select name="payment_status" id="status-payment" class="modal-form-control">
                        <option value="Payment Pending">Payment Pending</option>
                        <option value="Verification Pending">Verification Pending</option>
                        <option value="Paid">Paid</option>
                        <option value="Failed">Failed</option>
                    </select>
                </div>
                
                <div class="modal-form-group">
                    <label class="modal-form-label" for="status-order">Order Status</label>
                    <select name="order_status" id="status-order" class="modal-form-control">
                        <option value="Payment Pending">Payment Pending / Unpaid</option>
                        <option value="Paid">Paid</option>
                        <option value="Processing">Processing</option>
                        <option value="Shipped">Shipped</option>
                        <option value="Delivered">Delivered</option>
                        <option value="Cancelled">Cancelled</option>
                    </select>
                </div>

                <div class="modal-form-group">
                    <label class="modal-form-label" for="status-utr">UTR/Transaction Reference</label>
                    <input type="text" name="transaction_number" id="status-utr" class="modal-form-control" placeholder="Optional Transaction number">
                </div>

                <div class="modal-form-group">
                    <label class="modal-form-label" for="status-notes">Admin Notes</label>
                    <textarea name="admin_notes" id="status-notes" class="modal-form-control" placeholder="Add fulfillment details, tracking code, or payment verification notes..."></textarea>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-outline" style="padding: 0.5rem 1rem; font-size: 0.8rem; border-radius: 6px;" onclick="closeStatusModalDirect()">Cancel</button>
                <button type="submit" class="btn btn-primary" style="padding: 0.5rem 1rem; font-size: 0.8rem; border-radius: 6px; background: var(--green-gradient); border: none; color: #white;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
    // View Modal functions
    function showOrderDetails(order) {
        document.getElementById('v-order-id').innerText = '#' + order.id;
        document.getElementById('v-order-date').innerText = order.created_at || 'N/A';
        document.getElementById('v-user-name').innerText = order.user_name || 'N/A';
        document.getElementById('v-user-email').innerText = order.user_email || 'N/A';
        document.getElementById('v-business-name').innerText = order.business_name || 'None connected';
        document.getElementById('v-customer-mobile').innerText = order.mobile_number || 'N/A';
        
        if (order.shop_name || order.business_name || order.address_line || order.city || order.state || order.pin_code) {
            let addrHtml = '';
            if (order.shop_name) addrHtml += '<strong>Shop:</strong> ' + order.shop_name + '<br>';
            if (order.business_name) addrHtml += '<strong>Business:</strong> ' + order.business_name + '<br>';
            if (order.address_line) addrHtml += '<strong>Address:</strong> ' + order.address_line + '<br>';
            if (order.landmark) addrHtml += '<strong>Landmark:</strong> ' + order.landmark + '<br>';
            if (order.city || order.state || order.pin_code) {
                let line = '';
                if (order.city) line += order.city;
                if (order.state) line += (line ? ', ' : '') + order.state;
                if (order.pin_code) line += (line ? ' - ' : '') + order.pin_code;
                addrHtml += '<strong>City/State/PIN:</strong> ' + line + '<br>';
            }
            document.getElementById('v-delivery-address').innerHTML = addrHtml;
        } else {
            document.getElementById('v-delivery-address').innerText = order.delivery_address || 'N/A';
        }
        document.getElementById('v-product-name').innerText = order.product_name || 'N/A';
        document.getElementById('v-product-type').innerText = order.product_type || 'N/A';
        document.getElementById('v-quantity').innerText = order.quantity || '1';
        document.getElementById('v-unit-price').innerText = '₹' + parseFloat(order.product_price).toFixed(2);
        document.getElementById('v-total-amount').innerText = '₹' + parseFloat(order.total_amount).toFixed(2);
        document.getElementById('v-payment-status').innerText = order.payment_status || 'N/A';
        document.getElementById('v-utr-reference').innerText = order.transaction_number || 'None';
        document.getElementById('v-payment-date').innerText = order.payment_date || 'Not Paid';
        document.getElementById('v-order-status').innerText = order.order_status || 'N/A';
        document.getElementById('v-admin-notes').innerText = order.admin_notes || 'No administrative notes saved.';
        
        document.getElementById('viewModalOverlay').style.display = 'flex';
    }

    function closeViewModal(event) {
        if (event.target === document.getElementById('viewModalOverlay')) {
            closeViewModalDirect();
        }
    }

    function closeViewModalDirect() {
        document.getElementById('viewModalOverlay').style.display = 'none';
    }

    // Change Status Modal functions
    function openStatusModal(orderId, payStatus, orderStatus, utr, notes) {
        document.getElementById('status-order-id').value = orderId;
        document.getElementById('status-payment').value = payStatus;
        document.getElementById('status-order').value = orderStatus;
        document.getElementById('status-utr').value = utr;
        document.getElementById('status-notes').value = notes;
        
        document.getElementById('statusModalOverlay').style.display = 'flex';
    }

    function closeStatusModal(event) {
        if (event.target === document.getElementById('statusModalOverlay')) {
            closeStatusModalDirect();
        }
    }

    function closeStatusModalDirect() {
        document.getElementById('statusModalOverlay').style.display = 'none';
    }
</script>
</body>
</html>
