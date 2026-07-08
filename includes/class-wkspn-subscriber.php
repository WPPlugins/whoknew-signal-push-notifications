<?php
/**
 * Subscriber storage and REST endpoint for WhoKnew Signal(tm).
 * Manages the wp_wkspn_subscribers custom table.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Subscriber storage and REST/AJAX endpoints.
 *
 * CRITICAL INVARIANT: The push endpoint URL is the sole subscriber identity.
 * upsert() matches and updates one row by endpoint only. deactivate() must
 * target one endpoint only. Never bulk-set status = inactive by user-agent,
 * IP, browser, platform, or user_id. Stale rows for a device are removed when
 * the push service returns 410 Gone.
 */
class WKSPN_Subscriber {

	/**
	 * Custom table name (without $wpdb->prefix).
	 */
	const TABLE = 'wkspn_subscribers';

	/**
	 * Constructor -- registers REST routes and AJAX handlers.
	 */
	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );
		add_action( 'wp_ajax_nopriv_wkspn_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_wkspn_subscribe', array( $this, 'ajax_subscribe' ) );
		add_action( 'wp_ajax_nopriv_wkspn_unsubscribe', array( $this, 'ajax_unsubscribe' ) );
		add_action( 'wp_ajax_wkspn_unsubscribe', array( $this, 'ajax_unsubscribe' ) );
	}

	// -----------------------------------------------------------------------
	// Database
	// -----------------------------------------------------------------------

	/**
	 * Create the subscribers table. Called on activation.
	 */
	public static function create_table() {
		global $wpdb;

		$table   = $wpdb->prefix . self::TABLE;
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id             BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			endpoint       TEXT                NOT NULL,
			p256dh         TEXT                NOT NULL,
			auth           VARCHAR(255)        NOT NULL,
			user_agent     VARCHAR(500)        DEFAULT '',
			browser        VARCHAR(100)        DEFAULT '',
			platform       VARCHAR(100)        DEFAULT '',
			user_id        BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			status         VARCHAR(20)         NOT NULL DEFAULT 'active',
			fail_count     TINYINT UNSIGNED    NOT NULL DEFAULT 0,
			last_failed_at DATETIME            NULL DEFAULT NULL,
			deactivated_at DATETIME            NULL DEFAULT NULL,
			created_at     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at     DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			UNIQUE KEY endpoint_hash (endpoint(191)),
			KEY user_id (user_id),
			KEY deactivated_at (deactivated_at),
			KEY status_id (status, id)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		update_option( 'wkspn_db_version', WKSPN_DB_VERSION );
	}

	// -----------------------------------------------------------------------
	// REST API routes
	// -----------------------------------------------------------------------

	/**
	 * Per-IP REST rate limit (transient bucket).
	 *
	 * @param string $bucket Rate-limit bucket name.
	 * @param int    $max    Max hits per window.
	 * @param int    $window Window length in seconds.
	 * @return bool True when under the limit.
	 */
	private static function rest_rate_limit( $bucket, $max = 5, $window = 600 ) {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		if ( '' === $ip ) {
			return true;
		}
		$key  = 'wkspn_rl_' . sanitize_key( $bucket ) . '_' . md5( $ip );
		$hits = (int) get_transient( $key );
		if ( $hits >= $max ) {
			return false;
		}
		set_transient( $key, $hits + 1, $window );
		return true;
	}

	/**
	 * Fetch a subscriber row by push endpoint URL.
	 *
	 * @param string $endpoint Push endpoint URL.
	 * @return object|null
	 */
	private static function get_endpoint_row( $endpoint ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status, user_id FROM {$table} WHERE endpoint = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$endpoint
			)
		);
	}

	/**
	 * Register REST routes for subscribe / unsubscribe.
	 */
	public function register_rest_routes() {
		register_rest_route(
			'wkspn/v1',
			'/subscribe',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_subscribe' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'endpoint'     => array(
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
					'p256dh'       => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'auth'         => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
					),
					'gdpr_consent' => array(
						'required'          => false,
						'sanitize_callback' => 'rest_sanitize_boolean',
					),
				),
			)
		);

		register_rest_route(
			'wkspn/v1',
			'/link-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_link_subscription' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
				'args'                => array(
					'endpoint' => array(
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);

		register_rest_route(
			'wkspn/v1',
			'/unlink-subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_unlink_subscription' ),
				'permission_callback' => function () {
					return is_user_logged_in();
				},
				'args'                => array(
					'endpoint' => array(
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);

		register_rest_route(
			'wkspn/v1',
			'/unsubscribe',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'rest_unsubscribe' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'endpoint' => array(
						'required'          => true,
						'sanitize_callback' => 'esc_url_raw',
					),
				),
			)
		);
	}

	/**
	 * REST subscribe handler.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public function rest_subscribe( WP_REST_Request $request ) {
		// Per-IP abuse guard on the public subscribe route (not DDoS protection).
		// Known endpoints (heartbeat / re-sync) use a separate, looser bucket so daily
		// maintenance does not compete with first-time sign-up attempts from the same IP.
		$endpoint_for_rl = $request->get_param( 'endpoint' );
		$endpoint_for_rl = is_string( $endpoint_for_rl ) ? esc_url_raw( $endpoint_for_rl ) : '';
		if ( $endpoint_for_rl && self::get_endpoint_row( $endpoint_for_rl ) ) {
			$rate_bucket = 'push_subscribe_resync';
			$rate_max    = 4;
		} else {
			$rate_bucket = 'push_subscribe_new';
			$rate_max    = 2;
		}
		if ( ! self::rest_rate_limit( $rate_bucket, $rate_max, MINUTE_IN_SECONDS ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Too many sign-up attempts. Please wait a few minutes and try again.',
				),
				429
			);
		}

		$settings = WKSPN_Settings::get();
		if ( empty( $settings['enabled'] ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Notifications disabled.',
				),
				403
			);
		}

		$endpoint = $request->get_param( 'endpoint' );
		$p256dh   = $request->get_param( 'p256dh' );
		$auth     = $request->get_param( 'auth' );

		if ( empty( $endpoint ) || empty( $p256dh ) || empty( $auth ) ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Missing subscription data.',
				),
				400
			);
		}

		if ( ! empty( $settings['gdpr_consent_required'] ) ) {
			$existing_row = self::get_endpoint_row( $endpoint );
			// Consent only for first-time endpoints. Known endpoints may reactivate via
			// silent heartbeat (browser permission still granted) without re-prompting.
			if ( ! $existing_row && ! rest_sanitize_boolean( $request->get_param( 'gdpr_consent' ) ) ) {
				return new WP_REST_Response(
					array(
						'success' => false,
						'message' => 'Consent is required before subscribing.',
					),
					403
				);
			}
		}

		$ua       = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$browser  = self::detect_browser( $ua );
		$platform = self::detect_platform( $ua );
		$user_id  = get_current_user_id();

		$result = self::upsert(
			array(
				'endpoint'   => $endpoint,
				'p256dh'     => $p256dh,
				'auth'       => $auth,
				'user_agent' => $ua,
				'browser'    => $browser,
				'platform'   => $platform,
				'user_id'    => $user_id,
				'status'     => 'active',
			)
		);

		if ( ! $result ) {
			return new WP_REST_Response(
				array(
					'success' => false,
					'message' => 'Database error.',
				),
				500
			);
		}

		// Send welcome when the user consciously opted in: brand-new subscription
		// ('inserted') or re-subscribing after being deactivated ('reactivated').
		// Do NOT send for already-active heartbeat syncs (true) -- those run silently
		// in the background and a surprise welcome notification would feel like a bug.
		if ( in_array( $result, array( 'inserted', 'reactivated' ), true ) && ! empty( $settings['welcome_notification_enabled'] ) ) {
			wp_schedule_single_event(
				time() + 2,
				'wkspn_send_welcome',
				array( $endpoint )
			);
		}

		return new WP_REST_Response( array( 'success' => true ), 201 );
	}

	/**
	 * REST unsubscribe handler.
	 *
	 * @param WP_REST_Request $request Incoming REST request.
	 * @return WP_REST_Response
	 */
	public function rest_unsubscribe( WP_REST_Request $request ) {
		$endpoint = $request->get_param( 'endpoint' );
		if ( empty( $endpoint ) ) {
			return new WP_REST_Response( array( 'success' => false ), 400 );
		}
		self::deactivate( $endpoint );
		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * Link an active push endpoint to the currently logged-in WordPress user.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function rest_link_subscription( WP_REST_Request $request ) {
		$endpoint = $request->get_param( 'endpoint' );
		$user_id  = get_current_user_id();
		if ( empty( $endpoint ) || ! $user_id ) {
			return new WP_REST_Response( array( 'success' => false ), 400 );
		}

		$row = self::get_endpoint_row( $endpoint );
		if ( ! $row || 'active' !== $row->status ) {
			return new WP_REST_Response( array( 'success' => false ), 404 );
		}
		if ( (int) $row->user_id > 0 && (int) $row->user_id !== $user_id ) {
			return new WP_REST_Response( array( 'success' => false ), 403 );
		}

		$ok = self::link_endpoint_to_user( $endpoint, $user_id );
		return new WP_REST_Response( array( 'success' => (bool) $ok ), $ok ? 200 : 404 );
	}

	/**
	 * Unlink an endpoint from any WordPress account (logout on this browser).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function rest_unlink_subscription( WP_REST_Request $request ) {
		$endpoint = $request->get_param( 'endpoint' );
		$user_id  = get_current_user_id();
		if ( empty( $endpoint ) || ! $user_id ) {
			return new WP_REST_Response( array( 'success' => false ), 400 );
		}

		$row = self::get_endpoint_row( $endpoint );
		if ( ! $row || 'active' !== $row->status || (int) $row->user_id !== $user_id ) {
			return new WP_REST_Response( array( 'success' => false ), 403 );
		}

		$ok = self::unlink_endpoint( $endpoint );
		return new WP_REST_Response( array( 'success' => (bool) $ok ), $ok ? 200 : 404 );
	}

	// -----------------------------------------------------------------------
	// AJAX handlers (fallback for older environments)
	// -----------------------------------------------------------------------

	/**
	 * AJAX subscribe fallback for environments where REST API is blocked.
	 */
	public function ajax_subscribe() {
		check_ajax_referer( 'wkspn_frontend_nonce', 'nonce' );

		$endpoint = isset( $_POST['endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['endpoint'] ) ) : '';
		$p256dh   = isset( $_POST['p256dh'] ) ? sanitize_text_field( wp_unslash( $_POST['p256dh'] ) ) : '';
		$auth     = isset( $_POST['auth'] ) ? sanitize_text_field( wp_unslash( $_POST['auth'] ) ) : '';

		if ( empty( $endpoint ) || empty( $p256dh ) || empty( $auth ) ) {
			wp_send_json_error( 'Missing data.' );
		}

		$ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';

		$result = self::upsert(
			array(
				'endpoint'   => $endpoint,
				'p256dh'     => $p256dh,
				'auth'       => $auth,
				'user_agent' => $ua,
				'browser'    => self::detect_browser( $ua ),
				'platform'   => self::detect_platform( $ua ),
				'user_id'    => get_current_user_id(),
				'status'     => 'active',
			)
		);

		if ( $result ) {
			wp_send_json_success();
		} else {
			wp_send_json_error( 'Database error.' );
		}
	}

	/**
	 * AJAX unsubscribe fallback for environments where REST API is blocked.
	 */
	public function ajax_unsubscribe() {
		check_ajax_referer( 'wkspn_frontend_nonce', 'nonce' );
		$endpoint = isset( $_POST['endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['endpoint'] ) ) : '';
		self::deactivate( $endpoint );
		wp_send_json_success();
	}

	// -----------------------------------------------------------------------
	// Data helpers
	// -----------------------------------------------------------------------

	/**
	 * Insert or update a subscriber record.
	 *
	 * Identity: matched by endpoint URL only. Must not deactivate other rows.
	 *
	 * Return values (all truthy except false):
	 *   'inserted'    -- brand-new endpoint, never seen before.
	 *   'reactivated' -- endpoint existed but was inactive; now set back to active.
	 *   true          -- endpoint existed and was already active (e.g. heartbeat sync).
	 *   false         -- database error.
	 *
	 * Callers that only need success/failure can use a simple boolean check.
	 * Callers that want to send a welcome notification should trigger it for
	 * both 'inserted' and 'reactivated' (user consciously opted in or re-opted in)
	 * but NOT for true (already-active heartbeat running silently in the background).
	 *
	 * @param array $data Subscriber data.
	 * @return string|bool 'inserted' | 'reactivated' | true | false
	 */
	public static function upsert( array $data ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status FROM {$table} WHERE endpoint = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$data['endpoint']
			)
		);

		if ( $existing ) {
			$was_inactive = ( 'active' !== $existing->status );

			$update  = array(
				'p256dh'     => $data['p256dh'],
				'auth'       => $data['auth'],
				'status'     => 'active',
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			);
			$formats = array( '%s', '%s', '%s', '%s' );

			$current_user = get_current_user_id();
			if ( $current_user > 0 ) {
				$update['user_id'] = $current_user;
				$formats[]         = '%d';
			} elseif ( isset( $data['user_id'] ) && (int) $data['user_id'] > 0 ) {
				$update['user_id'] = (int) $data['user_id'];
				$formats[]         = '%d';
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$ok = false !== $wpdb->update(
				$table,
				$update,
				array( 'id' => (int) $existing->id ),
				$formats,
				array( '%d' )
			);

			if ( ! $ok ) {
				return false;
			}
			return $was_inactive ? 'reactivated' : true;
		}

		// Push endpoints are globally unique per browser subscription -- the endpoint
		// IS the device identifier. Do NOT deactivate other rows by user-agent: user-agent
		// is the browser/OS string (e.g. "iPhone; iOS 17"), not a per-device fingerprint.
		// Multiple people with the same phone model share an identical user-agent, so
		// deactivating by user-agent would silently knock out every other subscriber on
		// the same device model when any one of them re-subscribes. Stale endpoints for
		// a single device are cleaned up naturally when the push service returns 410 Gone.

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$inserted = false !== $wpdb->insert(
			$table,
			array(
				'endpoint'   => $data['endpoint'],
				'p256dh'     => $data['p256dh'],
				'auth'       => $data['auth'],
				'user_agent' => $data['user_agent'] ?? '',
				'browser'    => $data['browser'] ?? '',
				'platform'   => $data['platform'] ?? '',
				'user_id'    => isset( $data['user_id'] ) ? (int) $data['user_id'] : 0,
				'status'     => 'active',
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s' )
		);
		if ( $inserted ) {
			do_action( 'wkspn_subscriber_registered', (int) $wpdb->insert_id, $data['endpoint'] );
			return 'inserted';
		}
		return false;
	}

	/**
	 * Mark a subscriber as inactive (soft-delete).
	 *
	 * Single-endpoint only: WHERE endpoint = %s. Never call in a loop keyed
	 * by user-agent, user_id, or any field other than endpoint.
	 *
	 * Allowed callers: 410 Gone from push sender, user unsubscribe, fail_count
	 * threshold (increment_fail_count), optional Pro re-engagement (one endpoint).
	 *
	 * @param string $endpoint Push endpoint URL.
	 */
	public static function deactivate( $endpoint ) {
		global $wpdb;
		$now = gmdate( 'Y-m-d H:i:s' );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . self::TABLE,
			array(
				'status'         => 'inactive',
				'deactivated_at' => $now,
				'updated_at'     => $now,
			),
			array( 'endpoint' => $endpoint ),
			array( '%s', '%s', '%s' ),
			array( '%s' )
		);
	}

	/**
	 * Increment fail_count for an endpoint and deactivate it when the threshold is reached.
	 * The threshold is filterable so Pro can expose it as a user setting.
	 *
	 * @param string $endpoint Push endpoint URL.
	 */
	public static function increment_fail_count( $endpoint ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET fail_count = fail_count + 1, last_failed_at = %s, updated_at = %s WHERE endpoint = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				gmdate( 'Y-m-d H:i:s' ),
				gmdate( 'Y-m-d H:i:s' ),
				$endpoint
			)
		);

		// Check whether the new count has hit the threshold.
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$fail_count = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT fail_count FROM {$table} WHERE endpoint = %s LIMIT 1", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$endpoint
			)
		);

		/**
		 * Maximum number of consecutive send failures before a subscriber is
		 * automatically deactivated.  Defaults to 3.  Pro can override this via
		 * a user-facing setting.
		 *
		 * @param int $max_failures Failure threshold. Minimum 1.
		 */
		$threshold = max( 1, (int) apply_filters( 'wkspn_subscriber_max_failures', 3 ) );

		if ( $fail_count >= $threshold ) {
			self::deactivate( $endpoint );
		}
	}

	/**
	 * Reset fail_count to 0 after a successful delivery.
	 *
	 * @param string $endpoint Push endpoint URL.
	 */
	public static function reset_fail_count( $endpoint ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->update(
			$wpdb->prefix . self::TABLE,
			array(
				'fail_count' => 0,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array( 'endpoint' => $endpoint ),
			array( '%d', '%s' ),
			array( '%s' )
		);
	}

	/**
	 * Search / filter subscribers with full pagination support.
	 *
	 * Accepts: status ('active'|'inactive'|'all'), browser, platform, text, limit, offset.
	 *
	 * @param array $args Optional search/filter arguments.
	 * @return array List of subscriber row objects.
	 */
	public static function search( array $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;

		$args = wp_parse_args(
			$args,
			array(
				'status'   => 'active',
				'browser'  => '',
				'platform' => '',
				'text'     => '',
				'limit'    => 25,
				'offset'   => 0,
			)
		);

		list( $where_sql, $params ) = self::build_search_where( $args );

		$sql = "SELECT * FROM {$table}{$where_sql} ORDER BY created_at DESC"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( $args['limit'] > 0 ) {
			$sql     .= ' LIMIT %d OFFSET %d';
			$params[] = (int) $args['limit'];
			$params[] = (int) $args['offset'];
		}

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			return $wpdb->get_results( $wpdb->prepare( $sql, ...$params ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return $wpdb->get_results( $sql );
	}

	/**
	 * Count subscribers matching search args (used for pagination totals).
	 *
	 * @param array $args Same structure as search() but without limit/offset.
	 * @return int
	 */
	public static function count_search( array $args = array() ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;

		list( $where_sql, $params ) = self::build_search_where( $args );

		$sql = "SELECT COUNT(*) FROM {$table}{$where_sql}"; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! empty( $params ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
			return (int) $wpdb->get_var( $wpdb->prepare( $sql, ...$params ) );
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * Build a WHERE clause and params array for search() / count_search().
	 *
	 * @param array $args Search args (status, browser, platform, text).
	 * @return array [ string $where_sql, array $params ]
	 */
	private static function build_search_where( array $args ) {
		global $wpdb;

		$args = wp_parse_args(
			$args,
			array(
				'status'   => 'active',
				'browser'  => '',
				'platform' => '',
				'text'     => '',
			)
		);

		$clauses = array();
		$params  = array();

		if ( 'all' !== $args['status'] && '' !== $args['status'] ) {
			$clauses[] = 'status = %s';
			$params[]  = $args['status'];
		}

		if ( ! empty( $args['browser'] ) ) {
			$clauses[] = 'browser = %s';
			$params[]  = $args['browser'];
		}

		if ( ! empty( $args['platform'] ) ) {
			$clauses[] = 'platform = %s';
			$params[]  = $args['platform'];
		}

		if ( ! empty( $args['text'] ) ) {
			$clauses[] = 'endpoint LIKE %s';
			$params[]  = '%' . $wpdb->esc_like( $args['text'] ) . '%';
		}

		$where_sql = ! empty( $clauses ) ? ' WHERE ' . implode( ' AND ', $clauses ) : '';

		return array( $where_sql, $params );
	}

	/**
	 * Get all active subscribers.
	 *
	 * @param int $limit Max rows. 0 = all.
	 * @param int $offset Row offset.
	 * @return array
	 */
	/**
	 * Link a push endpoint to a WordPress user account.
	 *
	 * @param string $endpoint Push endpoint URL.
	 * @param int    $user_id  WordPress user ID.
	 * @return bool True if an active row was updated.
	 */
	public static function link_endpoint_to_user( $endpoint, $user_id ) {
		global $wpdb;
		$user_id = (int) $user_id;
		if ( empty( $endpoint ) || $user_id <= 0 ) {
			return false;
		}

		$row = self::get_endpoint_row( $endpoint );
		if ( ! $row || 'active' !== $row->status ) {
			return false;
		}
		if ( (int) $row->user_id > 0 && (int) $row->user_id !== $user_id ) {
			return false;
		}

		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$table,
			array(
				'user_id'    => $user_id,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array(
				'endpoint' => $endpoint,
				'status'   => 'active',
			),
			array( '%d', '%s' ),
			array( '%s', '%s' )
		);
		return false !== $updated && $updated > 0;
	}

	/**
	 * Remove account link from an endpoint (anonymous / logged-out browser).
	 *
	 * @param string $endpoint Push endpoint URL.
	 * @return bool True if an active row was updated.
	 */
	public static function unlink_endpoint( $endpoint ) {
		global $wpdb;
		if ( empty( $endpoint ) ) {
			return false;
		}
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$updated = $wpdb->update(
			$table,
			array(
				'user_id'    => 0,
				'updated_at' => gmdate( 'Y-m-d H:i:s' ),
			),
			array(
				'endpoint' => $endpoint,
				'status'   => 'active',
			),
			array( '%d', '%s' ),
			array( '%s', '%s' )
		);
		return false !== $updated && $updated > 0;
	}

	/**
	 * All active subscribers linked to a WordPress user (all devices).
	 *
	 * @param int $user_id WordPress user ID.
	 * @return object[]
	 */
	public static function get_subscribers_by_user_id( $user_id ) {
		global $wpdb;
		$user_id = (int) $user_id;
		if ( $user_id <= 0 ) {
			return array();
		}
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE user_id = %d AND status = 'active' ORDER BY updated_at DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$user_id
			)
		);
	}

	/**
	 * Active subscribers for Woo broadcast triggers.
	 *
	 * @param string $audience `all` or `linked` (user_id > 0 only).
	 * @return object[]
	 */
	public static function get_active_for_broadcast( $audience = 'all' ) {
		$subscribers = self::get_active();
		if ( 'linked' === $audience ) {
			return array_values(
				array_filter(
					$subscribers,
					function ( $row ) {
						return isset( $row->user_id ) && (int) $row->user_id > 0;
					}
				)
			);
		}
		return $subscribers;
	}

	/**
	 * Get active subscribers, optionally paginated.
	 *
	 * @param int $limit  Rows to return (0 = all).
	 * @param int $offset Row offset for pagination.
	 * @return object[]
	 */
	public static function get_active( $limit = 0, $offset = 0 ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		if ( $limit > 0 ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = 'active' ORDER BY created_at DESC LIMIT %d OFFSET %d",
					$limit,
					$offset
				)
			);
			// phpcs:enable
		}
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_results( "SELECT * FROM {$table} WHERE status = 'active' ORDER BY created_at DESC" );
		// phpcs:enable
	}

	/**
	 * Count active subscribers who are linked to a WordPress user.
	 *
	 * @return int
	 */
	public static function count_active_linked() {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$table} WHERE status = 'active' AND user_id > 0"
		);
		// phpcs:enable
	}

	/**
	 * Fetch active subscribers in cursor order for batched sending.
	 *
	 * @param int    $cursor   Last processed subscriber ID (0 = start).
	 * @param int    $limit    Max rows.
	 * @param string $audience all|linked.
	 * @return object[]
	 */
	public static function get_active_batch( $cursor, $limit, $audience = 'all' ) {
		global $wpdb;
		$table  = $wpdb->prefix . self::TABLE;
		$cursor = max( 0, (int) $cursor );
		$limit  = max( 1, (int) $limit );

		if ( 'linked' === $audience ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_results(
				$wpdb->prepare(
					"SELECT * FROM {$table} WHERE status = 'active' AND user_id > 0 AND id > %d ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
					$cursor,
					$limit
				)
			);
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'active' AND id > %d ORDER BY id ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$cursor,
				$limit
			)
		);
	}

	/**
	 * Fetch subscribers by ID list (preserves input order).
	 *
	 * @param int[] $ids Subscriber IDs.
	 * @return object[]
	 */
	public static function get_by_ids( array $ids ) {
		global $wpdb;
		$ids = array_values( array_unique( array_filter( array_map( 'absint', $ids ) ) ) );
		if ( empty( $ids ) ) {
			return array();
		}
		$table        = $wpdb->prefix . self::TABLE;
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id IN ({$placeholders}) AND status = 'active'",
				...$ids
			)
		);
		// phpcs:enable
		$map = array();
		foreach ( (array) $rows as $row ) {
			$map[ (int) $row->id ] = $row;
		}
		$ordered = array();
		foreach ( $ids as $id ) {
			if ( isset( $map[ $id ] ) ) {
				$ordered[] = $map[ $id ];
			}
		}
		return $ordered;
	}

	/**
	 * Count active subscribers.
	 *
	 * @return int
	 */
	public static function count_active() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . self::TABLE . " WHERE status = 'active'" );
	}

	/**
	 * Count total subscribers (all statuses).
	 *
	 * @return int
	 */
	public static function count_total() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . self::TABLE );
	}

	/**
	 * Permanently delete subscribers by their IDs.
	 *
	 * @param int[] $ids Array of subscriber IDs.
	 * @return int Number of rows deleted.
	 */
	public static function delete_by_ids( array $ids ) {
		if ( empty( $ids ) ) {
			return 0;
		}
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		$ids   = array_map( 'absint', $ids );
		$ids   = array_filter( $ids ); // Remove zeros.
		if ( empty( $ids ) ) {
			return 0;
		}
		$placeholders = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare
		return (int) $wpdb->query(
			$wpdb->prepare(
				"DELETE FROM {$table} WHERE id IN ({$placeholders})",
				...$ids
			)
		);
		// phpcs:enable
	}

	/**
	 * Simple browser detection from user-agent string.
	 *
	 * @param string $ua HTTP User-Agent header value.
	 * @return string Browser name.
	 */
	private static function detect_browser( $ua ) {
		if ( strpos( $ua, 'Firefox' ) !== false ) {
			return 'Firefox';
		}
		if ( strpos( $ua, 'SamsungBrowser' ) !== false ) {
			return 'Samsung';
		}
		if ( strpos( $ua, 'Edg/' ) !== false ) {
			return 'Edge';
		}
		if ( strpos( $ua, 'Chrome' ) !== false ) {
			return 'Chrome';
		}
		if ( strpos( $ua, 'Safari' ) !== false ) {
			return 'Safari';
		}
		return 'Unknown';
	}

	/**
	 * Simple platform detection from user-agent string.
	 *
	 * @param string $ua HTTP User-Agent header value.
	 * @return string OS/platform name.
	 */
	private static function detect_platform( $ua ) {
		if ( strpos( $ua, 'iPhone' ) !== false || strpos( $ua, 'iPad' ) !== false ) {
			return 'iOS';
		}
		if ( strpos( $ua, 'Android' ) !== false ) {
			return 'Android';
		}
		if ( strpos( $ua, 'Mac' ) !== false ) {
			return 'macOS';
		}
		if ( strpos( $ua, 'Windows' ) !== false ) {
			return 'Windows';
		}
		if ( strpos( $ua, 'Linux' ) !== false ) {
			return 'Linux';
		}
		return 'Unknown';
	}
}

new WKSPN_Subscriber();
