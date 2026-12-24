<?php
/**
 * api_monitor.php
 * API Usage Monitor helper. Logs API requests and results to database.
 */

// Prevent direct script execution
if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted');
}

class APIMonitor {
    const GMB_MONTHLY_LIMIT = 600;

    /**
     * Log an API request.
     * 
     * @param string $apiName Name of the API (e.g., 'Gemini API', 'Google Places API', 'Google Business Management API')
     * @param bool $success Whether the call succeeded
     * @param string|null $errorMessage Optional error message
     * @param string|null $accountIdentifier Optional account or business identifier
     * @return bool
     */
    public static function logCall($apiName, $success, $errorMessage = null, $accountIdentifier = null) {
        global $db;
        if (!$db) {
            return false;
        }
        
        $status = $success ? 'success' : 'failed';
        return $db->logApiCall($apiName, $status, $errorMessage, $accountIdentifier);
    }

    /**
     * Get the Google Business Management API monthly hit limit statistics.
     * Automatically resets the counter on the first day of every month or when the month changes.
     * 
     * @return array
     */
    public static function getGmbMonthlyStats() {
        global $db;
        $currentMonth = date('Y-m'); // e.g. "2026-09"
        $currentHits = 0;
        $lastResetAt = null;

        if ($db && method_exists($db, 'getAppSetting')) {
            $storedMonth = $db->getAppSetting('gmb_api_current_month', null);
            
            // Check if month changed or never initialized — auto-reset to 0 on the 1st of every month
            if ($storedMonth === null || $storedMonth !== $currentMonth) {
                $db->saveAppSetting('gmb_api_monthly_hits', '0');
                $db->saveAppSetting('gmb_api_current_month', $currentMonth);
                $lastResetAt = date('Y-m-d H:i:s');
                $db->saveAppSetting('gmb_api_last_reset_at', $lastResetAt);
                $currentHits = 0;
            } else {
                $currentHits = (int)$db->getAppSetting('gmb_api_monthly_hits', 0);
                $lastResetAt = $db->getAppSetting('gmb_api_last_reset_at', date('Y-m-01 00:00:00'));
            }
        }

        $limit = self::GMB_MONTHLY_LIMIT;
        $remaining = max(0, $limit - $currentHits);
        $percentUsed = min(100.0, round(($currentHits / $limit) * 100, 1));
        $isLimitReached = ($currentHits >= $limit);

        // Next automatic reset is on the 1st day of next month
        $nextResetTimestamp = strtotime('first day of next month 00:00:00');
        $nextResetDate = date('M 01, Y', $nextResetTimestamp);

        return [
            'current_month'    => $currentMonth,
            'month_label'      => date('F Y'),
            'current_hits'     => $currentHits,
            'limit'            => $limit,
            'remaining'        => $remaining,
            'percent_used'     => $percentUsed,
            'is_limit_reached' => $isLimitReached,
            'next_reset_date'  => $nextResetDate,
            'last_reset_at'    => $lastResetAt
        ];
    }

    /**
     * Check if a call can be made to the Google Business Management API.
     * Returns true if within the 600 hits/month limit, false if limit reached.
     * 
     * @return bool
     */
    public static function canMakeGmbCall() {
        $stats = self::getGmbMonthlyStats();
        return !$stats['is_limit_reached'];
    }

    /**
     * Proactive spend alerts triggered at 80% and 100% usage thresholds.
     */
    public static function checkSpendAlerts($category, $currentHits, $limit, $unit = 'calls') {
        global $db;
        if (!$db || !method_exists($db, 'getAppSetting')) {
            return;
        }

        $currentMonth = date('Y-m');
        $ratio = $limit > 0 ? ($currentHits / $limit) : 0;

        // 80% Threshold Alert
        if ($ratio >= 0.80) {
            $alertKey80 = "spend_alert_{$category}_{$currentMonth}_80";
            if (!$db->getAppSetting($alertKey80, 0)) {
                $db->saveAppSetting($alertKey80, '1');
                $percent = round($ratio * 100);
                $msg = "SPEND ALERT (80%): {$category} has consumed {$currentHits}/{$limit} {$unit} ({$percent}%) for month {$currentMonth}.";
                if (method_exists($db, 'logDebug')) {
                    $db->logDebug('Spend Alert', $msg, ['category' => $category, 'hits' => $currentHits, 'limit' => $limit, 'ratio' => $ratio]);
                }
                if (function_exists('write_debug_log')) {
                    write_debug_log('Spend Alert', $msg);
                }
            }
        }

        // 100% Threshold Alert
        if ($ratio >= 1.00) {
            $alertKey100 = "spend_alert_{$category}_{$currentMonth}_100";
            if (!$db->getAppSetting($alertKey100, 0)) {
                $db->saveAppSetting($alertKey100, '1');
                $msg = "CRITICAL SPEND LIMIT REACHED: {$category} has reached {$currentHits}/{$limit} {$unit} (100%) for month {$currentMonth}. Outbound API calls throttled.";
                if (method_exists($db, 'logDebug')) {
                    $db->logDebug('Spend Alert Critical', $msg, ['category' => $category, 'hits' => $currentHits, 'limit' => $limit]);
                }
                if (function_exists('write_debug_log')) {
                    write_debug_log('Spend Alert Critical', $msg);
                }
            }
        }
    }

    /**
     * Check whether an automatic Google Business Management API call can be executed.
     * Strictly disables automatic GMB API calls for free-trial accounts (Requirement 4 & 5).
     * For free-trial accounts, allow only manual API calls.
     *
     * @param array|null $userOrBusiness User record or Business record
     * @param DBInterface|null $db Database interface
     * @return bool True if automatic call is permitted, false if blocked
     */
    public static function canMakeAutomaticGmbCall($userOrBusiness = null, $db = null) {
        // Must be within monthly hit limit
        if (!self::canMakeGmbCall()) {
            return false;
        }

        if (empty($userOrBusiness)) {
            return false; // Safety fallback
        }

        $plan = '';
        if (isset($userOrBusiness['payment_plan']) || isset($userOrBusiness['plan'])) {
            $plan = $userOrBusiness['payment_plan'] ?? ($userOrBusiness['plan'] ?? '');
        } elseif (isset($userOrBusiness['owner_id'])) {
            if (!$db) {
                global $db;
            }
            if ($db && method_exists($db, 'getUserById')) {
                $owner = $db->getUserById($userOrBusiness['owner_id']);
                if ($owner) {
                    $plan = $owner['payment_plan'] ?? ($owner['plan'] ?? '');
                }
            }
        }

        $planClean = strtolower(trim($plan));
        // Free trial check: block any automatic calls for free-trial accounts
        if (empty($planClean) || in_array($planClean, ['free trial', 'free plan', 'free']) || strpos($planClean, 'trial') !== false) {
            return false;
        }

        return true;
    }

    /**
     * Record a hit to the Google Business Management API.
     * Increments the monthly counter, logs the call, and tracks usage per account.
     * 
     * @param bool $success Whether the call succeeded
     * @param string|null $errorMessage Optional error message
     * @param string|null $accountIdentifier Optional account or business identifier
     * @return int New hit count
     */
    public static function recordGmbHit($success = true, $errorMessage = null, $accountIdentifier = null) {
        global $db;
        $stats = self::getGmbMonthlyStats(); // Ensures month rollover is checked
        $newHits = $stats['current_hits'] + 1;

        if ($db && method_exists($db, 'saveAppSetting')) {
            $db->saveAppSetting('gmb_api_monthly_hits', (string)$newHits);
        }

        // Resolve account identifier if not explicitly passed
        if (empty($accountIdentifier)) {
            if (!empty($_SESSION['user']['email'])) {
                $accountIdentifier = $_SESSION['user']['email'];
            } elseif (!empty($_SESSION['google_connected_user']['email'])) {
                $accountIdentifier = $_SESSION['google_connected_user']['email'];
            } else {
                $accountIdentifier = 'General / System';
            }
        }

        self::logCall('Google Business Management API', $success, $errorMessage, $accountIdentifier);

        // Track per-account usage for Top Accounts dashboard & pagination
        if ($db && method_exists($db, 'recordGmbAccountCall')) {
            $db->recordGmbAccountCall($accountIdentifier, $success, $errorMessage);
        }

        // Check proactive spend alerts (at 80% and 100%)
        self::checkSpendAlerts('GMB_API', $newHits, self::GMB_MONTHLY_LIMIT, 'hits');

        return $newHits;
    }

    /**
     * Get paginated accounts with highest Google Business Management API usage.
     *
     * @param int $page Current page number
     * @param int $perPage Items per page
     * @param string $search Search query
     * @return array
     */
    public static function getTopGmbAccounts($page = 1, $perPage = 10, $search = '') {
        global $db;
        if (!$db || !method_exists($db, 'getGmbTopAccounts')) {
            return [
                'accounts'    => [],
                'total'       => 0,
                'page'        => 1,
                'per_page'    => $perPage,
                'total_pages' => 1
            ];
        }

        $page = max(1, (int)$page);
        $perPage = max(1, min(100, (int)$perPage));
        $offset = ($page - 1) * $perPage;

        $total = $db->getGmbTopAccountsCount($search);
        $totalPages = max(1, ceil($total / $perPage));
        if ($page > $totalPages && $total > 0) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $accounts = $db->getGmbTopAccounts($perPage, $offset, $search);

        return [
            'accounts'    => $accounts,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages
        ];
    }

    /**
     * Manually reset the GMB monthly hit counter.
     * 
     * @return bool
     */
    public static function resetGmbMonthlyHits() {
        global $db;
        if ($db && method_exists($db, 'saveAppSetting')) {
            $db->saveAppSetting('gmb_api_monthly_hits', '0');
            $db->saveAppSetting('gmb_api_current_month', date('Y-m'));
            $db->saveAppSetting('gmb_api_last_reset_at', date('Y-m-d H:i:s'));
        }
        return true;
    }
}
