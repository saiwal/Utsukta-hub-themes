<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Co-authored articles (Api/ArticleCollab.php, Handlers/Articles.php): an
 * owner names an editor, the editor saves through their own narrower path,
 * a stranger is refused, the history records every save and a restore brings
 * an old version back, and a privacy group named as editor lets its current
 * members edit. Uses the throwaway channels utsuktaspike (owner),
 * utsuktafriend (editor) and utsuktathird (stranger); skips without them.
 * The probe article and its history are deleted at the end.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/ArticleCollab.test.php
 *
 * Response::send()/error() exit, so each handler call runs in its own process.
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();

$autoload = __DIR__ . '/../../vendor/autoload.php';
if (!file_exists($autoload)) {
    fwrite(STDERR, "run this from the deployed theme (expected $autoload)\n");
    exit(2);
}
require_once $autoload;

const OWNER = 'utsuktaspike', EDITOR = 'utsuktafriend', STRANGER = 'utsuktathird';
const TITLE = 'ArticleCollab probe';
const GROUP_HASH = 'articlecollab-probe-group';

// ── Step mode: act as <nick> and make one call ──────────────────────────────
//   php ArticleCollab.test.php step <nick> <get|post|access> <argv3> <argv4> <json>
if (($argv[1] ?? '') === 'step') {
    [, , $nick, $verb, $a3, $a4] = $argv;
    $payload = json_decode($argv[6] ?? '{}', true) ?: [];
    session_id('articlecollab-test');
    $ch = q("SELECT * FROM channel WHERE channel_address = '%s' LIMIT 1", dbesc($nick));
    $_SESSION['uid']           = intval($ch[0]['channel_id']);
    $_SESSION['authenticated'] = 1;
    $_SESSION['solidified_csrf']  = 'test-token';
    $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-token';
    $_SERVER['CONTENT_TYPE']      = 'multipart/form-data';
    $_POST = $payload;
    \App::$channel  = $ch[0];
    \App::$observer = q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch[0]['channel_hash']))[0];
    if ($verb === 'access') {
        echo json_encode(['a' => \Utsukta\SpaCore\Api\Handlers\Live::access($payload['topic'], $ch[0]['channel_hash'])]);
        exit;
    }
    \App::$argv = ['spa', 'articles', OWNER, $a3 === '-' ? '' : $a3, $a4 === '-' ? '' : $a4];
    \App::$argc = 5;
    (new \Utsukta\SpaCore\Api\Handlers\Articles)->$verb();
    exit;
}

// ── Driver ──────────────────────────────────────────────────────────────────
$ch = [];
foreach ([OWNER, EDITOR, STRANGER] as $n) {
    $r = q("SELECT channel_id, channel_hash FROM channel WHERE channel_address = '%s' AND channel_removed = 0", dbesc($n));
    if (!$r) { echo "SKIP  needs the throwaway channel $n\n"; exit(0); }
    $ch[$n] = $r[0];
}

$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}
function step(string $nick, string $verb, array $payload = [], string $a3 = '', string $a4 = ''): array
{
    $cmd = implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, 'step', $nick, $verb, $a3 ?: '-', $a4 ?: '-', json_encode($payload)]));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $j = json_decode($out, true);
    if (!is_array($j)) { echo "      raw: " . substr($out, 0, 400) . "\n"; return []; }
    return $j;
}
function cleanup(): void
{
    $uid = intval(q("SELECT channel_id FROM channel WHERE channel_address = '%s'", dbesc(OWNER))[0]['channel_id']);
    foreach (q("SELECT id, uuid FROM item WHERE uid = %d AND title = '%s'", $uid, dbesc(TITLE)) ?: [] as $i) {
        q("DELETE FROM iconfig WHERE iid = %d", intval($i['id']));
        q("DELETE FROM term WHERE oid = %d AND otype = %d", intval($i['id']), intval(TERM_OBJ_POST));
        q("DELETE FROM item WHERE id = %d OR parent = %d", intval($i['id']), intval($i['id']));
        \Utsukta\SpaCore\Api\ArticleCollab::forget($uid, $i['uuid']);
    }
    foreach (q("SELECT id FROM pgrp WHERE hash = '%s'", GROUP_HASH) ?: [] as $g)
        q("DELETE FROM pgrp_member WHERE gid = %d", intval($g['id']));
    q("DELETE FROM pgrp WHERE hash = '%s'", GROUP_HASH);
}
$single = fn(string $nick, string $uuid) => step($nick, 'get', [], $uuid)['data']['article'] ?? [];

cleanup();
try {
    $made = step(OWNER, 'post', ['title' => TITLE, 'body' => 'First text.', 'lang' => 'en', 'slug' => 'articlecollab-probe',
        'editors' => [$ch[EDITOR]['channel_hash'], $ch[OWNER]['channel_hash'], 'no-such-xchan']]);
    $uuid = $made['data']['uuid'] ?? '';
    $iid  = $made['data']['iid'] ?? 0;
    check('owner creates the article', $uuid !== '');

    $a = $single(OWNER, $uuid);
    check('editor list: the editor only (owner and unknown hashes dropped)', array_column($a['editors'] ?? [], 'hash'), [$ch[EDITOR]['channel_hash']]);
    check('editor may edit', $single(EDITOR, $uuid)['can_edit'] ?? null, true);
    check('editor does not see the editor list', $single(EDITOR, $uuid)['editors'] ?? null, []);
    check('stranger may not edit', $single(STRANGER, $uuid)['can_edit'] ?? null, false);

    $e = step(EDITOR, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'Editor text.', 'slug' => 'hijacked', 'editors' => []]);
    check('editor saves', $e['data']['uuid'] ?? null, $uuid);
    $a = $single(OWNER, $uuid);
    check('editor\'s body stored', $a['body'] ?? null, 'Editor text.');
    check('slug untouched by an editor', $a['slug'] ?? null, 'articlecollab-probe');
    check('editor list untouched by an editor', count($a['editors'] ?? []), 1);
    check('owner is still the author', $a['author']['hash'] ?? null, $ch[OWNER]['channel_hash']);
    check('editor credited as co-author', array_column($a['authors'] ?? [], 'hash'), [$ch[EDITOR]['channel_hash']]);

    $s = step(STRANGER, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'Vandal.']);
    check('stranger refused', $s['error']['status'] ?? null, 403);

    step(OWNER, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'Owner text.', 'lang' => 'en', 'slug' => 'articlecollab-probe']);
    $h = step(EDITOR, 'get', [], 'history', $uuid)['data']['revisions'] ?? [];
    check('history: owner, editor, original (newest first)', array_column($h, 'body'), ['Owner text.', 'Editor text.', 'First text.']);
    check('history names who saved', $h[1]['by']['hash'] ?? null, $ch[EDITOR]['channel_hash']);
    check('stranger may not read history', step(STRANGER, 'get', [], 'history', $uuid)['error']['status'] ?? null, 403);

    $topic = 'doc:article:' . rtrim(strtr(base64_encode($a['mid']), '+/', '-_'), '=');
    check('live: editor may co-edit', step(EDITOR, 'access', ['topic' => $topic])['a'] ?? null, 'w');
    check('live: stranger may not join', step(STRANGER, 'access', ['topic' => $topic])['a'] ?? null, '');

    step(EDITOR, 'post', ['uuid' => $uuid, 'at' => end($h)['at']], 'restore');
    check('editor restores the original', $single(OWNER, $uuid)['body'] ?? null, 'First text.');

    step(OWNER, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'First text.', 'lang' => 'en', 'editors' => []]);
    check('removed editor may no longer save', step(EDITOR, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'Late.'])['error']['status'] ?? null, 403);

    // A privacy group as editor: its members edit while they're in it.
    $ouid = intval($ch[OWNER]['channel_id']);
    q("INSERT INTO pgrp (hash, uid, visible, gname) VALUES ('%s', %d, 0, '%s')", GROUP_HASH, $ouid, dbesc(TITLE));
    $gid = intval(q("SELECT id FROM pgrp WHERE hash = '%s'", GROUP_HASH)[0]['id']);
    q("INSERT INTO pgrp_member (uid, gid, xchan) VALUES (%d, %d, '%s')", $ouid, $gid, dbesc($ch[STRANGER]['channel_hash']));
    step(OWNER, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'First text.', 'lang' => 'en', 'editor_groups' => [GROUP_HASH, 'no-such-group']]);
    check('editor groups: own groups only', array_column($single(OWNER, $uuid)['editor_groups'] ?? [], 'hash'), [GROUP_HASH]);
    check('group member may edit', $single(STRANGER, $uuid)['can_edit'] ?? null, true);
    check('group member not credited before editing', in_array($ch[STRANGER]['channel_hash'], array_column($single(STRANGER, $uuid)['authors'] ?? [], 'hash'), true), false);
    step(STRANGER, 'post', ['post_id' => $iid, 'title' => TITLE, 'body' => 'Group member text.']);
    check('group member credited once they edit', in_array($ch[STRANGER]['channel_hash'], array_column($single(STRANGER, $uuid)['authors'] ?? [], 'hash'), true), true);
    check('non-member still may not', $single(EDITOR, $uuid)['can_edit'] ?? null, false);
    q("DELETE FROM pgrp_member WHERE gid = %d", $gid);
    check('member taken out of the group may not', $single(STRANGER, $uuid)['can_edit'] ?? null, false);
} finally {
    cleanup();
}

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit($fail ? 1 : 0);
