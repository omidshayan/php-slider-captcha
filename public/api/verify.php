
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/PuzzleCaptcha.php';

$config = require __DIR__ . '/../../captcha.config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'درخواست نامعتبر است.'
    ]);

    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

if (!is_array($input)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'اطلاعات ارسالی معتبر نیست.'
    ]);

    exit;
}

$challengeId = $input['challenge_id'] ?? '';
$userX = $input['x'] ?? null;

if (
    !is_string($challengeId) ||
    !preg_match('/^[a-f0-9]{32}$/', $challengeId) ||
    !is_numeric($userX) ||
    !is_finite((float) $userX) ||
    $userX < 0 ||
    $userX > $config['width']
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'اطلاعات ارسالی معتبر نیست.'
    ]);

    exit;
}

try {
    $captcha = new PuzzleCaptcha($config);
    $result = $captcha->verify($challengeId, $userX);

    if ($result === false) {
        echo json_encode([
            'success' => false,
            'message' => 'پاسخ کپچا معتبر نیست یا زمان آن به پایان رسیده است.'
        ]);

        exit;
    }

    echo json_encode($result);

} catch (Throwable $e) {
    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'خطایی در بررسی کپچا رخ داده است.'
    ]);
}
