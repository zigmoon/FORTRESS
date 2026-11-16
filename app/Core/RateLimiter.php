<?php

declare(strict_types=1);

namespace Fortress\Core;

final class RateLimiter
{
    /**
     * Fixed-window limiter backed by the database (works across PHP workers).
     *
     * @return array{allowed: bool, remaining: int, retry_after: int, hits: int}
     */
    public static function hit(Database $db, string $bucket, int $limit, int $window): array
    {
        $bucket = self::bucket($bucket);
        $limit = max(1, $limit);
        $window = max(1, $window);
        $now = time();

        $result = $db->transaction(static function (Database $db) use ($bucket, $limit, $window, $now): array {
            $row = $db->fetch('SELECT hits, reset_at FROM rate_limits WHERE bucket = ?', [$bucket]);
            if ($row === null) {
                $db->insert('rate_limits', ['bucket' => $bucket, 'hits' => 1, 'reset_at' => $now + $window]);
                return ['hits' => 1, 'reset_at' => $now + $window];
            }

            $hits = (int) $row['hits'];
            $resetAt = (int) $row['reset_at'];
            if ($resetAt <= $now) {
                $hits = 1;
                $resetAt = $now + $window;
            } else {
                $hits++;
            }
            $db->update('rate_limits', ['hits' => $hits, 'reset_at' => $resetAt], ['bucket' => $bucket]);
            return ['hits' => $hits, 'reset_at' => $resetAt];
        });

        if (random_int(1, 100) === 1) {
            self::prune($db);
        }

        $hits = (int) $result['hits'];
        $retry = max(0, (int) $result['reset_at'] - $now);

        return [
            'allowed' => $hits <= $limit,
            'remaining' => max(0, $limit - $hits),
            'retry_after' => $hits > $limit ? $retry : 0,
            'hits' => $hits,
        ];
    }

    public static function clear(Database $db, string $bucket): void
    {
        $db->delete('rate_limits', ['bucket' => self::bucket($bucket)]);
    }

    public static function prune(Database $db): void
    {
        $db->run('DELETE FROM rate_limits WHERE reset_at < ?', [time() - 86400]);
    }

    /**
     * File based limiter for pre-install contexts (no database yet).
     *
     * @return array{allowed: bool, remaining: int, retry_after: int}
     */
    public static function hitFile(string $bucket, int $limit, int $window): array
    {
        $dir = FORTRESS_STORAGE . '/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
        $file = $dir . '/rl_' . hash('sha256', $bucket) . '.json';
        $now = time();
        $data = ['hits' => 0, 'reset_at' => $now + $window];

        $handle = @fopen($file, 'c+');
        if ($handle === false) {
            return ['allowed' => true, 'remaining' => $limit - 1, 'retry_after' => 0];
        }

        try {
            if (flock($handle, LOCK_EX)) {
                $raw = stream_get_contents($handle);
                if (is_string($raw) && $raw !== '') {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded) && isset($decoded['hits'], $decoded['reset_at'])) {
                        $data = ['hits' => (int) $decoded['hits'], 'reset_at' => (int) $decoded['reset_at']];
                    }
                }
                if ($data['reset_at'] <= $now) {
                    $data = ['hits' => 1, 'reset_at' => $now + $window];
                } else {
                    $data['hits']++;
                }
                ftruncate($handle, 0);
                rewind($handle);
                fwrite($handle, json_encode($data));
                fflush($handle);
                flock($handle, LOCK_UN);
            }
        } finally {
            fclose($handle);
        }

        $allowed = $data['hits'] <= $limit;
        return [
            'allowed' => $allowed,
            'remaining' => max(0, $limit - $data['hits']),
            'retry_after' => $allowed ? 0 : max(0, $data['reset_at'] - $now),
        ];
    }

    private static function bucket(string $bucket): string
    {
        if (strlen($bucket) > 190) {
            return substr($bucket, 0, 120) . ':' . hash('sha256', $bucket);
        }
        return $bucket;
    }
}
