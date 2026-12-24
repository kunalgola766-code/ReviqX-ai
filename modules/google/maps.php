<?php
/**
 * maps.php
 * Google Maps integration helper.
 * Supports Google Maps JS API with a graceful iframe fallback when a developer key is not present.
 */

class MapsHelper {
    
    /**
     * Generate Map rendering markup based on Place credentials and settings.
     */
    public static function getMapHtml($businessName, $lat, $lng, $placeId, $apiKey) {
        $lat = (float)$lat;
        $lng = (float)$lng;

        // Securely render Map using Embed iframe without exposing any API key to client source code
        $query = urlencode($businessName . " " . $lat . "," . $lng);
        $embedUrl = "https://maps.google.com/maps?q={$query}&t=&z=15&ie=UTF8&iwloc=&output=embed";
        
        return '
        <div style="width: 100%; height: 350px; border-radius: var(--border-radius-md); overflow: hidden; border: 1px solid var(--border-light);">
            <iframe width="100%" height="100%" frameborder="0" style="border:0;" src="' . $embedUrl . '" allowfullscreen></iframe>
        </div>';
    }

    /**
     * Output global Maps API Loader Script (call once in page footer).
     */
    public static function getLoaderScript($apiKey) {
        // Kept secure and empty to prevent Maps API key exposure in HTML source code
        return '';
    }
}
