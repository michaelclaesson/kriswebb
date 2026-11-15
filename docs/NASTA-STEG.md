# Kriswebb — läge och nästa steg

Vad som är byggt beskrivs i [`README.md`](../README.md) och hur det fungerar i [`DEVELOPMENT.md`](DEVELOPMENT.md). Principerna bakom finns i [`ARKITEKTUR.md`](ARKITEKTUR.md). Det här dokumentet listar bara det som är öppet: kända brister, det som inte är testat och det som är planerat.

Senast uppdaterat 2026-11-15, efter kodgranskningen. Granskningens fullständiga protokoll (fynd, åtgärd och kontroll per punkt) finns i git-historiken: `docs/GRANSKNING.md` i commit `4eac4cf`.

## Arbetsregler

- All kod, alla kommentarer och alla översättningsbara strängar på engelska. Svenska bara i `languages/sv_SE.po` (+ `.mo` med `msgfmt`).
- Standardtexter ska vara helt neutrala, inget om någon viss organisation.
- WCAG är ett krav (offentlig sektor). Inget får bara fungera med hover. Kontrast kontrolleras för alla fyra färglägen.
- Senaste stabila/LTS-versioner, låsta till exakta versioner.
- PHP formateras med Pint (PER). `composer lint` och `npm run lint` ska gå igenom före commit.
- Committa och pusha bara när det är bestämt.
- Sidor och texter som setup skapar är webbplatsinnehåll och får vara svenska, med env-variabler för att åsidosätta.

## Kända brister

- **Inga automatiska tester.** Bara en platshållare i `tests/`. Lämpligast att börja med: `Fields\Sanitize`, `Theme\Colors`/`Palette`, `Editor\PageModules::apply()`, `Modules\Modules::sanitizeBlocks()` och `Theme\Security::policy()`.
- **Ingen CI.** Lint körs för hand.
- **Blockredigeraren kan förstöra behållare.** Modulblocken har ingen egen `edit`, så om en sida med Kolumner öppnas och sparas i blockredigeraren tappas korten. Sådana sidor ska redigeras på sidan. Åtgärd: antingen en `edit` med `InnerBlocks`, eller att blockredigeraren stängs av för modulsidor (se beslut nedan).
- **`locked` skyddar inte mot borttagning i blockredigeraren**, bara i redigeraren på sidan.
- **Dragspelet skriver ut panelens brödtext förbi `$render`.** Repeatern har ingen rendering av underfält, så `accordion/render.php` använder `wp_kses_post()` själv. Värdet är redan sanerat; det är en strukturfråga.
- **Redigerarens gränssnitt är skrivet med `createElement`-anrop**, inte JSX. Det är uppdelat i en fil per del men fortfarande ordrikt.
- **Inställningsdialogen visar "Utkast"** för en privat eller schemalagd sida. Statusen ändras inte längre av misstag, men listan har bara två val.
- **Rubrikordning:** står en hero efter en annan modul med rubrik på en undersida kommer en h2 före sidans h1.
- **Bild utan alt-text** och utan "bara dekoration" blir i praktiken dekorativ. Hjälptexten säger det men inget tvingar.
- **Kort kan inte flyttas mellan kolumner**, bara upp och ned i samma kolumn.
- **Sidfotens texter redigeras i Anpassaren**, inte på sidan. Slide-outerna är alltid ljusa, även i mörkt läge.
- **Sidor är platta:** det finns ingen väljare för föräldrasida i redigeraren.

### Säkerhetsheaders och webperf.se

- `style-src` tillåter `unsafe-inline`: WordPress och modulerna skriver `<style>`-element och kolumnmodulen sätter `--rows` i ett `style`-attribut. Testverktyg kan anmärka på det.
- Inbäddat innehåll från andra sajter (till exempel video) stoppas av policyn tills källan läggs till via filtret `kriswebb_content_security_policy`.
- Inte gjort och utanför repot: `security.txt` (innehållet är sajtägarens), TLS-version, HTTP/2 eller 3 och IPv6 i proxyn framför, e-post-DNS.
- Headers och policy är inte avstämda mot webperf.se:s aktuella regler.

## Inte testat

- Smal skärm (mobil), både publik sida och redigerare.
- Manuell genomgång med tangentbord och skärmläsare. Fokuslogiken är testad med skript.
- `forced-colors` (Windows högkontrast).
- Mörkt läge och högkontrast för nyheter, kolumner och dragspel, samt full och smal bredd för hero och nyheter.
- Fokusramen i sidfot och dragspel med en mörk sekundärfärg.
- Besökarens Content-Security-Policy i en utloggad webbläsare (hashen är kontrollerad, sidan är inte körd).
- Att ta bort en rad i dragspelets redigerare (att flytta en rad är testat).
- Statusändringen i inställningsdialogen för en privat eller schemalagd sida.
- Länkdialogen och inklistring från Word i textredigeraren.
- Författarrollen (ska bara kunna spara utkast) och behörighetsfall via riktiga REST-anrop.

## Nästa steg

1. **Fler moduler:** Status (låst, kritisk), "Vad händer just nu" (senaste inlägg under kris), Kontaktkort. Moduler med egen logik kan få en valfri klass som ärver `Module`; det är inte byggt.
2. **Förinställda lägen** (Ingen kris / Pågående störning / Avslutad) som sätter av/på och ordning med ett klick, samt "återställ till standard".
3. **Mobil och tillgänglighet:** gå igenom listan under "Inte testat".
4. **Tester och CI** (GitHub Actions): lint, tester, temabygge, Docker-bygge.
5. **Automatiska tillgänglighetstester** (axe eller pa11y) mot de fyra färglägena.
6. **Skalet i samma redigerare:** sidfotens texter.
7. **Beslut:** ska fälten kunna redigeras i blockredigeraren, eller ska den stängas av för modulsidor?

## Idéer att ta ställning till senare

- **Statisk ögonblicksbild:** HTML-export vid varje spara på separat hosting, så att sajten lever även om WordPress och databasen är nere. Störst robusthetsvinst för en kriswebb, men ett eget beslut.
- **Auto-uppdatering** via en liten statisk fil med tidsstämpel, i stället för omladdning.
- **HMR** med Vite dev-server (i dag `vite build --watch` och manuell omladdning).
- **Redis** som objektcache om databasen blir en flaskhals. Sidcachen behöver det inte.
- **Visningsinställningarna** ligger som ikonknapp i sidhuvudet. Alternativ: en knapp i sidfoten.

## Bra att känna till

- Setup (`docker/php/setup.sh`) körs vid varje `up` och är idempotent. Startsida, nyhetssida och sidfotsmeny med platshållarsidor skapas bara första gången.
- Prod-imagen bakar in svensk kärnöversättning för den låsta WordPress-versionen. Finns ingen för en ny version misslyckas bygget medvetet.
- TLS terminerar utanför stacken; proxyn ska skicka `X-Forwarded-Proto`. Cachenyckeln och HSTS tar hänsyn till det.
- `supports.autoRegister` (förhandsvisningen i blockredigeraren) är ett instabilt API i WordPress 7.x. Inget annat bygger på det.
- WordPress komponent-CSS sätter `position: relative` på allt med `role="region"`. Dockan är därför ett `<aside>`.
- Ikoner: Lucide (ISC-licens). En ny ikon läggs till genom att kopiera SVG-filen till `assets/icons/lucide/` och lista den i modulens `module.json`.
