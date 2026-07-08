/**
 * Subscribers tab UI: bulk-select, row highlight, filter wiring, and column sort.
 *
 * @package WhoKnew_Signal
 */

(function () {
	var selectAll   = document.getElementById( 'wkspn-select-all' );
	var bulkBar     = document.getElementById( 'wkspn-bulk-bar' );
	var countLabel  = document.getElementById( 'wkspn-selected-count' );
	var deselectBtn = document.getElementById( 'wkspn-deselect-btn' );

	function updateBulkBar() {
		var checked = document.querySelectorAll( '.wkspn-sub-check:checked' );
		var n       = checked.length;
		if ( n > 0 ) {
			bulkBar.style.display  = 'flex';
			countLabel.textContent = n + ' selected';
		} else {
			bulkBar.style.display = 'none';
		}
		if ( selectAll ) {
			var all                 = document.querySelectorAll( '.wkspn-sub-check' );
			selectAll.checked       = ( n === all.length && all.length > 0 );
			selectAll.indeterminate = ( n > 0 && n < all.length );
		}
	}

	if ( selectAll ) {
		selectAll.addEventListener(
			'change',
			function () {
				document.querySelectorAll( '.wkspn-sub-check' ).forEach(
					function ( cb ) {
						cb.checked = selectAll.checked;
					}
				);
				updateBulkBar();
			}
		);
	}

	document.querySelectorAll( '.wkspn-sub-check' ).forEach(
		function ( cb ) {
			cb.addEventListener( 'change', updateBulkBar );
		}
	);

	if ( deselectBtn ) {
		deselectBtn.addEventListener(
			'click',
			function () {
				document.querySelectorAll( '.wkspn-sub-check' ).forEach(
					function ( cb ) {
						cb.checked = false;
					}
				);
				if ( selectAll ) {
					selectAll.checked       = false;
					selectAll.indeterminate = false;
				}
				updateBulkBar();
			}
		);
	}

	// Highlight row when its checkbox is checked.
	document.querySelectorAll( '.wkspn-sub-check' ).forEach(
		function ( cb ) {
			cb.addEventListener(
				'change',
				function () {
					var row = cb.closest( 'tr' );
					if ( row ) {
						row.style.background = cb.checked ? '#fef2f2' : '';
					}
				}
			);
		}
	);

	// Filter form wiring.
	var filterForm     = document.getElementById( 'wkspn-filter-form' );
	var statusValField = document.getElementById( 'wkspn-sub-status-val' );

	document.querySelectorAll( '.wkspn-status-pill' ).forEach(
		function ( btn ) {
			btn.addEventListener(
				'click',
				function () {
					if ( statusValField ) {
						statusValField.value = btn.getAttribute( 'data-status' );
					}
					if ( filterForm ) {
							filterForm.submit();
					}
				}
			);
		}
	);

	[ 'wkspn-browser-filter', 'wkspn-platform-filter' ].forEach(
		function ( id ) {
			var el = document.getElementById( id );
			if ( el ) {
					el.addEventListener(
						'change',
						function () {
							if ( filterForm ) {
								filterForm.submit();
							}
						}
					);
			}
		}
	);

	// Client-side column sort.
	var sortState = { col: -1, dir: 1 };
	var tbody     = document.querySelector( '#wkspn-subscribers-form table tbody' );
	var ths       = document.querySelectorAll( '#wkspn-subscribers-form table thead th' );

	// Sortable column indices (skip checkbox col 0).
	var sortableCols = { 1: 'num', 2: 'str', 3: 'str', 5: 'str', 6: 'num', 7: 'date' };

	if ( tbody ) {
		ths.forEach(
			function ( th, idx ) {
				if ( ! sortableCols[ idx ] ) {
						return;
				}

				th.style.cursor     = 'pointer';
				th.style.userSelect = 'none';
				th.title            = 'Click to sort';

				var arrow           = document.createElement( 'span' );
				arrow.className     = 'wkspn-sort-arrow';
				arrow.style.cssText = 'margin-left:4px;opacity:.4;font-size:11px;';
				arrow.textContent   = '\u2195';
				th.appendChild( arrow );

				th.addEventListener(
					'click',
					function () {
						var dir   = ( sortState.col === idx ) ? -sortState.dir : 1;
						sortState = { col: idx, dir: dir };

						ths.forEach(
							function ( t ) {
								var a = t.querySelector( '.wkspn-sort-arrow' );
								if ( a ) {
										a.textContent   = '\u2195';
										a.style.opacity = '.4';
								}
							}
						);
						arrow.textContent   = dir === 1 ? '\u2191' : '\u2193';
						arrow.style.opacity = '1';

						var rows = Array.from( tbody.querySelectorAll( 'tr.wkspn-sub-row' ) );
						var type = sortableCols[ idx ];

						rows.sort(
							function ( a, b ) {
								var ac = a.cells[ idx ] ? a.cells[ idx ].textContent.trim() : '';
								var bc = b.cells[ idx ] ? b.cells[ idx ].textContent.trim() : '';

								if ( type === 'num' ) {
									return ( parseFloat( ac ) - parseFloat( bc ) ) * dir;
								} else if ( type === 'date' ) {
									var ad = a.cells[ idx ] ? ( a.cells[ idx ].getAttribute( 'data-ts' ) || ac ) : ac;
									var bd = b.cells[ idx ] ? ( b.cells[ idx ].getAttribute( 'data-ts' ) || bc ) : bc;
									return ad < bd ? -dir : ad > bd ? dir : 0;
								} else {
									return ac.localeCompare( bc ) * dir;
								}
							}
						);

						rows.forEach(
							function ( r ) {
								tbody.appendChild( r );
							}
						);

						// Re-apply alternating row shading.
						tbody.querySelectorAll( 'tr.wkspn-sub-row' ).forEach(
							function ( r, i ) {
								r.style.background = r.querySelector( '.wkspn-sub-check:checked' )
								? '#fef2f2'
								: ( i % 2 === 0 ? '' : '#fafafa' );
							}
						);
					}
				);
			}
		);
	}
}());
