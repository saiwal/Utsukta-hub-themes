<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * write_cards contributors (Cards::contributorPost): without the grant a
 * connection is refused; with it they add a card (published, authored by
 * them, slug ignored), edit and move their own, and are refused on the
 * owner's card and on board config. Uses utsuktaspike (owner) and
 * utsuktafriend (contributor, must be a connection); skips without them.
 * Probe cards and the grant are removed at the end.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Cards.contrib.test.php
 *
 * Response::send()/error() exit, so each handler call runs in its own process.
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';

const OWNER = 'utsuktaspike', CONTRIB = 'utsuktafriend';
const TITLE = 'CardsContrib probe';

// ── Step mode: act as <nick> and make one call ──────────────────────────────
if (($argv[1] ?? '') === 'step') {
    [, , $nick, $verb, $a3] = $argv;
    $payload = json_decode($argv[5] ?? '{}', true) ?: [];
    session_id('cardscontrib-test');
    $ch = q("SELECT * FROM channel WHERE channel_address = '%s' LIMIT 1", dbesc($nick));
    $_SESSION['uid']           = intval($ch[0]['channel_id']);
    $_SESSION['authenticated'] = 1;
    $_SESSION['solidified_csrf']  = 'test-token';
    $_SERVER['HTTP_X_CSRF_TOKEN'] = 'test-token';
    $_SERVER['CONTENT_TYPE']      = 'multipart/form-data';
    $_POST = $payload;
    \App::$channel  = $ch[0];
    \App::$observer = q("SELECT * FROM xchan WHERE xchan_hash = '%s' LIMIT 1", dbesc($ch[0]['channel_hash']))[0];
    \App::$argv = ['spa', 'cards', OWNER, $a3 === '-' ? '' : $a3];
    \App::$argc = 4;
    (new \Utsukta\SpaCore\Api\Handlers\Cards)->$verb();
    exit;
}

// ── Driver ──────────────────────────────────────────────────────────────────
$ch = [];
foreach ([OWNER, CONTRIB] as $n) {
    $r = q("SELECT channel_id, channel_hash FROM channel WHERE channel_address = '%s' AND channel_removed = 0", dbesc($n));
    if (!$r) { echo "SKIP  needs the throwaway channel $n\n"; exit(0); }
    $ch[$n] = $r[0];
}
$ouid = intval($ch[OWNER]['channel_id']);
$cHash = $ch[CONTRIB]['channel_hash'];
if (!q("SELECT abook_id FROM abook WHERE abook_channel = %d AND abook_xchan = '%s'", $ouid, dbesc($cHash))) {
    echo "SKIP  " . CONTRIB . " is not a connection of " . OWNER . "\n"; exit(0);
}

$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}
function step(string $nick, string $verb, array $payload = [], string $a3 = ''): array
{
    $cmd = implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, 'step', $nick, $verb, $a3 ?: '-', json_encode($payload)]));
    $out = (string) shell_exec($cmd . ' 2>&1');
    $j = json_decode($out, true);
    if (!is_array($j)) { echo "      raw: " . substr($out, 0, 400) . "\n"; return []; }
    return $j;
}

$perm = \Utsukta\SpaCore\Api\ArticlePerms::CARDS;
$hadLimit = get_pconfig($ouid, 'perm_limits', $perm);
try {
    check('write_cards is a permission (theme re-enabled since the hook was added)',
        array_key_exists($perm, \Zotlabs\Access\Permissions::Perms()), true);
    \Utsukta\SpaCore\Api\ArticlePerms::migrate();
    check('migration grants nobody', get_abconfig($ouid, $cHash, 'my_perms', $perm), false);
    set_pconfig($ouid, 'perm_limits', $perm, PERMS_SPECIFIC);

    $card = ['title' => TITLE, 'body' => 'Bug: it breaks.', 'category' => 'probe-board', 'deck' => 'Todo', 'slug' => 'probe-slug'];
    check('without the grant: refused', step(CONTRIB, 'post', $card)['error']['status'] ?? null, 403);
    check('without the grant: no can_create', step(CONTRIB, 'get')['meta']['can_create'] ?? null, false);

    set_abconfig($ouid, $cHash, 'my_perms', $perm, 1);
    $c = step(CONTRIB, 'post', $card);
    $cuuid = $c['data']['uuid'] ?? '';
    $ciid  = intval($c['data']['iid'] ?? 0);
    check('contributor adds a card', $cuuid !== '', true);
    $row = q("SELECT * FROM item WHERE id = %d", $ciid)[0] ?? [];
    check('authored by the contributor', $row['author_xchan'] ?? null, $cHash);
    check('owned by the channel', $row['owner_xchan'] ?? null, $ch[OWNER]['channel_hash']);
    check('published, not held', intval($row['item_blocked'] ?? -1), 0);
    check('slug ignored', (bool) q("SELECT id FROM iconfig WHERE iid = %d AND cat = 'system' AND v = 'probe-slug'", $ciid), false);
    check('category set', (bool) q("SELECT tid FROM term WHERE oid = %d AND ttype = %d AND term = 'probe-board'", $ciid, TERM_CATEGORY), true);

    $list = step(CONTRIB, 'get');
    check('can_create in list meta', $list['meta']['can_create'] ?? null, true);
    check('can_edit on own card', step(CONTRIB, 'get', [], $cuuid)['data']['card']['can_edit'] ?? null, true);

    $o = step(OWNER, 'post', ['title' => TITLE, 'body' => 'Owner card.']);
    $ouuid = $o['data']['uuid'] ?? '';
    check('no can_edit on the owner\'s card', step(CONTRIB, 'get', [], $ouuid)['data']['card']['can_edit'] ?? null, false);
    check('owner: can_edit on the contributor\'s card', step(OWNER, 'get', [], $cuuid)['data']['card']['can_edit'] ?? null, true);
    check('may not edit the owner\'s card',
        step(CONTRIB, 'post', ['post_id' => $o['data']['iid'] ?? 0, 'title' => TITLE, 'body' => 'Hijack'])['error']['status'] ?? null, 403);
    check('may not move the owner\'s card',
        step(CONTRIB, 'post', ['uuid' => $ouuid, 'deck' => 'Done', 'order' => 1], 'deck-move')['error']['status'] ?? null, 403);
    check('may not change boards',
        step(CONTRIB, 'post', ['boards' => []], 'kanban-boards')['error']['status'] ?? null, 403);

    check('moves own card', step(CONTRIB, 'post', ['uuid' => $cuuid, 'deck' => 'Done', 'order' => 2], 'deck-move')['data']['deck'] ?? null, 'Done');
    check('edits own card', step(CONTRIB, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => 'Fixed.', 'deck' => 'Done', 'deck_order' => 2])['data']['iid'] ?? null, $ciid);
    $row = q("SELECT body, allow_cid FROM item WHERE id = %d", $ciid)[0] ?? [];
    check('edit saved', $row['body'] ?? null, 'Fixed.');
    check('edit keeps the deck', (bool) q("SELECT id FROM iconfig WHERE iid = %d AND cat = 'card' AND k = 'deck' AND v = 'Done'", $ciid), true);

    del_abconfig($ouid, $cHash, 'my_perms', $perm);
    check('revoked: refused', step(CONTRIB, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => 'x'])['error']['status'] ?? null, 403);
} finally {
    del_abconfig($ouid, $cHash, 'my_perms', $perm);
    $hadLimit === null || $hadLimit === false ? null : set_pconfig($ouid, 'perm_limits', $perm, $hadLimit);
    foreach (q("SELECT id FROM item WHERE uid = %d AND title = '%s'", $ouid, dbesc(TITLE)) ?: [] as $i) {
        q("DELETE FROM iconfig WHERE iid = %d", intval($i['id']));
        q("DELETE FROM term WHERE oid = %d AND otype = %d", intval($i['id']), intval(TERM_OBJ_POST));
        q("DELETE FROM item WHERE id = %d OR parent = %d", intval($i['id']), intval($i['id']));
    }
}

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit($fail ? 1 : 0);
