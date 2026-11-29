<?php
/**
 * Tabs: detecting tab blocks, tab label and anchor, output for tabs.js.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Detect a tab block: animal ("Media & Text" with style "Tierart") or group
 * with style "Tab".
 */
function wildtierhilfe_is_tab($block)
{
	$styles = [
		'core/media-text' => 'is-style-tierart',
		'core/group'      => 'is-style-tab',
	];
	$name = $block['blockName'] ?? '';

	return isset($styles[$name])
		&& str_contains($block['attrs']['className'] ?? '', $styles[$name]);
}

/**
 * Label and anchor of a tab (animal or group with style "Tab"). Label:
 * "Tab-Beschriftung" from the editor (editor.js), otherwise the first heading.
 * Anchor: "HTML anchor" from the editor, otherwise derived from the label
 * (e.g. "Eichhörnchen" → "eichhoernchen").
 */
function wildtierhilfe_tab($block)
{
	$label = trim($block['attrs']['tabLabel'] ?? '');

	if ($label === '') {
		foreach ($block['innerBlocks'] as $inner) {
			if ($inner['blockName'] === 'core/heading') {
				$label = trim(wp_strip_all_tags($inner['innerHTML']));
				break;
			}
		}
	}

	$anchor = $block['attrs']['anchor'] ?? '';

	return [
		'label'  => $label,
		'anchor' => $anchor !== '' ? $anchor : sanitize_title($label),
	];
}

/**
 * All tabs of a post (including those in nested blocks).
 */
function wildtierhilfe_post_tabs($post)
{
	$tabs = [];
	$walk = function ($blocks) use (&$walk, &$tabs) {
		foreach ($blocks as $block) {
			// Block "Tierarten-Vorschau": one tab per animal, the menu item leads to its page
			if ($block['blockName'] === 'wildtierhilfe/tierarten') {
				foreach (wildtierhilfe_tierarten() as $tierart) {
					$tabs[] = [
						'label'  => wildtierhilfe_tierart_label($tierart),
						'anchor' => $tierart->post_name,
						'url'    => get_permalink($tierart),
					];
				}
				continue;
			}

			if (wildtierhilfe_is_tab($block)) {
				$tab = wildtierhilfe_tab($block);
				if ($tab['label'] !== '') {
					$tabs[] = $tab;
				}
			}
			$walk($block['innerBlocks']);
		}
	};
	$walk(parse_blocks(get_post_field('post_content', $post)));

	return $tabs;
}

/**
 * Tabs (animals and groups with style "Tab"): output the label as
 * data-tab-label and the anchor as id, tabs.js reads both. The anchor
 * (e.g. "#igel") opens the tab.
 */
function wildtierhilfe_tab_attributes($content, $block)
{
	if (!wildtierhilfe_is_tab($block)) {
		return $content;
	}

	$tab = wildtierhilfe_tab($block);
	$tags = new WP_HTML_Tag_Processor($content);
	if ($tags->next_tag()) {
		if ($tab['label'] !== '') {
			$tags->set_attribute('data-tab-label', $tab['label']);
		}
		if ($tab['anchor'] !== '') {
			$tags->set_attribute('id', $tab['anchor']);
		}
	}
	return $tags->get_updated_html();
}
add_filter('render_block_core/media-text', 'wildtierhilfe_tab_attributes', 10, 2);
add_filter('render_block_core/group', 'wildtierhilfe_tab_attributes', 10, 2);
