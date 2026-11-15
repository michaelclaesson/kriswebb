/**
 * Slide-out: the fields of one module.
 */
import { h, Modal, useState } from '../wp.js';
import { FieldControl } from '../fields.js';
import { FormFooter } from '../form.js';
import { keyOf } from '../shared.js';

/** Whether a field is shown: its "showIf" conditions (field name to a value or a list of values) all hold. */
export function isVisible( field, values ) {
	return Object.entries( field.showIf || {} ).every( ( [ name, expected ] ) =>
		[].concat( expected ).includes( String( values[ name ] ) )
	);
}

/** The slide-out with the fields of one module. */
export function ModuleEditor( {
	item,
	module,
	strings,
	busy,
	onSave,
	onClose,
} ) {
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
			h( FormFooter, {
				strings,
				confirming,
				saving: busy,
				saveLabel: strings.saveChanges,
				onDiscard: onClose,
				onKeep: () => setConfirming( false ),
				onCancel: requestClose,
			} )
		)
	);
}
