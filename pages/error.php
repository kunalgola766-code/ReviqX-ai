<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Error | Reviqx AI</title>
    <meta name="robots" content="noindex, nofollow">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/uploads/img/icon.jpeg">
    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/assets/css/style.css">
    <style>
        .error-layout {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 80vh;
            text-align: center;
        }
        .error-card {
            max-width: 500px;
            margin: auto;
            border-color: rgba(239, 68, 68, 0.3);
        }
        .error-title {
            color: var(--danger-color);
            margin-bottom: 1rem;
        }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<?php
$isDbDown = empty($GLOBALS['db']);
$errorTitle = $isDbDown ? 'Service Temporarily Unavailable' : 'System Notice';
$errorDesc = $isDbDown 
    ? 'We are temporarily unable to connect to the database service. Please try again in a few moments or contact support.'
    : 'A temporary issue occurred while loading this page. Please return to your dashboard or refresh the page.';
$btnText = $isDbDown ? 'Retry Connection' : 'Return to Dashboard';
$btnLink = $isDbDown ? 'index.php' : 'index.php?route=business/dashboard';
?>
<body>
    <div class="app-container error-layout">
        <div class="glass-card error-card animate-fade">
            <h2 class="error-title"><?php echo htmlspecialchars($errorTitle); ?></h2>
            <p style="color: var(--text-secondary); margin: 1rem 0 2rem;">
                <?php echo $errorDesc; ?>
            </p>
            <a href="<?php echo $btnLink; ?>" class="btn-outline"><?php echo htmlspecialchars($btnText); ?></a>
        </div>
    </div>
</body>
</html>
