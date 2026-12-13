<?php
/**
 * Plugin Name:       Trust Web Zone Store Actions for WooCommerce
 * Description:       Safe store operations for WooCommerce. Duplicate orders, add shipment tracking, and let AI assistants run a few store tasks with limits, an approval queue and an activity log.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * WC requires at least: 8.2
 * WC tested up to:  11.3
 * Author:            Moniruzzaman Monir
 * Author URI:        https://trustwebzone.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       trust-web-zone-store-actions-for-woocommerce
 * Domain Path:       /languages
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

define( 'TWZSA_VERSION', '1.0.0' );
define( 'TWZSA_FILE', __FILE__ );
define( 'TWZSA_DIR', plugin_dir_path( __FILE__ ) );
define( 'TWZSA_MIN_PHP', '7.4' );
define( 'TWZSA_MIN_WP', '6.2' );
define( 'TWZSA_MIN_WC', '8.2' );

require_once TWZSA_DIR . 'includes/class-twzsa-plugin.php';

register_activation_hook( __FILE__, array( 'TWZSA_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'TWZSA_Plugin', 'deactivate' ) );

// Declare compatibility with High-Performance Order Storage (custom order tables).
add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', TWZSA_FILE, true );
		}
	}
);

TWZSA_Plugin::instance();
