<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Check for GroupOnly: a marked public post's recipients are the groups it
 * mentions, not every connection. Runs core's own collect_recipients(), so it
 * also proves the hook is registered (re-enable the theme if it fails there).
 * Term rows for a synthetic item id are written inside a transaction and
 * rolled back; nothing is delivered.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/GroupOnly.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../vendor/autoload.php';
require_once 'include/items.php';

use Utsukta\SpaCore\Api\GroupOnly;

$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}

$ch    = q("SELECT channel_id, channel_hash FROM channel WHERE channel_address = 'utsuktaspike'");
$group = q("SELECT xchan_hash, xchan_url FROM xchan WHERE xchan_pubforum = 1 AND xchan_deleted = 0 LIMIT 1");
$user  = q("SELECT xchan_hash, xchan_url FROM xchan WHERE xchan_pubforum = 0 AND xchan_deleted = 0 AND xchan_url != '' LIMIT 1");
if (!$ch || !$group || !$user) {
    echo "SKIP  needs channel utsuktaspike and a group xchan\n";
    exit(0);
}
$uid = intval($ch[0]['channel_id']);
$oid = 2147483000;   // no real item has this id

$item = [
    'id' => $oid, 'parent' => $oid, 'uid' => $uid, 'mid' => 'x:grouponly', 'parent_mid' => 'x:grouponly',
    'owner_xchan' => $ch[0]['channel_hash'], 'author_xchan' => $ch[0]['channel_hash'],
    'item_private' => 0, 'public_policy' => '', 'allow_cid' => '', 'allow_gid' => '', 'deny_cid' => '', 'deny_gid' => '',
    'postopts' => 'nopub,' . GroupOnly::OPT,
];

dbq('BEGIN');
foreach ([$group[0], $user[0]] as $x) {
    q("INSERT INTO term (uid, oid, otype, ttype, term, url) VALUES (%d, %d, %d, %d, 'x', '%s')",
        $uid, $oid, TERM_OBJ_POST, TERM_MENTION, dbesc($x['xchan_url']));
}

check('marker parsed from a list', GroupOnly::marked($item));
check('no marker', GroupOnly::marked(['postopts' => 'nopub']), false);
// A group can have several xchans (zot + AP clone) sharing one url: all count.
$found = array_column(GroupOnly::groups($oid), 'abook_xchan');
check('groups() finds the group', in_array($group[0]['xchan_hash'], $found, true));
check('groups() skips the person', in_array($user[0]['xchan_hash'], $found, true), false);

$priv = false;
$r = collect_recipients($item, $priv);
check('marked: group is a recipient', in_array($group[0]['xchan_hash'], $r, true));
check('marked: mentioned person is not (pubcrawl adds `to` later)', in_array($user[0]['xchan_hash'], $r, true), false);

$every = deliverable_abook_xchans($uid);
$leaked = array_values(array_diff(array_intersect($r, $every), [$group[0]['xchan_hash']]));
check('marked: no other connection', $leaked, []);

$item['postopts'] = '';
$r = collect_recipients($item, $priv);
check('unmarked: every connection', array_values(array_diff($every, $r)), []);

// An edit re-links stored mentions (Item::unlinkMentions), or it would drop
// the TERM_MENTION rows and the edit would reach no group at all.
$g = q("SELECT xchan_addr, xchan_url FROM xchan WHERE xchan_hash = '%s'", dbesc($group[0]['xchan_hash']))[0];
$addr = $g['xchan_addr'] ?: $g['xchan_url'];
foreach (['zrl', 'url'] as $bb) {
    check("edit re-links a [$bb] mention",
        \Utsukta\SpaCore\Api\Handlers\Item::unlinkMentions("hi [$bb={$g['xchan_url']}]@G[/$bb] x"), "hi @{{$addr}} x");
}
check('edit leaves an ordinary link alone',
    \Utsukta\SpaCore\Api\Handlers\Item::unlinkMentions('[url=https://example.invalid/x]@x[/url]'), '[url=https://example.invalid/x]@x[/url]');

dbq('ROLLBACK');
exit($fail ? 1 : 0);
