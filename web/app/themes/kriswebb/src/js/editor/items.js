/**
 * The list shown in editing mode: one item per module with its actions, the "add" slots
 * between them, and the boxes of a container (the columns of a columns module).
 */
import { h, Tooltip, useLayoutEffect, useRef, useState } from './wp.js';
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
 * A news module in editing mode: the module as visitors see it, with a pencil on each news card
 * that leads to that news item in editing mode. The preview is inert, so the pencils are a layer
 * of their own on top of it, placed over the cards.
 */
function NewsPreview( { html, className, strings, actions, busy } ) {
	const wrap = useRef( null );
	const [ cards, setCards ] = useState( [] );
	useLayoutEffect( () => {
		const measure = () => {
			if ( ! wrap.current ) {
				return;
			}
			const origin = wrap.current.getBoundingClientRect();
			setCards(
				[ ...wrap.current.querySelectorAll( '.module-news__item' ) ]
					.map( ( card ) => {
						const link = card.querySelector( '.post-card__title a' );
						const box = card.getBoundingClientRect();
						return link
							? {
									url: link.href,
									title: link.textContent
										.replace( /\s*→\s*$/, '' )
										.trim(),
									top: box.top - origin.top,
									right: origin.right - box.right,
								}
							: null;
					} )
					.filter( Boolean )
			);
		};
		measure();
		const observer = new window.ResizeObserver( measure );
		observer.observe( wrap.current );
		return () => observer.disconnect();
	}, [ html ] );

	return h(
		'div',
		{ className: 'kw-news-edit', ref: wrap },
		h( Preview, { html, className } ),
		cards.map( ( card ) =>
			h(
				'button',
				{
					key: card.url,
					type: 'button',
					className: 'kw-news-pencil',
					style: { top: card.top, right: card.right },
					'aria-label': `${ strings.editNewsPost }: ${ card.title }`,
					'aria-disabled': busy || undefined,
					title: strings.editNewsPost,
					onClick: busy ? undefined : () => actions.editNews( card.url ),
				},
				h( Icon, { name: 'edit', size: 18 } )
			)
		)
	);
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
	hidden,
} ) {
	if ( hidden ) {
		return null;
	}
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
export function SlotBox( { column, columnCount, strings, catalog, busy, actions, frozen } ) {
	const noAdd = frozen || ! actions.allowed.add;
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
			hidden: noAdd,
		} ),
		column.children.flatMap( ( child ) => [
			h( Item, {
				key: `item-${ keyOf( child.path ) }`,
				item: child,
				count: column.children.length,
				strings,
				busy,
				actions,
				catalog,
				nested: true,
				columns: { index: column.index, count: columnCount },
			} ),
			h( AddSlot, {
				key: `slot-${ keyOf( child.path ) }`,
				parent: column.path,
				position: child.index + 1,
				label,
				strings,
				onAdd: actions.addTo,
				disabled: busy,
				hidden: noAdd,
			} ),
		] )
	);
}

/**
 * A button that opens a small panel next to it: on hover, and on focus or click, so it also works
 * with a keyboard and on touch screens. Escape closes it. The panel is what it is given as children.
 */
function PanelMenu( { icon, label, focusKey, children } ) {
	const [ hover, setHover ] = useState( false );
	const [ pinned, setPinned ] = useState( false );
	const root = useRef( null );
	const open = hover || pinned;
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
				'aria-label': label,
				'aria-expanded': open,
				'aria-haspopup': 'true',
				'data-kw-focus': focusKey,
				onClick: () => setPinned( ! pinned ),
			},
			h( Icon, { name: icon } )
		),
		open ? h( 'div', { className: 'kw-layout__panel' }, children ) : null
	);
}

/** One choice in such a panel: a mark when it is the current one. */
function PanelChoice( { label, pressed, busy, focusKey, onClick } ) {
	return h(
		'button',
		{
			type: 'button',
			className: `kw-layout__choice${ pressed ? ' is-pressed' : '' }`,
			'aria-pressed': pressed,
			'aria-disabled': busy || undefined,
			'data-kw-focus': focusKey,
			onClick: busy ? undefined : onClick,
		},
		h(
			'span',
			{ className: 'kw-layout__mark', 'aria-hidden': 'true' },
			pressed ? h( Icon, { name: 'check', size: 16 } ) : null
		),
		label
	);
}

/**
 * One button per module for its layout: space above and below, and width.
 */
export function LayoutMenu( {
	item,
	title,
	strings,
	busy,
	actions,
	focusKey,
} ) {
	const widthLabels = {
		full: strings.widthFull,
		normal: strings.widthNormal,
		narrow: strings.widthNarrow,
	};
	const choice = ( label, pressed, onClick, key ) =>
		h( PanelChoice, {
			label,
			pressed,
			busy,
			focusKey: `${ key }:${ focusKey }`,
			onClick,
		} );

	return h(
		PanelMenu,
		{
			icon: 'layout',
			label: `${ strings.layout }: ${ title }`,
			focusKey: `layout:${ focusKey }`,
		},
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
							{ key: width, className: 'kw-layout__row' },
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
	);
}

/**
 * One button for moving a module: up and down in its list and, for a module in a column, to the
 * column on either side. Works like the layout menu.
 */
export function MoveMenu( {
	item,
	title,
	count,
	columns,
	strings,
	busy,
	actions,
	focusKey,
} ) {
	const parent = item.path.slice( 0, -1 );
	const choices = [
		[
			'up',
			strings.moveUp,
			item.index === 0,
			() => actions.move( item.path, item.index - 1, 'up' ),
		],
		[
			'down',
			strings.moveDown,
			item.index === count - 1,
			() => actions.move( item.path, item.index + 1, 'down' ),
		],
	];
	if ( columns ) {
		choices.push(
			[
				'left',
				strings.moveLeft,
				columns.index === 0,
				() => actions.transfer( item.path, 'left' ),
			],
			[
				'right',
				strings.moveRight,
				columns.index >= columns.count - 1,
				() => actions.transfer( item.path, 'right' ),
			]
		);
	}
	return h(
		PanelMenu,
		{
			icon: 'move',
			label: `${ strings.move }: ${ title }`,
			focusKey: `move:${ focusKey }`,
		},
		h(
			'div',
			{ role: 'group', 'aria-label': strings.move },
			choices.map( ( [ kind, label, disabled, onClick ] ) =>
				h( PanelChoice, {
					key: kind,
					label,
					pressed: false,
					busy: busy || disabled,
					focusKey: `${ kind }:${ keyOf( [ ...parent, item.index ] ) }`,
					onClick,
				} )
			)
		)
	);
}

/**
 * The lock of a module for editors (administrators only): not locked, protected (stays where it
 * is and on the page, content can be changed) or locked (nothing can be changed). Works like the layout menu.
 */
export function LockMenu( { item, title, strings, busy, actions, focusKey } ) {
	const current = item.editorLock || '';
	return h(
		PanelMenu,
		{
			icon: current ? 'lock' : 'unlock',
			label: `${ strings.lockModule }: ${ title }`,
			focusKey: `lock:${ focusKey }`,
		},
		h(
			'div',
			{ role: 'group', 'aria-label': strings.lockModule },
			[
				[ '', strings.lockNone ],
				[ 'structure', strings.lockStructure ],
				[ 'full', strings.lockFull ],
			].map( ( [ level, label ] ) =>
				h( PanelChoice, {
					key: level || 'none',
					label,
					pressed: current === level,
					busy,
					focusKey: `lock-${ level || 'none' }:${ focusKey }`,
					onClick: () => actions.lock( item, level ),
				} )
			)
		)
	);
}

export function Item( {
	item,
	count,
	strings,
	busy,
	actions,
	catalog,
	nested,
	columns,
} ) {
	const isModule = item.kind === 'module';
	const title = isModule ? item.title : strings.otherContent;
	const key = keyOf( item.path );
	// What the current user may do with it: nothing when it is locked for them; otherwise what the page allows.
	const frozen = !! item.frozen;
	// Protected: it stays where it is and on the page, but its content can be changed.
	const fixed = !! item.fixed;
	const can = ( kind ) =>
		! frozen &&
		actions.allowed[ kind ] !== false &&
		! ( fixed && [ 'add', 'remove', 'move' ].includes( kind ) );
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
			className: `kw-item${ isModule && ! item.enabled ? ' is-hidden' : '' }${ nested ? ' kw-item--nested' : '' }${ frozen ? ' is-frozen' : '' }`,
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
						: null,
					isModule && item.editorLock
						? h(
								'span',
								{ className: 'kw-badge kw-badge--lock' },
								h( Icon, { name: 'lock', size: 14 } ),
								item.editorLock === 'structure'
									? fixed
										? strings.fixedForEditors
										: strings.fixedForEditorsAdmin
									: frozen
										? strings.lockedForEditors
										: strings.lockedForEditorsAdmin
							)
						: frozen
							? h(
									'span',
									{ className: 'kw-badge kw-badge--lock' },
									h( Icon, { name: 'lock', size: 14 } ),
									strings.lockedForEditors
								)
							: null
				),
				h(
					'div',
					{ className: 'kw-item__actions' },
					isModule && can( 'edit' )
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
						: null,
					isModule &&
						! frozen &&
						item.name === 'news' &&
						actions.canCreateNews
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
						! frozen &&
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
					can( 'move' )
						? h( MoveMenu, {
								item,
								title,
								count,
								columns,
								strings,
								busy,
								actions,
								focusKey: key,
							} )
						: null,
					isModule && ! nested && ! frozen
						? h( LayoutMenu, {
								item,
								title,
								strings,
								busy,
								actions,
								focusKey: key,
							} )
						: null,
					isModule && actions.canLock
						? h( LockMenu, {
								item,
								title,
								strings,
								busy,
								actions,
								focusKey: key,
							} )
						: null,
					isModule && ! item.locked && ! frozen && ! fixed
						? icon(
								'toggle',
								item.enabled ? 'hide' : 'show',
								item.enabled ? strings.hide : strings.show,
								{ onClick: () => actions.toggle( item ) }
							)
						: null,
					isModule && can( 'add' )
						? icon( 'duplicate', 'duplicate', strings.duplicate, {
								disabled: ! actions.canAdd( item.name, nested ),
								onClick: () => actions.duplicate( item.path ),
							} )
						: null,
					isModule && ! item.locked && can( 'remove' )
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
								columnCount: Math.min(
									item.children.length,
									Number( item.values[ slots.countField ] ) ||
										item.children.length
								),
								strings,
								catalog,
								busy,
								actions,
								frozen,
							} )
						)
					)
				)
			: isModule && item.name === 'news' && item.enabled
				? h( NewsPreview, {
						html: item.html,
						className: 'kw-item__body',
						strings,
						actions,
						busy,
					} )
				: h( Preview, {
						html: item.html,
						className: `kw-item__body${ isModule ? '' : ' kw-item__body--text' }`,
					} )
	);
}

