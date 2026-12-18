<?php
/**
 * Settings tab — all plugin configuration options.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Settings tab.
 */
function wkspn_render_tab_settings() {
	$settings    = WKSPN_Settings::get();
	$is_pro      = wkspn_is_pro();
	$public_key  = WKSPN_Vapid::get_public_key();
	$has_keys    = ! empty( $public_key );
	$active_subs = WKSPN_Subscriber::count_active();
	$total_subs  = WKSPN_Subscriber::count_total();
	$sms_count   = 0;
	$uses_sms    = false;
	if ( $is_pro && class_exists( 'WKSPN_SMS_Subscriber' ) ) {
		$sms_count = (int) WKSPN_SMS_Subscriber::count( 'active' );
		$sms_cfg   = $settings['sms'] ?? array();
		$uses_sms  = ! empty( $sms_cfg['twilio_account_sid'] ) && ! empty( $sms_cfg['enabled'] );
	}
	$sms_tab_url = admin_url( 'admin.php?page=whoknew-signal&tab=sms' );
	?>
	<div class="wkspn-tab-settings">
		<form id="wkspn-settings-form" method="post" action="">
			<?php wp_nonce_field( 'wkspn_save_settings', 'nonce' ); ?>

			<!-- ============================================================
				Section: Plugin Enable / Disable
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
					<div>
						<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
							🔔 <?php esc_html_e( 'Push Notifications', 'whoknew-signal-push-notifications' ); ?>
						</h2>
						<p style="font-size:14px;color:#6b7280;margin:0;">
							<?php esc_html_e( 'Enable or disable all push notification functionality site-wide.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[enabled]" id="wkspn_enabled" value="1" <?php checked( 1, $settings['enabled'] ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
				</div>
			</div>

		<!-- ============================================================
			Section: Subscription Popup
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					💬 <?php esc_html_e( 'Subscription Popup', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:14px;color:#6b7280;margin:0 0 24px 0;">
					<?php esc_html_e( 'Customize the soft-ask popup shown before the browser\'s native permission prompt.', 'whoknew-signal-push-notifications' ); ?>
				</p>

				<?php
				$fields = array(
					'popup_title'      => __( 'Popup Title', 'whoknew-signal-push-notifications' ),
					'popup_body'       => __( 'Popup Message', 'whoknew-signal-push-notifications' ),
					'popup_allow_text' => __( '"Allow" Button Text', 'whoknew-signal-push-notifications' ),
					'popup_deny_text'  => __( '"Maybe Later" Button Text', 'whoknew-signal-push-notifications' ),
					'popup_icon_url'   => __( 'Popup Icon URL (optional)', 'whoknew-signal-push-notifications' ),
				);
				foreach ( $fields as $key => $label ) :
					?>
				<div style="margin-bottom:18px;">
					<label for="wkspn_<?php echo esc_attr( $key ); ?>" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php echo esc_html( $label ); ?>
					</label>
					<input type="text" id="wkspn_<?php echo esc_attr( $key ); ?>"
						name="wkspn_settings[<?php echo esc_attr( $key ); ?>]"
						value="<?php echo esc_attr( $settings[ $key ] ?? '' ); ?>"
						style="width:100%;max-width:540px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
					<?php if ( 'popup_icon_url' === $key ) : ?>
					<button type="button" class="button wkspn-media-select" data-target="wkspn_popup_icon_url" style="margin-top:8px;">
						&#128247; Select from Media Library
					</button>
					<p style="margin:6px 0 0;font-size:12px;color:#6b7280;">Recommended: square PNG or JPG, at least 192&times;192&nbsp;px.</p>
					<?php endif; ?>
				</div>
							<?php endforeach; ?>

			<!-- Popup Style Picker -->
			<?php
			$style_current      = $settings['popup_style'] ?? 'card';
			$color_mode_current = $settings['popup_color_mode'] ?? 'adaptive';
			$styles             = array(
				'card'    => array(
					'label' => 'Card',
					'desc'  => 'Rounded card with icon',
				),
				'minimal' => array(
					'label' => 'Minimal',
					'desc'  => 'Compact, Stripe-style',
				),
				'bar'     => array(
					'label' => 'Bar',
					'desc'  => 'Full-width bottom bar',
				),
				'dark'    => array(
					'label' => 'Dark',
					'desc'  => 'Dark card variant',
				),
			);
			?>
			<div style="margin-bottom:24px;">
				<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:12px;">
					<?php esc_html_e( 'Popup Style', 'whoknew-signal-push-notifications' ); ?>
				</label>
				<div style="display:flex;gap:12px;flex-wrap:wrap;" id="wkspn-style-picker">
					<?php
					foreach ( $styles as $val => $info ) :
						$active = ( $style_current === $val );
						?>
					<label for="wkspn_popup_style_<?php echo esc_attr( $val ); ?>"
						style="cursor:pointer;border-radius:12px;border:2px solid <?php echo $active ? '#3b82f6' : '#e5e7eb'; ?>;padding:12px;width:130px;background:<?php echo $active ? '#eff6ff' : '#fafafa'; ?>;text-align:center;transition:all .2s;"
						data-style-card>
						<input type="radio" name="wkspn_settings[popup_style]"
							id="wkspn_popup_style_<?php echo esc_attr( $val ); ?>"
							value="<?php echo esc_attr( $val ); ?>"
							<?php checked( $style_current, $val ); ?>
							style="display:none;">
						<!-- Mini preview -->
						<div style="width:100%;height:64px;border-radius:8px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:8px;position:relative;display:flex;flex-direction:<?php echo ( 'bar' === $val ) ? 'row' : 'column'; ?>;align-items:<?php echo ( 'bar' === $val ) ? 'center' : 'flex-start'; ?>;padding:<?php echo ( 'bar' === $val ) ? '0 6px' : '6px'; ?>;box-sizing:border-box;background:<?php echo ( 'dark' === $val ) ? '#1f2937' : '#fff'; ?>;">
							<?php if ( 'card' === $val ) : ?>
								<div style="width:14px;height:14px;border-radius:3px;background:linear-gradient(135deg,#10b981,#059669);margin-bottom:4px;flex-shrink:0;"></div>
								<div style="width:70%;height:5px;border-radius:3px;background:#111827;margin-bottom:3px;"></div>
								<div style="width:90%;height:3px;border-radius:2px;background:#d1d5db;margin-bottom:6px;"></div>
								<div style="display:flex;gap:4px;margin-top:auto;">
									<div style="height:14px;width:44px;border-radius:4px;background:linear-gradient(135deg,#10b981,#059669);"></div>
									<div style="height:14px;width:28px;border-radius:4px;background:#e5e7eb;"></div>
								</div>
							<?php elseif ( 'minimal' === $val ) : ?>
								<div style="width:65%;height:5px;border-radius:3px;background:#111827;margin-bottom:3px;"></div>
								<div style="width:90%;height:3px;border-radius:2px;background:#d1d5db;margin-bottom:auto;"></div>
								<div style="display:flex;gap:4px;margin-top:auto;">
									<div style="height:14px;width:44px;border-radius:4px;background:#635bff;"></div>
									<div style="height:14px;width:28px;border-radius:4px;background:#e5e7eb;"></div>
								</div>
							<?php elseif ( 'bar' === $val ) : ?>
								<div style="width:55%;height:5px;border-radius:3px;background:#111827;flex:1;"></div>
								<div style="display:flex;gap:4px;margin-left:8px;">
									<div style="height:14px;width:36px;border-radius:4px;background:linear-gradient(135deg,#10b981,#059669);"></div>
									<div style="height:14px;width:22px;border-radius:4px;background:#e5e7eb;"></div>
								</div>
							<?php elseif ( 'dark' === $val ) : ?>
								<div style="width:14px;height:14px;border-radius:3px;background:linear-gradient(135deg,#10b981,#059669);margin-bottom:4px;flex-shrink:0;"></div>
								<div style="width:70%;height:5px;border-radius:3px;background:#f9fafb;margin-bottom:3px;"></div>
								<div style="width:90%;height:3px;border-radius:2px;background:#4b5563;margin-bottom:6px;"></div>
								<div style="display:flex;gap:4px;margin-top:auto;">
									<div style="height:14px;width:44px;border-radius:4px;background:linear-gradient(135deg,#10b981,#059669);"></div>
									<div style="height:14px;width:28px;border-radius:4px;background:#374151;"></div>
								</div>
							<?php endif; ?>
						</div>
						<div style="font-size:13px;font-weight:700;color:<?php echo $active ? '#2563eb' : '#374151'; ?>;"><?php echo esc_html( $info['label'] ); ?></div>
						<div style="font-size:11px;color:#6b7280;margin-top:2px;"><?php echo esc_html( $info['desc'] ); ?></div>
					</label>
					<?php endforeach; ?>
				</div>
			</div>

			<!-- Color Mode Picker -->
			<?php
			$color_modes     = array(
				'adaptive' => array(
					'label' => 'Adaptive',
					'desc'  => 'Follows system light/dark',
				),
				'light'    => array(
					'label' => 'Light',
					'desc'  => 'Always light',
				),
				'dark'     => array(
					'label' => 'Dark',
					'desc'  => 'Always dark',
				),
			);
			$hide_color_mode = in_array( $style_current, array( 'bar', 'dark' ), true );
			?>
			<div id="wkspn-color-mode-wrap" style="margin-bottom:24px;<?php echo $hide_color_mode ? 'display:none;' : ''; ?>">
				<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:12px;">
					<?php esc_html_e( 'Color Mode', 'whoknew-signal-push-notifications' ); ?>
				</label>
				<div style="display:flex;gap:12px;flex-wrap:wrap;" id="wkspn-color-mode-picker">
					<?php
					foreach ( $color_modes as $val => $info ) :
						$active = ( $color_mode_current === $val );
						?>
					<label for="wkspn_popup_color_mode_<?php echo esc_attr( $val ); ?>"
						style="cursor:pointer;border-radius:12px;border:2px solid <?php echo $active ? '#3b82f6' : '#e5e7eb'; ?>;padding:12px;width:130px;background:<?php echo $active ? '#eff6ff' : '#fafafa'; ?>;text-align:center;transition:all .2s;"
						data-color-mode-card>
						<input type="radio" name="wkspn_settings[popup_color_mode]"
							id="wkspn_popup_color_mode_<?php echo esc_attr( $val ); ?>"
							value="<?php echo esc_attr( $val ); ?>"
							<?php checked( $color_mode_current, $val ); ?>
							style="display:none;">
						<div style="width:100%;height:64px;border-radius:8px;border:1px solid #e5e7eb;overflow:hidden;margin-bottom:8px;position:relative;padding:6px;box-sizing:border-box;background:<?php echo ( 'dark' === $val ) ? '#1f2937' : ( ( 'light' === $val ) ? '#fff' : 'linear-gradient(135deg,#fff 50%,#1f2937 50%)' ); ?>;">
							<?php if ( 'adaptive' === $val ) : ?>
								<div style="position:absolute;left:6px;top:6px;width:calc(50% - 9px);height:calc(100% - 12px);border-radius:4px;background:#fff;padding:4px;box-sizing:border-box;">
									<div style="width:70%;height:5px;border-radius:3px;background:#111827;margin-bottom:3px;"></div>
									<div style="width:90%;height:3px;border-radius:2px;background:#d1d5db;"></div>
								</div>
								<div style="position:absolute;right:6px;top:6px;width:calc(50% - 9px);height:calc(100% - 12px);border-radius:4px;background:#1f2937;padding:4px;box-sizing:border-box;">
									<div style="width:70%;height:5px;border-radius:3px;background:#f9fafb;margin-bottom:3px;"></div>
									<div style="width:90%;height:3px;border-radius:2px;background:#4b5563;"></div>
								</div>
							<?php else : ?>
								<div style="width:70%;height:5px;border-radius:3px;background:<?php echo ( 'dark' === $val ) ? '#f9fafb' : '#111827'; ?>;margin-bottom:3px;"></div>
								<div style="width:90%;height:3px;border-radius:2px;background:<?php echo ( 'dark' === $val ) ? '#4b5563' : '#d1d5db'; ?>;"></div>
							<?php endif; ?>
						</div>
						<div style="font-size:13px;font-weight:700;color:<?php echo $active ? '#2563eb' : '#374151'; ?>;"><?php echo esc_html( $info['label'] ); ?></div>
						<div style="font-size:11px;color:#6b7280;margin-top:2px;"><?php echo esc_html( $info['desc'] ); ?></div>
					</label>
					<?php endforeach; ?>
				</div>
				<p style="font-size:12px;color:#6b7280;margin:8px 0 0;"><?php esc_html_e( 'Applies to Card style only. Dark and Bar styles use their own fixed colors.', 'whoknew-signal-push-notifications' ); ?></p>
			</div>

			<!-- Show Icon toggle -->
			<div id="wkspn-show-icon-row" style="margin-bottom:18px;<?php echo in_array( $style_current, array( 'bar', 'minimal' ), true ) ? 'display:none;' : ''; ?>">
				<div style="display:flex;align-items:center;gap:12px;">
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[popup_show_icon]" id="wkspn_popup_show_icon"
							value="1" <?php checked( 1, $settings['popup_show_icon'] ?? 0 ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
					<label for="wkspn_popup_show_icon" style="font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
						<?php esc_html_e( 'Show icon in popup', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<span style="font-size:13px;color:#6b7280;"><?php esc_html_e( '(bell, or custom URL above)', 'whoknew-signal-push-notifications' ); ?></span>
				</div>
			</div>

			<!-- Button Colors -->
			<div style="margin-bottom:24px;">
				<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:12px;">
					<?php esc_html_e( 'Button Colors', 'whoknew-signal-push-notifications' ); ?>
				</label>

				<!-- Use theme option -->
				<div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;padding:12px 16px;background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;">
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[popup_btn_use_theme]" id="wkspn_popup_btn_use_theme"
							value="1" <?php checked( 1, $settings['popup_btn_use_theme'] ?? 0 ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
					<div>
						<label for="wkspn_popup_btn_use_theme" style="font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
							<?php esc_html_e( 'Use theme button styles', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<p style="font-size:12px;color:#6b7280;margin:2px 0 0 0;"><?php esc_html_e( 'Removes all custom button styling so the popup inherits your theme\'s button CSS.', 'whoknew-signal-push-notifications' ); ?></p>
					</div>
				</div>

				<!-- Color pickers (hidden when Use Theme is on) -->
				<div id="wkspn-btn-color-rows" style="<?php echo ! empty( $settings['popup_btn_use_theme'] ) ? 'display:none;' : ''; ?>">
					<?php
					$btn_color_fields = array(
						'popup_allow_btn_color' => array(
							'label'   => __( 'Primary button (Allow)', 'whoknew-signal-push-notifications' ),
							'default' => '#111827',
							'hint'    => __( 'Default: #111827', 'whoknew-signal-push-notifications' ),
						),
						'popup_deny_btn_color'  => array(
							'label'   => __( 'Secondary button (Maybe Later)', 'whoknew-signal-push-notifications' ),
							'default' => '#f3f4f6',
							'hint'    => __( 'Default: #f3f4f6', 'whoknew-signal-push-notifications' ),
						),
					);
					foreach ( $btn_color_fields as $field_key => $field_info ) :
						$saved_color = $settings[ $field_key ] ?? '';
						$picker_val  = ! empty( $saved_color ) ? $saved_color : $field_info['default'];
						?>
					<div style="display:flex;align-items:center;gap:12px;margin-bottom:14px;flex-wrap:wrap;">
						<label style="min-width:220px;font-size:13px;font-weight:600;color:#374151;">
							<?php echo esc_html( $field_info['label'] ); ?>
						</label>
						<div style="display:flex;align-items:center;gap:8px;">
							<input type="color"
								id="wkspn_<?php echo esc_attr( $field_key ); ?>_picker"
								value="<?php echo esc_attr( $picker_val ); ?>"
								style="width:44px;height:44px;padding:2px;border:1px solid #d1d5db;border-radius:8px;cursor:pointer;background:none;"
								data-target="wkspn_<?php echo esc_attr( $field_key ); ?>">
							<input type="text"
								id="wkspn_<?php echo esc_attr( $field_key ); ?>"
								name="wkspn_settings[<?php echo esc_attr( $field_key ); ?>]"
								value="<?php echo esc_attr( $saved_color ); ?>"
								placeholder="<?php echo esc_attr( $field_info['default'] ); ?>"
								maxlength="7"
								style="width:110px;padding:10px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;font-family:monospace;"
								data-picker="wkspn_<?php echo esc_attr( $field_key ); ?>_picker">
							<span style="font-size:12px;color:#9ca3af;"><?php echo esc_html( $field_info['hint'] ); ?></span>
							<?php if ( $saved_color ) : ?>
							<button type="button" style="font-size:12px;color:#6b7280;background:none;border:none;cursor:pointer;padding:0;" 
								onclick="document.getElementById('wkspn_<?php echo esc_attr( $field_key ); ?>').value='';document.getElementById('wkspn_<?php echo esc_attr( $field_key ); ?>_picker').value='<?php echo esc_attr( $field_info['default'] ); ?>';document.getElementById('wkspn_<?php echo esc_attr( $field_key ); ?>').dispatchEvent(new Event('change',{bubbles:true}));">
								<?php esc_html_e( 'Reset', 'whoknew-signal-push-notifications' ); ?>
							</button>
							<?php endif; ?>
						</div>
					</div>
					<?php endforeach; ?>
				</div>

			</div>

		<!-- Popup Position Picker -->
		<?php
		$pos_current = $settings['popup_position'] ?? 'bottom-right';
		// Treat legacy integer 0 (old default) as bottom-right.
		if ( ! in_array( $pos_current, array( 'bottom-left', 'bottom-center', 'bottom-right' ), true ) ) {
			$pos_current = 'bottom-right';
		}
		$positions = array(
			'bottom-left'   => array(
				'label' => __( 'Left', 'whoknew-signal-push-notifications' ),
				'dot'   => 'left',
			),
			'bottom-center' => array(
				'label' => __( 'Center', 'whoknew-signal-push-notifications' ),
				'dot'   => 'center',
			),
			'bottom-right'  => array(
				'label' => __( 'Right', 'whoknew-signal-push-notifications' ),
				'dot'   => 'right',
			),
		);
		$is_bar    = ( 'bar' === $style_current );
		?>
		<div id="wkspn-pos-picker-wrap" style="margin-bottom:24px;<?php echo $is_bar ? 'opacity:.45;pointer-events:none;' : ''; ?>">
			<label style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:12px;">
				<?php esc_html_e( 'Popup Position', 'whoknew-signal-push-notifications' ); ?>
			</label>
			<div id="wkspn-pos-picker" style="display:flex;gap:14px;flex-wrap:wrap;">
				<?php
				foreach ( $positions as $pos_val => $pos_info ) :
					$is_active = ( $pos_val === $pos_current );
					?>
				<label for="wkspn_popup_pos_<?php echo esc_attr( $pos_val ); ?>"
					data-pos-card
					style="display:flex;flex-direction:column;align-items:center;gap:6px;cursor:pointer;padding:10px 14px;border-radius:10px;border:2px solid <?php echo $is_active ? '#3b82f6' : '#e5e7eb'; ?>;background:<?php echo $is_active ? '#eff6ff' : '#fafafa'; ?>;min-width:90px;transition:all .15s;user-select:none;">
					<input type="radio" name="wkspn_settings[popup_position]"
						id="wkspn_popup_pos_<?php echo esc_attr( $pos_val ); ?>"
						value="<?php echo esc_attr( $pos_val ); ?>"
						<?php checked( $pos_val, $pos_current ); ?>
						style="position:absolute;opacity:0;pointer-events:none;">
					<!-- Mini browser wireframe -->
					<div style="width:72px;height:46px;border:1.5px solid #d1d5db;border-radius:5px;background:#f8fafc;position:relative;overflow:hidden;">
						<!-- "Screen" title bar -->
						<div style="height:8px;background:#e5e7eb;border-bottom:1px solid #d1d5db;display:flex;align-items:center;padding:0 4px;gap:2px;">
							<div style="width:4px;height:4px;border-radius:50%;background:#fca5a5;"></div>
							<div style="width:4px;height:4px;border-radius:50%;background:#fde68a;"></div>
							<div style="width:4px;height:4px;border-radius:50%;background:#bbf7d0;"></div>
						</div>
					<!-- Popup dot positioned in corner -->
					<?php
					if ( 'bottom-left' === $pos_val ) {
						$dot_pos_style = 'left:4px;right:auto;';
					} elseif ( 'bottom-center' === $pos_val ) {
						$dot_pos_style = 'left:50%;right:auto;margin-left:-9px;';
					} else {
						$dot_pos_style = 'right:4px;left:auto;';
					}
					$dot_bg = $is_active ? '#3b82f6' : '#94a3b8';
					?>
					<div class="wkspn-pos-dot" style="position:absolute;bottom:4px;<?php echo esc_attr( $dot_pos_style ); ?>width:18px;height:12px;background:<?php echo esc_attr( $dot_bg ); ?>;border-radius:3px;"></div>
					</div>
					<div style="font-size:13px;font-weight:700;color:<?php echo $is_active ? '#2563eb' : '#374151'; ?>;"><?php echo esc_html( $pos_info['label'] ); ?></div>
				</label>
				<?php endforeach; ?>
			</div>
			<p style="font-size:12px;color:#9ca3af;margin:8px 0 0;"><?php esc_html_e( 'Position is ignored for the Bar style (always full-width).', 'whoknew-signal-push-notifications' ); ?></p>
		</div>

		<div style="display:flex;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:18px;">
				<div>
					<label for="wkspn_popup_delay_seconds" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Show after (seconds)', 'whoknew-signal-push-notifications' ); ?>
					</label>
						<input type="number" id="wkspn_popup_delay_seconds" name="wkspn_settings[popup_delay_seconds]"
							value="<?php echo esc_attr( $settings['popup_delay_seconds'] ); ?>" min="0" max="120"
							style="width:100px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
					</div>
					<div>
						<label for="wkspn_popup_page_views" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Show after (page views)', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<input type="number" id="wkspn_popup_page_views" name="wkspn_settings[popup_page_views]"
							value="<?php echo esc_attr( $settings['popup_page_views'] ); ?>" min="1" max="50"
							style="width:100px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
					</div>
					<div>
						<label for="wkspn_popup_dismiss_days" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Re-show after dismiss (days)', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<input type="number" id="wkspn_popup_dismiss_days" name="wkspn_settings[popup_dismiss_days]"
							value="<?php echo esc_attr( $settings['popup_dismiss_days'] ?? 30 ); ?>" min="0" max="365"
							style="width:100px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0 0;"><?php esc_html_e( '0 = show every visit', 'whoknew-signal-push-notifications' ); ?></p>
				</div>
			</div>

			<div style="margin-top:20px;padding-top:20px;border-top:1px solid #f3f4f6;">
				<div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[popup_zindex_override]" id="wkspn_popup_zindex_override" value="1"
							<?php checked( 1, $settings['popup_zindex_override'] ?? 0 ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
					<label for="wkspn_popup_zindex_override" style="font-size:14px;font-weight:600;color:#374151;cursor:pointer;">
						<?php esc_html_e( 'Override popup z-index', 'whoknew-signal-push-notifications' ); ?>
					</label>
				</div>
				<p style="font-size:12px;color:#9ca3af;margin:0 0 12px 0;">
					<?php esc_html_e( 'Use this if another plugin\'s overlay is covering the popup. The default is already set to the maximum browser value (2147483647).', 'whoknew-signal-push-notifications' ); ?>
				</p>
				<div id="wkspn_zindex_value_row" style="<?php echo empty( $settings['popup_zindex_override'] ) ? 'display:none;' : ''; ?>">
					<label for="wkspn_popup_zindex_value" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'z-index value', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<input type="number" id="wkspn_popup_zindex_value" name="wkspn_settings[popup_zindex_value]"
						value="<?php echo esc_attr( $settings['popup_zindex_value'] ?? 2147483647 ); ?>" min="1" max="2147483647"
						style="width:160px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;">
				</div>
			</div>

		</div>

		<!-- ============================================================
			Section: Welcome Notification (Free Feature)
			============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:2px solid #10b981;margin-bottom:24px;">
				<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
					<div>
						<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
							👋 <?php esc_html_e( 'Welcome Notification', 'whoknew-signal-push-notifications' ); ?>
						</h2>
						<p style="font-size:14px;color:#6b7280;margin:0;">
							<?php esc_html_e( 'Send a push notification automatically when someone subscribes. Included in the free plugin.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[welcome_notification_enabled]" id="wkspn_welcome_enabled" value="1"
							<?php checked( 1, $settings['welcome_notification_enabled'] ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
				</div>

				<div id="wkspn_welcome_fields">
				<?php
				$welcome_fields = array(
					'welcome_title'    => __( 'Welcome Notification Title', 'whoknew-signal-push-notifications' ),
					'welcome_body'     => __( 'Welcome Notification Body', 'whoknew-signal-push-notifications' ),
					'welcome_url'      => __( 'Click URL (optional, defaults to homepage)', 'whoknew-signal-push-notifications' ),
					'welcome_icon_url' => __( 'Icon URL (optional)', 'whoknew-signal-push-notifications' ),
				);
				foreach ( $welcome_fields as $key => $label ) :
					?>
				<div style="margin-bottom:18px;">
					<label for="wkspn_<?php echo esc_attr( $key ); ?>" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php echo esc_html( $label ); ?>
					</label>
					<input type="text" id="wkspn_<?php echo esc_attr( $key ); ?>"
						name="wkspn_settings[<?php echo esc_attr( $key ); ?>]"
						value="<?php echo esc_attr( $settings[ $key ] ?? '' ); ?>"
						style="width:100%;max-width:540px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
					<?php if ( 'welcome_icon_url' === $key ) : ?>
					<button type="button" class="button wkspn-media-select" data-target="wkspn_welcome_icon_url" style="margin-top:8px;">
						&#128247; Select from Media Library
					</button>
					<p style="margin:6px 0 0;font-size:12px;color:#6b7280;">Square PNG or JPG, at least 192&times;192&nbsp;px.</p>
					<?php endif; ?>
				</div>
				<?php endforeach; ?>

				<?php if ( $is_pro ) : ?>
					<?php do_action( 'wkspn_welcome_image_field', $settings ); ?>
				<?php endif; ?>
				</div>
			</div>

			<!-- ============================================================
				Section: Publish Trigger
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
					<div>
						<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
							<?php echo esc_html( "\u{1F4E3}\u{FE0F} " ); ?><?php esc_html_e( 'Auto-Send on Publish', 'whoknew-signal-push-notifications' ); ?>
						</h2>
						<p style="font-size:14px;color:#6b7280;margin:0;">
							<?php esc_html_e( 'Automatically push a notification whenever a post is published.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
					<label class="wkspn-toggle-switch">
						<input type="checkbox" name="wkspn_settings[notify_on_publish]" id="wkspn_notify_on_publish" value="1"
							<?php checked( 1, $settings['notify_on_publish'] ); ?>>
						<span class="wkspn-toggle-slider"></span>
					</label>
				</div>

				<div>
					<?php if ( $is_pro ) : ?>
						<?php do_action( 'wkspn_auto_publish_post_types_settings', $settings ); ?>
					<?php else : ?>
						<p style="font-size:14px;color:#374151;margin:0 0 8px;">
							<?php esc_html_e( 'Blog posts (the built-in post type).', 'whoknew-signal-push-notifications' ); ?>
						</p>
						<p style="font-size:12px;color:#6b7280;margin:0;">
							<?php esc_html_e( 'WhoKnew Signal Pro can auto-send when you publish pages, products, and other public post types.', 'whoknew-signal-push-notifications' ); ?>
							<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=get-pro' ) ); ?>"><?php esc_html_e( 'See Pro features', 'whoknew-signal-push-notifications' ); ?></a>
						</p>
					<?php endif; ?>
					<?php do_action( 'wkspn_auto_publish_send_notice', $active_subs ); ?>
				</div>
			</div>

			<!-- ============================================================
				Section: Notification Defaults
				============================================================ -->
			<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;">
				<h2 style="font-size:20px;font-weight:700;color:#1e3a8a;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
					🎨 <?php esc_html_e( 'Notification Defaults', 'whoknew-signal-push-notifications' ); ?>
				</h2>
			<p style="font-size:14px;color:#6b7280;margin:0 0 20px 0;">
				<?php esc_html_e( 'Default icon and badge used for auto-publish notifications.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<?php
			$default_fields = array(
				'notification_default_icon' => __( 'Default Icon URL', 'whoknew-signal-push-notifications' ),
				'notification_badge_url'    => __( 'Badge URL (Android, monochrome, ~72x72 px)', 'whoknew-signal-push-notifications' ),
			);
			foreach ( $default_fields as $key => $label ) :
				?>
			<div style="margin-bottom:18px;">
				<label for="wkspn_<?php echo esc_attr( $key ); ?>" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
					<?php echo esc_html( $label ); ?>
				</label>
				<input type="url" id="wkspn_<?php echo esc_attr( $key ); ?>"
					name="wkspn_settings[<?php echo esc_attr( $key ); ?>]"
					value="<?php echo esc_attr( $settings[ $key ] ?? '' ); ?>"
					style="width:100%;max-width:540px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;"
					placeholder="https://">
				<button type="button" class="button wkspn-media-select" data-target="wkspn_<?php echo esc_attr( $key ); ?>" style="margin-top:8px;">
					&#128247; Select from Media Library
				</button>
				<?php if ( 'notification_default_icon' === $key ) : ?>
				<p style="margin:6px 0 0;font-size:12px;color:#6b7280;">Square PNG or JPG, at least 192&times;192&nbsp;px.</p>
				<?php else : ?>
				<p style="margin:6px 0 0;font-size:12px;color:#6b7280;">Android only &mdash; monochrome PNG, 72&times;72&nbsp;px, white icon on transparent background. Appears in the Android status bar.</p>
				<?php endif; ?>
			</div>
			<?php endforeach; ?>

			<?php if ( $is_pro ) : ?>
				<?php do_action( 'wkspn_notification_image_settings', $settings ); ?>
			<?php endif; ?>
			</div>

			<!-- ============================================================
				Section: Pro Features (locked)
				============================================================ -->
			<?php if ( ! $is_pro ) : ?>
			<div style="background:linear-gradient(135deg,#f8fafc 0%,#f1f5f9 100%);border-radius:16px;padding:32px;border:2px dashed #cbd5e1;margin-bottom:24px;opacity:.85;">
				<h2 style="font-size:20px;font-weight:700;color:#94a3b8;margin:0 0 12px 0;display:flex;align-items:center;gap:8px;">
					<?php echo "\u{2B50}"; ?> <?php esc_html_e( 'Pro Features', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;">
					<?php
					$pro_features = array(
						"\u{1F4F2} " . __( 'Install on Phones', 'whoknew-signal-push-notifications' ),
						"\u{23F3} " . __( 'Background Sends', 'whoknew-signal-push-notifications' ),
						"\u{1F5BC} " . __( 'Rich Notification Images', 'whoknew-signal-push-notifications' ),
						'📝 ' . __( 'All Post Types (auto-send)', 'whoknew-signal-push-notifications' ),
						'🛒 ' . __( 'WooCommerce Order Triggers', 'whoknew-signal-push-notifications' ),
						'📊 ' . __( 'Advanced Analytics & CTR', 'whoknew-signal-push-notifications' ),
						'🎯 ' . __( 'Subscriber Segmentation', 'whoknew-signal-push-notifications' ),
						'🧪 ' . __( 'A/B Test Campaigns', 'whoknew-signal-push-notifications' ),
						'🔔 ' . __( 'Action Buttons', 'whoknew-signal-push-notifications' ),
						'📅 ' . __( 'Scheduled Campaigns', 'whoknew-signal-push-notifications' ),
						'💧 ' . __( 'Drip Sequences', 'whoknew-signal-push-notifications' ),
					);
					foreach ( $pro_features as $feature ) :
						?>
					<div style="background:#fff;border-radius:10px;padding:14px 16px;border:1px solid #e2e8f0;color:#64748b;font-size:14px;font-weight:500;">
						<?php echo esc_html( $feature ); ?>
					</div>
					<?php endforeach; ?>
				</div>
				<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank"
					class="button button-primary"
					style="margin-top:20px;background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;font-weight:700;">
					<?php esc_html_e( 'Unlock Pro Features', 'whoknew-signal-push-notifications' ); ?>
				</a>
			</div>
			<?php endif; ?>

		<?php do_action( 'wkspn_settings_after_fields' ); ?>

		<!-- ============================================================
			Section: Advanced / Danger Zone
			============================================================ -->
		<div style="background:#fff;border-radius:16px;padding:32px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #fecaca;margin-bottom:24px;">
			<h2 style="font-size:20px;font-weight:700;color:#991b1b;margin:0 0 6px 0;display:flex;align-items:center;gap:8px;">
				<?php echo "\u{26A0}\u{FE0F}"; ?> <?php esc_html_e( 'Advanced', 'whoknew-signal-push-notifications' ); ?>
			</h2>
			<p style="font-size:14px;color:#6b7280;margin:0 0 20px 0;">
				<?php esc_html_e( 'These settings affect your data permanently.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<label style="display:inline-flex;align-items:center;gap:10px;cursor:pointer;">
				<input type="checkbox" name="wkspn_settings[delete_data_on_uninstall]" id="wkspn_delete_data_on_uninstall"
					value="1" <?php checked( 1, $settings['delete_data_on_uninstall'] ?? 0 ); ?>>
				<span style="font-size:14px;font-weight:600;color:#991b1b;">
					<?php esc_html_e( 'Delete ALL data when the plugin is uninstalled (subscribers, campaigns, settings)', 'whoknew-signal-push-notifications' ); ?>
				</span>
			</label>
			<p style="margin:8px 0 0 26px;font-size:13px;color:#b91c1c;font-weight:500;">
				<?php echo "\u{26A0}\u{FE0F}"; ?> <?php esc_html_e( 'Warning: if this is checked, every subscriber you have collected will be permanently deleted the next time you uninstall the plugin. This cannot be undone.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<p style="margin:6px 0 0 26px;font-size:12px;color:#9ca3af;">
				<?php esc_html_e( 'Leave this unchecked (the default) and your subscriber list will survive deactivation, uninstall, and reinstall.', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>

		<!-- ============================================================
			Section: Backup & Migration (collapsible, bottom of page)
			============================================================ -->
		<div id="wkspn-vapid-section" style="background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid <?php echo $has_keys ? '#e5e7eb' : '#fecaca'; ?>;margin-bottom:24px;overflow:hidden;">

			<!-- Accordion header (always visible) -->
			<button type="button" id="wkspn-vapid-toggle"
				aria-expanded="<?php echo $has_keys ? 'false' : 'true'; ?>"
				aria-controls="wkspn-vapid-body"
				style="width:100%;background:none;border:none;padding:22px 32px;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px;text-align:left;">
				<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
					<span style="font-size:19px;font-weight:700;color:#1e3a8a;display:flex;align-items:center;gap:8px;">
						<?php echo "\u{1F4E6}"; ?> <?php esc_html_e( 'Backup & Migration', 'whoknew-signal-push-notifications' ); ?>
					</span>
					<span style="font-size:10px;font-weight:700;letter-spacing:.6px;text-transform:uppercase;background:#f1f5f9;color:#64748b;padding:3px 9px;border-radius:20px;">
						<?php esc_html_e( 'Advanced', 'whoknew-signal-push-notifications' ); ?>
					</span>
					<?php if ( $has_keys ) : ?>
					<span style="font-size:12px;font-weight:600;background:#f0fdf4;color:#065f46;padding:3px 10px;border-radius:20px;border:1px solid #bbf7d0;">
						✅ <?php esc_html_e( 'Active', 'whoknew-signal-push-notifications' ); ?>
					</span>
					<?php else : ?>
					<span style="font-size:12px;font-weight:600;background:#fef2f2;color:#dc2626;padding:3px 10px;border-radius:20px;border:1px solid #fecaca;">
						❌ <?php esc_html_e( 'No Keys', 'whoknew-signal-push-notifications' ); ?>
					</span>
					<?php endif; ?>
				</div>
				<svg id="wkspn-vapid-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"
					style="flex-shrink:0;transition:transform .25s;transform:rotate(<?php echo $has_keys ? '0' : '180'; ?>deg);">
					<path d="M5 7.5L10 12.5L15 7.5" stroke="#9ca3af" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
				</svg>
			</button>

			<!-- Collapsible body -->
			<div id="wkspn-vapid-body" style="<?php echo $has_keys ? 'display:none;' : ''; ?>padding:0 32px 32px;border-top:1px solid #f1f5f9;">

				<!-- Migration checklist (3 steps) -->
				<div style="background:linear-gradient(135deg,#f5f3ff 0%,#eff6ff 50%,#f0fdf4 100%);border:1px solid #c7d2fe;border-radius:14px;padding:24px 26px;margin:20px 0 28px;">
					<h3 style="margin:0 0 6px;font-size:17px;font-weight:700;color:#1e3a8a;">
						<?php esc_html_e( 'Full server migration checklist', 'whoknew-signal-push-notifications' ); ?>
					</h3>
					<p style="margin:0 0 20px;font-size:13px;color:#475569;line-height:1.6;">
						<?php esc_html_e( 'Before changing hosts, export all three backups below. On the new server, restore your VAPID keys first, then import your subscriber lists.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
						<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
							<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
								<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#2563eb;color:#fff;font-size:13px;font-weight:800;flex-shrink:0;">1</span>
								<strong style="font-size:14px;color:#1e293b;"><?php esc_html_e( 'VAPID keys', 'whoknew-signal-push-notifications' ); ?></strong>
							</div>
							<p style="margin:0 0 10px;font-size:12px;color:#64748b;line-height:1.55;">
								<?php esc_html_e( 'Export the JSON key backup on this page (free).', 'whoknew-signal-push-notifications' ); ?>
							</p>
							<a href="#wkspn-migration-step-vapid" style="font-size:12px;font-weight:700;color:#2563eb;text-decoration:none;">
								<?php esc_html_e( 'Go to Step 1', 'whoknew-signal-push-notifications' ); ?> &darr;
							</a>
						</div>
						<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
							<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
								<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#2563eb;color:#fff;font-size:13px;font-weight:800;flex-shrink:0;">2</span>
								<strong style="font-size:14px;color:#1e293b;"><?php esc_html_e( 'Push subscribers', 'whoknew-signal-push-notifications' ); ?></strong>
								<?php if ( ! $is_pro ) : ?>
								<span style="font-size:9px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;background:#e5e7eb;color:#6b7280;padding:2px 7px;border-radius:99px;">PRO</span>
								<?php endif; ?>
							</div>
							<p style="margin:0 0 10px;font-size:12px;color:#64748b;line-height:1.55;">
								<?php
								printf(
									esc_html(
									/* translators: %s: subscriber count */
										_n(
											'Export the push CSV on this page (%s subscriber).',
											'Export the push CSV on this page (%s subscribers).',
											$total_subs,
											'whoknew-signal-push-notifications'
										)
									),
									esc_html( number_format_i18n( $total_subs ) )
								);
								?>
							</p>
							<a href="#wkspn-migration-step-push" style="font-size:12px;font-weight:700;color:#2563eb;text-decoration:none;">
								<?php esc_html_e( 'Go to Step 2', 'whoknew-signal-push-notifications' ); ?> &darr;
							</a>
						</div>
						<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:16px 18px;">
							<div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
								<span style="display:inline-flex;align-items:center;justify-content:center;width:28px;height:28px;border-radius:999px;background:#2563eb;color:#fff;font-size:13px;font-weight:800;flex-shrink:0;">3</span>
								<strong style="font-size:14px;color:#1e293b;"><?php esc_html_e( 'SMS subscribers', 'whoknew-signal-push-notifications' ); ?></strong>
								<?php if ( ! $is_pro ) : ?>
								<span style="font-size:9px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;background:#e5e7eb;color:#6b7280;padding:2px 7px;border-radius:99px;">PRO</span>
								<?php endif; ?>
							</div>
							<p style="margin:0 0 10px;font-size:12px;color:#64748b;line-height:1.55;">
								<?php if ( $is_pro && $uses_sms ) : ?>
									<?php
									printf(
										esc_html(
										/* translators: %s: SMS subscriber count */
											_n(
												'Export the SMS CSV on the SMS tab (%s subscriber).',
												'Export the SMS CSV on the SMS tab (%s subscribers).',
												$sms_count,
												'whoknew-signal-push-notifications'
											)
										),
										esc_html( number_format_i18n( $sms_count ) )
									);
									?>
								<?php elseif ( $is_pro ) : ?>
									<?php esc_html_e( 'Using SMS? Export the subscriber CSV on the SMS tab.', 'whoknew-signal-push-notifications' ); ?>
								<?php else : ?>
									<?php esc_html_e( 'Pro + SMS: export the subscriber CSV on the SMS tab.', 'whoknew-signal-push-notifications' ); ?>
								<?php endif; ?>
							</p>
							<?php if ( $is_pro ) : ?>
							<a href="<?php echo esc_url( $sms_tab_url . '#wkspn-migration-step-sms' ); ?>" style="font-size:12px;font-weight:700;color:#2563eb;text-decoration:none;">
								<?php esc_html_e( 'Open SMS tab (Step 3)', 'whoknew-signal-push-notifications' ); ?> &rarr;
							</a>
							<?php else : ?>
							<a href="#wkspn-migration-step-sms" style="font-size:12px;font-weight:700;color:#2563eb;text-decoration:none;">
								<?php esc_html_e( 'See Step 3 details', 'whoknew-signal-push-notifications' ); ?> &darr;
							</a>
							<?php endif; ?>
						</div>
					</div>
					<p style="margin:16px 0 0;font-size:12px;color:#64748b;line-height:1.55;">
						<?php esc_html_e( 'On the new server: restore VAPID keys, import push CSV, import SMS CSV, re-activate your Pro license, then re-enter Twilio on the SMS tab.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>

				<!-- Key status card -->
				<?php if ( $has_keys ) : ?>
				<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:12px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
					<div style="width:44px;height:44px;border-radius:11px;background:linear-gradient(135deg,#10b981,#059669);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;box-shadow:0 2px 8px rgba(5,150,105,.25);">🔑</div>
					<div>
						<p style="font-size:14px;font-weight:700;color:#065f46;margin:0 0 4px;">
							<?php esc_html_e( 'Keys are active and configured.', 'whoknew-signal-push-notifications' ); ?>
						</p>
						<p style="font-size:12px;color:#047857;margin:0;font-family:monospace;word-break:break-all;">
							<?php echo esc_html( substr( $public_key, 0, 52 ) . '…' ); ?>
						</p>
					</div>
				</div>
				<?php else : ?>
				<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:16px 20px;margin-bottom:24px;display:flex;align-items:center;gap:16px;flex-wrap:wrap;">
					<div style="width:44px;height:44px;border-radius:11px;background:linear-gradient(135deg,#ef4444,#dc2626);display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:20px;box-shadow:0 2px 8px rgba(220,38,38,.25);">⚠️</div>
					<div>
						<p style="font-size:14px;font-weight:700;color:#dc2626;margin:0 0 4px;">
							<?php esc_html_e( 'No VAPID keys found.', 'whoknew-signal-push-notifications' ); ?>
						</p>
						<p style="font-size:13px;color:#b91c1c;margin:0;">
							<?php esc_html_e( 'Use the Regenerate button below to create new keys.', 'whoknew-signal-push-notifications' ); ?>
						</p>
					</div>
				</div>
				<?php endif; ?>

				<!-- Backup & Restore (only when keys exist) -->
				<?php if ( $has_keys ) : ?>
				<div id="wkspn-migration-step-vapid" style="background:linear-gradient(135deg,#eff6ff 0%,#f0f9ff 100%);border:1px solid #bfdbfe;border-radius:12px;padding:22px 24px;margin-bottom:24px;scroll-margin-top:24px;">
					<h3 style="font-size:15px;font-weight:700;color:#1e40af;margin:0 0 8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
						<span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:999px;background:#1d4ed8;color:#fff;font-size:12px;font-weight:800;">1</span>
						<?php echo "\u{1F511}"; ?> <?php esc_html_e( 'VAPID Key Backup', 'whoknew-signal-push-notifications' ); ?>
					</h3>
					<p style="font-size:13px;color:#3b82f6;margin:0 0 18px;line-height:1.6;">
						<?php
						printf(
							esc_html(
							// translators: %s: number of active subscribers.
								_n(
									'You have %s active subscriber tied to these keys. Export includes keys and contact subject.',
									'You have %s active subscribers tied to these keys. Export includes keys and contact subject.',
									$active_subs,
									'whoknew-signal-push-notifications'
								)
							),
							esc_html( number_format_i18n( $active_subs ) )
						);
						?>
					</p>
					<div style="display:flex;gap:10px;flex-wrap:wrap;">
						<button type="button" id="wkspn-export-vapid"
							style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:linear-gradient(135deg,#2563eb,#1d4ed8);color:#fff;border:none;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(29,78,216,.25);transition:all .2s;">
							<svg width="15" height="15" viewBox="0 0 16 16" fill="none" style="flex-shrink:0;"><path d="M8 2v9m0 0L5 8m3 3l3-3M3 13h10" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php esc_html_e( 'Export Key Backup', 'whoknew-signal-push-notifications' ); ?>
						</button>
						<button type="button" id="wkspn-show-restore"
							style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:#fff;color:#374151;border:1.5px solid #d1d5db;border-radius:10px;font-size:13px;font-weight:700;cursor:pointer;transition:all .2s;">
							<svg width="15" height="15" viewBox="0 0 16 16" fill="none" style="flex-shrink:0;"><path d="M8 14V5m0 0L5 8m3-3l3 3M3 3h10" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
							<?php esc_html_e( 'Restore from Backup', 'whoknew-signal-push-notifications' ); ?>
						</button>
					</div>

					<!-- Restore panel (hidden by default) -->
					<div id="wkspn-restore-panel" style="display:none;margin-top:20px;padding-top:20px;border-top:1px dashed #bfdbfe;">
						<p style="font-size:13px;font-weight:700;color:#1e40af;margin:0 0 10px;">
							<?php esc_html_e( 'Paste your backup JSON, or load it from a file:', 'whoknew-signal-push-notifications' ); ?>
						</p>
						<textarea id="wkspn-restore-json" rows="5"
							placeholder='{"wkspn_backup":true,"vapid_public_key":"...","vapid_private_key_pem":"-----BEGIN EC PRIVATE KEY-----...","vapid_subject":"mailto:admin@example.com"}'
							style="width:100%;padding:12px 14px;border:1.5px solid #bfdbfe;border-radius:8px;font-family:monospace;font-size:11px;box-sizing:border-box;resize:vertical;color:#1e3a8a;background:#fff;line-height:1.5;"></textarea>
						<div style="display:flex;align-items:center;gap:10px;margin-top:12px;flex-wrap:wrap;">
							<label style="display:inline-flex;align-items:center;gap:7px;padding:9px 16px;background:#f8fafc;border:1.5px solid #e2e8f0;border-radius:8px;cursor:pointer;font-size:13px;font-weight:600;color:#374151;">
								<svg width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M3 4h10M8 13V4m0 0L5 7m3-3l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
								<?php esc_html_e( 'Load .json file', 'whoknew-signal-push-notifications' ); ?>
								<input type="file" id="wkspn-restore-file" accept=".json,application/json" style="display:none;">
							</label>
							<button type="button" id="wkspn-import-vapid"
								style="display:inline-flex;align-items:center;gap:7px;padding:9px 20px;background:linear-gradient(135deg,#10b981,#059669);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;box-shadow:0 2px 8px rgba(5,150,105,.25);">
								✅ <?php esc_html_e( 'Restore Keys', 'whoknew-signal-push-notifications' ); ?>
							</button>
							<button type="button" id="wkspn-cancel-restore"
								style="padding:9px 14px;background:none;color:#9ca3af;border:none;cursor:pointer;font-size:13px;font-weight:600;">
								<?php esc_html_e( 'Cancel', 'whoknew-signal-push-notifications' ); ?>
							</button>
						</div>
						<div id="wkspn-restore-msg" style="display:none;margin-top:12px;padding:12px 16px;border-radius:8px;font-size:13px;font-weight:600;"></div>
					</div>
				</div>
				<?php endif; ?>

				<!-- Push subscriber export / import (Pro) -->
				<div id="wkspn-migration-step-push" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:22px 24px;margin-bottom:24px;scroll-margin-top:24px;">
					<h3 style="font-size:15px;font-weight:700;color:#1e3a8a;margin:0 0 6px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
						<span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:999px;background:#1d4ed8;color:#fff;font-size:12px;font-weight:800;">2</span>
						<?php echo "\u{1F4F2}"; ?> <?php esc_html_e( 'Push Subscriber Export / Import', 'whoknew-signal-push-notifications' ); ?>
						<?php if ( ! $is_pro ) : ?>
						<span style="font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;background:#e5e7eb;color:#6b7280;padding:2px 8px;border-radius:99px;">PRO</span>
						<?php endif; ?>
					</h3>
					<p style="font-size:13px;color:#64748b;margin:0 0 18px;line-height:1.6;">
						<?php esc_html_e( 'Back up or migrate your push subscriber list (endpoint URLs and encryption keys). Restore your VAPID key backup on the new server first, then import this CSV.', 'whoknew-signal-push-notifications' ); ?>
					</p>
					<?php if ( $is_pro ) : ?>
					<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
						<div style="background:#fff;border-radius:10px;padding:18px;border:1px solid #e2e8f0;">
							<h4 style="margin:0 0 8px;font-size:14px;font-weight:700;color:#374151;"><?php echo "\u{2B07}\u{FE0F}"; ?> <?php esc_html_e( 'Export to CSV', 'whoknew-signal-push-notifications' ); ?></h4>
							<p style="font-size:12px;color:#64748b;margin:0 0 14px;line-height:1.5;">
								<?php esc_html_e( 'Columns: endpoint, p256dh, auth, status, browser, platform, and more. Required for server migration alongside your VAPID key backup.', 'whoknew-signal-push-notifications' ); ?>
							</p>
							<button type="submit" form="wkspn-push-export-form" class="button button-primary" style="font-weight:600;">
								<?php esc_html_e( 'Download CSV', 'whoknew-signal-push-notifications' ); ?>
								<span style="margin-left:4px;opacity:.8;">(<?php echo esc_html( number_format_i18n( $total_subs ) ); ?>)</span>
							</button>
						</div>
						<div style="background:#fff;border-radius:10px;padding:18px;border:1px solid #e2e8f0;">
							<h4 style="margin:0 0 8px;font-size:14px;font-weight:700;color:#374151;"><?php echo "\u{2B06}\u{FE0F}"; ?> <?php esc_html_e( 'Import from CSV', 'whoknew-signal-push-notifications' ); ?></h4>
							<p style="font-size:12px;color:#64748b;margin:0 0 14px;line-height:1.5;">
								<?php esc_html_e( 'Required columns: endpoint, p256dh, auth. Existing endpoints are updated; new ones are added. No welcome notification is sent on import.', 'whoknew-signal-push-notifications' ); ?>
							</p>
							<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
								<input type="file" id="wkspn-push-import-file" accept=".csv,text/csv" style="font-size:13px;" />
								<button type="button" id="wkspn-push-import-btn" class="button button-primary" style="font-weight:600;">
									<?php esc_html_e( 'Import', 'whoknew-signal-push-notifications' ); ?>
								</button>
							</div>
							<p id="wkspn-push-import-result" style="display:none;font-size:13px;margin:10px 0 0;font-weight:600;"></p>
						</div>
					</div>
					<?php else : ?>
					<p style="font-size:13px;color:#64748b;margin:0;">
						<?php
						printf(
							wp_kses(
								/* translators: %s: URL to the Get Pro tab */
								__( 'Push subscriber export and import for migrations is a Pro feature. <a href="%s">Get Pro</a>', 'whoknew-signal-push-notifications' ),
								array( 'a' => array( 'href' => array() ) )
							),
							esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=get-pro' ) )
						);
						?>
					</p>
					<?php endif; ?>
				</div>

				<!-- Step 3: SMS subscribers (on SMS tab) -->
				<div id="wkspn-migration-step-sms" style="background:linear-gradient(135deg,#faf5ff 0%,#f5f3ff 100%);border:1px solid #ddd6fe;border-radius:12px;padding:22px 24px;margin-bottom:24px;scroll-margin-top:24px;">
					<h3 style="font-size:15px;font-weight:700;color:#5b21b6;margin:0 0 8px;display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
						<span style="display:inline-flex;align-items:center;justify-content:center;width:24px;height:24px;border-radius:999px;background:#7c3aed;color:#fff;font-size:12px;font-weight:800;">3</span>
						<?php echo "\u{1F4AC}"; ?> <?php esc_html_e( 'SMS Subscriber Export / Import', 'whoknew-signal-push-notifications' ); ?>
						<?php if ( ! $is_pro ) : ?>
						<span style="font-size:10px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;background:#e5e7eb;color:#6b7280;padding:2px 8px;border-radius:99px;">PRO</span>
						<?php endif; ?>
					</h3>
					<p style="font-size:13px;color:#6d28d9;margin:0 0 16px;line-height:1.6;">
						<?php if ( $is_pro ) : ?>
							<?php
							if ( $uses_sms ) {
								printf(
									esc_html(
									/* translators: %s: SMS subscriber count */
										_n(
											'SMS subscribers are backed up on the SMS tab (%s active). Export and import the CSV there -- not on this page.',
											'SMS subscribers are backed up on the SMS tab (%s active). Export and import the CSV there -- not on this page.',
											$sms_count,
											'whoknew-signal-push-notifications'
										)
									),
									esc_html( number_format_i18n( $sms_count ) )
								);
							} else {
								esc_html_e( 'If you use SMS, export and import your subscriber CSV on the SMS tab. You will also re-enter Twilio credentials there after migrating.', 'whoknew-signal-push-notifications' );
							}
							?>
						<?php else : ?>
							<?php esc_html_e( 'SMS subscriber backup lives on the SMS tab (Pro). Push keys and push subscribers are handled in Steps 1 and 2 above.', 'whoknew-signal-push-notifications' ); ?>
						<?php endif; ?>
					</p>
					<?php if ( $is_pro ) : ?>
					<a href="<?php echo esc_url( $sms_tab_url . '#wkspn-migration-step-sms' ); ?>"
						style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:linear-gradient(135deg,#7c3aed,#6d28d9);color:#fff;border-radius:10px;font-size:13px;font-weight:700;text-decoration:none;box-shadow:0 2px 8px rgba(109,40,217,.25);">
						<?php esc_html_e( 'Open SMS tab -- Step 3', 'whoknew-signal-push-notifications' ); ?> &rarr;
					</a>
					<?php else : ?>
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=get-pro' ) ); ?>"
						style="display:inline-flex;align-items:center;gap:8px;padding:10px 20px;background:#fff;color:#5b21b6;border:1.5px solid #c4b5fd;border-radius:10px;font-size:13px;font-weight:700;text-decoration:none;">
						<?php esc_html_e( 'Get Pro for SMS backup', 'whoknew-signal-push-notifications' ); ?> &rarr;
					</a>
					<?php endif; ?>
				</div>

				<!-- Contact subject -->
				<div style="margin-bottom:24px;">
					<label for="wkspn_vapid_subject" style="display:block;font-size:14px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Contact Subject (mailto: or URL)', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<input type="text" id="wkspn_vapid_subject" name="wkspn_settings[vapid_subject]"
						value="<?php echo esc_attr( $settings['vapid_subject'] ); ?>"
						style="width:100%;max-width:400px;padding:10px 14px;border:1px solid #d1d5db;border-radius:8px;font-size:14px;box-sizing:border-box;">
					<p style="font-size:12px;color:#9ca3af;margin:6px 0 0;">
						<?php esc_html_e( 'Used in VAPID JWT claims. Should be your admin email or site URL.', 'whoknew-signal-push-notifications' ); ?>
					</p>
				</div>

				<!-- Danger Zone -->
				<div style="background:linear-gradient(135deg,#fff5f5,#fef2f2);border:1.5px solid #fecaca;border-radius:12px;padding:24px;">
					<h3 style="font-size:15px;font-weight:700;color:#991b1b;margin:0 0 10px;display:flex;align-items:center;gap:8px;">
						⚠️ <?php esc_html_e( 'Danger Zone — Regenerate Keys', 'whoknew-signal-push-notifications' ); ?>
					</h3>
					<p style="font-size:13px;color:#b91c1c;margin:0 0 18px;line-height:1.65;">
						<?php
						if ( $active_subs > 0 ) :
							echo wp_kses(
								sprintf(
								// translators: %s: number of active subscribers.
									_n(
										'Regenerating creates entirely new keys. Your <strong>%s active subscriber</strong> will immediately stop receiving notifications and must re-subscribe -- this cannot be undone.',
										'Regenerating creates entirely new keys. All <strong>%s active subscribers</strong> will immediately stop receiving notifications and must re-subscribe -- this cannot be undone.',
										$active_subs,
										'whoknew-signal-push-notifications'
									),
									number_format_i18n( $active_subs )
								),
								array( 'strong' => array() )
							);
						else :
							esc_html_e( 'Regenerating creates entirely new keys. Any existing browser subscriptions will stop working until visitors re-subscribe.', 'whoknew-signal-push-notifications' );
						endif;
						?>
					</p>

					<?php if ( $has_keys && $active_subs > 0 ) : ?>
					<div style="background:#fff;border:1.5px solid #fca5a5;border-radius:10px;padding:14px 18px;margin-bottom:18px;">
						<label style="display:flex;align-items:flex-start;gap:12px;cursor:pointer;user-select:none;">
							<input type="checkbox" id="wkspn-regen-confirm-check"
								style="margin-top:3px;width:17px;height:17px;accent-color:#dc2626;flex-shrink:0;cursor:pointer;">
							<span style="font-size:13px;font-weight:600;color:#7f1d1d;line-height:1.55;">
								<?php
								echo wp_kses(
									sprintf(
									// translators: %s: number of active subscribers.
										esc_html__( 'I understand -- I have backed up my keys and accept that all %s active subscribers must re-subscribe.', 'whoknew-signal-push-notifications' ),
										'<strong>' . number_format_i18n( $active_subs ) . '</strong>'
									),
									array( 'strong' => array() )
								);
								?>
							</span>
						</label>
					</div>
					<?php endif; ?>

					<button type="button" id="wkspn-regen-vapid"
						<?php echo ( $has_keys && $active_subs > 0 ) ? 'disabled' : ''; ?>
						style="display:inline-flex;align-items:center;gap:8px;padding:10px 22px;border:none;border-radius:10px;font-size:14px;font-weight:700;cursor:<?php echo ( $has_keys && $active_subs > 0 ) ? 'not-allowed' : 'pointer'; ?>;transition:all .2s;<?php echo ( $has_keys && $active_subs > 0 ) ? 'background:#f3f4f6;color:#9ca3af;box-shadow:none;' : 'background:linear-gradient(135deg,#ef4444,#dc2626);color:#fff;box-shadow:0 2px 8px rgba(220,38,38,.3);'; ?>">
						🔄 <?php esc_html_e( 'Regenerate Keys', 'whoknew-signal-push-notifications' ); ?>
					</button>
				</div>

			</div><!-- /#wkspn-vapid-body -->
		</div><!-- /#wkspn-vapid-section -->

	<!-- ============================================================
		Section: Privacy Policy Text (collapsible, bottom of page)
		============================================================ -->
	<?php
	// phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- Privacy policy text is long but is a single logical paragraph split with \n\n for readability; translators receive the full string.
	$privacy_text = sprintf(
		// translators: %s: the site home URL shown in the notification-permission instructions.
		__( 'This site uses WhoKnew Signal to deliver web push notifications. When you choose to subscribe, your browser generates a unique, opaque subscription token (a push endpoint URL) stored only in our database on this server. No third party receives or processes that token. We also record browser type, device platform (e.g. Windows, macOS, Android, iOS), and the date you subscribed. This plugin does not collect your name, email address, or IP address for push subscriptions. If you are logged in when you subscribe, we may link that browser token to your existing WordPress account on this site so account-related notifications (such as order updates) can reach this device. That uses an account reference your site already holds; the plugin does not gather additional identity information. Your subscription data is never sold or shared with external parties for marketing. Your subscription is voluntary and based on consent through your browser permission prompt. You may withdraw consent at any time by removing notification permissions for this site in your browser settings (locate %s). Logging out on this browser removes the link between the subscription and your WordPress account on this device; revoking browser notification permission stops delivery. For subscriptions that were never linked to an account, we cannot match push records to you by name or email alone. Withdrawal does not affect the lawfulness of notifications sent before you withdrew.', 'whoknew-signal-push-notifications' ),
		esc_url( home_url() )
	);

	/**
	 * Allow Pro add-ons (e.g. SMS) to append additional paragraphs to the
	 * privacy policy copy-paste text shown in the Settings tab.
	 *
	 * @param string $privacy_text The current privacy policy text.
	 */
	$privacy_text = apply_filters( 'wkspn_privacy_policy_text', $privacy_text );
	?>
	<div id="wkspn-privacy-section" style="background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;margin-bottom:24px;overflow:hidden;">
		<button type="button" id="wkspn-privacy-toggle"
			aria-expanded="false"
			aria-controls="wkspn-privacy-body"
			style="width:100%;background:none;border:none;padding:22px 32px;cursor:pointer;display:flex;align-items:center;justify-content:space-between;gap:12px;text-align:left;">
			<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
				<span style="font-size:19px;font-weight:700;color:#1e3a8a;display:flex;align-items:center;gap:8px;">
					&#128274; <?php esc_html_e( 'Privacy Policy Text', 'whoknew-signal-push-notifications' ); ?>
				</span>
				<span style="font-size:11px;color:#6b7280;font-weight:500;">
					<?php esc_html_e( 'Copy &amp; paste into your privacy policy', 'whoknew-signal-push-notifications' ); ?>
				</span>
			</div>
			<svg id="wkspn-privacy-chevron" width="20" height="20" viewBox="0 0 20 20" fill="none"
				style="flex-shrink:0;transition:transform .25s;transform:rotate(0deg);">
				<path d="M5 7.5L10 12.5L15 7.5" stroke="#9ca3af" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/>
			</svg>
		</button>
		<div id="wkspn-privacy-body" style="display:none;padding:0 32px 32px;border-top:1px solid #f1f5f9;">
			<p style="font-size:13px;color:#6b7280;margin:20px 0 12px;">
				<?php esc_html_e( 'Add the following paragraph to your site\'s privacy policy or terms of service. It describes what WhoKnew Signal stores, optional account linking when visitors are logged in, and how to unsubscribe.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<textarea id="wkspn-privacy-text" readonly rows="6"
				style="width:100%;padding:14px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;line-height:1.65;color:#374151;background:#f9fafb;resize:vertical;box-sizing:border-box;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;"><?php echo esc_textarea( $privacy_text ); ?></textarea>
			<div style="margin-top:10px;display:flex;align-items:center;gap:10px;">
				<button type="button" id="wkspn-privacy-copy"
					style="display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:linear-gradient(135deg,#3b82f6,#1d4ed8);color:#fff;border:none;border-radius:8px;font-size:13px;font-weight:600;cursor:pointer;">
					&#128203; <?php esc_html_e( 'Copy to Clipboard', 'whoknew-signal-push-notifications' ); ?>
				</button>
				<span id="wkspn-privacy-copy-msg" style="font-size:13px;font-weight:600;color:#059669;display:none;">
					<?php esc_html_e( 'Copied!', 'whoknew-signal-push-notifications' ); ?>
				</span>
			</div>
			<p style="font-size:12px;color:#9ca3af;margin:14px 0 0;">
				<?php esc_html_e( 'The plugin automatically registers its cookie as strictly necessary with Complianz, CookieYes, Cookiebot, and other major GDPR plugins — no additional configuration required.', 'whoknew-signal-push-notifications' ); ?>
			</p>
		</div>
	</div>

	<!-- Auto-save status (button hidden by JS once auto-save initialises) -->
	<div style="display:flex;align-items:center;gap:16px;padding:24px 0 8px 0;">
		<button type="submit" class="button button-primary button-large">
			<?php esc_html_e( 'Save Settings', 'whoknew-signal-push-notifications' ); ?>
		</button>
		<span id="wkspn_save_message" style="font-size:13px;font-weight:600;"></span>
	</div>

		</form>

		<?php if ( $is_pro ) : ?>
		<form id="wkspn-push-export-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:none;" aria-hidden="true">
			<?php wp_nonce_field( 'wkspn_export_push_subscribers' ); ?>
			<input type="hidden" name="action" value="wkspn_export_push_subscribers" />
		</form>
		<?php endif; ?>
	</div>
	<?php
}
