<?php
/**
 * Admin UI controller for WhoKnew Signal.
 * Renders the tabbed settings interface, enqueues assets, and manages tab routing.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Load all tab files.
require_once WKSPN_PATH . 'includes/admin/tabs/tab-dashboard.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-settings.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-web-app.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-subscribers.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-campaigns.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-license.php';
require_once WKSPN_PATH . 'includes/admin/tabs/tab-get-pro.php';

/**
 * Admin UI controller -- renders the tabbed settings interface, enqueues assets, and routes tabs.
 */
class WKSPN_Admin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Singleton: required so `admin_post_*` hooks exist on `admin-post.php` requests
	 * (the suite menu only constructs the page callback when rendering our settings page).
	 *
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Private constructor -- use instance() to obtain the singleton.
	 */
	private function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_global_send_assets' ), 10, 0 );
		add_action( 'admin_footer', array( $this, 'render_send_dock' ) );
		add_action( 'admin_bar_menu', array( $this, 'register_admin_bar_send_node' ), 999 );
		add_action( 'admin_post_wkspn_delete_subscribers', array( $this, 'handle_delete_subscribers' ) );
		add_action( 'admin_post_wkspn_delete_campaigns', array( $this, 'handle_delete_campaigns' ) );
	}

	/**
	 * Return the ordered tab definitions.
	 *
	 * @return array
	 */
	protected function get_tabs() {
		$tabs = array(
			'dashboard'   => array(
				'label'    => "\u{1F4CA} " . __( 'Dashboard', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_dashboard',
				'locked'   => false,
			),
			'settings'    => array(
				'label'    => "\u{2699}\u{FE0F} " . __( 'Settings', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_settings',
				'locked'   => false,
			),
			'web-app'     => array(
				'label'    => "\u{1F4F1} " . __( 'Web App', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_web_app',
				'locked'   => false,
			),
			'subscribers' => array(
				'label'    => "\u{1F465} " . __( 'Subscribers', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_subscribers',
				'locked'   => false,
			),
			'campaigns'   => array(
				'label'    => "\u{1F4E3} " . __( 'Campaigns', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_campaigns',
				'locked'   => false,
			),
			'license'     => array(
				'label'    => "\u{1F511} " . __( 'License', 'whoknew-signal-push-notifications' ),
				'callback' => 'wkspn_render_tab_license',
				'locked'   => false,
			),
		);

		// Go Pro tab: hidden only when Pro is installed AND license is valid.
		if ( ! wkspn_is_pro() ) {
			$tabs['get-pro'] = array(
				'label'     => "\u{1F680} " . __( 'Go Pro', 'whoknew-signal-push-notifications' ),
				'callback'  => 'wkspn_render_tab_get_pro',
				'locked'    => false,
				'tab_class' => 'nav-tab-get-pro',
			);
		}

		return apply_filters( 'wkspn_admin_tabs', $tabs );
	}

	/**
	 * Determine the active tab slug.
	 *
	 * @return string
	 */
	protected function get_current_tab() {
		$tabs = $this->get_tabs();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only tab routing.
		$raw_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : '';
		return array_key_exists( $raw_tab, $tabs ) ? $raw_tab : array_key_first( $tabs );
	}

	/**
	 * Enqueue admin CSS and JS only on WhoKnew Signal pages.
	 *
	 * @param string $hook WordPress admin page hook.
	 */
	public function enqueue_assets( $hook ) {
		if ( strpos( $hook, 'whoknew-signal' ) === false && strpos( $hook, 'whoknew-for-woo' ) === false ) {
			return;
		}

		wp_enqueue_style(
			'wkspn-admin',
			WKSPN_URL . 'assets/css/admin.css',
			array(),
			WKSPN_VERSION
		);
		wp_enqueue_style(
			'wkspn-toggle',
			WKSPN_URL . 'assets/css/toggle-switch.css',
			array(),
			WKSPN_VERSION
		);
		wp_enqueue_style(
			'wkspn-buttons',
			WKSPN_URL . 'assets/css/button-styles.css',
			array(),
			WKSPN_VERSION
		);

		// Inline critical CSS (tab bar + gradient animation) to prevent FOUC.
		$critical_css = file_get_contents( WKSPN_PATH . 'assets/css/admin-critical.css' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( $critical_css ) {
			wp_add_inline_style( 'wkspn-admin', $critical_css );
		}

		wp_enqueue_media();

		wp_enqueue_script(
			'wkspn-admin',
			WKSPN_URL . 'assets/js/admin.js',
			array( 'jquery' ),
			wkspn_asset_version( 'assets/js/admin.js' ),
			true
		);

		wp_localize_script(
			'wkspn-admin',
			'wkspnAdminVars',
			array(
				'ajaxurl'            => admin_url( 'admin-ajax.php' ),
				'nonce'              => wp_create_nonce( 'wkspn_save_settings' ),
				'adminNonce'         => wp_create_nonce( 'wkspn_admin_nonce' ),
				'publicKey'          => WKSPN_Vapid::get_public_key(),
				'swUrl'              => home_url( '/?wkspn_sw=1' ),
				'restUrl'            => rest_url( 'wkspn/v1' ),
				'isPro'              => wkspn_is_pro() ? 1 : 0,
				'activeSubCount'     => WKSPN_Subscriber::count_active(),
				'largeSendThreshold' => WKSPN_Send_Queue::large_send_notice_threshold(),
				'proUrl'             => 'https://whoknew.io/plugin/whoknew-signal/',
				'strings'            => array(
					'saving'               => __( 'Saving', 'whoknew-signal-push-notifications' ) . "\u{2026}",
					'saved'                => "\u{2705} " . __( 'Settings saved successfully', 'whoknew-signal-push-notifications' ),
					'error'                => __( 'Error saving settings.', 'whoknew-signal-push-notifications' ),
					'sending'              => __( 'Sending', 'whoknew-signal-push-notifications' ) . "\u{2026}",
					'sent'                 => "\u{2705} " . __( 'Test notification sent!', 'whoknew-signal-push-notifications' ),
					'sendError'            => __( 'Failed to send. Check VAPID keys.', 'whoknew-signal-push-notifications' ),
					'queued'               => __( 'Sending in the background', 'whoknew-signal-push-notifications' ),
					'delivered'            => __( 'Delivered', 'whoknew-signal-push-notifications' ),
					'failedLbl'            => __( 'Failed', 'whoknew-signal-push-notifications' ),
					'remaining'            => __( 'remaining', 'whoknew-signal-push-notifications' ),
					'complete'             => __( 'Campaign delivered', 'whoknew-signal-push-notifications' ),
					'sendingTitle'         => __( 'Sending campaigns', 'whoknew-signal-push-notifications' ),
					'viewCampaigns'        => __( 'View all', 'whoknew-signal-push-notifications' ),
					'doNotNavigateAway'    => __( 'Keep this tab open -- your send is running. Closing or navigating away will stop delivery.', 'whoknew-signal-push-notifications' ),
					'doNotNavigateAwayPro' => __( 'Upgrade to Pro and sends run in the background -- close this tab, browse your site, come back when it\'s done.', 'whoknew-signal-push-notifications' ),
					'syncSending'          => __( 'Sending...', 'whoknew-signal-push-notifications' ),
					/* translators: %d: subscriber count */
					'sentToCount'          => __( 'Delivered to %d subscribers.', 'whoknew-signal-push-notifications' ),
					'sendingBackground'    => __( 'Sending in the background', 'whoknew-signal-push-notifications' ),
					'confirmLargeSend'     => sprintf(
							/* translators: %d: subscriber count */
						__( 'Sending to %d subscribers. Keep this tab open while it runs -- the free plan delivers everything in one go while you wait. Upgrade to Pro and it all happens in the background: faster, fully automatic, and you can close this page the moment you click Send. Continue?', 'whoknew-signal-push-notifications' ),
						WKSPN_Subscriber::count_active()
					),
					'sendTimeout'          => __( 'The send request timed out. Your campaign may still be running on the server -- check the Campaigns tab before refreshing.', 'whoknew-signal-push-notifications' ),
					'pushImportChoose'     => __( 'Please choose a CSV file first.', 'whoknew-signal-push-notifications' ),
					'pushImportConfirm'    => __( 'Import this CSV? Existing endpoints will be updated. No welcome notification will be sent.', 'whoknew-signal-push-notifications' ),
					'pushImportBtn'        => __( 'Import', 'whoknew-signal-push-notifications' ),
					'pushImporting'        => __( 'Importing...', 'whoknew-signal-push-notifications' ),
					'pushImportProcessing' => __( 'Processing...', 'whoknew-signal-push-notifications' ),
					'pushImportFailed'     => __( 'Request failed. Please try again.', 'whoknew-signal-push-notifications' ),
				),
				'sendingCount'       => WKSPN_Send_Queue::count_sending(),
				'campaignsUrl'       => admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' ),
			)
		);

		// Tab-specific JS files (extracted from inline scripts for WordPress.org compliance).
		wp_enqueue_script(
			'wkspn-admin-subscribers',
			WKSPN_URL . 'assets/js/admin-subscribers.js',
			array(),
			WKSPN_VERSION,
			true
		);

		wp_enqueue_script(
			'wkspn-admin-settings',
			WKSPN_URL . 'assets/js/admin-settings.js',
			array(),
			WKSPN_VERSION,
			true
		);

		$tab          = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$web_app_deps = array();

		wp_enqueue_script(
			'wkspn-admin-web-app',
			WKSPN_URL . 'assets/js/admin-web-app.js',
			$web_app_deps,
			WKSPN_VERSION,
			true
		);

		// Campaigns JS -- also passes PHP data (nonce, AJAX URL, i18n, segment map).
		$seg_map = array();
		if ( wkspn_is_pro() && class_exists( 'WKSPN_Segmentation' ) ) {
			foreach ( WKSPN_Segmentation::get_smart_segments() as $seg ) {
				$seg_map[ $seg['key'] ] = $seg['name'];
			}
		}
		wp_enqueue_script(
			'wkspn-admin-campaigns',
			WKSPN_URL . 'assets/js/admin-campaigns.js',
			array( 'wkspn-admin' ),
			WKSPN_VERSION,
			true
		);
		wp_localize_script(
			'wkspn-admin-campaigns',
			'wkspnCampaignsData',
			array(
				'nonce'              => wp_create_nonce( 'wkspn_admin_nonce' ),
				'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
				'segMap'             => $seg_map,
				'isPro'              => wkspn_is_pro() ? 1 : 0,
				'activeSubCount'     => WKSPN_Subscriber::count_active(),
				'largeSendThreshold' => WKSPN_Send_Queue::large_send_notice_threshold(),
				'proUrl'             => 'https://whoknew.io/plugin/whoknew-signal/',
				'i18n'               => array(
					'allSubscribers'      => __( 'All subscribers', 'whoknew-signal-push-notifications' ),
					'sendToAll'           => "\u{1F514} " . __( 'Send to All Subscribers', 'whoknew-signal-push-notifications' ),
					'sendToSegment'       => __( 'Send to Segment', 'whoknew-signal-push-notifications' ),
					'sendToSegments'      => __( 'Send to Segments', 'whoknew-signal-push-notifications' ),
					'sendingInBackground' => __( 'Sending in background', 'whoknew-signal-push-notifications' ),
					'failedToSend'        => __( 'Failed to send.', 'whoknew-signal-push-notifications' ),
					'networkError'        => __( 'Network error. Please try again.', 'whoknew-signal-push-notifications' ),
					'confirmLargeSend'    => sprintf(
						/* translators: %d: subscriber count */
						__( 'You are about to send to %d subscribers. Many shared hosts stop PHP after 30-60 seconds. On Free, sending runs in one request -- do not navigate away until it finishes. Pro sends in background batches so you can leave this page. Continue?', 'whoknew-signal-push-notifications' ),
						WKSPN_Subscriber::count_active()
					),
					'doNotNavigateAway'   => __( 'Do not navigate away from this page until sending is complete.', 'whoknew-signal-push-notifications' ),
				),
			)
		);
	}

	/**
	 * Enqueue lightweight global poll script for admin bar progress.
	 */
	public function enqueue_global_send_assets() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		wp_enqueue_script(
			'wkspn-admin-bar-send',
			WKSPN_URL . 'assets/js/admin-bar-send.js',
			array( 'jquery' ),
			WKSPN_VERSION,
			true
		);

		wp_localize_script(
			'wkspn-admin-bar-send',
			'wkspnAdminBarSend',
			array(
				'ajaxurl'      => admin_url( 'admin-ajax.php' ),
				'adminNonce'   => wp_create_nonce( 'wkspn_admin_nonce' ),
				'campaignsUrl' => admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' ),
				'hasSending'   => WKSPN_Send_Queue::count_sending() > 0 ? 1 : 0,
				'strings'      => array(
					'sendingOne'  => __( 'Sending 1 campaign', 'whoknew-signal-push-notifications' ),
					// translators: %d: number of campaigns currently sending.
					'sendingMany' => __( 'Sending %d campaigns', 'whoknew-signal-push-notifications' ),
				),
			)
		);
	}

	/**
	 * Fixed send progress dock on Signal admin pages.
	 */
	public function render_send_dock() {
		if ( ! $this->is_signal_admin_screen() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div id="wkspn-send-dock" class="wkspn-send-dock wkspn-send-dock--hidden" aria-live="polite">
			<div class="wkspn-send-dock__header">
				<div class="wkspn-send-dock__title-wrap">
					<span class="wkspn-send-dock__pulse"></span>
					<strong class="wkspn-send-dock__title"><?php esc_html_e( 'Sending campaigns', 'whoknew-signal-push-notifications' ); ?></strong>
				</div>
				<div class="wkspn-send-dock__actions">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' ) ); ?>" class="wkspn-send-dock__link"><?php esc_html_e( 'View all', 'whoknew-signal-push-notifications' ); ?></a>
					<button type="button" class="wkspn-send-dock__toggle" aria-expanded="true" aria-label="<?php esc_attr_e( 'Collapse send progress', 'whoknew-signal-push-notifications' ); ?>">&#9662;</button>
				</div>
			</div>
			<div class="wkspn-send-dock__list"></div>
		</div>
		<?php
	}

	/**
	 * Admin bar node while campaigns are sending.
	 *
	 * @param WP_Admin_Bar $admin_bar Admin bar instance.
	 */
	public function register_admin_bar_send_node( $admin_bar ) {
		if ( ! current_user_can( 'manage_options' ) || WKSPN_Send_Queue::count_sending() <= 0 ) {
			return;
		}

		$count = WKSPN_Send_Queue::count_sending();
		$label = 1 === $count
			? __( 'Sending 1 campaign', 'whoknew-signal-push-notifications' )
			: sprintf(
				/* translators: %d: number of campaigns */
				__( 'Sending %d campaigns', 'whoknew-signal-push-notifications' ),
				$count
			);

		$admin_bar->add_node(
			array(
				'id'    => 'wkspn-sending',
				'title' => '<span class="wkspn-ab-pulse"></span> ' . esc_html( $label ),
				'href'  => admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' ),
				'meta'  => array(
					'class' => 'wkspn-ab-sending',
				),
			)
		);

		foreach ( WKSPN_Send_Queue::get_sending_campaigns() as $campaign ) {
			$channel = ! empty( $campaign['channel'] ) ? $campaign['channel'] : 'push';
			$admin_bar->add_node(
				array(
					'parent' => 'wkspn-sending',
					'id'     => 'wkspn-sending-' . sanitize_key( $channel ) . '-' . (int) $campaign['id'],
					'title'  => esc_html( wp_trim_words( $campaign['title'], 6 ) ) . ' (' . (int) $campaign['percent'] . '%)',
					'href'   => admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' ),
				)
			);
		}
	}

	/**
	 * Whether the current screen is a Signal admin page.
	 *
	 * @return bool
	 */
	private function is_signal_admin_screen() {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen ) {
			return false;
		}
		return strpos( $screen->id, 'whoknew-signal' ) !== false || strpos( $screen->id, 'whoknew-for-woo' ) !== false;
	}

	/**
	 * Render the full admin page (header + tabs + content + footer).
	 */
	public function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'whoknew-signal-push-notifications' ) );
		}

		$tabs        = $this->get_tabs();
		$current_tab = $this->get_current_tab();
		?>
		<div class="wrap wkspn-align-left">
			<div class="wkspn-settings">

				<!-- Banner image -->
				<?php
				$banner = WKSPN_URL . 'assets/images/whoknew_banner_signal.png';
				?>
				<img src="<?php echo esc_url( $banner ); ?>"
					alt="<?php echo esc_attr( __( 'WhoKnew Signal', 'whoknew-signal-push-notifications' ) . "\u{2122}" ); ?>"
					style="width:1200px;height:100px;max-width:100%;display:block;margin:0 0 24px 0;border-radius:12px;object-fit:contain;">

				<!-- Page heading -->
				<h1 style="font-size:32px;font-weight:800;color:#1e3a8a;margin:0 0 4px 0;letter-spacing:-0.5px;">
					<?php echo esc_html( __( 'WhoKnew Signal', 'whoknew-signal-push-notifications' ) . "\u{2122}" ); ?>
					<span style="font-size:13px;font-weight:600;color:#6b7280;letter-spacing:1px;vertical-align:middle;margin-left:10px;">
						<?php echo esc_html( WKSPN_TAGLINE ); ?>
					</span>
			<?php if ( wkspn_pro_installed() ) : ?>
				<span class="wkspn-pro-status-badge <?php echo wkspn_is_pro() ? 'wkspn-pro-status-badge--active' : 'wkspn-pro-status-badge--inactive'; ?>"
					title="<?php echo wkspn_is_pro() ? esc_attr__( 'Pro license active', 'whoknew-signal-push-notifications' ) : esc_attr__( 'Pro installed -- activate your license', 'whoknew-signal-push-notifications' ); ?>">
					PRO<?php echo wkspn_is_pro() ? '' : ' &#x26A0;'; ?>
				</span>
			<?php endif; ?>
				</h1>

				<p style="font-size:14px;color:#6b7280;margin:0 0 24px 0;">
					<?php esc_html_e( 'Truly self-hosted web push notifications & PWA. Your subscribers, your data, your server.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<!-- Tab navigation -->
				<nav class="nav-tab-wrapper">
					<?php foreach ( $tabs as $slug => $tab ) : ?>
						<?php
						// A tab with no_link => true is a structural element (e.g. a row break),
						// rendered as a plain <span> so it participates in flex layout without
						// being a clickable navigation item.
						if ( ! empty( $tab['no_link'] ) ) :
							$extra_class = ! empty( $tab['tab_class'] ) ? esc_attr( $tab['tab_class'] ) : '';
							?>
						<span class="<?php echo esc_attr( $extra_class ); ?>"></span>
						<?php else : ?>
							<?php $is_active = ( $slug === $current_tab ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=' . $slug ) ); ?>"
							class="nav-tab <?php echo $is_active ? 'nav-tab-active' : ''; ?> <?php echo ! empty( $tab['locked'] ) ? 'nav-tab-locked' : ''; ?> <?php echo ! empty( $tab['tab_class'] ) ? esc_attr( $tab['tab_class'] ) : ''; ?>">
							<?php echo esc_html( $tab['label'] ); ?>
						</a>
						<?php endif; ?>
					<?php endforeach; ?>
				</nav>

				<!-- Tab content -->
				<div class="wkspn-tab-content">
					<?php
					if ( isset( $tabs[ $current_tab ]['callback'] ) && is_callable( $tabs[ $current_tab ]['callback'] ) ) {
						call_user_func( $tabs[ $current_tab ]['callback'] );
					}
					?>
				</div>

			<!-- Footer -->
			<div style="margin-top:40px;padding-top:20px;border-top:1px solid #e5e7eb;text-align:center;">
				<p style="font-size:13px;color:#9ca3af;margin:0;display:inline-flex;align-items:center;gap:6px;flex-wrap:wrap;justify-content:center;">
					<span>
					<?php
					printf(
						/* translators: 1: trademark 2: version */
						esc_html__( 'WhoKnew Signal%1$s v%2$s', 'whoknew-signal-push-notifications' ),
						"\u{2122}",
						esc_html( WKSPN_VERSION )
					);
					?>
					&nbsp;<?php echo esc_html( "\u{00B7}" ); ?>&nbsp;
					<span class="whoknew-footer-text">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="14" height="14" style="display:inline-block;vertical-align:middle;position:relative;top:-1px;flex-shrink:0;" aria-hidden="true">
							<g>
								<path d="M3.7.8l-.7,15.8c0,.8.6,1.4,1.4,1.3,6.2-.5,11.4-4.6,11.4-10.9V.8c-1.1,0-2.2.3-3.1.8-.9-.5-2-.9-3.2-.9s-2.2.3-3.1.9c-.9-.5-1.6-.8-2.8-.8h.1Z" fill="#10b981"/>
								<path d="M4.5,5.7c0,1.6,1.3,2.8,2.8,2.8s1.1-.2,1.5-.4l1.3,1.3,1.3-1.3c.4.3,1,.4,1.5.4,1.6,0,2.8-1.3,2.8-2.8s-1.3-2.8-2.8-2.8-2.7,1.1-2.8,2.6h0c0-1.4-1.3-2.6-2.8-2.6s-2.8,1.3-2.8,2.8h0Z" fill="#fff"/>
								<path d="M3.6,18.6c0,.5,0,1.2.5,1.3.7,0,1.6,0,2.2-.3,2.2-.4,5-1.3,6.4-3,1.8-1.9,3.3-4,4-6.5.3-1.2.4-2.4.4-3.6V1.1c0-.7-.4-.8-1.1-.8s-1.4.2-2.1.5c-.4.2-.5.2-.8,0-.3,0-.5-.2-.8-.3-1.2-.4-2.6-.5-3.8,0-.5,0-1.1.6-1.5.6s-1.1-.3-1.6-.4c-.4,0-1.5-.5-1.8,0-.2.3,0,1,0,1.3v7.7c0,1.4-.2,2.8,0,4.1v5h0v-.2ZM7.2,1.1h0ZM4.8,18.8c0-2.9-.4-5.7-.3-8.7,0-1.6.2-3.3.3-4.9V1.3c.6,0,1.1.2,1.6.4.3,0,.7.4,1.1.4s.7-.4,1.1-.5c.5-.2,1.1-.3,1.6-.4s1.1,0,1.7,0,1.1.5,1.7.7c.4,0,.6,0,.9-.2.6-.2,1.2-.3,1.8-.4,0,2.1.3,4.1,0,6.1-.2,2-.7,3.8-1.7,5.4-.9,1.5-2.2,3.2-3.7,4.2-1.3.9-3.2,1.7-4.8,1.7h-1.3,0Z"/>
								<path d="M5.9,8c.5.4,1.2.7,1.8.7h.7c.4,0,.4-.3.8,0,.4.3.8,1.1,1.3.7.2,0,.4-.4.5-.6,0,0,.3-.5.5-.5s.7.3.9.3c.7,0,1.5,0,2.1-.3.9-.6,1.4-1.9,1.3-2.9-.3-2.8-4.2-3.5-5.4-1-1.2-2.3-5.1-1.7-5.3,1,0,.9.3,2.2,1,2.8h0l-.2-.2ZM7.9,3.7c.6,0,1.1.3,1.5.8.3.4.3.7.5,1.2,0,.3.4.7.7.3.2-.2.2-.7.3-.9.4-.9,1.5-1.7,2.5-1.4s1.8,1.4,1.6,2.5c0,.7-.6,1.5-1.2,1.8-.5.2-1.1.2-1.6,0-.5,0-.6-.4-1.1,0-.2,0-.7.7-.9.7s-.4-.4-.5-.5c-.3-.2-.5-.5-.9-.4-.2,0-.4.3-.6.4h-.9c-1.1,0-1.9-1.1-1.8-2.2,0-1.3,1.1-2.4,2.4-2.3h0Z"/>
								<path d="M7.5,5.3c0-.4-.5.3-.7.4-.9.7-1.1.3,0,.9.8.4,1.8,0,2.1-.9,0-.2.2-.9,0-.9s-.5.7-.7.8c-.2,0-.5,0-.6-.2"/>
								<path d="M11.6,6.5c.2.4.7.7,1.1.8.9,0,1.8-.7,1.7-1.6,0-.6-.4-1.1-.9-1.3-.2,0-1.1-.3-1.1,0s.4.3.4.5v.5c0,.2-.4.4-.7.3l-.6-.4c-.3,0,.1,1.1.1,1.2h0Z"/>
							</g>
						</svg>
						<?php
						// translators: %s: heart emoji character.
						printf( esc_html__( 'Made with %s by WhoKnew', 'whoknew-signal-push-notifications' ), "\u{2665}" );
						?>
					</span>
						&nbsp;<?php echo esc_html( "\u{00B7}" ); ?>&nbsp;
					<a href="https://whoknew.io/docs/whoknew-signal/" target="_blank" style="color:#6b7280;text-decoration:none;">
						<?php esc_html_e( 'Documentation', 'whoknew-signal-push-notifications' ); ?>
					</a>
					&nbsp;<?php echo esc_html( "\u{00B7}" ); ?>&nbsp;
					<a href="https://wordpress.org/support/plugin/whoknew-signal-push-notifications/" target="_blank" style="color:#6b7280;text-decoration:none;">
						<?php esc_html_e( 'Support', 'whoknew-signal-push-notifications' ); ?>
					</a>
					</span>
				</p>
				</div>

			</div>
		</div>
		<?php
	}

	/**
	 * Handle subscriber delete form submission (single or bulk).
	 */
	public function handle_delete_subscribers() {
		check_admin_referer( 'wkspn_delete_subscribers' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		$ids = isset( $_POST['wkspn_subscriber_ids'] )
			? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['wkspn_subscriber_ids'] ) ) )
			: array();

		$deleted = 0;
		if ( ! empty( $ids ) ) {
			$deleted = WKSPN_Subscriber::delete_by_ids( $ids );
		}

		$redirect = add_query_arg(
			array(
				'page'    => 'whoknew-signal-push-notifications',
				'tab'     => 'subscribers',
				'deleted' => $deleted,
			),
			admin_url( 'admin.php' )
		);
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Handle campaign bulk-delete form submission.
	 */
	public function handle_delete_campaigns() {
		check_admin_referer( 'wkspn_delete_campaigns' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		$ids = isset( $_POST['wkspn_campaign_ids'] )
			? array_filter( array_map( 'absint', (array) wp_unslash( $_POST['wkspn_campaign_ids'] ) ) )
			: array();

		$deleted = empty( $ids ) ? 0 : WKSPN_Campaign::delete_by_ids( $ids );

		$redirect_url = add_query_arg(
			array(
				'page'    => 'whoknew-signal-push-notifications',
				'tab'     => 'campaigns',
				'deleted' => $deleted,
			),
			admin_url( 'admin.php' )
		);

		wp_safe_redirect( $redirect_url );
		exit;
	}
}

add_action(
	'plugins_loaded',
	static function () {
		WKSPN_Admin::instance();
	},
	20
);

// phpcs:disable Generic.Files.OneObjectStructurePerFile.MultipleFound
/**
 * Thin wrapper used by the shared WhoKnew suite menu as the submenu page callback.
 *
 * Defined after WKSPN_Admin so this file's primary class name matches the filename.
 */
class WKSPN_Admin_Menu_Proxy {
// phpcs:enable

	/**
	 * Render Signal admin page (delegates to singleton).
	 */
	public function render() {
		WKSPN_Admin::instance()->render();
	}
}
