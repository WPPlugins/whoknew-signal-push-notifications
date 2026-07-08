<?php
/**
 * Static helper utilities for WhoKnew Signal™.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Static helper utilities for WhoKnew Signal.
 */
class WKSPN_Helpers {

	/**
	 * Base64url-encode a string (RFC 4648 S5, no padding).
	 *
	 * @param string $data Binary string to encode.
	 * @return string
	 */
	public static function base64url_encode( $data ) {
		// base64_encode is required for RFC 4648 base64url encoding used in VAPID JWTs.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' );
	}

	/**
	 * Base64url-decode a string.
	 *
	 * @param string $data Encoded string.
	 * @return string|false
	 */
	public static function base64url_decode( $data ) {
		$pad  = strlen( $data ) % 4;
		$data = str_pad( $data, strlen( $data ) + ( $pad ? 4 - $pad : 0 ), '=' );
		// base64_decode is required for base64url decoding of VAPID keys received from browsers.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		return base64_decode( strtr( $data, '-_', '+/' ) );
	}

	/**
	 * Safely parse a push subscription endpoint origin (scheme + host).
	 *
	 * @param string $endpoint Full push endpoint URL.
	 * @return string e.g. "https://fcm.googleapis.com"
	 */
	public static function endpoint_origin( $endpoint ) {
		$parts = wp_parse_url( $endpoint );
		if ( empty( $parts['scheme'] ) || empty( $parts['host'] ) ) {
			return '';
		}
		return $parts['scheme'] . '://' . $parts['host'];
	}

	/**
	 * Format a subscriber count for display.
	 *
	 * @param int $count Raw count.
	 * @return string
	 */
	public static function format_count( $count ) {
		return number_format_i18n( (int) $count );
	}

	/**
	 * Relative time string (e.g. "2 hours ago").
	 *
	 * @param string $date_string MySQL datetime or timestamp.
	 * @return string
	 */
	public static function time_ago( $date_string ) {
		// Stored timestamps are UTC. Appending ' UTC' makes strtotime() parse
		// the string as UTC regardless of the PHP server's local timezone.
		$timestamp = is_numeric( $date_string )
			? (int) $date_string
			: strtotime( $date_string . ' UTC' );
		if ( ! $timestamp ) {
			return esc_html__( 'Unknown', 'whoknew-signal-push-notifications' );
		}
		return sprintf(
			/* translators: %s: human-readable time difference */
			esc_html__( '%s ago', 'whoknew-signal-push-notifications' ),
			human_time_diff( $timestamp, time() )
		);
	}

	/**
	 * Check whether the server environment supports the required OpenSSL EC functions.
	 *
	 * @return bool
	 */
	public static function has_openssl_ec() {
		if ( ! function_exists( 'openssl_pkey_new' )
			|| ! function_exists( 'openssl_pkey_get_details' )
			|| ! function_exists( 'openssl_sign' ) ) {
			return false;
		}
		// Actually attempt an EC key so we know the curve is available —
		// some hosts have OpenSSL functions but compile out EC support.
		static $result = null;
		if ( null === $result ) {
			// Error suppression is necessary here: openssl_pkey_new() triggers a PHP warning
			// when the EC curve is unavailable, and there is no non-suppressed equivalent.
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$key    = @openssl_pkey_new(
				array(
					'curve_name'       => 'prime256v1',
					'private_key_type' => OPENSSL_KEYTYPE_EC,
				)
			);
			$result = ( false !== $key );
		}
		return $result;
	}
}
