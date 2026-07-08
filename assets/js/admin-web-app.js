/**
 * Web App (PWA) tab UI: color picker sync, mockup updates, display/orientation
 * card pickers, PWA toggle dependency, icon previews.
 *
 * @package WhoKnew_Signal
 */

(function () {

	// Live color mockup update.
	function updateMockups() {
		var themeEl1    = document.getElementById( 'wkspn-theme-bar-standalone' );
		var themeEl2    = document.getElementById( 'wkspn-theme-bar-browser' );
		var bgEl        = document.getElementById( 'wkspn-bg-splash' );
		var themePicker = document.getElementById( 'wkspn_pwa_theme_color_picker' );
		var bgPicker    = document.getElementById( 'wkspn_pwa_bg_color_picker' );
		if ( themeEl1 && themePicker ) {
			themeEl1.style.background = themePicker.value; }
		if ( themeEl2 && themePicker ) {
			themeEl2.style.background = themePicker.value; }
		if ( bgEl && bgPicker ) {
			bgEl.style.background = bgPicker.value; }
	}

	// Sync color picker <-> text input + live mockup.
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
					updateMockups();
				}
			);
			text.addEventListener(
				'input',
				function () {
					var v = text.value.trim();
					if ( /^#[0-9A-Fa-f]{6}$/.test( v ) ) {
							picker.value = v;
							updateMockups();
					}
				}
			);
		}
	);

	// Display mode card highlighting.
	var displayCards = document.querySelectorAll( '#wkspn-display-picker label[data-display-card]' );
	displayCards.forEach(
		function ( card ) {
			var radio = card.querySelector( 'input[type=radio]' );
			radio.addEventListener(
				'change',
				function () {
					displayCards.forEach(
						function ( c ) {
							var r                                        = c.querySelector( 'input[type=radio]' );
							c.style.borderColor                          = r.checked ? '#3b82f6' : '#e5e7eb';
							c.style.background                           = r.checked ? '#eff6ff' : '#fafafa';
							c.querySelectorAll( 'div' )[ 1 ].style.color = r.checked ? '#2563eb' : '#374151';
						}
					);
				}
			);
		}
	);

	// Orientation radio card highlighting.
	var orientRadios = document.querySelectorAll( 'input[name="wkspn_pwa[orientation]"]' );
	orientRadios.forEach(
		function ( r ) {
			r.addEventListener(
				'change',
				function () {
					orientRadios.forEach(
						function ( rb ) {
							var lbl               = rb.closest( 'label' );
							var on                = rb.checked;
							lbl.style.borderColor = on ? '#3b82f6' : '#e5e7eb';
							lbl.style.background  = on ? '#eff6ff' : '#fafafa';
							lbl.style.color       = on ? '#2563eb' : '#374151';
						}
					);
				}
			);
		}
	);

	// Offline caching cards depend on the PWA toggle being enabled.
	var pwaToggle      = document.getElementById( 'wkspn_pwa_enabled' );
	var cachingCard    = document.getElementById( 'wkspn-offline-caching-card' );
	var installCard    = document.getElementById( 'wkspn-install-shortcode-card' );
	var proCachingCard = document.getElementById( 'wkspn-pro-caching-card' );
	var cachingNotice  = document.getElementById( 'wkspn-caching-requires-pwa' );
	var installNotice  = document.getElementById( 'wkspn-install-requires-pwa' );

	function syncPwaDependentCards() {
		if ( ! pwaToggle ) {
			return;
		}
		var enabled = pwaToggle.checked;

		[ cachingCard, installCard, proCachingCard ].forEach(
			function ( card ) {
				if ( ! card ) {
						return;
				}
				card.style.opacity       = enabled ? '1' : '0.45';
				card.style.pointerEvents = enabled ? '' : 'none';
			}
		);

		if ( cachingNotice ) {
			cachingNotice.style.display = enabled ? 'none' : '';
		}
		if ( installNotice ) {
			installNotice.style.display = enabled ? 'none' : '';
		}
	}

	if ( pwaToggle ) {
		pwaToggle.addEventListener( 'change', syncPwaDependentCards );
		syncPwaDependentCards();
	}

	// Install on Phones accordion toggle.
	var installToggle  = document.getElementById( 'wkspn-install-toggle' );
	var installBody    = document.getElementById( 'wkspn-install-body' );
	var installChevron = document.getElementById( 'wkspn-install-chevron' );

	if ( installToggle && installBody ) {
		installToggle.addEventListener(
			'click',
			function () {
				var isOpen = installBody.style.display !== 'none';
				installBody.style.display = isOpen ? 'none' : 'block';
				installToggle.setAttribute( 'aria-expanded', isOpen ? 'false' : 'true' );
				if ( installChevron ) {
					installChevron.style.transform = isOpen ? 'rotate(0deg)' : 'rotate(180deg)';
				}
			}
		);
	}

	var desktopBehaviorSelect = document.getElementById( 'wkspn_install_desktop_behavior' );
	var desktopMessageRow     = document.getElementById( 'wkspn_install_desktop_message_row' );

	if ( desktopBehaviorSelect && desktopMessageRow ) {
		desktopBehaviorSelect.addEventListener(
			'change',
			function () {
				desktopMessageRow.style.display = desktopBehaviorSelect.value === 'message' ? '' : 'none';
			}
		);
	}

	var preflightCheckbox = document.getElementById( 'wkspn_install_preflight' );
	var preflightTextRow  = document.getElementById( 'wkspn_install_preflight_text_row' );
	var preflightTextInput = document.getElementById( 'wkspn_install_preflight_text' );
	var previewPreflight  = document.getElementById( 'wkspn-install-preview-preflight' );
	var preflightDefault  = preflightTextInput ? preflightTextInput.defaultValue : '';

	function updatePreflightPreview() {
		if ( ! previewPreflight ) {
			return;
		}
		var show = preflightCheckbox && preflightCheckbox.checked;
		previewPreflight.hidden = ! show;
		if ( show && preflightTextInput ) {
			previewPreflight.textContent = preflightTextInput.value || preflightDefault;
		}
	}

	function togglePreflightTextRow() {
		if ( preflightTextRow && preflightCheckbox ) {
			preflightTextRow.style.display = preflightCheckbox.checked ? '' : 'none';
		}
		updatePreflightPreview();
	}

	if ( preflightCheckbox ) {
		preflightCheckbox.addEventListener( 'change', togglePreflightTextRow );
	}
	if ( preflightTextInput ) {
		preflightTextInput.addEventListener( 'input', updatePreflightPreview );
	}

	// Install shortcode: copy, popover, preview.
	var shortcodeField = document.getElementById( 'wkspn-install-shortcode-field' );
	var copyBtn        = document.getElementById( 'wkspn-install-shortcode-copy' );
	var infoBtn        = document.getElementById( 'wkspn-install-shortcode-info' );
	var popover        = document.getElementById( 'wkspn-install-shortcode-popover' );
	var previewWrap    = document.getElementById( 'wkspn-install-preview-wrap' );
	var previewHost    = document.getElementById( 'wkspn-install-preview-host' );
	var previewIos     = document.getElementById( 'wkspn-install-preview-ios' );
	var previewAndroid = document.getElementById( 'wkspn-install-preview-android' );
	var iosLabelInput  = document.getElementById( 'wkspn_install_btn_ios_label' );
	var androidLabelInput = document.getElementById( 'wkspn_install_btn_android_label' );
	var styleSelect    = document.getElementById( 'wkspn_install_btn_style' );
	var contrastSelect = document.getElementById( 'wkspn_install_contrast' );
	var layoutSelect   = document.getElementById( 'wkspn_install_btn_layout' );
	var alignSelect    = document.getElementById( 'wkspn_install_btn_align' );
	var themePicker    = document.getElementById( 'wkspn_pwa_theme_color_picker' );
	var previewBgBtns  = document.querySelectorAll( '.wkspn-install-preview-bg' );

	function replacePrefixedClass( el, prefix, value ) {
		if ( ! el ) {
			return;
		}
		el.classList.forEach(
			function ( cls ) {
				if ( cls.indexOf( prefix ) === 0 ) {
					el.classList.remove( cls );
				}
			}
		);
		el.classList.add( prefix + value );
	}

	function resolvePreviewStylePreset( host, style ) {
		host.classList.forEach(
			function ( cls ) {
				if ( cls.indexOf( 'wkspn-install-preset--' ) === 0 ) {
					host.classList.remove( cls );
				}
			}
		);

		if ( style === 'auto' || style === 'default' || style === 'ccla' ) {
			if ( host.classList.contains( 'wkspn-install--on-dark' ) ) {
				host.classList.add( 'wkspn-install-preset--default-dark' );
			} else {
				host.classList.add( 'wkspn-install-preset--default-light' );
			}
		} else {
			host.classList.add( 'wkspn-install-preset--' + style );
		}
	}

	function updateInstallPreview() {
		if ( ! previewHost ) {
			return;
		}

		var style    = styleSelect ? styleSelect.value : 'auto';
		var contrast = contrastSelect ? contrastSelect.value : 'auto';
		var layout   = layoutSelect ? layoutSelect.value : 'auto';
		var align    = alignSelect ? alignSelect.value : 'center';
		var bgMode   = previewHost.getAttribute( 'data-bg-mode' ) || 'dark';

		replacePrefixedClass( previewHost, 'wkspn-install-wrap--style-', style );
		replacePrefixedClass( previewHost, 'wkspn-install-wrap--contrast-', contrast );
		replacePrefixedClass( previewHost, 'wkspn-install-wrap--layout-', layout );
		replacePrefixedClass( previewHost, 'wkspn-install-wrap--align-', align );

		previewHost.classList.remove( 'wkspn-install--on-dark', 'wkspn-install--on-light' );
		if ( contrast === 'light' ) {
			previewHost.classList.add( 'wkspn-install--on-light' );
		} else if ( contrast === 'dark' ) {
			previewHost.classList.add( 'wkspn-install--on-dark' );
		} else {
			previewHost.classList.add( bgMode === 'light' ? 'wkspn-install--on-light' : 'wkspn-install--on-dark' );
		}

		if ( themePicker ) {
			previewHost.style.setProperty( '--wkspn-brand-color', themePicker.value );
		}

		if ( style === 'theme' ) {
			previewHost.style.color = bgMode === 'light' ? '#111827' : '#ffffff';
		} else {
			previewHost.style.color = '';
		}

		resolvePreviewStylePreset( previewHost, style );
	}

	function copyShortcode( text ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( text );
		} else if ( shortcodeField ) {
			shortcodeField.select();
			document.execCommand( 'copy' );
		}
	}

	if ( copyBtn && shortcodeField ) {
		copyBtn.addEventListener(
			'click',
			function () {
				copyShortcode( shortcodeField.value );
				copyBtn.textContent = 'Copied!';
				setTimeout(
					function () {
						copyBtn.textContent = 'Copy';
					},
					1500
				);
			}
		);
	}

	document.querySelectorAll( '.wkspn-install-copy-example' ).forEach(
		function ( btn ) {
			btn.addEventListener(
				'click',
				function () {
					var sc = btn.getAttribute( 'data-shortcode' ) || '[wkspn_install_buttons]';
					if ( shortcodeField ) {
						shortcodeField.value = sc;
					}
					copyShortcode( sc );
				}
			);
		}
	);

	if ( infoBtn && popover ) {
		infoBtn.addEventListener(
			'click',
			function ( e ) {
				e.stopPropagation();
				var open = popover.hidden;
				popover.hidden = ! open;
				infoBtn.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
			}
		);
		document.addEventListener(
			'click',
			function ( e ) {
				if ( popover.hidden ) {
					return;
				}
				if ( ! popover.contains( e.target ) && e.target !== infoBtn && ! infoBtn.contains( e.target ) ) {
					popover.hidden = true;
					infoBtn.setAttribute( 'aria-expanded', 'false' );
				}
			}
		);
		document.addEventListener(
			'keydown',
			function ( e ) {
				if ( e.key === 'Escape' && ! popover.hidden ) {
					popover.hidden = true;
					infoBtn.setAttribute( 'aria-expanded', 'false' );
				}
			}
		);
	}

	function updateInstallPreviewLabels() {
		if ( previewIos && iosLabelInput ) {
			var iosSpan = previewIos.querySelector( '.wkspn-install-preview-label' );
			if ( iosSpan ) {
				iosSpan.textContent = iosLabelInput.value || 'Add to iPhone';
			}
		}
		if ( previewAndroid && androidLabelInput ) {
			var andSpan = previewAndroid.querySelector( '.wkspn-install-preview-label' );
			if ( andSpan ) {
				andSpan.textContent = androidLabelInput.value || 'Add to Android';
			}
		}
	}

	function setPreviewBg( mode ) {
		if ( ! previewWrap || ! previewHost ) {
			return;
		}
		previewHost.setAttribute( 'data-bg-mode', mode );
		if ( mode === 'light' ) {
			previewWrap.style.background = '#f8fafc';
		} else {
			previewWrap.style.background = '#1e293b';
		}
		previewBgBtns.forEach(
			function ( btn ) {
				var on = btn.getAttribute( 'data-bg' ) === mode;
				btn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
				btn.classList.toggle( 'button-primary', on );
				btn.classList.toggle( 'button-secondary', ! on );
			}
		);
		updateInstallPreview();
	}

	previewBgBtns.forEach(
		function ( btn ) {
			btn.addEventListener(
				'click',
				function () {
					setPreviewBg( btn.getAttribute( 'data-bg' ) || 'dark' );
				}
			);
		}
	);

	if ( iosLabelInput ) {
		iosLabelInput.addEventListener( 'input', updateInstallPreviewLabels );
	}
	if ( androidLabelInput ) {
		androidLabelInput.addEventListener( 'input', updateInstallPreviewLabels );
	}

	[ styleSelect, contrastSelect, layoutSelect, alignSelect ].forEach(
		function ( select ) {
			if ( select ) {
				select.addEventListener( 'change', updateInstallPreview );
			}
		}
	);

	if ( themePicker ) {
		themePicker.addEventListener( 'input', updateInstallPreview );
	}

	setPreviewBg( 'dark' );
	updateInstallPreviewLabels();
	togglePreflightTextRow();

	var androidMock      = document.getElementById( 'wkspn-install-android-mock' );
	var androidMockName  = document.getElementById( 'wkspn-android-mock-name' );
	var androidMockUrl   = document.getElementById( 'wkspn-android-mock-url' );
	var androidMockIcon  = document.getElementById( 'wkspn-android-mock-icon' );
	var appNameInput     = document.getElementById( 'wkspn_app_name' );
	var appIconInput     = document.getElementById( 'wkspn_pwa_app_icon_url' );
	var coachIcons       = document.querySelectorAll( '.wkspn-install-coach-app-icon' );

	function getPreviewAppName() {
		if ( appNameInput && appNameInput.value.trim() ) {
			return appNameInput.value.trim();
		}
		if ( window.wkspnInstallVars && wkspnInstallVars.appFullName ) {
			return wkspnInstallVars.appFullName;
		}
		return '';
	}

	function updateInstallPreviewAppIdentity() {
		var name = getPreviewAppName();
		if ( androidMockName && name ) {
			androidMockName.textContent = name;
		}
		if ( appIconInput ) {
			var iconUrl = appIconInput.value.trim();
			if ( androidMockIcon ) {
				if ( androidMockIcon.tagName === 'IMG' ) {
					if ( iconUrl ) {
						androidMockIcon.src = iconUrl;
						androidMockIcon.hidden = false;
					} else {
						androidMockIcon.removeAttribute( 'src' );
						androidMockIcon.hidden = true;
					}
				}
			}
			coachIcons.forEach(
				function ( img ) {
					if ( iconUrl ) {
						img.src = iconUrl;
						img.hidden = false;
					} else {
						img.hidden = true;
					}
				}
			);
		}
	}

	function openAndroidInstallMock() {
		if ( ! androidMock ) {
			return;
		}
		updateInstallPreviewAppIdentity();
		androidMock.hidden = false;
		androidMock.setAttribute( 'aria-hidden', 'false' );
		document.body.classList.add( 'wkspn-install-coach-open' );
	}

	function closeAndroidInstallMock() {
		if ( ! androidMock ) {
			return;
		}
		androidMock.hidden = true;
		androidMock.setAttribute( 'aria-hidden', 'true' );
		if ( ! document.getElementById( 'wkspn-install-coach' ) || document.getElementById( 'wkspn-install-coach' ).hidden ) {
			document.body.classList.remove( 'wkspn-install-coach-open' );
		}
	}

	if ( previewAndroid ) {
		previewAndroid.addEventListener(
			'click',
			function () {
				openAndroidInstallMock();
			}
		);
	}

	if ( androidMock ) {
		androidMock.querySelectorAll( '[data-wkspn-android-mock-close]' ).forEach(
			function ( btn ) {
				btn.addEventListener( 'click', closeAndroidInstallMock );
			}
		);
	}

	document.addEventListener(
		'keydown',
		function ( e ) {
			if ( e.key === 'Escape' && androidMock && ! androidMock.hidden ) {
				closeAndroidInstallMock();
			}
		}
	);

	if ( appNameInput ) {
		appNameInput.addEventListener( 'input', updateInstallPreviewAppIdentity );
	}
	if ( appIconInput ) {
		appIconInput.addEventListener( 'input', updateInstallPreviewAppIdentity );
		appIconInput.addEventListener( 'change', updateInstallPreviewAppIdentity );
	}

	updateInstallPreviewAppIdentity();

	// Live character counter for short name.
	var shortInput   = document.getElementById( 'wkspn_app_short_name' );
	var shortCounter = document.getElementById( 'wkspn-short-name-count' );
	if ( shortInput && shortCounter ) {
		shortInput.addEventListener(
			'input',
			function () {
				shortCounter.textContent = this.value.length;
				shortCounter.style.color = this.value.length > 10 ? '#f59e0b' : '#9ca3af';
			}
		);
	}

	// Live icon preview -- app icon.
	if ( appIconInput ) {
		appIconInput.addEventListener(
			'change',
			function () {
				updatePreview( 'wkspn-app-icon-preview', 'wkspn-app-icon-preview-wrap', this.value );
			}
		);
	}

	// Live icon preview -- splash icon.
	var splashInput = document.getElementById( 'wkspn_pwa_splash_icon_url' );
	if ( splashInput ) {
		splashInput.addEventListener(
			'change',
			function () {
				updatePreview( 'wkspn-splash-icon-preview', 'wkspn-splash-icon-preview-wrap', this.value );
			}
		);
	}

	// Live icon preview -- maskable icon.
	var maskableInput = document.getElementById( 'wkspn_pwa_maskable_icon_url' );
	if ( maskableInput ) {
		maskableInput.addEventListener(
			'change',
			function () {
				updatePreview( 'wkspn-maskable-icon-preview', 'wkspn-maskable-icon-preview-wrap', this.value );
			}
		);
	}

	// Live icon preview -- splash maskable icon.
	var splashMaskableInput = document.getElementById( 'wkspn_pwa_splash_maskable_icon_url' );
	if ( splashMaskableInput ) {
		splashMaskableInput.addEventListener(
			'change',
			function () {
				updatePreview( 'wkspn-splash-maskable-icon-preview', 'wkspn-splash-maskable-icon-preview-wrap', this.value );
			}
		);
	}

	// Live icon preview -- monochrome icon.
	var monochromeInput = document.getElementById( 'wkspn_pwa_monochrome_icon_url' );
	if ( monochromeInput ) {
		monochromeInput.addEventListener(
			'change',
			function () {
				updatePreview( 'wkspn-monochrome-icon-preview', 'wkspn-monochrome-icon-preview-wrap', this.value );
			}
		);
	}

	function updatePreview( imgId, wrapId, url ) {
		var img  = document.getElementById( imgId );
		var wrap = document.getElementById( wrapId );
		if ( ! img ) {
			return;
		}
		if ( url ) {
			img.src = url;
			if ( wrap ) {
				wrap.style.display = ''; }
		} else {
			img.src = '';
			if ( wrap ) {
				wrap.style.display = 'none'; }
		}
	}

}());
