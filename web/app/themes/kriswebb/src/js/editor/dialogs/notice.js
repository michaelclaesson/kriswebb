/**
 * Slide-out: the global notice, a banner shown under the main menu on every page. It has the
 * fields of the banner module.
 */
import { apiFetch, h, Modal, ToggleControl, useState } from '../wp.js';
import { FieldControl } from '../fields.js';
import { FormFooter } from '../form.js';
import { isVisible } from './module.js';

export function NoticeDialog( { notice, strings, onClose } ) {
	const [ enabled, setEnabled ] = useState( notice.enabled );
	const [ values, setValues ] = useState( notice.values );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );

	const submit = ( event ) => {
		event.preventDefault();
		setSaving( true );
		setError( '' );
		apiFetch( {
			path: notice.path,
			method: 'POST',
			data: { enabled, values },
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
			title: strings.noticeTitle,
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
					h( ToggleControl, {
						__nextHasNoMarginBottom: true,
						label: strings.noticeShow,
						help: strings.noticeHelp,
						checked: enabled,
						onChange: ( next ) => {
							setEnabled( next );
							setDirty( true );
						},
					} )
				),
				Object.entries( notice.fields )
					.filter( ( [ , field ] ) => isVisible( field, values ) )
					.map( ( [ name, field ] ) =>
						h( FieldControl, {
							key: name,
							field,
							strings,
							id: `kw-notice-${ name }`,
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
			h( FormFooter, {
				strings,
				error,
				confirming,
				saving,
				saveLabel: strings.saveChanges,
				onDiscard: onClose,
				onKeep: () => setConfirming( false ),
				onCancel: requestClose,
			} )
		)
	);
}
