<?php
namespace Utsukta\SpaCore\Api;

/**
 * The write_articles permission: who besides the owner may submit articles
 * (Articles::contributorCreate). Core lumps articles in with webpages under
 * write_pages; this splits them, so a magazine can take writers without
 * handing them its webpages, layouts and menus.
 *
 * Added to core's list through the permissions_list hook (SpaTheme::HOOKS),
 * so it is stored, limited and edited like any core permission: abconfig
 * my_perms per connection, pconfig perm_limits per channel, and both
 * connection editors list it. Classic /article_edit still checks write_pages:
 * documented, not fixable from the theme.
 *
 * migrate() runs on theme enable and seeds write_articles from write_pages,
 * so nobody who could write articles before loses it. Insert-only: it never
 * overwrites a value set since. Docs: 4-features/article-coauthoring.md.
 *
 * write_cards (Cards::contributorPost) rides the same hook: who besides the
 * owner may add cards and edit/move their own. It starts with nobody: only
 * its channel limit row is seeded, no grants. Docs: 4-features/cards-kanban.md.
 */
final class ArticlePerms
{
    const PERM  = 'write_articles';
    const CARDS = 'write_cards';

    /** permissions_list hook. */
    public static function permissionsList(array &$x): void
    {
        $x['permissions'][self::PERM]  = t('Can submit articles to my channel');
        $x['permissions'][self::CARDS] = t('Can add cards to my channel');
    }

    public static function migrate(): void
    {
        self::seedLimit(self::CARDS, '');
        $p = self::PERM;
        // Per-connection grants and each channel's defaults for new connections.
        q("INSERT INTO abconfig (chan, xchan, cat, k, v)
            SELECT a.chan, a.xchan, a.cat, '$p', a.v FROM abconfig a
            WHERE a.cat IN ('my_perms', 'autoperms') AND a.k = 'write_pages'
            AND NOT EXISTS (SELECT 1 FROM abconfig b
                WHERE b.chan = a.chan AND b.xchan = a.xchan AND b.cat = a.cat AND b.k = '$p')");
        self::seedLimit($p, 'write_pages');
    }

    /**
     * The channel-wide limit. A missing row reads as 0 = nobody, so every
     * channel gets one: its $from limit, else core's default for a write
     * permission (Std_Limits: specific connections).
     */
    private static function seedLimit(string $p, string $from): void
    {
        q("INSERT INTO pconfig (uid, cat, k, v, updated)
            SELECT c.channel_id, 'perm_limits', '$p', COALESCE(w.v, '%d'), '%s' FROM channel c
            LEFT JOIN pconfig w ON w.uid = c.channel_id AND w.cat = 'perm_limits' AND w.k = '$from'
            WHERE NOT EXISTS (SELECT 1 FROM pconfig e
                WHERE e.uid = c.channel_id AND e.cat = 'perm_limits' AND e.k = '$p')",
            PERMS_SPECIFIC, dbesc(datetime_convert()));
    }
}
