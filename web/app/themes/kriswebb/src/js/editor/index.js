/**
 * Front-end editor. Loaded only for logged-in users who may edit the page.
 *
 * "Edit page" turns the modules into a list where each one can be edited (in a slide-out),
 * moved, hidden, duplicated or removed, and new ones added from the catalog. Every change is
 * one request; the server answers with the freshly rendered modules, so what is shown here is
 * always what visitors get.
 *
 * Built with the React and components that ship with WordPress (window.wp.*).
 */
import { FieldControl } from './fields.js';
import { Icon } from './icons.js';

const {
	createElement: h,
	createPortal,
	createRoot,
	useCallback,
	useEffect,
	useRef,
	useState,
} = window.wp.element;
const {
	Button,
	CheckboxControl,
	Modal,
	SelectControl,
	Spinner,
	TextControl,
	TextareaControl,
	Tooltip,
} = window.wp.components;
const apiFetch = window.wp.apiFetch;
const speak = ( message ) => window.wp.a11y && window.wp.a11y.speak( message );

const SIZE = { __next40pxDefaultSize: true };

/** Added to the address of a new page so that it opens in editing mode. */
const EDIT_HASH = 'kriswebb-edit';

/** Items form a tree (a columns module has columns, a column has cards). A path of indexes names one. */
const keyOf = ( path ) => path.join( '.' );

function findItem( items, key ) {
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

/** Server-rendered module markup. Inert while editing so links inside it cannot be followed by mistake. */
function Preview( { html, className } ) {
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
function AddSlot( { parent, position, label, strings, onAdd, disabled } ) {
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
function IconAction( {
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
function SlotBox( {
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
function LayoutMenu( { item, title, strings, busy, actions, focusKey } ) {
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

function Item( {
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

/** Footer of a slide-out with unsaved-changes confirmation: the buttons, or the question to discard. */
function FormFooter( {
	strings,
	error,
	confirming,
	saving,
	saveLabel,
	onDiscard,
	onKeep,
	onCancel,
	extra,
} ) {
	return h(
		'div',
		{ className: 'kw-form__footer' },
		error
			? h( 'p', { className: 'kw-form__error', role: 'alert' }, error )
			: null,
		confirming
			? h(
					'div',
					{ className: 'kw-form__confirm', role: 'alert' },
					h( 'p', null, strings.discardText ),
					h(
						Button,
						{
							...SIZE,
							variant: 'secondary',
							isDestructive: true,
							onClick: onDiscard,
						},
						strings.discard
					),
					h(
						Button,
						{ ...SIZE, variant: 'tertiary', onClick: onKeep },
						strings.keepEditing
					)
				)
			: [
					h(
						Button,
						{
							...SIZE,
							key: 'save',
							variant: 'primary',
							type: 'submit',
							isBusy: saving,
							disabled: saving,
							accessibleWhenDisabled: true,
						},
						saving ? strings.saving : saveLabel
					),
					h(
						Button,
						{
							...SIZE,
							key: 'cancel',
							variant: 'tertiary',
							onClick: onCancel,
						},
						strings.cancel
					),
					extra || null,
				]
	);
}

const statusOptions = ( strings, publishLabel, draftLabel ) => [
	{ value: 'publish', label: publishLabel },
	{ value: 'draft', label: draftLabel },
];

/**
 * The slide-out for a new page or news item. Both are ordinary posts built from our modules: the
 * text becomes a Rich text module. A page has a heading and text; news also a summary and categories.
 * When it is saved the browser goes to the new item, in editing mode, to add more modules.
 */
function CreateDialog( { kind, config, strings, onClose } ) {
	const isNews = kind === 'news';
	const [ values, setValues ] = useState( {
		title: '',
		excerpt: '',
		content: '',
		categories: [],
		status: config.canPublish ? 'publish' : 'draft',
	} );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const set = ( key ) => ( value ) => {
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
		setDirty( true );
	};
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );
	const toggleCategory = ( id, checked ) =>
		set( 'categories' )(
			checked
				? [ ...values.categories, id ]
				: values.categories.filter( ( value ) => value !== id )
		);

	const submit = ( event ) => {
		event.preventDefault();
		if ( ! values.title.trim() ) {
			setError( strings.needsHeading );
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( { path: config.path, method: 'POST', data: values } )
			.then( ( result ) => {
				setDirty( false );
				window.location.href = `${ result.url }#${ EDIT_HASH }`;
			} )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
		Modal,
		{
			title: isNews ? strings.createNews : strings.createPage,
			className: 'kw-slideout kw-slideout--wide',
			overlayClassName: 'kw-slideout-overlay',
			shouldCloseOnClickOutside: false,
			onRequestClose: requestClose,
		},
		h(
			'form',
			{ className: 'kw-form', onSubmit: submit },
			h(
				'div',
				{ className: 'kw-form__fields' },
				h(
					'div',
					{ className: 'kw-field' },
					h( TextControl, {
						...SIZE,
						__nextHasNoMarginBottom: true,
						label: strings.heading,
						value: values.title,
						onChange: set( 'title' ),
						required: true,
					} )
				),
				isNews
					? h(
							'div',
							{ className: 'kw-field' },
							h( TextareaControl, {
								__nextHasNoMarginBottom: true,
								label: strings.summary,
								help: strings.summaryHelp,
								rows: 3,
								value: values.excerpt,
								onChange: set( 'excerpt' ),
							} )
						)
					: null,
				h( FieldControl, {
					field: {
						type: 'richtext',
						variant: 'full',
						label: isNews ? strings.fullText : strings.pageText,
					},
					strings,
					id: `kw-create-${ kind }-body`,
					value: values.content,
					onChange: set( 'content' ),
				} ),
				isNews && config.categories.length
					? h(
							'fieldset',
							{ className: 'kw-group kw-field' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.categories
							),
							config.categories.map( ( category ) =>
								h( CheckboxControl, {
									key: category.id,
									__nextHasNoMarginBottom: true,
									label: category.name,
									checked: values.categories.includes(
										category.id
									),
									onChange: ( checked ) =>
										toggleCategory( category.id, checked ),
								} )
							)
						)
					: null,
				config.canPublish
					? h(
							'div',
							{ className: 'kw-field' },
							h( SelectControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.whenSaved,
								value: values.status,
								options: statusOptions(
									strings,
									strings.publishNow,
									strings.saveDraft
								),
								onChange: set( 'status' ),
							} )
						)
					: null
			),
			h( FormFooter, {
				strings,
				error,
				confirming,
				saving,
				saveLabel:
					values.status === 'publish'
						? strings.publishNow
						: strings.saveDraft,
				onDiscard: onClose,
				onKeep: () => setConfirming( false ),
				onCancel: requestClose,
			} )
		)
	);
}

/**
 * Add, rename and remove news categories. Each action is saved straight away (like a module
 * change); when the dialog closes after a change, the page is reloaded so lists show the result.
 */
function CategoriesDialog( { config, strings, onClose } ) {
	const [ categories, setCategories ] = useState( null );
	const [ names, setNames ] = useState( {} ); // Edited names by id.
	const [ newName, setNewName ] = useState( '' );
	const [ removing, setRemoving ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ changed, setChanged ] = useState( false );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		apiFetch( { path: config.path } )
			.then( setCategories )
			.catch( () => setError( strings.loadError ) );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	const send = ( options, announce ) => {
		setSaving( true );
		setError( '' );
		return apiFetch( options )
			.then( ( next ) => {
				setCategories( next );
				setNames( {} );
				setChanged( true );
				speak( announce || strings.saved );
				return true;
			} )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				return false;
			} )
			.finally( () => setSaving( false ) );
	};

	const close = () => ( changed ? window.location.reload() : onClose() );
	const add = ( event ) => {
		event.preventDefault();
		if ( newName.trim() ) {
			send( {
				path: config.path,
				method: 'POST',
				data: { name: newName },
			} ).then( ( ok ) => ok && setNewName( '' ) );
		}
	};

	return h(
		Modal,
		{
			title: strings.editCategories,
			className: 'kw-slideout',
			overlayClassName: 'kw-slideout-overlay',
			shouldCloseOnClickOutside: false,
			onRequestClose: close,
		},
		h(
			'div',
			{ className: 'kw-form' },
			h(
				'div',
				{ className: 'kw-form__fields' },
				error
					? h(
							'p',
							{ className: 'kw-form__error', role: 'alert' },
							error
						)
					: null,
				categories === null && ! error
					? h( 'p', null, strings.loading )
					: null,
				categories && categories.length === 0
					? h( 'p', null, strings.noCategories )
					: null,
				categories
					? categories.map( ( category ) => {
							const value =
								names[ category.id ] !== undefined
									? names[ category.id ]
									: category.name;
							const edited = value !== category.name;
							return h(
								'div',
								{
									key: category.id,
									className: 'kw-category',
									role: 'group',
									'aria-label': category.name,
								},
								h( TextControl, {
									...SIZE,
									__nextHasNoMarginBottom: true,
									label: strings.categoryName,
									value,
									help: [
										category.isDefault
											? strings.defaultCategory
											: null,
										strings.categoryCount.replace(
											'%d',
											category.count
										),
									]
										.filter( Boolean )
										.join( ' · ' ),
									onChange: ( next ) =>
										setNames( ( current ) => ( {
											...current,
											[ category.id ]: next,
										} ) ),
								} ),
								h(
									'div',
									{ className: 'kw-category__actions' },
									h(
										Button,
										{
											...SIZE,
											variant: 'secondary',
											disabled:
												! edited ||
												! value.trim() ||
												saving,
											accessibleWhenDisabled: true,
											onClick: () =>
												send( {
													path: `${ config.path }/${ category.id }`,
													method: 'POST',
													data: { name: value },
												} ),
										},
										strings.saveChanges
									),
									category.isDefault
										? null
										: h(
												Button,
												{
													...SIZE,
													variant: 'tertiary',
													isDestructive: true,
													disabled: saving,
													accessibleWhenDisabled: true,
													'aria-label': `${ strings.remove }: ${ category.name }`,
													onClick: () =>
														setRemoving( category ),
												},
												strings.remove
											)
								)
							);
						} )
					: null,
				h(
					'form',
					{
						className: 'kw-category kw-category--new',
						onSubmit: add,
					},
					h( TextControl, {
						...SIZE,
						__nextHasNoMarginBottom: true,
						label: strings.newCategory,
						value: newName,
						onChange: setNewName,
					} ),
					h(
						'div',
						{ className: 'kw-category__actions' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								type: 'submit',
								disabled: ! newName.trim() || saving,
								accessibleWhenDisabled: true,
							},
							strings.addCategory
						)
					)
				)
			),
			h(
				'div',
				{ className: 'kw-form__footer' },
				h(
					Button,
					{ ...SIZE, variant: 'primary', onClick: close },
					strings.done
				)
			)
		),
		removing
			? h(
					Modal,
					{
						title: `${ strings.remove }: ${ removing.name }`,
						size: 'small',
						onRequestClose: () => setRemoving( null ),
					},
					h( 'p', null, strings.categoryRemoveText ),
					h(
						'div',
						{ className: 'kw-row' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								isDestructive: true,
								onClick: () => {
									const target = removing;
									setRemoving( null );
									send( {
										path: `${ config.path }/${ target.id }`,
										method: 'DELETE',
									} );
								},
							},
							strings.remove
						),
						h(
							Button,
							{
								...SIZE,
								variant: 'tertiary',
								onClick: () => setRemoving( null ),
							},
							strings.cancel
						)
					)
				)
			: null
	);
}

/** Title, summary (news), status and removal of the page or news item being viewed. */
function SettingsDialog( { post, strings, onClose } ) {
	const [ values, setValues ] = useState( {
		title: post.title,
		excerpt: post.excerpt,
		status: post.status === 'publish' ? 'publish' : 'draft',
	} );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ deleting, setDeleting ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const set = ( key ) => ( value ) => {
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
		setDirty( true );
	};
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );
	// The status can be changed when the user may publish (to publish) or edit (to unpublish).
	const canChangeStatus =
		post.status === 'publish' ? post.canUnpublish : post.canPublish;

	const submit = ( event ) => {
		event.preventDefault();
		if ( ! values.title.trim() ) {
			setError( strings.needsHeading );
			return;
		}
		setSaving( true );
		setError( '' );
		// The status is sent only when it was changed here: a private or scheduled page is shown as
		// a draft in the list, and saving its heading must not turn it into one.
		const statusChanged =
			canChangeStatus &&
			values.status !==
				( post.status === 'publish' ? 'publish' : 'draft' );
		const data = {
			title: values.title,
			...( post.type === 'post' ? { excerpt: values.excerpt } : {} ),
			...( statusChanged ? { status: values.status } : {} ),
		};
		apiFetch( { path: post.path, method: 'POST', data } )
			.then( () => window.location.reload() )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	const remove = () => {
		setSaving( true );
		apiFetch( { path: post.path, method: 'DELETE' } )
			.then( ( result ) => {
				window.location.href = result.url;
			} )
			.catch( ( failure ) => {
				setDeleting( false );
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
		Modal,
		{
			title: strings.settingsTitle,
			className: 'kw-slideout',
			overlayClassName: 'kw-slideout-overlay',
			shouldCloseOnClickOutside: false,
			onRequestClose: requestClose,
		},
		h(
			'form',
			{ className: 'kw-form', onSubmit: submit },
			h(
				'div',
				{ className: 'kw-form__fields' },
				h(
					'div',
					{ className: 'kw-field' },
					h( TextControl, {
						...SIZE,
						__nextHasNoMarginBottom: true,
						label: strings.heading,
						value: values.title,
						onChange: set( 'title' ),
						required: true,
					} )
				),
				post.type === 'post'
					? h(
							'div',
							{ className: 'kw-field' },
							h( TextareaControl, {
								__nextHasNoMarginBottom: true,
								label: strings.summary,
								help: strings.summaryHelp,
								rows: 3,
								value: values.excerpt,
								onChange: set( 'excerpt' ),
							} )
						)
					: null,
				canChangeStatus
					? h(
							'div',
							{ className: 'kw-field' },
							h( SelectControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.status,
								value: values.status,
								options: statusOptions(
									strings,
									strings.statusPublished,
									strings.statusDraft
								),
								onChange: set( 'status' ),
							} )
						)
					: null
			),
			h( FormFooter, {
				strings,
				error,
				confirming,
				saving,
				saveLabel: strings.saveChanges,
				onDiscard: onClose,
				onKeep: () => setConfirming( false ),
				onCancel: requestClose,
				extra: post.canDelete
					? h(
							Button,
							{
								...SIZE,
								key: 'delete',
								variant: 'tertiary',
								isDestructive: true,
								onClick: () => setDeleting( true ),
							},
							strings.deletePost
						)
					: null,
			} )
		),
		deleting
			? h(
					Modal,
					{
						title: strings.deleteTitle,
						size: 'small',
						onRequestClose: () => setDeleting( false ),
					},
					h(
						'p',
						null,
						strings.deleteText.replace( '%s', post.title )
					),
					h(
						'div',
						{ className: 'kw-row' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								isDestructive: true,
								isBusy: saving,
								onClick: remove,
							},
							strings.deleteConfirm
						),
						h(
							Button,
							{
								...SIZE,
								variant: 'tertiary',
								onClick: () => setDeleting( false ),
							},
							strings.cancel
						)
					)
				)
			: null
	);
}

/** Whether a field is shown: its "showIf" conditions (field name to a value or a list of values) all hold. */
function isVisible( field, values ) {
	return Object.entries( field.showIf || {} ).every( ( [ name, expected ] ) =>
		[].concat( expected ).includes( String( values[ name ] ) )
	);
}

/** The slide-out with the fields of one module. */
function ModuleEditor( { item, module, strings, busy, onSave, onClose } ) {
	const [ values, setValues ] = useState( item.values );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );

	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );

	return h(
		Modal,
		{
			title: strings.editTitle.replace( '%s', item.title ),
			className: `kw-slideout${ Object.values( module.fields ).some( ( field ) => field.type === 'richtext' && field.variant === 'full' ) ? ' kw-slideout--wide' : '' }`,
			overlayClassName: 'kw-slideout-overlay',
			shouldCloseOnClickOutside: false,
			onRequestClose: requestClose,
		},
		h(
			'form',
			{
				className: 'kw-form',
				onSubmit: ( event ) => {
					event.preventDefault();
					onSave( values );
				},
			},
			h(
				'div',
				{ className: 'kw-form__fields' },
				Object.entries( module.fields )
					.filter( ( [ , field ] ) => isVisible( field, values ) )
					.map( ( [ name, field ] ) =>
						h( FieldControl, {
							key: name,
							field,
							strings,
							id: `kw-field-${ keyOf( item.path ) }-${ name }`,
							value: values[ name ],
							onChange: ( next ) => {
								setValues( ( current ) => ( {
									...current,
									[ name ]: next,
								} ) );
								setDirty( true );
							},
						} )
					)
			),
			h(
				'div',
				{ className: 'kw-form__footer' },
				confirming
					? h(
							'div',
							{ className: 'kw-form__confirm', role: 'alert' },
							h( 'p', null, strings.discardText ),
							h(
								Button,
								{
									...SIZE,
									variant: 'secondary',
									isDestructive: true,
									onClick: onClose,
								},
								strings.discard
							),
							h(
								Button,
								{
									...SIZE,
									variant: 'tertiary',
									onClick: () => setConfirming( false ),
								},
								strings.keepEditing
							)
						)
					: [
							h(
								Button,
								{
									...SIZE,
									key: 'save',
									variant: 'primary',
									type: 'submit',
									isBusy: busy,
									disabled: busy,
									accessibleWhenDisabled: true,
								},
								busy ? strings.saving : strings.saveChanges
							),
							h(
								Button,
								{
									...SIZE,
									key: 'cancel',
									variant: 'tertiary',
									onClick: requestClose,
								},
								strings.cancel
							),
						]
			)
		)
	);
}

function Catalog( { catalog, strings, canAdd, onChoose, onClose } ) {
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

function App( { config, container } ) {
	const { strings, path, blockEditorUrl, create, post, categories } = config;
	// Archives and the like have no modules to edit, but pages and news can still be created.
	const editable = !! path && !! container;
	const [ editing, setEditing ] = useState( false );
	const [ data, setData ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ problem, setProblem ] = useState( null ); // { message, conflict }
	const [ editKey, setEditKey ] = useState( null ); // Key (path) of the module open in the slide-out.
	const [ addAt, setAddAt ] = useState( null ); // { parent, position } where a module is being added.
	const [ removing, setRemoving ] = useState( null );
	const [ dialog, setDialog ] = useState( null ); // 'page', 'news' or 'settings'.
	const [ list, setList ] = useState( null ); // Element the list is rendered into.
	const [ banner, setBanner ] = useState( null ); // Element for the strip at the top of the page.
	const focusNext = useRef( null );

	const load = useCallback( () => {
		setBusy( true );
		setProblem( null );
		return apiFetch( { path } )
			.then( setData )
			.catch( () =>
				setProblem( { message: strings.loadError, conflict: true } )
			)
			.finally( () => setBusy( false ) );
	}, [ path, strings ] );

	/** Sends one change. Resolves to the new data, or null when it was not saved. */
	const change = useCallback(
		( op, focus ) => {
			setBusy( true );
			setProblem( null );
			return apiFetch( {
				path,
				method: 'POST',
				data: { version: data.version, op },
			} )
				.then( ( next ) => {
					focusNext.current = focus || null;
					setData( next );
					speak( strings.saved );
					return next;
				} )
				.catch( ( error ) => {
					const conflict =
						error && error.code === 'kriswebb_conflict';
					setProblem( {
						message: conflict
							? strings.conflict
							: ( error && error.message ) || strings.error,
						conflict,
					} );
					return null;
				} )
				.finally( () => setBusy( false ) );
		},
		[ path, data, strings ]
	);

	// Move focus to where the changed module ended up.
	useEffect( () => {
		if ( ! focusNext.current || ! list ) {
			return;
		}
		const wanted = [].concat( focusNext.current );
		focusNext.current = null;
		for ( const key of wanted ) {
			const target = list.querySelector(
				`[data-kw-focus="${ key }"]:not([aria-disabled="true"])`
			);
			if ( target ) {
				target.focus();
				break;
			}
		}
	}, [ data, list ] );

	const start = () => {
		const holder = document.createElement( 'div' );
		holder.className = 'kw-list';
		container.textContent = '';
		container.classList.add( 'modules--editing' );
		container.append( holder );
		document.documentElement.classList.add( 'kw-editing' );
		// The strip goes right after the skip link, so it is the first thing on the page after it.
		const strip = document.createElement( 'div' );
		strip.className = 'kw-editbar-holder';
		const skip = document.querySelector( '.skip-link' );
		document.body.insertBefore(
			strip,
			skip ? skip.nextSibling : document.body.firstChild
		);
		setBanner( strip );
		setList( holder );
		setEditing( true );
		load();
	};

	const stop = () => {
		// Back to exactly what visitors see. The server renders it: only the page template knows
		// which heading is the h1 and where the breadcrumbs go, so the page is loaded again.
		window.location.reload();
	};

	const items = data ? data.items : [];
	const catalog = data ? data.catalog : [];
	// Duplicating on the page respects "multiple"; inside a container there is no such limit.
	const canAdd = ( name, nested ) => {
		const module = catalog.find( ( entry ) => entry.name === name );
		return (
			!! module &&
			( nested ||
				module.multiple ||
				! items.some( ( item ) => item.name === name ) )
		);
	};

	/** The modules that may be added at a place: what the container accepts, or on the page what stands on its own. */
	const candidates = ( parent ) => {
		if ( ! parent.length ) {
			return catalog.filter(
				( entry ) => entry.standalone && ! entry.internal
			);
		}
		const holder = findItem( items, keyOf( parent ) );
		const accepts =
			( holder &&
				(
					catalog.find( ( entry ) => entry.name === holder.name ) ||
					{}
				).accepts ) ||
			[];
		return catalog.filter( ( entry ) => accepts.includes( entry.name ) );
	};

	const add = ( name ) => {
		const { parent, position } = addAt;
		setAddAt( null );
		change( { type: 'add', module: name, position, parent } ).then(
			( next ) => next && setEditKey( keyOf( [ ...parent, position ] ) )
		);
	};

	// Inside a container with a single allowed module the choice is made for you; otherwise the catalog opens.
	const addTo = ( parent, position ) => {
		const options = candidates( parent );
		if ( parent.length && options.length === 1 ) {
			change( {
				type: 'add',
				module: options[ 0 ].name,
				position,
				parent,
			} ).then(
				( next ) =>
					next && setEditKey( keyOf( [ ...parent, position ] ) )
			);
			return;
		}
		setAddAt( { parent, position } );
	};

	const actions = {
		canAdd,
		addTo,
		edit: setEditKey,
		move: ( from, to, direction ) => {
			const parent = from.slice( 0, -1 );
			return change( { type: 'move', path: from, to }, [
				`${ direction }:${ keyOf( [ ...parent, to ] ) }`,
				`${ direction === 'up' ? 'down' : 'up' }:${ keyOf( [ ...parent, to ] ) }`,
			] );
		},
		toggle: ( item ) =>
			change(
				{ type: 'toggle', path: item.path, enabled: ! item.enabled },
				`toggle:${ keyOf( item.path ) }`
			),
		space: ( item, side ) =>
			change(
				{
					type: 'space',
					path: item.path,
					side,
					value: ! ( side === 'top'
						? item.spaceTop
						: item.spaceBottom ),
				},
				`${ side === 'top' ? 'spaceTop' : 'spaceBottom' }:${ keyOf( item.path ) }`
			),
		width: ( item, value ) =>
			change(
				{ type: 'width', path: item.path, value },
				`width-${ value }:${ keyOf( item.path ) }`
			),
		duplicate: ( from ) =>
			change(
				{ type: 'duplicate', path: from },
				`edit:${ keyOf( [ ...from.slice( 0, -1 ), from[ from.length - 1 ] + 1 ] ) }`
			),
		askRemove: setRemoving,
		createNews: () => setDialog( 'news' ),
		canEditCategories: categories.canManage,
		editCategories: () => setDialog( 'categories' ),
	};

	// Closing the slide-out returns focus to the Edit button of that module.
	const closeEditor = ( key ) => {
		setEditKey( null );
		window.setTimeout( () => {
			const button =
				list && list.querySelector( `[data-kw-focus="edit:${ key }"]` );
			if ( button ) {
				button.focus();
			}
		}, 50 );
	};

	// The dock menu (outside this component) asks for the dialogs with data-kw-action buttons.
	useEffect( () => {
		const onClick = ( event ) => {
			const button =
				event.target.closest &&
				event.target.closest( '[data-kw-action]' );
			const wanted = {
				'create-page': 'page',
				'create-news': 'news',
				settings: 'settings',
			}[ button ? button.dataset.kwAction : '' ];
			if ( ! wanted ) {
				return;
			}
			const menu = button.closest( 'details' );
			if ( menu ) {
				menu.open = false;
			}
			setDialog( wanted );
		};
		document.addEventListener( 'click', onClick );
		return () => document.removeEventListener( 'click', onClick );
	}, [] );

	// A page that was just created opens in editing mode.
	useEffect( () => {
		if ( editable && window.location.hash === `#${ EDIT_HASH }` ) {
			window.history.replaceState(
				null,
				'',
				window.location.pathname + window.location.search
			);
			start();
		}
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	const editItem = editKey !== null ? findItem( items, editKey ) : null;

	return h(
		'div',
		{ className: 'kw-dock__controls' },
		problem
			? h(
					'div',
					{ className: 'kw-toast', role: 'alert' },
					h( 'p', null, problem.message ),
					problem.conflict
						? h(
								'button',
								{
									type: 'button',
									className: 'kw-chip kw-chip--primary',
									onClick: load,
								},
								strings.reload
							)
						: h(
								'button',
								{
									type: 'button',
									className: 'kw-chip',
									onClick: () => setProblem( null ),
								},
								strings.close
							)
				)
			: null,
		editing
			? [
					busy
						? h(
								'span',
								{ key: 'busy', className: 'kw-dock__busy' },
								h( Spinner, null ),
								h(
									'span',
									{ className: 'screen-reader-text' },
									strings.saving
								)
							)
						: null,
					h(
						'button',
						{
							key: 'add',
							type: 'button',
							className: 'kw-chip',
							'aria-disabled': busy || ! data || undefined,
							onClick:
								busy || ! data
									? undefined
									: () => addTo( [], items.length ),
						},
						h( Icon, { name: 'plus', size: 16 } ),
						strings.addModule
					),
					h(
						'button',
						{
							key: 'done',
							type: 'button',
							className: 'kw-chip kw-chip--primary',
							onClick: stop,
						},
						h( Icon, { name: 'check', size: 16 } ),
						strings.done
					),
				]
			: [
					editable
						? h(
								'button',
								{
									key: 'edit',
									type: 'button',
									className: 'kw-chip kw-chip--primary',
									onClick: start,
								},
								h( Icon, { name: 'edit', size: 16 } ),
								strings.editPage
							)
						: null,
				],
		editing && banner
			? createPortal(
					h(
						'div',
						{
							className: 'kw-editbar',
							role: 'region',
							'aria-label': strings.editingMode,
						},
						h(
							'p',
							{ className: 'kw-editbar__text' },
							h( 'strong', null, strings.editingMode ),
							h( 'span', null, strings.editingNote )
						),
						h(
							'button',
							{
								type: 'button',
								className: 'kw-editbar__button',
								onClick: stop,
							},
							strings.done
						)
					),
					banner
				)
			: null,
		editing && list
			? createPortal(
					data
						? [
								items.length === 0
									? h(
											'p',
											{
												key: 'note',
												className: 'kw-note',
											},
											strings.empty
										)
									: null,
								h( AddSlot, {
									key: 'slot-0',
									parent: [],
									position: 0,
									strings,
									onAdd: addTo,
									disabled: busy,
								} ),
								...items.flatMap( ( item ) => [
									h( Item, {
										key: `item-${ item.index }`,
										item,
										count: items.length,
										strings,
										blockEditorUrl,
										busy,
										actions,
										catalog,
									} ),
									h( AddSlot, {
										key: `slot-${ item.index + 1 }`,
										parent: [],
										position: item.index + 1,
										strings,
										onAdd: addTo,
										disabled: busy,
									} ),
								] ),
							]
						: h(
								'p',
								{ className: 'kw-note' },
								problem ? '' : strings.loading
							),
					list
				)
			: null,
		editItem && editItem.kind === 'module'
			? h( ModuleEditor, {
					key: `${ editKey }-${ data.version }`,
					item: editItem,
					module: catalog.find(
						( entry ) => entry.name === editItem.name
					),
					strings,
					busy,
					onClose: () => closeEditor( editKey ),
					onSave: ( values ) =>
						change( {
							type: 'update',
							path: editItem.path,
							values,
						} ).then( ( next ) => next && closeEditor( editKey ) ),
				} )
			: null,
		dialog === 'page' || dialog === 'news'
			? h( CreateDialog, {
					kind: dialog,
					config: create[ dialog ],
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		dialog === 'categories' && categories.canManage
			? h( CategoriesDialog, {
					config: categories,
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		dialog === 'settings' && post
			? h( SettingsDialog, {
					post,
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		addAt !== null && ! busy
			? h( Catalog, {
					catalog: candidates( addAt.parent ),
					strings,
					canAdd: ( name ) => canAdd( name, addAt.parent.length > 0 ),
					onChoose: add,
					onClose: () => setAddAt( null ),
				} )
			: null,
		removing
			? h(
					Modal,
					{
						title: strings.removeTitle,
						size: 'small',
						onRequestClose: () => setRemoving( null ),
					},
					h(
						'p',
						null,
						strings.removeText.replace( '%s', removing.title )
					),
					h(
						'div',
						{ className: 'kw-row' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								isDestructive: true,
								onClick: () => {
									const removePath = removing.path;
									setRemoving( null );
									change(
										{ type: 'remove', path: removePath },
										`slot:${ keyOf( removePath.slice( 0, -1 ) ) }:${ removePath[ removePath.length - 1 ] }`
									);
								},
							},
							strings.removeConfirm
						),
						h(
							Button,
							{
								...SIZE,
								variant: 'tertiary',
								onClick: () => setRemoving( null ),
							},
							strings.cancel
						)
					)
				)
			: null
	);
}

const dataElement = document.getElementById(
	'wp-script-module-data-kriswebb-editor'
);
const container = document.querySelector( '.modules' );
const dock = document.getElementById( 'kriswebb-dock-editor' );

if ( dataElement && dock && window.wp && window.wp.components ) {
	createRoot( dock ).render(
		h( App, { config: JSON.parse( dataElement.textContent ), container } )
	);
}
