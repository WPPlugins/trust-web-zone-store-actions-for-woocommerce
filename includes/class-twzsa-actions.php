<?php
/**
 * The store actions an AI assistant can run, and the gate every call passes through.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Actions.
 */
class TWZSA_Actions {

	/**
	 * Describe every action: label, text and input schema.
	 *
	 * @return array
	 */
	public static function definitions() {
		$reason = array(
			'type'        => 'string',
			'description' => __( 'Why this is being done. Saved in the activity log.', 'trust-web-zone-store-actions-for-woocommerce' ),
			'maxLength'   => 200,
		);

		return array(
			'duplicate_order' => array(
				'label'       => __( 'Duplicate an order', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Creates a new pending order with the same customer, addresses, items, shipping, fees and totals as an existing order. It keeps the payment method label but does not copy any payment transaction and does not mark the new order as paid.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => false,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'order_id' => array(
							'type'        => 'integer',
							'description' => __( 'ID of the order to copy.', 'trust-web-zone-store-actions-for-woocommerce' ),
							'minimum'     => 1,
						),
						'reason'   => $reason,
					),
					'required'             => array( 'order_id', 'reason' ),
					'additionalProperties' => false,
				),
			),
			'add_tracking'    => array(
				'label'       => __( 'Add shipment tracking to an order', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Adds a carrier and tracking number to an order. The customer sees it on their order page and in order emails.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => false,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'order_id'        => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'carrier'         => array(
							'type'      => 'string',
							'maxLength' => 60,
						),
						'tracking_number' => array(
							'type'      => 'string',
							'maxLength' => 100,
						),
						'tracking_url'    => array(
							'type'        => 'string',
							'description' => __( 'Optional link to the carrier tracking page.', 'trust-web-zone-store-actions-for-woocommerce' ),
							'maxLength'   => 300,
						),
						'notify_customer' => array(
							'type'        => 'boolean',
							'description' => __( 'Send the customer an email note about the shipment. Default false.', 'trust-web-zone-store-actions-for-woocommerce' ),
						),
						'reason'          => $reason,
					),
					'required'             => array( 'order_id', 'carrier', 'tracking_number', 'reason' ),
					'additionalProperties' => false,
				),
			),
			'adjust_stock'    => array(
				'label'       => __( 'Adjust product stock', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Adds or removes units from a product that has stock management turned on. The change is capped by the store owner and a reason is required.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => false,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'product_id' => array(
							'type'        => 'integer',
							'description' => __( 'Product or variation ID.', 'trust-web-zone-store-actions-for-woocommerce' ),
							'minimum'     => 1,
						),
						'change'     => array(
							'type'        => 'integer',
							'description' => __( 'Units to add (positive) or remove (negative).', 'trust-web-zone-store-actions-for-woocommerce' ),
						),
						'reason'     => $reason,
					),
					'required'             => array( 'product_id', 'change', 'reason' ),
					'additionalProperties' => false,
				),
			),
			'create_coupon'   => array(
				'label'       => __( 'Create a limited coupon', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Creates a percentage coupon. The percentage and the number of days it stays valid are capped by the store owner. It is single use unless a higher usage limit is given.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => false,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'percent'        => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'valid_days'     => array(
							'type'    => 'integer',
							'minimum' => 1,
						),
						'code'           => array(
							'type'        => 'string',
							'description' => __( 'Optional code. Letters, numbers, dash and underscore. A random code is made if empty.', 'trust-web-zone-store-actions-for-woocommerce' ),
							'maxLength'   => 30,
						),
						'usage_limit'    => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100,
						),
						'minimum_amount' => array(
							'type'    => 'number',
							'minimum' => 0,
						),
						'email'          => array(
							'type'        => 'string',
							'description' => __( 'Optional. Restrict the coupon to this customer email.', 'trust-web-zone-store-actions-for-woocommerce' ),
						),
						'reason'         => $reason,
					),
					'required'             => array( 'percent', 'valid_days', 'reason' ),
					'additionalProperties' => false,
				),
			),
			'low_stock'       => array(
				'label'       => __( 'Low stock report', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Lists products and variations whose managed stock is at or below a threshold. Read only.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => true,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'threshold' => array(
							'type'        => 'integer',
							'description' => __( 'Defaults to the low stock threshold in WooCommerce settings.', 'trust-web-zone-store-actions-for-woocommerce' ),
							'minimum'     => 0,
						),
						'limit'     => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 50,
						),
					),
					'additionalProperties' => false,
				),
			),
			'sales_summary'   => array(
				'label'       => __( 'Sales summary', 'trust-web-zone-store-actions-for-woocommerce' ),
				'description' => __( 'Order count, revenue and best selling products for a period. Contains no customer details. Read only.', 'trust-web-zone-store-actions-for-woocommerce' ),
				'readonly'    => true,
				'schema'      => array(
					'type'                 => 'object',
					'properties'           => array(
						'period' => array(
							'type' => 'string',
							'enum' => array( 'today', 'last_7_days', 'last_30_days', 'this_month' ),
						),
					),
					'additionalProperties' => false,
				),
			),
		);
	}

	/**
	 * Run an action for an AI assistant. This is the gate: switch, permission,
	 * validation, limits, approval queue and log all happen here.
	 *
	 * @param string $action Action key.
	 * @param mixed  $input  Raw input.
	 * @return array|WP_Error
	 */
	public static function run( $action, $input ) {
		$keys = TWZSA_Plugin::action_keys();
		if ( ! isset( $keys[ $action ] ) ) {
			return new WP_Error( 'twzsa_unknown_action', __( 'Unknown action.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
		}

		$mode = TWZSA_Plugin::mode( $action );
		if ( 'off' === $mode ) {
			return new WP_Error( 'twzsa_disabled', __( 'The store owner has switched this action off.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 403 ) );
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error( 'twzsa_forbidden', __( 'This user may not manage the store.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 403 ) );
		}

		$clean = self::validate( $action, is_array( $input ) ? $input : array() );
		if ( is_wp_error( $clean ) ) {
			TWZSA_Log::add(
				array(
					'source' => 'agent',
					'action' => $action,
					'status' => 'rejected',
					'input'  => is_array( $input ) ? $input : array(),
					'result' => array( 'error' => $clean->get_error_message() ),
				)
			);
			return $clean;
		}

		$reason    = isset( $clean['reason'] ) ? $clean['reason'] : '';
		$object_id = self::object_id( $clean );

		if ( $keys[ $action ] && 'approval' === $mode ) {
			$id = TWZSA_Log::add(
				array(
					'source'    => 'agent',
					'action'    => $action,
					'status'    => 'pending',
					'object_id' => $object_id,
					'reason'    => $reason,
					'input'     => $clean,
				)
			);
			return array(
				'status'     => 'pending_approval',
				'request_id' => $id,
				'message'    => __( 'Saved for the store owner to approve. Nothing has changed yet.', 'trust-web-zone-store-actions-for-woocommerce' ),
			);
		}

		$result = self::execute( $action, $clean );
		if ( is_wp_error( $result ) ) {
			TWZSA_Log::add(
				array(
					'source'    => 'agent',
					'action'    => $action,
					'status'    => 'failed',
					'object_id' => $object_id,
					'reason'    => $reason,
					'input'     => $clean,
					'result'    => array( 'error' => $result->get_error_message() ),
				)
			);
			return $result;
		}

		TWZSA_Log::add(
			array(
				'source'    => 'agent',
				'action'    => $action,
				'status'    => 'done',
				'object_id' => $object_id,
				'reason'    => $reason,
				'input'     => $clean,
				'result'    => $result,
			)
		);
		return $result;
	}

	/**
	 * Approve a queued request. Called from the admin screen after a nonce and
	 * capability check.
	 *
	 * @param int $request_id Log row id.
	 * @return array|WP_Error
	 */
	public static function approve( $request_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return new WP_Error( 'twzsa_forbidden', __( 'You may not manage the store.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}
		$row = TWZSA_Log::get( $request_id );
		if ( ! $row || 'pending' !== $row->status ) {
			return new WP_Error( 'twzsa_not_pending', __( 'This request is no longer waiting.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}
		$action = $row->action;
		if ( ! isset( TWZSA_Plugin::action_keys()[ $action ] ) || 'off' === TWZSA_Plugin::mode( $action ) ) {
			return new WP_Error( 'twzsa_disabled', __( 'This action is switched off, so the request cannot be approved.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}

		// Take the request first, so two people clicking Approve cannot run it twice.
		if ( ! TWZSA_Log::claim( $row->id ) ) {
			return new WP_Error( 'twzsa_not_pending', __( 'This request is no longer waiting.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}

		$input = json_decode( (string) $row->input, true );
		$clean = self::validate( $action, is_array( $input ) ? $input : array() );
		if ( is_wp_error( $clean ) ) {
			TWZSA_Log::update_status( $row->id, 'failed', array( 'error' => $clean->get_error_message() ), get_current_user_id() );
			return $clean;
		}

		$result = self::execute( $action, $clean );
		if ( is_wp_error( $result ) ) {
			TWZSA_Log::update_status( $row->id, 'failed', array( 'error' => $result->get_error_message() ), get_current_user_id() );
			return $result;
		}
		TWZSA_Log::update_status( $row->id, 'done', $result, get_current_user_id() );
		return $result;
	}

	/**
	 * Reject a queued request.
	 *
	 * @param int $request_id Log row id.
	 * @return bool
	 */
	public static function reject( $request_id ) {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}
		$row = TWZSA_Log::get( $request_id );
		if ( ! $row || 'pending' !== $row->status ) {
			return false;
		}
		TWZSA_Log::update_status( $row->id, 'rejected', array( 'error' => __( 'Rejected by the store owner.', 'trust-web-zone-store-actions-for-woocommerce' ) ), get_current_user_id() );
		return true;
	}

	/**
	 * Pick the main object id from cleaned input, for the log.
	 *
	 * @param array $clean Cleaned input.
	 * @return int
	 */
	private static function object_id( $clean ) {
		if ( isset( $clean['order_id'] ) ) {
			return (int) $clean['order_id'];
		}
		if ( isset( $clean['product_id'] ) ) {
			return (int) $clean['product_id'];
		}
		return 0;
	}

	/**
	 * Read an integer from input.
	 *
	 * @param array  $input Input.
	 * @param string $key   Key.
	 * @return int|null Null when missing or not numeric.
	 */
	private static function int_value( $input, $key ) {
		if ( ! isset( $input[ $key ] ) || ! is_numeric( $input[ $key ] ) ) {
			return null;
		}
		return (int) $input[ $key ];
	}

	/**
	 * Validate and clean input for an action, applying the owner's limits.
	 *
	 * @param string $action Action key.
	 * @param array  $input  Raw input.
	 * @return array|WP_Error
	 */
	public static function validate( $action, $input ) {
		$settings = TWZSA_Plugin::settings();
		$clean    = array();
		$writes   = TWZSA_Plugin::action_keys()[ $action ];

		if ( $writes ) {
			$reason = isset( $input['reason'] ) ? trim( sanitize_text_field( (string) $input['reason'] ) ) : '';
			if ( strlen( $reason ) < 3 ) {
				return new WP_Error( 'twzsa_reason', __( 'A short reason is required.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
			}
			$clean['reason'] = mb_substr( $reason, 0, 200 );
		}

		switch ( $action ) {
			case 'duplicate_order':
				$order_id = self::int_value( $input, 'order_id' );
				if ( ! $order_id || $order_id < 1 ) {
					return new WP_Error( 'twzsa_order_id', __( 'A valid order_id is required.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
				}
				$clean['order_id'] = $order_id;
				break;

			case 'add_tracking':
				$order_id = self::int_value( $input, 'order_id' );
				$carrier  = isset( $input['carrier'] ) ? sanitize_text_field( (string) $input['carrier'] ) : '';
				$number   = isset( $input['tracking_number'] ) ? sanitize_text_field( (string) $input['tracking_number'] ) : '';
				if ( ! $order_id || $order_id < 1 || '' === $carrier || '' === $number ) {
					return new WP_Error( 'twzsa_tracking_input', __( 'order_id, carrier and tracking_number are required.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
				}
				$clean['order_id']        = $order_id;
				$clean['carrier']         = mb_substr( $carrier, 0, 60 );
				$clean['tracking_number'] = mb_substr( $number, 0, 100 );
				$clean['tracking_url']    = isset( $input['tracking_url'] ) ? esc_url_raw( (string) $input['tracking_url'], array( 'http', 'https' ) ) : '';
				$clean['notify_customer'] = ! empty( $input['notify_customer'] );
				break;

			case 'adjust_stock':
				$product_id = self::int_value( $input, 'product_id' );
				$change     = self::int_value( $input, 'change' );
				if ( ! $product_id || $product_id < 1 || null === $change || 0 === $change ) {
					return new WP_Error( 'twzsa_stock_input', __( 'product_id and a non-zero change are required.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
				}
				$max = max( 1, absint( $settings['max_stock_change'] ) );
				if ( abs( $change ) > $max ) {
					/* translators: %d: maximum units per change. */
					return new WP_Error( 'twzsa_stock_limit', sprintf( __( 'The store owner allows at most %d units per change.', 'trust-web-zone-store-actions-for-woocommerce' ), $max ), array( 'status' => 400 ) );
				}
				$clean['product_id'] = $product_id;
				$clean['change']     = $change;
				break;

			case 'create_coupon':
				$percent = self::int_value( $input, 'percent' );
				$days    = self::int_value( $input, 'valid_days' );
				$max_pct = max( 1, absint( $settings['max_coupon_percent'] ) );
				$max_day = max( 1, absint( $settings['max_coupon_days'] ) );
				if ( ! $percent || $percent < 1 || ! $days || $days < 1 ) {
					return new WP_Error( 'twzsa_coupon_input', __( 'percent and valid_days are required.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
				}
				if ( $percent > $max_pct ) {
					/* translators: %d: maximum discount percent. */
					return new WP_Error( 'twzsa_coupon_limit', sprintf( __( 'The store owner allows coupons up to %d%%.', 'trust-web-zone-store-actions-for-woocommerce' ), $max_pct ), array( 'status' => 400 ) );
				}
				if ( $days > $max_day ) {
					/* translators: %d: maximum days. */
					return new WP_Error( 'twzsa_coupon_limit', sprintf( __( 'The store owner allows coupons valid for at most %d days.', 'trust-web-zone-store-actions-for-woocommerce' ), $max_day ), array( 'status' => 400 ) );
				}
				$code = isset( $input['code'] ) ? strtolower( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $input['code'] ) ) : '';
				$use  = self::int_value( $input, 'usage_limit' );
				$min  = isset( $input['minimum_amount'] ) && is_numeric( $input['minimum_amount'] ) ? max( 0, (float) $input['minimum_amount'] ) : 0;
				$mail = isset( $input['email'] ) ? sanitize_email( (string) $input['email'] ) : '';

				$clean['percent']        = $percent;
				$clean['valid_days']     = $days;
				$clean['code']           = mb_substr( $code, 0, 30 );
				$clean['usage_limit']    = $use ? min( 100, max( 1, $use ) ) : 1;
				$clean['minimum_amount'] = $min;
				$clean['email']          = is_email( $mail ) ? $mail : '';
				break;

			case 'low_stock':
				$threshold = self::int_value( $input, 'threshold' );
				$limit     = self::int_value( $input, 'limit' );
				if ( null === $threshold ) {
					$threshold = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );
				}
				$clean['threshold'] = max( 0, $threshold );
				$clean['limit']     = $limit ? min( 50, max( 1, $limit ) ) : 20;
				break;

			case 'sales_summary':
				$period          = isset( $input['period'] ) ? (string) $input['period'] : 'last_7_days';
				$clean['period'] = in_array( $period, array( 'today', 'last_7_days', 'last_30_days', 'this_month' ), true ) ? $period : 'last_7_days';
				break;
		}

		return $clean;
	}

	/**
	 * Run an already validated action.
	 *
	 * @param string $action Action key.
	 * @param array  $clean  Cleaned input.
	 * @return array|WP_Error
	 */
	public static function execute( $action, $clean ) {
		switch ( $action ) {
			case 'duplicate_order':
				return self::duplicate_order( $clean['order_id'] );
			case 'add_tracking':
				return self::add_tracking( $clean );
			case 'adjust_stock':
				return self::adjust_stock( $clean );
			case 'create_coupon':
				return self::create_coupon( $clean );
			case 'low_stock':
				return self::low_stock( $clean );
			case 'sales_summary':
				return self::sales_summary( $clean['period'] );
		}
		return new WP_Error( 'twzsa_unknown_action', __( 'Unknown action.', 'trust-web-zone-store-actions-for-woocommerce' ) );
	}

	/**
	 * Duplicate an order. Used by the AI action and by the order screen.
	 * The copy is always a new pending order. Payment details are not copied.
	 *
	 * @param int $order_id Order to copy.
	 * @return array|WP_Error
	 */
	public static function duplicate_order( $order_id ) {
		$order = wc_get_order( absint( $order_id ) );
		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'twzsa_order_missing', __( 'Order not found.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 404 ) );
		}

		$new = wc_create_order(
			array(
				'status'      => 'pending',
				'customer_id' => $order->get_customer_id(),
				'created_via' => 'twzsa_duplicate',
			)
		);
		if ( is_wp_error( $new ) ) {
			return $new;
		}

		$new->set_currency( $order->get_currency() );
		$new->set_prices_include_tax( $order->get_prices_include_tax() );
		$new->set_address( $order->get_address( 'billing' ), 'billing' );
		$new->set_address( $order->get_address( 'shipping' ), 'shipping' );
		$new->set_payment_method( $order->get_payment_method() );
		$new->set_payment_method_title( $order->get_payment_method_title() );
		$new->set_customer_note( $order->get_customer_note() );

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			$line = new WC_Order_Item_Product();
			$line->set_props(
				array(
					'product_id'   => $item->get_product_id(),
					'variation_id' => $item->get_variation_id(),
					'name'         => $item->get_name(),
					'quantity'     => $item->get_quantity(),
					'tax_class'    => $item->get_tax_class(),
					'subtotal'     => $item->get_subtotal(),
					'total'        => $item->get_total(),
					'subtotal_tax' => $item->get_subtotal_tax(),
					'total_tax'    => $item->get_total_tax(),
					'taxes'        => $item->get_taxes(),
				)
			);
			foreach ( $item->get_meta_data() as $meta ) {
				$data = $meta->get_data();
				// Skip hidden meta such as stock bookkeeping. Keep visible meta such as variation attributes.
				if ( isset( $data['key'] ) && 0 !== strpos( (string) $data['key'], '_' ) ) {
					$line->add_meta_data( $data['key'], $data['value'], false );
				}
			}
			$new->add_item( $line );
		}

		foreach ( $order->get_items( 'shipping' ) as $item ) {
			$ship = new WC_Order_Item_Shipping();
			$ship->set_props(
				array(
					'method_title' => $item->get_method_title(),
					'method_id'    => $item->get_method_id(),
					'instance_id'  => $item->get_instance_id(),
					'total'        => $item->get_total(),
					'taxes'        => $item->get_taxes(),
				)
			);
			$new->add_item( $ship );
		}

		foreach ( $order->get_items( 'fee' ) as $item ) {
			$fee = new WC_Order_Item_Fee();
			$fee->set_props(
				array(
					'name'       => $item->get_name(),
					'tax_class'  => $item->get_tax_class(),
					'tax_status' => $item->get_tax_status(),
					'total'      => $item->get_total(),
					'taxes'      => $item->get_taxes(),
				)
			);
			$new->add_item( $fee );
		}

		foreach ( $order->get_items( 'tax' ) as $item ) {
			$tax = new WC_Order_Item_Tax();
			$tax->set_props(
				array(
					'rate_code'          => $item->get_rate_code(),
					'rate_id'            => $item->get_rate_id(),
					'label'              => $item->get_label(),
					'compound'           => $item->get_compound(),
					'tax_total'          => $item->get_tax_total(),
					'shipping_tax_total' => $item->get_shipping_tax_total(),
				)
			);
			$new->add_item( $tax );
		}

		// Copy the totals exactly so the duplicate matches the original.
		$new->set_discount_total( $order->get_discount_total() );
		$new->set_discount_tax( $order->get_discount_tax() );
		$new->set_shipping_total( $order->get_shipping_total() );
		$new->set_shipping_tax( $order->get_shipping_tax() );
		$new->set_cart_tax( $order->get_cart_tax() );
		$new->set_total( $order->get_total() );
		$new->update_meta_data( '_twzsa_duplicated_from', $order->get_id() );
		$new->save();

		/* translators: %s: original order number. */
		$new->add_order_note( sprintf( __( 'Duplicated from order #%s by Trust Web Zone Store Actions. Coupon lines and payment transactions were not copied.', 'trust-web-zone-store-actions-for-woocommerce' ), $order->get_order_number() ) );
		/* translators: %s: new order number. */
		$order->add_order_note( sprintf( __( 'Duplicated as order #%s.', 'trust-web-zone-store-actions-for-woocommerce' ), $new->get_order_number() ) );

		return array(
			'new_order_id'     => $new->get_id(),
			'new_order_number' => $new->get_order_number(),
			'status'           => $new->get_status(),
			'total'            => $new->get_total(),
			'edit_url'         => $new->get_edit_order_url(),
		);
	}

	/**
	 * Add tracking to an order.
	 *
	 * @param array $clean Cleaned input.
	 * @return array|WP_Error
	 */
	public static function add_tracking( $clean ) {
		$order = wc_get_order( absint( $clean['order_id'] ) );
		if ( ! $order instanceof WC_Order ) {
			return new WP_Error( 'twzsa_order_missing', __( 'Order not found.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 404 ) );
		}
		TWZSA_Tracking::add_entry(
			$order,
			$clean['carrier'],
			$clean['tracking_number'],
			$clean['tracking_url'],
			! empty( $clean['notify_customer'] )
		);
		return array(
			'order_id'        => $order->get_id(),
			'carrier'         => $clean['carrier'],
			'tracking_number' => $clean['tracking_number'],
			'shipments'       => count( TWZSA_Tracking::get_entries( $order ) ),
		);
	}

	/**
	 * Adjust stock.
	 *
	 * @param array $clean Cleaned input.
	 * @return array|WP_Error
	 */
	public static function adjust_stock( $clean ) {
		$product = wc_get_product( absint( $clean['product_id'] ) );
		if ( ! $product ) {
			return new WP_Error( 'twzsa_product_missing', __( 'Product not found.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 404 ) );
		}
		if ( ! $product->managing_stock() ) {
			return new WP_Error( 'twzsa_not_managed', __( 'This product does not manage stock.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
		}
		$old    = (int) $product->get_stock_quantity();
		$change = (int) $clean['change'];
		if ( $old + $change < 0 ) {
			return new WP_Error( 'twzsa_negative', __( 'This change would take stock below zero.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 400 ) );
		}
		$new = wc_update_product_stock( $product, abs( $change ), $change > 0 ? 'increase' : 'decrease' );
		if ( false === $new || is_wp_error( $new ) ) {
			return new WP_Error( 'twzsa_stock_failed', __( 'Stock could not be changed.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}
		return array(
			'product_id' => $product->get_id(),
			'name'       => $product->get_name(),
			'old_stock'  => $old,
			'new_stock'  => (int) $new,
		);
	}

	/**
	 * Create a coupon.
	 *
	 * @param array $clean Cleaned input.
	 * @return array|WP_Error
	 */
	public static function create_coupon( $clean ) {
		$code = $clean['code'];
		if ( '' === $code ) {
			$code = strtolower( 'sf' . wp_generate_password( 8, false ) );
		}
		if ( wc_get_coupon_id_by_code( $code ) ) {
			return new WP_Error( 'twzsa_coupon_exists', __( 'A coupon with this code already exists.', 'trust-web-zone-store-actions-for-woocommerce' ), array( 'status' => 409 ) );
		}

		$coupon = new WC_Coupon();
		$coupon->set_code( $code );
		$coupon->set_discount_type( 'percent' );
		$coupon->set_amount( $clean['percent'] );
		$coupon->set_date_expires( time() + (int) $clean['valid_days'] * DAY_IN_SECONDS );
		$coupon->set_usage_limit( $clean['usage_limit'] );
		$coupon->set_individual_use( true );
		$coupon->set_description( __( 'Created by Trust Web Zone Store Actions.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		if ( $clean['minimum_amount'] > 0 ) {
			$coupon->set_minimum_amount( $clean['minimum_amount'] );
		}
		if ( '' !== $clean['email'] ) {
			$coupon->set_email_restrictions( array( $clean['email'] ) );
		}
		$id = $coupon->save();
		if ( ! $id ) {
			return new WP_Error( 'twzsa_coupon_failed', __( 'The coupon could not be saved.', 'trust-web-zone-store-actions-for-woocommerce' ) );
		}
		return array(
			'coupon_id'   => (int) $id,
			'code'        => $coupon->get_code(),
			'percent'     => $clean['percent'],
			'expires'     => gmdate( 'Y-m-d', time() + (int) $clean['valid_days'] * DAY_IN_SECONDS ),
			'usage_limit' => $clean['usage_limit'],
		);
	}

	/**
	 * Low stock report.
	 *
	 * @param array $clean Cleaned input.
	 * @return array
	 */
	public static function low_stock( $clean ) {
		$query = new WP_Query(
			array(
				'post_type'              => array( 'product', 'product_variation' ),
				'post_status'            => 'publish',
				'posts_per_page'         => $clean['limit'],
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
				'meta_key'               => '_stock', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'orderby'                => 'meta_value_num',
				'order'                  => 'ASC',
				'meta_query'             => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
					'relation' => 'AND',
					array(
						'key'   => '_manage_stock',
						'value' => 'yes',
					),
					array(
						'key'     => '_stock',
						'value'   => $clean['threshold'],
						'compare' => '<=',
						'type'    => 'NUMERIC',
					),
				),
			)
		);

		$items = array();
		foreach ( $query->posts as $product_id ) {
			$product = wc_get_product( $product_id );
			if ( ! $product ) {
				continue;
			}
			$items[] = array(
				'product_id' => $product->get_id(),
				'name'       => $product->get_name(),
				'sku'        => $product->get_sku(),
				'stock'      => (int) $product->get_stock_quantity(),
			);
		}

		return array(
			'threshold' => $clean['threshold'],
			'count'     => count( $items ),
			'items'     => $items,
		);
	}

	/**
	 * Sales summary for a period.
	 *
	 * @param string $period today, last_7_days, last_30_days or this_month.
	 * @return array
	 */
	public static function sales_summary( $period ) {
		$now = new DateTimeImmutable( 'now', wp_timezone() );
		switch ( $period ) {
			case 'today':
				$start = $now->setTime( 0, 0, 0 );
				break;
			case 'last_30_days':
				$start = $now->modify( '-29 days' )->setTime( 0, 0, 0 );
				break;
			case 'this_month':
				$start = $now->modify( 'first day of this month' )->setTime( 0, 0, 0 );
				break;
			default:
				$start = $now->modify( '-6 days' )->setTime( 0, 0, 0 );
		}

		$cap    = 1000;
		$orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => array( 'wc-processing', 'wc-completed', 'wc-on-hold' ),
				'date_created' => $start->getTimestamp() . '...' . $now->getTimestamp(),
				'limit'        => $cap,
				'orderby'      => 'date',
				'order'        => 'DESC',
				'return'       => 'objects',
			)
		);

		$revenue  = 0.0;
		$refunded = 0.0;
		$by_prod  = array();
		foreach ( $orders as $order ) {
			$revenue  += (float) $order->get_total();
			$refunded += (float) $order->get_total_refunded();
			foreach ( $order->get_items() as $item ) {
				$key = $item->get_product_id();
				if ( ! isset( $by_prod[ $key ] ) ) {
					$by_prod[ $key ] = array(
						'product_id' => $key,
						'name'       => $item->get_name(),
						'quantity'   => 0,
					);
				}
				$by_prod[ $key ]['quantity'] += (int) $item->get_quantity();
			}
		}
		usort(
			$by_prod,
			static function ( $a, $b ) {
				return $b['quantity'] <=> $a['quantity'];
			}
		);

		$dp = wc_get_price_decimals();
		return array(
			'period'       => $period,
			'from'         => $start->format( 'Y-m-d' ),
			'to'           => $now->format( 'Y-m-d' ),
			'currency'     => get_woocommerce_currency(),
			'orders'       => count( $orders ),
			'gross'        => round( $revenue, $dp ),
			'refunded'     => round( $refunded, $dp ),
			'net'          => round( $revenue - $refunded, $dp ),
			'top_products' => array_slice( $by_prod, 0, 5 ),
			'truncated'    => count( $orders ) >= $cap,
		);
	}
}
