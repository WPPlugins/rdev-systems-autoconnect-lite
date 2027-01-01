<?php
/**
 * Edit screen of a vehicle.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Meta boxes for the vehicle data and photos.
 */
class AutoFlow_Lite_Editor {

	const NONCE  = 'autoflow_lite_vehicle_nonce';
	const ACTION = 'autoflow_lite_save_vehicle';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'add_meta_boxes_voertuigen', array( __CLASS__, 'add_boxes' ) );
		add_action( 'save_post_voertuigen', array( __CLASS__, 'save' ) );
		add_filter( 'wp_insert_post_data', array( __CLASS__, 'fill_title' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
	}

	/**
	 * Add the meta boxes. The main photo is the first photo, so the default photo box is not needed.
	 */
	public static function add_boxes() {
		remove_meta_box( 'postimagediv', AutoFlow_Lite_Vehicle::POST_TYPE, 'side' );
		add_meta_box( 'autoflow-lite-data', __( 'Vehicle details', 'rdev-systems-autoconnect-lite' ), array( __CLASS__, 'render_data' ), AutoFlow_Lite_Vehicle::POST_TYPE, 'normal', 'high' );
		add_meta_box( 'autoflow-lite-photos', __( 'Photos', 'rdev-systems-autoconnect-lite' ), array( __CLASS__, 'render_photos' ), AutoFlow_Lite_Vehicle::POST_TYPE, 'normal', 'high' );
	}

	/**
	 * Scripts and styles on the vehicle screens.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue( $hook ) {
		$screen = get_current_screen();
		if ( ! $screen || AutoFlow_Lite_Vehicle::POST_TYPE !== $screen->post_type ) {
			return;
		}
		wp_enqueue_style( 'autoflow-lite-admin', AUTOFLOW_LITE_URL . 'assets/css/admin.css', array(), AUTOFLOW_LITE_VERSION );
		if ( in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			wp_enqueue_media();
			wp_enqueue_script( 'autoflow-lite-photos', AUTOFLOW_LITE_URL . 'assets/js/photos.js', array( 'jquery', 'jquery-ui-sortable' ), AUTOFLOW_LITE_VERSION, true );
			wp_localize_script(
				'autoflow-lite-photos',
				'autoflowLitePhotos',
				array(
					'title'  => __( 'Choose photos', 'rdev-systems-autoconnect-lite' ),
					'button' => __( 'Add to vehicle', 'rdev-systems-autoconnect-lite' ),
					'remove' => __( 'Remove photo', 'rdev-systems-autoconnect-lite' ),
				)
			);
		}
	}

	/**
	 * Box with the vehicle details.
	 *
	 * @param WP_Post $post Vehicle.
	 */
	public static function render_data( $post ) {
		wp_nonce_field( self::ACTION, self::NONCE );
		$status = AutoFlow_Lite_Vehicle::status( $post->ID );
		echo '<div class="autoflow-lite-fields">';
		echo '<p><label for="autoflow-lite-status">' . esc_html__( 'Status', 'rdev-systems-autoconnect-lite' ) . '</label><select id="autoflow-lite-status" name="' . esc_attr( AutoFlow_Lite_Vehicle::STATUS_KEY ) . '">';
		foreach ( AutoFlow_Lite_Vehicle::statuses() as $value => $label ) {
			echo '<option value="' . esc_attr( $value ) . '"' . selected( $status, $value, false ) . '>' . esc_html( $label ) . '</option>';
		}
		echo '</select></p>';

		foreach ( AutoFlow_Lite_Vehicle::fields() as $name => $field ) {
			$id    = 'autoflow-lite-' . $name;
			$key   = 'autoflow_lite_fields[' . $name . ']';
			$value = 'opmerkingen' === $name ? AutoFlow_Lite_Vehicle::description( $post->ID ) : AutoFlow_Lite_Vehicle::get( $post->ID, $name );
			echo '<p' . ( 'textarea' === $field['type'] ? ' class="autoflow-lite-wide"' : '' ) . '><label for="' . esc_attr( $id ) . '">' . esc_html( $field['label'] ) . '</label>';
			if ( 'textarea' === $field['type'] ) {
				echo '<textarea id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" rows="7">' . esc_textarea( $value ) . '</textarea>';
			} else {
				$list = empty( $field['suggestions'] ) ? '' : $id . '-list';
				echo '<input type="' . esc_attr( $field['type'] ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $key ) . '" value="' . esc_attr( $value ) . '"';
				if ( 'number' === $field['type'] ) {
					echo ' min="0" step="1"';
				}
				if ( $list ) {
					echo ' list="' . esc_attr( $list ) . '"';
				}
				echo '>';
				if ( $list ) {
					echo '<datalist id="' . esc_attr( $list ) . '">';
					foreach ( $field['suggestions'] as $suggestion ) {
						echo '<option value="' . esc_attr( $suggestion ) . '"></option>';
					}
					echo '</datalist>';
				}
			}
			if ( ! empty( $field['help'] ) ) {
				echo '<span class="description">' . esc_html( $field['help'] ) . '</span>';
			}
			echo '</p>';
		}
		echo '</div>';
	}

	/**
	 * Box with the photos.
	 *
	 * @param WP_Post $post Vehicle.
	 */
	public static function render_photos( $post ) {
		$photos = AutoFlow_Lite_Vehicle::photos( $post->ID );
		echo '<p class="description">' . esc_html__( 'The first photo is the main photo. Drag photos to change the order.', 'rdev-systems-autoconnect-lite' ) . '</p>';
		echo '<ul id="autoflow-lite-photo-list">';
		foreach ( $photos as $photo ) {
			echo '<li data-id="' . esc_attr( (string) $photo ) . '">' . wp_get_attachment_image( $photo, 'thumbnail' ) . '<button type="button" class="autoflow-lite-remove" aria-label="' . esc_attr__( 'Remove photo', 'rdev-systems-autoconnect-lite' ) . '">&times;</button></li>';
		}
		echo '</ul><input type="hidden" id="autoflow-lite-photo-ids" name="autoflow_lite_photos" value="' . esc_attr( implode( ',', $photos ) ) . '">';
		echo '<button type="button" class="button" id="autoflow-lite-add-photos">' . esc_html__( 'Add photos', 'rdev-systems-autoconnect-lite' ) . '</button>';
	}

	/**
	 * Whole, positive number as text, or empty.
	 *
	 * @param string $value Sanitized value.
	 * @return string
	 */
	private static function number( $value ) {
		return is_numeric( $value ) && $value >= 0 ? (string) absint( $value ) : '';
	}

	/**
	 * Use make, model and version as the title when it was left empty.
	 *
	 * @param array<string, mixed> $data    Post data (slashed).
	 * @param array<string, mixed> $postarr Submitted post array.
	 * @return array<string, mixed>
	 */
	public static function fill_title( $data, $postarr ) {
		if ( AutoFlow_Lite_Vehicle::POST_TYPE !== $data['post_type'] || '' !== trim( (string) $data['post_title'] ) || 'auto-draft' === $data['post_status'] || empty( $postarr['ID'] ) ) {
			return $data;
		}
		if ( ! isset( $_POST[ self::NONCE ], $_POST['autoflow_lite_fields'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::ACTION )
			|| ! current_user_can( 'edit_post', (int) $postarr['ID'] )
			|| ! is_array( $_POST['autoflow_lite_fields'] ) ) {
			return $data;
		}
		$parts = array();
		foreach ( array( 'merk', 'model', 'type' ) as $name ) {
			if ( isset( $_POST['autoflow_lite_fields'][ $name ] ) && is_string( $_POST['autoflow_lite_fields'][ $name ] ) ) {
				$parts[] = sanitize_text_field( wp_unslash( $_POST['autoflow_lite_fields'][ $name ] ) );
			}
		}
		$title = trim( implode( ' ', array_filter( $parts ) ) );
		if ( '' !== $title ) {
			$data['post_title'] = wp_slash( $title );
			if ( '' === $data['post_name'] && ! in_array( $data['post_status'], array( 'draft', 'pending' ), true ) ) {
				$data['post_name'] = wp_unique_post_slug( sanitize_title( $title ), (int) $postarr['ID'], $data['post_status'], $data['post_type'], 0 );
			}
		}
		return $data;
	}

	/**
	 * Save the vehicle.
	 *
	 * @param int $id Vehicle ID.
	 */
	public static function save( $id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $id ) ) {
			return;
		}
		if ( ! isset( $_POST[ self::NONCE ] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::NONCE ] ) ), self::ACTION ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $id ) ) {
			return;
		}
		foreach ( AutoFlow_Lite_Vehicle::fields() as $name => $field ) {
			if ( isset( $_POST['autoflow_lite_fields'][ $name ] ) && is_string( $_POST['autoflow_lite_fields'][ $name ] ) ) {
				if ( 'textarea' === $field['type'] ) {
					$value = sanitize_textarea_field( wp_unslash( $_POST['autoflow_lite_fields'][ $name ] ) );
				} else {
					$value = sanitize_text_field( wp_unslash( $_POST['autoflow_lite_fields'][ $name ] ) );
				}
				if ( 'number' === $field['type'] ) {
					$value = self::number( $value );
				}
				update_post_meta( $id, '_' . $name . '_field', wp_slash( $value ) );
			}
		}
		if ( isset( $_POST[ AutoFlow_Lite_Vehicle::STATUS_KEY ] ) ) {
			$status = sanitize_key( wp_unslash( $_POST[ AutoFlow_Lite_Vehicle::STATUS_KEY ] ) );
			$labels = array(
				'sold'     => 'verkocht',
				'reserved' => 'gereserveerd',
			);
			update_post_meta( $id, '_verkocht_field', 'sold' === $status ? '1' : '0' );
			update_post_meta( $id, '_gereserveerd_field', 'reserved' === $status ? '1' : '0' );
			update_post_meta( $id, '_overlay_banner_field', isset( $labels[ $status ] ) ? $labels[ $status ] : '' );
		}
		if ( isset( $_POST['autoflow_lite_photos'] ) ) {
			AutoFlow_Lite_Vehicle::save_photos( $id, wp_parse_id_list( sanitize_text_field( wp_unslash( $_POST['autoflow_lite_photos'] ) ) ) );
		}
	}
}
