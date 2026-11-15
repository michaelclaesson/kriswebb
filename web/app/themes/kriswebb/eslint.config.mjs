import wordpress from '@wordpress/eslint-plugin';

export default [
	{ ignores: [ 'dist/**', 'node_modules/**' ] },
	...wordpress.configs.recommended,
	{
		files: [ 'src/js/**/*.js' ],
		languageOptions: {
			globals: { window: 'readonly', document: 'readonly' },
		},
		rules: {
			// The editor uses the React and components WordPress ships (window.wp.*), not npm packages.
			'import/no-unresolved': 'off',
			// Components take one props object; a @param line per prop adds nothing the code does not say.
			'jsdoc/require-param': 'off',
			'jsdoc/require-param-type': 'off',
		},
	},
];
