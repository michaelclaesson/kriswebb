/**
 * The editor application: state, the requests to the server, and which dialog is open.
 */
import {
	apiFetch,
	Button,
	createPortal,
	h,
	Modal,
	speak,
	Spinner,
	useCallback,
	useEffect,
	useLayoutEffect,
	useRef,
	useState,
} from './wp.js';
import { Catalog } from './dialogs/catalog.js';
import { CategoriesDialog } from './dialogs/categories.js';
import { CreateDialog } from './dialogs/create.js';
import { ModuleEditor } from './dialogs/module.js';
import { NoticeDialog } from './dialogs/notice.js';
import { SettingsDialog } from './dialogs/settings.js';
import { Icon } from './icons.js';
import { AddSlot, Item } from './items.js';
import {
	EDIT_HASH,
	findItem,
	keepScroll,
	keyOf,
	pageModules,
	scrollAnchor,
	scrollToAnchor,
	SIZE,
} from './shared.js';

export function App( { config, container } ) {
	const { strings, path, create, post, categories, notice } = config;
	// Archives and the like have no modules to edit, but pages and news can still be created.
	const editable = !! path && !! container;
	const [ editing, setEditing ] = useState( false );
	const [ data, setData ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ problem, setProblem ] = useState( null ); // { message, conflict }
	const [ editKey, setEditKey ] = useState( null ); // Key (path) of the module open in the slide-out.
	const [ addAt, setAddAt ] = useState( null ); // { parent, position } where a module is being added.
	const [ removing, setRemoving ] = useState( null );
	const [ dialog, setDialog ] = useState( null ); // 'page', 'news', 'settings' or 'notice'.
	const [ list, setList ] = useState( null ); // Element the list is rendered into.
	const [ banner, setBanner ] = useState( null ); // Element for the strip at the top of the page.
	const focusNext = useRef( null );
	const anchor = useRef( null ); // What was at the top of the window when editing started.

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

	const shownItems = () =>
		items.filter(
			( item ) => item.kind === 'module' && item.enabled && item.html
		);
	/** The module inside each shown item of the list, in the order of the page. */
	const shownBodies = () => {
		const sections = list.querySelectorAll( ':scope > .kw-item' );
		return shownItems().map( ( item ) => {
			const section = sections[ items.indexOf( item ) ];
			return section
				? section.querySelector(
						':scope > .kw-item__body > .module'
					) || section.querySelector( ':scope > .kw-item__body' )
				: null;
		} );
	};

	// Keep the page where it was when editing started: the module that was at the top of the
	// window is put back at the same place once the list has been rendered.
	useLayoutEffect( () => {
		if ( ! anchor.current || ! data || ! list ) {
			return;
		}
		const saved = anchor.current;
		anchor.current = null;
		container.style.minHeight = '';
		const target =
			saved.index < 0 ? container : shownBodies()[ saved.index ];
		if ( target ) {
			scrollToAnchor( target, saved );
		}
	}, [ data, list ] ); // eslint-disable-line react-hooks/exhaustive-deps

	const start = () => {
		// At the top of the page there is nothing to keep in place.
		anchor.current =
			window.scrollY > 0
				? scrollAnchor( pageModules( container ), container )
				: null;
		// Until the list is there the page keeps its height, so the window does not jump to the top.
		if ( anchor.current ) {
			container.style.minHeight = `${ container.offsetHeight }px`;
		}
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
		// The place in the page is handed over, so it does not scroll there from the top.
		keepScroll(
			window.scrollY > 0 && list && data
				? scrollAnchor( shownBodies(), container )
				: null
		);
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
				notice: 'notice',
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
					categories: create.news.categories,
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		dialog === 'notice' && notice
			? h( NoticeDialog, {
					notice,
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
