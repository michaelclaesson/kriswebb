# Kriswebb (theme)

By Consid Borås AB – https://www.consid.se

## Building assets

Requires Node 22.12 or later.

```bash
npm install
npm run build   # production build to dist/
npm run dev     # rebuild on change
```

- SCSS: `src/scss/main.scss`. JS: `src/js/main.js`. The editor has its own entries (`src/js/editor/index.js`, `src/scss/editor.scss`).
- Vite writes `dist/.vite/manifest.json`. `app/Theme/Assets.php` reads it and loads files with a content hash in the name, so browsers and caches fetch new files after every change.
- `dist/` must be included in deploys; `node_modules/` must not.

## Modules

A module is a folder in `modules/` with `module.json` (title, description, icon, fields, `multiple`, `locked`, `defaultEnabled`), `render.php` and an optional `style.css`. It is registered as the dynamic block `kriswebb/<folder>`; no PHP class is needed. See `modules/hero/` for an example.

Field types (`text`, `richtext`, `link`, `image`, `repeater`) are classes in `app/Fields/`. Each one defines storage, server-side sanitizing and rendering. Add a type with the `kriswebb_field_types` filter.

PHP classes live in `app/` and are autoloaded (PSR-4, namespace `Kriswebb\`).

## Front-end editor

Editors who may edit the front page get "Edit page" there. Code: `app/Editor/` (REST API, loading) and `src/js/editor/` (interface, built with the React and components that ship with WordPress). Each field type has an editor control in `src/js/editor/fields.js`. Interface texts are passed from PHP (`Editor::strings()`) so they are translated in the `.po` file. Nothing of the editor is sent to anonymous visitors.

## Language

All code, comments and translatable strings are in English. Swedish translations live in `languages/sv_SE.po` (compile with `msgfmt`). Strings in `module.json` are translated at runtime, so add them to the `.po` file by hand.
