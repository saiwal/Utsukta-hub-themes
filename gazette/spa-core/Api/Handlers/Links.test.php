<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Links::extractRefs()/refFromUrl() — the parser behind backlinks, the graph
 * and [[Title]] resolution. Pure, no database.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Links.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';

use Utsukta\SpaCore\Api\Handlers\Links;

$fail = 0;
function check(string $what, bool $ok): void {
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    if (!$ok) $fail++;
}

$z = z_root();
$body = "See [[Home Page|home]] and [[Other]].\n"
    . "[url=$z/articles/me/my-slug]a[/url] [url=/cards/me/abc]c[/url]\n"
    . "$z/display/1234-uuid and $z/item/5678-uuid\n"
    . "foreign https://elsewhere.example/display/nope and $z/articles/someone/x\n"
    . "($z/wiki/me/Notes/Page(20)Two) [url=$z/articles/me/series]idx[/url]";

$refs = Links::extractRefs($body, 'me', null);
// A [[target]] ref's last candidate is its plain-title key.
$flat = array_map(fn($r) => is_array($r) ? end($r['cands']) : $r, $refs);

$files = ['aaaa-1' => ['display_path' => 'my pics/a.jpg'], 'bbbb-2' => ['display_path' => 'b.pdf'], 'cccc-3' => ['display_path' => '']];
check('file by hash',            Links::filesIn("[zmg]$z/photo/aaaa-1-2.jpg[/zmg]", $files, 'me') === ['aaaa-1']);
check('file by encoded path',    Links::filesIn("see $z/cloud/me/my%20pics/a.jpg.", $files, 'me') === ['aaaa-1']);
check('longer name is no match', Links::filesIn("$z/cloud/me/b.pdf.sig", $files, 'me') === []);
check("another channel's cloud", Links::filesIn("$z/cloud/you/b.pdf", $files, 'me') === []);

check('wikilink keeps page, drops label', in_array('t:home page', $flat, true));
check('plain wikilink', in_array('t:other', $flat, true));
check('absolute article link', in_array('a:my-slug', $flat, true));
check('relative card link', in_array('c:abc', $flat, true));
check('display uuid', in_array('u:1234-uuid', $flat, true));
check('item uuid', in_array('u:5678-uuid', $flat, true));
check('wiki page link', in_array('w:Notes/Page(20)Two', $flat, true));
check('foreign host ignored', !in_array('u:nope', $flat, true));
check("other channel's article ignored", !in_array('a:x', $flat, true));
check('series index not an article', !in_array('a:series', $flat, true));
check('no wiki key outside a wiki', $refs[0]['cands'] === ['t:home page']);

// parseTarget: what each [[ ]] form tries, in order.
$p = fn(string $s, ?string $cur = null) => Links::parseTarget($s, $cur)['cands'] ?? null;
check('plain title inside a wiki: same wiki first', $p('Two Words', 'notes') === ['wn:notes/two words', 't:two words']);
check('Wiki/Page: that wiki, then as a title', $p('Self-Hosting services/Matrix') === ['wn:self-hosting services/matrix', 't:self-hosting services/matrix']);
check('Wiki/Page inside a wiki keeps the same-wiki try', $p('A/B', 'w') === ['wn:a/b', 'wn:w/a/b', 't:a/b']);
check('article: slug then title', $p('article:homelab-overview') === ['a:homelab-overview', 'at:homelab-overview']);
check('card: case-insensitive prefix', $p('Card: Garlic Bread') === ['c:Garlic Bread', 'ct:garlic bread']);
check('article: display title drops the prefix', Links::parseTarget('article:My Post', null)['title'] === 'My Post');
check('missing id is the whole target', Links::parseTarget('article:Nope', null)['missing'] === 'missing:article:nope');
check('debris rejected', Links::parseTarget('/i', null) === null && Links::parseTarget('i', null) === null);

$keeps = fn(string $path) => Links::keepsGraph(explode('/', $path));
check('live token, seen and like keep the graph', $keeps('spa/live/token') && $keeps('spa/item/abc/seen') && $keeps('spa/item/abc/like'));
check('a post, edit, comment or article drops it', !$keeps('spa/item') && !$keeps('spa/item/abc/edit') && !$keeps('spa/item/abc/comment') && !$keeps('spa/articles/me'));

check('bbcode list debris is not a wikilink', Links::extractRefs("[[i]] one\n[[/i]] two", 'me', null) === []);

check('backlinks path, display', Links::refFromUrl('/display/abc', null)['key'] === 'u:abc');
check('backlinks path, encoded slug', Links::refFromUrl('/articles/me/caf%C3%A9', null)['key'] === 'a:café');
check('backlinks path, list page', Links::refFromUrl('/articles/me', null) === null);
check('backlinks path, note', Links::refFromUrl('/notepad?note=abc-1', null)['key'] === 'u:abc-1');
check('backlinks path, notepad itself', Links::refFromUrl('/notepad?cat=x', null) === null);
check('note link in a body', Links::extractRefs("see [url=$z/notepad?note=abc-1]n[/url]", 'me', null) === ['u:abc-1']);
check('page: link then title', $p('page:about/team') === ['p:about/team', 'pt:about/team']);
check('webpage path keeps its slashes', Links::refFromUrl('/page/me/about/my%20team', null)['key'] === 'p:about/my team');
check('webpage path needs a page link', Links::refFromUrl('/page/me', null) === null);

check('untitled snippet keeps wikilink text', Links::title(['title' => '', 'body' => 'To do: write [[Fermentation]] and [[card:Brine|the brine]]']) === 'To do: write Fermentation and the brine');
check('untitled snippet strips bbcode', Links::title(['title' => '', 'body' => '[b]Hello[/b] **world**']) === 'Hello world');

// withoutDrafts: drafts, their edges and the [[missing]] only they wrote go; shared missing stays.
$g = Links::withoutDrafts(['index' => [], 'nodes' => [
    ['id' => 'a', 'type' => 'article'], ['id' => 'd', 'type' => 'post', 'draft' => true],
    ['id' => 'missing:x', 'type' => 'missing'], ['id' => 'missing:y', 'type' => 'missing'],
], 'edges' => [
    ['source' => 'd', 'target' => 'a'], ['source' => 'd', 'target' => 'missing:x'],
    ['source' => 'd', 'target' => 'missing:y'], ['source' => 'a', 'target' => 'missing:y'],
]]);
check('drafts stripped', array_column($g['nodes'], 'id') === ['a', 'missing:y'] && count($g['edges']) === 1);

// ...and so do the tags/categories only a draft carried.
$g = Links::withoutDrafts(['index' => [], 'nodes' => [
    ['id' => 'a', 'type' => 'article'], ['id' => 'd', 'type' => 'post', 'draft' => true],
    ['id' => 'tag:x', 'type' => 'tag'], ['id' => 'cat:y', 'type' => 'category'], ['id' => 'tag:z', 'type' => 'tag'],
], 'edges' => [
    ['source' => 'd', 'target' => 'tag:x', 'kind' => 'tag'], ['source' => 'd', 'target' => 'cat:y', 'kind' => 'tag'],
    ['source' => 'a', 'target' => 'tag:z', 'kind' => 'tag'],
]]);
check('draft-only terms stripped', array_column($g['nodes'], 'id') === ['a', 'tag:z']);

exit($fail ? 1 : 0);
