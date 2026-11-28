<?php

declare(strict_types=1);

namespace Fortress\Core;

final class Migrator
{
    public function __construct(private Database $db)
    {
    }

    public function run(): void
    {
        $driver = $this->db->driver();
        $mysql = $driver === 'mysql';
        $pgsql = $driver === 'pgsql';

        $id = match ($driver) {
            'mysql' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY',
            'pgsql' => 'SERIAL PRIMARY KEY',
            default => 'INTEGER PRIMARY KEY AUTOINCREMENT',
        };
        $userId = $mysql ? 'INT UNSIGNED NULL' : 'INTEGER NULL';
        $mediaId = $mysql ? 'INT UNSIGNED NULL' : 'INTEGER NULL';
        $key = $mysql || $pgsql ? 'VARCHAR(190)' : 'TEXT';
        $short = $mysql || $pgsql ? 'VARCHAR(100)' : 'TEXT';
        $mid = $mysql || $pgsql ? 'VARCHAR(500)' : 'TEXT';
        $long = $mysql ? 'LONGTEXT' : 'TEXT';
        /* Booleans stay 0/1 integers on every engine: portable reads, no casts. */
        $bool = $mysql ? 'TINYINT(1) NOT NULL DEFAULT 0' : ($pgsql ? 'SMALLINT NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0');
        $int = $mysql ? 'INT UNSIGNED NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0';
        $engine = $mysql ? ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci' : '';

        $tables = [];

        $tables[] = "CREATE TABLE IF NOT EXISTS users (
            id $id,
            email $key NOT NULL,
            name $short NOT NULL,
            password_hash $key NOT NULL,
            role VARCHAR(20) NOT NULL DEFAULT 'admin',
            totp_secret $long NULL,
            totp_enabled $bool,
            recovery_codes $long NULL,
            session_version $int,
            last_login_at $key NULL,
            created_at $key NOT NULL,
            updated_at $key NOT NULL,
            " . ($mysql ? 'UNIQUE KEY uniq_users_email (email)' : 'UNIQUE (email)') . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS media (
            id $id,
            filename $key NOT NULL,
            original_name $key NOT NULL,
            mime VARCHAR(100) NOT NULL,
            size $int,
            width $int,
            height $int,
            alt $mid NULL,
            uploaded_by $userId,
            created_at $key NOT NULL,
            " . ($mysql ? 'UNIQUE KEY uniq_media_filename (filename), KEY idx_media_created (created_at)' : 'UNIQUE (filename)') . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS content (
            id $id,
            type VARCHAR(20) NOT NULL DEFAULT 'page',
            status VARCHAR(20) NOT NULL DEFAULT 'draft',
            author_id $userId,
            featured_image $mediaId,
            in_menu $bool,
            menu_order $int,
            is_home $bool,
            auto_publish $bool,
            ai_generated $bool,
            ai_watermark $bool,
            created_at $key NOT NULL,
            updated_at $key NOT NULL,
            published_at $key NULL"
            . ($mysql ? ', KEY idx_content_type_status (type, status), KEY idx_content_published (published_at)' : '')
            . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS content_translations (
            id $id,
            content_id " . ($mysql ? 'INT UNSIGNED NOT NULL' : 'INTEGER NOT NULL') . ",
            locale VARCHAR(5) NOT NULL,
            title VARCHAR(255) NOT NULL,
            slug $key NOT NULL,
            excerpt $mid NULL,
            body_md $long NULL,
            body_html $long NULL,
            seo_title VARCHAR(255) NULL,
            seo_description $mid NULL,
            " . ($mysql
                ? 'UNIQUE KEY uniq_slug_locale (locale, slug), UNIQUE KEY uniq_content_locale (content_id, locale), KEY idx_trans_locale (locale)'
                : 'UNIQUE (locale, slug), UNIQUE (content_id, locale)')
            . ",
            CONSTRAINT fk_trans_content FOREIGN KEY (content_id) REFERENCES content(id) ON DELETE CASCADE
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS settings (
            skey VARCHAR(100) NOT NULL PRIMARY KEY,
            svalue $long NULL
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS plugins (
            name VARCHAR(64) NOT NULL PRIMARY KEY,
            version VARCHAR(32) NOT NULL,
            enabled $bool,
            checksum VARCHAR(64) NULL,
            settings $long NULL,
            installed_at $key NOT NULL,
            updated_at $key NOT NULL
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS api_keys (
            id $id,
            label $short NOT NULL,
            key_hash " . ($pgsql ? 'VARCHAR(64)' : 'CHAR(64)') . " NOT NULL,
            prefix VARCHAR(24) NOT NULL,
            scopes $long NOT NULL,
            created_by $userId,
            last_used_at $key NULL,
            expires_at $key NULL,
            revoked_at $key NULL,
            created_at $key NOT NULL,
            " . ($mysql ? 'UNIQUE KEY uniq_api_hash (key_hash)' : 'UNIQUE (key_hash)') . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS audit_log (
            id $id,
            at $key NOT NULL,
            actor_id $userId,
            actor_email $key NULL,
            action VARCHAR(100) NOT NULL,
            target $key NULL,
            ip VARCHAR(45) NOT NULL,
            user_agent $key NULL,
            meta $long NULL"
            . ($mysql ? ', KEY idx_audit_at (at), KEY idx_audit_action (action)' : '')
            . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS rate_limits (
            bucket $key NOT NULL PRIMARY KEY,
            hits $int,
            reset_at " . ($mysql ? 'INT UNSIGNED NOT NULL DEFAULT 0' : 'INTEGER NOT NULL DEFAULT 0') . "
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS schema_migrations (
            version VARCHAR(50) NOT NULL PRIMARY KEY,
            applied_at $key NOT NULL
        ) $engine";

        $tables[] = "CREATE TABLE IF NOT EXISTS ai_jobs (
            id $id,
            created_at $key NOT NULL,
            finished_at $key NULL,
            provider VARCHAR(32) NOT NULL,
            model VARCHAR(120) NOT NULL,
            action VARCHAR(40) NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'pending',
            content_id $mediaId,
            locale VARCHAR(5) NULL,
            prompt_tokens $int,
            completion_tokens $int,
            duration_ms $int,
            error $mid NULL,
            meta $long NULL
            " . ($mysql ? ', KEY idx_ai_created (created_at), KEY idx_ai_status (status)' : '')
            . "
        ) $engine";
        $tables[] = "CREATE TABLE IF NOT EXISTS consent_log (
            id $id,
            at $key NOT NULL,
            policy_version VARCHAR(20) NOT NULL,
            categories $long NOT NULL,
            action VARCHAR(20) NOT NULL,
            ip_hash " . ($pgsql ? 'VARCHAR(32)' : 'CHAR(32)') . " NULL,
            user_agent $key NULL"
            . ($mysql ? ', KEY idx_consent_at (at)' : '')
            . "
        ) $engine";
        $tables[] = "CREATE TABLE IF NOT EXISTS live_sessions (
            id $id,
            content_id $mediaId,
            kind VARCHAR(10) NOT NULL DEFAULT 'video',
            title $mid NOT NULL,
            filename $key NOT NULL,
            mime VARCHAR(100) NOT NULL,
            size $int,
            duration_seconds $int,
            status VARCHAR(20) NOT NULL DEFAULT 'recording',
            created_by $userId,
            created_at $key NOT NULL,
            published_at $key NULL
            " . ($mysql ? ', KEY idx_live_content (content_id), KEY idx_live_status (status)' : '') . "
        ) $engine";

        foreach ($tables as $sql) {
            $this->db->pdo()->exec($sql);
        }

        if (!$mysql) {
            $indexes = [
                'CREATE INDEX IF NOT EXISTS idx_content_type_status ON content (type, status)',
                'CREATE INDEX IF NOT EXISTS idx_content_published ON content (published_at)',
                'CREATE INDEX IF NOT EXISTS idx_trans_locale ON content_translations (locale)',
                'CREATE INDEX IF NOT EXISTS idx_media_created ON media (created_at)',
                'CREATE INDEX IF NOT EXISTS idx_audit_at ON audit_log (at)',
                'CREATE INDEX IF NOT EXISTS idx_audit_action ON audit_log (action)',
                'CREATE INDEX IF NOT EXISTS idx_ai_created ON ai_jobs (created_at)',
                'CREATE INDEX IF NOT EXISTS idx_ai_status ON ai_jobs (status)',
                'CREATE INDEX IF NOT EXISTS idx_live_content ON live_sessions (content_id)',
                'CREATE INDEX IF NOT EXISTS idx_live_status ON live_sessions (status)',
                'CREATE INDEX IF NOT EXISTS idx_consent_at ON consent_log (at)',
            ];
            foreach ($indexes as $sql) {
                $this->db->pdo()->exec($sql);
            }
        }

        if ((int) $this->db->value('SELECT COUNT(*) FROM schema_migrations WHERE version = ?', ['1.0.0']) === 0) {
            $this->db->insert('schema_migrations', ['version' => '1.0.0', 'applied_at' => now_iso()]);
        }

        if ((int) $this->db->value('SELECT COUNT(*) FROM schema_migrations WHERE version = ?', [FORTRESS_SCHEMA_VERSION]) === 0) {
            $this->db->insert('schema_migrations', ['version' => FORTRESS_SCHEMA_VERSION, 'applied_at' => now_iso()]);
        }
    }

    /**
     * Idempotent upgrade applied at boot: creates new tables, adds new columns
     * and seeds the automation token. Cheap when the schema is already current.
     */
    public static function ensure(Database $db): void
    {
        $current = (string) $db->value('SELECT MAX(version) FROM schema_migrations');
        if ($current === '' || version_compare($current, FORTRESS_SCHEMA_VERSION, '>=')) {
            return;
        }

        (new self($db))->run();

        if (!$db->tableExists('content')) {
            return;
        }

        $flag = match ($db->driver()) {
            'mysql' => 'TINYINT(1)',
            'pgsql' => 'SMALLINT',
            default => 'INTEGER',
        };
        if (!self::columnExists($db, 'content', 'auto_publish')) {
            $db->pdo()->exec('ALTER TABLE content ADD COLUMN auto_publish ' . $flag . ' NOT NULL DEFAULT 0');
        }
        if (!self::columnExists($db, 'content', 'ai_generated')) {
            $db->pdo()->exec('ALTER TABLE content ADD COLUMN ai_generated ' . $flag . ' NOT NULL DEFAULT 0');
        }
        if (!self::columnExists($db, 'content', 'ai_watermark')) {
            $db->pdo()->exec('ALTER TABLE content ADD COLUMN ai_watermark ' . $flag . ' NOT NULL DEFAULT 1');
        }

        $db->run('DELETE FROM schema_migrations WHERE version = ?', [FORTRESS_SCHEMA_VERSION]);
        $db->insert('schema_migrations', ['version' => FORTRESS_SCHEMA_VERSION, 'applied_at' => now_iso()]);
    }

    public static function columnExists(Database $db, string $table, string $column): bool
    {
        try {
            if ($db->driver() === 'sqlite') {
                foreach ($db->fetchAll('PRAGMA table_info(' . $table . ')') as $row) {
                    if ((string) ($row['name'] ?? '') === $column) {
                        return true;
                    }
                }
                return false;
            }
            return (int) $db->value(
                'SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ' . $db->schemaFunction()
                . ' AND table_name = ? AND column_name = ?',
                [$table, $column]
            ) > 0;
        } catch (\Throwable) {
            return false;
        }
    }
}
