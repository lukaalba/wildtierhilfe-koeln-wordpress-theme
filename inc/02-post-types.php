<?php
/**
 * Post types "slide", "abschnitt" (section) and "tierart" (animal), plus the admin list of sections.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Post type "slide": the images of the carousel on the front page.
 * Each entry is one image (featured image); the order comes from the "Order"
 * field. Only visible in the admin, no pages of their own on the frontend.
 */
function wildtierhilfe_register_slide()
{
	register_post_type('slide', [
		'labels' => [
			'name'                  => __('Slider', 'wildtierhilfe'),
			'singular_name'         => __('Slide', 'wildtierhilfe'),
			'menu_name'             => __('Slider', 'wildtierhilfe'),
			'all_items'             => __('Alle Bilder', 'wildtierhilfe'),
			'add_new'               => __('Bild hinzufügen', 'wildtierhilfe'),
			'add_new_item'          => __('Neues Bild hinzufügen', 'wildtierhilfe'),
			'edit_item'             => __('Bild bearbeiten', 'wildtierhilfe'),
			'featured_image'        => __('Bild', 'wildtierhilfe'),
			'set_featured_image'    => __('Bild festlegen', 'wildtierhilfe'),
			'remove_featured_image' => __('Bild entfernen', 'wildtierhilfe'),
			'use_featured_image'    => __('Als Bild verwenden', 'wildtierhilfe'),
		],
		'public'        => false,
		'show_ui'       => true,
		'menu_position' => 20,
		'menu_icon'     => 'dashicons-images-alt2',
		'supports'      => ['title', 'thumbnail', 'page-attributes'],
	]);
}
add_action('init', 'wildtierhilfe_register_slide');

/**
 * Post type "abschnitt": the sections of the front page (mission, animals,
 * help, contact …). They appear one below the other on the front page
 * (front-page.php), sorted by "Order", each with its slug as anchor. They have
 * no pages of their own on the frontend – the single view redirects to the
 * section on the front page, only the preview from the editor stays reachable.
 */
function wildtierhilfe_register_abschnitt()
{
	register_post_type('abschnitt', [
		'labels' => [
			'name'               => __('Startseiten-Abschnitte', 'wildtierhilfe'),
			'singular_name'      => __('Abschnitt', 'wildtierhilfe'),
			'menu_name'          => __('Startseite', 'wildtierhilfe'),
			'all_items'          => __('Alle Abschnitte', 'wildtierhilfe'),
			'add_new'            => __('Abschnitt hinzufügen', 'wildtierhilfe'),
			'add_new_item'       => __('Neuen Abschnitt hinzufügen', 'wildtierhilfe'),
			'edit_item'          => __('Abschnitt bearbeiten', 'wildtierhilfe'),
			'new_item'           => __('Neuer Abschnitt', 'wildtierhilfe'),
			'view_item'          => __('Abschnitt ansehen', 'wildtierhilfe'),
			'search_items'       => __('Abschnitte durchsuchen', 'wildtierhilfe'),
			'not_found'          => __('Keine Abschnitte gefunden.', 'wildtierhilfe'),
			'not_found_in_trash' => __('Keine Abschnitte im Papierkorb.', 'wildtierhilfe'),
		],
		'public'              => false,
		'publicly_queryable'  => true, // for the preview in the editor
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_nav_menus'   => true, // menu items jump to the section
		'show_in_rest'        => true, // block editor
		'menu_position'       => 4,
		'menu_icon'           => 'dashicons-admin-home',
		'rewrite'             => ['slug' => 'abschnitt', 'with_front' => false],
		'supports'            => ['title', 'editor', 'page-attributes', 'revisions'],
	]);
}
add_action('init', 'wildtierhilfe_register_abschnitt');

/**
 * Post type "tierart": one page per animal species (e.g. "/tiere/igel/").
 * Featured image = large image at the top of the page and image in the preview.
 * On the front page the block "Tierarten-Vorschau" shows all animals as tabs
 * (image, beginning of the text, "Weiterlesen …"), sorted by "Order".
 */
function wildtierhilfe_register_tierart()
{
	register_post_type('tierart', [
		'labels' => [
			'name'                  => __('Tierarten', 'wildtierhilfe'),
			'singular_name'         => __('Tierart', 'wildtierhilfe'),
			'menu_name'             => __('Tierarten', 'wildtierhilfe'),
			'all_items'             => __('Alle Tierarten', 'wildtierhilfe'),
			'add_new'               => __('Tierart hinzufügen', 'wildtierhilfe'),
			'add_new_item'          => __('Neue Tierart hinzufügen', 'wildtierhilfe'),
			'edit_item'             => __('Tierart bearbeiten', 'wildtierhilfe'),
			'new_item'              => __('Neue Tierart', 'wildtierhilfe'),
			'view_item'             => __('Tierart ansehen', 'wildtierhilfe'),
			'search_items'          => __('Tierarten durchsuchen', 'wildtierhilfe'),
			'not_found'             => __('Keine Tierarten gefunden.', 'wildtierhilfe'),
			'not_found_in_trash'    => __('Keine Tierarten im Papierkorb.', 'wildtierhilfe'),
			'featured_image'        => __('Bild', 'wildtierhilfe'),
			'set_featured_image'    => __('Bild festlegen', 'wildtierhilfe'),
			'remove_featured_image' => __('Bild entfernen', 'wildtierhilfe'),
			'use_featured_image'    => __('Als Bild verwenden', 'wildtierhilfe'),
		],
		'public'        => true,
		'has_archive'   => false,
		'show_in_rest'  => true,
		'menu_position' => 5,
		'menu_icon'     => 'dashicons-pets',
		'rewrite'       => ['slug' => 'tiere', 'with_front' => false],
		'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'page-attributes', 'revisions'],
	]);
}
add_action('init', 'wildtierhilfe_register_tierart');

/**
 * Admin list "Startseiten-Abschnitte": sorted by "Order" (lower number = higher
 * up), unless a column is clicked to sort by it.
 */
function wildtierhilfe_abschnitte_admin_sortierung($query)
{
	if (is_admin() && $query->is_main_query() && $GLOBALS['pagenow'] === 'edit.php' && $query->get('post_type') === 'abschnitt' && empty($_GET['orderby'])) {
		$query->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']);
	}
}
add_action('pre_get_posts', 'wildtierhilfe_abschnitte_admin_sortierung');

/**
 * Admin list "Startseiten-Abschnitte": "Reihenfolge" (order) column.
 */
function wildtierhilfe_abschnitte_admin_spalten($columns)
{
	$columns['menu_order'] = __('Reihenfolge', 'wildtierhilfe');
	return $columns;
}
add_filter('manage_abschnitt_posts_columns', 'wildtierhilfe_abschnitte_admin_spalten');

function wildtierhilfe_abschnitte_admin_spalte_inhalt($column, $post_id)
{
	if ($column === 'menu_order') {
		echo (int) get_post_field('menu_order', $post_id);
	}
}
add_action('manage_abschnitt_posts_custom_column', 'wildtierhilfe_abschnitte_admin_spalte_inhalt', 10, 2);
