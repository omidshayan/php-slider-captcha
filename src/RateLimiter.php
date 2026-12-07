
<?php

class RateLimiter
{
    private $storagePath;
    private $cleanupInterval = 3600;
    private $defaultRetention = 86400;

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

        $this->cleanupExpiredFiles();
    }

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

            if (fwrite($handle, json_encode($validRequests)) === false) {
                throw new RuntimeException('Cannot write rate limit storage file.');
            }

            fflush($handle);
            flock($handle, LOCK_UN);

            return $captchaRequired;

        } finally {
            fclose($handle);
        }
    }

    public function reset($action, $identity = null)
    {
        $action = trim($action);

        if ($action === '') {
            return false;
        }

        if ($identity === null) {
            $identity = isset($_SERVER['REMOTE_ADDR'])
                ? $_SERVER['REMOTE_ADDR']
                : 'unknown';
        }

        $key = hash('sha256', $action . '|' . $identity);
        $file = $this->storagePath . $key . '.json';

        if (!file_exists($file)) {
            return true;
        }

        $handle = fopen($file, 'c+');

        if (!$handle) {
            return false;
        }

        try {
            if (!flock($handle, LOCK_EX)) {
                return false;
            }

            ftruncate($handle, 0);
            fflush($handle);
            flock($handle, LOCK_UN);

            return true;

        } finally {
            fclose($handle);
        }
    }

    private function cleanupExpiredFiles()
    {
        $lockFile = $this->storagePath . '.cleanup.lock';
        $handle = fopen($lockFile, 'c');

        if (!$handle) {
            return;
        }

        try {
            if (!flock($handle, LOCK_EX | LOCK_NB)) {
                return;
            }

            $now = time();
            $lastCleanup = filemtime($lockFile);

            if ($lastCleanup !== false && ($now - $lastCleanup) < $this->cleanupInterval) {
                flock($handle, LOCK_UN);
                return;
            }

            $retention = $this->defaultRetention;

            $files = glob($this->storagePath . '*.json');

            if (is_array($files)) {
                foreach ($files as $file) {
                    $modifiedAt = filemtime($file);

                    if ($modifiedAt !== false && ($now - $modifiedAt) > $retention) {
                        @unlink($file);
                    }
                }
            }

            touch($lockFile);
            flock($handle, LOCK_UN);

        } finally {
            fclose($handle);
        }
    }
}
