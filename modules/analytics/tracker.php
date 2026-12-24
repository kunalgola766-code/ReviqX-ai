<?php
/**
 * tracker.php
 * Controller handler to track customer funnel event occurrences in the database.
 */

class AnalyticsController {
    
    /**
     * Log a funnel interaction event.
     */
    public static function track($db) {
        $placeId = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';
        $event = isset($_GET['event']) ? trim($_GET['event']) : '';

        // Handle POST inputs as well
        if (empty($placeId) && $_SERVER['REQUEST_METHOD'] === 'POST') {
            $placeId = isset($_POST['place_id']) ? trim($_POST['place_id']) : '';
            $event = isset($_POST['event']) ? trim($_POST['event']) : '';
        }

        $validEvents = ['click', 'redirect', 'generate_review', 'select_review', 'copy_review', 'submit_feedback'];

        if (empty($placeId) || !preg_match('/^[a-zA-Z0-9_\-\.]{3,128}$/', $placeId) || empty($event) || !in_array($event, $validEvents, true)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid analytics parameter mapping.']);
            return;
        }

        try {
            $db->incrementMetric($placeId, $event);
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            error_log('Analytics track error: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Analytics tracking error.']);
        }
    }
}
