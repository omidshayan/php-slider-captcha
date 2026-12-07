
<?php

require_once __DIR__ . '/../captcha.php';
$identity = 'local-test';
$action = 'test-form';
$limit = 2;
$window = 3600;

$showCaptcha = captcha_rate_limit($action, $limit, $window, $identity, false);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $captchaRequired = captcha_rate_limit($action, $limit, $window, $identity);

    if ($captchaRequired && !captcha_verify($_POST['captcha_token'] ?? '')) {
        $message = 'کپچا الزامی است یا اعتبار آن تأیید نشد.';
    } else {
        $message = 'درخواست آزمایشی با موفقیت پذیرفته شد.';
    }

    $showCaptcha = captcha_rate_limit($action, $limit, $window, $identity, false);
}
?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rate Limiter Test</title>

    <?php captcha_assets(); ?>
</head>
<body>

    <h2>آزمایش محدودیت درخواست و کپچا</h2>

    <?php if ($message !== ''): ?>
        <p><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="POST">

        <button type="submit">ارسال درخواست</button>

        <?php captcha_field($showCaptcha); ?>

    </form>

</body>
</html>
