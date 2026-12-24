<?php
/**
 * License Validation Helper Class (Phase 14)
 */

if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

if (!defined('SCRIPT_ID')) {
    define('SCRIPT_ID', 'review-flow-ai-2025');
}
if (!defined('SCRIPT_SLUG')) {
    define('SCRIPT_SLUG', 'review-flow-ai');
}

class LicenseHelper {
    
    /**
     * Normalize the domain by keeping only the scheme and host, converting to lowercase
     */
    public static function getNormalizedDomain(string $url): string {
        if ($url !== '' && strpos($url, '://') === false) {
            $url = 'http://' . $url;
        }
        $parsed = parse_url($url);
        $scheme = !empty($parsed['scheme']) ? $parsed['scheme'] : 'http';
        $host = !empty($parsed['host']) ? $parsed['host'] : 'localhost';
        return strtolower($scheme . '://' . $host);
    }

    /**
     * Internal safe debug logger wrapper compatible with write_debug_log / log_debug.
     */
    private static function logMessage(string $level, string $message, $context = null): void {
        if (function_exists('log_debug')) {
            log_debug('system', 'LicenseHelper::verify', $level, $message, $context);
        } elseif (function_exists('write_debug_log')) {
            write_debug_log('LICENSE', "[{$level}] {$message}", $context);
        }
    }

    /**
     * Send validation request to licensing server
     */
    public static function verify(string $licenseKey, string $domain): array {
        $scriptId   = defined('SCRIPT_ID') ? SCRIPT_ID : 'review-flow-ai-2025';
        $scriptSlug = defined('SCRIPT_SLUG') ? SCRIPT_SLUG : 'review-flow-ai';
        
        $url = 'https://licence.lovable.app/api/public/script/install';
        
        $postData = [
            'script_id'   => $scriptId,
            'slug'        => $scriptSlug,
            'license_key' => $licenseKey,
            'domain'      => $domain
        ];
        
        self::logMessage('info', "Sending license verification for key: " . substr($licenseKey, 0, 8) . "... to License Server", [
            'script_id' => $scriptId,
            'slug'      => $scriptSlug,
            'domain'    => $domain
        ]);
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); // Ignore local SSL checks
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        
        $response = curl_exec($ch);
        $err = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($response === false || !empty($err)) {
            $msg = "Network/Server Connection Error: " . ($err ?: "HTTP Code " . $httpCode);
            self::logMessage('error', $msg);
            return [
                'success' => false,
                'message' => $msg
            ];
        }
        
        $data = json_decode($response, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $msg = "Invalid Response from licensing server.";
            self::logMessage('error', $msg, ['raw' => $response]);
            return [
                'success' => false,
                'message' => $msg
            ];
        }
        
        // If API explicitly returns success or custom statuses
        $status = $data['status'] ?? '';
        $message = $data['message'] ?? 'Unknown response from server.';
        
        if (isset($data['success']) && $data['success'] === true) {
            return [
                'success'   => true,
                'signature' => $data['signature'] ?? '',
                'status'    => !empty($status) ? $status : 'active',
                'message'   => $message
            ];
        }
        
        // Map common licensing errors
        $errorMsg = $message;
        if (stripos($message, 'invalid') !== false || $status === 'invalid') {
            $errorMsg = "Invalid License Key.";
        } elseif (stripos($message, 'not found') !== false) {
            $errorMsg = "Script Not Found on licensing server.";
        } elseif (stripos($message, 'already used') !== false || stripos($message, 'another domain') !== false) {
            $errorMsg = "License Already Used on another domain.";
        } elseif (stripos($message, 'suspended') !== false || $status === 'suspended') {
            $errorMsg = "Suspended License.";
        } elseif (stripos($message, 'revoked') !== false || $status === 'revoked') {
            $errorMsg = "Revoked License.";
        }
        
        return [
            'success' => false,
            'message' => $errorMsg,
            'status'  => $status ?: 'invalid'
        ];
    }
}
