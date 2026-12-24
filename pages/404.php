<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 - Page Not Found | Reviqx AI</title>
    <meta name="description" content="The page you requested could not be found. Explore Reviqx AI features, pricing, or return to the homepage.">
    <meta name="robots" content="noindex, follow">
    <!-- Favicon / Website Icon -->
    <link rel="icon" type="image/jpeg" href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/uploads/img/icon.jpeg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link rel="stylesheet" href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/assets/css/style.css">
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
            --amber-400: #FBBC05;
            --amber-600: #CA8A04;
            --red-50: #FEF2F2;
            --red-100: #FEE2E2;
            --red-500: #DC2626;
            --red-600: #B91C1C;
            --blue-50: var(--rx-cloud-white);
            --blue-100: var(--rx-ice-blue);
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
            --radius-lg: 20px;
            --radius-xl: 24px;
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
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ── Background decoration ── */
        body::before {
            content: '';
            position: fixed;
            top: -200px;
            right: -200px;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(52,168,83,0.04) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        body::after {
            content: '';
            position: fixed;
            bottom: -150px;
            left: -150px;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(52,168,83,0.03) 0%, transparent 70%);
            border-radius: 50%;
            pointer-events: none;
            z-index: 0;
        }

        .error-layout {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            width: 100%;
            position: relative;
            z-index: 1;
            padding: 2rem;
        }

        .error-card {
            width: 100%;
            max-width: 480px;
            background: var(--white);
            border: 1px solid var(--gray-200);
            border-radius: var(--radius-xl);
            padding: 3rem 2.5rem;
            box-shadow: var(--shadow-sm);
            text-align: center;
        }

        /* ── Error Icon ── */
        .error-icon {
            width: 80px;
            height: 80px;
            border-radius: 24px;
            background: var(--green-50);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            border: 1px solid var(--green-100);
        }

        /* ── Error Code ── */
        .error-code {
            font-size: 5rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            line-height: 1;
            color: var(--gray-900);
            margin-bottom: 0.5rem;
        }

        .error-code span {
            background: var(--green-gradient);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* ── Text ── */
        .error-card h2 {
            font-size: 1.15rem;
            font-weight: 700;
            color: var(--gray-900);
            letter-spacing: -0.01em;
            margin-bottom: 0.75rem;
        }

        .error-card p {
            font-size: 0.875rem;
            color: var(--gray-500);
            margin-bottom: 2rem;
            line-height: 1.6;
        }

        /* ── Button ── */
        .btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            padding: 0.7rem 1.75rem;
            background: var(--green-gradient);
            color: var(--rx-white);
            border: none;
            border-radius: var(--radius-sm);
            font-family: inherit;
            font-size: 0.9rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-primary:hover {
            box-shadow: 0 4px 16px rgba(52,168,83,0.3);
            transform: translateY(-1px);
        }

        /* ── Helpful links ── */
        .helpful-links {
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--gray-100);
            display: flex;
            gap: 1.5rem;
            justify-content: center;
        }

        .helpful-links a {
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--gray-500);
            text-decoration: none;
            transition: color 0.15s;
        }

        .helpful-links a:hover {
            color: var(--green-600);
        }

        /* ── Animations ── */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .animate-fade { animation: fadeUp 0.4s ease both; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(rtrim($config['app_url'] ?? '', '/'), ENT_QUOTES, 'UTF-8') ?>/assets/css/design-system.css">
</head>
<body>
    <div class="error-layout">
        <div class="error-card animate-fade">

            <!-- ═══════ ERROR ICON ═══════ -->
            <div class="error-icon">
                <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="var(--green-500)" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M16 16s-1.5-2-4-2-4 2-4 2"/>
                    <line x1="9" y1="9" x2="9.01" y2="9"/>
                    <line x1="15" y1="9" x2="15.01" y2="9"/>
                </svg>
            </div>

            <!-- ═══════ ERROR CODE ═══════ -->
            <div class="error-code"><span>404</span></div>

            <!-- ═══════ MESSAGE ═══════ -->
            <h2>Page Not Found</h2>
            <p>The page you are looking for doesn't exist or has been moved to a different location.</p>

            <!-- ═══════ ACTION ═══════ -->
            <a href="<?php echo htmlspecialchars($config['app_url'] ?? '/'); ?>/" class="btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                Return Home
            </a>

            <!-- ═══════ HELPFUL LINKS ═══════ -->
            <div class="helpful-links" style="flex-wrap: wrap; gap: 0.85rem;">
                <a href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/pricing/">Pricing</a>
                <a href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/vs-normal-qr/">AI vs Normal QR</a>
                <a href="<?php echo htmlspecialchars($config['app_url'] ?? ''); ?>/login/">Sign In</a>
                <?php if (isset($_SESSION['user'])): ?>
                    <?php if ($_SESSION['user']['role'] === 'admin'): ?>
                        <a href="index.php?route=admin/dashboard">Admin Dashboard</a>
                    <?php else: ?>
                        <a href="index.php?route=business/dashboard">Business Dashboard</a>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

        </div>
    </div>
</body>
</html>