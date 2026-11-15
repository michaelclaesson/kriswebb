/**
 * Parts shared by the slide-out forms.
 */
import { Button, h } from './wp.js';
import { SIZE } from './shared.js';

/** Footer of a slide-out with unsaved-changes confirmation: the buttons, or the question to discard. */
export function FormFooter( {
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

export const statusOptions = ( strings, publishLabel, draftLabel ) => [
	{ value: 'publish', label: publishLabel },
	{ value: 'draft', label: draftLabel },
];
