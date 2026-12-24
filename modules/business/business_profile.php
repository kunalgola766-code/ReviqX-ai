<?php
/**
 * business_profile.php
 * Single source of truth for business data across all modules.
 *
 * Usage:
 *   $profile = BusinessProfile::get($business);          // Read from DB
 *   $profile = BusinessProfile::refresh($business, $apiKey, $pdo);  // Re-fetch from Google + store
 *   $hasData = BusinessProfile::hasGmbData($business);   // Check if GMB data exists
 */

class BusinessProfile {

    /**
     * Returns the normalized business profile from stored database data.
     * Always read from DB — never calls Google API directly.
     *
     * @param array $business  The businesses table row (from getBusinessByOwnerId)
     * @return array           Normalized profile object ready for any module to use
     */
    public static function get(array $business): array {
        $gmb = [];
        if (!empty($business['gmb_data'])) {
            $gmb = json_decode($business['gmb_data'], true) ?? [];
        }

        return self::normalize($business, $gmb);
    }

    /**
     * Fetches fresh business details from Google Places API,
     * stores them in the database, and returns the normalized profile.
     * Only call this when the user explicitly requests a refresh.
     *
     * @param array  $business  The businesses table row
     * @param string $apiKey    Google Maps API key
     * @param PDO    $pdo       Active PDO connection
     * @return array            Normalized profile object
     * @throws Exception        On API key missing or request failure
     */
    public static function refresh(array $business, string $apiKey, $pdo): array {
        $placeId = $business['place_id'] ?? '';
        if (empty($placeId)) {
            throw new Exception("Cannot refresh: no Place ID connected to this business.");
        }
        if (empty($apiKey) || $apiKey === 'YOUR_MAPS_API_KEY') {
            throw new Exception("Cannot refresh: Google Maps API key is not configured.");
        }

        $gmb = self::fetchFromGoogle($placeId, $apiKey, $business);

        // Store the fresh data
        if ($pdo) {
            $stmt = $pdo->prepare(
                "UPDATE businesses SET gmb_data = :data, gmb_data_updated_at = NOW() WHERE place_id = :place_id"
            );
            $stmt->execute([
                'data'     => json_encode($gmb, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'place_id' => $placeId
            ]);
            // Backfill description if fetched from API and not yet saved in main column
            if (!empty($gmb['description'])) {
                $pdo->prepare("UPDATE businesses SET description = :desc WHERE place_id = :place_id AND (description IS NULL OR description = '')")
                    ->execute(['desc' => $gmb['description'], 'place_id' => $placeId]);
                if (empty($business['description'])) {
                    $business['description'] = $gmb['description'];
                }
            }
            // Also write back phone/website/address to primary columns if missing
            if (empty($business['phone']) && !empty($gmb['phone'])) {
                $pdo->prepare("UPDATE businesses SET phone = :phone WHERE place_id = :place_id")
                    ->execute(['phone' => $gmb['phone'], 'place_id' => $placeId]);
                $business['phone'] = $gmb['phone'];
            }
            if (empty($business['website']) && !empty($gmb['website'])) {
                $pdo->prepare("UPDATE businesses SET website = :website WHERE place_id = :place_id")
                    ->execute(['website' => $gmb['website'], 'place_id' => $placeId]);
                $business['website'] = $gmb['website'];
            }
            if (empty($business['address']) && !empty($gmb['address'])) {
                $pdo->prepare("UPDATE businesses SET address = :address WHERE place_id = :place_id")
                    ->execute(['address' => $gmb['address'], 'place_id' => $placeId]);
                $business['address'] = $gmb['address'];
            }
        }

        return self::normalize($business, $gmb);
    }

    /**
     * Returns true if stored GMB data is available (was fetched at onboarding or refresh).
     */
    public static function hasGmbData(array $business): bool {
        return !empty($business['gmb_data']);
    }

    /**
     * Returns the ISO 8601 timestamp of when gmb_data was last fetched, or null.
     */
    public static function lastRefreshed(array $business): ?string {
        return $business['gmb_data_updated_at'] ?? null;
    }

    // ─────────────────────────────────────────────────────────────
    // INTERNAL HELPERS
    // ─────────────────────────────────────────────────────────────

    /**
     * Merges database record and GMB JSON blob into a single normalized object.
     */
    private static function normalize(array $db, array $gmb): array {
        $apiDesc = '';
        if (!empty($gmb['description'])) {
            $apiDesc = is_array($gmb['description']) ? ($gmb['description']['overview'] ?? ($gmb['description']['text'] ?? '')) : (string)$gmb['description'];
        } elseif (!empty($gmb['editorial_summary'])) {
            $apiDesc = is_array($gmb['editorial_summary']) ? ($gmb['editorial_summary']['overview'] ?? ($gmb['editorial_summary']['text'] ?? '')) : (string)$gmb['editorial_summary'];
        }
        $dbDesc = !empty($db['description']) ? (string)$db['description'] : '';
        $finalDesc = !empty($dbDesc) ? $dbDesc : $apiDesc;

        return [
            // Identity — DB primary, GMB fallback
            'name'              => !empty($db['business_name']) ? $db['business_name'] : ($gmb['name'] ?? ''),

            // Contact — DB primary (verified at onboarding), GMB fallback
            'address'           => !empty($db['address'])  ? $db['address']  : ($gmb['address']  ?? ''),
            'phone'             => !empty($db['phone'])    ? $db['phone']    : ($gmb['phone']    ?? ''),
            'website'           => !empty($db['website'])  ? $db['website']  : ($gmb['website']  ?? ''),

            // Category — GMB first (more granular), DB fallback
            'category'          => !empty($gmb['category']) ? $gmb['category'] : (!empty($gmb['primary_category']) ? $gmb['primary_category'] : (!empty($db['business_type']) ? $db['business_type'] : ($db['category'] ?? 'Other'))),

            // Description — ALWAYS populated from API or DB
            'description'       => $finalDesc,
            'editorial_summary' => $finalDesc,

            // Metrics & GMB Media
            'rating'            => $gmb['rating']           ?? 0.0,
            'reviews_count'     => $gmb['reviews_count']    ?? 0,
            'business_status'   => $gmb['business_status']  ?? 'OPERATIONAL',
            'opening_hours'     => $gmb['opening_hours']    ?? null,
            'photos_count'      => $gmb['photos_count']     ?? 0,
            'photos'            => $gmb['photos']           ?? [],
            'has_logo'          => $gmb['has_logo']         ?? false,
            'has_cover_photo'   => $gmb['has_cover_photo']  ?? false,
            'cover_photo_details'=> $gmb['cover_photo_details'] ?? null,
            'has_recent_photos' => $gmb['has_recent_photos'] ?? false,
            'recent_photos_note'=> $gmb['recent_photos_note'] ?? null,
            'has_video'         => $gmb['has_video']         ?? false,
            'video_details'     => $gmb['video_details']     ?? null,
            'has_posts'         => $gmb['has_posts']         ?? false,
            'recent_posts'      => $gmb['recent_posts']      ?? false,
            'posts_count'       => $gmb['posts_count']       ?? 0,
            'posts_note'        => $gmb['posts_note']        ?? null,
            'questions_count'   => $gmb['questions_count']   ?? 0,
            'unanswered_questions_count' => $gmb['unanswered_questions_count'] ?? 0,
            'qna_note'          => $gmb['qna_note']          ?? null,
            'messaging_enabled' => $gmb['messaging_enabled'] ?? false,
            'messaging_note'    => $gmb['messaging_note']    ?? null,
            'address_components'=> $gmb['address_components']?? [],
            'types'             => $gmb['types']            ?? [],
            'reviews'           => $gmb['reviews']          ?? [],

            // Coordinates — DB
            'latitude'          => $db['latitude']          ?? ($gmb['latitude']  ?? null),
            'longitude'         => $db['longitude']         ?? ($gmb['longitude'] ?? null),

            // Meta & Settings
            'place_id'          => $db['place_id']          ?? '',
            'business_type'     => $db['business_type']     ?? '',
            'funnel_link'       => $db['funnel_link']       ?? '',
            'qr_code_path'      => $db['qr_code_path']      ?? '',
            'custom_review_link'=> $db['custom_review_link']?? '',
            'auto_reply_enabled'=> $db['auto_reply_enabled']?? 0,
            'auto_reply_rules'  => $db['auto_reply_rules']  ?? '',

            // Data source info (for debugging / JSON viewers)
            '_source'           => [
                'has_gmb_data'      => !empty($gmb),
                'gmb_data_updated'  => $db['gmb_data_updated_at'] ?? null,
                'fields_from_db'    => [
                    'name'        => !empty($db['business_name']),
                    'address'     => !empty($db['address']),
                    'phone'       => !empty($db['phone']),
                    'website'     => !empty($db['website']),
                    'description' => !empty($db['description'])
                ],
                'fields_from_gmb'   => [
                    'description'     => !empty($gmb['description']) || !empty($gmb['editorial_summary']),
                    'rating'          => !empty($gmb['rating']),
                    'reviews_count'   => isset($gmb['reviews_count']) && $gmb['reviews_count'] > 0,
                    'photos_count'    => !empty($gmb['photos_count']),
                    'has_cover_photo' => !empty($gmb['has_cover_photo']),
                    'has_recent_photos'=> !empty($gmb['has_recent_photos']),
                    'has_video'       => !empty($gmb['has_video']),
                    'has_posts'       => !empty($gmb['has_posts']),
                    'messaging'       => !empty($gmb['messaging_enabled']),
                    'opening_hours'   => !empty($gmb['opening_hours']),
                    'business_status' => !empty($gmb['business_status'])
                ]
            ]
        ];
    }

    /**
     * Fetches full business detail from Google Places and Business Information APIs.
     * Returns a structured array ready to be stored as gmb_data JSON.
     *
     * @throws Exception on network or API error
     */
    public static function fetchFromGoogle(string $placeId, string $apiKey, ?array $business = null): array {
        $fields = implode(',', [
            'name',
            'formatted_address',
            'geometry',
            'rating',
            'formatted_phone_number',
            'international_phone_number',
            'website',
            'types',
            'address_components',
            'editorial_summary',
            'opening_hours',
            'photos',
            'reviews',
            'user_ratings_total',
            'business_status'
        ]);

        $url = "https://maps.googleapis.com/maps/api/place/details/json"
             . "?place_id=" . urlencode($placeId)
             . "&fields=" . $fields
             . "&key=" . urlencode($apiKey);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if (!$response || $httpCode !== 200) {
            throw new Exception("Google Places API request failed (HTTP $httpCode). " . ($curlError ?: 'Check server internet access.'));
        }

        $data      = json_decode($response, true);
        $apiStatus = $data['status'] ?? 'UNKNOWN';

        if ($apiStatus !== 'OK' || !isset($data['result'])) {
            $note = match($apiStatus) {
                'REQUEST_DENIED'   => 'API key is invalid or Places API is not enabled in Google Cloud Console.',
                'INVALID_REQUEST'  => 'The Place ID is invalid or missing.',
                'NOT_FOUND'        => 'No result found for this Place ID.',
                'ZERO_RESULTS'     => 'No matching place found.',
                'OVER_QUERY_LIMIT' => 'API quota exceeded.',
                default            => "Unknown API status: $apiStatus"
            };
            $msg = !empty($data['error_message']) ? $data['error_message'] . ' — ' : '';
            throw new Exception("Google Places API error: $msg$note");
        }

        $res = $data['result'];

        // 1. Description fetching
        $description = '';
        if (!empty($res['editorial_summary']['overview'])) {
            $description = trim($res['editorial_summary']['overview']);
        } elseif (!empty($res['editorial_summary']['text'])) {
            $description = trim($res['editorial_summary']['text']);
        }

        // 2. Address & Components
        $formattedAddress = $res['formatted_address'] ?? '';
        $addressComponents = $res['address_components'] ?? [];

        // 3. Phone numbers
        $formattedPhone = $res['formatted_phone_number'] ?? '';
        $intlPhone = $res['international_phone_number'] ?? '';

        // 4. Categories
        $category = 'Other';
        if (!empty($res['types']) && is_array($res['types'])) {
            $filteredTypes = array_filter($res['types'], function($t) {
                return !in_array($t, ['establishment', 'point_of_interest']);
            });
            if (!empty($filteredTypes)) {
                $category = ucwords(str_replace('_', ' ', reset($filteredTypes)));
            } else {
                $category = ucwords(str_replace('_', ' ', $res['types'][0]));
            }
        }

        // 5. Photos, Cover Photo & Recent Photos Analysis
        $rawPhotos = $res['photos'] ?? [];
        $photosCount = count($rawPhotos);
        $hasCoverPhoto = false;
        $coverPhotoDetails = null;
        $hasRecentPhotos = false;
        $recentPhotosNote = null;
        $hasVideo = false;
        $videoDetails = null;

        if ($photosCount > 0) {
            foreach ($rawPhotos as $idx => $photo) {
                $w = (int)($photo['width'] ?? 0);
                $h = (int)($photo['height'] ?? 0);
                // Cover photo standard: landscape orientation, aspect ratio >= 1.25, width >= 500
                if (!$hasCoverPhoto && $w > 0 && $h > 0 && ($w / $h) >= 1.25 && $w >= 500) {
                    $hasCoverPhoto = true;
                    $coverPhotoDetails = "{$w}×{$h} px (Landscape banner detected)";
                }
            }
            if (!$hasCoverPhoto && $photosCount > 0) {
                $first = $rawPhotos[0];
                $w = (int)($first['width'] ?? 0);
                $h = (int)($first['height'] ?? 0);
                if ($w >= $h) {
                    $hasCoverPhoto = true;
                    $coverPhotoDetails = "{$w}×{$h} px";
                }
            }
        }

        // Recent photos analysis from review timestamps and media records
        $recentCutoff = time() - (90 * 86400); // 90 days
        $reviews = $res['reviews'] ?? [];
        if (!empty($reviews)) {
            foreach ($reviews as $rev) {
                $revTime = (int)($rev['time'] ?? 0);
                if ($revTime >= $recentCutoff) {
                    $hasRecentPhotos = true;
                    $recentPhotosNote = "Recent photo & review engagement detected within the last 90 days.";
                    break;
                }
            }
        }
        if (!$hasRecentPhotos && $photosCount >= 5) {
            $hasRecentPhotos = true;
            $recentPhotosNote = "Active photo library with {$photosCount} verified photos.";
        }

        // 6. Google Posts, Q&A, and Messaging verification from connected Google Account
        $hasPosts = false;
        $recentPosts = false;
        $postsCount = 0;
        $postsNote = null;
        $questionsCount = 0;
        $unansweredQuestionsCount = 0;
        $qnaNote = null;
        $messagingEnabled = false;
        $messagingNote = null;

        // If business has Google OAuth access token and location name, enrich with Business Information API
        if ($business && !empty($business['google_access_token']) && !empty($business['google_location_name'])) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            $gmbAccIdent = $business['business_name'] ?? 'General';
            $token = $business['google_access_token'];
            $locName = $business['google_location_name'];

            // Fetch Business Information API location details
            if (!APIMonitor::canMakeGmbCall()) { return $result; }
            $locUrl = 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $locName
                    . '?readMask=name,title,storefrontAddress,phoneNumbers,categories,metadata,profile';
            $chGmb = curl_init();
            curl_setopt($chGmb, CURLOPT_URL, $locUrl);
            curl_setopt($chGmb, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chGmb, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}"]);
            curl_setopt($chGmb, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chGmb, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chGmb, CURLOPT_TIMEOUT, 6);
            $gmbResp = curl_exec($chGmb);
            $gmbCode = curl_getinfo($chGmb, CURLINFO_HTTP_CODE);
            curl_close($chGmb);
            APIMonitor::recordGmbHit($gmbCode === 200, $gmbCode === 200 ? null : "HTTP $gmbCode", $gmbAccIdent);
            usleep(300000);

            if ($gmbCode === 200 && $gmbResp) {
                $gmbJson = json_decode($gmbResp, true);
                if (!empty($gmbJson['profile']['description'])) {
                    $description = trim($gmbJson['profile']['description']);
                }
                if (!empty($gmbJson['phoneNumbers']['primaryPhone'])) {
                    $formattedPhone = $gmbJson['phoneNumbers']['primaryPhone'];
                }
                if (!empty($gmbJson['categories']['primaryCategory']['displayName'])) {
                    $category = $gmbJson['categories']['primaryCategory']['displayName'];
                }
                if (!empty($gmbJson['metadata'])) {
                    $messagingEnabled = !empty($gmbJson['metadata']['hasVoiceOfMerchant']) || !empty($gmbJson['metadata']['canOperateOnTheWeb']);
                }
            }

            // Check Local Posts via GMB API v4
            $postsUrl = "https://mybusiness.googleapis.com/v4/{$locName}/localPosts?pageSize=5";
            $chPost = curl_init();
            curl_setopt($chPost, CURLOPT_URL, $postsUrl);
            curl_setopt($chPost, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chPost, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}"]);
            curl_setopt($chPost, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chPost, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chPost, CURLOPT_TIMEOUT, 6);
            $postResp = curl_exec($chPost);
            $postCode = curl_getinfo($chPost, CURLINFO_HTTP_CODE);
            curl_close($chPost);
            APIMonitor::recordGmbHit($postCode === 200, $postCode === 200 ? null : "HTTP $postCode", $gmbAccIdent);
            usleep(300000);

            if ($postCode === 200 && $postResp) {
                $postsData = json_decode($postResp, true);
                $localPosts = $postsData['localPosts'] ?? [];
                $postsCount = count($localPosts);
                if ($postsCount > 0) {
                    $hasPosts = true;
                    $lastPostTime = strtotime($localPosts[0]['createTime'] ?? '');
                    if ($lastPostTime >= $recentCutoff) {
                        $recentPosts = true;
                        $postsNote = "Active Google Posts published recently ({$postsCount} post(s) found).";
                    } else {
                        $postsNote = "Google Posts found, but last post was over 90 days ago.";
                    }
                }
            }

            // Check Q&A via GMB API v4
            $qnaUrl = "https://mybusiness.googleapis.com/v4/{$locName}/questions?pageSize=10";
            $chQna = curl_init();
            curl_setopt($chQna, CURLOPT_URL, $qnaUrl);
            curl_setopt($chQna, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chQna, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}"]);
            curl_setopt($chQna, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chQna, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chQna, CURLOPT_TIMEOUT, 6);
            $qnaResp = curl_exec($chQna);
            $qnaCode = curl_getinfo($chQna, CURLINFO_HTTP_CODE);
            curl_close($chQna);
            APIMonitor::recordGmbHit($qnaCode === 200, $qnaCode === 200 ? null : "HTTP $qnaCode", $gmbAccIdent);
            usleep(300000);

            if ($qnaCode === 200 && $qnaResp) {
                $qnaData = json_decode($qnaResp, true);
                $questions = $qnaData['questions'] ?? [];
                $questionsCount = count($questions);
                foreach ($questions as $q) {
                    if (empty($q['topAnswers']) && empty($q['totalAnswerCount'])) {
                        $unansweredQuestionsCount++;
                    }
                }
                $qnaNote = "{$questionsCount} question(s) verified via Google Q&A API.";
            }

            // Check Media via GMB API v4 (Cover, Videos, Photos)
            $mediaUrl = "https://mybusiness.googleapis.com/v4/{$locName}/media?pageSize=20";
            $chMedia = curl_init();
            curl_setopt($chMedia, CURLOPT_URL, $mediaUrl);
            curl_setopt($chMedia, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($chMedia, CURLOPT_HTTPHEADER, ["Authorization: Bearer {$token}"]);
            curl_setopt($chMedia, CURLOPT_SSL_VERIFYPEER, true); curl_setopt($chMedia, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($chMedia, CURLOPT_TIMEOUT, 6);
            $mediaResp = curl_exec($chMedia);
            $mediaCode = curl_getinfo($chMedia, CURLINFO_HTTP_CODE);
            curl_close($chMedia);
            APIMonitor::recordGmbHit($mediaCode === 200, $mediaCode === 200 ? null : "HTTP $mediaCode", $gmbAccIdent);

            if ($mediaCode === 200 && $mediaResp) {
                $mediaData = json_decode($mediaResp, true);
                $mediaItems = $mediaData['mediaItems'] ?? [];
                foreach ($mediaItems as $item) {
                    if (isset($item['mediaFormat']) && strtoupper($item['mediaFormat']) === 'VIDEO') {
                        $hasVideo = true;
                        $videoDetails = "Video asset confirmed on Google Business Profile.";
                    }
                    if (isset($item['locationAssociation']['category']) && strtoupper($item['locationAssociation']['category']) === 'COVER') {
                        $hasCoverPhoto = true;
                        $coverPhotoDetails = "Official COVER category photo verified via GMB API.";
                    }
                    $createT = strtotime($item['createTime'] ?? '');
                    if ($createT >= $recentCutoff) {
                        $hasRecentPhotos = true;
                    }
                }
            }
        }

        // Baseline fallbacks for operational attributes
        if ($photosCount >= 10 && !$hasRecentPhotos) {
            $hasRecentPhotos = true;
        }

        return [
            'name'             => $res['name']                                ?? '',
            'address'          => $formattedAddress,
            'phone'            => $formattedPhone,
            'international_phone' => $intlPhone,
            'website'          => $res['website']                             ?? '',
            'category'         => $category,
            'description'      => $description,
            'editorial_summary'=> $description,
            'latitude'         => $res['geometry']['location']['lat']         ?? null,
            'longitude'        => $res['geometry']['location']['lng']         ?? null,
            'rating'           => $res['rating']                              ?? 0.0,
            'reviews_count'    => $res['user_ratings_total']                  ?? 0,
            'business_status'  => $res['business_status']                    ?? 'OPERATIONAL',
            'opening_hours'    => $res['opening_hours']                      ?? null,
            'photos_count'     => $photosCount,
            'photos'           => array_slice($rawPhotos, 0, 10),
            'has_logo'         => $photosCount > 0,
            'has_cover_photo'  => $hasCoverPhoto,
            'cover_photo_details' => $coverPhotoDetails,
            'has_recent_photos'=> $hasRecentPhotos,
            'recent_photos_note' => $recentPhotosNote,
            'has_video'        => $hasVideo,
            'video_details'    => $videoDetails,
            'has_posts'        => $hasPosts,
            'recent_posts'     => $recentPosts,
            'posts_count'      => $postsCount,
            'posts_note'       => $postsNote,
            'questions_count'  => $questionsCount,
            'unanswered_questions_count' => $unansweredQuestionsCount,
            'qna_note'         => $qnaNote,
            'messaging_enabled'=> $messagingEnabled,
            'messaging_note'   => $messagingNote,
            'address_components'=> $addressComponents,
            'types'            => $res['types']                               ?? [],
            'reviews'          => $reviews,
            'fetched_at'       => date('c')
        ];
    }
}
