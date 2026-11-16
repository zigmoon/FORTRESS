<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\App;
use Fortress\Core\Auth;
use Fortress\Core\Csrf;
use Fortress\Core\Content;
use Fortress\Core\HttpException;
use Fortress\Core\Live;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Settings;
use Fortress\Core\View;

final class LiveController
{
    public function __construct(private Request $request)
    {
    }

    public function studio(array $params = []): Response
    {
        $db = $this->db();
        $result = Live::paginate($this->request->integer('page', 1), 20);
        $posts = $db->fetchAll(
            "SELECT c.id, t.title FROM content c
             JOIN content_translations t ON t.content_id = c.id
             WHERE c.type = 'post' AND t.locale = ?
             ORDER BY c.updated_at DESC LIMIT 200",
            [Settings::get('default_locale', FORTRESS_DEFAULT_LOCALE)]
        );

        return Response::html(View::admin('admin/live', [
            'title' => t('admin.live.title'),
            'enabled' => Live::enabled(),
            'kinds' => Live::allowedKinds(),
            'result' => $result,
            'posts' => $posts,
            'maxMinutes' => Live::maxMinutes(),
            'maxMb' => Live::maxMb(),
        ]));
    }

    public function start(array $params = []): Response
    {
        $this->guard();
        $user = Auth::user();
        if ($user === null) {
            throw new HttpException(401);
        }
        $kind = (string) $this->request->input('kind', 'video');
        $title = (string) $this->request->input('title', '');
        $contentId = $this->request->integer('content_id', 0);
        if ($contentId > 0 && Content::find($contentId) === null) {
            $contentId = 0;
        }
        $session = Live::start($kind, $title, $contentId, (int) $user['id']);
        return Response::json(['ok' => true] + $session, 201);
    }

    public function chunk(array $params): Response
    {
        $this->guard(false);
        $id = (int) ($params['id'] ?? 0);
        $this->authorize($id);
        $raw = file_get_contents('php://input');
        if (!is_string($raw)) {
            return Response::json(['ok' => false, 'error' => 'Unreadable body.'], 400);
        }
        $mime = (string) $this->request->header('x-media-type', '');
        try {
            $result = Live::appendChunk($id, $raw, $mime);
        } catch (HttpException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], $e->status);
        }
        return Response::json(['ok' => true] + $result);
    }

    public function finish(array $params): Response
    {
        $this->guard();
        $id = (int) ($params['id'] ?? 0);
        $this->authorize($id);
        $duration = $this->request->integer('duration', 0);
        $publish = $this->request->boolean('publish');
        try {
            $result = Live::finish($id, $duration, $publish);
        } catch (HttpException $e) {
            return Response::json(['ok' => false, 'error' => $e->getMessage()], $e->status);
        }
        return Response::json(['ok' => true] + $result + [
            'page_url' => url('/live/' . $id),
            'media_url' => url('/live/media/' . $id),
        ]);
    }

    public function status(array $params): Response
    {
        $this->guard();
        $id = (int) ($params['id'] ?? 0);
        $this->authorize($id);
        $status = (string) $this->request->input('status', '');
        if (!Live::setStatus($id, $status)) {
            return Response::json(['ok' => false, 'error' => t('admin.live.not_found')], 404);
        }
        return Response::json(['ok' => true, 'status' => $status]);
    }

    public function delete(array $params): Response
    {
        $this->guard();
        $id = (int) ($params['id'] ?? 0);
        $this->authorize($id);
        if (!Live::delete($id)) {
            return Response::json(['ok' => false, 'error' => t('admin.live.not_found')], 404);
        }
        return Response::json(['ok' => true]);
    }

    public function media(array $params): Response
    {
        return Live::serve((int) ($params['id'] ?? 0), (string) ($params['name'] ?? ''));
    }

    public function show(array $params): Response
    {
        if (!Live::enabled()) {
            throw new HttpException(404);
        }
        $session = Live::find((int) ($params['id'] ?? 0));
        if ($session === null) {
            throw new HttpException(404);
        }
        if ($session['status'] !== 'published' && !Auth::isAdmin() && (int) $session['user_id'] !== (int) (Auth::id() ?? 0)) {
            throw new HttpException(404);
        }

        $content = !empty($session['content_id']) ? Content::find((int) $session['content_id']) : null;

        return Response::html(View::site('site/live-show', [
            'session' => $session,
            'content' => $content,
            'seo' => [
                'title' => (string) $session['title'],
                'description' => t('live.public_lead'),
                'canonical' => absolute_url('/live/' . (int) $session['id']),
                'type' => 'video.other',
                'robots' => $session['status'] === 'published' ? 'index,follow' : 'noindex,nofollow',
            ],
            'bodyClass' => 'live-page',
        ]));
    }

    /**
     * A recording belongs to the person who started it. Admins reach every take;
     * everyone else gets a 404 rather than a 403, so the endpoint never confirms
     * that someone else's recording exists.
     */
    private function authorize(int $id): void
    {
        $session = Live::find($id);
        if ($session === null) {
            throw new HttpException(404, t('admin.live.not_found'));
        }
        if (Auth::isAdmin()) {
            return;
        }
        $user = Auth::user();
        if ($user === null || (int) ($session['created_by'] ?? 0) !== (int) $user['id']) {
            throw new HttpException(404, t('admin.live.not_found'));
        }
    }

    private function guard(bool $requireCsrf = true): void
    {
        if (!Live::enabled()) {
            throw new HttpException(403, t('admin.live.disabled'));
        }
        if (!Auth::check()) {
            throw new HttpException(401);
        }
        if ($requireCsrf) {
            Csrf::verify($this->request);
        } else {
            $token = $this->request->header('x-csrf-token', '');
            $expected = Csrf::token();
            if (!is_string($token) || $token === '' || !hash_equals($expected, $token)) {
                throw new HttpException(419, 'The security token is invalid or has expired.');
            }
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
