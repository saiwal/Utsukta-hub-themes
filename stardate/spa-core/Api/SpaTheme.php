<?php
// Api/SpaTheme.php
namespace Utsukta\SpaCore\Api;

use Zotlabs\Extend\Route;
use Zotlabs\Lib\Config;

// Exactly one enabled spa-core theme owns the /spa route and the shared hooks.
// Core's Router include_once()s *every* route matching 'spa', and each theme's
// mod/spa.php declares the same Zotlabs\Module\Spa class, so two registered
// routes is a fatal on every /spa request; two hook sets would double every
// push/chatfed/forum notification. The owner is whoever holds the route; on
// its disable, ownership passes to the next enabled theme that ships mod/spa.php.
// Hook functions follow the build's slug rewrite: <theme>_<fn> in hooks/<file>.php.
final class SpaTheme
{
    // [hook, hooks/<file>.php, <theme>_<fn>]
    private const HOOKS = [
        ['enotify_store_end', 'webpush', 'webpush_send'],
        ['enotify_store_end', 'notifyrace', 'notify_race_cleanup'],
        ['spa_webpush', 'webpush', 'webpush_send'],
        ['chat_post', 'chatfed', 'chatfed_chat_post'],
        ['daemon_addon', 'chatfed', 'chatfed_daemon'],
        ['post_remote', 'quotes', 'quote_post_remote'],
        ['post_remote_update', 'quotes', 'quote_post_remote'],
        ['item_stored', 'forumnotify', 'forum_item_stored'],
        ['encode_person', 'chatids', 'chatids_encode_person'],
        ['cron', 'cartsubs', 'cartsubs_cron'],
        ['collect_public_recipients', 'grouponly', 'grouponly_collect'],
        ['permissions_list', 'articleperms', 'articleperms_permissions_list'],
        // The live layer: each returns at once unless Admin → Live is on and the sidecar runs.
        ['chat_post', 'live', 'live_chat_post'],
        ['item_stored', 'live', 'live_item_stored'],
        ['enotify_store_end', 'live', 'live_notify'],
    ];

    public static function owner(): ?string
    {
        foreach (Route::get() as $r) {
            if (is_array($r) && ($r[1] ?? '') === 'spa'
                && preg_match('#^view/theme/([^/]+)/mod/spa\.php$#', $r[0], $m))
                return $m[1];
        }
        return null;
    }

    public static function enable(string $me): void
    {
        $o = self::owner();
        // Owner removed from disk without being disabled: its route is dead.
        if ($o !== null && !is_file("view/theme/$o/mod/spa.php")) {
            self::set($o, false);
            $o = null;
        }
        // Re-enabling the owner re-registers too, picking up hooks added since.
        if ($o === null || $o === $me) self::set($me, true);
    }

    public static function disable(string $me): void
    {
        if (self::owner() !== $me) return;
        self::set($me, false);
        // Admin/Themes saves allowed_themes *after* this runs, so it still lists $me.
        foreach (explode(',', (string) Config::Get('system', 'allowed_themes', '')) as $t) {
            $t = trim($t);
            if ($t !== '' && $t !== $me && is_file("view/theme/$t/mod/spa.php")) {
                self::set($t, true);
                return;
            }
        }
    }

    /**
     * Router::dispatch, every /spa request: registers the table again when an
     * update changed it, so nobody has to re-enable the theme. The new hooks
     * fire from the next request on (core loaded them before this ran).
     */
    public static function sync(): void
    {
        $o = self::owner();
        // Only the owner's own copy may judge: another theme's older table would fight it.
        if ($o === null || !str_contains(__DIR__, "/$o/")) return;
        if (Config::Get('spa', 'hooks_sig') !== self::sig($o)) self::set($o, true);
    }

    private static function sig(string $t): string
    {
        return md5($t . json_encode(self::HOOKS));
    }

    private static function set(string $t, bool $on): void
    {
        $on ? Route::register("view/theme/$t/mod/spa.php", 'spa')
            : Route::unregister("view/theme/$t/mod/spa.php", 'spa');
        $keep = [];
        foreach (self::HOOKS as [$hook, $file, $fn]) {
            $row = [$hook, "view/theme/$t/hooks/$file.php", "{$t}_$fn"];
            if ($on) {
                register_hook(...$row);
                $keep[] = $row;
            }
        }
        // Everything else under the theme's hooks/: all of it on disable, rows
        // since dropped from the table on enable.
        foreach (q("SELECT * FROM hook WHERE file LIKE '%s'", dbesc("view/theme/$t/hooks/%")) ?: [] as $h) {
            if (!in_array([$h['hook'], $h['file'], $h['fn']], $keep, true))
                q("DELETE FROM hook WHERE id = %d", intval($h['id']));
        }
        // Seeds write_articles from write_pages and write_cards' limit row; insert-only, so safe on every enable.
        if (!$on) return;
        ArticlePerms::migrate();
        Config::Set('spa', 'hooks_sig', self::sig($t));   // last: a failed run is retried
    }
}
