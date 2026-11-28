<?php

declare(strict_types=1);

namespace Fortress\Core;

use PDOException;

final class Content
{
    private static ?Database $db = null;

    public static function boot(Database $db): void
    {
        self::$db = $db;
    }

    private static function db(): Database
    {
        if (self::$db === null) {
            throw new \RuntimeException('Content is not initialized.');
        }
        return self::$db;
    }

    public static function find(int $id): ?array
    {
        $row = self::db()->fetch('SELECT * FROM content WHERE id = ?', [$id]);
        if ($row === null) {
            return null;
        }
        return self::withTranslations($row, I18n::locale());
    }

    public static function findBySlug(string $slug, string $locale, bool $publishedOnly = true): ?array
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $sql = 'SELECT c.* FROM content c
                JOIN content_translations t ON t.content_id = c.id
                WHERE t.slug = ? AND t.locale IN (?, ?)'
            . ($publishedOnly ? " AND c.status = 'published' AND (c.published_at IS NULL OR c.published_at <= ?)" : '')
            . ' ORDER BY CASE WHEN t.locale = ? THEN 0 ELSE 1 END LIMIT 1';
        $params = [$slug, $locale, $default];
        if ($publishedOnly) {
            $params[] = now_iso();
        }
        $params[] = $locale;
        $row = self::db()->fetch($sql, $params);
        if ($row === null) {
            return null;
        }
        return self::withTranslations($row, $locale);
    }

    /**
     * Resolve a slug across every locale: used by LLMs exports where the
     * filename must always match the article, whatever its language.
     */
    public static function findByLocalizedSlug(string $slug): ?array
    {
        $row = self::db()->fetch(
            "SELECT c.*, t.locale AS matched_locale FROM content c
             JOIN content_translations t ON t.content_id = c.id
             WHERE t.slug = ? AND c.status = 'published'
             AND (c.published_at IS NULL OR c.published_at <= ?)
             ORDER BY c.id ASC LIMIT 1",
            [$slug, now_iso()]
        );
        if ($row === null) {
            return null;
        }
        $locale = (string) $row['matched_locale'];
        unset($row['matched_locale']);
        return self::withTranslations($row, $locale);
    }

    public static function homePage(string $locale): ?array
    {
        $now = now_iso();
        $row = self::db()->fetch(
            "SELECT * FROM content WHERE type = 'page' AND status = 'published'
             AND (published_at IS NULL OR published_at <= ?) AND is_home = 1 ORDER BY id ASC LIMIT 1",
            [$now]
        );
        if ($row === null) {
            $row = self::db()->fetch(
                "SELECT * FROM content WHERE type = 'page' AND status = 'published'
                 AND (published_at IS NULL OR published_at <= ?) AND id IN (
                    SELECT content_id FROM content_translations WHERE slug = 'home' AND locale = ?
                 ) LIMIT 1",
                [$now, Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)]
            );
        }
        return $row === null ? null : self::withTranslations($row, $locale);
    }

    /**
     * @param array{type?: string, status?: string, locale?: string, q?: string, page?: int, per_page?: int} $options
     * @return array{items: list<array<string, mixed>>, total: int, page: int, per_page: int, pages: int}
     */
    public static function paginate(array $options = []): array
    {
        $db = self::db();
        $locale = I18n::valid($options['locale'] ?? null) ? (string) $options['locale'] : I18n::locale();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $page = max(1, (int) ($options['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($options['per_page'] ?? 10)));
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($options['type']) && in_array($options['type'], ['page', 'post'], true)) {
            $where[] = 'c.type = ?';
            $params[] = $options['type'];
        }
        if (!empty($options['status']) && in_array($options['status'], ['draft', 'published'], true)) {
            $where[] = 'c.status = ?';
            $params[] = $options['status'];
            if ($options['status'] === 'published' && empty($options['admin'])) {
                $where[] = '(c.published_at IS NULL OR c.published_at <= ?)';
                $params[] = now_iso();
            }
        }
        if (!empty($options['q'])) {
            $likeOp = $db->like();
            $where[] = 'EXISTS (SELECT 1 FROM content_translations s WHERE s.content_id = c.id AND (s.title ' . $likeOp . ' ? OR s.excerpt ' . $likeOp . ' ? OR s.body_md ' . $likeOp . ' ?))';
            $like = '%' . $options['q'] . '%';
            array_push($params, $like, $like, $like);
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) $db->value('SELECT COUNT(*) FROM content c' . $sqlWhere, $params);
        $order = !empty($options['type']) && $options['type'] === 'page'
            ? 'c.menu_order ASC, c.updated_at DESC'
            : 'COALESCE(c.published_at, c.updated_at) DESC';

        $rows = $db->fetchAll(
            'SELECT c.* FROM content c' . $sqlWhere . ' ORDER BY ' . $order . ' LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        $translations = self::bulkTranslations(array_map(static fn (array $r): int => (int) $r['id'], $rows));
        $items = [];
        foreach ($rows as $row) {
            $items[] = self::attach($row, $translations[(int) $row['id']] ?? [], $locale, $default);
        }

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function menu(string $locale): array
    {
        $db = self::db();
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $rows = $db->fetchAll(
            "SELECT * FROM content WHERE type = 'page' AND status = 'published'
             AND (published_at IS NULL OR published_at <= ?) AND in_menu = 1
             ORDER BY menu_order ASC, id ASC",
            [now_iso()]
        );
        $translations = self::bulkTranslations(array_map(static fn (array $r): int => (int) $r['id'], $rows));
        $items = [];
        foreach ($rows as $row) {
            $item = self::attach($row, $translations[(int) $row['id']] ?? [], $locale, $default);
            if (!empty($item['translation']['title'])) {
                $items[] = [
                    'id' => (int) $row['id'],
                    'title' => (string) $item['translation']['title'],
                    'slug' => (string) $item['translation']['slug'],
                    'url' => self::url($item, $locale),
                    'is_home' => (int) $row['is_home'] === 1,
                ];
            }
        }
        return $items;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{ok: bool, id?: int, errors?: list<string>, content?: array<string, mixed>}
     */
    public static function save(array $data, int $actorId, string $actorEmail): array
    {
        $db = self::db();
        $errors = [];

        $id = isset($data['id']) && $data['id'] !== null && $data['id'] !== '' ? (int) $data['id'] : null;
        $type = in_array($data['type'] ?? '', ['page', 'post'], true) ? (string) $data['type'] : 'page';
        $status = in_array($data['status'] ?? '', ['draft', 'published'], true) ? (string) $data['status'] : 'draft';
        $featured = isset($data['featured_image']) && (int) $data['featured_image'] > 0 ? (int) $data['featured_image'] : null;
        $inMenu = !empty($data['in_menu']);
        $menuOrder = max(0, min(999, (int) ($data['menu_order'] ?? 0)));
        $isHome = $type === 'page' && !empty($data['is_home']);
        $autoPublish = !empty($data['auto_publish']);
        $aiGenerated = !empty($data['ai_generated']);
        $aiWatermark = array_key_exists('ai_watermark', $data) ? !empty($data['ai_watermark']) : $aiGenerated;

        if ($featured !== null && $db->value('SELECT COUNT(*) FROM media WHERE id = ?', [$featured]) === 0) {
            $featured = null;
        }

        if ($id !== null && $db->value('SELECT COUNT(*) FROM content WHERE id = ?', [$id]) === 0) {
            return ['ok' => false, 'errors' => [t('content.not_found')]];
        }

        $locales = Settings::enabledLocales();
        $defaultLocale = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        if (!in_array($defaultLocale, $locales, true)) {
            $locales[] = $defaultLocale;
        }

        $inputTranslations = is_array($data['translations'] ?? null) ? $data['translations'] : [];
        $clean = [];
        $seenSlugs = [];

        foreach ($locales as $locale) {
            $row = is_array($inputTranslations[$locale] ?? null) ? $inputTranslations[$locale] : [];
            $title = trim((string) ($row['title'] ?? ''));
            $body = (string) ($row['body_md'] ?? '');
            $excerpt = trim((string) ($row['excerpt'] ?? ''));
            $slugInput = trim((string) ($row['slug'] ?? ''));

            if ($title === '' && $body === '' && $slugInput === '') {
                continue;
            }
            if ($title === '') {
                $errors[] = t('content.title_required_locale', [':locale' => strtoupper($locale)]);
                continue;
            }
            if (mb_strlen($title) > 200) {
                $errors[] = t('content.title_too_long', [':locale' => strtoupper($locale)]);
            }

            $slug = $slugInput !== '' ? Str::slug($slugInput) : Str::uniqueSlug($title);
            if ($slug === '' || !Str::validSlug($slug)) {
                $errors[] = t('content.slug_invalid', [':locale' => strtoupper($locale)]);
                continue;
            }
            if (isset($seenSlugs[$locale . ':' . $slug])) {
                $errors[] = t('content.slug_duplicate_locale', [':slug' => $slug]);
                continue;
            }
            $seenSlugs[$locale . ':' . $slug] = true;

            $existing = $db->fetch(
                'SELECT content_id FROM content_translations WHERE locale = ? AND slug = ? LIMIT 1',
                [$locale, $slug]
            );
            if ($existing !== null && (int) $existing['content_id'] !== (int) $id) {
                $errors[] = t('content.slug_taken', [':slug' => $slug, ':locale' => strtoupper($locale)]);
                continue;
            }

            $body = str_replace("\r\n", "\n", $body);
            if (strlen($body) > 500000) {
                $errors[] = t('content.body_too_long', [':locale' => strtoupper($locale)]);
                continue;
            }
            if ($excerpt === '') {
                $excerpt = Str::limit(Markdown::plain($body), 220);
            }
            $seoTitle = trim((string) ($row['seo_title'] ?? ''));
            $seoDescription = trim((string) ($row['seo_description'] ?? ''));

            $clean[$locale] = [
                'locale' => $locale,
                'title' => $title,
                'slug' => $slug,
                'excerpt' => mb_substr($excerpt, 0, 500),
                'body_md' => $body,
                'body_html' => Hooks::applyFilters('content.render', Markdown::render($body), ['locale' => $locale, 'title' => $title, 'body_md' => $body]),
                'seo_title' => $seoTitle === '' ? null : mb_substr($seoTitle, 0, 255),
                'seo_description' => $seoDescription === '' ? null : mb_substr($seoDescription, 0, 500),
            ];
        }

        if (!isset($clean[$defaultLocale])) {
            $errors[] = t('content.default_locale_required', [':locale' => strtoupper($defaultLocale)]);
        }

        $publishedAt = self::normalizeDate($data['published_at'] ?? null);
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = now_iso();
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => array_values(array_unique($errors))];
        }

        try {
            $db->transaction(static function (Database $db) use (&$id, $type, $status, $actorId, $featured, $inMenu, $menuOrder, $isHome, $publishedAt, $clean, $locales, $autoPublish, $aiGenerated, $aiWatermark): void {
                $now = now_iso();
                $payload = [
                    'type' => $type,
                    'status' => $status,
                    'author_id' => $actorId,
                    'featured_image' => $featured,
                    'in_menu' => $inMenu ? 1 : 0,
                    'menu_order' => $menuOrder,
                    'is_home' => $isHome ? 1 : 0,
                    'auto_publish' => $autoPublish ? 1 : 0,
                    'ai_generated' => $aiGenerated ? 1 : 0,
                    'ai_watermark' => $aiWatermark ? 1 : 0,
                    'updated_at' => $now,
                    'published_at' => $publishedAt,
                ];

                if ($id === null) {
                    $payload['created_at'] = $now;
                    $id = $db->insert('content', $payload);
                } else {
                    $db->update('content', $payload, ['id' => $id]);
                }

                if ($isHome) {
                    $db->run('UPDATE content SET is_home = 0 WHERE id <> ?', [$id]);
                }

                $placeholders = implode(',', array_fill(0, count($locales), '?'));
                $db->run(
                    'DELETE FROM content_translations WHERE content_id = ? AND locale IN (' . $placeholders . ')',
                    array_merge([$id], $locales)
                );
                foreach ($clean as $translation) {
                    $translation['content_id'] = $id;
                    $db->insert('content_translations', $translation);
                }
            });
        } catch (PDOException $e) {
            error_log('[content] ' . $e->getMessage());
            return ['ok' => false, 'errors' => [t('content.slug_conflict')]];
        }

        $content = self::find((int) $id);
        Audit::log($db, 'content.saved', 'content:' . $id, ['type' => $type, 'status' => $status], $actorId, $actorEmail);
        Hooks::doAction('content.saved', $content, ['id' => $actorId, 'email' => $actorEmail]);

        return ['ok' => true, 'id' => (int) $id, 'content' => $content];
    }

    public static function delete(int $id, int $actorId, string $actorEmail): bool
    {
        $db = self::db();
        $content = self::find($id);
        if ($content === null) {
            return false;
        }
        $db->transaction(static function (Database $db) use ($id): void {
            $db->delete('content_translations', ['content_id' => $id]);
            $db->delete('content', ['id' => $id]);
        });
        Audit::log($db, 'content.deleted', 'content:' . $id, ['type' => $content['type']], $actorId, $actorEmail);
        Hooks::doAction('content.deleted', $content, ['id' => $actorId, 'email' => $actorEmail]);
        return true;
    }

    public static function setStatus(int $id, string $status, int $actorId, string $actorEmail): bool
    {
        if (!in_array($status, ['draft', 'published'], true)) {
            return false;
        }
        $db = self::db();
        $content = self::find($id);
        if ($content === null) {
            return false;
        }
        $payload = ['status' => $status, 'updated_at' => now_iso()];
        if ($status === 'published' && empty($content['published_at'])) {
            $payload['published_at'] = now_iso();
        }
        $db->update('content', $payload, ['id' => $id]);
        Audit::log($db, 'content.status', 'content:' . $id, ['status' => $status], $actorId, $actorEmail);
        Hooks::doAction('content.status', self::find($id), $status);
        return true;
    }

    public static function url(array $content, ?string $locale = null): string
    {
        $translation = $content['translation'] ?? [];
        $slug = (string) ($translation['slug'] ?? '');
        if ($slug === '') {
            return $locale !== null && $locale !== Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)
                ? url('/' . $locale)
                : url('/');
        }
        if (($content['type'] ?? 'page') === 'post') {
            return url('/blog/' . $slug);
        }
        if ((int) ($content['is_home'] ?? 0) === 1 && Settings::get('home_mode') === 'page') {
            return url($locale !== null && $locale !== Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE) ? '/' . $locale : '/');
        }
        return url('/' . $slug);
    }

    public static function translations(int $id): array
    {
        return self::bulkTranslations([$id])[$id] ?? [];
    }

    /** @return array<string, mixed> */
    public static function toApi(array $content, bool $withHtml = true): array
    {
        $translations = [];
        foreach (($content['translations'] ?? []) as $locale => $row) {
            $translations[$locale] = [
                'title' => $row['title'],
                'slug' => $row['slug'],
                'excerpt' => $row['excerpt'],
                'body_md' => $row['body_md'],
                'body_html' => $withHtml ? $row['body_html'] : null,
                'seo_title' => $row['seo_title'],
                'seo_description' => $row['seo_description'],
            ];
        }
        return [
            'id' => (int) $content['id'],
            'type' => $content['type'],
            'status' => $content['status'],
            'author_id' => $content['author_id'] === null ? null : (int) $content['author_id'],
            'featured_image' => $content['featured_image'] === null ? null : (int) $content['featured_image'],
            'in_menu' => (bool) $content['in_menu'],
            'menu_order' => (int) $content['menu_order'],
            'is_home' => (bool) $content['is_home'],
            'auto_publish' => (bool) ($content['auto_publish'] ?? false),
            'ai_generated' => (bool) ($content['ai_generated'] ?? false),
            'ai_watermark' => (bool) ($content['ai_watermark'] ?? ($content['ai_generated'] ?? false)),
            'created_at' => $content['created_at'],
            'updated_at' => $content['updated_at'],
            'published_at' => $content['published_at'],
            'translations' => $translations,
        ];
    }

    /** @return array<string, mixed> */
    public static function publicApi(array $content): array
    {
        $api = self::toApi($content);
        unset($api['author_id']);
        unset($api['status']);
        return $api;
    }

    /** @return list<array<string, mixed>> */
    public static function sitemapEntries(): array
    {
        $db = self::db();
        $rows = $db->fetchAll(
            "SELECT c.id, c.type, c.is_home, c.updated_at, c.published_at, t.locale, t.slug
             FROM content c JOIN content_translations t ON t.content_id = c.id
             WHERE c.status = 'published' AND (c.published_at IS NULL OR c.published_at <= ?)
             ORDER BY c.id ASC, t.locale ASC",
            [now_iso()]
        );
        return $rows;
    }

    /**
     * Front-end display rule for the AI mark. The badge is only shown when the
     * site-wide disclosure is on, the item is flagged as machine-assisted and
     * the editor kept the watermark for that item.
     */
    public static function aiDisclosed(array $content): bool
    {
        if (Settings::get('ai_disclosure', 'badge') === 'off') {
            return false;
        }
        if (empty($content['ai_generated'])) {
            return false;
        }

        return !array_key_exists('ai_watermark', $content) || !empty($content['ai_watermark']);
    }

    /**
     * Machine-assisted share of the published corpus, used by the footer
     * disclosure and the /ai transparency page.
     *
     * @return array{published: int, ai: int, percent: int, provider: string, engine: bool}
     */
    public static function aiSummary(): array
    {
        static $memo = null;
        if ($memo !== null) {
            return $memo;
        }
        $db = self::$db;
        if ($db === null) {
            return ['published' => 0, 'ai' => 0, 'percent' => 0, 'provider' => '', 'engine' => false];
        }
        try {
            $published = (int) $db->value(
                "SELECT COUNT(*) FROM content WHERE status = 'published' AND type IN ('post','page') AND (published_at IS NULL OR published_at <= ?)",
                [now_iso()]
            );
            $ai = (int) $db->value(
                "SELECT COUNT(*) FROM content WHERE status = 'published' AND type IN ('post','page') AND ai_generated = 1 AND (published_at IS NULL OR published_at <= ?)",
                [now_iso()]
            );
        } catch (\Throwable) {
            $published = 0;
            $ai = 0;
        }
        $engine = \Fortress\Core\Ai::enabled();
        $provider = '';
        if ($engine) {
            $active = \Fortress\Core\Ai::activeProvider();
            $definition = $active !== null ? (\Fortress\Core\Ai::PROVIDERS[$active] ?? null) : null;
            $provider = is_array($definition) ? (string) ($definition['label'] ?? $active) : (string) ($active ?? '');
        }

        return $memo = [
            'published' => $published,
            'ai' => $ai,
            'percent' => $published > 0 ? (int) round($ai / $published * 100) : 0,
            'provider' => $provider,
            'engine' => $engine,
        ];
    }

    /**
     * Published items with their AI status, for the transparency page.
     *
     * @return list<array<string, mixed>>
     */
    public static function aiLedger(int $limit = 200): array
    {
        $db = self::$db;
        if ($db === null) {
            return [];
        }
        try {
            return $db->fetchAll(
                "SELECT c.id, c.type, c.ai_generated, c.ai_watermark, c.published_at, c.created_at,
                        t.locale, t.title, t.slug
                 FROM content c
                 JOIN content_translations t ON t.content_id = c.id
                 WHERE c.status = 'published' AND (c.published_at IS NULL OR c.published_at <= ?)
                   AND t.locale = ?
                 ORDER BY COALESCE(c.published_at, c.created_at) DESC
                 LIMIT " . max(1, min(500, $limit)),
                [now_iso(), I18n::locale()]
            );
        } catch (\Throwable) {
            return [];
        }
    }

    private static function normalizeDate(mixed $value): ?string
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $value = trim($value);
        $timestamp = strtotime($value);
        if ($timestamp === false) {
            return null;
        }
        return gmdate('Y-m-d\TH:i:s\Z', $timestamp);
    }

    private static function withTranslations(array $row, string $locale): array
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $translations = self::bulkTranslations([(int) $row['id']])[(int) $row['id']] ?? [];
        return self::attach($row, $translations, $locale, $default);
    }

    private static function attach(array $row, array $translations, string $locale, string $default): array
    {
        $chosen = $translations[$locale] ?? $translations[$default] ?? (reset($translations) ?: []);
        $row['translations'] = $translations;
        $row['translation'] = is_array($chosen) ? $chosen : [];
        return $row;
    }

    /** @param list<int> $ids @return array<int, array<string, array<string, mixed>>> */
    private static function bulkTranslations(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $rows = self::db()->fetchAll(
            'SELECT * FROM content_translations WHERE content_id IN (' . $placeholders . ') ORDER BY locale ASC',
            $ids
        );
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(int) $row['content_id']][(string) $row['locale']] = $row;
        }
        return $grouped;
    }
}
