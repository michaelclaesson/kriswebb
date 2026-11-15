# Planering: modulerna Nyheter och Kolumner

Status: **byggt och testat i dev (inget committat).** Avvikelser från planen:
- Nya fälttyper: `select` (statiska alternativ eller namngiven källa, t.ex. `"options": "categories"`) och `textarea`. Repeater-fält har `rowLabel`/`addLabel` för egna etiketter. Nästlade repeaters fungerade utan ändring i sanering och editor.
- Kolumner: kortets text är `textarea` (ren text), inte rik text. Subgrid används, med enklare reserv utan subgrid.
- Nyheter: `count` är en `select` (1–12). Länk till arkivet faller tillbaka på nyhetssidan om bara länktexten är ifylld. Ingressen visas på enkelsidan (`single.php`) och kategorier som text i `loop.php`. Cache töms vid publicering/ändring/borttagning av inlägg och vid kategoriändring (`Theme\Cache`).
- Skapa nyhet: `app/Editor/PostContent.php` (HTML → block, identisk format som Gutenberg, kontrollerad med round-trip), `app/Editor/NewsController.php` (`POST /kriswebb/v1/news`), `NewsEditor` i `src/js/editor/index.js`. Knappen finns på nyhetsmodulens rad i redigeringsläget. Användare utan `publish_posts` får alltid utkast.
- Inte testat: smal skärm, tangentbordsgenomgång av nya rutan, `forced-colors`, behörighetsfall via riktiga REST-anrop (bara controllern anropad direkt), dark mode-kontrast för nyhetsmodulen.

Ursprunglig planering (för referens): skriven före implementation. Läs först `ARKITEKTUR.md` och avsnittet "Klart: modulkärnan och hero-modulen" i `NASTA-STEG.md`. Befintliga moduler: `hero` och `banner`. Fältsystemet har `text`, `select`, `richtext`, `link`, `image`, `repeater`.

## Arbetsregler som gäller (oförändrade)

- Kod, kommentarer och översättningsbara strängar på engelska. Svenska bara i `languages/sv_SE.po` (kompilera `.mo` med `msgfmt`).
- Standardtexter helt neutrala.
- WCAG är ett krav: inget får bara fungera med hover, kontrast i alla fyra färglägen, fungerande med tangentbord.
- Committa och pusha bara när användaren ber om det.

---

## Modul 1: Nyheter (`modules/news`)

### Vad den gör

Visar de senaste nyheterna (inlägg) som en lista på startsidan: rubrik, datum, kategori(er), **ingress** och länk till hela nyheten. Valfri knapp till nyhetsarkivet. Man kan skapa en nyhet direkt från modulens vy i redigeringsläget.

### Fält (module.json)

| Fält | Typ | Anmärkning |
|---|---|---|
| `heading` | text | Valfri rubrik över listan (blir h2/h1 via `PageHeading`). |
| `count` | `number` (ny fälttyp) eller `select` 1–12 | Antal nyheter. Standard 3. Min 1, max 12. `select` räcker och kräver ingen ny typ. |
| `category` | `select` med termer, eller tom = alla | Filtrera på kategori. Alternativen byggs av kategorierna när katalogen/editorn laddas (dynamiska alternativ, se nedan). Valfritt. |
| `showCategories` | `select` ja/nej | Visa kategorietiketter på varje nyhet. Standard ja. |
| `archiveLink` | link | Knapp till hela arkivet. Förifylld URL = nyhetssidan (`get_permalink( get_option( 'page_for_posts' ) )`). Visas bara om text och adress finns, som övriga länkfält. |

Modulen är `multiple: true` (t.ex. en per kategori, "Vatten och avlopp" och "Trafik").

### Ingress (viktigt)

- Ingressen är **inläggets utdrag (`post_excerpt`)**. Det är den som visas i modulen. Saknas den visas inget utdrag (ingen automatisk avklippning av brödtexten, så att redaktören alltid vet vad som syns).
- Ingressen redigeras i vyn "Skapa nyhet" och i den vanliga blockredigeraren (utdragsfältet i dokumentpanelen, som redan finns).
- Enkelsidan (`single.php`) ska visa ingressen under rubriken (annars ser man den aldrig på själva nyheten). Enkel textstil, sanerad med `wp_kses` med samma tillåtna taggar som `Sanitize::richText` eller ren text. **Beslut vid bygget:** ren text (`textarea`), det är enklast och det är vad WordPress utdrag är.

### Markup och data

- `render.php` kör en `WP_Query` (`post_type=post`, `posts_per_page=count`, `ignore_sticky_posts=true`, `no_found_rows=true`, ev. `cat=`), ordning nyast först.
- Varje nyhet är ett `<article>` i en `<ul>`/`<li>` (lista, så skärmläsare får "lista med N objekt"). Rubriken är en länk (`h3` under modulens `h2`; om modulen saknar rubrik: `h2`, samma tänk som `PageHeading`). Datum i `<time datetime>`. Kategorier som text i en lista, inte bara färg.
- Länktext "Läs hela nyheten" i varje rad **skulle upprepas**: i stället är rubriken länken, och en visuellt dold text används inte upprepat. Ingen "Läs mer"-länk utan unik text (WCAG 2.4.4).
- Tom lista: modulen skriver ingenting för besökare. För redaktörer i redigeringsläget visas en tydlig tom-ruta ("Inga nyheter ännu") med knappen Skapa nyhet.

### Cache och aktualitet

Sidcachen töms redan vid varje modulspar. **Det måste även ske när ett inlägg publiceras, ändras eller tas bort** (hooks `transition_post_status`, `save_post_post`, `deleted_post`, `set_object_terms`), annars visar startsidan gammal nyhetslista. Se hur `RestController` tömmer cachen och återanvänd samma funktion. Detta är en förutsättning för att modulen duger i en kris.

### Skapa nyhet från modulen

Ska fungera i redigeringsläget (dockan) men **den vanliga vägen via adminpanelen finns kvar** (den "hovern" som finns i dag: "Skriv en nyhet" i dockans meny, ska vara kvar).

- I modulens verktygsrad i redigeringsläget: knappen **Skapa nyhet** → slide-out (samma `@wordpress/components`-ruta som modulredigeringen) med fälten:
  - Rubrik (obligatoriskt)
  - Ingress (utdrag, textarea)
  - Brödtext (rik text: samma TinyMCE som `richtext`-fältet)
  - Kategori (checkboxar eller select, befintliga kategorier)
  - Status: Publicera nu (standard) eller Spara som utkast
- **Innehållet måste bli exakt samma som när man skriver i blockredigeraren.** Slutsats: brödtexten sparas som **block** i `post_content`, inte som rå HTML. Rik text (`<p>…</p>`) omsluts per stycke i `<!-- wp:paragraph -->…<!-- /wp:paragraph -->`, listor i `wp:list`/`wp:list-item`, så att inlägget öppnas i Gutenberg utan "konvertera till block". Lägg omvandlingen i en liten klass (`app/Editor/PostContent.php`) som tar den sanerade HTML:en från `Sanitize::richText` och ger blockmarkup. Testa att resultatet är identiskt med vad Gutenberg sparar för samma text (jämför `serialize_blocks` av ett paragraph-block).
- Ny REST-rutt: `POST /kriswebb/v1/news` (nonce, `current_user_can( 'publish_posts' )`, annars bara utkast om användaren bara har `edit_posts`). Allt saneras på servern: rubrik `sanitize_text_field`, ingress `sanitize_textarea_field`, brödtext genom `Sanitize::richText`, kategori-id valideras mot existerande termer. Svarar med nyhetens id, adress och omrenderad modul.
- Efter sparning: modulen renderas om i sidan, fokus går till den nya nyhetens rubrik, `wp.a11y.speak` meddelar "Nyheten publicerades". Länk "Redigera i adminpanelen" visas i bekräftelsen.
- Redigera befintlig nyhet: **inte i första versionen.** Varje nyhet i listan får i redigeringsläget en länk "Redigera" som går till blockredigeraren (`get_edit_post_link`).

### Dynamiska alternativ (liten kärnändring)

`select` har i dag statiska `options` ur `module.json`. Kategorifiltret behöver alternativ från databasen. Förslag: `"options": "categories"` (en namngiven källa) som `SelectField` löser via ett filter `kriswebb_select_sources`, och som editorn får färdigt uppslaget i `field.options`. Sanering kontrollerar mot den lösta listan. Alternativt `category` som `number`/`select` med kategori-id sanerat med `term_exists`. **Beslut vid bygget**, men servern ska alltid validera.

### Kategorier

- Använd WordPress inbyggda kategorier (`category`), inga egna taxonomier. Setup lägger inga kategorier; redaktören skapar "Vatten och avlopp" osv. under Inlägg → Kategorier.
- Kategorietiketten visas även på enkelsidan och i `template-parts/loop.php` (nyhetssidan), så att det blir likadant överallt. Kategorin kan länka till kategoriarkivet **bara om** `category.php`/`archive.php` finns och är stylad; annars ren text. Kontrollera `index.php` fallback först.

### Tillgänglighet

- Lista med korrekt semantik, rubriknivåer utan hopp, unika länktexter.
- Kategori syns som text, inte färg.
- Fokusordning i slide-outen: rubrik först, fokus tillbaka till knappen "Skapa nyhet" vid avbryt, till den nya nyheten vid spara. Osparade ändringar kräver bekräftelse (som i dag).
- Kontrastkontroll av datum/kategoritext i alla fyra lägen (använd `--color-muted`, som redan är dimensionerad).

---

## Modul 2: Kolumner (`modules/columns`)

### Vad den gör

Ett kolumnfält med **2 eller 3 kolumner** som faller ner till en kolumn på smal skärm. I varje kolumn lägger man valfritt antal **kort** (titel, text, valfri länk). Korten ska vara **lika höga per rad**.

### Datamodell: nästlade repeaters

Det här är den stora skillnaden mot hero/banner. Fältsystemet har `repeater`, men en repeater i en repeater är inte provad.

```
columns: select  ("2" | "3"), standard "3"
items:   repeater  (kolumner)
  cards: repeater  (kort i kolumnen)
    title: text
    text:  richtext   (eller textarea; beslut vid bygget, se nedan)
    link:  link
```

Alternativ som är enklare men sämre: en platt lista med kort där varje kort har ett fält "Kolumn" (1–3). Då behövs ingen nästling, men redaktören ser inte kolumnerna. **Rekommendation: nästlade repeaters**, eftersom användaren vill "lägga in valfritt antal i varje kolumn".

Att göra i fältkärnan (båda hållen):
- `RepeaterField::sanitize`/`normalize` ska klara repeater inuti repeater (rekursion; kontrollera att `FieldTypes::normalize` redan rekurserar på `fields`, det gör den, men `RepeaterField::sanitize` behöver verifieras) med djupgräns (max 2 nivåer) och max antal (t.ex. 12 kort per kolumn, 3 kolumner).
- `fields.js` `RepeaterField` anropar redan `FieldControl` rekursivt för underfält, så nästling bör fungera, men radnamn/fokus/`aria-label` ("Kort 2 i kolumn 1") och unika `id` per nivå måste kontrolleras.
- Antalet synliga kolumner följer `columns`: finns fler kolumndata än `columns` visas de sista kolumnerna **inte** tyst. Lösning: kolumnerna renderas i ordning och de som överstiger `columns` fördelas inte om, men editorn visar en varning ("Kolumn 3 visas inte med två kolumner"). Enklast: redaktören ser alltid så många kolumnrader som valet anger (rader över antalet kan döljas i editorn men finns kvar i data tills de töms).
- Rik text i kort: TinyMCE-instanser inuti slide-outen ×många är tungt. **Förslag:** kortets text är `textarea` (ren text, radbrytningar blir stycken) i första versionen. Beslut vid bygget; byt till `richtext` om TinyMCE klarar flera instanser (id per instans finns redan).

### Layout (CSS)

- `.module-columns__grid`: CSS grid. Smal skärm: en kolumn. Från `56em`: `grid-template-columns: repeat(var(--cols), minmax(0, 1fr))`, `--cols` satt av `columns`-valet via modifierklass (`--2`, `--3`), inte inline-style.
- **Lika höga kort per rad:** varje kolumn är en `ul`/`div` i gridet, och korten inuti staplas. Lika höga *kort per rad* kräver att korten i samma rad delar radhöjd. Två sätt:
  1. **Subgrid:** gridet har rader, varje kolumn är `display: grid; grid-row: span N; grid-template-rows: subgrid`. Kräver att antalet rader = max antal kort i någon kolumn (sätts som CSS-variabel `--rows` av `render.php`). Då blir kort nummer 1 i alla kolumner lika höga, nummer 2 lika höga osv. Stöds av alla aktuella webbläsare.
  2. **Platt grid:** rendera korten som ett enda platt grid i radordning (kort 1 i kol 1, kol 2, kol 3, sedan kort 2 …) så att `align-items: stretch` ger lika höga rader. Men då hamnar läsordningen fel för skärmläsare (rad för rad i stället för kolumn för kolumn) och kolumner med olika många kort får tomma celler.
  - **Rekommendation: subgrid** (korrekt DOM-ordning kolumn för kolumn, lika höga rader). Reservläge utan subgrid: kolumnerna blir flex-kolumner, korten får `flex: 1` så den sista i varje kolumn fyller höjden (inte exakt, men aldrig trasigt).
  - På smal skärm (en kolumn) släpps subgrid: alla kort staplas i DOM-ordning, kolumn 1 först, sedan 2 och 3.
- Länken i kortet ligger sist och trycks ned med `margin-top: auto` så att länkarna linjerar i samma rad.
- Kortet har kant (`--color-border`), ingen enbart-skugga, så det syns i högkontrast och `forced-colors`.

### Markup och tillgänglighet

- Modulen har valfri rubrik (`heading`, h2). Varje kort har sin titel som `h3` (eller `h2` om modulen saknar rubrik). Kolumner är **inte** egna landmärken och ingen `role="region"`.
- Kortlänk: ren länk med synlig text från fältet. Ingen hel-kort-klickbarhet med överlagrad länk i första versionen (det krånglar för fokus och textmarkering). Länktext ska vara unik/beskrivande; hjälptexten i fältet säger det.
- Kontrast: kort på sidans bakgrund använder `--color-text`/`--color-border`, vilket redan är dimensionerat för de fyra lägena.

### Tomma delar

- Kort utan titel och text utelämnas. Tom kolumn utelämnas (men tar plats så att övriga inte flyttar sig? **Beslut:** tom kolumn tas bort ur gridet och övriga kolumner delar utrymmet via `repeat(auto-fit…)` är *inte* önskvärt, eftersom antalet kolumner är redaktörens val. Behåll rutnätet och låt tomma kolumner stå tomma).
- Ingen kolumn har innehåll: modulen skriver ingenting.

---

## Ordning och arbete (uppskattad omfattning)

1. **Fältkärnan:** dynamiska `select`-källor (`categories`), sanering av nästlade repeaters med djupgräns, verifiera `fields.js`-nästling. Liten, men gör resten möjligt.
2. **Kolumner** först (ren modul, ingen ny backend utöver nästlade repeaters): `module.json`, `render.php`, `style.css`, översättningar, test i alla fyra färglägen och med olika antal kort i kolumnerna.
3. **Nyheter, läsdelen:** modul, `WP_Query`, markup, cacherensning vid inläggsändring, ingress på enkelsidan, kategorietikett i `loop.php` och på enkelsidan.
4. **Nyheter, "Skapa nyhet":** `PostContent` (HTML → block), REST-rutten, slide-outen, fokus och meddelanden.
5. **Genomgång:** smal skärm, tangentbord, `forced-colors`, katalogen "Lägg till modul", uppdatera `NASTA-STEG.md` och README.

## Verifiering (vad som ska kontrolleras när det är byggt)

- Nyheter: nyhet skapad från modulen öppnas i Gutenberg utan varning; `post_content` är identisk med vad Gutenberg sparar för samma text; startsidan visar den direkt (cache tömd); utkast syns inte för besökare; fientliga värden (script i rubrik/ingress, ogiltigt kategori-id, användare utan `publish_posts`) saneras eller avvisas; anonym får 401, prenumerant 403.
- Kolumner: 2 och 3 kolumner, olika antal kort per kolumn, lika höga kort per rad, ordning vid en kolumn, redigering och omflyttning av kort via tangentbord, fokus efter varje åtgärd.
- Båda: fyra färglägen, smal skärm, ingenting kräver hover.

## Öppna frågor till användaren (kan lösas med rimlig standard om de inte besvaras)

1. Ska nyhetslistan visa en liten bild (utvald bild) per nyhet? Antagande: **nej** i första versionen.
2. Ska kort i kolumnmodulen kunna ha bild eller ikon? Antagande: **nej**, bara titel, text och länk.
3. Ska man kunna **redigera** en befintlig nyhet i slide-outen, eller räcker länk till blockredigeraren? Antagande: länk.
4. Ska ingressen vara obligatorisk när man skapar en nyhet? Antagande: **ja, rekommenderas men inte krav**; tom ingress ger en nyhet utan utdrag i listan.

---

## Ytor med regler: kolumner med kort (byggt, ej committat)

Kolumnmodulens innehåll redigeras inte längre i modulens egen ruta. Kolumnerna är ytor på sidan i redigeringsläget, där man lägger till, flyttar, döljer, duplicerar och tar bort kort direkt. Rutan för Kolumner har bara rubrik och antal kolumner.

### Så är det byggt

- **Moduler kan innehålla moduler.** Innehållet är ett vanligt blockträd: `kriswebb/columns` → `kriswebb/column` → `kriswebb/card`. Barnen sparas som innerblock i `post_content`.
- **Nya nycklar i `module.json`:**
  - `accepts`: vilka moduler som får läggas in i modulen (`column` accepterar `["card"]`). Det är ytans regler. Fler moduler senare = lägg namnet i listan.
  - `defaults`: moduler som en ny instans börjar med (en ny kolumn får ett kort).
  - `slots`: `{ "module": "column", "countField": "count" }`. Antalet ytor styrs av ett fält. Sänks antalet flyttas korten från borttagna kolumner till sista kolumnen som blir kvar (inget raderas). Höjs det läggs tomma kolumner till.
  - `internal`: del av en annan modul, läggs aldrig till på egen hand och kan inte flyttas, tas bort eller ändras separat (kolumnen).
  - `standalone`: false = får inte läggas direkt på sidan (kortet). Katalogen "Lägg till modul" visar bara fristående moduler.
  - `element`: omslutande tagg (`li` för kort, `ul` för kolumn) så att listsemantiken blir rätt.
- **Rendering:** mallen får `$block` (WP_Block med `inner_blocks`) och `$children()` (renderade barn). `Modules\Context` skickar ner värden till barnen (kortens rubriknivå följer modulrubriken).
- **Sidans API:** `index` ersätts av `path`, en lista index genom trädet (`[0,1,2]` = modul 0, kolumn 1, kort 2). `add` har `parent` (sökväg till ytan, `[]` för sidan) och `position`. Servern kontrollerar `accepts`/`standalone`, så fel sorts modul avvisas även om klienten försöker.
- **Spara:** `Modules::sanitizeBlocks` normaliserar barnen (bara tillåtna moduler, rätt antal ytor), oavsett om sparet kommer från frontend-editorn, Gutenberg, REST eller WP-CLI.
- **Redigeringsläget:** `SlotBox` visar varje yta med samma "Lägg till … här"-kontroll som mellan moduler på sidan: alltid synlig och nåbar med tangentbord och touch, hover/fokus tänder bara platsen där modulen hamnar. Accepterar ytan bara en sorts modul läggs den till direkt ("Lägg till kort här"), annars öppnas katalogen med bara de tillåtna.
- **Layout:** tomma kolumner behåller sin plats i rutnätet (ett dolt tomt fält), så övriga kort inte hoppar åt sidan.

### Känd begränsning (viktig)

**Gutenberg kan inte redigera innehåll i behållare.** Modulblocken är dynamiska utan egen `edit`, så om någon öppnar en sida med Kolumner i blockredigeraren och sparar där tappas korten (inre block överlever inte ett spar utan `InnerBlocks`). Redigera sidor med Kolumner i frontend-editorn. Åtgärd när beslutet om backend-redigering tas (`NASTA-STEG.md`, punkt 5): antingen en `edit` med `InnerBlocks` och `allowedBlocks` från `accepts`, eller att blockredigeraren stängs av för modulsidor.

### Inte testat

Smal skärm (redigeraren och den publika sidan), tangentbordsgenomgång av ytorna, skärmläsare, `forced-colors`, mörkt läge. Flytta kort mellan kolumner är inte byggt (bara upp/ned i samma kolumn).

### Bildmodul och radhöjd (byggt, ej committat)

- **Bild** (`modules/image`): bild (med alt-text eller "bara dekoration") och valfri bildtext. Fristående på sidan eller i en kolumn (`column.accepts` = `["card","image"]`). I en kolumn styr kolumnen bredd och avstånd; på sidan följer bilden sidans ram.
- **Kolumnlistan:** varje modul i en kolumn lindas nu in i ett listobjekt (`li.module-column__item`) av kolumnen, så korten behöver inte vara `li` själva (`element` på kortet är borttaget). Det gör att kort och bilder kan blandas i samma lista med korrekt semantik.
- **Radhöjd** (fältet `layout` på Kolumner): *Linjerade rader* (standard, subgrid, kort på samma rad lika höga) eller *Fri höjd* (varje kort behåller sin egen höjd, kolumnerna delar inga rader). Det är inte "äkta" masonry där moduler flödar till kortaste kolumnen; kolumnerna är fortfarande redaktörens val.
- Bild utan vald bild visar ingenting. En bild utan alt-text och utan "bara dekoration" blir i praktiken dekorativ; fältets hjälptext säger det men det finns ingen tvingande kontroll än.

### Ikoner i banner och CSS-variabler (byggt, ej committat)

- **Ikoner:** Lucide (ISC-licens, licensfilen ligger i `assets/icons/lucide/`) valdes eftersom bilderna är rena SVG utan beroende, ritade för läsbarhet och har ett stort, konsekvent utbud. 18 ikoner är kopierade in (information, varning, stopp, larm, meddelande, klocka, siren, vatten, brand, el, vind, oväder, temperatur, trafik, vägarbete, telefon, säkerhet, faran över). Fler läggs till genom att kopiera SVG-filen och lista den i modulens `module.json`. Ikonerna infogas inline och är alltid dekorativa (`aria-hidden`): betydelsen står i texten (bannern har en dold etikett "Varning:" eller "Notis:").
- **Fältet `icon`** (`app/Fields/IconField.php`, `Theme\Icons`): värdet är ikonens namn, tomt = modulens standard. Redigeraren visar ikonerna som radioknappar med namn och en bock på den valda (inte bara färg). Banner har även `showIcon` (ja/nej).
- **CSS-variabler:** se `docs/CSS-VARIABLER.md`. Heros nederkant är borttagen.

### Ändrat senare (ej committat)

- **Nyhetsknapp:** fältet `archiveLink` är ersatt av `archiveLabel` (bara knapptexten). Knappen leder alltid till inläggssidan (sidan som är inställd som "Inläggssida", annars startsidan). Tom text = ingen knapp.
- **Banner:** tredje typen *Faran över* (grön) med egen färg i Anpassaren (`kriswebb_color_clear`). Färgerna i Anpassaren ligger i ordningen grön, gul, röd.
