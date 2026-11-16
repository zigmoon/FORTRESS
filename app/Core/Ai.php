<?php

declare(strict_types=1);

namespace Fortress\Core;

/**
 * Multi-provider AI engine.
 *
 * The engine is opt-in and manual by default (like Drupal or WordPress): the
 * assistant only runs when an administrator asks for it. The optional autopilot
 * writes scheduled drafts ahead of time and can publish them when due.
 *
 * Keys are stored encrypted (AES-256-GCM) in the settings table and are never
 * rendered back to the browser or written to logs.
 */
final class Ai
{
    public const PROVIDERS = [
        'openai' => [
            'label' => 'OpenAI',
            'endpoint' => 'https://api.openai.com/v1/chat/completions',
            'transport' => 'openai',
            'default_model' => 'gpt-4o-mini',
            'key_setting' => 'ai_key_openai',
            'model_setting' => 'ai_model_openai',
            'docs' => 'https://platform.openai.com/api-keys',
        ],
        'anthropic' => [
            'label' => 'Claude (Anthropic)',
            'endpoint' => 'https://api.anthropic.com/v1/messages',
            'transport' => 'anthropic',
            'default_model' => 'claude-sonnet-4-5',
            'key_setting' => 'ai_key_anthropic',
            'model_setting' => 'ai_model_anthropic',
            'docs' => 'https://console.anthropic.com/settings/keys',
        ],
        'deepseek' => [
            'label' => 'DeepSeek',
            'endpoint' => 'https://api.deepseek.com/chat/completions',
            'transport' => 'openai',
            'default_model' => 'deepseek-chat',
            'key_setting' => 'ai_key_deepseek',
            'model_setting' => 'ai_model_deepseek',
            'docs' => 'https://platform.deepseek.com/api_keys',
        ],
        'openrouter' => [
            'label' => 'OpenRouter',
            'endpoint' => 'https://openrouter.ai/api/v1/chat/completions',
            'transport' => 'openai',
            'default_model' => 'openrouter/auto',
            'key_setting' => 'ai_key_openrouter',
            'model_setting' => 'ai_model_openrouter',
            'docs' => 'https://openrouter.ai/keys',
        ],
        'mistral' => [
            'label' => 'Mistral (EU)',
            'endpoint' => 'https://api.mistral.ai/v1/chat/completions',
            'transport' => 'openai',
            'default_model' => 'mistral-large-latest',
            'key_setting' => 'ai_key_mistral',
            'model_setting' => 'ai_model_mistral',
            'docs' => 'https://console.mistral.ai/api-keys/',
        ],
    ];

    public const ACTIONS = [
        'autopilot' => 'Autopilot article',
        'generate' => 'Draft generation',
        'improve' => 'Rewrite',
        'continue' => 'Continue writing',
        'outline' => 'Outline',
        'seo' => 'SEO metadata',
        'excerpt' => 'Excerpt',
        'titles' => 'Title suggestions',
        'translate' => 'Translation',
        'test' => 'Connection test',
    ];

    public static function provider(string $name): ?array
    {
        return self::PROVIDERS[$name] ?? null;
    }

    public static function enabled(): bool
    {
        return Settings::bool('ai_enabled');
    }

    public static function activeProvider(): ?string
    {
        $requested = Settings::get('ai_provider', 'openai');
        if (isset(self::PROVIDERS[$requested]) && self::apiKey($requested) !== '') {
            return $requested;
        }
        foreach (array_keys(self::PROVIDERS) as $candidate) {
            if (self::apiKey($candidate) !== '') {
                return $candidate;
            }
        }
        return isset(self::PROVIDERS[$requested]) ? $requested : null;
    }

    public static function apiKey(string $provider): string
    {
        $definition = self::provider($provider);
        if ($definition === null) {
            return '';
        }
        $stored = Settings::get($definition['key_setting'], '');
        if ($stored === '') {
            return '';
        }
        if (!str_starts_with($stored, 'enc.v1.')) {
            return '';
        }
        try {
            return trim(Crypto::decrypt($stored));
        } catch (\Throwable) {
            return '';
        }
    }

    public static function storeKey(string $provider, string $plain): void
    {
        $definition = self::provider($provider);
        if ($definition === null) {
            return;
        }
        $db = App::$db;
        if ($db === null) {
            throw new \RuntimeException('Database unavailable.');
        }
        $value = $plain === '' ? '' : Crypto::encrypt($plain);
        Settings::set($db, $definition['key_setting'], $value);
    }

    public static function model(?string $provider = null): string
    {
        $provider = $provider ?? self::activeProvider() ?? 'openai';
        $definition = self::provider($provider);
        $model = trim(Settings::get($definition['model_setting'] ?? '', ''));
        return $model !== '' ? $model : (string) ($definition['default_model'] ?? '');
    }

    public static function isReady(): bool
    {
        $provider = self::activeProvider();
        return self::enabled() && $provider !== null && self::apiKey($provider) !== '';
    }

    /** @return list<array{name: string, label: string, model: string, configured: bool, active: bool, docs: string}> */
    public static function providers(): array
    {
        $active = Settings::get('ai_provider', 'openai');
        $list = [];
        foreach (self::PROVIDERS as $name => $definition) {
            $list[] = [
                'name' => $name,
                'label' => $definition['label'],
                'model' => self::model($name),
                'configured' => self::apiKey($name) !== '',
                'active' => $name === $active,
                'docs' => $definition['docs'],
            ];
        }
        return $list;
    }

    public static function transportAvailable(): bool
    {
        return function_exists('curl_init') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL);
    }

    /**
     * Run a completion.
     *
     * @param array{temperature?: float, max_tokens?: int, provider?: string, model?: string, timeout?: int} $options
     * @return array{ok: bool, text: string, provider: string, model: string, usage: array<string, int>, duration_ms: int, error: string}
     */
    public static function complete(string $system, string $user, array $options = []): array
    {
        $providerName = (string) ($options['provider'] ?? self::activeProvider() ?? 'openai');
        $definition = self::provider($providerName);
        $started = microtime(true);

        if ($definition === null) {
            return self::failure('', '', 'Unknown provider.', $started);
        }
        if (!self::enabled()) {
            return self::failure($providerName, self::model($providerName), 'The AI engine is disabled in the settings.', $started);
        }

        $key = self::apiKey($providerName);
        if ($key === '') {
            return self::failure($providerName, self::model($providerName), 'No API key configured for ' . $definition['label'] . '.', $started);
        }

        $model = (string) ($options['model'] ?? self::model($providerName));
        $temperature = self::clampTemperature($options['temperature'] ?? (float) Settings::get('ai_temperature', '0.7'));
        $maxTokens = self::clampTokens($options['max_tokens'] ?? Settings::int('ai_max_tokens', 2000));

        $request = self::buildRequest($providerName, $model, $key, $system, $user, $temperature, $maxTokens);
        if ($request['error'] !== '') {
            return self::failure($providerName, $model, $request['error'], $started);
        }

        $response = self::httpPost($request['url'], $request['headers'], $request['body'], (int) ($options['timeout'] ?? 90));
        if ($response['error'] !== '') {
            return self::failure($providerName, $model, $response['error'], $started);
        }

        $decoded = json_decode($response['body'], true);
        if (!is_array($decoded)) {
            return self::failure($providerName, $model, 'The provider returned an unreadable response (HTTP ' . $response['status'] . ').', $started);
        }

        if ($response['status'] < 200 || $response['status'] >= 300) {
            $message = self::errorMessage($decoded);
            return self::failure($providerName, $model, 'HTTP ' . $response['status'] . ': ' . $message, $started);
        }

        [$text, $usage] = self::parseResponse($providerName, $decoded);
        if ($text === '') {
            return self::failure($providerName, $model, 'The provider returned an empty completion.', $started, $usage);
        }

        return [
            'ok' => true,
            'text' => $text,
            'provider' => $providerName,
            'model' => $model,
            'usage' => $usage,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'error' => '',
        ];
    }

    /**
     * Build the HTTP request for a provider. Pure function: covered by tests.
     *
     * @return array{url: string, headers: list<string>, body: string, error: string}
     */
    public static function buildRequest(
        string $provider,
        string $model,
        string $key,
        string $system,
        string $user,
        float $temperature,
        int $maxTokens
    ): array {
        $definition = self::provider($provider);
        if ($definition === null) {
            return ['url' => '', 'headers' => [], 'body' => '', 'error' => 'Unknown provider.'];
        }
        if ($model === '' || preg_match('/^[A-Za-z0-9._:\/~@-]{1,120}$/', $model) !== 1) {
            return ['url' => '', 'headers' => [], 'body' => '', 'error' => 'Invalid model name.'];
        }
        if ($key === '' || preg_match('/[\x00-\x20]/', $key) === 1) {
            return ['url' => '', 'headers' => [], 'body' => '', 'error' => 'Invalid API key format.'];
        }

        $headers = ['Content-Type: application/json', 'Accept: application/json'];
        $referer = absolute_url('/');

        if ($definition['transport'] === 'anthropic') {
            $headers[] = 'x-api-key: ' . $key;
            $headers[] = 'anthropic-version: 2023-06-01';
            $body = [
                'model' => $model,
                'max_tokens' => $maxTokens,
                'temperature' => $temperature,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $user]],
            ];
        } else {
            $headers[] = 'Authorization: Bearer ' . $key;
            if ($provider === 'openrouter') {
                $headers[] = 'HTTP-Referer: ' . $referer;
                $headers[] = 'X-Title: Fortress CMS';
            }
            $body = [
                'model' => $model,
                'temperature' => $temperature,
                'max_tokens' => $maxTokens,
                'messages' => [
                    ['role' => 'system', 'content' => $system],
                    ['role' => 'user', 'content' => $user],
                ],
            ];
        }

        $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($json)) {
            return ['url' => '', 'headers' => [], 'body' => '', 'error' => 'Unable to encode the request.'];
        }

        return [
            'url' => (string) $definition['endpoint'],
            'headers' => $headers,
            'body' => $json,
            'error' => '',
        ];
    }

    /**
     * @param array<string, mixed> $decoded
     * @return array{0: string, 1: array<string, int>}
     */
    public static function parseResponse(string $provider, array $decoded): array
    {
        $definition = self::provider($provider);
        $transport = $definition['transport'] ?? 'openai';
        $text = '';
        $usage = [];

        if ($transport === 'anthropic') {
            $blocks = $decoded['content'] ?? [];
            if (is_array($blocks)) {
                foreach ($blocks as $block) {
                    if (is_array($block) && ($block['type'] ?? '') === 'text' && is_string($block['text'] ?? null)) {
                        $text .= $block['text'];
                    }
                }
            }
            $rawUsage = $decoded['usage'] ?? [];
            if (is_array($rawUsage)) {
                $usage = [
                    'prompt' => (int) ($rawUsage['input_tokens'] ?? 0),
                    'completion' => (int) ($rawUsage['output_tokens'] ?? 0),
                ];
            }
        } else {
            $choices = $decoded['choices'] ?? [];
            if (is_array($choices) && isset($choices[0]) && is_array($choices[0])) {
                $message = $choices[0]['message'] ?? [];
                if (is_array($message) && is_string($message['content'] ?? null)) {
                    $text = $message['content'];
                } elseif (is_string($choices[0]['text'] ?? null)) {
                    $text = $choices[0]['text'];
                }
            }
            $rawUsage = $decoded['usage'] ?? [];
            if (is_array($rawUsage)) {
                $usage = [
                    'prompt' => (int) ($rawUsage['prompt_tokens'] ?? 0),
                    'completion' => (int) ($rawUsage['completion_tokens'] ?? 0),
                ];
            }
        }

        return [trim($text), $usage];
    }

    /**
     * @param array<string, mixed> $decoded
     */
    public static function errorMessage(array $decoded): string
    {
        foreach (['error', 'message', 'detail'] as $field) {
            $value = $decoded[$field] ?? null;
            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 300);
            }
            if (is_array($value) && is_string($value['message'] ?? null)) {
                return mb_substr($value['message'], 0, 300);
            }
        }
        return 'No error detail returned.';
    }

    /* ------------------------------------------------------------------ */
    /* Prompt helpers                                                     */
    /* ------------------------------------------------------------------ */

    /**
     * Generate a complete multilingual-ready draft.
     *
     * @param array{topic: string, locale: string, tone?: string, audience?: string, keywords?: string, length?: int, type?: string} $brief
     * @return array{ok: bool, article: array<string, string>, error: string, meta: array<string, mixed>}
     */
    public static function generateArticle(array $brief): array
    {
        $brief = (array) Hooks::applyFilters('ai.brief', $brief);
        $locale = I18n::valid($brief['locale'] ?? null) ? (string) $brief['locale'] : Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $topic = trim((string) ($brief['topic'] ?? ''));
        if ($topic === '') {
            return ['ok' => false, 'article' => [], 'error' => 'A topic is required.', 'meta' => []];
        }

        $tone = trim((string) ($brief['tone'] ?? Settings::get('ai_tone', '')));
        $audience = trim((string) ($brief['audience'] ?? ''));
        $keywords = trim((string) ($brief['keywords'] ?? ''));
        $length = max(300, min(2500, (int) ($brief['length'] ?? 900)));

        $system = 'You are the senior editor of a multilingual content team. '
            . 'You write factual, well-structured Markdown with short paragraphs. '
            . 'Never invent statistics, never add links you cannot verify, never mention that you are an AI. '
            . 'Answer only with valid JSON.';

        $prompt = "Write an article in " . I18n::englishName($locale) . " (locale: " . $locale . ").\n"
            . "Topic: " . $topic . "\n"
            . ($audience !== '' ? "Audience: " . $audience . "\n" : '')
            . ($tone !== '' ? "Tone: " . $tone . "\n" : '')
            . ($keywords !== '' ? "Keywords to include naturally: " . $keywords . "\n" : '')
            . "Target length: about " . $length . " words.\n\n"
            . "Return JSON with exactly these keys:\n"
            . '{"title":"...","slug":"kebab-case-slug","excerpt":"one or two sentences",'
            . '"body_md":"Markdown starting with an H2, sections, and a short conclusion",'
            . '"seo_title":"max 60 characters","seo_description":"max 155 characters"}';

        $result = self::complete($system, $prompt, [
            'temperature' => 0.65,
            'max_tokens' => min(6000, max(1200, (int) Settings::int('ai_max_tokens', 2000))),
        ]);

        if (!$result['ok']) {
            return ['ok' => false, 'article' => [], 'error' => $result['error'], 'meta' => $result];
        }

        $decoded = self::extractJson($result['text']);
        if ($decoded === null) {
            return ['ok' => false, 'article' => [], 'error' => 'The model did not return valid JSON.', 'meta' => $result];
        }

        $article = self::normalizeArticle($decoded, $locale);
        if ($article['title'] === '' || $article['body_md'] === '') {
            return ['ok' => false, 'article' => [], 'error' => 'The generated article is incomplete.', 'meta' => $result];
        }

        $article = (array) Hooks::applyFilters('ai.article', $article, $brief);
        Hooks::doAction('ai.generated', $article, $result);

        return ['ok' => true, 'article' => $article, 'error' => '', 'meta' => $result];
    }

    /**
     * @param array<string, mixed> $payload
     */
    public static function assist(string $action, array $payload): array
    {
        $locale = I18n::valid($payload['locale'] ?? null) ? (string) $payload['locale'] : Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE);
        $text = (string) ($payload['text'] ?? '');
        $title = (string) ($payload['title'] ?? '');
        $language = I18n::englishName($locale);

        $system = 'You are a precise editorial assistant. Keep the original facts and language. '
            . 'Answer only with the requested content, without preamble or commentary.';

        switch ($action) {
            case 'improve':
                $prompt = "Rewrite the following Markdown in " . $language . " for clarity, rhythm and accuracy. "
                    . "Keep the structure, headings and Markdown syntax. Return only the Markdown.\n\n" . $text;
                $max = 3000;
                break;
            case 'continue':
                $prompt = "Continue the following Markdown in " . $language . ". Add one or two coherent sections. "
                    . "Return only the new Markdown, without repeating the existing text.\n\n" . $text;
                $max = 2000;
                break;
            case 'outline':
                $prompt = "Propose a detailed outline in " . $language . " for an article titled \"" . $title . "\". "
                    . "Return a Markdown bullet list of sections and sub-points only.\n\nExisting draft:\n" . $text;
                $max = 1200;
                break;
            case 'excerpt':
                $prompt = "Write a compelling excerpt of at most 220 characters in " . $language . " for this article. "
                    . "Return only the excerpt.\n\nTitle: " . $title . "\n\n" . $text;
                $max = 400;
                break;
            case 'seo':
                $prompt = "Produce SEO metadata in " . $language . " for this article. Return only JSON: "
                    . '{"seo_title":"max 60 chars","seo_description":"max 155 chars"}' . "\n\nTitle: " . $title . "\n\n" . $text;
                $max = 500;
                break;
            case 'titles':
                $prompt = "Propose 5 headline options in " . $language . " for this article. Return only a JSON array of strings.\n\n" . $text;
                $max = 500;
                break;
            case 'translate':
                $target = I18n::valid($payload['target'] ?? null) ? (string) $payload['target'] : 'en';
                $prompt = "Translate the following Markdown into " . I18n::englishName($target) . ". "
                    . "Preserve Markdown structure, code blocks and links. Return only the translation.\n\n" . $text;
                $max = 4000;
                break;
            default:
                return ['ok' => false, 'text' => '', 'error' => 'Unknown action.', 'meta' => []];
        }

        if ($text === '' && $action !== 'outline') {
            return ['ok' => false, 'text' => '', 'error' => 'There is no text to work with.', 'meta' => []];
        }

        $result = self::complete($system, $prompt, [
            'temperature' => 0.5,
            'max_tokens' => $max,
        ]);

        if (!$result['ok']) {
            return ['ok' => false, 'text' => '', 'error' => $result['error'], 'meta' => $result];
        }

        $text = (string) Hooks::applyFilters('ai.assist', $result['text'], $action, $payload);

        return ['ok' => true, 'text' => $text, 'error' => '', 'meta' => $result];
    }

    public static function translate(string $markdown, string $target): array
    {
        return self::assist('translate', ['text' => $markdown, 'target' => $target]);
    }

    /* ------------------------------------------------------------------ */
    /* Autopilot                                                          */
    /* ------------------------------------------------------------------ */

    /** @return array<string, mixed> */
    public static function testConnection(?string $provider = null): array
    {
        $provider = $provider ?? self::activeProvider();
        if ($provider === null) {
            return ['ok' => false, 'error' => 'No provider selected.', 'provider' => '', 'model' => '', 'duration_ms' => 0];
        }
        $result = self::complete(
            'You are a health check. Answer with the single word: OK',
            'Reply with OK.',
            ['provider' => $provider, 'temperature' => 0, 'max_tokens' => 8, 'timeout' => 30]
        );
        self::logJob('test', $result, ['locale' => null]);
        return $result;
    }

    /**
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    public static function runAutopilot(bool $force = false, ?int $actorId = null, string $actorEmail = 'ai@autopilot'): array
    {
        $db = App::$db;
        $summary = [
            'ok' => true,
            'generated' => 0,
            'published' => 0,
            'skipped' => 0,
            'errors' => [],
            'messages' => [],
        ];
        if ($db === null) {
            $summary['ok'] = false;
            $summary['errors'][] = 'Database unavailable.';
            return $summary;
        }

        $summary['published'] = self::publishScheduled($db);

        $mode = Settings::get('ai_automation', 'manual');
        if (!$force && $mode !== 'auto') {
            $summary['messages'][] = 'Autopilot is in ' . $mode . ' mode: generation skipped.';
            return $summary;
        }
        if (!self::isReady()) {
            $summary['ok'] = false;
            $summary['errors'][] = 'The AI engine is not configured.';
            return $summary;
        }

        $today = gmdate('Y-m-d');
        $used = (int) $db->value('SELECT COUNT(*) FROM ai_jobs WHERE action = ? AND created_at >= ?', ['autopilot', $today . 'T00:00:00Z']);
        $dailyCap = max(1, Settings::int('ai_max_per_day', 5));
        if ($used >= $dailyCap) {
            $summary['messages'][] = 'Daily AI quota reached (' . $used . '/' . $dailyCap . ').';
            return $summary;
        }

        $perRun = max(1, min(5, Settings::int('ai_autopilot_per_run', 1)));
        $remaining = min($perRun, $dailyCap - $used);
        $topics = self::topicQueue($db);
        if ($topics === []) {
            $summary['messages'][] = 'No topic left in the queue.';
            return $summary;
        }

        $locales = Settings::jsonList('ai_autopilot_locales');
        $locales = array_values(array_intersect($locales, Settings::enabledLocales()));
        if ($locales === []) {
            $locales = [Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)];
        }

        $leadDays = max(0, min(90, Settings::int('ai_autopilot_lead_days', 3)));
        $publishNow = Settings::bool('ai_autopilot_publish') && $leadDays === 0;

        foreach (array_slice($topics, 0, $remaining) as $topic) {
            $translations = [];
            $slugBase = '';
            $lastResult = null;
            $failed = false;

            foreach ($locales as $locale) {
                $generated = self::generateArticle([
                    'topic' => $topic,
                    'locale' => $locale,
                    'tone' => Settings::get('ai_tone', ''),
                    'keywords' => '',
                    'length' => 900,
                ]);
                $lastResult = $generated['meta'];
                if (!$generated['ok']) {
                    $failed = true;
                    $summary['errors'][] = $topic . ' [' . $locale . ']: ' . $generated['error'];
                    break;
                }
                $article = $generated['article'];
                if ($slugBase === '') {
                    $slugBase = $article['slug'];
                }
                $translations[$locale] = [
                    'title' => $article['title'],
                    'slug' => $locale === ($locales[0] ?? 'en') ? $slugBase : $slugBase . '-' . $locale,
                    'excerpt' => $article['excerpt'],
                    'body_md' => $article['body_md'],
                    'seo_title' => $article['seo_title'],
                    'seo_description' => $article['seo_description'],
                ];
            }

            if ($failed || $translations === []) {
                self::logJob('autopilot', $lastResult ?? [], [
                    'locale' => implode(',', $locales),
                    'status' => 'error',
                    'topic' => $topic,
                ]);
                continue;
            }

            $publishedAt = gmdate('Y-m-d\TH:i:s\Z', time() + $leadDays * 86400);
            $saved = Content::save([
                'type' => 'post',
                'status' => $publishNow ? 'published' : 'draft',
                'auto_publish' => true,
                'ai_generated' => true,
                'published_at' => $publishedAt,
                'translations' => $translations,
            ], $actorId ?? self::systemActorId($db), $actorEmail);

            if (!$saved['ok']) {
                $summary['errors'][] = $topic . ': ' . implode(' ', $saved['errors'] ?? ['save failed']);
                self::logJob('autopilot', $lastResult ?? [], ['locale' => implode(',', $locales), 'status' => 'error', 'topic' => $topic]);
                continue;
            }

            $summary['generated']++;
            self::logJob('autopilot', $lastResult ?? [], [
                'locale' => implode(',', $locales),
                'content_id' => (int) ($saved['id'] ?? 0),
                'topic' => $topic,
                'status' => 'ok',
            ]);
            Audit::log($db, 'ai.autopilot', 'content:' . ($saved['id'] ?? 0), ['topic' => $topic]);
        }

        return $summary;
    }

    public static function publishScheduled(?Database $db = null): int
    {
        $db = $db ?? App::$db;
        if ($db === null) {
            return 0;
        }
        $now = now_iso();
        $rows = $db->fetchAll(
            "SELECT id, published_at FROM content
             WHERE status = 'draft' AND auto_publish = 1
               AND published_at IS NOT NULL AND published_at <= ?",
            [$now]
        );
        $count = 0;
        foreach ($rows as $row) {
            $db->update('content', ['status' => 'published', 'updated_at' => $now], ['id' => (int) $row['id']]);
            Audit::log($db, 'ai.published_scheduled', 'content:' . (int) $row['id']);
            $count++;
        }
        return $count;
    }

    /** @return list<string> */
    public static function topicQueue(Database $db): array
    {
        $raw = Settings::get('ai_autopilot_topics', '');
        $topics = [];
        foreach (preg_split('/\r\n|\r|\n/', $raw) ?: [] as $line) {
            $line = trim($line);
            if ($line !== '' && !str_starts_with($line, '#')) {
                $topics[] = mb_substr($line, 0, 200);
            }
        }
        if ($topics === []) {
            return [];
        }

        $used = [];
        foreach ($db->fetchAll("SELECT meta FROM ai_jobs WHERE action = 'autopilot' ORDER BY id DESC LIMIT 500") as $row) {
            $meta = json_decode((string) ($row['meta'] ?? ''), true);
            if (is_array($meta) && is_string($meta['topic'] ?? null)) {
                $used[mb_strtolower((string) $meta['topic'])] = true;
            }
        }

        return array_values(array_filter($topics, static fn (string $topic): bool => !isset($used[mb_strtolower($topic)])));
    }

    /** @return array<string, int|string> */
    public static function stats(Database $db): array
    {
        $today = gmdate('Y-m-d') . 'T00:00:00Z';
        return [
            'jobs_today' => (int) $db->value('SELECT COUNT(*) FROM ai_jobs WHERE created_at >= ?', [$today]),
            'jobs_total' => (int) $db->value('SELECT COUNT(*) FROM ai_jobs'),
            'failures' => (int) $db->value("SELECT COUNT(*) FROM ai_jobs WHERE status = 'error'"),
            'scheduled' => (int) $db->value("SELECT COUNT(*) FROM content WHERE status = 'draft' AND auto_publish = 1"),
            'ai_content' => (int) $db->value('SELECT COUNT(*) FROM content WHERE ai_generated = 1'),
            'tokens_prompt' => (int) $db->value('SELECT COALESCE(SUM(prompt_tokens),0) FROM ai_jobs'),
            'tokens_completion' => (int) $db->value('SELECT COALESCE(SUM(completion_tokens),0) FROM ai_jobs'),
        ];
    }

    /** @return list<array<string, mixed>> */
    public static function recentJobs(Database $db, int $limit = 15): array
    {
        return $db->fetchAll('SELECT * FROM ai_jobs ORDER BY id DESC LIMIT ' . max(1, min(100, $limit)));
    }

    /**
     * Persist a job row (never stores prompts or keys).
     *
     * @param array<string, mixed> $result
     * @param array<string, mixed> $context
     */
    public static function logJob(string $action, array $result, array $context = []): void
    {
        $db = App::$db;
        if ($db === null) {
            return;
        }
        $status = (string) ($context['status'] ?? (($result['ok'] ?? false) ? 'ok' : 'error'));
        $meta = [];
        foreach (['topic', 'content_id', 'locale'] as $field) {
            if (isset($context[$field])) {
                $meta[$field] = $context[$field];
            }
        }
        try {
            $db->insert('ai_jobs', [
                'created_at' => now_iso(),
                'finished_at' => now_iso(),
                'provider' => mb_substr((string) ($result['provider'] ?? Settings::get('ai_provider', '')), 0, 32),
                'model' => mb_substr((string) ($result['model'] ?? ''), 0, 120),
                'action' => mb_substr($action, 0, 40),
                'status' => $status === 'ok' ? 'ok' : 'error',
                'content_id' => isset($context['content_id']) ? (int) $context['content_id'] : null,
                'locale' => isset($context['locale']) ? mb_substr((string) $context['locale'], 0, 5) : null,
                'prompt_tokens' => (int) ($result['usage']['prompt'] ?? 0),
                'completion_tokens' => (int) ($result['usage']['completion'] ?? 0),
                'duration_ms' => (int) ($result['duration_ms'] ?? 0),
                'error' => ($result['ok'] ?? false) ? null : mb_substr((string) ($result['error'] ?? ''), 0, 500),
                'meta' => $meta === [] ? null : (string) json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (\Throwable $e) {
            error_log('[ai] unable to log job: ' . $e->getMessage());
        }
    }

    /* ------------------------------------------------------------------ */
    /* Internals                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * @param array<string, mixed> $decoded
     * @return array<string, string>
     */
    private static function normalizeArticle(array $decoded, string $locale): array
    {
        $title = trim((string) ($decoded['title'] ?? ''));
        $body = (string) ($decoded['body_md'] ?? ($decoded['body'] ?? ''));
        $slug = trim((string) ($decoded['slug'] ?? ''));
        $excerpt = trim((string) ($decoded['excerpt'] ?? ''));
        $seoTitle = trim((string) ($decoded['seo_title'] ?? ''));
        $seoDescription = trim((string) ($decoded['seo_description'] ?? ''));

        if ($slug === '' && $title !== '') {
            $slug = Str::slug($title);
        }
        if ($excerpt === '' && $body !== '') {
            $excerpt = Str::limit(Markdown::plain($body), 220);
        }

        return [
            'title' => mb_substr($title, 0, 200),
            'slug' => Str::validSlug($slug) ? $slug : Str::uniqueSlug($title !== '' ? $title : 'draft'),
            'excerpt' => mb_substr($excerpt, 0, 500),
            'body_md' => trim($body),
            'seo_title' => mb_substr($seoTitle !== '' ? $seoTitle : $title, 0, 255),
            'seo_description' => mb_substr($seoDescription !== '' ? $seoDescription : $excerpt, 0, 500),
            'locale' => $locale,
        ];
    }

    /** @return array<string, mixed>|null */
    public static function extractJson(string $text): ?array
    {
        $candidate = trim($text);
        $candidate = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', $candidate) ?? $candidate;
        $decoded = json_decode($candidate, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($candidate, '{');
        $end = strrpos($candidate, '}');
        if ($start !== false && $end !== false && $end > $start) {
            $slice = substr($candidate, $start, $end - $start + 1);
            $decoded = json_decode($slice, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        return null;
    }

    private static function systemActorId(Database $db): int
    {
        return (int) ($db->value("SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1") ?? 1);
    }

    private static function clampTemperature(float $value): float
    {
        return max(0.0, min(1.5, round($value, 2)));
    }

    private static function clampTokens(int $value): int
    {
        return max(64, min(8000, $value));
    }

    /** @return array{ok: bool, text: string, provider: string, model: string, usage: array<string, int>, duration_ms: int, error: string} */
    private static function failure(string $provider, string $model, string $error, float $started, array $usage = []): array
    {
        return [
            'ok' => false,
            'text' => '',
            'provider' => $provider,
            'model' => $model,
            'usage' => $usage,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'error' => $error,
        ];
    }

    /**
     * @param list<string> $headers
     * @return array{status: int, body: string, error: string}
     */
    private static function httpPost(string $url, array $headers, string $body, int $timeout): array
    {
        $timeout = max(5, min(180, $timeout));

        if (function_exists('curl_init')) {
            $handle = curl_init($url);
            if ($handle === false) {
                return ['status' => 0, 'body' => '', 'error' => 'Unable to initialize the HTTP client.'];
            }
            curl_setopt_array($handle, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'Fortress CMS/' . FORTRESS_VERSION,
            ]);
            $raw = curl_exec($handle);
            $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
            $error = curl_error($handle);
            curl_close($handle);

            if (!is_string($raw)) {
                return ['status' => $status, 'body' => '', 'error' => $error !== '' ? $error : 'The HTTP request failed.'];
            }
            return ['status' => $status, 'body' => $raw, 'error' => ''];
        }

        if (!filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOL)) {
            return [
                'status' => 0,
                'body' => '',
                'error' => 'No HTTP transport available: enable the PHP curl extension or allow_url_fopen.',
            ];
        }

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", array_merge($headers, ['Content-Length: ' . strlen($body)])),
                'content' => $body,
                'timeout' => $timeout,
                'ignore_errors' => true,
                'protocol_version' => 1.1,
                'follow_location' => 0,
                'user_agent' => 'Fortress CMS/' . FORTRESS_VERSION,
            ],
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
            ],
        ]);

        $raw = @file_get_contents($url, false, $context);
        $responseHeaders = $http_response_header ?? [];
        $status = 0;
        foreach ($responseHeaders as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m) === 1) {
                $status = (int) $m[1];
            }
        }

        if (!is_string($raw)) {
            $last = error_get_last();
            return ['status' => $status, 'body' => '', 'error' => $last['message'] ?? 'The HTTP request failed.'];
        }

        return ['status' => $status, 'body' => $raw, 'error' => ''];
    }
}
