<?php
/**
 * reminder_manager.php
 * Automated Onboarding and Billing Reminder System Manager.
 */

class ReminderManager {

    /**
     * Main entry point to process all automated reminders.
     * Queues pending reminders and processes those that are scheduled.
     */
    public static function process($db, $config) {
        if (!$db) return;

        try {
            // 1. Queue Onboarding Reminders
            self::queueOnboardingReminders($db, $config);

            // 2. Queue Billing Reminders
            self::queueBillingReminders($db, $config);

            // 3. Process Scheduled Reminders
            $isEnabled = $db->getAppSetting('reminder_system_enabled', '0') === '1';
            if ($isEnabled) {
                self::processScheduledReminders($db, $config);
            }
        } catch (Exception $e) {
            if (function_exists('write_debug_log')) {
                write_debug_log('Reminder Cron Error', $e->getMessage(), $e->getTraceAsString());
            }
        }
    }

    /**
     * Queues onboarding reminders for users registered at least 10 minutes ago
     * who have not completed onboarding.
     */
    private static function queueOnboardingReminders($db, $config) {
        $pdo = $db->getPdo();
        if (!$pdo) return;

        // Query users registered at least 10 minutes ago who have no business profile
        // and do not already have an onboarding reminder queued/sent/failed/cancelled
        $sql = "
            SELECT u.id, u.name, u.email, u.created_at
            FROM users u
            LEFT JOIN businesses b ON u.id = b.owner_id
            WHERE u.role = 'business'
              AND b.id IS NULL
              AND u.created_at <= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
              AND NOT EXISTS (
                  SELECT 1 FROM automated_reminders ar
                  WHERE ar.user_id = u.id AND ar.reminder_type = 'onboarding'
              )
        ";

        try {
            $stmt = $pdo->query($sql);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (!empty($users)) {
                $insertStmt = $pdo->prepare("
                    INSERT INTO automated_reminders (user_id, reminder_type, status, scheduled_at)
                    VALUES (:user_id, 'onboarding', 'pending', :scheduled_at)
                ");

                foreach ($users as $u) {
                    // Schedule at registration time + 10 minutes
                    $scheduledAt = date('Y-m-d H:i:s', strtotime($u['created_at']) + 600);
                    $insertStmt->execute([
                        'user_id' => $u['id'],
                        'scheduled_at' => $scheduledAt
                    ]);
                }
            }
        } catch (Exception $e) {
            error_log('[ReminderManager] Failed to queue onboarding reminders: ' . $e->getMessage());
        }
    }

    /**
     * Queues billing reminders for paid users based on plan expiry date:
     * - 7 days before expiry date
     * - 24 hours before expiry date
     * - 24 hours after expiry date
     */
    private static function queueBillingReminders($db, $config) {
        $pdo = $db->getPdo();
        if (!$pdo) return;

        // Query users on paid plans with expiry dates
        $sql = "
            SELECT id, name, email, payment_plan, plan_expires_at
            FROM users
            WHERE role = 'business'
              AND payment_plan IN ('Monthly Plan', 'Yearly Plan', 'Agency Plan')
              AND plan_expires_at IS NOT NULL
        ";

        try {
            $stmt = $pdo->query($sql);
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($users)) return;

            $checkStmt = $pdo->prepare("
                SELECT 1 FROM automated_reminders
                WHERE user_id = :user_id 
                  AND reminder_type = :type 
                  AND billing_cycle_start = :cycle
            ");

            $insertStmt = $pdo->prepare("
                INSERT INTO automated_reminders (user_id, reminder_type, status, scheduled_at, billing_cycle_start)
                VALUES (:user_id, :type, 'pending', :scheduled_at, :cycle)
            ");

            $nowTime = time();

            foreach ($users as $u) {
                $expiryTime = strtotime($u['plan_expires_at']);
                $cycleId = $u['plan_expires_at']; // Unique identifier for this billing cycle

                // 1. 7 Days Before Expiry
                $time7DaysBefore = $expiryTime - (7 * 86400);
                if ($nowTime >= $time7DaysBefore && $nowTime < $expiryTime) {
                    $checkStmt->execute(['user_id' => $u['id'], 'type' => 'billing_7_days', 'cycle' => $cycleId]);
                    if (!$checkStmt->fetch()) {
                        $insertStmt->execute([
                            'user_id' => $u['id'],
                            'type' => 'billing_7_days',
                            'scheduled_at' => date('Y-m-d H:i:s', $time7DaysBefore),
                            'cycle' => $cycleId
                        ]);
                    }
                }

                // 2. 24 Hours Before Expiry
                $time24HoursBefore = $expiryTime - 86400;
                if ($nowTime >= $time24HoursBefore && $nowTime < $expiryTime) {
                    $checkStmt->execute(['user_id' => $u['id'], 'type' => 'billing_24_hours_before', 'cycle' => $cycleId]);
                    if (!$checkStmt->fetch()) {
                        $insertStmt->execute([
                            'user_id' => $u['id'],
                            'type' => 'billing_24_hours_before',
                            'scheduled_at' => date('Y-m-d H:i:s', $time24HoursBefore),
                            'cycle' => $cycleId
                        ]);
                    }
                }

                // 3. 24 Hours After Expiry
                $time24HoursAfter = $expiryTime + 86400;
                if ($nowTime >= $time24HoursAfter) {
                    $checkStmt->execute(['user_id' => $u['id'], 'type' => 'billing_24_hours_after', 'cycle' => $cycleId]);
                    if (!$checkStmt->fetch()) {
                        $insertStmt->execute([
                            'user_id' => $u['id'],
                            'type' => 'billing_24_hours_after',
                            'scheduled_at' => date('Y-m-d H:i:s', $time24HoursAfter),
                            'cycle' => $cycleId
                        ]);
                    }
                }
            }
        } catch (Exception $e) {
            error_log('[ReminderManager] Failed to queue billing reminders: ' . $e->getMessage());
        }
    }

    /**
     * Processes scheduled reminders where scheduled_at <= NOW()
     */
    private static function processScheduledReminders($db, $config) {
        $pdo = $db->getPdo();
        if (!$pdo) return;

        // Query pending automated reminders scheduled for now or earlier
        // Try up to 3 times for failed ones
        $sql = "
            SELECT ar.*, u.name, u.email, u.payment_plan, u.plan_expires_at, u.status AS user_status
            FROM automated_reminders ar
            JOIN users u ON ar.user_id = u.id
            WHERE ar.status IN ('pending', 'failed')
              AND ar.scheduled_at <= NOW()
              AND ar.retry_count < 3
            ORDER BY ar.scheduled_at ASC
            LIMIT 15
        ";

        try {
            $stmt = $pdo->query($sql);
            $reminders = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($reminders)) return;

            require_once __DIR__ . '/mail_manager.php';

            $updateSuccessStmt = $pdo->prepare("
                UPDATE automated_reminders
                SET status = 'sent', sent_at = NOW(), error_message = NULL
                WHERE id = :id
            ");

            $updateFailureStmt = $pdo->prepare("
                UPDATE automated_reminders
                SET status = 'failed', error_message = :err, retry_count = retry_count + 1
                WHERE id = :id
            ");

            $updateCancelStmt = $pdo->prepare("
                UPDATE automated_reminders
                SET status = 'cancelled', error_message = :reason
                WHERE id = :id
            ");

            foreach ($reminders as $r) {
                // Preconditions checks
                
                // 1. Check if user is suspended/inactive (unless it's an expired warning after 24h)
                if ($r['user_status'] !== 'active' && $r['reminder_type'] !== 'billing_24_hours_after') {
                    $updateCancelStmt->execute([
                        'id' => $r['id'],
                        'reason' => 'User account is ' . $r['user_status']
                    ]);
                    continue;
                }

                // 2. Onboarding precheck: skip if business profile now exists
                if ($r['reminder_type'] === 'onboarding') {
                    $business = $db->getBusinessByOwnerId($r['user_id']);
                    if ($business && !empty($business['business_name'])) {
                        $updateCancelStmt->execute([
                            'id' => $r['id'],
                            'reason' => 'Onboarding already completed'
                        ]);
                        continue;
                    }
                }

                // 3. Billing precheck: skip if user changed plan or cycle renewed
                if (strpos($r['reminder_type'], 'billing_') === 0) {
                    // Check if current user plan matches and current expires date matches
                    if (!in_array($r['payment_plan'], ['Monthly Plan', 'Yearly Plan', 'Agency Plan']) 
                        || $r['plan_expires_at'] !== $r['billing_cycle_start']) {
                        $updateCancelStmt->execute([
                            'id' => $r['id'],
                            'reason' => 'Plan or billing cycle changed. Current: ' . $r['payment_plan'] . ' expiring ' . ($r['plan_expires_at'] ?? 'Never')
                        ]);
                        continue;
                    }
                }

                // Determine template variables
                $variables = [
                    'name' => $r['name'],
                    'email' => $r['email'],
                    'app_name' => $config['app_name'] ?? 'Reviqx AI',
                    'app_url' => $config['app_url'] ?? 'http://localhost'
                ];

                if ($r['reminder_type'] === 'onboarding') {
                    $template = 'onboarding_reminder';
                } else {
                    $template = $r['reminder_type']; // 'billing_7_days', 'billing_24_hours_before', 'billing_24_hours_after'
                    $variables['payment_plan'] = $r['payment_plan'];
                    if ($r['plan_expires_at']) {
                        $expiryDt = new DateTime($r['plan_expires_at']);
                        $expiryDt->setTimezone(new DateTimeZone('Asia/Kolkata'));
                        $variables['expiry_date'] = $expiryDt->format('d M Y, h:i A') . ' IST';
                    } else {
                        $variables['expiry_date'] = 'N/A';
                    }
                }

                // Dispatch Email
                $res = MailManager::send($r['email'], $template, $variables);
                
                if ($res['success']) {
                    $updateSuccessStmt->execute(['id' => $r['id']]);
                } else {
                    $updateFailureStmt->execute([
                        'id' => $r['id'],
                        'err' => $res['error'] ?? 'Unknown SMTP failure'
                    ]);
                }
            }
        } catch (Exception $e) {
            error_log('[ReminderManager] Failed to process scheduled reminders: ' . $e->getMessage());
        }
    }
}
