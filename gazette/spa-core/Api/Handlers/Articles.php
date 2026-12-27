<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\ArticleCollab;
use Utsukta\SpaCore\Api\ArticlePerms;
use Utsukta\SpaCore\Api\ArticleReview;
use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Concerns\ItemCollection;
use Utsukta\SpaCore\Api\Concerns\SetsConversationTarget;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\ContentTypes;

/**
 * The Articles app. Route dispatch and the article-specific parts of a save;
 * everything shared with Cards (list/detail/series queries, item formatting,
 * ACL resolution, the edit datarray) lives in ItemCollection.
 */
class Articles
{
    use ItemCollection;
    use SetsConversationTarget;

    const COLL_ITEM_TYPE    = ITEM_TYPE_ARTICLE;
    const COLL_NAME         = 'article';
    const COLL_PLURAL       = 'articles';
    const COLL_GROUP        = 'series';
    const COLL_GROUP_PLURAL = 'series';

    public function get(): void
    {
        [, $profile_uid, $ob_hash, $permission_sql, $item_normal] = $this->collectionGetPreamble();

        $nick = \App::$argv[2];
        $sub  = \App::$argv[3] ?? '';

        if ($sub === 'series') {
            $seriesName = \App::$argv[4] ?? '';
            if ($seriesName) {
                $this->getGroupDetail($seriesName, $profile_uid, $ob_hash, $permission_sql . $item_normal, $nick);
            }
            $this->getGroupOverview($profile_uid, $permission_sql . $item_normal);
        }

        if ($sub === 'history') {
            $this->getHistory($profile_uid, $ob_hash, \App::$argv[4] ?? '');
        }

        // Held articles (under review, or declined) also show to their author,
        // and the ones under review to the reviewers, whatever their audience:
        // the owner named those people. getSingle() still applies mayViewHeld().
        $isOwner  = local_channel() === $profile_uid;
        $canWrite = $ob_hash && !$isOwner && perm_is_allowed($profile_uid, $ob_hash, ArticlePerms::PERM);
        $held     = '';
        if ($ob_hash && !$isOwner) {
            // The article row only: a held *comment* (core moderation) stays hidden.
            $held = "(item.author_xchan = '" . dbesc($ob_hash) . "' AND item.item_blocked IN ("
                . intval(ITEM_MODERATED) . ", " . intval(ITEM_BLOCKED) . "))";
            if (ArticleReview::isReviewer($profile_uid, $ob_hash)) {
                $held .= " OR item.item_blocked = " . intval(ITEM_MODERATED);
            }
            $held = " OR (item.item_thread_top = 1 AND item.item_type = " . intval(ITEM_TYPE_ARTICLE) . " AND ($held))";
        }
        $orHeld = fn(string $sql) => $held ? " AND ((1 = 1 $sql)$held) " : $sql;

        $identifier = $sub ?: ($_GET['uuid'] ?? '');
        if ($identifier) {
            $this->getSingle($identifier, $profile_uid, $ob_hash, $orHeld($permission_sql), $nick);
        }

        $visible = $orHeld($permission_sql . $item_normal);
        $this->getList($profile_uid, $ob_hash, $visible, $nick, ['can_create' => $isOwner || $canWrite]);
    }

    /** Article-only response keys: the translation group and the chosen language. */
    private function formatExtras(array $item, array $iconfig): array
    {
        return [
            'lang'              => $item['lang'] ?? '',
            'translation_group' => $iconfig['article/translation_group'] ?? null,
            // The byline's co-authors: everyone besides the owner who saved a version.
            // ponytail: one xchan query per article that has any; batch per page if lists get slow.
            'authors'           => ArticleCollab::people(ArticleCollab::hashList($iconfig['article/authors'] ?? null)),
            // A contributor's article (author ≠ owner): awaiting the owner's
            // approval, and the channel it appears in, for "in <channel>".
            'pending'           => intval($item['item_blocked']) === ITEM_MODERATED,
            'declined'          => intval($item['item_blocked']) === ITEM_BLOCKED,
        ] + ($item['author_xchan'] !== $item['owner_xchan'] && !empty($item['owner']) ? ['owner' => [
            'name'    => Response::decodeEntities($item['owner']['xchan_name'] ?? ''),
            'address' => $item['owner']['xchan_addr'] ?? '',
            'url'     => $item['owner']['xchan_url'] ?? '',
            'hash'    => $item['owner']['xchan_hash'] ?? '',
            'photo'   => ['src' => $item['owner']['xchan_photo_m'] ?? ''],
        ]] : []);
    }

    /** Siblings sharing this article's translation group. */
    private function afterSingle(array &$root, int $profile_uid, string $permission_sql, string $nick): void
    {
        // Co-authoring (authors come with every item, formatExtras): whether
        // this observer may edit, and (for the owner's composer) the editor list.
        $row = q("SELECT id, uid, author_xchan FROM item WHERE id = %d LIMIT 1", intval($root['iid']));
        $observer = get_observer_hash();
        $root['can_edit'] = $row ? ArticleCollab::canEdit($row[0], $observer) : false;
        $root['editors']  = local_channel() === $profile_uid
            ? ArticleCollab::people(ArticleCollab::hashList(ArticleCollab::iconfig(intval($root['iid']), 'editors')))
            : [];
        $root['editor_groups'] = local_channel() === $profile_uid
            ? ArticleCollab::groups($profile_uid, ArticleCollab::hashList(ArticleCollab::iconfig(intval($root['iid']), 'editor_groups')))
            : [];

        // A contributor's article: its review, for the author and the reviewers.
        $root['review'] = $row ? $this->reviewPayload($row[0], $profile_uid, $observer, $root) : null;

        $root['translations'] = [];

        if (empty($root['translation_group'])) {
            return;
        }

        $group_safe = dbesc($root['translation_group']);
        $siblings = dbq("SELECT item.uuid, item.title, item.lang,
                (SELECT v FROM iconfig sl WHERE sl.iid = item.id AND sl.cat = 'system'
                    AND sl.k = '" . item_type_to_namespace(ITEM_TYPE_ARTICLE) . "' LIMIT 1) AS slug
            FROM item
            INNER JOIN iconfig tg ON tg.iid = item.id AND tg.cat = 'article'
                AND tg.k = 'translation_group' AND tg.v = '$group_safe'
            WHERE item.uid = $profile_uid
            AND item.uuid != '" . dbesc($root['uuid']) . "'
            AND item.item_deleted = 0
            $permission_sql");

        $root['translations'] = array_map(fn($s) => [
            'uuid'     => $s['uuid'],
            'lang'     => $s['lang'],
            'title'    => Response::decodeEntities($s['title']),
            'view_url' => z_root() . '/articles/' . $nick . '/' . ($s['slug'] ? urldecode($s['slug']) : $s['uuid']),
        ], $siblings ?: []);
    }

    // -------------------------------------------------------------------------
    // POST /spa/articles/:nick
    // Body (JSON): { title, summary, body, slug, category, mimetype, lang, post_id?,
    //                series?, series_order?, translation_of?,
    //                contact_allow?, group_allow?, contact_deny?, group_deny?, public_policy? }
    // post_id present → edit existing article via item_store_update
    // post_id absent  → create new article via item_store
    // translation_of (create-only) → link the new article to the source article's
    // translation group. Series management actions dispatch via argv[3].
    // -------------------------------------------------------------------------

    public function post(): void
    {
        if ((\App::$argv[3] ?? '') === 'review') {
            $this->review();
        }
        // Anyone but the owner can only be an editor: their own, narrower path.
        $target = channelx_by_nick(\App::$argv[2] ?? '');
        if ($target && local_channel() !== intval($target['channel_id'])) {
            $this->editorPost($target);
        }

        [$uid, , $channel, $input] = $this->collectionPostPreamble();

        $action = \App::$argv[3] ?? '';
        if ($action === 'restore') {
            $this->restore($this->editableArticle($uid, $input, $channel['channel_hash']), $input, $channel['channel_hash']);
        }
        if ($action === 'series-rename') {
            $this->renameGroup($uid, $input);
        }
        if ($action === 'series-reorder') {
            $this->reorderGroup($uid, $input);
        }

        $body     = trim($input['body']     ?? '');
        $title    = escape_tags(trim($input['title']    ?? ''));
        $summary  = escape_tags(trim($input['summary']  ?? ''));
        $slug     = trim($input['slug']     ?? '');
        $category = trim($input['category'] ?? '');
        // Presence is authoritative (same convention as Item.php's editItem):
        // key absent = keep the article's stored categories, '' = clear them.
        $catsGiven = array_key_exists('category', $input);
        $mimetype = ContentTypes::validate($input['mimetype'] ?? null);
        $post_id  = intval($input['post_id'] ?? 0);
        $lang     = trim($input['lang']     ?? '');
        $series   = trim($input['series']   ?? '');
        $seriesOrder    = isset($input['series_order']) ? intval($input['series_order']) : null;
        $translationOf  = trim($input['translation_of'] ?? '');
        // Publishing controls — create-only, mirroring PostComposer/Item.php.
        // The edit branch below ignores them, so editing an article never
        // disturbs its stored expires/item_delayed/item_nocomment.
        $expire     = trim($input['expire']  ?? '');
        $createdRaw = trim($input['created'] ?? '');
        $nocomment  = !empty($input['nocomment']) ? 1 : 0;

        if (!$body) {
            Response::error(400, 'Body is required');
        }
        if (!$lang) {
            Response::error(400, 'Language is required');
        }
        if ($slug) {
            $slug = str_replace('/', '-', strtolower(\URLify::transliterate($slug)));
        }

        // ── Resolve ACL (same for create and edit) ──────────────────────────────
        $acl = $this->aclFromComposerInput($input, $channel['channel_hash']);
        [$allow_cid, $allow_gid, $deny_cid, $deny_gid, $item_private, $public_policy] = $acl;

        $attachments = $this->extractAttachments($uid, $channel, $mimetype, $body, $acl);
        $body        = $this->expandEmbedTokens($mimetype, $body);
        $post_tags   = $category ? $this->categoryTerms($uid, $channel, $category) : [];

        // ── Edit existing article ─────────────────────────────────────────────
        if ($post_id) {
            $orig = q("SELECT * FROM item WHERE id = %d AND uid = %d AND item_type = %d LIMIT 1",
                intval($post_id), intval($uid), ITEM_TYPE_ARTICLE);
            $body = $orig ? $this->publishableBody($orig[0], $body) : $body;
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
            $this->setGroupIconfig($datarray, $uid, $series, $seriesOrder);
            $this->setEditors($datarray, $input, $channel['channel_hash'], intval($channel['channel_id']));

            $result = item_store_update($datarray);

            if (!$result['success']) {
                logger('Articles::post update error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
                Response::error(500, 'Failed to update article');
            }

            // item_store_update() re-detects language from the body and would
            // clobber a manual choice — apply it as a direct write afterward.
            q("UPDATE item SET lang = '%s' WHERE id = %d AND uid = %d",
                dbesc($lang), intval($post_id), intval($uid));

            if ($orig && intval($orig[0]['item_blocked']) === 0) {
                \Zotlabs\Daemon\Master::Summon(['Notifier', 'edit_post', $post_id]);
            }
            if ($orig) {
                ArticleCollab::record($orig[0], $datarray, $channel['channel_hash']);
            }

            Response::send(['uuid' => $datarray['uuid'], 'iid' => $post_id]);
        }

        // ── Create new article ────────────────────────────────────────────────
        $uuid = item_message_id();
        $mid  = z_root() . '/item/' . $uuid;
        $now  = datetime_convert();

        // Delayed publish ("time travel post", core feature delayed_posting):
        // a future created date stores the item with item_delayed = 1, which
        // hides it from all item_normal queries. Daemon\Cron flips the flag and
        // summons the Notifier once the publish time arrives — its query
        // (Cron.php: "where item_delayed = 1") is item_type-agnostic, so it
        // picks up articles exactly as it does posts.
        $created = $now;
        $delayed = 0;
        if ($createdRaw) {
            $ts = datetime_convert(date_default_timezone_get(), 'UTC', $createdRaw);
            if ($ts > $now) {
                $created = $ts;
                $delayed = 1;
            }
        }

        $translationGroup = $translationOf
            ? $this->resolveTranslationGroup($uid, $translationOf, $lang)
            : null;

        $datarray = $this->newArticleDatarray($channel, $channel['channel_hash'], $uuid, $created, $acl, [
            'item_delayed'    => $delayed,
            'item_nocomment'  => $nocomment,
            'mimetype'        => $mimetype,
            'title'           => $title,
            'summary'         => $summary,
            'body'            => $body,
            'term'            => array_merge($post_tags, $this->hashtagTerms($uid, $mimetype, $body)),
            'attach'          => $attachments,
        ]);

        // Core closes comments from the moment of publication when nocomment
        // is set (comments_closed = created); otherwise item_store leaves the
        // column at the DB null date (comments stay open).
        if ($nocomment) {
            $datarray['comments_closed'] = $created;
        }

        if ($expire) {
            $exp = datetime_convert(date_default_timezone_get(), 'UTC', $expire);
            if ($exp > $now) {
                $datarray['expires'] = $exp;
            }
        }

        if ($slug) {
            $this->setSlugIconfig($datarray, \Utsukta\SpaCore\Api\Slugs::free($uid, self::COLL_ITEM_TYPE, $slug));
        }
        if ($series) {
            $this->setGroupIconfig($datarray, $uid, $series, $seriesOrder);
        }
        if ($translationGroup) {
            \Zotlabs\Lib\IConfig::Set($datarray, 'article', 'translation_group', $translationGroup);
        }
        $this->setEmbedIconfig($datarray, $body);
        $this->setEditors($datarray, $input, $channel['channel_hash'], intval($channel['channel_id']));

        $result = item_store($datarray);

        if (!$result || !$result['success']) {
            logger('Articles::post create error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
            Response::error(500, 'Failed to create article');
        }

        // item_store() re-detects language from the body and would clobber a
        // manual choice — apply it as a direct write afterward.
        q("UPDATE item SET lang = '%s' WHERE id = %d AND uid = %d",
            dbesc($lang), intval($result['item_id']), intval($uid));

        // Delayed articles are delivered by Daemon\Cron at publish time, which
        // summons the Notifier itself — summoning here too would federate the
        // article immediately and defeat the schedule.
        if (!$delayed) {
            self::summonWithApproval('wall-new', $result);
        }

        Response::send([
            'uuid' => $result['item']['uuid'] ?? $uuid,
            'iid'  => intval($result['item_id']),
        ], [], 201);
    }

    /** The datarray of a new article on $channel by $author (the owner, or a contributor). */
    private function newArticleDatarray(array $channel, string $author, string $uuid, string $created, array $acl, array $f): array
    {
        [$allow_cid, $allow_gid, $deny_cid, $deny_gid, $item_private, $public_policy] = $acl;
        $uid = intval($channel['channel_id']);
        $mid = z_root() . '/item/' . $uuid;
        $now = datetime_convert();

        return $f + [
            'aid'             => intval($channel['channel_account_id']),
            'uid'             => $uid,
            'uuid'            => $uuid,
            'mid'             => $mid,
            'parent_mid'      => $mid,
            'thr_parent'      => $mid,
            'owner_xchan'     => $channel['channel_hash'],
            'author_xchan'    => $author,
            'created'         => $created,
            'edited'          => $now,
            'commented'       => $now,
            'received'        => $now,
            'changed'         => $now,
            'verb'            => 'Create',
            // 'Note', as core stores an article — see the note in Cards.php.
            'obj_type'        => 'Note',
            'item_type'       => ITEM_TYPE_ARTICLE,
            'item_thread_top' => 1,
            'item_origin'     => 1,
            'item_wall'       => 1,
            'item_private'    => $item_private,
            'allow_cid'       => $allow_cid,
            'allow_gid'       => $allow_gid,
            'deny_cid'        => $deny_cid,
            'deny_gid'        => $deny_gid,
            'public_policy'   => $public_policy,
            'plink'           => $mid,
            'item_unseen'     => 0,
            // item_store() falls back to the literal 'contacts' when this is
            // omitted, so on a channel whose post_comments limit is anything
            // else the item was gated differently from the same item made in
            // redbasic. Core sets it on every item type.
            'comment_policy'  => map_scope(\Zotlabs\Access\PermissionLimits::Get($uid, 'post_comments')),
        ] + self::conversationTarget($uid, $channel['channel_hash'], $mid);
    }

    // ── Contributors ─────────────────────────────────────────────────────────
    // Anyone the owner grants write_articles (ArticlePerms; core's
    // /article_edit uses write_pages) may start an article. It is stored with them as author_xchan and held
    // as ITEM_MODERATED until the owner approves it in the Moderate queue
    // (Moderate::approve publishes it). Docs: 4-features/article-coauthoring.md.

    /** POST /spa/articles/:nick with no post_id from someone other than the owner. */
    private function contributorCreate(array $channel, string $observer, array $input): never
    {
        $uid = intval($channel['channel_id']);
        if (!perm_is_allowed($uid, $observer, ArticlePerms::PERM)) {
            Response::error(403, 'Permission denied');
        }
        $body = trim($input['body'] ?? '');
        if (!$body) {
            Response::error(400, 'Body is required');
        }
        $mimetype = ContentTypes::validate($input['mimetype'] ?? null);

        // The channel's default audience, as core gives a non-post item made
        // by someone else (Module/Item.php: AccessList($channel), no policy).
        $acl = new \Zotlabs\Access\AccessList($channel);
        $g   = $acl->get();

        $datarray = $this->newArticleDatarray($channel, $observer, item_message_id(), datetime_convert(), [
            $g['allow_cid'], $g['allow_gid'], $g['deny_cid'], $g['deny_gid'], $acl->is_private() ? 1 : 0, '',
        ], [
            'item_blocked' => ITEM_MODERATED,
            'mimetype'     => $mimetype,
            'title'        => escape_tags(trim($input['title'] ?? '')),
            'summary'      => escape_tags(trim($input['summary'] ?? '')),
            'body'         => $this->expandEmbedTokens($mimetype, $body),
        ]);
        $datarray['term'] = $this->hashtagTerms($uid, $mimetype, $datarray['body']);
        $this->setEmbedIconfig($datarray, $datarray['body']);

        // item_store() skips the collection Add for a moderated item, and
        // nothing is delivered until the owner approves.
        $result = item_store($datarray);
        if (!$result || !$result['success']) {
            logger('Articles::contributorCreate error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
            Response::error(500, 'Failed to create article');
        }
        ArticleReview::add($uid, $datarray['uuid'], $observer, 'submitted');
        ArticleReview::notifyReviewers($datarray, $observer, t('%1$s submitted %2$s for review'));
        Response::send(['uuid' => $datarray['uuid'], 'iid' => intval($result['item_id']), 'pending' => true], [], 201);
    }

    // ── Review ───────────────────────────────────────────────────────────────

    /** A held article is visible to its owner, its author and the reviewers (ItemCollection::getSingle). */
    private function mayViewHeld(array $item, int $profile_uid, string $ob_hash): bool
    {
        return local_channel() === $profile_uid || ($ob_hash && $item['author_xchan'] === $ob_hash)
            || (intval($item['item_blocked']) === ITEM_MODERATED && ArticleReview::isReviewer($profile_uid, $ob_hash));
    }

    /** The single-article `review` key, or null when there's none or it isn't the observer's to see. */
    private function reviewPayload(array $row, int $uid, string $observer, array $root): ?array
    {
        $log = ArticleReview::log($uid, $root['uuid']);
        if (!$log || !$observer) {
            return null;
        }
        $isAuthor   = $observer === $row['author_xchan'];
        $isReviewer = ArticleReview::isReviewer($uid, $observer);
        if (!$isAuthor && !$isReviewer) {
            return null;
        }
        $state = ArticleReview::state($log);
        $open  = !empty($root['pending']);
        // Answers written in the review thread from a stream join the log (as comments: the state is unaffected).
        $log = array_merge($log, ArticleReview::threadReplies($uid, $root['uuid']));
        usort($log, fn($a, $b) => strcmp($a['at'], $b['at']));
        $people = [];
        foreach (ArticleCollab::people(array_values(array_unique(array_column($log, 'by')))) as $p) {
            $people[$p['hash']] = $p;
        }
        return [
            'state'         => $state,
            'can_review'    => $isReviewer && $open,
            // Approving and declining are the owner's alone.
            'can_decide'    => $open && $observer === (channelx_by_n($uid)['channel_hash'] ?? ''),
            // After a decline too, while they may still submit to the channel.
            'can_resubmit'  => $isAuthor && (($open && $state === 'changes')
                || (!empty($root['declined']) && perm_is_allowed($uid, $observer, ArticlePerms::PERM))),
            'can_comment'   => $open,
            'is_author'     => $isAuthor,
            'log'           => array_map(fn($e) => [
                'at'     => $e['at'],
                'by'     => $people[$e['by']] ?? ['hash' => $e['by'], 'name' => ''],
                'action' => $e['action'],
                'text'   => $e['text'] ?? '',
                'anchor' => $e['anchor'] ?? null,
                'quote'  => $e['quote'] ?? null,
                'thread' => !empty($e['thread']),
            ], $log),
        ];
    }

    /**
     * POST /spa/articles/:nick/review { uuid, action, text?, anchor?, quote?, nth? }
     * — the author or a reviewer acts on a held article: comment (either;
     * `quote` + `nth` starts a thread on those words, `anchor` replies in
     * one; `changes` takes them too), resolve (either, `anchor`), changes (reviewers),
     * approve / decline (the owner only), resubmit (the author, after changes were asked or a decline).
     */
    private function review(): never
    {
        require_once 'include/items.php';
        $observer = Auth::requireLoggedInJson();
        $input    = Auth::$parsedBody;
        $channel  = channelx_by_nick(\App::$argv[2] ?? '');
        if (!$channel) {
            Response::error(404, 'Channel not found');
        }
        $uid = intval($channel['channel_id']);
        $r = q("SELECT * FROM item WHERE uuid = '%s' AND uid = %d AND item_type = %d AND item_deleted = 0 LIMIT 1",
            dbesc((string) ($input['uuid'] ?? '')), $uid, ITEM_TYPE_ARTICLE);
        if (!$r) {
            Response::error(404, 'Article not found');
        }
        $item       = $r[0];
        $action     = (string) ($input['action'] ?? '');
        $text       = trim((string) ($input['text'] ?? ''));
        $isAuthor   = $observer === $item['author_xchan'] && $item['author_xchan'] !== $item['owner_xchan'];
        $isReviewer = ArticleReview::isReviewer($uid, $observer);
        $open       = intval($item['item_blocked']) === ITEM_MODERATED;
        $declined   = intval($item['item_blocked']) === ITEM_BLOCKED;
        $state      = ArticleReview::state(ArticleReview::log($uid, $item['uuid']));

        $log    = ArticleReview::log($uid, $item['uuid']);
        $anchor = (string) ($input['anchor'] ?? '');
        $quote  = trim((string) ($input['quote'] ?? ''));
        $known  = $anchor !== '' && in_array($anchor, array_column($log, 'anchor'), true);
        $allowed = match ($action) {
            'comment'                        => $open && ($isAuthor || $isReviewer) && $text !== ''
                                                && ($anchor === '' || $known),
            'resolve'                        => $open && ($isAuthor || $isReviewer) && $known,
            'changes'                        => $open && $isReviewer && ($anchor === '' || $known),
            'approve', 'decline'             => $open && $observer === $channel['channel_hash'],
            'resubmit'                       => $isAuthor && (($open && $state === 'changes')
                || ($declined && perm_is_allowed($uid, $observer, ArticlePerms::PERM))),
            default                          => false,
        };
        if (!$allowed) {
            Response::error(403, 'Permission denied');
        }

        $extra = [];
        if (in_array($action, ['comment', 'changes'], true) && $quote !== '') {
            // A new thread on those words: mark them in the text first.
            if (mb_strlen($quote) < 2 || mb_strlen($quote) > 500 || str_contains($quote, "\n")) {
                Response::error(400, 'Select a few words within one paragraph');
            }
            $anchor = ArticleReview::anchor($item, $quote, max(0, intval($input['nth'] ?? 0)));
            if ($anchor === '') {
                Response::error(409, 'Those words could not be found in the text (formatted, or already commented on)');
            }
            $extra = ['anchor' => $anchor, 'quote' => $quote];
        } elseif ($anchor !== '') {
            $extra = ['anchor' => $anchor];
        }

        // A comment on words of the text says which, in the thread.
        $q    = $extra['quote'] ?? ($anchor !== '' ? (array_column(array_filter($log, fn($e) => !empty($e['quote'])), 'quote', 'anchor')[$anchor] ?? '') : '');
        $said = $q !== '' ? '“' . $q . '”' . "\n\n" . $text : $text;

        match ($action) {
            'resolve'  => ArticleReview::add($uid, $item['uuid'], $observer, 'resolved', '', $extra),
            'approve'  => ArticleReview::approve($item, $observer, $text),
            'decline'  => ArticleReview::decline($item, $observer, $text),
            'changes'  => [ArticleReview::add($uid, $item['uuid'], $observer, 'changes', $text, $extra),
                           ArticleReview::notifyAuthor($item, $observer, t('%1$s requested changes to %2$s'), $said)],
            'resubmit' => ArticleReview::resubmit($item, $observer, $text),
            'comment'  => [ArticleReview::add($uid, $item['uuid'], $observer, 'comment', $text, $extra),
                           $isAuthor
                               ? ArticleReview::notifyReviewers($item, $observer, t('%1$s commented on the review of %2$s'), $said)
                               : ArticleReview::notifyAuthor($item, $observer, t('%1$s commented on the review of %2$s'), $said)],
        };
        Response::send(['state' => ArticleReview::state(ArticleReview::log($uid, $item['uuid'])), 'anchor' => $extra['anchor'] ?? null]);
    }

    /** Publish a contributor's article the owner approved (Moderate). */
    public static function publishApproved(int $id): void
    {
        $r = q("SELECT * FROM item WHERE id = %d LIMIT 1", $id);
        if (!$r) {
            return;
        }
        xchan_query($r);
        $r = fetch_post_tags($r);
        // What item_store() would have done had it not been held back.
        self::summonWithApproval('wall-new', addToCollectionAndSync(['success' => true, 'item_id' => $id, 'item' => $r[0]]));
    }

    // ── Co-authoring ─────────────────────────────────────────────────────────
    // Editors change title, summary and body only. Everything else — the ACL,
    // slug, series, language, categories, editor list, publishing — stays the
    // owner's. Docs: src/docs/dev/en/4-features/article-coauthoring.md.

    /** The owner's editor list and editor groups, from the save body. Absent = keep the stored one. */
    private function setEditors(array &$datarray, array $input, string $ownerHash, int $uid): void
    {
        foreach (['editors', 'editor_groups'] as $k) {
            if (!array_key_exists($k, $input)) {
                continue;
            }
            $list = $k === 'editors'
                ? ArticleCollab::cleanEditors((array) $input[$k], $ownerHash)
                : ArticleCollab::cleanGroups((array) $input[$k], $uid);
            if ($list) {
                \Zotlabs\Lib\IConfig::Set($datarray, 'article', $k, json_encode($list));
            } else {
                \Zotlabs\Lib\IConfig::Delete($datarray, 'article', $k);
            }
        }
    }

    /** POST /spa/articles/:nick (save) or /restore from someone other than the owner. */
    private function editorPost(array $channel): never
    {
        require_once 'include/items.php';
        $observer = Auth::requireLoggedInJson();
        $input    = Auth::$parsedBody;
        if ((\App::$argv[3] ?? '') === '' && empty($input['post_id']) && empty($input['uuid'])) {
            $this->contributorCreate($channel, $observer, $input);
        }
        $orig     = $this->editableArticle(intval($channel['channel_id']), $input, $observer);

        match (\App::$argv[3] ?? '') {
            ''        => null,
            'restore' => $this->restore($orig, $input, $observer),
            default   => Response::error(403, 'Permission denied'),
        };

        $body = trim($input['body'] ?? '');
        if (!$body) {
            Response::error(400, 'Body is required');
        }
        $this->saveText($orig, [
            'title'    => escape_tags(trim($input['title'] ?? '')),
            'summary'  => escape_tags(trim($input['summary'] ?? '')),
            'body'     => $body,
            // The format is the owner's: an editor's body is saved as the article's.
            'mimetype' => $orig['mimetype'],
        ], $observer);
    }

    /** The article named by post_id (or uuid), if $observer may edit it; otherwise a 403/404. */
    private function editableArticle(int $uid, array $input, string $observer): array
    {
        $r = !empty($input['post_id'])
            ? q("SELECT * FROM item WHERE id = %d AND uid = %d AND item_type = %d AND item_deleted = 0 LIMIT 1",
                intval($input['post_id']), $uid, ITEM_TYPE_ARTICLE)
            : q("SELECT * FROM item WHERE uuid = '%s' AND uid = %d AND item_type = %d AND item_deleted = 0 LIMIT 1",
                dbesc((string) ($input['uuid'] ?? '')), $uid, ITEM_TYPE_ARTICLE);
        if (!$r) {
            Response::error(404, 'Article not found');
        }
        if (!ArticleCollab::canEdit($r[0], $observer)) {
            Response::error(403, 'Permission denied');
        }
        return $r[0];
    }

    /**
     * The body as it may be stored: review anchors belong to a held article
     * only, but an old revision, or an editor left open across the approval,
     * can bring them back. Only a contributor's article ever had any.
     */
    private function publishableBody(array $orig, string $body): string
    {
        return intval($orig['item_blocked']) === 0 && $orig['author_xchan'] !== $orig['owner_xchan']
            ? ArticleReview::stripMarkers($body) : $body;
    }

    /** Store new text on an article, keeping everything else as it is; record it. */
    private function saveText(array $orig, array $f, string $by): never
    {
        $acl = [$orig['allow_cid'], $orig['allow_gid'], $orig['deny_cid'], $orig['deny_gid'],
            intval($orig['item_private']), $orig['public_policy']];
        $f['body'] = $this->expandEmbedTokens($f['mimetype'], $this->publishableBody($orig, $f['body']));
        $datarray  = $this->buildEditDatarray(intval($orig['id']), intval($orig['uid']), $f, [], false, $acl);
        ArticleCollab::addAuthor($datarray, $by);

        $result = item_store_update($datarray);
        if (!$result['success']) {
            logger('Articles::saveText error: ' . ($result['message'] ?? ''), LOGGER_DEBUG);
            Response::error(500, 'Failed to update article');
        }
        // As the owner's save: item_store_update() re-detects the language.
        q("UPDATE item SET lang = '%s' WHERE id = %d", dbesc($orig['lang']), intval($orig['id']));
        // A submission awaiting approval isn't out yet: nothing to update.
        if (intval($orig['item_blocked']) === 0) {
            \Zotlabs\Daemon\Master::Summon(['Notifier', 'edit_post', intval($orig['id'])]);
        }
        $changed = ArticleCollab::record($orig, $datarray, $by);
        if ($changed && intval($orig['item_blocked']) === 0 && $by === $orig['author_xchan'] && $by !== $orig['owner_xchan']) {
            ArticleReview::noticeLiveEdit($datarray, $by);
        }

        Response::send(['uuid' => $orig['uuid'], 'iid' => intval($orig['id'])]);
    }

    /** POST /spa/articles/:nick/restore { uuid, at }: save a past revision as the current text. */
    private function restore(array $orig, array $input, string $by): never
    {
        $at = (string) ($input['at'] ?? '');
        foreach (ArticleCollab::history(intval($orig['uid']), $orig['uuid']) as $v) {
            if ($v['at'] === $at) {
                $this->saveText($orig, [
                    'title'    => $v['title'],
                    'summary'  => $v['summary'],
                    'body'     => $v['body'],
                    'mimetype' => $v['mimetype'],
                ], $by);
            }
        }
        Response::error(404, 'Revision not found');
    }

    /** GET /spa/articles/:nick/history/:uuid — the revisions, newest first, for whoever may edit. */
    private function getHistory(int $uid, string $observer, string $uuid): never
    {
        $r = q("SELECT * FROM item WHERE uuid = '%s' AND uid = %d AND item_type = %d AND item_deleted = 0 LIMIT 1",
            dbesc($uuid), $uid, ITEM_TYPE_ARTICLE);
        if (!$r) {
            Response::error(404, 'Article not found');
        }
        if (!ArticleCollab::canEdit($r[0], $observer)) {
            Response::error(403, 'Permission denied');
        }
        $h = array_reverse(ArticleCollab::history($uid, $uuid));
        $people = [];
        foreach (ArticleCollab::people(array_values(array_unique(array_column($h, 'by')))) as $p) {
            $people[$p['hash']] = $p;
        }
        Response::send(['revisions' => array_map(fn($v) => [
            'at'       => $v['at'],
            'by'       => $people[$v['by']] ?? ['hash' => $v['by'], 'name' => ''],
            'title'    => Response::decodeEntities($v['title']),
            'summary'  => Response::decodeEntities($v['summary']),
            'body'     => $v['body'],
            'mimetype' => $v['mimetype'],
        ], $h)]);
    }

    /**
     * A new translation of an existing article shares a group id (the source
     * article's own uuid) so siblings can be looked up later. Backfills the
     * group onto the source when it doesn't have one yet, and refuses a second
     * translation into a language the group already covers.
     */
    private function resolveTranslationGroup(int $uid, string $translationOf, string $lang): string
    {
        $src = dbq("SELECT id, uuid FROM item
            WHERE uid = " . intval($uid) . "
            AND uuid = '" . dbesc($translationOf) . "'
            AND item_type = " . ITEM_TYPE_ARTICLE . "
            AND item_deleted = 0 LIMIT 1");

        if (!$src) {
            Response::error(404, 'Source article not found');
        }

        $srcId = intval($src[0]['id']);

        $existingGroup = dbq("SELECT v FROM iconfig
            WHERE iid = $srcId AND cat = 'article' AND k = 'translation_group' LIMIT 1");
        $translationGroup = $existingGroup ? $existingGroup[0]['v'] : $src[0]['uuid'];

        if (!$existingGroup) {
            \Zotlabs\Lib\IConfig::Set($srcId, 'article', 'translation_group', $translationGroup);
        }

        $dupeLang = dbq("SELECT item.lang FROM item
            INNER JOIN iconfig tg ON tg.iid = item.id AND tg.cat = 'article'
                AND tg.k = 'translation_group' AND tg.v = '" . dbesc($translationGroup) . "'
            WHERE item.uid = " . intval($uid) . " AND item.lang = '" . dbesc($lang) . "'
            AND item.item_deleted = 0 LIMIT 1");
        if ($dupeLang) {
            Response::error(400, 'This language already has a translation in this group');
        }

        return $translationGroup;
    }
}
