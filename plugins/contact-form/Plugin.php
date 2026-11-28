<?php

declare(strict_types=1);

namespace Fortress\Plugins\ContactForm;

use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Session;
use Fortress\Core\Str;
use Fortress\Plugin\PluginApi;
use Fortress\Plugin\PluginInterface;

final class Plugin implements PluginInterface
{
    public function register(PluginApi $api): void
    {
        $this->ensureTable($api);

        $api->route('GET', '/contact', function (Request $request) use ($api): Response {
            return $api->renderSite(
                $api->t('title'),
                $api->view('form', [
                    'sent' => $request->query('sent') === '1',
                    'errors' => [],
                    'old' => ['name' => '', 'email' => '', 'message' => ''],
                ])
            );
        });

        $api->route('POST', '/contact', function (Request $request) use ($api): Response {
            $api->verifyCsrf();

            $old = [
                'name' => mb_substr(trim((string) $request->input('name', '')), 0, 100),
                'email' => mb_substr(trim((string) $request->input('email', '')), 0, 190),
                'message' => mb_substr(trim((string) $request->input('message', '')), 0, 5000),
            ];
            $honeypot = trim((string) $request->input('website', ''));

            if ($honeypot !== '') {
                return $api->redirect('/contact?sent=1');
            }

            $limits = $api->rateLimit('contact:' . $request->ip, 5, 600);
            if (!$limits['allowed']) {
                return $api->renderSite(
                    $api->t('title'),
                    $api->view('form', [
                        'sent' => false,
                        'errors' => [$api->t('rate_limited', [':time' => human_duration($limits['retry_after'])])],
                        'old' => $old,
                    ])
                )->withStatus(429)->withHeader('Retry-After', (string) $limits['retry_after']);
            }

            $errors = [];
            if (mb_strlen($old['name']) < 2) {
                $errors[] = $api->t('name_invalid');
            }
            if (!Str::isValidEmail($old['email'])) {
                $errors[] = $api->t('email_invalid');
            }
            if (mb_strlen($old['message']) < 10) {
                $errors[] = $api->t('message_invalid');
            }

            if ($errors !== []) {
                return $api->renderSite(
                    $api->t('title'),
                    $api->view('form', [
                        'sent' => false,
                        'errors' => $errors,
                        'old' => $old,
                    ])
                )->withStatus(422);
            }

            $api->db()->insert('contact_messages', [
                'name' => $old['name'],
                'email' => $old['email'],
                'message' => $old['message'],
                'ip_hash' => hash('sha256', $request->ip),
                'user_agent' => mb_substr($request->userAgent, 0, 255),
                'created_at' => now_iso(),
            ]);

            Session::flash('success', $api->t('success'));
            return $api->redirect('/contact?sent=1');
        });

        $api->adminMenu($api->t('menu'), 'messages', function (Request $request) use ($api): Response {
            $rows = $api->db()->fetchAll('SELECT * FROM contact_messages ORDER BY id DESC LIMIT 200');
            return Response::html($api->view('messages', ['rows' => $rows]));
        }, 20);
    }

    private function ensureTable(PluginApi $api): void
    {
        $db = $api->db();
        if ($db->driver() === 'mysql') {
            $sql = "CREATE TABLE IF NOT EXISTS contact_messages (
                id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL,
                message TEXT NOT NULL,
                ip_hash CHAR(64) NOT NULL,
                user_agent VARCHAR(255) NULL,
                created_at VARCHAR(40) NOT NULL,
                KEY idx_contact_created (created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        } elseif ($db->driver() === 'pgsql') {
            $sql = "CREATE TABLE IF NOT EXISTS contact_messages (
                id SERIAL PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(190) NOT NULL,
                message TEXT NOT NULL,
                ip_hash VARCHAR(64) NOT NULL,
                user_agent VARCHAR(255) NULL,
                created_at VARCHAR(40) NOT NULL
            )";
        } else {
            $sql = "CREATE TABLE IF NOT EXISTS contact_messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                message TEXT NOT NULL,
                ip_hash TEXT NOT NULL,
                user_agent TEXT NULL,
                created_at TEXT NOT NULL
            )";
        }
        $db->pdo()->exec($sql);
        if ($db->driver() === 'pgsql') {
            $db->pdo()->exec('CREATE INDEX IF NOT EXISTS idx_contact_created ON contact_messages (created_at)');
        }
    }
}
