import { defineConfig } from 'vite';

export default defineConfig( {
	// Relative paths in CSS (fonts, images). PHP builds its own URLs from the manifest.
	base: './',
	publicDir: false,
	build: {
		outDir: 'dist',
		emptyOutDir: true,
		// Writes dist/.vite/manifest.json with content-hashed file names (cache busting).
		manifest: true,
		sourcemap: true,
		rollupOptions: {
			input: {
				main: 'src/js/main.js',
				style: 'src/scss/main.scss',
				// Front-end editor: only loaded for logged-in editors.
				editor: 'src/js/editor/index.js',
				editorStyle: 'src/scss/editor.scss',
			},
		},
	},
} );
