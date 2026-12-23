<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Topics: hashtag + category merging, counts, and what a visitor may see.
 * Creates items on the test channel and deletes them.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Topics.test.php
 */
for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once 'include/items.php';
require_once 'include/security.php';
require_once 'include/permissions.php';

use Utsukta\SpaCore\Api\Handlers\Find;
use Utsukta\SpaCore\Api\Handlers\Topics;

session_id('topics-test'); // before any output, or local_channel() stays false
$fail = 0;
function check(string $label, $got, $want = true): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . substr(json_encode($got), 0, 300) . "\n      want " . json_encode($want) . "\n";
}

// Pure parts.
$img = fn(string $b) => Topics::firstImage($b);
check('image: [zmg=url]alt', $img('a [zmg=https://h/a.jpg#grid]alt[/zmg]'), 'https://h/a.jpg');
check('image: [img alt]url', $img('[img alt=&quot;x&quot;]https://h/a.jpg?a=1&amp;b=2[/img]'), 'https://h/a.jpg?a=1&b=2');
check('image: size, then url', $img('[zmg=300x200]https://h/a.jpg[/zmg]'), 'https://h/a.jpg');
check('image: markdown', $img('x ![alt](https://h/a.jpg "t")'), 'https://h/a.jpg');
check('image: html', $img('<p><img class="a" src="/photo/a.jpg"></p>'), '/photo/a.jpg');
check('image: nothing dangerous', $img('[img]javascript:alert(1)[/img]'), null);
check('image: none', $img('text'), null);
check('path keeps a slash, escapes the rest', Topics::path('n', 'a/b c?'), '/topic/n/a/b%20c%3F');
check('teaser drops media', Find::teaser('[zmg=https://h/a.jpg]alt[/zmg] Words', 50), 'Words');

$c = q("SELECT * FROM channel WHERE channel_address = 'utsuktaspike' AND channel_removed = 0 LIMIT 1");
if (!$c) { echo "SKIP  no utsuktaspike channel\n"; exit($fail ? 1 : 0); }
$c = $c[0]; $uid = intval($c['channel_id']);
$as = function (bool $owner) use ($c, $uid) {
    $_SESSION = $owner ? ['uid' => $uid, 'authenticated' => 1, 'account_id' => $c['channel_account_id']] : [];
    \App::$channel = $owner ? $c : null;
    \App::set_observer($owner ? q("SELECT * FROM xchan WHERE xchan_hash = '%s'", dbesc($c['channel_hash']))[0] : null);
};
$as(true);

$made = [];
$name = 'Probe Topic ' . substr(uniqid(), -5);
$make = function (int $type, int $ttype, string $term, array $x = []) use ($c, $uid, &$made): int {
    $uuid = item_message_id(); $mid = z_root() . '/item/' . $uuid;
    $r = item_store($x + ['aid' => $c['channel_account_id'], 'uid' => $uid, 'uuid' => $uuid, 'mid' => $mid, 'parent_mid' => $mid,
        'thr_parent' => $mid, 'owner_xchan' => $c['channel_hash'], 'author_xchan' => $c['channel_hash'],
        'verb' => 'Create', 'obj_type' => 'Note', 'item_type' => $type, 'mimetype' => 'text/bbcode', 'title' => 'T', 'body' => 'Words ' . $uuid,
        'item_origin' => 1, 'item_thread_top' => 1, 'item_wall' => 1, 'plink' => $mid,
        'term' => [['uid' => $uid, 'ttype' => $ttype, 'otype' => TERM_OBJ_POST, 'term' => $term, 'url' => ''],
                   ['uid' => $uid, 'ttype' => TERM_HASHTAG, 'otype' => TERM_OBJ_POST, 'term' => $term . '-side', 'url' => '']]], false, false);
    return $made[] = intval($r['item_id'] ?? 0);
};
register_shutdown_function(function () use (&$made) {
    foreach (array_filter($made) as $id) {
        q('DELETE FROM item WHERE id = %d', $id);
        q('DELETE FROM iconfig WHERE iid = %d', $id);
        q('DELETE FROM term WHERE oid = %d AND otype = %d', $id, intval(TERM_OBJ_POST));
    }
});
$self = '<' . $c['channel_hash'] . '>';
$make(ITEM_TYPE_ARTICLE, TERM_CATEGORY, $name);
$make(ITEM_TYPE_POST, TERM_HASHTAG, mb_strtolower($name));
$make(ITEM_TYPE_ARTICLE, TERM_HASHTAG, $name, ['allow_cid' => $self, 'item_private' => 1]);
$make(ITEM_TYPE_CUSTOM, TERM_CATEGORY, $name, ['allow_cid' => $self, 'item_private' => 1]);
$make(ITEM_TYPE_POST, TERM_HASHTAG, $name, ['allow_cid' => $self, 'item_private' => 2]);
$make(ITEM_TYPE_POST, TERM_HASHTAG, $name, ['author_xchan' => 'someone-else']);

$t   = (new ReflectionClass(Topics::class))->newInstanceWithoutConstructor();
$set = fn(string $p, $v) => (function () use ($p, $v) { $this->$p = $v; })->call($t);
$set('channel', $c); $set('uid', $uid);
$call  = function (string $m, ...$a) use ($t) { $f = new ReflectionMethod($t, $m); $f->setAccessible(true); return $f->invoke($t, ...$a); };
$key   = mb_strtolower($name);
$count = fn(array $terms) => $terms[0]['count'] ?? 0;

check('owner: article ×2, post, note; no DM, no one else\'s', $count($call('terms', $call('types'), $key)), 4);
check('…found by type', array_map(fn($ty) => count($call('items', $ty, $key, 9)), ['article', 'post', 'note', 'card']), [2, 1, 1, 0]);
$rel = $call('terms', $call('types'), $key, true);
check('related: the name beside it, not itself', [count($rel), mb_strtolower($rel[0]['name'])], [1, $key . '-side']);

// ContentList: the same rows, mixed and sorted.
$l = (new ReflectionClass(Utsukta\SpaCore\Api\Handlers\ContentList::class))->newInstanceWithoutConstructor();
(function () use ($c, $uid) { $this->channel = $c; $this->uid = $uid; })->call($l);
$mixed = function (array $types, string $order, int $n = 9) use ($l, $key) {
    $f = new ReflectionMethod($l, 'mixed'); $f->setAccessible(true);
    return $f->invoke($l, $types, $key, $order, $n);
};
foreach ([['Zed', '2020-01-03 00:00:00'], ['apple', '2020-01-02 00:00:00'], ['', '2020-01-01 00:00:00']] as $i => [$title, $at]) {
    q("UPDATE item SET title = '%s', created = '%s' WHERE id = %d", dbesc($title), dbesc($at), $made[$i]);
}
$titles = fn(array $x) => array_map(fn($r) => $r['titled'] ? $r['title'] : '-', $x);
check('mixed: newest first', $titles($mixed(['article', 'post'], 'new')), ['Zed', 'apple', '-']);
check('mixed: oldest first', $titles($mixed(['article', 'post'], 'old')), ['-', 'apple', 'Zed']);
check('mixed: by title, untitled last', $titles($mixed(['article', 'post'], 'title')), ['apple', 'Zed', '-']);
check('mixed: limit', count($mixed(['article', 'post'], 'new', 2)), 2);
check('upcoming on other types falls back to newest', $titles($mixed(['article', 'post'], 'upcoming')), ['Zed', 'apple', '-']);

$day = fn(string $d, string $f = 'Y-m-d H:i:s') => datetime_convert('UTC', 'UTC', $d, $f);
foreach ([
    ['later', $day('now + 3 days'), $day('now + 3 days'), 1, 0], ['over', $day('now - 2 days'), $day('now - 1 day'), 1, 0],
    ['running', $day('now - 1 day'), $day('now + 1 day'), 1, 0], ['allday-today', $day('now', 'Y-m-d 00:00:00'), NULL_DATE, 0, 1],
    ['allday-yesterday', $day('now - 1 day', 'Y-m-d 00:00:00'), $day('now', 'Y-m-d 00:00:00'), 0, 0],
] as [$title, $start, $end, $adjust, $nofinish]) {
    $hash = 'topics-test-' . $title;
    q("INSERT INTO event (uid, event_xchan, event_hash, summary, description, location, dtstart, dtend, adjust, nofinish, etype,
            allow_cid, allow_gid, deny_cid, deny_gid, event_repeat, event_vdata)
        VALUES (%d, '%s', '%s', '%s', '', '', '%s', '%s', %d, %d, 'event', '', '', '', '', '', '')", $uid, dbesc($c['channel_hash']), dbesc($hash), dbesc($title), dbesc($start), dbesc($end), $adjust, $nofinish);
    $make(ITEM_TYPE_POST, TERM_CATEGORY, $name, ['title' => $title, 'resource_type' => 'event', 'resource_id' => $hash]);
}
$up = $titles($mixed(['event'], 'upcoming'));
q("DELETE FROM event WHERE uid = %d AND event_hash LIKE '%s'", $uid, 'topics-test-%');
check('upcoming: running and today count, past ones do not', $up, ['running', 'allday-today', 'later']);

$as(false);
check('visitor: restricted article left out', $titles($mixed(['article', 'post'], 'new')), ['Zed', 'apple']);
check('visitor types have no notes', in_array('note', $call('types'), true), false);
check('visitor: only the two public ones', $count($call('terms', $call('types'), $key)), 2);

echo "\n" . ($fail ? "$fail check(s) failed\n" : "all checks passed\n");
exit($fail ? 1 : 0);
