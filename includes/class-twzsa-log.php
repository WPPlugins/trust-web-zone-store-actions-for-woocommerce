<?php
/**
 * Activity log and approval queue storage.
 *
 * One table holds both: every action is a row, and rows waiting for a
 * decision have the status "pending".
 *
 * @package TrustWebZoneStoreActions
 */

defined( 'ABSPATH' ) || exit;

/**
 * Log storage.
 */
class TWZSA_Log {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'twzsa_purge_log', array( __CLASS__, 'purge' ) );
	}

	/**
	 * Table name.
	 *
	 * @return string
	 */
	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'twzsa_log';
	}

	/**
	 * Create or update the table.
	 *
	 * Database errors are kept out of the page (they would count as
	 * "unexpected output" during activation) and written to the debug log instead.
	 *
	 * @return bool True when the table exists afterwards.
	 */
	public static function create_table() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table   = self::table();
		$collate = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_gmt datetime NOT NULL,
  user_id bigint(20) unsigned NOT NULL DEFAULT 0,
  source varchar(20) NOT NULL DEFAULT '',
  action varchar(40) NOT NULL DEFAULT '',
  status varchar(20) NOT NULL DEFAULT '',
  object_id bigint(20) unsigned NOT NULL DEFAULT 0,
  reason text NULL,
  input longtext NULL,
  result longtext NULL,
  decided_by bigint(20) unsigned NOT NULL DEFAULT 0,
  decided_gmt datetime NULL,
  PRIMARY KEY  (id),
  KEY status (status),
  KEY created_gmt (created_gmt)
) {$collate};";

		$suppressed = $wpdb->suppress_errors( true );
		ob_start();
		dbDelta( $sql );
		ob_end_clean();
		$wpdb->suppress_errors( $suppressed );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$exists = ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) );

		if ( ! $exists && defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug-only diagnostics.
			error_log( 'Trust Web Zone Store Actions: could not create table ' . $table . ': ' . $wpdb->last_error );
		}

		return $exists;
	}

	/**
	 * Add a row.
	 *
	 * @param array $row Values: source, action, status, object_id, reason, input, result.
	 * @return int Row id, or 0 on failure.
	 */
	public static function add( $row ) {
		global $wpdb;

		$row = wp_parse_args(
			$row,
			array(
				'user_id'   => get_current_user_id(),
				'source'    => 'agent',
				'action'    => '',
				'status'    => 'done',
				'object_id' => 0,
				'reason'    => '',
				'input'     => array(),
				'result'    => array(),
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$ok = $wpdb->insert(
			self::table(),
			array(
				'created_gmt' => gmdate( 'Y-m-d H:i:s' ),
				'user_id'     => absint( $row['user_id'] ),
				'source'      => sanitize_key( $row['source'] ),
				'action'      => sanitize_key( $row['action'] ),
				'status'      => sanitize_key( $row['status'] ),
				'object_id'   => absint( $row['object_id'] ),
				'reason'      => sanitize_text_field( (string) $row['reason'] ),
				'input'       => wp_json_encode( $row['input'] ),
				'result'      => wp_json_encode( $row['result'] ),
			),
			array( '%s', '%d', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);

		return $ok ? (int) $wpdb->insert_id : 0;
	}

	/**
	 * Get one row.
	 *
	 * @param int $id Row id.
	 * @return object|null
	 */
	public static function get( $id ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM %i WHERE id = %d', $table, absint( $id ) ) );
	}

	/**
	 * Update the outcome of a row.
	 *
	 * @param int    $id     Row id.
	 * @param string $status New status.
	 * @param array  $result Result data.
	 * @param int    $decided_by User who decided, 0 if none.
	 */
	public static function update_status( $id, $status, $result = array(), $decided_by = 0 ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			self::table(),
			array(
				'status'      => sanitize_key( $status ),
				'result'      => wp_json_encode( $result ),
				'decided_by'  => absint( $decided_by ),
				'decided_gmt' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'id' => absint( $id ) ),
			array( '%s', '%s', '%d', '%s' ),
			array( '%d' )
		);
	}

	/**
	 * Take a pending row so only one caller can run it.
	 *
	 * @param int $id Row id.
	 * @return bool True when this call changed the row from pending to processing.
	 */
	public static function claim( $id ) {
		global $wpdb;
		$table = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$changed = $wpdb->query( $wpdb->prepare( 'UPDATE %i SET status = %s WHERE id = %d AND status = %s', $table, 'processing', absint( $id ), 'pending' ) );
		return 1 === (int) $changed;
	}

	/**
	 * Counts for the overview cards.
	 *
	 * @param int $days Look back this many days.
	 * @return array total, agent, admin, done, problems.
	 */
	public static function summary( $days = 7 ) {
		global $wpdb;
		$table  = self::table();
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - max( 1, absint( $days ) ) * DAY_IN_SECONDS );
		$out    = array(
			'total'    => 0,
			'agent'    => 0,
			'admin'    => 0,
			'done'     => 0,
			'problems' => 0,
		);
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT source, status, COUNT(*) AS total FROM %i WHERE created_gmt >= %s GROUP BY source, status', $table, $cutoff ) );
		foreach ( (array) $rows as $row ) {
			$n               = (int) $row->total;
			$out['total']   += $n;
			if ( 'agent' === $row->source ) {
				$out['agent'] += $n;
			} elseif ( 'admin' === $row->source ) {
				$out['admin'] += $n;
			}
			if ( 'done' === $row->status ) {
				$out['done'] += $n;
			} elseif ( in_array( $row->status, array( 'failed', 'rejected' ), true ) ) {
				$out['problems'] += $n;
			}
		}
		return $out;
	}

	/**
	 * List rows, newest first.
	 *
	 * @param string $status   Status filter, or empty for all.
	 * @param int    $per_page Rows per page.
	 * @param int    $page     Page number, from 1.
	 * @return array
	 */
	public static function query( $status = '', $per_page = 25, $page = 1 ) {
		global $wpdb;
		$table  = self::table();
		$limit  = max( 1, absint( $per_page ) );
		$offset = max( 0, ( absint( $page ) - 1 ) * $limit );

		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE status = %s ORDER BY id DESC LIMIT %d OFFSET %d', $table, $status, $limit, $offset ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY id DESC LIMIT %d OFFSET %d', $table, $limit, $offset ) );
	}

	/**
	 * Count rows.
	 *
	 * @param string $status Status filter, or empty for all.
	 * @return int
	 */
	public static function count( $status = '' ) {
		global $wpdb;
		$table = self::table();
		if ( '' !== $status ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
			return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i WHERE status = %s', $table, $status ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $table ) );
	}

	/**
	 * Delete old finished rows. Pending requests are kept.
	 */
	public static function purge() {
		global $wpdb;
		$settings = TWZSA_Plugin::settings();
		$days     = max( 7, absint( $settings['log_days'] ) );
		$cutoff   = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
		$table    = self::table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE status <> %s AND created_gmt < %s', $table, 'pending', $cutoff ) );
	}
}
