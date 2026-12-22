<?php
namespace Utsukta\SpaCore\Api\Handlers;

require_once('include/items.php');

use App;
use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Concerns\SetsConversationTarget;
use Utsukta\SpaCore\Api\Response;

/**
 * Scheduled (delayed-publish) posts — items stored with item_delayed = 1 by
 * the composer's "publish at" field. Daemon\Cron publishes them when their
 * created date arrives; until then they are invisible to all item_normal
 * queries, so this handler is the only way to see or manage them.
 */
class Scheduled
{
    use SetsConversationTarget;

    // GET  /spa/scheduled           → list the local channel's pending posts
    // POST /spa/scheduled/publish   → { uuid } publish immediately
    // POST /spa/scheduled/delete    → { uuid } cancel (delete) a pending post

    public function get(): void
    {
        Auth::requireLocalGet();
        $uid = local_channel();

        // item_delayed has no index; without the created bound the optimizer can
        // pick the bare `created` index and crawl the whole table. Delayed posts
        // are future-dated, so a created floor (1 day of cron slack) lets the
        // (uid, created) index cut the scan to a handful of rows.
        $rows = q(
            "SELECT id, uuid, mid, title, body, created, item_private FROM item
             WHERE uid = %d AND created > '%s'
               AND item_delayed = 1 AND item_deleted = 0
             ORDER BY created ASC LIMIT 100",
            intval($uid),
            dbesc(datetime_convert('UTC', 'UTC', 'now - 1 day'))
        );

        Response::send(array_map(fn($r) => [
            'iid'     => intval($r['id']),
            'uuid'    => $r['uuid'],
            'mid'     => $r['mid'],
            'title'   => Response::decodeEntities($r['title']),
            'body'    => $r['body'],
            'created' => $r['created'],
            // item_private = 2 is a DM (same test FormatsItems uses for the
            // direct_message flag) — the queue mixes posts and DMs, and a
            // pending DM should not read as a pending public post.
            'dm'      => intval($r['item_private']) === 2,
        ], $rows ?: []));
    }

    public function post(): void
    {
        $uid = Auth::requireLocalJson();
        $action = App::$argv[2] ?? '';
        $uuid = trim(Auth::$parsedBody['uuid'] ?? '');

        if (!$uuid) {
            Response::error(400, 'uuid required');
        }

        $rows = q(
            "SELECT * FROM item
             WHERE uid = %d AND uuid = '%s' AND item_delayed = 1 AND item_deleted = 0
             LIMIT 1",
            intval($uid),
            dbesc($uuid)
        );
        if (!$rows) {
            Response::error(404, 'Scheduled post not found');
        }

        switch ($action) {
            case 'publish':
                // Mirror Daemon\Cron's delayed-publish step, but also pull the
                // publish date forward — the item was slated for the future and
                // would otherwise sort ahead of newer posts. Straight SQL:
                // item_store_update() ignores these columns in its input.
                $now = datetime_convert();
                q("UPDATE item SET created = '%s', edited = '%s', commented = '%s', received = '%s', changed = '%s'
                   WHERE id = %d",
                    dbesc($now), dbesc($now), dbesc($now), dbesc($now), dbesc($now),
                    intval($rows[0]['id'])
                );
                // "Disable comments" closes them at the publish time.
                $closed = $rows[0]['comments_closed'] === $rows[0]['created'] ? $now : $rows[0]['comments_closed'];
                xchan_query($rows);
                $items = fetch_post_tags($rows);
                $item = $items[0];
                $item['item_delayed'] = 0;
                $item['edited'] = $now;
                $item['comments_closed'] = $closed;
                $post = item_store_update($item);
                if (empty($post['success'])) {
                    Response::error(500, 'Publish failed');
                }
                self::summonWithApproval('wall-new', $post);
                Response::send(['published' => true]);
                break;

            case 'delete':
                // Never delivered anywhere yet — a plain local drop suffices
                drop_item(intval($rows[0]['id']));
                Response::send(['deleted' => true]);
                break;

            default:
                Response::error(400, 'Unknown action');
        }
    }
}
