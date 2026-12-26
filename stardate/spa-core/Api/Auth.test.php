<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * A post written offline names its author when it is sent later
 * (X-Spa-Observer): it must only pass while that author is signed in.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Auth.test.php
 *
 * Response::error() exits, so each case is a process of its own.
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Utsukta\SpaCore\Api\Auth;

$ch = q("SELECT channel_id, channel_hash FROM channel WHERE channel_removed = 0 AND channel_system = 0 ORDER BY channel_id LIMIT 1");
if (!$ch) { echo "no local channel in this database\n"; exit(2); }
$me = $ch[0]['channel_hash'];

if (isset($argv[1])) {
    [, $signedIn, $author] = $argv;
    session_id('auth-test');
    if ($signedIn) {
        $_SESSION['uid'] = intval($ch[0]['channel_id']);
        $_SESSION['authenticated'] = 1;
        \App::$observer = ['xchan_hash' => $me];
    }
    if ($author !== '') $_SERVER['HTTP_X_SPA_OBSERVER'] = $author;
    echo 'as ' . Auth::requireLoggedIn();
    exit;
}

$fail = 0;
foreach ([
    'no author named'                  => [1, '', "as $me"],
    'its author is signed in'          => [1, $me, "as $me"],
    'another channel is signed in'     => [1, 'someone-else', 'Signed in as another channel'],
    'nobody is signed in'              => [0, $me, 'Authentication required'],
] as $case => [$signedIn, $author, $want]) {
    $got = (string) shell_exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, $signedIn, $author])));
    $ok = str_contains($got, $want);
    echo ($ok ? 'ok   ' : 'FAIL ') . $case . ($ok ? '' : " — got: $got") . "\n";
    if (!$ok) $fail++;
}
exit($fail ? 1 : 0);
