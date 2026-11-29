<?php
/**
 * Tabs: Tab-Blöcke erkennen, Tab-Text und Anker, Ausgabe für tabs.js.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Tab-Block erkennen: Tierart ("Medien und Text" mit Stil "Tierart") oder
 * Gruppe mit Stil "Tab".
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
 * Tab-Text und Anker eines Tabs (Tierart oder Gruppe mit Stil "Tab"). Tab-Text:
 * "Tab-Beschriftung" aus dem Editor (editor.js), sonst die erste Überschrift.
 * Anker: "HTML-Anker" aus dem Editor, sonst aus dem Tab-Text gebildet
 * (z. B. "Eichhörnchen" → "eichhoernchen").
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
 * Alle Tabs eines Beitrags (auch in verschachtelten Blöcken).
 */
function wildtierhilfe_post_tabs($post)
{
	$tabs = [];
	$walk = function ($blocks) use (&$walk, &$tabs) {
		foreach ($blocks as $block) {
			// Block "Tierarten-Vorschau": je Tierart ein Tab, der Menüpunkt führt zu ihrer Seite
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
 * Tabs (Tierarten und Gruppen mit Stil "Tab"): Tab-Text als data-tab-label und
 * Anker als id ausgeben, tabs.js liest beides aus. Über den Anker (z. B. "#igel")
 * öffnet sich der Tab.
 */
$wildtierhilfe_tab_attributes = function ($content, $block) {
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
};
add_filter('render_block_core/media-text', $wildtierhilfe_tab_attributes, 10, 2);
add_filter('render_block_core/group', $wildtierhilfe_tab_attributes, 10, 2);
