<?php
/**
 * Remove the settings of this plugin. Vehicles and photos stay in the database on purpose:
 * they are the content of the site owner and AutoFlow Connect Pro can use them.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'autoflow_lite_settings' );
delete_option( 'autoflow_lite_stock_page' );
delete_metadata( 'user', 0, 'autoflow_lite_pro_notice_dismissed', '', true );
