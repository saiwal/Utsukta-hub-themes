<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Zotlabs\Lib\Config;
use Utsukta\SpaCore\Api\Response;

/**
 * CSRF token for /spa/* writes: an HMAC of the session id, never stored.
 *
 * It used to be a random value kept in $_SESSION, and that lost tokens: core's
 * database session handler doesn't lock, so on a fresh session (right after
 * login) a burst of parallel requests that read the session before the token
 * existed wrote it back without it, and the first POSTs failed with 403 until
 * apiFetch's retry minted another. Derived from the session id, there is
 * nothing to overwrite. A new session id (login, logout) means a new token,
 * which the client's retry on 403 picks up.
 */
class Csrf {

    public function get(): void {
        Response::send(['token' => self::generate()]);
    }

    public static function generate(): string {
        $sid = session_id();
        if ($sid !== '')
            return hash_hmac('sha256', $sid, self::key());
        // No session (CLI): the stored kind.
        if (empty($_SESSION['solidified_csrf']))
            $_SESSION['solidified_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['solidified_csrf'];
    }

    public static function validate(): void {
        $token = (string) ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        $sid = session_id();
        $ok = $token !== '' && (
            ($sid !== '' && hash_equals(hash_hmac('sha256', $sid, self::key()), $token))
            // A token stored by the old scheme (a tab open across the deploy) or by a test.
            || (!empty($_SESSION['solidified_csrf']) && hash_equals((string) $_SESSION['solidified_csrf'], $token))
        );
        if (!$ok)
            Response::error(403, 'Invalid CSRF token');
    }

    /** The hub's HMAC key, made on first use. */
    private static function key(): string {
        $k = (string) Config::Get('spa', 'csrf_key', '');
        if ($k === '') {
            $k = bin2hex(random_bytes(32));
            // ponytail: two very first requests may each store a key; the loser's
            // token then fails once and apiFetch's retry fetches one under the winner's.
            Config::Set('spa', 'csrf_key', $k);
        }
        return $k;
    }
}
