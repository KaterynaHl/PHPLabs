<?php

declare(strict_types=1);

class FileCache
{
    private string $directory;
    private ?bool $lastHit = null;

    public function __construct(string $directory)
    {
        $this->directory = $directory;

        if (!is_dir($this->directory)) {
            mkdir($this->directory, 0777, true);
        }
    }

    public function remember(string $key, int $ttlSeconds, callable $callback): mixed
    {
        $file = $this->path($key);

        if (is_file($file) && (time() - filemtime($file)) < $ttlSeconds) {
            $stored = json_decode((string) file_get_contents($file), true);

            if (is_array($stored) && array_key_exists('value', $stored)) {
                $this->lastHit = true;

                return $stored['value'];
            }
        }

        $value = $callback();
        file_put_contents($file, json_encode(['value' => $value], JSON_UNESCAPED_UNICODE), LOCK_EX);

        $this->lastHit = false;

        return $value;
    }

    public function forget(string $key): void
    {
        $file = $this->path($key);

        if (is_file($file)) {
            unlink($file);
        }
    }

    public function lastHit(): ?bool
    {
        return $this->lastHit;
    }

    private function path(string $key): string
    {
        return $this->directory . DIRECTORY_SEPARATOR . 'cache_' . md5($key) . '.json';
    }
}
