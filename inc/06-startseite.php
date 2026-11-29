<?php
/**
 * Startseite: Abschnitte, Bilderrotation (Hero, Customizer), Mitgliedsantrag, Weiterleitungen zu Abschnitten.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Seiten mit großem Bild oben (Startseite: Bilderrotation, Tierart und
 * Ratgeber-Beitrag: Beitragsbild). Der Header liegt dann transparent darüber.
 */
function wildtierhilfe_has_hero()
{
	return is_front_page() || (is_singular(['tierart', 'post']) && has_post_thumbnail());
}

/**
 * Alle Abschnitte der Startseite, sortiert nach "Reihenfolge".
 */
function wildtierhilfe_abschnitte()
{
	return new WP_Query([
		'post_type'      => 'abschnitt',
		'posts_per_page' => -1,
		'orderby'        => ['menu_order' => 'ASC', 'date' => 'ASC'],
		'no_found_rows'  => true,
	]);
}

/**
 * Customizer: Überschrift und Text der Bilderrotation (für alle Bilder gleich).
 */
function wildtierhilfe_customize_register($wp_customize)
{
	$wp_customize->add_section('wildtierhilfe_hero', [
		'title'    => __('Startseite: Bilderrotation', 'wildtierhilfe'),
		'priority' => 30,
	]);

	$wp_customize->add_setting('hero_title', [
		'default'           => get_bloginfo('name'),
		'sanitize_callback' => 'sanitize_text_field',
	]);
	$wp_customize->add_control('hero_title', [
		'label'   => __('Überschrift', 'wildtierhilfe'),
		'section' => 'wildtierhilfe_hero',
		'type'    => 'text',
	]);

	$wp_customize->add_setting('hero_text', [
		'default'           => wildtierhilfe_hero_text_default(),
		'sanitize_callback' => 'sanitize_textarea_field',
	]);
	$wp_customize->add_control('hero_text', [
		'label'   => __('Text', 'wildtierhilfe'),
		'section' => 'wildtierhilfe_hero',
		'type'    => 'textarea',
	]);

	// PDF-Formulare: Links auf "?mitgliedsantrag" führen zur hier gewählten Datei
	$wp_customize->add_section('wildtierhilfe_formulare', [
		'title'    => __('Formulare (PDF)', 'wildtierhilfe'),
		'priority' => 31,
	]);

	$wp_customize->add_setting('mitgliedsantrag_pdf', [
		'sanitize_callback' => 'absint',
	]);
	$wp_customize->add_control(new WP_Customize_Media_Control($wp_customize, 'mitgliedsantrag_pdf', [
		'label'       => __('Mitgliedsantrag', 'wildtierhilfe'),
		'description' => __('Link für Buttons: ?mitgliedsantrag', 'wildtierhilfe'),
		'section'     => 'wildtierhilfe_formulare',
		'mime_type'   => 'application/pdf',
	]));
}
add_action('customize_register', 'wildtierhilfe_customize_register');

/**
 * Feste Adresse für den Mitgliedsantrag: "?mitgliedsantrag" leitet zur im
 * Customizer gewählten PDF weiter. So bleibt der Link im Button gleich, auch
 * wenn die PDF ausgetauscht wird.
 */
function wildtierhilfe_mitgliedsantrag_redirect()
{
	if (!isset($_GET['mitgliedsantrag'])) {
		return;
	}

	$url = wp_get_attachment_url((int) get_theme_mod('mitgliedsantrag_pdf'));
	wp_safe_redirect($url ?: home_url('/'), 302);
	exit;
}
add_action('template_redirect', 'wildtierhilfe_mitgliedsantrag_redirect');

function wildtierhilfe_hero_text_default()
{
	return __('Wir kümmern uns um verletzte und verwaiste Wildtiere und bereiten sie auf ihre Rückkehr in die Natur vor.', 'wildtierhilfe');
}

/**
 * Startseite mit Bilderrotation: Klasse "has-hero" am body – das Karussell
 * beginnt dann ganz oben und der Header liegt darüber (style.css).
 */
function wildtierhilfe_body_class($classes)
{
	if (wildtierhilfe_has_hero()) {
		$classes[] = 'has-hero';
	}

	return $classes;
}
add_filter('body_class', 'wildtierhilfe_body_class');

/**
 * Alle Abschnitte stehen auf der Startseite, jeweils mit ihrem Slug als Anker
 * (siehe front-page.php). Diese URL führt zu einem Abschnitt: "<Startseiten-URL>/#slug".
 */
function wildtierhilfe_post_anchor_url($post)
{
	return home_url('/') . '#' . get_post_field('post_name', $post);
}

/**
 * Die Einzelansicht eines Abschnitts leitet zum Abschnitt auf der Startseite
 * weiter. Vorschauen aus dem Editor bleiben erreichbar.
 * Alte Links aus der Zeit, als die Abschnitte noch Beiträge waren
 * (z. B. ".../2025/10/23/mission/" aus Suchmaschinen), führen ebenfalls dorthin.
 */
function wildtierhilfe_abschnitt_redirect()
{
	if (is_singular('abschnitt') && !is_preview()) {
		wp_safe_redirect(wildtierhilfe_post_anchor_url(get_queried_object_id()), 301);
		exit;
	}

	// Letzter Teil der aufgerufenen Adresse, z. B. "mission" aus ".../2025/10/23/mission/"
	$name = is_404() ? sanitize_title(basename((string) $GLOBALS['wp']->request)) : '';
	if ($name !== '') {
		$abschnitt = get_page_by_path($name, OBJECT, 'abschnitt');
		if ($abschnitt && $abschnitt->post_status === 'publish') {
			wp_safe_redirect(wildtierhilfe_post_anchor_url($abschnitt), 301);
			exit;
		}

		// Alte Beitrags-Links mit Datum (".../2026/11/09/erste-hilfe/") → "/ratgeber/erste-hilfe/"
		$beitrag = get_page_by_path($name, OBJECT, 'post');
		if ($beitrag && $beitrag->post_status === 'publish') {
			wp_safe_redirect(get_permalink($beitrag), 301);
			exit;
		}
	}
}
add_action('template_redirect', 'wildtierhilfe_abschnitt_redirect');
