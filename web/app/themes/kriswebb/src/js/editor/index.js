/**
 * Front-end editor. Loaded only for logged-in users who may edit the page.
 *
 * "Edit modules" turns the modules into a list where each one can be edited (in a slide-out),
 * moved, hidden, duplicated or removed, and new ones added from the catalog. Every change is
 * one request; the server answers with the freshly rendered modules, so what is shown here is
 * always what visitors get.
 *
 * Built with the React and components that ship with WordPress (window.wp.*).
 */
import { App } from './app.js';
import { restoreScroll } from './shared.js';
import { createRoot, h } from './wp.js';

const dataElement = document.getElementById(
	'wp-script-module-data-kriswebb-editor'
);
const container = document.querySelector( '.modules' );
const dock = document.getElementById( 'kriswebb-dock-editor' );

restoreScroll( container );

if ( dataElement && dock && window.wp && window.wp.components ) {
	createRoot( dock ).render(
		h( App, { config: JSON.parse( dataElement.textContent ), container } )
	);
}
