<?php

namespace {

	/**
	 * Group-only delivery of public posts — see spa-core Api/GroupOnly.php.
	 * Registered by SpaTheme::HOOKS on theme enable.
	 */
	function solidified_grouponly_collect(&$arr) {
		require_once __DIR__ . '/../vendor/autoload.php';
		\Utsukta\SpaCore\Api\GroupOnly::collect($arr);
	}
}
