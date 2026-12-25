<?php

/**
 *   * Name: Terminal
 *   * Description: A phosphor screen. Monospace type, square line frames, a prompt-line nav with numbered tabs and a keyboard-hint status line, in green, amber, white or blue phosphor.
 *   * Version: 1.0 RC2
 *   * MinVersion: 11.0
 *   * MaxVersion: 15.0
 *   * Author: Saiwal sk@utsukta.org
 *   * Maintainer: Saiwal sk@utsukta.org
 *   * Compat: Hubzilla [*]
 *
 */

function terminal_init() {
	// What was already waiting before this page ran: see theme_init.php.
	App::$data['spa_notices'] = terminal_notices();
}

/** The observer's undelivered notice()/info() messages (boot.php's storage). */
function terminal_notices() {
	return get_xconfig(terminal_notice_hash(), 'sse', 'notifications', []) ?: [];
}

function terminal_notice_hash() {
	return get_observer_hash() ?: 'sse_id.' . session_id();
}
