/**
 * Slide-out: news categories.
 */
import {
	apiFetch,
	Button,
	h,
	Modal,
	speak,
	TextControl,
	useEffect,
	useState,
} from '../wp.js';
import { SIZE } from '../shared.js';

/**
 * Add, rename and remove news categories. Each action is saved straight away (like a module
 * change); when the dialog closes after a change, the page is reloaded so lists show the result.
 */
export function CategoriesDialog( { config, strings, onClose } ) {
	const [ categories, setCategories ] = useState( null );
	const [ names, setNames ] = useState( {} ); // Edited names by id.
	const [ newName, setNewName ] = useState( '' );
	const [ removing, setRemoving ] = useState( null );
	const [ saving, setSaving ] = useState( false );
	const [ changed, setChanged ] = useState( false );
	const [ error, setError ] = useState( '' );

	useEffect( () => {
		apiFetch( { path: config.path } )
			.then( setCategories )
			.catch( () => setError( strings.loadError ) );
	}, [] ); // eslint-disable-line react-hooks/exhaustive-deps

	const send = ( options, announce ) => {
		setSaving( true );
		setError( '' );
		return apiFetch( options )
			.then( ( next ) => {
				setCategories( next );
				setNames( {} );
				setChanged( true );
				speak( announce || strings.saved );
				return true;
			} )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				return false;
			} )
			.finally( () => setSaving( false ) );
	};

	const close = () => ( changed ? window.location.reload() : onClose() );
	const add = ( event ) => {
		event.preventDefault();
		if ( newName.trim() ) {
			send( {
				path: config.path,
				method: 'POST',
				data: { name: newName },
			} ).then( ( ok ) => ok && setNewName( '' ) );
		}
	};

	return h(
		Modal,
		{
			title: strings.editCategories,
			className: 'kw-slideout',
			overlayClassName: 'kw-slideout-overlay',
			shouldCloseOnClickOutside: false,
			onRequestClose: close,
		},
		h(
			'div',
			{ className: 'kw-form' },
			h(
				'div',
				{ className: 'kw-form__fields' },
				error
					? h(
							'p',
							{ className: 'kw-form__error', role: 'alert' },
							error
						)
					: null,
				categories === null && ! error
					? h( 'p', null, strings.loading )
					: null,
				categories && categories.length === 0
					? h( 'p', null, strings.noCategories )
					: null,
				categories
					? categories.map( ( category ) => {
							const value =
								names[ category.id ] !== undefined
									? names[ category.id ]
									: category.name;
							const edited = value !== category.name;
							return h(
								'div',
								{
									key: category.id,
									className: 'kw-category',
									role: 'group',
									'aria-label': category.name,
								},
								h( TextControl, {
									...SIZE,
									__nextHasNoMarginBottom: true,
									label: strings.categoryName,
									value,
									help: [
										category.isDefault
											? strings.defaultCategory
											: null,
										strings.categoryCount.replace(
											'%d',
											category.count
										),
									]
										.filter( Boolean )
										.join( ' · ' ),
									onChange: ( next ) =>
										setNames( ( current ) => ( {
											...current,
											[ category.id ]: next,
										} ) ),
								} ),
								h(
									'div',
									{ className: 'kw-category__actions' },
									h(
										Button,
										{
											...SIZE,
											variant: 'secondary',
											disabled:
												! edited ||
												! value.trim() ||
												saving,
											accessibleWhenDisabled: true,
											onClick: () =>
												send( {
													path: `${ config.path }/${ category.id }`,
													method: 'POST',
													data: { name: value },
												} ),
										},
										strings.saveChanges
									),
									category.isDefault
										? null
										: h(
												Button,
												{
													...SIZE,
													variant: 'tertiary',
													isDestructive: true,
													disabled: saving,
													accessibleWhenDisabled: true,
													'aria-label': `${ strings.remove }: ${ category.name }`,
													onClick: () =>
														setRemoving( category ),
												},
												strings.remove
											)
								)
							);
						} )
					: null,
				h(
					'form',
					{
						className: 'kw-category kw-category--new',
						onSubmit: add,
					},
					h( TextControl, {
						...SIZE,
						__nextHasNoMarginBottom: true,
						label: strings.newCategory,
						value: newName,
						onChange: setNewName,
					} ),
					h(
						'div',
						{ className: 'kw-category__actions' },
						h(
							Button,
							{
								...SIZE,
								variant: 'primary',
								type: 'submit',
								disabled: ! newName.trim() || saving,
								accessibleWhenDisabled: true,
							},
							strings.addCategory
						)
					)
				)
			),
			h(
				'div',
				{ className: 'kw-form__footer' },
				h(
					Button,
					{ ...SIZE, variant: 'primary', onClick: close },
					strings.done
				)
			)
		),
		removing
			? h(
					Modal,
					{
						title: `${ strings.remove }: ${ removing.name }`,
						size: 'small',
						onRequestClose: () => setRemoving( null ),
					},
					h( 'p', null, strings.categoryRemoveText ),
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
									const target = removing;
									setRemoving( null );
									send( {
										path: `${ config.path }/${ target.id }`,
										method: 'DELETE',
									} );
								},
							},
							strings.remove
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
