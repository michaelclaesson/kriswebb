/**
 * Slide-out: settings of the page or news post being viewed.
 */
import {
	apiFetch,
	Button,
	CheckboxControl,
	h,
	Modal,
	SelectControl,
	TextareaControl,
	TextControl,
	useState,
} from '../wp.js';
import { CategoryChoices, FormFooter, statusOptions } from '../form.js';
import { refreshHeading, SIZE } from '../shared.js';

/** Title, summary and categories (news), status and removal of the page or news item being viewed. */
export function SettingsDialog( {
	post,
	categories,
	strings,
	editing,
	onClose,
} ) {
	const [ values, setValues ] = useState( {
		title: post.title,
		excerpt: post.excerpt,
		categories: post.categories,
		pinned: !! post.pinned,
		status: post.status === 'publish' ? 'publish' : 'draft',
		locks: post.locks || {
			edit: false,
			add: false,
			remove: false,
			move: false,
		},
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
			...( post.type === 'post'
				? {
						excerpt: values.excerpt,
						categories: values.categories,
						...( post.canPin ? { pinned: values.pinned } : {} ),
				  }
				: {} ),
			...( statusChanged ? { status: values.status } : {} ),
			// What editors may not do on the page: an administrator's setting.
			...( post.canLock ? { locks: values.locks } : {} ),
		};
		apiFetch( { path: post.path, method: 'POST', data } )
			.then( () => {
				if ( ! editing ) {
					window.location.reload();
					return;
				}
				// Editing the page: a reload would give up the editing session, and the lock with it.
				// Stay where we are and show the saved heading and summary in place.
				refreshHeading();
				Object.assign( post, {
					title: values.title,
					...( post.type === 'post'
						? {
								excerpt: values.excerpt,
								categories: values.categories,
								pinned: values.pinned,
							}
						: {} ),
					...( statusChanged ? { status: values.status } : {} ),
					...( post.canLock ? { locks: values.locks } : {} ),
				} );
				onClose();
			} )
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
					'fieldset',
					{ className: 'kw-group' },
					h(
						'legend',
						{ className: 'kw-group__legend' },
						strings.content
					),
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
						: null
				),
				post.type === 'post' && categories.length
					? h( CategoryChoices, {
							categories,
							selected: values.categories,
							strings,
							onChange: set( 'categories' ),
						} )
					: null,
				canChangeStatus || ( post.type === 'post' && post.canPin )
					? h(
							'fieldset',
							{ className: 'kw-group' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.publishing
							),
						post.type === 'post' && post.canPin
							? h(
									'div',
									{ className: 'kw-field' },
									h( CheckboxControl, {
										__nextHasNoMarginBottom: true,
										label: strings.pinned,
										help: strings.pinnedHelp,
										checked: values.pinned,
										onChange: set( 'pinned' ),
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
						)
					: null,
				post.canLock
					? h(
							'fieldset',
							{ className: 'kw-group' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.editorLocks
							),
							h(
								'p',
								{ className: 'kw-group__help' },
								strings.editorLocksHelp
							),
							[
								[ 'edit', strings.lockEdit ],
								[ 'add', strings.lockAdd ],
								[ 'remove', strings.lockRemove ],
								[ 'move', strings.lockMove ],
							].map( ( [ kind, label ] ) =>
								h(
									'div',
									{ className: 'kw-field', key: kind },
									h( CheckboxControl, {
										__nextHasNoMarginBottom: true,
										label,
										checked: !! values.locks[ kind ],
										onChange: ( checked ) =>
											set( 'locks' )( {
												...values.locks,
												[ kind ]: checked,
											} ),
									} )
								)
							)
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
								className: 'kw-form__delete',
								variant: 'secondary',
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
