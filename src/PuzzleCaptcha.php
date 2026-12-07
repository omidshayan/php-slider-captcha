
<?php

require_once __DIR__ . '/ImageGenerator.php';

class PuzzleCaptcha
{
    private $config;
    private $generator;

    public function __construct($config)
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $this->config = $config;
        $this->generator = new ImageGenerator($config);
    }

    /** Create a new CAPTCHA challenge. */
    public function create()
    {
        $captchaId = bin2hex(random_bytes(16));

        $result = $this->generator->generate();

        $background = $this->imageToBase64($result['background']);
        $piece = $this->imageToBase64($result['piece']);

        $_SESSION['puzzle_captcha'][$captchaId] = [
            'target_x' => $result['target_x'],
            'target_y' => $result['target_y'],
            'created_at' => time(),
            'attempts' => 0,
            'verified' => false
        ];

        imagedestroy($result['background']);
        imagedestroy($result['piece']);

        return [
            'challenge_id' => $captchaId,
            'background' => $background,
            'piece' => $piece,
            'piece_width' => $result['piece_width'],
            'piece_height' => $result['piece_height'],
            'piece_top' => $result['target_y']
        ];
    }

    /* Convert GD image to Base64. */
    private function imageToBase64($image)
    {
        ob_start();

        imagepng($image);

        $imageData = ob_get_clean();

        return 'data:image/png;base64,' . base64_encode($imageData);
    }

    /* Validate puzzle position. */
    public function verify($captchaId, $userX)
    {
        if (
            !isset($_SESSION['puzzle_captcha'][$captchaId]) ||
            !is_numeric($userX)
        ) {
            return false;
        }

        $challenge = &$_SESSION['puzzle_captcha'][$captchaId];

        if (time() - $challenge['created_at'] > $this->config['challenge_ttl']) {
            unset($_SESSION['puzzle_captcha'][$captchaId]);
            return false;
        }

        if ($challenge['verified'] || $challenge['attempts'] >= $this->config['max_attempts']) {
            return false;
        }

        $challenge['attempts']++;

        $difference = abs(
            (int) round($userX) - $challenge['target_x']
        );

        if ($difference <= $this->config['tolerance']) {
            $challenge['verified'] = true;

            $token = bin2hex(random_bytes($this->config['token_length']));

            $_SESSION['puzzle_captcha_tokens'][$token] = [
                'created_at' => time(),
                'used' => false
            ];

            unset($_SESSION['puzzle_captcha'][$captchaId]);

            return [
                'success' => true,
                'token' => $token
            ];
        }

        return [
            'success' => false,
            'remaining_attempts' => $this->config['max_attempts'] - $challenge['attempts']
        ];
    }

    /**
     * Consume a verification token.
     */
    public function consumeToken($token)
    {
        if (!isset($_SESSION['puzzle_captcha_tokens'][$token])) {
            return false;
        }

        $tokenData = $_SESSION['puzzle_captcha_tokens'][$token];

        if (
            $tokenData['used'] ||
            time() - $tokenData['created_at'] > $this->config['token_ttl']
        ) {
            unset($_SESSION['puzzle_captcha_tokens'][$token]);
            return false;
        }

        unset($_SESSION['puzzle_captcha_tokens'][$token]);

        return true;
    }
}
