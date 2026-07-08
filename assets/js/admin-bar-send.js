/**
 * WhoKnew Signal - Admin bar send progress JS.
 *
 * @package WhoKnew_Signal
 */

(function ( $ ) {
	'use strict';

	var cfg          = window.wkspnAdminBarSend || {};
	var pollTimer    = null;
	var pollInterval = 8000;

	function updateAdminBar( campaigns ) {
		var $node = $( '#wp-admin-bar-wkspn-sending' );
		if ( ! campaigns.length ) {
			$node.remove();
			stopPoll();
			return;
		}

		var label = campaigns.length === 1
			? ( cfg.strings && cfg.strings.sendingOne ? cfg.strings.sendingOne : 'Sending 1 campaign' )
			: ( cfg.strings && cfg.strings.sendingMany
				? cfg.strings.sendingMany.replace( '%d', campaigns.length )
				: 'Sending ' + campaigns.length + ' campaigns' );

		if ( ! $node.length ) {
			if ( typeof wp !== 'undefined' && wp.adminBar && wp.adminBar.addNode ) {
				wp.adminBar.addNode(
					{
						id: 'wkspn-sending',
						title: '<span class="wkspn-ab-pulse"></span> ' + label,
						href: cfg.campaignsUrl || '#',
						meta: { class: 'wkspn-ab-sending' },
					}
				);
				$node = $( '#wp-admin-bar-wkspn-sending' );
			}
		}

		if ( $node.length ) {
			$node.find( '.ab-item' ).first().html( '<span class="wkspn-ab-pulse"></span> ' + label );
		}

		$( '[id^="wp-admin-bar-wkspn-sending-"]' ).remove();
		campaigns.forEach(
			function ( c ) {
				if ( typeof wp !== 'undefined' && wp.adminBar && wp.adminBar.addNode ) {
						wp.adminBar.addNode(
							{
								parent: 'wkspn-sending',
								id: 'wkspn-sending-' + ( c.channel || 'push' ) + '-' + c.id,
								title: c.title + ' (' + c.percent + '%)',
								href: cfg.campaignsUrl || '#',
							}
						);
				}
			}
		);
	}

	function poll() {
		if ( ! cfg.ajaxurl || ! cfg.adminNonce ) {
			return;
		}
		$.post(
			cfg.ajaxurl,
			{
				action: 'wkspn_get_sending_campaigns',
				nonce: cfg.adminNonce,
			},
			function ( response ) {
				if ( ! response || ! response.success ) {
					return;
				}
				var campaigns = response.data || [];
				updateAdminBar( campaigns );
				if ( ! campaigns.length ) {
					stopPoll();
				}
			}
		);
	}

	function startPoll() {
		if ( pollTimer ) {
			return;
		}
		poll();
		pollTimer = window.setInterval( poll, pollInterval );
	}

	function stopPoll() {
		if ( pollTimer ) {
			window.clearInterval( pollTimer );
			pollTimer = null;
		}
	}

	$(
		function () {
			if ( cfg.hasSending || $( '#wp-admin-bar-wkspn-sending' ).length ) {
					startPoll();
			}
		}
	);

	window.wkspnAdminBarPollStart = startPoll;

}( jQuery ) );
