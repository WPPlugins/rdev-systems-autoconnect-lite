<?php
/**
 * Vehicle post type and the vehicle list in the admin.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registers the post type. The name and address are the same as in AutoFlow Connect Pro.
 */
class AutoFlow_Lite_Post_Type {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_filter( 'manage_voertuigen_posts_columns', array( __CLASS__, 'columns' ) );
		add_action( 'manage_voertuigen_posts_custom_column', array( __CLASS__, 'column' ), 10, 2 );
	}

	/**
	 * Register the post type.
	 */
	public static function register() {
		register_post_type(
			AutoFlow_Lite_Vehicle::POST_TYPE,
			array(
				'labels'       => array(
					'name'               => __( 'Vehicles', 'rdev-systems-autoconnect-lite' ),
					'singular_name'      => __( 'Vehicle', 'rdev-systems-autoconnect-lite' ),
					'add_new'            => __( 'Add vehicle', 'rdev-systems-autoconnect-lite' ),
					'add_new_item'       => __( 'Add vehicle', 'rdev-systems-autoconnect-lite' ),
					'edit_item'          => __( 'Edit vehicle', 'rdev-systems-autoconnect-lite' ),
					'new_item'           => __( 'New vehicle', 'rdev-systems-autoconnect-lite' ),
					'all_items'          => __( 'All vehicles', 'rdev-systems-autoconnect-lite' ),
					'view_item'          => __( 'View vehicle', 'rdev-systems-autoconnect-lite' ),
					'search_items'       => __( 'Search vehicles', 'rdev-systems-autoconnect-lite' ),
					'not_found'          => __( 'No vehicles found.', 'rdev-systems-autoconnect-lite' ),
					'not_found_in_trash' => __( 'No vehicles found in the trash.', 'rdev-systems-autoconnect-lite' ),
				),
				'public'       => true,
				'menu_icon'    => 'dashicons-car',
				'supports'     => array( 'title', 'thumbnail' ),
				'rewrite'      => array( 'slug' => 'voertuigen' ),
				'has_archive'  => true,
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Columns of the vehicle list.
	 *
	 * @param array<string, string> $columns Columns.
	 * @return array<string, string>
	 */
	public static function columns( $columns ) {
		return array(
			'cb'                   => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'autoflow_lite_photo'  => __( 'Photo', 'rdev-systems-autoconnect-lite' ),
			'title'                => __( 'Vehicle', 'rdev-systems-autoconnect-lite' ),
			'autoflow_lite_price'  => __( 'Price', 'rdev-systems-autoconnect-lite' ),
			'autoflow_lite_status' => __( 'Status', 'rdev-systems-autoconnect-lite' ),
			'date'                 => __( 'Date', 'rdev-systems-autoconnect-lite' ),
		);
	}

	/**
	 * Column content.
	 *
	 * @param string $column Column name.
	 * @param int    $id     Vehicle ID.
	 */
	public static function column( $column, $id ) {
		if ( 'autoflow_lite_photo' === $column ) {
			echo has_post_thumbnail( $id ) ? get_the_post_thumbnail( $id, array( 80, 60 ) ) : '&mdash;';
		} elseif ( 'autoflow_lite_price' === $column ) {
			echo esc_html( AutoFlow_Lite_Vehicle::price( $id ) );
		} elseif ( 'autoflow_lite_status' === $column ) {
			$statuses = AutoFlow_Lite_Vehicle::statuses();
			$status   = AutoFlow_Lite_Vehicle::status( $id );
			echo '<span class="autoflow-lite-status autoflow-lite-status--' . esc_attr( $status ) . '">' . esc_html( $statuses[ $status ] ) . '</span>';
		}
	}
}
