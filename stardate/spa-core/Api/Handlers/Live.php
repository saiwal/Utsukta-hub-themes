<?php
namespace Utsukta\SpaCore\Api\Handlers;

use App;
use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Live as LiveLayer;
use Utsukta\SpaCore\Api\Response;
use Zotlabs\Lib\Config;

/**
 * POST /spa/live/token      — a client asks to join topics; gets a signed token
 *                             for the ones it may join, or data: null when the
 *                             hub has no live layer (the client keeps polling).
 * POST /spa/live/heartbeat  — the sidecar checks in (signed, no session).
 * POST /spa/live/seed       — the sidecar opens a co-editing room: the doc's
 *                             current source (signed, no session).
 *
 * Protocol: src/docs/dev/en/3-data/live-protocol.md.
 */
class Live
{
    private const MAX_TOPICS = 50;

    public function post(): void
    {
        match (App::$argv[2] ?? '') {
            'token'     => $this->token(),
            'heartbeat' => $this->heartbeat(),
            'seed'      => $this->seed(),
            default     => Response::error(404, 'Unknown live endpoint'),
        };
    }

    private function token(): void
    {
        // Any logged-in observer: remote (OWA) visitors may join the rooms and
        // docs they could read through the PHP endpoints anyway.
        $observer = Auth::requireLoggedInJson();
        if (!LiveLayer::available())
            Response::send(null);
        // A session that outlived a site/channel block mints nothing more.
        if (!self::observerAllowed($observer, self::xchanUrls([$observer])[$observer] ?? ''))
            Response::error(403, 'Blocked');

        $want = Auth::$parsedBody['topics'] ?? [];
        if (!is_array($want) || count($want) > self::MAX_TOPICS)
            Response::error(400, 'topics must be an array of at most ' . self::MAX_TOPICS);

        $granted = $write = [];
        foreach (array_unique(array_filter($want, 'is_string')) as $t) {
            $a = self::access($t, $observer);
            if ($a !== '')
                $granted[] = $t;
            if ($a === 'w')
                $write[] = $t;
        }

        Response::send([
            'url'      => LiveLayer::publicUrl(),
            'v'        => LiveLayer::V,
            'token'    => LiveLayer::mint($observer, $granted, $write),
            'topics'   => $granted,
            // The doc topics this observer may edit (the others are read-only).
            'write'    => $write,
            'features' => LiveLayer::features(),
        ]);
    }

    /** May this observer receive events for $topic? The same checks the PHP endpoints make. */
    public static function allowed(string $topic, string $observer): bool
    {
        return self::access($topic, $observer) !== '';
    }

    /** 'w' (may edit: `doc:` topics), 'r' (may receive) or '' (refused). */
    public static function access(string $topic, string $observer): string
    {
        [$kind, $id] = array_pad(explode(':', $topic, 2), 2, '');
        if ($kind === 'doc')
            return self::docAccess($id, $observer);
        return self::eventAccess($kind, $id, $observer) ? 'r' : '';
    }

    private static function eventAccess(string $kind, string $id, string $observer): bool
    {
        switch ($kind) {
            case 'user':
                // A local channel's own DMs and notifications. A visitor's live
                // on their home hub, so remote observers never get one.
                $channel = local_channel() ? App::get_channel() : null;
                return $channel && $id !== '' && $id === $channel['channel_hash'];

            case 'cards':
                // A channel's kanban boards: whoever may read its cards. Ids-only
                // "something changed"; the refetch applies the card ACLs.
                if (!in_array('collab', LiveLayer::features(), true))
                    return false;
                $ch = $id !== '' ? channelx_by_nick($id) : null;
                return $ch && perm_is_allowed(intval($ch['channel_id']), $observer, 'view_pages');

            case 'room':
                return ctype_digit($id) && self::roomAllowed(intval($id), $observer);

            // Stream nudges (Live::streamEvents): ids-only "something new"; the
            // refetch through /spa/* applies the item ACLs.
            case 'channel':
                // As Channel.php: view_stream on the channel.
                if (!in_array('stream', LiveLayer::features(), true))
                    return false;
                $ch = $id !== '' ? channelx_by_nick($id) : null;
                return $ch && perm_is_allowed(intval($ch['channel_id']), $observer, 'view_stream');

            case 'thread':
                return in_array('stream', LiveLayer::features(), true) && self::threadAllowed(self::b64u($id), $observer);

            case 'pub':
                // As Pubstream.php's gates (the token endpoint already wants an observer).
                return $id === '' && in_array('stream', LiveLayer::features(), true)
                    && !Config::Get('system', 'disable_discover_tab', 1)
                    && !observer_prohibited(true);

            default:
                return false;
        }
    }

    // ── Co-editing docs: `doc:<type>:<ref>` ────────────────────────────────
    //   doc:wiki:<nick>:<wiki resource_id>:<base64url of the page's URL name>
    //   doc:note:<base64url of the note's mid>
    //   doc:article:<base64url of the article's mid>
    //   doc:file:<nick>:<base64url of an .excalidraw file's display path>
    // The same permission checks as the endpoints that read and save them.

    private static function docAccess(string $id, string $observer): string
    {
        // Admin → Live can switch co-editing off on its own.
        if (!in_array('collab', LiveLayer::features(), true))
            return '';
        $d = self::resolveDoc($id);
        if (!$d)
            return '';
        if ($d['type'] === 'note')
            return local_channel() === $d['uid'] ? 'w' : '';
        if ($d['type'] === 'article')
            // As Articles' save: the owner and the editors they named. Readers
            // never join: the shared draft is unpublished text.
            return \Utsukta\SpaCore\Api\ArticleCollab::canEdit($d['row'], $observer) ? 'w' : '';
        if ($d['type'] === 'file') {
            // As /cloud: view_storage + the file's own ACL to read; overwriting
            // it (core's DAV put) needs only write_storage.
            if (!perm_is_allowed($d['uid'], $observer, 'view_storage'))
                return '';
            require_once 'include/security.php';
            $sql = permissions_sql($d['uid'], $observer, 'attach');
            if (!q("SELECT id FROM attach WHERE id = %d $sql LIMIT 1", intval($d['row']['id'])))
                return '';
            return perm_is_allowed($d['uid'], $observer, 'write_storage') ? 'w' : 'r';
        }
        // wiki: as Handlers/Wiki — view_wiki, then the wiki's own read/write.
        if (!perm_is_allowed($d['uid'], $observer, 'view_wiki'))
            return '';
        $perms = \NativeWiki::get_permissions($d['rid'], $d['uid'], $observer);
        return empty($perms['read']) ? '' : (empty($perms['write']) ? 'r' : 'w');
    }

    /** A doc ref → what it names (not yet whether it exists), or null if malformed. */
    private static function resolveDoc(string $id): ?array
    {
        [$type, $ref] = array_pad(explode(':', $id, 2), 2, '');
        if ($type === 'note') {
            $mid = self::b64u($ref);
            $r = $mid === '' ? null : q("SELECT id, uid, body, mimetype FROM item WHERE mid = '%s'
                    AND item_type = %d AND item_deleted = 0 LIMIT 1", dbesc($mid), intval(ITEM_TYPE_CUSTOM));
            return $r ? ['type' => 'note', 'uid' => intval($r[0]['uid']), 'row' => $r[0]] : null;
        }
        if ($type === 'article') {
            $mid = self::b64u($ref);
            $r = $mid === '' ? null : q("SELECT * FROM item WHERE mid = '%s'
                    AND item_type = %d AND item_deleted = 0 LIMIT 1", dbesc($mid), intval(ITEM_TYPE_ARTICLE));
            return $r ? ['type' => 'article', 'uid' => intval($r[0]['uid']), 'row' => $r[0]] : null;
        }
        if ($type === 'file') {
            // An Excalidraw scene in a channel's cloud, by its display path.
            [$nick, $path] = array_pad(explode(':', $ref, 2), 2, '');
            $path = self::b64u($path);
            if ($nick === '' || !preg_match('/\.excalidraw$/i', $path))
                return null;
            $owner = channelx_by_nick($nick);
            $r = $owner ? q("SELECT id, content, os_storage FROM attach WHERE uid = %d AND display_path = '%s'
                    AND is_dir = 0 LIMIT 1", intval($owner['channel_id']), dbesc($path)) : null;
            return $r ? ['type' => 'file', 'uid' => intval($owner['channel_id']), 'owner' => $owner, 'row' => $r[0]] : null;
        }
        if ($type === 'wiki') {
            [$nick, $rid, $page] = array_pad(explode(':', $ref, 3), 3, '');
            $page = self::b64u($page);
            if ($nick === '' || !preg_match('/^[\w-]+$/', $rid) || $page === '')
                return null;
            if (!file_exists('addon/wiki/Lib/NativeWiki.php'))
                return null;
            require_once 'addon/wiki/Lib/NativeWiki.php';
            require_once 'addon/wiki/Lib/NativeWikiPage.php';
            $owner = channelx_by_nick($nick);
            return $owner ? ['type' => 'wiki', 'uid' => intval($owner['channel_id']), 'owner' => $owner,
                'rid' => $rid, 'page' => \NativeWiki::name_decode($page)] : null;
        }
        return null;
    }

    private static function b64u(string $s): string
    {
        $d = base64_decode(strtr($s, '-_', '+/'), true);
        return is_string($d) ? $d : '';
    }

    /** The doc's current source, as its editor loads it; null when it doesn't exist. */
    public static function docSource(string $topic): ?string
    {
        if (!str_starts_with($topic, 'doc:'))
            return null;
        $d = self::resolveDoc(substr($topic, 4));
        if (!$d)
            return null;
        if ($d['type'] === 'note' || $d['type'] === 'article')
            // As Handlers/Notes and Articles serve `body` to the composer.
            return \Utsukta\SpaCore\Api\ContentTypes::decode($d['row']['body'], $d['row']['mimetype'] ?? '');
        if ($d['type'] === 'file') {
            // The scene file as stored (Files::downloadFile's two storage kinds).
            $c = dbunescbin($d['row']['content']);
            if (!intval($d['row']['os_storage']))
                return $c;
            $f = str_contains($c, 'store') ? $c : 'store/' . $d['owner']['channel_address'] . '/' . $c;
            $t = is_file($f) ? file_get_contents($f) : false;
            return $t === false ? null : $t;
        }
        $owner = $d['owner'];
        $meta  = \NativeWiki::get_wiki($owner['channel_id'], $owner['channel_hash'], $d['rid']);
        $src   = Wiki::pageSource([
            'channel_id'    => $owner['channel_id'],
            'observer_hash' => $owner['channel_hash'],
            'resource_id'   => $d['rid'],
            'pageUrlName'   => $d['page'],
        ], ['typelock' => $meta['typelock'] ?? '']);
        return $src['raw'] ?? null;
    }

    /** The sidecar opens a room. Signed like the heartbeat; the token already checked the joiner. */
    private function seed(): void
    {
        $raw = Auth::rawBody();
        if (!LiveLayer::verify($raw, (string) ($_SERVER['HTTP_X_LIVE_SIG'] ?? '')))
            Response::error(403, 'Bad signature');
        $body = json_decode($raw, true) ?: [];
        if (abs(time() - intval($body['ts'] ?? 0)) > 60)
            Response::error(403, 'Stale request');
        $text = self::docSource((string) ($body['topic'] ?? ''));
        if ($text === null)
            Response::error(404, 'No such document');
        Response::send(['text' => $text]);
    }

    /**
     * A thread the observer can read, as Display.php decides: their own copy,
     * the wall copy behind its owner's view_stream + item ACL, or any public copy.
     */
    private static function threadAllowed(string $mid, string $observer): bool
    {
        if ($mid === '')
            return false;
        if (local_channel() && q("SELECT id FROM item WHERE mid = '%s' AND uid = %d AND item_deleted = 0 LIMIT 1",
                dbesc($mid), intval(local_channel())))
            return true;
        $w = q("SELECT uid FROM item WHERE mid = '%s' AND item_wall = 1 AND item_deleted = 0 LIMIT 1", dbesc($mid));
        if ($w && perm_is_allowed(intval($w[0]['uid']), $observer, 'view_stream')) {
            require_once 'include/security.php';
            $sql = item_permissions_sql(intval($w[0]['uid']), $observer);
            if (q("SELECT id FROM item WHERE mid = '%s' AND uid = %d $sql LIMIT 1", dbesc($mid), intval($w[0]['uid'])))
                return true;
        }
        return (bool) q("SELECT id FROM item WHERE mid = '%s' AND item_private = 0 AND allow_cid = ''
                AND allow_gid = '' AND deny_cid = '' AND deny_gid = '' AND item_deleted = 0 LIMIT 1", dbesc($mid));
    }

    // As Chat.php: the owner grants the observer 'chat', and the room's own ACL lets them in.
    private static function roomAllowed(int $roomId, string $observer): bool
    {
        $r = q("SELECT cr_uid FROM chatroom WHERE cr_id = %d LIMIT 1", intval($roomId));
        if (!$r)
            return false;
        $uid = intval($r[0]['cr_uid']);
        if (!perm_is_allowed($uid, $observer, 'chat'))
            return false;

        require_once('include/security.php');
        $sql_extra = permissions_sql($uid);
        return (bool) q("SELECT cr_id FROM chatroom WHERE cr_id = %d AND cr_uid = %d $sql_extra LIMIT 1",
            intval($roomId), intval($uid));
    }

    private function heartbeat(): void
    {
        $raw = Auth::rawBody();
        if (!LiveLayer::verify($raw, (string) ($_SERVER['HTTP_X_LIVE_SIG'] ?? '')))
            Response::error(403, 'Bad signature');

        $body = json_decode($raw, true) ?: [];
        if (abs(time() - intval($body['ts'] ?? 0)) > 60)
            Response::error(403, 'Stale heartbeat');

        // Recorded even while the admin switch is off, so Admin → Live can say
        // "the sidecar is running" before it's turned on.
        Config::Set('spa', 'live_seen', time());
        Config::Set('spa', 'live_conns', max(0, intval($body['conns'] ?? 0)));

        // Sockets per observer → per hub for Admin → Live, and the observers
        // blocked since they connected, whose sockets the sidecar then closes.
        $subs = is_array($body['subs'] ?? null) ? $body['subs'] : [];
        $urls = self::xchanUrls(array_map('strval', array_keys($subs)));
        $hubs = $drop = [];
        foreach ($subs as $sub => $n) {
            $sub = (string) $sub;
            $url = $urls[$sub] ?? '';
            if (!self::observerAllowed($sub, $url))
                $drop[] = $sub;
            $host = $url !== '' ? (parse_url($url, PHP_URL_HOST) ?: $url) : '';
            $hubs[$host] ??= ['host' => $host, 'url' => $url !== '' ? (parse_url($url, PHP_URL_SCHEME) ?: 'https') . "://$host" : '',
                'observers' => 0, 'conns' => 0];
            $hubs[$host]['observers']++;
            $hubs[$host]['conns'] += max(0, intval($n));
        }
        usort($hubs, fn($a, $b) => $b['conns'] <=> $a['conns']);
        Config::Set('spa', 'live_hubs', $hubs);

        if (is_array($body['rooms'] ?? null))
            self::syncPresence($body['rooms']);

        Response::send(['ok' => true, 'enabled' => LiveLayer::enabled(), 'drop' => $drop]);
    }

    /**
     * Chat presence from the sidecar: `rooms` is {<cr_id>: {<xchan>: "online"|"away"}},
     * the observers whose open room window said `{here: true}`. Diffed against the
     * last beat (config spa.live_here): gone → their chatpresence rows go (a closed
     * tab or a dead phone, which pagehide never reports); here → cp_last touched,
     * cp_status set, row re-added if a leave or the cron removed it. A room that
     * changed gets a `presence` event. Only observers who said `here` are ever
     * touched: classic /chatsvc users and pollers keep core's own expiry.
     * ponytail: leaves land within one beat (≤30s); a dedicated /spa/live/left if that's too slow.
     */
    public static function syncPresence(array $rooms): void
    {
        $prev = Config::Get('spa', 'live_here');
        $prev = is_array($prev) ? $prev : [];
        $now = [];
        foreach ($rooms as $room => $members) {
            if (intval($room) > 0 && is_array($members))
                foreach ($members as $xchan => $status)
                    $now[intval($room)][(string) $xchan] = $status === 'away' ? 'away' : 'online';
        }

        $changed = [];
        foreach ($prev as $room => $members) {
            foreach ($members as $xchan => $_) {
                if (isset($now[$room][$xchan]))
                    continue;
                q("DELETE FROM chatpresence WHERE cp_room = %d AND cp_xchan = '%s'", intval($room), dbesc($xchan));
                ChatFed::clearThrottle(intval($room), (string) $xchan);
                $changed[$room] = true;
            }
        }
        foreach ($now as $room => $members) {
            foreach ($members as $xchan => $status) {
                $row = q("SELECT cp_status FROM chatpresence WHERE cp_room = %d AND cp_xchan = '%s' LIMIT 1",
                    intval($room), dbesc($xchan));
                if (!$row) {
                    // No Chatroom::enter(): its ACL check reads the session observer,
                    // and a heartbeat has none. The room: token already ran roomAllowed().
                    // From chatroom, so a room deleted since gets no orphan row.
                    q("INSERT INTO chatpresence (cp_room, cp_xchan, cp_last, cp_status, cp_client)
                       SELECT cr_id, '%s', '%s', '%s', '' FROM chatroom WHERE cr_id = %d",
                        dbesc($xchan), dbesc(datetime_convert()), dbesc($status), intval($room));
                    $changed[$room] = true;
                    continue;
                }
                q("UPDATE chatpresence SET cp_last = '%s', cp_status = '%s' WHERE cp_room = %d AND cp_xchan = '%s'",
                    dbesc(datetime_convert()), dbesc($status), intval($room), dbesc($xchan));
                if ($row[0]['cp_status'] !== $status)
                    $changed[$room] = true;
            }
        }

        Config::Set('spa', 'live_here', $now);
        foreach (array_keys($changed) as $room)
            LiveLayer::publish("room:$room", 'presence');
    }

    /** Observer hash → its xchan_url (their home hub), for the ones known here. */
    private static function xchanUrls(array $hashes): array
    {
        if (!$hashes)
            return [];
        $in = implode(',', array_map(fn($h) => "'" . dbesc($h) . "'", $hashes));
        $out = [];
        foreach (q("SELECT xchan_hash, xchan_url FROM xchan WHERE xchan_hash IN ($in)") ?: [] as $r)
            $out[$r['xchan_hash']] = (string) $r['xchan_url'];
        return $out;
    }

    /** Core's site and channel block lists, as OWA applies them at login. */
    public static function observerAllowed(string $hash, string $url): bool
    {
        return check_channelallowed($hash) && ($url === '' || check_siteallowed($url));
    }
}
