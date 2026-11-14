# Kriswebb (theme)

By Consid Borås AB – https://www.consid.se

## Building assets

Requires Node 22.12 or later.

```bash
npm install
npm run build   # production build to dist/
npm run dev     # rebuild on change
```

- SCSS: `src/scss/main.scss`. JS: `src/js/main.js`.
- Vite writes `dist/.vite/manifest.json`. `inc/assets.php` reads it and loads files with a content hash in the name, so browsers and caches fetch new files after every change.
- `dist/` must be included in deploys; `node_modules/` must not.

## Language

All code, comments and translatable strings are in English. Swedish translations live in `languages/sv_SE.po` (compile with `msgfmt`).
