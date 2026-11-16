<?php

declare(strict_types=1);

namespace Fortress\Plugin;

use Fortress\Core\App;
use Fortress\Core\Audit;
use Fortress\Core\Database;
use Fortress\Core\ZipReader;

/**
 * Install a plugin from an uploaded ZIP.
 *
 * A plugin is PHP code that runs with the privileges of the CMS, so this
 * installer is not a sandbox — it is a gate. It refuses anything it cannot
 * verify, never overwrites an existing plugin, and leaves the new plugin
 * **disabled**: code is only loaded after an explicit click in the panel.
 *
 * The archive layout is the same as the folder layout:
 *
 *     my-plugin.zip
 *     └── my-plugin/
 *         ├── plugin.json      manifest (name, entry, class, version, title)
 *         └── my-plugin.php    entry point
 *
 * A flat archive (`plugin.json` at the root) is also accepted; the folder name
 * then comes from the manifest.
 */
final class PluginInstaller
{
    /** Hard ceiling for the uploaded archive. */
    public const MAX_BYTES = 10485760; // 10 MB

    /** Only these extensions may land on disk. Anything else is refused. */
    private const ALLOWED_EXTENSIONS = [
        'php', 'json', 'css', 'js', 'map', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'ico',
        'md', 'txt', 'po', 'mo', 'ini', 'yml', 'yaml',
    ];

    /** True when the panel may accept an upload at all. */
    public static function enabled(): bool
    {
        return (bool) App::config('security.plugin_upload', true);
    }

    /**
     * @param array<string, mixed> $file $_FILES entry
     * @return array{ok: bool, name?: string, message?: string}
     */
    public static function install(array $file, int $userId, string $email): array
    {
        if (!self::enabled()) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.disabled')];
        }

        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.too_large', [':max' => (string) (int) (self::MAX_BYTES / 1048576)])];
        }
        if ($error !== UPLOAD_ERR_OK) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.invalid')];
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $original = strtolower((string) ($file['name'] ?? ''));
        if ($tmp === '' || !is_uploaded_file($tmp)) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.invalid')];
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.too_large', [':max' => (string) (int) (self::MAX_BYTES / 1048576)])];
        }
        if (!str_ends_with($original, '.zip')) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.not_zip')];
        }
        $signature = (string) file_get_contents($tmp, false, null, 0, 4);
        if ($signature !== "PK\x03\x04") {
            return ['ok' => false, 'message' => t('admin.plugins.upload.not_zip')];
        }

        try {
            $reader = new ZipReader($tmp);
            $files = $reader->files();
        } catch (\RuntimeException $exception) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.unreadable', [':reason' => $exception->getMessage()])];
        }

        if ($files === []) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.empty')];
        }

        /* Strip a single wrapping directory: almost every archive has one. */
        $files = self::stripWrapper($files);

        $manifestRaw = $files['plugin.json'] ?? null;
        if ($manifestRaw === null) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.no_manifest')];
        }
        $manifest = json_decode($manifestRaw, true);
        if (!is_array($manifest)) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.bad_manifest')];
        }

        $name = (string) ($manifest['name'] ?? '');
        if (preg_match('/^[a-z0-9][a-z0-9-]{1,63}$/', $name) !== 1) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.bad_name')];
        }
        foreach (['version', 'entry', 'class', 'title'] as $required) {
            if (!isset($manifest[$required])) {
                return ['ok' => false, 'message' => t('admin.plugins.upload.missing_field', [':field' => $required])];
            }
        }
        $entry = (string) $manifest['entry'];
        if ($entry !== basename($entry) || !str_ends_with($entry, '.php') || !isset($files[$entry])) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.bad_entry')];
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]*$/', (string) $manifest['class']) !== 1) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.bad_class')];
        }
        $requires = is_array($manifest['requires'] ?? null) ? $manifest['requires'] : [];
        if (isset($requires['php']) && !PluginManager::satisfies(PHP_VERSION, (string) $requires['php'])) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.needs_php', [':version' => (string) $requires['php']])];
        }
        if (isset($requires['cms']) && !PluginManager::satisfies(FORTRESS_VERSION, (string) $requires['cms'])) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.needs_cms', [':version' => (string) $requires['cms']])];
        }

        foreach (array_keys($files) as $path) {
            $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
            if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
                return ['ok' => false, 'message' => t('admin.plugins.upload.bad_file', [':file' => $path])];
            }
        }

        $target = FORTRESS_PLUGINS . '/' . $name;
        if (is_dir($target)) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.exists', [':name' => $name])];
        }
        if (!is_dir(FORTRESS_PLUGINS) && !@mkdir(FORTRESS_PLUGINS, 0755, true)) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.storage')];
        }
        if (!@mkdir($target, 0755, true)) {
            return ['ok' => false, 'message' => t('admin.plugins.upload.storage')];
        }

        $written = [];
        try {
            foreach ($files as $path => $contents) {
                $absolute = $target . '/' . $path;
                $directory = dirname($absolute);
                if (!is_dir($directory) && !@mkdir($directory, 0755, true)) {
                    throw new \RuntimeException('Cannot create ' . $path);
                }
                /* Belt and braces: ZipReader already refused traversal, this is
                   the second lock on the same door. */
                $real = realpath($directory);
                $root = realpath($target);
                if ($real === false || $root === false || !str_starts_with($real, $root)) {
                    throw new \RuntimeException('Path escapes the plugin folder: ' . $path);
                }
                if (@file_put_contents($absolute, $contents) === false) {
                    throw new \RuntimeException('Cannot write ' . $path);
                }
                @chmod($absolute, 0644);
                $written[] = $absolute;
            }
        } catch (\RuntimeException $exception) {
            foreach ($written as $path) {
                @unlink($path);
            }
            self::removeDirectory($target);
            return ['ok' => false, 'message' => t('admin.plugins.upload.storage')];
        }

        /* Installed but inert: enabling is a separate, explicit decision. */
        $db = App::$db;
        if ($db instanceof Database) {
            Audit::log($db, 'plugin.installed', 'plugin:' . $name, [
                'version' => (string) $manifest['version'],
                'files' => count($written),
            ], $userId, $email);
        }

        return ['ok' => true, 'name' => $name];
    }

    /**
     * Remove a single common top-level directory, when there is one.
     *
     * @param array<string, string> $files
     * @return array<string, string>
     */
    private static function stripWrapper(array $files): array
    {
        if (isset($files['plugin.json'])) {
            return $files;
        }

        $prefix = null;
        foreach (array_keys($files) as $path) {
            $slash = strpos($path, '/');
            if ($slash === false) {
                return $files; // mixed layout: let the manifest check answer
            }
            $head = substr($path, 0, $slash);
            if ($prefix === null) {
                $prefix = $head;
            } elseif ($prefix !== $head) {
                return $files;
            }
        }
        if ($prefix === null || $prefix === '') {
            return $files;
        }

        $stripped = [];
        foreach ($files as $path => $contents) {
            $stripped[substr($path, strlen($prefix) + 1)] = $contents;
        }

        return $stripped;
    }

    private static function removeDirectory(string $directory): void
    {
        foreach (glob($directory . '/*') ?: [] as $path) {
            if (is_dir($path)) {
                self::removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($directory);
    }
}
