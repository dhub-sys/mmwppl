<?php
/**
 * Loads the shared Elegant Menus core (same settings schema and renderer as the
 * WordPress plugin) with its Joomla adapters.
 */

defined( '_JEXEC' ) || exit;

if ( ! defined( 'YEM_VERSION' ) ) {
	define( 'YEM_VERSION', '@VERSION@' );
}

require_once __DIR__ . '/class-yem-wp.php';
require_once __DIR__ . '/class-yem-joomla.php';
require_once __DIR__ . '/class-yem-plugin.php';
require_once __DIR__ . '/class-yem-settings.php';
require_once __DIR__ . '/class-yem-renderer.php';
