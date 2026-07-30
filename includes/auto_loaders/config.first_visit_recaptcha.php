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

// Runs after Zen Cart has initialized the session, sanitized the request,
// selected the template, and initialized its observer system.
$autoLoadConfig[200][] = [
    'autoType' => 'init_script',
    'loadFile' => 'init_first_visit_recaptcha.php',
];
