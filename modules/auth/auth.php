<?php
/**
 * auth.php
 * Session management and business rules for User Authentication.
 */

require_once __DIR__ . '/../api_monitor/api_monitor.php';
require_once __DIR__ . '/SuperAdminAccess.php';

// Expire legacy administrator sessions that do not belong to the platform owner.
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['user'])
    && strtolower((string)($_SESSION['user']['role'] ?? '')) === 'admin'
    && !SuperAdminAccess::isAuthorizedUser($_SESSION['user'])) {
    unset($_SESSION['user']);
}

class AuthController {

    public static function requiresInitialPayment(array $user): bool {
        if (($user['role'] ?? '') !== 'business') return false;
        $plan = strtolower(trim((string)($user['payment_plan'] ?? '')));
        if ($plan === 'unpaid' || $plan === '') return true;
        if (in_array($plan, ['free trial', 'free plan', 'trial', 'free'], true)) {
            $expires = strtotime($user['plan_expires_at'] ?? '');
            return ($user['plan_status'] ?? '') !== 'active' || !$expires || $expires <= time();
        }
        return false;
    }

    
    /**
     * Authenticate user login via database validation.
     */
    public static function login($email, $password) {
        global $config, $db;

        require_once __DIR__ . '/../security/security_helper.php';

        $email = strtolower(trim((string)$email));
        $ip = BruteForceLockout::getClientIp();
        $lockoutCheck = BruteForceLockout::checkLockout($email, $ip, $db);
        if ($lockoutCheck['locked']) {
            return ['success' => false, 'error' => $lockoutCheck['message']];
        }

        // Standard database lookup
        try {
            $user = $db->getUserByEmail($email);
            if ($user && password_verify($password, $user['password'])) {
                if (($user['role'] ?? '') === 'admin' && !SuperAdminAccess::isAuthorizedUser($user)) {
                    return ['success' => false, 'error' => 'Invalid email or password.'];
                }
                if ($user['status'] === 'pending') {
                    // Feature 1: Give agency applicants a meaningful message
                    if ($user['payment_plan'] === 'Agency') {
                        return ['success' => false, 'error' => 'Your agency account is pending admin approval. You will be notified once it is activated. Contact us on WhatsApp for faster activation.'];
                    }
                    return ['success' => false, 'error' => 'Your account is pending activation. Please contact support.'];
                }
                if ($user['status'] !== 'active') {
                    $isExpiredPlan = in_array($user['plan_status'] ?? '', ['expired', 'inactive']) || (isset($user['plan_expires_at']) && strtotime($user['plan_expires_at']) < time());
                    if ($user['status'] === 'suspended' && $user['role'] === 'business') {
                        // Allow login for suspended business accounts
                    } elseif ($user['status'] === 'inactive' && $user['role'] === 'business' && $isExpiredPlan) {
                        // Allow login for business accounts with expired plans
                    } else {
                        return ['success' => false, 'error' => 'Account is suspended or inactive.'];
                    }
                }

                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['user'] = [
                    'id' => $user['id'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'name' => $user['name'],
                    'onboarding_completed' => (int)($user['onboarding_completed'] ?? 0)
                ];
                $db->updateUserLastLogin($user['id']);

                // Reset failed attempts on success
                BruteForceLockout::recordSuccess($email, $ip, $db);

                return ['success' => true];
            }
        } catch (Exception $e) {
            write_debug_log('Auth DB Error', 'Login query exception: ' . $e->getMessage());
            return ['success' => false, 'error' => 'Authentication service temporarily unavailable. Please try again.'];
        }

        // Record failed attempt and check if lockout triggered
        $isAdminTarget = false;
        try {
            $checkUser = $db ? $db->getUserByEmail($email) : null;
            if ($checkUser && ($checkUser['role'] ?? '') === 'admin') {
                $isAdminTarget = true;
            }
        } catch (Throwable $e) {}

        BruteForceLockout::recordFailure($email, $ip, $isAdminTarget, $db);

        $postLockout = BruteForceLockout::checkLockout($email, $ip, $db);
        if ($postLockout['locked']) {
            return ['success' => false, 'error' => $postLockout['message']];
        }

        return ['success' => false, 'error' => 'Invalid email or password.'];
    }

    /**
     * Register a new Business Owner account.
     */
    public static function register($name, $email, $password, $phone = null, $phoneVerified = false) {
        global $db;

        $name = trim((string)$name);
        $email = strtolower(trim((string)$email));

        if (empty($name) || empty($email) || empty($password) || empty($phone)) {
            return ['success' => false, 'error' => 'All fields including mobile number are required.'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/', $email)) {
            return ['success' => false, 'error' => 'Please enter a valid email address (e.g., name@domain.com).'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'error' => 'Password must be at least 6 characters.'];
        }

        try {
            $existing = $db->getUserByEmail($email);
            if ($existing) {
                return ['success' => false, 'error' => 'An account with this email already exists. Please log in instead.'];
            }

            // Hashing password with bcrypt
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $userId = $db->createUser($email, $passwordHash, 'business', $name, $phone, $phoneVerified ? 1 : 0);

            if ($userId) {
                // Secondary check: ensure phone is set in case custom driver didn't handle it
                if (!empty($phone)) {
                    $db->updateUserPhoneAndVerified($userId, $phone, $phoneVerified);
                }

                // Auto-login after successful registration
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_regenerate_id(true);
                }
                $_SESSION['user'] = [
                    'id' => (int)$userId,
                    'email' => $email,
                    'role' => 'business',
                    'name' => $name,
                    'payment_plan' => 'Unpaid',
                    'status' => 'active',
                    'onboarding_completed' => 0
                ];
                
                $db->updateUserLastLogin($userId);
                
                return ['success' => true, 'user_id' => (int)$userId];
            }
        } catch (\PDOException $e) {
            if ($e->getCode() == 23000 || strpos($e->getMessage(), '1062') !== false || strpos($e->getMessage(), 'Duplicate entry') !== false) {
                return ['success' => false, 'error' => 'An account with this email already exists. Please log in instead.'];
            }
            write_debug_log('Registration DB Error', $e->getMessage());
            return ['success' => false, 'error' => 'Registration error. Please try again or contact support.'];
        } catch (\Throwable $e) {
            if (strpos($e->getMessage(), 'already exists') !== false) {
                return ['success' => false, 'error' => $e->getMessage()];
            }
            write_debug_log('Registration Error', $e->getMessage());
            return ['success' => false, 'error' => 'Failed to create account. Please try again.'];
        }

        return ['success' => false, 'error' => 'Failed to create account. Please try again.'];
    }

    /**
     * Calculate cooldown limit in seconds based on retry attempt index.
     * Cooldown progression:
     * - Attempt 0 (1st retry): 30 seconds
     * - Attempt 1 (2nd retry): 60 seconds (1 minute)
     * - Attempt 2 (3rd retry): 120 seconds (2 minutes)
     * - Attempt 3 (4th retry): 300 seconds (5 minutes)
     * - Attempt 4+ (further retries): 600 seconds (10 minutes)
     */
    public static function getOtpCooldownSeconds($resendCount) {
        switch ((int)$resendCount) {
            case 0:  return 30;
            case 1:  return 60;
            case 2:  return 120;
            case 3:  return 300;
            default: return 600;
        }
    }

    /**
     * Get active OTP cooldown status for a given email address.
     */
    public static function getOtpStatus($email) {
        global $db;
        if (!$db || empty($email)) {
            return ['has_active' => false, 'remaining_cooldown' => 0, 'resend_count' => 0];
        }
        try {
            $latest = $db->getLatestOtpLogin($email);
            if (!$latest) {
                return ['has_active' => false, 'remaining_cooldown' => 0, 'resend_count' => 0];
            }

            $resendCount = (int)$latest['resend_count'];
            $requiredCooldown = self::getOtpCooldownSeconds($resendCount);
            $lastSentTime = !empty($latest['last_sent_at']) ? strtotime($latest['last_sent_at']) : 0;
            $elapsed = time() - $lastSentTime;
            $remaining = max(0, $requiredCooldown - $elapsed);
            $isExpired = (!empty($latest['expires_at']) && strtotime($latest['expires_at']) <= time()) || (int)$latest['is_used'] === 1;

            return [
                'has_active' => !$isExpired,
                'remaining_cooldown' => $remaining,
                'resend_count' => $resendCount,
                'last_sent_at' => $latest['last_sent_at'] ?? ''
            ];
        } catch (Exception $e) {
            return ['has_active' => false, 'remaining_cooldown' => 0, 'resend_count' => 0];
        }
    }

    /**
     * Request a One-Time Password (OTP) for login or password reset.
     * Enforces increasing cooldown limits on the backend.
     */
    public static function requestOtp($email) {
        global $db;

        $email = trim(strtolower($email));
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'error' => 'Please enter a valid email address.'];
        }

        if (!$db) {
            return ['success' => false, 'error' => 'Database connection unavailable.'];
        }

        try {
            // Check if user exists
            $user = $db->getUserByEmail($email);
            if (!$user) {
                return ['success' => false, 'error' => 'No registered account found with this email address.'];
            }

            if ($user['status'] === 'pending') {
                return ['success' => false, 'error' => 'Your account is pending admin approval and cannot log in with OTP yet.'];
            }

            // Check cooldown against previous send
            $latest = $db->getLatestOtpLogin($email);
            $resendCount = 0;
            if ($latest) {
                $lastSentTime = strtotime($latest['last_sent_at']);
                $elapsed = time() - $lastSentTime;
                $prevResendCount = (int)$latest['resend_count'];
                $requiredCooldown = self::getOtpCooldownSeconds($prevResendCount);

                if ($elapsed < $requiredCooldown) {
                    $remaining = $requiredCooldown - $elapsed;
                    $minText = $remaining >= 60 ? ceil($remaining / 60) . ' minute(s)' : "{$remaining} seconds";
                    return [
                        'success' => false,
                        'error' => "Please wait {$remaining} seconds before requesting another OTP.",
                        'cooldown' => $remaining,
                        'remaining_cooldown' => $remaining
                    ];
                }

                $resendCount = $prevResendCount + 1;
            }

            // Invalidate any older unused OTPs for this email
            $db->invalidateOtpsForEmail($email);

            // Generate cryptographically secure 6-digit numeric OTP
            $otpCode = sprintf('%06d', random_int(100000, 999999));

            // Save OTP to database (valid for 10 minutes)
            $db->createOtpLogin($email, $otpCode, $resendCount, 10);

            // Send OTP email using existing MailManager system
            require_once __DIR__ . '/../mail/mail_manager.php';
            $mailRes = MailManager::sendPasswordResetOtp($email, $user['name'] ?? '', $otpCode);

            // Calculate next cooldown for UI timer
            $nextCooldown = self::getOtpCooldownSeconds($resendCount);

            return [
                'success' => true,
                'message' => "A 6-digit One-Time Password (OTP) has been sent to {$email}.",
                'email' => $email,
                'cooldown' => $nextCooldown,
                'resend_count' => $resendCount,
                'mail_sent' => $mailRes['success'] ?? false
            ];

        } catch (Exception $e) {
            write_debug_log('OTP Error', "Exception in requestOtp: " . $e->getMessage());
            return ['success' => false, 'error' => 'Failed to process OTP request: ' . $e->getMessage()];
        }
    }

    /**
     * Verify OTP code, optionally update password, and log in user.
     */
    public static function verifyOtpAndLogin($email, $otpCode, $newPassword = null) {
        global $db;

        $email = trim(strtolower($email));
        $otpCode = trim($otpCode);

        if (empty($email) || empty($otpCode)) {
            return ['success' => false, 'error' => 'Email and OTP code are required.'];
        }

        if (!preg_match('/^[0-9]{6}$/', $otpCode)) {
            return ['success' => false, 'error' => 'OTP code must be a 6-digit number.'];
        }

        if (!$db) {
            return ['success' => false, 'error' => 'Database connection unavailable.'];
        }

        try {
            $latest = $db->getLatestOtpLogin($email);
            if (!$latest || (int)$latest['is_used'] === 1) {
                return ['success' => false, 'error' => 'No active OTP found. Please request a new OTP code.'];
            }

            if (strtotime($latest['expires_at']) <= time()) {
                $db->markOtpLoginUsed($latest['id']);
                return ['success' => false, 'error' => 'This OTP code has expired (10 min limit). Please request a new OTP code.'];
            }

            // Verify code match
            if ($latest['otp_code'] !== $otpCode) {
                $db->incrementOtpAttempts($latest['id']);
                $attempts = (int)$latest['attempts'] + 1;
                if ($attempts >= 5) {
                    $db->markOtpLoginUsed($latest['id']);
                    return ['success' => false, 'error' => 'Too many incorrect attempts. This OTP has been invalidated. Please request a new code.'];
                }
                return ['success' => false, 'error' => 'Incorrect OTP code. Please check your email and try again.'];
            }

            // Code is valid — mark as consumed (atomic single-use)
            $markedUsed = $db->markOtpLoginUsed($latest['id']);
            if (!$markedUsed) {
                return ['success' => false, 'error' => 'This OTP code has already been used or expired. Please request a new code.'];
            }

            // Fetch user record
            $user = $db->getUserByEmail($email);
            if (!$user) {
                return ['success' => false, 'error' => 'User account not found.'];
            }

            // If user provided a new password, validate and update it
            if (!empty($newPassword)) {
                if (strlen($newPassword) < 6) {
                    return ['success' => false, 'error' => 'New password must be at least 6 characters.'];
                }
                $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $db->updateUserPassword($user['id'], $newHash);
            }

            // Handle suspended / inactive checks
            if ($user['status'] !== 'active') {
                $isExpiredPlan = in_array($user['plan_status'] ?? '', ['expired', 'inactive']) || (isset($user['plan_expires_at']) && strtotime($user['plan_expires_at']) < time());
                if ($user['status'] === 'suspended' && $user['role'] === 'business') {
                    // Allow login for suspended business accounts
                } elseif ($user['status'] === 'inactive' && $user['role'] === 'business' && $isExpiredPlan) {
                    // Allow login for business accounts with expired plans
                } else {
                    return ['success' => false, 'error' => 'Account is suspended or inactive.'];
                }
            }

            // Set user session
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user'] = [
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role'],
                'name' => $user['name'],
                'onboarding_completed' => (int)($user['onboarding_completed'] ?? 0)
            ];

            $db->updateUserLastLogin($user['id']);

            return [
                'success' => true,
                'user' => $_SESSION['user'],
                'password_updated' => !empty($newPassword)
            ];

        } catch (Exception $e) {
            write_debug_log('OTP Verify Error', "Exception in verifyOtpAndLogin: " . $e->getMessage());
            return ['success' => false, 'error' => 'Verification service failed. Please request a new OTP code.'];
        }
    }

    /**
     * Terminate the active user session.
     */
    public static function logout() {
        global $db;
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Feature 4: Clear remember_me token from DB and cookie
        if (isset($_COOKIE['remember_token']) && $db) {
            try {
                $db->deleteRememberToken($_COOKIE['remember_token']);
            } catch (Exception $e) { /* ignore */ }
            setcookie('remember_token', '', time() - 3600, '/', '', (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'), true);
        }
        
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        redirect('/?route=login');
    }

    /**
     * Handle Google Authentication Callback.
     * Performs code exchange, fetches user profile info, queries GBP APIs,
     * and signs in the user or connects the account.
     */
    public static function googleCallback($codeOrEmail, $stateOrName = '', $googleId = '') {
        global $db;

        // If it's a real Google OAuth callback with a code
        if (!empty($_GET['code']) || (strlen($codeOrEmail) < 100 && !filter_var($codeOrEmail, FILTER_VALIDATE_EMAIL) && empty($googleId))) {
            $code = !empty($_GET['code']) ? $_GET['code'] : $codeOrEmail;
            $state = isset($_GET['state']) ? $_GET['state'] : $stateOrName;
            return self::handleRealGoogleCallback($code, $state);
        }

        // Mock fallback deleted as per constraints.
        return ['success' => false, 'error' => 'Simulated Google account authentication is disabled. Please configure GCP credentials.'];
    }

    private static function handleRealGoogleCallback($code, $state) {
        global $db;

        // 1. Exchange auth code for tokens
        $tokens = self::exchangeCode($code);
        if (!$tokens || empty($tokens['access_token'])) {
            $details = isset($_SESSION['oauth_exchange_error']) ? " Details: " . $_SESSION['oauth_exchange_error'] : "";
            unset($_SESSION['oauth_exchange_error']);
            return ['success' => false, 'error' => 'Failed to exchange authorization code for access token.' . $details];
        }

        $accessToken = $tokens['access_token'];
        $refreshToken = isset($tokens['refresh_token']) ? $tokens['refresh_token'] : null;
        $expiresIn = isset($tokens['expires_in']) ? (int)$tokens['expires_in'] : 3600;
        $tokenExpires = time() + $expiresIn;

        // 2. Fetch User Profile Info from Google
        $userInfo = self::fetchUserInfo($accessToken);
        if (!$userInfo || empty($userInfo['email'])) {
            return ['success' => false, 'error' => 'Failed to retrieve user profile information from Google.'];
        }

        $email = strtolower(trim((string)$userInfo['email']));
        $name = isset($userInfo['name']) ? trim((string)$userInfo['name']) : $email;
        $googleId = $userInfo['sub'];

        // 3. Fetch Google Business Profile locations (checks saved data first to avoid repeated API calls)
        $discovered = self::fetchGoogleBusinessLocations($accessToken, $email ?: $googleId);

        // Store tokens in session so onboarding step 2 can save them to the business table
        $_SESSION['google_oauth_tokens'] = [
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'token_expires' => $tokenExpires
        ];

        // Store discovered businesses in session for selection
        if (!empty($discovered)) {
            $_SESSION['discovered_businesses'] = $discovered;
            // Also set a singular recommended business session key for compatibility with UI
            $_SESSION['discovered_business'] = $discovered[0];
        } else {
            unset($_SESSION['discovered_businesses']);
            unset($_SESSION['discovered_business']);
        }

        $_SESSION['google_connected_user'] = [
            'email' => $email,
            'name' => $name,
            'picture' => $userInfo['picture'] ?? '',
            'google_id' => $googleId
        ];

        // 4. Connect Flow vs Login Flow
        if (($state === 'connect' || $state === 'onboard' || $state === 'reviews' || $state === 'connect_reviews') && isset($_SESSION['user'])) {
            // User authorized their Google account.
            // Do not automatically connect or associate Google accounts with a Google Business.
            // The user must view and select their own Google Business before connecting it.
            $currentUser = $db->getUserById($_SESSION['user']['id']);
            if ($currentUser && empty($currentUser['google_id'])) {
                $db->updateUserGoogleInfo($currentUser['id'], $googleId, $email);
            }
            
            return ['success' => true];
        }

        // Login Flow: find or create user
        $user = $db->getUserByEmail($email);
        if (!$user) {
            $userId = $db->createUserWithGoogle($email, $name, $googleId);
            $user = $db->getUserById($userId);

            // Track Google OAuth new user registration via Meta CAPI
            try {
                require_once __DIR__ . '/../analytics/meta_pixel.php';
                if (MetaPixelTracker::isEnabled()) {
                    MetaPixelTracker::trackSignup($userId, $email, $name, '');
                }
            } catch (\Throwable $metaEx) {
                // Ignore analytics errors
            }
        } else if (empty($user['google_id'])) {
            $db->updateUserGoogleInfo($user['id'], $googleId, $email);
            $user = $db->getUserById($user['id']);
        }

        if ($user) {
            if ($user['status'] !== 'active') {
                $isExpiredPlan = in_array($user['plan_status'] ?? '', ['expired', 'inactive']) || (isset($user['plan_expires_at']) && strtotime($user['plan_expires_at']) < time());
                if ($user['status'] === 'suspended' && $user['role'] === 'business') {
                    // Allow login for suspended business accounts
                } elseif ($user['status'] === 'inactive' && $user['role'] === 'business' && $isExpiredPlan) {
                    // Allow login for business accounts with expired plans
                } else {
                    return ['success' => false, 'error' => 'Account is suspended or inactive.'];
                }
            }

            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            $_SESSION['user'] = [
                'id' => $user['id'],
                'email' => $user['email'],
                'role' => $user['role'],
                'name' => $user['name']
            ];
            $db->updateUserLastLogin($user['id']);

            // If business was already explicitly connected by user with a location, sync fresh tokens
            $business = $db->getBusinessByOwnerId($user['id']);
            if ($business && !empty($business['google_connected']) && !empty($business['google_location_name'])) {
                $updateData = [
                    'google_access_token' => $accessToken,
                    'google_token_expires' => $tokenExpires
                ];
                if ($refreshToken) {
                    $updateData['google_refresh_token'] = $refreshToken;
                }
                $db->updateBusiness($business['place_id'], $updateData);
            }

            return ['success' => true];
        }

        return ['success' => false, 'error' => 'Failed to resolve user account via Google OAuth.'];
    }

    public static function getRedirectUri() {
        global $config;
        $appUrl = trim($config['app_url'] ?? '');
        $appUrl = str_replace([' ', "\t", "\n", "\r"], '%20', $appUrl);
        $appUrl = rtrim($appUrl, '/');
        while (strpos($appUrl, '%20%20') !== false) {
            $appUrl = str_replace('%20%20', '%20', $appUrl);
        }
        return $appUrl . '/index.php?route=auth/google-callback';
    }

    private static function exchangeCode($code) {
        global $config;
        $url = 'https://oauth2.googleapis.com/token';
        
        $postFields = [
            'code' => $code,
            'client_id' => $config['google']['oauth_client_id'],
            'client_secret' => $config['google']['oauth_client_secret'],
            'redirect_uri' => self::getRedirectUri(),
            'grant_type' => 'authorization_code'
        ];

        // Redact secrets for log security
        $logFields = $postFields;
        $logFields['client_secret'] = 'REDACTED';
        write_debug_log('OAuth', "Initiating exchangeCode cURL request", [
            'url' => $url,
            'fields' => $logFields
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        write_debug_log('OAuth', "exchangeCode response code: HTTP $httpCode", $response);

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        if ($httpCode !== 200) {
            $err = "HTTP Code $httpCode";
            if (!empty($curlError)) {
                $err .= " (cURL Error: $curlError)";
            }
            $resArr = json_decode($response, true);
            if (isset($resArr['error_description'])) $err = $resArr['error_description'];
            elseif (isset($resArr['error'])) $err = $resArr['error'];
            
            $_SESSION['oauth_exchange_error'] = $err;
            APIMonitor::logCall('Google OAuth Token Exchange', false, $err);
            error_log("Google Token Exchange failed: HTTP $httpCode, response: $response");
            return null;
        }

        APIMonitor::logCall('Google OAuth Token Exchange', true);
        return json_decode($response, true);
    }

    private static function fetchUserInfo($accessToken) {
        $url = 'https://www.googleapis.com/oauth2/v3/userinfo';
        write_debug_log('OAuth', "Initiating fetchUserInfo request to $url");
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $accessToken
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        write_debug_log('OAuth', "fetchUserInfo response code: HTTP $httpCode", $response);

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        if ($httpCode !== 200) {
            $err = "HTTP Code $httpCode";
            $resArr = json_decode($response, true);
            if (isset($resArr['error']['message'])) $err = $resArr['error']['message'];
            APIMonitor::logCall('Google OAuth Profile Fetch', false, $err);
            error_log("Google Fetch UserInfo failed: HTTP $httpCode, response: $response");
            return null;
        }

        APIMonitor::logCall('Google OAuth Profile Fetch', true);
        return json_decode($response, true);
    }

    public static function fetchGoogleBusinessLocations($accessToken, $accountIdentifier = null) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';

        $now = time();
        $bypassCache = isset($_GET['force_refresh']) || isset($_POST['force_refresh']) || isset($_GET['select_business']);
        
        // Resolve account identifier if not explicitly passed
        if (empty($accountIdentifier)) {
            $accountIdentifier = $_SESSION['google_connected_user']['email'] 
                ?? ($_SESSION['google_connected_user']['sub'] 
                ?? ($_SESSION['google_connected_user']['google_id'] 
                ?? ($_SESSION['user']['email'] ?? null)));
        }

        global $db;
        $savedKey = $accountIdentifier ? 'gmb_saved_acc_' . md5(strtolower(trim($accountIdentifier))) : null;

        // Check saved persistent account data first (only if non-empty locations exist)
        if (!$bypassCache && $savedKey && $db && method_exists($db, 'getAppSetting')) {
            $savedJson = $db->getAppSetting($savedKey, null);
            if (!empty($savedJson)) {
                $savedData = json_decode($savedJson, true);
                if (!empty($savedData['locations']) && is_array($savedData['locations']) && count($savedData['locations']) > 0) {
                    write_debug_log('OAuth', "Using saved Google Business data for account {$accountIdentifier} (avoiding repeated API call). Total locations: " . count($savedData['locations']));
                    $_SESSION['g_api_cached_locations'] = $savedData['locations'];
                    return $savedData['locations'];
                }
            }
        }

        // Check Session Cache (only if non-empty)
        if (!$bypassCache && !empty($_SESSION['g_api_cached_locations']) && isset($_SESSION['g_api_cache_expires']) && $now < $_SESSION['g_api_cache_expires']) {
            return $_SESSION['g_api_cached_locations'];
        }

        // Clear previous error
        unset($_SESSION['g_api_last_error']);

        // ═══════════════════════════════════════════════════════════════════
        // 600 Hits/Month Limit Gate for Google Business Mgmt API
        // ═══════════════════════════════════════════════════════════════════
        if (!APIMonitor::canMakeGmbCall()) {
            $stats = APIMonitor::getGmbMonthlyStats();
            $limitMsg = "Google Business Management API monthly hit limit reached ({$stats['current_hits']}/{$stats['limit']} hits). Quota will reset on {$stats['next_reset_date']}.";
            $_SESSION['g_api_last_error'] = $limitMsg;
            write_debug_log('Google API Notice', $limitMsg);
            
            // Fallback to any saved data if present
            if (!empty($_SESSION['g_api_cached_locations'])) {
                return $_SESSION['g_api_cached_locations'];
            }
            return [];
        }

        // Validate access token before initiating external request
        if (empty($accessToken) || !is_string($accessToken)) {
            $_SESSION['g_api_last_error'] = "Invalid or missing Google access token.";
            return [];
        }

        $locations = [];
        $accounts = [];
        $apiErrors = [];

        // Helper to format storefront address
        $formatAddress = function($sa) {
            $parts = [];
            if (!empty($sa)) {
                if (!empty($sa['addressLines'])) {
                    $parts = array_merge($parts, (array)$sa['addressLines']);
                }
                if (!empty($sa['locality'])) $parts[] = $sa['locality'];
                if (!empty($sa['administrativeArea'])) $parts[] = $sa['administrativeArea'];
                if (!empty($sa['postalCode'])) $parts[] = $sa['postalCode'];
                if (!empty($sa['regionCode'])) $parts[] = $sa['regionCode'];
            }
            return !empty($parts) ? implode(', ', $parts) : '';
        };

        // ═══════════════════════════════════════════════════════════════════
        // STRATEGY 1: Query My Business Business Information API with wildcard '-'
        // GET https://mybusinessbusinessinformation.googleapis.com/v1/accounts/-/locations
        // Official Google recommended endpoint to list all locations across all accounts & personal profiles
        // ═══════════════════════════════════════════════════════════════════
        $wildcardUrl = 'https://mybusinessbusinessinformation.googleapis.com/v1/accounts/-/locations?readMask=name,title,storefrontAddress,metadata,phoneNumbers,websiteUri&pageSize=100';
        write_debug_log('OAuth', "Initiating fetchGoogleBusinessLocations via wildcard endpoint: $wildcardUrl");

        if (APIMonitor::canMakeGmbCall()) {
            $chW = curl_init();
            curl_setopt($chW, CURLOPT_URL, $wildcardUrl);
            curl_setopt($chW, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chW, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken
            ]);
            curl_setopt($chW, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chW, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chW, CURLOPT_TIMEOUT, 12);
            $wResponse = curl_exec($chW);
            $wHttpCode = curl_getinfo($chW, CURLINFO_HTTP_CODE);
            $wCurlErr = curl_error($chW);
            curl_close($chW);

            write_debug_log('OAuth', "Wildcard accounts/-/locations response code: HTTP $wHttpCode");

            if ($wHttpCode === 200) {
                APIMonitor::recordGmbHit(true, null, $accountIdentifier);
                $wData = json_decode($wResponse, true);
                if (!empty($wData['locations']) && is_array($wData['locations'])) {
                    foreach ($wData['locations'] as $loc) {
                        $rawLocName = $loc['name'] ?? '';
                        $accName = '';
                        if (preg_match('#^(accounts/[^/]+)#', $rawLocName, $m)) {
                            $accName = $m[1];
                        }
                        $locations[] = [
                            'google_location_name' => $rawLocName,
                            'location_name'        => $rawLocName,
                            'business_name'        => $loc['title'] ?? 'Unnamed Location',
                            'address'              => $formatAddress($loc['storefrontAddress'] ?? []),
                            'place_id'             => $loc['metadata']['placeId'] ?? '',
                            'account_name'         => $accName,
                            'phone'                => $loc['phoneNumbers']['primaryPhone'] ?? '',
                            'website'              => $loc['websiteUri'] ?? ''
                        ];
                    }
                }
            } else {
                $wErrText = "HTTP $wHttpCode error";
                if (!empty($wCurlErr)) {
                    $wErrText .= " (Network: $wCurlErr)";
                }
                $wResArr = json_decode($wResponse, true);
                if (isset($wResArr['error']['message'])) {
                    $wErrText = $wResArr['error']['message'];
                }
                if (stripos($wErrText, 'Quota exceeded') !== false || stripos($wErrText, 'RESOURCE_EXHAUSTED') !== false || stripos($wErrText, 'Requests per minute') !== false) {
                    $wErrText = "Google API quota limit exceeded.";
                }
                APIMonitor::recordGmbHit(false, $wErrText, $accountIdentifier);
                $apiErrors[] = $wErrText;
                write_debug_log('OAuth', "Wildcard accounts/-/locations notice: HTTP $wHttpCode - $wErrText", $wResponse);
            }
        } else {
            $apiErrors[] = "Google Business Management API monthly hit limit reached.";
        }

        // ═══════════════════════════════════════════════════════════════════
        // STRATEGY 2: If wildcard found nothing, query My Business Account Management API
        // GET https://mybusinessaccountmanagement.googleapis.com/v1/accounts
        // ═══════════════════════════════════════════════════════════════════
        if (empty($locations) && APIMonitor::canMakeGmbCall()) {
            // Requirement 3: Add pauses between account-level API calls
            usleep(500000);
            $accUrl = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';
            write_debug_log('OAuth', "Initiating fetchGoogleBusinessLocations - Accounts fetch from $accUrl");

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $accUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError = curl_error($ch);
            curl_close($ch);

            write_debug_log('OAuth', "Accounts fetch response code: HTTP $httpCode");

            if ($httpCode === 200) {
                $accountsData = json_decode($response, true);
                if (!empty($accountsData['accounts']) && is_array($accountsData['accounts'])) {
                    $accounts = $accountsData['accounts'];
                    APIMonitor::recordGmbHit(true, null, $accountIdentifier);
                    foreach ($accounts as $accIdx => $account) {
                        if ($accIdx > 0) {
                            // Requirement 3: Add pauses between account-level API calls
                            usleep(500000);
                        }
                        if (!APIMonitor::canMakeGmbCall()) {
                            break;
                        }
                        $accountName = $account['name']; // e.g. "accounts/1111111"
                        $locUrl = 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $accountName . '/locations?readMask=name,title,storefrontAddress,metadata,phoneNumbers,websiteUri&pageSize=100';
                        
                        $ch2 = curl_init();
                        curl_setopt($ch2, CURLOPT_URL, $locUrl);
                        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch2, CURLOPT_HTTPHEADER, [
                            'Authorization: Bearer ' . $accessToken
                        ]);
                        curl_setopt($ch2, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch2, CURLOPT_SSL_VERIFYHOST, 2);
                        curl_setopt($ch2, CURLOPT_TIMEOUT, 10);
                        $locResponse = curl_exec($ch2);
                        $locHttpCode = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
                        curl_close($ch2);

                        APIMonitor::recordGmbHit($locHttpCode === 200, $locHttpCode === 200 ? null : "HTTP $locHttpCode", $accountIdentifier);
                        if ($locHttpCode === 200) {
                            $locData = json_decode($locResponse, true);
                            if (!empty($locData['locations'])) {
                                foreach ($locData['locations'] as $loc) {
                                    $rawLocName = $loc['name'] ?? '';
                                    $fullLocName = (strpos($rawLocName, 'accounts/') === 0) ? $rawLocName : (rtrim($accountName, '/') . '/' . ltrim($rawLocName, '/'));
                                    $locations[] = [
                                        'google_location_name' => $fullLocName,
                                        'location_name'        => $fullLocName,
                                        'business_name'        => $loc['title'] ?? 'Unnamed Location',
                                        'address'              => $formatAddress($loc['storefrontAddress'] ?? []),
                                        'place_id'             => $loc['metadata']['placeId'] ?? '',
                                        'account_name'         => $accountName,
                                        'phone'                => $loc['phoneNumbers']['primaryPhone'] ?? '',
                                        'website'              => $loc['websiteUri'] ?? ''
                                    ];
                                }
                            }
                        } else {
                            $locErrText = "HTTP $locHttpCode";
                            $locResArr = json_decode($locResponse, true);
                            if (isset($locResArr['error']['message'])) {
                                $locErrText = $locResArr['error']['message'];
                            }
                            $apiErrors[] = "Account {$accountName} locations: " . $locErrText;
                        }
                    }
                }
            } else {
                $accErrText = "HTTP $httpCode";
                if (!empty($curlError)) {
                    $accErrText .= " (Network: $curlError)";
                }
                $accResArr = json_decode($response, true);
                if (isset($accResArr['error']['message'])) {
                    $accErrText = $accResArr['error']['message'];
                }
                if (stripos($accErrText, 'Quota exceeded') !== false || stripos($accErrText, 'RESOURCE_EXHAUSTED') !== false || stripos($accErrText, 'Requests per minute') !== false) {
                    $accErrText = "Google API quota limit exceeded.";
                }
                $apiErrors[] = $accErrText;
            }
        }

        // ═══════════════════════════════════════════════════════════════════
        // STRATEGY 3: Legacy Google My Business v4 endpoint fallback
        // ═══════════════════════════════════════════════════════════════════
        if (empty($locations) && APIMonitor::canMakeGmbCall()) {
            // Requirement 3: Add pauses between account-level API calls
            usleep(500000);
            $v4Url = 'https://mybusiness.googleapis.com/v4/accounts';
            $ch4 = curl_init();
            curl_setopt($ch4, CURLOPT_URL, $v4Url);
            curl_setopt($ch4, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch4, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
            curl_setopt($ch4, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch4, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch4, CURLOPT_TIMEOUT, 10);
            $v4Resp = curl_exec($ch4);
            $v4Code = curl_getinfo($ch4, CURLINFO_HTTP_CODE);
            curl_close($ch4);

            if ($v4Code === 200) {
                $v4Data = json_decode($v4Resp, true);
                if (!empty($v4Data['accounts'])) {
                    APIMonitor::recordGmbHit(true, null, $accountIdentifier);
                    foreach ($v4Data['accounts'] as $accIdx => $acc) {
                        if ($accIdx > 0) {
                            // Requirement 3: Add pauses between account-level API calls
                            usleep(500000);
                        }
                        if (!APIMonitor::canMakeGmbCall()) {
                            break;
                        }
                        $accName = $acc['name']; // e.g. "accounts/12345"
                        $v4LocUrl = "https://mybusiness.googleapis.com/v4/{$accName}/locations";
                        $ch4l = curl_init();
                        curl_setopt($ch4l, CURLOPT_URL, $v4LocUrl);
                        curl_setopt($ch4l, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch4l, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
                        curl_setopt($ch4l, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch4l, CURLOPT_SSL_VERIFYHOST, 2);
                        curl_setopt($ch4l, CURLOPT_TIMEOUT, 10);
                        $v4LocResp = curl_exec($ch4l);
                        $v4LocCode = curl_getinfo($ch4l, CURLINFO_HTTP_CODE);
                        curl_close($ch4l);

                        APIMonitor::recordGmbHit($v4LocCode === 200, $v4LocCode === 200 ? null : "HTTP $v4LocCode", $accountIdentifier);
                        if ($v4LocCode === 200) {
                            $v4LocData = json_decode($v4LocResp, true);
                            if (!empty($v4LocData['locations'])) {
                                foreach ($v4LocData['locations'] as $loc) {
                                    $locName = $loc['name'] ?? '';
                                    $locations[] = [
                                        'google_location_name' => $locName,
                                        'location_name'        => $locName,
                                        'business_name'        => $loc['locationName'] ?? ($loc['title'] ?? 'Unnamed Location'),
                                        'address'              => $formatAddress($loc['address'] ?? []),
                                        'place_id'             => $loc['locationKey']['placeId'] ?? '',
                                        'account_name'         => $accName
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        // Process outcomes
        if (!empty($locations)) {
            // Deduplicate locations by google_location_name or place_id
            $unique = [];
            $seen = [];
            foreach ($locations as $l) {
                $idKey = !empty($l['google_location_name']) ? $l['google_location_name'] : $l['place_id'];
                if (!empty($idKey) && !isset($seen[$idKey])) {
                    $seen[$idKey] = true;
                    $unique[] = $l;
                } elseif (empty($idKey)) {
                    $unique[] = $l;
                }
            }
            $locations = $unique;

            $_SESSION['g_api_cached_locations'] = $locations;
            $_SESSION['g_api_cache_expires'] = $now + 3600;
            unset($_SESSION['g_api_last_error']);
            unset($_SESSION['g_api_cooldown_until']);

            if ($db && method_exists($db, 'saveAppSetting') && $savedKey) {
                $savePayload = [
                    'account_identifier' => $accountIdentifier,
                    'accounts'           => $accounts,
                    'locations'          => $locations,
                    'saved_at'           => date('Y-m-d H:i:s')
                ];
                $db->saveAppSetting($savedKey, json_encode($savePayload, JSON_UNESCAPED_UNICODE));
                write_debug_log('OAuth', "Saved Google Business data for account {$accountIdentifier}. Found " . count($locations) . " location(s).");
            }

            return $locations;
        }

        // No locations discovered: identify specific cause
        if (!empty($apiErrors)) {
            $hasQuota = false;
            foreach ($apiErrors as $ae) {
                if (stripos($ae, 'quota limit exceeded') !== false || stripos($ae, 'Quota exceeded') !== false || stripos($ae, 'RESOURCE_EXHAUSTED') !== false) {
                    $hasQuota = true;
                    break;
                }
            }
            if ($hasQuota) {
                $_SESSION['g_api_last_error'] = "Google API quota limit exceeded.";
            } else {
                $_SESSION['g_api_last_error'] = implode(' | ', array_unique($apiErrors));
            }
        } else {
            $_SESSION['g_api_last_error'] = "No Google Business Profile locations found for this account. Ensure that " . ($accountIdentifier ?: "your connected Gmail") . " has Owner or Manager permissions on your Google Business Profile.";
        }

        write_debug_log('Google API Notice', "fetchGoogleBusinessLocations returned 0 locations for {$accountIdentifier}. Error details: " . ($_SESSION['g_api_last_error'] ?? 'None'));

        return [];
    }

    public static function getOrRefreshAccessToken($business) {
        global $db, $config;
        if (empty($business['google_access_token'])) {
            return null;
        }
        // If not expired yet (with a 60-second buffer)
        if ($business['google_token_expires'] > time() + 60) {
            return $business['google_access_token'];
        }
        // It's expired, try to refresh it using the refresh token
        if (empty($business['google_refresh_token'])) {
            write_debug_log('OAuth', "Access token expired and no refresh token found for place ID: " . $business['place_id']);
            return null;
        }
        
        $url = 'https://oauth2.googleapis.com/token';
        $postFields = [
            'client_id' => $config['google']['oauth_client_id'],
            'client_secret' => $config['google']['oauth_client_secret'],
            'refresh_token' => $business['google_refresh_token'],
            'grant_type' => 'refresh_token'
        ];
        
        // Redact secrets
        $logFields = $postFields;
        $logFields['client_secret'] = 'REDACTED';
        write_debug_log('OAuth', "Refreshing Access Token. Request payload:", $logFields);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postFields));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        write_debug_log('OAuth', "Refresh token request response code: HTTP $httpCode", $response);

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        if ($httpCode === 200) {
            $data = json_decode($response, true);
            if (!empty($data['access_token'])) {
                $newToken = $data['access_token'];
                $expiresIn = isset($data['expires_in']) ? (int)$data['expires_in'] : 3600;
                $db->updateBusiness($business['place_id'], [
                    'google_access_token' => $newToken,
                    'google_token_expires' => time() + $expiresIn
                ]);
                APIMonitor::logCall('Google OAuth Token Refresh', true);
                return $newToken;
            }
        }
        $err = "HTTP Code $httpCode";
        $resArr = json_decode($response, true);
        if (isset($resArr['error_description'])) $err = $resArr['error_description'];
        elseif (isset($resArr['error'])) $err = $resArr['error'];
        APIMonitor::logCall('Google OAuth Token Refresh', false, $err);
        error_log("Failed to refresh Google Access Token: HTTP $httpCode, response: $response");
        return null;
    }
}
