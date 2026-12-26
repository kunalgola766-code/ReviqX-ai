<?php
require_once __DIR__.'/../security/security_helper.php';

final class GmailVerification
{
    private const SENDER = 'kunalgola766@gmail.com';
    private const EXPIRY = 600;
    private const COOLDOWN = 60;
    private const FAILURE = 'We could not send a verification code. Please try again later.';

    private static function password(): string
    {
        $secret = getenv('REVIQX_GMAIL_APP_PASSWORD');
        if (!$secret) {
            $file = getenv('REVIQX_GMAIL_PASSWORD_FILE');
            if (!$file && PHP_OS_FAMILY === 'Windows' && getenv('LOCALAPPDATA')) {
                $file = getenv('LOCALAPPDATA').'/ReviqxAI/gmail.password';
            }
            if ($file && is_readable($file)) $secret = file_get_contents($file);
        }
        return preg_replace('/\s+/', '', (string)$secret);
    }

    // Direct SMTP avoids storing codes or SMTP transcripts in the mail log.
    public static function deliver(string $email, string $code, bool $recovery = false): bool
    {
        $password = self::password();
        if (strlen($password) !== 16 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || preg_match('/[\r\n]/', $email) || !function_exists('curl_init')) return false;
        $purpose = $recovery ? 'password reset' : 'login';
        $message = implode("\r\n", [
            'From: ReviqX AI <'.self::SENDER.'>',
            'To: <'.$email.'>',
            'Subject: Your ReviqX AI '.$purpose.' code',
            'Date: '.date('r'),
            'Message-ID: <'.bin2hex(random_bytes(16)).'@reviqxai.com>',
            'Content-Type: text/plain; charset=UTF-8',
            '',
            'Your ReviqX AI '.$purpose.' code is '.$code.'.',
            'It expires in 10 minutes. Never share this code.',
            'If you did not request it, ignore this email.',
            ''
        ]);
        $stream = fopen('php://memory', 'w+');
        fwrite($stream, $message);
        rewind($stream);
        $smtp = curl_init('smtps://smtp.gmail.com:465');
        try {
            curl_setopt_array($smtp, [
                CURLOPT_USERNAME => self::SENDER,
                CURLOPT_PASSWORD => $password,
                CURLOPT_MAIL_FROM => '<'.self::SENDER.'>',
                CURLOPT_MAIL_RCPT => ['<'.$email.'>'],
                CURLOPT_UPLOAD => true,
                CURLOPT_INFILE => $stream,
                CURLOPT_INFILESIZE => strlen($message),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_CONNECTTIMEOUT => 8,
                CURLOPT_TIMEOUT => 20,
            ]);
            if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
                curl_setopt($smtp, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
            }
            if (curl_exec($smtp) === false) {
                error_log('Gmail verification delivery failed, cURL error '.curl_errno($smtp));
                return false;
            }
            return curl_getinfo($smtp, CURLINFO_RESPONSE_CODE) === 250;
        } finally {
            fclose($stream);
            curl_close($smtp);
        }
    }

    private static function fingerprint(array $user): string
    {
        return hash('sha256', json_encode([
            $user['id'], $user['email'], $user['role'], $user['status'], $user['password'] ?? ''
        ], JSON_THROW_ON_ERROR));
    }

    public static function begin(array $user): array
    {
        if (($user['role'] ?? '') === 'admin' && !SuperAdminAccess::isAuthorizedUser($user)) {
            return ['success'=>false, 'error'=>'Account unavailable.'];
        }
        session_regenerate_id(true);
        unset($_SESSION['user'], $_SESSION['active_business_id'], $_SESSION['login_challenge']);
        $_SESSION['login_challenge'] = [
            'id'=>(int)$user['id'], 'fingerprint'=>self::fingerprint($user),
            'email'=>$user['email'], 'started'=>time(), 'attempts'=>0, 'sent'=>0
        ];
        return self::send();
    }

    public static function pending(): bool
    {
        $challenge = $_SESSION['login_challenge'] ?? null;
        if (!$challenge || time() - $challenge['started'] >= self::EXPIRY) {
            unset($_SESSION['login_challenge']);
            return false;
        }
        return true;
    }

    public static function send(): array
    {
        if (!self::pending()) return ['success'=>false,'error'=>'Sign in again to request a new code.'];
        $challenge = &$_SESSION['login_challenge'];
        if (time() - $challenge['sent'] < self::COOLDOWN) {
            return ['success'=>false,'error'=>'Wait 60 seconds between requests.'];
        }
        if (!SecurityHelper::checkRateLimit('gmail_login', 10, 900)
            || !SecurityHelper::checkRateLimit('gmail_login_'.$challenge['id'], 4, 900)) {
            return ['success'=>false,'error'=>'Too many requests. Try again in 15 minutes.'];
        }
        $challenge['sent'] = time();
        unset($challenge['hash']);
        $code = (string)random_int(100000, 999999);
        if (!self::deliver($challenge['email'], $code)) {
            return ['success'=>false,'error'=>self::FAILURE];
        }
        $challenge['hash'] = password_hash($code, PASSWORD_DEFAULT);
        $challenge['started'] = time();
        return ['success'=>true, 'verification_required'=>true];
    }

    public static function verify(string $code): array
    {
        global $db;
        if (!self::pending()) return ['success'=>false,'error'=>'Your code expired. Sign in again.'];
        $challenge = &$_SESSION['login_challenge'];
        if (!isset($challenge['hash'])) return ['success'=>false,'error'=>self::FAILURE];
        if (!SecurityHelper::checkRateLimit('gmail_verify_'.$challenge['id'], 10, 900)) {
            return ['success'=>false,'error'=>'Too many attempts. Try again in 15 minutes.'];
        }
        if (!preg_match('/^\d{6}$/D', $code) || !password_verify($code, $challenge['hash'])) {
            if (++$challenge['attempts'] >= 5) {
                unset($_SESSION['login_challenge']);
                return ['success'=>false,'error'=>'Too many incorrect codes. Sign in again.'];
            }
            return ['success'=>false,'error'=>'Incorrect code. Check your latest email.'];
        }
        $verified = $challenge;
        unset($_SESSION['login_challenge']);
        $user = $db->getUserById($verified['id']);
        if (!$user || !hash_equals($verified['fingerprint'], self::fingerprint($user))
            || ($user['role'] === 'admin' && !SuperAdminAccess::isAuthorizedUser($user))) {
            return ['success'=>false,'error'=>'Account details changed. Sign in again.'];
        }
        $db->updateUserLastLogin($user['id']);
        BruteForceLockout::recordSuccess($user['email'], BruteForceLockout::getClientIp(), $db);
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id'=>$user['id'], 'email'=>$user['email'], 'name'=>$user['name'], 'role'=>$user['role'],
            'onboarding_completed'=>(int)($user['onboarding_completed'] ?? 0)
        ];
        return ['success'=>true];
    }
}
