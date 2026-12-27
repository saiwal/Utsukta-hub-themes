<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Response;

/**
 * Topics: everything a channel wrote under one name, hashtag or category alike.
 * Part of Graph, so its switch turns this on (404 otherwise).
 *
 *   GET  /spa/topics/:nick                     → { topics: [{name, count, updated}] }, most used first
 *   GET  /spa/topics/:nick?name=               → { name, count, updated, counts{type}, items{type: []}, related[], intro }
 *   GET  /spa/topics/:nick?name=&type=&pages=  → the same, with one type's first `pages` × 24 items and `has_more`
 *   POST /spa/topics/:nick {name, intro}       → owner: the webpage shown on top (its iid, 0 = none)
 *
 * Unlike the graph, which holds only the newest posts, this reads the term
 * table. Visitors get what each type's permission and the item ACLs allow.
 */
class Topics
{
    /** Type => the permission a visitor needs; null = the owner's alone. */
    protected const PERMS = ['article' => 'view_pages', 'webpage' => 'view_pages', 'card' => 'view_pages',
        'event' => 'view_stream', 'post' => 'view_stream', 'note' => null];
    protected const NEEDS_GRAPH = true;
    protected const FEW  = 6;
    protected const PAGE = 24;

    protected array $channel;
    protected int $uid;

    public function get(): void
    {
        $this->open();
        $types = $this->types();
        $name  = self::clean($_GET['name'] ?? '');
        if ($name === '') {
            Response::send(['topics' => $this->terms($types)]);
        }

        $counts  = [];
        $updated = '';
        foreach ($types as $t) {
            $r = dbq('SELECT COUNT(*) AS n, MAX(item.created) AS last ' . $this->from($t, $name))[0] ?? null;
            if (!$r || !intval($r['n'])) continue;
            $counts[$t] = intval($r['n']);
            $updated    = max($updated, $r['last']);
        }

        $type  = (string) ($_GET['type'] ?? '');
        $type  = isset($counts[$type]) ? $type : '';
        // ponytail: "load more" re-reads the earlier rows; real paging if a topic ever holds thousands.
        $limit = $type ? self::PAGE * min(50, max(1, intval($_GET['pages'] ?? 1))) : self::FEW;
        $items = [];
        foreach ($type ? [$type] : array_keys($counts) as $t) {
            $items[$t] = $this->items($t, $name, $limit);
        }

        // As written on the newest item: "Garden projects", not "garden projects".
        $as = $counts ? $this->terms($types, $name) : [];
        Response::send([
            'name'     => $as[0]['name'] ?? $name,
            'count'    => array_sum($counts),
            'updated'  => $updated,
            'counts'   => (object) $counts,
            'items'    => (object) $items,
            'has_more' => $type !== '' && $limit < $counts[$type],
            'related'  => $counts ? array_slice($this->terms($types, $name, true), 0, 12) : [],
            'intro'    => $this->intro($name),
        ]);
    }

    public function post(): void
    {
        Auth::requireLocalJson();
        $this->open();
        if (local_channel() !== $this->uid) {
            Response::error(403, 'Permission denied');
        }
        $name = self::clean(Auth::$parsedBody['name'] ?? '');
        $iid  = intval(Auth::$parsedBody['intro'] ?? 0);
        if ($name === '') {
            Response::error(400, 'Topic name required');
        }
        $all = $this->intros();
        unset($all[$name]);
        if ($iid) {
            $r = q('SELECT uuid FROM item WHERE id = %d AND uid = %d AND item_type = %d AND item_thread_top = 1 AND item_deleted = 0 LIMIT 1',
                $iid, $this->uid, intval(ITEM_TYPE_WEBPAGE));
            if (!$r) {
                Response::error(404, 'Page not found');
            }
            $all[$name] = $r[0]['uuid'];
        }
        set_pconfig($this->uid, 'spa', 'topic_intros', json_encode((object) $all));
        Response::send(['intro' => $this->intro($name)]);
    }

    /** Newest public items of a topic, for Feed.php (which has checked nothing yet). */
    public static function feedRows(array $channel, string $name, int $limit): array
    {
        $me = new self;
        $me->use($channel);
        $rows = [];
        foreach (array_diff($me->types(), ['note']) as $t) {
            array_push($rows, ...(dbq('SELECT item.uuid, item.mid, item.title, item.body, item.mimetype, item.created, item.plink,
                    item.author_xchan' . ($t === 'webpage' ? ', slug.v AS pagelink ' : ' ')
                . $me->from($t, self::clean($name)) . " AND item.item_private = 0 ORDER BY item.created DESC LIMIT $limit") ?: []));
        }
        usort($rows, fn($a, $b) => strcmp($b['created'], $a['created']));
        return array_slice($rows, 0, $limit);
    }

    /** '/topic/<nick>/<name>'; a slash stays one, since servers refuse %2F in a path. */
    public static function path(string $nick, string $name): string
    {
        return "/topic/$nick/" . implode('/', array_map('rawurlencode', explode('/', $name)));
    }

    // ── Internals ────────────────────────────────────────────────────────────

    protected static function clean($name): string
    {
        return is_string($name) ? mb_strtolower(trim($name)) : '';
    }

    protected function open(): void
    {
        $channel = channelx_by_nick((string) (\App::$argv[2] ?? ''));
        if (!$channel || $channel['channel_removed']) {
            Response::error(404, 'Channel not found');
        }
        $this->use($channel);
    }

    protected function use(array $channel): void
    {
        require_once 'include/items.php';
        require_once 'include/security.php';
        require_once 'include/permissions.php';
        $this->channel = $channel;
        $this->uid     = intval($channel['channel_id']);
        if (static::NEEDS_GRAPH && !Links::enabledFor($this->uid)) {
            Response::error(404, 'Graph is not enabled for this channel');
        }
    }

    /** The types this observer may see. */
    protected function types(): array
    {
        if (local_channel() === $this->uid) {
            return array_keys(self::PERMS);
        }
        if (observer_prohibited()) {
            Response::error(403, 'Permission denied');
        }
        $perms = get_all_perms($this->uid, get_observer_hash());
        return array_keys(array_filter(self::PERMS, fn($p) => $p && !empty($perms[$p])));
    }

    /** "FROM item … WHERE …" for one type's own published items, under $name unless ''. */
    protected function from(string $type, string $name): string
    {
        $uid  = $this->uid;
        $kind = ['article' => ITEM_TYPE_ARTICLE, 'webpage' => ITEM_TYPE_WEBPAGE, 'card' => ITEM_TYPE_CARD,
            'note' => ITEM_TYPE_CUSTOM][$type] ?? ITEM_TYPE_POST;
        $join = $where = '';
        if ($type === 'webpage') {
            $join = "INNER JOIN iconfig slug ON slug.iid = item.id AND slug.cat = 'system' AND slug.k = 'WEBPAGE'";
        } elseif ($type === 'event') {
            $join = "INNER JOIN event ON event.event_hash = item.resource_id AND event.uid = item.uid AND item.resource_type = 'event'";
        } elseif ($type === 'post') {
            $where = " AND item.resource_type != 'event'";
        }
        if ($kind === ITEM_TYPE_POST) {
            // The item table also holds everything delivered here, and DMs.
            $where .= " AND item.item_wall = 1 AND item.item_private != 2 AND item.author_xchan = '"
                . dbesc($this->channel['channel_hash']) . "'";
        }
        if ($name !== '') {
            $where .= ' AND item.id IN (SELECT t.oid FROM term t WHERE ' . $this->termSql() . " AND LOWER(t.term) = '" . dbesc($name) . "')";
        }
        // Not `Add`: see Find::items().
        return "FROM item $join WHERE item.uid = $uid AND item.item_thread_top = 1 AND item.verb != 'Add' $where "
            . item_normal($uid, 'item', $kind)
            . (local_channel() === $uid ? '' : item_permissions_sql($uid, get_observer_hash()));
    }

    protected function termSql(): string
    {
        return "t.uid = {$this->uid} AND t.otype = " . intval(TERM_OBJ_POST)
            . ' AND t.ttype IN (' . intval(TERM_HASHTAG) . ',' . intval(TERM_COMMUNITYTAG) . ',' . intval(TERM_CATEGORY) . ')';
    }

    /**
     * Names in use with their item counts, most used first. With $name: just
     * that one, or ($others) the names found on the same items.
     */
    protected function terms(array $types, string $name = '', bool $others = false): array
    {
        $eq  = "LOWER(t.term) " . ($others ? '!=' : '=') . " '" . dbesc($name) . "'";
        $out = [];
        foreach ($types as $type) {
            foreach (dbq('SELECT LOWER(t.term) AS k, t.term AS name, item.id, item.created FROM term t
                    INNER JOIN item ON item.id = t.oid WHERE ' . $this->termSql() . ($name === '' ? '' : " AND $eq")
                    . ' AND item.id IN (SELECT item.id ' . $this->from($type, $name) . ')') ?: [] as $r) {
                $k = trim($r['k']);
                if ($k === '') continue;
                // A hashtag and a category of the same name on one item count once.
                $out[$k]['ids'][$r['id']] = true;
                if ($r['created'] >= ($out[$k]['updated'] ?? '')) {
                    $out[$k]['updated'] = $r['created'];
                    $out[$k]['name']    = trim($r['name']);
                }
            }
        }
        $out = array_map(fn($t) => ['name' => $t['name'], 'count' => count($t['ids']), 'updated' => $t['updated']], array_values($out));
        usort($out, fn($a, $b) => $b['count'] <=> $a['count'] ?: strcasecmp($a['name'], $b['name']));
        return $out;
    }

    /** $sort: new | old | title | upcoming (events not over yet, soonest first). */
    protected function items(string $type, string $name, int $limit, string $sort = ''): array
    {
        $nick  = $this->channel['channel_address'];
        $cols  = 'item.id, item.uuid, item.title, item.summary, item.body, item.created, item.item_private';
        $order = 'item.created DESC';
        if ($type === 'webpage') $cols .= ', slug.v AS slug';
        if ($type === 'event') {
            $cols .= ', event.dtstart, event.dtend, event.adjust, event.nofinish, event.location';
            // Coming up first, soonest on top; then past ones, latest on top.
            $now   = "'" . datetime_convert() . "'";
            $order = "CASE WHEN event.dtstart >= $now THEN 0 ELSE 1 END, CASE WHEN event.dtstart >= $now THEN event.dtstart END ASC, event.dtstart DESC";
        }
        $only = '';
        if ($sort === 'upcoming' && $type === 'event') {
            // An all-day date has no zone and counts until its day is over.
            $now   = "'" . datetime_convert() . "'";
            $today = "'" . datetime_convert('UTC', 'UTC', 'now', 'Y-m-d 00:00:00') . "'";
            $only  = " AND ((event.adjust = 1 AND (event.dtstart >= $now OR (event.nofinish = 0 AND event.dtend >= $now)))
                OR (event.adjust = 0 AND (event.dtstart >= $today OR (event.nofinish = 0 AND event.dtend > $today))))";
            $order = 'event.dtstart ASC';
        } elseif ($sort !== '') {
            $order = ['old' => 'item.created ASC', 'title' => "CASE WHEN item.title = '' THEN 1 ELSE 0 END, LOWER(item.title) ASC"][$sort]
                ?? 'item.created DESC';
        }
        $rows = dbq("SELECT $cols " . $this->from($type, $name) . "$only ORDER BY $order, item.id DESC LIMIT $limit") ?: [];
        return array_map(function ($r) use ($type, $nick) {
            $body = (string) $r['body'];
            // Never tease what the reader has to open on purpose, or cipher text.
            $shut = (bool) preg_match('/\[(nsfw|crypt)\b|#\^?(\[[^\]]*\])?nsfw\b/i', $body);
            $utc  = fn($d) => $d && $d > NULL_DATE ? datetime_convert('UTC', 'UTC', $d, 'c') : null;
            $title = $shut && trim($r['title']) === '' ? '' : Links::title($r);
            $text  = $shut ? '' : (trim((string) $r['summary']) !== ''
                ? html_entity_decode($r['summary'], ENT_QUOTES, 'UTF-8') : Find::teaser($body, 240));
            // A body that opens with its own title as a heading would say it twice.
            if (trim((string) $r['title']) !== '' && mb_stripos($text, $title . ' ') === 0) {
                $text = ltrim(mb_substr($text, mb_strlen($title)));
            }
            return [
                'type'    => $type,
                'id'      => $r['uuid'],
                'title'   => $title,
                'titled'  => trim((string) $r['title']) !== '',
                'summary' => $text,
                'image'   => $shut ? null : self::firstImage($body),
                'url'     => Find::itemUrl($type, $r, $nick),
                'created' => $r['created'],
                'private' => (bool) intval($r['item_private']),
            ] + ($type === 'event' ? ['event' => [
                'start'    => $utc($r['dtstart']),
                'end'      => intval($r['nofinish']) ? null : $utc($r['dtend']),
                'all_day'  => !intval($r['adjust']),
                'location' => Find::excerpt((string) $r['location'], ''),
            ]] : []);
        }, $rows);
    }

    /** First picture in a bbcode, markdown or HTML body. */
    public static function firstImage(string $body): ?string
    {
        if (!preg_match('/\[[zi]mg\b([^\]]*)\]([^\[]*)|!\[[^\]]*\]\(([^)\s]+)|<img\b[^>]*\ssrc=["\']([^"\']+)/i', $body, $m)) return null;
        $src = $m[4] ?? '' ?: ($m[3] ?? '' ?: (preg_match('/^=(https?:\S+)/i', $m[1], $u) ? $u[1] : trim($m[2])));
        $src = html_entity_decode($src, ENT_QUOTES, 'UTF-8');
        return preg_match('#^(https?://|/)#i', $src) ? str_replace('#grid', '', $src) : null;
    }

    /** topic (lower case) => uuid of the webpage shown on top. */
    protected function intros(): array
    {
        $v = json_decode((string) get_pconfig($this->uid, 'spa', 'topic_intros', ''), true);
        return is_array($v) ? $v : [];
    }

    protected function intro(string $name): ?array
    {
        $uuid = $this->intros()[$name] ?? '';
        if (!is_string($uuid) || $uuid === '' || !in_array('webpage', $this->types(), true)) return null;
        $r = dbq('SELECT item.id, item.uuid, item.title, item.body, item.mimetype, slug.v AS slug '
            . $this->from('webpage', '') . " AND item.uuid = '" . dbesc($uuid) . "' LIMIT 1");
        // A php/pdl page has no body to show here.
        if (!$r || str_starts_with((string) $r[0]['mimetype'], 'application/')) return null;
        $r = $r[0];
        return ['iid' => intval($r['id']), 'title' => Links::title($r), 'body' => $r['body'],
            'mimetype' => $r['mimetype'] ?: 'text/bbcode', 'url' => Find::itemUrl('webpage', $r, $this->channel['channel_address'])];
    }
}
