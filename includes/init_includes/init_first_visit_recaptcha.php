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

if (IS_ADMIN_FLAG === true || !isset($_SESSION)) {
    return;
}

$fvrcCurrentPage = (string)($current_page_base ?? ($_GET['main_page'] ?? FILENAME_DEFAULT));

if (fvrc_request_is_exempt($fvrcCurrentPage)) {
    unset($fvrcCurrentPage);
    return;
}

$fvrcMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($fvrcMethod, ['GET', 'HEAD'], true)) {
    error_log(
        sprintf(
            'First-visit reCAPTCHA rejected initial %s request for page %s from %s',
            $fvrcMethod,
            $fvrcCurrentPage,
            (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown')
        )
    );
    header('HTTP/1.1 403 Forbidden');
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Initial request could not be verified.';
    exit;
}

$_SESSION['fvrc_return_uri'] = fvrc_safe_return_uri((string)($_SERVER['REQUEST_URI'] ?? '/'));

unset($fvrcCurrentPage, $fvrcMethod);
zen_redirect(zen_href_link(FVRC_PAGE, '', 'SSL'));
