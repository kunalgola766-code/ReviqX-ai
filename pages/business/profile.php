<?php
/**
 * profile.php
 * ReviewFlow AI — Review Settings & AI Customization Manager.
 * All-in-one unified dashboard with searchable multilingual support,
 * reviewer language choice, and fine-tuned AI review customization.
 */

require_once __DIR__ . '/../../modules/auth/auth.php';
require_once __DIR__ . '/../../modules/google/maps.php';
require_once __DIR__ . '/../../modules/ai/languages.php';

if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'] ?? '', ['business', 'agency', 'admin'])) {
    redirect('/?route=login');
}

global $db, $config;
$ownerId = $_SESSION['user']['id'];
$business = $db->getBusinessByOwnerId($ownerId);

if (!$business) {
    redirect('/?route=business/onboard');
}

$success = '';
$error = '';

$storedPreferences = json_decode($business['ai_review_info'] ?? '', true);
if (!is_array($storedPreferences)) $storedPreferences = [];
$placeId = $business['place_id'];
$mapLink = trim($business['custom_review_link'] ?? '');
if ($mapLink === '' && !str_starts_with($placeId, 'manual_')) {
    $mapLink = 'https://search.google.com/local/writereview?placeid=' . rawurlencode($placeId);
}
$escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');

$types = require __DIR__ . '/../../modules/business/categories.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $mapInput = $_POST['custom_review_link'] ?? $mapLink;
    $newLink = is_string($mapInput) ? trim($mapInput) : '';
    $mapChanges = [];
    if ($newLink !== $mapLink || $action === 'update_map') {
        $url = parse_url($newLink);
        $host = strtolower($url['host'] ?? '');
        $path = $url['path'] ?? '';
        $googleMaps = in_array($host, ['google.com','www.google.com','google.co.in','www.google.co.in'], true)
            && ($path === '/maps' || str_starts_with($path, '/maps/'));
        $shortLink = in_array($host, ['maps.app.goo.gl','g.page'], true)
            || ($host === 'goo.gl' && str_starts_with($path, '/maps/'));
        $reviewLink = $host === 'search.google.com' && $path === '/local/writereview' && !empty($url['query']);
        if (!filter_var($newLink, FILTER_VALIDATE_URL) || ($url['scheme'] ?? '') !== 'https'
            || isset($url['user']) || isset($url['port']) || strlen($newLink) > 4096
            || !($googleMaps || ($shortLink && strlen($path) > 1) || $reviewLink
                || in_array($host, ['maps.google.com','maps.google.co.in'], true))) {
            $error = 'Enter a valid HTTPS Google Maps or Google review link.';
        } else {
            $mapChanges['custom_review_link'] = $newLink;
        }
    }

    if ($action === 'update_map') {
        if (!$error) {
            try {
                if ($db->updateBusiness($placeId, $mapChanges, $ownerId)) {
                    $mapLink = $newLink;
                    $success = 'Google Maps link updated.';
                } else {
                    $error = 'Could not update the Google Maps link.';
                }
            } catch (Throwable $e) {
                $error = 'Could not update the Google Maps link.';
            }
        }
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            header('Content-Type: application/json');
            echo json_encode(['success' => !$error, 'message' => $error ?: $success]);
            exit;
        }
    }

    if (!$error && $action === 'save_all_settings') {
        $businessName = trim($_POST['business_name'] ?? $business['business_name']);
        $address = trim($_POST['address'] ?? $business['address']);
        $email = trim($_POST['contact_email'] ?? $storedPreferences['contact_email'] ?? '');
        $businessType = isset($_POST['business_type']) ? trim($_POST['business_type']) : '';
        $customCategory = isset($_POST['custom_category']) ? trim($_POST['custom_category']) : '';
        if (isset($_POST['business_classification'])) {
            $classification = is_string($_POST['business_classification']) ? trim($_POST['business_classification']) : '';
            $savedClassification = trim($business['custom_category'] ?? '') ?: $business['business_type'];
            if ($classification === '') {
                $businessType = '';
                $customCategory = '';
            } elseif ($classification === $savedClassification) {
                // Preserve both database values when the owner leaves the current classification unchanged.
                $businessType = $business['business_type'];
                $customCategory = $business['custom_category'] ?? '';
            } elseif (in_array($classification, $types, true)) {
                $businessType = $classification;
                $customCategory = '';
            } else {
                $businessType = 'Other';
                $customCategory = $classification;
            }
        }
        $description = isset($_POST['description']) ? trim($_POST['description']) : '';
        $website = isset($_POST['website']) ? trim($_POST['website']) : '';
        $phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
        
        $keywordsInput = isset($_POST['keywords']) ? trim($_POST['keywords']) : '';
        $highlightChipsInput = isset($_POST['highlight_chips']) ? trim($_POST['highlight_chips']) : '';
        $showHighlightChips = isset($_POST['show_highlight_chips']) ? (bool)(int)$_POST['show_highlight_chips'] : true;
        $productsInput = isset($_POST['products']) ? trim($_POST['products']) : '';
        $staffInput = isset($_POST['staff']) ? trim($_POST['staff']) : '';
        
        $language = isset($_POST['language']) ? trim($_POST['language']) : 'English';
        if (!AILanguages::isValid($language)) {
            $language = 'English';
        }

        $allowCustomerLang = isset($_POST['allow_customer_lang']) && ($_POST['allow_customer_lang'] == '1' || $_POST['allow_customer_lang'] == 'true');
        $customerLangsInput = isset($_POST['customer_languages']) ? $_POST['customer_languages'] : '';
        
        $customerLanguages = [];
        if (is_array($customerLangsInput)) {
            $customerLanguages = array_values(array_filter($customerLangsInput, function($l) {
                return AILanguages::isValid(trim($l));
            }));
        } elseif (is_string($customerLangsInput) && !empty($customerLangsInput)) {
            $rawList = explode(',', $customerLangsInput);
            foreach ($rawList as $l) {
                $trimmed = trim($l);
                if (AILanguages::isValid($trimmed) && !in_array($trimmed, $customerLanguages)) {
                    $customerLanguages[] = $trimmed;
                }
            }
        }
        
        // Ensure default language is in customer languages if customer selection is enabled and list is empty
        if ($allowCustomerLang && empty($customerLanguages)) {
            $customerLanguages = array_unique([$language, 'Hindi']);
        }
        $customerLanguages = array_slice($customerLanguages, 0, 5);

        $length = isset($_POST['length']) ? (int)$_POST['length'] : 200;
        if ($length < 50) $length = 50;
        if ($length > 600) $length = 600;

        $useEmojis = isset($_POST['use_emojis']) ? (bool)(int)$_POST['use_emojis'] : true;
        
        $keywords = array_slice(array_filter(array_map('trim', explode(',', $keywordsInput))), 0, 5);
        $products = array_slice(array_filter(array_map('trim', explode(',', $productsInput))), 0, 5);
        $staff = array_slice(array_filter(array_map('trim', explode(',', $staffInput))), 0, 5);
        $highlightChips = array_values(array_slice(array_filter(array_map('trim', explode(',', $highlightChipsInput))), 0, 10));
        
        $aiReviewInfo = array_replace($storedPreferences, [
            'contact_email' => $email,
            'keywords' => $keywords,
            'highlight_chips' => $highlightChips,
            'show_highlight_chips' => $showHighlightChips,
            'products' => $products,
            'staff' => $staff,
            'language' => $language,
            'allow_customer_lang' => $allowCustomerLang,
            'customer_languages' => $customerLanguages,
            'length' => $length,
            'use_emojis' => $useEmojis
        ]);
        
        $submittedPreferences = $aiReviewInfo;
        if ($businessName === '' || $address === '') {
            $error = 'Enter your business name and address.';
        } elseif (mb_strlen($businessName) > 255 || mb_strlen($businessType) > 255 || mb_strlen($customCategory) > 255
            || mb_strlen($phone) > 100 || mb_strlen($website) > 255) {
            $error = 'Check the length of your business details.';
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid contact email address.';
        } elseif ($website !== '' && $website !== ($business['website'] ?? '') &&
            (!filter_var($website, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $website))) {
            $error = 'Enter a website starting with https:// or http://.';
        } elseif (empty($businessType)) {
            $error = 'Business type is required.';
        } else {
            try {
                $saved = $db->updateBusiness($placeId, $mapChanges + [
                    'business_name' => $businessName,
                    'address' => $address,
                    'business_type' => $businessType,
                    'custom_category' => $customCategory ?: null,
                    'description' => $description,
                    'website' => $website,
                    'phone' => $phone,
                    'ai_review_info' => json_encode($aiReviewInfo, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                ], $ownerId);
                if (!$saved) throw new RuntimeException();
                $mapLink = $newLink;
                $success = 'Review settings and AI preferences saved successfully.';
                $business = $db->getBusinessByOwnerId($ownerId);
            } catch (Throwable $e) {
                $error = 'Could not save review settings.';
            }
        }
    }
}

$defaultHighlightChips = ['Great Service', 'Friendly Staff', 'Top Quality', 'Quick Response', 'Great Value', 'Highly Recommended'];
$aiReviewInfo = [
    'keywords' => [],
    'highlight_chips' => $defaultHighlightChips,
    'show_highlight_chips' => true,
    'products' => [],
    'staff' => [],
    'language' => 'English',
    'allow_customer_lang' => false,
    'customer_languages' => ['English', 'Hindi'],
    'length' => 200,
    'use_emojis' => true
];
if ($error && ($action ?? '') === 'save_all_settings' && isset($businessName)) {
    $business = array_replace($business, ['business_name'=>$businessName, 'address'=>$address, 'business_type'=>$businessType, 'custom_category'=>$customCategory, 'website'=>$website, 'phone'=>$phone, 'description'=>$description]);
    $mapLink = $newLink;
    $aiReviewInfo = array_replace($aiReviewInfo, $submittedPreferences);
} elseif (!empty($business['ai_review_info'])) {
    $decoded = json_decode($business['ai_review_info'], true);
    if (is_array($decoded)) {
        $aiReviewInfo = array_merge($aiReviewInfo, $decoded);
    }
}

$allLanguagesGrouped = AILanguages::getGrouped();
$allLanguagesFlat = AILanguages::getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Settings | Reviqx AI</title>
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url']); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white); --green-100: var(--rx-ice-blue); --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue); --green-600: var(--rx-deep-blue); --green-700: var(--rx-deep-blue); --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            --amber-50: #FFFBEB; --amber-100: #FEF9C3; --amber-200: #FDE68A; --amber-600: #CA8A04;
            --blue-50: var(--rx-cloud-white); --blue-100: var(--rx-ice-blue); --blue-500: var(--rx-steel-blue); --blue-600: var(--rx-steel-blue);
            --purple-50: var(--rx-cloud-white); --purple-100: var(--rx-cloud-white); --purple-600: var(--rx-steel-blue);
            --red-50: #FEF2F2; --red-100: #FEE2E2; --red-500: #DC2626; --red-600: #B91C1C;
            --gray-50: var(--rx-cloud-white); --gray-100: var(--rx-cloud-white); --gray-200: var(--rx-border); --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary); --gray-500: var(--rx-text-secondary); --gray-600: var(--rx-deep-blue); --gray-700: var(--rx-deep-blue); --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --shadow-lg: 0 12px 30px rgba(0,0,0,0.08);
            --radius-sm: 10px; --radius-md: 14px; --radius-lg: 18px; --radius-xl: 22px; --radius-full: 999px;
            --transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: var(--rx-font-body);
            background: radial-gradient(circle at 95% 5%, rgba(52,168,83,.06), transparent 20rem),
                        radial-gradient(circle at 5% 25%, rgba(59,130,246,.04), transparent 22rem),
                        linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 100%);
            color: var(--rx-deep-blue);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }
        .main-content {
            flex: 1;
            max-width: none; width: 100%; min-width: 0;
            margin: 0 auto;
            padding: 1.5rem 2rem 3rem;
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 1024px) { .main-content { padding: 1.25rem 1.5rem; } }
        @media (max-width: 768px) { .main-content { padding: 1rem; } }
        @media (max-width: 480px) { .main-content { padding: 0.75rem; } }
        /* ── FORM CONTROLS ── */
        .form-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; margin-bottom: 1rem; }
        @media (max-width: 640px) { .form-grid-2 { grid-template-columns: 1fr; } }

        .form-group { margin-bottom: 1.1rem; display: flex; flex-direction: column; gap: 0.35rem; }
        .form-label {
            font-size: 0.77rem;
            font-weight: 700;
            color: var(--rx-deep-blue);
            letter-spacing: -0.01em;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .form-label .help-hint {
            font-weight: 500;
            font-size: 0.7rem;
            color: var(--rx-text-secondary);
        }
        .form-control {
            width: 100%;
            padding: 0.65rem 0.9rem;
            border: 1.5px solid var(--rx-border);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--rx-navy);
            background: var(--rx-white);
            outline: none;
            transition: var(--transition);
        }
        .form-control:focus {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 0 0 3.5px rgba(96,67,216,0.12);
        }
        input.form-control:read-only {
            background: var(--rx-cloud-white);
            color: var(--rx-text-secondary);
            border-style: dashed;
            cursor: default;
        }
        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.85rem center;
            padding-right: 2.2rem;
        }
        .field-subtext {
            font-size: 0.71rem;
            color: var(--rx-text-secondary);
            margin-top: 0.15rem;
            line-height: 1.4;
        }

        /* ── TAGS INPUT (KEYWORDS / PRODUCTS / STAFF) ── */
        .tags-wrap {
            border: 1.5px solid var(--rx-border);
            border-radius: var(--radius-sm);
            padding: 0.4rem 0.5rem;
            background: var(--rx-white);
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            align-items: center;
            min-height: 44px;
            transition: var(--transition);
        }
        .tags-wrap:focus-within {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 0 0 3.5px rgba(96,67,216,0.12);
        }
        .tags-list { display: flex; flex-wrap: wrap; gap: 0.4rem; }
        .tag-chip {
            background: var(--rx-cloud-white);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
            border-radius: 8px;
            padding: 0.25rem 0.6rem;
            font-size: 0.77rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
        }
        .tag-chip .tag-x {
            cursor: pointer;
            color: var(--rx-deep-blue);
            font-size: 0.95rem;
            line-height: 1;
            transition: color 0.15s;
        }
        .tag-chip .tag-x:hover { color: #DC2626; }
        .tag-input {
            border: none !important;
            box-shadow: none !important;
            padding: 0.2rem 0.4rem !important;
            flex: 1;
            min-width: 140px;
            background: transparent !important;
            font-size: 0.82rem;
            outline: none;
            color: var(--rx-navy);
        }
        .tag-warn { font-size: 0.71rem; color: #D97706; margin-top: 0.25rem; display: none; font-weight: 700; }

        /* ── SEARCHABLE COMBOBOX COMPONENT (SINGLE SELECT) ── */
        .combobox-container {
            position: relative;
            width: 100%;
        }
        .combobox-trigger {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            padding: 0.65rem 0.9rem;
            border: 1.5px solid var(--rx-border);
            border-radius: var(--radius-sm);
            background: var(--rx-white);
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--rx-navy);
            cursor: pointer;
            transition: var(--transition);
            text-align: left;
            user-select: none;
        }
        .combobox-trigger:hover { border-color: var(--rx-border); }
        .combobox-trigger:focus, .combobox-container.open .combobox-trigger {
            border-color: var(--rx-deep-blue);
            box-shadow: 0 0 0 3.5px rgba(96,67,216,0.12);
        }
        .combobox-dropdown {
            position: absolute;
            top: calc(100% + 6px);
            left: 0; right: 0;
            z-index: 100;
            background: var(--rx-white);
            border: 1px solid var(--rx-border);
            border-radius: var(--radius-md);
            box-shadow: 0 14px 35px rgba(0,0,0,0.12);
            padding: 0.6rem;
            display: none;
            animation: comboFade 0.18s ease both;
        }
        .combobox-container.open .combobox-dropdown { display: block; }
        @keyframes comboFade { from { opacity: 0; transform: translateY(-4px); } to { opacity: 1; transform: translateY(0); } }

        .combobox-search-wrap {
            position: relative;
            margin-bottom: 0.5rem;
        }
        .combobox-search-input {
            width: 100%;
            padding: 0.5rem 0.75rem 0.5rem 2rem;
            border: 1.5px solid var(--rx-border);
            border-radius: 8px;
            font-size: 0.8rem;
            outline: none;
            background: var(--rx-cloud-white);
            color: var(--rx-navy);
            font-family: inherit;
        }
        .combobox-search-input:focus { border-color: var(--rx-deep-blue); background: var(--rx-white); }
        .combobox-search-icon {
            position: absolute;
            left: 0.65rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--rx-text-secondary);
            pointer-events: none;
            width: 14px;
            height: 14px;
        }
        .combobox-options-list {
            max-height: 250px;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-width: thin;
        }
        .combobox-group-title {
            font-size: 0.65rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--rx-text-secondary);
            padding: 0.45rem 0.6rem 0.25rem;
            background: var(--rx-cloud-white);
            border-radius: 6px;
            margin: 0.3rem 0 0.2rem;
        }
        .combobox-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0.65rem;
            border-radius: 8px;
            font-size: 0.82rem;
            color: var(--rx-deep-blue);
            cursor: pointer;
            transition: background 0.12s;
        }
        .combobox-option:hover { background: var(--rx-cloud-white); color: var(--rx-deep-blue); }
        .combobox-option.selected {
            background: var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            font-weight: 700;
        }
        .combobox-option-native {
            font-size: 0.74rem;
            color: var(--rx-text-secondary);
            margin-left: 0.5rem;
        }
        .combobox-empty {
            padding: 1rem;
            text-align: center;
            font-size: 0.78rem;
            color: var(--rx-text-secondary);
            display: none;
        }

        /* ── REVIEWER LANGUAGE MULTI-CHOICE CARD ── */
        .reviewer-lang-box {
            background: var(--rx-cloud-white);
            border: 1.5px solid var(--rx-ice-blue);
            border-radius: var(--radius-lg);
            padding: 1.25rem 1.4rem;
            margin-top: 1.25rem;
        }
        .reviewer-lang-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
        }
        .reviewer-lang-info h3 {
            font-size: 0.92rem;
            font-weight: 800;
            color: var(--rx-navy);
            margin: 0;
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }
        .reviewer-lang-info p {
            font-size: 0.74rem;
            color: var(--rx-text-secondary);
            margin: 0.15rem 0 0;
        }

        /* Switch Toggle */
        .switch-toggle {
            position: relative;
            display: inline-block;
            width: 48px;
            height: 26px;
            flex-shrink: 0;
        }
        .switch-toggle input { opacity: 0; width: 0; height: 0; }
        .switch-slider {
            position: absolute; cursor: pointer; inset: 0;
            background-color: var(--rx-border);
            border-radius: 34px;
            transition: .24s ease;
        }
        .switch-slider:before {
            position: absolute; content: "";
            height: 20px; width: 20px;
            left: 3px; bottom: 3px;
            background-color: white;
            border-radius: 50%;
            transition: .24s ease;
            box-shadow: 0 2px 4px rgba(0,0,0,0.18);
        }
        .switch-toggle input:checked + .switch-slider { background-color: var(--rx-deep-blue); }
        .switch-toggle input:checked + .switch-slider:before { transform: translateX(22px); }

        .reviewer-langs-selector {
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid var(--rx-ice-blue);
            display: none;
        }
        .reviewer-langs-selector.active { display: block; animation: comboFade 0.2s ease both; }

        .lang-chips-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.6rem;
            max-height: 220px;
            overflow-y: auto;
            padding: 0.25rem 0;
        }
        .lang-choice-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.38rem 0.75rem;
            border-radius: 8px;
            border: 1px solid var(--rx-border);
            background: var(--rx-white);
            color: var(--rx-deep-blue);
            font-size: 0.76rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            user-select: none;
        }
        .lang-choice-chip:hover { border-color: var(--rx-deep-blue); color: var(--rx-deep-blue); background: var(--rx-cloud-white); }
        .lang-choice-chip.selected {
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            border-color: var(--rx-deep-blue);
            box-shadow: 0 2px 6px rgba(21,128,61,0.25);
        }
        .lang-choice-chip .chip-check { display: none; font-size: 0.7rem; }
        .lang-choice-chip.selected .chip-check { display: inline-block; }


        .review-form { max-width: 1080px; margin: 0 auto; }
        .review-form h1, .review-form h2 { font-family: inherit; color: var(--rx-navy); letter-spacing: -.035em; }
        .review-form h1 { font-size: clamp(26px, 3vw, 34px); margin: 0 0 20px; }
        .review-form h2 { font-size: 20px; margin: 0 0 20px; padding-bottom: 14px; border-bottom: 1px solid var(--rx-cloud-white); }
        .review-form section { margin-bottom: 20px; }
        .review-form .form-grid-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin: 0; }
        .review-form .form-group { margin: 0; min-width: 0; }
        .review-form .form-label { font-size: 14px; font-weight: 600; color: var(--rx-deep-blue); margin: 0; }
        .review-form .form-control, .review-form .combobox-trigger, .review-form .tags-wrap { min-height: 45px; border-color: var(--rx-ice-blue); font-size: 14px; }
        .review-form .wide { grid-column: 1 / -1; }
        .review-form .map-row { display: flex; gap: 10px; }
        .map-row input { min-width: 0; flex: 1; }
        .review-form .owner-button { border: 0; font-family: inherit; cursor: pointer; min-height: 44px; }
        .review-form .map-row .owner-button { background: var(--rx-cloud-white); color: var(--rx-deep-blue); }
        .review-form .map-row .owner-button:hover { background: var(--rx-cloud-white); }
        .review-form .reviewer-lang-box { margin: 0; padding: 14px 16px; border-radius: 12px; }
        .review-form .tag-chip { background: var(--rx-cloud-white); color: var(--rx-deep-blue); max-width: 100%; overflow-wrap: anywhere; }
        .review-form .tags-list, .review-form .tag-input { min-width: 0; max-width: 100%; }
        .review-form .tag-input { flex: 1 1 135px; }
        .review-form .save-row { display: flex; justify-content: flex-end; margin-top: 22px; }
        .review-form .notice { color: var(--rx-deep-blue); font-weight: 600; }
        .review-form .notice.failed { color: #b42318; }
        .review-form .notice:not(:empty) { padding: 8px 0; }
        .review-form textarea { resize: vertical; }
        @media(max-width: 720px) {
            .review-form .form-grid-2 { grid-template-columns: minmax(0,1fr); gap: 15px; }
            .review-form .save-row button { width: 100%; }
            .review-form .form-control, .review-form .tag-input { font-size: 16px; }
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">
            <div class="review-form">
                <h1>Review Settings</h1>
                <?php if ($success || $error): ?>
                    <div role="status" class="notice <?= $error ? 'failed' : '' ?>"><?= $escape($error ?: $success) ?></div>
                <?php endif; ?>
                <form method="post" action="index.php?route=business/profile" id="unified-settings-form">
                    <?= Csrf::inputField() ?>
                    <input type="hidden" name="action" value="save_all_settings">
                    <section class="owner-panel" id="core-profile">
                        <h2>Business Details</h2>
                        <div class="form-grid-2">
                            <label class="form-group"><span class="form-label">Business name</span>
                                <input class="form-control" name="business_name" maxlength="255" required value="<?= $escape($business['business_name']) ?>">
                            </label>
                            <label class="form-group"><span class="form-label">Google Maps address</span>
                                <input class="form-control" name="address" required value="<?= $escape($business['address']) ?>">
                            </label>
                            <label class="form-group"><span class="form-label">Business type / industry category</span>
                                <input class="form-control" id="business_classification" name="business_classification"
                                       list="business-classifications" maxlength="255" required
                                       placeholder="e.g. Restaurant &amp; Cafe"
                                       value="<?= $escape(trim($business['custom_category'] ?? '') ?: $business['business_type']) ?>">
                                <datalist id="business-classifications">
                                    <?php foreach ($types as $type): ?>
                                        <option value="<?= $escape($type) ?>"></option>
                                    <?php endforeach; ?>
                                </datalist>
                            </label>
                            <label class="form-group"><span class="form-label">Phone number</span>
                                <input class="form-control" type="tel" name="phone" maxlength="100" placeholder="e.g. +91 98765 43210" value="<?= $escape($business['phone'] ?? '') ?>">
                            </label>
                            <label class="form-group"><span class="form-label">Contact information (website)</span>
                                <input class="form-control" name="website" maxlength="255" placeholder="https://example.com" value="<?= $escape($business['website'] ?? '') ?>">
                            </label>
                            <label class="form-group"><span class="form-label">Gmail ID</span>
                                <input class="form-control" type="email" name="contact_email" value="<?= $escape($aiReviewInfo['contact_email'] ?? $_SESSION['user']['email'] ?? '') ?>">
                            </label>
                            <div class="form-group">
                                <label class="form-label" for="map-link">Google Maps link</label>
                                <div class="map-row">
                                    <input class="form-control" id="map-link" name="custom_review_link" type="url" value="<?= $escape($mapLink) ?>" placeholder="https://maps.app.goo.gl/">
                                    <button type="button" class="owner-button" id="update-map">Update</button>
                                </div>
                                <div id="map-message" role="status" class="notice"></div>
                            </div>
                        </div>
                    </section>
                    <section class="owner-panel" id="ai-customization">
                        <h2>AI Review Customization &amp; Language</h2>
                        <div class="form-grid-2">
                            <?php
                            $tagFields = [
                                ['id'=>'keywords','label'=>'Category tags','placeholder'=>'Best, Amazing (use comma)'],
                                ['id'=>'products','label'=>'Top products & specialties','placeholder'=>'Espresso, Cold brew (use comma)'],
                                ['id'=>'staff','label'=>'Staff names','placeholder'=>'Priya, Rahul (use comma)']
                            ];
                    foreach($tagFields as $tf):
                        $val = implode(',', (array)($aiReviewInfo[$tf['id']] ?? []));
                    ?>
                    <div class="form-group" id="section-<?= $tf['id'] ?>">
                        <label class="form-label" for="<?= $tf['id'] ?>-input">
                            <span><?php echo $tf['label']; ?></span>
                            <span class="help-hint" id="<?php echo $tf['id']; ?>-count">0/5</span>
                        </label>
                        <div class="tags-wrap" id="<?php echo $tf['id']; ?>-tags-container">
                            <div class="tags-list" id="<?php echo $tf['id']; ?>-tags-list"></div>
                            <input type="text" class="tag-input" id="<?php echo $tf['id']; ?>-input" placeholder="<?php echo $tf['placeholder']; ?>">
                        </div>
                        <span class="tag-warn" id="<?php echo $tf['id']; ?>-warning">⚠️ Maximum 5 items allowed.</span>
                        <input type="hidden" name="<?php echo $tf['id']; ?>" id="<?php echo $tf['id']; ?>-hidden" value="<?php echo htmlspecialchars($val); ?>">
                    </div>
                    <?php endforeach; ?>

                    <!-- Review Funnel Quick Highlight Chips (editable / hideable) -->
                    <div class="form-group">
                        <label class="form-label" for="show_highlight_chips">
                            <span>Review page highlight chips</span>
                            <span class="help-hint" id="highlight_chips-count">0/10</span>
                        </label>
                        <select class="form-control" id="show_highlight_chips" name="show_highlight_chips" style="margin-bottom:0.5rem;">
                            <option value="1" <?php echo !empty($aiReviewInfo['show_highlight_chips']) ? 'selected' : ''; ?>>Show highlight chips on review page</option>
                            <option value="0" <?php echo empty($aiReviewInfo['show_highlight_chips']) ? 'selected' : ''; ?>>Hide highlight chips</option>
                        </select>
                        <div id="highlight-chips-editor" style="<?php echo empty($aiReviewInfo['show_highlight_chips']) ? 'display:none;' : ''; ?>">
                            <div class="tags-wrap" id="highlight_chips-tags-container">
                                <div class="tags-list" id="highlight_chips-tags-list"></div>
                                <input type="text" class="tag-input" id="highlight_chips-input" placeholder="Great service, Good value (use comma)">
                            </div>
                            <span class="tag-warn" id="highlight_chips-warning">⚠️ Maximum 10 chips allowed.</span>
                        </div>
                        <input type="hidden" name="highlight_chips" id="highlight_chips-hidden" value="<?php echo htmlspecialchars(implode(',', (array)($aiReviewInfo['highlight_chips'] ?? []))); ?>">
                    </div>

                    <!-- Custom Description -->
                    <div class="form-group">
                        <label class="form-label" for="description">
                            <span>Business description &amp; atmosphere</span>
                        </label>
                        <textarea class="form-control" id="description" name="description" placeholder="Family-run cafe with a quiet terrace" style="height:85px;"><?php echo htmlspecialchars($business['description'] ?? ''); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="default-lang-trigger">Review language</label>
                        <!-- Searchable Combobox for Default Language -->
                        <div class="combobox-container" id="default-lang-combobox">
                            <input type="hidden" name="language" id="selected-language-input" value="<?php echo htmlspecialchars($aiReviewInfo['language'] ?? 'English'); ?>">
                            
                            <button type="button" class="combobox-trigger" id="default-lang-trigger" aria-haspopup="listbox" aria-expanded="false">
                                <span id="default-lang-label">
                                    <?php echo htmlspecialchars(AILanguages::getLabel($aiReviewInfo['language'] ?? 'English')); ?>
                                </span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="color:var(--rx-text-secondary);">
                                    <polyline points="6 9 12 15 18 9"></polyline>
                                </svg>
                            </button>

                            <div class="combobox-dropdown" id="default-lang-dropdown">
                                <div class="combobox-search-wrap">
                                    <svg class="combobox-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                        <circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                    </svg>
                                    <input type="text" class="combobox-search-input" id="default-lang-search" placeholder="Search language (e.g., Hindi, Marathi, Bengali, Tamil, English)..." autocomplete="off">
                                </div>
                                <div class="combobox-options-list" id="default-lang-options" role="listbox">
                                    <?php foreach ($allLanguagesGrouped as $groupName => $langs): ?>
                                        <div class="combobox-group-title"><?php echo htmlspecialchars($groupName); ?></div>
                                        <?php foreach ($langs as $key => $meta): 
                                            $isSelected = ($aiReviewInfo['language'] === $key);
                                        ?>
                                            <div class="combobox-option <?php echo $isSelected ? 'selected' : ''; ?>" 
                                                 role="option" 
                                                 data-value="<?php echo htmlspecialchars($key); ?>"
                                                 data-search="<?php echo strtolower(htmlspecialchars($key . ' ' . $meta['name'] . ' ' . $meta['native'] . ' ' . ($meta['script'] ?? ''))); ?>"
                                                 aria-selected="<?php echo $isSelected ? 'true' : 'false'; ?>">
                                                <span><?php echo htmlspecialchars($meta['name']); ?></span>
                                                <span class="combobox-option-native"><?php echo htmlspecialchars($meta['native']); ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php endforeach; ?>
                                </div>
                                <div class="combobox-empty" id="default-lang-empty">No matching languages found.</div>
                            </div>
                        </div>
                    </div>

                    <!-- ── REVIEWER LANGUAGE SELECTION TOGGLE & MULTI-SELECT ── -->
                    <div class="reviewer-lang-box wide">
                        <div class="reviewer-lang-header">
                            <div class="reviewer-lang-info">
                                <h3>
                                    <span>Allow reviewers to choose their language</span>
                                </h3>
                            </div>
                            <label class="switch-toggle" title="Toggle reviewer language choice">
                                <input type="checkbox" aria-label="Allow reviewers to choose their language" name="allow_customer_lang" id="allow_customer_lang" value="1" <?php echo !empty($aiReviewInfo['allow_customer_lang']) ? 'checked' : ''; ?>>
                                <span class="switch-slider"></span>
                            </label>
                        </div>

                        <div class="reviewer-langs-selector <?php echo !empty($aiReviewInfo['allow_customer_lang']) ? 'active' : ''; ?>" id="reviewer-langs-selector">
                            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.4rem;">
                                <label class="form-label" style="margin:0;">
                                    <span>Languages Offered to Reviewers</span>
                                    <span class="help-hint" id="customer-langs-count">Select 2 to 5 languages</span>
                                </label>
                            </div>

                            <input type="hidden" name="customer_languages" id="customer-languages-hidden" value="<?php echo htmlspecialchars(implode(',', (array)($aiReviewInfo['customer_languages'] ?? ['English', 'Hindi']))); ?>">

                            <div class="lang-chips-grid" id="customer-lang-chips">
                                <?php
                                $selectedCustomerLangs = (array)($aiReviewInfo['customer_languages'] ?? ['English', 'Hindi']);
                                foreach ($allLanguagesFlat as $key => $meta):
                                    $isChosen = in_array($key, $selectedCustomerLangs);
                                ?>
                                    <div class="lang-choice-chip <?php echo $isChosen ? 'selected' : ''; ?>" data-lang="<?php echo htmlspecialchars($key); ?>">
                                        <span class="chip-check">✓</span>
                                        <span><?php echo htmlspecialchars($meta['name']); ?></span>
                                        <small style="opacity:0.75; font-weight:normal;">(<?php echo htmlspecialchars($meta['native']); ?>)</small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                        <div class="form-group">
                            <label class="form-label" for="length">
                                <span>Target review length (50–600 characters)</span>
                            </label>
                            <input class="form-control" type="number" id="length" name="length" min="50" max="600" step="1" value="<?php echo htmlspecialchars($aiReviewInfo['length'] ?? 200); ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="use_emojis">
                                <span>Emojis in review drafts</span>
                            </label>
                            <select class="form-control" id="use_emojis" name="use_emojis">
                                <option value="1" <?php echo ($aiReviewInfo['use_emojis'] ?? true) ? 'selected' : ''; ?>>Enable Natural Emojis (1-2 per review)</option>
                                <option value="0" <?php echo (!($aiReviewInfo['use_emojis'] ?? true)) ? 'selected' : ''; ?>>Disable Emojis (Plain text only)</option>
                            </select>
                        </div>
                    </div>
                        <div class="save-row"><button class="owner-button" type="submit">Apply changes</button></div>
                    </section>
                </form>
            </div>
        </main>
    </div>
    <script>
        const settingsForm = document.getElementById('unified-settings-form');
        document.getElementById('update-map').addEventListener('click', async function () {
            const link = document.getElementById('map-link');
            const message = document.getElementById('map-message');
            if (!link.reportValidity()) return;
            const data = new FormData();
            data.set('action', 'update_map');
            data.set('csrf_token', settingsForm.elements.csrf_token.value);
            data.set('custom_review_link', link.value);
            this.disabled = true;
            message.textContent = '';
            try {
                const response = await fetch(settingsForm.action, {
                    method: 'POST', body: data, headers: { Accept: 'application/json' }
                });
                const result = await response.json();
                message.classList.toggle('failed', !result.success);
                message.textContent = result.message;
            } catch {
                message.classList.add('failed');
                message.textContent = 'Could not update the link. Refresh and try again.';
            } finally {
                this.disabled = false;
            }
        });
        // Tag input manager system
        function initTags(inputId, listId, hiddenId, countId, warnId, max) {
            const input = document.getElementById(inputId),
                  list = document.getElementById(listId),
                  hidden = document.getElementById(hiddenId),
                  countEl = document.getElementById(countId),
                  warnEl = document.getElementById(warnId);
            if (!input || !list || !hidden) return;
            let tags = hidden.value ? hidden.value.split(',').map(t => t.trim()).filter(Boolean) : [];

            function render() {
                list.innerHTML = tags.map((t, i) => `<div class="tag-chip"><span>${escapeHTML(t)}</span><span class="tag-x" data-i="${i}">&times;</span></div>`).join('');
                hidden.value = tags.join(',');
                if (countEl) countEl.textContent = `${tags.length}/${max}`;
                if (tags.length >= max) {
                    input.style.display = 'none';
                    if (warnEl) warnEl.style.display = 'block';
                } else {
                    input.style.display = '';
                    if (warnEl) warnEl.style.display = 'none';
                }
            }

            function escapeHTML(str) {
                const p = document.createElement('p');
                p.textContent = str;
                return p.innerHTML;
            }

            input.addEventListener('keydown', function(e) {
                if (e.key === 'Enter' || e.key === ',') {
                    e.preventDefault();
                    addTag(this.value.trim());
                } else if (e.key === 'Backspace' && !this.value && tags.length) {
                    tags.pop();
                    render();
                }
            });
            input.addEventListener('blur', function() {
                if (this.value.trim()) addTag(this.value.trim());
            });
            list.addEventListener('click', function(e) {
                if (e.target.classList.contains('tag-x')) {
                    tags.splice(parseInt(e.target.dataset.i), 1);
                    render();
                }
            });

            function addTag(v) {
                const items = v.split(',').map(t => t.trim()).filter(Boolean);
                let added = false;
                items.forEach(item => {
                    if (tags.length < max && !tags.some(t => t.toLowerCase() === item.toLowerCase())) {
                        tags.push(item);
                        added = true;
                    }
                });
                if (added || items.length > 1) {
                    input.value = '';
                    render();
                }
            }
            render();
        }

        document.addEventListener('DOMContentLoaded', function() {
            initTags('keywords-input', 'keywords-tags-list', 'keywords-hidden', 'keywords-count', 'keywords-warning', 5);
            initTags('highlight_chips-input', 'highlight_chips-tags-list', 'highlight_chips-hidden', 'highlight_chips-count', 'highlight_chips-warning', 10);
            const chipsToggle = document.getElementById('show_highlight_chips');
            const chipsEditor = document.getElementById('highlight-chips-editor');
            if (chipsToggle && chipsEditor) {
                chipsToggle.addEventListener('change', function() {
                    chipsEditor.style.display = this.value === '1' ? '' : 'none';
                });
            }
            initTags('products-input', 'products-tags-list', 'products-hidden', 'products-count', 'products-warning', 5);
            initTags('staff-input', 'staff-tags-list', 'staff-hidden', 'staff-count', 'staff-warning', 5);
        });

        // ═══════════════════════════════════════════
        // SEARCHABLE LANGUAGE COMBOBOX (SINGLE SELECT)
        // ═══════════════════════════════════════════
        (function initCombobox() {
            const container = document.getElementById('default-lang-combobox');
            const trigger = document.getElementById('default-lang-trigger');
            const label = document.getElementById('default-lang-label');
            const hiddenInput = document.getElementById('selected-language-input');
            const searchInput = document.getElementById('default-lang-search');
            const options = document.querySelectorAll('#default-lang-options .combobox-option');
            const emptyNotice = document.getElementById('default-lang-empty');

            if (!container || !trigger) return;

            function toggleDropdown(open) {
                const isOpen = open !== undefined ? open : !container.classList.contains('open');
                container.classList.toggle('open', isOpen);
                trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                if (isOpen) {
                    searchInput.value = '';
                    filterOptions('');
                    setTimeout(() => searchInput.focus(), 50);
                }
            }

            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                toggleDropdown();
            });

            document.addEventListener('click', function(e) {
                if (!container.contains(e.target)) {
                    toggleDropdown(false);
                }
            });

            function filterOptions(query) {
                const q = query.trim().toLowerCase();
                let visibleCount = 0;
                let currentGroup = null;

                document.querySelectorAll('#default-lang-options .combobox-group-title').forEach(title => {
                    title.style.display = 'none';
                });

                options.forEach(opt => {
                    const searchData = opt.getAttribute('data-search') || '';
                    const match = !q || searchData.includes(q);
                    opt.style.display = match ? 'flex' : 'none';
                    if (match) {
                        visibleCount++;
                        // Show previous group title
                        let prev = opt.previousElementSibling;
                        while (prev) {
                            if (prev.classList.contains('combobox-group-title')) {
                                prev.style.display = 'block';
                                break;
                            }
                            prev = prev.previousElementSibling;
                        }
                    }
                });

                if (emptyNotice) {
                    emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
                }
            }

            searchInput.addEventListener('input', function() {
                filterOptions(this.value);
            });

            options.forEach(opt => {
                opt.addEventListener('click', function() {
                    const val = this.getAttribute('data-value');
                    const text = this.querySelector('span:first-child').textContent.trim();
                    const nativeText = this.querySelector('.combobox-option-native').textContent.trim();
                    
                    hiddenInput.value = val;
                    label.textContent = text === nativeText ? text : `${text} (${nativeText})`;

                    options.forEach(o => o.classList.remove('selected'));
                    this.classList.add('selected');

                    toggleDropdown(false);

                    // If customer languages toggle is on, also ensure selected default is highlighted
                    highlightCustomerLangChip(val);
                });
            });
        })();

        // ═══════════════════════════════════════════
        // REVIEWER LANGUAGE MULTI-CHOICE TOGGLE & CHIPS
        // ═══════════════════════════════════════════
        const allowLangSwitch = document.getElementById('allow_customer_lang');
        const reviewerLangsSelector = document.getElementById('reviewer-langs-selector');
        const customerLangsHidden = document.getElementById('customer-languages-hidden');
        const customerChips = document.querySelectorAll('#customer-lang-chips .lang-choice-chip');
        const countNotice = document.getElementById('customer-langs-count');

        if (allowLangSwitch && reviewerLangsSelector) {
            allowLangSwitch.addEventListener('change', function() {
                if (this.checked) {
                    reviewerLangsSelector.classList.add('active');
                } else {
                    reviewerLangsSelector.classList.remove('active');
                }
            });
        }

        let selectedCustomerLangs = customerLangsHidden.value 
            ? customerLangsHidden.value.split(',').map(s => s.trim()).filter(Boolean)
            : ['English', 'Hindi'];

        function updateCustomerLangsHidden() {
            customerLangsHidden.value = selectedCustomerLangs.join(',');
            if (countNotice) {
                countNotice.textContent = `${selectedCustomerLangs.length}/5 selected`;
            }
        }

        function highlightCustomerLangChip(lang) {
            if (!selectedCustomerLangs.includes(lang) && selectedCustomerLangs.length < 5) {
                selectedCustomerLangs.push(lang);
                customerChips.forEach(chip => {
                    if (chip.getAttribute('data-lang') === lang) {
                        chip.classList.add('selected');
                    }
                });
                updateCustomerLangsHidden();
            }
        }

        customerChips.forEach(chip => {
            chip.addEventListener('click', function() {
                const lang = this.getAttribute('data-lang');
                if (selectedCustomerLangs.includes(lang)) {
                    if (selectedCustomerLangs.length > 1) { // keep at least 1
                        selectedCustomerLangs = selectedCustomerLangs.filter(l => l !== lang);
                        this.classList.remove('selected');
                    }
                } else {
                    if (selectedCustomerLangs.length < 5) {
                        selectedCustomerLangs.push(lang);
                        this.classList.add('selected');
                    }
                }
                updateCustomerLangsHidden();
            });
        });
        updateCustomerLangsHidden();

    </script>
</body>
</html>