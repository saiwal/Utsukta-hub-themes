<?php

/**
 *   * Name: Gazette
 *   * Description: Your hub as a daily newspaper. A serif masthead and section nav, hairline column rules, a lead story set in columns with a drop cap, in whichever colour scheme you pick.
 *   * Version: 1.0 RC3
 *   * MinVersion: 11.0
 *   * MaxVersion: 15.0
 *   * Author: Saiwal sk@utsukta.org
 *   * Maintainer: Saiwal sk@utsukta.org
 *   * Compat: Hubzilla [*]
 *
 */

function gazette_init() {
	// What was already waiting before this page ran: see theme_init.php.
	App::$data['spa_notices'] = gazette_notices();
}

/** The observer's undelivered notice()/info() messages (boot.php's storage). */
function gazette_notices() {
	return get_xconfig(gazette_notice_hash(), 'sse', 'notifications', []) ?: [];
}

function gazette_notice_hash() {
	return get_observer_hash() ?: 'sse_id.' . session_id();
}
