<?php
/**
 * honeypot.php
 * Lightweight honeypot and bot protection system.
 */

class Honeypot {
    
    public static function getHoneypotFieldName() {
        return 'middle_name_field';
    }

    public static function renderField($formName) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION[$formName . '_load_time'] = time();
        
        $fieldName = self::getHoneypotFieldName();
        return '<div style="display:none !important; position:absolute; left:-9999px;" aria-hidden="true">' .
               '<label for="' . $fieldName . '">Do not fill this field</label>' .
               '<input type="text" id="' . $fieldName . '" name="' . $fieldName . '" value="" tabindex="-1" autocomplete="off">' .
               '</div>';
    }

    public static function validate($formName, $postData, $db = null) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';

        // 1. Bot User Agent Check
        $badAgents = ['scrapy', 'pycurl', 'headless', 'python', 'curl', 'wget', 'httpclient', 'postman'];
        foreach ($badAgents as $agent) {
            if (stripos($userAgent, $agent) !== false) {
                self::logAttempt($db, 'Bot User Agent', $ip, $userAgent);
                return ['valid' => false, 'error' => 'Verification failed.'];
            }
        }

        // 2. Persistent IP + Session throttling check (Max 15 requests per 60 seconds per IP)
        if (class_exists('SecurityHelper') && !SecurityHelper::checkRateLimit('form_' . $formName, 15, 60)) {
            self::logAttempt($db, 'Request Throttling Limit Exceeded', $ip, $userAgent);
            return ['valid' => false, 'error' => 'Too many requests. Please wait a moment.'];
        }

        // 3. Honeypot Field Check
        $honeyField = self::getHoneypotFieldName();
        if (!empty($postData[$honeyField])) {
            self::logAttempt($db, 'Honeypot field filled', $ip, $userAgent, ['field_value' => $postData[$honeyField]]);
            return ['valid' => false, 'error' => 'Verification failed.'];
        }

        // 4. Minimum time check (must take at least 2 seconds to fill out the form)
        $loadTime = $_SESSION[$formName . '_load_time'] ?? null;
        if ($loadTime !== null) {
            $diff = time() - $loadTime;
            if ($diff < 2) { // 2 seconds threshold
                self::logAttempt($db, 'Form submitted too fast', $ip, $userAgent, ['seconds' => $diff]);
                return ['valid' => false, 'error' => 'Verification failed. Please try again.'];
            }
        }

        return ['valid' => true];
    }

    /**
     * Render a self-contained cryptographic Math CAPTCHA for public forms.
     */
    public static function renderCaptcha($formKey = 'default', $label = 'Security Verification') {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $a = random_int(1, 9);
        $b = random_int(1, 9);
        $nonce = bin2hex(random_bytes(8));
        $secret = $_SESSION['rf_csrf_token'] ?? (__DIR__ . session_id());
        $_SESSION['rf_captcha'][$formKey] = [
            'hash' => hash_hmac('sha256', (string)($a + $b) . '|' . $nonce, (string)$secret),
            'nonce' => $nonce,
            'exp' => time() + 900
        ];

        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $safeKey = htmlspecialchars($formKey, ENT_QUOTES, 'UTF-8');
        $inputId = 'rf_captcha_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $formKey);

        return '<div class="rf-captcha-wrap" style="margin:0.85rem 0;padding:0.7rem 0.85rem;border:1.5px solid #E2E8F0;border-radius:10px;background:#F8FAFC;display:flex;align-items:center;justify-content:space-between;gap:0.75rem;flex-wrap:wrap;">' .
               '<label for="' . $inputId . '" style="margin:0;font-size:0.82rem;font-weight:700;color:#1E293B;display:flex;align-items:center;gap:0.45rem;">' .
               '<i class="fa-solid fa-shield-halved" style="color:#34A853;"></i> ' . $safeLabel . ': What is <strong>' . $a . ' + ' . $b . '</strong>?' .
               '</label>' .
               '<input type="hidden" name="rf_captcha_key" value="' . $safeKey . '">' .
               '<input type="number" id="' . $inputId . '" name="rf_captcha_answer" inputmode="numeric" autocomplete="off" required placeholder="Answer" ' .
               'style="width:88px;padding:0.45rem 0.65rem;border:1.5px solid #CBD5E1;border-radius:8px;font-size:0.88rem;font-weight:700;text-align:center;background:#FFFFFF;color:#0F172A;outline:none;">' .
               '</div>';
    }

    /**
     * Validate CAPTCHA challenge answer on form submission.
     */
    public static function validateCaptcha($formKey = 'default', $postData = null, $db = null) {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
        $data = is_array($postData) ? $postData : $_POST;
        $answer = trim((string)($data['rf_captcha_answer'] ?? ''));
        $stored = $_SESSION['rf_captcha'][$formKey] ?? null;

        if (!$stored || empty($stored['hash']) || empty($stored['nonce']) || time() > (int)($stored['exp'] ?? 0)) {
            return ['valid' => false, 'error' => 'Security verification expired. Please try again.'];
        }

        $secret = $_SESSION['rf_csrf_token'] ?? (__DIR__ . session_id());
        $expected = hash_hmac('sha256', $answer . '|' . $stored['nonce'], (string)$secret);
        unset($_SESSION['rf_captcha'][$formKey]);

        if ($answer === '' || !hash_equals($stored['hash'], $expected)) {
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
            self::logAttempt($db, 'Invalid CAPTCHA answer', $ip, $ua, ['form' => $formKey]);
            return ['valid' => false, 'error' => 'Incorrect security verification answer. Please try again.'];
        }
        return ['valid' => true];
    }

    private static function logAttempt($db, $reason, $ip, $userAgent, $details = []) {
        if ($db) {
            try {
                $db->logDebug('Security Block', "Spam attempt blocked: {$reason}", array_merge([
                    'ip' => $ip,
                    'user_agent' => $userAgent
                ], $details));
            } catch (Exception $e) {
                // Ignore log save errors
            }
        }
    }
}
