<?php
/**
 * Einmalige Umstellungen (Version 1–4) und Selbstheilung der URL-Regeln.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Einmalige Umstellung (läuft beim ersten Aufruf nach dem Theme-Update, auch
 * auf dem Live-System):
 * 1. Die bisherigen Beiträge (= Startseiten-Abschnitte) werden zu "Abschnitt".
 *    Beiträge sind damit frei für Aktuelles/Wissenswertes.
 * 2. Menüpunkte, die auf diese Beiträge zeigen, zeigen jetzt auf die Abschnitte.
 * 3. Gibt es noch keine statische Startseite, wird die Seite "Startseite"
 *    angelegt und unter Einstellungen → Lesen als Startseite eingetragen.
 */
add_action('init', function () {
	if (get_option('wildtierhilfe_abschnitte_version') >= 1) {
		return;
	}
	// Erst festhalten, damit parallele Aufrufe die Umstellung nicht doppelt ausführen
	update_option('wildtierhilfe_abschnitte_version', 1);

	global $wpdb;

	$ids = $wpdb->get_col("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'post'");
	if ($ids) {
		$in = implode(',', array_map('intval', $ids));

		$wpdb->query("UPDATE {$wpdb->posts} SET post_type = 'abschnitt' WHERE ID IN ($in)");

		$wpdb->query(
			"UPDATE {$wpdb->postmeta} AS object
			 JOIN {$wpdb->postmeta} AS object_id
			   ON object_id.post_id = object.post_id AND object_id.meta_key = '_menu_item_object_id'
			 SET object.meta_value = 'abschnitt'
			 WHERE object.meta_key = '_menu_item_object'
			   AND object.meta_value = 'post'
			   AND object_id.meta_value IN ($in)"
		);

		foreach ($ids as $id) {
			clean_post_cache((int) $id);
		}
	}

	if (get_option('show_on_front') !== 'page' || !get_post(get_option('page_on_front'))) {
		// Die Startseite nicht in Menüs mit "Neue Seiten automatisch hinzufügen" aufnehmen
		remove_action('transition_post_status', '_wp_auto_add_pages_to_menu', 10);

		$front_id = wp_insert_post([
			'post_type'   => 'page',
			'post_status' => 'publish',
			'post_title'  => __('Startseite', 'wildtierhilfe'),
			'post_name'   => 'startseite',
		]);

		if ($front_id && !is_wp_error($front_id)) {
			update_option('show_on_front', 'page');
			update_option('page_on_front', $front_id);
		}
	}

	flush_rewrite_rules(false);
}, 20);

/**
 * Einmalige Umstellung (Version 2): Die Tierart-Blöcke ("Medien und Text" mit
 * Stil "Tierart") in den Startseiten-Abschnitten werden zu eigenen Tierarten
 * (Bild → Beitragsbild, Überschrift → Titel, Text → Inhalt, Slug = bisheriger
 * Anker, z. B. "igel"). An ihrer Stelle steht danach der Block
 * "Tierarten-Vorschau".
 */
add_action('init', function () {
	if ((int) get_option('wildtierhilfe_abschnitte_version') !== 1) {
		return;
	}
	update_option('wildtierhilfe_abschnitte_version', 2);

	$order = 0;

	foreach (get_posts(['post_type' => 'abschnitt', 'post_status' => 'any', 'posts_per_page' => -1]) as $abschnitt) {
		$blocks = parse_blocks($abschnitt->post_content);
		$new    = [];
		$placed = false;

		foreach ($blocks as $block) {
			if (!wildtierhilfe_is_tab($block) || $block['blockName'] !== 'core/media-text') {
				$new[] = $block;
				continue;
			}

			$tab     = wildtierhilfe_tab($block);
			$title   = '';
			$content = [];
			foreach ($block['innerBlocks'] as $inner) {
				if ($title === '' && $inner['blockName'] === 'core/heading') {
					$title = trim(wp_strip_all_tags($inner['innerHTML']));
				} else {
					$content[] = $inner;
				}
			}

			$id = wp_insert_post([
				'post_type'    => 'tierart',
				'post_status'  => $abschnitt->post_status === 'publish' ? 'publish' : 'draft',
				'post_title'   => wp_slash($title !== '' ? $title : $tab['label']),
				'post_name'    => $tab['anchor'],
				'post_content' => wp_slash(serialize_blocks($content)),
				'menu_order'   => ++$order,
			]);

			if ($id && !is_wp_error($id)) {
				if (!empty($block['attrs']['mediaId'])) {
					set_post_thumbnail($id, (int) $block['attrs']['mediaId']);
				}
				if (!empty($block['attrs']['tabLabel'])) {
					update_post_meta($id, 'tab_beschriftung', $block['attrs']['tabLabel']);
					update_post_meta($id, '_tab_beschriftung', 'field_wildtierhilfe_tab_beschriftung');
				}
			}

			if (!$placed) {
				$new[]  = ['blockName' => 'wildtierhilfe/tierarten', 'attrs' => [], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []];
				$placed = true;
			}
		}

		if ($placed) {
			// Leerzeilen zwischen den Blöcken neu setzen (sonst bleiben die der entfernten Blöcke stehen)
			$new = array_filter($new, function ($block) {
				return $block['blockName'] !== null || trim($block['innerHTML']) !== '';
			});

			wp_update_post([
				'ID'           => $abschnitt->ID,
				'post_content' => wp_slash(implode("\n\n", array_map('serialize_block', $new))),
			]);
		}
	}

	flush_rewrite_rules(false);
}, 21);

/**
 * Einmalige Umstellung (Version 3): Startseiten-Abschnitt
 * "Informationsmaterial" mit dem Block "Beitrags-Übersicht" direkt nach
 * "Helfen" anlegen (die folgenden Abschnitte rücken eine Stelle nach hinten).
 */
add_action('init', function () {
	if ((int) get_option('wildtierhilfe_abschnitte_version') !== 2) {
		return;
	}
	update_option('wildtierhilfe_abschnitte_version', 3);

	if (get_page_by_path('informationsmaterial', OBJECT, 'abschnitt')) {
		return;
	}

	$helfen = get_page_by_path('helfen', OBJECT, 'abschnitt');
	$order  = $helfen ? $helfen->menu_order + 1 : 99;

	foreach (get_posts(['post_type' => 'abschnitt', 'post_status' => 'any', 'posts_per_page' => -1]) as $abschnitt) {
		if ($abschnitt->menu_order >= $order) {
			wp_update_post(['ID' => $abschnitt->ID, 'menu_order' => $abschnitt->menu_order + 1]);
		}
	}

	$einleitung = __('Wissenswertes und praktische Hinweise rund um den Schutz und die Versorgung heimischer Wildtiere.', 'wildtierhilfe');

	wp_insert_post([
		'post_type'    => 'abschnitt',
		'post_status'  => 'publish',
		'post_title'   => wp_slash(__('Informationsmaterial', 'wildtierhilfe')),
		'post_name'    => 'informationsmaterial',
		'menu_order'   => $order,
		'post_content' => wp_slash(
			'<!-- wp:paragraph {"align":"center","className":"is-style-einleitung"} -->' . "\n"
			. '<p class="has-text-align-center is-style-einleitung">' . esc_html($einleitung) . '</p>' . "\n"
			. '<!-- /wp:paragraph -->' . "\n\n"
			. '<!-- wp:wildtierhilfe/beitraege /-->'
		),
	]);
}, 22);

/**
 * Einmalige Umstellung (Version 4): Ratgeber.
 * 1. Seite "Ratgeber" anlegen und unter Einstellungen → Lesen als
 *    Beitragsseite eintragen – sie zeigt alle Beiträge (home.php).
 * 2. Beiträge liegen unter "/ratgeber/<Titelform>/" (Einstellungen → Permalinks).
 * 3. Menüpunkte, die auf den Startseiten-Abschnitt mit der Beitrags-Übersicht
 *    zeigen, zeigen jetzt auf die Seite "Ratgeber".
 */
add_action('init', function () {
	if ((int) get_option('wildtierhilfe_abschnitte_version') !== 3) {
		return;
	}
	update_option('wildtierhilfe_abschnitte_version', 4);

	$ratgeber = get_post((int) get_option('page_for_posts'));

	if (!$ratgeber || $ratgeber->post_type !== 'page') {
		$ratgeber = get_page_by_path('ratgeber');
	}

	if (!$ratgeber) {
		// Nicht in Menüs mit "Neue Seiten automatisch hinzufügen" aufnehmen
		remove_action('transition_post_status', '_wp_auto_add_pages_to_menu', 10);

		$einleitung = __('Wissenswertes und praktische Hinweise rund um den Schutz und die Versorgung heimischer Wildtiere.', 'wildtierhilfe');

		$id = wp_insert_post([
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => wp_slash(__('Ratgeber', 'wildtierhilfe')),
			'post_name'    => 'ratgeber',
			'post_content' => wp_slash(
				'<!-- wp:paragraph {"align":"center","className":"is-style-einleitung"} -->' . "\n"
				. '<p class="has-text-align-center is-style-einleitung">' . esc_html($einleitung) . '</p>' . "\n"
				. '<!-- /wp:paragraph -->'
			),
		]);
		$ratgeber = $id && !is_wp_error($id) ? get_post($id) : null;
	}

	if (!$ratgeber) {
		return;
	}

	update_option('page_for_posts', $ratgeber->ID);

	// Permalinks: "/ratgeber/<Titelform>/" (bei "/index.php/…"-Permalinks mit diesem Präfix).
	// Bei "einfachen" Permalinks ("?p=123") bleibt alles, wie es ist – schöne
	// Adressen brauchen passende Server-Regeln (.htaccess), die hier fehlen könnten.
	global $wp_rewrite;
	$structure = (string) get_option('permalink_structure');
	if ($structure !== '') {
		$prefix = str_starts_with($structure, '/index.php/') ? '/index.php' : '';
		$wp_rewrite->set_permalink_structure($prefix . '/' . $ratgeber->post_name . '/%postname%/');
	}

	// Menüpunkte: Abschnitt mit Beitrags-Übersicht → Seite "Ratgeber"
	$menu_items = get_posts([
		'post_type'      => 'nav_menu_item',
		'posts_per_page' => -1,
		'meta_query'     => [['key' => '_menu_item_object', 'value' => 'abschnitt']],
	]);
	foreach ($menu_items as $item) {
		$abschnitt = get_post((int) get_post_meta($item->ID, '_menu_item_object_id', true));
		if ($abschnitt && has_block('wildtierhilfe/beitraege', $abschnitt)) {
			update_post_meta($item->ID, '_menu_item_object', 'page');
			update_post_meta($item->ID, '_menu_item_object_id', $ratgeber->ID);
		}
	}

	flush_rewrite_rules(false);
}, 23);

/**
 * Selbstheilung der Adressen: WordPress speichert seine URL-Regeln in der
 * Datenbank. Baut z. B. ein Plugin sie neu, bevor die Tierarten registriert
 * sind, fehlen die Regeln für "/tiere/…" (bzw. "/ratgeber/…") und diese Seiten
 * landen auf 404. Fehlen sie, werden sie hier neu erzeugt – höchstens alle
 * 5 Minuten, falls etwas sie immer wieder überschreibt.
 */
add_action('wp_loaded', function () {
	global $wp_rewrite;

	if (!$wp_rewrite->using_permalinks()) {
		return;
	}

	$rules = get_option('rewrite_rules');
	$keys  = is_array($rules) ? array_keys($rules) : [];

	$praefixe = [$wp_rewrite->root . 'tiere/']; // Tierarten
	$front    = ltrim($wp_rewrite->front, '/'); // z. B. "ratgeber/" (Beiträge)
	if ($front !== '' && $front !== $wp_rewrite->root) {
		$praefixe[] = $front;
	}

	foreach ($praefixe as $praefix) {
		$vorhanden = false;
		foreach ($keys as $key) {
			if (str_starts_with($key, $praefix)) {
				$vorhanden = true;
				break;
			}
		}

		if (!$vorhanden) {
			if (!get_transient('wildtierhilfe_rewrite_repariert')) {
				set_transient('wildtierhilfe_rewrite_repariert', 1, 5 * MINUTE_IN_SECONDS);
				flush_rewrite_rules(false);
			}
			return;
		}
	}
});
