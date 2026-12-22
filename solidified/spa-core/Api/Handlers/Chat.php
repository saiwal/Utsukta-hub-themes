<?php
/**
 * Utsukta\SpaCore\Api\Handlers\Chat
 *
 * Routes:
 *   GET  /spa/chat/:nick              → room list
 *   GET  /spa/chat/:nick/acl-options  → connections + groups for create form
 *   GET  /spa/chat/:nick/:room_id     → room detail + presence
 *   POST /spa/chat/:nick/:room_id/send   → post message
 *   POST /spa/chat/:nick/:room_id/messages → fetch messages {after_id? | before_id? | since?, limit, presence? (false = omit)}
 *   POST /spa/chat/:nick/:room_id/join    → enter room (set presence)
 *   POST /spa/chat/:nick/:room_id/leave   → leave room (clear presence)
 *   POST /spa/chat/:nick/new              → create chatroom (owner only)
 *   POST /spa/chat/:nick/:room_id/drop    → delete chatroom (owner only)
 *   POST /spa/chat/:nick/:room_id/push    → Web Push for this room {push: bool} (local channels)
 *   POST /spa/chat/:nick/status           → own presence status {status: online|away} (local channels;
 *                                           saved in pconfig spa/chat_status, applied to every room)
 */

namespace Utsukta\SpaCore\Api\Handlers;

use App;
use Zotlabs\Lib\Chatroom;
use Zotlabs\Lib\Libsync;
use Zotlabs\Access\AccessList;
use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\ContentTypes;

class Chat
{
    // argv layout: [0]=api [1]=chat [2]=nick [3]=room_id|"new" [4]=action
    private string $nick      = '';
    private int    $roomId    = 0;
    private string $action    = '';
    private int    $subjectUid = 0;

    /** Set by ChatFed's signed `room` route: the HTTP signature replaces CSRF. */
    public static bool $viaHub = false;

    private function parseArgs(): void
    {
        $this->nick   = \App::$argv[2] ?? '';
        $arg3         = \App::$argv[3] ?? '';
        $this->action = \App::$argv[4] ?? '';

        if (!$this->nick)
            Response::error(400, 'Nick required');

        $channel = channelx_by_nick($this->nick);
        if (!$channel)
            Response::error(404, 'Channel not found');

        $this->subjectUid = intval($channel['channel_id']);

        if ($arg3 && $arg3 !== 'new' && $arg3 !== 'acl-options' && $arg3 !== 'status')
            $this->roomId = intval($arg3);
    }

    // ── GET ───────────────────────────────────────────────────────────────────

    public function get(): void
    {
        $this->parseArgs();

        $observer = App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';

        if (!$ob_hash)
            Response::error(403, 'Observer required');

        if (!perm_is_allowed($this->subjectUid, $ob_hash, 'chat'))
            Response::error(403, 'Permission denied');

        $arg3 = \App::$argv[3] ?? '';
        if ($arg3 === 'acl-options') {
            $this->getAclOptions();
        } elseif (!$this->roomId) {
            $this->getRoomList($ob_hash);
        } else {
            $this->getRoomDetail($ob_hash);
        }
    }

    private function getRoomList(string $ob_hash): void
    {
        if (!\Zotlabs\Lib\Apps::system_app_installed($this->subjectUid, 'Chatrooms'))
            Response::error(403, 'Chatrooms app not installed');

        $rooms = Chatroom::roomlist($this->subjectUid);
        if (!$rooms) $rooms = [];

        // Enrich with presence counts
        $result = [];
        foreach ($rooms as $room) {
            $room_id = intval($room['cr_id']);
            $presence = q(
                "SELECT count(*) AS total FROM chatpresence WHERE cp_room = %d",
                intval($room_id)
            );
            $last_chat = q(
                "SELECT created FROM chat WHERE chat_room = %d ORDER BY created DESC LIMIT 1",
                intval($room_id)
            );
            // Newest message by someone else: what the SPA's unread dot compares
            // against, so your own messages (from another device) don't count.
            $last_other = q(
                "SELECT created FROM chat WHERE chat_room = %d AND chat_xchan != '%s' ORDER BY created DESC LIMIT 1",
                intval($room_id),
                dbesc($ob_hash)
            );
            $result[] = [
                'id'        => $room_id,
                'name'      => $room['cr_name'],
                'expire'    => intval($room['cr_expire']),
                'in_room'   => $presence ? intval($presence[0]['total']) : 0,
                'last_msg'  => $last_chat ? $last_chat[0]['created'] : null,
                'last_other' => $last_other ? $last_other[0]['created'] : null,
                'is_owner'  => (local_channel() && local_channel() == $this->subjectUid),
                // Web Push on for this room (the viewer's own setting; local channels only).
                'push'      => local_channel() && ChatFed::pushOn(local_channel(), z_root() . '/chat/' . $this->nick . '/' . $room_id),
            ];
        }

        Response::send([
            'nick'    => $this->nick,
            'rooms'   => $result,
            'is_owner' => (local_channel() && local_channel() == $this->subjectUid),
            'chatrooms_installed' => (bool)\Zotlabs\Lib\Apps::system_app_installed($this->subjectUid, 'Chatrooms'),
        ]);
    }

    private function getRoomDetail(string $ob_hash): void
    {
        require_once('include/security.php');
        $sql_extra = permissions_sql($this->subjectUid);

        $room = q(
            "SELECT * FROM chatroom WHERE cr_id = %d AND cr_uid = %d $sql_extra LIMIT 1",
            intval($this->roomId),
            intval($this->subjectUid)
        );
        if (!$room)
            Response::error(404, 'Room not found');

        $r = $room[0];
        $presence = q(
            "SELECT count(*) AS total FROM chatpresence WHERE cp_room = %d",
            intval($this->roomId)
        );

        Response::send([
            'id'       => intval($r['cr_id']),
            'name'     => $r['cr_name'],
            'expire'   => intval($r['cr_expire']),
            'in_room'  => $presence ? intval($presence[0]['total']) : 0,
            'is_owner' => (local_channel() && local_channel() == $this->subjectUid),
            'nick'     => $this->nick,
        ]);
    }

    // ── POST ──────────────────────────────────────────────────────────────────

    public function post(): void
    {
        $this->parseArgs();

        $arg3 = \App::$argv[3] ?? '';

        // Create room: POST /spa/chat/:nick/new
        if ($arg3 === 'new') {
            $this->createRoom();
            return;
        }
        if ($arg3 === 'status') {
            $this->setStatus();
            return;
        }

        if (!$this->roomId)
            Response::error(400, 'Room ID required');

        switch ($this->action) {
            case 'send':
                $this->sendMessage();
                break;
            case 'messages':
                $this->fetchMessages();
                break;
            case 'join':
                $this->joinRoom();
                break;
            case 'leave':
                $this->leaveRoom();
                break;
            case 'drop':
                $this->dropRoom();
                break;
            case 'update':
                $this->updateRoom();
                break;
            case 'push':
                $this->setPush();
                break;
            default:
                Response::error(400, 'Unknown action');
        }
    }

    private function createRoom(): void
    {
        $uid = Auth::requireLocalJson();
        if ($uid !== $this->subjectUid)
            Response::error(403, 'Not your channel');

        $data = Auth::$parsedBody;
        $name = notags(trim($data['name'] ?? ''));
        if (!$name)
            Response::error(400, 'Room name required');

        $expire = max(0, intval($data['expire'] ?? 120));
        $channel = App::get_channel();

        [$allow_cid, $allow_gid, $deny_cid, $deny_gid] = $this->aclFromVisibility($data, $channel);

        $arr = [
            'name'      => $name,
            'expire'    => $expire,
            'allow_cid' => $allow_cid,
            'allow_gid' => $allow_gid,
            'deny_cid'  => $deny_cid,
            'deny_gid'  => $deny_gid,
        ];

        $result = Chatroom::create($channel, $arr);
        if (empty($result['success'])) {
            Response::error(400, $result['message'] ?? 'Failed to create room');
        }

        $x = q(
            "SELECT * FROM chatroom WHERE cr_name = '%s' AND cr_uid = %d LIMIT 1",
            dbesc($name),
            intval($uid)
        );

        if (!$x)
            Response::error(500, 'Failed to create room');

        // Chatroom::create() does not clone-sync (Chatroom::destroy() does), so
        // core's own module syncs here itself — Zotlabs\Module\Chat::post.
        // Without this a room made in the SPA exists on one hub only.
        Libsync::build_sync_packet($uid, ['chatroom' => $x]);

        Response::send([
            'id'         => intval($x[0]['cr_id']),
            'name'       => $x[0]['cr_name'],
            'visibility' => $data['visibility'] ?? 'public',
        ]);
    }

    /**
     * Return the owner's connections and privacy groups so the frontend
     * can render a meaningful ACL picker when creating a private room.
     * Only callable by the channel owner.
     */
    private function getAclOptions(): void
    {
        $uid = Auth::requireLocalGet();
        if ($uid !== $this->subjectUid)
            Response::error(403, 'Not your channel');

        // Privacy groups (formerly "privacy lists")
        $groups = q(
            "SELECT groups.id, groups.gname, groups.hash
             FROM groups
             WHERE groups.uid = %d AND groups.deleted = 0
             ORDER BY groups.gname ASC",
            intval($uid)
        );

        $group_list = [];
        foreach (($groups ?: []) as $g) {
            $group_list[] = [
                'id'   => intval($g['id']),
                'hash' => $g['hash'],
                'name' => $g['gname'],
            ];
        }

        // Approved connections (abook_pending = 0, abook_blocked = 0)
        $conns = q(
            "SELECT abook.abook_xchan, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr
             FROM abook
             LEFT JOIN xchan ON xchan.xchan_hash = abook.abook_xchan
             WHERE abook.abook_channel = %d
               AND abook.abook_pending = 0
               AND abook.abook_blocked = 0
               AND abook.abook_self    = 0
             ORDER BY xchan.xchan_name ASC",
            intval($uid)
        );

        $conn_list = [];
        foreach (($conns ?: []) as $c) {
            $conn_list[] = [
                'hash'   => $c['abook_xchan'],
                'name'   => Response::decodeEntities($c['xchan_name'] ?? ''),
                'avatar' => $c['xchan_photo_m'] ?? '',
                'url'    => $c['xchan_url'] ?? '',
                'addr'   => $c['xchan_addr'] ?? '',
            ];
        }

        $channel = App::get_channel();
        Response::send([
            'default_group' => $channel['channel_default_group'] ?? '',
            'groups'        => $group_list,
            'connections'   => $conn_list,
        ]);
    }

    private function updateRoom(): void
    {
        $uid = Auth::requireLocalJson();
        if ($uid !== $this->subjectUid)
            Response::error(403, 'Not your channel');

        $room = q(
            "SELECT * FROM chatroom WHERE cr_id = %d AND cr_uid = %d LIMIT 1",
            intval($this->roomId),
            intval($uid)
        );
        if (!$room)
            Response::error(404, 'Room not found');

        $data   = Auth::$parsedBody;
        $expire = isset($data['expire']) ? max(0, intval($data['expire'])) : intval($room[0]['cr_expire']);
        $name   = isset($data['name']) ? notags(trim($data['name'])) : $room[0]['cr_name'];
        if (!$name)
            Response::error(400, 'Room name required');

        q(
            "UPDATE chatroom SET cr_name = '%s', cr_expire = %d WHERE cr_id = %d AND cr_uid = %d",
            dbesc($name),
            intval($expire),
            intval($this->roomId),
            intval($uid)
        );

        // Visibility is only rewritten when the body names one, so an
        // expire-only update leaves the audience alone.
        $acl = [$room[0]['allow_cid'], $room[0]['allow_gid'], $room[0]['deny_cid'], $room[0]['deny_gid']];
        if (isset($data['visibility'])) {
            $acl = $this->aclFromVisibility($data, App::get_channel());
            q(
                "UPDATE chatroom SET allow_cid = '%s', allow_gid = '%s', deny_cid = '%s', deny_gid = '%s'
                 WHERE cr_id = %d AND cr_uid = %d",
                dbesc($acl[0]),
                dbesc($acl[1]),
                dbesc($acl[2]),
                dbesc($acl[3]),
                intval($this->roomId),
                intval($uid)
            );
        }

        Response::send([
            'id'       => $this->roomId,
            'name'     => $name,
            'expire'   => $expire,
            'room_acl' => [
                'allow_cid' => $this->expandAclString($acl[0]),
                'allow_gid' => $this->expandAclString($acl[1]),
                'deny_cid'  => $this->expandAclString($acl[2]),
                'deny_gid'  => $this->expandAclString($acl[3]),
            ],
        ]);
    }

    /**
     * The four ACL columns for a create/update body's `visibility`
     * ('public' | 'connections' | 'private' | 'custom' with explicit lists).
     * 'public' leaves all four empty.
     *
     * @return array{0:string,1:string,2:string,3:string}
     */
    private function aclFromVisibility(array $data, array $channel): array
    {
        $visibility = $data['visibility'] ?? 'public';
        $allow_cid = '';
        $allow_gid = '';
        $deny_cid  = '';
        $deny_gid  = '';

        if ($visibility === 'connections') {
            // Use the channel's default privacy group — same as Hubzilla's
            // populate_acl() default. Falls back to empty (open to connections
            // via perm_is_allowed) if no default group is set.
            $default_group = $channel['channel_default_group'] ?? '';
            if ($default_group) {
                $allow_gid = '<' . $default_group . '>';
            }
        } elseif ($visibility === 'private') {
            $allow_cid = '<' . $channel['channel_hash'] . '>';
        } elseif ($visibility === 'custom') {
            // Granular allow/deny per contact and group
            foreach ((array)($data['allow_cid'] ?? []) as $h) {
                $h = notags(trim($h));
                if ($h) $allow_cid .= '<' . $h . '>';
            }
            foreach ((array)($data['allow_gid'] ?? []) as $h) {
                $h = notags(trim($h));
                if ($h) $allow_gid .= '<' . $h . '>';
            }
            foreach ((array)($data['deny_cid'] ?? []) as $h) {
                $h = notags(trim($h));
                if ($h) $deny_cid .= '<' . $h . '>';
            }
            foreach ((array)($data['deny_gid'] ?? []) as $h) {
                $h = notags(trim($h));
                if ($h) $deny_gid .= '<' . $h . '>';
            }
        }

        return [$allow_cid, $allow_gid, $deny_cid, $deny_gid];
    }

    /** Web Push for new messages here while you're not in the room (ChatFed delivers it). */
    private function setPush(): void
    {
        $uid = Auth::requireLocalJson();
        $url = z_root() . '/chat/' . $this->nick . '/' . $this->roomId;
        if (!ChatFed::setPush($uid, $url, !empty(Auth::$parsedBody['push'])))
            Response::error(404, 'Room not found');
        Response::send(['push' => ChatFed::pushOn($uid, $url)]);
    }

    private function dropRoom(): void
    {
        $uid = Auth::requireLocalJson();
        if ($uid !== $this->subjectUid)
            Response::error(403, 'Not your channel');

        $channel = App::get_channel();
        $room = q(
            "SELECT * FROM chatroom WHERE cr_id = %d AND cr_uid = %d LIMIT 1",
            intval($this->roomId),
            intval($uid)
        );
        if (!$room)
            Response::error(404, 'Room not found');

        Chatroom::destroy($channel, ['cr_name' => $room[0]['cr_name']]);
        Response::send(['success' => true]);
    }

    private function joinRoom(): void
    {
        if (!self::$viaHub) Csrf::validate();
        $observer = App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';
        if (!$ob_hash)
            Response::error(403, 'Authentication required');

        $status = self::ownStatus();
        $x = Chatroom::enter($ob_hash, $this->roomId, $status, $_SERVER['REMOTE_ADDR'] ?? '');
        if (!$x)
            Response::error(403, 'Cannot join room');
        // enter() keeps an existing row's status (a rejoin after pagehide).
        q("UPDATE chatpresence SET cp_status = '%s' WHERE cp_room = %d AND cp_xchan = '%s'",
            dbesc($status), intval($this->roomId), dbesc($ob_hash));

        // Live members refresh their presence list now (a no-op without the sidecar).
        \Utsukta\SpaCore\Api\Live::presenceChanged($this->roomId);
        Response::send(['success' => true, 'status' => $status]);
    }

    /** The viewer's chosen status: 'away' only if a local channel set it (a visitor has no pconfig). */
    private static function ownStatus(): string
    {
        $uid = local_channel();
        return $uid && get_pconfig($uid, 'spa', 'chat_status') === 'away' ? 'away' : 'online';
    }

    /** POST /spa/chat/:nick/status — saved once, applied to every room the viewer is in now. */
    private function setStatus(): void
    {
        $uid = Auth::requireLocalJson();
        $status = Auth::$parsedBody['status'] ?? '';
        // Only what core's chatsvc renders: anything else shows as "Online" there.
        if (!in_array($status, ['online', 'away'], true))
            Response::error(400, 'status must be online or away');

        if ($status === 'away') set_pconfig($uid, 'spa', 'chat_status', 'away');
        else del_pconfig($uid, 'spa', 'chat_status');

        $hash = App::get_channel()['channel_hash'];
        $rooms = q("SELECT cp_room FROM chatpresence WHERE cp_xchan = '%s'", dbesc($hash)) ?: [];
        q("UPDATE chatpresence SET cp_status = '%s' WHERE cp_xchan = '%s'", dbesc($status), dbesc($hash));
        foreach (array_unique(array_column($rooms, 'cp_room')) as $room)
            \Utsukta\SpaCore\Api\Live::presenceChanged(intval($room));

        Response::send(['status' => $status]);
    }

    private function leaveRoom(): void
    {
        // Allow unauthenticated leave (cleanup on unload)
        $observer = App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';
        if ($ob_hash) {
            Chatroom::leave($ob_hash, $this->roomId, $_SERVER['REMOTE_ADDR'] ?? '');
            ChatFed::clearThrottle($this->roomId, $ob_hash);
            \Utsukta\SpaCore\Api\Live::presenceChanged($this->roomId);
        }
        Response::send(['success' => true]);
    }

    private function fetchMessages(): void
    {
        // No CSRF needed — read-only poll, but require observer
        $observer = App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';
        if (!$ob_hash)
            Response::error(403, 'Observer required');

        if (!perm_is_allowed($this->subjectUid, $ob_hash, 'chat'))
            Response::error(403, 'Permission denied');

        require_once('include/security.php');
        $sql_extra = permissions_sql($this->subjectUid);

        $room = q(
            "SELECT * FROM chatroom WHERE cr_id = %d AND cr_uid = %d $sql_extra LIMIT 1",
            intval($this->roomId),
            intval($this->subjectUid)
        );
        if (!$room)
            Response::error(404, 'Room not found');

        // Parse body manually — messages fetch is POST but no CSRF (poll)
        $raw  = file_get_contents('php://input');
        $body = $raw ? (json_decode($raw, true) ?? []) : [];

        $since   = notags(trim($body['since'] ?? ''));   // ISO datetime (second precision)
        $afterId = intval($body['after_id'] ?? 0);        // chat_id is monotonic: exact, no same-second misses
        $beforeId = intval($body['before_id'] ?? 0);      // the page just older than this chat_id (scrollback)
        $limit   = max(1, min(100, intval($body['limit'] ?? 50)));

        // Keep the poller present: core's cron drops presence older than 3
        // minutes, and only a poll proves the viewer still has the room open.
        q("UPDATE chatpresence SET cp_last = '%s' WHERE cp_room = %d AND cp_xchan = '%s'",
            dbesc(datetime_convert()), intval($this->roomId), dbesc($ob_hash));

        if ($afterId) {
            $msgs = q(
                "SELECT chat.*, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network
                 FROM chat
                 LEFT JOIN xchan ON xchan.xchan_hash = chat.chat_xchan
                 WHERE chat.chat_room = %d AND chat.chat_id > %d
                 ORDER BY chat.chat_id ASC
                 LIMIT %d",
                intval($this->roomId),
                intval($afterId),
                intval($limit)
            );
        } elseif ($beforeId) {
            $msgs = q(
                "SELECT chat.*, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network
                 FROM chat
                 LEFT JOIN xchan ON xchan.xchan_hash = chat.chat_xchan
                 WHERE chat.chat_room = %d AND chat.chat_id < %d
                 ORDER BY chat.chat_id DESC
                 LIMIT %d",
                intval($this->roomId),
                intval($beforeId),
                intval($limit)
            );
            if ($msgs) $msgs = array_reverse($msgs);
        } elseif ($since) {
            $msgs = q(
                "SELECT chat.*, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network
                 FROM chat
                 LEFT JOIN xchan ON xchan.xchan_hash = chat.chat_xchan
                 WHERE chat.chat_room = %d AND chat.created > '%s'
                 ORDER BY chat.created ASC
                 LIMIT %d",
                intval($this->roomId),
                dbesc($since),
                intval($limit)
            );
        } else {
            $msgs = q(
                "SELECT chat.*, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network
                 FROM chat
                 LEFT JOIN xchan ON xchan.xchan_hash = chat.chat_xchan
                 WHERE chat.chat_room = %d
                 ORDER BY chat.created DESC
                 LIMIT %d",
                intval($this->roomId),
                intval($limit)
            );
            if ($msgs) $msgs = array_reverse($msgs);
        }

        $messages = array_map([self::class, 'formatMessage'], $msgs ?: []);

        // A live client refetches presence only on a `presence` event, so it
        // asks for messages alone (`presence: false`) on a `chat` one.
        $withPresence = ($body['presence'] ?? true) !== false;
        $presence = !$withPresence ? [] : q(
            "SELECT cp_xchan, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network, cp_status
             FROM chatpresence
             LEFT JOIN xchan ON xchan.xchan_hash = cp_xchan
             WHERE cp_room = %d",
            intval($this->roomId)
        );

        $present = [];
        foreach (($presence ?: []) as $p) {
            $present[] = [
                'hash'   => $p['cp_xchan'],
                'name'   => Response::decodeEntities($p['xchan_name'] ?? ''),
                'avatar' => $p['xchan_photo_m'] ?? '',
                'url'    => $p['xchan_url'] ?? '',
                'addr'    => $p['xchan_addr'] ?? '',
                'network' => $p['xchan_network'] ?? '',
                'status' => $p['cp_status'],
            ];
        }

        $observer = App::get_observer();
        $viewer_hash = $observer ? $observer['xchan_hash'] : '';

        // A visitor from another hub bookmarks on *their* hub: core's
        // get_bookmark_link() points at its /rbmark (core's form on a classic
        // hub, the SPA's RbmarkView on ours). Same parameters Module\Chat uses.
        $bookmark_url = null;
        if ($observer && !local_channel()) {
            require_once('include/bookmarks.php');
            $link = get_bookmark_link($observer);
            if ($link) {
                $roomUrl = z_root() . '/chat/' . $this->nick . '/' . $this->roomId;
                $private = ($room[0]['allow_cid'] ?? '') || ($room[0]['allow_gid'] ?? '');
                $bookmark_url = $link
                    . '&url=' . urlencode($roomUrl)
                    . '&title=' . urlencode($room[0]['cr_name'])
                    . '&ischat=1'
                    . ($private ? '&private=1' : '')
                    . '&remote_return=' . urlencode($roomUrl);
            }
        }

        Response::send([
            'messages'      => $messages,
            ...($withPresence ? ['presence' => $present] : []),
            'viewer_hash'   => $viewer_hash,
            'room_name'     => $room[0]['cr_name'],
            'bookmark_url'  => $bookmark_url,
            'room_expire'   => intval($room[0]['cr_expire']),
            'is_room_owner' => (bool)(local_channel() && local_channel() == $this->subjectUid),
            'room_acl'      => [
                'allow_cid' => $this->expandAclString($room[0]['allow_cid'] ?? ''),
                'allow_gid' => $this->expandAclString($room[0]['allow_gid'] ?? ''),
                'deny_cid'  => $this->expandAclString($room[0]['deny_cid']  ?? ''),
                'deny_gid'  => $this->expandAclString($room[0]['deny_gid']  ?? ''),
            ],
        ]);
    }

    private function expandAclString(string $s): array
    {
        if (!$s) return [];
        $parts = explode('>', str_replace('<', '', $s));
        return array_values(array_filter(array_map('trim', $parts)));
    }

    private function sendMessage(): void
    {
        if (!self::$viaHub) Csrf::validate();
        $observer = App::get_observer();
        $ob_hash  = $observer ? $observer['xchan_hash'] : '';
        if (!$ob_hash)
            Response::error(403, 'Authentication required');

        if (!perm_is_allowed($this->subjectUid, $ob_hash, 'chat'))
            Response::error(403, 'Permission denied');

        require_once('include/security.php');
        $sql_extra = permissions_sql($this->subjectUid);

        $room = q(
            "SELECT * FROM chatroom WHERE cr_id = %d AND cr_uid = %d $sql_extra LIMIT 1",
            intval($this->roomId),
            intval($this->subjectUid)
        );
        if (!$room)
            Response::error(404, 'Room not found');

        $raw  = file_get_contents('php://input');
        $data = $raw ? (json_decode($raw, true) ?? []) : [];
        $text = trim($data['body'] ?? '');
        if (!$text)
            Response::error(400, 'Message body required');

        // chat_text is bbcode (core's chat renders it that way), so a Markdown
        // body is converted here exactly as Item.php does for posts. Any other
        // mimetype is taken as bbcode.
        [$text] = ContentTypes::toBbcode($text, (string) ($data['mimetype'] ?? 'text/bbcode'));

        // Same hook, same point and same payload as core's Chatsvc::post(), so an
        // addon listening for chat messages sees SPA sends too — and may rewrite
        // chat_text before it is stored.
        $arr = [
            'chat_room'  => $this->roomId,
            'chat_xchan' => $ob_hash,
            'chat_text'  => $text,
        ];
        call_hooks('chat_post', $arr);

        // Hubzilla stores chat_text as str_rot47(base64url_encode($text))
        $r = q(
            "INSERT INTO chat (chat_room, chat_xchan, created, chat_text)
             VALUES (%d, '%s', '%s', '%s')",
            intval($this->roomId),
            dbesc($ob_hash),
            dbesc(datetime_convert()),
            dbesc(str_rot47(base64url_encode($arr['chat_text'])))
        );

        if (!$r)
            Response::error(500, 'Failed to send message');

        // Keep presence alive
        Chatroom::enter($ob_hash, $this->roomId, 'online', $_SERVER['REMOTE_ADDR'] ?? '');

        // Expire old messages if room has expiry set
        $room = q(
            "SELECT cr_expire FROM chatroom WHERE cr_id = %d LIMIT 1",
            intval($this->roomId)
        );
        if ($room && intval($room[0]['cr_expire']) > 0) {
            q(
                "DELETE FROM chat WHERE chat_room = %d AND created < '%s'",
                intval($this->roomId),
                dbesc(datetime_convert('UTC', 'UTC', 'now - ' . intval($room[0]['cr_expire']) . ' minutes'))
            );
        }

        // The stored row, in the messages shape, so the sender shows it without a fetch.
        $mine = q(
            "SELECT chat.*, xchan.xchan_name, xchan.xchan_photo_m, xchan.xchan_url, xchan.xchan_addr, xchan.xchan_network
             FROM chat LEFT JOIN xchan ON xchan.xchan_hash = chat.chat_xchan
             WHERE chat.chat_room = %d AND chat.chat_xchan = '%s'
             ORDER BY chat.chat_id DESC LIMIT 1",
            intval($this->roomId),
            dbesc($ob_hash)
        );

        Response::send([
            'success' => true,
            'created' => $mine ? $mine[0]['created'] : datetime_convert(),
            'message' => $mine ? self::formatMessage($mine[0]) : null,
        ]);
    }

    /** A chat row joined with its author's xchan → the API's message shape. */
    private static function formatMessage(array $m): array
    {
        $raw     = $m['chat_text'];
        $decoded = base64url_decode(str_rot47($raw));
        $body    = ($decoded !== false && mb_check_encoding($decoded, 'UTF-8')) ? $decoded : $raw;
        return [
            'id'          => intval($m['chat_id']),
            'body'        => $body,
            'created'     => $m['created'],
            'author_name' => Response::decodeEntities($m['xchan_name'] ?? ''),
            'author_avatar' => $m['xchan_photo_m'] ?? '',
            'author_url'  => $m['xchan_url'] ?? '',
            'author_hash' => $m['chat_xchan'],
            'author_addr' => $m['xchan_addr'] ?? '',
            'author_network' => $m['xchan_network'] ?? '',
        ];
    }
}
