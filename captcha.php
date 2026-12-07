<?php

require_once __DIR__ . '/src/RateLimiter.php';

if (!defined('PUZZLE_CAPTCHA_LOADED')) {
    define('PUZZLE_CAPTCHA_LOADED', true);

    require_once __DIR__ . '/src/PuzzleCaptcha.php';

    $GLOBALS['puzzle_captcha_config'] = require __DIR__ . '/captcha.config.php';
}

/**
 * Get CAPTCHA configuration.
 */
function captcha_config()
{
    return $GLOBALS['puzzle_captcha_config'];
}

/**
 * Get CAPTCHA public URL.
 */
function captcha_base_url()
{
    $config = captcha_config();

    if (empty($config['base_url'])) {
        throw new RuntimeException(
            'CAPTCHA base_url is not configured.'
        );
    }

    return rtrim($config['base_url'], '/');
}

/**
 * Load CAPTCHA CSS and JavaScript.
 *
 * Call this function once in the page.
 */
function captcha_assets()
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;

    $baseUrl = captcha_base_url();

    $cssUrl = htmlspecialchars(
        $baseUrl . '/public/assets/css/style.css',
        ENT_QUOTES,
        'UTF-8'
    );

    $jsUrl = htmlspecialchars(
        $baseUrl . '/public/assets/js/script.js',
        ENT_QUOTES,
        'UTF-8'
    );

    echo '<link rel="stylesheet" href="' . $cssUrl . '">' . "\n";
    echo '<script src="' . $jsUrl . '" defer></script>' . "\n";
}

/**
 * Render CAPTCHA field.
 *
 * Call this function inside your form.
 */
function captcha_field($autoOpen = false)
{
    static $counter = 0;

    $counter++;

    $baseUrl = htmlspecialchars(
        captcha_base_url(),
        ENT_QUOTES,
        'UTF-8'
    );

    $createUrl = $baseUrl . '/public/api/create.php';
    $verifyUrl = $baseUrl . '/public/api/verify.php';

    $modalId = 'apc-modal-' . $counter;

?>

    <div class="apc-field" data-auto-open="<?php echo $autoOpen ? 'true' : 'false'; ?>">

        <button type="button" class="apc-open" hidden>
            تأیید کنید که ربات نیستید
        </button>

        <span class="apc-verified" hidden>
            <span>✓</span>
            تأیید کپچا انجام شد
        </span>

        <div
            class="apc-modal"
            id="<?php echo htmlspecialchars($modalId, ENT_QUOTES, 'UTF-8'); ?>"
            aria-hidden="true">

            <div class="apc-backdrop"></div>

            <div
                class="apc-dialog"
                role="dialog"
                aria-modal="true"
                aria-label="تأیید کپچا">

                <div class="apc-header">
                    <span>تأیید امنیتی</span>

                    <button
                        type="button"
                        class="apc-close"
                        aria-label="بستن">
                        &times;
                    </button>
                </div>

                <div
                    class="puzzle-captcha"
                    data-create-url="<?php echo htmlspecialchars($createUrl, ENT_QUOTES, 'UTF-8'); ?>"
                    data-verify-url="<?php echo htmlspecialchars($verifyUrl, ENT_QUOTES, 'UTF-8'); ?>">

                    <div class="apc-board"></div>

                    <div class="apc-slider-wrapper">

                        <div class="apc-slider-track">

                            <span class="apc-slider-label">
                                قطعه را به محل مناسب منتقل کنید
                            </span>

                            <input
                                type="range"
                                class="apc-slider"
                                min="0"
                                max="1000"
                                value="0"
                                disabled
                                aria-label="حرکت دادن قطعه کپچا">

                            <div class="apc-slider-arrow">
                                <svg
                                    width="20"
                                    height="20"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round">
                                    <path d="M5 12h14"></path>
                                    <path d="m12 5 7 7-7 7"></path>
                                </svg>
                            </div>

                        </div>

                    </div>

                    <div class="apc-controls">

                        <div class="apc-status"></div>

                        <button
                            type="button"
                            class="apc-refresh"
                            aria-label="تصویر جدید">
                            ↻
                        </button>

                    </div>

                </div>

            </div>

        </div>

        <input
            type="hidden"
            name="captcha_token"
            class="apc-token"
            value="">

    </div>

<?php
}

/**
 * Verify and consume CAPTCHA token.
 *
 * Returns true if token is valid.
 */
function captcha_verify($token)
{
    if (!is_string($token) || $token === '') {
        return false;
    }

    $captcha = new PuzzleCaptcha(captcha_config());

    return $captcha->consumeToken($token);
}

function captcha_rate_limit($action, $limit, $window, $identity = null, $record = true)
{
    $config = captcha_config();

    if (empty($config['rate_limit_enabled'])) {
        return false;
    }

    $limiter = new RateLimiter($config);

    return $limiter->isCaptchaRequired(
        $action,
        (int) $limit,
        (int) $window,
        $identity,
        $record
    );
}


if (!function_exists('captcha_rate_limit_reset')) {
    function captcha_rate_limit_reset($action, $identity = null)
    {
        $config = captcha_config();

        if (empty($config['rate_limit_enabled'])) {
            return true;
        }

        $limiter = new RateLimiter($config);

        return $limiter->reset($action, $identity);
    }
}
