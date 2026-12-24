<?php
/**
 * feedback_handler.php
 * Handles customer private negative feedback submission with Honeypot verification.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../security/honeypot.php';

global $db;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Honeypot & CAPTCHA security validation
$securityCheck = Honeypot::validate('funnel_form', $_POST, $db);
if (!$securityCheck['valid']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $securityCheck['error']]);
    exit;
}

$captchaCheck = Honeypot::validateCaptcha('funnel_form', $_POST, $db);
if (!$captchaCheck['valid']) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $captchaCheck['error']]);
    exit;
}

$placeId = trim($_POST['place_id'] ?? '');
$rating = isset($_POST['rating']) ? (int)$_POST['rating'] : 0;
$name = trim($_POST['name'] ?? '');
$message = trim($_POST['message'] ?? '');
$contact = trim($_POST['contact'] ?? '');

if (empty($placeId) || $rating < 1 || $rating > 5 || empty($message) || empty($name)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Please provide your name, a valid rating, and a message.']);
    exit;
}

try {
    // Verify business exists
    $business = $db->getBusinessByPlaceId($placeId);
    if (!$business) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Business profile not found.']);
        exit;
    }

    // Save negative review privately
    $saved = $db->addFeedback($placeId, $rating, $message, $name, !empty($contact) ? $contact : null);
    
    if ($saved) {
        // Track analytics metric for low feedback clicks
        try {
            $db->incrementMetric($placeId, 'negative_feedback');
        } catch (Exception $e) {
            // Ignore metrics tracking failure
        }
        
        echo json_encode(['success' => true, 'message' => 'Thank you for your feedback. It has been saved privately.']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save feedback. Please try again.']);
    }
} catch (Exception $e) {
    write_debug_log('Feedback Handler Error', $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'A database error occurred.']);
}
