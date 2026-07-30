<?php

declare(strict_types=1);

/**
 * First-Visit Google reCAPTCHA v3 for Zen Cart
 *
 * @author Melanie Prough
 * @copyright Copyright 2026 Melanie Prough
 * @license https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @version 1.0.0
 */

if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

$fvrcError = '';
$fvrcIsConfigured = (
    isset($firstVisitRecaptchaSiteKey, $firstVisitRecaptchaSecretKey)
    && $firstVisitRecaptchaSiteKey !== ''
    && $firstVisitRecaptchaSecretKey !== ''
    && $firstVisitRecaptchaSiteKey !== 'ENTER_V3_SITE_KEY_HERE'
    && $firstVisitRecaptchaSecretKey !== 'ENTER_V3_SECRET_KEY_HERE'
);

if (fvrc_session_has_passed()) {
    fvrc_redirect_to_stored_uri();
}

if (!$fvrcIsConfigured) {
    error_log('First-visit reCAPTCHA v3 is enabled but no matching v3 key pair is configured.');
    header('HTTP/1.1 503 Service Unavailable');
    $fvrcError = 'The security check is temporarily unavailable.';
} elseif (
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    && ($_GET['action'] ?? '') === 'verify'
) {
    $token = trim((string)($_POST['g-recaptcha-response'] ?? ''));

    if ($token === '') {
        $fvrcError = 'Google did not return a verification token. Please try again.';
    } else {
        try {
            $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
            $host = preg_replace('/:\d+$/', '', $host) ?? '';

            $response = fvrc_verify_token(
                $firstVisitRecaptchaSecretKey,
                $token,
                (string)($_SERVER['REMOTE_ADDR'] ?? '')
            );
            $validationErrors = fvrc_validate_response($response, $host);

            if ($validationErrors === []) {
                session_regenerate_id(true);
                $_SESSION['fvrc_v3_passed_at'] = time();
                fvrc_redirect_to_stored_uri();
            }

            error_log(
                sprintf(
                    'First-visit reCAPTCHA v3 failed from %s; score=%s; errors=%s',
                    (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
                    var_export($response['score'] ?? null, true),
                    implode(',', $validationErrors)
                )
            );
            header('HTTP/1.1 403 Forbidden');
            $fvrcError = 'The security check could not verify this visit. Please try again.';
        } catch (\Throwable $exception) {
            error_log('First-visit reCAPTCHA v3 exception: ' . $exception->getMessage());
            header('HTTP/1.1 503 Service Unavailable');
            $fvrcError = 'The security check is temporarily unavailable.';
        }
    }
}

$breadcrumb->add('Security check');
