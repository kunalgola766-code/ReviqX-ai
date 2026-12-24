<?php
/**
 * mails.php
 * Administrative panel to manage system email templates and view sent mail logs.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/mail/mail_manager.php';
require_once __DIR__ . '/../../modules/mail/mail_templates_data.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$success = '';
$error = '';

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'templates';
if (!in_array($activeTab, ['templates', 'smtp', 'logs', 'reminders'], true)) {
    $activeTab = 'templates';
}

// Handle SMTP Settings Save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'save_template') {
        $type = isset($_POST['template_type']) ? trim($_POST['template_type']) : '';
        $subject = isset($_POST['subject']) ? trim($_POST['subject']) : '';
        
        $htmlInput = isset($_POST['body_html']) ? trim($_POST['body_html']) : '';
        $cssInput = isset($_POST['body_css']) ? trim($_POST['body_css']) : '';
        $jsInput = isset($_POST['body_js']) ? trim($_POST['body_js']) : '';
        
        $htmlInput = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $htmlInput);
        $htmlInput = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $htmlInput);
        
        $bodyHtml = $htmlInput;
        if (!empty($cssInput)) {
            $bodyHtml .= "\n<style>\n" . $cssInput . "\n</style>";
        }
        if (!empty($jsInput)) {
            $bodyHtml .= "\n<script>\n" . $jsInput . "\n</script>";
        }
        
        if (empty($type) || empty($subject) || empty($htmlInput)) {
            $error = "All template fields are required.";
        } else {
            try {
                $res = $db->saveMailTemplate($type, $subject, $bodyHtml);
                if ($res) {
                    $success = "Template '" . ucfirst($type) . "' updated successfully!";
                } else {
                    $error = "Failed to update the template.";
                }
            } catch (Exception $e) {
                $error = "Error saving template: " . $e->getMessage();
            }
        }
    } elseif ($action === 'reset_template') {
        $type = isset($_POST['template_type']) ? trim($_POST['template_type']) : '';
        require_once __DIR__ . '/../../modules/mail/mail_templates_data.php';
        $defaultTemplates = MailTemplatesData::getDefaultTemplates();

        if (isset($defaultTemplates[$type])) {
            try {
                $body = $defaultTemplates[$type]['body_html'] ?? $defaultTemplates[$type]['body'] ?? '';
                $res = $db->saveMailTemplate($type, $defaultTemplates[$type]['subject'], $body);
                if ($res) {
                    $success = "Template '" . ucfirst($type) . "' has been reset to default values.";
                } else {
                    $error = "Failed to reset template.";
                }
            } catch (Exception $e) {
                $error = "Error resetting template: " . $e->getMessage();
            }
        } else {
            $error = "Unknown template type.";
        }
    } elseif ($action === 'reset_all_templates') {
        require_once __DIR__ . '/../../modules/mail/mail_templates_data.php';
        $defaultTemplates = MailTemplatesData::getDefaultTemplates();
        $resetCount = 0;
        try {
            foreach ($defaultTemplates as $tType => $tData) {
                $body = $tData['body_html'] ?? $tData['body'] ?? '';
                $db->saveMailTemplate($tType, $tData['subject'], $body);
                $resetCount++;
            }
            $success = "All $resetCount email templates have been reset to modern default SaaS layouts with Instagram follow option!";
        } catch (Exception $e) {
            $error = "Error resetting all templates: " . $e->getMessage();
        }
    } elseif ($action === 'save_smtp') {
        $smtpFields = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'smtp_from_name', 'smtp_from_email'];
        try {
            foreach ($smtpFields as $field) {
                $value = isset($_POST[$field]) ? trim($_POST[$field]) : '';
                $db->saveAppSetting($field, $value);
            }
            $success = 'SMTP settings saved successfully!';
            $activeTab = 'smtp';
        } catch (Exception $e) {
            $error = 'Failed to save SMTP settings: ' . $e->getMessage();
            $activeTab = 'smtp';
        }
    } elseif ($action === 'send_test') {
        $type = isset($_POST['template_type']) ? trim($_POST['template_type']) : '';
        $testEmail = isset($_POST['test_email']) ? trim($_POST['test_email']) : '';
        
        if (empty($type) || empty($testEmail)) {
            $error = "Template selection and recipient email are required.";
        } elseif (!filter_var($testEmail, FILTER_VALIDATE_EMAIL)) {
            $error = "Invalid recipient email address.";
        } else {
            $testVars = [
                'name' => 'John Doe',
                'email' => $testEmail,
                'payment_plan' => 'Premium Plus',
                'business_name' => 'Vibe Cafe & Lounge',
                'funnel_link' => $config['app_url'] . '/?route=review/place_id_123',
                'otp_code' => '482910',
                'app_name' => $config['app_name'] ?? 'Reviqx AI'
            ];
            
            $res = MailManager::send($testEmail, $type, $testVars);
            if ($res['success']) {
                $success = "Test '" . ucfirst($type) . "' email sent successfully to $testEmail!";
            } else {
                $error = "Failed to send test email: " . $res['error'];
            }
            $activeTab = 'logs';
        }
    } elseif ($action === 'save_reminder_status') {
        $status = isset($_POST['status']) ? trim($_POST['status']) : '0';
        $db->saveAppSetting('reminder_system_enabled', $status === '1' ? '1' : '0');
        $success = 'Automated reminder system status updated!';
        $activeTab = 'reminders';
    } elseif ($action === 'retry_reminder') {
        $id = (int)$_POST['reminder_id'];
        $pdo = $db->getPdo();
        if ($pdo) {
            $stmt = $pdo->prepare("UPDATE automated_reminders SET status = 'pending', retry_count = 0, error_message = NULL, scheduled_at = NOW() WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $success = 'Reminder rescheduled for immediate processing!';
        }
        $activeTab = 'reminders';
    } elseif ($action === 'cancel_reminder') {
        $id = (int)$_POST['reminder_id'];
        $pdo = $db->getPdo();
        if ($pdo) {
            $stmt = $pdo->prepare("UPDATE automated_reminders SET status = 'cancelled', error_message = 'Cancelled by administrator' WHERE id = :id");
            $stmt->execute(['id' => $id]);
            $success = 'Reminder cancelled successfully.';
        }
        $activeTab = 'reminders';
    }
}

// Fetch Templates and Logs History
$templates = [];
$mailLogs = [];
try {
    $templates = array_values(array_filter($db->getMailTemplates(), static function ($template) {
        return !in_array($template['template_type'], ['agency_registration', 'account_approved', 'account_rejected'], true);
    }));
    $mailLogs = $db->getMailLogs(50);
} catch (Exception $e) {
    $error = "Failed to retrieve mail configuration data: " . $e->getMessage();
}

$selectedType = isset($_GET['type']) ? $_GET['type'] : (!empty($templates) ? $templates[0]['template_type'] : 'welcome');
$selectedTemplate = null;
foreach ($templates as $tmpl) {
    if ($tmpl['template_type'] === $selectedType) {
        $selectedTemplate = $tmpl;
        break;
    }
}

$css = '';
$js = '';
$html = '';
if ($selectedTemplate) {
    $rawHtml = $selectedTemplate['body_html'];
    $html = $rawHtml;
    
    if (preg_match('/<style\b[^>]*>(.*?)<\/style>/is', $rawHtml, $matches)) {
        $css = trim($matches[1]);
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', $html);
    }
    
    if (preg_match('/<script\b[^>]*>(.*?)<\/script>/is', $rawHtml, $matches)) {
        $js = trim($matches[1]);
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html);
    }
    $html = trim($html);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mails Management | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-600: #CA8A04; --amber-700: #B45309;
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-200: #FECACA; --red-500: #DC2626; --red-600: #B91C1C; --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-800: var(--rx-navy); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: none; --shadow-md: none; --shadow-lg: none;
            --radius-sm: 8px; --radius-md: 10px; --radius-lg: 12px; --radius-xl: 14px; --radius-full: 999px;
            --transition: all 0.16s cubic-bezier(0.4,0,0.2,1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white); color: var(--gray-900);
            font-size: 14px; line-height: 1.55; -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content { flex: 1; padding: 1.35rem 1.75rem; width: 100%; overflow-x: hidden; }

        @media (max-width: 768px) { .main-content { padding: 1rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50); border: 1px solid var(--rx-ice-blue); border-left: 3px solid var(--green-500);
            border-radius: var(--radius-lg); padding: 1rem 1.25rem; margin-bottom: 1rem;
            display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap;
            box-shadow: none;
        }

        .header-banner-left { display: flex; align-items: center; gap: 0.85rem; }

        .header-banner-icon {
            width: 42px; height: 42px; border-radius: 10px; background: var(--green-gradient);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            box-shadow: none;
        }

        .header-banner-icon svg { color: var(--rx-white); }

        .header-banner-info h1 { font-size: 1.2rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; line-height: 1.2; margin: 0; }

        .header-banner-info .header-subtitle { font-size: 0.79rem; color: var(--green-700); font-weight: 500; margin-top: 0.15rem; }

        /* ── Alerts ── */
        .alert {
            padding: 1rem 1.25rem; border-radius: var(--radius-md); margin-bottom: 1.25rem;
            font-size: 0.85rem; font-weight: 500; display: flex; align-items: flex-start; gap: 0.75rem; line-height: 1.5;
        }
        .alert-icon { flex-shrink: 0; margin-top: 1px; }
        .alert-content { flex: 1; }
        .alert-title { font-weight: 700; font-size: 0.875rem; margin-bottom: 0.15rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-success .alert-title { color: var(--green-700); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); }
        .alert-error .alert-title { color: var(--red-600); }

        /* ── Tabs Header (SaaS Pill Bar) ── */
        .tabs-header {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.3rem;
            background: var(--white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 10px;
            padding: 0.28rem;
            margin-bottom: 1rem;
            box-shadow: none;
            max-width: 100%;
        }

        .tab-link {
            padding: 0.45rem 0.9rem;
            color: var(--gray-600);
            font-weight: 600;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.15s ease;
            font-size: 0.81rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            white-space: nowrap;
        }

        .tab-link:hover {
            color: var(--green-700);
            background: var(--green-50);
        }
        .tab-link.active {
            background: var(--green-500);
            color: var(--rx-white);
            box-shadow: none;
            font-weight: 700;
        }

        /* ── Card ── */
        .card {
            background: var(--white); border: 1px solid var(--rx-ice-blue); border-radius: var(--radius-lg);
            padding: 1.1rem 1.25rem; box-shadow: none; margin-bottom: 1rem;
        }

        .card h2 { font-size: 0.98rem; font-weight: 700; color: var(--gray-900); letter-spacing: -0.01em; margin-bottom: 0.15rem; }

        .card .card-subtitle { font-size: 0.78rem; color: var(--gray-500); margin-bottom: 0.95rem; }

        /* ── Form Elements ── */
        .form-group { margin-bottom: 0.85rem; display: flex; flex-direction: column; gap: 0.3rem; }

        .form-label { font-size: 0.78rem; font-weight: 600; color: var(--gray-700); }

        .form-control {
            width: 100%; height: 38px !important; padding: 0 0.85rem !important; margin: 0 !important;
            border: 1px solid var(--rx-ice-blue) !important; border-radius: 8px !important;
            font-family: inherit; font-size: 0.84rem !important; color: var(--gray-900) !important; background: var(--rx-white) !important;
            box-shadow: none !important; outline: none !important; transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        textarea.form-control { height: auto !important; padding: 0.65rem 0.85rem !important; }
        .form-control:focus { border-color: var(--green-500) !important; box-shadow: 0 0 0 3px rgba(52,168,83,0.12) !important; }

        select.form-control {
            cursor: pointer; appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat; background-position: right 0.85rem center; padding-right: 2.25rem !important;
        }

        .form-hint { font-size: 0.72rem; color: var(--gray-400); margin-top: 0.2rem; line-height: 1.4; }

        .vars-pill {
            display: inline-block; background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); color: var(--rx-deep-blue);
            font-family: 'SF Mono', 'Fira Code', monospace; padding: 0.25rem 0.55rem; border-radius: var(--radius-full);
            font-size: 0.72rem; margin-right: 0.3rem; margin-top: 0.3rem; cursor: pointer; font-weight: 600;
            transition: var(--transition);
        }
        .vars-pill:hover { background: var(--rx-ice-blue); transform: translateY(-1px); }

        /* ── Template Grid ── */
        .template-tabs-container { display: grid; grid-template-columns: 260px 1fr; gap: 1rem; margin-top: 0.45rem; }

        @media (max-width: 768px) { .template-tabs-container { grid-template-columns: 1fr; } }

        .template-list { display: flex; flex-direction: column; gap: 0.4rem; }

        .template-item-btn {
            text-align: left; padding: 0.65rem 0.85rem; border-radius: 8px;
            background: var(--white); border: 1px solid var(--rx-ice-blue);
            font-family: inherit; cursor: pointer; transition: var(--transition);
            display: flex; flex-direction: column; gap: 0.15rem;
        }

        .template-item-btn:hover { border-color: var(--green-300); background: var(--green-50); }
        .template-item-btn.active {
            background: var(--green-50); border-color: var(--green-500); color: var(--green-700);
            font-weight: 700; box-shadow: none;
        }

        .template-title { font-size: 0.82rem; font-weight: 700; display: flex; align-items: center; gap: 0.4rem; }

        .template-title i { font-size: 0.65rem; color: var(--green-500); }

        .template-desc { font-size: 0.7rem; color: var(--gray-400); }

        /* ── Table Styling ── */
        .table-responsive {
            width: 100%; overflow-x: auto; border: 1px solid var(--gray-200);
            border-radius: var(--radius-md); background: var(--white);
        }

        .table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.85rem; }

        .table th {
            background: var(--gray-50); padding: 0.85rem 1rem; color: var(--gray-700); font-weight: 700;
            border-bottom: 1px solid var(--gray-200); text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.06em;
        }

        .table td { padding: 0.85rem 1rem; border-bottom: 1px solid var(--gray-100); color: var(--gray-700); vertical-align: middle; }

        .table tr:last-child td { border-bottom: none; }
        .table tbody tr:hover td { background: var(--gray-50); }

        /* ── Badges ── */
        .badge {
            font-size: 0.68rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: var(--radius-full);
            display: inline-flex; align-items: center; gap: 0.25rem; letter-spacing: 0.03em;
        }
        .badge-success { background: var(--green-100); color: var(--green-700); border: 1px solid var(--green-200); }
        .badge-danger { background: var(--red-100); color: var(--red-700); border: 1px solid var(--red-200); }
        .badge-info { background: var(--blue-50); color: var(--blue-600); border: 1px solid var(--blue-100); }
        .badge-warning { background: var(--amber-100); color: var(--amber-700); border: 1px solid var(--amber-200); }
        .badge-secondary { background: var(--gray-100); color: var(--gray-600); border: 1px solid var(--gray-200); }

        .error-text {
            font-family: 'SF Mono', 'Fira Code', monospace; color: var(--red-700);
            background: var(--red-50); padding: 0.2rem 0.5rem; border-radius: 4px;
            font-size: 0.72rem; max-width: 250px; overflow: hidden; text-overflow: ellipsis;
            white-space: nowrap; display: inline-block; border: 1px solid var(--red-100);
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 0.4rem;
            padding: 0.52rem 1.05rem; font-size: 0.82rem; font-weight: 600; border-radius: 8px;
            cursor: pointer; text-decoration: none; text-align: center; transition: var(--transition);
            border: none; font-family: inherit; white-space: nowrap; box-shadow: none;
        }

        .btn-sm { padding: 0.34rem 0.75rem; font-size: 0.74rem; border-radius: 7px; }

        .btn-primary { background: var(--green-500); color: var(--rx-white); box-shadow: none; }
        .btn-primary:hover { background: var(--green-600); box-shadow: none; }

        .btn-secondary { background: var(--gray-100); color: var(--gray-700); border: 1px solid var(--rx-ice-blue); }
        .btn-secondary:hover { background: var(--gray-200); color: var(--gray-900); }
        .btn-secondary.active { background: var(--green-500); color: var(--rx-white); border-color: var(--green-500); font-weight: 700; }

        .btn-outline { background: var(--rx-white); color: var(--gray-700); border: 1px solid var(--rx-ice-blue); }
        .btn-outline:hover { border-color: var(--green-500); color: var(--green-600); background: var(--green-50); }

        .btn-danger { background: var(--red-50); color: var(--red-600); border: 1px solid var(--red-200); }
        .btn-danger:hover { background: var(--red-100); }

        .btn-block { width: 100%; }

        /* Table wrapper & Table styles */
        .table-wrapper { width: 100%; overflow-x: auto; border: 1px solid var(--gray-200); border-radius: var(--radius-md); background: var(--white); margin-top: 1rem; }
        .table-wrapper table { width: 100%; border-collapse: collapse; text-align: left; font-size: 0.84rem; }
        .table-wrapper th { background: var(--gray-50); padding: 0.8rem 1rem; color: var(--gray-700); font-weight: 700; border-bottom: 1px solid var(--gray-200); text-transform: uppercase; font-size: 0.7rem; letter-spacing: 0.05em; }
        .table-wrapper td { padding: 0.8rem 1rem; border-bottom: 1px solid var(--gray-100); color: var(--gray-800); vertical-align: middle; }
        .table-wrapper tbody tr:last-child td { border-bottom: none; }
        .table-wrapper tbody tr:hover td { background: var(--gray-50); }

        /* ── Editor Area ── */
        .editor-textarea {
            flex: 1; border: none; outline: none; resize: vertical; padding: 1rem;
            font-family: 'SF Mono', 'Fira Code', monospace; font-size: 0.82rem; line-height: 1.6;
            color: var(--gray-700); background: var(--rx-white); min-height: 360px; width: 100%;
        }

        .editor-pane-header {
            padding: 0.65rem 1rem; background: var(--gray-50); border-bottom: 1px solid var(--gray-100);
            display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;
        }

        .editor-pane-header span { font-size: 0.72rem; font-weight: 700; }

        /* ── Modern Email Editor & Preview ── */
        .email-client-card {
            background: var(--rx-white);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: none;
        }

        #preview-frame {
            border: 1px solid var(--rx-ice-blue);
            border-radius: 8px;
            width: 100%;
            min-height: 540px;
            background: var(--rx-cloud-white);
        }

        /* ── Template Sidebar Filter & Search ── */
        .tmpl-search-wrap {
            position: relative;
            margin-bottom: 0.65rem;
        }
        .tmpl-search-wrap i {
            position: absolute;
            left: 11px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--rx-deep-blue);
            font-size: 0.78rem;
            z-index: 2;
        }
        .tmpl-search-input {
            width: 100%;
            height: 36px !important;
            padding: 0 0.75rem 0 2rem !important;
            margin: 0 !important;
            border: 1px solid var(--rx-ice-blue) !important;
            border-radius: 8px !important;
            font-size: 0.8rem !important;
            background: var(--rx-white) !important;
            box-shadow: none !important;
            outline: none !important;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .tmpl-search-input:focus {
            border-color: var(--rx-deep-blue) !important;
            box-shadow: 0 0 0 3px rgba(52,168,83,0.12) !important;
        }
        .tmpl-cat-filter {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
            margin-bottom: 0.75rem;
        }
        .tmpl-cat-pill {
            border: 1px solid var(--gray-200);
            background: var(--rx-white);
            color: var(--rx-text-secondary);
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.15s ease;
        }
        .tmpl-cat-pill:hover {
            color: var(--rx-navy);
            border-color: var(--rx-ice-blue);
        }
        .tmpl-cat-pill.active {
            background: var(--rx-navy);
            color: var(--rx-white);
            border-color: var(--rx-navy);
        }

        /* ── Animations ── */
        @keyframes fadeUp { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .animate-fade { animation: fadeUp 0.35s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <i class="fas fa-envelope" style="color:var(--rx-white); font-size:18px;"></i>
                    </div>
                    <div class="header-banner-info">
                        <h1>Mails Panel</h1>
                        <p class="header-subtitle">Manage system transactional emails, customize template HTML, and view delivery history.</p>
                    </div>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon"><i class="fas fa-check-circle" style="color:var(--green-500); font-size:16px;"></i></div>
                    <div class="alert-content"><p class="alert-title">Success</p><p><?php echo $success; ?></p></div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon"><i class="fas fa-exclamation-circle" style="color:var(--red-500); font-size:16px;"></i></div>
                    <div class="alert-content"><p class="alert-title">Error</p><p><?php echo $error; ?></p></div>
                </div>
            <?php endif; ?>

            <!-- ═══════ TABS ═══════ -->
            <div class="tabs-header animate-fade">
                <a href="index.php?route=admin/mails&tab=templates" class="tab-link <?php echo $activeTab === 'templates' ? 'active' : ''; ?>">
                    <i class="fas fa-code"></i> Email Templates
                </a>
                <a href="index.php?route=admin/mails&tab=smtp" class="tab-link <?php echo $activeTab === 'smtp' ? 'active' : ''; ?>">
                    <i class="fas fa-cog"></i> SMTP Settings
                </a>
                <a href="index.php?route=admin/mails&tab=logs" class="tab-link <?php echo $activeTab === 'logs' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Sent Mail History
                </a>
                <a href="index.php?route=admin/mails&tab=reminders" class="tab-link <?php echo $activeTab === 'reminders' ? 'active' : ''; ?>">
                    <i class="fas fa-bell"></i> Reminder Control
                </a>
                <a href="index.php?route=admin/mail-debug" class="tab-link">
                    <i class="fas fa-bug"></i> Mail Debug
                </a>
            </div>

            <?php if ($activeTab === 'templates'): ?>
                <!-- ═══════ TEMPLATES TAB ═══════ -->
                <div class="template-tabs-container animate-fade">
                    
                    <!-- Left: Template Selectors -->
                    <div>
                        <!-- Global Reset to Default -->
                        <div style="margin-bottom: 0.75rem;">
                            <button type="button" class="btn btn-outline btn-block btn-sm" onclick="confirmResetAllTemplates()" style="color:#dc2626;border-color:#fecaca;background:var(--rx-white);padding:0.5rem 0.75rem;font-weight:600;font-size:0.75rem;">
                                <i class="fas fa-undo-alt"></i> Reset All Templates to Default
                            </button>
                            <form id="reset-all-templates-form" method="POST" action="index.php?route=admin/mails&tab=templates" style="display:none;">
                                <input type="hidden" name="action" value="reset_all_templates">
                            </form>
                        </div>

                        <!-- Search Box -->
                        <div class="tmpl-search-wrap">
                            <i class="fas fa-search"></i>
                            <input type="text" id="tmpl-search-input" class="tmpl-search-input" placeholder="Search templates or variables..." oninput="filterTemplates()">
                        </div>

                        <!-- Category Filters -->
                        <div class="tmpl-cat-filter">
                            <button type="button" class="tmpl-cat-pill active" onclick="setCategoryFilter('all', this)">All (<?php echo count($templates); ?>)</button>
                            <button type="button" class="tmpl-cat-pill" onclick="setCategoryFilter('auth', this)">Auth</button>
                            <button type="button" class="tmpl-cat-pill" onclick="setCategoryFilter('onboarding', this)">Onboarding</button>
                            <button type="button" class="tmpl-cat-pill" onclick="setCategoryFilter('billing', this)">Billing</button>
                            <button type="button" class="tmpl-cat-pill" onclick="setCategoryFilter('account', this)">Account</button>
                        </div>

                        <div class="template-list" id="template-list-container">
                            <?php 
                            $selectedType = isset($_GET['type']) ? $_GET['type'] : (isset($templates[0]) ? $templates[0]['template_type'] : 'welcome');
                            $selectedTemplate = null;
                            $iconMap = [
                                'welcome' => 'fa-star', 'registration' => 'fa-user-plus', 
                                'password_reset' => 'fa-lock', 'password_reset_otp' => 'fa-key', 'plan' => 'fa-crown', 'reminder' => 'fa-bell',
                                'account_approved' => 'fa-check-circle', 'account_rejected' => 'fa-times-circle',
                                'account_deactivated' => 'fa-user-slash', 'account_deleted' => 'fa-trash', 'plan_updated' => 'fa-sync',
                                'payment_request' => 'fa-credit-card', 'onboarding_reminder' => 'fa-rocket',
                                'billing_7_days' => 'fa-calendar-alt', 'billing_24_hours_before' => 'fa-hourglass-half', 'billing_24_hours_after' => 'fa-exclamation-triangle',
                                'contact_notification' => 'fa-headset'
                            ];
                            $categoriesMap = [
                                'password_reset_otp' => ['group' => 'auth', 'label' => 'Auth'],
                                'password_reset' => ['group' => 'auth', 'label' => 'Auth'],
                                'welcome' => ['group' => 'onboarding', 'label' => 'Onboard'],
                                'registration' => ['group' => 'onboarding', 'label' => 'Onboard'],
                                'onboarding_reminder' => ['group' => 'onboarding', 'label' => 'Onboard'],
                                'account_deactivated' => ['group' => 'account', 'label' => 'Account'],
                                'account_deleted' => ['group' => 'account', 'label' => 'Account'],
                                'plan' => ['group' => 'billing', 'label' => 'Billing'],
                                'plan_updated' => ['group' => 'billing', 'label' => 'Billing'],
                                'payment_request' => ['group' => 'billing', 'label' => 'Billing'],
                                'billing_7_days' => ['group' => 'billing', 'label' => 'Billing'],
                                'billing_24_hours_before' => ['group' => 'billing', 'label' => 'Billing'],
                                'billing_24_hours_after' => ['group' => 'billing', 'label' => 'Billing'],
                                'reminder' => ['group' => 'customer', 'label' => 'Review'],
                                'contact_notification' => ['group' => 'system', 'label' => 'System']
                            ];
                                foreach ($templates as $tmpl) {
                                    
                                $isActive = ($tmpl['template_type'] === $selectedType);
                                if ($isActive) $selectedTemplate = $tmpl;
                                $icon = $iconMap[$tmpl['template_type']] ?? 'fa-envelope';
                                $catInfo = $categoriesMap[$tmpl['template_type']] ?? ['group' => 'other', 'label' => 'General'];
                            ?>
                                <button type="button" class="template-item-btn <?php echo $isActive ? 'active' : ''; ?>" 
                                    data-type="<?php echo htmlspecialchars($tmpl['template_type']); ?>"
                                    data-category="<?php echo htmlspecialchars($catInfo['group']); ?>"
                                    data-search="<?php echo htmlspecialchars(strtolower($tmpl['template_type'] . ' ' . ($tmpl['description'] ?? '') . ' ' . ($tmpl['variables'] ?? ''))); ?>"
                                    onclick="window.location.href='index.php?route=admin/mails&tab=templates&type=<?php echo urlencode($tmpl['template_type']); ?>'">
                                    <div style="display:flex;align-items:center;justify-content:space-between;width:100%;">
                                        <div class="template-title">
                                            <i class="fas <?php echo $icon; ?>"></i>
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $tmpl['template_type']))); ?>
                                        </div>
                                        <span class="badge badge-secondary" style="font-size:0.62rem;"><?php echo htmlspecialchars($catInfo['label']); ?></span>
                                    </div>
                                    <div class="template-desc"><?php echo htmlspecialchars(substr($tmpl['description'] ?? '', 0, 56)); ?></div>
                                </button>
                            <?php } ?>
                        </div>

                        <!-- Test Email Box -->
                        <div class="card" style="margin-top:0.85rem; padding:1rem;">
                            <h2 style="font-size:0.84rem; margin-bottom:0.65rem;"><i class="fas fa-paper-plane" style="color:var(--green-500); margin-right:0.35rem;"></i>Send Test Email</h2>
                            <form method="POST" action="index.php?route=admin/mails&tab=templates&type=<?php echo urlencode($selectedType); ?>">
                                <input type="hidden" name="action" value="send_test">
                                <input type="hidden" name="template_type" value="<?php echo htmlspecialchars($selectedType); ?>">
                                <div class="form-group" style="margin-bottom:0.65rem;">
                                    <label class="form-label">Recipient Email</label>
                                    <input type="email" class="form-control" name="test_email" placeholder="test@example.com" required>
                                </div>
                                <button type="submit" class="btn btn-primary btn-block">
                                    <i class="fas fa-paper-plane"></i> Send Test Email
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Right: Template Editor & Simulated Email Client -->
                    <div>
                        <?php if ($selectedTemplate): ?>
                            <div class="email-client-card">
                                <div style="padding:0.95rem 1.15rem;border-bottom:1px solid var(--rx-cloud-white);display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;background:var(--rx-white);">
                                    <div>
                                        <h2 style="margin-bottom:0.12rem;display:flex;align-items:center;gap:0.45rem;font-size:0.98rem;color:var(--rx-navy);">
                                            <i class="fas <?php echo $iconMap[$selectedTemplate['template_type']] ?? 'fa-envelope'; ?>" style="color:var(--green-500);"></i>
                                            <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $selectedTemplate['template_type']))); ?> Email Template
                                        </h2>
                                        <p class="card-subtitle" style="margin-bottom:0;color:var(--rx-text-secondary);font-size:0.76rem;"><?php echo htmlspecialchars($selectedTemplate['description'] ?? ''); ?></p>
                                    </div>
                                    <div style="display:flex;align-items:center;gap:0.5rem;">
                                        <button type="button" class="btn btn-outline btn-sm" onclick="confirmResetCurrentTemplate()" style="color:#dc2626;border-color:#fecaca;">
                                            <i class="fas fa-undo"></i> Reset to Default
                                        </button>
                                    </div>
                                </div>

                                <form id="template-editor-form" method="POST" action="index.php?route=admin/mails&tab=templates&type=<?php echo urlencode($selectedTemplate['template_type']); ?>">
                                    <input type="hidden" name="action" value="save_template">
                                    <input type="hidden" name="template_type" value="<?php echo htmlspecialchars($selectedTemplate['template_type']); ?>">

                                    <div style="padding:0.9rem 1.15rem 0.5rem;background:var(--rx-white);">
                                        <div class="form-group" style="margin-bottom:0.5rem;">
                                            <label class="form-label" for="subject" style="display:flex;align-items:center;justify-content:space-between;">
                                                <span><i class="fas fa-heading" style="margin-right:0.25rem;color:var(--gray-400);"></i> Email Subject Line</span>
                                                <span style="font-size:0.72rem;color:var(--gray-400);font-weight:normal;">Real-time sync to preview</span>
                                            </label>
                                            <input class="form-control" type="text" id="subject" name="subject"
                                                   value="<?php echo htmlspecialchars($selectedTemplate['subject']); ?>" required oninput="updateSubjectPreview()">
                                        </div>
                                    </div>

                                    <!-- Split-pane editor + preview -->
                                    <div id="split-pane" style="display:grid;grid-template-columns:1fr 1.15fr;gap:0;border-top:1px solid var(--gray-200);">
                                        <!-- LEFT: Editor -->
                                        <div id="editor-pane" style="border-right:1px solid var(--gray-200);display:flex;flex-direction:column;background:var(--rx-white);">
                                            <div class="editor-pane-header">
                                                <span style="color:var(--green-700);"><i class="fas fa-code"></i> HTML / Inline CSS Code</span>
                                                <span style="color:var(--gray-400);text-transform:uppercase;letter-spacing:0.06em;font-size:0.68rem;">Live Auto-Refresh</span>
                                            </div>
                                            <textarea id="body_html" name="body_html" oninput="updatePreview()"
                                                placeholder="Enter complete email template HTML/CSS code here..."
                                                style="flex:1;border:none;outline:none;resize:vertical;padding:1.1rem;font-family:'SF Mono','Fira Code','Courier New',monospace;font-size:0.82rem;line-height:1.65;color:var(--rx-navy);background:var(--rx-white);min-height:560px;"
                                                required><?php echo htmlspecialchars($selectedTemplate['body_html']); ?></textarea>
                                        </div>

                                        <!-- RIGHT: Simple Live Preview -->
                                        <div id="preview-pane" style="display:flex;flex-direction:column;background:var(--rx-cloud-white);">
                                            <div class="editor-pane-header">
                                                <span style="color:var(--green-700);"><i class="fas fa-eye"></i> Live Preview</span>
                                                <span style="color:var(--gray-400);text-transform:uppercase;letter-spacing:0.06em;font-size:0.68rem;">Auto-Sync</span>
                                            </div>
                                            <div style="flex:1;padding:1rem;background:var(--rx-cloud-white);display:flex;flex-direction:column;">
                                                <iframe id="preview-frame" style="width:100%;flex:1;min-height:560px;border:1px solid var(--gray-200);border-radius:var(--radius-sm);background:var(--rx-cloud-white);" srcdoc=""></iframe>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Variable Chips (Click to Insert & Copy) -->
                                    <div style="padding:0.85rem 1.15rem;border-top:1px solid var(--rx-ice-blue);background:var(--rx-cloud-white);">
                                        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:0.6rem;">
                                            <div style="font-size:0.72rem;font-weight:700;color:var(--gray-600);text-transform:uppercase;letter-spacing:0.06em;">
                                                <i class="fas fa-puzzle-piece" style="margin-right:0.25rem;color:var(--green-500);"></i> Available Dynamic Variables — Click to insert at cursor
                                            </div>
                                            <div id="var-copy-toast" style="font-size:0.72rem;font-weight:700;color:var(--rx-deep-blue);display:none;"></div>
                                        </div>
                                        <div style="display:flex;flex-wrap:wrap;gap:0.35rem;">
                                            <?php
                                             $vars = explode(',', $selectedTemplate['variables'] ?? '');
                                             foreach ($vars as $var):
                                                 $v = trim($var);
                                                 if (!$v) continue;
                                            ?>
                                            <span class="vars-pill" onclick="insertVariable('{{<?php echo htmlspecialchars($v); ?>}}', this)" title="Click to insert at cursor & copy">
                                                + {{<?php echo htmlspecialchars($v); ?>}}
                                            </span>
                                            <?php endforeach; ?>
                                        </div>
                                        <p style="font-size:0.72rem;color:var(--gray-400);margin-top:0.6rem;margin-bottom:0;">Dynamic variables are automatically injected with real live data when transactional emails are dispatched.</p>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div style="padding:0.85rem 1.15rem;border-top:1px solid var(--rx-ice-blue);background:var(--rx-white);display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.75rem;">
                                        <button class="btn btn-primary" type="submit">
                                            <i class="fas fa-save"></i> Save Template Changes
                                        </button>
                                        <span style="font-size:0.75rem;color:var(--gray-400);">
                                            <i class="fas fa-info-circle"></i> Changes reflect immediately in live preview and database.
                                        </span>
                                    </div>
                                </form>

                                <form id="reset-template-form" method="POST" action="index.php?route=admin/mails&tab=templates&type=<?php echo urlencode($selectedTemplate['template_type']); ?>" 
                                    style="display:none;">
                                    <input type="hidden" name="action" value="reset_template">
                                    <input type="hidden" name="template_type" value="<?php echo htmlspecialchars($selectedTemplate['template_type']); ?>">
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="card" style="text-align:center; padding:3rem; color:var(--gray-400)">
                                <i class="fas fa-arrow-left" style="font-size:2rem; margin-bottom:1rem; display:block;"></i>
                                Select a template from the left to start editing.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            <?php elseif ($activeTab === 'smtp'): ?>
                <!-- ═══════ SMTP SETTINGS TAB ═══════ -->
                <?php
                $smtpKeys = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'smtp_from_name', 'smtp_from_email'];
                $smtpVals = [];
                foreach ($smtpKeys as $k) { $smtpVals[$k] = $db->getAppSetting($k, ''); }
                ?>
                <div class="card animate-fade">
                    <h2><i class="fas fa-cog" style="color:var(--green-500); margin-right:0.35rem;"></i>SMTP Configuration</h2>
                    <p class="card-subtitle">Configure your outgoing mail server. These settings are used for all system emails.</p>

                    <form method="POST" action="index.php?route=admin/mails&tab=smtp">
                        <input type="hidden" name="action" value="save_smtp">

                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:1.25rem;">
                            <div class="form-group">
                                <label class="form-label" for="smtp_host">SMTP Host</label>
                                <input class="form-control" type="text" id="smtp_host" name="smtp_host" value="<?php echo htmlspecialchars($smtpVals['smtp_host']); ?>" placeholder="smtp.gmail.com">
                                <p class="form-hint">Your SMTP server hostname (e.g., smtp.gmail.com, smtp.sendgrid.net)</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="smtp_port">SMTP Port</label>
                                <input class="form-control" type="number" id="smtp_port" name="smtp_port" value="<?php echo htmlspecialchars($smtpVals['smtp_port'] ?: '587'); ?>" placeholder="587">
                                <p class="form-hint">Common ports: 587 (TLS), 465 (SSL), 25 (plain)</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="smtp_user">SMTP Username</label>
                                <input class="form-control" type="text" id="smtp_user" name="smtp_user" value="<?php echo htmlspecialchars($smtpVals['smtp_user']); ?>" placeholder="your@email.com">
                                <p class="form-hint">Usually your email address or API key</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="smtp_pass">SMTP Password</label>
                                <input class="form-control" type="password" id="smtp_pass" name="smtp_pass" value="<?php echo htmlspecialchars($smtpVals['smtp_pass']); ?>" placeholder="••••••••">
                                <p class="form-hint">Use App Password for Gmail</p>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="smtp_encryption">Encryption</label>
                                <select class="form-control" id="smtp_encryption" name="smtp_encryption">
                                    <option value="tls" <?php echo ($smtpVals['smtp_encryption'] === 'tls' || empty($smtpVals['smtp_encryption'])) ? 'selected' : ''; ?>>TLS / STARTTLS (Recommended)</option>
                                    <option value="ssl" <?php echo $smtpVals['smtp_encryption'] === 'ssl' ? 'selected' : ''; ?>>SSL</option>
                                    <option value="none" <?php echo $smtpVals['smtp_encryption'] === 'none' ? 'selected' : ''; ?>>None (Plain)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="smtp_from_name">From Name</label>
                                <input class="form-control" type="text" id="smtp_from_name" name="smtp_from_name" value="<?php echo htmlspecialchars($smtpVals['smtp_from_name'] ?: 'Reviqx AI'); ?>" placeholder="Reviqx AI">
                            </div>
                        </div>
                        
                        <div class="form-group" style="margin-top:1.25rem;">
                            <label class="form-label" for="smtp_from_email">From Email</label>
                            <input class="form-control" type="email" id="smtp_from_email" name="smtp_from_email" value="<?php echo htmlspecialchars($smtpVals['smtp_from_email']); ?>" placeholder="noreply@yourdomain.com">
                        </div>

                        <button class="btn btn-primary" type="submit" style="margin-top:0.5rem;">
                            <i class="fas fa-save"></i> Save SMTP Settings
                        </button>
                    </form>
                </div>

            <?php elseif ($activeTab === 'logs'): ?>
                <div class="card animate-fade">
                    <h2><i class="fas fa-history" style="color:var(--green-500); margin-right:0.35rem;"></i>Sent Email History</h2>
                    <p class="card-subtitle">Detailed logs of the last 50 emails triggered by the system.</p>
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Timestamp</th>
                                    <th>Template</th>
                                    <th>Recipient</th>
                                    <th>Subject</th>
                                    <th>Status</th>
                                    <th>Error Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($mailLogs)): ?>
                                    <tr><td colspan="6" style="text-align:center; padding:2rem; color:var(--gray-400);">
                                        <i class="fas fa-inbox" style="font-size:1.5rem; display:block; margin-bottom:0.5rem;"></i>
                                        No system email transmissions logged yet.
                                    </td></tr>
                                <?php else: ?>
                                    <?php foreach ($mailLogs as $log): ?>
                                        <tr>
                                            <td style="white-space:nowrap;"><?php echo date('Y-m-d H:i', strtotime($log['sent_at'])); ?></td>
                                            <td><span class="badge badge-info"><?php echo htmlspecialchars(ucfirst($log['template_type'])); ?></span></td>
                                            <td><?php echo htmlspecialchars($log['recipient']); ?></td>
                                            <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;"><?php echo htmlspecialchars($log['subject']); ?></td>
                                            <td>
                                                <?php if ($log['status'] === 'sent'): ?>
                                                    <span class="badge badge-success"><i class="fas fa-check"></i> Sent</span>
                                                <?php else: ?>
                                                    <span class="badge badge-danger"><i class="fas fa-times"></i> Failed</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!empty($log['error_message'])): ?>
                                                    <span class="error-text" title="<?php echo htmlspecialchars($log['error_message']); ?>"><?php echo htmlspecialchars(substr($log['error_message'], 0, 50)); ?></span>
                                                <?php else: ?>
                                                    <span style="color:var(--gray-400);">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($activeTab === 'reminders'): ?>
                <!-- ═══════ REMINDERS TAB ═══════ -->
                <div class="card animate-fade" style="margin-bottom: 1rem;">
                    <h3 style="font-weight: 800; margin-bottom: 0.35rem; color: var(--gray-800); font-size: 0.95rem;">Automated Reminders System Control</h3>
                    <p style="font-size: 0.8rem; color: var(--gray-500); margin-bottom: 0.9rem;">
                        Enable or disable the automated review onboarding and billing expiry email reminders.
                    </p>
                    
                    <div style="background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: var(--radius-sm); padding: 0.95rem 1.1rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.85rem;">
                        <div>
                            <div style="font-size: 0.7rem; font-weight: 700; color: var(--gray-500); text-transform: uppercase; letter-spacing: 0.05em;">Current System Status</div>
                            <div style="display: flex; align-items: center; margin-top: 0.25rem;">
                                <?php 
                                $remEnabled = $db->getAppSetting('reminder_system_enabled', '0') === '1'; 
                                if ($remEnabled): 
                                ?>
                                    <span class="status-dot active" style="display:inline-block; width:8px; height:8px; border-radius:50%; background:var(--green-500); margin-right:6px;"></span>
                                    <strong style="font-size: 1.05rem; color: var(--green-700);">Active / Enabled</strong>
                                <?php else: ?>
                                    <span class="status-dot danger" style="display:inline-block; width:8px; height:8px; border-radius:50%; background:var(--red-500); margin-right:6px;"></span>
                                    <strong style="font-size: 1.05rem; color: var(--red-600);">Inactive / Disabled</strong>
                                <?php endif; ?>
                            </div>
                            <span style="font-size: 0.74rem; color: var(--gray-400); margin-top: 0.2rem; display: block;">
                                System queues reminders automatically. Processing crons check scheduled logs hourly.
                            </span>
                        </div>
                        
                        <form method="POST" action="index.php?route=admin/mails&tab=reminders" style="display: flex; gap: 0.5rem;">
                            <input type="hidden" name="action" value="save_reminder_status">
                            <input type="hidden" name="status" value="<?php echo $remEnabled ? '0' : '1'; ?>">
                            <button type="submit" class="btn <?php echo $remEnabled ? 'btn-secondary' : 'btn-primary'; ?>" style="border:none;">
                                <?php echo $remEnabled ? 'Disable Reminder System' : 'Enable Reminder System'; ?>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Scheduled Reminders Queue -->
                <div class="card animate-fade">
                    <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 0.9rem;">
                        <div>
                            <h3 style="font-weight: 800; color: var(--gray-800); font-size: 0.95rem;">Reminder Delivery Queue & Historical Log</h3>
                            <p style="font-size: 0.82rem; color: var(--gray-500); margin-top: 0.15rem;">Review pending queues, sent confirmations, failure logs, and manual action triggers.</p>
                        </div>
                        
                        <!-- Filtering controls -->
                        <div style="display: flex; border: 1px solid var(--gray-200); border-radius: var(--radius-sm); overflow: hidden; background: var(--gray-100); padding: 3px; gap: 3px;">
                            <?php $remFilter = $_GET['rem_status'] ?? 'all'; ?>
                            <a href="index.php?route=admin/mails&tab=reminders&rem_status=all" class="btn btn-sm btn-secondary <?php echo $remFilter === 'all' ? 'active' : ''; ?>" style="border-radius: 6px; text-decoration:none;">All</a>
                            <a href="index.php?route=admin/mails&tab=reminders&rem_status=pending" class="btn btn-sm btn-secondary <?php echo $remFilter === 'pending' ? 'active' : ''; ?>" style="border-radius: 6px; text-decoration:none;">Pending</a>
                            <a href="index.php?route=admin/mails&tab=reminders&rem_status=sent" class="btn btn-sm btn-secondary <?php echo $remFilter === 'sent' ? 'active' : ''; ?>" style="border-radius: 6px; text-decoration:none;">Sent</a>
                            <a href="index.php?route=admin/mails&tab=reminders&rem_status=failed" class="btn btn-sm btn-secondary <?php echo $remFilter === 'failed' ? 'active' : ''; ?>" style="border-radius: 6px; text-decoration:none;">Failed</a>
                        </div>
                    </div>

                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th style="width: 26%;">Recipient Details</th>
                                    <th style="width: 16%;">Type</th>
                                    <th style="width: 16%;">Scheduled (IST)</th>
                                    <th style="width: 16%;">Sent (IST)</th>
                                    <th style="width: 10%;">Status</th>
                                    <th style="width: 16%;">Diagnostic / Errors</th>
                                    <th style="width: 10%; text-align: right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $remQuery = "
                                    SELECT ar.*, u.name, u.email, u.phone
                                    FROM automated_reminders ar
                                    JOIN users u ON ar.user_id = u.id
                                ";
                                if ($remFilter !== 'all') {
                                    $remQuery .= " WHERE ar.status = :status";
                                }
                                $remQuery .= " ORDER BY ar.scheduled_at DESC LIMIT 100";
                                
                                $remStmt = $pdo->prepare($remQuery);
                                if ($remFilter !== 'all') {
                                    $remStmt->execute(['status' => $remFilter]);
                                } else {
                                    $remStmt->execute();
                                }
                                $allReminders = $remStmt->fetchAll();
                                
                                if (!function_exists('formatTimeIST')) {
                                    function formatTimeIST($dtStr) {
                                        if (empty($dtStr)) return '—';
                                        try {
                                            $dt = new DateTime($dtStr);
                                            $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
                                            return $dt->format('d M Y, h:i A');
                                        } catch (Exception $ex) {
                                            return $dtStr;
                                        }
                                    }
                                }

                                if (empty($allReminders)):
                                ?>
                                    <tr>
                                        <td colspan="7" style="text-align: center; color: var(--gray-400); padding: 2.5rem;">
                                            No automated reminders logged in the system.
                                        </td>
                                    </tr>
                                <?php
                                else:
                                    foreach ($allReminders as $rem):
                                        $typeLabel = str_replace('_', ' ', $rem['reminder_type']);
                                        $statusClass = '';
                                        if ($rem['status'] === 'sent') $statusClass = 'badge-success';
                                        elseif ($rem['status'] === 'failed') $statusClass = 'badge-danger';
                                        elseif ($rem['status'] === 'pending') $statusClass = 'badge-info';
                                        else $statusClass = 'badge-secondary';
                                ?>
                                    <tr>
                                        <td>
                                            <div style="display:flex; align-items:center; gap:0.5rem;">
                                                <div style="width:30px; height:30px; border-radius:50%; background:var(--green-gradient); display:flex; align-items:center; justify-content:center; font-size:0.65rem; font-weight:700; color:var(--rx-white); flex-shrink:0;">
                                                    <?php echo strtoupper(substr($rem['name'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <strong style="font-weight:700; color:var(--gray-900); font-size:0.84rem; display:block;"><?php echo htmlspecialchars($rem['name']); ?></strong>
                                                    <div style="font-size:0.73rem; color:var(--gray-500); font-family:monospace;"><?php echo htmlspecialchars($rem['email']); ?></div>
                                                    <?php if (!empty($rem['phone'])): ?>
                                                        <div style="font-size:0.68rem; color:var(--gray-400);"><?php echo htmlspecialchars($rem['phone']); ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-info" style="text-transform: capitalize; font-weight: 700; font-size: 0.72rem;">
                                                <?php echo htmlspecialchars($typeLabel); ?>
                                            </span>
                                        </td>
                                        <td style="font-size:0.8rem; color:var(--gray-700); font-family:monospace;"><?php echo formatTimeIST($rem['scheduled_at']); ?></td>
                                        <td style="font-size:0.8rem; color:var(--gray-700); font-family:monospace;"><?php echo formatTimeIST($rem['sent_at']); ?></td>
                                        <td>
                                            <span class="badge <?php echo $statusClass; ?>"><?php echo strtoupper($rem['status']); ?></span>
                                            <div style="font-size: 0.68rem; color: var(--gray-400); margin-top: 0.2rem;">Retries: <?php echo (int)$rem['retry_count']; ?>/3</div>
                                        </td>
                                        <td>
                                            <?php if (!empty($rem['error_message']) && $rem['error_message'] !== 'None'): ?>
                                                <span class="error-text" title="<?php echo htmlspecialchars($rem['error_message']); ?>">
                                                    <?php echo htmlspecialchars($rem['error_message']); ?>
                                                </span>
                                            <?php else: ?>
                                                <span style="color:var(--gray-400); font-size:0.78rem;">None</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align: right;">
                                            <div style="display: flex; gap: 0.35rem; justify-content: flex-end;">
                                                <?php if ($rem['status'] === 'failed' || $rem['status'] === 'sent' || $rem['status'] === 'cancelled'): ?>
                                                    <form method="POST" action="index.php?route=admin/mails&tab=reminders" style="display:inline;">
                                                        <input type="hidden" name="action" value="retry_reminder">
                                                        <input type="hidden" name="reminder_id" value="<?php echo $rem['id']; ?>">
                                                        <button type="submit" class="btn btn-outline btn-sm" style="color:var(--green-600); border-color:var(--green-300);">Resend</button>
                                                    </form>
                                                <?php endif; ?>
                                                <?php if ($rem['status'] === 'pending' || $rem['status'] === 'failed'): ?>
                                                    <form method="POST" action="index.php?route=admin/mails&tab=reminders" style="display:inline;">
                                                        <input type="hidden" name="action" value="cancel_reminder">
                                                        <input type="hidden" name="reminder_id" value="<?php echo $rem['id']; ?>">
                                                        <button type="submit" class="btn btn-outline btn-sm" style="color:var(--red-600); border-color:var(--red-300);" onclick="return confirm('Cancel this scheduled reminder?');">Cancel</button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</body>
<script>
// ── Live Preview Engine & Sample Variables ──
var sampleValues = {
    name: 'John Doe',
    email: 'john@example.com',
    payment_plan: 'Premium Growth Plan',
    plan_status: 'Active',
    plan_expires_at: '31 Dec 2026',
    company_name: 'Apex Reputation Agency',
    business_name: 'Metro City Dental Spa',
    funnel_link: 'https://example.com/?route=review/metro-dental-5star',
    reset_link: 'https://example.com/?route=auth/reset-password&token=demo_token_xyz890',
    app_name: 'Reviqx AI',
    app_url: window.location.origin,
    otp_code: '482910',
    requested_plan: 'Pro Yearly Plan',
    expiry_date: '20 Sep 2026, 05:30 PM IST',
    inquiry_name: 'Sarah Connor',
    inquiry_email: 'sarah@skynet-analytics.io',
    inquiry_subject: 'Enterprise Multi-location Custom Inquiry',
    inquiry_message: 'Hi team, we manage 45 franchise locations across the state and would love a live demo of the Google review automation portal.'
};

function substituteSampleVars(html) {
    return html.replace(/\{\{(\w+)\}\}/g, function(match, key) {
        return Object.prototype.hasOwnProperty.call(sampleValues, key) ? sampleValues[key] : match;
    });
}

function updateSubjectPreview() {
    var subjInput = document.getElementById('subject');
    var subjDisplay = document.getElementById('preview-subject-display');
    if (!subjInput || !subjDisplay) return;
    var rendered = substituteSampleVars(subjInput.value || 'No Subject Specified');
    subjDisplay.textContent = rendered;
}

function updatePreview() {
    var taHtml = document.getElementById('body_html');
    var frame = document.getElementById('preview-frame');
    if (!taHtml || !frame) return;

    var rendered = substituteSampleVars(taHtml.value);
    
    var doc = '<!DOCTYPE html>' +
        '<html><head>' +
        '<meta charset="UTF-8">' +
        '<meta name="viewport" content="width=device-width, initial-scale=1.0">' +
        '<link rel="preconnect" href="https://fonts.googleapis.com">' +
        '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>' +
        '<link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">' +
        '<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">' +
        '<style>' +
        '  * { box-sizing: border-box; }' +
        '  html, body {' +
        '    margin: 0;' +
        '    padding: 24px 12px;' +
        '    background-color: var(--rx-cloud-white);' +
        '    font-family: var(--rx-font-body);' +
        '    -webkit-font-smoothing: antialiased;' +
        '    -moz-osx-font-smoothing: grayscale;' +
        '    color: var(--rx-deep-blue);' +
        '    font-size: 14px;' +
        '    line-height: 1.6;' +
        '  }' +
        '  a { color: var(--rx-deep-blue); text-decoration: none; }' +
        '  img { max-width: 100%; height: auto; }' +
        '</style>' +
        '<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head><body>' +
        rendered +
        '</body></html>';

    frame.srcdoc = doc;
    updateSubjectPreview();
}


// ── Variable Insertion at Cursor & Clipboard Copy ──
function insertVariable(text, btn) {
    var ta = document.getElementById('body_html');
    if (ta) {
        var start = ta.selectionStart || 0;
        var end = ta.selectionEnd || 0;
        var val = ta.value;
        ta.value = val.substring(0, start) + text + val.substring(end);
        ta.selectionStart = ta.selectionEnd = start + text.length;
        ta.focus();
        updatePreview();
    }
    
    // Copy to clipboard as well
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text);
    }
    
    // Visual indicator on clicked pill
    var orig = btn.innerHTML;
    btn.innerHTML = '✓ Inserted!';
    btn.style.cssText += ';background:#dcfce7;color:#15803d;border-color:#86efac;';
    
    var toast = document.getElementById('var-copy-toast');
    if (toast) {
        toast.textContent = 'Copied ' + text + ' & inserted at cursor!';
        toast.style.display = 'inline-block';
        setTimeout(function() { toast.style.display = 'none'; }, 2200);
    }

    setTimeout(function() {
        btn.innerHTML = orig;
        btn.style.cssText = '';
    }, 1400);
}

// ── Template List Search & Category Filtering ──
var currentCategoryFilter = 'all';

function setCategoryFilter(category, btn) {
    currentCategoryFilter = category;
    document.querySelectorAll('.tmpl-cat-pill').forEach(function(el) {
        el.classList.remove('active');
    });
    if (btn) btn.classList.add('active');
    filterTemplates();
}

function filterTemplates() {
    var searchInput = document.getElementById('tmpl-search-input');
    var query = searchInput ? searchInput.value.toLowerCase().trim() : '';
    var items = document.querySelectorAll('#template-list-container .template-item-btn');

    items.forEach(function(btn) {
        var btnCategory = btn.getAttribute('data-category') || '';
        var btnSearch = btn.getAttribute('data-search') || '';

        var matchCat = (currentCategoryFilter === 'all' || btnCategory === currentCategoryFilter);
        var matchQuery = (!query || btnSearch.indexOf(query) !== -1);

        if (matchCat && matchQuery) {
            btn.style.display = 'flex';
        } else {
            btn.style.display = 'none';
        }
    });
}

function confirmResetCurrentTemplate() {
    if (confirm('Are you sure you want to reset this template to the modern default SaaS layout? Any unsaved edits will be replaced.')) {
        var form = document.getElementById('reset-template-form');
        if (form) form.submit();
    }
}

function confirmResetAllTemplates() {
    if (confirm('⚠️ Are you sure you want to reset ALL email templates to their default styles with Instagram follow link? Any customized templates will be restored to defaults in one click.')) {
        var form = document.getElementById('reset-all-templates-form');
        if (form) form.submit();
    }
}

// ── Initial Render ──
document.addEventListener('DOMContentLoaded', function() {
    updatePreview();
});

// Immediate execution in case DOM is already ready
updatePreview();
</script>
</html>