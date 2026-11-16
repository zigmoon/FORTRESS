<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Media
{
    /** Every type the library accepts: images, documents, and web video. */
    private const ALLOWED = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
    ];

    /** Kinds shown as a badge, and the limits that apply to them. */
    public const LIMITS = [
        'image' => ['settings' => 'upload_max_mb', 'default' => 10, 'ceiling' => 10],
        'document' => ['settings' => 'upload_max_mb', 'default' => 10, 'ceiling' => 10],
        'video' => ['settings' => 'video_max_mb', 'default' => 50, 'ceiling' => 50],
    ];

    private static ?Database $db = null;

    public static function boot(Database $db): void
    {
        self::$db = $db;
    }

    private static function db(): Database
    {
        if (self::$db === null) {
            throw new \RuntimeException('Media is not initialized.');
        }
        return self::$db;
    }

    /**
     * Upper bound, in megabytes, for a given kind. Images and documents share
     * the 10 MB ceiling; video has its own, larger one. Both are clamped to a
     * hard ceiling, so a tampered setting cannot raise them.
     */
    public static function limitFor(string $kind): int
    {
        $limit = self::LIMITS[$kind] ?? self::LIMITS['document'];

        return max(1, min($limit['ceiling'], Settings::int($limit['settings'], $limit['default'])));
    }

    public static function kind(string $mime): string
    {
        if (str_starts_with($mime, 'image/')) {
            return 'image';
        }

        return str_starts_with($mime, 'video/') ? 'video' : 'document';
    }

    /**
     * @param array<string, mixed> $file $_FILES entry
     * @return array<string, mixed> Created media row
     */
    public static function upload(array $file, int $userId): array
    {
        $db = self::db();
        /* The per-kind ceiling, decided from the sniffed type below; until then
           the smaller image/document limit applies, which is the safe default. */
        $maxMb = self::limitFor('document');

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            throw new HttpException(422, self::uploadError($error));
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $original = Str::sanitizeFilename((string) ($file['name'] ?? 'file'));

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new HttpException(422, t('media.invalid_upload'));
        }
        if ($size <= 0) {
            throw new HttpException(413, t('media.too_large', [':max' => (string) $maxMb]));
        }

        $finfo = class_exists('finfo') ? new \finfo(FILEINFO_MIME_TYPE) : null;
        $mime = $finfo !== null ? (string) $finfo->file($tmp) : (string) ($file['type'] ?? '');
        if (!isset(self::ALLOWED[$mime])) {
            throw new HttpException(415, t('media.unsupported_type'));
        }

        $kind = self::kind($mime);
        $maxMb = self::limitFor($kind);
        if ($size > $maxMb * 1024 * 1024) {
            throw new HttpException(413, t('media.too_large', [':max' => (string) $maxMb]));
        }

        $width = 0;
        $height = 0;
        if ($kind === 'image') {
            $info = @getimagesize($tmp);
            if ($info === false) {
                throw new HttpException(415, t('media.corrupt_image'));
            }
            $width = (int) $info[0];
            $height = (int) $info[1];
            if ($width <= 0 || $height <= 0 || $width > 20000 || $height > 20000) {
                throw new HttpException(415, t('media.invalid_dimensions'));
            }
        }

        if (!is_dir(FORTRESS_UPLOADS) && !@mkdir(FORTRESS_UPLOADS, 0750, true)) {
            throw new HttpException(500, t('media.storage_unavailable'));
        }

        $filename = date('Ymd') . '-' . bin2hex(random_bytes(10)) . '.' . self::ALLOWED[$mime];
        $target = FORTRESS_UPLOADS . '/' . $filename;
        if (!move_uploaded_file($tmp, $target)) {
            throw new HttpException(500, t('media.storage_unavailable'));
        }
        @chmod($target, 0640);

        $id = $db->insert('media', [
            'filename' => $filename,
            'original_name' => $original,
            'mime' => $mime,
            'size' => $size,
            'width' => $width,
            'height' => $height,
            'alt' => '',
            'uploaded_by' => $userId,
            'created_at' => now_iso(),
        ]);

        $row = self::find($id);
        if ($row === null) {
            @unlink($target);
            throw new HttpException(500, t('media.storage_unavailable'));
        }

        Audit::log($db, 'media.uploaded', 'media:' . $id, ['mime' => $mime, 'size' => $size]);
        Hooks::doAction('media.uploaded', $row);
        return $row;
    }

    /**
     * Register a file that is already in storage/uploads/. Used by the
     * installer and the demo seeder to add the sample set without going through
     * an HTTP upload; the caller has already placed and validated the file.
     */
    public static function register(
        string $filename,
        string $originalName,
        string $mime,
        int $size,
        int $width,
        int $height,
        string $alt,
        int $userId
    ): int {
        if (!isset(self::ALLOWED[$mime])) {
            throw new \InvalidArgumentException('Unsupported media type: ' . $mime);
        }

        return self::db()->insert('media', [
            'filename' => basename($filename),
            'original_name' => Str::sanitizeFilename($originalName),
            'mime' => $mime,
            'size' => max(0, $size),
            'width' => max(0, $width),
            'height' => max(0, $height),
            'alt' => mb_substr(trim($alt), 0, 500),
            'uploaded_by' => $userId,
            'created_at' => now_iso(),
        ]);
    }

    public static function find(int $id): ?array
    {
        return self::db()->fetch('SELECT * FROM media WHERE id = ?', [$id]);
    }

    /** @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int} */
    public static function paginate(int $page = 1, int $perPage = 24): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;
        $db = self::db();
        $total = (int) $db->value('SELECT COUNT(*) FROM media');
        $items = $db->fetchAll('SELECT * FROM media ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function images(int $limit = 100): array
    {
        return self::db()->fetchAll(
            "SELECT * FROM media WHERE mime LIKE 'image/%' ORDER BY id DESC LIMIT " . max(1, min(500, $limit))
        );
    }

    public static function updateAlt(int $id, string $alt): bool
    {
        $row = self::find($id);
        if ($row === null) {
            return false;
        }
        self::db()->update('media', ['alt' => mb_substr(trim($alt), 0, 500)], ['id' => $id]);
        Audit::log(self::db(), 'media.updated', 'media:' . $id);
        return true;
    }

    public static function delete(int $id): bool
    {
        $row = self::find($id);
        if ($row === null) {
            return false;
        }
        $path = FORTRESS_UPLOADS . '/' . basename((string) $row['filename']);
        if (is_file($path)) {
            @unlink($path);
        }
        self::db()->run('UPDATE content SET featured_image = NULL WHERE featured_image = ?', [$id]);
        self::db()->delete('media', ['id' => $id]);
        Audit::log(self::db(), 'media.deleted', 'media:' . $id, ['filename' => $row['filename']]);
        return true;
    }

    public static function serve(int $id, string $requestedName = ''): Response
    {
        $row = self::find($id);
        if ($row === null) {
            throw new HttpException(404);
        }
        $filename = basename((string) $row['filename']);
        if ($requestedName !== '' && !hash_equals($filename, basename($requestedName))) {
            throw new HttpException(404);
        }
        if (Demo::enabled()) {
            /* Demo rows describe the generated sample set: serve the real file
               when one exists, a drawn placeholder otherwise. */
            return Demo::serveMedia((int) $row['id'], $filename);
        }
        $path = FORTRESS_UPLOADS . '/' . $filename;
        $real = realpath($path);
        $base = realpath(FORTRESS_UPLOADS);
        if ($real === false || $base === false || !str_starts_with(str_replace('\\', '/', $real), str_replace('\\', '/', $base) . '/')) {
            throw new HttpException(404);
        }
        $mime = (string) $row['mime'];
        if (!isset(self::ALLOWED[$mime])) {
            $mime = 'application/octet-stream';
        }
        $download = $mime === 'application/pdf';
        /* Video needs Range support to seek; everything else is small enough to
           send whole, with a conditional GET. */
        $response = self::kind($mime) === 'video'
            ? Response::rangedFile($real, $mime, false, (string) $row['original_name'], 86400)
            : Response::file($real, $mime, $download, (string) $row['original_name'], 86400);

        return $response->withHeader('Cross-Origin-Resource-Policy', 'cross-origin');
    }

    public static function url(array $media, bool $absolute = false): string
    {
        $id = (int) $media['id'];
        $name = rawurlencode((string) $media['filename']);
        /* In the panel demo the files live outside the library, so thumbnails
           are addressed on the sample route instead of /media. */
        $path = Demo::enabled() ? '/demo-media/' . $id . '/' . $name : '/media/' . $id . '/' . $name;

        return $absolute ? absolute_url($path) : url($path);
    }

    private static function uploadError(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => t('media.too_large', [':max' => (string) Settings::int('upload_max_mb', 5)]),
            UPLOAD_ERR_PARTIAL => t('media.partial'),
            UPLOAD_ERR_NO_FILE => t('media.no_file'),
            default => t('media.invalid_upload'),
        };
    }
}
