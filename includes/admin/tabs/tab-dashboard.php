<?php
/**
 * Dashboard tab — stats overview, setup status, and quick send.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Dashboard tab.
 */
function wkspn_render_tab_dashboard() {
	$settings        = WKSPN_Settings::get();
	$active_subs     = WKSPN_Subscriber::count_active();
	$total_campaigns = WKSPN_Campaign::count_total();
	$public_key      = WKSPN_Vapid::get_public_key();
	$is_pro          = wkspn_is_pro();

	// Setup checklist items.
	$vapid_ok   = ! empty( $public_key );
	$rewrite_ok = ( false !== strpos( home_url( '/?wkspn_sw=1' ), 'wkspn-sw.js' ) );
	$ssl_ok     = is_ssl();
	$setup_done = $vapid_ok && $ssl_ok;
	?>
	<div class="wkspn-tab-dashboard">

		<?php if ( ! $setup_done ) : ?>
		<!-- Setup Required Banner -->
		<div style="background:linear-gradient(135deg,#fef3c7 0%,#fde68a 100%);border:2px solid #f59e0b;border-radius:12px;padding:24px 28px;margin-bottom:32px;">
			<h2 style="font-size:18px;font-weight:700;color:#92400e;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
				⚡ <?php esc_html_e( 'Finish Your Setup', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<ul style="margin:0;padding:0;list-style:none;">
				<li style="padding:6px 0;font-size:14px;color:#78350f;">
					<?php echo $ssl_ok ? "\u{2705}" : "\u{274C}"; ?>
					<?php esc_html_e( 'HTTPS / SSL — Required for push notifications in all browsers.', 'whoknew-signal-push-notifications' ); ?>
					<?php if ( ! $ssl_ok ) : ?>
						<strong><?php esc_html_e( 'Your site must be served over HTTPS.', 'whoknew-signal-push-notifications' ); ?></strong>
					<?php endif; ?>
				</li>
				<li style="padding:6px 0;font-size:14px;color:#78350f;">
					<?php echo $vapid_ok ? "\u{2705}" : "\u{274C}"; ?>
					<?php esc_html_e( 'VAPID keys generated.', 'whoknew-signal-push-notifications' ); ?>
					<?php if ( ! $vapid_ok ) : ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=settings' ) ); ?>"><?php esc_html_e( 'Go to Settings to generate keys.', 'whoknew-signal-push-notifications' ); ?></a>
					<?php endif; ?>
				</li>
			</ul>
		</div>
		<?php endif; ?>

		<!-- Stat Cards Row -->
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin-bottom:32px;">

			<!-- Active Subscribers -->
			<div style="background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;position:relative;overflow:hidden;">
				<div style="font-size:36px;margin-bottom:8px;">👥</div>
				<div style="font-size:42px;font-weight:800;color:#1e3a8a;line-height:1;"><?php echo esc_html( WKSPN_Helpers::format_count( $active_subs ) ); ?></div>
				<div style="font-size:14px;font-weight:600;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Active Subscribers', 'whoknew-signal-push-notifications' ); ?></div>
				<?php if ( ! $is_pro ) : ?>
				<div style="margin-top:12px;">
					<span style="display:inline-block;background:#d1fae5;color:#065f46;font-size:11px;font-weight:700;padding:4px 10px;border-radius:20px;letter-spacing:.03em;">
						<?php esc_html_e( 'Unlimited included in Free', 'whoknew-signal-push-notifications' ); ?>
					</span>
				</div>
				<?php endif; ?>
			</div>

			<!-- Campaigns Sent -->
			<div style="background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;">
				<div style="font-size:36px;margin-bottom:8px;">👥</div>
				<div style="font-size:42px;font-weight:800;color:#1e3a8a;line-height:1;"><?php echo esc_html( WKSPN_Helpers::format_count( $total_campaigns ) ); ?></div>
				<div style="font-size:14px;font-weight:600;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Campaigns Sent', 'whoknew-signal-push-notifications' ); ?></div>
			</div>

			<!-- Plugin Status -->
			<div style="background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;">
				<div style="font-size:36px;margin-bottom:8px;"><?php echo $setup_done ? '✅' : '❌'; ?></div>
				<div style="font-size:20px;font-weight:800;color:<?php echo $setup_done ? '#059669' : '#f59e0b'; ?>;line-height:1.2;">
					<?php echo $setup_done ? esc_html__( 'Ready to Send', 'whoknew-signal-push-notifications' ) : esc_html__( 'Setup Required', 'whoknew-signal-push-notifications' ); ?>
				</div>
				<div style="font-size:14px;font-weight:600;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Plugin Status', 'whoknew-signal-push-notifications' ); ?></div>
			</div>

			<!-- Service Worker -->
			<div style="background:#fff;border-radius:16px;padding:28px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;">
				<div style="font-size:36px;margin-bottom:8px;">🔗</div>
				<div style="font-size:14px;font-weight:700;color:#1e3a8a;word-break:break-all;line-height:1.4;">
					<code style="background:#f8fafc;padding:4px 8px;border-radius:4px;font-size:12px;"><?php echo esc_html( home_url( '/?wkspn_sw=1' ) ); ?></code>
				</div>
				<div style="font-size:14px;font-weight:600;color:#6b7280;margin-top:8px;"><?php esc_html_e( 'Service Worker URL', 'whoknew-signal-push-notifications' ); ?></div>
			</div>

		</div>

		<!-- Quick Test & Send -->
		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(380px,1fr));gap:24px;margin-bottom:32px;">

			<!-- Test Notification -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:2px solid #3b82f6;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
					🧪 <?php esc_html_e( 'Send a Test Notification', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 20px 0;">
					<?php esc_html_e( 'Subscribe this browser first, then click the button to send yourself a test push notification.', 'whoknew-signal-push-notifications' ); ?>
				</p>
				<button id="wkspn-subscribe-test-btn" class="button button-secondary" style="margin-bottom:12px;">
					<?php esc_html_e( '1. Subscribe This Browser', 'whoknew-signal-push-notifications' ); ?>
				</button>
				<br>
				<button id="wkspn-send-test-btn" class="button button-primary" disabled>
					<?php esc_html_e( '2. Send Test Notification', 'whoknew-signal-push-notifications' ); ?>
				</button>
				<span id="wkspn-test-message" style="display:none;margin-left:12px;font-size:14px;font-weight:600;"></span>
			</div>

			<!-- Send Campaign -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:2px solid #10b981;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
					📣 <?php esc_html_e( 'Send a Campaign', 'whoknew-signal-push-notifications' ); ?>
				</h2>
			<p style="font-size:14px;color:#6b7280;margin:0 0 16px 0;">
				<?php esc_html_e( 'Broadcast a notification to your subscribers instantly. Use the audience picker below to target a specific group.', 'whoknew-signal-push-notifications' ); ?>
			</p>
				<input type="text" id="wkspn-campaign-title" placeholder="<?php esc_attr_e( 'Notification title…', 'whoknew-signal-push-notifications' ); ?>"
					style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;margin-bottom:10px;box-sizing:border-box;">
				<textarea id="wkspn-campaign-body" placeholder="<?php esc_attr_e( 'Message body (optional)…', 'whoknew-signal-push-notifications' ); ?>"
					rows="2" style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;resize:vertical;box-sizing:border-box;margin-bottom:10px;"></textarea>
		<input type="url" id="wkspn-campaign-url" value="<?php echo esc_attr( home_url( '/' ) ); ?>"
			placeholder="<?php esc_attr_e( 'Click URL (optional -- defaults to home page)', 'whoknew-signal-push-notifications' ); ?>"
			style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;margin-bottom:12px;">
		<?php
		/**
		 * Fires inside the Send Campaign card below the Click URL.
		 * Pro uses this to inject the notification image field.
		 */
		do_action( 'wkspn_campaign_image_field' );
		?>
		<?php
		/**
		 * Fires inside the Send Campaign card, just above the send button.
		 * Pro uses this to inject an audience/segment picker.
		 */
		do_action( 'wkspn_campaign_audience_fields' );
		?>
		<?php do_action( 'wkspn_campaign_delivery_fields' ); ?>
		<?php do_action( 'wkspn_campaign_send_notice', $active_subs ); ?>
			<button id="wkspn-send-campaign-btn" class="button button-primary">
				<?php esc_html_e( 'Send to All Subscribers', 'whoknew-signal-push-notifications' ); ?>
			</button>
				<div id="wkspn-dashboard-send-progress" style="display:none;margin-top:16px;"></div>
				<span id="wkspn-campaign-message" style="display:none;margin-top:8px;font-size:14px;font-weight:600;display:block;"></span>
			</div>

	</div>

	<?php do_action( 'wkspn_dashboard_after_stats' ); ?>

	<!-- Recent Activity -->
		<?php $recent = WKSPN_Campaign::get_recent( 10 ); ?>
		<?php if ( ! empty( $recent ) ) : ?>
			<?php
			$history_url = $is_pro
			? admin_url( 'admin.php?page=whoknew-signal&tab=analytics' )
			: admin_url( 'admin.php?page=whoknew-signal&tab=campaigns' );
			?>
		<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:32px;">
			<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
				<div>
					<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
						<?php echo "\u{1F4CB}"; ?> <?php esc_html_e( 'Recent Activity', 'whoknew-signal-push-notifications' ); ?>
					</h2>
					<p style="margin:0;font-size:13px;color:#9ca3af;">
						<?php esc_html_e( 'Last 10 push sends -- manual and auto.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
				<a href="<?php echo esc_url( $history_url ); ?>"
					style="font-size:13px;font-weight:700;color:#2563eb;text-decoration:none;white-space:nowrap;padding-top:4px;">
					<?php
					echo $is_pro
						? esc_html__( 'View analytics', 'whoknew-signal-push-notifications' )
						: esc_html__( 'View full history', 'whoknew-signal-push-notifications' );
					?>
					&rarr;
				</a>
			</div>
			<table style="width:100%;border-collapse:collapse;font-size:14px;">
				<thead>
					<tr style="border-bottom:2px solid #e5e7eb;">
					<th style="text-align:left;padding:10px 12px;color:#6b7280;font-weight:600;"><?php esc_html_e( 'Title', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="text-align:left;padding:10px 12px;color:#6b7280;font-weight:600;width:88px;"><?php esc_html_e( 'Type', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="text-align:left;padding:10px 12px;color:#6b7280;font-weight:600;"><?php esc_html_e( 'Audience', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="text-align:center;padding:10px 12px;color:#6b7280;font-weight:600;"><?php esc_html_e( 'Sent', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="text-align:center;padding:10px 12px;color:#6b7280;font-weight:600;"><?php esc_html_e( 'Failed', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="text-align:right;padding:10px 12px;color:#6b7280;font-weight:600;"><?php esc_html_e( 'Date', 'whoknew-signal-push-notifications' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $recent as $campaign ) :
					$seg_keys = ! empty( $campaign->segment_keys ) ? json_decode( $campaign->segment_keys, true ) : array();
					?>
				<tr style="border-bottom:1px solid #f1f5f9;">
					<td style="padding:12px;color:#1f2937;">
						<?php echo esc_html( wp_trim_words( $campaign->title, 8 ) ); ?>
						<?php
						if ( ! empty( $campaign->post_id ) ) :
							$post_link = get_permalink( (int) $campaign->post_id );
							if ( $post_link ) :
								?>
							<a href="<?php echo esc_url( $post_link ); ?>" target="_blank" rel="noopener noreferrer" style="font-size:11px;color:#9ca3af;margin-left:4px;text-decoration:none;">&#8599;</a>
								<?php
							endif;
						endif;
						?>
					</td>
					<td style="padding:12px;"><?php echo wp_kses_post( WKSPN_Campaign::render_source_badge( $campaign->source ?? '' ) ); ?></td>
					<td style="padding:12px;">
						<?php if ( ! empty( $seg_keys ) ) : ?>
							<?php foreach ( $seg_keys as $sk ) : ?>
							<span style="display:inline-block;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;margin:1px 2px;"><?php echo esc_html( $sk ); ?></span>
							<?php endforeach; ?>
						<?php else : ?>
							<span style="color:#9ca3af;font-size:12px;"><?php esc_html_e( 'All subscribers', 'whoknew-signal-push-notifications' ); ?></span>
						<?php endif; ?>
					</td>
					<td style="padding:12px;text-align:center;color:#059669;font-weight:600;"><?php echo esc_html( $campaign->sent_count ); ?></td>
					<td style="padding:12px;text-align:center;color:<?php echo intval( $campaign->failed_count ) > 0 ? '#dc2626' : '#9ca3af'; ?>;font-weight:600;"><?php echo esc_html( $campaign->failed_count ); ?></td>
					<td style="padding:12px;text-align:right;color:#9ca3af;font-size:12px;"><?php echo esc_html( WKSPN_Helpers::time_ago( $campaign->created_at ) ); ?></td>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php endif; ?>

			<!-- Pro Upsell (free only) -->
		<?php if ( ! $is_pro ) : ?>
		<div style="background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 100%);border-radius:16px;padding:32px;border:2px solid #3b82f6;text-align:center;margin-bottom:24px;">
			<div style="font-size:48px;margin-bottom:12px;">📭</div>
			<h2 style="font-size:24px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
				<?php esc_html_e( 'Unlock WhoKnew Signal™ Pro', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:16px;color:#3b5998;margin:0 0 8px 0;line-height:1.6;">
				<?php esc_html_e( 'Your subscriber count is already unlimited on Free -- no upgrade required for list size.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<p style="font-size:15px;color:#3b5998;margin:0 0 24px 0;line-height:1.6;">
				<?php esc_html_e( 'Pro adds: Install on Phones, background sends, rich images, WooCommerce, analytics, segmentation, scheduling.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank"
				class="button button-primary button-hero"
				style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;box-shadow:0 4px 16px rgba(59,130,246,.4);font-size:18px;padding:16px 48px;height:auto;line-height:1.5;font-weight:700;">
				<?php esc_html_e( 'Upgrade to Pro', 'whoknew-signal-push-notifications' ); ?>
			</a>
			<p style="font-size:13px;color:#6b7280;margin-top:12px;">
				✅ <?php esc_html_e( '14-day money-back guarantee', 'whoknew-signal-push-notifications' ); ?> &nbsp;•&nbsp;
				⚡ <?php esc_html_e( 'Instant activation', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>
		<?php endif; ?>

		<!-- iOS Platform Note (dismissible per-user, forever) -->
		<?php if ( ! get_user_meta( get_current_user_id(), 'wkspn_ios_note_dismissed', true ) ) : ?>
		<div id="wkspn-ios-note" style="background:linear-gradient(135deg,#f0f9ff 0%,#e0f2fe 100%);border:1px solid #bae6fd;border-radius:16px;padding:24px 28px;margin-bottom:24px;position:relative;">
			<button type="button" id="wkspn-ios-note-dismiss"
				aria-label="<?php esc_attr_e( 'Dismiss', 'whoknew-signal-push-notifications' ); ?>"
				style="position:absolute;top:14px;right:16px;background:none;border:none;cursor:pointer;font-size:18px;color:#94a3b8;line-height:1;padding:4px 6px;border-radius:6px;"
				title="<?php esc_attr_e( 'Dismiss forever', 'whoknew-signal-push-notifications' ); ?>">&#x2715;</button>

			<div style="display:flex;align-items:flex-start;gap:16px;">
				<div style="font-size:28px;flex-shrink:0;margin-top:2px;">📱</div>
				<div>
					<h3 style="font-size:15px;font-weight:700;color:#0369a1;margin:0 0 6px;">
						<?php esc_html_e( 'A note about iOS support', 'whoknew-signal-push-notifications' ); ?>
					</h3>
					<p style="font-size:13px;color:#0c4a6e;margin:0 0 10px;line-height:1.65;">
						<?php esc_html_e( 'Apple requires iOS users to add your site to their Home Screen as a PWA before they can receive push notifications. This applies to every browser on iOS — Safari, Chrome, Firefox, and Edge all use Apple\'s WebKit engine under the hood, so none of them expose push notification APIs in regular browsing mode.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<p style="font-size:13px;color:#0c4a6e;margin:0;line-height:1.65;">
						<?php esc_html_e( 'Once a visitor taps Share → Add to Home Screen and opens your site from the home screen icon, push notifications work exactly as they do on desktop. iOS 16.4 or later is required.', 'whoknew-signal-push-notifications' ); ?>
						<strong><?php esc_html_e( ' No plugin configuration is needed — this is an Apple platform requirement.', 'whoknew-signal-push-notifications' ); ?></strong>
					</p>
				</div>
			</div>
		</div>
		<?php endif; ?>

	</div>
	<?php
}
