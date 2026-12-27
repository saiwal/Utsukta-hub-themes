<?php

namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\Concerns\CustomProfileFields;

class Profiles
{
    use CustomProfileFields;

    public function get(): void
    {
        $uid = Auth::requireLocalGet();
        require_once('include/features.php');

        $multi_enabled = (bool) feature_enabled($uid, 'multi_profiles');
        $id  = \App::$argv[2] ?? null;
        $sub = \App::$argv[3] ?? null;

        if ($id && ctype_digit((string) $id)) {
            if ($sub === 'contacts') {
                $this->getProfileContacts($uid, intval($id));
            } else {
                $this->getProfile($uid, intval($id));
            }
        } else {
            $this->listProfiles($uid, $multi_enabled);
        }
    }

    private function listProfiles(int $uid, bool $multi_enabled): void
    {
        $profiles = q(
            "SELECT id, profile_name, is_default, pdesc, fullname
             FROM profile
             WHERE uid = %d
             ORDER BY is_default DESC, profile_name ASC",
            intval($uid)
        );

        $result     = [];
        $default_id = null;
        foreach (($profiles ?: []) as $p) {
            if ($p['is_default']) $default_id = intval($p['id']);
            // When the feature is disabled, expose only the default profile.
            if (!$multi_enabled && !$p['is_default']) continue;
            $result[] = [
                'id'           => intval($p['id']),
                'profile_name' => $p['profile_name'] ?? '',
                'is_default'   => (bool) $p['is_default'],
                'fullname'     => $p['fullname'] ?? '',
                'pdesc'        => $p['pdesc'] ?? '',
            ];
        }

        Response::send($result, [
            'multi_profiles_enabled' => $multi_enabled,
            'default_profile_id'     => $default_id,
        ]);
    }

    private function getProfile(int $uid, int $id): void
    {
        $profile = q(
            "SELECT * FROM profile WHERE id = %d AND uid = %d LIMIT 1",
            intval($id),
            intval($uid)
        );

        if (!$profile) {
            Response::error(404, 'Profile not found');
        }

        Response::send($this->formatProfile($profile[0], $uid));
    }

    private function formatProfile(array $p, int $uid = 0): array
    {
        $avatar_l  = null;
        $cover_url = null;

        if ($uid) {
            require_once('include/channel.php');
            // A non-default profile has its own photo (core stores it in
            // profile.photo); only the default one is the channel avatar.
            $avatar_l  = (!intval($p['is_default']) && !empty($p['photo']))
                ? $p['photo']
                : z_root() . '/photo/profile/l/' . $uid;
            $cover     = get_cover_photo($uid, 'array', PHOTO_RES_COVER_1200);
            $def_cover = \Zotlabs\Lib\Config::Get('system', 'default_cover_photo', 'hubzilla');
            $cover_url = $cover
                ? $cover['url']
                : z_root() . '/images/default_cover_photos/' . $def_cover . '/1200.png';
        }

        return [
            'id'           => intval($p['id']),
            'profile_name' => $p['profile_name'] ?? '',
            'is_default'   => (bool) $p['is_default'],
            'fullname'     => $p['fullname'] ?? '',
            'pdesc'        => $p['pdesc'] ?? '',
            'homepage'     => $p['homepage'] ?? '',
            'hometown'     => $p['hometown'] ?? '',
            'gender'       => $p['gender'] ?? '',
            'dob'          => $p['dob'] ?? '',
            'about'        => Response::decodeEntities($p['about'] ?? ''),
            'keywords'     => $p['keywords'] ?? '',
            'hide_friends' => intval($p['hide_friends'] ?? 0),
            'publish'      => intval($p['publish'] ?? 0),
            'marital'      => $p['marital'] ?? '',
            'sexual'       => $p['sexual'] ?? '',
            'politic'      => $p['politic'] ?? '',
            'religion'     => $p['religion'] ?? '',
            'music'        => $p['music'] ?? '',
            'book'         => $p['book'] ?? '',
            'tv'           => $p['tv'] ?? '',
            'film'         => $p['film'] ?? '',
            'interest'     => $p['interest'] ?? '',
            'romance'      => $p['romance'] ?? '',
            'employment'   => $p['employment'] ?? '',
            'education'    => $p['education'] ?? '',
            'likes'        => $p['likes'] ?? '',
            'dislikes'     => $p['dislikes'] ?? '',
            'contact'      => $p['contact'] ?? '',
            'channels'     => $p['channels'] ?? '',
            'address'      => $p['address'] ?? '',
            'locality'     => $p['locality'] ?? '',
            'region'       => $p['region'] ?? '',
            'postal_code'  => $p['postal_code'] ?? '',
            'country_name' => $p['country_name'] ?? '',
            // Core links a matched connection's name as <a href>; edit the text.
            'partner'      => strip_tags($p['partner'] ?? ''),
            'howlong'      => self::howlongDate($p['howlong'] ?? ''),
            'avatar_l'     => $avatar_l,
            'cover_url'    => $cover_url,
            'custom_fields' => $uid
                ? $this->customProfileFields($uid, $p['profile_guid'] ?? '', (bool) feature_enabled($uid, 'advanced_profiles'))
                : [],
        ];
    }

    public function post(): void
    {
        $uid  = Auth::requireLocalJson();
        $data = Auth::$parsedBody;

        require_once('include/features.php');
        $multi_enabled = feature_enabled($uid, 'multi_profiles');

        $segment = \App::$argv[2] ?? null;
        $action  = \App::$argv[3] ?? null;

        // Delete carries no body (the client sends {}, which decodes to []).
        if (!$data && $action !== 'delete') {
            Response::error(400, 'Invalid JSON body');
        }

        if ($segment === 'new') {
            if (!$multi_enabled)
                Response::error(403, 'Multiple profiles feature is not enabled');
            $this->createProfile($uid, $data);
        } elseif ($segment && ctype_digit((string) $segment) && $action === 'delete') {
            if (!$multi_enabled)
                Response::error(403, 'Multiple profiles feature is not enabled');
            $this->deleteProfile($uid, intval($segment));
        } elseif ($segment && ctype_digit((string) $segment) && $action === 'contacts') {
            $this->toggleProfileContact($uid, intval($segment), $data);
        } elseif ($segment && ctype_digit((string) $segment)) {
            $this->updateProfile($uid, intval($segment), $data);
        } else {
            Response::error(400, 'Invalid request');
        }
    }

    private function createProfile(int $uid, array $data): void
    {
        $default = q(
            "SELECT * FROM profile WHERE uid = %d AND is_default = 1 LIMIT 1",
            intval($uid)
        );

        $profile_name = notags(trim($data['profile_name'] ?? 'New Profile'));
        if (!$profile_name) $profile_name = 'New Profile';

        $guid = new_uuid();

        // profile_store_lowlevel(), not a hand-rolled INSERT: it fills every
        // column the table expects, and it is what sets `aid` — a profile row
        // written without one is detached from its account. Core also copies
        // photo/thumb from the default profile, so a new profile shows the
        // channel's avatar instead of nothing (Zotlabs\Module\Profiles::init).
        require_once('include/channel.php');

        $d = $default ? $default[0] : [];
        profile_store_lowlevel([
            'aid'          => intval($d['aid'] ?? 0) ?: intval(get_account_id()),
            'uid'          => intval($uid),
            'profile_guid' => $guid,
            'profile_name' => $profile_name,
            'is_default'   => 0,
            'hide_friends' => 0,
            'fullname'     => $d['fullname'] ?? '',
            'photo'        => $d['photo']    ?? '',
            'thumb'        => $d['thumb']    ?? '',
            'pdesc'        => $d['pdesc']    ?? '',
            'homepage'     => $d['homepage'] ?? '',
            'hometown'     => $d['hometown'] ?? '',
            'gender'       => $d['gender']   ?? '',
            'dob'          => $d['dob']      ?? '',
            'about'        => $d['about']    ?? '',
            'keywords'     => $d['keywords'] ?? '',
        ]);

        $row = q(
            "SELECT id FROM profile WHERE uid = %d AND profile_guid = '%s' LIMIT 1",
            intval($uid),
            dbesc($guid)
        );

        Response::send(['status' => 'ok', 'id' => $row ? intval($row[0]['id']) : 0]);
    }

    private function updateProfile(int $uid, int $id, array $data): void
    {
        $profile = q(
            "SELECT * FROM profile WHERE id = %d AND uid = %d LIMIT 1",
            intval($id),
            intval($uid)
        );

        if (!$profile) {
            Response::error(404, 'Profile not found');
        }

        $p          = $profile[0];
        $is_default = (bool) $p['is_default'];

        $f = [
            'profile_name' => notags(trim($data['profile_name'] ?? $p['profile_name'])),
            'fullname'     => notags(trim($data['fullname']     ?? $p['fullname'])),
            'pdesc'        => notags(trim($data['pdesc']        ?? $p['pdesc'])),
            'homepage'     => notags(trim($data['homepage']     ?? $p['homepage'])),
            'hometown'     => notags(trim($data['hometown']     ?? $p['hometown'])),
            'gender'       => notags(trim($data['gender']       ?? $p['gender'])),
            'dob'          => notags(trim($data['dob']          ?? $p['dob'])),
            'about'        => escape_tags($data['about']        ?? $p['about']),
            // Space- or comma-separated in; stored as "a, b, c" so both core's
            // directory sync (splits on spaces, trims commas) and Profile.php read it.
            'keywords'     => implode(', ', preg_split('/[\s,]+/', notags(trim($data['keywords'] ?? $p['keywords'])), -1, PREG_SPLIT_NO_EMPTY)),
            'hide_friends' => intval($data['hide_friends']      ?? $p['hide_friends']),
            'publish'      => intval($data['publish']           ?? $p['publish']),
            'marital'      => notags(trim($data['marital']      ?? $p['marital'])),
            'sexual'       => notags(trim($data['sexual']       ?? $p['sexual'])),
            'politic'      => notags(trim($data['politic']      ?? $p['politic'])),
            'religion'     => notags(trim($data['religion']     ?? $p['religion'])),
            'music'        => notags(trim($data['music']        ?? $p['music'])),
            'book'         => notags(trim($data['book']         ?? $p['book'])),
            'tv'           => notags(trim($data['tv']           ?? $p['tv'])),
            'film'         => notags(trim($data['film']         ?? $p['film'])),
            'interest'     => notags(trim($data['interest']     ?? $p['interest'])),
            'romance'      => notags(trim($data['romance']      ?? $p['romance'])),
            'employment'   => notags(trim($data['employment']   ?? $p['employment'])),
            'education'    => notags(trim($data['education']    ?? $p['education'])),
            'likes'        => notags(trim($data['likes']        ?? $p['likes'])),
            'dislikes'     => notags(trim($data['dislikes']     ?? $p['dislikes'])),
            'contact'      => notags(trim($data['contact']      ?? $p['contact'])),
            'channels'     => notags(trim($data['channels']     ?? $p['channels'])),
            'address'      => notags(trim($data['address']      ?? $p['address'])),
            'locality'     => notags(trim($data['locality']     ?? $p['locality'])),
            'region'       => notags(trim($data['region']       ?? $p['region'])),
            'postal_code'  => notags(trim($data['postal_code']  ?? $p['postal_code'])),
            'country_name' => notags(trim($data['country_name'] ?? $p['country_name'])),
            // ponytail: plain text; core also turns a matching connection's
            // name into a link — add that lookup if anyone misses it.
            'partner'      => notags(trim($data['partner']      ?? strip_tags($p['partner']))),
        ];

        // A date input sends YYYY-MM-DD or ''; '' is "not set" (the null date).
        $howlong = trim($data['howlong'] ?? self::howlongDate($p['howlong']));
        $f['howlong'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $howlong)
            ? $howlong . ' 00:00:00'
            : \DBA::$dba->get_null_date();

        // Addons see the submitted fields, as with core's profile form.
        $hookdata = $data;
        call_hooks('profile_post', $hookdata);

        // #tags and @mentions become links in the free-text fields, as in core.
        require_once('include/text.php');
        foreach (['about', 'likes', 'dislikes', 'interest', 'contact', 'channels', 'music',
                  'book', 'tv', 'film', 'romance', 'employment', 'education'] as $k) {
            linkify_tags($f[$k], $uid);
        }

        // The vCard served at /profile/<nick>/vcard. Core rebuilds it from
        // scratch on every save the same way.
        $channel = channelx_by_n($uid);
        $vcat    = defined('DEFAULT_VCARD_CAT') ? DEFAULT_VCARD_CAT : 'HOME';
        // Every key update_vcard() reads, so PHP 8 has no undefined-key warnings.
        $f['profile_vcard'] = update_vcard([
            'org' => '', 'note' => '', 'tel' => [], 'tel_type' => [], 'email' => [],
            'email_type' => [], 'impp' => [], 'impp_type' => [],
            'fn'       => $f['fullname'],
            'title'    => $f['pdesc'],
            'photo'    => $channel['xchan_photo_l'] ?? '',
            'adr'      => [['', '', $f['address'], $f['locality'], $f['region'], $f['postal_code'], $f['country_name']]],
            'adr_type' => [$vcat],
            'url'      => [$f['homepage']],
            'url_type' => [$vcat],
        ]);

        q(
            "UPDATE profile SET
             profile_name = '%s', fullname = '%s', pdesc = '%s',
             homepage = '%s', hometown = '%s', gender = '%s', dob = '%s',
             about = '%s', keywords = '%s', hide_friends = %d, publish = %d,
             marital = '%s', sexual = '%s', politic = '%s', religion = '%s',
             music = '%s', book = '%s', tv = '%s', film = '%s',
             interest = '%s', romance = '%s', employment = '%s', education = '%s',
             likes = '%s', dislikes = '%s', contact = '%s', channels = '%s',
             address = '%s', locality = '%s', region = '%s', postal_code = '%s',
             country_name = '%s', partner = '%s', howlong = '%s', profile_vcard = '%s'
             WHERE id = %d AND uid = %d",
            dbesc($f['profile_name']),  dbesc($f['fullname']),   dbesc($f['pdesc']),
            dbesc($f['homepage']),      dbesc($f['hometown']),   dbesc($f['gender']),
            dbesc($f['dob']),           dbesc($f['about']),      dbesc($f['keywords']),
            intval($f['hide_friends']),   intval($f['publish']),
            dbesc($f['marital']),       dbesc($f['sexual']),     dbesc($f['politic']),
            dbesc($f['religion']),
            dbesc($f['music']),         dbesc($f['book']),       dbesc($f['tv']),
            dbesc($f['film']),
            dbesc($f['interest']),      dbesc($f['romance']),    dbesc($f['employment']),
            dbesc($f['education']),
            dbesc($f['likes']),         dbesc($f['dislikes']),
            dbesc($f['contact']),       dbesc($f['channels']),
            dbesc($f['address']),       dbesc($f['locality']),   dbesc($f['region']),
            dbesc($f['postal_code']),   dbesc($f['country_name']),
            dbesc($f['partner']),       dbesc($f['howlong']),    dbesc($f['profile_vcard']),
            intval($id),                intval($uid)
        );

        $this->saveCustomProfileFields(
            $uid,
            $p['profile_guid'] ?? '',
            $data,
            (bool) feature_enabled($uid, 'advanced_profiles')
        );

        if ($is_default) {
            // "Profile updated" post to connections; profile_activity() itself
            // checks the post_profilechange notification setting.
            require_once('include/activities.php');
            [$changes, $value] = self::profileChanges($p, $f);
            profile_activity($changes, $value);

            $ch = q("SELECT channel_hash FROM channel WHERE channel_id = %d LIMIT 1", intval($uid));

            // xchan_name is what every rendered item's author name comes from, so
            // skipping it leaves the old name on every post in the streams.
            if ($f['fullname']) {
                q("UPDATE channel SET channel_name = '%s' WHERE channel_id = %d",
                    dbesc($f['fullname']),
                    intval($uid)
                );

                if ($ch)
                    q("UPDATE xchan SET xchan_name = '%s', xchan_name_date = '%s' WHERE xchan_hash = '%s'",
                        dbesc($f['fullname']),
                        dbesc(datetime_convert()),
                        dbesc($ch[0]['channel_hash'])
                    );
            }

            // Sync xchan_hidden immediately when publish changes
            if ($ch)
                q("UPDATE xchan SET xchan_hidden = %d WHERE xchan_hash = '%s'",
                    intval(1 - $f['publish']),
                    dbesc($ch[0]['channel_hash'])
                );
        }

        // Clone sync + directory/connection refresh, same as postProfileSettings()
        $r = q("SELECT * FROM profile WHERE id = %d AND uid = %d LIMIT 1", intval($id), intval($uid));
        if ($r)
            \Zotlabs\Lib\Libsync::build_sync_packet($uid, ['profile' => $r]);

        if ($is_default)
            \Zotlabs\Daemon\Master::Summon(['Directory', $uid]);

        Response::send(['status' => 'ok']);
    }

    private static function howlongDate(?string $v): string
    {
        $d = substr((string) $v, 0, 10);
        return ($d && $d > '0001-01-01') ? $d : '';
    }

    /**
     * The changed-field labels and the one value worth quoting, as core's
     * Profiles::post() builds them for profile_activity(). Address is listed
     * but never quoted (core: don't broadcast a street address).
     */
    private static function profileChanges(array $orig, array $f): array
    {
        $changes = [];
        $value   = '';
        $watch = [
            'marital'  => '[color=#ff0000]&hearts;[/color] ' . t('Marital Status'),
            'partner'  => '[color=#ff0000]&hearts;[/color] ' . t('Romantic Partner'),
            'likes'    => t('Likes'),
            'dislikes' => t('Dislikes'),
            'employment' => t('Work/Employment'),
            'religion' => t('Religion'),
            'politic'  => t('Political Views'),
            'gender'   => t('Gender'),
            'sexual'   => t('Sexual Preference'),
            'homepage' => t('Homepage'),
            'interest' => t('Interests'),
        ];
        foreach ($watch as $k => $label) {
            $old = $k === 'partner' ? strip_tags($orig[$k] ?? '') : ($orig[$k] ?? '');
            if ($f[$k] != $old) {
                $changes[] = $label;
                if ($k !== 'employment') $value = $f[$k];
            }
        }
        if ($f['address'] != ($orig['address'] ?? ''))
            $changes[] = t('Address');
        if ($f['locality'] != ($orig['locality'] ?? '') || $f['region'] != ($orig['region'] ?? '')
            || $f['country_name'] != ($orig['country_name'] ?? '')) {
            $changes[] = t('Location');
            $value = implode(', ', array_filter([$f['locality'], $f['region'], $f['country_name']]));
        }
        return [$changes, $value];
    }

    private function getProfileContacts(int $uid, int $profile_id): void
    {
        $profile = q(
            "SELECT profile_guid FROM profile WHERE id = %d AND uid = %d LIMIT 1",
            intval($profile_id),
            intval($uid)
        );
        if (!$profile) Response::error(404, 'Profile not found');

        $rows = q(
            "SELECT abook.abook_id, xchan.xchan_hash, xchan.xchan_name,
                    xchan.xchan_addr, xchan.xchan_photo_m
             FROM abook
             LEFT JOIN xchan ON abook.abook_xchan = xchan.xchan_hash
             WHERE abook.abook_channel = %d
               AND abook.abook_profile = '%s'
               AND abook.abook_self    = 0
               AND xchan.xchan_deleted = 0
             ORDER BY xchan.xchan_name ASC",
            intval($uid),
            dbesc($profile[0]['profile_guid'])
        );

        Response::send(array_map(fn($r) => [
            'abook_id' => intval($r['abook_id']),
            'xchan_hash' => $r['xchan_hash'],
            'name'       => Response::decodeEntities($r['xchan_name'] ?? ''),
            'address'    => $r['xchan_addr'] ?? '',
            'photo'      => $r['xchan_photo_m'] ?? '',
        ], $rows ?? []));
    }

    private function toggleProfileContact(int $uid, int $profile_id, array $data): void
    {
        $profile = q(
            "SELECT profile_guid, is_default FROM profile WHERE id = %d AND uid = %d LIMIT 1",
            intval($profile_id),
            intval($uid)
        );
        if (!$profile) Response::error(404, 'Profile not found');
        if ($profile[0]['is_default']) Response::error(400, 'Cannot assign contacts to the default profile');

        if (array_key_exists('role', $data) || array_key_exists('gid', $data))
            $this->bulkProfileContacts($uid, $profile_id, $profile[0]['profile_guid'], $data);

        $abook_id = intval($data['abook_id'] ?? 0);
        if (!$abook_id) Response::error(400, 'abook_id required');

        $abook = q(
            "SELECT abook_id, abook_profile FROM abook
             WHERE abook_id = %d AND abook_channel = %d LIMIT 1",
            intval($abook_id),
            intval($uid)
        );
        if (!$abook) Response::error(404, 'Connection not found');

        // abook_profile stores the profile_guid, as core expects (profile_load,
        // vp.<guid> ACL groups). Toggle: clear if already this profile, else assign.
        $guid      = $profile[0]['profile_guid'];
        $currently = $abook[0]['abook_profile'] === $guid;
        $new_id    = $currently ? 0 : $profile_id;

        q(
            "UPDATE abook SET abook_profile = '%s' WHERE abook_id = %d AND abook_channel = %d",
            dbesc($currently ? '' : $guid),
            intval($abook_id),
            intval($uid)
        );

        // Clone sync, as core's Connedit does after every abook edit
        $clone = q("SELECT * FROM abook WHERE abook_id = %d LIMIT 1", intval($abook_id));
        if ($clone) {
            $clone = $clone[0];
            unset($clone['abook_id'], $clone['abook_account'], $clone['abook_channel']);
            $abconfig = load_abconfig($uid, $clone['abook_xchan']);
            if ($abconfig) $clone['abconfig'] = $abconfig;
            \Zotlabs\Lib\Libsync::build_sync_packet($uid, ['abook' => [$clone]], true);
        }

        Response::send([
            'abook_id'   => $abook_id,
            'profile_id' => $new_id > 0 ? $new_id : null,
            'assigned'   => $new_id > 0,
        ]);
    }

    /**
     * Assign (mode "add") or unassign (mode "remove") every member of a contact
     * role or privacy group at once. Add moves members off whatever profile
     * they had; remove only clears those currently on *this* profile.
     * dry_run returns the counts without writing, so the UI can warn first.
     */
    private function bulkProfileContacts(int $uid, int $profile_id, string $guid, array $data): never
    {
        if (array_key_exists('gid', $data)) {
            $gid = intval($data['gid']);
            if (!q("SELECT id FROM pgrp WHERE id = %d AND uid = %d AND deleted = 0", $gid, $uid))
                Response::error(404, 'Privacy group not found');
            $members = "abook_xchan IN (SELECT xchan FROM pgrp_member WHERE gid = " . $gid . " AND uid = " . $uid . ")";
        } else {
            $role = trim((string) $data['role']);
            if ($role === '') Response::error(400, 'role required');
            $members = "abook_role = '" . protect_sprintf(dbesc($role)) . "'";
        }

        $add  = ($data['mode'] ?? 'add') !== 'remove';
        $rows = q(
            "SELECT abook_id, abook_profile FROM abook
             WHERE abook_channel = %d AND abook_self = 0 AND $members",
            $uid
        ) ?: [];

        $targets = array_values(array_filter($rows, fn($r) => $add
            ? $r['abook_profile'] !== $guid
            : $r['abook_profile'] === $guid));
        $moved = $add ? count(array_filter($targets, fn($r) => $r['abook_profile'] !== '')) : 0;
        $ids   = array_map(fn($r) => intval($r['abook_id']), $targets);

        if ($ids && empty($data['dry_run'])) {
            $in = implode(',', $ids);
            q(
                "UPDATE abook SET abook_profile = '%s' WHERE abook_channel = %d AND abook_id IN ($in)",
                dbesc($add ? $guid : ''),
                $uid
            );
            $clones = [];
            foreach (q("SELECT * FROM abook WHERE abook_channel = %d AND abook_id IN ($in)", $uid) ?: [] as $c) {
                unset($c['abook_id'], $c['abook_account'], $c['abook_channel']);
                $abconfig = load_abconfig($uid, $c['abook_xchan']);
                if ($abconfig) $c['abconfig'] = $abconfig;
                $clones[] = $c;
            }
            if ($clones) \Zotlabs\Lib\Libsync::build_sync_packet($uid, ['abook' => $clones], true);
        }

        Response::send(['profile_id' => $profile_id, 'changed' => count($ids), 'moved' => $moved]);
    }

    private function deleteProfile(int $uid, int $id): void
    {
        $profile = q(
            "SELECT id, is_default, profile_guid FROM profile WHERE id = %d AND uid = %d LIMIT 1",
            intval($id),
            intval($uid)
        );

        if (!$profile) {
            Response::error(404, 'Profile not found');
        }

        if ($profile[0]['is_default']) {
            Response::error(400, 'Cannot delete the default profile');
        }

        // Connections on this profile fall back to the default ('' = default,
        // as toggleProfileContact writes it), and its custom-field values go
        // with it. Core's drop means to do the first but reads $r['profile_guid']
        // off a row list, so it never matches.
        $guid = $profile[0]['profile_guid'];
        q("UPDATE abook SET abook_profile = '' WHERE abook_channel = %d AND abook_profile = '%s'",
            intval($uid), dbesc($guid));
        q("DELETE FROM profext WHERE channel_id = %d AND hash = '%s'", intval($uid), dbesc($guid));
        q("DELETE FROM profile WHERE id = %d AND uid = %d", intval($id), intval($uid));

        Response::send(['status' => 'ok']);
    }
}
