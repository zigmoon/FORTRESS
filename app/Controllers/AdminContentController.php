<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\App;
use Fortress\Core\Auth;
use Fortress\Core\Content;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\Markdown;
use Fortress\Core\Media;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Session;
use Fortress\Core\Settings;
use Fortress\Core\Str;
use Fortress\Core\View;

final class AdminContentController
{
    public function __construct(private Request $request)
    {
    }

    public function index(array $params = []): Response
    {
        $type = (string) $this->request->query('type', '');
        $status = (string) $this->request->query('status', '');
        $q = mb_substr(trim((string) $this->request->query('q', '')), 0, 100);
        $page = max(1, $this->request->integer('page', 1));

        $result = Content::paginate([
            'type' => in_array($type, ['page', 'post'], true) ? $type : null,
            'status' => in_array($status, ['draft', 'published'], true) ? $status : null,
            'q' => $q,
            'page' => $page,
            'per_page' => 20,
            'admin' => true,
        ]);

        return Response::html(View::admin('admin/content-index', [
            'title' => t('admin.content.title'),
            'result' => $result,
            'filters' => ['type' => $type, 'status' => $status, 'q' => $q],
            'locale' => I18n::locale(),
        ]));
    }

    public function create(array $params = []): Response
    {
        return Response::html($this->renderForm(null, []));
    }

    public function edit(array $params): Response
    {
        $content = Content::find((int) ($params['id'] ?? 0));
        if ($content === null) {
            throw new HttpException(404);
        }
        return Response::html($this->renderForm($content, []));
    }

    public function save(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $data = $this->requestData();
        $result = Content::save($data, (int) $user['id'], (string) $user['email']);

        if (!$result['ok']) {
            $content = isset($data['id']) && (int) $data['id'] > 0 ? Content::find((int) $data['id']) : null;
            return Response::html($this->renderForm($content, $result['errors'] ?? [], $data), 422);
        }

        Session::flash('success', t('admin.content.saved'));
        return Response::redirect(url('/admin/content/' . (int) $result['id'] . '/edit'));
    }

    /**
     * Render a body for the editor preview. Same engine, same escaping as the
     * published page: what the editor shows is what the visitor gets.
     */
    public function preview(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $markdown = (string) $this->request->input('body', '');
        /* A preview of an oversized draft is not a preview: cap the work. */
        if (mb_strlen($markdown) > 120000) {
            $markdown = mb_substr($markdown, 0, 120000);
        }

        return Response::json([
            'html' => Markdown::render($markdown),
            'words' => $markdown === '' ? 0 : count(preg_split('/\s+/u', trim($markdown)) ?: []),
            'empty' => trim($markdown) === '',
        ]);
    }

    public function status(array $params): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $status = (string) $this->request->input('status', '');
        if (!Content::setStatus((int) ($params['id'] ?? 0), $status, (int) $user['id'], (string) $user['email'])) {
            Session::flash('error', t('admin.content.not_found'));
        } else {
            Session::flash('success', $status === 'published' ? t('admin.content.published') : t('admin.content.unpublished'));
        }
        return Response::redirect(url('/admin/content'));
    }

    public function delete(array $params): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        if (!Content::delete((int) ($params['id'] ?? 0), (int) $user['id'], (string) $user['email'])) {
            Session::flash('error', t('admin.content.not_found'));
        } else {
            Session::flash('success', t('admin.content.deleted'));
        }
        return Response::redirect(url('/admin/content'));
    }

    public function media(array $params = []): Response
    {
        $page = max(1, $this->request->integer('page', 1));
        $result = Media::paginate($page, 24);
        return Response::html(View::admin('admin/media', [
            'title' => t('admin.media.title'),
            'result' => $result,
            'maxMb' => Media::limitFor('document'),
            'videoMaxMb' => Media::limitFor('video'),
        ]));
    }

    public function upload(array $params = []): Response
    {
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $file = $this->request->file('file');
        if ($file === null) {
            Session::flash('error', t('media.no_file'));
            return Response::redirect(url('/admin/media'));
        }
        try {
            Media::upload($file, (int) $user['id']);
            Session::flash('success', t('admin.media.uploaded'));
        } catch (HttpException $e) {
            Session::flash('error', $e->getMessage());
        }
        return Response::redirect(url('/admin/media'));
    }

    public function updateAlt(array $params): Response
    {
        $alt = (string) $this->request->input('alt', '');
        if (Media::updateAlt((int) ($params['id'] ?? 0), $alt)) {
            Session::flash('success', t('admin.media.alt_saved'));
        } else {
            Session::flash('error', t('admin.media.not_found'));
        }
        return Response::redirect(url('/admin/media'));
    }

    public function deleteMedia(array $params): Response
    {
        if (Media::delete((int) ($params['id'] ?? 0))) {
            Session::flash('success', t('admin.media.deleted'));
        } else {
            Session::flash('error', t('admin.media.not_found'));
        }
        return Response::redirect(url('/admin/media'));
    }

    /** @param array<string, mixed>|null $content @param list<string> $errors @param array<string, mixed>|null $source */
    private function renderForm(?array $content, array $errors = [], ?array $source = null): string
    {
        $locales = Settings::enabledLocales();
        $defaultLocale = Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        if (!in_array($defaultLocale, $locales, true)) {
            $locales[] = $defaultLocale;
        }

        $isExisting = $content !== null;
        $content = $content ?? [];
        $source = $source ?? [];

        $form = [
            'id' => $isExisting ? (int) $content['id'] : 0,
            'type' => $source['type'] ?? ($content['type'] ?? 'page'),
            'status' => $source['status'] ?? ($content['status'] ?? 'draft'),
            'featured_image' => $source['featured_image'] ?? ($content['featured_image'] ?? 0),
            'in_menu' => $source['in_menu'] ?? ($content['in_menu'] ?? 0),
            'menu_order' => $source['menu_order'] ?? ($content['menu_order'] ?? 0),
            'is_home' => $source['is_home'] ?? ($content['is_home'] ?? 0),
            'published_at' => $source['published_at'] ?? ($content['published_at'] ?? null),
            'auto_publish' => $source['auto_publish'] ?? ($content['auto_publish'] ?? 0),
            'ai_generated' => $source['ai_generated'] ?? ($content['ai_generated'] ?? 0),
            'ai_watermark' => $source['ai_watermark'] ?? ($content['ai_watermark'] ?? ($content['ai_generated'] ?? 1)),
            'created_at' => $content['created_at'] ?? null,
            'updated_at' => $content['updated_at'] ?? null,
            'translations' => [],
        ];

        foreach ($locales as $locale) {
            $existing = is_array($content['translations'] ?? null) ? ($content['translations'][$locale] ?? []) : [];
            $sourceTranslations = is_array($source['translations'] ?? null) ? $source['translations'] : [];
            $posted = is_array($sourceTranslations[$locale] ?? null) ? $sourceTranslations[$locale] : [];
            $form['translations'][$locale] = [
                'title' => (string) ($posted['title'] ?? $existing['title'] ?? ''),
                'slug' => (string) ($posted['slug'] ?? $existing['slug'] ?? ''),
                'excerpt' => (string) ($posted['excerpt'] ?? $existing['excerpt'] ?? ''),
                'body_md' => (string) ($posted['body_md'] ?? $existing['body_md'] ?? ''),
                'seo_title' => (string) ($posted['seo_title'] ?? $existing['seo_title'] ?? ''),
                'seo_description' => (string) ($posted['seo_description'] ?? $existing['seo_description'] ?? ''),
            ];
        }

        if (is_string($form['published_at']) && $form['published_at'] !== '') {
            $timestamp = strtotime((string) $form['published_at']);
            $form['published_at'] = $timestamp === false ? '' : gmdate('Y-m-d\TH:i', $timestamp);
        } else {
            $form['published_at'] = '';
        }

        $mediaImages = Media::images(200);
        $liveSessions = \Fortress\Core\Live::enabled()
            ? \Fortress\Core\Live::forContent((int) $form['id'])
            : [];

        return View::admin('admin/content-edit', [
            'title' => $form['id'] > 0 ? t('admin.content.edit_title') : t('admin.content.new_title'),
            'form' => $form,
            'errors' => $errors,
            'locales' => $locales,
            'defaultLocale' => $defaultLocale,
            'mediaImages' => $mediaImages,
            'liveSessions' => $liveSessions,
            'liveEnabled' => \Fortress\Core\Live::enabled(),
            'liveKinds' => \Fortress\Core\Live::allowedKinds(),
            'aiReady' => \Fortress\Core\Ai::isReady(),
            'aiEnabled' => \Fortress\Core\Ai::enabled(),
            'aiMode' => Settings::get('ai_automation', 'manual'),
            'aiDisclosure' => Settings::get('ai_disclosure', 'badge'),
            'isNew' => $form['id'] === 0,
        ]);
    }

    /** @return array<string, mixed> */
    private function requestData(): array
    {
        $translationsInput = $this->request->input('translations', []);
        $translations = [];
        if (is_array($translationsInput)) {
            foreach ($translationsInput as $locale => $row) {
                if (!I18n::valid((string) $locale) || !is_array($row)) {
                    continue;
                }
                $translations[(string) $locale] = [
                    'title' => (string) ($row['title'] ?? ''),
                    'slug' => (string) ($row['slug'] ?? ''),
                    'excerpt' => (string) ($row['excerpt'] ?? ''),
                    'body_md' => (string) ($row['body_md'] ?? ''),
                    'seo_title' => (string) ($row['seo_title'] ?? ''),
                    'seo_description' => (string) ($row['seo_description'] ?? ''),
                ];
            }
        }

        return [
            'id' => $this->request->integer('id', 0) > 0 ? $this->request->integer('id') : null,
            'type' => (string) $this->request->input('type', 'page'),
            'status' => (string) $this->request->input('status', 'draft'),
            'featured_image' => $this->request->integer('featured_image', 0),
            'in_menu' => $this->request->boolean('in_menu'),
            'menu_order' => $this->request->integer('menu_order', 0),
            'is_home' => $this->request->boolean('is_home'),
            'published_at' => (string) $this->request->input('published_at', ''),
            'auto_publish' => $this->request->boolean('auto_publish'),
            'ai_generated' => $this->request->boolean('ai_generated'),
            'ai_watermark' => $this->request->boolean('ai_watermark'),
            'translations' => $translations,
        ];
    }
}
