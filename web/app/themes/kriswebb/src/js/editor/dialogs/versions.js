/**
 * Slide-out: earlier versions of the page or news item being viewed. Restoring one saves it as a
 * new version, so it can be undone the same way.
 */
import {
	apiFetch,
	Button,
	createPortal,
	h,
	Modal,
	useRef,
	Fragment,
	Spinner,
	useEffect,
	useState,
} from '../wp.js';
import { SIZE } from '../shared.js';
import { Icon } from '../icons.js';

/** Versions are newest first; this groups neighbours that were saved the same day. */
function groupByDay( versions ) {
	const groups = [];
	for ( const version of versions ) {
		const last = groups[ groups.length - 1 ];
		if ( last && last.day === version.day ) {
			last.items.push( version );
		} else {
			groups.push( {
				day: version.day,
				label: version.dayLabel,
				items: [ version ],
			} );
		}
	}
	return groups;
}

function VersionRow( { version, day, chosen, onChoose, onPreview, strings } ) {
	return h(
		'li',
		{ className: 'kw-versions__row' },
		h(
			'label',
			{ className: 'kw-versions__item' },
			h( 'input', {
				type: 'radio',
				name: 'kw-version',
				value: version.id,
				disabled: version.current,
				checked: chosen === version.id,
				onChange: () => onChoose( version.id ),
			} ),
			h(
				'span',
				{ className: 'kw-versions__description' },
				h( 'span', { className: 'kw-versions__when' }, version.time ),
				version.current
					? h(
							'span',
							{ className: 'kw-versions__current' },
							strings.versionCurrent
						)
					: null,
				version.author
					? h(
							'span',
							{ className: 'kw-versions__meta' },
							strings.versionBy.replace( '%s', version.author )
						)
					: null
			)
		),
		h(
			'button',
			{
				type: 'button',
				className: 'kw-versions__preview',
				title: strings.versionPreview,
				'aria-label': `${ strings.versionPreview } ${ day } ${ version.time }`,
				onClick: onPreview,
			},
			h( Icon, { name: 'eye', size: 18 } )
		)
	);
}

/** An earlier version shown over the page, so the person stays where they are; it can be restored from here. */
function PreviewModal( {
	preview,
	strings,
	saving,
	error,
	onRestore,
	onClose,
} ) {
	const { version, day } = preview;
	const title = strings.versionPreviewTitle.replace(
		'%s',
		`${ day } ${ version.time }`
	);
	const closeRef = useRef( null );
	const onCloseRef = useRef( onClose );
	onCloseRef.current = onClose;
	useEffect( () => {
		if ( closeRef.current ) {
			closeRef.current.focus();
		}
		const onKey = ( event ) => {
			if ( event.key === 'Escape' ) {
				event.stopPropagation();
				onCloseRef.current();
			}
		};
		document.addEventListener( 'keydown', onKey, true );
		return () => document.removeEventListener( 'keydown', onKey, true );
	}, [] );

	// Not a second WordPress modal: two of them close each other. A plain overlay over the page
	// that dims and blurs what is behind it.
	return createPortal(
		h(
			'div',
			{ className: 'kw-preview-overlay' },
			h(
				'div',
				{
					className: 'kw-preview',
					role: 'dialog',
					'aria-modal': 'true',
					'aria-label': title,
				},
				h( 'h2', { className: 'kw-preview__title' }, title ),
		h(
			'div',
			{ className: 'kw-preview__bar' },
			h(
				'p',
				{ className: 'kw-preview__note' },
				strings.versionPreviewNote
			),
			error
				? h(
						'p',
						{ className: 'kw-form__error', role: 'alert' },
						error
					)
				: null,
			version.current
				? h(
						'span',
						{ className: 'kw-versions__current' },
						strings.versionCurrent
					)
				: h(
						Button,
						{
							...SIZE,
							variant: 'primary',
							isBusy: saving,
							disabled: saving,
							accessibleWhenDisabled: true,
							onClick: onRestore,
						},
						saving ? strings.saving : strings.versionRestore
					),
			h(
				Button,
				{ ...SIZE, variant: 'tertiary', onClick: onClose, ref: closeRef },
				strings.close
			)
		),
		h( 'iframe', {
			className: 'kw-preview__frame',
			src: version.previewFrame,
			title,
		} )
			)
		),
		document.body
	);
}

export function VersionsDialog( { post, strings, onClose } ) {
	const [ versions, setVersions ] = useState( null );
	const [ chosen, setChosen ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const [ preview, setPreview ] = useState( null ); // { version, day } shown over the page.

	useEffect( () => {
		apiFetch( { path: `${ post.path }/revisions` } )
			.then( setVersions )
			.catch( () => {
				setVersions( [] );
				setError( strings.error );
			} );
	}, [ post.path, strings ] );

	const restore = ( event, id = chosen ) => {
		if ( event ) {
			event.preventDefault();
		}
		if ( ! id ) {
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( {
			path: `${ post.path }/revisions/${ id }/restore`,
			method: 'POST',
		} )
			.then( () => window.location.reload() )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
		Fragment,
		null,
		preview
			? h( PreviewModal, {
					preview,
					strings,
					saving,
					error,
					onRestore: () => restore( null, preview.version.id ),
					onClose: () => setPreview( null ),
				} )
			: null,
		h(
			Modal,
			{
				title: strings.versionsTitle,
				className: 'kw-slideout',
				overlayClassName: 'kw-slideout-overlay',
				shouldCloseOnClickOutside: false,
				onRequestClose: onClose,
			},
			h(
				'form',
				{ className: 'kw-form', onSubmit: restore },
				h(
					'div',
					{ className: 'kw-form__fields' },
					h(
						'p',
						{ className: 'kw-group__help' },
						strings.versionsHelp
					),
					versions === null ? h( Spinner, null ) : null,
					versions && ! versions.length
						? h( 'p', null, strings.versionsNone )
						: null,
					versions && versions.length
						? h(
								'fieldset',
								{ className: 'kw-versions' },
								h(
									'legend',
									{ className: 'screen-reader-text' },
									strings.versionsTitle
								),
								groupByDay( versions ).map( ( group, index ) =>
									h(
										'details',
										{
											key: group.day,
											className: 'kw-versions__group',
											open: index === 0,
										},
										h(
											'summary',
											{ className: 'kw-versions__day' },
											`${ group.label } (${ group.items.length })`
										),
										h(
											'ul',
											{
												className: 'kw-versions__list',
												role: 'list',
											},
											group.items.map( ( version ) =>
												h( VersionRow, {
													key: version.id,
													version,
													day: group.label,
													chosen,
													onChoose: setChosen,
													onPreview: () =>
														setPreview( {
															version,
															day: group.label,
														} ),
													strings,
												} )
											)
										)
									)
								)
							)
						: null
				),
				h(
					'div',
					{ className: 'kw-form__footer' },
					error
						? h(
								'p',
								{ className: 'kw-form__error', role: 'alert' },
								error
							)
						: null,
					h(
						Button,
						{
							...SIZE,
							variant: 'primary',
							type: 'submit',
							isBusy: saving,
							disabled: ! chosen || saving,
							accessibleWhenDisabled: true,
						},
						saving ? strings.saving : strings.versionRestore
					),
					h(
						Button,
						{ ...SIZE, variant: 'tertiary', onClick: onClose },
						strings.cancel
					)
				)
			)
		)
	);
}
