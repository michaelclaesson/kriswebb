/**
 * Slide-out: header and footer. It changes the same settings as the Customizer: logo, dark mode
 * logo, site name and the footer texts.
 */
import {
	apiFetch,
	Button,
	h,
	Modal,
	TextControl,
	ToggleControl,
	useState,
} from '../wp.js';
import { FieldControl } from '../fields.js';
import { FormFooter } from '../form.js';
import { SIZE } from '../shared.js';

/** A logo from the media library: preview, choose, replace and remove. */
function LogoPicker( { label, help, value, strings, onChange } ) {
	const choose = () => {
		const frame = window.wp.media( {
			title: label,
			multiple: false,
			library: { type: 'image' },
		} );
		frame.on( 'select', () => {
			const image = frame.state().get( 'selection' ).first().toJSON();
			const preview =
				( image.sizes && ( image.sizes.medium || image.sizes.full ) ) ||
				image;
			onChange( { id: image.id, url: preview.url } );
		} );
		frame.open();
	};

	return h(
		'fieldset',
		{ className: 'kw-group' },
		h( 'legend', { className: 'kw-group__legend' }, label ),
		help ? h( 'p', { className: 'kw-group__help' }, help ) : null,
		value.id && value.url
			? h( 'img', {
					className: 'kw-image__preview',
					src: value.url,
					alt: '',
				} )
			: h( 'p', { className: 'kw-image__empty' }, strings.noImage ),
		h(
			'div',
			{ className: 'kw-row' },
			h(
				Button,
				{ ...SIZE, variant: 'secondary', onClick: choose },
				value.id ? strings.replaceImage : strings.chooseImage
			),
			value.id
				? h(
						Button,
						{
							...SIZE,
							variant: 'tertiary',
							isDestructive: true,
							onClick: () => onChange( { id: 0, url: '' } ),
						},
						strings.removeImage
					)
				: null
		)
	);
}

export function SiteDialog( { part, site, strings, onClose } ) {
	const isHeader = part === 'header';
	const [ values, setValues ] = useState( site.values );
	const [ dirty, setDirty ] = useState( false );
	const [ confirming, setConfirming ] = useState( false );
	const [ saving, setSaving ] = useState( false );
	const [ error, setError ] = useState( '' );
	const requestClose = () => ( dirty ? setConfirming( true ) : onClose() );
	const set = ( key ) => ( next ) => {
		setValues( ( current ) => ( { ...current, [ key ]: next } ) );
		setDirty( true );
	};

	const submit = ( event ) => {
		event.preventDefault();
		if ( isHeader && ! values.name.trim() ) {
			setError( strings.siteNameNeeded );
			return;
		}
		setSaving( true );
		setError( '' );
		apiFetch( {
			path: site.path,
			method: 'POST',
			// Only the fields of the part being edited are sent; the rest stay as they are.
			data: isHeader
				? {
						name: values.name,
						logo: { id: values.logo.id },
						logoDark: { id: values.logoDark.id },
						showMenu: values.showMenu,
						burger: values.burger,
					}
				: {
						col1: values.col1,
						col2: values.col2,
						copy: values.copy,
					},
		} )
			.then( () => window.location.reload() )
			.catch( ( failure ) => {
				setError( ( failure && failure.message ) || strings.error );
				setSaving( false );
			} );
	};

	const richText = ( name, label ) =>
		h( FieldControl, {
			field: { type: 'richtext', label, help: '' },
			strings,
			id: `kw-site-${ name }`,
			value: values[ name ],
			onChange: set( name ),
		} );

	return h(
		Modal,
		{
			title: isHeader ? strings.siteHeader : strings.siteFooter,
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
				...( isHeader
					? [
				h(
							'fieldset',
							{ className: 'kw-group' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.siteHeader
							),
							h( TextControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.siteName,
								help: strings.siteNameHelp,
								value: values.name,
								onChange: set( 'name' ),
								required: true,
							} )
						),
						h( LogoPicker, {
							label: strings.siteLogo,
							value: values.logo,
							strings,
							onChange: set( 'logo' ),
						} ),
						h( LogoPicker, {
							label: strings.siteLogoDark,
							help: strings.siteLogoDarkHelp,
							value: values.logoDark,
							strings,
							onChange: set( 'logoDark' ),
						} ),
						site.hasMainMenu
							? h(
									'div',
									{ className: 'kw-field' },
									h( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: strings.siteShowMenu,
									help: strings.siteShowMenuHelp,
									checked: values.showMenu,
									onChange: set( 'showMenu' ),
									} )
								)
							: null,
						site.hasMainMenu && values.showMenu
							? h(
									'div',
									{ className: 'kw-field' },
									h( ToggleControl, {
									__nextHasNoMarginBottom: true,
									label: strings.siteBurger,
									help: strings.siteBurgerHelp,
									checked: values.burger,
									onChange: set( 'burger' ),
									} )
								)
							: null
					]
					: [
				h(
							'fieldset',
							{ className: 'kw-group' },
							h(
								'legend',
								{ className: 'kw-group__legend' },
								strings.siteFooter
							),
							h( 'p', { className: 'kw-group__help' }, strings.siteFooterHelp ),
							richText( 'col1', strings.siteCol1 ),
							richText( 'col2', strings.siteCol2 ),
							h( TextControl, {
								...SIZE,
								__nextHasNoMarginBottom: true,
								label: strings.siteCopy,
								help: strings.siteCopyHelp,
								value: values.copy,
								onChange: set( 'copy' ),
							} )
						)
					] ),
				h(
					'p',
					{ className: 'kw-group__help' },
					strings.siteMenusHelp + ' ',
					h( 'a', { href: site.menus.url }, strings.siteMenus )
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
