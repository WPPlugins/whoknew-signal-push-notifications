<?php
/**
 * Get Pro tab — upgrade messaging and feature comparison.
 * Hidden when Pro is active; Pro can remove via filter if desired.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Get Pro tab.
 */
function wkspn_render_tab_get_pro() {
	?>
	<div class="wkspn-tab-get-pro" style="background:#f8fafc;padding:40px 20px;margin:-1px;border-radius:0 0 16px 16px;">

		<!-- Hero -->
		<div style="max-width:1200px;margin:0 auto 60px;text-align:center;">
			<div style="font-size:72px;margin-bottom:20px;line-height:1;">🚀</div>
			<p style="font-size:14px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#059669;margin:0 0 12px 0;">
				<?php esc_html_e( 'Unlimited subscribers -- already included free', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<h1 style="font-size:42px;font-weight:800;color:#1e3a8a;margin:0 0 16px 0;letter-spacing:-1px;">
				<?php esc_html_e( 'Add Pro Growth Tools to WhoKnew Signal', 'whoknew-signal-push-notifications' ); ?>
			</h1>
			<p style="font-size:20px;color:#475569;margin:0 0 16px 0;line-height:1.6;max-width:800px;margin-left:auto;margin-right:auto;">
				<?php esc_html_e( 'You do not need Pro for a bigger list. The free plugin has no subscriber cap -- while many push plugins charge when you pass 250, 2,000, or tiered SaaS limits. Pro unlocks Install on Phones, background sends, rich images, WooCommerce automation, segmentation, analytics, and scheduling.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<p style="font-size:15px;color:#64748b;margin:0 0 32px 0;line-height:1.6;max-width:720px;margin-left:auto;margin-right:auto;">
				<?php esc_html_e( 'No Firebase. No SaaS relay. No per-subscriber fees. Pro Licence: one site, $80/year.', 'whoknew-signal-push-notifications' ); ?>
			</p>

			<div style="background:linear-gradient(135deg,#1e3a8a 0%,#3b82f6 100%);color:#fff;padding:12px 32px;border-radius:50px;display:inline-flex;align-items:center;gap:12px;margin-bottom:20px;box-shadow:0 8px 24px rgba(30,58,138,.3);">
				<span style="font-size:16px;font-weight:600;"><?php esc_html_e( 'Just', 'whoknew-signal-push-notifications' ); ?></span>
				<span style="font-size:32px;font-weight:800;">$8</span>
				<span style="font-size:16px;font-weight:600;"><?php esc_html_e( '/month', 'whoknew-signal-push-notifications' ); ?></span>
				<span style="font-size:14px;opacity:.8;"><?php esc_html_e( '($80/yr)', 'whoknew-signal-push-notifications' ); ?></span>
			</div>

			<p style="font-size:13px;color:#64748b;margin:-16px 0 32px 0;line-height:1.5;">
				<?php esc_html_e( 'Growth (3 sites, $16/mo or $160/yr) and Agency (10 sites, $40/mo or $400/yr) also available at whoknew.io.', 'whoknew-signal-push-notifications' ); ?>
			</p>

			<div style="margin-bottom:32px;">
				<a href="https://whoknew.io/plugin/whoknew-signal/"
					target="_blank"
					class="button button-primary button-hero"
					style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;box-shadow:0 4px 16px rgba(59,130,246,.4);font-size:18px;padding:16px 48px;height:auto;line-height:1.5;font-weight:700;">
					⚡ <?php esc_html_e( 'Upgrade to Pro Now', 'whoknew-signal-push-notifications' ); ?>
				</a>
			</div>
			<p style="font-size:14px;color:#64748b;margin:0;">
				✅ <?php esc_html_e( '14-day money-back guarantee', 'whoknew-signal-push-notifications' ); ?> &nbsp;•&nbsp;
				⚡ <?php esc_html_e( 'Instant activation', 'whoknew-signal-push-notifications' ); ?> &nbsp;•&nbsp;
				🔄 <?php esc_html_e( 'Free updates & support', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>

		<!-- Unlimited (free) callout -->
		<div style="max-width:900px;margin:0 auto 48px;background:linear-gradient(135deg,#ecfdf5 0%,#d1fae5 100%);border:2px solid #10b981;border-radius:16px;padding:28px 32px;text-align:center;">
			<div style="font-size:40px;margin-bottom:12px;"><?php echo esc_html( "\u{267E}" ); ?></div>
			<h2 style="font-size:24px;font-weight:800;color:#065f46;margin:0 0 10px 0;">
				<?php esc_html_e( 'Unlimited subscribers are included in Free', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:16px;color:#047857;margin:0;line-height:1.65;max-width:640px;margin-left:auto;margin-right:auto;">
				<?php esc_html_e( 'Grow past 250, 2,000, or paid-tier limits that other push plugins enforce. Your list lives on your server with no artificial subscriber quota in the free plugin.', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>

		<!-- Feature Cards -->
		<div style="max-width:1200px;margin:0 auto 60px;">
			<h2 style="text-align:center;font-size:32px;font-weight:700;color:#1e3a8a;margin:0 0 48px 0;">
				<?php esc_html_e( 'What Pro adds (beyond unlimited subscribers)', 'whoknew-signal-push-notifications' ); ?>
			</h2>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(330px,1fr));gap:28px;">

				<!-- Install on Phones -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #3b82f6;">
					<div style="font-size:48px;margin-bottom:16px;"><?php echo esc_html( "\u{1F4F2}" ); ?></div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Install on Phones', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Turn visitors into iOS and Android subscribers faster. One shortcode adds smart install buttons anywhere -- Android one-tap install and a guided Safari walkthrough for iPhone (critical for iOS push).', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( '[wkspn_install_buttons] shortcode + Web App settings', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Device-aware buttons (Android, iOS, desktop)', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Style presets and live admin preview', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- Background sends -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #6366f1;">
					<div style="font-size:48px;margin-bottom:16px;">⚡</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Background Campaign Sends', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Free sends complete in the admin tab. Pro queues large campaigns in the background so you can close the dashboard while delivery continues -- with live progress in the Send Dock.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Leave the admin while sends finish', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Tuned for shared, VPS, and cloud hosting', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Multiple campaigns can run concurrently', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- WooCommerce Triggers -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #10b981;">
					<div style="font-size:48px;margin-bottom:16px;">🛒</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'WooCommerce Triggers', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Automate notifications for every stage of the customer journey — abandoned carts, order status changes, back-in-stock alerts, and flash sales.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Abandoned cart recovery', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Order shipped / delivered', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Back-in-stock alerts', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Flash sale announcements', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- Advanced Analytics -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #f59e0b;">
					<div style="font-size:48px;margin-bottom:16px;">📊</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Advanced Analytics', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Track every notification\'s performance with click-through rates, open tracking, subscriber growth charts, and per-campaign breakdowns.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Click-through rate tracking', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Subscriber growth over time', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Best time to send insights', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Browser & platform breakdown', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- A/B Testing -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #8b5cf6;">
					<div style="font-size:48px;margin-bottom:16px;">🧪</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'A/B Testing', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Send two variants to a split audience and let the data decide. Automatically promote the winner to your full subscriber list.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Test titles and body copy', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Test send times', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Auto-promote winning variant', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- Rich notifications -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #06b6d4;">
					<div style="font-size:48px;margin-bottom:16px;">🔔</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Rich Notifications & Action Buttons', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Look like a premium push platform. Add large banner images, a clickable action button ("Shop Now", "Read More"), per-post-type default images, and UTM auto-tagging for every campaign.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Banner images on campaigns and welcome pushes', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Custom CTA action button -- label, URL, click tracking', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'UTM auto-tagging for Google Analytics', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- Segmentation -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #14b8a6;">
					<div style="font-size:48px;margin-bottom:16px;">🎯</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Segmentation & Targeting', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Send the right message to the right subscribers. Target by browser, platform, engagement, tenure, or WooCommerce purchase behavior -- then combine segments when you send.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Smart segments built from real click data', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Subscriber import and export for migrations', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'All public post types for auto-send on publish', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- Scheduled Campaigns & Drip -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #ec4899;">
					<div style="font-size:48px;margin-bottom:16px;">📅</div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Scheduled Campaigns & Drip Sequences', 'whoknew-signal-push-notifications' ); ?></h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Schedule notifications for optimal timing or build automated drip sequences that engage new subscribers over days and weeks.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Schedule to specific date/time', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Drip sequences for new subscribers', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Recurring campaigns (weekly digest, etc.)', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

				<!-- SMS Notifications -->
				<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.08);border:2px solid #f97316;">
					<div style="font-size:48px;margin-bottom:16px;"><?php echo esc_html( "\u{1F4AC}" ); ?></div>
					<h3 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
						<?php esc_html_e( 'SMS Notifications', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:700;background:#f97316;color:#fff;padding:2px 8px;border-radius:20px;letter-spacing:.04em;">OPTIONAL</span>
					</h3>
					<p style="font-size:15px;color:#475569;line-height:1.7;margin:0 0 16px 0;">
						<?php esc_html_e( 'Compose once and choose Push, SMS, or both with live reach and cost previews. Connect your own Twilio account -- no SaaS markup, no per-message platform fee.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<ul style="list-style:none;padding:0;margin:0;font-size:14px;color:#64748b;">
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'Unified delivery panel on Dashboard, Schedule, and Campaigns', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'BYO-Twilio -- ~$1/mo for a number, live ~$0.008/SMS estimates', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;border-bottom:1px solid #f1f5f9;">✅ <?php esc_html_e( 'WooCommerce order SMS, abandoned cart, welcome texts', 'whoknew-signal-push-notifications' ); ?></li>
						<li style="padding:6px 0;">✅ <?php esc_html_e( 'Phone numbers stored on your server -- never a third-party SaaS', 'whoknew-signal-push-notifications' ); ?></li>
					</ul>
				</div>

			</div>
		</div>

		<!-- Comparison Table -->
		<div style="max-width:900px;margin:0 auto 60px;background:#fff;border-radius:16px;padding:40px;box-shadow:0 4px 16px rgba(0,0,0,.08);">
			<h2 style="text-align:center;font-size:32px;font-weight:700;color:#1e3a8a;margin:0 0 32px 0;">
				<?php esc_html_e( '📊 Free vs Pro', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<table style="width:100%;border-collapse:collapse;font-size:15px;">
				<thead>
					<tr style="background:#f8fafc;border-bottom:2px solid #e2e8f0;">
						<th style="text-align:left;padding:16px;font-weight:700;color:#475569;"><?php esc_html_e( 'Feature', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="text-align:center;padding:16px;font-weight:700;color:#94a3b8;"><?php esc_html_e( 'Competitors', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="text-align:center;padding:16px;font-weight:700;color:#475569;"><?php esc_html_e( 'Free', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="text-align:center;padding:16px;font-weight:700;color:#3b82f6;"><?php esc_html_e( 'Pro', 'whoknew-signal-push-notifications' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php
					$rows = array(
						// array( feature, competitors, free, pro ).
						array( __( 'Truly Self-Hosted (no SaaS)', 'whoknew-signal-push-notifications' ), '❌', '✅', '✅' ),
						array( __( 'iOS / macOS Safari Support', 'whoknew-signal-push-notifications' ), '❌', '✅', '✅' ),
						array( __( 'Chrome, Firefox, Edge, Android', 'whoknew-signal-push-notifications' ), '✅', '✅', '✅' ),
						array( __( 'Unlimited subscribers', 'whoknew-signal-push-notifications' ), __( 'Often capped', 'whoknew-signal-push-notifications' ), '✅', '✅' ),
						array( __( 'Full PWA manifest (no extra plugin)', 'whoknew-signal-push-notifications' ), '❌', '✅', '✅' ),
						array( __( 'Welcome Notification', 'whoknew-signal-push-notifications' ), '✅', '✅', '✅' ),
						array( __( 'Auto-Send on Publish', 'whoknew-signal-push-notifications' ), '✅', __( 'Posts', 'whoknew-signal-push-notifications' ), '✅' ),
						array( __( 'Manual Campaigns', 'whoknew-signal-push-notifications' ), '✅', '✅', '✅' ),
						array( __( 'Install on Phones shortcode', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Background campaign sends', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Rich notification images', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'No Monthly SaaS Fees', 'whoknew-signal-push-notifications' ), '❌', '✅', '✅' ),
						array( __( 'WooCommerce Triggers', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Action Button', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'A/B Testing', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Segmentation', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Advanced Analytics & CTR', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Scheduled Campaigns', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Drip / Re-engagement Sequences', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'SMS Notifications (BYO-Twilio, optional)', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'GDPR Tools & Data Export', 'whoknew-signal-push-notifications' ), '❌', '❌', '✅' ),
						array( __( 'Support', 'whoknew-signal-push-notifications' ), __( 'None', 'whoknew-signal-push-notifications' ), __( 'Community', 'whoknew-signal-push-notifications' ), __( 'Priority', 'whoknew-signal-push-notifications' ) ),
					);

					$pro_rows = array(
						'Install on Phones shortcode',
						'Background campaign sends',
						'Rich notification images',
						'WooCommerce Triggers',
						'Action Button',
						'A/B Testing',
						'Segmentation',
						'Advanced Analytics & CTR',
						'Scheduled Campaigns',
						'Drip / Re-engagement Sequences',
						'SMS Notifications (BYO-Twilio, optional)',
						'GDPR Tools & Data Export',
					);

					foreach ( $rows as $row ) :
						$is_pro_only = in_array( $row[0], $pro_rows, true );
						?>
					<tr style="border-bottom:1px solid #f1f5f9;<?php echo $is_pro_only ? 'background:#f0f9ff;' : ''; ?>">
						<td style="padding:14px 16px;color:#475569;"><?php echo esc_html( $row[0] ); ?></td>
						<td style="padding:14px 16px;text-align:center;color:#94a3b8;"><?php echo esc_html( $row[1] ); ?></td>
						<td style="padding:14px 16px;text-align:center;font-size:18px;"><?php echo esc_html( $row[2] ); ?></td>
						<td style="padding:14px 16px;text-align:center;font-size:18px;"><?php echo esc_html( $row[3] ); ?></td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<!-- Final CTA -->
		<div style="max-width:800px;margin:0 auto;text-align:center;background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 100%);border-radius:16px;padding:48px;border:3px solid #3b82f6;">
			<h2 style="font-size:32px;font-weight:700;color:#1e3a8a;margin:0 0 16px 0;display:flex;align-items:center;gap:8px;">
				<?php esc_html_e( 'Start for $80/year', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:18px;color:#3b5998;margin:0 0 24px 0;line-height:1.6;">
				<?php esc_html_e( 'Keep unlimited subscribers and self-hosted delivery on Free. Add Pro for Install on Phones, background sends, rich notifications, WooCommerce automation, segmentation, analytics, A/B tests, scheduling, optional SMS via BYO-Twilio, and priority support -- for less than most SaaS tools charge per month.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<div style="margin-bottom:20px;">
				<span style="font-size:48px;font-weight:800;color:#1e3a8a;">$80</span>
				<span style="font-size:20px;color:#3b82f6;font-weight:600;"><?php esc_html_e( '/year', 'whoknew-signal-push-notifications' ); ?></span>
				<span style="font-size:16px;color:#9ca3af;margin-left:8px;"><?php esc_html_e( '($8/mo)', 'whoknew-signal-push-notifications' ); ?></span>
			</div>
			<a href="https://whoknew.io/plugin/whoknew-signal/"
				target="_blank"
				class="button button-primary button-hero"
				style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;box-shadow:0 4px 16px rgba(59,130,246,.4);font-size:18px;padding:16px 48px;height:auto;line-height:1.5;font-weight:700;margin-bottom:16px;">
				<?php echo esc_html( '✨ ' ); ?><?php esc_html_e( 'Get Pro Now', 'whoknew-signal-push-notifications' ); ?>
			</a>
			<p style="font-size:14px;color:#6b7280;margin:0;">
				<?php esc_html_e( '14-day money-back guarantee • Instant activation • Cancel anytime', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>

	</div>
	<?php
}
