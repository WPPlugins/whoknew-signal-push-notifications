<?php
/**
 * VAPID (Voluntary Application Server Identification) key management.
 * Generates and stores EC key pairs used to authenticate push requests.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * VAPID key generation and JWT signing for Web Push authentication.
 */
class WKSPN_Vapid {

	/**
	 * Generate a new VAPID key pair and store it if keys are not already present.
	 *
	 * @return bool True if keys were generated, false if they already existed.
	 */
	public static function maybe_generate_keys() {
		$settings = WKSPN_Settings::get();
		if ( ! empty( $settings['vapid_public_key'] ) && ! empty( $settings['vapid_private_key_pem'] ) ) {
			return false;
		}
		return self::generate_and_store();
	}

	/**
	 * Force-generate a new key pair (used from the admin when regenerating).
	 *
	 * @return bool
	 */
	public static function generate_and_store() {
		if ( ! WKSPN_Helpers::has_openssl_ec() ) {
			return false;
		}

		$key_resource = openssl_pkey_new(
			array(
				'curve_name'       => 'prime256v1',
				'private_key_type' => OPENSSL_KEYTYPE_EC,
			)
		);

		if ( false === $key_resource ) {
			return false;
		}

		openssl_pkey_export( $key_resource, $private_key_pem );
		$details = openssl_pkey_get_details( $key_resource );

		if ( empty( $details['ec']['x'] ) || empty( $details['ec']['y'] ) ) {
			return false;
		}

		// Build uncompressed public key point: 0x04 || x (32 bytes) || y (32 bytes).
		$x              = str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT );
		$y              = str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT );
		$public_key_raw = "\x04" . $x . $y;
		$public_key_b64 = WKSPN_Helpers::base64url_encode( $public_key_raw );

		$settings                          = WKSPN_Settings::get();
		$settings['vapid_public_key']      = $public_key_b64;
		$settings['vapid_private_key_pem'] = $private_key_pem;
		update_option( WKSPN_Settings::OPTION_NAME, $settings );

		return true;
	}

	/**
	 * Retrieve the stored VAPID public key (base64url).
	 *
	 * @return string
	 */
	public static function get_public_key() {
		$settings = WKSPN_Settings::get();
		return $settings['vapid_public_key'] ?? '';
	}

	/**
	 * Retrieve the stored VAPID private key PEM.
	 *
	 * @return string
	 */
	public static function get_private_key_pem() {
		$settings = WKSPN_Settings::get();
		return $settings['vapid_private_key_pem'] ?? '';
	}

	/**
	 * Build a VAPID JWT for a given push endpoint audience.
	 *
	 * @param string $audience Endpoint origin (e.g. "https://fcm.googleapis.com").
	 * @param string $subject  Contact URI (mailto: or URL).
	 * @return string|false Signed JWT string or false on failure.
	 */
	public static function create_jwt( $audience, $subject ) {
		$private_pem = self::get_private_key_pem();
		if ( empty( $private_pem ) ) {
			return false;
		}

		$header  = WKSPN_Helpers::base64url_encode(
			wp_json_encode(
				array(
					'typ' => 'JWT',
					'alg' => 'ES256',
				)
			)
		);
		$payload = WKSPN_Helpers::base64url_encode(
			wp_json_encode(
				array(
					'aud' => $audience,
					'exp' => time() + 12 * HOUR_IN_SECONDS,
					'sub' => $subject,
				)
			)
		);

		$signing_input = $header . '.' . $payload;
		$key           = openssl_pkey_get_private( $private_pem );

		if ( false === $key ) {
			return false;
		}

		openssl_sign( $signing_input, $der_signature, $key, OPENSSL_ALGO_SHA256 );

		// Convert DER-encoded ECDSA signature to raw r||s (64 bytes) per RFC 7518.
		$raw_signature = self::der_to_raw_ecdsa( $der_signature );
		if ( false === $raw_signature ) {
			return false;
		}

		return $signing_input . '.' . WKSPN_Helpers::base64url_encode( $raw_signature );
	}

	/**
	 * Convert a DER-encoded ECDSA signature to raw r||s bytes.
	 *
	 * @param string $der DER-encoded signature from openssl_sign().
	 * @return string|false 64-byte raw signature or false on error.
	 */
	private static function der_to_raw_ecdsa( $der ) {
		// DER structure: SEQUENCE { INTEGER r, INTEGER s }.
		// 0x30 <len> 0x02 <rLen> <r bytes> 0x02 <sLen> <s bytes>.
		$offset = 0;
		if ( ord( $der[ $offset++ ] ) !== 0x30 ) {
			return false;
		}
		++$offset; // Skip sequence length byte (may be multi-byte for long sigs, but EC is short).
		if ( ord( $der[ $offset++ ] ) !== 0x02 ) {
			return false;
		}
		$r_len   = ord( $der[ $offset++ ] );
		$r       = substr( $der, $offset, $r_len );
		$offset += $r_len;
		if ( ord( $der[ $offset++ ] ) !== 0x02 ) {
			return false;
		}
		$s_len = ord( $der[ $offset++ ] );
		$s     = substr( $der, $offset, $s_len );

		// Strip leading zero padding added by DER to make integers non-negative.
		$r = ltrim( $r, "\x00" );
		$s = ltrim( $s, "\x00" );

		// Pad to 32 bytes each.
		$r = str_pad( $r, 32, "\x00", STR_PAD_LEFT );
		$s = str_pad( $s, 32, "\x00", STR_PAD_LEFT );

		return $r . $s;
	}
}
