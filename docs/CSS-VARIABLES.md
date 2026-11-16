# CSS variables per module

The main sizes and colors of every module can be changed with CSS variables, so a site owner can adjust the look with extra CSS (Customizer → Additional CSS) without rewriting the module's rules.

The variables have fallback values in the module's CSS (`var(--name, default)`). Set them on `:root` to apply everywhere, or on the module's class (for example `.module-card`) for that module only. Change nothing but the value.

```css
:root {
	--card-border-color: #0b5;
	--card-border-width: 1px;
	--card-border-radius: 1rem;
}
.module-hero { --hero-bg: #0b2545; --hero-color: #fff; }
```

**Contrast is the site owner's responsibility when colors are set by hand.** The colors the theme derives (brand colors, banner colors) are adjusted automatically so that text reaches WCAG AA, or AAA in high contrast, in all four display modes. Variables such as `--hero-bg` and `--card-color` bypass that. Check the contrast in light, dark and high contrast.

| Module | Class | Variables (default) |
|---|---|---|
| Hero | `.module-hero` | `--hero-bg` (secondary surface), `--hero-color`, `--hero-padding-block`, `--hero-gap` (2rem), `--hero-heading-size`, `--hero-lead-size`, `--hero-image-radius` (.5rem) |
| Banner | `.module-banner` | `--banner-notice-bg`, `--banner-notice-color`, `--banner-warning-bg`, `--banner-warning-color`, `--banner-clear-bg`, `--banner-clear-color` (default: the notice, warning and all clear colors of the Customizer), `--banner-padding-block` (.875rem), `--banner-icon-size` (1.5rem), `--banner-font-weight` (600) |
| Columns | `.module-columns` | `--columns-gap` (1.5rem), `--columns-heading-size` |
| Card | `.module-card` | `--card-bg`, `--card-color`, `--card-border-width` (2px), `--card-border-color`, `--card-border-radius` (.5rem), `--card-padding` (1.25rem), `--card-title-size` (1.25rem) |
| Image | `.module-image` | `--image-radius` (.5rem), `--image-caption-color`, `--image-caption-size` (.9375rem) |
| News | `.module-news` | `--news-item-padding` (1.25rem), `--news-border-color`, `--news-heading-size`, `--news-title-size` (1.375rem); as cards: `--news-card-gap` (1.25rem), `--news-card-padding` (1.25rem), `--news-card-radius` (.5rem), `--news-card-border-color`, `--news-card-title-size` (1.25rem) |
| Accordion | `.module-accordion` | `--accordion-bg` (secondary surface), `--accordion-color`, `--accordion-radius` (.5rem), `--accordion-gap` (.625rem), `--accordion-heading-size`, `--accordion-title-size` (1.125rem) |
| Rich text | `.module-richtext` | `--richtext-measure` (the text width, 44rem) |

For all modules: `--module-space` is the space above or below a module (when turned on in its Layout menu), and `--frame-narrow` (48rem) the width of a module set to "Narrow".

The fonts are set by `--font-body`, `--font-heading`, `--font-body-weight` (400) and `--font-heading-weight` (700), which the Customizer (Typography) fills in. Without a choice the fonts are not set and the system fonts are used.

The colors of the page (`--color-*`) and the frame (`--frame`, `--measure`, `--space`) can also be overridden, but they follow the brand colors in the Customizer and should be changed there.

## When writing a new module

Write the module's sizes and colors as `var(--module-property, default)`, and list the variables in a comment at the top of its `style.css` and in the table above.
