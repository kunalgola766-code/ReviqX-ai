<?php
/**
 * flyer_preview.php
 * Public, print-ready, download-ready A6 flyer preview template.
 */

// Load config and database connection
require_once __DIR__ . '/../../modules/db/db_interface.php';

// Resolve global DB
global $db, $config;
if (!$db) {
    $config = require __DIR__ . '/../../config.php';
    if ($config['db_provider'] === 'supabase') {
        require_once __DIR__ . '/../../modules/db/supabase_driver.php';
        $db = new SupabaseDriver();
    } elseif ($config['db_provider'] === 'mysql') {
        require_once __DIR__ . '/../../modules/db/mysql_driver.php';
        $db = new MySQLDriver($config['mysql']);
    } else {
        require_once __DIR__ . '/../../modules/db/firebase_driver.php';
        $db = new FirebaseDriver($config['firebase']);
    }
}

$placeId = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';
if (empty($placeId)) {
    http_response_code(400);
    exit('Invalid Flyer Preview Access: Place ID is missing.');
}

// Fetch business details
$business = $db->getBusinessByPlaceId($placeId);
if (!$business) {
    http_response_code(404);
    exit('Business not found.');
}

require_once __DIR__ . '/../../modules/auth/auth.php';
$owner = $db->getUserById($business['owner_id']);
if ($owner && AuthController::requiresInitialPayment($owner)) {
    http_response_code(403);
    exit('This store requires a subscription.');
}

// Customize settings from GET parameters (strictly sanitized to prevent XSS/CSS injection)
$theme = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_GET['theme']) ? trim($_GET['theme']) : 'theme-modern') ?: 'theme-modern';
$template = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_GET['template']) ? trim($_GET['template']) : 'normal') ?: 'normal';
$layout = preg_replace('/[^a-zA-Z0-9_\-]/', '', isset($_GET['layout']) ? trim($_GET['layout']) : 'layout-modern') ?: 'layout-modern';
$offer = isset($_GET['offer']) ? trim($_GET['offer']) : 'Get 10% Discount on Next Visit!';
$showName = isset($_GET['show_name']) ? (int)$_GET['show_name'] : 1;
$bizName = !empty($_GET['biz_name']) ? trim($_GET['biz_name']) : $business['business_name'];
$qrSize = max(60, min(300, isset($_GET['qr_size']) ? (int)$_GET['qr_size'] : 120));
$padding = max(4, min(60, isset($_GET['padding']) ? (int)$_GET['padding'] : 15));
$fontScale = max(0.5, min(2.0, isset($_GET['font_scale']) ? (float)$_GET['font_scale'] : 1.0));
$flyerSafeExportName = htmlspecialchars(json_encode(preg_replace('/[^a-zA-Z0-9_\-]/', '_', $bizName) . '_Review_Flyer', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8');

// Initials
$words = explode(' ', $bizName);
$initials = '';
foreach ($words as $w) { if (!empty($w)) $initials .= strtoupper($w[0]); }
$initials = substr($initials, 0, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($bizName); ?> - Printable Flyer | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="../../modules/qr-print/flyer_styles.css">
    <script src="modules/qr-print/qr_print.js"></script>
    <style>
        :root {
            --green-50: #F0FDF4;
            --green-100: #DCFCE7;
            --green-200: #BBF7D0;
            --green-500: #34A853;
            --green-600: #2D9248;
            --green-700: #15803D;
            --green-800: #166534;
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --gray-50: #F8FAFC;
            --gray-100: #F1F5F9;
            --gray-200: #E2E8F0;
            --gray-300: #CBD5E1;
            --gray-400: #94A3B8;
            --gray-500: #64748B;
            --gray-700: #334155;
            --gray-900: #0F172A;
            --white: #FFFFFF;
            --qr-size: <?php echo $qrSize; ?>px;
            --flyer-padding: <?php echo $padding; ?>px;
            --font-scale: <?php echo $fontScale; ?>;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #f0f2f5;
            color: var(--gray-900);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 2rem 1rem;
        }

        /* ── Action Header (hidden on print) ── */
        .controls-header {
            width: 100%;
            max-width: 320px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 12px;
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }

        .controls-header-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            width: 100%;
        }

        .controls-header-actions {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
            width: 100%;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.6rem 1.1rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
            white-space: nowrap;
        }

        .btn-primary { background: var(--green-gradient); color: #fff; }
        .btn-primary:hover { box-shadow: 0 4px 14px rgba(52,168,83,0.3); transform: translateY(-1px); }
        .btn-outline { background: #fff; color: var(--gray-700); border: 1.5px solid var(--gray-200); }
        .btn-outline:hover { border-color: var(--green-500); color: var(--green-600); background: var(--green-50); }

        /* ── Flyer Card Container ── */
        .flyer-card-wrapper {
            background: #fff;
            box-shadow: 0 20px 50px rgba(0,0,0,0.15);
            border-radius: 20px;
            overflow: visible;
            width: 100%;
            max-width: 300px;
        }

        /* ── Print Styles ── */
        @media print {
            .controls-header { display: none !important; }
            .flyer-card-wrapper { box-shadow: none !important; border-radius: 0 !important; background: transparent !important; }
        }

        /* ==========================================================
           Reviqx AI — FLYER PREVIEW MODERN SAAS UI
           ========================================================== */
        body{
            min-height:100vh !important;
            align-items:center !important;
            padding:1.6rem 1rem 2.5rem !important;
            background:
                radial-gradient(circle at 90% 0%,rgba(52,168,83,.10),transparent 22rem),
                radial-gradient(circle at 8% 35%,rgba(59,130,246,.04),transparent 22rem),
                linear-gradient(180deg,#F8FBF9 0%,#F2F6F3 100%) !important;
        }

        .flyer-shell{
            width:100%;
            max-width:980px;
            margin:0 auto 1rem;
        }

        .flyer-toolbar{
            position:relative;
            overflow:hidden;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:1rem;
            padding:1rem 1.05rem;
            border:1px solid #DDE8E0;
            border-radius:17px;
            background:
                radial-gradient(circle at 100% 0%,rgba(52,168,83,.09),transparent 30%),
                linear-gradient(135deg,#FFFFFF,#F7FBF8);
            box-shadow:0 10px 28px rgba(18,38,25,.06);
        }

        .flyer-toolbar::before{
            content:"";
            position:absolute;
            left:0;top:0;bottom:0;width:4px;
            background:var(--green-gradient);
        }

        .flyer-toolbar-left{
            display:flex;
            align-items:center;
            gap:.7rem;
            min-width:0;
        }

        .flyer-back{
            display:flex;
            align-items:center;
            justify-content:center;
            width:38px;height:38px;flex:0 0 38px;
            border-radius:10px;
            background:#fff;
            color:#4D5A52;
            border:1px solid #E0E8E2;
            text-decoration:none;
            box-shadow:0 4px 12px rgba(18,38,25,.04);
            transition:.18s ease;
        }

        .flyer-back:hover{
            transform:translateX(-2px);
            border-color:#BBDCC4;
            color:#2D9248;
            background:#F3FAF5;
        }

        .flyer-back svg{width:17px;height:17px}

        .flyer-toolbar-copy h1{
            margin:0;
            color:#1B2820;
            font-size:1rem;
            font-weight:800;
            line-height:1.2;
            letter-spacing:-.025em;
        }

        .flyer-toolbar-copy p{
            margin:.14rem 0 0;
            color:#808B84;
            font-size:.68rem;
            line-height:1.45;
        }

        .flyer-ready-badge{
            display:inline-flex;
            align-items:center;
            gap:.4rem;
            padding:.42rem .62rem;
            border-radius:9px;
            background:#F0FAF2;
            border:1px solid #C9E7D0;
            color:#267E42;
            font-size:.64rem;
            font-weight:800;
            white-space:nowrap;
        }

        .flyer-ready-dot{
            width:6px;height:6px;border-radius:50%;
            background:#34A853;
            box-shadow:0 0 0 4px rgba(52,168,83,.08);
        }

        .flyer-actions{
            display:grid;
            grid-template-columns:repeat(3,1fr);
            gap:.65rem;
            margin-top:.7rem;
        }

        .flyer-action{
            display:flex;
            align-items:center;
            gap:.58rem;
            min-height:56px;
            padding:.65rem .72rem;
            border:1px solid #E1E9E3;
            border-radius:12px;
            background:#fff;
            color:#445149;
            font-family:inherit;
            cursor:pointer;
            text-align:left;
            box-shadow:0 5px 16px rgba(18,38,25,.04);
            transition:.18s ease;
        }

        .flyer-action:hover{
            transform:translateY(-2px);
            border-color:#CFE0D4;
            box-shadow:0 10px 22px rgba(18,38,25,.07);
        }

        .flyer-action.primary{
            border-color:transparent;
            background:var(--green-gradient);
            color:#fff;
            box-shadow:0 8px 20px rgba(52,168,83,.18);
        }

        .flyer-action.primary:hover{
            box-shadow:0 12px 26px rgba(52,168,83,.25);
        }

        .flyer-action-icon{
            display:flex;
            align-items:center;
            justify-content:center;
            width:32px;height:32px;flex:0 0 32px;
            border-radius:9px;
            background:#F4F7F5;
            color:#5F6C64;
        }

        .flyer-action.primary .flyer-action-icon{
            background:rgba(255,255,255,.14);
            color:#fff;
        }

        .flyer-action-icon svg{width:15px;height:15px}

        .flyer-action strong{
            display:block;
            font-size:.72rem;
            font-weight:800;
            line-height:1.15;
        }

        .flyer-action small{
            display:block;
            margin-top:.08rem;
            color:#919B95;
            font-size:.61rem;
            font-weight:600;
            line-height:1.3;
        }

        .flyer-action.primary small{color:rgba(255,255,255,.72)}

        .flyer-preview-label{
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:.75rem;
            margin-top:.7rem;
            padding:.65rem .75rem;
            border:1px solid #E5EBE7;
            border-radius:11px;
            background:rgba(255,255,255,.72);
        }

        .flyer-preview-label strong{
            display:block;
            color:#3B4940;
            font-size:.7rem;
        }

        .flyer-preview-label span{
            color:#929C96;
            font-size:.62rem;
        }

        .flyer-size-chip{
            display:inline-flex !important;
            align-items:center;
            justify-content:center;
            min-width:34px;
            padding:.25rem .45rem;
            border-radius:7px;
            background:#EEF9F1;
            border:1px solid #D3EDD9;
            color:#2D9248 !important;
            font-size:.62rem !important;
            font-weight:800;
        }

        .flyer-preview-stage{
            width:100%;
            display:flex;
            justify-content:center;
            padding:1rem;
        }

        .flyer-preview-frame{
            position:relative;
            padding:1rem;
            border:1px solid #DEE6E1;
            border-radius:24px;
            background:
                linear-gradient(45deg,#F1F5F3 25%,transparent 25%),
                linear-gradient(-45deg,#F1F5F3 25%,transparent 25%),
                linear-gradient(45deg,transparent 75%,#F1F5F3 75%),
                linear-gradient(-45deg,transparent 75%,#F1F5F3 75%),
                #FAFCFB;
            background-size:20px 20px;
            background-position:0 0,0 10px,10px -10px,-10px 0;
            box-shadow:0 16px 42px rgba(18,38,25,.08);
        }

        .flyer-card-wrapper{
            max-width:300px !important;
            border-radius:18px !important;
            box-shadow:0 22px 54px rgba(15,23,42,.18) !important;
        }

        @media(max-width:760px){
            body{padding:1rem .75rem 2rem !important}
            .flyer-toolbar{
                align-items:flex-start;
                flex-direction:column;
                padding:.9rem;
                border-radius:15px;
            }
            .flyer-actions{grid-template-columns:1fr}
            .flyer-preview-stage{padding:.75rem 0}
            .flyer-preview-frame{padding:.7rem;border-radius:18px}
        }

        @media(max-width:380px){
            .flyer-card-wrapper{max-width:100% !important}
        }

        @media print{
            body{
                padding:0 !important;
                background:#fff !important;
            }
            .flyer-shell{display:none !important}
            .flyer-preview-stage,
            .flyer-preview-frame{
                padding:0 !important;
                border:0 !important;
                background:transparent !important;
                box-shadow:none !important;
            }
            .flyer-card-wrapper{
                box-shadow:none !important;
                border-radius:0 !important;
                background:transparent !important;
            }
        }

    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>

    <!-- Controls Header -->
    <section class="flyer-shell">
        <div class="flyer-toolbar">
            <div class="flyer-toolbar-left">
                <a href="javascript:history.back()" class="flyer-back" aria-label="Go back">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M19 12H5"/>
                        <path d="m12 19-7-7 7-7"/>
                    </svg>
                </a>

                <div class="flyer-toolbar-copy">
                    <h1>Flyer Preview</h1>
                    <p><?php echo htmlspecialchars($bizName); ?> · A6 print-ready review flyer</p>
                </div>
            </div>

            <div class="flyer-ready-badge">
                <span class="flyer-ready-dot"></span>
                Ready to Export
            </div>
        </div>

        <div class="flyer-actions">
            <button class="flyer-action primary" onclick="printFlyer()">
                <span class="flyer-action-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <polyline points="6 9 6 2 18 2 18 9"/>
                        <path d="M6 12H4a2 2 0 0 0-2 2v4a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-4a2 2 0 0 0-2-2h-2"/>
                        <rect x="6" y="14" width="12" height="8"/>
                    </svg>
                </span>
                <span>
                    <strong>Print Flyer</strong>
                    <small>Open print dialog</small>
                </span>
            </button>

            <button class="flyer-action" onclick="downloadFlyerImage(<?php echo $flyerSafeExportName; ?>)">
                <span class="flyer-action-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <rect x="3" y="3" width="18" height="18" rx="2"/>
                        <circle cx="8.5" cy="8.5" r="1.5"/>
                        <path d="m21 15-5-5L5 21"/>
                    </svg>
                </span>
                <span>
                    <strong>Download Image</strong>
                    <small>Save as PNG</small>
                </span>
            </button>

            <button class="flyer-action" onclick="downloadFlyerPdf(<?php echo $flyerSafeExportName; ?>)">
                <span class="flyer-action-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <path d="M8 13h8M8 17h6"/>
                    </svg>
                </span>
                <span>
                    <strong>Download PDF</strong>
                    <small>Print-ready format</small>
                </span>
            </button>
        </div>

        <div class="flyer-preview-label">
            <div>
                <strong>Live Preview</strong>
                <span>Your flyer appearance below is the printable output.</span>
            </div>
            <span class="flyer-size-chip">A6</span>
        </div>
    </section>

    <!-- Flyer Card -->
    <div class="flyer-preview-stage">
        <div class="flyer-preview-frame">
            <div class="flyer-card-wrapper" id="flyer-preview-page-container">
                <?php
                $logoPath = $business['logo_path'];
                $dynamicQrUrl = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&ecc=H&data=" . urlencode($business['funnel_link']);
                $qrCodePath = !empty($dynamicQrUrl) ? $dynamicQrUrl : $business['qr_code_path'];
                include __DIR__ . '/../../modules/qr-print/flyer_template.php';
                ?>
            </div>
        </div>
    </div>

    <script>
        window.addEventListener('DOMContentLoaded', () => {
            const qrImg = document.getElementById('view-qr');
            if (!qrImg) return;

            const size = 300;
            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');

            const tempImg = new Image();
            tempImg.crossOrigin = 'anonymous';
            tempImg.src = qrImg.src;

            tempImg.onload = function() {
                ctx.drawImage(tempImg, 0, 0, size, size);
                const logoSize = Math.floor(size * 0.2);
                const x = (size - logoSize) / 2;
                const y = (size - logoSize) / 2;
                const padding = 6;

                ctx.fillStyle = '#ffffff';
                ctx.beginPath();
                if (ctx.roundRect) {
                    ctx.roundRect(x - padding, y - padding, logoSize + padding * 2, logoSize + padding * 2, 8);
                } else {
                    ctx.rect(x - padding, y - padding, logoSize + padding * 2, logoSize + padding * 2);
                }
                ctx.fill();

                const googleLogo = new Image();
                googleLogo.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="48" height="48"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22c-.87-2.6-2.87-4.53-5.03-4.53z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z" fill="#EA4335"/></svg>`);
                googleLogo.onload = function() {
                    ctx.drawImage(googleLogo, x, y, logoSize, logoSize);
                    qrImg.src = canvas.toDataURL('image/png');
                };
            };
        });
    </script>
</body>
</html>
