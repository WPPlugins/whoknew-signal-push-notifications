<?php
/**
 * Campaign management for WhoKnew Signal™.
 * Stores sent campaigns and handles the publish-trigger integration.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign management -- stores sent campaigns and handles the publish-trigger integration.
 */
class WKSPN_Campaign {

	/**
	 * Custom table name (without $wpdb->prefix).
	 */
	const TABLE = 'wkspn_campaigns';

	/**
	 * Whether this class's hooks have already been registered for the current
	 * request. send_to_all() and send_publish_push_for_post() are effectively
	 * stateless and get called via throwaway `new self()`/`new WKSPN_Campaign()`
	 * instances from several places (publish trigger, scheduled campaigns, A/B
	 * testing, Woo triggers). Without this guard, every extra instantiation
	 * re-registers transition_post_status (and the other hooks below), and a
	 * publish-triggered send -- which itself runs from inside the
	 * transition_post_status callback -- ends up re-adding another copy of
	 * that very listener while WordPress is still dispatching it, causing the
	 * same auto-publish push to fire twice.
	 *
	 * @var bool
	 */
	private static $hooked = false;

	/**
	 * Constructor -- registers hooks (once per request).
	 */
	public function __construct() {
		if ( self::$hooked ) {
			return;
		}
		self::$hooked = true;

		add_action( 'transition_post_status', array( $this, 'on_post_publish' ), 10, 3 );
		add_action( 'wkspn_send_welcome', array( $this, 'send_welcome_to_endpoint' ) );
		add_action( 'wp_ajax_wkspn_send_test', array( $this, 'ajax_send_test' ) );
		add_action( 'wp_ajax_wkspn_send_campaign', array( $this, 'ajax_send_campaign' ) );
		add_action( 'add_meta_boxes', array( $this, 'register_disable_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_disable_meta' ), 10, 1 );
	}

	// -----------------------------------------------------------------------
	// Database
	// -----------------------------------------------------------------------

	/**
	 * Create the campaigns table. Called on activation.
	 */
	public static function create_table() {
		global $wpdb;

		$table   = $wpdb->prefix . self::TABLE;
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE {$table} (
			id               BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
			title            VARCHAR(500)        NOT NULL DEFAULT '',
			body             TEXT,
			icon_url         VARCHAR(500)        DEFAULT '',
			click_url        VARCHAR(500)        DEFAULT '',
			post_id          BIGINT(20) UNSIGNED DEFAULT NULL,
			status           VARCHAR(20)         NOT NULL DEFAULT 'sent',
			sent_count       INT(11)             NOT NULL DEFAULT 0,
			delivered_count  INT(11)             NOT NULL DEFAULT 0,
			click_count      INT(11)             NOT NULL DEFAULT 0,
			failed_count     INT(11)             NOT NULL DEFAULT 0,
			segment_keys     TEXT               DEFAULT NULL,
			source           VARCHAR(30)         NOT NULL DEFAULT 'campaign',
			send_cursor_id   BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
			target_count     INT(11)             NOT NULL DEFAULT 0,
			created_at       DATETIME            NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY (id),
			KEY post_id (post_id),
			KEY status (status)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	// -----------------------------------------------------------------------
	// Publish trigger
	// -----------------------------------------------------------------------

	/**
	 * Fire a push notification when a post transitions to 'publish'.
	 *
	 * @param string  $new_status New post status.
	 * @param string  $old_status Previous post status.
	 * @param WP_Post $post       Post object.
	 */
	public function on_post_publish( $new_status, $old_status, $post ) {
		if ( 'publish' !== $new_status || 'publish' === $old_status ) {
			return;
		}

		if ( ! $post instanceof WP_Post || 'post' !== $post->post_type ) {
			return;
		}

		/**
		 * Filter whether auto-send-on-publish applies to the built-in "post" type.
		 * Free always sends for posts; Pro users can uncheck "Posts" in the
		 * post-type list to auto-send only for other configured post types.
		 *
		 * @param bool $enabled Whether to auto-send for blog posts. Default true.
		 */
		if ( ! apply_filters( 'wkspn_notify_on_publish_posts', true ) ) {
			return;
		}

		self::send_publish_push_for_post( $post );
	}

	/**
	 * Send an auto-publish push for a single published post.
	 *
	 * Free plugin calls this for blog posts only. Pro uses the same helper for
	 * additional public post types configured in the Pro plugin.
	 *
	 * @param WP_Post $post Published post object.
	 */
	public static function send_publish_push_for_post( $post ) {
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$settings = WKSPN_Settings::get();

		if ( empty( $settings['enabled'] ) || empty( $settings['notify_on_publish'] ) ) {
			return;
		}

		// Per-post override: skip sending if the editor toggle was turned on.
		if ( get_post_meta( $post->ID, '_wkspn_disable_push', true ) ) {
			return;
		}

		$title = html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$body  = html_entity_decode( wp_trim_words( wp_strip_all_tags( get_the_excerpt( $post ) ), 20, '...' ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$url   = get_permalink( $post ) ? get_permalink( $post ) : home_url( '/' );
		$icon  = ! empty( $settings['notification_default_icon'] ) ? $settings['notification_default_icon'] : get_the_post_thumbnail_url( $post, 'thumbnail' );
		$badge = $settings['notification_badge_url'];

		$payload = array(
			'title'   => $title,
			'body'    => $body,
			'icon'    => $icon,
			'badge'   => $badge,
			'url'     => $url,
			'post_id' => $post->ID,
			'source'  => 'publish',
		);

		/**
		 * Filter publish notification payload (Pro may add banner image).
		 *
		 * @param array   $payload Push payload.
		 * @param WP_Post $post    Published post.
		 */
		$payload = apply_filters( 'wkspn_publish_push_payload', $payload, $post );

		$instance = new self();
		$result   = $instance->send_to_all( $payload );

		/**
		 * Fires after a post-publish push campaign is queued.
		 *
		 * @param array   $payload Push payload.
		 * @param WP_Post $post    Published post.
		 * @param array   $result  Send result from send_to_all().
		 */
		do_action( 'wkspn_after_publish_push', $payload, $post, $result );
	}

	// -----------------------------------------------------------------------
	// Dispatch
	// -----------------------------------------------------------------------

	/**
	 * Send a notification to all active subscribers.
	 *
	 * @param array $payload Notification data.
	 * @return array { sent: int, failed: int, campaign_id: int|false }
	 */
	public function send_to_all( array $payload ) {
		$segment_keys = isset( $payload['segment_keys'] ) ? (array) $payload['segment_keys'] : array();
		unset( $payload['segment_keys'] );

		$source = isset( $payload['source'] ) ? sanitize_key( $payload['source'] ) : 'campaign';
		unset( $payload['source'] );

		$audience = isset( $payload['broadcast_audience'] ) ? $payload['broadcast_audience'] : 'all';
		if ( ! in_array( $audience, array( 'all', 'linked' ), true ) ) {
			$audience = 'all';
		}

		WKSPN_Send_Queue::recover_stale_sending_campaigns();

		$max_active = (int) apply_filters( 'wkspn_max_active_sending_campaigns', 5 );
		if ( $max_active > 0 && WKSPN_Send_Queue::count_sending() >= $max_active ) {
			return array(
				'queued'      => false,
				'error'       => 'max_active',
				'sent'        => 0,
				'failed'      => 0,
				'campaign_id' => false,
			);
		}

		$target_count   = WKSPN_Send_Queue::estimate_target_count( $segment_keys, $audience );
		$subscriber_ids = isset( $payload['subscriber_ids'] ) ? (array) $payload['subscriber_ids'] : array();
		unset( $payload['subscriber_ids'] );
		if ( ! empty( $subscriber_ids ) ) {
			$target_count = count( array_unique( array_map( 'absint', $subscriber_ids ) ) );
		}
		$context = $source;

		/**
		 * Filter push payload before send (Pro may add banner image, buttons, etc.).
		 *
		 * @param array  $payload Push payload.
		 * @param string $context Source: campaign, publish, welcome, etc.
		 */
		$payload = apply_filters( 'wkspn_push_payload', $payload, $context );

		$campaign_id = self::record(
			array(
				'title'          => $payload['title'] ?? '',
				'body'           => $payload['body'] ?? '',
				'icon_url'       => $payload['icon'] ?? '',
				'click_url'      => $payload['url'] ?? '',
				'post_id'        => $payload['post_id'] ?? null,
				'status'         => 'sending',
				'sent_count'     => 0,
				'failed_count'   => 0,
				'segment_keys'   => $segment_keys,
				'source'         => $source,
				'send_cursor_id' => 0,
				'target_count'   => $target_count,
			)
		);

		if ( ! $campaign_id ) {
			return array(
				'queued'      => false,
				'sent'        => 0,
				'failed'      => 0,
				'campaign_id' => false,
			);
		}

		if ( ! isset( $payload['data'] ) || ! is_array( $payload['data'] ) ) {
			$payload['data'] = array();
		}
		$payload['data']['campaign_id'] = $campaign_id;
		$payload['data']['rest_url']    = rest_url( 'wkspn/v1' );
		$payload['broadcast_audience']  = $audience;

		do_action( 'wkspn_before_send', $payload, $campaign_id );

		if ( ! empty( $subscriber_ids ) ) {
			WKSPN_Send_Queue::set_subscriber_id_list( $campaign_id, $subscriber_ids );
		}

		$send_result = WKSPN_Send_Queue::enqueue( $campaign_id, $payload );

		return array(
			'queued'       => true,
			'sent'         => isset( $send_result['sent'] ) ? (int) $send_result['sent'] : 0,
			'failed'       => isset( $send_result['failed'] ) ? (int) $send_result['failed'] : 0,
			'background'   => ! empty( $send_result['background'] ),
			'campaign_id'  => $campaign_id,
			'target_count' => $target_count,
		);
	}

	/**
	 * Increment the click count for a campaign (called by Pro analytics tracking).
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return bool
	 */
	public static function increment_click_count( $campaign_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (bool) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->prefix}wkspn_campaigns SET click_count = click_count + 1 WHERE id = %d",
				absint( $campaign_id )
			)
		);
	}

	/**
	 * Send a welcome notification to a single subscriber endpoint.
	 * Registered as a WP-Cron action.
	 *
	 * @param string $endpoint Push endpoint URL.
	 */
	public function send_welcome_to_endpoint( $endpoint ) {
		$settings = WKSPN_Settings::get();
		if ( empty( $settings['welcome_notification_enabled'] ) ) {
			return;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sub = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}wkspn_subscribers WHERE endpoint = %s AND status = 'active' LIMIT 1",
				$endpoint
			)
		);

		if ( ! $sub ) {
			return;
		}

		// Create a campaign record so the click-tracking endpoint has an ID to reference.
		$campaign_id = self::record(
			array(
				'title'        => $settings['welcome_title'],
				'body'         => $settings['welcome_body'],
				'url'          => ! empty( $settings['welcome_url'] ) ? $settings['welcome_url'] : home_url(),
				'sent_count'   => 1,
				'failed_count' => 0,
				'segment_keys' => '',
				'source'       => 'welcome',
			)
		);

		$payload = array(
			'title' => $settings['welcome_title'],
			'body'  => $settings['welcome_body'],
			'icon'  => ! empty( $settings['welcome_icon_url'] ) ? $settings['welcome_icon_url'] : $settings['notification_default_icon'],
			'url'   => ! empty( $settings['welcome_url'] ) ? $settings['welcome_url'] : home_url(),
			'data'  => array(
				'campaign_id' => (int) $campaign_id,
				'rest_url'    => rest_url( 'wkspn/v1' ),
			),
		);

		/**
		 * Filter welcome push payload.
		 *
		 * @param array $payload Welcome push payload.
		 */
		$payload = apply_filters( 'wkspn_welcome_push_payload', $payload );

		$sender = new WKSPN_Push_Sender();
		$result = $sender->send(
			array(
				'endpoint'      => $sub->endpoint,
				'p256dh'        => $sub->p256dh,
				'auth'          => $sub->auth,
				'subscriber_id' => (int) $sub->id,
			),
			$payload
		);
	}

	// -----------------------------------------------------------------------
	// AJAX handlers
	// -----------------------------------------------------------------------

	/**
	 * Send a test notification to the current user's browser (admin-only).
	 */
	public function ajax_send_test() {
		check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		$endpoint = isset( $_POST['endpoint'] ) ? esc_url_raw( wp_unslash( $_POST['endpoint'] ) ) : '';
		$p256dh   = isset( $_POST['p256dh'] ) ? sanitize_text_field( wp_unslash( $_POST['p256dh'] ) ) : '';
		$auth     = isset( $_POST['auth'] ) ? sanitize_text_field( wp_unslash( $_POST['auth'] ) ) : '';

		if ( empty( $endpoint ) ) {
			wp_send_json_error( __( 'No subscription endpoint provided.', 'whoknew-signal-push-notifications' ) );
		}

		$sender = new WKSPN_Push_Sender();
		$result = $sender->send(
			array(
				'endpoint' => $endpoint,
				'p256dh'   => $p256dh,
				'auth'     => $auth,
			),
			array(
				'title' => __( '🔔 WhoKnew Signal™ is working!', 'whoknew-signal-push-notifications' ),
				'body'  => __( 'Your self-hosted push notifications are set up correctly.', 'whoknew-signal-push-notifications' ),
				'url'   => admin_url( 'admin.php?page=whoknew-signal' ),
			)
		);

		if ( $result ) {
			wp_send_json_success( array( 'message' => __( 'Test notification sent!', 'whoknew-signal-push-notifications' ) ) );
		} else {
			// Check PHP error log for 'WhoKnew Signal:' entries for the specific failure reason.
			wp_send_json_error( __( 'Failed to send. Check the PHP error log for details (search for "WhoKnew Signal:").', 'whoknew-signal-push-notifications' ) );
		}
	}

	/**
	 * Send a manual campaign to all subscribers (admin-only).
	 */
	public function ajax_send_campaign() {
		check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$body  = isset( $_POST['body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['body'] ) ) : '';
		$url   = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		if ( ! $url ) {
			$url = home_url( '/' );
		}
		$icon         = isset( $_POST['icon'] ) ? esc_url_raw( wp_unslash( $_POST['icon'] ) ) : '';
		$segment_keys = isset( $_POST['segment_keys'] ) ? array_filter( array_map( 'sanitize_key', (array) wp_unslash( $_POST['segment_keys'] ) ) ) : array();
		$sms_body     = isset( $_POST['sms_body'] ) ? sanitize_textarea_field( wp_unslash( $_POST['sms_body'] ) ) : '';

		$campaign_post = array(
			'delivery_channel' => isset( $_POST['delivery_channel'] ) ? sanitize_key( wp_unslash( $_POST['delivery_channel'] ) ) : 'push',
			'also_sms'         => ! empty( $_POST['also_sms'] ),
		);
		/**
		 * Filter delivery channel for manual campaigns (Pro extends for SMS).
		 *
		 * @param string $channel       Default push.
		 * @param array  $campaign_post Sanitized delivery fields from POST.
		 */
		$channel = apply_filters( 'wkspn_campaign_delivery_channel', 'push', $campaign_post );

		if ( empty( $title ) && 'sms' !== $channel ) {
			wp_send_json_error( __( 'Notification title is required.', 'whoknew-signal-push-notifications' ) );
		}

		if ( 'sms' === $channel ) {
			/**
			 * SMS-only manual campaign (Pro handles and exits).
			 *
			 * @param array $payload Campaign fields.
			 */
			do_action(
				'wkspn_send_sms_only_campaign',
				array(
					'title'    => $title ? $title : __( 'SMS Campaign', 'whoknew-signal-push-notifications' ),
					'body'     => $body,
					'url'      => $url,
					'sms_body' => $sms_body,
				)
			);
			wp_send_json_error( __( 'SMS delivery requires WhoKnew Signal Pro with Twilio configured.', 'whoknew-signal-push-notifications' ) );
		}

		$result = $this->send_to_all(
			array(
				'title'        => $title,
				'body'         => $body,
				'url'          => $url,
				'icon'         => $icon,
				'segment_keys' => $segment_keys,
				'source'       => 'campaign',
			)
		);

		if ( ! empty( $result['error'] ) && 'max_active' === $result['error'] ) {
			wp_send_json_error( __( 'Too many campaigns are already sending. Wait for one to finish or cancel it from the Campaigns tab.', 'whoknew-signal-push-notifications' ) );
		}

		if ( empty( $result['queued'] ) ) {
			wp_send_json_error( __( 'Could not queue campaign.', 'whoknew-signal-push-notifications' ) );
		}

		$campaign_id  = isset( $result['campaign_id'] ) ? (int) $result['campaign_id'] : 0;
		$target_count = (int) $result['target_count'];
		$sent_count   = isset( $result['sent'] ) ? (int) $result['sent'] : 0;
		$failed_count = isset( $result['failed'] ) ? (int) $result['failed'] : 0;
		$background   = ! empty( $result['background'] ) || (bool) apply_filters( 'wkspn_campaign_send_is_background', false, $campaign_id );

		if ( $background ) {
			$message = sprintf(
				/* translators: %d: subscriber count */
				__( 'Sending to %d subscribers in the background. You can leave this page.', 'whoknew-signal-push-notifications' ),
				$target_count
			);
		} elseif ( $failed_count > 0 ) {
			$message = sprintf(
				/* translators: 1: sent count 2: failed count */
				__( 'Delivered to %1$d subscribers (%2$d failed).', 'whoknew-signal-push-notifications' ),
				$sent_count,
				$failed_count
			);
		} else {
			$message = sprintf(
				/* translators: %d: subscriber count */
				__( 'Delivered to %d subscribers.', 'whoknew-signal-push-notifications' ),
				$sent_count
			);
		}

		/**
		 * Filter manual campaign success message.
		 *
		 * @param string $message Success message.
		 * @param array  $result  Send result.
		 * @param string $channel Delivery channel push|sms|both.
		 */
		$message = apply_filters( 'wkspn_campaign_send_success_message', $message, $result, $channel );

		if ( 'both' === $channel ) {
			/**
			 * Mirror push campaign to SMS subscribers.
			 *
			 * @param array $payload     Push payload.
			 * @param int   $campaign_id Push campaign ID.
			 * @param array $extra       Extra delivery args.
			 */
			do_action(
				'wkspn_mirror_campaign_sms',
				array(
					'title'        => $title,
					'body'         => $body,
					'url'          => $url,
					'icon'         => $icon,
					'segment_keys' => $segment_keys,
				),
				$campaign_id,
				array(
					'sms_body' => $sms_body,
				)
			);

			$sms_mirror = get_transient( 'wkspn_sms_mirror_result_' . get_current_user_id() );
			if ( is_array( $sms_mirror ) && ! empty( $sms_mirror['sms_background'] ) ) {
				$background = true;
			}
		}

		wp_send_json_success(
			array(
				'queued'       => true,
				'campaign_id'  => $campaign_id,
				'target_count' => $target_count,
				'message'      => $message,
				'background'   => $background,
				'result'       => $result,
			)
		);
	}

	// -----------------------------------------------------------------------
	// Record keeping
	// -----------------------------------------------------------------------

	/**
	 * Insert a campaign record.
	 *
	 * @param array $data Campaign data.
	 * @return int|false Inserted ID or false.
	 */
	public static function record( array $data ) {
		global $wpdb;
		$segment_keys = ! empty( $data['segment_keys'] ) ? (array) $data['segment_keys'] : array();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert(
			$wpdb->prefix . self::TABLE,
			array(
				'title'          => $data['title'] ?? '',
				'body'           => $data['body'] ?? '',
				'icon_url'       => $data['icon_url'] ?? '',
				'click_url'      => $data['click_url'] ?? '',
				'post_id'        => $data['post_id'] ?? null,
				'status'         => $data['status'] ?? 'sent',
				'sent_count'     => $data['sent_count'] ?? 0,
				'failed_count'   => $data['failed_count'] ?? 0,
				'segment_keys'   => ! empty( $segment_keys ) ? wp_json_encode( $segment_keys ) : null,
				'source'         => $data['source'] ?? 'campaign',
				'send_cursor_id' => isset( $data['send_cursor_id'] ) ? (int) $data['send_cursor_id'] : 0,
				'target_count'   => isset( $data['target_count'] ) ? (int) $data['target_count'] : 0,
				'created_at'     => gmdate( 'Y-m-d H:i:s' ),
			),
			array( '%s', '%s', '%s', '%s', '%d', '%s', '%d', '%d', '%s', '%s', '%d', '%d', '%s' )
		);
		return $wpdb->insert_id ? $wpdb->insert_id : false;
	}

	/**
	 * Badge metadata for a campaign source (manual, auto, scheduled, etc.).
	 *
	 * @param string $source Campaign source column value.
	 * @return array{label: string, class: string}|null Null for welcome or when A/B uses dedicated badges.
	 */
	public static function get_source_badge( $source ) {
		$source = (string) $source;

		if ( 'welcome' === $source ) {
			return null;
		}

		if ( in_array( $source, array( 'ab_a', 'ab_b', 'ab_winner' ), true ) ) {
			return array(
				'label' => __( 'A/B', 'whoknew-signal-push-notifications' ),
				'class' => 'wkspn-src-badge-ab',
			);
		}

		$map = array(
			'publish'   => array(
				'label' => __( 'Auto', 'whoknew-signal-push-notifications' ),
				'class' => 'wkspn-src-badge-auto',
			),
			'campaign'  => array(
				'label' => __( 'Manual', 'whoknew-signal-push-notifications' ),
				'class' => 'wkspn-src-badge-manual',
			),
			''          => array(
				'label' => __( 'Manual', 'whoknew-signal-push-notifications' ),
				'class' => 'wkspn-src-badge-manual',
			),
			'scheduled' => array(
				'label' => __( 'Scheduled', 'whoknew-signal-push-notifications' ),
				'class' => 'wkspn-src-badge-scheduled',
			),
		);

		if ( isset( $map[ $source ] ) ) {
			return $map[ $source ];
		}

		return array(
			'label' => ucfirst( $source ),
			'class' => 'wkspn-src-badge-manual',
		);
	}

	/**
	 * Render a source type badge span for admin tables.
	 *
	 * @param string $source Campaign source column value.
	 * @return string HTML or empty string.
	 */
	public static function render_source_badge( $source ) {
		$badge = self::get_source_badge( $source );
		if ( ! $badge ) {
			return '';
		}

		return sprintf(
			'<span class="wkspn-src-badge %1$s">%2$s</span>',
			esc_attr( $badge['class'] ),
			esc_html( $badge['label'] )
		);
	}

	/**
	 * Get recent campaigns (all send types except per-subscriber welcome rows).
	 *
	 * @param int $limit Number to retrieve.
	 * @return array
	 */
	public static function get_recent( $limit = 20 ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE source IS NULL OR source != 'welcome' ORDER BY created_at DESC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$limit
			)
		);
	}

	/**
	 * Get a single campaign by ID.
	 *
	 * @param int $id Campaign database ID.
	 * @return object|null
	 */
	public static function get_by_id( $id ) {
		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		return $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d LIMIT 1", absint( $id ) ) );
	}

	/**
	 * Permanently delete campaigns by IDs.
	 *
	 * @param int[] $ids Array of campaign IDs to delete.
	 * @return int Rows deleted.
	 */
	public static function delete_by_ids( array $ids ) {
		if ( empty( $ids ) ) {
			return 0;
		}

		global $wpdb;
		$table = $wpdb->prefix . self::TABLE;
		$ids   = array_filter( array_map( 'absint', $ids ) );

		if ( empty( $ids ) ) {
			return 0;
		}

		foreach ( $ids as $id ) {
			WKSPN_Send_Queue::cancel_campaign( $id );
		}

		// Use IN clause with integer list (already sanitized via absint above).
		$id_list = implode( ',', $ids );
		$query   = "DELETE FROM {$table} WHERE id IN ({$id_list})";

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		$result = $wpdb->query( $query );

		return (int) $result;
	}

	/**
	 * Count total campaigns.
	 *
	 * @return int
	 */
	public static function count_total() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->prefix}" . self::TABLE );
	}

	// -----------------------------------------------------------------------
	// Per-post disable meta box
	// -----------------------------------------------------------------------

	/**
	 * Register the "Push Notification" meta box on the post editor (blog posts).
	 */
	public function register_disable_meta_box() {
		$settings = WKSPN_Settings::get();
		if ( empty( $settings['enabled'] ) || empty( $settings['notify_on_publish'] ) ) {
			return;
		}
		add_meta_box(
			'wkspn_disable_push',
			__( 'Push Notification', 'whoknew-signal-push-notifications' ),
			array( $this, 'render_disable_meta_box' ),
			'post',
			'side',
			'default'
		);
	}

	/**
	 * Render the meta box content using the plugin's iOS-style toggle.
	 *
	 * @param WP_Post $post Current post object.
	 */
	public function render_disable_meta_box( $post ) {
		wp_nonce_field( 'wkspn_disable_push_' . $post->ID, 'wkspn_disable_push_nonce' );
		$is_disabled = (bool) get_post_meta( $post->ID, '_wkspn_disable_push', true );
		?>
		<div style="padding:4px 0;">
			<div style="display:flex;align-items:center;justify-content:space-between;gap:8px;">
				<label for="wkspn_disable_push_toggle"
					style="font-size:13px;font-weight:600;color:#374151;cursor:pointer;line-height:1.4;">
					<?php esc_html_e( 'Disable push notification', 'whoknew-signal-push-notifications' ); ?>
				</label>
				<label class="wkspn-toggle-switch">
					<input type="checkbox" id="wkspn_disable_push_toggle"
						name="wkspn_disable_push" value="1"
						<?php checked( $is_disabled ); ?>>
					<span class="wkspn-toggle-slider"></span>
				</label>
			</div>
			<p style="margin:8px 0 0;font-size:11px;color:#9ca3af;line-height:1.5;">
				<?php esc_html_e( 'When on, publishing this post will not send a push notification to subscribers.', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>
		<?php
		/**
		 * After the disable-push toggle (Pro may add disable SMS).
		 *
		 * @param WP_Post $post Current post.
		 */
		do_action( 'wkspn_after_disable_push_meta', $post );
	}

	/**
	 * Save or clear the per-post disable flag.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_disable_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! isset( $_POST['wkspn_disable_push_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['wkspn_disable_push_nonce'] ) ),
			'wkspn_disable_push_' . $post_id
		) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		if ( ! empty( $_POST['wkspn_disable_push'] ) ) {
			update_post_meta( $post_id, '_wkspn_disable_push', 1 );
		} else {
			delete_post_meta( $post_id, '_wkspn_disable_push' );
		}
	}
}

new WKSPN_Campaign();
