# Kriswebb (theme)

By Consid Borås AB – https://www.consid.se

How the theme works (modules, fields, the front-end editor, colors, caching) is described in [`docs/DEVELOPMENT.md`](../../../../docs/DEVELOPMENT.md) in the repository root.

## Building assets

Requires Node 22.12 or later. In the Docker development stack the `node` container does this for you.

```bash
npm install
npm run build   # production build to dist/
npm run dev     # rebuild on change
npm run lint    # eslint
```

- SCSS: `src/scss/main.scss`. JS: `src/js/main.js`. The editor has its own entries (`src/js/editor/index.js`, `src/scss/editor.scss`).
- Vite writes `dist/.vite/manifest.json`. `app/Theme/Assets.php` reads it and loads files with a content hash in the name, so browsers and caches fetch new files after every change.
- `dist/` must be included in deploys; `node_modules/` must not.

## Language

All code, comments and translatable strings are in English. Swedish translations live in `languages/sv_SE.po` (compile with `msgfmt`). Strings in `module.json` are translated at runtime, so add them to the `.po` file by hand.
