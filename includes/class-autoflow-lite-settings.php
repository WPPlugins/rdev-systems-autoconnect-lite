<?php
/**
 * Settings page.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Contact details and the stock page.
 */
class AutoFlow_Lite_Settings {

	const OPTION = 'autoflow_lite_settings';
	const PAGE   = 'autoflow-lite-settings';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_post_autoflow_lite_create_page', array( __CLASS__, 'create_page' ) );
	}

	/**
	 * Saved settings.
	 *
	 * @return array{phone: string, email: string, style: string}
	 */
	public static function get() {
		$settings = get_option( self::OPTION, array() );
		return array_merge(
			array(
				'phone' => '',
				'email' => '',
				'style' => 'theme',
			),
			is_array( $settings ) ? $settings : array()
		);
	}

	/**
	 * Is the dark style chosen?
	 *
	 * @return bool
	 */
	public static function is_dark() {
		$settings = self::get();
		return 'dark' === $settings['style'];
	}

	/**
	 * Menu item under Vehicles.
	 */
	public static function menu() {
		add_submenu_page( 'edit.php?post_type=voertuigen', __( 'Settings', 'rdev-systems-autoconnect-lite' ), __( 'Settings', 'rdev-systems-autoconnect-lite' ), 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Address of the settings page.
	 *
	 * @return string
	 */
	public static function url() {
		return admin_url( 'edit.php?post_type=voertuigen&page=' . self::PAGE );
	}

	/**
	 * Register the setting.
	 */
	public static function register() {
		register_setting(
			self::PAGE,
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
			)
		);
	}

	/**
	 * Clean the submitted settings.
	 *
	 * @param mixed $input Submitted value.
	 * @return array{phone: string, email: string, style: string}
	 */
	public static function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		return array(
			'phone' => isset( $input['phone'] ) ? sanitize_text_field( $input['phone'] ) : '',
			'email' => isset( $input['email'] ) ? sanitize_email( $input['email'] ) : '',
			'style' => isset( $input['style'] ) && 'dark' === $input['style'] ? 'dark' : 'theme',
		);
	}

	/**
	 * Create the stock page.
	 */
	public static function create_page() {
		check_admin_referer( 'autoflow_lite_create_page' );
		if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'publish_pages' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'rdev-systems-autoconnect-lite' ) );
		}
		if ( ! AutoFlow_Lite_Frontend::stock_url() ) {
			$align = self::is_dark() ? 'full' : 'wide';
			$page = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_status'  => 'publish',
					'post_title'   => __( 'Our cars', 'rdev-systems-autoconnect-lite' ),
					'post_content' => wp_is_block_theme() ? '<!-- wp:autoflow/voorraad {"align":"' . $align . '"} /-->' : '<!-- wp:autoflow/voorraad /-->',
				)
			);
			if ( $page ) {
				update_option( 'autoflow_lite_stock_page', $page );
			}
		}
		wp_safe_redirect( self::url() );
		exit;
	}

	/**
	 * Show the page.
	 */
	public static function render() {
		$settings = self::get();
		$stock    = AutoFlow_Lite_Frontend::stock_url();
		?>
		<div class="wrap autoflow-lite-settings">
			<h1><?php esc_html_e( 'Settings', 'rdev-systems-autoconnect-lite' ); ?></h1>
			<?php settings_errors(); ?>
			<div class="autoflow-lite-panel">
			<h2><?php esc_html_e( 'Stock page', 'rdev-systems-autoconnect-lite' ); ?></h2>
			<?php if ( $stock ) : ?>
				<p><?php esc_html_e( 'Your stock page is ready. Add it to your menu so visitors can find it.', 'rdev-systems-autoconnect-lite' ); ?></p>
				<p>
					<a class="button" href="<?php echo esc_url( $stock ); ?>"><?php esc_html_e( 'View page', 'rdev-systems-autoconnect-lite' ); ?></a>
					<a class="button" href="<?php echo esc_url( (string) get_edit_post_link( (int) get_option( 'autoflow_lite_stock_page' ) ) ); ?>"><?php esc_html_e( 'Edit page', 'rdev-systems-autoconnect-lite' ); ?></a>
				</p>
			<?php else : ?>
				<p><?php esc_html_e( 'Create a page that shows all your vehicles. The page is published right away.', 'rdev-systems-autoconnect-lite' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="autoflow_lite_create_page">
					<?php wp_nonce_field( 'autoflow_lite_create_page' ); ?>
					<?php submit_button( __( 'Create stock page', 'rdev-systems-autoconnect-lite' ), 'secondary', 'submit', false ); ?>
				</form>
			<?php endif; ?>
			<p class="description">
				<?php
				printf(
					/* translators: %s: shortcode. */
					esc_html__( 'You can also use the "Vehicle stock" block or the shortcode %s on any page.', 'rdev-systems-autoconnect-lite' ),
					'<code>[autoflow_voorraad]</code>'
				);
				?>
			</p>

			</div>
			<form method="post" action="options.php">
			<?php settings_fields( self::PAGE ); ?>
			<div class="autoflow-lite-panel">
			<h2 id="autoflow-lite-style-title"><?php esc_html_e( 'Style on the website', 'rdev-systems-autoconnect-lite' ); ?></h2>
			<div class="autoflow-lite-styles" role="radiogroup" aria-labelledby="autoflow-lite-style-title">
				<?php
				$styles = array(
					'theme' => array( __( 'Follow the theme', 'rdev-systems-autoconnect-lite' ), __( 'Uses the colours and fonts of your theme.', 'rdev-systems-autoconnect-lite' ) ),
					'dark'  => array( __( 'Dark', 'rdev-systems-autoconnect-lite' ), __( 'Dark background with orange accents, whatever your theme looks like.', 'rdev-systems-autoconnect-lite' ) ),
				);
				foreach ( $styles as $value => $text ) :
					?>
					<label class="autoflow-lite-style">
						<input type="radio" name="<?php echo esc_attr( self::OPTION ); ?>[style]" value="<?php echo esc_attr( $value ); ?>" <?php checked( self::is_dark() ? 'dark' : 'theme', $value ); ?>>
						<span class="autoflow-lite-style__sample autoflow-lite-style__sample--<?php echo esc_attr( $value ); ?>" aria-hidden="true"><i></i><i></i><i></i></span>
						<span><strong><?php echo esc_html( $text[0] ); ?></strong><br><?php echo esc_html( $text[1] ); ?></span>
					</label>
				<?php endforeach; ?>
			</div>
			</div>
			<div class="autoflow-lite-panel">
			<h2><?php esc_html_e( 'Contact buttons', 'rdev-systems-autoconnect-lite' ); ?></h2>
			<p><?php esc_html_e( 'These buttons are shown on every vehicle that is not sold. Leave a field empty to hide the button.', 'rdev-systems-autoconnect-lite' ); ?></p>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="autoflow-lite-phone"><?php esc_html_e( 'Phone number', 'rdev-systems-autoconnect-lite' ); ?></label></th>
						<td><input type="tel" class="regular-text" id="autoflow-lite-phone" name="<?php echo esc_attr( self::OPTION ); ?>[phone]" value="<?php echo esc_attr( $settings['phone'] ); ?>"></td>
					</tr>
					<tr>
						<th scope="row"><label for="autoflow-lite-email"><?php esc_html_e( 'E-mail address', 'rdev-systems-autoconnect-lite' ); ?></label></th>
						<td><input type="email" class="regular-text" id="autoflow-lite-email" name="<?php echo esc_attr( self::OPTION ); ?>[email]" value="<?php echo esc_attr( $settings['email'] ); ?>"></td>
					</tr>
				</table>
			</div>
			<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}
