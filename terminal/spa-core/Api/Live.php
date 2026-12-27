<?php
namespace Utsukta\SpaCore\Api;

use Zotlabs\Lib\Config;

/**
 * PHP side of the live layer (the optional Bun sidecar, packages/spa-live):
 * signed tokens for clients, signatures for sidecar <-> hub calls, and
 * publish(). Protocol: src/docs/dev/en/3-data/live-protocol.md.
 *
 * Without a running sidecar nothing here costs anything: available() is two
 * config reads, and publish() returns before any network call.
 */
class Live
{
    public const V = 1;
    public const FEATURES = ['chat', 'dm', 'notify', 'collab', 'stream'];
    public const DEFAULT_INTERNAL = 'http://127.0.0.1:7789';
    private const FRESH = 90;       // a heartbeat this recent means "sidecar up" (it beats every 30s)
    private const TOKEN_TTL = 60;   // a token only opens a socket or adds topics; the socket outlives it

    public static function secret(): string
    {
        $s = (string) Config::Get('spa', 'live_secret', '');
        if ($s === '') {
            $s = bin2hex(random_bytes(32));
            Config::Set('spa', 'live_secret', $s);
        }
        return $s;
    }

    public static function sign(string $payload, ?string $secret = null): string
    {
        return hash_hmac('sha256', $payload, $secret ?? self::secret());
    }

    public static function verify(string $payload, string $sig, ?string $secret = null): bool
    {
        return $sig !== '' && hash_equals(self::sign($payload, $secret), $sig);
    }

    /** `<base64url(json claims)>.<hex hmac of that string>` — read by the sidecar's readToken(). */
    public static function token(array $claims, ?string $secret = null): string
    {
        $p = rtrim(strtr(base64_encode(json_encode($claims)), '+/', '-_'), '=');
        return $p . '.' . self::sign($p, $secret);
    }

    /**
     * `$write`: the `doc:` topics among `$topics` the observer may also edit
     * (claim `w`); the sidecar drops document updates on the others.
     */
    public static function mint(string $observer, array $topics, array $write = []): string
    {
        return self::token([
            'v'      => self::V,
            'sub'    => $observer,
            'topics' => array_values($topics),
            'w'      => array_values(array_intersect($write, $topics)),
            'exp'    => time() + self::TOKEN_TTL,
        ]);
    }

    public static function enabled(): bool
    {
        return (bool) Config::Get('spa', 'live_enabled', false);
    }

    public static function lastSeen(): int
    {
        return (int) Config::Get('spa', 'live_seen', 0);
    }

    public static function running(): bool
    {
        return time() - self::lastSeen() < self::FRESH;
    }

    /** The admin switch is on and the sidecar has checked in lately. */
    public static function available(): bool
    {
        return self::enabled() && self::running();
    }

    public static function features(): array
    {
        $f = Config::Get('spa', 'live_features', null);
        return is_array($f) ? array_values(array_intersect(self::FEATURES, $f)) : self::FEATURES;
    }

    /** Where browsers and the TUI connect. Default: this hub's own /live, behind its web server. */
    public static function publicUrl(): string
    {
        $u = (string) Config::Get('spa', 'live_url', '');
        return $u !== '' ? $u : preg_replace('/^http/', 'ws', z_root()) . '/live';
    }

    /** Where PHP reaches the sidecar's /publish. */
    public static function internalUrl(): string
    {
        $u = (string) Config::Get('spa', 'live_internal', '');
        return rtrim($u !== '' ? $u : self::DEFAULT_INTERNAL, '/');
    }

    /** The `live` block of /spa/siteinfo, or null. */
    public static function capability(): ?array
    {
        return self::available()
            ? ['url' => self::publicUrl(), 'v' => self::V, 'features' => self::features()]
            : null;
    }

    // ── Hook callbacks (hooks/live.php; SpaTheme::HOOKS) ────────────────────
    // Each returns at once without the sidecar: one config read per call.

    /**
     * chat_post — core's /chatsvc and the SPA's Chat::sendMessage. Both fire it
     * *before* inserting the row, so publishing now would send clients to fetch
     * a message that doesn't exist yet: wait for the end of the request.
     */
    public static function onChatPost(array $arr): void
    {
        if (!self::available())
            return;
        $room = intval($arr['chat_room'] ?? 0);
        $cr = q("SELECT cr_uid FROM chatroom WHERE cr_id = %d LIMIT 1", $room);
        $owner = $cr ? self::channelHash(intval($cr[0]['cr_uid'])) : '';
        register_shutdown_function(function () use ($room, $owner) {
            self::publish("room:$room", 'chat', ['room' => $room]);
            // The owner's unread dot, without joining every room they own.
            if ($owner !== '')
                self::publish("user:$owner", 'chat', ['room' => $room]);
        });
    }

    /** item_stored — a DM copy landed in a local channel (sent or received). */
    public static function onItemStored(array $arr): void
    {
        if (!self::available())
            return;
        if (intval($arr['item_private'] ?? 0) !== 2) {
            self::streamEvents($arr);
            self::itemArrived($arr);
            return;
        }
        $hash = self::channelHash(intval($arr['uid'] ?? 0));
        if ($hash !== '')
            self::publish("user:$hash", 'dm', [
                'mid'        => (string) ($arr['mid'] ?? ''),
                'parent_mid' => (string) ($arr['parent_mid'] ?? ''),
            ]);
    }

    /** Channels told about a new item in this request: a delivery batch is one event each. */
    private static array $itemsTold = [];

    /**
     * Someone else's post or comment landed in a local channel's stream →
     * `item` on user:<hash>, so open notification panels refresh their counts
     * (network, home, forums) now. Ids-only and coalesced to one per channel
     * per request, published at shutdown, after the row exists.
     */
    private static function itemArrived(array $arr): void
    {
        $uid = intval($arr['uid'] ?? 0);
        if (!$uid || isset(self::$itemsTold[$uid]) || !in_array('notify', self::features(), true))
            return;
        $hash = self::channelHash($uid);
        // Not our own writing: that never raises our own counts.
        if ($hash === '' || ($arr['author_xchan'] ?? '') === $hash)
            return;
        self::$itemsTold[$uid] = true;
        register_shutdown_function(fn() => self::publish("user:$hash", 'item'));
    }

    /** Stream topics already told in this request. */
    private static array $streamTold = [];

    /**
     * Stream nudges (feature `stream`), `item` with no data:
     *   thread:<b64url parent_mid> — a comment or reaction joined the thread
     *   channel:<nick>             — a public item landed on a channel's wall
     *   pub                        — a public top-level post reached the public stream
     * The id derives from the item's mid, so the copies one delivery stores
     * for several local channels collapse into one frame on the client.
     * channel/pub only for public items: a restricted post's timing isn't
     * broadcast to everyone who may read the wall; the safety poll finds it.
     */
    private static function streamEvents(array $arr): void
    {
        if (!in_array('stream', self::features(), true))
            return;
        $mid = (string) ($arr['mid'] ?? '');
        $parent = (string) ($arr['parent_mid'] ?? '');
        if ($mid === '' || $parent === '')
            return;
        $public = intval($arr['item_private'] ?? 0) === 0 && ($arr['allow_cid'] ?? '') === ''
            && ($arr['allow_gid'] ?? '') === '' && ($arr['deny_cid'] ?? '') === '' && ($arr['deny_gid'] ?? '') === '';
        $top = $mid === $parent;
        $uid = intval($arr['uid'] ?? 0);

        $topics = [];
        if (!$top)
            $topics[] = 'thread:' . rtrim(strtr(base64_encode($parent), '+/', '-_'), '=');
        if ($public && intval($arr['item_wall'] ?? 0)) {
            $r = $uid ? q("SELECT channel_address FROM channel WHERE channel_id = %d LIMIT 1", $uid) : null;
            if ($r)
                $topics[] = 'channel:' . $r[0]['channel_address'];
        }
        if ($public && $top && $uid) {
            require_once 'include/channel.php';
            if ($uid === intval(get_sys_channel()['channel_id'] ?? 0))
                $topics[] = 'pub';
        }

        foreach ($topics as $t) {
            if (isset(self::$streamTold[$t]))
                continue;
            self::$streamTold[$t] = true;
            $id = substr(hash('sha256', "$t|$mid"), 0, 16);
            register_shutdown_function(fn() => self::publish($t, 'item', [], $id));
        }
    }

    /** enotify_store_end — a notification was stored for a local channel. */
    public static function onNotify(array $arr): void
    {
        if (!self::available())
            return;
        $hash = self::channelHash(intval($arr['uid'] ?? 0));
        if ($hash !== '')
            self::publish("user:$hash", 'notify', ['ntype' => intval($arr['ntype'] ?? 0)]);
    }

    /**
     * A channel's cards changed (create, edit, deck move/reorder, boards,
     * delete) → `cards:<nick>`, so open kanban boards refetch. Published at
     * shutdown, after the write has landed.
     */
    public static function cardsChanged(int $uid): void
    {
        if (!self::available() || !in_array('collab', self::features(), true))
            return;
        $r = $uid ? q("SELECT channel_address FROM channel WHERE channel_id = %d LIMIT 1", $uid) : null;
        if ($r)
            register_shutdown_function(fn() => self::publish('cards:' . $r[0]['channel_address'], 'cards'));
    }

    /**
     * Someone joined, left or changed status in a room → `room:<id>` (open
     * windows) and the owner's `user:` topic (room lists' member counts).
     */
    public static function presenceChanged(int $room): void
    {
        if (!self::available())
            return;
        self::publish("room:$room", 'presence', ['room' => $room]);
        $cr = q("SELECT cr_uid FROM chatroom WHERE cr_id = %d LIMIT 1", $room);
        $owner = $cr ? self::channelHash(intval($cr[0]['cr_uid'])) : '';
        if ($owner !== '')
            self::publish("user:$owner", 'presence', ['room' => $room]);
    }

    private static function channelHash(int $uid): string
    {
        $r = $uid ? q("SELECT channel_hash FROM channel WHERE channel_id = %d LIMIT 1", $uid) : null;
        return $r ? (string) $r[0]['channel_hash'] : '';
    }

    /**
     * Tell the sidecar a topic changed. Ids only, never content: clients fetch
     * through /spa/*, so permissions stay here. Fire-and-forget — a lost event
     * is caught by the clients' slow safety poll.
     */
    public static function publish(string $topic, string $type, array $data = [], string $id = ''): void
    {
        if (!self::available())
            return;

        $body = json_encode([
            'ts'    => time(),
            'topic' => $topic,
            'type'  => $type,
            'id'    => $id !== '' ? $id : bin2hex(random_bytes(8)),
            'data'  => (object) $data,
        ]);

        $ch = curl_init(self::internalUrl() . '/publish');
        curl_setopt_array($ch, [
            CURLOPT_POST              => true,
            CURLOPT_POSTFIELDS        => $body,
            CURLOPT_HTTPHEADER        => ['Content-Type: application/json', 'X-Live-Sig: ' . self::sign($body)],
            CURLOPT_RETURNTRANSFER    => true,
            CURLOPT_CONNECTTIMEOUT_MS => 200,
            CURLOPT_TIMEOUT_MS        => 300,
            CURLOPT_NOSIGNAL          => true,
        ]);
        if (curl_exec($ch) === false)
            logger('spa live publish failed: ' . curl_error($ch), LOGGER_DEBUG);
    }
}
