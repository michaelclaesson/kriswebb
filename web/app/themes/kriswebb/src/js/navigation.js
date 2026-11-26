/**
 * Menu toggle for narrow screens (and wide ones if the site chooses a hamburger menu). Without JavaScript the menu is always visible.
 */
( function () {
	'use strict';

	const toggle = document.querySelector( '.nav-toggle' );
	const nav = document.getElementById( 'main-nav' );
	if ( ! toggle || ! nav ) {
		return;
	}

	const query = window.matchMedia( '(max-width: 48em)' );
	// The site can choose a hamburger menu on wide screens too.
	const always = !! document.querySelector( '.site-header--burger' );

	function setOpen( open ) {
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		nav.classList.toggle( 'is-open', open );
	}

	function sync() {
		if ( always || query.matches ) {
			toggle.hidden = false;
			nav.classList.add( 'is-collapsible' );
			setOpen( false );
		} else {
			toggle.hidden = true;
			nav.classList.remove( 'is-collapsible', 'is-open' );
		}
	}

	toggle.addEventListener( 'click', function () {
		setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true' );
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if (
			event.key === 'Escape' &&
			toggle.getAttribute( 'aria-expanded' ) === 'true'
		) {
			setOpen( false );
			toggle.focus();
		}
	} );

	query.addEventListener( 'change', sync );
	sync();
} )();
