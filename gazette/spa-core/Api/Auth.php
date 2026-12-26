<?php
namespace Utsukta\SpaCore\Api;

use Utsukta\SpaCore\Api\Handlers\Csrf;

class Auth
{
    public static array $parsedBody = [];

    public static function requireLocal(): int
    {
        $uid = local_channel();
        if (!$uid)
            Response::error(401, 'Authentication required');
        return $uid;
    }

    // For GET requests — auth only
    public static function requireLocalGet(): int
    {
        return self::requireLocal();
    }

    // For POST/DELETE — auth + CSRF token + body parsing (JSON or form-data)
    public static function requireLocalJson(): int
    {
        Csrf::validate();
        self::parseJsonBody();
        return self::requireLocal();
    }

    // For multipart POST (file uploads) — auth + CSRF, no JSON content-type required
    public static function requireLocalMultipart(): int
    {
        Csrf::validate();
        return self::requireLocal();
    }

    // Any authenticated viewer — native local channel OR a remote/OWA
    // magic-auth visitor. Use for actions that federate against an existing
    // item (react, comment) rather than ones that need a wall of your own
    // on this server (new post, reshare-to-wall).
    public static function requireLoggedIn(): string
    {
        $hash = get_observer_hash();
        if (!$hash || (!local_channel() && !remote_channel())) {
            Response::error(401, 'Authentication required');
        }
        // A post written offline names its author when it is finally sent
        // (outbox.ts). The session may be another channel's by then, and must
        // not publish it as them.
        $author = (string) ($_SERVER['HTTP_X_SPA_OBSERVER'] ?? '');
        if ($author !== '' && $author !== $hash) {
            Response::error(401, 'Signed in as another channel');
        }
        return $hash;
    }

    // For POST/DELETE — auth (local or remote) + CSRF token + body parsing.
    // Returns the observer's xchan hash (the acting identity).
    public static function requireLoggedInJson(): string
    {
        Csrf::validate();
        self::parseJsonBody();
        return self::requireLoggedIn();
    }

    private static function parseJsonBody(): void
    {
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($ct, 'multipart/form-data') || str_contains($ct, 'application/x-www-form-urlencoded')) {
            // Form submission — PHP populates $_POST automatically.
            self::$parsedBody = $_POST;
        } else {
            self::$parsedBody = json_decode(self::rawBody() ?: '', true) ?? [];
        }
    }

    // The request body as sent — php://input, then the PSR-7 stream buffered
    // by Hubzilla. For callers that verify a signature over the exact bytes.
    public static function rawBody(): string
    {
        $raw = file_get_contents('php://input');
        if (empty($raw) && \App::$request) {
            $stream = \App::$request->getBody();
            if ($stream->isSeekable()) {
                $stream->rewind();
            }
            $raw = (string) $stream;
        }
        return (string) $raw;
    }

    // Account-level auth — for endpoints that may run before any channel is
    // selected (e.g. channel import/creation for a fresh account), so
    // local_channel()-based auth doesn't apply. Returns the account row.
    private static function requireAccount(): array
    {
        $account = \App::get_account();
        if (!$account || intval($account['account_id'] ?? 0) !== intval(get_account_id())) {
            Response::error(403, 'Permission denied');
        }
        return $account;
    }

    // For POST/DELETE at the account level — CSRF + body parsing (JSON or form-data)
    public static function requireAccountJson(): array
    {
        Csrf::validate();
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($ct, 'multipart/form-data') || str_contains($ct, 'application/x-www-form-urlencoded')) {
            self::$parsedBody = $_POST;
        } else {
            $raw = file_get_contents('php://input');
            if (empty($raw) && \App::$request) {
                $stream = \App::$request->getBody();
                if ($stream->isSeekable()) {
                    $stream->rewind();
                }
                $raw = (string) $stream;
            }
            self::$parsedBody = json_decode($raw ?: '', true) ?? [];
        }
        return self::requireAccount();
    }

    // For account-level multipart POST (file uploads) — CSRF only, no JSON content-type required
    public static function requireAccountMultipart(): array
    {
        Csrf::validate();
        return self::requireAccount();
    }

    private static function requireJson(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'GET')
            return;
        $ct = $_SERVER['CONTENT_TYPE'] ?? '';
        if (!str_contains($ct, 'application/json')) {
            Response::error(400, 'Content-Type must be application/json');
        }
    }

    // Anti-bot/anti-CSRF token for anonymous forms (login, register, password
    // reset), issued as its own cookie rather than stored in $_SESSION.
    //
    // Anonymous page loads fire several concurrent requests (nav, pconfig,
    // the form's own token fetch). With no session cookie yet, each one
    // independently opens its own PHP session, and the browser keeps
    // whichever response's Set-Cookie it processes last — which may not be
    // the one the token was written into, so a session-anchored token can
    // silently belong to a session the browser then discards. A dedicated,
    // uniquely-named cookie isn't touched by any of those other requests, so
    // it's immune to that race regardless of how many concurrent anonymous
    // calls exist.
    public static function issueFormToken(string $cookieName): string
    {
        if (!empty($_COOKIE[$cookieName])) {
            return $_COOKIE[$cookieName];
        }
        $token = bin2hex(random_bytes(32));
        setcookie($cookieName, $token, [
            'expires' => time() + 600,
            'path' => '/',
            'secure' => (($_SERVER['HTTPS'] ?? '') !== ''),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        // setcookie() only takes effect on the *next* request — reflect it
        // into this request's superglobal so a same-request read sees it too.
        $_COOKIE[$cookieName] = $token;
        return $token;
    }

    public static function validateFormToken(string $cookieName, string $submitted): bool
    {
        $expected = $_COOKIE[$cookieName] ?? '';
        $ok = $expected !== '' && hash_equals($expected, $submitted);

        // One-time use — clear it whether or not it matched.
        setcookie($cookieName, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => (($_SERVER['HTTPS'] ?? '') !== ''),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[$cookieName]);

        return $ok;
    }
}
