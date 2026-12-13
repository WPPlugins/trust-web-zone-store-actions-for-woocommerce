<?php
/**
 * Order screen tools: duplicate an order from the order screen or in bulk.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Order tools.
 */
class TWZSA_Order_Tools {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_filter( 'woocommerce_order_actions', array( __CLASS__, 'order_actions' ) );
		add_action( 'woocommerce_order_action_twzsa_duplicate_order', array( __CLASS__, 'handle_order_action' ) );

		// Bulk actions: HPOS list screen and the classic list screen.
		add_filter( 'bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-woocommerce_page_wc-orders', array( __CLASS__, 'handle_bulk' ), 10, 3 );
		add_filter( 'bulk_actions-edit-shop_order', array( __CLASS__, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-shop_order', array( __CLASS__, 'handle_bulk' ), 10, 3 );

		add_action( 'admin_notices', array( __CLASS__, 'bulk_notice' ) );
		add_filter( 'removable_query_args', array( __CLASS__, 'removable_query_args' ) );
	}

	/**
	 * Remove the result flag from the address bar so the notice does not come back on refresh.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	public static function removable_query_args( $args ) {
		$args[] = 'twzsa_duplicated';
		return $args;
	}

	/**
	 * Add to the "Order actions" dropdown.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public static function order_actions( $actions ) {
		$actions['twzsa_duplicate_order'] = __( 'Duplicate this order', 'trust-web-zone-store-actions-for-woocommerce' );
		return $actions;
	}

	/**
	 * Handle the single order action.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function handle_order_action( $order ) {
		if ( ! $order instanceof WC_Order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$result = self::duplicate_and_log( $order->get_id() );
		if ( is_wp_error( $result ) ) {
			/* translators: %s: error message. */
			$order->add_order_note( sprintf( __( 'Duplicate failed: %s', 'trust-web-zone-store-actions-for-woocommerce' ), $result->get_error_message() ) );
		}
	}

	/**
	 * Add the bulk action.
	 *
	 * @param array $actions Bulk actions.
	 * @return array
	 */
	public static function bulk_actions( $actions ) {
		$actions['twzsa_duplicate'] = __( 'Duplicate orders', 'trust-web-zone-store-actions-for-woocommerce' );
		return $actions;
	}

	/**
	 * Handle the bulk action. WordPress has already checked the list table nonce.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Chosen action.
	 * @param array  $ids      Selected ids.
	 * @return string
	 */
	public static function handle_bulk( $redirect, $action, $ids ) {
		if ( 'twzsa_duplicate' !== $action || ! current_user_can( 'edit_shop_orders' ) ) {
			return $redirect;
		}
		$count = 0;
		foreach ( array_slice( array_map( 'absint', (array) $ids ), 0, 50 ) as $id ) {
			if ( ! is_wp_error( self::duplicate_and_log( $id ) ) ) {
				++$count;
			}
		}
		return add_query_arg( 'twzsa_duplicated', $count, $redirect );
	}

	/**
	 * Show the result of a bulk duplicate.
	 */
	public static function bulk_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display of a count.
		if ( ! isset( $_GET['twzsa_duplicated'] ) || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'woocommerce_page_wc-orders', 'edit-shop_order' ), true ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$count = absint( $_GET['twzsa_duplicated'] );
		echo '<div class="notice notice-success is-dismissible"><p>';
		echo esc_html(
			sprintf(
				/* translators: %d: number of orders. */
				_n( '%d order duplicated as a new pending order.', '%d orders duplicated as new pending orders.', $count, 'trust-web-zone-store-actions-for-woocommerce' ),
				$count
			)
		);
		echo '</p></div>';
	}

	/**
	 * Duplicate an order and write it to the activity log.
	 *
	 * @param int $order_id Order id.
	 * @return array|WP_Error
	 */
	private static function duplicate_and_log( $order_id ) {
		$result = TWZSA_Actions::duplicate_order( $order_id );
		TWZSA_Log::add(
			array(
				'source'    => 'admin',
				'action'    => 'duplicate_order',
				'status'    => is_wp_error( $result ) ? 'failed' : 'done',
				'object_id' => $order_id,
				'reason'    => __( 'Duplicated from the order screen', 'trust-web-zone-store-actions-for-woocommerce' ),
				'input'     => array( 'order_id' => $order_id ),
				'result'    => is_wp_error( $result ) ? array( 'error' => $result->get_error_message() ) : $result,
			)
		);
		return $result;
	}
}
