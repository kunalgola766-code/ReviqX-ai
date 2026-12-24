<?php
/**
 * db_interface.php
 * Interface definition for database communication drivers.
 */

interface DatabaseInterface {
    
    // --- User Operations ---
    
    public function getUserById($id);
    
    public function getUserByEmail($email);
    
    public function createUser($email, $passwordHash, $role, $name, $phone = null, $phoneVerified = 0);
    
    public function getAllUsers();
    
    public function getAllUsersWithBusinesses();

    public function getBatchMetricsByPlaceIds(array $placeIds);

    public function beginTransaction();

    public function commit();

    public function rollBack();

    public function inTransaction();
    
    public function updateUserStatus($userId, $status);
    
    public function createUserWithGoogle($email, $name, $googleId);
    
    public function updateUserGoogleInfo($userId, $googleId, $googleEmail);
    
    public function updateUserPlan($userId, $plan);
    
    public function deleteUser($userId);
    
    public function updateUserLastLogin($userId);
    
    public function updateUserOnboardingStatus($userId, $completed = 1);
    
    // --- Feature 14: OTP Logins and Password Reset ---
    public function ensureOtpLoginsTableExists();
    public function createOtpLogin($email, $otpCode, $resendCount = 0, $expiresInMinutes = 10);
    
    public function getLatestOtpLogin($email);
    
    public function markOtpLoginUsed($id);
    
    public function incrementOtpAttempts($id);
    
    public function invalidateOtpsForEmail($email);
    
    // --- Business Operations ---
    
    public function getBusinessByOwnerId($ownerId);
    
    public function getBusinessByPlaceId($placeId);
    
    public function saveBusiness($ownerId, $businessName, $address, $placeId, $latitude, $longitude, $businessType, $monthlyCustomers, $discoverySource, $funnelLink, $qrCodePath);
    
    public function updateBusiness($placeId, array $data);

    public function saveGmbData($placeId, array $gmbData);

    public function updateBusinessByOwnerId($ownerId, array $data);

    public function disconnectBusinessByOwnerId($ownerId);

    public function getAllBusinesses();

    
    // --- Feedback Operations (Private 1-3 ratings) ---
    
    public function saveFeedback($placeId, $rating, $message, $name = '', $contact = null);

    public function saveSelectedReview($placeId, $reviewText, $ipAddress, $rating = 5, $actionType = 'copied_and_redirected', $language = 'English', $sessionToken = '');

    public function getSelectedReviewsByPlaceId($placeId);
    
    public function getFeedbackByPlaceId($placeId);
    
    public function getAllFeedback();
    
    // --- Analytics Operations ---
    
    public function incrementMetric($placeId, $metricName);
    
    public function getMetricsByPlaceId($placeId);
    
    public function getGlobalMetrics();

    public function getDailyFunnelAnalytics($placeId, $days = 7);
    
    // --- Review Operations ---
    
    public function getReviewsByPlaceId($placeId, $search = '', $rating = null);
    
    public function saveReviewReply($reviewId, $replyText);
    
    public function getReviewById($reviewId);
    
    public function saveSyncedReview($placeId, array $data);
    
    public function deleteReview($reviewId, $placeId);

    public function getGoogleConnectedBusinesses();

    // --- Debug Operations ---
    
    public function logDebug($category, $message, $details = null);
    
    public function getRecentDebugLogs($limit = 100);
    
    public function getDebugLogsByCategories(array $categories, $limit = 15);
    
    public function clearDebugLogs();

    // --- Mail Operations ---
    
    public function getMailTemplate($type);
    
    public function saveMailTemplate($type, $subject, $bodyHtml);
    
    public function getMailTemplates();
    
    public function saveMailLog($type, $recipient, $subject, $status, $error = null, $smtpResponse = null);
    
    public function getMailLogs($limit = 100);

    // --- API Usage Monitor Operations ---
    
    public function logApiCall($apiName, $status, $errorMessage = null, $accountIdentifier = null);
    
    public function getApiUsageStats();
    
    public function getApiUsageLogs($limit = 100);

    public function recordGmbAccountCall($accountIdentifier, $success = true, $errorMessage = null, $businessName = null, $ownerName = null, $plan = null);

    public function getGmbTopAccounts($limit = 10, $offset = 0, $search = '');

    public function getGmbTopAccountsCount($search = '');

    public function syncGmbAccountsFromDatabase();

    // --- App Settings Operations ---

    public function getAppSetting($key, $default = null);

    public function saveAppSetting($key, $value);

    public function getAllAppSettings();

    // --- Agency & Plan Management Operations ---
    public function updateUserPlanDetails($userId, $plan, $status, $expiresAt);
    public function getAgencySettings($ownerId);
    public function saveAgencySettings($ownerId, array $data);
    public function getAgencyBusinesses($ownerId);
    public function getAgencyBusinessesCount($ownerId);
    public function saveAgencyBusiness($ownerId, array $data);
    public function deleteAgencyBusiness($placeId);
    public function getAgencies();
    public function getAgencyDetails($ownerId);
    public function updateAgencyFlyerSettings($placeId, array $data);
    public function updateAgencyBusinessLogo($placeId, $logoPath);
    public function updateAgencyMaxBusinesses($ownerId, $maxBusinesses);
    public function getAgencySelectedReviews($ownerId, $placeId = null, $limit = 50);

    // --- Feature 4: Remember Me / Persistent Login ---
    public function createRememberToken($userId, $token, $expiresAt);
    public function getUserByRememberToken($token);
    public function deleteRememberToken($token);
    public function deleteAllRememberTokensForUser($userId);

    // --- Feature 2: Plan Upgrade Requests ---
    public function createPlanUpgradeRequest($userId, $plan);
    public function getPlanUpgradeRequests($status = null);
    public function getUserPendingUpgradeRequest($userId);
    public function updatePlanUpgradeRequest($id, $status, $note = null);

    // --- Feature 12: User phone ---
    public function updateUserPhone($userId, $phone);

    // --- Feature: Payment Gateway & Transactions ---
    public function ensurePaymentsTableExists();
    public function createPaymentRecord($orderId, $userId, $plan, $amount, $paymentUrl = null, $gateway = 'webpresspay', $couponCode = null, $discountAmount = 0.00, $referralCode = null, $customerName = null, $customerEmail = null, $customerPhone = null);
    public function updatePaymentStatus($orderId, $status, $utr = null, $rawResponse = null);
    public function getPaymentByOrderId($orderId);
    public function getUserPayments($userId, $limit = 50);

    // --- PDO connection accessor ---
    public function getPdo();
}



