<?php
/**
 * payments.php
 * Administrative payments dashboard – manage user subscriptions.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/mail/mail_manager.php';
require_once __DIR__ . '/../../modules/payment/PaymentController.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$planMonthlyName     = $db->getAppSetting('plan_monthly_name', 'Monthly Plan');
$planMonthlyPrice    = $db->getAppSetting('plan_monthly_price', '499');
$planQuarterlyName   = $db->getAppSetting('plan_quarterly_name', 'Standard 3-Month Plan');
$planQuarterlyPrice  = $db->getAppSetting('plan_quarterly_price', '1299');
$planYearlyName      = $db->getAppSetting('plan_yearly_name', 'Yearly Plan');
$planYearlyPrice     = $db->getAppSetting('plan_yearly_price', '1999');
$planProMonthlyName  = $db->getAppSetting('plan_pro_monthly_name', 'Pro Monthly Plan');
$planProMonthlyPrice = $db->getAppSetting('plan_pro_monthly_price', null);
$planProQuarterlyName= $db->getAppSetting('plan_pro_quarterly_name', 'Pro 3-Month Plan');
$planProQuarterlyPrice=$db->getAppSetting('plan_pro_quarterly_price', null);
$planProYearlyName   = $db->getAppSetting('plan_pro_yearly_name', 'Pro Yearly Plan');
$planProYearlyPrice  = $db->getAppSetting('plan_pro_yearly_price', null);
$planLifetimeName     = $db->getAppSetting('plan_lifetime_name', 'Standard Lifetime Plan');
$planLifetimePrice    = $db->getAppSetting('plan_lifetime_price', '3999');
$planProLifetimeName  = $db->getAppSetting('plan_pro_lifetime_name', 'Pro Lifetime Plan');
$planProLifetimePrice = $db->getAppSetting('plan_pro_lifetime_price', '6999');

$success = '';
$error   = '';

// ── Inline Plan Update (AJAX-style POST) ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh.';
    } elseif ($_POST['action'] === 'update_user_plan') {
        $targetId  = (int)($_POST['user_id'] ?? 0);
        $plan      = trim($_POST['payment_plan']  ?? 'Unpaid');
        $status    = trim($_POST['plan_status']   ?? 'active');
        $expiresAt = trim($_POST['plan_expires_at'] ?? '');
        if (preg_match('/^(agency|multi[- ]?business)/i', $plan)) { http_response_code(400); exit('Invalid plan.'); }
        if ($plan === 'Unpaid') {
            $status = 'inactive';
            $expiresAt = null;
        }
        if (empty($expiresAt)) {
            $expiresAt = null;
        } else {
            $expiresAt = date('Y-m-d H:i:s', strtotime($expiresAt));
        }

        if (in_array(strtolower($plan), ['free trial', 'free plan', 'trial', 'free'], true)) {
            $previous = $db->getUserById($targetId);
            if (!$previous || !in_array(strtolower($previous['payment_plan'] ?? ''), ['free trial', 'free plan', 'trial', 'free'], true)) {
                http_response_code(400);
                exit('New complimentary subscriptions are disabled.');
            }
            $plan = $previous['payment_plan'];
            $expiresAt = $previous['plan_expires_at'] ?? null;
            if (empty($expiresAt) || strtotime($expiresAt) <= time()) $status = 'expired';
        }
        if ($targetId > 0) {
            try {
                $db->updateUserPlanDetails($targetId, $plan, $status, $expiresAt);
                $db->updateUserStatus($targetId, ($status === 'active' || $plan === 'Unpaid' ? 'active' : 'suspended'));
                SecurityHelper::logAdminAction('update_user_plan', "User #{$targetId}", ['plan' => $plan, 'status' => $status, 'expires_at' => $expiresAt]);
                
                $targetUser = $db->getUserById($targetId);
                if ($targetUser) {
                    try {
                        MailManager::sendPlanUpdated($targetUser);
                    } catch (Exception $mailEx) {
                        $db->logDebug('Mail Error', 'Plan update email failed: ' . $mailEx->getMessage());
                    }
                }
                
                $success = "Subscription updated for user #{$targetId}.";
            } catch (Exception $e) {
                $error = "Failed: " . $e->getMessage();
            }
        }
    }
    
    // ── Upgrade Request Approval ─────────────────────────────────────
    if ($_POST['action'] === 'approve_upgrade') {
        $requestId = (int)($_POST['request_id'] ?? 0);
        if ($requestId > 0) {
            try {
                $requests = $db->getPlanUpgradeRequests();
                $targetReq = null;
                foreach ($requests as $r) {
                    if ((int)$r['id'] === $requestId) {
                        $targetReq = $r;
                        break;
                    }
                }
                if ($targetReq && $targetReq['request_status'] === 'pending') {
                    $uId = $targetReq['user_id'];
                    $reqPlan = $targetReq['requested_plan'];
                    $expiresAt = PaymentController::subscriptionExpiry(
                        $db->getUserById($uId), PaymentController::getPlanDetails($db, $reqPlan)
                    );
                    if (preg_match('/^(agency|multi[- ]?business)/i', $reqPlan)) { throw new Exception('Invalid plan.'); }
                    $db->updateUserPlanDetails($uId, $reqPlan, 'active', $expiresAt);
                    $db->updateUserStatus($uId, 'active');
                    $db->updatePlanUpgradeRequest($requestId, 'approved', 'Approved by administrator');
                    SecurityHelper::logAdminAction('approve_upgrade_request', "Request #{$requestId}", ['user_id' => $uId, 'plan' => $reqPlan]);

                    // Credit referral commission if applicable (40% of plan price at time of purchase)
                    try {
                        require_once __DIR__ . '/../../modules/referral/ReferralManager.php';
                        $manualAmount = (float)($targetReq['amount'] ?? 0);
                        ReferralManager::processCommissionOnPayment($uId, $manualAmount, $reqPlan, 'UPGRADE_REQ_' . $requestId);
                    } catch (Exception $refEx) {
                        $db->logDebug('Referral Error', 'Manual upgrade approval referral failed: ' . $refEx->getMessage());
                    }
                    
                    $targetUser = $db->getUserById($uId);
                    if ($targetUser) {
                        try {
                            MailManager::sendPlanUpdated($targetUser);
                        } catch (Exception $mailEx) {
                            $db->logDebug('Mail Error', 'Upgrade approval email failed: ' . $mailEx->getMessage());
                        }
                    }
                    
                    $success = "Upgrade request approved! User #{$uId} is now on the {$reqPlan} plan.";
                } else {
                    $error = "Request not found or not pending.";
                }
            } catch (Exception $e) {
                $error = "Approval failed: " . $e->getMessage();
            }
        }
    }
    
    // ── Upgrade Request Rejection ─────────────────────────────────────
    if ($_POST['action'] === 'reject_upgrade') {
        $requestId = (int)($_POST['request_id'] ?? 0);
        $note = trim($_POST['admin_note'] ?? 'Rejected by administrator');
        if ($requestId > 0) {
            try {
                $db->updatePlanUpgradeRequest($requestId, 'rejected', $note);
                SecurityHelper::logAdminAction('reject_upgrade_request', "Request #{$requestId}", ['note' => $note]);
                $success = "Upgrade request rejected.";
            } catch (Exception $e) {
                $error = "Rejection failed: " . $e->getMessage();
            }
        }
    }

    // ── Verify Gateway Transaction (Mark Completed & Activate Plan) ───
    if ($_POST['action'] === 'verify_gateway_order') {
        $orderId = trim($_POST['order_id'] ?? '');
        if (!empty($orderId)) {
            try {
                require_once __DIR__ . '/../../modules/payment/PaymentController.php';
                $existingPayment = $db->getPaymentByOrderId($orderId);
                $txGateway = $existingPayment['gateway'] ?? 'webpresspay';

                if (str_starts_with($orderId, 'AS_')) {
                    $error = 'Verify this store order from Stores → Resume. Cashfree must confirm the payment.';
                } elseif ($txGateway === 'manual_upi') {
                    $error = "Order #{$orderId} is a Manual UPI payment and cannot be verified automatically. Please approve or reject it in the Manual UPI Payments module.";
                } else {
                    $statusCheck = ['admin_verified' => true];
                    $utr = $existingPayment['utr'] ?? '';

                    // Best-effort lookup from gateway to capture Bank UTR if available
                    try {
                        if ($txGateway === 'razorpay') {
                            require_once __DIR__ . '/../../modules/razorpay/RazorpayController.php';
                            $rawStored = json_decode((string)($existingPayment['raw_response'] ?? ''), true);
                            $rzpOrdId = $rawStored['razorpay_order_id'] ?? ($existingPayment['utr'] ?? '');
                            if ($rzpOrdId !== '') {
                                $rzpRes = RazorpayController::getClient($db)->fetchOrderPayments($rzpOrdId);
                                if (!empty($rzpRes['status']) && !empty($rzpRes['data']['items'][0])) {
                                    $statusCheck = $rzpRes['data']['items'][0];
                                    $utr = $statusCheck['id'] ?? $utr;
                                }
                            }
                        } elseif ($txGateway === 'cashfree') {
                            require_once __DIR__ . '/../../modules/cashfree/CashfreeController.php';
                            $cfRes = CashfreeController::getClient($db)->getOrderPayments($orderId);
                            if (!empty($cfRes['status']) && is_array($cfRes['data']) && !empty($cfRes['data'][0])) {
                                $statusCheck = $cfRes['data'][0];
                                $utr = $statusCheck['bank_reference'] ?? ($statusCheck['cf_payment_id'] ?? $utr);
                            }
                        } elseif ($txGateway === 'payu') {
                            require_once __DIR__ . '/../../modules/payu/PayUController.php';
                            $puRes = PayUController::getClient($db)->verifyPaymentStatus($orderId);
                            $puTx = $puRes['data']['transaction_details'][$orderId] ?? null;
                            if (is_array($puTx)) {
                                $statusCheck = $puTx;
                                $utr = $puTx['bank_ref_num'] ?? ($puTx['mihpayid'] ?? $utr);
                            }
                        } elseif ($txGateway === 'paypal') {
                            require_once __DIR__ . '/../../modules/paypal/PayPalController.php';
                            $rawStored = json_decode((string)($existingPayment['raw_response'] ?? ''), true);
                            $ppOrdId = $rawStored['paypal_order_id'] ?? ($existingPayment['utr'] ?? '');
                            if ($ppOrdId !== '') {
                                $ppRes = PayPalController::getClient($db)->getOrder($ppOrdId);
                                if (!empty($ppRes['status']) && is_array($ppRes['data'])) {
                                    $statusCheck = $ppRes['data'];
                                    $utr = $ppRes['data']['purchase_units'][0]['payments']['captures'][0]['id'] ?? ($ppOrdId ?: $utr);
                                }
                            }
                        } else {
                            $client = PaymentController::getClient($db);
                            $gwRes = $client->checkOrderStatus($orderId);
                            if (is_array($gwRes)) {
                                $statusCheck = $gwRes;
                                $resNode = $gwRes['result'] ?? ($gwRes['data'] ?? $gwRes);
                                $gwUtr = $resNode['utr'] ?? ($resNode['transaction_id'] ?? ($gwRes['utr'] ?? ''));
                                if (!empty($gwUtr)) {
                                    $utr = $gwUtr;
                                }
                            }
                        }
                    } catch (\Throwable $gwFetchEx) {
                        // Continue with admin manual verification completion
                    }

                    if (empty($utr)) {
                        $utr = 'ADMIN_VERIFIED';
                    }

                    if (!$existingPayment || !$db->updatePaymentStatus($orderId, 'completed', $utr, $statusCheck)) {
                        throw new Exception('Order unavailable or already processed.');
                    }

                    $payment = $db->getPaymentByOrderId($orderId);
                    if ($payment && !empty($payment['user_id'])) {
                        $uId = (int)$payment['user_id'];
                        $planKey = $payment['plan'];
                        $planInfo = PaymentController::getPlanDetails($db, $planKey);
                        $expiresAt = PaymentController::subscriptionExpiry($db->getUserById($uId), $planInfo);
                        $userPlanToStore = (strpos($planKey, 'Agency') === 0) ? 'Agency' : $planKey;

                        $db->updateUserPlanDetails($uId, $userPlanToStore, 'active', $expiresAt);
                        $db->updateUserStatus($uId, 'active');

                        // If Multi-Business plan, update max_businesses location capacity
                        if (!empty($planInfo['max_businesses']) && method_exists($db, 'updateAgencyMaxBusinesses')) {
                            $db->updateAgencyMaxBusinesses($uId, (int)$planInfo['max_businesses']);
                        }

                        // Credit referral commission if applicable
                        try {
                            require_once __DIR__ . '/../../modules/referral/ReferralManager.php';
                            $paidAmt = (float)($payment['amount'] ?? 0);
                            ReferralManager::processCommissionOnPayment($uId, $paidAmt, $planKey, $orderId);
                        } catch (\Throwable $refEx) {}

                        // Approve any pending upgrade requests
                        try {
                            $pendingReq = $db->getUserPendingUpgradeRequest($uId);
                            if ($pendingReq) {
                                $gwNames = [
                                    'webpresspay' => 'WebPress Pay',
                                    'razorpay'    => 'Razorpay',
                                    'cashfree'    => 'Cashfree',
                                    'payu'        => 'PayU',
                                    'paypal'      => 'PayPal'
                                ];
                                $gwLabel = $gwNames[$txGateway] ?? ucfirst($txGateway);
                                $db->updatePlanUpgradeRequest($pendingReq['id'], 'approved', "Verified via {$gwLabel} Order #{$orderId} (UTR: {$utr})");
                            }
                        } catch (Exception $reqEx) {}

                        $targetUser = $db->getUserById($uId);
                        if ($targetUser) {
                            try {
                                MailManager::sendPlanUpdated($targetUser);
                            } catch (\Throwable $mailEx) {}
                        }
                    }
                    $success = "Verified: Order #{$orderId} marked as COMPLETED and plan activated (Ref: {$utr}).";
                }
            } catch (Exception $gwEx) {
                $error = "Gateway verification error: " . $gwEx->getMessage();
            }
        }
    }

    // ── Mark Cancelled Pending Order as Failed ────────────────────────
    if ($_POST['action'] === 'cancel_pending_order') {
        $orderId = trim($_POST['order_id'] ?? '');
        if (!empty($orderId)) {
            try {
                if (str_starts_with($orderId, 'AS_')) throw new RuntimeException('Store payment status must come from Cashfree.');
                $db->updatePaymentStatus($orderId, 'failed', null, ['cancelled_by' => 'admin', 'reason' => 'Cancelled / Marked as Failed by admin']);
                $success = "Order #{$orderId} has been cancelled and marked as Failed.";
            } catch (Exception $cEx) {
                $error = "Failed to update order: " . $cEx->getMessage();
            }
        }
    }

    // ── Delete Gateway Transaction Record ─────────────────────────────
    if ($_POST['action'] === 'delete_transaction') {
        $orderId = trim($_POST['order_id'] ?? '');
        if (!empty($orderId)) {
            try {
                $pdoDel = method_exists($db, 'getPdo') ? $db->getPdo() : null;
                if ($pdoDel) {
                    if (str_starts_with($orderId, 'AS_')) throw new RuntimeException('Store payment history must be retained.');
                    $delStmt = $pdoDel->prepare("DELETE FROM payments WHERE order_id = :order_id LIMIT 1");
                    $delStmt->execute(['order_id' => $orderId]);
                    if ($delStmt->rowCount() > 0) {
                        if (class_exists('SecurityHelper')) {
                            SecurityHelper::logAdminAction('delete_payment_transaction', "Order #{$orderId}");
                        }
                        $success = "Transaction #{$orderId} deleted permanently.";
                    } else {
                        $error = "Transaction #{$orderId} not found or already deleted.";
                    }
                } else {
                    $error = "Database connection unavailable for delete.";
                }
            } catch (Exception $dEx) {
                $error = "Failed to delete transaction: " . $dEx->getMessage();
            }
        }
    }
}


// Retrieve search and filters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filterPlan = isset($_GET['filter_plan']) ? trim($_GET['filter_plan']) : '';
$filterStatus = isset($_GET['filter_status']) ? trim($_GET['filter_status']) : '';

// Load fresh users (exclude admin accounts) and calculate accurate platform-wide stats
$allUsers = $db->getAllUsers();
$nonAdminUsers = [];
$totalUsers = 0;
$freePlan = 0;
$starter = 0;
$individual = 0;
$proMonthly = 0;
$proQuarterly = 0;
$proYearly = 0;
$expiredCount = 0;
$expiringSoonCount = 0;
$paidSubscribersCount = 0;

foreach ($allUsers as $u) {
    if (($u['role'] ?? '') === 'admin') {
        continue;
    }
    $nonAdminUsers[] = $u;
    $totalUsers++;

    $p = $u['payment_plan'] ?? 'Free Trial';
    $isPaid = !in_array($p, ['Unpaid', 'Free Trial', 'Free Plan', '']);
    if ($isPaid) {
        $paidSubscribersCount++;
    }

    if (in_array($p, ['Unpaid', 'Free Trial', 'Free Plan', ''])) {
        $freePlan++;
    } elseif ($p === 'Starter') {
        $starter++;
    } elseif ($p === 'Individual') {
        $individual++;
    } elseif ($p === 'Pro_Monthly') {
        $proMonthly++;
    } elseif ($p === 'Pro_Quarterly') {
        $proQuarterly++;
    } elseif ($p === 'Pro_Yearly') {
        $proYearly++;
    }

    $uPlanStatus = $u['plan_status'] ?? 'active';
    $uStatus     = $u['status'] ?? 'active';
    $uExpiresAt  = $u['plan_expires_at'] ?? null;
    $uIsExpired  = ($uPlanStatus === 'expired') || ($uStatus === 'inactive') || ($uStatus === 'suspended') || (!empty($uExpiresAt) && strtotime($uExpiresAt) < time());

    if ($uIsExpired) {
        $expiredCount++;
    } elseif (!empty($uExpiresAt)) {
        $diffSec = strtotime($uExpiresAt) - time();
        if ($diffSec >= 0 && $diffSec <= 7 * 86400) {
            $expiringSoonCount++;
        }
    }
}

// Filter users based on query parameters
$users = [];
foreach ($nonAdminUsers as $u) {
    // Apply search filter (name, email, or user ID)
    if (!empty($search)) {
        $nameMatch = stripos($u['name'] ?? '', $search) !== false;
        $emailMatch = stripos($u['email'] ?? '', $search) !== false;
        $idMatch = ((string)($u['id'] ?? '') === $search);
        if (!$nameMatch && !$emailMatch && !$idMatch) {
            continue;
        }
    }
    
    // Apply plan filter
    $plan = $u['payment_plan'] ?? 'Free Trial';
    $isPaidPlan = !in_array($plan, ['Unpaid', 'Free Trial', 'Free Plan', '']);
    if (!empty($filterPlan)) {
        if ($filterPlan === 'paid') {
            if (!$isPaidPlan) continue;
        } elseif ($plan !== $filterPlan) {
            continue;
        }
    }
    
    // Apply status filter
    $planStatus = $u['plan_status'] ?? 'active';
    $status     = $u['status'] ?? 'active';
    $expiresAt  = $u['plan_expires_at'] ?? null;
    $isExpired  = (in_array($planStatus, ['expired', 'inactive'], true)) || ($status === 'inactive') || ($status === 'suspended') || (!empty($expiresAt) && strtotime($expiresAt) < time());
    $computedStatus = ($planStatus === 'active' && !$isExpired) ? 'active' : ($isExpired ? 'expired' : 'inactive');
    
    if (!empty($filterStatus)) {
        if ($filterStatus === 'expiring_soon') {
            if (empty($expiresAt) || $isExpired) {
                continue;
            }
            $diffSec = strtotime($expiresAt) - time();
            if ($diffSec > 7 * 86400 || $diffSec < 0) {
                continue;
            }
        } elseif ($filterStatus === 'paid') {
            if (!$isPaidPlan) continue;
        } elseif ($computedStatus !== $filterStatus) {
            continue;
        }
    }
    
    $users[] = $u;
}

// Load pending upgrade requests
$pendingRequests = $db->getPlanUpgradeRequests('pending');

// ── WebPress Pay Gateway Transactions: Filters & Analytics ───────────────────
$totalEarnings = 0.0;
$totalCompletedTx = 0;
$last30DaysEarnings = 0.0;
$last30DaysCompletedTx = 0;
$last7DaysEarnings = 0.0;
$last7DaysCompletedTx = 0;

$txSearch = isset($_GET['tx_search']) ? trim($_GET['tx_search']) : '';
$txStatus = isset($_GET['tx_status']) ? trim($_GET['tx_status']) : '';
$txPlan   = isset($_GET['tx_plan']) ? trim($_GET['tx_plan']) : '';
$txDate   = isset($_GET['tx_date']) ? trim($_GET['tx_date']) : '';

// Transaction pagination setup
$txPerPage = 20;
$txPage = isset($_GET['tx_page']) ? max(1, (int)$_GET['tx_page']) : 1;
$txOffset = ($txPage - 1) * $txPerPage;

$transactions = [];
$totalTransactionsCount = 0;

if (isset($db)) {
    try {
        $db->ensurePaymentsTableExists();
        $pdo = $db->getPdo();
        if ($pdo) {
            // 1. Total Completed Earning & count
            $stmtTot = $pdo->query("SELECT COALESCE(SUM(amount), 0), COUNT(*) FROM payments WHERE status = 'completed'");
            $rowTot = $stmtTot->fetch(PDO::FETCH_NUM);
            $totalEarnings = (float)($rowTot[0] ?? 0);
            $totalCompletedTx = (int)($rowTot[1] ?? 0);

            // 2. Last 30 Days Completed Earning & count
            $stmt30 = $pdo->query("SELECT COALESCE(SUM(amount), 0), COUNT(*) FROM payments WHERE status = 'completed' AND created_at >= (NOW() - INTERVAL 30 DAY)");
            $row30 = $stmt30->fetch(PDO::FETCH_NUM);
            $last30DaysEarnings = (float)($row30[0] ?? 0);
            $last30DaysCompletedTx = (int)($row30[1] ?? 0);

            // 3. Last 7 Days Completed Earning & count
            $stmt7 = $pdo->query("SELECT COALESCE(SUM(amount), 0), COUNT(*) FROM payments WHERE status = 'completed' AND created_at >= (NOW() - INTERVAL 7 DAY)");
            $row7 = $stmt7->fetch(PDO::FETCH_NUM);
            $last7DaysEarnings = (float)($row7[0] ?? 0);
            $last7DaysCompletedTx = (int)($row7[1] ?? 0);

            // Build dynamic filters for gateway transactions
            $whereClauses = ["1=1"];
            $params = [];

            if (!empty($txSearch)) {
                $whereClauses[] = "(p.order_id LIKE :tx_s1 OR p.utr LIKE :tx_s2 OR p.customer_name LIKE :tx_s3 OR u.name LIKE :tx_s4 OR el.user_name LIKE :tx_s5 OR p.customer_email LIKE :tx_s6 OR u.email LIKE :tx_s7 OR el.user_email LIKE :tx_s8 OR p.customer_phone LIKE :tx_s9 OR u.phone LIKE :tx_s10 OR el.user_phone LIKE :tx_s11)";
                $like = '%' . $txSearch . '%';
                for ($s = 1; $s <= 11; $s++) {
                    $params[':tx_s' . $s] = $like;
                }
            }

            if (!empty($txStatus)) {
                $whereClauses[] = "p.status = :tx_status";
                $params[':tx_status'] = $txStatus;
            }

            if (!empty($txPlan)) {
                $whereClauses[] = "p.plan = :tx_plan";
                $params[':tx_plan'] = $txPlan;
            }

            if (!empty($txDate)) {
                if ($txDate === 'today') {
                    $whereClauses[] = "p.created_at >= CURDATE()";
                } elseif ($txDate === '7days') {
                    $whereClauses[] = "p.created_at >= (NOW() - INTERVAL 7 DAY)";
                } elseif ($txDate === '30days') {
                    $whereClauses[] = "p.created_at >= (NOW() - INTERVAL 30 DAY)";
                } elseif ($txDate === 'this_month') {
                    $whereClauses[] = "p.created_at >= DATE_FORMAT(NOW(), '%Y-%m-01 00:00:00')";
                }
            }

            $whereSql = implode(" AND ", $whereClauses);

            // Count total matching transactions (joins both users and export_leads to guarantee no orphaned customer data)
            $countStmt = $pdo->prepare("SELECT COUNT(*) FROM payments p 
                LEFT JOIN users u ON p.user_id = u.id 
                LEFT JOIN export_leads el ON p.user_id = el.user_id 
                WHERE {$whereSql}");
            foreach ($params as $k => $v) {
                $countStmt->bindValue($k, $v);
            }
            $countStmt->execute();
            $totalTransactionsCount = (int)$countStmt->fetchColumn();

            // Fetch page of transactions with full customer recovery
            $dataStmt = $pdo->prepare("SELECT p.*, 
                COALESCE(p.customer_name, u.name, el.user_name) as user_name, 
                COALESCE(p.customer_email, u.email, el.user_email) as user_email, 
                COALESCE(p.customer_phone, u.phone, el.user_phone) as user_phone,
                u.id as active_user_id,
                el.is_deleted_account
                FROM payments p 
                LEFT JOIN users u ON p.user_id = u.id 
                LEFT JOIN export_leads el ON p.user_id = el.user_id 
                WHERE {$whereSql} 
                ORDER BY p.id DESC LIMIT :tx_limit OFFSET :tx_offset");
            foreach ($params as $k => $v) {
                $dataStmt->bindValue($k, $v);
            }
            $dataStmt->bindValue(':tx_limit', $txPerPage, PDO::PARAM_INT);
            $dataStmt->bindValue(':tx_offset', $txOffset, PDO::PARAM_INT);
            $dataStmt->execute();
            $transactions = $dataStmt->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        $transactions = [];
        $totalTransactionsCount = 0;
    }
}

// Fallback to getPaymentsList if empty and no filters
if (empty($transactions) && empty($txSearch) && empty($txStatus) && empty($txPlan) && empty($txDate)) {
    try {
        $recentTransactions = $db->getPaymentsList($txPerPage, $txOffset);
        if (!empty($recentTransactions)) {
            $transactions = $recentTransactions;
            if ($totalTransactionsCount === 0) {
                $totalTransactionsCount = count($recentTransactions);
            }
        }
    } catch (Exception $e) {
        // ignore
    }
}
$recentTransactions = $transactions;

$txTotalPages = max(1, (int)ceil($totalTransactionsCount / $txPerPage));
if ($txPage > $txTotalPages && $txTotalPages > 0) {
    $txPage = $txTotalPages;
}

// Pagination setup for users subscription table
$perPage = 15;
$totalMatchingUsers = count($users);
$totalPages = max(1, (int)ceil($totalMatchingUsers / $perPage));
$page = isset($_GET['page']) ? max(1, min((int)$_GET['page'], $totalPages)) : 1;
$offset = ($page - 1) * $perPage;
$pagedUsers = array_slice($users, $offset, $perPage);

function getPaymentsPageUrl($targetPage, $search = null, $filterPlan = null, $filterStatus = null) {
    $params = $_GET;
    $params['route'] = 'admin/payments';
    $params['page'] = $targetPage;
    if ($search !== null && $search !== '') $params['search'] = $search;
    if ($filterPlan !== null && $filterPlan !== '') $params['filter_plan'] = $filterPlan;
    if ($filterStatus !== null && $filterStatus !== '') $params['filter_status'] = $filterStatus;
    return 'index.php?' . http_build_query($params);
}

function getTxPageUrl($targetTxPage) {
    $params = $_GET;
    $params['route'] = 'admin/payments';
    $params['tx_page'] = $targetTxPage;
    return 'index.php?' . http_build_query($params);
}

// Clear filter URLs preserving cross-table params
$clearTxParams = $_GET;
unset($clearTxParams['tx_search'], $clearTxParams['tx_status'], $clearTxParams['tx_plan'], $clearTxParams['tx_date'], $clearTxParams['tx_page']);
$clearTxParams['route'] = 'admin/payments';
$clearTxUrl = 'index.php?' . http_build_query($clearTxParams);

$clearUserParams = $_GET;
unset($clearUserParams['search'], $clearUserParams['filter_plan'], $clearUserParams['filter_status'], $clearUserParams['page']);
$clearUserParams['route'] = 'admin/payments';
$clearUserUrl = 'index.php?' . http_build_query($clearUserParams);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments & Subscriptions | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg,var(--rx-deep-blue) 0%,var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A;
            --amber-400: #FBBC05; --amber-600: #CA8A04; --amber-700: #B45309;
            --amber-800: #92400E;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-500: #DC2626; --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue); --blue-700: var(--rx-deep-blue);
            --indigo-50: var(--rx-cloud-white); --indigo-100: var(--rx-cloud-white); --indigo-600: var(--rx-steel-blue); --indigo-700: var(--rx-deep-blue);
            --teal-50: var(--rx-cloud-white); --teal-100: var(--rx-ice-blue); --teal-600: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border);
            --gray-300: var(--rx-border); --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy); --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.05);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.08);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 16px; --radius-full: 999px;
        }
        *{box-sizing:border-box;margin:0;padding:0;}
        body{font-family:var(--rx-font-body);background:var(--gray-50);color:var(--gray-900);font-size:14px;line-height:1.6;-webkit-font-smoothing:antialiased;}
        .layout-container{display:flex;min-height:100vh;}
        .main-content{flex:1;padding:2rem 2.5rem;overflow-x:hidden;}
        @media(max-width:768px){.main-content{padding:1.25rem;}}

        /* Header Banner */
        .page-header-banner{background:var(--green-50);border:1px solid var(--green-200);border-left:4px solid var(--green-500);border-radius:var(--radius-md);padding:1.25rem 1.5rem;margin-bottom:1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;box-shadow:0 2px 8px rgba(52,168,83,.08);}
        .header-banner-left{display:flex;align-items:center;gap:1rem;}
        .header-banner-icon{width:48px;height:48px;border-radius:14px;background:var(--green-gradient);display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(52,168,83,.25);}
        .header-banner-info h1{font-size:1.25rem;font-weight:800;color:var(--gray-900);letter-spacing:-.02em;line-height:1.2;}
        .header-banner-info p{font-size:.8rem;color:var(--green-700);font-weight:500;margin-top:.15rem;}

        /* Earnings Analytics Cards */
        .earnings-stats-row{display:grid;grid-template-columns:repeat(3,1fr);gap:1rem;margin-bottom:1.5rem;}
        @media(max-width:960px){.earnings-stats-row{grid-template-columns:1fr;}}
        .earning-card{background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:1.25rem 1.4rem;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;justify-content:space-between;gap:0.6rem;position:relative;overflow:hidden;transition:transform .2s ease,box-shadow .2s ease;}
        .earning-card:hover{transform:translateY(-2px);box-shadow:var(--shadow-md);}
        .earning-card-header{display:flex;align-items:center;justify-content:space-between;}
        .earning-card .label{font-size:.72rem;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.05em;display:flex;align-items:center;gap:.4rem;}
        .earning-card .earning-icon{width:38px;height:38px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .earning-card .value{font-size:1.95rem;font-weight:900;color:var(--gray-900);letter-spacing:-.03em;line-height:1.1;}
        .earning-card .sublabel-pill{display:inline-flex;align-items:center;gap:.35rem;font-size:.75rem;font-weight:600;padding:.22rem .65rem;border-radius:var(--radius-full);width:fit-content;}
        .earning-card.total{border-color:var(--rx-soft-blue);background:linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 100%);}
        .earning-card.total .value{color:var(--rx-deep-blue);}
        .earning-card.total .earning-icon{background:var(--rx-ice-blue);color:var(--rx-deep-blue);}
        .earning-card.total .sublabel-pill{background:var(--rx-ice-blue);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);}
        .earning-card.month{border-color:var(--rx-soft-blue);background:linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 100%);}
        .earning-card.month .value{color:var(--rx-deep-blue);}
        .earning-card.month .earning-icon{background:var(--rx-ice-blue);color:var(--rx-deep-blue);}
        .earning-card.month .sublabel-pill{background:var(--rx-ice-blue);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);}
        .earning-card.week{border-color:var(--rx-ice-blue);background:linear-gradient(135deg,var(--rx-cloud-white) 0%,var(--rx-white) 100%);}
        .earning-card.week .value{color:var(--rx-deep-blue);}
        .earning-card.week .earning-icon{background:var(--rx-cloud-white);color:var(--rx-deep-blue);}
        .earning-card.week .sublabel-pill{background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);}

        /* Stats Row */
        .stats-row{display:grid;grid-template-columns:repeat(4,1fr);gap:1rem;margin-bottom:1.5rem;}
        @media(max-width:1200px){.stats-row{grid-template-columns:repeat(3,1fr);}}
        @media(max-width:768px){.stats-row{grid-template-columns:repeat(2,1fr);}}
        @media(max-width:500px){.stats-row{grid-template-columns:1fr;}}
        .stat-card{background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-md);padding:1.1rem 1.25rem;box-shadow:var(--shadow-sm);display:flex;flex-direction:column;gap:.25rem;}
        .stat-card .label{font-size:.72rem;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:.05em;}
        .stat-card .value{font-size:1.75rem;font-weight:900;color:var(--gray-900);letter-spacing:-.03em;line-height:1;}
        .stat-card .sublabel{font-size:.75rem;color:var(--gray-400);}
        .stat-card.green .value{color:var(--green-600);}
        .stat-card.blue .value{color:var(--blue-600);}
        .stat-card.indigo .value{color:var(--indigo-600);}

        /* Alerts */
        .alert{padding:.75rem 1rem;border-radius:var(--radius-sm);font-size:.82rem;font-weight:500;margin-bottom:1.25rem;display:flex;align-items:center;gap:.6rem;}
        .alert-success{background:var(--green-50);border:1px solid var(--green-200);color:var(--green-700);}
        .alert-danger{background:var(--red-50);border:1px solid var(--red-100);color:var(--red-600);}

        /* Card */
        .card{background:var(--white);border:1px solid var(--gray-200);border-radius:var(--radius-lg);box-shadow:var(--shadow-sm);overflow:hidden;}
        .card-header{padding:1.1rem 1.5rem;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;gap:1rem;flex-wrap:wrap;}
        .card-header h3{font-size:.95rem;font-weight:700;color:var(--gray-900);letter-spacing:-.01em;display:flex;align-items:center;gap:.5rem;}
        .card-header p{font-size:.78rem;color:var(--gray-400);}

        /* Table */
        .table-wrapper{overflow-x:auto;}
        table{width:100%;border-collapse:collapse;text-align:left;}
        th,td{padding:.75rem 1rem;border-bottom:1px solid var(--gray-100);font-size:.84rem;white-space:nowrap;}
        th{font-weight:600;color:var(--gray-400);font-size:.7rem;text-transform:uppercase;letter-spacing:.05em;padding-top:.75rem;background:var(--gray-50);}
        tbody tr:last-child td{border-bottom:none;}
        tbody tr:hover td{background:var(--rx-cloud-white);}

        /* Badges */
        .badge{font-size:.62rem;padding:.18rem .55rem;border-radius:var(--radius-full);font-weight:700;display:inline-block;letter-spacing:.04em;text-transform:uppercase;white-space:nowrap;}
        .badge-free        {background:var(--blue-50);color:var(--blue-700);border:1px solid var(--blue-100);}
        .badge-starter     {background:var(--amber-50);color:var(--amber-700);border:1px solid var(--amber-200);}
        .badge-indiv       {background:var(--teal-50);color:var(--teal-600);border:1px solid var(--teal-100);}
        .badge-pro-monthly {background:var(--rx-ice-blue);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);}
        .badge-pro-yearly  {background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;}
        .badge-agency      {background:var(--indigo-50);color:var(--indigo-600);border:1px solid var(--indigo-100);}
        .badge-active      {background:var(--green-100);color:var(--green-700);}
        .badge-inactive    {background:var(--red-100);color:var(--red-600);}
        .badge-expired     {background:var(--amber-100);color:var(--amber-700);}

        /* Inline Edit Controls */
        .plan-actions{display:flex;gap:.4rem;align-items:center;flex-wrap:wrap;}

        .actions-cell {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            justify-content: flex-start;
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

        .btn-icon.btn-login {
            background: var(--amber-50);
            border-color: var(--amber-200);
            color: var(--amber-700);
        }

        .btn-icon.btn-login:hover {
            background: var(--amber-100);
            border-color: var(--amber-400);
            color: var(--amber-800);
        }

        /* Modal Overlay */
        .modal-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.45);z-index:1000;align-items:center;justify-content:center;padding:1rem;}
        .modal-overlay.open{display:flex;}
        .modal{background:var(--white);border-radius:var(--radius-lg);padding:1.75rem;width:100%;max-width:480px;box-shadow:0 20px 60px rgba(0,0,0,.18);position:relative;animation:slideUp .25s ease both;}
        @keyframes slideUp{from{opacity:0;transform:translateY(20px);}to{opacity:1;transform:translateY(0);}}
        .modal h2{font-size:1.05rem;font-weight:800;color:var(--gray-900);margin-bottom:.25rem;}
        .modal p{font-size:.8rem;color:var(--gray-400);margin-bottom:1.25rem;}
        .form-group{display:flex;flex-direction:column;gap:.25rem;margin-bottom:.85rem;}
        .form-group label{font-size:.73rem;font-weight:700;color:var(--gray-500);text-transform:uppercase;letter-spacing:.04em;}
        .form-group select,.form-group input{padding:.55rem .75rem;border:1px solid var(--gray-200);border-radius:var(--radius-sm);font-family:inherit;font-size:.85rem;color:var(--gray-900);background:var(--white);outline:none;transition:border-color .15s;}
        .form-group select:focus,.form-group input:focus{border-color:var(--green-500);box-shadow:0 0 0 3px rgba(52,168,83,.1);}
        .modal-footer{display:flex;gap:.6rem;margin-top:1.25rem;}
        .btn-modal{flex:1;padding:.65rem 1rem;border-radius:var(--radius-sm);font-size:.85rem;font-weight:700;cursor:pointer;border:none;font-family:inherit;transition:all .2s ease;}
        .btn-modal.save{background:var(--green-gradient);color:var(--rx-white);}
        .btn-modal.save:hover{box-shadow:0 4px 14px rgba(52,168,83,.3);}
        .btn-modal.cancel{background:var(--gray-100);color:var(--gray-700);}
        .btn-modal.cancel:hover{background:var(--gray-200);}
        .modal-close{position:absolute;top:.75rem;right:.75rem;background:none;border:none;cursor:pointer;color:var(--gray-400);padding:.25rem;}
        .modal-close:hover{color:var(--gray-700);}

        /* Animations */
        @keyframes fadeUp{from{opacity:0;transform:translateY(10px);}to{opacity:1;transform:translateY(0);}}
        .animate-fade{animation:fadeUp .35s ease both;}
        .animate-fade.d1{animation-delay:.05s;}
        .animate-fade.d2{animation-delay:.1s;}

        /* Pagination */
        .pagination-container{display:flex;align-items:center;justify-content:space-between;padding:1rem 1.25rem;border-top:1px solid var(--gray-100);flex-wrap:wrap;gap:.75rem;background:var(--rx-cloud-white);}
        .pagination-info{font-size:.78rem;color:var(--gray-500);}
        .pagination-nav{display:flex;align-items:center;gap:.35rem;}
        .page-btn{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 .5rem;font-size:.78rem;font-weight:600;border-radius:8px;border:1px solid var(--gray-200);background:var(--rx-white);color:var(--gray-700);text-decoration:none;transition:all .15s ease;}
        .page-btn:hover{border-color:var(--green-500);color:var(--green-700);background:var(--green-50);}
        .page-btn.active{background:var(--green-500);border-color:var(--green-500);color:var(--rx-white);font-weight:700;}
        .page-btn.disabled{opacity:.5;pointer-events:none;cursor:not-allowed;background:var(--gray-100);}
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">

        <!-- ═══════ PAGE HEADER ═══════ -->
        <div class="page-header-banner animate-fade">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                </div>
                <div class="header-banner-info">
                    <h1>Payments &amp; Subscriptions</h1>
                    <p>Manage user plans, expiry dates and status.</p>
                </div>
            </div>
        </div>

        <!-- ═══════ ALERTS ═══════ -->
        <?php if (!empty($success)): ?>
            <div class="alert alert-success animate-fade">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger animate-fade">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- ═══════ PLAN DISTRIBUTION & EXPIRY MONITORING ═══════ -->
        <div style="margin-bottom: 0.6rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <h3 style="font-size: 0.85rem; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; gap: 0.4rem;">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                Plan Distribution &amp; Expiry Overview
            </h3>
            <span style="font-size: 0.75rem; color: var(--gray-400); font-weight: 500;">Click any card to instantly filter users</span>
        </div>
        <div class="stats-row animate-fade d1" style="grid-template-columns: repeat(5, 1fr);">
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card">
                <span class="label">Total Accounts</span>
                <span class="value"><?php echo $totalUsers; ?></span>
                <span class="sublabel">All registered users</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'paid')); ?>" style="text-decoration:none;color:inherit;" class="stat-card green">
                <span class="label">Paid Subscribers</span>
                <span class="value" style="color:var(--green-600);"><?php echo $paidSubscribersCount; ?></span>
                <span class="sublabel">Active paid plans</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'expiring_soon')); ?>" style="text-decoration:none;color:inherit;" class="stat-card" style="border-color:var(--amber-300);background:linear-gradient(135deg, #FFFBEB 0%, var(--rx-white) 100%);">
                <span class="label" style="color:var(--amber-800);">⚠️ Expiring Soon</span>
                <span class="value" style="color:var(--amber-600);"><?php echo $expiringSoonCount; ?></span>
                <span class="sublabel">Within next 7 days</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'expired')); ?>" style="text-decoration:none;color:inherit;" class="stat-card" style="border-color:var(--red-300);background:linear-gradient(135deg, #FEF2F2 0%, var(--rx-white) 100%);">
                <span class="label" style="color:var(--red-700);">● Expired</span>
                <span class="value" style="color:var(--red-600);"><?php echo $expiredCount; ?></span>
                <span class="sublabel">Action needed</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Free Trial', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card">
                <span class="label">No paid plan</span>
                <span class="value"><?php echo $freePlan; ?></span>
                <span class="sublabel">Awaiting purchase or legacy access</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Starter', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card" style="border-color:var(--amber-200);">
                <span class="label" style="color:var(--amber-700);">Starter (₹<?php echo $planMonthlyPrice; ?>/m)</span>
                <span class="value" style="color:var(--amber-600);"><?php echo $starter; ?></span>
                <span class="sublabel">Monthly standard</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Individual', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card blue">
                <span class="label">Individual (₹<?php echo $planYearlyPrice; ?>/y)</span>
                <span class="value"><?php echo $individual; ?></span>
                <span class="sublabel">Yearly standard</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Pro_Monthly', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card" style="border-color:var(--rx-ice-blue);background:linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);">
                <span class="label" style="color:var(--rx-deep-blue);">🤖 Pro Monthly</span>
                <span class="value" style="color:var(--rx-deep-blue);"><?php echo $proMonthly; ?></span>
                <span class="sublabel">₹<?php echo $planProMonthlyPrice; ?>/m with AI Reply</span>
            </a>
            <a href="<?= htmlspecialchars(getPaymentsPageUrl(1, '', 'Pro_Quarterly', '')) ?>" style="text-decoration:none;color:inherit;" class="stat-card">
                <span class="label">Pro Quarterly</span>
                <span class="value"><?= $proQuarterly ?></span>
                <span class="sublabel">₹<?= htmlspecialchars((string)$planProQuarterlyPrice) ?>/3 months with AI Reply</span>
            </a>
            <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Pro_Yearly', '')); ?>" style="text-decoration:none;color:inherit;" class="stat-card" style="border-color:var(--rx-soft-blue);background:linear-gradient(135deg, var(--rx-ice-blue) 0%, var(--rx-white) 100%);">
                <span class="label" style="color:var(--rx-deep-blue);">⚡ Pro Yearly</span>
                <span class="value" style="color:var(--rx-deep-blue);"><?php echo $proYearly; ?></span>
                <span class="sublabel">₹<?php echo $planProYearlyPrice; ?>/y with AI Reply</span>
            </a>
        </div>

        <!-- ═══════ PENDING UPGRADE REQUESTS ═══════ -->
        <?php if (!empty($pendingRequests)): ?>
        <div class="card animate-fade d2" style="margin-bottom: 2rem; border-color: var(--amber-400); box-shadow: 0 4px 15px rgba(251,188,5,0.15);">
            <div class="card-header" style="background: var(--amber-50); border-bottom: 1px solid var(--amber-200);">
                <div>
                    <h3 style="color: var(--amber-800);">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--amber-600)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                        Pending Plan Upgrade Requests
                    </h3>
                    <p style="color: var(--amber-700);">Users requesting to upgrade to Starter or Individual plans.</p>
                </div>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>User ID / Name</th>
                            <th>Email</th>
                            <th>Requested Plan</th>
                            <th>Current Plan</th>
                            <th>Request Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingRequests as $req): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600;color:var(--gray-900);">ID #<?php echo $req['user_id']; ?> - <?php echo htmlspecialchars($req['user_name']); ?></div>
                            </td>
                            <td style="color:var(--gray-500);"><?php echo htmlspecialchars($req['user_email']); ?></td>
                            <td>
                                <span class="badge badge-starter"><?php echo htmlspecialchars($req['requested_plan']); ?></span>
                            </td>
                            <td>
                                <span class="badge badge-free"><?php echo htmlspecialchars($req['current_plan'] ?: 'Free Trial'); ?></span>
                            </td>
                            <td style="color:var(--gray-500);font-size:.82rem;"><?php echo date('d M Y H:i', strtotime($req['created_at'])); ?></td>
                            <td>
                                <div class="plan-actions">
                                    <form method="POST" style="display:inline;">
                                        <?php echo Csrf::inputField(); ?>
                                        <input type="hidden" name="action" value="approve_upgrade">
                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                        <button type="submit" class="btn-xs primary" style="background:var(--green-gradient);">Approve</button>
                                    </form>
                                    <button class="btn-xs danger" onclick="rejectUpgrade(<?php echo $req['id']; ?>)">Reject</button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php endif; ?>

        <!-- ═══════ USER SUBSCRIPTION TABLE (THEN SHOW USERS) ═══════ -->
        <div class="card animate-fade d2" style="margin-bottom: 2rem;">
            <div class="card-header">
                <div>
                    <h3>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        User Subscription Plans
                    </h3>
                    <p>Manage plan type, status, and expiry for each user.</p>
                </div>
            </div>
            <!-- Search & Quick Filters -->
            <div style="padding: 0.85rem 1.5rem; background: var(--gray-50); border-bottom: 1px solid var(--gray-100); display: flex; flex-direction: column; gap: 0.75rem;">
                <!-- Quick Filter Tabs -->
                <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; align-items: center;">
                    <span style="font-size: 0.72rem; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.05em; margin-right: 0.25rem;">Quick Filters:</span>
                    <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', '')); ?>" style="text-decoration:none;font-size:0.75rem;padding:0.25rem 0.65rem;border-radius:20px;border:1px solid <?php echo (empty($filterStatus) && empty($filterPlan)) ? 'var(--green-500);background:var(--green-500);color:#fff;font-weight:700;' : 'var(--gray-200);background:#fff;color:var(--gray-700);'; ?>">All Users (<?php echo $totalUsers; ?>)</a>
                    <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'paid')); ?>" style="text-decoration:none;font-size:0.75rem;padding:0.25rem 0.65rem;border-radius:20px;border:1px solid <?php echo ($filterStatus === 'paid') ? 'var(--green-600);background:var(--green-600);color:#fff;font-weight:700;' : 'var(--green-200);background:var(--green-50);color:var(--green-700);font-weight:600;'; ?>">Paid Subscribers (<?php echo $paidSubscribersCount; ?>)</a>
                    <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'expiring_soon')); ?>" style="text-decoration:none;font-size:0.75rem;padding:0.25rem 0.65rem;border-radius:20px;border:1px solid <?php echo ($filterStatus === 'expiring_soon') ? 'var(--amber-600);background:var(--amber-600);color:#fff;font-weight:700;' : 'var(--amber-200);background:var(--amber-50);color:var(--amber-800);font-weight:600;'; ?>">⚠️ Expiring Soon (<?php echo $expiringSoonCount; ?>)</a>
                    <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', '', 'expired')); ?>" style="text-decoration:none;font-size:0.75rem;padding:0.25rem 0.65rem;border-radius:20px;border:1px solid <?php echo ($filterStatus === 'expired') ? 'var(--red-600);background:var(--red-600);color:#fff;font-weight:700;' : 'var(--red-200);background:var(--red-50);color:var(--red-700);font-weight:600;'; ?>">● Expired (<?php echo $expiredCount; ?>)</a>
                    <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1, '', 'Free Trial', '')); ?>" style="text-decoration:none;font-size:0.75rem;padding:0.25rem 0.65rem;border-radius:20px;border:1px solid <?php echo ($filterPlan === 'Free Trial') ? 'var(--gray-700);background:var(--gray-700);color:#fff;font-weight:700;' : 'var(--gray-200);background:#fff;color:var(--gray-600);'; ?>">Free Trial (<?php echo $freePlan; ?>)</a>
                </div>

                <form method="GET" action="index.php" style="display: flex; gap: 0.75rem; width: 100%; align-items: center; flex-wrap: wrap; margin: 0;">
                    <input type="hidden" name="route" value="admin/payments">
                    <?php if (!empty($txSearch)): ?><input type="hidden" name="tx_search" value="<?php echo htmlspecialchars($txSearch); ?>"><?php endif; ?>
                    <?php if (!empty($txStatus)): ?><input type="hidden" name="tx_status" value="<?php echo htmlspecialchars($txStatus); ?>"><?php endif; ?>
                    <?php if (!empty($txPlan)): ?><input type="hidden" name="tx_plan" value="<?php echo htmlspecialchars($txPlan); ?>"><?php endif; ?>
                    <?php if (!empty($txDate)): ?><input type="hidden" name="tx_date" value="<?php echo htmlspecialchars($txDate); ?>"><?php endif; ?>
                    <?php if (isset($_GET['tx_page'])): ?><input type="hidden" name="tx_page" value="<?php echo (int)$_GET['tx_page']; ?>"><?php endif; ?>

                    <input type="text" name="search" class="form-control" placeholder="Search by name or email..." value="<?php echo htmlspecialchars($search); ?>" style="flex: 1; min-width: 200px; padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; height: 38px;">
                    
                    <select name="filter_plan" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; color: var(--gray-700); background: var(--white); outline: none; height: 38px; width: auto; font-family: inherit;">
                        <option value="">All Plans</option>
                        <option value="Unpaid" <?= $filterPlan === 'Unpaid' ? 'selected' : '' ?>>Awaiting payment</option>
                        <option value="Free Trial" <?php echo ($filterPlan === 'Free Trial') ? 'selected' : ''; ?>>Legacy access</option>
                        <option value="Starter" <?php echo ($filterPlan === 'Starter') ? 'selected' : ''; ?>>Starter (₹<?php echo $planMonthlyPrice; ?>/mo)</option>
                        <option value="Standard_Quarterly" <?php echo ($filterPlan === 'Standard_Quarterly') ? 'selected' : ''; ?>>Standard 3 Months (₹<?php echo $planQuarterlyPrice; ?>/3mo)</option>
                        <option value="Individual" <?php echo ($filterPlan === 'Individual') ? 'selected' : ''; ?>>Individual (₹<?php echo $planYearlyPrice; ?>/yr)</option>
                        <option value="Pro_Monthly" <?php echo ($filterPlan === 'Pro_Monthly') ? 'selected' : ''; ?>>Pro Monthly (₹<?php echo $planProMonthlyPrice; ?>/mo)</option>
                        <option value="Pro_Quarterly" <?php echo ($filterPlan === 'Pro_Quarterly') ? 'selected' : ''; ?>>Pro 3 Months (₹<?php echo $planProQuarterlyPrice; ?>/3mo)</option>
                        <option value="Pro_Yearly" <?php echo ($filterPlan === 'Pro_Yearly') ? 'selected' : ''; ?>>Pro Yearly (₹<?php echo $planProYearlyPrice; ?>/yr)</option>
                    </select>

                    <select name="filter_status" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; color: var(--gray-700); background: var(--white); outline: none; height: 38px; width: auto; font-family: inherit;">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo ($filterStatus === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="paid" <?php echo ($filterStatus === 'paid') ? 'selected' : ''; ?>>Paid Only</option>
                        <option value="expiring_soon" <?php echo ($filterStatus === 'expiring_soon') ? 'selected' : ''; ?>>Expiring Soon (<= 7d)</option>
                        <option value="expired" <?php echo ($filterStatus === 'expired') ? 'selected' : ''; ?>>Expired</option>
                        <option value="inactive" <?php echo ($filterStatus === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                    </select>

                    <button type="submit" class="btn-xs primary" style="padding: 0.5rem 1rem; height: 38px; border-radius: 8px; font-weight: 600;">Filter</button>
                    <?php if (!empty($search) || !empty($filterPlan) || !empty($filterStatus)): ?>
                        <a href="<?php echo htmlspecialchars($clearUserUrl); ?>" class="btn-xs" style="text-decoration: none; display: inline-flex; align-items: center; height: 38px; padding: 0 1rem; border-radius: 8px; background: var(--white); border: 1px solid var(--gray-200); color: var(--gray-700);">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Plan</th>
                            <th>Status</th>
                            <th>Expires / Countdown</th>
                            <th style="min-width: 170px;">Actions &amp; Plan Management</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pagedUsers)): ?>
                            <tr><td colspan="6" style="text-align:center;color:var(--gray-400);padding:2rem;">No registered users found matching the filter criteria.</td></tr>
                        <?php else: ?>
                            <?php foreach ($pagedUsers as $user): 
                                $plan       = $user['payment_plan'] ?? 'Free Trial';
                                $planStatus = $user['plan_status'] ?? 'active';
                                $expiresAt  = $user['plan_expires_at'] ?? null;
                                $isLifetime = in_array($plan, ['Standard_Lifetime', 'Pro_Lifetime']);
                                $now        = time();
                                $expTs      = $expiresAt ? strtotime($expiresAt) : null;
                                $isExpired  = (!$isLifetime && $expTs && $expTs < $now);

                                // Badge class
                                $planBadgeClass = 'badge-free';
                                if ($plan === 'Starter')            $planBadgeClass = 'badge-starter';
                                elseif ($plan === 'Individual')     $planBadgeClass = 'badge-indiv';
                                elseif ($plan === 'Pro_Monthly')    $planBadgeClass = 'badge-pro-monthly';
                                elseif ($plan === 'Pro_Yearly')     $planBadgeClass = 'badge-pro-yearly';
                                elseif ($isLifetime)                $planBadgeClass = 'badge-agency';

                                $statusBadgeClass = ($planStatus === 'active' && !$isExpired) ? 'badge-active' : ($isExpired ? 'badge-expired' : 'badge-inactive');
                                $statusLabel = $isExpired ? 'Expired' : ucfirst($planStatus);

                                $expiryInput = $expiresAt ? date('Y-m-d\TH:i', strtotime($expiresAt)) : '';
                                
                                // Days calculation
                                $diffDays = null;
                                if ($expTs) {
                                    $diffDays = (int)ceil(($expTs - $now) / 86400);
                                }
                            ?>
                            <tr id="user-row-<?php echo $user['id']; ?>">
                                <td>
                                    <div style="display:flex;align-items:center;gap:.5rem;">
                                        <div style="width:30px;height:30px;border-radius:50%;background:var(--green-gradient);display:flex;align-items:center;justify-content:center;font-size:.65rem;font-weight:700;color:var(--rx-white);flex-shrink:0;"><?php echo strtoupper(substr($user['name'], 0, 1)); ?></div>
                                        <div>
                                            <div style="font-weight:600;color:var(--gray-900);font-size:.84rem;"><?php echo htmlspecialchars($user['name']); ?></div>
                                            <div style="font-size:.72rem;color:var(--gray-400);">ID #<?php echo $user['id']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--gray-500);"><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php 
                                        $displayPlanName = htmlspecialchars($plan);
                                        if ($plan === 'Pro_Monthly') $displayPlanName = 'Pro Monthly 🤖';
                                        elseif ($plan === 'Pro_Yearly') $displayPlanName = 'Pro Yearly ⚡';
                                    ?>
                                    <span class="badge <?php echo $planBadgeClass; ?>" style="cursor:pointer;" title="Click to edit plan" onclick="openPlanModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['name'])); ?>', '<?php echo htmlspecialchars(addslashes($user['email'])); ?>', '<?php echo htmlspecialchars($plan); ?>', '<?php echo $planStatus; ?>', '<?php echo $expiryInput; ?>')">
                                        <?php echo $displayPlanName; ?>
                                    </span>
                                </td>
                                <td><span class="badge <?php echo $statusBadgeClass; ?>"><?php echo $statusLabel; ?></span></td>
                                <td>
                                    <?php if ($isLifetime): ?>
                                        <span class="badge" style="background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);font-size:0.75rem;font-weight:700;">∞ Lifetime</span>
                                    <?php elseif ($expiresAt && $isExpired): ?>
                                        <div style="display:flex;flex-direction:column;gap:2px;">
                                            <span class="badge" style="background:#FEE2E2;color:#991B1B;border:1px solid #FECACA;font-size:0.72rem;display:inline-flex;align-items:center;gap:3px;width:fit-content;font-weight:700;">● Expired (<?php echo abs($diffDays); ?>d ago)</span>
                                            <span style="font-size:0.72rem;color:var(--gray-500);"><?php echo date('d M Y', strtotime($expiresAt)); ?></span>
                                        </div>
                                    <?php elseif ($expiresAt && $diffDays === 0): ?>
                                        <div style="display:flex;flex-direction:column;gap:2px;">
                                            <span class="badge" style="background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;font-size:0.72rem;font-weight:700;display:inline-flex;align-items:center;gap:3px;width:fit-content;">⚠️ Expires Today</span>
                                            <span style="font-size:0.72rem;color:var(--gray-500);"><?php echo date('d M Y, H:i', strtotime($expiresAt)); ?></span>
                                        </div>
                                    <?php elseif ($expiresAt && $diffDays > 0 && $diffDays <= 7): ?>
                                        <div style="display:flex;flex-direction:column;gap:2px;">
                                            <span class="badge" style="background:#FFFBEB;color:#B45309;border:1px solid #FDE68A;font-size:0.72rem;font-weight:700;display:inline-flex;align-items:center;gap:3px;width:fit-content;">⚠️ <?php echo $diffDays; ?>d remaining</span>
                                            <span style="font-size:0.72rem;color:var(--gray-500);"><?php echo date('d M Y', strtotime($expiresAt)); ?></span>
                                        </div>
                                    <?php elseif ($expiresAt && $diffDays > 7): ?>
                                        <div style="display:flex;flex-direction:column;gap:2px;">
                                            <span style="font-weight:600;color:var(--gray-800);font-size:0.8rem;"><?php echo date('d M Y', strtotime($expiresAt)); ?></span>
                                            <span style="font-size:0.72rem;color:var(--green-600);font-weight:600;"><?php echo $diffDays; ?> days left</span>
                                        </div>
                                    <?php else: ?>
                                        <span style="color:var(--gray-400);font-size:0.8rem;">— No expiry set</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="actions-cell">
                                        <!-- Prominent Edit Plan Button -->
                                        <button type="button" class="btn-xs" style="background:var(--green-50);border:1px solid var(--green-300);color:var(--green-700);font-weight:700;display:inline-flex;align-items:center;gap:4px;padding:4px 8px;border-radius:6px;cursor:pointer;" title="Edit Plan and Expiry" onclick="openPlanModal(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['name'])); ?>', '<?php echo htmlspecialchars(addslashes($user['email'])); ?>', '<?php echo htmlspecialchars($plan); ?>', '<?php echo $planStatus; ?>', '<?php echo $expiryInput; ?>')">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                            Edit Plan
                                        </button>

                                        <!-- Quick +30 Days Extend -->
                                        <button type="button" class="btn-xs" style="background:var(--rx-cloud-white);border:1px solid var(--rx-soft-blue);color:var(--rx-deep-blue);font-weight:700;padding:4px 8px;border-radius:6px;cursor:pointer;" title="Quick Extend by 30 Days" onclick="quickExtendUserPlan(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['name'])); ?>', '<?php echo htmlspecialchars(addslashes($user['email'])); ?>', '<?php echo htmlspecialchars($plan); ?>', '<?php echo $planStatus; ?>', '<?php echo $expiryInput; ?>', 30)">
                                            +30d
                                        </button>

                                        <?php if ($user['id'] !== (int)($_SESSION['user']['id'] ?? 0)): ?>
                                            <a href="index.php?route=admin/user-detail&id=<?php echo $user['id']; ?>" class="btn-icon" style="background:var(--blue-50);border-color:var(--blue-100);color:var(--blue-500); width:28px; height:28px;" title="View User Detail">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <strong><?php echo ($totalMatchingUsers > 0) ? ($offset + 1) : 0; ?></strong> to <strong><?php echo min($offset + $perPage, $totalMatchingUsers); ?></strong> of <strong><?php echo $totalMatchingUsers; ?></strong> accounts
                </div>
                <div class="pagination-nav">
                    <?php if ($page > 1): ?>
                        <a href="<?php echo htmlspecialchars(getPaymentsPageUrl($page - 1)); ?>" class="page-btn">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="page-btn disabled">&laquo; Prev</span>
                    <?php endif; ?>

                    <?php 
                    $startP = max(1, $page - 2);
                    $endP   = min($totalPages, $page + 2);
                    if ($startP > 1): ?>
                        <a href="<?php echo htmlspecialchars(getPaymentsPageUrl(1)); ?>" class="page-btn">1</a>
                        <?php if ($startP > 2): ?><span style="padding:0 4px;color:var(--gray-400);">...</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $startP; $p <= $endP; $p++): ?>
                        <a href="<?php echo htmlspecialchars(getPaymentsPageUrl($p)); ?>" class="page-btn <?php echo ($p === $page) ? 'active' : ''; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($endP < $totalPages): ?>
                        <?php if ($endP < $totalPages - 1): ?><span style="padding:0 4px;color:var(--gray-400);">...</span><?php endif; ?>
                        <a href="<?php echo htmlspecialchars(getPaymentsPageUrl($totalPages)); ?>" class="page-btn"><?php echo $totalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?php echo htmlspecialchars(getPaymentsPageUrl($page + 1)); ?>" class="page-btn">Next &raquo;</a>
                    <?php else: ?>
                        <span class="page-btn disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

<!-- ═══════ GATEWAY TRANSACTIONS TABLE (BOTTOM) ═══════ -->
        <div class="card animate-fade d2" style="margin-bottom: 2rem;">
            <div class="card-header">
                <div>
                    <h3>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>
                        WebPress Pay Gateway Transactions
                    </h3>
                    <p>Real-time log of instant UPI payment orders, UTR references, and fulfillment statuses.</p>
                </div>
                <span class="badge badge-starter" style="font-size:0.75rem;"><?php echo number_format($totalTransactionsCount); ?> total records</span>
            </div>

            <!-- Transaction Search & Filters -->
            <div style="padding: 1rem 1.5rem; background: var(--gray-50); border-bottom: 1px solid var(--gray-100);">
                <form method="GET" action="index.php" style="display: flex; gap: 0.75rem; width: 100%; align-items: center; flex-wrap: wrap; margin: 0;">
                    <input type="hidden" name="route" value="admin/payments">
                    <?php if (!empty($search)): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
                    <?php if (!empty($filterPlan)): ?><input type="hidden" name="filter_plan" value="<?php echo htmlspecialchars($filterPlan); ?>"><?php endif; ?>
                    <?php if (!empty($filterStatus)): ?><input type="hidden" name="filter_status" value="<?php echo htmlspecialchars($filterStatus); ?>"><?php endif; ?>
                    <?php if (isset($_GET['page'])): ?><input type="hidden" name="page" value="<?php echo (int)$_GET['page']; ?>"><?php endif; ?>

                    <input type="text" name="tx_search" class="form-control" placeholder="Search by Order ID, UTR, Name, Email, Phone..." value="<?php echo htmlspecialchars($txSearch); ?>" style="flex: 1; min-width: 220px; padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; height: 38px;">

                    <select name="tx_status" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; color: var(--gray-700); background: var(--white); outline: none; height: 38px; width: auto; font-family: inherit;">
                        <option value="">All Statuses</option>
                        <option value="completed" <?php echo ($txStatus === 'completed') ? 'selected' : ''; ?>>Completed</option>
                        <option value="pending" <?php echo ($txStatus === 'pending') ? 'selected' : ''; ?>>Pending</option>
                        <option value="failed" <?php echo ($txStatus === 'failed') ? 'selected' : ''; ?>>Failed</option>
                        <option value="cancelled" <?php echo ($txStatus === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                    </select>

                    <select name="tx_plan" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; color: var(--gray-700); background: var(--white); outline: none; height: 38px; width: auto; font-family: inherit;">
                        <option value="">All Plans</option>
                        <option value="Starter" <?php echo ($txPlan === 'Starter') ? 'selected' : ''; ?>>Starter (₹<?php echo $planMonthlyPrice; ?>/mo)</option>
                        <option value="Standard_Quarterly" <?php echo ($txPlan === 'Standard_Quarterly') ? 'selected' : ''; ?>>Standard 3 Months (₹<?php echo $planQuarterlyPrice; ?>/3mo)</option>
                        <option value="Individual" <?php echo ($txPlan === 'Individual') ? 'selected' : ''; ?>>Individual (₹<?php echo $planYearlyPrice; ?>/yr)</option>
                        <option value="Pro_Monthly" <?php echo ($txPlan === 'Pro_Monthly') ? 'selected' : ''; ?>>Pro Monthly (₹<?php echo $planProMonthlyPrice; ?>/mo)</option>
                        <option value="Pro_Quarterly" <?php echo ($txPlan === 'Pro_Quarterly') ? 'selected' : ''; ?>>Pro 3 Months (₹<?php echo $planProQuarterlyPrice; ?>/3mo)</option>
                        <option value="Pro_Yearly" <?php echo ($txPlan === 'Pro_Yearly') ? 'selected' : ''; ?>>Pro Yearly (₹<?php echo $planProYearlyPrice; ?>/yr)</option>
                        <option value="Standard_Lifetime" <?php echo ($txPlan === 'Standard_Lifetime') ? 'selected' : ''; ?>>Standard Lifetime (₹<?php echo $planLifetimePrice; ?>)</option>
                        <option value="Pro_Lifetime" <?php echo ($txPlan === 'Pro_Lifetime') ? 'selected' : ''; ?>>Pro Lifetime (₹<?php echo $planProLifetimePrice; ?>)</option>
                    </select>

                    <select name="tx_date" onchange="this.form.submit()" style="padding: 0.45rem 0.75rem; border: 1px solid var(--gray-200); border-radius: 8px; font-size: 0.82rem; color: var(--gray-700); background: var(--white); outline: none; height: 38px; width: auto; font-family: inherit;">
                        <option value="">All Dates</option>
                        <option value="today" <?php echo ($txDate === 'today') ? 'selected' : ''; ?>>Today</option>
                        <option value="7days" <?php echo ($txDate === '7days') ? 'selected' : ''; ?>>Last 7 Days</option>
                        <option value="30days" <?php echo ($txDate === '30days') ? 'selected' : ''; ?>>Last 30 Days</option>
                        <option value="this_month" <?php echo ($txDate === 'this_month') ? 'selected' : ''; ?>>This Month</option>
                    </select>

                    <button type="submit" class="btn-xs primary" style="padding: 0.5rem 1rem; height: 38px; border-radius: 8px; font-weight: 600; cursor: pointer;">Filter</button>
                    <?php if (!empty($txSearch) || !empty($txStatus) || !empty($txPlan) || !empty($txDate)): ?>
                        <a href="<?php echo htmlspecialchars($clearTxUrl); ?>" class="btn-xs" style="text-decoration: none; display: inline-flex; align-items: center; height: 38px; padding: 0 1rem; border-radius: 8px; background: var(--white); border: 1px solid var(--gray-200); color: var(--gray-700);">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Customer / User</th>
                            <th>Plan</th>
                            <th>Amount</th>
                            <th>Bank UTR</th>
                            <th>Status</th>
                            <th>Date / Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($transactions)): ?>
                            <tr>
                                <td colspan="7" style="text-align:center;padding:2.5rem;color:var(--gray-400);">No gateway transactions matched your filter criteria.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($transactions as $tx): 
                                $txPlanName = $tx['plan'] ?? '';
                                $txPlanBadge = 'badge-starter';
                                if ($txPlanName === 'Free Trial') $txPlanBadge = 'badge-free';
                                elseif ($txPlanName === 'Individual') $txPlanBadge = 'badge-indiv';
                                elseif ($txPlanName === 'Pro_Monthly') $txPlanBadge = 'badge-pro-monthly';
                                elseif ($txPlanName === 'Pro_Yearly') $txPlanBadge = 'badge-pro-yearly';
                                elseif ($txPlanName === 'Agency') $txPlanBadge = 'badge-agency';

                                $txSt = strtolower($tx['status'] ?? 'pending');
                                $cleanOid = preg_replace('/^ORDER_RF_/i', '', $tx['order_id']);
                            ?>
                                <tr>
                                    <td>
                                        <div style="font-weight:600;color:var(--gray-900);display:flex;align-items:center;gap:0.35rem;flex-wrap:wrap;">
                                            <?php if (!empty($tx['active_user_id'])): ?>
                                                <a href="index.php?route=admin/user-detail&id=<?php echo (int)$tx['active_user_id']; ?>" style="color:var(--gray-900);text-decoration:none;">
                                                    <?php echo htmlspecialchars($tx['user_name'] ?? 'User #' . $tx['user_id']); ?>
                                                </a>
                                            <?php else: ?>
                                                <span style="color:var(--gray-700);"><?php echo htmlspecialchars($tx['user_name'] ?? 'User #' . $tx['user_id']); ?></span>
                                                <span class="badge" style="background:#FEE2E2;color:#991B1B;border:1px solid #FECACA;font-size:0.6rem;padding:0.1rem 0.4rem;border-radius:4px;font-weight:700;" title="User account has been deleted or closed">Deleted Account</span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:0.75rem;color:var(--gray-500);">
                                            <?php if (!empty($tx['user_email'])): ?>
                                                <?php echo htmlspecialchars($tx['user_email']); ?>
                                            <?php else: ?>
                                                <span style="color:var(--gray-400);font-style:italic;">No email on record</span>
                                            <?php endif; ?>
                                            <?php if (!empty($tx['user_phone'])): ?>
                                                &bull; <?php echo htmlspecialchars($tx['user_phone']); ?>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge <?php echo $txPlanBadge; ?>">
                                            <?php 
                                             if ($txPlanName === 'Pro_Monthly') echo 'Pro Monthly 🤖';
                                             elseif ($txPlanName === 'Pro_Yearly') echo 'Pro Yearly ⚡';
                                             else echo htmlspecialchars($txPlanName); 
                                            ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="font-weight:800;color:var(--gray-900);font-size:0.88rem;">₹<?php echo number_format((float)$tx['amount'], 2); ?></div>
                                        <?php if (!empty($tx['coupon_code'])): ?>
                                            <div style="font-size:0.7rem;color:var(--green-700);font-weight:600;">Coupon: <?php echo htmlspecialchars($tx['coupon_code']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($tx['utr'])): ?>
                                            <code style="font-size:0.8rem;color:var(--rx-deep-blue);font-weight:700;background:var(--rx-ice-blue);padding:3px 8px;border-radius:5px;border:1px solid var(--rx-ice-blue);"><?php echo htmlspecialchars($tx['utr']); ?></code>
                                        <?php else: ?>
                                            <span style="color:var(--gray-400);font-size:0.85rem;">—</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($txSt === 'completed'): ?>
                                            <span class="badge" style="background:var(--rx-ice-blue);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);">● Completed</span>
                                        <?php elseif ($txSt === 'pending'): ?>
                                            <span class="badge" style="background:var(--amber-100);color:var(--amber-800);border:1px solid var(--amber-200);display:inline-block;">● Pending</span>
                                        <?php elseif ($txSt === 'failed'): ?>
                                            <span class="badge" style="background:var(--red-100);color:var(--red-700);border:1px solid var(--red-200);">● Failed</span>
                                        <?php elseif ($txSt === 'cancelled'): ?>
                                            <span class="badge" style="background:var(--gray-100);color:var(--gray-600);border:1px solid var(--gray-200);">● Cancelled</span>
                                        <?php else: ?>
                                            <span class="badge badge-expired">● <?php echo htmlspecialchars(ucfirst($txSt)); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="color:var(--gray-500);font-size:.82rem;">
                                        <?php echo date('d M Y, H:i', strtotime($tx['created_at'])); ?>
                                    </td>
                                    <td>
                                        <div style="display:flex;gap:4px;align-items:center;flex-wrap:wrap;">
                                            <?php if ($txSt === 'pending'): ?>
                                                <?php if (($tx['gateway'] ?? '') === 'manual_upi'): ?>
                                                    <a href="index.php?route=admin/manual-upi&search=<?php echo urlencode($tx['order_id']); ?>" style="font-size:0.7rem;padding:3px 7px;background:#FFFBEB;color:#B45309;border:1px solid #FDE68A;border-radius:5px;text-decoration:none;font-weight:600;display:inline-flex;align-items:center;gap:3px;" title="Review manually in Manual UPI Payments">
                                                        Review &rarr;
                                                    </a>
                                                <?php else: ?>
                                                    <form method="POST" style="display:inline;margin:0;">
                                                        <?php echo Csrf::renderToken(); ?>
                                                        <input type="hidden" name="action" value="verify_gateway_order">
                                                        <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($tx['order_id']); ?>">
                                                        <button type="submit" style="font-size:0.7rem;padding:3px 8px;background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);border-radius:5px;cursor:pointer;font-weight:700;display:inline-flex;align-items:center;gap:3px;" title="Verify and mark transaction Completed">
                                                            <i class="fa-solid fa-check"></i> Verify
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <form method="POST" style="display:inline;margin:0;">
                                                    <?php echo Csrf::renderToken(); ?>
                                                    <input type="hidden" name="action" value="cancel_pending_order">
                                                    <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($tx['order_id']); ?>">
                                                    <button type="submit" onclick="return confirm('Cancel this pending transaction and mark it as Failed?');" style="font-size:0.7rem;padding:3px 8px;background:#FEF2F2;color:#B91C1C;border:1px solid #FECACA;border-radius:5px;cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:3px;" title="Cancel and mark as Failed">
                                                        <i class="fa-solid fa-xmark"></i> Cancel
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="POST" style="display:inline;margin:0;">
                                                <?php echo Csrf::renderToken(); ?>
                                                <input type="hidden" name="action" value="delete_transaction">
                                                <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($tx['order_id']); ?>">
                                                <button type="submit" onclick="return confirm('Are you sure you want to permanently delete transaction #<?php echo htmlspecialchars(addslashes($cleanOid)); ?>?');" style="font-size:0.7rem;padding:3px 8px;background:#FFF1F2;color:#DC2626;border:1px solid #FECDD3;border-radius:5px;cursor:pointer;font-weight:600;display:inline-flex;align-items:center;gap:3px;" title="Delete transaction">
                                                    <i class="fa-solid fa-trash"></i> Delete
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Transaction Pagination -->
            <?php if ($txTotalPages > 1): ?>
            <div class="pagination-container">
                <div class="pagination-info">
                    Showing <strong><?php echo ($totalTransactionsCount > 0) ? ($txOffset + 1) : 0; ?></strong> to <strong><?php echo min($txOffset + $txPerPage, $totalTransactionsCount); ?></strong> of <strong><?php echo $totalTransactionsCount; ?></strong> transactions
                </div>
                <div class="pagination-nav">
                    <?php if ($txPage > 1): ?>
                        <a href="<?php echo htmlspecialchars(getTxPageUrl($txPage - 1)); ?>" class="page-btn">&laquo; Prev</a>
                    <?php else: ?>
                        <span class="page-btn disabled">&laquo; Prev</span>
                    <?php endif; ?>

                    <?php 
                    $startTxP = max(1, $txPage - 2);
                    $endTxP   = min($txTotalPages, $txPage + 2);
                    if ($startTxP > 1): ?>
                        <a href="<?php echo htmlspecialchars(getTxPageUrl(1)); ?>" class="page-btn">1</a>
                        <?php if ($startTxP > 2): ?><span style="padding:0 4px;color:var(--gray-400);">...</span><?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $startTxP; $p <= $endTxP; $p++): ?>
                        <a href="<?php echo htmlspecialchars(getTxPageUrl($p)); ?>" class="page-btn <?php echo ($p === $txPage) ? 'active' : ''; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($endTxP < $txTotalPages): ?>
                        <?php if ($endTxP < $txTotalPages - 1): ?><span style="padding:0 4px;color:var(--gray-400);">...</span><?php endif; ?>
                        <a href="<?php echo htmlspecialchars(getTxPageUrl($txTotalPages)); ?>" class="page-btn"><?php echo $txTotalPages; ?></a>
                    <?php endif; ?>

                    <?php if ($txPage < $txTotalPages): ?>
                        <a href="<?php echo htmlspecialchars(getTxPageUrl($txPage + 1)); ?>" class="page-btn">Next &raquo;</a>
                    <?php else: ?>
                        <span class="page-btn disabled">Next &raquo;</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>

    </main>
</div>

<!-- ═══════ EDIT PLAN MODAL ═══════ -->
<div class="modal-overlay" id="planModal">
    <div class="modal" style="max-width: 520px;">
        <button class="modal-close" onclick="closePlanModal()">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>
        <h2>Edit Subscription Plan</h2>
        <p style="margin-bottom:0.75rem;">Modify plan tier, active status, and expiration date.</p>

        <!-- User Summary Banner -->
        <div style="background:var(--gray-50);border:1px solid var(--gray-200);border-radius:8px;padding:0.65rem 0.85rem;margin-bottom:1rem;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;">
            <div>
                <div style="font-weight:700;color:var(--gray-900);font-size:0.88rem;" id="modalUserName">User Name</div>
                <div style="font-size:0.75rem;color:var(--gray-500);" id="modalUserEmail">user@example.com</div>
            </div>
            <div style="text-align:right;">
                <span class="badge" id="modalCurrentBadge" style="font-size:0.72rem;">Current Plan</span>
                <div style="font-size:0.7rem;color:var(--gray-500);margin-top:2px;" id="modalCurrentExpiryText">Expiry: —</div>
            </div>
        </div>

        <form method="POST" id="planForm">
            <?php echo Csrf::inputField(); ?>
            <input type="hidden" name="action" value="update_user_plan">
            <input type="hidden" name="user_id" id="modalUserId">

            <div class="form-group">
                <label>Plan Type</label>
                <select name="payment_plan" id="modalPlan" onchange="onModalPlanChange(this.value)">
                    <option value="Unpaid">Awaiting payment</option>
                    <option value="Free Trial">Legacy access</option>
                    <option value="Starter"><?php echo htmlspecialchars($planMonthlyName); ?> (₹<?php echo htmlspecialchars($planMonthlyPrice); ?>/mo)</option>
                    <option value="Standard_Quarterly"><?php echo htmlspecialchars($planQuarterlyName); ?> (₹<?php echo htmlspecialchars($planQuarterlyPrice); ?>/3mo)</option>
                    <option value="Individual"><?php echo htmlspecialchars($planYearlyName); ?> (₹<?php echo htmlspecialchars($planYearlyPrice); ?>/yr)</option>
                    <option value="Pro_Monthly"><?php echo htmlspecialchars($planProMonthlyName); ?> (₹<?php echo htmlspecialchars($planProMonthlyPrice); ?>/mo) - With AI Reply</option>
                    <option value="Pro_Quarterly"><?php echo htmlspecialchars($planProQuarterlyName); ?> (₹<?php echo htmlspecialchars($planProQuarterlyPrice); ?>/3mo) - With AI Reply</option>
                    <option value="Pro_Yearly"><?php echo htmlspecialchars($planProYearlyName); ?> (₹<?php echo htmlspecialchars($planProYearlyPrice); ?>/yr) - With AI Reply</option>
                    <option value="Standard_Lifetime"><?php echo htmlspecialchars($planLifetimeName); ?> (₹<?php echo htmlspecialchars($planLifetimePrice); ?> one-time)</option>
                    <option value="Pro_Lifetime"><?php echo htmlspecialchars($planProLifetimeName); ?> (₹<?php echo htmlspecialchars($planProLifetimePrice); ?> one-time) - With AI Reply</option>
                </select>
            </div>

            <div class="form-group">
                <label>Plan Status</label>
                <select name="plan_status" id="modalStatus">
                    <option value="active">Active</option>
                    <option value="inactive">Inactive / Disabled</option>
                    <option value="expired">Expired</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0.4rem;">
                <div style="display:flex;justify-content:space-between;align-items:center;">
                    <label>Plan Expiry Date &amp; Time</label>
                    <label style="font-size:0.7rem;font-weight:600;color:var(--green-700);cursor:pointer;text-transform:none;letter-spacing:normal;">
                        <input type="checkbox" id="modalExtendExisting" style="vertical-align:middle;margin-right:3px;"> Add onto existing future expiry
                    </label>
                </div>
                <input type="datetime-local" name="plan_expires_at" id="modalExpiry">
            </div>

            <!-- Quick Expiry Buttons -->
            <div style="margin-bottom:1.25rem;">
                <div style="font-size:0.7rem;font-weight:700;color:var(--gray-400);text-transform:uppercase;letter-spacing:0.04em;margin-bottom:4px;">Quick Expiry Shortcuts:</div>
                <div style="display:flex;gap:0.35rem;flex-wrap:wrap;">
                    <button type="button" class="btn-xs" onclick="setExpiry(3)">+3d (Trial)</button>
                    <button type="button" class="btn-xs" style="background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);font-weight:700;" onclick="setExpiry(30)">+30d (1 Mo)</button>
                    <button type="button" class="btn-xs" style="background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);font-weight:700;" onclick="setExpiry(90)">+90d (3 Mo)</button>
                    <button type="button" class="btn-xs" style="background:#FEF3C7;color:#92400E;border:1px solid #FDE68A;font-weight:700;" onclick="setExpiry(365)">+1 Year</button>
                    <button type="button" class="btn-xs" style="background:var(--rx-cloud-white);color:var(--rx-deep-blue);border:1px solid var(--rx-ice-blue);font-weight:700;" onclick="setLifetime()">∞ Lifetime</button>
                    <button type="button" class="btn-xs danger" onclick="clearExpiry()">Clear</button>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn-modal cancel" onclick="closePlanModal()">Cancel</button>
                <button type="submit" class="btn-modal save">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
let currentUserCurrentExpiry = '';

function openPlanModal(userId, name, email, plan, status, expiry) {
    document.getElementById('modalUserId').value = userId;
    document.getElementById('modalUserName').textContent = name + ' (ID #' + userId + ')';
    document.getElementById('modalUserEmail').textContent = email || 'No email on record';
    const planSelect = document.getElementById('modalPlan');
    const legacyOption = planSelect.querySelector('option[value="Free Trial"]');
    const legacy = plan === 'Free Trial' || plan === 'Free Plan';
    legacyOption.hidden = !legacy;
    legacyOption.disabled = !legacy;
    planSelect.value = legacy ? 'Free Trial' : plan;
    document.getElementById('modalStatus').value = status;
    document.getElementById('modalExpiry').value = expiry;
    currentUserCurrentExpiry = expiry;

    // Set badge
    const badge = document.getElementById('modalCurrentBadge');
    badge.textContent = plan;
    badge.className = 'badge';
    if (plan === 'Starter') badge.classList.add('badge-starter');
    else if (plan === 'Individual') badge.classList.add('badge-indiv');
    else if (plan === 'Pro_Monthly') badge.classList.add('badge-pro-monthly');
    else if (plan === 'Pro_Yearly') badge.classList.add('badge-pro-yearly');
    else badge.classList.add('badge-free');

    const expText = document.getElementById('modalCurrentExpiryText');
    if (plan && plan.includes('Lifetime')) {
        expText.textContent = 'Expiry: Lifetime';
    } else if (expiry) {
        const expDate = new Date(expiry);
        expText.textContent = 'Expires: ' + expDate.toLocaleDateString();
    } else {
        expText.textContent = 'Expires: No date set';
    }

    document.getElementById('planModal').classList.add('open');
}

function closePlanModal() {
    document.getElementById('planModal').classList.remove('open');
}

function setExpiry(days, months = 0) {
    let baseDate = new Date();
    const extendExisting = document.getElementById('modalExtendExisting').checked;
    if (extendExisting && currentUserCurrentExpiry) {
        const parsed = new Date(currentUserCurrentExpiry);
        if (!isNaN(parsed.getTime()) && parsed > baseDate) {
            baseDate = parsed;
        }
    }
    if (months) {
        const day = baseDate.getDate();
        baseDate.setDate(1);
        baseDate.setMonth(baseDate.getMonth() + months);
        baseDate.setDate(Math.min(day, new Date(baseDate.getFullYear(), baseDate.getMonth() + 1, 0).getDate()));
    } else {
        baseDate.setDate(baseDate.getDate() + days);
    }
    const pad = n => String(n).padStart(2,'0');
    const val = `${baseDate.getFullYear()}-${pad(baseDate.getMonth()+1)}-${pad(baseDate.getDate())}T${pad(baseDate.getHours())}:${pad(baseDate.getMinutes())}`;
    document.getElementById('modalExpiry').value = val;
    document.getElementById('modalStatus').value = 'active';
}

function setLifetime() {
    document.getElementById('modalExpiry').value = '';
    const planVal = document.getElementById('modalPlan').value;
    if (planVal && planVal.includes('Pro')) {
        document.getElementById('modalPlan').value = 'Pro_Lifetime';
    } else {
        document.getElementById('modalPlan').value = 'Standard_Lifetime';
    }
    document.getElementById('modalStatus').value = 'active';
}

function clearExpiry() {
    document.getElementById('modalExpiry').value = '';
}

function onModalPlanChange(selectedPlan) {
    if (selectedPlan === 'Standard_Lifetime' || selectedPlan === 'Pro_Lifetime') {
        clearExpiry();
    } else if (selectedPlan === 'Unpaid') {
        clearExpiry();
    } else if (selectedPlan === 'Pro_Monthly') {
        setExpiry(0, 1);
    } else if (selectedPlan === 'Pro_Quarterly') {
        setExpiry(0, 3);
    } else if (selectedPlan === 'Pro_Yearly') {
        setExpiry(0, 12);
    } else if (selectedPlan === 'Starter') {
        setExpiry(30);
    } else if (selectedPlan === 'Standard_Quarterly') {
        setExpiry(90);
    } else if (selectedPlan === 'Individual') {
        setExpiry(365);
    }
}

function quickExtendUserPlan(userId, name, email, plan, status, expiry, addDays) {
    openPlanModal(userId, name, email, plan, status, expiry);
    document.getElementById('modalExtendExisting').checked = true;
    setExpiry(addDays);
}

// Close on backdrop click
document.getElementById('planModal').addEventListener('click', function(e){
    if (e.target === this) closePlanModal();
});

function rejectUpgrade(reqId) {
    const note = prompt("Enter rejection reason (optional):", "Rejected by administrator");
    if (note !== null) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="reject_upgrade">
            <input type="hidden" name="request_id" value="${reqId}">
            <input type="hidden" name="admin_note" value="${note}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
</body>
</html>
