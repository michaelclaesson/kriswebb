/** Line icons for the editing chrome (24px grid, 2px stroke, drawn with currentColor). */
import { h } from './wp.js';

const PATHS = {
	edit: [ 'M12 20h9', 'M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z' ],
	up: [ 'M12 19V5', 'M5 12l7-7 7 7' ],
	down: [ 'M12 5v14', 'M19 12l-7 7-7-7' ],
	move: [ 'M12 3v18', 'M3 12h18', 'M9 6l3-3 3 3', 'M9 18l3 3 3-3', 'M6 9l-3 3 3 3', 'M18 9l3 3-3 3' ],
	left: [ 'M19 12H5', 'M12 5l-7 7 7 7' ],
	right: [ 'M5 12h14', 'M12 5l7 7-7 7' ],
	show: [
		'M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z',
		'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
	],
	hide: [
		'M3 3l18 18',
		'M10.6 5.1A10.6 10.6 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4',
		'M6.6 6.6C3.6 8.5 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 4.4-1',
		'M9.9 9.9a3 3 0 0 0 4.2 4.2',
	],
	duplicate: [ 'M9 9h11v11H9z', 'M5 15H4V4h11v1' ],
	remove: [
		'M3 6h18',
		'M8 6V4h8v2',
		'M6 6l1 14h10l1-14',
		'M10 11v5',
		'M14 11v5',
	],
	spaceTop: [ 'M4 4h16', 'M7 10h10v10H7z' ],
	spaceBottom: [ 'M4 20h16', 'M7 4h10v10H7z' ],
	layout: [
		'M4 7h9',
		'M17 7h3',
		'M4 17h3',
		'M11 17h9',
		'M15 5v4',
		'M9 15v4',
	],
	plus: [ 'M12 5v14', 'M5 12h14' ],
	check: [ 'M5 12.5l4.5 4.5L19 7.5' ],
	x: [ 'M6 6l12 12', 'M18 6L6 18' ],
	lock: [ 'M5 11h14v10H5z', 'M8 11V7a4 4 0 0 1 8 0v4' ],
	unlock: [ 'M5 11h14v10H5z', 'M8 11V7a4 4 0 0 1 7.5-1.9' ],
	eye: [
		'M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z',
		'M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6z',
	],
};

export function Icon( { name, size = 18 } ) {
	return h(
		'svg',
		{
			'aria-hidden': 'true',
			focusable: 'false',
			viewBox: '0 0 24 24',
			width: size,
			height: size,
			fill: 'none',
			stroke: 'currentColor',
			strokeWidth: 2,
			strokeLinecap: 'round',
			strokeLinejoin: 'round',
		},
		PATHS[ name ].map( ( d ) => h( 'path', { key: d, d } ) )
	);
}
