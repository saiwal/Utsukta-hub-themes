<?php
if (PHP_SAPI !== 'cli') exit;   // deployed into the web root by the build; never runnable over HTTP
/**
 * Self-check for Admin::addonAuthors. core's get_plugin_info() escape_tags()
 * the addon header, so authors arrive as "Name &lt;email&gt;". Pure:
 *
 *   php spa-core/Api/Handlers/Admin.addons.test.php
 */

require_once __DIR__ . '/Admin.php';
use Utsukta\SpaCore\Api\Handlers\Admin;

$fail = 0;
function check(string $label, $got, $want): void
{
    global $fail;
    if ($got === $want) { echo "ok    $label\n"; return; }
    $fail++;
    echo "FAIL  $label\n      got  " . json_encode($got) . "\n      want " . json_encode($want) . "\n";
}

check('escaped email dropped', Admin::addonAuthors([['name' => 'Mike Macgirvin &lt;mike@macgirvin.com&gt;', 'link' => '']]), 'Mike Macgirvin');
check('no email kept whole',   Admin::addonAuthors([['name' => 'Saiwal (@sk@utsukta.org)', 'link' => '']]), 'Saiwal (@sk@utsukta.org)');
check('several joined',        Admin::addonAuthors([['name' => 'A &lt;a@x&gt;'], ['name' => 'B']]), 'A, B');
check('entities decoded',      Admin::addonAuthors('Jos&eacute; &lt;j@x&gt;'), 'José');
check('none',                  Admin::addonAuthors([]), '');

exit($fail ? 1 : 0);
