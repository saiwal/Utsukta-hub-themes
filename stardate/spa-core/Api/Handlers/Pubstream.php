<?php
// packages/spa-core/php/Api/Handlers/Pubstream.php
namespace Utsukta\SpaCore\Api\Handlers;

use Zotlabs\Lib\Config;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\Concerns\FormatsItems;
use Utsukta\SpaCore\Api\Concerns\FiltersBlockedChannels;
use Utsukta\SpaCore\Api\Concerns\StreamOrdering;
use Utsukta\SpaCore\Api\Concerns\CachesRanking;

class Pubstream {

    use FormatsItems;
    use FiltersBlockedChannels;
    use CachesRanking;

    public function get(): void {
        // --- Gate 1: pubstream must be globally enabled -----------------------
        $net_firehose = ((Config::Get('system', 'disable_discover_tab', 1)) ? false : true);
        if (!$net_firehose) {
            Response::error(403, 'Public stream is disabled on this site.');
            return;
        }

        // --- Gate 2: observer restrictions (mirrors Pubstream module logic) ---
        if (observer_prohibited(true)) {
            Response::error(401, 'Authentication required.');
            return;
        }

        if (!intval(Config::Get('system', 'open_pubstream', 1))) {
            if (!get_observer_hash()) {
                Response::error(401, 'Authentication required.');
                return;
            }
        }

        // --- Parameters -------------------------------------------------------
        $page    = max(1, intval($_GET['page'] ?? 1));
        $limit   = min(30, max(1, intval($_GET['limit'] ?? 20)));
        $offset  = ($page - 1) * $limit;
        $hashtag = isset($_GET['tag']) ? trim($_GET['tag']) : '';
        $net     = isset($_GET['net']) ? escape_tags($_GET['net']) : '';

        // --- Site firehose flag -----------------------------------------------
        $site_firehose     = (intval(Config::Get('system', 'site_firehose', 0))) ? true : false;
        $site_firehose_sql = '';

        require_once('include/channel.php');
        require_once('include/security.php');
        require_once('include/conversation.php');

        $sys       = get_sys_channel();
        $sys_id    = intval($sys['channel_id']);
        $uids      = " and item.uid = {$sys_id} ";
        $abook_uids = " and abook.abook_channel = {$sys_id} ";

        $blocked          = local_channel() ? $this->blockedXchans(local_channel()) : [];
        $sql_extra        = item_permissions_sql($sys_id)
            . $this->blockedItemSql(intval(local_channel()), $blocked);
        $item_normal      = item_normal();
        $thread_top       = " and item.item_thread_top = 1 ";
        // ?order= as on /spa/network; the hub's pubstream_ordering is the default.
        // 'unthreaded' is left out: the public stream only returns thread tops.
        $order  = $_GET['order'] ?? Config::Get('system', 'pubstream_ordering', 'created');
        if ($order === 'unthreaded' || !StreamOrdering::isValid($order)) {
            $order = 'created';
        }
        $dbegin = (isset($_GET['dbegin']) && is_a_date_arg($_GET['dbegin'])) ? notags($_GET['dbegin']) : '';
        $clause = StreamOrdering::clause($order, $sys_id, $dbegin);
        if ($dbegin) {
            $sql_extra .= " and item.created >= '" . dbesc(datetime_convert(date_default_timezone_get(), '', $dbegin)) . "' ";
        }

        if ($site_firehose) {
            $site_firehose_sql = " and owner_xchan in (
                select channel_hash from channel
                where channel_system = 0 and channel_removed = 0
            ) ";
        }

        if ($hashtag) {
            $sql_extra .= protect_sprintf(term_query('item', $hashtag, TERM_HASHTAG, TERM_COMMUNITYTAG));
        }

        $net_query = $net
            ? " and xchan_network = '" . protect_sprintf(dbesc($net)) . "' "
            : '';

        // --- Fetch parent item IDs -------------------------------------------
        $parents_sql = "SELECT item.parent AS item_id FROM item
            left join abook on ( item.author_xchan = abook.abook_xchan {$abook_uids} )
            {$clause['join']}
            WHERE item.item_private = 0 {$thread_top}
            {$uids} {$site_firehose_sql}
            {$item_normal}
            and (abook.abook_blocked = 0 or abook.abook_flags is null)
            {$sql_extra} {$net_query}
            ORDER BY {$clause['order']} DESC" . StreamOrdering::tiebreak();

        // Ranked orders sort every public post before returning a page, so the
        // ordered ids are cached and later pages slice them (see Network.php).
        if (StreamOrdering::isRanked($order) && $this->rankCacheCovers($offset, $limit)) {
            $depth  = $this->rankCacheDepth();
            $ranked = $this->rankedIds(
                $this->rankCacheKey('pubstream:' . get_observer_hash(), $sys_id, $order, $_GET),
                fn() => array_column(dbq($parents_sql . " LIMIT $depth") ?: [], 'item_id')
            );
            $r = array_map(fn($id) => ['item_id' => $id], array_slice($ranked['ids'], $offset, $limit));
        } else {
            $r = dbq($parents_sql . " LIMIT {$limit} OFFSET {$offset}");
        }

        if (!$r) {
            Response::send([
                'posts'    => [],
                'page'     => $page,
                'has_more' => false,
                'meta'     => [
                    'firehose'  => $site_firehose,
                    'ordering'  => $order,
                ],
            ]);
            return;
        }

        // --- Fetch full items with xchan & tags ------------------------------
        $items = items_by_parent_ids($r);
        xchan_query($items);
        $items = fetch_post_tags($items, true);
        // Keep the parent query's order — ranked orders have no column to re-sort by.
        $pos = array_flip(array_map('intval', array_column($r, 'item_id')));
        $items = array_values(array_filter($items, fn($i) => intval($i['id']) === intval($i['parent'])));
        usort($items, fn($a, $b) => ($pos[intval($a['id'])] ?? PHP_INT_MAX) <=> ($pos[intval($b['id'])] ?? PHP_INT_MAX));

        // --- Format ----------------------------------------------------------
        $observer_xchan = get_observer_hash();
        $this->applyViewerFollowing($items, $observer_xchan);
        $posts = [];
        foreach ($items as $item) {
						if (!intval($item['item_thread_top'] ?? 0)) continue;
						$item['item_unseen'] = null; // remove unseen info from posts
            $posts[] = $this->formatItem($item , $observer_xchan);
        }

        $has_more = count($r) >= $limit;

        Response::send([
            'posts'    => $posts,
            'page'     => $page,
            'has_more' => $has_more,
            'meta'     => [
                'firehose'  => $site_firehose,
                'ordering'  => $order,
            ],
        ]);
    }
}
