<?php
/**
 * Wildtierhilfe theme – loads the files in inc/
 */

if (!defined('ABSPATH')) {
	exit;
}

// Load in numeric order: hooks with the same priority run in the order in which
// they were registered. Add new files in inc/ here.
require_once __DIR__ . '/inc/01-setup.php';
require_once __DIR__ . '/inc/02-post-types.php';
require_once __DIR__ . '/inc/03-tierarten.php';
require_once __DIR__ . '/inc/04-svg-upload.php';
require_once __DIR__ . '/inc/05-beitraege.php';
require_once __DIR__ . '/inc/06-startseite.php';
require_once __DIR__ . '/inc/07-navigation.php';
require_once __DIR__ . '/inc/08-tabs.php';
require_once __DIR__ . '/inc/09-block-styles.php';
require_once __DIR__ . '/inc/10-rewrite-reparatur.php';
require_once __DIR__ . '/inc/11-aktuelles.php';
