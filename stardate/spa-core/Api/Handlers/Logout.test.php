<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Logging out ends the session, except for a delegate: they get their own
 * back, and `returned` tells LogoutView to leave what belongs to it alone.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Logout.test.php
 *
 * Response::send() exits, so each case is a process of its own.
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

if (isset($argv[1])) {
    session_id('logout-test');
    $_SERVER['HTTP_X_CSRF_TOKEN'] = 'token';
    $_SESSION = ['uid' => 2, 'solidified_csrf' => 'token'];
    if ($argv[1] === 'delegate') $_SESSION += ['delegate' => 'me', 'delegate_push' => ['uid' => 1]];
    \App::$session = new class { public function nuke(): void { $_SESSION = []; } };
    register_shutdown_function(function () { echo ' uid now ' . ($_SESSION['uid'] ?? 'none'); });
    (new \Utsukta\SpaCore\Api\Handlers\Logout())->post();
}

$fail = 0;
foreach ([
    'own session'  => ['"returned":false', 'uid now none'],
    'delegate'     => ['"returned":true', 'uid now 1'],
] as $case => $want) {
    $got = (string) shell_exec(implode(' ', array_map('escapeshellarg', [PHP_BINARY, __FILE__, $case])));
    $ok = !array_filter($want, fn($w) => !str_contains($got, $w));
    echo ($ok ? 'ok   ' : 'FAIL ') . $case . ($ok ? '' : " — got: $got") . "\n";
    if (!$ok) $fail++;
}
exit($fail ? 1 : 0);
