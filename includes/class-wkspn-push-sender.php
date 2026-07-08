<?php
/**
 * Web Push sender -- dispatches encrypted push messages using VAPID auth.
 * Implements RFC 8030, RFC 8291 (aes128gcm), and RFC 8292 using PHP's built-in OpenSSL.
 * No external library required.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Web push sender -- dispatches encrypted push messages using VAPID auth.
 *
 * Implements RFC 8030, RFC 8291 (aes128gcm), and RFC 8292 using PHP's built-in
 * OpenSSL. No external library required. Uses curl_multi for parallel delivery
 * when sending to multiple subscribers; wp_remote_post() is used for single sends
 * and as a fallback when curl_multi is unavailable.
 */
class WKSPN_Push_Sender {

	/**
	 * Send a push notification to a single subscriber.
	 *
	 * @param array $subscription Subscription data: endpoint, p256dh, auth.
	 * @param array $payload      Notification payload: title, body, icon, badge, url.
	 * @return bool True on success (2xx response), false otherwise.
	 */
	public function send( array $subscription, array $payload ) {
		$endpoint      = $subscription['endpoint'] ?? '';
		$p256dh        = $subscription['p256dh'] ?? '';
		$auth          = $subscription['auth'] ?? '';
		$subscriber_id = isset( $subscription['subscriber_id'] ) ? (int) $subscription['subscriber_id'] : 0;

		if ( empty( $endpoint ) ) {
			return false;
		}

		$msg = array(
			'title' => $payload['title'] ?? '',
			'body'  => $payload['body'] ?? '',
			'icon'  => $payload['icon'] ?? '',
			'badge' => $payload['badge'] ?? '',
			'url'   => ! empty( $payload['url'] ) ? $payload['url'] : home_url(),
			'data'  => array( 'url' => ! empty( $payload['url'] ) ? $payload['url'] : home_url() ),
		);

		// Merge any extra data fields (campaign_id, rest_url, action_urls, etc.)
		// so the service worker can access them via event.notification.data.
		if ( ! empty( $payload['data'] ) && is_array( $payload['data'] ) ) {
			$msg['data'] = array_merge( $msg['data'], $payload['data'] );
		}

		// Embed subscriber ID so the service worker can attribute clicks back to this
		// specific subscriber when it fires the click-tracking REST endpoint.
		if ( $subscriber_id > 0 ) {
			$msg['data']['subscriber_id'] = $subscriber_id;
		}

		// Pro: action button (clickable CTA per notification).
		if ( ! empty( $payload['actions'] ) && is_array( $payload['actions'] ) ) {
			$msg['actions'] = $payload['actions'];
		}

		// Pro: large image for rich notifications.
		if ( ! empty( $payload['image'] ) ) {
			$msg['image'] = $payload['image'];
		}

		$message = wp_json_encode( $msg );

		$audience   = WKSPN_Helpers::endpoint_origin( $endpoint );
		$settings   = WKSPN_Settings::get();
		$subject    = ! empty( $settings['vapid_subject'] ) ? $settings['vapid_subject'] : 'mailto:admin@' . wp_parse_url( home_url(), PHP_URL_HOST );
		$jwt        = WKSPN_Vapid::create_jwt( $audience, $subject );
		$public_key = WKSPN_Vapid::get_public_key();

		if ( empty( $jwt ) || empty( $public_key ) ) {
			return false;
		}

		$headers = array(
			'Authorization' => 'vapid t=' . $jwt . ',k=' . $public_key,
			// Pro can pass a custom TTL (seconds) via payload; default is 24 hours.
			'TTL'           => ! empty( $payload['ttl'] ) ? (string) absint( $payload['ttl'] ) : '86400',
		);

		$body = '';
		if ( ! empty( $p256dh ) && ! empty( $auth ) ) {
			$encrypted = $this->encrypt_payload( $message, $p256dh, $auth );
			if ( false !== $encrypted ) {
				$body                        = $encrypted['ciphertext'];
				$headers['Content-Type']     = 'application/octet-stream';
				$headers['Content-Encoding'] = 'aes128gcm';
				$headers['Content-Length']   = (string) strlen( $body );
			}
		}

		if ( empty( $body ) ) {
			$headers['Content-Length'] = '0';
		}

		$request_args = array(
			'headers'   => $headers,
			'body'      => $body,
			'timeout'   => 15,
			'sslverify' => true,
		);

		// Attempt the request, with one automatic retry on transient 5xx / network errors.
		$max_attempts = 2;
		$response     = null;
		$code         = 0;

		for ( $attempt = 1; $attempt <= $max_attempts; $attempt++ ) {
			$response = wp_remote_post( $endpoint, $request_args );

			if ( is_wp_error( $response ) ) {
				if ( $attempt < $max_attempts ) {
					sleep( 2 ); // Brief pause before retry.
					continue;
				}
				// Both attempts failed with a network/WP error -- count as a failure.
				WKSPN_Subscriber::increment_fail_count( $endpoint );
				return false;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );

			// 410 Gone -- subscription definitively dead; deactivate immediately, no retry.
			if ( 410 === $code ) {
				WKSPN_Subscriber::deactivate( $endpoint );
				return false;
			}

			// 2xx -- success; reset any accumulated fail count.
			if ( $code >= 200 && $code < 300 ) {
				WKSPN_Subscriber::reset_fail_count( $endpoint );
				return true;
			}

			// 5xx -- transient server error; retry once.
			if ( $code >= 500 && $attempt < $max_attempts ) {
				sleep( 2 );
				continue;
			}

			// Non-retryable failure (4xx other than 410, or 5xx after exhausting retries).
			break;
		}

		// Increment the fail counter; subscriber auto-deactivates at the threshold.
		WKSPN_Subscriber::increment_fail_count( $endpoint );

		return false;
	}

	/**
	 * Send push notifications to multiple subscribers in parallel.
	 *
	 * @param array $subscriptions Array of { endpoint, p256dh, auth, subscriber_id }.
	 * @param array $payload       Notification payload.
	 * @param int   $parallel      Max concurrent HTTP requests.
	 * @return array { sent: int, failed: int }
	 */
	public function send_batch( array $subscriptions, array $payload, $parallel = 20 ) {
		$parallel = max( 1, min( 50, (int) $parallel ) );
		$sent     = 0;
		$failed   = 0;

		if ( empty( $subscriptions ) ) {
			return array(
				'sent'   => 0,
				'failed' => 0,
			);
		}

		if ( ! function_exists( 'curl_multi_init' ) ) {
			foreach ( $subscriptions as $subscription ) {
				if ( $this->send( $subscription, $payload ) ) {
					++$sent;
				} else {
					++$failed;
				}
			}
			return array(
				'sent'   => $sent,
				'failed' => $failed,
			);
		}

		$chunks = array_chunk( $subscriptions, $parallel );
		foreach ( $chunks as $chunk ) {
			$results = $this->send_parallel_chunk( $chunk, $payload );
			$sent   += (int) $results['sent'];
			$failed += (int) $results['failed'];
		}

		return array(
			'sent'   => $sent,
			'failed' => $failed,
		);
	}

	/**
	 * Execute one parallel chunk via curl_multi.
	 *
	 * @param array $subscriptions Subscription rows.
	 * @param array $payload Notification payload.
	 * @return array { sent: int, failed: int }
	 */
	private function send_parallel_chunk( array $subscriptions, array $payload ) {
		$sent   = 0;
		$failed = 0;

		// curl_multi_* is used intentionally: wp_remote_post() is synchronous and cannot send
		// to multiple push endpoints in parallel. curl_multi allows true concurrent delivery
		// to many push services simultaneously. There is no WordPress HTTP API equivalent.
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_init
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_init
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_setopt_array
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_add_handle
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_exec
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_select
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_getinfo
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_error
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_remove_handle
		// phpcs:disable WordPress.WP.AlternativeFunctions.curl_curl_multi_close
		$mh      = curl_multi_init();
		$handles = array();

		foreach ( $subscriptions as $index => $subscription ) {
			$prepared = $this->prepare_request( $subscription, $payload );
			if ( empty( $prepared ) ) {
				++$failed;
				continue;
			}

			$ch = curl_init();
			curl_setopt_array(
				$ch,
				array(
					CURLOPT_URL            => $prepared['endpoint'],
					CURLOPT_POST           => true,
					CURLOPT_POSTFIELDS     => $prepared['body'],
					CURLOPT_HTTPHEADER     => $prepared['headers'],
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_TIMEOUT        => 15,
					CURLOPT_SSL_VERIFYPEER => true,
				)
			);
			curl_multi_add_handle( $mh, $ch );
			$handles[ $index ] = array(
				'ch'       => $ch,
				'endpoint' => $prepared['endpoint'],
			);
		}

		if ( empty( $handles ) ) {
			curl_multi_close( $mh );
			return array(
				'sent'   => $sent,
				'failed' => $failed,
			);
		}

		$running = null;
		do {
			$status = curl_multi_exec( $mh, $running );
			if ( $running ) {
				curl_multi_select( $mh, 1.0 );
			}
		} while ( $running && CURLM_OK === $status );

		foreach ( $handles as $handle ) {
			$ch       = $handle['ch'];
			$endpoint = $handle['endpoint'];
			$code     = (int) curl_getinfo( $ch, CURLINFO_HTTP_CODE );
			$err      = curl_error( $ch );

			if ( $err ) {
				WKSPN_Subscriber::increment_fail_count( $endpoint );
				++$failed;
			} elseif ( 410 === $code ) {
				WKSPN_Subscriber::deactivate( $endpoint );
				++$failed;
			} elseif ( $code >= 200 && $code < 300 ) {
				WKSPN_Subscriber::reset_fail_count( $endpoint );
				++$sent;
			} else {
				WKSPN_Subscriber::increment_fail_count( $endpoint );
				++$failed;
			}

			curl_multi_remove_handle( $mh, $ch );
			// curl_close() was deprecated in PHP 8.0; resource freed by curl_multi_close().
		}

		curl_multi_close( $mh );
		// phpcs:enable

		return array(
			'sent'   => $sent,
			'failed' => $failed,
		);
	}

	/**
	 * Build HTTP request parts for a single push send.
	 *
	 * @param array $subscription Subscription data.
	 * @param array $payload Notification payload.
	 * @return array|false { endpoint, body, headers }
	 */
	private function prepare_request( array $subscription, array $payload ) {
		$endpoint      = $subscription['endpoint'] ?? '';
		$p256dh        = $subscription['p256dh'] ?? '';
		$auth          = $subscription['auth'] ?? '';
		$subscriber_id = isset( $subscription['subscriber_id'] ) ? (int) $subscription['subscriber_id'] : 0;

		if ( empty( $endpoint ) ) {
			return false;
		}

		$msg = array(
			'title' => $payload['title'] ?? '',
			'body'  => $payload['body'] ?? '',
			'icon'  => $payload['icon'] ?? '',
			'badge' => $payload['badge'] ?? '',
			'url'   => ! empty( $payload['url'] ) ? $payload['url'] : home_url(),
			'data'  => array( 'url' => ! empty( $payload['url'] ) ? $payload['url'] : home_url() ),
		);

		if ( ! empty( $payload['data'] ) && is_array( $payload['data'] ) ) {
			$msg['data'] = array_merge( $msg['data'], $payload['data'] );
		}

		if ( $subscriber_id > 0 ) {
			$msg['data']['subscriber_id'] = $subscriber_id;
		}

		if ( ! empty( $payload['actions'] ) && is_array( $payload['actions'] ) ) {
			$msg['actions'] = $payload['actions'];
		}

		if ( ! empty( $payload['image'] ) ) {
			$msg['image'] = $payload['image'];
		}

		$message  = wp_json_encode( $msg );
		$audience = WKSPN_Helpers::endpoint_origin( $endpoint );
		$settings = WKSPN_Settings::get();
		$subject  = ! empty( $settings['vapid_subject'] ) ? $settings['vapid_subject'] : 'mailto:admin@' . wp_parse_url( home_url(), PHP_URL_HOST );
		$jwt      = WKSPN_Vapid::create_jwt( $audience, $subject );
		$public   = WKSPN_Vapid::get_public_key();

		if ( empty( $jwt ) || empty( $public ) ) {
			return false;
		}

		$headers = array(
			'Authorization: vapid t=' . $jwt . ',k=' . $public,
			'TTL: ' . ( ! empty( $payload['ttl'] ) ? (string) absint( $payload['ttl'] ) : '86400' ),
		);

		$body = '';
		if ( ! empty( $p256dh ) && ! empty( $auth ) ) {
			$encrypted = $this->encrypt_payload( $message, $p256dh, $auth );
			if ( false !== $encrypted ) {
				$body      = $encrypted['ciphertext'];
				$headers[] = 'Content-Type: application/octet-stream';
				$headers[] = 'Content-Encoding: aes128gcm';
				$headers[] = 'Content-Length: ' . strlen( $body );
			}
		}

		if ( '' === $body ) {
			$headers[] = 'Content-Length: 0';
		}

		return array(
			'endpoint' => $endpoint,
			'body'     => $body,
			'headers'  => $headers,
		);
	}

	// -----------------------------------------------------------------------
	// RFC 8291 aes128gcm payload encryption
	// -----------------------------------------------------------------------

	/**
	 * Encrypt a payload per RFC 8291 (aes128gcm).
	 *
	 * @param string $plaintext JSON string to encrypt.
	 * @param string $p256dh    Subscriber public key (base64url, 65-byte uncompressed EC point).
	 * @param string $auth      Subscriber auth secret (base64url, 16 bytes).
	 * @return array|false { ciphertext: string } or false on error.
	 */
	private function encrypt_payload( $plaintext, $p256dh, $auth ) {
		if ( ! function_exists( 'openssl_pkey_new' )
			|| ! function_exists( 'openssl_pkey_derive' )
			|| ! function_exists( 'openssl_encrypt' ) ) {
			return false;
		}

		$ua_public   = WKSPN_Helpers::base64url_decode( $p256dh );
		$auth_secret = WKSPN_Helpers::base64url_decode( $auth );

		if ( false === $ua_public || false === $auth_secret || 65 !== strlen( $ua_public ) ) {
			return false;
		}

		// Generate ephemeral sender (application server) key pair.
		$as_key = openssl_pkey_new(
			array(
				'curve_name'       => 'prime256v1',
				'private_key_type' => OPENSSL_KEYTYPE_EC,
			)
		);
		if ( false === $as_key ) {
			return false;
		}

		$details = openssl_pkey_get_details( $as_key );
		if ( empty( $details['ec']['x'] ) || empty( $details['ec']['y'] ) ) {
			return false;
		}

		$sx        = str_pad( $details['ec']['x'], 32, "\0", STR_PAD_LEFT );
		$sy        = str_pad( $details['ec']['y'], 32, "\0", STR_PAD_LEFT );
		$as_public = "\x04" . $sx . $sy; // 65-byte uncompressed EC point.

		// Import UA public key for ECDH.
		$ua_pem = $this->raw_public_key_to_pem( $ua_public );
		if ( empty( $ua_pem ) ) {
			return false;
		}
		$ua_key = openssl_pkey_get_public( $ua_pem );
		if ( false === $ua_key ) {
			return false;
		}

		// ECDH: derive shared secret.
		$ecdh_secret = openssl_pkey_derive( $ua_key, $as_key );
		if ( false === $ecdh_secret || '' === $ecdh_secret ) {
			return false;
		}

		// RFC 8291 S3.3 IKM derivation:
		// IKM = HKDF(salt=auth_secret, ikm=ecdh_secret, info="WebPush: info\0" + ua_pub + as_pub, len=32).
		$ikm = $this->hkdf(
			$auth_secret,
			$ecdh_secret,
			"WebPush: info\x00" . $ua_public . $as_public,
			32
		);

		// Random 16-byte salt.
		$salt = random_bytes( 16 );

		// PRK = HMAC-SHA-256(salt, IKM) [HKDF-Extract only].
		$prk = hash_hmac( 'sha256', $ikm, $salt, true );

		// CEK and Nonce via HKDF-Expand(PRK, info, len) = HMAC(PRK, info + 0x01)[0:len].
		$cek   = substr( hash_hmac( 'sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true ), 0, 16 );
		$nonce = substr( hash_hmac( 'sha256', "Content-Encoding: nonce\x00\x01", $prk, true ), 0, 12 );

		// Pad plaintext: content + 0x02 delimiter + zeros to fill record minus overhead.
		// Total body = 86-byte aes128gcm header + rs + 16-byte GCM tag.
		// Push services enforce a 4096-byte body limit, so rs must be <= 3994.
		// Using 3800 gives comfortable headroom.
		$rs     = 3800;
		$padlen = $rs - 1 - strlen( $plaintext );
		if ( $padlen < 0 ) {
			// Message too long for one record; trim padding.
			$rs     = strlen( $plaintext ) + 17;
			$padlen = 0;
		}
		$padded = $plaintext . "\x02" . str_repeat( "\x00", $padlen );

		// AES-128-GCM encrypt.
		$tag       = '';
		$encrypted = openssl_encrypt( $padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag );
		if ( false === $encrypted ) {
			return false;
		}

		// Build aes128gcm content-coding header: salt(16) + rs(4, uint32 BE) + keyid_len(1) + keyid(65 = as_public).
		$header     = $salt . pack( 'N', $rs ) . chr( 65 ) . $as_public;
		$ciphertext = $header . $encrypted . $tag;

		return array( 'ciphertext' => $ciphertext );
	}

	// -----------------------------------------------------------------------
	// RFC 5869 HKDF-SHA256 (Extract + Expand)
	// -----------------------------------------------------------------------

	/**
	 * HKDF-SHA256: extract then expand.
	 *
	 * @param string $salt   Salt (used as HMAC key in Extract step).
	 * @param string $ikm    Input key material.
	 * @param string $info   Context/application-specific info.
	 * @param int    $length Output length in bytes.
	 * @return string
	 */
	private function hkdf( $salt, $ikm, $info, $length ) {
		// Extract.
		$prk = hash_hmac( 'sha256', $ikm, $salt, true );
		// Expand.
		$okm     = '';
		$prev    = '';
		$i       = 1;
		$okm_len = 0;
		while ( $okm_len < $length ) {
			$prev    = hash_hmac( 'sha256', $prev . $info . chr( $i++ ), $prk, true );
			$okm    .= $prev;
			$okm_len = strlen( $okm );
		}
		return substr( $okm, 0, $length );
	}

	// -----------------------------------------------------------------------
	// Key format helpers
	// -----------------------------------------------------------------------

	/**
	 * Convert a raw 65-byte uncompressed EC public key to PEM for openssl import.
	 *
	 * @param string $raw_key 65-byte uncompressed point (0x04 || x || y).
	 * @return string PEM string or empty string on failure.
	 */
	private function raw_public_key_to_pem( $raw_key ) {
		if ( strlen( $raw_key ) !== 65 || ord( $raw_key[0] ) !== 0x04 ) {
			return '';
		}
		// SubjectPublicKeyInfo DER wrapper for prime256v1 uncompressed public key.
		$der_prefix = "\x30\x59\x30\x13\x06\x07\x2a\x86\x48\xce\x3d\x02\x01\x06\x08"
			. "\x2a\x86\x48\xce\x3d\x03\x01\x07\x03\x42\x00";
		$der        = $der_prefix . $raw_key;
		// base64_encode is required here: PEM format mandates base64-encoded DER.
		// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		$b64 = base64_encode( $der );
		return "-----BEGIN PUBLIC KEY-----\n"
			. chunk_split( $b64, 64, "\n" )
			. "-----END PUBLIC KEY-----\n";
	}
}
