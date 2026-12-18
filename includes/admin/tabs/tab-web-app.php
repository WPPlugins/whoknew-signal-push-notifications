<?php
/**
 * Web App tab -- PWA manifest settings.
 * Lets site owners configure Add to Home Screen / iOS PWA behavior
 * without needing a separate plugin.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Web App (PWA) tab.
 */
function wkspn_render_tab_web_app() {
	$s            = WKSPN_PWA::get();
	$manifest_url = WKSPN_PWA::manifest_url();
	$is_enabled   = ! empty( $s['pwa_enabled'] );
	$is_pro       = wkspn_is_pro();
	?>
	<div class="wkspn-tab-web-app">
		<form id="wkspn-pwa-form" method="post" action="">
			<?php wp_nonce_field( 'wkspn_save_settings', 'nonce' ); ?>

			<!-- ============================================================
				Status Bar
				============================================================ -->
			<?php
			$sw_url       = home_url( '/?wkspn_sw=1' );
			$main_enabled = class_exists( 'WKSPN_Settings' ) && ! empty( WKSPN_Settings::get()['enabled'] );
			$has_ssl      = is_ssl();

			$manifest_ok = false;
			$sw_ok       = false;

			if ( $is_enabled ) {
				$m_check     = wp_remote_get(
					$manifest_url,
					array(
						'timeout'   => 3,
						'sslverify' => false,
					)
				);
				$manifest_ok = ( ! is_wp_error( $m_check ) && 200 === wp_remote_retrieve_response_code( $m_check ) );
			}
			if ( $main_enabled ) {
				$s_check = wp_remote_get(
					$sw_url,
					array(
						'timeout'   => 3,
						'sslverify' => false,
					)
				);
				$sw_ok   = ( ! is_wp_error( $s_check ) && 200 === wp_remote_retrieve_response_code( $s_check ) );
			}
			?>
			<div style="background:#fff;border-radius:12px;padding:16px 24px;box-shadow:0 2px 8px rgba(0,0,0,.05);border:1px solid #e5e7eb;margin-bottom:24px;">
				<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">

					<!-- Manifest -->
					<div style="display:flex;align-items:center;gap:8px;">
						<?php if ( $is_enabled && $manifest_ok ) : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:13px;font-weight:700;">&#10003;</span>
							<span style="font-size:13px;font-weight:600;color:#065f46;"><?php esc_html_e( 'Manifest', 'whoknew-signal-push-notifications' ); ?></span>
							<a href="<?php echo esc_url( $manifest_url ); ?>" target="_blank" style="font-size:11px;color:#047857;text-decoration:none;"><?php esc_html_e( 'See it here', 'whoknew-signal-push-notifications' ); ?> &#8599;</a>
						<?php elseif ( $is_enabled ) : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#fef3c7;color:#d97706;font-size:13px;font-weight:700;">!</span>
							<span style="font-size:13px;font-weight:600;color:#92400e;"><?php esc_html_e( 'Manifest', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#b45309;"><?php esc_html_e( 'Could not verify', 'whoknew-signal-push-notifications' ); ?></span>
						<?php else : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#f3f4f6;color:#9ca3af;font-size:13px;font-weight:700;">&ndash;</span>
							<span style="font-size:13px;font-weight:600;color:#9ca3af;"><?php esc_html_e( 'Manifest', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#9ca3af;"><?php esc_html_e( 'Not active', 'whoknew-signal-push-notifications' ); ?></span>
						<?php endif; ?>
					</div>

					<!-- Service Worker -->
					<div style="display:flex;align-items:center;gap:8px;">
						<?php if ( $main_enabled && $sw_ok ) : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:13px;font-weight:700;">&#10003;</span>
							<span style="font-size:13px;font-weight:600;color:#065f46;"><?php esc_html_e( 'Service Worker', 'whoknew-signal-push-notifications' ); ?></span>
							<a href="<?php echo esc_url( $sw_url ); ?>" target="_blank" style="font-size:11px;color:#047857;text-decoration:none;"><?php esc_html_e( 'See it here', 'whoknew-signal-push-notifications' ); ?> &#8599;</a>
						<?php elseif ( $main_enabled ) : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#fef3c7;color:#d97706;font-size:13px;font-weight:700;">!</span>
							<span style="font-size:13px;font-weight:600;color:#92400e;"><?php esc_html_e( 'Service Worker', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#b45309;"><?php esc_html_e( 'Could not verify', 'whoknew-signal-push-notifications' ); ?></span>
						<?php else : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#f3f4f6;color:#9ca3af;font-size:13px;font-weight:700;">&ndash;</span>
							<span style="font-size:13px;font-weight:600;color:#9ca3af;"><?php esc_html_e( 'Service Worker', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#9ca3af;"><?php esc_html_e( 'Not active', 'whoknew-signal-push-notifications' ); ?></span>
						<?php endif; ?>
					</div>

					<!-- HTTPS -->
					<div style="display:flex;align-items:center;gap:8px;">
						<?php if ( $has_ssl ) : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#dcfce7;color:#16a34a;font-size:13px;font-weight:700;">&#10003;</span>
							<span style="font-size:13px;font-weight:600;color:#065f46;"><?php esc_html_e( 'HTTPS', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#047857;"><?php esc_html_e( 'Secure', 'whoknew-signal-push-notifications' ); ?></span>
						<?php else : ?>
							<span style="display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;border-radius:50%;background:#fee2e2;color:#dc2626;font-size:13px;font-weight:700;">&times;</span>
							<span style="font-size:13px;font-weight:600;color:#991b1b;"><?php esc_html_e( 'HTTPS', 'whoknew-signal-push-notifications' ); ?></span>
							<span style="font-size:11px;color:#dc2626;"><?php esc_html_e( 'Required for push notifications', 'whoknew-signal-push-notifications' ); ?></span>
						<?php endif; ?>
					</div>

				</div>
			</div>

			<!-- ============================================================
				Section: Enable / Status
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
					<div>
						<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
							<?php echo "\u{1F4F1}"; ?> <?php esc_html_e( 'Web App', 'whoknew-signal-push-notifications' ); ?>
						</h2>
						<p style="font-size:14px;color:#6b7280;margin:0;">
							<?php esc_html_e( 'Generate a web app manifest so visitors can add your site to their home screen  -- enabling push notifications on iOS and a native app feel on all platforms.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_pwa[pwa_enabled]" id="wkspn_pwa_enabled" value="1" <?php checked( 1, $s['pwa_enabled'] ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
				</div>

				<?php if ( $is_enabled ) : ?>
				<div style="display:flex;align-items:center;gap:12px;margin-top:20px;padding:14px 18px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;flex-wrap:wrap;">
					<span style="font-size:13px;color:#065f46;font-weight:600;">
						<?php echo "\u{2705}"; ?> <?php esc_html_e( 'Manifest active', 'whoknew-signal-push-notifications' ); ?>
					</span>
					<a href="<?php echo esc_url( $manifest_url ); ?>" target="_blank"
						style="font-size:12px;color:#047857;font-family:monospace;word-break:break-all;background:#dcfce7;padding:3px 10px;border-radius:6px;text-decoration:none;">
						<?php echo esc_html( $manifest_url ); ?> &nearr;
					</a>
				</div>
				<?php else : ?>
				<div style="margin-top:20px;padding:14px 18px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
					<p style="font-size:13px;color:#94a3b8;margin:0;">
						<?php esc_html_e( 'Enable the toggle above to activate your Web App manifest.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
				<?php endif; ?>
			</div>

			<!-- ============================================================
				Section: App Identity
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					<?php echo "\u{1F3F7}"; ?> <?php esc_html_e( 'App Identity', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 24px 0;">
					<?php esc_html_e( 'Shown when the site is installed on a home screen or in the browser\'s install prompt.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<!-- App Name -->
				<div style="margin-bottom:20px;">
					<label for="wkspn_app_name" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'App Name', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<input type="text" id="wkspn_app_name" name="wkspn_pwa[app_name]"
						value="<?php echo esc_attr( $s['app_name'] ); ?>"
						style="width:100%;max-width:480px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Full name shown in the install prompt and app switcher.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>

				<!-- Short Name -->
				<div style="margin-bottom:20px;">
					<label for="wkspn_app_short_name" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Short Name', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( '(max 12 characters)', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;align-items:center;gap:12px;">
						<input type="text" id="wkspn_app_short_name" name="wkspn_pwa[app_short_name]"
							value="<?php echo esc_attr( $s['app_short_name'] ); ?>"
							maxlength="12"
							style="width:200px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
						<span id="wkspn-short-name-counter" style="font-size:12px;color:#9ca3af;">
							<span id="wkspn-short-name-count"><?php echo esc_html( mb_strlen( $s['app_short_name'] ) ); ?></span>/12
						</span>
					</div>
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Displayed under the icon on the home screen when space is limited.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>

				<!-- Description -->
				<div style="margin-bottom:20px;">
					<label for="wkspn_app_description" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Description', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( '(optional)', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<input type="text" id="wkspn_app_description" name="wkspn_pwa[app_description]"
						value="<?php echo esc_attr( $s['app_description'] ); ?>"
						style="width:100%;max-width:540px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Brief description included in the manifest. Shown in some browser install UIs.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>

				<!-- Start Page -->
				<div>
					<label for="wkspn_start_page_id" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Start Page', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<?php
					wp_dropdown_pages(
						array(
							'id'                => 'wkspn_start_page_id',
							'name'              => 'wkspn_pwa[start_page_id]',
							'selected'          => absint( $s['start_page_id'] ?? 0 ),
							'show_option_none'  => esc_html__( 'Homepage (default)', 'whoknew-signal-push-notifications' ),
							'option_none_value' => '0',
							'class'             => 'wkspn-select',
						)
					);
					?>
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'The page that opens when a visitor launches your app from their home screen. Leave as Homepage for most sites.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
			</div>

			<!-- ============================================================
				Section: Icons
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					<?php echo "\u{1F5BC}"; ?> <?php esc_html_e( 'Icons', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 16px 0;">
					<?php esc_html_e( 'Used for the home screen icon, splash screen, and browser install prompt. Square PNG files work best.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<!-- Helpful tool tip -->
				<div style="display:flex;align-items:center;gap:10px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:10px;padding:10px 14px;margin-bottom:24px;">
					<span style="font-size:18px;line-height:1;flex-shrink:0;">&#128736;</span>
					<span style="font-size:13px;color:#0369a1;">
						<?php esc_html_e( 'Need to generate your icons? RealFaviconGenerator creates every size from one image -- free.', 'whoknew-signal-push-notifications' ); ?>
						<a href="https://realfavicongenerator.net" target="_blank" rel="noopener noreferrer"
							style="color:#0284c7;font-weight:600;margin-left:4px;white-space:nowrap;">
							<?php esc_html_e( 'Open tool', 'whoknew-signal-push-notifications' ); ?> &#8599;
						</a>
					</span>
				</div>

				<!-- ==================== 1. App Icon (192px) ==================== -->
				<div style="margin-bottom:32px;">
					<label for="wkspn_pwa_app_icon_url" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:4px;">
						<?php esc_html_e( 'App Icon', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( 'Recommended: 192x192 px PNG', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
						<!-- Android home screen -->
						<div style="text-align:center;">
							<div style="width:72px;height:96px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#e8eaf6;position:relative;box-sizing:border-box;">
								<div style="height:4px;background:#374151;"></div>
								<div style="padding:5px 3px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:3px;">
									<div style="height:16px;border-radius:4px;background:linear-gradient(135deg,#3b82f6,#2563eb);outline:2px solid #f59e0b;outline-offset:1px;"></div>
									<div style="height:16px;border-radius:4px;background:#d1d5db;"></div>
									<div style="height:16px;border-radius:4px;background:#d1d5db;"></div>
									<div style="height:16px;border-radius:4px;background:#d1d5db;"></div>
									<div style="height:16px;border-radius:4px;background:#d1d5db;"></div>
									<div style="height:16px;border-radius:4px;background:#d1d5db;"></div>
								</div>
								<div style="position:absolute;bottom:3px;left:50%;transform:translateX(-50%);width:16px;height:3px;border-radius:2px;background:#6b7280;"></div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Android', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- iOS home screen -->
						<div style="text-align:center;">
							<div style="width:72px;height:96px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:linear-gradient(160deg,#a5b4fc,#818cf8);position:relative;box-sizing:border-box;">
								<div style="height:5px;background:rgba(0,0,0,0.2);"></div>
								<div style="padding:5px 3px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:3px;">
									<div style="height:16px;border-radius:5px;background:linear-gradient(135deg,#3b82f6,#2563eb);outline:2px solid #f59e0b;outline-offset:1px;"></div>
									<div style="height:16px;border-radius:5px;background:rgba(255,255,255,0.3);"></div>
									<div style="height:16px;border-radius:5px;background:rgba(255,255,255,0.3);"></div>
									<div style="height:16px;border-radius:5px;background:rgba(255,255,255,0.3);"></div>
									<div style="height:16px;border-radius:5px;background:rgba(255,255,255,0.3);"></div>
									<div style="height:16px;border-radius:5px;background:rgba(255,255,255,0.3);"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'iOS', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- Browser install prompt -->
						<div style="text-align:center;">
							<div style="width:72px;height:96px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#fff;box-sizing:border-box;">
								<div style="height:4px;background:#6b7280;"></div>
								<div style="height:11px;background:#f3f4f6;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;padding:0 3px;gap:2px;">
									<div style="flex:1;height:5px;border-radius:2px;background:#e5e7eb;"></div>
								</div>
								<div style="padding:6px 4px;display:flex;flex-direction:column;align-items:center;gap:3px;">
									<div style="width:22px;height:22px;border-radius:6px;background:linear-gradient(135deg,#3b82f6,#2563eb);border:1px solid #e5e7eb;"></div>
									<div style="width:36px;height:3px;border-radius:2px;background:#374151;"></div>
									<div style="width:28px;height:2px;border-radius:2px;background:#d1d5db;"></div>
									<div style="width:42px;height:8px;border-radius:4px;background:linear-gradient(135deg,#3b82f6,#2563eb);margin-top:2px;"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Install Prompt', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<div style="display:flex;align-items:center;padding-bottom:20px;">
							<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
								&#11014; <?php esc_html_e( 'Your icon goes here', 'whoknew-signal-push-notifications' ); ?>
							</div>
						</div>
					</div>
					<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div style="flex:1;min-width:200px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<input type="url" id="wkspn_pwa_app_icon_url" name="wkspn_pwa[app_icon_url]"
									value="<?php echo esc_url( $s['app_icon_url'] ); ?>"
									placeholder="https://"
									style="flex:1;min-width:200px;max-width:420px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
								<button type="button" class="button wkspn-media-select" data-target="wkspn_pwa_app_icon_url" style="white-space:nowrap;flex-shrink:0;">
									&#128247; <?php esc_html_e( 'Media Library', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">
								<?php esc_html_e( 'Square PNG, at least 192x192 px. Transparent background recommended.', 'whoknew-signal-push-notifications' ); ?>
							</p>
						</div>
						<?php if ( ! empty( $s['app_icon_url'] ) ) : ?>
						<div style="flex-shrink:0;text-align:center;">
							<img id="wkspn-app-icon-preview" src="<?php echo esc_url( $s['app_icon_url'] ); ?>" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php else : ?>
						<div id="wkspn-app-icon-preview-wrap" style="display:none;flex-shrink:0;text-align:center;">
							<img id="wkspn-app-icon-preview" src="" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- ==================== 2. Maskable Icon (192px) ==================== -->
				<div style="margin-bottom:32px;">
					<label for="wkspn_pwa_maskable_icon_url" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:4px;">
						<?php esc_html_e( 'Maskable Icon', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( 'Recommended: 192x192 px PNG', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
						<!-- Circle crop -->
						<div style="text-align:center;">
							<div style="width:72px;height:72px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#e8eaf6;box-sizing:border-box;display:flex;align-items:center;justify-content:center;">
								<div style="width:48px;height:48px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;outline:2px solid #f59e0b;outline-offset:1px;">
									<div style="width:24px;height:24px;border-radius:4px;background:rgba(255,255,255,0.9);"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Circle', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- Squircle crop -->
						<div style="text-align:center;">
							<div style="width:72px;height:72px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#e8eaf6;box-sizing:border-box;display:flex;align-items:center;justify-content:center;">
								<div style="width:48px;height:48px;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;outline:2px solid #f59e0b;outline-offset:1px;">
									<div style="width:24px;height:24px;border-radius:4px;background:rgba(255,255,255,0.9);"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Squircle', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- Safe zone diagram -->
						<div style="text-align:center;">
							<div style="width:72px;height:72px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:linear-gradient(135deg,#3b82f6,#2563eb);box-sizing:border-box;position:relative;display:flex;align-items:center;justify-content:center;">
								<div style="position:absolute;inset:0;background:rgba(0,0,0,0.25);"></div>
								<div style="width:54px;height:54px;border-radius:50%;border:2px dashed rgba(255,255,255,0.8);position:absolute;display:flex;align-items:center;justify-content:center;">
									<div style="width:24px;height:24px;border-radius:4px;background:rgba(255,255,255,0.9);position:relative;z-index:1;"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Safe Zone', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<div style="display:flex;align-items:center;">
							<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
								&#11014; <?php esc_html_e( 'Upload a padded version', 'whoknew-signal-push-notifications' ); ?>
							</div>
						</div>
					</div>
					<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div style="flex:1;min-width:200px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<input type="url" id="wkspn_pwa_maskable_icon_url" name="wkspn_pwa[maskable_icon_url]"
									value="<?php echo esc_url( $s['maskable_icon_url'] ?? '' ); ?>"
									placeholder="https://"
									style="flex:1;min-width:200px;max-width:420px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
								<button type="button" class="button wkspn-media-select" data-target="wkspn_pwa_maskable_icon_url" style="white-space:nowrap;flex-shrink:0;">
									&#128247; <?php esc_html_e( 'Media Library', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">
								<?php esc_html_e( 'Different devices crop your icon into circles, squircles, or rounded shapes. A maskable icon should have a solid colored background (no transparency) with your logo centered in the middle 80%. The outer edges will be trimmed, so the background color fills the cropped shape cleanly. If you skip this, the device uses your App Icon and the edges may be clipped.', 'whoknew-signal-push-notifications' ); ?>
							</p>
						</div>
						<?php if ( ! empty( $s['maskable_icon_url'] ) ) : ?>
						<div style="flex-shrink:0;text-align:center;">
							<img id="wkspn-maskable-icon-preview" src="<?php echo esc_url( $s['maskable_icon_url'] ); ?>" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:50%;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php else : ?>
						<div id="wkspn-maskable-icon-preview-wrap" style="display:none;flex-shrink:0;text-align:center;">
							<img id="wkspn-maskable-icon-preview" src="" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:50%;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- ==================== 3. Splash Icon (512px) ==================== -->
				<div style="margin-bottom:32px;">
					<label for="wkspn_pwa_splash_icon_url" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:4px;">
						<?php esc_html_e( 'Splash Icon', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( 'Recommended: 512x512 px PNG', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
						<!-- Launch / splash screen -->
						<div style="text-align:center;">
							<div style="width:72px;height:96px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#fff;position:relative;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:5px;">
								<div style="width:28px;height:28px;border-radius:8px;background:linear-gradient(135deg,#3b82f6,#2563eb);box-shadow:0 2px 6px rgba(59,130,246,0.5);"></div>
								<div style="width:32px;height:3px;border-radius:2px;background:#374151;"></div>
								<div style="width:22px;height:2px;border-radius:2px;background:#d1d5db;"></div>
								<div style="position:absolute;bottom:7px;left:50%;transform:translateX(-50%);display:flex;gap:3px;">
									<div style="width:5px;height:5px;border-radius:50%;background:#3b82f6;"></div>
									<div style="width:5px;height:5px;border-radius:50%;background:#d1d5db;"></div>
									<div style="width:5px;height:5px;border-radius:50%;background:#d1d5db;"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Launch Screen', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<div style="display:flex;align-items:center;padding-bottom:20px;">
							<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
								&#11014; <?php esc_html_e( 'Your icon goes here', 'whoknew-signal-push-notifications' ); ?>
							</div>
						</div>
					</div>
					<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div style="flex:1;min-width:200px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<input type="url" id="wkspn_pwa_splash_icon_url" name="wkspn_pwa[splash_icon_url]"
									value="<?php echo esc_url( $s['splash_icon_url'] ); ?>"
									placeholder="https://"
									style="flex:1;min-width:200px;max-width:420px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
								<button type="button" class="button wkspn-media-select" data-target="wkspn_pwa_splash_icon_url" style="white-space:nowrap;flex-shrink:0;">
									&#128247; <?php esc_html_e( 'Media Library', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">
								<?php esc_html_e( 'Square PNG, at least 512x512 px. Shown on the loading screen when your app launches from the home screen.', 'whoknew-signal-push-notifications' ); ?>
							</p>
						</div>
						<?php if ( ! empty( $s['splash_icon_url'] ) ) : ?>
						<div style="flex-shrink:0;text-align:center;">
							<img id="wkspn-splash-icon-preview" src="<?php echo esc_url( $s['splash_icon_url'] ); ?>" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php else : ?>
						<div id="wkspn-splash-icon-preview-wrap" style="display:none;flex-shrink:0;text-align:center;">
							<img id="wkspn-splash-icon-preview" src="" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- ==================== 4. Splash Maskable Icon (512px) ==================== -->
				<div style="margin-bottom:32px;">
					<label for="wkspn_pwa_splash_maskable_icon_url" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:4px;">
						<?php esc_html_e( 'Splash Maskable Icon', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( 'Recommended: 512x512 px PNG', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
						<!-- Large circle crop for splash -->
						<div style="text-align:center;">
							<div style="width:72px;height:72px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#e8eaf6;box-sizing:border-box;display:flex;align-items:center;justify-content:center;">
								<div style="width:48px;height:48px;border-radius:50%;overflow:hidden;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;outline:2px solid #f59e0b;outline-offset:1px;">
									<div style="width:22px;height:22px;border-radius:4px;background:rgba(255,255,255,0.9);"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Circle', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- Large squircle crop for splash -->
						<div style="text-align:center;">
							<div style="width:72px;height:72px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#e8eaf6;box-sizing:border-box;display:flex;align-items:center;justify-content:center;">
								<div style="width:48px;height:48px;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#3b82f6,#2563eb);display:flex;align-items:center;justify-content:center;outline:2px solid #f59e0b;outline-offset:1px;">
									<div style="width:22px;height:22px;border-radius:4px;background:rgba(255,255,255,0.9);"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Squircle', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<div style="display:flex;align-items:center;">
							<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
								&#11014; <?php esc_html_e( 'Same idea as above, but 512px', 'whoknew-signal-push-notifications' ); ?>
							</div>
						</div>
					</div>
					<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div style="flex:1;min-width:200px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<input type="url" id="wkspn_pwa_splash_maskable_icon_url" name="wkspn_pwa[splash_maskable_icon_url]"
									value="<?php echo esc_url( $s['splash_maskable_icon_url'] ?? '' ); ?>"
									placeholder="https://"
									style="flex:1;min-width:200px;max-width:420px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
								<button type="button" class="button wkspn-media-select" data-target="wkspn_pwa_splash_maskable_icon_url" style="white-space:nowrap;flex-shrink:0;">
									&#128247; <?php esc_html_e( 'Media Library', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">
								<?php esc_html_e( 'The large maskable version (512x512 px) of your splash icon. Same rules: solid colored background, logo centered in the middle 80%. Some devices use this when displaying your app during loading.', 'whoknew-signal-push-notifications' ); ?>
							</p>
						</div>
						<?php if ( ! empty( $s['splash_maskable_icon_url'] ) ) : ?>
						<div style="flex-shrink:0;text-align:center;">
							<img id="wkspn-splash-maskable-icon-preview" src="<?php echo esc_url( $s['splash_maskable_icon_url'] ); ?>" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:50%;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php else : ?>
						<div id="wkspn-splash-maskable-icon-preview-wrap" style="display:none;flex-shrink:0;text-align:center;">
							<img id="wkspn-splash-maskable-icon-preview" src="" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:50%;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php endif; ?>
					</div>
				</div>

				<!-- ==================== 5. Monochrome Icon (512px) ==================== -->
				<div>
					<label for="wkspn_pwa_monochrome_icon_url" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:4px;">
						<?php esc_html_e( 'Monochrome Icon', 'whoknew-signal-push-notifications' ); ?>
						<span style="font-size:11px;font-weight:500;color:#9ca3af;margin-left:6px;"><?php esc_html_e( 'Optional -- 512x512 px PNG', 'whoknew-signal-push-notifications' ); ?></span>
					</label>
					<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap;">
						<!-- Status bar mockup -->
						<div style="text-align:center;">
							<div style="width:140px;height:24px;border-radius:4px;background:#1e293b;display:flex;align-items:center;padding:0 8px;gap:6px;box-sizing:border-box;">
								<div style="width:10px;height:10px;border-radius:2px;border:1.5px solid rgba(255,255,255,0.9);box-sizing:border-box;outline:1px solid #f59e0b;outline-offset:1px;"></div>
								<div style="flex:1;"></div>
								<div style="font-size:7px;color:rgba(255,255,255,0.6);font-family:monospace;">9:41</div>
								<div style="display:flex;gap:3px;align-items:center;">
									<div style="width:8px;height:6px;border-radius:1px;border:1px solid rgba(255,255,255,0.5);box-sizing:border-box;"></div>
									<div style="width:6px;height:8px;border-radius:1px;border:1px solid rgba(255,255,255,0.5);box-sizing:border-box;position:relative;">
										<div style="position:absolute;bottom:1px;left:1px;right:1px;height:4px;background:rgba(255,255,255,0.5);border-radius:0.5px;"></div>
									</div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Status Bar', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<!-- Badge overlay mockup -->
						<div style="text-align:center;">
							<div style="width:48px;height:48px;border-radius:12px;background:linear-gradient(135deg,#3b82f6,#2563eb);position:relative;display:flex;align-items:center;justify-content:center;">
								<div style="width:24px;height:24px;border-radius:4px;background:rgba(255,255,255,0.9);"></div>
								<div style="position:absolute;top:-4px;right:-4px;width:18px;height:18px;border-radius:50%;background:#1e293b;display:flex;align-items:center;justify-content:center;border:2px solid #fff;box-sizing:border-box;">
									<div style="width:8px;height:8px;border-radius:1px;border:1.5px solid #fff;box-sizing:border-box;outline:1px solid #f59e0b;outline-offset:0px;"></div>
								</div>
							</div>
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Badge', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<div style="display:flex;align-items:center;">
							<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
								&#11014; <?php esc_html_e( 'Single-color version of your icon', 'whoknew-signal-push-notifications' ); ?>
							</div>
						</div>
					</div>
					<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;">
						<div style="flex:1;min-width:200px;">
							<div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
								<input type="url" id="wkspn_pwa_monochrome_icon_url" name="wkspn_pwa[monochrome_icon_url]"
									value="<?php echo esc_url( $s['monochrome_icon_url'] ?? '' ); ?>"
									placeholder="https://"
									style="flex:1;min-width:200px;max-width:420px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
								<button type="button" class="button wkspn-media-select" data-target="wkspn_pwa_monochrome_icon_url" style="white-space:nowrap;flex-shrink:0;">
									&#128247; <?php esc_html_e( 'Media Library', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p style="font-size:12px;color:#6b7280;margin:6px 0 0;">
								<?php esc_html_e( 'A single-color outline of your icon on a transparent background. Used by some devices in notification trays, status bars, and badges where full-color icons would be distracting. Most sites skip this.', 'whoknew-signal-push-notifications' ); ?>
							</p>
						</div>
						<?php if ( ! empty( $s['monochrome_icon_url'] ) ) : ?>
						<div style="flex-shrink:0;text-align:center;">
							<img id="wkspn-monochrome-icon-preview" src="<?php echo esc_url( $s['monochrome_icon_url'] ); ?>" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);background:#1e293b;">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php else : ?>
						<div id="wkspn-monochrome-icon-preview-wrap" style="display:none;flex-shrink:0;text-align:center;">
							<img id="wkspn-monochrome-icon-preview" src="" alt=""
								style="width:64px;height:64px;object-fit:cover;border-radius:14px;border:1px solid #e5e7eb;box-shadow:0 2px 8px rgba(0,0,0,.1);background:#1e293b;">
							<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Preview', 'whoknew-signal-push-notifications' ); ?></div>
						</div>
						<?php endif; ?>
					</div>
				</div>
			</div>

			<!-- ============================================================
				Section: Appearance
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					<?php echo "\u{1F3A8}"; ?> <?php esc_html_e( 'Appearance', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 24px 0;">
					<?php esc_html_e( 'Controls the browser UI chrome color and the background shown during the splash screen.', 'whoknew-signal-push-notifications' ); ?>
				</p>

			<?php
			$theme_color_val = ! empty( $s['theme_color'] ) ? $s['theme_color'] : '#1e3a8a';
			$bg_color_val    = ! empty( $s['bg_color'] ) ? $s['bg_color'] : '#ffffff';
			?>

			<!-- Theme Color -->
			<div style="display:flex;align-items:flex-start;gap:24px;margin-bottom:28px;flex-wrap:wrap;">
				<div style="min-width:220px;flex:1;">
					<label for="wkspn_pwa_theme_color_picker"
						style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">
						<?php esc_html_e( 'Theme Color', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<div style="display:flex;align-items:center;gap:8px;">
						<input type="color" id="wkspn_pwa_theme_color_picker"
							value="<?php echo esc_attr( $theme_color_val ); ?>"
							style="width:44px;height:44px;padding:2px;border:1px solid #d1d5db;border-radius:8px;cursor:pointer;background:none;"
							data-target="wkspn_pwa_theme_color">
						<input type="text" id="wkspn_pwa_theme_color" name="wkspn_pwa[theme_color]"
							value="<?php echo esc_attr( $s['theme_color'] ); ?>"
							placeholder="#1e3a8a" maxlength="7"
							style="width:110px;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;font-family:monospace;"
							data-picker="wkspn_pwa_theme_color_picker">
					</div>
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Tints the browser address bar and Android status bar when the site is open.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
				<!-- Live mockup: theme color affects the header bar -->
				<div style="display:flex;gap:12px;flex-shrink:0;">
					<div style="text-align:center;">
						<div style="width:72px;height:100px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#f8fafc;box-sizing:border-box;">
							<div id="wkspn-theme-bar-standalone" style="height:18px;background:<?php echo esc_attr( $theme_color_val ); ?>;display:flex;align-items:center;padding:0 5px;">
								<div style="width:26px;height:4px;border-radius:2px;background:rgba(255,255,255,0.8);"></div>
							</div>
							<div style="padding:5px 5px 0;">
								<div style="height:4px;border-radius:2px;background:#374151;margin-bottom:3px;width:80%;"></div>
								<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:3px;width:90%;"></div>
								<div style="height:3px;border-radius:2px;background:#d1d5db;width:65%;"></div>
							</div>
						</div>
						<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Standalone App', 'whoknew-signal-push-notifications' ); ?></div>
					</div>
					<div style="text-align:center;">
						<div style="width:72px;height:100px;border-radius:8px;border:2px solid #374151;overflow:hidden;background:#f8fafc;box-sizing:border-box;">
							<div style="height:4px;background:#6b7280;"></div>
							<div id="wkspn-theme-bar-browser" style="height:13px;background:<?php echo esc_attr( $theme_color_val ); ?>;display:flex;align-items:center;padding:0 4px;gap:2px;">
								<div style="font-size:5px;color:rgba(255,255,255,0.8);font-weight:700;">&lt;</div>
								<div style="flex:1;height:6px;border-radius:3px;background:rgba(255,255,255,0.3);"></div>
							</div>
							<div style="padding:5px 5px 0;">
								<div style="height:4px;border-radius:2px;background:#374151;margin-bottom:3px;width:80%;"></div>
								<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:3px;width:90%;"></div>
								<div style="height:3px;border-radius:2px;background:#d1d5db;width:65%;"></div>
							</div>
						</div>
						<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Browser Tab', 'whoknew-signal-push-notifications' ); ?></div>
					</div>
					<div style="display:flex;align-items:center;padding-bottom:20px;">
						<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
							&#11014; <?php esc_html_e( 'Live color preview', 'whoknew-signal-push-notifications' ); ?>
						</div>
					</div>
				</div>
			</div>

			<!-- Background Color -->
			<div style="display:flex;align-items:flex-start;gap:24px;flex-wrap:wrap;">
				<div style="min-width:220px;flex:1;">
					<label for="wkspn_pwa_bg_color_picker"
						style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:8px;">
						<?php esc_html_e( 'Background Color', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<div style="display:flex;align-items:center;gap:8px;">
						<input type="color" id="wkspn_pwa_bg_color_picker"
							value="<?php echo esc_attr( $bg_color_val ); ?>"
							style="width:44px;height:44px;padding:2px;border:1px solid #d1d5db;border-radius:8px;cursor:pointer;background:none;"
							data-target="wkspn_pwa_bg_color">
						<input type="text" id="wkspn_pwa_bg_color" name="wkspn_pwa[bg_color]"
							value="<?php echo esc_attr( $s['bg_color'] ); ?>"
							placeholder="#ffffff" maxlength="7"
							style="width:110px;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;font-family:monospace;"
							data-picker="wkspn_pwa_bg_color_picker">
					</div>
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Fills the splash screen while the PWA loads. Should match your site background.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>
				<!-- Live mockup: bg color is the splash screen background -->
				<div style="display:flex;gap:12px;flex-shrink:0;">
					<div style="text-align:center;">
						<div style="width:72px;height:100px;border-radius:8px;border:2px solid #374151;overflow:hidden;box-sizing:border-box;">
							<div style="height:4px;background:#6b7280;"></div>
							<div id="wkspn-bg-splash" style="height:calc(100% - 4px);background:<?php echo esc_attr( $bg_color_val ); ?>;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;">
								<div style="width:22px;height:22px;border-radius:6px;background:linear-gradient(135deg,#3b82f6,#2563eb);"></div>
								<div id="wkspn-bg-splash-text" style="width:32px;height:3px;border-radius:2px;background:<?php echo esc_attr( ( '#ffffff' === $bg_color_val || '#fff' === $bg_color_val ) ? '#374151' : 'rgba(0,0,0,0.4)' ); ?>;"></div>
								<div style="display:flex;gap:3px;margin-top:2px;">
									<div style="width:5px;height:5px;border-radius:50%;background:#3b82f6;"></div>
									<div style="width:5px;height:5px;border-radius:50%;background:#d1d5db;"></div>
									<div style="width:5px;height:5px;border-radius:50%;background:#d1d5db;"></div>
								</div>
							</div>
						</div>
						<div style="font-size:10px;color:#6b7280;margin-top:4px;"><?php esc_html_e( 'Launch Screen', 'whoknew-signal-push-notifications' ); ?></div>
					</div>
					<div style="display:flex;align-items:center;padding-bottom:20px;">
						<div style="font-size:11px;color:#f59e0b;font-weight:600;background:#fffbeb;border:1px solid #fde68a;border-radius:6px;padding:4px 8px;white-space:nowrap;">
							&#11014; <?php esc_html_e( 'Live color preview', 'whoknew-signal-push-notifications' ); ?>
						</div>
					</div>
				</div>
			</div>

			</div>

			<!-- ============================================================
				Section: Display & Orientation
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					<?php echo "\u{2699}\u{FE0F}"; ?> <?php esc_html_e( 'Display & Orientation', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 24px 0;">
					<?php esc_html_e( 'Controls how the site looks when launched from the home screen.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<!-- Display Mode -->
				<div style="margin-bottom:24px;" id="wkspn-display-picker">
					<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:12px;">
						<?php esc_html_e( 'Display Mode', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<div style="display:flex;gap:12px;flex-wrap:wrap;">
					<?php
					$display_modes   = array(
						'standalone' => array(
							'label' => __( 'Standalone', 'whoknew-signal-push-notifications' ),
							'desc'  => __( 'No browser UI -- feels like a native app', 'whoknew-signal-push-notifications' ),
						),
						'minimal-ui' => array(
							'label' => __( 'Minimal UI', 'whoknew-signal-push-notifications' ),
							'desc'  => __( 'Back/forward only. Good for content sites', 'whoknew-signal-push-notifications' ),
						),
						'fullscreen' => array(
							'label' => __( 'Fullscreen', 'whoknew-signal-push-notifications' ),
							'desc'  => __( 'No chrome at all. Best for games/apps', 'whoknew-signal-push-notifications' ),
						),
						'browser'    => array(
							'label' => __( 'Browser', 'whoknew-signal-push-notifications' ),
							'desc'  => __( 'Regular browser tab with address bar', 'whoknew-signal-push-notifications' ),
						),
					);
					$display_current = $s['display_mode'] ?? 'standalone';
					foreach ( $display_modes as $val => $info ) :
						$active = ( $display_current === $val );
						?>
					<label for="wkspn_pwa_display_<?php echo esc_attr( $val ); ?>"
						style="cursor:pointer;border-radius:12px;border:2px solid <?php echo $active ? '#3b82f6' : '#e5e7eb'; ?>;padding:12px;width:120px;background:<?php echo $active ? '#eff6ff' : '#fafafa'; ?>;text-align:center;transition:all .2s;"
						data-display-card>
						<input type="radio" name="wkspn_pwa[display_mode]"
							id="wkspn_pwa_display_<?php echo esc_attr( $val ); ?>"
							value="<?php echo esc_attr( $val ); ?>"
							<?php checked( $display_current, $val ); ?>
							style="display:none;">
						<!-- Phone mockup -->
						<div style="width:54px;height:88px;border-radius:8px;border:2px solid #374151;overflow:hidden;margin:0 auto 8px;position:relative;background:#f8fafc;box-sizing:border-box;">
							<?php if ( 'standalone' === $val ) : ?>
								<div style="height:4px;background:#1e3a8a;"></div>
								<div style="height:12px;background:#1e3a8a;display:flex;align-items:center;padding:0 5px;">
									<div style="width:26px;height:3px;border-radius:2px;background:rgba(255,255,255,0.8);"></div>
								</div>
								<div style="padding:5px 5px 0;">
									<div style="height:4px;border-radius:2px;background:#374151;margin-bottom:3px;width:80%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:3px;width:90%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:8px;width:65%;"></div>
									<div style="height:10px;border-radius:4px;background:linear-gradient(135deg,#3b82f6,#2563eb);width:55%;margin:0 auto;"></div>
								</div>
								<div style="position:absolute;bottom:4px;left:50%;transform:translateX(-50%);width:20px;height:3px;border-radius:2px;background:#9ca3af;"></div>
							<?php elseif ( 'minimal-ui' === $val ) : ?>
								<div style="height:4px;background:#6b7280;"></div>
								<div style="height:11px;background:#f3f4f6;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;padding:0 5px;gap:3px;">
									<div style="font-size:6px;color:#374151;line-height:1;font-weight:700;">&lt;</div>
									<div style="font-size:6px;color:#d1d5db;line-height:1;font-weight:700;">&gt;</div>
								</div>
								<div style="padding:5px 5px 0;">
									<div style="height:4px;border-radius:2px;background:#374151;margin-bottom:3px;width:80%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:3px;width:90%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:8px;width:65%;"></div>
									<div style="height:10px;border-radius:4px;background:linear-gradient(135deg,#3b82f6,#2563eb);width:55%;margin:0 auto;"></div>
								</div>
								<div style="position:absolute;bottom:4px;left:50%;transform:translateX(-50%);width:20px;height:3px;border-radius:2px;background:#9ca3af;"></div>
							<?php elseif ( 'fullscreen' === $val ) : ?>
								<div style="width:100%;height:100%;background:linear-gradient(160deg,#1e3a8a 0%,#1d4ed8 100%);padding:10px 6px 6px;box-sizing:border-box;">
									<div style="height:4px;border-radius:2px;background:rgba(255,255,255,0.85);margin-bottom:4px;width:70%;"></div>
									<div style="height:3px;border-radius:2px;background:rgba(255,255,255,0.4);margin-bottom:3px;width:90%;"></div>
									<div style="height:3px;border-radius:2px;background:rgba(255,255,255,0.4);margin-bottom:10px;width:60%;"></div>
									<div style="height:10px;border-radius:4px;background:rgba(255,255,255,0.25);width:55%;margin:0 auto;"></div>
								</div>
							<?php elseif ( 'browser' === $val ) : ?>
								<div style="height:4px;background:#6b7280;"></div>
								<div style="height:13px;background:#fff;border-bottom:1px solid #e5e7eb;display:flex;align-items:center;padding:0 3px;gap:2px;">
									<div style="font-size:5px;color:#9ca3af;font-weight:700;">&lt;</div>
									<div style="font-size:5px;color:#d1d5db;font-weight:700;">&gt;</div>
									<div style="flex:1;height:6px;border-radius:3px;background:#f3f4f6;border:1px solid #e5e7eb;"></div>
								</div>
								<div style="height:7px;background:#f9fafb;border-bottom:1px solid #f3f4f6;"></div>
								<div style="padding:4px 5px 0;">
									<div style="height:4px;border-radius:2px;background:#374151;margin-bottom:3px;width:80%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:3px;width:90%;"></div>
									<div style="height:3px;border-radius:2px;background:#d1d5db;margin-bottom:6px;width:65%;"></div>
									<div style="height:10px;border-radius:4px;background:linear-gradient(135deg,#3b82f6,#2563eb);width:55%;margin:0 auto;"></div>
								</div>
							<?php endif; ?>
						</div>
						<div style="font-size:13px;font-weight:700;color:<?php echo $active ? '#2563eb' : '#374151'; ?>;"><?php echo esc_html( $info['label'] ); ?></div>
						<div style="font-size:11px;color:#6b7280;margin-top:2px;"><?php echo esc_html( $info['desc'] ); ?></div>
					</label>
					<?php endforeach; ?>
					</div>
				</div>

				<!-- Orientation -->
				<div>
					<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:10px;">
						<?php esc_html_e( 'Orientation', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<div style="display:flex;gap:10px;flex-wrap:wrap;">
						<?php
						$orientations = array(
							'any'       => __( 'Any (recommended)', 'whoknew-signal-push-notifications' ),
							'portrait'  => __( 'Portrait only', 'whoknew-signal-push-notifications' ),
							'landscape' => __( 'Landscape only', 'whoknew-signal-push-notifications' ),
						);
						foreach ( $orientations as $val => $label ) :
							$active = ( ( $s['orientation'] ?? 'any' ) === $val );
							?>
						<label for="wkspn_pwa_orient_<?php echo esc_attr( $val ); ?>"
							style="display:inline-flex;align-items:center;gap:8px;padding:10px 18px;border-radius:10px;border:1.5px solid <?php echo $active ? '#3b82f6' : '#e5e7eb'; ?>;background:<?php echo $active ? '#eff6ff' : '#fafafa'; ?>;cursor:pointer;font-size:14px;font-weight:600;color:<?php echo $active ? '#2563eb' : '#374151'; ?>;transition:all .2s;">
							<input type="radio" name="wkspn_pwa[orientation]"
								id="wkspn_pwa_orient_<?php echo esc_attr( $val ); ?>"
								value="<?php echo esc_attr( $val ); ?>"
								<?php checked( $s['orientation'] ?? 'any', $val ); ?>
								style="accent-color:#3b82f6;width:15px;height:15px;">
							<?php echo esc_html( $label ); ?>
						</label>
						<?php endforeach; ?>
					</div>
				</div>
			</div>

		<!-- ============================================================
			Section: Offline Caching (requires Web App to be enabled)
			============================================================ -->
		<div id="wkspn-offline-caching-card"
			style="background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:28px 32px;margin-bottom:24px;transition:opacity .25s;<?php echo $is_enabled ? '' : 'opacity:.45;pointer-events:none;'; ?>">

			<!-- "Requires Web App" notice -- shown by PHP on load, toggled by JS -->
			<div id="wkspn-caching-requires-pwa"
				style="<?php echo $is_enabled ? 'display:none;' : ''; ?>padding:10px 14px;background:#fef9c3;border:1px solid #fde047;border-radius:8px;margin-bottom:18px;font-size:13px;color:#713f12;">
				<?php esc_html_e( 'Enable the Web App toggle above to use offline caching.', 'whoknew-signal-push-notifications' ); ?>
			</div>

			<h2 style="font-size:18px;font-weight:700;color:#111827;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
				<?php echo "\u{1F4BE}"; ?> <?php esc_html_e( 'Offline Caching', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:13px;color:#6b7280;margin:0 0 20px;">
				<?php esc_html_e( 'When enabled, your service worker caches visited pages so they remain available when the visitor has no internet connection. Always tries the network first -- cached content is only served as a fallback.', 'whoknew-signal-push-notifications' ); ?>
			</p>

			<!-- Enable toggle -->
			<div style="display:flex;align-items:center;gap:12px;margin-bottom:20px;">
				<label class="wkspn-toggle-switch">
					<input type="checkbox" name="wkspn_pwa[offline_cache_enabled]" value="1"
						id="wkspn_offline_cache_enabled"
						<?php checked( 1, $s['offline_cache_enabled'] ?? 0 ); ?>>
					<span class="wkspn-toggle-slider"></span>
				</label>
				<label for="wkspn_offline_cache_enabled" style="font-size:14px;font-weight:600;color:#111827;cursor:pointer;">
					<?php esc_html_e( 'Enable offline caching', 'whoknew-signal-push-notifications' ); ?>
				</label>
			</div>

			<!-- Offline fallback page -->
			<div style="margin-bottom:20px;">
				<label for="wkspn_offline_page_id" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
					<?php esc_html_e( 'Offline fallback page', 'whoknew-signal-push-notifications' ); ?>
				</label>
				<p style="font-size:12px;color:#9ca3af;margin:0 0 8px;">
					<?php esc_html_e( 'This page is shown when a visitor is offline and the requested page is not cached. Create a simple "You are offline" page and select it here.', 'whoknew-signal-push-notifications' ); ?>
				</p>
				<?php
				wp_dropdown_pages(
					array(
						'id'                => 'wkspn_offline_page_id',
						'name'              => 'wkspn_pwa[offline_page_id]',
						'selected'          => absint( $s['offline_page_id'] ?? 0 ),
						'show_option_none'  => esc_html__( '-- None --', 'whoknew-signal-push-notifications' ),
						'option_none_value' => '0',
						'class'             => 'wkspn-select',
					)
				);
				?>
			</div>

			<!-- Offline banner -->
			<div style="border-top:1px solid #f3f4f6;padding-top:20px;margin-top:4px;">
				<h3 style="font-size:14px;font-weight:700;color:#374151;margin:0 0 14px;"><?php esc_html_e( 'Offline Banner', 'whoknew-signal-push-notifications' ); ?></h3>
				<p style="font-size:12px;color:#9ca3af;margin:0 0 16px;">
					<?php esc_html_e( 'Display a notice at the top or bottom of the screen whenever the visitor is offline. The banner hides automatically when their connection is restored.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<!-- Banner enable toggle -->
				<div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;">
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_pwa[offline_banner_enabled]" value="1"
							id="wkspn_offline_banner_enabled"
							<?php checked( 1, $s['offline_banner_enabled'] ?? 1 ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
					<label for="wkspn_offline_banner_enabled" style="font-size:13px;font-weight:600;color:#111827;cursor:pointer;">
						<?php esc_html_e( 'Show offline banner', 'whoknew-signal-push-notifications' ); ?>
					</label>
				</div>

				<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;">
					<!-- Banner text -->
					<div style="grid-column:1/-1;">
						<label for="wkspn_offline_banner_text" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Banner text', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<input type="text" id="wkspn_offline_banner_text" name="wkspn_pwa[offline_banner_text]"
							value="<?php echo esc_attr( $s['offline_banner_text'] ?? __( 'You are currently offline. Showing cached content.', 'whoknew-signal-push-notifications' ) ); ?>"
							style="width:100%;max-width:520px;padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;">
					</div>

					<!-- Background color -->
					<div>
						<label for="wkspn_offline_banner_bg_color" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Background color', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<div style="display:flex;align-items:center;gap:8px;">
							<input type="color" id="wkspn_offline_banner_bg_color" name="wkspn_pwa[offline_banner_bg_color]"
								value="<?php echo esc_attr( $s['offline_banner_bg_color'] ?? '#1e293b' ); ?>"
								oninput="this.nextElementSibling.value=this.value"
								style="width:40px;height:36px;border:1px solid #d1d5db;border-radius:6px;padding:2px;cursor:pointer;">
							<input type="text" aria-label="<?php esc_attr_e( 'Background hex', 'whoknew-signal-push-notifications' ); ?>"
								value="<?php echo esc_attr( $s['offline_banner_bg_color'] ?? '#1e293b' ); ?>"
								style="width:90px;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;font-family:monospace;"
								oninput="document.getElementById('wkspn_offline_banner_bg_color').value=this.value"
								onchange="document.getElementById('wkspn_offline_banner_bg_color').value=this.value">
						</div>
					</div>

					<!-- Text color -->
					<div>
						<label for="wkspn_offline_banner_text_color" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Text color', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<div style="display:flex;align-items:center;gap:8px;">
							<input type="color" id="wkspn_offline_banner_text_color" name="wkspn_pwa[offline_banner_text_color]"
								value="<?php echo esc_attr( $s['offline_banner_text_color'] ?? '#ffffff' ); ?>"
								oninput="this.nextElementSibling.value=this.value"
								style="width:40px;height:36px;border:1px solid #d1d5db;border-radius:6px;padding:2px;cursor:pointer;">
							<input type="text" aria-label="<?php esc_attr_e( 'Text color hex', 'whoknew-signal-push-notifications' ); ?>"
								value="<?php echo esc_attr( $s['offline_banner_text_color'] ?? '#ffffff' ); ?>"
								style="width:90px;padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;font-family:monospace;"
								oninput="document.getElementById('wkspn_offline_banner_text_color').value=this.value"
								onchange="document.getElementById('wkspn_offline_banner_text_color').value=this.value">
						</div>
					</div>

					<!-- Position -->
					<div>
						<label for="wkspn_offline_banner_position" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Position', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<select id="wkspn_offline_banner_position" name="wkspn_pwa[offline_banner_position]"
							style="padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;">
							<option value="top"    <?php selected( $s['offline_banner_position'] ?? 'top', 'top' ); ?>><?php esc_html_e( 'Top of screen (overlapping)', 'whoknew-signal-push-notifications' ); ?></option>
							<option value="bottom" <?php selected( $s['offline_banner_position'] ?? 'top', 'bottom' ); ?>><?php esc_html_e( 'Bottom of screen (overlapping)', 'whoknew-signal-push-notifications' ); ?></option>
							<option value="inline" <?php selected( $s['offline_banner_position'] ?? 'top', 'inline' ); ?>><?php esc_html_e( 'Top of page (pushes content down)', 'whoknew-signal-push-notifications' ); ?></option>
							<option value="toast"  <?php selected( $s['offline_banner_position'] ?? 'top', 'toast' ); ?>><?php esc_html_e( 'Toast -- bottom corner card, auto-dismisses in 5 seconds', 'whoknew-signal-push-notifications' ); ?></option>
						</select>
						<p id="wkspn-banner-position-hint" style="margin:6px 0 0;font-size:12px;color:#6b7280;">
							<?php esc_html_e( 'Overlapping floats above your page content. Pushes content down makes the banner part of the page flow so nothing is covered. Toast shows a small card in the bottom-right corner that fades out after 5 seconds.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
				</div>
			</div>

			</div><!-- /wkspn-offline-caching-card -->

		<?php if ( ! $is_pro ) : ?>
		<!-- Pro teaser for advanced caching -- sits outside the dimmed card so it always looks full-opacity -->
		<div style="padding:16px 20px;background:linear-gradient(135deg,#f0fdf4 0%,#dcfce7 100%);border:1px solid #bbf7d0;border-radius:12px;margin-bottom:24px;">
			<p style="margin:0 0 6px;font-size:13px;font-weight:700;color:#14532d;">
				<?php echo "\u{1F680}"; ?> <?php esc_html_e( 'More caching strategies with Pro', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<p style="margin:0 0 10px;font-size:12px;color:#166534;line-height:1.6;">
				<?php esc_html_e( 'Upgrade to unlock Cache-first, Stale-while-revalidate, and Network-only strategies, custom URL exclusion rules, and cache max-age control.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank" rel="noopener"
				style="display:inline-block;padding:7px 16px;background:#16a34a;color:#fff;border-radius:8px;font-size:12px;font-weight:700;text-decoration:none;">
				<?php esc_html_e( 'Upgrade to Pro', 'whoknew-signal-push-notifications' ); ?>
			</a>
		</div>
		<?php endif; ?>

		<?php
		/**
		 * Action hook for Pro (or other add-ons) to inject their PWA/caching settings UI.
		 * Fires inside the Web App settings form, above the Install on Phones section.
		 *
		 * @param array $s Current PWA settings array.
		 */
		do_action( 'wkspn_web_app_tab_pro_sections', $s );
		?>

		<?php
		/**
		 * Install on Phones: free shows upsell; Pro replaces via remove_action.
		 *
		 * @param array $s          PWA settings.
		 * @param bool  $is_enabled Whether PWA is enabled.
		 */
		do_action( 'wkspn_web_app_install_on_phones_section', $s, $is_enabled );
		?>

		<div style="display:flex;align-items:center;gap:16px;padding:24px 0 8px 0;">
			<button type="submit" class="button button-primary button-large">
				<?php esc_html_e( 'Save Web App Settings', 'whoknew-signal-push-notifications' ); ?>
			</button>
			<span id="wkspn_pwa_save_message" style="font-size:13px;font-weight:600;"></span>
		</div>

		</form>

		<?php
		/**
		 * After the Web App form (preview modals must not sit inside #wkspn-pwa-form).
		 *
		 * @param array $s Current PWA settings.
		 */
		do_action( 'wkspn_web_app_after_pwa_form', $s );
		?>

	<?php if ( ! $is_pro ) : ?>
	<!-- Full-width Pro upsell banner -- hidden when Pro is active -->
	<div style="margin-top:24px;background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 100%);border-radius:12px;padding:24px 28px;border:1px solid #bfdbfe;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
		<div>
			<h3 style="font-size:16px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
				&#128241; <?php esc_html_e( 'Unlock the full PWA + push experience with Pro', 'whoknew-signal-push-notifications' ); ?>
			</h3>
			<p style="font-size:13px;color:#3b82f6;margin:0;">
				<?php esc_html_e( 'Install on Phones, background sends, rich images, WooCommerce triggers, analytics, segmentation, and A/B testing.', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>
		<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank" class="button button-primary"
			style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;font-weight:700;white-space:nowrap;">
			<?php esc_html_e( 'Upgrade to Pro', 'whoknew-signal-push-notifications' ); ?>
		</a>
	</div>
	<?php endif; ?>

	</div>

	<?php
}
