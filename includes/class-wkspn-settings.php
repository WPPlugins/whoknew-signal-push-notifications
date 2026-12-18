<?php
/**
 * Settings management for WhoKnew Signal(tm).
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings management -- registers, saves, and retrieves plugin settings.
 */
class WKSPN_Settings {

	/**
	 * WordPress option key for plugin settings.
	 */
	const OPTION_NAME = 'wkspn_settings';

	/**
	 * Constructor -- registers hooks.
	 */
	public function __construct() {
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'wp_ajax_wkspn_save_settings', array( $this, 'ajax_save_settings' ) );
	}

	/**
	 * Register the settings group with WordPress Settings API.
	 */
	public function register_settings() {
		register_setting(
			'wkspn_settings_group',
			self::OPTION_NAME,
			array(
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Retrieve merged settings (saved + defaults).
	 *
	 * @return array
	 */
	public static function get() {
		$saved    = (array) get_option( self::OPTION_NAME, array() );
		$defaults = self::get_defaults();
		$merged   = array_merge( $defaults, $saved );

		// '#10b981' was the old hardcoded default; strip it so the popup.css
		// neutral/dark colour is used instead of the legacy green.
		if ( isset( $merged['popup_allow_btn_color'] ) && '#10b981' === strtolower( $merged['popup_allow_btn_color'] ) ) {
			$merged['popup_allow_btn_color'] = '';
		}

		return $merged;
	}

	/**
	 * Persist settings to the database.
	 *
	 * @param array $settings Raw settings array (will be sanitized).
	 * @return bool
	 */
	public static function save( array $settings ) {
		$instance  = new self();
		$sanitized = $instance->sanitize_settings( $settings );
		$result    = update_option( self::OPTION_NAME, $sanitized );
		set_transient( 'wkspn_settings_saved', 1, 30 );
		return $result;
	}

	/**
	 * Sanitize and validate all settings fields.
	 *
	 * @param array $input Raw POST input.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$defaults = self::get_defaults();
		$clean    = array();

		// Checkboxes / booleans.
		$bool_fields = array(
			'enabled',
			'welcome_notification_enabled',
			'notify_on_publish',
			'show_popup_delay_enabled',
			'gdpr_consent_required',
			'show_unsubscribe_link',
			'popup_show_icon',
			'popup_btn_use_theme',
			'popup_zindex_override',
			'delete_data_on_uninstall',
		);
		foreach ( $bool_fields as $field ) {
			$clean[ $field ] = ! empty( $input[ $field ] ) ? 1 : 0;
		}

		// Text / string fields.
		$text_fields = array(
			'popup_title',
			'popup_body',
			'popup_allow_text',
			'popup_deny_text',
			'popup_style',
			'welcome_title',
			'welcome_body',
			'vapid_subject',
		);
		foreach ( $text_fields as $field ) {
			$clean[ $field ] = isset( $input[ $field ] )
				? sanitize_text_field( $input[ $field ] )
				: $defaults[ $field ];
		}

		$url_text_fields = array(
			'popup_icon_url',
			'welcome_icon_url',
			'welcome_url',
			'notification_default_icon',
			'notification_badge_url',
		);
		foreach ( $url_text_fields as $field ) {
			$clean[ $field ] = isset( $input[ $field ] )
				? esc_url_raw( $input[ $field ] )
				: ( $defaults[ $field ] ?? '' );
		}

		// Whitelist popup_style value.
		$allowed_styles = array( 'card', 'minimal', 'bar', 'dark' );
		if ( ! in_array( $clean['popup_style'] ?? 'card', $allowed_styles, true ) ) {
			$clean['popup_style'] = 'card';
		}

		$allowed_color_modes       = array( 'adaptive', 'light', 'dark' );
		$color_mode                = sanitize_key( $input['popup_color_mode'] ?? 'adaptive' );
		$clean['popup_color_mode'] = in_array( $color_mode, $allowed_color_modes, true ) ? $color_mode : 'adaptive';

		// Hex color fields (sanitize_hex_color strips invalid values to empty string).
		// '#10b981' was the old hardcoded default; treat it as "not set" so the
		// popup.css colour (dark/neutral) is used instead of the legacy green.
		$allow_color                    = sanitize_hex_color( $input['popup_allow_btn_color'] ?? '' ) ?? '';
		$clean['popup_allow_btn_color'] = ( '#10b981' === strtolower( $allow_color ) ) ? '' : $allow_color;
		$clean['popup_deny_btn_color']  = sanitize_hex_color( $input['popup_deny_btn_color'] ?? '' ) ?? '';

		// Whitelist popup_position value.
		$allowed_positions       = array( 'bottom-right', 'bottom-left', 'bottom-center' );
		$clean['popup_position'] = in_array( $input['popup_position'] ?? '', $allowed_positions, true )
			? $input['popup_position']
			: 'bottom-right';

		$int_fields = array(
			'popup_delay_seconds',
			'popup_page_views',
			'popup_dismiss_days',
			'popup_zindex_value',
		);
		foreach ( $int_fields as $field ) {
			$clean[ $field ] = isset( $input[ $field ] )
				? absint( $input[ $field ] )
				: $defaults[ $field ];
		}

		// VAPID keys: accept from $input if provided (e.g. generate_and_store()),
		// otherwise fall back to whatever is already in the DB. This prevents the
		// sanitize_option filter from stripping freshly-generated keys.
		$existing                       = (array) get_option( self::OPTION_NAME, array() );
		$clean['vapid_public_key']      = ! empty( $input['vapid_public_key'] )
			? sanitize_text_field( $input['vapid_public_key'] )
			: ( $existing['vapid_public_key'] ?? '' );
		$clean['vapid_private_key_pem'] = ! empty( $input['vapid_private_key_pem'] )
			? $input['vapid_private_key_pem']
			: ( $existing['vapid_private_key_pem'] ?? '' );

		// Allow Pro (or other add-ons) to append their own fields to the sanitized settings.
		$sanitized_input = self::sanitize_settings_input( is_array( $input ) ? $input : array() );
		$clean           = apply_filters( 'wkspn_sanitize_settings', $clean, $sanitized_input );

		// Pro filter did not run (license inactive): do not drop stored Pro-only keys.
		$clean = self::preserve_settings_when_pro_inactive( $clean, $existing );

		return $clean;
	}

	/**
	 * Sanitize raw settings input for filter callbacks (never pass raw $_POST).
	 *
	 * @param array $input Raw settings array.
	 * @return array
	 */
	public static function sanitize_settings_input( array $input ) {
		$clean = array();

		$bool_fields = array(
			'enabled',
			'welcome_notification_enabled',
			'notify_on_publish',
			'show_popup_delay_enabled',
			'gdpr_consent_required',
			'show_unsubscribe_link',
			'popup_show_icon',
			'popup_btn_use_theme',
			'popup_zindex_override',
			'delete_data_on_uninstall',
		);
		foreach ( $bool_fields as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = ! empty( $input[ $field ] ) ? 1 : 0;
			}
		}

		$text_fields = array(
			'popup_title',
			'popup_body',
			'popup_allow_text',
			'popup_deny_text',
			'popup_style',
			'welcome_title',
			'welcome_body',
			'vapid_subject',
			'vapid_public_key',
		);
		foreach ( $text_fields as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = sanitize_text_field( $input[ $field ] );
			}
		}

		$url_fields = array(
			'popup_icon_url',
			'welcome_icon_url',
			'welcome_url',
			'notification_default_icon',
			'notification_badge_url',
		);
		foreach ( $url_fields as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = esc_url_raw( $input[ $field ] );
			}
		}

		if ( array_key_exists( 'popup_color_mode', $input ) ) {
			$clean['popup_color_mode'] = sanitize_key( $input['popup_color_mode'] );
		}
		if ( array_key_exists( 'popup_allow_btn_color', $input ) ) {
			$clean['popup_allow_btn_color'] = sanitize_hex_color( $input['popup_allow_btn_color'] ) ?? '';
		}
		if ( array_key_exists( 'popup_deny_btn_color', $input ) ) {
			$clean['popup_deny_btn_color'] = sanitize_hex_color( $input['popup_deny_btn_color'] ) ?? '';
		}
		if ( array_key_exists( 'popup_position', $input ) ) {
			$clean['popup_position'] = sanitize_text_field( $input['popup_position'] );
		}

		$int_fields = array(
			'popup_delay_seconds',
			'popup_page_views',
			'popup_dismiss_days',
			'popup_zindex_value',
		);
		foreach ( $int_fields as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = absint( $input[ $field ] );
			}
		}

		// Pro-only fields: pass through untouched so wkspn_sanitize_settings
		// filter callbacks (WKSPN_Pro_Install::sanitize_settings_extras) can
		// read the submitted values. Free plugin does not use these itself.
		if ( isset( $input['notify_post_types'] ) && is_array( $input['notify_post_types'] ) ) {
			$clean['notify_post_types'] = array_values(
				array_filter( array_map( 'sanitize_key', $input['notify_post_types'] ) )
			);
		}
		if ( array_key_exists( 'notify_posts_enabled', $input ) ) {
			$clean['notify_posts_enabled'] = ! empty( $input['notify_posts_enabled'] ) ? 1 : 0;
		}

		$image_url_fields = array(
			'notification_default_image',
			'welcome_image_url',
		);
		foreach ( $image_url_fields as $field ) {
			if ( array_key_exists( $field, $input ) ) {
				$clean[ $field ] = esc_url_raw( $input[ $field ] );
			}
		}
		if ( isset( $input['notification_image_by_type'] ) && is_array( $input['notification_image_by_type'] ) ) {
			$by_type = array();
			foreach ( $input['notification_image_by_type'] as $post_type => $url ) {
				$by_type[ sanitize_key( $post_type ) ] = esc_url_raw( $url );
			}
			$clean['notification_image_by_type'] = $by_type;
		}

		// Fields not managed here get generic sanitization only; wkspn_sanitize_settings
		// callbacks that own them are responsible for strict validation.
		foreach ( $input as $key => $value ) {
			$key = sanitize_key( $key );
			if ( '' === $key || 'vapid_private_key_pem' === $key || array_key_exists( $key, $clean ) ) {
				continue;
			}
			$clean[ $key ] = is_array( $value )
				? map_deep( $value, 'sanitize_textarea_field' )
				: sanitize_textarea_field( (string) $value );
		}

		return $clean;
	}

	/**
	 * Keep Pro-owned option keys when wkspn_sanitize_settings filters are not loaded.
	 *
	 * @param array $clean    Sanitized free settings.
	 * @param array $existing Raw option from the database.
	 * @return array
	 */
	public static function preserve_settings_when_pro_inactive( array $clean, array $existing ) {
		if ( wkspn_is_pro() ) {
			return $clean;
		}

		foreach ( $existing as $key => $value ) {
			if ( ! array_key_exists( $key, $clean ) ) {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * AJAX save handler (tm) requires nonce + manage_options capability.
	 */
	public function ajax_save_settings() {
		check_ajax_referer( 'wkspn_save_settings', 'nonce' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( __( 'Permission denied.', 'whoknew-signal-push-notifications' ) );
		}

		// Each field inside $raw is individually sanitized by save(); the array is not sanitized here.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.NonceVerification.Missing
		$raw = isset( $_POST['wkspn_settings'] ) ? wp_unslash( $_POST['wkspn_settings'] ) : array();

		if ( ! is_array( $raw ) || empty( $raw ) ) {
			wp_send_json_error( __( 'Invalid data.', 'whoknew-signal-push-notifications' ) );
		}

		// VAPID keys are only written by key generation / backup import, never by the settings form.
		unset( $raw['vapid_public_key'], $raw['vapid_private_key_pem'] );

		// A form only posts its own fields (unchecked checkboxes are sent as 0 by the
		// auto-saver), so keep stored values for fields that live on other screens.
		self::save( array_merge( self::get(), $raw ) );
		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'whoknew-signal-push-notifications' ) ) );
	}

	/**
	 * Default settings values.
	 *
	 * @return array
	 */
	public static function get_defaults() {
		$defaults = array(
			// Plugin on/off.
			'enabled'                      => 1,

			// Popup appearance.
			'popup_title'                  => __( 'Stay in the Loop!', 'whoknew-signal-push-notifications' ),
			'popup_body'                   => __( 'Get instant notifications when we publish new content.', 'whoknew-signal-push-notifications' ),
			'popup_allow_text'             => __( 'Allow Notifications', 'whoknew-signal-push-notifications' ),
			'popup_deny_text'              => __( 'Maybe Later', 'whoknew-signal-push-notifications' ),
			'popup_icon_url'               => '',
			'popup_style'                  => 'card',
			'popup_color_mode'             => 'adaptive',
			'popup_show_icon'              => 0,
			'popup_btn_use_theme'          => 0,
			'popup_allow_btn_color'        => '',
			'popup_deny_btn_color'         => '',
			'popup_delay_seconds'          => 5,
			'popup_page_views'             => 1,
			'popup_dismiss_days'           => 30,
			'popup_position'               => 'bottom-right',
			'show_popup_delay_enabled'     => 1,
			'popup_zindex_override'        => 0,
			'popup_zindex_value'           => 2147483647,

			// Welcome notification (free feature).
			'welcome_notification_enabled' => 1,
			'welcome_title'                => __( 'Welcome! You\'re subscribed.', 'whoknew-signal-push-notifications' ),
			'welcome_body'                 => __( 'Thanks for subscribing! You\'ll be the first to know about new posts.', 'whoknew-signal-push-notifications' ),
			'welcome_url'                  => '',
			'welcome_icon_url'             => '',

			// Publish triggers (blog posts only in free; additional CPTs in Pro).
			'notify_on_publish'            => 1,

			// Notification defaults.
			'notification_default_icon'    => '',
			'notification_badge_url'       => '',

			// Advanced.
			'delete_data_on_uninstall'     => 0,

			// VAPID.
			'vapid_subject'                => 'mailto:admin@' . wp_parse_url( home_url(), PHP_URL_HOST ),
			'vapid_public_key'             => '',
			'vapid_private_key_pem'        => '',

			// GDPR.
			'gdpr_consent_required'        => 0,
			'show_unsubscribe_link'        => 1,
		);

		// Allow Pro (or other add-ons) to merge in their own defaults.
		return apply_filters( 'wkspn_settings_defaults', $defaults );
	}
}

new WKSPN_Settings();
