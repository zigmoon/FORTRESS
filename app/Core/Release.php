<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Builds the downloadable release archive (a plain ZIP of the application).
 *
 * Runtime state is never included: storage/ contributes its .htaccess and the
 * empty working directories only, so a fresh install still starts with the
 * installer instead of someone else's database.
 */
final class Release
{
    private const ARCHIVE_ROOT = 'fortress-cms';

    private const SKIP_DIRECTORIES = [
        'storage',
        'node_modules',
        '.git',
        '.idea',
        '.vscode',
        '.github',
        'dist',
    ];

    private const SKIP_FILES = ['.DS_Store', 'Thumbs.db', 'desktop.ini'];

    /** Files whose mtime decides whether the archive is stale. */
    private const SIGNATURE = [
        'index.php',
        'install.php',
        'README.md',
        'app/bootstrap.php',
        'app/routes.php',
        'app/Core/Consent.php',
        'app/views/site/landing.php',
        'app/views/site/consent.php',
        'app/views/site/ai.php',
        'app/views/site/demo.php',
        'app/views/site/_theme-demo.php',
        'assets/site.css',
        'assets/landing.css',
        'assets/admin.css',
        'assets/setup.css',
        'assets/demo.css',
        'assets/consent.js',
        'assets/cube.js',
        'assets/showcase.js',
        'assets/fonts.css',
    ];

    private const RUNTIME_DIRECTORIES = ['', 'cache', 'live', 'logs', 'sessions', 'uploads'];

    /** Timestamp stored on the empty storage/ directories (1980-01-01, the ZIP
     *  epoch). Fixed, so the archive stays byte-identical between two builds:
     *  a published SHA-256 must not change just because a rebuild happened. */
    private const ARCHIVE_EPOCH = 315532800;

    /** Runtime files that must survive the storage/ exclusion (defence in depth). */
    private const RUNTIME_FILES = ['storage/.htaccess', 'storage/.gitignore'];

    public static function fileName(): string
    {
        return 'fortress-cms-' . FORTRESS_VERSION . '.zip';
    }

    /**
     * Release history, newest first. The page only advertises what the server
     * can actually hand out: the current build is downloadable, older entries
     * are listed for their notes. Distribution of this CMS starts at 1.5.0, so
     * nothing earlier is claimed.
     *
     * @return list<array{version: string, date: string, current: bool, available: bool, notes: list<string>}>
     */
    public static function versions(): array
    {
        $history = [
            [
                'version' => '1.6.0',
                'date' => '2026-11-28',
                'notes' => [
                    'download.v16_note_1',
                    'download.v16_note_2',
                    'download.v16_note_3',
                    'download.v16_note_4',
                    'download.v16_note_5',
                ],
            ],
            [
                'version' => '1.5.1',
                'date' => '2026-11-07',
                'notes' => [
                    'download.v151_note_1',
                    'download.v151_note_2',
                    'download.v151_note_3',
                    'download.v151_note_4',
                    'download.v151_note_5',
                ],
            ],
            [
                'version' => '1.5.0',
                'date' => '2026-11-07',
                'notes' => [
                    'download.v15_note_1',
                    'download.v15_note_2',
                    'download.v15_note_3',
                    'download.v15_note_4',
                    'download.v15_note_5',
                ],
            ],
        ];

        $versions = [];
        foreach ($history as $entry) {
            $current = version_compare((string) $entry['version'], FORTRESS_VERSION, '==');
            $versions[] = [
                'version' => (string) $entry['version'],
                'date' => (string) $entry['date'],
                'current' => $current,
                'available' => $current,
                'notes' => array_map(static fn (string $key): string => t($key), $entry['notes']),
            ];
        }

        return $versions;
    }

    public static function path(): string
    {
        return FORTRESS_STORAGE . '/cache/release/' . self::fileName();
    }

    /**
     * Build the archive when it is missing or older than the sources.
     *
     * @return array{name: string, path: string, size: int, size_label: string, version: string, built_at: int, built: bool}
     */
    public static function ensure(): array
    {
        $target = self::path();
        $existing = is_file($target) ? (int) filemtime($target) : 0;

        [$files, $newest] = self::collect();

        if ($existing > 0 && $existing >= $newest) {
            return self::meta($target, $existing, false);
        }

        $directory = dirname($target);
        if (!is_dir($directory) && !@mkdir($directory, 0750, true) && !is_dir($directory)) {
            throw new \RuntimeException('Unable to create the release directory.');
        }

        $temporary = $target . '.' . bin2hex(random_bytes(4)) . '.tmp';
        $zip = new Zip($temporary);
        foreach (self::RUNTIME_DIRECTORIES as $runtime) {
            $zip->addEmptyDir(self::ARCHIVE_ROOT . '/storage' . ($runtime === '' ? '' : '/' . $runtime), self::ARCHIVE_EPOCH);
        }
        foreach (self::RUNTIME_FILES as $runtimeFile) {
            $source = FORTRESS_ROOT . '/' . $runtimeFile;
            if (is_file($source)) {
                $zip->addFile(self::ARCHIVE_ROOT . '/' . $runtimeFile, $source);
            }
        }
        foreach ($files as $relative => $absolute) {
            $zip->addFile(self::ARCHIVE_ROOT . '/' . $relative, $absolute);
        }
        $zip->close();

        if (!@rename($temporary, $target)) {
            @unlink($temporary);
            throw new \RuntimeException('Unable to publish the release archive.');
        }
        @chmod($target, 0640);

        /* Drop archives of previous versions, keep the directory tidy. */
        foreach (glob($directory . '/fortress-cms-*.zip') ?: [] as $stale) {
            if ($stale !== $target) {
                @unlink($stale);
            }
        }

        clearstatcache(true, $target);
        return self::meta($target, (int) filemtime($target), true);
    }

    /**
     * Metadata only — never built, never written. Safe to call on every request
     * when the archive is not needed yet.
     *
     * @return array{name: string, path: string, size: int, size_label: string, version: string, ready: bool}
     */
    public static function info(): array
    {
        $target = self::path();
        $size = is_file($target) ? (int) filesize($target) : 0;

        return [
            'name' => self::fileName(),
            'path' => $target,
            'size' => $size,
            'size_label' => $size > 0 ? human_size($size) : human_size(self::estimate()),
            'version' => FORTRESS_VERSION,
            'ready' => $size > 0,
        ];
    }

    /** Rough compressed size, used for the hero card before the first build. */
    private static function estimate(): int
    {
        [$files] = self::collect();
        $packed = ['woff2', 'woff', 'png', 'jpg', 'jpeg', 'gif', 'webp', 'avif', 'zip', 'gz', 'mp4', 'webm', 'mp3', 'pdf'];
        $total = 24 * 1024;
        foreach ($files as $absolute) {
            $size = (int) @filesize($absolute);
            $extension = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
            $total += in_array($extension, $packed, true) ? $size : (int) ($size * 0.26);
        }
        return (int) max(48 * 1024, $total);
    }

    /**
     * @return array{0: array<string, string>, 1: int} relative => absolute, newest mtime
     */
    private static function collect(): array
    {
        $root = FORTRESS_ROOT;
        $files = [];
        /* Staleness is decided from what the archive actually ships: the files
           below, their directories, and the two runtime files. The project
           root's own mtime is deliberately ignored — building an export into
           dist/ bumps it, which used to rebuild the archive (and its hash) on
           every export for no content change. */
        $newest = 0;

        foreach (scandir($root) ?: [] as $entry) {
            if (in_array($entry, self::SKIP_DIRECTORIES, true)) {
                continue;
            }
            $newest = max($newest, (int) @filemtime($root . '/' . $entry));
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveCallbackFilterIterator(
                new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                static function (\SplFileInfo $file) use ($root, &$newest): bool {
                    $relative = self::relative($root, $file->getPathname());
                    if ($relative === '') {
                        /* The project root itself: traverse it, but never take
                           its mtime — creating or deleting dist/ would then
                           rebuild the archive with identical content. */
                        return true;
                    }
                    $first = explode('/', $relative)[0] ?? '';
                    if ($file->isDir()) {
                        if (in_array($first, self::SKIP_DIRECTORIES, true)) {
                            return false;
                        }
                        /* A deleted file updates its parent directory's mtime, so
                           watching directories is what makes a stale archive —
                           one that still contains a theme removed from disk —
                           rebuild instead of being served. */
                        $newest = max($newest, (int) $file->getMTime());

                        return true;
                    }

                    return true;
                }
            ),
            \RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            if (!$file->isFile()) {
                continue;
            }
            $absolute = $file->getPathname();
            $relative = self::relative($root, $absolute);
            if ($relative === '' || in_array($file->getFilename(), self::SKIP_FILES, true)) {
                continue;
            }
            if (str_ends_with(strtolower($relative), '.zip') || str_contains($relative, '/.git/')) {
                continue;
            }
            $files[$relative] = $absolute;
            $newest = max($newest, (int) $file->getMTime());
        }

        ksort($files);

        foreach (self::SIGNATURE as $signature) {
            $path = $root . '/' . $signature;
            if (is_file($path)) {
                $newest = max($newest, (int) filemtime($path));
            }
        }

        return [$files, $newest];
    }

    private static function relative(string $root, string $path): string
    {
        $root = rtrim(str_replace('\\', '/', $root), '/');
        $path = str_replace('\\', '/', $path);
        return ltrim(substr($path, strlen($root)), '/');
    }

    /** @return array{name: string, path: string, size: int, size_label: string, version: string, built_at: int, built: bool} */
    private static function meta(string $path, int $builtAt, bool $built): array
    {
        $size = (int) @filesize($path);

        return [
            'name' => self::fileName(),
            'path' => $path,
            'size' => $size,
            'size_label' => human_size($size),
            'version' => FORTRESS_VERSION,
            'built_at' => $builtAt,
            'built' => $built,
        ];
    }
}
