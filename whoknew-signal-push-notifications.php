<?php
/**
 * Plugin Name: WhoKnew Signal - Self-Hosted Web Push Notifications & PWA
 * Description: Unlimited subscribers included free. Self-hosted web push and PWA for WordPress (iOS, Android, Chrome, Safari). No SaaS, no Firebase account, no subscriber cap. Pro adds install buttons, background sends, rich images, WooCommerce, and analytics.
 * Version: 2.0.5
 * Author: WhoKnew
 * Author URI: https://whoknew.io
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain: whoknew-signal-push-notifications
 * Requires at least: 5.8
 * Tested up to: 7.1
 * Requires PHP: 7.4
 *
 * Copyright (c) 2026 WhoKnew™
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * "WhoKnew" and "WhoKnew Signal" are trademarks of WhoKnew and may not
 * be used to identify derivative works without written permission.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'WKSPN_VERSION', '2.0.5' );
define( 'WKSPN_PLUGIN_FILE', __FILE__ );
define( 'WKSPN_PATH', plugin_dir_path( __FILE__ ) );
define( 'WKSPN_URL', plugin_dir_url( __FILE__ ) );

if ( ! function_exists( 'wkspn_asset_version' ) ) {
	/**
	 * Cache-bust enqueued CSS/JS when files change (no plugin version bump required).
	 *
	 * @param string $relative_path Path under the plugin root, e.g. assets/js/admin.js.
	 * @return string
	 */
	function wkspn_asset_version( $relative_path ) {
		$relative_path = ltrim( $relative_path, '/' );
		$file          = WKSPN_PATH . $relative_path;
		if ( is_readable( $file ) ) {
			return WKSPN_VERSION . '.' . (string) filemtime( $file );
		}
		return WKSPN_VERSION;
	}
}

define( 'WKSPN_PHP_MIN', '7.4' );
define( 'WKSPN_WP_MIN', '5.8' );
define( 'WKSPN_DB_VERSION', '1.4' );

/** Subtitle for admin header (SEO-friendly). */
define( 'WKSPN_TAGLINE', 'WEB PUSH NOTIFICATIONS & PWA' );

/**
 * Check if the Pro plugin is installed (regardless of license status).
 * Used for UI display only — badge, tab visibility, upsell copy.
 * Does NOT indicate that Pro features are unlocked.
 */
if ( ! function_exists( 'wkspn_pro_installed' ) ) {
	/**
	 * Check if the Pro plugin is installed (regardless of license status).
	 *
	 * Used for UI display only -- badge, tab visibility, upsell copy.
	 * Does NOT indicate that Pro features are unlocked.
	 *
	 * @return bool
	 */
	function wkspn_pro_installed() {
		return defined( 'WKSPN_PRO_VERSION' );
	}
}

/**
 * Check if Pro features are actually unlocked (plugin installed + valid license).
 * The Pro plugin hooks 'wkspn_is_pro' via __return_true only after license validation.
 * Use only for admin UI (tabs, upsells) -- not to gate functionality in this plugin.
 */
if ( ! function_exists( 'wkspn_is_pro' ) ) {
	/**
	 * Check if Pro features are actually unlocked (plugin installed + valid license).
	 *
	 * @return bool
	 */
	function wkspn_is_pro() {
		return (bool) apply_filters( 'wkspn_is_pro', false );
	}
}

/**
 * Register plugin in the shared WhoKnew suite admin menu.
 *
 * The whoknew_suite_plugins hook is the shared integration hook used across all WhoKnew
 * suite plugins (Shield, Signal, etc.). Renaming would break cross-plugin menu
 * registration; same pattern is used in plugins already approved on WordPress.org.
 */
add_filter( 'whoknew_suite_plugins', 'wkspn_register_in_suite' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- shared WhoKnew suite hook.
/**
 * Register Signal in the shared WhoKnew suite admin menu.
 *
 * @param array $plugins Registered suite plugins.
 * @return array
 */
function wkspn_register_in_suite( $plugins ) {
	$plugins['whoknew-signal'] = array(
		'name'         => 'WhoKnew Signal',
		'display_name' => 'WhoKnew Signal™',
		'callback'     => 'WKSPN_Admin_Menu_Proxy',
		'icon'         => WKSPN_URL . 'assets/images/whoknew_banner_signal.png',
	);
	return $plugins;
}

/**
 * Load the shared WhoKnew suite menu when no other plugin in the suite has
 * already registered it (i.e. Signal-only install).
 */
if ( ! class_exists( 'WhoKnew_For_Woo_Menu' ) ) {
	require_once WKSPN_PATH . 'whoknew-menu.php';
}

/**
 * Self-healing rewrite rule check.
 * If the wkspn-sw.js rewrite rule is missing (e.g. after a file-replace upgrade
 * rather than a proper deactivate/reactivate), re-register and flush automatically.
 * Runs once per version bump, costs nothing on subsequent requests.
 */

// Action Scheduler is bundled with WhoKnew Signal Pro (for background batch sending).
// When only the free plugin is active, campaigns are sent synchronously.

// Core includes.
require_once WKSPN_PATH . 'includes/class-wkspn-helpers.php';
require_once WKSPN_PATH . 'includes/class-wkspn-settings.php';
require_once WKSPN_PATH . 'includes/class-wkspn-vapid.php';
require_once WKSPN_PATH . 'includes/class-wkspn-subscriber.php';
require_once WKSPN_PATH . 'includes/class-wkspn-campaign.php';
require_once WKSPN_PATH . 'includes/class-wkspn-push-sender.php';
require_once WKSPN_PATH . 'includes/class-wkspn-send-queue.php';
require_once WKSPN_PATH . 'includes/class-wkspn-service-worker.php';
require_once WKSPN_PATH . 'includes/class-wkspn-pwa.php';
require_once WKSPN_PATH . 'includes/class-wkspn-free-upsells.php';
require_once WKSPN_PATH . 'includes/class-wkspn-gdpr-compat.php';
require_once WKSPN_PATH . 'includes/admin/class-wkspn-admin.php';
require_once WKSPN_PATH . 'includes/admin-notices.php';

/**
 * Suppress the default WordPress "Settings saved." banner on our admin pages
 * and use the inline save message instead.
 */
add_action( 'admin_notices', 'wkspn_suppress_settings_notice', 1 );
/**
 * Suppress the default WordPress "Settings saved." banner on Signal admin pages.
 *
 * Uses the inline save confirmation instead.
 */
function wkspn_suppress_settings_notice() {
	$screen = get_current_screen();
	if ( ! $screen || strpos( $screen->id, 'whoknew-signal' ) === false ) {
		return;
	}
	if ( get_transient( 'wkspn_settings_saved' ) ) {
		delete_transient( 'wkspn_settings_saved' );
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}
}

/**
 * Warn about conflicting push notification plugins.
 * Shown on Plugins page whenever a known competitor is active.
 */
add_action( 'admin_notices', 'wkspn_check_competitor_plugins' );
/**
 * Warn about conflicting push notification plugins on the Plugins screen.
 */
function wkspn_check_competitor_plugins() {
	$screen = get_current_screen();
	if ( ! $screen || ! in_array( $screen->id, array( 'plugins', 'plugins-network' ), true ) ) {
		return;
	}

	$competitors = array(
		'push-notification/push-notification.php'          => 'Push Notifications for WP',
		'onesignal-free-web-push-notifications/onesignal.php' => 'OneSignal™ Web Push Notifications',
		'web-push-notifications/web-push.php'              => 'Web Push Notifications',
		'gravitec-net-web-push-notifications/gravitec.php' => 'Gravitec.net™ Web Push Notifications',
	);

	$active = array();
	foreach ( $competitors as $file => $name ) {
		if ( is_plugin_active( $file ) ) {
			$active[] = $name;
		}
	}

	if ( empty( $active ) ) {
		return;
	}
	?>
	<div class="notice notice-warning is-dismissible">
		<p>
			<strong>Warning: Push notification conflict</strong> — WhoKnew Signal™ and
			<strong><?php echo esc_html( implode( ', ', $active ) ); ?></strong> are both active.
			Running two push plugins can result in duplicate subscription prompts and conflicting
			service workers. Please deactivate one.
		</p>
		<p>
			<a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>" class="button button-secondary">
				Manage Plugins
			</a>
			&nbsp;
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=whoknew-signal' ) ); ?>" class="button">
				Signal Settings
			</a>
		</p>
	</div>
	<?php
}

/**
 * Activation hook — runs only in the main plugin file scope.
 */
register_activation_hook( __FILE__, 'wkspn_activate' );
/**
 * Plugin activation: check requirements, set defaults, create DB tables.
 */
function wkspn_activate() {
	// PHP version check — deactivate and show a styled admin notice (no harsh wp_die).
	if ( version_compare( PHP_VERSION, WKSPN_PHP_MIN, '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p>';
				echo esc_html(
					sprintf(
						/* translators: 1: required PHP version, 2: current PHP version */
						__( 'WhoKnew Signal™ requires PHP %1$s or higher. You are running %2$s. Please upgrade PHP or contact your hosting provider.', 'whoknew-signal-push-notifications' ),
						WKSPN_PHP_MIN,
						PHP_VERSION
					)
				);
				echo '</p></div>';
			}
		);
		return;
	}

	// WordPress version check.
	if ( version_compare( get_bloginfo( 'version' ), WKSPN_WP_MIN, '<' ) ) {
		deactivate_plugins( plugin_basename( __FILE__ ) );
		add_action(
			'admin_notices',
			function () {
				echo '<div class="notice notice-error"><p>';
				echo esc_html(
					sprintf(
						/* translators: 1: required WP version, 2: current WP version */
						__( 'WhoKnew Signal™ requires WordPress %1$s or higher. You are running %2$s. Please update WordPress.', 'whoknew-signal-push-notifications' ),
						WKSPN_WP_MIN,
						get_bloginfo( 'version' )
					)
				);
				echo '</p></div>';
			}
		);
		return;
	}

	// Merge defaults into any existing settings.
	$defaults = WKSPN_Settings::get_defaults();
	$existing = get_option( 'wkspn_settings', array() );
	if ( empty( $existing ) ) {
		add_option( 'wkspn_settings', $defaults );
	} else {
		update_option( 'wkspn_settings', array_merge( $defaults, $existing ) );
	}

	update_option( 'wkspn_version', WKSPN_VERSION );

	if ( ! get_option( 'wkspn_activation_date' ) ) {
		add_option( 'wkspn_activation_date', time() );
	}

	// Generate VAPID keys if not already present.
	WKSPN_Vapid::maybe_generate_keys();

	// Create custom database tables.
	WKSPN_Subscriber::create_table();
	WKSPN_Campaign::create_table();
}

/**
 * Deactivation hook — no data deletion.
 */
register_deactivation_hook( __FILE__, 'wkspn_deactivate' );
/**
 * Plugin deactivation -- no data deletion, no rewrite flush needed.
 */
function wkspn_deactivate() {
	// Service worker is served via query string, so no rewrite rules to flush.
}

// Register strictly-necessary cookies/localStorage with major GDPR consent plugins.
add_action( 'init', array( 'WKSPN_GDPR_Compat', 'init' ), 1 );

/**
 * Ensure DB tables exist on every admin load (safe for updates that skip activation hook).
 */
add_action( 'admin_init', 'wkspn_maybe_upgrade_db' );
/**
 * Ensure DB tables and columns exist on every admin load.
 *
 * Safe for updates that bypass the activation hook (e.g. file-replace deploys).
 * Uses dbDelta() via create_table() so WordPress handles any missing columns
 * automatically -- no direct ALTER TABLE calls required.
 */
function wkspn_maybe_upgrade_db() {
	if ( get_option( 'wkspn_db_version' ) !== WKSPN_DB_VERSION ) {
		// dbDelta() inside create_table() detects and adds any missing columns.
		WKSPN_Subscriber::create_table();
		WKSPN_Campaign::create_table();
		update_option( 'wkspn_db_version', WKSPN_DB_VERSION );
	}

	// Self-heal: generate VAPID keys if they were lost (e.g. reinstall without reactivation).
	$settings = WKSPN_Settings::get();
	if ( empty( $settings['vapid_public_key'] ) ) {
		if ( ! WKSPN_Helpers::has_openssl_ec() ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p><strong>WhoKnew Signal:</strong> '
					. esc_html__( 'VAPID key generation failed -- your server\'s PHP OpenSSL extension does not support EC (prime256v1) curves. Web push notifications will not work until this is resolved. Contact your hosting provider to enable EC curve support in OpenSSL.', 'whoknew-signal-push-notifications' )
					. '</p></div>';
				}
			);
		} else {
			WKSPN_Vapid::generate_and_store();
		}
	}
}

/**
 * Add Settings and Go Pro links to the plugin row.
 */
add_filter(
	'plugin_action_links_' . plugin_basename( __FILE__ ),
	function ( $links ) {
		$settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=whoknew-signal' ) ) . '">'
			. esc_html__( 'Settings', 'whoknew-signal-push-notifications' ) . '</a>';

		if ( ! wkspn_is_pro() ) {
			$pro_link = '<a href="https://whoknew.io/plugin/whoknew-signal/" target="_blank" style="color:#dc2626;font-weight:700;">'
				. esc_html__( 'Go Pro!', 'whoknew-signal-push-notifications' ) . '</a>';
			$links[]  = $pro_link;
		}

		array_unshift( $links, $settings_link );
		return $links;
	}
);

/**
 * AJAX: Regenerate VAPID keys (admin-only, destructive).
 */
add_action( 'wp_ajax_wkspn_regenerate_vapid', 'wkspn_ajax_regenerate_vapid' );
/**
 * AJAX: Regenerate VAPID keys (admin-only, destructive).
 */
function wkspn_ajax_regenerate_vapid() {
	check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
	}

	if ( ! WKSPN_Helpers::has_openssl_ec() ) {
		wp_send_json_error( __( 'Your server\'s PHP OpenSSL extension does not support EC (prime256v1) curves. Contact your hosting provider to enable EC curve support.', 'whoknew-signal-push-notifications' ) );
	}

	$result = WKSPN_Vapid::generate_and_store();

	if ( $result ) {
		wp_send_json_success( array( 'message' => __( 'VAPID keys regenerated.', 'whoknew-signal-push-notifications' ) ) );
	} else {
		wp_send_json_error( __( 'Key generation failed. Check your server PHP error log for details.', 'whoknew-signal-push-notifications' ) );
	}
}

/**
 * AJAX: Export VAPID keys as a JSON backup (admin-only).
 */
add_action( 'wp_ajax_wkspn_export_vapid', 'wkspn_ajax_export_vapid' );
/**
 * AJAX: Export VAPID keys as a JSON backup (admin-only).
 */
function wkspn_ajax_export_vapid() {
	check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
	}

	$settings = WKSPN_Settings::get();

	if ( empty( $settings['vapid_public_key'] ) || empty( $settings['vapid_private_key_pem'] ) ) {
		wp_send_json_error( __( 'No VAPID keys found to export.', 'whoknew-signal-push-notifications' ) );
	}

	$host     = wp_parse_url( home_url(), PHP_URL_HOST );
	$filename = 'vapid-backup-' . sanitize_file_name( $host ) . '-' . gmdate( 'Y-m-d' ) . '.json';

	wp_send_json_success(
		array(
			'backup'   => array(
				'wkspn_backup'          => true,
				'version'               => '1',
				'site'                  => $host,
				'exported_at'           => gmdate( 'Y-m-d\TH:i:s\Z' ),
				'vapid_public_key'      => $settings['vapid_public_key'],
				'vapid_private_key_pem' => $settings['vapid_private_key_pem'],
				'vapid_subject'         => $settings['vapid_subject'] ?? '',
			),
			'filename' => $filename,
		)
	);
}

/**
 * AJAX: Import (restore) VAPID keys from a JSON backup (admin-only).
 */
add_action( 'wp_ajax_wkspn_import_vapid', 'wkspn_ajax_import_vapid' );
/**
 * AJAX: Import (restore) VAPID keys from a JSON backup (admin-only).
 */
function wkspn_ajax_import_vapid() {
	check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );

	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
	}

	$raw  = isset( $_POST['backup_json'] ) ? sanitize_textarea_field( wp_unslash( $_POST['backup_json'] ) ) : '';
	$data = json_decode( $raw, true );

	if ( ! is_array( $data ) || empty( $data['wkspn_backup'] ) ) {
		wp_send_json_error( __( 'Invalid backup file. Please use a backup exported from WhoKnew Signal.', 'whoknew-signal-push-notifications' ) );
	}

	$pub = isset( $data['vapid_public_key'] ) ? trim( $data['vapid_public_key'] ) : '';
	$pem = isset( $data['vapid_private_key_pem'] ) ? trim( $data['vapid_private_key_pem'] ) : '';

	if ( empty( $pub ) || empty( $pem ) ) {
		wp_send_json_error( __( 'Backup is missing required key fields (vapid_public_key or vapid_private_key_pem).', 'whoknew-signal-push-notifications' ) );
	}

	if ( ! preg_match( '/^[A-Za-z0-9_\-]{10,}$/', $pub ) ) {
		wp_send_json_error( __( 'Invalid public key format in backup.', 'whoknew-signal-push-notifications' ) );
	}

	if ( false === strpos( $pem, '-----BEGIN' ) ) {
		wp_send_json_error( __( 'Invalid private key format in backup — expected a PEM-encoded key.', 'whoknew-signal-push-notifications' ) );
	}

	$settings                          = WKSPN_Settings::get();
	$settings['vapid_public_key']      = sanitize_text_field( $pub );
	$settings['vapid_private_key_pem'] = $pem;
	if ( ! empty( $data['vapid_subject'] ) ) {
		$settings['vapid_subject'] = sanitize_text_field( $data['vapid_subject'] );
	}

	update_option( WKSPN_Settings::OPTION_NAME, $settings );

	wp_send_json_success(
		array(
			'message'            => __( 'VAPID keys restored successfully. Existing subscribers will continue working normally.', 'whoknew-signal-push-notifications' ),
			'public_key_preview' => substr( $pub, 0, 52 ) . '…',
		)
	);
}

/**
 * AJAX: Dismiss the iOS platform note card permanently for the current user.
 */
add_action( 'wp_ajax_wkspn_dismiss_ios_note', 'wkspn_ajax_dismiss_ios_note' );
/**
 * AJAX: Dismiss the iOS platform note card permanently for the current user.
 */
function wkspn_ajax_dismiss_ios_note() {
	check_ajax_referer( 'wkspn_admin_nonce', 'nonce' );
	update_user_meta( get_current_user_id(), 'wkspn_ios_note_dismissed', true );
	wp_send_json_success();
}

do_action( 'wkspn_loaded' );
