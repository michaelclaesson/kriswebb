# Kriswebb — nästa steg

Överlämning till nästa session. Läs först `docs/ARKITEKTUR.md` (principer) och `README.md` (hur man kör).

## Läget just nu

- Bedrock-projekt i `~/Sites/kriswebb-bedrock`, pushat till `github.com/michaelclaesson/kriswebb` (privat), gren `main`, första commit `7ee65cd`.
- Allt är versionslåst (WordPress 7.1.4, PHP 8.5.12, nginx 1.30.6, MariaDB 12.3.3, Node 26.13.1, Composer 2.9.8).
- Dev: `make dev` → http://localhost:8080 (admin/admin). Prod: `make prod-env && make prod`.
- Temat `web/app/themes/kriswebb` har: modulkärna, fältsystem, hero-modul och redigering på framsidan (se nedan), header (logotyp, huvudmeny, kontomeny med avatar, visningsinställningar som ikonknapp), sidfot (två textkolumner, länkmeny, copyright, allt avstängbart genom att tömma fälten i Anpassaren), varumärkesfärger (primär/sekundär) med härledda färger för ljust, mörkt och högkontrast, Vite + SCSS med manifest, startsida och nyhetssida (skapas av setup).
- Den gamla sajten i `~/Sites/kriswebb` och temat `kriswebb-v1` där är referens och ska inte ändras.

## Arbetsregler (från användaren)

- All kod, alla kommentarer och alla översättningsbara strängar på engelska. Svenska bara i `languages/sv_SE.po` (+ `.mo` med `msgfmt`).
- Standardtexter ska vara helt neutrala, inget om Alingsås eller någon annan organisation.
- WCAG är ett krav (offentlig sektor). Inget får bara fungera med hover. Kontrast kontrolleras för alla fyra färglägen.
- Senaste stabila/LTS-versioner, låsta till exakta versioner.
- Committa och pusha bara när användaren ber om det.
- Pages och texter som setup skapar är webbplatsinnehåll och får vara svenska, med env-variabler för att åsidosätta.

## Klart: modulkärnan och hero-modulen

Modellen "fast skal + dynamiska moduler" är bevisad med en första modul. Inget är committat.

### Så är det byggt

PHP-klasser ligger i temats `app/` (PSR-4, `Kriswebb\` → `app/`, liten autoloader i `functions.php`, inget Composer-beroende i temat). `src/` är fortsatt bara SCSS/JS.

```
app/Fields/FieldType.php        basklass: name, attributeType, emptyValue, sanitize, render
app/Fields/{Text,RichText,Link,Image,Repeater}Field.php
app/Fields/FieldTypes.php       register (filter kriswebb_field_types), normalize, sanitizeValues, render
app/Fields/Sanitize.php         text, url, richText
app/Modules/Module.php          en modul, byggd ur sin mapp; allt gemensamt ligger här
app/Modules/Modules.php         hittar moduler, registrerar block, sanerar vid spara, katalog
app/Modules/PageHeading.php     vilken modulrubrik som blir sidans h1
modules/hero/                   module.json, render.php, style.css
```

- **En modul är data + mall**, ingen egen klass. Allt som måste finnas (av/på, låst, sanering, omslutande `div.module.module-<namn>`, CSS-laddning, katalogdata) kommer från `Module`. Behöver en modul egen logik (t.ex. hämta inlägg) är tanken att den får en valfri klass i sin mapp som ärver `Module`. Det är inte byggt än.
- **Block:** `kriswebb/<mappnamn>`, attribut `enabled` + ett attribut per fält. Standardvärden sparas inte i innehållet (`<!-- wp:kriswebb/hero /-->` ger standardtexterna, översatta via `.po`).
- **`render.php`** får `$fields` (sanerade värden), `$render( 'fält', $args )` (säker HTML för ett fält) och `$module`.
- **Sanering:** vid varje spara (`wp_insert_post_data`, alltså även Gutenberg, REST och WP-CLI) och en gång till vid utskrift. Okända attribut tas bort.
- **Släckta moduler** stoppas i `pre_render_block`: ingen markup, ingen CSS. Modulens CSS läggs inline i `<head>` bara på sidor där den visas.
- **Rubriknivå:** `front-page.php` anropar `PageHeading::offer()`; första modulrubriken blir `h1`, övriga `h2`. Finns ingen modulrubrik skrivs den dolda `h1`:an ut som förut.
- **Katalogen** för "Lägg till modul" finns som data: `Kriswebb\Modules\Modules::catalog()`.
- **Ny färgtoken** `--color-primary-border-on-secondary` (knappkant på sekundär yta, används av hero).
- Setup lägger hero-modulen på startsidan när den skapas.

### Svar på de öppna frågorna (verifierat i WordPress 7.1.4)

- **`wp_kses`:** blockens JSON-attribut överlever, men `&` blir `&amp;` i text och URL:er för användare utan `unfiltered_html`. `Sanitize::text()`/`url()` avkodar först, så lagrat värde blir detsamma oavsett vem som sparar.
- **Gutenberg utan egen `edit`:** `autoRegister` ger serverrenderad förhandsvisning som inte går att klicka i. Kärnan ger dock automatiskt sidopanelskontroller för alla attribut av typen sträng/tal/boolean. `Modules::limitEditorControls()` tar bort dem för allt utom `enabled` ("Visa på sidan"). Ingen blocklåsning behövs.
- **`@wordpress/components` och mediaväljaren på framsidan:** fungerar för inloggade (`wp_enqueue_media()` + `wp-components`; `TextControl`, `ToggleControl`, `Button` renderas och `wp.media()` öppnas). Testat med ett tillfälligt skript som är borttaget.

### Verifierat

- Startsidan i webbläsare (desktop), med och utan bild, i alla fyra färglägen. Uppmätt kontrast i hero: text och länkar minst 12,8:1, knapptext minst 4,75:1 (7,1:1 i högkontrast), knappkant mot ytan minst 3,2:1.
- Fientliga värden (script-taggar, `javascript:`-länk, okända attribut) saneras vid spara.
- Förhandsvisning och av/på i Gutenberg.

### Inte gjort / inte testat

- Smal skärm (mobil) är inte kontrollerad visuellt; layouten är en kolumn som standard.
- `forced-colors` (Windows högkontrast) är inte testat.
- `locked` hindrar släckning (och borttagning i frontend-editorn) men inte att blocket tas bort i Gutenberg. Görs med första låsta modulen (Status).
- `repeater` är sanerad men inte använd av någon modul än.
- Inga automatiska tester.

## Klart: redigering på framsidan

Inloggade redaktörer ser en liten flytande knapp ("dockan") nere till höger på alla publika sidor. Den ersätter WordPress topprad, som är avstängd på framsidan (`show_admin_bar`). Menyn (⋯) har genvägarna Redigera den här sidan i adminpanelen, Skriv en nyhet, Anpassa utseendet och Till adminpanelen, efter behörighet. På startsidan har dockan också "Redigera sidan". Anonyma besökare får inget av detta (ingen markup, inga skript), så den cachade sidan är densamma för alla.

Redigeringsgränssnittet använder sidans egna färgtokens (ljust i ljust läge, mörkt i mörkt, följer högkontrast), rundade knappar och egna linjeikoner. Bara dialogerna (slide-out, katalog, bekräftelse) är WordPress-komponenter.

- **Redigeringsläge:** varje modul får en rad med namn, Redigera och ikonknappar för Flytta upp/ned, Dölj/Visa, Duplicera och Ta bort (namn i `aria-label` och i tooltip vid hover och tangentbordsfokus, inget dra-och-släpp). "Lägg till modul här" finns mellan modulerna och "Lägg till modul" i dockan. Dolda moduler visas tonade med etiketten "Dold på sidan".
- **Slide-out** med modulens fält, byggd med `@wordpress/components`. Rik text använder WordPress inbyggda TinyMCE (fet, kursiv, listor, länk), bild använder mediabiblioteket. Osparade ändringar kräver bekräftelse innan rutan stängs.
- **Katalogen** byggs ur `module.json` via `Modules::catalog()`. En ny modul infogas med standardinnehåll och dess redigerare öppnas.
- **Varje ändring är ett anrop** till `POST /kriswebb/v1/pages/<id>/modules` (`{ version, op }`). Servern kontrollerar nonce, behörighet (`edit_post`) och version (409 om någon annan sparat emellan), sanerar enligt schemat, sparar (ger en WordPress-revision), tömmer hela sidcachen och svarar med modulerna omrenderade genom samma `render.php`.
- **Sidor och nyheter i frontend-editorn (klart, testat i webbläsare):** dockmenyn har "Skapa sida", "Skriv en nyhet" och "Inställningar". Ny sida = rubrik + text, ny nyhet = rubrik + ingress (`post_excerpt`) + text + kategorier. Texten sparas som en `kriswebb/richtext`-modul (`app/Editor/NewContent.php`); inga core-block. Efter skapande öppnas den nya sidan direkt i redigeringsläge (`#kriswebb-edit`). Inställningar (rubrik, ingress, utkast/publicerad, papperskorg) via `SettingsController`; startsidan och nyhetssidan kan inte avpubliceras eller tas bort. Editorn laddas på alla framsidor för behöriga, och redigeringsläget på alla sidor och nyheter (`page.php` och `single.php` har nu `.modules`). Rik text-modulen har rubriker H2–H4 och citat (fältet `"variant": "full"`; grundvarianten har det inte). Sidor är platta tills vidare (ingen förälder-väljare).
- **Inte testat:** mobil, tangentbord/skärmläsare i de nya dialogerna, rubrikväljaren i TinyMCE med skärmläsare, inklistring från Word, författarroll (ska bara kunna spara utkast), Gutenberg-fallet för äldre nyheter (ska inte finnas).
- **Gutenberg redigerar fortfarande inte fälten.** Beslut om backend-redigering tas senare.

```
app/Editor/Dock.php             dockan och genvägarna, stänger av topplisten på framsidan
app/Editor/Editor.php           laddar editorn för behöriga, skickar texter (översätts i .po)
app/Editor/RestController.php   GET/POST /kriswebb/v1/pages/<id>/modules
app/Editor/PageModules.php      läser, ändrar och sparar sidans block
src/js/editor/index.js          redigeringsläge, slide-out, katalog
src/js/editor/fields.js         en kontroll per fälttyp (motsvarar app/Fields/*.php)
src/js/editor/icons.js          linjeikoner
src/scss/editor.scss            dockans och editorns utseende (sidans färgtokens)
```

En ny fälttyp behöver alltså två delar: en klass i `app/Fields/` och en kontroll i `fields.js`.

### Verifierat i webbläsare och mot API:et

- Ändra och spara (text, rik text, länk, bild från mediabiblioteket), flytta, dölja/visa, duplicera, ta bort, lägga till, avbryta med osparade ändringar, avsluta redigeringsläget.
- Fokus flyttas till rätt knapp efter varje åtgärd.
- Konflikt (föråldrad version) ger ett meddelande med "Läs in igen".
- Anonym: 401. Prenumerant: 403. Ogiltiga och fientliga ändringar avvisas eller saneras.
- Dockan och redigeringsläget i ljust och mörkt läge.

### Inte gjort / inte testat

- Smal skärm (mobil), både publik sida och editor.
- Manuell tangentbordsgenomgång och skärmläsare. Fokuslogiken är testad med skript, inte för hand.
- Länkdialogen i textredigeraren (TinyMCE) inuti slide-outen.
- Editorn finns bara på startsidan (`Editor::editablePageId()`).
- Text och block som inte är moduler går att flytta men redigeras i blockredigeraren.
- Ingen förhandsvisning medan man skriver; sidan uppdateras när man sparar.
- Slide-outen är alltid ljus (WordPress komponenter), även i mörkt läge.
- Fallgrop: WordPress komponent-CSS sätter `position: relative` på allt med `role="region"`. Dockan är därför ett `<aside>`.

## Klart: designgenomgång

- **En gemensam vänsterkant:** logotyp, modulinnehåll, text och sidfot börjar på samma linje (`--frame` 80rem, textbredd `--measure` 44rem). Tidigare var texten centrerad medan sidhuvudet inte var det.
- **Typografi:** systemtypsnitt behålls (ingen nedladdning, fungerar när allt annat är nere). Brödtext 17px, tunga och täta rubriker i skala 1,25.
- **Den tjocka linjen** ovanför sidans huvudrubrik är det enda återkommande grafiska elementet (hero och `.page-title`).
- **Sidfoten** är vänsterställd på samma linje.
- **Nyhetslistan:** datum före rubrik (även i markupen), rader med linjer emellan. Inte kontrollerad visuellt, det finns inga inlägg i dev-databasen.

## Nästa steg (i den här ordningen)

1. **Moduler Nyheter och Kolumner:** byggda, se `docs/MODULER-NYHETER-OCH-KOLUMNER.md` (status och vad som inte är testat).
1-layout. **Layout per modul (klart, ej committat):** en "Layout"-knapp per modul i redigeringsläget (panel vid hover, fokus eller klick, Escape stänger) med Luft ovanför/under och Bredd (Fullbredd/Normal/Smal). Alla moduler har luft under som standard och inte ovanför (vanlig `margin` utanför modulen, inget eget `padding-block` i modulerna, så inget dubblas). Hero och banner behåller sin inre padding mot bakgrunden. Bredd lagras som blockattributet `width` (inget lagras för normal), CSS-variabeln `--module-max` styr innerbredden, smal = `--frame-narrow` (48rem). `module.json` kan begränsa bredderna med `"widths"` (Kolumner: bara normal och fullbredd). Bildmodulens eget breddfält är borttaget (gammalt `full` blir fullbredd). Inte testat: mobil, mörkt läge/högkontrast, hero och nyheter i full/smal bredd.
1a. **Accordion (dragspel):** byggd (`modules/accordion`, `<details>`, repeater med titel + rik text, läge "flera samtidigt"/"en i taget" via `name`). Testad i ljust läge och mot saneringen. Inte testad: mörkt/högkontrast, mobil, editorn (repeater med rik text i slide-outen), `forced-colors`.
1b. **Fler moduler:** Status (låst, kritisk), "Vad händer just nu" (senaste inlägg under kris), Kontaktkort. Låsning mot borttagning i Gutenberg görs med Status. Moduler med egen logik får en valfri klass som ärver `Module`.
2. **Förinställda lägen** (Ingen kris / Pågående störning / Avslutad) som sätter av/på och ordning med ett klick, samt "återställ till standard".
3. **Mobil och tillgänglighet:** kontrollera smal skärm, gå igenom editorn med tangentbord och skärmläsare, testa `forced-colors`.
4. **Skalet i samma editor:** sidfotens texter redigeras fortfarande i Anpassaren.
5. **Beslut:** ska fälten även kunna redigeras i Gutenberg (en knapp på blocket som öppnar samma ruta)?
6. **CI (GitHub Actions):** `phpcs`, temabygge, Docker-bygge.
7. **Automatiska tillgänglighetstester** (axe eller pa11y) mot de fyra färglägena.

## Idéer och beslut att ta senare

- **Statisk ögonblicksbild:** HTML-export vid varje spara på separat hosting så att sajten lever även om WordPress/databasen är nere. Störst robusthetsvinst för en kriswebb, men ett eget beslut.
- **HMR** med Vite dev-server (i dag `vite build --watch` + manuell omladdning).
- **Redis:** inte nödvändigt för sidcachen (nginx FastCGI-cache med filborttagning räcker). Kan bli aktuellt som objektcache om databasen blir flaskhals.
- **Visningsinställningar:** ligger som ikonknapp i headern. Alternativ: knapp i sidfoten som öppnar samma ruta uppåt.
- **Fritext i sidfoten:** redigeras i vanlig textruta i Anpassaren tills frontend-redigeringen finns.
- Flera sidor/avdelningar kommer senare; temat har redan stöd för huvudmeny (kan även peka på ankare på en one-page-layout).

## Kända detaljer

- Setup (`docker/php/setup.sh`) är idempotent och körs vid varje `up`. Den skapar startsida, nyhetssida och sidfotsmeny med platshållarsidor (tillgänglighetsredogörelse, integritetspolicy) bara första gången.
- Prod-imagen bakar in svensk kärnöversättning vid bygget (hämtas för den låsta WordPress-versionen). Finns ingen för en ny version misslyckas bygget medvetet.
- TLS terminerar utanför stacken; proxyn ska skicka `X-Forwarded-Proto`. Cachenyckeln tar hänsyn till det.
- Cachen gäller bara anonyma GET-anrop utan query-sträng; inloggade, admin, REST och cron går alltid förbi cachen.
