<?php
/**
 * Animals: query, tab label and icon, block "Tierarten-Vorschau", ACF fields, related posts.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * All published animals, sorted by "Order".
 */
function wildtierhilfe_tierarten()
{
	return get_posts([
		'post_type'      => 'tierart',
		'posts_per_page' => -1,
		'orderby'        => ['menu_order' => 'ASC', 'title' => 'ASC'],
	]);
}

/**
 * Short text for an animal's tab: field "Tab-Beschriftung", otherwise the title.
 */
function wildtierhilfe_tierart_label($post)
{
	$label = trim((string) get_post_meta(get_post($post)->ID, 'tab_beschriftung', true));
	return $label !== '' ? $label : get_the_title($post);
}

/**
 * Block "Tierarten-Vorschau" (editor: insert block → "Tierarten"): all animals
 * as animal blocks (image + text), which tabs.js combines into tabs.
 * In the editor, editor.js shows a preview; only the placeholder is saved.
 */
function wildtierhilfe_register_tierarten_block()
{
	register_block_type('wildtierhilfe/tierarten', [
		'api_version'     => 3,
		'title'           => __('Tierarten-Vorschau', 'wildtierhilfe'),
		'category'        => 'widgets',
		// The output uses the markup of "Media & Text" – otherwise WordPress only
		// loads its CSS when that block itself is on the page
		'style_handles'   => ['wp-block-media-text', 'wildtierhilfe-blocks'],
		'supports'        => ['html' => false],
		'render_callback' => 'wildtierhilfe_render_tierarten',
	]);
}
add_action('init', 'wildtierhilfe_register_tierarten_block', 11); // after registering blocks.css

function wildtierhilfe_render_tierarten()
{
	$html = '';

	foreach (wildtierhilfe_tierarten() as $tierart) {
		$text = wildtierhilfe_tierart_vorschau_text($tierart);
		$link = get_permalink($tierart);

		// Without an icon of its own (field "Tab-Icon") a placeholder – on phones the tabs only show icons
		$icon = wildtierhilfe_tierart_icon($tierart)
			?: get_theme_file_uri('assets/icons/Placeholder.svg');

		$html .= sprintf(
			'<div class="wp-block-media-text is-stacked-on-mobile is-style-tierart tierart-vorschau" id="%1$s" data-tab-label="%2$s"%9$s>'
				. '<figure class="wp-block-media-text__media">%3$s</figure>'
				. '<div class="wp-block-media-text__content">'
				. '<h3 class="wp-block-heading">%4$s</h3>'
				. '<p class="tierart-vorschau__text">%5$s</p>'
				. '<p class="tierart-vorschau__mehr"><a href="%6$s" aria-label="%8$s">%7$s</a></p>'
				. '</div></div>',
			esc_attr($tierart->post_name),
			esc_attr(wildtierhilfe_tierart_label($tierart)),
			get_the_post_thumbnail($tierart, 'large', ['alt' => '']),
			esc_html(get_the_title($tierart)),
			esc_html($text),
			esc_url($link),
			esc_html__('Weiterlesen …', 'wildtierhilfe'),
			esc_attr(sprintf(__('Weiter lesen: %s', 'wildtierhilfe'), get_the_title($tierart))),
			$icon ? ' data-tab-icon="' . esc_url($icon) . '"' : ''
		);
	}

	return $html;
}

/**
 * Icon for an animal's tab (tabs.js shows it before the name): field
 * "Tab-Icon" from the media library, otherwise null.
 */
function wildtierhilfe_tierart_icon($tierart)
{
	$id = (int) get_post_meta(get_post($tierart)->ID, 'tab_icon', true);
	return $id ? (wp_get_attachment_url($id) ?: null) : null;
}

/**
 * Preview text: the excerpt (editor sidebar), otherwise the beginning of the
 * text. Slightly longer than needed – the preview is clamped to 5 lines via CSS
 * (blocks.css).
 */
function wildtierhilfe_tierart_vorschau_text($post)
{
	return wildtierhilfe_kurztext($post, 90);
}

/**
 * ACF: short tab label for animals (e.g. "Bilche" instead of
 * "Bilche (Garten- und Siebenschläfer)").
 */
function wildtierhilfe_tierart_acf_felder()
{
	acf_add_local_field_group([
		'key'      => 'group_wildtierhilfe_tierart',
		'title'    => __('Tab auf der Startseite', 'wildtierhilfe'),
		'fields'   => [
			[
				'key'          => 'field_wildtierhilfe_tab_beschriftung',
				'label'        => __('Tab-Beschriftung', 'wildtierhilfe'),
				'name'         => 'tab_beschriftung',
				'type'         => 'text',
				'instructions' => __('Kurzer Text für den Tab. Leer: Titel der Tierart.', 'wildtierhilfe'),
			],
			[
				'key'           => 'field_wildtierhilfe_tab_icon',
				'label'         => __('Tab-Icon', 'wildtierhilfe'),
				'name'          => 'tab_icon',
				'type'          => 'image',
				'instructions'  => __('Icon vor dem Namen im Tab, auf dem Smartphone steht nur das Icon. SVG oder PNG mit transparentem Hintergrund, das Tier möglichst randfüllend; wird in der Textfarbe eingefärbt. Leer: Pfoten-Platzhalter.', 'wildtierhilfe'),
				'return_format' => 'id',
				'preview_size'  => 'thumbnail',
				'library'       => 'all',
				'mime_types'    => 'svg,png',
			],
		],
		'location' => [
			[
				['param' => 'post_type', 'operator' => '==', 'value' => 'tierart'],
			],
		],
		'position' => 'side',
	]);

	acf_add_local_field_group([
		'key'      => 'group_wildtierhilfe_tierart_links',
		'title'    => __('Weiterführende Beiträge', 'wildtierhilfe'),
		'fields'   => [
			[
				'key'           => 'field_wildtierhilfe_weitere_beitraege',
				'label'         => __('Beiträge', 'wildtierhilfe'),
				'name'          => 'weitere_beitraege',
				'type'          => 'post_object',
				'instructions'  => __('Bis zu 3 Beiträge, erscheinen als Links unter dem Text, z. B. „Erste Hilfe“. Reihenfolge per Ziehen.', 'wildtierhilfe'),
				'post_type'     => ['post'],
				'post_status'   => ['publish'],
				'multiple'      => 1,
				'allow_null'    => 1,
				'ui'            => 1,
				'return_format' => 'id',
			],
		],
		'location' => [
			[
				['param' => 'post_type', 'operator' => '==', 'value' => 'tierart'],
			],
		],
		'position' => 'side',
	]);
}
add_action('acf/init', 'wildtierhilfe_tierart_acf_felder');

/**
 * At most 3 related posts: saving with more shows a notice at the field.
 */
const WILDTIERHILFE_MAX_WEITERE_BEITRAEGE = 3;

function wildtierhilfe_validate_weitere_beitraege($valid, $value)
{
	if ($valid === true && is_array($value) && count($value) > WILDTIERHILFE_MAX_WEITERE_BEITRAEGE) {
		return sprintf(__('Bitte höchstens %d Beiträge auswählen.', 'wildtierhilfe'), WILDTIERHILFE_MAX_WEITERE_BEITRAEGE);
	}

	return $valid;
}
add_filter('acf/validate_value/key=field_wildtierhilfe_weitere_beitraege', 'wildtierhilfe_validate_weitere_beitraege', 10, 2);

/**
 * Related posts of an animal (field "Weiterführende Beiträge"), published only,
 * at most 3.
 */
function wildtierhilfe_weitere_beitraege($post = null)
{
	$ids = function_exists('get_field') ? get_field('weitere_beitraege', $post) : [];

	// Drop empty values: get_post('') would otherwise return the current page itself
	$ids = array_filter(array_map('intval', (array) $ids));

	$beitraege = array_values(array_filter(array_map('get_post', $ids), function ($beitrag) {
		return $beitrag && get_post_status($beitrag) === 'publish';
	}));

	return array_slice($beitraege, 0, WILDTIERHILFE_MAX_WEITERE_BEITRAEGE);
}
