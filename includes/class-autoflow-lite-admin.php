<?php
/**
 * Look of the admin screens: header with navigation and the messages after saving.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Shared parts of the vehicle screens.
 */
class AutoFlow_Lite_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'in_admin_header', array( __CLASS__, 'header' ) );
		add_filter( 'post_updated_messages', array( __CLASS__, 'messages' ) );
	}

	/**
	 * Header with navigation on the vehicle screens.
	 */
	public static function header() {
		$screen = get_current_screen();
		if ( ! $screen || AutoFlow_Lite_Vehicle::POST_TYPE !== $screen->post_type ) {
			return;
		}
		$list  = 'edit.php?post_type=' . AutoFlow_Lite_Vehicle::POST_TYPE;
		$items = array(
			array( 'edit-voertuigen', $list, 'dashicons-car', __( 'All vehicles', 'rdev-systems-autoconnect-lite' ), 'edit_posts' ),
			array( 'voertuigen', 'post-new.php?post_type=' . AutoFlow_Lite_Vehicle::POST_TYPE, 'dashicons-plus-alt2', __( 'Add vehicle', 'rdev-systems-autoconnect-lite' ), 'edit_posts' ),
			array( 'voertuigen_page_' . AutoFlow_Lite_Settings::PAGE, $list . '&page=' . AutoFlow_Lite_Settings::PAGE, 'dashicons-admin-generic', __( 'Settings', 'rdev-systems-autoconnect-lite' ), 'manage_options' ),
			array( 'voertuigen_page_' . AutoFlow_Lite_Pro_Info::PAGE, $list . '&page=' . AutoFlow_Lite_Pro_Info::PAGE, 'dashicons-editor-table', __( 'Lite and Pro', 'rdev-systems-autoconnect-lite' ), 'edit_posts' ),
		);
		echo '<div class="autoflow-lite-topbar"><p class="autoflow-lite-topbar__title"><span class="dashicons dashicons-car" aria-hidden="true"></span>RdeV-Systems AutoConnect <span class="autoflow-lite-chip">Lite ' . esc_html( AUTOFLOW_LITE_VERSION ) . '</span></p>';
		echo '<nav aria-label="' . esc_attr__( 'Vehicles', 'rdev-systems-autoconnect-lite' ) . '">';
		foreach ( $items as $item ) {
			if ( ! current_user_can( $item[4] ) ) {
				continue;
			}
			$active = $screen->id === $item[0] && ( 'voertuigen' !== $item[0] || 'add' === $screen->action );
			echo '<a href="' . esc_url( admin_url( $item[1] ) ) . '"' . ( $active ? ' class="is-active" aria-current="page"' : '' ) . '><span class="dashicons ' . esc_attr( $item[2] ) . '" aria-hidden="true"></span>' . esc_html( $item[3] ) . '</a>';
		}
		echo '</nav></div>';
	}

	/**
	 * Messages after saving a vehicle.
	 *
	 * @param array<string, array<int, string|false>> $messages Messages per post type.
	 * @return array<string, array<int, string|false>>
	 */
	public static function messages( $messages ) {
		$link    = ' <a href="' . esc_url( (string) get_permalink() ) . '">' . esc_html__( 'View vehicle', 'rdev-systems-autoconnect-lite' ) . '</a>';
		$updated = esc_html__( 'Vehicle saved.', 'rdev-systems-autoconnect-lite' );

		$messages[ AutoFlow_Lite_Vehicle::POST_TYPE ] = array_replace(
			isset( $messages['post'] ) ? $messages['post'] : array(),
			array(
				1  => $updated . $link,
				4  => $updated,
				6  => esc_html__( 'Vehicle published.', 'rdev-systems-autoconnect-lite' ) . $link,
				7  => $updated,
				10 => esc_html__( 'Draft saved.', 'rdev-systems-autoconnect-lite' ),
			)
		);
		return $messages;
	}
}
