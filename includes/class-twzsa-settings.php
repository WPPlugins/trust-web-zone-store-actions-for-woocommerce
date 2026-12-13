<?php
/**
 * The Trust Web Zone Store Actions dashboard (WooCommerce > TWZ Store Actions): overview, settings, approvals and the activity log.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Settings.
 */
class TWZSA_Settings {

	/**
	 * Screen hook suffix of our page, used to load the stylesheet only there.
	 *
	 * @var string
	 */
	private static $screen = '';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( TWZSA_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the page under the WooCommerce menu.
	 */
	public static function menu() {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Trust Web Zone Store Actions', 'trust-web-zone-store-actions-for-woocommerce' ),
			__( 'TWZ Store Actions', 'trust-web-zone-store-actions-for-woocommerce' ),
			'manage_woocommerce',
			'twzsa-settings',
			array( __CLASS__, 'render' )
		);
		self::$screen = is_string( $hook ) ? $hook : '';
	}

	/**
	 * Load the dashboard stylesheet on our page only.
	 *
	 * @param string $hook Current admin screen hook suffix.
	 */
	public static function assets( $hook ) {
		if ( '' === self::$screen || self::$screen !== $hook ) {
			return;
		}
		wp_enqueue_style( 'twzsa-admin', plugins_url( 'assets/admin.css', TWZSA_FILE ), array( 'dashicons' ), TWZSA_VERSION );
	}

	/**
	 * Register the option.
	 */
	public static function register() {
		register_setting(
			'twzsa_settings_group',
			'twzsa_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize' ),
				'default'           => TWZSA_Plugin::defaults(),
			)
		);
	}

	/**
	 * Settings link on the Plugins screen.
	 *
	 * @param array $links Existing links.
	 * @return array
	 */
	public static function action_links( $links ) {
		$url = admin_url( 'admin.php?page=twzsa-settings' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'trust-web-zone-store-actions-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Sanitize submitted values.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$input    = is_array( $input ) ? $input : array();
		$defaults = TWZSA_Plugin::defaults();
		$out      = array();

		foreach ( array( 'mod_order_tools', 'mod_tracking', 'delete_on_uninstall' ) as $flag ) {
			$out[ $flag ] = empty( $input[ $flag ] ) ? 0 : 1;
		}

		$out['modes'] = array();
		$submitted    = isset( $input['modes'] ) && is_array( $input['modes'] ) ? $input['modes'] : array();
		foreach ( TWZSA_Plugin::action_keys() as $key => $writes ) {
			$mode                 = isset( $submitted[ $key ] ) ? sanitize_key( $submitted[ $key ] ) : 'off';
			$allowed              = $writes ? array( 'off', 'auto', 'approval' ) : array( 'off', 'auto' );
			$out['modes'][ $key ] = in_array( $mode, $allowed, true ) ? $mode : 'off';
		}

		$out['max_coupon_percent'] = isset( $input['max_coupon_percent'] ) ? min( 100, max( 1, absint( $input['max_coupon_percent'] ) ) ) : $defaults['max_coupon_percent'];
		$out['max_coupon_days']    = isset( $input['max_coupon_days'] ) ? min( 365, max( 1, absint( $input['max_coupon_days'] ) ) ) : $defaults['max_coupon_days'];
		$out['max_stock_change']   = isset( $input['max_stock_change'] ) ? min( 100000, max( 1, absint( $input['max_stock_change'] ) ) ) : $defaults['max_stock_change'];
		$out['log_days']           = isset( $input['log_days'] ) ? min( 3650, max( 7, absint( $input['log_days'] ) ) ) : $defaults['log_days'];

		return $out;
	}

	/**
	 * Dashicon for each action.
	 *
	 * @param string $key Action key.
	 * @return string
	 */
	private static function icon( $key ) {
		$icons = array(
			'duplicate_order' => 'admin-page',
			'add_tracking'    => 'location-alt',
			'adjust_stock'    => 'database',
			'create_coupon'   => 'tickets-alt',
			'low_stock'       => 'warning',
			'sales_summary'   => 'chart-bar',
		);
		return isset( $icons[ $key ] ) ? $icons[ $key ] : 'admin-generic';
	}

	/**
	 * How many AI actions are switched on.
	 *
	 * @return int
	 */
	private static function ai_on_count() {
		$count = 0;
		foreach ( array_keys( TWZSA_Plugin::action_keys() ) as $key ) {
			if ( 'off' !== TWZSA_Plugin::mode( $key ) ) {
				++$count;
			}
		}
		return $count;
	}

	/**
	 * Render the page shell and the chosen tab.
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- tab choice only.
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$tabs = array(
			'overview'  => __( 'Overview', 'trust-web-zone-store-actions-for-woocommerce' ),
			'settings'  => __( 'Settings', 'trust-web-zone-store-actions-for-woocommerce' ),
			'approvals' => __( 'Approvals', 'trust-web-zone-store-actions-for-woocommerce' ),
			'log'       => __( 'Activity log', 'trust-web-zone-store-actions-for-woocommerce' ),
		);
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'overview';
		}
		$pending  = TWZSA_Log::count( 'pending' );
		$ai_on    = self::ai_on_count();
		$ai_total = count( TWZSA_Plugin::action_keys() );

		echo '<div class="wrap twzsa-wrap"><h1 class="screen-reader-text">' . esc_html__( 'Trust Web Zone Store Actions', 'trust-web-zone-store-actions-for-woocommerce' ) . '</h1>';
		settings_errors();
		?>
		<header class="twzsa-hero">
			<div class="twzsa-brand">
				<span class="twzsa-mark"><span class="dashicons dashicons-store" aria-hidden="true"></span></span>
				<div>
					<p class="twzsa-title"><?php esc_html_e( 'Trust Web Zone Store Actions', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
					<p class="twzsa-sub"><?php esc_html_e( 'Order tools, plus store actions an AI assistant can run only inside your rules.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				</div>
			</div>
			<div class="twzsa-pills">
				<span class="twzsa-pill <?php echo $ai_on ? 'twzsa-pill--on' : ''; ?>">
					<?php
					if ( $ai_on ) {
						/* translators: 1: number of AI actions switched on, 2: total number of AI actions. */
						echo esc_html( sprintf( __( 'AI assistants: %1$d of %2$d actions on', 'trust-web-zone-store-actions-for-woocommerce' ), $ai_on, $ai_total ) );
					} else {
						esc_html_e( 'AI assistants: all actions off', 'trust-web-zone-store-actions-for-woocommerce' );
					}
					?>
				</span>
				<span class="twzsa-pill twzsa-pill--plain"><?php echo esc_html( 'v' . TWZSA_VERSION ); ?></span>
			</div>
		</header>
		<?php
		echo '<nav class="twzsa-tabs" aria-label="' . esc_attr__( 'Trust Web Zone Store Actions sections', 'trust-web-zone-store-actions-for-woocommerce' ) . '">';
		foreach ( $tabs as $slug => $label ) {
			$url   = add_query_arg(
				array(
					'page' => 'twzsa-settings',
					'tab'  => $slug,
				),
				admin_url( 'admin.php' )
			);
			$class = 'twzsa-tab' . ( $slug === $tab ? ' is-active' : '' );
			echo '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . ( $slug === $tab ? ' aria-current="page"' : '' ) . '>' . esc_html( $label );
			if ( 'approvals' === $slug && $pending > 0 ) {
				echo '<span class="twzsa-count">' . esc_html( number_format_i18n( $pending ) ) . '</span>';
			}
			echo '</a>';
		}
		echo '</nav>';

		if ( 'approvals' === $tab ) {
			TWZSA_Admin::render_approvals();
		} elseif ( 'log' === $tab ) {
			TWZSA_Admin::render_log();
		} elseif ( 'settings' === $tab ) {
			self::render_settings();
		} else {
			self::render_overview( $pending );
		}
		echo '</div>';
	}

	/**
	 * Overview tab: what happened, what is waiting, and what each feature does.
	 *
	 * @param int $pending Requests waiting for approval.
	 */
	private static function render_overview( $pending ) {
		$stats    = TWZSA_Log::summary( 7 );
		$ai_on    = self::ai_on_count();
		$ai_total = count( TWZSA_Plugin::action_keys() );
		$base     = admin_url( 'admin.php?page=twzsa-settings' );
		$recent   = TWZSA_Log::query( '', 5, 1 );

		$on  = '<span class="twzsa-badge twzsa-badge--on">' . esc_html__( 'On', 'trust-web-zone-store-actions-for-woocommerce' ) . '</span>';
		$off = '<span class="twzsa-badge twzsa-badge--off">' . esc_html__( 'Off', 'trust-web-zone-store-actions-for-woocommerce' ) . '</span>';
		?>
		<?php if ( ! TWZSA_Abilities::available() ) : ?>
			<div class="twzsa-note">
				<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
				<span><?php esc_html_e( 'This site runs a WordPress version without the Abilities API (WordPress 6.9 or newer). The order tools work now. AI assistant actions start working after you update WordPress.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span>
			</div>
		<?php endif; ?>

		<div class="twzsa-stats">
			<div class="twzsa-stat">
				<div class="twzsa-stat__label"><?php esc_html_e( 'Actions, last 7 days', 'trust-web-zone-store-actions-for-woocommerce' ); ?></div>
				<div class="twzsa-stat__value"><?php echo esc_html( number_format_i18n( $stats['total'] ) ); ?></div>
				<div class="twzsa-stat__note">
					<?php
					/* translators: 1: actions done by store staff, 2: actions requested by AI assistants. */
					echo esc_html( sprintf( __( '%1$d by your team, %2$d by AI', 'trust-web-zone-store-actions-for-woocommerce' ), $stats['admin'], $stats['agent'] ) );
					?>
				</div>
			</div>
			<div class="twzsa-stat <?php echo $pending ? 'twzsa-stat--amber' : ''; ?>">
				<div class="twzsa-stat__label"><?php esc_html_e( 'Waiting for approval', 'trust-web-zone-store-actions-for-woocommerce' ); ?></div>
				<div class="twzsa-stat__value"><?php echo esc_html( number_format_i18n( $pending ) ); ?></div>
				<div class="twzsa-stat__note">
					<?php if ( $pending ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'tab', 'approvals', $base ) ); ?>"><?php esc_html_e( 'Review now', 'trust-web-zone-store-actions-for-woocommerce' ); ?></a>
					<?php else : ?>
						<?php esc_html_e( 'Nothing needs you', 'trust-web-zone-store-actions-for-woocommerce' ); ?>
					<?php endif; ?>
				</div>
			</div>
			<div class="twzsa-stat twzsa-stat--green">
				<div class="twzsa-stat__label"><?php esc_html_e( 'Completed', 'trust-web-zone-store-actions-for-woocommerce' ); ?></div>
				<div class="twzsa-stat__value"><?php echo esc_html( number_format_i18n( $stats['done'] ) ); ?></div>
				<div class="twzsa-stat__note"><?php esc_html_e( 'finished without problems', 'trust-web-zone-store-actions-for-woocommerce' ); ?></div>
			</div>
			<div class="twzsa-stat <?php echo $stats['problems'] ? 'twzsa-stat--red' : ''; ?>">
				<div class="twzsa-stat__label"><?php esc_html_e( 'Refused or failed', 'trust-web-zone-store-actions-for-woocommerce' ); ?></div>
				<div class="twzsa-stat__value"><?php echo esc_html( number_format_i18n( $stats['problems'] ) ); ?></div>
				<div class="twzsa-stat__note">
					<?php if ( $stats['problems'] ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'tab', 'log', $base ) ); ?>"><?php esc_html_e( 'See why', 'trust-web-zone-store-actions-for-woocommerce' ); ?></a>
					<?php else : ?>
						<?php esc_html_e( 'All clear', 'trust-web-zone-store-actions-for-woocommerce' ); ?>
					<?php endif; ?>
				</div>
			</div>
		</div>

		<div class="twzsa-features">
			<div class="twzsa-feature">
				<div class="twzsa-feature__head">
					<span class="twzsa-ico"><span class="dashicons dashicons-admin-page" aria-hidden="true"></span></span>
					<?php echo wp_kses_post( TWZSA_Plugin::enabled( 'mod_order_tools' ) ? $on : $off ); ?>
				</div>
				<h3><?php esc_html_e( 'Duplicate orders', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Copy an order into a new pending order from the order screen, or select many in the order list. Items, addresses, shipping and totals are copied. Nothing is marked as paid.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<a class="twzsa-link" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base ) ); ?>"><?php esc_html_e( 'Change in settings', 'trust-web-zone-store-actions-for-woocommerce' ); ?></a>
			</div>
			<div class="twzsa-feature">
				<div class="twzsa-feature__head">
					<span class="twzsa-ico twzsa-ico--blue"><span class="dashicons dashicons-location-alt" aria-hidden="true"></span></span>
					<?php echo wp_kses_post( TWZSA_Plugin::enabled( 'mod_tracking' ) ? $on : $off ); ?>
				</div>
				<h3><?php esc_html_e( 'Shipment tracking', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Add a carrier and tracking number to any order. Your customer sees it on their order page and in their order emails, so they stop asking where the parcel is.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<a class="twzsa-link" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base ) ); ?>"><?php esc_html_e( 'Change in settings', 'trust-web-zone-store-actions-for-woocommerce' ); ?></a>
			</div>
			<div class="twzsa-feature">
				<div class="twzsa-feature__head">
					<span class="twzsa-ico twzsa-ico--navy"><span class="dashicons dashicons-superhero-alt" aria-hidden="true"></span></span>
					<?php
					if ( $ai_on ) {
						/* translators: 1: number of AI actions switched on, 2: total number of AI actions. */
						echo '<span class="twzsa-badge twzsa-badge--on">' . esc_html( sprintf( __( '%1$d of %2$d on', 'trust-web-zone-store-actions-for-woocommerce' ), $ai_on, $ai_total ) ) . '</span>';
					} else {
						echo wp_kses_post( $off );
					}
					?>
				</div>
				<h3><?php esc_html_e( 'AI assistant actions', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h3>
				<p><?php esc_html_e( 'Lets a connected AI assistant such as Claude run a short list of store tasks. You choose each one, set the limits, and can make any of them wait for your approval.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<a class="twzsa-link" href="<?php echo esc_url( add_query_arg( 'tab', 'settings', $base ) ); ?>"><?php esc_html_e( 'Choose what it may do', 'trust-web-zone-store-actions-for-woocommerce' ); ?></a>
			</div>
		</div>

		<div class="twzsa-card">
			<h2><?php esc_html_e( 'What happens when an assistant asks for something', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
			<p class="twzsa-lead"><?php esc_html_e( 'Every request goes through the same four checks, in this order.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
			<ol class="twzsa-steps">
				<li><span class="twzsa-step-n">1</span><strong><?php esc_html_e( 'Is it switched on?', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong><span class="twzsa-step-t"><?php esc_html_e( 'Actions that are off are refused, and assistants never see them.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span></li>
				<li><span class="twzsa-step-n">2</span><strong><?php esc_html_e( 'Is the user allowed?', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong><span class="twzsa-step-t"><?php esc_html_e( 'The assistant only has the rights of the WordPress user it signs in as.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span></li>
				<li><span class="twzsa-step-n">3</span><strong><?php esc_html_e( 'Is it within your limits?', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong><span class="twzsa-step-t"><?php esc_html_e( 'A reason is required, and discounts, days and stock changes are capped.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span></li>
				<li><span class="twzsa-step-n">4</span><strong><?php esc_html_e( 'Run now, or wait for you', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong><span class="twzsa-step-t"><?php esc_html_e( 'Either way it is written to the activity log.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span></li>
			</ol>
		</div>

		<div class="twzsa-card">
			<h2><?php esc_html_e( 'Recent activity', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
			<?php
			if ( $recent ) {
				TWZSA_Admin::render_log_table( $recent );
				echo '<p class="twzsa-pager"><a href="' . esc_url( add_query_arg( 'tab', 'log', $base ) ) . '">' . esc_html__( 'View the full activity log', 'trust-web-zone-store-actions-for-woocommerce' ) . '</a></p>';
			} else {
				echo '<div class="twzsa-empty"><span class="dashicons dashicons-chart-line" aria-hidden="true"></span><p>' . esc_html__( 'Nothing yet. Duplicate an order or add tracking and it shows up here.', 'trust-web-zone-store-actions-for-woocommerce' ) . '</p></div>';
			}
			?>
		</div>
		<?php
	}

	/**
	 * Settings tab.
	 */
	private static function render_settings() {
		$s      = TWZSA_Plugin::settings();
		$defs   = TWZSA_Actions::definitions();
		$writes = TWZSA_Plugin::action_keys();
		$labels = array(
			'off'      => __( 'Off', 'trust-web-zone-store-actions-for-woocommerce' ),
			'auto'     => __( 'Run now', 'trust-web-zone-store-actions-for-woocommerce' ),
			'approval' => __( 'Ask me', 'trust-web-zone-store-actions-for-woocommerce' ),
		);
		?>
		<form method="post" action="options.php">
			<?php settings_fields( 'twzsa_settings_group' ); ?>

			<div class="twzsa-card">
				<h2><?php esc_html_e( 'Order screen tools', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
				<p class="twzsa-lead"><?php esc_html_e( 'These work on their own. No AI needed.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<label class="twzsa-switch">
					<input type="checkbox" name="twzsa_settings[mod_order_tools]" value="1" <?php checked( 1, (int) $s['mod_order_tools'] ); ?>>
					<span class="twzsa-track" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e( 'Duplicate orders', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong>
						<small><?php esc_html_e( 'Adds "Duplicate this order" to the order screen and "Duplicate orders" to the bulk actions on the order list.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</span>
				</label>
				<label class="twzsa-switch">
					<input type="checkbox" name="twzsa_settings[mod_tracking]" value="1" <?php checked( 1, (int) $s['mod_tracking'] ); ?>>
					<span class="twzsa-track" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e( 'Shipment tracking', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong>
						<small><?php esc_html_e( 'Adds a tracking box to orders. Customers see tracking on their order page and in order emails.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</span>
				</label>
			</div>

			<div class="twzsa-card">
				<h2><?php esc_html_e( 'AI assistant actions', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
				<p class="twzsa-lead"><?php esc_html_e( 'Every action starts Off, and an action that is Off is hidden from assistants. "Run now" does it straight away. "Ask me" saves the request in Approvals until you approve it.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<?php if ( ! TWZSA_Abilities::available() ) : ?>
					<div class="twzsa-note">
						<span class="dashicons dashicons-info-outline" aria-hidden="true"></span>
						<span><?php esc_html_e( 'This site runs a WordPress version without the Abilities API (WordPress 6.9 or newer). These choices take effect after you update WordPress.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span>
					</div>
				<?php endif; ?>
				<div class="twzsa-actions">
					<?php foreach ( $defs as $key => $def ) : ?>
						<?php $current = $s['modes'][ $key ]; ?>
						<div class="twzsa-action <?php echo esc_attr( 'is-' . $current ); ?>">
							<div class="twzsa-action__head">
								<span class="twzsa-ico"><span class="dashicons dashicons-<?php echo esc_attr( self::icon( $key ) ); ?>" aria-hidden="true"></span></span>
								<div>
									<h3><?php echo esc_html( $def['label'] ); ?></h3>
									<p><?php echo esc_html( $def['description'] ); ?></p>
								</div>
							</div>
							<div>
								<?php if ( $writes[ $key ] ) : ?>
									<span class="twzsa-badge twzsa-badge--write"><?php esc_html_e( 'Changes your store', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span>
								<?php else : ?>
									<span class="twzsa-badge twzsa-badge--read"><?php esc_html_e( 'Read only', 'trust-web-zone-store-actions-for-woocommerce' ); ?></span>
								<?php endif; ?>
							</div>
							<div class="twzsa-seg" role="radiogroup" aria-label="<?php echo esc_attr( $def['label'] ); ?>">
								<?php foreach ( $labels as $value => $label ) : ?>
									<?php
									if ( 'approval' === $value && ! $writes[ $key ] ) {
										continue;
									}
									?>
									<label>
										<input type="radio" name="twzsa_settings[modes][<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?>>
										<span><?php echo esc_html( $label ); ?></span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<div class="twzsa-card">
				<h2><?php esc_html_e( 'Limits', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
				<p class="twzsa-lead"><?php esc_html_e( 'Requests above a limit are refused, however the action is set.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
				<div class="twzsa-fields">
					<div class="twzsa-field">
						<label for="twzsa_max_pct"><?php esc_html_e( 'Largest coupon discount (%)', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
						<input id="twzsa_max_pct" type="number" min="1" max="100" name="twzsa_settings[max_coupon_percent]" value="<?php echo esc_attr( $s['max_coupon_percent'] ); ?>">
						<small><?php esc_html_e( 'An assistant cannot create a coupon above this.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</div>
					<div class="twzsa-field">
						<label for="twzsa_max_days"><?php esc_html_e( 'Longest coupon validity (days)', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
						<input id="twzsa_max_days" type="number" min="1" max="365" name="twzsa_settings[max_coupon_days]" value="<?php echo esc_attr( $s['max_coupon_days'] ); ?>">
						<small><?php esc_html_e( 'How long a new coupon may stay valid.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</div>
					<div class="twzsa-field">
						<label for="twzsa_max_stock"><?php esc_html_e( 'Largest stock change (units)', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
						<input id="twzsa_max_stock" type="number" min="1" max="100000" name="twzsa_settings[max_stock_change]" value="<?php echo esc_attr( $s['max_stock_change'] ); ?>">
						<small><?php esc_html_e( 'Per request, up or down.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</div>
				</div>
			</div>

			<div class="twzsa-card">
				<h2><?php esc_html_e( 'Data', 'trust-web-zone-store-actions-for-woocommerce' ); ?></h2>
				<div class="twzsa-fields">
					<div class="twzsa-field">
						<label for="twzsa_log_days"><?php esc_html_e( 'Keep the activity log for (days)', 'trust-web-zone-store-actions-for-woocommerce' ); ?></label>
						<input id="twzsa_log_days" type="number" min="7" max="3650" name="twzsa_settings[log_days]" value="<?php echo esc_attr( $s['log_days'] ); ?>">
						<small><?php esc_html_e( 'Older finished entries are deleted. Waiting requests are kept.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</div>
				</div>
				<label class="twzsa-switch">
					<input type="checkbox" name="twzsa_settings[delete_on_uninstall]" value="1" <?php checked( 1, (int) $s['delete_on_uninstall'] ); ?>>
					<span class="twzsa-track" aria-hidden="true"></span>
					<span>
						<strong><?php esc_html_e( 'Delete my data when the plugin is deleted', 'trust-web-zone-store-actions-for-woocommerce' ); ?></strong>
						<small><?php esc_html_e( 'Removes these settings and the activity log. Tracking saved on orders stays with the orders.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></small>
					</span>
				</label>
			</div>

			<div class="twzsa-savebar">
				<?php submit_button( __( 'Save changes', 'trust-web-zone-store-actions-for-woocommerce' ), 'primary', 'submit', false ); ?>
				<p><?php esc_html_e( 'Changes apply straight away.', 'trust-web-zone-store-actions-for-woocommerce' ); ?></p>
			</div>
		</form>
		<?php
	}
}
