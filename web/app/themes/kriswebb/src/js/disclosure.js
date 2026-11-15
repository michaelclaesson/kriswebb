/**
 * Popovers (account menu, display settings, the editors' dock) are native <details> elements.
 * This adds the behavior people expect: only one open at a time, Escape closes
 * and returns focus, and clicking or tabbing outside closes.
 */
const tools = Array.from(
	document.querySelectorAll( 'details.header-tool, details.kw-dock__menu' )
);

function closeAll( except ) {
	tools.forEach( ( tool ) => {
		if ( tool !== except ) {
			tool.open = false;
		}
	} );
}

tools.forEach( ( tool ) => {
	tool.addEventListener( 'toggle', () => {
		if ( tool.open ) {
			closeAll( tool );
		}
	} );

	tool.addEventListener( 'keydown', ( event ) => {
		if ( event.key === 'Escape' && tool.open ) {
			tool.open = false;
			tool.querySelector( 'summary' ).focus();
		}
	} );

	tool.addEventListener( 'focusout', ( event ) => {
		if (
			tool.open &&
			event.relatedTarget &&
			! tool.contains( event.relatedTarget )
		) {
			tool.open = false;
		}
	} );
} );

document.addEventListener( 'click', ( event ) => {
	tools.forEach( ( tool ) => {
		if ( tool.open && ! tool.contains( event.target ) ) {
			tool.open = false;
		}
	} );
} );
