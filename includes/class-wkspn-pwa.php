<?php
/**
 * Web App Manifest (PWA) -- serves manifest.json via query string,
 * injects <head> tags for Add to Home Screen / iOS PWA, and saves settings.
 *
 * Manifest URL: /?wkspn_manifest=1  (same pattern as the service worker)
 * No rewrite rules needed -- works on every host.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Web App Manifest (PWA) manager.
 *
 * Serves manifest.json via query string, injects head tags for Add to Home Screen
 * and iOS PWA, and handles settings save via AJAX.
 */
class WKSPN_PWA {

	/**
	 * WordPress option key for PWA settings.
	 */
	const OPTION_NAME = 'wkspn_pwa_settings';

	/**
	 * Constructor -- registers hooks.
	 */
	public function __construct() {
		// Priority 1 -- fires before canonical redirects / template routing.
		add_action( 'init', array( $this, 'maybe_serve_manifest' ), 1 );
		add_action( 'wp_head', array( $this, 'output_head_tags' ), 1 );
		add_action( 'wp_ajax_wkspn_save_pwa_settings', array( $this, 'ajax_save' ) );
	}

	// -------------------------------------------------------------------------
	// Settings
	// -------------------------------------------------------------------------

	/**
	 * Return default PWA settings, filterable by Pro add-ons.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$defaults = array(
			'pwa_enabled'                    => 0,
			'app_name'                       => get_bloginfo( 'name' ),
			'app_short_name'                 => mb_substr( get_bloginfo( 'name' ), 0, 12 ),
			'app_description'                => get_bloginfo( 'description' ),
			'app_icon_url'                   => '',
			'maskable_icon_url'              => '',
			'splash_icon_url'                => '',
			'splash_maskable_icon_url'       => '',
			'monochrome_icon_url'            => '',
			'start_page_id'                  => 0,
			'theme_color'                    => '#1e3a8a',
			'bg_color'                       => '#ffffff',
			'display_mode'                   => 'standalone',
			'orientation'                    => 'any',

			// Offline caching.
			'offline_cache_enabled'          => 0,
			'offline_page_id'                => 0,

			// Offline banner.
			'offline_banner_enabled'         => 1,
			'offline_banner_text'            => 'You are currently offline. Showing cached content.',
			'offline_banner_bg_color'        => '#1e293b',
			'offline_banner_text_color'      => '#ffffff',
			'offline_banner_position'        => 'top',

			// Install shortcode defaults.
			'install_btn_style'              => 'auto',
			'install_contrast'               => 'auto',
			'install_btn_layout'             => 'auto',
			'install_btn_align'              => 'center',
			'install_display_mode'           => 'smart',
			'install_already_installed_text' => __( "You're already using the app!", 'whoknew-signal-push-notifications' ),
			'install_btn_ios_label'          => __( 'Add to iPhone', 'whoknew-signal-push-notifications' ),
			'install_btn_android_label'      => __( 'Add to Android', 'whoknew-signal-push-notifications' ),
			'install_desktop_behavior'       => 'hidden',
			'install_desktop_message'        => __( 'Open this page on your phone to install the app.', 'whoknew-signal-push-notifications' ),
			'install_page_url'               => '',
			'install_preflight'              => 0,
			'install_preflight_text'         => __( '4 taps - about 30 seconds - No App Store', 'whoknew-signal-push-notifications' ),
			'install_coach_position'         => 'bottom',
		);

		/**
		 * Allows Pro (or other add-ons) to merge their own PWA defaults.
		 *
		 * @param array $defaults
		 */
		return apply_filters( 'wkspn_pwa_defaults', $defaults );
	}

	/**
	 * Return saved PWA settings merged with defaults.
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = (array) get_option( self::OPTION_NAME, array() );
		$defaults = self::get_defaults();
		return array_merge( $defaults, $saved );
	}

	// -------------------------------------------------------------------------
	// Serve manifest.json
	// -------------------------------------------------------------------------

	/**
	 * Serve manifest.json when the wkspn_manifest query parameter is present.
	 */
	public function maybe_serve_manifest() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['wkspn_manifest'] ) ) {
			return;
		}

		$settings = self::get();

		if ( empty( $settings['pwa_enabled'] ) ) {
			status_header( 404 );
			exit;
		}

		header( 'Content-Type: application/manifest+json; charset=utf-8' );
		header( 'Cache-Control: public, max-age=3600' );
		header( 'X-Content-Type-Options: nosniff' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo wp_json_encode( self::build_manifest( $settings ), JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT );
		exit;
	}

	/**
	 * Normalize an icon URL to the current site scheme (http or https).
	 *
	 * Stored URLs may have been saved when the site ran on http://.
	 * set_url_scheme() corrects the scheme without altering the path.
	 *
	 * @param string $url Stored icon URL.
	 * @return string URL with corrected scheme.
	 */
	private static function normalize_icon_url( $url ) {
		if ( empty( $url ) ) {
			return $url;
		}
		return set_url_scheme( $url );
	}

	/**
	 * Build the manifest array from saved settings.
	 *
	 * @param array $settings Saved PWA settings.
	 * @return array
	 */
	public static function build_manifest( $settings ) {
		// Normalize stored icon URLs to the current site scheme so manifest
		// icons always match the page protocol (prevents mixed-content blocks).
		$icon_keys = array(
			'app_icon_url',
			'maskable_icon_url',
			'splash_icon_url',
			'splash_maskable_icon_url',
			'monochrome_icon_url',
		);
		foreach ( $icon_keys as $key ) {
			if ( ! empty( $settings[ $key ] ) ) {
				$settings[ $key ] = self::normalize_icon_url( $settings[ $key ] );
			}
		}

		$start_url = '/';
		if ( ! empty( $settings['start_page_id'] ) ) {
			$permalink = get_permalink( (int) $settings['start_page_id'] );
			if ( $permalink ) {
				$start_url = wp_make_link_relative( $permalink );
			}
		}

		$manifest = array(
			'id'               => '/',
			'scope'            => '/',
			'start_url'        => $start_url,
			'name'             => ! empty( $settings['app_name'] ) ? $settings['app_name'] : get_bloginfo( 'name' ),
			'short_name'       => ! empty( $settings['app_short_name'] ) ? $settings['app_short_name'] : mb_substr( get_bloginfo( 'name' ), 0, 12 ),
			'description'      => ! empty( $settings['app_description'] ) ? $settings['app_description'] : get_bloginfo( 'description' ),
			'theme_color'      => ! empty( $settings['theme_color'] ) ? $settings['theme_color'] : '#1e3a8a',
			'background_color' => ! empty( $settings['bg_color'] ) ? $settings['bg_color'] : '#ffffff',
			'display'          => ! empty( $settings['display_mode'] ) ? $settings['display_mode'] : 'standalone',
			'orientation'      => ! empty( $settings['orientation'] ) ? $settings['orientation'] : 'any',
			'lang'             => get_locale(),
		);

		$icons = array();

		if ( ! empty( $settings['app_icon_url'] ) ) {
			$icons[] = array(
				'src'     => $settings['app_icon_url'],
				'sizes'   => '192x192',
				'type'    => 'image/png',
				'purpose' => 'any',
			);
		}

		if ( ! empty( $settings['maskable_icon_url'] ) ) {
			$icons[] = array(
				'src'     => $settings['maskable_icon_url'],
				'sizes'   => '192x192',
				'type'    => 'image/png',
				'purpose' => 'maskable',
			);
		}

		if ( ! empty( $settings['splash_icon_url'] ) ) {
			$icons[] = array(
				'src'     => $settings['splash_icon_url'],
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'any',
			);
		}

		if ( ! empty( $settings['splash_maskable_icon_url'] ) ) {
			$icons[] = array(
				'src'     => $settings['splash_maskable_icon_url'],
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'maskable',
			);
		}

		if ( ! empty( $settings['monochrome_icon_url'] ) ) {
			$icons[] = array(
				'src'     => $settings['monochrome_icon_url'],
				'sizes'   => '512x512',
				'type'    => 'image/png',
				'purpose' => 'monochrome',
			);
		}

		if ( ! empty( $icons ) ) {
			$manifest['icons'] = $icons;
		}

		/**
		 * Filters the Web App Manifest array before it is JSON-encoded and served.
		 * Pro add-ons (shortcuts, screenshots, related_applications, etc.) hook here.
		 *
		 * @param array $manifest
		 * @param array $settings
		 */
		return apply_filters( 'wkspn_manifest', $manifest, $settings );
	}

	// -------------------------------------------------------------------------
	// wp_head output
	// -------------------------------------------------------------------------

	/**
	 * Output PWA-related meta and link tags in wp_head.
	 */
	public function output_head_tags() {
		$settings = self::get();

		if ( empty( $settings['pwa_enabled'] ) ) {
			return;
		}

		$manifest_url = esc_url( home_url( '/?wkspn_manifest=1' ) );
		$raw_color    = sanitize_hex_color( $settings['theme_color'] );
		$theme_color  = esc_attr( ! empty( $raw_color ) ? $raw_color : '#1e3a8a' );
		$raw_name     = ! empty( $settings['app_name'] ) ? $settings['app_name'] : get_bloginfo( 'name' );
		$app_name     = esc_attr( $raw_name );
		// iOS uses apple-touch-icon, not manifest icons. Prefer the maskable
		// icon (solid background, safe-zone padding) so it looks correct when
		// iOS applies its rounded-corner crop.
		$icon_url = '';
		if ( ! empty( $settings['maskable_icon_url'] ) ) {
			$icon_url = esc_url( self::normalize_icon_url( $settings['maskable_icon_url'] ) );
		} elseif ( ! empty( $settings['app_icon_url'] ) ) {
			$icon_url = esc_url( self::normalize_icon_url( $settings['app_icon_url'] ) );
		}

		echo "\n<!-- WhoKnew Signal: Web App -->\n";
		printf( '<link rel="manifest" href="%s">' . "\n", esc_url( $manifest_url ) );
		printf( '<meta name="theme-color" content="%s">' . "\n", esc_attr( $theme_color ) );
		echo '<meta name="mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="apple-mobile-web-app-capable" content="yes">' . "\n";
		echo '<meta name="apple-mobile-web-app-status-bar-style" content="default">' . "\n";
		printf( '<meta name="apple-mobile-web-app-title" content="%s">' . "\n", esc_attr( $app_name ) );
		if ( $icon_url ) {
			printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( $icon_url ) );
		}
		echo "<!-- /WhoKnew Signal -->\n\n";
	}

	// -------------------------------------------------------------------------
	// AJAX save
	// -------------------------------------------------------------------------

	/**
	 * AJAX handler for saving PWA settings.
	 */
	public function ajax_save() {
		check_ajax_referer( 'wkspn_save_settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		// Each field inside $input is individually sanitized below before use.
		$raw_input = isset( $_POST['wkspn_pwa'] ) ? wp_unslash( $_POST['wkspn_pwa'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$input     = is_array( $raw_input ) ? $raw_input : array();

		$pwa_defaults = self::get_defaults();
		$saved        = (array) get_option( self::OPTION_NAME, array() );

		// The form only posts fields it renders (unchecked checkboxes are sent as 0 by
		// the auto-saver), so keep stored values for fields that are not on the page.
		$input = array_merge( $saved, $input );

		$valid_display = array( 'standalone', 'fullscreen', 'minimal-ui', 'browser' );
		$valid_orient  = array( 'any', 'portrait', 'landscape' );

		$valid_banner_positions = array( 'top', 'bottom', 'inline', 'toast' );

		$theme_color_raw = sanitize_hex_color( isset( $input['theme_color'] ) ? $input['theme_color'] : '' );
		$bg_color_raw    = sanitize_hex_color( isset( $input['bg_color'] ) ? $input['bg_color'] : '' );
		$banner_bg_raw   = sanitize_hex_color( isset( $input['offline_banner_bg_color'] ) ? $input['offline_banner_bg_color'] : '' );
		$banner_txt_raw  = sanitize_hex_color( isset( $input['offline_banner_text_color'] ) ? $input['offline_banner_text_color'] : '' );
		$display_raw     = isset( $input['display_mode'] ) ? $input['display_mode'] : '';
		$orient_raw      = isset( $input['orientation'] ) ? $input['orientation'] : '';
		$banner_pos_raw  = isset( $input['offline_banner_position'] ) ? $input['offline_banner_position'] : '';

		$clean = array(
			'pwa_enabled'               => ! empty( $input['pwa_enabled'] ) ? 1 : 0,
			'app_name'                  => sanitize_text_field( isset( $input['app_name'] ) ? $input['app_name'] : '' ),
			'app_short_name'            => mb_substr( sanitize_text_field( isset( $input['app_short_name'] ) ? $input['app_short_name'] : '' ), 0, 12 ),
			'app_description'           => sanitize_text_field( isset( $input['app_description'] ) ? $input['app_description'] : '' ),
			'app_icon_url'              => esc_url_raw( isset( $input['app_icon_url'] ) ? $input['app_icon_url'] : '' ),
			'maskable_icon_url'         => esc_url_raw( isset( $input['maskable_icon_url'] ) ? $input['maskable_icon_url'] : '' ),
			'splash_icon_url'           => esc_url_raw( isset( $input['splash_icon_url'] ) ? $input['splash_icon_url'] : '' ),
			'splash_maskable_icon_url'  => esc_url_raw( isset( $input['splash_maskable_icon_url'] ) ? $input['splash_maskable_icon_url'] : '' ),
			'monochrome_icon_url'       => esc_url_raw( isset( $input['monochrome_icon_url'] ) ? $input['monochrome_icon_url'] : '' ),
			'start_page_id'             => absint( isset( $input['start_page_id'] ) ? $input['start_page_id'] : 0 ),
			'theme_color'               => ! empty( $theme_color_raw ) ? $theme_color_raw : '#1e3a8a',
			'bg_color'                  => ! empty( $bg_color_raw ) ? $bg_color_raw : '#ffffff',
			'display_mode'              => in_array( $display_raw, $valid_display, true ) ? $display_raw : 'standalone',
			'orientation'               => in_array( $orient_raw, $valid_orient, true ) ? $orient_raw : 'any',

			// Offline caching -- only permitted when the Web App manifest is also enabled.
			'offline_cache_enabled'     => ( ! empty( $input['pwa_enabled'] ) && ! empty( $input['offline_cache_enabled'] ) ) ? 1 : 0,
			'offline_page_id'           => absint( isset( $input['offline_page_id'] ) ? $input['offline_page_id'] : 0 ),

			// Offline banner.
			'offline_banner_enabled'    => ! empty( $input['offline_banner_enabled'] ) ? 1 : 0,
			'offline_banner_text'       => sanitize_text_field( isset( $input['offline_banner_text'] ) ? $input['offline_banner_text'] : '' ),
			'offline_banner_bg_color'   => ! empty( $banner_bg_raw ) ? $banner_bg_raw : '#1e293b',
			'offline_banner_text_color' => ! empty( $banner_txt_raw ) ? $banner_txt_raw : '#ffffff',
			'offline_banner_position'   => in_array( $banner_pos_raw, $valid_banner_positions, true ) ? $banner_pos_raw : 'top',
		);

		// Install on Phones -- same path as pre-compliance free plugin (fields live inside #wkspn-pwa-form).
		$clean = array_merge( $clean, self::sanitize_install_fields_from_input( array(), $input, $pwa_defaults ) );

		$sanitized_input = self::sanitize_pwa_input( $input );

		/**
		 * Allows Pro (or other add-ons) to sanitize and save their own PWA fields.
		 *
		 * @param array $clean  Sanitized data about to be saved.
		 * @param array $input  Sanitized POST input.
		 */
		$clean = apply_filters( 'wkspn_pwa_sanitize', $clean, $sanitized_input );

		// Merge so Pro-only keys (e.g. cache strategy) survive when omitted from this POST.
		$merged = array_merge( $saved, $clean );

		update_option( self::OPTION_NAME, $merged );

		wp_send_json_success(
			array(
				'message'                  => __( 'Web App settings saved.', 'whoknew-signal-push-notifications' ),
				'install_desktop_behavior' => $merged['install_desktop_behavior'] ?? '',
				'install_preflight'        => (int) ( $merged['install_preflight'] ?? 0 ),
			)
		);
	}

	/**
	 * Sanitize raw PWA POST input for filter callbacks (never pass raw $_POST).
	 *
	 * @param array $input Raw wkspn_pwa POST data.
	 * @return array
	 */
	public static function sanitize_pwa_input( array $input ) {
		$valid_display = array( 'standalone', 'fullscreen', 'minimal-ui', 'browser' );
		$valid_orient  = array( 'any', 'portrait', 'landscape' );
		$valid_banner  = array( 'top', 'bottom', 'inline', 'toast' );

		$display_raw    = isset( $input['display_mode'] ) ? sanitize_key( $input['display_mode'] ) : '';
		$orient_raw     = isset( $input['orientation'] ) ? sanitize_key( $input['orientation'] ) : '';
		$banner_pos_raw = isset( $input['offline_banner_position'] ) ? sanitize_key( $input['offline_banner_position'] ) : '';

		$clean = array(
			'pwa_enabled'               => ! empty( $input['pwa_enabled'] ) ? 1 : 0,
			'app_name'                  => sanitize_text_field( isset( $input['app_name'] ) ? $input['app_name'] : '' ),
			'app_short_name'            => mb_substr( sanitize_text_field( isset( $input['app_short_name'] ) ? $input['app_short_name'] : '' ), 0, 12 ),
			'app_description'           => sanitize_text_field( isset( $input['app_description'] ) ? $input['app_description'] : '' ),
			'app_icon_url'              => esc_url_raw( isset( $input['app_icon_url'] ) ? $input['app_icon_url'] : '' ),
			'maskable_icon_url'         => esc_url_raw( isset( $input['maskable_icon_url'] ) ? $input['maskable_icon_url'] : '' ),
			'splash_icon_url'           => esc_url_raw( isset( $input['splash_icon_url'] ) ? $input['splash_icon_url'] : '' ),
			'splash_maskable_icon_url'  => esc_url_raw( isset( $input['splash_maskable_icon_url'] ) ? $input['splash_maskable_icon_url'] : '' ),
			'monochrome_icon_url'       => esc_url_raw( isset( $input['monochrome_icon_url'] ) ? $input['monochrome_icon_url'] : '' ),
			'start_page_id'             => absint( isset( $input['start_page_id'] ) ? $input['start_page_id'] : 0 ),
			'theme_color'               => sanitize_hex_color( isset( $input['theme_color'] ) ? $input['theme_color'] : '' ) ?? '',
			'bg_color'                  => sanitize_hex_color( isset( $input['bg_color'] ) ? $input['bg_color'] : '' ) ?? '',
			'display_mode'              => in_array( $display_raw, $valid_display, true ) ? $display_raw : 'standalone',
			'orientation'               => in_array( $orient_raw, $valid_orient, true ) ? $orient_raw : 'any',
			'offline_cache_enabled'     => ! empty( $input['offline_cache_enabled'] ) ? 1 : 0,
			'offline_page_id'           => absint( isset( $input['offline_page_id'] ) ? $input['offline_page_id'] : 0 ),
			'offline_banner_enabled'    => ! empty( $input['offline_banner_enabled'] ) ? 1 : 0,
			'offline_banner_text'       => sanitize_text_field( isset( $input['offline_banner_text'] ) ? $input['offline_banner_text'] : '' ),
			'offline_banner_bg_color'   => sanitize_hex_color( isset( $input['offline_banner_bg_color'] ) ? $input['offline_banner_bg_color'] : '' ) ?? '',
			'offline_banner_text_color' => sanitize_hex_color( isset( $input['offline_banner_text_color'] ) ? $input['offline_banner_text_color'] : '' ) ?? '',
			'offline_banner_position'   => in_array( $banner_pos_raw, $valid_banner, true ) ? $banner_pos_raw : 'top',
		);

		$clean = array_merge( $clean, self::sanitize_install_fields_from_input( array(), $input, self::get_defaults() ) );

		// Fields not managed here get generic sanitization only; wkspn_pwa_sanitize
		// callbacks that own them are responsible for strict validation.
		foreach ( $input as $key => $value ) {
			$key = sanitize_key( $key );
			if ( '' === $key || array_key_exists( $key, $clean ) ) {
				continue;
			}
			$clean[ $key ] = is_array( $value )
				? map_deep( $value, 'sanitize_textarea_field' )
				: sanitize_textarea_field( (string) $value );
		}

		return $clean;
	}

	/**
	 * Sanitize all install_* PWA fields from POST (always returns every install key).
	 *
	 * Matches the original free-plugin save path before install UI moved to Pro hooks.
	 *
	 * @param array $clean        Existing sanitized settings (unused; kept for filter compat).
	 * @param array $input        Raw wkspn_pwa POST data.
	 * @param array $pwa_defaults Defaults from get_defaults().
	 * @return array Install keys only.
	 */
	public static function sanitize_install_fields_from_input( array $clean, array $input, array $pwa_defaults = array() ) {
		unset( $clean );
		if ( empty( $pwa_defaults ) ) {
			$pwa_defaults = self::get_defaults();
		}

		$valid_install_styles   = array( 'auto', 'theme', 'default', 'stripe', 'minimal', 'brand' );
		$valid_install_contrast = array( 'auto', 'light', 'dark' );
		$valid_install_layout   = array( 'auto', 'row', 'stack' );
		$valid_install_align    = array( 'left', 'center', 'right' );
		$valid_install_modes    = array( 'smart', 'both', 'ios_only', 'android_only' );
		$valid_desktop          = array( 'hidden', 'message', 'buttons' );
		$valid_coach_positions  = array( 'bottom', 'top' );

		$install_style_raw = isset( $input['install_btn_style'] ) ? sanitize_key( $input['install_btn_style'] ) : '';
		if ( 'ccla' === $install_style_raw ) {
			$install_style_raw = 'default';
		}
		$install_contrast_raw = isset( $input['install_contrast'] ) ? sanitize_key( $input['install_contrast'] ) : '';
		$install_layout_raw   = isset( $input['install_btn_layout'] ) ? sanitize_key( $input['install_btn_layout'] ) : '';
		$install_align_raw    = isset( $input['install_btn_align'] ) ? sanitize_key( $input['install_btn_align'] ) : '';
		$install_mode_raw     = isset( $input['install_display_mode'] ) ? sanitize_key( $input['install_display_mode'] ) : '';
		$install_desktop_raw  = isset( $input['install_desktop_behavior'] ) ? sanitize_key( $input['install_desktop_behavior'] ) : '';
		$install_coach_raw    = isset( $input['install_coach_position'] ) ? sanitize_key( $input['install_coach_position'] ) : '';

		$install_already_raw        = sanitize_text_field( isset( $input['install_already_installed_text'] ) ? $input['install_already_installed_text'] : '' );
		$install_ios_label_raw      = sanitize_text_field( isset( $input['install_btn_ios_label'] ) ? $input['install_btn_ios_label'] : '' );
		$install_android_label_raw  = sanitize_text_field( isset( $input['install_btn_android_label'] ) ? $input['install_btn_android_label'] : '' );
		$install_desktop_msg_raw    = sanitize_text_field( isset( $input['install_desktop_message'] ) ? $input['install_desktop_message'] : '' );
		$install_preflight_text_raw = sanitize_text_field( isset( $input['install_preflight_text'] ) ? $input['install_preflight_text'] : '' );

		return array(
			'install_btn_style'              => in_array( $install_style_raw, $valid_install_styles, true ) ? $install_style_raw : 'auto',
			'install_contrast'               => in_array( $install_contrast_raw, $valid_install_contrast, true ) ? $install_contrast_raw : 'auto',
			'install_btn_layout'             => in_array( $install_layout_raw, $valid_install_layout, true ) ? $install_layout_raw : 'auto',
			'install_btn_align'              => in_array( $install_align_raw, $valid_install_align, true ) ? $install_align_raw : 'center',
			'install_display_mode'           => in_array( $install_mode_raw, $valid_install_modes, true ) ? $install_mode_raw : 'smart',
			'install_already_installed_text' => ! empty( $install_already_raw ) ? $install_already_raw : $pwa_defaults['install_already_installed_text'],
			'install_btn_ios_label'          => ! empty( $install_ios_label_raw ) ? $install_ios_label_raw : $pwa_defaults['install_btn_ios_label'],
			'install_btn_android_label'      => ! empty( $install_android_label_raw ) ? $install_android_label_raw : $pwa_defaults['install_btn_android_label'],
			'install_desktop_behavior'       => in_array( $install_desktop_raw, $valid_desktop, true ) ? $install_desktop_raw : 'hidden',
			'install_desktop_message'        => ! empty( $install_desktop_msg_raw ) ? $install_desktop_msg_raw : $pwa_defaults['install_desktop_message'],
			'install_page_url'               => esc_url_raw( isset( $input['install_page_url'] ) ? $input['install_page_url'] : '' ),
			'install_preflight'              => ! empty( $input['install_preflight'] ) ? 1 : 0,
			'install_preflight_text'         => ! empty( $install_preflight_text_raw ) ? $install_preflight_text_raw : $pwa_defaults['install_preflight_text'],
			'install_coach_position'         => in_array( $install_coach_raw, $valid_coach_positions, true ) ? $install_coach_raw : 'bottom',
		);
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Return the public manifest URL.
	 *
	 * @return string
	 */
	public static function manifest_url() {
		return home_url( '/?wkspn_manifest=1' );
	}
}

new WKSPN_PWA();
