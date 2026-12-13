<?php
/**
 * Admin screens for the approval queue and the activity log.
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin.
 */
class TWZSA_Admin {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_post_twzsa_decide', array( __CLASS__, 'handle_decision' ) );
		add_filter( 'removable_query_args', array( __CLASS__, 'removable_query_args' ) );
	}

	/**
	 * Remove the result flag from the address bar so the notice does not come back on refresh.
	 *
	 * @param array $args Query args.
	 * @return array
	 */
	public static function removable_query_args( $args ) {
		$args[] = 'twzsa_msg';
		return $args;
	}

	/**
	 * Handle Approve and Reject buttons.
	 */
	public static function handle_decision() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'trust-web-zone-store-actions-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
		// The id is part of the nonce action, so it is read first and checked on the next line.
		$id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing
		check_admin_referer( 'twzsa_decide_' . $id );
		$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';

		$msg = 'failed';
		if ( 'approve' === $decision ) {
			$result = TWZSA_Actions::approve( $id );
			$msg    = is_wp_error( $result ) ? 'failed' : 'approved';
		} elseif ( 'reject' === $decision ) {
			$msg = TWZSA_Actions::reject( $id ) ? 'rejected' : 'failed';
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'page'     => 'twzsa-settings',
					'tab'      => 'approvals',
					'twzsa_msg' => $msg,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Small coloured status label. The returned HTML is already escaped.
	 *
	 * @param string $status Status key.
	 * @return string
	 */
	public static function badge( $status ) {
		$labels = array(
			'done'       => __( 'Done', 'trust-web-zone-store-actions-for-woocommerce' ),
			'pending'    => __( 'Waiting', 'trust-web-zone-store-actions-for-woocommerce' ),
			'processing' => __( 'Running', 'trust-web-zone-store-actions-for-woocommerce' ),
			'failed'     => __( 'Failed', 'trust-web-zone-store-actions-for-woocommerce' ),
			'rejected'   => __( 'Rejected', 'trust-web-zone-store-actions-for-woocommerce' ),
		);
		$key    = sanitize_key( $status );
		$label  = isset( $labels[ $key ] ) ? $labels[ $key ] : ucfirst( $key );
		return '<span class="twzsa-badge twzsa-badge--' . esc_attr( $key ) . '">' . esc_html( $label ) . '</span>';
	}

	/**
	 * Turn stored JSON into short readable text.
	 *
	 * @param string $json JSON string.
	 * @return string
	 */
	private static function summarize( $json ) {
		$data = json_decode( (string) $json, true );
		if ( ! is_array( $data ) || ! $data ) {
			return '';
		}
		$parts = array();
		foreach ( $data as $key => $value ) {
			if ( 'reason' === $key ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$value = wp_json_encode( $value );
			} elseif ( is_bool( $value ) ) {
				$value = $value ? 'yes' : 'no';
			}
			$parts[] = $key . ': ' . $value;
		}
		return mb_substr( implode( ', ', $parts ), 0, 300 );
	}

	/**
	 * Details cell: the result of an action, or what was asked for when there is no result.
	 *
	 * @param object $row Log row.
	 * @return string
	 */
	private static function details( $row ) {
		$out = self::summarize( isset( $row->result ) ? $row->result : '' );
		if ( '' === $out ) {
			$out = self::summarize( isset( $row->input ) ? $row->input : '' );
		}
		return $out;
	}

	/**
	 * Label for an action key.
	 *
	 * @param string $action Action key.
	 * @return string
	 */
	private static function action_label( $action ) {
		$defs = TWZSA_Actions::definitions();
		return isset( $defs[ $action ] ) ? $defs[ $action ]['label'] : $action;
	}

	/**
	 * Name of the user behind a row.
	 *
	 * @param object $row Log row.
	 * @return string
	 */
	private static function who( $row ) {
		$user = $row->user_id ? get_userdata( (int) $row->user_id ) : false;
		$name = $user ? $user->display_name : __( 'unknown', 'trust-web-zone-store-actions-for-woocommerce' );
		if ( 'agent' === $row->source ) {
			/* translators: %s: user name the AI assistant signed in as. */
			return sprintf( __( 'AI assistant (as %s)', 'trust-web-zone-store-actions-for-woocommerce' ), $name );
		}
		return $name;
	}

	/**
	 * Format a stored GMT time in the site time zone.
	 *
	 * @param string $gmt GMT datetime.
	 * @return string
	 */
	private static function when( $gmt ) {
		if ( empty( $gmt ) ) {
			return '';
		}
		$ts = strtotime( $gmt . ' UTC' );
		return $ts ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) : '';
	}

	/**
	 * Friendly empty state.
	 *
	 * @param string $icon Dashicon name without the prefix.
	 * @param string $text Message.
	 */
	private static function empty_state( $icon, $text ) {
		echo '<div class="twzsa-empty"><span class="dashicons dashicons-' . esc_attr( $icon ) . '" aria-hidden="true"></span><p>' . esc_html( $text ) . '</p></div>';
	}

	/**
	 * Table of log rows. Used by the log tab and the overview.
	 *
	 * @param array $rows Log rows.
	 */
	public static function render_log_table( $rows ) {
		?>
		<div class="twzsa-scroll">
		<table class="twzsa-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'When', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Who', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Action', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Status', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Reason', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Details', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( self::when( $row->created_gmt ) ); ?></td>
					<td><?php echo esc_html( self::who( $row ) ); ?></td>
					<td><?php echo esc_html( self::action_label( $row->action ) ); ?><?php echo $row->object_id ? ' <small>#' . esc_html( $row->object_id ) . '</small>' : ''; ?></td>
					<td><?php echo wp_kses_post( self::badge( $row->status ) ); ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td><small><?php echo esc_html( self::details( $row ) ); ?></small></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		<?php
	}

	/**
	 * Approvals tab.
	 */
	public static function render_approvals() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only message code.
		$msg   = isset( $_GET['twzsa_msg'] ) ? sanitize_key( wp_unslash( $_GET['twzsa_msg'] ) ) : '';
		$texts = array(
			'approved' => array( 'success', __( 'Approved and done.', 'trust-web-zone-store-actions-for-woocommerce' ) ),
			'rejected' => array( 'info', __( 'Request rejected.', 'trust-web-zone-store-actions-for-woocommerce' ) ),
			'failed'   => array( 'error', __( 'That request could not be completed. See the activity log for the reason.', 'trust-web-zone-store-actions-for-woocommerce' ) ),
		);
		if ( isset( $texts[ $msg ] ) ) {
			echo '<div class="notice is-dismissible notice-' . esc_attr( $texts[ $msg ][0] ) . '"><p>' . esc_html( $texts[ $msg ][1] ) . '</p></div>';
		}

		$rows = TWZSA_Log::query( 'pending', 50, 1 );
		echo '<div class="twzsa-card"><h2>' . esc_html__( 'Waiting for your approval', 'trust-web-zone-store-actions-for-woocommerce' ) . '</h2>';
		echo '<p class="twzsa-lead">' . esc_html__( 'Nothing below has happened yet. Approve to run it, or reject to throw it away.', 'trust-web-zone-store-actions-for-woocommerce' ) . '</p>';
		if ( ! $rows ) {
			self::empty_state( 'yes-alt', __( 'Nothing is waiting. When an AI assistant asks to do something you set to "Needs my approval", it appears here.', 'trust-web-zone-store-actions-for-woocommerce' ) );
			echo '</div>';
			return;
		}
		?>
		<div class="twzsa-scroll">
		<table class="twzsa-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Requested', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Action', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Details', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Reason given', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
					<th><?php esc_html_e( 'Decision', 'trust-web-zone-store-actions-for-woocommerce' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( self::when( $row->created_gmt ) ); ?><br><small><?php echo esc_html( self::who( $row ) ); ?></small></td>
					<td><strong><?php echo esc_html( self::action_label( $row->action ) ); ?></strong></td>
					<td><?php echo esc_html( self::summarize( $row->input ) ); ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td>
						<form class="twzsa-decide" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
							<input type="hidden" name="action" value="twzsa_decide">
							<input type="hidden" name="request_id" value="<?php echo esc_attr( $row->id ); ?>">
							<?php wp_nonce_field( 'twzsa_decide_' . (int) $row->id ); ?>
							<button type="submit" name="decision" value="approve" class="button button-primary"><?php esc_html_e( 'Approve', 'trust-web-zone-store-actions-for-woocommerce' ); ?></button>
							<button type="submit" name="decision" value="reject" class="button"><?php esc_html_e( 'Reject', 'trust-web-zone-store-actions-for-woocommerce' ); ?></button>
						</form>
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		</div>
		</div>
		<?php
	}

	/**
	 * Activity log tab.
	 */
	public static function render_log() {
		$per_page = 25;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- page number only.
		$page  = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
		$total = TWZSA_Log::count();
		$rows  = TWZSA_Log::query( '', $per_page, $page );

		echo '<div class="twzsa-card"><h2>' . esc_html__( 'Activity log', 'trust-web-zone-store-actions-for-woocommerce' ) . '</h2>';
		echo '<p class="twzsa-lead">' . esc_html__( 'Everything done through Trust Web Zone Store Actions, by you or by an AI assistant, newest first.', 'trust-web-zone-store-actions-for-woocommerce' ) . '</p>';
		if ( ! $rows ) {
			self::empty_state( 'list-view', __( 'Nothing has been recorded yet.', 'trust-web-zone-store-actions-for-woocommerce' ) );
			echo '</div>';
			return;
		}
		self::render_log_table( $rows );

		$links = paginate_links(
			array(
				'base'      => add_query_arg( 'paged', '%#%' ),
				'format'    => '',
				'current'   => $page,
				'total'     => (int) ceil( $total / $per_page ),
				'prev_text' => '&laquo;',
				'next_text' => '&raquo;',
			)
		);
		if ( $links ) {
			echo '<div class="twzsa-pager">' . wp_kses_post( $links ) . '</div>';
		}
		echo '</div>';
	}
}
