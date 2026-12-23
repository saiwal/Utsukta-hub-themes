<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Concerns\EmbedsItems;
use Utsukta\SpaCore\Api\Concerns\ItemCollection;
use Utsukta\SpaCore\Api\Concerns\SetsConversationTarget;
use Utsukta\SpaCore\Api\ArticlePerms;
use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\ContentTypes;

/**
 * The Cards app. Route dispatch, the kanban board config and the card-specific
 * parts of a save; everything shared with Articles (list/detail/deck queries,
 * item formatting, ACL resolution, the edit datarray) lives in ItemCollection.
 */
class Cards
{
    use EmbedsItems;
    use ItemCollection;
    use SetsConversationTarget;

    const COLL_ITEM_TYPE    = ITEM_TYPE_CARD;
    const COLL_NAME         = 'card';
    const COLL_PLURAL       = 'cards';
    const COLL_GROUP        = 'deck';
    const COLL_GROUP_PLURAL = 'decks';

    /** The authoring tabs a card body may come from. */
    private const TEMPLATES = ['freeform', 'quote', 'definition', 'link'];

    /** The single board pre-multi-board channels stored columns for. */
    private const LEGACY_BOARD = 'kanban';

    public function get(): void
    {
        [, $profile_uid, $ob_hash, $permission_sql, $item_normal] = $this->collectionGetPreamble();

        $nick = \App::$argv[2];
        $sub  = \App::$argv[3] ?? '';

        if ($sub === 'deck') {
            $deckName = \App::$argv[4] ?? '';
            if ($deckName) {
                $this->getGroupDetail($deckName, $profile_uid, $ob_hash, $permission_sql . $item_normal, $nick);
            }
            $this->getGroupOverview($profile_uid, $permission_sql . $item_normal);
        }

        if ($sub === 'kanban') {
            $this->getKanban($profile_uid);
        }

        $identifier = $sub ?: ($_GET['uuid'] ?? '');
        if ($identifier) {
            $this->getSingle($identifier, $profile_uid, $ob_hash, $permission_sql, $nick);
        }

        $this->getList($profile_uid, $ob_hash, $permission_sql . $item_normal, $nick, [
            'can_create' => local_channel() === $profile_uid || self::isContributor($profile_uid, $ob_hash),
        ]);
    }

    /** Holds write_cards (ArticlePerms): may add cards and edit/move their own. Memoised per request. */
    private static function isContributor(int $uid, string $observer): bool
    {
        static $memo = [];
        return $observer !== '' && ($memo["$uid:$observer"] ??= perm_is_allowed($uid, $observer, ArticlePerms::CARDS));
    }

    /**
     * Card-only response key: the authoring template. It round-trips the
     * composer's tab choice and drives CardFace's back-panel variant. Bodies
     * themselves are plain core bbcode, so this can't be re-derived from them.
     */
    private function formatExtras(array $item, array $iconfig): array
    {
        $uid = intval($item['uid']);
        $ob  = get_observer_hash();
        return [
            'template' => ($iconfig['card/template'] ?? '') ?: 'freeform',
            // Edit, delete and move on the board: the owner any card, a
            // contributor their own (Cards::contributorPost).
            'can_edit' => intval($item['item_thread_top']) === 1 && (local_channel() === $uid
                || ($ob && $ob === $item['author_xchan'] && self::isContributor($uid, $ob))),
        ];
    }

    /**
     * Backlinks: the channel's own items that embed this card.
     *
     * Read from the embed index (iconfig cat 'spa', key 'embeds'), which the
     * save paths write from the stored body — see EmbedsItems::
     * setEmbedIconfig() for the format and for why it is keyed on the mid
     * rather than on the block's link (a link carries a slug and changes when
     * the card is renamed).
     *
     * This used to be a LIKE '%message_id=…%' over every row with the card
     * owner's uid — which is everything ever *delivered* to the channel, not
     * just its own posts — so opening one card read tens of thousands of
     * mediumtext bodies and pinned a CPU for seconds on a real hub. The join
     * below is driven by iconfig's `k` index, so only rows that actually are
     * embeds are touched.
     *
     * Nothing was backfilled: an embed written before the index existed shows
     * up once its host item is next saved, and not before.
     *
     * item_thread_top = 1 keeps comments out (they can carry embeds too, and
     * did under the old query as well, which matched on item.id = item.parent).
     *
     * item_permissions_sql (from the GET preamble) plus item_normal_search()
     * gate the list: a visitor never sees a mention they could not open, and
     * nobody sees one that is unpublished, delayed, hidden or moderated.
     * item_normal_search() rather than item_normal() because a mention may be
     * an article, a card or an ordinary post, and item_normal() pins a single
     * item_type.
     *
     * Scoped to the card owner's own channel, so a mention from another local
     * channel doesn't show — cross-channel needs a per-uid
     * item_permissions_sql pass, which is a different query, not a wider WHERE.
     */
    private function afterSingle(array &$root, int $profile_uid, string $permission_sql, string $nick): void
    {
        $root['mentioned_in'] = [];

        $mid = $root['mid'] ?? '';
        if (!$mid) {
            return;
        }

        $rows = dbq("SELECT item.id, item.uuid, item.title, item.created, item.plink, item.item_type,
                (SELECT v FROM iconfig sl WHERE sl.iid = item.id AND sl.cat = 'system'
                    AND sl.k IN ('" . item_type_to_namespace(ITEM_TYPE_ARTICLE) . "','"
                               . item_type_to_namespace(ITEM_TYPE_CARD) . "') LIMIT 1) AS slug
            FROM iconfig e
            INNER JOIN item ON item.id = e.iid
            WHERE " . self::embedMatchSql($mid, 'e') . "
            AND item.uid = " . intval($profile_uid) . "
            AND item.item_thread_top = 1
            AND item.uuid != '" . dbesc($root['uuid']) . "'
            " . item_normal_search() . "
            $permission_sql
            ORDER BY item.created DESC
            LIMIT 50");

        $root['mentioned_in'] = array_map(function ($m) use ($nick) {
            $type = intval($m['item_type']);
            $path = $type === ITEM_TYPE_ARTICLE ? 'articles' : ($type === ITEM_TYPE_CARD ? 'cards' : '');

            return [
                'uuid'      => $m['uuid'],
                'title'     => Response::decodeEntities($m['title']),
                'created'   => $m['created'],
                'item_type' => $type,
                'view_url'  => $path
                    ? z_root() . '/' . $path . '/' . $nick . '/' . ($m['slug'] ? urldecode($m['slug']) : $m['uuid'])
                    : ($m['plink'] ?: z_root() . '/display/' . $m['uuid']),
            ];
        }, $rows ?: []);
    }

    // -------------------------------------------------------------------------
    // GET /spa/cards/:nick/kanban -> { enabled, boards: [{ name, columns }] }
    //
    // A board IS a category: its cards are the ones carrying `name` as a
    // category term, and its columns are their decks. Board config only — the
    // cards come from the ordinary card list (?cat=<board>), which is already
    // permission-filtered, so a visitor sees the columns but only the cards
    // they may see. Board and column names are public metadata, same as the
    // deck names in the deck overview.
    // -------------------------------------------------------------------------

    private function getKanban(int $profile_uid): never
    {
        $raw = get_pconfig($profile_uid, 'spa', 'kanban_boards', '');
        $boards = $this->normalizeBoards($raw ? (json_decode($raw, true) ?? []) : []);

        if (!$boards) {
            // Pre-multi-board channels stored one column list and no board list.
            // Read it as the legacy board rather than migrating anything. With
            // no columns either there is nothing to show: a channel that has
            // never configured a board gets none, and the SPA offers to create
            // one instead of inventing an empty "kanban" board.
            $legacy = get_pconfig($profile_uid, 'spa', 'kanban_columns', '');
            $legacy = $legacy ? (json_decode($legacy, true) ?? []) : [];
            if ($legacy) {
                $boards = $this->normalizeBoards([[
                    'name'    => self::LEGACY_BOARD,
                    'columns' => $legacy,
                ]]);
            }
        }

        Response::send([
            'enabled' => intval(get_pconfig($profile_uid, 'spa', 'kanban')) === 1,
            'boards'  => $boards,
        ]);
    }

    /** Drops anything malformed and de-duplicates by board name. */
    private function normalizeBoards(array $raw): array
    {
        $boards = [];
        $seen   = [];
        foreach ($raw as $b) {
            if (!is_array($b)) continue;
            $name = is_string($b['name'] ?? null) ? notags(trim($b['name'])) : '';
            if ($name === '' || in_array($name, $seen, true)) continue;
            $seen[] = $name;

            $columns = [];
            foreach ((array) ($b['columns'] ?? []) as $c) {
                if (!is_string($c)) continue;
                $c = notags(trim($c));
                if ($c !== '' && !in_array($c, $columns, true)) $columns[] = $c;
            }
            $boards[] = ['name' => $name, 'columns' => $columns];
        }
        return $boards;
    }

    // -------------------------------------------------------------------------
    // POST /spa/cards/:nick
    // Body (JSON): { title, summary, body, slug, category, mimetype, post_id?,
    //                deck?, deck_order?, template?,
    //                contact_allow?, group_allow?, contact_deny?, group_deny?, public_policy? }
    // post_id present → edit existing card via item_store_update
    // post_id absent  → create new card via item_store
    // Deck and board management actions dispatch via argv[3].
    // -------------------------------------------------------------------------

    public function post(): void
    {
        // Anyone but the owner can only be a contributor: their own, narrower path.
        $target = channelx_by_nick(\App::$argv[2] ?? '');
        if ($target && local_channel() !== intval($target['channel_id'])) {
            $this->contributorPost($target);
        }

        [$uid, , $channel, $input] = $this->collectionPostPreamble();
        \Utsukta\SpaCore\Api\Live::cardsChanged($uid);

        $action = \App::$argv[3] ?? '';
        if ($action === 'deck-rename') {
            $this->renameGroup($uid, $input);
        }
        if ($action === 'deck-reorder') {
            $this->reorderGroup($uid, $input);
        }
        if ($action === 'deck-move') {
            $this->moveCard($uid, $input);
        }
        if ($action === 'kanban-boards') {
            $this->saveKanbanBoards($uid, $input);
        }
        if ($action === 'board-rename') {
            $this->renameBoard($uid, $input);
        }

        $this->save($uid, $channel, $input, null);
    }

    /**
     * POST /spa/cards/:nick from someone who isn't the owner — a local or
     * OpenWebAuth visitor holding write_cards. They add cards (published at
     * once, author = them, owner = the channel, the channel's default
     * audience) and edit or move (deck-move) their own; boards, decks and
     * everyone else's cards stay the owner's. Delete goes through
     * /spa/item/:mid/delete, which already lets an author drop their item.
     */
    private function contributorPost(array $channel): never
    {
        require_once 'include/items.php';
        require_once 'include/security.php';
        $observer = Auth::requireLoggedInJson();
        $uid      = intval($channel['channel_id']);
        $input    = Auth::$parsedBody;
        if (!self::isContributor($uid, $observer)) {
            Response::error(403, 'Permission denied');
        }

        $action = \App::$argv[3] ?? '';
        // One of the observer's own cards, by 'uuid' or 'id'.
        $own = fn(string $col, string $v) => q("SELECT * FROM item WHERE $col = '%s' AND uid = %d AND item_type = %d
            AND item_deleted = 0 AND author_xchan = '%s' LIMIT 1", dbesc($v), $uid, ITEM_TYPE_CARD, dbesc($observer));

        if ($action === 'deck-move') {
            if (!$own('uuid', (string) ($input['uuid'] ?? ''))) {
                Response::error(403, 'Permission denied');
            }
            \Utsukta\SpaCore\Api\Live::cardsChanged($uid);
            $this->moveCard($uid, $input);
        }
        if ($action !== '') {
            Response::error(403, 'Permission denied');
        }

        $orig = null;
        if (!empty($input['post_id'])) {
            $orig = $own('id', (string) intval($input['post_id']));
            if (!$orig) {
                Response::error(403, 'Permission denied');
            }
            $orig = $orig[0];
        }
        \Utsukta\SpaCore\Api\Live::cardsChanged($uid);
        $this->save($uid, $channel, $input, $observer, $orig);
    }

    /**
     * Create or edit a card. $contributor null = the owner, with every field;
     * otherwise their hash, and the card keeps the channel's say over its
     * audience (the original's ACL on an edit, the channel default on a
     * create), its slug and its file attachments (those live in the
     * owner's cloud, which a contributor can't upload to).
     */
    private function save(int $uid, array $channel, array $input, ?string $contributor, ?array $orig = null): never
    {
        $body     = trim($input['body']     ?? '');
        $title    = escape_tags(trim($input['title']    ?? ''));
        $summary  = escape_tags(trim($input['summary']  ?? ''));
        $slug     = $contributor ? '' : trim($input['slug'] ?? '');
        $category = trim($input['category'] ?? '');
        // Presence is authoritative (same convention as Item.php's editItem):
        // key absent = keep the card's stored categories, '' = clear them.
        $catsGiven = array_key_exists('category', $input);
        $mimetype = ContentTypes::validate($input['mimetype'] ?? null);
        $post_id  = intval($input['post_id'] ?? 0);
        $deck      = trim($input['deck'] ?? '');
        $deckOrder = isset($input['deck_order']) ? intval($input['deck_order']) : null;
        $template  = trim($input['template'] ?? '');

        if (!$body) {
            Response::error(400, 'Body is required');
        }
        if (!in_array($template, self::TEMPLATES, true)) {
            $template = 'freeform';
        }
        if ($slug) {
            $slug = str_replace('/', '-', strtolower(\URLify::transliterate($slug)));
        }

        // ── Resolve ACL (same for create and edit) ──────────────────────────────
        if (!$contributor) {
            $acl = $this->aclFromComposerInput($input, $channel['channel_hash']);
        } elseif ($orig) {
            $acl = [$orig['allow_cid'], $orig['allow_gid'], $orig['deny_cid'], $orig['deny_gid'],
                intval($orig['item_private']), $orig['public_policy']];
        } else {
            // The channel's default audience, as core gives a non-post item made
            // by someone else (Module/Item.php: AccessList($channel), no policy).
            $al  = new \Zotlabs\Access\AccessList($channel);
            $g   = $al->get();
            $acl = [$g['allow_cid'], $g['allow_gid'], $g['deny_cid'], $g['deny_gid'], $al->is_private() ? 1 : 0, ''];
        }
        [$allow_cid, $allow_gid, $deny_cid, $deny_gid, $item_private, $public_policy] = $acl;

        $attachments = $contributor ? [] : $this->extractAttachments($uid, $channel, $mimetype, $body, $acl);

        $body = $this->expandEmbedTokens($mimetype, $body);

        $post_tags = $category ? $this->categoryTerms($uid, $channel, $category) : [];

        // ── Edit existing card ────────────────────────────────────────────────
        if ($post_id) {
            $datarray = $this->buildEditDatarray($post_id, $uid, [
                'title'    => $title,
                'summary'  => $summary,
                'body'     => $body,
                'mimetype' => $mimetype,
            ], $post_tags, $catsGiven, $acl);

            $datarray['attach'] = $attachments;

            if ($slug) {
                $this->setSlugIconfig($datarray, $slug);
            }
            $this->setGroupIconfig($datarray, $uid, $deck, $deckOrder);
            \Zotlabs\Lib\IConfig::Set($datarray, 'card', 'template', $template);

            $result = item_store_update($datarray);

            if (!$result['success']) {
                logger('Cards::post update error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
                Response::error(500, 'Failed to update card');
            }

            \Zotlabs\Daemon\Master::Summon(['Notifier', 'edit_post', $post_id]);

            Response::send(['uuid' => $datarray['uuid'], 'iid' => $post_id]);
        }

        // ── Create new card ───────────────────────────────────────────────────
        $uuid = item_message_id();
        $mid  = z_root() . '/item/' . $uuid;
        $now  = datetime_convert();

        $datarray = [
            'aid'             => intval($channel['channel_account_id']),
            'uid'             => $uid,
            'uuid'            => $uuid,
            'mid'             => $mid,
            'parent_mid'      => $mid,
            'thr_parent'      => $mid,
            'owner_xchan'     => $channel['channel_hash'],
            'author_xchan'    => $contributor ?: $channel['channel_hash'],
            'created'         => $now,
            'edited'          => $now,
            'commented'       => $now,
            'received'        => $now,
            'changed'         => $now,
            'verb'            => 'Create',
            // 'Note', as core stores a card (its obj_type comes from
            // $_POST['obj_type'], which its card composer never sets). 'Card' is
            // not an ActivityStreams type, so it federated as something no
            // receiver maps.
            'obj_type'        => 'Note',
            'item_type'       => ITEM_TYPE_CARD,
            'item_thread_top' => 1,
            'item_origin'     => 1,
            'item_wall'       => 1,
            'item_private'    => $item_private,
            'mimetype'        => $mimetype,
            'title'           => $title,
            'summary'         => $summary,
            'body'            => $body,
            'allow_cid'       => $allow_cid,
            'allow_gid'       => $allow_gid,
            'deny_cid'        => $deny_cid,
            'deny_gid'        => $deny_gid,
            'public_policy'   => $public_policy,
            'plink'           => $mid,
            'term'            => array_merge($post_tags, $this->hashtagTerms($uid, $mimetype, $body)),
            'attach'          => $attachments,
            'item_unseen'     => 0,
            // item_store() falls back to the literal 'contacts' when this is
            // omitted, so on a channel whose post_comments limit is anything
            // else the item was gated differently from the same item made in
            // redbasic. Core sets it on every item type.
            'comment_policy'  => map_scope(\Zotlabs\Access\PermissionLimits::Get($uid, 'post_comments')),
        ];

        $datarray += self::conversationTarget($uid, $channel['channel_hash'], $mid);

        if ($slug) {
            $this->setSlugIconfig($datarray, \Utsukta\SpaCore\Api\Slugs::free($uid, self::COLL_ITEM_TYPE, $slug));
        }
        if ($deck) {
            $this->setGroupIconfig($datarray, $uid, $deck, $deckOrder);
        }
        \Zotlabs\Lib\IConfig::Set($datarray, 'card', 'template', $template);
        $this->setEmbedIconfig($datarray, $body);

        $result = item_store($datarray);

        if (!$result || !$result['success']) {
            logger('Cards::post create error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
            Response::error(500, 'Failed to create card');
        }

        self::summonWithApproval('wall-new', $result);

        Response::send([
            'uuid' => $result['item']['uuid'] ?? $uuid,
            'iid'  => intval($result['item_id']),
        ], [], 201);
    }

    /**
     * Move one card to a deck (kanban: to a column), or out of every deck when
     * $deck is ''. Deliberately not the full card POST above: that wants a
     * whole card payload and runs item_store_update() — a term rebuild, a
     * notifier summon and a fresh edited timestamp — for what is two iconfig
     * rows. A drag is not an edit of the card.
     */
    private function moveCard(int $uid, array $input): never
    {
        $uuid  = trim($input['uuid'] ?? '');
        $deck  = trim($input['deck'] ?? '');
        $order = intval($input['order'] ?? 0);

        if (!$uuid) {
            Response::error(400, 'uuid is required');
        }

        $r = dbq("SELECT id FROM item
            WHERE uid = " . intval($uid) . "
            AND uuid = '" . dbesc($uuid) . "'
            AND item_type = " . ITEM_TYPE_CARD . " LIMIT 1");
        if (!$r) {
            Response::error(404, 'Card not found');
        }

        $iid = intval($r[0]['id']);
        $this->setGroupIconfig($iid, $uid, $deck, $order);

        Response::send(['uuid' => $uuid, 'deck' => $deck, 'order' => $order]);
    }

    /**
     * Rename a board = retag its cards, since a board IS a category. The
     * board list itself is rewritten by the client's following kanban-boards
     * save; this only touches the term rows, and only on cards.
     */
    private function renameBoard(int $uid, array $input): never
    {
        $from = trim($input['from'] ?? '');
        $to   = trim($input['to']   ?? '');

        if (!$from || !$to) {
            Response::error(400, 'from and to are required');
        }

        $channel = channelx_by_n($uid);
        $url = channel_url($channel) . '?cat=' . urlencode($to);

        q("UPDATE term SET term = '%s', url = '%s'
            WHERE uid = %d AND otype = %d AND ttype = %d AND term = '%s'
            AND oid IN (SELECT id FROM item WHERE uid = %d AND item_type = %d)",
            dbesc($to), dbesc($url), intval($uid), intval(TERM_OBJ_POST),
            intval(TERM_CATEGORY), dbesc($from), intval($uid), intval(ITEM_TYPE_CARD)
        );

        Response::send(['name' => $to]);
    }

    /** The channel's boards and their ordered columns (pconfig spa/kanban_boards). */
    private function saveKanbanBoards(int $uid, array $input): never
    {
        $raw = $input['boards'] ?? null;
        if (!is_array($raw)) {
            Response::error(400, 'boards must be an array');
        }

        $boards = $this->normalizeBoards($raw);
        set_pconfig($uid, 'spa', 'kanban_boards', json_encode($boards));

        Response::send(['boards' => $boards]);
    }
}
