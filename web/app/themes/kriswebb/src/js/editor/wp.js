/**
 * The React and the components that ship with WordPress (window.wp.*). The editor is loaded
 * only for logged-in editors, after these scripts, so nothing is bundled.
 */
export const {
	createElement: h,
	createPortal,
	createRoot,
	Fragment,
	useCallback,
	useEffect,
	useLayoutEffect,
	useRef,
	useState,
} = window.wp.element;

export const {
	Button,
	CheckboxControl,
	Modal,
	SelectControl,
	Spinner,
	TextControl,
	TextareaControl,
	ToggleControl,
	Tooltip,
} = window.wp.components;

export const apiFetch = window.wp.apiFetch;

/** Announces a message to screen readers. */
export const speak = ( message ) =>
	window.wp.a11y && window.wp.a11y.speak( message );
