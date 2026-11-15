# Roadmap

What is planned, in order, and ideas that need a decision first. What is wrong or unverified today is in [`KNOWN-ISSUES.md`](KNOWN-ISSUES.md).

Last updated 2026-11-15.

## Next

1. **More modules:** Status (locked, critical), "What is happening now" (latest posts during a crisis), Contact card. A module with logic of its own could get an optional class extending `Module`; that is not built.
2. **Presets** (No crisis / Ongoing disruption / Over) that set which modules are on and their order with one click, and "reset to default".
3. **Mobile and accessibility:** work through the "Not tested" list in the known issues.
4. **Tests and CI** (GitHub Actions): lint, tests, theme build, Docker build.
5. **Automated accessibility tests** (axe or pa11y) against the four display modes.
6. **The shell in the same editor:** footer texts edited on the page.

## Decisions to make

- **The block editor:** should fields be editable there too (a button on the block that opens the same form), or should the block editor be turned off for pages built from modules? Today it shows a preview and can reorder, and saving a page with a container module there loses its content.
- **Static snapshot:** export the HTML on every save to separate hosting, so the site stays up even if WordPress and the database are down. The largest gain in robustness for a crisis site, but a project of its own.

## Ideas

- **Auto-update** of an open page through a small static file with a timestamp, rather than reloading.
- **"Updated at"** shown from the saved time.
- **`rel="noopener"`** added automatically to external links.
- **Hot reloading** with the Vite dev server (today `vite build --watch` and a manual reload).
- **Redis** as an object cache if the database becomes a bottleneck. The page cache does not need it.
- **Display settings** as a button in the footer instead of the header.
- **JSX** for the editor interface.
