<?php
/**
 * Block-Stile und Vorlagen, Darstellung von Inhalts-Abschnitten (ACF).
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Block-Stile "Infobox", "Aufruf" (Gruppe), "Tierart" (Medien und Text) und
 * "Karte" (Gruppe) mit passenden Vorlagen
 * (Editor: Block einfügen → Vorlagen). CSS: blocks.css
 */
function wildtierhilfe_register_block_styles()
{
	wp_register_style(
		'wildtierhilfe-blocks',
		get_theme_file_uri('blocks.css'),
		[],
		wildtierhilfe_asset_version('blocks.css')
	);

	// Absatz "Einleitung": größerer, zentrierter Text unter einer Abschnitts-Überschrift
	register_block_style('core/paragraph', [
		'name'         => 'einleitung',
		'label'        => __('Einleitung', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_style('core/group', [
		'name'         => 'infobox',
		'label'        => __('Infobox', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_pattern('wildtierhilfe/infobox', [
		'title'      => __('Infobox', 'wildtierhilfe'),
		'categories' => ['text'],
		'content'    => '<!-- wp:group {"className":"is-style-infobox"} -->
<div class="wp-block-group is-style-infobox"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__('Überschrift', 'wildtierhilfe') . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__('Hier steht der Text der Infobox.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->',
	]);

	// Tierart: "Medien und Text"-Block; das Bild wechselt automatisch rechts/links.
	register_block_style('core/media-text', [
		'name'         => 'tierart',
		'label'        => __('Tierart', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_pattern('wildtierhilfe/tierart', [
		'title'      => __('Tierart', 'wildtierhilfe'),
		'categories' => ['text'],
		'content'    => '<!-- wp:media-text {"className":"is-style-tierart"} -->
<div class="wp-block-media-text is-stacked-on-mobile is-style-tierart"><figure class="wp-block-media-text__media"></figure><div class="wp-block-media-text__content"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__('Tierart', 'wildtierhilfe') . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__('Hier steht der Text zur Tierart.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:media-text -->',
	]);

	// Karte: eine einzelne Karte mit Rahmen in Markengrün. Mehrere Karten
	// hintereinander stehen automatisch zu zweit nebeneinander (blocks.css).
	// Schalter "Volle Breite" und "Schatten statt Rahmen" in der Seitenleiste: editor.js
	register_block_style('core/group', [
		'name'         => 'karte',
		'label'        => __('Karte', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_pattern('wildtierhilfe/karte', [
		'title'      => __('Karte', 'wildtierhilfe'),
		'categories' => ['text'],
		'content'    => '<!-- wp:group {"className":"is-style-karte"} -->
<div class="wp-block-group is-style-karte"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__('Überschrift', 'wildtierhilfe') . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__('Hier steht der Text der Karte.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item -->
<li>' . esc_html__('Erster Punkt', 'wildtierhilfe') . '</li>
<!-- /wp:list-item -->

<!-- wp:list-item -->
<li>' . esc_html__('Zweiter Punkt', 'wildtierhilfe') . '</li>
<!-- /wp:list-item --></ul>
<!-- /wp:list --></div>
<!-- /wp:group -->',
	]);

	// Aufruf: hervorgehobene Box mit zentriertem Text und Button.
	register_block_style('core/group', [
		'name'         => 'aufruf',
		'label'        => __('Aufruf', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_pattern('wildtierhilfe/aufruf', [
		'title'      => __('Aufruf mit Button', 'wildtierhilfe'),
		'categories' => ['call-to-action'],
		'content'    => '<!-- wp:group {"className":"is-style-aufruf"} -->
<div class="wp-block-group is-style-aufruf"><!-- wp:heading {"level":3} -->
<h3 class="wp-block-heading">' . esc_html__('Überschrift', 'wildtierhilfe') . '</h3>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p>' . esc_html__('Hier steht der Text des Aufrufs.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="#kontakt">' . esc_html__('Jetzt Kontakt aufnehmen', 'wildtierhilfe') . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons --></div>
<!-- /wp:group -->',
	]);

	// Tab: Gruppen mit Stil "Tab" direkt hintereinander werden auf der Website
	// zu Tabs (tabs.js), im Editor stehen sie untereinander. Tab-Text: Seitenleiste
	// → "Tab-Beschriftung" (editor.js). Darin sind alle Blöcke erlaubt, auch Karten.
	register_block_style('core/group', [
		'name'         => 'tab',
		'label'        => __('Tab', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	register_block_pattern('wildtierhilfe/tabs', [
		'title'      => __('Tabs', 'wildtierhilfe'),
		'categories' => ['text'],
		'content'    => '<!-- wp:group {"className":"is-style-tab","tabLabel":"' . esc_attr__('Tab 1', 'wildtierhilfe') . '"} -->
<div class="wp-block-group is-style-tab"><!-- wp:paragraph -->
<p>' . esc_html__('Inhalt des ersten Tabs.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->

<!-- wp:group {"className":"is-style-tab","tabLabel":"' . esc_attr__('Tab 2', 'wildtierhilfe') . '"} -->
<div class="wp-block-group is-style-tab"><!-- wp:paragraph -->
<p>' . esc_html__('Inhalt des zweiten Tabs.', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->',
	]);

	// Kontaktangabe: Icon + fette Bezeichnung + Wert. Das Icon wird über den
	// Stil gewählt (Seitenleiste → Stile).
	$kontakt_stile = [
		'kontakt-email'     => __('Kontakt: E-Mail', 'wildtierhilfe'),
		'kontakt-telefon'   => __('Kontakt: Telefon', 'wildtierhilfe'),
		'kontakt-adresse'   => __('Kontakt: Adresse', 'wildtierhilfe'),
		'kontakt-instagram' => __('Kontakt: Instagram', 'wildtierhilfe'),
		'kontakt-facebook'  => __('Kontakt: Facebook', 'wildtierhilfe'),
	];

	foreach ($kontakt_stile as $name => $label) {
		register_block_style('core/group', [
			'name'         => $name,
			'label'        => $label,
			'style_handle' => 'wildtierhilfe-blocks',
		]);
	}

	register_block_pattern('wildtierhilfe/kontaktangabe', [
		'title'      => __('Kontaktangabe', 'wildtierhilfe'),
		'categories' => ['text'],
		'content'    => '<!-- wp:group {"className":"is-style-kontakt-email"} -->
<div class="wp-block-group is-style-kontakt-email"><!-- wp:paragraph -->
<p>' . esc_html__('E-Mail', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>' . esc_html__('name@beispiel.de', 'wildtierhilfe') . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->',
	]);

	// Popup: Gruppe mit Stil "Popup" und HTML-Anker (z. B. "spenden"). Auf der
	// Website ist sie zunächst unsichtbar und öffnet sich als Fenster, sobald ein
	// Link auf "#spenden" geklickt wird (popup.js). Im Editor steht sie als
	// gestrichelte Box im Inhalt. Ein Bild darin (z. B. ein GiroCode) wird
	// automatisch klein und zentriert angezeigt.
	register_block_style('core/group', [
		'name'         => 'popup',
		'label'        => __('Popup', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	// Bankangabe: erster Absatz = Bezeichnung, zweiter = Wert. Auf der Website
	// kommt ein "Kopieren"-Knopf dazu (popup.js).
	register_block_style('core/group', [
		'name'         => 'bankangabe',
		'label'        => __('Bankangabe', 'wildtierhilfe'),
		'style_handle' => 'wildtierhilfe-blocks',
	]);

	$bankangabe = function ($label, $value) {
		return '<!-- wp:group {"className":"is-style-bankangabe"} -->
<div class="wp-block-group is-style-bankangabe"><!-- wp:paragraph -->
<p>' . esc_html($label) . '</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p>' . esc_html($value) . '</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->';
	};

	// Spenden-Popup: die Wege zu spenden als ausklappbare Abschnitte (Block
	// "Details"). Es ist immer nur einer offen (popup.js).
	$abschnitt = function ($titel, $inhalt) {
		return '<!-- wp:details -->
<details class="wp-block-details"><summary>' . esc_html($titel) . '</summary>' . $inhalt . '</details>
<!-- /wp:details -->';
	};

	$button = function ($text, $url) {
		return '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->
<div class="wp-block-buttons"><!-- wp:button {"linkTarget":"_blank","rel":"noopener"} -->
<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url($url) . '" target="_blank" rel="noopener">' . esc_html($text) . '</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->';
	};

	$absatz = function ($text) {
		return '<!-- wp:paragraph -->
<p>' . esc_html($text) . '</p>
<!-- /wp:paragraph -->';
	};

	register_block_pattern('wildtierhilfe/spenden-popup', [
		'title'      => __('Popup: Spenden', 'wildtierhilfe'),
		'categories' => ['call-to-action'],
		'content'    => '<!-- wp:group {"anchor":"spenden","className":"is-style-popup"} -->
<div id="spenden" class="wp-block-group is-style-popup"><!-- wp:heading -->
<h2 class="wp-block-heading">' . esc_html__('Spenden', 'wildtierhilfe') . '</h2>
<!-- /wp:heading -->

' . $absatz(__('Vielen Dank, dass Sie unsere Arbeit unterstützen möchten!', 'wildtierhilfe')) . '

' . $abschnitt(__('PayPal', 'wildtierhilfe'),
	$absatz(__('Schnell und einfach online spenden.', 'wildtierhilfe')) . "\n\n"
	. $button(__('Mit PayPal spenden', 'wildtierhilfe'), 'https://www.paypal.com/donate/?hosted_button_id=PLATZHALTER')
) . '

' . $abschnitt(__('Amazon-Wunschliste', 'wildtierhilfe'),
	$absatz(__('Sie möchten lieber Sachspenden schicken? Auf unserer Wunschliste finden Sie Futter, Pflegematerial und Zubehör, das wir gerade dringend brauchen.', 'wildtierhilfe')) . "\n\n"
	. $button(__('Zur Wunschliste', 'wildtierhilfe'), 'https://www.amazon.de/hz/wishlist/ls/PLATZHALTER')
) . '

' . $abschnitt(__('Überweisung', 'wildtierhilfe'),
	$bankangabe(__('Kontoinhaber', 'wildtierhilfe'), 'Wildtierhilfe e. V.') . "\n\n"
	. $bankangabe(__('IBAN', 'wildtierhilfe'), 'DE00 0000 0000 0000 0000 00') . "\n\n"
	. $bankangabe(__('BIC', 'wildtierhilfe'), 'XXXXXXXXXXX') . "\n\n"
	. $bankangabe(__('Bank', 'wildtierhilfe'), 'Name der Bank')
) . '</div>
<!-- /wp:group -->',
	]);
}
add_action('init', 'wildtierhilfe_register_block_styles');

/**
 * CSS-Klassen eines Inhalts-Abschnitts (index.php, page.php) aus den ACF-Feldern
 * "Hintergrundfarbe" und "Inhaltsbreite".
 */
function wildtierhilfe_entry_classes()
{
	$background = function_exists('get_field') ? get_field('hintergrund') : '';
	$width      = function_exists('get_field') ? get_field('inhaltsbreite') : '';

	$classes = 'entry';
	$classes .= $background && $background !== 'auto' ? ' entry--' . $background : '';
	$classes .= $width === 'voll' ? ' entry--breit' : '';

	return $classes;
}

/**
 * ACF: Darstellung von Beiträgen und Seiten (Seitenleiste im Editor):
 * Hintergrundfarbe ("Automatisch" = abwechselnd weiß/mint) und
 * Inhaltsbreite (Lesebreite 56rem oder volle Breite).
 */
function wildtierhilfe_darstellung_acf_felder()
{
	acf_add_local_field_group([
		'key'      => 'group_wildtierhilfe_beitrag',
		'title'    => __('Darstellung', 'wildtierhilfe'),
		'fields'   => [
			[
				'key'           => 'field_wildtierhilfe_hintergrund',
				'label'         => __('Hintergrundfarbe', 'wildtierhilfe'),
				'name'          => 'hintergrund',
				'type'          => 'select',
				'choices'       => [
					'auto'  => __('Automatisch (abwechselnd weiß/mint)', 'wildtierhilfe'),
					'white' => __('Weiß', 'wildtierhilfe'),
					'mint'  => __('Mint', 'wildtierhilfe'),
					'cream' => __('Creme', 'wildtierhilfe'),
					'sand'  => __('Sand', 'wildtierhilfe'),
				],
				'default_value' => 'auto',
				'return_format' => 'value',
			],
			[
				'key'           => 'field_wildtierhilfe_inhaltsbreite',
				'label'         => __('Inhaltsbreite', 'wildtierhilfe'),
				'name'          => 'inhaltsbreite',
				'type'          => 'select',
				'choices'       => [
					'lesebreite' => __('Lesebreite (Standard)', 'wildtierhilfe'),
					'voll'       => __('Volle Breite', 'wildtierhilfe'),
				],
				'default_value' => 'lesebreite',
				'return_format' => 'value',
			],
		],
		'location' => [
			[
				['param' => 'post_type', 'operator' => '==', 'value' => 'abschnitt'],
			],
			[
				['param' => 'post_type', 'operator' => '==', 'value' => 'page'],
			],
		],
		'position' => 'side',
	]);
}
add_action('acf/init', 'wildtierhilfe_darstellung_acf_felder');
