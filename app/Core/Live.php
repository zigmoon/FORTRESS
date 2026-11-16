<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Live studio storage: video or podcast takes recorded in the browser.
 *
 * Recordings are uploaded in chunks (MediaRecorder timeslices), stored outside
 * the web root and streamed back through PHP with HTTP range support so the
 * player can seek and start playing before the whole file is downloaded.
 */
final class Live
{
    public const KINDS = ['video', 'audio'];

    /**
     * Encoder targets, in bit/s. Shared with assets/studio.js through the DOM so
     * the advertised size limit and the real bitrate can't drift apart: at
     * 1.2 Mbit/s + 128 kbit/s a minute of video weighs ~10 MB, and a 30-minute
     * take ~300 MB.
     */
    public const VIDEO_BPS = 1200000;
    public const AUDIO_BPS = 128000;

    /** Coherent defaults: ~10 MB/min of video, so 30 min needs ~300 MB. */
    public const DEFAULT_MINUTES = 30;
    public const DEFAULT_MB = 320;

    private const MIME = [
        'video' => ['video/webm' => 'webm', 'video/mp4' => 'mp4', 'video/ogg' => 'ogv'],
        'audio' => ['audio/webm' => 'webm', 'audio/mp4' => 'm4a', 'audio/ogg' => 'ogg', 'audio/mpeg' => 'mp3'],
    ];

    public static function maxMinutes(): int
    {
        return max(1, min(120, Settings::int('live_max_minutes', self::DEFAULT_MINUTES)));
    }

    public static function maxMb(): int
    {
        return max(8, min(512, Settings::int('live_max_mb', self::DEFAULT_MB)));
    }

    public static function bitsPerSecond(string $kind): int
    {
        return $kind === 'video' ? self::VIDEO_BPS + self::AUDIO_BPS : self::AUDIO_BPS;
    }

    /** Megabytes written per minute of capture, rounded up. */
    public static function mbPerMinute(string $kind): int
    {
        return (int) ceil(self::bitsPerSecond($kind) / 8 * 60 / 1048576);
    }

    /**
     * The cap a user will actually hit first, in minutes, for one kind: the
     * duration limit or the size limit, whichever comes sooner.
     */
    public static function effectiveMinutes(string $kind): int
    {
        $perMinute = max(1, self::mbPerMinute($kind));
        return max(1, min(self::maxMinutes(), (int) floor(self::maxMb() / $perMinute)));
    }

    private static function db(): Database
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500, 'Database unavailable.');
        }
        return $db;
    }

    public static function enabled(): bool
    {
        return Settings::bool('live_enabled');
    }

    public static function allowKind(string $kind): bool
    {
        return match ($kind) {
            'video' => Settings::bool('live_video', true),
            'audio' => Settings::bool('live_audio', true),
            default => false,
        };
    }

    /** @return list<string> */
    public static function allowedKinds(): array
    {
        return array_values(array_filter(self::KINDS, [self::class, 'allowKind']));
    }

    public static function storagePath(): string
    {
        $dir = FORTRESS_STORAGE . '/live';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true)) {
            throw new HttpException(500, 'Live storage is unavailable.');
        }
        return $dir;
    }

    public static function find(int $id): ?array
    {
        return self::db()->fetch('SELECT * FROM live_sessions WHERE id = ?', [$id]);
    }

    /** @return list<array<string, mixed>> */
    public static function forContent(int $contentId, bool $publishedOnly = false): array
    {
        if ($contentId <= 0) {
            return [];
        }
        return self::db()->fetchAll(
            'SELECT * FROM live_sessions WHERE content_id = ?'
            . ($publishedOnly ? " AND status = 'published'" : '')
            . ' ORDER BY id DESC LIMIT 20',
            [$contentId]
        );
    }

    /** @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public static function paginate(int $page = 1, int $perPage = 20): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(60, $perPage));
        $offset = ($page - 1) * $perPage;
        $db = self::db();
        return [
            'items' => $db->fetchAll('SELECT * FROM live_sessions ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset),
            'total' => (int) $db->value('SELECT COUNT(*) FROM live_sessions'),
            'page' => $page,
            'pages' => max(1, (int) ceil((int) $db->value('SELECT COUNT(*) FROM live_sessions') / $perPage)),
        ];
    }

    /** @return array{items: list<array<string, mixed>>, page: int, pages: int} */
    public static function published(int $page = 1, int $perPage = 12): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(48, $perPage));
        $offset = ($page - 1) * $perPage;
        $db = self::db();
        $total = (int) $db->value("SELECT COUNT(*) FROM live_sessions WHERE status = 'published'");
        return [
            'items' => $db->fetchAll(
                "SELECT * FROM live_sessions WHERE status = 'published' ORDER BY COALESCE(published_at, created_at) DESC LIMIT " . $perPage . ' OFFSET ' . $offset
            ),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /** @return array{id: int, chunk_endpoint: string, finish_endpoint: string} */
    public static function start(string $kind, string $title, int $contentId, int $userId): array
    {
        if (!self::enabled()) {
            throw new HttpException(403, 'The live studio is disabled.');
        }
        if (!self::allowKind($kind)) {
            throw new HttpException(422, 'This capture type is disabled.');
        }

        $title = trim($title);
        if ($title === '') {
            $title = $kind === 'video' ? 'Live video' : 'Podcast';
        }
        $title = mb_substr($title, 0, 200);

        $mime = $kind === 'video' ? 'video/webm' : 'audio/webm';
        $filename = gmdate('Ymd') . '-' . bin2hex(random_bytes(10)) . '.webm';
        $path = self::storagePath() . '/' . $filename;
        if (@file_put_contents($path, '') === false) {
            throw new HttpException(500, 'Unable to create the recording file.');
        }
        @chmod($path, 0640);

        $db = self::db();
        $id = $db->insert('live_sessions', [
            'content_id' => $contentId > 0 ? $contentId : null,
            'kind' => $kind,
            'title' => $title,
            'filename' => $filename,
            'mime' => $mime,
            'size' => 0,
            'duration_seconds' => 0,
            'status' => 'recording',
            'created_by' => $userId,
            'created_at' => now_iso(),
            'published_at' => null,
        ]);

        Audit::log($db, 'live.started', 'live:' . $id, ['kind' => $kind, 'content_id' => $contentId]);

        return [
            'id' => $id,
            'chunk_endpoint' => url('/admin/live/' . $id . '/chunk'),
            'finish_endpoint' => url('/admin/live/' . $id . '/finish'),
        ];
    }

    public static function appendChunk(int $id, string $data, string $declaredMime = ''): array
    {
        $row = self::find($id);
        if ($row === null || $row['status'] !== 'recording') {
            throw new HttpException(404, 'Recording not found.');
        }

        $maxMb = self::maxMb();
        $maxBytes = $maxMb * 1024 * 1024;
        $current = (int) $row['size'];
        $incoming = strlen($data);

        if ($incoming === 0) {
            throw new HttpException(422, 'Empty chunk.');
        }
        if ($incoming > 8 * 1024 * 1024) {
            throw new HttpException(413, 'Chunk too large.');
        }
        if ($current + $incoming > $maxBytes) {
            self::abort($id);
            throw new HttpException(413, 'Recording exceeds the ' . $maxMb . ' MB limit.');
        }

        $mime = self::normalizeMime((string) $row['kind'], $declaredMime !== '' ? $declaredMime : (string) $row['mime']);
        $path = self::storagePath() . '/' . basename((string) $row['filename']);
        if (@file_put_contents($path, $data, FILE_APPEND | LOCK_EX) === false) {
            throw new HttpException(500, 'Unable to write the recording.');
        }

        $db = self::db();
        $db->update('live_sessions', [
            'size' => $current + $incoming,
            'mime' => $mime,
        ], ['id' => $id]);

        return ['id' => $id, 'size' => $current + $incoming, 'mime' => $mime];
    }

    public static function finish(int $id, int $durationSeconds, bool $publish = false): array
    {
        $row = self::find($id);
        if ($row === null) {
            throw new HttpException(404, 'Recording not found.');
        }
        $size = (int) ($row['size'] ?? 0);
        if ($size < 512) {
            self::delete($id, false);
            throw new HttpException(422, 'The recording is empty.');
        }

        $db = self::db();
        $status = $publish ? 'published' : 'draft';
        $db->update('live_sessions', [
            'status' => $status,
            'duration_seconds' => max(0, min(86400, $durationSeconds)),
            'published_at' => $publish ? now_iso() : null,
        ], ['id' => $id]);

        Audit::log($db, $publish ? 'live.published' : 'live.saved', 'live:' . $id, ['size' => $size]);
        Hooks::doAction($publish ? 'live.published' : 'live.saved', self::find($id) ?? []);
        return ['id' => $id, 'status' => $status];
    }

    public static function setStatus(int $id, string $status): bool
    {
        if (!in_array($status, ['draft', 'published'], true)) {
            return false;
        }
        $row = self::find($id);
        if ($row === null) {
            return false;
        }
        self::db()->update('live_sessions', [
            'status' => $status,
            'published_at' => $status === 'published' ? now_iso() : null,
        ], ['id' => $id]);
        Audit::log(self::db(), 'live.status', 'live:' . $id, ['status' => $status]);
        return true;
    }

    public static function delete(int $id, bool $audit = true): bool
    {
        $row = self::find($id);
        if ($row === null) {
            return false;
        }
        $path = self::storagePath() . '/' . basename((string) $row['filename']);
        if (is_file($path)) {
            @unlink($path);
        }
        self::db()->delete('live_sessions', ['id' => $id]);
        if ($audit) {
            Audit::log(self::db(), 'live.deleted', 'live:' . $id);
        }
        return true;
    }

    public static function abort(int $id): void
    {
        self::delete($id, false);
    }

    public static function url(array $row): string
    {
        return url('/live/' . (int) $row['id']);
    }

    public static function mediaUrl(array $row): string
    {
        return url('/live/media/' . (int) $row['id'] . '/' . rawurlencode((string) $row['filename']));
    }

    public static function forApi(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'kind' => (string) $row['kind'],
            'title' => (string) $row['title'],
            'status' => (string) $row['status'],
            'duration_seconds' => (int) $row['duration_seconds'],
            'size' => (int) $row['size'],
            'mime' => (string) $row['mime'],
            'page_url' => absolute_url('/live/' . (int) $row['id']),
            'media_url' => absolute_url('/live/media/' . (int) $row['id'] . '/' . rawurlencode((string) $row['filename'])),
            'created_at' => (string) $row['created_at'],
            'published_at' => $row['published_at'],
        ];
    }

    /**
     * Stream a recording, honouring a single byte range (needed by <video>).
     */
    public static function serve(int $id, string $requestedName = ''): Response
    {
        $row = self::find($id);
        if ($row === null) {
            throw new HttpException(404);
        }
        if ($row['status'] !== 'published') {
            $user = Auth::user();
            $owner = $user !== null && (int) ($row['created_by'] ?? 0) === (int) $user['id'];
            if (!Auth::isAdmin() && !$owner) {
                throw new HttpException(404);
            }
        }
        $filename = basename((string) $row['filename']);
        if ($requestedName !== '' && !hash_equals($filename, basename($requestedName))) {
            throw new HttpException(404);
        }
        $path = realpath(self::storagePath() . '/' . $filename);
        $base = realpath(self::storagePath());
        if ($path === false || $base === false || !str_starts_with(str_replace('\\', '/', $path), str_replace('\\', '/', $base) . '/')) {
            throw new HttpException(404);
        }

        $size = (int) filesize($path);
        $mime = (string) $row['mime'];
        $start = 0;
        $end = $size - 1;
        $status = 200;
        $headers = [
            'Content-Type' => $mime,
            'Accept-Ranges' => 'bytes',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=600',
            'Content-Disposition' => 'inline; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '-', $filename) . '"',
        ];

        $range = (string) ($_SERVER['HTTP_RANGE'] ?? '');
        if ($range !== '' && preg_match('/^bytes=(\d*)-(\d*)$/', trim($range), $m) === 1) {
            if ($m[1] !== '') {
                $start = (int) $m[1];
            }
            if ($m[2] !== '') {
                $end = (int) $m[2];
            }
            if ($start > $end || $start >= $size) {
                return new Response(416, '', ['Content-Range' => 'bytes */' . $size]);
            }
            $end = min($end, $size - 1);
            $status = 206;
            $headers['Content-Range'] = 'bytes ' . $start . '-' . $end . '/' . $size;
        }

        $length = $end - $start + 1;
        $headers['Content-Length'] = (string) $length;

        return Response::stream(static function () use ($path, $start, $length): void {
            $handle = fopen($path, 'rb');
            if ($handle === false) {
                return;
            }
            fseek($handle, $start);
            $remaining = $length;
            while ($remaining > 0 && !feof($handle)) {
                $read = (int) min(262144, $remaining);
                $buffer = fread($handle, $read);
                if ($buffer === false || $buffer === '') {
                    break;
                }
                echo $buffer;
                $remaining -= strlen($buffer);
                if (function_exists('ob_get_level') && ob_get_level() > 0) {
                    @ob_flush();
                }
                flush();
            }
            fclose($handle);
        }, $status, $headers);
    }

    public static function purgeExpired(): int
    {
        $db = self::db();

        /* A tab closed mid-take leaves a 'recording' row that will never be
           finalized. Drop those after a day, whatever the retention setting. */
        $stale = $db->fetchAll(
            "SELECT id FROM live_sessions WHERE status = 'recording' AND created_at < ?",
            [gmdate('Y-m-d\TH:i:s\Z', time() - 86400)]
        );
        foreach ($stale as $row) {
            self::delete((int) $row['id'], false);
        }
        $purged = count($stale);

        $days = Settings::int('live_retention_days', 0);
        if ($days <= 0) {
            return $purged;
        }
        $limit = gmdate('Y-m-d\TH:i:s\Z', time() - $days * 86400);
        $rows = $db->fetchAll("SELECT id FROM live_sessions WHERE status = 'draft' AND created_at < ?", [$limit]);
        foreach ($rows as $row) {
            self::delete((int) $row['id'], false);
        }
        return $purged + count($rows);
    }

    private static function normalizeMime(string $kind, string $declared): string
    {
        $declared = strtolower(trim(explode(';', $declared)[0]));
        if (isset(self::MIME[$kind][$declared])) {
            return $declared;
        }
        return $kind === 'video' ? 'video/webm' : 'audio/webm';
    }
}
