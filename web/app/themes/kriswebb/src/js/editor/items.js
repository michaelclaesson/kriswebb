/**
 * The list shown in editing mode: one item per module with its actions, the "add" slots
 * between them, and the boxes of a container (the columns of a columns module).
 */
import { h, Tooltip, useRef, useState } from './wp.js';
import { Icon } from './icons.js';
import { keyOf } from './shared.js';

/** Server-rendered module markup. Inert while editing so links inside it cannot be followed by mistake. */
export function Preview( { html, className } ) {
	return h( 'div', {
		className,
		inert: '',
		dangerouslySetInnerHTML: { __html: html },
	} );
}

/**
 * The "add" control between modules, on the page and inside a container. Always visible and
 * reachable with keyboard and touch; the dashed line only emphasizes it. "parent" is the path of
 * the container the new module goes into ([] for the page).
 */
export function AddSlot( {
	parent,
	position,
	label,
	strings,
	onAdd,
	disabled,
} ) {
	return h(
		'div',
		{ className: 'kw-slot' },
		h(
			'button',
			{
				type: 'button',
				className: 'kw-chip',
				'aria-disabled': disabled || undefined,
				'data-kw-focus': `slot:${ keyOf( parent ) }:${ position }`,
				onClick: disabled ? undefined : () => onAdd( parent, position ),
			},
			h( Icon, { name: 'plus', size: 16 } ),
			label || strings.addModuleHere
		)
	);
}

/** Icon-only action. The name is in aria-label and in a tooltip shown on hover and on keyboard focus. */
export function IconAction( {
	icon,
	label,
	title,
	focusKey,
	disabled,
	danger,
	pressed,
	onClick,
} ) {
	return h(
		Tooltip,
		{ text: label },
		h(
			'button',
			{
				type: 'button',
				className: `kw-icon-button${ danger ? ' is-danger' : '' }${ pressed ? ' is-pressed' : '' }`,
				'aria-label': `${ label }: ${ title }`,
				'aria-disabled': disabled || undefined,
				'aria-pressed': pressed === undefined ? undefined : pressed,
				'data-kw-focus': focusKey,
				onClick: disabled ? undefined : onClick,
			},
			h( Icon, { name: icon } )
		)
	);
}

/** A surface inside a container (a column). Its modules are edited here, and only the allowed kinds can be added. */
export function SlotBox( {
	column,
	strings,
	catalog,
	busy,
	actions,
	blockEditorUrl,
} ) {
	const module = catalog.find( ( entry ) => entry.name === column.name ) || {
		accepts: [],
		title: '',
	};
	const accepted = module.accepts
		.map( ( name ) => catalog.find( ( entry ) => entry.name === name ) )
		.filter( Boolean );
	const label =
		accepted.length === 1
			? strings.addTo.replace(
					'%s',
					accepted[ 0 ].title.toLocaleLowerCase()
				)
			: strings.addModuleHere;
	const name = `${ module.title } ${ column.index + 1 }`;
	return h(
		'div',
		{ className: 'kw-slotbox', role: 'group', 'aria-label': name },
		h( 'p', { className: 'kw-slotbox__title' }, name ),
		h( AddSlot, {
			parent: column.path,
			position: 0,
			label,
			strings,
			onAdd: actions.addTo,
			disabled: busy,
		} ),
		column.children.flatMap( ( child ) => [
			h( Item, {
				key: `item-${ keyOf( child.path ) }`,
				item: child,
				count: column.children.length,
				strings,
				blockEditorUrl,
				busy,
				actions,
				catalog,
				nested: true,
			} ),
			h( AddSlot, {
				key: `slot-${ keyOf( child.path ) }`,
				parent: column.path,
				position: child.index + 1,
				label,
				strings,
				onAdd: actions.addTo,
				disabled: busy,
			} ),
		] )
	);
}

/**
 * One button per module for its layout: space above and below, and width. The panel opens on hover
 * and on focus or click, so it also works with a keyboard and on touch screens. Escape closes it.
 */
export function LayoutMenu( {
	item,
	title,
	strings,
	busy,
	actions,
	focusKey,
} ) {
	const [ hover, setHover ] = useState( false );
	const [ pinned, setPinned ] = useState( false );
	const root = useRef( null );
	const open = hover || pinned;
	const widthLabels = {
		full: strings.widthFull,
		normal: strings.widthNormal,
		narrow: strings.widthNarrow,
	};
	const choice = ( label, pressed, onClick, key ) =>
		h(
			'button',
			{
				type: 'button',
				className: `kw-layout__choice${ pressed ? ' is-pressed' : '' }`,
				'aria-pressed': pressed,
				'aria-disabled': busy || undefined,
				'data-kw-focus': `${ key }:${ focusKey }`,
				onClick: busy ? undefined : onClick,
			},
			h(
				'span',
				{ className: 'kw-layout__mark', 'aria-hidden': 'true' },
				pressed ? h( Icon, { name: 'check', size: 16 } ) : null
			),
			label
		);

	return h(
		'div',
		{
			className: 'kw-layout',
			ref: root,
			onMouseEnter: () => setHover( true ),
			onMouseLeave: () => setHover( false ),
			onBlur: ( event ) => {
				if ( ! root.current.contains( event.relatedTarget ) ) {
					setPinned( false );
					setHover( false );
				}
			},
			onKeyDown: ( event ) => {
				if ( event.key === 'Escape' && open ) {
					event.stopPropagation();
					setPinned( false );
					setHover( false );
					root.current.querySelector( '.kw-icon-button' ).focus();
				}
			},
		},
		h(
			'button',
			{
				type: 'button',
				className: `kw-icon-button${ open ? ' is-pressed' : '' }`,
				'aria-label': `${ strings.layout }: ${ title }`,
				'aria-expanded': open,
				'aria-haspopup': 'true',
				'data-kw-focus': `layout:${ focusKey }`,
				onClick: () => setPinned( ! pinned ),
			},
			h( Icon, { name: 'layout' } )
		),
		open
			? h(
					'div',
					{ className: 'kw-layout__panel' },
					h(
						'div',
						{ role: 'group', 'aria-label': strings.layout },
						choice(
							strings.spaceTop,
							item.spaceTop,
							() => actions.space( item, 'top' ),
							'spaceTop'
						),
						choice(
							strings.spaceBottom,
							item.spaceBottom,
							() => actions.space( item, 'bottom' ),
							'spaceBottom'
						)
					),
					item.widths.length > 1
						? h(
								'div',
								{
									role: 'group',
									'aria-labelledby': `kw-width-${ focusKey }`,
								},
								h(
									'p',
									{
										className: 'kw-layout__label',
										id: `kw-width-${ focusKey }`,
									},
									strings.width
								),
								item.widths.map( ( width ) =>
									h(
										'span',
										{
											key: width,
											className: 'kw-layout__row',
										},
										choice(
											widthLabels[ width ],
											item.width === width,
											() => actions.width( item, width ),
											`width-${ width }`
										)
									)
								)
							)
						: null
				)
			: null
	);
}

export function Item( {
	item,
	count,
	strings,
	blockEditorUrl,
	busy,
	actions,
	catalog,
	nested,
} ) {
	const isModule = item.kind === 'module';
	const title = isModule ? item.title : strings.otherContent;
	const key = keyOf( item.path );
	const slots = isModule
		? ( catalog.find( ( entry ) => entry.name === item.name ) || {} ).slots
		: null;
	const icon = ( kind, name, label, props ) =>
		h( IconAction, {
			icon: name,
			label,
			title,
			focusKey: `${ kind }:${ key }`,
			...props,
			disabled: busy || props.disabled,
		} );

	return h(
		'section',
		{
			className: `kw-item${ isModule && ! item.enabled ? ' is-hidden' : '' }${ nested ? ' kw-item--nested' : '' }`,
			'aria-label': title,
		},
		h(
			'div',
			{ className: 'kw-item__bar' },
			h(
				'div',
				{ className: 'kw-item__bar-inner' },
				h(
					'p',
					{ className: 'kw-item__title' },
					title,
					isModule && ! item.enabled
						? h( 'span', { className: 'kw-badge' }, strings.hidden )
						: null,
					isModule && item.locked
						? h(
								'span',
								{ className: 'kw-badge kw-badge--quiet' },
								strings.alwaysShown
							)
						: null
				),
				h(
					'div',
					{ className: 'kw-item__actions' },
					isModule
						? h(
								'button',
								{
									type: 'button',
									className: 'kw-chip kw-chip--primary',
									'aria-label': `${ strings.edit }: ${ title }`,
									'aria-disabled': busy || undefined,
									'data-kw-focus': `edit:${ key }`,
									onClick: busy
										? undefined
										: () => actions.edit( key ),
								},
								h( Icon, { name: 'edit', size: 16 } ),
								strings.edit
							)
						: h(
								'a',
								{ className: 'kw-chip', href: blockEditorUrl },
								strings.openBlockEditor
							),
					isModule && item.name === 'news'
						? h(
								'button',
								{
									type: 'button',
									className: 'kw-chip',
									'aria-label': `${ strings.createNews }: ${ title }`,
									'aria-disabled': busy || undefined,
									'data-kw-focus': `news:${ key }`,
									onClick: busy
										? undefined
										: () => actions.createNews( key ),
								},
								h( Icon, { name: 'plus', size: 16 } ),
								strings.createNews
							)
						: null,
					isModule &&
						item.name === 'news' &&
						actions.canEditCategories
						? h(
								'button',
								{
									type: 'button',
									className: 'kw-chip',
									'aria-label': `${ strings.editCategories }: ${ title }`,
									'aria-disabled': busy || undefined,
									'data-kw-focus': `categories:${ key }`,
									onClick: busy
										? undefined
										: () => actions.editCategories(),
								},
								h( Icon, { name: 'edit', size: 16 } ),
								strings.editCategories
							)
						: null,
					icon( 'up', 'up', strings.moveUp, {
						disabled: item.index === 0,
						onClick: () =>
							actions.move( item.path, item.index - 1, 'up' ),
					} ),
					icon( 'down', 'down', strings.moveDown, {
						disabled: item.index === count - 1,
						onClick: () =>
							actions.move( item.path, item.index + 1, 'down' ),
					} ),
					isModule && ! nested
						? h( LayoutMenu, {
								item,
								title,
								strings,
								busy,
								actions,
								focusKey: key,
							} )
						: null,
					isModule && ! item.locked
						? icon(
								'toggle',
								item.enabled ? 'hide' : 'show',
								item.enabled ? strings.hide : strings.show,
								{ onClick: () => actions.toggle( item ) }
							)
						: null,
					isModule
						? icon( 'duplicate', 'duplicate', strings.duplicate, {
								disabled: ! actions.canAdd( item.name, nested ),
								onClick: () => actions.duplicate( item.path ),
							} )
						: null,
					isModule && ! item.locked
						? icon( 'remove', 'remove', strings.remove, {
								danger: true,
								onClick: () => actions.askRemove( item ),
							} )
						: null
				)
			)
		),
		slots && slots.module
			? h(
					'div',
					{ className: 'kw-item__body kw-item__body--slots' },
					item.values.heading
						? h(
								'p',
								{ className: 'kw-item__heading' },
								item.values.heading
							)
						: null,
					h(
						'div',
						{
							className: 'kw-slots',
							style: {
								'--kw-cols':
									item.values[ slots.countField ] ||
									item.children.length,
							},
						},
						item.children.map( ( column ) =>
							h( SlotBox, {
								key: keyOf( column.path ),
								column,
								strings,
								catalog,
								busy,
								actions,
								blockEditorUrl,
							} )
						)
					)
				)
			: h( Preview, {
					html: item.html,
					className: `kw-item__body${ isModule ? '' : ' kw-item__body--text' }`,
				} )
	);
}
