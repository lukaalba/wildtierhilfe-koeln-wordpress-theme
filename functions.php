<?php
/**
 * Wildtierhilfe Theme – Grundeinrichtung
 */

if (!defined('ABSPATH')) {
	exit;
}

// In Reihenfolge der Nummern laden: Hooks mit gleicher Priorität laufen in der
// Reihenfolge, in der sie registriert werden. Neue Dateien in inc/ hier eintragen.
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
