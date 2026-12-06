<?php
/**
 * Menus: hide the guide, tabs as sub-items, anchor links.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Main and footer menu: menu items leading to a hidden section disappear
 * (including their sub-items): without posts the guide page and the guide
 * section, without news entries the news section.
 */
function wildtierhilfe_menu_ohne_ratgeber($items)
{
	$ratgeber_seite = wildtierhilfe_hat_beitraege() ? 0 : (int) get_option('page_for_posts');
	$entfernt       = [];

	foreach ($items as $key => $item) {
		$ausblenden = $item->type === 'post_type' && (
			($item->object === 'page' && $ratgeber_seite && (int) $item->object_id === $ratgeber_seite)
			|| ($item->object === 'abschnitt' && wildtierhilfe_abschnitt_ausgeblendet((int) $item->object_id))
		);

		if ($ausblenden || in_array((int) $item->menu_item_parent, $entfernt, true)) {
			$entfernt[] = (int) $item->db_id;
			unset($items[$key]);
		}
	}

	return array_values($items);
}
add_filter('wp_nav_menu_objects', 'wildtierhilfe_menu_ohne_ratgeber', 5); // before the tab sub-items are added

/**
 * Main menu: if a menu item points to a section with tabs (e.g. "Tiere" with
 * the animals, "Helfen" with volunteering and donations), it gets each tab as a
 * sub-item. New tabs thus appear in the menu automatically. If the menu item
 * already has sub-items of its own, it stays unchanged.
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
			// Made-up, unique ID: these sub-items aren't stored in the database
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
 * Anchor links in the menu (e.g. "#mission") also work on subpages: they become
 * "<front page URL>/#mission". A plain "#" (placeholder for menu items with a
 * submenu) stays unchanged.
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
 * Menu items pointing to a section jump to it on the front page instead of
 * opening the single view.
 */
function wildtierhilfe_menu_abschnitt_links($atts, $item)
{
	if ($item->type === 'post_type' && $item->object === 'abschnitt') {
		$atts['href'] = wildtierhilfe_post_anchor_url($item->object_id);
	}

	return $atts;
}
add_filter('nav_menu_link_attributes', 'wildtierhilfe_menu_abschnitt_links', 10, 2);
