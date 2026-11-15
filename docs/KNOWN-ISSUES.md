# Known issues

What is known to be missing, wrong or unverified in the current code. Planned work is in [`ROADMAP.md`](ROADMAP.md).

Last updated 2026-11-15.

## Shortcomings

- **No automated tests.** `tests/` only has a placeholder. The best places to start: `Fields\Sanitize`, `Theme\Colors`/`Palette`, `Editor\PageModules::apply()`, `Modules\Modules::sanitizeBlocks()` and `Theme\Security::policy()`.
- **No CI.** Lint is run by hand.
- **The block editor can destroy container modules.** Module blocks have no `edit` of their own, so if a page with a columns module is opened and saved in the block editor, the cards are lost. Edit such pages on the page itself.
- **`locked` does not protect against removal in the block editor**, only in the front-end editor.
- **The accordion prints the panel body past `$render`.** The repeater has no rendering of sub-fields, so `accordion/render.php` uses `wp_kses_post()` itself. The value is already sanitized; this is a structural gap, not a security hole.
- **The editor interface is written with `createElement` calls**, not JSX. It is split into one file per part but still verbose.
- **The settings dialog shows "Draft"** for a private or scheduled page. The status is no longer changed by mistake, but the list only has two choices.
- **Heading order:** if a hero comes after another module with a heading on a subpage, an `h2` precedes the page's `h1`.
- **An image without alt text** that is not marked as decorative is in practice decorative. The help text says so but nothing enforces it.
- **Cards cannot be moved between columns**, only up and down within a column.
- **Footer texts are edited in the Customizer**, not on the page.
- **Slide-outs are always light**, also in dark mode (they are WordPress components).
- **Pages are flat:** the editor has no way to choose a parent page.

## Security headers

- `style-src` allows `unsafe-inline`: WordPress and the modules print `<style>` elements, and the columns module sets `--rows` in a `style` attribute. Test tools may remark on it.
- Embedded content from other sites (for example video) is blocked by the policy until the source is added with the `kriswebb_content_security_policy` filter.
- The headers and the policy have not been checked against the current rules of webperf.se.
- Outside this repository and not done: `security.txt` (its content belongs to the site owner), the TLS version, HTTP/2 or 3 and IPv6 in the proxy in front of the stack, and e-mail DNS records.

## Not tested

- Narrow screens (mobile), both the public site and the editor.
- A manual pass with keyboard and screen reader. The focus handling has been tested with scripts.
- `forced-colors` (Windows high contrast).
- Dark mode and high contrast for the news, columns and accordion modules; full and narrow width for hero and news.
- The focus outline in the footer and the accordion with a dark secondary color.
- The visitor Content-Security-Policy in a logged-out browser (the hash has been checked; the page has not been run).
- Saving from the editor after it was split into several files (every dialog was opened; nothing was saved).
- Removing a row in the accordion editor (moving a row has been tested).
- Changing the status of a private or scheduled page in the settings dialog.
- The link dialog and pasting from Word in the text editor.
- The author role (should only be able to save drafts) and permission cases through real REST requests.
- The steps in [`DEVELOPMENT.md`](DEVELOPMENT.md) for adding a module or a field type have not been followed from scratch.
