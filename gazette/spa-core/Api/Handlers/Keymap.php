<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Response;

/**
 * POST /spa/keymap — the user's keyboard shortcut overrides.
 *
 * Body: { keymap: { version: 1, enabled: bool, keys: { <action>: <key> } } }
 *       { keymap: null } clears them (back to keymap.json's defaults).
 *
 * Only what differs from the defaults is stored; a key of "" turns that
 * action off. Stored as JSON in pconfig cat "spa", key "keymap" and returned
 * to the SPA at boot by GET /spa/pconfig. Action ids are opaque here — the
 * client drops ones it doesn't know — but keys must be keymap notation.
 */
class Keymap
{
    private const MAX_KEYS = 64;
    private const ACTION = '/^[a-z0-9_]{1,32}\.[a-z0-9_]{1,32}$/';
    // Mirrors keyOk() in lib/keymap-rules.ts (keymap.json v2): one step —
    // modifiers, then one character (an uppercase letter is shift+letter), a
    // named key or a digit range — or two plain steps split by a space ("g n").
    // The TUI reads these keys too, so its named keys are allowed.
    private const STEP = '((mod|ctrl|alt|shift)\+){0,3}([^\s+]|\+|enter|space|escape|tab|backtab|backspace|delete|insert|left|right|up|down|home|end|pageup|pagedown|f[1-9]|f1[0-9]|f2[0-4]|\d-\d)';
    private const PLAIN = '([^\s+]|\+)';

    public function post(): void
    {
        $uid = Auth::requireLocalJson();
        $body = Auth::$parsedBody;
        if (!is_array($body) || !array_key_exists('keymap', $body)) {
            Response::error(400, 'Missing keymap');
        }
        $clean = self::validate($body['keymap']);
        if ($clean === false) Response::error(400, 'Invalid keymap');

        if ($clean === null) del_pconfig($uid, 'spa', 'keymap');
        else set_pconfig($uid, 'spa', 'keymap', json_encode($clean));
        Response::send(['status' => 'ok']);
    }

    /** The sanitised prefs, null for "clear" (null or all defaults), false if malformed. */
    public static function validate($km)
    {
        if ($km === null) return null;
        if (!is_array($km) || ($km['version'] ?? null) !== 1 || !is_bool($km['enabled'] ?? null)) return false;
        $keys = $km['keys'] ?? [];
        if (!is_array($keys) || count($keys) > self::MAX_KEYS) return false;
        $clean = [];
        foreach ($keys as $action => $key) {
            if (!is_string($action) || !preg_match(self::ACTION, $action) || !is_string($key)) return false;
            if ($key !== '' && !preg_match('/^(' . self::STEP . '|' . self::PLAIN . ' ' . self::PLAIN . ')$/u', $key)) return false;
            $clean[$action] = $key;
        }
        if ($km['enabled'] && !$clean) return null;
        return ['version' => 1, 'enabled' => $km['enabled'], 'keys' => (object) $clean];
    }
}
