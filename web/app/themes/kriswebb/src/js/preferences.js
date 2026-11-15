/**
 * Display settings: color scheme (system/light/dark) and contrast (system/standard/high).
 *
 * "System" removes the attribute so the CSS follows prefers-color-scheme and
 * prefers-contrast. The initial attributes are applied by a tiny inline script
 * in <head> (before first paint); this module handles the controls.
 */
const root = document.documentElement;
const panel = document.querySelector( '[data-display-settings]' );

const settings = [
	{
		name: 'kriswebb-theme',
		attribute: 'theme',
		allowed: [ 'light', 'dark' ],
	},
	{
		name: 'kriswebb-contrast',
		attribute: 'contrast',
		allowed: [ 'standard', 'more' ],
	},
];

function read( key ) {
	try {
		return window.localStorage.getItem( key ) || '';
	} catch {
		return '';
	}
}

function write( key, value ) {
	try {
		if ( value ) {
			window.localStorage.setItem( key, value );
		} else {
			window.localStorage.removeItem( key );
		}
	} catch {
		// Storage unavailable: the choice applies until the page is closed.
	}
}

if ( panel ) {
	settings.forEach( ( setting ) => {
		const radios = Array.from(
			panel.querySelectorAll( `input[name="${ setting.name }"]` )
		);
		const saved = read( setting.name );
		const current = setting.allowed.includes( saved ) ? saved : '';

		radios.forEach( ( radio ) => {
			radio.checked = radio.value === current;
			radio.addEventListener( 'change', () => {
				if ( ! radio.checked ) {
					return;
				}
				write( setting.name, radio.value );
				if ( radio.value ) {
					root.dataset[ setting.attribute ] = radio.value;
				} else {
					delete root.dataset[ setting.attribute ];
				}
			} );
		} );
	} );

	// Without JavaScript the control stays hidden, since it cannot work.
	panel.hidden = false;
}
