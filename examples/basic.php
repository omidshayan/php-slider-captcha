
<?php

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['captcha_token'] ?? '';

    if (is_string($token) && $token !== '') {

        require_once __DIR__ . '/../src/PuzzleCaptcha.php';

        $config = require __DIR__ . '/../captcha.config.php';

        $captcha = new PuzzleCaptcha($config);

        if ($captcha->consumeToken($token)) {
            $message = 'فرم با موفقیت تأیید شد.';
            $messageType = 'success';
        } else {
            $message = 'تأیید امنیتی معتبر نیست. دوباره تلاش کنید.';
            $messageType = 'error';
        }

    } else {
        $message = 'ابتدا تأیید امنیتی را انجام دهید.';
        $messageType = 'error';
    }
}

$baseUrl = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/');
$publicUrl = $baseUrl . '/public';

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>آزمایش Puzzle CAPTCHA</title>

    <link rel="stylesheet" href="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>/assets/css/style.css">
</head>

<body>

    <h3>آزمایش کپچا</h3>

    <?php if ($message !== '') { ?>
        <p class="captcha-message <?= $messageType === 'success' ? 'success' : 'error' ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php } ?>

    <form method="POST" action="" class="apc-test-form">

        <button type="button" class="apc-open">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M12 3l2.2 2.2 3.1-.1.9 3 2.5 1.8-1.1 2.9 1.1 2.9-2.5 1.8-.9 3-3.1-.1L12 23l-2.2-2.2-3.1.1-.9-3-2.5-1.8 1.1-2.9-1.1-2.9 2.5-1.8.9-3 3.1.1L12 3z"/>
                <path d="M8.5 12.2l2.2 2.2 4.8-5"/>
            </svg>
            <span>تأیید امنیتی</span>
        </button>

        <span class="apc-verified" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M5 12.5l4.5 4.5L19 7"/>
            </svg>
            تأیید شد
        </span>

        <div class="apc-modal" aria-hidden="true">

            <div class="apc-modal-backdrop"></div>

            <div class="apc-modal-dialog" role="dialog" aria-modal="true" aria-labelledby="apc-modal-title">

                <div class="apc-modal-header">
                    <h4 id="apc-modal-title">تأیید امنیتی</h4>

                    <button type="button" class="apc-modal-close" aria-label="بستن">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M18 6L6 18M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div
                    class="puzzle-captcha"
                    data-create-url="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>/api/create.php"
                    data-verify-url="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>/api/verify.php">

                    <div class="apc-board"></div>

                    <div class="apc-slider-wrapper">
                        <div class="apc-slider-track">

                            <span class="apc-slider-label">
                                قطعه را به سمت راست حرکت دهید
                            </span>

                            <input
                                type="range"
                                class="apc-slider"
                                min="0"
                                max="1000"
                                value="0"
                                step="1"
                                disabled
                                aria-label="قطعه را به سمت راست حرکت دهید">

                            <span class="apc-slider-arrow">
                                <svg viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M5 12h14M12 5l7 7-7 7"/>
                                </svg>
                            </span>

                        </div>
                    </div>

                    <div class="apc-controls">

                        <span class="apc-status">در حال آماده‌سازی...</span>

                        <button type="button" class="apc-refresh" aria-label="تصویر جدید" title="تصویر جدید">
                            <svg viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 7v5h-5"/>
                                <path d="M4 17v-5h5"/>
                                <path d="M5.6 9a7 7 0 0 1 11.6-2L20 12"/>
                                <path d="M4 12l2.8 5a7 7 0 0 0 11.6-2"/>
                            </svg>
                        </button>

                    </div>

                    <input type="hidden" name="captcha_token" value="">

                </div>

            </div>

        </div>

        <br>

        <button type="submit">ارسال فرم آزمایشی</button>

    </form>

    <script src="<?= htmlspecialchars($publicUrl, ENT_QUOTES, 'UTF-8') ?>/assets/js/script.js"></script>

</body>
</html>
