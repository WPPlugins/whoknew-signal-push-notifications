<?php
/**
 * Subscribers tab — view, search, filter, and manage subscribers.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Render the Subscribers tab.
 */
function wkspn_render_tab_subscribers() {
	$is_pro   = wkspn_is_pro();
	$per_page = 30;

	// -----------------------------------------------------------------------
	// Read filter/search params (GET — read-only, no nonce needed).
	// -----------------------------------------------------------------------
	// phpcs:disable WordPress.Security.NonceVerification.Recommended
	$page         = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1;
	$sub_status   = isset( $_GET['sub_status'] ) ? sanitize_key( $_GET['sub_status'] ) : 'active';
	$sub_browser  = isset( $_GET['sub_browser'] ) ? sanitize_text_field( wp_unslash( $_GET['sub_browser'] ) ) : '';
	$sub_platform = isset( $_GET['sub_platform'] ) ? sanitize_text_field( wp_unslash( $_GET['sub_platform'] ) ) : '';
	$sub_s        = isset( $_GET['sub_s'] ) ? sanitize_text_field( wp_unslash( $_GET['sub_s'] ) ) : '';
	$deleted      = isset( $_GET['deleted'] ) ? absint( $_GET['deleted'] ) : 0;
	// phpcs:enable WordPress.Security.NonceVerification.Recommended

	// Accepted status values; fall back to 'active' for anything unknown.
	if ( ! in_array( $sub_status, array( 'active', 'inactive', 'all' ), true ) ) {
		$sub_status = 'active';
	}

	$search_args = array(
		'status'   => $sub_status,
		'browser'  => $sub_browser,
		'platform' => $sub_platform,
		'text'     => $sub_s,
	);

	$offset       = ( $page - 1 ) * $per_page;
	$subscribers  = WKSPN_Subscriber::search(
		array_merge(
			$search_args,
			array(
				'limit'  => $per_page,
				'offset' => $offset,
			)
		)
	);
	$total        = WKSPN_Subscriber::count_search( $search_args );
	$total_active = WKSPN_Subscriber::count_active();
	$pages        = max( 1, (int) ceil( $total / $per_page ) );

	// URL helper — preserves all current filter params in pagination links.
	$base_url = admin_url( 'admin.php' );
	$url_args = array(
		'page'         => 'whoknew-signal-push-notifications',
		'tab'          => 'subscribers',
		'sub_status'   => $sub_status,
		'sub_browser'  => $sub_browser,
		'sub_platform' => $sub_platform,
		'sub_s'        => $sub_s,
	);

	$form_action = admin_url( 'admin-post.php' );

	$browser_icons  = array(
		'Chrome'  => '🌐',
		'Firefox' => '🦊',
		'Edge'    => '🌀',
		'Safari'  => '🧭',
		'Samsung' => '📱',
	);
	$platform_icons = array(
		'iOS'     => '📱',
		'Android' => '🤖',
		'Windows' => '🖥',
		'macOS'   => '💻',
		'Linux'   => '🐧',
	);
	?>
	<div class="wkspn-tab-subscribers">

		<?php if ( $deleted > 0 ) : ?>
		<div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:12px 18px;margin-bottom:20px;display:flex;align-items:center;gap:10px;">
			<span style="font-size:18px;">✅</span>
			<span style="font-size:14px;font-weight:600;color:#065f46;">
				<?php
				printf(
					// translators: %d: number of subscribers deleted.
					esc_html( _n( '%d subscriber deleted.', '%d subscribers deleted.', $deleted, 'whoknew-signal-push-notifications' ) ),
					absint( $deleted )
				);
				?>
			</span>
		</div>
		<?php endif; ?>

		<!-- Summary bar -->
		<div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px;margin-bottom:20px;">
			<div>
				<h2 style="font-size:22px;font-weight:700;color:#1e3a8a;margin:0 0 4px 0;display:flex;align-items:center;gap:8px;">
					<?php
					printf(
						/* translators: %s: subscriber count */
						esc_html__( '%s Active Subscribers', 'whoknew-signal-push-notifications' ),
						'<span style="color:#10b981;">' . esc_html( WKSPN_Helpers::format_count( $total_active ) ) . '</span>'
					);
					?>
				</h2>
			</div>

			<!-- Export CSV (Pro) -->
			<?php if ( $is_pro ) : ?>
			<form method="POST" action="<?php echo esc_url( $form_action ); ?>" style="margin:0;">
				<?php wp_nonce_field( 'wkspn_export_subscribers' ); ?>
				<input type="hidden" name="action"        value="wkspn_export_subscribers">
				<input type="hidden" name="sub_status"    value="<?php echo esc_attr( $sub_status ); ?>">
				<input type="hidden" name="sub_browser"   value="<?php echo esc_attr( $sub_browser ); ?>">
				<input type="hidden" name="sub_platform"  value="<?php echo esc_attr( $sub_platform ); ?>">
				<input type="hidden" name="sub_s"         value="<?php echo esc_attr( $sub_s ); ?>">
				<button type="submit"
					style="display:inline-flex;align-items:center;gap:6px;background:#10b981;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;cursor:pointer;">
					⬇️ <?php esc_html_e( 'Export CSV', 'whoknew-signal-push-notifications' ); ?>
				</button>
			</form>
			<?php else : ?>
			<span title="<?php esc_attr_e( 'Available in WhoKnew Signal Pro', 'whoknew-signal-push-notifications' ); ?>"
				style="display:inline-flex;align-items:center;gap:6px;background:#f3f4f6;color:#9ca3af;border:none;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;cursor:not-allowed;">
				⬇️ <?php esc_html_e( 'Export CSV', 'whoknew-signal-push-notifications' ); ?>
				<span style="font-size:10px;background:#e5e7eb;color:#6b7280;border-radius:4px;padding:1px 5px;"><?php esc_html_e( 'Pro', 'whoknew-signal-push-notifications' ); ?></span>
			</span>
			<?php endif; ?>
		</div>

		<!-- Search & filter bar -->
		<form id="wkspn-filter-form" method="GET" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>"
			style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-bottom:16px;">
			<input type="hidden" name="page" value="whoknew-signal">
			<input type="hidden" name="tab"  value="subscribers">
			<!-- Status is kept in a hidden field so it survives programmatic form.submit() from dropdowns -->
			<input type="hidden" name="sub_status" id="wkspn-sub-status-val" value="<?php echo esc_attr( $sub_status ); ?>">

			<!-- Text search -->
			<div style="position:relative;flex:1;min-width:200px;max-width:340px;">
				<span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:#9ca3af;font-size:14px;line-height:1;">&#128269;</span>
				<input type="text" name="sub_s" value="<?php echo esc_attr( $sub_s ); ?>"
					placeholder="<?php esc_attr_e( 'Search endpoint...', 'whoknew-signal-push-notifications' ); ?>"
					style="width:100%;padding:8px 10px 8px 32px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;">
			</div>

			<!-- Status pills — type="button" so they never accidentally submit the form; JS handles them -->
			<div style="display:flex;gap:4px;background:#f3f4f6;border-radius:10px;padding:3px;">
				<?php
				$statuses = array(
					'active'   => __( 'Active', 'whoknew-signal-push-notifications' ),
					'inactive' => __( 'Inactive', 'whoknew-signal-push-notifications' ),
					'all'      => __( 'All', 'whoknew-signal-push-notifications' ),
				);
				foreach ( $statuses as $s_key => $s_label ) :
					$is_active_pill = ( $s_key === $sub_status );
					?>
				<button type="button"
					class="wkspn-status-pill"
					data-status="<?php echo esc_attr( $s_key ); ?>"
					style="border:none;border-radius:7px;padding:5px 12px;font-size:12px;font-weight:600;cursor:pointer;transition:all .15s;
						<?php echo $is_active_pill ? 'background:#fff;color:#1e3a8a;box-shadow:0 1px 4px rgba(0,0,0,.1);' : 'background:none;color:#6b7280;'; ?>">
					<?php echo esc_html( $s_label ); ?>
				</button>
				<?php endforeach; ?>
			</div>

			<!-- Browser filter -->
			<select name="sub_browser" id="wkspn-browser-filter"
				style="padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;background:#fff;color:#374151;">
				<option value=""><?php esc_html_e( 'All browsers', 'whoknew-signal-push-notifications' ); ?></option>
				<?php
				foreach ( array( 'Chrome', 'Firefox', 'Edge', 'Safari', 'Samsung' ) as $b ) {
					printf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $b ),
						selected( $sub_browser, $b, false ),
						esc_html( $b )
					);
				}
				?>
			</select>

			<!-- Platform filter -->
			<select name="sub_platform" id="wkspn-platform-filter"
				style="padding:8px 10px;border:1px solid #d1d5db;border-radius:8px;font-size:13px;background:#fff;color:#374151;">
				<option value=""><?php esc_html_e( 'All platforms', 'whoknew-signal-push-notifications' ); ?></option>
				<?php
				foreach ( array( 'Android', 'iOS', 'Windows', 'macOS', 'Linux' ) as $p ) {
					printf(
						'<option value="%s"%s>%s</option>',
						esc_attr( $p ),
						selected( $sub_platform, $p, false ),
						esc_html( $p )
					);
				}
				?>
			</select>

			<?php if ( $sub_s || $sub_browser || $sub_platform || 'active' !== $sub_status ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal&tab=subscribers' ) ); ?>"
				style="font-size:12px;color:#9ca3af;text-decoration:none;">&#10005; <?php esc_html_e( 'Clear filters', 'whoknew-signal-push-notifications' ); ?></a>
			<?php endif; ?>
		</form>

		<!-- Subscriber table (wrapped in delete form) -->
		<form method="POST" action="<?php echo esc_url( $form_action ); ?>" id="wkspn-subscribers-form">
			<?php wp_nonce_field( 'wkspn_delete_subscribers' ); ?>
			<input type="hidden" name="action" value="wkspn_delete_subscribers">

		<div style="background:#fff;border-radius:16px;box-shadow:0 4px 16px rgba(0,0,0,.07);border:1px solid #e5e7eb;overflow:hidden;">

			<?php if ( empty( $subscribers ) ) : ?>
			<div style="padding:60px 40px;text-align:center;">
				<div style="font-size:64px;line-height:1;margin-bottom:16px;">👥</div>
				<h3 style="font-size:20px;font-weight:700;color:#6b7280;margin:0 0 8px 0;">
					<?php
					if ( $sub_s || $sub_browser || $sub_platform || 'active' !== $sub_status ) {
						esc_html_e( 'No subscribers match your filters', 'whoknew-signal-push-notifications' );
					} else {
						esc_html_e( 'No subscribers yet', 'whoknew-signal-push-notifications' );
					}
					?>
				</h3>
				<p style="font-size:14px;color:#9ca3af;margin:0;">
					<?php esc_html_e( 'Your subscribers will appear here once visitors opt in to notifications on your site.', 'whoknew-signal-push-notifications' ); ?>
				</p>
			</div>
			<?php else : ?>

			<!-- Bulk action bar -->
			<div id="wkspn-bulk-bar" style="display:none;padding:12px 16px;background:#fff8ed;border-bottom:1px solid #fed7aa;align-items:center;gap:12px;">
				<span id="wkspn-selected-count" style="font-size:14px;font-weight:600;color:#92400e;">0 selected</span>
				<button type="submit" id="wkspn-bulk-delete-btn"
					style="background:#ef4444;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:6px;"
					onclick="return confirm('<?php echo esc_js( __( 'Permanently delete selected subscribers? This cannot be undone.', 'whoknew-signal-push-notifications' ) ); ?>');">
					🗑️ <?php esc_html_e( 'Delete Selected', 'whoknew-signal-push-notifications' ); ?>
				</button>
				<button type="button" id="wkspn-deselect-btn"
					style="background:none;border:none;font-size:13px;color:#6b7280;cursor:pointer;text-decoration:underline;">
					<?php esc_html_e( 'Deselect all', 'whoknew-signal-push-notifications' ); ?>
				</button>
			</div>

			<!-- Results count -->
			<div style="padding:10px 16px;background:#f8fafc;border-bottom:1px solid #e5e7eb;font-size:13px;color:#6b7280;">
				<?php
				printf(
					/* translators: 1: result count, 2: total count */
					esc_html__( 'Showing %1$s of %2$s subscribers', 'whoknew-signal-push-notifications' ),
					'<strong>' . esc_html( number_format_i18n( min( $per_page, $total ) ) ) . '</strong>',
					'<strong>' . esc_html( number_format_i18n( $total ) ) . '</strong>'
				);
				?>
			</div>

			<table style="width:100%;border-collapse:collapse;font-size:14px;">
				<thead>
					<tr style="background:#f8fafc;border-bottom:2px solid #e5e7eb;">
						<th style="padding:14px 16px;width:40px;">
							<input type="checkbox" id="wkspn-select-all"
								title="<?php esc_attr_e( 'Select all', 'whoknew-signal-push-notifications' ); ?>"
								style="width:16px;height:16px;cursor:pointer;accent-color:#ef4444;">
						</th>
						<th style="padding:14px 12px;text-align:left;font-weight:700;color:#6b7280;">#</th>
						<th style="padding:14px 12px;text-align:left;font-weight:700;color:#6b7280;white-space:nowrap;"><?php esc_html_e( 'Browser', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="padding:14px 12px;text-align:left;font-weight:700;color:#6b7280;white-space:nowrap;"><?php esc_html_e( 'Platform', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="padding:14px 12px;text-align:left;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Endpoint', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="padding:14px 12px;text-align:center;font-weight:700;color:#6b7280;white-space:nowrap;"><?php esc_html_e( 'Status', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="padding:14px 12px;text-align:center;font-weight:700;color:#6b7280;"><?php esc_html_e( 'Fails', 'whoknew-signal-push-notifications' ); ?></th>
						<th style="padding:14px 12px;text-align:right;font-weight:700;color:#6b7280;white-space:nowrap;"><?php esc_html_e( 'Subscribed', 'whoknew-signal-push-notifications' ); ?></th>
						<?php if ( $is_pro ) : ?>
						<th style="padding:14px 12px;width:70px;"></th>
						<?php endif; ?>
						<th style="padding:14px 12px;width:48px;"></th>
					</tr>
				</thead>
				<tbody>
					<?php
					foreach ( $subscribers as $i => $sub ) :
						$browser_icon  = $browser_icons[ $sub->browser ] ?? '❓';
						$platform_icon = $platform_icons[ $sub->platform ] ?? '❓';
						$is_active_sub = ( 'active' === $sub->status );
						$fail_count    = (int) $sub->fail_count;
						?>
					<tr class="wkspn-sub-row" style="border-bottom:1px solid #f1f5f9;<?php echo 0 === $i % 2 ? '' : 'background:#fafafa;'; ?>">
						<td style="padding:12px 16px;">
							<input type="checkbox" name="wkspn_subscriber_ids[]"
								value="<?php echo esc_attr( $sub->id ); ?>"
								class="wkspn-sub-check"
								style="width:16px;height:16px;cursor:pointer;accent-color:#ef4444;">
						</td>
						<td style="padding:12px 12px;color:#9ca3af;font-size:12px;"><?php echo esc_html( $offset + $i + 1 ); ?></td>
						<td style="padding:12px 12px;color:#1f2937;">
							<?php echo esc_html( ( isset( $browser_icons[ $sub->browser ] ) ? $browser_icons[ $sub->browser ] : '?' ) . ' ' . ( ! empty( $sub->browser ) ? $sub->browser : 'Unknown' ) ); ?>
						</td>
						<td style="padding:12px 12px;color:#1f2937;">
							<?php echo esc_html( ( isset( $platform_icons[ $sub->platform ] ) ? $platform_icons[ $sub->platform ] : '?' ) . ' ' . ( ! empty( $sub->platform ) ? $sub->platform : 'Unknown' ) ); ?>
						</td>
						<td style="padding:12px 12px;color:#9ca3af;font-family:monospace;font-size:12px;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
							<span title="<?php echo esc_attr( $sub->endpoint ); ?>">
								<?php echo esc_html( substr( $sub->endpoint, 0, 55 ) . '…' ); ?>
							</span>
						</td>
						<td style="padding:12px 12px;text-align:center;">
							<span style="display:inline-block;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;
								<?php echo $is_active_sub ? 'background:#dcfce7;color:#16a34a;' : 'background:#f1f5f9;color:#94a3b8;'; ?>">
								<?php echo $is_active_sub ? esc_html__( 'Active', 'whoknew-signal-push-notifications' ) : esc_html__( 'Inactive', 'whoknew-signal-push-notifications' ); ?>
							</span>
						</td>
						<td style="padding:12px 12px;text-align:center;">
							<?php if ( $fail_count > 0 ) : ?>
							<span style="display:inline-block;min-width:22px;padding:2px 7px;border-radius:20px;font-size:11px;font-weight:700;background:#fee2e2;color:#dc2626;">
								<?php echo esc_html( $fail_count ); ?>
							</span>
							<?php else : ?>
							<span style="color:#d1d5db;font-size:12px;">—</span>
							<?php endif; ?>
						</td>
						<td style="padding:12px 12px;text-align:right;color:#9ca3af;font-size:12px;white-space:nowrap;"
							data-ts="<?php echo esc_attr( $sub->created_at ); ?>">
							<?php echo esc_html( WKSPN_Helpers::time_ago( $sub->created_at ) ); ?>
						</td>
						<?php if ( $is_pro ) : ?>
						<td style="padding:12px 8px;text-align:center;">
							<button type="button"
								class="wkspn-click-history-btn"
								data-id="<?php echo esc_attr( $sub->id ); ?>"
								title="<?php esc_attr_e( 'View click history', 'whoknew-signal-push-notifications' ); ?>"
								style="background:none;border:1px solid #d1d5db;border-radius:6px;padding:4px 8px;font-size:11px;font-weight:600;color:#6b7280;cursor:pointer;white-space:nowrap;">
								📊 <?php esc_html_e( 'Clicks', 'whoknew-signal-push-notifications' ); ?>
							</button>
						</td>
						<?php endif; ?>
						<td style="padding:12px 12px;text-align:center;">
							<button type="submit"
								name="wkspn_subscriber_ids[]"
								value="<?php echo esc_attr( $sub->id ); ?>"
								style="background:none;border:none;cursor:pointer;color:#d1d5db;font-size:18px;line-height:1;padding:4px 6px;border-radius:6px;transition:color .15s,background .15s;"
								title="<?php esc_attr_e( 'Delete subscriber', 'whoknew-signal-push-notifications' ); ?>"
								onmouseover="this.style.color='#ef4444';this.style.background='#fef2f2';"
								onmouseout="this.style.color='#d1d5db';this.style.background='none';"
								onclick="return confirm('<?php echo esc_js( __( 'Delete this subscriber? This cannot be undone.', 'whoknew-signal-push-notifications' ) ); ?>');">
								&#x2715;
							</button>
						</td>
					</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<!-- Pagination -->
				<?php if ( $pages > 1 ) : ?>
			<div style="padding:16px 20px;border-top:1px solid #f1f5f9;display:flex;align-items:center;justify-content:center;gap:6px;flex-wrap:wrap;">
					<?php
					// Show prev, up to 7 pages around current, next.
					$show_first = max( 1, $page - 3 );
					$show_last  = min( $pages, $page + 3 );
					if ( $page > 1 ) :
						$prev_args = array_merge( $url_args, array( 'paged' => $page - 1 ) );
						?>
				<a href="<?php echo esc_url( add_query_arg( $prev_args, $base_url ) ); ?>"
					style="display:inline-flex;align-items:center;justify-content:center;height:34px;padding:0 12px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;background:#f3f4f6;color:#374151;">
					‹
				</a>
				<?php endif; ?>

					<?php if ( $show_first > 1 ) : ?>
				<a href="<?php echo esc_url( add_query_arg( array_merge( $url_args, array( 'paged' => 1 ) ), $base_url ) ); ?>"
					style="display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;background:#f3f4f6;color:#374151;">
					1
				</a>
						<?php if ( $show_first > 2 ) : ?>
				<span style="color:#9ca3af;padding:0 4px;">…</span>
				<?php endif; ?>
				<?php endif; ?>

					<?php
					for ( $p = $show_first; $p <= $show_last; $p++ ) :
						$p_args = array_merge( $url_args, array( 'paged' => $p ) );
						?>
				<a href="<?php echo esc_url( add_query_arg( $p_args, $base_url ) ); ?>"
					style="display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;
						<?php echo $p === $page ? 'background:#3b82f6;color:#fff;' : 'background:#f3f4f6;color:#374151;'; ?>">
						<?php echo esc_html( $p ); ?>
				</a>
					<?php endfor; ?>

					<?php if ( $show_last < $pages ) : ?>
						<?php if ( $show_last < $pages - 1 ) : ?>
				<span style="color:#9ca3af;padding:0 4px;">…</span>
				<?php endif; ?>
				<a href="<?php echo esc_url( add_query_arg( array_merge( $url_args, array( 'paged' => $pages ) ), $base_url ) ); ?>"
					style="display:inline-flex;align-items:center;justify-content:center;min-width:34px;height:34px;padding:0 10px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;background:#f3f4f6;color:#374151;">
						<?php echo esc_html( $pages ); ?>
				</a>
				<?php endif; ?>

					<?php
					if ( $page < $pages ) :
						$next_args = array_merge( $url_args, array( 'paged' => $page + 1 ) );
						?>
				<a href="<?php echo esc_url( add_query_arg( $next_args, $base_url ) ); ?>"
					style="display:inline-flex;align-items:center;justify-content:center;height:34px;padding:0 12px;border-radius:8px;font-size:13px;font-weight:600;text-decoration:none;background:#f3f4f6;color:#374151;">
					›
				</a>
					<?php endif; ?>
			</div>
			<?php endif; ?>

			<?php endif; // End: empty subscribers check. ?>
		</div>
		</form>

	</div>

	<?php
}
