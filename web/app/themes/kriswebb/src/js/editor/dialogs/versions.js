/**
 * Slide-out: earlier versions of the page or news item being viewed. Restoring one saves it as a
 * new version, so it can be undone the same way.
 */
import {
	apiFetch,
	Button,
	h,
	Modal,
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

export function VersionsDialog( { post, strings, onClose } ) {
	const [ versions, setVersions ] = useState( null );
	const [ chosen, setChosen ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		apiFetch( { path: `${ post.path }/revisions` } )
			.then( setVersions )
			.catch( () => {
				setVersions( [] );
				setError( strings.error );
			} );
	}, [ post.path, strings ] );

	const restore = ( event ) => {
		event.preventDefault();
		if ( ! chosen ) {
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( {
			path: `${ post.path }/revisions/${ chosen }/restore`,
			method: 'POST',
		} )
			.then( () => window.location.reload() )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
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
				h( 'p', { className: 'kw-group__help' }, strings.versionsHelp ),
				versions === null ? h( Spinner, null ) : null,
				versions && ! versions.length
					? h( 'p', null, strings.versionsNone )
					: null,
				versions && versions.length
					? h(
							'fieldset',
							{ className: 'kw-group kw-versions' },
							h(
								'legend',
								{ className: 'screen-reader-text' },
								strings.versionsTitle
							),
							groupByDay( versions ).map( ( group ) => [
								h(
									'details',
									{
										key: `day-${ group.day }`,
										className: 'kw-versions__group',
									},
									h(
										'summary',
										{ className: 'kw-versions__day' },
										`${ group.label } (${ group.items.length })`
									),
									group.items.map( ( version ) =>
										h(
											'div',
											{
												key: version.id,
												className: 'kw-versions__row',
											},
											h(
												'label',
												{
													className: `kw-versions__item${ chosen === version.id ? ' is-selected' : '' }`,
												},
												h( 'input', {
													type: 'radio',
													name: 'kw-version',
													className:
														'screen-reader-text',
													value: version.id,
													disabled: version.current,
													checked:
														chosen === version.id,
													onChange: () =>
														setChosen( version.id ),
												} ),
												h(
													'span',
													{
														className:
															'kw-versions__when',
													},
													version.time
												),
												h(
													'span',
													{
														className:
															'kw-versions__meta',
													},
													[
														version.current
															? strings.versionCurrent
															: '',
														version.author
															? strings.versionBy.replace(
																	'%s',
																	version.author
																)
															: '',
													]
														.filter( Boolean )
														.join( ' · ' )
												)
											),
											h(
												'a',
												{
													className:
														'kw-versions__preview',
													href: version.preview,
													target: '_blank',
													rel: 'noopener',
													title: strings.versionPreview,
													'aria-label': `${ strings.versionPreview } ${ version.time }, ${ strings.versionPreviewNote }`,
												},
												h( Icon, {
													name: 'eye',
													size: 18,
												} )
											)
										)
									)
								),
							] )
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
	);
}
