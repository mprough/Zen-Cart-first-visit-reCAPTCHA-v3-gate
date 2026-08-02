# Zen Cart first-visit reCAPTCHA v3 gate

Compatibility target: Zen Cart 2.x, PHP 8.3 through PHP 8.5.

> [!WARNING]
> **Experimental software with limited testing:** This add-on has not been
> comprehensively tested across Zen Cart versions, templates, server
> configurations, payment modules, webhooks, APIs, crawlers, or accessibility
> environments. Incorrect configuration or an unforeseen compatibility problem
> could block legitimate customers, search engines, payment callbacks, shipping
> integrations, administrators, or other essential traffic. Do not install it
> directly on a production store. First test it on a complete development copy,
> verify every checkout and external integration, maintain a current backup, and
> have immediate file-level access so you can disable or remove it if the catalog
> becomes inaccessible. Use is at your own risk and without warranty.

This standalone add-on sends a new catalog session to a short reCAPTCHA v3 browser check.
After Google verifies the `first_visit` action and the score meets the configured
threshold, the result is stored in the Zen Cart session and the visitor is
returned to the exact catalog URL originally requested. Subsequent catalog
pages are not checked again during that session.

It does not use, modify, or require any reCAPTCHA v2 plugin or third-party PHP
library. Server-side verification is performed directly against Google's
`siteverify` endpoint. The complete add-on is contained in this package.

## Search-engine crawling

**Recognized search-engine crawlers bypass the reCAPTCHA gate by default.**
The supplied configuration sets:

`define('FVRC_EXEMPT_CRAWLERS', true);`

Keep this setting enabled on a public store so Google, Bing, and other listed
search engines can reach and index catalog pages. Setting it to `false` can
send legitimate crawlers to the verification page and interfere with product
and category indexing.

The exemption recognizes crawler User-Agent strings. Because any bot can claim
to be Googlebot or another crawler, this is not strong identity verification.
That spoofing limitation should be handled separately with verified crawler IP
or DNS validation at the server, firewall, or CDN level—not by disabling search
crawler access to the catalog.

### Trusted local sitemap crawler

A local or remote sitemap service can be exempted only when both its source IP
and User-Agent match. The values below are fictional examples:

- Example host: `crawler.example.net`
- Example source IP: `192.0.2.10`
- Example User-Agent: `Example Sitemap Crawler`

`192.0.2.10` is reserved for documentation and will not identify a real
server. Replace the example IP and User-Agent with the values shown in your own
server logs:

```php
define('FVRC_TRUSTED_CRAWLER_PAIRS', [
    [
        'ip' => '192.0.2.10',
        'userAgentRegex' => '~Example Sitemap Crawler~i',
    ],
]);
```

The hostname is shown only to help identify the service; the plugin currently
matches the source IP and User-Agent. Requiring both values is narrower than
exempting every request originating from the web server and safer than trusting
the crawler name alone. If either value changes, update the configuration before
the service's next crawl.

## Installation

1. Create a reCAPTCHA v3 key pair for the store domain
   [here](https://www.google.com/recaptcha/admin/create).
2. Edit:
   `/includes/extra_configures/first_visit_recaptcha.php`
3. Replace the sample domain (the `www`/non-`www` form must match the domain
   registered with Google), site key, and secret key.
4. Review the exempt page and path lists for payment, webhook, API, monitoring,
   and shipping integrations used by your store.
5. Copy the `includes` directory into the catalog root, preserving paths.
6. Test on a development copy before enabling it on a live store.

## Trusted external services

Server-to-server services cannot execute reCAPTCHA JavaScript. Their exact
endpoints must be added to the allowlists in:

`/includes/extra_configures/first_visit_recaptcha.php`

For a standalone script URL such as:

`/webship-zen-cart.php?action=getOrder`

add only its root-relative path to `FVRC_EXEMPT_PATHS`. Do not include the
domain or query string:

```php
define('FVRC_EXEMPT_PATHS', [
    '/ipn_main_handler.php',
    '/robots.txt',
    '/sitemap.xml',
    '/webship-zen-cart.php', // XPS Ship
]);
```

For a Zen Cart URL such as:

`/index.php?main_page=trusted_callback`

add only the `main_page` value to `FVRC_EXEMPT_PAGES`:

```php
define('FVRC_EXEMPT_PAGES', [
    // Existing entries...
    'trusted_callback',
]);
```

Only allow exact endpoints belonging to trusted shipping, payment, API,
webhook, monitoring, or order-management services. Allowlisting bypasses this
reCAPTCHA gate only; it does not authenticate the external service. Every
allowed endpoint must still validate its own credentials and permissions.

To disable the gate immediately, set:

`define('FVRC_ENABLED', false);`

## Uninstallation

1. Set `FVRC_ENABLED` to `false` before removing files.
2. Remove only the six plugin files listed in the **Files** section below.
3. Clear any PHP opcode cache used by the server.

The add-on creates no database tables or configuration records, so there is no
SQL to run and no database data to remove.

## License and authorship

First-Visit Google reCAPTCHA v3 for Zen Cart, version 1.0.0.

Copyright (C) 2026 Melanie Prough.

Licensed under the GNU General Public License version 2. See `LICENSE` for the
complete license text.

## Important limitations

- This reduces automated initial access; it cannot stop every bot. A bot still
  reaches PHP to receive the check page, and sophisticated bots can execute
  JavaScript or obtain acceptable scores.
- Recognized search crawlers are exempt from the gate by default to protect
  catalog indexing. This exemption relies on User-Agent matching and can be
  spoofed; stronger crawler verification belongs at the server, firewall, or
  CDN level.
- reCAPTCHA v3 requires JavaScript and communication with Google.
- Initial non-exempt POST requests are rejected with HTTP 403 because redirecting
  a POST would discard its payload. Add legitimate callback endpoints to the
  exemption list.
- Start with a score threshold of 0.5, inspect failures, then increase it only
  if legitimate visitors are not being rejected.
- The server needs cURL or `allow_url_fopen` so it can submit verification
  requests to Google over HTTPS.

## Content Security Policy

If the store uses CSP, permit the reCAPTCHA resources required by your selected
Google endpoint. Common directives include:

`script-src https://www.recaptcha.net https://www.gstatic.com`

`frame-src https://www.recaptcha.net`

`connect-src https://www.recaptcha.net`

Merge these sources into the store's existing policy; do not replace the whole
policy with the example.

## Files

- `includes/auto_loaders/config.first_visit_recaptcha.php`
- `includes/extra_configures/first_visit_recaptcha.php`
- `includes/functions/extra_functions/functions_first_visit_recaptcha.php`
- `includes/init_includes/init_first_visit_recaptcha.php`
- `includes/modules/pages/first_visit_recaptcha/header_php.php`
- `includes/templates/template_default/templates/tpl_first_visit_recaptcha_default.php`
