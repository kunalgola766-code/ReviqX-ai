<?php
/**
 * reviews.php
 * Public reviews list, Google Auth Connection, Auto-Reply settings, and AI response generator.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$placeId = $business['place_id'];

$ownerUser = $db->getUserById($ownerId);
$currentPlan = $ownerUser['payment_plan'] ?? ($ownerUser['plan'] ?? 'Free Trial');
$isPro = in_array($currentPlan, ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Agency', 'Pro_Lifetime']);
$isFreeTrial = in_array($currentPlan, ['Free Trial', 'Free Plan', '']);

if (!$isPro && !$isFreeTrial) {
    $_SESSION['billing_error'] = 'AI Review Reply is not available on your current plan. Please upgrade to a Pro plan to access and use Review Reply.';
    redirect('/?route=business/billing');
    exit;
}

$successMsg = '';
$errorMsg = '';

if (!empty($_SESSION['auth_error'])) {
    $errorMsg = $_SESSION['auth_error'];
    unset($_SESSION['auth_error']);
}

if (isset($_GET['connected'])) {
    $business = $db->getBusinessByOwnerId($ownerId);
    $placeId = $business['place_id'];
    $successMsg = 'Successfully connected your Google Business Profile via Gmail! Reviews will sync automatically.';
}

// Handle POST updates (Reply, Connect, Auto-Reply settings, Sync Reviews, Delete Review)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    if ($action === 'save_reply') {
        $reviewId = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
        $replyText = isset($_POST['reply_text']) ? trim($_POST['reply_text']) : '';
        
        $ownerUser = $db->getUserById($ownerId);
        $currentPlan = $ownerUser['payment_plan'] ?? ($ownerUser['plan'] ?? 'Free Trial');
        $isFreeTrial = in_array($currentPlan, ['Free Trial', 'Free Plan', '']);
        $rawRulesCheck = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
        if (!is_array($rawRulesCheck)) $rawRulesCheck = [];
        $trialUsedCheck = isset($rawRulesCheck['trial_replies_used']) ? (int)$rawRulesCheck['trial_replies_used'] : 0;

        if (!$isPro && !$isFreeTrial) {
            $errorMsg = 'AI Review Replies are not available on your current plan. Please upgrade to a Pro plan to use Review Replies.';
        } elseif ($isFreeTrial && $trialUsedCheck >= 3) {
            $errorMsg = 'You have reached the maximum limit of 3 review replies during your Free Trial. Please upgrade to a Pro plan to unlock unlimited review replies!';
        } elseif ($reviewId > 0 && !empty($replyText)) {
            $review = $db->getReviewById($reviewId);
            if (!$review || $review['place_id'] !== $placeId) {
                $errorMsg = 'Unauthorized: Review does not belong to your business profile.';
            } else {
                $publishedToGoogle = false;
            
            if ($review && !empty($review['google_review_id'])) {
                require_once __DIR__ . '/../../modules/auth/auth.php';
                $accessToken = AuthController::getOrRefreshAccessToken($business);
                require_once __DIR__ . '/../../modules/api_monitor/api_monitor.php';
                $ownerUserObj = $db->getUserById($business['owner_id']);
                $accountIdentifier = $ownerUserObj['email'] ?? ($business['business_name'] ?? 'General');

                if ($accessToken && APIMonitor::canMakeGmbCall()) {
                    // Requirement 2: Add a 1-second delay between each Review Reply API call
                    sleep(1);

                    $url = "https://mybusiness.googleapis.com/v4/{$review['google_review_id']}/reply";
                    $body = json_encode(['comment' => $replyText]);
                    
                    write_debug_log('API', "Google Review Reply Publish Request: $url", $body);

                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $url);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'PUT');
                    curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
                    curl_setopt($ch, CURLOPT_HTTPHEADER, [
                        'Authorization: Bearer ' . $accessToken,
                        'Content-Type: application/json',
                        'Content-Length: ' . strlen($body)
                    ]);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    // Rate limit retry with exponential backoff on HTTP 429
                    if ($httpCode === 429) {
                        sleep(2);
                        $chRetry = curl_init();
                        curl_setopt($chRetry, CURLOPT_URL, $url);
                        curl_setopt($chRetry, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($chRetry, CURLOPT_CUSTOMREQUEST, 'PUT');
                        curl_setopt($chRetry, CURLOPT_POSTFIELDS, $body);
                        curl_setopt($chRetry, CURLOPT_HTTPHEADER, [
                            'Authorization: Bearer ' . $accessToken,
                            'Content-Type: application/json',
                            'Content-Length: ' . strlen($body)
                        ]);
                        curl_setopt($chRetry, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chRetry, CURLOPT_SSL_VERIFYHOST, 2);
                        curl_setopt($chRetry, CURLOPT_TIMEOUT, 10);
                        $response = curl_exec($chRetry);
                        $httpCode = curl_getinfo($chRetry, CURLINFO_HTTP_CODE);
                        curl_close($chRetry);
                    }

                    APIMonitor::recordGmbHit($httpCode === 200, $httpCode === 200 ? null : "HTTP $httpCode error", $accountIdentifier);
                    
                    write_debug_log('API', "Google Review Reply Publish Response Code: HTTP $httpCode", $response);

                    if ($httpCode === 200) {
                        $publishedToGoogle = true;
                    } else {
                        error_log("Failed to publish reply to Google Reviews: HTTP $httpCode, response: $response");
                    }
                }
            }
            
            $db->saveReviewReply($reviewId, $replyText);

            if ($isFreeTrial) {
                $rawRulesCheck['trial_replies_used'] = min(3, $trialUsedCheck + 1);
                $db->updateBusiness($placeId, ['auto_reply_rules' => json_encode($rawRulesCheck, JSON_UNESCAPED_UNICODE)]);
                $business = $db->getBusinessByOwnerId($ownerId);
            }

            if ($review && !empty($review['google_review_id'])) {
                if ($publishedToGoogle) {
                    $successMsg = 'Reply saved and successfully published to Google!';
                } else {
                    $successMsg = 'Reply saved locally, but failed to publish to Google Business Profile (connection error).';
                }
            } else {
                $successMsg = 'Reply saved successfully!';
            }
            }
        } else {
            $errorMsg = 'Failed to save reply: Invalid input.';
        }
    } elseif ($action === 'sync_reviews') {
        $googleLocationName = $business['google_location_name'] ?? '';
        require_once __DIR__ . '/../../modules/auth/auth.php';
        $accessToken = AuthController::getOrRefreshAccessToken($business);
        
        if (empty($googleLocationName) && $accessToken) {
            // Attempt to auto-discover location name if tokens exist
            $disc = AuthController::fetchGoogleBusinessLocations($accessToken);
            if (!empty($disc)) {
                foreach ($disc as $d) {
                    $dLoc = $d['google_location_name'] ?? ($d['location_name'] ?? '');
                    if (!empty($d['place_id']) && $d['place_id'] === $placeId) {
                        $googleLocationName = $dLoc;
                        break;
                    }
                }
                if (empty($googleLocationName)) {
                    $googleLocationName = $disc[0]['google_location_name'] ?? ($disc[0]['location_name'] ?? '');
                }
                if (!empty($googleLocationName)) {
                    $db->updateBusiness($placeId, ['google_location_name' => $googleLocationName]);
                    $business['google_location_name'] = $googleLocationName;
                }
            }
        }

        if (empty($googleLocationName)) {
            $lastErr = $_SESSION['g_api_last_error'] ?? '';
            if (!empty($lastErr)) {
                if (stripos($lastErr, 'quota') !== false || stripos($lastErr, 'RESOURCE_EXHAUSTED') !== false) {
                    $errorMsg = 'This business is not connected to a Google Business Profile location. Reason: Google API quota limit exceeded.';
                } else {
                    $errorMsg = 'This business is not connected to a Google Business Profile location. Reason: ' . $lastErr;
                }
            } else {
                $errorMsg = 'This business is not connected to a Google Business Profile location. Please click "Authorize Google for Review Replies" to connect.';
            }
        } else {
            if (!$accessToken) {
                $errorMsg = 'Google account connection is invalid or expired. Please re-authorize your Google account.';
            } else {
                // Ensure $googleLocationName has accounts/{accountId}/ prefix for Google My Business v4 API
                if (strpos($googleLocationName, 'accounts/') === false) {
                    $owner = $db->getUserById($business['owner_id']);
                    $accId = !empty($owner['google_id']) ? $owner['google_id'] : '';
                    if (!$accId && !empty($_SESSION['google_connected_user']['sub'])) {
                        $accId = $_SESSION['google_connected_user']['sub'];
                    }
                    if (!$accId) {
                        // Check saved persistent account data first to avoid repeated API calls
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
                        require_once __DIR__ . '/../../modules/api_monitor/api_monitor.php';
                        if (APIMonitor::canMakeGmbCall()) {
                            APIMonitor::recordGmbHit(true);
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
                                // Save permanently to prevent any future API calls for this account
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

                require_once __DIR__ . '/../../modules/api_monitor/api_monitor.php';
                $ownerUserObj = $db->getUserById($business['owner_id']);
                $accountIdentifier = $ownerUserObj['email'] ?? ($business['business_name'] ?? 'General');

                if (!APIMonitor::canMakeGmbCall()) {
                    $errorMsg = "Google Business Management API monthly hit limit reached (600/600 hits). Quota will reset on the 1st of next month.";
                } else {
                $url = "https://mybusiness.googleapis.com/v4/{$googleLocationName}/reviews";
                
                write_debug_log('Sync', "Initiating Google Reviews Sync Request: $url");

                $ch = curl_init();
                curl_setopt($ch, CURLOPT_URL, $url);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_HTTPHEADER, [
                    'Authorization: Bearer ' . $accessToken
                ]);
                curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                curl_setopt($ch, CURLOPT_TIMEOUT, 15);
                $response = curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);

                // Rate limit backoff retry on HTTP 429
                if ($httpCode === 429) {
                    sleep(2);
                    $chRetry = curl_init();
                    curl_setopt($chRetry, CURLOPT_URL, $url);
                    curl_setopt($chRetry, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($chRetry, CURLOPT_HTTPHEADER, [
                        'Authorization: Bearer ' . $accessToken
                    ]);
                    curl_setopt($chRetry, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chRetry, CURLOPT_SSL_VERIFYHOST, 2);
                    curl_setopt($chRetry, CURLOPT_TIMEOUT, 15);
                    $response = curl_exec($chRetry);
                    $httpCode = curl_getinfo($chRetry, CURLINFO_HTTP_CODE);
                    curl_close($chRetry);
                }

                APIMonitor::recordGmbHit($httpCode === 200, $httpCode === 200 ? null : "HTTP $httpCode", $accountIdentifier);
                
                write_debug_log('Sync', "Google Reviews Sync Response Code: HTTP $httpCode", $response);
                
                if ($httpCode === 200) {
                    $reviewsData = json_decode($response, true);
                    $count = 0;
                    if (!empty($reviewsData['reviews'])) {
                        foreach ($reviewsData['reviews'] as $r) {
                            $ratingMap = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];
                            $rating = isset($ratingMap[$r['starRating']]) ? $ratingMap[$r['starRating']] : 5;
                            $comment = isset($r['comment']) ? $r['comment'] : '';
                            
                            $db->saveSyncedReview($placeId, [
                                'google_review_id' => $r['name'],
                                'reviewer_name' => isset($r['reviewer']['displayName']) ? $r['reviewer']['displayName'] : 'Anonymous',
                                'reviewer_avatar' => isset($r['reviewer']['profilePhotoUrl']) ? $r['reviewer']['profilePhotoUrl'] : null,
                                'rating' => $rating,
                                'review_text' => $comment,
                                'review_date' => isset($r['createTime']) ? date('M d, Y', strtotime($r['createTime'])) : date('M d, Y'),
                                'reply_text' => isset($r['reviewReply']['comment']) ? $r['reviewReply']['comment'] : (isset($r['developerReply']['comment']) ? $r['developerReply']['comment'] : null),
                                'source' => 'Google'
                            ]);
                            $count++;
                        }
                        $db->updateBusiness($placeId, ['last_review_sync_at' => date('Y-m-d H:i:s')]);
                        $business = $db->getBusinessByOwnerId($ownerId);
                        $successMsg = "Successfully synced $count reviews from Google Business Profile!";
                    } else {
                        $db->updateBusiness($placeId, ['last_review_sync_at' => date('Y-m-d H:i:s')]);
                        $business = $db->getBusinessByOwnerId($ownerId);
                        $successMsg = "No reviews found in Google Business Profile.";
                    }
                } else {
                    $errText = "HTTP $httpCode error";
                    $resArr = json_decode($response, true);
                    if (isset($resArr['error']['message'])) {
                        $errText = $resArr['error']['message'];
                    }
                    if (stripos($errText, 'quota') !== false || stripos($errText, 'RESOURCE_EXHAUSTED') !== false || stripos($errText, 'Requests per minute') !== false) {
                        $errText = "Google API quota limit exceeded.";
                    }
                    $errorMsg = "Failed to sync reviews from Google: " . $errText;
                    write_debug_log('Sync Error', "Failed to sync reviews: HTTP $httpCode", $response);
                }
                }
            }
        }
    } elseif ($action === 'delete_review') {
        $reviewId = isset($_POST['review_id']) ? (int)$_POST['review_id'] : 0;
        if ($reviewId > 0) {
            $deleted = $db->deleteReview($reviewId, $placeId);
            if ($deleted) {
                $successMsg = 'Review deleted successfully from your records.';
            } else {
                $errorMsg = 'Failed to delete review.';
            }
        } else {
            $errorMsg = 'Invalid review selected for deletion.';
        }
    } elseif ($action === 'google_connect') {
        $connect = isset($_POST['connect']) ? (int)$_POST['connect'] : 0;
        if (!$connect) {
            $db->updateBusiness($placeId, [
                'google_connected' => 0,
                'google_access_token' => null,
                'google_refresh_token' => null,
                'google_token_expires' => null,
                'google_location_name' => null
            ]);
        } else {
            $db->updateBusiness($placeId, ['google_connected' => 1]);
        }
        $business = $db->getBusinessByOwnerId($ownerId);
        $successMsg = $connect ? "Connected to Google Business Profile." : "Disconnected from Google Business Profile.";
    } elseif ($action === 'auto_reply_settings') {
        $autoReplyEnabled = isset($_POST['auto_reply_enabled']) ? (int)$_POST['auto_reply_enabled'] : 0;
        $ownerUser = $db->getUserById($ownerId);
        $currentPlan = $ownerUser['payment_plan'] ?? ($ownerUser['plan'] ?? 'Free Trial');
        $isFreeTrial = in_array($currentPlan, ['Free Trial', 'Free Plan', '']);
        if ($isFreeTrial && $autoReplyEnabled == 1) {
            $autoReplyEnabled = 0;
            $errorMsg = "AI Auto-Reply is not available during the Free Trial. Upgrade to a Pro plan to enable hands-free automated replies!";
        } elseif (!$isPro && $autoReplyEnabled == 1) {
            $autoReplyEnabled = 0;
            $errorMsg = "AI Auto-Reply is only available on Pro plans. Upgrade to a Pro plan to enable hands-free automated replies!";
        }

        $rawExisting = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
        if (!is_array($rawExisting)) $rawExisting = [];

        // Only keep: Sign-off Signature, Custom AI Instructions, and Enable/Disable option
        $rules = array_merge($rawExisting, [
            'signoff' => isset($_POST['signoff']) ? trim($_POST['signoff']) : '',
            'custom_instructions' => isset($_POST['custom_instructions']) ? trim($_POST['custom_instructions']) : ''
        ]);
        
        $db->updateBusiness($placeId, [
            'auto_reply_enabled' => $autoReplyEnabled,
            'auto_reply_rules' => json_encode($rules, JSON_UNESCAPED_UNICODE)
        ]);
        $business = $db->getBusinessByOwnerId($ownerId);
        if (empty($errorMsg)) {
            $successMsg = "Review Reply AI Settings updated successfully.";
        }
    } elseif ($action === 'confirm_google_business') {
        if (!empty($_SESSION['google_oauth_tokens'])) {
            $tokens = $_SESSION['google_oauth_tokens'];
            $discovered = !empty($_SESSION['discovered_businesses']) ? $_SESSION['discovered_businesses'] : [];
            $selectedIndex = isset($_POST['selected_business_index']) && $_POST['selected_business_index'] !== '' ? (int)$_POST['selected_business_index'] : -1;
            
            $updateFields = [
                'google_connected' => 1,
                'google_access_token' => $tokens['access_token'],
                'google_token_expires' => $tokens['token_expires']
            ];
            if (!empty($tokens['refresh_token'])) {
                $updateFields['google_refresh_token'] = $tokens['refresh_token'];
            }

            if ($selectedIndex >= 0 && isset($discovered[$selectedIndex])) {
                $chosen = $discovered[$selectedIndex];
                $locName = $chosen['google_location_name'] ?? ($chosen['location_name'] ?? null);
                if (!empty($locName) && strpos($locName, 'accounts/') === false) {
                    $accId = !empty($_SESSION['google_connected_user']['sub']) ? $_SESSION['google_connected_user']['sub'] : (!empty($_SESSION['google_connected_user']['google_id']) ? $_SESSION['google_connected_user']['google_id'] : '');
                    if ($accId) {
                        $clean = preg_replace('#^locations/#', '', $locName);
                        $locName = "accounts/{$accId}/locations/{$clean}";
                    }
                }
                if ($locName) {
                    $updateFields['google_location_name'] = $locName;
                }
                if (!empty($chosen['place_id'])) {
                    if (empty($business['place_id']) || strpos($business['place_id'], 'ag_') === 0 || strpos($business['place_id'], 'manual_') === 0) {
                        $updateFields['place_id'] = $chosen['place_id'];
                    }
                }
                $businessNameDisplay = $chosen['business_name'] ?? 'Google Business';
                $successMsg = "Successfully connected Google Business: " . htmlspecialchars($businessNameDisplay);
            } else {
                $manualLoc = isset($_POST['manual_location_name']) ? trim($_POST['manual_location_name']) : '';
                if (!empty($manualLoc)) {
                    if (strpos($manualLoc, 'accounts/') === false) {
                        $accId = !empty($_SESSION['google_connected_user']['sub']) ? $_SESSION['google_connected_user']['sub'] : (!empty($_SESSION['google_connected_user']['google_id']) ? $_SESSION['google_connected_user']['google_id'] : '');
                        if ($accId) {
                            $clean = preg_replace('#^locations/#', '', $manualLoc);
                            $manualLoc = "accounts/{$accId}/locations/{$clean}";
                        }
                    }
                    $updateFields['google_location_name'] = $manualLoc;
                }
                $businessNameDisplay = !empty($business['business_name']) ? $business['business_name'] : 'Google Business';
                $successMsg = "Google Account successfully authorized and connected to " . htmlspecialchars($businessNameDisplay) . ".";
            }

            $db->updateBusiness($placeId, $updateFields);
            $business = $db->getBusinessByOwnerId($ownerId);

            unset($_SESSION['google_oauth_tokens'], $_SESSION['google_connected_user'], $_SESSION['discovered_businesses'], $_SESSION['discovered_business'], $_SESSION['g_api_last_error']);
        } else {
            $errorMsg = "Google authorization session expired. Please connect your Google account again.";
        }
    } elseif ($action === 'cancel_google_selection') {
        unset($_SESSION['google_oauth_tokens'], $_SESSION['google_connected_user'], $_SESSION['discovered_businesses'], $_SESSION['discovered_business']);
        $successMsg = "Google authorization was cancelled.";
    }
}

if (isset($_GET['cancel_select'])) {
    unset($_SESSION['google_oauth_tokens'], $_SESSION['google_connected_user'], $_SESSION['discovered_businesses'], $_SESSION['discovered_business']);
    $successMsg = "Google authorization was cancelled.";
}

// Check for pending Google Account authorization awaiting user business selection
$pendingAuthUser = $_SESSION['google_connected_user'] ?? null;
$pendingAuthTokens = $_SESSION['google_oauth_tokens'] ?? null;
$discoveredBusinesses = $_SESSION['discovered_businesses'] ?? [];
$hasPendingAuth = !empty($pendingAuthTokens) && !empty($pendingAuthUser) && (empty($business['google_connected']) || empty($business['google_access_token']) || isset($_GET['select_business']));

// Retrieve filters from GET request
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$ratingFilter = isset($_GET['rating']) ? $_GET['rating'] : '';

// Retrieve matching reviews from DB
$reviews = $db->getReviewsByPlaceId($placeId, $search, $ratingFilter);

// Calculate stats
$totalReviews = count($reviews);
$repliedCount = 0;
foreach ($reviews as $r) { if (!empty($r['reply_text'])) $repliedCount++; }

// Parse Auto-Reply rules & Review Reply AI Settings (Only Signoff and Custom Instructions)
$rawRules = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
$autoReplyRules = array_merge([
    'signoff' => '',
    'custom_instructions' => '',
    'trial_replies_used' => 0
], is_array($rawRules) ? $rawRules : []);

$ownerUser = $db->getUserById($ownerId);
$currentPlan = $ownerUser['payment_plan'] ?? ($ownerUser['plan'] ?? 'Free Trial');
$isFreeTrial = in_array($currentPlan, ['Free Trial', 'Free Plan', '']);
$trialRepliesUsed = isset($rawRules['trial_replies_used']) ? (int)$rawRules['trial_replies_used'] : 0;

$lastSyncDisplay = !empty($business['last_review_sync_at'])
    ? date('M d, Y h:i A', strtotime($business['last_review_sync_at']))
    : 'Never';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews Management & AI Replies | Reviqx AI</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" type="image/jpeg" href="uploads/img/icon.jpeg">
    <style>
        :root {
            --brand-green: var(--rx-deep-blue);
            --brand-green-dark: var(--rx-deep-blue);
            --brand-green-light: var(--rx-cloud-white);
            --brand-green-border: var(--rx-ice-blue);
            --brand-green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --ai-indigo: var(--rx-steel-blue);
            --ai-indigo-dark: var(--rx-steel-blue);
            --ai-indigo-light: var(--rx-cloud-white);
            --ai-indigo-border: var(--rx-ice-blue);
            --star-gold: #F59E0B;
            --red-500: #EF4444;
            --red-600: #DC2626;
            --red-50: #FEF2F2;
            --red-200: #FECACA;
            --amber-500: #F59E0B;
            --amber-50: #FFFBEB;
            --amber-200: #FDE68A;
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-ice-blue);
            --gray-300: var(--rx-ice-blue);
            --gray-400: var(--rx-steel-blue);
            --gray-500: var(--rx-text-secondary);
            --gray-600: var(--rx-deep-blue);
            --gray-700: var(--rx-deep-blue);
            --gray-800: var(--rx-navy);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-xs: 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06), 0 1px 2px rgba(15, 23, 42, 0.04);
            --shadow-md: 0 4px 16px -2px rgba(15, 23, 42, 0.08), 0 2px 6px -1px rgba(15, 23, 42, 0.04);
            --shadow-lg: 0 10px 25px -4px rgba(15, 23, 42, 0.1), 0 4px 10px -2px rgba(15, 23, 42, 0.04);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 16px;
            --radius-full: 9999px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--rx-cloud-white);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.25rem;
            width: 100%;
            max-width: 1280px;
            margin: 0 auto;
            overflow-x: hidden;
        }

        @media (max-width: 768px) {
            .main-content { padding: 1.25rem 1rem; }
        }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-left: 4px solid var(--brand-green);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.6rem;
            margin-bottom: 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1.25rem;
            flex-wrap: wrap;
            box-shadow: var(--shadow-sm);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-banner-icon {
            width: 46px;
            height: 46px;
            border-radius: var(--radius-md);
            background: var(--brand-green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.28);
        }

        .header-banner-info h1 {
            font-size: 1.3rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.25;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.82rem;
            color: var(--gray-500);
            font-weight: 500;
            margin-top: 0.2rem;
        }

        .header-banner-stats {
            display: flex;
            gap: 0.6rem;
        }

        .header-stat {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.45rem 0.9rem;
            text-align: center;
            min-width: 72px;
            transition: transform 0.15s ease;
        }

        .header-stat:hover {
            transform: translateY(-1px);
            background: var(--white);
        }

        .header-stat .stat-value {
            font-size: 1.2rem;
            font-weight: 800;
            color: var(--brand-green-dark);
            line-height: 1;
        }

        .header-stat.stat-pending .stat-value {
            color: var(--amber-500);
        }

        .header-stat .stat-label {
            font-size: 0.65rem;
            color: var(--gray-400);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-top: 0.25rem;
        }

        /* ── Alerts ── */
        .alert {
            padding: 0.85rem 1.15rem;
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
        .alert-title { font-weight: 700; font-size: 0.85rem; margin-bottom: 0.15rem; }

        .alert-success {
            background: var(--brand-green-light);
            border: 1px solid var(--brand-green-border);
            border-left: 4px solid var(--brand-green);
            color: var(--rx-deep-blue);
        }
        .alert-success .alert-title { color: var(--rx-deep-blue); }
        .alert-success .alert-icon { color: var(--brand-green); }

        .alert-error {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            border-left: 4px solid var(--red-500);
            color: #991B1B;
        }
        .alert-error .alert-title { color: var(--red-600); }
        .alert-error .alert-icon { color: var(--red-500); }

        /* ══════════════════════════════════════════════════════════════
           GOOGLE GMAIL AUTHORIZATION CARD (EXACTLY MATCHING ONBOARDING STEP 1)
           ══════════════════════════════════════════════════════════════ */
        .google-auth-card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 2.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }

        .step-hero {
            text-align: center;
            padding: 0.5rem 0.5rem 0.5rem;
            max-width: 480px;
            margin: 0 auto;
        }

        .step-hero-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: var(--rx-white);
            border: 1px solid var(--gray-200);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
        }

        .step-hero h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.4rem;
            letter-spacing: -0.01em;
        }

        .step-hero p {
            font-size: 0.85rem;
            color: var(--gray-500);
            line-height: 1.5;
            margin-bottom: 1.5rem;
        }

        .btn-google-auth {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            width: 100%;
            padding: 0.85rem 1.25rem;
            background: var(--rx-white);
            color: var(--rx-deep-blue);
            border: 1.5px solid var(--rx-border);
            border-radius: var(--radius-md);
            font-size: 0.92rem;
            font-weight: 600;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease;
        }

        .btn-google-auth:hover {
            background: var(--rx-cloud-white);
            border-color: var(--rx-text-secondary);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            transform: translateY(-1px);
            color: var(--rx-navy);
        }

        /* ── Discovered Business Selection Styles ── */
        .google-user-chip {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 0.95rem;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            margin-bottom: 1.25rem;
            font-size: 0.82rem;
        }
        .google-user-chip .chip-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--gray-700);
        }
        .google-user-chip .chip-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: var(--rx-deep-blue);
            flex-shrink: 0;
        }
        .google-user-chip .chip-switch {
            font-size: 0.76rem;
            font-weight: 600;
            color: var(--gray-600);
            text-decoration: none;
            padding: 0.25rem 0.6rem;
            border-radius: 4px;
            border: 1px solid var(--gray-200);
            background: var(--rx-white);
            transition: all 0.15s;
        }
        .google-user-chip .chip-switch:hover {
            border-color: var(--gray-400);
            color: var(--gray-900);
            background: var(--gray-50);
        }
        .location-select-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.85rem;
            padding: 0.95rem 1.15rem;
            background: var(--rx-white);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-md);
            margin-bottom: 0.65rem;
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: left;
        }
        .location-select-card:hover {
            border-color: var(--brand-green);
            background: var(--rx-cloud-white);
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }
        .location-select-card.selected {
            border-color: var(--brand-green) !important;
            background: var(--brand-green-light) !important;
            box-shadow: 0 0 0 2px rgba(52,168,83,0.18) !important;
        }
        .location-item-info {
            flex: 1;
            min-width: 0;
        }
        .location-item-title {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--gray-900);
            margin-bottom: 0.2rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .location-item-subtitle {
            font-size: 0.78rem;
            color: var(--gray-500);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .location-item-radio {
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 2px solid var(--gray-300);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: var(--rx-white);
            transition: all 0.15s ease;
        }
        .location-select-card.selected .location-item-radio {
            border-color: var(--brand-green);
            background: var(--brand-green);
            color: var(--rx-white);
        }

        /* ══════════════════════════════════════════════════════════════
           REVIEW & AUTO-REPLY SETTINGS (MODERN, STYLISH & CLEAN)
           ══════════════════════════════════════════════════════════════ */
        .page-settings-top {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.4rem 1.6rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            position: relative;
        }

        .settings-top-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--gray-100);
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .settings-top-title {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            font-size: 0.98rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        .settings-icon-badge {
            width: 28px;
            height: 28px;
            border-radius: 8px;
            background: var(--brand-green-light);
            color: var(--brand-green-dark);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sync-badge-active {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            color: var(--gray-600);
            font-size: 0.75rem;
            font-weight: 600;
            padding: 0.3rem 0.75rem;
            border-radius: var(--radius-full);
        }

        .sync-pulse-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--brand-green);
            box-shadow: 0 0 0 2px rgba(16, 185, 129, 0.25);
            animation: pulseDot 2s infinite ease-in-out;
        }

        @keyframes pulseDot {
            0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
            70% { transform: scale(1); box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
            100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Google Sync Status Row (No location string, No Disconnect button) */
        .google-sync-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(145deg, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 100%);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.75rem 1.1rem;
            margin-bottom: 1.15rem;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .google-sync-left {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.75rem;
            padding: 0.25rem 0.7rem;
            border-radius: var(--radius-full);
            font-weight: 700;
            letter-spacing: 0.02em;
        }
        .status-connected {
            background: var(--brand-green-light);
            border: 1px solid var(--brand-green-border);
            color: var(--rx-deep-blue);
        }
        .status-disconnected {
            background: var(--red-50);
            border: 1px solid var(--red-200);
            color: var(--red-600);
        }

        .google-sync-right {
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* Settings Form: Only 3 options (Toggle, Signoff, Instructions) */
        .settings-modern-form {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .settings-inputs-grid {
            display: grid;
            grid-template-columns: auto 1fr 1.3fr auto;
            gap: 1rem;
            align-items: flex-end;
        }

        @media (max-width: 1024px) {
            .settings-inputs-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 640px) {
            .settings-inputs-grid {
                grid-template-columns: 1fr;
            }
        }

        .setting-field-group {
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .setting-label {
            font-size: 0.74rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--gray-600);
            display: flex;
            align-items: center;
            gap: 0.35rem;
        }

        .setting-hint {
            font-size: 0.7rem;
            color: var(--gray-400);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* Modern iOS Toggle Card */
        .ios-toggle-card {
            display: inline-flex;
            align-items: center;
            gap: 0.75rem;
            background: var(--gray-50);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 0.48rem 0.85rem;
            cursor: pointer;
            height: 38px;
            transition: all 0.2s ease;
            user-select: none;
        }

        .ios-toggle-card:hover {
            border-color: var(--brand-green-border);
            background: var(--brand-green-light);
        }

        .ios-switch {
            position: relative;
            display: inline-block;
            width: 36px;
            height: 20px;
            flex-shrink: 0;
        }

        .ios-switch input {
            opacity: 0;
            width: 0;
            height: 0;
            position: absolute;
        }

        .ios-slider {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: var(--gray-300);
            transition: 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 20px;
        }

        .ios-slider:before {
            position: absolute;
            content: "";
            height: 14px;
            width: 14px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: 0.25s cubic-bezier(0.4, 0, 0.2, 1);
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        }

        .ios-switch input:checked + .ios-slider {
            background: var(--brand-green-gradient);
        }

        .ios-switch input:checked + .ios-slider:before {
            transform: translateX(16px);
        }

        .ios-toggle-text {
            font-size: 0.8rem;
            font-weight: 700;
            color: var(--gray-800);
            white-space: nowrap;
        }

        /* Modern Inputs with Icon prefix */
        .input-icon-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-wrap .icon-prefix {
            position: absolute;
            left: 0.75rem;
            color: var(--gray-400);
            pointer-events: none;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .input-stylish {
            width: 100%;
            height: 38px;
            padding: 0.45rem 0.75rem 0.45rem 2.25rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.82rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .input-stylish:focus {
            border-color: var(--brand-green);
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.14);
        }

        .input-stylish::placeholder {
            color: var(--gray-400);
            font-size: 0.8rem;
        }

        /* Action Buttons */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.5rem 1rem;
            font-size: 0.82rem;
            font-weight: 700;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.18s ease;
            border: none;
            font-family: inherit;
            white-space: nowrap;
            line-height: 1;
        }

        .btn-primary {
            background: var(--brand-green-gradient);
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(16, 185, 129, 0.25);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.35);
            transform: translateY(-1px);
        }
        .btn-primary:active {
            transform: translateY(0);
        }

        .btn-outline {
            background: var(--white);
            color: var(--gray-700);
            border: 1.5px solid var(--gray-200);
        }
        .btn-outline:hover {
            border-color: var(--gray-300);
            background: var(--gray-50);
            color: var(--gray-900);
            transform: translateY(-1px);
        }

        .btn-ai-action {
            background: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-steel-blue) 100%);
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.25);
        }
        .btn-ai-action:hover {
            box-shadow: 0 4px 14px rgba(99, 102, 241, 0.35);
            transform: translateY(-1px);
        }

        .btn-ai-regen {
            background: var(--white);
            color: var(--ai-indigo-dark);
            border: 1.5px solid var(--ai-indigo-border);
        }
        .btn-ai-regen:hover {
            background: var(--ai-indigo-light);
            border-color: var(--ai-indigo);
            transform: translateY(-1px);
        }

        .btn-sm {
            height: 34px;
            padding: 0 0.85rem;
            font-size: 0.78rem;
        }

        .btn-fetch {
            background: var(--brand-green-gradient);
            color: var(--rx-white);
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.2);
            height: 32px;
            padding: 0 0.85rem;
            font-size: 0.76rem;
        }
        .btn-fetch:hover {
            box-shadow: 0 3px 10px rgba(16, 185, 129, 0.3);
            transform: translateY(-1px);
        }

        .btn-icon-delete {
            width: 32px;
            height: 32px;
            padding: 0;
            border-radius: var(--radius-sm);
            background: var(--white);
            border: 1.5px solid var(--gray-200);
            color: var(--gray-400);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .btn-icon-delete:hover {
            background: var(--red-50);
            border-color: var(--red-200);
            color: var(--red-600);
            transform: translateY(-1px);
        }

        /* ══════════════════════════════════════════════════════════════
           SEARCH & FILTER BAR
           ══════════════════════════════════════════════════════════════ */
        .search-filter-bar {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 0.75rem 1.1rem;
            margin-bottom: 1.25rem;
            box-shadow: var(--shadow-xs);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .filter-form {
            display: flex;
            gap: 0.65rem;
            flex-wrap: wrap;
            align-items: center;
            flex: 1;
        }

        .filter-input-search {
            flex: 1;
            min-width: 220px;
            height: 34px;
            padding: 0 0.75rem 0 2.1rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.82rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s;
        }
        .filter-input-search:focus {
            border-color: var(--brand-green);
        }

        .filter-select {
            width: 145px;
            height: 34px;
            padding: 0 0.65rem;
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-700);
            background: var(--white);
            outline: none;
            cursor: pointer;
        }
        .filter-select:focus {
            border-color: var(--brand-green);
        }

        .filter-meta-count {
            font-size: 0.8rem;
            color: var(--gray-500);
            font-weight: 600;
            white-space: nowrap;
        }

        /* ══════════════════════════════════════════════════════════════
           REVIEWS LIST VIEW (CLEAN, MODERN, SPACIOUS LIST)
           ══════════════════════════════════════════════════════════════ */
        .reviews-feed-container {
            width: 100%;
        }

        .reviews-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
            width: 100%;
        }

        .review-list-item {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.35rem 1.6rem;
            box-shadow: var(--shadow-xs);
            transition: box-shadow 0.2s ease, border-color 0.2s ease, transform 0.15s ease;
            position: relative;
        }

        .review-list-item:hover {
            box-shadow: var(--shadow-md);
            border-color: var(--gray-300);
        }

        .review-item-main {
            display: flex;
            align-items: flex-start;
            gap: 1.25rem;
        }

        /* Left Avatar Column */
        .review-avatar-col {
            flex-shrink: 0;
            padding-top: 0.1rem;
        }

        .reviewer-avatar {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--gray-100);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        .reviewer-avatar-placeholder {
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--rx-ice-blue) 0%, var(--rx-ice-blue) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            font-weight: 800;
            color: var(--gray-700);
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        /* Center Content Column */
        .review-body-col {
            flex: 1;
            min-width: 0;
        }

        .review-top-meta {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            margin-bottom: 0.45rem;
        }

        .reviewer-heading {
            display: flex;
            align-items: center;
            gap: 0.55rem;
            flex-wrap: wrap;
        }

        .reviewer-name {
            font-size: 0.95rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.01em;
        }

        .source-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.15rem 0.5rem;
            border-radius: var(--radius-full);
            background: var(--gray-100);
            color: var(--gray-600);
            letter-spacing: 0.02em;
        }

        .review-date-bullet {
            color: var(--gray-300);
            font-size: 0.75rem;
        }

        .review-date-text {
            font-size: 0.76rem;
            color: var(--gray-400);
            font-weight: 500;
        }

        .stars-rating-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }

        .stars-icons {
            color: var(--star-gold);
            font-size: 1.1rem;
            letter-spacing: 0.05em;
            line-height: 1;
        }

        .rating-number {
            font-size: 0.78rem;
            font-weight: 700;
            color: var(--gray-600);
        }

        .review-text-content {
            margin-top: 0.35rem;
        }

        .review-text {
            color: var(--gray-700);
            font-size: 0.9rem;
            line-height: 1.6;
            word-break: break-word;
        }

        .review-text.text-muted {
            color: var(--gray-400);
            font-style: italic;
        }

        /* ── Right Action Column (Desktop) ── */
        .review-actions-col {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            justify-content: space-between;
            gap: 0.75rem;
            flex-shrink: 0;
            min-width: 140px;
        }

        .review-status-wrap {
            display: flex;
            align-items: center;
        }

        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.7rem;
            border-radius: var(--radius-full);
            letter-spacing: 0.02em;
            text-transform: uppercase;
        }

        .badge-replied {
            background: var(--brand-green-light);
            border: 1px solid var(--brand-green-border);
            color: var(--rx-deep-blue);
        }

        .badge-pending {
            background: var(--amber-50);
            border: 1px solid var(--amber-200);
            color: #92400E;
        }

        .status-pulse-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--amber-500);
        }

        .review-item-buttons {
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }

        /* ══════════════════════════════════════════════════════════════
           PUBLISHED REVIEW REPLY BOX (AUTHENTIC GOOGLE THREAD STYLE)
           ══════════════════════════════════════════════════════════════ */
        .reply-box-modern {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 100%);
            border: 1.5px solid var(--rx-ice-blue);
            border-left: 3.5px solid var(--brand-green);
            border-radius: var(--radius-md);
            padding: 0.9rem 1.15rem;
            margin-top: 0.95rem;
            position: relative;
        }

        .reply-header-modern {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.45rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .reply-owner-tag {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-weight: 800;
            font-size: 0.8rem;
            color: var(--rx-deep-blue);
        }

        .owner-avatar-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--brand-green-gradient);
            color: var(--rx-white);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.65rem;
        }

        .published-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-size: 0.7rem;
            font-weight: 700;
            color: var(--rx-deep-blue);
            background: var(--rx-ice-blue);
            padding: 0.18rem 0.6rem;
            border-radius: var(--radius-full);
        }

        .reply-text-modern {
            font-size: 0.86rem;
            color: var(--gray-700);
            line-height: 1.55;
            word-break: break-word;
        }

        /* ══════════════════════════════════════════════════════════════
           INLINE AI REVIEW REPLY & CUSTOM REPLY COMPOSER PANEL
           ══════════════════════════════════════════════════════════════ */
        .ai-panel-modern {
            background: linear-gradient(145deg, var(--rx-white) 0%, var(--rx-cloud-white) 100%);
            border: 1.5px solid var(--ai-indigo-border);
            border-radius: var(--radius-md);
            padding: 1.15rem 1.35rem;
            margin-top: 1rem;
            display: none;
            box-shadow: 0 6px 20px rgba(99, 102, 241, 0.08);
            position: relative;
            animation: slideDownFade 0.25s ease-out;
        }

        @keyframes slideDownFade {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .ai-panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.85rem;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .ai-title-wrap {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            font-weight: 800;
            font-size: 0.88rem;
            color: var(--rx-deep-blue);
        }

        .ai-sparkle-icon {
            width: 24px;
            height: 24px;
            border-radius: 7px;
            background: linear-gradient(135deg, var(--rx-steel-blue) 0%, var(--rx-steel-blue) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.35);
        }

        .char-counter-pill {
            font-size: 0.74rem;
            font-weight: 700;
            padding: 0.2rem 0.65rem;
            border-radius: var(--radius-full);
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            letter-spacing: 0.02em;
            transition: all 0.2s ease;
        }
        .char-counter-pill.warning {
            background: #FEF3C7;
            color: #B45309;
        }
        .char-counter-pill.danger {
            background: #FEE2E2;
            color: #DC2626;
        }

        .ai-textarea-modern {
            width: 100%;
            min-height: 85px;
            padding: 0.8rem 0.95rem;
            border: 1.5px solid var(--gray-300);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.88rem;
            color: var(--gray-900);
            background: var(--white);
            resize: vertical;
            outline: none;
            line-height: 1.55;
            transition: border-color 0.2s, box-shadow 0.2s;
        }

        .ai-textarea-modern:focus {
            border-color: var(--ai-indigo);
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        .ai-panel-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 0.85rem;
            flex-wrap: wrap;
            gap: 0.6rem;
        }

        .ai-panel-hint {
            font-size: 0.74rem;
            color: var(--gray-500);
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .ai-panel-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* ── Empty State ── */
        .empty-state {
            text-align: center;
            padding: 4rem 1.5rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            width: 100%;
        }
        .empty-state-icon {
            display: block;
            margin: 0 auto 0.85rem;
            color: var(--gray-300);
        }
        .empty-state-title {
            color: var(--gray-700);
            font-size: 1rem;
            font-weight: 700;
        }
        .empty-state-desc {
            color: var(--gray-400);
            font-size: 0.84rem;
            margin-top: 0.3rem;
        }

        /* ── Responsive Reflow for Mobile & Tablet ── */
        @media (max-width: 768px) {
            .review-item-main {
                flex-direction: column;
                gap: 0.85rem;
            }

            .review-avatar-col {
                display: flex;
                align-items: center;
                gap: 0.75rem;
            }

            .review-actions-col {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                margin-top: 0.85rem;
                padding-top: 0.85rem;
                border-top: 1px solid var(--gray-100);
            }

            .review-item-buttons {
                width: auto;
            }

            .ai-panel-footer {
                flex-direction: column;
                align-items: stretch;
            }

            .ai-panel-actions {
                justify-content: flex-end;
            }

            .header-banner-stats {
                width: 100%;
                justify-content: space-between;
            }
            .header-stat {
                flex: 1;
            }
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(8px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.3s ease both; }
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
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>Reviews & AI Review Reply</h1>
                        <p class="header-subtitle">Manage customer reviews, auto-sync from Google, and publish AI responses with smart rate pacing.</p>
                    </div>
                </div>
                <div class="header-banner-stats">
                    <div class="header-stat">
                        <span class="stat-value"><?php echo $totalReviews; ?></span>
                        <span class="stat-label">Total</span>
                    </div>
                    <div class="header-stat">
                        <span class="stat-value"><?php echo $repliedCount; ?></span>
                        <span class="stat-label">Replied</span>
                    </div>
                    <div class="header-stat stat-pending">
                        <span class="stat-value"><?php echo $totalReviews - $repliedCount; ?></span>
                        <span class="stat-label">Pending</span>
                    </div>
                </div>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php if (!empty($successMsg)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Success</p>
                        <p><?php echo htmlspecialchars($successMsg); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMsg)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Notice</p>
                        <p><?php echo htmlspecialchars($errorMsg); ?></p>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($hasPendingAuth): ?>
                <!-- ═══════ STEP 2: SELECT GOOGLE BUSINESS FROM AUTHORIZED ACCOUNT ═══════ -->
                <div class="google-auth-card animate-fade">
                    <div style="max-width: 580px; margin: 0 auto;">
                        <!-- Connected Google Account Chip with Switch option -->
                        <div class="google-user-chip">
                            <div class="chip-left">
                                <span class="chip-dot"></span>
                                <span>Authorized Google Account: <strong><?php echo htmlspecialchars($pendingAuthUser['email']); ?></strong></span>
                            </div>
                            <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" class="chip-switch">Switch Google Account</a>
                        </div>

                        <div style="margin-bottom: 1.25rem; text-align: left;">
                            <h3 style="font-size: 1.2rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.35rem;">
                                Select Your Google Business
                            </h3>
                            <p style="font-size: 0.83rem; color: var(--gray-500); line-height: 1.45; margin-bottom: 0;">
                                We found the following Google Business profiles available under your authorized Google account. Please select your Google Business before connecting it to the platform:
                            </p>
                        </div>

                        <?php if (!empty($discoveredBusinesses)): ?>
                            <form method="POST" action="index.php?route=business/reviews" id="form-confirm-business">
                                <input type="hidden" name="action" value="confirm_google_business">
                                <input type="hidden" name="selected_business_index" id="selected_business_index" value="">

                                <div style="display: flex; flex-direction: column; gap: 0.65rem; margin-bottom: 1.25rem;">
                                    <?php foreach ($discoveredBusinesses as $index => $disc): ?>
                                        <?php 
                                            $isMatch = (!empty($disc['place_id']) && $disc['place_id'] === $placeId) || 
                                                       (!empty($disc['business_name']) && !empty($business['business_name']) && strcasecmp(trim($disc['business_name']), trim($business['business_name'])) === 0);
                                        ?>
                                        <div class="location-select-card" id="business-card-<?php echo $index; ?>" onclick="chooseBusiness(<?php echo $index; ?>, '<?php echo addslashes(htmlspecialchars($disc['business_name'])); ?>')">
                                            <div class="location-item-info">
                                                <div class="location-item-title">
                                                    <?php echo htmlspecialchars($disc['business_name']); ?>
                                                    <?php if ($isMatch): ?>
                                                        <span style="font-size:0.68rem; font-weight:700; color:var(--rx-deep-blue); background:var(--rx-ice-blue); padding:0.15rem 0.5rem; border-radius:999px; margin-left:0.4rem; vertical-align:middle;">Matches current business</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="location-item-subtitle"><?php echo htmlspecialchars($disc['address'] ?: 'Google Business Profile'); ?></div>
                                            </div>
                                            <div class="location-item-radio" id="radio-indicator-<?php echo $index; ?>">
                                                <svg class="check-icon" style="display: none;" width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div style="display: flex; gap: 0.75rem; align-items: center;">
                                    <button type="submit" class="btn btn-primary btn-full" id="btn-confirm-business" disabled style="padding: 0.8rem 1.25rem; font-size: 0.9rem;">
                                        Select a Google Business to Connect
                                    </button>
                                    <a href="index.php?route=business/reviews&cancel_select=1" class="btn btn-outline" style="padding: 0.8rem 1.15rem; font-size: 0.85rem;">Cancel</a>
                                </div>
                            </form>
                        <?php else: ?>
                            <div style="background: var(--gray-50); border: 1px solid var(--gray-200); border-radius: var(--radius-md); padding: 1.25rem; margin-bottom: 1.25rem; text-align: left;">
                                <div style="display:flex; align-items:flex-start; gap:0.75rem; margin-bottom:0.75rem;">
                                    <div style="width:32px; height:32px; border-radius:50%; background:#FEE2E2; display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#DC2626" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    </div>
                                    <div style="flex:1;">
                                        <p style="font-size: 0.92rem; color: var(--gray-900); font-weight: 700; margin-bottom: 0.25rem;">
                                            Google Business Authorization Notice
                                        </p>
                                        <?php if (!empty($_SESSION['g_api_last_error'])): ?>
                                            <?php 
                                                $displayErr = $_SESSION['g_api_last_error'];
                                                if (stripos($displayErr, 'quota') !== false || stripos($displayErr, 'RESOURCE_EXHAUSTED') !== false || stripos($displayErr, 'Requests per minute') !== false) {
                                                    $displayErr = 'Google API quota limit exceeded.';
                                                }
                                            ?>
                                            <div style="font-size: 0.82rem; color: #991B1B; line-height: 1.5; margin: 0.5rem 0; background: #FEE2E2; padding: 0.65rem 0.85rem; border-radius: 6px; border-left: 3.5px solid #DC2626;">
                                                <strong>Cause:</strong> <?php echo htmlspecialchars($displayErr); ?>
                                            </div>
                                        <?php else: ?>
                                            <p style="font-size: 0.82rem; color: var(--gray-700); line-height: 1.45; margin-bottom: 0.5rem;">
                                                No Google Business Profiles were returned by Google under <strong><?php echo htmlspecialchars($pendingAuthUser['email']); ?></strong>.
                                            </p>
                                        <?php endif; ?>
                                        <p style="font-size: 0.78rem; color: var(--gray-500); line-height: 1.45; margin-top: 0.5rem; margin-bottom: 0;">
                                            Make sure to authorize the specific Google account that has Manager or Owner access to your Google Business Profile. If your profile is registered under another email, switch accounts below.
                                        </p>
                                    </div>
                                </div>

                                <!-- Manual Location / Direct Connection Option -->
                                <form method="POST" action="index.php?route=business/reviews" style="margin-top: 1.1rem; padding-top: 1rem; border-top: 1px solid var(--gray-200);">
                                    <input type="hidden" name="action" value="confirm_google_business">
                                    <input type="hidden" name="selected_business_index" value="-1">
                                    
                                    <div style="margin-bottom: 0.85rem;">
                                        <label style="display:block; font-size:0.82rem; font-weight:600; color:var(--gray-800); margin-bottom:0.3rem;">
                                            Google Business Profile Location ID / Name (Optional)
                                        </label>
                                        <input type="text" name="manual_location_name" placeholder="e.g. 1234567890 or locations/1234567890" style="width:100%; padding:0.5rem 0.75rem; border:1px solid var(--gray-300); border-radius:6px; font-size:0.82rem;">
                                        <div style="font-size:0.73rem; color:var(--gray-500); margin-top:0.25rem;">
                                            Found in Google Business Profile &rarr; Settings &rarr; Advanced settings &rarr; Business Profile ID.
                                        </div>
                                    </div>

                                    <div style="display:flex; gap:0.6rem; flex-wrap:wrap; align-items:center;">
                                        <button type="submit" class="btn btn-primary btn-sm">
                                            Connect Authorized Account to "<?php echo htmlspecialchars($business['business_name']); ?>"
                                        </button>
                                        <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" class="btn btn-outline btn-sm">
                                            Authorize Different Google Account
                                        </a>
                                        <a href="index.php?route=business/reviews&cancel_select=1" class="btn btn-outline btn-sm">
                                            Cancel
                                        </a>
                                    </div>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php elseif (empty($business['google_connected']) || empty($business['google_access_token'])): ?>
                <!-- ═══════ GOOGLE GMAIL CONNECTION / AUTHORIZATION (EXACTLY MATCHING ONBOARDING STEP 1) ═══════ -->
                <div class="google-auth-card animate-fade">
                    <div class="step-hero" id="google-connect-hero">
                        <div class="step-hero-icon" title="Google My Business">
                            <svg width="32" height="32" viewBox="0 0 48 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <!-- Storefront Canopy/Awning Roof -->
                                <path d="M41 18.5H7L9.2 8C9.5 6.6 10.7 5.5 12.1 5.5H35.9C37.3 5.5 38.5 6.6 38.8 8L41 18.5Z" fill="#1A73E8"/>
                                <!-- Scalloped Awning Folds -->
                                <path d="M7 18.5C7 21.5 9.5 24 12.5 24C15.5 24 18 21.5 18 18.5H7Z" fill="#4285F4"/>
                                <path d="M18 18.5C18 21.5 20.5 24 23.5 24C26.5 24 29 21.5 29 18.5H18Z" fill="#1A73E8"/>
                                <path d="M29 18.5C29 21.5 31.5 24 34.5 24C37.5 24 40 21.5 40 18.5H29Z" fill="#4285F4"/>
                                <path d="M40 18.5C40 21.5 41.5 24 43 24C44.5 24 45 21.5 45 18.5H40Z" fill="#1A73E8"/>
                                <path d="M5 18.5C5 21.5 5.5 24 7 24C8.5 24 9 21.5 9 18.5H5Z" fill="#1A73E8"/>
                                <!-- Awning Striping -->
                                <path d="M12.1 5.5H18V18.5H7L9.2 8C9.5 6.6 10.7 5.5 12.1 5.5Z" fill="#4285F4"/>
                                <path d="M29 5.5H34.5V18.5H29V5.5Z" fill="#4285F4"/>
                                <!-- Storefront Base -->
                                <path d="M10 24V39C10 40.7 11.3 42 13 42H35C36.7 42 38 40.7 38 39V24H10Z" fill="#FFFFFF" stroke="#E2E8F0" stroke-width="1.5"/>
                                <!-- Official Google G Logo inside storefront -->
                                <path d="M30.5 32.5C30.5 32 30.45 31.5 30.35 31H24V33.6H27.7C27.5 34.6 26.9 35.5 26 36.1V38.2H28.8C30.4 36.7 31.4 34.5 31.4 32H30.5Z" fill="#4285F4"/>
                                <path d="M24 39.5C25.9 39.5 27.5 38.9 28.8 38.2L26 36.1C25.2 36.6 24.3 36.9 24 36.9C22.1 36.9 20.6 35.6 20 33.9H17.1V36.1C18.4 38.2 21 39.5 24 39.5Z" fill="#34A853"/>
                                <path d="M20 33.9C19.8 33.4 19.7 32.7 19.7 32C19.7 31.3 19.8 30.6 20 30.1V27.9H17.1C16.5 29.1 16.2 30.5 16.2 32C16.2 33.5 16.5 34.9 17.1 36.1L20 33.9Z" fill="#FBBC05"/>
                                <path d="M24 27.1C25.1 27.1 26 27.5 26.7 28.2L28.8 26.1C27.5 24.9 25.9 24.5 24 24.5C21 24.5 18.4 25.8 17.1 27.9L20 30.1C20.6 28.4 22.1 27.1 24 27.1Z" fill="#EA4335"/>
                            </svg>
                        </div>

                        <h3>Authorize Google Business for Review Replies</h3>
                        <p>Authorize the Google Gmail account that manages your Google Business Profile. This authorization is required for Review Reply to access the Google Business Profile API to sync reviews and publish AI replies.</p>

                        <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" class="btn-google-auth">
                            <svg width="18" height="18" viewBox="0 0 24 24">
                                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                            </svg>
                            <span>Authorize Google Account for Review Replies</span>
                        </a>

                        <div style="margin-top: 1.25rem; padding: 0.85rem 1rem; background: var(--rx-cloud-white); border: 1px solid var(--rx-ice-blue); border-radius: 12px; text-align: left; font-size: 0.78rem; color: var(--rx-deep-blue); display: flex; flex-direction: column; gap: 0.45rem;">
                            <div style="display:flex; align-items:center; gap:0.45rem; color:var(--rx-deep-blue); font-weight:600;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Sign in with the Gmail account managing your Google Business Profile
                            </div>
                            <div style="display:flex; align-items:center; gap:0.45rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--rx-deep-blue);"><polyline points="20 6 9 17 4 12"/></svg>
                                Required for Review Reply API to sync reviews &amp; publish AI replies
                            </div>
                            <div style="display:flex; align-items:center; gap:0.45rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="color:var(--rx-deep-blue);"><polyline points="20 6 9 17 4 12"/></svg>
                                Direct official Google OAuth authorization
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- 1. REVIEW & AUTO-REPLY SETTINGS (MODERN, STYLISH & COMPACT)    -->
            <!-- ══════════════════════════════════════════════════════════════ -->
            <div class="page-settings-top animate-fade">
                
                <!-- Settings Top Header -->
                <div class="settings-top-header">
                    <div class="settings-top-title">
                        <div class="settings-icon-badge">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                        </div>
                        <span>Review & Auto-Reply Settings</span>
                    </div>
                    <div>
                        <span class="sync-badge-active">
                            <span class="sync-pulse-dot"></span>
                            24h Auto-Sync Active (Last: <?php echo $lastSyncDisplay; ?>)
                        </span>
                    </div>
                </div>

                <!-- Google Connection & Sync Bar (No location display, Disconnect button hidden) -->
                <div class="google-sync-row">
                    <div class="google-sync-left">
                        <?php if (!empty($business['google_connected']) && !empty($business['google_access_token'])): ?>
                            <span class="status-pill status-connected">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                Connected to Google
                            </span>
                            <span style="font-size: 0.8rem; color: var(--gray-600); font-weight: 500;">
                                Reviews auto-sync every 24 hours. AI responses rate-paced with 1–2 min intervals.
                            </span>
                        <?php else: ?>
                            <span class="status-pill status-disconnected">
                                <span style="width: 6px; height: 6px; border-radius: 50%; background: var(--red-500); display: inline-block;"></span>
                                Disconnected
                            </span>
                            <span style="font-size: 0.8rem; color: var(--gray-500);">
                                Authorize Google Business via Gmail to enable API review sync &amp; AI replies.
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="google-sync-right" style="display:flex; align-items:center; gap:0.5rem; flex-wrap:wrap;">
                        <?php if (!empty($business['google_connected']) && !empty($business['google_access_token'])): ?>
                            <!-- Modern Fetch Reviews Button -->
                            <form method="POST" action="index.php?route=business/reviews" style="display:inline-flex;">
                                <input type="hidden" name="action" value="sync_reviews">
                                <button type="submit" class="btn btn-fetch" title="Fetch latest Google reviews now">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                                    Fetch Reviews
                                </button>
                            </form>
                            <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" class="btn btn-outline btn-sm" style="display:inline-flex; align-items:center; gap:0.35rem; font-size:0.78rem; padding:0.4rem 0.75rem;" title="Switch or re-authorize Google account">
                                <svg width="12" height="12" viewBox="0 0 24 24"><path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/><path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/><path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/><path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/></svg>
                                Switch / Re-authorize
                            </a>
                        <?php else: ?>
                            <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" class="btn btn-primary btn-sm">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></svg>
                                Authorize Google for Review Replies
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 2. Review Reply AI Settings: ONLY Sign-off Signature, Custom AI Instructions & Enable/Disable -->
                <form method="POST" action="index.php?route=business/reviews" class="settings-modern-form">
                    <input type="hidden" name="action" value="auto_reply_settings">

                    <div class="settings-inputs-grid">
                        <!-- 1. Enable / Disable option (iOS-style switch) -->
                        <div class="setting-field-group">
                            <label class="setting-label">Automation</label>
                            <label class="ios-toggle-card" <?php if ($isFreeTrial): ?>style="opacity:0.65; cursor:not-allowed;" title="Auto-reply does not work during Free Trial"<?php endif; ?>>
                                <div class="ios-switch">
                                    <input type="checkbox" id="auto_reply_enabled" name="auto_reply_enabled" value="1" <?php echo ($business['auto_reply_enabled'] && !$isFreeTrial) ? 'checked' : ''; ?> <?php echo $isFreeTrial ? 'disabled' : ''; ?>>
                                    <span class="ios-slider"></span>
                                </div>
                                <span class="ios-toggle-text">Enable AI Auto-Reply</span>
                            </label>
                            <?php if ($isFreeTrial): ?>
                                <span class="setting-hint" style="color:#DC2626; font-weight:700;"><i class="fa-solid fa-lock" style="font-size:10px;"></i> Paid Plan Feature (Disabled in Free Trial)</span>
                            <?php else: ?>
                                <span class="setting-hint">Auto-replies via 24h cron</span>
                            <?php endif; ?>
                        </div>

                        <!-- 2. Sign-off Signature -->
                        <div class="setting-field-group">
                            <label class="setting-label">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                Sign-off Signature
                            </label>
                            <div class="input-icon-wrap">
                                <div class="icon-prefix">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                </div>
                                <input type="text" name="signoff" class="input-stylish" placeholder="e.g. — The Management Team" value="<?php echo htmlspecialchars($autoReplyRules['signoff'] ?? ''); ?>">
                            </div>
                            <span class="setting-hint">Uses business name if left blank</span>
                        </div>

                        <!-- 3. Custom AI Instructions -->
                        <div class="setting-field-group">
                            <label class="setting-label">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon></svg>
                                Custom AI Instructions
                            </label>
                            <div class="input-icon-wrap">
                                <div class="icon-prefix">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
                                </div>
                                <input type="text" name="custom_instructions" class="input-stylish" placeholder="e.g. Mention our weekend brunch and invite happy customers to return." value="<?php echo htmlspecialchars($autoReplyRules['custom_instructions'] ?? ''); ?>">
                            </div>
                            <span class="setting-hint">Appended to reply generation prompts</span>
                        </div>

                        <!-- Save Settings Button -->
                        <div class="setting-field-group" style="justify-content: flex-end;">
                            <button type="submit" class="btn btn-primary" style="height: 38px; padding: 0 1.25rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                Save Settings
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- ══════════════════════════════════════════════════════════════ -->
            <!-- 2. REVIEWS FEED (PRESENTED AS A SLEEK, FULL-WIDTH LIST)         -->
            <!-- ══════════════════════════════════════════════════════════════ -->
            <section class="reviews-feed-container animate-fade">

                <?php if ($isFreeTrial): ?>
                    <div style="background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%); border: 1.5px solid var(--rx-ice-blue); border-radius: 12px; padding: 0.75rem 1rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap;">
                        <div style="display:flex; align-items:center; gap:0.6rem;">
                            <span style="background:var(--brand-green-gradient); color:var(--rx-white); font-size:0.68rem; font-weight:800; text-transform:uppercase; padding:0.22rem 0.6rem; border-radius:999px;">Free Trial</span>
                            <span style="font-size:0.82rem; color:var(--rx-deep-blue); font-weight:600;">AI Review Replies Used: <strong><?php echo min(3, $trialRepliesUsed); ?> / 3</strong></span>
                        </div>
                        <?php if ($trialRepliesUsed >= 3): ?>
                            <a href="index.php?route=business/billing" style="font-size:0.75rem; font-weight:700; color:#DC2626; text-decoration:none; display:inline-flex; align-items:center; gap:0.3rem;">
                                <i class="fa-solid fa-lock"></i> 3/3 Limit Reached · Upgrade to unlock unlimited AI replies &rarr;
                            </a>
                        <?php else: ?>
                            <span style="font-size:0.75rem; color:var(--rx-text-secondary);">(<?php echo (3 - $trialRepliesUsed); ?> reply generations remaining)</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- Filter Bar -->
                <div class="search-filter-bar">
                    <form method="GET" action="index.php" class="filter-form">
                        <input type="hidden" name="route" value="business/reviews">
                        <div class="input-icon-wrap" style="flex: 1; min-width: 220px;">
                            <div class="icon-prefix">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            </div>
                            <input type="text" name="search" class="filter-input-search" placeholder="Search by reviewer name or feedback..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <select name="rating" class="filter-select">
                            <option value="">All Ratings</option>
                            <option value="5" <?php echo ($ratingFilter === '5') ? 'selected' : ''; ?>>5 ★ Stars</option>
                            <option value="4" <?php echo ($ratingFilter === '4') ? 'selected' : ''; ?>>4 ★ Stars</option>
                            <option value="3" <?php echo ($ratingFilter === '3') ? 'selected' : ''; ?>>3 ★ Stars</option>
                            <option value="2" <?php echo ($ratingFilter === '2') ? 'selected' : ''; ?>>2 ★ Stars</option>
                            <option value="1" <?php echo ($ratingFilter === '1') ? 'selected' : ''; ?>>1 ★ Star</option>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                        <?php if (!empty($search) || $ratingFilter !== ''): ?>
                            <a href="index.php?route=business/reviews" class="btn btn-outline btn-sm">Clear</a>
                        <?php endif; ?>
                    </form>
                    <span class="filter-meta-count">
                        Showing <?php echo count($reviews); ?> of <?php echo $totalReviews; ?> reviews
                    </span>
                </div>

                <!-- Reviews List Layout -->
                <?php if (empty($reviews)): ?>
                    <div class="empty-state">
                        <?php if (empty($business['google_connected']) || empty($business['google_access_token'])): ?>
                            <div style="display:inline-flex; width:52px; height:52px; border-radius:14px; background:var(--rx-cloud-white); border:1px solid var(--rx-ice-blue); align-items:center; justify-content:center; margin-bottom:0.85rem;">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#16A34A" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            </div>
                            <p class="empty-state-title">Connect Google Business to Sync Reviews</p>
                            <p class="empty-state-desc" style="max-width:440px; margin:0.35rem auto 1.25rem;">
                                You haven't connected your Google Business Profile via Gmail yet. Connect your Google account now to automatically import all your customer reviews and start replying with AI.
                            </p>
                            <a href="index.php?route=auth/google-login&state=reviews" class="btn btn-primary" style="padding:0.65rem 1.35rem; font-size:0.88rem; display:inline-flex; align-items:center; gap:0.5rem;">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></svg>
                                Connect Google Business via Gmail
                            </a>
                        <?php else: ?>
                            <svg class="empty-state-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <p class="empty-state-title">No reviews found</p>
                            <p class="empty-state-desc">Try clearing your filters or click "Fetch Reviews" above to sync latest Google reviews.</p>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="reviews-list">
                        <?php foreach ($reviews as $rev): ?>
                            <div class="review-list-item" id="card-<?php echo $rev['id']; ?>">
                                <div class="review-item-main">
                                    <!-- Left: Reviewer Avatar -->
                                    <div class="review-avatar-col">
                                        <?php if (!empty($rev['reviewer_avatar'])): ?>
                                            <img src="<?php echo htmlspecialchars($rev['reviewer_avatar']); ?>" alt="Avatar" class="reviewer-avatar">
                                        <?php else: ?>
                                            <div class="reviewer-avatar-placeholder">
                                                <?php echo strtoupper(substr($rev['reviewer_name'] ?? 'U', 0, 1)); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Center: Review Details, Rating, Text, Published Reply & AI Composer -->
                                    <div class="review-body-col">
                                        <div class="review-top-meta">
                                            <div class="reviewer-heading">
                                                <span class="reviewer-name"><?php echo htmlspecialchars($rev['reviewer_name'] ?? 'Customer'); ?></span>
                                                <span class="source-tag">
                                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="currentColor"><path d="M12.48 10.92v3.28h7.84c-.24 1.84-.853 3.187-1.787 4.133-1.147 1.147-2.933 2.4-6.053 2.4-4.827 0-8.6-3.893-8.6-8.72s3.773-8.72 8.6-8.72c2.6 0 4.507 1.027 5.907 2.347l2.307-2.307C18.747 1.44 16.133 0 12.48 0 5.867 0 .307 5.387.307 12s5.56 12 12.173 12c3.573 0 6.267-1.173 8.373-3.36 2.16-2.16 2.84-5.213 2.84-7.667 0-.76-.053-1.467-.173-2.053H12.48z"/></svg>
                                                    Google
                                                </span>
                                                <span class="review-date-bullet">•</span>
                                                <span class="review-date-text"><?php echo htmlspecialchars($rev['review_date'] ?? ''); ?></span>
                                            </div>

                                            <div class="stars-rating-wrap">
                                                <span class="stars-icons"><?php echo str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']); ?></span>
                                                <span class="rating-number"><?php echo (int)$rev['rating']; ?>.0</span>
                                            </div>
                                        </div>

                                        <!-- Review Body Text -->
                                        <div class="review-text-content">
                                            <?php if (!empty($rev['review_text'])): ?>
                                                <p class="review-text">"<?php echo htmlspecialchars($rev['review_text']); ?>"</p>
                                            <?php else: ?>
                                                <p class="review-text text-muted"><em>(No written review left by customer)</em></p>
                                            <?php endif; ?>
                                        </div>

                                        <!-- Published Review Reply Box (Styled Callout) -->
                                        <div class="reply-box-modern" id="replied-box-<?php echo $rev['id']; ?>" style="display: <?php echo !empty($rev['reply_text']) ? 'block' : 'none'; ?>;">
                                            <div class="reply-header-modern">
                                                <span class="reply-owner-tag">
                                                    <span class="owner-avatar-icon">✓</span>
                                                    Business Response
                                                </span>
                                                <span class="published-pill">
                                                    <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                    Published to Google
                                                </span>
                                            </div>
                                            <p class="reply-text-modern" id="reply-text-<?php echo $rev['id']; ?>"><?php echo htmlspecialchars($rev['reply_text'] ?? ''); ?></p>
                                        </div>

                                        <!-- Inline AI Response / Custom Reply Composer Panel -->
                                        <div class="ai-panel-modern" id="ai-panel-<?php echo $rev['id']; ?>">
                                            <div class="ai-panel-header">
                                                <div class="ai-title-wrap">
                                                    <div class="ai-sparkle-icon" id="panel-icon-<?php echo $rev['id']; ?>">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
                                                    </div>
                                                    <span id="panel-title-<?php echo $rev['id']; ?>">AI Response Draft</span>
                                                </div>
                                                <span class="char-counter-pill" id="char-counter-<?php echo $rev['id']; ?>">0 / 200 chars</span>
                                            </div>

                                            <form method="POST" action="index.php?route=business/reviews" onsubmit="return handleReplySubmit(this, <?php echo $rev['id']; ?>);">
                                                <input type="hidden" name="action" value="save_reply">
                                                <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                <textarea name="reply_text" id="textarea-<?php echo $rev['id']; ?>" class="ai-textarea-modern" maxlength="200" placeholder="Type or generate a short response..." required></textarea>
                                                
                                                <div class="ai-panel-footer">
                                                    <div class="ai-panel-hint">
                                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                                        <span>Max 200 chars • Friendly emojis • Sign-off included</span>
                                                        <?php if (!empty($rev['google_review_id']) && (empty($business['google_connected']) || empty($business['google_access_token']))): ?>
                                                            <span style="color: #D97706; font-weight: 600; margin-left: 0.35rem;">• <a href="index.php?route=auth/google-login&state=reviews&prompt=select_account" style="color:#D97706; text-decoration:underline;">Authorize Google</a> to publish live</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="ai-panel-actions">
                                                        <button type="button" class="btn btn-outline btn-sm" onclick="closeAIAssistant(<?php echo $rev['id']; ?>)">Cancel</button>
                                                        <button type="button" class="btn btn-ai-regen btn-sm" id="btn-regen-<?php echo $rev['id']; ?>" onclick="regenerateAIPanelReply(<?php echo $rev['id']; ?>, '<?php echo addslashes($rev['reviewer_name'] ?? 'Customer'); ?>', <?php echo (int)$rev['rating']; ?>, '<?php echo addslashes($rev['review_text'] ?? ''); ?>')">
                                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                                                            Regenerate
                                                        </button>
                                                        <button type="submit" class="btn btn-primary btn-sm" id="btn-submit-<?php echo $rev['id']; ?>">
                                                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                                            Send Reply
                                                        </button>
                                                    </div>
                                                </div>
                                            </form>
                                        </div>
                                    </div>

                                    <!-- Right: Status Badge & Quick Action Buttons -->
                                    <div class="review-actions-col">
                                        <div class="review-status-wrap">
                                            <span class="badge-status <?php echo !empty($rev['reply_text']) ? 'badge-replied' : 'badge-pending'; ?>">
                                                <?php if (!empty($rev['reply_text'])): ?>
                                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                                    Replied
                                                <?php else: ?>
                                                    <span class="status-pulse-dot"></span>
                                                    Pending
                                                <?php endif; ?>
                                            </span>
                                        </div>

                                        <div class="review-item-buttons">
                                            <?php if (empty($rev['reply_text'])): ?>
                                                <button class="btn btn-ai-action btn-sm" onclick="openAIAssistant(<?php echo $rev['id']; ?>, '<?php echo addslashes($rev['reviewer_name'] ?? 'Customer'); ?>', <?php echo (int)$rev['rating']; ?>, '<?php echo addslashes($rev['review_text'] ?? ''); ?>')">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/></svg>
                                                    AI Reply
                                                </button>
                                                <button class="btn btn-outline btn-sm" onclick="openManualReply(<?php echo $rev['id']; ?>)">
                                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 20h9"></path><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"></path></svg>
                                                    Custom
                                                </button>
                                            <?php endif; ?>

                                            <form method="POST" action="index.php?route=business/reviews" style="display:inline-flex;" onsubmit="return confirm('Are you sure you want to delete this review from your system?');">
                                                <input type="hidden" name="action" value="delete_review">
                                                <input type="hidden" name="review_id" value="<?php echo $rev['id']; ?>">
                                                <button type="submit" class="btn-icon-delete" title="Delete Review">
                                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            </section>
        </main>
    </div>

    <script>
        const placeId = '<?php echo addslashes($placeId); ?>';
        const activeFetches = {};

        function updateCharCounter(id) {
            const textarea = document.getElementById(`textarea-${id}`);
            const counter = document.getElementById(`char-counter-${id}`);
            if (textarea && counter) {
                const len = textarea.value.length;
                counter.innerText = `${len} / 200 chars`;
                counter.classList.remove('warning', 'danger');
                if (len > 180 && len <= 200) {
                    counter.classList.add('warning');
                } else if (len > 200) {
                    counter.classList.add('danger');
                }
            }
        }

        function openAIAssistant(id, reviewer, rating, text) {
            if (activeFetches[id]) return;
            const panel = document.getElementById(`ai-panel-${id}`);
            const title = document.getElementById(`panel-title-${id}`);
            const textfield = document.getElementById(`textarea-${id}`);
            const regenBtn = document.getElementById(`btn-regen-${id}`);
            
            panel.style.display = 'block';
            title.innerText = "Drafting AI Response...";
            textfield.value = "Connecting to AI model...";
            regenBtn.style.display = 'inline-flex';
            if (regenBtn) regenBtn.disabled = true;
            
            activeFetches[id] = true;
            fetchReply(reviewer, rating, text, false).then(reply => { 
                title.innerText = "AI Response Draft"; 
                textfield.value = reply;
                updateCharCounter(id);
            }).finally(() => {
                delete activeFetches[id];
                if (regenBtn) regenBtn.disabled = false;
            });
        }

        function openManualReply(id) {
            const panel = document.getElementById(`ai-panel-${id}`);
            const title = document.getElementById(`panel-title-${id}`);
            const textfield = document.getElementById(`textarea-${id}`);
            const regenBtn = document.getElementById(`btn-regen-${id}`);
            
            panel.style.display = 'block';
            title.innerText = "Custom Review Reply";
            textfield.value = "";
            regenBtn.style.display = 'none';
            textfield.focus();
            updateCharCounter(id);
        }

        function closeAIAssistant(id) {
            document.getElementById(`ai-panel-${id}`).style.display = 'none';
        }

        function regenerateAIPanelReply(id, reviewer, rating, text) {
            if (activeFetches[id]) return;
            const title = document.getElementById(`panel-title-${id}`);
            const textfield = document.getElementById(`textarea-${id}`);
            const regenBtn = document.getElementById(`btn-regen-${id}`);
            
            title.innerText = "Drafting New AI Response...";
            textfield.value = "Regenerating response...";
            if (regenBtn) regenBtn.disabled = true;
            
            activeFetches[id] = true;
            fetchReply(reviewer, rating, text, true).then(reply => { 
                title.innerText = "AI Response Draft"; 
                textfield.value = reply;
                updateCharCounter(id);
            }).finally(() => {
                delete activeFetches[id];
                if (regenBtn) regenBtn.disabled = false;
            });
        }

        function fetchReply(reviewer, rating, text, regenerate = false) {
            return fetch('index.php?route=api/ai/generate-reply', { 
                method: 'POST', 
                headers: { 'Content-Type': 'application/json' }, 
                body: JSON.stringify({ 
                    place_id: placeId, 
                    reviewer_name: reviewer, 
                    rating: rating, 
                    review_text: text, 
                    regenerate: regenerate ? 1 : 0 
                }) 
            })
            .then(res => res.json()).then(data => { 
                if (data.success && data.reply) return data.reply; 
                if (data.error) return "⚠️ " + data.error;
                return "Hi " + reviewer + "! 😊 Thank you for your feedback! ⭐"; 
            })
            .catch(() => "Hi " + reviewer + "! 😊 Thank you for your review! ⭐");
        }

        function chooseBusiness(index, name) {
            document.querySelectorAll('.location-select-card').forEach((card, idx) => {
                card.classList.remove('selected');
                const checkIcon = document.querySelector('#radio-indicator-' + idx + ' .check-icon');
                if (checkIcon) checkIcon.style.display = 'none';
            });

            const activeCard = document.getElementById('business-card-' + index);
            if (activeCard) {
                activeCard.classList.add('selected');
            }

            const activeCheck = document.querySelector('#radio-indicator-' + index + ' .check-icon');
            if (activeCheck) {
                activeCheck.style.display = 'block';
            }

            const hiddenInput = document.getElementById('selected_business_index');
            if (hiddenInput) {
                hiddenInput.value = index;
            }

            const submitBtn = document.getElementById('btn-confirm-business');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerText = `Connect "${name}" to Platform →`;
            }
        }

        function handleReplySubmit(form, id) {
            const submitBtn = document.getElementById(`btn-submit-${id}`);
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = `
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="animate-spin"><circle cx="12" cy="12" r="10" stroke-opacity="0.25"></circle><path d="M12 2a10 10 0 0 1 10 10"></path></svg>
                    Publishing...
                `;
            }
            return true;
        }

        // Attach live character counter listeners
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('textarea[name="reply_text"]').forEach(function(ta) {
                ta.addEventListener('input', function() {
                    const match = ta.id.match(/textarea-(\d+)/);
                    if (match) updateCharCounter(match[1]);
                });
            });
        });
    </script>
</body>
</html>