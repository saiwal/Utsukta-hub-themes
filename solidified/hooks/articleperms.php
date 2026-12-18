<?php

namespace {

	/**
	 * permissions_list — adds write_articles (who may submit articles).
	 * Logic: spa-core Api/ArticlePerms.php.
	 */
	function solidified_articleperms_permissions_list(&$arr) {
		require_once __DIR__ . '/../vendor/autoload.php';
		\Utsukta\SpaCore\Api\ArticlePerms::permissionsList($arr);
	}
}
