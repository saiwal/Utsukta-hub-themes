<?php

namespace {

	use Zotlabs\Lib\Config;

	/**
	 * Hooked on Zotlabs\Lib\Enotify's "enotify_store_end" (registered by
	 * SpaTheme::HOOKS). Fires for every finalised in-app notification
	 * (comment, like, DM, mention, wall post, etc.) and fans it out to any
	 * Web Push subscriptions the recipient has registered via the SPA's
	 * POST /api/push-subscription (stored in pconfig cat "webpush").
	 *
	 * Also hooked on spa-core's own "spa_webpush" (chat notices from another
	 * hub, Api/Handlers/ChatFed.php), which passes the same datarray fields.
	 *
	 * $datarray fields used here (see Zotlabs\Lib\Enotify::submit()):
	 *   uid (recipient channel_id), xname (sender display name), msg (final
	 *   notification text), photo (sender avatar), link (permalink), hash.
	 *
	 * NOTE: $datarray['msg'] is raw bbcode (built from Enotify::submit()'s
	 * $epreamble templates, e.g. "[zrl=...]a direct message[/zrl]"), not
	 * pre-rendered HTML. It must go through bbcode() before strip_tags(),
	 * same as Api\Handlers\Notifications.php does for the in-app list —
	 * plain strip_tags() alone leaves the [zrl=...] markup in the payload.
	 */
	function solidified_webpush_send(&$datarray) {

		$uid = intval($datarray['uid'] ?? 0);
		if (!$uid) {
			return;
		}

		$raw = get_pconfig($uid, 'webpush', 'subscriptions');
		if (!$raw) {
			return;
		}

		$subs = json_decode($raw, true);
		if (!is_array($subs) || !$subs) {
			return;
		}

		$publicKey = Config::Get('system', 'webpush_vapid_public');
		$privateKey = Config::Get('system', 'webpush_vapid_private');
		if (!$publicKey || !$privateKey) {
			// No one has ever loaded the subscribe UI (which lazily generates
			// the keypair), so there is nothing valid to sign with yet.
			return;
		}

		// One push per notify row. When one activity is delivered twice at once,
		// both Enotify::submit() racers finalise the *same* row (see
		// notifyrace.php), so claim it: core fills msg right after this hook,
		// and only the first racer finds it still blank. Core writes the same
		// msg again afterwards, so the early write is harmless. Chat notices
		// (spa_webpush) have no notify row and no id.
		if (!empty($datarray['id'])) {
			$claim = q("update notify set msg = '%s' where id = %d and msg = ''",
				dbesc($datarray['msg'] ?? ''),
				intval($datarray['id'])
			);
			if (!$claim || !$claim->rowCount()) {
				return;
			}
		}

		require_once __DIR__ . '/../vendor/autoload.php';
		require_once('include/bbcode.php');

		try {
			$webPush = new \Minishlink\WebPush\WebPush([
				'VAPID' => [
					'subject' => z_root(),
					'publicKey' => $publicKey,
					'privateKey' => $privateKey,
				],
			]);
		} catch (\Throwable $e) {
			logger('webpush: failed to init WebPush client: ' . $e->getMessage());
			return;
		}

		$payload = json_encode([
			'title' => $datarray['xname'] ?? 'Hubzilla',
			'body' => trim(strip_tags(bbcode($datarray['msg'] ?? ''))),
			'icon' => $datarray['photo'] ?? '',
			'url' => $datarray['link'] ?? z_root(),
			'tag' => $datarray['hash'] ?? '',
		]);

		foreach ($subs as $endpoint => $sub) {
			try {
				$webPush->queueNotification(\Minishlink\WebPush\Subscription::create($sub), $payload);
			} catch (\Throwable $e) {
				logger('webpush: failed to queue for ' . $endpoint . ': ' . $e->getMessage());
				unset($subs[$endpoint]);
			}
		}

		// flush() is where the payload is encrypted and signed (EC keygen via
		// openssl, ECDH, VAPID JWT), so a malformed subscription key or a
		// host whose openssl can't make EC keys throws here. This hook runs
		// inside whatever stored the notification — a comment, a DM — and an
		// uncaught throw turned that request into an empty 500.
		$stale = [];
		try {
			foreach ($webPush->flush() as $report) {
				if ($report->isSuccess()) {
					continue;
				}
				$endpoint = $report->getEndpoint();
				if ($report->isSubscriptionExpired()) {
					$stale[] = $endpoint;
				} else {
					logger('webpush: delivery failed for ' . $endpoint . ': ' . $report->getReason());
				}
			}
		} catch (\Throwable $e) {
			logger('webpush: send failed: ' . $e->getMessage());
			return;
		}

		if ($stale) {
			foreach ($stale as $endpoint) {
				unset($subs[$endpoint]);
			}
			set_pconfig($uid, 'webpush', 'subscriptions', json_encode($subs));
		}
	}

}
