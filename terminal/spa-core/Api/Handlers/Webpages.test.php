<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Webpages: categories, opt-in comments and the front page. Uses utsuktaspike;
 * skips without it. Probe pages and the front-page choice are put back.
 *
 *   npm run build && npm run test:php -- Webpages
 *
 * Response::send()/error() exit, so each handler call runs in its own process.
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';

const NICK = 'utsuktaspike', TITLE = 'Webpages probe';

// ── Step mode: one call, as the owner or as a visitor ───────────────────────
if (($argv[1] ?? '') === 'step') {
    [, , $who, $cls, $verb, $arg, $get, $post] = $argv;
    $_GET  = json_decode($get, true) ?: [];
    if ($who === 'owner') {
        session_id('webpages-test');
        $ch = q("SELECT * FROM channel WHERE channel_address = '%s' LIMIT 1", dbesc(NICK));
        $_SESSION['uid']           = intval($ch[0]['channel_id']);
        $_SESSION['authenticated'] = 1;
        $_SESSION['solidified_csrf']  = 'test-token';
        $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-token';
        $_SERVER['CONTENT_TYPE']      = 'multipart/form-data';
        $_POST = json_decode($post, true) ?: [];
        \App::$channel  = $ch[0];
        \App::$observer = q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch[0]['channel_hash']))[0];
    }
    \App::$argv = array_values(array_filter(['spa', strtolower($cls), ...explode('/', $arg)], 'strlen'));
    \App::$argc = count(\App::$argv);
    $fqcn = "Utsukta\\SpaCore\\Api\\Handlers\\$cls";
    (new $fqcn)->$verb();
    exit;
}

// ── Driver ──────────────────────────────────────────────────────────────────
$c = q("SELECT channel_id FROM channel WHERE channel_address = '%s' AND channel_removed = 0", dbesc(NICK));
if (!$c) { echo 'SKIP  needs the throwaway channel ' . NICK . "\n"; exit(0); }
$uid = intval($c[0]['channel_id']);

$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}
function step(string $who, string $cls, string $verb, string $arg = '', array $get = [], array $post = []): array
{
    $cmd = implode(' ', array_map('escapeshellarg',
        [PHP_BINARY, __FILE__, 'step', $who, $cls, $verb, $arg, json_encode($get), json_encode($post)]));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $j = json_decode($out, true);
    if (!is_array($j)) { echo '      raw: ' . substr($out, 0, 400) . "\n"; return []; }
    return $j;
}
function cleanup(int $uid): void
{
    foreach (q("SELECT id FROM item WHERE uid = %d AND title = '%s'", $uid, dbesc(TITLE)) ?: [] as $r) {
        foreach (q('SELECT id FROM item WHERE parent = %d OR id = %d', intval($r['id']), intval($r['id'])) as $i) {
            q('DELETE FROM iconfig WHERE iid = %d', intval($i['id']));
            q('DELETE FROM term WHERE oid = %d AND otype = %d', intval($i['id']), intval(TERM_OBJ_POST));
            q('DELETE FROM item WHERE id = %d', intval($i['id']));
        }
    }
}
$save = fn(array $f) => step('owner', 'Webpages', 'post', '', [],
    $f + ['nick' => NICK, 'title' => TITLE, 'body' => 'Probe.', 'mimetype' => 'text/bbcode', 'scope' => 'public']);
$page = fn(string $who = 'owner') => step($who, 'Webpages', 'get', NICK, ['pagelink' => 'webpages-probe'])['data'] ?? [];
$row  = function () {
    foreach (step('owner', 'Webpages', 'get', NICK)['data'] ?? [] as $p) if ($p['title'] === TITLE) return $p;
    return [];
};
$front = fn(string $who = 'visitor') => step($who, 'Nav', 'get', '', ['channel_nick' => NICK])['data']['front_page'] ?? null;

cleanup($uid);
// The front page is only offered while the Webpages app is installed.
$hadApp = \Zotlabs\Lib\Apps::system_app_installed($uid, 'Webpages');
if (!$hadApp) \Zotlabs\Lib\Apps::app_install($uid, 'Webpages');
$oldFront = (string) get_pconfig($uid, 'spa', 'front_page', '');

$made = $save(['action' => 'create', 'pagetitle' => 'webpages-probe', 'category' => 'one, two,one']);
$iid  = intval($made['data']['iid'] ?? 0);
check('created', $iid > 0);
$uuid = $made['data']['uuid'] ?? '';

$p = $page();
check('categories stored once each', $p['categories'] ?? null, ['one', 'two']);
check('comments off by default',     $p['comments'] ?? null, false);
check('no discussion when off',      isset($p['discussion']), false);
check('list row has categories',     $row()['categories'] ?? null, ['one', 'two']);

$save(['action' => 'update', 'uuid' => $uuid, 'pagetitle' => 'webpages-probe', 'comments' => true]);
$p = $page();
check('update without category keeps them', $p['categories'] ?? null, ['one', 'two']);
check('comments on',                 $p['comments'] ?? null, true);
check('discussion names the page',   $p['discussion']['item']['uuid'] ?? null, $uuid);
check('owner may comment',           $p['discussion']['item']['can_comment'] ?? null, true);
check('a guest reads the discussion', $page('visitor')['discussion']['comments'] ?? null, []);

$c1 = json_decode((string) shell_exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, 'step',
    'owner', 'Item', 'post', $uuid . '/comment', '{}', json_encode(['body' => 'Probe comment'])])) . ' 2>&1'), true);
check('comment posted',              $c1['success'] ?? null, true);
check('comment is listed',           count($page()['discussion']['comments'] ?? []), 1);
$titles = array_column(step('owner', 'Webpages', 'get', NICK)['data'] ?? [], 'iid');
check('comment is not a page',       in_array(intval($c1['iid'] ?? 0), $titles, true), false);

$save(['action' => 'create', 'pagetitle' => 'webpages-probe']);
check('same address gets a number',  isset(step('owner', 'Webpages', 'get', NICK, ['pagelink' => 'webpages-probe-2'])['data']['iid']), true);
$dup = q("SELECT iid FROM iconfig WHERE cat = 'system' AND k = 'WEBPAGE' AND v = 'webpages-probe-2'")[0]['iid'] ?? 0;
q('DELETE FROM iconfig WHERE iid = %d', intval($dup));
q('DELETE FROM item WHERE id = %d AND uid = %d', intval($dup), $uid);

$save(['action' => 'update', 'uuid' => $uuid, 'pagetitle' => 'webpages-probe', 'comments' => false, 'category' => '']);
$p = $page();
check('comments off again',          $p['comments'] ?? null, false);
check('empty category clears',       $p['categories'] ?? null, []);
$it = q('SELECT * FROM item WHERE id = %d', $iid);
check('commenting is closed',        can_comment_on_post($it[0]['owner_xchan'], $it[0]), false);

step('owner', 'Webpages', 'post', '', [], ['action' => 'front_page', 'nick' => NICK, 'iid' => $iid]);
check('row is marked',               $row()['is_front'] ?? null, true);
check('visitor gets the front page', $front(), '/page/' . NICK . '/webpages-probe');
check('owner does not',              $front('owner'), '');
$save(['action' => 'update', 'uuid' => $uuid, 'pagetitle' => 'webpages-probe', 'scope' => 'private']);
check('a private page is not offered', $front(), '');
$r = step('visitor', 'Webpages', 'post', '', [], ['action' => 'front_page', 'nick' => NICK, 'iid' => 0]);
check('a visitor cannot change it',  isset($r['error']), true);
step('owner', 'Webpages', 'post', '', [], ['action' => 'front_page', 'nick' => NICK, 'iid' => 0]);
check('cleared',                     $row()['is_front'] ?? null, false);

unset(\App::$config[$uid]);   // read before the steps wrote the row
set_pconfig($uid, 'spa', 'front_page', $oldFront);
if (!$hadApp) {
    foreach (q("SELECT id FROM app WHERE app_id = '%s' AND app_channel = %d", dbesc(hash('whirlpool', 'Webpages')), $uid) as $a) {
        q('DELETE FROM term WHERE otype = %d AND oid = %d', intval(TERM_OBJ_APP), intval($a['id']));
        q('DELETE FROM app WHERE id = %d', intval($a['id']));
    }
}
cleanup($uid);
echo $fail ? "$fail FAILED\n" : "all checks passed\n";
exit($fail ? 1 : 0);
