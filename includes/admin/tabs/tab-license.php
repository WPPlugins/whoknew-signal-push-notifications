<?php
/**
 * License tab — hook for Pro plugin to inject license management UI.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the License tab.
 */
function wkspn_render_tab_license() {
	/**
	 * Pro plugin hooks into this action to render the full license management UI
	 * (activation, deactivation, refresh, expiry info).
	 */
	do_action( 'wkspn_license_tab_content' );

	// If the Pro plugin didn't output anything, show the upsell.
	if ( ! did_action( 'wkspn_license_tab_content' ) || ! has_action( 'wkspn_license_tab_content' ) ) {
		?>
		<div style="background:#fff;border-radius:16px;padding:48px 40px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;text-align:center;max-width:640px;margin:0 auto;">

			<div style="font-size:72px;line-height:1;margin-bottom:20px;">🔑</div>

<h2 style="font-size:28px;font-weight:800;color:#1e3a8a;margin:0 0 12px 0;">
			<?php esc_html_e( 'Unlock Pro Features', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:16px;color:#6b7280;line-height:1.6;margin:0 0 28px 0;">
				<?php esc_html_e( 'A license key is required for WhoKnew Signal Pro. Purchase a license to unlock Install on Phones, background sends, rich images, WooCommerce triggers, advanced analytics, segmentation, A/B testing, and priority support.', 'whoknew-signal-push-notifications' ); ?>
			</p>

			<!-- Pricing -->
			<div style="background:linear-gradient(135deg,#1e3a8a 0%,#3b82f6 100%);color:#fff;padding:16px 32px;border-radius:50px;display:inline-flex;align-items:center;gap:12px;margin-bottom:24px;box-shadow:0 8px 24px rgba(30,58,138,.3);">
				<span style="font-size:16px;font-weight:600;"><?php esc_html_e( 'Starting at', 'whoknew-signal-push-notifications' ); ?></span>
				<span style="font-size:36px;font-weight:800;">$8</span>
				<span style="font-size:16px;font-weight:600;"><?php esc_html_e( '/month', 'whoknew-signal-push-notifications' ); ?></span>
				<span style="font-size:14px;opacity:.85;margin-left:4px;"><?php esc_html_e( '($80/yr)', 'whoknew-signal-push-notifications' ); ?></span>
			</div>

			<div style="margin-bottom:28px;">
				<a href="https://whoknew.io/plugin/whoknew-signal/"
					target="_blank"
					class="button button-primary button-hero"
					style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;box-shadow:0 4px 16px rgba(59,130,246,.4);font-size:18px;padding:16px 48px;height:auto;line-height:1.5;font-weight:700;">
					✨ <?php esc_html_e( 'Get Pro Now', 'whoknew-signal-push-notifications' ); ?>
				</a>
			</div>

			<p style="font-size:13px;color:#9ca3af;">
				✅ <?php esc_html_e( '14-day money-back guarantee', 'whoknew-signal-push-notifications' ); ?>
				&nbsp;•&nbsp;
				⚡ <?php esc_html_e( 'Instant activation', 'whoknew-signal-push-notifications' ); ?>
				&nbsp;•&nbsp;
				🔄 <?php esc_html_e( 'Free updates & support', 'whoknew-signal-push-notifications' ); ?>
			</p>

			<hr style="border:0;border-top:1px solid #f1f5f9;margin:24px 0;">

			<p style="font-size:14px;color:#6b7280;margin:0;">
				<?php esc_html_e( 'Already have a license? Install WhoKnew Signal™ Pro and activate your key from this tab.', 'whoknew-signal-push-notifications' ); ?>
				<a href="https://whoknew.io/my-account/" target="_blank" style="color:#3b82f6;font-weight:600;">
					<?php esc_html_e( 'My Account', 'whoknew-signal-push-notifications' ); ?> &rarr;
				</a>
			</p>

		</div>
		<?php
	}
}
