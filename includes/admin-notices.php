<?php
/**
 * Admin notices for WhoKnew Signal™.
 * Loaded on all admin pages; notices can appear anywhere in the admin.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'admin_enqueue_scripts', 'wkspn_enqueue_notice_assets' );
/**
 * Enqueue admin notice styles and scripts.
 */
function wkspn_enqueue_notice_assets() {
	if ( ! is_admin() ) {
		return;
	}
	wp_enqueue_style(
		'wkspn-admin-notices',
		WKSPN_URL . 'assets/css/admin-notices.css',
		array(),
		WKSPN_VERSION
	);
	wp_enqueue_script(
		'wkspn-admin-notices',
		WKSPN_URL . 'assets/js/admin-notices.js',
		array( 'jquery' ),
		WKSPN_VERSION,
		true
	);
	wp_localize_script(
		'wkspn-admin-notices',
		'wkspnNotices',
		array(
			'reviewDismissHours' => 720,
			'reviewNonce'        => wp_create_nonce( 'wkspn_review_dismiss' ),
			'proNonce'           => wp_create_nonce( 'wkspn_dismiss_pro_notice' ),
		)
	);
}

/**
 * Render a styled admin notice matching the WhoKnew suite design.
 *
 * @param string $message  HTML message (kses-filtered).
 * @param string $type        Notice type: info|success|warning|error.
 * @param string $extra_class Additional CSS class.
 */
function wkspn_admin_notice( $message, $type = 'info', $extra_class = '' ) {
	if ( empty( $message ) ) {
		return;
	}

	$icon_class   = 'dashicons-info';
	$border_color = '#1e3a8a';
	$text_color   = '#1a1a1a';
	$background   = 'linear-gradient(135deg,#e6e9f0 0%,#ffffff 100%)';

	switch ( $type ) {
		case 'warning':
			$icon_class   = 'dashicons-warning';
			$border_color = '#ca8a04';
			$text_color   = '#713f12';
			$background   = 'linear-gradient(135deg,#fefce8 0%,#fffbeb 100%)';
			break;
		case 'error':
			$icon_class   = 'dashicons-no-alt';
			$border_color = '#dc2626';
			$text_color   = '#7f1d1d';
			$background   = 'linear-gradient(135deg,#fef2f2 0%,#fee2e2 100%)';
			break;
		case 'success':
			$icon_class   = 'dashicons-yes';
			$border_color = '#16a34a';
			$text_color   = '#14532d';
			$background   = 'linear-gradient(135deg,#f0fdf4 0%,#dcfce7 100%)';
			break;
	}
	?>
	<div class="notice is-dismissible wkspn-notice wkspn-notice-<?php echo esc_attr( $type ); ?> <?php echo esc_attr( $extra_class ); ?>">
		<div class="wkspn-notice-inner" style="background:<?php echo esc_attr( $background ); ?>;border-left:4px solid <?php echo esc_attr( $border_color ); ?>;padding:15px 20px;display:flex;align-items:center;gap:10px;border-radius:4px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
			<span class="dashicons <?php echo esc_attr( $icon_class ); ?>" style="color:<?php echo esc_attr( $border_color ); ?>;font-size:24px;width:24px;height:24px;flex-shrink:0;"></span>
			<p style="color:<?php echo esc_attr( $text_color ); ?>;font-size:14px;margin:0;line-height:1.5;">
				<?php
				echo wp_kses(
					$message,
					array(
						'a'      => array(
							'href'   => array(),
							'target' => array(),
							'style'  => array(),
							'class'  => array(),
						),
						'strong' => array(),
						'span'   => array( 'class' => array() ),
					)
				);
				?>
			</p>
		</div>
	</div>
	<?php
}

/**
 * Upsell notice — shown after 14 days if Pro is not active.
 */
add_action( 'admin_notices', 'wkspn_upsell_notice' );
/**
 * Render the Pro upsell admin notice on Signal settings pages.
 */
function wkspn_upsell_notice() {
	if ( wkspn_is_pro() ) {
		return;
	}
	if ( isset( $_COOKIE['wkspn_upsell_dismissed'] ) && '1' === $_COOKIE['wkspn_upsell_dismissed'] ) {
		return;
	}

	$install_time = get_option( 'wkspn_installed_time' );
	if ( ! $install_time ) {
		update_option( 'wkspn_installed_time', time() );
		return;
	}
	if ( ( time() - $install_time ) < 14 * DAY_IN_SECONDS ) {
		return;
	}

	$allowed_pages = array( 'whoknew_page_whoknew-signal', 'dashboard' );
	$screen        = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, $allowed_pages, true ) ) {
		return;
	}

	$get_pro_url = admin_url( 'admin.php?page=whoknew-signal&tab=get-pro' );
	$has_woo     = class_exists( 'WooCommerce' );

	$messages = array(
		'📈 <strong>' . esc_html__( 'Unlimited subscribers are already included.', 'whoknew-signal-push-notifications' ) . '</strong> '
		. esc_html__( 'No 250- or 2,000-subscriber cap like other push plugins. Pro adds Install on Phones, background sends, and analytics', 'whoknew-signal-push-notifications' )
		. ( $has_woo ? esc_html__( ', WooCommerce automation', 'whoknew-signal-push-notifications' ) : '' )
		. esc_html__( ' -- $80/year.', 'whoknew-signal-push-notifications' )
		. ' <a href="' . esc_url( $get_pro_url ) . '"><strong>' . esc_html__( 'See Pro Features', 'whoknew-signal-push-notifications' ) . '</strong></a>',

		'📈 <strong>' . esc_html__( 'Ready for Pro growth tools?', 'whoknew-signal-push-notifications' ) . '</strong> '
		. ( $has_woo
			? esc_html__( 'WhoKnew Signal Pro adds Install on Phones, background sends, rich images, WooCommerce triggers, analytics, and segmentation. Just $80/year.', 'whoknew-signal-push-notifications' )
			: esc_html__( 'WhoKnew Signal Pro adds Install on Phones, background sends, rich images, advanced analytics, and segmentation. Just $80/year.', 'whoknew-signal-push-notifications' ) )
		. ' <a href="' . esc_url( $get_pro_url ) . '"><strong>' . esc_html__( 'Upgrade Now', 'whoknew-signal-push-notifications' ) . '</strong></a>',
	);

	if ( $has_woo ) {
		$messages[] = '🛒 <strong>' . esc_html__( 'Turn abandoned carts into sales.', 'whoknew-signal-push-notifications' ) . '</strong> '
			. esc_html__( 'WhoKnew Signal Pro integrates with WooCommerce to send automated cart recovery, order status, and back-in-stock notifications. Starting at $8/month.', 'whoknew-signal-push-notifications' )
			. ' <a href="' . esc_url( $get_pro_url ) . '"><strong>' . esc_html__( 'Learn More', 'whoknew-signal-push-notifications' ) . '</strong></a>';
	} else {
		$messages[] = "\u{1F4F1} <strong>" . esc_html__( 'Get more iOS and Android subscribers.', 'whoknew-signal-push-notifications' ) . '</strong> '
			. esc_html__( 'Pro adds the Install on Phones shortcode -- smart Android install and a guided Safari walkthrough so visitors can subscribe on mobile, including iPhone.', 'whoknew-signal-push-notifications' )
			. ' <a href="' . esc_url( $get_pro_url ) . '"><strong>' . esc_html__( 'Learn More', 'whoknew-signal-push-notifications' ) . '</strong></a>';

		$messages[] = "\u{1F4CA} <strong>" . esc_html__( 'See what your notifications actually do.', 'whoknew-signal-push-notifications' ) . '</strong> '
			. esc_html__( 'WhoKnew Signal Pro adds click-through rates, subscriber growth charts, segmentation, and campaign analytics -- starting at $8/month.', 'whoknew-signal-push-notifications' )
			. ' <a href="' . esc_url( $get_pro_url ) . '"><strong>' . esc_html__( 'Learn More', 'whoknew-signal-push-notifications' ) . '</strong></a>';
	}

	wkspn_admin_notice( $messages[ array_rand( $messages ) ], 'info', 'wkspn-upsell-notice' );
}

/**
 * Review notice — shown 30 days after install.
 */
add_action( 'admin_notices', 'wkspn_review_notice' );
/**
 * Render the review request notice (shown 30 days after install).
 */
function wkspn_review_notice() {
	if ( isset( $_COOKIE['wkspn_review_dismissed'] ) && '1' === $_COOKIE['wkspn_review_dismissed'] ) {
		return;
	}

	$allowed_pages = array( 'dashboard', 'whoknew_page_whoknew-signal', 'toplevel_page_whoknew-signal' );
	$screen        = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, $allowed_pages, true ) ) {
		return;
	}

	$user_id = get_current_user_id();
	if ( get_user_meta( $user_id, 'wkspn_review_notice_dismissed', true ) ) {
		return;
	}

	$install_date = get_option( 'wkspn_activation_date' );
	$days_to_wait = apply_filters( 'wkspn_review_wait_days', 30 );
	if ( ! $install_date || ( time() - $install_date ) < $days_to_wait * DAY_IN_SECONDS ) {
		return;
	}

	// Pro overrides the review URL and text via wkspn_review_url / wkspn_review_text filters.
	$review_url  = apply_filters( 'wkspn_review_url', 'https://wordpress.org/support/plugin/whoknew-signal-push-notifications/reviews/' );
	$review_text = apply_filters( 'wkspn_review_text', __( 'leaving a quick review', 'whoknew-signal-push-notifications' ) );

	$message = sprintf(
		/* translators: 1: opening <a> tag, 2: closing </a> tag, 3: review link text */
		__( 'Hey! We hope <strong>WhoKnew Signal</strong> is growing your audience. If you have a moment, %1$s%3$s%2$s would mean the world to our small team and help other WordPress users discover truly self-hosted push notifications. Thanks!', 'whoknew-signal-push-notifications' ),
		'<a class="wkspn-review-link" href="' . esc_url( $review_url ) . '" target="_blank">',
		'</a>',
		esc_html( $review_text )
	);

	wkspn_admin_notice( $message, 'success', 'wkspn-review-notice' );
}

/**
 * Dismiss review notice permanently when user clicks the review link.
 */
add_action( 'admin_init', 'wkspn_review_link_clicked' );
/**
 * Dismiss the review notice permanently when the user clicks the review link.
 */
function wkspn_review_link_clicked() {
	if ( isset( $_GET['wkspn-reviewed'], $_GET['_wpnonce'] ) ) {
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'wkspn_review_dismiss' ) ) {
			wp_die( 'Security check failed.' );
		}
		add_user_meta( get_current_user_id(), 'wkspn_review_notice_dismissed', 'true', true );
		wp_safe_redirect( remove_query_arg( array( 'wkspn-reviewed', '_wpnonce' ) ) );
		exit;
	}
}

/**
 * Pro-missing notice — shown on Dashboard when Pro was previously installed but is now inactive.
 */
add_action( 'admin_notices', 'wkspn_pro_missing_notice' );
/**
 * Render a notice when Pro was previously installed but is now inactive.
 */
function wkspn_pro_missing_notice() {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( get_option( 'wkspn_pro_missing_notice_dismissed' ) || wkspn_is_pro() ) {
		return;
	}

	$pro_was_installed = get_option( 'wkspn_pro_was_installed', false );
	$has_license_key   = ! empty( get_option( 'wkspnpro_license_key' ) );

	if ( ! $pro_was_installed && ! $has_license_key ) {
		return;
	}
	?>
	<div class="notice notice-warning is-dismissible wkspn-pro-missing-notice" style="border-left-color:#f59e0b;padding:15px;">
		<h3 style="margin:0 0 10px 0;font-size:16px;color:#92400e;">
			⚠️ <?php esc_html_e( 'WhoKnew Signal™ Pro is Not Active', 'whoknew-signal-push-notifications' ); ?>
		</h3>
		<p style="font-size:14px;line-height:1.6;margin:0 0 10px 0;">
			<strong><?php esc_html_e( 'Advanced features have been automatically disabled.', 'whoknew-signal-push-notifications' ); ?></strong>
			<?php esc_html_e( 'Your subscribers and campaign history are safely preserved.', 'whoknew-signal-push-notifications' ); ?>
		</p>
		<p style="margin:0;">
			<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank" class="button button-primary" style="background:#f59e0b;border-color:#d97706;text-shadow:none;margin-right:8px;">
				<?php esc_html_e( '🔄 Get Pro Again', 'whoknew-signal-push-notifications' ); ?>
			</a>
			<a href="mailto:support@whoknew.io" class="button">
				<?php esc_html_e( '✉️ Contact Support', 'whoknew-signal-push-notifications' ); ?>
			</a>
		</p>
	</div>
	<?php
}

add_action( 'wp_ajax_wkspn_dismiss_pro_missing_notice', 'wkspn_dismiss_pro_missing_notice_handler' );
/**
 * AJAX handler -- dismiss the Pro-missing notice permanently.
 */
function wkspn_dismiss_pro_missing_notice_handler() {
	check_ajax_referer( 'wkspn_dismiss_pro_notice', 'nonce' );
	update_option( 'wkspn_pro_missing_notice_dismissed', true );
	wp_send_json_success();
}
