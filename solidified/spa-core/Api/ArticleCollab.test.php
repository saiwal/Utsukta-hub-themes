<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Co-authored articles (Api/ArticleCollab.php, Handlers/Articles.php): an
 * owner names an editor, the editor saves through their own narrower path,
 * a stranger is refused, the history records every save and a restore brings
 * an old version back, and a privacy group named as editor lets its current
 * members edit. A connection granted write_articles submits an article of its
 * own, held for the owner's approval (Moderate) and hidden until then. Uses the throwaway channels utsuktaspike (owner),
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
const REVIEW_GROUP = 'articlecollab-probe-reviewers';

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
    if ($verb === 'moderate') {
        \App::$argv = ['spa', 'moderate', $a3, $a4];
        (new \Utsukta\SpaCore\Api\Handlers\Moderate)->post();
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
        // The review thread: forget() only marks it deleted (federated); drop the rows too.
        $tmid = \Utsukta\SpaCore\Api\ArticleReview::threadMid($uid, $i['uuid']);
        \Utsukta\SpaCore\Api\ArticleCollab::forget($uid, $i['uuid']);
        if ($tmid !== '') {
            foreach (q("SELECT id FROM item WHERE parent_mid = '%s'", dbesc($tmid)) ?: [] as $t) {
                q("DELETE FROM term WHERE oid = %d AND otype = %d", intval($t['id']), intval(TERM_OBJ_POST));
                q("DELETE FROM iconfig WHERE iid = %d", intval($t['id']));
            }
            q("DELETE FROM item WHERE parent_mid = '%s'", dbesc($tmid));
        }
    }
    $ed = q("SELECT channel_hash FROM channel WHERE channel_address = '%s'", dbesc(EDITOR));
    $all = q("SELECT channel_id, channel_hash FROM channel WHERE channel_address IN ('%s', '%s', '%s')", dbesc(OWNER), dbesc(EDITOR), dbesc(STRANGER)) ?: [];
    foreach ($all as $c)
        q("DELETE FROM notify WHERE otype = 'spa_article' AND hash = '%s'", dbesc($c['channel_hash']));
    del_pconfig($uid, 'spa', 'article_reviewers');
    foreach (q("SELECT id FROM pgrp WHERE hash = '%s'", REVIEW_GROUP) ?: [] as $g)
        q("DELETE FROM pgrp_member WHERE gid = %d", intval($g['id']));
    q("DELETE FROM pgrp WHERE hash = '%s'", REVIEW_GROUP);
    if ($ed)
        del_abconfig($uid, $ed[0]['channel_hash'], 'my_perms', 'write_articles');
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

    // ── Contributors: write_articles lets a connection submit its own article ──
    check('stranger may not start an article', step(STRANGER, 'post', ['title' => TITLE, 'body' => 'Spam.'])['error']['status'] ?? null, 403);
    $perm = \Utsukta\SpaCore\Api\ArticlePerms::PERM;
    check('write_articles is a permission (theme re-enabled since the hook was added)',
        array_key_exists($perm, \Zotlabs\Access\Permissions::Perms()), true);
    if (!q("SELECT abook_id FROM abook WHERE abook_channel = %d AND abook_xchan = '%s'", $ouid, dbesc($ch[EDITOR]['channel_hash']))) {
        echo "SKIP  contributor checks: " . EDITOR . " is not a connection of " . OWNER . "\n";
    } else {
        // write_pages alone no longer lets anyone submit; the migration carries an old grant over.
        $edHash  = $ch[EDITOR]['channel_hash'];
        $hadPages = get_abconfig($ouid, $edHash, 'my_perms', 'write_pages');
        set_abconfig($ouid, $edHash, 'my_perms', 'write_pages', 1);
        check('write_pages alone does not allow submitting', step(EDITOR, 'post', ['title' => TITLE, 'body' => 'x'])['error']['status'] ?? null, 403);
        \Utsukta\SpaCore\Api\ArticlePerms::migrate();
        check('migration: write_pages grant copied', get_abconfig($ouid, $edHash, 'my_perms', $perm), '1');
        check('migration: channel limit set', (bool) get_pconfig($ouid, 'perm_limits', $perm), true);
        set_abconfig($ouid, $edHash, 'my_perms', $perm, 0);
        \Utsukta\SpaCore\Api\ArticlePerms::migrate();
        check('migration: never overwrites a later choice', get_abconfig($ouid, $edHash, 'my_perms', $perm), '0');
        check('migration: one row per connection', count(q("SELECT id FROM abconfig WHERE chan = %d AND xchan = '%s' AND cat = 'my_perms' AND k = '%s'",
            $ouid, dbesc($edHash), $perm)), 1);
        $hadPages === false ? del_abconfig($ouid, $edHash, 'my_perms', 'write_pages')
            : set_abconfig($ouid, $edHash, 'my_perms', 'write_pages', $hadPages);
        set_abconfig($ouid, $ch[EDITOR]['channel_hash'], 'my_perms', 'write_articles', 1);
        $c = step(EDITOR, 'post', ['title' => TITLE, 'body' => 'Contributed text.', 'mimetype' => 'text/bbcode']);
        $cuuid = $c['data']['uuid'] ?? '';
        $ciid  = $c['data']['iid'] ?? 0;
        check('contributor submits an article', $c['data']['pending'] ?? null, true);
        $n = q("SELECT seen, msg FROM notify WHERE uid = %d AND hash = '%s' AND otype = 'spa_article' ORDER BY id DESC LIMIT 1",
            $ouid, dbesc($ch[EDITOR]['channel_hash']));
        check('owner notified, unseen', isset($n[0]) && intval($n[0]['seen']) === 0 && str_contains($n[0]['msg'], TITLE), true);
        $a = $single(OWNER, $cuuid);
        check('contributor is its author', $a['author']['hash'] ?? null, $ch[EDITOR]['channel_hash']);
        check('the channel is named as owner', $a['owner']['hash'] ?? null, $ch[OWNER]['channel_hash']);
        check('owner sees it pending', $a['pending'] ?? null, true);
        check('stranger cannot see it before approval', step(STRANGER, 'get', [], $cuuid)['error']['status'] ?? null, 404);
        $list = step(EDITOR, 'get');
        check('contributor\'s list holds their submission', in_array($cuuid, array_column($list['data'] ?? [], 'uuid'), true), true);
        check('contributor may create (list meta)', $list['meta']['can_create'] ?? null, true);
        check('stranger may not create (list meta)', step(STRANGER, 'get')['meta']['can_create'] ?? null, false);
        check('contributor may edit their own', $single(EDITOR, $cuuid)['can_edit'] ?? null, true);
        step(EDITOR, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => 'Contributed, revised.']);
        $a = $single(OWNER, $cuuid);
        check('contributor\'s edit stored', $a['body'] ?? null, 'Contributed, revised.');
        check('author not listed again as co-author', $a['authors'] ?? null, []);
        check('still pending after an edit', $a['pending'] ?? null, true);
        $an = step(OWNER, 'post', ['uuid' => $cuuid, 'action' => 'comment', 'text' => 'Source?', 'quote' => 'revised', 'nth' => 0], 'review');
        check('owner anchors a comment on the words', (bool) preg_match('/^c[0-9a-f]+$/', $an['data']['anchor'] ?? ''), true);
        check('the marker is in the body', $single(OWNER, $cuuid)['body'] ?? null, 'Contributed, [comment=' . ($an['data']['anchor'] ?? '') . ']revised[/comment].');
        check('contributor cannot approve', step(EDITOR, 'moderate', [], (string) $ciid, 'approve')['data']['success'] ?? null, null);
        check('owner approves', step(OWNER, 'moderate', [], (string) $ciid, 'approve')['data']['success'] ?? null, true);
        check('published: no longer pending', $single(OWNER, $cuuid)['pending'] ?? null, false);
        check('published: markers stripped', $single(OWNER, $cuuid)['body'] ?? null, 'Contributed, revised.');
        // The audience is the channel's default ACL (as core), so no "stranger can read" here.
        check('published: the collection Add was stored for delivery', (bool) q("SELECT id FROM item WHERE uid = %d AND verb = 'Add' AND parent_mid = '%s'",
            $ouid, dbesc($a['mid'] ?? '')), true);
        // Published: old revisions and stale editors can't bring the markers back, and the owner hears of the author's edits.
        $liveNotes = fn() => intval(q("SELECT count(*) AS n FROM notify WHERE uid = %d AND otype = 'spa_article' AND seen = 0 AND msg LIKE '%s'",
            $ouid, dbesc('%edited the published article%'))[0]['n']);
        $marked = 'Contributed, [comment=' . $an['data']['anchor'] . ']revised[/comment].';
        step(OWNER, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => $marked . ' Owner.', 'lang' => 'en']);
        check('owner\'s stale save: markers stripped', $single(OWNER, $cuuid)['body'] ?? null, 'Contributed, revised. Owner.');
        check('owner\'s own edit: no notice', $liveNotes(), 0);
        step(EDITOR, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => $marked . ' Author.']);
        check('author\'s stale save: markers stripped', $single(OWNER, $cuuid)['body'] ?? null, 'Contributed, revised. Author.');
        check('author edits a published article: owner told', $liveNotes(), 1);
        step(EDITOR, 'post', ['post_id' => $ciid, 'title' => TITLE, 'body' => 'Contributed, revised.']);
        check('again while unread: still one notice', $liveNotes(), 1);
        $hist = q("SELECT id, v FROM pconfig WHERE uid = %d AND cat = 'spa_article_history' AND k = '%s'", $ouid, dbesc($cuuid))[0];
        $hv = json_decode($hist['v'], true);
        $hv[0] = ['body' => $marked . ' Old.', 'at' => '2020-01-01 00:00:00'] + $hv[0];
        q("UPDATE pconfig SET v = '%s' WHERE id = %d", dbesc(json_encode($hv)), intval($hist['id']));
        step(EDITOR, 'post', ['uuid' => $cuuid, 'at' => '2020-01-01 00:00:00'], 'restore');
        check('restored revision: markers stripped', $single(OWNER, $cuuid)['body'] ?? null, 'Contributed, revised. Old.');
        check('approval logged', end($single(OWNER, $cuuid)['review']['log'])['action'] ?? null, 'approved');

        // ── Review: a reviewers group, changes asked, resubmitted, declined ──
        $notices = fn(string $nick) => intval(q("SELECT count(*) AS n FROM notify WHERE uid = %d AND otype = 'spa_article' AND seen = 0",
            intval($ch[$nick]['channel_id']))[0]['n']);
        q("INSERT INTO pgrp (hash, uid, visible, gname) VALUES ('%s', %d, 0, '%s')", REVIEW_GROUP, $ouid, dbesc(TITLE . ' reviewers'));
        $rgid = intval(q("SELECT id FROM pgrp WHERE hash = '%s'", REVIEW_GROUP)[0]['id']);
        q("INSERT INTO pgrp_member (uid, gid, xchan) VALUES (%d, %d, '%s')", $ouid, $rgid, dbesc($ch[STRANGER]['channel_hash']));
        set_pconfig($ouid, 'spa', 'article_reviewers', REVIEW_GROUP);

        $r2 = step(EDITOR, 'post', ['title' => TITLE, 'body' => 'Second draft.']);
        $ruuid = $r2['data']['uuid'] ?? '';
        // The review thread: a private post of the channel to the author + the group, mentioning whom each note concerns.
        $tmid = \Utsukta\SpaCore\Api\ArticleReview::threadMid($ouid, $ruuid);
        $tp   = q("SELECT * FROM item WHERE mid = '%s' AND uid = %d", dbesc($tmid), $ouid);
        check('submission opens the review thread', [intval($tp[0]['item_private'] ?? 0), $tp[0]['allow_gid'] ?? null, $tp[0]['allow_cid'] ?? null],
            [1, '<' . REVIEW_GROUP . '>', '<' . $ch[EDITOR]['channel_hash'] . '>']);
        $mentions = fn(string $mid) => array_column(q("SELECT term.url FROM term INNER JOIN item ON item.id = term.oid
            WHERE item.mid = '%s' AND item.uid = %d AND term.otype = %d AND term.ttype = %d", dbesc($mid), $ouid, TERM_OBJ_POST, TERM_MENTION) ?: [], 'url');
        $urlOf = fn(string $nick) => q("SELECT xchan_url FROM xchan WHERE xchan_hash = '%s'", dbesc($ch[$nick]['channel_hash']))[0]['xchan_url'];
        check('the thread mentions the group reviewer, not the author', $mentions($tmid), [$urlOf(STRANGER)]);
        $lastNote = fn() => q("SELECT mid, body FROM item WHERE parent_mid = '%s' AND uid = %d AND mid != parent_mid AND verb != 'Add' ORDER BY id DESC LIMIT 1", dbesc($tmid), $ouid)[0] ?? [];
        $rv = $single(STRANGER, $ruuid);
        check('group reviewer sees the pending article', $rv['uuid'] ?? null, $ruuid);
        check('group reviewer may review', $rv['review']['can_review'] ?? null, true);
        check('group reviewer may not decide', $rv['review']['can_decide'] ?? null, false);
        check('owner may decide', $single(OWNER, $ruuid)['review']['can_decide'] ?? null, true);
        check('group reviewer\'s approve refused', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'approve'], 'review')['error']['status'] ?? null, 403);
        check('group reviewer\'s decline refused', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'decline'], 'review')['error']['status'] ?? null, 403);
        check('still held after it', $single(OWNER, $ruuid)['pending'] ?? null, true);
        check('the author may not review', $single(EDITOR, $ruuid)['review']['can_review'] ?? null, false);
        check('reviewer\'s list holds it', in_array($ruuid, array_column(step(STRANGER, 'get')['data'] ?? [], 'uuid'), true), true);

        step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'Tighten the intro.'], 'review');
        check('reviewer comment reaches the author (mentioned in the thread)', $mentions($lastNote()['mid'] ?? ''), [$urlOf(EDITOR)]);
        check('the note carries the comment', str_contains($lastNote()['body'] ?? '', '[quote]Tighten the intro.[/quote]'), true);
        $t = step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'Which draft?', 'quote' => 'draft', 'nth' => 0], 'review');
        $tid = $t['data']['anchor'] ?? '';
        check('reviewer starts a thread on the text', $tid !== '', true);
        check('author replies in it', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'The second.', 'anchor' => $tid], 'review')['data']['anchor'] ?? null, $tid);
        check('reply to an unknown thread refused', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'x', 'anchor' => 'cnope'], 'review')['error']['status'] ?? null, 403);
        check('words not in the text refused', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'x', 'quote' => 'not there', 'nth' => 0], 'review')['error']['status'] ?? null, 409);
        check('nth past the last copy refused', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'comment', 'text' => 'x', 'quote' => 'Second', 'nth' => 3], 'review')['error']['status'] ?? null, 409);
        check('thread resolved', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'resolve', 'anchor' => $tid], 'review')['data']['state'] ?? null, 'submitted');
        $log = $single(OWNER, $ruuid)['review']['log'] ?? [];
        check('thread keeps its quote', $log[2]['quote'] ?? null, 'draft');
        check('reply and resolve carry the anchor', [$log[3]['anchor'] ?? null, $log[4]['action'] ?? null], [$tid, 'resolved']);
        check('a reply is noted in the thread, mentioning the other side', $mentions($lastNote()['mid'] ?? ''), [$urlOf(STRANGER)]);
        check('the note quotes the words', str_contains($lastNote()['body'] ?? '', '“draft”'), true);
        // Someone answers in the thread from their stream: it shows in the panel.
        $parentRow = q("SELECT * FROM item WHERE mid = '%s' AND uid = %d", dbesc($tmid), $ouid)[0];
        $ruuid2 = new_uuid();
        item_store(['uid' => $ouid, 'aid' => $parentRow['aid'], 'uuid' => $ruuid2, 'mid' => z_root() . '/item/' . $ruuid2,
            'parent_mid' => $tmid, 'thr_parent' => $tmid, 'author_xchan' => $ch[STRANGER]['channel_hash'], 'owner_xchan' => $ch[OWNER]['channel_hash'],
            'body' => 'Answered from my stream.', 'mimetype' => 'text/bbcode', 'verb' => 'Create', 'obj_type' => 'Note',
            'allow_gid' => $parentRow['allow_gid'], 'allow_cid' => $parentRow['allow_cid'], 'item_private' => 1], false, false);
        $tr = array_values(array_filter($single(EDITOR, $ruuid)['review']['log'] ?? [], fn($e) => $e['thread']));
        check('a thread answer joins the review log', [$tr[0]['text'] ?? null, $tr[0]['by']['hash'] ?? null], ['Answered from my stream.', $ch[STRANGER]['channel_hash']]);
        check('author may not ask for changes', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'changes'], 'review')['error']['status'] ?? null, 403);
        check('resubmit before changes were asked is refused', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'resubmit'], 'review')['error']['status'] ?? null, 403);
        check('reviewer asks for changes', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'changes', 'text' => 'Needs sources.'], 'review')['data']['state'] ?? null, 'changes');
        check('author may resubmit now', $single(EDITOR, $ruuid)['review']['can_resubmit'] ?? null, true);
        $before = $notices(OWNER);
        check('author resubmits', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'resubmit'], 'review')['data']['state'] ?? null, 'resubmitted');
        check('resubmission reaches the owner', $notices(OWNER), $before + 1);
        // (Thread answers sort by time, and the steps here share a second: leave them out.)
        $own = array_values(array_filter($single(OWNER, $ruuid)['review']['log'] ?? [], fn($e) => !$e['thread']));
        check('log: submitted, comments, resolve, changes, resubmitted', array_column($own, 'action'),
            ['submitted', 'comment', 'comment', 'comment', 'resolved', 'changes', 'resubmitted']);
        check('log keeps the note', $own[5]['text'] ?? null, 'Needs sources.');

        q("DELETE FROM pgrp_member WHERE gid = %d", $rgid);
        check('out of the group: may not review', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'changes'], 'review')['error']['status'] ?? null, 403);
        check('out of the group: may not see it', step(STRANGER, 'get', [], $ruuid)['error']['status'] ?? null, 404);
        q("INSERT INTO pgrp_member (uid, gid, xchan) VALUES (%d, %d, '%s')", $ouid, $rgid, dbesc($ch[STRANGER]['channel_hash']));

        check('owner declines', step(OWNER, 'post', ['uuid' => $ruuid, 'action' => 'decline', 'text' => 'Not for us.'], 'review')['data']['state'] ?? null, 'declined');
        $a = $single(EDITOR, $ruuid);
        check('declined: the author still has it', $a['declined'] ?? null, true);
        check('declined: no more review actions', $a['review']['can_comment'] ?? null, false);
        check('declined: reviewers no longer see it', step(STRANGER, 'get', [], $ruuid)['error']['status'] ?? null, 404);
        check('declined: out of the Moderate queue', (bool) q("SELECT id FROM item WHERE uuid = '%s' AND item_blocked = %d", dbesc($ruuid), intval(ITEM_MODERATED)), false);

        check('declined: the author may resubmit', $a['review']['can_resubmit'] ?? null, true);
        check('declined: a reviewer may not', step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'resubmit'], 'review')['error']['status'] ?? null, 403);
        del_abconfig($ouid, $ch[EDITOR]['channel_hash'], 'my_perms', 'write_articles');
        check('declined: not without write_articles', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'resubmit'], 'review')['error']['status'] ?? null, 403);
        set_abconfig($ouid, $ch[EDITOR]['channel_hash'], 'my_perms', 'write_articles', 1);
        check('declined: resubmitted', step(EDITOR, 'post', ['uuid' => $ruuid, 'action' => 'resubmit', 'text' => 'Reworked.'], 'review')['data']['state'] ?? null, 'resubmitted');
        $rv = $single(STRANGER, $ruuid);
        check('back under review', [$rv['pending'] ?? null, $rv['review']['can_review'] ?? null], [true, true]);
        $cr = step(STRANGER, 'post', ['uuid' => $ruuid, 'action' => 'changes', 'text' => 'Reword.', 'quote' => 'Second', 'nth' => 0], 'review')['data'] ?? [];
        check('changes asked on words of the text', [$cr['state'] ?? null, (bool) preg_match('/^c[0-9a-f]+$/', $cr['anchor'] ?? '')], ['changes', true]);
        $a = $single(EDITOR, $ruuid);
        check('those words are marked', str_contains($a['body'] ?? '', '[comment=' . ($cr['anchor'] ?? '') . ']Second[/comment]'), true);
        $e = array_values(array_filter($a['review']['log'] ?? [], fn($e) => $e['anchor'] === ($cr['anchor'] ?? '')))[0] ?? [];
        check('the request keeps its words', [$e['action'] ?? null, $e['quote'] ?? null, $e['text'] ?? null], ['changes', 'Second', 'Reword.']);

        del_abconfig($ouid, $ch[EDITOR]['channel_hash'], 'my_perms', 'write_articles');
        check('without write_articles the contributor may no longer edit', $single(EDITOR, $cuuid)['can_edit'] ?? null, false);
    }
} finally {
    cleanup();
}

echo $fail ? "\n$fail failed\n" : "\nall passed\n";
exit($fail ? 1 : 0);
