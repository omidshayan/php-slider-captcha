
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/PuzzleCaptcha.php';

$config = require __DIR__ . '/../../captcha.config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

$token = $_POST['captcha_token'] ?? '';

if (!is_string($token) || $token === '') {
    echo json_encode([
        'success' => false,
        'message' => 'لطفاً کپچا را تکمیل کنید.'
    ]);
    exit;
}

try {
    $captcha = new PuzzleCaptcha($config);

    if (!$captcha->consumeToken($token)) {
        echo json_encode([
            'success' => false,
            'message' => 'اعتبار کپچا منقضی شده یا قبلاً استفاده شده است.'
        ]);
        exit;
    }

    echo json_encode([
        'success' => true,
        'message' => 'کپچا با موفقیت تأیید شد.'
    ]);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'خطایی در بررسی کپچا رخ داد.'
    ]);
}
