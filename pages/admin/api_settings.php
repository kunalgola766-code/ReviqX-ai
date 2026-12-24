<?php
require_once __DIR__ . '/../../modules/auth/auth.php';
SuperAdminAccess::requirePage();

/**
 * api_settings.php
 * Administrative API configuration panel.
 */

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    redirect('/?route=login');
}

global $config;
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Csrf::validateRequest()) {
        $error = 'Security check failed: invalid CSRF token. Please refresh the page.';
    } else {
    $placesKey = isset($_POST['google_places_api_key']) ? trim($_POST['google_places_api_key']) : '';
    $mapsKey = isset($_POST['google_maps_api_key']) ? trim($_POST['google_maps_api_key']) : '';
    $oauthClientId = isset($_POST['google_oauth_client_id']) ? trim($_POST['google_oauth_client_id']) : '';
    $oauthClientSecret = isset($_POST['google_oauth_client_secret']) ? trim($_POST['google_oauth_client_secret']) : '';
    $oauthScopes = isset($_POST['google_oauth_scopes']) ? trim($_POST['google_oauth_scopes']) : '';
    $activeAI = isset($_POST['active_provider']) ? trim($_POST['active_provider']) : 'openai';
    
    $geminiKey = isset($_POST['gemini_api_key']) ? trim($_POST['gemini_api_key']) : '';
    $openaiKey = isset($_POST['openai_api_key']) ? trim($_POST['openai_api_key']) : '';
    $claudeKey = isset($_POST['claude_api_key']) ? trim($_POST['claude_api_key']) : '';
    $openrouterKey = isset($_POST['openrouter_api_key']) ? trim($_POST['openrouter_api_key']) : '';
    
    $geminiModel = isset($_POST['gemini_api_model']) && !empty($_POST['gemini_api_model']) && $_POST['gemini_api_model'] !== 'gemini-2.5-flash' ? trim($_POST['gemini_api_model']) : 'gemini-3.8-flash';
    $openaiModel = isset($_POST['openai_api_model']) ? trim($_POST['openai_api_model']) : 'gpt-4o-mini';
    $claudeModel = isset($_POST['claude_api_model']) ? trim($_POST['claude_api_model']) : 'claude-3-5-sonnet-20241022';
    $openrouterModel = isset($_POST['openrouter_api_model']) ? trim($_POST['openrouter_api_model']) : 'openai/gpt-4o-mini';

    $localPath = __DIR__ . '/../../config.local.php';
    $existingSettings = [];
    if (file_exists($localPath)) {
        $existingSettings = include $localPath;
        if (!is_array($existingSettings)) { $existingSettings = []; }
    }

    $localSettings = [
        'google' => [
            'places_api_key' => $placesKey,
            'maps_api_key' => $mapsKey,
            'oauth_client_id' => $oauthClientId,
            'oauth_client_secret' => $oauthClientSecret,
            'oauth_scopes' => $oauthScopes
        ],
        'ai' => [
            'active_provider' => $activeAI,
            'providers' => [
                'gemini' => ['api_key' => $geminiKey, 'model' => $geminiModel],
                'openai' => ['api_key' => $openaiKey, 'model' => $openaiModel],
                'claude' => ['api_key' => $claudeKey, 'model' => $claudeModel],
                'openrouter' => ['api_key' => $openrouterKey, 'model' => $openrouterModel]
            ]
        ]
    ];

    $mergedSettings = array_replace_recursive($existingSettings, $localSettings);

    try {
        $phpCode = "<?php
\n/**\n * Auto-generated local configuration overrides.\n */\nreturn " . var_export($mergedSettings, true) . ";\n";
        if (file_put_contents($localPath, $phpCode) !== false) {
            $success = 'API configurations updated successfully!';
            $config = array_replace_recursive($config, $localSettings);
        } else {
            $error = 'Failed to write configurations file. Check folder permissions.';
        }
    } catch (Exception $e) {
        $error = 'Error writing config: ' . $e->getMessage();
    }
    }
}

// Status checks
$isPlacesActive = !empty($config['google']['places_api_key']) && $config['google']['places_api_key'] !== 'YOUR_PLACES_API_KEY';
$isMapsActive = !empty($config['google']['maps_api_key']) && $config['google']['maps_api_key'] !== 'YOUR_MAPS_API_KEY';
$isOAuthActive = !empty($config['google']['oauth_client_id']) && $config['google']['oauth_client_id'] !== 'YOUR_GOOGLE_CLIENT_ID' && !empty($config['google']['oauth_client_secret']) && $config['google']['oauth_client_secret'] !== 'YOUR_GOOGLE_CLIENT_SECRET';

$activeProvider = !empty($config['ai']['active_provider']) ? $config['ai']['active_provider'] : 'openai';
$geminiActive = !empty($config['ai']['providers']['gemini']['api_key']);
$openaiActive = !empty($config['ai']['providers']['openai']['api_key']);
$claudeActive = !empty($config['ai']['providers']['claude']['api_key']);
$openrouterActive = !empty($config['ai']['providers']['openrouter']['api_key']);

$isAiActive = false;
if ($activeProvider === 'gemini') $isAiActive = $geminiActive;
elseif ($activeProvider === 'openai') $isAiActive = $openaiActive;
elseif ($activeProvider === 'claude') $isAiActive = $claudeActive;
elseif ($activeProvider === 'openrouter') $isAiActive = $openrouterActive;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>API Settings | Admin Console</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        :root {
            --green-50: var(--rx-cloud-white);
            --green-100: var(--rx-ice-blue);
            --green-200: var(--rx-ice-blue);
            --green-500: var(--rx-deep-blue);
            --green-600: var(--rx-deep-blue);
            --green-700: var(--rx-deep-blue);
            --green-800: var(--rx-deep-blue);
            --green-gradient: linear-gradient(135deg, rgb(52, 168, 83) 0%, rgb(45, 146, 72) 100%);
            --amber-50: #FFFBEB;
            --amber-100: #FEF9C3;
            --amber-200: #FDE68A;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-200: #FECACA;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --red-700: #991B1B;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
            --blue-400: var(--rx-steel-blue);
            --blue-500: var(--rx-steel-blue);
            --blue-600: var(--rx-steel-blue);
            --blue-700: var(--rx-deep-blue);
            --gray-50: var(--rx-cloud-white);
            --gray-100: var(--rx-cloud-white);
            --gray-200: var(--rx-border);
            --gray-300: var(--rx-border);
            --gray-400: var(--rx-text-secondary);
            --gray-500: var(--rx-text-secondary);
            --gray-700: var(--rx-deep-blue);
            --gray-900: var(--rx-navy);
            --white: var(--rx-white);
            --shadow-sm: 0 1px 3px rgba(0,0,0,0.04);
            --shadow-md: 0 6px 20px rgba(0,0,0,0.07);
            --radius-sm: 10px;
            --radius-md: 14px;
            --radius-lg: 16px;
            --radius-full: 999px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--rx-font-body);
            background: var(--gray-50);
            color: var(--gray-900);
            font-size: 14px;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }

        .layout-container { display: flex; min-height: 100vh; }

        .main-content {
            flex: 1;
            padding: 2rem 2.5rem;
            width: 100%;
            overflow-x: hidden;
        }

        @media (max-width: 768px) { .main-content { padding: 1.25rem; } }

        /* ── Page Header Banner ── */
        .page-header-banner {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            box-shadow: 0 2px 8px rgba(52,168,83,0.08);
        }

        .header-banner-left {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .header-banner-icon {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: var(--green-gradient);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 12px rgba(52,168,83,0.25);
        }

        .header-banner-info h1 {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--gray-900);
            letter-spacing: -0.02em;
            line-height: 1.2;
        }

        .header-banner-info .header-subtitle {
            font-size: 0.8rem;
            color: var(--green-700);
            font-weight: 500;
            margin-top: 0.15rem;
        }

        /* ── Alerts ── */
        .alert {
            padding: 1rem 1.25rem;
            border-radius: var(--radius-md);
            margin-bottom: 1.25rem;
            font-size: 0.85rem;
            font-weight: 500;
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            line-height: 1.5;
        }
        .alert-icon { flex-shrink: 0; margin-top: 1px; }
        .alert-content { flex: 1; }
        .alert-title { font-weight: 700; font-size: 0.875rem; margin-bottom: 0.15rem; }
        .alert-success { background: var(--green-50); border: 1px solid var(--green-200); border-left: 4px solid var(--green-500); color: var(--green-800); }
        .alert-success .alert-title { color: var(--green-700); }
        .alert-error { background: var(--red-50); border: 1px solid var(--red-200); border-left: 4px solid var(--red-500); color: var(--red-700); }
        .alert-error .alert-title { color: var(--red-600); }

        /* ── Card ── */
        .card {
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-lg);
            padding: 1.75rem;
            box-shadow: var(--shadow-sm);
        }

        .card h2 {
            font-size: 1rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            margin-bottom: 0.2rem;
        }

        .card .card-subtitle {
            font-size: 0.78rem;
            color: var(--gray-400);
            margin-bottom: 1.5rem;
        }

        /* ── Status Grid ── */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.75rem;
            margin-bottom: 1.75rem;
        }

        @media (max-width: 700px) { .status-grid { grid-template-columns: repeat(2, 1fr); } }

        .status-card {
            background: var(--gray-50);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            padding: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .status-card .status-label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--gray-500);
        }

        .status-badge {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: var(--radius-full);
            display: inline-block;
            width: fit-content;
            letter-spacing: 0.04em;
        }
        .status-badge.active {
            background: var(--green-100);
            color: var(--green-700);
            border: 1px solid var(--green-200);
        }
        .status-badge.inactive {
            background: var(--red-50);
            color: var(--red-600);
            border: 1px solid var(--red-200);
        }

        /* ── Form Elements ── */
        .form-group {
            margin-bottom: 1rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .form-label {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-700);
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.85rem;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.85rem;
            color: var(--gray-900);
            background: var(--white);
            outline: none;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control:focus {
            border-color: var(--green-500);
            box-shadow: 0 0 0 3px rgba(52,168,83,0.1);
        }
        .form-control[readonly] {
            background: var(--gray-50);
            color: var(--gray-500);
            cursor: pointer;
        }

        select.form-control {
            cursor: pointer;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' fill='%236B7280' viewBox='0 0 16 16'%3E%3Cpath d='M8 11L3 6h10z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 0.85rem center;
            padding-right: 2.25rem;
        }

        .form-hint {
            font-size: 0.72rem;
            color: var(--gray-400);
            margin-top: 0.25rem;
            line-height: 1.4;
        }

        /* ── Section Title ── */
        .section-title {
            font-size: 0.9rem;
            font-weight: 700;
            color: var(--green-700);
            border-bottom: 1px solid var(--green-100);
            padding-bottom: 0.5rem;
            margin-bottom: 1rem;
            margin-top: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .section-title:first-of-type { margin-top: 0; }

        /* ── Info Box ── */
        .info-box {
            background: var(--blue-50);
            border: 1px solid var(--blue-100);
            border-left: 4px solid var(--blue-500);
            border-radius: var(--radius-sm);
            padding: 0.85rem 1rem;
            font-size: 0.78rem;
            line-height: 1.5;
            color: var(--blue-700);
            margin-bottom: 1.25rem;
        }

        .info-box strong {
            color: var(--blue-600);
            display: block;
            margin-bottom: 0.3rem;
            font-size: 0.8rem;
        }

        /* ── Buttons ── */
        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            padding: 0.65rem 1.3rem;
            font-size: 0.85rem;
            font-weight: 600;
            border-radius: var(--radius-sm);
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.2s ease;
            border: none;
            font-family: inherit;
        }

        .btn-primary {
            background: var(--green-gradient);
            color: var(--rx-white);
        }
        .btn-primary:hover {
            box-shadow: 0 4px 14px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        .btn-full { width: 100%; margin-top: 1rem; }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.35s ease both; }

        /* ── Tabs Header (SaaS Pill Bar) ── */
        .tabs-header {
            display: inline-flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.35rem;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: 14px;
            padding: 0.35rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
            max-width: 100%;
        }

        .tab-link {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.56rem 1.05rem;
            color: var(--gray-500);
            font-weight: 600;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.16s ease;
            font-size: 0.84rem;
            white-space: nowrap;
        }

        .tab-link:hover {
            color: var(--green-700);
            background: var(--green-50);
        }
        .tab-link.active {
            background: var(--green-gradient);
            color: var(--rx-white);
            font-weight: 700;
            box-shadow: 0 4px 12px rgba(52, 168, 83, 0.24);
        }

        /* ── Inline Simple Google API Test Row ── */
        .api-inline-row {
            display: flex;
            gap: 0.5rem;
            align-items: center;
            flex-wrap: wrap;
        }
        .api-inline-row .ai-input-wrapper {
            flex: 1;
            min-width: 240px;
        }
        .btn-simple-test {
            background: var(--green-50);
            border: 1px solid var(--green-200);
            color: var(--green-800);
            font-size: 0.77rem;
            font-weight: 700;
            padding: 0.56rem 0.9rem;
            border-radius: var(--radius-sm);
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-family: inherit;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .btn-simple-test:hover:not(:disabled) {
            background: var(--green-100);
            border-color: var(--green-500);
        }
        .btn-simple-test:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .api-inline-status {
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 0.3rem;
            min-height: 18px;
        }
        .spin-icon { animation: spin 1s linear infinite; }
        @keyframes spin { 100% { transform: rotate(360deg); } }

        /* ── Modern AI Provider SaaS Styles ── */
        .ai-overview-banner {
            background: linear-gradient(135deg, var(--rx-cloud-white) 0%, var(--rx-cloud-white) 100%);
            border: 1px solid var(--rx-ice-blue);
            border-left: 4px solid var(--green-500);
            border-radius: var(--radius-sm);
            padding: 1rem 1.25rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
        }
        .ai-overview-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 4px 10px rgba(16, 185, 129, 0.25);
        }
        .ai-routing-control {
            background: var(--rx-white);
            border: 1.5px solid var(--gray-200);
            border-radius: var(--radius-md);
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--shadow-sm);
        }
        .ai-provider-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(340px, 1fr));
            gap: 1.25rem;
            margin-top: 1rem;
        }
        @media (max-width: 768px) {
            .ai-provider-grid { grid-template-columns: 1fr; }
        }
        .ai-card {
            background: var(--rx-white);
            border: 1.5px solid var(--gray-200);
            border-radius: 14px;
            padding: 1.35rem;
            position: relative;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.03);
            transition: all 0.2s ease;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .ai-card:hover {
            border-color: var(--gray-300);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.06);
            transform: translateY(-2px);
        }
        .ai-card.featured-card {
            border-color: var(--rx-deep-blue);
            background: linear-gradient(180deg, var(--rx-cloud-white) 0%, var(--rx-white) 100%);
            box-shadow: 0 4px 16px rgba(16, 185, 129, 0.08);
        }
        .ai-card.active-engine {
            border-color: var(--green-500);
            box-shadow: 0 0 0 2px rgba(52, 168, 83, 0.15), 0 6px 18px rgba(0, 0, 0, 0.05);
        }
        .ai-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.15rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid var(--gray-100);
        }
        .ai-brand-group {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .ai-brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
            font-weight: 800;
        }
        .ai-brand-icon.openai {
            background: var(--rx-deep-blue);
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(16, 163, 127, 0.25);
        }
        .ai-brand-icon.gemini {
            background: var(--rx-steel-blue);
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(66, 133, 244, 0.25);
        }
        .ai-brand-icon.claude {
            background: #D97706;
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(217, 119, 6, 0.25);
        }
        .ai-brand-icon.openrouter {
            background: var(--rx-steel-blue);
            color: var(--rx-white);
            box-shadow: 0 2px 8px rgba(99, 102, 241, 0.25);
        }
        .ai-brand-title {
            font-size: 0.96rem;
            font-weight: 800;
            color: var(--gray-900);
            line-height: 1.25;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .ai-brand-subtitle {
            font-size: 0.73rem;
            color: var(--gray-500);
            margin-top: 0.15rem;
        }
        .ai-recommended-tag {
            background: linear-gradient(135deg, var(--rx-deep-blue) 0%, var(--rx-deep-blue) 100%);
            color: var(--rx-white);
            font-size: 0.64rem;
            font-weight: 800;
            padding: 0.2rem 0.55rem;
            border-radius: 99px;
            letter-spacing: 0.04em;
            text-transform: uppercase;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .ai-status-pill {
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.2rem 0.55rem;
            border-radius: 99px;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            white-space: nowrap;
        }
        .ai-status-pill.configured {
            background: var(--rx-ice-blue);
            color: var(--rx-deep-blue);
            border: 1px solid var(--rx-ice-blue);
        }
        .ai-status-pill.unconfigured {
            background: var(--rx-cloud-white);
            color: var(--rx-text-secondary);
            border: 1px solid var(--rx-border);
        }
        .ai-input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }
        .ai-input-wrapper input {
            padding-right: 2.75rem;
            font-family: monospace;
            font-size: 0.84rem;
        }
        .ai-toggle-key-btn {
            position: absolute;
            right: 0.5rem;
            background: transparent;
            border: none;
            color: var(--gray-400);
            cursor: pointer;
            padding: 0.35rem;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: color 0.15s, background-color 0.15s;
        }
        .ai-toggle-key-btn:hover {
            color: var(--gray-700);
            background: var(--gray-100);
        }
        .model-pills-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-top: 0.45rem;
        }
        .model-pill-btn {
            font-size: 0.7rem;
            font-family: inherit;
            padding: 0.2rem 0.55rem;
            background: var(--gray-100);
            color: var(--gray-700);
            border: 1px solid var(--gray-200);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.15s;
            font-weight: 500;
        }
        .model-pill-btn:hover {
            background: var(--green-50);
            border-color: var(--green-500);
            color: var(--green-800);
        }
        .ai-card-footer {
            margin-top: 1.25rem;
            padding-top: 0.85rem;
            border-top: 1px solid var(--gray-100);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .btn-test-ai-conn {
            background: var(--rx-white);
            border: 1.5px solid var(--gray-200);
            color: var(--gray-700);
            font-size: 0.78rem;
            font-weight: 600;
            padding: 0.42rem 0.85rem;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.15s;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            font-family: inherit;
        }
        .btn-test-ai-conn:hover:not(:disabled) {
            background: var(--green-50);
            border-color: var(--green-500);
            color: var(--green-700);
        }
        .btn-test-ai-conn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="layout-container">
        <?php
include __DIR__ . '/sidebar.php'; ?>

        <main class="main-content">

            <!-- ═══════ PAGE HEADER BANNER ═══════ -->
            <div class="page-header-banner animate-fade">
                <div class="header-banner-left">
                    <div class="header-banner-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    </div>
                    <div class="header-banner-info">
                        <h1>API Settings</h1>
                        <p class="header-subtitle">Manage platform APIs, Google Cloud integration, and AI parameters.</p>
                    </div>
                </div>
            </div>

            <!-- ═══════ TABS HEADER ═══════ -->
            <div class="tabs-header animate-fade">
                <a href="index.php?route=admin/api-settings" class="tab-link active">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                    API Settings
                </a>
                <a href="index.php?route=admin/api-monitor" class="tab-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                    API Monitor
                </a>
                <a href="index.php?route=admin/api-monitor&tab=top-accounts" class="tab-link">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    Top Google Business Accounts
                </a>
            </div>

            <!-- ═══════ ALERTS ═══════ -->
            <?php
if (!empty($success)): ?>
                <div class="alert alert-success animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Success</p>
                        <p><?php
echo htmlspecialchars($success); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <?php
if (!empty($error)): ?>
                <div class="alert alert-error animate-fade">
                    <div class="alert-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div class="alert-content">
                        <p class="alert-title">Error</p>
                        <p><?php
echo htmlspecialchars($error); ?></p>
                    </div>
                </div>
            <?php
endif; ?>

            <!-- ═══════ MAIN CARD ═══════ -->
            <div class="card animate-fade">
                <h2>API Credentials Settings</h2>
                <p class="card-subtitle">Configure third-party services and AI engine parameters.</p>

                <!-- ── Status Grid ── -->
                <div class="status-grid">
                    <div class="status-card">
                        <span class="status-label">Places API</span>
                        <span class="status-badge <?php
echo $isPlacesActive ? 'active' : 'inactive'; ?>"><?php
echo $isPlacesActive ? '● Active' : '○ Inactive'; ?></span>
                    </div>
                    <div class="status-card">
                        <span class="status-label">Maps JS API</span>
                        <span class="status-badge <?php
echo $isMapsActive ? 'active' : 'inactive'; ?>"><?php
echo $isMapsActive ? '● Active' : '○ Inactive'; ?></span>
                    </div>
                    <div class="status-card">
                        <span class="status-label">Google OAuth</span>
                        <span class="status-badge <?php
echo $isOAuthActive ? 'active' : 'inactive'; ?>"><?php
echo $isOAuthActive ? '● Active' : '○ Inactive'; ?></span>
                    </div>
                    <div class="status-card">
                        <span class="status-label">AI Engine (<?php
echo ucfirst($activeProvider); ?>)</span>
                        <span class="status-badge <?php
echo $isAiActive ? 'active' : 'inactive'; ?>"><?php
echo $isAiActive ? '● Active' : '○ Inactive'; ?></span>
                    </div>
                </div>

                <!-- Client-side Config Tab Buttons -->
                <div style="display: flex; gap: 1rem; border-bottom: 2px solid var(--gray-100); margin-bottom: 1.5rem; padding-bottom: 2px;">
                    <button type="button" class="tab-btn active" onclick="switchConfigTab('google')" id="tab-google" style="background: none; border: none; padding: 0.5rem 1rem; font-weight: 700; font-family: inherit; font-size: 0.88rem; cursor: pointer; color: var(--green-600); border-bottom: 3px solid var(--green-500); transition: all 0.2s;">
                        Google Services &amp; OAuth
                    </button>
                    <button type="button" class="tab-btn" onclick="switchConfigTab('ai')" id="tab-ai" style="background: none; border: none; padding: 0.5rem 1rem; font-weight: 600; font-family: inherit; font-size: 0.88rem; cursor: pointer; color: var(--gray-400); border-bottom: 3px solid transparent; transition: all 0.2s;">
                        AI Provider Settings
                    </button>
                </div>

                <form method="POST" action="index.php?route=admin/api-settings">
                    <?php
echo Csrf::inputField(); ?>

                    <!-- Google Services Section -->
                    <div id="section-google" class="config-section">
                        <div class="section-title">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                            Google APIs &amp; OAuth Configuration
                        </div>

                        <div class="info-box">
                            <strong>Required Google Cloud Console APIs</strong>
                            • My Business Account Management API<br>
                            • My Business Business Information API<br>
                            • Google Business Profile API<br>
                            • Business Profile Performance API<br>
                            • Places API (search autocomplete)
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="google_places_api_key">Google Places API Key</label>
                            <div class="api-inline-row">
                                <div class="ai-input-wrapper">
                                    <input class="form-control" type="password" id="google_places_api_key" name="google_places_api_key" value="<?php
echo htmlspecialchars($config['google']['places_api_key'] ?? ''); ?>" placeholder="Places API Key">
                                    <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('google_places_api_key', this)" title="Show/Hide API Key">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <button type="button" class="btn-simple-test" id="btn-test-places_classic" onclick="testInlineGoogleAPI('places_classic')">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    Test Places API
                                </button>
                                <button type="button" class="btn-simple-test" id="btn-test-places_new" onclick="testInlineGoogleAPI('places_new')">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    Test Places (New)
                                </button>
                            </div>
                            <div class="api-inline-status" id="status-places_classic"></div>
                            <div class="api-inline-status" id="status-places_new" style="display:none;"></div>
                            <p class="form-hint">Used to search establishments and fetch address information.</p>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="google_maps_api_key">Google Maps Javascript API Key</label>
                            <div class="api-inline-row">
                                <div class="ai-input-wrapper">
                                    <input class="form-control" type="password" id="google_maps_api_key" name="google_maps_api_key" value="<?php
echo htmlspecialchars($config['google']['maps_api_key'] ?? ''); ?>" placeholder="Maps JS API Key">
                                    <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('google_maps_api_key', this)" title="Show/Hide API Key">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </button>
                                </div>
                                <button type="button" class="btn-simple-test" id="btn-test-maps_js" onclick="testInlineGoogleAPI('maps_js')">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    Test Maps API
                                </button>
                            </div>
                            <div class="api-inline-status" id="status-maps_js"></div>
                            <p class="form-hint">Used client-side to render interactive maps in profile pages.</p>
                        </div>

                        <div class="form-group" style="margin-top: 1.5rem;">
                            <label class="form-label" for="google_oauth_client_id">Google OAuth Client ID</label>
                            <div class="api-inline-row">
                                <input class="form-control" style="flex:1;min-width:240px;" type="text" id="google_oauth_client_id" name="google_oauth_client_id" value="<?php
echo htmlspecialchars($config['google']['oauth_client_id'] ?? ''); ?>" placeholder="Google Client ID">
                                <button type="button" class="btn-simple-test" id="btn-test-oauth_credentials" onclick="testInlineGoogleAPI('oauth_credentials')">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                    Test OAuth API
                                </button>
                            </div>
                            <div class="api-inline-status" id="status-oauth_credentials"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="google_oauth_client_secret">Google OAuth Client Secret</label>
                            <div class="ai-input-wrapper">
                                <input class="form-control" type="password" id="google_oauth_client_secret" name="google_oauth_client_secret" value="<?php
echo htmlspecialchars($config['google']['oauth_client_secret'] ?? ''); ?>" placeholder="Google Client Secret">
                                <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('google_oauth_client_secret', this)" title="Show/Hide Client Secret">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </button>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Google Business Profile OAuth APIs</label>
                            <div class="api-inline-row">
                                <button type="button" class="btn-simple-test" id="btn-test-account_management" onclick="testInlineGoogleAPI('account_management')">
                                    Test Account Mgmt API
                                </button>
                                <button type="button" class="btn-simple-test" id="btn-test-business_information" onclick="testInlineGoogleAPI('business_information')">
                                    Test Business Info API
                                </button>
                                <button type="button" class="btn-simple-test" id="btn-test-business_performance" onclick="testInlineGoogleAPI('business_performance')">
                                    Test Performance API
                                </button>
                            </div>
                            <div class="api-inline-status" id="status-account_management" style="display:none;"></div>
                            <div class="api-inline-status" id="status-business_information" style="display:none;"></div>
                            <div class="api-inline-status" id="status-business_performance" style="display:none;"></div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="google_oauth_scopes">OAuth Scopes</label>
                            <input class="form-control" type="text" id="google_oauth_scopes" name="google_oauth_scopes" value="<?php
echo htmlspecialchars($config['google']['oauth_scopes'] ?? 'openid email profile https://www.googleapis.com/auth/business.manage'); ?>">
                            <p class="form-hint">Space-separated scopes for user info and business profile management.</p>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Authorized Redirect URI</label>
                            <input class="form-control" type="text" readonly value="<?php
echo htmlspecialchars(AuthController::getRedirectUri()); ?>" onclick="this.select();navigator.clipboard.writeText(this.value)">
                            <p class="form-hint">Click to copy — configure this in Google Cloud Console Credentials.</p>
                        </div>
                    </div>

                    <!-- AI Engine Section -->
                    <div id="section-ai" class="config-section" style="display: none;">
                        <div class="section-title">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
                            AI Engines &amp; Multi-Model Provider Configuration
                        </div>

                        <!-- Overview Banner -->
                        <div class="ai-overview-banner">
                            <div class="ai-overview-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                            </div>
                            <div style="flex: 1;">
                                <div style="font-weight: 700; color: var(--gray-900); font-size: 0.88rem; margin-bottom: 0.2rem;">
                                    Intelligent Multi-Provider Routing Architecture
                                </div>
                                <div style="font-size: 0.78rem; color: var(--gray-600); line-height: 1.45;">
                                    Reviqx AI routes automated review generation, sentiment classification, and Google review replies through your configured AI models. <strong>ChatGPT (OpenAI)</strong> is recommended as the primary engine for high emotional resonance and maximum customer conversion.
                                </div>
                            </div>
                        </div>

                        <!-- Active Routing Engine Selector -->
                        <div class="ai-routing-control">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.6rem; flex-wrap: wrap; gap: 0.5rem;">
                                <label class="form-label" for="active_provider" style="font-weight: 800; font-size: 0.88rem; color: var(--gray-900); margin: 0;">
                                    Active AI Routing Engine
                                </label>
                                <span class="ai-recommended-tag">
                                    <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                                    ChatGPT Recommended
                                </span>
                            </div>
                            <select class="form-control" id="active_provider" name="active_provider" onchange="highlightActiveCard(this.value)" style="border: 2px solid var(--green-200); font-weight: 700; font-size: 0.9rem; padding: 0.65rem 0.9rem;">
                                <option value="openai" <?php
echo ($activeProvider === 'openai') ? 'selected' : ''; ?>>★ OpenAI ChatGPT (Recommended Engine — Best Response Quality &amp; Precision)</option>
                                <option value="gemini" <?php
echo ($activeProvider === 'gemini') ? 'selected' : ''; ?>>Google Gemini (Fast Flash Engine — Generous Token Limits)</option>
                                <option value="claude" <?php
echo ($activeProvider === 'claude') ? 'selected' : ''; ?>>Anthropic Claude (High Nuance &amp; Natural Tone)</option>
                                <option value="openrouter" <?php
echo ($activeProvider === 'openrouter') ? 'selected' : ''; ?>>OpenRouter API (Multi-Model Routing Gateway)</option>
                            </select>
                            <p class="form-hint" style="margin-top: 0.4rem;">Select which provider Reviqx AI uses across business accounts.</p>
                        </div>

                        <!-- Visual Grid of Provider Configuration Cards -->
                        <div class="ai-provider-grid">
                            
                            <!-- OpenAI ChatGPT Card (Featured & Recommended) -->
                            <div class="ai-card featured-card <?php
echo ($activeProvider === 'openai') ? 'active-engine' : ''; ?>" id="card-provider-openai">
                                <div>
                                    <div class="ai-card-header">
                                        <div class="ai-brand-group">
                                            <div class="ai-brand-icon openai">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M8 12h8"/><path d="M12 8v8"/></svg>
                                            </div>
                                            <div>
                                                <div class="ai-brand-title">
                                                    OpenAI ChatGPT
                                                    <span class="ai-recommended-tag">★ Recommended</span>
                                                </div>
                                                <div class="ai-brand-subtitle">Industry standard for authentic review generation</div>
                                            </div>
                                        </div>
                                        <span class="ai-status-pill <?php
echo $openaiActive ? 'configured' : 'unconfigured'; ?>">
                                            <?php
echo $openaiActive ? '● Configured' : '○ Not Configured'; ?>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="openai_api_key">API Secret Key</label>
                                        <div class="ai-input-wrapper">
                                            <input class="form-control" type="password" id="openai_api_key" name="openai_api_key" value="<?php
echo htmlspecialchars($config['ai']['providers']['openai']['api_key'] ?? ''); ?>" placeholder="sk-proj-...">
                                            <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('openai_api_key', this)" title="Show/Hide API Key">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </button>
                                        </div>
                                        <p class="form-hint">Obtain from <a href="https://platform.openai.com/api-keys" target="_blank" rel="noopener" style="color: var(--green-600); text-decoration: underline;">OpenAI API Platform</a>.</p>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0.5rem;">
                                        <label class="form-label" for="openai_api_model">Default OpenAI Model</label>
                                        <select class="form-control" id="openai_api_model" name="openai_api_model">
                                            <option value="gpt-4o-mini" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4o-mini') ? 'selected' : ''; ?>>GPT-4o Mini (Recommended — Fast, Smart &amp; Cost-Effective)</option>
                                            <option value="gpt-4o" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4o') ? 'selected' : ''; ?>>GPT-4o (Omni Flagship — High Intelligence)</option>
                                            <option value="gpt-4.1" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4.1') ? 'selected' : ''; ?>>GPT-4.1 (Next-Gen Flagship)</option>
                                            <option value="gpt-4.1-mini" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4.1-mini') ? 'selected' : ''; ?>>GPT-4.1 Mini (High-Speed Next-Gen)</option>
                                            <option value="gpt-4.1-nano" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4.1-nano') ? 'selected' : ''; ?>>GPT-4.1 Nano (Ultra Lightweight)</option>
                                            <option value="gpt-4-turbo" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-4-turbo') ? 'selected' : ''; ?>>GPT-4 Turbo</option>
                                            <option value="gpt-3.5-turbo" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'gpt-3.5-turbo') ? 'selected' : ''; ?>>GPT-3.5 Turbo</option>
                                            <option value="o3-mini" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'o3-mini') ? 'selected' : ''; ?>>o3 Mini (High-Precision Reasoning)</option>
                                            <option value="o3" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'o3') ? 'selected' : ''; ?>>o3 (Full Reasoning)</option>
                                            <option value="o4-mini" <?php
echo (($config['ai']['providers']['openai']['model'] ?? '') === 'o4-mini') ? 'selected' : ''; ?>>o4 Mini (Next-Gen Reasoning)</option>
                                        </select>
                                        <div class="model-pills-container">
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openai_api_model', 'gpt-4o-mini')">gpt-4o-mini</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openai_api_model', 'gpt-4o')">gpt-4o</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openai_api_model', 'gpt-4.1-mini')">gpt-4.1-mini</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openai_api_model', 'gpt-4.1')">gpt-4.1</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openai_api_model', 'o3-mini')">o3-mini</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="ai-card-footer">
                                    <button type="button" class="btn-test-ai-conn" id="btn-test-openai" onclick="testAdminAi('openai')">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        Test OpenAI Connection
                                    </button>
                                    <div id="status-openai" style="font-size: 0.72rem; font-weight: 600;"></div>
                                </div>
                            </div>

                            <!-- Google Gemini Card -->
                            <div class="ai-card <?php
echo ($activeProvider === 'gemini') ? 'active-engine' : ''; ?>" id="card-provider-gemini">
                                <div>
                                    <div class="ai-card-header">
                                        <div class="ai-brand-group">
                                            <div class="ai-brand-icon gemini">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15 8.5 22 9.5 17 14.5 18.5 21.5 12 18 5.5 21.5 7 14.5 2 9.5 9 8.5 12 2"/></svg>
                                            </div>
                                            <div>
                                                <div class="ai-brand-title">Google Gemini</div>
                                                <div class="ai-brand-subtitle">High-throughput Google AI Studio ecosystem</div>
                                            </div>
                                        </div>
                                        <span class="ai-status-pill <?php
echo $geminiActive ? 'configured' : 'unconfigured'; ?>">
                                            <?php
echo $geminiActive ? '● Configured' : '○ Not Configured'; ?>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="gemini_api_key">API Secret Key</label>
                                        <div class="ai-input-wrapper">
                                            <input class="form-control" type="password" id="gemini_api_key" name="gemini_api_key" value="<?php
echo htmlspecialchars($config['ai']['providers']['gemini']['api_key'] ?? ''); ?>" placeholder="AIzaSy...">
                                            <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('gemini_api_key', this)" title="Show/Hide API Key">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </button>
                                        </div>
                                        <p class="form-hint">Obtain from <a href="https://aistudio.google.com/app/apikey" target="_blank" rel="noopener" style="color: var(--green-600); text-decoration: underline;">Google AI Studio</a>.</p>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0.5rem;">
                                        <label class="form-label" for="gemini_api_model">Default Gemini Model</label>
                                        <select class="form-control" id="gemini_api_model" name="gemini_api_model">
                                            <option value="gemini-3.8-flash" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? 'gemini-3.8-flash') === 'gemini-3.8-flash') ? 'selected' : ''; ?>>Gemini 3.8 Flash (Latest &amp; Recommended Flash Engine)</option>
                                            <option value="gemini-3.6-flash" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? '') === 'gemini-3.6-flash') ? 'selected' : ''; ?>>Gemini 3.6 Flash</option>
                                            <option value="gemini-3.5-flash-lite" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? '') === 'gemini-3.5-flash-lite') ? 'selected' : ''; ?>>Gemini 3.5 Flash-Lite</option>
                                            <option value="gemini-3.1-flash-lite" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? '') === 'gemini-3.1-flash-lite') ? 'selected' : ''; ?>>Gemini 3.1 Flash-Lite</option>
                                            <option value="gemini-3.1-pro-preview" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? '') === 'gemini-3.1-pro-preview') ? 'selected' : ''; ?>>Gemini 3.1 Pro (Preview — Complex Reasoning)</option>
                                            <option value="gemini-3-flash-preview" <?php
echo (($config['ai']['providers']['gemini']['model'] ?? '') === 'gemini-3-flash-preview') ? 'selected' : ''; ?>>Gemini 3 Flash (Preview)</option>
                                        </select>
                                        <div class="model-pills-container">
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('gemini_api_model', 'gemini-3.8-flash')">gemini-3.8-flash</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('gemini_api_model', 'gemini-3.6-flash')">gemini-3.6-flash</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('gemini_api_model', 'gemini-3.5-flash-lite')">gemini-3.5-flash-lite</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('gemini_api_model', 'gemini-3.1-flash-lite')">gemini-3.1-flash-lite</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('gemini_api_model', 'gemini-3.1-pro-preview')">gemini-3.1-pro</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="ai-card-footer">
                                    <button type="button" class="btn-test-ai-conn" id="btn-test-gemini" onclick="testAdminAi('gemini')">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        Test Gemini Connection
                                    </button>
                                    <div id="status-gemini" style="font-size: 0.72rem; font-weight: 600;"></div>
                                </div>
                            </div>

                            <!-- Anthropic Claude Card -->
                            <div class="ai-card <?php
echo ($activeProvider === 'claude') ? 'active-engine' : ''; ?>" id="card-provider-claude">
                                <div>
                                    <div class="ai-card-header">
                                        <div class="ai-brand-group">
                                            <div class="ai-brand-icon claude">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 0-4 4v12a4 4 0 0 0 8 0V6a4 4 0 0 0-4-4z"/><circle cx="12" cy="12" r="1"/></svg>
                                            </div>
                                            <div>
                                                <div class="ai-brand-title">Anthropic Claude</div>
                                                <div class="ai-brand-subtitle">Natural phrasing, strong nuance &amp; safety alignment</div>
                                            </div>
                                        </div>
                                        <span class="ai-status-pill <?php
echo $claudeActive ? 'configured' : 'unconfigured'; ?>">
                                            <?php
echo $claudeActive ? '● Configured' : '○ Not Configured'; ?>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="claude_api_key">API Secret Key</label>
                                        <div class="ai-input-wrapper">
                                            <input class="form-control" type="password" id="claude_api_key" name="claude_api_key" value="<?php
echo htmlspecialchars($config['ai']['providers']['claude']['api_key'] ?? ''); ?>" placeholder="sk-ant-...">
                                            <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('claude_api_key', this)" title="Show/Hide API Key">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </button>
                                        </div>
                                        <p class="form-hint">Obtain from <a href="https://console.anthropic.com/settings/keys" target="_blank" rel="noopener" style="color: var(--green-600); text-decoration: underline;">Anthropic Console</a>.</p>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0.5rem;">
                                        <label class="form-label" for="claude_api_model">Default Claude Model</label>
                                        <select class="form-control" id="claude_api_model" name="claude_api_model">
                                            <option value="claude-3-5-sonnet-20241022" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-3-5-sonnet-20241022') ? 'selected' : ''; ?>>Claude 3.5 Sonnet (Recommended)</option>
                                            <option value="claude-3-7-sonnet-20250219" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-3-7-sonnet-20250219') ? 'selected' : ''; ?>>Claude 3.7 Sonnet (Hybrid Reasoning)</option>
                                            <option value="claude-3-5-haiku-20241022" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-3-5-haiku-20241022') ? 'selected' : ''; ?>>Claude 3.5 Haiku (Fast &amp; Efficient)</option>
                                            <option value="claude-sonnet-4-5" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-sonnet-4-5') ? 'selected' : ''; ?>>Claude Sonnet 4.5</option>
                                            <option value="claude-opus-4-5" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-opus-4-5') ? 'selected' : ''; ?>>Claude Opus 4.5</option>
                                            <option value="claude-haiku-3-5" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-haiku-3-5') ? 'selected' : ''; ?>>Claude Haiku 3.5</option>
                                            <option value="claude-3-opus-20240229" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-3-opus-20240229') ? 'selected' : ''; ?>>Claude 3 Opus</option>
                                            <option value="claude-3-haiku-20240307" <?php
echo (($config['ai']['providers']['claude']['model'] ?? '') === 'claude-3-haiku-20240307') ? 'selected' : ''; ?>>Claude 3 Haiku</option>
                                        </select>
                                        <div class="model-pills-container">
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('claude_api_model', 'claude-3-5-sonnet-20241022')">claude-3.5-sonnet</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('claude_api_model', 'claude-3-7-sonnet-20250219')">claude-3.7-sonnet</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('claude_api_model', 'claude-3-5-haiku-20241022')">claude-3.5-haiku</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="ai-card-footer">
                                    <button type="button" class="btn-test-ai-conn" id="btn-test-claude" onclick="testAdminAi('claude')">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        Test Claude Connection
                                    </button>
                                    <div id="status-claude" style="font-size: 0.72rem; font-weight: 600;"></div>
                                </div>
                            </div>

                            <!-- OpenRouter Gateway Card -->
                            <div class="ai-card <?php
echo ($activeProvider === 'openrouter') ? 'active-engine' : ''; ?>" id="card-provider-openrouter">
                                <div>
                                    <div class="ai-card-header">
                                        <div class="ai-brand-group">
                                            <div class="ai-brand-icon openrouter">
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>
                                            </div>
                                            <div>
                                                <div class="ai-brand-title">OpenRouter Gateway</div>
                                                <div class="ai-brand-subtitle">Universal unified API across hundreds of models</div>
                                            </div>
                                        </div>
                                        <span class="ai-status-pill <?php
echo $openrouterActive ? 'configured' : 'unconfigured'; ?>">
                                            <?php
echo $openrouterActive ? '● Configured' : '○ Not Configured'; ?>
                                        </span>
                                    </div>

                                    <div class="form-group">
                                        <label class="form-label" for="openrouter_api_key">API Secret Key</label>
                                        <div class="ai-input-wrapper">
                                            <input class="form-control" type="password" id="openrouter_api_key" name="openrouter_api_key" value="<?php
echo htmlspecialchars($config['ai']['providers']['openrouter']['api_key'] ?? ''); ?>" placeholder="sk-or-v1-...">
                                            <button type="button" class="ai-toggle-key-btn" onclick="toggleAdminKeyVisibility('openrouter_api_key', this)" title="Show/Hide API Key">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                            </button>
                                        </div>
                                        <p class="form-hint">Obtain from <a href="https://openrouter.ai/keys" target="_blank" rel="noopener" style="color: var(--green-600); text-decoration: underline;">OpenRouter Console</a>.</p>
                                    </div>

                                    <div class="form-group" style="margin-bottom: 0.5rem;">
                                        <label class="form-label" for="openrouter_api_model">Routing Model String</label>
                                        <input class="form-control" type="text" id="openrouter_api_model" name="openrouter_api_model" value="<?php
echo htmlspecialchars($config['ai']['providers']['openrouter']['model'] ?? 'openai/gpt-4o-mini'); ?>" placeholder="e.g. openai/gpt-4o-mini">
                                        <div class="model-pills-container">
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openrouter_api_model', 'openai/gpt-4o-mini')">gpt-4o-mini</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openrouter_api_model', 'anthropic/claude-3.5-sonnet')">claude-3.5-sonnet</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openrouter_api_model', 'google/gemini-3.8-flash')">gemini-3.8-flash</button>
                                            <button type="button" class="model-pill-btn" onclick="setAdminModel('openrouter_api_model', 'meta-llama/llama-3.3-70b-instruct')">llama-3.3-70b</button>
                                        </div>
                                    </div>
                                </div>

                                <div class="ai-card-footer">
                                    <button type="button" class="btn-test-ai-conn" id="btn-test-openrouter" onclick="testAdminAi('openrouter')">
                                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                                        Test OpenRouter Connection
                                    </button>
                                    <div id="status-openrouter" style="font-size: 0.72rem; font-weight: 600;"></div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <button class="btn btn-primary btn-full" type="submit" style="margin-top: 1.75rem; border-radius: 10px; font-weight: 700;">Save API Configurations</button>
                </form>
            </div>

            <!-- Client-side Switch Tab & Google API Diagnostics Script -->
            <script>
            function switchConfigTab(tabName) {
                document.querySelectorAll('.config-section').forEach(sec => sec.style.display = 'none');
                document.getElementById('section-' + tabName).style.display = 'block';

                document.querySelectorAll('.tab-btn').forEach(btn => {
                    btn.classList.remove('active');
                    btn.style.color = 'var(--gray-400)';
                    btn.style.borderBottomColor = 'transparent';
                    btn.style.fontWeight = '600';
                });

                const activeBtn = document.getElementById('tab-' + tabName);
                activeBtn.classList.add('active');
                activeBtn.style.color = 'var(--green-600)';
                activeBtn.style.borderBottomColor = 'var(--green-500)';
                activeBtn.style.fontWeight = '700';
            }

            async function testInlineGoogleAPI(apiId) {
                const btn = document.getElementById('btn-test-' + apiId);
                const statusBox = document.getElementById('status-' + apiId);
                if (!btn || !statusBox) return;

                const origHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="spin-icon"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Testing...';
                statusBox.style.display = 'block';
                statusBox.innerHTML = '<span style="color: var(--gray-500);">Testing API connection...</span>';

                try {
                    const fd = new FormData();
                    fd.append('api', apiId);
                    const pKey = document.getElementById('google_places_api_key');
                    const mKey = document.getElementById('google_maps_api_key');
                    const oId  = document.getElementById('google_oauth_client_id');
                    const oSec = document.getElementById('google_oauth_client_secret');
                    if (pKey) fd.append('places_api_key', pKey.value.trim());
                    if (mKey) fd.append('maps_api_key', mKey.value.trim());
                    if (oId)  fd.append('oauth_client_id', oId.value.trim());
                    if (oSec) fd.append('oauth_client_secret', oSec.value.trim());

                    const res = await fetch('index.php?route=api/google-api-test', {
                        method: 'POST',
                        body: fd
                    });
                    const data = await res.json();

                    if (data && data.success && data.result) {
                        const st = data.result.status || 'request_failed';
                        const msg = escapeHtml(data.result.message || 'Check completed.');
                        if (st === 'working' || st === 'connected') {
                            statusBox.innerHTML = '<span style="color:var(--rx-deep-blue); background:var(--rx-ice-blue); border:1px solid var(--rx-ice-blue); padding:0.22rem 0.65rem; border-radius:99px; display:inline-block;">&#9989; ' + msg + '</span>';
                        } else if (st === 'not_configured' || st === 'no_oauth_token') {
                            statusBox.innerHTML = '<span style="color:#92400E; background:#FEF3C7; border:1px solid #FDE68A; padding:0.22rem 0.65rem; border-radius:99px; display:inline-block;">&#9888; ' + msg + '</span>';
                        } else {
                            statusBox.innerHTML = '<span style="color:#B91C1C; background:#FEE2E2; border:1px solid #FECACA; padding:0.22rem 0.65rem; border-radius:99px; display:inline-block;">&#10060; ' + msg + '</span>';
                        }
                    } else {
                        const errMsg = escapeHtml((data && data.error) ? data.error : 'Request failed.');
                        statusBox.innerHTML = '<span style="color:#B91C1C; background:#FEE2E2; border:1px solid #FECACA; padding:0.22rem 0.65rem; border-radius:99px; display:inline-block;">&#10060; ' + errMsg + '</span>';
                    }
                } catch (err) {
                    statusBox.innerHTML = '<span style="color:#B91C1C; background:#FEE2E2; border:1px solid #FECACA; padding:0.22rem 0.65rem; border-radius:99px; display:inline-block;">&#10060; Network error: ' + escapeHtml(err.message) + '</span>';
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = origHtml;
                }
            }

            function escapeHtml(text) {
                const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
                return String(text).replace(/[&<>"']/g, function(m) { return map[m]; });
            }

            function highlightActiveCard(prov) {
                document.querySelectorAll('.ai-card').forEach(c => c.classList.remove('active-engine'));
                const target = document.getElementById('card-provider-' + prov);
                if (target) {
                    target.classList.add('active-engine');
                }
            }

            function setAdminModel(fieldId, val) {
                const el = document.getElementById(fieldId);
                if (el) {
                    el.value = val;
                    el.dispatchEvent(new Event('change'));
                }
            }

            function toggleAdminKeyVisibility(inputId, btn) {
                const input = document.getElementById(inputId);
                if (!input) return;
                const isPw = input.type === 'password';
                input.type = isPw ? 'text' : 'password';
                btn.innerHTML = isPw 
                    ? '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
                    : '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
            }

            async function testAdminAi(provider) {
                const keyInput = document.getElementById(provider + '_api_key');
                const modelInput = document.getElementById(provider + '_api_model');
                const statusBox = document.getElementById('status-' + provider);
                const btn = document.getElementById('btn-test-' + provider);

                if (!keyInput || !statusBox || !btn) return;

                const apiKey = keyInput.value.trim();
                const model = modelInput ? modelInput.value.trim() : '';

                if (!apiKey) {
                    statusBox.innerHTML = '<span style="color: #DC2626; background: #FEF2F2; padding: 0.2rem 0.5rem; border-radius: 99px; border: 1px solid #FECACA;">⚠️ Enter key first</span>';
                    return;
                }

                const origBtnHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="spin-icon"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg> Testing...';
                statusBox.innerHTML = '<span style="color: var(--gray-500); font-size: 0.72rem;">Connecting...</span>';

                try {
                    const fd = new FormData();
                    fd.append('provider', provider);
                    fd.append('csrf_token', <?php
echo json_encode(Csrf::getToken()); ?>);
                    fd.append('api_key', apiKey);
                    if (model) fd.append('model', model);

                    const res = await fetch(<?php
echo json_encode(rtrim($config['app_url'], '/') . '/index.php?route=api/ai/test-connection'); ?>, {
                        method: 'POST',
                        body: fd
                    });
                    const data = await res.json();

                    if (data && data.success) {
                        const ms = data.latency_ms ? ' (' + data.latency_ms + 'ms)' : '';
                        statusBox.innerHTML = '<span style="color: var(--rx-deep-blue); background: var(--rx-ice-blue); padding: 0.2rem 0.6rem; border-radius: 99px; font-size: 0.72rem; font-weight: 700; border: 1px solid var(--rx-ice-blue);">✅ Connected' + ms + '</span>';
                    } else {
                        const errMsg = data && data.error ? data.error : 'Connection failed';
                        statusBox.innerHTML = '<span style="color: #B91C1C; background: #FEE2E2; padding: 0.2rem 0.6rem; border-radius: 99px; font-size: 0.72rem; font-weight: 700; border: 1px solid #FECACA;" title="' + escapeHtml(errMsg) + '">❌ ' + escapeHtml(errMsg.substring(0, 30)) + (errMsg.length > 30 ? '...' : '') + '</span>';
                    }
                } catch (err) {
                    statusBox.innerHTML = '<span style="color: #B91C1C; background: #FEE2E2; padding: 0.2rem 0.6rem; border-radius: 99px; font-size: 0.72rem; font-weight: 700; border: 1px solid #FECACA;">Network error</span>';
                } finally {
                    btn.disabled = false;
                    btn.innerHTML = origBtnHtml;
                }
            }

            // Automatically switch to AI tab if hash or query param is set, or if saving AI settings
            document.addEventListener('DOMContentLoaded', function() {
                const urlParams = new URLSearchParams(window.location.search);
                if (window.location.hash === '#ai' || urlParams.get('tab') === 'ai' || <?php
echo (isset($_POST['active_provider']) ? 'true' : 'false'); ?>) {
                    switchConfigTab('ai');
                }
            });
            </script>
        </main>
    </div>
</body>
</html>