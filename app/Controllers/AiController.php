<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\Ai;
use Fortress\Core\App;
use Fortress\Core\Audit;
use Fortress\Core\Auth;
use Fortress\Core\Content;
use Fortress\Core\HttpException;
use Fortress\Core\I18n;
use Fortress\Core\RateLimiter;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;
use Fortress\Core\Str;
use Fortress\Core\View;

final class AiController
{
    public function __construct(private Request $request)
    {
    }

    public function studio(array $params = []): Response
    {
        $db = $this->db();
        return Response::html(View::admin('admin/ai', [
            'title' => t('admin.ai.title'),
            'ready' => Ai::isReady(),
            'enabled' => Ai::enabled(),
            'transport' => Ai::transportAvailable(),
            'providers' => Ai::providers(),
            'activeProvider' => Ai::activeProvider(),
            'model' => Ai::model(),
            'modes' => ['manual', 'assist', 'auto'],
            'mode' => Settings::get('ai_automation', 'manual'),
            'stats' => Ai::stats($db),
            'jobs' => Ai::recentJobs($db, 12),
            'topics' => Ai::topicQueue($db),
            'queueTotal' => count(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', Settings::get('ai_autopilot_topics', '')) ?: []))),
            'locales' => Settings::enabledLocales(),
            'defaultLocale' => Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE),
            'cronToken' => Settings::get('ai_cron_token', ''),
        ]));
    }

    public function generate(array $params = []): Response
    {
        $this->guard();
        $brief = [
            'topic' => mb_substr(trim((string) $this->request->input('topic', '')), 0, 300),
            'locale' => (string) $this->request->input('locale', Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)),
            'audience' => mb_substr(trim((string) $this->request->input('audience', '')), 0, 200),
            'tone' => mb_substr(trim((string) $this->request->input('tone', '')), 0, 120),
            'keywords' => mb_substr(trim((string) $this->request->input('keywords', '')), 0, 200),
            'length' => $this->request->integer('length', 900),
            'type' => (string) $this->request->input('type', 'post'),
        ];

        if ($brief['topic'] === '') {
            return Response::json(['ok' => false, 'error' => t('admin.ai.topic_required')], 422);
        }
        if (!I18n::valid($brief['locale'])) {
            return Response::json(['ok' => false, 'error' => t('admin.ai.locale_invalid')], 422);
        }

        $limit = RateLimiter::hit($this->db(), 'ai:generate:' . Auth::id(), 20, 3600);
        if (!$limit['allowed']) {
            return Response::json([
                'ok' => false,
                'error' => t('admin.ai.rate_limited', [':time' => human_duration($limit['retry_after'])]),
            ], 429);
        }

        $result = Ai::generateArticle($brief);
        Ai::logJob('generate', $result['meta'], [
            'locale' => $brief['locale'],
            'status' => $result['ok'] ? 'ok' : 'error',
            'topic' => $brief['topic'],
        ]);

        if (!$result['ok']) {
            return Response::json(['ok' => false, 'error' => $result['error']], 502);
        }

        return Response::json([
            'ok' => true,
            'article' => $result['article'],
            'meta' => [
                'provider' => $result['meta']['provider'] ?? '',
                'model' => $result['meta']['model'] ?? '',
                'duration_ms' => (int) ($result['meta']['duration_ms'] ?? 0),
                'usage' => $result['meta']['usage'] ?? [],
            ],
        ]);
    }

    public function assist(array $params = []): Response
    {
        $this->guard();
        $action = (string) $this->request->input('action', '');
        if (!in_array($action, ['improve', 'continue', 'outline', 'seo', 'excerpt', 'titles', 'translate'], true)) {
            return Response::json(['ok' => false, 'error' => 'Unknown action.'], 422);
        }

        $limit = RateLimiter::hit($this->db(), 'ai:assist:' . Auth::id(), 60, 3600);
        if (!$limit['allowed']) {
            return Response::json([
                'ok' => false,
                'error' => t('admin.ai.rate_limited', [':time' => human_duration($limit['retry_after'])]),
            ], 429);
        }

        $payload = [
            'text' => mb_substr((string) $this->request->input('text', ''), 0, 120000),
            'title' => mb_substr((string) $this->request->input('title', ''), 0, 200),
            'locale' => (string) $this->request->input('locale', Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)),
            'target' => (string) $this->request->input('target', 'en'),
        ];

        $result = Ai::assist($action, $payload);
        Ai::logJob($action, $result['meta'], [
            'locale' => $payload['locale'],
            'status' => $result['ok'] ? 'ok' : 'error',
        ]);

        if (!$result['ok']) {
            return Response::json(['ok' => false, 'error' => $result['error']], 502);
        }

        $response = ['ok' => true, 'text' => $result['text']];

        if ($action === 'seo') {
            $decoded = Ai::extractJson($result['text']);
            if ($decoded !== null) {
                $response['seo_title'] = mb_substr(trim((string) ($decoded['seo_title'] ?? '')), 0, 255);
                $response['seo_description'] = mb_substr(trim((string) ($decoded['seo_description'] ?? '')), 0, 500);
            }
        }
        if ($action === 'titles') {
            $decoded = json_decode(trim(preg_replace('/^```(?:json)?|```$/m', '', $result['text']) ?? $result['text']), true);
            if (is_array($decoded)) {
                $response['titles'] = array_values(array_filter(array_map(
                    static fn ($title): string => mb_substr(trim((string) $title), 0, 200),
                    array_filter($decoded, 'is_string')
                )));
            }
        }

        return Response::json($response);
    }

    public function saveDraft(array $params = []): Response
    {
        $this->guard();
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }

        $article = $this->request->input('article', []);
        if (!is_array($article)) {
            return Response::json(['ok' => false, 'error' => t('admin.ai.invalid_payload')], 422);
        }

        $locale = (string) ($article['locale'] ?? Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE));
        if (!I18n::valid($locale)) {
            return Response::json(['ok' => false, 'error' => t('admin.ai.locale_invalid')], 422);
        }
        $title = trim((string) ($article['title'] ?? ''));
        $body = (string) ($article['body_md'] ?? '');
        if ($title === '' || trim($body) === '') {
            return Response::json(['ok' => false, 'error' => t('admin.ai.invalid_payload')], 422);
        }

        $slug = Str::validSlug((string) ($article['slug'] ?? '')) ? (string) $article['slug'] : Str::uniqueSlug($title);
        if ($this->db()->value('SELECT COUNT(*) FROM content_translations WHERE locale = ? AND slug = ?', [$locale, $slug]) > 0) {
            $slug .= '-' . substr(bin2hex(random_bytes(3)), 0, 5);
        }

        $result = Content::save([
            'type' => 'post',
            'status' => 'draft',
            'ai_generated' => true,
            'auto_publish' => false,
            'translations' => [
                $locale => [
                    'title' => mb_substr($title, 0, 200),
                    'slug' => $slug,
                    'excerpt' => mb_substr(trim((string) ($article['excerpt'] ?? '')), 0, 500),
                    'body_md' => $body,
                    'seo_title' => mb_substr(trim((string) ($article['seo_title'] ?? '')), 0, 255),
                    'seo_description' => mb_substr(trim((string) ($article['seo_description'] ?? '')), 0, 500),
                ],
            ],
        ], (int) $user['id'], (string) $user['email']);

        if (!$result['ok']) {
            return Response::json(['ok' => false, 'error' => implode(' ', $result['errors'] ?? [])], 422);
        }

        Audit::log($this->db(), 'ai.draft_saved', 'content:' . (int) $result['id'], ['locale' => $locale]);
        return Response::json([
            'ok' => true,
            'id' => (int) $result['id'],
            'edit_url' => url('/admin/content/' . (int) $result['id'] . '/edit'),
        ], 201);
    }

    public function test(array $params = []): Response
    {
        $this->guard();
        $provider = (string) $this->request->input('provider', (string) (Ai::activeProvider() ?? ''));
        if (Ai::provider($provider) === null) {
            return Response::json(['ok' => false, 'error' => 'Unknown provider.'], 422);
        }
        $limiter = RateLimiter::hit($this->db(), 'ai:test:' . Auth::id(), 10, 600);
        if (!$limiter['allowed']) {
            return Response::json(['ok' => false, 'error' => t('admin.ai.rate_limited', [':time' => human_duration($limiter['retry_after'])])], 429);
        }

        $result = Ai::testConnection($provider);
        return Response::json([
            'ok' => $result['ok'],
            'error' => $result['ok'] ? '' : $result['error'],
            'provider' => $result['provider'],
            'model' => $result['model'],
            'duration_ms' => $result['duration_ms'],
            'reply' => $result['ok'] ? Str::limit($result['text'], 80) : '',
        ]);
    }

    public function autopilot(array $params = []): Response
    {
        $this->guard();
        $limiter = RateLimiter::hit($this->db(), 'ai:autopilot:' . Auth::id(), 6, 3600);
        if (!$limiter['allowed']) {
            return Response::json(['ok' => false, 'error' => t('admin.ai.rate_limited', [':time' => human_duration($limiter['retry_after'])])], 429);
        }

        $user = Auth::user();
        $summary = Ai::runAutopilot(true, $user !== null ? (int) $user['id'] : null, $user !== null ? (string) $user['email'] : 'ai@autopilot');
        return Response::json($summary, $summary['ok'] ? 200 : 502);
    }

    /**
     * Token-protected automation endpoint (cron / external scheduler).
     */
    public function cron(array $params = []): Response
    {
        $expected = Settings::get('ai_cron_token', '');
        $provided = (string) $this->request->query('token', '');
        if ($provided === '' && $this->request->isPost()) {
            $provided = (string) $this->request->input('token', '');
        }
        if ($expected === '' || $provided === '' || !hash_equals($expected, $provided)) {
            return Response::json(['ok' => false, 'error' => 'Invalid automation token.'], 403);
        }

        $limiter = RateLimiter::hit($this->db(), 'ai:cron', 12, 3600);
        if (!$limiter['allowed']) {
            return Response::json(['ok' => false, 'error' => 'Too many runs.'], 429);
        }

        $summary = Ai::runAutopilot(false);
        \Fortress\Core\Live::purgeExpired();
        $db = $this->db();
        $db->run('DELETE FROM rate_limits WHERE reset_at < ?', [time() - 172800]);

        return Response::json($summary);
    }

    private function guard(): void
    {
        if (!Ai::enabled()) {
            throw new HttpException(403, t('admin.ai.disabled'));
        }
        if (!Ai::isReady()) {
            throw new HttpException(409, t('admin.ai.not_configured'));
        }
        if ($this->request->isPost()) {
            \Fortress\Core\Csrf::verify($this->request);
        }
    }

    private function db(): \Fortress\Core\Database
    {
        $db = App::$db;
        if ($db === null) {
            throw new HttpException(500);
        }
        return $db;
    }
}
