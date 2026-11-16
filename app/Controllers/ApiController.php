<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\ApiKey;
use Fortress\Core\App;
use Fortress\Core\Audit;
use Fortress\Core\Auth;
use Fortress\Core\Content;
use Fortress\Core\Database;
use Fortress\Core\Hooks;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Media;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;

final class ApiController
{
    private ?array $key = null;

    public function __construct(private Request $request)
    {
    }

    public function health(array $params = []): Response
    {
        $database = 'up';
        try {
            $this->db()->value('SELECT 1');
        } catch (\Throwable) {
            $database = 'down';
        }
        return Response::json([
            'ok' => $database === 'up',
            'name' => 'Fortress CMS API',
            'version' => FORTRESS_VERSION,
            'php' => PHP_VERSION,
            'database' => $database,
            'locales' => Settings::enabledLocales(),
            'time' => now_iso(),
        ], $database === 'up' ? 200 : 503);
    }

    public function locales(array $params = []): Response
    {
        $data = [];
        foreach (Settings::enabledLocales() as $locale) {
            $data[] = [
                'code' => $locale,
                'name' => I18n::englishName($locale),
                'native' => I18n::nativeName($locale),
                'default' => $locale === Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE),
            ];
        }
        return Response::json(['data' => $data]);
    }

    public function listContent(array $params = []): Response
    {
        $key = $this->authenticate('content:read');
        $canWrite = in_array('content:write', $key['scopes_array'], true);

        $status = (string) $this->request->query('status', '');
        if (!$canWrite) {
            $status = 'published';
        } elseif (!in_array($status, ['draft', 'published'], true)) {
            $status = null;
        }
        $type = (string) $this->request->query('type', '');
        $locale = (string) $this->request->query('locale', '');
        if ($locale !== '' && !I18n::valid($locale)) {
            throw new HttpException(422, 'Unknown locale.');
        }

        $page = max(1, $this->request->integer('page', 1));
        $perPage = max(1, min(50, $this->request->integer('per_page', 10)));
        $result = Content::paginate([
            'type' => in_array($type, ['page', 'post'], true) ? $type : null,
            'status' => $status,
            'locale' => $locale !== '' ? $locale : null,
            'q' => mb_substr((string) $this->request->query('q', ''), 0, 100),
            'page' => $page,
            'per_page' => $perPage,
        ]);

        return Response::json([
            'data' => array_map([$this, 'summary'], $result['items']),
            'meta' => [
                'page' => $result['page'],
                'per_page' => $result['per_page'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
        ]);
    }

    public function getContent(array $params): Response
    {
        $key = $this->authenticate('content:read');
        $content = Content::find((int) ($params['id'] ?? 0));
        if ($content === null) {
            throw new HttpException(404, 'Content not found.');
        }
        if (!in_array('content:write', $key['scopes_array'], true)) {
            $published = $content['status'] === 'published'
                && ($content['published_at'] === null || strtotime((string) $content['published_at']) <= time());
            if (!$published) {
                throw new HttpException(404, 'Content not found.');
            }
        }
        return Response::json(['data' => Content::toApi($content)]);
    }

    public function createContent(array $params = []): Response
    {
        $key = $this->authenticate('content:write');
        $payload = $this->jsonBody();
        $payload['id'] = null;
        $result = $this->saveContent($payload, $key);
        return Response::json(['data' => Content::toApi($result)], 201);
    }

    public function updateContent(array $params): Response
    {
        $key = $this->authenticate('content:write');
        $id = (int) ($params['id'] ?? 0);
        $existing = Content::find($id);
        if ($existing === null) {
            throw new HttpException(404, 'Content not found.');
        }
        $payload = $this->jsonBody();
        $payload['id'] = $id;

        $payload['type'] = $payload['type'] ?? $existing['type'];
        $payload['status'] = $payload['status'] ?? $existing['status'];
        $payload['featured_image'] = $payload['featured_image'] ?? $existing['featured_image'];
        $payload['in_menu'] = $payload['in_menu'] ?? (bool) $existing['in_menu'];
        $payload['menu_order'] = $payload['menu_order'] ?? (int) $existing['menu_order'];
        $payload['is_home'] = $payload['is_home'] ?? (bool) $existing['is_home'];
        $payload['published_at'] = $payload['published_at'] ?? $existing['published_at'];
        if (!isset($payload['translations']) && isset($existing['translations'])) {
            $payload['translations'] = $existing['translations'];
        }

        $result = $this->saveContent($payload, $key);
        return Response::json(['data' => Content::toApi($result)]);
    }

    public function deleteContent(array $params): Response
    {
        $key = $this->authenticate('content:write');
        $id = (int) ($params['id'] ?? 0);
        $content = Content::find($id);
        if ($content === null) {
            throw new HttpException(404, 'Content not found.');
        }
        Content::delete($id, (int) ($key['created_by'] ?? 0), 'api-key:' . ($key['label'] ?? $id));
        Audit::log($this->db(), 'api.content_deleted', 'content:' . $id, ['key_id' => (int) $key['id']]);
        return Response::noContent();
    }

    public function listMedia(array $params = []): Response
    {
        $this->authenticate('media:read');
        $page = max(1, $this->request->integer('page', 1));
        $result = Media::paginate($page, 24);
        return Response::json([
            'data' => array_map(static fn (array $row): array => [
                'id' => (int) $row['id'],
                'filename' => $row['filename'],
                'original_name' => $row['original_name'],
                'mime' => $row['mime'],
                'size' => (int) $row['size'],
                'width' => (int) $row['width'],
                'height' => (int) $row['height'],
                'alt' => $row['alt'],
                'url' => Media::url($row, true),
                'created_at' => $row['created_at'],
            ], $result['items']),
            'meta' => [
                'page' => $result['page'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
        ]);
    }

    public function uploadMedia(array $params = []): Response
    {
        $key = $this->authenticate('media:write');
        $file = $this->request->file('file');
        if ($file === null) {
            throw new HttpException(422, 'Missing multipart "file" field.');
        }
        $media = Media::upload($file, (int) ($key['created_by'] ?? 0));
        Audit::log($this->db(), 'api.media_uploaded', 'media:' . $media['id'], ['key_id' => (int) $key['id']]);
        return Response::json([
            'data' => [
                'id' => (int) $media['id'],
                'filename' => $media['filename'],
                'mime' => $media['mime'],
                'size' => (int) $media['size'],
                'alt' => $media['alt'],
                'url' => Media::url($media, true),
            ],
        ], 201);
    }

    public function deleteMedia(array $params): Response
    {
        $key = $this->authenticate('media:write');
        $id = (int) ($params['id'] ?? 0);
        if (!Media::delete($id)) {
            throw new HttpException(404, 'Media not found.');
        }
        Audit::log($this->db(), 'api.media_deleted', 'media:' . $id, ['key_id' => (int) $key['id']]);
        return Response::noContent();
    }

    public function plugins(array $params = []): Response
    {
        $this->authenticate('plugins:read');
        $manager = App::$plugins;
        if ($manager === null) {
            throw new HttpException(500);
        }
        $plugins = [];
        foreach ($manager->all() as $plugin) {
            $manifest = $plugin['manifest'];
            unset($manifest['_dir'], $manifest['_checksum']);
            $plugins[] = [
                'name' => $plugin['name'],
                'title' => $plugin['title'],
                'version' => $plugin['version'],
                'enabled' => $plugin['enabled'],
                'loaded' => $plugin['loaded'],
                'author' => $plugin['author'],
                'capabilities' => $plugin['capabilities'],
                'requires' => $plugin['requires'],
            ];
        }
        return Response::json([
            'data' => $plugins,
            'meta' => [
                'hooks' => Hooks::registered(),
                'cms_version' => FORTRESS_VERSION,
                'php' => PHP_VERSION,
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function authenticate(string $scope): array
    {
        if ($this->key !== null) {
            ApiKey::requireScope($this->key, $scope);
            return $this->key;
        }
        $key = ApiKey::authenticate($this->db(), $this->request);
        ApiKey::requireScope($key, $scope);
        $this->key = $key;
        return $key;
    }

    private function db(): Database
    {
        if (App::$db === null) {
            throw new HttpException(500);
        }
        return App::$db;
    }

    /** @return array<string, mixed> */
    private function jsonBody(): array
    {
        $raw = file_get_contents('php://input');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new HttpException(400, 'Invalid JSON body.');
            }
            return $decoded;
        }
        if ($this->request->post !== []) {
            return $this->request->post;
        }
        throw new HttpException(400, 'A JSON body is required.');
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    private function saveContent(array $payload, array $key): array
    {
        $translations = $payload['translations'] ?? [];
        if (!is_array($translations)) {
            throw new HttpException(422, 'The translations field must be an object or array.');
        }

        $normalized = [];
        foreach ($translations as $locale => $row) {
            if (is_int($locale) && is_array($row) && isset($row['locale'])) {
                $locale = (string) $row['locale'];
            }
            if (!I18n::valid((string) $locale) || !is_array($row)) {
                continue;
            }
            $normalized[(string) $locale] = [
                'title' => (string) ($row['title'] ?? ''),
                'slug' => (string) ($row['slug'] ?? ''),
                'excerpt' => (string) ($row['excerpt'] ?? ''),
                'body_md' => (string) ($row['body_md'] ?? ($row['body'] ?? '')),
                'seo_title' => (string) ($row['seo_title'] ?? ''),
                'seo_description' => (string) ($row['seo_description'] ?? ''),
            ];
        }

        $data = [
            'id' => isset($payload['id']) && (int) $payload['id'] > 0 ? (int) $payload['id'] : null,
            'type' => (string) ($payload['type'] ?? 'page'),
            'status' => (string) ($payload['status'] ?? 'draft'),
            'featured_image' => (int) ($payload['featured_image'] ?? 0),
            'in_menu' => (bool) ($payload['in_menu'] ?? false),
            'menu_order' => (int) ($payload['menu_order'] ?? 0),
            'is_home' => (bool) ($payload['is_home'] ?? false),
            'published_at' => (string) ($payload['published_at'] ?? ''),
            'translations' => $normalized,
        ];

        /* AI transparency travels with the content, never silently. */
        if (array_key_exists('ai_generated', $payload)) {
            $data['ai_generated'] = (bool) $payload['ai_generated'];
        }
        if (array_key_exists('ai_watermark', $payload)) {
            $data['ai_watermark'] = (bool) $payload['ai_watermark'];
        }

        if (!in_array($data['type'], ['page', 'post'], true)) {
            throw new HttpException(422, 'The type must be "page" or "post".');
        }
        if (!in_array($data['status'], ['draft', 'published'], true)) {
            throw new HttpException(422, 'The status must be "draft" or "published".');
        }

        $result = Content::save($data, (int) ($key['created_by'] ?? 0), 'api-key:' . ($key['label'] ?? $key['id']));
        if (!$result['ok']) {
            throw new HttpException(422, implode(' ', $result['errors'] ?? ['Validation failed.']));
        }
        Audit::log($this->db(), $data['id'] === null ? 'api.content_created' : 'api.content_updated', 'content:' . $result['id'], ['key_id' => (int) $key['id']]);
        return $result['content'];
    }

    /** @return array<string, mixed> */
    private function summary(array $content): array
    {
        $translations = [];
        foreach (($content['translations'] ?? []) as $locale => $row) {
            $translations[$locale] = [
                'title' => $row['title'],
                'slug' => $row['slug'],
                'excerpt' => $row['excerpt'],
                'seo_title' => $row['seo_title'],
                'seo_description' => $row['seo_description'],
            ];
        }
        return [
            'id' => (int) $content['id'],
            'type' => $content['type'],
            'status' => $content['status'],
            'featured_image' => $content['featured_image'] === null ? null : (int) $content['featured_image'],
            'published_at' => $content['published_at'],
            'updated_at' => $content['updated_at'],
            'translations' => $translations,
        ];
    }
}
