/**
 * Campaigns tab UI: edit/resend modal, bulk select, and row highlight.
 * Data is passed from PHP via wp_localize_script() as window.wkspnCampaignsData.
 *
 * @package WhoKnew_Signal
 */

(function () {
	var data = window.wkspnCampaignsData || {};

	var overlay   = document.getElementById( 'wkspn-camp-modal-overlay' );
	var closeBtn  = document.getElementById( 'wkspn-camp-modal-close' );
	var cancelBtn = document.getElementById( 'wkspn-camp-modal-cancel' );
	var sendBtn   = document.getElementById( 'wkspn-camp-modal-send' );
	var sendLabel = document.getElementById( 'wkspn-camp-send-label' );
	var spinner   = document.getElementById( 'wkspn-camp-send-spinner' );
	var status    = document.getElementById( 'wkspn-camp-modal-status' );
	var fTitle    = document.getElementById( 'wkspn-camp-edit-title' );
	var fBody     = document.getElementById( 'wkspn-camp-edit-body' );
	var fUrl      = document.getElementById( 'wkspn-camp-edit-url' );
	var fIcon     = document.getElementById( 'wkspn-camp-edit-icon' );
	var audChips  = document.getElementById( 'wkspn-camp-modal-audience-chips' );

	var segMap         = data.segMap || {};
	var currentSegKeys = [];

	if ( ! overlay ) {
		return;
	}

	function renderModalAudience( segKeysJson ) {
		audChips.innerHTML = '';
		var keys;
		try {
			keys = segKeysJson ? JSON.parse( segKeysJson ) : null;
		} catch ( e ) {
			keys = null;
		}
		currentSegKeys = ( keys && keys.length ) ? keys : [];

		if ( ! currentSegKeys.length ) {
			audChips.innerHTML = '<span style="color:#9ca3af;font-style:italic;font-size:12px;">'
				+ ( data.i18n.allSubscribers || 'All subscribers' ) + '</span>';
			if ( sendLabel.querySelector ) {
				sendLabel.textContent = data.i18n.sendToAll || 'Send to All Subscribers';
			}
		} else {
			currentSegKeys.forEach(
				function ( k ) {
					var name           = segMap[ k ] || k;
					var chip           = document.createElement( 'span' );
					chip.textContent   = name;
					chip.style.cssText = 'display:inline-block;background:#eff6ff;color:#1d4ed8;font-size:11px;'
					+ 'font-weight:600;padding:2px 9px;border-radius:20px;margin:1px 3px 1px 0;'
					+ 'white-space:nowrap;border:1px solid #bfdbfe;';
					audChips.appendChild( chip );
				}
			);
			var label             = currentSegKeys.length === 1
				? ( data.i18n.sendToSegment || 'Send to Segment' )
				: ( data.i18n.sendToSegments || 'Send to Segments' );
			sendLabel.textContent = '\uD83D\uDD14 ' + label;
		}
	}

	// Open modal with campaign data.
	document.querySelectorAll( '.wkspn-camp-edit-btn' ).forEach(
		function ( btn ) {
			btn.addEventListener(
				'click',
				function () {
					fTitle.value            = btn.dataset.title || '';
					fBody.value             = btn.dataset.body || '';
					fUrl.value              = btn.dataset.url || '';
					fIcon.value             = btn.dataset.icon || '';
					status.style.display    = 'none';
					sendLabel.style.display = '';
					spinner.style.display   = 'none';
					sendBtn.disabled        = false;
					renderModalAudience( btn.dataset.segmentKeys || '' );
					overlay.style.display = 'flex';
					if ( window.wkspnDeliveryPanelApi && window.jQuery ) {
						var campDelPanel = document.getElementById( 'wkspn-delivery-panel-campaigns' );
						if ( campDelPanel ) {
							window.wkspnDeliveryPanelApi.initPanel( window.jQuery( campDelPanel ) );
						}
					}
					fTitle.focus();
				}
			);
		}
	);

	function closeModal() {
		overlay.style.display = 'none';
	}
	closeBtn.addEventListener( 'click', closeModal );
	cancelBtn.addEventListener( 'click', closeModal );
	overlay.addEventListener(
		'click',
		function ( e ) {
			if ( e.target === overlay ) {
				closeModal();
			}
		}
	);

	function needsLargeSendConfirm() {
		var count     = parseInt( data.activeSubCount, 10 ) || 0;
		var threshold = parseInt( data.largeSendThreshold, 10 ) || 200;
		return ! data.isPro && count >= threshold;
	}

	// Send button handler.
	sendBtn.addEventListener(
		'click',
		function () {
			var title = fTitle.value.trim();
			if ( ! title ) {
				fTitle.focus();
				fTitle.style.borderColor = '#ef4444';
				return;
			}
			var campPanel = document.getElementById( 'wkspn-delivery-panel-campaigns' );
			var deliveryChannel = 'push';
			if ( campPanel && window.wkspnDeliveryPanelApi && window.jQuery ) {
				var $campPanel = window.jQuery( campPanel );
				deliveryChannel = window.wkspnDeliveryPanelApi.getChannel( $campPanel );
				if ( ! window.wkspnDeliveryPanelApi.confirmIfNeeded( $campPanel ) ) {
					return;
				}
			}

			if ( 'sms' !== deliveryChannel && needsLargeSendConfirm() ) {
				var confirmMsg = data.i18n.confirmLargeSend || 'Continue sending?';
				if ( ! window.confirm( confirmMsg ) ) {
					return;
				}
			}
			fTitle.style.borderColor = '#d1d5db';
			sendLabel.style.display  = 'none';
			spinner.style.display    = '';
			sendBtn.disabled         = true;
			status.style.display     = 'none';

			if ( needsLargeSendConfirm() && data.i18n.doNotNavigateAway ) {
				status.style.background = '#fffbeb';
				status.style.color      = '#92400e';
				status.style.border     = '1px solid #fcd34d';
				status.textContent      = data.i18n.doNotNavigateAway;
				status.style.display    = 'block';
			}

			if ( needsLargeSendConfirm() && window.wkspnSendProgress ) {
				window.wkspnSendProgress.start();
			}

			var formData = new FormData();
			formData.append( 'action', 'wkspn_send_campaign' );
			formData.append( 'nonce',  data.nonce );
			formData.append( 'title',  title );
			formData.append( 'body',   fBody.value.trim() );
			formData.append( 'url',    fUrl.value.trim() );
			formData.append( 'icon',   fIcon.value.trim() );
			currentSegKeys.forEach(
				function ( k ) {
					formData.append( 'segment_keys[]', k );
				}
			);
			formData.append( 'delivery_channel', deliveryChannel );
			if ( campPanel && window.wkspnDeliveryPanelApi && window.jQuery ) {
				formData.append( 'sms_body', window.wkspnDeliveryPanelApi.getSmsBody( window.jQuery( campPanel ) ) );
			}

			fetch( data.ajaxUrl, { method: 'POST', body: formData } )
			.then(
				function ( r ) {
					return r.json();
				}
			)
			.then(
				function ( json ) {
					sendLabel.style.display = '';
					spinner.style.display   = 'none';
					sendBtn.disabled        = false;
					if ( json.success ) {
							var isBackground = json.data && json.data.background;
							status.style.background = '#d1fae5';
							status.style.color      = '#065f46';
							status.style.border     = '1px solid #a7f3d0';
							status.textContent      = '\u2705 ' + json.data.message;
							status.style.display    = 'block';
							sendBtn.textContent     = isBackground
						? ( data.i18n.sendingInBackground || 'Sending in background' )
						: '\u2705 Sent!';
							if ( isBackground && window.wkspnSendProgress ) {
								window.wkspnSendProgress.start();
							}
							setTimeout(
								function () {
									location.reload();
								},
								isBackground ? 1500 : 2000
							);
					} else {
						status.style.background = '#fee2e2';
						status.style.color      = '#991b1b';
						status.style.border     = '1px solid #fca5a5';
						status.textContent      = '? ' + ( json.data || ( data.i18n.failedToSend || 'Failed to send.' ) );
						status.style.display    = 'block';
					}
				}
			)
			.catch(
				function () {
					sendLabel.style.display = '';
					spinner.style.display   = 'none';
					sendBtn.disabled        = false;
					status.style.background = '#fee2e2';
					status.style.color      = '#991b1b';
					status.style.border     = '1px solid #fca5a5';
					status.textContent      = '? ' + ( data.i18n.networkError || 'Network error. Please try again.' );
					status.style.display    = 'block';
				}
			);
		}
	);

	// Bulk select.
	var selectAll  = document.getElementById( 'wkspn-camp-select-all' );
	var bulkBar    = document.getElementById( 'wkspn-camp-bulk-bar' );
	var countLabel = document.getElementById( 'wkspn-camp-count' );
	var deselect   = document.getElementById( 'wkspn-camp-deselect' );

	function updateBulk() {
		var checked = document.querySelectorAll( '.wkspn-camp-check:checked' );
		var n       = checked.length;
		if ( n > 0 ) {
			bulkBar.style.display  = 'flex';
			countLabel.textContent = n + ' selected';
		} else {
			bulkBar.style.display = 'none';
		}
		if ( selectAll ) {
			var all                 = document.querySelectorAll( '.wkspn-camp-check' );
			selectAll.checked       = n === all.length && all.length > 0;
			selectAll.indeterminate = n > 0 && n < all.length;
		}
	}

	if ( selectAll ) {
		selectAll.addEventListener(
			'change',
			function () {
				document.querySelectorAll( '.wkspn-camp-check' ).forEach(
					function ( cb ) {
						cb.checked = selectAll.checked;
					}
				);
				updateBulk();
			}
		);
	}

	document.querySelectorAll( '.wkspn-camp-check' ).forEach(
		function ( cb ) {
			cb.addEventListener(
				'change',
				function () {
					var row = cb.closest( 'tr' );
					if ( row ) {
						row.style.background = cb.checked ? '#fef2f2' : '';
					}
					updateBulk();
				}
			);
		}
	);

	if ( deselect ) {
		deselect.addEventListener(
			'click',
			function () {
				document.querySelectorAll( '.wkspn-camp-check' ).forEach(
					function ( cb ) {
						cb.checked = false;
					}
				);
				if ( selectAll ) {
					selectAll.checked       = false;
					selectAll.indeterminate = false;
				}
				updateBulk();
			}
		);
	}
}());
