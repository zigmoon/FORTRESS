<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Machine-readable content for large language models.
 *
 * Fortress CMS derives llms.txt, llms-full.txt, per-language indexes and one
 * Markdown file per article directly from published content, so the corpus is
 * always in sync with the CMS. Nothing is hand-maintained.
 */
final class Llms
{
    public static function enabled(): bool
    {
        return Settings::bool('llms_enabled', true);
    }

    /** @return array<string, string> */
    public static function contentType(): array
    {
        return ['Content-Type' => 'text/plain; charset=utf-8'];
    }

    public static function index(?string $locale = null): string
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $locale = I18n::valid($locale) ? (string) $locale : $default;
        $name = Settings::get('site_name', 'Fortress CMS');
        $description = Settings::get('site_description');

        $lines = [];
        $lines[] = '# ' . $name;
        $lines[] = '';
        if ($description !== '') {
            $lines[] = '> ' . self::oneLine($description);
            $lines[] = '';
        }
        $lines[] = 'Language: ' . I18n::englishName($locale) . ' (' . $locale . ')';
        $lines[] = 'Canonical: ' . absolute_url('/');
        $lines[] = 'Full corpus: ' . absolute_url('/llms-full.txt');
        $lines[] = '';

        foreach (['page' => 'Pages', 'post' => 'Articles'] as $type => $heading) {
            $items = self::items($type, $locale);
            if ($items === []) {
                continue;
            }
            $lines[] = '## ' . $heading;
            $lines[] = '';
            foreach ($items as $item) {
                $lines[] = '- [' . self::oneLine($item['title']) . '](' . absolute_url($item['path']) . ')'
                    . (!empty($item['ai']) ? ' (AI-assisted)' : '')
                    . ($item['summary'] !== '' ? ': ' . self::oneLine($item['summary'], 180) : '');
            }
            $lines[] = '';
        }

        $others = array_values(array_diff(Settings::enabledLocales(), [$locale]));
        if ($others !== []) {
            $lines[] = '## Other languages';
            $lines[] = '';
            foreach ($others as $code) {
                $lines[] = '- [' . I18n::englishName($code) . '](' . absolute_url('/llms/' . $code . '.txt') . ')';
            }
            $lines[] = '';
        }

        $lines[] = '## Usage';
        $lines[] = '';
        $lines[] = 'This file is generated automatically by ' . $name . '. Content is published under the site owner terms.';
        $lines[] = 'Per-article Markdown is available at /llms/{slug}.md and advertised with <link rel="alternate" type="text/markdown">.';
        if (\Fortress\Core\Settings::get('ai_disclosure', 'badge') !== 'off') {
            $lines[] = 'Items marked (AI-assisted) were drafted with an AI assistant and reviewed by a human editor. Disclosure: ' . absolute_url('/ai');
        }
        $lines[] = '';

        return (string) Hooks::applyFilters('llms.index', implode("\n", $lines), $locale);
    }

    public static function full(?string $locale = null): string
    {
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $locale = I18n::valid($locale) ? (string) $locale : $default;
        $name = Settings::get('site_name', 'Fortress CMS');

        $lines = [];
        $lines[] = '# ' . $name . ' — full corpus';
        $lines[] = '';
        $lines[] = '> Complete Markdown of published pages and articles, in ' . I18n::englishName($locale) . '.';
        $lines[] = '';
        $lines[] = 'Source: ' . absolute_url('/') . ' · Generated: ' . now_iso();
        $lines[] = '';
        $lines[] = '---';
        $lines[] = '';

        $count = 0;
        foreach (['page', 'post'] as $type) {
            foreach (self::items($type, $locale, true) as $item) {
                $content = Content::findBySlug($item['slug'], $locale);
                if ($content === null) {
                    continue;
                }
                $translation = $content['translation'] ?? [];
                $body = trim((string) ($translation['body_md'] ?? ''));
                if ($body === '') {
                    continue;
                }
                $count++;
                $lines[] = '## ' . self::oneLine($item['title']);
                $lines[] = '';
                $lines[] = '- URL: ' . absolute_url($item['path']);
                $lines[] = '- Type: ' . $type;
                $lines[] = '- Language: ' . $locale;
                if (!empty($content['published_at'])) {
                    $lines[] = '- Published: ' . (string) $content['published_at'];
                }
                if (!empty($content['updated_at'])) {
                    $lines[] = '- Updated: ' . (string) $content['updated_at'];
                }
                $lines[] = '';
                $lines[] = $body;
                $lines[] = '';
                $lines[] = '---';
                $lines[] = '';
            }
        }

        if ($count === 0) {
            $lines[] = 'No published content yet.';
            $lines[] = '';
        }

        return (string) Hooks::applyFilters('llms.full', implode("\n", $lines), $locale);
    }

    public static function forContent(array $content, ?string $locale = null): string
    {
        $translation = $content['translation'] ?? [];
        $locale = I18n::valid($locale) ? (string) $locale : I18n::locale();
        $title = (string) ($translation['title'] ?? '');
        $slug = (string) ($translation['slug'] ?? '');
        $path = ($content['type'] ?? 'page') === 'post' ? '/blog/' . $slug : '/' . $slug;

        $lines = [];
        $lines[] = '# ' . ($title !== '' ? $title : 'Untitled');
        $lines[] = '';
        $excerpt = trim((string) ($translation['excerpt'] ?? ''));
        if ($excerpt !== '') {
            $lines[] = '> ' . self::oneLine($excerpt);
            $lines[] = '';
        }
        $lines[] = '- URL: ' . absolute_url($path);
        $lines[] = '- Type: ' . (string) ($content['type'] ?? 'page');
        $lines[] = '- Language: ' . $locale;
        $lines[] = '- Site: ' . Settings::get('site_name', 'Fortress CMS');
        if (!empty($content['published_at'])) {
            $lines[] = '- Published: ' . (string) $content['published_at'];
        }
        if (!empty($content['updated_at'])) {
            $lines[] = '- Updated: ' . (string) $content['updated_at'];
        }
        if (Content::aiDisclosed($content)) {
            $lines[] = '- Origin: AI-assisted draft, reviewed and edited by a human editor';
            $lines[] = '- AI disclosure: ' . absolute_url('/ai');
        }
        $lines[] = '';
        $lines[] = '---';
        $lines[] = '';
        $lines[] = trim((string) ($translation['body_md'] ?? ''));
        $lines[] = '';
        $lines[] = '---';
        $lines[] = 'Index: ' . absolute_url('/llms.txt');

        return (string) Hooks::applyFilters('llms.article', implode("\n", $lines), $content, $locale);
    }

    /** Head link tags for article pages (also emitted on index pages). */
    public static function linkTags(?array $content = null, ?string $locale = null): string
    {
        if (!self::enabled() || !Settings::bool('llms_article_links', true)) {
            return '';
        }
        $html = '<link rel="alternate" type="text/markdown" href="' . e(absolute_url('/llms.txt')) . '" title="llms.txt">';
        if ($content !== null) {
            $slug = (string) (($content['translation']['slug'] ?? '') ?: '');
            if ($slug !== '') {
                $html .= '<link rel="alternate" type="text/markdown" href="' . e(absolute_url('/llms/' . rawurlencode($slug) . '.md')) . '" title="Markdown version">';
            }
        }
        return $html;
    }

    /**
     * @return list<array{title: string, slug: string, path: string, summary: string}>
     */
    private static function items(string $type, string $locale, bool $withBody = false): array
    {
        $db = App::$db;
        if ($db === null) {
            return [];
        }
        $default = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $rows = $db->fetchAll(
            "SELECT t.locale, t.title, t.slug, t.excerpt, c.ai_generated, c.ai_watermark
             FROM content c
             JOIN content_translations t ON t.content_id = c.id
             WHERE c.type = ? AND c.status = 'published'
               AND (c.published_at IS NULL OR c.published_at <= ?)
               AND t.locale = ?
             ORDER BY COALESCE(c.published_at, c.created_at) DESC
             LIMIT 400",
            [$type, now_iso(), $locale]
        );

        if ($rows === [] && $locale !== $default) {
            $rows = $db->fetchAll(
                "SELECT t.locale, t.title, t.slug, t.excerpt, c.ai_generated, c.ai_watermark
                 FROM content c
                 JOIN content_translations t ON t.content_id = c.id
                 WHERE c.type = ? AND c.status = 'published'
                   AND (c.published_at IS NULL OR c.published_at <= ?)
                   AND t.locale = ?
                 ORDER BY COALESCE(c.published_at, c.created_at) DESC
                 LIMIT 400",
                [$type, now_iso(), $default]
            );
        }

        $items = [];
        foreach ($rows as $row) {
            $slug = (string) $row['slug'];
            if ($slug === '') {
                continue;
            }
            $items[] = [
                'title' => (string) $row['title'],
                'slug' => $slug,
                'path' => $type === 'post' ? '/blog/' . $slug : '/' . $slug,
                'summary' => trim((string) ($row['excerpt'] ?? '')),
                'ai' => Content::aiDisclosed($row),
            ];
        }
        return $items;
    }

    private static function oneLine(string $value, int $limit = 240): string
    {
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
        return Str::limit(trim($value), $limit);
    }
}
