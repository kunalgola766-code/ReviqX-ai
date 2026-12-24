<?php
/**
 * feedback.php
 * Business owner dashboard page to view and manage customer private feedback.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

// Handle POST actions (AJAX-based status updates, internal notes, archiving, and setting updates)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $action = trim($_POST['action'] ?? '');
        if ($action === 'update_negative_review_setting') {
            $_SESSION['flash_error'] = 'Security check failed: invalid CSRF token. Please refresh.';
            redirect('/?route=business/feedback');
        } else {
            echo json_encode(['success' => false, 'message' => 'Security check failed: invalid CSRF token. Please refresh.']);
            exit;
        }
    }
    $action = trim($_POST['action'] ?? '');
    
    if ($action === 'update_negative_review_setting') {
        $isEnabled = isset($_POST['enable_negative_review_management']) && ($_POST['enable_negative_review_management'] == '1' || $_POST['enable_negative_review_management'] === 'true') ? 1 : 0;
        $res = $db->updateBusiness($business['place_id'], [
            'enable_negative_review_management' => $isEnabled
        ]);
        $business = $db->getBusinessByOwnerId($ownerId);
        $_SESSION['flash_success'] = $isEnabled ? 'Negative Review Management enabled.' : 'Negative Review Management disabled.';
        redirect('/?route=business/feedback');
    }

    $feedbackId = isset($_POST['feedback_id']) ? (int)$_POST['feedback_id'] : 0;
    
    if ($feedbackId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid feedback identifier.']);
        exit;
    }
    
    $feedback = $db->getFeedbackById($feedbackId);
    if (!$feedback || $feedback['place_id'] !== $business['place_id']) {
        echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
        exit;
    }
    
    if ($action === 'update_status') {
        $status = trim($_POST['status'] ?? 'pending');
        if (!in_array($status, ['pending', 'reviewed'])) {
            $status = 'pending';
        }
        $res = $db->updateFeedbackStatus($feedbackId, $status);
        echo json_encode(['success' => $res, 'message' => $res ? 'Feedback status updated.' : 'Database error.']);
        exit;
    } elseif ($action === 'update_note') {
        $note = trim($_POST['note'] ?? '');
        $res = $db->updateFeedbackNote($feedbackId, $note);
        echo json_encode(['success' => $res, 'message' => $res ? 'Internal notes saved.' : 'Database error.']);
        exit;
    } elseif ($action === 'archive') {
        $archive = isset($_POST['archive']) ? (int)$_POST['archive'] : 1;
        $res = $db->archiveFeedback($feedbackId, $archive);
        echo json_encode(['success' => $res, 'message' => $res ? ($archive ? 'Feedback archived.' : 'Feedback restored.') : 'Database error.']);
        exit;
    }
    
    echo json_encode(['success' => false, 'message' => 'Action not recognized.']);
    exit;
}

$currentUser = $db->getUserById($ownerId);
$userPlan = $currentUser['payment_plan'] ?? 'Free Trial';
$isFreeTrial = in_array($userPlan, ['Free Trial', 'Free Plan', '']);
$planExpiresAt = $currentUser['plan_expires_at'] ?? null;
$daysLeft = null;
if (!empty($planExpiresAt)) {
    $secs = strtotime($planExpiresAt) - time();
    $daysLeft = max(0, (int)ceil($secs / 86400));
}

$feedbackList = $db->getFeedbackByOwnerId($ownerId, true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Negative Reviews | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A;
            --amber-400: #FBBC05; --amber-500: #F59E0B; --amber-600: #CA8A04; --amber-700: #B45309; --amber-800: #92400E;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-200: #FECACA;
            --red-500: #DC2626; --red-600: #B91C1C; --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04); --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 8px 28px rgba(52,168,83,0.15);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 16px; --radius-xl: 20px; --radius-full: 999px;
            --transition: all 0.22s cubic-bezier(0.4,0,0.2,1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50); color: var(--gray-900);
            font-size: 14px; line-height: 1.6; -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content { flex: 1; padding: 2rem 2.5rem; width: 100%; overflow-x: hidden; }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50); border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500); border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem; margin-bottom: 2rem;
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap; box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-left { display: flex; align-items: center; gap: 1rem; }

        .header-banner-icon {
            width: 48px; height: 48px; border-radius: 14px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .header-banner-icon svg { color: var(--rx-white); }

        .header-banner-info h1 {
            font-size: 1.25rem; font-weight: 800; color: var(--gray-900);
            letter-spacing: -0.02em; line-height: 1.2; margin: 0;
        }

        .header-banner-info .subtitle {
            font-size: 0.8rem; color: var(--green-700); margin-top: 0.15rem; font-weight: 500;
        }

        .feedback-count-badge {
            display: flex; align-items: center; gap: 0.45rem;
            background: var(--white); border: 1px solid var(--green-200);
            border-radius: var(--radius-full); padding: 0.4rem 0.9rem;
            font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);
        }

        .feedback-count-badge .dot {
            width: 7px; height: 7px; border-radius: 50%; background: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.2);
        }

        /* ── Free Trial Banner ── */
        .trial-banner {
            background: linear-gradient(135deg,#FFFBEB 0%,#FEF3C7 100%);
            border: 1.5px solid #FDE68A; border-left: 4px solid #F59E0B;
            border-radius: 14px; padding: 1rem 1.25rem; margin-bottom: 2rem;
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap; box-shadow: 0 2px 10px rgba(251,191,36,.12);
        }

        .trial-banner-left { display: flex; align-items: center; gap: 0.85rem; }

        .trial-icon-box {
            width: 38px; height: 38px; border-radius: 10px; background: #FEF3C7;
            border: 1px solid #FDE68A; display: flex; align-items: center; justify-content: center;
            flex-shrink: 0; color: #D97706;
        }

        .trial-text h4 { font-size: 0.88rem; font-weight: 700; color: #92400E; }
        .trial-text p { font-size: 0.78rem; color: #B45309; margin-top: 0.15rem; }

        .btn-upgrade {
            display: inline-flex; align-items: center; gap: 0.4rem;
            padding: 0.55rem 1.1rem; background: var(--green-gradient); color: var(--rx-white);
            border-radius: var(--radius-full); font-size: 0.8rem; font-weight: 700; text-decoration: none;
            white-space: nowrap; box-shadow: 0 3px 10px rgba(52,168,83,0.3); transition: all 0.2s ease;
        }

        .btn-upgrade:hover { box-shadow: 0 6px 18px rgba(52,168,83,0.45); transform: translateY(-1px); }

        /* ── Filter Tabs ── */
        .feedback-tabs {
            display: flex; gap: 0.4rem; margin-bottom: 1.5rem;
            background: var(--gray-100); padding: 0.3rem; border-radius: var(--radius-sm);
            width: fit-content;
        }

        .tab-btn {
            background: none; border: none; padding: 0.5rem 1.1rem;
            font-size: 0.82rem; font-weight: 600; color: var(--gray-500);
            cursor: pointer; border-radius: 8px; transition: var(--transition);
            font-family: inherit;
        }

        .tab-btn:hover { color: var(--gray-700); }

        .tab-btn.active {
            color: var(--green-700); background: var(--white);
            box-shadow: var(--shadow-sm);
        }

        /* ── Feedback Grid ── */
        .feedback-grid { display: flex; flex-direction: column; gap: 1rem; }

        .feedback-card {
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); padding: 1.5rem;
            box-shadow: var(--shadow-sm); display: flex; flex-direction: column; gap: 1rem;
            position: relative; transition: var(--transition);
        }

        .feedback-card:hover {
            box-shadow: var(--shadow-md); border-color: var(--green-200);
        }

        .feedback-card.reviewed {
            background: var(--rx-cloud-white); border-color: var(--gray-200); opacity: 0.85;
        }

        .feedback-card-header {
            display: flex; align-items: center; justify-content: space-between;
            flex-wrap: wrap; gap: 0.75rem;
        }

        .stars-display {
            display: flex; gap: 0.1rem; font-size: 1.1rem; color: var(--amber-400);
        }

        .stars-display .star-empty { color: var(--gray-200); }

        .meta-info {
            font-size: 0.78rem; color: var(--gray-400); font-weight: 500;
            display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;
        }

        .meta-info strong { color: var(--gray-700); }

        .feedback-text {
            font-size: 0.9rem; color: var(--gray-700); font-weight: 500; line-height: 1.65;
            background: var(--amber-50); padding: 1rem 1.25rem;
            border-radius: var(--radius-sm); border-left: 4px solid var(--amber-400);
            font-style: italic;
        }

        /* ── Notes Section ── */
        .notes-section {
            background: var(--blue-50); border: 1px solid var(--blue-100);
            border-radius: var(--radius-sm); padding: 1rem;
        }

        .notes-title {
            font-size: 0.7rem; font-weight: 800; color: var(--blue-600);
            text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 0.5rem;
            display: flex; align-items: center; gap: 0.35rem;
        }

        .notes-textarea {
            width: 100%; height: 65px; background: var(--white);
            border: 1.5px solid var(--gray-200); border-radius: 8px;
            padding: 0.6rem 0.75rem; font-family: inherit; font-size: 0.83rem;
            outline: none; resize: none; transition: var(--transition); color: var(--gray-700);
        }

        .notes-textarea:focus {
            border-color: var(--blue-500); box-shadow: 0 0 0 3px rgba(59,130,246,0.08);
        }

        .notes-footer { display: flex; justify-content: flex-end; margin-top: 0.5rem; }

        /* ── Actions Panel ── */
        .actions-panel {
            display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;
            border-top: 1px solid var(--gray-100); padding-top: 0.85rem;
        }

        .badge-status {
            font-size: 0.65rem; font-weight: 800; padding: 0.25rem 0.65rem;
            border-radius: var(--radius-full); text-transform: uppercase;
            letter-spacing: 0.05em; display: inline-flex; align-items: center; gap: 0.3rem;
        }

        .badge-status.pending {
            background: var(--amber-100); color: var(--amber-700); border: 1px solid var(--amber-200);
        }

        .badge-status.reviewed {
            background: var(--green-100); color: var(--green-700); border: 1px solid var(--green-200);
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.35rem;
            padding: 0.45rem 0.9rem; font-size: 0.78rem; font-weight: 600;
            border-radius: 8px; cursor: pointer; transition: var(--transition);
            border: 1.5px solid var(--gray-200); background: var(--white);
            color: var(--gray-600); font-family: inherit; white-space: nowrap;
        }

        .btn:hover { border-color: var(--green-300); color: var(--green-700); background: var(--green-50); }

        .btn.active {
            background: var(--green-50); border-color: var(--green-300); color: var(--green-700);
        }

        .btn-note-save {
            padding: 0.4rem 0.8rem; font-size: 0.76rem; font-weight: 600;
            border-radius: 6px; cursor: pointer; transition: var(--transition);
            border: none; background: var(--blue-500); color: var(--rx-white); font-family: inherit;
        }

        .btn-note-save:hover { background: var(--blue-600); }

        .btn-note-save:disabled { opacity: 0.6; cursor: not-allowed; }

        .btn-archive {
            background: var(--white); border: 1.5px solid var(--gray-200); color: var(--gray-500);
        }

        .btn-archive:hover { border-color: var(--red-200); color: var(--red-600); background: var(--red-50); }

        /* ── Empty State ── */
        .empty-state {
            text-align: center; padding: 4rem 1.5rem;
            background: var(--white); border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg); box-shadow: var(--shadow-sm);
        }

        .empty-state-icon {
            width: 64px; height: 64px; border-radius: 50%; background: var(--green-50);
            display: flex; align-items: center; justify-content: center;
            margin: 0 auto 1rem; font-size: 1.8rem;
        }

        .empty-state-title {
            font-size: 1rem; font-weight: 800; color: var(--gray-700); margin-bottom: 0.3rem;
        }

        .empty-state-desc {
            font-size: 0.82rem; color: var(--gray-400);
        }

        /* ── Toast ── */
        .toast {
            position: fixed; bottom: 2rem; right: 2rem; z-index: 1000;
            background: var(--gray-900); color: var(--rx-white); padding: 0.8rem 1.25rem;
            border-radius: var(--radius-sm); font-size: 0.84rem; font-weight: 600;
            display: none; box-shadow: 0 8px 24px rgba(0,0,0,0.2);
            animation: slideUp 0.3s ease;
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-in { animation: fadeUp 0.4s ease both; }

        /* ==========================================================
           Reviqx AI — NEGATIVE REVIEWS MODERN SAAS UI
           Functional PHP/AJAX behavior preserved.
           ========================================================== */

        body{
            background:
                radial-gradient(circle at 96% 2%,rgba(52,168,83,.08),transparent 22rem),
                radial-gradient(circle at 8% 35%,rgba(59,130,246,.035),transparent 24rem),
                linear-gradient(180deg,var(--rx-cloud-white) 0%,var(--rx-cloud-white) 100%) !important;
        }

        .main-content{
            position:relative !important;
            max-width:1500px !important;
            margin:0 auto !important;
            padding:1.5rem 1.8rem 2.5rem !important;
        }

        .fb-hero{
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

        .fb-hero::before{
            content:"";
            position:absolute;
            left:0;
            top:0;
            bottom:0;
            width:4px;
            background:var(--green-gradient);
        }

        .fb-hero-left{
            display:flex;
            align-items:center;
            gap:.9rem;
            min-width:0;
        }

        .fb-hero-icon{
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

        .fb-hero-icon svg{width:21px;height:21px}

        .fb-hero-copy h1{
            margin:0;
            color:var(--rx-navy);
            font-size:1.28rem;
            line-height:1.2;
            letter-spacing:-.03em;
        }

        .fb-hero-copy p{
            margin:.2rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.7rem;
            line-height:1.55;
        }

        .fb-hero-count{
            display:inline-flex;
            align-items:center;
            gap:.45rem;
            padding:.47rem .7rem;
            border:1px solid var(--rx-ice-blue);
            border-radius:10px;
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            font-size:.63rem;
            font-weight:800;
        }

        .fb-hero-count-dot{
            width:7px;
            height:7px;
            border-radius:50%;
            background:var(--rx-deep-blue);
            box-shadow:0 0 0 4px rgba(52,168,83,.08);
        }

        .fb-control{
            margin-bottom:1rem;
            padding:1.15rem;
            border:1px solid var(--rx-border);
            border-radius:18px;
            background:var(--rx-white);
            box-shadow:0 7px 22px rgba(18,38,25,.045);
        }

        .fb-control-head{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            padding-bottom:1rem;
            border-bottom:1px solid var(--rx-border);
        }

        .fb-control-title-wrap{
            display:flex;
            align-items:center;
            gap:.75rem;
            min-width:0;
        }

        .fb-control-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:42px;
            height:42px;
            flex:0 0 42px;
            border-radius:12px;
            background:var(--rx-cloud-white);
            color:var(--rx-deep-blue);
            border:1px solid var(--rx-ice-blue);
        }

        .fb-control-icon svg{width:18px;height:18px}

        .fb-control-title-row{
            display:flex;
            align-items:center;
            gap:.55rem;
            flex-wrap:wrap;
        }

        .fb-control-title-row h2{
            margin:0;
            color:var(--rx-navy);
            font-size:.92rem;
            font-weight:800;
            letter-spacing:-.02em;
        }

        .fb-control-title-wrap p{
            margin:.2rem 0 0;
            color:var(--rx-text-secondary);
            font-size:.65rem;
            line-height:1.5;
        }

        .fb-state{
            display:inline-flex;
            align-items:center;
            gap:.32rem;
            padding:.25rem .5rem;
            border-radius:999px;
            font-size:.54rem;
            font-weight:800;
            text-transform:uppercase;
            letter-spacing:.04em;
        }

        .fb-state span{
            width:5px;
            height:5px;
            border-radius:50%;
            background:currentColor;
        }

        .fb-state.is-on{
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-ice-blue);
            color:var(--rx-deep-blue);
        }

        .fb-state.is-off{
            background:var(--rx-cloud-white);
            border:1px solid var(--rx-border);
            color:var(--rx-text-secondary);
        }

        .fb-toggle-form{
            display:flex;
            align-items:center;
            gap:.25rem;
            padding:.25rem;
            border:1px solid var(--rx-border);
            border-radius:10px;
            background:var(--rx-cloud-white);
        }

        .fb-toggle-btn{
            min-width:78px;
            padding:.5rem .7rem;
            border:0;
            border-radius:8px;
            background:transparent;
            color:var(--rx-text-secondary);
            font-family:inherit;
            font-size:.64rem;
            font-weight:800;
            cursor:pointer;
        }

        .fb-toggle-btn.active-on{
            background:var(--green-gradient);
            color:var(--rx-white);
            box-shadow:0 5px 12px rgba(52,168,83,.18);
        }

        .fb-toggle-btn.active-off{
            background:var(--rx-navy);
            color:var(--rx-white);
            box-shadow:0 5px 12px rgba(15,23,42,.12);
        }

        .fb-policy{
            display:flex;
            align-items:flex-start;
            gap:.65rem;
            margin:.9rem 0;
            padding:.8rem .85rem;
            border:1px solid #FDE68A;
            border-radius:12px;
            background:linear-gradient(135deg,#FFFBEB,#FFFDF5);
        }

        .fb-policy-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:32px;
            height:32px;
            flex:0 0 32px;
            border-radius:9px;
            background:#FEF3C7;
            color:#D97706;
        }

        .fb-policy-icon svg{width:15px;height:15px}

        .fb-policy strong{
            display:block;
            margin-bottom:.08rem;
            color:#92400E;
            font-size:.68rem;
            font-weight:800;
        }

        .fb-policy p{
            margin:0;
            color:#B45309;
            font-size:.62rem;
            line-height:1.5;
        }

        .fb-control-grid{
            display:grid;
            grid-template-columns:repeat(4,minmax(0,1fr));
            gap:.7rem;
        }

        .fb-control-card{
            display:flex;
            align-items:flex-start;
            gap:.6rem;
            padding:.78rem;
            border:1px solid var(--rx-border);
            border-radius:12px;
            background:var(--rx-cloud-white);
        }

        .fb-control-card-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:30px;
            height:30px;
            flex:0 0 30px;
            border-radius:9px;
        }

        .fb-control-card-icon svg{width:14px;height:14px}
        .fb-control-card-icon.green{background:var(--rx-cloud-white);color:var(--rx-deep-blue)}
        .fb-control-card-icon.blue{background:var(--rx-cloud-white);color:var(--rx-deep-blue)}
        .fb-control-card-icon.gray{background:var(--rx-cloud-white);color:var(--rx-text-secondary)}
        .fb-control-card-icon.amber{background:#FFF7E8;color:#F59E0B}

        .fb-control-card strong{
            display:block;
            margin-bottom:.1rem;
            color:var(--rx-deep-blue);
            font-size:.63rem;
            font-weight:800;
        }

        .fb-control-card p{
            margin:0;
            color:var(--rx-text-secondary);
            font-size:.59rem;
            line-height:1.45;
        }

        .trial-banner{
            margin-bottom:1rem !important;
            padding:.8rem 1rem !important;
            border-width:1px !important;
            border-radius:12px !important;
            box-shadow:0 5px 16px rgba(245,158,11,.04) !important;
        }

        .trial-text h4{font-size:.74rem !important}
        .trial-text p{font-size:.64rem !important}
        .btn-upgrade{
            padding:.5rem .8rem !important;
            border-radius:9px !important;
            font-size:.66rem !important;
        }

        .feedback-tabs{
            gap:.2rem !important;
            margin-bottom:.85rem !important;
            padding:.2rem !important;
            border:1px solid var(--rx-border) !important;
            background:var(--rx-cloud-white) !important;
            border-radius:10px !important;
        }

        .tab-btn{
            padding:.44rem .78rem !important;
            border-radius:8px !important;
            font-size:.65rem !important;
            font-weight:800 !important;
        }

        .tab-btn.active{
            background:var(--rx-white) !important;
            color:var(--rx-deep-blue) !important;
            box-shadow:0 3px 10px rgba(15,23,42,.06) !important;
        }

        .feedback-grid{
            gap:.75rem !important;
        }

        .feedback-card{
            gap:.8rem !important;
            padding:1rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:16px !important;
            background:var(--rx-white) !important;
            box-shadow:0 6px 20px rgba(18,38,25,.045) !important;
        }

        .feedback-card:hover{
            border-color:var(--rx-ice-blue) !important;
            box-shadow:0 14px 32px rgba(18,38,25,.085) !important;
        }

        .feedback-card.reviewed{
            opacity:1 !important;
            background:var(--rx-cloud-white) !important;
        }

        .feedback-card-header{
            gap:.55rem !important;
        }

        .stars-display{
            font-size:.95rem !important;
        }

        .meta-info{
            gap:.35rem !important;
            color:var(--rx-text-secondary) !important;
            font-size:.64rem !important;
        }

        .meta-info strong{
            color:var(--rx-deep-blue) !important;
        }

        .feedback-text{
            padding:.8rem .9rem !important;
            border-left:3px solid #F59E0B !important;
            border-radius:10px !important;
            background:linear-gradient(135deg,#FFFBEB,#FFFDF8) !important;
            color:#5E5747 !important;
            font-size:.74rem !important;
            font-style:normal !important;
            line-height:1.6 !important;
        }

        .notes-section{
            padding:.8rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:11px !important;
            background:linear-gradient(135deg,var(--rx-cloud-white),var(--rx-cloud-white)) !important;
        }

        .notes-title{
            margin-bottom:.4rem !important;
            color:var(--rx-deep-blue) !important;
            font-size:.58rem !important;
        }

        .notes-textarea{
            height:68px !important;
            padding:.58rem .65rem !important;
            border:1px solid var(--rx-ice-blue) !important;
            border-radius:8px !important;
            background:var(--rx-white) !important;
            color:var(--rx-deep-blue) !important;
            font-size:.68rem !important;
            line-height:1.5 !important;
        }

        .notes-textarea:focus{
            border-color:var(--rx-soft-blue) !important;
            box-shadow:0 0 0 3px rgba(59,130,246,.07) !important;
        }

        .btn-note-save{
            padding:.42rem .7rem !important;
            border-radius:8px !important;
            background:var(--rx-steel-blue) !important;
            font-size:.62rem !important;
            font-weight:800 !important;
        }

        .actions-panel{
            gap:.45rem !important;
            padding-top:.7rem !important;
            border-top:1px solid var(--rx-border) !important;
        }

        .badge-status{
            padding:.25rem .5rem !important;
            font-size:.53rem !important;
        }

        .btn{
            min-height:36px !important;
            padding:.44rem .7rem !important;
            border:1px solid var(--rx-border) !important;
            border-radius:8px !important;
            background:var(--rx-white) !important;
            color:var(--rx-text-secondary) !important;
            font-size:.62rem !important;
            font-weight:800 !important;
        }

        .btn:hover{
            border-color:var(--rx-soft-blue) !important;
            background:var(--rx-cloud-white) !important;
            color:var(--rx-deep-blue) !important;
        }

        .btn.active{
            background:var(--rx-cloud-white) !important;
            border-color:var(--rx-ice-blue) !important;
            color:var(--rx-deep-blue) !important;
        }

        .btn-archive:hover{
            border-color:#FECACA !important;
            background:#FEF2F2 !important;
            color:#B91C1C !important;
        }

        .empty-state{
            padding:2.7rem 1rem !important;
            border:1px dashed var(--rx-border) !important;
            border-radius:16px !important;
            background:var(--rx-cloud-white) !important;
            box-shadow:none !important;
        }

        .empty-state-icon{
            width:48px !important;
            height:48px !important;
            font-size:1.2rem !important;
        }

        .empty-state-title{
            font-size:.78rem !important;
        }

        .empty-state-desc{
            font-size:.65rem !important;
        }

        .toast{
            bottom:1.2rem !important;
            right:1.2rem !important;
            padding:.7rem 1rem !important;
            border-radius:10px !important;
            font-size:.68rem !important;
        }

        @media(max-width:1100px){
            .fb-control-grid{
                grid-template-columns:repeat(2,minmax(0,1fr));
            }
        }

        @media(max-width:760px){
            .main-content{
                padding:1rem !important;
            }

            .fb-hero{
                align-items:flex-start;
                flex-direction:column;
                padding:1rem !important;
                border-radius:16px !important;
            }

            .fb-hero-left{
                align-items:flex-start;
            }

            .fb-hero-icon{
                width:42px;
                height:42px;
                flex-basis:42px;
                border-radius:12px;
            }

            .fb-hero-copy h1{
                font-size:1.05rem;
            }

            .fb-hero-copy p{
                font-size:.64rem;
            }

            .fb-control-head{
                align-items:flex-start;
                flex-direction:column;
            }

            .fb-toggle-form{
                width:100%;
            }

            .fb-toggle-btn{
                flex:1;
            }

            .fb-control-grid{
                grid-template-columns:1fr;
            }

            .feedback-tabs{
                width:100% !important;
            }

            .tab-btn{
                flex:1;
            }

            .feedback-card-header{
                align-items:flex-start !important;
                flex-direction:column !important;
            }

            .actions-panel{
                align-items:stretch !important;
            }
        }

        @media(max-width:480px){
            .main-content{
                padding:.75rem !important;
            }

            .fb-control{
                padding:.9rem !important;
            }

            .feedback-card{
                padding:.9rem !important;
            }

            .actions-panel{
                display:grid !important;
                grid-template-columns:1fr 1fr !important;
            }

            .actions-panel .badge-status{
                grid-column:1 / -1;
                width:max-content;
            }

            .actions-panel .btn{
                width:100%;
            }
        }


        /* ==========================================================
           TYPOGRAPHY BALANCE — match the other Reviqx AI dashboard pages
           ========================================================== */
        .fb-hero-copy p{
            font-size:.78rem !important;
        }

        .fb-hero-count{
            font-size:.72rem !important;
        }

        .fb-control-title-row h2{
            font-size:1rem !important;
        }

        .fb-control-title-wrap p{
            font-size:.76rem !important;
        }

        .fb-state{
            font-size:.62rem !important;
        }

        .fb-toggle-btn{
            font-size:.74rem !important;
        }

        .fb-policy strong{
            font-size:.78rem !important;
        }

        .fb-policy p{
            font-size:.73rem !important;
            line-height:1.6 !important;
        }

        .fb-control-card strong{
            font-size:.74rem !important;
        }

        .fb-control-card p{
            font-size:.70rem !important;
            line-height:1.55 !important;
        }

        .trial-text h4{
            font-size:.82rem !important;
        }

        .trial-text p{
            font-size:.73rem !important;
        }

        .btn-upgrade{
            font-size:.74rem !important;
        }

        .tab-btn{
            font-size:.74rem !important;
        }

        .meta-info{
            font-size:.73rem !important;
        }

        .feedback-text{
            font-size:.84rem !important;
            line-height:1.65 !important;
        }

        .notes-title{
            font-size:.68rem !important;
        }

        .notes-textarea{
            font-size:.78rem !important;
        }

        .btn-note-save{
            font-size:.71rem !important;
        }

        .badge-status{
            font-size:.61rem !important;
        }

        .btn{
            font-size:.71rem !important;
        }

        .empty-state-title{
            font-size:.88rem !important;
        }

        .empty-state-desc{
            font-size:.75rem !important;
        }

        .toast{
            font-size:.76rem !important;
        }

        @media(max-width:760px){
            .fb-hero-copy p{
                font-size:.72rem !important;
            }

            .fb-control-title-wrap p{
                font-size:.72rem !important;
            }

            .fb-control-card p{
                font-size:.69rem !important;
            }

            .feedback-text{
                font-size:.8rem !important;
            }

            .notes-textarea{
                font-size:.76rem !important;
            }
        }

    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">
            
            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <section class="fb-hero animate-in">
                <div class="fb-hero-left">
                    <div class="fb-hero-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                            <path d="M8 8h8M8 12h5"/>
                        </svg>
                    </div>
                    <div class="fb-hero-copy">
                        <h1>Negative Reviews</h1>
                        <p>Review and manage private customer feedback captured through your low-rating funnel.</p>
                    </div>
                </div>

                <div class="fb-hero-count">
                    <span class="fb-hero-count-dot"></span>
                    <?php
                    $activeCount = 0;
                    foreach ($feedbackList as $fb) {
                        if (!(bool)$fb['is_archived']) $activeCount++;
                    }
                    echo $activeCount . ' Active';
                    ?>
                </div>
            </section>

            <?php if (!empty($_SESSION['flash_success'])): ?>
                <div style="background: var(--green-50); border: 1px solid var(--green-200); color: var(--green-700); padding: 0.85rem 1.25rem; border-radius: var(--radius-md); font-weight: 600; font-size: 0.85rem; margin-top: 1.25rem; margin-bottom: 1.25rem;">
                    <?php echo htmlspecialchars($_SESSION['flash_success']); unset($_SESSION['flash_success']); ?>
                </div>
            <?php endif; ?>

            <!-- ═══════ NEGATIVE REVIEW MANAGEMENT CONTROL ═══════ -->
            <section class="fb-control animate-in">
                <div class="fb-control-head">
                    <div class="fb-control-title-wrap">
                        <div class="fb-control-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M4 7h16"/>
                                <path d="M4 12h16"/>
                                <path d="M4 17h16"/>
                                <circle cx="8" cy="7" r="2"/>
                                <circle cx="15" cy="12" r="2"/>
                                <circle cx="10" cy="17" r="2"/>
                            </svg>
                        </div>

                        <div>
                            <div class="fb-control-title-row">
                                <h2>Negative Review Management</h2>
                                <?php if (!empty($business['enable_negative_review_management'])): ?>
                                    <span class="fb-state is-on"><span></span>Enabled</span>
                                <?php else: ?>
                                    <span class="fb-state is-off"><span></span>Disabled</span>
                                <?php endif; ?>
                            </div>
                            <p>Control whether customers see the 1–5 star rating step before reaching your review flow.</p>
                        </div>
                    </div>

                    <form method="POST" action="?route=business/feedback" class="fb-toggle-form">
                        <?php echo Csrf::inputField(); ?>
                        <input type="hidden" name="action" value="update_negative_review_setting">
                        <button type="submit" name="enable_negative_review_management" value="1"
                                class="fb-toggle-btn <?php echo !empty($business['enable_negative_review_management']) ? 'active-on' : ''; ?>">
                            Enable
                        </button>
                        <button type="submit" name="enable_negative_review_management" value="0"
                                class="fb-toggle-btn <?php echo empty($business['enable_negative_review_management']) ? 'active-off' : ''; ?>">
                            Disable
                        </button>
                    </form>
                </div>

                <div class="fb-policy">
                    <div class="fb-policy-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                            <path d="M12 9v4"/>
                            <path d="M12 17h.01"/>
                        </svg>
                    </div>
                    <div>
                        <strong>Google policy notice</strong>
                        <p>Selective review routing or review gating may violate Google review policies. Keeping this feature disabled provides the standard review flow.</p>
                    </div>
                </div>

                <div class="fb-control-grid">
                    <div class="fb-control-card">
                        <div class="fb-control-card-icon green">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <circle cx="12" cy="12" r="9"/>
                                <path d="M12 8v4"/>
                                <path d="M12 16h.01"/>
                            </svg>
                        </div>
                        <div>
                            <strong>What it does</strong>
                            <p>Captures low-star feedback privately before customers continue to a public review flow.</p>
                        </div>
                    </div>

                    <div class="fb-control-card">
                        <div class="fb-control-card-icon blue">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M7 7h10v10H7z"/>
                                <path d="M3 12h4M17 12h4"/>
                            </svg>
                        </div>
                        <div>
                            <strong>When enabled</strong>
                            <p>The public QR flow starts with star selection, and lower ratings can submit private feedback here.</p>
                        </div>
                    </div>

                    <div class="fb-control-card">
                        <div class="fb-control-card-icon gray">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M4 12h16"/>
                                <path d="M12 4v16"/>
                            </svg>
                        </div>
                        <div>
                            <strong>When disabled</strong>
                            <p>The rating step is skipped and customers move directly to AI review drafts and your Google review link.</p>
                        </div>
                    </div>

                    <div class="fb-control-card">
                        <div class="fb-control-card-icon amber">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                <path d="M4 7h16v12H4z"/>
                                <path d="M9 11h6"/>
                            </svg>
                        </div>
                        <div>
                            <strong>Existing feedback stays safe</strong>
                            <p>Disabling this feature does not delete or alter feedback that has already been collected.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- ═══════ FREE TRIAL BANNER ═══════ -->
            <?php if ($isFreeTrial): ?>
                <div class="trial-banner animate-in">
                    <div class="trial-banner-left">
                        <div class="trial-icon-box">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                                <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
                            </svg>
                        </div>
                        <div class="trial-text">
                            <h4>Complimentary access<?php echo $daysLeft !== null ? " — <span style='color:".($daysLeft <= 5 ? '#DC2626' : '#B45309').";'>{$daysLeft} day".($daysLeft !== 1 ? 's' : '')." remaining</span>" : ''; ?></h4>
                            <p>Upgrade to unlock advanced features including priority support.</p>
                        </div>
                    </div>
                    <a href="index.php?route=business/billing" class="btn-upgrade">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                        </svg>
                        Upgrade Plan
                    </a>
                </div>
            <?php endif; ?>

            <!-- ═══════ FILTER TABS ═══════ -->
            <div class="feedback-tabs animate-in">
                <button type="button" class="tab-btn active" onclick="switchFilterTab('active')">Active</button>
                <button type="button" class="tab-btn" onclick="switchFilterTab('archived')">Archived</button>
            </div>

            <!-- ═══════ FEEDBACK GRID ═══════ -->
            <div class="feedback-grid" id="active-list">
                <?php
                $activeCount = 0;
                $archivedCount = 0;
                
                foreach ($feedbackList as $fb):
                    $isArchived = (bool)$fb['is_archived'];
                    if ($isArchived) { $archivedCount++; } else { $activeCount++; }
                ?>
                    <div class="feedback-card <?php echo $fb['status']; ?> feedback-item-row animate-in" 
                         data-feedback-id="<?php echo $fb['id']; ?>" 
                         data-archived="<?php echo $isArchived ? 'true' : 'false'; ?>"
                         style="display: <?php echo $isArchived ? 'none' : 'flex'; ?>;">
                        
                        <div class="feedback-card-header">
                            <div class="stars-display">
                                <?php
                                $r = (int)$fb['rating'];
                                for ($i = 1; $i <= 5; $i++) {
                                    echo $i <= $r ? '<span>★</span>' : '<span class="star-empty">★</span>';
                                }
                                ?>
                            </div>
                            <div class="meta-info">
                                <?php if (!empty($fb['name'])): ?><strong><?php echo htmlspecialchars($fb['name']); ?></strong><?php endif; ?>
                                <span>·</span>
                                <span><?php echo date('M d, Y · h:i A', strtotime($fb['created_at'])); ?></span>
                                <?php if (!empty($fb['contact'])): ?>
                                    <span>·</span>
                                    <span>📞 <?php echo htmlspecialchars($fb['contact']); ?></span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="feedback-text">
                            "<?php echo htmlspecialchars($fb['message']); ?>"
                        </div>

                        <div class="notes-section">
                            <div class="notes-title">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                Internal Notes
                            </div>
                            <textarea class="notes-textarea" id="note-<?php echo $fb['id']; ?>" placeholder="Write internal notes, follow-up status, or customer issue details..."><?php echo htmlspecialchars($fb['internal_note'] ?? ''); ?></textarea>
                            <div class="notes-footer">
                                <button type="button" class="btn-note-save" onclick="saveInternalNote(<?php echo $fb['id']; ?>)">Save Note</button>
                            </div>
                        </div>

                        <div class="actions-panel">
                            <span class="badge-status <?php echo $fb['status']; ?>" id="badge-<?php echo $fb['id']; ?>">
                                <?php echo ucfirst($fb['status']); ?>
                            </span>

                            <button type="button" class="btn <?php echo ($fb['status'] === 'reviewed') ? 'active' : ''; ?>" 
                                    id="btn-status-<?php echo $fb['id']; ?>"
                                    onclick="toggleReviewed(<?php echo $fb['id']; ?>)">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                Mark Reviewed
                            </button>

                            <button type="button" class="btn btn-archive" onclick="toggleArchive(<?php echo $fb['id']; ?>, <?php echo $isArchived ? 0 : 1; ?>)">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
                                <?php echo $isArchived ? 'Restore' : 'Archive'; ?>
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>

                <div class="empty-state" id="no-active-view" style="display: <?php echo ($activeCount === 0) ? 'block' : 'none'; ?>;">
                    <div class="empty-state-icon">✅</div>
                    <div class="empty-state-title">No Active Negative Reviews</div>
                    <div class="empty-state-desc">You don't have any pending negative review messages. Great job keeping customers happy!</div>
                </div>

                <div class="empty-state" id="no-archived-view" style="display: none;">
                    <div class="empty-state-icon">📁</div>
                    <div class="empty-state-title">No Archived Items</div>
                    <div class="empty-state-desc">Archive completed negative reviews to keep your dashboard organized.</div>
                </div>
            </div>

        </main>
    </div>

    <div class="toast" id="action-toast">Action Completed</div>

    <script>
        let currentTab = 'active';

        function switchFilterTab(tab) {
            currentTab = tab;
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            event.target.classList.add('active');

            let visibleCount = 0;
            document.querySelectorAll('.feedback-item-row').forEach(row => {
                const isArchived = row.getAttribute('data-archived') === 'true';
                if ((tab === 'archived' && isArchived) || (tab === 'active' && !isArchived)) {
                    row.style.display = 'flex'; visibleCount++;
                } else {
                    row.style.display = 'none';
                }
            });

            document.getElementById('no-active-view').style.display = (tab === 'active' && visibleCount === 0) ? 'block' : 'none';
            document.getElementById('no-archived-view').style.display = (tab === 'archived' && visibleCount === 0) ? 'block' : 'none';
        }

        const csrfToken = '<?php echo Csrf::getToken(); ?>';

        function toggleReviewed(feedbackId) {
            const btn = document.getElementById('btn-status-' + feedbackId);
            const badge = document.getElementById('badge-' + feedbackId);
            const nextStatus = btn.classList.contains('active') ? 'pending' : 'reviewed';

            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'update_status');
            fd.append('feedback_id', feedbackId);
            fd.append('status', nextStatus);

            fetch('index.php?route=business/feedback', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast('Status updated successfully');
                    if (nextStatus === 'reviewed') {
                        btn.classList.add('active');
                        badge.className = 'badge-status reviewed';
                        badge.innerHTML = '<svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg> Reviewed';
                    } else {
                        btn.classList.remove('active');
                        badge.className = 'badge-status pending';
                        badge.textContent = 'Pending';
                    }
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(() => alert('Network error occurred.'));
        }

        function saveInternalNote(feedbackId) {
            const note = document.getElementById('note-' + feedbackId).value.trim();
            const btn = event.target;
            btn.textContent = 'Saving...';
            btn.disabled = true;

            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'update_note');
            fd.append('feedback_id', feedbackId);
            fd.append('note', note);

            fetch('index.php?route=business/feedback', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) showToast('Internal note saved');
                else alert('Error: ' + data.message);
            })
            .catch(() => alert('Network error occurred.'))
            .finally(() => { btn.textContent = 'Save Note'; btn.disabled = false; });
        }

        function toggleArchive(feedbackId, archiveValue) {
            const fd = new FormData();
            fd.append('csrf_token', csrfToken);
            fd.append('action', 'archive');
            fd.append('feedback_id', feedbackId);
            fd.append('archive', archiveValue);

            fetch('index.php?route=business/feedback', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    showToast(archiveValue ? 'Item archived' : 'Item restored');
                    const row = document.querySelector(`.feedback-item-row[data-feedback-id="${feedbackId}"]`);
                    if (row) row.setAttribute('data-archived', archiveValue ? 'true' : 'false');
                    switchFilterTab(currentTab);
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(() => alert('Network error occurred.'));
        }

        function showToast(msg) {
            const toast = document.getElementById('action-toast');
            toast.textContent = msg;
            toast.style.display = 'block';
            setTimeout(() => { toast.style.display = 'none'; }, 2000);
        }
    </script>
</body>
</html>