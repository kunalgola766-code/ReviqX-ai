<?php
/**
 * firebase_driver.php
 * Firebase database driver using standard REST API requests via cURL.
 */

require_once __DIR__ . '/db_interface.php';

class FirebaseDriver implements DatabaseInterface {
    private $projectId;
    private $apiKey;

    public function __construct(array $config) {
        $this->projectId = $config['project_id'];
        $this->apiKey = $config['api_key'];
    }

    /**
     * cURL REST request helper for Firestore.
     */
    private function request($path, $method = 'GET', $data = null) {
        $url = "https://firestore.googleapis.com/v1/projects/{$this->projectId}/databases/(default)/documents/" . ltrim($path, '/');
        
        // Append Web API Key if provided
        if (!empty($this->apiKey)) {
            $url .= (strpos($url, '?') === false ? '?' : '&') . 'key=' . $this->apiKey;
        }

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);

        if ($data !== null) {
            $payload = json_encode($data);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Content-Length: ' . strlen($payload)
            ]);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode >= 400) {
            // Return null on failure states (like 404 document not found)
            return null;
        }

        return json_decode($response, true);
    }

    /**
     * Map flat array to Firestore typed structure.
     */
    private function toFirestoreFields(array $data) {
        $fields = [];
        foreach ($data as $key => $val) {
            if ($val === null) {
                $fields[$key] = ['nullValue' => null];
            } elseif (is_bool($val)) {
                $fields[$key] = ['booleanValue' => $val];
            } elseif (is_int($val)) {
                $fields[$key] = ['integerValue' => (string)$val];
            } elseif (is_float($val) || is_double($val)) {
                $fields[$key] = ['doubleValue' => (double)$val];
            } else {
                $fields[$key] = ['stringValue' => (string)$val];
            }
        }
        return ['fields' => $fields];
    }

    /**
     * Map Firestore typed document back to flat array.
     */
    private function fromFirestoreFields(array $firestoreData) {
        if (!isset($firestoreData['fields'])) return [];
        $data = [];
        foreach ($firestoreData['fields'] as $key => $field) {
            if (isset($field['stringValue'])) {
                $data[$key] = $field['stringValue'];
            } elseif (isset($field['integerValue'])) {
                $data[$key] = (int)$field['integerValue'];
            } elseif (isset($field['doubleValue'])) {
                $data[$key] = (double)$field['doubleValue'];
            } elseif (isset($field['booleanValue'])) {
                $data[$key] = (bool)$field['booleanValue'];
            } elseif (isset($field['nullValue'])) {
                $data[$key] = null;
            } else {
                // Fallback to the first nested element
                $data[$key] = reset($field);
            }
        }
        if (isset($firestoreData['name'])) {
            $parts = explode('/', $firestoreData['name']);
            $data['id'] = end($parts);
        }
        return $data;
    }

    // --- User Operations ---

    public function getUserById($id) {
        $res = $this->request("users/{$id}");
        return $res ? $this->fromFirestoreFields($res) : null;
    }

    public function getUserByEmail($email) {
        $cleanEmail = strtolower(trim((string)$email));
        // Since we can't easily query by email in a simple REST path, we use Firestore RunQuery REST endpoint
        $query = [
            'structuredQuery' => [
                'from' => [['collectionId' => 'users']],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => 'email'],
                        'op' => 'EQUAL',
                        'value' => ['stringValue' => $cleanEmail]
                    ]
                ],
                'limit' => 1
            ]
        ];
        
        $res = $this->request(':runQuery', 'POST', $query);
        if ($res && isset($res[0]['document'])) {
            return $this->fromFirestoreFields($res[0]['document']);
        }
        return null;
    }

    public function createUser($email, $passwordHash, $role, $name, $phone = null, $phoneVerified = 0) {
        $cleanEmail = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($cleanEmail);
        if ($existing) {
            throw new \Exception('An account with this email already exists. Please log in instead.');
        }

        // Generate a random ID if registering, or use email hash to keep unique
        $docId = md5($cleanEmail);
        $data = [
            'email' => $cleanEmail,
            'password' => $passwordHash,
            'role' => $role,
            'name' => $name,
            'phone' => $phone,
            'phone_verified' => (int)$phoneVerified,
            'status' => 'active',
            'payment_plan' => $role === 'admin' ? 'Agency' : 'Unpaid',
            'plan_status' => $role === 'admin' ? 'active' : 'inactive',
            'created_at' => date('c')
        ];
        
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users?documentId={$docId}", 'POST', $fields);
        return $res ? $docId : null;
    }

    public function createAgencyUser($email, $passwordHash, $name, $company = '', $phone = '', $trialHours = 48) {
        $cleanEmail = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($cleanEmail);
        if ($existing) {
            throw new \Exception('An account with this email already exists. Please log in instead.');
        }

        $docId = md5($cleanEmail);
        $expiresAt = date('c', time() + ($trialHours * 3600));
        $data = [
            'email' => $cleanEmail,
            'password' => $passwordHash,
            'role' => 'business',
            'name' => $name,
            'phone' => $phone,
            'phone_verified' => 1,
            'company' => $company,
            'status' => 'active',
            'payment_plan' => 'Agency',
            'plan_status' => 'active',
            'plan_expires_at' => $expiresAt,
            'max_businesses' => 10,
            'created_at' => date('c')
        ];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users?documentId={$docId}", 'POST', $fields);
        return $res ? $docId : null;
    }

    public function createPendingUser($email, $passwordHash, $name, $company = '', $phone = '') {
        $cleanEmail = strtolower(trim((string)$email));
        return $this->createAgencyUser($cleanEmail, $passwordHash, $name, $company, $phone, 48);
    }

    public function getAllUsers() {
        $res = $this->request("users");
        $users = [];
        if ($res && isset($res['documents'])) {
            foreach ($res['documents'] as $doc) {
                $user = $this->fromFirestoreFields($doc);
                if ($user) $users[] = $user;
            }
        }
        return $users;
    }

    public function getAllUsersWithBusinesses() {
        $users = $this->getAllUsers();
        foreach ($users as &$u) {
            $biz = $this->getBusinessByOwnerId($u['id']);
            $u['business_place_id'] = $biz['place_id'] ?? null;
            $u['business_name'] = $biz['business_name'] ?? null;
        }
        unset($u);
        return $users;
    }

    public function getBatchMetricsByPlaceIds(array $placeIds) {
        $result = [];
        foreach ($placeIds as $pId) {
            $result[$pId] = $this->getMetricsByPlaceId($pId);
        }
        return $result;
    }

    public function beginTransaction() { return true; }
    public function commit() { return true; }
    public function rollBack() { return true; }
    public function inTransaction() { return false; }

    public function updateUserStatus($userId, $status) {
        $data = ['status' => $status];
        $fields = $this->toFirestoreFields($data);
        
        // Patch update requires specifying updateMask fields in URL
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=status", 'PATCH', $fields);
        return $res !== null;
    }

    public function updateUserOnboardingStatus($userId, $completed = 1) {
        $data = ['onboarding_completed' => (int)$completed];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=onboarding_completed", 'PATCH', $fields);
        return $res !== null;
    }

    // --- Business Operations ---

    public function getBusinessByOwnerId($ownerId) {
        $query = [
            'structuredQuery' => [
                'from' => [['collectionId' => 'businesses']],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => 'owner_id'],
                        'op' => 'EQUAL',
                        'value' => ['stringValue' => (string)$ownerId]
                    ]
                ],
                'limit' => 1
            ]
        ];
        
        $res = $this->request(':runQuery', 'POST', $query);
        if ($res && isset($res[0]['document'])) {
            return $this->fromFirestoreFields($res[0]['document']);
        }
        return null;
    }

    public function getBusinessByPlaceId($placeId) {
        $res = $this->request("businesses/{$placeId}");
        return $res ? $this->fromFirestoreFields($res) : null;
    }

    public function saveBusiness($ownerId, $businessName, $address, $placeId, $latitude, $longitude, $businessType, $monthlyCustomers, $discoverySource, $funnelLink, $qrCodePath) {
        $data = [
            'owner_id' => (string)$ownerId,
            'business_name' => $businessName,
            'address' => $address,
            'place_id' => $placeId,
            'latitude' => (double)$latitude,
            'longitude' => (double)$longitude,
            'business_type' => $businessType,
            'monthly_customers' => $monthlyCustomers,
            'discovery_source' => $discoverySource,
            'funnel_link' => $funnelLink,
            'qr_code_path' => $qrCodePath,
            'created_at' => date('c')
        ];
        
        $fields = $this->toFirestoreFields($data);
        // Save using place_id as document ID
        $res = $this->request("businesses/{$placeId}", 'PATCH', $fields);
        return $res !== null;
    }

    public function updateBusiness($placeId, array $data) {
        $fields = $this->toFirestoreFields($data);
        $mask = implode('&updateMask.fieldPaths=', array_keys($data));
        $res = $this->request("businesses/{$placeId}?updateMask.fieldPaths={$mask}", 'PATCH', $fields);
        return $res !== null;
    }

    public function getAllBusinesses() {
        $res = $this->request("businesses");
        $businesses = [];
        if ($res && isset($res['documents'])) {
            foreach ($res['documents'] as $doc) {
                $bus = $this->fromFirestoreFields($doc);
                if ($bus) {
                    // Enrich with owner info if possible
                    $owner = $this->getUserById($bus['owner_id']);
                    $bus['owner_email'] = $owner ? $owner['email'] : 'Unknown';
                    $bus['owner_name'] = $owner ? $owner['name'] : 'Unknown';
                    $businesses[] = $bus;
                }
            }
        }
        return $businesses;
    }

    public function disconnectBusinessByOwnerId($ownerId) {
        $biz = $this->getBusinessByOwnerId($ownerId);
        if ($biz && isset($biz['place_id'])) {
            $this->request("businesses/{$biz['place_id']}", 'DELETE');
        }
        $this->updateUserOnboardingStatus($ownerId, 0);
        return true;
    }

    // --- Feedback Operations ---

    public function saveFeedback($placeId, $rating, $message, $name = '', $contact = null) {
        $docId = md5($placeId . microtime());
        $data = [
            'place_id' => $placeId,
            'rating' => (int)$rating,
            'message' => $message,
            'name' => $name,
            'contact' => $contact,
            'created_at' => date('c')
        ];
        
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("feedback?documentId={$docId}", 'POST', $fields);
        
        if ($res) {
            $this->incrementMetric($placeId, 'submit_feedback');
        }
        return $res !== null;
    }

    public function getFeedbackByPlaceId($placeId) {
        $query = [
            'structuredQuery' => [
                'from' => [['collectionId' => 'feedback']],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => 'place_id'],
                        'op' => 'EQUAL',
                        'value' => ['stringValue' => $placeId]
                    ]
                ],
                'order' => [
                    ['field' => ['fieldPath' => 'created_at'], 'direction' => 'DESCENDING']
                ]
            ]
        ];
        
        $res = $this->request(':runQuery', 'POST', $query);
        $feedbacks = [];
        if ($res) {
            foreach ($res as $item) {
                if (isset($item['document'])) {
                    $feedbacks[] = $this->fromFirestoreFields($item['document']);
                }
            }
        }
        return $feedbacks;
    }

    public function getAllFeedback() {
        $res = $this->request("feedback");
        $feedbacks = [];
        if ($res && isset($res['documents'])) {
            foreach ($res['documents'] as $doc) {
                $feed = $this->fromFirestoreFields($doc);
                if ($feed) {
                    $bus = $this->getBusinessByPlaceId($feed['place_id']);
                    $feed['business_name'] = $bus ? $bus['business_name'] : 'Unknown';
                    $feedbacks[] = $feed;
                }
            }
        }
        return $feedbacks;
    }

    // --- Analytics Operations ---

    public function incrementMetric($placeId, $metricName) {
        $docId = md5($placeId . $metricName . microtime());
        $data = [
            'place_id' => $placeId,
            'event_type' => $metricName,
            'created_at' => date('c')
        ];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("analytics_events?documentId={$docId}", 'POST', $fields);
        return $res !== null;
    }

    public function getMetricsByPlaceId($placeId) {
        // Query to get analytics events count
        $query = [
            'structuredQuery' => [
                'from' => [['collectionId' => 'analytics_events']],
                'where' => [
                    'fieldFilter' => [
                        'field' => ['fieldPath' => 'place_id'],
                        'op' => 'EQUAL',
                        'value' => ['stringValue' => $placeId]
                    ]
                ]
            ]
        ];
        
        $res = $this->request(':runQuery', 'POST', $query);
        
        $metrics = [
            'clicks' => 0,
            'redirects' => 0,
            'generations' => 0,
            'selections' => 0,
            'feedbacks' => 0,
            'conversion_rate' => 0.0
        ];

        if ($res) {
            foreach ($res as $item) {
                if (isset($item['document'])) {
                    $event = $this->fromFirestoreFields($item['document']);
                    switch ($event['event_type']) {
                        case 'click': $metrics['clicks']++; break;
                        case 'redirect': $metrics['redirects']++; break;
                        case 'generate_review': $metrics['generations']++; break;
                        case 'select_review': $metrics['selections']++; break;
                        case 'submit_feedback': $metrics['feedbacks']++; break;
                    }
                }
            }
        }

        if ($metrics['clicks'] > 0) {
            $metrics['conversion_rate'] = round(($metrics['redirects'] / $metrics['clicks']) * 100, 1);
        }

        return $metrics;
    }

    public function getGlobalMetrics() {
        $stats = [
            'total_users' => 0,
            'total_businesses' => 0,
            'total_clicks' => 0,
            'total_redirects' => 0,
            'conversion_rate' => 0.0,
            'total_feedback' => 0
        ];

        // Fetch counts from parent documents collections
        $usersRes = $this->request("users");
        $stats['total_users'] = ($usersRes && isset($usersRes['documents'])) ? count($usersRes['documents']) : 0;

        $busRes = $this->request("businesses");
        $stats['total_businesses'] = ($busRes && isset($busRes['documents'])) ? count($busRes['documents']) : 0;

        $feedbackRes = $this->request("feedback");
        $stats['total_feedback'] = ($feedbackRes && isset($feedbackRes['documents'])) ? count($feedbackRes['documents']) : 0;

        $eventsRes = $this->request("analytics_events");
        if ($eventsRes && isset($eventsRes['documents'])) {
            foreach ($eventsRes['documents'] as $doc) {
                $event = $this->fromFirestoreFields($doc);
                if ($event['event_type'] === 'click') $stats['total_clicks']++;
                if ($event['event_type'] === 'redirect') $stats['total_redirects']++;
            }
        }

        if ($stats['total_clicks'] > 0) {
            $stats['conversion_rate'] = round(($stats['total_redirects'] / $stats['total_clicks']) * 100, 1);
        }

        return $stats;
    }

    public function getDailyFunnelAnalytics($placeId, $days = 7) {
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $dateStr = date('Y-m-d', strtotime("-$i days"));
            $data[$dateStr] = [
                'date' => $dateStr,
                'label' => date('D', strtotime("-$i days")),
                'qr_scan' => 0,
                'click' => 0,
                'generate_review' => 0,
                'redirect' => 0,
                'select_review' => 0,
                'submit_feedback' => 0
            ];
        }
        return $data;
    }

    public function createUserWithGoogle($email, $name, $googleId) {
        $cleanEmail = strtolower(trim((string)$email));
        $existing = $this->getUserByEmail($cleanEmail);
        if ($existing) {
            return $existing['id'] ?? md5($cleanEmail);
        }

        $docId = md5($cleanEmail);
        $data = [
            'email' => $cleanEmail,
            'password' => '',
            'role' => 'business',
            'name' => $name,
            'status' => 'active',
            'google_id' => $googleId,
            'google_email' => $cleanEmail,
            'payment_plan' => 'Unpaid',
            'plan_status' => 'inactive',
            'created_at' => date('c')
        ];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users?documentId={$docId}", 'POST', $fields);
        return $res ? $docId : null;
    }

    public function updateUserPlan($userId, $plan) {
        $data = ['payment_plan' => $plan];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=payment_plan", 'PATCH', $fields);
        return $res !== null;
    }

    public function deleteUser($userId) {
        $business = $this->getBusinessByOwnerId($userId);
        
        $this->request("users/{$userId}", 'DELETE');
        
        if ($business && isset($business['place_id'])) {
            $placeId = $business['place_id'];
            
            $this->request("businesses/{$placeId}", 'DELETE');
            
            // Cascading delete feedback
            $fbQuery = [
                'structuredQuery' => [
                    'from' => [['collectionId' => 'feedback']],
                    'where' => [
                        'fieldFilter' => [
                            'field' => ['fieldPath' => 'place_id'],
                            'op' => 'EQUAL',
                            'value' => ['stringValue' => $placeId]
                        ]
                    ]
                ]
            ];
            $fbRes = $this->request(':runQuery', 'POST', $fbQuery);
            if ($fbRes) {
                foreach ($fbRes as $item) {
                    if (isset($item['document'])) {
                        $doc = $this->fromFirestoreFields($item['document']);
                        if (isset($doc['id'])) {
                            $this->request("feedback/{$doc['id']}", 'DELETE');
                        }
                    }
                }
            }

            // Cascading delete reviews
            $revQuery = [
                'structuredQuery' => [
                    'from' => [['collectionId' => 'reviews']],
                    'where' => [
                        'fieldFilter' => [
                            'field' => ['fieldPath' => 'place_id'],
                            'op' => 'EQUAL',
                            'value' => ['stringValue' => $placeId]
                        ]
                    ]
                ]
            ];
            $revRes = $this->request(':runQuery', 'POST', $revQuery);
            if ($revRes) {
                foreach ($revRes as $item) {
                    if (isset($item['document'])) {
                        $doc = $this->fromFirestoreFields($item['document']);
                        if (isset($doc['id'])) {
                            $this->request("reviews/{$doc['id']}", 'DELETE');
                        }
                    }
                }
            }

            // Cascading delete analytics_events
            $anQuery = [
                'structuredQuery' => [
                    'from' => [['collectionId' => 'analytics_events']],
                    'where' => [
                        'fieldFilter' => [
                            'field' => ['fieldPath' => 'place_id'],
                            'op' => 'EQUAL',
                            'value' => ['stringValue' => $placeId]
                        ]
                    ]
                ]
            ];
            $anRes = $this->request(':runQuery', 'POST', $anQuery);
            if ($anRes) {
                foreach ($anRes as $item) {
                    if (isset($item['document'])) {
                        $doc = $this->fromFirestoreFields($item['document']);
                        if (isset($doc['id'])) {
                            $this->request("analytics_events/{$doc['id']}", 'DELETE');
                        }
                    }
                }
            }
        }
        return true;
    }

    public function updateUserGoogleInfo($userId, $googleId, $googleEmail) {
        $data = [
            'google_id' => $googleId,
            'google_email' => $googleEmail
        ];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=google_id&updateMask.fieldPaths=google_email", 'PATCH', $fields);
        return $res !== null;
    }

    public function getReviewsByPlaceId($placeId, $search = '', $rating = null) {
        return [];
    }

    public function saveReviewReply($reviewId, $replyText) {
        return true;
    }

    public function getReviewById($reviewId) {
        return null;
    }

    public function saveSyncedReview($placeId, array $data) {
        return true;
    }

    public function deleteReview($reviewId, $placeId) {
        return true;
    }

    public function getGoogleConnectedBusinesses() {
        return [];
    }

    // --- Debug Operations ---

    public function logDebug($category, $message, $details = null) {
        error_log("FIREBASE DEBUG [{$category}]: {$message}. Details: " . print_r($details, true));
        return true;
    }

    public function getRecentDebugLogs($limit = 100) {
        return [];
    }

    public function getDebugLogsByCategories(array $categories, $limit = 15) {
        return [];
    }

    public function clearDebugLogs() {
        return true;
    }

    // --- Mail Operations ---

    public function getMailTemplate($type) {
        return null;
    }

    public function saveMailTemplate($type, $subject, $bodyHtml) {
        return true;
    }

    public function getMailTemplates() {
        return [];
    }

    public function saveMailLog($type, $recipient, $subject, $status, $error = null, $smtpResponse = null) {
        return true;
    }

    public function getMailLogs($limit = 100) {
        return [];
    }

    // --- API Usage Monitor Operations ---

    public function logApiCall($apiName, $status, $errorMessage = null, $accountIdentifier = null) {
        return true;
    }

    public function getApiUsageStats() {
        return [];
    }

    public function getApiUsageLogs($limit = 100) {
        return [];
    }

    public function recordGmbAccountCall($accountIdentifier, $success = true, $errorMessage = null, $businessName = null, $ownerName = null, $plan = null) {
        return true;
    }

    public function getGmbTopAccounts($limit = 10, $offset = 0, $search = '') {
        return [];
    }

    public function getGmbTopAccountsCount($search = '') {
        return 0;
    }

    public function syncGmbAccountsFromDatabase() {
        return 0;
    }

    // --- App Settings Operations ---

    public function getAppSetting($key, $default = null) {
        return $default;
    }

    public function saveAppSetting($key, $value) {
        return true;
    }

    public function getAllAppSettings() {
        return [];
    }

    public function updateUserPlanDetails($userId, $plan, $status, $expiresAt) {
        return true;
    }

    public function getAgencySettings($ownerId) {
        return null;
    }

    public function saveAgencySettings($ownerId, array $data) {
        return true;
    }

    public function getAgencyBusinesses($ownerId) {
        return [];
    }

    public function getAgencyBusinessesCount($ownerId) {
        return 0;
    }

    public function saveAgencyBusiness($ownerId, array $data) {
        return true;
    }

    public function deleteAgencyBusiness($placeId) {
        return true;
    }

    public function getAgencies() {
        return [];
    }

    public function getAgencyDetails($ownerId) {
        return null;
    }

    public function updateAgencyFlyerSettings($placeId, array $data) {
        return true;
    }

    public function updateAgencyBusinessLogo($placeId, $logoPath) {
        return true;
    }

    public function updateAgencyMaxBusinesses($ownerId, $maxBusinesses) {
        return true;
    }

    public function getAgencySelectedReviews($ownerId, $placeId = null, $limit = 50) {
        return [];
    }

    // Stub implementations for persistent login
    public function createRememberToken($userId, $token, $expiresAt) {
        return true;
    }
    public function getUserByRememberToken($token) {
        return null;
    }
    public function deleteRememberToken($token) {
        return true;
    }
    public function deleteAllRememberTokensForUser($userId) {
        return true;
    }

    // Stub implementations for plan upgrade requests
    public function createPlanUpgradeRequest($userId, $plan) {
        return 0;
    }
    public function getPlanUpgradeRequests($status = null) {
        return [];
    }
    public function getUserPendingUpgradeRequest($userId) {
        return null;
    }
    public function updatePlanUpgradeRequest($id, $status, $note = null) {
        return true;
    }

    // Stub implementation for user phone update
    public function updateUserPhone($userId, $phone) {
        return true;
    }

    public function updateUserProfile($userId, $name, $email, $phone = null) {
        $data = ['name' => $name, 'email' => $email, 'phone' => $phone];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=name&updateMask.fieldPaths=email&updateMask.fieldPaths=phone", 'PATCH', $fields);
        return $res !== null;
    }

    public function updateUserPassword($userId, $passwordHash) {
        $data = ['password' => $passwordHash];
        $fields = $this->toFirestoreFields($data);
        $res = $this->request("users/{$userId}?updateMask.fieldPaths=password", 'PATCH', $fields);
        return $res !== null;
    }


    public function saveGmbData($placeId, array $gmbData) {
        // Firebase driver stub — not implemented (MySQL driver is primary)
        return false;
    }

    public function updateBusinessByOwnerId($ownerId, array $data) {
        // Firebase driver stub — not implemented (MySQL driver is primary)
        return false;
    }

    public function updateUserLastLogin($userId) {
        return true;
    }

    public function ensureOtpLoginsTableExists() {
        return true;
    }

    public function createOtpLogin($email, $otpCode, $resendCount = 0, $expiresInMinutes = 10) {
        return 1;
    }

    public function getLatestOtpLogin($email) {
        return null;
    }

    public function markOtpLoginUsed($id) {
        return true;
    }

    public function incrementOtpAttempts($id) {
        return true;
    }

    public function invalidateOtpsForEmail($email) {
        return true;
    }

    public function saveSelectedReview($placeId, $reviewText, $ipAddress, $rating = 5, $actionType = 'copied_and_redirected', $language = 'English', $sessionToken = '') {
        return true;
    }

    public function getSelectedReviewsByPlaceId($placeId) {
        return [];
    }

    public function ensurePaymentsTableExists() {
        return true;
    }

    public function createPaymentRecord($orderId, $userId, $plan, $amount, $paymentUrl = null, $gateway = 'webpresspay', $couponCode = null, $discountAmount = 0, $referralCode = null, $customerName = null, $customerEmail = null, $customerPhone = null) {
        return 1;
    }

    public function updatePaymentStatus($orderId, $status, $utr = null, $rawResponse = null) {
        return true;
    }

    public function getPaymentByOrderId($orderId) {
        return null;
    }

    public function getPaymentsList($limit = 50, $offset = 0) {
        return [];
    }

    public function getUserPayments($userId, $limit = 50) {
        return [];
    }

    public function getPdo() {
        return null;
    }
}



