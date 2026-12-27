<?php
namespace Utsukta\SpaCore\Api;

use Utsukta\SpaCore\Api\Handlers;

class Router
{
    private static array $map = [
        'pconfig' => Handlers\Pconfig::class,
        'sw' => Handlers\Sw::class,
        'manifest' => Handlers\Manifest::class,
        'csrf' => Handlers\Csrf::class,
        'siteinfo' => Handlers\Siteinfo::class,
        'emoji-groups' => Handlers\EmojiGroups::class,
        'settings' => Handlers\Settings::class,
        'portability' => Handlers\Portability::class,
        'userconfig' => Handlers\UserConfig::class,
        'help' => Handlers\Help::class,
        'display' => Handlers\Display::class,
        'chat' => Handlers\Chat::class,
        'chatfed' => Handlers\ChatFed::class,
        'chatids' => Handlers\ChatIds::class,
        'cal' => Handlers\Cal::class,
        'addressbook' => Handlers\Addressbook::class,
        'pubsites' => Handlers\Pubsites::class,
        'manage' => Handlers\Manage::class,
        'new-channel' => Handlers\NewChannel::class,
        'stream-widgets' => Handlers\StreamWidgets::class,
        'widget-layout' => Handlers\WidgetLayout::class,
        'keymap'        => Handlers\Keymap::class,
        'widget-templates' => Handlers\WidgetTemplates::class,
        'push-subscription' => Handlers\PushSubscription::class,
        'drafts' => Handlers\Drafts::class,
        'scheduled' => Handlers\Scheduled::class,
        'item' => Handlers\Item::class,
        'item-source' => Handlers\Itemsrc::class,
        'privacy-groups' => Handlers\PrivacyGroups::class,
        'articles' => Handlers\Articles::class,
        'cards' => Handlers\Cards::class,
        'network' => Handlers\Network::class,
        'hq-messages' => Handlers\HqMessages::class,
        'channel' => Handlers\Channel::class,
        'channel-activities' => Handlers\ChannelActivities::class,
        'profile' => Handlers\Profile::class,
        'profiles' => Handlers\Profiles::class,
        'photos' => Handlers\Photos::class,
        'files'  => Handlers\Files::class,
        'pubstream' => Handlers\Pubstream::class,
        'webpages' => Handlers\Webpages::class,
        'blocks' => Handlers\Blocks::class,
        'menus' => Handlers\Menus::class,
        'notes' => Handlers\Notes::class,
        'wiki' => Handlers\Wiki::class,
        'nav' => Handlers\Nav::class,
        'admin' => Handlers\Admin::class,
        'login'    => Handlers\Login::class,
        'rmagic'   => Handlers\Rmagic::class,
        'logout'   => Handlers\Logout::class,
        'register' => Handlers\Register::class,
        'regate'   => Handlers\Regate::class,
        'password-reset' => Handlers\PasswordReset::class,
        'search' => Handlers\Search::class,
        'share' => Handlers\Share::class,
        'tokens' => Handlers\Tokens::class,
        'lockview' => Handlers\Lockview::class,
        'saved-searches' => Handlers\SavedSearches::class,
        'bookmarks'      => Handlers\Bookmarks::class,
        'avatar'         => Handlers\Avatar::class,
        'site-logo'      => Handlers\SiteLogo::class,
        'folders'        => Handlers\Folders::class,
        'xchan'          => Handlers\Xchan::class,
        'nodeinfo'       => Handlers\Nodeinfo::class,
        'connections'    => Handlers\Connections::class,
        'sources'        => Handlers\Sources::class,
        'invite'         => Handlers\Invite::class,
        'directory'      => Handlers\Directory::class,
        'delivery'       => Handlers\Delivery::class,
        'tasks'          => Handlers\Tasks::class,
        'cart'           => Handlers\Cart::class,
        'rss-feed'       => Handlers\Rss::class,
        'feed'           => Handlers\Feed::class,
        'weather'        => Handlers\Weather::class,
        'jellyfin-nowplaying' => Handlers\JellyfinNowPlaying::class,
        'vault'          => Handlers\Vault::class,
        'geocode'        => Handlers\Geocode::class,
        'link-meta'      => Handlers\Linkmeta::class,
        'oembed'         => Handlers\Oembed::class,
        'announcements'  => Handlers\Announcements::class,
        'blocklist'      => Handlers\Blocklist::class,
        'notify'         => Handlers\Notify::class,
        'notifications'  => Handlers\Notifications::class,
        'moderate'       => Handlers\Moderate::class,
        'links'          => Handlers\Links::class,
        'find'           => Handlers\Find::class,
        'topics'         => Handlers\Topics::class,
        'contentlist'    => Handlers\ContentList::class,
        'live'           => Handlers\Live::class,
    ];

    public static function dispatch(string $method): void
    {
        // URL: /spa/settings       → argv: [0]=api  [1]=settings
        // URL: /spa/connections/42 → argv: [0]=api  [1]=connections  [2]=42
        // Decode percent-encoded segments (needed for mid values in /spa/item/:mid/*)
        \App::$argv = array_map('urldecode', \App::$argv);

        SpaTheme::sync();

        $resource = \App::$argv[1] ?? null;

        if (!$resource) {
            Response::error(400, 'No resource specified');
        }

        if (!isset(self::$map[$resource])) {
            Response::error(404, "Unknown endpoint: {$resource}");
        }

        $handlerClass = self::$map[$resource];
        $handler = new $handlerClass();

        if (!method_exists($handler, $method)) {
            Response::error(405, 'Method not allowed');
        }

        // A fatal error (uncaught exception, failed require, an addon hook
        // crashing) otherwise ends the request as an empty 500 that says
        // nothing. Answer in the envelope instead, with the error's first line
        // (directories stripped) so a visitor's popup and the hub log name it.
        register_shutdown_function(function () {
            $e = error_get_last();
            if (!$e || !($e['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR | E_RECOVERABLE_ERROR))) return;
            $msg = strtok((string) $e['message'], "\n") . ' (' . basename($e['file']) . ':' . $e['line'] . ')';
            $msg = preg_replace('#(?:/[\w.\-]+)+/#', '', $msg);
            logger('spa fatal: ' . $e['message'] . ' in ' . $e['file'] . ':' . $e['line']);
            if (headers_sent()) return;
            while (ob_get_level()) ob_end_clean();
            http_response_code(500);
            header('Content-Type: application/json');
            echo json_encode(['error' => ['status' => 500, 'message' => $msg]]);
        });

        // Clone sync. PConfig::Set() stages every change it makes in
        // App::$config[$uid]['transient'], and build_sync_packet() ships that
        // alongside the channel row — so one hook here syncs any handler's
        // pconfig writes instead of each one remembering to. Handlers exit
        // inside Response::send(), hence shutdown rather than after the call.
        // Channel-table writes still emit their own packet explicitly.
        register_shutdown_function(function () {
            $uid = local_channel();
            if ($uid && !empty(\App::$config[$uid]['transient']))
                \Zotlabs\Lib\Libsync::build_sync_packet($uid);
        });

        // Any SPA write by a channel may change what its content links to.
        if ($method !== 'get' && local_channel() && !Handlers\Links::keepsGraph(\App::$argv)) {
            \Zotlabs\Lib\Cache::set(Handlers\Links::cacheKey(local_channel()), '');
        }

        $handler->$method();
    }
}
