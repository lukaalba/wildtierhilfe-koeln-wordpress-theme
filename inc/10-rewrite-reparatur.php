<?php
/**
 * Selbstheilung der URL-Regeln für Tierarten und Beiträge.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Selbstheilung der Adressen: WordPress speichert seine URL-Regeln in der
 * Datenbank. Baut z. B. ein Plugin sie neu, bevor die Tierarten registriert
 * sind, fehlen die Regeln für "/tiere/…" (bzw. "/ratgeber/…") und diese Seiten
 * landen auf 404. Fehlen sie, werden sie hier neu erzeugt – höchstens alle
 * 5 Minuten, falls etwas sie immer wieder überschreibt.
 */
function wildtierhilfe_rewrite_reparatur()
{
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
}
add_action('wp_loaded', 'wildtierhilfe_rewrite_reparatur');
