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
    <h1 id="firstVisitRecaptchaHeading">Are you human?</h1>

    <?php if ($fvrcError !== '') { ?>
        <div class="messageStackError" role="alert">
            <?php echo htmlspecialchars($fvrcError, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
        </div>
    <?php } ?>

    <?php if ($fvrcIsConfigured) { ?>
        <fieldset id="firstVisitRecaptchaCheck">
            <legend>Quick security check</legend>

            <div class="information">
                <p>
                    To protect our customers and store from automated traffic,
                    please confirm that you are a real person.
                </p>
                <p>
                    Select <strong>Yes, continue to the store</strong> below.
                    Verification normally takes only a moment, and then you will
                    automatically continue to the page you requested.
                </p>
            </div>

            <p id="fvrcStatus" class="alert" role="status" aria-live="polite">
                Ready when you are.
            </p>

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

                <div class="buttonRow forward">
                    <?php
                    echo zen_image_submit(
                        BUTTON_IMAGE_CONTINUE,
                        'Yes, continue to the store',
                        'id="fvrcSubmit"'
                    );
                    ?>
                </div>
            </form>

            <br class="clearBoth">

            <noscript>
                <div class="messageStackError" role="alert">
                    JavaScript must be enabled to complete this security check.
                </div>
            </noscript>
        </fieldset>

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
            const submitButton = document.getElementById('fvrcSubmit');
            const status = document.getElementById('fvrcStatus');
            let submitting = false;

            const verify = () => {
                if (submitting) {
                    return;
                }

                if (typeof grecaptcha === 'undefined') {
                    status.textContent =
                        'The security check is still loading. Please try again in a moment.';
                    return;
                }

                submitting = true;
                submitButton.disabled = true;
                status.textContent = 'Verifying that you are human. Please wait…';

                grecaptcha.ready(() => {
                    grecaptcha.execute(siteKey, {action: actionName})
                        .then((responseToken) => {
                            token.value = responseToken;
                            form.submit();
                        })
                        .catch(() => {
                            submitting = false;
                            submitButton.disabled = false;
                            status.textContent =
                                'The security check did not load. Please select Continue to try again.';
                        });
                });
            };

            form.addEventListener('submit', (event) => {
                event.preventDefault();
                verify();
            });
        })();
        </script>
    <?php } ?>
</div>
