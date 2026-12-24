<?php
/**
 * qr_payment.php
 * Deprecated page: Prepaid QR orders are now handled inline on pages/business/qr_code.php.
 */
require_once __DIR__ . '/../../modules/auth/auth.php';
redirect('/?route=business/qr');
exit;
