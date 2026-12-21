<?php

declare(strict_types=1);

namespace BookLoop\Services;

use RuntimeException;

final class LoginLimit
{
    // Reserve an attempt before verification so parallel requests share the limit.
    public static function allow(string $email, string $ip): bool
    {
        $directory = sys_get_temp_dir() . '/bookloop-' . PHP_SAPI;
        if (!is_dir($directory) && !@mkdir($directory, 0700) && !is_dir($directory)) {
            throw new RuntimeException('Counter directory unavailable');
        }
        $file = fopen($directory . '/login.json', 'c+');
        if (!$file || !flock($file, LOCK_EX)) {
            throw new RuntimeException('Login counters unavailable');
        }

        try {
            $now = time();
            $raw = stream_get_contents($file);
            $buckets = json_decode($raw === '' ? '{}' : $raw, true, flags: JSON_THROW_ON_ERROR);
            $buckets = array_filter($buckets, fn($bucket) => $bucket['until'] > $now);
            $limits = [hash('sha256', $ip) => 50, hash('sha256', $ip . ':' . $email) => 5];
            foreach ($limits as $key => $max) {
                if (($buckets[$key]['count'] ?? 0) >= $max) {
                    return false;
                }
                $buckets[$key] ??= ['count' => 0, 'until' => $now + 300];
                $buckets[$key]['count']++;
            }
            $json = json_encode($buckets, JSON_THROW_ON_ERROR);
            if (!rewind($file) || !ftruncate($file, 0) || fwrite($file, $json) !== strlen($json)) {
                throw new RuntimeException('Cannot save login counters');
            }
            return true;
        } finally {
            fclose($file);
        }
    }
}
