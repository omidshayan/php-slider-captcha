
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

        if (!isset($_SESSION['puzzle_captcha']) || !is_array($_SESSION['puzzle_captcha'])) {
            $_SESSION['puzzle_captcha'] = [];
        }

        if (!isset($_SESSION['puzzle_captcha_tokens']) || !is_array($_SESSION['puzzle_captcha_tokens'])) {
            $_SESSION['puzzle_captcha_tokens'] = [];
        }

        if (!isset($_SESSION['puzzle_captcha_last_create'])) {
            $_SESSION['puzzle_captcha_last_create'] = 0;
        }

        $this->cleanupExpiredData();
    }

    /**
     * Create a new CAPTCHA challenge.
     */
    public function create()
    {
        $this->cleanupExpiredData();

        $maxChallenges = isset($this->config['max_active_challenges'])
            ? (int) $this->config['max_active_challenges']
            : 5;

        if ($maxChallenges < 1) {
            $maxChallenges = 5;
        }

        // Remove oldest challenges if the session limit is reached.
        while (count($_SESSION['puzzle_captcha']) >= $maxChallenges) {
            $oldestId = null;
            $oldestTime = PHP_INT_MAX;

            foreach ($_SESSION['puzzle_captcha'] as $id => $challenge) {
                $createdAt = isset($challenge['created_at'])
                    ? (int) $challenge['created_at']
                    : 0;

                if ($createdAt < $oldestTime) {
                    $oldestTime = $createdAt;
                    $oldestId = $id;
                }
            }

            if ($oldestId === null) {
                break;
            }

            unset($_SESSION['puzzle_captcha'][$oldestId]);
        }

        $captchaId = bin2hex(random_bytes(16));

        $result = $this->generator->generate();

        try {
            $background = $this->imageToBase64($result['background']);
            $piece = $this->imageToBase64($result['piece']);

            $_SESSION['puzzle_captcha'][$captchaId] = [
                'target_x' => (int) $result['target_x'],
                'target_y' => (int) $result['target_y'],
                'created_at' => time(),
                'attempts' => 0,
                'verified' => false
            ];

            return [
                'challenge_id' => $captchaId,
                'background' => $background,
                'piece' => $piece,
                'piece_width' => $result['piece_width'],
                'piece_height' => $result['piece_height'],
                'piece_top' => $result['target_y']
            ];
        } finally {
            if (isset($result['background'])) {
                imagedestroy($result['background']);
            }

            if (isset($result['piece'])) {
                imagedestroy($result['piece']);
            }
        }
    }

    /**
     * Convert GD image to Base64.
     */
    private function imageToBase64($image)
    {
        ob_start();

        imagepng($image);

        $imageData = ob_get_clean();

        if ($imageData === false) {
            throw new RuntimeException('CAPTCHA image conversion failed.');
        }

        return 'data:image/png;base64,' . base64_encode($imageData);
    }

    /**
     * Validate puzzle position.
     */
    public function verify($captchaId, $userX)
    {
        $this->cleanupExpiredData();

        if (
            !is_string($captchaId) ||
            !preg_match('/^[a-f0-9]{32}$/', $captchaId) ||
            !isset($_SESSION['puzzle_captcha'][$captchaId]) ||
            !is_numeric($userX) ||
            !is_finite((float) $userX)
        ) {
            return false;
        }

        $challenge = &$_SESSION['puzzle_captcha'][$captchaId];

        $challengeTtl = isset($this->config['challenge_ttl'])
            ? (int) $this->config['challenge_ttl']
            : 120;

        $maxAttempts = isset($this->config['max_attempts'])
            ? (int) $this->config['max_attempts']
            : 3;

        $tolerance = isset($this->config['tolerance'])
            ? (int) $this->config['tolerance']
            : 5;

        $now = time();

        if (
            !isset($challenge['created_at']) ||
            $challenge['created_at'] > $now ||
            ($now - $challenge['created_at']) >= $challengeTtl
        ) {
            unset($_SESSION['puzzle_captcha'][$captchaId]);
            return false;
        }

        if (
            !isset($challenge['attempts']) ||
            $challenge['attempts'] >= $maxAttempts ||
            !empty($challenge['verified'])
        ) {
            unset($_SESSION['puzzle_captcha'][$captchaId]);
            return false;
        }

        $userX = (float) $userX;

        if ($userX < 0 || $userX > (int) $this->config['width']) {
            return false;
        }

        $challenge['attempts']++;

        $difference = abs(
            (int) round($userX) - (int) $challenge['target_x']
        );

        if ($difference <= $tolerance) {
            $challenge['verified'] = true;

            $tokenLength = isset($this->config['token_length'])
                ? (int) $this->config['token_length']
                : 32;

            if ($tokenLength < 16) {
                $tokenLength = 32;
            }

            $token = bin2hex(random_bytes($tokenLength));

            $_SESSION['puzzle_captcha_tokens'][$token] = [
                'created_at' => $now
            ];

            unset($_SESSION['puzzle_captcha'][$captchaId]);

            return [
                'success' => true,
                'token' => $token
            ];
        }

        $remainingAttempts = $maxAttempts - $challenge['attempts'];

        if ($remainingAttempts <= 0) {
            unset($_SESSION['puzzle_captcha'][$captchaId]);
        }

        return [
            'success' => false,
            'remaining_attempts' => max(0, $remainingAttempts)
        ];
    }

    /**
     * Consume a verification token.
     * Each token can only be used once.
     */
    public function consumeToken($token)
    {
        $this->cleanupExpiredData();

        if (
            !is_string($token) ||
            $token === '' ||
            !isset($_SESSION['puzzle_captcha_tokens'][$token])
        ) {
            return false;
        }

        $tokenData = $_SESSION['puzzle_captcha_tokens'][$token];

        $tokenTtl = isset($this->config['token_ttl'])
            ? (int) $this->config['token_ttl']
            : 120;

        if (
            !isset($tokenData['created_at']) ||
            $tokenData['created_at'] > time() ||
            (time() - $tokenData['created_at']) >= $tokenTtl
        ) {
            unset($_SESSION['puzzle_captcha_tokens'][$token]);
            return false;
        }

        // Delete immediately to prevent token reuse.
        unset($_SESSION['puzzle_captcha_tokens'][$token]);

        return true;
    }

    /**
     * Remove expired challenges and tokens from the session.
     */
    private function cleanupExpiredData()
    {
        $now = time();

        $challengeTtl = isset($this->config['challenge_ttl'])
            ? (int) $this->config['challenge_ttl']
            : 120;

        $tokenTtl = isset($this->config['token_ttl'])
            ? (int) $this->config['token_ttl']
            : 120;

        foreach ($_SESSION['puzzle_captcha'] as $id => $challenge) {
            if (
                !isset($challenge['created_at']) ||
                $challenge['created_at'] > $now ||
                ($now - $challenge['created_at']) >= $challengeTtl
            ) {
                unset($_SESSION['puzzle_captcha'][$id]);
            }
        }

        foreach ($_SESSION['puzzle_captcha_tokens'] as $token => $tokenData) {
            if (
                !isset($tokenData['created_at']) ||
                $tokenData['created_at'] > $now ||
                ($now - $tokenData['created_at']) >= $tokenTtl
            ) {
                unset($_SESSION['puzzle_captcha_tokens'][$token]);
            }
        }
    }
}
