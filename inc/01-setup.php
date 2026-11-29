<?php
/**
 * Basic setup: theme support, menu locations, emoji script, enqueueing CSS/JS, block editor.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Theme support and menu locations.
 */
function wildtierhilfe_setup()
{
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
	add_theme_support('custom-logo', [
		'height'      => 96,
		'width'       => 96,
		'flex-height' => true,
		'flex-width'  => true,
	]);
	add_theme_support('html5', ['search-form', 'gallery', 'caption', 'style', 'script']);

	// Color palette in the block editor (e.g. background color of cards)
	add_theme_support('editor-color-palette', [
		['name' => __('Weiß', 'wildtierhilfe'), 'slug' => 'white', 'color' => '#ffffff'],
		['name' => __('Mint', 'wildtierhilfe'), 'slug' => 'mint', 'color' => '#e8f5e0'],
		['name' => __('Creme', 'wildtierhilfe'), 'slug' => 'cream', 'color' => '#f5f4e0'],
		['name' => __('Sand', 'wildtierhilfe'), 'slug' => 'sand', 'color' => '#f5ece0'],
		['name' => __('Grün', 'wildtierhilfe'), 'slug' => 'brand', 'color' => '#245b38'],
		['name' => __('Dunkelgrün', 'wildtierhilfe'), 'slug' => 'brand-dark', 'color' => '#1d4a2d'],
		['name' => __('Text', 'wildtierhilfe'), 'slug' => 'text', 'color' => '#374151'],
	]);

	register_nav_menus([
		'primary' => __('Hauptmenü (Header)', 'wildtierhilfe'),
		'footer'  => __('Footer (z. B. Impressum, Datenschutz)', 'wildtierhilfe'),
	]);
}
add_action('after_setup_theme', 'wildtierhilfe_setup');

/**
 * Disable the WordPress emoji script: it stores a test result in the browser's
 * sessionStorage and loads emoji images from s.w.org (WordPress.org) when
 * needed. Modern browsers render emojis themselves anyway. This way the site
 * stores nothing on visitors' devices and loads nothing from third-party
 * servers (see also: no cookie banner needed).
 */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

/**
 * Version of an asset file: its modification time (prevents browser caching during development).
 * Falls back to the theme version if the file doesn't exist (yet).
 */
function wildtierhilfe_asset_version($relative_path)
{
	$file = get_theme_file_path($relative_path);
	return file_exists($file) ? filemtime($file) : wp_get_theme()->get('Version');
}

/**
 * Block editor: make blocks inserted from patterns (card, info box, animal …)
 * fully editable. Without this setting WordPress locks them to "content only",
 * which hides alignment, colors and styles, among other things.
 */
function wildtierhilfe_editor_settings($settings)
{
	$settings['disableContentOnlyForUnsyncedPatterns'] = true;
	return $settings;
}
add_filter('block_editor_settings_all', 'wildtierhilfe_editor_settings');

/**
 * Block editor: "Full width" toggle for cards.
 */
function wildtierhilfe_enqueue_editor_assets()
{
	wp_enqueue_script(
		'wildtierhilfe-editor',
		get_theme_file_uri('editor.js'),
		['wp-block-editor', 'wp-blocks', 'wp-components', 'wp-compose', 'wp-data', 'wp-element', 'wp-hooks', 'wp-server-side-render'],
		wildtierhilfe_asset_version('editor.js'),
		true
	);
}
add_action('enqueue_block_editor_assets', 'wildtierhilfe_enqueue_editor_assets');

/**
 * Enqueue CSS and JavaScript.
 */
function wildtierhilfe_enqueue_assets()
{
	wp_enqueue_style(
		'wildtierhilfe-style',
		get_stylesheet_uri(),
		[],
		wildtierhilfe_asset_version('style.css')
	);

	wp_enqueue_script(
		'wildtierhilfe-nav',
		get_theme_file_uri('nav.js'),
		[],
		wildtierhilfe_asset_version('nav.js'),
		true
	);

	wp_enqueue_script(
		'wildtierhilfe-tabs',
		get_theme_file_uri('tabs.js'),
		[],
		wildtierhilfe_asset_version('tabs.js'),
		true
	);

	wp_enqueue_script(
		'wildtierhilfe-popup',
		get_theme_file_uri('popup.js'),
		[],
		wildtierhilfe_asset_version('popup.js'),
		true
	);

	if (is_front_page()) {
		wp_enqueue_script(
			'wildtierhilfe-slider',
			get_theme_file_uri('slider.js'),
			[],
			wildtierhilfe_asset_version('slider.js'),
			true
		);
	}
}
add_action('wp_enqueue_scripts', 'wildtierhilfe_enqueue_assets');
