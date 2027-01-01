<?php
/**
 * Plugin Name:       RdeV-Systems AutoConnect Lite
 * Description:       Show your cars for sale on your WordPress website: add vehicles by hand, with photos, a stock overview and a page for every vehicle.
 * Version:           2.0.1
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            RdeV-Systems
 * Author URI:        https://rdev-systems.nl/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       rdev-systems-autoconnect-lite
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

define( 'AUTOFLOW_LITE_VERSION', '2.0.1' );
define( 'AUTOFLOW_LITE_FILE', __FILE__ );
define( 'AUTOFLOW_LITE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AUTOFLOW_LITE_URL', plugin_dir_url( __FILE__ ) );

require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-vehicle.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-post-type.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-frontend.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-editor.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-settings.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-pro-info.php';
require_once AUTOFLOW_LITE_DIR . 'includes/class-autoflow-lite-admin.php';

/**
 * Start the plugin. AutoFlow Connect Pro uses the same vehicles, so Lite steps aside when Pro is running.
 */
function autoflow_lite_start() {
	if ( class_exists( 'AutoFlow_Pro_Globals', false ) ) {
		return;
	}
	AutoFlow_Lite_Post_Type::init();
	AutoFlow_Lite_Frontend::init();
	if ( is_admin() ) {
		AutoFlow_Lite_Editor::init();
		AutoFlow_Lite_Settings::init();
		AutoFlow_Lite_Pro_Info::init();
		AutoFlow_Lite_Admin::init();
	}
}
add_action( 'plugins_loaded', 'autoflow_lite_start' );

/**
 * Make the vehicle addresses work directly after activation.
 */
function autoflow_lite_activate() {
	if ( ! class_exists( 'AutoFlow_Pro_Globals', false ) ) {
		AutoFlow_Lite_Post_Type::register();
	}
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'autoflow_lite_activate' );
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
