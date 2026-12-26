<?php

/**
 *   * Name: Solidified
 *   * Description: SolidJS based theme
 *   * Version: 1.0 RC33
 *   * MinVersion: 11.0
 *   * MaxVersion: 15.0
 *   * Author: Saiwal sk@utsukta.org
 *   * Maintainer: Saiwal sk@utsukta.org
 *   * Compat: Hubzilla [*]
 *
 */

function solidified_init() {
	// What was already waiting before this page ran: see theme_init.php.
	App::$data['spa_notices'] = solidified_notices();
}

/** The observer's undelivered notice()/info() messages (boot.php's storage). */
function solidified_notices() {
	return get_xconfig(solidified_notice_hash(), 'sse', 'notifications', []) ?: [];
}

function solidified_notice_hash() {
	return get_observer_hash() ?: 'sse_id.' . session_id();
}
