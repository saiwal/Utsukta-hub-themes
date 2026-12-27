<?php
namespace Utsukta\SpaCore\Api\Handlers;

use Utsukta\SpaCore\Api\Auth;
use Utsukta\SpaCore\Api\ColorSchemes;
use Utsukta\SpaCore\Api\HubDefaults;
use Utsukta\SpaCore\Api\Response;
use Utsukta\SpaCore\Api\SpaFeatures;
use Zotlabs\Access\PermissionLimits;
use Zotlabs\Access\PermissionRoles;
use Zotlabs\Access\Permissions;
use Zotlabs\Lib\Apps;
use Zotlabs\Lib\Config;
use Utsukta\SpaCore\Api\Concerns\FilesByRules;
use Zotlabs\Lib\Libsync;
use Zotlabs\Daemon\Master;
use App;

class Settings
{
    // Shares the rule validator with the read-time engine, so a rule that
    // would be skipped when filing can't be saved either.
    use FilesByRules;

    public function get(): void
    {
        $this->requireManageAccess();

        if (!local_channel()) {
            Response::error(['error' => 'Permission denied']);
        }

        $datatype = \App::$argv[2] ?? 'display';
        switch ($datatype) {
            case 'display':
                $this->getDisplaySettings();
                break;
            case 'profile':
                $this->getProfileSettings();
                break;
            case 'features':
                $this->getFeaturesSettings();
                break;
            case 'account':
                $this->getAccountSettings();
                break;
            case 'privacy':
                $this->getPrivacySettings();
                break;
            case 'channel':
                $this->getChannelSettings();
                break;
            case 'apps':
                $this->getAppsSettings();
                break;
            case 'notifications':
                $this->getNotificationSettings();
                break;
            case 'integrations':
                $this->getIntegrationsSettings();
                break;
            case 'danger':
                $this->getDangerSettings();
                break;
            case 'locations':
                $this->getLocationsSettings();
                break;
            default:
                $this->getDisplaySettings();
                break;
        }
    }

    // ── Auth ──────────────────────────────────────────────────────────────────

    private function requireManageAccess(): void
    {
        if (!get_account_id() || !empty($_SESSION['delegate'])) {
            Response::error(403, 'Permission denied');
        }
    }

    private function getDisplaySettings(): void
    {
        $uid = local_channel();

        $default_theme = \Zotlabs\Lib\Config::Get('system', 'theme') ?: 'redbasic';
        $themespec = explode(':', \App::$channel['channel_theme']);
        $theme = $themespec[0] ?: $default_theme;

        $allowed_themes_raw = explode(',', \Zotlabs\Lib\Config::Get('system', 'allowed_themes'));
        $allowed_themes = [];
        foreach ($allowed_themes_raw as $x)
            if (strlen(trim($x)) && is_dir("view/theme/$x"))
                $allowed_themes[] = trim($x);
        // allowed_themes is in the order themes were enabled; the picker lists them A–Z.
        sort($allowed_themes, SORT_NATURAL | SORT_FLAG_CASE);

        $font_size     = HubDefaults::pref($uid, 'font_size');
        $font_family   = HubDefaults::pref($uid, 'font_family');
        $bg_url        = get_pconfig($uid, 'spa', 'bg_url', HubDefaults::value('bg_url'));
        $bg_fit        = HubDefaults::pref($uid, 'bg_fit');
        $color_scheme  = get_pconfig($uid, 'spa', 'color_scheme', null);
        if (!ColorSchemes::valid($color_scheme)) $color_scheme = HubDefaults::value('color_scheme');

        $custom_theme_colors = null;
        if ($color_scheme === 'custom') {
            $stored = get_pconfig($uid, 'spa', 'custom_theme_colors', '');
            $custom_theme_colors = $stored ?: HubDefaults::customColors();
        }

        $scroll_style  = HubDefaults::pref($uid, 'scroll_style');
        // Collapsed post-body height in px; 0 = never collapse.
        $post_height   = intval(HubDefaults::pref($uid, 'post_height'));
        $corner_radius = HubDefaults::pref($uid, 'corner_radius');
        $comment_order = HubDefaults::pref($uid, 'comment_order');
        $composer_mode = HubDefaults::pref($uid, 'composer_mode');
        $post_mode     = HubDefaults::pref($uid, 'post_mode');
        $thread_mode   = HubDefaults::pref($uid, 'thread_mode');
        $widget_shell  = HubDefaults::pref($uid, 'widget_shell');
        $glass_ui      = intval(HubDefaults::pref($uid, 'glass_ui'));

        Response::send([
            'thread_allow' => intval(get_pconfig($uid, 'system', 'thread_allow', 1)),
            'update_interval' => intval(get_pconfig($uid, 'system', 'update_interval', 80000)) / 1000,
            'itemspage' => intval(get_pconfig($uid, 'system', 'itemspage', 10)),
            'title_tosource' => intval(get_pconfig($uid, 'system', 'title_tosource', 0)),
            'start_menu' => intval(get_pconfig($uid, 'system', 'start_menu', 0)),
            'user_scalable' => intval(get_pconfig($uid, 'system', 'user_scalable', 0)),
            'theme' => $theme,
            'themes' => array_values($allowed_themes),
            'font_size' => $font_size,
            'font_family' => $font_family,
            'bg_url' => (string) $bg_url,
            'bg_fit' => $bg_fit,
            'color_scheme' => $color_scheme,
            'custom_theme_colors' => $custom_theme_colors,
            'scroll_style' => $scroll_style,
            'post_height' => $post_height,
            'corner_radius' => $corner_radius,
            'comment_order' => $comment_order,
            'composer_mode' => $composer_mode,
            'post_mode'     => $post_mode,
            'thread_mode' => $thread_mode,
            'widget_shell' => $widget_shell,
            'glass_ui' => $glass_ui,
            'show_emoji_images' => 1 - intval(get_pconfig($uid, 'system', 'no_smilies', 0)),
            'reply_mention' => intval(get_pconfig($uid, 'spa', 'reply_mention', 1)),
        ]);
    }

    private function getProfileSettings(): void
    {
        $uid = local_channel();
        $profile = \Zotlabs\Lib\Profile::load($uid, 'default');

        if (!$profile)
            Response::error(404, 'Profile not found');

        Response::send([
            'name' => $profile['fullname'] ?? '',
            'pdesc' => $profile['pdesc'] ?? '',
            'homepage' => $profile['homepage'] ?? '',
            'hometown' => $profile['hometown'] ?? '',
            'gender' => $profile['gender'] ?? '',
            'birthday' => $profile['dob'] ?? '',
            'about' => Response::decodeEntities($profile['about'] ?? ''),
            'keywords' => $profile['keywords'] ?? '',
            'hide_friends' => intval($profile['hide_friends'] ?? 0),
            'publish' => intval($profile['publish'] ?? 0),
        ]);
    }

    private function getPrivacySettings(): void
    {
        $uid = local_channel();
        load_pconfig($uid);

        Response::send([
            'autoperms' => intval(get_pconfig($uid, 'system', 'autoperms')),
            'index_opt_out' => intval(get_pconfig($uid, 'system', 'index_opt_out')),
            'suggestme' => intval(get_pconfig($uid, 'system', 'suggestme')),
            'show_online_status' => intval(get_pconfig($uid, 'system', 'show_online_status')),
            'permit_all_mentions' => intval(get_pconfig($uid, 'system', 'permit_all_mentions')),
            'moderate_unsolicited_comments' => intval(get_pconfig($uid, 'system', 'moderate_unsolicited_comments')),
            'ocap_enabled' => intval(get_pconfig($uid, 'system', 'ocap_enabled')),
            'nsfw_installed' => \Zotlabs\Lib\Apps::system_app_installed($uid, 'NSFW'),
            'nsfw_words' => (string) get_pconfig($uid, 'nsfw', 'words', 'nsfw,contentwarning'),
            'local_only_posts' => intval(get_pconfig($uid, 'spa', 'local_only_posts')),
        ]);
    }

    // Per-permission access-limit rows for the custom role, shaped like core's
    // Settings/Privacy advanced section: [key, label, value, help, options]
    private function buildPermissArr(int $uid): array
    {
        $permiss = [];

        $perm_opts = [
            [t('Only me'), 0],
            [t('Only those you specifically allow'), PERMS_SPECIFIC],
            [t('Approved connections'), PERMS_CONTACTS],
            [t('Any connections'), PERMS_PENDING],
            [t('Anybody on this website'), PERMS_SITE],
            [t('Anybody in this network'), PERMS_NETWORK],
            [t('Anybody authenticated'), PERMS_AUTHED],
            [t('Anybody on the internet'), PERMS_PUBLIC]
        ];

        $help = [
            'view_stream',
            'view_wiki',
            'view_pages',
            'view_storage'
        ];

        $help_txt = t('Advise: set to "Anybody on the internet" and use privacy groups to restrict access');
        $limits = PermissionLimits::Get($uid);
        $anon_comments = Config::Get('system', 'anonymous_comments', true);

        foreach (Permissions::Perms() as $k => $perm) {
            $options = [];
            $can_be_public = (strstr($k, 'view') || ($k === 'post_comments' && $anon_comments));

            foreach ($perm_opts as $opt) {
                if ($opt[1] == PERMS_PUBLIC && (!$can_be_public))
                    continue;

                $options[$opt[1]] = $opt[0];
            }

            $permiss[] = [
                $k,
                $perm,
                intval($limits[$k] ?? 0),
                ((in_array($k, $help)) ? $help_txt : ''),
                $options
            ];
        }

        return $permiss;
    }

    private function getChannelSettings(): void
    {
        $uid = local_channel();
        load_pconfig($uid);

        $channel = App::get_channel();
        $role_options = PermissionRoles::channel_roles();

        $permissions_role = get_pconfig($uid, 'system', 'permissions_role');
        // Invalid/unset role ships as '' so the frontend forces a selection (as core does)
        if (!in_array($permissions_role, array_keys($role_options), true))
            $permissions_role = '';

        Response::send([
            'permissions_role' => $permissions_role,
            'role_options' => $role_options,
            'timezone' => $channel['channel_timezone'],
            'timezones' => get_timezones(),
            'defloc' => $channel['channel_location'],
            'allow_location' => (get_pconfig($uid, 'system', 'use_browser_location') ? 1 : 0),
            'adult' => ((intval($channel['channel_pageflags']) & PAGE_ADULT) ? 1 : 0),
            'maxreq' => intval($channel['channel_max_friend_req']),
            'photo_path' => get_pconfig($uid, 'system', 'photo_path', ''),
            'attach_path' => get_pconfig($uid, 'system', 'attach_path', ''),
            'expire' => intval($channel['channel_expire_days']),
            'expire_sys' => intval(Config::Get('system', 'default_expire_days')),
            'message_filter_incl' => get_pconfig($uid, 'system', 'message_filter_incl', ''),
            'message_filter_excl' => get_pconfig($uid, 'system', 'message_filter_excl', ''),
            'permiss_arr' => $this->buildPermissArr($uid),
            'group_actor' => intval(get_pconfig($uid, 'system', 'group_actor')),
        ]);
    }

    // Service-class limit keys shown to the account holder, alongside how to
    // compute current usage for each (mirrors the same usage queries core
    // itself uses when enforcing these limits — see e.g. New_channel.php,
    // Zotlabs/Lib/Connect.php, Zotlabs/Module/Item.php::item_check_service_class(),
    // Zotlabs/Module/Photos.php, Zotlabs/Lib/Chatroom.php, Zotlabs/Module/Tokens.php).
    // 'usage' is null for keys that aren't a running total (a floor value or a
    // per-room concurrent count) — those just show the configured limit.
    private const QUOTA_KEYS = [
        'total_identities', 'total_channels', 'total_feeds', 'total_items', 'total_pages',
        'photo_upload_limit', 'attach_upload_limit', 'chatrooms', 'chatters_inroom',
        'access_tokens', 'minimum_feedcheck_minutes',
    ];

    private function getAccountSettings(): void
    {
        require_once('include/text.php');

        $email   = \App::$account['account_email'];
        $channel = \App::get_channel();
        $channel_id = intval($channel['channel_id'] ?? 0);
        $account_id = intval(\App::$account['account_id'] ?? 0);

        $quotas = ($channel_id && $account_id) ? $this->buildQuotas($channel_id, $account_id) : [];

        Response::send([
            '$email' => $email,
            'quotas' => $quotas,
            'storage' => $account_id ? $this->buildStorage($account_id) : null,
        ]);
    }

    // What the attach_upload_limit total is made of: bytes per broad type and
    // the largest files, across every channel on the account (the quota is
    // per account, so a breakdown of one channel wouldn't add up to it).
    private function buildStorage(int $account_id): array
    {
        $cat = "CASE WHEN filetype LIKE 'image/%' THEN 'images'
                     WHEN filetype LIKE 'video/%' THEN 'video'
                     WHEN filetype LIKE 'audio/%' THEN 'audio'
                     WHEN filetype LIKE 'text/%' OR filetype = 'application/pdf'
                       OR filetype LIKE 'application/vnd.%' OR filetype LIKE 'application/msword%' THEN 'documents'
                     ELSE 'other' END";
        $types = dbq("SELECT $cat AS kind, SUM(filesize) AS bytes, COUNT(*) AS files
                      FROM attach WHERE aid = $account_id AND is_dir = 0
                      GROUP BY $cat ORDER BY bytes DESC") ?: [];
        $largest = dbq("SELECT a.filename, a.filesize, a.display_path, c.channel_address
                        FROM attach a JOIN channel c ON c.channel_id = a.uid
                        WHERE a.aid = $account_id AND a.is_dir = 0
                        ORDER BY a.filesize DESC LIMIT 5") ?: [];
        return [
            'types' => array_map(fn($r) => ['kind' => $r['kind'], 'bytes' => intval($r['bytes']), 'files' => intval($r['files'])], $types),
            'largest' => array_map(fn($r) => [
                'name'  => $r['filename'],
                'bytes' => intval($r['filesize']),
                // The folder holding it: /cloud/<nick>/<path> resolves folders, not files.
                'href'  => '/cloud/' . $r['channel_address'] . (($d = dirname($r['display_path'])) === '.' ? ''
                    : '/' . implode('/', array_map('rawurlencode', explode('/', $d)))),
            ], $largest),
        ];
    }

    private function buildQuotas(int $channel_id, int $account_id): array
    {
        $quotas = [];
        foreach (self::QUOTA_KEYS as $key) {
            $limit = service_class_fetch($channel_id, $key);
            if ($limit === false) continue;
            $limit = intval(engr_units_to_bytes($limit));

            $quotas[] = [
                'key'   => $key,
                'limit' => $limit,
                'usage' => $this->quotaUsage($key, $channel_id, $account_id),
            ];
        }
        return $quotas;
    }

    private function quotaUsage(string $key, int $channel_id, int $account_id): ?int
    {
        switch ($key) {
            case 'total_identities':
                $r = q("SELECT COUNT(channel_id) AS total FROM channel WHERE channel_account_id = %d AND channel_removed = 0",
                    $account_id);
                return intval($r[0]['total'] ?? 0);

            case 'total_channels':
                $r = q("SELECT COUNT(*) AS total FROM abook WHERE abook_channel = %d AND abook_self = 0",
                    $channel_id);
                return intval($r[0]['total'] ?? 0);

            case 'total_feeds':
                $r = q("SELECT COUNT(*) AS total FROM abook WHERE abook_account = %d AND abook_feed = 1",
                    $account_id);
                return intval($r[0]['total'] ?? 0);

            case 'total_items':
                require_once('include/items.php');
                $r = q("SELECT COUNT(id) AS total FROM item WHERE parent = id AND item_wall = 1 AND uid = %d " . item_normal(),
                    $channel_id);
                return intval($r[0]['total'] ?? 0);

            case 'total_pages':
                $r = q("SELECT COUNT(i.id) AS total FROM item i
                        RIGHT JOIN channel c ON (i.author_xchan = c.channel_hash AND i.uid = c.channel_id)
                        WHERE i.parent = i.id AND i.item_type = %d AND i.item_deleted = 0 AND i.uid = %d",
                    intval(ITEM_TYPE_WEBPAGE), $channel_id);
                return intval($r[0]['total'] ?? 0);

            case 'photo_upload_limit':
                $r = q("SELECT SUM(filesize) AS total FROM photo WHERE aid = %d AND imgscale = 0",
                    $account_id);
                return intval($r[0]['total'] ?? 0);

            case 'attach_upload_limit':
                $r = q("SELECT SUM(filesize) AS total FROM attach WHERE aid = %d",
                    $account_id);
                return intval($r[0]['total'] ?? 0);

            case 'chatrooms':
                $r = q("SELECT COUNT(cr_id) AS total FROM chatroom WHERE cr_aid = %d",
                    $account_id);
                return intval($r[0]['total'] ?? 0);

            case 'access_tokens':
                $r = q("SELECT COUNT(atoken_id) AS total FROM atoken WHERE atoken_uid = %d",
                    $channel_id);
                return intval($r[0]['total'] ?? 0);

            default:
                // 'chatters_inroom' (per-room concurrent count) and
                // 'minimum_feedcheck_minutes' (a floor, not a total) — limit only.
                return null;
        }
    }

    private function getAppsSettings(): void
    {
        require_once ('include/security.php');
        require_once ('include/conversation.php');

        $observer = App::get_observer();
        $ob_hash = $observer ? $observer['xchan_hash'] : '';
        $is_local = (bool) local_channel();
        $uid = local_channel() ?: 0;
        $channel = $is_local ? App::get_channel() : null;

        // A remote viewer has an observer (OWA cookie) but no local channel.
        $is_remote = (!$is_local && $ob_hash !== '');
        $is_anon = (!$is_local && $ob_hash === '');

        // ── Viewer identity ───────────────────────────────────────────────────

        $viewer = [
            'is_local' => $is_local,
            'is_remote' => $is_remote,
            'is_admin' => $is_local && is_site_admin(),
            'nick' => $channel['channel_address'] ?? '',
            'name' => Response::decodeEntities($observer['xchan_name'] ?? ''),
            'avatar' => $observer['xchan_photo_m'] ?? '',
            'url' => $observer['xchan_url'] ?? '',
            'uid' => $uid,
            'baseurl' => z_root(),
        ];

        // ── Action links ──────────────────────────────────────────────────────
        // PHP is the authority here — frontend renders whatever keys arrive.

        $actions = [];

        if ($is_local) {
            $nick = $channel['channel_address'] ?? '';
            $actions['profile'] = z_root() . '/profile/' . $nick;
            $actions['profiles'] = z_root() . '/profiles';
            $actions['settings'] = z_root() . '/settings';
            $actions['manage'] = z_root() . '/manage';
            $actions['logout'] = z_root() . '/logout';
        } elseif ($is_remote) {
            $my_url = get_my_url();
            if (!$my_url) {
                $observer = App::get_observer();
                $my_url = (($observer) ? $observer['xchan_url'] : '');
            }
            $homelink_arr = parse_url($my_url);
            $scheme = $homelink_arr['scheme'] ?? '';
            $host = $homelink_arr['host'] ?? '';
            $homelink = $scheme . '://' . $host;
            $actions['navhome'] = $homelink;
            // Remote OWA user: only logout makes sense
            $actions['logout'] = z_root() . '/logout';
        } else {
            // Anonymous
            $actions['login'] = z_root() . '/login';
            $actions['remote_login'] = z_root() . '/rmagic';
            $reg = \Zotlabs\Lib\Config::Get('system', 'register_policy');
            if ($reg == REGISTER_OPEN || $reg == REGISTER_APPROVE) {
                $actions['register'] = z_root() . '/register';
            }
        }

        // ── Pinned apps ───────────────────────────────────────────────────────
        // Local owners: their personalised pinned list.
        // Everyone else: a curated public list so the sidebar is never empty.

        $pinned = [];

        if ($is_local) {
            // Keep system apps current (mirrors core nav() logic)
            if (get_pconfig($uid, 'system', 'import_system_apps') !==
                    datetime_convert('UTC', 'UTC', 'now', 'Y-m-d')) {
                \Zotlabs\Lib\Apps::import_system_apps();
                set_pconfig($uid, 'system', 'import_system_apps',
                    datetime_convert('UTC', 'UTC', 'now', 'Y-m-d'));
            }
            if (get_pconfig($uid, 'system', 'force_import_system_apps') !== STD_VERSION) {
                \Zotlabs\Lib\Apps::import_system_apps();
                set_pconfig($uid, 'system', 'force_import_system_apps', STD_VERSION);
            }

            $list = \Zotlabs\Lib\Apps::app_list($uid, false, ['nav_pinned_app']);
            foreach (($list ?: []) as $li)
                $pinned[] = \Zotlabs\Lib\Apps::app_encode($li);

            \Zotlabs\Lib\Apps::translate_system_apps($pinned);
            usort($pinned, 'Zotlabs\Lib\Apps::app_name_compare');
            $pinned = \Zotlabs\Lib\Apps::app_order($uid, $pinned, 'nav_pinned_app');
        } else {
            // Anonymous / remote: build a minimal public nav from system apps.
            // Pull the full system list and keep only the apps we want to expose.
            $system = \Zotlabs\Lib\Apps::get_system_apps(true);
            \Zotlabs\Lib\Apps::translate_system_apps($system);

            $public_names = ['Directory', 'Help'];
            if (can_view_public_stream())
                $public_names[] = 'Network';

            foreach ($system as $app) {
                if (in_array($app['name'] ?? '', $public_names, true))
                    $pinned[] = $app;
            }

            // Preserve the preferred order defined in $public_names
            usort($pinned, function ($a, $b) use ($public_names) {
                $ia = array_search($a['name'] ?? '', $public_names);
                $ib = array_search($b['name'] ?? '', $public_names);
                return $ia - $ib;
            });
        }

        // ── Featured apps ─────────────────────────────────────────────────────
        // Used by an app drawer (if you build one). Always the full system list,
        // stripped of local_channel-only entries for non-local viewers.

        $featured = [];

        if ($is_local) {
            $list = \Zotlabs\Lib\Apps::app_list($uid, false, ['nav_featured_app']);
            foreach (($list ?: []) as $li)
                $featured[] = \Zotlabs\Lib\Apps::app_encode($li);
            \Zotlabs\Lib\Apps::translate_system_apps($featured);
        } else {
            $featured = \Zotlabs\Lib\Apps::get_system_apps(true);
            \Zotlabs\Lib\Apps::translate_system_apps($featured);
            $featured = array_values(array_filter($featured, fn($a) =>
                empty($a['requires']) ||
                strpos($a['requires'], 'local_channel') === false));
        }

        usort($featured, 'Zotlabs\Lib\Apps::app_name_compare');
        $featured = \Zotlabs\Lib\Apps::app_order($uid, $featured, 'nav_featured_app');

        // Replace lines 95-105 with:
        $app_shape = function (array $app) use ($baseurl): array {
            $url = $app['app_url'] ?? ($app['url'] ?? '');
            // Substitute placeholder and take first if comma-separated
            $url = str_replace('$baseurl', $baseurl, $url);
            $url = trim(explode(',', $url)[0]);

            return [
                'name' => $app['name'] ?? '',
                'label' => $app['label'] ?? ($app['name'] ?? ''),
                'url' => $url,
                'photo' => $app['photo'] ?? '',
                'requires' => $app['requires'] ?? '',
            ];
        };

        $pinned = array_map($app_shape, $pinned);
        $featured = array_map($app_shape, $featured);
        // ── Channel tabs ──────────────────────────────────────────────────────
        // Only built when the SPA passes ?channel_nick=<nick>.
        // Permission-gated per observer — this is the only place subject
        // context is needed, and the SPA owns that from the URL.

        $channel_tabs = [];
        $subject_nick = trim($_GET['channel_nick'] ?? '');

        if ($subject_nick !== '') {
            $subject = channelx_by_nick($subject_nick);

            if ($subject && !($subject['channel_removed'] ?? false)) {
                $puid = intval($subject['channel_id']);
                $p = get_all_perms($puid, $ob_hash);

                // Posts tab is always present if we can resolve the channel
                $channel_tabs[] = [
                    'id' => 'stream',
                    'label' => t('Channel'),
                    'url' => z_root() . '/channel/' . $subject_nick,
                    'icon' => 'home',
                ];

                /* if ($p['view_profile']) */
                /* $channel_tabs[] = [ */
                /* 'id' => 'profile', */
                /* 'label' => t('About'), */
                /* 'url' => z_root() . '/profile/' . $subject_nick, */
                /* 'icon' => 'person', */
                /* ]; */

                if (\Zotlabs\Lib\Apps::system_app_installed($puid, 'Articles')) {
                    $channel_tabs[] = [
                        'id' => 'articles-tab',
                        'label' => t('Articles'),
                        'url' => z_root() . '/articles/' . $subject_nick,
                        'icon' => 'articles',
                    ];
                }
                if ($p['view_storage']) {
                    $channel_tabs[] = [
                        'id' => 'photos',
                        'label' => t('Photos'),
                        'url' => z_root() . '/photos/' . $subject_nick,
                        'icon' => 'image',
                    ];
                    $channel_tabs[] = [
                        'id' => 'files',
                        'label' => t('Files'),
                        'url' => z_root() . '/cloud/' . $subject_nick,
                        'icon' => 'folder',
                    ];
                }

                if ($p['view_stream'])
                    $channel_tabs[] = [
                        'id' => 'calendar',
                        'label' => t('Calendar'),
                        'url' => z_root() . '/cal/' . $subject_nick,
                        'icon' => 'calendar',
                    ];

                if (!empty($p['chat']) &&
                    \Zotlabs\Lib\Apps::system_app_installed($puid, 'Chatrooms') &&
                    \Zotlabs\Lib\Chatroom::list_count($puid))
                    $channel_tabs[] = [
                        'id' => 'chat',
                        'label' => t('Chatrooms'),
                        'url' => z_root() . '/chat/' . $subject_nick,
                        'icon' => 'chat',
                    ];
                // Webpages — check subject's app installation, use subject's nick
                if (\Zotlabs\Lib\Apps::system_app_installed($puid, 'Webpages')) {
                    $channel_tabs[] = [
                        'id' => 'webpages',
                        'label' => t('Webpages'),
                        'url' => z_root() . '/page/' . $subject_nick . '/home',
                        'icon' => 'webpages',
                    ];
                }
            }
        }

        // ── Response ──────────────────────────────────────────────────────────
        Response::send([
            'viewer' => $viewer,
            'actions' => $actions,
            'pinned' => $pinned,
            'featured' => $featured,
            'channel_tabs' => $channel_tabs,
            'has_public_stream' => (bool) can_view_public_stream(),
        ]);
    }

    private function getIntegrationsSettings(): void
    {
        $uid = local_channel();
        // translate=false — 'name' is the stable identifier round-tripped to
        // postIntegrationsSettings() and must match $installed_map's keys
        // (raw DB app_name), regardless of the channel's language setting.
        // Display translation is handled client-side (src/shared/lib/app-labels.ts)
        // via the SPA's own i18n catalog, not PHP core's gettext — the latter has
        // no coverage for languages like Hindi.
        $system = \Zotlabs\Lib\Apps::get_system_apps(false);

        // Build a map of installed apps (with terms) keyed by name
        $installed_list = \Zotlabs\Lib\Apps::app_list($uid, false) ?: [];
        $installed_map  = [];
        foreach ($installed_list as $row) {
            $enc = \Zotlabs\Lib\Apps::app_encode($row);
            $installed_map[$enc['name']] = $enc;
        }

        $apps = [];
        $seen = [];

        foreach ($system as $app) {
            $name = $app['name'] ?? '';
            if (!$name) continue;
            $seen[$name] = true;

            // .apd files carry unresolved "$baseurl"/"$nick" placeholders in
            // url/photo (see app_render() in core) — substitute them here,
            // same as core does at render time, so icon URLs aren't broken.
            \Zotlabs\Lib\Apps::app_macros($uid, $app);

            $inst       = $installed_map[$name] ?? null;
            $categories = $inst['categories'] ?? '';

            $apps[] = [
                'name'        => $name,
                'description' => self::appDesc($app),
                'photo'       => $app['photo'] ?? '',
                'url'         => self::appUrl($app),
                'requires'    => $app['requires'] ?? '',
                'installed'   => $inst !== null,
                'pinned'      => $inst !== null && str_contains($categories, 'nav_pinned_app'),
                'featured'    => $inst !== null && str_contains($categories, 'nav_featured_app'),
            ];
        }

        // Include installed apps that are not in the system list (user apps, plugin apps, etc.)
        foreach ($installed_map as $name => $inst) {
            if (isset($seen[$name])) continue;
            \Zotlabs\Lib\Apps::app_macros($uid, $inst);
            $categories = $inst['categories'] ?? '';
            $apps[] = [
                'name'        => $name,
                'description' => self::appDesc($inst),
                'photo'       => $inst['photo'] ?? '',
                'url'         => self::appUrl($inst),
                'requires'    => $inst['requires'] ?? '',
                'installed'   => true,
                'pinned'      => str_contains($categories, 'nav_pinned_app'),
                'featured'    => str_contains($categories, 'nav_featured_app'),
            ];
        }

        usort($apps, fn($a, $b) => strcasecmp($a['name'], $b['name']));

        $nav_order_raw = get_pconfig($uid, 'spa', 'nav_order', '');
        $nav_order = $nav_order_raw ? (json_decode($nav_order_raw, true) ?? []) : [];

        Response::send([
            'apps'      => $apps,
            'nav_order' => array_values((array) $nav_order),
            'kanban'    => intval(get_pconfig($uid, 'spa', 'kanban')),
            // Articles: the privacy group whose members review contributors' articles (ArticleReview).
            'article_reviewers' => \Utsukta\SpaCore\Api\ArticleReview::group($uid),
            // Startpage addon (channel.channel_startpage, same column redbasic's /startpage writes).
            'startpage' => (string) (\App::$channel['channel_startpage'] ?? ''),
        ]);
    }

    // .apd files may list a second, settings URL after a comma ("$baseurl/cdav/
    // calendar, $baseurl/settings/calendar"); core splits it at render time
    // (Apps::app_render), so do the same here — the client matches this against
    // its registered SPA routes to decide whether the app can appear in nav.
    private static function appUrl(array $app): string
    {
        return trim(explode(',', (string) ($app['url'] ?? ''))[0]);
    }

    // .apd files and app_encode() both spell it 'desc'; core escapes quotes into
    // entities (including the typo'd '&dquot;'), so undo that for JSON consumers.
    private static function appDesc(array $app): string
    {
        $d = $app['desc'] ?? $app['description'] ?? '';
        return str_replace(['&#39;', '&dquot;', '&quot;'], ["'", '"', '"'], $d);
    }

    private function getLocationsSettings(): void
    {
        $channel = App::get_channel();

        $rows = q(
            "select * from hubloc where hubloc_hash = '%s' and hubloc_deleted = 0 order by hubloc_primary desc, hubloc_addr asc",
            dbesc($channel['channel_hash'])
        );

        $locations = [];
        foreach (($rows ?: []) as $row) {
            $locations[] = [
                'id'      => (int) $row['hubloc_id'],
                'addr'    => $row['hubloc_addr'],
                'url'     => $row['hubloc_url'],
                'primary' => (bool) $row['hubloc_primary'],
                'isLocal' => $row['hubloc_url'] === z_root(),
            ];
        }

        Response::send(['locations' => $locations]);
    }

    // Maps the SPA's notifyN / vnotifyN field names to the bitmask constants
    // used by channel_notifyflags and pconfig system.vnotify.
    private function notifyBits(): array
    {
        return [
            'notify1' => NOTIFY_INTRO,
            'notify2' => NOTIFY_CONFIRM,
            'notify3' => NOTIFY_WALL,
            'notify4' => NOTIFY_COMMENT,
            'notify5' => NOTIFY_MAIL,
            'notify6' => NOTIFY_SUGGEST,
            'notify7' => NOTIFY_TAGSELF,
            'notify8' => NOTIFY_POKE,
            'notify9' => NOTIFY_LIKE,
        ];
    }

    private function vnotifyBits(): array
    {
        return [
            'vnotify1' => VNOTIFY_NETWORK,
            'vnotify2' => VNOTIFY_CHANNEL,
            'vnotify3' => VNOTIFY_MAIL,
            'vnotify4' => VNOTIFY_EVENT,
            'vnotify5' => VNOTIFY_EVENTTODAY,
            'vnotify6' => VNOTIFY_BIRTHDAY,
            'vnotify7' => VNOTIFY_SYSTEM,
            'vnotify8' => VNOTIFY_INFO,
            'vnotify9' => VNOTIFY_ALERT,
            'vnotify10' => VNOTIFY_INTRO,
            'vnotify11' => VNOTIFY_REGISTER,
            'vnotify12' => VNOTIFY_FILES,
            'vnotify13' => VNOTIFY_PUBS,
            'vnotify14' => VNOTIFY_LIKE,
            'vnotify15' => VNOTIFY_FORUMS,
        ];
    }

    // Public-stream notifications are only meaningful when the discover tab /
    // firehose is enabled and the Public Stream app is installed.
    private function pubstreamNotifyAvailable(int $uid): bool
    {
        $disable_discover_tab = intval(Config::Get('system', 'disable_discover_tab', 1)) == 1;
        $site_firehose = intval(Config::Get('system', 'site_firehose', 0)) == 1;
        if ($disable_discover_tab && !$site_firehose)
            return false;
        return Apps::system_app_installed($uid, 'Public Stream');
    }

    /**
     * Clone-sync one app row after an install. Core's Appman does this on every
     * install and delete (Zotlabs\Module\Appman); without it the channel's
     * other hubs never learn the app list changed. System apps and
     * user-created apps ride different sync keys.
     */
    private static function syncApp(int $uid, string $guid): void
    {
        $sync = q("SELECT * FROM app WHERE app_channel = %d AND app_id = '%s' LIMIT 1",
            intval($uid), dbesc($guid));
        if (!$sync) {
            return;
        }
        Libsync::build_sync_packet($uid,
            [(intval($sync[0]['app_system']) ? 'sysapp' : 'app') => $sync]);
    }

    private function getNotificationSettings(): void
    {
        $uid = local_channel();
        load_pconfig($uid);

        $channel = App::get_channel();
        $notify = intval($channel['channel_notifyflags']);

        $vnotify = get_pconfig($uid, 'system', 'vnotify');
        if ($vnotify === false)
            $vnotify = (-1);
        $vnotify = intval($vnotify);

        $evdays = intval(get_pconfig($uid, 'system', 'evdays'));
        if ($evdays < 1)
            $evdays = 3;

        $data = [
            'evdays' => $evdays,
            'always_show_in_notices' => intval(get_pconfig($uid, 'system', 'always_show_in_notices', 0)),
            'update_notices_per_parent' => intval(get_pconfig($uid, 'system', 'update_notices_per_parent', 1)),
            // Sse_bs::$direction — flips every notification query to ORDER BY ASC.
            'invert_notifications_order' => intval(get_pconfig($uid, 'system', 'invert_notifications_order', 0)),
            'post_newfriend' => intval(get_pconfig($uid, 'system', 'post_newfriend', 0)),
            'post_joingroup' => intval(get_pconfig($uid, 'system', 'post_joingroup', 0)),
            'post_profilechange' => intval(get_pconfig($uid, 'system', 'post_profilechange', 0)),
            'mailhost' => get_pconfig($uid, 'system', 'email_notify_host', App::get_hostname()),
        ];

        foreach ($this->notifyBits() as $k => $bit)
            $data[$k] = (($notify & $bit) ? 1 : 0);
        foreach ($this->vnotifyBits() as $k => $bit)
            $data[$k] = (($vnotify & $bit) ? 1 : 0);

        // Omitted fields hide the corresponding toggles in the UI
        if (!is_site_admin())
            unset($data['vnotify11']);
        if (!$this->pubstreamNotifyAvailable($uid))
            unset($data['vnotify13']);

        Response::send($data);
    }

    private function postNotificationSettings(int $uid, array $data): void
    {
        $channel = App::get_channel();

        $notify = intval($channel['channel_notifyflags']);
        foreach ($this->notifyBits() as $k => $bit) {
            if (isset($data[$k]))
                $notify = (intval($data[$k]) ? ($notify | $bit) : ($notify & ~$bit));
        }

        $vnotify = get_pconfig($uid, 'system', 'vnotify');
        if ($vnotify === false)
            $vnotify = (-1);
        $vnotify = intval($vnotify);

        $pubs_available = $this->pubstreamNotifyAvailable($uid);
        foreach ($this->vnotifyBits() as $k => $bit) {
            if (!isset($data[$k]))
                continue;
            // Toggles hidden from this user always arrive as 0 — keep their stored bits
            if ($k === 'vnotify11' && !is_site_admin())
                continue;
            if ($k === 'vnotify13' && !$pubs_available)
                continue;
            $vnotify = (intval($data[$k]) ? ($vnotify | $bit) : ($vnotify & ~$bit));
        }
        set_pconfig($uid, 'system', 'vnotify', $vnotify);

        $toggles = [
            'post_newfriend',
            'post_joingroup',
            'post_profilechange',
            'always_show_in_notices',
            'update_notices_per_parent',
            'invert_notifications_order',
        ];
        foreach ($toggles as $k) {
            if (isset($data[$k]))
                set_pconfig($uid, 'system', $k, (intval($data[$k]) ? 1 : 0));
        }

        if (isset($data['evdays'])) {
            $evdays = intval($data['evdays']);
            if ($evdays < 1)
                $evdays = 3;
            set_pconfig($uid, 'system', 'evdays', $evdays);
        }

        if (array_key_exists('mailhost', $data))
            set_pconfig($uid, 'system', 'email_notify_host', notags(trim((string) $data['mailhost'])));

        q("UPDATE channel SET channel_notifyflags = %d WHERE channel_id = %d",
            intval($notify), intval($uid));


        Response::send(['status' => 'ok']);
    }

    private function getDangerSettings(): void
    {
        $uid = local_channel();
        $channel = App::get_channel();
        Response::send([
            'nick' => $channel['channel_address'] ?? '',
            'name' => $channel['channel_name'] ?? '',
            'account_email' => App::$account['account_email'] ?? '',
        ]);
    }

    public function post(): void
    {
        $uid = Auth::requireLocalJson();
        $data = Auth::$parsedBody;

        if (!$data) {
            Response::error(400, 'Invalid JSON body');
        }

        $datatype = \App::$argv[2] ?? 'display';
        switch ($datatype) {
            case 'display':
                $this->postDisplaySettings($uid, $data);
                break;
            case 'profile':
                $this->postProfileSettings($uid, $data);
                break;
            case 'privacy':
                $this->postPrivacySettings($uid, $data);
                break;
            case 'channel':
                $this->postChannelSettings($uid, $data);
                break;
            case 'notifications':
                $this->postNotificationSettings($uid, $data);
                break;
            case 'integrations':
                $this->postIntegrationsSettings($uid, $data);
                break;
            case 'features':
                $this->postFeaturesSettings($uid, $data);
                break;
            case 'danger':
                $this->postDangerSettings($uid, $data);
                break;
            case 'locations':
                $this->postLocationsSettings($uid, $data);
                break;
            case 'inbox_rules':
                $this->postInboxRules($uid, $data);
                break;
            default:
                Response::error(404, 'Unknown settings section');
        }
    }

    /**
     * Auto-filing rules for the inbox. Read back through the boot payload
     * (cat `spa` is dumped wholesale by Pconfig.php), so there is no GET here.
     *
     * `reset` moves the cursor back so the rules re-run over existing mail on
     * the next inbox load — including posts pulled out of a folder by hand,
     * which is why it is an explicit action rather than something a save does.
     */
    private function postInboxRules(int $uid, array $data): void
    {
        if (!empty($data['reset'])) {
            // Not del_pconfig: an unset cursor means "first run, adopt the high
            // water mark and file nothing". An epoch value means "consider
            // everything", which is what re-running the rules is.
            set_pconfig($uid, 'spa', 'rules_cursor', '0001-01-01 00:00:00');
            Response::send(['reset' => true]);
        }

        $rules = self::validateRules(is_array($data['rules'] ?? null) ? $data['rules'] : []);

        if ($rules) {
            set_pconfig($uid, 'spa', 'inbox_rules', json_encode($rules));
        } else {
            del_pconfig($uid, 'spa', 'inbox_rules');
        }

        Response::send(['rules' => $rules]);
    }

    private function postDisplaySettings(int $uid, array $data): void
    {
        if (isset($data['thread_allow']))
            set_pconfig($uid, 'system', 'thread_allow', intval($data['thread_allow']));
        if (isset($data['update_interval']))
            set_pconfig($uid, 'system', 'update_interval', intval($data['update_interval']) * 1000);
        if (isset($data['itemspage']))
            set_pconfig($uid, 'system', 'itemspage', max(1, min(30, intval($data['itemspage']))));
        if (isset($data['title_tosource']))
            set_pconfig($uid, 'system', 'title_tosource', intval($data['title_tosource']));
        if (isset($data['start_menu']))
            set_pconfig($uid, 'system', 'start_menu', intval($data['start_menu']));
        if (isset($data['user_scalable']))
            set_pconfig($uid, 'system', 'user_scalable', intval($data['user_scalable']));
        if (isset($data['theme'])) {
            $themespec = explode(':', \App::$channel['channel_theme']);
            $newtheme  = notags(trim($data['theme']));
            $newschema = ($themespec[0] === $newtheme) ? ($themespec[1] ?? '') : '';
            $theme_val = $newtheme . ($newschema ? ':' . $newschema : '');
            q("UPDATE channel SET channel_theme = '%s' WHERE channel_id = %d",
                dbesc($theme_val), intval($uid));
            $_SESSION['theme'] = $theme_val;
        }
        $valid_font_sizes_post    = HubDefaults::FONT_SIZES;
        $valid_font_families_post = HubDefaults::FONT_FAMILIES;
        if (isset($data['font_size']) && in_array($data['font_size'], $valid_font_sizes_post, true))
            set_pconfig($uid, 'spa', 'font_size', $data['font_size']);
        if (isset($data['font_family']) && in_array($data['font_family'], $valid_font_families_post, true))
            set_pconfig($uid, 'spa', 'font_family', $data['font_family']);

        if (isset($data['color_scheme']) && ColorSchemes::valid($data['color_scheme']))
            set_pconfig($uid, 'spa', 'color_scheme', $data['color_scheme']);

        if (isset($data['custom_theme_colors']) && ($raw = HubDefaults::cleanCustomColors($data['custom_theme_colors'])) !== null)
            set_pconfig($uid, 'spa', 'custom_theme_colors', $raw);

        if (array_key_exists('bg_url', $data)) {
            $bg_url = notags(trim((string) $data['bg_url']));
            // Accept empty string (clear), a valid http/https URL, or a server-relative path (preset assets)
            if ($bg_url === '' || (filter_var($bg_url, FILTER_VALIDATE_URL) && preg_match('#^https?://#i', $bg_url)) || preg_match('#^/#', $bg_url))
                set_pconfig($uid, 'spa', 'bg_url', $bg_url);
        }
        if (isset($data['bg_fit']) && in_array($data['bg_fit'], ['tile', 'cover'], true))
            set_pconfig($uid, 'spa', 'bg_fit', $data['bg_fit']);

        if (isset($data['scroll_style']) && in_array($data['scroll_style'], ['endless', 'load_more'], true))
            set_pconfig($uid, 'spa', 'scroll_style', $data['scroll_style']);

        if (isset($data['post_height'])) {
            $ph = intval($data['post_height']);
            set_pconfig($uid, 'spa', 'post_height', $ph > 0 ? min(max($ph, 100), 5000) : 0);
        }

        if (isset($data['corner_radius']) && in_array($data['corner_radius'], ['none', 'sm', 'default', 'lg', 'xl'], true))
            set_pconfig($uid, 'spa', 'corner_radius', $data['corner_radius']);

        if (isset($data['widget_shell']) && HubDefaults::clean('widget_shell', $data['widget_shell']) !== null)
            set_pconfig($uid, 'spa', 'widget_shell', $data['widget_shell']);

        if (isset($data['glass_ui']))
            set_pconfig($uid, 'spa', 'glass_ui', HubDefaults::clean('glass_ui', (string) intval($data['glass_ui'])) ?? '0');

        if (isset($data['comment_order']) && in_array($data['comment_order'], ['oldest_first', 'newest_first'], true))
            set_pconfig($uid, 'spa', 'comment_order', $data['comment_order']);

        if (isset($data['composer_mode']) && in_array($data['composer_mode'], ['modal', 'dock', 'page'], true))
            set_pconfig($uid, 'spa', 'composer_mode', $data['composer_mode']);
        if (isset($data['post_mode']) && in_array($data['post_mode'], ['modal', 'dock', 'page'], true))
            set_pconfig($uid, 'spa', 'post_mode', $data['post_mode']);

        if (isset($data['thread_mode']) && in_array($data['thread_mode'], ['threaded', 'flat'], true))
            set_pconfig($uid, 'spa', 'thread_mode', $data['thread_mode']);

        if (isset($data['show_emoji_images']))
            set_pconfig($uid, 'system', 'no_smilies', 1 - intval($data['show_emoji_images']));

        if (isset($data['reply_mention']))
            set_pconfig($uid, 'spa', 'reply_mention', intval($data['reply_mention']) ? 1 : 0);

        Response::send(['status' => 'ok']);
    }

    private function postPrivacySettings(int $uid, array $data): void
    {
        $toggles = [
            'autoperms',
            'index_opt_out',
            'suggestme',
            'show_online_status',
            'permit_all_mentions',
            'moderate_unsolicited_comments',
            'ocap_enabled',
        ];
        foreach ($toggles as $t) {
            if (isset($data[$t]))
                set_pconfig($uid, 'system', $t, ((intval($data[$t]) == 1) ? 1 : 0));
        }

        if (isset($data['nsfw_words']))
            set_pconfig($uid, 'nsfw', 'words', notags(trim((string) $data['nsfw_words'])));

        // Composer opt-in: post a "wall only" item that skips Notifier
        // delivery entirely. Not a core feature, so it lives in the SPA's own
        // 'spa' pconfig cat rather than the toggles loop above.
        if (isset($data['local_only_posts']))
            set_pconfig($uid, 'spa', 'local_only_posts', ((intval($data['local_only_posts']) == 1) ? 1 : 0));

        Master::Summon(['Directory', $uid]);

        Response::send(['status' => 'ok']);
    }

    private function postChannelSettings(int $uid, array $data): void
    {
        $channel = App::get_channel();

        $role = notags(trim((string) ($data['permissions_role'] ?? '')));
        if (!$role || !in_array($role, array_keys(PermissionRoles::channel_roles()), true))
            Response::error(400, 'Please select a channel role');

        if ($role !== get_pconfig($uid, 'system', 'permissions_role')) {
            $role_permissions = PermissionRoles::role_perms($role);

            if (isset($role_permissions['limits'])) {
                foreach ($role_permissions['limits'] as $k => $v) {
                    PermissionLimits::Set($uid, $k, $v);
                }
            }

            set_pconfig($uid, 'system', 'group_actor',
                ((($role_permissions['channel_type'] ?? '') === 'group') ? 1 : 0));

            // Reset the default post ACL to what the role would have created
            // (include/channel.php create_identity()). A forum repost copies this
            // ACL, so a Personal → Community forum switch otherwise leaves every
            // DM'd post restricted to the old "Friends" group.
            $default_acl = (!empty($role_permissions['default_collection']) && $channel['channel_default_group'])
                ? '<' . $channel['channel_default_group'] . '>'
                : '';
            q("UPDATE channel SET channel_allow_cid = '', channel_allow_gid = '%s',
                channel_deny_cid = '', channel_deny_gid = '' WHERE channel_id = %d",
                dbesc($default_acl),
                intval($uid)
            );
        }

        $timezone = notags(trim((string) ($data['timezone'] ?? '')));
        if (!in_array($timezone, \DateTimeZone::listIdentifiers(), true))
            $timezone = $channel['channel_timezone'];

        $adult = ((intval($data['adult'] ?? 0) == 1) ? 1 : 0);
        $pageflags = intval($channel['channel_pageflags']);
        if ($adult != (($pageflags & PAGE_ADULT) ? 1 : 0))
            $pageflags = ($pageflags ^ PAGE_ADULT);

        set_pconfig($uid, 'system', 'permissions_role', $role);
        set_pconfig($uid, 'system', 'use_browser_location', ((intval($data['allow_location'] ?? 0) == 1) ? 1 : 0));
        set_pconfig($uid, 'system', 'photo_path', escape_tags(trim((string) ($data['photo_path'] ?? ''))));
        set_pconfig($uid, 'system', 'attach_path', escape_tags(trim((string) ($data['attach_path'] ?? ''))));
        set_pconfig($uid, 'system', 'message_filter_incl', trim((string) ($data['message_filter_incl'] ?? '')));
        set_pconfig($uid, 'system', 'message_filter_excl', trim((string) ($data['message_filter_excl'] ?? '')));

        // Permission limits and the group-actor flag only apply to the custom role (core keeps
        // these in Settings/Privacy; the SPA surfaces them as a modal on the channel form).
        // Runs after the role-change block so explicit values win over the role preset.
        if ($role === 'custom') {
            foreach (Permissions::Perms() as $k => $perm) {
                if (isset($data[$k]))
                    PermissionLimits::Set($uid, $k, intval($data[$k]));
            }
            if (isset($data['group_actor']))
                set_pconfig($uid, 'system', 'group_actor', ((intval($data['group_actor']) == 1) ? 1 : 0));
        }

        // channel_max_friend_req: core's settings page displays maxreq but omits it from its
        // post handler; persisting it here is deliberate.
        q("UPDATE channel SET channel_pageflags = %d, channel_timezone = '%s',
            channel_location = '%s', channel_expire_days = %d, channel_max_friend_req = %d
            WHERE channel_id = %d",
            intval($pageflags),
            dbesc($timezone),
            dbesc(notags(trim((string) ($data['defloc'] ?? '')))),
            intval($data['expire'] ?? 0),
            max(0, intval($data['maxreq'] ?? 0)),
            intval($uid)
        );

        Master::Summon(['Directory', $uid]);
        Libsync::build_sync_packet($uid);

        Response::send(['status' => 'ok']);
    }


    private function postIntegrationsSettings(int $uid, array $data): void
    {
        $action = $data['action'] ?? '';

        if (!in_array($action, ['install', 'uninstall', 'nav', 'pin', 'reorder', 'toggle-frontend', 'kanban', 'startpage', 'article_reviewers'], true))
            Response::error(400, 'Invalid request');

        // The cards module's kanban board — a plain per-user flag rather than an
        // app, since it switches a view inside an app that's already installed.
        if ($action === 'article_reviewers') {
            $g = (string) ($data['group'] ?? '');
            if ($g !== '' && !q("SELECT id FROM pgrp WHERE uid = %d AND hash = '%s' AND deleted = 0 LIMIT 1", $uid, dbesc($g)))
                Response::error(400, 'Unknown privacy group');
            set_pconfig($uid, 'spa', 'article_reviewers', $g);
            Response::send(['status' => 'ok']);
        }

        if ($action === 'kanban') {
            set_pconfig($uid, 'spa', 'kanban', intval($data['enabled'] ?? 0) === 1 ? 1 : 0);
            Response::send(['status' => 'ok']);
        }

        // Mirrors the startpage addon's Mod_Startpage::post(): same gate, same
        // normalisation ("channel" → "channel/<nick>", no surrounding slashes).
        if ($action === 'startpage') {
            if (!\Zotlabs\Lib\Apps::addon_app_installed($uid, 'startpage'))
                Response::error(403, 'Startpage app not installed');
            $page = trim(trim(strip_tags((string) ($data['startpage'] ?? ''))), '/');
            if ($page === 'channel')
                $page = 'channel/' . \App::$channel['channel_address'];
            q("update channel set channel_startpage = '%s' where channel_id = %d",
                dbesc($page), intval($uid));
            \App::$channel['channel_startpage'] = $page;
            Response::send(['status' => 'ok', 'startpage' => $page]);
        }

        if ($action === 'reorder') {
            $raw = $data['order'] ?? null;
            if (!is_array($raw)) Response::error(400, 'Invalid order');
            $order = array_values(array_filter(
                array_map(fn($n) => is_string($n) ? notags(trim($n)) : null, $raw),
                fn($n) => $n !== null && $n !== ''
            ));
            set_pconfig($uid, 'spa', 'nav_order', json_encode($order));
            Response::send(['status' => 'ok']);
        }

        if ($action === 'toggle-frontend') {
            $id = notags(trim($data['id'] ?? ''));
            if (!$id) Response::error(400, 'Invalid request');
            // The list holds modules whose state the user flipped away from the
            // module's default; only the client knows those defaults, so it sends
            // `override`. `enabled` is the pre-defaults fallback for old bundles.
            $override = array_key_exists('override', $data)
                ? !empty($data['override'])
                : empty($data['enabled']);
            $raw = get_pconfig($uid, 'spa', 'disabled_frontend_modules', '');
            $disabled = $raw ? (json_decode($raw, true) ?? []) : [];
            if (!is_array($disabled)) $disabled = [];
            $disabled = array_values(array_diff($disabled, [$id]));
            if ($override) $disabled[] = $id;
            set_pconfig($uid, 'spa', 'disabled_frontend_modules', json_encode($disabled));
            Response::send(['status' => 'ok']);
        }

        // A favorite with no app behind it (SPA-only module): just a nav path.
        if ($action === 'pin' && isset($data['path'])) {
            $path = trim((string) $data['path']);
            if (!preg_match('#^/[A-Za-z0-9/_-]*$#', $path)) Response::error(400, 'Invalid path');
            $paths = json_decode((string) get_pconfig($uid, 'spa', 'pinned_paths', '[]'), true);
            if (!is_array($paths)) $paths = [];
            $paths = array_values(array_diff($paths, [$path]));
            if (!empty($data['enabled'])) $paths[] = $path;
            set_pconfig($uid, 'spa', 'pinned_paths', json_encode($paths));
            Response::send(['status' => 'ok']);
        }

        $name = notags(trim($data['name'] ?? ''));
        // The nav (rail/drawer star) only knows an app by url: /spa/nav sends
        // translated names, which don't match app_name. Pin only.
        $url = ($action === 'pin') ? trim((string) ($data['url'] ?? '')) : '';
        if (!$name && !$url) Response::error(400, 'Invalid request');

        // Key on the installed row's own guid: getIntegrationsSettings() matches
        // rows by app_name, and a row can carry a guid that isn't the hash of that
        // name (e.g. one installed under an older/translated name). Fall back to
        // the whirlpool hash core uses for system apps when nothing is installed.
        $row  = $name
            ? q("SELECT app_id FROM app WHERE app_channel = %d AND app_name = '%s' AND app_deleted = 0 LIMIT 1",
                intval($uid), dbesc($name))
            : q("SELECT app_id FROM app WHERE app_channel = %d AND app_url = '%s' AND app_deleted = 0 LIMIT 1",
                intval($uid), dbesc($url));
        if (!$name && !$row) Response::error(404, 'App not found');
        $guid = $row ? $row[0]['app_id'] : hash('whirlpool', $name);

        if ($action === 'install') {
            // translate=false — must match the canonical $name the frontend
            // sent (sourced from getIntegrationsSettings(), also canonical).
            $system = \Zotlabs\Lib\Apps::get_system_apps(false);
            $app    = null;
            foreach ($system as $s) {
                if (($s['name'] ?? '') === $name) { $app = $s; break; }
            }
            if (!$app) Response::error(404, 'App not found');

            $app['uid']    = $uid;
            $app['guid']   = $guid;
            $app['system'] = 1;
            \Zotlabs\Lib\Apps::app_install($uid, $app);
            self::syncApp($uid, $guid);

        } elseif ($action === 'uninstall') {
            // Read the row before destroying it — core's Appman does the same,
            // then flags the copy deleted so clones remove theirs.
            $sync = q("SELECT * FROM app WHERE app_channel = %d AND app_id = '%s' LIMIT 1",
                intval($uid), dbesc($guid));
            \Zotlabs\Lib\Apps::app_destroy($uid, ['guid' => $guid]);
            if ($sync) {
                $sync[0]['app_deleted'] = 1;
                Libsync::build_sync_packet($uid,
                    [(intval($sync[0]['app_system']) ? 'sysapp' : 'app') => $sync]);
            }

        } elseif ($action === 'nav' || $action === 'pin') {
            // app must be installed first
            $installed = q(
                "SELECT id FROM app WHERE app_id = '%s' AND app_channel = %d AND app_deleted = 0 LIMIT 1",
                dbesc($guid), intval($uid)
            );
            if (!$installed) Response::error(400, 'App must be installed first');

            // app_feature() is a pure toggle (add/remove), not a set — only
            // flip a term when its current presence disagrees with the
            // desired end state. Pinned = a favorite, featured = in the nav;
            // either alone makes the app visible.
            //  nav on:   feature it (in the nav, not a favorite)
            //  nav off:  clear both, so it leaves the nav entirely
            //  pin on:   pin it
            //  pin off:  unpin, but feature it so un-favoriting doesn't
            //            also hide the app
            $terms = q(
                "SELECT term FROM term WHERE otype = %d AND oid = %d",
                intval(TERM_OBJ_APP), intval($installed[0]['id'])
            );
            $termNames = $terms ? array_column($terms, 'term') : [];
            $isPinned   = in_array('nav_pinned_app', $termNames, true);
            $isFeatured = in_array('nav_featured_app', $termNames, true);
            $enabled    = !empty($data['enabled']);

            if ($action === 'pin') {
                if ($enabled !== $isPinned) \Zotlabs\Lib\Apps::app_feature($uid, ['guid' => $guid], 'nav_pinned_app');
                if (!$enabled && !$isFeatured) \Zotlabs\Lib\Apps::app_feature($uid, ['guid' => $guid], 'nav_featured_app');
            } elseif ($enabled) {
                if (!$isPinned && !$isFeatured) \Zotlabs\Lib\Apps::app_feature($uid, ['guid' => $guid], 'nav_featured_app');
            } else {
                if ($isPinned)   \Zotlabs\Lib\Apps::app_feature($uid, ['guid' => $guid], 'nav_pinned_app');
                if ($isFeatured) \Zotlabs\Lib\Apps::app_feature($uid, ['guid' => $guid], 'nav_featured_app');
            }
        }

        Response::send(['status' => 'ok']);
    }

    private function postLocationsSettings(int $uid, array $data): void
    {
        $channel = App::get_channel();
        $action = $data['action'] ?? '';

        if (!in_array($action, ['set_primary', 'drop', 'sync'], true))
            Response::error(400, 'Invalid request');

        if ($action === 'sync') {
            Master::Summon(['Notifier', 'refresh_all', $channel['channel_id']]);
            Response::send(['success' => true]);
        }

        $hubloc_id = intval($data['id'] ?? 0);
        if (!$hubloc_id) Response::error(400, 'Invalid request');

        $r = q(
            "select * from hubloc where hubloc_id = %d and hubloc_hash = '%s' limit 1",
            intval($hubloc_id),
            dbesc($channel['channel_hash'])
        );
        if (!$r) Response::error(404, 'Location not found');

        if ($action === 'set_primary') {
            q(
                "UPDATE hubloc SET hubloc_primary = 0 WHERE hubloc_primary = 1 AND hubloc_hash = '%s'",
                dbesc($channel['channel_hash'])
            );
            q(
                "UPDATE hubloc SET hubloc_primary = 1 WHERE hubloc_id = %d AND hubloc_hash = '%s'",
                intval($hubloc_id),
                dbesc($channel['channel_hash'])
            );

            $x = q(
                "select * from hubloc where hubloc_id = %d and hubloc_hash = '%s'",
                intval($hubloc_id),
                dbesc($channel['channel_hash'])
            );
            if ($x) hubloc_change_primary($x[0]);

            Master::Summon(['Notifier', 'refresh_all', $channel['channel_id']]);
            Response::send(['success' => true]);
        }

        // drop
        if ($r[0]['hubloc_url'] === z_root())
            Response::error(400, 'Cannot drop the local hub location');

        if (intval($r[0]['hubloc_primary'])) {
            $x = q(
                "select hubloc_id from hubloc where hubloc_primary = 1 and hubloc_hash = '%s'",
                dbesc($channel['channel_hash'])
            );
            if (!$x || count($x) === 1)
                Response::error(400, 'Please select another location to become primary before removing the primary location');
        }

        q(
            "UPDATE hubloc SET hubloc_deleted = 1 WHERE hubloc_id_url = '%s' AND hubloc_hash = '%s'",
            dbesc($r[0]['hubloc_id_url']),
            dbesc($channel['channel_hash'])
        );

        Master::Summon(['Notifier', 'refresh_all', $channel['channel_id']]);
        Response::send(['success' => true]);
    }

    private function postProfileSettings(int $uid, array $data): void
    {
        $fields = [
            'fullname' => notags(trim($data['name'] ?? '')),
            'pdesc' => notags(trim($data['pdesc'] ?? '')),
            'homepage' => notags(trim($data['homepage'] ?? '')),
            'hometown' => notags(trim($data['hometown'] ?? '')),
            'gender' => notags(trim($data['gender'] ?? '')),
            'dob' => notags(trim($data['birthday'] ?? '')),
            'about' => escape_tags($data['about'] ?? ''),
            'keywords' => notags(trim($data['keywords'] ?? '')),
            'hide_friends' => intval($data['hide_friends'] ?? 0),
            'publish' => intval($data['publish'] ?? 0),
        ];

        $profile = \Zotlabs\Lib\Profile::load($uid, 'default');
        if (!$profile)
            Response::error(404, 'Profile not found');

        q("UPDATE profile SET
        fullname = '%s', pdesc = '%s', homepage = '%s', hometown = '%s',
        gender = '%s', dob = '%s', about = '%s', keywords = '%s', hide_friends = %d, publish = %d
        WHERE uid = %d AND is_default = 1",
            dbesc($fields['fullname']),
            dbesc($fields['pdesc']),
            dbesc($fields['homepage']),
            dbesc($fields['hometown']),
            dbesc($fields['gender']),
            dbesc($fields['dob']),
            dbesc($fields['about']),
            dbesc($fields['keywords']),
            intval($fields['hide_friends']),
            intval($fields['publish']),
            intval($uid));

        // Sync xchan_hidden immediately so directory listing takes effect without waiting for the daemon
        $channel = \App::get_channel();
        if ($channel) {
            $hidden = 1 - $fields['publish'];
            q("UPDATE xchan SET xchan_hidden = %d WHERE xchan_hash = '%s'",
                intval($hidden),
                dbesc($channel['channel_hash']));
        }

        // Propagate name change to channel + xchan tables
        if ($fields['fullname']) {
            q("UPDATE channel SET channel_name = '%s' WHERE channel_id = %d",
                dbesc($fields['fullname']), intval($uid));

            if ($channel)
                q("UPDATE xchan SET xchan_name = '%s', xchan_name_date = '%s' WHERE xchan_hash = '%s'",
                    dbesc($fields['fullname']),
                    dbesc(datetime_convert()),
                    dbesc($channel['channel_hash']));
        }

        // Clone sync to the channel's other hubs
        $r = q("SELECT * FROM profile WHERE uid = %d AND is_default = 1 LIMIT 1", intval($uid));
        if ($r)
            Libsync::build_sync_packet($uid, ['profile' => $r]);

        // Directory update + Notifier refresh_all -> connections (zot6, and AP via pubcrawl)
        \Zotlabs\Daemon\Master::Summon(['Directory', $uid]);

        Response::send(['status' => 'ok']);
    }

    private function postDangerSettings(int $uid, array $data): void
    {
        $action = $data['action'] ?? '';

        if ($action === 'remove_channel') {
            // Mirrors Zotlabs\Module\Removeme
            $account = App::get_account();
            if (!$account)
                Response::error(403, 'Permission denied');

            // Channel removal is irreversible — require the account password as a
            // confirmation step (defence-in-depth beyond the CSRF-protected session).
            $password = (string) ($data['password'] ?? '');
            if ($password === '')
                Response::error(400, 'Password confirmation is required');

            $x = account_verify_password($account['account_email'], $password);
            if (!$x || !$x['account'])
                Response::error(403, 'Incorrect password');

            if ($account['account_password_changed'] > \DBA::$dba->get_null_date()) {
                $d1 = datetime_convert('UTC', 'UTC', 'now - 48 hours');
                if ($account['account_password_changed'] > $d1)
                    Response::error(403, 'Channel removals are not allowed within 48 hours of changing the account password.');
            }

            channel_remove($uid, true, true);
            Response::send(['status' => 'ok', 'redirect' => z_root()]);
        }

        Response::error(400, 'Unknown action');
    }

    // Feature groups/names not offered in the SPA (no corresponding UI, or
    // superseded — e.g. emoji reactions are always on here).
    private const EXCLUDED_FEATURE_GROUPS = ['channel_home'];
    private const EXCLUDED_FEATURES = ['emojis'];

    private function getFeaturesSettings(): void
    {
        $uid = local_channel();
        require_once('include/features.php');

        $features_raw = SpaFeatures::merge(get_features(false));
        $result = [];

        foreach ($features_raw as $group_key => $group) {
            if (!is_array($group) || in_array($group_key, self::EXCLUDED_FEATURE_GROUPS, true)) continue;
            $group_label = '';
            foreach ($group as $idx => $item) {
                if ($idx === 0) {
                    $group_label = is_string($item) ? $item : '';
                    continue;
                }
                if (!is_array($item) || count($item) < 2) continue;

                $name = $item[0] ?? '';
                if (!$name || in_array($name, self::EXCLUDED_FEATURES, true)) continue;

                $result[] = [
                    'name'        => $name,
                    'label'       => $item[1] ?? $name,
                    'description' => $item[2] ?? '',
                    'group'       => $group_label,
                    'group_key'   => $group_key,
                    'enabled'     => SpaFeatures::enabled($uid, $name),
                    // An admin lock (Config feature_lock, item[4]) overrides the
                    // member's own setting in feature_enabled(); core hides these,
                    // the SPA shows them disabled so the state is still visible.
                    'locked'      => ($item[4] ?? false) !== false,
                ];
            }
        }

        Response::send(['features' => $result]);
    }

    private function postFeaturesSettings(int $uid, array $data): void
    {
        require_once('include/features.php');

        $feature = notags(trim($data['feature'] ?? ''));
        $enabled = intval($data['enabled'] ?? 0) ? 1 : 0;

        if (!$feature) Response::error(400, 'Feature name required');

        // Validate the feature exists in the system feature list and isn't
        // one the SPA excludes from its Features UI.
        if (in_array($feature, self::EXCLUDED_FEATURES, true)) Response::error(400, 'Unknown feature');

        $features_raw = SpaFeatures::merge(get_features(false));
        $valid = false;
        $locked = false;
        foreach ($features_raw as $group_key => $group) {
            if (!is_array($group) || in_array($group_key, self::EXCLUDED_FEATURE_GROUPS, true)) continue;
            foreach ($group as $idx => $item) {
                if ($idx === 0 || !is_array($item)) continue;
                if (($item[0] ?? '') === $feature) {
                    $valid = true;
                    $locked = ($item[4] ?? false) !== false;
                    break 2;
                }
            }
        }

        if (!$valid) Response::error(400, 'Unknown feature');
        // feature_enabled() would ignore the pconfig anyway; don't pretend it saved.
        if ($locked) Response::error(403, 'Feature is locked by the hub admin');

        set_pconfig($uid, 'feature', $feature, $enabled);
        Response::send(['status' => 'ok', 'enabled' => (bool) $enabled]);
    }
}
