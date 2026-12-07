<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/../../src/PuzzleCaptcha.php';

$config = require __DIR__ . '/../../captcha.config.php';

try {

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    // Rate limit settings
    $maxRequests = isset($config['create_rate_limit'])
        ? (int) $config['create_rate_limit']
        : 10;

    $timeWindow = isset($config['create_rate_window'])
        ? (int) $config['create_rate_window']
        : 60;

    $now = time();

    if (
        !isset($_SESSION['puzzle_captcha_create_requests']) ||
        !is_array($_SESSION['puzzle_captcha_create_requests'])
    ) {
        $_SESSION['puzzle_captcha_create_requests'] = [];
    }

    // Remove requests outside the time window.
    $_SESSION['puzzle_captcha_create_requests'] = array_filter(
        $_SESSION['puzzle_captcha_create_requests'],
        function ($timestamp) use ($now, $timeWindow) {
            return ($now - $timestamp) < $timeWindow;
        }
    );

    // Check request limit.
    if (count($_SESSION['puzzle_captcha_create_requests']) >= $maxRequests) {
        http_response_code(429);

        echo json_encode([
            'success' => false,
            'message' => 'تعداد درخواست‌های شما بیش از حد مجاز است. لطفاً کمی بعد دوباره تلاش کنید.'
        ]);

        exit;
    }

    // Register this request.
    $_SESSION['puzzle_captcha_create_requests'][] = $now;

    $captcha = new PuzzleCaptcha($config);
    $result = $captcha->create();

    echo json_encode([
        'success' => true,
        'data' => $result
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'امکان ساخت کپچا وجود ندارد.'
    ]);
}
