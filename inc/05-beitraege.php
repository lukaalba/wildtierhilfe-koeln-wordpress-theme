<?php
/**
 * Posts (Ratgeber/guide): block "Beitrags-Übersicht", short text, guide overview.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Block "Beitrags-Übersicht" (editor: insert block → "Beitrags-Übersicht"):
 * posts as cards (title + short text), the whole card links to the post.
 * The posts are selected and sorted in the block's sidebar (editor.js);
 * without a selection the latest ones are shown.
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
		'orderby'        => 'post__in', // order as selected in the editor
		'posts_per_page' => -1,
	] : [
		'post_type'      => 'post',
		'posts_per_page' => max(1, (int) ($attributes['anzahl'] ?? 4)),
	]);

	return wildtierhilfe_beitrags_uebersicht($beitraege);
}

/**
 * Posts as cards (title + short text, whole card linked). Used by the block
 * "Beitrags-Übersicht" and by the guide overview (home.php).
 * If a post has a featured image, it fills the card as background
 * (text is then white on a dark gradient, blocks.css).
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
 * Short text of a post: the excerpt (editor sidebar), otherwise the beginning
 * of the text with at most $woerter words.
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
 * Are there published posts (guide)? Without posts, the front page section
 * with the post overview (front-page.php) and menu items to the guide are
 * hidden.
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
 * Is this front page section the guide (does it contain the block
 * "Beitrags-Übersicht")?
 */
function wildtierhilfe_ist_ratgeber_abschnitt($post)
{
	return get_post_type($post) === 'abschnitt' && has_block('wildtierhilfe/beitraege', $post);
}

/**
 * Guide overview (posts page, home.php): all posts without pagination,
 * newest first.
 */
function wildtierhilfe_ratgeber_query($query)
{
	if (!is_admin() && $query->is_main_query() && $query->is_home()) {
		$query->set('posts_per_page', -1);
		$query->set('ignore_sticky_posts', true);
	}
}
add_action('pre_get_posts', 'wildtierhilfe_ratgeber_query');
