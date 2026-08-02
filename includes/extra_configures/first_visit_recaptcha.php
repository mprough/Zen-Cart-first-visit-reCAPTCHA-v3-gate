<?php

declare(strict_types=1);

/**
 * First-Visit Google reCAPTCHA v3 for Zen Cart
 *
 * @author Melanie Prough
 * @copyright Copyright 2026 Melanie Prough
 * @license https://www.gnu.org/licenses/old-licenses/gpl-2.0.html GNU GPL v2
 * @version 1.0.0
 *
 * First-visit reCAPTCHA v3 configuration.
 * Use a reCAPTCHA v3 key pair.
 */
define('FVRC_ENABLED', true);
define('FVRC_PAGE', 'first_visit_recaptcha');
define('FVRC_ACTION', 'first_visit');
define('FVRC_SCORE_THRESHOLD', 0.50);
define('FVRC_CHALLENGE_TIMEOUT', 120);
define('FVRC_VERIFY_URL', 'https://www.google.com/recaptcha/api/siteverify');
define('FVRC_HTTP_TIMEOUT', 8);

// 0 keeps approval for the lifetime of the current Zen Cart session.
// Use a number of seconds to require a fresh check after that interval.
define('FVRC_SESSION_TTL', 0);

// IMPORTANT: Keep this true on a public store so recognized search crawlers can
// reach and index catalog pages. The exemption matches User-Agent text, which
// can be spoofed; use a server/firewall crawler-verification system if stronger
// validation is required. Do not set this to false merely to make the gate
// stricter, because doing so can prevent legitimate search-engine crawling.
define('FVRC_EXEMPT_CRAWLERS', true);
define(
    'FVRC_CRAWLER_USER_AGENT_REGEX',
    '~(?:Googlebot|Google-InspectionTool|bingbot|DuckDuckBot|Applebot|Slurp)~i'
);

// Trusted crawler pairs require BOTH the exact source IP and a matching
// User-Agent. This is safer than exempting every request from the server IP or
// trusting the crawler name alone. Update the IP if the sitemap service moves.
define('FVRC_TRUSTED_CRAWLER_PAIRS', [
    [
        'ip' => '67.43.13.48',
        'userAgentRegex' => '~(?:XML Sitemaps Generator|XML-Sitemaps/1\.0)~i',
    ],
]);

// Add Zen Cart main_page values used by callbacks, APIs, webhooks, health
// checks, or payment returns that must never be sent through a browser gate.
define('FVRC_EXEMPT_PAGES', [
    FVRC_PAGE,
    'ajax',
    'checkout_process',
    'checkout_payment',
    'checkout_confirmation',
    'checkout_success',
    'ipn_main_handler',
    'notify',
]);

// Trusted standalone endpoints that cannot complete browser reCAPTCHA, such
// as shipping integrations, payment handlers, APIs, and webhooks. Use exact
// root-relative paths; do not include the domain, query string, or action.
// An exemption bypasses only this gate. Each endpoint must still authenticate
// requests and enforce its own authorization.
define('FVRC_EXEMPT_PATHS', [
    '/ipn_main_handler.php',
    '/robots.txt',
    '/sitemap.xml',
    '/webship-zen-cart.php', // XPS Ship: actions such as ?action=getOrder
]);

// Create one v3 key pair per hostname in Google's reCAPTCHA console.
$firstVisitRecaptchaKeys = [
    [
        'domain' => 'www.example.com',
        'siteKey' => 'ENTER_V3_SITE_KEY_HERE',
        'secretKey' => 'ENTER_V3_SECRET_KEY_HERE',
    ],
    // [
    //     'domain' => 'example.com',
    //     'siteKey' => 'ENTER_V3_SITE_KEY_HERE',
    //     'secretKey' => 'ENTER_V3_SECRET_KEY_HERE',
    // ],
];

$firstVisitRecaptchaSiteKey = '';
$firstVisitRecaptchaSecretKey = '';

$firstVisitRecaptchaHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$firstVisitRecaptchaHost = preg_replace('/:\d+$/', '', $firstVisitRecaptchaHost) ?? '';

foreach ($firstVisitRecaptchaKeys as $firstVisitRecaptchaKey) {
    $configuredDomain = strtolower(trim((string)($firstVisitRecaptchaKey['domain'] ?? '')));
    if ($configuredDomain === '' || $configuredDomain !== $firstVisitRecaptchaHost) {
        continue;
    }

    $firstVisitRecaptchaSiteKey = trim((string)($firstVisitRecaptchaKey['siteKey'] ?? ''));
    $firstVisitRecaptchaSecretKey = trim((string)($firstVisitRecaptchaKey['secretKey'] ?? ''));
    break;
}

unset(
    $configuredDomain,
    $firstVisitRecaptchaHost,
    $firstVisitRecaptchaKey,
    $firstVisitRecaptchaKeys
);
