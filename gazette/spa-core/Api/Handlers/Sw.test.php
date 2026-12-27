<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * /spa/sw hands out the worker built for the theme this session's pages use,
 * whichever theme answers /spa, and the one beside the API without one.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Sw.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once dirname(__DIR__, 3) . '/vendor/autoload.php';

use Utsukta\SpaCore\Api\Handlers\Sw;
use Zotlabs\Render\Theme;

$fail = 0;
function check(string $what, bool $ok): void {
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    if (!$ok) $fail++;
}

$built = glob('view/theme/*/assets/sw.js');
if (!$built) { echo "no theme with a service worker is installed\n"; exit(2); }
foreach ($built as $sw) {
    $slug = explode('/', $sw)[2];
    $_SESSION['theme'] = "$slug:some-schema";   // as stored: theme[:schema]
    check("$slug gets its own worker", Sw::script(Theme::current()[0]) === $sw);
}
check('a theme without one gets the worker beside the API',
    Sw::script('redbasic') === dirname(__DIR__, 3) . '/assets/sw.js');

exit($fail ? 1 : 0);
