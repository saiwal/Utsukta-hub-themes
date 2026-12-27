<?php

namespace {

	/**
	 * The live layer (optional Bun sidecar) — see spa-core Api/Live.php.
	 * Registered by SpaTheme::HOOKS; each returns at once unless Admin → Live
	 * is on and the sidecar is running.
	 */

	/** chat_post — publishes room:<id> once the message row exists. */
	function solidified_live_chat_post(&$arr) {
		require_once __DIR__ . '/../vendor/autoload.php';
		\Utsukta\SpaCore\Api\Live::onChatPost($arr);
	}

	/** item_stored — a DM copy for a local channel → user:<hash>. */
	function solidified_live_item_stored(&$arr) {
		require_once __DIR__ . '/../vendor/autoload.php';
		\Utsukta\SpaCore\Api\Live::onItemStored($arr);
	}

	/** enotify_store_end — a notification for a local channel → user:<hash>. */
	function solidified_live_notify(&$arr) {
		require_once __DIR__ . '/../vendor/autoload.php';
		\Utsukta\SpaCore\Api\Live::onNotify($arr);
	}
}
