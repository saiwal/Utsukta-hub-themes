<?php
namespace Utsukta\SpaCore\Api;

/** Addresses of webpages, articles and cards: iconfig cat 'system', one key per item type. */
class Slugs
{
    /** Words the articles/cards routes use themselves (/articles/<nick>/series). */
    private const RESERVED = ['series', 'history', 'review', 'deck', 'kanban'];

    /** $slug, or "$slug-2", "-3"… while one of the channel's items already has it. */
    public static function free(int $uid, int $itemType, string $slug): string
    {
        $taken = fn(string $s) => ($itemType !== ITEM_TYPE_WEBPAGE && in_array($s, self::RESERVED, true))
            || q("SELECT item.id FROM iconfig INNER JOIN item ON item.id = iconfig.iid
                    WHERE iconfig.cat = 'system' AND iconfig.k = '%s' AND iconfig.v = '%s'
                      AND item.uid = %d AND item.item_deleted = 0 LIMIT 1",
                dbesc(item_type_to_namespace($itemType)), dbesc($s), $uid);
        for ($try = $slug, $n = 2; $taken($try); $n++) {
            $try = "$slug-$n";
        }
        return $try;
    }
}
