<?php
/**
 * mail_debug.php
 * Administrative page for mail system diagnostics, verification and debugging.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/mail/mail_manager.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db, $config;

// ════════════════════════════════════════════════════════════
// AJAX Action: Dynamic Template Preview
// ════════════════════════════════════════════════════════════
if (isset($_GET['action']) && $_GET['action'] === 'preview_template') {
    $type = $_GET['type'] ?? '';
    $template = $db->getMailTemplate($type);
    if (!$template) {
        echo "<div style='color: #ef4444; font-family: sans-serif; padding: 20px; font-weight: 600;'>Template not found: " . htmlspecialchars($type) . "</div>";
        exit;
    }
    
    $subject = $template['subject'];
    $bodyHtml = $template['body_html'];
    
    // Substituting mock variables
    $mockVars = [
        'name' => 'John Doe',
        'email' => 'john.doe@example.com',
        'payment_plan' => 'Premium Growth Plan',
        'business_name' => 'Vibe Coffee & Bistro',
        'funnel_link' => 'https://reviewflow.ai/r/vibecoffee',
        'reset_link' => 'https://reviewflow.ai/auth/reset-password?token=mock_token_123',
        'company_name' => 'NextGen Agency Ltd',
        'plan_status' => 'Active',
        'app_name' => 'Reviqx AI',
        'app_url' => 'https://reviewflow.ai'
    ];
    
    foreach ($mockVars as $key => $value) {
        $subject = str_replace('{{' . $key . '}}', $value, $subject);
        $bodyHtml = str_replace('{{' . $key . '}}', $value, $bodyHtml);
    }
    
    echo "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='utf-8'>
        <style>
            body { font-family: 'IBM Plex Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif; background: #f9fafb; margin: 0; padding: 20px; }
            .preview-container { background: #ffffff; max-width: 600px; margin: 20px auto; border-radius: 12px; border: 1px solid #e5e7eb; overflow: hidden; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05); }
            .preview-meta { background: #f3f4f6; padding: 16px 20px; border-bottom: 1px solid #e5e7eb; font-size: 13px; color: #4b5563; line-height: 1.5; }
            .preview-meta strong { color: #1f2937; }
            .preview-body { padding: 30px 24px; min-height: 250px; }
        </style>
    </head>
    <body>
        <div class='preview-container'>
            <div class='preview-meta'>
                <div><strong>Subject:</strong> " . htmlspecialchars($subject) . "</div>
                <div style='margin-top: 4px;'><strong>To:</strong> john.doe@example.com</div>
            </div>
            <div class='preview-body'>
                " . $bodyHtml . "
            </div>
        </div>
    </body>
    </html>
    ";
    exit;
}

// ════════════════════════════════════════════════════════════
// AJAX Action: Run Stepped Health Check Diagnostics
// ════════════════════════════════════════════════════════════
if (isset($_GET['action']) && $_GET['action'] === 'run_diagnostics') {
    header('Content-Type: application/json');
    $smtp = MailManager::getSmtpSettings();
    $steps = [
        'module_loaded' => ['name' => 'Mail Module Loaded', 'status' => false, 'message' => 'Pending...'],
        'templates_loaded' => ['name' => 'Templates Loaded', 'status' => false, 'message' => 'Pending...'],
        'smtp_configured' => ['name' => 'SMTP Settings Configured', 'status' => false, 'message' => 'Pending...'],
        'smtp_connected' => ['name' => 'SMTP Connected', 'status' => false, 'message' => 'Pending...'],
        'auth_passed' => ['name' => 'Authentication Passed', 'status' => false, 'message' => 'Pending...']
    ];

    // 1. Mail Module Loaded
    if (class_exists('MailManager')) {
        $steps['module_loaded']['status'] = true;
        $steps['module_loaded']['message'] = 'MailManager module is loaded successfully.';
    } else {
        $steps['module_loaded']['message'] = 'MailManager class is missing or not registered.';
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }

    // 2. Templates Loaded
    $required = ['welcome', 'registration', 'password_reset', 'plan', 'reminder'];
    $missing = [];
    foreach ($required as $type) {
        $tmpl = $db->getMailTemplate($type);
        if (!$tmpl) {
            $missing[] = $type;
        }
    }
    if (empty($missing)) {
        $steps['templates_loaded']['status'] = true;
        $steps['templates_loaded']['message'] = 'All ' . count($required) . ' required templates are verified in the database.';
    } else {
        $steps['templates_loaded']['message'] = 'Missing templates: ' . implode(', ', $missing);
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }

    // 3. SMTP Configured
    $host = $smtp['smtp_host'] ?? '';
    $port = (int)($smtp['smtp_port'] ?? 587);
    $user = $smtp['smtp_user'] ?? '';
    $pass = $smtp['smtp_pass'] ?? '';
    $encryption = $smtp['smtp_encryption'] ?? 'none';

    if (empty($host)) {
        $steps['smtp_configured']['message'] = 'SMTP Host is missing in settings. Fallback is set to native PHP mail().';
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }
    $steps['smtp_configured']['status'] = true;
    $steps['smtp_configured']['message'] = sprintf('Host: %s | Port: %d | Encryption: %s', $host, $port, $encryption);

    // 4. SMTP Connected
    $socketHost = $host;
    if (strtolower($encryption) === 'ssl') {
        $socketHost = 'ssl://' . $host;
    }

    $socket = @fsockopen($socketHost, $port, $errno, $errstr, 5);
    if (!$socket) {
        $steps['smtp_connected']['message'] = sprintf('Connection failed: %s (Error %d). Check hostname, port, or server firewall blocking outgoing traffic.', $errstr, $errno);
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }

    $getResponse = function($socket) {
        $response = "";
        while (($line = fgets($socket, 512)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        return $response;
    };

    $sendCommand = function($socket, $cmd) use ($getResponse) {
        fputs($socket, $cmd . "\r\n");
        return $getResponse($socket);
    };

    $greeting = $getResponse($socket);
    if (substr($greeting, 0, 3) !== '220') {
        fclose($socket);
        $steps['smtp_connected']['message'] = 'Invalid server greeting response: ' . trim($greeting);
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }

    // EHLO
    $ehlo = $sendCommand($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
    if (substr($ehlo, 0, 3) !== '250') {
        fclose($socket);
        $steps['smtp_connected']['message'] = 'EHLO handshaking failed: ' . trim($ehlo);
        echo json_encode(['success' => false, 'steps' => $steps]);
        exit;
    }

    // STARTTLS negotiation if encryption is TLS
    if (strtolower($encryption) === 'tls') {
        $starttls = $sendCommand($socket, "STARTTLS");
        if (substr($starttls, 0, 3) !== '220') {
            fclose($socket);
            $steps['smtp_connected']['message'] = 'STARTTLS command rejected: ' . trim($starttls);
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }

        $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
        }
        if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
            fclose($socket);
            $steps['smtp_connected']['message'] = 'Failed to enable TLS encryption on stream socket. SSL/TLS Handshake failure.';
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }

        // Resend EHLO
        $ehlo = $sendCommand($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
        if (substr($ehlo, 0, 3) !== '250') {
            fclose($socket);
            $steps['smtp_connected']['message'] = 'EHLO after TLS failed: ' . trim($ehlo);
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }
    }

    $steps['smtp_connected']['status'] = true;
    $steps['smtp_connected']['message'] = 'Connected and shook hands successfully with mail server.';

    // 5. Authentication Passed
    if (!empty($user) && !empty($pass)) {
        $auth = $sendCommand($socket, "AUTH LOGIN");
        if (substr($auth, 0, 3) !== '334') {
            fclose($socket);
            $steps['auth_passed']['message'] = 'AUTH LOGIN command rejected: ' . trim($auth);
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }

        $userRes = $sendCommand($socket, base64_encode($user));
        if (substr($userRes, 0, 3) !== '334') {
            fclose($socket);
            $steps['auth_passed']['message'] = 'SMTP Username rejected: ' . trim($userRes);
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }

        $passRes = $sendCommand($socket, base64_encode($pass));
        if (substr($passRes, 0, 3) !== '235') {
            fclose($socket);
            $steps['auth_passed']['message'] = 'SMTP Password authentication failed: ' . trim($passRes);
            echo json_encode(['success' => false, 'steps' => $steps]);
            exit;
        }

        $steps['auth_passed']['status'] = true;
        $steps['auth_passed']['message'] = 'Authentication passed successfully!';
    } else {
        $steps['auth_passed']['status'] = true;
        $steps['auth_passed']['message'] = 'No credentials set; skipped AUTH command (assumes open relay or local connection).';
    }

    // QUIT
    $sendCommand($socket, "QUIT");
    fclose($socket);

    echo json_encode([
        'success' => true,
        'steps' => $steps
    ]);
    exit;
}

// ════════════════════════════════════════════════════════════
// AJAX Action: Set Reminder System Status
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'set_reminder_status') {
    header('Content-Type: application/json');
    $status = $_POST['status'] ?? '0';
    $db->saveAppSetting('reminder_system_enabled', $status === '1' ? '1' : '0');
    echo json_encode(['success' => true, 'status' => $status]);
    exit;
}

// ════════════════════════════════════════════════════════════
// AJAX Action: Send Custom Test Email
// ════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'send_test_email') {
    header('Content-Type: application/json');
    $recipient = trim($_POST['recipient'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    if (empty($recipient) || empty($subject) || empty($message)) {
        echo json_encode(['success' => false, 'error' => 'All fields (recipient, subject, message) are required.']);
        exit;
    }
    
    if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'error' => 'Invalid recipient email address.']);
        exit;
    }
    
    try {
        // Dynamically save the debug_test template
        $bodyTemplate = "
        <div style=\"font-family: 'IBM Plex Sans', Arial, sans-serif; max-width: 600px; margin: 0 auto; border-radius: 8px; border: 1px solid #e5e7eb; overflow: hidden;\">
            <div style=\"background: linear-gradient(135deg, #34A853 0%, #2D9248 100%); padding: 24px; text-align: center; color: #ffffff;\">
                <h1 style=\"margin: 0; font-size: 20px; font-weight: 800;\">Mail System Diagnostic Test</h1>
            </div>
            <div style=\"padding: 30px 24px; line-height: 1.6; color: #374151;\">
                <p style=\"font-size: 16px; font-weight: 600; color: #111827; margin-top: 0;\">Hello,</p>
                <p>This is a live diagnostic email sent from the <strong>Mail Debug Module</strong>.</p>
                <div style=\"background: #f3f4f6; border-radius: 8px; padding: 16px; font-family: monospace; font-size: 14px; margin: 20px 0; border-left: 4px solid #34A853;\">
                    " . nl2br(htmlspecialchars($message)) . "
                </div>
                <p>If you are reading this email, the mail transmission flow worked successfully from the front controller to your mailbox.</p>
            </div>
            <div style=\"background: #f9fafb; padding: 16px; text-align: center; border-top: 1px solid #e5e7eb; font-size: 12px; color: #9ca3af;\">
                Sent from {{app_name}} Dashboard ({{app_url}}) at " . date('Y-m-d H:i:s') . "
            </div>
        </div>";

        $db->saveMailTemplate('debug_test', $subject, $bodyTemplate);
        
        $res = MailManager::send($recipient, 'debug_test', [
            'app_name' => $config['app_name'] ?? 'Reviqx AI',
            'app_url' => $config['app_url'] ?? ''
        ]);
        
        if ($res['success']) {
            echo json_encode([
                'success' => true,
                'message' => 'Test email successfully sent!',
                'transcript' => $res['transcript'] ?? 'No transcript recorded.'
            ]);
        } else {
            echo json_encode([
                'success' => false,
                'error' => $res['error'] ?? 'SMTP process completed with an error.',
                'transcript' => $res['transcript'] ?? 'No transcript recorded.'
            ]);
        }
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => 'Exception during transmission: ' . $e->getMessage()
        ]);
    }
    exit;
}

// ════════════════════════════════════════════════════════════
// Load System Mail Configurations & Metrics
// ════════════════════════════════════════════════════════════
$smtpSettings = MailManager::getSmtpSettings();
$hasSmtpHost = !empty($smtpSettings['smtp_host']);
$driverStatus = ($config['db_provider'] === 'mysql') ? 'MySQL Driver' : 'Firebase Driver';

// Run quick port test for dashboard indicator
$smtpConnectedLive = false;
$smtpStatusMessage = 'SMTP Settings Not Configured';
if ($hasSmtpHost) {
    $host = $smtpSettings['smtp_host'];
    $port = (int)($smtpSettings['smtp_port'] ?: 587);
    $encryption = $smtpSettings['smtp_encryption'];
    $socketHost = $host;
    if (strtolower($encryption) === 'ssl') {
        $socketHost = 'ssl://' . $host;
    }
    
    // Brief 1.5 seconds connection check
    $fp = @fsockopen($socketHost, $port, $errno, $errstr, 1.5);
    if ($fp) {
        $smtpConnectedLive = true;
        $smtpStatusMessage = 'Connected (Port open)';
        fclose($fp);
    } else {
        $smtpStatusMessage = "Connection failed: $errstr ($errno)";
    }
}

// Logs, last attempts, stats
$logs = [];
$totalCount = 0;
$successCount = 0;
$failedCount = 0;
$lastAttempt = null;
$lastSuccess = null;
$lastFailed = null;

try {
    $logs = $db->getMailLogs(200); // Retrieve 200 logs
    $totalCount = count($logs);
    foreach ($logs as $log) {
        if ($log['status'] === 'sent') {
            $successCount++;
            if (!$lastSuccess) {
                $lastSuccess = $log;
            }
        } else {
            $failedCount++;
            if (!$lastFailed) {
                $lastFailed = $log;
            }
        }
        if (!$lastAttempt) {
            $lastAttempt = $log;
        }
    }
} catch (Exception $ex) {
    error_log("Diagnostics failed loading logs: " . $ex->getMessage());
}

// Templates checklist
$requiredTemplates = [
    'welcome' => ['name' => 'Welcome Email', 'desc' => 'Sent automatically to new customers when they register.', 'vars' => 'name, email, payment_plan, app_name'],
    'registration' => ['name' => 'Registration Email', 'desc' => 'Sent to users upon registration.', 'vars' => 'name, email, app_name'],
    'password_reset' => ['name' => 'Password Reset Email', 'desc' => 'Sent when a password reset link is requested.', 'vars' => 'name, email, reset_link, app_name'],
    'plan' => ['name' => 'Plan Upgrade Email', 'desc' => 'Sent when a user plan or expiration date changes.', 'vars' => 'name, email, payment_plan, plan_status, app_name'],
    'reminder' => ['name' => 'Review Reminder Email', 'desc' => 'Can be sent to customers to remind them to leave a review.', 'vars' => 'name, email, business_name, funnel_link, app_name']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mail Debug Dashboard | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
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
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-400: #FBBC05;
            --amber-500: #F59E0B;
            --amber-600: #D97706;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 8px 28px rgba(52,168,83,0.15);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-full: 999px;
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
            max-width: 1280px;
            width: 100%;
            overflow-x: hidden;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }

        /* ── Tabs Header (SaaS Pill Bar) ── */
        .tabs-header {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.35rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            padding: 0.35rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            max-width: 100%;
        }

        .tab-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.56rem 1.05rem;
            color: var(--gray-500);
            font-weight: 600;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.16s ease;
            font-size: 0.83rem;
            white-space: nowrap;
        }

        .tab-link:hover {
            color: var(--green-700);
            background: var(--green-50);
        }
        .tab-link.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.24);
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* Page Header Banner */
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
            box-shadow: 0 2px 8px rgba(52,168,83,0.05);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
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
            box-shadow: 0 4px 12px rgba(52,168,83,0.2);
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* Metrics Grid */
        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        @media (max-width: 1200px) { .metrics-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 640px)  { .metrics-grid { grid-template-columns: 1fr; } }

        /* Card styles */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem;
            box-shadow: var(--shadow-sm);
            transition: box-shadow 0.2s ease, transform 0.2s ease;
        }
        .card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-1px);
        }

        .metric-card {
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .metric-card .icon-box {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 0.75rem;
        }

        .metric-card .metric-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.07em;
            color: var(--gray-500);
            margin-bottom: 0.25rem;
        }

        .metric-card .metric-value {
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: -0.03em;
            line-height: 1.2;
            word-break: break-all;
        }

        .metric-card .metric-sub {
            font-size: 0.72rem;
            color: var(--gray-400);
            margin-top: 0.35rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Status colors */
        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            display: inline-block;
            margin-right: 6px;
        }
        .status-dot.active { background-color: var(--green-500); box-shadow: 0 0 8px var(--green-500); }
        .status-dot.warning { background-color: var(--amber-500); box-shadow: 0 0 8px var(--amber-500); }
        .status-dot.danger { background-color: var(--red-500); box-shadow: 0 0 8px var(--red-500); }

        /* Tabbed content */
        .tabs-header-container {
            display: flex;
            gap: 0.5rem;
            border-bottom: 1.5px solid var(--gray-200);
            margin-bottom: 1.5rem;
        }
        .tab-btn {
            background: none;
            border: none;
            padding: 0.6rem 1.2rem;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--gray-500);
            cursor: pointer;
            border-bottom: 2.5px solid transparent;
            transition: all 0.2s;
        }
        .tab-btn:hover {
            color: var(--green-600);
        }
        .tab-btn.active {
            color: var(--green-500);
            border-bottom-color: var(--green-500);
        }

        .tab-panel {
            display: none;
        }
        .tab-panel.active {
            display: block;
            animation: tabFadeIn 0.3s ease-out;
        }

        @keyframes tabFadeIn {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Tables & Lists */
        .table-wrapper {
            overflow-x: auto;
            border-radius: var(--radius-md);
            border: 1px solid var(--gray-200);
        }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }
        th, td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid var(--gray-200);
            font-size: 0.82rem;
        }
        th {
            background-color: var(--gray-50);
            font-weight: 700;
            color: var(--gray-500);
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        tr:last-child td {
            border-bottom: none;
        }
        tr {
            transition: background 0.15s ease;
        }
        tbody tr:hover {
            background-color: var(--rx-cloud-white);
        }

        /* Badges */
        .badge {
            font-size: 0.68rem;
            padding: 0.2rem 0.6rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }
        .badge-success { background: var(--green-100); color: var(--green-800); }
        .badge-danger { background: var(--red-100); color: var(--red-600); }
        .badge-warning { background: var(--amber-100); color: var(--amber-600); }
        .badge-info { background: var(--blue-100); color: var(--blue-700); }

        /* Forms */
        .form-group {
            margin-bottom: 1.25rem;
        }
        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--gray-700);
            margin-bottom: 0.35rem;
        }
        .form-control {
            width: 100%;
            padding: 0.65rem 0.85rem;
            border-radius: var(--radius-sm);
            border: 1px solid var(--gray-300);
            font-family: inherit;
            font-size: 0.85rem;
            background: var(--white);
            color: var(--gray-900);
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            outline: none;
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.1);
        }

        /* Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.65rem 1.2rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.2s;
            text-decoration: none;
        }
        .btn-primary {
            background: var(--green-gradient);
            color: var(--white);
            box-shadow: 0 2px 8px rgba(52, 168, 83, 0.2);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.35);
            transform: translateY(-1px);
        }
        .btn-secondary {
            background: var(--white);
            border-color: var(--gray-300);
            color: var(--gray-700);
        }
        .btn-secondary:hover {
            background: var(--gray-50);
            border-color: var(--gray-400);
        }
        .btn-danger {
            background: #ef4444;
            color: var(--white);
        }
        .btn-danger:hover {
            background: #dc2626;
        }
        .btn-sm {
            padding: 0.35rem 0.75rem;
            font-size: 0.78rem;
            border-radius: 6px;
        }

        /* Grid layouts */
        .grid-2col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 900px) {
            .grid-2col { grid-template-columns: 1fr; }
        }

        /* Help guides */
        .help-box {
            background: var(--rx-cloud-white);
            border-left: 4px solid var(--blue-500);
            padding: 1rem;
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            font-size: 0.8rem;
            color: var(--gray-700);
            margin-bottom: 1rem;
        }

        /* Stepper check list */
        .step-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        .step-item {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.85rem;
            border-bottom: 1px solid var(--gray-100);
        }
        .step-item:last-child {
            border-bottom: none;
        }
        .step-icon {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.7rem;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .step-icon.success { background: var(--green-100); color: var(--green-700); }
        .step-icon.danger { background: var(--red-100); color: var(--red-600); }
        .step-icon.pending { background: var(--gray-100); color: var(--gray-400); }

        .step-info {
            flex: 1;
        }
        .step-name {
            font-weight: 700;
            font-size: 0.85rem;
            color: var(--gray-900);
        }
        .step-desc {
            font-size: 0.78rem;
            color: var(--gray-500);
            margin-top: 0.15rem;
        }

        /* Modal Dialog */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(17, 24, 39, 0.6);
            backdrop-filter: blur(4px);
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease;
        }
        .modal.open {
            opacity: 1;
            pointer-events: auto;
        }
        .modal-content {
            background: var(--white);
            width: 90%;
            max-width: 750px;
            max-height: 85vh;
            border-radius: var(--radius-lg);
            box-shadow: 0 20px 25px -5px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            transform: scale(0.95);
            transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .modal.open .modal-content {
            transform: scale(1);
        }
        .modal-header {
            padding: 1.2rem 1.5rem;
            border-bottom: 1px solid var(--gray-200);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .modal-header h3 {
            font-size: 1rem;
            font-weight: 800;
            color: var(--gray-800);
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            font-weight: 500;
            color: var(--gray-400);
            cursor: pointer;
            line-height: 1;
            transition: color 0.15s;
        }
        .modal-close:hover {
            color: var(--gray-800);
        }
        .modal-body {
            padding: 1.5rem;
            overflow-y: auto;
            flex-grow: 1;
        }
        .modal-footer {
            padding: 1rem 1.5rem;
            border-top: 1px solid var(--gray-200);
            background: var(--gray-50);
            display: flex;
            justify-content: flex-end;
        }

        /* Code/Transcript formatting */
        .transcript-box {
            background: var(--rx-navy);
            color: var(--rx-cloud-white);
            font-family: 'Courier New', Courier, monospace;
            padding: 1.25rem;
            border-radius: var(--radius-sm);
            font-size: 0.8rem;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 400px;
            overflow-y: auto;
            border-left: 4px solid var(--green-500);
            line-height: 1.5;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
<div class="layout-container">
    <?php include __DIR__ . '/sidebar.php'; ?>

    <main class="main-content">
        <!-- ═══════ PAGE HEADER BANNER ═══════ -->
        <div class="page-header-banner">
            <div class="header-banner-left">
                <div class="header-banner-icon">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                </div>
                <div class="header-banner-info">
                    <h1>Mail System Debug Module</h1>
                    <p class="header-subtitle">Perform SMTP checkups, view raw dialogue logs, and run diagnostics.</p>
                </div>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                <span class="status-dot <?php echo $smtpConnectedLive ? 'active' : ($hasSmtpHost ? 'danger' : 'warning'); ?>"></span>
                <?php echo htmlspecialchars($smtpStatusMessage); ?>
            </div>
        </div>

        <!-- ═══════ TABS HEADER ═══════ -->
        <div class="tabs-header animate-fade">
            <a href="index.php?route=admin/mails&tab=templates" class="tab-link">Email Templates</a>
            <a href="index.php?route=admin/mails&tab=smtp" class="tab-link">SMTP Settings</a>
            <a href="index.php?route=admin/mails&tab=logs" class="tab-link">Sent Mail History</a>
            <a href="index.php?route=admin/mails&tab=reminders" class="tab-link">Reminder Control</a>
            <a href="index.php?route=admin/mail-debug" class="tab-link active">Mail Debug</a>
        </div>

        <!-- ═══════ MAIL DASHBOARD OPERATIONAL METRICS ═══════ -->
        <section class="metrics-grid">
            <!-- SMTP Status -->
            <div class="card metric-card">
                <div>
                    <div class="icon-box" style="background: <?php echo $smtpConnectedLive ? 'var(--green-50)' : 'var(--red-50)'; ?>;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="<?php echo $smtpConnectedLive ? 'var(--green-500)' : 'var(--red-500)'; ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <p class="metric-label">SMTP Connection</p>
                    <p class="metric-value"><?php echo $smtpConnectedLive ? 'CONNECTED' : ($hasSmtpHost ? 'OFFLINE' : 'UNSET'); ?></p>
                </div>
                <p class="metric-sub"><?php echo htmlspecialchars($smtpSettings['smtp_host'] ?: 'No Host configured'); ?></p>
            </div>

            <!-- Mail Driver Status -->
            <div class="card metric-card">
                <div>
                    <div class="icon-box" style="background: var(--blue-50);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--blue-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
                    </div>
                    <p class="metric-label">Mail Driver Status</p>
                    <p class="metric-value">Active Socket</p>
                </div>
                <p class="metric-sub"><?php echo htmlspecialchars($driverStatus); ?></p>
            </div>

            <!-- Queue Status -->
            <div class="card metric-card">
                <div>
                    <div class="icon-box" style="background: var(--amber-50);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--amber-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    </div>
                    <p class="metric-label">Mail Queue Status</p>
                    <p class="metric-value">Direct Delivery</p>
                </div>
                <p class="metric-sub">Synchronous (0 pending)</p>
            </div>

            <!-- Last Mail Attempt Info -->
            <div class="card metric-card">
                <div>
                    <div class="icon-box" style="background: var(--gray-100);">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="var(--gray-500)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </div>
                    <p class="metric-label">Last Transmission</p>
                    <p class="metric-value" style="font-size: 1.1rem; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                        <?php echo $lastAttempt ? htmlspecialchars($lastAttempt['recipient']) : 'None recorded'; ?>
                    </p>
                </div>
                <p class="metric-sub">
                    <?php echo $lastAttempt ? date('d-M H:i:s', strtotime($lastAttempt['sent_at'])) . ' (' . $lastAttempt['status'] . ')' : 'No historical logs'; ?>
                </p>
            </div>
        </section>

        <!-- ═══════ TAB CONTAINER ═══════ -->
        <div class="tabs-header-container">
            <button class="tab-btn active" onclick="switchTab('dashboard')">Dashboard & Config</button>
            <button class="tab-btn" onclick="switchTab('diagnostics')">Diagnostics & Tests</button>
            <button class="tab-btn" onclick="switchTab('logs')">Mail Logs (<?php echo $totalCount; ?>)</button>
        </div>

        <!-- ═══════ PANEL 1: DASHBOARD & CONFIGURATION CHECK ═══════ -->
        <div id="panel-dashboard" class="tab-panel active">
            <div class="grid-2col">
                <div class="card">
                    <h3 style="font-weight: 800; margin-bottom: 1rem; color: var(--gray-800); font-size: 0.95rem;">SMTP Configuration Parameters</h3>
                    <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Verify these settings in database. Sensitive parameters are masked to safeguard credentials.</p>
                    
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr><th>Parameter</th><th>Value</th><th>Status</th></tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>SMTP Host</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_host'] ?: '-'); ?></code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_host']) ? '<span class="badge badge-success">Set</span>' : '<span class="badge badge-danger">Missing</span>'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Port</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_port'] ?: '-'); ?></code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_port']) ? '<span class="badge badge-success">Set</span>' : '<span class="badge badge-danger">Missing</span>'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Encryption Protocol</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_encryption'] ?: 'none'); ?></code></td>
                                    <td><span class="badge badge-info">Verified</span></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Username</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_user'] ?: '-'); ?></code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_user']) ? '<span class="badge badge-success">Set</span>' : '<span class="badge badge-danger">Missing</span>'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>SMTP Password</strong></td>
                                    <td><code>[MASKED VALUE]</code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_pass']) ? '<span class="badge badge-success">Configured</span>' : '<span class="badge badge-danger">Missing</span>'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>From Address</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_from_email'] ?: '-'); ?></code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_from_email']) ? '<span class="badge badge-success">Set</span>' : '<span class="badge badge-danger">Missing</span>'; ?></td>
                                </tr>
                                <tr>
                                    <td><strong>From Name</strong></td>
                                    <td><code><?php echo htmlspecialchars($smtpSettings['smtp_from_name'] ?: '-'); ?></code></td>
                                    <td><?php echo !empty($smtpSettings['smtp_from_name']) ? '<span class="badge badge-success">Set</span>' : '<span class="badge badge-warning">Default</span>'; ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div>
                        <h3 style="font-weight: 800; margin-bottom: 0.5rem; color: var(--gray-800); font-size: 0.95rem;">Last Transaction Statistics</h3>
                        <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Chronological results of recent outgoing transactional mail jobs.</p>
                        
                        <div style="display: flex; flex-direction: column; gap: 0.85rem; margin-bottom: 1rem;">
                            <!-- Last Attempted Card -->
                            <div style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-sm); padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--gray-400); text-transform: uppercase;">Last Mail Attempted</div>
                                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--gray-800); margin-top: 0.1rem;">
                                        <?php echo $lastAttempt ? htmlspecialchars($lastAttempt['recipient']) : 'None'; ?>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.75rem; color: var(--gray-400);"><?php echo $lastAttempt ? date('d M, H:i', strtotime($lastAttempt['sent_at'])) : '-'; ?></div>
                                    <span class="badge <?php echo ($lastAttempt && $lastAttempt['status'] === 'sent') ? 'badge-success' : 'badge-danger'; ?>" style="font-size: 0.6rem; padding: 0.1rem 0.4rem; margin-top: 0.2rem;"><?php echo $lastAttempt ? $lastAttempt['status'] : 'None'; ?></span>
                                </div>
                            </div>

                            <!-- Last Success Card -->
                            <div style="background: var(--green-50); border: 1px solid var(--green-200); border-radius: var(--radius-sm); padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--green-700); text-transform: uppercase;">Last Successful Mail</div>
                                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--green-800); margin-top: 0.1rem;">
                                        <?php echo $lastSuccess ? htmlspecialchars($lastSuccess['recipient']) : 'None'; ?>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.75rem; color: var(--green-700);"><?php echo $lastSuccess ? date('d M, H:i', strtotime($lastSuccess['sent_at'])) : '-'; ?></div>
                                    <span class="badge badge-success" style="font-size: 0.6rem; padding: 0.1rem 0.4rem; margin-top: 0.2rem;">Sent</span>
                                </div>
                            </div>

                            <!-- Last Failed Card -->
                            <div style="background: var(--red-50); border: 1px solid var(--red-100); border-radius: var(--radius-sm); padding: 0.75rem 1rem; display: flex; align-items: center; justify-content: space-between;">
                                <div>
                                    <div style="font-size: 0.7rem; font-weight: 700; color: var(--red-600); text-transform: uppercase;">Last Failed Mail</div>
                                    <div style="font-weight: 700; font-size: 0.85rem; color: var(--red-800); margin-top: 0.1rem;">
                                        <?php echo $lastFailed ? htmlspecialchars($lastFailed['recipient']) : 'None'; ?>
                                    </div>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-size: 0.75rem; color: var(--red-500);"><?php echo $lastFailed ? date('d M, H:i', strtotime($lastFailed['sent_at'])) : '-'; ?></div>
                                    <span class="badge badge-danger" style="font-size: 0.6rem; padding: 0.1rem 0.4rem; margin-top: 0.2rem;">Failed</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div style="text-align: center; border-top: 1px solid var(--gray-200); padding-top: 1rem; display: flex; gap: 0.75rem; justify-content: flex-end;">
                        <a href="index.php?route=admin/mails&tab=smtp" class="btn btn-secondary btn-sm">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                            Edit SMTP Settings
                        </a>
                        <button class="btn btn-primary btn-sm" onclick="switchTab('diagnostics')">Go to Diagnostics</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════ PANEL 2: HEALTH DIAGNOSTIC & TEST TOOL ═══════ -->
        <div id="panel-diagnostics" class="tab-panel">
            <!-- Mail Diagnostics Checker -->
            <div class="grid-2col">
                <div class="card">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <h3 style="font-weight: 800; color: var(--gray-800); font-size: 0.95rem;">Interactive Health Check</h3>
                        <button id="run-diagnostic-btn" class="btn btn-primary btn-sm" onclick="runDiagnostics()">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4"/><path d="m16.2 7.8 2.9-2.9"/><path d="M18 12h4"/><path d="m16.2 16.2 2.9 2.9"/><path d="M12 18v4"/><path d="m7.8 16.2-2.9 2.9"/><path d="M2 12h4"/><path d="m7.8 7.8-2.9-2.9"/></svg>
                            Run Diagnostics
                        </button>
                    </div>
                    <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Perform a structured checkup from PHP class initialization to full SMTP authentication handshake.</p>
                    
                    <div style="border: 1px solid var(--gray-200); border-radius: var(--radius-sm); overflow: hidden;">
                        <ul class="step-list">
                            <li class="step-item">
                                <div id="icon-module_loaded" class="step-icon pending">?</div>
                                <div class="step-info">
                                    <div class="step-name">Mail Module Loaded</div>
                                    <div id="msg-module_loaded" class="step-desc">Pending diagnosis run.</div>
                                </div>
                            </li>
                            <li class="step-item">
                                <div id="icon-templates_loaded" class="step-icon pending">?</div>
                                <div class="step-info">
                                    <div class="step-name">Templates Loaded</div>
                                    <div id="msg-templates_loaded" class="step-desc">Pending templates load check.</div>
                                </div>
                            </li>
                            <li class="step-item">
                                <div id="icon-smtp_configured" class="step-icon pending">?</div>
                                <div class="step-info">
                                    <div class="step-name">SMTP Configured</div>
                                    <div id="msg-smtp_configured" class="step-desc">Pending server configurations review.</div>
                                </div>
                            </li>
                            <li class="step-item">
                                <div id="icon-smtp_connected" class="step-icon pending">?</div>
                                <div class="step-info">
                                    <div class="step-name">SMTP Connection</div>
                                    <div id="msg-smtp_connected" class="step-desc">Pending server connection attempt.</div>
                                </div>
                            </li>
                            <li class="step-item">
                                <div id="icon-auth_passed" class="step-icon pending">?</div>
                                <div class="step-info">
                                    <div class="step-name">SMTP Authentication</div>
                                    <div id="msg-auth_passed" class="step-desc">Pending credential authentication tests.</div>
                                </div>
                            </li>
                        </ul>
                    </div>
                </div>

                <!-- Live Test Email Sender -->
                <div class="card">
                    <h3 style="font-weight: 800; margin-bottom: 0.5rem; color: var(--gray-800); font-size: 0.95rem;">Send Test Email</h3>
                    <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Transmit a real email to verify settings. Successful logs will record raw dialog dialogues.</p>
                    
                    <form id="test-email-form" onsubmit="sendTestEmail(event)">
                        <div class="form-group">
                            <label for="recipient">Recipient Email *</label>
                            <input type="email" id="recipient" name="recipient" class="form-control" placeholder="admin@example.com" required>
                        </div>
                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <input type="text" id="subject" name="subject" class="form-control" placeholder="Mail System Live Diagnostics" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Test Message *</label>
                            <textarea id="message" name="message" rows="4" class="form-control" style="resize:vertical;" placeholder="Write a short message to transmit..." required></textarea>
                        </div>
                        <div style="text-align: right;">
                            <button id="send-test-btn" type="submit" class="btn btn-primary">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                                Send Test Email
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Templates Checkup list -->
            <div class="card" style="margin-bottom: 1.5rem;">
                <h3 style="font-weight: 800; margin-bottom: 0.5rem; color: var(--gray-800); font-size: 0.95rem;">Transactional Mail Templates Status</h3>
                <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Validate transactional templates presence in the system database.</p>
                
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr><th>Template</th><th>Variables Placeholders</th><th>Description</th><th>Verification</th><th>Action</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($requiredTemplates as $type => $tmpl): ?>
                                <?php 
                                    $data = $db->getMailTemplate($type);
                                    $exists = !empty($data);
                                ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($tmpl['name']); ?></strong><br><small style="color: var(--gray-400);">Type: <code><?php echo $type; ?></code></small></td>
                                    <td>
                                        <?php foreach (explode(', ', $tmpl['vars']) as $v): ?>
                                            <span style="font-size: 0.72rem; background: var(--gray-100); border: 1.5px solid var(--gray-200); padding: 0.1rem 0.35rem; border-radius: 4px; display: inline-block; margin: 1px;">{{<?php echo $v; ?>}}</span>
                                        <?php endforeach; ?>
                                    </td>
                                    <td style="color: var(--gray-500); font-size: 0.8rem;"><?php echo htmlspecialchars($tmpl['desc']); ?></td>
                                    <td>
                                        <?php if ($exists): ?>
                                            <span class="badge badge-success">✓ Verified</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">✗ Missing</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($exists): ?>
                                            <button class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.55rem; font-size: 0.72rem;" onclick="previewTemplate('<?php echo $type; ?>', '<?php echo htmlspecialchars($tmpl['name']); ?>')">
                                                Preview Render
                                            </button>
                                        <?php else: ?>
                                            <span style="color: var(--gray-400); font-size: 0.75rem;">Unavailable</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ═══════ PANEL 3: MAIL AUDIT LOGS PAGE ═══════ -->
        <div id="panel-logs" class="tab-panel">
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.25rem;">
                    <div>
                        <h3 style="font-weight: 800; color: var(--gray-800); font-size: 0.95rem;">System Outgoing Mail Logs</h3>
                        <p style="font-size: 0.82rem; color: var(--gray-500); margin-top: 0.15rem;">Review the historical dialogue and raw failure trace codes of outgoing jobs.</p>
                    </div>
                    
                    <!-- Filtering controls -->
                    <div style="display: flex; gap: 0.5rem; align-items: center;">
                        <input type="text" id="log-search-input" class="form-control" style="width: 200px; padding: 0.35rem 0.75rem; font-size: 0.8rem;" placeholder="Search recipient/subject..." onkeyup="filterLogs()">
                        <div style="display: flex; border: 1.5px solid var(--gray-200); border-radius: 6px; overflow: hidden; background: var(--white);">
                            <button id="filter-btn-all" class="btn btn-sm btn-secondary active" style="border: none; border-radius: 0; padding: 0.35rem 0.85rem;" onclick="setLogStatusFilter('all')">All</button>
                            <button id="filter-btn-sent" class="btn btn-sm btn-secondary" style="border: none; border-radius: 0; padding: 0.35rem 0.85rem;" onclick="setLogStatusFilter('sent')">Success</button>
                            <button id="filter-btn-failed" class="btn btn-sm btn-secondary" style="border: none; border-radius: 0; padding: 0.35rem 0.85rem;" onclick="setLogStatusFilter('failed')">Failed</button>
                        </div>
                    </div>
                </div>

                <div class="table-wrapper">
                    <table id="mail-logs-table">
                        <thead>
                            <tr><th>Date & Time</th><th>Recipient</th><th>Subject</th><th>Template Type</th><th>Status</th><th>Diagnostics Detail</th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logs)): ?>
                                <tr id="no-logs-row">
                                    <td colspan="6" style="text-align: center; padding: 3rem 1rem; color: var(--gray-400);">
                                        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="display: block; margin: 0 auto 0.5rem;"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                                        No outgoing mail transactions logged.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($logs as $log): ?>
                                    <tr class="log-row" data-status="<?php echo $log['status']; ?>" data-recipient="<?php echo strtolower(htmlspecialchars($log['recipient'])); ?>" data-subject="<?php echo strtolower(htmlspecialchars($log['subject'])); ?>">
                                        <td style="white-space: nowrap;"><?php echo date('Y-m-d H:i:s', strtotime($log['sent_at'])); ?></td>
                                        <td><strong><?php echo htmlspecialchars($log['recipient']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($log['subject']); ?></td>
                                        <td><span class="badge badge-info"><?php echo htmlspecialchars($log['template_type']); ?></span></td>
                                        <td>
                                            <?php if ($log['status'] === 'sent'): ?>
                                                <span class="badge badge-success">Success</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Failed</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <!-- Data mappings hidden for modal access -->
                                            <div id="transcript-data-<?php echo $log['id']; ?>" style="display: none;"><?php echo htmlspecialchars($log['smtp_response'] ?? 'No SMTP transcript captured for native fallback or mock connection.'); ?></div>
                                            <div id="error-data-<?php echo $log['id']; ?>" style="display: none;"><?php echo htmlspecialchars($log['error_message'] ?? 'None'); ?></div>
                                            
                                            <button class="btn btn-secondary btn-sm" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;" onclick="viewLogsTranscript(<?php echo $log['id']; ?>, '<?php echo htmlspecialchars($log['recipient']); ?>', '<?php echo $log['status']; ?>')">
                                                View Transcript
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            <!-- Empty row for search filtering fallback -->
                            <tr id="empty-search-row" style="display: none;">
                                <td colspan="6" style="text-align: center; padding: 3rem 1rem; color: var(--gray-400);">
                                    No logged entries match your search/filters.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Help Accordion / Common Failures Mode Diagnostic -->
            <div class="card" style="margin-top: 1.5rem; margin-bottom: 2rem;">
                <h3 style="font-weight: 800; margin-bottom: 0.75rem; color: var(--gray-800); font-size: 0.95rem;">Mail System Common Failure Guide</h3>
                <p style="font-size: 0.82rem; color: var(--gray-500); margin-bottom: 1.25rem;">Compare raw transcript code patterns with standard SMTP error classifications to quickly isolate problems.</p>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; font-size: 0.82rem; line-height: 1.6;">
                    <div style="background: var(--rx-cloud-white); border-radius: var(--radius-sm); border: 1.5px solid var(--gray-200); padding: 1rem;">
                        <h4 style="font-weight: 700; color: var(--red-600); margin-bottom: 0.5rem;">Connection & Network Failures</h4>
                        <ul style="padding-left: 1.25rem;">
                            <li style="margin-bottom: 0.35rem;"><strong>Invalid SMTP Host / DNS Error</strong>: Handshake reports connection time out or cannot resolve. Verify address spelling or ISP restrictions.</li>
                            <li style="margin-bottom: 0.35rem;"><strong>Connection Refused (Port 25/465/587)</strong>: Remote server closed the port, or outgoing firewall blocks socket streams. Try switching ports.</li>
                            <li style="margin-bottom: 0.35rem;"><strong>SMTP Timeout</strong>: Latency or network bottleneck during data transmission.</li>
                        </ul>
                    </div>

                    <div style="background: var(--rx-cloud-white); border-radius: var(--radius-sm); border: 1.5px solid var(--gray-200); padding: 1rem;">
                        <h4 style="font-weight: 700; color: var(--red-600); margin-bottom: 0.5rem;">Negotiation & Credential Failures</h4>
                        <ul style="padding-left: 1.25rem;">
                            <li style="margin-bottom: 0.35rem;"><strong>SMTP Authentication Failed (Code 535)</strong>: Password/Username was rejected. Exclude security protocols (e.g. Gmail requires App Passwords).</li>
                            <li style="margin-bottom: 0.35rem;"><strong>SSL/TLS Handshake Error</strong>: Stream negotiation failed. Confirm if your port maps to SSL vs TLS.</li>
                            <li style="margin-bottom: 0.35rem;"><strong>Recipient Rejected (Code 550)</strong>: Destination mailbox is full, deleted, or blocks sender address.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ════════════════════════════════════════════════════════════
    MODAL WINDOWS FOR DETAILS & PREVIEWS
    ════════════════════════════════════════════════════════════ -->

<!-- Transcript/Error Details Modal -->
<div id="transcript-modal" class="modal" onclick="closeModal('transcript-modal')">
    <div class="modal-content" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 id="modal-title">Mail SMTP Connection Dialogue</h3>
            <button class="modal-close" onclick="closeModal('transcript-modal')">&times;</button>
        </div>
        <div class="modal-body">
            <div id="modal-error-alert" style="background: var(--red-50); border: 1px solid var(--red-100); border-left: 4px solid var(--red-500); padding: 1rem; border-radius: var(--radius-sm); color: var(--red-600); font-size: 0.85rem; margin-bottom: 1.25rem; font-weight: 600; display: none;">
                Error: <span id="modal-error-message"></span>
            </div>
            
            <p style="font-size: 0.82rem; font-weight: 700; color: var(--gray-500); margin-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.05em;">Dialogue Transcript</p>
            <div id="modal-transcript-content" class="transcript-box"></div>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary btn-sm" onclick="closeModal('transcript-modal')">Close</button>
        </div>
    </div>
</div>

<!-- Template Render IFrame Preview Modal -->
<div id="preview-modal" class="modal" onclick="closeModal('preview-modal')">
    <div class="modal-content" style="max-width: 680px; height: 85vh;" onclick="event.stopPropagation()">
        <div class="modal-header">
            <h3 id="preview-modal-title">Email Template Rendering</h3>
            <button class="modal-close" onclick="closeModal('preview-modal')">&times;</button>
        </div>
        <div class="modal-body" style="padding: 0; overflow: hidden; background: var(--rx-border);">
            <iframe id="preview-iframe" style="width: 100%; height: 100%; border: none; background: var(--rx-cloud-white);"></iframe>
        </div>
        <div class="modal-footer">
            <button class="btn btn-secondary btn-sm" onclick="closeModal('preview-modal')">Close</button>
        </div>
    </div>
</div>

<!-- ════════════════════════════════════════════════════════════
    JAVASCRIPT HANDLERS
    ════════════════════════════════════════════════════════════ -->
<script>
    let currentLogFilter = 'all';

    // Switch Panel Tabs
    function switchTab(tabId) {
        document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
        document.querySelectorAll('.tab-panel').forEach(panel => panel.classList.remove('active'));

        // Target matching button
        let targetBtn = Array.from(document.querySelectorAll('.tab-btn')).find(btn => btn.innerText.toLowerCase().includes(tabId));
        if (targetBtn) targetBtn.classList.add('active');

        let targetPanel = document.getElementById('panel-' + tabId);
        if (targetPanel) targetPanel.classList.add('active');
    }

    // Modal Control Helper
    function openModal(id) {
        document.getElementById(id).classList.add('open');
    }

    function closeModal(id) {
        document.getElementById(id).classList.remove('open');
    }

    // View raw SMTP Logs transcript Modal
    function viewLogsTranscript(id, recipient, status) {
        const titleEl = document.getElementById('modal-title');
        titleEl.innerText = `SMTP Handshake Trace for ${recipient}`;

        const transcriptText = document.getElementById(`transcript-data-${id}`).innerText;
        const errorText = document.getElementById(`error-data-${id}`).innerText;

        const alertEl = document.getElementById('modal-error-alert');
        const errorMsgEl = document.getElementById('modal-error-message');

        if (status === 'failed' || errorText !== 'None') {
            alertEl.style.display = 'block';
            errorMsgEl.innerText = errorText;
        } else {
            alertEl.style.display = 'none';
        }

        document.getElementById('modal-transcript-content').innerText = transcriptText;
        openModal('transcript-modal');
    }

    // Preview Render of HTML Email Templates
    function previewTemplate(type, name) {
        document.getElementById('preview-modal-title').innerText = `Live Mock Render: ${name}`;
        const iframe = document.getElementById('preview-iframe');
        iframe.src = `index.php?route=admin/mail-debug&action=preview_template&type=${type}`;
        openModal('preview-modal');
    }

    // Client-side quick filter logic
    function setLogStatusFilter(status) {
        currentLogFilter = status;
        document.querySelectorAll('[id^="filter-btn-"]').forEach(btn => btn.classList.remove('active'));
        document.getElementById(`filter-btn-${status}`).classList.add('active');
        filterLogs();
    }

    function filterLogs() {
        const query = document.getElementById('log-search-input').value.toLowerCase().trim();
        const rows = document.querySelectorAll('.log-row');
        let matchedCount = 0;

        rows.forEach(row => {
            const statusMatch = (currentLogFilter === 'all' || row.getAttribute('data-status') === currentLogFilter);
            const textMatch = (!query || 
                               row.getAttribute('data-recipient').includes(query) || 
                               row.getAttribute('data-subject').includes(query));

            if (statusMatch && textMatch) {
                row.style.display = '';
                matchedCount++;
            } else {
                row.style.display = 'none';
            }
        });

        const noLogsRow = document.getElementById('no-logs-row');
        const emptySearchRow = document.getElementById('empty-search-row');

        if (noLogsRow && noLogsRow.style.display !== 'none' && matchedCount === 0) {
            // No logs at all
            if (emptySearchRow) emptySearchRow.style.display = 'none';
        } else {
            if (matchedCount === 0) {
                if (emptySearchRow) emptySearchRow.style.display = '';
            } else {
                if (emptySearchRow) emptySearchRow.style.display = 'none';
            }
        }
    }

    // Run stepped SMTP health check diagnostics
    function runDiagnostics() {
        const btn = document.getElementById('run-diagnostic-btn');
        btn.disabled = true;
        btn.innerHTML = `<span style="display:inline-block;animation:spin 1s linear infinite;margin-right:5px;">↻</span> Testing...`;

        // Clear icon statuses to pending
        const stepKeys = ['module_loaded', 'templates_loaded', 'smtp_configured', 'smtp_connected', 'auth_passed'];
        stepKeys.forEach(k => {
            const icon = document.getElementById(`icon-${k}`);
            icon.className = 'step-icon pending';
            icon.innerText = '?';
            document.getElementById(`msg-${k}`).innerText = 'Testing...';
        });

        fetch('index.php?route=admin/mail-debug&action=run_diagnostics')
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4"/><path d="m16.2 7.8 2.9-2.9"/><path d="M18 12h4"/><path d="m16.2 16.2 2.9 2.9"/><path d="M12 18v4"/><path d="m7.8 16.2-2.9 2.9"/><path d="M2 12h4"/><path d="m7.8 7.8-2.9-2.9"/></svg> Run Diagnostics`;

                // Render each key
                Object.keys(data.steps).forEach(k => {
                    const step = data.steps[k];
                    const icon = document.getElementById(`icon-${k}`);
                    const msg = document.getElementById(`msg-${k}`);

                    if (step.status) {
                        icon.className = 'step-icon success';
                        icon.innerText = '✓';
                        msg.innerText = step.message;
                    } else {
                        icon.className = 'step-icon danger';
                        icon.innerText = '✗';
                        msg.innerText = step.message;
                    }
                });
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4"/><path d="m16.2 7.8 2.9-2.9"/><path d="M18 12h4"/><path d="m16.2 16.2 2.9 2.9"/><path d="M12 18v4"/><path d="m7.8 16.2-2.9 2.9"/><path d="M2 12h4"/><path d="m7.8 7.8-2.9-2.9"/></svg> Run Diagnostics`;
                alert('An error occurred while running SMTP diagnostics: ' + err.message);
            });
    }

    // Submit Custom Test Email Form
    function sendTestEmail(e) {
        e.preventDefault();
        const btn = document.getElementById('send-test-btn');
        const form = document.getElementById('test-email-form');
        
        btn.disabled = true;
        btn.innerHTML = `<span style="display:inline-block;animation:spin 1s linear infinite;margin-right:5px;">↻</span> Transmitting...`;

        const formData = new FormData(form);

        fetch('index.php?route=admin/mail-debug&action=send_test_email', {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Send Test Email`;

                if (data.success) {
                    alert('✓ Success: ' + data.message);
                    form.reset();
                    // Load the transcript in modal immediately to inspect dialogue
                    document.getElementById('modal-title').innerText = 'Test Outgoing SMTP Transcript Details';
                    document.getElementById('modal-error-alert').style.display = 'none';
                    document.getElementById('modal-transcript-content').innerText = data.transcript;
                    openModal('transcript-modal');
                    
                    // Reload page after a delay or just switch to logs if they want to review
                    setTimeout(() => {
                        window.location.reload();
                    }, 2000);
                } else {
                    alert('✗ Failed: ' + data.error);
                    if (data.transcript) {
                        document.getElementById('modal-title').innerText = 'Failed Outgoing SMTP Transcript';
                        document.getElementById('modal-error-alert').style.display = 'block';
                        document.getElementById('modal-error-message').innerText = data.error;
                        document.getElementById('modal-transcript-content').innerText = data.transcript;
                        openModal('transcript-modal');
                    }
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = `<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg> Send Test Email`;
                alert('An error occurred during submission: ' + err.message);
            });
    }

    function setReminderStatus(status) {
        const formData = new FormData();
        formData.append('status', status);
        fetch('index.php?route=admin/mail-debug&action=set_reminder_status', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert('Failed to update status');
            }
        })
        .catch(err => {
            alert('Error updating status: ' + err.message);
        });
    }
</script>

<style>
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
</style>
</body>
</html>
