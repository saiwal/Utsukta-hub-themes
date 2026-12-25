<?php

/**
 *   * Name: Stardate
 *   * Description: Your hub, on the bridge. Starship consoles in orange and lavender, page controls built into the frame, chirping keys and a live stardate.
 *   * Version: 1.0 RC2
 *   * MinVersion: 11.0
 *   * MaxVersion: 15.0
 *   * Author: Saiwal sk@utsukta.org
 *   * Maintainer: Saiwal sk@utsukta.org
 *   * Compat: Hubzilla [*]
 *
 */

function stardate_init() {
	// What was already waiting before this page ran: see theme_init.php.
	App::$data['spa_notices'] = stardate_notices();
}

/** The observer's undelivered notice()/info() messages (boot.php's storage). */
function stardate_notices() {
	return get_xconfig(stardate_notice_hash(), 'sse', 'notifications', []) ?: [];
}

function stardate_notice_hash() {
	return get_observer_hash() ?: 'sse_id.' . session_id();
}
