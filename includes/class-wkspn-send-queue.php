<?php
/**
 * Campaign send queue -- status tracking, progress polling, and synchronous
 * fallback delivery for small lists.
 *
 * Background batch processing (Action Scheduler, curl_multi, cursor pagination)
 * is provided by WhoKnew Signal Pro via the wkspn_handle_campaign_send filter.
 * The free plugin handles lists synchronously in the current request (fast for
 * small lists in the current request).
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Campaign send queue -- status tracking, progress polling, and synchronous fallback delivery.
 */
class WKSPN_Send_Queue {

	/**
	 * Action hook name -- kept for Pro compatibility (Pro registers its own
	 * handler on this hook for background batch processing).
	 */
	const BATCH_HOOK = 'wkspn_process_campaign_batch';

	/**
	 * Option key prefix for per-campaign push payloads.
	 * Shared between free sync sends and Pro background queue.
	 */
	const PAYLOAD_PREFIX = 'wkspn_campaign_push_';

	/**
	 * Option key prefix for per-campaign subscriber ID lists (A/B, segmented).
	 * Shared between free sync sends and Pro background queue.
	 */
	const IDS_PREFIX = 'wkspn_campaign_ids_';

	/**
	 * Subscriber count at or above which free-tier sync-send UX warnings appear.
	 *
	 * @return int
	 */
	public static function large_send_notice_threshold() {
		return max( 1, (int) apply_filters( 'wkspn_large_sync_send_notice_threshold', 200 ) );
	}

	/**
	 * Whether the free plugin should warn about blocking (non-background) sends.
	 *
	 * @param int $target_count Estimated recipients.
	 * @return bool
	 */
	public static function should_warn_sync_send( $target_count ) {
		if ( wkspn_is_pro() ) {
			return false;
		}
		return (int) $target_count >= self::large_send_notice_threshold();
	}

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_action( 'wp_ajax_wkspn_get_sending_campaigns', array( __CLASS__, 'ajax_get_sending_campaigns' ) );
	}

	// -----------------------------------------------------------------------
	// Campaign dispatch
	// -----------------------------------------------------------------------

	/**
	 * Dispatch a campaign for delivery.
	 *
	 * Fires the wkspn_handle_campaign_send filter so Pro (or any extension) can
	 * intercept the send and process it in the background via Action Scheduler.
	 * If nothing intercepts it the campaign is sent synchronously in the current
	 * request -- blocking until complete (Pro uses background queue).
	 *
	 * @param int   $campaign_id Campaign row ID (must be in 'sending' status).
	 * @param array $push_payload Full push payload.
	 * @return bool
	 */
	public static function enqueue( $campaign_id, array $push_payload ) {
		$campaign_id = absint( $campaign_id );
		if ( ! $campaign_id ) {
			return false;
		}

		update_option( self::PAYLOAD_PREFIX . $campaign_id, $push_payload, false );

		/**
		 * Allow an extension (e.g. Pro) to handle this send in the background.
		 *
		 * Return true to signal that the send has been handed off.
		 * Return false (default) to fall through to the synchronous send below.
		 *
		 * @param bool  $handled     Whether the send has been handled.
		 * @param int   $campaign_id Campaign ID.
		 * @param array $push_payload Push payload array.
		 */
		$handled = (bool) apply_filters( 'wkspn_handle_campaign_send', false, $campaign_id, $push_payload );

		if ( ! $handled ) {
			$result = self::do_sync_send( $campaign_id, $push_payload );
			return array(
				'sent'       => isset( $result['sent'] ) ? (int) $result['sent'] : 0,
				'failed'     => isset( $result['failed'] ) ? (int) $result['failed'] : 0,
				'background' => false,
			);
		}

		return array(
			'sent'       => 0,
			'failed'     => 0,
			'background' => true,
		);
	}

	/**
	 * Store an explicit subscriber ID list for segmented / A/B sends.
	 * Called before enqueue(). IDs sorted ascending for cursor-safe iteration.
	 *
	 * @param int   $campaign_id Campaign ID.
	 * @param int[] $subscriber_ids Subscriber IDs.
	 */
	public static function set_subscriber_id_list( $campaign_id, array $subscriber_ids ) {
		$subscriber_ids = array_values( array_unique( array_map( 'absint', $subscriber_ids ) ) );
		sort( $subscriber_ids, SORT_NUMERIC );
		update_option( self::IDS_PREFIX . $campaign_id, $subscriber_ids, false );
	}

	// -----------------------------------------------------------------------
	// Synchronous send (free-plugin fallback)
	// -----------------------------------------------------------------------

	/**
	 * Send all campaign recipients synchronously in the current request.
	 *
	 * Suitable for smaller lists in one request. Pro
	 * intercepts larger sends via wkspn_handle_campaign_send and processes
	 * them via Action Scheduler so the request is not blocked.
	 *
	 * @param int   $campaign_id Campaign ID.
	 * @param array $payload     Push payload.
	 */
	private static function do_sync_send( $campaign_id, array $payload ) {
		global $wpdb;

		// Allow this request to run as long as needed regardless of the host's
		// default PHP time limit.  The @ suppresses any error on hosts that
		// lock the function via disable_functions.
		@set_time_limit( 0 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged

		$campaign = WKSPN_Campaign::get_by_id( $campaign_id );
		if ( ! $campaign || 'sending' !== $campaign->status ) {
			return array(
				'sent'   => 0,
				'failed' => 0,
			);
		}

		$audience   = ! empty( $payload['broadcast_audience'] ) ? $payload['broadcast_audience'] : 'all';
		$parallel   = max( 5, min( 50, (int) apply_filters( 'wkspn_send_parallel_size', 20 ) ) );
		$batch_size = max( 10, min( 100, (int) apply_filters( 'wkspn_send_batch_size', 50 ) ) );
		$sender     = new WKSPN_Push_Sender();
		$cursor     = 0;
		$sent       = 0;
		$failed     = 0;

		$segment_keys = array();
		if ( ! empty( $campaign->segment_keys ) ) {
			$decoded = json_decode( $campaign->segment_keys, true );
			if ( is_array( $decoded ) ) {
				$segment_keys = $decoded;
			}
		}

		$id_list = get_option( self::IDS_PREFIX . $campaign_id, array() );
		$use_ids = is_array( $id_list ) && ! empty( $id_list );

		while ( true ) {
			if ( $use_ids ) {
				$slice = array_slice( $id_list, $cursor, $batch_size );
				if ( empty( $slice ) ) {
					break;
				}
				$subscribers = WKSPN_Subscriber::get_by_ids( $slice );
				$cursor     += count( $slice );
			} else {
				$subscribers = apply_filters(
					'wkspn_campaign_batch_subscribers',
					null,
					$campaign,
					$cursor,
					$batch_size,
					$segment_keys
				);
				if ( null === $subscribers ) {
					$subscribers = WKSPN_Subscriber::get_active_batch( $cursor, $batch_size, $audience );
				}
				if ( empty( $subscribers ) ) {
					break;
				}
				$last   = end( $subscribers );
				$cursor = $last ? (int) $last->id : $cursor;
			}

			$subscriptions = array();
			foreach ( $subscribers as $sub ) {
				$subscriptions[] = array(
					'endpoint'      => $sub->endpoint,
					'p256dh'        => $sub->p256dh,
					'auth'          => $sub->auth,
					'subscriber_id' => (int) $sub->id,
				);
			}

			$results = $sender->send_batch( $subscriptions, $payload, $parallel );
			$sent   += (int) $results['sent'];
			$failed += (int) $results['failed'];

			self::update_campaign_progress( $campaign_id, $cursor, $sent, $failed );

			if ( count( $subscribers ) < $batch_size ) {
				break;
			}
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->prefix . WKSPN_Campaign::TABLE,
			array(
				'status'       => 'sent',
				'sent_count'   => $sent,
				'failed_count' => $failed,
			),
			array( 'id' => $campaign_id ),
			array( '%s', '%d', '%d' ),
			array( '%d' )
		);

		delete_option( self::PAYLOAD_PREFIX . $campaign_id );
		delete_option( self::IDS_PREFIX . $campaign_id );

		do_action(
			'wkspn_after_send',
			$campaign_id,
			array(
				'sent'        => $sent,
				'failed'      => $failed,
				'campaign_id' => $campaign_id,
			),
			$payload
		);

		return array(
			'sent'   => $sent,
			'failed' => $failed,
		);
	}

	/**
	 * Write mid-send progress to the campaign row (sync and poll UI).
	 *
	 * @param int $campaign_id Campaign ID.
	 * @param int $cursor      Current cursor position.
	 * @param int $sent        Running sent count.
	 * @param int $failed      Running failed count.
	 */
	public static function update_campaign_progress( $campaign_id, $cursor, $sent, $failed ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->prefix . WKSPN_Campaign::TABLE,
			array(
				'send_cursor_id' => $cursor,
				'sent_count'     => $sent,
				'failed_count'   => $failed,
			),
			array( 'id' => $campaign_id ),
			array( '%d', '%d', '%d' ),
			array( '%d' )
		);
	}

	// -----------------------------------------------------------------------
	// Campaign status helpers
	// -----------------------------------------------------------------------

	/**
	 * Recover campaigns stuck in 'sending' (e.g. after a PHP timeout or page refresh).
	 * Marks them as 'failed' and cleans up payload options so new sends are not blocked.
	 *
	 * @return int Number of campaigns recovered.
	 */
	public static function recover_stale_sending_campaigns() {
		global $wpdb;

		$minutes = max( 5, (int) apply_filters( 'wkspn_stale_sending_minutes', 15 ) );
		$table   = $wpdb->prefix . WKSPN_Campaign::TABLE;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT id FROM {$table} WHERE status = 'sending' AND created_at < DATE_SUB( UTC_TIMESTAMP(), INTERVAL %d MINUTE )", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$minutes
			)
		);

		$recovered = 0;
		foreach ( (array) $ids as $id ) {
			$campaign_id = absint( $id );
			if ( ! $campaign_id ) {
				continue;
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update(
				$wpdb->prefix . WKSPN_Campaign::TABLE,
				array( 'status' => 'failed' ),
				array( 'id' => $campaign_id ),
				array( '%s' ),
				array( '%d' )
			);

			delete_option( self::PAYLOAD_PREFIX . $campaign_id );
			delete_option( self::IDS_PREFIX . $campaign_id );

			/**
			 * Fires after a stale sending campaign is marked failed.
			 * Pro hooks wkspn_campaign_cancelled to unschedule Action Scheduler jobs.
			 *
			 * @param int $campaign_id Campaign ID.
			 */
			do_action( 'wkspn_campaign_cancelled', $campaign_id );

			++$recovered;
		}

		return $recovered;
	}

	/**
	 * Count campaigns currently in 'sending' status.
	 *
	 * @return int
	 */
	public static function count_sending() {
		return count( self::get_sending_campaigns() );
	}

	/**
	 * Cancel a campaign that is currently sending.
	 *
	 * Updates the DB status to 'cancelled' and fires wkspn_campaign_cancelled
	 * so Pro can unschedule pending Action Scheduler jobs and clean up options.
	 *
	 * @param int $campaign_id Campaign ID.
	 * @return bool
	 */
	public static function cancel_campaign( $campaign_id ) {
		$campaign_id = absint( $campaign_id );
		$campaign    = WKSPN_Campaign::get_by_id( $campaign_id );
		if ( ! $campaign || 'sending' !== $campaign->status ) {
			return false;
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->update(
			$wpdb->prefix . WKSPN_Campaign::TABLE,
			array( 'status' => 'cancelled' ),
			array( 'id' => $campaign_id ),
			array( '%s' ),
			array( '%d' )
		);

		delete_option( self::PAYLOAD_PREFIX . $campaign_id );
		delete_option( self::IDS_PREFIX . $campaign_id );

		/**
		 * Fires after a campaign is cancelled.
		 * Pro hooks this to unschedule pending Action Scheduler actions.
		 *
		 * @param int $campaign_id Campaign ID.
		 */
		do_action( 'wkspn_campaign_cancelled', $campaign_id );

		return true;
	}

	/**
	 * Estimate the target recipient count for a campaign (used for progress UI).
	 *
	 * @param array  $segment_keys Segment keys.
	 * @param string $audience     all|linked.
	 * @return int
	 */
	public static function estimate_target_count( array $segment_keys, $audience = 'all' ) {
		$filtered = apply_filters( 'wkspn_campaign_target_count', null, $segment_keys, $audience );
		if ( null !== $filtered ) {
			return max( 0, (int) $filtered );
		}

		if ( 'linked' === $audience ) {
			return WKSPN_Subscriber::count_active_linked();
		}

		return WKSPN_Subscriber::count_active();
	}

	// -----------------------------------------------------------------------
	// Progress polling (send dock + admin bar)
	// -----------------------------------------------------------------------

	/**
	 * AJAX handler: return campaigns currently in 'sending' status.
	 */
	public static function ajax_get_sending_campaigns() {
		check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}
		wp_send_json_success( self::get_sending_campaigns() );
	}

	/**
	 * Return all campaigns with status = 'sending', formatted for the UI.
	 *
	 * @return array
	 */
	public static function get_sending_campaigns() {
		global $wpdb;
		$table = $wpdb->prefix . WKSPN_Campaign::TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			"SELECT id, title, sent_count, failed_count, target_count, status, created_at FROM {$table} WHERE status = 'sending' ORDER BY id ASC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
			ARRAY_A
		);
		$out  = array();
		foreach ( (array) $rows as $row ) {
			$target = max( 0, (int) $row['target_count'] );
			$sent   = (int) $row['sent_count'];
			$failed = (int) $row['failed_count'];
			$done   = $sent + $failed;
			$pct    = $target > 0 ? min( 100, round( ( $done / $target ) * 100 ) ) : 0;
			$out[]  = array(
				'id'           => (int) $row['id'],
				'channel'      => 'push',
				'title'        => $row['title'],
				'sent_count'   => $sent,
				'failed_count' => $failed,
				'target_count' => $target,
				'percent'      => $pct,
				'status'       => $row['status'],
			);
		}

		/**
		 * Filter: merge Pro SMS campaigns into send-dock progress polling.
		 *
		 * @param array $out Push campaigns in 'sending' status.
		 */
		return apply_filters( 'wkspn_sending_campaigns', $out );
	}
}

WKSPN_Send_Queue::init();
