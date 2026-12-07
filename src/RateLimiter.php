
<?php

class RateLimiter
{
    private $storagePath;

    public function __construct($config = [])
    {
        $this->storagePath = isset($config['storage_path'])
            ? rtrim($config['storage_path'], '/\\') . DIRECTORY_SEPARATOR
            : dirname(__DIR__) . '/storage/rate-limits/';

        if (!is_dir($this->storagePath)) {
            if (!mkdir($this->storagePath, 0755, true) && !is_dir($this->storagePath)) {
                throw new RuntimeException('Cannot create rate limit storage directory.');
            }
        }

        if (!is_writable($this->storagePath)) {
            throw new RuntimeException('Rate limit storage directory is not writable.');
        }
    }

    /**
     * Checks whether CAPTCHA is required and records the request.
     *
     * The first $limit requests are allowed without CAPTCHA.
     * CAPTCHA is required from the next request onward.
     *
     * @param string $action Unique form/action identifier
     * @param int $limit Maximum requests without CAPTCHA
     * @param int $window Time window in seconds
     * @param string|null $identity Optional identity (defaults to visitor IP)
     *
     * @return bool
     */
    public function isCaptchaRequired($action, $limit, $window, $identity = null, $record = true)
    {
        $action = trim($action);

        if ($action === '' || $limit < 1 || $window < 1) {
            throw new InvalidArgumentException('Invalid rate limit parameters.');
        }

        if ($identity === null) {
            $identity = isset($_SERVER['REMOTE_ADDR'])
                ? $_SERVER['REMOTE_ADDR']
                : 'unknown';
        }

        $key = hash('sha256', $action . '|' . $identity);
        $file = $this->storagePath . $key . '.json';

        $handle = fopen($file, 'c+');

        if (!$handle) {
            throw new RuntimeException('Cannot open rate limit storage file.');
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException('Cannot lock rate limit storage file.');
            }

            rewind($handle);

            $contents = stream_get_contents($handle);
            $data = json_decode($contents, true);

            if (!is_array($data)) {
                $data = [];
            }

            $now = time();
            $validRequests = [];

            foreach ($data as $timestamp) {
                if (is_numeric($timestamp) && $timestamp > $now - $window && $timestamp <= $now) {
                    $validRequests[] = (int) $timestamp;
                }
            }

            $captchaRequired = count($validRequests) >= $limit;

            if ($record) {
                $validRequests[] = $now;
            }

            rewind($handle);
            ftruncate($handle, 0);

            $written = fwrite($handle, json_encode($validRequests));

            if ($written === false) {
                throw new RuntimeException('Cannot write rate limit storage file.');
            }

            fflush($handle);
            flock($handle, LOCK_UN);

            return $captchaRequired;
        } finally {
            fclose($handle);
        }
    }
}
