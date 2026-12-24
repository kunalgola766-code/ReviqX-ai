<?php
/**
 * WebPress Pay — SDK Connection Diagnostics Test
 * 
 * Run this file in your browser or command line to test connectivity
 * between your PHP web server and the WebPress Pay gateway platform.
 */

require_once __DIR__ . '/WebPressPay.php';

// ==========================================
// 1. CONFIGURATION (Set your credentials here)
// ==========================================
$gateway_url = isset($_POST['gateway_url']) ? trim($_POST['gateway_url']) : 'https://pay.yourdomain.com';
$user_token  = isset($_POST['user_token']) ? trim($_POST['user_token']) : 'YOUR_MERCHANT_USER_TOKEN';

$run_test = isset($_POST['run_test']) || php_sapi_name() === 'cli';
$diagnostic_result = null;

if ($run_test && !empty($gateway_url)) {
    $client = new WebPressPay($user_token, $gateway_url);
    $diagnostic_result = $client->testConnection();
}

// If running in CLI Mode
if (php_sapi_name() === 'cli') {
    echo "==========================================\n";
    echo " WebPress Pay — PHP SDK Connection Tester\n";
    echo "==========================================\n";
    echo "Gateway URL : " . $gateway_url . "\n";
    echo "User Token  : " . substr($user_token, 0, 4) . "...." . substr($user_token, -4) . "\n\n";

    if ($diagnostic_result['success']) {
        echo "[SUCCESS] " . $diagnostic_result['message'] . "\n";
        echo "Response Time: " . $diagnostic_result['response_time_ms'] . " ms\n";
        echo "HTTP Status  : " . $diagnostic_result['http_code'] . "\n";
    } else {
        echo "[FAILED] " . $diagnostic_result['message'] . "\n";
        echo "HTTP Status: " . $diagnostic_result['http_code'] . "\n";
        if (!empty($diagnostic_result['details'])) {
            echo "Details:\n";
            print_r($diagnostic_result['details']);
        }
    }
    echo "==========================================\n";
    exit(0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WebPress Pay — PHP SDK Connection Tester</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; }
        .card-custom { border-radius: 16px; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.05); }
        .stat-badge { font-family: monospace; font-size: 0.85rem; }
    </style>
</head>
<body class="py-5">
<div class="container" style="max-width: 680px;">
    <div class="card card-custom bg-white p-4">
        <div class="d-flex align-items-center gap-3 mb-3">
            <div class="bg-success text-white rounded-3 p-2 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                <i class="bi bi-shield-check fs-4"></i>
            </div>
            <div>
                <h5 class="fw-bold mb-0">WebPress Pay — SDK Connection Tester</h5>
                <p class="text-muted small mb-0">Verify your PHP server connectivity to WebPress Pay</p>
            </div>
        </div>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label small fw-bold">Gateway Base URL</label>
                <input type="url" name="gateway_url" class="form-control" value="<?php echo htmlspecialchars($gateway_url); ?>" placeholder="https://pay.yourdomain.com" required>
                <small class="text-muted">The root URL where WebPress Pay is installed.</small>
            </div>

            <div class="mb-3">
                <label class="form-label small fw-bold">Merchant User Token (API Key)</label>
                <input type="text" name="user_token" class="form-control" value="<?php echo htmlspecialchars($user_token); ?>" placeholder="Enter your 32-character User Token" required>
                <small class="text-muted">From WebPress Pay Merchant Portal &rarr; API Credentials.</small>
            </div>

            <button type="submit" name="run_test" class="btn btn-success w-100 py-2 fw-bold">
                <i class="bi bi-broadcast-pin me-1"></i> Test Connection
            </button>
        </form>

        <?php if ($diagnostic_result !== null): ?>
            <hr class="my-4">
            <div class="diagnostics-panel">
                <h6 class="fw-bold mb-3"><i class="bi bi-activity me-1 text-primary"></i> Diagnostic Results</h6>

                <?php if ($diagnostic_result['success']): ?>
                    <div class="alert alert-success border-success d-flex align-items-start gap-2">
                        <i class="bi bi-check-circle-fill fs-5 mt-1 text-success"></i>
                        <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($diagnostic_result['message']); ?></div>
                            <div class="small text-muted mt-1">Your PHP application is ready to process live payments.</div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="alert alert-danger border-danger d-flex align-items-start gap-2">
                        <i class="bi bi-exclamation-triangle-fill fs-5 mt-1 text-danger"></i>
                        <div>
                            <div class="fw-bold"><?php echo htmlspecialchars($diagnostic_result['message']); ?></div>
                            <div class="small text-muted mt-1">Please check the details below to troubleshoot.</div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="bg-light rounded-3 p-3 border">
                    <div class="row g-2 small">
                        <div class="col-6">
                            <span class="text-muted">HTTP Status Code:</span>
                            <span class="badge <?php echo $diagnostic_result['http_code'] == 200 ? 'bg-success' : 'bg-secondary'; ?> ms-1">
                                <?php echo htmlspecialchars($diagnostic_result['http_code']); ?>
                            </span>
                        </div>
                        <div class="col-6 text-end">
                            <span class="text-muted">Latency:</span>
                            <span class="badge bg-light text-dark border ms-1 stat-badge">
                                <?php echo htmlspecialchars($diagnostic_result['response_time_ms']); ?> ms
                            </span>
                        </div>
                        <div class="col-12 mt-2">
                            <span class="text-muted">Target Host:</span>
                            <code class="ms-1"><?php echo htmlspecialchars(parse_url($gateway_url, PHP_URL_HOST) ?? $gateway_url); ?></code>
                        </div>
                        <div class="col-12">
                            <span class="text-muted">User Token:</span>
                            <code class="ms-1"><?php echo htmlspecialchars($diagnostic_result['details']['user_token'] ?? '****'); ?></code>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
