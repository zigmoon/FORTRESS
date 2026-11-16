<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Audit
{
    /** @param array<string, mixed> $meta */
    public static function log(
        Database $db,
        string $action,
        ?string $target = null,
        array $meta = [],
        ?int $actorId = null,
        ?string $actorEmail = null
    ): void {
        $request = Request::current();
        if ($actorId === null) {
            $user = Auth::user();
            if (is_array($user)) {
                $actorId = (int) $user['id'];
                $actorEmail = (string) $user['email'];
            }
        }

        $action = mb_substr(preg_replace('/[^a-zA-Z0-9_.:-]/', '', $action) ?? 'event', 0, 100);
        $target = $target === null ? null : mb_substr($target, 0, 190);

        try {
            $db->insert('audit_log', [
                'at' => now_iso(),
                'actor_id' => $actorId,
                'actor_email' => $actorEmail === null ? null : mb_substr($actorEmail, 0, 190),
                'action' => $action,
                'target' => $target,
                'ip' => $request->ip,
                'user_agent' => $request->userAgent,
                'meta' => $meta === [] ? null : json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]);
        } catch (\Throwable $e) {
            error_log('[audit] ' . $e->getMessage());
        }
    }

    /** @return list<array<string, mixed>> */
    public static function recent(Database $db, int $limit = 8, ?string $action = null): array
    {
        $limit = max(1, min(200, $limit));
        if ($action !== null && $action !== '') {
            return $db->fetchAll(
                'SELECT * FROM audit_log WHERE action = ? ORDER BY id DESC LIMIT ' . $limit,
                [$action]
            );
        }
        return $db->fetchAll('SELECT * FROM audit_log ORDER BY id DESC LIMIT ' . $limit);
    }

    /** @return array{items: list<array<string, mixed>>, total: int} */
    public static function paginate(Database $db, int $page, int $perPage = 30, string $action = ''): array
    {
        $page = max(1, $page);
        $perPage = max(1, min(100, $perPage));
        $offset = ($page - 1) * $perPage;

        if ($action !== '') {
            $total = (int) $db->value('SELECT COUNT(*) FROM audit_log WHERE action = ?', [$action]);
            $items = $db->fetchAll(
                'SELECT * FROM audit_log WHERE action = ? ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
                [$action]
            );
        } else {
            $total = (int) $db->value('SELECT COUNT(*) FROM audit_log');
            $items = $db->fetchAll(
                'SELECT * FROM audit_log ORDER BY id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
            );
        }
        return ['items' => $items, 'total' => $total];
    }

    /** @return list<string> */
    public static function actions(Database $db): array
    {
        $rows = $db->fetchAll('SELECT DISTINCT action FROM audit_log ORDER BY action ASC');
        return array_map(static fn (array $row): string => (string) $row['action'], $rows);
    }
}
