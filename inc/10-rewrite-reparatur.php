<?php
/**
 * Self-repair of the rewrite rules for animals, news and posts.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Self-repair of URLs: WordPress stores its rewrite rules in the database. If,
 * for example, a plugin rebuilds them before the animal post type is
 * registered, the rules for "/tiere/…" (or "/aktuelles/…", "/ratgeber/…") are missing and these
 * pages end up as 404. If they are missing, they are regenerated here – at most
 * every 5 minutes, in case something keeps overwriting them.
 */
function wildtierhilfe_rewrite_reparatur()
{
	global $wp_rewrite;

	if (!$wp_rewrite->using_permalinks()) {
		return;
	}

	$rules = get_option('rewrite_rules');
	$keys  = is_array($rules) ? array_keys($rules) : [];

	$praefixe = [$wp_rewrite->root . 'tiere/', $wp_rewrite->root . 'aktuelles/']; // animals, news
	$front    = ltrim($wp_rewrite->front, '/'); // e.g. "ratgeber/" (posts)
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
