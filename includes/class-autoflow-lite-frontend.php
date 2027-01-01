<?php
/**
 * Stock overview and vehicle page on the website.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Block, shortcode and vehicle page.
 */
class AutoFlow_Lite_Frontend {

	const PAGE_VAR = 'autoflow_page';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_vehicle_assets' ) );
		add_action( 'template_redirect', array( __CLASS__, 'redirect_archive' ) );
		add_filter( 'the_content', array( __CLASS__, 'vehicle_content' ) );
		add_filter( 'render_block_core/post-title', array( __CLASS__, 'vehicle_title' ) );
		add_filter( 'post_thumbnail_html', array( __CLASS__, 'hide_theme_photo' ), 10, 2 );
	}

	/**
	 * Register assets, block and shortcode.
	 */
	public static function register() {
		wp_register_style( 'autoflow-lite', AUTOFLOW_LITE_URL . 'assets/css/frontend.css', array(), AUTOFLOW_LITE_VERSION );
		wp_register_script( 'autoflow-lite-gallery', AUTOFLOW_LITE_URL . 'assets/js/gallery.js', array(), AUTOFLOW_LITE_VERSION, true );
		wp_register_script(
			'autoflow-lite-block',
			AUTOFLOW_LITE_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
			AUTOFLOW_LITE_VERSION,
			true
		);
		wp_localize_script(
			'autoflow-lite-block',
			'autoflowLiteBlock',
			array(
				'title'       => __( 'Vehicle stock', 'rdev-systems-autoconnect-lite' ),
				'description' => __( 'Shows your vehicles with photo, price and key facts.', 'rdev-systems-autoconnect-lite' ),
				'settings'    => __( 'Settings', 'rdev-systems-autoconnect-lite' ),
				'perPage'     => __( 'Vehicles per page', 'rdev-systems-autoconnect-lite' ),
				'columns'     => __( 'Columns', 'rdev-systems-autoconnect-lite' ),
				'pages'       => __( 'Show page numbers', 'rdev-systems-autoconnect-lite' ),
				'pagesHelp'   => __( 'Turn this off to show only the newest vehicles, for example on your homepage.', 'rdev-systems-autoconnect-lite' ),
			)
		);

		register_block_type(
			'autoflow/voorraad',
			array(
				'api_version'           => 3,
				'title'                 => __( 'Vehicle stock', 'rdev-systems-autoconnect-lite' ),
				'category'              => 'widgets',
				'icon'                  => 'car',
				'attributes'            => array(
					'per_pagina' => array(
						'type'    => 'integer',
						'default' => 12,
					),
					'kolommen'   => array(
						'type'    => 'integer',
						'default' => 3,
					),
					'paginering' => array(
						'type'    => 'boolean',
						'default' => true,
					),
					'align'      => array( 'type' => 'string' ),
				),
				'supports'              => array(
					'html'  => false,
					'align' => array( 'wide', 'full' ),
				),
				'editor_script_handles' => array( 'autoflow-lite-block' ),
				'style_handles'         => array( 'autoflow-lite' ),
				'render_callback'       => array( __CLASS__, 'render_block' ),
			)
		);
		add_shortcode( 'autoflow_voorraad', array( __CLASS__, 'render_shortcode' ) );
		self::register_template();
	}

	/**
	 * Page template for block themes, without author, category and comments. It can be changed in the site editor.
	 * Themes without the usual header and footer parts keep their own template.
	 */
	private static function register_template() {
		if ( ! function_exists( 'register_block_template' ) || ! wp_is_block_theme()
			|| ! file_exists( get_theme_file_path( 'parts/header.html' ) ) || ! file_exists( get_theme_file_path( 'parts/footer.html' ) ) ) {
			return;
		}
		register_block_template(
			'rdev-systems-autoconnect-lite//single-voertuigen',
			array(
				'title'       => __( 'Vehicle page', 'rdev-systems-autoconnect-lite' ),
				'description' => __( 'Shows one vehicle.', 'rdev-systems-autoconnect-lite' ),
				'content'     => '<!-- wp:template-part {"slug":"header"} /-->'
					. '<!-- wp:group {"tagName":"main","className":"' . ( AutoFlow_Lite_Settings::is_dark() ? 'autoflow-lite-dark autoflow-lite-page' : 'autoflow-lite-page' ) . '","style":{"spacing":{"padding":{"top":"2.5rem","bottom":"4rem"}}},"layout":{"type":"constrained"}} --><main class="wp-block-group ' . ( AutoFlow_Lite_Settings::is_dark() ? 'autoflow-lite-dark autoflow-lite-page' : 'autoflow-lite-page' ) . '" style="padding-top:2.5rem;padding-bottom:4rem">'
					. '<!-- wp:post-title {"level":1,"align":"wide"} /--><!-- wp:post-content {"align":"full","layout":{"type":"constrained"}} /-->'
					. '</main><!-- /wp:group --><!-- wp:template-part {"slug":"footer"} /-->',
			)
		);
	}

	/**
	 * Styles and gallery script on a vehicle page.
	 */
	public static function enqueue_vehicle_assets() {
		if ( is_singular( AutoFlow_Lite_Vehicle::POST_TYPE ) ) {
			wp_enqueue_style( 'autoflow-lite' );
			wp_enqueue_script( 'autoflow-lite-gallery' );
		}
	}

	/**
	 * Send visitors of the bare post type archive to the stock page, when there is one.
	 */
	public static function redirect_archive() {
		if ( is_post_type_archive( AutoFlow_Lite_Vehicle::POST_TYPE ) && ! is_feed() ) {
			$url = self::stock_url();
			if ( $url ) {
				wp_safe_redirect( $url );
				exit;
			}
		}
	}

	/**
	 * Address of the published stock page, or an empty string.
	 *
	 * @return string
	 */
	public static function stock_url() {
		$page = (int) get_option( 'autoflow_lite_stock_page' );
		return $page && 'publish' === get_post_status( $page ) ? (string) get_permalink( $page ) : '';
	}

	/**
	 * Block output.
	 *
	 * @param array<string, mixed> $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$html = self::stock( $attributes['per_pagina'], $attributes['kolommen'], $attributes['paginering'] );
		return '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>';
	}

	/**
	 * Shortcode output: [autoflow_voorraad per_pagina="12" kolommen="3" paginering="ja"].
	 *
	 * @param array<string, string>|string $atts Shortcode attributes.
	 * @return string
	 */
	public static function render_shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'per_pagina' => 12,
				'kolommen'   => 3,
				'paginering' => 'ja',
			),
			$atts,
			'autoflow_voorraad'
		);
		$pages = ! in_array( strtolower( trim( (string) $atts['paginering'] ) ), array( 'nee', 'no', 'false', 'off', '0', '' ), true );
		return self::stock( $atts['per_pagina'], $atts['kolommen'], $pages );
	}

	/**
	 * Stock overview.
	 *
	 * @param int  $per_page Vehicles per page.
	 * @param int  $columns  Columns.
	 * @param bool $pages    Show page numbers; without them only the newest vehicles are shown.
	 * @return string
	 */
	private static function stock( $per_page, $columns, $pages ) {
		wp_enqueue_style( 'autoflow-lite' );
		$per_page = min( 100, max( 1, (int) $per_page ) );
		$columns  = min( 4, max( 1, (int) $columns ) );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public page number, nothing is changed.
		$page  = $pages && isset( $_GET[ self::PAGE_VAR ] ) ? max( 1, absint( wp_unslash( $_GET[ self::PAGE_VAR ] ) ) ) : 1;
		$args  = array(
			'post_type'      => AutoFlow_Lite_Vehicle::POST_TYPE,
			'post_status'    => 'publish',
			'posts_per_page' => $per_page,
			'paged'          => $page,
			'no_found_rows'  => ! $pages,
		);
		$query = new WP_Query( $args );
		if ( ! $query->posts && $page > 1 ) {
			// This page does not exist any more, for example after vehicles were removed.
			$page          = 1;
			$args['paged'] = 1;
			$query         = new WP_Query( $args );
		}
		if ( ! $query->posts ) {
			return self::wrap( '<p class="autoflow-lite-empty">' . esc_html__( 'There are no vehicles for sale at the moment.', 'rdev-systems-autoconnect-lite' ) . '</p>' );
		}

		$html = '<div class="autoflow-lite-grid autoflow-lite-grid--' . $columns . '">';
		foreach ( $query->posts as $vehicle ) {
			$html .= self::card( $vehicle->ID );
		}
		$html .= '</div>';

		if ( ! $pages ) {
			return self::wrap( $html );
		}

		$links = paginate_links(
			array(
				'base'    => add_query_arg( self::PAGE_VAR, '%#%' ),
				'format'  => '',
				'current' => $page,
				'total'   => (int) $query->max_num_pages,
			)
		);
		if ( $links ) {
			$html .= '<nav class="autoflow-lite-pages" aria-label="' . esc_attr__( 'Pages', 'rdev-systems-autoconnect-lite' ) . '">' . wp_kses_post( $links ) . '</nav>';
		}
		return self::wrap( $html );
	}

	/**
	 * Dark background around the stock overview, when that style is chosen.
	 *
	 * @param string $html Stock overview.
	 * @return string
	 */
	private static function wrap( $html ) {
		return AutoFlow_Lite_Settings::is_dark() ? '<div class="autoflow-lite-dark autoflow-lite-stock"><div class="autoflow-lite-stock__inner">' . $html . '</div></div>' : $html;
	}

	/**
	 * Vehicle name; in the dark style the model gets the accent colour.
	 *
	 * @param int    $id    Vehicle ID.
	 * @param string $title Escaped title.
	 * @return string
	 */
	private static function accent( $id, $title ) {
		$model = esc_html( AutoFlow_Lite_Vehicle::get( $id, 'model' ) );
		$start = '' !== $model && AutoFlow_Lite_Settings::is_dark() ? strpos( $title, $model ) : false;
		return false === $start ? $title : substr_replace( $title, '<span class="autoflow-lite-accent">' . $model . '</span>', $start, strlen( $model ) );
	}

	/**
	 * Title block on the vehicle page, in the dark style.
	 *
	 * @param string $html Title block.
	 * @return string
	 */
	public static function vehicle_title( $html ) {
		$id = get_queried_object_id();
		if ( ! is_singular( AutoFlow_Lite_Vehicle::POST_TYPE ) || get_the_ID() !== $id || ! AutoFlow_Lite_Settings::is_dark() || ! preg_match( '#^(\s*<h1[^>]*>)([^<]+)(</h1>\s*)$#', $html, $parts ) ) {
			return $html;
		}
		return $parts[1] . self::accent( $id, $parts[2] ) . $parts[3];
	}

	/**
	 * Card in the stock overview.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	private static function card( $id ) {
		$dark   = AutoFlow_Lite_Settings::is_dark();
		$photos = AutoFlow_Lite_Vehicle::photos( $id );
		$photo  = $photos ? wp_get_attachment_image( $photos[0], 'medium_large', false, array( 'alt' => get_the_title( $id ) ) ) : '';
		$facts  = AutoFlow_Lite_Vehicle::specs( $id, array( 'bouwjaar', 'tellerstand', 'brandstof', 'transmissie' ) );

		$html  = '<article class="autoflow-lite-card"><a href="' . esc_url( get_permalink( $id ) ) . '">';
		$html .= '<div class="autoflow-lite-card__photo">' . $photo . self::badge( $id ) . '</div>';
		$html .= '<div class="autoflow-lite-card__body"><h3>' . self::accent( $id, esc_html( get_the_title( $id ) ) ) . '</h3>';
		if ( $facts ) {
			$html .= '<ul class="autoflow-lite-card__facts">';
			foreach ( $facts as $label => $value ) {
				$html .= '<li>' . ( $dark ? '<span class="autoflow-lite-label">' . esc_html( $label ) . '</span>' : '' ) . esc_html( $value ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '<p class="autoflow-lite-price">' . esc_html( AutoFlow_Lite_Vehicle::price( $id ) );
		if ( $dark ) {
			// The whole card is one link; this only looks like a button.
			$html .= '<span class="autoflow-lite-more" aria-hidden="true">' . esc_html__( 'View', 'rdev-systems-autoconnect-lite' ) . '</span>';
		}
		$html .= '</p>';
		return $html . '</div></a></article>';
	}

	/**
	 * Label for reserved and sold vehicles.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	private static function badge( $id ) {
		$status = AutoFlow_Lite_Vehicle::status( $id );
		if ( 'available' === $status ) {
			return '';
		}
		$statuses = AutoFlow_Lite_Vehicle::statuses();
		return '<span class="autoflow-lite-badge autoflow-lite-badge--' . esc_attr( $status ) . '">' . esc_html( $statuses[ $status ] ) . '</span>';
	}

	/**
	 * Put the vehicle details in the content of the vehicle page.
	 * AutoFlow Connect Pro also stores the description as post content; it is shown only once.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function vehicle_content( $content ) {
		$id = get_the_ID();
		if ( ! $id || AutoFlow_Lite_Vehicle::POST_TYPE !== get_post_type( $id ) || post_password_required( $id )
			|| ! is_singular( AutoFlow_Lite_Vehicle::POST_TYPE ) || get_queried_object_id() !== $id
			|| doing_action( 'wp_head' ) || doing_filter( 'get_the_excerpt' ) ) {
			return $content;
		}
		$duplicate = '' !== get_post_field( 'post_content', $id ) && '' !== AutoFlow_Lite_Vehicle::description( $id );
		return self::vehicle( $id ) . ( $duplicate ? '' : $content );
	}

	/**
	 * Themes often show the main photo themselves; the gallery already does that.
	 *
	 * @param string $html Photo HTML.
	 * @param int    $id   Post ID.
	 * @return string
	 */
	public static function hide_theme_photo( $html, $id ) {
		return is_singular( AutoFlow_Lite_Vehicle::POST_TYPE ) && get_queried_object_id() === (int) $id ? '' : $html;
	}

	/**
	 * Vehicle details.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	private static function vehicle( $id ) {
		$html = '<div class="autoflow-lite-vehicle' . ( wp_is_block_theme() ? ' alignwide' : '' ) . ( AutoFlow_Lite_Settings::is_dark() ? ' autoflow-lite-dark' : '' ) . '">';

		// The photos come first: that is what a visitor wants to see.
		$main = self::gallery( $id ) . '<div class="autoflow-lite-head">';

		$version = AutoFlow_Lite_Vehicle::get( $id, 'type' );
		$title   = html_entity_decode( (string) get_post_field( 'post_title', $id, 'raw' ), ENT_QUOTES, 'UTF-8' );
		if ( '' !== $version && false === strpos( $title, html_entity_decode( $version, ENT_QUOTES, 'UTF-8' ) ) ) {
			$main .= '<p class="autoflow-lite-version">' . esc_html( $version ) . '</p>';
		}
		if ( (float) AutoFlow_Lite_Vehicle::get( $id, 'verkoopprijs_particulier' ) > 0 ) {
			$main .= '<p class="autoflow-lite-label">' . esc_html__( 'Asking price', 'rdev-systems-autoconnect-lite' ) . '</p>';
		}
		$main .= '<p class="autoflow-lite-price">' . esc_html( AutoFlow_Lite_Vehicle::price( $id ) ) . '</p></div>';

		$facts = AutoFlow_Lite_Vehicle::specs( $id, array( 'bouwjaar', 'tellerstand', 'brandstof', 'transmissie', 'vermogen_motor_pk' ) );
		if ( $facts ) {
			$main .= '<ul class="autoflow-lite-facts">';
			foreach ( $facts as $label => $value ) {
				$main .= '<li><span class="autoflow-lite-label">' . esc_html( $label ) . '</span><strong>' . esc_html( $value ) . '</strong></li>';
			}
			$main .= '</ul>';
		}

		$description = AutoFlow_Lite_Vehicle::description( $id );
		if ( '' !== $description ) {
			$main .= '<div class="autoflow-lite-panel autoflow-lite-description"><h2>' . esc_html__( 'Description', 'rdev-systems-autoconnect-lite' ) . '</h2>' . wpautop( esc_html( $description ) ) . '</div>';
		}

		// Only what the tiles above do not show yet.
		$side  = '';
		$specs = AutoFlow_Lite_Vehicle::specs( $id, array( 'carrosserie', 'basiskleur', 'aantal_deuren' ) );
		if ( $specs ) {
			$side .= '<h2>' . esc_html__( 'Key facts', 'rdev-systems-autoconnect-lite' ) . '</h2><dl class="autoflow-lite-specs">';
			foreach ( $specs as $label => $value ) {
				$side .= '<div><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
			}
			$side .= '</dl>';
		}
		$side .= self::contact( $id );

		$html .= '<div class="autoflow-lite-layout' . ( '' !== $main && '' !== $side ? ' autoflow-lite-layout--two' : '' ) . '">';
		if ( '' !== $main ) {
			$html .= '<div class="autoflow-lite-main">' . $main . '</div>';
		}
		if ( '' !== $side ) {
			$html .= '<div class="autoflow-lite-side"><div class="autoflow-lite-panel">' . $side . '</div></div>';
		}
		$html .= '</div>';

		$stock = self::stock_url();
		if ( $stock ) {
			$html .= '<p class="autoflow-lite-back"><a href="' . esc_url( $stock ) . '">&larr; ' . esc_html__( 'Back to all vehicles', 'rdev-systems-autoconnect-lite' ) . '</a></p>';
		}
		return $html . '</div>';
	}

	/**
	 * Photos of a vehicle.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	private static function gallery( $id ) {
		$photos = AutoFlow_Lite_Vehicle::photos( $id );
		if ( ! $photos ) {
			return '';
		}
		$title = get_the_title( $id );
		$html  = '<div class="autoflow-lite-gallery"><div class="autoflow-lite-gallery__main">';
		$html .= wp_get_attachment_image(
			$photos[0],
			'large',
			false,
			array(
				'alt'           => $title,
				'loading'       => 'eager',
				'fetchpriority' => 'high',
			)
		);
		$html .= self::badge( $id );
		if ( count( $photos ) > 1 ) {
			// The buttons only work with JavaScript, which makes them visible.
			$html .= '<button type="button" class="autoflow-lite-nav autoflow-lite-nav--prev" data-step="-1" hidden aria-label="' . esc_attr__( 'Previous photo', 'rdev-systems-autoconnect-lite' ) . '">&lsaquo;</button>';
			$html .= '<button type="button" class="autoflow-lite-nav autoflow-lite-nav--next" data-step="1" hidden aria-label="' . esc_attr__( 'Next photo', 'rdev-systems-autoconnect-lite' ) . '">&rsaquo;</button>';
			$html .= '<span class="autoflow-lite-counter">1 / ' . count( $photos ) . '</span>';
		}
		$html .= '</div>';
		if ( count( $photos ) > 1 ) {
			$html .= '<div class="autoflow-lite-gallery__thumbs">';
			foreach ( $photos as $index => $photo ) {
				/* translators: 1: vehicle name, 2: photo number. */
				$alt   = sprintf( __( '%1$s, photo %2$d', 'rdev-systems-autoconnect-lite' ), $title, $index + 1 );
				$html .= '<a href="' . esc_url( (string) wp_get_attachment_image_url( $photo, 'large' ) ) . '">' . wp_get_attachment_image( $photo, 'thumbnail', false, array( 'alt' => $alt ) ) . '</a>';
			}
			$html .= '</div>';
		}
		return $html . '</div>';
	}

	/**
	 * Call and e-mail buttons; not for sold vehicles.
	 *
	 * @param int $id Vehicle ID.
	 * @return string
	 */
	private static function contact( $id ) {
		$settings = AutoFlow_Lite_Settings::get();
		$html     = '';
		// Block themes style these buttons; in a classic theme the link colour could make them unreadable.
		$button = 'wp-element-button' . ( wp_is_block_theme() ? '' : ' autoflow-lite-button' );
		if ( 'sold' === AutoFlow_Lite_Vehicle::status( $id ) ) {
			return $html;
		}
		if ( '' !== $settings['phone'] ) {
			$html .= '<a class="' . $button . '" href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $settings['phone'] ) ) . '">'
				/* translators: %s: phone number. */
				. esc_html( sprintf( __( 'Call %s', 'rdev-systems-autoconnect-lite' ), $settings['phone'] ) ) . '</a>';
		}
		if ( '' !== $settings['email'] ) {
			$html .= '<a class="' . $button . ' autoflow-lite-button--second" href="' . esc_url( 'mailto:' . $settings['email'] . '?subject=' . rawurlencode( html_entity_decode( get_the_title( $id ), ENT_QUOTES, 'UTF-8' ) ) ) . '">'
				. esc_html__( 'Send an e-mail', 'rdev-systems-autoconnect-lite' ) . '</a>';
		}
		return $html ? '<div class="autoflow-lite-contact">' . $html . '</div>' : '';
	}
}
