/**
 * Dialog: the catalog of modules that can be added.
 */
import { h, Modal, speak, TextControl, useEffect, useState } from '../wp.js';
import { SIZE } from '../shared.js';

export function Catalog( { catalog, strings, canAdd, onChoose, onClose } ) {
	const [ query, setQuery ] = useState( '' );
	// Alphabetical in the language of the page; canAdd already limits the list to what may be added here.
	const collator = new Intl.Collator(
		document.documentElement.lang || undefined
	);
	const needle = query.trim().toLocaleLowerCase();
	const shown = [ ...catalog ]
		.sort( ( a, b ) => collator.compare( a.title, b.title ) )
		.filter(
			( module ) =>
				! needle ||
				`${ module.title } ${ module.description }`
					.toLocaleLowerCase()
					.includes( needle )
		);

	// Tell screen reader users how many modules match, as the list changes under the search field.
	useEffect( () => {
		if ( needle ) {
			speak(
				shown.length
					? strings.modulesFound.replace( '%d', shown.length )
					: strings.noModulesFound
			);
		}
	}, [ needle, shown.length ] ); // eslint-disable-line react-hooks/exhaustive-deps

	return h(
		Modal,
		{
			title: strings.addModule,
			className: 'kw-catalog',
			onRequestClose: onClose,
		},
		h( TextControl, {
			...SIZE,
			type: 'search',
			label: strings.searchModules,
			value: query,
			onChange: setQuery,
			className: 'kw-catalog__search',
		} ),
		shown.length === 0
			? h(
					'p',
					{ className: 'kw-catalog__empty' },
					strings.noModulesFound
				)
			: null,
		h(
			'ul',
			{ className: 'kw-catalog__list' },
			shown.map( ( module ) => {
				const available = canAdd( module.name );
				return h(
					'li',
					{ key: module.name },
					h(
						'button',
						{
							type: 'button',
							className: 'kw-catalog__item',
							'aria-disabled': ! available || undefined,
							onClick: available
								? () => onChoose( module.name )
								: undefined,
						},
						h( 'span', {
							className: `dashicons dashicons-${ module.icon }`,
							'aria-hidden': 'true',
						} ),
						h(
							'span',
							{ className: 'kw-catalog__text' },
							h( 'strong', null, module.title ),
							h(
								'span',
								null,
								available
									? module.description
									: strings.alreadyAdded
							)
						)
					)
				);
			} )
		)
	);
}
