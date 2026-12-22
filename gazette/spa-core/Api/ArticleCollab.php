<?php
namespace Utsukta\SpaCore\Api;

/**
 * Co-authored articles: the editors an owner names, who contributed, and the
 * revision history. Docs: src/docs/dev/en/4-features/article-coauthoring.md.
 *
 * Editors and authors live in the article's own iconfig (cat 'article'), so
 * they ride along with the item and ItemCollection::buildEditDatarray()'s
 * pre-load keeps them across SPA saves. A classic (redbasic) edit goes through
 * core, which rewrites the iconfig without them: the editor list is reset.
 * Accepted and documented.
 *
 * History is one pconfig row per article (cat HISTORY_CAT, k = uuid), read
 * and written with direct SQL: in iconfig it would be loaded with every
 * article of every list (fetch_post_tags), and PConfig::Get() loads a whole
 * category at once, i.e. every article's history.
 */
class ArticleCollab
{
    const HISTORY_CAT  = 'spa_article_history';
    const HISTORY_MAX  = 30;          // revisions kept per article
    const HISTORY_SIZE = 4_000_000;   // bytes; the oldest go first past this
    const MERGE_SECS   = 600;         // one person's saves this close together are one revision
    const MAX_EDITORS  = 50;

    /** A JSON list of xchan hashes from the item's flattened or raw iconfig. */
    public static function hashList(?string $v): array
    {
        $l = $v ? json_decode($v, true) : null;
        return is_array($l) ? array_values(array_filter($l, 'is_string')) : [];
    }

    /** The owner's chosen editors: known xchans only, never the owner, capped. */
    public static function cleanEditors(array $in, string $ownerHash): array
    {
        $in = array_values(array_unique(array_filter($in, fn($h) => is_string($h) && $h !== '' && $h !== $ownerHash)));
        if (!$in)
            return [];
        $in = array_slice($in, 0, self::MAX_EDITORS);
        $r = q("SELECT xchan_hash FROM xchan WHERE xchan_hash IN (" . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $in)) . ")");
        $known = array_column($r ?: [], 'xchan_hash');
        return array_values(array_filter($in, fn($h) => in_array($h, $known, true)));
    }

    /** The owner's chosen editor groups: their own live privacy groups only, capped. */
    public static function cleanGroups(array $in, int $uid): array
    {
        $in = array_slice(array_values(array_unique(array_filter($in, fn($h) => is_string($h) && $h !== ''))), 0, self::MAX_EDITORS);
        if (!$in)
            return [];
        $r = q("SELECT hash FROM pgrp WHERE uid = %d AND deleted = 0 AND hash IN ("
            . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $in)) . ")", $uid);
        $known = array_column($r ?: [], 'hash');
        return array_values(array_filter($in, fn($h) => in_array($h, $known, true)));
    }

    /** Privacy-group hashes → [{hash, name}] in the given order (deleted groups dropped). */
    public static function groups(int $uid, array $hashes): array
    {
        if (!$hashes)
            return [];
        $r = q("SELECT hash, gname FROM pgrp WHERE uid = %d AND deleted = 0 AND hash IN ("
            . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $hashes)) . ")", $uid);
        $by = array_column($r ?: [], 'gname', 'hash');
        return array_values(array_filter(array_map(
            fn($h) => isset($by[$h]) ? ['hash' => $h, 'name' => Response::decodeEntities($by[$h])] : null, $hashes)));
    }

    /** Is $observer a current member of one of the owner's groups $hashes? */
    private static function inGroups(int $uid, array $hashes, string $observer): bool
    {
        if (!$hashes)
            return false;
        return (bool) q("SELECT pgrp_member.id FROM pgrp_member INNER JOIN pgrp ON pgrp.id = pgrp_member.gid
            WHERE pgrp.uid = %d AND pgrp.deleted = 0 AND pgrp_member.xchan = '%s' AND pgrp.hash IN ("
            . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $hashes)) . ") LIMIT 1",
            $uid, dbesc($observer));
    }

    /** xchan hashes → [{hash, name, url, photo}] in the given order. */
    public static function people(array $hashes): array
    {
        if (!$hashes)
            return [];
        $r = q("SELECT xchan_hash, xchan_name, xchan_url, xchan_photo_s, xchan_addr, xchan_network FROM xchan WHERE xchan_hash IN ("
            . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $hashes)) . ")");
        $by = [];
        foreach ($r ?: [] as $x)
            $by[$x['xchan_hash']] = [
                'hash'    => $x['xchan_hash'],
                'name'    => Response::decodeEntities($x['xchan_name']),
                'address' => $x['xchan_addr'],
                'url'     => $x['xchan_url'],
                'photo'   => $x['xchan_photo_s'],
                'network' => $x['xchan_network'],
            ];
        return array_values(array_filter(array_map(fn($h) => $by[$h] ?? null, $hashes)));
    }

    /**
     * May $observer save this article (an item row)? The owner always; its
     * contributing author while they hold write_articles; an editor while they're on the list (or in one of its editor groups, as
     * the group stands now) *and* may still see the article.
     */
    public static function canEdit(array $item, string $observer): bool
    {
        if (!$observer)
            return false;
        $uid = intval($item['uid']);
        if (local_channel() === $uid)
            return true;
        // A contributor's own article (Articles::contributorCreate), while
        // they may still write to the channel's pages.
        if ($observer === ($item['author_xchan'] ?? '') && perm_is_allowed($uid, $observer, ArticlePerms::PERM))
            return true;
        $editors = self::hashList(self::iconfig(intval($item['id']), 'editors'));
        if (!in_array($observer, $editors, true)
            && !self::inGroups($uid, self::hashList(self::iconfig(intval($item['id']), 'editor_groups')), $observer))
            return false;
        if (!perm_is_allowed($uid, $observer, 'view_pages'))
            return false;
        require_once 'include/security.php';
        $sql = item_permissions_sql($uid, $observer);
        return (bool) q("SELECT id FROM item WHERE id = %d $sql LIMIT 1", intval($item['id']));
    }

    public static function iconfig(int $iid, string $k): ?string
    {
        $r = q("SELECT v FROM iconfig WHERE iid = %d AND cat = 'article' AND k = '%s' LIMIT 1", $iid, dbesc($k));
        return $r ? $r[0]['v'] : null;
    }

    // ── History ──────────────────────────────────────────────────────────────

    /** Newest last: [{at, by, title, summary, body, mimetype}]. */
    public static function history(int $uid, string $uuid): array
    {
        $r = q("SELECT v FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s' LIMIT 1",
            $uid, self::HISTORY_CAT, dbesc($uuid));
        $h = $r ? json_decode($r[0]['v'], true) : null;
        return is_array($h) ? $h : [];
    }

    /**
     * Record the version a save just stored. The first save also records the
     * version it replaced, so the article as it was before history began can
     * be restored too. False when the save changed no text.
     */
    public static function record(array $orig, array $saved, string $by): bool
    {
        $uid  = intval($orig['uid']);
        $uuid = $orig['uuid'];
        $h    = self::history($uid, $uuid);
        $ver  = fn(array $i, string $who, string $at) => [
            'at'       => $at,
            'by'       => $who,
            'title'    => $i['title'] ?? '',
            'summary'  => $i['summary'] ?? '',
            'body'     => $i['body'] ?? '',
            'mimetype' => $i['mimetype'] ?? 'text/bbcode',
        ];
        // Bodies are kept as the composer sends them (a restore saves one
        // again through item_store_update, which escapes on the way in), so
        // the stored row is decoded first.
        if (!$h)
            $h[] = $ver(['body' => ContentTypes::decode($orig['body'], $orig['mimetype'] ?? '')] + $orig,
                $orig['author_xchan'], $orig['edited']);

        $now  = datetime_convert();
        $last = end($h);
        $same = fn(array $a) => $a['title'] === ($saved['title'] ?? '') && $a['body'] === ($saved['body'] ?? '')
            && $a['summary'] === ($saved['summary'] ?? '') && $a['mimetype'] === ($saved['mimetype'] ?? '');
        if ($same($last))
            return false;   // an ACL, slug or series change: no new text to keep
        // One person saving again within minutes (a co-editing session) amends
        // their revision rather than flooding the list — unless it's the seed.
        if (count($h) > 1 && $last['by'] === $by && strtotime($now) - strtotime($last['at']) < self::MERGE_SECS)
            array_pop($h);
        $h[] = $ver($saved, $by, $now);

        $h = array_slice($h, -self::HISTORY_MAX);
        while (count($h) > 1 && strlen($json = json_encode($h)) > self::HISTORY_SIZE)
            array_shift($h);
        self::writeHistory($uid, $uuid, json_encode($h));
        return true;
    }

    private static function writeHistory(int $uid, string $uuid, string $json): void
    {
        $exists = q("SELECT id FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s' LIMIT 1",
            $uid, self::HISTORY_CAT, dbesc($uuid));
        if ($exists)
            q("UPDATE pconfig SET v = '%s' WHERE id = %d", dbesc($json), intval($exists[0]['id']));
        else
            q("INSERT INTO pconfig (uid, cat, k, v) VALUES (%d, '%s', '%s', '%s')",
                $uid, self::HISTORY_CAT, dbesc($uuid), dbesc($json));
    }

    /** Drop an article's history (it was deleted). */
    public static function forget(int $uid, string $uuid): void
    {
        ArticleReview::forget($uid, $uuid);
        q("DELETE FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s'", $uid, self::HISTORY_CAT, dbesc($uuid));
    }

    /**
     * An in-app notice to local channel $uid from $from about an article.
     * $template is bbcode with %1$s for the sender's linked name.
     *
     * Written straight to `notify`, not through Enotify::submit(): its nearest
     * type, NOTIFY_WALL, is stored already seen (no badge) and worded "posted
     * to your wall". enotify_store_end still runs, so Web Push and the live
     * layer fire as for any notice. No email (core's mailer is inside submit()).
     * $once: skip it while the same notice is still unread.
     */
    public static function notice(int $uid, string $from, string $template, string $link, bool $once = false): void
    {
        $x  = q("SELECT xchan_name, xchan_url, xchan_photo_s FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($from));
        $ch = channelx_by_n($uid);
        if (!$x || !$ch)
            return;
        $msg = sprintf($template, '[zrl=' . $x[0]['xchan_url'] . ']' . $x[0]['xchan_name'] . '[/zrl]');
        if ($once && q("SELECT id FROM notify WHERE uid = %d AND otype = 'spa_article' AND seen = 0 AND link = '%s' AND msg = '%s' LIMIT 1",
            $uid, dbesc($link), dbesc($msg)))
            return;
        $d = [
            'hash' => $from, 'xname' => $x[0]['xchan_name'], 'url' => $x[0]['xchan_url'], 'photo' => $x[0]['xchan_photo_s'],
            'created' => datetime_convert(), 'msg' => $msg, 'aid' => intval($ch['channel_account_id']), 'uid' => $uid,
            'link' => $link, 'parent' => '', 'seen' => 0, 'ntype' => NOTIFY_WALL, 'verb' => 'Create', 'otype' => 'spa_article',
        ];
        q("INSERT INTO notify (hash, xname, url, photo, created, msg, aid, uid, link, parent, seen, ntype, verb, otype)
            VALUES ('%s', '%s', '%s', '%s', '%s', '%s', %d, %d, '%s', '%s', %d, %d, '%s', '%s')",
            dbesc($d['hash']), dbesc($d['xname']), dbesc($d['url']), dbesc($d['photo']), dbesc($d['created']), dbesc($msg),
            $d['aid'], $uid, dbesc($link), '', 0, NOTIFY_WALL, 'Create', 'spa_article');
        $r = q("SELECT id FROM notify WHERE uid = %d AND hash = '%s' AND link = '%s' ORDER BY id DESC LIMIT 1",
            $uid, dbesc($from), dbesc($link));
        if (!$r)
            return;
        $d['id'] = intval($r[0]['id']);
        call_hooks('enotify_store_end', $d);
    }

    /** Add a contributor (not the owner) to the authors list on a datarray. */
    public static function addAuthor(array &$datarray, string $by): void
    {
        // The owner and the article's own author are on the byline already.
        if ($by === $datarray['owner_xchan'] || $by === $datarray['author_xchan'])
            return;
        $cur = null;
        foreach ((array) ($datarray['iconfig'] ?? []) as $c)
            if (($c['cat'] ?? '') === 'article' && ($c['k'] ?? '') === 'authors')
                $cur = $c['v'];
        $authors = self::hashList($cur);
        if (in_array($by, $authors, true))
            return;
        $authors[] = $by;
        \Zotlabs\Lib\IConfig::Set($datarray, 'article', 'authors', json_encode($authors));
    }
}
