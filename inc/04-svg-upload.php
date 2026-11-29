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
function wildtierhilfe_svg_upload_mimes($mimes)
{
	if (current_user_can('unfiltered_html')) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
}
add_filter('upload_mimes', 'wildtierhilfe_svg_upload_mimes');

// WordPress erkennt den Dateityp von SVGs nicht immer selbst
function wildtierhilfe_svg_check_filetype($data, $file, $filename)
{
	if (current_user_can('unfiltered_html') && strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'svg') {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}
	return $data;
}
add_filter('wp_check_filetype_and_ext', 'wildtierhilfe_svg_check_filetype', 10, 3);
