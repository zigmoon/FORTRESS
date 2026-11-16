<?php

declare(strict_types=1);

namespace Fortress\Controllers;

use Fortress\Core\Auth;
use Fortress\Core\Csrf;
use Fortress\Core\I18n;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Session;
use Fortress\Core\Str;
use Fortress\Core\View;

final class AdminAuthController
{
    public function __construct(private Request $request)
    {
    }

    public function showLogin(array $params = []): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/admin'));
        }
        $next = Str::safeRedirect($this->request->query('next'));
        return Response::html($this->renderLogin(['next' => $next]));
    }

    public function login(array $params = []): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/admin'));
        }

        $email = (string) $this->request->input('email', '');
        $password = (string) ($this->request->post['password'] ?? '');
        $next = Str::safeRedirect($this->request->input('next'));
        $code = (string) $this->request->input('code', '');

        $result = Auth::attempt($email, $password, $code);
        if ($result['ok']) {
            Session::flash('success', t('auth.welcome'));
            return Response::redirect($next);
        }
        if (!empty($result['two_factor'])) {
            Session::put('login_next', $next);
            Session::flash('info', t('auth.twofa_required'));
            return Response::redirect(url('/admin/2fa'));
        }

        return Response::html($this->renderLogin([
            'email' => $email,
            'next' => $next,
            'error' => (string) ($result['error'] ?? t('auth.invalid')),
            'retry' => (int) ($result['retry'] ?? 0),
        ]));
    }

    public function showTwoFactor(array $params = []): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/admin'));
        }
        if (!Auth::pendingTwoFactor()) {
            Session::flash('warning', t('auth.twofa_expired'));
            return Response::redirect(url('/admin/login'));
        }
        return Response::html($this->renderTwoFactor([]));
    }

    public function verifyTwoFactor(array $params = []): Response
    {
        if (Auth::check()) {
            return Response::redirect(url('/admin'));
        }

        $code = (string) $this->request->input('code', '');
        $result = Auth::verifyPendingTwoFactor($code);
        if ($result['ok']) {
            $next = Str::safeRedirect(Session::pull('login_next', '/admin'));
            Session::flash('success', t('auth.welcome'));
            return Response::redirect($next);
        }

        return Response::html($this->renderTwoFactor([
            'error' => (string) ($result['error'] ?? t('auth.code_invalid')),
            'retry' => (int) ($result['retry'] ?? 0),
        ]));
    }

    public function logout(array $params = []): Response
    {
        Auth::logout();
        Session::flash('info', t('auth.logged_out'));
        return Response::redirect(url('/admin/login'));
    }

    /** @param array<string, mixed> $data */
    private function renderLogin(array $data): string
    {
        return View::render('admin/login', $data + [
            'title' => t('auth.login_title'),
            'flashes' => Session::flashes(),
            'email' => '',
            'error' => '',
            'retry' => 0,
            'next' => '/admin',
        ], 'admin/auth-layout');
    }

    /** @param array<string, mixed> $data */
    private function renderTwoFactor(array $data): string
    {
        return View::render('admin/two-factor', $data + [
            'title' => t('auth.twofa_title'),
            'flashes' => Session::flashes(),
            'error' => '',
            'retry' => 0,
        ], 'admin/auth-layout');
    }
}
