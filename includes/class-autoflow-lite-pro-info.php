<?php
/**
 * Information about AutoFlow Connect Pro. Only on the vehicle screens in the admin, never on the website.
 *
 * @package RdeVSystemsAutoConnectLite
 */

defined( 'ABSPATH' ) || exit;

/**
 * Comparison page, one dismissible notice and a box on the edit screen.
 */
class AutoFlow_Lite_Pro_Info {

	const PAGE = 'autoflow-lite-pro';
	const META = 'autoflow_lite_pro_notice_dismissed';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 20 );
		add_action( 'admin_notices', array( __CLASS__, 'notice' ) );
		add_action( 'admin_post_autoflow_lite_dismiss', array( __CLASS__, 'dismiss' ) );
		add_action( 'add_meta_boxes_voertuigen', array( __CLASS__, 'add_box' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( AUTOFLOW_LITE_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Address of the comparison page.
	 *
	 * @return string
	 */
	private static function url() {
		return admin_url( 'edit.php?post_type=voertuigen&page=' . self::PAGE );
	}

	/**
	 * Menu item under Vehicles.
	 */
	public static function menu() {
		add_submenu_page( 'edit.php?post_type=voertuigen', __( 'Lite and Pro', 'rdev-systems-autoconnect-lite' ), __( 'Lite and Pro', 'rdev-systems-autoconnect-lite' ), 'edit_posts', self::PAGE, array( __CLASS__, 'render' ) );
	}

	/**
	 * Links on the plugins screen.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( AutoFlow_Lite_Settings::url() ) . '">' . esc_html__( 'Settings', 'rdev-systems-autoconnect-lite' ) . '</a>' );
		$links[] = '<a href="' . esc_url( self::url() ) . '"><strong>' . esc_html__( 'Discover Pro', 'rdev-systems-autoconnect-lite' ) . '</strong></a>';
		return $links;
	}

	/**
	 * One notice above the vehicle list, until the user dismisses it.
	 */
	public static function notice() {
		$screen = get_current_screen();
		if ( ! $screen || 'edit-voertuigen' !== $screen->id || get_user_meta( get_current_user_id(), self::META, true ) ) {
			return;
		}
		$count = (int) wp_count_posts( AutoFlow_Lite_Vehicle::POST_TYPE )->publish;
		if ( $count >= 5 ) {
			/* translators: %s: number of vehicles. */
			$title = sprintf( _n( 'You keep %s vehicle up to date by hand', 'You keep %s vehicles up to date by hand', $count, 'rdev-systems-autoconnect-lite' ), number_format_i18n( $count ) );
		} else {
			$title = __( 'Is your stock already in a stock system, such as VWE or Mobilox?', 'rdev-systems-autoconnect-lite' );
		}
		$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=autoflow_lite_dismiss' ), 'autoflow_lite_dismiss' );
		?>
		<div class="notice notice-info autoflow-lite-notice">
			<p><strong><?php echo esc_html( $title ); ?></strong><br>
			<?php esc_html_e( 'AutoFlow Connect Pro gets vehicles, prices and photos from your stock system and removes sold cars. The vehicles you added here stay.', 'rdev-systems-autoconnect-lite' ); ?></p>
			<p>
				<a class="button button-primary" href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'See what Pro does', 'rdev-systems-autoconnect-lite' ); ?></a>
				<a class="button-link" href="<?php echo esc_url( $dismiss ); ?>"><?php esc_html_e( 'Do not show again', 'rdev-systems-autoconnect-lite' ); ?></a>
			</p>
		</div>
		<?php
	}

	/**
	 * Remember that this user dismissed the notice.
	 */
	public static function dismiss() {
		check_admin_referer( 'autoflow_lite_dismiss' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'rdev-systems-autoconnect-lite' ) );
		}
		update_user_meta( get_current_user_id(), self::META, 1 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=voertuigen' ) );
		exit;
	}

	/**
	 * Small box beside the vehicle details.
	 */
	public static function add_box() {
		add_meta_box( 'autoflow-lite-pro', __( 'Less typing with Pro', 'rdev-systems-autoconnect-lite' ), array( __CLASS__, 'render_box' ), AutoFlow_Lite_Vehicle::POST_TYPE, 'side', 'low' );
	}

	/**
	 * Content of the box.
	 */
	public static function render_box() {
		?>
		<ul class="autoflow-lite-ticks">
			<li><?php esc_html_e( 'Fill in the details by Dutch licence plate', 'rdev-systems-autoconnect-lite' ); ?></li>
			<li><?php esc_html_e( 'Get vehicles and photos from your stock system', 'rdev-systems-autoconnect-lite' ); ?></li>
			<li><?php esc_html_e( 'Remove sold cars automatically', 'rdev-systems-autoconnect-lite' ); ?></li>
		</ul>
		<p><a href="<?php echo esc_url( self::url() ); ?>"><?php esc_html_e( 'Compare Lite and Pro', 'rdev-systems-autoconnect-lite' ); ?></a></p>
		<?php
	}

	/**
	 * Rows of the comparison: feature, Lite, Pro.
	 *
	 * @return array<int, array{0: string, 1: string, 2: string}>
	 */
	private static function rows() {
		$yes = __( 'Yes', 'rdev-systems-autoconnect-lite' );
		return array(
			array( __( 'Number of vehicles', 'rdev-systems-autoconnect-lite' ), __( 'Unlimited', 'rdev-systems-autoconnect-lite' ), __( 'Unlimited', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Adding vehicles', 'rdev-systems-autoconnect-lite' ), __( 'By hand', 'rdev-systems-autoconnect-lite' ), __( 'Automatically from your stock system, or by hand', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Price changes and sold cars', 'rdev-systems-autoconnect-lite' ), __( 'By hand', 'rdev-systems-autoconnect-lite' ), __( 'Automatically', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Photos', 'rdev-systems-autoconnect-lite' ), __( 'Upload yourself', 'rdev-systems-autoconnect-lite' ), __( 'Imported with the vehicle', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Details by Dutch licence plate (RDW)', 'rdev-systems-autoconnect-lite' ), '', $yes ),
			array( __( 'Stock overview', 'rdev-systems-autoconnect-lite' ), __( 'Overview with pages', 'rdev-systems-autoconnect-lite' ), __( 'With search, live filters and sorting', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Vehicle page', 'rdev-systems-autoconnect-lite' ), __( 'Fixed layout', 'rdev-systems-autoconnect-lite' ), __( 'Your own design with blocks, Elementor or PHP', 'rdev-systems-autoconnect-lite' ) ),
			array( __( 'Pages per make or model for Google', 'rdev-systems-autoconnect-lite' ), '', $yes ),
			array( __( 'Compare vehicles', 'rdev-systems-autoconnect-lite' ), '', $yes ),
			array( __( 'Lease amount per month', 'rdev-systems-autoconnect-lite' ), '', $yes ),
			array( __( 'WooCommerce', 'rdev-systems-autoconnect-lite' ), '', $yes ),
		);
	}

	/**
	 * Comparison page.
	 */
	public static function render() {
		?>
		<div class="wrap autoflow-lite-pro">
			<h1><?php esc_html_e( 'Your stock online, without the typing', 'rdev-systems-autoconnect-lite' ); ?></h1>
			<p class="autoflow-lite-intro"><?php esc_html_e( 'With Lite you add every car yourself. AutoFlow Connect Pro connects your website to your stock system through doorlinkenvoorraad.nl or Hexon. Add a car there, and it appears on your website.', 'rdev-systems-autoconnect-lite' ); ?></p>
			<p>
				<a class="button button-primary button-hero" href="<?php echo esc_url( 'https://autoflowconnect.nl/gratis-demo-autoflow-connect/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Try Pro for free', 'rdev-systems-autoconnect-lite' ); ?></a>
				<a class="button button-hero" href="<?php echo esc_url( 'https://autoflowconnect.nl/licenties/' ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View prices', 'rdev-systems-autoconnect-lite' ); ?></a>
			</p>
			<table class="widefat striped">
				<thead><tr>
					<th scope="col"><?php esc_html_e( 'What you can do', 'rdev-systems-autoconnect-lite' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Lite', 'rdev-systems-autoconnect-lite' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Pro', 'rdev-systems-autoconnect-lite' ); ?></th>
				</tr></thead>
				<tbody>
				<?php foreach ( self::rows() as $row ) : ?>
					<tr>
						<th scope="row"><?php echo esc_html( $row[0] ); ?></th>
						<td><?php echo '' === $row[1] ? '&ndash;' : esc_html( $row[1] ); ?></td>
						<td><strong><?php echo esc_html( $row[2] ); ?></strong></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<h2><?php esc_html_e( 'Your vehicles stay', 'rdev-systems-autoconnect-lite' ); ?></h2>
			<p><?php esc_html_e( 'Pro uses the same vehicles, photos and page addresses. Install Pro and it takes over from Lite.', 'rdev-systems-autoconnect-lite' ); ?></p>
			<p class="description"><?php esc_html_e( 'AutoFlow Connect Pro is a separate, paid plugin. Your stock supplier may charge for the connection to your own website.', 'rdev-systems-autoconnect-lite' ); ?></p>
		</div>
		<?php
	}
}
