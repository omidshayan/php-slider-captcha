<?php

require_once __DIR__ . '/../captcha.php';

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['captcha_token'] ?? '';

    if (captcha_verify($token)) {
        $message = 'فرم با موفقیت تأیید شد.';
        $messageType = 'success';
    } else {
        $message = 'تأیید امنیتی معتبر نیست. دوباره تلاش کنید.';
        $messageType = 'error';
    }
}

?>

<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>آزمایش Puzzle CAPTCHA</title>

    <?php captcha_assets(); ?>

    <style>
        body {
            font-family: Tahoma, sans-serif;
            padding: 30px;
        }

        .apc-test-form {
            max-width: 450px;
        }

        .captcha-message {
            margin-bottom: 20px;
            padding: 12px;
            border-radius: 6px;
        }

        .captcha-message.success {
            background: #d1e7dd;
            color: #0f5132;
        }

        .captcha-message.error {
            background: #f8d7da;
            color: #842029;
        }
    </style>
</head>

<body>

    <h3>آزمایش کپچا</h3>

    <?php if ($message !== '') { ?>
        <p class="captcha-message <?= $messageType ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php } ?>

    <form method="POST" action="" class="apc-test-form">

        <?php captcha_field(); ?>

        <br><br>

        <button type="submit">ارسال فرم آزمایشی</button>

    </form>

</body>

</html>