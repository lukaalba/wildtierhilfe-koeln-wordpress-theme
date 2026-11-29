<?php
/**
 * SVG-Upload in die Mediathek (für die Tab-Icons).
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * SVG-Upload in die Mediathek (für die Tab-Icons), nur für Nutzer, die ohnehin
 * beliebiges HTML einfügen dürfen (Administratoren) – SVGs können Skripte enthalten.
 */
add_filter('upload_mimes', function ($mimes) {
	if (current_user_can('unfiltered_html')) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
});

// WordPress erkennt den Dateityp von SVGs nicht immer selbst
add_filter('wp_check_filetype_and_ext', function ($data, $file, $filename) {
	if (current_user_can('unfiltered_html') && strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'svg') {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}
	return $data;
}, 10, 3);
