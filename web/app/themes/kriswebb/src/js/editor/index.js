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

/** Server-rendered module markup. Inert while editing so links inside it cannot be followed by mistake. */
function Preview( { html, className } ) {
	return h( 'div', { className, inert: '', dangerouslySetInnerHTML: { __html: html } } );
}

function AddSlot( { position, strings, onAdd, disabled } ) {
	return h(
		'div',
		{ className: 'kw-slot' },
		h(
			'button',
			{ type: 'button', className: 'kw-chip', 'aria-disabled': disabled || undefined, 'data-kw-focus': `slot:${ position }`, onClick: disabled ? undefined : () => onAdd( position ) },
			h( Icon, { name: 'plus', size: 16 } ),
			strings.addModuleHere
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

function Item( { item, count, strings, blockEditorUrl, busy, actions } ) {
	const isModule = item.kind === 'module';
	const title = isModule ? item.title : strings.otherContent;
	const icon = ( key, name, label, props ) => h( IconAction, { icon: name, label, title, focusKey: `${ key }:${ item.index }`, ...props, disabled: busy || props.disabled } );

	return h(
		'section',
		{ className: `kw-item${ isModule && ! item.enabled ? ' is-hidden' : '' }`, 'aria-label': title },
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
								{ type: 'button', className: 'kw-chip kw-chip--primary', 'aria-label': `${ strings.edit }: ${ title }`, 'aria-disabled': busy || undefined, 'data-kw-focus': `edit:${ item.index }`, onClick: busy ? undefined : () => actions.edit( item.index ) },
								h( Icon, { name: 'edit', size: 16 } ),
								strings.edit
						  )
						: h( 'a', { className: 'kw-chip', href: blockEditorUrl }, strings.openBlockEditor ),
					isModule && item.name === 'news'
						? h(
								'button',
								{ type: 'button', className: 'kw-chip', 'aria-label': `${ strings.createNews }: ${ title }`, 'aria-disabled': busy || undefined, 'data-kw-focus': `news:${ item.index }`, onClick: busy ? undefined : () => actions.createNews( item.index ) },
								h( Icon, { name: 'plus', size: 16 } ),
								strings.createNews
						  )
						: null,
					icon( 'up', 'up', strings.moveUp, { disabled: item.index === 0, onClick: () => actions.move( item.index, item.index - 1, 'up' ) } ),
					icon( 'down', 'down', strings.moveDown, { disabled: item.index === count - 1, onClick: () => actions.move( item.index, item.index + 1, 'down' ) } ),
					isModule && ! item.locked ? icon( 'toggle', item.enabled ? 'hide' : 'show', item.enabled ? strings.hide : strings.show, { onClick: () => actions.toggle( item ) } ) : null,
					isModule ? icon( 'duplicate', 'duplicate', strings.duplicate, { disabled: ! actions.canAdd( item.name ), onClick: () => actions.duplicate( item.index ) } ) : null,
					isModule && ! item.locked ? icon( 'remove', 'remove', strings.remove, { danger: true, onClick: () => actions.askRemove( item ) } ) : null
				)
			)
		),
		h( Preview, { html: item.html, className: `kw-item__body${ isModule ? '' : ' kw-item__body--text' }` } )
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
						id: `kw-field-${ item.index }-${ name }`,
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
	const [ editIndex, setEditIndex ] = useState( null );
	const [ addAt, setAddAt ] = useState( null );
	const [ removing, setRemoving ] = useState( null );
	const [ newsFor, setNewsFor ] = useState( null ); // Index of the news module the dialog was opened from.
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
	const canAdd = ( name ) => {
		const module = catalog.find( ( entry ) => entry.name === name );
		return !! module && ( module.multiple || ! items.some( ( item ) => item.name === name ) );
	};

	const actions = {
		canAdd,
		edit: setEditIndex,
		move: ( from, to, key ) => change( { type: 'move', index: from, to }, [ `${ key }:${ to }`, `${ key === 'up' ? 'down' : 'up' }:${ to }` ] ),
		toggle: ( item ) => change( { type: 'toggle', index: item.index, enabled: ! item.enabled }, `toggle:${ item.index }` ),
		duplicate: ( index ) => change( { type: 'duplicate', index }, `edit:${ index + 1 }` ),
		askRemove: setRemoving,
		createNews: setNewsFor,
	};

	const add = ( name ) => {
		const position = addAt;
		setAddAt( null );
		change( { type: 'add', module: name, position } ).then( ( next ) => next && setEditIndex( position ) );
	};

	// Closing the slide-out returns focus to the Edit button of that module.
	const closeEditor = ( index ) => {
		setEditIndex( null );
		window.setTimeout( () => {
			const button = list && list.querySelector( `[data-kw-focus="edit:${ index }"]` );
			if ( button ) {
				button.focus();
			}
		}, 50 );
	};

	// A news item was created: close the dialog, reload the modules so the list shows it, and tell the editor.
	const newsCreated = ( result ) => {
		const index = newsFor;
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

	const editItem = editIndex !== null ? items[ editIndex ] : null;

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
						{ key: 'add', type: 'button', className: 'kw-chip', 'aria-disabled': busy || ! data || undefined, onClick: busy || ! data ? undefined : () => setAddAt( items.length ) },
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
								h( AddSlot, { key: 'slot-0', position: 0, strings, onAdd: setAddAt, disabled: busy } ),
								...items.flatMap( ( item ) => [
									h( Item, { key: `item-${ item.index }`, item, count: items.length, strings, blockEditorUrl, busy, actions } ),
									h( AddSlot, { key: `slot-${ item.index + 1 }`, position: item.index + 1, strings, onAdd: setAddAt, disabled: busy } ),
								] ),
						  ]
						: h( 'p', { className: 'kw-note' }, problem ? '' : strings.loading ),
					list
			  )
			: null,
		editItem && editItem.kind === 'module'
			? h( ModuleEditor, {
					key: `${ editIndex }-${ data.version }`,
					item: editItem,
					module: catalog.find( ( entry ) => entry.name === editItem.name ),
					strings,
					busy,
					onClose: () => closeEditor( editItem.index ),
					onSave: ( values ) => change( { type: 'update', index: editItem.index, values } ).then( ( next ) => next && closeEditor( editItem.index ) ),
			  } )
			: null,
		newsFor !== null ? h( NewsEditor, { news, strings, onCreated: newsCreated, onClose: () => setNewsFor( null ) } ) : null,
		addAt !== null ? h( Catalog, { catalog, strings, canAdd, onChoose: add, onClose: () => setAddAt( null ) } ) : null,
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
									const index = removing.index;
									setRemoving( null );
									change( { type: 'remove', index }, `slot:${ index }` );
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
