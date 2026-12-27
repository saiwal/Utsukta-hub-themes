<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Concerns\SetsConversationTarget;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\ContentTypes;
use Utsukta\SpaCore\Api\Concerns\ResolvesAcl;
use Utsukta\SpaCore\Api\Concerns\EmbedsItems;
use Utsukta\SpaCore\Api\Concerns\EnforcesServiceClass;
use Utsukta\SpaCore\Api\Concerns\FormatsItems;
use Utsukta\SpaCore\Api\Concerns\ReactionCounts;

require_once 'include/items.php';

class Webpages
{
    use SetsConversationTarget;

    use EnforcesServiceClass;
    use ResolvesAcl;
    use FormatsItems;
    use EmbedsItems;

    // GET /spa/webpages/:nick               → list webpages  (owner only: write_pages)
    // GET /spa/webpages/:nick?pagelink=…    → render page    (public: view_pages)
    // GET /spa/webpages/:nick?mid=…         → render page    (public: view_pages)
    public function get(): void
    {
        $nick = \App::$argv[2] ?? '';
        if (!$nick) {
            Response::error(400, 'No channel specified');
        }

        $r = q(
            "SELECT channel_id FROM channel WHERE channel_address = '%s' LIMIT 1",
            dbesc($nick)
        );
        if (!$r) {
            Response::error(404, 'Channel not found');
        }
        $owner = intval($r[0]['channel_id']);

        $observer = \App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';
        $perms    = get_all_perms($owner, $ob_hash);

        // ── Public page fetch by pagelink ──────────────────────────────────────
        if (!empty($_GET['pagelink'])) {
            if (!$perms['view_pages']) {
                Response::error(403, 'Permission denied');
            }

            $pagelink      = urlencode($_GET['pagelink']);
            $lang_pagelink = urlencode(\App::$language . '/' . $_GET['pagelink']);
            $sql_extra     = item_permissions_sql($owner);

            $p = q(
                "SELECT item.* FROM item
                 LEFT JOIN iconfig ON iconfig.iid = item.id
                 WHERE item.uid = %d
                   AND iconfig.cat = 'system'
                   AND iconfig.k = 'WEBPAGE'
                   AND (iconfig.v = '%s' OR iconfig.v = '%s')
                   AND item_type = %d
                   AND item.item_delayed = 0
                   $sql_extra
                 ORDER BY iconfig.v DESC
                 LIMIT 1",
                $owner,
                dbesc($lang_pagelink),
                dbesc($pagelink),
                intval(ITEM_TYPE_WEBPAGE)
            );

            if (!$p) {
                Response::error(404, 'Page not found');
            }

            xchan_query($p, true);
            $p = fetch_post_tags($p, true);
            $page = $this->formatDetail($p[0]);
            if ($page['comments']) {
                $page['discussion'] = $this->discussion($owner, $page['iid'], $ob_hash, $sql_extra);
            }
            Response::send($page);
        }

        // ── Public page fetch by mid ───────────────────────────────────────────
        if (!empty($_GET['mid'])) {
            if (!$perms['view_pages']) {
                Response::error(403, 'Permission denied');
            }

            $sql_extra = item_permissions_sql($owner);

            $p = q(
                "SELECT item.* FROM item
                 LEFT JOIN iconfig ON iconfig.iid = item.id
                 WHERE item.uid = %d
                   AND item.mid = '%s'
                   AND iconfig.cat = 'system'
                   AND iconfig.k = 'WEBPAGE'
                   AND item_type = %d
                   $sql_extra
                 LIMIT 1",
                $owner,
                dbesc($_GET['mid']),
                intval(ITEM_TYPE_WEBPAGE)
            );

            if (!$p) {
                Response::error(404, 'Page not found');
            }

            xchan_query($p, true);
            $p = fetch_post_tags($p, true);
            Response::send($this->formatDetail($p[0]));
        }

        // ── Page fetch by iid — write access required (SPA editor) ───────────
        if (!empty($_GET['iid'])) {
            Auth::requireLoggedIn();
            if (!$perms['write_pages']) {
                Response::error(403, 'Permission denied');
            }

            $p = q(
                "SELECT item.* FROM item
                 LEFT JOIN iconfig ON iconfig.iid = item.id
                 WHERE item.uid = %d
                   AND item.id = %d
                   AND iconfig.cat = 'system'
                   AND iconfig.k = 'WEBPAGE'
                   AND item_type = %d
                 LIMIT 1",
                $owner,
                intval($_GET['iid']),
                intval(ITEM_TYPE_WEBPAGE)
            );

            if (!$p) {
                Response::error(404, 'Page not found');
            }

            xchan_query($p, true);
            $p = fetch_post_tags($p, true);
            Response::send($this->formatDetail($p[0]));
        }

        // ── List webpages — public, like Articles.php's list ────────────────────
        // view_pages is enough to browse; item_permissions_sql() below still
        // filters out any individual pages the observer can't see.
        if (!$perms['view_pages']) {
            Response::error(403, 'Permission denied');
        }

        // item_normal() excludes hidden/unpublished/pending-remove pages and,
        // for non-owners, blocked/delayed ones too — item_permissions_sql()
        // alone (the ACL check) doesn't cover any of that, so a scheduled or
        // moderation-pending page leaked to any ACL-permitted visitor (same
        // gap found and fixed in Articles.php/Cards.php).
        $sql_extra = item_permissions_sql($owner)
            . item_normal($owner, 'item', ITEM_TYPE_WEBPAGE);

        $rows = q(
            "SELECT iconfig.iid, iconfig.v AS pagelink,
                    item.mid, item.title, item.mimetype,
                    item.created, item.edited,
                    item.allow_cid, item.allow_gid, item.deny_cid, item.deny_gid,
                    item.item_private, item.public_policy
             FROM iconfig
             LEFT JOIN item ON iconfig.iid = item.id
             WHERE item.uid = %d
               AND iconfig.cat = 'system'
               AND iconfig.k = 'WEBPAGE'
               AND item_type = %d
               AND item.item_thread_top = 1
               $sql_extra
             ORDER BY item.created DESC",
            $owner,
            intval(ITEM_TYPE_WEBPAGE)
        );

        $cats = [];
        if ($rows) {
            $terms = dbq('SELECT oid, term FROM term WHERE uid = ' . $owner . ' AND otype = ' . intval(TERM_OBJ_POST)
                . ' AND ttype = ' . intval(TERM_CATEGORY)
                . ' AND oid IN (' . implode(',', array_map('intval', array_column($rows, 'iid'))) . ') ORDER BY tid');
            foreach ($terms ?: [] as $t) {
                $cats[intval($t['oid'])][] = $t['term'];
            }
        }
        $front = self::frontPageRow($owner, (string) $ob_hash);

        $pages = [];
        foreach (($rows ?: []) as $row) {
            $pagelink   = urldecode(str_replace('%2f', '/', $row['pagelink']));
            $is_private = (
                strlen($row['allow_cid']) ||
                strlen($row['allow_gid']) ||
                strlen($row['deny_cid'])  ||
                strlen($row['deny_gid'])  ||
                intval($row['item_private'])
            );
            $pages[] = [
                'iid'        => intval($row['iid']),
                'mid'        => $row['mid'],
                'title'      => Response::decodeEntities($row['title']),
                'pagelink'   => $pagelink,
                'mimetype'   => $row['mimetype'],
                'created'    => $row['created'],
                'edited'     => $row['edited'],
                'is_private' => (bool) $is_private,
                'categories' => $cats[intval($row['iid'])] ?? [],
                'is_front'   => $front && intval($front['id']) === intval($row['iid']),
                'view_url'   => z_root() . '/page/' . $nick . '/' . $pagelink,
                'edit_url'   => z_root() . '/editwebpage/' . $nick . '/' . intval($row['iid']),
            ];
        }

        Response::send($pages, ['channel' => $nick, 'count' => count($pages)]);
    }

    // POST /spa/webpages
    // Body (JSON): { "action": "create", "nick": "…", title, summary, body, mimetype, pagetitle, scope, allow_cid[], allow_gid[], deny_cid[], deny_gid[] }
    // Body (JSON): { "action": "update", "nick": "…", uuid, title, summary, body, mimetype, pagetitle, scope, allow_cid[], allow_gid[], deny_cid[], deny_gid[] }
    //   both also take category ("a, b") and comments (bool); an update without them leaves them as they are.
    // Body (JSON): { "action": "delete", "nick": "…", "iid": 123 }
    // Body (JSON): { "action": "front_page", "nick": "…", "iid": 123 } — 0 clears it; owner only
    public function post(): void
    {
        $obs_hash = Auth::requireLoggedInJson();
        $body     = \Utsukta\SpaCore\Api\Auth::$parsedBody;

        $nick = trim($body['nick'] ?? '');
        if (!$nick) {
            Response::error(400, 'nick required');
        }
        $owner = channelx_by_nick($nick);
        if (!$owner) {
            Response::error(404, 'Channel not found');
        }
        $uid = intval($owner['channel_id']);

        // Any observer (local or remote) with write_pages ACL on this channel
        // may create/update/delete its webpages — not just the owner.
        if (!perm_is_allowed($uid, $obs_hash, 'write_pages')) {
            Response::error(403, 'Permission denied');
        }

        if (($body['action'] ?? '') === 'create') {
            $this->createWebpage($owner, $obs_hash, $body);
            return;
        }

        if (($body['action'] ?? '') === 'update') {
            $this->updateWebpage($uid, $body, $owner['channel_hash']);
            return;
        }

        if (($body['action'] ?? '') === 'delete') {
            $iid = intval($body['iid'] ?? 0);
            if (!$iid) {
                Response::error(400, 'No item id');
            }

            $r = q(
                'SELECT id FROM item WHERE id = %d AND uid = %d LIMIT 1',
                $iid,
                $uid
            );
            if (!$r) {
                Response::error(404, 'Not found or permission denied');
            }

            require_once 'include/items.php';
            drop_item($iid, false);

            Response::send(['status' => 'ok']);
            return;
        }

        if (($body['action'] ?? '') === 'front_page') {
            $this->setFrontPage($uid, intval($body['iid'] ?? 0));
        }

        Response::error(400, 'Unknown action');
    }

    // ── Front page ───────────────────────────────────────────────────────────
    // pconfig spa/front_page holds the page's uuid, so a renamed slug keeps
    // working. A visitor opening /channel/:nick is taken there (Nav's `front_page`).

    private function setFrontPage(int $uid, int $iid): never
    {
        if (local_channel() !== $uid) {
            Response::error(403, 'Permission denied');
        }
        if (!$iid) {
            set_pconfig($uid, 'spa', 'front_page', '');
            Response::send(['front_page' => 0]);
        }
        $r = q('SELECT uuid FROM item WHERE id = %d AND uid = %d AND item_type = %d AND item_thread_top = 1 AND item_deleted = 0 LIMIT 1',
            $iid, $uid, intval(ITEM_TYPE_WEBPAGE));
        if (!$r) {
            Response::error(404, 'Page not found');
        }
        set_pconfig($uid, 'spa', 'front_page', $r[0]['uuid']);
        Response::send(['front_page' => $iid]);
    }

    /** The chosen front page (id, pagelink) if it still exists and $observer may see it. */
    private static function frontPageRow(int $uid, string $observer): ?array
    {
        $uuid = (string) get_pconfig($uid, 'spa', 'front_page', '');
        if (!$uuid) {
            return null;
        }
        $r = q("SELECT item.id, iconfig.v AS pagelink FROM item
                JOIN iconfig ON iconfig.iid = item.id AND iconfig.cat = 'system' AND iconfig.k = 'WEBPAGE'
                WHERE item.uid = %d AND item.uuid = '%s' "
                . item_permissions_sql($uid, $observer) . item_normal($uid, 'item', ITEM_TYPE_WEBPAGE) . ' LIMIT 1',
            $uid, dbesc($uuid));
        return $r ? $r[0] : null;
    }

    /** SPA path of the front page $observer would land on, or ''. */
    public static function frontPagePath(int $uid, string $nick, string $observer): string
    {
        $row = self::frontPageRow($uid, $observer);
        return $row ? "/page/$nick/" . implode('/', array_map('rawurlencode',
            explode('/', urldecode(str_replace('%2f', '/', $row['pagelink']))))) : '';
    }

    // ── Categories and comments ──────────────────────────────────────────────

    /** Replace the page's categories; other terms are left alone. */
    private function saveCategories(int $uid, int $iid, string $category): void
    {
        q('DELETE FROM term WHERE uid = %d AND oid = %d AND otype = %d AND ttype = %d',
            $uid, $iid, intval(TERM_OBJ_POST), intval(TERM_CATEGORY));
        $nick = channelx_by_n($uid)['channel_address'] ?? '';
        foreach (array_unique(array_filter(array_map('trim', explode(',', $category)))) as $cat) {
            store_item_tag($uid, $iid, TERM_OBJ_POST, TERM_CATEGORY, $cat,
                z_root() . '/webpages/' . $nick . '?cat=' . urlencode($cat));
        }
    }

    /**
     * Comments are off unless the page asks for them, so pages written before
     * this existed don't grow a comment box. item_wall is what lets
     * can_comment_on_post() apply the channel's own post_comments rule to
     * visitors, as on an article.
     */
    private function saveComments(int $uid, int $iid, bool $on): void
    {
        if ($on) {
            \Zotlabs\Lib\IConfig::Set($iid, 'spa', 'comments', '1');
        } else {
            \Zotlabs\Lib\IConfig::Delete($iid, 'spa', 'comments');
        }
        q('UPDATE item SET item_wall = %d, item_nocomment = %d, comments_closed = ' . ($on ? "'" . dbesc(NULL_DATE) . "'" : 'created')
            . ' WHERE id = %d AND uid = %d', $on ? 1 : 0, $on ? 0 : 1, $iid, $uid);
    }

    private function saveExtras(int $uid, int $iid, array $body): void
    {
        if (isset($body['category'])) {
            $this->saveCategories($uid, $iid, (string) $body['category']);
        }
        if (isset($body['comments'])) {
            $this->saveComments($uid, $iid, (bool) $body['comments']);
        }
    }

    /** The page as an item plus its comments — what the shared discussion view reads. */
    private function discussion(int $uid, int $iid, string $ob_hash, string $permission_sql): array
    {
        $rows = dbq('SELECT item.*, ' . ReactionCounts::subqueries() . "
            FROM item
            WHERE item.uid = $uid AND item.item_deleted = 0
              AND (item.id = $iid OR (item.parent = $iid AND item.verb != 'Add'"
              . item_normal($uid, 'item', ITEM_TYPE_WEBPAGE) . "))
              $permission_sql
            ORDER BY item.created ASC") ?: [];
        xchan_query($rows, true);
        $rows = fetch_post_tags($rows, true);

        $out = ['item' => null, 'comments' => []];
        foreach ($rows as $row) {
            $f = $this->formatItem($row, $ob_hash);
            if (intval($row['id']) === $iid) $out['item'] = $f;
            else $out['comments'][] = $f;
        }
        return $out;
    }

    private function createWebpage(array $owner, string $obs_hash, array $body): void
    {
        require_once 'include/items.php';

        $uid = intval($owner['channel_id']);

        $this->checkTopLevelItemLimit($uid, true);

        $title     = trim($body['title']     ?? '');
        $summary   = trim($body['summary']   ?? '');
        $content   = trim($body['body']      ?? '');
        $mimetype  = ContentTypes::validate($body['mimetype'] ?? null);
        $pagetitle = trim($body['pagetitle'] ?? '');
        $scope     = $body['scope']           ?? 'public';

        if (!$content) {
            Response::error(400, 'body is required');
        }

        [$allow_cid, $allow_gid, $deny_cid, $deny_gid, $item_private, $public_policy] =
            $this->aclFromScope($scope, $body, $owner['channel_hash']);

        $uuid = item_message_id();
        $mid  = z_root() . '/item/' . $uuid;
        $now  = datetime_convert();

        $datarray = [
            'aid'             => $owner['channel_account_id'],
            'uid'             => $uid,
            'uuid'            => $uuid,
            'mid'             => $mid,
            'parent_mid'      => $mid,
            'thr_parent'      => $mid,
            'owner_xchan'     => $owner['channel_hash'],
            'author_xchan'    => $obs_hash,
            'created'         => $now,
            'edited'          => $now,
            'commented'       => $now,
            'received'        => $now,
            'changed'         => $now,
            'verb'            => 'Create',
            'obj_type'        => 'Note',
            'item_type'       => ITEM_TYPE_WEBPAGE,
            'mimetype'        => $mimetype,
            'title'           => $title,
            'summary'         => $summary,
            'body'            => $this->expandEmbedTokens($mimetype, $content),
            'allow_cid'       => $allow_cid,
            'allow_gid'       => $allow_gid,
            'deny_cid'        => $deny_cid,
            'deny_gid'        => $deny_gid,
            // Core sets item_wall only for posts, cards and articles
            // (Zotlabs\Module\Item::post) — a webpage/block is not a wall post.
            'item_wall'       => 0,
            'item_origin'     => 1,
            'item_thread_top' => 1,
            'item_unseen'     => 0,
            'item_private'    => $item_private,
            'public_policy'   => $public_policy,
            'plink'           => $mid,
            // item_store() falls back to the literal 'contacts' when this is
            // omitted, so on a channel whose post_comments limit is anything
            // else the item was gated differently from the same item made in
            // redbasic. Core sets it on every item type.
            'comment_policy'  => map_scope(\Zotlabs\Access\PermissionLimits::Get($uid, 'post_comments')),
        ];

        $datarray += self::conversationTarget($uid, $owner['channel_hash'], $mid);

        // Register the WEBPAGE slug in iconfig (read by the page router and listing)
        \Zotlabs\Lib\IConfig::Set($datarray, 'system', 'WEBPAGE',
            ($pagetitle ? \Utsukta\SpaCore\Api\Slugs::free($uid, ITEM_TYPE_WEBPAGE, $pagetitle) : basename($mid)), true);

        $post = item_store($datarray);

        if (!$post['success']) {
            Response::error(500, 'Failed to create webpage');
        }

        $this->assignLayoutTemplate($uid, intval($post['item_id']), $body['layout_template'] ?? null);
        $this->saveExtras($uid, intval($post['item_id']), $body);

        self::summonWithApproval('wall-new', $post);

        Response::send([
            'iid'  => $post['item_id'],
            'uuid' => $uuid,
            'mid'  => $mid,
        ]);
    }

    // Assigns (or clears) the layout template a webpage uses for its right
    // sidebar. Silently ignores an id that isn't one of the owner's current
    // templates — same "stale ids are dropped, not errored" tolerance used
    // for stored widget ids elsewhere, since templates can be deleted out
    // from under a page.
    private function assignLayoutTemplate(int $uid, int $iid, $templateId): void
    {
        if (!is_string($templateId) || $templateId === '') {
            \Zotlabs\Lib\IConfig::Delete($iid, 'spa', 'layout_template');
            return;
        }

        $raw = get_pconfig($uid, 'spa', 'widget_templates', '');
        $decoded = $raw ? json_decode($raw, true) : null;
        $templates = is_array($decoded['templates'] ?? null) ? $decoded['templates'] : [];

        if (isset($templates[$templateId])) {
            \Zotlabs\Lib\IConfig::Set($iid, 'spa', 'layout_template', $templateId);
        } else {
            \Zotlabs\Lib\IConfig::Delete($iid, 'spa', 'layout_template');
        }
    }

    private function updateWebpage(int $uid, array $body, string $ownerHash): void
    {
        require_once 'include/items.php';

        $uuid      = trim($body['uuid']      ?? '');
        $content   = trim($body['body']      ?? '');
        $title     = trim($body['title']     ?? '');
        $summary   = trim($body['summary']   ?? '');
        $mimetype  = ContentTypes::validate($body['mimetype'] ?? null);
        $pagetitle = trim($body['pagetitle'] ?? '');
        $scope     = $body['scope']           ?? null;

        if (!$uuid) {
            Response::error(400, 'uuid is required');
        }
        if (!$content) {
            Response::error(400, 'body is required');
        }

        $item = q(
            "SELECT * FROM item WHERE uuid = '%s' AND uid = %d AND item_deleted = 0 LIMIT 1",
            dbesc($uuid), $uid
        );
        if (!$item) {
            Response::error(404, 'Webpage not found or permission denied');
        }

        $iid = intval($item[0]['id']);
        $now = datetime_convert();

        // updateWebpage() writes directly to the item row rather than going
        // through item_store_update(), so it must apply the same
        // z_input_filter() sanitization/permission gate core's own editor
        // applies before storing (Zotlabs/Module/Item.php $execflag
        // pattern) — otherwise a client-supplied mimetype like text/html
        // would be stored and later rendered raw (prepare_text() does no
        // sanitization at display time for text/html).
        require_once('include/text.php');
        $content = z_input_filter($this->expandEmbedTokens($mimetype, $content), $mimetype, channel_codeallowed($uid));

        if ($scope !== null) {
            [$allow_cid, $allow_gid, $deny_cid, $deny_gid, $item_private, $public_policy] =
                $this->aclFromScope($scope, $body, $ownerHash);

            q("UPDATE item
               SET body = '%s', title = '%s', summary = '%s', mimetype = '%s',
                   allow_cid = '%s', allow_gid = '%s', deny_cid = '%s', deny_gid = '%s',
                   item_private = %d, public_policy = '%s',
                   edited = '%s', changed = '%s'
               WHERE id = %d AND uid = %d",
                dbesc($content), dbesc($title), dbesc($summary), dbesc($mimetype),
                dbesc($allow_cid), dbesc($allow_gid), dbesc($deny_cid), dbesc($deny_gid),
                $item_private, dbesc($public_policy),
                dbesc($now), dbesc($now), $iid, $uid);
        } else {
            q("UPDATE item
               SET body = '%s', title = '%s', summary = '%s', mimetype = '%s',
                   edited = '%s', changed = '%s'
               WHERE id = %d AND uid = %d",
                dbesc($content), dbesc($title), dbesc($summary), dbesc($mimetype),
                dbesc($now), dbesc($now), $iid, $uid);
        }

        if ($pagetitle) {
            q("UPDATE iconfig SET v = '%s' WHERE iid = %d AND cat = 'system' AND k = 'WEBPAGE'",
                dbesc($pagetitle), $iid);
        }

        if (array_key_exists('layout_template', $body)) {
            $this->assignLayoutTemplate($uid, $iid, $body['layout_template']);
        }
        $this->saveExtras($uid, $iid, $body);

        \Zotlabs\Daemon\Master::Summon(['Notifier', 'edit_post', $iid]);

        Response::send(['success' => true]);
    }


    private function formatDetail(array $item): array
    {
        // Extract the WEBPAGE pagelink and assigned layout template from
        // iconfig (attached by fetch_post_tags / xchan_query)
        $pagelink = '';
        $layout_template = null;
        $comments = false;
        if (!empty($item['iconfig']) && is_array($item['iconfig'])) {
            foreach ($item['iconfig'] as $cfg) {
                if (($cfg['cat'] ?? '') === 'system' && ($cfg['k'] ?? '') === 'WEBPAGE') {
                    $pagelink = urldecode($cfg['v']);
                } elseif (($cfg['cat'] ?? '') === 'spa' && ($cfg['k'] ?? '') === 'layout_template') {
                    $layout_template = $cfg['v'];
                } elseif (($cfg['cat'] ?? '') === 'spa' && ($cfg['k'] ?? '') === 'comments') {
                    $comments = (bool) $cfg['v'];
                }
            }
        }

        return [
            'iid'             => intval($item['id']),
            'uuid'            => $item['uuid'],
            'mid'             => $item['mid'],
            'title'           => $item['title'],
            'summary'         => $item['summary'] ?? '',
            'body'            => ContentTypes::decode($item['body'], $item['mimetype'] ?? ''),
            'mimetype'        => $item['mimetype'],
            'slug'            => $pagelink,
            'created'         => $item['created'],
            'edited'          => $item['edited'],
            'item_private'    => intval($item['item_private']),
            'public_policy'   => $item['public_policy'] ?? '',
            'allow_cid'       => self::parseHashList($item['allow_cid'] ?? ''),
            'allow_gid'       => self::parseHashList($item['allow_gid'] ?? ''),
            'deny_cid'        => self::parseHashList($item['deny_cid']  ?? ''),
            'deny_gid'        => self::parseHashList($item['deny_gid']  ?? ''),
            'layout_template' => $layout_template,
            'categories'      => array_column(get_terms_oftype($item['term'] ?? [], TERM_CATEGORY) ?: [], 'term'),
            'comments'        => $comments,
        ];
    }

}
