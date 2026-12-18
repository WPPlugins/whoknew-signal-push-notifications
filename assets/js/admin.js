/**
 * WhoKnew Signal - Admin JS.
 *
 * @package WhoKnew_Signal
 */

(function ( $ ) {
	'use strict';

	$( document ).ready(
		function () {

			var vars = window.wkspnAdminVars || {};

			// ==========================================
			// Smart scroll — go to top on tab change
			// ==========================================
			if ( 'scrollRestoration' in history ) {
					history.scrollRestoration = 'manual';
			}

			var urlParams   = new URLSearchParams( window.location.search );
			var hasHash     = window.location.hash.length > 0;
			var isTabChange = urlParams.has( 'tab' ) && ! document.referrer.includes( 'whoknew-signal' );

			if ( isTabChange && ! hasHash ) {
				window.scrollTo( 0, 0 );
			}

			$( '.nav-tab' ).on(
				'click',
				function () {
					sessionStorage.setItem( 'wkspn_tab_clicked', '1' );
				}
			);

			if ( sessionStorage.getItem( 'wkspn_tab_clicked' ) === '1' && ! hasHash ) {
				window.scrollTo( 0, 0 );
				sessionStorage.removeItem( 'wkspn_tab_clicked' );
			}

			// ==========================================
			// Move WordPress "Settings saved" notice inline
			// ==========================================
			function moveSaveNotice() {
					$( '.wrap .notice.notice-success, .wrap .updated, .wrap > div.updated, div.updated, .notice.updated' ).each(
						function () {
							var $notice    = $( this );
							var noticeText = $notice.text().trim();
							if ( noticeText.indexOf( 'saved' ) !== -1 || noticeText.indexOf( 'updated' ) !== -1 ) {
										$notice.remove();
										var $saveMsg = $( '#wkspn_save_message' );
								if ( $saveMsg.length ) {
									$saveMsg
									.html( '<span style="color:#059669;font-weight:600;font-size:14px;">' + ( vars.strings && vars.strings.saved ? vars.strings.saved : 'Settings saved successfully' ) + '</span>' )
									.attr( 'style', 'margin-left:15px;display:inline-block !important;opacity:1;' );
									setTimeout(
										function () {
											$saveMsg.fadeOut( 400 ); },
										3000
									);
								}
							}
						}
					);
			}
			setTimeout( moveSaveNotice, 50 );
			setTimeout( moveSaveNotice, 200 );
			setTimeout( moveSaveNotice, 500 );

			// ==========================================
			// Auto-Save: reusable debounced AJAX saver
			// ==========================================

			/**
			 * Wire up a settings form for auto-save on every change.
			 * Hides the submit button and replaces it with an inline status indicator.
			 *
			 * @param {object} cfg  { formId, action, ajaxUrl, nonce, $status, textDelay }
			 */
			function wkspnMakeAutoSaver( cfg ) {
				var $form = $( cfg.formId );
				if ( ! $form.length ) {
					return; }

				var $status   = cfg.$status;
				var ajaxUrl   = cfg.ajaxUrl;
				var action    = cfg.action || '';
				var nonce     = cfg.nonce || '';
				var textDelay = cfg.textDelay || 1500;
				var saveTimer = null;
				var saveXhr   = null;

				// Convert the button area into a pure status indicator.
				// Skip buttons that submit a different form (e.g. push CSV export on Settings).
				$form.find( 'button[type="submit"], input[type="submit"]' ).filter(
					function () {
						var linkedForm = $( this ).attr( 'form' );
						var formId     = $form.attr( 'id' );
						return ! linkedForm || linkedForm === formId;
					}
				).hide();

				function doSave() {
					clearTimeout( saveTimer );
					if ( saveXhr && saveXhr.readyState !== 4 ) {
						saveXhr.abort();
					}
					$status.stop( true ).show().css( { color: '#9ca3af', 'font-weight': '600', 'font-size': '13px' } ).text( 'Saving\u2026' );

					var data     = $form.serializeArray();
					var sent     = {};
					data.forEach(
						function ( d ) {
							sent[ d.name ] = true; }
					);
					// serializeArray() omits unchecked checkboxes; send them explicitly so the
					// server can tell "turned off" apart from "not on this form".
					$form.find( 'input[type="checkbox"][name]:not(:disabled)' ).each(
						function () {
							var name = this.name;
							if ( '[]' === name.slice( -2 ) ) {
								name = name.slice( 0, -2 );
								if ( ! sent[ this.name ] && ! sent[ name ] ) {
									data.push( { name: name, value: '' } );
									sent[ name ] = true;
								}
								return;
							}
							if ( ! sent[ name ] ) {
								data.push( { name: name, value: '0' } );
								sent[ name ] = true;
							}
						}
					);
					var hasAct   = data.some(
						function ( d ) {
							return d.name === 'action'; }
					);
					var hasNonce = data.some(
						function ( d ) {
							return d.name === 'nonce'; }
					);
					if ( ! hasAct && action ) {
						data.push( { name: 'action', value: action } ); }
					if ( ! hasNonce && nonce  ) {
						data.push( { name: 'nonce',  value: nonce  } ); }

					saveXhr = $.post( ajaxUrl, data )
					.done(
						function ( res ) {
							if ( res.success ) {
								$status.css( 'color', '#059669' ).text( '\u2713 Saved' );
								setTimeout(
									function () {
										$status.fadeOut(
											400,
											function () {
																$( this ).text( '' ).show(); }
										); },
									2500
								);
							} else {
								var m = ( res.data && res.data.message ) ? res.data.message
									: ( typeof res.data === 'string' ? res.data : 'Save failed.' );
								$status.css( 'color', '#dc2626' ).text( '\u26A0 ' + m ).show();
							}
						}
					)
					.fail(
						function ( _xhr, textStatus ) {
							if ( 'abort' === textStatus ) {
								return;
							}
							$status.css( 'color', '#dc2626' ).text( '\u26A0 Request failed.' ).show();
						}
					);
				}

			// Debounced for text / URL / textarea typing.
			$form.on(
				'input',
				'input[type="text"], input[type="url"], input[type="email"], input[type="number"], input[type="range"], textarea',
				function () {
					clearTimeout( saveTimer );
					saveTimer = setTimeout( doSave, textDelay );
				}
			);

			// Near-immediate save for toggle/checkbox/select changes (complete values).
			// input[type="hidden"], text and url are included so JS code can call .trigger('change')
			// to force a save after programmatically updating a field (e.g. threshold pills, media picker).
			$form.on(
				'change',
				'input[type="checkbox"], input[type="radio"], input[type="hidden"], input[type="text"], input[type="url"], input[type="color"], select',
				function () {
					clearTimeout( saveTimer );
					saveTimer = setTimeout( doSave, 300 );
				}
			);

			// Manual submit (Enter key, or any remaining button click) still works.
			$form.on(
				'submit',
				function ( e ) {
					e.preventDefault();
					doSave();
				}
			);

			// Expose a debounced save trigger on the form element so external scripts
			// (e.g. Pro admin-pro.js) can force a save without relying on event bubbling.
			$form.data(
				'wkspn-trigger-save',
				function () {
					clearTimeout( saveTimer );
					saveTimer = setTimeout( doSave, 300 );
				}
			);

		}

			// Wire up Settings form.
			wkspnMakeAutoSaver(
				{
					formId:   '#wkspn-settings-form',
					action:   'wkspn_save_settings',
					ajaxUrl:  vars.ajaxurl,
					nonce:    vars.nonce,
					$status:  $( '#wkspn_save_message' ),
				}
			);

			// Wire up Web App / PWA form.
			wkspnMakeAutoSaver(
				{
					formId:   '#wkspn-pwa-form',
					action:   'wkspn_save_pwa_settings',
					ajaxUrl:  vars.ajaxurl,
					nonce:    vars.nonce,
					$status:  $( '#wkspn_pwa_save_message' ),
				}
			);

			// ==========================================
			// Welcome notification field toggle
			// ==========================================
			$( '#wkspn_welcome_enabled' ).on(
				'change',
				function () {
					if ( $( this ).is( ':checked' ) ) {
							$( '#wkspn_welcome_fields' ).slideDown( 300 );
					} else {
						$( '#wkspn_welcome_fields' ).slideUp( 300 );
					}
				}
			).trigger( 'change' );

			// ==========================================
			// VAPID section accordion toggle
			// ==========================================
			$( '#wkspn-vapid-toggle' ).on(
				'click',
				function () {
					var $body    = $( '#wkspn-vapid-body' );
					var $chevron = $( '#wkspn-vapid-chevron' );
					var isOpen   = $body.is( ':visible' );

					if ( isOpen ) {
							$body.slideUp( 220 );
							$chevron.css( 'transform', 'rotate(0deg)' );
							$( this ).attr( 'aria-expanded', 'false' );
					} else {
						$body.slideDown( 220 );
						$chevron.css( 'transform', 'rotate(180deg)' );
						$( this ).attr( 'aria-expanded', 'true' );
					}
				}
			);

			// ==========================================
			// VAPID: checkbox gate for Regenerate button
			// ==========================================
			$( '#wkspn-regen-confirm-check' ).on(
				'change',
				function () {
					var $btn = $( '#wkspn-regen-vapid' );
					if ( $( this ).is( ':checked' ) ) {
							$btn.prop( 'disabled', false )
						.css(
							{
								background: 'linear-gradient(135deg,#ef4444,#dc2626)',
								color:      '#fff',
								cursor:     'pointer',
								'box-shadow': '0 2px 8px rgba(220,38,38,.3)',
								}
						);
					} else {
						$btn.prop( 'disabled', true )
						.css(
							{
								background:   '#f3f4f6',
								color:        '#9ca3af',
								cursor:       'not-allowed',
								'box-shadow': 'none',
							}
						);
					}
				}
			);

			// ==========================================
			// VAPID: Regenerate keys
			// ==========================================
			$( '#wkspn-regen-vapid' ).on(
				'click',
				function () {
					var $confirm = $( '#wkspn-regen-confirm-check' );
					if ( $confirm.length && ! $confirm.is( ':checked' ) ) {
							return;
					}

					var btn          = $( this );
					var originalHtml = btn.html();
					btn.prop( 'disabled', true ).html( '⏳ ' + ( vars.strings ? vars.strings.regenerating || 'Regenerating…' : 'Regenerating…' ) );

					$.post(
						vars.ajaxurl,
						{
							action: 'wkspn_regenerate_vapid',
							nonce:  vars.adminNonce,
						},
						function ( response ) {
							if ( response.success ) {
								location.reload();
							} else {
								var msg = ( response.data && typeof response.data === 'string' ) ? response.data : 'Failed to regenerate keys.';
								btn.html( originalHtml ).prop( 'disabled', false );
								if ( $confirm.length ) {
									$confirm.prop( 'checked', false ).trigger( 'change' );
								}
								$( '#wkspn-vapid-body' ).prepend(
									'<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:12px 16px;margin-bottom:16px;font-size:13px;font-weight:600;color:#dc2626;">⚠️ ' + $( '<span>' ).text( msg ).html() + '</div>'
								);
							}
						}
					).fail(
						function () {
							btn.html( originalHtml ).prop( 'disabled', false );
							alert( 'AJAX request failed. Please try again.' );
						}
					);
				}
			);

			// ==========================================
			// VAPID: Export key backup
			// ==========================================
			$( '#wkspn-export-vapid' ).on(
				'click',
				function () {
					var btn          = $( this );
					var originalHtml = btn.html();
					btn.prop( 'disabled', true ).html( '⏳ Preparing…' );

					$.post(
						vars.ajaxurl,
						{
							action: 'wkspn_export_vapid',
							nonce:  vars.adminNonce,
						},
						function ( response ) {
							if ( response.success ) {
								var json     = JSON.stringify( response.data.backup, null, 2 );
								var blob     = new Blob( [json], { type: 'application/json' } );
								var url      = URL.createObjectURL( blob );
								var filename = response.data.filename || 'vapid-backup.json';

								var link      = document.createElement( 'a' );
								link.href     = url;
								link.download = filename;
								document.body.appendChild( link );
								link.click();
								document.body.removeChild( link );
								URL.revokeObjectURL( url );

								btn.html( '✅ Backup Downloaded' ).css( 'background', 'linear-gradient(135deg,#10b981,#059669)' );
								setTimeout(
									function () {
										btn.html( originalHtml ).css( 'background', '' ).prop( 'disabled', false );
									},
									3000
								);
							} else {
								var msg = ( response.data && typeof response.data === 'string' ) ? response.data : 'Export failed.';
								alert( 'Error: ' + msg );
								btn.html( originalHtml ).prop( 'disabled', false );
							}
						}
					).fail(
						function () {
							alert( 'AJAX request failed. Please try again.' );
							btn.html( originalHtml ).prop( 'disabled', false );
						}
					);
				}
			);

			// ==========================================
			// VAPID: Show / hide restore panel
			// ==========================================
			$( '#wkspn-show-restore' ).on(
				'click',
				function () {
					var $panel = $( '#wkspn-restore-panel' );
					$panel.slideDown( 220 );
					$( this ).hide();
					$( '#wkspn-restore-json' ).focus();
				}
			);

			$( '#wkspn-cancel-restore' ).on(
				'click',
				function () {
					$( '#wkspn-restore-panel' ).slideUp( 220 );
					$( '#wkspn-restore-json' ).val( '' );
					$( '#wkspn-restore-msg' ).hide();
					$( '#wkspn-show-restore' ).show();
				}
			);

			// ==========================================
			// VAPID: Load restore file into textarea
			// ==========================================
			$( '#wkspn-restore-file' ).on(
				'change',
				function () {
					var file = this.files[0];
					if ( ! file ) {
						return; }
					var reader    = new FileReader();
					reader.onload = function ( e ) {
						$( '#wkspn-restore-json' ).val( e.target.result );
					};
					reader.readAsText( file );
				}
			);

			// ==========================================
			// Push subscribers: import CSV (Pro, Settings > Backup & Migration)
			// ==========================================
			$( '#wkspn-push-import-btn' ).on(
				'click',
				function () {
					var file = document.getElementById( 'wkspn-push-import-file' );
					var $result = $( '#wkspn-push-import-result' );

					if ( ! file || ! file.files || ! file.files[0] ) {
						$result.css( { display: 'block', color: '#ef4444' } ).text(
							vars.strings && vars.strings.pushImportChoose
								? vars.strings.pushImportChoose
								: 'Please choose a CSV file first.'
						);
						return;
					}

					if ( ! window.confirm(
						vars.strings && vars.strings.pushImportConfirm
							? vars.strings.pushImportConfirm
							: 'Import this CSV? Existing endpoints will be updated. No welcome notification will be sent.'
					) ) {
						return;
					}

					var $btn = $( this ).prop( 'disabled', true ).text(
						vars.strings && vars.strings.pushImporting ? vars.strings.pushImporting : 'Importing...'
					);
					$result.css( { display: 'block', color: '#94a3b8' } ).text(
						vars.strings && vars.strings.pushImportProcessing
							? vars.strings.pushImportProcessing
							: 'Processing...'
					);

					var formData = new FormData();
					formData.append( 'action', 'wkspn_import_push_subscribers' );
					formData.append( 'nonce', vars.adminNonce );
					formData.append( 'push_csv', file.files[0] );

					$.ajax(
						{
							url:         vars.ajaxurl,
							type:        'POST',
							data:        formData,
							processData: false,
							contentType: false,
							success:     function ( res ) {
								$btn.prop( 'disabled', false ).text(
									vars.strings && vars.strings.pushImportBtn
										? vars.strings.pushImportBtn
										: 'Import'
								);
								if ( res.success ) {
									$result.css( 'color', '#16a34a' ).text( res.data.message || 'Import complete.' );
								} else {
									$result.css( 'color', '#ef4444' ).text( res.data || 'Import failed.' );
								}
							},
							error:       function () {
								$btn.prop( 'disabled', false ).text(
									vars.strings && vars.strings.pushImportBtn
										? vars.strings.pushImportBtn
										: 'Import'
								);
								$result.css( 'color', '#ef4444' ).text(
									vars.strings && vars.strings.pushImportFailed
										? vars.strings.pushImportFailed
										: 'Request failed. Please try again.'
								);
							},
						}
					);
				}
			);

			// ==========================================
			// VAPID: Import (restore) keys
			// ==========================================
			$( '#wkspn-import-vapid' ).on(
				'click',
				function () {
					var json = $( '#wkspn-restore-json' ).val().trim();
					var $msg = $( '#wkspn-restore-msg' );

					if ( ! json ) {
							$msg.html( '⚠️ Please paste or load a backup file first.' )
						.css( { background: '#fef9c3', color: '#854d0e', border: '1px solid #fde68a' } )
						.show();
							return;
					}

					try {
						JSON.parse( json );
					} catch ( e ) {
						$msg.html( '⚠️ Invalid JSON — please check your backup file and try again.' )
						.css( { background: '#fef2f2', color: '#dc2626', border: '1px solid #fecaca' } )
						.show();
						return;
					}

					var btn          = $( this );
					var originalHtml = btn.html();
					btn.prop( 'disabled', true ).html( '⏳ Restoring…' );
					$msg.hide();

					$.post(
						vars.ajaxurl,
						{
							action:      'wkspn_import_vapid',
							nonce:       vars.adminNonce,
							backup_json: json,
						},
						function ( response ) {
							if ( response.success ) {
								$msg.html( '✅ ' + ( response.data.message || 'Keys restored successfully.' ) )
								.css( { background: '#f0fdf4', color: '#065f46', border: '1px solid #bbf7d0' } )
								.show();
								btn.html( '✅ Restored!' ).css( 'background', 'linear-gradient(135deg,#10b981,#059669)' );
								setTimeout(
									function () {
										location.reload(); },
									2000
								);
							} else {
								var errMsg = ( response.data && typeof response.data === 'string' ) ? response.data : 'Restore failed.';
								$msg.html( '⚠️ ' + $( '<span>' ).text( errMsg ).html() )
								.css( { background: '#fef2f2', color: '#dc2626', border: '1px solid #fecaca' } )
								.show();
								btn.html( originalHtml ).prop( 'disabled', false );
							}
						}
					).fail(
						function () {
							$msg.html( '⚠️ AJAX request failed. Please try again.' )
							.css( { background: '#fef2f2', color: '#dc2626', border: '1px solid #fecaca' } )
							.show();
							btn.html( originalHtml ).prop( 'disabled', false );
						}
					);
				}
			);

			// Web App / PWA form is already wired above via wkspnMakeAutoSaver.

			// ==========================================
			// Dashboard: Dismiss iOS note (forever, per user)
			// ==========================================
			$( '#wkspn-ios-note-dismiss' ).on(
				'click',
				function () {
					var $note = $( '#wkspn-ios-note' );
					$note.slideUp(
						250,
						function () {
							$note.remove(); }
					);
					$.post(
						vars.ajaxurl,
						{
							action: 'wkspn_dismiss_ios_note',
							nonce:  vars.adminNonce,
						}
					);
				}
			);

			// ==========================================
			// Dashboard: Subscribe test browser
			// ==========================================
			var testSubscription = null;

			$( '#wkspn-subscribe-test-btn' ).on(
				'click',
				function () {
					var btn = $( this );

					if ( ! ( 'serviceWorker' in navigator ) || ! ( 'PushManager' in window ) ) {
							alert( 'Your browser does not support Web Push notifications.' );
							return;
					}

					if ( ! vars.publicKey ) {
						alert( 'VAPID keys not configured. Please save settings first.' );
						return;
					}

					btn.prop( 'disabled', true ).text( 'Registering…' );

					navigator.serviceWorker.register( vars.swUrl )
					.then(
						function () {
							// Wait for SW to become active before subscribing.
							return navigator.serviceWorker.ready;
						}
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
							testSubscription = subscription;
							btn.text( '✅ Subscribed!' ).css( 'color', '#059669' );
							$( '#wkspn-send-test-btn' ).prop( 'disabled', false );
						}
					)
					.catch(
						function ( err ) {
							btn.prop( 'disabled', false ).text( '1. Subscribe This Browser' );
							alert( 'Failed to subscribe: ' + err.message );
						}
					);
				}
			);

			// ==========================================
			// Dashboard: Send test notification
			// ==========================================
			$( '#wkspn-send-test-btn' ).on(
				'click',
				function () {
					if ( ! testSubscription ) {
							alert( 'Please subscribe this browser first.' );
							return;
					}

					var btn          = $( this );
					var originalText = btn.text();
					var $msg         = $( '#wkspn-test-message' );

					btn.prop( 'disabled', true ).text( vars.strings ? vars.strings.sending : 'Sending…' );

					$.post(
						vars.ajaxurl,
						{
							action:   'wkspn_send_test',
							nonce:    vars.adminNonce,
							endpoint: testSubscription.endpoint,
							p256dh:   arrayBufferToBase64url( testSubscription.getKey( 'p256dh' ) ),
							auth:     arrayBufferToBase64url( testSubscription.getKey( 'auth' ) ),
						},
						function ( response ) {
							if ( response.success ) {
								$msg.html( '<span style="color:#059669;font-weight:600;">' + ( vars.strings ? vars.strings.sent : 'Test notification sent!' ) + '</span>' ).show();
							} else {
								$msg.html( '<span style="color:#dc2626;font-weight:600;">' + ( response.data || ( vars.strings ? vars.strings.sendError : 'Failed.' ) ) + '</span>' ).show();
							}
							btn.prop( 'disabled', false ).text( originalText );
						}
					);
				}
			);

			// ==========================================
			// Dashboard: Send campaign
			// ==========================================
			$( '#wkspn-send-campaign-btn' ).on(
				'click',
				function () {
					var title = $( '#wkspn-campaign-title' ).val().trim();
					if ( ! title ) {
							$( '#wkspn-campaign-title' ).focus();
							return;
					}

					var $deliveryPanel = $( '#wkspn-delivery-panel-dashboard' );
					var deliveryChannel = 'push';
					if ( $deliveryPanel.length && window.wkspnDeliveryPanelApi ) {
						deliveryChannel = window.wkspnDeliveryPanelApi.getChannel( $deliveryPanel );
						if ( ! window.wkspnDeliveryPanelApi.confirmIfNeeded( $deliveryPanel ) ) {
							return;
						}
					}

					var audienceCount = parseInt( vars.activeSubCount, 10 ) || 0;
					if ( 'sms' !== deliveryChannel && needsLargeSendConfirm( audienceCount ) ) {
						var confirmMsg = vars.strings && vars.strings.confirmLargeSend
							? vars.strings.confirmLargeSend
							: 'Continue sending to ' + audienceCount + ' subscribers?';
						if ( ! window.confirm( confirmMsg ) ) {
							return;
						}
					}

				var btn          = $( this );
				var originalText = btn.text();
				var $msg         = $( '#wkspn-campaign-message' );

				btn.prop( 'disabled', true ).text( vars.strings ? vars.strings.sending : 'Sending...' );
				$msg.hide().empty();

				// Always show progress shell and start polling on any send.
				showSyncProgressShell();
				startSendPoll();

				// Warn before leaving while the send is in flight.
				// Removed in .done() / .fail() when we know the outcome.
				wkspnLockPage();
				sendProgressState.sendAjaxInFlight = true;

				var campaignUrl   = $( '#wkspn-campaign-url' ).val().trim();
				if ( ! campaignUrl && window.wkspnDeliveryPanel && window.wkspnDeliveryPanel.siteUrl ) {
					campaignUrl = window.wkspnDeliveryPanel.siteUrl;
				}
				var $imgField     = $( '#wkspn-campaign-image' );
			var campaignImage = $imgField.length ? ( $imgField.val() || '' ).trim() : '';
				var segmentKeys   = [];
				$( '[name="wkspn_segment_keys[]"]' ).each(
					function () {
							segmentKeys.push( $( this ).val() );
					}
				);
				var smsBody = '';
				if ( $deliveryPanel.length && window.wkspnDeliveryPanelApi ) {
					smsBody = window.wkspnDeliveryPanelApi.getSmsBody( $deliveryPanel );
				}

				$.ajax(
					{
						url:     vars.ajaxurl,
						type:    'POST',
						timeout: 300000,
						data:    {
							action:           'wkspn_send_campaign',
							nonce:            vars.adminNonce,
							title:            title,
							body:             $( '#wkspn-campaign-body' ).val(),
							url:              campaignUrl,
							image:            campaignImage,
							segment_keys:     segmentKeys,
							delivery_channel: deliveryChannel,
							sms_body:         smsBody,
						},
					}
				)
				.always(
					function () {
						stopSyncElapsedTimer();
					}
				)
				.done(
					function ( response ) {
						sendProgressState.sendAjaxInFlight = false;
						wkspnUnlockPage();
						if ( response && response.success ) {
							var isBackground = response.data && response.data.background;
							$msg.html( '<span style="color:#059669;font-weight:600;">' + $( '<div>' ).text( response.data.message || '' ).html() + '</span>' ).show();
							if ( isBackground ) {
								btn.data( 'wkspnOriginalText', originalText )
								.prop( 'disabled', false )
								.text( vars.strings && vars.strings.sendingBackground ? vars.strings.sendingBackground : 'Sending in the background' );
								$( '#wkspn-campaign-title' ).val( '' );
								$( '#wkspn-campaign-body' ).val( '' );
								$( '#wkspn-campaign-url' ).val(
									( window.wkspnDeliveryPanel && window.wkspnDeliveryPanel.siteUrl )
										? window.wkspnDeliveryPanel.siteUrl
										: ''
								);
								$( '#wkspn-campaign-image' ).val( '' );
								startSendPoll();
							} else {
								btn.prop( 'disabled', false ).text( originalText );
								pollSendingCampaigns();
							}
						} else {
							var errMsg = ( response && response.data ) ? response.data : ( vars.strings ? vars.strings.sendError : 'Failed.' );
							$msg.html( '<span style="color:#dc2626;font-weight:600;">' + $( '<div>' ).text( errMsg ).html() + '</span>' ).show();
							btn.prop( 'disabled', false ).text( originalText );
							$( '#wkspn-dashboard-send-progress' ).hide().empty();
						}
						setTimeout(
							function () {
								$msg.fadeOut( 300 );
							},
							7000
						);
					}
				)
				.fail(
					function ( jqXHR ) {
						sendProgressState.sendAjaxInFlight = false;
						wkspnUnlockPage();
						var errMsg;
						if ( jqXHR.statusText === 'timeout' || jqXHR.status === 0 ) {
							errMsg = vars.strings && vars.strings.sendTimeout
								? vars.strings.sendTimeout
								: 'The send request timed out. Check the Campaigns tab before refreshing.';
						} else {
							errMsg = vars.strings ? vars.strings.sendError : 'Failed.';
						}
						$msg.html( '<span style="color:#dc2626;font-weight:600;">' + $( '<div>' ).text( errMsg ).html() + '</span>' ).show();
						btn.prop( 'disabled', false ).text( originalText );
						$( '#wkspn-dashboard-send-progress' ).hide().empty();
						pollSendingCampaigns();
						setTimeout(
							function () {
								$msg.fadeOut( 300 );
							},
							10000
						);
					}
				);
				}
			);

			// ==========================================
			// Media Library image picker
			// ==========================================
			var wkspnMediaFrame;
			var wkspnMediaTarget = '';

			$( document ).on(
				'click',
				'.wkspn-media-select',
				function ( e ) {
					e.preventDefault();
					// Always capture the current button's target so multiple buttons work correctly.
					wkspnMediaTarget = $( this ).data( 'target' );

					if ( wkspnMediaFrame ) {
							wkspnMediaFrame.open();
							return;
					}

					wkspnMediaFrame = wp.media(
						{
							title:    'Select or Upload an Image',
							button:   { text: 'Use this image' },
							library:  { type: 'image' },
							multiple: false,
						}
					);

					wkspnMediaFrame.on(
						'select',
						function () {
							var attachment = wkspnMediaFrame.state().get( 'selection' ).first().toJSON();
							var $target    = $( '#' + wkspnMediaTarget );
							$target.val( attachment.url ).trigger( 'change' );

							// Update live icon preview if one exists for this field.
							var previewMap = {
								wkspn_pwa_app_icon_url:             'wkspn-app-icon-preview',
								wkspn_pwa_maskable_icon_url:        'wkspn-maskable-icon-preview',
								wkspn_pwa_splash_icon_url:          'wkspn-splash-icon-preview',
								wkspn_pwa_splash_maskable_icon_url: 'wkspn-splash-maskable-icon-preview',
								wkspn_pwa_monochrome_icon_url:      'wkspn-monochrome-icon-preview',
								wkspn_popup_icon_url:               'wkspn-popup-icon-preview'
							};
							var previewId = previewMap[ wkspnMediaTarget ];
							if ( previewId ) {
								var $img  = $( '#' + previewId );
								var $wrap = $( '#' + previewId + '-wrap' );
								$img.attr( 'src', attachment.url );
								if ( $wrap.length ) {
									$wrap.show();
								}
							}
						}
					);

					wkspnMediaFrame.open();
				}
			);

			// ==========================================
			// Utilities
			// ==========================================
			// Send progress (dock, dashboard, campaigns)
			// ==========================================
			var sendProgressState = {
				history: {},
				pollTimer: null,
				pollInterval: 3000,
				syncElapsedTimer: null,
				sendAjaxInFlight: false, // gates poll from hiding progress while AJAX runs
			};

			// Warn the user before leaving the page while a sync send is running.
			function wkspnBeforeUnload( e ) {
				e.preventDefault();
				e.returnValue = '';
			}
			function wkspnLockPage() {
				window.addEventListener( 'beforeunload', wkspnBeforeUnload );
			}
			function wkspnUnlockPage() {
				window.removeEventListener( 'beforeunload', wkspnBeforeUnload );
			}

			function stopSyncElapsedTimer() {
				if ( sendProgressState.syncElapsedTimer ) {
					window.clearInterval( sendProgressState.syncElapsedTimer );
					sendProgressState.syncElapsedTimer = null;
				}
			}

			function startSyncElapsedTimer( $block ) {
				stopSyncElapsedTimer();
				var started = Date.now();
				sendProgressState.syncElapsedTimer = window.setInterval(
					function () {
						var secs = Math.floor( ( Date.now() - started ) / 1000 );
						$block.find( '.wkspn-sync-elapsed' ).text(
							( vars.strings ? vars.strings.syncSending : 'Sending...' ) + ' ' + secs + 's'
						);
					},
					1000
				);
			}

			function needsLargeSendConfirm( audienceCount ) {
				var count = parseInt( audienceCount, 10 ) || 0;
				var threshold = parseInt( vars.largeSendThreshold, 10 ) || 200;
				return ! vars.isPro && count >= threshold;
			}

			function showSyncProgressShell() {
				var $block   = $( '#wkspn-dashboard-send-progress' );
				var warnHtml = '';
				if ( ! vars.isPro ) {
					var warn    = vars.strings && vars.strings.doNotNavigateAway
						? vars.strings.doNotNavigateAway
						: 'Keep this tab open -- your send is running. Closing or navigating away will stop delivery.';
					var proHint = vars.strings && vars.strings.doNotNavigateAwayPro
						? vars.strings.doNotNavigateAwayPro
						: 'Upgrade to Pro and sends run in the background.';
					var proUrl  = vars.proUrl || 'https://whoknew.io/plugin/whoknew-signal/';
					warnHtml =
						'<div class="wkspn-sync-send-warn">' +
							'<span class="wkspn-sync-send-warn__icon">&#9888;</span>' +
							'<div class="wkspn-sync-send-warn__body">' +
								'<strong>' + $( '<div>' ).text( warn ).html() + '</strong>' +
								'<span class="wkspn-sync-send-warn__pro">' +
									$( '<div>' ).text( proHint ).html() +
									' <a href="' + $( '<div>' ).text( proUrl ).html() + '" target="_blank" rel="noopener noreferrer">' +
										'Learn more &rarr;' +
									'</a>' +
								'</span>' +
							'</div>' +
						'</div>';
				}
				$block.html(
					'<div class="wkspn-dashboard-progress wkspn-sync-send-active">' +
						warnHtml +
						progressBarHtml( 0, 'wkspn-progress--shimmer' ) +
						'<div class="wkspn-send-card__meta">' + ( vars.strings ? vars.strings.syncSending : 'Sending...' ) + '</div>' +
						'<div class="wkspn-sync-elapsed"></div>' +
					'</div>'
				).show();
				startSyncElapsedTimer( $block );
			}

			function formatCount( n ) {
					n = parseInt( n, 10 ) || 0;
					return n.toLocaleString();
			}

			function progressBarHtml( percent, extraClass ) {
				var cls = 'wkspn-progress' + ( extraClass ? ' ' + extraClass : '' );
				return '<div class="' + cls + '"><div class="wkspn-progress__track"><div class="wkspn-progress__fill" style="width:' + percent + '%;"></div></div></div>';
			}

			function campaignKey( campaign ) {
				return ( campaign.channel || 'push' ) + '-' + campaign.id;
			}

			function etaText( campaign ) {
				var id                          = campaignKey( campaign );
				var done                        = ( campaign.sent_count || 0 ) + ( campaign.failed_count || 0 );
				var prev                        = sendProgressState.history[ id ];
				sendProgressState.history[ id ] = { done: done, at: Date.now() };
				if ( ! prev || done <= prev.done ) {
					return '';
				}
				var rate = ( done - prev.done ) / Math.max( 1, ( Date.now() - prev.at ) / 1000 );
				if ( rate <= 0 ) {
					return '';
				}
				var remaining = Math.max( 0, ( campaign.target_count || 0 ) - done );
				var seconds   = Math.round( remaining / rate );
				if ( seconds < 60 ) {
					return '~' + seconds + 's ' + ( vars.strings ? vars.strings.remaining : 'remaining' );
				}
				if ( seconds < 3600 ) {
					return '~' + Math.round( seconds / 60 ) + ' min ' + ( vars.strings ? vars.strings.remaining : 'remaining' );
				}
				return '~' + Math.round( seconds / 3600 ) + ' hr ' + ( vars.strings ? vars.strings.remaining : 'remaining' );
			}

			function renderCampaignCard( campaign ) {
				var done       = ( campaign.sent_count || 0 ) + ( campaign.failed_count || 0 );
				var target     = campaign.target_count || 0;
				var percent    = campaign.percent || 0;
				var failedLine = campaign.failed_count > 0
					? '<div class="wkspn-send-card__failed">' + formatCount( campaign.failed_count ) + ' ' + ( vars.strings ? vars.strings.failedLbl : 'Failed' ) + '</div>'
					: '';
				var eta        = etaText( campaign );
				var channelTag = campaign.channel === 'sms'
					? '<span class="wkspn-send-card__channel">SMS</span> '
					: '';
				return '<div class="wkspn-send-card" data-campaign-id="' + campaign.id + '" data-channel="' + ( campaign.channel || 'push' ) + '">' +
					'<div class="wkspn-send-card__top">' +
						'<strong class="wkspn-send-card__title">' + channelTag + $( '<div>' ).text( campaign.title || '' ).html() + '</strong>' +
						'<span class="wkspn-send-card__pct">' + percent + '%</span>' +
					'</div>' +
					progressBarHtml( percent, 'wkspn-progress--shimmer' ) +
					'<div class="wkspn-send-card__meta">' +
						formatCount( done ) + ' / ' + formatCount( target ) + ' ' + ( vars.strings ? vars.strings.delivered : 'Delivered' ) +
						( eta ? ' &middot; ' + eta : '' ) +
					'</div>' +
					failedLine +
				'</div>';
			}

			function updateDock( campaigns ) {
				var $dock = $( '#wkspn-send-dock' );
				if ( ! $dock.length ) {
					return;
				}
				if ( ! campaigns.length ) {
					$dock.addClass( 'wkspn-send-dock--hidden' );
					$dock.find( '.wkspn-send-dock__list' ).empty();
					stopSendPoll();
					return;
				}
				$dock.removeClass( 'wkspn-send-dock--hidden wkspn-send-dock--complete' );
				$dock.find( '.wkspn-send-dock__list' ).html( campaigns.map( renderCampaignCard ).join( '' ) );
			}

			function updateCampaignRows( campaigns ) {
				var map = {};
				campaigns.forEach(
					function ( c ) {
						if ( c.channel && c.channel !== 'push' ) {
							return;
						}
						map[ c.id ] = c; }
				);
				$( '.wkspn-camp-row[data-campaign-id]' ).each(
					function () {
						var id = parseInt( $( this ).data( 'campaign-id' ), 10 );
						if ( ! map[ id ] ) {
								return;
						}
						var c = map[ id ];
						$( this ).find( '.wkspn-camp-live-sent' ).text( c.sent_count );
						$( this ).find( '.wkspn-camp-live-failed' ).text( c.failed_count );
						$( this ).find( '.wkspn-camp-live-pct' ).text( c.percent + '%' );
						$( this ).find( '.wkspn-progress__fill' ).css( 'width', c.percent + '%' );
					}
				);
			}

			function updateDashboardProgress( campaigns ) {
				var $block = $( '#wkspn-dashboard-send-progress' );
				if ( ! $block.length ) {
					return;
				}
			if ( ! campaigns.length ) {
				// Don't wipe the progress shell while the send AJAX is still in flight --
				// the campaign record may not exist on the server yet.
				if ( sendProgressState.sendAjaxInFlight ) {
					return;
				}
				$block.hide().empty();
				var $sendBtn = $( '#wkspn-send-campaign-btn' );
				if ( $sendBtn.data( 'wkspnOriginalText' ) ) {
					$sendBtn.text( $sendBtn.data( 'wkspnOriginalText' ) ).removeData( 'wkspnOriginalText' );
				}
				return;
			}
				var c = campaigns[ campaigns.length - 1 ];
				var warnHtml = '';
				if ( ! vars.isPro && c.target_count >= ( parseInt( vars.largeSendThreshold, 10 ) || 200 ) ) {
					var warn = vars.strings && vars.strings.doNotNavigateAway
						? vars.strings.doNotNavigateAway
						: '';
					if ( warn ) {
						warnHtml = '<span class="wkspn-dashboard-progress__warn">' + $( '<div>' ).text( warn ).html() + '</span>';
					}
				}
				$block.html(
					'<div class="wkspn-dashboard-progress">' +
						warnHtml +
						'<strong>' + $( '<div>' ).text( c.title || '' ).html() + '</strong>' +
						progressBarHtml( c.percent, 'wkspn-progress--shimmer' ) +
						'<div class="wkspn-send-card__meta">' + formatCount( c.sent_count + c.failed_count ) + ' / ' + formatCount( c.target_count ) + '</div>' +
						'<div class="wkspn-sync-elapsed"></div>' +
					'</div>'
				).show();
			}

			function updateTabBadge( count ) {
				$( '.nav-tab' ).each(
					function () {
						var href = $( this ).attr( 'href' ) || '';
						if ( href.indexOf( 'tab=campaigns' ) === -1 ) {
									return;
						}
						var base = $( this ).text().replace( /\(\d+\)$/, '' ).trim();
						$( this ).text( count > 0 ? base + ' (' + count + ')' : base );
					}
				);
			}

			function pollSendingCampaigns() {
				$.post(
					vars.ajaxurl,
					{
						action: 'wkspn_get_sending_campaigns',
						nonce: vars.adminNonce,
					},
					function ( response ) {
						if ( ! response || ! response.success ) {
							return;
						}
						var campaigns = response.data || [];
						updateDock( campaigns );
						updateCampaignRows( campaigns );
						updateDashboardProgress( campaigns );
						updateTabBadge( campaigns.length );
					}
				);
			}

			function startSendPoll() {
				if ( sendProgressState.pollTimer ) {
					window.clearInterval( sendProgressState.pollTimer );
					sendProgressState.pollTimer = null;
				}
				pollSendingCampaigns();
				sendProgressState.pollTimer = window.setInterval( pollSendingCampaigns, sendProgressState.pollInterval );
				if ( window.wkspnAdminBarPollStart ) {
					window.wkspnAdminBarPollStart();
				}
			}

			function stopSendPoll() {
				if ( sendProgressState.pollTimer ) {
					window.clearInterval( sendProgressState.pollTimer );
					sendProgressState.pollTimer = null;
				}
			}

			$( document ).on(
				'click',
				'.wkspn-send-dock__toggle',
				function () {
					var $dock     = $( '#wkspn-send-dock' );
					var collapsed = $dock.toggleClass( 'wkspn-send-dock--collapsed' ).hasClass( 'wkspn-send-dock--collapsed' );
					$( this ).attr( 'aria-expanded', collapsed ? 'false' : 'true' ).text( collapsed ? '\u25B8' : '\u25BE' );
					sessionStorage.setItem( 'wkspn_dock_collapsed', collapsed ? '1' : '0' );
				}
			);

			if ( sessionStorage.getItem( 'wkspn_dock_collapsed' ) === '1' ) {
				$( '#wkspn-send-dock' ).addClass( 'wkspn-send-dock--collapsed' );
			}

			if ( vars.sendingCount > 0 ) {
					startSendPoll();
			}

			window.wkspnSendProgress = {
				start: startSendPoll,
				poll: pollSendingCampaigns,
			};

			// ==========================================
			function urlBase64ToUint8Array( base64String ) {
					var padding = '='.repeat( ( 4 - base64String.length % 4 ) % 4 );
					var base64  = ( base64String + padding ).replace( /-/g, '+' ).replace( /_/g, '/' );
					var raw     = window.atob( base64 );
				var rawLen      = raw.length;
				var output      = new Uint8Array( rawLen );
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

		}
	);

} )( jQuery );
