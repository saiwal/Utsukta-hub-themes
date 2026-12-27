<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Embeds vs. permissions: who the check says would newly see an item, and
 * what the save-time expander then lets through. Creates its own restricted
 * article, card and post rows on the test channel and deletes them.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/EmbedAudience.test.php
 */
for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../vendor/autoload.php';
require_once 'include/items.php';
require_once 'include/security.php';

use Utsukta\SpaCore\Api\EmbedAudience as A;

session_id('embedaudience-test'); // before any output, or local_channel() stays false
$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . substr(json_encode($got), 0, 300) . "\n      want " . json_encode($want) . "\n";
}

// ── covers(): pure ──────────────────────────────────────────────────────────
$acl = fn(string $cid = '', string $gid = '', string $dcid = '', string $policy = '') => ['allow_cid' => $cid, 'allow_gid' => $gid,
    'deny_cid' => $dcid, 'deny_gid' => '', 'public_policy' => $policy, 'item_private' => ($cid || $gid || $policy) ? 1 : 0];
$groups = ['g1' => ['ann', 'bob'], 'g2' => ['ann', 'bob', 'cy']];
$covers = fn($o, $h) => A::covers($o, $h, fn($g) => $groups[$g] ?? null, ['ann', 'bob', 'cy', 'dee'], 'me');
$public = $acl(); $contacts = $acl(policy: 'contacts');
check('public original: always', $covers($public, null));
check('group original, public host: asks', $covers($acl(gid: '<g1>'), $public), false);
check('group original, connections host: asks', $covers($acl(gid: '<g1>'), $contacts), false);
check('same group: fine', $covers($acl(gid: '<g1>'), $acl(gid: '<g1>')));
check('host is a subgroup: fine', $covers($acl(gid: '<g2>'), $acl(gid: '<g1>')));
check('host is a larger group: asks', $covers($acl(gid: '<g1>'), $acl(gid: '<g2>')), false);
check('larger group with the extra person denied: fine', $covers($acl(gid: '<g1>'), $acl(gid: '<g2>', dcid: '<cy>')));
check('a denied reader: asks', $covers($acl(gid: '<g1>', dcid: '<ann>'), $acl(gid: '<g1>')), false);
check('connections original, one connection: fine', $covers($contacts, $acl(cid: '<dee>')));
check('connections original, a stranger: asks', $covers($contacts, $acl(cid: '<zed>')), false);
check('both connections: fine', $covers($contacts, $contacts));
check('only me original, only me host: fine', $covers($acl(cid: '<me>'), $acl(cid: '<me>')));
check('unknown group: asks', $covers($acl(gid: '<g1>'), $acl(gid: '<nope>')), false);
check('unknown host: asks', $covers($acl(gid: '<g1>'), null), false);
check('deny-only original, public host: asks', $covers($acl(dcid: '<ann>'), $public), false);

// ── Real rows ───────────────────────────────────────────────────────────────
$c = q("SELECT * FROM channel WHERE channel_address = 'utsuktaspike' AND channel_removed = 0 LIMIT 1");
if (!$c) { echo "SKIP  no utsuktaspike channel\n"; exit($fail ? 1 : 0); }
$c = $c[0]; $uid = intval($c['channel_id']);
$_SESSION['uid'] = $uid; $_SESSION['authenticated'] = 1; $_SESSION['account_id'] = $c['channel_account_id'];
\App::$channel = $c;
\App::set_observer(q("SELECT * FROM xchan WHERE xchan_hash = '%s'", dbesc($c['channel_hash']))[0]);

$made = [];
$make = function (int $type, array $x = []) use ($c, $uid, &$made): int {
    $uuid = item_message_id(); $mid = z_root() . '/item/' . $uuid; $now = datetime_convert();
    $r = item_store($x + ['aid' => $c['channel_account_id'], 'uid' => $uid, 'uuid' => $uuid, 'mid' => $mid, 'parent_mid' => $mid,
        'thr_parent' => $mid, 'owner_xchan' => $c['channel_hash'], 'author_xchan' => $c['channel_hash'], 'created' => $now,
        'edited' => $now, 'verb' => 'Create', 'obj_type' => 'Note', 'item_type' => $type, 'mimetype' => 'text/bbcode',
        'title' => 'Audience probe', 'summary' => 'Short [b]version', 'body' => '[zmg]' . z_root() . "/photo/x-2.jpg#grid[/zmg] Opening words. " . str_repeat('long ', 200) . 'THE END',
        'item_origin' => 1, 'item_thread_top' => 1, 'item_wall' => 1, 'plink' => $mid,
        'allow_cid' => '<' . $c['channel_hash'] . '>', 'item_private' => 1], false, false);
    $made[] = intval($r['item_id'] ?? 0);
    return end($made);
};
register_shutdown_function(function () use (&$made) {
    foreach (array_filter($made) as $id) {
        q('DELETE FROM item WHERE id = %d', $id);
        q('DELETE FROM iconfig WHERE iid = %d', $id);
        q('DELETE FROM term WHERE oid = %d AND otype = %d', $id, intval(TERM_OBJ_POST));
    }
});
$article = $make(ITEM_TYPE_ARTICLE);
$card    = $make(ITEM_TYPE_CARD);
$foreign = $make(ITEM_TYPE_POST, ['author_xchan' => 'someone-else']);
$dm      = $make(ITEM_TYPE_POST, ['item_private' => 2]);
$open    = $make(ITEM_TYPE_ARTICLE, ['allow_cid' => '', 'item_private' => 0, 'summary' => '']);

$body = "[share=$article]summary[/share] [card=$card][/card] [share=$open][/share]";
$r = A::check($c, $body, ['scope' => 'public']);
check('restricted items are reported, the public one is not', array_column($r['embeds'], 'id'), [$article, $card]);
check('…as wider than the original', array_column($r['embeds'], 'wider'), [true, true]);
check('…and for whom', $r['embeds'][0]['audience']['scope'], 'me');
check('an only-me host needs no question', array_column(A::check($c, $body, ['scope' => 'me'])['embeds'], 'wider'), [false, false]);
check('a restricted item as the host', A::check($c, $body,
    ['item' => q('SELECT uuid FROM item WHERE id = %d', $card)[0]['uuid']])['embeds'][0]['wider'], false);

// What save lets through. Response::error() exits, so ask the predicate it uses.
$h = (new ReflectionClass(\Utsukta\SpaCore\Api\Handlers\Webpages::class))->newInstanceWithoutConstructor();
$call = function (string $m, ...$a) use ($h) { $f = new ReflectionMethod($h, $m); $f->setAccessible(true); return $f->invoke($h, ...$a); };
$row = fn(int $id) => q('SELECT * FROM item WHERE id = %d', $id)[0];
check('restricted article without `own` is refused', $call('buildEmbedBlock', $row($article)), '');
check('…with it, embedded', str_contains($call('buildEmbedBlock', $row($article), consented: true), 'THE END'));
check('someone else\'s restricted post is refused even with it', $call('buildEmbedBlock', $row($foreign), consented: true), '');
check('so is a direct message', $call('buildEmbedBlock', $row($dm), consented: true), '');

$out = $call('expandEmbedTokens', 'text/bbcode', "[share=$article]summary own[/share]");
check('summary view: the summary', str_contains($out, '[nobb]Short [b]version[/nobb]') && !str_contains($out, 'THE END'));
check('summary view: cover without the grid mark', str_contains($out, 'x-2.jpg[/zmg]'));
check('summary view: remembered for editing', str_contains($out, "view='summary'"));
$out = $call('expandEmbedTokens', 'text/bbcode', "[share=$open]summary[/share]");
check('no summary falls back to the opening lines', str_contains($out, 'Opening words.') && !str_contains($out, 'THE END'));
check('no view embeds everything', str_contains($call('expandEmbedTokens', 'text/bbcode', "[share=$open][/share]"), 'THE END'));
check('markdown bodies keep the token', $call('expandEmbedTokens', 'text/markdown', "[share=$open][/share]"), "[share=$open][/share]");

$item  = (new ReflectionClass(\Utsukta\SpaCore\Api\Handlers\Item::class))->newInstanceWithoutConstructor();
$coll  = new ReflectionMethod($item, 'collapseShareTags'); $coll->setAccessible(true);
check('reopening gives the same token back', $coll->invoke($item, $out, $c['channel_hash']), "[share=$open]summary[/share]");

echo "\n" . ($fail ? "$fail check(s) failed\n" : "all checks passed\n");
exit($fail ? 1 : 0);
