/**
 * WhoKnew Signal - Frontend subscription UI.
 * Handles service worker registration, popup display, and subscribe/unsubscribe.
 *
 * @package WhoKnew_Signal
 */

( function () {
	'use strict';

	var vars = window.wkspnVars || {};

	// iOS PWA: service worker may land on homepage then redirect via message or ?wkspn_go=.
	( function handleNotificationDeepLink() {
		try {
			var params = new URLSearchParams( window.location.search );
			var go     = params.get( 'wkspn_go' );
			if ( ! go ) {
				return;
			}
			var target = new URL( go, window.location.origin ).href;
			if ( target.replace( /\/$/, '' ) === window.location.href.replace( /\/$/, '' ) ) {
				return;
			}
			params.delete( 'wkspn_go' );
			var clean = window.location.pathname;
			var qs    = params.toString();
			if ( qs ) {
				clean += '?' + qs;
			}
			clean += window.location.hash;
			window.history.replaceState( null, '', clean || '/' );
			window.location.replace( target );
		} catch ( e ) {
			// ignore
		}
	}() );

	if ( 'serviceWorker' in navigator ) {
		navigator.serviceWorker.addEventListener(
			'message',
			function ( event ) {
				var data = event.data || {};
				if ( data.type !== 'wkspn_navigate' || ! data.url ) {
					return;
				}
				try {
					var target = new URL( data.url, window.location.origin ).href;
					if ( target.replace( /\/$/, '' ) !== window.location.href.replace( /\/$/, '' ) ) {
						window.location.href = target;
					}
				} catch ( e ) {
					// ignore
				}
			}
		);
	}

	if ( ! vars.enabled || ! vars.publicKey ) {
		return;
	}

	// -----------------------------------------------------------------------
	// Account link: tie this browser push subscription to the logged-in user.
	// -----------------------------------------------------------------------
	function syncAccountLink( subscription ) {
		if ( ! vars.isLoggedIn || ! subscription || ! subscription.endpoint ) {
			return Promise.resolve();
		}
		return fetch(
			vars.restUrl + '/link-subscription',
			{
				method:  'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'same-origin',
				body: JSON.stringify( { endpoint: subscription.endpoint } ),
			}
		).catch( function () {} );
	}

	function unlinkAccount( subscription ) {
		if ( ! subscription || ! subscription.endpoint ) {
			return Promise.resolve();
		}
		return fetch(
			vars.restUrl + '/unlink-subscription',
			{
				method:  'POST',
				headers: { 'Content-Type': 'application/json' },
				credentials: 'same-origin',
				body: JSON.stringify( { endpoint: subscription.endpoint } ),
			}
		).catch( function () {} );
	}

	function bindLogoutUnlink() {
		var selectors = 'a[href*="action=logout"], a[href*="customer-logout"], .logout a, a.logout';
		document.querySelectorAll( selectors ).forEach(
			function ( el ) {
				el.addEventListener(
					'click',
					function () {
						navigator.serviceWorker.ready.then(
							function ( reg ) {
								return reg.pushManager.getSubscription();
							}
						).then(
							function ( sub ) {
								return unlinkAccount( sub );
							}
						).catch( function () {} );
					}
				);
			}
		);
	}

	function maybeSyncLinkOnLoad() {
		if ( ! vars.isLoggedIn ) {
			return;
		}
		checkExistingSubscription(
			function ( sub ) {
				if ( sub ) {
						syncAccountLink( sub );
				}
			}
		);
	}

	if ( ! ( 'serviceWorker' in navigator ) || ! ( 'PushManager' in window ) ) {
		return;
	}

	// -----------------------------------------------------------------------
	// Synchronous permission guard ? runs before any async code.
	// If the browser's notification permission is no longer 'granted' (user
	// revoked it via site settings or browser UI), wipe the subscribed flag
	// immediately so the popup can re-appear on this page load.
	// -----------------------------------------------------------------------
	if ( 'Notification' in window && Notification.permission !== 'granted' ) {
		localStorage.removeItem( 'wkspn_subscribed' );
		document.cookie = 'wkspn_subscribed=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
	}

	// -----------------------------------------------------------------------
	// Clean up stale SW registrations from previous plugin versions.
	// Only unregister if the SW URL has changed (e.g. after a plugin update),
	// not on every page load ? unregistering every visit resets the push
	// endpoint and causes duplicate subscriber records.
	// -----------------------------------------------------------------------
	navigator.serviceWorker.getRegistrations().then(
		function ( registrations ) {
			registrations.forEach(
				function ( reg ) {
					var scriptUrl = ( reg.active || reg.installing || reg.waiting || {} ).scriptURL || '';
					if ( scriptUrl.indexOf( 'wkspn-sw.js' ) !== -1 && scriptUrl !== vars.swUrl ) {
							reg.unregister();
					}
				}
			);
		}
	);

	// -----------------------------------------------------------------------
	// Page view counter (localStorage)
	// -----------------------------------------------------------------------
	var pageViewKey  = 'wkspn_page_views';
	var currentViews = parseInt( localStorage.getItem( pageViewKey ) || '0', 10 ) + 1;
	localStorage.setItem( pageViewKey, currentViews );

	// -----------------------------------------------------------------------
	// Check existing subscription
	// -----------------------------------------------------------------------
	function checkExistingSubscription( callback ) {
		navigator.serviceWorker.register( vars.swUrl, { scope: '/' } )
			.then(
				function ( reg ) {
					// Force the browser to check for a new service worker version on every
					// page load instead of waiting up to 24 hours. Safe to call every time.
					reg.update();
					return navigator.serviceWorker.ready;
				}
			)
			.then(
				function ( reg ) {
					return reg.pushManager.getSubscription();
				}
			)
			.then(
				function ( sub ) {
					callback( sub );
				}
			)
			.catch(
				function () {
					callback( null );
				}
			);
	}

	// -----------------------------------------------------------------------
	// Subscribed state helpers ? write to both localStorage AND a cookie
	// so clearing one doesn't lose the state.
	// -----------------------------------------------------------------------
	function setSubscribed() {
		localStorage.setItem( 'wkspn_subscribed', '1' );
		// 1-year cookie ? gets cleared when user explicitly unsubscribes.
		var expires     = new Date( Date.now() + 365 * 24 * 60 * 60 * 1000 ).toUTCString();
		document.cookie = 'wkspn_subscribed=1;expires=' + expires + ';path=/;SameSite=Lax';
	}

	function clearSubscribed() {
		localStorage.removeItem( 'wkspn_subscribed' );
		document.cookie = 'wkspn_subscribed=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
	}

	function isSubscribedLocally() {
		if ( localStorage.getItem( 'wkspn_subscribed' ) === '1' ) {
			return true; }
		return /(?:^|;\s*)wkspn_subscribed=1/.test( document.cookie );
	}

	// -----------------------------------------------------------------------
	// Show or hide unsubscribe link
	// -----------------------------------------------------------------------
	function updateUnsubscribeLink( isSubscribed ) {
		if ( ! vars.showUnsub ) {
			return; }
		var container = document.getElementById( 'wkspn-unsub-container' );
		if ( container ) {
			container.style.display = isSubscribed ? 'block' : 'none';
		}
	}

	// -----------------------------------------------------------------------
	// Build and inject the popup
	// -----------------------------------------------------------------------
	function buildPopup() {
		var mount = document.getElementById( 'wkspn-popup-mount' );
		if ( ! mount ) {
			return; }

		var popup     = vars.popup || {};
		var style     = popup.style || 'card';
		var colorMode = popup.colorMode || 'adaptive';
		var position  = popup.position || 'bottom-right';
		var showIcon  = popup.showIcon !== false;

		var iconHtml = '';
		if ( showIcon && style !== 'minimal' && style !== 'bar' ) {
			iconHtml = popup.iconUrl
				? '<img class="wkspn-popup-icon" src="' + escapeHtml( popup.iconUrl ) + '" alt="">'
				: '<div class="wkspn-popup-icon-default">??</div>';
		}

		// Position class (ignored for bar ? its CSS always spans full width).
		var posClass = ( style !== 'bar' && position !== 'bottom-right' )
		? ' wkspn-pos-' + position.replace( 'bottom-', '' )
		: '';

		// Inject custom CSS once.

		var colorClass = ( 'dark' === style ) ? '' : ( ' wkspn-color-' + escapeHtml( colorMode ) );
		mount.innerHTML = '<div id="wkspn-popup" class="wkspn-style-' + escapeHtml( style ) + colorClass + posClass + '" role="dialog" aria-modal="true" aria-label="Notification permission request">'
			+ '<button class="wkspn-popup-dismiss" aria-label="Dismiss" id="wkspn-popup-dismiss">&times;</button>'
			+ iconHtml
			+ '<p class="wkspn-popup-title">' + escapeHtml( popup.title || 'Stay in the Loop!' ) + '</p>'
			+ '<p class="wkspn-popup-body">' + escapeHtml( popup.body || 'Get instant notifications when we publish new content.' ) + '</p>'
			+ '<div class="wkspn-popup-buttons">'
			+ '<button class="wkspn-popup-allow" id="wkspn-allow-btn">' + escapeHtml( popup.allowText || 'Allow Notifications' ) + '</button>'
			+ '<button class="wkspn-popup-deny" id="wkspn-deny-btn">' + escapeHtml( popup.denyText || 'Maybe Later' ) + '</button>'
			+ '</div>'
			+ '</div>';

	mount.style.display = 'block';

	var popupEl = document.getElementById( 'wkspn-popup' );
	if ( popupEl && vars.popupZindex ) {
		popupEl.style.zIndex = vars.popupZindex;
	}

	document.getElementById( 'wkspn-allow-btn' ).addEventListener( 'click', handleAllow );
	document.getElementById( 'wkspn-deny-btn' ).addEventListener( 'click', handleDeny );
	document.getElementById( 'wkspn-popup-dismiss' ).addEventListener( 'click', handleDeny );
}

	function hidePopup() {
		var popup = document.getElementById( 'wkspn-popup' );
		if ( popup ) {
			popup.style.animation  = 'none';
			popup.style.opacity    = '0';
			popup.style.transform  = 'translateY(20px) scale(0.95)';
			popup.style.transition = 'all 0.3s ease';
			setTimeout(
				function () {
					var mount = document.getElementById( 'wkspn-popup-mount' );
					if ( mount ) {
						mount.innerHTML = ''; mount.style.display = 'none'; }
				},
				300
			);
		}
	}

	// -----------------------------------------------------------------------
	// Allow: request permission and subscribe
	// -----------------------------------------------------------------------
	function handleAllow() {
		hidePopup();

		navigator.serviceWorker.register( vars.swUrl, { scope: '/' } )
			.then(
				function () {
					return navigator.serviceWorker.ready; }
			)
			.then(
				function ( reg ) {
					return reg.pushManager.subscribe(
						{
							userVisibleOnly:      true,
							applicationServerKey: urlBase64ToUint8Array( vars.publicKey ),
						}
					);
				}
			)
			.then(
				function ( subscription ) {
					var p256dh = arrayBufferToBase64url( subscription.getKey( 'p256dh' ) );
					var auth   = arrayBufferToBase64url( subscription.getKey( 'auth' ) );

					var body = {
						endpoint: subscription.endpoint,
						p256dh:   p256dh,
						auth:     auth,
					};
					if ( vars.gdprRequired ) {
						body.gdpr_consent = true;
					}

					return fetch(
						vars.restUrl + '/subscribe',
						{
							method:  'POST',
							headers: {
								'Content-Type': 'application/json',
							},
							body: JSON.stringify( body ),
						}
					);
				}
			)
		.then(
			function ( response ) {
				if ( ! response.ok ) {
						return response.text().then(
							function ( body ) {
								console.error( 'WhoKnew Signal: subscribe endpoint returned ' + response.status + ': ' + body );
								throw new Error( 'Subscribe failed: HTTP ' + response.status );
							}
						);
				}
				setSubscribed();
				updateUnsubscribeLink( true );
				return subscription;
			}
		)
		.then(
			function ( sub ) {
				if ( sub ) {
						return syncAccountLink( sub );
				}
			}
		)
			.catch(
				function ( err ) {
					console.warn( 'WhoKnew Signal: subscription failed', err );
				}
			);
	}

	// -----------------------------------------------------------------------
	// Deny: remember dismissal for configurable number of days (0 = show every visit)
	// Stored in both localStorage AND a cookie so a privacy cleaner that
	// wipes one doesn't immediately re-surface the popup.
	// -----------------------------------------------------------------------
	function handleDeny() {
		hidePopup();
		var days = parseInt( vars.dismissDays, 10 );
		if ( isNaN( days ) ) {
			days = 7; }
		if ( days > 0 ) {
			var expires = Date.now() + days * 24 * 60 * 60 * 1000;
			localStorage.setItem( 'wkspn_dismissed_until', expires );
			var cookieDate  = new Date( expires ).toUTCString();
			document.cookie = 'wkspn_dismissed_until=' + expires + ';expires=' + cookieDate + ';path=/;SameSite=Lax';
		} else {
			localStorage.removeItem( 'wkspn_dismissed_until' );
			document.cookie = 'wkspn_dismissed_until=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=/';
		}
	}

	// Read dismissal expiry from localStorage OR cookie, whichever is set.
	function getDismissedUntil() {
		var fromStorage = parseInt( localStorage.getItem( 'wkspn_dismissed_until' ) || '0', 10 );
		if ( fromStorage > Date.now() ) {
			return fromStorage; }
		var match      = document.cookie.match( /(?:^|;\s*)wkspn_dismissed_until=(\d+)/ );
		var fromCookie = match ? parseInt( match[1], 10 ) : 0;
		// Re-sync localStorage if cookie has a future value (e.g. after localStorage clear).
		if ( fromCookie > Date.now() ) {
			localStorage.setItem( 'wkspn_dismissed_until', fromCookie );
			return fromCookie;
		}
		return 0;
	}

	// -----------------------------------------------------------------------
	// Unsubscribe
	// -----------------------------------------------------------------------
	var unsubLink = document.getElementById( 'wkspn-unsubscribe-link' );
	if ( unsubLink ) {
		unsubLink.addEventListener(
			'click',
			function ( e ) {
				e.preventDefault();
				// Use serviceWorker.ready (same as checkExistingSubscription) to guarantee
				// we reach the same registration that holds the push subscription.
				navigator.serviceWorker.ready.then(
					function ( reg ) {
						return reg.pushManager.getSubscription();
					}
				).then(
					function ( sub ) {
						if ( ! sub ) {
								// No browser subscription found ? just clear local state.
								clearSubscribed();
								updateUnsubscribeLink( false );
								return;
						}
						var endpoint = sub.endpoint;
						return sub.unsubscribe().then(
							function ( success ) {
								if ( ! success ) {
									// unsubscribe() returned false ? browser rejected it.
									// Clear local state anyway so the popup can re-appear.
									clearSubscribed();
									updateUnsubscribeLink( false );
									return;
								}
								// Browser unsubscription confirmed ? tell the server and clear state.
								clearSubscribed();
								updateUnsubscribeLink( false );
								return fetch(
									vars.restUrl + '/unsubscribe',
									{
										method:  'POST',
										headers: { 'Content-Type': 'application/json' },
										body:    JSON.stringify( { endpoint: endpoint } ),
									}
								);
							}
						);
					}
				).catch(
					function () {
						// On any error, still clear local state so popup can re-appear.
						clearSubscribed();
						updateUnsubscribeLink( false );
					}
				);
			}
		);
	}

	// -----------------------------------------------------------------------
	// Entry point: decide whether and when to show the popup
	// -----------------------------------------------------------------------
	function maybeShowPopup() {
		// Fast-path: permission not granted means no active browser subscription.
		// Local state was already cleared synchronously at script load.
		if ( 'Notification' in window && Notification.permission !== 'granted' ) {
			if ( Notification.permission !== 'denied' ) {
				proceedWithPopupCheck();
			}
			return;
		}

		// Always verify the browser's actual push subscription state.
		// Handles four cases:
		// 1. Locally flagged AND browser confirms WhoKnew subscription -- stay subscribed.
		// 2. Locally flagged BUT browser revoked -- reset flag, show popup.
		// 3. NOT locally flagged BUT browser has active WhoKnew sub -- silently re-register
		//    with server (self-healing after localStorage/cookie clear or DB loss).
		// 4. Browser has a subscription from a DIFFERENT push plugin -- silently unsubscribe
		//    from the old service and show WhoKnew popup (zero-friction migration).
		checkExistingSubscription(
			function ( sub ) {
				// Only trust the browser's subscription if permission is still granted.
				// Chrome can return a stale sub object briefly after "Reset permission".
				var permissionGranted = 'Notification' in window && Notification.permission === 'granted';
				if ( sub && permissionGranted ) {
					// Check whether this subscription belongs to WhoKnew Signal.
					// If not (or if the key is indeterminate and there's no local
					// WhoKnew record), treat as foreign: unsubscribe silently and
					// show our popup so the visitor can re-enrol with one click.
					if ( ! subscriptionIsOurs( sub ) ) {
						sub.unsubscribe().catch( function () {} ).then( function () {
							clearSubscribed();
							proceedWithPopupCheck();
						} );
						return;
					}

				if ( isSubscribedLocally() ) {
					setSubscribed(); // Refresh cookie expiry.
					updateUnsubscribeLink( true );
					syncAccountLink( sub );
					// Daily heartbeat: silently re-send subscription to the server once
					// per day. This re-activates any DB row that was deactivated by the
					// old user-agent deduplication bug without requiring any user action.
					// Also catches iOS subscription rotations before the push service
					// returns 410. If localStorage was cleared (iOS), last-sync is gone
					// too so the sync fires immediately on the very next visit -- exactly
					// when recovery is most needed.
					syncSubscriptionWithServer( sub );
					return;
				}
				// Local state is gone (both localStorage and cookie were cleared).
				// Don't silently re-register -- the cookie backup handles accidental
				// localStorage clears. If both are gone, let the popup re-appear so
				// the user can consciously re-subscribe with one click.
				}
				// No active browser subscription.
				if ( isSubscribedLocally() ) {
					clearSubscribed(); // Stale flag -- browser revoked the subscription.
				}
				proceedWithPopupCheck();
			}
		);
	}

	function proceedWithPopupCheck() {
		// Dismissed recently? Checks both localStorage and cookie.
		if ( Date.now() < getDismissedUntil() ) {
			return;
		}


		// Page view threshold not met?
		var requiredViews = parseInt( vars.pageViews || 1, 10 );
		if ( currentViews < requiredViews ) {
			return;
		}

		// Delay before showing popup.
		var delay = vars.showDelay ? parseInt( vars.delaySeconds || 5, 10 ) * 1000 : 0;

		setTimeout(
			function () {
				// Verify browser actually supports push before showing.
				checkExistingSubscription(
					function ( sub ) {
						// Only treat an existing subscription as active if permission
						// is still 'granted' -- Chrome can briefly return a stale sub
						// object after the user clicks "Reset permission" before the
						// browser fully cancels it.
						if ( sub && 'Notification' in window && Notification.permission === 'granted' ) {
							// If the subscription belongs to a different push plugin,
							// unsubscribe silently and fall through to show the popup.
					if ( ! subscriptionIsOurs( sub ) ) {
						sub.unsubscribe().catch( function () {} ).then( function () {
							clearSubscribed();
							buildPopup();
						} );
						return;
					}
					setSubscribed();
					updateUnsubscribeLink( true );
					// Local state was cleared (both localStorage and cookie gone) but
					// the browser subscription is still valid. Re-sync with the server
					// to re-activate any deactivated DB row without showing the popup.
					syncSubscriptionWithServer( sub );
					return;
						}
						// Check browser permission state.
						if ( 'Notification' in window && Notification.permission === 'denied' ) {
							return;
						}
						buildPopup();
					}
				);
			},
			delay
		);
	}

	// -----------------------------------------------------------------------
	// Offline banner -- show when the device loses internet connectivity.
	// The banner element is rendered in PHP only when the feature is enabled.
	// -----------------------------------------------------------------------
	( function initOfflineBanner() {
		var banner = vars.offlineBanner;
		if ( ! banner || ! banner.enabled ) {
			return; }
		var el = document.getElementById( 'wkspn-offline-banner' );
		if ( ! el ) {
			return; }

		var isToast    = ( banner.position === 'toast' );
		var toastTimer = null;

		function showBanner() {
			clearTimeout( toastTimer );
			el.style.opacity = '1';
			el.style.display = 'block';
			if ( isToast ) {
				toastTimer = setTimeout( function() {
					el.style.opacity = '0';
					setTimeout( function() {
						el.style.display = 'none';
					}, 400 ); // matches the CSS transition duration
				}, 5000 );
			}
		}
		function hideBanner() {
			clearTimeout( toastTimer );
			el.style.display = 'none';
		}

		window.addEventListener( 'offline', showBanner );
		window.addEventListener( 'online',  hideBanner );

		if ( ! navigator.onLine ) {
			showBanner(); }
	} )();

	if ( document.readyState === 'loading' ) {
		document.addEventListener(
			'DOMContentLoaded',
			function () {
				maybeShowPopup();
				bindLogoutUnlink();
				maybeSyncLinkOnLoad();
			}
		);
	} else {
		maybeShowPopup();
		bindLogoutUnlink();
		maybeSyncLinkOnLoad();
	}

	// -----------------------------------------------------------------------
	// Utilities
	// -----------------------------------------------------------------------

	/**
	 * Silently re-send the current push subscription to the server once per day.
	 *
	 * This is the self-healing heartbeat. The server upsert always sets status =
	 * 'active', so any row that was deactivated (e.g. by the old user-agent
	 * deduplication bug) is automatically re-activated on the next visit without
	 * any user interaction. No welcome notification is sent for existing endpoints.
	 *
	 * Rate-limited to once per 24 hours via localStorage. If localStorage was
	 * cleared (common on iOS), the sync fires immediately on the very next visit --
	 * which is exactly when recovery is needed most.
	 *
	 * @param {PushSubscription} sub Active browser push subscription.
	 */
	function syncSubscriptionWithServer( sub ) {
		var syncKey  = 'wkspn_last_sync';
		var lastSync = parseInt( localStorage.getItem( syncKey ) || '0', 10 );
		var now      = Date.now();
		// 23 hours -- slightly under 24 so drift doesn't skip a day on slow networks.
		if ( now - lastSync < 82800000 ) {
			return;
		}
		var p256dh, auth;
		try {
			p256dh = arrayBufferToBase64url( sub.getKey( 'p256dh' ) );
			auth   = arrayBufferToBase64url( sub.getKey( 'auth' ) );
		} catch ( e ) {
			return;
		}
		fetch(
			vars.restUrl + '/subscribe',
			{
				method:  'POST',
				headers: { 'Content-Type': 'application/json' },
				body:    JSON.stringify( {
					endpoint: sub.endpoint,
					p256dh:   p256dh,
					auth:     auth,
				} ),
			}
		).then( function ( response ) {
			if ( response.ok ) {
				localStorage.setItem( syncKey, String( now ) );
			}
		} ).catch( function () {} );
	}

	/**
	 * Determines whether a PushSubscription belongs to WhoKnew Signal.
	 *
	 * Three possible outcomes:
	 *   true  -- subscription was definitely created with our VAPID key.
	 *   false -- subscription was definitely created with a different key (foreign).
	 *   null  -- key not exposed by this browser; caller should use local state
	 *            as the tiebreaker (locally subscribed = trust it, else treat as foreign).
	 *
	 * @param {PushSubscription} sub       Active browser subscription.
	 * @param {string}           vapidKey  Our VAPID public key (base64url).
	 * @return {boolean}
	 */
	function subscriptionKeyMatchesVapid( sub, vapidKey ) {
		try {
			var keyBuffer = sub.options && sub.options.applicationServerKey;
			if ( ! keyBuffer ) {
				// Browser does not expose applicationServerKey (older subscriptions
				// or certain browser versions). Treat as matching to avoid silently
				// unsubscribing valid subscribers on those browsers.
				return true;
			}
			var existing = arrayBufferToBase64url( keyBuffer );
			function normalise( k ) {
				return k.replace( /=+$/, '' ).replace( /\+/g, '-' ).replace( /\//g, '_' );
			}
			return normalise( existing ) === normalise( vapidKey );
		} catch ( e ) {
			return true;
		}
	}

	/**
	 * Returns true if a subscription belongs to WhoKnew Signal.
	 *
	 * @param {PushSubscription} sub Active browser subscription.
	 * @return {boolean}
	 */
	function subscriptionIsOurs( sub ) {
		return subscriptionKeyMatchesVapid( sub, vars.publicKey );
	}

	function urlBase64ToUint8Array( base64String ) {
		var padding = '='.repeat( ( 4 - base64String.length % 4 ) % 4 );
		var base64  = ( base64String + padding ).replace( /-/g, '+' ).replace( /_/g, '/' );
		var raw     = window.atob( base64 );
		var rawLen  = raw.length;
		var output  = new Uint8Array( rawLen );
		for ( var i = 0; i < rawLen; i++ ) {
			output[i] = raw.charCodeAt( i );
		}
		return output;
	}

	function arrayBufferToBase64url( buffer ) {
		var bytes  = new Uint8Array( buffer );
		var binary = '';
		for ( var i = 0; i < bytes.byteLength; i++ ) {
			binary += String.fromCharCode( bytes[i] );
		}
		return window.btoa( binary ).replace( /\+/g, '-' ).replace( /\//g, '_' ).replace( /=+$/, '' );
	}

	function escapeHtml( str ) {
		var div = document.createElement( 'div' );
		div.appendChild( document.createTextNode( String( str ) ) );
		return div.innerHTML;
	}

} )();
