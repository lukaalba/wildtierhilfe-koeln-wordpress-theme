<?php
/**
 * Loads the theme without WordPress: Brain Monkey provides add_action(),
 * add_filter() etc., all other WordPress functions are mocked in the tests.
 */

require dirname(__DIR__) . '/vendor/autoload.php';

// The files in inc/ exit without ABSPATH
define('ABSPATH', __DIR__ . '/');

// Brain Monkey only defines add_action(), add_filter() etc. in setUp(). The
// theme also has to be loaded after the autoloader (Patchwork), so tests can
// replace theme functions with Functions\when() as well.
// tearDown() discards the hooks registered while loading.
Brain\Monkey\setUp();
require dirname(__DIR__) . '/functions.php';
Brain\Monkey\tearDown();
