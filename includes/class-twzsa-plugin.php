<?php
/**
 * Plugin bootstrap: loads modules, defaults, activation.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class TWZSA_Plugin {

	/**
	 * Single instance.
	 *
	 * @var TWZSA_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Requirement problems found when loading.
	 *
	 * @var string[]
	 */
	private $problems = array();

	/**
	 * Get the instance.
	 *
	 * @return TWZSA_Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'plugins_loaded', array( $this, 'init' ) );
	}

	/**
	 * Names of the actions an AI assistant can be allowed to run.
	 *
	 * @return array Action key => whether it changes data.
	 */
	public static function action_keys() {
		return array(
			'duplicate_order' => true,
			'add_tracking'    => true,
			'adjust_stock'    => true,
			'create_coupon'   => true,
			'low_stock'       => false,
			'sales_summary'   => false,
		);
	}

	/**
	 * Default settings. Every AI action starts switched off.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'mod_order_tools'     => 1,
			'mod_tracking'        => 1,
			'modes'               => array_fill_keys( array_keys( self::action_keys() ), 'off' ),
			'max_coupon_percent'  => 20,
			'max_coupon_days'     => 30,
			'max_stock_change'    => 500,
			'log_days'            => 90,
			'delete_on_uninstall' => 0,
		);
	}

	/**
	 * Get settings merged with defaults.
	 *
	 * @return array
	 */
	public static function settings() {
		$saved = get_option( 'twzsa_settings', array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}
		$settings          = wp_parse_args( $saved, self::defaults() );
		$settings['modes'] = wp_parse_args( is_array( $settings['modes'] ) ? $settings['modes'] : array(), self::defaults()['modes'] );
		return $settings;
	}

	/**
	 * Is a simple module switch on?
	 *
	 * @param string $key Setting key, e.g. mod_tracking.
	 * @return bool
	 */
	public static function enabled( $key ) {
		$settings = self::settings();
		return ! empty( $settings[ $key ] );
	}

	/**
	 * Mode of an AI action: off, auto or approval.
	 *
	 * @param string $action Action key.
	 * @return string
	 */
	public static function mode( $action ) {
		$settings = self::settings();
		$mode     = isset( $settings['modes'][ $action ] ) ? $settings['modes'][ $action ] : 'off';
		return in_array( $mode, array( 'off', 'auto', 'approval' ), true ) ? $mode : 'off';
	}

	/**
	 * Problems that stop the plugin from running, checked before anything is used.
	 *
	 * @param bool $check_woocommerce Also check WooCommerce. Skipped during activation,
	 *                                because WordPress handles the "Requires Plugins" header itself.
	 * @return string[] Human readable problems. Empty when everything is fine.
	 */
	public static function requirement_problems( $check_woocommerce = true ) {
		global $wp_version;
		$problems = array();

		if ( version_compare( PHP_VERSION, TWZSA_MIN_PHP, '<' ) ) {
			/* translators: 1: required PHP version, 2: current PHP version. */
			$problems[] = sprintf( __( 'Trust Web Zone Store Actions needs PHP %1$s or newer. This site runs PHP %2$s.', 'trust-web-zone-store-actions-for-woocommerce' ), TWZSA_MIN_PHP, PHP_VERSION );
		}
		if ( version_compare( $wp_version, TWZSA_MIN_WP, '<' ) ) {
			/* translators: 1: required WordPress version, 2: current WordPress version. */
			$problems[] = sprintf( __( 'Trust Web Zone Store Actions needs WordPress %1$s or newer. This site runs WordPress %2$s.', 'trust-web-zone-store-actions-for-woocommerce' ), TWZSA_MIN_WP, $wp_version );
		}
		if ( $check_woocommerce ) {
			if ( ! class_exists( 'WooCommerce' ) ) {
				$problems[] = __( 'Trust Web Zone Store Actions needs WooCommerce to be installed and active.', 'trust-web-zone-store-actions-for-woocommerce' );
			} elseif ( defined( 'WC_VERSION' ) && version_compare( WC_VERSION, TWZSA_MIN_WC, '<' ) ) {
				/* translators: 1: required WooCommerce version, 2: current WooCommerce version. */
				$problems[] = sprintf( __( 'Trust Web Zone Store Actions needs WooCommerce %1$s or newer. This site runs WooCommerce %2$s.', 'trust-web-zone-store-actions-for-woocommerce' ), TWZSA_MIN_WC, WC_VERSION );
			}
		}
		return $problems;
	}

	/**
	 * Load the plugin once WooCommerce is available.
	 */
	public function init() {
		$problems = self::requirement_problems();
		if ( $problems ) {
			$this->problems = $problems;
			add_action( 'admin_notices', array( $this, 'requirements_notice' ) );
			return;
		}

		require_once TWZSA_DIR . 'includes/class-twzsa-log.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-actions.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-abilities.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-settings.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-admin.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-order-tools.php';
		require_once TWZSA_DIR . 'includes/class-twzsa-tracking.php';

		TWZSA_Log::init();
		TWZSA_Abilities::init();
		TWZSA_Settings::init();
		TWZSA_Admin::init();

		if ( self::enabled( 'mod_order_tools' ) ) {
			TWZSA_Order_Tools::init();
		}
		TWZSA_Tracking::init();

		// Table setup and the cleanup schedule run in the admin only, never on front-end visits.
		add_action( 'admin_init', array( __CLASS__, 'maybe_setup' ) );
	}

	/**
	 * Create or update the table and the cleanup schedule when needed.
	 *
	 * Also covers sites where the activation hook did not run, such as
	 * network activation on multisite or a plugin copied in by hand.
	 */
	public static function maybe_setup() {
		// If the table could not be created, try again at most once an hour instead of on every page.
		if ( get_option( 'twzsa_db_version' ) !== TWZSA_VERSION && ! get_transient( 'twzsa_setup_tried' ) ) {
			set_transient( 'twzsa_setup_tried', 1, HOUR_IN_SECONDS );
			self::setup();
		}
		if ( ! wp_next_scheduled( 'twzsa_purge_log' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'twzsa_purge_log' );
		}
	}

	/**
	 * Save default settings and create the table. Prints nothing and contacts no external server.
	 */
	public static function setup() {
		if ( false === get_option( 'twzsa_settings' ) ) {
			add_option( 'twzsa_settings', self::defaults() );
		}
		require_once TWZSA_DIR . 'includes/class-twzsa-log.php';
		if ( TWZSA_Log::create_table() ) {
			update_option( 'twzsa_db_version', TWZSA_VERSION );
		}
	}

	/**
	 * Admin notice for anything the plugin needs but is missing. Shown on the Plugins screen only.
	 */
	public function requirements_notice() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		foreach ( $this->problems as $problem ) {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $problem ) . '</p></div>';
		}
	}

	/**
	 * Activation. Kept small: it checks the requirements, saves default
	 * settings and creates the table. Nothing is printed, nothing is sent
	 * anywhere, and there is no redirect.
	 */
	public static function activate() {
		$problems = self::requirement_problems( false );
		if ( $problems ) {
			deactivate_plugins( plugin_basename( TWZSA_FILE ) );
			wp_die(
				esc_html( implode( ' ', $problems ) ),
				esc_html__( 'Plugin could not be activated', 'trust-web-zone-store-actions-for-woocommerce' ),
				array( 'back_link' => true )
			);
		}

		self::setup();
		if ( ! wp_next_scheduled( 'twzsa_purge_log' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'twzsa_purge_log' );
		}
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( 'twzsa_purge_log' );
	}
}
