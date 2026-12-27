<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Zotlabs\Render\Theme;

class Sw
{
    public function get(): void
    {
        $path = self::script(Theme::current()[0]);

        if (!file_exists($path)) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: application/javascript; charset=utf-8');
        // Grants the SW scope over the full origin despite being at /spa/sw
        header('Service-Worker-Allowed: /');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        readfile($path);
        exit;
    }

    /**
     * A worker precaches its own theme's chunks, but one theme answers /spa
     * for every spa-core theme on the hub (SpaTheme) — so hand out the worker
     * of the theme this session's pages use. With the owner's, any other theme
     * had nothing to boot from offline.
     *
     * No worker there: the one beside this code, <theme>/spa-core/Api/Handlers
     * → <theme>/assets. Relative to this file, because view/theme/<slug> needs
     * a symlink a hub may lack, and a 404 here means no worker at all.
     */
    public static function script(string $theme): string
    {
        $own = 'view/theme/' . $theme . '/assets/sw.js';
        return file_exists($own) ? $own : dirname(__DIR__, 3) . '/assets/sw.js';
    }
}
