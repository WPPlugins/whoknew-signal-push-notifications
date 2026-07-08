<?php
/**
 * Free-plugin upsell hooks (no Pro feature gates).
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers default upsell callbacks on extension hooks.
 */
class WKSPN_Free_Upsells {

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'wkspn_web_app_install_on_phones_section', array( __CLASS__, 'render_install_on_phones_upsell' ), 10, 2 );
		add_action( 'wkspn_campaign_send_notice', array( __CLASS__, 'render_large_sync_send_notice' ), 10, 1 );
		add_action( 'wkspn_auto_publish_send_notice', array( __CLASS__, 'render_auto_publish_sync_notice' ), 10, 1 );
	}

	/**
	 * Install on Phones upsell (replaced by Pro via remove_action when licensed).
	 *
	 * @param array $s          PWA settings.
	 * @param bool  $is_enabled Whether PWA is enabled.
	 */
	public static function render_install_on_phones_upsell( $s, $is_enabled ) {
		unset( $s, $is_enabled );
		$pro_url = 'https://whoknew.io/plugin/whoknew-signal/';
		?>
		<div id="wkspn-install-on-phones-upsell" style="background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px 32px;margin-bottom:24px;">
			<div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:12px;">
				<span style="font-size:22px;line-height:1;"><?php echo esc_html( "\u{1F4F2}" ); ?></span>
				<div style="flex:1;min-width:200px;">
					<h3 style="font-size:18px;font-weight:700;color:#111827;margin:0 0 4px;display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
						<?php esc_html_e( 'Install on Phones', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;background:linear-gradient(135deg,#dbeafe 0%,#bfdbfe 100%);color:#1e40af;padding:3px 10px;border-radius:20px;"><?php esc_html_e( 'Pro', 'whoknew-signal-push-notifications' ); ?></span>
					</h3>
					<p style="font-size:14px;color:#475569;margin:0;line-height:1.65;">
						<?php esc_html_e( 'Turn your website into an app on visitors\' phones -- home screen icon, fullscreen app experience, no App Store required.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
			</div>
			<ul style="margin:0 0 18px 20px;padding:0;font-size:13px;color:#374151;line-height:1.7;">
				<li><?php esc_html_e( 'One-tap install on Android and a guided walkthrough on iPhone (critical for iOS push subscribers).', 'whoknew-signal-push-notifications' ); ?></li>
				<li><?php esc_html_e( 'Paste the [wkspn_install_buttons] shortcode on any page to add smart install buttons.', 'whoknew-signal-push-notifications' ); ?></li>
				<li><?php esc_html_e( 'Customize button style, labels, and desktop behavior from the Web App tab.', 'whoknew-signal-push-notifications' ); ?></li>
			</ul>
			<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer"
				class="button button-primary"
				style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;font-weight:700;">
				<?php esc_html_e( 'Unlock Install on Phones with Pro', 'whoknew-signal-push-notifications' ); ?>
			</a>
		</div>
		<?php
	}

	/**
	 * Warn free users about blocking sends before manual campaign delivery.
	 *
	 * @param int $active_subs Active subscriber count.
	 */
	public static function render_large_sync_send_notice( $active_subs ) {
		if ( wkspn_is_pro() || ! WKSPN_Send_Queue::should_warn_sync_send( $active_subs ) ) {
			return;
		}
		self::print_sync_send_notice_box( (int) $active_subs, 'manual' );
	}

	/**
	 * Warn free users that auto-publish uses the same blocking send path.
	 *
	 * @param int $active_subs Active subscriber count.
	 */
	public static function render_auto_publish_sync_notice( $active_subs ) {
		if ( wkspn_is_pro() || ! WKSPN_Send_Queue::should_warn_sync_send( $active_subs ) ) {
			return;
		}
		self::print_sync_send_notice_box( (int) $active_subs, 'publish' );
	}

	/**
	 * Shared notice markup for large sync sends on Free.
	 *
	 * @param int    $active_subs Subscriber count.
	 * @param string $context     manual|publish.
	 */
	private static function print_sync_send_notice_box( $active_subs, $context ) {
		$pro_url   = 'https://whoknew.io/plugin/whoknew-signal/';
		$threshold = WKSPN_Send_Queue::large_send_notice_threshold();
		?>
		<div class="wkspn-large-send-notice">
			<p class="wkspn-large-send-notice__title">
				<?php
				printf(
					/* translators: %s: formatted subscriber count */
					esc_html__( 'Large audience (%s subscribers)', 'whoknew-signal-push-notifications' ),
					esc_html( WKSPN_Helpers::format_count( $active_subs ) )
				);
				?>
			</p>
			<?php if ( 'publish' === $context ) : ?>
			<p class="wkspn-large-send-notice__body">
				<?php esc_html_e( 'Auto-send on publish runs in the same PHP request as saving your post. Many shared hosts limit each request to 30-60 seconds; large sends may be cut off by your server.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<?php else : ?>
			<p class="wkspn-large-send-notice__body">
				<?php esc_html_e( 'On the free plan, this broadcast runs in one server request while you keep this page open. Many shared hosts limit PHP to 30-60 seconds per request; sends above a few hundred subscribers may not finish.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<?php endif; ?>
			<ul class="wkspn-large-send-notice__list">
				<li>
					<strong><?php esc_html_e( 'WhoKnew Signal Pro:', 'whoknew-signal-push-notifications' ); ?></strong>
					<?php esc_html_e( 'sends in background batches so delivery is not limited to one long request -- you can leave this page.', 'whoknew-signal-push-notifications' ); ?>
				</li>
				<li>
					<strong><?php esc_html_e( 'Your host:', 'whoknew-signal-push-notifications' ); ?></strong>
					<?php
					printf(
						/* translators: %d: subscriber threshold for warnings */
						esc_html__( 'you can ask your host to raise PHP max_execution_time (may help on Free, but you must still keep this tab open until sending finishes).', 'whoknew-signal-push-notifications' ),
						(int) $threshold
					);
					?>
				</li>
			</ul>
			<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer" class="wkspn-large-send-notice__link">
				<?php esc_html_e( 'Upgrade to Pro for background sends', 'whoknew-signal-push-notifications' ); ?> &rarr;
			</a>
		</div>
		<?php
	}
}

new WKSPN_Free_Upsells();
