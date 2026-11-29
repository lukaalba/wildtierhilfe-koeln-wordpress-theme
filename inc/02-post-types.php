<?php
/**
 * Beitragstypen "Slide", "Abschnitt" und "Tierart" sowie die Backend-Liste der Abschnitte.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Beitragstyp "Slide": die Bilder der Bilderrotation auf der Startseite.
 * Jeder Eintrag ist ein Bild (Beitragsbild); die Reihenfolge kommt aus dem Feld
 * "Reihenfolge". Nur im Backend sichtbar, keine eigenen Seiten im Frontend.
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
 * Beitragstyp "Abschnitt": die Abschnitte der Startseite (Mission, Tiere,
 * Helfen, Kontakt …). Sie erscheinen untereinander auf der Startseite
 * (front-page.php), sortiert nach "Reihenfolge", jeweils mit ihrem Slug als
 * Anker. Eigene Seiten im Frontend gibt es nicht – die Einzelansicht leitet
 * zum Abschnitt auf der Startseite weiter, nur die Vorschau aus dem Editor
 * bleibt erreichbar.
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
		'publicly_queryable'  => true, // für die Vorschau im Editor
		'exclude_from_search' => true,
		'show_ui'             => true,
		'show_in_nav_menus'   => true, // Menüpunkte springen zum Abschnitt
		'show_in_rest'        => true, // Block-Editor
		'menu_position'       => 4,
		'menu_icon'           => 'dashicons-admin-home',
		'rewrite'             => ['slug' => 'abschnitt', 'with_front' => false],
		'supports'            => ['title', 'editor', 'page-attributes', 'revisions'],
	]);
}
add_action('init', 'wildtierhilfe_register_abschnitt');

/**
 * Beitragstyp "Tierart": eine eigene Seite je Tierart (z. B. "/tiere/igel/").
 * Beitragsbild = großes Bild oben auf der Seite und Bild in der Vorschau.
 * Auf der Startseite zeigt der Block "Tierarten-Vorschau" alle Tierarten als
 * Tabs (Bild, Anfang des Textes, "Weiterlesen …"), sortiert nach "Reihenfolge".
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
 * Backend-Liste "Startseiten-Abschnitte": sortiert nach "Reihenfolge"
 * (kleinere Zahl = weiter oben), solange man nicht selbst auf eine Spalte zum
 * Sortieren klickt.
 */
function wildtierhilfe_abschnitte_admin_sortierung($query)
{
	if (is_admin() && $query->is_main_query() && $GLOBALS['pagenow'] === 'edit.php' && $query->get('post_type') === 'abschnitt' && empty($_GET['orderby'])) {
		$query->set('orderby', ['menu_order' => 'ASC', 'date' => 'ASC']);
	}
}
add_action('pre_get_posts', 'wildtierhilfe_abschnitte_admin_sortierung');

/**
 * Backend-Liste "Startseiten-Abschnitte": Spalte "Reihenfolge".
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
