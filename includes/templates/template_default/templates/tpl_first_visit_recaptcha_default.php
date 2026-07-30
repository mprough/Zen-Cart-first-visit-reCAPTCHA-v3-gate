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

$fvrcSiteKeyJson = json_encode(
    (string)($firstVisitRecaptchaSiteKey ?? ''),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
$fvrcActionJson = json_encode(
    (string)FVRC_ACTION,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
);
?>
<div class="centerColumn" id="firstVisitRecaptcha">
    <h1 id="firstVisitRecaptchaHeading">Checking your browser</h1>

    <?php if ($fvrcError !== '') { ?>
        <div class="messageStackError">
            <?php echo htmlspecialchars($fvrcError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
        </div>
    <?php } ?>

    <?php if ($fvrcIsConfigured) { ?>
        <p id="fvrcStatus">Please wait while we verify this visit.</p>

        <form
            id="fvrcForm"
            method="post"
            action="<?php echo zen_href_link(FVRC_PAGE, 'action=verify', 'SSL'); ?>"
        >
            <input
                type="hidden"
                name="securityToken"
                value="<?php echo htmlspecialchars($_SESSION['securityToken'], ENT_QUOTES, 'UTF-8'); ?>"
            >
            <input type="hidden" id="fvrcToken" name="g-recaptcha-response" value="">
            <button type="button" id="fvrcRetry">Try again</button>
        </form>

        <noscript>
            <p>JavaScript must be enabled to complete this security check.</p>
        </noscript>

        <p class="smallText">
            This site is protected by reCAPTCHA and the Google
            <a href="https://policies.google.com/privacy" rel="noopener noreferrer">Privacy Policy</a>
            and
            <a href="https://policies.google.com/terms" rel="noopener noreferrer">Terms of Service</a>
            apply.
        </p>

        <script src="https://www.recaptcha.net/recaptcha/api.js?render=<?php
            echo rawurlencode((string)$firstVisitRecaptchaSiteKey);
        ?>"></script>
        <script>
        (() => {
            'use strict';

            const siteKey = <?php echo $fvrcSiteKeyJson; ?>;
            const actionName = <?php echo $fvrcActionJson; ?>;
            const form = document.getElementById('fvrcForm');
            const token = document.getElementById('fvrcToken');
            const retry = document.getElementById('fvrcRetry');
            const status = document.getElementById('fvrcStatus');
            let submitting = false;

            const verify = () => {
                if (submitting || typeof grecaptcha === 'undefined') {
                    return;
                }

                retry.disabled = true;
                status.textContent = 'Please wait while we verify this visit.';

                grecaptcha.ready(() => {
                    grecaptcha.execute(siteKey, {action: actionName})
                        .then((responseToken) => {
                            submitting = true;
                            token.value = responseToken;
                            form.submit();
                        })
                        .catch(() => {
                            retry.disabled = false;
                            status.textContent =
                                'The security check did not load. Please try again.';
                        });
                });
            };

            retry.addEventListener('click', verify);
            verify();
        })();
        </script>
    <?php } ?>
</div>
