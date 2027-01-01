<?php
/**
 * Vehicle data: fields, reading and formatting.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads and formats the stored vehicle data. The meta keys are shared with AutoFlow Connect Pro.
 */
class AutoFlow_Lite_Vehicle {

	const POST_TYPE  = 'voertuigen';
	const META_IDS   = '_images_ids_field';
	const META_URLS  = '_images_field';
	const STATUS_KEY = 'autoflow_lite_status';

	/**
	 * Fields on the edit screen: name => settings.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function fields() {
		return array(
			'merk'                     => array(
				'label' => __( 'Make', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'text',
			),
			'model'                    => array(
				'label' => __( 'Model', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'text',
			),
			'type'                     => array(
				'label' => __( 'Version', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'text',
				'help'  => __( 'For example: 1.5 TSI Life', 'rdev-systems-autoconnect-lite' ),
			),
			'verkoopprijs_particulier' => array(
				'label' => __( 'Price (€)', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'number',
				'help'  => __( 'Leave empty for "Price on request".', 'rdev-systems-autoconnect-lite' ),
			),
			'bouwjaar'                 => array(
				'label' => __( 'Year', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'number',
			),
			'tellerstand'              => array(
				'label' => __( 'Mileage (km)', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'number',
			),
			'brandstof'                => array(
				'label'       => __( 'Fuel', 'rdev-systems-autoconnect-lite' ),
				'type'        => 'text',
				'suggestions' => array(
					__( 'Petrol', 'rdev-systems-autoconnect-lite' ),
					__( 'Diesel', 'rdev-systems-autoconnect-lite' ),
					__( 'Electric', 'rdev-systems-autoconnect-lite' ),
					__( 'Hybrid', 'rdev-systems-autoconnect-lite' ),
					__( 'LPG', 'rdev-systems-autoconnect-lite' ),
				),
			),
			'transmissie'              => array(
				'label'       => __( 'Transmission', 'rdev-systems-autoconnect-lite' ),
				'type'        => 'text',
				'suggestions' => array(
					__( 'Manual', 'rdev-systems-autoconnect-lite' ),
					__( 'Automatic', 'rdev-systems-autoconnect-lite' ),
				),
			),
			'vermogen_motor_pk'        => array(
				'label' => __( 'Power (hp)', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'number',
			),
			'carrosserie'              => array(
				'label'       => __( 'Body type', 'rdev-systems-autoconnect-lite' ),
				'type'        => 'text',
				'suggestions' => array(
					__( 'Hatchback', 'rdev-systems-autoconnect-lite' ),
					__( 'Estate', 'rdev-systems-autoconnect-lite' ),
					__( 'Saloon', 'rdev-systems-autoconnect-lite' ),
					__( 'SUV', 'rdev-systems-autoconnect-lite' ),
					__( 'MPV', 'rdev-systems-autoconnect-lite' ),
					__( 'Convertible', 'rdev-systems-autoconnect-lite' ),
					__( 'Van', 'rdev-systems-autoconnect-lite' ),
				),
			),
			'basiskleur'               => array(
				'label' => __( 'Colour', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'text',
			),
			'aantal_deuren'            => array(
				'label' => __( 'Doors', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'number',
			),
			'opmerkingen'              => array(
				'label' => __( 'Description', 'rdev-systems-autoconnect-lite' ),
				'type'  => 'textarea',
			),
		);
	}

	/**
	 * Sales status: value => label.
	 *
	 * @return array<string, string>
	 */
	public static function statuses() {
		return array(
			'available' => __( 'For sale', 'rdev-systems-autoconnect-lite' ),
			'reserved'  => __( 'Reserved', 'rdev-systems-autoconnect-lite' ),
			'sold'      => __( 'Sold', 'rdev-systems-autoconnect-lite' ),
		);
	}

	/**
	 * One stored value as text.
	 *
	 * @param int    $id    Vehicle ID.
	 * @param string $field Field name.
	 * @return string
	 */
	public static function get( $id, $field ) {
		$value = get_post_meta( $id, '_' . $field . '_field', true );
		return is_scalar( $value ) ? trim( (string) $value ) : '';
	}

	/**
	 * Description as plain text. Imported descriptions can contain (encoded) HTML; line breaks are kept.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	public static function description( $id ) {
		$text = self::get( $id, 'opmerkingen' );
		// Some stock systems encode twice.
		$text = html_entity_decode( html_entity_decode( $text, ENT_QUOTES, 'UTF-8' ), ENT_QUOTES, 'UTF-8' );
		$text = (string) preg_replace( '#<br\s*/?>(\r?\n)?|</(?:div|h[1-6]|li|tr)>#i', "\n", $text );
		$text = (string) preg_replace( '#</(?:p|ul|ol)>#i', "\n\n", $text );
		$text = (string) preg_replace( '#</?[a-z][^>]*>#i', '', $text );
		return trim( $text );
	}

	/**
	 * Sales status of a vehicle.
	 *
	 * @param int $id Vehicle ID.
	 * @return string available, reserved or sold.
	 */
	public static function status( $id ) {
		if ( in_array( self::get( $id, 'verkocht' ), array( '1', 'j' ), true ) ) {
			return 'sold';
		}
		return in_array( self::get( $id, 'gereserveerd' ), array( '1', 'j' ), true ) ? 'reserved' : 'available';
	}

	/**
	 * Price as text.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	public static function price( $id ) {
		$price = (float) self::get( $id, 'verkoopprijs_particulier' );
		return $price > 0 ? '€ ' . number_format_i18n( $price ) : __( 'Price on request', 'rdev-systems-autoconnect-lite' );
	}

	/**
	 * Filled specifications: label => value.
	 *
	 * @param int      $id   Vehicle ID.
	 * @param string[] $only Field names, empty for all specifications.
	 * @return array<string, string>
	 */
	public static function specs( $id, array $only = array() ) {
		$labels = array(
			'bouwjaar'          => __( 'Year', 'rdev-systems-autoconnect-lite' ),
			'tellerstand'       => __( 'Mileage', 'rdev-systems-autoconnect-lite' ),
			'brandstof'         => __( 'Fuel', 'rdev-systems-autoconnect-lite' ),
			'transmissie'       => __( 'Transmission', 'rdev-systems-autoconnect-lite' ),
			'vermogen_motor_pk' => __( 'Power', 'rdev-systems-autoconnect-lite' ),
			'carrosserie'       => __( 'Body type', 'rdev-systems-autoconnect-lite' ),
			'basiskleur'        => __( 'Colour', 'rdev-systems-autoconnect-lite' ),
			'aantal_deuren'     => __( 'Doors', 'rdev-systems-autoconnect-lite' ),
		);
		$specs  = array();
		foreach ( $labels as $field => $label ) {
			$value = self::get( $id, $field );
			$empty = '' === $value || ( '0' === $value && 'tellerstand' !== $field );
			if ( $empty || ( $only && ! in_array( $field, $only, true ) ) ) {
				continue;
			}
			if ( 'tellerstand' === $field ) {
				$value = number_format_i18n( (float) $value ) . ' km';
			} elseif ( 'vermogen_motor_pk' === $field ) {
				/* translators: %s: engine power in horsepower. */
				$value = sprintf( __( '%s hp', 'rdev-systems-autoconnect-lite' ), $value );
			}
			$specs[ $label ] = $value;
		}
		return $specs;
	}

	/**
	 * Photo IDs in the chosen order.
	 *
	 * @param int $id Vehicle ID.
	 * @return int[]
	 */
	public static function photos( $id ) {
		$stored = json_decode( (string) get_post_meta( $id, self::META_IDS, true ), true );
		$ids    = is_array( $stored ) ? array_values( array_filter( array_map( 'absint', $stored ), 'wp_attachment_is_image' ) ) : array();
		if ( ! $ids && has_post_thumbnail( $id ) ) {
			$ids = array( (int) get_post_thumbnail_id( $id ) );
		}
		return $ids;
	}

	/**
	 * Store the photos; the first one becomes the main photo.
	 *
	 * @param int   $id  Vehicle ID.
	 * @param int[] $ids Attachment IDs.
	 */
	public static function save_photos( $id, array $ids ) {
		$ids  = array_values( array_unique( array_filter( array_map( 'absint', $ids ), 'wp_attachment_is_image' ) ) );
		$urls = array_map( 'wp_get_attachment_url', $ids );
		update_post_meta( $id, self::META_IDS, wp_json_encode( $ids ) );
		update_post_meta( $id, self::META_URLS, wp_slash( wp_json_encode( $urls ) ) );
		if ( $ids ) {
			set_post_thumbnail( $id, $ids[0] );
		} else {
			delete_post_thumbnail( $id );
		}
	}
}
