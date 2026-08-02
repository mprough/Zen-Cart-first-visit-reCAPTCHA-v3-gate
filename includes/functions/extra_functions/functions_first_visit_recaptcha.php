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

function fvrc_session_has_passed(): bool
{
    if (empty($_SESSION['fvrc_v3_passed_at'])) {
        return false;
    }

    $passedAt = (int)$_SESSION['fvrc_v3_passed_at'];
    $ttl = defined('FVRC_SESSION_TTL') ? (int)FVRC_SESSION_TTL : 0;

    if ($ttl > 0 && ($passedAt + $ttl) < time()) {
        unset($_SESSION['fvrc_v3_passed_at']);
        return false;
    }

    return true;
}

function fvrc_is_exempt_path(string $requestPath): bool
{
    $exemptPaths = defined('FVRC_EXEMPT_PATHS') && is_array(FVRC_EXEMPT_PATHS)
        ? FVRC_EXEMPT_PATHS
        : [];

    foreach ($exemptPaths as $exemptPath) {
        $exemptPath = (string)$exemptPath;
        if ($exemptPath === '') {
            continue;
        }

        if (str_ends_with($exemptPath, '/')) {
            if (str_starts_with($requestPath, $exemptPath)) {
                return true;
            }
        } elseif ($requestPath === $exemptPath) {
            return true;
        }
    }

    return false;
}

function fvrc_is_trusted_crawler_pair(): bool
{
    $trustedPairs = defined('FVRC_TRUSTED_CRAWLER_PAIRS')
        && is_array(FVRC_TRUSTED_CRAWLER_PAIRS)
        ? FVRC_TRUSTED_CRAWLER_PAIRS
        : [];

    $remoteIp = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');

    foreach ($trustedPairs as $trustedPair) {
        if (!is_array($trustedPair)) {
            continue;
        }

        $trustedIp = trim((string)($trustedPair['ip'] ?? ''));
        $userAgentRegex = (string)($trustedPair['userAgentRegex'] ?? '');

        if (
            $trustedIp !== ''
            && $userAgentRegex !== ''
            && hash_equals($trustedIp, $remoteIp)
            && @preg_match($userAgentRegex, $userAgent) === 1
        ) {
            return true;
        }
    }

    return false;
}

function fvrc_request_is_exempt(string $currentPageBase): bool
{
    if (!defined('FVRC_ENABLED') || FVRC_ENABLED !== true || fvrc_session_has_passed()) {
        return true;
    }

    $exemptPages = defined('FVRC_EXEMPT_PAGES') && is_array(FVRC_EXEMPT_PAGES)
        ? FVRC_EXEMPT_PAGES
        : [];
    if (in_array($currentPageBase, $exemptPages, true)) {
        return true;
    }

    $requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?? '/');
    if (fvrc_is_exempt_path($requestPath)) {
        return true;
    }

    if (fvrc_is_trusted_crawler_pair()) {
        return true;
    }

    if (
        defined('FVRC_EXEMPT_CRAWLERS')
        && FVRC_EXEMPT_CRAWLERS === true
        && defined('FVRC_CRAWLER_USER_AGENT_REGEX')
        && FVRC_CRAWLER_USER_AGENT_REGEX !== ''
    ) {
        $userAgent = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
        if (@preg_match(FVRC_CRAWLER_USER_AGENT_REGEX, $userAgent) === 1) {
            return true;
        }
    }

    return false;
}

function fvrc_safe_return_uri(string $requestUri): string
{
    if (
        $requestUri === ''
        || strlen($requestUri) > 2048
        || $requestUri[0] !== '/'
        || str_starts_with($requestUri, '//')
        || preg_match('/[\x00-\x1F\x7F]/', $requestUri) === 1
    ) {
        return '/';
    }

    return $requestUri;
}

function fvrc_redirect_to_stored_uri(): never
{
    $returnUri = fvrc_safe_return_uri((string)($_SESSION['fvrc_return_uri'] ?? '/'));
    unset($_SESSION['fvrc_return_uri']);

    header('Location: ' . $returnUri, true, 303);
    exit;
}

/**
 * Submit a token directly to Google's verification endpoint.
 *
 * @return array<string, mixed>
 */
function fvrc_verify_token(string $secret, string $token, string $remoteIp): array
{
    $postFields = http_build_query(
        [
            'secret' => $secret,
            'response' => $token,
            'remoteip' => $remoteIp,
        ],
        '',
        '&',
        PHP_QUERY_RFC3986
    );

    $rawResponse = false;

    if (function_exists('curl_version')) {
        $curl = curl_init(FVRC_VERIFY_URL);
        if ($curl === false) {
            throw new \RuntimeException('Unable to initialize cURL.');
        }

        curl_setopt_array(
            $curl,
            [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => (int)FVRC_HTTP_TIMEOUT,
                CURLOPT_TIMEOUT => (int)FVRC_HTTP_TIMEOUT,
                CURLOPT_HTTPHEADER => [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Accept: application/json',
                ],
            ]
        );

        $rawResponse = curl_exec($curl);
        $curlError = curl_error($curl);
        $httpStatus = (int)curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($rawResponse === false) {
            throw new \RuntimeException('Google verification connection failed: ' . $curlError);
        }
        if ($httpStatus !== 200) {
            throw new \RuntimeException('Google verification returned HTTP ' . $httpStatus . '.');
        }
    } elseif (filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", [
                    'Content-Type: application/x-www-form-urlencoded',
                    'Accept: application/json',
                    'Content-Length: ' . strlen($postFields),
                ]),
                'content' => $postFields,
                'timeout' => (int)FVRC_HTTP_TIMEOUT,
                'ignore_errors' => true,
            ],
        ]);
        $rawResponse = @file_get_contents(FVRC_VERIFY_URL, false, $context);

        if ($rawResponse === false) {
            throw new \RuntimeException('Google verification connection failed.');
        }
    } else {
        throw new \RuntimeException('Neither cURL nor allow_url_fopen is available.');
    }

    try {
        $decoded = json_decode($rawResponse, true, 32, JSON_THROW_ON_ERROR);
    } catch (\JsonException $exception) {
        throw new \RuntimeException(
            'Google verification returned invalid JSON.',
            0,
            $exception
        );
    }

    if (!is_array($decoded)) {
        throw new \RuntimeException('Google verification returned an invalid response.');
    }

    return $decoded;
}

/**
 * Apply all required reCAPTCHA v3 response checks.
 *
 * @param array<string, mixed> $response
 * @return string[] Validation errors; an empty array means approval.
 */
function fvrc_validate_response(array $response, string $expectedHost): array
{
    $errors = [];

    if (($response['success'] ?? false) !== true) {
        $googleErrors = $response['error-codes'] ?? ['verification-failed'];
        if (!is_array($googleErrors)) {
            $googleErrors = ['verification-failed'];
        }
        foreach ($googleErrors as $googleError) {
            $errors[] = (string)$googleError;
        }
    }

    $actualHost = strtolower((string)($response['hostname'] ?? ''));
    if ($actualHost === '' || !hash_equals(strtolower($expectedHost), $actualHost)) {
        $errors[] = 'hostname-mismatch';
    }

    if (!hash_equals((string)FVRC_ACTION, (string)($response['action'] ?? ''))) {
        $errors[] = 'action-mismatch';
    }

    $score = filter_var($response['score'] ?? null, FILTER_VALIDATE_FLOAT);
    if ($score === false || $score < (float)FVRC_SCORE_THRESHOLD) {
        $errors[] = 'score-threshold-not-met';
    }

    $challengeTimestamp = strtotime((string)($response['challenge_ts'] ?? ''));
    if (
        $challengeTimestamp === false
        || $challengeTimestamp > (time() + 30)
        || (time() - $challengeTimestamp) > (int)FVRC_CHALLENGE_TIMEOUT
    ) {
        $errors[] = 'challenge-timeout';
    }

    return array_values(array_unique($errors));
}
