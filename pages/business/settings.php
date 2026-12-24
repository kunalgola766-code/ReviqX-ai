<?php
/**
 * settings.php
 * Business owner account and security settings manager screen.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/mail/mail_manager.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

// Force onboarding if profile doesn't exist
if (!$business) {
    redirect('/?route=business/onboard');
}

// Fetch current user details
$currentUser = $db->getUserById($ownerId);

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    if ($action === 'update_store') {
        $storeFields = [];
        foreach (['business_name' => 255, 'address' => 2000, 'website' => 255, 'phone' => 100] as $field => $limit) {
            $value = $_POST[$field] ?? '';
            if (!is_string($value) || mb_strlen(trim($value)) > $limit) {
                $error = 'Check the length of your store details.';
                break;
            }
            $storeFields[$field] = trim($value);
        }
        if (!$error && ($storeFields['business_name'] === '' || $storeFields['address'] === '')) {
            $error = 'Enter your store name and address.';
        }
        if (!$error && $storeFields['website'] !== '' && (!filter_var($storeFields['website'], FILTER_VALIDATE_URL)
            || !in_array(strtolower(parse_url($storeFields['website'], PHP_URL_SCHEME)), ['http', 'https'], true))) {
            $error = 'Enter a valid website address beginning with https:// or http://.';
        }
        if (!$error) {
            try {
                if ($db->updateBusiness($business['place_id'], $storeFields, $ownerId)) {
                    $business = array_replace($business, $storeFields);
                    $success = 'Store details updated.';
                } else {
                    $error = 'Unable to save store details.';
                }
            } catch (Throwable $e) {
                $error = 'Unable to save store details.';
            }
        }
    } elseif ($action === 'update_profile') {
        $name = isset($_POST['name']) ? trim($_POST['name']) : '';
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : null;

        if (empty($name) || empty($email)) {
            $error = 'Name and Email Address are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                // Check if email is already taken by another user
                $existing = $db->getUserByEmail($email);
                if ($existing && $existing['id'] != $ownerId) {
                    $error = 'An account with this email address already exists.';
                } else {
                    $db->updateUserProfile($ownerId, $name, $email, $phone);
                    
                    // Update session variables
                    $_SESSION['user']['name'] = $name;
                    $_SESSION['user']['email'] = $email;
                    
                    $success = 'Profile details updated successfully.';
                    $currentUser = $db->getUserById($ownerId); // Reload user data
                }
            } catch (Exception $e) {
                $error = 'Failed to update profile: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'change_password') {
        $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
        $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? $_POST['confirm_password'] : '';

        if (!empty($currentUser['google_id'])) {
            $error = 'Password changes are managed by Google for Google connected accounts.';
        } elseif (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
            $error = 'All password fields are required.';
        } elseif (!password_verify($currentPassword, $currentUser['password'])) {
            $error = 'Current password is incorrect.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'New password and confirm new password do not match.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'New password must be at least 6 characters long.';
        } else {
            try {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $db->updateUserPassword($ownerId, $passwordHash);
                $success = 'Password changed successfully.';
            } catch (Exception $e) {
                $error = 'Failed to update password: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'deactivate_profile') {
        $confirm = isset($_POST['confirm_deactivate']) ? $_POST['confirm_deactivate'] : '';
        if ($confirm !== '1') {
            $error = 'Please check the box to confirm account deactivation.';
        } else {
            try {
                $db->updateUserPlanDetails($ownerId, $currentUser['payment_plan'], 'inactive', $currentUser['plan_expires_at']);
                $db->updateUserStatus($ownerId, 'inactive');
                
                try {
                    MailManager::sendAccountDeactivated($currentUser);
                } catch (Exception $mailEx) {
                    $db->logDebug('Mail Error', 'Deactivation email failed: ' . $mailEx->getMessage());
                }
                
                $_SESSION['auth_error'] = 'Your account has been deactivated successfully.';
                redirect('/?route=logout');
            } catch (Exception $e) {
                $error = 'Failed to deactivate account: ' . $e->getMessage();
            }
        }
    } elseif ($action === 'delete_profile') {
        $password = isset($_POST['delete_confirm_password']) ? $_POST['delete_confirm_password'] : '';
        $textConfirm = isset($_POST['text_confirm']) ? trim($_POST['text_confirm']) : '';
        
        if (empty($currentUser['google_id']) && (empty($password) || !password_verify($password, $currentUser['password']))) {
            $error = 'Incorrect password. Cannot delete account.';
        } elseif ($textConfirm !== 'DELETE') {
            $error = 'Please type "DELETE" to confirm permanent deletion.';
        } else {
            try {
                try {
                    MailManager::sendAccountDeleted($currentUser['email'], $currentUser['name']);
                } catch (Exception $mailEx) {
                    $db->logDebug('Mail Error', 'Deletion email failed: ' . $mailEx->getMessage());
                }
                
                $db->deleteUser($ownerId);
                
                $_SESSION['auth_error'] = 'Your account and all associated business data have been permanently deleted.';
                redirect('/?route=logout');
            } catch (Exception $e) {
                $error = 'Failed to permanently delete account: ' . $e->getMessage();
            }
        }
    }
}

// User initials
$userName = htmlspecialchars($currentUser['name']);
$initials = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', trim($userName)), 0, 2))));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Settings | Reviqx AI</title>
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
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-200: #FDE68A;
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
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
            --radius-sm: 10px;
            --radius-md: 14px;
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
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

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
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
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

        /* ── Alerts ── */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            line-height: 1.5;
        }
        .alert-icon { flex-shrink: 0; margin-top: 1px; }
        .alert-content { flex: 1; }
        .alert-title { font-weight: 700; font-size: 0.875rem; margin-bottom: 0.15rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-success .alert-title { color: var(--green-700); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); }
        .alert-error .alert-title { color: var(--red-600); }
        .alert-info { background: var(--blue-50); border: 1px solid var(--blue-100); border-left: 4px solid var(--blue-500); color: var(--blue-700); }
        .alert-info .alert-title { color: var(--blue-600); }

        /* ── Settings Grid ── */
        .settings-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
        }

        @media (max-width: 900px) { .settings-grid { grid-template-columns: 1fr; } }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-sm);
        }

        .card h2 {
            font-size: 1.05rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            margin-bottom: 0.25rem;
        }

        .card .card-subtitle {
            font-size: 0.8rem;
            color: var(--gray-500);
            margin-bottom: 1.5rem;
        }

        /* ── Form Elements ── */
        .form-group {
            margin-bottom: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.4rem;
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.7rem 0.95rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.875rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }
        .form-control[readonly] {
            background: var(--gray-50);
            color: var(--gray-500);
            cursor: not-allowed;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.7rem 1.4rem;
            font-size: 0.875rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }
        .animate-fade.d1 { animation-delay: 0.05s; }
        .animate-fade.d2 { animation-delay: 0.1s; }

        /* ── Tabs Layout styling ── */
        .feedback-tabs {
            display: flex; flex-wrap: wrap; gap: 0.4rem; margin-bottom: 1.5rem;
            background: var(--gray-100); padding: 0.3rem; border-radius: var(--radius-sm);
            width: fit-content;
        }

        .tab-btn {
            background: none; border: none; padding: 0.5rem 1.1rem;
            font-size: 0.82rem; font-weight: 600; color: var(--gray-500);
            cursor: pointer; border-radius: 8px; transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
            font-family: inherit;
        }

        .tab-btn:hover { color: var(--gray-700); }

        .tab-btn.active {
            color: var(--green-700); background: var(--white);
            box-shadow: var(--shadow-sm);
        }

        .settings-section-tab {
            display: none;
            max-width: 600px;
            width: 100%;
            margin: 0 auto;
            animation: fadeUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) both;
        }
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
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="3"/>
                            <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                        </svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Settings</h1>
                        <p class="header-subtitle">Manage your personal credentials, contact info, and system password.</p>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 0.5rem; background: var(--white); border: 1px solid var(--green-200); border-radius: var(--radius-full); padding: 0.4rem 0.9rem; font-size: 0.75rem; font-weight: 600; color: var(--green-700); box-shadow: var(--shadow-sm);">
                    <span style="width:7px;height:7px;border-radius:50%;background:var(--green-500);display:inline-block;box-shadow:0 0 0 2px rgba(52,168,83,0.2);"></span>
                    <?php echo htmlspecialchars($business['business_name']); ?>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Success</p>
                        <p><?php echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Error</p>
                        <p><?php echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Google Account Warning Notice -->
            <?php if (!empty($currentUser['google_id'])): ?>
                <div class="alert alert-info animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Google Connected Account</p>
                        <p>You are authenticated via Google Single Sign-On. Your profile name, email, and password changes are securely managed directly within your Google account settings.</p>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ── Page Tabs ── -->
            <div class="feedback-tabs animate-fade" style="margin-bottom: 2rem;">
                <button type="button" class="tab-btn" id="btn-tab-store" onclick="switchSettingsTab('store')">Store Details</button>
                <a class="tab-btn" href="mailto:support@reviqxai.com">Contact Us</a>
                <button type="button" class="tab-btn active" id="btn-tab-profile" onclick="switchSettingsTab('profile')">Profile Settings</button>
                <?php if (empty($currentUser['google_id'])): ?>
                    <button type="button" class="tab-btn" id="btn-tab-password" onclick="switchSettingsTab('password')">Password Settings</button>
                <?php endif; ?>
                <button type="button" class="tab-btn" id="btn-tab-deactivate" onclick="switchSettingsTab('deactivate')">Deactivate Account</button>
                <button type="button" class="tab-btn" id="btn-tab-delete" onclick="switchSettingsTab('delete')">Delete Account</button>
            </div>

            <div class="settings-container">

                <!-- ═══════ PROFILE SETTINGS TAB ═══════ -->
                <div class="settings-section-tab" id="tab-content-store">
                    <section class="card">
                        <h2>Store Details</h2>
                        <p class="card-subtitle">Changes apply to your Reviqx AI store profile. Your Google listing is managed separately.</p>
                        <form method="post" action="index.php?route=business/settings">
                            <?= Csrf::inputField() ?>
                            <input type="hidden" name="action" value="update_store">
                            <input type="hidden" name="active_tab" value="store">
                            <?php foreach (['business_name'=>'Store name', 'address'=>'Address', 'website'=>'Website', 'phone'=>'Store phone'] as $field=>$label): ?>
                                <div class="form-group">
                                    <label class="form-label" for="store-<?= $field ?>"><?= $label ?></label>
                                    <input class="form-control" id="store-<?= $field ?>" name="<?= $field ?>"
                                        type="<?= $field === 'phone' ? 'tel' : 'text' ?>"
                                        value="<?= htmlspecialchars($business[$field] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                        <?= in_array($field, ['business_name','address']) ? 'required' : '' ?>>
                                </div>
                            <?php endforeach; ?>
                            <button class="btn btn-primary" type="submit">Save store details</button>
                        </form>
                    </section>
                </div>
                <div class="settings-section-tab active" id="tab-content-profile">
                    <section class="card">
                        <h2>Profile Settings</h2>
                        <p class="card-subtitle">Manage your primary contact and identification settings.</p>

                        <form method="POST" action="index.php?route=business/settings">
                            <input type="hidden" name="action" value="update_profile">
                            <input type="hidden" name="active_tab" class="active-tab-field" value="profile">

                            <div class="form-group">
                                <label class="form-label" for="name">Full Name</label>
                                <input class="form-control" type="text" id="name" name="name" required value="<?php echo htmlspecialchars($currentUser['name']); ?>" <?php echo !empty($currentUser['google_id']) ? 'readonly' : ''; ?>>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="email">Email Address</label>
                                <input class="form-control" type="email" id="email" name="email" required value="<?php echo htmlspecialchars($currentUser['email']); ?>" <?php echo !empty($currentUser['google_id']) ? 'readonly' : ''; ?>>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="phone">Phone Number (Optional)</label>
                                <input class="form-control" type="tel" id="phone" name="phone" placeholder="E.g. +1 555-0199" value="<?php echo htmlspecialchars($currentUser['phone'] ?? ''); ?>">
                            </div>

                            <?php if (empty($currentUser['google_id'])): ?>
                                <button class="btn btn-primary" type="submit" style="margin-top: 0.5rem; width: 100%;">Update Profile</button>
                            <?php else: ?>
                                <button class="btn btn-primary" type="submit" style="margin-top: 0.5rem; width: 100%;">Update Phone Number</button>
                            <?php endif; ?>
                        </form>
                    </section>
                </div>

                <!-- ═══════ PASSWORD SETTINGS TAB ═══════ -->
                <?php if (empty($currentUser['google_id'])): ?>
                <div class="settings-section-tab" id="tab-content-password">
                    <section class="card">
                        <h2>Password Settings</h2>
                        <p class="card-subtitle">Change your system password regularly to keep your console secure.</p>

                        <form method="POST" action="index.php?route=business/settings">
                            <input type="hidden" name="action" value="change_password">
                            <input type="hidden" name="active_tab" class="active-tab-field" value="password">

                            <div class="form-group">
                                <label class="form-label" for="current_password">Current Password</label>
                                <input class="form-control" type="password" id="current_password" name="current_password" required placeholder="••••••••">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="new_password">New Password</label>
                                <input class="form-control" type="password" id="new_password" name="new_password" required placeholder="••••••••">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="confirm_password">Confirm New Password</label>
                                <input class="form-control" type="password" id="confirm_password" name="confirm_password" required placeholder="••••••••">
                            </div>

                            <button class="btn btn-primary" type="submit" style="margin-top: 0.5rem; width: 100%;">Change Password</button>
                        </form>
                    </section>
                </div>
                <?php endif; ?>

                <!-- ═══════ DEACTIVATE ACCOUNT TAB ═══════ -->
                <div class="settings-section-tab" id="tab-content-deactivate">
                    <section class="card" style="border-top: 4px solid var(--amber-400);">
                        <h2 style="color: var(--amber-700);">Deactivate Account</h2>
                        <p class="card-subtitle">Temporarily deactivate your account. You can reactivate it later by contacting support.</p>

                        <form method="POST" action="index.php?route=business/settings">
                            <input type="hidden" name="action" value="deactivate_profile">
                            <input type="hidden" name="active_tab" class="active-tab-field" value="deactivate">

                            <div class="form-group" style="display: flex; align-items: flex-start; gap: 0.5rem; margin-top: 1rem; margin-bottom: 1.25rem;">
                                <input type="checkbox" id="confirm_deactivate" name="confirm_deactivate" value="1" required style="margin-top: 0.25rem; width: auto; cursor: pointer;">
                                <label for="confirm_deactivate" style="font-size: 0.8rem; color: var(--gray-500); cursor: pointer; user-select: none;">
                                    I confirm that I want to temporarily deactivate my Reviqx AI account and suspend review loops.
                                </label>
                            </div>

                            <button class="btn btn-primary" type="submit" style="background: var(--amber-500); border-color: var(--amber-500); width: 100%;">Deactivate Account</button>
                        </form>
                    </section>
                </div>

                <!-- ═══════ DELETE ACCOUNT TAB ═══════ -->
                <div class="settings-section-tab" id="tab-content-delete">
                    <section class="card" style="border-top: 4px solid var(--red-500);">
                        <h2 style="color: var(--red-600);">Delete Account</h2>
                        <p class="card-subtitle" style="color: var(--red-500);">Warning: Permanently delete your account and all associated business data. This action is irreversible.</p>

                        <form method="POST" action="index.php?route=business/settings" onsubmit="return confirm('WARNING: Are you absolutely sure you want to permanently delete your account? This will erase all connected businesses, reviews, and logs.');">
                            <input type="hidden" name="action" value="delete_profile">
                            <input type="hidden" name="active_tab" class="active-tab-field" value="delete">

                            <?php if (empty($currentUser['google_id'])): ?>
                                <div class="form-group">
                                    <label class="form-label" for="delete_confirm_password">Confirm Current Password</label>
                                    <input class="form-control" type="password" id="delete_confirm_password" name="delete_confirm_password" required placeholder="••••••••">
                                </div>
                            <?php endif; ?>

                            <div class="form-group">
                                <label class="form-label" for="text_confirm">Type <strong>DELETE</strong> to confirm</label>
                                <input class="form-control" type="text" id="text_confirm" name="text_confirm" required placeholder="DELETE" style="font-weight: 700; text-transform: uppercase;">
                            </div>

                            <button class="btn btn-primary" type="submit" style="background: var(--red-600); border-color: var(--red-600); width: 100%;">Permanently Delete Account</button>
                        </form>
                    </section>
                </div>

            </div>

            <script>
                let currentTab = '<?php echo htmlspecialchars($_POST['active_tab'] ?? 'profile'); ?>';

                function switchSettingsTab(tabId) {
                    currentTab = tabId;
                    
                    // Toggle active button state
                    document.querySelectorAll('.feedback-tabs .tab-btn').forEach(btn => btn.classList.remove('active'));
                    const activeBtn = document.getElementById('btn-tab-' + tabId);
                    if (activeBtn) activeBtn.classList.add('active');

                    // Hide/show content wrappers
                    document.querySelectorAll('.settings-section-tab').forEach(section => {
                        section.classList.remove('active');
                        section.style.display = 'none';
                    });
                    const targetSection = document.getElementById('tab-content-' + tabId);
                    if (targetSection) {
                        targetSection.classList.add('active');
                        targetSection.style.display = 'block';
                    }

                    // Sync hidden inputs in all forms
                    document.querySelectorAll('.active-tab-field').forEach(field => {
                        field.value = tabId;
                    });
                }

                // Initialize on load
                window.addEventListener('DOMContentLoaded', () => {
                    switchSettingsTab(currentTab);
                });
            </script>

            </div>
        </main>
    </div>
</body>
</html>
