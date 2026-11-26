/**
 * Small helpers shared by the parts of the editor.
 */

/** Size of the WordPress controls. */
export const SIZE = { __next40pxDefaultSize: true };

/** Added to the address of a new page so that it opens in editing mode. */
export const EDIT_HASH = 'kriswebb-edit';

/** Items form a tree (a columns module has columns, a column has cards). A path of indexes names one. */
export const keyOf = ( path ) => path.join( '.' );

export function findItem( items, key ) {
	for ( const item of items ) {
		if ( keyOf( item.path ) === key ) {
			return item;
		}
		const found = item.children ? findItem( item.children, key ) : null;
		if ( found ) {
			return found;
		}
	}
	return null;
}

/** Where the place in the page is kept while it is loaded again after editing. */
const SCROLL_KEY = 'kriswebb-scroll';

/** Top-level modules as visitors get them, in order. Hidden modules are not on the page. */
export const pageModules = ( container ) =>
	Array.from( container.children ).filter( ( child ) =>
		child.classList.contains( 'module' )
	);

/**
 * The first of the elements that reaches below the top of the window, and how far into it the
 * window is: { index, top, part }. Index -1 with the top of the container when there is none.
 */
export function scrollAnchor( elements, container ) {
	for ( let index = 0; index < elements.length; index++ ) {
		const box = elements[ index ]
			? elements[ index ].getBoundingClientRect()
			: null;
		if ( box && box.bottom > 0 ) {
			return {
				index,
				top: Math.max( box.top, 0 ),
				part: box.top < 0 && box.height ? -box.top / box.height : 0,
			};
		}
	}
	return { index: -1, top: container.getBoundingClientRect().top, part: 0 };
}

/** Scrolls, without animation, so that the element is where the anchor says it was. */
export function scrollToAnchor( element, { top, part } ) {
	const box = element.getBoundingClientRect();
	window.scrollTo( {
		top: window.scrollY + box.top - ( top - part * box.height ),
		behavior: 'instant',
	} );
}

/** Remembers the place and takes over from the browser, which would scroll there from the top. */
export function keepScroll( anchor ) {
	try {
		if ( anchor ) {
			window.sessionStorage.setItem(
				SCROLL_KEY,
				JSON.stringify( anchor )
			);
		}
		window.history.scrollRestoration = 'manual';
	} catch {
		// Storage can be blocked; the page then simply starts at the top.
	}
}

/** Puts the page back where it was when editing ended. Runs once, when the page has loaded again. */
export function restoreScroll( container ) {
	try {
		const saved = window.sessionStorage.getItem( SCROLL_KEY );
		window.sessionStorage.removeItem( SCROLL_KEY );
		if ( saved && container ) {
			const anchor = JSON.parse( saved );
			const target =
				anchor.index < 0
					? container
					: pageModules( container )[ anchor.index ];
			if ( target ) {
				scrollToAnchor( target, anchor );
			}
		}
		// Handed back only when the page has loaded: before that the browser would still scroll to its own place.
		const handBack = () =>
			window.setTimeout( () => {
				window.history.scrollRestoration = 'auto';
			}, 0 );
		if ( document.readyState === 'complete' ) {
			handBack();
		} else {
			window.addEventListener( 'load', handBack, { once: true } );
		}
	} catch {
		// Storage can be blocked; the page then simply starts at the top.
	}
}

/**
 * Fetches the page as visitors get it and swaps in the parts that follow the settings of the post
 * (heading, summary, categories, breadcrumbs, document title), so the page shows what was saved
 * without a reload. The editing session, and the lock with it, stays as it is.
 */
export function refreshHeading() {
	return window
		.fetch( window.location.href, { credentials: 'same-origin' } )
		.then( ( response ) => ( response.ok ? response.text() : '' ) )
		.then( ( html ) => {
			if ( ! html ) {
				return;
			}
			const fresh = new window.DOMParser().parseFromString(
				html,
				'text/html'
			);
			for ( const selector of [ '.container--heading', '.breadcrumbs' ] ) {
				const current = document.querySelector( selector );
				const next = fresh.querySelector( selector );
				if ( current && next ) {
					current.replaceWith( document.importNode( next, true ) );
				}
			}
			if ( fresh.title ) {
				document.title = fresh.title;
			}
		} )
		.catch( () => {} );
}
