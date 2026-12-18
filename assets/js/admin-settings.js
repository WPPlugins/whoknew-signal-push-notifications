/**
 * Settings tab UI: style picker, color picker sync, position picker, privacy toggle/copy.
 *
 * @package WhoKnew_Signal
 */

(function () {

	// Style picker card highlighting.
	var styleCards = document.querySelectorAll( '#wkspn-style-picker label[data-style-card]' );
	styleCards.forEach(
		function ( card ) {
			var radio = card.querySelector( 'input[type=radio]' );
			radio.addEventListener(
				'change',
				function () {
					styleCards.forEach(
						function ( c ) {
							var r               = c.querySelector( 'input[type=radio]' );
							c.style.borderColor = r.checked ? '#3b82f6' : '#e5e7eb';
							c.style.background  = r.checked ? '#eff6ff' : '#fafafa';
							c.querySelector( 'div:last-child' ).style.color = r.checked ? '#2563eb' : '#374151';
						}
					);
					var iconRow = document.getElementById( 'wkspn-show-icon-row' );
					if ( iconRow ) {
							var v                 = document.querySelector( '#wkspn-style-picker input:checked' );
							iconRow.style.display = ( v && ( v.value === 'bar' || v.value === 'minimal' ) ) ? 'none' : '';
					}
					var colorModeWrap = document.getElementById( 'wkspn-color-mode-wrap' );
					if ( colorModeWrap ) {
							var checkedStyle = document.querySelector( '#wkspn-style-picker input:checked' );
							colorModeWrap.style.display = ( checkedStyle && ( checkedStyle.value === 'bar' || checkedStyle.value === 'dark' ) ) ? 'none' : '';
					}
				}
			);
		}
	);

	// Sync color picker <-> hex text input.
	document.querySelectorAll( 'input[type="color"][data-target]' ).forEach(
		function ( picker ) {
			var text = document.getElementById( picker.dataset.target );
			if ( ! text ) {
					return;
			}
			picker.addEventListener(
				'input',
				function () {
					text.value = picker.value;
					text.dispatchEvent( new Event( 'input', { bubbles: true } ) );
				}
			);
			text.addEventListener(
				'input',
				function () {
					var v = text.value.trim();
					if ( /^#[0-9A-Fa-f]{6}$/.test( v ) ) {
							picker.value = v;
					}
				}
			);
		}
	);

	// Toggle color rows when "Use theme" changes.
	var themeToggle = document.getElementById( 'wkspn_popup_btn_use_theme' );
	var colorRows   = document.getElementById( 'wkspn-btn-color-rows' );
	if ( themeToggle && colorRows ) {
		themeToggle.addEventListener(
			'change',
			function () {
				colorRows.style.display = themeToggle.checked ? 'none' : '';
			}
		);
	}

	// Position picker card highlighting.
	var posCards = document.querySelectorAll( '#wkspn-pos-picker label[data-pos-card]' );
	posCards.forEach(
		function ( card ) {
			var radio = card.querySelector( 'input[type=radio]' );
			radio.addEventListener(
				'change',
				function () {
					posCards.forEach(
						function ( c ) {
							var r               = c.querySelector( 'input[type=radio]' );
							var dot             = c.querySelector( '.wkspn-pos-dot' );
							var lbl             = c.querySelector( 'div:last-child' );
							c.style.borderColor = r.checked ? '#3b82f6' : '#e5e7eb';
							c.style.background  = r.checked ? '#eff6ff' : '#fafafa';
							if ( lbl ) {
								lbl.style.color = r.checked ? '#2563eb' : '#374151'; }
							if ( dot ) {
								dot.style.background = r.checked ? '#3b82f6' : '#94a3b8'; }
						}
					);
				}
			);
		}
	);

	// Color mode picker card highlighting.
	var colorModeCards = document.querySelectorAll( '#wkspn-color-mode-picker label[data-color-mode-card]' );
	colorModeCards.forEach(
		function ( card ) {
			var radio = card.querySelector( 'input[type=radio]' );
			radio.addEventListener(
				'change',
				function () {
					colorModeCards.forEach(
						function ( c ) {
							var r               = c.querySelector( 'input[type=radio]' );
							c.style.borderColor = r.checked ? '#3b82f6' : '#e5e7eb';
							c.style.background  = r.checked ? '#eff6ff' : '#fafafa';
							c.querySelector( 'div:last-child' ).style.color = r.checked ? '#2563eb' : '#374151';
						}
					);
				}
			);
		}
	);

	// Disable position picker when Bar style is selected.
	document.querySelectorAll( '#wkspn-style-picker input[type=radio]' ).forEach(
		function ( r ) {
			r.addEventListener(
				'change',
				function () {
					var wrap = document.getElementById( 'wkspn-pos-picker-wrap' );
					if ( wrap ) {
						wrap.style.opacity       = ( r.value === 'bar' && r.checked ) ? '0.45' : '1';
						wrap.style.pointerEvents = ( r.value === 'bar' && r.checked ) ? 'none' : '';
					}
				}
			);
		}
	);

	// Privacy section: collapsible toggle.
	var toggle  = document.getElementById( 'wkspn-privacy-toggle' );
	var body    = document.getElementById( 'wkspn-privacy-body' );
	var chevron = document.getElementById( 'wkspn-privacy-chevron' );
	if ( toggle && body ) {
		toggle.addEventListener(
			'click',
			function () {
				var open           = body.style.display !== 'none';
				body.style.display = open ? 'none' : 'block';
				if ( chevron ) {
					chevron.style.transform = open ? 'rotate(0deg)' : 'rotate(180deg)';
				}
				toggle.setAttribute( 'aria-expanded', open ? 'false' : 'true' );
			}
		);
	}

	// Privacy section: copy to clipboard.
	var copyBtn  = document.getElementById( 'wkspn-privacy-copy' );
	var copyMsg  = document.getElementById( 'wkspn-privacy-copy-msg' );
	var textarea = document.getElementById( 'wkspn-privacy-text' );
	if ( copyBtn && textarea ) {
		copyBtn.addEventListener(
			'click',
			function () {
				if ( navigator.clipboard && navigator.clipboard.writeText ) {
					navigator.clipboard.writeText( textarea.value ).then(
						function () {
							if ( copyMsg ) {
									copyMsg.style.display = 'inline';
									setTimeout(
										function () {
											copyMsg.style.display = 'none';
										},
										2500
									);
							}
						}
					);
				} else {
					textarea.select();
					document.execCommand( 'copy' );
					if ( copyMsg ) {
						copyMsg.style.display = 'inline';
						setTimeout(
							function () {
								copyMsg.style.display = 'none';
							},
							2500
						);
					}
				}
			}
		);
	}

	// Z-index override toggle: show/hide value row.
	var zindexToggle = document.getElementById( 'wkspn_popup_zindex_override' );
	var zindexRow    = document.getElementById( 'wkspn_zindex_value_row' );
	if ( zindexToggle && zindexRow ) {
		zindexToggle.addEventListener(
			'change',
			function () {
				zindexRow.style.display = zindexToggle.checked ? '' : 'none';
			}
		);
	}

}());
