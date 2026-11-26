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
import { SiteDialog } from './dialogs/site.js';
import { SettingsDialog } from './dialogs/settings.js';
import { VersionsDialog } from './dialogs/versions.js';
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

/** How often the editor renews its lock, and how often an open page asks who is editing. */
const RENEW_EVERY = 30000;
const CHECK_EVERY = 20000;

/**
 * Who holds the lock ({ name, mine, canTakeOver }; "mine" is the same person in another tab),
 * when a request was refused because of it.
 */
const lockHolder = ( error ) =>
	error && error.code === 'kriswebb_locked'
		? error.data || { name: '', mine: false, canTakeOver: false }
		: null;

// The server locks per tab, not only per person: every page load has its own token, sent with
// every request.
const tabToken =
	window.crypto && window.crypto.randomUUID
		? window.crypto.randomUUID()
		: `${ Date.now() }-${ String( Math.random() ).slice( 2 ) }`;
apiFetch.use( ( options, next ) =>
	next( {
		...options,
		headers: { ...options.headers, 'X-Kriswebb-Lock': tabToken },
	} )
);

export function App( { config, container } ) {
	const { strings, path, create, post, categories, notice, site, lock } = config;
	// Archives and the like have no modules to edit, but pages and news can still be created.
	const editable = !! path && !! container;
	const [ editing, setEditing ] = useState( false );
	const [ data, setData ] = useState( null );
	const [ busy, setBusy ] = useState( false );
	const [ problem, setProblem ] = useState( null ); // { message, conflict }
	const [ editKey, setEditKey ] = useState( null ); // Key (path) of the module open in the slide-out.
	const [ addAt, setAddAt ] = useState( null ); // { parent, position } where a module is being added.
	const [ removing, setRemoving ] = useState( null );
	const [ dialog, setDialog ] = useState( null ); // 'page', 'news', 'settings', 'notice', 'site-header', 'site-footer' or 'versions'.
	const [ list, setList ] = useState( null ); // Element the list is rendered into.
	const [ banner, setBanner ] = useState( null ); // Element for the strip at the top of the page.
	const [ cancelling, setCancelling ] = useState( false ); // Asking whether to undo the changes.
	const [ holder, setHolder ] = useState( lock ? lock.holder : null ); // Who else is editing the page: { name, mine, canTakeOver }.
	const [ stale, setStale ] = useState( false ); // The page was changed after it was loaded.
	const [ lost, setLost ] = useState( null ); // Who has the lock now, when it was lost while editing.
	const [ takingOver, setTakingOver ] = useState( false ); // Asking whether to take the lock over.
	const changed = useRef( false ); // Whether anything was saved since editing started.
	const held = useRef( false ); // Whether this page holds the editing lock.
	const starting = useRef( false );
	// After a reload the page can be rendered before the old page's request to give up the lock has
	// arrived: "you are editing in another tab" is then asked again a few times before it is believed.
	useEffect( () => {
		if ( ! lock || ! lock.holder || ! lock.holder.mine ) {
			return;
		}
		const timers = [ 600, 1800, 4000 ].map( ( delay ) =>
			window.setTimeout( () => {
				apiFetch( { path: lock.path } )
					.then( ( status ) => setHolder( status.holder ) )
					.catch( () => {} );
			}, delay )
		);
		return () => timers.forEach( window.clearTimeout );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps
	const holderNow = useRef( holder );
	holderNow.current = holder;
	/** "<Name> is editing this page right now", or that you are doing so yourself in another tab. */
	const lockedText = ( who ) =>
		who.mine
			? strings.lockedSelf
			: strings.lockedBy.replace( '%s', who.name );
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
					changed.current = true;
					focusNext.current = focus || null;
					setData( next );
					speak( strings.saved );
					return next;
				} )
				.catch( ( error ) => {
					if ( lockHolder( error ) !== null ) {
						loseLock( lockHolder( error ) );
						return null;
					}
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
						':scope > .kw-item__body > .module, :scope > .kw-news-edit > .kw-item__body > .module'
					) ||
						section.querySelector(
							':scope > .kw-item__body, :scope > .kw-news-edit > .kw-item__body'
						)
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

	/** Someone else has the lock now: nothing more can be saved from here. */
	const loseLock = ( who ) => {
		held.current = false;
		setLost( who );
	};

	/**
	 * "Edit page": the server takes the lock and remembers the page as it is, so that Cancel can
	 * put it back. If someone else is editing, the page stays as it is and says who.
	 */
	const start = ( takeover = false ) => {
		if ( starting.current ) {
			return;
		}
		starting.current = true;
		setProblem( null );
		apiFetch( {
			path: `${ post.path }/session`,
			method: 'POST',
			data: { action: 'start', takeover },
		} )
			.then( () => {
				held.current = true;
				setHolder( null );
				open();
			} )
			.catch( ( error ) => {
				if ( lockHolder( error ) !== null ) {
					setHolder( lockHolder( error ) );
					return;
				}
				setProblem( {
					message: ( error && error.message ) || strings.error,
					conflict: false,
				} );
			} )
			.finally( () => {
				starting.current = false;
			} );
	};

	const open = () => {
		// At the top of the page there is nothing to keep in place.
		anchor.current =
			window.scrollY > 0
				? scrollAnchor( pageModules( container ), container )
				: null;
		// Until the list is there the page keeps its height, so the window does not jump to the top.
		if ( anchor.current ) {
			container.style.minHeight = `${ container.offsetHeight }px`;
		}
		const wrap = document.createElement( 'div' );
		wrap.className = 'kw-list';
		container.textContent = '';
		container.classList.add( 'modules--editing' );
		container.append( wrap );
		document.documentElement.classList.add( 'kw-editing' );
		setList( wrap );
		setEditing( true );
		changed.current = false;
		load();
	};

	// The strip goes right after the skip link, so it is the first thing on the page after it.
	// It says that the page is being edited: by you, or by someone else.
	useEffect( () => {
		if ( ! editable ) {
			return;
		}
		const strip = document.createElement( 'div' );
		strip.className = 'kw-editbar-holder';
		const skip = document.querySelector( '.skip-link' );
		document.body.insertBefore(
			strip,
			skip ? skip.nextSibling : document.body.firstChild
		);
		setBanner( strip );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	// While the page is only being viewed it asks now and then whether someone else is editing it,
	// and whether it was changed.
	useEffect( () => {
		if ( ! editable || ! lock || editing ) {
			return;
		}
		const check = () => {
			if ( document.hidden || starting.current ) {
				return;
			}
			apiFetch( { path: lock.path } )
				.then( ( status ) => {
					setHolder( status.holder );
					setStale( status.version !== lock.version );
				} )
				.catch( () => {} );
		};
		const timer = window.setInterval( check, CHECK_EVERY );
		document.addEventListener( 'visibilitychange', check );
		return () => {
			window.clearInterval( timer );
			document.removeEventListener( 'visibilitychange', check );
		};
	}, [ editable, lock, editing ] );

	useEffect( () => {
		if ( holder ) {
			speak( lockedText( holder ) );
		}
	}, [ holder ] ); // eslint-disable-line react-hooks/exhaustive-deps

	// While editing the lock is renewed, so it runs out by itself if the tab or the network is
	// lost. Leaving the page gives it up at once.
	useEffect( () => {
		if ( ! editing || ! lock || lost !== null ) {
			return;
		}
		const timer = window.setInterval( () => {
			apiFetch( { path: lock.path, method: 'POST' } ).catch(
				( error ) => {
					if ( lockHolder( error ) !== null ) {
						loseLock( lockHolder( error ) );
					}
				}
			);
		}, RENEW_EVERY );
		const leave = () => {
			if ( held.current ) {
				apiFetch( {
					path: `${ post.path }/session`,
					method: 'POST',
					data: { action: 'end' },
					keepalive: true,
				} ).catch( () => {} );
			}
		};
		window.addEventListener( 'pagehide', leave );
		return () => {
			window.clearInterval( timer );
			window.removeEventListener( 'pagehide', leave );
		};
	}, [ editing, lock, lost, post ] );

	/** Ends the editing session on the server, then runs `then`. */
	const endSession = ( action, then ) => {
		if ( ! post ) {
			then();
			return Promise.resolve();
		}
		return apiFetch( {
			path: `${ post.path }/session`,
			method: 'POST',
			data: { action },
		} )
			.catch( ( failure ) => {
				if ( action === 'cancel' ) {
					throw failure;
				}
			} )
			.then( () => {
				held.current = false;
				then();
			} );
	};

	/** Cancel: nothing to undo goes straight back; otherwise it asks first. */
	const cancel = () => {
		if ( changed.current ) {
			setCancelling( true );
			return;
		}
		endSession( 'end', stop );
	};

	const undoAll = () => {
		setBusy( true );
		endSession( 'cancel', () => window.location.reload() ).catch(
			( failure ) => {
				setCancelling( false );
				setBusy( false );
				if ( lockHolder( failure ) !== null ) {
					loseLock( lockHolder( failure ) );
					return;
				}
				setProblem( {
					message: ( failure && failure.message ) || strings.error,
					conflict: false,
				} );
			}
		);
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
	// What the page allows the current user (an administrator may lock it), and whether they can lock modules.
	const allowed = data
		? data.allowed
		: { edit: true, add: true, remove: true, move: true };
	const canLock = !! ( data && data.canLock );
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
		const parentItem = findItem( items, keyOf( parent ) );
		const accepts =
			( parentItem &&
				(
					catalog.find(
						( entry ) => entry.name === parentItem.name
					) || {}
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
		allowed,
		canLock,
		lock: ( item, value ) =>
			change(
				{ type: 'lock', path: item.path, value },
				`lock:${ keyOf( item.path ) }`
			),
		canCreateNews: create.news.allowed,
		canAdd,
		addTo,
		edit: setEditKey,
		move: ( from, to, direction ) => {
			const parent = from.slice( 0, -1 );
			return change( { type: 'move', path: from, to }, [
				`move:${ keyOf( [ ...parent, to ] ) }`,
			] );
		},
		transfer: ( from, side ) =>
			change(
				{ type: 'transfer', path: from, side },
				`move:${ keyOf( [ ...from.slice( 0, -2 ), from[ from.length - 2 ] + ( side === 'left' ? -1 : 1 ), from[ from.length - 1 ] ] ) }`
			),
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
		// The lock of this page is given up first, so the news item (and this page) can be edited by others.
		editNews: ( url ) => {
			setBusy( true );
			endSession( 'end', () => {
				window.location.href = `${ url.split( '#' )[ 0 ] }#${ EDIT_HASH }`;
			} );
		},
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
				'site-header': 'site-header',
				'site-footer': 'site-footer',
				versions: 'versions',
			}[ button ? button.dataset.kwAction : '' ];
			if ( ! wanted ) {
				return;
			}
			const menu = button.closest( 'details' );
			if ( menu ) {
				menu.open = false;
			}
			// The settings and the versions of a page someone else is editing cannot be saved.
			if (
				holderNow.current &&
				( wanted === 'settings' || wanted === 'versions' )
			) {
				setProblem( {
					message: holderNow.current.mine
						? strings.lockedSelf
						: strings.lockedBy.replace(
								'%s',
								holderNow.current.name
							),
					conflict: false,
				} );
				return;
			}
			setDialog( wanted );
		};
		document.addEventListener( 'click', onClick );
		return () => document.removeEventListener( 'click', onClick );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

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
					allowed.add
						? h(
								'button',
								{
									key: 'add',
									type: 'button',
									className: 'kw-chip',
									'aria-disabled':
										busy || ! data || undefined,
									onClick:
										busy || ! data
											? undefined
											: () => addTo( [], items.length ),
								},
								h( Icon, { name: 'plus', size: 16 } ),
								strings.addModule
							)
						: null,
					h(
						'button',
						{
							key: 'cancel',
							type: 'button',
							className: 'kw-chip',
							onClick: cancel,
						},
						h( Icon, { name: 'x', size: 16 } ),
						strings.cancel
					),
					h(
						'button',
						{
							key: 'done',
							type: 'button',
							className: 'kw-chip kw-chip--primary',
							onClick: () => endSession( 'end', stop ),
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
									'aria-disabled': holder ? true : undefined,
									onClick: holder ? undefined : () => start(),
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
							'div',
							{ className: 'kw-editbar__buttons' },
							h(
								'button',
								{
									type: 'button',
									className:
										'kw-editbar__button kw-editbar__button--secondary',
									onClick: cancel,
								},
								strings.cancel
							),
							h(
								'button',
								{
									type: 'button',
									className: 'kw-editbar__button',
									onClick: () => endSession( 'end', stop ),
								},
								strings.done
							)
						)
					),
					banner
				)
			: null,
		! editing && banner && ( holder || stale )
			? createPortal(
					h(
						'div',
						{ className: 'kw-draftbar kw-draftbar--lock' },
						h(
							'p',
							{ className: 'kw-draftbar__text' },
							holder ? lockedText( holder ) : strings.lockChanged
						),
						holder && holder.canTakeOver
							? h(
									'button',
									{
										type: 'button',
										className: 'kw-draftbar__button',
										onClick: () => setTakingOver( true ),
									},
									strings.lockTakeOver
								)
							: null,
						! holder
							? h(
									'button',
									{
										type: 'button',
										className: 'kw-draftbar__button',
										onClick: () => window.location.reload(),
									},
									strings.reload
								)
							: null
					),
					banner
				)
			: null,
		takingOver
			? h(
					Modal,
					{
						title: strings.lockTakeOverTitle,
						size: 'small',
						onRequestClose: () => setTakingOver( false ),
					},
					h(
						'p',
						null,
						holder && ! holder.mine
							? strings.lockTakeOverText.replace(
									'%s',
									holder.name
								)
							: strings.lockTakeOverSelfText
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
									setTakingOver( false );
									start( true );
								},
							},
							strings.lockTakeOverConfirm
						),
						h(
							Button,
							{
								...SIZE,
								variant: 'tertiary',
								onClick: () => setTakingOver( false ),
							},
							strings.cancel
						)
					)
				)
			: null,
		lost !== null
			? h(
					Modal,
					{
						title: strings.editingMode,
						size: 'small',
						isDismissible: false,
						shouldCloseOnEsc: false,
						shouldCloseOnClickOutside: false,
						onRequestClose: () => {},
					},
					h(
						'p',
						null,
						lost.mine
							? strings.lockLostSelf
							: strings.lockLost.replace( '%s', lost.name )
					),
					h(
						'div',
						{ className: 'kw-row' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								onClick: () => window.location.reload(),
							},
							strings.reload
						)
					)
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
									hidden: ! allowed.add,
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
										hidden: ! allowed.add,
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
					editing,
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
		( dialog === 'site-header' || dialog === 'site-footer' ) && site
			? h( SiteDialog, {
					part: dialog === 'site-header' ? 'header' : 'footer',
					site,
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		dialog === 'versions' && post
			? h( VersionsDialog, {
					post,
					strings,
					onClose: () => setDialog( null ),
				} )
			: null,
		cancelling
			? h(
					Modal,
					{
						title: strings.cancelEditTitle,
						size: 'small',
						onRequestClose: () => setCancelling( false ),
					},
					h( 'p', null, strings.cancelEditText ),
					h(
						'div',
						{ className: 'kw-row' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								isDestructive: true,
								isBusy: busy,
								onClick: undoAll,
							},
							strings.cancelEditConfirm
						),
						h(
							Button,
							{
								...SIZE,
								variant: 'tertiary',
								onClick: () => setCancelling( false ),
							},
							strings.keepEditing
						)
					)
				)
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
