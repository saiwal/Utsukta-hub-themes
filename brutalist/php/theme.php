<?php

/**
 *   * Name: Brutalist
 *   * Description: Raw and loud. Thick ink borders, hard offset shadows, square corners and all-caps chrome, in whichever colour scheme you pick.
 *   * Version: 1.0 RC2
 *   * MinVersion: 11.0
 *   * MaxVersion: 15.0
 *   * Author: Saiwal sk@utsukta.org
 *   * Maintainer: Saiwal sk@utsukta.org
 *   * Compat: Hubzilla [*]
 *
 */

function brutalist_init() {
	// What was already waiting before this page ran: see theme_init.php.
	App::$data['spa_notices'] = brutalist_notices();
}

/** The observer's undelivered notice()/info() messages (boot.php's storage). */
function brutalist_notices() {
	return get_xconfig(brutalist_notice_hash(), 'sse', 'notifications', []) ?: [];
}

function brutalist_notice_hash() {
	return get_observer_hash() ?: 'sse_id.' . session_id();
}
