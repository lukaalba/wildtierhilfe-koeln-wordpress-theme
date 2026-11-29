<?php
/**
 * Grundeinrichtung: Theme-Unterstützung, Menüpositionen, Emoji-Skript, CSS/JS einbinden, Block-Editor.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Theme-Unterstützung und Menüpositionen.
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

	// Farbpalette im Block-Editor (z. B. Hintergrundfarbe von Karten)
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
 * WordPress-Emoji-Skript abschalten: Es speichert ein Testergebnis im
 * sessionStorage des Browsers und lädt bei Bedarf Emoji-Grafiken von
 * s.w.org (WordPress.org). Moderne Browser stellen Emojis ohnehin selbst dar.
 * So setzt die Seite nichts auf dem Gerät der Besucher und lädt nichts von
 * fremden Servern (siehe auch: kein Cookie-Banner nötig).
 */
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('admin_print_scripts', 'print_emoji_detection_script');
remove_action('admin_print_styles', 'print_emoji_styles');
add_filter('emoji_svg_url', '__return_false');

/**
 * Version einer Asset-Datei: Änderungszeitpunkt (verhindert Browser-Caching beim Entwickeln).
 * Fällt auf die Theme-Version zurück, falls die Datei (noch) nicht existiert.
 */
function wildtierhilfe_asset_version($relative_path)
{
	$file = get_theme_file_path($relative_path);
	return file_exists($file) ? filemtime($file) : wp_get_theme()->get('Version');
}

/**
 * Block-Editor: Aus Vorlagen eingefügte Blöcke (Karte, Infobox, Tierart …) voll
 * bearbeitbar machen. Ohne diese Einstellung sperrt WordPress sie auf
 * "nur Inhalt" – dann fehlen u. a. Ausrichtung, Farben und Stile.
 */
function wildtierhilfe_editor_settings($settings)
{
	$settings['disableContentOnlyForUnsyncedPatterns'] = true;
	return $settings;
}
add_filter('block_editor_settings_all', 'wildtierhilfe_editor_settings');

/**
 * Block-Editor: Schalter "Volle Breite" für Karten.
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
 * CSS und JavaScript einbinden.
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
