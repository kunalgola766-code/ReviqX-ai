<?php
/**
 * Guided onboarding drafts and immutable checkout snapshots for MySQL.
 * Passwords and gateway credentials are never stored here.
 */
class OnboardingFlow {
    public static function categories() {
        return require __DIR__ . '/categories.php';
    }

    public static function validReviewUrl($value) {
        if (!is_string($value) || strlen($value) > 4096 || !filter_var($value, FILTER_VALIDATE_URL)) return false;
        $url = parse_url($value);
        if (($url['scheme'] ?? '') !== 'https' || isset($url['user']) || isset($url['pass']) || isset($url['port'])) return false;
        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        if (in_array($host, ['google.com','www.google.com','google.co.in','www.google.co.in'], true))
            return $path === '/maps' || str_starts_with($path, '/maps/');
        if (in_array($host, ['maps.google.com','maps.google.co.in'], true)) return true;
        if (in_array($host, ['maps.app.goo.gl','g.page'], true)) return strlen($path) > 1;
        if ($host === 'goo.gl') return str_starts_with($path, '/maps/');
        return $host === 'search.google.com' && $path === '/local/writereview'
            && !empty($url['query']);
    }

    public static function tags($input) {
        $parts = is_array($input) ? $input : explode(',', (string)$input);
        $tags = [];
        foreach ($parts as $part) {
            if (!is_string($part)) throw new InvalidArgumentException('Enter valid tags.');
            $part = trim($part);
            if ($part === '') continue;
            if (mb_strlen($part) > 80) throw new InvalidArgumentException('Each tag must be 80 characters or fewer.');
            $key = mb_strtolower($part);
            if (isset($tags[$key])) throw new InvalidArgumentException('Remove duplicate tags.');
            $tags[$key] = $part;
        }
        if (count($tags) > 5) throw new InvalidArgumentException('Use up to five tags per field.');
        return array_values($tags);
    }

    public static function draft($db, $userId) {
        $stmt = $db->getPdo()->prepare('SELECT * FROM onboarding_drafts WHERE user_id = ?');
        $stmt->execute([(int)$userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;
        $row['business'] = json_decode($row['business_data'] ?? '', true) ?: null;
        $row['review'] = json_decode($row['review_data'] ?? '', true) ?: null;
        return $row;
    }

    public static function start($db, $userId, $plan) {
        $stmt = $db->getPdo()->prepare('INSERT INTO onboarding_drafts (user_id, plan_key) VALUES (?, ?) ON DUPLICATE KEY UPDATE plan_key = VALUES(plan_key)');
        $stmt->execute([(int)$userId, $plan]);
    }

    public static function saveBusiness($db, $userId, $business) {
        $stmt = $db->getPdo()->prepare('UPDATE onboarding_drafts SET business_data = ? WHERE user_id = ?');
        $stmt->execute([json_encode($business, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), (int)$userId]);
    }

    public static function saveReview($db, $userId, $review) {
        $stmt = $db->getPdo()->prepare('UPDATE onboarding_drafts SET review_data = ? WHERE user_id = ? AND business_data IS NOT NULL');
        $stmt->execute([json_encode($review, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), (int)$userId]);
    }

    public static function hasOrder($db, $orderId) {
        $stmt = $db->getPdo()->prepare('SELECT 1 FROM onboarding_orders WHERE order_id = ?');
        $stmt->execute([$orderId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function isProvisionedFor($db, $orderId, $userId) {
        $stmt = $db->getPdo()->prepare('SELECT 1 FROM onboarding_orders WHERE order_id = ? AND user_id = ? AND provisioned_at IS NOT NULL');
        $stmt->execute([$orderId, (int)$userId]);
        return (bool)$stmt->fetchColumn();
    }

    public static function reserveOrder($db, $userId, $plan, $orderId, $baseUrl) {
        $pdo = $db->getPdo();
        $draft = self::draft($db, $userId);
        if (!$draft) {
            $user = $db->getUserById($userId);
            if (($user['role'] ?? '') === 'business' && !$db->getBusinessByOwnerId($userId))
                throw new RuntimeException('Complete business setup before paying.');
            return; // Existing stores retain their renewal and upgrade workflow.
        }
        if (empty($draft['business']['complete']) || empty($draft['review']['complete']) || $draft['plan_key'] !== $plan)
            throw new RuntimeException('Complete business setup and review settings before paying.');
        $pdo->beginTransaction();
        try {
            $lock = $pdo->prepare('SELECT * FROM onboarding_drafts WHERE user_id = ? FOR UPDATE');
            $lock->execute([(int)$userId]);
            $row = $lock->fetch(PDO::FETCH_ASSOC);
            if (!$row || $row['plan_key'] !== $plan || empty(json_decode($row['business_data'] ?? '', true)['complete']) || empty(json_decode($row['review_data'] ?? '', true)['complete']))
                throw new RuntimeException('Your setup changed. Review it before paying.');
            $recent = $pdo->prepare('SELECT order_id FROM onboarding_orders WHERE user_id = ? AND provisioned_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE) ORDER BY created_at DESC LIMIT 1');
            $recent->execute([(int)$userId]);
            if ($recent->fetchColumn()) throw new RuntimeException('A checkout is already in progress. Complete it or wait 15 minutes before starting another.');
            $payload = ['business' => json_decode($row['business_data'], true), 'review' => json_decode($row['review_data'], true), 'base_url' => rtrim($baseUrl, '/')];
            $insert = $pdo->prepare('INSERT INTO onboarding_orders (order_id, user_id, plan_key, payload) VALUES (?, ?, ?, ?)');
            $insert->execute([$orderId, (int)$userId, $plan, json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    // Called only after the gateway verifies payment, or an authorized admin verifies manual UPI.
    public static function complete($db, $orderId, $gateway, $utr, $raw, $amount, $manual = null) {
        $pdo = $db->getPdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $q = $pdo->prepare('SELECT * FROM onboarding_orders WHERE order_id = ? FOR UPDATE');
            $q->execute([$orderId]);
            $order = $q->fetch(PDO::FETCH_ASSOC);
            if (!$order) throw new RuntimeException('Onboarding order not found.');
            if ($order['provisioned_at']) {
                if ($ownsTransaction) $pdo->commit();
                return ['success' => true, 'already_completed' => true];
            }
            $payment = $db->getPaymentByOrderId($orderId);
            if (!$payment || (int)$payment['user_id'] !== (int)$order['user_id'] || $payment['plan'] !== $order['plan_key']
                || !PaymentController::matchesOrderAmount($payment, $amount))
                throw new RuntimeException('Payment verification failed.');
            if (($payment['status'] ?? '') === 'completed') throw new RuntimeException('Payment needs reconciliation.');
            $userId = (int)$order['user_id'];
            $payload = json_decode($order['payload'], true, 512, JSON_THROW_ON_ERROR);
            $adminOrder = isset($payload['draft_id']);
            if ($adminOrder) {
                require_once __DIR__ . '/AdminStore.php';
                if ($payment['status'] !== 'pending' || strtolower($gateway) !== $payment['gateway'])
                    throw new RuntimeException('Unexpected payment method or status.');
                $userId = AdminStore::bindOwner($db, $payload, $orderId);
                $payment['user_id'] = $userId;
            }
            $u = $pdo->prepare('SELECT * FROM users WHERE id = ? FOR UPDATE');
            $u->execute([$userId]);
            $user = $u->fetch(PDO::FETCH_ASSOC);
            if (!$user) throw new RuntimeException('Store owner account is unavailable.');
            $b = $payload['business'];
            $r = $payload['review'];
            if (empty($b['complete']) || empty($r['complete']) || ($user['role'] ?? '') !== 'business')
                throw new RuntimeException('Business setup is incomplete.');
            $placeId = $b['place_id'];
            $claim = $pdo->prepare('SELECT owner_id FROM businesses WHERE place_id = ? FOR UPDATE');
            $claim->execute([$placeId]);
            if ($claim->fetchColumn() !== false) throw new RuntimeException('Business already belongs to an account. Contact support.');
            $funnel = $payload['base_url'] . '/index.php?route=review/' . rawurlencode($placeId);
            $qr = 'https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . rawurlencode($funnel);
            $ai = ['products' => $r['products'], 'staff' => $r['staff'], 'language' => $r['language'],
                'allow_customer_lang' => false, 'customer_languages' => [$r['language']],
                'length' => $r['length'], 'use_emojis' => !empty($r['use_emojis']),
                'daily_review_limit' => (int)($r['daily_limit'] ?? 0),
                'qr_name' => $b['qr_name'] ?? $b['name']];
            if ($adminOrder) {
                $ai['highlight_chips'] = $r['highlight_chips'];
                $ai['show_highlight_chips'] = !empty($r['highlight_chips']);
            }
            $insert = $pdo->prepare('INSERT INTO businesses (owner_id, business_name, address, place_id, latitude, longitude, business_type, monthly_customers, discovery_source, funnel_link, qr_code_path, custom_review_link, ai_review_info) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $insert->execute([$userId, $b['name'], $b['address'], $placeId, $b['latitude'], $b['longitude'],
                $b['category'], '', 'Onboarding', $funnel, $qr, $b['review_url'], json_encode($ai, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)]);
            if ($adminOrder) {
                if (class_exists('SupabaseDriver') && $db instanceof SupabaseDriver) {
                    $storeId = (int)$pdo->query("SELECT currval(pg_get_serial_sequence('businesses', 'id'))")->fetchColumn();
                } else {
                    $storeId = (int)$pdo->lastInsertId();
                }
                $pdo->prepare('UPDATE businesses SET logo_path=? WHERE id=?')->execute([$b['logo'],$storeId]);
                $update = $pdo->prepare('UPDATE admin_store_drafts SET store_id=?,reserved_email=NULL,reserved_place=NULL WHERE id=? AND order_id=? AND store_id IS NULL');
                $update->execute([$storeId,$payload['draft_id'],$orderId]);
                if (!$update->rowCount()) throw new RuntimeException('Draft already processed.');
            }
            if ($manual !== null) {
                $m = $pdo->prepare("UPDATE manual_upi_requests SET status = 'approved', utr_reference = ?, admin_note = ?, reviewed_by = ?, reviewed_at = NOW() WHERE id = ? AND order_id = ? AND status = 'pending'");
                $m->execute([$utr, $manual['note'], $manual['admin_id'], $manual['id'], $orderId]);
                if ($m->rowCount() !== 1) throw new RuntimeException('Manual request already processed.');
            }
            if (!$db->updatePaymentStatus($orderId, 'completed', $utr, $raw)) throw new RuntimeException('Payment already processed.');
            $planInfo = PaymentController::getPlanDetails($db, $order['plan_key']);
            if ($adminOrder) $planInfo['months'] = $payload['quote']['months'];
            $expiry = PaymentController::subscriptionExpiry($user, $planInfo);
            if (!$db->updateUserPlanDetails($userId, $order['plan_key'], 'active', $expiry)
                || !$db->updateUserStatus($userId, 'active') || !$db->updateUserOnboardingStatus($userId, 1))
                throw new RuntimeException('Could not activate the store account.');
            $done = $pdo->prepare('UPDATE onboarding_orders SET provisioned_at = NOW() WHERE order_id = ?');
            $done->execute([$orderId]);
            $del = $pdo->prepare('DELETE FROM onboarding_drafts WHERE user_id = ?');
            $del->execute([$userId]);
            if ($ownsTransaction) $pdo->commit();
            return ['success' => true, 'already_completed' => false, 'payment' => $payment];
        } catch (Throwable $e) {
            if (!$ownsTransaction) throw $e;
            if ($pdo->inTransaction()) $pdo->rollBack();
            if (function_exists('write_debug_log')) write_debug_log('Onboarding', 'Provisioning failed for order ' . $orderId);
            return ['success' => false, 'already_completed' => false, 'error' => 'Payment needs verification or support.'];
        }
    }
}
