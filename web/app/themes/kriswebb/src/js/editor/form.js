/**
 * Parts shared by the slide-out forms.
 */
import { Button, CheckboxControl, h } from './wp.js';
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
							variant: 'secondary',
							onClick: onCancel,
						},
						strings.cancel
					),
					extra || null,
				]
	);
}

/** The news categories as checkboxes. `selected` is a list of ids; `onChange` gets the new list. */
export function CategoryChoices( { categories, selected, strings, onChange } ) {
	return h(
		'fieldset',
		{ className: 'kw-group kw-field' },
		h( 'legend', { className: 'kw-group__legend' }, strings.categories ),
		categories.map( ( category ) =>
			h( CheckboxControl, {
				key: category.id,
				__nextHasNoMarginBottom: true,
				label: category.name,
				checked: selected.includes( category.id ),
				onChange: ( checked ) =>
					onChange(
						checked
							? [ ...selected, category.id ]
							: selected.filter( ( id ) => id !== category.id )
					),
			} )
		)
	);
}

export const statusOptions = ( strings, publishLabel, draftLabel ) => [
	{ value: 'publish', label: publishLabel },
	{ value: 'draft', label: draftLabel },
];
