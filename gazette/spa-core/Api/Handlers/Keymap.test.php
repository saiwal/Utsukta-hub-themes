<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Keymap::validate() — what POST /spa/keymap will store. Pure, no database.
 *
 *   ddev exec php core/extend/theme/utsukta-themes/solidified/spa-core/Api/Handlers/Keymap.test.php
 */

for ($dir = __DIR__; $dir !== '/'; $dir = dirname($dir)) {
    if (file_exists("$dir/include/cli_startup.php")) { chdir($dir); break; }
}
require_once 'include/cli_startup.php';
cli_startup();
require_once __DIR__ . '/../../../vendor/autoload.php';

use Utsukta\SpaCore\Api\Handlers\Keymap;

$fail = 0;
function check(string $what, bool $ok): void {
    global $fail;
    echo ($ok ? 'ok   ' : 'FAIL ') . $what . "\n";
    if (!$ok) $fail++;
}
$km = fn($keys, $enabled = true) => ['version' => 1, 'enabled' => $enabled, 'keys' => $keys];

check('null clears', Keymap::validate(null) === null);
check('all defaults clears', Keymap::validate($km([])) === null);
check('disabled alone is kept', Keymap::validate($km([], false))['enabled'] === false);
$ok = Keymap::validate($km(['list.next' => 'n', 'post.new' => '', 'help.toggle' => '?', 'list.prev' => 'shift+k']));
check('valid keys kept', $ok !== false && (array) $ok['keys'] === ['list.next' => 'n', 'post.new' => '', 'help.toggle' => '?', 'list.prev' => 'shift+k']);
check('uppercase letter (shift) kept', Keymap::validate($km(['list.next' => 'N'])) !== false);
check('two-key sequence kept', Keymap::validate($km(['go.hq' => 'g q'])) !== false);
check('three-key sequence refused', Keymap::validate($km(['go.hq' => 'g q x'])) === false);
check('chord inside a sequence refused', Keymap::validate($km(['go.hq' => 'g mod+q'])) === false);
check('tui named key kept', Keymap::validate($km(['list.page_down' => 'pagedown'])) !== false);
check('word key refused', Keymap::validate($km(['list.next' => 'foo'])) === false);
check('bad modifier refused', Keymap::validate($km(['list.next' => 'hyper+n'])) === false);
check('bad action refused', Keymap::validate($km(['<script>' => 'n'])) === false);
check('non-string key refused', Keymap::validate($km(['list.next' => 3])) === false);
check('wrong version refused', Keymap::validate(['version' => 2, 'enabled' => true, 'keys' => []]) === false);
check('missing enabled refused', Keymap::validate(['version' => 1, 'keys' => []]) === false);
check('too many keys refused', Keymap::validate($km(array_fill_keys(array_map(fn($i) => "a.b$i", range(1, 65)), 'x'))) === false);

exit($fail ? 1 : 0);
