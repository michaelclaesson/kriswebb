/**
 * Slide-out: create a page or a news post.
 */
import {
	apiFetch,
	CheckboxControl,
	h,
	Modal,
	SelectControl,
	TextareaControl,
	TextControl,
	useState,
} from '../wp.js';
import { FieldControl } from '../fields.js';
import { FormFooter, statusOptions } from '../form.js';
import { EDIT_HASH, SIZE } from '../shared.js';

/**
 * The slide-out for a new page or news item. Both are ordinary posts built from our modules: the
 * text becomes a Rich text module. A page has a heading and text; news also a summary and categories.
 * When it is saved the browser goes to the new item, in editing mode, to add more modules.
 */
export function CreateDialog( { kind, config, strings, onClose } ) {
	const isNews = kind === 'news';
	const [ values, setValues ] = useState( {
		title: '',
		excerpt: '',
		content: '',
		categories: [],
		status: config.canPublish ? 'publish' : 'draft',
	} );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const set = ( key ) => ( value ) => {
		setValues( ( current ) => ( { ...current, [ key ]: value } ) );
		setDirty( true );
	};
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );
	const toggleCategory = ( id, checked ) =>
		set( 'categories' )(
			checked
				? [ ...values.categories, id ]
				: values.categories.filter( ( value ) => value !== id )
		);

	const submit = ( event ) => {
		event.preventDefault();
		if ( ! values.title.trim() ) {
			setError( strings.needsHeading );
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( { path: config.path, method: 'POST', data: values } )
			.then( ( result ) => {
				setDirty( false );
				window.location.href = `${ result.url }#${ EDIT_HASH }`;
			} )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	return h(
		Modal,
		{
			title: isNews ? strings.createNews : strings.createPage,
			className: 'kw-slideout kw-slideout--wide',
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
					h( TextControl, {
						...SIZE,
						__nextHasNoMarginBottom: true,
						label: strings.heading,
						value: values.title,
						onChange: set( 'title' ),
						required: true,
					} )
				),
				isNews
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
					: null,
				h( FieldControl, {
					field: {
						type: 'richtext',
						variant: 'full',
						label: isNews ? strings.fullText : strings.pageText,
					},
					strings,
					id: `kw-create-${ kind }-body`,
					value: values.content,
					onChange: set( 'content' ),
				} ),
				isNews && config.categories.length
					? h(
							'fieldset',
							{ className: 'kw-group kw-field' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.categories
							),
							config.categories.map( ( category ) =>
								h( CheckboxControl, {
									key: category.id,
									__nextHasNoMarginBottom: true,
									label: category.name,
									checked: values.categories.includes(
										category.id
									),
									onChange: ( checked ) =>
										toggleCategory( category.id, checked ),
								} )
							)
						)
					: null,
				config.canPublish
					? h(
							'div',
							{ className: 'kw-field' },
							h( SelectControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.whenSaved,
								value: values.status,
								options: statusOptions(
									strings,
									strings.publishNow,
									strings.saveDraft
								),
								onChange: set( 'status' ),
							} )
						)
					: null
			),
			h( FormFooter, {
				strings,
				error,
				confirming,
				saving,
				saveLabel:
					values.status === 'publish'
						? strings.publishNow
						: strings.saveDraft,
				onDiscard: onClose,
				onKeep: () => setConfirming( false ),
				onCancel: requestClose,
			} )
		)
	);
}
