<?php
/**
 * WhoKnew.io Admin Menu
 * Centralizes menu for all WhoKnew.io plugins.
 * Loaded by the first WhoKnew plugin to boot; subsequent plugins skip this file.
 *
 * @package WhoKnew
 * @version 1.1.1
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WhoKnew_For_Woo_Menu' ) ) {

	/**
	 * Shared WhoKnew admin menu manager.
	 *
	 * Registers the top-level WhoKnew menu item and delegates sub-pages to each
	 * individual plugin. Only one instance is created -- whichever plugin boots
	 * first. All subsequent plugins skip the class definition.
	 *
	 * @package WhoKnew
	 */
	class WhoKnew_For_Woo_Menu {

		/**
		 * Registered plugin entries for the menu.
		 *
		 * @var array
		 */
		private $plugins = array();

		/**
		 * Constructor -- hooks the menu and icon styles.
		 */
		public function __construct() {
			add_action( 'admin_menu', array( $this, 'register_menu' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_icon_styles' ), 9999 );
		}

		/**
		 * Register the top-level WhoKnew admin menu page.
		 */
		public function register_menu() {
			add_menu_page(
				__( 'WhoKnew Plugins', 'whoknew-signal-push-notifications' ),
				__( 'WhoKnew', 'whoknew-signal-push-notifications' ),
				'manage_options',
				'whoknew-for-woo',
				array( $this, 'render_main_page' ),
				'none',
				80
			);

			add_submenu_page(
				'whoknew-for-woo',
				__( 'Overview', 'whoknew-signal-push-notifications' ),
				__( 'Overview', 'whoknew-signal-push-notifications' ),
				'manage_options',
				'whoknew-for-woo',
				array( $this, 'render_main_page' )
			);

			$this->plugins = apply_filters( 'whoknew_suite_plugins', array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared suite hook; intentionally uses suite-level prefix across all WhoKnew plugins.

			foreach ( $this->plugins as $slug => $plugin ) {
				if ( ! isset( $plugin['name'], $plugin['callback'] ) || ! class_exists( $plugin['callback'] ) ) {
					continue;
				}
				add_submenu_page(
					'whoknew-for-woo',
					esc_html( $plugin['name'] ) . ' ' . __( 'Settings', 'whoknew-signal-push-notifications' ),
					esc_html( $plugin['name'] ),
					'manage_options',
					$slug,
					array( new $plugin['callback'](), 'render' )
				);
			}

			global $submenu;
			if ( isset( $submenu['whoknew-for-woo'] ) ) {
				$submenu['whoknew-for-woo'][0][0] = __( 'Overview', 'whoknew-signal-push-notifications' ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}

		/**
		 * Enqueue inline CSS for the WhoKnew SVG admin menu icon.
		 */
		public function enqueue_icon_styles() {
			$ver = defined( 'WKSPN_VERSION' ) ? WKSPN_VERSION
				: ( defined( 'WHOKNEWSHIELD_VERSION' ) ? WHOKNEWSHIELD_VERSION : '1.0.0' );

			wp_register_style( 'whoknew-menu-icon-fix', false, array(), $ver ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion
			wp_enqueue_style( 'whoknew-menu-icon-fix' );

			$svg_raw  = '<?xml version="1.0" encoding="UTF-8"?><svg id="Layer_1" xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 20 20" width="20px" height="20px"><g id="icons"><g><path d="M3.7.8l-.7,15.8c0,.8.6,1.4,1.4,1.3,6.2-.5,11.4-4.6,11.4-10.9V.8c-1.1,0-2.2.3-3.1.8-.9-.5-2-.9-3.2-.9s-2.2.3-3.1.9c-.9-.5-1.6-.8-2.8-.8h.1Z" fill="#10b981"/><path d="M4.5,5.7c0,1.6,1.3,2.8,2.8,2.8s1.1-.2,1.5-.4l1.3,1.3,1.3-1.3c.4.3,1,.4,1.5.4,1.6,0,2.8-1.3,2.8-2.8s-1.3-2.8-2.8-2.8-2.7,1.1-2.8,2.6h0c0-1.4-1.3-2.6-2.8-2.6s-2.8,1.3-2.8,2.8h0Z" fill="#fff"/><path d="M3.6,18.6c0,.5,0,1.2.5,1.3.7,0,1.6,0,2.2-.3,2.2-.4,5-1.3,6.4-3,1.8-1.9,3.3-4,4-6.5.3-1.2.4-2.4.4-3.6V1.1c0-.7-.4-.8-1.1-.8s-1.4.2-2.1.5c-.4.2-.5.2-.8,0-.3,0-.5-.2-.8-.3-1.2-.4-2.6-.5-3.8,0-.5,0-1.1.6-1.5.6s-1.1-.3-1.6-.4c-.4,0-1.5-.5-1.8,0-.2.3,0,1,0,1.3v7.7c0,1.4-.2,2.8,0,4.1v5h0v-.2ZM7.2,1.1h0ZM4.8,18.8c0-2.9-.4-5.7-.3-8.7,0-1.6.2-3.3.3-4.9V1.3c.6,0,1.1.2,1.6.4.3,0,.7.4,1.1.4s.7-.4,1.1-.5c.5-.2,1.1-.3,1.6-.4s1.1,0,1.7,0,1.1.5,1.7.7c.4,0,.6,0,.9-.2.6-.2,1.2-.3,1.8-.4,0,2.1.3,4.1,0,6.1-.2,2-.7,3.8-1.7,5.4-.9,1.5-2.2,3.2-3.7,4.2-1.3.9-3.2,1.7-4.8,1.7h-1.3,0Z"/><path d="M5.9,8c.5.4,1.2.7,1.8.7h.7c.4,0,.4-.3.8,0,.4.3.8,1.1,1.3.7.2,0,.4-.4.5-.6,0,0,.3-.5.5-.5s.7.3.9.3c.7,0,1.5,0,2.1-.3.9-.6,1.4-1.9,1.3-2.9-.3-2.8-4.2-3.5-5.4-1-1.2-2.3-5.1-1.7-5.3,1,0,.9.3,2.2,1,2.8h0l-.2-.2ZM7.9,3.7c.6,0,1.1.3,1.5.8.3.4.3.7.5,1.2,0,.3.4.7.7.3.2-.2.2-.7.3-.9.4-.9,1.5-1.7,2.5-1.4s1.8,1.4,1.6,2.5c0,.7-.6,1.5-1.2,1.8-.5.2-1.1.2-1.6,0-.5,0-.6-.4-1.1,0-.2,0-.7.7-.9.7s-.4-.4-.5-.5c-.3-.2-.5-.5-.9-.4-.2,0-.4.3-.6.4h-.9c-1.1,0-1.9-1.1-1.8-2.2,0-1.3,1.1-2.4,2.4-2.3h0Z"/></g></g></svg>';
			$svg_data = rawurlencode( $svg_raw );

			$css = '#adminmenu li.toplevel_page_whoknew-for-woo div.wp-menu-image:before {
				content: "" !important;
				display: block !important;
				width: 20px !important;
				height: 20px !important;
				margin: 0 auto !important;
				background-image: url("data:image/svg+xml,' . $svg_data . '") !important;
				background-size: 20px 20px !important;
				background-repeat: no-repeat !important;
				background-position: center !important;
				opacity: 1 !important;
				filter: none !important;
			}
			#adminmenu li.toplevel_page_whoknew-for-woo.current div.wp-menu-image:before,
			#adminmenu li.toplevel_page_whoknew-for-woo.wp-has-current-submenu div.wp-menu-image:before,
			#adminmenu li.toplevel_page_whoknew-for-woo.wp-menu-open div.wp-menu-image:before,
			#adminmenu li.toplevel_page_whoknew-for-woo:hover div.wp-menu-image:before {
				opacity: 1 !important;
				filter: none !important;
			}
			#adminmenu li.toplevel_page_whoknew-for-woo div.wp-menu-image img {
				display: none !important;
			}';

			wp_add_inline_style( 'whoknew-menu-icon-fix', $css );
		}

		/**
		 * Render the main WhoKnew hub page shown when no sub-plugin menu is active.
		 */
		public function render_main_page() {
			$image_url = '';
			if ( defined( 'WKSPN_URL' ) ) {
				$image_url = WKSPN_URL . 'assets/images/whoknew_banner_signal.png';
			} elseif ( defined( 'WHOKNEWSHIELD_URL' ) ) {
				$image_url = WHOKNEWSHIELD_URL . 'assets/images/whoknew_banner_shield.webp';
			}
			?>
			<div class="wrap" style="padding: 20px 0;">
				<div style="max-width: 1200px; margin: 0;">
					<?php if ( $image_url ) : ?>
						<img src="<?php echo esc_url( $image_url ); ?>"
							alt="<?php esc_attr_e( 'WhoKnew Plugins Overview', 'whoknew-signal-push-notifications' ); ?>"
							style="width: 1200px; height: 100px; max-width: 100%; display: block; margin: 0 0 20px 0; border-radius: 8px; object-fit: contain;">
					<?php endif; ?>
					<div style="background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,.06); border: 1px solid #e5e7eb;">
						<h1 style="font-size: 28px; font-weight: 700; color: #1e3a8a; margin: 0 0 20px 0; letter-spacing: -.5px;">
							<?php esc_html_e( 'WhoKnew Plugins', 'whoknew-signal-push-notifications' ); ?>
						</h1>
						<p style="font-size: 16px; color: #1f2937; line-height: 1.6; margin: 0 0 20px 0;">
							<?php esc_html_e( 'Welcome to your WhoKnew plugin suite. Each plugin below is installed and active on your site.', 'whoknew-signal-push-notifications' ); ?>
						</p>
						<?php foreach ( $this->plugins as $slug => $plugin ) : ?>
							<?php $display = isset( $plugin['display_name'] ) ? $plugin['display_name'] : $plugin['name']; ?>
							<div style="margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #f1f5f9;">
								<h2 style="font-size: 18px; font-weight: 600; color: #1e3a8a; margin: 0 0 8px 0;">
									<?php echo esc_html( $display ); ?>
								</h2>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . esc_attr( $slug ) ) ); ?>"
									class="button button-primary"
									style="background: linear-gradient(to right,#1e3a8a,#3b82f6); border: none; color: #fff; font-weight: 600; border-radius: 6px;">
									<?php esc_html_e( 'Go to Settings', 'whoknew-signal-push-notifications' ); ?>
								</a>
							</div>
						<?php endforeach; ?>
					</div>
				</div>
			</div>
			<?php
		}
	}

	if ( empty( $GLOBALS['whoknew_for_woo_menu_instance'] ) ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Shared suite global; intentionally uses suite-level prefix across all WhoKnew plugins.
		$GLOBALS['whoknew_for_woo_menu_instance'] = new WhoKnew_For_Woo_Menu(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	}
}
