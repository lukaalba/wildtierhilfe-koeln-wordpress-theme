<?php
/**
 * Beiträge (Ratgeber): Block "Beitrags-Übersicht", Kurztext, Ratgeber-Übersicht.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Block "Beitrags-Übersicht" (Editor: Block einfügen → "Beitrags-Übersicht"):
 * Beiträge als Karten (Titel + Kurztext), die ganze Karte verlinkt auf den
 * Beitrag. In der Seitenleiste des Blocks werden die Beiträge ausgewählt und
 * sortiert (editor.js); ohne Auswahl erscheinen die neuesten.
 */
function wildtierhilfe_register_beitraege_block()
{
	register_block_type('wildtierhilfe/beitraege', [
		'api_version'     => 3,
		'title'           => __('Beitrags-Übersicht', 'wildtierhilfe'),
		'category'        => 'widgets',
		'style_handles'   => ['wildtierhilfe-blocks'],
		'supports'        => ['html' => false],
		'attributes'      => [
			'beitraege' => ['type' => 'array', 'items' => ['type' => 'integer'], 'default' => []],
			'anzahl'    => ['type' => 'integer', 'default' => 4],
		],
		'render_callback' => 'wildtierhilfe_render_beitraege',
	]);
}
add_action('init', 'wildtierhilfe_register_beitraege_block', 11);

function wildtierhilfe_render_beitraege($attributes)
{
	$ids = array_filter(array_map('intval', $attributes['beitraege'] ?? []));

	$beitraege = get_posts($ids ? [
		'post_type'      => 'post',
		'post__in'       => $ids,
		'orderby'        => 'post__in', // Reihenfolge wie im Editor ausgewählt
		'posts_per_page' => -1,
	] : [
		'post_type'      => 'post',
		'posts_per_page' => max(1, (int) ($attributes['anzahl'] ?? 4)),
	]);

	return wildtierhilfe_beitrags_uebersicht($beitraege);
}

/**
 * Beiträge als Karten (Titel + Kurztext, ganze Karte verlinkt). Genutzt vom
 * Block "Beitrags-Übersicht" und von der Ratgeber-Übersicht (home.php).
 * Hat ein Beitrag ein Beitragsbild, füllt es die Karte als Hintergrund
 * (Text dann weiß auf dunklem Verlauf, blocks.css).
 */
function wildtierhilfe_beitrags_uebersicht($beitraege, $ueberschrift = 'h3')
{
	if (!$beitraege) {
		return '';
	}

	$html = '<div class="beitrags-uebersicht">';
	foreach ($beitraege as $beitrag) {
		$text = wildtierhilfe_kurztext($beitrag, 25);
		$bild = has_post_thumbnail($beitrag)
			? get_the_post_thumbnail($beitrag, 'large', [
				'class'   => 'beitrags-karte__bild',
				'alt'     => '',
				'sizes'   => '(min-width: 640px) 40rem, 100vw',
				'loading' => 'lazy',
			])
			: '';

		$html .= sprintf(
			'<a class="beitrags-karte%5$s" href="%1$s">%6$s<%4$s class="beitrags-karte__titel">%2$s</%4$s>%3$s</a>',
			esc_url(get_permalink($beitrag)),
			esc_html(get_the_title($beitrag)),
			$text !== '' ? '<p class="beitrags-karte__text">' . esc_html($text) . '</p>' : '',
			tag_escape($ueberschrift),
			$bild !== '' ? ' beitrags-karte--bild' : '',
			$bild
		);
	}
	$html .= '</div>';

	return $html;
}

/**
 * Kurztext eines Beitrags: der "Textauszug" (Seitenleiste im Editor), sonst
 * der Anfang des Textes mit höchstens $woerter Wörtern.
 */
function wildtierhilfe_kurztext($post, $woerter)
{
	if (has_excerpt($post)) {
		return wp_strip_all_tags($post->post_excerpt);
	}

	$text = excerpt_remove_blocks(strip_shortcodes($post->post_content));
	return wp_trim_words(wp_strip_all_tags($text), $woerter, ' …');
}

/**
 * Gibt es veröffentlichte Beiträge (Ratgeber)? Ohne Beiträge werden der
 * Startseiten-Abschnitt mit der Beitrags-Übersicht (front-page.php) und
 * Menüpunkte zum Ratgeber ausgeblendet.
 */
function wildtierhilfe_hat_beitraege()
{
	static $hat = null;

	if ($hat === null) {
		$hat = (bool) get_posts([
			'post_type'      => 'post',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		]);
	}

	return $hat;
}

/**
 * Ist dieser Startseiten-Abschnitt der Ratgeber (enthält er den Block
 * "Beitrags-Übersicht")?
 */
function wildtierhilfe_ist_ratgeber_abschnitt($post)
{
	return get_post_type($post) === 'abschnitt' && has_block('wildtierhilfe/beitraege', $post);
}

/**
 * Ratgeber-Übersicht (Beitragsseite, home.php): alle Beiträge ohne
 * Seitenumbruch, neueste zuerst.
 */
function wildtierhilfe_ratgeber_query($query)
{
	if (!is_admin() && $query->is_main_query() && $query->is_home()) {
		$query->set('posts_per_page', -1);
		$query->set('ignore_sticky_posts', true);
	}
}
add_action('pre_get_posts', 'wildtierhilfe_ratgeber_query');
