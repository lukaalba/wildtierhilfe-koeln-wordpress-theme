<?php
/**
 * SVG upload to the media library (for the tab icons).
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * SVG upload to the media library (for the tab icons), only for users who may
 * insert arbitrary HTML anyway (administrators) – SVGs can contain scripts.
 */
function wildtierhilfe_svg_upload_mimes($mimes)
{
	if (current_user_can('unfiltered_html')) {
		$mimes['svg'] = 'image/svg+xml';
	}
	return $mimes;
}
add_filter('upload_mimes', 'wildtierhilfe_svg_upload_mimes');

// WordPress doesn't always detect the file type of SVGs by itself
function wildtierhilfe_svg_check_filetype($data, $file, $filename)
{
	if (current_user_can('unfiltered_html') && strtolower(pathinfo($filename, PATHINFO_EXTENSION)) === 'svg') {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}
	return $data;
}
add_filter('wp_check_filetype_and_ext', 'wildtierhilfe_svg_check_filetype', 10, 3);
