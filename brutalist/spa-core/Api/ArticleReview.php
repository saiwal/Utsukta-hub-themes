<?php
namespace Utsukta\SpaCore\Api;

/**
 * Reviewing contributors' articles (Articles::contributorCreate): who may
 * review, the review log of one article, and the notices it sends.
 *
 * Reviewers are the owner plus the members of one privacy group the owner
 * picks (pconfig spa/article_reviewers = its pgrp.hash), checked live like
 * editor groups. A held article is item_blocked ITEM_MODERATED while under
 * review and ITEM_BLOCKED once declined (it leaves the Moderate queue but
 * stays with its author, who can still read, rework, resubmit and delete it).
 * Only the owner approves or declines; the group comments and asks for changes.
 *
 * The log is one pconfig row of the owner per article (cat CAT, k = uuid),
 * direct SQL for the reason ArticleCollab keeps history there: iconfig would
 * load with every article of every list. Entries: {at, by, action, text, anchor?, quote?},
 * action one of submitted | comment | changes | resubmitted | approved |
 * declined | resolved. The state is the last entry that isn't a comment or
 * a resolve.
 *
 * Anchored comments: a thread on a span of the text is marked in the body
 * itself as [comment=<id>]words[/comment] — plain text, spelled the same in
 * every format, so it survives the editor's round trip untouched
 * (commentMarker.test.ts) and moves with the words as the author edits.
 * Its comments are log entries carrying `anchor`; the first one also keeps
 * the `quote`. Markers are stripped from the body when the article is
 * approved, so nothing of the review is ever published.
 * Docs: 4-features/article-coauthoring.md "Review".
 */
final class ArticleReview
{
    const CAT       = 'spa_article_review';
    const MAX_LOG   = 300;
    const MAX_TEXT  = 5000;
    const ACTIONS   = ['submitted', 'comment', 'changes', 'resubmitted', 'approved', 'declined', 'resolved'];
    const MARKER_RE = '/\\[comment=[a-z0-9]+\\]|\\[\\/comment\\]/';

    /** The owner's reviewers group hash, '' when none (or it was deleted). */
    public static function group(int $uid): string
    {
        $g = (string) get_pconfig($uid, 'spa', 'article_reviewers', '');
        return $g !== '' && q("SELECT id FROM pgrp WHERE uid = %d AND hash = '%s' AND deleted = 0 LIMIT 1", $uid, dbesc($g)) ? $g : '';
    }

    public static function isReviewer(int $uid, string $observer): bool
    {
        if (!$observer)
            return false;
        $ch = channelx_by_n($uid);
        if ($ch && $ch['channel_hash'] === $observer)
            return true;
        $g = self::group($uid);
        return $g !== '' && (bool) q("SELECT pgrp_member.id FROM pgrp_member INNER JOIN pgrp ON pgrp.id = pgrp_member.gid
            WHERE pgrp.uid = %d AND pgrp.hash = '%s' AND pgrp.deleted = 0 AND pgrp_member.xchan = '%s' LIMIT 1",
            $uid, dbesc($g), dbesc($observer));
    }

    /** Every reviewer's xchan hash: the owner first, then the group's members. */
    public static function reviewers(int $uid): array
    {
        $ch  = channelx_by_n($uid);
        $out = $ch ? [$ch['channel_hash']] : [];
        $g   = self::group($uid);
        if ($g !== '')
            foreach (q("SELECT pgrp_member.xchan FROM pgrp_member INNER JOIN pgrp ON pgrp.id = pgrp_member.gid
                WHERE pgrp.uid = %d AND pgrp.hash = '%s' AND pgrp.deleted = 0", $uid, dbesc($g)) ?: [] as $m)
                $out[] = $m['xchan'];
        return array_values(array_unique($out));
    }

    public static function log(int $uid, string $uuid): array
    {
        $r = q("SELECT v FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s' LIMIT 1", $uid, self::CAT, dbesc($uuid));
        $l = $r ? json_decode($r[0]['v'], true) : null;
        return is_array($l) ? $l : [];
    }

    public static function state(array $log): string
    {
        for ($i = count($log) - 1; $i >= 0; $i--)
            if (!in_array($log[$i]['action'] ?? '', ['comment', 'resolved'], true))
                return $log[$i]['action'];
        return 'submitted';
    }

    /** Append an entry ($extra: anchor, quote); returns the new log. */
    public static function add(int $uid, string $uuid, string $by, string $action, string $text = '', array $extra = []): array
    {
        $log   = self::log($uid, $uuid);
        $log[] = ['at' => datetime_convert(), 'by' => $by, 'action' => $action, 'text' => mb_substr($text, 0, self::MAX_TEXT)]
            + array_intersect_key($extra, ['anchor' => 1, 'quote' => 1]);
        $log   = array_slice($log, -self::MAX_LOG);
        $json  = json_encode($log);
        $have  = q("SELECT id FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s' LIMIT 1", $uid, self::CAT, dbesc($uuid));
        if ($have)
            q("UPDATE pconfig SET v = '%s' WHERE id = %d", dbesc($json), intval($have[0]['id']));
        else
            q("INSERT INTO pconfig (uid, cat, k, v) VALUES (%d, '%s', '%s', '%s')", $uid, self::CAT, dbesc($uuid), dbesc($json));
        return $log;
    }

    public static function forget(int $uid, string $uuid): void
    {
        self::dropThread($uid, $uuid);
        q("DELETE FROM pconfig WHERE uid = %d AND cat = '%s' AND k IN ('%s', '%s')", $uid, self::CAT, dbesc($uuid), dbesc('post:' . $uuid));
    }

    // ── Anchors ──────────────────────────────────────────────────────────────

    /**
     * Mark the $nth occurrence (0-based) of $quote in the article's body as a
     * new thread; returns its id, or '' when the words aren't found verbatim.
     *
     * The client counts occurrences in the rendered text, the server in the
     * stored source; they agree as long as the words appear as text, which is
     * why a match inside a [tag…] or <tag …> is skipped. Stored bodies are escaped
     * (escape_tags for bbcode, MarkdownSoap for markdown), so the escaped
     * spellings are tried too.
     * ponytail: text inside [img]…[/img] and the like still counts on the
     * server but not on the screen; the count can be off there, and the
     * marker then lands on the wrong copy of the words.
     */
    public static function anchor(array $item, string $quote, int $nth): string
    {
        $body = (string) $item['body'];
        $once = htmlspecialchars($quote, ENT_COMPAT, 'UTF-8', false);
        foreach (array_unique([$quote, $once, htmlspecialchars($once, ENT_COMPAT, 'UTF-8')]) as $needle) {
            $seen = 0;
            for ($pos = strpos($body, $needle); $pos !== false; $pos = strpos($body, $needle, $pos + strlen($needle))) {
                $before = substr($body, 0, $pos);
                // Inside a [tag=…] or an html <tag attr="…">: not text the reader sees.
                $inTag  = (int) strrpos($before, '[') > (int) strrpos($before, ']')
                    || (int) strrpos($before, '<') > (int) strrpos($before, '>');
                if ($inTag || $seen++ < $nth) {
                    continue;
                }
                $id = 'c' . substr(bin2hex(random_bytes(4)), 0, 7);
                $body = substr($body, 0, $pos) . "[comment=$id]" . $needle . '[/comment]' . substr($body, $pos + strlen($needle));
                // A held article: no revision, no co-author credit, nothing to deliver.
                q("UPDATE item SET body = '%s' WHERE id = %d", dbesc($body), intval($item['id']));
                return $id;
            }
        }
        return '';
    }

    public static function stripMarkers(string $body): string
    {
        return (string) preg_replace(self::MARKER_RE, '', $body);
    }

    /** Publish a held article: the owner said yes (only they may). */
    public static function approve(array $item, string $by, string $text = ''): void
    {
        // The review's anchors never reach the published text.
        $body = self::stripMarkers((string) $item['body']);
        q("UPDATE item SET item_blocked = 0, body = '%s' WHERE id = %d", dbesc($body), intval($item['id']));
        Handlers\Articles::publishApproved(intval($item['id']));
        self::add(intval($item['uid']), $item['uuid'], $by, 'approved', $text);
        self::notifyAuthor($item, $by, t('%1$s approved %2$s'), $text);
    }

    /** The author sends it back in, after changes were asked or a decline: under review again. */
    public static function resubmit(array $item, string $by, string $text = ''): void
    {
        q("UPDATE item SET item_blocked = %d WHERE id = %d", intval(ITEM_MODERATED), intval($item['id']));
        self::add(intval($item['uid']), $item['uuid'], $by, 'resubmitted', $text);
        self::notifyReviewers($item, $by, t('%1$s resubmitted %2$s for review'), $text);
    }

    /** Tell the owner its author changed a published article: one unread notice at a time. */
    public static function noticeLiveEdit(array $item, string $by): void
    {
        $ch = channelx_by_n(intval($item['uid']));
        if ($ch)
            self::noticeOwner($ch, $item, $by, t('%1$s edited the published article %2$s'), true);
    }

    /** Decline a held article: out of the queue, still the author's to rework or delete. */
    public static function decline(array $item, string $by, string $text = ''): void
    {
        q("UPDATE item SET item_blocked = %d WHERE id = %d", intval(ITEM_BLOCKED), intval($item['id']));
        self::add(intval($item['uid']), $item['uuid'], $by, 'declined', $text);
        self::notifyAuthor($item, $by, t('%1$s declined %2$s'), $text);
    }

    // ── The review thread ────────────────────────────────────────────────────
    // A private post of the channel, to the author and the reviewers group,
    // opened when the article is submitted. Every development is a comment on
    // it that @-mentions whom it concerns, so participants on any hub (zot or
    // ActivityPub) hear of it through their own hub's mention notification,
    // and anyone may answer in the thread from their stream — answers appear
    // in the review panel (threadReplies()). Its mid: pconfig CAT / post:<uuid>.
    // $template carries %1$s (the actor) and %2$s (the article's title, linked).

    public static function notifyAuthor(array $item, string $by, string $template, string $text = ''): void
    {
        self::say($item, $by, $template, $text, [$item['author_xchan']]);
    }

    public static function notifyReviewers(array $item, string $by, string $template, string $text = ''): void
    {
        self::say($item, $by, $template, $text, self::reviewers(intval($item['uid'])));
    }

    public static function threadMid(int $uid, string $uuid): string
    {
        $r = q("SELECT v FROM pconfig WHERE uid = %d AND cat = '%s' AND k = '%s' LIMIT 1", $uid, self::CAT, dbesc('post:' . $uuid));
        return $r ? (string) $r[0]['v'] : '';
    }

    /**
     * Post one development to the thread, opening it first if there is none
     * (the submission, or an article submitted before threads existed).
     */
    private static function say(array $item, string $by, string $template, string $text, array $to): void
    {
        $uid = intval($item['uid']);
        $ch  = channelx_by_n($uid);
        if (!$ch)
            return;
        // The channel posts the thread, and it can't notify itself through
        // its own post: the owner gets an in-app notice instead.
        $to = array_values(array_diff(array_unique($to), [$by]));
        if (in_array($ch['channel_hash'], $to, true))
            self::noticeOwner($ch, $item, $by, $template);
        $to = array_values(array_diff($to, [$ch['channel_hash']]));

        $link  = z_root() . '/articles/' . $ch['channel_address'] . '/' . $item['uuid'];
        $title = $item['title'] !== '' ? Response::decodeEntities($item['title']) : t('an article');
        $actor = q("SELECT xchan_name, xchan_url FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($by));
        $body  = sprintf($template,
            $actor ? '[zrl=' . $actor[0]['xchan_url'] . ']' . $actor[0]['xchan_name'] . '[/zrl]' : t('Someone'),
            '[zrl=' . $link . ']' . $title . '[/zrl]');
        if (trim($text) !== '')
            $body .= "\n\n[quote]" . trim($text) . '[/quote]';

        $terms = [];
        $tags  = [];
        if ($to)
            foreach (q("SELECT xchan_name, xchan_url FROM xchan WHERE xchan_hash IN ("
                . implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $to)) . ")") ?: [] as $x) {
                $tags[]  = '@[zrl=' . $x['xchan_url'] . ']' . $x['xchan_name'] . '[/zrl]';
                $terms[] = ['uid' => $uid, 'ttype' => TERM_MENTION, 'otype' => TERM_OBJ_POST, 'term' => $x['xchan_name'], 'url' => $x['xchan_url']];
            }
        if ($tags)
            $body .= "\n\n" . implode(' ', $tags);

        $parent = self::threadMid($uid, $item['uuid']);
        $row    = $parent !== '' ? q("SELECT * FROM item WHERE mid = '%s' AND uid = %d AND item_deleted = 0 LIMIT 1", dbesc($parent), $uid) : [];
        $uuid   = new_uuid();
        $arr    = [
            'uuid' => $uuid, 'mid' => z_root() . '/item/' . $uuid, 'body' => $body, 'mimetype' => 'text/bbcode', 'term' => $terms,
            // Marks the channel's own notes, which the panel already shows from the log.
            'iconfig' => [['cat' => 'spa', 'k' => 'review_note', 'v' => '1', 'sharing' => 0]],
        ];
        if ($row) {
            $arr += ['parent_mid' => $parent, 'thr_parent' => $parent]
                + array_intersect_key($row[0], array_flip(['allow_cid', 'allow_gid', 'deny_cid', 'deny_gid', 'item_private', 'public_policy']));
        } else {
            $g    = self::group($uid);
            $arr += [
                'title'     => sprintf(t('Review: %s'), $title),
                'allow_cid' => '<' . $item['author_xchan'] . '>', 'allow_gid' => $g !== '' ? '<' . $g . '>' : '',
                'deny_cid'  => '', 'deny_gid' => '', 'item_private' => 1, 'public_policy' => '',
            ];
        }
        $observer = q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch['channel_hash']));
        $r = post_activity_item($arr, false, true, $ch, $observer[0] ?? null);
        if (!$row && !empty($r['success']))
            q("INSERT INTO pconfig (uid, cat, k, v) VALUES (%d, '%s', '%s', '%s')",
                $uid, self::CAT, dbesc('post:' . $item['uuid']), dbesc($arr['mid']));
    }

    private static function noticeOwner(array $ch, array $item, string $by, string $template, bool $once = false): void
    {
        $link  = z_root() . '/articles/' . $ch['channel_address'] . '/' . $item['uuid'];
        $title = $item['title'] !== '' ? Response::decodeEntities($item['title']) : t('an article');
        ArticleCollab::notice(intval($ch['channel_id']), $by,
            str_replace('%2$s', '[zrl=' . $link . ']' . str_replace('%', '%%', $title) . '[/zrl]', $template), $link, $once);
    }

    /**
     * Answers written in the thread from a stream (not the channel's own
     * notes), as log comments: {at, by, action: comment, text, thread: true}.
     */
    public static function threadReplies(int $uid, string $uuid): array
    {
        $mid = self::threadMid($uid, $uuid);
        if ($mid === '')
            return [];
        $out = [];
        foreach (q("SELECT item.created, item.author_xchan, item.body, item.mimetype, item.verb FROM item
            LEFT JOIN iconfig ON iconfig.iid = item.id AND iconfig.cat = 'spa' AND iconfig.k = 'review_note'
            WHERE item.uid = %d AND item.parent_mid = '%s' AND item.mid != item.parent_mid
              AND item.item_deleted = 0 AND iconfig.id IS NULL ORDER BY item.created",
            $uid, dbesc($mid)) ?: [] as $c) {
            if (!activity_match($c['verb'], ['Create', ACTIVITY_POST]))
                continue;
            $out[] = ['at' => $c['created'], 'by' => $c['author_xchan'], 'action' => 'comment',
                'text' => trim(html2plain(prepare_text($c['body'], $c['mimetype']))), 'thread' => true];
        }
        return $out;
    }

    /** Close the thread with the article: delete it, federated. */
    public static function dropThread(int $uid, string $uuid): void
    {
        $mid = self::threadMid($uid, $uuid);
        $r   = $mid !== '' ? q("SELECT id FROM item WHERE mid = '%s' AND uid = %d LIMIT 1", dbesc($mid), $uid) : [];
        if ($r && drop_item(intval($r[0]['id']), DROPITEM_NORMAL, false, $uid))
            \Zotlabs\Daemon\Master::Summon(['Notifier', 'drop', intval($r[0]['id'])]);
    }
}
