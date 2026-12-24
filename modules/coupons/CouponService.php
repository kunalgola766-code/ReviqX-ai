<?php
/** Database-backed coupon quotes and order reservations. Amounts are stored in INR. */
class CouponException extends RuntimeException {}
class CouponService {
    public const PLANS = ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly'];

    public static function install(PDO $pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS coupons (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(50) NOT NULL UNIQUE, name VARCHAR(150) NOT NULL,
            discount_type VARCHAR(12) NOT NULL, discount_value DECIMAL(12,2) NOT NULL,
            max_discount DECIMAL(12,2) NULL, min_purchase DECIMAL(12,2) NULL,
            plans VARCHAR(100) NOT NULL, purchases VARCHAR(12) NOT NULL,
            starts_at DATETIME NOT NULL, expires_at DATETIME NOT NULL,
            usage_limit INT UNSIGNED NULL, customer_limit INT UNSIGNED NOT NULL,
            status VARCHAR(12) NOT NULL, archived_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_coupon_status (status, expires_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $pdo->exec("CREATE TABLE IF NOT EXISTS coupon_redemptions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            coupon_id INT UNSIGNED NOT NULL, order_id VARCHAR(100) NOT NULL UNIQUE,
            user_id INT NOT NULL, plan VARCHAR(50) NOT NULL, code VARCHAR(50) NOT NULL,
            original_amount DECIMAL(12,2) NOT NULL, discount_amount DECIMAL(12,2) NOT NULL,
            payable_amount DECIMAL(12,2) NOT NULL, status VARCHAR(12) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, completed_at DATETIME NULL,
            INDEX idx_coupon_usage (coupon_id, status, user_id),
            INDEX idx_coupon_user (user_id, coupon_id, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public static function normalize($code) {
        if (!is_string($code)) return '';
        $code = strtoupper(trim($code));
        return preg_match('/^[A-Z0-9_-]{3,50}$/D', $code) ? $code : '';
    }

    public static function quote($db, $userId, $plan, $amount, $code, $lock = false) {
        $code = self::normalize($code);
        if (!$code || !in_array($plan, self::PLANS, true) || !is_numeric($amount) || $amount <= 0)
            throw new CouponException('Invalid coupon or plan.');
        $pdo = $db->getPdo();
        $q = $pdo->prepare("SELECT *, starts_at <= UTC_TIMESTAMP() AS started,
            expires_at > UTC_TIMESTAMP() AS is_current FROM coupons WHERE code = ?" . ($lock ? ' FOR UPDATE' : ''));
        $q->execute([$code]);
        $c = $q->fetch(PDO::FETCH_ASSOC);
        if (!$c || $c['archived_at']) throw new CouponException('Coupon code not found.');
        if ($c['status'] !== 'active') throw new CouponException('This coupon is inactive.');
        if (!$c['started']) throw new CouponException('This coupon has not started yet.');
        if (!$c['is_current']) throw new CouponException('This coupon has expired.');
        if (!in_array($plan, explode(',', $c['plans']), true)) throw new CouponException('This coupon does not apply to this plan.');
        $paise = (int)round((float)$amount * 100);
        if ($paise < (int)round((float)$c['min_purchase'] * 100)) throw new CouponException('The minimum purchase amount has not been reached.');
        $p = $pdo->prepare("SELECT 1 FROM payments WHERE user_id = ? AND status = 'completed' LIMIT 1");
        $p->execute([(int)$userId]);
        $renewal = (bool)$p->fetchColumn() || (bool)$db->getBusinessByOwnerId($userId);
        if (($c['purchases'] === 'first' && $renewal) || ($c['purchases'] === 'renewal' && !$renewal))
            throw new CouponException('This coupon does not apply to this purchase type.');
        $q = $pdo->prepare("SELECT COUNT(*) AS total, COALESCE(SUM(user_id = ?), 0) AS mine
            FROM coupon_redemptions WHERE coupon_id = ? AND status IN ('reserved', 'completed')");
        $q->execute([(int)$userId, $c['id']]);
        $usage = $q->fetch(PDO::FETCH_ASSOC);
        if ($c['usage_limit'] !== null && (int)$usage['total'] >= (int)$c['usage_limit'])
            throw new CouponException('This coupon has reached its usage limit.');
        if ((int)$usage['mine'] >= (int)$c['customer_limit'])
            throw new CouponException('You have already used this coupon the maximum number of times.');
        $value = (float)$c['discount_value'];
        $discount = $c['discount_type'] === 'percent'
            ? (int)round($paise * $value / 100) : (int)round($value * 100);
        if ($c['max_discount'] !== null) $discount = min($discount, (int)round((float)$c['max_discount'] * 100));
        $discount = max(0, min($paise, $discount));
        if ($discount <= 0) throw new CouponException('This coupon provides no discount for this purchase.');
        $payable = $paise - $discount;
        if ($payable > 0 && $payable < 100) throw new CouponException('The remaining amount is below the payment minimum.');
        return ['id' => (int)$c['id'], 'code' => $code, 'original' => $paise / 100,
            'discount' => $discount / 100, 'final' => $payable / 100];
    }

    public static function reserve($db, $orderId, $userId, $plan, $amount, $code) {
        $pdo = $db->getPdo();
        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) $pdo->beginTransaction();
        try {
            $find = $pdo->prepare('SELECT id FROM coupons WHERE code=? FOR UPDATE');
            $find->execute([self::normalize($code)]);
            $couponId = $find->fetchColumn();
            $q = $pdo->prepare("UPDATE coupon_redemptions r LEFT JOIN payments p ON p.order_id = r.order_id
                SET r.status = 'released' WHERE r.coupon_id = ? AND r.status = 'reserved' AND p.id IS NULL
                AND r.created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 30 MINUTE)");
            $q->execute([(int)$couponId]);
            $quote = self::quote($db, $userId, $plan, $amount, $code, true);
            $q = $pdo->prepare("INSERT INTO coupon_redemptions
                (coupon_id, order_id, user_id, plan, code, original_amount, discount_amount, payable_amount, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'reserved')");
            $q->execute([$quote['id'], $orderId, (int)$userId, $plan, $quote['code'],
                $quote['original'], $quote['discount'], $quote['final']]);
            if ($ownsTransaction) $pdo->commit();
            return $quote;
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public static function sync($pdo, $orderId, $status) {
        if (!in_array($status, ['completed', 'failed'], true)) return;
        $state = $status === 'completed' ? 'completed' : 'released';
        $q = $pdo->prepare("UPDATE coupon_redemptions SET status = ?, completed_at =
            CASE WHEN ? = 'completed' THEN COALESCE(completed_at, UTC_TIMESTAMP()) ELSE completed_at END
            WHERE order_id = ? AND status = 'reserved'");
        $q->execute([$state, $state, $orderId]);
    }

    public static function releaseUnlinkedAttempt($db) {
        $orderId = $_SESSION['coupon_attempt_order'] ?? null;
        unset($_SESSION['coupon_attempt_order']);
        if (!$orderId) return;
        $q = $db->getPdo()->prepare("UPDATE coupon_redemptions r LEFT JOIN payments p ON p.order_id = r.order_id
            SET r.status = 'released' WHERE r.order_id = ? AND r.status = 'reserved' AND p.id IS NULL");
        $q->execute([$orderId]);
    }

    public static function release($db, $orderId) {
        self::sync($db->getPdo(), $orderId, 'failed');
    }

    public static function save($db, array $input) {
        $pdo = $db->getPdo();
        $id = (int)($input['id'] ?? 0);
        $name = trim((string)($input['name'] ?? ''));
        $code = trim((string)($input['code'] ?? ''));
        $code = $code === '' && !$id ? 'RX' . strtoupper(bin2hex(random_bytes(5))) : self::normalize($code);
        $type = $input['discount_type'] ?? '';
        $value = $input['discount_value'] ?? '';
        $plans = $input['plans'] ?? [];
        $purchases = $input['purchases'] ?? '';
        $status = $input['status'] ?? '';
        if ($name === '' || strlen($name) > 150 || !$code || !in_array($type, ['percent', 'fixed'], true)
            || !is_numeric($value) || (float)$value <= 0 || (float)$value > 9999999999
            || ($type === 'percent' && (float)$value > 100) || !is_array($plans) || !$plans
            || array_diff($plans, self::PLANS) || !in_array($purchases, ['first', 'renewal', 'both'], true)
            || !in_array($status, ['active', 'inactive'], true))
            throw new CouponException('Check the coupon name, code, discount and applicable plans.');
        $optionalMoney = function($key) use ($input) {
            $v = trim((string)($input[$key] ?? ''));
            if ($v === '') return null;
            if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', $v)) throw new CouponException('Enter a valid amount.');
            return $v;
        };
        if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/D', (string)$value))
            throw new CouponException('Enter a valid discount value.');
        $limit = function($key, $unlimited = false) use ($input) {
            $v = trim((string)($input[$key] ?? ''));
            if ($unlimited && !empty($input['unlimited'])) return null;
            if (!preg_match('/^[1-9]\d{0,8}$/D', $v)) throw new CouponException('Enter a positive usage limit.');
            return (int)$v;
        };
        $date = function($key) use ($input) {
            $v = (string)($input[$key] ?? '');
            $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $v, new DateTimeZone('UTC'));
            if (!$d || $d->format('Y-m-d\TH:i') !== $v) throw new CouponException('Enter valid UTC dates.');
            return $d->format('Y-m-d H:i:s');
        };
        $start = $date('starts_at'); $end = $date('expires_at');
        if ($end <= $start) throw new CouponException('Expiration must be after the start date.');
        $args = [$code, $name, $type, $value, $optionalMoney('max_discount'), $optionalMoney('min_purchase'),
            implode(',', array_values(array_unique($plans))), $purchases, $start, $end,
            $limit('usage_limit', true), $limit('customer_limit'), $status];
        try {
            if ($id) {
                $q = $pdo->prepare('UPDATE coupons SET code=?, name=?, discount_type=?, discount_value=?,
                    max_discount=?, min_purchase=?, plans=?, purchases=?, starts_at=?, expires_at=?,
                    usage_limit=?, customer_limit=?, status=? WHERE id=? AND archived_at IS NULL');
                $q->execute(array_merge($args, [$id]));
                if (!$q->rowCount()) {
                    $check = $pdo->prepare('SELECT 1 FROM coupons WHERE id=? AND archived_at IS NULL');
                    $check->execute([$id]);
                    if (!$check->fetchColumn()) throw new CouponException('Coupon not found or archived.');
                }
            } else {
                $q = $pdo->prepare('INSERT INTO coupons (code,name,discount_type,discount_value,max_discount,
                    min_purchase,plans,purchases,starts_at,expires_at,usage_limit,customer_limit,status)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)');
                $q->execute($args);
            }
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') throw new CouponException('This coupon code already exists.');
            throw $e;
        }
        return $code;
    }

    public static function changeStatus($db, $id, $action) {
        if (!in_array($action, ['activate', 'deactivate', 'archive'], true)) throw new CouponException('Invalid action.');
        $sql = $action === 'archive'
            ? "UPDATE coupons SET status='inactive', archived_at=UTC_TIMESTAMP() WHERE id=? AND archived_at IS NULL"
            : "UPDATE coupons SET status=? WHERE id=? AND archived_at IS NULL";
        $q = $db->getPdo()->prepare($sql);
        $q->execute($action === 'archive' ? [(int)$id] : [$action === 'activate' ? 'active' : 'inactive', (int)$id]);
    }
}
