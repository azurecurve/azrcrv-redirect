/*
 * Manage Redirects — live search, filter, sortable columns, AJAX toggle/delete.
 * Vanilla JavaScript; no framework dependency.
 */
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var table        = document.getElementById( 'azrcrv-r-table' );
	var searchInput  = document.getElementById( 'azrcrv-r-search' );
	var filterStatus = document.getElementById( 'azrcrv-r-filter-status' );
	var filterType   = document.getElementById( 'azrcrv-r-filter-type' );
	var resultCount  = document.getElementById( 'azrcrv-r-result-count' );
	var noMatch      = document.getElementById( 'azrcrv-r-no-match' );

	if ( ! table ) {
		return;
	}

	var tbody     = table.querySelector( 'tbody' );
	var allRows   = Array.from( tbody.querySelectorAll( 'tr[data-source]' ) );
	var totalRows = allRows.length;

	// -----------------------------------------------------------------------
	// Filter & search
	// -----------------------------------------------------------------------
	function applyFilters() {
		var searchVal = searchInput  ? searchInput.value.toLowerCase().trim() : '';
		var statusVal = filterStatus ? filterStatus.value : '';
		var typeVal   = filterType   ? filterType.value   : '';
		var visible   = 0;

		allRows.forEach( function ( row ) {
			var source = row.getAttribute( 'data-source' ) || '';
			var dest   = row.getAttribute( 'data-dest' )   || '';
			var status = row.getAttribute( 'data-status' )  || '';
			var type   = row.getAttribute( 'data-type' )    || '';

			var matchSearch = ! searchVal ||
				source.indexOf( searchVal ) !== -1 ||
				dest.indexOf( searchVal )   !== -1;
			var matchStatus = ! statusVal || status === statusVal;
			var matchType   = ! typeVal   || type   === typeVal;

			if ( matchSearch && matchStatus && matchType ) {
				row.style.display = '';
				visible++;
			} else {
				row.style.display = 'none';
			}
		} );

		if ( resultCount ) {
			if ( searchVal || statusVal || typeVal ) {
				resultCount.textContent = visible + ' / ' + totalRows;
			} else {
				resultCount.textContent = totalRows > 0 ? String( totalRows ) : '';
			}
		}

		if ( noMatch ) {
			noMatch.style.display = ( visible === 0 && totalRows > 0 ) ? '' : 'none';
		}
	}

	if ( searchInput )  { searchInput.addEventListener( 'input', applyFilters ); }
	if ( filterStatus ) { filterStatus.addEventListener( 'change', applyFilters ); }
	if ( filterType )   { filterType.addEventListener( 'change', applyFilters ); }

	applyFilters();

	// -----------------------------------------------------------------------
	// Sortable columns
	// -----------------------------------------------------------------------
	var headers = table.querySelectorAll( 'th.sortable' );

	function getRowValue( row, col ) {
		switch ( col ) {
			case 'source': return row.getAttribute( 'data-source' ) || '';
			case 'dest':   return row.getAttribute( 'data-dest' )   || '';
			case 'status': return row.getAttribute( 'data-status' )  || '';
			case 'type':   return row.getAttribute( 'data-type' )    || '';
			case 'count':  return parseInt( row.getAttribute( 'data-count' ) || '0', 10 );
			case 'last':   return row.getAttribute( 'data-last' )    || '';
			default:       return '';
		}
	}

	var sortCol = 'source';
	var sortAsc = true;

	function sortRows() {
		var sorted = allRows.slice().sort( function ( a, b ) {
			var aVal   = getRowValue( a, sortCol );
			var bVal   = getRowValue( b, sortCol );
			var result = ( typeof aVal === 'number' && typeof bVal === 'number' )
				? aVal - bVal
				: String( aVal ).localeCompare( String( bVal ), undefined, { sensitivity: 'base' } );
			return sortAsc ? result : -result;
		} );
		sorted.forEach( function ( row ) { tbody.appendChild( row ); } );
	}

	headers.forEach( function ( th ) {
		th.style.cursor = 'pointer';
		th.addEventListener( 'click', function () {
			var col = th.getAttribute( 'data-col' );
			if ( sortCol === col ) {
				sortAsc = ! sortAsc;
			} else {
				sortCol = col;
				sortAsc = true;
			}
			headers.forEach( function ( h ) {
				h.removeAttribute( 'aria-sort' );
				var ind = h.querySelector( '.sort-indicator' );
				if ( ind ) { ind.textContent = ''; }
			} );
			th.setAttribute( 'aria-sort', sortAsc ? 'ascending' : 'descending' );
			var activeInd = th.querySelector( '.sort-indicator' );
			if ( activeInd ) { activeInd.textContent = sortAsc ? ' ▲' : ' ▼'; }
			sortRows();
			applyFilters();
		} );
	} );

	// -----------------------------------------------------------------------
	// AJAX helper
	// -----------------------------------------------------------------------
	function ajaxPost( action, nonce, id, onSuccess ) {
		var data = new FormData();
		data.append( 'action', action );
		data.append( 'nonce',  nonce );
		data.append( 'id',     id );

		fetch( azrcrvR.ajaxUrl, { method: 'POST', body: data } )
			.then( function ( response ) { return response.json(); } )
			.then( function ( json ) {
				if ( json && json.success ) {
					onSuccess( json.data );
				}
			} );
	}

	// -----------------------------------------------------------------------
	// Toggle — click handler on type="button", no form involved
	// -----------------------------------------------------------------------
	table.querySelectorAll( '.azrcrv-r-toggle-btn' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			var id  = btn.getAttribute( 'data-id' );
			var row = btn.closest( 'tr' );

			ajaxPost( 'azrcrv_r_toggle_redirect', azrcrvR.toggleNonce, id, function ( data ) {
				var newStatus  = data.status;
				var statusCell = row.querySelector( 'td.azrcrv-r-enabled, td.azrcrv-r-disabled' );

				row.setAttribute( 'data-status', newStatus );

				if ( statusCell ) {
					if ( newStatus === 'enabled' ) {
						statusCell.textContent = azrcrvR.labelEnabled;
						statusCell.className   = azrcrvR.classEnabled;
					} else {
						statusCell.textContent = azrcrvR.labelDisabled;
						statusCell.className   = azrcrvR.classDisabled;
					}
				}

				// Re-run filters so a status filter immediately reflects the change.
				applyFilters();
			} );
		} );
	} );

	// -----------------------------------------------------------------------
	// Delete — click handler on type="button", no form involved
	// -----------------------------------------------------------------------
	table.querySelectorAll( '.azrcrv-r-delete-btn' ).forEach( function ( btn ) {
		btn.addEventListener( 'click', function () {
			if ( ! window.confirm( azrcrvR.confirmDelete ) ) {
				return;
			}

			var id  = btn.getAttribute( 'data-id' );
			var row = btn.closest( 'tr' );

			ajaxPost( 'azrcrv_r_delete_redirect', azrcrvR.deleteNonce, id, function () {
				row.style.transition = 'opacity 0.25s ease';
				row.style.opacity    = '0';
				setTimeout( function () {
					allRows = allRows.filter( function ( r ) { return r !== row; } );
					totalRows--;
					row.remove();
					applyFilters();
				}, 260 );
			} );
		} );
	} );

} );
