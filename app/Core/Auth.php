<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Auth
{
    private static ?array $user = null;
    private static bool $resolved = false;
    private static ?Database $db = null;

    public static function boot(Database $db): void
    {
        self::$db = $db;
        self::$resolved = false;
        self::$user = null;

        /* The panel demo is signed in as its fictional administrator: there is
           no session, no password and nothing to escalate. */
        if (Demo::enabled()) {
            self::$user = Demo::user();
            self::$resolved = true;
            return;
        }

        $id = Session::get('auth_user_id');
        if (!is_int($id) && !is_numeric($id)) {
            return;
        }
        $id = (int) $id;

        $uaHash = hash('sha256', Request::current()->userAgent);
        if (!hash_equals((string) Session::get('auth_ua', ''), $uaHash)) {
            self::clearSessionAuth();
            return;
        }

        $lastSeen = (int) Session::get('auth_last_seen', 0);
        $idle = max(5, Settings::int('session_idle_minutes', 45)) * 60;
        if ($lastSeen === 0 || time() - $lastSeen > $idle) {
            self::clearSessionAuth();
            Session::flash('warning', t('auth.session_expired'));
            return;
        }

        $user = $db->fetch('SELECT * FROM users WHERE id = ?', [$id]);
        if ($user === null) {
            self::clearSessionAuth();
            return;
        }

        $storedVersion = (int) Session::get('auth_session_version', -1);
        if ($storedVersion !== (int) $user['session_version']) {
            self::clearSessionAuth();
            return;
        }

        self::$user = $user;
        self::$resolved = true;
        Session::put('auth_last_seen', time());
    }

    public static function user(): ?array
    {
        if (!self::$resolved) {
            self::$resolved = true;
            if (self::$db !== null) {
                self::boot(self::$db);
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user === null ? null : (int) $user['id'];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function isAdmin(): bool
    {
        $user = self::user();
        return $user !== null && ($user['role'] ?? '') === 'admin';
    }

    /**
     * @return array{ok: bool, error?: string, retry?: int, two_factor?: bool, user_id?: int}
     */
    public static function attempt(string $email, string $password, string $code = ''): array
    {
        if (self::$db === null) {
            throw new \RuntimeException('Authentication is not initialized.');
        }
        $db = self::$db;
        $request = Request::current();
        $email = Str::normalizeEmail($email);

        $ipLimit = RateLimiter::hit($db, 'login:ip:' . $request->ip, 20, 900);
        if (!$ipLimit['allowed']) {
            Audit::log($db, 'auth.rate_limited', null, ['scope' => 'ip']);
            return ['ok' => false, 'error' => t('auth.too_many'), 'retry' => $ipLimit['retry_after']];
        }

        $pairLimit = RateLimiter::hit($db, 'login:pair:' . $request->ip . ':' . substr(hash('sha256', $email), 0, 16), 5, 900);
        if (!$pairLimit['allowed']) {
            Audit::log($db, 'auth.rate_limited', null, ['scope' => 'account']);
            return ['ok' => false, 'error' => t('auth.too_many'), 'retry' => $pairLimit['retry_after']];
        }

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => t('auth.invalid')];
        }

        $user = $db->fetch('SELECT * FROM users WHERE email = ?', [$email]);
        if ($user === null) {
            Password::verifyDummy($password);
            Audit::log($db, 'auth.login_failed', null, ['email' => Str::maskEmail($email), 'reason' => 'unknown'], null, $email);
            return ['ok' => false, 'error' => t('auth.invalid')];
        }

        if (!Password::verify($password, (string) $user['password_hash'])) {
            Audit::log($db, 'auth.login_failed', 'user:' . $user['id'], ['reason' => 'password'], (int) $user['id'], $email);
            return ['ok' => false, 'error' => t('auth.invalid')];
        }

        if (Password::needsRehash((string) $user['password_hash'])) {
            $db->update('users', [
                'password_hash' => Password::hash($password),
                'updated_at' => now_iso(),
            ], ['id' => (int) $user['id']]);
        }

        if ((int) $user['totp_enabled'] === 1) {
            if ($code === '') {
                self::beginTwoFactor((int) $user['id']);
                return ['ok' => false, 'two_factor' => true, 'user_id' => (int) $user['id']];
            }
            return self::verifyTwoFactorFor($user, $code);
        }

        self::finalizeLogin($user);
        return ['ok' => true];
    }

    public static function pendingTwoFactor(): bool
    {
        $id = Session::get('auth_pending_id');
        $at = (int) Session::get('auth_pending_at', 0);
        if (!is_numeric($id) || $at === 0 || time() - $at > 300) {
            self::clearPending();
            return false;
        }
        $uaHash = hash('sha256', Request::current()->userAgent);
        return hash_equals((string) Session::get('auth_pending_ua', ''), $uaHash);
    }

    /** @return array{ok: bool, error?: string, retry?: int} */
    public static function verifyPendingTwoFactor(string $code): array
    {
        if (self::$db === null || !self::pendingTwoFactor()) {
            self::clearPending();
            return ['ok' => false, 'error' => t('auth.twofa_expired')];
        }
        $db = self::$db;
        $limit = RateLimiter::hit($db, '2fa:' . Request::current()->ip, 8, 600);
        if (!$limit['allowed']) {
            return ['ok' => false, 'error' => t('auth.too_many'), 'retry' => $limit['retry_after']];
        }
        $user = $db->fetch('SELECT * FROM users WHERE id = ?', [(int) Session::get('auth_pending_id')]);
        if ($user === null) {
            self::clearPending();
            return ['ok' => false, 'error' => t('auth.invalid')];
        }
        return self::verifyTwoFactorFor($user, $code);
    }

    /** @return array{ok: bool, error?: string, retry?: int} */
    private static function verifyTwoFactorFor(array $user, string $code): array
    {
        $db = self::$db;
        if ($db === null) {
            return ['ok' => false, 'error' => t('auth.invalid')];
        }
        $code = trim($code);
        $secret = Crypto::decrypt((string) ($user['totp_secret'] ?? ''));
        $matched = $secret !== '' ? Totp::verify($secret, $code) : false;

        if ($matched !== false) {
            $lastCounter = (int) Session::get('auth_totp_counter', 0);
            if ($matched <= $lastCounter) {
                Audit::log($db, 'auth.2fa_failed', 'user:' . $user['id'], ['reason' => 'replay'], (int) $user['id'], (string) $user['email']);
                return ['ok' => false, 'error' => t('auth.code_invalid')];
            }
            Session::put('auth_totp_counter', $matched);
            self::finalizeLogin($user);
            return ['ok' => true];
        }

        $remaining = '[]';
        if (Totp::consumeRecoveryCode((string) ($user['recovery_codes'] ?? ''), $code, $remaining)) {
            $db->update('users', ['recovery_codes' => $remaining, 'updated_at' => now_iso()], ['id' => (int) $user['id']]);
            Audit::log($db, 'auth.recovery_used', 'user:' . $user['id'], [], (int) $user['id'], (string) $user['email']);
            self::finalizeLogin($user);
            return ['ok' => true];
        }

        Audit::log($db, 'auth.2fa_failed', 'user:' . $user['id'], ['reason' => 'code'], (int) $user['id'], (string) $user['email']);
        return ['ok' => false, 'error' => t('auth.code_invalid')];
    }

    private static function beginTwoFactor(int $userId): void
    {
        Session::regenerate();
        Session::put('auth_pending_id', $userId);
        Session::put('auth_pending_at', time());
        Session::put('auth_pending_ua', hash('sha256', Request::current()->userAgent));
    }

    private static function finalizeLogin(array $user): void
    {
        $db = self::$db;
        if ($db === null) {
            throw new \RuntimeException('Authentication is not initialized.');
        }
        Session::regenerate();
        self::clearPending();
        Session::put('auth_user_id', (int) $user['id']);
        Session::put('auth_session_version', (int) $user['session_version']);
        Session::put('auth_ua', hash('sha256', Request::current()->userAgent));
        Session::put('auth_last_seen', time());
        Session::put('auth_login_at', time());
        Session::forget('auth_totp_counter');
        Csrf::rotate();

        $db->update('users', ['last_login_at' => now_iso(), 'updated_at' => now_iso()], ['id' => (int) $user['id']]);
        Audit::log($db, 'auth.login', 'user:' . $user['id'], [], (int) $user['id'], (string) $user['email']);

        self::$user = $user;
        self::$resolved = true;
        RateLimiter::clear($db, 'login:pair:' . Request::current()->ip . ':' . substr(hash('sha256', (string) $user['email']), 0, 16));
        Hooks::doAction('auth.login', $user);
    }

    public static function logout(): void
    {
        $user = self::user();
        if ($user !== null && self::$db !== null) {
            Audit::log(self::$db, 'auth.logout', 'user:' . $user['id'], [], (int) $user['id'], (string) $user['email']);
        }
        self::clearSessionAuth();
        self::$user = null;
        self::$resolved = true;
        Session::regenerate();
    }

    /** Invalidate every other session for a user (password change, 2FA change...). */
    public static function bumpSessionVersion(Database $db, int $userId): void
    {
        $version = (int) $db->value('SELECT session_version FROM users WHERE id = ?', [$userId]) + 1;
        $db->update('users', ['session_version' => $version, 'updated_at' => now_iso()], ['id' => $userId]);
        Session::put('auth_session_version', $version);
    }

    public static function enforceTwoFactor(Request $request): void
    {
        if (!Settings::bool('require_2fa')) {
            return;
        }
        $user = self::user();
        if ($user === null || (int) $user['totp_enabled'] === 1) {
            return;
        }
        $allowed = ['/admin/account', '/admin/logout'];
        if (in_array($request->path, $allowed, true)) {
            return;
        }
        Session::flash('warning', t('auth.2fa_required_notice'));
        throw new HttpException(302, '', ['Location' => url('/admin/account')]);
    }

    public static function clearPending(): void
    {
        Session::forget('auth_pending_id');
        Session::forget('auth_pending_at');
        Session::forget('auth_pending_ua');
    }

    private static function clearSessionAuth(): void
    {
        Session::forget('auth_user_id');
        Session::forget('auth_session_version');
        Session::forget('auth_ua');
        Session::forget('auth_last_seen');
        Session::forget('auth_login_at');
        Session::forget('auth_totp_counter');
        self::clearPending();
    }
}
