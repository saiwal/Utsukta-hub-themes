<?php
namespace Utsukta\SpaCore\Api;

use Utsukta\SpaCore\Api\Handlers\Links;

/**
 * "Would publishing this show something to people who can't see the original?"
 *
 * An embed is a copy, so whoever reads the host reads it; the composer asks
 * here before publishing (POST /spa/links/audience) and warns. Photos are the
 * mirror case: /photo checks each viewer, so those who lack access see a gap.
 *
 * An ACL here is any row with allow_cid/allow_gid/deny_cid/deny_gid, plus
 * item_private and public_policy where the table has them. When it isn't
 * certain that everyone already has access, the answer is "no": ask.
 */
class EmbedAudience
{
    private const PUBLIC_ACL = ['allow_cid' => '', 'allow_gid' => '', 'deny_cid' => '', 'deny_gid' => '',
        'item_private' => 0, 'public_policy' => ''];

    private static function hashes(?string $s): array
    {
        preg_match_all('/<([^>]+)>/', (string) $s, $m);
        return $m[1];
    }

    public static function isPublic(array $a): bool
    {
        return !intval($a['item_private'] ?? 0) && ($a['public_policy'] ?? '') === ''
            && !$a['allow_cid'] && !$a['allow_gid'] && !$a['deny_cid'] && !$a['deny_gid'];
    }

    private static function isContacts(array $a): bool
    {
        return ($a['public_policy'] ?? '') === 'contacts'
            && !$a['allow_cid'] && !$a['allow_gid'] && !$a['deny_cid'] && !$a['deny_gid'];
    }

    /**
     * Can everyone $host reaches already see $orig? Pure.
     *
     * @param ?array   $host     null = unknown audience
     * @param callable $members  group hash => list of xchans, or null when it can't be expanded
     * @param array    $contacts the channel's connections
     * @param string   $self     the channel itself, which always has access
     */
    public static function covers(array $orig, ?array $host, callable $members, array $contacts, string $self): bool
    {
        if (self::isPublic($orig)) return true;
        if (!$host || self::isPublic($host)) return false;
        if (self::isContacts($host)) return self::isContacts($orig);

        $reach = self::people($host, $members);
        if ($reach === null) return false;
        $reach = array_diff($reach, [$self]);

        if (self::isContacts($orig)) return !array_diff($reach, $contacts);
        $sees = self::people($orig, $members);
        return $sees !== null && !array_diff($reach, $sees);
    }

    /** Who an allow list names, denials taken out; null when that isn't a finite list. */
    private static function people(array $a, callable $members): ?array
    {
        if (!$a['allow_cid'] && !$a['allow_gid']) return null;
        $in  = self::hashes($a['allow_cid']);
        $out = self::hashes($a['deny_cid']);
        foreach (self::hashes($a['allow_gid']) as $g) {
            $m = $members($g);
            if ($m === null) return null;
            $in = array_merge($in, $m);
        }
        foreach (self::hashes($a['deny_gid']) as $g) {
            $m = $members($g);
            if ($m === null) return null;
            $out = array_merge($out, $m);
        }
        return array_values(array_unique(array_diff($in, $out)));
    }

    /** The composer's audience as an ACL: {item: uuid} (inherited) or {scope, allow_cid[], …}. */
    private static function host(array $channel, array $in): ?array
    {
        if (!empty($in['item'])) {
            $r = q("SELECT uid, owner_xchan, allow_cid, allow_gid, deny_cid, deny_gid, item_private, public_policy
                FROM item WHERE uuid = '%s' AND item_deleted = 0 ORDER BY uid = %d DESC LIMIT 1",
                dbesc((string) $in['item']), intval($channel['channel_id']));
            if (!$r) return null;
            // Someone else's restricted thread: only its owner knows who reads it.
            $mine = intval($r[0]['uid']) === intval($channel['channel_id']) && $r[0]['owner_xchan'] === $channel['channel_hash'];
            return $mine || self::isPublic($r[0]) ? $r[0] : null;
        }
        $pack = fn(string $k) => implode('', array_map(fn($h) => '<' . $h . '>',
            array_filter((array) ($in[$k] ?? []), 'is_string')));
        return match ($in['scope'] ?? '') {
            'public'      => self::PUBLIC_ACL,
            'connections' => ['public_policy' => 'contacts', 'item_private' => 1] + self::PUBLIC_ACL,
            'me'          => ['allow_cid' => '<' . $channel['channel_hash'] . '>', 'item_private' => 1] + self::PUBLIC_ACL,
            'custom'      => ['allow_cid' => $pack('allow_cid'), 'allow_gid' => $pack('allow_gid'),
                'deny_cid' => $pack('deny_cid'), 'deny_gid' => $pack('deny_gid'), 'item_private' => 1] + self::PUBLIC_ACL,
            default       => null,
        };
    }

    /**
     * @return array{embeds: list<array>, photos: int} every restricted item
     *   $body embeds by token, `wider` when $audience reaches further than it;
     *   and how many of its photos some readers won't see.
     */
    public static function check(array $channel, string $body, array $audience): array
    {
        $uid  = intval($channel['channel_id']);
        $self = $channel['channel_hash'];
        $host = self::host($channel, $audience);

        $groups  = [];
        $members = function (string $g) use (&$groups, $uid) {
            if (!array_key_exists($g, $groups)) {
                $r = q("SELECT id FROM pgrp WHERE hash = '%s' AND uid = %d AND deleted = 0 LIMIT 1", dbesc($g), $uid);
                $groups[$g] = $r ? array_column(q("SELECT xchan FROM pgrp_member WHERE gid = %d AND uid = %d",
                    intval($r[0]['id']), $uid) ?: [], 'xchan') : null;
            }
            return $groups[$g];
        };
        $contacts = array_column(q("SELECT abook_xchan FROM abook WHERE abook_channel = %d AND abook_self = 0", $uid) ?: [], 'abook_xchan');
        $covers   = fn(array $acl) => self::covers($acl, $host, $members, $contacts, $self);

        $embeds = [];
        preg_match_all('/\[(share|card)=(\d+)\]/i', $body, $m, PREG_SET_ORDER);
        foreach ($m as [, $tag, $id]) {
            $id = intval($id);
            // Own items only: anyone else's restricted item is refused at save.
            $r = q("SELECT * FROM item WHERE id = %d AND uid = %d LIMIT 1", $id, $uid);
            if (!$r || isset($embeds[$id]) || self::isPublic($r[0])) continue;
            $r = $r[0];
            $embeds[$id] = [
                'id'       => $id,
                'title'    => Links::title($r),
                'url'      => z_root() . match (intval($r['item_type'])) {
                    ITEM_TYPE_ARTICLE => '/articles/' . $channel['channel_address'] . '/',
                    ITEM_TYPE_CARD    => '/cards/' . $channel['channel_address'] . '/',
                    default           => '/display/',
                } . $r['uuid'],
                'audience' => self::names($r, $uid, $self),
                'wider'    => !$covers($r),
            ];
        }

        $photos = 0;
        preg_match_all('#/photo/([0-9a-zA-Z-]+?)(?:-\d)?(?:\.\w+)?(?=["\'\]\[)<\s\#?]|$)#', $body, $m);
        foreach (array_unique($m[1]) as $hash) {
            $f = self::attach($hash, $uid);
            // flags & 1: uploaded into a post, so core gives it the post's audience.
            if (!$f || (intval($f['flags']) & 1)) continue;
            for ($i = 0; $f && $i < 20; $i++) {
                if (!$covers($f)) { $photos++; break; }
                $f = $f['folder'] !== '' ? self::attach($f['folder'], $uid) : null;
            }
        }

        return ['embeds' => array_values($embeds), 'photos' => $photos];
    }

    private static function attach(string $hash, int $uid): ?array
    {
        return q("SELECT folder, flags, allow_cid, allow_gid, deny_cid, deny_gid FROM attach
            WHERE hash = '%s' AND uid = %d LIMIT 1", dbesc($hash), $uid)[0] ?? null;
    }

    /** Who may see an item: {scope: me|connections|custom, names[]}. */
    private static function names(array $a, int $uid, string $self): array
    {
        if (self::isContacts($a)) return ['scope' => 'connections', 'names' => []];
        $cids = self::hashes($a['allow_cid']);
        $gids = self::hashes($a['allow_gid']);
        if ($cids === [$self] && !$gids) return ['scope' => 'me', 'names' => []];
        $in = fn(array $h) => "'" . implode("','", array_map('dbesc', $h)) . "'";
        return ['scope' => 'custom', 'names' => array_merge(
            $gids ? array_column(dbq("SELECT gname FROM pgrp WHERE uid = $uid AND hash IN (" . $in($gids) . ')') ?: [], 'gname') : [],
            $cids ? array_column(dbq('SELECT xchan_name FROM xchan WHERE xchan_hash IN (' . $in(array_diff($cids, [$self]) ?: ['']) . ')') ?: [], 'xchan_name') : [],
        )];
    }
}
