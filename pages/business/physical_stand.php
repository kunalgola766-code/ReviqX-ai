<?php
/**
 * physical_stand.php
 * Premium SaaS Physical QR Stand & Display Order Center for Business Owners.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/physical-qr/physical_qr_manager.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;

// Ensure upload directory exists
$destProductsDir = __DIR__ . '/../../uploads/products';
if (!is_dir($destProductsDir)) {
    mkdir($destProductsDir, 0777, true);
}

$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$currentUser = $db->getUserById($ownerId);
$isExpired = ($currentUser['plan_status'] ?? '') === 'expired' || ($currentUser['status'] ?? '') === 'inactive';

$manager = new PhysicalQRManager($db);

$successMsg = '';
$errorMsg = '';

if (isset($_SESSION['physical_order_success'])) {
    $successMsg = $_SESSION['physical_order_success'];
    unset($_SESSION['physical_order_success']);
}

// Load admin-configured payment settings
$paymentUpiId = $db->getAppSetting('payment_upi_id') ?? 'reviewflow@upi';
$paymentQrCodePath = $db->getAppSetting('payment_qr_code') ?? '';
$paymentInstructions = $db->getAppSetting('payment_instructions') ?? 'Please transfer the payment to the UPI ID listed below. After payment, enter the Transaction Reference Number (UTR) to confirm.';

// Handle Order Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'create_physical_order') {
        $customerName = trim($_POST['customer_name'] ?? '');
        $mobileNumber = trim($_POST['mobile_number'] ?? '');
        $shopName = trim($_POST['shop_name'] ?? '');
        $businessName = trim($_POST['business_name'] ?? '');
        $addressLine = trim($_POST['address_line'] ?? '');
        $landmark = trim($_POST['landmark'] ?? '');
        $city = trim($_POST['city'] ?? '');
        $state = trim($_POST['state'] ?? '');
        $pinCode = trim($_POST['pin_code'] ?? '');
        
        $productType = trim($_POST['product_type'] ?? '');
        $quantity = (int)($_POST['quantity'] ?? 1);
        $utr = trim($_POST['utr'] ?? '');
        
        $prices = [
            'plastic_stand' => 499,
            'wooden_stand' => 699,
            'paper_tent' => 499
        ];
        $names = [
            'plastic_stand' => 'QR Code Plastic Stand',
            'wooden_stand' => 'QR Code Acrylic Stand',
            'paper_tent' => 'QR Code Paper Tent (Pack of 10+)'
        ];
        
        if (empty($customerName) || empty($mobileNumber) || empty($shopName) || empty($businessName) || empty($addressLine) || empty($city) || empty($state) || empty($pinCode) || !isset($prices[$productType])) {
            $errorMsg = 'Please fill in all required fields.';
        } elseif (!preg_match('/^[0-9]{10}$/', $mobileNumber)) {
            $errorMsg = 'Please enter a valid 10-digit mobile number.';
        } elseif (!preg_match('/^\d{6}$/', $pinCode)) {
            $errorMsg = 'Please enter a valid 6-digit PIN code.';
        } else {
            $productName = $names[$productType];
            $price = $prices[$productType];
            
            try {
                $orderId = $manager->createOrder(
                    $ownerId, $customerName, $mobileNumber, $productName, $productType, $quantity, $price,
                    $shopName, $businessName, $addressLine, $landmark, $city, $state, $pinCode
                );
                
                // If UTR provided, update payment status
                if (!empty($utr) && strlen($utr) >= 6) {
                    $manager->updatePaymentStatus($orderId, $utr, 'Verification Pending');
                    write_debug_log('Physical QR Order', "User #{$ownerId} placed order #{$orderId} with UTR: {$utr}");
                } else {
                    write_debug_log('Physical QR Order', "User #{$ownerId} placed order #{$orderId} (Payment Pending)");
                }
                
                $_SESSION['physical_order_success'] = '🎉 Order #' . $orderId . ' received successfully! Your physical QR display will be processed and delivered within 7–10 business days.';
                redirect('/?route=business/physical-stand');
            } catch (Exception $e) {
                $errorMsg = 'Failed to place order: ' . $e->getMessage();
            }
        }
    }
}

// Fetch existing user orders
$userOrders = $manager->getOrdersByUserId($ownerId);

function getPhysicalProductImages($productId) {
    if ($productId === 'plastic_stand') {
        return [
            'uploads/products/plastic1.jpeg',
            'uploads/products/plastic2.jpeg',
            'uploads/products/plastic3.jpeg'
        ];
    } elseif ($productId === 'wooden_stand') {
        return [
            'uploads/products/acralic1.jpeg',
            'uploads/products/acralic2.jpeg',
            'uploads/products/acralic3.jpeg'
        ];
    } elseif ($productId === 'paper_tent') {
        return [
            'uploads/products/Paper1.jpeg',
            'uploads/products/Paper2.jpeg',
            'uploads/products/Paper3.jpeg'
        ];
    }
    return [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Physical QR Stands &amp; Displays — <?php echo htmlspecialchars($business['business_name']); ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    
    <style>
        :root {
            --primary-green: var(--rx-deep-blue);
            --primary-green-dark: var(--rx-deep-blue);
            --primary-green-deep: var(--rx-deep-blue);
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-300: var(--rx-soft-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --green-glow: 0 8px 24px rgba(22, 163, 74, 0.22);
            
            --slate-50: var(--rx-cloud-white);
            --slate-100: var(--rx-cloud-white);
            --slate-200: var(--rx-ice-blue);
            --slate-300: var(--rx-ice-blue);
            --slate-400: var(--rx-steel-blue);
            --slate-500: var(--rx-text-secondary);
            --slate-600: var(--rx-deep-blue);
            --slate-700: var(--rx-deep-blue);
            --slate-800: var(--rx-navy);
            --slate-900: var(--rx-navy);
            
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-xl: 22px;
            
            --card-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 6px 18px rgba(15, 23, 42, 0.04);
            --card-hover-shadow: 0 4px 12px rgba(15, 23, 42, 0.06), 0 18px 36px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white);
            color: var(--slate-900);
            font-size: 14px;
            line-height: 1.5;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container {
            display: flex;
            min-height: 100vh;
        }

        .main-content {
            flex: 1;
            padding: 1.75rem 2.25rem 3rem;
            max-width: 1480px;
            width: 100%;
            overflow-x: hidden;
        }

        /* ── Modern SaaS Hero Header ── */
        .saas-hero {
            background: var(--rx-white);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-xl);
            padding: 1.6rem 2rem;
            margin-bottom: 1.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.5rem;
            flex-wrap: wrap;
            box-shadow: var(--card-shadow);
            position: relative;
            overflow: hidden;
        }

        .saas-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: var(--green-gradient);
        }

        .hero-left {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            min-width: 0;
        }

        .hero-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-ice-blue) 100%);
            color: var(--primary-green-dark);
            border: 1px solid var(--green-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.12);
        }

        .hero-text-group {
            display: flex;
            flex-direction: column;
            gap: 0.2rem;
        }

        .hero-pill-row {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .hero-title {
            font-size: 1.45rem;
            font-weight: 800;
            color: var(--slate-900);
            letter-spacing: -0.025em;
            margin: 0;
        }

        .hero-pill-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-soft-blue);
            color: var(--primary-green-deep);
            padding: 0.24rem 0.65rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.01em;
        }

        .hero-subtitle {
            font-size: 0.84rem;
            color: var(--slate-500);
            max-width: 680px;
            line-height: 1.45;
        }

        .hero-right-actions {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .hero-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            min-height: 42px;
            padding: 0.55rem 1.15rem;
            border-radius: var(--radius-md);
            border: 1.5px solid var(--slate-200);
            background: var(--rx-white);
            color: var(--slate-700);
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 700;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .hero-action-btn:hover {
            border-color: var(--green-300);
            color: var(--primary-green-dark);
            background: var(--green-50);
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(22, 163, 74, 0.08);
        }

        /* ── Modern Section Header ── */
        .section-header-modern {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.35rem;
        }

        .section-eyebrow {
            display: inline-block;
            color: var(--primary-green);
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 0.2rem;
        }

        .section-header-modern h2 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--slate-900);
            letter-spacing: -0.02em;
            margin: 0;
        }

        .section-header-modern p {
            font-size: 0.82rem;
            color: var(--slate-500);
            margin-top: 0.2rem;
        }

        .section-trust-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--rx-white);
            border: 1px solid var(--slate-200);
            padding: 0.4rem 0.85rem;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            color: var(--slate-700);
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            white-space: nowrap;
        }

        .section-trust-pill i {
            color: var(--primary-green);
        }

        /* ── Modern SaaS Product Grid ── */
        .products-grid-modern {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .saas-card {
            background: var(--rx-white);
            border: 1.5px solid var(--slate-200);
            border-radius: var(--radius-xl);
            padding: 1.15rem;
            display: flex;
            flex-direction: column;
            box-shadow: var(--card-shadow);
            transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
            position: relative;
            box-sizing: border-box;
        }

        .saas-card:hover {
            transform: translateY(-4px);
            border-color: var(--green-300);
            box-shadow: var(--card-hover-shadow);
        }

        .card-badge-top {
            position: absolute;
            z-index: 5;
            top: 1.45rem;
            left: 1.45rem;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.32rem 0.7rem;
            border-radius: 999px;
            font-size: 0.68rem;
            font-weight: 800;
            letter-spacing: 0.02em;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .badge-popular {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-soft-blue);
            color: var(--rx-navy);
        }

        .badge-premium {
            background: var(--rx-navy);
            border: 1px solid var(--rx-deep-blue);
            color: var(--rx-cloud-white);
        }

        .badge-multi {
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            color: var(--rx-deep-blue);
        }

        /* ── Uniform Image Showcase (No Cropping, Consistent Proportions) ── */
        .slider-frame {
            width: 100%;
            height: 260px;
            border-radius: 14px;
            overflow: hidden;
            position: relative;
            background: radial-gradient(circle at center, var(--rx-white) 0%, var(--rx-cloud-white) 100%);
            border: 1px solid var(--slate-200);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .slider-inner-track {
            width: 100%;
            height: 100%;
            overflow: hidden;
        }

        .slider-slides-holder {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .slider-single-slide {
            min-width: 100%;
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.75rem;
        }

        .slider-single-slide img {
            display: block;
            width: auto;
            height: auto;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            filter: drop-shadow(0 6px 14px rgba(15, 23, 42, 0.08));
            transition: transform 0.3s ease;
        }

        .saas-card:hover .slider-single-slide img { transform: none; }

        .slider-nav-btn {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: rgba(15, 23, 42, 0.65);
            color: var(--rx-white);
            border: 1px solid rgba(255, 255, 255, 0.25);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.78rem;
            transition: all 0.18s ease;
            z-index: 6;
            backdrop-filter: blur(6px);
        }

        .slider-nav-btn:hover {
            background: rgba(15, 23, 42, 0.9);
            transform: translateY(-50%) scale(1.1);
        }

        .slider-nav-btn.prev-btn { left: 0.6rem; }
        .slider-nav-btn.next-btn { right: 0.6rem; }

        .slider-indicator-dots {
            position: absolute;
            bottom: 0.65rem;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            align-items: center;
            gap: 0.35rem;
            z-index: 6;
            background: rgba(15, 23, 42, 0.35);
            padding: 0.22rem 0.5rem;
            border-radius: 999px;
            backdrop-filter: blur(4px);
        }

        .indicator-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.5);
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .indicator-dot.active {
            background: var(--rx-white);
            width: 16px;
            border-radius: 999px;
        }

        /* ── Card Body & Details ── */
        .card-content-wrap {
            display: flex;
            flex-direction: column;
            flex: 1;
        }

        .rating-trust-row {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.76rem;
            margin-bottom: 0.35rem;
        }

        .stars-gold {
            color: #F59E0B;
            font-size: 0.8rem;
            letter-spacing: 1px;
        }

        .rating-score {
            font-weight: 800;
            color: var(--slate-800);
        }

        .review-count {
            color: var(--slate-400);
            font-size: 0.72rem;
        }

        .card-product-title {
            font-size: 1.05rem;
            font-weight: 800;
            color: var(--slate-900);
            letter-spacing: -0.015em;
            margin-bottom: 0.3rem;
            line-height: 1.3;
        }

        .card-product-desc {
            font-size: 0.78rem;
            color: var(--slate-500);
            line-height: 1.45;
            margin-bottom: 0.75rem;
        }

        .card-features-box {
            list-style: none;
            margin: 0 0 0.85rem;
            padding: 0.65rem 0.85rem;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-md);
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .card-features-box li {
            font-size: 0.74rem;
            color: var(--slate-700);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            line-height: 1.35;
        }

        .feat-icon {
            width: 16px;
            height: 16px;
            border-radius: 50%;
            background: var(--rx-ice-blue);
            color: var(--primary-green-dark);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.55rem;
            flex-shrink: 0;
        }

        .dispatch-pill {
            font-size: 0.72rem;
            color: var(--primary-green-deep);
            background: var(--rx-cloud-white);
            border: 1px solid var(--rx-ice-blue);
            padding: 0.35rem 0.7rem;
            border-radius: 8px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            width: fit-content;
            margin-top: auto;
            margin-bottom: 0.85rem;
        }

        /* ── Card Footer & Pricing CTA ── */
        .card-footer-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            padding-top: 0.85rem;
            border-top: 1.5px solid var(--slate-100);
            margin-top: auto;
        }

        .price-group {
            display: flex;
            flex-direction: column;
        }

        .main-price-row {
            display: flex;
            align-items: baseline;
            gap: 0.35rem;
        }

        .price-val {
            font-size: 1.35rem;
            font-weight: 900;
            color: var(--slate-900);
            letter-spacing: -0.02em;
            line-height: 1;
        }

        .price-unit {
            font-size: 0.72rem;
            font-weight: 600;
            color: var(--slate-400);
        }

        .strike-price {
            font-size: 0.72rem;
            color: var(--slate-400);
            text-decoration: line-through;
            font-weight: 500;
            margin-top: 2px;
        }

        .cta-order-btn {
            min-height: 42px;
            background: var(--green-gradient);
            color: var(--rx-white) !important;
            border: none;
            border-radius: var(--radius-md);
            padding: 0.55rem 1.15rem;
            font-weight: 800;
            font-size: 0.8rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.28);
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            font-family: inherit;
            white-space: nowrap;
        }

        .cta-order-btn:hover {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(22, 163, 74, 0.35);
        }

        /* ── Modern Benefits Strip ── */
        .benefits-strip {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
            background: var(--rx-white);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-lg);
            padding: 1.25rem 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--card-shadow);
        }

        .benefit-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .benefit-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--rx-cloud-white);
            color: var(--primary-green-dark);
            border: 1px solid var(--rx-soft-blue);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .benefit-text h4 {
            font-size: 0.82rem;
            font-weight: 800;
            color: var(--slate-900);
            margin: 0;
        }

        .benefit-text p {
            font-size: 0.72rem;
            color: var(--slate-500);
            margin: 0;
            line-height: 1.35;
        }

        /* ── 2-Step Modern Checkout View ── */
        #physical-checkout-view {
            max-width: 860px;
            margin: 0 auto 2.5rem;
            background: var(--rx-white);
            border: 1.5px solid var(--slate-200);
            border-radius: var(--radius-xl);
            padding: 2rem;
            box-shadow: var(--card-hover-shadow);
        }

        .checkout-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--slate-200);
            margin-bottom: 1.5rem;
            gap: 1rem;
        }

        .btn-back-catalog {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            background: var(--slate-50);
            border: 1.5px solid var(--slate-200);
            color: var(--slate-700);
            padding: 0.5rem 0.95rem;
            border-radius: var(--radius-md);
            font-size: 0.78rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.18s ease;
            font-family: inherit;
        }

        .btn-back-catalog:hover {
            background: var(--slate-100);
            color: var(--slate-900);
            border-color: var(--slate-300);
            transform: translateX(-2px);
        }

        /* ── Step Progress Indicator ── */
        .stepper-container {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.75rem;
            padding: 0.85rem 1.25rem;
            background: var(--slate-50);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-lg);
        }

        .stepper-item {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            font-size: 0.82rem;
            font-weight: 800;
            transition: all 0.2s ease;
        }

        .stepper-circle {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
            font-weight: 800;
            transition: all 0.2s ease;
        }

        .stepper-divider {
            flex: 1;
            height: 2px;
            background: var(--slate-200);
            margin: 0 1.25rem;
            border-radius: 999px;
        }

        .form-label-modern {
            display: block;
            font-size: 0.75rem;
            font-weight: 700;
            color: var(--slate-700);
            margin-bottom: 0.4rem;
        }

        .form-input-modern {
            width: 100%;
            min-height: 44px;
            padding: 0.65rem 0.95rem;
            border: 1.5px solid var(--slate-300);
            border-radius: var(--radius-md);
            background: var(--rx-white);
            color: var(--slate-900);
            font-size: 0.85rem;
            font-family: inherit;
            outline: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .form-input-modern:focus {
            border-color: var(--primary-green);
            box-shadow: 0 0 0 3px rgba(22, 163, 74, 0.15);
        }

        /* ── Orders Table Modern ── */
        .orders-container-modern {
            background: var(--rx-white);
            border: 1px solid var(--slate-200);
            border-radius: var(--radius-xl);
            padding: 1.5rem 1.75rem;
            box-shadow: var(--card-shadow);
            margin-top: 2rem;
        }

        .orders-header-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            margin-bottom: 1.25rem;
        }

        .orders-count-badge {
            font-size: 0.75rem;
            font-weight: 800;
            background: var(--slate-100);
            color: var(--slate-700);
            padding: 0.35rem 0.85rem;
            border-radius: 999px;
            border: 1px solid var(--slate-200);
        }

        .saas-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.82rem;
        }

        .saas-table th {
            text-align: left;
            padding: 0.75rem 1rem;
            background: var(--slate-50);
            color: var(--slate-500);
            font-weight: 700;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            border-bottom: 1.5px solid var(--slate-200);
        }

        .saas-table td {
            padding: 0.95rem 1rem;
            border-bottom: 1px solid var(--slate-100);
            vertical-align: middle;
        }

        .saas-table tr:last-child td {
            border-bottom: none;
        }

        .saas-table tr:hover td {
            background: var(--rx-cloud-white);
        }

        /* ── Status Pills ── */
        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.28rem 0.65rem;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 800;
            letter-spacing: 0.01em;
            white-space: nowrap;
        }

        .status-paid { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .status-verifying { background: #FEF3C7; color: #92400E; border: 1px solid #FDE68A; }
        .status-pending { background: var(--rx-cloud-white); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .status-shipped { background: var(--rx-cloud-white); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }
        .status-delivered { background: var(--rx-ice-blue); color: var(--rx-deep-blue); border: 1px solid var(--rx-ice-blue); }

        /* ── Responsive Adaptations ── */
        @media (max-width: 1100px) {
            .products-grid-modern {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .benefits-strip {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1rem;
            }
            .saas-hero {
                padding: 1.15rem;
                flex-direction: column;
                align-items: flex-start;
                gap: 1rem;
            }
            .hero-right-actions {
                width: 100%;
            }
            .hero-action-btn {
                width: 100%;
            }
            .section-header-modern {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            .products-grid-modern {
                grid-template-columns: 1fr;
                gap: 1.25rem;
            }
            .slider-frame {
                height: 240px;
            }
            .benefits-strip {
                grid-template-columns: 1fr;
                gap: 0.85rem;
                padding: 1rem;
            }
            #physical-checkout-view {
                padding: 1.25rem;
            }
            .checkout-top-bar {
                flex-direction: column;
                align-items: flex-start;
            }
            .stepper-container {
                padding: 0.65rem 0.85rem;
            }
            .form-grid-2col {
                grid-template-columns: 1fr !important;
                gap: 0.75rem !important;
            }
            .btn-action-row {
                flex-direction: column !important;
            }
            .btn-action-row button {
                width: 100% !important;
            }
            .orders-container-modern {
                padding: 1.15rem;
            }
            .saas-table {
                display: block;
                overflow-x: auto;
                white-space: nowrap;
            }
        }
    
/* PROFESSIONAL SAAS REFINEMENT — image geometry intentionally unchanged */
body{background:var(--rx-cloud-white);color:var(--rx-navy)}
.main-content{max-width:1500px;padding:1.5rem 2rem 3rem}
.saas-hero{border-radius:18px;padding:1.3rem 1.5rem;margin-bottom:1.4rem;border-color:var(--rx-border);box-shadow:0 2px 10px rgba(15,23,42,.035)}
.saas-hero::before{height:2px}
.hero-icon-box{width:48px;height:48px;border-radius:12px;box-shadow:none}
.hero-title{font-size:1.3rem}
.hero-subtitle{max-width:720px;color:var(--rx-text-secondary);font-size:.82rem}
.hero-pill-badge{padding:.22rem .55rem;font-size:.67rem}
.hero-action-btn{min-height:40px;border-radius:10px;padding:.52rem .9rem;font-size:.76rem;background:var(--rx-cloud-white)}
.section-header-modern{margin-bottom:1rem;align-items:center}
.section-eyebrow{font-size:.65rem;letter-spacing:.075em}
.section-header-modern h2{font-size:1.12rem}
.section-header-modern p{font-size:.76rem;color:var(--rx-text-secondary)}
.section-trust-pill{padding:.35rem .7rem;font-size:.68rem;box-shadow:none;background:var(--rx-cloud-white)}
.products-grid-modern{gap:1.15rem;margin-bottom:1.35rem}
.saas-card{border:1px solid var(--rx-border);border-radius:16px;padding:.9rem;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.saas-card:hover{transform:translateY(-2px);border-color:var(--rx-soft-blue);box-shadow:0 12px 28px rgba(15,23,42,.065)}
.card-badge-top{top:1.25rem;left:1.25rem;padding:.28rem .58rem;font-size:.62rem;box-shadow:0 2px 8px rgba(15,23,42,.07)}

/* EXACT SAME IMAGE DISPLAY SIZE AS SOURCE PAGE: no crop, resize, zoom or changed frame */
.slider-frame{width:100%;height:260px;margin-bottom:.8rem;border-radius:12px;background:var(--rx-cloud-white);border:1px solid var(--rx-border)}
.slider-inner-track,.slider-slides-holder{width:100%;height:100%}
.slider-single-slide{min-width:100%;width:100%;height:100%;padding:.75rem}
.slider-single-slide img{display:block;width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain;object-position:center;transform:none!important;filter:none}
.saas-card:hover .slider-single-slide img{transform:none!important}
.slider-nav-btn{width:30px;height:30px;font-size:.7rem;background:rgba(15,23,42,.72)}
.slider-nav-btn.prev-btn{left:.5rem}.slider-nav-btn.next-btn{right:.5rem}
.slider-indicator-dots{bottom:.5rem;padding:.18rem .4rem}

.card-content-wrap{padding:.05rem .08rem 0}
.card-product-title{font-size:.98rem;margin-bottom:.22rem}
.card-product-desc{font-size:.74rem;color:var(--rx-text-secondary);line-height:1.5;margin-bottom:.6rem}
.card-features-box{padding:.58rem .65rem;margin-bottom:.65rem;border-radius:10px;background:var(--rx-cloud-white);border-color:var(--rx-border);gap:.34rem}
.card-features-box li{font-size:.7rem;gap:.42rem}.feat-icon{width:15px;height:15px;font-size:.5rem}
.dispatch-pill{margin-bottom:.65rem;padding:.3rem .58rem;border-radius:7px;font-size:.66rem}
.card-footer-modern{padding:.68rem;margin-top:auto;border:1px solid var(--rx-border);border-radius:10px;background:var(--rx-cloud-white);gap:.7rem}
.price-val{font-size:1.24rem}.price-unit,.strike-price{font-size:.64rem}
.cta-order-btn{min-height:39px;padding:.5rem .82rem;border-radius:9px;font-size:.72rem;box-shadow:0 4px 12px rgba(22,163,74,.18)}
.cta-order-btn:hover{transform:translateY(-1px);box-shadow:0 6px 16px rgba(22,163,74,.24)}
.benefits-strip{padding:.95rem 1.1rem;gap:.8rem;margin-bottom:1.4rem;border-radius:14px;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.benefit-item{gap:.65rem}.benefit-icon{width:34px;height:34px;border-radius:9px;font-size:.82rem}
.benefit-text h4{font-size:.75rem}.benefit-text p{font-size:.66rem}
.orders-container-modern{padding:1.2rem;margin-top:1.35rem;border-radius:16px;box-shadow:0 2px 8px rgba(15,23,42,.025)}
.orders-header-modern{margin-bottom:.85rem}.saas-table th{padding:.65rem .75rem;font-size:.65rem;background:var(--rx-cloud-white)}
.saas-table td{padding:.78rem .75rem;font-size:.74rem}.status-pill{padding:.24rem .5rem;font-size:.64rem}
#physical-checkout-view{max-width:900px;padding:1.45rem;border-radius:18px;border:1px solid var(--rx-border);box-shadow:0 14px 34px rgba(15,23,42,.07)}
.checkout-top-bar{padding-bottom:.9rem;margin-bottom:1rem}.btn-back-catalog{padding:.45rem .72rem;border-radius:9px;font-size:.7rem}
.stepper-container{margin-bottom:1.15rem;padding:.68rem .85rem;border-radius:10px}.stepper-item{font-size:.72rem}
.stepper-circle{width:22px;height:22px;font-size:.64rem}.form-label-modern{margin-bottom:.3rem;font-size:.69rem}
.form-input-modern{min-height:42px;padding:.58rem .72rem;border-radius:9px;border-color:var(--rx-border);font-size:.78rem;background:var(--rx-white)}
.form-input-modern:focus{background:var(--rx-white);box-shadow:0 0 0 3px rgba(22,163,74,.09)}
@media(max-width:1100px){.products-grid-modern{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:768px){
.main-content{padding:.9rem}.saas-hero{padding:1rem;border-radius:14px}.hero-left{gap:.8rem;align-items:flex-start}
.hero-icon-box{width:42px;height:42px}.hero-title{font-size:1.12rem}.products-grid-modern{grid-template-columns:1fr;gap:.9rem}
.slider-frame{height:260px}.slider-single-slide img{width:auto;height:auto;max-width:100%;max-height:100%;object-fit:contain}
.benefits-strip{grid-template-columns:repeat(2,minmax(0,1fr))}#physical-checkout-view{padding:1rem}}
@media(max-width:520px){.benefits-strip{grid-template-columns:1fr}.card-footer-modern{align-items:center}.cta-order-btn{padding:.5rem .7rem}}


        /* ==========================================================
           FINAL SECTION HEADER + IMAGE CROP FIX
           ========================================================== */

        .section-header-modern{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            padding:.9rem 1rem;
            margin-bottom:1rem;
            border:1px solid var(--rx-border);
            border-radius:14px;
            background:var(--rx-white);
            box-shadow:0 2px 8px rgba(15,23,42,.025);
        }

        .section-header-copy{
            min-width:0;
        }

        .section-eyebrow{
            display:inline-flex;
            align-items:center;
            gap:.35rem;
            margin-bottom:.22rem;
            color:var(--rx-deep-blue);
            font-size:.62rem;
            font-weight:800;
            letter-spacing:.07em;
            text-transform:uppercase;
        }

        .section-title-row{
            display:flex;
            align-items:center;
            gap:.55rem;
            flex-wrap:wrap;
        }

        .section-title-row h2{
            margin:0;
            color:var(--rx-navy);
            font-size:1.08rem;
            font-weight:800;
            letter-spacing:-.015em;
        }

        .section-count-badge{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            min-height:24px;
            padding:.22rem .5rem;
            border-radius:999px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
            font-size:.6rem;
            font-weight:800;
            white-space:nowrap;
        }

        .section-header-copy p{
            margin-top:.18rem;
            color:var(--rx-text-secondary);
            font-size:.73rem;
            line-height:1.45;
        }

        .section-header-meta{
            display:flex;
            align-items:center;
            gap:.5rem;
            flex-wrap:wrap;
            justify-content:flex-end;
        }

        .section-meta-item{
            display:inline-flex;
            align-items:center;
            gap:.34rem;
            min-height:32px;
            padding:.38rem .58rem;
            border-radius:9px;
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-border);
            color:var(--rx-deep-blue);
            font-size:.64rem;
            font-weight:700;
            white-space:nowrap;
        }

        .section-meta-item i{
            color:var(--rx-deep-blue);
        }

        /* HARD IMAGE FIX:
           - no fixed crop viewport
           - no forced 260px height
           - natural image ratio
           - centered
           - never stretched
        */
        .slider-frame{
            width:100% !important;
            height:auto !important;
            min-height:0 !important;
            aspect-ratio:auto !important;
            overflow:visible !important;
            display:block !important;
            background:var(--rx-cloud-white) !important;
            border:1px solid var(--rx-border) !important;
            border-radius:12px !important;
            margin-bottom:.8rem !important;
            position:relative !important;
        }

        .slider-inner-track{
            width:100% !important;
            height:auto !important;
            overflow:hidden !important;
            border-radius:12px !important;
        }

        .slider-slides-holder{
            display:flex !important;
            width:100% !important;
            height:auto !important;
            align-items:flex-start !important;
        }

        .slider-single-slide{
            min-width:100% !important;
            width:100% !important;
            height:auto !important;
            padding:0 !important;
            display:flex !important;
            align-items:flex-start !important;
            justify-content:center !important;
            background:var(--rx-cloud-white) !important;
        }

        .slider-single-slide img{
            display:block !important;
            width:100% !important;
            height:auto !important;
            max-width:100% !important;
            max-height:none !important;
            object-fit:contain !important;
            object-position:center !important;
            transform:none !important;
            filter:none !important;
            border-radius:11px !important;
        }

        .saas-card:hover .slider-single-slide img{
            transform:none !important;
        }

        .slider-nav-btn{
            top:50% !important;
            transform:translateY(-50%) !important;
        }

        .slider-indicator-dots{
            bottom:.5rem !important;
        }

        @media(max-width:768px){
            .section-header-modern{
                flex-direction:column;
                align-items:flex-start;
                padding:.8rem;
                gap:.65rem;
            }

            .section-header-meta{
                width:100%;
                justify-content:flex-start;
            }

            .section-meta-item{
                flex:1;
                justify-content:center;
                min-width:140px;
            }

            .slider-frame{
                height:auto !important;
            }

            .slider-single-slide img{
                width:100% !important;
                height:auto !important;
                max-height:none !important;
            }
        }

</style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ SAAS HERO HEADER ═══════ -->
            <section class="saas-hero animate-fade">
                <div class="hero-left">
                    <div class="hero-icon-box">
                        <i class="fa-solid fa-store"></i>
                    </div>
                    <div class="hero-text-group">
                        <div class="hero-pill-row">
                            <h1 class="hero-title">Physical QR Stands</h1>
                            <span class="hero-pill-badge"><i class="fa-solid fa-truck-fast"></i> 7–10 Day Delivery</span>
                            <span class="hero-pill-badge" style="background:var(--rx-cloud-white); border-color:var(--rx-ice-blue); color:var(--rx-deep-blue);"><i class="fa-solid fa-qrcode"></i> Custom Google Link</span>
                        </div>
                        <p class="hero-subtitle">Turn walk-in visitors into 5-star Google reviews with custom-branded, high-durability countertop displays.</p>
                    </div>
                </div>

                <div class="hero-right-actions">
                    <a href="index.php?route=business/qr" class="hero-action-btn">
                        <i class="fa-solid fa-palette"></i>
                        Digital QR Center
                    </a>
                </div>
            </section>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($successMsg)): ?>
                <div class="alert alert-success animate-fade" style="background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--primary-green); color: var(--primary-green-deep); padding: 1rem 1.25rem; border-radius: var(--radius-md); font-size: 0.88rem; font-weight: 600; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.65rem; line-height: 1.5; box-shadow: var(--card-shadow);">
                    <i class="fa-solid fa-circle-check" style="font-size: 1.15rem; margin-top: 2px; color: var(--primary-green);"></i>
                    <span><?php echo htmlspecialchars($successMsg); ?></span>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-error animate-fade" style="background: #FEF2F2; border: 1px solid #FEE2E2; border-left: 4px solid #EF4444; color: #B91C1C; padding: 1rem 1.25rem; border-radius: var(--radius-md); font-size: 0.88rem; font-weight: 600; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.65rem; line-height: 1.5; box-shadow: var(--card-shadow);">
                    <i class="fa-solid fa-triangle-exclamation" style="font-size: 1.15rem; margin-top: 2px; color: #EF4444;"></i>
                    <span><?php echo htmlspecialchars($errorMsg); ?></span>
                </div>
            <?php endif; ?>

            <!-- ═══════ PRODUCT CATALOG VIEW ═══════ -->
            <div id="physical-catalog-view">
                
                <!-- Section Header -->
                <div class="section-header-modern">
                    <div class="section-header-copy">
                        <span class="section-eyebrow"><i class="fa-solid fa-grid-2"></i> Display Collection</span>
                        <div class="section-title-row">
                            <h2>Choose Your Physical QR Display</h2>
                            <span class="section-count-badge">3 Formats</span>
                        </div>
                        <p>Select the display style that best fits your counter, reception desk, or table setup.</p>
                    </div>

                    <div class="section-header-meta">
                        <span class="section-meta-item">
                            <i class="fa-solid fa-qrcode"></i>
                            Custom Review QR
                        </span>
                        <span class="section-meta-item">
                            <i class="fa-solid fa-truck-fast"></i>
                            7–10 Day Delivery
                        </span>
                    </div>
                </div>

                <div class="products-grid-modern">
                    
                    <!-- Product 1: Plastic Stand -->
                    <div class="saas-card">
                        <?php $plasticImages = getPhysicalProductImages('plastic_stand'); ?>
                        <span class="card-badge-top badge-popular"><i class="fa-solid fa-bolt"></i> Most Popular</span>
                        
                        <div class="slider-frame" id="slider-plastic_stand" data-current-index="0">
                            <div class="slider-inner-track">
                                <div class="slider-slides-holder">
                                    <?php foreach ($plasticImages as $img): ?>
                                        <div class="slider-single-slide">
                                            <img src="<?php echo htmlspecialchars($img); ?>" alt="QR Code Plastic Stand">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if (count($plasticImages) > 1): ?>
                                <button type="button" class="slider-nav-btn prev-btn" onclick="moveSlider('plastic_stand', -1)">&#10094;</button>
                                <button type="button" class="slider-nav-btn next-btn" onclick="moveSlider('plastic_stand', 1)">&#10095;</button>
                                <div class="slider-indicator-dots">
                                    <?php foreach ($plasticImages as $index => $img): ?>
                                        <span class="indicator-dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="setSliderSlide('plastic_stand', <?php echo $index; ?>)"></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-content-wrap">
                            <h3 class="card-product-title">QR Code Plastic Stand</h3>
                            <p class="card-product-desc">Crystal-clear scratch-resistant acrylic L-stand. Ideal for cash counters, billing desks, and reception areas.</p>

                            <ul class="card-features-box">
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Premium high-clarity transparent acrylic</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Scratch &amp; waterproof UV-cure print</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Angled ergonomic tilt for easy mobile scans</li>
                            </ul>

                            <div class="dispatch-pill">
                                <i class="fa-solid fa-box-open"></i> Prepaid Order • Fast Dispatch in 24h
                            </div>
                        </div>

                        <div class="card-footer-modern">
                            <div class="price-group">
                                <div class="main-price-row">
                                    <span class="price-val">₹499</span>
                                    <span class="price-unit">/ unit</span>
                                </div>
                                <span class="strike-price">₹899 (Save 44%)</span>
                            </div>
                            <button type="button" class="cta-order-btn" onclick="openCheckout('plastic_stand', 'QR Code Plastic Stand', 499)">
                                <i class="fa-solid fa-bag-shopping"></i> Order Now
                            </button>
                        </div>
                    </div>

                    <!-- Product 2: Acrylic / Wooden Stand -->
                    <div class="saas-card">
                        <?php $woodenImages = getPhysicalProductImages('wooden_stand'); ?>
                        <span class="card-badge-top badge-premium"><i class="fa-solid fa-gem"></i> Premium Executive</span>
                        
                        <div class="slider-frame" id="slider-wooden_stand" data-current-index="0">
                            <div class="slider-inner-track">
                                <div class="slider-slides-holder">
                                    <?php foreach ($woodenImages as $img): ?>
                                        <div class="slider-single-slide">
                                            <img src="<?php echo htmlspecialchars($img); ?>" alt="QR Code Acrylic Stand">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if (count($woodenImages) > 1): ?>
                                <button type="button" class="slider-nav-btn prev-btn" onclick="moveSlider('wooden_stand', -1)">&#10094;</button>
                                <button type="button" class="slider-nav-btn next-btn" onclick="moveSlider('wooden_stand', 1)">&#10095;</button>
                                <div class="slider-indicator-dots">
                                    <?php foreach ($woodenImages as $index => $img): ?>
                                        <span class="indicator-dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="setSliderSlide('wooden_stand', <?php echo $index; ?>)"></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-content-wrap">
                            <h3 class="card-product-title">QR Code Acrylic Stand</h3>
                            <p class="card-product-desc">Polished solid mahogany wood base with acrylic cardholder. Perfect for upscale salons, luxury hotels, clinics &amp; cafes.</p>

                            <ul class="card-features-box">
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Hand-finished natural weighted wood base</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Ultra high-definition vibrant color print</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Weighted anti-topple counter design</li>
                            </ul>

                            <div class="dispatch-pill">
                                <i class="fa-solid fa-box-open"></i> Prepaid Order • Fast Dispatch in 24h
                            </div>
                        </div>

                        <div class="card-footer-modern">
                            <div class="price-group">
                                <div class="main-price-row">
                                    <span class="price-val">₹699</span>
                                    <span class="price-unit">/ unit</span>
                                </div>
                                <span class="strike-price">₹1,199 (Save 42%)</span>
                            </div>
                            <button type="button" class="cta-order-btn" onclick="openCheckout('wooden_stand', 'QR Code Acrylic Stand', 699)">
                                <i class="fa-solid fa-bag-shopping"></i> Order Now
                            </button>
                        </div>
                    </div>

                    <!-- Product 3: Paper Tent Pack -->
                    <div class="saas-card">
                        <?php $paperImages = getPhysicalProductImages('paper_tent'); ?>
                        <span class="card-badge-top badge-multi"><i class="fa-solid fa-layer-group"></i> Multi-Table Pack</span>
                        
                        <div class="slider-frame" id="slider-paper_tent" data-current-index="0">
                            <div class="slider-inner-track">
                                <div class="slider-slides-holder">
                                    <?php foreach ($paperImages as $img): ?>
                                        <div class="slider-single-slide">
                                            <img src="<?php echo htmlspecialchars($img); ?>" alt="QR Code Paper Tent">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if (count($paperImages) > 1): ?>
                                <button type="button" class="slider-nav-btn prev-btn" onclick="moveSlider('paper_tent', -1)">&#10094;</button>
                                <button type="button" class="slider-nav-btn next-btn" onclick="moveSlider('paper_tent', 1)">&#10095;</button>
                                <div class="slider-indicator-dots">
                                    <?php foreach ($paperImages as $index => $img): ?>
                                        <span class="indicator-dot <?php echo $index === 0 ? 'active' : ''; ?>" onclick="setSliderSlide('paper_tent', <?php echo $index; ?>)"></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-content-wrap">
                            <h3 class="card-product-title">QR Code Paper Tent</h3>
                            <p class="card-product-desc">Self-standing laminated heavy cardstock tents. Lightweight, foldable, and ideal for multi-table restaurant dining.</p>

                            <ul class="card-features-box">
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Value pack of 10+ folded paper tents</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> 350 GSM matte laminated spill-proof cardstock</li>
                                <li><span class="feat-icon"><i class="fa-solid fa-check"></i></span> Dual-sided 360° QR code customer visibility</li>
                            </ul>

                            <div class="dispatch-pill">
                                <i class="fa-solid fa-boxes-stacked"></i> Pack of 10+ • Free Shipping
                            </div>
                        </div>

                        <div class="card-footer-modern">
                            <div class="price-group">
                                <div class="main-price-row">
                                    <span class="price-val">₹499</span>
                                    <span class="price-unit">/ pack (10 pcs)</span>
                                </div>
                                <span class="strike-price">₹999 (Save 50%)</span>
                            </div>
                            <button type="button" class="cta-order-btn" onclick="openCheckout('paper_tent', 'QR Code Paper Tent (Pack of 10+)', 499)">
                                <i class="fa-solid fa-bag-shopping"></i> Order Now
                            </button>
                        </div>
                    </div>

                </div>

                <!-- ═══════ SAAS BENEFITS STRIP ═══════ -->
                <div class="benefits-strip">
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fa-solid fa-bullseye"></i></div>
                        <div class="benefit-text">
                            <h4>Custom Google Link</h4>
                            <p>Pre-encoded with your verified review link</p>
                        </div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fa-solid fa-award"></i></div>
                        <div class="benefit-text">
                            <h4>Premium Quality</h4>
                            <p>Scratch-resistant &amp; waterproof finish</p>
                        </div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fa-solid fa-truck-fast"></i></div>
                        <div class="benefit-text">
                            <h4>Fast Tracked Delivery</h4>
                            <p>Doorstep shipping with tracking updates</p>
                        </div>
                    </div>
                    <div class="benefit-item">
                        <div class="benefit-icon"><i class="fa-solid fa-headset"></i></div>
                        <div class="benefit-text">
                            <h4>Dedicated Support</h4>
                            <p>Direct WhatsApp help for all orders</p>
                        </div>
                    </div>
                </div>

                <!-- ═══════ EXISTING ORDERS TABLE ═══════ -->
                <?php if (!empty($userOrders)): ?>
                <div class="orders-container-modern">
                    <div class="orders-header-modern">
                        <div>
                            <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--slate-900); margin: 0;">My Physical Stand Orders</h2>
                            <p style="font-size: 0.78rem; color: var(--slate-500); margin-top: 2px;">Track payment confirmation and courier delivery progress in real-time.</p>
                        </div>
                        <span class="orders-count-badge">
                            <?php echo count($userOrders); ?> <?php echo count($userOrders) === 1 ? 'Order' : 'Orders'; ?>
                        </span>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="saas-table">
                            <thead>
                                <tr>
                                    <th>Order #</th>
                                    <th>Product Details</th>
                                    <th>Qty &amp; Total</th>
                                    <th>Shipping Destination</th>
                                    <th>Payment Status</th>
                                    <th>Courier Status</th>
                                    <th>Order Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($userOrders as $ord): ?>
                                    <tr>
                                        <td style="font-weight: 800; color: var(--slate-900);">#<?php echo $ord['id']; ?></td>
                                        <td>
                                            <div style="font-weight: 700; color: var(--slate-900);"><?php echo htmlspecialchars($ord['product_name']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--slate-500);"><?php echo htmlspecialchars($ord['customer_name']); ?> • <?php echo htmlspecialchars($ord['mobile_number']); ?></div>
                                        </td>
                                        <td>
                                            <div style="font-weight: 800; color: var(--slate-900);">₹<?php echo number_format($ord['total_amount']); ?></div>
                                            <div style="font-size: 0.72rem; color: var(--slate-500);">Qty: <?php echo (int)$ord['quantity']; ?></div>
                                        </td>
                                        <td style="max-width: 240px; font-size: 0.78rem; line-height: 1.4; color: var(--slate-600);">
                                            <?php echo htmlspecialchars($ord['delivery_address'] ?? ($ord['address_line'] . ', ' . $ord['city'] . ', ' . $ord['state'])); ?>
                                        </td>
                                        <td>
                                            <?php if ($ord['payment_status'] === 'Paid'): ?>
                                                <span class="status-pill status-paid"><i class="fa-solid fa-circle-check"></i> Paid</span>
                                            <?php elseif ($ord['payment_status'] === 'Verification Pending'): ?>
                                                <span class="status-pill status-verifying"><i class="fa-solid fa-clock"></i> Verifying</span>
                                            <?php else: ?>
                                                <span class="status-pill status-pending"><i class="fa-solid fa-clock"></i> Pending</span>
                                            <?php endif; ?>
                                            <?php if (!empty($ord['transaction_number'])): ?>
                                                <div style="font-size: 0.68rem; color: var(--slate-500); margin-top: 3px; font-family: monospace;">UTR: <?php echo htmlspecialchars($ord['transaction_number']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php 
                                            $st = $ord['order_status'];
                                            if ($st === 'Delivered'): ?>
                                                <span class="status-pill status-delivered"><i class="fa-solid fa-truck"></i> Delivered</span>
                                            <?php elseif ($st === 'Shipped'): ?>
                                                <span class="status-pill status-shipped"><i class="fa-solid fa-box"></i> Shipped</span>
                                            <?php elseif ($st === 'Processing'): ?>
                                                <span class="status-pill status-verifying"><i class="fa-solid fa-gear fa-spin"></i> Processing</span>
                                            <?php else: ?>
                                                <span class="status-pill status-pending"><i class="fa-solid fa-hourglass-half"></i> Pending</span>
                                            <?php endif; ?>
                                            <?php if (!empty($ord['admin_notes'])): ?>
                                                <div style="font-size: 0.7rem; color: var(--primary-green-dark); margin-top: 3px; font-weight: 600;"><?php echo htmlspecialchars($ord['admin_notes']); ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 0.75rem; color: var(--slate-500); white-space: nowrap;">
                                            <?php echo date('d M Y', strtotime($ord['created_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

            </div>

            <!-- ═══════ 2-STEP INTERACTIVE CHECKOUT VIEW ═══════ -->
            <div id="physical-checkout-view" style="display: none;" class="animate-fade">
                <div class="checkout-top-bar">
                    <button type="button" class="btn-back-catalog" onclick="closeCheckout()">
                        <i class="fa-solid fa-arrow-left"></i> Back to Formats
                    </button>
                    <div style="text-align: right;">
                        <span class="section-eyebrow" style="margin-bottom: 0;">Step-by-Step Checkout</span>
                        <h2 style="font-size: 1.15rem; font-weight: 800; color: var(--slate-900); margin: 0;">Complete Your QR Stand Order</h2>
                    </div>
                </div>
                
                <!-- Stepper -->
                <div class="stepper-container">
                    <div id="step-1-indicator" class="stepper-item" style="color: var(--primary-green);">
                        <span id="step-1-badge" class="stepper-circle" style="background: var(--primary-green); color: white;">1</span>
                        Shipping &amp; Recipient Info
                    </div>
                    <div class="stepper-divider"></div>
                    <div id="step-2-indicator" class="stepper-item" style="color: var(--slate-400);">
                        <span id="step-2-badge" class="stepper-circle" style="background: var(--slate-200); color: var(--slate-500);">2</span>
                        Prepaid UPI Payment
                    </div>
                </div>

                <form method="POST" action="index.php?route=business/physical-stand" id="checkout-form">
                    <input type="hidden" name="action" value="create_physical_order">
                    <input type="hidden" name="product_type" id="checkout-product-type">

                    <!-- STEP 1: Shipping and Delivery Information -->
                    <div id="checkout-step-1-container">
                        
                        <!-- Selected Product Summary Bar -->
                        <div style="background: var(--slate-50); border: 1.5px solid var(--slate-200); border-radius: var(--radius-md); padding: 1rem 1.25rem; margin-bottom: 1.35rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                            <div>
                                <span style="font-size: 0.7rem; font-weight: 800; color: var(--slate-500); text-transform: uppercase; letter-spacing: 0.05em;">Selected Stand Model</span>
                                <div style="font-size: 1.05rem; font-weight: 800; color: var(--slate-900);" id="checkout-product-name-text">QR Code Stand</div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 1.5rem;">
                                <div>
                                    <span style="font-size: 0.7rem; font-weight: 800; color: var(--slate-500); text-transform: uppercase;">Unit Price</span>
                                    <div style="font-size: 1.15rem; font-weight: 900; color: var(--slate-900);" id="checkout-price-display">₹0</div>
                                </div>
                                <div>
                                    <label class="form-label-modern" for="checkout-quantity" style="margin-bottom: 2px;">Quantity</label>
                                    <input class="form-input-modern" type="number" name="quantity" id="checkout-quantity" min="1" max="50" value="1" oninput="recalculateTotal()" style="width: 80px; min-height: 38px; padding: 0.4rem 0.65rem; font-weight: 800; text-align: center;">
                                </div>
                            </div>
                        </div>

                        <div class="form-grid-2col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; margin-bottom: 1.1rem;">
                            <div>
                                <label class="form-label-modern" for="checkout-customer-name">Recipient Full Name *</label>
                                <input class="form-input-modern" type="text" name="customer_name" id="checkout-customer-name" required placeholder="e.g. Rahul Sharma" value="<?php echo htmlspecialchars($currentUser['name'] ?? ''); ?>">
                            </div>
                            <div>
                                <label class="form-label-modern" for="checkout-mobile-number">10-Digit Mobile Number *</label>
                                <input class="form-input-modern" type="tel" name="mobile_number" id="checkout-mobile-number" required placeholder="e.g. 9876543210" pattern="[0-9]{10}" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                            </div>
                        </div>

                        <div class="form-grid-2col" style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; margin-bottom: 1.1rem;">
                            <div>
                                <label class="form-label-modern" for="checkout-shop-name">Shop / Outlet Name *</label>
                                <input class="form-input-modern" type="text" name="shop_name" id="checkout-shop-name" required placeholder="Shop #12, Ground Floor">
                            </div>
                            <div>
                                <label class="form-label-modern" for="checkout-business-name">Business Display Name *</label>
                                <input class="form-input-modern" type="text" name="business_name" id="checkout-business-name" required placeholder="e.g. Cafe Delight" value="<?php echo htmlspecialchars($business['business_name'] ?? ''); ?>">
                            </div>
                        </div>

                        <div style="margin-bottom: 1.1rem;">
                            <label class="form-label-modern" for="checkout-address-line">Full Delivery Address *</label>
                            <input class="form-input-modern" type="text" name="address_line" id="checkout-address-line" required placeholder="Street name, Area, Building name, Flat number">
                        </div>

                        <div class="form-grid-2col" style="display: grid; grid-template-columns: 2fr 1fr 1fr 1fr; gap: 1rem; margin-bottom: 1.5rem;">
                            <div>
                                <label class="form-label-modern" for="checkout-landmark">Nearby Landmark</label>
                                <input class="form-input-modern" type="text" name="landmark" id="checkout-landmark" placeholder="Opposite City Hospital (optional)">
                            </div>
                            <div>
                                <label class="form-label-modern" for="checkout-city">City *</label>
                                <input class="form-input-modern" type="text" name="city" id="checkout-city" required placeholder="City">
                            </div>
                            <div>
                                <label class="form-label-modern" for="checkout-state">State *</label>
                                <input class="form-input-modern" type="text" name="state" id="checkout-state" required placeholder="State">
                            </div>
                            <div>
                                <label class="form-label-modern" for="checkout-pin-code">6-Digit PIN *</label>
                                <input class="form-input-modern" type="text" name="pin_code" id="checkout-pin-code" required placeholder="e.g. 110001" pattern="[0-9]{6}">
                            </div>
                        </div>

                        <!-- Order Total Summary Box -->
                        <div style="background: var(--rx-cloud-white); border: 1.5px solid var(--rx-ice-blue); border-radius: var(--radius-md); padding: 1.15rem 1.4rem; display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.5rem;">
                            <div>
                                <span style="font-size: 0.85rem; font-weight: 800; color: var(--slate-800);">Total Payable Amount:</span>
                                <div style="font-size: 0.74rem; color: var(--primary-green-dark); font-weight: 600; margin-top: 2px;">
                                    <i class="fa-solid fa-circle-check"></i> Includes 18% GST &amp; Free Express Delivery
                                </div>
                            </div>
                            <span style="font-size: 1.6rem; font-weight: 900; color: var(--primary-green-dark);" id="checkout-total-display">₹0</span>
                        </div>

                        <div class="btn-action-row" style="display: flex; gap: 0.85rem;">
                            <button type="button" class="hero-action-btn" style="flex: 1; min-height: 46px;" onclick="closeCheckout()">Cancel</button>
                            <button type="button" class="cta-order-btn" style="flex: 2; min-height: 46px; font-size: 0.88rem;" onclick="goToPaymentStep()">Proceed to Payment &amp; QR →</button>
                        </div>
                    </div>

                    <!-- STEP 2: Payment Details and Scanner -->
                    <div id="checkout-step-2-container" style="display: none;">
                        
                        <!-- Prepaid notice -->
                        <div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-left: 4px solid var(--primary-green); border-radius: var(--radius-md); padding: 1rem 1.25rem; color: var(--primary-green-deep); font-size: 0.84rem; font-weight: 600; line-height: 1.5; margin-bottom: 1.5rem; display: flex; align-items: flex-start; gap: 0.65rem;">
                            <i class="fa-solid fa-shield-check" style="font-size: 1.2rem; color: var(--primary-green); margin-top: 2px;"></i>
                            <span>This is a prepaid order. Your physical stand will be custom-manufactured with your verified Google review QR link upon transaction verification.</span>
                        </div>

                        <div style="background: var(--rx-white); border: 1.5px solid var(--slate-200); border-radius: var(--radius-lg); padding: 1.5rem; margin-bottom: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.85rem;">
                                <i class="fa-solid fa-qrcode" style="color: var(--primary-green); font-size: 1.25rem;"></i>
                                <h3 style="font-size: 1.1rem; font-weight: 800; color: var(--slate-900); margin: 0;">Scan &amp; Pay via any UPI App</h3>
                            </div>

                            <p style="font-size: 0.82rem; color: var(--slate-500); line-height: 1.5; margin-bottom: 1.25rem;">
                                <?php echo htmlspecialchars($paymentInstructions); ?>
                            </p>

                            <!-- UPI QR Code Display -->
                            <?php if (!empty($paymentQrCodePath)): ?>
                                <div style="display: flex; justify-content: center; margin-bottom: 1.25rem;">
                                    <div style="padding: 1rem; background: var(--rx-white); border: 1.5px solid var(--slate-200); border-radius: var(--radius-lg); box-shadow: var(--card-shadow); text-align: center;">
                                        <img src="<?php echo htmlspecialchars($config['app_url'] . '/' . $paymentQrCodePath); ?>" alt="UPI QR Code" style="max-width: 200px; max-height: 200px; display: block; margin: 0 auto; object-fit: contain;">
                                        <span style="font-size: 0.72rem; color: var(--slate-500); font-weight: 700; display: block; margin-top: 0.5rem;">GPay • PhonePe • Paytm • BHIM • Cred</span>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <!-- Copyable UPI ID Box -->
                            <div style="display: flex; flex-direction: column; align-items: center; background: var(--rx-cloud-white); border: 1.5px solid var(--rx-ice-blue); border-radius: var(--radius-md); padding: 0.9rem 1.25rem; margin-bottom: 1.25rem;">
                                <span style="font-size: 0.7rem; font-weight: 800; color: var(--rx-deep-blue); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 3px;">Official Merchant UPI ID</span>
                                <span style="font-size: 1.15rem; font-weight: 900; color: var(--slate-900); cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;" onclick="copyUpiId('<?php echo htmlspecialchars($paymentUpiId); ?>', this)">
                                    <?php echo htmlspecialchars($paymentUpiId); ?>
                                    <i class="fa-regular fa-copy" style="font-size: 0.95rem; color: var(--rx-deep-blue);"></i>
                                </span>
                                <span style="font-size: 0.7rem; color: var(--rx-deep-blue); margin-top: 4px; font-weight: 600;">Click UPI ID above to copy</span>
                            </div>

                            <!-- Total to Pay -->
                            <div style="background: var(--slate-50); border: 1px solid var(--slate-200); border-radius: var(--radius-md); padding: 0.95rem 1.25rem; display: flex; align-items: center; justify-content: space-between; margin-bottom: 1.25rem;">
                                <span style="font-size: 0.85rem; font-weight: 800; color: var(--slate-700);">Total Order Amount to Transfer:</span>
                                <span style="font-size: 1.45rem; font-weight: 900; color: var(--primary-green-dark);" id="checkout-total-display-step2">₹0</span>
                            </div>

                            <!-- UTR Reference Input -->
                            <div style="margin-bottom: 0;">
                                <label class="form-label-modern" for="checkout-utr">Transaction Reference ID (12-digit UTR) *</label>
                                <input class="form-input-modern" type="text" name="utr" id="checkout-utr" placeholder="e.g. 423891234567" style="font-family: monospace; font-size: 0.95rem; letter-spacing: 1px;">
                                <p style="font-size: 0.74rem; color: var(--slate-500); margin-top: 6px; line-height: 1.4;">
                                    Find the 12-digit UTR / UPI Ref ID in your payment receipt on GPay, PhonePe or Paytm after completing the payment.
                                </p>
                            </div>
                        </div>

                        <div class="btn-action-row" style="display: flex; gap: 0.85rem;">
                            <button type="button" class="hero-action-btn" style="flex: 1; min-height: 46px;" onclick="goToInfoStep()">← Back to Details</button>
                            <button type="submit" class="cta-order-btn" style="flex: 2; min-height: 46px; font-size: 0.88rem;">
                                <i class="fa-solid fa-circle-check"></i> Submit &amp; Confirm Order
                            </button>
                        </div>
                    </div>
                </form>
            </div>

        </main>
    </div>

    <script>
        // ── Smooth Product Sliders with Touch & Auto-play ──
        const sliders = {};

        function initSlider(id) {
            const slider = document.getElementById('slider-' + id);
            if (!slider) return;

            const container = slider.querySelector('.slider-slides-holder');
            const slides = slider.querySelectorAll('.slider-single-slide');
            const dotElements = slider.querySelectorAll('.indicator-dot');
            if (slides.length <= 1) return;

            sliders[id] = {
                element: slider,
                container: container,
                slides: slides,
                dots: dotElements,
                currentIndex: 0,
                intervalId: null,
                isPaused: false,
                touchStartX: 0,
                touchEndX: 0
            };

            startSliderAutoplay(id);

            slider.addEventListener('mouseenter', () => pauseSlider(id));
            slider.addEventListener('mouseleave', () => resumeSlider(id));

            slider.addEventListener('touchstart', (e) => {
                sliders[id].touchStartX = e.changedTouches[0].screenX;
                pauseSlider(id);
            }, { passive: true });

            slider.addEventListener('touchend', (e) => {
                sliders[id].touchEndX = e.changedTouches[0].screenX;
                handleSwipe(id);
                resumeSlider(id);
            }, { passive: true });
        }

        function startSliderAutoplay(id) {
            if (sliders[id].intervalId) clearInterval(sliders[id].intervalId);
            sliders[id].intervalId = setInterval(() => {
                if (sliders[id] && !sliders[id].isPaused) {
                    moveSlider(id, 1);
                }
            }, 3600);
        }

        function pauseSlider(id) {
            if (sliders[id]) sliders[id].isPaused = true;
        }

        function resumeSlider(id) {
            if (sliders[id]) sliders[id].isPaused = false;
        }

        function moveSlider(id, direction) {
            const s = sliders[id];
            if (!s) return;
            let newIndex = s.currentIndex + direction;
            if (newIndex >= s.slides.length) newIndex = 0;
            else if (newIndex < 0) newIndex = s.slides.length - 1;
            setSliderSlide(id, newIndex);
        }

        function setSliderSlide(id, index) {
            const s = sliders[id];
            if (!s) return;
            s.currentIndex = index;
            s.container.style.transform = `translateX(-${index * 100}%)`;
            s.dots.forEach((dot, idx) => {
                if (idx === index) dot.classList.add('active');
                else dot.classList.remove('active');
            });
        }

        function handleSwipe(id) {
            const s = sliders[id];
            const diff = s.touchStartX - s.touchEndX;
            if (diff > 45) moveSlider(id, 1);
            else if (diff < -45) moveSlider(id, -1);
        }

        // ── 2-Step Checkout Flow ──
        let selectedProductPrice = 0;

        function openCheckout(productType, productName, price) {
            selectedProductPrice = price;
            document.getElementById('checkout-product-type').value = productType;
            document.getElementById('checkout-product-name-text').innerText = productName;
            document.getElementById('checkout-price-display').innerText = '₹' + price;
            document.getElementById('checkout-quantity').value = 1;
            
            goToInfoStep();

            document.getElementById('physical-catalog-view').style.display = 'none';
            document.getElementById('physical-checkout-view').style.display = 'block';
            
            recalculateTotal();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function closeCheckout() {
            document.getElementById('physical-checkout-view').style.display = 'none';
            document.getElementById('physical-catalog-view').style.display = 'block';
        }

        function recalculateTotal() {
            const qty = parseInt(document.getElementById('checkout-quantity').value) || 1;
            const total = qty * selectedProductPrice;
            const formattedTotal = '₹' + total.toLocaleString('en-IN');
            document.getElementById('checkout-total-display').innerText = formattedTotal;
            document.getElementById('checkout-total-display-step2').innerText = formattedTotal;
        }

        function goToPaymentStep() {
            const qtyInput = document.getElementById('checkout-quantity');
            const nameInput = document.getElementById('checkout-customer-name');
            const phoneInput = document.getElementById('checkout-mobile-number');
            const shopInput = document.getElementById('checkout-shop-name');
            const bizInput = document.getElementById('checkout-business-name');
            const addrInput = document.getElementById('checkout-address-line');
            const cityInput = document.getElementById('checkout-city');
            const stateInput = document.getElementById('checkout-state');
            const pinInput = document.getElementById('checkout-pin-code');
            
            if (
                !qtyInput.reportValidity() || 
                !nameInput.reportValidity() || 
                !phoneInput.reportValidity() || 
                !shopInput.reportValidity() || 
                !bizInput.reportValidity() || 
                !addrInput.reportValidity() || 
                !cityInput.reportValidity() || 
                !stateInput.reportValidity() || 
                !pinInput.reportValidity()
            ) {
                return;
            }

            document.getElementById('checkout-step-1-container').style.display = 'none';
            document.getElementById('checkout-step-2-container').style.display = 'block';

            document.getElementById('step-1-indicator').style.color = 'var(--slate-400)';
            document.getElementById('step-1-badge').style.background = 'var(--slate-200)';
            document.getElementById('step-1-badge').style.color = 'var(--slate-500)';

            document.getElementById('step-2-indicator').style.color = 'var(--primary-green)';
            document.getElementById('step-2-badge').style.background = 'var(--primary-green)';
            document.getElementById('step-2-badge').style.color = 'white';

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function goToInfoStep() {
            document.getElementById('checkout-step-2-container').style.display = 'none';
            document.getElementById('checkout-step-1-container').style.display = 'block';

            document.getElementById('step-1-indicator').style.color = 'var(--primary-green)';
            document.getElementById('step-1-badge').style.background = 'var(--primary-green)';
            document.getElementById('step-1-badge').style.color = 'white';

            document.getElementById('step-2-indicator').style.color = 'var(--slate-400)';
            document.getElementById('step-2-badge').style.background = 'var(--slate-200)';
            document.getElementById('step-2-badge').style.color = 'var(--slate-500)';
        }

        function copyUpiId(text, el) {
            navigator.clipboard.writeText(text);
            const originalHTML = el.innerHTML;
            el.innerHTML = '<span style="color: var(--primary-green); font-size: 1rem;"><i class="fa-solid fa-check"></i> Copied to clipboard!</span>';
            setTimeout(() => {
                el.innerHTML = originalHTML;
            }, 1800);
        }

        window.addEventListener('DOMContentLoaded', () => {
            initSlider('plastic_stand');
            initSlider('wooden_stand');
            initSlider('paper_tent');
        });
    </script>
</body>
</html>
