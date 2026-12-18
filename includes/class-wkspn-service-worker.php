<?php
/**
 * Service Worker serving and frontend asset injection.
 *
 * Uses a plain query-string URL (?wkspn_sw=1) instead of a rewrite rule so
 * the service worker works on every hosting environment: Apache, Nginx,
 * LiteSpeed, managed WordPress hosts, etc. No flush_rewrite_rules() needed.
 *
 * @package WhoKnew_Signal
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Service Worker serving and frontend asset injection.
 */
class WKSPN_Service_Worker {

	/**
	 * Constructor -- registers hooks.
	 */
	public function __construct() {
		// Priority 1 — fires before WordPress canonical redirects or template routing.
		add_action( 'init', array( $this, 'maybe_serve_sw' ), 1 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
		add_action( 'wp_footer', array( $this, 'render_popup_html' ) );
		// Inline banner: rendered at the very top of <body> so it pushes content down.
		add_action( 'wp_body_open', array( $this, 'render_inline_banner' ) );
	}

	/**
	 * Serve the service worker JS when ?wkspn_sw=1 is present.
	 * Checked via $_GET so it works regardless of permalink structure or host.
	 */
	public function maybe_serve_sw() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( empty( $_GET['wkspn_sw'] ) ) {
			return;
		}

		$public_key   = WKSPN_Vapid::get_public_key();
		$rest_url     = esc_js( rest_url( 'wkspn/v1' ) );
		$site_name    = esc_js( get_bloginfo( 'name' ) );
		$pwa_settings = WKSPN_PWA::get();

		// Tell browsers the SW controls the full origin.
		header( 'Content-Type: application/javascript; charset=utf-8' );
		header( 'Service-Worker-Allowed: /' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate' );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- JS output, not HTML.
		echo self::get_sw_content( $public_key, $rest_url, $site_name, $pwa_settings );
		// phpcs:enable
		exit;
	}

	/**
	 * Generate the service worker JS content.
	 *
	 * @param string $public_key   VAPID public key (base64url).
	 * @param string $rest_url     REST API base URL.
	 * @param string $site_name    Site name for notifications.
	 * @param array  $pwa_settings PWA/offline settings from WKSPN_PWA::get().
	 * @return string
	 */
	private static function get_sw_content( $public_key, $rest_url, $site_name, array $pwa_settings = array() ) {

		// --- Pre-compute JS constants from PHP settings ----------------------------

		$cache_enabled    = ! empty( $pwa_settings['offline_cache_enabled'] );
		$cache_enabled_js = $cache_enabled ? 'true' : 'false';

		$offline_page_id = absint( $pwa_settings['offline_page_id'] ?? 0 );
		$offline_url_js  = $offline_page_id ? esc_js( (string) get_permalink( $offline_page_id ) ) : '';

		// Bump cache bucket on version or offline-page change so old assets expire.
		$cache_slug    = WKSPN_VERSION . ( $offline_page_id ? '-p' . $offline_page_id : '' );
		$cache_name_js = 'wkspn-cache-' . preg_replace( '/[^a-z0-9._-]/i', '-', $cache_slug );

		// Build the list of path prefixes that must never be cached.
		$auto_excluded = array( '/wp-admin', '/wp-login.php' );
		// WordPress installed in a subdirectory (e.g. /blog/wp-admin).
		foreach ( array( admin_url(), wp_login_url() ) as $wp_url ) {
			$wp_path = rtrim( (string) wp_parse_url( $wp_url, PHP_URL_PATH ), '/' );
			if ( '' !== $wp_path && ! in_array( $wp_path, $auto_excluded, true ) ) {
				$auto_excluded[] = $wp_path;
			}
		}
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'cart', 'checkout', 'myaccount' ) as $wc_page ) {
				$wc_id = wc_get_page_id( $wc_page );
				if ( $wc_id > 0 ) {
					$wc_permalink = get_permalink( $wc_id );
					if ( $wc_permalink ) {
						$auto_excluded[] = rtrim( wp_make_link_relative( $wc_permalink ), '/' );
					}
				}
			}
		}

		/**
		 * Append extra paths to the SW exclusion list (e.g. Pro custom rules).
		 *
		 * @param string[] $paths        Path prefixes that skip caching.
		 * @param array    $pwa_settings Current PWA settings.
		 */
		$excluded_paths    = apply_filters( 'wkspn_sw_excluded_paths', $auto_excluded, $pwa_settings );
		$excluded_paths_js = wp_json_encode( array_values( $excluded_paths ) );

		// Build fetch handler JS -- defaults to network-first; Pro may replace it.
		$fetch_handler_js = $cache_enabled ? self::get_network_first_js() : '';

		/**
		 * Allow Pro (or other add-ons) to replace the SW fetch handler.
		 * Return an empty string to disable caching entirely.
		 *
		 * @param string $fetch_handler_js  Default fetch handler JS.
		 * @param array  $pwa_settings      Current PWA settings.
		 */
		$fetch_handler_js = (string) apply_filters( 'wkspn_sw_fetch_handler', $fetch_handler_js, $pwa_settings );

		// --- Build the SW script ---------------------------------------------------

		return "/**
 * WhoKnew Signal Service Worker
 * Self-hosted Web Push + Offline Caching - no SaaS, no Firebase.
 */

'use strict';

const WKSPN_PUBLIC_KEY     = '{$public_key}';
const WKSPN_REST_URL       = '{$rest_url}';
const WKSPN_SITE_NAME      = '{$site_name}';
const WKSPN_CACHE_ENABLED  = {$cache_enabled_js};
const WKSPN_CACHE_NAME     = '{$cache_name_js}';
const WKSPN_OFFLINE_URL    = '{$offline_url_js}';
const WKSPN_EXCLUDED_PATHS = {$excluded_paths_js};
const WKSPN_CLICK_CACHE    = 'wkspn-click-v1';

function wkspnResolveUrl(url) {
	try {
		return new URL(url || '/', self.location.origin).href;
	} catch (e) {
		return self.location.origin + '/';
	}
}

function wkspnUrlsMatch(a, b) {
	try {
		var ua = new URL(a, self.location.origin).href.replace(/\/$/, '');
		var ub = new URL(b, self.location.origin).href.replace(/\/$/, '');
		return ua === ub;
	} catch (e) {
		return a === b;
	}
}

function wkspnClickCacheRequest(campaignId) {
	return new Request(self.location.origin + '/.well-known/wkspn-click/' + String(campaignId));
}

function wkspnCacheClickUrl(campaignId, url) {
	if (!campaignId || !url) {
		return Promise.resolve();
	}
	return caches.open(WKSPN_CLICK_CACHE).then(function(cache) {
		return cache.put(
			wkspnClickCacheRequest(campaignId),
			new Response(url, { headers: { 'Content-Type': 'text/plain' } })
		);
	}).catch(function() {});
}

function wkspnGetCachedClickUrl(campaignId) {
	if (!campaignId) {
		return Promise.resolve('');
	}
	return caches.open(WKSPN_CLICK_CACHE).then(function(cache) {
		return cache.match(wkspnClickCacheRequest(campaignId));
	}).then(function(res) {
		return res ? res.text() : '';
	}).catch(function() { return ''; });
}

function wkspnTellClientsToNavigate(url) {
	return clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(list) {
		var sent = false;
		for (var i = 0; i < list.length; i++) {
			if ('postMessage' in list[i]) {
				list[i].postMessage({ type: 'wkspn_navigate', url: url });
				sent = true;
			}
		}
		return sent;
	});
}

function wkspnOpenViaGoParam(client, url) {
	var goUrl = self.location.origin + '/?wkspn_go=' + encodeURIComponent(url);
	if (client && 'navigate' in client) {
		return client.navigate(goUrl).then(function(nc) {
			if (nc && 'focus' in nc) {
				return nc.focus();
			}
			return wkspnTellClientsToNavigate(url);
		}).catch(function() {
			return wkspnTellClientsToNavigate(url);
		});
	}
	return wkspnTellClientsToNavigate(url);
}

function wkspnOpenNotificationUrl(url) {
	url = wkspnResolveUrl(url);
	return clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
		var i;
		for (i = 0; i < clientList.length; i++) {
			if (wkspnUrlsMatch(clientList[i].url, url) && 'focus' in clientList[i]) {
				return clientList[i].focus();
			}
		}
		if (clientList.length > 0) {
			var c = clientList[0];
			if ('navigate' in c) {
				return c.navigate(url).then(function(nc) {
					if (nc && 'focus' in nc) {
						return nc.focus();
					}
					if (clients.openWindow) {
						return clients.openWindow(url);
					}
					return wkspnOpenViaGoParam(c, url);
				}).catch(function() {
					return wkspnOpenViaGoParam(c, url);
				});
			}
			return wkspnTellClientsToNavigate(url).then(function(sent) {
				if (!sent) {
					return wkspnOpenViaGoParam(c, url);
				}
			});
		}
		if (clients.openWindow) {
			return clients.openWindow(url);
		}
	});
}

// Install: skip waiting + pre-cache the offline fallback page.
self.addEventListener('install', function(event) {
	self.skipWaiting();
	if (WKSPN_CACHE_ENABLED && WKSPN_OFFLINE_URL) {
		event.waitUntil(
			caches.open(WKSPN_CACHE_NAME).then(function(cache) {
				return cache.add(WKSPN_OFFLINE_URL).catch(function() {});
			})
		);
	}
});

// Activate: claim all clients + purge stale cache buckets (all of them when caching is off).
self.addEventListener('activate', function(event) {
	event.waitUntil(
		caches.keys().then(function(keys) {
			return Promise.all(
				keys.filter(function(k) {
					return k.indexOf('wkspn-cache-') === 0 && (!WKSPN_CACHE_ENABLED || k !== WKSPN_CACHE_NAME);
				}).map(function(k) { return caches.delete(k); })
			);
		}).then(function() { return clients.claim(); })
	);
});

// Number on the home screen icon, when a push carries data.app_badge.
// Only where the browser supports it (iPhone home screen apps, installed
// desktop apps); elsewhere this does nothing.
function wkspnSetAppBadge(count) {
	if (typeof count !== 'number' || !self.navigator || typeof self.navigator.setAppBadge !== 'function') {
		return Promise.resolve();
	}
	var done = count > 0 ? self.navigator.setAppBadge(count) : self.navigator.clearAppBadge();
	return Promise.resolve(done).catch(function() {});
}

// Push event -- display notification
self.addEventListener('push', function(event) {
	var data = {};
	try {
		data = event.data ? event.data.json() : {};
	} catch(e) {
		data = { title: WKSPN_SITE_NAME, body: event.data ? event.data.text() : '' };
	}

	var title      = data.title || WKSPN_SITE_NAME;
	var extraData  = ( data.data && typeof data.data === 'object' ) ? data.data : {};
	var campaignId = data.campaign_id || extraData.campaign_id || 0;
	var clickUrl   = wkspnResolveUrl(data.url || extraData.url || '/');

	var options = {
		body:    data.body    || '',
		icon:    data.icon    || '',
		badge:   data.badge   || '',
		data:    Object.assign( {}, extraData, {
			url:         clickUrl,
			action_urls: data.action_urls || extraData.action_urls || {},
			campaign_id: campaignId,
			rest_url:    data.rest_url    || extraData.rest_url    || WKSPN_REST_URL,
		} ),
		vibrate: [200, 100, 200],
		requireInteraction: false,
	};

	if ( data.actions && data.actions.length ) { options.actions = data.actions; }
	if ( data.image ) { options.image = data.image; }
	if ( campaignId ) { options.tag = 'wkspn-' + campaignId; }

	event.waitUntil(
		Promise.all([
			wkspnCacheClickUrl(campaignId, clickUrl).then(function() {
				return self.registration.showNotification(title, options);
			}),
			wkspnSetAppBadge(extraData.app_badge),
		])
	);
});

// Notification click -- route to the correct URL
self.addEventListener('notificationclick', function(event) {
	event.notification.close();

	var notifData    = event.notification.data || {};
	var actionUrls   = notifData.action_urls   || {};
	var defaultUrl   = notifData.url           || '/';
	var actionId     = event.action            || '';
	var campaignId   = notifData.campaign_id   || 0;
	var subscriberId = notifData.subscriber_id || 0;
	var restBase     = notifData.rest_url      || WKSPN_REST_URL;
	var notifTag     = event.notification.tag  || '';

	if ( !campaignId && notifTag.indexOf('wkspn-') === 0 ) {
		campaignId = parseInt(notifTag.replace('wkspn-', ''), 10) || 0;
	}

	var url = ( actionId && actionUrls[actionId] ) ? actionUrls[actionId] : defaultUrl;
	url = wkspnResolveUrl(url);

	var homeUrl = wkspnResolveUrl('/');
	var urlPromise = ( campaignId && wkspnUrlsMatch(url, homeUrl) )
		? wkspnGetCachedClickUrl(campaignId).then(function(cached) {
			return cached ? wkspnResolveUrl(cached) : url;
		})
		: Promise.resolve(url);

	// Track the click BEFORE opening the window.
	// On iOS Safari PWA, running these in parallel (Promise.all) causes the service
	// worker to be terminated when openWindow fires, dropping the fetch mid-flight.
	// keepalive:true lets the request outlive the worker; sequential chaining ensures
	// the click is recorded before any navigation begins.
	var trackClick = campaignId
		? fetch( restBase + '/click', {
			method:   'POST',
			headers:  { 'Content-Type': 'application/json' },
			body:     JSON.stringify({ campaign_id: campaignId, subscriber_id: subscriberId, action_key: actionId }),
			keepalive: true,
		  } ).catch( function() {} )
		: Promise.resolve();

	event.waitUntil(
		trackClick.then(function() {
			return urlPromise.then(function(resolvedUrl) {
				return wkspnOpenNotificationUrl(resolvedUrl);
			});
		})
	);
});

// Push subscription change -- re-subscribe automatically
self.addEventListener('pushsubscriptionchange', function(event) {
	event.waitUntil(
		self.registration.pushManager.subscribe({
			userVisibleOnly: true,
			applicationServerKey: urlBase64ToUint8Array(WKSPN_PUBLIC_KEY),
		}).then(function(subscription) {
			return fetch(WKSPN_REST_URL + '/subscribe', {
				method:  'POST',
				headers: { 'Content-Type': 'application/json' },
				body:    JSON.stringify({
					endpoint: subscription.endpoint,
					p256dh:   arrayBufferToBase64url(subscription.getKey('p256dh')),
					auth:     arrayBufferToBase64url(subscription.getKey('auth')),
				}),
			});
		})
	);
});

{$fetch_handler_js}

// Utility: convert base64url string to Uint8Array for VAPID key
function urlBase64ToUint8Array(base64String) {
	var padding = '='.repeat((4 - base64String.length % 4) % 4);
	var base64  = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
	var raw     = atob(base64);
	var output  = new Uint8Array(raw.length);
	for (var i = 0; i < raw.length; i++) { output[i] = raw.charCodeAt(i); }
	return output;
}

// Utility: convert ArrayBuffer to base64url string
function arrayBufferToBase64url(buffer) {
	var bytes  = new Uint8Array(buffer);
	var binary = '';
	for (var i = 0; i < bytes.byteLength; i++) { binary += String.fromCharCode(bytes[i]); }
	return btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}
";
	}

	/**
	 * Return the default network-first fetch handler JS.
	 *
	 * Strategy: always try the network first. On network failure, serve the
	 * cached version of the page (if available) or fall back to the offline page.
	 * Every successful network response is written into the cache for next time.
	 *
	 * @return string JavaScript string (no <script> tags).
	 */
	private static function get_network_first_js() {
		return "
// Offline caching: two complementary strategies.
//
// 1. HTML pages  (mode === 'navigate')  -- Network-first.
//    Always try the network; cache every successful response so the last-visited
//    version is available when offline. On failure serve the cached page or the
//    designated offline fallback page.
//
// 2. Static assets (images, CSS, JS, fonts) -- Stale-while-revalidate.
//    Serve from cache immediately so pages render fully offline. Silently fetch
//    a fresh copy in the background and update the cache for next time. Assets
//    that are not yet cached are fetched normally and then stored.
//    Only same-origin assets are handled; third-party CDN requests are left alone.

var WKSPN_ASSET_EXT = /\.(jpe?g|png|gif|webp|avif|svg|ico|css|js|woff2?|ttf|otf|eot)(\?|$)/i;

self.addEventListener('fetch', function(event) {
	if (event.request.method !== 'GET') { return; }

	var reqUrl  = new URL(event.request.url);
	var isLocal = (reqUrl.origin === self.location.origin);

	// Exclude admin/REST/login paths even for local requests.
	var excluded = WKSPN_EXCLUDED_PATHS;
	for (var i = 0; i < excluded.length; i++) {
		var p = excluded[i];
		if (reqUrl.pathname === p || reqUrl.pathname.indexOf(p + '/') === 0) { return; }
	}

	// --- HTML page navigations: Network-first ---
	if (event.request.mode === 'navigate') {
		event.respondWith(
			fetch(event.request)
				.then(function(response) {
					if (response && response.ok) {
						var clone = response.clone();
						caches.open(WKSPN_CACHE_NAME).then(function(cache) {
							cache.put(event.request, clone);
						});
					}
					return response;
				})
				.catch(function() {
					return caches.match(event.request).then(function(cached) {
						if (cached) { return cached; }
						if (WKSPN_OFFLINE_URL) { return caches.match(WKSPN_OFFLINE_URL); }
					});
				})
		);
		return;
	}

	// --- Static assets: Stale-while-revalidate ---
	var isFontReq = /\.(woff2?|ttf|otf|eot)(\?|$)/i.test(reqUrl.pathname);
	var isFontCDN = /fonts\.(googleapis|gstatic|bunny|cdnfonts)\.com/i.test(reqUrl.hostname);
	if (!isLocal && !isFontReq && !isFontCDN) { return; }
	if (!WKSPN_ASSET_EXT.test(reqUrl.pathname) && !isFontCDN) { return; }

	event.respondWith(
		caches.open(WKSPN_CACHE_NAME).then(function(cache) {
			return cache.match(event.request).then(function(cached) {
				var fetchPromise = fetch(event.request).then(function(response) {
					if (response && response.ok) {
						cache.put(event.request, response.clone());
					}
					return response;
				}).catch(function() { return cached; });
				// Serve cached copy immediately; network fetch updates cache silently.
				return cached || fetchPromise;
			});
		})
	);
});
";
	}

	// -----------------------------------------------------------------------
	// Frontend assets
	// -----------------------------------------------------------------------

	/**
	 * Enqueue the subscription popup scripts and styles on the frontend.
	 */
	public function enqueue_frontend_assets() {
		$settings     = WKSPN_Settings::get();
		$pwa_settings = WKSPN_PWA::get();
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		wp_enqueue_style(
			'wkspn-popup',
			WKSPN_URL . 'assets/public/popup.css',
			array(),
			WKSPN_VERSION
		);

		// Inject custom button color overrides as inline CSS.
		$custom_css = '';
		if ( ! empty( $settings['popup_btn_use_theme'] ) ) {
			// Strip all our custom button styling so the theme's own button CSS takes over.
			$custom_css =
				'#wkspn-popup .wkspn-popup-allow,'
				. '#wkspn-popup .wkspn-popup-allow:hover {'
				. 'all:unset;cursor:pointer;flex:1;padding:10px 16px;'
				. 'border-radius:8px;font-size:14px;font-weight:600;'
				. 'text-align:center;transition:opacity .2s;}'
				. '#wkspn-popup .wkspn-popup-allow:hover{opacity:.85;}'
				. '#wkspn-popup .wkspn-popup-deny,'
				. '#wkspn-popup .wkspn-popup-deny:hover {'
				. 'all:unset;cursor:pointer;flex:1;padding:10px 16px;'
				. 'border-radius:8px;font-size:14px;font-weight:500;'
				. 'text-align:center;transition:opacity .2s;}'
				. '#wkspn-popup .wkspn-popup-deny:hover{opacity:.75;}';
		} else {
			$allow_color = sanitize_hex_color( $settings['popup_allow_btn_color'] ?? '' );
			$deny_color  = sanitize_hex_color( $settings['popup_deny_btn_color'] ?? '' );
			if ( $allow_color ) {
				$allow_text  = self::contrast_color( $allow_color );
				$custom_css .=
					'#wkspn-popup .wkspn-popup-allow{background:' . esc_attr( $allow_color ) . ';background-image:none;color:' . esc_attr( $allow_text ) . ';}'
					. '#wkspn-popup .wkspn-popup-allow:hover{background:' . esc_attr( $allow_color ) . ';background-image:none;color:' . esc_attr( $allow_text ) . ';filter:brightness(.9);}';
			}
			if ( $deny_color ) {
				$deny_text   = self::contrast_color( $deny_color );
				$custom_css .=
					'#wkspn-popup .wkspn-popup-deny{background:' . esc_attr( $deny_color ) . ';color:' . esc_attr( $deny_text ) . ';}'
					. '#wkspn-popup .wkspn-popup-deny:hover{background:' . esc_attr( $deny_color ) . ';color:' . esc_attr( $deny_text ) . ';filter:brightness(.9);}';
			}
		}
		if ( $custom_css ) {
			wp_add_inline_style( 'wkspn-popup', $custom_css );
		}

		wp_enqueue_script(
			'wkspn-app',
			WKSPN_URL . 'assets/public/app.js',
			array(),
			WKSPN_VERSION,
			true
		);

		$banner_active = ! empty( $pwa_settings['offline_cache_enabled'] )
			&& ! empty( $pwa_settings['offline_banner_enabled'] );

		wp_localize_script(
			'wkspn-app',
			'wkspnVars',
			array(
				'swUrl'         => home_url( '/?wkspn_sw=1&ver=' . WKSPN_VERSION ),
				'restUrl'       => rest_url( 'wkspn/v1' ),
				'isLoggedIn'    => is_user_logged_in(),
				'publicKey'     => WKSPN_Vapid::get_public_key(),
				'delaySeconds'  => (int) $settings['popup_delay_seconds'],
				'pageViews'     => (int) $settings['popup_page_views'],
				'dismissDays'   => max( 0, (int) $settings['popup_dismiss_days'] ),
				'popupZindex'   => ! empty( $settings['popup_zindex_override'] ) ? max( 1, (int) $settings['popup_zindex_value'] ) : 2147483647,
				'showDelay'     => ! empty( $settings['show_popup_delay_enabled'] ),
				'gdprRequired'  => ! empty( $settings['gdpr_consent_required'] ),
				'showUnsub'     => ! empty( $settings['show_unsubscribe_link'] ),
				'enabled'       => ! empty( $settings['enabled'] ),
				'popup'         => array(
					'title'     => esc_html( $settings['popup_title'] ),
					'body'      => esc_html( $settings['popup_body'] ),
					'allowText' => esc_html( $settings['popup_allow_text'] ),
					'denyText'  => esc_html( $settings['popup_deny_text'] ),
					'iconUrl'   => esc_url( $settings['popup_icon_url'] ),
					'style'     => $settings['popup_style'] ?? 'card',
					'colorMode' => $settings['popup_color_mode'] ?? 'adaptive',
					'position'  => $settings['popup_position'] ?? 'bottom-right',
					'showIcon'  => ! empty( $settings['popup_show_icon'] ),
				),
				'offlineBanner' => array(
					'enabled'  => $banner_active,
					'position' => $banner_active ? ( $pwa_settings['offline_banner_position'] ?? 'top' ) : 'top',
				),
			)
		);
	}

	/**
	 * Render the popup container HTML in the footer.
	 * JavaScript controls display logic.
	 */
	public function render_popup_html() {
		$settings     = WKSPN_Settings::get();
		$pwa_settings = WKSPN_PWA::get();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		echo '<div id="wkspn-popup-mount" style="display:none;" aria-live="polite"></div>' . "\n";

		if ( ! empty( $settings['show_unsubscribe_link'] ) ) {
			echo '<div id="wkspn-unsub-container" style="display:none;">'
				. '<a href="#" id="wkspn-unsubscribe-link" style="font-size:12px;color:#6b7280;">'
				. esc_html__( 'Unsubscribe from notifications', 'whoknew-signal-push-notifications' )
				. '</a></div>' . "\n";
		}

		// Offline banner -- rendered here for fixed top/bottom positions.
		// The inline variant is rendered via render_inline_banner() at wp_body_open.
		if ( ! empty( $pwa_settings['offline_cache_enabled'] ) && ! empty( $pwa_settings['offline_banner_enabled'] ) ) {
			$position = ! empty( $pwa_settings['offline_banner_position'] ) ? $pwa_settings['offline_banner_position'] : 'top';
			if ( 'inline' !== $position ) {
				echo $this->get_offline_banner_html( $pwa_settings ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside helper.
			}
		}
	}

	/**
	 * Render the offline banner at the very top of <body> when position = inline.
	 * Hooked to wp_body_open so the element sits above all page content, pushing
	 * everything below it down rather than floating over it.
	 */
	public function render_inline_banner() {
		$settings     = WKSPN_Settings::get();
		$pwa_settings = WKSPN_PWA::get();

		if ( empty( $settings['enabled'] ) ) {
			return;
		}
		if ( empty( $pwa_settings['offline_cache_enabled'] ) || empty( $pwa_settings['offline_banner_enabled'] ) ) {
			return;
		}

		$position = ! empty( $pwa_settings['offline_banner_position'] ) ? $pwa_settings['offline_banner_position'] : 'top';
		if ( 'inline' !== $position ) {
			return;
		}

		echo $this->get_offline_banner_html( $pwa_settings, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside helper.
	}

	/**
	 * Build the offline banner HTML string.
	 *
	 * @param array $pwa_settings PWA settings array.
	 * @param bool  $inline       True = sticky inline style; false = fixed overlay style.
	 * @return string
	 */
	private function get_offline_banner_html( array $pwa_settings, $inline = false ) {
		$raw_bg     = sanitize_hex_color( isset( $pwa_settings['offline_banner_bg_color'] ) ? $pwa_settings['offline_banner_bg_color'] : '#1e293b' );
		$bg_color   = ! empty( $raw_bg ) ? $raw_bg : '#1e293b';
		$raw_text   = sanitize_hex_color( isset( $pwa_settings['offline_banner_text_color'] ) ? $pwa_settings['offline_banner_text_color'] : '#ffffff' );
		$text_color = ! empty( $raw_text ) ? $raw_text : '#ffffff';
		$text       = ! empty( $pwa_settings['offline_banner_text'] ) ? $pwa_settings['offline_banner_text'] : __( 'You are currently offline. Showing cached content.', 'whoknew-signal-push-notifications' );
		$position   = ! empty( $pwa_settings['offline_banner_position'] ) ? $pwa_settings['offline_banner_position'] : 'top';

		if ( $inline ) {
			// Sticky: takes up space in the document flow, pushes page content down.
			// Sticks to top of viewport as the user scrolls.
			$banner_style = 'display:none;'
				. 'position:sticky;top:0;left:0;right:0;width:100%;'
				. 'background:' . esc_attr( $bg_color ) . ';'
				. 'color:' . esc_attr( $text_color ) . ';'
				. 'font-size:14px;font-weight:500;'
				. 'text-align:center;padding:10px 16px;'
				. 'z-index:999999;box-shadow:0 2px 8px rgba(0,0,0,.25);';
		} elseif ( 'toast' === $position ) {
			// Toast: small card in the bottom-right corner, auto-dismisses after 5 s.
			$banner_style = 'display:none;opacity:1;'
				. 'position:fixed;bottom:24px;right:24px;'
				. 'max-width:340px;width:calc(100% - 48px);'
				. 'background:' . esc_attr( $bg_color ) . ';'
				. 'color:' . esc_attr( $text_color ) . ';'
				. 'font-size:14px;font-weight:500;'
				. 'text-align:left;padding:14px 18px;'
				. 'border-radius:12px;'
				. 'z-index:999999;box-shadow:0 4px 20px rgba(0,0,0,.3);'
				. 'transition:opacity .4s ease;';
		} else {
			// Fixed overlay: floats over page content at top or bottom edge.
			$edge         = ( 'bottom' === $position ) ? 'bottom' : 'top';
			$banner_style = 'display:none;'
				. 'position:fixed;' . $edge . ':0;left:0;right:0;'
				. 'background:' . esc_attr( $bg_color ) . ';'
				. 'color:' . esc_attr( $text_color ) . ';'
				. 'font-size:14px;font-weight:500;'
				. 'text-align:center;padding:10px 16px;'
				. 'z-index:999999;box-shadow:0 2px 8px rgba(0,0,0,.25);';
		}

		return '<div id="wkspn-offline-banner" style="' . esc_attr( $banner_style ) . '" role="status" aria-live="polite">'
			. esc_html( $text )
			. '</div>' . "\n";
	}

	/**
	 * Return a high-contrast foreground colour for a given background hex.
	 * Uses the NTSC luminance formula so text is always readable regardless
	 * of which button colour the user picks in Settings.
	 *
	 * @param string $hex Background hex colour (with or without leading #).
	 * @return string '#ffffff' for dark backgrounds, '#111827' for light ones.
	 */
	private static function contrast_color( $hex ) {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) === 3 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$r = hexdec( substr( $hex, 0, 2 ) );
		$g = hexdec( substr( $hex, 2, 2 ) );
		$b = hexdec( substr( $hex, 4, 2 ) );
		return ( 0.299 * $r + 0.587 * $g + 0.114 * $b ) > 140 ? '#111827' : '#ffffff';
	}
}

new WKSPN_Service_Worker();
