<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Concerns\StreamOrdering;
use Utsukta\SpaCore\Api\EmbedAudience;
use Utsukta\SpaCore\Api\Response;
use Zotlabs\Lib\Cache;

/**
 * Backlinks and the content graph of one channel's own writing.
 *
 *   GET /spa/links/graph?nick=          → { nodes, edges }   (404 when the owner has Graph off)
 *   GET /spa/links/backlinks?path=      → { node, from[] }  (path = an SPA url; empty when off)
 *   GET /spa/links/resolve?nick=&title= → { url|null }      ([[Title]] outside wikis)
 *   GET /spa/links/usage?hash=          → { total, files[], items[] }  (where your own file is used;
 *   POST /spa/links/usage {hashes[]}      same, for a selection — folders count what's in them)
 *
 *   POST /spa/links/audience {body, audience} → { embeds[], photos }  (EmbedAudience: who would newly see it)
 *
 * Nodes are the owner's articles, cards, webpages, notes and wiki pages, their most
 * recent top-level posts, and any older post that links or is linked. Edges come from [[wikilinks]]
 * and internal permalinks (/display, /item, /articles, /cards, /page, /wiki) in the
 * body. An unresolved [[Title]] becomes a `missing` node, as in Obsidian.
 * Hashtags and categories are hub nodes (`tag`/`category`), joined by
 * `kind: 'tag'` edges from each item that carries them.
 *
 * The whole graph is built in one pass and cached per channel; every endpoint
 * slices it, so the widget, the map and [[link]] resolution can't disagree.
 * Visitors get it filtered behind item_permissions_sql + per-app perms — an
 * edge survives only when both ends are visible to them.
 */
class Links
{
    private const CACHE_AGE = '15 MINUTE';

    // ponytail: posts are shown whether linked or not, but only this many of the
    // most recent (older ones still appear when they link or are linked) —
    // past a few thousand dots the canvas layout crawls. Raise with a faster
    // renderer (WebGL) or server-side layout.
    private const RECENT_POSTS = 500;

    /** Node types that exist only because some item points at them. */
    private const SOURCED = ['missing', 'tag', 'category'];

    /** Router drops this on the channel's SPA writes (keepsGraph() lists the exceptions), so own edits show at once. */
    public static function cacheKey(int $uid): string
    {
        // Bumped whenever the node set changes shape (v2: `draft` flag; v3:
        // collection `Add` activities excluded; v4: unlinked recent posts; v5:
        // wn:/at:/ct: target keys; v7: webpages; v8: no drafts; v9: owner-only
        // draft nodes; v10: tag/category nodes; v11: which open /topic), so stale graphs drop at once.
        return 'spa:links:v11:' . $uid;
    }

    /**
     * Writes that can't change what the channel's content links to, by url
     * segments after /spa: the frequent ones, sent without anyone editing
     * anything. A denylist, so a new write endpoint drops the graph by default.
     */
    public static function keepsGraph(array $argv): bool
    {
        return in_array($argv[1] ?? '', ['live', 'notifications', 'chat', 'chatfed', 'jellyfin-nowplaying', 'push-subscription'], true)
            || (($argv[1] ?? '') === 'item'
                && in_array($argv[3] ?? '', ['seen', 'like', 'dislike', 'star', 'vote', 'follow', 'unfollow'], true));
    }

    /**
     * The channel's frontend-feature overrides (pconfig spa/disabled_frontend_modules,
     * written by the SPA's Settings → Integrations): ids whose state differs
     * from the module's default. Graph defaults to off, so listed = on.
     */
    public static function frontendOverrides(int $uid): array
    {
        $raw = get_pconfig($uid, 'spa', 'disabled_frontend_modules', '');
        $ids = is_array($raw) ? $raw : json_decode((string) $raw, true);
        return is_array($ids) ? array_values(array_filter($ids, 'is_string')) : [];
    }

    /** Has the channel owner switched the Graph feature on? */
    public static function enabledFor(int $uid): bool
    {
        return in_array('graph', self::frontendOverrides($uid), true);
    }

    /** The wiki addon's classes load only when one of its hooks runs; pull them in. */
    public static function wikiLoaded(): bool
    {
        if (!class_exists('\\NativeWiki', false) && is_file('addon/wiki/Lib/NativeWiki.php')) {
            require_once 'addon/wiki/Lib/NativeWiki.php';
        }
        return class_exists('\\NativeWiki', false);
    }

    public function get(): void
    {
        require_once 'include/items.php';
        require_once 'include/security.php';
        require_once 'include/permissions.php';

        switch (\App::$argv[2] ?? '') {
            case 'graph':
                $channel = $this->channelByNick((string) ($_GET['nick'] ?? ''));
                if (!self::enabledFor(intval($channel['channel_id']))) {
                    Response::error(404, 'Graph is not enabled for this channel');
                }
                // The owner's drafts ride along; the view's Drafts toggle hides them.
                $g = $this->visibleGraph($channel, local_channel() === intval($channel['channel_id']));
                Response::send(['nodes' => $g['nodes'], 'edges' => $g['edges']]);

            case 'backlinks':
                $this->backlinks((string) ($_GET['path'] ?? ''));

            case 'usage':
                Auth::requireLocalGet();
                $this->usage([(string) ($_GET['hash'] ?? '')]);

            case 'resolve':
                $channel = $this->channelByNick((string) ($_GET['nick'] ?? ''));
                $node = self::resolveFor($channel, (string) ($_GET['title'] ?? ''));
                Response::send(['url' => $node['url'] ?? null]);
        }
        Response::error(404, 'Unknown links endpoint');
    }

    public function post(): void
    {
        $what = \App::$argv[2] ?? '';
        if (!in_array($what, ['usage', 'audience'], true)) {
            Response::error(404, 'Unknown links endpoint');
        }
        Auth::requireLocalJson();
        if ($what === 'audience') {
            Response::send(EmbedAudience::check(\App::get_channel(),
                (string) (Auth::$parsedBody['body'] ?? ''), (array) (Auth::$parsedBody['audience'] ?? [])));
        }
        $this->usage(array_filter((array) (Auth::$parsedBody['hashes'] ?? []), 'is_string'));
    }

    /**
     * Where the logged-in channel's own files are used: its articles, cards,
     * webpages, blocks, wiki pages, notes, posts, comments and drafts whose
     * text or attachments name the file. Not tied to the Graph switch, and it
     * reads every item rather than the graph's recent posts.
     *
     * ponytail: a scan over the channel's own items, no index of file refs.
     * Keep one in iconfig, written on save, if this ever gets slow.
     */
    private function usage(array $hashes): never
    {
        $channel = \App::get_channel();
        $uid     = intval($channel['channel_id']);
        $nick    = $channel['channel_address'];
        $in      = fn(array $h) => "'" . implode("','", array_map('dbesc', $h)) . "'";

        $files = [];
        $next  = array_filter(array_unique($hashes), 'strlen');
        $where = 'hash';
        while ($next) {
            $dirs = [];
            foreach (dbq("SELECT hash, filename, is_dir, display_path FROM attach
                    WHERE uid = $uid AND $where IN (" . $in($next) . ')') ?: [] as $f) {
                if (isset($files[$f['hash']])) continue;
                $files[$f['hash']] = $f;
                if (intval($f['is_dir'])) $dirs[] = $f['hash'];
            }
            $next  = $dirs;
            $where = 'folder';
        }
        if (!$files) {
            Response::error(404, 'File not found');
        }

        // A few files: ask the database for just their items. Many: read
        // everything that could hold a file link and match here.
        if (count($files) <= 20) {
            $like = [];
            foreach ($files as $f) {
                $like[] = "body LIKE '%" . dbesc($f['hash']) . "%' OR attach LIKE '%" . dbesc($f['hash']) . "%'";
                foreach (self::cloudPaths($nick, (string) $f['display_path']) as $p) {
                    $like[] = "body LIKE '%" . dbesc($p) . "%'";
                }
            }
            $match = implode(' OR ', $like);
        } else {
            $match = "body LIKE '%/photo%' OR body LIKE '%/attach/%' OR body LIKE '%/cloud/%'
                OR body LIKE '%[attachment]%' OR attach LIKE '%/attach/%'";
        }
        $rows = dbq("SELECT id, uuid, title, body, attach, item_type, resource_type, resource_id, edited FROM item
            WHERE uid = $uid AND item_deleted = 0 AND verb != 'Add'
              AND (item_type != " . ITEM_TYPE_POST . " OR author_xchan = '" . dbesc($channel['channel_hash']) . "')
              AND ($match)
            ORDER BY edited DESC") ?: [];

        $nodes = $rows ? array_column($this->graph($channel)['nodes'], null, 'id') : [];
        $count = [];
        $items = [];
        foreach ($rows as $r) {
            $node = $this->usageNode($r, $nodes[$r['uuid']] ?? null, $nick);
            if (!$node) continue;
            foreach (self::filesIn($r['body'] . ' ' . $r['attach'], $files, $nick) as $h) {
                // The item a photo itself is stored as goes when the photo does.
                if ($r['resource_type'] === 'photo' && $r['resource_id'] === $h) continue;
                $count[$h] = ($count[$h] ?? 0) + 1;
                $items[$r['uuid']] = $node;
            }
        }
        arsort($count);
        Response::send([
            'total' => count($files),
            'files' => array_map(fn($h) => ['hash' => (string) $h, 'name' => $files[$h]['filename'], 'count' => $count[$h]],
                array_keys($count)),
            'items' => array_values($items),
        ]);
    }

    /** Row for the "Used in" list; null for what has no page (an old wiki revision, a DM draft). */
    private function usageNode(array $r, ?array $node, string $nick): ?array
    {
        if ($node) {
            $out = ['type' => $node['type'], 'title' => $node['title'], 'url' => $node['url'], 'draft' => !empty($node['draft'])];
        } elseif (in_array($r['resource_type'], ['nwiki', 'nwikipage', 'draft'], true)) {
            return null;
        } else {
            [$type, $url] = match (intval($r['item_type'])) {
                ITEM_TYPE_POST    => ['post', '/display/' . $r['uuid']],
                ITEM_TYPE_ARTICLE => ['article', "/articles/$nick/" . $r['uuid']],
                ITEM_TYPE_CARD    => ['card', "/cards/$nick/" . $r['uuid']],
                ITEM_TYPE_BLOCK   => ['block', "/webpages/$nick/blocks/edit/" . intval($r['id'])],
                ITEM_TYPE_WEBPAGE => ['webpage', "/webpages/$nick/edit/" . intval($r['id'])],
                default           => [null, null],
            };
            if (!$type) return null;
            $out = ['type' => $type, 'title' => self::title($r), 'url' => $url, 'draft' => false];
        }
        return ['id' => $r['uuid'], 'edited' => $r['edited']] + $out;
    }

    /** The ways a body may spell a file's cloud path. */
    private static function cloudPaths(string $nick, string $path): array
    {
        if ($path === '') return [];
        return array_unique(["/cloud/$nick/$path",
            "/cloud/$nick/" . implode('/', array_map('rawurlencode', explode('/', $path)))]);
    }

    /** Which of $files (hash => attach row) a text names, by hash or cloud path. Pure. */
    public static function filesIn(string $text, array $files, string $nick): array
    {
        $hit = [];
        foreach ($files as $h => $f) {
            $h = (string) $h;
            if (str_contains($text, $h)) {
                $hit[] = $h;
                continue;
            }
            foreach (self::cloudPaths($nick, (string) $f['display_path']) as $p) {
                // Whole name only: not a.jpg inside a.jpg.txt.
                if (str_contains($text, $p) && preg_match('#' . preg_quote($p, '#') . '(?!\.?[\w%-])#', $text)) {
                    $hit[] = $h;
                    break;
                }
            }
        }
        return $hit;
    }

    private function channelByNick(string $nick): array
    {
        $c = $nick !== '' ? channelx_by_nick($nick) : null;
        if (!$c || $c['channel_removed']) {
            Response::error(404, 'Channel not found');
        }
        return $c;
    }

    private function backlinks(string $path): never
    {
        $ref = self::refFromUrl($path, null);
        if (!$ref) {
            Response::send(['node' => null, 'from' => []]);
        }
        if ($ref['nick'] !== null) {
            $channel = $this->channelByNick($ref['nick']);
        } else {
            // /display/<uuid> carries no nick — the wall copy names the owner.
            $r = q("SELECT uid FROM item WHERE uuid = '%s' AND item_wall = 1 LIMIT 1", dbesc($ref['uuid']));
            $channel = $r ? channelx_by_n(intval($r[0]['uid'])) : null;
            if (!$channel) {
                Response::send(['node' => null, 'from' => []]);
            }
        }

        // Backlinks are part of the Graph feature; [[Title]] resolution isn't.
        if (!self::enabledFor(intval($channel['channel_id']))) {
            Response::send(['node' => null, 'from' => []]);
        }

        $g  = $this->visibleGraph($channel);
        $id = $g['index'][$ref['key']] ?? null;
        $node = $id !== null ? $this->nodeById($g, $id) : null;
        if (!$node) {
            Response::send(['node' => null, 'from' => []]);
        }

        $from = [];
        foreach ($g['edges'] as $e) {
            if ($e['target'] === $id && ($n = $this->nodeById($g, $e['source']))) {
                $from[$n['id']] = $n;
            }
        }
        Response::send(['node' => $node, 'from' => array_values($from)]);
    }

    /** One [[target]] for the current observer: its visible node, or null. */
    public static function resolveFor(array $channel, string $inner, ?string $curWiki = null): ?array
    {
        $t = self::parseTarget($inner, $curWiki);
        if (!$t) return null;
        $self = new self();
        $g  = $self->visibleGraph($channel);
        $id = self::firstHit($g['index'], $t['cands']);
        return $id !== null ? $self->nodeById($g, $id) : null;
    }

    /**
     * Turn each resolvable [[target|label]] in a body into a real link in its
     * format — for the observer, so nobody gets a link to what they can't see.
     *
     *  - Wiki pages ($curWikiRaw set, relative): a page of the *same* wiki, or
     *    a target nothing answers to, is left for core's convert_links (its
     *    same-wiki link and create-page flow); anything else — another wiki's
     *    page, an article, a card — is linked here. Core alone would point
     *    every [[X]] into the current wiki.
     *  - Posts and comments ($absolute, at save time): they federate, so a
     *    relative or [[ ]] link would resolve against whoever displays them.
     *    Notes are never linked from a post (nobody else can open them).
     * Unresolved targets stay as written.
     */
    public static function rewriteWikilinks(string $body, string $format, array $channel, ?string $curWikiRaw, bool $absolute): string
    {
        if (!str_contains($body, '[[')) return $body;
        $self = new self();
        $g    = null;
        $cur  = $curWikiRaw !== null ? mb_strtolower(trim($curWikiRaw)) : null;
        $same = ($curWikiRaw !== null && self::wikiLoaded())
            ? '/wiki/' . $channel['channel_address'] . '/' . \NativeWiki::name_encode($curWikiRaw) . '/' : null;

        return preg_replace_callback(self::WIKILINK, function ($m) use (&$g, $self, $channel, $cur, $same, $format, $absolute) {
            $t = self::parseTarget($m[1], $cur);
            if (!$t) return $m[0];
            $g ??= $self->visibleGraph($channel);
            $id   = self::firstHit($g['index'], $t['cands']);
            $node = $id !== null ? $self->nodeById($g, $id) : null;
            if (!$node || !$node['url'] || ($absolute && $node['type'] === 'note')) return $m[0];
            if ($same !== null && str_starts_with($node['url'], $same)) return $m[0];

            $url   = ($absolute ? z_root() : '') . $node['url'];
            $label = trim(html_entity_decode($m[2] ?? '', ENT_QUOTES, 'UTF-8'));
            if ($label === '') $label = $t['title'];
            return match ($format) {
                // Wiki page names encode as Page(20)Two — escape the parens or
                // markdown ends the link at the first ")".
                'text/markdown' => '[' . addcslashes($label, '[]') . ']('
                    . str_replace([' ', '(', ')'], ['%20', '%28', '%29'], $url) . ')',
                'text/html'     => '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($label) . '</a>',
                'text/bbcode'   => '[url=' . $url . ']' . str_replace(['[', ']'], '', $label) . '[/url]',
                default         => $m[0],
            };
        }, $body);
    }

    private function nodeById(array $g, string $id): ?array
    {
        foreach ($g['nodes'] as $n) {
            if ($n['id'] === $id) return $n;
        }
        return null;
    }

    // ── Visibility ───────────────────────────────────────────────────────────

    /** $drafts keeps the owner's draft nodes (graph endpoint only — never backlinks or [[resolve]]). */
    private function visibleGraph(array $channel, bool $drafts = false): array
    {
        $uid = intval($channel['channel_id']);
        $g   = $this->graph($channel);
        if (!$drafts) $g = self::withoutDrafts($g);

        if (local_channel() !== $uid) {
            $ob    = get_observer_hash();
            $perms = get_all_perms($uid, $ob);
            $typeOk = [
                'post'    => !empty($perms['view_stream']),
                'article' => !empty($perms['view_pages']),
                'card'    => !empty($perms['view_pages']),
                'webpage' => !empty($perms['view_pages']),
                'wiki'    => !empty($perms['view_wiki']),
                'note'    => false, // personal notes are never anyone else's business
            ];
            $iids = [];
            foreach ($g['nodes'] as $n) {
                if (!empty($typeOk[$n['type']])) $iids[] = intval($n['iid']);
            }
            $ok = [];
            if ($iids) {
                // Wiki pages are stored unpublished (and hidden when their wiki
                // is), so those two flags only gate ordinary items.
                $rows = dbq("SELECT id FROM item
                    WHERE uid = $uid AND id IN (" . implode(',', $iids) . ")
                      AND item_deleted = 0 AND item_blocked = 0 AND item_delayed = 0
                      AND item_pending_remove = 0
                      AND ((item_hidden = 0 AND item_unpublished = 0) OR resource_type = 'nwikipage')
                      " . item_permissions_sql($uid, $ob)) ?: [];
                $ok = array_flip(array_map(fn($r) => intval($r['id']), $rows));
            }
            $keep = [];
            foreach ($g['nodes'] as $n) {
                if ($n['type'] !== 'missing' && isset($ok[intval($n['iid'])])) $keep[$n['id']] = true;
            }
            $edges = [];
            foreach ($g['edges'] as $e) {
                if (!isset($keep[$e['source']])) continue;
                // A missing title, tag or category exists only through a visible source.
                if (preg_match('/^(missing|tag|cat):/', $e['target'])) $keep[$e['target']] = true;
                if (isset($keep[$e['target']])) $edges[] = $e;
            }
            $g['nodes'] = array_values(array_filter($g['nodes'], fn($n) => isset($keep[$n['id']])));
            $g['edges'] = $edges;
            $g['index'] = array_filter($g['index'], fn($id) => isset($keep[$id]));
        }

        $g['nodes'] = array_map(function ($n) { unset($n['iid']); return $n; }, $g['nodes']);
        return $g;
    }

    /** Drop draft nodes, their edges, and any missing [[Title]], tag or category only a draft used. */
    public static function withoutDrafts(array $g): array
    {
        $drop = [];
        foreach ($g['nodes'] as $n) {
            if (!empty($n['draft'])) $drop[$n['id']] = true;
        }
        if (!$drop) return $g;
        $g['edges'] = array_values(array_filter($g['edges'], fn($e) => !isset($drop[$e['source']]) && !isset($drop[$e['target']])));
        $used = array_flip(array_merge(array_column($g['edges'], 'source'), array_column($g['edges'], 'target')));
        $g['nodes'] = array_values(array_filter($g['nodes'], fn($n) => empty($n['draft'])
            && (!in_array($n['type'], self::SOURCED, true) || isset($used[$n['id']]))));
        return $g;
    }

    // ── Build (cached, observer-independent) ────────────────────────────────

    private function graph(array $channel): array
    {
        $key = self::cacheKey(intval($channel['channel_id']));
        $hit = Cache::get($key, self::CACHE_AGE);
        if ($hit && is_array($g = json_decode($hit, true))) {
            return $g;
        }
        $g = $this->build($channel);
        Cache::set($key, json_encode($g));
        return $g;
    }

    private function build(array $channel): array
    {
        $uid  = intval($channel['channel_id']);
        $hash = dbesc($channel['channel_hash']);
        $nick = $channel['channel_address'];

        $nodes = [];   // id => node (+ transient 'body', 'wiki')
        $index = [];   // ref key => node id

        $add = function (array $row, string $type, ?string $url) use (&$nodes, &$index) {
            $id = $row['uuid'];
            $nodes[$id] = [
                'id'    => $id,
                'iid'   => intval($row['id']),
                'type'  => $type,
                'title' => self::title($row),
                'url'   => $url,
                'body'  => (string) $row['body'],
                'wiki'  => $row['wiki'] ?? null,
            ];
            $index['u:' . $id] = $id;
            if (trim((string) $row['title']) !== '') {
                $index['t:' . mb_strtolower(trim($row['title']))] ??= $id;
            }
        };

        // Wiki pages first, so [[Title]] prefers a wiki page over an article of
        // the same name. Each save is a new row; the latest per page wins.
        if (self::wikiLoaded()) {
            $wikis = [];
            foreach (dbq("SELECT item.resource_id, iconfig.v FROM item
                    INNER JOIN iconfig ON iconfig.iid = item.id AND iconfig.cat = 'wiki' AND iconfig.k = 'rawName'
                    WHERE item.uid = $uid AND item.resource_type = 'nwiki' AND item.item_deleted = 0") ?: [] as $w) {
                $wikis[$w['resource_id']] = ['enc' => \NativeWiki::name_encode($w['v']), 'name' => mb_strtolower(trim($w['v']))];
            }
            $pages = dbq("SELECT id, uuid, title, body, resource_id FROM item
                WHERE id IN (SELECT MAX(id) FROM item
                    WHERE uid = $uid AND resource_type = 'nwikipage' AND item_deleted = 0
                    GROUP BY resource_id, title)") ?: [];
            foreach ($pages as $p) {
                $wiki = $wikis[$p['resource_id']] ?? null;
                if ($wiki === null) continue;
                $wenc = $wiki['enc'];
                $penc = \NativeWiki::name_encode($p['title']);
                // The source's own wiki, for [[Page]] → same wiki first.
                $p['wiki'] = $wiki['name'];
                $add($p, 'wiki', "/wiki/$nick/$wenc/$penc");
                $index["w:$wenc/$penc"] = $p['uuid'];
                $index['wn:' . $wiki['name'] . '/' . mb_strtolower(trim($p['title']))] = $p['uuid'];
            }
        }

        $types = [ITEM_TYPE_ARTICLE => 'article', ITEM_TYPE_CARD => 'card',
            ITEM_TYPE_WEBPAGE => 'webpage', ITEM_TYPE_CUSTOM => 'note'];
        $rows = dbq("SELECT id, uuid, title, body, item_type FROM item
            WHERE uid = $uid AND item_type IN (" . implode(',', array_keys($types)) . ")
              AND item_thread_top = 1 AND item_deleted = 0 AND item_unpublished = 0
              AND author_xchan = '$hash' AND verb != 'Add'") ?: [];
        $slugs = [];
        if ($rows) {
            $ns = [item_type_to_namespace(ITEM_TYPE_ARTICLE), item_type_to_namespace(ITEM_TYPE_CARD),
                item_type_to_namespace(ITEM_TYPE_WEBPAGE)];
            foreach (dbq("SELECT iid, v FROM iconfig WHERE cat = 'system'
                    AND k IN ('" . implode("','", $ns) . "')
                    AND iid IN (" . implode(',', array_map(fn($r) => intval($r['id']), $rows)) . ")") ?: [] as $s) {
                $slugs[intval($s['iid'])] = $s['v'];
            }
        }
        foreach ($rows as $r) {
            $type  = $types[intval($r['item_type'])];
            $slug  = $slugs[intval($r['id'])] ?? null;
            // Webpage links store "/" as %2f (Webpages.php does the same decode).
            if ($type === 'webpage' && $slug !== null) $slug = urldecode(str_replace('%2f', '/', $slug));
            $ident = $slug ?? $r['uuid'];
            $url   = match ($type) {
                'article' => "/articles/$nick/" . rawurlencode($ident),
                'card'    => "/cards/$nick/" . rawurlencode($ident),
                // A webpage only opens by its page link.
                'webpage' => $slug !== null ? "/page/$nick/" . implode('/', array_map('rawurlencode', explode('/', $slug))) : null,
                'note'    => '/notepad?note=' . $r['uuid'],
            };
            $add($r, $type, $url);
            if ($type !== 'note') {
                $p = self::PREFIX[$type];
                $index["$p:{$r['uuid']}"] = $r['uuid'];
                if ($slug !== null) $index["$p:$slug"] = $r['uuid'];
                // [[article:Title]] / [[card:Title]] by title too.
                if (trim((string) $r['title']) !== '') {
                    $index[$p . 't:' . mb_strtolower(trim($r['title']))] ??= $r['uuid'];
                }
            }
        }

        // Own top-level posts: the most recent RECENT_POSTS always; beyond that,
        // only those whose body could hold a link are read as sources, and
        // posts that are only link *targets* are fetched below.
        $post = fn(array $p) => $add($p, 'post', '/display/' . $p['uuid']);
        $postSql = "uid = $uid AND item_type = " . ITEM_TYPE_POST . " AND item_thread_top = 1
            AND item_wall = 1 AND item_deleted = 0 AND author_xchan = '$hash' AND verb != 'Add'
            AND resource_type NOT IN ('nwiki', 'nwikipage') AND item_unpublished = 0";
        // ^ wikis and their page revisions are item_type 0 too; drafts
        //   (resource_type 'draft', any kind) are unpublished and never show.
        foreach (dbq("SELECT id, uuid, title, body FROM item WHERE $postSql ORDER BY created DESC" . StreamOrdering::tiebreak() . " LIMIT " . self::RECENT_POSTS) ?: [] as $p) {
            $post($p);
        }
        foreach (dbq("SELECT id, uuid, title, body FROM item WHERE $postSql AND (body LIKE '%[[%'
                OR body LIKE '%/display/%' OR body LIKE '%/item/%' OR body LIKE '%/articles/%'
                OR body LIKE '%/cards/%' OR body LIKE '%/page/%' OR body LIKE '%/wiki/%')") ?: [] as $p) {
            $post($p);
        }

        // The owner's drafts: link sources only. Never indexed, so no [[Title]]
        // or permalink resolves to one; withoutDrafts() strips them for
        // everything but the owner's own graph. A draft opens where its
        // module's drafts widget lives.
        $draftUrl = ['post' => '/hq', 'article' => "/articles/$nick", 'card' => "/cards/$nick",
            'webpage' => '/webpages', 'note' => '/notepad', 'wiki' => null];
        foreach (dbq("SELECT id, uuid, title, body, route FROM item WHERE uid = $uid
                AND resource_type = 'draft' AND item_unpublished = 1 AND item_deleted = 0") ?: [] as $d) {
            $scope = json_decode((string) $d['route'], true)['scope'] ?? '';
            $type  = explode(':', is_string($scope) ? $scope : '')[0];
            if (!array_key_exists($type, $draftUrl)) continue; // dm/chat/event/… drafts aren't graph content
            $nodes[$d['uuid']] = ['id' => $d['uuid'], 'iid' => intval($d['id']), 'type' => $type,
                'title' => self::title($d), 'url' => $draftUrl[$type], 'draft' => true,
                'body' => (string) $d['body'], 'wiki' => null];
        }

        // Extract refs.
        $refs = [];
        foreach ($nodes as $id => $n) {
            $refs[$id] = self::extractRefs($n['body'], $nick, $n['wiki']);
        }

        $want = [];
        foreach ($refs as $rs) {
            foreach ($rs as $r) {
                if (is_string($r) && str_starts_with($r, 'u:') && !isset($index[$r])) $want[] = "'" . dbesc(substr($r, 2)) . "'";
            }
        }
        if ($want) {
            foreach (dbq("SELECT id, uuid, title, body FROM item WHERE $postSql
                    AND uuid IN (" . implode(',', array_unique($want)) . ")") ?: [] as $p) {
                $post($p);
            }
        }

        $edges = [];
        foreach ($refs as $src => $rs) {
            foreach ($rs as $r) {
                // [[target]]: the first candidate key that resolves (see
                // parseTarget), else a missing node.
                $tgt = null;
                if (is_array($r)) {
                    $tgt = self::firstHit($index, $r['cands']);
                    if ($tgt === null) {
                        $tgt = $r['missing'];
                        $nodes[$tgt] ??= ['id' => $tgt, 'iid' => 0, 'type' => 'missing',
                            'title' => $r['title'], 'url' => null, 'body' => '', 'wiki' => null];
                    }
                } else {
                    $tgt = $index[$r] ?? null;
                }
                if ($tgt === null || $tgt === $src) continue;
                $edges["$src $tgt"] = ['source' => $src, 'target' => $tgt];
            }
        }

        // Hashtags and categories: one hub node per term, an item → term edge
        // per use (kind 'tag'), never pairwise item ↔ item — a tag on 100 posts
        // is 100 edges, not 4950. Never indexed, so no [[Title]] or backlink
        // ever reaches one. The view hides terms with fewer than two items.
        $byIid = [];
        foreach ($nodes as $id => $n) {
            if ($n['iid'] > 0) $byIid[$n['iid']] = $id;
        }
        if ($byIid) {
            $terms = dbq("SELECT oid, ttype, term FROM term WHERE uid = $uid AND otype = " . TERM_OBJ_POST
                . " AND ttype IN (" . TERM_HASHTAG . ',' . TERM_COMMUNITYTAG . ',' . TERM_CATEGORY . ")
                  AND oid IN (" . implode(',', array_keys($byIid)) . ")") ?: [];
            foreach ($terms as $t) {
                $name = trim((string) $t['term']);
                $src  = $byIid[intval($t['oid'])] ?? null;
                if ($name === '' || $src === null) continue;
                $cat = intval($t['ttype']) === TERM_CATEGORY;
                $tgt = ($cat ? 'cat:' : 'tag:') . mb_strtolower($name);
                $nodes[$tgt] ??= ['id' => $tgt, 'iid' => 0, 'type' => $cat ? 'category' : 'tag',
                    'title' => $cat ? $name : '#' . $name,
                    'url' => Topics::path($nick, $name),
                    'body' => '', 'wiki' => null];
                $edges["$src $tgt"] = ['source' => $src, 'target' => $tgt, 'kind' => 'tag'];
            }
        }

        $out = [];
        foreach ($nodes as $id => $n) {
            unset($n['body'], $n['wiki']);
            $out[] = $n;
        }
        $keep = array_flip(array_column($out, 'id'));

        return [
            'nodes' => $out,
            'edges' => array_values($edges),
            'index' => array_filter($index, fn($id) => isset($keep[$id])),
        ];
    }

    // ── Parsing (pure; see Links.test.php) ───────────────────────────────────

    /**
     * Link refs in a body: index keys for permalinks, and parseTarget()
     * arrays for [[wikilinks]]. $curWiki is the source's own wiki name
     * (lower-cased) when the body is a wiki page.
     */
    public static function extractRefs(string $body, string $nick, ?string $curWiki): array
    {
        $refs = [];
        if (str_contains($body, '[[') && preg_match_all(self::WIKILINK, $body, $m)) {
            foreach ($m[1] as $inner) {
                if ($t = self::parseTarget($inner, $curWiki)) $refs[] = $t;
            }
        }
        $root = preg_quote(z_root(), '#');
        // Absolute links to this hub, or relative ones right after =, (, a quote or space.
        if (preg_match_all('#(?:' . $root . '|(?<=[=("\'\s]))(/(?:(?:display|item|articles|cards|page|wiki)/|notepad\?)[^\s\[\]<>"\']+)#', $body, $m)) {
            foreach ($m[1] as $url) {
                // Wiki names encode as Page(20)Two, so parens are legal — only
                // an unbalanced closer (markdown "(link)") and prose punctuation go.
                $url = rtrim($url, '.,;:!?');
                while (str_ends_with($url, ')') && substr_count($url, ')') > substr_count($url, '(')) {
                    $url = rtrim(substr($url, 0, -1), '.,;:!?');
                }
                if ($r = self::refFromUrl($url, $nick)) $refs[] = $r['key'];
            }
        }
        return $refs;
    }

    /** Index-key letter per kind: a:/at: article slug/title, c: card, p: webpage. */
    private const PREFIX = ['article' => 'a', 'card' => 'c', 'webpage' => 'p'];

    /** [[target]] or [[target|label]] — group 1 the target, group 2 the label. */
    public const WIKILINK = '/\[\[([^\[\]|]+)(?:\|([^\[\]]*))?\]\]/u';

    /**
     * What a [[target]] may mean, as index keys to try in order:
     *
     *   [[article:X]] / [[card:X]]  that kind only, by slug then title
 *   [[page:X]]                  a webpage, by page link then title
     *   [[Wiki Name/Page]]          that page of that wiki, else (a title
     *                               with a slash) as a plain [[Title]]
     *   [[Title]]                   the current wiki's page, then any title
     *                               (wiki pages first, then articles/cards/webpages)
     *
     * Case-insensitive except slugs. null for bbcode list debris ([[i]],
     * [[/i]]): a target is never one character or a closing tag.
     *
     * @return array{cands: string[], missing: string, title: string}|null
     */
    public static function parseTarget(string $inner, ?string $curWiki): ?array
    {
        $t = trim(html_entity_decode($inner, ENT_QUOTES, 'UTF-8'));
        if (mb_strlen($t) < 2 || $t[0] === '/') return null;
        $lower = mb_strtolower($t);

        if (preg_match('/^(article|card|page):\s*(.+)$/iu', $t, $m)) {
            $kind = mb_strtolower($m[1]);
            $p = self::PREFIX[$kind === 'page' ? 'webpage' : $kind];
            $x = trim($m[2]);
            return ['cands' => ["$p:$x", $p . 't:' . mb_strtolower($x)], 'missing' => "missing:$lower", 'title' => $x];
        }

        $cands = [];
        if (($slash = mb_strpos($t, '/')) !== false) {
            $wiki = mb_strtolower(trim(mb_substr($t, 0, $slash)));
            $page = mb_strtolower(trim(mb_substr($t, $slash + 1)));
            if ($wiki !== '' && $page !== '') $cands[] = "wn:$wiki/$page";
        }
        if ($curWiki !== null) $cands[] = "wn:$curWiki/$lower";
        $cands[] = "t:$lower";
        return ['cands' => $cands, 'missing' => "missing:$lower", 'title' => $t];
    }

    private static function firstHit(array $index, array $keys): ?string
    {
        foreach ($keys as $k) {
            if (isset($index[$k])) return $index[$k];
        }
        return null;
    }

    /**
     * An SPA/permalink path → ['key', 'nick'|null, 'uuid'?]. With $onlyNick
     * set, links into another channel's content are ignored.
     */
    public static function refFromUrl(string $url, ?string $onlyNick): ?array
    {
        $path = parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_PATH) ?: '';
        $seg  = array_values(array_filter(explode('/', $path), 'strlen'));
        $kind = $seg[0] ?? '';

        if (($kind === 'display' || $kind === 'item') && count($seg) === 2) {
            $uuid = rawurldecode($seg[1]);
            return ['key' => "u:$uuid", 'nick' => null, 'uuid' => $uuid];
        }
        // Your own notes: /notepad?note=<uuid>, no nick either.
        if ($kind === 'notepad' && count($seg) === 1) {
            parse_str(parse_url(html_entity_decode($url, ENT_QUOTES, 'UTF-8'), PHP_URL_QUERY) ?: '', $query);
            $uuid = is_string($query['note'] ?? null) ? $query['note'] : '';
            return $uuid !== '' ? ['key' => "u:$uuid", 'nick' => null, 'uuid' => $uuid] : null;
        }
        $nick = isset($seg[1]) ? rawurldecode($seg[1]) : null;
        if ($nick === null || ($onlyNick !== null && $nick !== $onlyNick)) {
            return null;
        }
        if (($kind === 'articles' || $kind === 'cards') && count($seg) === 3
            && !in_array($seg[2], ['series', 'deck'], true)) {
            return ['key' => $kind[0] . ':' . rawurldecode($seg[2]), 'nick' => $nick];
        }
        if ($kind === 'page' && count($seg) >= 3) {
            return ['key' => 'p:' . implode('/', array_map('rawurldecode', array_slice($seg, 2))), 'nick' => $nick];
        }
        if ($kind === 'wiki' && count($seg) === 4) {
            return ['key' => "w:{$seg[2]}/{$seg[3]}", 'nick' => $nick];
        }
        return null;
    }

    /** Title, or for untitled posts/notes a short plain-text snippet. */
    public static function title(array $row): string
    {
        $t = trim(html_entity_decode((string) $row['title'], ENT_QUOTES, 'UTF-8'));
        if ($t !== '') return $t;
        // [[target|label]] reads as its label (or target), before the bbcode
        // strip below would eat "[[Title]" and leave a stray "]".
        $s = preg_replace_callback(self::WIKILINK, fn($m) => trim($m[2] ?? '') !== ''
            ? $m[2] : preg_replace('/^\s*(?:article|card|page):\s*/i', '', $m[1]), (string) $row['body']);
        // ponytail: crude bbcode/markdown strip — good enough for an 60-char label.
        $s = preg_replace(['/\[[^\]]*\]/', '/[#*_>`]+/', '/\s+/'], ['', '', ' '], $s);
        $s = trim(html_entity_decode(strip_tags($s), ENT_QUOTES, 'UTF-8'));
        return $s === '' ? '…' : (mb_strlen($s) > 60 ? mb_substr($s, 0, 60) . '…' : $s);
    }
}
