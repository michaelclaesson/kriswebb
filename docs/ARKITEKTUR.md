# Kriswebb — arkitekturprinciper (utkast)

Status: utkast efter första bollningen. Avsett som underlag för ett proof of concept som byggs **från ren sida**, utan att återanvända kod från nuvarande tema/plugin.

## 1. Mål

- En kriswebb som är **snabb, robust och enkel att uppdatera under press**.
- Redaktören arbetar **på sidan (frontend)** och ska kunna tända/släcka och sortera moduler utan teknisk kunskap.
- Sidan ska fungera även när kommunens ordinarie webb och system är nere.

## 2. Övergripande struktur

**Fast skal + dynamiska moduler.**

- **Skal:** fast header och footer. Redigerbart: logotyp, bild, texter, menyer, sidfotslänkar. Skalet kan inte släckas eller sorteras.
- **Moduler:** ligger mellan header och footer. Varje modul är en egen, inkapslad behållare. Samma modultyp ska kunna läggas till flera gånger.
- **Per modul:** av/på och sortering. Vissa moduler kan markeras som **låsta** (får inte släckas), t.ex. status och "Har du begränsad tillgång?".
- **Förinställda lägen** (t.ex. Ingen kris / Pågående störning / Avslutad) som sätter av/på och ordning med ett klick.
- Standardordning och "återställ" ska alltid finnas.

## 3. Ett gemensamt fältsystem (kärnprincip)

Fält beskrivs **en gång**, som data, och används av både frontend och backend. Redigeringsförfarandet specificeras aldrig om per modul eller per vy.

- Varje **fälttyp** (text, rik text, länk, telefon, bild, repeterbar lista, tidpunkt, val m.fl.) definierar på ett ställe:
  1. editor (frontend)
  2. kontroll i admin/Gutenberg (härleds ur samma schema)
  3. sanering och validering (alltid på servern)
  4. rendering/formatering
- Att lägga till en fälttyp ska göra den tillgänglig för alla moduler.
- Moduler och skal deklarerar sina fält med fälttyperna. De skriver ingen egen redigeringskod.

## 4. Modulkontrakt

Varje modul ligger i en egen mapp i temat/pluginet och innehåller bara det den behöver, t.ex.:

```
modules/<modulnamn>/
  module.json   namn, ikon, fält (typ, etikett, standardvärde), låst/standard på
  render.php    markup
  style.css     laddas bara när modulen används
```

- **Samma `render.php`** används på publik sida, i frontend-editorn och i förhandsvisning i admin. Förhandsvisningen kan därför aldrig avvika från det besökaren ser.
- En modul får inte ha beroenden till andra moduler.
- Släckta moduler renderas inte och laddar ingen CSS/JS.

## 5. Lagring och sparande

**Beslut:** moduler lagras som **dynamiska block i `post_content`** (server-side rendered, `save` returnerar `null`). Det som sparas är bara blockens avgränsare med attribut som JSON, ingen markup.

- Av/på är ett attribut. Sortering är blockens ordning.
- Revisioner/historik följer med från WordPress (svarar på frågan om att kunna backa under en kris).
- Ändras `render.php` senare uppstår inga "oväntat innehåll"-fel, eftersom ingen markup är lagrad.
- Frontend-editorn läser med `parse_blocks()`, ändrar attribut och sparar med `serialize_blocks()` via ett generiskt REST-anrop (nonce, behörighetskontroll).
- **Servern sanerar varje värde enligt schemat**, oavsett om sparningen kommer från frontend eller Gutenberg. Typkontrollen i WordPress räcker inte.
- Samtidig redigering: versionskontroll ("spara bara om sidan inte ändrats sedan du läste den"), helst ett block i taget.
- Skalets inställningar följer samma fältsystem och sparas på motsvarande sätt.

## 6. Redigering: frontend först, Gutenberg för förhandsvisning och ordning

**Beslut för v1:**

- **All fältredigering sker i frontend-editorn** (slide-out/dialog), inklusive repeaters, bilder och ikoner. Webben används sällan och ska vara enkel att redigera där.
- **Gutenberg visar och sorterar, men redigerar inte fälten.** Blocken registreras med `supports.autoRegister` så att de får serverrenderad förhandsvisning i editorn utan egen JS. Där kan man flytta, ta bort och lägga till moduler. Fälten redigeras på sidan (hjälptext/länk "Redigera på sidan").
- Blocken bör låsas i Gutenberg så att fältinnehållet inte ändras där. Beteendet måste verifieras i PoC.
- **Sidopanel i Gutenberg (InspectorControls) kan komma senare** om behov visar sig. Idén är då att dela fältkomponenter (React, `@wordpress/components`) mellan frontend och Gutenberg, så att en fälttyp bara har en editorimplementation. Att `wp-components` fungerar på framsidan är oprövat och ska testas tidigt.
- Notering: `autoRegister` finns i WordPress 7.x men är markerat som privat/instabilt (`__unstableAutoRegisterBlocks`). Auto-genererade kontroller stöder bara `string`, `number`, `integer`, `boolean`, inte arrayer/objekt. Lås WordPress-versionen via Docker-imagen och bygg inget som inte går att byta ut.
- Ingen beroende av ACF eller annan licensierad fältlösning (kostnad). Fältsystemet byggs själva. (ACF:s egen blocksidopanel bygger på ACF:s egna fältsystem och kan inte återanvändas utan ACF.)

## 7. Prestanda och cache

- Publika besökare ska aldrig behöva nå PHP/databas: **fullsidescache** (nginx/CDN), rensas vid spara och byggs om direkt.
- **Ingen användarspecifik utdata** i publik HTML (inga nonces, redigeringsknappar eller inloggningsstatus). Redigeringslagret laddas bara för inloggade.
- "Uppdaterad kl." kommer från sparad tidpunkt, inte "nu".
- **Auto-uppdatering** via en liten statisk fil (t.ex. `status.json` med tidsstämpel), inte omladdning av hela sidan.
- `stale-if-error` / `stale-while-revalidate` på CDN.
- Lätt sida: inline kritisk CSS, modul-CSS bara vid behov, lokala typsnitt, inga externa CDN:er, inga tunga skript.
- Att överväga: **statisk ögonblicksbild** (HTML-export vid varje spara) på separat hosting, så att publika sidan inte beror på att WordPress och databasen lever.

## 8. Säkerhet (principer att föra över)

- Behörighetskontroll per åtgärd (capabilities), nonce på alla skrivande anrop.
- Tillåtlista och sanering styrs av schemat, inte av spridda listor i koden.
- Externa länkar får `rel="noopener"`/motsvarande automatiskt.
- Ingen filredigering i admin, 2FA för redaktörer, brandvägg och backup (se `docs/PRODUCTION.md`).

## 9. Docker och driftsättning

- **Installation och drift sker med Docker.**
- Bara det vi äger ligger i git (tema, plugin, konfiguration). WordPress-kärnan kommer från officiell image, inte incheckad i webbroten.
- `docker-compose` för utveckling (WordPress, databas, gärna cachelager så att cachemodellen kan testas lokalt).
- Produktionsimage som bygger ihop kärna, tema och plugin. Konfiguration (nycklar, salter, databas, URL) via miljövariabler och secrets, **aldrig incheckad `wp-config.php`**.
- Volymer för uploads och databas. Startskript som installerar och aktiverar tema/plugin automatiskt, så att installation blir ett kommando.

## 10. Arbetssätt

- **Börja om från ren sida.** Nuvarande tema/plugin är referens för design, texter och lärdomar, inte kod att återanvända.
- Bygg ett litet PoC: skal, tre moduler (Status, "Vad händer just nu", Kontaktkort), ~5 fälttyper, av/på och sortering, generisk sparväg, cachad publik sida, Docker-miljö.
- Håll varje del liten och förklarbar. Hellre färre fälttyper och moduler som fungerar än många som delvis gör det.

## 11. Öppna frågor

- ~~Var lagras modullistan?~~ Avgjort: dynamiska block i `post_content` (se avsnitt 5).
- ~~Hur låser vi blocken i Gutenberg, och hur beter sig block utan egen `edit`?~~ Avgjort: `autoRegister` ger en förhandsvisning som inte går att redigera; de automatiska sidopanelskontrollerna stängs av för allt utom av/på. Se `docs/NASTA-STEG.md`.
- ~~Fungerar `@wordpress/components` och mediaväljaren på framsidan?~~ Ja, verifierat. Editorn byggs med dem.
- ~~Överlever blockens JSON-attribut `wp_kses`?~~ Ja, men `&` blir `&amp;`; fältsaneringen avkodar först.
- ~~Vilken ram för frontend-editorn?~~ Avgjort: React och komponenterna som följer med WordPress (`wp.element`, `wp.components`), laddas bara för inloggade redaktörer.
- Hur ser flerspråkighet och tillgänglighetskrav (WCAG) ut för editorn?
- Statisk ögonblicksbild: byggsteg i samma container eller separat tjänst?
- Behövs flera sidor med moduler, eller bara startsidan?
- Hur hanteras historik/revisioner av modulinnehåll, så att man kan backa under en kris?
