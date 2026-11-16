<?php

declare(strict_types=1);

namespace Fortress\Plugins\SeoPro;

use Fortress\Core\Csrf;
use Fortress\Core\Media;
use Fortress\Core\Request;
use Fortress\Core\Response;
use Fortress\Core\Session;
use Fortress\Plugin\PluginApi;
use Fortress\Plugin\PluginInterface;

final class Plugin implements PluginInterface
{
    public function register(PluginApi $api): void
    {
        $settings = $api->settings(self::defaults());

        $api->addFilter('site.head', static function (string $head, array $seo = [], string $content = '') use ($settings, $api): string {
            $extra = '';

            $twitter = trim((string) ($settings['twitter_site'] ?? ''));
            if ($twitter !== '') {
                $twitter = '@' . ltrim($twitter, '@');
                if (preg_match('/^@[A-Za-z0-9_]{1,15}$/', $twitter) === 1) {
                    $extra .= '<meta name="twitter:site" content="' . e($twitter) . '">' . "\n";
                }
            }

            $defaultImage = (int) ($settings['default_image'] ?? 0);
            if ($defaultImage > 0 && empty($seo['image'])) {
                $mediaRow = Media::find($defaultImage);
                if ($mediaRow !== null) {
                    $absolute = $api->absoluteUrl('/media/' . (int) $mediaRow['id'] . '/' . rawurlencode((string) $mediaRow['filename']));
                    $extra .= '<meta property="og:image" content="' . e($absolute) . '">' . "\n";
                    $extra .= '<meta name="twitter:image" content="' . e($absolute) . '">' . "\n";
                    $extra .= '<meta name="twitter:card" content="summary_large_image">' . "\n";
                }
            }

            $organization = trim((string) ($settings['organization'] ?? ''));
            if (($settings['enable_jsonld'] ?? '1') === '1' && $organization !== '') {
                $payload = [
                    '@context' => 'https://schema.org',
                    '@type' => 'Organization',
                    'name' => $organization,
                    'url' => $api->absoluteUrl('/'),
                ];
                $extra .= '<script type="application/ld+json" nonce="' . e(csp_nonce()) . '">'
                    . json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP)
                    . '</script>' . "\n";
            }

            return $head . $extra;
        }, 20);

        $api->adminMenu($api->t('menu'), 'settings', function (Request $request) use ($api): Response {
            if ($request->isPost()) {
                $api->verifyCsrf();
                $twitter = trim((string) $request->input('twitter_site', ''));
                if ($twitter !== '' && preg_match('/^@?[A-Za-z0-9_]{1,15}$/', $twitter) !== 1) {
                    Session::flash('error', $api->t('invalid_twitter'));
                } else {
                    $api->saveSettings([
                        'twitter_site' => $twitter,
                        'default_image' => max(0, (int) $request->input('default_image', 0)),
                        'organization' => mb_substr(trim((string) $request->input('organization', '')), 0, 190),
                        'enable_jsonld' => $request->boolean('enable_jsonld') ? '1' : '0',
                    ]);
                    Session::flash('success', t('common.save_changes'));
                }
                return $api->redirect('/admin/plugins/seo-pro/settings');
            }

            return Response::html($api->view('settings', [
                'settings' => $api->settings(self::defaults()),
                'media' => Media::images(100),
                'action' => $api->url('/admin/plugins/seo-pro/settings'),
            ]));
        });
    }

    /** @return array<string, string> */
    private static function defaults(): array
    {
        return [
            'twitter_site' => '',
            'default_image' => '0',
            'organization' => '',
            'enable_jsonld' => '1',
        ];
    }
}
