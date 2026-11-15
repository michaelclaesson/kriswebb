# CSS-variabler per modul

Varje moduls viktigaste mått och färger går att ändra med CSS-variabler, så en kund kan justera utseendet med extra CSS (Anpassaren → Ytterligare CSS) utan att skriva om modulens regler.

Variablerna har reservvärden i modulens CSS (`var(--namn, standard)`). Sätt dem på `:root` för att gälla överallt, eller på modulens klass (t.ex. `.module-card`) för bara den modulen. Ändra inget annat än värdet.

```css
:root {
	--card-border-color: #0b5;
	--card-border-width: 1px;
	--card-border-radius: 1rem;
}
.module-hero { --hero-bg: #0b2545; --hero-color: #fff; }
```

**Kontrast är kundens ansvar när färger sätts för hand.** De färger som temat räknar fram (varumärkesfärger, notis- och varningsfärg) justeras automatiskt så att texten når WCAG AA/AAA i alla fyra lägen. Variabler som `--hero-bg` och `--card-color` kringgår det. Kontrollera kontrasten i ljust, mörkt och högkontrast.

| Modul | Klass | Variabler (standard) |
|---|---|---|
| Hero | `.module-hero` | `--hero-bg` (sekundär yta), `--hero-color`, `--hero-padding-block`, `--hero-gap` (2rem), `--hero-heading-size`, `--hero-lead-size`, `--hero-image-radius` (.5rem) |
| Banner | `.module-banner` | `--banner-notice-bg`, `--banner-notice-color`, `--banner-warning-bg`, `--banner-warning-color`, `--banner-clear-bg`, `--banner-clear-color` (standard: Anpassarens notis-, varnings- och faran över-färg), `--banner-padding-block` (.875rem), `--banner-icon-size` (1.5rem), `--banner-font-weight` (600) |
| Kolumner | `.module-columns` | `--columns-gap` (1.5rem), `--columns-padding-block`, `--columns-heading-size` |
| Kort | `.module-card` | `--card-bg`, `--card-color`, `--card-border-width` (2px), `--card-border-color`, `--card-border-radius` (.5rem), `--card-padding` (1.25rem), `--card-title-size` (1.25rem) |
| Bild | `.module-image` | `--image-padding-block`, `--image-radius` (.5rem), `--image-caption-color`, `--image-caption-size` |
| Nyheter | `.module-news` | `--news-padding-block`, `--news-max-width` (44rem), `--news-item-padding` (1.25rem), `--news-border-color`, `--news-heading-size`, `--news-title-size` |

Sidans övergripande färger (`--color-*`) och ramen (`--frame`, `--measure`, `--space`) kan också åsidosättas, men de följer varumärkesfärgerna i Anpassaren och bör ändras där.

## För den som skriver en ny modul

Skriv modulens mått och färger som `var(--modul-egenskap, standard)` och lista variablerna i en kommentar överst i `style.css` och i den här tabellen.
