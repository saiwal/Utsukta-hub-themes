<?php
namespace Utsukta\SpaCore\Api\Handlers;

class Manifest
{
    public function get(): void
    {
        header('Content-Type: application/manifest+json');
        header('Cache-Control: max-age=86400');
        $hub_name = \get_config('system', 'sitename') ?: 'Hubzilla';
        $logo_512 = \get_config('system', 'sitelogo_512');
        $logo_192 = \get_config('system', 'sitelogo_192');
        // <theme>/spa-core/Api/Handlers → <theme>. spa-core is shared by every
        // Utsukta theme and the build's slug rewrite skips it, so a literal
        // "solidified" here pointed stardate's install at another theme's icons.
        $assets = '/view/theme/' . basename(dirname(__DIR__, 3)) . '/assets';
        $icons = ($logo_512 && $logo_192)
            ? [
                [
                    'src' => $logo_192,
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $logo_512,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $logo_512,
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ]
            : [
                [
                    'src' => $assets . '/pwa-192x192.png',
                    'sizes' => '192x192',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $assets . '/pwa-512x512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'any',
                ],
                [
                    'src' => $assets . '/maskable-icon-512x512.png',
                    'sizes' => '512x512',
                    'type' => 'image/png',
                    'purpose' => 'maskable',
                ],
            ];
        echo json_encode([
            'name' => $hub_name,
            'short_name' => $hub_name,
            // Stable identity: without it the browser keys the install on
            // start_url, so changing that would orphan every installed app.
            'id' => '/hq',
            'description' => $hub_name,
            'theme_color' => '#1e293b',
            'background_color' => '#0f172a',
            'display' => 'standalone',
            'start_url' => '/hq',
            'scope' => '/',
            'icons' => $icons,
            'shortcuts' => [
                ['name' => 'HQ', 'url' => '/hq'],
                ['name' => \t('Network'), 'url' => '/network'],
            ],
            // Text and links shared from other apps open the post composer
            // (src/pwa.ts). GET only: files would need a POST target the
            // service worker answers, and the composer has no hand-off for them.
            'share_target' => [
                'action' => '/hq',
                'method' => 'GET',
                'params' => ['title' => 'share_title', 'text' => 'share_text', 'url' => 'share_url'],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        exit;
    }
}
