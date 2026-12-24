<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * account.php
 * Admin User Account & Security Settings page (database-backed, zero hardcoded credentials).
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $db;
$adminId = (int)($_SESSION['user']['id'] ?? 0);
$currentAdmin = $adminId > 0 ? $db->getUserById($adminId) : null;

if (!$currentAdmin || ($currentAdmin['role'] ?? '') !== 'admin') {
    redirect('/?route=logout');
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh the page and try again.';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));

        if ($action === 'update_profile') {
            $name  = trim((string)($_POST['name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));

            if ($name === '' || $email === '') {
                $error = 'Full Name and Admin User ID / Email are required.';
            } else {
                $existing = $db->getUserByEmail($email);
                if ($existing && (int)$existing['id'] !== $adminId) {
                    $error = 'That User ID / Email is already used by another account.';
                } else {
                    try {
                        $pdo = method_exists($db, 'getPdo') ? $db->getPdo() : null;
                        if ($pdo) {
                            $stmt = $pdo->prepare("UPDATE users SET name = :name, email = :email WHERE id = :id AND role = 'admin'");
                            $stmt->execute([
                                'name'  => $name,
                                'email' => $email,
                                'id'    => $adminId
                            ]);
                        } else {
                            $db->updateUserProfile($adminId, $name, $email, $currentAdmin['phone'] ?? null);
                        }

                        $_SESSION['user']['name']  = $name;
                        $_SESSION['user']['email'] = $email;
                        $currentAdmin = $db->getUserById($adminId);
                        SecurityHelper::logAdminAction('update_admin_profile', "Admin #{$adminId} updated profile details");
                        $success = 'Admin profile details updated successfully.';
                    } catch (\Throwable $e) {
                        $error = 'Failed to update admin profile: ' . $e->getMessage();
                    }
                }
            }
        } elseif ($action === 'change_password') {
            $currentPassword = (string)($_POST['current_password'] ?? '');
            $newPassword     = (string)($_POST['new_password'] ?? '');
            $confirmPassword = (string)($_POST['confirm_password'] ?? '');

            if ($currentPassword === '') {
                $error = 'Please enter your current password.';
            } elseif (!password_verify($currentPassword, (string)($currentAdmin['password'] ?? ''))) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($newPassword) < 8) {
                $error = 'New password must be at least 8 characters long.';
            } elseif ($newPassword !== $confirmPassword) {
                $error = 'New password and confirmation password do not match.';
            } elseif ($newPassword === $currentPassword) {
                $error = 'New password must be different from your current password.';
            } else {
                try {
                    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $db->updateUserPassword($adminId, $passwordHash);
                    $currentAdmin = $db->getUserById($adminId);
                    SecurityHelper::logAdminAction('change_admin_password', "Admin #{$adminId} updated password");
                    $success = 'Admin password changed successfully!';
                } catch (\Throwable $e) {
                    $error = 'Failed to update admin password: ' . $e->getMessage();
                }
            }
        }
    }
}

$displayName   = (string)($currentAdmin['name'] ?? 'Admin');
$displayUser   = (string)($currentAdmin['email'] ?? '');
$displayRole   = strtoupper((string)($currentAdmin['role'] ?? 'admin'));
$displayStatus = ucfirst((string)($currentAdmin['status'] ?? 'active'));
$createdAtFmt  = !empty($currentAdmin['created_at']) ? date('d M Y, h:i A', strtotime($currentAdmin['created_at'])) : '—';
$lastLoginFmt  = !empty($currentAdmin['last_login_at']) ? date('d M Y, h:i A', strtotime($currentAdmin['last_login_at'])) : '—';
$initials      = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', trim($displayName ?: 'A')), 0, 2))));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Account Settings | Reviqx AI</title>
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
            --red-200: #FECACA;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-ice-blue);
            --gray-300: var(--rx-ice-blue);
            --gray-400: var(--rx-steel-blue);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 2px 10px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 10px 28px rgba(15, 23, 42, 0.06);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 18px;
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
            max-width: 1280px;
            overflow-x: hidden;
        }
        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Hero Header ── */
        .page-header-banner {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-lg);
            padding: 1.35rem 1.65rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 6px 20px rgba(52, 168, 83, 0.07);
        }
        .header-banner-left { display: flex; align-items: center; gap: 1rem; }
        .header-banner-icon {
            width: 50px; height: 50px; border-radius: 14px;
            background: var(--green-gradient); color: var(--rx-white);
            display: flex; align-items: center; justify-content: center;
            font-weight: 800; font-size: 1.05rem; flex-shrink: 0;
            box-shadow: 0 6px 14px rgba(52, 168, 83, 0.25);
            letter-spacing: 0.02em;
        }
        .header-banner-info h1 { font-size: 1.3rem; font-weight: 800; color: var(--gray-900); letter-spacing: -0.02em; line-height: 1.2; }
        .header-banner-info .header-subtitle { font-size: 0.8rem; color: var(--green-700); font-weight: 500; margin-top: 0.18rem; }

        .status-chip {
            display: inline-flex; align-items: center; gap: 0.45rem;
            background: var(--white); border: 1px solid var(--green-200);
            border-radius: 999px; padding: 0.42rem 0.95rem;
            font-size: 0.75rem; font-weight: 700; color: var(--green-800);
            box-shadow: var(--shadow-sm);
        }
        .status-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--green-500); box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.18); }

        /* ── Alerts ── */
        .alert {
            padding: 0.95rem 1.2rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.84rem;
            font-weight: 500;
            display: flex; align-items: flex-start; gap: 0.7rem;
        }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-600); color: var(--red-700); }
        .alert-title { font-weight: 800; margin-bottom: 0.1rem; }

        /* ── Account Meta Strip ── */
        .account-meta-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0.85rem;
            margin-bottom: 1.5rem;
        }
        @media (max-width: 960px) { .account-meta-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 520px) { .account-meta-grid { grid-template-columns: 1fr; } }

        .meta-tile {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.95rem 1.15rem;
            box-shadow: var(--shadow-sm);
        }
        .meta-label { font-size: 0.69rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; color: var(--gray-400); }
        .meta-val { font-size: 0.92rem; font-weight: 700; color: var(--gray-900); margin-top: 0.2rem; word-break: break-word; }

        /* ── Main 2-Column Account Grid ── */
        .account-columns {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1.5rem;
            align-items: stretch;
        }
        @media (max-width: 960px) { .account-columns { grid-template-columns: 1fr; } }

        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.65rem 1.75rem;
            box-shadow: var(--shadow-md);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding-bottom: 1rem;
            margin-bottom: 1.25rem;
            border-bottom: 1px solid var(--gray-100);
        }

        .card-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--green-50);
            border: 1px solid var(--green-200);
            color: var(--green-700);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .card-header h2 { font-size: 1.02rem; font-weight: 800; color: var(--gray-900); margin: 0; }
        .card-header p { font-size: 0.76rem; color: var(--gray-500); margin-top: 0.1rem; }

        .form-group { margin-bottom: 1.05rem; display: flex; flex-direction: column; gap: 0.35rem; }
        .form-label { font-size: 0.79rem; font-weight: 700; color: var(--gray-700); }
        .form-control {
            width: 100%;
            padding: 0.65rem 0.9rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.86rem;
            color: var(--gray-900);
            background: var(--gray-50);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            background: var(--white);
            box-shadow: 0 0 0 3px rgba(52, 168, 83, 0.12);
        }

        .pw-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .pw-input-wrap .form-control { padding-right: 2.75rem; }
        .pw-eye-btn {
            position: absolute;
            right: 0.55rem;
            background: transparent;
            border: none;
            cursor: pointer;
            color: var(--gray-500);
            padding: 0.35rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 7px;
            transition: color 0.15s, background 0.15s;
        }
        .pw-eye-btn:hover { color: var(--green-700); background: var(--green-100); }

        .form-hint { font-size: 0.72rem; color: var(--gray-500); line-height: 1.4; }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
            border: none;
            padding: 0.76rem 1.4rem;
            border-radius: var(--radius-sm);
            font-size: 0.88rem;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            width: 100%;
            margin-top: 0.5rem;
            box-shadow: 0 4px 14px rgba(52, 168, 83, 0.24);
            transition: all 0.18s ease;
        }
        .btn-primary:hover {
            box-shadow: 0 6px 20px rgba(52, 168, 83, 0.36);
            transform: translateY(-1px);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.32s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon"><?php
echo htmlspecialchars($initials); ?></div>
                    <div class="header-banner-info">
                        <h1>Super Admin Account Settings</h1>
                        <p class="header-subtitle">Manage your administrator profile details and password directly from the database.</p>
                    </div>
                </div>
                <span class="status-chip">
                    <span class="status-dot"></span>
                    <?php
echo htmlspecialchars($displayRole . ' · ' . $displayStatus); ?>
                </span>
            </div>

            <?php
if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;margin-top:2px;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    <div><div class="alert-title">Updated</div><div><?php
echo htmlspecialchars($success); ?></div></div>
                </div>
            <?php
endif; ?>

            <?php
if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;margin-top:2px;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    <div><div class="alert-title">Unable to Save</div><div><?php
echo htmlspecialchars($error); ?></div></div>
                </div>
            <?php
endif; ?>

            <!-- Database Account Summary -->
            <div class="account-meta-grid animate-fade">
                <div class="meta-tile">
                    <div class="meta-label">Account ID</div>
                    <div class="meta-val">#<?php
echo (int)$currentAdmin['id']; ?></div>
                </div>
                <div class="meta-tile">
                    <div class="meta-label">User ID / Login</div>
                    <div class="meta-val"><?php
echo htmlspecialchars($displayUser); ?></div>
                </div>
                <div class="meta-tile">
                    <div class="meta-label">Last Login</div>
                    <div class="meta-val"><?php
echo htmlspecialchars($lastLoginFmt); ?></div>
                </div>
                <div class="meta-tile">
                    <div class="meta-label">Created On</div>
                    <div class="meta-val"><?php
echo htmlspecialchars($createdAtFmt); ?></div>
                </div>
            </div>

            <!-- Unified Two-Card Layout (No Tabs) -->
            <div class="account-columns animate-fade">

                <!-- ═══════ PROFILE INFORMATION ═══════ -->
                <section class="card">
                    <div>
                        <div class="card-header">
                            <div class="card-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            </div>
                            <div>
                                <h2>Profile Information</h2>
                                <p>Loaded directly from the database. Update your display name or login User ID.</p>
                            </div>
                        </div>

                        <form method="POST" action="index.php?route=admin/account" id="profileForm">
                            <?php
echo Csrf::inputField(); ?>
                            <input type="hidden" name="action" value="update_profile">

                            <div class="form-group">
                                <label class="form-label" for="admin_name">Full Name</label>
                                <input class="form-control" type="text" id="admin_name" name="name" required value="<?php
echo htmlspecialchars($displayName); ?>">
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="admin_email">Admin User ID / Email</label>
                                <input class="form-control" type="text" id="admin_email" name="email" required value="<?php
echo htmlspecialchars($displayUser); ?>" autocomplete="username">
                            </div>

                            <button type="submit" class="btn-primary">Save Admin Profile</button>
                        </form>
                    </div>
                </section>

                <!-- ═══════ CHANGE PASSWORD ═══════ -->
                <section class="card">
                    <div>
                        <div class="card-header">
                            <div class="card-icon">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </div>
                            <div>
                                <h2>Change Password</h2>
                                <p>Your existing password is never displayed. Enter your current password to set a new one.</p>
                            </div>
                        </div>

                        <form method="POST" action="index.php?route=admin/account" id="passwordForm">
                            <?php
echo Csrf::inputField(); ?>
                            <input type="hidden" name="action" value="change_password">

                            <div class="form-group">
                                <label class="form-label" for="admin_current_password">Current Password</label>
                                <div class="pw-input-wrap">
                                    <input class="form-control" type="password" id="admin_current_password" name="current_password" required placeholder="Enter your current password" autocomplete="current-password">
                                    <button type="button" class="pw-eye-btn" onclick="toggleAdminPwVisibility('admin_current_password', this)" aria-label="Show or hide current password" title="Show or hide password">
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="admin_new_password">New Password</label>
                                <div class="pw-input-wrap">
                                    <input class="form-control" type="password" id="admin_new_password" name="new_password" required placeholder="Enter new password (min 8 characters)" minlength="8" autocomplete="new-password">
                                    <button type="button" class="pw-eye-btn" onclick="toggleAdminPwVisibility('admin_new_password', this)" aria-label="Show or hide new password" title="Show or hide password">
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label" for="admin_confirm_password">Confirm New Password</label>
                                <div class="pw-input-wrap">
                                    <input class="form-control" type="password" id="admin_confirm_password" name="confirm_password" required placeholder="Re-enter new password" minlength="8" autocomplete="new-password">
                                    <button type="button" class="pw-eye-btn" onclick="toggleAdminPwVisibility('admin_confirm_password', this)" aria-label="Show or hide confirm password" title="Show or hide password">
                                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        <svg class="eye-closed" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                    </button>
                                </div>
                            </div>

                            <button type="submit" class="btn-primary">Change Password</button>
                        </form>
                    </div>
                </section>

            </div>

        </main>
    </div>

    <script>
        function toggleAdminPwVisibility(inputId, btn) {
            var input = document.getElementById(inputId);
            if (!input || !btn) return;
            var openIcon = btn.querySelector('.eye-open');
            var closedIcon = btn.querySelector('.eye-closed');
            if (input.type === 'password') {
                input.type = 'text';
                if (openIcon) openIcon.style.display = 'none';
                if (closedIcon) closedIcon.style.display = 'inline';
            } else {
                input.type = 'password';
                if (openIcon) openIcon.style.display = 'inline';
                if (closedIcon) closedIcon.style.display = 'none';
            }
        }
    </script>
</body>
</html>
