
<?php

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/PuzzleCaptcha.php';

$config = require __DIR__ . '/../../captcha.config.php';

try {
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
