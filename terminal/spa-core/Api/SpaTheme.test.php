<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * SpaTheme: with two spa-core themes enabled exactly one holds /spa and the
 * shared hooks, a non-owner's enable/disable changes nothing, and disabling
 * the owner hands both to the other. Uses a throwaway view/theme/<tmp> and
 * restores routes, hooks and allowed_themes after.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/SpaTheme.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../vendor/autoload.php';

use Utsukta\SpaCore\Api\SpaTheme;
use Zotlabs\Extend\Route;
use Zotlabs\Lib\Config;

$fail = 0;
function check(string $what, bool $ok): void {
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    if (!$ok) $fail++;
}
function spaRoutes(): int {
    return count(array_filter(Route::get(), fn($r) => is_array($r) && $r[1] === 'spa'));
}
function hookRows(string $t): int {
    return count(q("SELECT id FROM hook WHERE file LIKE '%s'", dbesc("view/theme/$t/hooks/%")) ?: []);
}

$me  = basename(dirname(__DIR__, 2));   // this theme's slug, without naming it
$tmp = 'zzspatest';
@mkdir("view/theme/$tmp/mod", 0777, true);
touch("view/theme/$tmp/mod/spa.php");

$routes  = Route::get();
$allowed = Config::Get('system', 'allowed_themes', '');
$sig     = Config::Get('spa', 'hooks_sig');
// Every theme's hook rows, restored as-is in finally: a handover can land on
// any spa-core theme, and deleting only $tmp's rows once left a second,
// live hook set behind (every push and notice fired twice).
$hooks   = q("SELECT * FROM hook WHERE file LIKE 'view/theme/%%/hooks/%%'") ?: [];
// The count to expect is whatever SpaTheme registers, not a copy of it.
$n = count((new ReflectionClassConstant(SpaTheme::class, 'HOOKS'))->getValue());

try {
    // Only the two themes under test are enabled, so a handover can only go
    // to the other one — a hub with more spa-core themes (ddev has five)
    // otherwise hands over to whichever is listed first.
    Config::Set('system', 'allowed_themes', $me);
    // test-php.sh runs every deployed theme's copy, and enable() is a no-op
    // while another theme owns /spa: start from no owner (finally restores).
    if (($o = SpaTheme::owner()) !== null) Route::unregister("view/theme/$o/mod/spa.php", 'spa');
    SpaTheme::enable($me);
    check("$me owns /spa", SpaTheme::owner() === $me && spaRoutes() === 1);
    check("$me has its hooks ($n)", hookRows($me) === $n);

    // An update changed the table: one row missing, one no longer in it.
    q("DELETE FROM hook WHERE hook = 'permissions_list' AND file LIKE '%s'", dbesc("view/theme/$me/hooks/%"));
    register_hook('spa_gone', "view/theme/$me/hooks/gone.php", "{$me}_gone");
    SpaTheme::sync();
    check('sync leaves a known table alone', (bool) q("SELECT id FROM hook WHERE hook = 'spa_gone'"));
    Config::Set('spa', 'hooks_sig', 'old');
    SpaTheme::sync();
    check('sync after an update adds and drops rows', hookRows($me) === $n
        && !q("SELECT id FROM hook WHERE hook = 'spa_gone'")
        && q("SELECT id FROM hook WHERE hook = 'permissions_list' AND file LIKE '%s'", dbesc("view/theme/$me/hooks/%")));

    Config::Set('system', 'allowed_themes', "$me,$tmp");
    SpaTheme::enable($tmp);
    check('second enable leaves owner', SpaTheme::owner() === $me && spaRoutes() === 1 && hookRows($tmp) === 0);

    SpaTheme::disable($me);
    check('owner disable hands over route', SpaTheme::owner() === $tmp && spaRoutes() === 1);
    check('…and hooks', hookRows($me) === 0 && hookRows($tmp) === $n);

    Config::Set('spa', 'hooks_sig', 'old');
    SpaTheme::sync();
    check('a non-owner copy never syncs', Config::Get('spa', 'hooks_sig') === 'old');
    SpaTheme::enable($me);
    check('re-enable of non-owner is a no-op', SpaTheme::owner() === $tmp && hookRows($me) === 0);

    SpaTheme::disable($tmp);
    check('hands back on the other disable', SpaTheme::owner() === $me && hookRows($me) === $n && hookRows($tmp) === 0);

    // Owner vanished from disk without a disable: next enable takes over.
    Config::Set('system', 'allowed_themes', $me);
    SpaTheme::disable($me);
    SpaTheme::enable($tmp);
    unlink("view/theme/$tmp/mod/spa.php");
    SpaTheme::enable($me);
    check('dead owner is replaced', SpaTheme::owner() === $me && spaRoutes() === 1 && hookRows($tmp) === 0);
} finally {
    q("DELETE FROM hook WHERE file LIKE 'view/theme/%%/hooks/%%'");
    foreach ($hooks as $h) {
        q("INSERT INTO hook (id, hook, file, fn, priority, hook_version) VALUES (%d, '%s', '%s', '%s', %d, %d)",
            intval($h['id']), dbesc($h['hook']), dbesc($h['file']), dbesc($h['fn']),
            intval($h['priority']), intval($h['hook_version']));
    }
    Config::Set('system', 'routes', $routes);
    Config::Set('system', 'allowed_themes', $allowed);
    $sig ? Config::Set('spa', 'hooks_sig', $sig) : Config::Delete('spa', 'hooks_sig');
    @unlink("view/theme/$tmp/mod/spa.php");
    @rmdir("view/theme/$tmp/mod");
    @rmdir("view/theme/$tmp");
}

echo $fail ? "$fail failed\n" : "all ok\n";
exit($fail ? 1 : 0);
