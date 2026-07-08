<?php
/**
 * Campaigns tab – history, edit/resend, and delete.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Campaigns tab.
 */
function wkspn_render_tab_campaigns() {
	$is_pro    = wkspn_is_pro();
	$per_page  = 20;
	$campaigns = WKSPN_Campaign::get_recent( 100 ); // Fetch more for client-side pagination.
	$total     = WKSPN_Campaign::count_total();

	// Build a segment name map so raw keys can be shown as pretty labels (Pro only).
	$seg_name_map = array();
	if ( $is_pro && class_exists( 'WKSPN_Segmentation' ) ) {
		foreach ( WKSPN_Segmentation::get_smart_segments() as $seg ) {
			$seg_name_map[ $seg['key'] ] = $seg['name'];
		}
	}
	$form_action = admin_url( 'admin-post.php' );
	$admin_nonce = wp_create_nonce( 'wkspn_admin_nonce' );

	// phpcs:ignore WordPress.Security.NonceVerification.Recommended
	$deleted = isset( $_GET['deleted'] ) ? absint( $_GET['deleted'] ) : 0;
	?>
	<div class="wkspn-tab-campaigns">

		<?php if ( $deleted > 0 ) : ?>
		<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
			<span style="font-size:18px;">&#9989;</span>
			<span style="font-size:14px;font-weight:600;color:#065f46;">
				<?php
				printf(
					// translators: %d: number of campaigns deleted.
					esc_html( _n( '%d campaign deleted.', '%d campaigns deleted.', $deleted, 'whoknew-signal-push-notifications' ) ),
					absint( $deleted )
				);
				?>
			</span>
		</div>
		<?php endif; ?>

		<!-- Header -->
		<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:24px;">
			<div>
				<h2 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
					<?php esc_html_e( 'Campaign History', 'whoknew-signal-push-notifications' ); ?>
				</h2>
				<p style="font-size:13px;color:#9ca3af;margin:0;">
					<?php
					// translators: %s: formatted campaign count.
					printf( esc_html__( '%s total campaigns sent', 'whoknew-signal-push-notifications' ), esc_html( WKSPN_Helpers::format_count( $total ) ) );
					?>
				</p>
			</div>
		</div>

		<!-- Delete form wraps the table -->
		<form method="POST" action="<?php echo esc_url( $form_action ); ?>" id="wkspn-campaigns-form">
			<?php wp_nonce_field( 'wkspn_delete_campaigns' ); ?>
			<input type="hidden" name="action" value="wkspn_delete_campaigns">

		<div style="background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;overflow:hidden;">

			<?php if ( empty( $campaigns ) ) : ?>
			<div style="padding:60px 40px;text-align:center;">
				<div style="font-size:64px;line-height:1;margin-bottom:16px;">&#128236;</div>
				<h3 style="font-size:20px;font-weight:700;color:#6b7280;margin:0 0 8px 0;">
					<?php esc_html_e( 'No campaigns sent yet', 'whoknew-signal-push-notifications' ); ?>
				</h3>
				<p style="font-size:14px;color:#9ca3af;margin:0 0 20px 0;">
					<?php esc_html_e( 'Manual sends from the Dashboard and auto sends when you publish a post all appear here.', 'whoknew-signal-push-notifications' ); ?>
				</p>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=dashboard' ) ); ?>" class="button button-primary">
					<?php esc_html_e( 'Go to Dashboard', 'whoknew-signal-push-notifications' ); ?>
				</a>
			</div>
			<?php else : ?>

			<!-- Bulk action bar (shown when rows are selected) -->
			<div id="wkspn-camp-bulk-bar" style="display:none;padding:12px 16px;background:#fff8ed;border-bottom:1px solid #fed7aa;align-items:center;gap:12px;">
				<span id="wkspn-camp-count" style="font-size:14px;font-weight:600;color:#92400e;">0 selected</span>
				<button type="submit"
					style="background:#ef4444;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;cursor:pointer;"
					onclick="return confirm('<?php echo esc_js( __( 'Permanently delete selected campaigns? This cannot be undone.', 'whoknew-signal-push-notifications' ) ); ?>');">
					&#128465; <?php esc_html_e( 'Delete Selected', 'whoknew-signal-push-notifications' ); ?>
				</button>
				<button type="button" id="wkspn-camp-deselect"
					style="background:none;border:none;font-size:13px;color:#6b7280;cursor:pointer;text-decoration:underline;">
					<?php esc_html_e( 'Deselect all', 'whoknew-signal-push-notifications' ); ?>
				</button>
			</div>

			<table style="width:100%;border-collapse:collapse;font-size:14px;">
				<thead>
					<tr style="background:#f8fafc;border-bottom:2px solid #e5e7eb;">
						<th style="padding:14px 16px;width:40px;">
							<input type="checkbox" id="wkspn-camp-select-all"
								style="width:16px;height:16px;cursor:pointer;accent-color:#ef4444;"
								title="<?php esc_attr_e( 'Select all', 'whoknew-signal-push-notifications' ); ?>">
						</th>
					<th style="padding:14px 16px;text-align:left;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Title', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:left;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Message', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:left;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Audience', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:center;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Sent', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:center;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Failed', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:right;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Date', 'whoknew-signal-push-notifications' ); ?></th>
					<th style="padding:14px 16px;text-align:center;font-weight:700;color:#6b7280;min-width:130px;"><?php esc_html_e( 'Actions', 'whoknew-signal-push-notifications' ); ?></th>
					</tr>
				</thead>
				<tbody>
				<?php
				foreach ( $campaigns as $i => $c ) :
					$seg_keys = ! empty( $c->segment_keys ) ? json_decode( $c->segment_keys, true ) : array();
					$seg_keys = is_array( $seg_keys ) ? $seg_keys : array();
					?>
				<tr class="wkspn-camp-row" style="border-bottom:1px solid #f1f5f9;<?php echo 0 === $i % 2 ? '' : 'background:#fafafa;'; ?>" data-campaign-id="<?php echo esc_attr( $c->id ); ?>">
					<td style="padding:12px 16px;">
						<input type="checkbox" name="wkspn_campaign_ids[]"
							value="<?php echo esc_attr( $c->id ); ?>"
							class="wkspn-camp-check"
							style="width:16px;height:16px;cursor:pointer;accent-color:#ef4444;">
					</td>
					<td style="padding:14px 16px;color:#1f2937;font-weight:600;max-width:220px;">
						<?php echo esc_html( wp_trim_words( $c->title, 8 ) ); ?>
						<?php echo wp_kses_post( WKSPN_Campaign::render_source_badge( $c->source ?? '' ) ); ?>
						<?php do_action( 'wkspn_campaign_row_badges', $c ); ?>
						<?php if ( 'sending' === $c->status ) : ?>
							<span style="display:inline-block;background:#fef3c7;color:#92400e;font-size:11px;font-weight:700;padding:2px 9px;border-radius:20px;margin-left:6px;"><?php esc_html_e( 'Sending', 'whoknew-signal-push-notifications' ); ?></span>
							<div class="wkspn-progress wkspn-progress--shimmer" style="margin-top:8px;">
								<div class="wkspn-progress__track">
									<?php
									$done   = (int) $c->sent_count + (int) $c->failed_count;
									$target = max( 1, (int) ( $c->target_count ?? 0 ) );
									$pct    = min( 100, round( ( $done / $target ) * 100 ) );
									?>
									<div class="wkspn-progress__fill" style="width:<?php echo esc_attr( $pct ); ?>%;"></div>
								</div>
							</div>
							<div style="font-size:11px;color:#6b7280;margin-top:4px;">
								<span class="wkspn-camp-live-sent"><?php echo esc_html( $c->sent_count ); ?></span> /
								<span class="wkspn-camp-live-target"><?php echo esc_html( max( 0, (int) ( $c->target_count ?? 0 ) ) ); ?></span>
								(<span class="wkspn-camp-live-pct"><?php echo esc_html( $pct ); ?>%</span>)
							</div>
						<?php endif; ?>
						<?php
						if ( $c->post_id ) :
							$post_link = get_permalink( $c->post_id );
							if ( $post_link ) :
								?>
							<a href="<?php echo esc_url( $post_link ); ?>" target="_blank" style="font-size:11px;color:#9ca3af;margin-left:4px;">↗</a>
								<?php
						endif;
endif;
						?>
					</td>
					<td style="padding:14px 16px;color:#6b7280;max-width:260px;">
						<?php echo esc_html( wp_trim_words( $c->body, 10 ) ); ?>
					</td>
					<td style="padding:14px 16px;max-width:200px;">
						<?php
						if ( ! empty( $seg_keys ) ) :
							foreach ( $seg_keys as $sk ) :
								$label = ! empty( $seg_name_map[ $sk ] ) ? $seg_name_map[ $sk ] : $sk;
								?>
							<span style="display:inline-block;background:#eff6ff;color:#1d4ed8;font-size:11px;font-weight:600;padding:2px 9px;border-radius:20px;margin:1px 2px 1px 0;white-space:nowrap;border:1px solid #bfdbfe;"><?php echo esc_html( $label ); ?></span>
						<?php endforeach; else : ?>
							<span style="color:#9ca3af;font-size:12px;font-style:italic;"><?php esc_html_e( 'All subscribers', 'whoknew-signal-push-notifications' ); ?></span>
						<?php endif; ?>
					</td>
						<td style="padding:14px 16px;text-align:center;">
							<?php if ( 'sending' === $c->status ) : ?>
							<span class="wkspn-camp-live-sent" style="background:#fef3c7;color:#92400e;font-size:13px;font-weight:700;padding:3px 10px;border-radius:20px;">
								<?php echo esc_html( $c->sent_count ); ?>
							</span>
							<?php else : ?>
							<span style="background:#d1fae5;color:#065f46;font-size:13px;font-weight:700;padding:3px 10px;border-radius:20px;">
								<?php echo esc_html( $c->sent_count ); ?>
							</span>
							<?php endif; ?>
						</td>
						<td style="padding:14px 16px;text-align:center;">
							<?php if ( $c->failed_count > 0 || 'sending' === $c->status ) : ?>
							<span class="wkspn-camp-live-failed" style="background:#fee2e2;color:#991b1b;font-size:13px;font-weight:700;padding:3px 10px;border-radius:20px;">
								<?php echo esc_html( $c->failed_count ); ?>
							</span>
							<?php else : ?>
							<span style="color:#9ca3af;font-size:13px;">—</span>
							<?php endif; ?>
						</td>
						<td style="padding:14px 16px;text-align:right;color:#9ca3af;font-size:12px;white-space:nowrap;">
							<?php echo esc_html( WKSPN_Helpers::time_ago( $c->created_at ) ); ?>
						</td>
						<td style="padding:12px 16px;text-align:center;white-space:nowrap;">
							<!-- Edit / Resend button -->
						<button type="button"
							class="wkspn-camp-edit-btn"
							data-id="<?php echo esc_attr( $c->id ); ?>"
							data-title="<?php echo esc_attr( $c->title ); ?>"
							data-body="<?php echo esc_attr( $c->body ); ?>"
							data-url="<?php echo esc_attr( $c->click_url ); ?>"
							data-icon="<?php echo esc_attr( $c->icon_url ); ?>"
							data-segment-keys="<?php echo esc_attr( $c->segment_keys ?? '' ); ?>"
								style="background:#eff6ff;color:#2563eb;border:1px solid #bfdbfe;border-radius:7px;padding:6px 12px;font-size:12px;font-weight:600;cursor:pointer;margin-right:4px;"
								onmouseover="this.style.background='#dbeafe';"
								onmouseout="this.style.background='#eff6ff';">
								<?php esc_html_e( 'Edit / Resend', 'whoknew-signal-push-notifications' ); ?>
							</button>
							<!-- Delete X -->
							<button type="submit"
								name="wkspn_campaign_ids[]"
								value="<?php echo esc_attr( $c->id ); ?>"
								style="background:none;border:none;cursor:pointer;color:#d1d5db;font-size:18px;padding:4px 6px;border-radius:6px;line-height:1;vertical-align:middle;"
								onmouseover="this.style.color='#ef4444';this.style.background='#fef2f2';"
								onmouseout="this.style.color='#d1d5db';this.style.background='none';"
								onclick="return confirm('<?php echo esc_js( __( 'Delete this campaign record? This cannot be undone.', 'whoknew-signal-push-notifications' ) ); ?>');"
								title="<?php esc_attr_e( 'Delete campaign', 'whoknew-signal-push-notifications' ); ?>">
								&#x2715;
							</button>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php endif; ?>
		</div>
		</form>

		<!-- Pro upsell -->
		<?php if ( ! $is_pro ) : ?>
		<div style="margin-top:24px;background:linear-gradient(135deg,#eff6ff 0%,#dbeafe 100%);border-radius:12px;padding:24px 28px;border:1px solid #bfdbfe;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
			<div>
				<h3 style="font-size:16px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
					&#128200; <?php esc_html_e( 'Want click-through rates, delivery tracking, and subscriber segmentation?', 'whoknew-signal-push-notifications' ); ?>
				</h3>
				<p style="font-size:13px;color:#3b82f6;margin:0;">
					<?php esc_html_e( 'Advanced analytics are available in WhoKnew Signal™ Pro.', 'whoknew-signal-push-notifications' ); ?>
				</p>
			</div>
			<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank" class="button button-primary"
				style="background:linear-gradient(135deg,#3b82f6 0%,#1d4ed8 100%);border:none;font-weight:700;white-space:nowrap;">
				<?php esc_html_e( 'Upgrade to Pro', 'whoknew-signal-push-notifications' ); ?>
			</a>
		</div>
		<?php endif; ?>

	</div>

	<!-- =====================================================================
		Edit / Resend Modal
		===================================================================== -->
	<div id="wkspn-camp-modal-overlay"
		style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.55);z-index:99999;align-items:center;justify-content:center;">
		<div style="background:#fff;border-radius:20px;box-shadow:0 24px 80px rgba(0,0,0,.25);width:100%;max-width:560px;margin:20px;overflow:hidden;animation:wkspnFadeUp .2s ease;">

			<!-- Modal header -->
			<div style="background:linear-gradient(135deg,#1e3a8a 0%,#2563eb 100%);padding:20px 24px;display:flex;align-items:center;justify-content:space-between;">
				<h3 style="color:#fff;font-size:18px;font-weight:700;margin:0;display:flex;align-items:center;gap:8px;"><?php esc_html_e( 'Edit & Resend Campaign', 'whoknew-signal-push-notifications' ); ?></h3>
				<button type="button" id="wkspn-camp-modal-close"
					style="background:rgba(255,255,255,.15);border:none;color:#fff;font-size:20px;width:32px;height:32px;border-radius:8px;cursor:pointer;line-height:1;">
					&times;
				</button>
			</div>

		<!-- Modal body -->
		<div style="padding:24px;">
			<p style="font-size:13px;color:#6b7280;margin:0 0 12px 0;">
				<?php esc_html_e( 'Edit the details below if needed, then click Send. A new campaign record will be created.', 'whoknew-signal-push-notifications' ); ?>
			</p>
			<!-- Audience strip (populated by JS when modal opens) -->
			<div id="wkspn-camp-modal-audience" style="display:flex;align-items:center;gap:8px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:8px 14px;margin-bottom:16px;font-size:13px;">
				<span style="color:#6b7280;font-weight:600;white-space:nowrap;">🎯 <?php esc_html_e( 'Audience:', 'whoknew-signal-push-notifications' ); ?></span>
				<span id="wkspn-camp-modal-audience-chips"></span>
			</div>

				<div style="margin-bottom:16px;">
					<label for="wkspn-camp-edit-title" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Notification Title', 'whoknew-signal-push-notifications' ); ?> <span style="color:#ef4444;">*</span>
					</label>
					<input type="text" id="wkspn-camp-edit-title" maxlength="200"
						style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:10px;font-size:14px;box-sizing:border-box;">
				</div>

				<div style="margin-bottom:16px;">
					<label for="wkspn-camp-edit-body" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
						<?php esc_html_e( 'Message Body', 'whoknew-signal-push-notifications' ); ?>
					</label>
					<textarea id="wkspn-camp-edit-body" rows="3" maxlength="500"
						style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:10px;font-size:14px;resize:vertical;box-sizing:border-box;"></textarea>
				</div>

				<div style="display:flex;gap:12px;margin-bottom:16px;">
					<div style="flex:1;">
						<label for="wkspn-camp-edit-url" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Click URL', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<input type="url" id="wkspn-camp-edit-url" placeholder="<?php echo esc_attr( home_url() ); ?>"
							style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:10px;font-size:13px;box-sizing:border-box;">
					</div>
					<div style="flex:1;">
						<label for="wkspn-camp-edit-icon" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">
							<?php esc_html_e( 'Icon URL', 'whoknew-signal-push-notifications' ); ?>
						</label>
						<input type="url" id="wkspn-camp-edit-icon"
							placeholder="<?php esc_attr_e( 'https://...', 'whoknew-signal-push-notifications' ); ?>"
							style="width:100%;padding:10px 14px;border:1px solid #d1d5db;border-radius:10px;font-size:13px;box-sizing:border-box;">
					</div>
				</div>

				<?php do_action( 'wkspn_campaign_resend_delivery_fields' ); ?>

				<!-- Status message -->
				<div id="wkspn-camp-modal-status" style="display:none;padding:10px 14px;border-radius:8px;font-size:13px;font-weight:600;margin-bottom:16px;"></div>

				<!-- Buttons -->
				<div style="display:flex;gap:10px;justify-content:flex-end;">
					<button type="button" id="wkspn-camp-modal-cancel"
						style="background:#f3f4f6;color:#374151;border:none;border-radius:10px;padding:10px 20px;font-size:14px;font-weight:600;cursor:pointer;">
						<?php esc_html_e( 'Cancel', 'whoknew-signal-push-notifications' ); ?>
					</button>
					<button type="button" id="wkspn-camp-modal-send"
						style="background:linear-gradient(135deg,#10b981 0%,#059669 100%);color:#fff;border:none;border-radius:10px;padding:10px 24px;font-size:14px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:8px;">
						<span id="wkspn-camp-send-label">&#128276; <?php esc_html_e( 'Send to All Subscribers', 'whoknew-signal-push-notifications' ); ?></span>
						<span id="wkspn-camp-send-spinner" style="display:none;"><?php echo "\u{23F3}"; ?> <?php esc_html_e( 'Sending…', 'whoknew-signal-push-notifications' ); ?></span>
					</button>
				</div>
			</div>
		</div>
	</div>

	<?php
}
