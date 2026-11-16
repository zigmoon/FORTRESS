<?php

declare(strict_types=1);

namespace Fortress\Core;

final class ApiKey
{
    public const SCOPES = [
        'content:read' => 'Read content',
        'content:write' => 'Create, update and delete content',
        'media:read' => 'Read the media library',
        'media:write' => 'Upload and delete media',
        'plugins:read' => 'Read installed plugins and hooks',
    ];

    public static function create(Database $db, string $label, array $scopes, int $createdBy, int $expiresInDays = 0): array
    {
        $label = trim($label);
        if ($label === '') {
            $label = 'API key';
        }
        $scopes = array_values(array_intersect(array_keys(self::SCOPES), $scopes));
        if ($scopes === []) {
            $scopes = ['content:read'];
        }

        $plain = 'fortress_' . bin2hex(random_bytes(24));
        $prefix = substr($plain, 0, 13) . '…';
        $expiresAt = $expiresInDays > 0 ? gmdate('Y-m-d\TH:i:s\Z', time() + $expiresInDays * 86400) : null;

        $id = $db->insert('api_keys', [
            'label' => mb_substr($label, 0, 100),
            'key_hash' => hash('sha256', $plain),
            'prefix' => $prefix,
            'scopes' => (string) json_encode($scopes),
            'created_by' => $createdBy,
            'last_used_at' => null,
            'expires_at' => $expiresAt,
            'revoked_at' => null,
            'created_at' => now_iso(),
        ]);

        Audit::log($db, 'api_key.created', 'api_key:' . $id, ['label' => $label, 'scopes' => $scopes]);

        return [
            'key' => $plain,
            'row' => $db->fetch('SELECT * FROM api_keys WHERE id = ?', [$id]) ?? [],
        ];
    }

    /**
     * Authenticate an API request and return the key row.
     *
     * @return array<string, mixed>
     */
    public static function authenticate(Database $db, Request $request): array
    {
        $header = (string) $request->header('authorization', '');
        if (!preg_match('/^Bearer\s+(fortress_[A-Za-z0-9]{16,})$/', $header, $matches)) {
            throw new HttpException(401, 'Missing or malformed API key.');
        }

        $hash = hash('sha256', $matches[1]);
        $row = $db->fetch('SELECT * FROM api_keys WHERE key_hash = ? LIMIT 1', [$hash]);
        if ($row === null) {
            throw new HttpException(401, 'Invalid API key.');
        }
        if ($row['revoked_at'] !== null) {
            throw new HttpException(401, 'This API key has been revoked.');
        }
        if ($row['expires_at'] !== null && strtotime((string) $row['expires_at']) < time()) {
            throw new HttpException(401, 'This API key has expired.');
        }

        $limit = max(10, Settings::int('api_rate_limit', 120));
        $rate = RateLimiter::hit($db, 'api:' . $row['id'], $limit, 60);
        if (!$rate['allowed']) {
            throw new HttpException(429, 'API rate limit exceeded.', ['Retry-After' => (string) $rate['retry_after']]);
        }

        $last = $row['last_used_at'] === null ? 0 : (int) strtotime((string) $row['last_used_at']);
        if (time() - $last > 60) {
            $db->update('api_keys', ['last_used_at' => now_iso()], ['id' => (int) $row['id']]);
        }

        $row['scopes_array'] = json_decode((string) $row['scopes'], true);
        if (!is_array($row['scopes_array'])) {
            $row['scopes_array'] = [];
        }
        return $row;
    }

    public static function requireScope(array $key, string $scope): void
    {
        if (!in_array($scope, $key['scopes_array'] ?? [], true)) {
            throw new HttpException(403, 'This API key does not have the required scope: ' . $scope);
        }
    }

    /** @return list<array<string, mixed>> */
    public static function all(Database $db): array
    {
        return $db->fetchAll('SELECT * FROM api_keys ORDER BY id DESC');
    }

    public static function revoke(Database $db, int $id): bool
    {
        $row = $db->fetch('SELECT * FROM api_keys WHERE id = ?', [$id]);
        if ($row === null || $row['revoked_at'] !== null) {
            return false;
        }
        $db->update('api_keys', ['revoked_at' => now_iso()], ['id' => $id]);
        Audit::log($db, 'api_key.revoked', 'api_key:' . $id, ['label' => $row['label']]);
        return true;
    }
}
