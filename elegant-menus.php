<?php
/**
 * Plugin Name:       Elegant Menus for YOOtheme
 * Description:       Burger / off-canvas / fullscreen menus with multi-level submenus, elegant animation presets and full colour control. Works as a YOOtheme Pro builder element, widget or shortcode.
 * Version:           1.13.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Dazzlink
 * License:           GPL-2.0-or-later
 * Text Domain:       elegant-menus
 */

defined( 'ABSPATH' ) || exit;

define( 'YEM_VERSION', '1.13.0' );
define( 'YEM_FILE', __FILE__ );
define( 'YEM_DIR', plugin_dir_path( __FILE__ ) );
define( 'YEM_URL', plugin_dir_url( __FILE__ ) );

require_once YEM_DIR . 'includes/class-yem-settings.php';
require_once YEM_DIR . 'includes/class-yem-renderer.php';
require_once YEM_DIR . 'includes/class-yem-plugin.php';
require_once YEM_DIR . 'includes/class-yem-widget.php';
require_once YEM_DIR . 'includes/class-yem-navflight.php';

if ( is_admin() ) {
	require_once YEM_DIR . 'includes/class-yem-admin.php';
	YEM_Admin::init();
}

YEM_Plugin::init();
YEM_Navflight::init();
