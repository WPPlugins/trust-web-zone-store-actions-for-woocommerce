<?php
/**
 * Registers the enabled actions with the WordPress Abilities API (WordPress 6.9+),
 * so MCP-compatible AI clients can discover them.
 *
 * Nothing is registered for an action the owner has left switched off.
 * On older WordPress versions this class does nothing.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Abilities.
 */
class TWZSA_Abilities {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
		add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ) );
	}

	/**
	 * Is the Abilities API available?
	 *
	 * @return bool
	 */
	public static function available() {
		return function_exists( 'wp_register_ability' );
	}

	/**
	 * Register the category.
	 */
	public static function register_category() {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			'twz-store-actions',
			array(
				'label'       => __( 'Trust Web Zone store actions', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Guarded WooCommerce store actions with limits, approval and an activity log.', 'trust-web-zone-store-actions-for-woocommerce' ),
			)
		);
	}

	/**
	 * Register one ability per enabled action.
	 */
	public static function register_abilities() {
		if ( ! self::available() ) {
			return;
		}

		foreach ( TWZSA_Actions::definitions() as $key => $def ) {
			if ( 'off' === TWZSA_Plugin::mode( $key ) ) {
				continue;
			}

			$action = $key;
			wp_register_ability(
				'twz-store-actions/' . str_replace( '_', '-', $key ),
				array(
					'label'               => $def['label'],
					'description'         => $def['description'],
					'category'            => 'twz-store-actions',
					'input_schema'        => $def['schema'],
					'output_schema'       => array( 'type' => 'object' ),
					'execute_callback'    => static function ( $input = null ) use ( $action ) {
						return TWZSA_Actions::run( $action, $input );
					},
					'permission_callback' => static function () {
						return current_user_can( 'manage_woocommerce' );
					},
					'meta'                => array(
						'show_in_rest' => true,
						'mcp'          => array( 'public' => true ),
						'annotations'  => array(
							'readonly'    => (bool) $def['readonly'],
							'destructive' => false,
							'idempotent'  => (bool) $def['readonly'],
						),
					),
				)
			);
		}
	}
}
