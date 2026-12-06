<?php
/**
 * News ("Aktuelles"): post type, type and event period (ACF), block "Aktuelles-Übersicht".
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Types of news entries: meta value => label shown on the badge.
 */
const WILDTIERHILFE_AKTUELLES_ARTEN = [
	'ankuendigung'  => 'Veröffentlichung', // key kept from the former label "Ankündigung", so saved entries keep their type
	'veranstaltung' => 'Veranstaltung',
];

/**
 * Post type "aktuelles": announcements and events, one page each
 * (e.g. "/aktuelles/infoabend/"). Featured image = large image at the top of
 * the page. On the front page the block "Aktuelles-Übersicht" shows the latest
 * entries as cards (badge, date, title, beginning of the text, "Weiterlesen …").
 */
function wildtierhilfe_register_aktuelles()
{
	register_post_type('aktuelles', [
		'labels' => [
			'name'                  => __('Aktuelles', 'wildtierhilfe'),
			'singular_name'         => __('Meldung', 'wildtierhilfe'),
			'menu_name'             => __('Aktuelles', 'wildtierhilfe'),
			'all_items'             => __('Alle Meldungen', 'wildtierhilfe'),
			'add_new'               => __('Meldung hinzufügen', 'wildtierhilfe'),
			'add_new_item'          => __('Neue Meldung hinzufügen', 'wildtierhilfe'),
			'edit_item'             => __('Meldung bearbeiten', 'wildtierhilfe'),
			'new_item'              => __('Neue Meldung', 'wildtierhilfe'),
			'view_item'             => __('Meldung ansehen', 'wildtierhilfe'),
			'search_items'          => __('Meldungen durchsuchen', 'wildtierhilfe'),
			'not_found'             => __('Keine Meldungen gefunden.', 'wildtierhilfe'),
			'not_found_in_trash'    => __('Keine Meldungen im Papierkorb.', 'wildtierhilfe'),
			'featured_image'        => __('Bild', 'wildtierhilfe'),
			'set_featured_image'    => __('Bild festlegen', 'wildtierhilfe'),
			'remove_featured_image' => __('Bild entfernen', 'wildtierhilfe'),
			'use_featured_image'    => __('Als Bild verwenden', 'wildtierhilfe'),
		],
		'public'        => true,
		'has_archive'   => false,
		'show_in_rest'  => true, // block editor
		'menu_position' => 6,
		'menu_icon'     => 'dashicons-megaphone',
		'rewrite'       => ['slug' => 'aktuelles', 'with_front' => false],
		'supports'      => ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
	]);
}
add_action('init', 'wildtierhilfe_register_aktuelles');

/**
 * The latest published news entries, newest first.
 */
function wildtierhilfe_aktuelles($anzahl = -1)
{
	return get_posts([
		'post_type'      => 'aktuelles',
		'posts_per_page' => $anzahl,
	]);
}

/**
 * Are there published news entries? Without any, the front page section with
 * the block "Aktuelles-Übersicht" and menu items to it are hidden.
 */
function wildtierhilfe_hat_aktuelles()
{
	static $hat = null;

	if ($hat === null) {
		$hat = (bool) get_posts([
			'post_type'      => 'aktuelles',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]);
	}

	return $hat;
}

/**
 * Type of a news entry (field "Art"): "ankuendigung" or "veranstaltung".
 * Unknown or empty values count as announcement.
 */
function wildtierhilfe_aktuelles_art($post)
{
	$art = (string) get_post_meta(get_post($post)->ID, 'art', true);
	return array_key_exists($art, WILDTIERHILFE_AKTUELLES_ARTEN) ? $art : 'ankuendigung';
}

/**
 * Date shown for a news entry: for events the period from the fields "Datum
 * (von)", "Uhrzeit (von)", "Datum (bis)" and "Uhrzeit (bis)", e.g.
 * "4. September 2026, 18:00–20:00 Uhr"; otherwise (or without start date) the
 * publish date, e.g. "12. September 2026".
 */
function wildtierhilfe_aktuelles_datum($post)
{
	$post = get_post($post);

	if (wildtierhilfe_aktuelles_art($post) === 'veranstaltung') {
		$zeitraum = wildtierhilfe_aktuelles_zeitraum(
			(string) get_post_meta($post->ID, 'veranstaltungsdatum', true),
			(string) get_post_meta($post->ID, 'uhrzeit_von', true),
			(string) get_post_meta($post->ID, 'datum_bis', true),
			(string) get_post_meta($post->ID, 'uhrzeit_bis', true)
		);

		if ($zeitraum !== null) {
			return $zeitraum;
		}
	}

	return get_the_date('j. F Y', $post);
}

/**
 * ACF date picker value ("Ymd", e.g. "20260904") as date at midnight in the
 * site's time zone; null if empty or invalid.
 */
function wildtierhilfe_aktuelles_parse_datum($wert)
{
	$datum = DateTimeImmutable::createFromFormat('!Ymd', $wert, wp_timezone());
	return $datum && $datum->format('Ymd') === $wert ? $datum : null;
}

/**
 * ACF time picker value ("H:i:s", e.g. "18:00:00") as "18:00"; null if empty
 * or invalid.
 */
function wildtierhilfe_aktuelles_parse_uhrzeit($wert)
{
	return preg_match('/^([01]\d|2[0-3]):([0-5]\d)/', $wert, $m) ? $m[1] . ':' . $m[2] : null;
}

/**
 * Period of an event as text. Dates as ACF stores them ("Ymd"), times as
 * "H:i:s"; everything but the start date is optional. Examples:
 *   4. September 2026
 *   4. September 2026, 18:00 Uhr
 *   4. September 2026, 18:00–20:00 Uhr
 *   4.–6. September 2026
 *   28. August – 2. September 2026
 *   4. September 2026, 18:00 Uhr – 6. September 2026, 12:00 Uhr
 * An end date that isn't after the start date counts as the same day.
 * Returns null without a valid start date.
 */
function wildtierhilfe_aktuelles_zeitraum($von_datum, $von_zeit = '', $bis_datum = '', $bis_zeit = '')
{
	$von = wildtierhilfe_aktuelles_parse_datum($von_datum);
	if (!$von) {
		return null;
	}

	$bis      = wildtierhilfe_aktuelles_parse_datum($bis_datum);
	$von_zeit = wildtierhilfe_aktuelles_parse_uhrzeit($von_zeit);
	$bis_zeit = wildtierhilfe_aktuelles_parse_uhrzeit($bis_zeit);
	$tag      = function ($datum, $format = 'j. F Y') {
		return wp_date($format, $datum->getTimestamp());
	};

	// One day
	if (!$bis || $bis <= $von) {
		if ($von_zeit && $bis_zeit) {
			return sprintf('%s, %s–%s Uhr', $tag($von), $von_zeit, $bis_zeit);
		}
		if ($von_zeit) {
			return sprintf('%s, %s Uhr', $tag($von), $von_zeit);
		}
		if ($bis_zeit) {
			return sprintf('%s, bis %s Uhr', $tag($von), $bis_zeit);
		}
		return $tag($von);
	}

	// Several days with times: both points in time in full
	if ($von_zeit || $bis_zeit) {
		return sprintf(
			'%s – %s',
			$tag($von) . ($von_zeit ? ', ' . $von_zeit . ' Uhr' : ''),
			$tag($bis) . ($bis_zeit ? ', ' . $bis_zeit . ' Uhr' : '')
		);
	}

	// Several days without times: shared month and year only once
	if ($von->format('Ym') === $bis->format('Ym')) {
		return $tag($von, 'j.') . '–' . $tag($bis);
	}
	if ($von->format('Y') === $bis->format('Y')) {
		return $tag($von, 'j. F') . ' – ' . $tag($bis);
	}
	return $tag($von) . ' – ' . $tag($bis);
}

/**
 * Error message if the end of an event lies before its start, otherwise null.
 * Arguments as in wildtierhilfe_aktuelles_zeitraum().
 */
function wildtierhilfe_aktuelles_zeitraum_fehler($von_datum, $von_zeit, $bis_datum, $bis_zeit)
{
	$von = wildtierhilfe_aktuelles_parse_datum($von_datum);
	$bis = wildtierhilfe_aktuelles_parse_datum($bis_datum);

	if (!$von) {
		return null;
	}
	if ($bis && $bis < $von) {
		return __('Das Bis-Datum liegt vor dem Von-Datum.', 'wildtierhilfe');
	}

	$von_zeit = wildtierhilfe_aktuelles_parse_uhrzeit($von_zeit);
	$bis_zeit = wildtierhilfe_aktuelles_parse_uhrzeit($bis_zeit);

	// "H:i" strings compare correctly as text
	if ((!$bis || $bis == $von) && $von_zeit && $bis_zeit && $bis_zeit < $von_zeit) {
		return __('Die Bis-Uhrzeit liegt vor der Von-Uhrzeit.', 'wildtierhilfe');
	}

	return null;
}

/**
 * ACF: saving an event whose end lies before its start shows a notice at the
 * field "Datum (bis)".
 */
function wildtierhilfe_validate_zeitraum($valid)
{
	if ($valid !== true) {
		return $valid;
	}

	$felder = $_POST['acf'] ?? [];
	if (($felder['field_wildtierhilfe_aktuelles_art'] ?? '') !== 'veranstaltung') {
		return $valid;
	}

	$fehler = wildtierhilfe_aktuelles_zeitraum_fehler(
		(string) ($felder['field_wildtierhilfe_veranstaltungsdatum'] ?? ''),
		(string) ($felder['field_wildtierhilfe_uhrzeit_von'] ?? ''),
		(string) ($felder['field_wildtierhilfe_datum_bis'] ?? ''),
		(string) ($felder['field_wildtierhilfe_uhrzeit_bis'] ?? '')
	);

	return $fehler ?? $valid;
}
add_filter('acf/validate_value/key=field_wildtierhilfe_datum_bis', 'wildtierhilfe_validate_zeitraum');

/**
 * Badge with icon and type, e.g. "📅 Veranstaltung".
 */
function wildtierhilfe_aktuelles_badge($post)
{
	$art = wildtierhilfe_aktuelles_art($post);

	// Lucide icons "megaphone" and "calendar-days"
	$icons = [
		'ankuendigung'  => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
		'veranstaltung' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/><path d="M16 18h.01"/>',
	];

	return sprintf(
		'<span class="aktuelles-badge aktuelles-badge--%1$s"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>%3$s</span>',
		esc_attr($art),
		$icons[$art],
		esc_html__(WILDTIERHILFE_AKTUELLES_ARTEN[$art], 'wildtierhilfe')
	);
}

/**
 * Block "Aktuelles-Übersicht" (editor: insert block → "Aktuelles"): the latest
 * news entries as cards. The number is set in the block's sidebar (editor.js).
 */
function wildtierhilfe_register_aktuelles_block()
{
	register_block_type('wildtierhilfe/aktuelles', [
		'api_version'     => 3,
		'title'           => __('Aktuelles-Übersicht', 'wildtierhilfe'),
		'category'        => 'widgets',
		'style_handles'   => ['wildtierhilfe-blocks'],
		'supports'        => ['html' => false],
		'attributes'      => [
			'anzahl' => ['type' => 'integer', 'default' => 3],
		],
		'render_callback' => 'wildtierhilfe_render_aktuelles',
	]);
}
add_action('init', 'wildtierhilfe_register_aktuelles_block', 11); // after registering blocks.css

function wildtierhilfe_render_aktuelles($attributes)
{
	$meldungen = wildtierhilfe_aktuelles(max(1, (int) ($attributes['anzahl'] ?? 3)));

	if (!$meldungen) {
		return '';
	}

	// With fewer than 3 entries the cards share the full width (blocks.css)
	$html = sprintf('<div class="aktuelles-uebersicht aktuelles-uebersicht--%d">', min(count($meldungen), 3));
	foreach ($meldungen as $meldung) {
		$titel = get_the_title($meldung);

		// Slightly longer than needed – the text is clamped to 5 lines via CSS (blocks.css)
		$html .= sprintf(
			'<article class="aktuelles-karte">'
				. '<div class="aktuelles-karte__meta">%1$s<time class="aktuelles-karte__datum">%2$s</time></div>'
				. '<h3 class="aktuelles-karte__titel">%3$s</h3>'
				. '<p class="aktuelles-karte__text">%4$s</p>'
				. '<p class="aktuelles-karte__mehr"><a href="%5$s" aria-label="%6$s">%7$s</a></p>'
				. '</article>',
			wildtierhilfe_aktuelles_badge($meldung),
			esc_html(wildtierhilfe_aktuelles_datum($meldung)),
			esc_html($titel),
			esc_html(wildtierhilfe_kurztext($meldung, 90)),
			esc_url(get_permalink($meldung)),
			esc_attr(sprintf(__('Weiter lesen: %s', 'wildtierhilfe'), $titel)),
			esc_html__('Weiterlesen …', 'wildtierhilfe')
		);
	}
	$html .= '</div>';

	return $html;
}

/**
 * Is this front page section the news section (does it contain the block
 * "Aktuelles-Übersicht")?
 */
function wildtierhilfe_ist_aktuelles_abschnitt($post)
{
	return get_post_type($post) === 'abschnitt' && has_block('wildtierhilfe/aktuelles', $post);
}

/**
 * ACF: type of the entry and, for events, start and (optional) end with times.
 */
function wildtierhilfe_aktuelles_acf_felder()
{
	// Conditions: date and time fields only for events, the optional ones only once a start date is set
	$ist_veranstaltung = ['field' => 'field_wildtierhilfe_aktuelles_art', 'operator' => '==', 'value' => 'veranstaltung'];
	$hat_datum         = ['field' => 'field_wildtierhilfe_veranstaltungsdatum', 'operator' => '!=empty'];

	acf_add_local_field_group([
		'key'      => 'group_wildtierhilfe_aktuelles',
		'title'    => __('Meldung', 'wildtierhilfe'),
		'fields'   => [
			[
				'key'           => 'field_wildtierhilfe_aktuelles_art',
				'label'         => __('Art', 'wildtierhilfe'),
				'name'          => 'art',
				'type'          => 'radio',
				'choices'       => array_map(function ($label) {
					return __($label, 'wildtierhilfe');
				}, WILDTIERHILFE_AKTUELLES_ARTEN),
				'default_value' => 'ankuendigung',
				'layout'        => 'vertical',
			],
			[
				'key'               => 'field_wildtierhilfe_veranstaltungsdatum',
				'label'             => __('Datum (von)', 'wildtierhilfe'),
				'name'              => 'veranstaltungsdatum',
				'type'              => 'date_picker',
				'instructions'      => __('Wird auf der Karte angezeigt. Leer: Veröffentlichungsdatum.', 'wildtierhilfe'),
				'display_format'    => 'd.m.Y',
				'return_format'     => 'Ymd',
				'first_day'         => 1,
				'conditional_logic' => [[$ist_veranstaltung]],
			],
			[
				'key'               => 'field_wildtierhilfe_uhrzeit_von',
				'label'             => __('Uhrzeit (von)', 'wildtierhilfe'),
				'name'              => 'uhrzeit_von',
				'type'              => 'time_picker',
				'instructions'      => __('Optional.', 'wildtierhilfe'),
				'display_format'    => 'H:i',
				'return_format'     => 'H:i',
				'conditional_logic' => [[$ist_veranstaltung, $hat_datum]],
			],
			[
				'key'               => 'field_wildtierhilfe_datum_bis',
				'label'             => __('Datum (bis)', 'wildtierhilfe'),
				'name'              => 'datum_bis',
				'type'              => 'date_picker',
				'instructions'      => __('Optional, für mehrtägige Veranstaltungen.', 'wildtierhilfe'),
				'display_format'    => 'd.m.Y',
				'return_format'     => 'Ymd',
				'first_day'         => 1,
				'conditional_logic' => [[$ist_veranstaltung, $hat_datum]],
			],
			[
				'key'               => 'field_wildtierhilfe_uhrzeit_bis',
				'label'             => __('Uhrzeit (bis)', 'wildtierhilfe'),
				'name'              => 'uhrzeit_bis',
				'type'              => 'time_picker',
				'instructions'      => __('Optional.', 'wildtierhilfe'),
				'display_format'    => 'H:i',
				'return_format'     => 'H:i',
				'conditional_logic' => [[$ist_veranstaltung, $hat_datum]],
			],
		],
		'location' => [
			[
				['param' => 'post_type', 'operator' => '==', 'value' => 'aktuelles'],
			],
		],
		'position' => 'side',
	]);
}
add_action('acf/init', 'wildtierhilfe_aktuelles_acf_felder');
