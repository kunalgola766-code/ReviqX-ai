<?php
/**
 * refresh_business.php
 * AJAX endpoint — refreshes the stored GMB data from Google Places for the current business owner.
 * Only accessible to authenticated business owners.
 * Called when the user clicks "Refresh Business Information" in the analyzer or profile page.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/business/business_profile.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Access denied.']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'POST method required.']);
    exit;
}

global $db, $config;
$ownerId  = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    http_response_code(404);
    echo json_encode(['success' => false, 'error' => 'No connected business profile found.']);
    exit;
}

$apiKey = !empty($config['google']['places_api_key']) ? $config['google']['places_api_key'] : ($config['google']['maps_api_key'] ?? '');
if (empty($apiKey) || in_array($apiKey, ['YOUR_MAPS_API_KEY', 'YOUR_PLACES_API_KEY', 'YOUR_GOOGLE_API_KEY'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Google Places API key is not configured in Admin settings.']);
    exit;
}

try {
    $pdo     = $db->getPdo();
    $profile = BusinessProfile::refresh($business, $apiKey, $pdo);

    echo json_encode([
        'success'  => true,
        'message'  => 'Business information refreshed successfully from Google.',
        'updated'  => date('c'),
        'profile'  => [
            'name'            => $profile['name'],
            'address'         => $profile['address'],
            'phone'           => $profile['phone'],
            'website'         => $profile['website'],
            'category'        => $profile['category'],
            'rating'          => $profile['rating'],
            'reviews_count'   => $profile['reviews_count'],
            'business_status' => $profile['business_status'],
            'photos_count'    => $profile['photos_count'],
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage()
    ]);
}
