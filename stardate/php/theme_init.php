<?php

// Drop SabreDAV's hardcoded CSP from /cloud page renders.
//
// Any browser GET to a DAV collection passes through
// Sabre\DAV\Browser\Plugin::httpGet(), which sets
//   Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'self'; font-src 'self';
// (vendor/sabre/dav/lib/DAV/Browser/Plugin.php). It names no script-src, so the
// default-src fallback blocks this theme's own SPA bundle and a shared,
// bookmarked or reloaded /cloud link renders a blank page.
//
// This file is included by construct_page() (boot.php) and nowhere else, so the
// removal is confined to page renders — a *file* GET under /cloud never gets
// here and keeps SabreDAV's policy, which still matters there: it is what
// sandboxes an inline-served upload (an SVG, or an .html from a channel with
// the 'code' permission, which Storage/File.php then does not force to
// text/plain). Only that exact policy is dropped; core's own CSP is written
// later in construct_page() and is unaffected.
foreach (headers_list() as $stardate_hdr) {
	if (stripos($stardate_hdr, 'content-security-policy:') === 0
		&& strpos($stardate_hdr, "default-src 'none'") !== false) {
		header_remove('Content-Security-Policy');
		break;
	}
}
unset($stardate_hdr);

// Allow blob: frames under core's opt-in CSP (system.content_security_policy).
// FilePreviewModal shows PDFs in an <iframe src="blob:…"> (a blob carries no
// Content-Disposition, so the browser renders instead of downloading), and
// core's default frame-src 'self' doesn't cover blob:. Inserted per request
// rather than register_hook()ed so existing hubs need no theme re-enable.
\Zotlabs\Extend\Hook::insert('content_security_policy', function (&$csp) {
	$csp['frame-src'][] = 'blob:';
});

// Core still runs the classic page behind the SPA shell, and its notices
// ("No entries (some entries may be hidden).") describe a page nobody sees;
// they would pop up later, wherever the SPA polls next. Drop the ones this
// request added. Older ones stay: "Settings saved" before a redirect here is
// real, and a request that redirects never gets to this file.
if (isset(App::$data['spa_notices'])) {
	$stardate_now = $stardate_keep = stardate_notices();
	// Only these two kinds: the same row also carries core's live SSE results.
	foreach (['notice', 'info'] as $stardate_kind) {
		if (empty($stardate_now[$stardate_kind]['notifications'])) {
			continue;
		}
		$stardate_old = array_values(array_intersect(
			$stardate_now[$stardate_kind]['notifications'],
			App::$data['spa_notices'][$stardate_kind]['notifications'] ?? []
		));
		if ($stardate_old) {
			$stardate_keep[$stardate_kind]['notifications'] = $stardate_old;
		} else {
			unset($stardate_keep[$stardate_kind]);
		}
	}
	if ($stardate_keep !== $stardate_now) {
		set_xconfig(stardate_notice_hash(), 'sse', 'notifications', $stardate_keep);
	}
	unset($stardate_now, $stardate_keep, $stardate_kind, $stardate_old);
}
