<?php
/**
 * mail_manager.php
 * Mail manager class to centralize mail sending, templates, substitution and logging.
 * Supports SMTP configuration stored in the database (Admin -> Mails -> SMTP Settings).
 */

// Prevent direct script execution
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

class MailManager {

    /**
     * Load SMTP settings from database.
     * Returns array with smtp_host, smtp_port, smtp_user, smtp_pass, smtp_encryption, smtp_from_name, smtp_from_email
     */
    public static function getSmtpSettings() {
        global $db;
        if (!$db) return [];
        $keys = ['smtp_host', 'smtp_port', 'smtp_user', 'smtp_pass', 'smtp_encryption', 'smtp_from_name', 'smtp_from_email'];
        $settings = [];
        foreach ($keys as $key) {
            $settings[$key] = $db->getAppSetting($key, '');
        }
        return $settings;
    }

    /**
     * Attempt SMTP-based delivery using PHP ini configuration.
     * Note: Full SMTP auth requires a sendmail wrapper or PHPMailer; this sets PHP's built-in SMTP ini values.
     */
    private static function sendSmtp($toEmail, $subject, $bodyHtml, $smtp, &$smtpTranscript = "") {
        $host       = $smtp['smtp_host'];
        $port       = (int)($smtp['smtp_port'] ?: 587);
        $user       = $smtp['smtp_user'];
        $pass       = $smtp['smtp_pass'];
        $encryption = $smtp['smtp_encryption']; // 'tls', 'ssl', 'none'
        $fromName   = !empty($smtp['smtp_from_name']) ? $smtp['smtp_from_name'] : 'Reviqx AI';
        $fromEmail  = !empty($smtp['smtp_from_email']) ? $smtp['smtp_from_email'] : $user;

        if (empty($host)) {
            $smtpTranscript .= "Error: SMTP Host is not configured.\r\n";
            throw new Exception("SMTP Host is not configured.");
        }

        // Determine socket protocol prefix
        $socketHost = $host;
        if (strtolower($encryption) === 'ssl') {
            $socketHost = 'ssl://' . $host;
        }

        $smtpTranscript .= "C: CONNECT {$socketHost}:{$port}\r\n";
        $socket = @fsockopen($socketHost, $port, $errno, $errstr, 15);
        if (!$socket) {
            $smtpTranscript .= "S: Connection failed: $errstr ($errno)\r\n";
            throw new Exception("Connection failed: $errstr ($errno)");
        }

        $getResponse = function($socket) use (&$smtpTranscript) {
            $response = "";
            while (($line = fgets($socket, 512)) !== false) {
                $response .= $line;
                if (substr($line, 3, 1) === ' ') {
                    break;
                }
            }
            $smtpTranscript .= "S: " . $response;
            return $response;
        };

        $sendCommand = function($socket, $cmd, $isSensitive = false) use ($getResponse, &$smtpTranscript) {
            if ($isSensitive) {
                $smtpTranscript .= "C: [REDACTED]\r\n";
            } else {
                $smtpTranscript .= "C: " . $cmd . "\r\n";
            }
            fputs($socket, $cmd . "\r\n");
            return $getResponse($socket);
        };

        $response = $getResponse($socket); // Read greeting
        if (substr($response, 0, 3) !== '220') {
            fclose($socket);
            throw new Exception("Server greeting failed: " . trim($response));
        }

        // EHLO
        $response = $sendCommand($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
        if (substr($response, 0, 3) !== '250') {
            fclose($socket);
            throw new Exception("EHLO failed: " . trim($response));
        }

        // STARTTLS negotiation if encryption is TLS
        if (strtolower($encryption) === 'tls') {
            $response = $sendCommand($socket, "STARTTLS");
            if (substr($response, 0, 3) !== '220') {
                fclose($socket);
                throw new Exception("STARTTLS failed: " . trim($response));
            }
            
            // Enable crypto on stream
            $cryptoMethod = STREAM_CRYPTO_METHOD_TLS_CLIENT;
            if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
                $cryptoMethod = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_1_CLIENT;
            }
            if (!@stream_socket_enable_crypto($socket, true, $cryptoMethod)) {
                fclose($socket);
                $smtpTranscript .= "System: Failed to enable TLS encryption on socket.\r\n";
                throw new Exception("Failed to enable TLS encryption on socket.");
            }

            // Resend EHLO
            $response = $sendCommand($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?? 'localhost'));
            if (substr($response, 0, 3) !== '250') {
                fclose($socket);
                throw new Exception("EHLO after TLS failed: " . trim($response));
            }
        }

        // Authentication if credentials are set
        if (!empty($user) && !empty($pass)) {
            $response = $sendCommand($socket, "AUTH LOGIN");
            if (substr($response, 0, 3) !== '334') {
                fclose($socket);
                throw new Exception("AUTH LOGIN failed: " . trim($response));
            }
            $response = $sendCommand($socket, base64_encode($user), true);
            if (substr($response, 0, 3) !== '334') {
                fclose($socket);
                throw new Exception("Username base64 auth failed: " . trim($response));
            }
            $response = $sendCommand($socket, base64_encode($pass), true);
            if (substr($response, 0, 3) !== '235') {
                fclose($socket);
                throw new Exception("Password base64 auth failed: " . trim($response));
            }
        }

        // MAIL FROM
        $response = $sendCommand($socket, "MAIL FROM:<" . $fromEmail . ">");
        if (substr($response, 0, 3) !== '250') {
            fclose($socket);
            throw new Exception("MAIL FROM failed: " . trim($response));
        }

        // RCPT TO
        $response = $sendCommand($socket, "RCPT TO:<" . $toEmail . ">");
        if (substr($response, 0, 3) !== '250' && substr($response, 0, 3) !== '251') {
            fclose($socket);
            throw new Exception("RCPT TO failed: " . trim($response));
        }

        // DATA
        $response = $sendCommand($socket, "DATA");
        if (substr($response, 0, 3) !== '354') {
            fclose($socket);
            throw new Exception("DATA command failed: " . trim($response));
        }

        // Headers
        $fromHeader = '"' . addslashes($fromName) . '" <' . $fromEmail . '>';
        $msgId      = '<' . time() . '.' . mt_rand() . '@' . ($_SERVER['SERVER_NAME'] ?? 'localhost') . '>';

        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        $headers .= "From: {$fromHeader}\r\n";
        $headers .= "To: <{$toEmail}>\r\n";
        $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
        $headers .= "Date: " . date('r') . "\r\n";
        $headers .= "Message-ID: {$msgId}\r\n";
        $headers .= "X-Mailer: ReviqxAI/1.0\r\n\r\n";

        // Write content
        fputs($socket, $headers . $bodyHtml . "\r\n.\r\n");
        $smtpTranscript .= "C: [Headers & Body Content]\r\nC: .\r\n";
        $response = $getResponse($socket);
        if (substr($response, 0, 3) !== '250') {
            fclose($socket);
            throw new Exception("Sending message data failed: " . trim($response));
        }

        // QUIT
        $sendCommand($socket, "QUIT");
        fclose($socket);

        return true;
    }

    /**
     * Send email using a template.
     *
     * @param string $toEmail       Recipient email address
     * @param string $templateType  Type of the template (welcome, payment, reminder)
     * @param array  $variables     Key-value pairs for variable substitution
     * @return array Array with success status and error message
     */
    public static function send($toEmail, $templateType, $variables = []) {
        global $db, $config;

        try {
            if (!$db) {
                throw new Exception("Database connection is not initialized.");
            }

            // 1. Fetch template from database (with fallback to default SaaS templates)
            $template = $db->getMailTemplate($templateType);
            if (!$template) {
                require_once __DIR__ . '/mail_templates_data.php';
                $defs = MailTemplatesData::getDefaultTemplates();
                if (isset($defs[$templateType])) {
                    $template = [
                        'subject' => $defs[$templateType]['subject'],
                        'body_html' => $defs[$templateType]['body_html']
                    ];
                } else {
                    throw new Exception("Mail template '$templateType' not found in database.");
                }
            }

            $subject  = $template['subject'];
            $bodyHtml = $template['body_html'];

            // 2. Add global application variables automatically
            $variables['app_name'] = isset($config['app_name']) ? $config['app_name'] : 'Reviqx AI';
            $variables['app_url']  = isset($config['app_url'])  ? $config['app_url']  : '';

            // 3. Perform variable substitution
            foreach ($variables as $key => $value) {
                $valStr   = is_array($value) || is_object($value) ? json_encode($value) : (string)$value;
                $subject  = str_replace('{{' . $key . '}}', $valStr, $subject);
                $bodyHtml = str_replace('{{' . $key . '}}', $valStr, $bodyHtml);
            }

            // 4. Load SMTP settings
            $smtp     = self::getSmtpSettings();
            $hasSmtp  = !empty($smtp['smtp_host']);

            $sent         = false;
            $errorMessage = null;
            $smtpTranscript = "";

            if ($hasSmtp) {
                try {
                    $sent = self::sendSmtp($toEmail, $subject, $bodyHtml, $smtp, $smtpTranscript);
                    if (!$sent) {
                        $errorMessage = "SMTP send failed. Unknown error.";
                    }
                } catch (Exception $smtpEx) {
                    $sent = false;
                    $errorMessage = "SMTP connection/auth failed: " . $smtpEx->getMessage();
                }
            } else {
                // Fall back to native PHP mail()
                $fromName  = isset($config['app_name']) ? $config['app_name'] : 'Reviqx AI';
                $hostDomain = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
                $fromEmail = 'no-reply@' . $hostDomain;
                $headers   = "MIME-Version: 1.0\r\n";
                $headers  .= "Content-type:text/html;charset=UTF-8\r\n";
                $headers  .= "From: \"{$fromName}\" <{$fromEmail}>\r\n";
                $sent = @mail($toEmail, $subject, $bodyHtml, $headers);
                if (!$sent) {
                    $errorMessage = "PHP mail() returned false. Configure SMTP in Admin \u2192 Mails \u2192 SMTP Settings.";
                }
                $smtpTranscript = "PHP native mail() fallback used.";
            }

            $status = $sent ? 'sent' : 'failed';

            // 5. Log the email in database
            $db->saveMailLog($templateType, $toEmail, $subject, $status, $errorMessage, $smtpTranscript);

            write_debug_log('Mail', "Sent mail of type '$templateType' to $toEmail. Status: $status", [
                'subject' => $subject,
                'error'   => $errorMessage,
                'smtp'    => $hasSmtp ? 'configured' : 'native mail()'
            ]);

            return [
                'success' => $sent,
                'error'   => $errorMessage,
                'subject' => $subject,
                'body'    => $bodyHtml,
                'transcript' => $smtpTranscript
            ];

        } catch (Exception $e) {
            write_debug_log('Mail Error', "Exception in MailManager: " . $e->getMessage());
            if ($db) {
                try {
                    $db->saveMailLog($templateType, $toEmail, "Failed: " . $templateType, 'failed', $e->getMessage(), isset($smtpTranscript) ? $smtpTranscript : null);
                } catch (Exception $dbEx) {
                    error_log("Failed to write fail log to DB: " . $dbEx->getMessage());
                }
            }
            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'transcript' => isset($smtpTranscript) ? $smtpTranscript : null
            ];
        }
    }

    /**
     * Send custom email directly without template database query.
     * Useful for system alerts and custom direct notifications.
     */
    public static function sendDirect($toEmail, $subject, $bodyHtml, $variables = [], $logType = 'direct') {
        global $db, $config;

        try {
            // 1. Add global application variables automatically
            $variables['app_name'] = isset($config['app_name']) ? $config['app_name'] : 'Reviqx AI';
            $variables['app_url']  = isset($config['app_url'])  ? $config['app_url']  : '';

            // 2. Perform variable substitution
            foreach ($variables as $key => $value) {
                $valStr   = is_array($value) || is_object($value) ? json_encode($value) : (string)$value;
                $subject  = str_replace('{{' . $key . '}}', $valStr, $subject);
                $bodyHtml = str_replace('{{' . $key . '}}', $valStr, $bodyHtml);
            }

            // 3. Load SMTP settings
            $smtp     = self::getSmtpSettings();
            $hasSmtp  = !empty($smtp['smtp_host']);

            $sent         = false;
            $errorMessage = null;
            $smtpTranscript = "";

            if ($hasSmtp) {
                try {
                    $sent = self::sendSmtp($toEmail, $subject, $bodyHtml, $smtp, $smtpTranscript);
                    if (!$sent) {
                        $errorMessage = "SMTP send failed. Unknown error.";
                    }
                } catch (Exception $smtpEx) {
                    $sent = false;
                    $errorMessage = "SMTP connection/auth failed: " . $smtpEx->getMessage();
                }
            } else {
                // Fall back to native PHP mail()
                $fromName  = isset($config['app_name']) ? $config['app_name'] : 'Reviqx AI';
                $hostDomain = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
                $fromEmail = 'no-reply@' . $hostDomain;
                $headers   = "MIME-Version: 1.0\r\n";
                $headers  .= "Content-type:text/html;charset=UTF-8\r\n";
                $headers  .= "From: \"{$fromName}\" <{$fromEmail}>\r\n";
                $sent = @mail($toEmail, $subject, $bodyHtml, $headers);
                if (!$sent) {
                    $errorMessage = "PHP mail() returned false. Configure SMTP in Admin → Mails → SMTP Settings.";
                }
                $smtpTranscript = "PHP native mail() fallback used.";
            }

            $status = $sent ? 'sent' : 'failed';

            // 4. Log the email in database
            if ($db) {
                $db->saveMailLog($logType, $toEmail, $subject, $status, $errorMessage, $smtpTranscript);
            }

            write_debug_log('Mail', "Sent direct mail ($logType) to $toEmail. Status: $status", [
                'subject' => $subject,
                'error'   => $errorMessage,
                'smtp'    => $hasSmtp ? 'configured' : 'native mail()'
            ]);

            return [
                'success' => $sent,
                'error'   => $errorMessage,
                'subject' => $subject,
                'body'    => $bodyHtml,
                'transcript' => $smtpTranscript
            ];

        } catch (Exception $e) {
            write_debug_log('Mail Error', "Exception in MailManager::sendDirect: " . $e->getMessage());
            if ($db) {
                try {
                    $db->saveMailLog($logType, $toEmail, $subject, 'failed', $e->getMessage(), isset($smtpTranscript) ? $smtpTranscript : null);
                } catch (Exception $dbEx) {}
            }
            return [
                'success' => false,
                'error'   => $e->getMessage(),
                'transcript' => isset($smtpTranscript) ? $smtpTranscript : null
            ];
        }
    }

    /**
     * Send welcome email to a new user.
     *
     * @param array $user User record from database or session
     * @return array
     */
    public static function sendWelcome($user) {
        global $db;

        $variables = [
            'name'          => isset($user['name'])         ? $user['name']         : 'Customer',
            'email'         => isset($user['email'])        ? $user['email']        : '',
            'payment_plan'  => isset($user['payment_plan']) ? $user['payment_plan'] : 'Free Plan',
            'business_name' => '',
            'funnel_link'   => ''
        ];

        if ($db && isset($user['id'])) {
            $business = $db->getBusinessByOwnerId($user['id']);
            if ($business) {
                $variables['business_name'] = $business['business_name'];
                $variables['funnel_link']   = $business['funnel_link'];
            }
        }

        return self::send($user['email'], 'welcome', $variables);
    }

    public static function sendAccountDeactivated($user) {
        return self::send($user['email'], 'account_deactivated', [
            'name'  => $user['name'] ?? 'Customer',
            'email' => $user['email'] ?? ''
        ]);
    }

    public static function sendAccountDeleted($email, $name) {
        return self::send($email, 'account_deleted', [
            'name'  => $name ?: 'Customer',
            'email' => $email
        ]);
    }

    public static function sendPlanUpdated($user) {
        return self::send($user['email'], 'plan_updated', [
            'name'         => $user['name'] ?? 'Customer',
            'email'        => $user['email'] ?? '',
            'payment_plan' => $user['payment_plan'] ?? 'Free Plan',
            'plan_status'  => $user['plan_status'] ?? 'active'
        ]);
    }

    public static function sendPasswordResetOtp($email, $name, $otpCode) {
        return self::send($email, 'password_reset_otp', [
            'name'     => !empty($name) ? $name : 'Customer',
            'email'    => $email,
            'otp_code' => $otpCode
        ]);
    }

    public static function sendGenericNotification($data) {
        global $config;
        $hostDomain = !empty($config['app_url']) ? (parse_url($config['app_url'], PHP_URL_HOST) ?: 'yourdomain.com') : 'yourdomain.com';
        $adminEmail = $config['admin_email'] ?? ('admin@' . $hostDomain);
        $subject = $data['subject'] ?? 'System Alert';
        $body = $data['body'] ?? '';
        return self::sendDirect($adminEmail, $subject, $body, [], 'notification');
    }
}

