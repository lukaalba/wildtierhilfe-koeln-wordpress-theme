<?php
/**
 * Menüs: Ratgeber ausblenden, Tabs als Unterpunkte, Anker-Links.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Hauptmenü und Footer-Menü: Ohne Beiträge verschwinden Menüpunkte, die zur
 * Ratgeber-Seite oder zum Ratgeber-Abschnitt führen (samt ihren Unterpunkten).
 */
function wildtierhilfe_menu_ohne_ratgeber($items)
{
	if (wildtierhilfe_hat_beitraege()) {
		return $items;
	}

	$ratgeber_seite = (int) get_option('page_for_posts');
	$entfernt       = [];

	foreach ($items as $key => $item) {
		$ist_ratgeber = $item->type === 'post_type' && (
			($item->object === 'page' && (int) $item->object_id === $ratgeber_seite && $ratgeber_seite)
			|| ($item->object === 'abschnitt' && wildtierhilfe_ist_ratgeber_abschnitt((int) $item->object_id))
		);

		if ($ist_ratgeber || in_array((int) $item->menu_item_parent, $entfernt, true)) {
			$entfernt[] = (int) $item->db_id;
			unset($items[$key]);
		}
	}

	return array_values($items);
}
add_filter('wp_nav_menu_objects', 'wildtierhilfe_menu_ohne_ratgeber', 5); // vor dem Ergänzen der Tab-Unterpunkte

/**
 * Hauptmenü: Verweist ein Menüpunkt auf einen Abschnitt mit Tabs (z. B. "Tiere"
 * mit den Tierarten, "Helfen" mit Ehrenamt und Spende), bekommt er jeden Tab als
 * Unterpunkt. Neue Tabs erscheinen so automatisch im Menü. Hat der Menüpunkt
 * schon eigene Unterpunkte, bleibt er unverändert.
 */
function wildtierhilfe_menu_tab_unterpunkte($items, $args)
{
	if (($args->theme_location ?? '') !== 'primary') {
		return $items;
	}

	$parents = array_map(function ($item) {
		return (int) $item->menu_item_parent;
	}, $items);

	$result = [];
	foreach ($items as $item) {
		$result[] = $item;

		if ($item->object !== 'abschnitt' || in_array((int) $item->db_id, $parents, true)) {
			continue;
		}

		$tabs = wildtierhilfe_post_tabs($item->object_id);
		if (!$tabs) {
			continue;
		}

		$item->classes[] = 'menu-item-has-children';

		foreach ($tabs as $index => $tab) {
			// Ausgedachte, eindeutige ID: Diese Unterpunkte stehen nicht in der Datenbank
			$id = 'tab-' . $item->db_id . '-' . ($index + 1);

			$result[] = (object) [
				'ID'               => $id,
				'db_id'            => $id,
				'menu_item_parent' => $item->db_id,
				'object_id'        => 0,
				'object'           => 'custom',
				'type'             => 'custom',
				'title'            => $tab['label'],
				'url'              => $tab['url'] ?? home_url('/') . '#' . $tab['anchor'],
				'target'           => '',
				'attr_title'       => '',
				'description'      => '',
				'xfn'              => '',
				'classes'          => ['menu-item', 'menu-item-tab'],
				'current'          => false,
			];
		}
	}

	return $result;
}
add_filter('wp_nav_menu_objects', 'wildtierhilfe_menu_tab_unterpunkte', 10, 2);

/**
 * Anker-Links im Menü (z. B. "#mission") funktionieren auch auf Unterseiten:
 * Sie werden zu "<Startseiten-URL>/#mission". Ein reines "#" (Platzhalter für
 * Menüpunkte mit Untermenü) bleibt unverändert.
 */
function wildtierhilfe_menu_anker_links($atts)
{
	$href = isset($atts['href']) ? $atts['href'] : '';

	if ($href !== '' && $href !== '#' && strpos($href, '#') === 0) {
		$atts['href'] = home_url('/') . $href;
	}

	return $atts;
}
add_filter('nav_menu_link_attributes', 'wildtierhilfe_menu_anker_links');

/**
 * Menüpunkte, die auf einen Abschnitt zeigen, springen zu ihm auf der
 * Startseite statt die Einzelansicht zu öffnen.
 */
function wildtierhilfe_menu_abschnitt_links($atts, $item)
{
	if ($item->type === 'post_type' && $item->object === 'abschnitt') {
		$atts['href'] = wildtierhilfe_post_anchor_url($item->object_id);
	}

	return $atts;
}
add_filter('nav_menu_link_attributes', 'wildtierhilfe_menu_abschnitt_links', 10, 2);
