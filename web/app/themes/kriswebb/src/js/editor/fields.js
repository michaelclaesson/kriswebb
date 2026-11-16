/**
 * Editor controls, one per field type (the counterpart of app/Fields/*.php).
 *
 * A control gets { field, value, onChange, id, strings } and never knows which module it is in,
 * so a new module needs no editor code.
 */
import {
	apiFetch,
	Button,
	h,
	SelectControl,
	TextareaControl,
	TextControl,
	speak,
	ToggleControl,
	useEffect,
	useRef,
	useState,
} from './wp.js';

/** Size of the WordPress controls. A button has no bottom margin to remove. */
const SIZE = { __next40pxDefaultSize: true, __nextHasNoMarginBottom: true };
const BUTTON = { __next40pxDefaultSize: true };

function Group( { label, help, children } ) {
	return h(
		'fieldset',
		{ className: 'kw-group' },
		h( 'legend', { className: 'kw-group__legend' }, label ),
		help ? h( 'p', { className: 'kw-group__help' }, help ) : null,
		children
	);
}

function TextField( { field, value, onChange } ) {
	return h( TextControl, {
		...SIZE,
		label: field.label,
		help: field.help || undefined,
		value,
		onChange,
	} );
}

function TextareaField( { field, value, onChange } ) {
	return h( TextareaControl, {
		__nextHasNoMarginBottom: true,
		label: field.label,
		help: field.help || undefined,
		value,
		onChange,
		rows: 4,
	} );
}

/**
 * Icon picker: the icons themselves as radio buttons, each with its name. The first choice is
 * "Default" (the module picks). The selected one has a thick border and a check mark, so it is
 * not shown by color alone.
 */
function IconField( { field, value, onChange, id, strings } ) {
	const choices = [
		{ value: '', label: strings.iconDefault, svg: '' },
		...( field.choices || [] ),
	];
	return h(
		Group,
		{ label: field.label, help: field.help },
		h(
			'div',
			{
				className: 'kw-icons',
				role: 'radiogroup',
				'aria-label': field.label,
			},
			choices.map( ( choice ) =>
				h(
					'label',
					{
						key: choice.value,
						className: `kw-icons__choice${ value === choice.value ? ' is-selected' : '' }`,
					},
					h( 'input', {
						type: 'radio',
						className: 'screen-reader-text',
						name: id,
						value: choice.value,
						checked: value === choice.value,
						onChange: () => onChange( choice.value ),
					} ),
					choice.svg
						? h( 'span', {
								className: 'kw-icons__drawing',
								'aria-hidden': 'true',
								dangerouslySetInnerHTML: { __html: choice.svg },
							} )
						: null,
					h( 'span', { className: 'kw-icons__label' }, choice.label )
				)
			)
		)
	);
}

function SelectField( { field, value, onChange } ) {
	const options = Object.entries( field.options || {} ).map(
		( [ optionValue, label ] ) => ( { value: optionValue, label } )
	);
	return h( SelectControl, {
		...SIZE,
		label: field.label,
		help: field.help || undefined,
		value,
		options,
		onChange,
	} );
}

/**
 * Rich text uses the small visual editor that ships with WordPress. The basic variant has bold,
 * italic, lists and links; "full" adds headings (levels 2 to 4) and quotes. The editor only keeps
 * the elements the server accepts, so pasted formatting cannot get in. Falls back to a plain
 * text area if the editor is not available.
 */
function RichTextField( { field, value, onChange, id, strings } ) {
	const full = field.variant === 'full';
	const latest = useRef( onChange );
	latest.current = onChange;
	const classic =
		window.wp.editor && window.wp.editor.initialize
			? window.wp.editor
			: null;
	// What the editor holds. A value that differs from it came from outside (a repeater row was
	// moved or removed, so this editor now belongs to another row) and is put into the editor.
	const held = useRef( value );

	useEffect( () => {
		if ( ! classic || value === held.current ) {
			return;
		}
		held.current = value;
		const editor = window.tinymce && window.tinymce.get( id );
		if ( editor && editor.initialized ) {
			editor.setContent( value );
		} else {
			const textarea = document.getElementById( id );
			if ( textarea ) {
				textarea.value = value;
			}
		}
	}, [ value ] ); // eslint-disable-line react-hooks/exhaustive-deps

	useEffect( () => {
		if ( ! classic ) {
			return undefined;
		}
		classic.initialize( id, {
			tinymce: {
				wpautop: true,
				toolbar1: full
					? 'formatselect,bold,italic,blockquote,bullist,numlist,link,unlink'
					: 'bold,italic,bullist,numlist,link,unlink',
				toolbar2: '',
				block_formats: strings.blockFormats,
				valid_elements: full
					? 'p,br,strong/b,em/i,ul,ol,li,a[href],h2,h3,h4,blockquote'
					: 'p,br,strong/b,em/i,ul,ol,li,a[href]',
				paste_data_images: false,
				menubar: false,
				statusbar: false,
				height: full ? 320 : 180,
				content_style:
					'body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:16px;line-height:1.5}',
				setup( editor ) {
					editor.on( 'change keyup input ExecCommand', () => {
						held.current = editor.getContent();
						latest.current( held.current );
					} );
					// The editing surface is an iframe: give it the name of the field, which the
					// label of the hidden text area cannot do.
					editor.on( 'init', () => {
						if ( editor.iframeElement ) {
							editor.iframeElement.title = field.label;
						}
						editor
							.getBody()
							.setAttribute( 'aria-label', field.label );
					} );
				},
			},
			quicktags: false,
			mediaButtons: false,
		} );
		return () => classic.remove( id );
	}, [ id ] ); // eslint-disable-line react-hooks/exhaustive-deps

	if ( ! classic ) {
		return h( TextareaControl, {
			__nextHasNoMarginBottom: true,
			label: field.label,
			help: field.help || undefined,
			value,
			onChange,
			rows: 6,
		} );
	}
	return h(
		'div',
		{ className: 'kw-richtext' },
		h( 'label', { className: 'kw-label', htmlFor: id }, field.label ),
		field.help
			? h( 'p', { className: 'kw-group__help' }, field.help )
			: null,
		h( 'textarea', { id, defaultValue: value, rows: 6 } )
	);
}

/** Text that is an address rather than something to search for. */
const isAddress = ( text ) =>
	/^(https?:\/\/|\/|#|mailto:|tel:)/i.test( text.trim() );

/**
 * One field for the address of a link: an address is pasted, anything else searches the pages and
 * news items of the site. A chosen page is shown by its title and the link follows it.
 */
function LinkAddress( { value, onChange, strings } ) {
	const [ query, setQuery ] = useState( value.url );
	const [ results, setResults ] = useState( null );
	const search = ( text ) => {
		setQuery( text );
		window.clearTimeout( LinkAddress.timer );
		if ( isAddress( text ) || text.trim() === '' ) {
			setResults( null );
			// What is typed is the address, or nothing.
			onChange( {
				...value,
				url: text.trim(),
				postId: 0,
				postTitle: '',
			} );
			return;
		}
		// Search text is never kept as an address.
		onChange( { ...value, url: '', postId: 0, postTitle: '' } );
		if ( text.trim().length < 2 ) {
			setResults( null );
			return;
		}
		LinkAddress.timer = window.setTimeout( () => {
			apiFetch( {
				path: `/kriswebb/v1/search?q=${ encodeURIComponent( text ) }`,
			} )
				.then( ( found ) => {
					setResults( found );
					speak(
						found.length
							? strings.linkResults.replace( '%d', found.length )
							: strings.linkNoResults
					);
				} )
				.catch( () => setResults( null ) );
		}, 300 );
	};
	const choose = ( item ) => {
		onChange( {
			...value,
			url: item.url,
			postId: item.id,
			postTitle: item.title,
			postType: item.type,
			label: value.label || item.title,
		} );
		setResults( null );
	};
	const typeLabel = ( type ) =>
		type === 'post' ? strings.linkTypeNews : strings.linkTypePage;

	// A chosen page, shown by its title. "Change" goes back to the empty field.
	if ( value.postId ) {
		return h(
			'div',
			{ className: 'kw-linksearch' },
			h( 'span', { className: 'kw-linksearch__label' }, strings.linkUrl ),
			h(
				'div',
				{ className: 'kw-linksearch__chosen' },
				h(
					'span',
					{ className: 'kw-linksearch__title' },
					value.postTitle || strings.linkGone
				),
				value.postTitle
					? h(
							'span',
							{ className: 'kw-linksearch__type' },
							typeLabel( value.postType )
						)
					: null,
				h(
					Button,
					{
						...BUTTON,
						variant: 'tertiary',
						onClick: () => {
							setQuery( '' );
							onChange( {
								...value,
								url: '',
								postId: 0,
								postTitle: '',
							} );
						},
					},
					strings.linkChange
				)
			)
		);
	}

	return h(
		'div',
		{ className: 'kw-linksearch' },
		h( TextControl, {
			...SIZE,
			label: strings.linkUrl,
			placeholder: strings.linkPlaceholder,
			value: query,
			onChange: search,
		} ),
		results && ! results.length
			? h(
					'p',
					{ className: 'kw-linksearch__none' },
					strings.linkNoResults
				)
			: null,
		results && results.length
			? h(
					'ul',
					{ className: 'kw-linksearch__results' },
					results.map( ( item ) =>
						h(
							'li',
							{ key: item.id },
							h(
								'button',
								{
									type: 'button',
									className: 'kw-linksearch__item',
									onClick: () => choose( item ),
								},
								h(
									'span',
									{ className: 'kw-linksearch__title' },
									item.title || `#${ item.id }`
								),
								h(
									'span',
									{ className: 'kw-linksearch__type' },
									typeLabel( item.type )
								)
							)
						)
					)
				)
			: null
	);
}

function LinkField( { field, value, onChange, strings } ) {
	return h(
		Group,
		{ label: field.label, help: field.help || strings.linkHelp },
		h( TextControl, {
			...SIZE,
			label: strings.linkText,
			value: value.label,
			onChange: ( label ) => onChange( { ...value, label } ),
		} ),
		h( LinkAddress, { value, onChange, strings } )
	);
}

function ImageField( { field, value, onChange, strings } ) {
	const choose = () => {
		const frame = window.wp.media( {
			title: field.label,
			multiple: false,
			library: { type: 'image' },
		} );
		frame.on( 'select', () => {
			const image = frame.state().get( 'selection' ).first().toJSON();
			const preview =
				( image.sizes && ( image.sizes.medium || image.sizes.full ) ) ||
				image;
			onChange( {
				...value,
				id: image.id,
				url: preview.url,
				alt: value.alt || image.alt || '',
			} );
		} );
		frame.open();
	};

	return h(
		Group,
		{ label: field.label, help: field.help },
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
				{ ...BUTTON, variant: 'secondary', onClick: choose },
				value.id ? strings.replaceImage : strings.chooseImage
			),
			value.id
				? h(
						Button,
						{
							...BUTTON,
							variant: 'tertiary',
							isDestructive: true,
							onClick: () =>
								onChange( { ...value, id: 0, url: '' } ),
						},
						strings.removeImage
					)
				: null
		),
		value.id
			? h( ToggleControl, {
					__nextHasNoMarginBottom: true,
					label: strings.decorative,
					help: strings.decorativeHelp,
					checked: value.decorative,
					onChange: ( decorative ) =>
						onChange( { ...value, decorative } ),
				} )
			: null,
		value.id && ! value.decorative
			? h( TextControl, {
					...SIZE,
					label: strings.altText,
					help: strings.altHelp,
					value: value.alt,
					onChange: ( alt ) => onChange( { ...value, alt } ),
				} )
			: null
	);
}

function RepeaterField( { field, value, onChange, id, strings } ) {
	const subFields = Object.entries( field.fields || {} );
	const max = field.max || 50;
	const emptyRow = () =>
		Object.fromEntries(
			subFields.map( ( [ name, sub ] ) => [ name, sub.default ] )
		);
	const swap = ( from, to ) => {
		const rows = value.slice();
		rows.splice( to, 0, rows.splice( from, 1 )[ 0 ] );
		onChange( rows );
	};

	return h(
		Group,
		{ label: field.label, help: field.help },
		value.map( ( row, index ) => {
			const name = ( field.rowLabel || strings.row ).replace(
				'%s',
				index + 1
			);
			return h(
				'fieldset',
				{ className: 'kw-repeater__row', key: index },
				h( 'legend', { className: 'kw-repeater__legend' }, name ),
				subFields.map( ( [ subName, sub ] ) =>
					h( FieldControl, {
						key: subName,
						field: sub,
						value: row[ subName ],
						id: `${ id }-${ index }-${ subName }`,
						strings,
						onChange: ( next ) =>
							onChange(
								value.map( ( r, i ) =>
									i === index
										? { ...r, [ subName ]: next }
										: r
								)
							),
					} )
				),
				h(
					'div',
					{ className: 'kw-row' },
					h(
						Button,
						{
							size: 'compact',
							variant: 'tertiary',
							icon: 'arrow-up-alt2',
							disabled: index === 0,
							accessibleWhenDisabled: true,
							'aria-label': `${ strings.moveUp }: ${ name }`,
							onClick: () => swap( index, index - 1 ),
						},
						strings.moveUp
					),
					h(
						Button,
						{
							size: 'compact',
							variant: 'tertiary',
							icon: 'arrow-down-alt2',
							disabled: index === value.length - 1,
							accessibleWhenDisabled: true,
							'aria-label': `${ strings.moveDown }: ${ name }`,
							onClick: () => swap( index, index + 1 ),
						},
						strings.moveDown
					),
					h(
						Button,
						{
							size: 'compact',
							variant: 'tertiary',
							isDestructive: true,
							'aria-label': `${ strings.removeRow }: ${ name }`,
							onClick: () =>
								onChange(
									value.filter( ( r, i ) => i !== index )
								),
						},
						strings.removeRow
					)
				)
			);
		} ),
		h(
			Button,
			{
				...BUTTON,
				variant: 'secondary',
				icon: 'plus-alt2',
				disabled: value.length >= max,
				accessibleWhenDisabled: true,
				onClick: () => onChange( [ ...value, emptyRow() ] ),
			},
			field.addLabel || strings.addRow
		)
	);
}

const CONTROLS = {
	text: TextField,
	select: SelectField,
	textarea: TextareaField,
	icon: IconField,
	richtext: RichTextField,
	link: LinkField,
	image: ImageField,
	repeater: RepeaterField,
};

export function FieldControl( props ) {
	const Control = CONTROLS[ props.field.type ];
	return Control
		? h( 'div', { className: 'kw-field' }, h( Control, props ) )
		: null;
}
