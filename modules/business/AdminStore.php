<?php
require_once __DIR__ . '/OnboardingFlow.php';
require_once __DIR__ . '/../ai/languages.php';

final class AdminStore {
    public static function install(PDO $pdo): void {
        $pdo->exec("CREATE TABLE IF NOT EXISTS admin_store_drafts (
            id CHAR(32) PRIMARY KEY, admin_id INT NOT NULL, data LONGTEXT NOT NULL,
            step TINYINT NOT NULL DEFAULT 1, revision INT NOT NULL DEFAULT 0,
            verified_email VARCHAR(255) NULL, challenge VARCHAR(255) NULL,
            sent_at DATETIME NULL, attempts TINYINT NOT NULL DEFAULT 0,
            order_id VARCHAR(100) UNIQUE, reserved_email VARCHAR(255) UNIQUE,
            reserved_place VARCHAR(255) UNIQUE, receipt_key CHAR(64) UNIQUE,
            store_id INT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_admin_draft (admin_id,store_id,updated_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->exec("CREATE TABLE IF NOT EXISTS onboarding_orders (
            order_id VARCHAR(100) PRIMARY KEY, user_id INT NOT NULL, plan_key VARCHAR(50) NOT NULL,
            payload LONGTEXT NOT NULL, provisioned_at DATETIME NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_onboarding_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public static function owner($db, array $data): array {
        $email = strtolower(trim($data['email'] ?? ''));
        $name = trim($data['owner_name'] ?? '');
        $phone = preg_replace('/[\s()-]/', '', $data['phone'] ?? '');
        $phone = preg_replace('/^\+91/', '', $phone);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254)
            throw new DomainException('Enter a valid email for account access.');
        if ($phone !== '' && !preg_match('/^[6-9]\d{9}$/D', $phone))
            throw new DomainException('Enter a valid 10-digit mobile number.');
        $user = $db->getUserByEmail($email);
        if ($phone !== '') {
            $q = $db->getPdo()->prepare("SELECT id FROM users WHERE phone IN (?,?,?) AND id<>? LIMIT 1");
            $q->execute([$phone, '+91'.$phone, '91'.$phone, $user['id'] ?? 0]);
            if ($q->fetchColumn()) throw new DomainException('This number belongs to another account. Select the existing owner.');
        }
        if ($user) {
            if ($user['role'] !== 'business' || in_array($user['status'], ['suspended','pending'], true))
                throw new DomainException('This account cannot be used for a new store.');
            return ['id'=>(int)$user['id'], 'name'=>$user['name'], 'email'=>$email, 'phone'=>$user['phone'] ?? '',
                'plan_status'=>$user['plan_status'] ?? null,'payment_plan'=>$user['payment_plan'] ?? null,
                'plan_expires_at'=>$user['plan_expires_at'] ?? null];
        }
        if (($data['owner_mode'] ?? '') === 'existing') throw new DomainException('Select an existing owner.');
        if ($name === '' || mb_strlen($name)>150) throw new DomainException('Enter the owner’s full name.');
        return ['id'=>0, 'name'=>$name, 'email'=>$email, 'phone'=>$phone,'plan_status'=>null,'payment_plan'=>null,'plan_expires_at'=>null];
    }

    public static function business($db, array $data, string $id): array {
        $name = trim($data['name'] ?? '');
        $address = trim($data['address'] ?? '');
        $url = trim($data['review_url'] ?? '');
        $category = $data['category'] ?? '';
        if (!$name || !$address || mb_strlen($name)>200 || mb_strlen($address)>500)
            throw new DomainException('Enter the business name and address.');
        if (!OnboardingFlow::validReviewUrl($url)) throw new DomainException('Enter a valid Google review or Maps link.');
        if (!in_array($category, OnboardingFlow::categories(), true)) throw new DomainException('Select a category.');
        $qrName = trim((string)($data['qr_name'] ?? $name));
        if ($qrName === '' || mb_strlen($qrName) > 120) throw new DomainException('Enter a QR name up to 120 characters.');
        $place = ($data['mode'] ?? '') === 'google' ? ($data['place_id'] ?? '') : 'manual_'.$id;
        if (!preg_match('/^[a-zA-Z0-9_-]{5,255}$/D', $place)) throw new DomainException('Select a Google listing.');
        $q = $db->getPdo()->prepare('SELECT id FROM businesses WHERE place_id=? OR custom_review_link=? LIMIT 1');
        $q->execute([$place,$url]);
        if ($q->fetchColumn()) throw new DomainException('This business is already registered.');
        return ['complete'=>true,'name'=>$name,'address'=>$address,'category'=>$category,'review_url'=>$url,
            'place_id'=>$place,'latitude'=>(float)($data['latitude'] ?? 0),'longitude'=>(float)($data['longitude'] ?? 0),
            'logo'=>$data['logo'] ?? null,'qr_name'=>$qrName];
    }

    public static function review(array $data): array {
        $language = $data['language'] ?? 'English';
        $length = filter_var($data['length'] ?? 200, FILTER_VALIDATE_INT);
        $dailyLimit = filter_var($data['daily_limit'] ?? 0, FILTER_VALIDATE_INT);
        if (!AILanguages::isValid($language) || $length<100 || $length>1000 || $dailyLimit === false || $dailyLimit < 0 || $dailyLimit > 10000)
            throw new DomainException('Choose a supported language, a length from 100 to 1,000 characters, and a daily limit from 0 to 10,000.');
        return ['complete'=>true,'products'=>OnboardingFlow::tags($data['products'] ?? ''),
            'staff'=>OnboardingFlow::tags($data['staff'] ?? ''),'language'=>$language,'length'=>$length,
            'highlight_chips'=>OnboardingFlow::tags($data['highlights'] ?? ''),'daily_limit'=>$dailyLimit,
            'use_emojis'=>!empty($data['use_emojis'])];
    }

    public static function quote($db, array $data, array $owner): array {
        $key = PaymentController::proKey($data['plan'] ?? '');
        if (!$key) throw new DomainException('Select a Pro plan.');
        $plan = PaymentController::getPlanDetails($db,$key);
        if ($plan['price'] === null) throw new DomainException('This plan is unavailable.');
        $method = $data['method'] ?? '';
        if (!in_array($method,['cash','transfer','complimentary','cashfree'],true))
            throw new DomainException('Select a payment method.');
        $price = (int)round($plan['price']*100);
        $coupon = trim($data['coupon'] ?? '');
        $manual = trim($data['discount'] ?? '') ?: '0';
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$manual)) throw new DomainException('Enter a valid discount.');
        $discount = (int)round((float)$manual*100);
        if ($coupon && ($discount || $method==='complimentary')) throw new DomainException('Use one discount per order.');
        if ($coupon) {
            $result = CouponService::quote($db,$owner['id'],$key,$plan['price'],$coupon);
            $discount = (int)round($result['discount']*100);
            $coupon = $result['code'];
        }
        if ($method==='complimentary') $discount = $price;
        if ($discount>$price || ($price-$discount<100 && $price!==$discount))
            throw new DomainException('Check the discount and minimum payable amount of ₹1.');
        if ($discount && !$coupon && !trim($data['reason'] ?? '')) throw new DomainException('Enter a reason for this adjustment.');
        if ($discount===$price && $method!=='complimentary' && !$coupon)
            throw new DomainException('Use Complimentary for a zero-value order.');
        $start = $data['start'] ?? date('Y-m-d');
        if ($start!==date('Y-m-d')) throw new DomainException('Immediate activation requires today’s start date.');
        return ['plan'=>$key,'label'=>$plan['display_name'],'months'=>$plan['months'],'start'=>$start,
            'expiry'=>substr(PaymentController::subscriptionExpiry($owner, $plan),0,10),'list'=>$plan['original_price'] ?? $plan['price'],
            'price'=>$plan['price'],'discount'=>$discount/100,'total'=>($price-$discount)/100,'coupon'=>$coupon,
            'method'=>$discount===$price?'complimentary':$method];
    }

    public static function placeOrder($db, array $draft, array $data, array $owner, array $business, array $review, array $quote, string $base): string {
        $pdo = $db->getPdo();
        $method = $quote['method'];
        $online = $method==='cashfree';
        $offline = in_array($method,['cash','transfer'],true);
        $reference = trim($data['reference'] ?? '');
        $date = $data['paid_date'] ?? '';
        if ($offline) {
            if (empty($data['received']) || !is_numeric($data['received_amount'] ?? '') ||
                !preg_match('/^\d+(?:\.\d{1,2})?$/D',$data['received_amount']) ||
                (int)round($data['received_amount']*100)!==(int)round($quote['total']*100))
                throw new DomainException('Confirm receipt of the full payable amount.');
            if (!$reference || strlen($reference)>100 || !preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)
                || date('Y-m-d',strtotime($date))!==$date || $date>date('Y-m-d'))
                throw new DomainException('Enter a receipt or UTR and a valid payment date.');
        }
        if ($online && !preg_match('/^(?:\+?91)?[6-9]\d{9}$/D',$owner['phone']))
            throw new DomainException('Cashfree requires a valid mobile number.');
        if ($owner['email']!==$draft['verified_email']) throw new DomainException('Verify the owner’s email first.');
        if (!$pdo->inTransaction()) throw new LogicException('Store orders require an active transaction.');
        $order = 'AS_'.bin2hex(random_bytes(16));
        $payload = ['business'=>$business,'review'=>$review,'base_url'=>rtrim($base,'/'),
            'admin_id'=>(int)$draft['admin_id'],'draft_id'=>$draft['id'],'owner'=>$owner,'quote'=>$quote,
            'reason'=>$data['reason'] ?? '', 'notes'=>$data['notes'] ?? '',
            'reference'=>$offline?$reference:null,'paid_date'=>$offline?$date:null];
        $receipt = $offline ? hash('sha256',$method.':'.strtolower($reference)) : null;
        $lock = $pdo->prepare('UPDATE admin_store_drafts SET order_id=?,reserved_email=?,reserved_place=?,receipt_key=? WHERE id=? AND order_id IS NULL AND revision=?');
        $lock->execute([$order,$owner['email'],$business['place_id'],$receipt,$draft['id'],$draft['revision']]);
        if (!$lock->rowCount()) throw new DomainException('This draft has already changed. Reload it.');
        if ($quote['coupon']) {
            $reserved = CouponService::reserve($db,$order,$owner['id'],$quote['plan'],$quote['price'],$quote['coupon']);
            if ($reserved['final']!=$quote['total']) throw new DomainException('The coupon changed. Review the price again.');
        }
        $insert = $pdo->prepare('INSERT INTO onboarding_orders (order_id,user_id,plan_key,payload) VALUES (?,?,?,?)');
        $insert->execute([$order,$owner['id'],$quote['plan'],json_encode($payload,JSON_THROW_ON_ERROR)]);
        $db->createPaymentRecord($order,$owner['id'],$quote['plan'],$quote['total'],null,$method,
            $quote['coupon'],$quote['discount'],null,$owner['name'],$owner['email'],$owner['phone']);
        if (!$online) {
            $result = OnboardingFlow::complete($db,$order,$method,$offline?$reference:null,
                ['admin_id'=>$draft['admin_id'],'notes'=>$payload['notes'],'date'=>$payload['paid_date'],
                 'reason'=>$payload['reason'],'quote'=>$quote],$quote['total']);
            if (!$result['success']) throw new DomainException('Activation failed. Check the owner, business and receipt before retrying.');
        }
        return $order;
    }

    public static function bindOwner($db, array $payload, string $order): int {
        $owner = $payload['owner'];
        $pdo = $db->getPdo();
        $current = self::owner($db,['email'=>$owner['email'],'owner_name'=>$owner['name'],'phone'=>$owner['phone']]);
        if ($current['id']!==$owner['id']) throw new RuntimeException('Owner changed after confirmation.');
        if ($owner['id']) return $owner['id'];
        $id = $db->createUser($owner['email'],password_hash(bin2hex(random_bytes(32)),PASSWORD_DEFAULT),
            'business',$owner['name'],$owner['phone'] ?: null);
        foreach (['payments','onboarding_orders','coupon_redemptions'] as $table) {
            $pdo->prepare("UPDATE $table SET user_id=? WHERE order_id=? AND user_id=0")->execute([$id,$order]);
        }
        return $id;
    }

    public static function checkout($db, string $order, string $base): string {
        require_once __DIR__ . '/../cashfree/CashfreeController.php';
        $payment = $db->getPaymentByOrderId($order);
        if (!$payment || $payment['gateway']!=='cashfree' || $payment['status']!=='pending')
            throw new DomainException('This order is no longer payable.');
        if ($payment['payment_url']) return $payment['payment_url'];
        $client = CashfreeController::getClient($db);
        $result = $client->createOrder($order,$payment['amount'],[
            'customer_id'=>'store_'.$order,'customer_name'=>$payment['customer_name'],
            'customer_email'=>$payment['customer_email'],'customer_phone'=>$payment['customer_phone']
        ],$base.'/?route=cashfree/callback&order_id='.$order);
        $session = $result['order']['payment_session_id'] ?? '';
        if (!$session) throw new DomainException('Cashfree did not return a checkout session. Check the order before retrying.');
        $url = $base.'/?route=cashfree/checkout&order_id='.$order.'&access='.bin2hex(random_bytes(24));
        $raw = json_encode(['payment_session_id'=>$session,'environment'=>$client->getEnvironment()],JSON_THROW_ON_ERROR);
        $save = $db->getPdo()->prepare("UPDATE payments SET payment_url=?,raw_response=? WHERE order_id=? AND status='pending' AND payment_url IS NULL");
        $save->execute([$url,$raw,$order]);
        return $db->getPaymentByOrderId($order)['payment_url'] ?? '';
    }
}
