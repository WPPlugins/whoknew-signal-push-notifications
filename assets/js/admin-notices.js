/**
 * WhoKnew Signal - Admin notices JS.
 *
 * @package WhoKnew_Signal
 */

(function ( $ ) {
	'use strict';

	$( document ).ready(
		function () {
			var data = window.wkspnNotices || {};

			// Upsell notice — 30-day cookie dismissal.
			$( document ).on(
				'click',
				'.wkspn-upsell-notice .notice-dismiss',
				function () {
					var expires     = new Date( Date.now() + ( 30 * 24 * 60 * 60 * 1000 ) ).toUTCString();
					document.cookie = 'wkspn_upsell_dismissed=1; expires=' + expires + '; path=/; SameSite=Lax';
				}
			);

			// Review notice — configurable-hour cookie dismissal.
			$( document ).on(
				'click',
				'.wkspn-review-notice .notice-dismiss',
				function () {
					var hours       = parseInt( data.reviewDismissHours, 10 ) || 720;
					var expires     = new Date( Date.now() + ( hours * 60 * 60 * 1000 ) ).toUTCString();
					document.cookie = 'wkspn_review_dismissed=1; expires=' + expires + '; path=/; SameSite=Lax';
				}
			);

			// Review notice — permanently dismiss on link click.
			$( document ).on(
				'click',
				'.wkspn-review-notice .wkspn-review-link',
				function () {
					if ( ! data.reviewNonce ) {
						return; }
					var currentUrl = window.location.href;
					var sep        = currentUrl.indexOf( '?' ) > -1 ? '&' : '?';
					$.get( currentUrl + sep + 'wkspn-reviewed=1&_wpnonce=' + encodeURIComponent( data.reviewNonce ) );
				}
			);

			// Pro missing notice — permanently dismiss via AJAX.
			$( document ).on(
				'click',
				'.wkspn-pro-missing-notice .notice-dismiss',
				function () {
					if ( ! data.proNonce ) {
						return; }
					$.post(
						ajaxurl,
						{
							action: 'wkspn_dismiss_pro_missing_notice',
							nonce:  data.proNonce,
						}
					);
				}
			);

			// Settings saved inline message after standard form POST.
			if ( window.location.search.indexOf( 'settings-updated' ) > -1 ) {
				var $saveMsg = $( '#wkspn_save_message' );
				if ( $saveMsg.length ) {
					$saveMsg
					.html( '<span style="color:#059669;font-weight:600;font-size:14px;">✓ Settings saved successfully</span>' )
					.css( 'display', 'inline-block' )
					.hide()
					.fadeIn( 300 )
					.delay( 3000 )
					.fadeOut( 300 );
				}
			}
		}
	);

} )( jQuery );
