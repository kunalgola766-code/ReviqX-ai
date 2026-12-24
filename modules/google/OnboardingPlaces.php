<?php
require_once __DIR__ . '/../business/OnboardingFlow.php';

class OnboardingPlaces {
    public static function isConfigured($key) {
        return is_string($key) && trim($key) !== '' && !str_contains($key, 'YOUR_');
    }

    private static function token() {
        if (empty($_SESSION['onboarding_places_token'])) {
            $bytes = random_bytes(16);
            $bytes[6] = chr((ord($bytes[6]) & 15) | 64);
            $bytes[8] = chr((ord($bytes[8]) & 63) | 128);
            $hex = bin2hex($bytes);
            $_SESSION['onboarding_places_token'] = substr($hex,0,8) . '-' . substr($hex,8,4) . '-' . substr($hex,12,4) . '-' . substr($hex,16,4) . '-' . substr($hex,20);
        }
        return $_SESSION['onboarding_places_token'];
    }

    private static function request($endpoint, $params, $key) {
        if (!self::isConfigured($key))
            throw new RuntimeException('Google Maps search is not configured. Use manual setup.');
        if (!function_exists('curl_init'))
            throw new RuntimeException('Google Maps search is unavailable. Use manual setup.');
        $headers = ['Content-Type: application/json', 'X-Goog-Api-Key: ' . $key];
        if ($endpoint === 'autocomplete') {
            $url = 'https://places.googleapis.com/v1/places:autocomplete';
            $body = json_encode($params + ['sessionToken' => self::token()], JSON_THROW_ON_ERROR);
        } else {
            $url = 'https://places.googleapis.com/v1/places/' . rawurlencode($params['id'])
                . '?' . http_build_query(['sessionToken' => self::token()]);
            $headers[] = 'X-Goog-FieldMask: id,displayName,formattedAddress,location,googleMapsUri';
            $body = null;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8,
            CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => $headers]);
        if ($body !== null) { curl_setopt($ch, CURLOPT_POST, true); curl_setopt($ch, CURLOPT_POSTFIELDS, $body); }
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = is_string($body) ? json_decode($body, true) : null;
        if ($status !== 200 || !is_array($data)) {
            if ($status === 429) throw new RuntimeException('Google Maps search has reached its limit. Try again later or use manual setup.');
            if ($status === 400 || $status === 403) throw new RuntimeException('Google Maps rejected the request. Check the Places API key and permissions.');
            throw new RuntimeException('Google Maps search is unavailable. Try again or use manual setup.');
        }
        return $data;
    }

    public static function search($query, $key) {
        if (!is_string($query) || mb_strlen(trim($query)) < 3 || mb_strlen($query) > 200) return [];
        $data = self::request('autocomplete', ['input' => trim($query), 'includedPrimaryTypes' => ['establishment']], $key);
        $results = [];
        foreach ($data['suggestions'] ?? [] as $suggestion) {
            $p = $suggestion['placePrediction'] ?? [];
            if (empty($p['placeId'])) continue;
            $results[] = ['place_id' => $p['placeId'], 'name' => $p['structuredFormat']['mainText']['text'] ?? $p['text']['text'] ?? '',
                'address' => $p['structuredFormat']['secondaryText']['text'] ?? ''];
        }
        return array_slice($results, 0, 5);
    }

    public static function details($id, $key) {
        if (!is_string($id) || !preg_match('/^[A-Za-z0-9_-]{5,255}$/D', $id))
            throw new InvalidArgumentException('Select a valid Google business.');
        $p = self::request('details', ['id' => $id], $key);
        unset($_SESSION['onboarding_places_token']);
        $name = $p['displayName']['text'] ?? '';
        if (empty($p['id']) || !$name || empty($p['formattedAddress']))
            throw new RuntimeException('Google did not return complete business details.');
        return ['place_id' => $p['id'], 'name' => $name, 'address' => $p['formattedAddress'],
            'latitude' => (float)($p['location']['latitude'] ?? 0),
            'longitude' => (float)($p['location']['longitude'] ?? 0),
            'maps_url' => $p['googleMapsUri'] ?? ('https://www.google.com/maps/search/?api=1&query=' . rawurlencode($name) . '&query_place_id=' . rawurlencode($p['id'])),
            'review_url' => 'https://search.google.com/local/writereview?placeid=' . rawurlencode($p['id'])];
    }

    public static function select($id, $key) {
        $details = self::details($id, $key);
        $_SESSION['onboarding_place'] = ['details' => $details, 'expires' => time() + 1800];
        return $details;
    }

    public static function selected($id, $key) {
        $saved = $_SESSION['onboarding_place'] ?? [];
        if (($saved['expires'] ?? 0) > time() && ($saved['details']['place_id'] ?? '') === $id) return $saved['details'];
        return self::select($id, $key);
    }

    // Only follow HTTPS redirects between known Google Maps hosts. Pin each public IP.
    public static function placeIdFromLink($link) {
        if (!OnboardingFlow::validReviewUrl($link)) throw new InvalidArgumentException('Enter a valid Google Maps link.');
        for ($i = 0; $i < 5; $i++) {
            $parts = parse_url($link);
            parse_str($parts['query'] ?? '', $query);
            foreach (['query_place_id','place_id'] as $key) {
                if (isset($query[$key]) && is_string($query[$key]) && preg_match('/^[A-Za-z0-9_-]{5,255}$/D', $query[$key])) return $query[$key];
            }
            if (preg_match('/!1s(ChI[A-Za-z0-9_-]+)/', rawurldecode($link), $m)) return $m[1];
            $host = strtolower($parts['host'] ?? '');
            if (!in_array($host, ['maps.app.goo.gl','goo.gl','g.page','maps.google.com','www.google.com','google.com','www.google.co.in'], true)) break;
            if (!OnboardingFlow::validReviewUrl($link) || !function_exists('curl_init')) break;
            $ips = gethostbynamel($host) ?: [];
            $ip = null;
            foreach ($ips as $candidate) {
                if (filter_var($candidate, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) { $ip = $candidate; break; }
            }
            if (!$ip) break;
            $location = '';
            $ch = curl_init($link);
            curl_setopt_array($ch, [CURLOPT_NOBODY => true, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3,
                CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_RESOLVE => [$host . ':443:' . $ip],
                CURLOPT_HEADERFUNCTION => static function($ch, $line) use (&$location) {
                    if (stripos($line, 'Location:') === 0) $location = trim(substr($line, 9));
                    return strlen($line);
                }]);
            curl_exec($ch);
            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            if ($status < 300 || $status >= 400 || !OnboardingFlow::validReviewUrl($location)) break;
            $link = $location;
        }
        throw new RuntimeException('This link could not be resolved to a Place ID. Search by business name or use manual setup.');
    }
}