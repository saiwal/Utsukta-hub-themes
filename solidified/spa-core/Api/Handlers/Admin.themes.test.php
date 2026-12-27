<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Self-check for the Admin → Themes toggle: it must run the theme's own
 * enable/disable (routes + hooks), not just rewrite allowed_themes. Toggles
 * the theme that owns /spa off and on again, then restores the hub.
 *
 *   php spa-core/Api/Handlers/Admin.themes.test.php
 */
$dir = __DIR__;
while ($dir !== '/' && !is_file("$dir/include/cli_startup.php")) $dir = dirname($dir);
chdir($dir);
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Handlers\Admin;
use Utsukta\SpaCore\Api\SpaTheme;
use Zotlabs\Lib\Config;

// Child: one toggle (Response::send exits).
if (($argv[1] ?? '') === 'toggle') {
    Auth::$parsedBody = ['action' => 'toggle', 'theme' => $argv[2]];
    (new ReflectionMethod(Admin::class, 'postThemes'))->invoke((new ReflectionClass(Admin::class))->newInstanceWithoutConstructor());
    exit;
}

$allowed = (string) Config::Get('system', 'allowed_themes', '');
$me = SpaTheme::owner();
if ($me === null || !in_array($me, array_map('trim', explode(',', $allowed)), true)) { echo "no enabled theme owns /spa\n"; exit(2); }

$fail = 0;
$check = function (string $l, bool $ok) use (&$fail) { echo ($ok ? 'ok    ' : 'FAIL  ') . "$l\n"; if (!$ok) $fail++; };
$hooks = fn() => count(q("SELECT id FROM hook WHERE file LIKE '%s'", dbesc("view/theme/$me/hooks/%")) ?: []);
$toggle = fn() => shell_exec(PHP_BINARY . ' ' . escapeshellarg(__FILE__) . ' toggle ' . escapeshellarg($me) . ' 2>&1');
// Fresh read: the child wrote the routes, this process has the old config cached.
$owner = function () { unset(App::$config['system']); Config::Load('system'); return SpaTheme::owner(); };

try {
    $toggle();
    $check('disable drops the theme\'s hooks', $hooks() === 0);
    $check('disable gives up /spa', $owner() !== $me);
    $toggle();
    $o = $owner();
    $check('after enable a theme owns /spa', $o !== null);
} finally {
    $set = new ReflectionMethod(SpaTheme::class, 'set');
    if (($o = $owner()) !== null && $o !== $me) $set->invoke(null, $o, false);
    $set->invoke(null, $me, true);
    Config::Set('system', 'allowed_themes', $allowed);
}
$check('restored', $owner() === $me && $hooks() > 0);
exit($fail ? 1 : 0);
