<?php
// Api/GroupOnly.php
namespace Utsukta\SpaCore\Api;

/**
 * "Deliver only to mentioned groups": a public post that @-mentions a group
 * (Lemmy community, forum) stays public — Lemmy rejects community posts not
 * addressed to as:Public — but is pushed only to those groups, not to every
 * follower. Marked by postopts `spa_grouponly` (a plain column: core's edit
 * path carries it over, unlike iconfig). Core's collect_recipients() asks the
 * collect_public_recipients hook before falling back to all connections; for
 * a comment it passes the thread top, so the whole thread stays group-only.
 * pubcrawl still adds the post's `to` mentions on top. Docs:
 * src/docs/dev/en/4-features/group-only-delivery.md
 */
final class GroupOnly
{
    public const OPT = 'spa_grouponly';

    /** xchan rows of the groups an item mentions, in the shape the hook wants. */
    public static function groups(int $itemId): array
    {
        return q("SELECT DISTINCT xchan_hash AS abook_xchan, xchan_network FROM term
            JOIN xchan ON xchan_url = term.url
            WHERE term.oid = %d AND term.otype = %d AND term.ttype = %d
              AND xchan_pubforum = 1 AND xchan_deleted = 0",
            intval($itemId), intval(TERM_OBJ_POST), intval(TERM_MENTION)
        ) ?: [];
    }

    public static function marked(array $item): bool
    {
        return in_array(self::OPT, array_map('trim', explode(',', (string) ($item['postopts'] ?? ''))), true);
    }

    public static function collect(array &$hookinfo): void
    {
        $item = $hookinfo['item'];
        if (!self::marked($item) || intval($item['item_private'])) {
            return;
        }
        $r = self::groups(intval($item['id']));
        // An edit dropped the mention: recipients must stay non-empty, or core
        // falls back to everyone. The sys channel is added for public posts
        // anyway, so it is a no-op recipient.
        if (!$r) {
            $r = [['abook_xchan' => get_sys_channel()['xchan_hash'], 'xchan_network' => 'zot6']];
        }
        $hookinfo['recipients'] = $r;
    }
}
