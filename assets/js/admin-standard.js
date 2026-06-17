/*
 * Tabs — vanilla JavaScript (no framework dependency)
 */
document.addEventListener( 'DOMContentLoaded', function () {
	'use strict';

	var tabLinks = document.querySelectorAll( '#tabs ul li a' );

	tabLinks.forEach( function ( link ) {

		// Hover state.
		link.addEventListener( 'mouseenter', function () {
			this.classList.add( 'azrcrv-ui-state-hover' );
		} );
		link.addEventListener( 'mouseleave', function () {
			this.classList.remove( 'azrcrv-ui-state-hover' );
		} );

		// Click / keyboard activation.
		link.addEventListener( 'keyup', handleTabActivation );
		link.addEventListener( 'click', handleTabActivation );
	} );

	function handleTabActivation( e ) {
		if ( e.type === 'keyup' && e.key !== 'Enter' ) {
			return;
		}
		e.preventDefault();

		var targetId  = this.getAttribute( 'href' );
		var targetPanel = document.querySelector( targetId );

		if ( ! targetPanel ) {
			return;
		}

		// Deactivate all tab list items.
		document.querySelectorAll( '#tabs ul li' ).forEach( function ( li ) {
			li.classList.remove( 'azrcrv-ui-state-active' );
			li.setAttribute( 'aria-selected', 'false' );
			li.setAttribute( 'aria-expanded', 'false' );
		} );

		// Activate the clicked tab's list item.
		var parentLi = this.closest( 'li' );
		if ( parentLi ) {
			parentLi.classList.add( 'azrcrv-ui-state-active' );
			parentLi.setAttribute( 'aria-selected', 'true' );
			parentLi.setAttribute( 'aria-expanded', 'true' );
		}

		// Hide all sibling panels.
		var tabsContainer = this.closest( 'ul' );
		if ( tabsContainer ) {
			var siblings = tabsContainer.parentElement.querySelectorAll( ':scope > div[id^="tab-panel-"]' );
			siblings.forEach( function ( panel ) {
				panel.classList.add( 'azrcrv-ui-tabs-hidden' );
				panel.setAttribute( 'aria-hidden', 'true' );
			} );
		}

		// Show the target panel.
		targetPanel.classList.remove( 'azrcrv-ui-tabs-hidden' );
		targetPanel.setAttribute( 'aria-hidden', 'false' );
	}
} );
