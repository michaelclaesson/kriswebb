# Kodgranskning 2026-11-15

Granskning av temat `web/app/themes/kriswebb` samt nginx/Docker, utifrån kodstruktur, kodkvalitet och WCAG. Varje punkt har en status och, när den är åtgärdad, en beskrivning av hur och hur det kontrollerades.

Status: **Åtgärdad** eller **Öppen**. Åtgärderna ligger på grenen `granskning-atgarder`: en commit för rättningarna och en för omformatering och lint.

## Läget

| Punkt | Rubrik | Status |
|---|---|---|
| B1 | "Klar" lämnar sidan utan h1 och brödsmulor | Åtgärdad |
| B2 | Dragspelets brödtext hamnar på fel rad | Åtgärdad |
| B3 | Privat eller schemalagd sida blir utkast | Åtgärdad |
| W1 | Fokusramen förutsätter sidbakgrunden | Åtgärdad |
| W2 | Fel rubrik kan bli h1 | Åtgärdad |
| W3 | Bannerlänken bryts inte | Åtgärdad |
| W4 | Nyhetskortens fokusram hänger på `:has()` | Åtgärdad |
| W5 | Richtext-etiketten når inte redigeringsytan | Åtgärdad |
| W6 | Spärrade moduler i katalogen nås inte med tangentbord | Åtgärdad |
| S1 | Säkerhetsheaders saknas | Åtgärdad |
| K1 | Inga tester | Öppen |
| K2 | Linten går inte ihop med koden | Åtgärdad |
| K3 | `editor/index.js` är svår att underhålla | Öppen |
| K4 | Modul-routen begränsar inte posttyp | Åtgärdad |
| K5 | `Colors::ensureContrast()` väljer riktning med fel tröskel | Åtgärdad |
| K6 | Inaktuella kommentarer | Åtgärdad |
| K7 | Dragspelet skriver ut brödtext förbi `$render` | Öppen |

Kontrollerat i dev-stacken (`localhost:8080`): PHP-syntax, att Vite byggde, svarshuvuden med curl, och redigeraren i Chrome som inloggad på startsidan. Det som inte är kontrollerat står under respektive punkt.

## Buggar

### B1. "Klar" lämnar sidan utan h1 och brödsmulor — Åtgärdad

**Problem.** På en undersida med hero blev hero-rubriken h2 i redigeraren, eftersom `PageModules::describe()` bara erbjöd h1 för startsidan medan `page.php` gör det för alla sidor. `stop()` byggde sedan sidan från den HTML:en, så h1 och brödsmulorna under heron saknades tills sidan laddades om.

**Åtgärd.**
- `src/js/editor/index.js`: `stop()` laddar om sidan i stället för att bygga den i webbläsaren. Bara sidmallen vet vilken rubrik som är h1 och var brödsmulorna ska stå, så servern får rendera.
- `app/Editor/PageModules.php`: `describe()` erbjuder h1 för alla sidor (`post_type` `page`), samma regel som `front-page.php` och `page.php`. Rubriknivån i redigeringsläget stämmer därmed med den publika sidan.

**Kontroll.** "Klar" på startsidan laddar om sidan, som då har exakt en h1 och alla sex moduler. Inte provat på en undersida med hero.

### B2. Dragspelets brödtext hamnar på fel rad — Åtgärdad

**Problem.** När en rad i ett upprepningsfält flyttades eller togs bort bytte titlarna plats, men TinyMCE-rutorna stod kvar. Skrev man sedan i rutan sparades texten på fel panel.

**Åtgärd.** `src/js/editor/fields.js`, `RichTextField`: fältet håller reda på vilket innehåll redigeraren har (`held`). Kommer ett annat värde utifrån, som när raden under flyttas upp, läggs det in i redigeraren med `setContent()` (eller i textarean om redigeraren inte hunnit starta). Raderna behåller index som nyckel: att flytta en TinyMCE-iframe i DOM:en laddar om den, så stabila nycklar hade gjort saken värre.

**Kontroll.** Med olika text i två paneler följer brödtexten med titeln när raden flyttas ned. Borttagning av rad går samma väg i koden men gick inte att bekräfta i testet (klicket träffade inte knappen).

### B3. Privat eller schemalagd sida blir utkast — Åtgärdad

**Problem.** Inställningsdialogen visar allt som inte är publicerat som "utkast" och skickade alltid med status. Ett rubrikbyte på en privat, schemalagd eller väntande sida gjorde den till utkast.

**Åtgärd.** `src/js/editor/index.js`, `SettingsDialog`: status skickas bara när användaren har ändrat den i dialogen. Servern rör redan inte status som inte skickas.

**Kontroll.** Inte provat i webbläsare. Kvar att förbättra: listan visar fortfarande "Utkast" för en privat eller schemalagd sida.

## WCAG

### W1. Fokusramen förutsätter sidbakgrunden — Åtgärdad

**Problem.** I sidfoten och på dragspelets rubrikrad ritades fokusramen i `--color-text` på sekundärytan. Med en mörk sekundärfärg i ljust läge syntes den knappt, och i dragspelet klipptes den gula skuggan av `overflow: hidden` (2.4.7, 1.4.11).

**Åtgärd.**
- `src/scss/_footer.scss`: `.site-footer :focus-visible` får `outline-color: var(--color-on-secondary)`, samma lösning som hero redan har.
- `modules/accordion/style.css`: rubrikradens fokusram ritas i radens textfärg, 5 px innanför kanten, utan skuggan som ändå klipptes.

**Kontroll.** Bara i koden: `--color-on-secondary` har minst 4,5:1 mot ytan i alla fyra färglägen (se `Palette::forMode()`). Inte mätt i webbläsare med en mörk sekundärfärg.

### W2. Fel rubrik kan bli h1 — Åtgärdad

**Problem.** Första modulrubriken tog h1 på alla sidor, inte bara hero. En undersida som började med dragspel fick "Vanliga frågor" som h1 och sidtiteln visades aldrig.

**Beslut.** På undersidor får bara hero ersätta sidtiteln. På startsidan gäller den gamla regeln: första modulrubriken blir h1.

**Åtgärd.**
- `app/Modules/PageHeading.php`: `offer()` kan begränsas till vissa moduler. `offerFor( $post )` ger startsidan ett obegränsat erbjudande och övriga sidor ett som bara gäller `TITLE_MODULES` (i dag `hero`). `tag()` svarar `h2` till moduler som inte omfattas.
- `app/Modules/Module.php`: mallen körs genom `PageHeading::during()`, som håller reda på vilken modul som frågar. Modulernas `render.php` är oförändrade och anropar `PageHeading::tag()` som förut.
- `page.php` och `PageModules::describe()` använder `offerFor()`, så redigeraren och den publika sidan följer samma regel.

**Kontroll.** Renderat med WP-CLI: undersida med dragspel och nyheter ger bara h2/h3 och sidtiteln behåller h1; undersida med dragspel och hero ger h1 på heron; startsidan ger h1 på första modulrubriken. De publicerade sidorna i dev har alla exakt en h1.

**Att känna till.** Står en hero efter en annan modul med rubrik på en undersida kommer en h2 före sidans h1. Vill man undvika det helt får regeln skärpas till "bara en hero som står först".

### W3. Bannerlänken bryts inte — Åtgärdad

**Åtgärd.** `modules/banner/style.css`: `white-space: nowrap` är borttaget från `.module-banner__link`, så en lång länktext radbryts i stället för att ge horisontell scroll vid 320 px (1.4.10).

### W4. Nyhetskortens fokusram hänger på `:has()` — Åtgärdad

**Åtgärd.** `modules/news/style.css`: kortets fokusram använder `:focus-within` i stället för `:has(a:focus-visible)`, även i regeln för `forced-colors`. Titellänken är det enda fokuserbara i kortet, så resultatet är detsamma utan beroendet. Hover-effekten använder fortfarande `:has()`, men den är inte nödvändig för att kunna använda sidan.

### W5. Redigeraren: richtext-etiketten når inte redigeringsytan — Åtgärdad

**Åtgärd.** `src/js/editor/fields.js`: när TinyMCE startat får iframen fältets etikett som `title` och redigeringsytan samma text som `aria-label`.

**Kontroll.** I dragspelets redigerare heter båda ytorna "Innehåll" i stället för "Rich Text Area".

### W6. Redigeraren: spärrade moduler i katalogen nås inte med tangentbord — Åtgärdad

**Åtgärd.** `src/js/editor/index.js` och `src/scss/editor.scss`: knappen använder `aria-disabled` i stället för `disabled`, som resten av redigeraren, så "Finns redan på sidan" går att nå och läsa upp. Den grå texten är mörkare (`#636363`, 5,9:1 mot vitt).

## Säkerhet

### S1. Säkerhetsheaders saknas — Åtgärdad

**Problem.** nginx skickade inga säkerhetsheaders alls.

**Åtgärd.**
- Ny fil `docker/nginx/security-headers.conf`, kopierad till `/etc/nginx/snippets/` i `Dockerfile` och inkluderad i `site.conf.template` både i serverblocket och i PHP-blocket (nginx ärver inte `add_header` in i ett block som har en egen). Gäller alla svar, även statiska filer:
  - `X-Content-Type-Options: nosniff`
  - `X-Frame-Options: SAMEORIGIN`
  - `Referrer-Policy: strict-origin-when-cross-origin`
  - `Permissions-Policy` som stänger kamera, mikrofon, plats, betalning med flera
  - `Cross-Origin-Opener-Policy: same-origin`
  - `Strict-Transport-Security: max-age=31536000; includeSubDomains`, bara när besökaren kom över HTTPS (`map` i `nginx.conf` på `X-Forwarded-Proto`)
- Ny klass `app/Theme/Security.php` skickar `Content-Security-Policy` för sidor på framsidan. Den ligger i temat eftersom den måste känna till hashen för temats enda inline-skript; nginx sparar den med den cachade sidan.
  - Besökare: skript bara från den egna sajten, temats inline-skript via sha256-hash och WordPress `speculationrules`. Inget `unsafe-inline` för skript.
  - Inloggade: skript begränsas inte, eftersom mediabiblioteket, TinyMCE och Anpassaren kräver inline-skript och eval. Inramning, formulärmål, `<base>` och plugin-innehåll begränsas för alla.
  - `upgrade-insecure-requests` läggs till över HTTPS.
  - Filtret `kriswebb_content_security_policy` finns för att tillåta fler källor.
- `app/Theme/Palette.php`: inline-skriptet är konstanten `EARLY_SCRIPT`, som både skrivs ut och hashas. Ändras skriptet följer policyn med.
- WordPress emoji-skript och emoji-stilar är avstängda. Skriptet var inline och hade krävt ett undantag i policyn.

**Kontroll.** Alla headers syns med curl på sidor, 404 och statiska filer; HSTS och `upgrade-insecure-requests` bara med `X-Forwarded-Proto: https`. Hashen i policyn är densamma som en oberoende sha256 av skriptet i den serverade sidan. Efter ändringen finns bara två inline-skript kvar för besökare (temats och `speculationrules`). Inloggad i Chrome gav redigeraren inga CSP-överträdelser. Besökarpolicyn är inte körd i en webbläsare som utloggad.

**Att känna till.**
- `style-src` tillåter `unsafe-inline`. WordPress och modulerna skriver `<style>`-element, och kolumnmodulen sätter `--rows` i ett `style`-attribut. Testverktyg kan anmärka på det.
- Inbäddat innehåll från andra sajter (till exempel video i ett vanligt block) stoppas av policyn tills källan läggs till via filtret.
- `includeSubDomains` gäller underdomäner till sajtens värdnamn.
- Det som webperf.se i övrigt mäter och som ligger utanför det här repot är inte gjort: `security.txt` (innehållet är sajtägarens), TLS-version, HTTP/2 eller 3 och IPv6 i proxyn framför, samt e-post-DNS. Jag har inte stämt av listan mot webperf.se:s aktuella regler.

## Kodkvalitet och struktur

### K1. Inga tester — Öppen

Bara `tests/Feature/ExampleTest.php` finns. `Sanitize`, `Colors`/`Palette`, `PageModules::apply()`, `Modules::sanitizeBlocks()` och nu `Security::policy()` är säkerhetskritiska och lätta att testa.

### K2. Linten går inte ihop med koden — Åtgärdad

**Problem.** `composer lint` körde Pint med PER-preset och fällde varje temafil, eftersom temat var skrivet i WordPress-stil. Koden hade `phpcs:ignore`- och `eslint-disable`-kommentarer, men varken phpcs- eller eslint-konfiguration fanns.

**Beslut.** PER (PSR-stil) för all PHP i repot. WordPress formateringsregler är till för core och för kod som publiceras på wordpress.org; temat var redan PSR i strukturen (namnrymder, PSR-4, camelCase). Från WordPress-reglerna behålls det som hittar riktiga fel: escaping, nonce, SQL och textdomän. JavaScript behåller WordPress-stilen, eftersom redigeraren bygger på WordPress React-paket.

**Åtgärd.**
- `pint.json`: temat formateras nu av Pint. Tillagda regler tar bort mellanrum i hakparenteser och uppradade tilldelningar som blev kvar från WordPress-stilen. Genererade mappar (`languages`, `upgrade`, `uploads`, `node_modules`, `dist`) är undantagna, och den överblivna raden för `twentytwentyfive` är borttagen (temat finns varken i `composer.json` eller på disk).
- Alla PHP-filer i temat är omformaterade av Pint: fyra mellanslag, `[]`, inga mellanrum i parenteser. HTML-delen av mallarna är orörd och har kvar sina tabbar.
- Ny `phpcs.xml.dist`: kör bara `WordPress.Security`, `WordPress.WP.I18n` (textdomän `kriswebb`), `WordPress.DB.PreparedSQL*`, `WordPress.WP.GlobalVariablesOverride` och `WordPress.WP.EnqueuedResourceParameters` på temat. Modulernas `render.php` är undantagna från globals-regeln, eftersom deras variabler (`$title`, `$link`) är lokala i `Module::includeTemplate()`.
- `composer.json`: `wp-coding-standards/wpcs` 3.4.1 och `dealerdirect/phpcodesniffer-composer-installer` 1.2.1 som dev-beroenden, låsta till exakta versioner. `composer lint` kör `pint --test` och `phpcs`.
- Sex `phpcs:ignore`-kommentarer för regler som inte längre körs är borttagna. De som gäller escaping är kvar och har nu en funktion.
- Ny `eslint.config.mjs` i temat med `@wordpress/eslint-plugin` 28.1.0 (eslint 10.15.0, `wp-prettier` 3.9.6, typescript 6.0.3 som plugin-krav). `npm run lint` och `npm run lint:fix`. Kravet på en `@param`-rad per React-prop är avstängt.
- `src/js` är omformaterat av eslint/prettier (långa rader radbryts). Fyra fynd rättade för hand: två skuggade variabelnamn i `editor/index.js` och två oanvända `catch`-variabler i `preferences.js`.

**Kontroll.** `composer lint` och `npm run lint` går igenom utan anmärkningar. Renderad HTML för alla publicerade sidor och nyheter, 404, kategoriarkiv och sök, samt redigerarens data för varje sida, paletten och CSP:n, är byte för byte identiska före och efter PHP-omformateringen. Efter JavaScript-ändringarna skiljer en enda rad per sida: filnamnet på `main`-skriptet, som fick ny innehållshash när `catch`-variablerna togs bort. Den byggda `editor`-filen fick samma innehållshash som före.

**Kvar.** Ingen CI kör linten. Den körs för hand: `composer lint` i repots rot och `npm run lint` i temat.

### K3. `editor/index.js` är svår att underhålla — Öppen

Drygt 900 rader handskrivna `h()`-anrop i en fil, och `ModuleEditor` duplicerar `FormFooter`. Förslag: JSX via Vite och en fil per dialog.

### K4. Modul-routen begränsar inte posttyp — Åtgärdad

**Åtgärd.** `app/Editor/RestController.php`: behörighetskontrollen kräver nu också `SettingsController::editable()`, alltså sida eller nyhet, utöver `edit_post`.

### K5. `Colors::ensureContrast()` väljer riktning med fel tröskel — Åtgärdad

**Åtgärd.** `app/Theme/Colors.php`: färgen flyttas mot svart eller vitt beroende på vilken som ger högst kontrast mot den andra färgen, i stället för en fast gräns vid luminans 0,5. För de färgpar paletten använder i dag (nästan svart eller vit motfärg) blir resultatet detsamma.

### K6. Inaktuella kommentarer — Åtgärdad

**Åtgärd.** Rättade i `src/scss/_base.scss` (pekar på `app/Theme/Palette.php`), `modules/card/render.php` och `app/Fields/FieldType.php`.

### K7. Dragspelet skriver ut brödtext förbi `$render` — Öppen

Repeatern har ingen rendering av underfält, så `accordion/render.php` skriver ut panelens brödtext själv med `wp_kses_post()`. Värdet är redan sanerat, så det är en strukturfråga och ingen säkerhetslucka.

## Hittat under arbetet

- För inloggade redaktörer finns en dold andra h1 på sidan ("Infoga/redigera länk"), från länkdialogen som `wp_enqueue_editor()` skriver ut. Den är `display: none` och påverkar inte besökare.
- `wp-login.php` får `X-Frame-Options` två gånger (WordPress skickar sin egen). Ofarligt.
