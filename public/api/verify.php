
<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../../src/PuzzleCaptcha.php';

$config = require __DIR__ . '/../../captcha.config.php';

function captchaJsonResponse($status, $data)
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    captchaJsonResponse(405, [
        'success' => false,
        'message' => 'درخواست نامعتبر است.'
    ]);
}

try {

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Rate limit settings
    $maxRequests = isset($config['verify_rate_limit'])
        ? (int) $config['verify_rate_limit']
        : 20;

    $timeWindow = isset($config['verify_rate_window'])
        ? (int) $config['verify_rate_window']
        : 60;

    $now = time();

    if (
        !isset($_SESSION['puzzle_captcha_verify_requests']) ||
        !is_array($_SESSION['puzzle_captcha_verify_requests'])
    ) {
        $_SESSION['puzzle_captcha_verify_requests'] = [];
    }

    // Remove old requests.
    $_SESSION['puzzle_captcha_verify_requests'] = array_filter(
        $_SESSION['puzzle_captcha_verify_requests'],
        function ($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        }
    );

    // Check request limit.
    if (count($_SESSION['puzzle_captcha_verify_requests']) >= $maxRequests) {
        captchaJsonResponse(429, [
            'success' => false,
            'message' => 'تعداد درخواست‌های بررسی کپچا بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.'
        ]);
    }

    // Register this request.
    $_SESSION['puzzle_captcha_verify_requests'][] = $now;

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        captchaJsonResponse(400, [
            'success' => false,
            'message' => 'اطلاعات ارسالی معتبر نیست.'
        ]);
    }

    $challengeId = isset($input['challenge_id'])
        ? $input['challenge_id']
        : '';

    $userX = isset($input['x'])
        ? $input['x']
        : null;

    if (
        !is_string($challengeId) ||
        !preg_match('/^[a-f0-9]{32}$/', $challengeId) ||
        !is_numeric($userX) ||
        !is_finite((float) $userX) ||
        (float) $userX < 0 ||
        (float) $userX > (float) $config['width']
    ) {
        captchaJsonResponse(400, [
            'success' => false,
            'message' => 'اطلاعات ارسالی معتبر نیست.'
        ]);
    }

    $captcha = new PuzzleCaptcha($config);
    $result = $captcha->verify($challengeId, $userX);

    if ($result === false) {
        captchaJsonResponse(400, [
            'success' => false,
            'message' => 'پاسخ کپچا معتبر نیست یا زمان آن به پایان رسیده است.'
        ]);
    }

    captchaJsonResponse(200, $result);

} catch (Throwable $e) {

    captchaJsonResponse(500, [
        'success' => false,
        'message' => 'خطایی در بررسی کپچا رخ داده است.'
    ]);
}
