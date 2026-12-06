<?php
/**
 * Front page: sections, carousel (hero, customizer), membership form, redirects to sections.
 */

if (!defined('ABSPATH')) {
	exit;
}

/**
 * Pages with a large image at the top (front page: carousel; animal, guide
 * post and news entry: featured image). The header then lies transparently on
 * top of it.
 */
function wildtierhilfe_has_hero()
{
	return is_front_page() || (is_singular(['tierart', 'post', 'aktuelles']) && has_post_thumbnail());
}

/**
 * Front page sections that stay hidden while they would be empty: the guide
 * without posts and the news section without news entries. Applies to the
 * front page (front-page.php) and to menu items pointing to the section.
 */
function wildtierhilfe_abschnitt_ausgeblendet($post)
{
	return (wildtierhilfe_ist_ratgeber_abschnitt($post) && !wildtierhilfe_hat_beitraege())
		|| (wildtierhilfe_ist_aktuelles_abschnitt($post) && !wildtierhilfe_hat_aktuelles());
}

/**
 * All sections of the front page, sorted by "Order".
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
 * Customizer: heading and text of the carousel (the same for all images).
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

	// PDF forms: links to "?mitgliedsantrag" lead to the file selected here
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
 * Fixed URL for the membership form: "?mitgliedsantrag" redirects to the PDF
 * selected in the customizer. This way the link in the button stays the same,
 * even when the PDF is replaced.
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
 * Pages with a hero: class "has-hero" on the body – the carousel/image then
 * starts at the very top and the header lies on top of it (style.css).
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
 * All sections are on the front page, each with its slug as anchor
 * (see front-page.php). This URL leads to a section: "<front page URL>/#slug".
 */
function wildtierhilfe_post_anchor_url($post)
{
	return home_url('/') . '#' . get_post_field('post_name', $post);
}

/**
 * The single view of a section redirects to the section on the front page.
 * Previews from the editor stay reachable.
 * Old links from the time when the sections were still posts
 * (e.g. ".../2025/10/23/mission/" from search engines) lead there as well.
 */
function wildtierhilfe_abschnitt_redirect()
{
	if (is_singular('abschnitt') && !is_preview()) {
		wp_safe_redirect(wildtierhilfe_post_anchor_url(get_queried_object_id()), 301);
		exit;
	}

	// Last part of the requested URL, e.g. "mission" from ".../2025/10/23/mission/"
	$name = is_404() ? sanitize_title(basename((string) $GLOBALS['wp']->request)) : '';
	if ($name !== '') {
		$abschnitt = get_page_by_path($name, OBJECT, 'abschnitt');
		if ($abschnitt && $abschnitt->post_status === 'publish') {
			wp_safe_redirect(wildtierhilfe_post_anchor_url($abschnitt), 301);
			exit;
		}

		// Old post links with date (".../2026/11/09/erste-hilfe/") → "/ratgeber/erste-hilfe/"
		$beitrag = get_page_by_path($name, OBJECT, 'post');
		if ($beitrag && $beitrag->post_status === 'publish') {
			wp_safe_redirect(get_permalink($beitrag), 301);
			exit;
		}
	}
}
add_action('template_redirect', 'wildtierhilfe_abschnitt_redirect');
