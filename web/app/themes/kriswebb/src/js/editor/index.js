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

const { createElement: h, createPortal, createRoot, useCallback, useEffect, useRef, useState } = window.wp.element;
const { Button, CheckboxControl, Modal, SelectControl, Spinner, TextControl, TextareaControl, Tooltip } = window.wp.components;
const apiFetch = window.wp.apiFetch;
const speak = ( message ) => window.wp.a11y && window.wp.a11y.speak( message );

const SIZE = { __next40pxDefaultSize: true };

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
	return h( 'div', { className, inert: '', dangerouslySetInnerHTML: { __html: html } } );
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
			{ type: 'button', className: 'kw-chip', 'aria-disabled': disabled || undefined, 'data-kw-focus': `slot:${ keyOf( parent ) }:${ position }`, onClick: disabled ? undefined : () => onAdd( parent, position ) },
			h( Icon, { name: 'plus', size: 16 } ),
			label || strings.addModuleHere
		)
	);
}

/** Icon-only action. The name is in aria-label and in a tooltip shown on hover and on keyboard focus. */
function IconAction( { icon, label, title, focusKey, disabled, danger, onClick } ) {
	return h(
		Tooltip,
		{ text: label },
		h(
			'button',
			{
				type: 'button',
				className: `kw-icon-button${ danger ? ' is-danger' : '' }`,
				'aria-label': `${ label }: ${ title }`,
				'aria-disabled': disabled || undefined,
				'data-kw-focus': focusKey,
				onClick: disabled ? undefined : onClick,
			},
			h( Icon, { name: icon } )
		)
	);
}

/** A surface inside a container (a column). Its modules are edited here, and only the allowed kinds can be added. */
function SlotBox( { column, strings, catalog, busy, actions, blockEditorUrl } ) {
	const module = catalog.find( ( entry ) => entry.name === column.name ) || { accepts: [], title: '' };
	const accepted = module.accepts.map( ( name ) => catalog.find( ( entry ) => entry.name === name ) ).filter( Boolean );
	const label = accepted.length === 1 ? strings.addTo.replace( '%s', accepted[ 0 ].title.toLocaleLowerCase() ) : strings.addModuleHere;
	const name = `${ module.title } ${ column.index + 1 }`;
	return h(
		'div',
		{ className: 'kw-slotbox', role: 'group', 'aria-label': name },
		h( 'p', { className: 'kw-slotbox__title' }, name ),
		h( AddSlot, { parent: column.path, position: 0, label, strings, onAdd: actions.addTo, disabled: busy } ),
		column.children.flatMap( ( child ) => [
			h( Item, { key: `item-${ keyOf( child.path ) }`, item: child, count: column.children.length, strings, blockEditorUrl, busy, actions, catalog, nested: true } ),
			h( AddSlot, { key: `slot-${ keyOf( child.path ) }`, parent: column.path, position: child.index + 1, label, strings, onAdd: actions.addTo, disabled: busy } ),
		] )
	);
}

function Item( { item, count, strings, blockEditorUrl, busy, actions, catalog, nested } ) {
	const isModule = item.kind === 'module';
	const title = isModule ? item.title : strings.otherContent;
	const key = keyOf( item.path );
	const slots = isModule ? ( catalog.find( ( entry ) => entry.name === item.name ) || {} ).slots : null;
	const icon = ( kind, name, label, props ) => h( IconAction, { icon: name, label, title, focusKey: `${ kind }:${ key }`, ...props, disabled: busy || props.disabled } );

	return h(
		'section',
		{ className: `kw-item${ isModule && ! item.enabled ? ' is-hidden' : '' }${ nested ? ' kw-item--nested' : '' }`, 'aria-label': title },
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
					isModule && ! item.enabled ? h( 'span', { className: 'kw-badge' }, strings.hidden ) : null,
					isModule && item.locked ? h( 'span', { className: 'kw-badge kw-badge--quiet' }, strings.alwaysShown ) : null
				),
				h(
					'div',
					{ className: 'kw-item__actions' },
					isModule
						? h(
								'button',
								{ type: 'button', className: 'kw-chip kw-chip--primary', 'aria-label': `${ strings.edit }: ${ title }`, 'aria-disabled': busy || undefined, 'data-kw-focus': `edit:${ key }`, onClick: busy ? undefined : () => actions.edit( key ) },
								h( Icon, { name: 'edit', size: 16 } ),
								strings.edit
						  )
						: h( 'a', { className: 'kw-chip', href: blockEditorUrl }, strings.openBlockEditor ),
					isModule && item.name === 'news'
						? h(
								'button',
								{ type: 'button', className: 'kw-chip', 'aria-label': `${ strings.createNews }: ${ title }`, 'aria-disabled': busy || undefined, 'data-kw-focus': `news:${ key }`, onClick: busy ? undefined : () => actions.createNews( key ) },
								h( Icon, { name: 'plus', size: 16 } ),
								strings.createNews
						  )
						: null,
					icon( 'up', 'up', strings.moveUp, { disabled: item.index === 0, onClick: () => actions.move( item.path, item.index - 1, 'up' ) } ),
					icon( 'down', 'down', strings.moveDown, { disabled: item.index === count - 1, onClick: () => actions.move( item.path, item.index + 1, 'down' ) } ),
					isModule && ! item.locked ? icon( 'toggle', item.enabled ? 'hide' : 'show', item.enabled ? strings.hide : strings.show, { onClick: () => actions.toggle( item ) } ) : null,
					isModule ? icon( 'duplicate', 'duplicate', strings.duplicate, { disabled: ! actions.canAdd( item.name, nested ), onClick: () => actions.duplicate( item.path ) } ) : null,
					isModule && ! item.locked ? icon( 'remove', 'remove', strings.remove, { danger: true, onClick: () => actions.askRemove( item ) } ) : null
				)
			)
		),
		slots && slots.module
			? h(
					'div',
					{ className: 'kw-item__body kw-item__body--slots' },
					item.values.heading ? h( 'p', { className: 'kw-item__heading' }, item.values.heading ) : null,
					h(
						'div',
						{ className: 'kw-slots', style: { '--kw-cols': item.values[ slots.countField ] || item.children.length } },
						item.children.map( ( column ) => h( SlotBox, { key: keyOf( column.path ), column, strings, catalog, busy, actions, blockEditorUrl } ) )
					)
			  )
			: h( Preview, { html: item.html, className: `kw-item__body${ isModule ? '' : ' kw-item__body--text' }` } )
	);
}

/** The slide-out for a new news item. It creates an ordinary post, stored like one written in the block editor. */
function NewsEditor( { news, strings, onCreated, onClose } ) {
	const [ values, setValues ] = useState( { title: '', excerpt: '', content: '', categories: [], status: news.canPublish ? 'publish' : 'draft' } );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const set = ( key ) => ( value ) => {
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
		setDirty( true );
	};
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );
	const toggleCategory = ( id, checked ) => set( 'categories' )( checked ? [ ...values.categories, id ] : values.categories.filter( ( value ) => value !== id ) );

	const submit = ( event ) => {
		event.preventDefault();
		if ( ! values.title.trim() ) {
			setError( strings.newsNeedsHeading );
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( { path: news.path, method: 'POST', data: values } )
			.then( onCreated )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
		Modal,
		{ title: strings.createNews, className: 'kw-slideout', overlayClassName: 'kw-slideout-overlay', shouldCloseOnClickOutside: false, onRequestClose: requestClose },
		h(
			'form',
			{ className: 'kw-form', onSubmit: submit },
			h(
				'div',
				{ className: 'kw-form__fields' },
				h( 'div', { className: 'kw-field' }, h( TextControl, { ...SIZE, __nextHasNoMarginBottom: true, label: strings.newsHeading, value: values.title, onChange: set( 'title' ), required: true } ) ),
				h( 'div', { className: 'kw-field' }, h( TextareaControl, { __nextHasNoMarginBottom: true, label: strings.newsSummary, help: strings.newsSummaryHelp, rows: 3, value: values.excerpt, onChange: set( 'excerpt' ) } ) ),
				h( FieldControl, { field: { type: 'richtext', label: strings.newsBody }, strings, id: 'kw-news-body', value: values.content, onChange: set( 'content' ) } ),
				news.categories.length
					? h(
							'fieldset',
							{ className: 'kw-group kw-field' },
							h( 'legend', { className: 'kw-group__legend' }, strings.newsCategories ),
							news.categories.map( ( category ) => h( CheckboxControl, { key: category.id, __nextHasNoMarginBottom: true, label: category.name, checked: values.categories.includes( category.id ), onChange: ( checked ) => toggleCategory( category.id, checked ) } ) )
					  )
					: null,
				news.canPublish
					? h(
							'div',
							{ className: 'kw-field' },
							h( SelectControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.newsStatus,
								value: values.status,
								options: [ { value: 'publish', label: strings.newsPublish }, { value: 'draft', label: strings.newsDraft } ],
								onChange: set( 'status' ),
							} )
					  )
					: null
			),
			h(
				'div',
				{ className: 'kw-form__footer' },
				error ? h( 'p', { className: 'kw-form__error', role: 'alert' }, error ) : null,
				confirming
					? h(
							'div',
							{ className: 'kw-form__confirm', role: 'alert' },
							h( 'p', null, strings.discardText ),
							h( Button, { ...SIZE, variant: 'secondary', isDestructive: true, onClick: onClose }, strings.discard ),
							h( Button, { ...SIZE, variant: 'tertiary', onClick: () => setConfirming( false ) }, strings.keepEditing )
					  )
					: [
							h( Button, { ...SIZE, key: 'save', variant: 'primary', type: 'submit', isBusy: saving, disabled: saving, accessibleWhenDisabled: true }, saving ? strings.saving : values.status === 'publish' ? strings.newsPublish : strings.newsDraft ),
							h( Button, { ...SIZE, key: 'cancel', variant: 'tertiary', onClick: requestClose }, strings.cancel ),
					  ]
			)
		)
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
		{ title: strings.editTitle.replace( '%s', item.title ), className: 'kw-slideout', overlayClassName: 'kw-slideout-overlay', shouldCloseOnClickOutside: false, onRequestClose: requestClose },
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
				Object.entries( module.fields ).map( ( [ name, field ] ) =>
					h( FieldControl, {
						key: name,
						field,
						strings,
						id: `kw-field-${ keyOf( item.path ) }-${ name }`,
						value: values[ name ],
						onChange: ( next ) => {
							setValues( ( current ) => ( { ...current, [ name ]: next } ) );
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
							h( Button, { ...SIZE, variant: 'secondary', isDestructive: true, onClick: onClose }, strings.discard ),
							h( Button, { ...SIZE, variant: 'tertiary', onClick: () => setConfirming( false ) }, strings.keepEditing )
					  )
					: [
							h( Button, { ...SIZE, key: 'save', variant: 'primary', type: 'submit', isBusy: busy, disabled: busy, accessibleWhenDisabled: true }, busy ? strings.saving : strings.saveChanges ),
							h( Button, { ...SIZE, key: 'cancel', variant: 'tertiary', onClick: requestClose }, strings.cancel ),
					  ]
			)
		)
	);
}

function Catalog( { catalog, strings, canAdd, onChoose, onClose } ) {
	// canAdd already limits the list to what may be added here.
	return h(
		Modal,
		{ title: strings.addModule, className: 'kw-catalog', onRequestClose: onClose },
		h(
			'ul',
			{ className: 'kw-catalog__list' },
			catalog.map( ( module ) => {
				const available = canAdd( module.name );
				return h(
					'li',
					{ key: module.name },
					h(
						'button',
						{ type: 'button', className: 'kw-catalog__item', disabled: ! available, onClick: () => onChoose( module.name ) },
						h( 'span', { className: `dashicons dashicons-${ module.icon }`, 'aria-hidden': 'true' } ),
						h(
							'span',
							{ className: 'kw-catalog__text' },
							h( 'strong', null, module.title ),
							h( 'span', null, available ? module.description : strings.alreadyAdded )
						)
					)
				);
			} )
		)
	);
}

function App( { config, container } ) {
	const { strings, path, blockEditorUrl, news } = config;
	const [ editing, setEditing ] = useState( false );
	const [ data, setData ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ problem, setProblem ] = useState( null ); // { message, conflict }
	const [ editKey, setEditKey ] = useState( null ); // Key (path) of the module open in the slide-out.
	const [ addAt, setAddAt ] = useState( null ); // { parent, position } where a module is being added.
	const [ removing, setRemoving ] = useState( null );
	const [ newsFor, setNewsFor ] = useState( null ); // Key of the news module the dialog was opened from.
	const [ notice, setNotice ] = useState( null ); // { message, url }
	const [ list, setList ] = useState( null ); // Element the list is rendered into.
	const focusNext = useRef( null );

	const load = useCallback( () => {
		setBusy( true );
		setProblem( null );
		return apiFetch( { path } )
			.then( setData )
			.catch( () => setProblem( { message: strings.loadError, conflict: true } ) )
			.finally( () => setBusy( false ) );
	}, [ path, strings ] );

	/** Sends one change. Resolves to the new data, or null when it was not saved. */
	const change = useCallback(
		( op, focus ) => {
			setBusy( true );
			setProblem( null );
			return apiFetch( { path, method: 'POST', data: { version: data.version, op } } )
				.then( ( next ) => {
					focusNext.current = focus || null;
					setData( next );
					speak( strings.saved );
					return next;
				} )
				.catch( ( error ) => {
					const conflict = error && error.code === 'kriswebb_conflict';
					setProblem( { message: conflict ? strings.conflict : ( error && error.message ) || strings.error, conflict } );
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
			const target = list.querySelector( `[data-kw-focus="${ key }"]:not([aria-disabled="true"])` );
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
		setList( holder );
		setEditing( true );
		load();
	};

	const stop = () => {
		// Back to exactly what visitors see: the modules that are turned on, without editing chrome.
		setList( null );
		setEditing( false );
		container.classList.remove( 'modules--editing' );
		document.documentElement.classList.remove( 'kw-editing' );
		if ( data ) {
			container.innerHTML = data.items.filter( ( item ) => item.kind !== 'module' || item.enabled ).map( ( item ) => item.html ).join( '\n' );
		} else {
			window.location.reload();
		}
	};

	const items = data ? data.items : [];
	const catalog = data ? data.catalog : [];
	// Duplicating on the page respects "multiple"; inside a container there is no such limit.
	const canAdd = ( name, nested ) => {
		const module = catalog.find( ( entry ) => entry.name === name );
		return !! module && ( nested || module.multiple || ! items.some( ( item ) => item.name === name ) );
	};

	/** The modules that may be added at a place: what the container accepts, or on the page what stands on its own. */
	const candidates = ( parent ) => {
		if ( ! parent.length ) {
			return catalog.filter( ( entry ) => entry.standalone && ! entry.internal );
		}
		const container = findItem( items, keyOf( parent ) );
		const accepts = ( container && ( catalog.find( ( entry ) => entry.name === container.name ) || {} ).accepts ) || [];
		return catalog.filter( ( entry ) => accepts.includes( entry.name ) );
	};

	const add = ( name ) => {
		const { parent, position } = addAt;
		setAddAt( null );
		change( { type: 'add', module: name, position, parent } ).then( ( next ) => next && setEditKey( keyOf( [ ...parent, position ] ) ) );
	};

	// Inside a container with a single allowed module the choice is made for you; otherwise the catalog opens.
	const addTo = ( parent, position ) => {
		const options = candidates( parent );
		if ( parent.length && options.length === 1 ) {
			change( { type: 'add', module: options[ 0 ].name, position, parent } ).then( ( next ) => next && setEditKey( keyOf( [ ...parent, position ] ) ) );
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
			return change( { type: 'move', path: from, to }, [ `${ direction }:${ keyOf( [ ...parent, to ] ) }`, `${ direction === 'up' ? 'down' : 'up' }:${ keyOf( [ ...parent, to ] ) }` ] );
		},
		toggle: ( item ) => change( { type: 'toggle', path: item.path, enabled: ! item.enabled }, `toggle:${ keyOf( item.path ) }` ),
		duplicate: ( path ) => change( { type: 'duplicate', path }, `edit:${ keyOf( [ ...path.slice( 0, -1 ), path[ path.length - 1 ] + 1 ] ) }` ),
		askRemove: setRemoving,
		createNews: setNewsFor,
	};

	// Closing the slide-out returns focus to the Edit button of that module.
	const closeEditor = ( key ) => {
		setEditKey( null );
		window.setTimeout( () => {
			const button = list && list.querySelector( `[data-kw-focus="edit:${ key }"]` );
			if ( button ) {
				button.focus();
			}
		}, 50 );
	};

	// A news item was created: close the dialog, reload the modules so the list shows it, and tell the editor.
	const newsCreated = ( result ) => {
		const index = newsFor; // Key of the module.
		setNewsFor( null );
		const message = result.status === 'publish' ? strings.newsPublished : strings.newsDrafted;
		setNotice( { message, url: result.editUrl } );
		speak( message );
		load().then( () => {
			const button = list && list.querySelector( `[data-kw-focus="news:${ index }"]` );
			if ( button ) {
				button.focus();
			}
		} );
	};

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
						? h( 'button', { type: 'button', className: 'kw-chip kw-chip--primary', onClick: load }, strings.reload )
						: h( 'button', { type: 'button', className: 'kw-chip', onClick: () => setProblem( null ) }, strings.close )
			  )
			: null,
		notice
			? h(
					'div',
					{ className: 'kw-toast', role: 'status' },
					h( 'p', null, notice.message ),
					notice.url ? h( 'a', { className: 'kw-chip', href: notice.url }, strings.newsEdit ) : null,
					h( 'button', { type: 'button', className: 'kw-chip', onClick: () => setNotice( null ) }, strings.close )
			  )
			: null,
		editing
			? [
					busy ? h( 'span', { key: 'busy', className: 'kw-dock__busy' }, h( Spinner, null ), h( 'span', { className: 'screen-reader-text' }, strings.saving ) ) : null,
					h(
						'button',
						{ key: 'add', type: 'button', className: 'kw-chip', 'aria-disabled': busy || ! data || undefined, onClick: busy || ! data ? undefined : () => addTo( [], items.length ) },
						h( Icon, { name: 'plus', size: 16 } ),
						strings.addModule
					),
					h( 'button', { key: 'done', type: 'button', className: 'kw-chip kw-chip--primary', onClick: stop }, h( Icon, { name: 'check', size: 16 } ), strings.done ),
			  ]
			: h( 'button', { type: 'button', className: 'kw-chip kw-chip--primary', onClick: start }, h( Icon, { name: 'edit', size: 16 } ), strings.editPage ),
		editing && list
			? createPortal(
					data
						? [
								h( 'p', { key: 'note', className: 'kw-note' }, items.length === 0 ? strings.empty : strings.editingNote ),
								h( AddSlot, { key: 'slot-0', parent: [], position: 0, strings, onAdd: addTo, disabled: busy } ),
								...items.flatMap( ( item ) => [
									h( Item, { key: `item-${ item.index }`, item, count: items.length, strings, blockEditorUrl, busy, actions, catalog } ),
									h( AddSlot, { key: `slot-${ item.index + 1 }`, parent: [], position: item.index + 1, strings, onAdd: addTo, disabled: busy } ),
								] ),
						  ]
						: h( 'p', { className: 'kw-note' }, problem ? '' : strings.loading ),
					list
			  )
			: null,
		editItem && editItem.kind === 'module'
			? h( ModuleEditor, {
					key: `${ editKey }-${ data.version }`,
					item: editItem,
					module: catalog.find( ( entry ) => entry.name === editItem.name ),
					strings,
					busy,
					onClose: () => closeEditor( editKey ),
					onSave: ( values ) => change( { type: 'update', path: editItem.path, values } ).then( ( next ) => next && closeEditor( editKey ) ),
			  } )
			: null,
		newsFor !== null ? h( NewsEditor, { news, strings, onCreated: newsCreated, onClose: () => setNewsFor( null ) } ) : null,
		addAt !== null && ! busy ? h( Catalog, { catalog: candidates( addAt.parent ), strings, canAdd: ( name ) => canAdd( name, addAt.parent.length > 0 ), onChoose: add, onClose: () => setAddAt( null ) } ) : null,
		removing
			? h(
					Modal,
					{ title: strings.removeTitle, size: 'small', onRequestClose: () => setRemoving( null ) },
					h( 'p', null, strings.removeText.replace( '%s', removing.title ) ),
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
									change( { type: 'remove', path: removePath }, `slot:${ keyOf( removePath.slice( 0, -1 ) ) }:${ removePath[ removePath.length - 1 ] }` );
								},
							},
							strings.removeConfirm
						),
						h( Button, { ...SIZE, variant: 'tertiary', onClick: () => setRemoving( null ) }, strings.cancel )
					)
			  )
			: null
	);
}

const dataElement = document.getElementById( 'wp-script-module-data-kriswebb-editor' );
const container = document.querySelector( '.modules' );
const dock = document.getElementById( 'kriswebb-dock-editor' );

if ( dataElement && container && dock && window.wp && window.wp.components ) {
	createRoot( dock ).render( h( App, { config: JSON.parse( dataElement.textContent ), container } ) );
}
