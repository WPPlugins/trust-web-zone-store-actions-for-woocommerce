<?php
/**
 * Shipment tracking: an order screen box, and a note for customers.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Tracking.
 */
class TWZSA_Tracking {

	const META_KEY = '_twzsa_tracking';

	/**
	 * Hooks.
	 */
	public static function init() {
		if ( TWZSA_Plugin::enabled( 'mod_tracking' ) ) {
			add_action( 'add_meta_boxes', array( __CLASS__, 'add_meta_box' ) );
			add_action( 'woocommerce_process_shop_order_meta', array( __CLASS__, 'save_meta_box' ), 20, 2 );
		}
		// Customers should see tracking that exists, even if the order box was later switched off.
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'show_on_order_page' ) );
		add_action( 'woocommerce_email_after_order_table', array( __CLASS__, 'show_in_email' ), 10, 4 );
	}

	/**
	 * Get saved shipments for an order.
	 *
	 * @param WC_Order $order Order.
	 * @return array
	 */
	public static function get_entries( $order ) {
		$entries = $order->get_meta( self::META_KEY, true );
		return is_array( $entries ) ? array_values( $entries ) : array();
	}

	/**
	 * Carriers offered as suggestions, and the tracking page for each.
	 *
	 * The key is the carrier name stored on the order. 'url' is a template where
	 * {number} is replaced by the tracking number. An empty 'url' means the carrier
	 * is only a name suggestion: it has no public tracking page that works from a
	 * number alone, so the shop owner can paste a link instead.
	 *
	 * Filter 'twzsa_carriers' to add, change or remove carriers.
	 *
	 * @return array
	 */
	public static function carriers() {
		$carriers = array(
			'DHL'              => 'https://www.dhl.com/global-en/home/tracking.html?tracking-id={number}',
			'FedEx'            => 'https://www.fedex.com/fedextrack/?trknbr={number}',
			'UPS'              => 'https://www.ups.com/track?loc=en_US&tracknum={number}',
			'USPS'             => 'https://tools.usps.com/go/TrackConfirmAction?tLabels={number}',
			'Royal Mail'       => 'https://www.royalmail.com/track-your-item#/tracking-results/{number}',
			'Australia Post'   => 'https://auspost.com.au/mypost/track/details/{number}',
			'Steadfast'        => '',
			'Pathao'           => '',
			'RedX'             => '',
			'Paperfly'         => '',
			'Sundarban'        => '',
			'SA Paribahan'     => '',
		);
		$carriers = apply_filters( 'twzsa_carriers', $carriers );
		return is_array( $carriers ) ? $carriers : array();
	}

	/**
	 * Work out the tracking page for a carrier and number.
	 *
	 * Returns an empty string when the carrier is unknown or has no template,
	 * in which case the shop owner can still paste a link of their own.
	 *
	 * @param string $carrier Carrier name as typed.
	 * @param string $number  Tracking number.
	 * @return string
	 */
	public static function build_url( $carrier, $number ) {
		$carrier = trim( (string) $carrier );
		$number  = trim( (string) $number );
		if ( '' === $carrier || '' === $number ) {
			return '';
		}
		foreach ( self::carriers() as $name => $template ) {
			if ( '' === $template || 0 !== strcasecmp( $carrier, $name ) ) {
				continue;
			}
			$url = str_replace( '{number}', rawurlencode( $number ), $template );
			return esc_url_raw( $url, array( 'http', 'https' ) );
		}
		return '';
	}

	/**
	 * Add a shipment to an order.
	 *
	 * @param WC_Order $order    Order.
	 * @param string   $carrier  Carrier name.
	 * @param string   $number   Tracking number.
	 * @param string   $url      Tracking link, may be empty.
	 * @param bool     $notify   Email the customer a note.
	 */
	public static function add_entry( $order, $carrier, $number, $url = '', $notify = false ) {
		if ( '' === (string) $url ) {
			$url = self::build_url( $carrier, $number );
		}
		$entries   = self::get_entries( $order );
		$entries[] = array(
			'carrier' => $carrier,
			'number'  => $number,
			'url'     => $url,
			'added'   => time(),
		);
		$order->update_meta_data( self::META_KEY, $entries );
		$order->save();

		/* translators: 1: carrier name, 2: tracking number. */
		$note = sprintf( __( 'Shipment tracking added: %1$s, %2$s.', 'trust-web-zone-store-actions-for-woocommerce' ), $carrier, $number );
		$order->add_order_note( $note, $notify ? 1 : 0 );
	}

	/**
	 * Register the order screen box.
	 */
	public static function add_meta_box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box(
			'twzsa_tracking',
			__( 'Shipment tracking', 'trust-web-zone-store-actions-for-woocommerce' ),
			array( __CLASS__, 'render_meta_box' ),
			$screen,
			'side',
			'default'
		);
	}

	/**
	 * Render the box.
	 *
	 * @param WP_Post|WC_Order $post_or_order Post (classic storage) or order (HPOS).
	 */
	public static function render_meta_box( $post_or_order ) {
		$order = $post_or_order instanceof WC_Order ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}
		wp_nonce_field( 'twzsa_save_tracking', 'twzsa_tracking_nonce' );

		$entries = self::get_entries( $order );
		if ( $entries ) {
			echo '<ul>';
			foreach ( $entries as $i => $entry ) {
				echo '<li><label><input type="checkbox" name="twzsa_remove[]" value="' . esc_attr( $i ) . '"> ';
				echo esc_html( $entry['carrier'] . ': ' . $entry['number'] );
				echo '</label>';
				if ( ! empty( $entry['url'] ) ) {
					echo ' <a href="' . esc_url( $entry['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Track', 'trust-web-zone-store-actions-for-woocommerce' ) . '</a>';
				}
				echo '</li>';
			}
			echo '</ul><p class="description">' . esc_html__( 'Tick a shipment and update the order to remove it.', 'trust-web-zone-store-actions-for-woocommerce' ) . '</p><hr>';
		}
		?>
		<p>
			<label for="twzsa_carrier"><?php esc_html_e( 'Carrier', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
			<input type="text" id="twzsa_carrier" name="twzsa_carrier" class="widefat" maxlength="60" list="twzsa_carrier_list" placeholder="<?php esc_attr_e( 'e.g. Steadfast, DHL', 'trust-web-zone-store-actions-for-woocommerce' ); ?>">
			<datalist id="twzsa_carrier_list">
				<?php foreach ( array_keys( self::carriers() ) as $twzsa_name ) : ?>
					<option value="<?php echo esc_attr( $twzsa_name ); ?>"></option>
				<?php endforeach; ?>
			</datalist>
		</p>
		<p>
			<label for="twzsa_number"><?php esc_html_e( 'Tracking number', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
			<input type="text" id="twzsa_number" name="twzsa_number" class="widefat" maxlength="100">
		</p>
		<p>
			<label for="twzsa_url"><?php esc_html_e( 'Tracking link (optional)', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
			<input type="url" id="twzsa_url" name="twzsa_url" class="widefat" maxlength="300">
		</p>
		<p class="description"><?php esc_html_e( 'Fill in the fields and click Update to add a shipment. For a known carrier the tracking link is worked out for you, so leave it empty unless you want your own.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
		<?php
	}

	/**
	 * Save the box when the order is updated.
	 *
	 * @param int           $order_id Order id.
	 * @param WC_Order|null $order    Order, when supplied by WooCommerce.
	 */
	public static function save_meta_box( $order_id, $order = null ) {
		if ( ! isset( $_POST['twzsa_tracking_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['twzsa_tracking_nonce'] ) ), 'twzsa_save_tracking' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		if ( ! $order instanceof WC_Order ) {
			$order = wc_get_order( $order_id );
		}
		if ( ! $order ) {
			return;
		}

		$entries = self::get_entries( $order );
		$changed = false;

		if ( ! empty( $_POST['twzsa_remove'] ) && is_array( $_POST['twzsa_remove'] ) ) {
			$remove = array_map( 'absint', wp_unslash( $_POST['twzsa_remove'] ) );
			foreach ( $remove as $index ) {
				if ( isset( $entries[ $index ] ) ) {
					unset( $entries[ $index ] );
					$changed = true;
				}
			}
			$entries = array_values( $entries );
		}

		$carrier = isset( $_POST['twzsa_carrier'] ) ? sanitize_text_field( wp_unslash( $_POST['twzsa_carrier'] ) ) : '';
		$number  = isset( $_POST['twzsa_number'] ) ? sanitize_text_field( wp_unslash( $_POST['twzsa_number'] ) ) : '';
		$url     = isset( $_POST['twzsa_url'] ) ? esc_url_raw( wp_unslash( $_POST['twzsa_url'] ), array( 'http', 'https' ) ) : '';

		if ( '' !== $carrier && '' !== $number ) {
			if ( '' === $url ) {
				$url = self::build_url( $carrier, $number );
			}
			$entries[] = array(
				'carrier' => mb_substr( $carrier, 0, 60 ),
				'number'  => mb_substr( $number, 0, 100 ),
				'url'     => $url,
				'added'   => time(),
			);
			$changed   = true;
			TWZSA_Log::add(
				array(
					'source'    => 'admin',
					'action'    => 'add_tracking',
					'status'    => 'done',
					'object_id' => $order->get_id(),
					'reason'    => __( 'Added on the order screen', 'trust-web-zone-store-actions-for-woocommerce' ),
					'input'     => array(
						'carrier'         => $carrier,
						'tracking_number' => $number,
					),
				)
			);
		}

		if ( $changed ) {
			$order->update_meta_data( self::META_KEY, $entries );
			$order->save_meta_data();
		}
	}

	/**
	 * Print the shipment list as HTML.
	 *
	 * @param WC_Order $order Order.
	 */
	private static function print_html( $order ) {
		$entries = self::get_entries( $order );
		if ( ! $entries ) {
			return;
		}
		echo '<h2>' . esc_html__( 'Shipment tracking', 'trust-web-zone-store-actions-for-woocommerce' ) . '</h2><ul>';
		foreach ( $entries as $entry ) {
			echo '<li>' . esc_html( $entry['carrier'] ) . ': ';
			if ( ! empty( $entry['url'] ) ) {
				echo '<a href="' . esc_url( $entry['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $entry['number'] ) . '</a>';
			} else {
				echo esc_html( $entry['number'] );
			}
			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * Customer order page.
	 *
	 * @param WC_Order $order Order.
	 */
	public static function show_on_order_page( $order ) {
		if ( $order instanceof WC_Order ) {
			self::print_html( $order );
		}
	}

	/**
	 * Customer emails.
	 *
	 * @param WC_Order $order         Order.
	 * @param bool     $sent_to_admin Whether the email goes to the shop owner.
	 * @param bool     $plain_text    Plain text email.
	 */
	public static function show_in_email( $order, $sent_to_admin = false, $plain_text = false ) {
		if ( $sent_to_admin || ! $order instanceof WC_Order ) {
			return;
		}
		if ( $plain_text ) {
			foreach ( self::get_entries( $order ) as $entry ) {
				// Plain text email: no HTML, so strip tags instead of escaping entities.
				echo "\n" . sanitize_text_field( $entry['carrier'] . ': ' . $entry['number'] ) . ( ! empty( $entry['url'] ) ? ' ' . esc_url_raw( $entry['url'] ) : '' ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text email.
			}
			return;
		}
		self::print_html( $order );
	}
}
