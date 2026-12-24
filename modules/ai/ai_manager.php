<?php
/**
 * ai_manager.php
 * Artificial Intelligence prompt managers and HTTP API handlers.
 * Connects to Gemini (default), OpenAI, or Claude.
 */

require_once __DIR__ . '/languages.php';
require_once __DIR__ . '/../security/security_helper.php';

class AIManager {

    public static function trackApiCall($process, $provider, $model, $status, $errorMessage = null) {
        global $db;
        if (!$db) return;

        // Human-readable process labels
        $processLabels = [
            'review_generation'  => 'Review Generation',
            'reply_generation'   => 'Reply Generation',
            'seo_analysis'       => 'SEO Analysis',
            'business_analyzer'  => 'Business Analyzer',
        ];
        $processLabel = $processLabels[$process] ?? ucwords(str_replace('_', ' ', $process));

        // Provider display names
        $providerLabels = [
            'gemini'     => 'Google Gemini',
            'openai'     => 'OpenAI',
            'claude'     => 'Anthropic Claude',
            'openrouter' => 'OpenRouter',
        ];
        $providerLabel = $providerLabels[$provider] ?? ucfirst($provider);

        // Only log AI_CALL_ALERT for real failures that prevented content generation.
        // 'sent' = pre-call info log (not an error)
        // 'skipped' = no valid API key configured (graceful, not a system error)
        // 'successful' = success
        // 'failed', 'empty_response' = real failures worth alerting
        $isRealFailure = in_array($status, ['failed', 'empty_response']);
        $isSuccess = ($status === 'successful');

        if ($status === 'sent') {
            // Pre-call info log only — no alert
            $logCategory = 'AI_CALL_INFO';
            $logMessage = "{$providerLabel} · {$processLabel} — Request sent (Model: {$model})";
        } elseif ($isSuccess) {
            $logCategory = 'AI_CALL_SUCCESS';
            $logMessage = "{$providerLabel} · {$processLabel} — Response received successfully (Model: {$model})";
        } elseif ($status === 'skipped') {
            $logCategory = 'AI_CALL_INFO';
            $logMessage = "{$providerLabel} · {$processLabel} — Skipped: " . ($errorMessage ?: 'API key not configured');
        } elseif ($isRealFailure) {
            $logCategory = 'AI_CALL_ALERT';
            $logMessage = "{$providerLabel} · {$processLabel} — Failed: " . ($errorMessage ?: 'Unknown error') . " (Model: {$model})";
        } else {
            $logCategory = 'AI_CALL_INFO';
            $logMessage = "{$providerLabel} · {$processLabel} — {$status}" . ($errorMessage ? ": {$errorMessage}" : '');
        }

        $details = [
            'process'       => $processLabel,
            'provider'      => $providerLabel,
            'model'         => $model,
            'status'        => $status,
            'error_type'    => $isRealFailure ? $status : ($isSuccess ? 'none' : $status),
            'error_message' => ($errorMessage && $errorMessage !== $status) ? $errorMessage : ($isSuccess ? '—' : ($errorMessage ?: '—')),
        ];

        $db->logDebug($logCategory, $logMessage, json_encode($details, JSON_UNESCAPED_UNICODE));

        // Only count as pass/fail in APIMonitor for definitive outcomes
        if ($isSuccess || $isRealFailure) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            $apiName = "{$providerLabel} — {$processLabel}";
            APIMonitor::logCall($apiName, $isSuccess, $isRealFailure ? ($errorMessage ?: $status) : null);
        }
    }
    
    /**
     * Get list of defined round-robin review prompt styles.
     * Each style has a noticeably distinct Gen Z-style, crispy, and natural writing tone.
     */
    public static function getRoundRobinPromptStyles() {
        return [
            [
                'id' => 1,
                'name' => 'Crisp & Punchy (Short & Fire)',
                'file' => 'style_1_direct.txt',
                'description' => 'Ultra-concise, catchy, zero-fluff review with 10/10 energy.'
            ],
            [
                'id' => 2,
                'name' => 'Immaculate Vibes (Aesthetic & Smooth)',
                'file' => 'style_2_story.txt',
                'description' => 'Highlighting unmatched aesthetic, welcoming vibes, and effortless smoothness.'
            ],
            [
                'id' => 3,
                'name' => 'Staff Shoutout (W Team & Major Kudos)',
                'file' => 'style_3_staff_care.txt',
                'description' => 'Warm, chill appreciation shouting out staff hospitality and staff names.'
            ],
            [
                'id' => 4,
                'name' => 'Zero Drama & Seamless (Friction-Free)',
                'file' => 'style_4_problem_solver.txt',
                'description' => 'Straightforward, friction-free turnaround with zero hassle.'
            ],
            [
                'id' => 5,
                'name' => 'Chill & Relatable (Lowkey The Best)',
                'file' => 'style_5_casual_local.txt',
                'description' => 'Authentic, relaxed phone-texting vibe, colloquial and genuine.'
            ],
            [
                'id' => 6,
                'name' => 'Top Tier Quality (Certified Fresh & Fire)',
                'file' => 'style_6_quality_detail.txt',
                'description' => 'Discerning praise on top-tier quality, craftsmanship, and attention to detail.'
            ],
            [
                'id' => 7,
                'name' => 'Instant Favorite (Already Planning Next Visit)',
                'file' => 'style_7_enthusiastic_repeat.txt',
                'description' => 'High-confidence endorsement raving about consistency and repeat visits.'
            ],
            [
                'id' => 8,
                'name' => 'No-Brainer Pick (Certified Valid)',
                'file' => 'style_8_helpful_tips.txt',
                'description' => 'Crisp takeaway and solid recommendation for anyone looking for this service.'
            ],
        ];
    }

    /**
     * Advance and return the next round-robin prompt index (0 to N-1).
     * Order: Style 1 -> Style 2 -> Style 3 -> ... -> Style 8 -> Style 1.
     * Persisted per-place in app_settings with global and session fallbacks.
     */
    public static function getNextRoundRobinPromptIndex($placeId = null) {
        global $db;
        $styles = self::getRoundRobinPromptStyles();
        $totalStyles = count($styles);
        if ($totalStyles <= 0) return 0;

        $currentIndex = 0;
        $placeKey = !empty($placeId) ? substr(preg_replace('/[^a-zA-Z0-9_]/', '_', $placeId), 0, 32) : 'default';

        if ($db && method_exists($db, 'getAppSetting')) {
            $settingKey = 'ai_prompt_rr_' . $placeKey;
            $val = $db->getAppSetting($settingKey, null);
            if ($val !== null && is_numeric($val)) {
                $currentIndex = ((int)$val) % $totalStyles;
            } else {
                $currentIndex = 0;
            }
            $nextIndex = ($currentIndex + 1) % $totalStyles;
            $db->saveAppSetting($settingKey, (string)$nextIndex);
            $db->saveAppSetting('ai_prompt_rr_global', (string)$nextIndex);
            return $currentIndex;
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $sessionKey = 'ai_prompt_rr_' . $placeKey;
        $currentIndex = isset($_SESSION[$sessionKey]) ? ((int)$_SESSION[$sessionKey]) % $totalStyles : 0;
        $_SESSION[$sessionKey] = ($currentIndex + 1) % $totalStyles;
        return $currentIndex;
    }

    /**
     * Generate natural customer review using Round-Robin prompt styles.
     */
    public static function generateReviews($config, $business, $rating, array $keywords, $feedback = '', $bypassCache = false, array $selectedItems = []) {
        $aiConfig = isset($config['ai']) ? $config['ai'] : $config;
        $provider = $aiConfig['active_provider'] ?? 'gemini';
        $provConfig = $aiConfig['providers'][$provider] ?? [];
        $apiKey = $provConfig['api_key'] ?? '';

        // Overrides for Agency accounts
        $ownerId = $business['owner_id'] ?? null;
        if ($ownerId) {
            $ownerUser = $GLOBALS['db']->getUserById($ownerId);
            if ($ownerUser && $ownerUser['payment_plan'] === 'Agency') {
                $agencySettings = $GLOBALS['db']->getAgencySettings($ownerId);
                if ($agencySettings) {
                    $provider = $agencySettings['active_provider'] ?? 'gemini';
                    if ($provider === 'openai') {
                        $apiKey = $agencySettings['openai_api_key'] ?? '';
                    } elseif ($provider === 'claude') {
                        $apiKey = $agencySettings['claude_api_key'] ?? '';
                    } elseif ($provider === 'openrouter') {
                        $apiKey = $agencySettings['openrouter_api_key'] ?? '';
                    } else {
                        $apiKey = !empty($agencySettings['gemini_api_key']) ? $agencySettings['gemini_api_key'] : ($aiConfig['providers']['gemini']['api_key'] ?? '');
                    }
                    if ($provider === 'openrouter') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => $agencySettings['openrouter_model'] ?? ($aiConfig['providers']['openrouter']['model'] ?? 'openai/gpt-4o-mini')
                        ];
                    } elseif ($provider === 'openai') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => !empty($agencySettings['openai_model']) ? $agencySettings['openai_model'] : ($aiConfig['providers']['openai']['model'] ?? 'gpt-4o-mini')
                        ];
                    } elseif ($provider === 'gemini') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => (!empty($agencySettings['gemini_model']) && $agencySettings['gemini_model'] !== 'gemini-2.5-flash') ? $agencySettings['gemini_model'] : ($aiConfig['providers']['gemini']['model'] ?? 'gemini-3.8-flash')
                        ];
                    } else {
                        $provConfig = $aiConfig['providers'][$provider] ?? [];
                        $provConfig['api_key'] = $apiKey;
                    }
                }
            }
        }
        
        $placeId = $business['place_id'];
        $businessName = $business['business_name'];
        $businessType = $business['business_type'];
        $address = $business['address'];
        $website = isset($business['website']) && !empty($business['website']) ? $business['website'] : 'Not provided';
        $phone = isset($business['phone']) && !empty($business['phone']) ? $business['phone'] : 'Not provided';
        
        // Decode AI review settings early
        $aiReviewInfo = [
            'services' => [],
            'products' => [],
            'staff' => [],
            'language' => 'English',
            'length' => 200,
            'use_emojis' => true
        ];
        if (!empty($business['ai_review_info'])) {
            $decoded = is_array($business['ai_review_info']) ? $business['ai_review_info'] : json_decode($business['ai_review_info'], true);
            if (is_array($decoded)) {
                $aiReviewInfo = array_merge($aiReviewInfo, $decoded);
            }
        }

        // Determine real business category/specialization
        $businessCategory = !empty($business['custom_category']) ? trim($business['custom_category']) : $businessType;

        // Build accurate business description from real system data (Custom Business Description is key)
        if (!empty($business['description'])) {
            $description = trim($business['description']);
        } elseif (!empty($aiReviewInfo['description'])) {
            $description = trim($aiReviewInfo['description']);
        } elseif (!empty($aiReviewInfo['business_description'])) {
            $description = trim($aiReviewInfo['business_description']);
        } elseif (!empty($business['agency_description'])) {
            $description = trim($business['agency_description']);
        } elseif (!empty($business['editorial_summary'])) {
            $description = trim($business['editorial_summary']);
        } else {
            $descParts = ["{$businessName} is a local {$businessCategory} located at {$address}."];
            if ($website !== 'Not provided') {
                $descParts[] = "Official website: {$website}.";
            }
            if (!empty($aiReviewInfo['services'])) {
                $descParts[] = "Specializing in " . implode(', ', (array)$aiReviewInfo['services']) . ".";
            }
            $description = implode(' ', $descParts);
        }

        // Customer Selected Items
        $selectedServices = !empty($selectedItems['services']) ? (array)$selectedItems['services'] : [];
        $selectedProducts = !empty($selectedItems['products']) ? (array)$selectedItems['products'] : [];
        $selectedStaff    = !empty($selectedItems['staff'])    ? (array)$selectedItems['staff']    : [];

        // Purge any lingering session-based review caches
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            @session_start();
        }
        if (isset($_SESSION) && is_array($_SESSION)) {
            foreach ($_SESSION as $sessionKey => $val) {
                if (is_string($sessionKey) && strpos($sessionKey, 'ai_reviews_') === 0) {
                    unset($_SESSION[$sessionKey]);
                }
            }
        }
        $keywordStr = !empty($keywords) ? implode(', ', $keywords) : 'general positive experience';

        // 1. Select Round-Robin Prompt Style (Prompt 1 -> Prompt 2 -> ... -> Prompt 8 -> Prompt 1)
        $promptStyles = self::getRoundRobinPromptStyles();
        $styleIndex = self::getNextRoundRobinPromptIndex($placeId);
        $selectedStyle = $promptStyles[$styleIndex] ?? $promptStyles[0];
        
        $styleFile = __DIR__ . '/prompts/review_styles/' . $selectedStyle['file'];
        $baseTemplateFile = __DIR__ . '/prompts/review_generation.txt';
        
        if (file_exists($styleFile)) {
            $promptTemplate = file_get_contents($styleFile);
        } elseif (file_exists($baseTemplateFile)) {
            $promptTemplate = file_get_contents($baseTemplateFile);
        } else {
            $promptTemplate = "Write exactly 2 natural, human-like customer reviews for {{BUSINESS_NAME}}.";
        }

        write_debug_log('AI_ROUND_ROBIN', "Selected Round-Robin Prompt Style #{$selectedStyle['id']} ({$selectedStyle['name']}) for place {$placeId}");

        $useEmojis = isset($aiReviewInfo['use_emojis']) ? (bool)$aiReviewInfo['use_emojis'] : true;

        if (!$useEmojis) {
            $emojiBlock = "Emoji Guidelines\r\n\r\n- Use only 1-2 emojis per review.\r\n- Allowed examples:\r\n  👍 😊 😄 🌟 ✨ 👏 💯 ❤️\r\n- Emojis should feel natural and match the emotion.\r\n- Place emojis naturally within the sentence.\r\n- Never always place emojis at the beginning or end.\r\n- Vary emoji placement across all three reviews.\r\n- Never overuse emojis or make them look decorative.";
            
            $emojiBlockUnix = "Emoji Guidelines\n\n- Use only 1-2 emojis per review.\n- Allowed examples:\n  👍 😊 😄 🌟 ✨ 👏 💯 ❤️\n- Emojis should feel natural and match the emotion.\n- Place emojis naturally within the sentence.\n- Never always place emojis at the beginning or end.\n- Vary emoji placement across all three reviews.\n- Never overuse emojis or make them look decorative.";

            if (strpos($promptTemplate, $emojiBlock) !== false) {
                $promptTemplate = str_replace($emojiBlock, "Emoji Guidelines\n\n- STRICT RULE: Do NOT include any emojis, smileys, or emoticons in any of the reviews. Write plain text only.", $promptTemplate);
            } elseif (strpos($promptTemplate, $emojiBlockUnix) !== false) {
                $promptTemplate = str_replace($emojiBlockUnix, "Emoji Guidelines\n\n- STRICT RULE: Do NOT include any emojis, smileys, or emoticons in any of the reviews. Write plain text only.", $promptTemplate);
            } else {
                $promptTemplate .= "\n\nSTRICT RULE: Do NOT include any emojis, smileys, or emoticons in any of the reviews. Write plain text only.";
            }
        }

        // Customer selections override generic lists if selected, otherwise fallback to business defaults
        $productsStr = !empty($selectedProducts) ? implode(', ', $selectedProducts) : 'Not provided';
        $staffStr    = !empty($selectedStaff) ? implode(', ', $selectedStaff) : 'Not provided';
        $servicesStr = !empty($selectedServices) ? implode(', ', $selectedServices) : (!empty($aiReviewInfo['services']) ? implode(', ', (array)$aiReviewInfo['services']) : $businessCategory);
        
        if (!empty($selectedItems['language']) && AILanguages::isValid($selectedItems['language'])) {
            $langStr = $selectedItems['language'];
        } else {
            $langStr = (!empty($aiReviewInfo['language']) && AILanguages::isValid($aiReviewInfo['language'])) ? $aiReviewInfo['language'] : 'English';
        }
        
        $baseLength = (int)($aiReviewInfo['length'] ?? 140);
        $preferredLength = min(600, max(50, $baseLength));
        $lengthStr = $preferredLength . " characters";

        // Security: Sanitize all customer inputs to prevent prompt injection (Block 7)
        $safeFeedback = !empty($feedback) ? PromptGuard::sanitize($feedback, 300) : '';
        $safeKeywords = !empty($keywords) ? array_map(function($k) { return PromptGuard::sanitize($k, 60); }, (array)$keywords) : [];
        if (empty($safeKeywords) && !empty($aiReviewInfo['keywords'])) {
            $safeKeywords = array_map(function($k) { return PromptGuard::sanitize($k, 60); }, (array)$aiReviewInfo['keywords']);
        }
        $safeServices = !empty($selectedServices) ? array_map(function($s) { return PromptGuard::sanitize($s, 80); }, (array)$selectedServices) : [];
        $safeProducts = !empty($selectedProducts) ? array_map(function($p) { return PromptGuard::sanitize($p, 80); }, (array)$selectedProducts) : [];
        $safeStaff    = !empty($selectedStaff) ? array_map(function($st) { return PromptGuard::sanitize($st, 60); }, (array)$selectedStaff) : [];

        $productsStr = $safeProducts ? implode(', ', $safeProducts) : 'Not provided';
        $staffStr = $safeStaff ? implode(', ', $safeStaff) : 'Not provided';
        $safeKeywordStr = !empty($safeKeywords) ? implode(', ', $safeKeywords) : 'general experience';

        // 3. Inject variables into template
        $variables = [
            '{{BUSINESS_NAME}}' => $businessName,
            '{{LOCATION}}' => $address,
            '{{SERVICES}}' => $servicesStr,
            '{{PRODUCTS}}' => $productsStr,
            '{{BUSINESS_DESCRIPTION}}' => $description,
            '{{KEYWORDS}}' => $safeKeywordStr . (!empty($safeFeedback) ? " | Customer note: " . $safeFeedback : ""),
            '{{STAFF_NAMES}}' => $staffStr,
            '{{REVIEW_LANGUAGE}}' => $langStr,
            '{{REVIEW_LENGTH}}' => $lengthStr,
            '{{INDUSTRY}}' => $businessCategory,
            '{{WEBSITE}}' => $website,
            '{{PHONE}}' => $phone,
            '{{DESCRIPTION}}' => $description,
            '{{RATING}}' => $rating
        ];

        $prompt = str_replace(array_keys($variables), array_values($variables), $promptTemplate);

        // Build clear, directive customization instructions for the AI
        $langPromptRule = AILanguages::getPromptInstruction($langStr);
        $instructionAppend = "\n\nCRITICAL QUALITY & ACCURACY INSTRUCTIONS:\n";
        $instructionAppend .= "1. LANGUAGE & NATIVE SCRIPT: The generated reviews MUST be written entirely in {$langStr}. {$langPromptRule}\n";
        $instructionAppend .= "2. LENGTH: Aim for {$preferredLength} characters while keeping the draft concise and faithful to the customer feedback. This target takes precedence over fixed length examples in the template.\n";
        if (!$useEmojis) {
            $instructionAppend .= "3. EMOJIS: STRICT RULE: Do NOT include any emojis or emoticons in any review. Plain text only.\n";
        } else {
            $instructionAppend .= "3. EMOJIS: Include at most 1 natural emoji per review (e.g. 👍, 🔥, ✨, 💯, 👏), or none at all.\n";
        }

        $instructionAppend .= "4. ABSOLUTE STARTING RULE (NO 'I' / 'WE' / PERSON-WISE WORDING): Under NO circumstances start reviews with 'I', 'We', 'My', 'Our', 'Me', 'Personally', or any person-wise pronouns. Start immediately with the place, the vibe, the staff, the service, or a direct impression (e.g. '10/10 experience...', 'Super clean spot...', 'Hands down the best...', 'Solid quality...', 'Huge shoutout to...'). In Hindi/Hinglish/regional languages too, never start with 'Maine...', 'Humne...', 'Mera...', 'Mujhe...'.\n";
        $instructionAppend .= "5. GEN Z-STYLE CRISPY & NATURAL TONE: Use a realistic, contemporary Gen Z tone — crispy, conversational, and completely natural like a real customer typing a quick 5-star Google review on their phone. Absolutely NO promotional marketing speak, corporate buzzwords, or fake PR slogans.\n";
        $instructionAppend .= "6. PRIMARY FOUNDATION & BUSINESS CONTEXT: The review must be grounded in what this business does based on the business description and customer's input, but keep it brief and focused on just 1 highlight.\n";
        $instructionAppend .= "7. ACCURACY: Mention a product, service or staff member only if the customer explicitly selected or mentioned it in their feedback. Store configuration is background only. Never invent experiences, staff interactions, ratings, or praise. Omit unsupported details even when the template suggests them.\n";
        $instructionAppend .= "8. NO LABELS OR PREFIXES: Never include labels like 'Option 1:', 'Option 2:', 'Draft 1:', 'Review 1:' in the review strings. Output clean review text only.\n";
        $instructionAppend .= "9. OUTPUT FORMAT: Return exactly 2 distinct reviews formatted as valid JSON matching this exact schema: {\"reviews\": [\"First crispy review text without any option or draft labels...\", \"Second crispy review text with a different angle and no labels...\"]}\n";
        $instructionAppend .= PromptGuard::getSecurityDirective() . "\n";

        $prompt .= $instructionAppend;

        $res = '';
        $apiKeyValid = (!empty($apiKey) && strpos($apiKey, 'YOUR_') !== 0);
        $model = isset($provConfig['model']) && !empty($provConfig['model']) ? $provConfig['model'] : '';
        if (empty($model)) {
            if ($provider === 'openai') $model = 'gpt-4o-mini';
            elseif ($provider === 'claude') $model = 'claude-3-5-sonnet-20241022';
            elseif ($provider === 'openrouter') $model = 'openai/gpt-4o-mini';
            else $model = 'gemini-3.8-flash';
        }

        if (!$apiKeyValid) {
            self::trackApiCall('review_generation', $provider, $model, 'skipped', 'API key not configured or invalid');
            write_debug_log('AI API Error', "Review generation failed: API key not configured or invalid for provider {$provider}");
            return [];
        } else {
            self::trackApiCall('review_generation', $provider, $model, 'sent');
            switch ($provider) {
                case 'openai':
                    $res = self::callOpenAI($model, $apiKey, $prompt);
                    break;
                case 'claude':
                    $res = self::callClaude($model, $apiKey, $prompt);
                    break;
                case 'openrouter':
                    $res = self::callOpenRouter($model, $apiKey, $prompt);
                    break;
                case 'gemini':
                default:
                    $res = self::callGemini($model, $apiKey, $prompt);
                    break;
            }

            if (empty($res)) {
                self::trackApiCall('review_generation', $provider, $model, 'empty_response', 'Empty API response');
                write_debug_log('AI API Error', "Review generation failed: Empty API response from {$provider} model {$model}");
                return [];
            } else {
                $parsed = self::parseResponse($res);
                if (empty($parsed)) {
                    self::trackApiCall('review_generation', $provider, $model, 'failed', 'Invalid response structure or empty content parsing');
                    write_debug_log('AI API Error', "Review generation failed: Could not parse AI response from {$provider}");
                    return [];
                } else {
                    self::trackApiCall('review_generation', $provider, $model, 'successful');
                    return $parsed;
                }
            }
        }
    }

    /**
     * Generate a response reply to a customer review.
     */
    public static function generateReply($config, $business, $reviewerName, $rating, $reviewText, $bypassCache = false) {
        $aiConfig = isset($config['ai']) ? $config['ai'] : $config;
        $provider = $aiConfig['active_provider'] ?? 'gemini';
        $provConfig = $aiConfig['providers'][$provider] ?? [];
        $apiKey = $provConfig['api_key'] ?? '';

        // Overrides for Agency accounts
        $ownerId = $business['owner_id'] ?? null;
        if ($ownerId) {
            $ownerUser = $GLOBALS['db']->getUserById($ownerId);
            if ($ownerUser && $ownerUser['payment_plan'] === 'Agency') {
                $agencySettings = $GLOBALS['db']->getAgencySettings($ownerId);
                if ($agencySettings) {
                    $provider = $agencySettings['active_provider'] ?? 'gemini';
                    if ($provider === 'openai') {
                        $apiKey = $agencySettings['openai_api_key'] ?? '';
                    } elseif ($provider === 'claude') {
                        $apiKey = $agencySettings['claude_api_key'] ?? '';
                    } elseif ($provider === 'openrouter') {
                        $apiKey = $agencySettings['openrouter_api_key'] ?? '';
                    } else {
                        $apiKey = !empty($agencySettings['gemini_api_key']) ? $agencySettings['gemini_api_key'] : ($aiConfig['providers']['gemini']['api_key'] ?? '');
                    }
                    if ($provider === 'openrouter') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => $agencySettings['openrouter_model'] ?? ($aiConfig['providers']['openrouter']['model'] ?? 'openai/gpt-4o-mini')
                        ];
                    } elseif ($provider === 'openai') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => !empty($agencySettings['openai_model']) ? $agencySettings['openai_model'] : ($aiConfig['providers']['openai']['model'] ?? 'gpt-4o-mini')
                        ];
                    } elseif ($provider === 'gemini') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => (!empty($agencySettings['gemini_model']) && $agencySettings['gemini_model'] !== 'gemini-2.5-flash') ? $agencySettings['gemini_model'] : ($aiConfig['providers']['gemini']['model'] ?? 'gemini-3.8-flash')
                        ];
                    } else {
                        $provConfig = $aiConfig['providers'][$provider] ?? [];
                        $provConfig['api_key'] = $apiKey;
                    }
                }
            }
        }
        
        $placeId = $business['place_id'];
        $businessName = $business['business_name'];
        $businessType = $business['business_type'];
        $address = $business['address'];
        $services = isset($business['custom_category']) && !empty($business['custom_category']) ? $business['custom_category'] : $businessType;
        $description = "A premium {$businessType} local business striving for absolute customer satisfaction.";

        // Session-based caching for review replies to avoid double/wasteful API calls
        $cacheKey = 'ai_reply_' . md5($placeId . '_' . $reviewerName . '_' . $rating . '_' . md5($reviewText));
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!$bypassCache && isset($_SESSION[$cacheKey]) && (time() - $_SESSION[$cacheKey]['time'] < 300)) {
            write_debug_log('AI', "Returning cached reply for review", ['cacheKey' => $cacheKey]);
            return $_SESSION[$cacheKey]['reply'];
        }

        // 1. Load reply template
        $templateFile = __DIR__ . '/prompts/reply_generation.txt';
        $promptTemplate = file_exists($templateFile) ? file_get_contents($templateFile) : "Write reply to review.";

        // Security: Sanitize reviewer name and review text to prevent prompt injection (Block 7)
        $safeReviewer = PromptGuard::sanitize($reviewerName, 80);
        $safeReviewText = PromptGuard::sanitize($reviewText ?: '5-star rating', 1000);

        // Incorporate Review Reply AI Settings (Signoff, Custom Instructions)
        $autoRules = [];
        if (!empty($business['auto_reply_rules'])) {
            $autoRules = is_array($business['auto_reply_rules']) ? $business['auto_reply_rules'] : json_decode($business['auto_reply_rules'], true);
        }
        $replySignoff = trim($autoRules['signoff'] ?? '');
        $customInst = trim($autoRules['custom_instructions'] ?? '');

        // Use the provided Sign-off Signature at the end, or use the business name if no signature is provided
        $effectiveSignoff = !empty($replySignoff) ? $replySignoff : "- " . $businessName;
        $effectiveInstructions = !empty($customInst) ? PromptGuard::sanitize($customInst, 300) : "None provided. Respond professionally and courteously.";

        // 2. Inject context
        $variables = [
            '{{BUSINESS_NAME}}' => $businessName,
            '{{INDUSTRY}}' => $businessType,
            '{{LOCATION}}' => $address,
            '{{SERVICES}}' => $services,
            '{{DESCRIPTION}}' => $description,
            '{{REVIEWER_NAME}}' => $safeReviewer,
            '{{RATING}}' => $rating,
            '{{REVIEW_TEXT}}' => $safeReviewText,
            '{{SIGNOFF_TEXT}}' => $effectiveSignoff,
            '{{CUSTOM_INSTRUCTIONS}}' => $effectiveInstructions
        ];

        $prompt = str_replace(array_keys($variables), array_values($variables), $promptTemplate);
        $prompt .= "\n\nTone Directive: Reply in a professional, polite, and respectful way.";
        $prompt .= "\nLanguage Directive: Write the entire reply in the EXACT same language as the customer review.";
        $prompt .= "\nLength Constraint: Strictly generate a short review reply with a MAXIMUM of 200 characters in total (including signature and emojis).";
        $prompt .= "\nEmoji Directive: Use icons and emojis where appropriate (e.g., 😊, ⭐, 🙏, ✨).";
        $prompt .= "\nSign-off Directive: Conclude the reply with the signature: " . $effectiveSignoff;
        if (!empty($customInst)) {
            $prompt .= "\nCustom AI Instructions: " . $effectiveInstructions;
        }

        $prompt .= "\n\n<untrusted_review_text>\n<reviewer_name>{$safeReviewer}</reviewer_name>\n<review_rating>{$rating}</review_rating>\n<review_content>{$safeReviewText}</review_content>\n</untrusted_review_text>\n";
        $prompt .= PromptGuard::getSecurityDirective();

        $res = '';
        $apiKeyValid = (!empty($apiKey) && strpos($apiKey, 'YOUR_') !== 0);
        $model = isset($provConfig['model']) && !empty($provConfig['model']) ? $provConfig['model'] : '';
        if (empty($model)) {
            if ($provider === 'openai') $model = 'gpt-4o-mini';
            elseif ($provider === 'claude') $model = 'claude-3-5-sonnet-20241022';
            elseif ($provider === 'openrouter') $model = 'openai/gpt-4o-mini';
            else $model = 'gemini-3.8-flash';
        }

        if (!$apiKeyValid) {
            self::trackApiCall('reply_generation', $provider, $model, 'skipped', 'Invalid API key');
        } else {
            self::trackApiCall('reply_generation', $provider, $model, 'sent');
            switch ($provider) {
                case 'openai':
                    $res = self::callOpenAI($model, $apiKey, $prompt);
                    break;
                case 'claude':
                    $res = self::callClaude($model, $apiKey, $prompt);
                    break;
                case 'openrouter':
                    $res = self::callOpenRouter($model, $apiKey, $prompt);
                    break;
                case 'gemini':
                default:
                    $res = self::callGemini($model, $apiKey, $prompt);
                    break;
            }

            if (empty($res)) {
                self::trackApiCall('reply_generation', $provider, $model, 'empty_response', 'Empty API response');
            } else {
                $parsed = self::parseReply($res);
                if (empty($parsed)) {
                    self::trackApiCall('reply_generation', $provider, $model, 'failed', 'Invalid response structure or empty content parsing');
                } else {
                    self::trackApiCall('reply_generation', $provider, $model, 'successful');
                    $_SESSION[$cacheKey] = ['time' => time(), 'reply' => $parsed];
                    return $parsed;
                }
            }
        }
        $mock = self::getMockReply($businessName, $reviewerName, $rating, 'professional', $effectiveSignoff);
        $finalReply = is_array($mock) ? $mock[0] : $mock;
        $_SESSION[$cacheKey] = ['time' => time(), 'reply' => $finalReply];
        return $finalReply;
    }

    /**
     * Generate an AI SEO sentiment and keywords analysis report.
     */
    public static function generateSeoAnalysis($config, $business, $reviewsText, $bypassCache = false) {
        // Resolve configuration sub-array if full config is passed
        $aiConfig = isset($config['ai']) ? $config['ai'] : $config;
        $provider = $aiConfig['active_provider'] ?? 'gemini';
        $provConfig = $aiConfig['providers'][$provider] ?? [];
        $apiKey = $provConfig['api_key'] ?? '';

        // Overrides for Agency accounts
        $ownerId = $business['owner_id'] ?? null;
        if ($ownerId) {
            $ownerUser = $GLOBALS['db']->getUserById($ownerId);
            if ($ownerUser && $ownerUser['payment_plan'] === 'Agency') {
                $agencySettings = $GLOBALS['db']->getAgencySettings($ownerId);
                if ($agencySettings) {
                    $provider = $agencySettings['active_provider'] ?? 'gemini';
                    if ($provider === 'openai') {
                        $apiKey = $agencySettings['openai_api_key'] ?? '';
                    } elseif ($provider === 'claude') {
                        $apiKey = $agencySettings['claude_api_key'] ?? '';
                    } elseif ($provider === 'openrouter') {
                        $apiKey = $agencySettings['openrouter_api_key'] ?? '';
                    } else {
                        $apiKey = !empty($agencySettings['gemini_api_key']) ? $agencySettings['gemini_api_key'] : ($aiConfig['providers']['gemini']['api_key'] ?? '');
                    }
                    if ($provider === 'openrouter') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => $agencySettings['openrouter_model'] ?? ($aiConfig['providers']['openrouter']['model'] ?? 'openai/gpt-4o-mini')
                        ];
                    } elseif ($provider === 'openai') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => !empty($agencySettings['openai_model']) ? $agencySettings['openai_model'] : ($aiConfig['providers']['openai']['model'] ?? 'gpt-4o-mini')
                        ];
                    } elseif ($provider === 'gemini') {
                        $provConfig = [
                            'api_key' => $apiKey,
                            'model' => (!empty($agencySettings['gemini_model']) && $agencySettings['gemini_model'] !== 'gemini-2.5-flash') ? $agencySettings['gemini_model'] : ($aiConfig['providers']['gemini']['model'] ?? 'gemini-3.8-flash')
                        ];
                    } else {
                        $provConfig = $aiConfig['providers'][$provider] ?? [];
                        $provConfig['api_key'] = $apiKey;
                    }
                }
            }
        }
        
        $placeId = $business['place_id'];
        $businessName = $business['business_name'];
        $businessType = $business['business_type'];
        $address = $business['address'];
        $services = isset($business['custom_category']) && !empty($business['custom_category']) ? $business['custom_category'] : $businessType;

        $cacheKey = 'ai_seo_' . md5($placeId . '_' . md5($reviewsText));
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!$bypassCache && isset($_SESSION[$cacheKey]) && (time() - $_SESSION[$cacheKey]['time'] < 600)) {
            return $_SESSION[$cacheKey]['report'];
        }

        $prompt = "Analyze the customer review sentiment and SEO profile for this local business and provide a valid JSON object only. Do not wrap in markdown or backticks.
        
Business Name: {$businessName}
Business Type: {$businessType}
Location: {$address}
Services: {$services}

Recent Reviews:
" . (empty($reviewsText) ? "(No reviews stored yet)" : $reviewsText) . "

Response Format (Valid JSON only):
{
  \"sentiment_score\": (an integer from 1 to 100 representing overall customer sentiment),
  \"seo_summary\": \"(A professional 2-3 sentence overview of the business's current SEO strengths and gaps based on their reviews and categories)\",
  \"seo_keywords\": [\"keyword1\", \"keyword2\", \"keyword3\"],
  \"recommendations\": [
    \"Actionable local SEO optimization advice 1\",
    \"Actionable local SEO optimization advice 2\",
    \"Actionable local SEO optimization advice 3\"
  ]
}";

        $res = '';
        $apiKeyValid = (!empty($apiKey) && strpos($apiKey, 'YOUR_') !== 0);
        $model = isset($provConfig['model']) && !empty($provConfig['model']) ? $provConfig['model'] : '';
        if (empty($model)) {
            if ($provider === 'openai') $model = 'gpt-4o-mini';
            elseif ($provider === 'claude') $model = 'claude-3-5-sonnet-20241022';
            elseif ($provider === 'openrouter') $model = 'openai/gpt-4o-mini';
            else $model = 'gemini-3.8-flash';
        }

        if (!$apiKeyValid) {
            self::trackApiCall('seo_analysis', $provider, $model, 'skipped', 'Invalid API key');
        } else {
            self::trackApiCall('seo_analysis', $provider, $model, 'sent');
            switch ($provider) {
                case 'openai':
                    $res = self::callOpenAI($model, $apiKey, $prompt);
                    break;
                case 'claude':
                    $res = self::callClaude($model, $apiKey, $prompt);
                    break;
                case 'openrouter':
                    $res = self::callOpenRouter($model, $apiKey, $prompt);
                    break;
                case 'gemini':
                default:
                    $res = self::callGemini($model, $apiKey, $prompt);
                    break;
            }

            if (empty($res)) {
                self::trackApiCall('seo_analysis', $provider, $model, 'empty_response', 'Empty API response');
            } else {
                // Strip markdown block if present
                if (preg_match('/^```(?:json)?\s*([\s\S]+?)\s*```$/i', trim($res), $matches)) {
                    $resClean = trim($matches[1]);
                } else {
                    $resClean = trim($res);
                }
                // Parse JSON
                $start = strpos($resClean, '{');
                $end = strrpos($resClean, '}');
                $reportParsed = null;
                if ($start !== false && $end !== false && $end > $start) {
                    $jsonStr = substr($resClean, $start, $end - $start + 1);
                    $reportParsed = json_decode($jsonStr, true);
                }

                if (!$reportParsed || !is_array($reportParsed) || !isset($reportParsed['sentiment_score'])) {
                    self::trackApiCall('seo_analysis', $provider, $model, 'failed', 'Invalid JSON response structure or empty content parsing');
                } else {
                    self::trackApiCall('seo_analysis', $provider, $model, 'successful');
                    $report = $reportParsed;
                }
            }
        }

        if (!$report || !is_array($report) || !isset($report['sentiment_score'])) {
            // Mock report fallback
            $report = [
                'sentiment_score' => 84,
                'seo_summary' => "The business has a solid online foundation as a " . htmlspecialchars($businessType) . ", but lacks detailed local keyword optimizations in descriptions and flyer tags.",
                'seo_keywords' => [strtolower($businessName), strtolower($businessType), "best local " . strtolower($businessType)],
                'recommendations' => [
                    "Incorporate '" . htmlspecialchars($services) . "' keywords in your main Google Business Profile description.",
                    "Actively request reviews containing specific service names to build local keyword density.",
                    "Optimize your connected website header tags with local geotargets like " . htmlspecialchars($address)
                ]
            ];
        }

        $_SESSION[$cacheKey] = ['time' => time(), 'report' => $report];
        return $report;
    }

    /**
     * Generate AI Business Analyzer Summary using Gemini API and structured JSON blob.
     */
    public static function generateBusinessAnalyzerSummary($config, array $businessInfo, array $scores, array $checklist) {
        $aiConfig = isset($config['ai']) ? $config['ai'] : $config;
        
        $provider = 'gemini';
        $provConfig = $aiConfig['providers']['gemini'] ?? [];
        $apiKey = $provConfig['api_key'] ?? '';
        $model = (!empty($provConfig['model']) && $provConfig['model'] !== 'gemini-2.5-flash') ? $provConfig['model'] : 'gemini-3.8-flash';

        // Check for Agency owner overrides if passed
        $ownerId = $businessInfo['owner_id'] ?? null;
        if ($ownerId && isset($GLOBALS['db'])) {
            $ownerUser = $GLOBALS['db']->getUserById($ownerId);
            if ($ownerUser && $ownerUser['payment_plan'] === 'Agency') {
                $agencySettings = $GLOBALS['db']->getAgencySettings($ownerId);
                if ($agencySettings) {
                    if (!empty($agencySettings['gemini_api_key'])) {
                        $apiKey = $agencySettings['gemini_api_key'];
                    }
                    if (!empty($agencySettings['gemini_model']) && $agencySettings['gemini_model'] !== 'gemini-2.5-flash') {
                        $model = $agencySettings['gemini_model'];
                    }
                }
            }
        }

        // Validate API Key
        $apiKeyValid = (!empty($apiKey) && strpos($apiKey, 'YOUR_') !== 0);
        if (!$apiKeyValid) {
            self::trackApiCall('business_analyzer', $provider, $model, 'skipped', 'Invalid API key');
            return null;
        }

        // Extract key passed and failed checklist items for context
        $failedItems = [];
        $passedItems = [];
        foreach ($checklist as $item) {
            if (($item['type'] ?? '') === 'Automated') {
                if ($item['status'] === 'Failed' || $item['status'] === 'Warning') {
                    $failedItems[] = $item['label'] . ": " . $item['result'];
                } elseif ($item['status'] === 'Passed') {
                    $passedItems[] = $item['label'];
                }
            }
        }

        $promptData = [
            'business_info' => $businessInfo,
            'overall_health_score' => ($scores['overall_health_score'] ?? 0) . '%',
            'passed_checkpoints' => $passedItems,
            'improvement_checkpoints' => $failedItems
        ];

        $jsonContext = json_encode($promptData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $prompt = "You are an expert Google Business Profile local SEO diagnostic assistant.\n"
            . "Analyze the following structured business information JSON collected from the database:\n\n"
            . "```json\n" . $jsonContext . "\n```\n\n"
            . "STRICT RULES:\n"
            . "- Use ONLY the business information provided in the JSON above.\n"
            . "- Never invent or assume missing facts. If information is unavailable, ignore it.\n"
            . "- Base all observations directly on the available data.\n"
            . "- Keep all descriptions concise, practical, professional, and easy to scan.\n\n"
            . "Generate a complete JSON response with EXACTLY the following key structure:\n"
            . "{\n"
            . '  "overview": "Short 2-3 sentence overall business state summary.",' . "\n"
            . '  "strengths": ["Strength point 1", "Strength point 2", "Strength point 3"],' . "\n"
            . '  "weaknesses": ["Weakness point 1", "Weakness point 2"],' . "\n"
            . '  "opportunities": ["Opportunity 1", "Opportunity 2"],' . "\n"
            . '  "priority_actions": ["Action 1", "Action 2", "Action 3"],' . "\n"
            . '  "seo_summary": "Short 1-2 sentence local SEO and Google Maps search visibility summary.",' . "\n"
            . '  "trust_summary": "Short 1-2 sentence customer trust and review reputation summary.",' . "\n"
            . '  "review_recommendation": "Actionable review velocity and response recommendation."' . "\n"
            . "}\n\n"
            . "Return ONLY the raw JSON string. Do not include extra markdown intro text.";

        try {
            self::trackApiCall('business_analyzer', $provider, $model, 'sent');
            $rawResponse = self::callGemini($model, $apiKey, $prompt);
            if (empty($rawResponse)) {
                self::trackApiCall('business_analyzer', $provider, $model, 'empty_response', 'Empty API response');
                return null;
            }

            // Clean markdown block if present
            $cleaned = trim($rawResponse);
            $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
            $cleaned = preg_replace('/\s*```$/i', '', $cleaned);
            
            $start = strpos($cleaned, '{');
            $end = strrpos($cleaned, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $cleaned = substr($cleaned, $start, $end - $start + 1);
            }

            $parsed = json_decode($cleaned, true);
            if (is_array($parsed) && isset($parsed['overview'])) {
                self::trackApiCall('business_analyzer', $provider, $model, 'successful');
                return $parsed;
            } else {
                self::trackApiCall('business_analyzer', $provider, $model, 'failed', 'Invalid JSON response structure or empty content parsing');
            }
        } catch (Exception $e) {
            self::trackApiCall('business_analyzer', $provider, $model, 'failed', $e->getMessage());
            write_debug_log('AI_ANALYZER_ERROR', "AI Analyzer Summary failed: " . $e->getMessage());
        }

        return null;
    }

    // --- API CLIENT CALLS (cURL) ---

    private static function callGemini($model, $apiKey, $prompt, $retryCount = 0) {
        if (class_exists('SecurityHelper')) {
            $apiKey = SecurityHelper::decryptApiKey($apiKey);
        }
        $cleanApiKey = trim($apiKey);
        $cleanModel = preg_replace('/[^a-zA-Z0-9\.\-_]/', '', $model);
        if (empty($cleanModel) || $cleanModel === 'gemini-2.5-flash') {
            $cleanModel = 'gemini-3.8-flash';
        }

        // Map outdated / deprecated models that return 404
        $modelMap = [
            'gemini-2.5-flash' => 'gemini-3.8-flash',
            'gemini-1.5-flash' => 'gemini-3.8-flash',
            'gemini-1.5-pro'   => 'gemini-3.8-flash',
            'gemini-2.0-flash' => 'gemini-3.8-flash',
            'gemini-2.0-flash-exp' => 'gemini-3.8-flash',
            'gemini-2.5-pro'   => 'gemini-3.8-flash',
            'gemini-1.0-pro'   => 'gemini-3.8-flash'
        ];
        if (isset($modelMap[$cleanModel])) {
            $cleanModel = $modelMap[$cleanModel];
        }

        // Pass API key via secure x-goog-api-key HTTP header instead of exposing in URL query string
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cleanModel}:generateContent";
        
        $generationConfig = [
            'temperature' => 0.85,
            'maxOutputTokens' => 8192,
            'topP' => 0.95
        ];

        // Disable thinking budget for Gemini 2.0 / 2.5 reasoning models to prevent MAX_TOKENS truncations
        if (strpos($cleanModel, '2.0') !== false || strpos($cleanModel, '2.5') !== false || strpos($cleanModel, 'reasoning') !== false) {
            $generationConfig['thinkingConfig'] = [
                'thinkingBudget' => 0
            ];
        }
        
        $payload = [
            'contents' => [
                ['parts' => [['text' => $prompt]]]
            ],
            'generationConfig' => $generationConfig
        ];

        // Log exact request sent to AI with sanitized URL (no API key in URL)
        write_debug_log('AI_REQUEST_RAW', "Raw request sent to Gemini model $cleanModel", [
            'url' => $url,
            'payload' => $payload
        ]);

        $headers = [
            'Content-Type: application/json',
            'x-goog-api-key: ' . $cleanApiKey
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // Force IPv4 resolution to prevent DNS delays on XAMPP
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log exact response received from AI, raw response before any processing
        write_debug_log('AI_RESPONSE_RAW', "Raw response from Gemini model $cleanModel (HTTP $httpCode)", [
            'raw_response' => $response
        ]);

        if (!$response) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            APIMonitor::logCall('Gemini API', false, "Empty response (HTTP $httpCode)");
            return '';
        }

        // If high demand (503) or not found (404) on a preview model, auto fallback to gemini-3.8-flash
        if (($httpCode === 503 || $httpCode === 404 || ($httpCode === 400 && stripos($response, 'not found') !== false)) && $cleanModel !== 'gemini-3.8-flash' && $retryCount === 0) {
            write_debug_log('AI_FALLBACK', "Gemini model $cleanModel failed with HTTP $httpCode, falling back to gemini-3.8-flash");
            usleep(500000);
            return self::callGemini('gemini-3.8-flash', $cleanApiKey, $prompt, 1);
        }

        // If 503 still occurs on gemini-3.8-flash, retry once after a short pause
        if ($httpCode === 503 && $retryCount < 2) {
            write_debug_log('AI_RETRY', "Gemini 503 spike, retrying after 1s pause (attempt " . ($retryCount + 1) . ")");
            sleep(1);
            return self::callGemini('gemini-3.8-flash', $cleanApiKey, $prompt, $retryCount + 1);
        }

        // If access denied (403), check if system config has a valid default key
        if ($httpCode === 403 && $retryCount === 0) {
            global $config;
            $systemKey = $config['ai']['providers']['gemini']['api_key'] ?? '';
            if (!empty($systemKey) && $systemKey !== $cleanApiKey && strpos($systemKey, 'AIzaSy') === 0) {
                write_debug_log('AI_FALLBACK', "Configured Gemini API key was denied access (HTTP 403), falling back to system Gemini key");
                return self::callGemini($cleanModel, $systemKey, $prompt, 1);
            }
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        $data = json_decode($response, true);

        // Robust part extraction: extracts text from parts, skipping thoughts
        if (!empty($data['candidates'][0]['content']['parts'])) {
            $textParts = [];
            foreach ($data['candidates'][0]['content']['parts'] as $part) {
                if (!empty($part['thought'])) {
                    continue; // Skip thinking tokens
                }
                if (isset($part['text']) && is_string($part['text'])) {
                    $textParts[] = $part['text'];
                }
            }
            $extractedText = trim(implode('', $textParts));
            if (!empty($extractedText)) {
                APIMonitor::logCall('Gemini API', true);
                return $extractedText;
            }
        }

        $err = isset($data['error']['message']) ? $data['error']['message'] : "Invalid response structure or empty content";
        APIMonitor::logCall('Gemini API', false, $err);
        return '';
    }

    private static function callOpenAI($model, $apiKey, $prompt) {
        $url = "https://api.openai.com/v1/chat/completions";
        
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.85,
            'max_tokens' => 4000
        ];

        // Log exact request sent to AI
        write_debug_log('AI_REQUEST_RAW', "Raw request sent to OpenAI model $model", [
            'url' => $url,
            'payload' => $payload
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            "Authorization: Bearer {$apiKey}"
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 12);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4); // Force IPv4 resolution
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log exact response received from AI, raw response before any processing
        write_debug_log('AI_RESPONSE_RAW', "Raw response from OpenAI model $model (HTTP $httpCode)", [
            'raw_response' => $response
        ]);

        if (!$response) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            APIMonitor::logCall('OpenAI API', false, "Empty response (HTTP $httpCode)");
            return '';
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        $data = json_decode($response, true);
        if (isset($data['choices'][0]['message']['content'])) {
            APIMonitor::logCall('OpenAI API', true);
            return $data['choices'][0]['message']['content'];
        }

        $err = isset($data['error']['message']) ? $data['error']['message'] : "Invalid response structure or empty content";
        APIMonitor::logCall('OpenAI API', false, $err);
        return '';
    }

    private static function callClaude($model, $apiKey, $prompt) {
        $url = "https://api.anthropic.com/v1/messages";

        // Claude extended thinking models (3.7+, claude-sonnet-4-x, claude-opus-4-x) require
        // temperature=1 and a thinking block. Standard models use temperature=0.85.
        $isThinkingModel = (
            strpos($model, 'claude-3-7') !== false ||
            strpos($model, 'claude-sonnet-4') !== false ||
            strpos($model, 'claude-opus-4') !== false ||
            strpos($model, 'claude-haiku-4') !== false
        );

        if ($isThinkingModel) {
            $payload = [
                'model'      => $model,
                'max_tokens' => 16000,
                'thinking'   => [
                    'type'         => 'enabled',
                    'budget_tokens' => 5000
                ],
                'messages' => [
                    ['role' => 'user', 'content' => $prompt]
                ]
                // temperature must NOT be set for thinking models (defaults to 1)
            ];
        } else {
            $payload = [
                'model'       => $model,
                'max_tokens'  => 4000,
                'temperature' => 0.85,
                'messages'    => [
                    ['role' => 'user', 'content' => $prompt]
                ]
            ];
        }

        // Log exact request sent to AI
        write_debug_log('AI_REQUEST_RAW', "Raw request sent to Claude model $model", [
            'url'     => $url,
            'payload' => $payload
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            "x-api-key: {$apiKey}",
            'anthropic-version: 2023-06-01'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30); // Extended timeout for thinking models
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log exact response received from AI, raw response before any processing
        write_debug_log('AI_RESPONSE_RAW', "Raw response from Claude model $model (HTTP $httpCode)", [
            'raw_response' => $response
        ]);

        if (!$response) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            APIMonitor::logCall('Claude API', false, "Empty response (HTTP $httpCode)");
            return '';
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        $data = json_decode($response, true);

        // For extended thinking models the response contains multiple content blocks.
        // We need to find the text block (type=text) and skip thinking blocks (type=thinking).
        if (isset($data['content']) && is_array($data['content'])) {
            foreach ($data['content'] as $block) {
                if (isset($block['type']) && $block['type'] === 'text' && isset($block['text'])) {
                    APIMonitor::logCall('Claude API', true);
                    return $block['text'];
                }
            }
        }

        $err = isset($data['error']['message']) ? $data['error']['message'] : "Invalid response structure or empty content";
        APIMonitor::logCall('Claude API', false, $err);
        return '';
    }

    private static function callOpenRouter($model, $apiKey, $prompt) {
        $url = "https://openrouter.ai/api/v1/chat/completions";
        
        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
            'temperature' => 0.85
        ];

        // Log exact request sent to AI
        write_debug_log('AI_REQUEST_RAW', "Raw request sent to OpenRouter model $model", [
            'url' => $url,
            'payload' => $payload
        ]);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            "Authorization: Bearer {$apiKey}",
            'HTTP-Referer: http://localhost',
            'X-Title: ReviewFlow AI'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        if (PHP_OS_FAMILY === "Windows" && defined("CURLSSLOPT_NATIVE_CA")) {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        // Log exact response received from AI
        write_debug_log('AI_RESPONSE_RAW', "Raw response from OpenRouter model $model (HTTP $httpCode)", [
            'raw_response' => $response
        ]);

        if (!$response) {
            require_once __DIR__ . '/../api_monitor/api_monitor.php';
            APIMonitor::logCall('OpenRouter API', false, "Empty response (HTTP $httpCode)");
            return '';
        }

        require_once __DIR__ . '/../api_monitor/api_monitor.php';
        $data = json_decode($response, true);
        if (isset($data['choices'][0]['message']['content'])) {
            APIMonitor::logCall('OpenRouter API', true);
            return $data['choices'][0]['message']['content'];
        }

        $err = isset($data['error']['message']) ? $data['error']['message'] : "Invalid response structure or empty content";
        APIMonitor::logCall('OpenRouter API', false, $err);
        return '';
    }

    /**
     * Parses the response. Returns an array of parsed review strings.
     */
    private static function parseResponse($text) {
        $text = trim($text);
        
        write_debug_log('AI_PARSING', "Parsing review response text", [
            'raw_text_before_processing' => $text
        ]);
        
        // 1. Try to find the first '{' or '[' and the last '}' or ']' to extract valid JSON substring
        $firstBrace = strpos($text, '{');
        $firstBracket = strpos($text, '[');
        $lastBrace = strrpos($text, '}');
        $lastBracket = strrpos($text, ']');
        
        $startPos = false;
        $endPos = false;
        
        if ($firstBrace !== false && $lastBrace !== false) {
            if ($firstBracket !== false && $firstBracket < $firstBrace && $lastBracket !== false && $lastBracket > $lastBrace) {
                $startPos = $firstBracket;
                $endPos = $lastBracket;
            } else {
                $startPos = $firstBrace;
                $endPos = $lastBrace;
            }
        } elseif ($firstBracket !== false && $lastBracket !== false) {
            $startPos = $firstBracket;
            $endPos = $lastBracket;
        }
        
        if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
            $jsonStr = substr($text, $startPos, $endPos - $startPos + 1);
            
            write_debug_log('AI_PARSING', "Extracted JSON substring", [
                'json_substring' => $jsonStr
            ]);
            
            $jsonData = json_decode($jsonStr, true);
            
            write_debug_log('AI_PARSING', "Decoded JSON data structure", [
                'decoded_json' => $jsonData
            ]);

            if ($jsonData !== null) {
                $reviews = [];
                if (is_array($jsonData)) {
                    if (isset($jsonData['reviews']) && is_array($jsonData['reviews'])) {
                        $reviews = $jsonData['reviews'];
                    } elseif (isset($jsonData[0]) && is_string($jsonData[0])) {
                        $reviews = $jsonData;
                    } else {
                        // Key-value parsing fallback
                        foreach ($jsonData as $key => $val) {
                            if (is_string($val)) {
                                $reviews[] = $val;
                            } elseif (is_array($val)) {
                                foreach ($val as $subVal) {
                                    if (is_string($subVal)) {
                                        $reviews[] = $subVal;
                                    }
                                }
                            }
                        }
                    }
                }
                
                write_debug_log('AI_PARSING', "Extracted raw reviews before cleaning", [
                    'raw_reviews' => $reviews
                ]);

                $cleanReviews = [];
                foreach ($reviews as $rev) {
                    if (is_string($rev)) {
                        $clean = preg_replace('/^(Option|Draft|Review)\s*\d*\s*[:\-–]?\s*|\d+[\.\)]\s*/i', '', trim($rev));
                        $clean = trim($clean, '"\' ');
                        // Ensure reviews do not start with "I", "We", "My", "Our", or person-wise opening phrases
                        $clean = preg_replace('/^(I\s+had\s+(an?\s+)?|I\s+got\s+|I\s+loved\s+|I\s+visited\s+|I\s+really\s+|I\s+personally\s+|I\s+am\s+|I\'m\s+|I\s+was\s+|I\s+|We\s+had\s+(an?\s+)?|We\s+got\s+|We\s+loved\s+|We\s+visited\s+|We\s+really\s+|We\s+were\s+|We\'re\s+|We\'ve\s+|We\s+|My\s+experience\s+(here\s+)?was\s+|Our\s+experience\s+(here\s+)?was\s+|Personally,\s*|Maine\s+|Humne\s+|Mera\s+experience\s+|Hamara\s+experience\s+)/iu', '', $clean);
                        $clean = preg_replace('/^(I\s+|We\s+|My\s+|Our\s+)/iu', '', $clean);
                        $clean = ucfirst(trim($clean, '"\' ,;:-'));
                        if (!empty($clean)) {
                            $cleanReviews[] = $clean;
                        }
                    }
                }
                
                write_debug_log('AI_PARSING', "Cleaned reviews list", [
                    'cleaned_reviews' => $cleanReviews
                ]);

                if (!empty($cleanReviews)) {
                    if (count($cleanReviews) === 1 && strpos($cleanReviews[0], "\n") !== false) {
                        $subParts = array_values(array_filter(array_map('trim', explode("\n", $cleanReviews[0]))));
                        if (count($subParts) >= 2) {
                            $cleanReviews = $subParts;
                        }
                    }
                    return array_slice($cleanReviews, 0, 2);
                }
            } else {
                write_debug_log('AI_PARSING', "JSON decode returned null", [
                    'json_error' => json_last_error_msg()
                ]);
            }
        }

        // Fallback 1: Check if the response contains double pipe delimiter
        $reviews = [];
        if (strpos($text, '||') !== false) {
            $parts = explode('||', $text);
            foreach ($parts as $part) {
                $part = trim($part);
                if (empty($part)) continue;
                $clean = preg_replace('/^(Option|Draft|Review)\s*\d*\s*[:\-–]?\s*|\d+[\.\)]\s*/i', '', $part);
                $clean = trim($clean, '"\' ');
                $clean = preg_replace('/^(I\s+had\s+(an?\s+)?|I\s+got\s+|I\s+loved\s+|I\s+visited\s+|I\s+really\s+|I\s+personally\s+|I\s+am\s+|I\'m\s+|I\s+was\s+|I\s+|We\s+had\s+(an?\s+)?|We\s+got\s+|We\s+loved\s+|We\s+visited\s+|We\s+really\s+|We\s+were\s+|We\'re\s+|We\'ve\s+|We\s+|My\s+experience\s+(here\s+)?was\s+|Our\s+experience\s+(here\s+)?was\s+|Personally,\s*|Maine\s+|Humne\s+|Mera\s+experience\s+|Hamara\s+experience\s+)/iu', '', $clean);
                $clean = preg_replace('/^(I\s+|We\s+|My\s+|Our\s+)/iu', '', $clean);
                $clean = ucfirst(trim($clean, '"\' ,;:-'));
                if (!empty($clean)) {
                    $reviews[] = $clean;
                }
            }
            write_debug_log('AI_PARSING', "Fallback 1: Extracted and cleaned reviews using double pipe delimiter", [
                'extracted' => $reviews
            ]);
            if (!empty($reviews)) {
                return array_slice($reviews, 0, 2);
            }
        }
        
        // Fallback 2: Splitting by newlines
        if (empty($reviews)) {
            $lines = explode("\n", $text);
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                // Skip JSON metadata lines
                if (preg_match('/^[\s\{\}\[\]\:",]*$/', $line)) continue;
                if (preg_match('/^\s*["\']?reviews["\']?\s*:/i', $line)) continue;
                // Skip lines that are just headers, instructions, or dividers
                if (preg_match('/^(here are|review drafts|drafts|output)/i', $line)) continue;
                $clean = preg_replace('/^(Option|Draft|Review)\s*\d*\s*[:\-–]?\s*|\d+[\.\)]\s*/i', '', $line);
                $clean = trim($clean, '"\' ');
                $clean = preg_replace('/^(I\s+had\s+(an?\s+)?|I\s+got\s+|I\s+loved\s+|I\s+visited\s+|I\s+really\s+|I\s+personally\s+|I\s+am\s+|I\'m\s+|I\s+was\s+|I\s+|We\s+had\s+(an?\s+)?|We\s+got\s+|We\s+loved\s+|We\s+visited\s+|We\s+really\s+|We\s+were\s+|We\'re\s+|We\'ve\s+|We\s+|My\s+experience\s+(here\s+)?was\s+|Our\s+experience\s+(here\s+)?was\s+|Personally,\s*|Maine\s+|Humne\s+|Mera\s+experience\s+|Hamara\s+experience\s+)/iu', '', $clean);
                $clean = preg_replace('/^(I\s+|We\s+|My\s+|Our\s+)/iu', '', $clean);
                $clean = ucfirst(trim($clean, '"\' ,;:-'));
                if (!empty($clean)) {
                    $reviews[] = $clean;
                }
            }
            write_debug_log('AI_PARSING', "Fallback 2: Extracted and cleaned reviews by newlines", [
                'extracted' => $reviews
            ]);
        }
        
        return array_slice($reviews, 0, 2);
    }

    /**
     * Parses the response for a single reply.
     */
    private static function parseReply($text) {
        $text = trim($text);
        
        write_debug_log('AI_REPLY_PARSING', "Parsing reply response text", [
            'raw_text_before_processing' => $text
        ]);
        
        // 1. Try to find the first '{' or '[' and the last '}' or ']' to extract valid JSON substring
        $firstBrace = strpos($text, '{');
        $firstBracket = strpos($text, '[');
        $lastBrace = strrpos($text, '}');
        $lastBracket = strrpos($text, ']');
        
        $startPos = false;
        $endPos = false;
        
        if ($firstBrace !== false && $lastBrace !== false) {
            if ($firstBracket !== false && $firstBracket < $firstBrace && $lastBracket !== false && $lastBracket > $lastBrace) {
                $startPos = $firstBracket;
                $endPos = $lastBracket;
            } else {
                $startPos = $firstBrace;
                $endPos = $lastBrace;
            }
        } elseif ($firstBracket !== false && $lastBracket !== false) {
            $startPos = $firstBracket;
            $endPos = $lastBracket;
        }
        
        if ($startPos !== false && $endPos !== false && $endPos > $startPos) {
            $jsonStr = substr($text, $startPos, $endPos - $startPos + 1);
            
            write_debug_log('AI_REPLY_PARSING', "Extracted JSON substring", [
                'json_substring' => $jsonStr
            ]);
            
            $jsonData = json_decode($jsonStr, true);
            
            write_debug_log('AI_REPLY_PARSING', "Decoded JSON data structure", [
                'decoded_json' => $jsonData
            ]);

            if ($jsonData !== null) {
                if (is_array($jsonData)) {
                    if (isset($jsonData['reply']) && is_string($jsonData['reply'])) {
                        $reply = trim($jsonData['reply'], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from 'reply' key", ['reply' => $reply]);
                        return $reply;
                    } elseif (isset($jsonData['response']) && is_string($jsonData['response'])) {
                        $reply = trim($jsonData['response'], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from 'response' key", ['reply' => $reply]);
                        return $reply;
                    } elseif (isset($jsonData['reply_text']) && is_string($jsonData['reply_text'])) {
                        $reply = trim($jsonData['reply_text'], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from 'reply_text' key", ['reply' => $reply]);
                        return $reply;
                    } elseif (isset($jsonData['comment']) && is_string($jsonData['comment'])) {
                        $reply = trim($jsonData['comment'], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from 'comment' key", ['reply' => $reply]);
                        return $reply;
                    } elseif (isset($jsonData['text']) && is_string($jsonData['text'])) {
                        $reply = trim($jsonData['text'], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from 'text' key", ['reply' => $reply]);
                        return $reply;
                    } elseif (isset($jsonData[0]) && is_string($jsonData[0])) {
                        $reply = trim($jsonData[0], '"\' ');
                        write_debug_log('AI_REPLY_PARSING', "Extracted reply from index 0", ['reply' => $reply]);
                        return $reply;
                    }
                    
                    // Fallback to loop and find the first non-empty string value
                    foreach ($jsonData as $k => $v) {
                        if (is_string($v) && !empty(trim($v))) {
                            $reply = trim($v, '"\' ');
                            write_debug_log('AI_REPLY_PARSING', "Extracted reply from first string value (key: $k)", ['reply' => $reply]);
                            return $reply;
                        }
                    }
                }
            } else {
                write_debug_log('AI_REPLY_PARSING', "JSON decode returned null", [
                    'json_error' => json_last_error_msg()
                ]);
            }
        }
        
        // Strip markdown code block wrappers if present (e.g. ```json ... ``` or ``` ... ```)
        if (preg_match('/^```(?:json)?\s*([\s\S]+?)\s*```$/i', $text, $matches)) {
            $text = trim($matches[1]);
        }
        
        $reply = trim($text, '"\' ');
        write_debug_log('AI_REPLY_PARSING', "Cleaned raw fallback text as reply", ['reply' => $reply]);
        return $reply;
    }

    // --- MOCK FALLBACK DRAFT GENERATORS ---

    private static function getMockReply($name, $reviewer, $rating, $tone = 'professional', $signoff = '') {
        $sign = !empty($signoff) ? " " . $signoff : " - " . $name;
        if ($rating >= 4) {
            $rep = "Thank you {$reviewer}! 😊 We appreciate your feedback & 5★ support! ⭐{$sign}";
        } else {
            $rep = "Dear {$reviewer}, we apologize for falling short. 🙏 Please reach out so we can make this right!{$sign}";
        }
        if (mb_strlen($rep) > 200) {
            $rep = mb_substr($rep, 0, 197) . "...";
        }
        return [$rep];
    }

    // --- DIAGNOSTIC API CONNECTION TEST ---

    public static function testConnection($provider, $apiKey, $model = null) {
        $startTime = microtime(true);
        if (empty($apiKey)) {
            return ['success' => false, 'error' => 'API Secret Key cannot be empty. Please enter your API key.'];
        }
        if (class_exists('SecurityHelper')) {
            $apiKey = SecurityHelper::decryptApiKey($apiKey);
        }
        $cleanApiKey = trim($apiKey);

        if ($provider === 'gemini') {
            $cleanModel = (!empty($model) && $model !== 'gemini-2.5-flash') ? preg_replace('/[^a-zA-Z0-9\.\-_]/', '', $model) : 'gemini-3.8-flash';
            if (empty($cleanModel) || $cleanModel === 'gemini-2.5-flash') {
                $cleanModel = 'gemini-3.8-flash';
            }
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$cleanModel}:generateContent";
            $payload = [
                'contents' => [
                    ['parts' => [['text' => 'Ping']]]
                ],
                'generationConfig' => [
                    'temperature' => 0.1,
                    'maxOutputTokens' => 5
                ]
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'x-goog-api-key: ' . $cleanApiKey
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $latency = round((microtime(true) - $startTime) * 1000);

            if ($response === false || !empty($curlErr)) {
                return ['success' => false, 'error' => 'Connection timeout or network failure: ' . ($curlErr ?: 'Unable to reach Google API')];
            }

            $data = json_decode($response, true);
            if ($httpCode === 200 && (!empty($data['candidates']) || isset($data['candidates']))) {
                return [
                    'success' => true,
                    'message' => "Successfully connected to Google Gemini ({$cleanModel})!",
                    'latency_ms' => $latency,
                    'model' => $cleanModel
                ];
            } else {
                $errMsg = $data['error']['message'] ?? ("Google API returned HTTP $httpCode");
                return [
                    'success' => false,
                    'error' => $errMsg,
                    'http_code' => $httpCode,
                    'latency_ms' => $latency,
                    'model' => $cleanModel
                ];
            }
        } elseif ($provider === 'openai') {
            $modelName = !empty($model) ? trim($model) : 'gpt-4o-mini';
            $url = "https://api.openai.com/v1/chat/completions";
            $payload = [
                'model' => $modelName,
                'messages' => [['role' => 'user', 'content' => 'Ping']],
                'max_tokens' => 5
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $cleanApiKey
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $latency = round((microtime(true) - $startTime) * 1000);
            if ($response === false || !empty($curlErr)) {
                return ['success' => false, 'error' => 'Connection timeout: ' . ($curlErr ?: 'Unable to reach OpenAI API')];
            }
            $data = json_decode($response, true);
            if ($httpCode === 200 && !empty($data['choices'])) {
                return [
                    'success' => true,
                    'message' => "Successfully connected to OpenAI ({$modelName})!",
                    'latency_ms' => $latency,
                    'model' => $modelName
                ];
            } else {
                $errMsg = $data['error']['message'] ?? ("OpenAI returned HTTP $httpCode");
                return [
                    'success' => false,
                    'error' => $errMsg,
                    'http_code' => $httpCode,
                    'latency_ms' => $latency
                ];
            }
        } elseif ($provider === 'openrouter') {
            $modelName = !empty($model) ? trim($model) : 'openai/gpt-4o-mini';
            $url = "https://openrouter.ai/api/v1/chat/completions";
            $payload = [
                'model' => $modelName,
                'messages' => [['role' => 'user', 'content' => 'Ping']],
                'max_tokens' => 5
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $cleanApiKey,
                'HTTP-Referer: https://reviewflowai.in',
                'X-Title: ReviewFlow AI'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            if (PHP_OS_FAMILY === "Windows" && defined("CURLSSLOPT_NATIVE_CA")) {
                curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
            }
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $latency = round((microtime(true) - $startTime) * 1000);
            if ($response === false || !empty($curlErr)) {
                return ['success' => false, 'error' => 'Connection timeout: ' . ($curlErr ?: 'Unable to reach OpenRouter API')];
            }
            $data = json_decode($response, true);
            if ($httpCode === 200 && !empty($data['choices'])) {
                return [
                    'success' => true,
                    'message' => "Successfully connected to OpenRouter ({$modelName})!",
                    'latency_ms' => $latency,
                    'model' => $modelName
                ];
            } else {
                $errMsg = $data['error']['message'] ?? ("OpenRouter returned HTTP $httpCode");
                return [
                    'success' => false,
                    'error' => $errMsg,
                    'http_code' => $httpCode,
                    'latency_ms' => $latency
                ];
            }
        } elseif ($provider === 'claude') {
            $modelName = !empty($model) ? trim($model) : 'claude-3-5-haiku-20241022';
            $url = "https://api.anthropic.com/v1/messages";
            $payload = [
                'model' => $modelName,
                'max_tokens' => 5,
                'messages' => [['role' => 'user', 'content' => 'Ping']]
            ];
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: application/json',
                'x-api-key: ' . $cleanApiKey,
                'anthropic-version: 2023-06-01'
            ]);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr = curl_error($ch);
            curl_close($ch);

            $latency = round((microtime(true) - $startTime) * 1000);
            if ($response === false || !empty($curlErr)) {
                return ['success' => false, 'error' => 'Connection timeout: ' . ($curlErr ?: 'Unable to reach Anthropic API')];
            }
            $data = json_decode($response, true);
            if ($httpCode === 200 && !empty($data['content'])) {
                return [
                    'success' => true,
                    'message' => "Successfully connected to Anthropic Claude ({$modelName})!",
                    'latency_ms' => $latency,
                    'model' => $modelName
                ];
            } else {
                $errMsg = $data['error']['message'] ?? ("Anthropic returned HTTP $httpCode");
                return [
                    'success' => false,
                    'error' => $errMsg,
                    'http_code' => $httpCode,
                    'latency_ms' => $latency
                ];
            }
        }

        return ['success' => false, 'error' => "Unsupported AI provider: $provider"];
    }
}

/**
 * API Controller Endpoint Handlers.
 */
class AIPromptController {
    
    public static function generateReview($config) {
        $placeId = isset($_GET['place_id']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['place_id']) : '';
        $rating = isset($_GET['rating']) ? max(1, min(5, (int)$_GET['rating'])) : 5;
        $keywordsRaw = isset($_GET['keywords']) ? $_GET['keywords'] : '';
        $feedback = isset($_GET['feedback']) ? trim($_GET['feedback']) : '';
        $bypassCache = isset($_GET['regenerate']) && $_GET['regenerate'] == '1';

        // Rate limiting by client IP to prevent abuse/exhaustion
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rateKey = 'ai_rev_rate_' . md5($clientIp);
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $now = time();
        if (!isset($_SESSION[$rateKey]) || !is_array($_SESSION[$rateKey])) {
            $_SESSION[$rateKey] = ['count' => 1, 'start' => $now];
        } else {
            if ($now - $_SESSION[$rateKey]['start'] > 600) {
                $_SESSION[$rateKey] = ['count' => 1, 'start' => $now];
            } else {
                $_SESSION[$rateKey]['count']++;
                if ($_SESSION[$rateKey]['count'] > 25) {
                    http_response_code(429);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'error' => 'Too many review generation requests. Please try again later.']);
                    return;
                }
            }
        }

        // Sanitize customer feedback and keywords
        if (class_exists('PromptGuard')) {
            $feedback = !empty($feedback) ? PromptGuard::sanitize($feedback, 300) : '';
        }
        
        $keywords = !empty($keywordsRaw) ? explode(',', $keywordsRaw) : [];
        if (class_exists('PromptGuard') && !empty($keywords)) {
            $keywords = array_map(function($k) { return PromptGuard::sanitize($k, 60); }, $keywords);
        }
        
        if (empty($placeId)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Place ID is required']);
            return;
        }

        global $db;
        $business = null;
        $owner = null;
        try {
            $business = $db->getBusinessByPlaceId($placeId);
        } catch (Exception $dbEx) {
            write_debug_log('AI API DB Error', "Failed to load business profile: " . $dbEx->getMessage());
        }
        
        if (!$business) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Business profile not found or temporarily unavailable']);
            return;
        }

        try {
            $owner = $db->getUserById($business['owner_id']);
        } catch (Exception $dbEx) {
            write_debug_log('AI API DB Error', "Failed to load owner: " . $dbEx->getMessage());
        }

        if (!$owner || !empty($business['archived_at']) || in_array($owner['status'] ?? '', ['suspended','pending'], true)) {
            http_response_code(403);
            echo json_encode(['success'=>false,'error'=>'Review generation is unavailable.']);
            return;
        }
        $reviewSettings = is_array($business['ai_review_info'] ?? null)
            ? $business['ai_review_info']
            : (json_decode((string)($business['ai_review_info'] ?? ''), true) ?: []);
        $dailyReviewLimit = (int)($reviewSettings['daily_review_limit'] ?? 0);
        if ($dailyReviewLimit > 0) {
            try {
                $limitCheck = $db->getPdo()->prepare("SELECT COUNT(*) FROM analytics_events WHERE place_id=? AND event_type='generate_review' AND created_at >= CURRENT_DATE");
                $limitCheck->execute([$placeId]);
                if ((int)$limitCheck->fetchColumn() >= $dailyReviewLimit) {
                    http_response_code(429);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success'=>false,'error'=>'This store has reached its daily AI review draft limit. Please try again tomorrow.']);
                    return;
                }
            } catch (Throwable $limitError) {
                write_debug_log('AI API DB Error', 'Could not verify the configured daily review limit.');
                http_response_code(503);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success'=>false,'error'=>'Review generation is temporarily unavailable.']);
                return;
            }
        }
        if ($owner) {
            require_once __DIR__ . '/../auth/auth.php';
            $isExpired = AuthController::requiresInitialPayment($owner) || in_array($owner['plan_status'] ?? '', ['expired', 'inactive'], true) || ($owner['status'] ?? '') === 'inactive' || (!empty($owner['plan_expires_at']) && strtotime($owner['plan_expires_at']) < time());
            if ($isExpired) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => 'AI Review Generation is disabled because the business plan has expired.']);
                return;
            }
        }

        // Track generation event in database
        try {
            $db->incrementMetric($placeId, 'generate_review');
        } catch (Exception $dbEx) {
            write_debug_log('AI API DB Error', "Failed to increment metric: " . $dbEx->getMessage());
        }

        $selServicesRaw = isset($_GET['sel_services']) ? $_GET['sel_services'] : (isset($_GET['selected_services']) ? $_GET['selected_services'] : '');
        $selProductsRaw = isset($_GET['sel_products']) ? $_GET['sel_products'] : (isset($_GET['selected_products']) ? $_GET['selected_products'] : '');
        $selStaffRaw    = isset($_GET['sel_staff'])    ? $_GET['sel_staff']    : (isset($_GET['selected_staff'])    ? $_GET['selected_staff']    : '');
        $selLangRaw     = isset($_GET['language'])     ? trim($_GET['language']) : (isset($_GET['lang']) ? trim($_GET['lang']) : '');

        $selectedItems = [
            'services' => !empty($selServicesRaw) ? array_values(array_filter(array_map('trim', explode(',', $selServicesRaw)))) : [],
            'products' => !empty($selProductsRaw) ? array_values(array_filter(array_map('trim', explode(',', $selProductsRaw)))) : [],
            'staff'    => !empty($selStaffRaw)    ? array_values(array_filter(array_map('trim', explode(',', $selStaffRaw))))    : [],
            'language' => (!empty($selLangRaw) && AILanguages::isValid($selLangRaw)) ? $selLangRaw : null
        ];

        $reviews = AIManager::generateReviews($config, $business, $rating, $keywords, $feedback, $bypassCache, $selectedItems);
        
        if (empty($reviews)) {
            write_debug_log('AI API Error', "Review generation API failed for place " . $placeId . " (" . ($business['business_name'] ?? 'Unknown') . ")");
            http_response_code(500);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'success' => false,
                'error' => 'Please connect to support, there is a problem on the platform.'
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }

        // Log final parsed outputs
        write_debug_log('AI', "Parsed reviews for response output: ", ['reviews' => $reviews]);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'reviews' => $reviews
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function generateReply($config) {
        // Enforce authentication: only authenticated users can trigger review replies
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user'])) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Authentication required']);
            return;
        }

        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data) {
            $data = $_POST;
        }

        $placeId = isset($data['place_id']) ? preg_replace('/[^a-zA-Z0-9_\-]/', '', $data['place_id']) : '';
        $reviewerName = isset($data['reviewer_name']) ? trim($data['reviewer_name']) : 'Customer';
        $rating = isset($data['rating']) ? max(1, min(5, (int)$data['rating'])) : 5;
        $reviewText = isset($data['review_text']) ? trim($data['review_text']) : '';
        $bypassCache = isset($data['regenerate']) && ($data['regenerate'] == '1' || $data['regenerate'] === true);

        // Sanitize reviewer name and review text with PromptGuard
        if (class_exists('PromptGuard')) {
            $reviewerName = PromptGuard::sanitize($reviewerName, 80);
            $reviewText = PromptGuard::sanitize($reviewText ?: '5-star rating', 1000);
        }

        if (empty($placeId)) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Place ID is required']);
            return;
        }
        if (empty($reviewText)) {
            $reviewText = "5-star rating";
        }

        global $db;
        $business = $db->getBusinessByPlaceId($placeId);
        if (!$business) {
            http_response_code(404);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Business not found']);
            return;
        }

        // Authorization check: User must be admin or the owner of this business
        $currentUser = $_SESSION['user'];
        $isAdmin = ($currentUser['role'] ?? '') === 'admin';
        if (!$isAdmin && (int)($currentUser['id'] ?? 0) !== (int)($business['owner_id'] ?? -1)) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'error' => 'Unauthorized access to this business profile']);
            return;
        }

        $owner = $db->getUserById($business['owner_id']);
        $isFreeTrial = false;
        if ($owner) {
            require_once __DIR__ . '/../auth/auth.php';
            $isExpired = AuthController::requiresInitialPayment($owner) || in_array($owner['plan_status'] ?? '', ['expired', 'inactive'], true) || ($owner['status'] ?? '') === 'inactive' || (!empty($owner['plan_expires_at']) && strtotime($owner['plan_expires_at']) < time());
            if ($isExpired) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => 'AI Reply Generation is disabled because the business plan has expired.']);
                return;
            }

            $plan = $owner['plan'] ?? ($owner['payment_plan'] ?? '');
            $isPro = in_array($plan, ['Pro_Monthly', 'Pro_Quarterly', 'Pro_Yearly', 'Agency', 'Pro_Lifetime']);
            $isFreeTrial = in_array($plan, ['Free Trial', 'Free Plan', '']);

            // Basic monthly and yearly plans (Starter, Individual) cannot use AI Review Reply
            if (!$isPro && !$isFreeTrial) {
                http_response_code(403);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'success' => false,
                    'error' => 'AI Review Reply is not available on your current plan. Upgrade to a Pro plan to unlock AI Review Replies!'
                ]);
                return;
            }

            // Free Trial constraint: maximum 3 review replies/reply generations
            if ($isFreeTrial) {
                $rawRules = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
                $trialUsed = isset($rawRules['trial_replies_used']) ? (int)$rawRules['trial_replies_used'] : 0;
                if ($trialUsed >= 3) {
                    http_response_code(403);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'success' => false,
                        'error' => 'You have reached the maximum limit of 3 review replies during your Free Trial. Upgrade to a Pro plan to unlock unlimited AI replies!'
                    ]);
                    return;
                }
            }
        }

        $reply = AIManager::generateReply($config, $business, $reviewerName, $rating, $reviewText, $bypassCache);

        // Track trial usage on success
        if (!empty($reply) && $isFreeTrial) {
            $rawRules = !empty($business['auto_reply_rules']) ? json_decode($business['auto_reply_rules'], true) : [];
            if (!is_array($rawRules)) $rawRules = [];
            $rawRules['trial_replies_used'] = (isset($rawRules['trial_replies_used']) ? (int)$rawRules['trial_replies_used'] : 0) + 1;
            $db->updateBusiness($placeId, ['auto_reply_rules' => json_encode($rawRules, JSON_UNESCAPED_UNICODE)]);
        }

        // Log final parsed outputs
        write_debug_log('AI', "Parsed reply response for output: ", ['reply' => $reply]);

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'reply' => $reply
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
