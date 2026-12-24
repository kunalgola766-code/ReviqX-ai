<?php
/**
 * review_sync_cron.php
 * Automated 24-hour Google Review Fetching & AI Reply Cron Service.
 *
 * Requirements:
 * 1. 24-hour interval check for Google-connected businesses.
 * 2. Fetch latest Google Business reviews.
 * 3. Generate AI replies for eligible unreplied reviews.
 * 4. Publish replies to Google Business Profile.
 * 5. Add a 1–2 minute (60–120s) delay between each review reply API call.
 */

class ReviewSyncCron {

    /**
     * Process 24-hour review sync and automated AI reply workflow.
     *
     * @param DBInterface $db
     * @param array $config
     * @param bool $force Force sync regardless of 24h cooldown
     * @param callable|null $logCallback Optional logging callback (e.g. for CLI output)
     * @return array Summary of execution results
     */
    public static function process($db, $config, $force = false, $logCallback = null) {
        @set_time_limit(0);
        @ignore_user_abort(true);

        $log = function ($msg) use ($logCallback) {
            write_debug_log('ReviewSyncCron', $msg);
            if (is_callable($logCallback)) {
                call_user_func($logCallback, $msg);
            }
        };

        $log("Starting 24-hour Review Sync & AI Reply Cron...");

        $results = [
            'success' => true,
            'timestamp' => date('Y-m-d H:i:s'),
            'businesses_checked' => 0,
            'businesses_synced' => 0,
            'reviews_fetched' => 0,
            'replies_sent' => 0,
            'errors' => []
        ];

        if (!$db) {
            $err = "Database connection unavailable.";
            $log($err);
            $results['success'] = false;
            $results['errors'][] = $err;
            return $results;
        }

        require_once __DIR__ . '/../../modules/auth/auth.php';
        require_once __DIR__ . '/../../modules/ai/ai_manager.php';

        $businesses = $db->getGoogleConnectedBusinesses();
        $results['businesses_checked'] = count($businesses);
        $log("Found " . count($businesses) . " Google-connected businesses to evaluate.");

        $now = time();

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        foreach ($businesses as $bIndex => $business) {
            $placeId = $business['place_id'];
            $bizName = $business['business_name'] ?? $placeId;

            // Requirement 3: Add pauses between account-level API calls for Google Business Management API
            if ($bIndex > 0) {
                sleep(2);
            }

            // Requirement 4 & 5: Disable automatic Google Business Management API calls for free-trial accounts
            $owner = $db->getUserById($business['owner_id']);
            $isFreeTrial = true;
            if ($owner) {
                $plan = $owner['payment_plan'] ?? ($owner['plan'] ?? '');
                $isFreeTrial = in_array($plan, ['Free Trial', 'Free Plan', '']) || empty($plan) || stripos($plan, 'trial') !== false || stripos($plan, 'free') !== false;
            }
            if ($isFreeTrial || !APIMonitor::canMakeAutomaticGmbCall($owner ?: $business, $db)) {
                $log("Skipping '{$bizName}' ({$placeId}): Automatic Google Business Management API calls are disabled for Free Trial accounts. Only manual API calls permitted.");
                continue;
            }

            $lastSyncStr = $business['last_review_sync_at'] ?? null;
            $lastSyncTime = !empty($lastSyncStr) ? strtotime($lastSyncStr) : 0;
            $hoursSinceLastSync = ($now - $lastSyncTime) / 3600;

            // 1. Check 24-hour threshold (86,400 seconds)
            if (!$force && $lastSyncTime > 0 && ($now - $lastSyncTime) < 86400) {
                $remHours = round(24 - $hoursSinceLastSync, 1);
                $log("Skipping '{$bizName}' ({$placeId}): Last synced {$hoursSinceLastSync} hrs ago ({$remHours} hrs remaining in 24h window).");
                continue;
            }

            $log("Processing sync for business: '{$bizName}' (Place ID: {$placeId})...");

            // 2. Obtain / Refresh Google Access Token
            $accessToken = AuthController::getOrRefreshAccessToken($business);
            if (!$accessToken) {
                $errMsg = "Could not obtain valid Google OAuth access token for '{$bizName}'. Skipping.";
                $log($errMsg);
                $results['errors'][] = $errMsg;
                continue;
            }

            // 3. Normalize Google Location Name (must be accounts/{accId}/locations/{locId} for v4 reviews API)
            $googleLocationName = $business['google_location_name'] ?? '';
            if (empty($googleLocationName)) {
                $log("Business '{$bizName}' has no google_location_name set. Skipping.");
                continue;
            }

            if (strpos($googleLocationName, 'accounts/') === false) {
                $owner = $db->getUserById($business['owner_id']);
                $accId = !empty($owner['google_id']) ? $owner['google_id'] : '';
                if (!$accId) {
                    // Check saved persistent account data first
                    $savedAccKey = !empty($owner['email']) ? 'gmb_saved_acc_' . md5(strtolower(trim($owner['email']))) : null;
                    if ($savedAccKey && method_exists($db, 'getAppSetting')) {
                        $savedJson = $db->getAppSetting($savedAccKey, null);
                        if (!empty($savedJson)) {
                            $savedData = json_decode($savedJson, true);
                            if (!empty($savedData['accounts'][0]['name'])) {
                                $accId = str_replace('accounts/', '', $savedData['accounts'][0]['name']);
                            }
                        }
                    }
                }
                if (!$accId) {
                    require_once __DIR__ . '/../api_monitor/api_monitor.php';
                    if (APIMonitor::canMakeGmbCall()) {
                        APIMonitor::recordGmbHit(true, null, $owner['email'] ?? $bizName);
                        $chAcc = curl_init();
                        curl_setopt($chAcc, CURLOPT_URL, 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts');
                        curl_setopt($chAcc, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($chAcc, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
                        curl_setopt($chAcc, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chAcc, CURLOPT_SSL_VERIFYHOST, 2);
                        curl_setopt($chAcc, CURLOPT_TIMEOUT, 10);
                        $accResp = curl_exec($chAcc);
                        curl_close($chAcc);
                        $accData = json_decode($accResp, true);
                        if (!empty($accData['accounts'][0]['name'])) {
                            $accId = str_replace('accounts/', '', $accData['accounts'][0]['name']);
                            if (!empty($owner['email']) && method_exists($db, 'saveAppSetting')) {
                                $db->saveAppSetting('gmb_saved_acc_' . md5(strtolower(trim($owner['email']))), json_encode(['accounts' => $accData['accounts']], JSON_UNESCAPED_UNICODE));
                            }
                        }
                    }
                }
                if ($accId) {
                    $cleanLoc = preg_replace('#^locations/#', '', $googleLocationName);
                    $googleLocationName = "accounts/{$accId}/locations/{$cleanLoc}";
                    $db->updateBusiness($placeId, ['google_location_name' => $googleLocationName]);
                    $business['google_location_name'] = $googleLocationName;
                    if ($owner && empty($owner['google_id'])) {
                        $db->updateUserGoogleInfo($owner['id'], $accId, $owner['email']);
                    }
                }
            }

            // 4. Fetch Reviews from Google Business Profile API
            $accountIdent = $owner['email'] ?? $bizName;
            if (!APIMonitor::canMakeGmbCall()) {
                $errMsg = "Skipping reviews fetch for '{$bizName}': Google Business Management API monthly hit limit reached.";
                $log($errMsg);
                $results['errors'][] = $errMsg;
                continue;
            }
            $url = "https://mybusiness.googleapis.com/v4/{$googleLocationName}/reviews";
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $accessToken
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            // Rate limit backoff retry on HTTP 429
            if ($httpCode === 429) {
                sleep(2);
                $chRetry = curl_init();
                curl_setopt($chRetry, CURLOPT_URL, $url);
                curl_setopt($chRetry, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($chRetry, CURLOPT_HTTPHEADER, ['Authorization: Bearer ' . $accessToken]);
                curl_setopt($chRetry, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chRetry, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($chRetry, CURLOPT_TIMEOUT, 20);
                $response = curl_exec($chRetry);
                $httpCode = curl_getinfo($chRetry, CURLINFO_HTTP_CODE);
                curl_close($chRetry);
            }

            APIMonitor::recordGmbHit($httpCode === 200, $httpCode === 200 ? null : "HTTP $httpCode", $accountIdent);

            if ($httpCode !== 200) {
                $errMsg = "Google Reviews API error for '{$bizName}': HTTP {$httpCode}. Response: " . substr($response, 0, 200);
                $log($errMsg);
                $results['errors'][] = $errMsg;
                continue;
            }

            $reviewsData = json_decode($response, true);
            $fetchedCount = 0;

            if (!empty($reviewsData['reviews'])) {
                $ratingMap = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];
                foreach ($reviewsData['reviews'] as $r) {
                    $rating = isset($ratingMap[$r['starRating']]) ? $ratingMap[$r['starRating']] : 5;
                    $comment = isset($r['comment']) ? $r['comment'] : '';
                    $existingReply = isset($r['reviewReply']['comment']) ? $r['reviewReply']['comment'] : (isset($r['developerReply']['comment']) ? $r['developerReply']['comment'] : null);

                    $db->saveSyncedReview($placeId, [
                        'google_review_id' => $r['name'],
                        'reviewer_name' => isset($r['reviewer']['displayName']) ? $r['reviewer']['displayName'] : 'Anonymous',
                        'reviewer_avatar' => isset($r['reviewer']['profilePhotoUrl']) ? $r['reviewer']['profilePhotoUrl'] : null,
                        'rating' => $rating,
                        'review_text' => $comment,
                        'review_date' => isset($r['createTime']) ? date('M d, Y', strtotime($r['createTime'])) : date('M d, Y'),
                        'reply_text' => $existingReply,
                        'source' => 'Google'
                    ]);
                    $fetchedCount++;
                }
            }

            // Update last sync timestamp on business record
            $db->updateBusiness($placeId, ['last_review_sync_at' => date('Y-m-d H:i:s')]);
            $results['businesses_synced']++;
            $results['reviews_fetched'] += $fetchedCount;
            $log("Successfully synced {$fetchedCount} reviews for '{$bizName}'.");

            // 5. Automated AI Reply Generation & Publishing
            if (!empty($business['auto_reply_enabled'])) {
                $owner = $db->getUserById($business['owner_id']);
                $isExpired = false;
                if ($owner) {
                    $isExpired = ($owner['plan_status'] ?? '') === 'expired' || 
                                 ($owner['status'] ?? '') === 'inactive' || 
                                 (!empty($owner['plan_expires_at']) && strtotime($owner['plan_expires_at']) < time());
                }

                if ($isExpired) {
                    $log("Auto-reply skipped for '{$bizName}': Plan expired or account inactive.");
                    continue;
                }

                $ownerPlan = $owner['plan'] ?? ($owner['payment_plan'] ?? '');
                $isProOwner = in_array($ownerPlan, ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Agency', 'Pro_Lifetime']);
                if (!$isProOwner) {
                    $log("Auto-reply skipped for '{$bizName}': Plan '{$ownerPlan}' does not include Review Reply. Only Pro plans include Review Reply.");
                    continue;
                }

                $rawRules = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
                $minRating = isset($rawRules['min_rating']) ? (int)$rawRules['min_rating'] : 1;

                // Query all reviews for this place that are pending a reply, have a valid google_review_id, and meet rating trigger
                $allReviews = $db->getReviewsByPlaceId($placeId);
                $pendingReviews = [];
                foreach ($allReviews as $rev) {
                    if (empty($rev['reply_text']) && !empty($rev['google_review_id']) && (int)$rev['rating'] >= $minRating) {
                        $pendingReviews[] = $rev;
                    }
                }

                $pendingCount = count($pendingReviews);
                $log("Found {$pendingCount} pending reviews eligible for AI reply for '{$bizName}' (Rating >= {$minRating}★).");

                foreach ($pendingReviews as $index => $pendingRev) {
                    $revId = $pendingRev['id'];
                    $reviewerName = $pendingRev['reviewer_name'] ?? 'Customer';
                    $revRating = (int)$pendingRev['rating'];
                    $revText = !empty($pendingRev['review_text']) ? $pendingRev['review_text'] : "{$revRating}-star rating";

                    $log("Generating AI reply for review #{$revId} by '{$reviewerName}' ({$revRating}★)...");

                    try {
                        // Generate AI reply using business rules & prompt configuration
                        $aiReply = AIManager::generateReply($config, $business, $reviewerName, $revRating, $revText, true);

                        if (!empty($aiReply)) {
                            // Publish to Google Business Profile API
                            if (!APIMonitor::canMakeGmbCall()) {
                                $log("Skipping review reply for #{$revId}: GMB monthly hit limit reached.");
                                break;
                            }
                            // Requirement 2: Add a 1-second delay between each Review Reply API call
                            sleep(1);
                            $replyUrl = "https://mybusiness.googleapis.com/v4/{$pendingRev['google_review_id']}/reply";
                            $replyBody = json_encode(['comment' => $aiReply]);

                            $chReply = curl_init();
                            curl_setopt($chReply, CURLOPT_URL, $replyUrl);
                            curl_setopt($chReply, CURLOPT_RETURNTRANSFER, true);
                            curl_setopt($chReply, CURLOPT_CUSTOMREQUEST, 'PUT');
                            curl_setopt($chReply, CURLOPT_POSTFIELDS, $replyBody);
                            curl_setopt($chReply, CURLOPT_HTTPHEADER, [
                                'Authorization: Bearer ' . $accessToken,
                                'Content-Type: application/json',
                                'Content-Length: ' . strlen($replyBody)
                            ]);
                            curl_setopt($chReply, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chReply, CURLOPT_SSL_VERIFYHOST, 2);
                            curl_setopt($chReply, CURLOPT_TIMEOUT, 15);
                            $replyResp = curl_exec($chReply);
                            $replyHttpCode = curl_getinfo($chReply, CURLINFO_HTTP_CODE);
                            curl_close($chReply);

                            // Rate limit retry on HTTP 429
                            if ($replyHttpCode === 429) {
                                sleep(2);
                                $chReplyRetry = curl_init();
                                curl_setopt($chReplyRetry, CURLOPT_URL, $replyUrl);
                                curl_setopt($chReplyRetry, CURLOPT_RETURNTRANSFER, true);
                                curl_setopt($chReplyRetry, CURLOPT_CUSTOMREQUEST, 'PUT');
                                curl_setopt($chReplyRetry, CURLOPT_POSTFIELDS, $replyBody);
                                curl_setopt($chReplyRetry, CURLOPT_HTTPHEADER, [
                                    'Authorization: Bearer ' . $accessToken,
                                    'Content-Type: application/json',
                                    'Content-Length: ' . strlen($replyBody)
                                ]);
                                curl_setopt($chReplyRetry, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chReplyRetry, CURLOPT_SSL_VERIFYHOST, 2);
                                curl_setopt($chReplyRetry, CURLOPT_TIMEOUT, 15);
                                $replyResp = curl_exec($chReplyRetry);
                                $replyHttpCode = curl_getinfo($chReplyRetry, CURLINFO_HTTP_CODE);
                                curl_close($chReplyRetry);
                            }

                            APIMonitor::recordGmbHit($replyHttpCode === 200, $replyHttpCode === 200 ? null : "HTTP $replyHttpCode", $accountIdent);

                            if ($replyHttpCode === 200) {
                                $db->saveReviewReply($revId, $aiReply);
                                $results['replies_sent']++;
                                $log("Successfully published AI reply to Google for review #{$revId}.");
                            } else {
                                // Save locally even if Google publish encountered an error, or record warning
                                $db->saveReviewReply($revId, $aiReply);
                                $warnMsg = "AI reply generated & saved locally, but Google publish returned HTTP {$replyHttpCode} for review #{$revId}. Response: " . substr($replyResp, 0, 150);
                                $log($warnMsg);
                                $results['errors'][] = $warnMsg;
                            }

                            // ── MANDATORY 1–2 MINUTE DELAY BETWEEN EACH REVIEW REPLY API CALL ──
                            // Add a 1–2 minute delay between each API call for the review reply process
                            // to prevent rate limits and ensure natural response pacing.
                            if ($index < $pendingCount - 1) {
                                $delaySeconds = rand(60, 120);
                                $log("Pacing rate limit: Sleeping for {$delaySeconds}s (1–2 minutes) before next review reply API call...");
                                sleep($delaySeconds);
                            }
                        } else {
                            $log("AI reply generator returned empty response for review #{$revId}.");
                        }
                    } catch (Throwable $replyEx) {
                        $errMsg = "Exception generating/posting reply for review #{$revId}: " . $replyEx->getMessage();
                        $log($errMsg);
                        $results['errors'][] = $errMsg;
                    }
                }
            } else {
                $log("AI Auto-reply is disabled for '{$bizName}'. Reviews synced without auto-replies.");
            }
        }

        $log("Review Sync Cron completed. Synced: {$results['businesses_synced']} businesses, {$results['reviews_fetched']} reviews, {$results['replies_sent']} replies sent.");

        return $results;
    }
}
