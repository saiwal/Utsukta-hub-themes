<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Self-check for the live layer's PHP side (Api/Live.php, Handlers/Live.php):
 * token format, topic permissions for local and remote observers, and that a
 * hub without the sidecar pays nothing in publish(). Restores every config
 * value it touches.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Live.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();

$autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
if (!file_exists($autoload)) {
    fwrite(STDERR, "run this from the deployed theme (expected $autoload)\n");
    exit(2);
}
require_once $autoload;

// Named before any output: once a line is printed, session_id() can no longer
// be set, and local_channel() needs it (see the owner checks below).
session_id('live-test');

use Utsukta\SpaCore\Api\Live;
use Utsukta\SpaCore\Api\Handlers\Live as LiveHandler;
use Zotlabs\Lib\Config;

$fail = 0;
function check(string $label, $got, $want): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}

// ── Token format (mirrored by packages/spa-live readToken) ──────────────────
$t = Live::token(['v' => 1, 'sub' => 'abc', 'topics' => ['room:1'], 'exp' => 5], 'k');
[$p, $sig] = explode('.', $t);
check('token payload is base64url json', json_decode(base64_decode(strtr($p, '-_', '+/')), true)['topics'] ?? null, ['room:1']);
check('token signature verifies', Live::verify($p, $sig, 'k'), true);
check('wrong secret fails', Live::verify($p, $sig, 'other'), false);
check('empty signature fails', Live::verify($p, '', 'k'), false);

// ── Config-driven state, restored afterwards ────────────────────────────────
$keys = ['live_enabled', 'live_seen', 'live_internal'];
$saved = [];
foreach ($keys as $k) $saved[$k] = Config::Get('spa', $k, null);

try {
    Config::Set('spa', 'live_enabled', 0);
    Config::Set('spa', 'live_seen', time());
    check('off: no capability', Live::capability(), null);

    // A hub without the sidecar must not pay a network attempt per message.
    Config::Set('spa', 'live_internal', 'http://10.255.255.1:7789'); // unroutable
    $t0 = microtime(true);
    Live::publish('room:1', 'chat');
    check('off: publish returns at once', (microtime(true) - $t0) < 0.02, true);

    Config::Set('spa', 'live_enabled', 1);
    Config::Set('spa', 'live_seen', time() - 600);
    check('on but sidecar silent: no capability', Live::capability(), null);

    Config::Set('spa', 'live_seen', time());
    $cap = Live::capability();
    check('on and fresh: capability v', $cap['v'] ?? null, 1);
    check('on and fresh: url ends in /live', str_ends_with((string) ($cap['url'] ?? ''), '/live'), true);

    // Live but unreachable: bounded by the connect timeout, never a hang.
    $t0 = microtime(true);
    Live::publish('room:1', 'chat');
    check('unreachable sidecar: publish bounded', (microtime(true) - $t0) < 0.6, true);
} finally {
    foreach ($saved as $k => $v)
        $v === null ? Config::Delete('spa', $k) : Config::Set('spa', $k, $v);
}

// ── Topic permissions ──────────────────────────────────────────────────────
$room = q("SELECT cr_id, cr_uid FROM chatroom ORDER BY cr_id LIMIT 1");
if (!$room) {
    echo "SKIP  topic permissions: no chatroom on this hub\n";
} else {
    $uid = intval($room[0]['cr_uid']);
    $ch  = channelx_by_n($uid);

    // As the room's owner, a local channel.
    $_SESSION['authenticated'] = 1;
    $_SESSION['uid'] = $uid;
    App::set_channel($ch);
    App::set_observer(q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch['channel_hash']))[0]);

    check('owner: own user topic', LiveHandler::allowed('user:' . $ch['channel_hash'], $ch['channel_hash']), true);
    check('owner: another user topic', LiveHandler::allowed('user:someone-else', $ch['channel_hash']), false);
    check('owner: own room', LiveHandler::allowed('room:' . $room[0]['cr_id'], $ch['channel_hash']), true);
    check('missing room', LiveHandler::allowed('room:999999999', $ch['channel_hash']), false);
    check('non-numeric room', LiveHandler::allowed('room:1 OR 1=1', $ch['channel_hash']), false);
    check('unknown topic kind', LiveHandler::allowed('doc:wiki:1', $ch['channel_hash']), false);
    check('owner: own cards', LiveHandler::allowed('cards:' . $ch['channel_address'], $ch['channel_hash']), true);
    check('cards: unknown channel', LiveHandler::allowed('cards:no-such-nick-xyz', $ch['channel_hash']), false);
    $saved = Config::Get('spa', 'live_features', null);
    Config::Set('spa', 'live_features', ['chat']);
    check('cards: refused with collab off', LiveHandler::allowed('cards:' . $ch['channel_address'], $ch['channel_hash']), false);
    $saved === null ? Config::Delete('spa', 'live_features') : Config::Set('spa', 'live_features', $saved);

    // A remote visitor: no local channel, so never a user: topic.
    $_SESSION['uid'] = 0;
    App::$channel = null;
    check('remote: no user topic', LiveHandler::allowed('user:' . $ch['channel_hash'], 'remote-xchan'), false);

    // A room behind a group ACL is closed to an observer outside it.
    $closed = q("SELECT cr_id, cr_uid FROM chatroom WHERE allow_gid != '' OR allow_cid != '' LIMIT 1");
    if ($closed) {
        App::set_observer(['xchan_hash' => 'not-a-member']);
        check('outsider: ACL room refused', LiveHandler::allowed('room:' . $closed[0]['cr_id'], 'not-a-member'), false);
    } else {
        echo "SKIP  ACL room: none on this hub\n";
    }
}

// ── Co-editing docs ─────────────────────────────────────────────────────────
$b64u = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
$asLocal = function (array $ch): void {
    $_SESSION['authenticated'] = 1;
    $_SESSION['uid'] = intval($ch['channel_id']);
    App::set_channel($ch);
    App::set_observer(q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch['channel_hash']))[0]);
};

$w = json_decode(base64_decode(strtr(explode('.', Live::mint('o', ['doc:a', 'room:1'], ['doc:a', 'doc:b']))[0], '-_', '+/')), true);
check('token: w only lists granted topics', $w['w'] ?? null, ['doc:a']);

$note = q("SELECT mid, uid, body, mimetype FROM item WHERE item_type = %d AND item_deleted = 0 ORDER BY id LIMIT 1", ITEM_TYPE_CUSTOM);
$other = $note ? q("SELECT * FROM channel WHERE channel_id != %d AND channel_removed = 0 ORDER BY channel_id LIMIT 1", intval($note[0]['uid'])) : null;
if (!$note || !$other) {
    echo "SKIP  note docs: no note on this hub\n";
} else {
    $topic = 'doc:note:' . $b64u($note[0]['mid']);
    $asLocal(channelx_by_n(intval($note[0]['uid'])));
    check('note: owner may edit', LiveHandler::access($topic, get_observer_hash()), 'w');
    check('note: seed is the composer body', LiveHandler::docSource($topic),
        \Utsukta\SpaCore\Api\ContentTypes::decode($note[0]['body'], $note[0]['mimetype'] ?? ''));
    $asLocal($other[0]);
    check('note: another channel refused', LiveHandler::access($topic, get_observer_hash()), '');
    check('note: unknown mid', LiveHandler::access('doc:note:' . $b64u('nope'), get_observer_hash()), '');
    check('note: bad base64', LiveHandler::access('doc:note:%%%', get_observer_hash()), '');
}

$wiki = q("SELECT uid, resource_id FROM item WHERE resource_type = 'nwiki' AND item_deleted = 0 ORDER BY id LIMIT 1");
if (!$wiki || !file_exists('addon/wiki/Lib/NativeWiki.php')) {
    echo "SKIP  wiki docs: no wiki on this hub\n";
} else {
    require_once 'addon/wiki/Lib/NativeWiki.php';
    require_once 'addon/wiki/Lib/NativeWikiPage.php';
    $owner = channelx_by_n(intval($wiki[0]['uid']));
    $rid = $wiki[0]['resource_id'];
    $pages = \NativeWikiPage::page_list($owner['channel_id'], $owner['channel_hash'], $rid)['pages'] ?? [];
    $page = $pages[0]['url'] ?? '';
    if ($page === '') {
        echo "SKIP  wiki docs: wiki has no pages\n";
    } else {
        $topic = "doc:wiki:{$owner['channel_address']}:$rid:" . $b64u($page);
        $asLocal($owner);
        check('wiki: owner may edit', LiveHandler::access($topic, get_observer_hash()), 'w');
        $want = \NativeWikiPage::get_page_content(['channel_id' => $owner['channel_id'],
            'observer_hash' => $owner['channel_hash'], 'resource_id' => $rid,
            'pageUrlName' => \NativeWiki::name_decode($page)]);
        check('wiki: seed is the page source', is_string(LiveHandler::docSource($topic)) && $want['success'], true);
        check('wiki: missing page has no seed', LiveHandler::docSource("doc:wiki:{$owner['channel_address']}:$rid:" . $b64u('no-such-page-xyz')), null);
        check('wiki: unknown channel', LiveHandler::access("doc:wiki:no-such-nick-xyz:$rid:" . $b64u($page), get_observer_hash()), '');
        check('wiki: bad resource id', LiveHandler::access("doc:wiki:{$owner['channel_address']}:x' OR 1:" . $b64u($page), get_observer_hash()), '');
    }
}

$scene = q("SELECT uid, display_path FROM attach WHERE display_path LIKE '%%.excalidraw' AND is_dir = 0 ORDER BY id LIMIT 1");
$plain = q("SELECT uid, display_path FROM attach WHERE display_path NOT LIKE '%%.excalidraw' AND is_dir = 0 ORDER BY id LIMIT 1");
if (!$scene) {
    echo "SKIP  file docs: no .excalidraw file on this hub\n";
} else {
    $owner = channelx_by_n(intval($scene[0]['uid']));
    $topic = "doc:file:{$owner['channel_address']}:" . $b64u($scene[0]['display_path']);
    $asLocal($owner);
    check('file: owner may edit', LiveHandler::access($topic, get_observer_hash()), 'w');
    $seed = LiveHandler::docSource($topic);
    check('file: seed is the scene', is_string($seed) && (json_decode($seed, true)['type'] ?? '') === 'excalidraw', true);
    check('file: missing file', LiveHandler::access("doc:file:{$owner['channel_address']}:" . $b64u('nope.excalidraw'), get_observer_hash()), '');
    check('file: unknown channel', LiveHandler::access('doc:file:no-such-nick-xyz:' . $b64u($scene[0]['display_path']), get_observer_hash()), '');
    if ($plain)
        check('file: only scenes', LiveHandler::access('doc:file:' . channelx_by_n(intval($plain[0]['uid']))['channel_address'] . ':' . $b64u($plain[0]['display_path']), get_observer_hash()), '');
}


// ── Stream nudges: who may join, and which topics an item reaches ──────────
$pubPost = q("SELECT mid, uid FROM item WHERE item_wall = 1 AND item_thread_top = 1 AND item_private = 0
        AND allow_cid = '' AND allow_gid = '' AND deny_cid = '' AND deny_gid = '' AND item_deleted = 0 LIMIT 1");
$privPost = q("SELECT mid, uid FROM item WHERE item_wall = 1 AND item_thread_top = 1 AND item_private = 1
        AND item_deleted = 0 LIMIT 1");
if (!$pubPost) {
    echo "SKIP  stream topics: no public wall post on this hub\n";
} else {
    $owner = channelx_by_n(intval($pubPost[0]['uid']));
    $savedF = Config::Get('spa', 'live_features', null);
    Config::Set('spa', 'live_features', Live::FEATURES);

    // An outsider: no local channel, an observer hash nobody granted anything.
    $_SESSION['uid'] = 0;
    App::$channel = null;
    App::set_observer(['xchan_hash' => 'not-a-member']);
    check('thread: public post open to an outsider', LiveHandler::allowed('thread:' . $b64u($pubPost[0]['mid']), 'not-a-member'), true);
    if ($privPost)
        check('thread: private post closed to an outsider', LiveHandler::allowed('thread:' . $b64u($privPost[0]['mid']), 'not-a-member'), false);
    check('thread: unknown mid', LiveHandler::allowed('thread:' . $b64u('no-such-mid'), 'not-a-member'), false);
    check('thread: bad base64', LiveHandler::allowed('thread:%%%', 'not-a-member'), false);
    check('pub: takes no id', LiveHandler::allowed('pub:x', 'not-a-member'), false);

    $asLocal($owner);
    check('channel: owner', LiveHandler::allowed('channel:' . $owner['channel_address'], $owner['channel_hash']), true);
    check('channel: unknown nick', LiveHandler::allowed('channel:no-such-nick-xyz', $owner['channel_hash']), false);
    $savedD = Config::Get('system', 'disable_discover_tab', null);
    Config::Set('system', 'disable_discover_tab', 1);
    check('pub: refused with the public stream off', LiveHandler::allowed('pub', $owner['channel_hash']), false);
    $savedD === null ? Config::Delete('system', 'disable_discover_tab') : Config::Set('system', 'disable_discover_tab', $savedD);
    Config::Set('spa', 'live_features', ['chat']);
    check('channel: refused with stream off', LiveHandler::allowed('channel:' . $owner['channel_address'], $owner['channel_hash']), false);
    check('thread: refused with stream off', LiveHandler::allowed('thread:' . $b64u($pubPost[0]['mid']), $owner['channel_hash']), false);
    Config::Set('spa', 'live_features', Live::FEATURES);

    // streamEvents() picks the topics; publish() is a no-op here (layer off).
    $told = new ReflectionProperty(Live::class, 'streamTold');
    $run = function (array $arr) use ($told): array {
        $told->setValue(null, []);
        (new ReflectionMethod(Live::class, 'streamEvents'))->invoke(null, $arr);
        return array_keys($told->getValue());
    };
    $base = ['uid' => $owner['channel_id'], 'item_wall' => 1, 'item_private' => 0,
        'allow_cid' => '', 'allow_gid' => '', 'deny_cid' => '', 'deny_gid' => ''];
    check('events: public wall comment → thread + channel',
        $run($base + ['mid' => 'c1', 'parent_mid' => 'p1']), ['thread:' . $b64u('p1'), 'channel:' . $owner['channel_address']]);
    check('events: restricted wall comment → thread only',
        $run(['allow_gid' => '<g>'] + $base + ['mid' => 'c1', 'parent_mid' => 'p1']), ['thread:' . $b64u('p1')]);
    check('events: public wall post → channel only',
        $run($base + ['mid' => 'p2', 'parent_mid' => 'p2']), ['channel:' . $owner['channel_address']]);
    $sys = get_sys_channel();
    check('events: public post in the sys channel → pub',
        $run(['uid' => $sys['channel_id'], 'item_wall' => 0] + $base + ['mid' => 'p3', 'parent_mid' => 'p3']), ['pub']);
    Config::Set('spa', 'live_features', ['chat']);
    check('events: none with stream off', $run($base + ['mid' => 'c1', 'parent_mid' => 'p1']), []);
    $told->setValue(null, []);

    $savedF === null ? Config::Delete('spa', 'live_features') : Config::Set('spa', 'live_features', $savedF);
}

// ── Chat presence from the heartbeat (syncPresence) ──
if ($room) {
    $rid = intval($room[0]['cr_id']);
    $x = 'live-test-here-xchan';
    $savedHere = Config::Get('spa', 'live_here');
    Config::Delete('spa', 'live_here');
    $row = fn() => q("SELECT cp_status FROM chatpresence WHERE cp_room = %d AND cp_xchan = '%s'", $rid, dbesc($x));

    LiveHandler::syncPresence([$rid => [$x => 'away']]);
    check('here: row added, away', $row()[0]['cp_status'] ?? null, 'away');
    LiveHandler::syncPresence([$rid => [$x => 'online']]);
    check('here: status follows', $row()[0]['cp_status'] ?? null, 'online');
    check('here: one row', count($row() ?: []), 1);

    \Zotlabs\Lib\Cache::set("spa_chatfed:$rid:$x", '1');
    LiveHandler::syncPresence([]);
    check('gone: row removed', (bool) $row(), false);
    check('gone: ChatFed throttle cleared', \Zotlabs\Lib\Cache::get("spa_chatfed:$rid:$x", '5 MINUTE'), null);

    // Only observers who said `here` are touched: a classic chatter stays.
    q("INSERT INTO chatpresence (cp_room, cp_xchan, cp_last, cp_status, cp_client) VALUES (%d, '%s', '%s', 'online', 'x')",
        $rid, dbesc($x), dbesc(datetime_convert()));
    LiveHandler::syncPresence([]);
    check('never here: row kept', count($row() ?: []), 1);
    q("DELETE FROM chatpresence WHERE cp_xchan = '%s'", dbesc($x));

    LiveHandler::syncPresence([999999999 => [$x => 'online']]);
    check('deleted room: no orphan row', (bool) q("SELECT cp_id FROM chatpresence WHERE cp_room = 999999999"), false);
    LiveHandler::syncPresence([]);

    $savedHere === null ? Config::Delete('spa', 'live_here') : Config::Set('spa', 'live_here', $savedHere);
}

exit($fail ? 1 : 0);
