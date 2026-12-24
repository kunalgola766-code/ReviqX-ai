<?php
/**
 * places.php
 * Server-side API proxy for Google Places API (Autocomplete & Details).
 */

class PlacesController {

    /**
     * Proxies search input to Google Places Autocomplete API.
     */
    public static function autocomplete($apiKey) {
        $q = isset($_GET['q']) ? trim($_GET['q']) : '';
        if (empty($q)) {
            echo json_encode([]);
            return;
        }

        if (empty($apiKey) || $apiKey === 'YOUR_GOOGLE_API_KEY') {
            http_response_code(400);
            echo json_encode(['error' => 'Google Places API key is not configured in Admin settings.']);
            return;
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';

        $url = "https://maps.googleapis.com/maps/api/place/autocomplete/json?input=" 
             . urlencode($q) . "&types=establishment&key=" . urlencode($apiKey);

        write_debug_log('API', "Places Autocomplete Request. Query: '$q'");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        write_debug_log('API', "Places Autocomplete Response Code: HTTP $httpCode", $response);

        if ($httpCode !== 200 || !$response) {
            APIMonitor::logCall('Google Places Autocomplete', false, "HTTP Error $httpCode or empty response");
            http_response_code(502);
            echo json_encode(['error' => 'Failed to connect to Google Places API.']);
            return;
        }

        $data = json_decode($response, true);
        $status = isset($data['status']) ? $data['status'] : 'UNKNOWN';
        $success = ($httpCode === 200 && in_array($status, ['OK', 'ZERO_RESULTS']));
        $err = $success ? null : (isset($data['error_message']) ? $data['error_message'] : "Google API Status: $status");
        APIMonitor::logCall('Google Places Autocomplete', $success, $err);

        $results = [];

        if (isset($data['predictions']) && !empty($data['predictions'])) {
            $predictions = array_slice($data['predictions'], 0, 5);
            $missingPinPlaceIds = [];

            foreach ($predictions as $index => $pred) {
                $postalCode = '';
                $desc = isset($pred['description']) ? $pred['description'] : '';
                $secText = isset($pred['structured_formatting']['secondary_text']) ? $pred['structured_formatting']['secondary_text'] : '';

                if (preg_match('/\b\d{5,6}\b/', $desc, $matches)) {
                    $postalCode = $matches[0];
                } elseif (preg_match('/\b\d{5,6}\b/', $secText, $matches)) {
                    $postalCode = $matches[0];
                } elseif (!empty($pred['terms'])) {
                    foreach ($pred['terms'] as $term) {
                        if (preg_match('/^\d{5,6}$/', trim($term['value']))) {
                            $postalCode = trim($term['value']);
                            break;
                        }
                    }
                }

                $results[$index] = [
                    'place_id' => $pred['place_id'],
                    'description' => $desc,
                    'main_text' => isset($pred['structured_formatting']['main_text']) ? $pred['structured_formatting']['main_text'] : $desc,
                    'secondary_text' => $secText,
                    'pin_code' => $postalCode
                ];

                if (empty($postalCode)) {
                    $missingPinPlaceIds[$index] = $pred['place_id'];
                }
            }

            // Perform fast batch fetch for any missing PIN codes
            if (!empty($missingPinPlaceIds)) {
                $mh = curl_multi_init();
                $curlHandles = [];

                foreach ($missingPinPlaceIds as $idx => $pid) {
                    $detailsUrl = "https://maps.googleapis.com/maps/api/place/details/json?place_id="
                                . urlencode($pid) . "&fields=address_components,formatted_address&key=" . urlencode($apiKey);
                    $ch = curl_init();
                    curl_setopt($ch, CURLOPT_URL, $detailsUrl);
                    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
                    curl_setopt($ch, CURLOPT_TIMEOUT, 3);
                    curl_multi_add_handle($mh, $ch);
                    $curlHandles[$idx] = $ch;
                }

                $running = null;
                do {
                    curl_multi_exec($mh, $running);
                    curl_multi_select($mh, 0.2);
                } while ($running > 0);

                foreach ($curlHandles as $idx => $ch) {
                    $content = curl_multi_getcontent($ch);
                    curl_multi_remove_handle($mh, $ch);
                    curl_close($ch);

                    if ($content) {
                        $detailData = json_decode($content, true);
                        if (isset($detailData['result']['address_components'])) {
                            foreach ($detailData['result']['address_components'] as $comp) {
                                if (isset($comp['types']) && in_array('postal_code', $comp['types'])) {
                                    $results[$idx]['pin_code'] = $comp['long_name'];
                                    break;
                                }
                            }
                        }
                        if (empty($results[$idx]['pin_code']) && isset($detailData['result']['formatted_address'])) {
                            if (preg_match('/\b\d{5,6}\b/', $detailData['result']['formatted_address'], $m)) {
                                $results[$idx]['pin_code'] = $m[0];
                            }
                        }
                    }
                }
                curl_multi_close($mh);
            }

            $results = array_values($results);
        }

        echo json_encode($results);
    }

    /**
     * Proxies Place ID to Google Place Details API.
     */
    public static function details($apiKey) {
        $placeId = isset($_GET['place_id']) ? trim($_GET['place_id']) : '';
        if (empty($placeId)) {
            http_response_code(400);
            echo json_encode(['error' => 'Place ID is required']);
            return;
        }

        if (empty($apiKey) || $apiKey === 'YOUR_GOOGLE_API_KEY') {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Google Places API key is not configured in Admin settings.']);
            return;
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';

        $url = "https://maps.googleapis.com/maps/api/place/details/json?place_id=" 
             . urlencode($placeId) . "&fields=name,formatted_address,geometry,rating,formatted_phone_number,website,types,address_components&key=" . urlencode($apiKey);

        write_debug_log('API', "Places Details Request. Place ID: '$placeId'");

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        write_debug_log('API', "Places Details Response Code: HTTP $httpCode", $response);

        if ($httpCode !== 200 || !$response) {
            APIMonitor::logCall('Google Place Details', false, "HTTP Error $httpCode or empty response");
            http_response_code(502);
            echo json_encode(['success' => false, 'error' => 'Failed to resolve place details from Google.']);
            return;
        }

        $data = json_decode($response, true);
        $status = isset($data['status']) ? $data['status'] : 'UNKNOWN';
        $success = ($httpCode === 200 && in_array($status, ['OK', 'ZERO_RESULTS']));
        $err = $success ? null : (isset($data['error_message']) ? $data['error_message'] : "Google API Status: $status");
        APIMonitor::logCall('Google Place Details', $success, $err);

        if (isset($data['result'])) {
            $res = $data['result'];
            $lat = isset($res['geometry']['location']['lat']) ? $res['geometry']['location']['lat'] : 0.0;
            $lng = isset($res['geometry']['location']['lng']) ? $res['geometry']['location']['lng'] : 0.0;
            
            // Map types array to category string
            $category = 'Other';
            if (isset($res['types']) && is_array($res['types']) && !empty($res['types'])) {
                // capitalize and format first element
                $category = ucwords(str_replace('_', ' ', $res['types'][0]));
            }

            // Extract postal code (pin code) from address_components or fallback to regex on formatted_address
            $postalCode = '';
            if (isset($res['address_components']) && is_array($res['address_components'])) {
                foreach ($res['address_components'] as $component) {
                    if (isset($component['types']) && in_array('postal_code', $component['types'])) {
                        $postalCode = $component['long_name'];
                        break;
                    }
                }
            }
            if (empty($postalCode) && isset($res['formatted_address'])) {
                if (preg_match('/\b\d{5,6}\b/', $res['formatted_address'], $matches)) {
                    $postalCode = $matches[0];
                }
            }
            
            echo json_encode([
                'success' => true,
                'name' => isset($res['name']) ? $res['name'] : '',
                'address' => isset($res['formatted_address']) ? $res['formatted_address'] : '',
                'place_id' => $placeId,
                'latitude' => $lat,
                'longitude' => $lng,
                'rating' => isset($res['rating']) ? $res['rating'] : 4.5,
                'phone' => isset($res['formatted_phone_number']) ? $res['formatted_phone_number'] : '',
                'website' => isset($res['website']) ? $res['website'] : '',
                'category' => $category,
                'postal_code' => $postalCode
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'No place details returned by Google.']);
        }
    }
}

