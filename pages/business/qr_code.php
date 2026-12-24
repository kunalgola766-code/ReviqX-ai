<?php
/**
 * qr_code.php
 * QR Code download center and print formatting utility - Responsive.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;

// Auto-copy stand images from artifacts folder to uploads/products if missing
$destProductsDir = __DIR__ . '/../../uploads/products';
if (!is_dir($destProductsDir)) {
    mkdir($destProductsDir, 0777, true);
}
$srcArtifactsDir = 'C:/Users/user/.gemini/antigravity-ide/brain/b4d8a74f-8246-4e36-8017-fa0dd392f4c9';
if (!file_exists($destProductsDir . '/plastic_stand.png') && file_exists($srcArtifactsDir . '/qr_plastic_stand_1784389205465.png')) {
    copy($srcArtifactsDir . '/qr_plastic_stand_1784389205465.png', $destProductsDir . '/plastic_stand.png');
}
if (!file_exists($destProductsDir . '/wooden_stand.png') && file_exists($srcArtifactsDir . '/qr_wooden_stand_1784389214652.png')) {
    copy($srcArtifactsDir . '/qr_wooden_stand_1784389214652.png', $destProductsDir . '/wooden_stand.png');
}
if (!file_exists($destProductsDir . '/paper_tent.png') && file_exists($srcArtifactsDir . '/qr_paper_tent_1784389224457.png')) {
    copy($srcArtifactsDir . '/qr_paper_tent_1784389224457.png', $destProductsDir . '/paper_tent.png');
}

$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$currentUser = $db->getUserById($ownerId);
$isExpired = ($currentUser['plan_status'] ?? '') === 'expired' || ($currentUser['status'] ?? '') === 'inactive';

$successMsg = '';
$errorMsg = '';

// Load admin-configured payment settings (same as plan upgrades)
$paymentUpiId = $db->getAppSetting('payment_upi_id') ?? 'reviewflow@upi';
$paymentQrCodePath = $db->getAppSetting('payment_qr_code') ?? '';
$paymentInstructions = $db->getAppSetting('payment_instructions') ?? 'Please transfer the payment to the UPI ID listed below. After payment, enter the Transaction Reference Number (UTR) to confirm.';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'regenerate_qr') {
        $placeId = $business['place_id'];
        $funnelUrl = $business['funnel_link'];
        $uploadDir = __DIR__ . '/../../uploads/qrs/';
        if (!file_exists($uploadDir)) { mkdir($uploadDir, 0777, true); }
        $qrApiUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($funnelUrl);
        $qrCodePath = 'uploads/qrs/' . $placeId . '.png';
        $qrLocalPath = __DIR__ . '/../../' . $qrCodePath;
        if (file_exists($qrLocalPath)) { @unlink($qrLocalPath); }
        $qrImage = @file_get_contents($qrApiUrl);
        if ($qrImage) {
            if (file_put_contents($qrLocalPath, $qrImage)) {
                try { $db->updateBusiness($placeId, ['qr_code_path' => $qrCodePath]); $business = $db->getBusinessByOwnerId($ownerId); $successMsg = "QR Code regenerated successfully!"; }
                catch (Exception $e) { $errorMsg = "QR regenerated, but database update failed: " . $e->getMessage(); }
            } else { $errorMsg = "Failed to write the regenerated QR code to disk."; }
        } else { $errorMsg = "Failed to download the QR code from the generation server."; }
    } elseif ($action === 'remove_logo') {
        if ($isExpired) { $errorMsg = 'This premium customization feature is disabled because your plan has expired.'; }
        else {
            $placeId = $business['place_id'];
            if (!empty($business['logo_path']) && file_exists(__DIR__ . '/../../' . $business['logo_path'])) { @unlink(__DIR__ . '/../../' . $business['logo_path']); }
            $db->updateBusiness($placeId, ['logo_path' => null]); $business = $db->getBusinessByOwnerId($ownerId); $successMsg = 'Logo removed successfully.';
        }
    } elseif (isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($isExpired) { $errorMsg = 'This premium customization feature is disabled because your plan has expired.'; }
        else {
            $file = $_FILES['logo_file'];
            $val = SecurityHelper::validateFileUpload($file);
            if ($val['valid']) {
                $ext = $val['ext'];
                $targetDir = __DIR__ . '/../../uploads/logos/';
                if (!file_exists($targetDir)) { @mkdir($targetDir, 0755, true); }
                $placeId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $business['place_id']);
                $fileName = 'logo_' . $placeId . '.' . $ext;
                $targetFilePath = $targetDir . $fileName;
                if (move_uploaded_file($file['tmp_name'], $targetFilePath)) {
                    $logoPath = 'uploads/logos/' . $fileName;
                    $db->updateBusiness($business['place_id'], ['logo_path' => $logoPath]);
                    $business = $db->getBusinessByOwnerId($ownerId);
                    $successMsg = 'Logo uploaded successfully!';
                } else {
                    $errorMsg = 'Failed to save uploaded file.';
                }
            } else {
                $errorMsg = $val['error'];
            }
        }
    } elseif ($action === 'update_negative_review_setting') {
        $isEnabled = (isset($_POST['enable_negative_review_management']) && ($_POST['enable_negative_review_management'] == '1' || $_POST['enable_negative_review_management'] === 'true')) ? 1 : 0;
        $res = $db->updateBusiness($business['place_id'], [
            'enable_negative_review_management' => $isEnabled
        ]);
        $business = $db->getBusinessByOwnerId($ownerId);
        $successMsg = $isEnabled ? 'Negative Review Management has been enabled.' : 'Negative Review Management has been disabled.';
        $_GET['tab'] = 'negative';
    }
}

if (isset($_GET['download']) && $_GET['download'] === '1') {
    $file = __DIR__ . '/../../' . $business['qr_code_path'];
    if (file_exists($file) && is_file($file)) {
        header('Content-Description: File Transfer'); header('Content-Type: image/png');
        header('Content-Disposition: attachment; filename="' . str_replace(' ', '_', $business['business_name']) . '_Review_QR.png"');
        header('Expires: 0'); header('Cache-Control: must-revalidate'); header('Pragma: public');
        header('Content-Length: ' . filesize($file)); readfile($file); exit;
    }
}

$words = explode(' ', $business['business_name']); $initials = '';
foreach ($words as $w) { if (!empty($w)) $initials .= strtoupper($w[0]); }
$initials = substr($initials, 0, 2);
$fileStem = preg_replace('/[^\p{L}\p{N}_-]+/u', '_', $business['business_name']) ?: 'Store';
$flyerLink = $config['app_url'] . '/index.php?route=flyer/preview&place_id=' . urlencode($business['place_id']);

$dynamicQrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=H&data=" . urlencode($business['funnel_link']);
$qrCodePath = !empty($dynamicQrUrl) ? $dynamicQrUrl : ($business['qr_code_path'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Flyer | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="modules/qr-print/flyer_styles.css">
    <script src="modules/qr-print/qr_print.js?v=3"></script>
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 12px 40px rgba(0,0,0,0.1);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 20px;
            --radius-xl: 24px;
            --radius-full: 999px;
            --qr-size: 120px;
            --flyer-padding: 22px;
            --font-scale: 1.0;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        /* ── RESPONSIVE BREAKPOINTS ── */
        @media (max-width: 1024px) { .main-content { padding: 1.5rem 2rem; } }
        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }
        @media (max-width: 480px) { .main-content { padding: 0.85rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        @media (max-width: 768px) {
            .page-header-banner { padding: 1rem 1.25rem; flex-direction: column; align-items: flex-start; }
            .header-banner-right { width: 100%; justify-content: flex-start; }
        }
        @media (max-width: 480px) {
            .page-header-banner { padding: 0.85rem 1rem; }
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        @media (max-width: 480px) {
            .header-banner-left { gap: 0.6rem; }
        }

        .header-banner-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        @media (max-width: 480px) {
            .header-banner-icon { width: 38px; height: 38px; border-radius: 11px; }
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        @media (max-width: 480px) {
            .header-banner-info h1 { font-size: 1.05rem; }
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        @media (max-width: 480px) {
            .header-banner-info .header-subtitle { font-size: 0.72rem; }
        }

        .header-banner-right {
            display: flex;
            gap: 0.6rem;
        }

        @media (max-width: 768px) {
            .header-banner-right { width: 100%; }
            .header-banner-right .btn { flex: 1; justify-content: center; }
        }

        /* ── QR Layout (Tab 1: scrollable settings | sticky preview) ── */
        .qr-layout {
            display: grid;
            grid-template-columns: 460px 1fr;
            gap: 1.5rem;
            align-items: start;
        }

        @media (max-width: 1200px) { .qr-layout { grid-template-columns: 1fr; } }
        @media (max-width: 480px) { .qr-layout { gap: 1rem; } }

        /* ── Flyer Preview Container ── */
        .flyer-preview-container {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 2rem;
            display: flex;
            justify-content: center;
            align-items: center;
            box-shadow: var(--shadow-sm);
            min-height: 500px;
            position: relative;
            overflow: hidden;
        }

        @media (max-width: 768px) {
            .flyer-preview-container { padding: 1.25rem; min-height: 380px; }
        }
        @media (max-width: 480px) {
            .flyer-preview-container { padding: 0.75rem; min-height: 300px; border-radius: var(--radius-md); }
        }

        .flyer-preview-container::before {
            content: '';
            position: absolute;
            top: -80px;
            right: -80px;
            width: 250px;
            height: 250px;
            background: radial-gradient(circle, rgba(52,168,83,0.04) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        .flyer-preview-container::after {
            content: '';
            position: absolute;
            bottom: -60px;
            left: -60px;
            width: 200px;
            height: 200px;
            background: radial-gradient(circle, rgba(52,168,83,0.03) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
        }

        /* ── Sidebar Card ── */
        .sidebar-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
            height: fit-content;
        }

        @media (max-width: 480px) {
            .sidebar-card { padding: 1.25rem 1rem; gap: 1rem; }
        }

        .sidebar-card h2 {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        @media (max-width: 480px) {
            .sidebar-card h2 { font-size: 0.88rem; }
        }

        .sidebar-card .card-subtitle {
            font-size: 0.78rem;
            color: var(--gray-400);
        }

        /* ── Form Elements ── */
        .form-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .form-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.84rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
        }

        .copy-group {
            display: flex;
            gap: 0.4rem;
        }

        @media (max-width: 480px) {
            .copy-group { flex-direction: column; }
        }

        .copy-group input {
            flex: 1;
            font-size: 0.8rem;
            background: var(--gray-50);
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.3rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
            white-space: nowrap;
        }

        @media (max-width: 480px) {
            .btn { padding: 0.55rem 1rem; font-size: 0.8rem; }
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 16px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        .btn-outline {
            background: var(--rx-white);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
        }
        .btn-outline:hover {
            border-color: var(--green-500);
            color: var(--green-600);
            background: var(--green-50);
        }

        .btn-sm { padding: 0.4rem 0.85rem; font-size: 0.78rem; }

        @media (max-width: 480px) {
            .btn-sm { padding: 0.35rem 0.7rem; font-size: 0.74rem; }
        }

        /* ── Divider ── */
        .divider {
            border-top: 1px solid var(--gray-100);
        }

        /* ── Print Guide ── */
        .print-guide {
            font-size: 0.78rem;
            color: var(--gray-500);
            line-height: 1.7;
            background: var(--gray-50);
            border-radius: var(--radius-sm);
            padding: 1rem 1.15rem;
            border: 1px solid var(--gray-100);
        }
        .print-guide strong {
            color: var(--gray-700);
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.8rem;
        }

        @media (max-width: 480px) {
            .print-guide { font-size: 0.72rem; padding: 0.8rem 0.9rem; }
        }

        /* ── Toast ── */
        .toast {
            position: fixed;
            bottom: 1.5rem;
            left: 50%;
            transform: translateX(-50%) translateY(100px);
            background: var(--gray-900);
            color: var(--rx-white);
            padding: 0.7rem 1.25rem;
            border-radius: var(--radius-full);
            font-size: 0.82rem;
            font-weight: 600;
            z-index: 100;
            pointer-events: none;
            transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
            white-space: nowrap;
        }

        .flyer-card-wrapper {
            animation-delay: 0.05s;
            align-items: center;
            justify-content: center;
            display: flex;
        }

        @media (max-width: 480px) {
            .flyer-card-wrapper { transform: scale(0.85); }
        }

        .toast.show { transform: translateX(-50%) translateY(0); }

        /* ── Tabs Layout ── */
        .tabs-container {
            display: flex; gap: 0.5rem; border-bottom: 2px solid var(--gray-200);
            margin-bottom: 1.75rem; padding-bottom: 2px; flex-wrap: wrap;
            position: relative; z-index: 10;
        }

        @media (max-width: 480px) {
            .tabs-container { margin-bottom: 1.25rem; gap: 0.25rem; }
        }

        .tab-btn {
            background: none; border: none; padding: 0.75rem 1.25rem;
            font-size: 0.9rem; font-weight: 600; color: var(--gray-500);
            cursor: pointer; border-bottom: 3px solid transparent; transition: all 0.2s;
            outline: none; font-family: inherit;
        }

        @media (max-width: 480px) {
            .tab-btn { padding: 0.55rem 0.75rem; font-size: 0.78rem; }
        }

        .tab-btn:hover { color: var(--green-600); }

        .tab-btn.active {
            color: var(--green-600); border-bottom-color: var(--green-500);
            font-weight: 700;
        }

        /* ── Customizer canvas layout styling ── */
        .customizer-layout {
            display: grid;
            grid-template-columns: 500px 1fr;
            gap: 1.75rem;
            align-items: start;
            margin-top: 1rem;
        }

        @media (max-width: 1200px) { .customizer-layout { grid-template-columns: 1fr; } }
        @media (max-width: 480px) { .customizer-layout { gap: 1.25rem; } }

        .customizer-panel {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl); padding: 2rem;
            box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: 1.5rem;
        }

        @media (max-width: 480px) {
            .customizer-panel { padding: 1.5rem 1.15rem; border-radius: var(--radius-lg); }
        }

        .customizer-panel-header { border-bottom: 1px solid var(--gray-100); padding-bottom: 1.15rem; margin-bottom: -0.25rem; }
        .customizer-panel-header h2 { font-size: 1.1rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; }
        .customizer-panel-header p { font-size: 0.82rem; color: var(--gray-400); margin-top: 0.25rem; font-weight: 500; }

        .setting-section {
            background: var(--gray-50); border: 1px solid var(--gray-100);
            border-radius: var(--radius-md); padding: 1.5rem;
            display: flex; flex-direction: column; gap: 1.1rem; transition: border-color 0.2s;
        }

        @media (max-width: 480px) {
            .setting-section { padding: 1.15rem; gap: 0.85rem; }
        }

        .setting-section:hover { border-color: var(--gray-200); }
        .setting-section-header { display: flex; align-items: center; gap: 0.6rem; }
        .setting-section-icon {
            width: 32px; height: 32px; border-radius: 9px;
            display: flex; align-items: center; justify-content: center;
            font-size: 0.9rem; flex-shrink: 0;
        }
        .setting-section-icon.green { background: var(--green-100); }
        .setting-section-icon.amber { background: var(--amber-100); }
        .setting-section-icon.blue { background: var(--rx-cloud-white); }
        .setting-section-title { font-size: 0.82rem; font-weight: 700; color: var(--gray-900); }

        .logo-upload-area {
            border: 2px dashed var(--gray-200); border-radius: var(--radius-md);
            padding: 1.25rem; text-align: center; transition: border-color 0.2s, background 0.2s; cursor: pointer;
        }
        .logo-upload-area:hover { border-color: var(--green-500); background: var(--green-50); }
        .logo-upload-hint { font-size: 0.75rem; color: var(--gray-400); margin-top: 0.4rem; font-weight: 500; }

        .toggle-row { display: flex; align-items: center; justify-content: space-between; padding: 0.1rem 0; }
        .toggle-label { font-size: 0.82rem; font-weight: 600; color: var(--gray-700); }
        .toggle-switch { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
        .toggle-slider { position: absolute; cursor: pointer; inset: 0; background: var(--gray-200); border-radius: 24px; transition: 0.25s; }
        .toggle-slider::before { content: ''; position: absolute; height: 18px; width: 18px; left: 3px; bottom: 3px; background: var(--rx-white); border-radius: 50%; transition: 0.25s; box-shadow: 0 1px 4px rgba(0,0,0,0.15); }
        .toggle-switch input:checked + .toggle-slider { background: var(--green-500); }
        .toggle-switch input:checked + .toggle-slider::before { transform: translateX(20px); }

        .range-container { display: flex; flex-direction: column; gap: 0.4rem; }
        .range-header { display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: var(--gray-500); font-weight: 600; }
        .range-value { color: var(--green-700); background: var(--green-50); padding: 0.15rem 0.55rem; border-radius: var(--radius-full); font-size: 0.7rem; border: 1px solid var(--green-100); font-weight: 700; }
        
        input[type="range"] { -webkit-appearance: none; width: 100%; height: 5px; background: var(--gray-200); border-radius: 3px; outline: none; border: none; padding: 0; cursor: pointer; }
        input[type="range"]::-webkit-slider-thumb { -webkit-appearance: none; width: 20px; height: 20px; background: var(--green-gradient); border-radius: 50%; cursor: pointer; box-shadow: 0 2px 6px rgba(52,168,83,0.35); transition: transform 0.15s; }
        input[type="range"]::-webkit-slider-thumb:active { transform: scale(1.15); }
        input[type="range"]::-moz-range-thumb { width: 20px; height: 20px; background: var(--green-gradient); border-radius: 50%; cursor: pointer; border: none; box-shadow: 0 2px 6px rgba(52,168,83,0.35); }

        .preview-panel {
            display: flex; flex-direction: column; gap: 1rem; position: sticky; top: 1rem;
        }

        @media (max-width: 1200px) {
            .preview-panel { position: static; }
        }

        .preview-panel-header {
            display: flex; align-items: center; justify-content: space-between; width: 100%;
        }
        .preview-panel-header h3 { font-size: 0.875rem; font-weight: 700; color: var(--gray-900); letter-spacing: -0.01em; }
        .preview-badge {
            font-size: 0.65rem; font-weight: 700; color: var(--green-700);
            background: var(--green-100); padding: 0.2rem 0.65rem;
            border-radius: var(--radius-full); text-transform: uppercase; letter-spacing: 0.05em;
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
        .animate-fade.d1 { animation-delay: 0.05s; }
        .animate-fade.d2 { animation-delay: 0.1s; }

        /* Modular Design Selector styles */
        .design-selector-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .design-card {
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: 12px;
            padding: 1rem 0.75rem;
            cursor: pointer;
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
        }
        .design-card:hover {
            border-color: var(--green-500);
            transform: translateY(-2px);
        }
        .design-card.active {
            border-color: var(--green-500);
            background: var(--green-50);
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.08);
        }
        .design-card-icon {
            font-size: 1.6rem;
        }
        .design-card-title {
            font-size: 0.8rem;
            font-weight: 750;
            color: var(--gray-700);
            margin: 0;
            line-height: 1.2;
        }

        /* Sizes Selector styles */
        .size-selector-row, .design-selector-row {
            display: flex;
            width: 100%;
            gap: 0.5rem;
            margin-bottom: 1.25rem;
            flex-wrap: wrap;
        }
        .size-pill, .design-pill {
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            border-radius: 8px;
            padding: 0.55rem 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-600);
            cursor: pointer;
            transition: all 0.2s ease;
            flex: 1 1 auto;
            min-width: 0;
            text-align: center;
            white-space: nowrap;
        }
        .size-pill:hover, .design-pill:hover {
            border-color: var(--green-500);
            color: var(--green-600);
        }
        .size-pill.active, .design-pill.active {
            background: var(--green-500);
            border-color: var(--green-500);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(52, 168, 83, 0.2);
        }

        /* ── Tab 1 Preview Column (sticky on desktop) ── */
        .qr-preview-column {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            position: sticky;
            top: 1rem;
            align-self: start;
        }

        @media (max-width: 1200px) {
            .qr-preview-column { position: static; }
        }

        /* ── Style & Size Selectors above live preview ── */
        .qr-selectors-above {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.1rem 1.25rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        @media (max-width: 480px) {
            .qr-selectors-above { padding: 0.85rem 1rem; gap: 0.6rem; }
        }

        .selector-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .selector-group-label {
            display: flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.72rem;
            font-weight: 700;
            color: var(--gray-500);
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }

        /* Compact 4-card horizontal style selector (Tab 1 above preview) */
        .design-selector-compact-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
        }

        @media (max-width: 480px) {
            .design-selector-compact-grid { grid-template-columns: repeat(2, 1fr); gap: 0.4rem; }
        }

        .design-card-compact {
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: 10px;
            padding: 0.6rem 0.35rem;
            cursor: pointer;
            text-align: center;
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
        }

        .design-card-compact:hover {
            border-color: var(--green-500);
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(52,168,83,0.1);
        }

        .design-card-compact.active {
            border-color: var(--green-500);
            background: var(--green-50);
            box-shadow: 0 2px 10px rgba(52,168,83,0.15);
        }

        .dcc-icon { font-size: 1.15rem; line-height: 1; }

        .dcc-label {
            font-size: 0.65rem;
            font-weight: 700;
            color: var(--gray-600);
            line-height: 1.1;
        }

        .design-card-compact.active .dcc-label { color: var(--green-700); }

        /* Tab 1 size pills row */
        #qr-tab1-size-selector { margin-bottom: 0; }



        /* Sticky preview card */
        .qr-sticky-preview {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-sm);
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        @media (max-width: 480px) {
            .qr-sticky-preview { padding: 1rem; }
        }

        .qr-sticky-preview .preview-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .qr-sticky-preview .preview-panel-header h3 {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--gray-900);
        }

        /* ── Ready Made Designs Grid ── */
        .ready-made-designs-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-top: 1rem;
        }

        .ready-made-card {
            background: var(--white);
            border: 2px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: 1.25rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            box-shadow: var(--shadow-sm);
            transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
        }

        .ready-made-card:hover {
            transform: translateY(-4px);
            border-color: var(--green-400);
            box-shadow: var(--shadow-md);
        }

        .ready-made-card.active {
            border-color: var(--green-600);
            box-shadow: 0 4px 20px rgba(52, 168, 83, 0.12);
            background: var(--rx-cloud-white);
        }

        .design-preview-box {
            width: 100%;
            height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--gray-50);
            border-radius: var(--radius-md);
            overflow: hidden;
            position: relative;
            padding: 10px;
            border: 1px solid var(--gray-200);
            margin-bottom: 1rem;
        }

        .ready-made-card.active .design-preview-box {
            background: var(--rx-white);
            border-color: var(--green-200);
        }

        .design-preview-box .qr-design-container,
        .design-preview-box .a6-flyer-canvas {
            transform-origin: center center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }

        .card-details {
            width: 100%;
            text-align: left;
            margin-bottom: 1rem;
        }

        .design-name {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--gray-900);
            margin-bottom: 0.25rem;
        }

        .design-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.76rem;
            color: var(--gray-500);
            font-weight: 600;
        }

        .design-actions {
            display: flex;
            gap: 0.5rem;
            width: 100%;
        }

        .design-actions .btn {
            flex: 1;
            padding: 0.5rem;
            font-size: 0.76rem;
            border-radius: var(--radius-md);
        }

        .select-btn {
            background: var(--white);
            color: var(--gray-700);
            border: 1.5px solid var(--gray-300);
        }

        .select-btn:hover {
            border-color: var(--green-500);
            color: var(--green-600);
            background: var(--green-50);
        }

        .ready-made-card.active .select-btn {
            background: var(--green-600);
            color: var(--white);
            border-color: var(--green-600);
        }

        .ready-made-card.active .select-btn:hover {
            background: var(--green-700);
            border-color: var(--green-700);
        }

        /* ── Product Catalog Card ── */
        .product-card {
            padding: 1.75rem;
            display: flex;
            flex-direction: column;
            align-items: stretch;
            justify-content: space-between;
            border-radius: var(--radius-lg);
            background: var(--white);
            border: 1px solid var(--gray-200);
            box-shadow: var(--shadow-sm);
            transition: all 0.25s ease;
        }
        .product-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.08);
            border-color: var(--green-200);
        }

        /* ── Product Slider Carousel ── */
        .product-slider {
            position: relative;
            width: 100%;
            aspect-ratio: 1 / 1;
            margin-bottom: 1.25rem;
            border-radius: var(--radius-md);
            overflow: hidden;
            background: var(--rx-cloud-white);
            border: 1px solid var(--gray-200);
        }
        .slider-wrapper {
            width: 100%;
            height: 100%;
            position: relative;
        }
        .slides-container {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .slide {
            min-width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .slide img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: var(--radius-md);
        }
        .slider-arrow {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid var(--gray-200);
            color: var(--gray-800);
            width: 32px;
            height: 32px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 0.85rem;
            z-index: 10;
            transition: background 0.2s, color 0.2s, box-shadow 0.2s;
            box-shadow: var(--shadow-sm);
        }
        .slider-arrow:hover {
            background: var(--white);
            color: var(--green-600);
            box-shadow: var(--shadow-md);
        }
        .slider-arrow.prev { left: 10px; }
        .slider-arrow.next { right: 10px; }
        .slider-dots {
            position: absolute;
            bottom: 10px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 6px;
            z-index: 10;
        }
        .slider-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: rgba(0, 0, 0, 0.2);
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }
        .slider-dot.active {
            background: var(--green-600);
            transform: scale(1.2);
        }

        /* ==========================================================
           Reviqx AI — QR CENTER MODERN SAAS UI
           Visual layer only. Existing PHP, POST, JS, IDs and routes remain.
           ========================================================== */

        body{
            background:
                radial-gradient(circle at 96% 2%,rgba(52,168,83,.08),transparent 22rem),
                radial-gradient(circle at 7% 32%,rgba(59,130,246,.035),transparent 24rem),
                linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%) !important;
        }

        .main-content{
            position:relative !important;
            max-width:1540px !important;
            margin:0 auto !important;
            padding:1.5rem 1.8rem 2.5rem !important;
        }

        .main-content::before{
            content:"" !important;
            position:absolute !important;
            inset:0 !important;
            z-index:-1 !important;
            pointer-events:none !important;
            background-image:radial-gradient(rgba(15,23,42,.03) 1px,transparent 1px) !important;
            background-size:24px 24px !important;
            -webkit-mask-image:linear-gradient(to bottom,rgba(0,0,0,.35),transparent 44%) !important;
            mask-image:linear-gradient(to bottom,rgba(0,0,0,.35),transparent 44%) !important;
        }

        /* HEADER */
        .qrs-hero{
            position:relative;
            overflow:hidden;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            margin-bottom:1rem;
            padding:1.3rem 1.4rem;
            border:1px solid var(--rx-ice-blue);
            border-radius:20px;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.10),transparent 32%),
                linear-gradient(135deg,var(--rx-white) 0%,var(--rx-cloud-white) 100%);
            box-shadow:0 12px 32px rgba(18,38,25,.06);
        }

        .qrs-hero::before{
            content:"";
            position:absolute;
            left:0;
            top:0;
            bottom:0;
            width:4px;
            background:var(--green-gradient);
        }

        .qrs-hero-left{
            display:flex;
            align-items:center;
            gap:.9rem;
            min-width:0;
        }

        .qrs-hero-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:50px;
            height:50px;
            flex:0 0 50px;
            border-radius:15px;
            background:var(--green-gradient);
            color:var(--rx-white);
            box-shadow:0 8px 20px rgba(52,168,83,.22);
        }

        .qrs-hero-icon svg{width:21px;height:21px}

        .qrs-hero-copy h1{
            margin:0;
            color:var(--rx-navy);
            font-size:1.28rem;
            line-height:1.2;
            letter-spacing:-.03em;
        }

        .qrs-hero-copy p{
            max-width:760px;
            margin:.2rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.74rem;
            line-height:1.55;
        }

        .qrs-hero-actions{
            display:flex;
            align-items:center;
            gap:.5rem;
        }

        .qrs-hero-btn{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            gap:.4rem;
            min-height:39px;
            padding:.55rem .75rem;
            border-radius:10px;
            font-family:inherit;
            font-size:.66rem;
            font-weight:800;
            cursor:pointer;
            transition:.18s ease;
        }

        .qrs-hero-btn svg{width:14px;height:14px}

        .qrs-hero-btn.secondary{
            background:var(--rx-white);
            border:1px solid var(--rx-border);
            color:var(--rx-deep-blue);
        }

        .qrs-hero-btn.secondary:hover{
            border-color:var(--rx-soft-blue);
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
        }

        .qrs-hero-btn.primary{
            border:1px solid transparent;
            background:var(--green-gradient);
            color:var(--rx-white);
            box-shadow:0 7px 18px rgba(52,168,83,.18);
        }

        .qrs-hero-btn.primary:hover{
            transform:translateY(-1px);
            box-shadow:0 11px 24px rgba(52,168,83,.25);
        }

        /* ALERTS */
        .alert{
            margin-bottom:1rem !important;
            padding:.82rem 1rem !important;
            border-radius:12px !important;
            font-size:.76rem !important;
            line-height:1.55 !important;
            box-shadow:0 5px 16px rgba(15,23,42,.04) !important;
        }

        /* MAIN TABS */
        .qrs-main-tabs{
            display:grid !important;
            grid-template-columns:1fr 1fr !important;
            gap:.65rem !important;
            margin-bottom:1rem !important;
            padding:.45rem !important;
            border:1px solid var(--rx-border) !important;
            border-bottom:1px solid var(--rx-border) !important;
            border-radius:15px !important;
            background:var(--rx-cloud-white) !important;
            box-shadow:0 5px 16px rgba(18,38,25,.035) !important;
        }

        .qrs-main-tabs .tab-btn{
            display:flex !important;
            align-items:center !important;
            justify-content:flex-start !important;
            gap:.65rem !important;
            min-height:58px !important;
            padding:.62rem .72rem !important;
            border:1px solid transparent !important;
            border-radius:11px !important;
            background:transparent !important;
            color:var(--rx-text-secondary) !important;
            text-align:left !important;
        }

        .qrs-main-tabs .tab-btn.active{
            border-color:var(--rx-ice-blue) !important;
            background:var(--rx-white) !important;
            color:var(--rx-deep-blue) !important;
            box-shadow:0 5px 14px rgba(18,38,25,.055) !important;
        }

        .qrs-tab-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:34px;
            height:34px;
            flex:0 0 34px;
            border-radius:9px;
            background:var(--rx-border);
            color:var(--rx-text-secondary);
        }

        .qrs-main-tabs .tab-btn.active .qrs-tab-icon{
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
        }

        .qrs-tab-icon svg{width:16px;height:16px}

        .qrs-tab-copy{
            display:flex;
            flex-direction:column;
            min-width:0;
        }

        .qrs-tab-copy strong{
            color:inherit;
            font-size:.71rem;
            font-weight:800;
            line-height:1.2;
        }

        .qrs-tab-copy small{
            margin-top:.06rem;
            color:var(--rx-text-secondary);
            font-size:.58rem;
            font-weight:600;
            line-height:1.35;
        }

        /* MAGIC QR WORKSPACE */
        .qrs-workspace{
            grid-template-columns:330px minmax(0,1fr) !important;
            gap:1rem !important;
        }

        .qrs-action-panel{
            gap:0rem !important;
            padding:1rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:17px !important;
            background:var(--rx-white) !important;
            box-shadow:0 7px 22px rgba(18,38,25,.045) !important;
        }

        .qrs-action-panel h2{
            margin:0 !important;
            color:var(--rx-navy) !important;
            font-size:.9rem !important;
            font-weight:800 !important;
        }

        .qrs-action-panel .card-subtitle{
            margin-top:.15rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.68rem !important;
            line-height:1.5 !important;
        }

        .qrs-action-panel .divider{
            border-color:var(--rx-border) !important;
        }

        .form-label{
            color:var(--rx-deep-blue) !important;
            font-size:.71rem !important;
            font-weight:800 !important;
        }

        .form-control{
            min-height:42px !important;
            padding:.62rem .72rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:9px !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
            font-size:.74rem !important;
        }

        .form-control:focus{
            border-color:var(--rx-deep-blue) !important;
            box-shadow:0 0 0 3px rgba(52,168,83,.08) !important;
            background:var(--rx-white) !important;
        }

        .copy-group{
            gap:.4rem !important;
        }

        .btn{
            min-height:39px !important;
            padding:.55rem .75rem !important;
            border-radius:9px !important;
            font-size:.69rem !important;
            font-weight:800 !important;
        }

        .btn-primary{
            background:var(--green-gradient) !important;
            box-shadow:0 7px 18px rgba(52,168,83,.16) !important;
        }

        .btn-primary:hover{
            transform:translateY(-1px) !important;
            box-shadow:0 10px 22px rgba(52,168,83,.22) !important;
        }

        .btn-outline{
            border:1px solid var(--rx-border) !important;
            background:var(--rx-white) !important;
            color:var(--rx-deep-blue) !important;
        }

        .btn-outline:hover{
            border-color:var(--rx-soft-blue) !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
        }

        .print-guide{
            padding:.75rem .8rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:10px !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-text-secondary) !important;
            font-size:.67rem !important;
            line-height:1.65 !important;
        }

        .print-guide strong{
            margin-bottom:.3rem !important;
            color:var(--rx-deep-blue) !important;
            font-size:.7rem !important;
        }

        /* DESIGN / SIZE SELECTORS */
        .qrs-selector-card,
        .qr-selectors-above{
            padding:1rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:17px !important;
            background:var(--rx-white) !important;
            box-shadow:0 7px 22px rgba(18,38,25,.045) !important;
        }

        .selector-group-label{
            color:var(--rx-text-secondary) !important;
            font-size:.64rem !important;
            letter-spacing:.055em !important;
        }

        .design-selector-compact-grid{
            gap:.45rem !important;
        }

        .design-card-compact{
            min-height:66px !important;
            padding:.55rem .35rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:10px !important;
            background:var(--rx-cloud-white) !important;
        }

        .design-card-compact:hover{
            transform:translateY(-2px) !important;
            border-color:var(--rx-soft-blue) !important;
            box-shadow:0 7px 16px rgba(18,38,25,.055) !important;
        }

        .design-card-compact.active{
            border-color:var(--rx-soft-blue) !important;
            background:var(--rx-cloud-white) !important;
            box-shadow:0 6px 15px rgba(52,168,83,.08) !important;
        }

        .dcc-icon{
            font-size:1.05rem !important;
        }

        .dcc-label{
            font-size:.64rem !important;
        }

        .size-pill,
        .design-pill{
            min-height:38px !important;
            padding:.5rem .65rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:9px !important;
            background:var(--rx-white) !important;
            color:var(--rx-text-secondary) !important;
            font-size:.68rem !important;
            font-weight:800 !important;
        }

        .size-pill.active,
        .design-pill.active{
            background:var(--green-gradient) !important;
            border-color:transparent !important;
            color:var(--rx-white) !important;
            box-shadow:0 6px 14px rgba(52,168,83,.15) !important;
        }

        /* LIVE PREVIEW */
        .qr-sticky-preview,
        .preview-panel{
            gap:.75rem !important;
        }

        .preview-panel-header{
            padding:.75rem .85rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:11px !important;
            background:var(--rx-white) !important;
        }

        .preview-panel-header h3{
            color:var(--rx-deep-blue) !important;
            font-size:.75rem !important;
            font-weight:800 !important;
        }

        .preview-badge{
            padding:.24rem .5rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:7px !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
            font-size:.56rem !important;
        }

        #live-preview-box,
        .qrs-live-preview-box,
        .flyer-preview-container{
            min-height:500px !important;
            padding:1.2rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:18px !important;
            background:
                linear-gradient(45deg,var(--rx-cloud-white) 25%,transparent 25%),
                linear-gradient(-45deg,var(--rx-cloud-white) 25%,transparent 25%),
                linear-gradient(45deg,transparent 75%,var(--rx-cloud-white) 75%),
                linear-gradient(-45deg,transparent 75%,var(--rx-cloud-white) 75%),
                var(--rx-cloud-white) !important;
            background-size:20px 20px !important;
            background-position:0 0,0 10px,10px -10px,-10px 0 !important;
            box-shadow:inset 0 0 0 1px rgba(255,255,255,.55) !important;
        }

        /* READY MADE DESIGN CARDS */
        .ready-made-designs-grid{
            grid-template-columns:repeat(auto-fit,minmax(240px,1fr)) !important;
            gap:.85rem !important;
        }

        .ready-made-card{
            padding:.9rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:16px !important;
            background:var(--rx-white) !important;
            box-shadow:0 6px 20px rgba(18,38,25,.04) !important;
        }

        .ready-made-card:hover{
            transform:translateY(-4px) !important;
            border-color:var(--rx-soft-blue) !important;
            box-shadow:0 14px 30px rgba(18,38,25,.08) !important;
        }

        .ready-made-card.active{
            border-color:var(--rx-soft-blue) !important;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.07),transparent 32%),
                var(--rx-white) !important;
            box-shadow:0 10px 24px rgba(52,168,83,.09) !important;
        }

        .design-preview-box{
            height:220px !important;
            padding:.65rem !important;
            margin-bottom:.75rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:12px !important;
            background:var(--rx-cloud-white) !important;
        }

        .design-name{
            margin-bottom:.18rem !important;
            color:var(--rx-navy) !important;
            font-size:.82rem !important;
        }

        .design-meta{
            color:var(--rx-text-secondary) !important;
            font-size:.65rem !important;
        }

        .design-actions{
            gap:.4rem !important;
        }

        .design-actions .btn{
            min-height:34px !important;
            padding:.42rem .5rem !important;
            font-size:.62rem !important;
        }

        /* PHYSICAL PRODUCTS */
        #tab-content-physical{
            padding-top:.15rem;
        }

        #physical-catalog-view > div[style*="grid-template-columns"]{
            gap:1rem !important;
            margin-top:.85rem !important;
        }

        .product-card{
            padding:1rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:17px !important;
            background:var(--rx-white) !important;
            box-shadow:0 7px 22px rgba(18,38,25,.045) !important;
        }

        .product-card:hover{
            transform:translateY(-5px) !important;
            border-color:var(--rx-ice-blue) !important;
            box-shadow:0 16px 34px rgba(18,38,25,.09) !important;
        }

        .product-slider{
            margin-bottom:.85rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:13px !important;
            background:var(--rx-cloud-white) !important;
        }

        .slider-arrow{
            width:30px !important;
            height:30px !important;
            border:1px solid var(--rx-border) !important;
            background:rgba(255,255,255,.92) !important;
            color:var(--rx-deep-blue) !important;
            box-shadow:0 5px 14px rgba(18,38,25,.08) !important;
        }

        .slider-dot{
            width:7px !important;
            height:7px !important;
        }

        .slider-dot.active{
            background:var(--rx-deep-blue) !important;
        }

        /* Inline product text normalization */
        .product-card h3{
            color:var(--rx-navy) !important;
            font-size:1rem !important;
            letter-spacing:-.02em !important;
        }

        .product-card p{
            color:var(--rx-text-secondary) !important;
            font-size:.74rem !important;
            line-height:1.55 !important;
        }

        /* CHECKOUT PANELS */
        #physical-checkout-view{
            margin-top:.75rem !important;
        }

        #physical-checkout-view > div{
            border-color:var(--rx-border) !important;
            box-shadow:0 8px 25px rgba(18,38,25,.05) !important;
        }

        #checkout-step-1-container,
        #checkout-step-2-container{
            background:var(--rx-white);
        }

        #physical-checkout-view input,
        #physical-checkout-view select,
        #physical-checkout-view textarea{
            border-color:var(--rx-border) !important;
            border-radius:9px !important;
            font-family:inherit !important;
        }

        #physical-checkout-view input:focus,
        #physical-checkout-view select:focus,
        #physical-checkout-view textarea:focus{
            border-color:var(--rx-deep-blue) !important;
            box-shadow:0 0 0 3px rgba(52,168,83,.08) !important;
            outline:none !important;
        }

        /* TOAST */
        .toast{
            padding:.65rem .9rem !important;
            border-radius:9px !important;
            background:var(--rx-navy) !important;
            font-size:.68rem !important;
            box-shadow:0 10px 28px rgba(15,23,42,.18) !important;
        }

        @media(max-width:1200px){
            .qrs-workspace{
                grid-template-columns:1fr !important;
            }

            .qrs-action-panel{
                position:static !important;
            }
        }

        @media(max-width:760px){
            .main-content{
                padding:1rem !important;
            }

            .qrs-hero{
                align-items:flex-start;
                flex-direction:column;
                padding:1rem;
                border-radius:16px;
            }

            .qrs-hero-left{
                align-items:flex-start;
            }

            .qrs-hero-icon{
                width:42px;
                height:42px;
                flex-basis:42px;
                border-radius:12px;
            }

            .qrs-hero-copy h1{
                font-size:1.05rem;
            }

            .qrs-hero-copy p{
                font-size:.68rem;
            }

            .qrs-hero-actions{
                display:grid;
                grid-template-columns:1fr 1fr;
                width:100%;
            }

            .qrs-main-tabs{
                grid-template-columns:1fr !important;
            }

            .qrs-main-tabs .tab-btn{
                min-height:54px !important;
            }

            .ready-made-designs-grid{
                grid-template-columns:1fr !important;
            }

            #live-preview-box,
            .qrs-live-preview-box,
            .flyer-preview-container{
                min-height:380px !important;
                padding:.8rem !important;
            }
        }

        @media(max-width:480px){
            .main-content{
                padding:.75rem !important;
            }

            .qrs-hero-actions{
                grid-template-columns:1fr 1fr;
            }

            .design-selector-row,
            .size-selector-row {
                flex-wrap: wrap !important;
            }

            .design-pill,
            .size-pill {
                min-width: calc(50% - 0.25rem) !important;
                flex: 1 1 calc(50% - 0.25rem) !important;
            }

            .qrs-action-panel,
            .qrs-selector-card,
            .qr-selectors-above,
            .product-card{
                padding:.85rem !important;
                border-radius:14px !important;
            }

            .copy-group{
                flex-direction:column !important;
            }

            .copy-group .btn{
                width:100% !important;
            }

            .design-selector-compact-grid{
                grid-template-columns:repeat(2,1fr) !important;
            }

            #live-preview-box,
            .qrs-live-preview-box,
            .flyer-preview-container{
                min-height:300px !important;
            }
        }


        /* ==========================================================
           Reviqx AI — TYPOGRAPHY + COLOR REFINEMENT
           Final normalization layer
           ========================================================== */

        body{
            color:var(--rx-deep-blue) !important;
            font-size:14px !important;
            font-weight:400 !important;
            line-height:1.55 !important;
            -webkit-font-smoothing:antialiased !important;
            text-rendering:optimizeLegibility !important;
        }

        /* Page title */
        .qrs-hero-copy h1{
            color:var(--rx-navy) !important;
            font-size:1.42rem !important;
            font-weight:700 !important;
            line-height:1.25 !important;
            letter-spacing:-.025em !important;
        }

        .qrs-hero-copy p{
            color:var(--rx-text-secondary) !important;
            font-size:.82rem !important;
            font-weight:400 !important;
            line-height:1.55 !important;
        }

        /* Main tabs */
        .qrs-tab-copy strong{
            color:var(--rx-deep-blue) !important;
            font-size:.78rem !important;
            font-weight:650 !important;
            letter-spacing:-.005em !important;
        }

        .qrs-main-tabs .tab-btn.active .qrs-tab-copy strong{
            color:var(--rx-deep-blue) !important;
        }

        .qrs-tab-copy small{
            color:var(--rx-text-secondary) !important;
            font-size:.65rem !important;
            font-weight:400 !important;
            line-height:1.4 !important;
        }

        /* Card headings */
        .qrs-action-panel h2,
        .qr-premade-column h2,
        .qr-premade-column h3,
        .qrs-selector-card h2,
        .qrs-selector-card h3{
            color:var(--rx-navy) !important;
            font-weight:650 !important;
            letter-spacing:-.015em !important;
        }

        .qrs-action-panel h2{
            font-size:1rem !important;
            line-height:1.35 !important;
        }

        .qrs-action-panel .card-subtitle{
            color:var(--rx-text-secondary) !important;
            font-size:.76rem !important;
            font-weight:400 !important;
            line-height:1.55 !important;
        }

        /* Labels and small UI copy */
        .form-label,
        .selector-group-label{
            color:var(--rx-deep-blue) !important;
            font-size:.73rem !important;
            font-weight:600 !important;
            letter-spacing:.01em !important;
        }

        .selector-group-label{
            font-size:.69rem !important;
            text-transform:uppercase !important;
            letter-spacing:.045em !important;
        }

        .form-control{
            color:var(--rx-deep-blue) !important;
            font-size:.78rem !important;
            font-weight:400 !important;
        }

        .form-control::placeholder{
            color:var(--rx-text-secondary) !important;
            font-weight:400 !important;
        }

        /* Buttons */
        .btn,
        .qrs-hero-btn{
            font-size:.73rem !important;
            font-weight:600 !important;
            letter-spacing:0 !important;
        }

        .btn-primary,
        .qrs-hero-btn.primary{
            font-weight:650 !important;
        }

        .btn-outline,
        .qrs-hero-btn.secondary{
            color:var(--rx-deep-blue) !important;
            font-weight:550 !important;
        }

        /* Design controls */
        .dcc-label{
            color:var(--rx-deep-blue) !important;
            font-size:.7rem !important;
            font-weight:550 !important;
        }

        .design-card-compact.active .dcc-label{
            color:var(--rx-deep-blue) !important;
            font-weight:650 !important;
        }

        .size-pill,
        .design-pill{
            color:var(--rx-text-secondary) !important;
            font-size:.72rem !important;
            font-weight:550 !important;
        }

        .size-pill.active,
        .design-pill.active{
            color:var(--rx-white) !important;
            font-weight:650 !important;
        }

        /* Preview */
        .preview-panel-header h3{
            color:var(--rx-deep-blue) !important;
            font-size:.8rem !important;
            font-weight:650 !important;
        }

        .preview-badge{
            color:var(--rx-deep-blue) !important;
            font-size:.61rem !important;
            font-weight:600 !important;
            letter-spacing:.01em !important;
        }

        /* Ready-made flyer cards */
        .design-name{
            color:var(--rx-deep-blue) !important;
            font-size:.88rem !important;
            font-weight:650 !important;
            letter-spacing:-.01em !important;
        }

        .design-meta{
            color:var(--rx-text-secondary) !important;
            font-size:.7rem !important;
            font-weight:400 !important;
            line-height:1.45 !important;
        }

        .design-actions .btn{
            font-size:.67rem !important;
            font-weight:600 !important;
        }

        /* Physical product cards */
        .product-card h3{
            color:var(--rx-navy) !important;
            font-size:1.05rem !important;
            font-weight:650 !important;
            line-height:1.35 !important;
            letter-spacing:-.015em !important;
        }

        .product-card p{
            color:var(--rx-text-secondary) !important;
            font-size:.78rem !important;
            font-weight:400 !important;
            line-height:1.58 !important;
        }

        /* Normalize the inline product rating / price typography */
        .product-card span[style*="font-weight: 700"]{
            font-weight:600 !important;
        }

        .product-card span[style*="font-weight: 900"]{
            color:var(--rx-navy) !important;
            font-weight:700 !important;
        }

        /* Checkout */
        #physical-checkout-view{
            color:var(--rx-deep-blue) !important;
        }

        #physical-checkout-view h2,
        #physical-checkout-view h3,
        #physical-checkout-view h4{
            color:var(--rx-navy) !important;
            font-weight:650 !important;
            letter-spacing:-.015em !important;
        }

        #physical-checkout-view label{
            color:var(--rx-deep-blue) !important;
            font-size:.75rem !important;
            font-weight:600 !important;
        }

        #physical-checkout-view input,
        #physical-checkout-view select,
        #physical-checkout-view textarea{
            color:var(--rx-deep-blue) !important;
            font-size:.78rem !important;
            font-weight:400 !important;
        }

        /* Helper / guide copy */
        .print-guide{
            color:var(--rx-text-secondary) !important;
            font-size:.72rem !important;
            font-weight:400 !important;
            line-height:1.7 !important;
        }

        .print-guide strong{
            color:var(--rx-deep-blue) !important;
            font-size:.75rem !important;
            font-weight:650 !important;
        }

        /* Alerts + toast */
        .alert{
            font-size:.78rem !important;
            font-weight:450 !important;
            color:var(--rx-deep-blue);
        }

        .toast{
            font-size:.72rem !important;
            font-weight:550 !important;
        }

        /* Reduce overly-heavy inline weights throughout this page */
        #tab-content-default [style*="font-weight: 800"],
        #tab-content-physical [style*="font-weight: 800"]{
            font-weight:650 !important;
        }

        #tab-content-default [style*="font-weight: 700"],
        #tab-content-physical [style*="font-weight: 700"]{
            font-weight:600 !important;
        }

        #tab-content-default [style*="font-weight: 900"],
        #tab-content-physical [style*="font-weight: 900"]{
            font-weight:700 !important;
        }

        /* Better hierarchy for common inline text colors */
        #tab-content-default [style*="color: var(--gray-900)"],
        #tab-content-physical [style*="color: var(--gray-900)"]{
            color:var(--rx-navy) !important;
        }

        #tab-content-default [style*="color: var(--gray-700)"],
        #tab-content-physical [style*="color: var(--gray-700)"]{
            color:var(--rx-deep-blue) !important;
        }

        #tab-content-default [style*="color: var(--gray-600)"],
        #tab-content-physical [style*="color: var(--gray-600)"]{
            color:var(--rx-text-secondary) !important;
        }

        #tab-content-default [style*="color: var(--gray-500)"],
        #tab-content-physical [style*="color: var(--gray-500)"]{
            color:var(--rx-text-secondary) !important;
        }

        #tab-content-default [style*="color: var(--gray-400)"],
        #tab-content-physical [style*="color: var(--gray-400)"]{
            color:var(--rx-text-secondary) !important;
        }

        @media (max-width: 960px) {
            .qrs-workspace {
                grid-template-columns: 1fr !important;
                gap: 1.25rem !important;
            }
            .qrs-action-panel {
                position: static !important;
            }
            .qrs-hero {
                flex-direction: column !important;
                align-items: flex-start !important;
                gap: 1rem !important;
            }
            .qrs-hero-actions {
                width: 100% !important;
                display: flex !important;
                flex-wrap: wrap !important;
                gap: 0.5rem !important;
            }
            .qrs-hero-btn {
                flex: 1 !important;
                justify-content: center !important;
                text-align: center !important;
            }
        }

        @media (max-width: 760px) {
            body {
                font-size: 13.5px !important;
            }
            .qrs-hero-copy h1 {
                font-size: 1.18rem !important;
            }
            .qrs-hero-copy p {
                font-size: 0.76rem !important;
            }
            .qrs-selector-card {
                padding: 1rem !important;
            }
            .design-pill, .size-pill {
                font-size: 0.72rem !important;
                padding: 0.45rem 0.75rem !important;
            }
            .qrs-live-preview-box {
                padding: 1rem 0.5rem !important;
                min-height: 400px !important;
            }
        }

        /* ── Modern High-Impact Action Panel Buttons ── */
        .btn-print-cta {
            width: 100%;
            min-height: 52px;
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white) !important;
            border: none;
            border-radius: 12px;
            padding: 0.65rem 0.95rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.65rem;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(22, 163, 74, 0.28);
            transition: all 0.2s ease;
            font-family: inherit;
            text-align: left;
            position: relative;
            overflow: hidden;
            box-sizing: border-box;
        }
        .btn-print-cta:hover {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(22, 163, 74, 0.35);
        }
        .btn-print-cta:active {
            transform: translateY(0);
        }
        .btn-cta-icon-wrap {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(4px);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: var(--rx-white);
            flex-shrink: 0;
        }
        .btn-cta-text-wrap {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 0;
        }
        .btn-cta-title {
            font-size: 0.88rem;
            font-weight: 800;
            color: var(--rx-white);
            letter-spacing: -0.01em;
            line-height: 1.2;
        }
        .btn-cta-subtitle {
            font-size: 0.67rem;
            color: rgba(255, 255, 255, 0.84);
            font-weight: 500;
            margin-top: 1px;
        }
        .btn-cta-badge {
            background: rgba(255, 255, 255, 0.22);
            color: var(--rx-white);
            font-size: 0.64rem;
            font-weight: 800;
            padding: 0.25rem 0.5rem;
            border-radius: 999px;
            white-space: nowrap;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }

        /* Digital Tile Buttons */
        .btn-action-tile {
            width: 100%;
            min-height: 48px;
            background: var(--rx-white);
            border: 1.5px solid var(--rx-border);
            border-radius: 11px;
            padding: 0.5rem 0.65rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.18s ease;
            text-align: left;
            font-family: inherit;
            box-sizing: border-box;
        }
        .btn-action-tile:hover {
            border-color: var(--rx-ice-blue);
            background: var(--rx-cloud-white);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.04);
        }
        .btn-action-tile.download-png:hover {
            border-color: var(--rx-ice-blue);
            background: var(--rx-cloud-white);
        }
        .btn-action-tile.download-pdf:hover {
            border-color: #FECACA;
            background: #FEF2F2;
        }
        .tile-icon-box {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.88rem;
            flex-shrink: 0;
        }
        .tile-copy {
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .tile-title {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--rx-navy);
            line-height: 1.2;
        }
        .tile-meta {
            font-size: 0.62rem;
            font-weight: 600;
            color: var(--rx-text-secondary);
            margin-top: 1px;
        }

        /* Plain QR Button */
        .btn-plain-qr-download {
            width: 100%;
            min-height: 46px;
            background: var(--rx-cloud-white);
            border: 1.5px solid var(--rx-border);
            border-radius: 11px;
            padding: 0.55rem 0.8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.18s ease;
            font-family: inherit;
            box-sizing: border-box;
        }
        .btn-plain-qr-download:hover {
            background: var(--rx-cloud-white);
            border-color: var(--rx-border);
            transform: translateY(-1px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.04);
        }
        .raw-qr-icon {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            background: var(--rx-navy);
            color: var(--rx-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.82rem;
            flex-shrink: 0;
        }
        .raw-qr-title {
            font-size: 0.78rem;
            font-weight: 800;
            color: var(--rx-navy);
            line-height: 1.2;
        }
        .raw-qr-subtitle {
            font-size: 0.62rem;
            color: var(--rx-text-secondary);
            font-weight: 500;
        }
        .raw-qr-badge {
            font-size: 0.6rem;
            font-weight: 700;
            background: var(--rx-border);
            color: var(--rx-deep-blue);
            padding: 0.18rem 0.45rem;
            border-radius: 6px;
            white-space: nowrap;
        }

        /* Regenerate QR Button */
        .btn-regenerate-qr {
            width: 100%;
            min-height: 36px;
            background: transparent;
            border: 1px dashed #F59E0B;
            border-radius: 9px;
            color: #B45309;
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.45rem 0.75rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            cursor: pointer;
            transition: all 0.18s ease;
            font-family: inherit;
        }
        .btn-regenerate-qr:hover {
            background: #FFFBEB;
            border-style: solid;
            border-color: #D97706;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <section class="qrs-hero animate-fade">
                <div class="qrs-hero-left">
                    <div class="qrs-hero-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="6" height="6"/>
                            <rect x="15" y="3" width="6" height="6"/>
                            <rect x="3" y="15" width="6" height="6"/>
                            <path d="M15 15h3v3h3v3h-6z"/>
                        </svg>
                    </div>
                    <div class="qrs-hero-copy">
                        <h1>QR Code & Print Center</h1>
                        <p>Create, customize, download and print your review QR materials or order ready-to-use physical QR displays.</p>
                    </div>
                </div>

                <div class="qrs-hero-actions">
                    <a href="index.php?route=business/physical-stand" class="qrs-hero-btn" style="background: rgba(255,255,255,0.95); color: var(--rx-deep-blue); text-decoration: none; border: 1.5px solid var(--rx-soft-blue); font-weight: 700; display: inline-flex; align-items: center; gap: 0.45rem;">
                        <i class="fa-solid fa-store" style="color: var(--rx-deep-blue);"></i>
                        Physical Stand
                        <span style="background: var(--rx-ice-blue); color: var(--rx-deep-blue); font-size: 0.62rem; font-weight: 800; padding: 0.15rem 0.4rem; border-radius: 999px;">NEW</span>
                    </a>

                    <button onclick="downloadFlyerPdf('<?= $fileStem ?>_Review_Flyer', 'a6')" class="qrs-hero-btn primary">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                        </svg>
                        Download PDF
                    </button>
                </div>
            </section>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($successMsg)): ?>
                <div class="alert alert-success animate-fade" style="background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); padding: 0.9rem 1.2rem; border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 500; margin-bottom: 1.25rem; display: flex; align-items: flex-start; gap: 0.6rem; line-height: 1.5;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <span><?php echo htmlspecialchars($successMsg); ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-error animate-fade" style="background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); padding: 0.9rem 1.2rem; border-radius: var(--radius-md); font-size: 0.85rem; font-weight: 500; margin-bottom: 1.25rem; display: flex; align-items: flex-start; gap: 0.6rem; line-height: 1.5;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <span><?php echo htmlspecialchars($errorMsg); ?></span>
                </div>
            <?php endif; ?>

            <!-- ═══════ DIGITAL QR WORKSPACE ═══════ -->
            <div id="tab-content-default" class="animate-fade">
                <div class="qr-layout qrs-workspace" style="display: grid; grid-template-columns: 340px 1fr; gap: 1.75rem; align-items: start;">
                    
                    <!-- LEFT: Action Panel with Enhanced Buttons -->
                    <aside class="sidebar-card qrs-action-panel animate-fade d2" style="position: sticky; top: 1rem; background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-xl); padding: 1.5rem; box-shadow: var(--shadow-sm);">
                        <div>
                            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                                <div style="width: 28px; height: 28px; border-radius: 8px; background: var(--green-50); color: var(--green-600); display: flex; align-items: center; justify-content: center; font-size: 0.85rem;">
                                    <i class="fa-solid fa-qrcode"></i>
                                </div>
                                <h2 style="font-size: 1.05rem; font-weight: 800; color: var(--gray-900); margin: 0;">Review Placement</h2>
                            </div>
                            <p class="card-subtitle" style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.45;">Promote your review link at billing desks, table displays, or digital invoices.</p>
                        </div>

                        <div style="height: 1px; background: var(--gray-100); margin: 1rem 0;"></div>

                        <!-- Live Funnel URL Copy -->
                        <div class="form-group" style="margin-bottom: 1.25rem;">
                            <label class="form-label" style="font-size: 0.72rem; font-weight: 700; color: var(--gray-600); text-transform: uppercase; letter-spacing: 0.05em; display: flex; align-items: center; justify-content: space-between;">
                                <span>Direct Review URL</span>
                                <span style="color: var(--green-600); font-weight: 800; font-size: 0.7rem;">● LIVE</span>
                            </label>
                            <div class="copy-group" style="display: flex; gap: 0.4rem;">
                                <input class="form-control" type="text" readonly value="<?php echo htmlspecialchars($business['funnel_link']); ?>" id="funnel-url-field" style="font-size: 0.78rem; background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.55rem 0.75rem;">
                                <button class="btn btn-outline btn-sm" onclick="copyFunnelLink()" style="font-weight: 700; border-radius: var(--radius-sm); padding: 0 0.85rem; font-size: 0.78rem; border: 1.5px solid var(--gray-300); color: var(--gray-700); cursor: pointer; white-space: nowrap;">
                                    <i class="fa-regular fa-copy"></i> Copy
                                </button>
                            </div>
                        </div>

                        <!-- High-Impact Action Buttons -->
                        <div style="display: flex; flex-direction: column; gap: 0.65rem;">
                            
                            <!-- Dual Digital Downloads Grid -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem;">
                                <button type="button" onclick="downloadFlyerImage('<?= $fileStem ?>_Review_Flyer', 4)" class="btn-action-tile download-png">
                                    <div class="tile-icon-box" style="color: var(--rx-deep-blue); background: var(--rx-cloud-white);">
                                        <i class="fa-solid fa-image"></i>
                                    </div>
                                    <div class="tile-copy">
                                        <span class="tile-title">Save Image</span>
                                        <span class="tile-meta">PNG HD</span>
                                    </div>
                                </button>

                                <button type="button" onclick="downloadFlyerPdf('<?= $fileStem ?>_Review_Flyer', 'a6')" class="btn-action-tile download-pdf">
                                    <div class="tile-icon-box" style="color: #DC2626; background: #FEF2F2;">
                                        <i class="fa-solid fa-file-pdf"></i>
                                    </div>
                                    <div class="tile-copy">
                                        <span class="tile-title">Save PDF</span>
                                        <span class="tile-meta">Print Ready</span>
                                    </div>
                                </button>
                            </div>

                            <!-- Download Plain QR Code without Branding -->
                            <button type="button" onclick="downloadQrOnly('<?php echo htmlspecialchars($business['qr_code_path']); ?>', '<?= $fileStem ?>_Plain_QR')" class="btn-plain-qr-download">
                                <div style="display: flex; align-items: center; gap: 0.55rem;">
                                    <div class="raw-qr-icon">
                                        <i class="fa-solid fa-qrcode"></i>
                                    </div>
                                    <div style="text-align: left;">
                                        <div class="raw-qr-title">Download Plain QR</div>
                                        <div class="raw-qr-subtitle">Raw PNG • No Platform Branding</div>
                                    </div>
                                </div>
                                <span class="raw-qr-badge">Raw PNG</span>
                            </button>

                            <!-- Regenerate QR Code -->
                            <form method="POST" onsubmit="return confirm('Are you sure you want to regenerate your QR Code? This will refresh your direct URL encoding.');" style="width: 100%; margin-top: 0.15rem;">
                                <input type="hidden" name="action" value="regenerate_qr">
                                <button type="submit" class="btn-regenerate-qr">
                                    <i class="fa-solid fa-arrows-rotate"></i>
                                    <span>Regenerate QR Code Link</span>
                                </button>
                            </form>
                        </div>

                        <!-- Physical Stand Promo Banner Card -->
                        <div style="margin-top: 1.15rem; background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-ice-blue) 100%); border: 1.5px solid var(--rx-soft-blue); border-radius: 12px; padding: 1rem; position: relative; overflow: hidden;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.4rem;">
                                <span style="font-size: 0.66rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; color: var(--rx-deep-blue); background: var(--rx-ice-blue); padding: 0.2rem 0.5rem; border-radius: 999px;">
                                    Hardware & Stand
                                </span>
                                <span style="font-size: 0.72rem; font-weight: 800; color: var(--rx-deep-blue);">From ₹499</span>
                            </div>
                            <div style="font-size: 0.88rem; font-weight: 800; color: var(--rx-deep-blue); margin-bottom: 0.25rem;">
                                Want a Physical QR Stand?
                            </div>
                            <p style="font-size: 0.72rem; color: var(--rx-deep-blue); line-height: 1.45; margin-bottom: 0.75rem;">
                                Order premium acrylic, wooden, or tent table stands printed and shipped to your address.
                            </p>
                            <a href="index.php?route=business/physical-stand" style="display: flex; align-items: center; justify-content: center; gap: 0.4rem; width: 100%; background: var(--rx-deep-blue); color: var(--rx-white); text-decoration: none; font-size: 0.78rem; font-weight: 800; padding: 0.55rem 0.85rem; border-radius: 8px; box-shadow: 0 2px 6px rgba(22, 163, 74, 0.2); transition: all 0.18s ease; box-sizing: border-box;">
                                <i class="fa-solid fa-store"></i> View Physical QR Stands &rarr;
                            </a>
                        </div>
                    </aside>

                    <!-- RIGHT: Design Style & Live Preview Workspace -->
                    <div class="qr-premade-column qrs-design-workspace animate-fade d1" style="display: flex; flex-direction: column;">
                        
                        <!-- Selectors Card -->
                        <div class="qrs-selector-card" style="background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-xl); padding: 1.5rem; box-shadow: var(--shadow-sm); margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 1.25rem;">
                            <!-- Design Selector -->
                            <div>
                                <div style="display: flex; align-items: center; gap: 0.4rem; font-size: 0.74rem; font-weight: 800; color: var(--gray-700); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.65rem;">
                                    <i class="fa-solid fa-palette" style="color: var(--green-600);"></i> Choose Design Theme
                                </div>
                                <div class="design-selector-row" id="qr-tab1-design-selector" style="margin-bottom: 0; display: flex; width: 100%; gap: 0.5rem; flex-wrap: wrap;">
                                    <div class="design-pill active" onclick="selectDesignStyle('classic')" data-design="classic">
                                        <i class="fa-solid fa-star" style="font-size: 0.72rem; margin-right: 0.3rem;"></i> Classic
                                    </div>
                                    <div class="design-pill" onclick="selectDesignStyle('minimalist')" data-design="minimalist">
                                        <i class="fa-solid fa-feather" style="font-size: 0.72rem; margin-right: 0.3rem;"></i> Minimalist
                                    </div>
                                    <div class="design-pill" onclick="selectDesignStyle('vibrant')" data-design="vibrant">
                                        <i class="fa-solid fa-bolt" style="font-size: 0.72rem; margin-right: 0.3rem;"></i> Vibrant
                                    </div>
                                    <div class="design-pill" onclick="selectDesignStyle('compact')" data-design="compact" style="display: none;">
                                        <i class="fa-solid fa-table-cells" style="font-size: 0.72rem; margin-right: 0.3rem;"></i> Compact
                                    </div>
                                    <div class="design-pill" onclick="selectDesignStyle('plain')" data-design="plain">
                                        <i class="fa-solid fa-qrcode" style="font-size: 0.72rem; margin-right: 0.3rem;"></i> Plain QR
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Hidden Inputs for selected options -->
                        <input type="hidden" id="selected-design-input" value="classic">

                        <!-- Hidden Full-Size Render for printing and download capturing -->
                        <div style="position: absolute; left: -9999px; top: -9999px; overflow: visible;">
                            <div id="active-flyer-render-container"></div>
                        </div>

                        <!-- Live Preview Card with Responsive Auto-Centering -->
                        <div style="background: var(--white); border: 1px solid var(--gray-200); border-radius: var(--radius-xl); padding: 1.75rem; box-shadow: var(--shadow-sm); display: flex; flex-direction: column; align-items: center; justify-content: center; min-height: 560px;">
                            <div style="font-size: 0.76rem; font-weight: 800; color: var(--gray-700); text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 1.25rem; align-self: flex-start; display: flex; align-items: center; justify-content: space-between; width: 100%; flex-wrap: wrap; gap: 0.5rem;">
                                <div style="display: flex; align-items: center; gap: 0.45rem;">
                                    <i class="fa-solid fa-eye" style="color: var(--green-600);"></i> Live Instant Preview
                                </div>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button type="button" onclick="downloadFlyerImage('<?= $fileStem ?>_Review_Flyer', 4)" class="btn" style="font-size: 0.74rem; font-weight: 700; padding: 0.4rem 0.85rem; height: auto; display: inline-flex; align-items: center; gap: 0.35rem; background: var(--green-gradient); color: var(--rx-white); border: none; box-shadow: 0 2px 6px rgba(52,168,83,0.15); border-radius: 7px; cursor: pointer;">
                                        <i class="fa-solid fa-download"></i> Save Image
                                    </button>
                                    <button type="button" onclick="downloadFlyerPdf('<?= $fileStem ?>_Review_Flyer', 'a6')" class="btn btn-outline" style="font-size: 0.74rem; font-weight: 700; padding: 0.4rem 0.85rem; height: auto; display: inline-flex; align-items: center; gap: 0.35rem; border: 1.5px solid var(--gray-300); color: var(--gray-700); border-radius: 7px; background: transparent; cursor: pointer;">
                                        <i class="fa-regular fa-file-pdf"></i> Save PDF
                                    </button>
                                </div>
                            </div>

                            <div style="width: 100%; display: flex; align-items: center; justify-content: center; background: var(--rx-cloud-white); border-radius: var(--radius-lg); border: 1.5px dashed var(--gray-300); padding: 2rem 1rem; box-sizing: border-box; overflow: hidden; min-height: 480px; position: relative;" id="live-preview-box" class="qrs-live-preview-box">
                                <div id="live-preview-container" style="display: flex; align-items: center; justify-content: center; transition: transform 0.2s ease;"></div>
                            </div>
                        </div>

                        <!-- Hidden compiled source templates -->
                        <div style="display: none;" id="templates-source-container">
                            <?php
                            $bizName = $business['business_name'];
                            $logoPath = $business['logo_path'];
                            $dynamicQrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=H&data=" . urlencode($business['funnel_link']);
                            $qrCodePath = !empty($dynamicQrUrl) ? $dynamicQrUrl : $business['qr_code_path'];
                            $theme = 'theme-modern';
                            $template = 'normal';
                            $offer = 'Get 10% Discount on Next Visit!';
                            $showName = true;
                            $qrSize = 120;
                            $padding = 15;
                            $fontScale = 1.0;
                            $initials = $initials;
                            ?>
                            <!-- Flyer sizes (A6) -->
                            <div data-design="classic" data-size="flyer">
                                <?php $design = 'default'; $size = 'flyer'; include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                            </div>
                            <div data-design="minimalist" data-size="flyer">
                                <?php $design = 'minimalist'; $size = 'flyer'; include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                            </div>
                            <div data-design="vibrant" data-size="flyer">
                                <?php $design = 'vibrant_gradient'; $size = 'flyer'; include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                            </div>
                            <div data-design="compact" data-size="flyer">
                                <?php $design = 'compact_clean'; $size = 'flyer'; include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                            </div>
                            <div data-design="plain" data-size="flyer">
                                <?php $design = 'plain'; $size = 'flyer'; include __DIR__ . '/../../modules/qr-print/flyer_template.php'; ?>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <div style="height: 2.5rem;"></div>

        </main>
    </div>

    <!-- Toast -->
    <div class="toast" id="toast">Copied to clipboard!</div>

    <script>
        const baseFlyerUrl = "<?php echo $flyerLink; ?>";

        function copyFunnelLink() {
            const field = document.getElementById("funnel-url-field");
            if (!field) return;
            field.select(); 
            field.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(field.value).then(() => {
                const toast = document.getElementById('toast');
                if (toast) {
                    toast.classList.add('show');
                    clearTimeout(toast._timeout);
                    toast._timeout = setTimeout(() => { toast.classList.remove('show'); }, 2000);
                }
            });
        }

        // Selection Logic for Ready-Made Designs and Live Preview
        function selectDesign(designName) {
            document.getElementById('selected-design-input').value = designName;

            // Find the source template in our hidden container
            const sourceTemplate = document.querySelector(`#templates-source-container [data-design="${designName}"][data-size="flyer"]`);
            if (!sourceTemplate) return;

            const targetDesign = sourceTemplate.querySelector('.qr-design-container, .a6-flyer-canvas');
            if (!targetDesign) return;

            // Sync with the visible live preview box
            const livePreviewContainer = document.getElementById('live-preview-container');
            if (livePreviewContainer) {
                livePreviewContainer.innerHTML = '';
                const previewClone = targetDesign.cloneNode(true);
                previewClone.removeAttribute('id');
                
                // Force exact design dimensions on the preview clone to prevent layout collapse/stretching
                previewClone.style.width = '300px';
                previewClone.style.height = '454px';
                livePreviewContainer.appendChild(previewClone);

                // Adjust scale for mobile viewport
                adjustMobilePreviewScale();
            }

            // Sync with hidden 1:1 render container for printing/downloads
            const hiddenContainer = document.getElementById('active-flyer-render-container');
            if (hiddenContainer) {
                hiddenContainer.innerHTML = '';
                const printClone = targetDesign.cloneNode(true);
                printClone.id = 'flyer-card';
                printClone.style.transform = 'none';
                printClone.style.margin = '0';
                
                printClone.style.width = '300px';
                printClone.style.height = '454px';
                hiddenContainer.appendChild(printClone);
            }
        }

        function selectDesignStyle(designName) {
            document.querySelectorAll('#qr-tab1-design-selector .design-pill').forEach(pill => {
                pill.classList.remove('active');
            });
            const activePill = document.querySelector(`#qr-tab1-design-selector .design-pill[data-design="${designName}"]`);
            if (activePill) activePill.classList.add('active');

            selectDesign(designName);
        }

        // Mobile responsive preview scaling
        function adjustMobilePreviewScale() {
            const previewBox = document.getElementById('live-preview-box');
            const previewContainer = document.getElementById('live-preview-container');
            if (!previewBox || !previewContainer || !previewContainer.firstElementChild) return;

            const target = previewContainer.firstElementChild;
            const targetWidth = target.offsetWidth || 300;
            const boxWidth = previewBox.clientWidth - 32; // subtracting padding

            if (boxWidth < targetWidth && targetWidth > 0) {
                const scale = boxWidth / targetWidth;
                previewContainer.style.transform = `scale(${scale})`;
                previewContainer.style.transformOrigin = 'center center';
            } else {
                previewContainer.style.transform = 'none';
            }
        }

        window.addEventListener('resize', adjustMobilePreviewScale);

        // Initialize ready-made selections on DOM load
        window.addEventListener('DOMContentLoaded', () => {
            selectDesignStyle('classic');
        });
    </script>
</body>
</html>