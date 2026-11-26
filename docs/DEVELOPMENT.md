# How Kriswebb is built

For anyone who is going to change or extend the solution. It describes the code as it is and, at the end, why it is built this way.

## The idea in one paragraph

A page is a fixed shell (header, footer) with **modules** between them. A module is a folder with a JSON declaration of its fields and a PHP template. Modules are stored as WordPress dynamic blocks: only their field values are saved in `post_content`, never markup. Editors change them on the public page through a small React application that talks to the theme's own REST routes. The server sanitizes every value against the module's declaration, on save and again on output. Anonymous visitors get plain cached HTML with none of the editing layer.

## Repository layout

```
config/                     Bedrock configuration (application.php, environments/)
docker/nginx/               nginx.conf, site template, security headers
docker/php/                 PHP ini files and setup.sh (idempotent install/configure step)
Dockerfile                  images: dev, prod, nginx, nginx-prod, and the theme build
compose.yaml                development stack
compose.prod.yaml           production stack
docs/                       documentation
tests/                      Pest tests (placeholder only)
web/                        document root
  wp/                       WordPress core (Composer, not in git)
  app/plugins/              plugins (Composer, not in git)
  app/themes/kriswebb/      the theme: everything specific to this site
pint.json, phpcs.xml.dist   PHP formatting and checks
```

The theme:

```
functions.php               autoloader, boots the classes below, theme supports and menus
header.php, footer.php      skip link, header, breadcrumbs, <main>, footer
front-page.php, page.php    pages built from modules
single.php                  a news post (title, date, categories, summary, then modules)
home.php, index.php         news page and archives; template-parts/loop.php is the list
404.php

app/                        PHP classes, PSR-4, namespace Kriswebb\ (app/Theme/Assets.php = Kriswebb\Theme\Assets)
  Fields/                   the field system: one class per field type
  Modules/                  module core: discovery, block registration, sanitizing, heading levels
  Editor/                   front-end editor: dock, REST routes, creating and changing content
  Theme/                    shell: header, footer, Customizer, colors, assets, cache, breadcrumbs, security

modules/<name>/             one folder per module: module.json, render.php, optional style.css
src/scss/                   shell styles (main.scss) and editor styles (editor.scss)
src/js/                     shell scripts (main.js) and the editor (editor/)
assets/icons/lucide/        the icons that may be used (inlined as SVG)
languages/                  sv_SE.po and the compiled sv_SE.mo
dist/                       built CSS/JS (Vite, not in git)
```

There is no Composer autoloading or other dependency inside the theme: `functions.php` registers a small PSR-4 autoloader.

## Modules

### What a module is

```
modules/hero/
  module.json   title, description, icon, fields, behavior
  render.php    markup; the same file on the public page and in the front-end editor
  style.css     optional; loaded only on pages where the module is shown
```

`Kriswebb\Modules\Modules` finds every folder in `modules/` and registers it as the dynamic block `kriswebb/<folder>`. A module has no PHP class of its own and may not depend on another module. What every module needs (on/off, width, spacing, sanitizing, the wrapping element, CSS loading, the catalog entry) is in `Kriswebb\Modules\Module`.

Stored content looks like this. Values equal to the default are not stored, so a module without attributes shows its (translated) default texts:

```html
<!-- wp:kriswebb/hero {"heading":"Strömavbrott i centrum","spaceTop":true} /-->
```

### module.json

| Key | Default | Meaning |
|-----|---------|---------|
| `title`, `description` | folder name, empty | Shown to editors. Translated through the `.po` file. |
| `icon` | `block-default` | Dashicon name, for the catalog. |
| `fields` | none | Field name to declaration, see below. Names are camelCase letters and digits. `enabled` is reserved. |
| `multiple` | `true` | May be added more than once on a page. |
| `locked` | `false` | Cannot be hidden or removed. |
| `defaultEnabled` | `true` | Shown when newly added. |
| `widths` | `full`, `normal`, `narrow` | Widths an editor may choose. `normal` is always allowed. |
| `defaultWidth` | `normal` | Width of an instance that has none stored. |
| `element` | `div` | Wrapping element: `div`, `li` or `ul`. |
| `standalone` | `true` | May be added directly on a page. |
| `internal` | `false` | Part of another module (a column): never added, moved or changed on its own. |
| `accepts` | none | Modules that may be added inside this one. |
| `defaults` | none | Modules a new instance starts with inside it. |
| `slots` | none | `{ "module": "column", "countField": "count" }`: the module always contains exactly as many of that child as the field says. |

Every instance also has the attributes `enabled`, `width`, `spaceTop` (default off) and `spaceBottom` (default on). The wrapper gets the classes `module module-<name>`, `module--width-<width>` and `module--space-top|bottom`.

### Fields

A field declaration has `type`, `label`, and optionally `help`, `default` and `showIf` (show the control only when other fields have given values, for example `{ "display": "cards" }`).

| Type | Stored as | Extra keys | Renders |
|------|-----------|------------|---------|
| `text` | string | | escaped text |
| `textarea` | string | | paragraphs of escaped text |
| `richtext` | string (HTML) | `variant: "full"` adds h2–h4 and blockquote | sanitized HTML (p, br, strong, em, ul, ol, li, a) |
| `select` | string | `options`: value to label, or a source name (`"categories"`) | the label of the chosen option |
| `icon` | string | `icons`: icon name to label; the icon must exist in `assets/icons/lucide/` (copy the SVG there to add one) | inline SVG, always `aria-hidden` |
| `link` | `{ url, label }` | | `<a>`, only when both are filled in; http, https, mailto and tel only |
| `image` | `{ id, alt, decorative }` | | `<img>` with `srcset`; empty `alt` when decorative |
| `repeater` | array of rows | `fields` (sub-fields), `max`, `rowLabel`, `addLabel` | nothing: the template loops over the rows |

A field type is one class in `app/Fields/` extending `FieldType`: its name, the block attribute type, the empty value, `sanitize()` and `render()`, and optionally `editorDeclaration()`/`editorValue()` to hand the editor extra display data (icon drawings, an image preview address). Its control in the editor is a function in `src/js/editor/fields.js`.

### render.php

The template is included inside `Module::includeTemplate()` and has these variables:

| Variable | Contents |
|----------|----------|
| `$fields` | Sanitized values, field name to value. |
| `$render( 'field', $args )` | Safe HTML for a field, produced by its field type. `$args` are options such as `class`, and for images `size`, `sizes`, `loading`. |
| `$module` | The `Module`. |
| `$block` | The `WP_Block` (or null); `$block->inner_blocks` are the modules inside. |
| `$children()` | The rendered modules inside, in order. |
| `$width` | `normal`, `full` or `narrow`. |

Rules for templates:

- Print nothing when there is nothing to show (`return;`). `Module` then prints no wrapper either.
- Use `$render()` for field output. Anything else must be escaped in the template.
- A module heading asks `Kriswebb\Modules\PageHeading::tag()` for its element, and only when the heading is actually printed.
- Sizes and colors are written as `var(--module-property, default)` so they can be adjusted with CSS, and listed in [`CSS-VARIABLES.md`](CSS-VARIABLES.md).

### Heading levels

There is always exactly one `h1`. `PageHeading` decides which:

- A template without an `h1` of its own (`front-page.php`, `page.php`) calls `PageHeading::offerFor( $post )`, renders the content, and prints the page title as `h1` only if `PageHeading::wasTaken()` is false.
- On the front page the first module heading takes the `h1`. On other pages only the modules in `PageHeading::TITLE_MODULES` (the hero) may; other module headings are `h2` and the page title stays the `h1`.
- A container passes the level for its children through `Kriswebb\Modules\Context` (cards sit one level below the columns heading).
- News posts (`single.php`) always use the post title.

### Adding a module

1. Create `modules/<name>/` with `module.json` and `render.php` (copy `modules/image/` for a simple one, `modules/accordion/` for a repeater, `modules/columns/` and `modules/column/` for a container).
2. Add `style.css` if it needs styles. Use the color tokens (`--color-text`, `--color-secondary`, `--color-on-secondary` and so on), never fixed colors, so all four display modes work.
3. Add every string in `module.json` (title, description, labels, help, defaults, option labels) to `languages/sv_SE.po` by hand and compile it. These strings are translated at runtime and no tool extracts them.
4. No registration and no JavaScript are needed. The module appears in "Add module".

A module that needs data (the news module runs a `WP_Query`) does so in `render.php`.

### Adding a field type

1. A class in `app/Fields/` extending `FieldType`, added to the list in `FieldTypes::all()` (or through the `kriswebb_field_types` filter).
2. A control in `src/js/editor/fields.js`, added to `CONTROLS`. It receives `{ field, value, onChange, id, strings }`.

## Saving and sanitizing

Every save of a post goes through `Modules::sanitizeOnSave()` (the `wp_insert_post_data` filter), whether it comes from the front-end editor, the REST API or WP-CLI:

1. The blocks are parsed, and for every module block the attributes are sanitized by `Module::sanitizeAttributes()`: known fields through their field type, unknown attributes dropped.
2. Containers are normalized: only accepted children, and exactly the declared number of slots (cards of a removed column move to the last remaining one).
3. The blocks are serialized back.

On output `Module::render()` sanitizes the values again; stored data is never trusted. Modules that are turned off are skipped in `pre_render_block`, so they print nothing and load no CSS.

For users without `unfiltered_html`, WordPress runs `wp_kses` over block attributes before saving, which turns `&` into `&amp;`. `Sanitize::text()` and `Sanitize::url()` decode first so the stored value is the same whoever saves.

## The front-end editor

Loaded only for logged-in users who may edit posts (`Editor::enqueue()`); the dock is printed by `Dock`. It replaces the WordPress toolbar on the public site.

### Server

| Class | Role |
|-------|------|
| `Editor\Editor` | Loads the script and styles, passes configuration and all interface texts (`strings()`) to the script. |
| `Editor\Dock` | The floating control, its shortcuts, and the "Draft" strip. |
| `Editor\PageModules` | Reads the blocks of a post, applies one change, saves, and describes the result (rendered HTML and values per module, plus the catalog). |
| `Editor\RestController` | Routes for the modules of a post. |
| `Editor\CreateController`, `NewContent` | Creating a page or a news post. |
| `Editor\Permissions` | What editors may do, set by an administrator (see below), and the settings page *Settings > Editing on the page*. |
| `Editor\SettingsController` | Title, summary, categories (news), status and trashing of a post. |
| `Editor\CategoriesController` | News categories. |
| `Editor\VersionsController` | Earlier versions (WordPress revisions), restoring one, the preview of a version (`?kw_revision=<id>`, only for people who may edit the page), and the editing session that Cancel undoes. |
| `Editor\Lock` | The editing lock: one person, in one tab, edits a page at a time (see below). |
| `Editor\SearchController` | Finds published pages and news items by title for the link fields. |
| `Editor\NoticeController` | The global notice (see `Theme\GlobalNotice`). |

Routes, all under `/wp-json/kriswebb/v1` and all requiring the REST nonce:

| Route | Capability | Does |
|-------|------------|------|
| `GET /pages/<id>/modules` | `edit_post` | Items in order with rendered markup and values, the catalog, and a `version`. |
| `POST /pages/<id>/modules` | `edit_post` | One change: `{ version, op }`. Answers like the GET. |
| `POST /pages`, `POST /news` | `edit_pages` / `edit_posts` | Creates a page or news post. Without publish rights it becomes a draft. |
| `POST /posts/<id>`, `DELETE /posts/<id>` | `edit_post` / `delete_post` | Settings; move to the trash. The front page and news page cannot be unpublished or removed. |
| `GET/POST /categories`, `POST/DELETE /categories/<id>` | `manage_categories` | List, add, rename, remove. |
| `GET /posts/<id>/revisions`, `POST /posts/<id>/revisions/<rev>/restore` | `edit_post` | Earlier versions, newest first; restore one (saved as a new version). |
| `POST /posts/<id>/session` | `edit_post` | `{ action: start \| cancel \| end }`. Start takes the editing lock and remembers the page as it is (a transient per post and user); `takeover: true` takes the lock from whoever holds it. Cancel puts the page back; end forgets it. Both release the lock. |
| `GET /posts/<id>/lock`, `POST /posts/<id>/lock` | `edit_post` | Who is editing (`holder`: `{ name, mine, canTakeOver }` or null) and the `version` of the content; POST renews the lock. |
| `GET /search?q=` | `edit_posts` | Up to 10 published pages and news items matching the title; the latest when `q` is empty. |
| `POST /notice` | `edit_pages` | Saves the global notice: `{ enabled, values }`. Empties the page cache. |

A change (`op`) has a `type` and names a module by its `path`, a list of indexes from the top of the page (`[4, 1, 0]` is the first card in the second column of the fifth module):

| `type` | Arguments |
|--------|-----------|
| `add` | `module`, `parent` (path of the container, `[]` for the page), `position` |
| `update` | `path`, `values` |
| `move` | `path`, `to` (index among its siblings) |
| `toggle` | `path`, `enabled` |
| `space` | `path`, `side` (`top`/`bottom`), `value` |
| `width` | `path`, `value` |
| `duplicate`, `remove` | `path` |

`version` is a hash of the stored content. If it does not match, someone else saved in between and the server answers 409 without saving. Every successful change saves the post (a WordPress revision), empties the page cache and answers with the modules rendered again through the same `render.php`, so what the editor shows is what visitors get.

**What editors may do** (`Editor\Permissions`) has three independent layers. "Editor" means everyone who cannot `manage_options`; administrators are never held back. All of it is enforced on the server, the interface only mirrors it.

- *Creating:* two options (`kriswebb_editors_create_pages`, `kriswebb_editors_create_news`), off by default, on *Settings > Editing on the page*. They gate the create routes and the dock, and also close "Add New", the new-post screen, Quick Draft and creating through the WordPress REST API.
- *Per page:* changing the content of modules, adding (and copying), removing and moving them can each be locked in the settings of the page (post meta `_kriswebb_lock_edit`, `_kriswebb_lock_add`, `_kriswebb_lock_remove`, `_kriswebb_lock_move`). Unlocked by default.
- *Per module:* the `editorLock` block attribute, set with the `lock` change from the dropdown on the module (administrators only). Two levels. `structure` ("protected"): the module stays where it is and on the page, so it cannot be moved, copied, hidden or removed, but its content can be changed, for example a hero that must always be on the start page. `full`: nothing can be changed, including everything inside it, and it is grayed out in the editor. For both, nothing is moved across the module. The stronger of the page lock and the module lock applies.

`PageModules::apply()` takes the page id and holds each change to this; `describe()` returns `allowed` (page locks for the current user), `canLock`, and per item `editorLock` (the lock itself) and `frozen` (whether it holds for the current user). Restoring an earlier version is not held to the locks.

The site has only two roles, administrator and editor (`Theme\Roles`): author, contributor and subscriber are removed once (a role that someone still has is kept) and left out of the role lists.

**The editing lock** (`Editor\Lock`) keeps two people out of the same page, so the 409 above is only the last line of defence. It is the WordPress post lock (`_edit_lock`), so the admin screen of a page and the front-end editor respect each other.

- "Edit page" (on a news item "Edit news post") takes the lock (`session`, `start`). If someone else holds it the answer is 423 `kriswebb_locked` and the page shows who is editing instead of opening the editor.
- The editor renews the lock every 30 seconds. Done and Cancel release it, and so does leaving the page (`pagehide`). A lock that is not renewed runs out after 150 seconds (the WordPress window).
- WordPress locks per user. Two tabs, or two people sharing an account, would get past that, so every page load sends its own token in the `X-Kriswebb-Lock` header (an `apiFetch` middleware in `app.js`) and the lock remembers which tab took it (`_kriswebb_edit_lock_tab`). The other tab is told "You are editing this page in another tab or window".
- A page that is only being viewed asks every 20 seconds who is editing. While someone is, it shows a strip with their name and turns the edit button off; when the content has changed it offers to load the page again.
- Taking over: someone else's lock needs `manage_options`; a lock of your own account can always be taken over. Whoever lost the lock is told at their next renewal or save, and can only load the page again.
- Every route that changes the post (modules, settings, trash, restore, cancel) refuses with 423 while the lock is held elsewhere. Cancel puts the snapshot back only while the lock is held, and taking the lock from another user discards their snapshot.

### Client

The editor is one React application in `src/js/editor/`, using the React and components that ship with WordPress (`window.wp.element`, `window.wp.components`). It is written with `createElement` calls (`h`) rather than JSX. It mounts in the dock and renders the module list into the page's `.modules` element through a portal.

```
index.js              entry: reads the configuration and mounts the application
app.js                App: state, the change() request, focus handling, which dialog is open
items.js              the list in editing mode: Item, AddSlot, IconAction, LayoutMenu, SlotBox (a column)
dialogs/module.js     the fields of one module
dialogs/catalog.js    "Add module"
dialogs/create.js     new page or news post
dialogs/settings.js   title, summary, categories, status, trash (while editing it does not reload: `refreshHeading()` in shared.js swaps in the heading area and breadcrumbs from a fresh fetch of the page, so the editing session and lock stay)
dialogs/categories.js news categories
dialogs/versions.js   earlier versions: days folded in, an eye opens the preview in a frame over the page (`kw_frame=1` leaves out the dock and strips), where it can be restored
dialogs/notice.js     the global notice (the fields of the banner module)
form.js               the footer shared by the forms (save, cancel, discard confirmation)
fields.js             one control per field type
icons.js              line icons
shared.js             path helpers and constants
wp.js                 the WordPress handles (h, hooks, components, apiFetch, speak)
```

- Import React and components from `wp.js`, never from npm packages: nothing is bundled.
- Leaving editing mode reloads the page, so the server decides the `h1` and the breadcrumbs.
- Interface texts come from PHP (`Editor::strings()`), so they are translated in the `.po` file like everything else. Add new texts there, not in JavaScript.
- Focus is moved to a sensible control after each change (`data-kw-focus` keys), and results are announced with `wp.a11y.speak()`.

The block editor is turned off for pages and news items (`Editor::removeContentEditor()` removes their `editor` support). It could not edit fields and would lose the modules inside a container, and the classic editor that would take its place would show the raw block markup. The admin screen of a page keeps its title, settings and revisions, and saving it leaves the content as it is, so revisions are still the way to roll a page back.

## The shell

| Class | Role |
|-------|------|
| `Theme\Header` | Logo or site name, main menu, display settings, account menu. |
| `Theme\GlobalNotice` | A banner under the main menu on every page. It is the banner module with values kept in the option `kriswebb_global_notice`, edited from the dock menu ("Global notice"). Saving empties the page cache. |
| `Theme\Footer` | Two text columns, link menu, copyright line. Clearing a field in the Customizer hides that part. |
| `Theme\Customizer` | Dark-mode logo, brand colors, fonts, footer texts, live preview partials. |
| `Theme\Colors`, `Theme\Palette` | Color math and the generated palette. |
| `Theme\Fonts`, `Theme\FontCatalog`, `Theme\FontControl` | Fonts chosen in the Customizer: the list, the picker, the download and the CSS. |
| `Theme\Breadcrumbs` | The trail, printed above the content or directly below a hero that starts the page. |
| `Theme\Posts` | Category navigation and category links for news. |
| `Theme\Assets` | Reads the Vite manifest and enqueues the hashed files. |
| `Theme\Cache` | Empties the page cache when content that shows on several pages changes. |
| `Theme\Security` | The Content-Security-Policy. |
| `Theme\Icons`, `Theme\EditLink` | Inline SVG icons; pencil links to the Customizer for editors. |

### Colors and display modes

The editor chooses a primary and a secondary color (and the three banner colors) in the Customizer. `Palette::forMode()` derives every other color for each of four modes: light, dark, light high contrast and dark high contrast. Text reaches 4.5:1 in the normal modes and 7:1 in high contrast; a color that falls short is moved until it does (`Colors::ensureContrast()`).

The result is printed as CSS custom properties (`--color-*`). Which mode applies is decided in CSS from `prefers-color-scheme` and `prefers-contrast`, overridden by `data-theme` and `data-contrast` on `<html>` when the visitor has chosen in the display settings. The choice is stored in `localStorage` and applied by a small inline script before first paint (`Palette::EARLY_SCRIPT`), so the HTML is the same for everyone and can be cached.

When adding styles: use the tokens, pair each surface with its text token (`--color-secondary` with `--color-on-secondary`, `--color-primary` with `--color-on-primary`), and give focus outlines the text color of the surface they are on.

### Fonts

The editor can choose a heading font and a body font, each with a weight, from `Theme\FontCatalog`, a curated list of Google Fonts that have the Swedish letters. Without a choice the system fonts are used. The defaults are weight 700 for headings and 400 for body text.

A chosen font is downloaded once and served from this site, so visitors never contact Google:

1. The picker (`assets/js/customizer-fonts.js`, a plain script) calls `POST /kriswebb/v1/fonts` when a font is chosen, and changes the settings only when that has worked. The preview then reloads with the font in place. The answer lists the weights the font has, and the weight picker shows exactly those. With no font chosen it offers 400 to 700, what system fonts can show. If the chosen weight is not among them the closest is used, in the picker and on the server (`Fonts::weightOf()`).
2. `Fonts::install()` first asks Google's old stylesheet API which weights the family has (it leaves out the ones that do not exist). It then asks the new API for the whole range, which gives one variable file per subset, or for the list of weights, which gives one file per weight. It keeps the `latin` and `latin-ext` subsets and downloads the woff2 files into `uploads/kriswebb-fonts/<family>/`. What was installed is remembered in the `kriswebb_fonts` option.
3. `Fonts::css()` prints `@font-face` rules for the chosen fonts plus `--font-body` and `--font-heading`, and `--font-body-weight` and `--font-heading-weight` when they differ from the defaults. It also preloads the Latin file in the weight that is used. `_base.scss` reads the variables and falls back to the system fonts and the default weights when they are not set.

What may be downloaded is limited: only families in the catalog (also the allowlist), only `fonts.googleapis.com` and `fonts.gstatic.com`, only files that start with the woff2 signature and are below 1.5 MB. The printed CSS is built from values matched against strict patterns, never copied from Google's answer. The route needs `edit_theme_options`.

A font that fails to download, or whose files are gone, is skipped and the page keeps the system font. After a save, fonts that neither setting uses are deleted (`Fonts::removeUnused()`), so fonts only tried in the preview do not pile up. A font used only by an unpublished Customizer draft is deleted too and has to be chosen again. A family with many static weights costs one file per weight and subset (Lato: about 160 KB in all); a variable family is one file per subset. Fonts stored by an older version (`Fonts::VERSION`) are downloaded again when chosen. To add a font to the list, add its family name to `FontCatalog::FAMILIES`.

### Assets

Vite builds `src/scss/main.scss`, `src/js/main.js`, `src/scss/editor.scss` and `src/js/editor/index.js` into `dist/` with content hashes and a manifest. `Assets` reads the manifest; scripts are loaded as script modules. Module `style.css` files are not built: they are registered as they are and WordPress inlines them on pages where the module is shown. In development the `node` container runs `vite build --watch`.

## Accessibility rules

These are requirements for every change:

- Nothing may work only with hover. Menus and popovers are native `<details>`; anything shown on hover is also shown on focus and reachable on touch screens.
- Everything works with a keyboard, and focus is visible on every surface.
- Meaning is never carried by color alone (the banner says its type in text, selected options have a mark).
- Contrast holds in all four display modes. Use the tokens.
- Without JavaScript the site still works: the menu is visible, panels open, system color preferences apply.
- Respect `prefers-reduced-motion` and `forced-colors`.
- Images have an alt text or are marked as decorative; the editor asks.

## Caching

nginx caches full pages (`docker/nginx/site.conf.template`): anonymous GET requests without a query string, for one hour, and it keeps serving the last good copy if PHP or the database fails. Requests with a login cookie, the admin, the login page, cron and the REST API always bypass the cache. In development the cache is off (`APP_SKIP_CACHE`).

The cache is emptied by the nginx-helper plugin, which deletes the cache files on a volume shared by nginx and PHP. `Theme\Cache::purge()` empties all of it; it is called after every change in the front-end editor and when the Customizer, a menu, a published news post or a category changes.

Consequences for code: **never print anything user-specific for anonymous visitors** (no nonces, no login state, no "now"). The editing layer is only printed for logged-in users, who bypass the cache.

## Security

- **Capabilities and nonces:** every REST route has a `permission_callback` and uses WordPress cookie authentication with the REST nonce.
- **Sanitizing:** by the field declaration, on save and on output (see above).
- **Headers:** nginx adds `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, `Cross-Origin-Opener-Policy` and, over HTTPS, `Strict-Transport-Security` to every response (`docker/nginx/security-headers.conf`). The snippet is included in the server block and again in the PHP location, because nginx does not inherit `add_header` into a location that has its own.
- **Content-Security-Policy:** sent by `Theme\Security` for front-end pages. Visitors may only run scripts from the site itself, the theme's one inline script (allowed by its hash, computed from `Palette::EARLY_SCRIPT`) and the speculation rules WordPress prints. Logged-in users get a looser script policy because the WordPress editing tools need it. To allow another source, for example a video service in `frame-src`, use the `kriswebb_content_security_policy` filter. Do not add inline scripts for visitors: they will be blocked.
- **Configuration:** secrets come from the environment (`.env`, never committed). File editing and plugin/theme installation from the admin are disabled.

## Docker

- `Dockerfile` builds the theme assets, a PHP base image, a `dev` image (code bind-mounted) and a `prod` image with dependencies and built assets baked in, plus nginx images.
- `docker/php/setup.sh` runs on every `up` and is safe to repeat: installs WordPress the first time, sets language, time zone and permalinks, activates the theme and the cache plugin, and creates the front page, the news page and the footer menu once.
- The Swedish core translation is baked into the production image for the locked WordPress version.

## Code style and checks

- **PHP:** PER (PSR-style), formatted by Pint (`pint.json`). One class per file, PSR-4, classes `final` unless they are meant to be extended (`FieldType`). The HTML part of templates is indented with tabs.
- **PHP checks:** phpcs runs only the WordPress sniffs that find real defects: output escaping, nonces and input, translation calls, prepared SQL, overwritten globals and enqueue parameters (`phpcs.xml.dist`). An output that is already safe is marked with a `phpcs:ignore` comment that says why.
- **JavaScript:** eslint with the WordPress plugin (`eslint.config.mjs` in the theme), which also formats with Prettier in WordPress style.
- **Language:** code, comments and translatable strings in English. Swedish only in `languages/sv_SE.po`.
- **Versions:** exact, never ranges, for anything new.

Run `composer lint` and `npm run lint` (in the theme, or `docker compose exec node npm run lint`) before committing.

## Translations

All strings use the text domain `kriswebb`. Swedish is in `languages/sv_SE.po`; compile after every change:

```bash
msgfmt -o web/app/themes/kriswebb/languages/sv_SE.mo web/app/themes/kriswebb/languages/sv_SE.po
```

Strings in `module.json` and the texts in `Editor::strings()` are added to the `.po` file by hand. Default texts must be neutral: nothing about a particular organisation.

## Extension points

| Hook | Use |
|------|-----|
| `kriswebb_field_types` (filter) | Add or replace field types. |
| `kriswebb_select_sources` (filter) | Options for a `select` field with a named source. |
| `kriswebb_content_security_policy` (filter) | Change the Content-Security-Policy. |

## Design decisions

The reasons behind the main choices, so they are not undone by accident.

- **A fixed shell with modules between.** The header and footer cannot be turned off or reordered; everything between them can. Editors work under pressure and should not be able to break the frame of the site.
- **Fields are declared once, as data.** A field type defines storage, sanitizing, rendering and its editor control in one place, and every module gets it. Modules never write their own editing or sanitizing code, so a new module cannot introduce a new hole.
- **Dynamic blocks in `post_content`, attributes only.** On/off is an attribute and the order is the order of the blocks. Revisions and history come from WordPress, which is how a change is rolled back during a crisis. Because no markup is stored, changing a `render.php` later never causes "unexpected content" errors.
- **The same `render.php` everywhere.** The public page and the front-end editor cannot differ, because they are the same file.
- **Editing happens on the page.** The site is edited rarely and by people who are not WordPress users, so the simplest place is the page itself. The block editor is turned off, so there is one way to edit and nothing that can silently drop a module.
- **The server sanitizes against the declaration on every save**, whichever way the save arrives. The type check WordPress does on block attributes is not enough.
- **One change per request, with a version.** A save is refused if someone else saved in between, rather than overwriting their work.
- **Visitors never reach PHP.** Full-page cache, emptied on save, and no user-specific output in public HTML. This is what keeps the site up under load, and it is why the editing layer is only printed for logged-in users.
- **A light page with no external dependencies:** system fonts by default, module CSS only where the module is shown, no CDNs. A font an editor chooses is copied to this site first, so the page never depends on Google being up and visitors are not sent to Google. It has to work when other things are down.
- **No licensed field plugin** (such as ACF). The field system is the theme's own, so there is no license cost and no dependency to keep in step.
- **Everything pinned and built into the image.** Production never downloads or updates code at runtime. The one exception is a font an administrator chooses in the Customizer, which is downloaded once into uploads (see Fonts) and is only ever data.

## Pitfalls

- The WordPress components CSS sets `position: relative` on every element with `role="region"`. The dock is therefore an `<aside>`.
- The production image bakes in the Swedish core translation for the locked WordPress version. If none exists for a new version the build fails on purpose.
- Moving a TinyMCE iframe in the DOM reloads it and loses its content. Repeater rows therefore keep their index as React key, and the rich text control puts the right content back when a row moves.
- A new inline script for visitors is blocked by the Content-Security-Policy unless its hash is added in `Theme\Security`.

## Known issues and plans

What is missing, wrong or unverified today is in [`KNOWN-ISSUES.md`](KNOWN-ISSUES.md); planned work is in [`ROADMAP.md`](ROADMAP.md). The main issues: no automated tests, no CI.

### Links to pages and news items

A link field stores `{ url, label, postId }`. The link control in the editor has a search box (`GET /search`); choosing a result sets `postId`, and `LinkField::sanitize()` then builds `url` from the permalink every time the value is sanitized, on save and on output. A link therefore follows the page when its address changes, and modules read `link.url` as before. If the page is removed or unpublished the url is empty and no link is shown. Typing an address by hand clears `postId`. `Cache::purgeForRename()` empties the page cache when a page or news item gets another address.
