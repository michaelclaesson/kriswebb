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

	// The menu slides in from the right, with a backdrop and a close button.
	const backdrop = document.createElement( 'div' );
	backdrop.className = 'nav-backdrop';
	backdrop.hidden = true;
	document.body.appendChild( backdrop );

	const close = document.createElement( 'button' );
	close.type = 'button';
	close.className = 'nav-close';
	close.setAttribute( 'aria-label', toggle.getAttribute( 'aria-label' ) || '' );
	close.innerHTML =
		'<svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true" focusable="false"><path d="M6 6l12 12M18 6L6 18"/></svg>';
	nav.insertBefore( close, nav.firstChild );

	function setOpen( open, focus ) {
		toggle.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
		nav.classList.toggle( 'is-open', open );
		backdrop.hidden = ! open;
		// The page behind does not scroll while the menu is open.
		document.documentElement.classList.toggle( 'nav-open', open );
		if ( open && focus ) {
			close.focus();
		}
	}

	backdrop.addEventListener( 'click', function () {
		setOpen( false );
		toggle.focus();
	} );
	close.addEventListener( 'click', function () {
		setOpen( false );
		toggle.focus();
	} );

	function sync() {
		if ( always || query.matches ) {
			toggle.hidden = false;
			nav.classList.add( 'is-collapsible' );
			setOpen( false );
		} else {
			toggle.hidden = true;
			nav.classList.remove( 'is-collapsible', 'is-open' );
			backdrop.hidden = true;
			document.documentElement.classList.remove( 'nav-open' );
			toggle.setAttribute( 'aria-expanded', 'false' );
		}
	}

	toggle.addEventListener( 'click', function () {
		setOpen( toggle.getAttribute( 'aria-expanded' ) !== 'true', true );
	} );

	// Tab stays inside the open menu: from the last link back to the close button, and the other way.
	document.addEventListener( 'keydown', function ( event ) {
		if ( event.key !== 'Tab' || ! nav.classList.contains( 'is-open' ) ) {
			return;
		}
		const items = Array.from(
			nav.querySelectorAll( 'button, a[href]' )
		).filter( ( item ) => item.offsetParent !== null );
		if ( ! items.length ) {
			return;
		}
		const first = items[ 0 ];
		const last = items[ items.length - 1 ];
		if ( event.shiftKey && document.activeElement === first ) {
			event.preventDefault();
			last.focus();
		} else if ( ! event.shiftKey && document.activeElement === last ) {
			event.preventDefault();
			first.focus();
		} else if ( ! nav.contains( document.activeElement ) ) {
			event.preventDefault();
			first.focus();
		}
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
	// Animate only after the closed state has been painted, so the menu does not slide out on load.
	requestAnimationFrame( function () {
		requestAnimationFrame( function () {
			nav.classList.add( 'is-ready' );
		} );
	} );
} )();
