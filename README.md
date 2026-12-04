# Standard Silverstripe Template
with Vite, SCSS and more

## Requirements
- PHP 8.4 (or DDEV, see `.ddev/config.yaml`)
- Node.js 20.19+ / 22+ (required by Vite 8)

## Installation
1. Clone this repo
2. Change `.env.example` to `.env` and change the values to your needs
3. Run `yarn`
4. Run `composer install`
5. Run `yarn dev` to start the dev server

With DDEV, `ddev start` runs `yarn`, `yarn build`, `composer install` and `sake dev/build` automatically.

## Creative Lighthouse: Struktur

```
/              LandingPage  – Auswahl zwischen den Bereichen
/collective    AreaPage (Theme "collective") → Unterseiten erben Farben, Logo und Menü
/verein        AreaPage (Theme "verein")
```

- Grundstruktur mit Beispielinhalten anlegen: `ddev exec sake tasks:setup-areas` (`--reset` legt sie neu an, nur für die Entwicklung)
- Der Umschalter in der Menüleiste verlinkt auf die gleichnamige Seite im anderen Bereich (z. B. `/collective/team` → `/verein/team`), sonst auf die Bereichs-Startseite.
- Jeder Elemental-Block hat den Tab **Gestaltung**: Hintergrund, Scroll-Animation, Partikel.

### Frontend (`app/client/src`)
- `js/core/` – globale Effekte über data-Attribute: `data-animate`, `data-reveal`, `data-split`, `data-parallax`, `data-float`, `data-magnetic`, `data-tilt`
- `js/modules/` – Komponenten, die per `data-module="name"` nur bei Bedarf geladen werden (z. B. `particles`)
- Animationen: [Motion](https://motion.dev), Smooth Scroll: [Lenis](https://lenis.darkroom.engineering), Seitenwechsel: Cross-Document View Transitions
- `prefers-reduced-motion` wird überall respektiert

### Seitenwechsel (View Transitions)

Logik in `app/templates/Includes/ViewTransitionScript.ss`, Animationen in `app/client/src/scss/motion.scss`.

- Menüleiste, Logo, Umschalter und der aktive Menü-Unterstrich bleiben stehen bzw. gleiten an ihre neue Position, der Inhalt gleitet hinein (zurück: umgekehrt).
- Bereichswechsel über den Umschalter: Kreis aus dem Klickpunkt, Logo morpht (Strahlen ↔ Kreise).
- „Karte wird zur Seite“: `data-vt-morph` an eine Karte, die einen Link enthält (oder selbst ein Link ist), `data-vt-morph-target` an das Element der Zielseite (der erste Hero hat es schon). Funktioniert vor und zurück. Genutzt von den Portalen der Landingpage, Teaser-Karten mit Button und dem Portfolio (Kachelbild → großes Projektbild).

### Portfolio

```
/verein/projekte                         ProjectsPage – Blöcke (Hero) + Masonry mit Filtern
/verein/projekte/ottos-halloweenhaus     Projekt (App\Models\Project), ProjectsPageController::show
```

- Einträge pflegen: linke Leiste **Portfolio → Einträge** (beide Bereiche, Spalte „Bereich“; das Feld „Bereich“ legt fest, in welchem Portfolio ein Eintrag erscheint). Pflicht: Bereich, Titel, Beschreibung. Ohne Titelbild erscheint ein Platzhalter in den Farben des Bereichs (Ordner „Portfolio/Platzhalter“). Jeder Eintrag wird einzeln veröffentlicht.
- Felder (angelehnt an MuchowMedia und Music and Light Ahrensburg): Untertitel, Status, Datum/Uhrzeit (Beginn/Ende) oder Zeitraum als Text, Kunde/Veranstalter/Partner mit Website, Ort, Kategorien, Galerie, Video (YouTube/Vimeo, lädt erst nach Klick), Links, „Hervorheben“ (doppelt breite Kachel).
- Status: „Geplant“ wird am Termin automatisch „Läuft gerade“ und danach „Abgeschlossen“ (`Project::getEffectiveStatus`, kein Cronjob nötig).
- Slugs werden aus dem Titel erzeugt (ä → ae, & → und), sind pro Übersicht eindeutig und im CMS änderbar.
- Beteiligte: **Mitglieder des Kollektivs** (Firmen mit Logo, öffentlich als „Umgesetzt von“, nur im Collective auswählbar), **Teammitglieder** (derzeit nur intern; Vor-/Nachname, eigene Rolle je Bereich, mehrere Firmen im Kollektiv, Einstellung „öffentlich als ganzer Name / nur Vorname / kein Name“ → `TeamMember::getPublicName`), **externe Beteiligte**. Gepflegt unter „Kollektiv & Team“ bzw. „Portfolio“ (Kategorien) in der linken CMS-Leiste.
- Logos auf den Vorschaubildern: Mitglieder des Kollektivs unten rechts in Weiß (Feld „Logo in Weiß“, sonst wird das normale Logo per CSS weiß gefärbt), optionales Projektlogo unten links.
- Übersicht: Filter nach Status, Kategorie und beteiligtem Mitglied sowie Suche (alles in der URL, z. B. `?status=upcoming&kategorie=musikvideo&mitglied=muchowmedia&suche=konzert`). Filterwechsel als View Transition, die Suche schaltet beim Tippen direkt um. Durchsucht werden Titel, Untertitel, Kunde, Ort, Datum, Kategorien, Beteiligte und der Anfang der Beschreibung (`Project::getSearchText`). Masonry: `js/modules/masonry.js` (auch für Galerie und „Weitere Projekte“).
- Beispiel-Einträge mit Platzhalterbildern: `ddev exec sake tasks:setup-areas --demo-projects` (nur wenn ein Portfolio noch leer ist).

### Datenpflege mit Claude (MCP-Server)

`POST /_mcp` ist ein MCP-Server (`app/src/Mcp/`), mit dem Claude Inhalte von anderen Websites übernehmen kann – z. B. „Übernimm die Projekte von muchowmedia.de ins Collective-Portfolio“.

- Werkzeuge: `get_overview`, `read_webpage` (Text, Bilder in voller Größe, Videos, strukturierte Daten, Links), `list_projects`, `get_project`, `save_project`, `save_team_member`, `save_collective_member`.
- Portfolio-Einträge werden als **Entwurf** gespeichert und erst mit `publish: true` veröffentlicht. Bilder lädt der Server selbst per URL (gleiche Bilder werden wiederverwendet), fehlende Kategorien und externe Beteiligte werden angelegt, doppelte Einträge abgelehnt. Gelöscht wird nichts.
- Zugriff nur mit Token: Administratoren erzeugen ihn im CMS unter **Claude-Zugang** (`App\Admin\McpAdmin`; wird einmal angezeigt, gespeichert wird nur der Hash, ein neuer ersetzt den alten, „Token widerrufen“ sperrt den Zugang). Zusätzlich gilt ein `CL_MCP_TOKEN` aus der `.env` (praktisch lokal). Ohne beides antwortet `/_mcp` mit 404. Abgerufen werden nur öffentliche http(s)-Adressen.
- In Claude Code einrichten: Den fertigen Befehl zeigt „Claude-Zugang“ nach dem Erzeugen an (`claude mcp add --transport http --scope local creative-lighthouse <Adresse>/_mcp --header "Authorization: Bearer <Token>"`). Der Token bleibt in der persönlichen Konfiguration, nicht im Repo.

## Deployment
Jeder Push auf `main` wird per GitHub Action (`.github/workflows/deploy.yml`) auf den Server gespielt:
Frontend bauen → per rsync hochladen → `composer install --no-dev` → `sake dev/build flush=all`.
Manuell startbar unter Actions → „Deploy to Server“ → „Run workflow“.

- SSH-Schlüssel: Organisations-Secret `DEPLOY_KEY`; Server und Zielordner stehen oben im Workflow (`DEPLOY_HOST`, `DEPLOY_PATH`).
- Nicht überschrieben werden `.env`, `public/assets/` (Uploads aus dem CMS) und `vendor/` (wird per composer aktualisiert).
- Beta: Unter Settings ist „Vor Suchmaschinen verbergen“ angehakt (meta robots + Header `X-Robots-Tag: noindex, nofollow`, `App\Extensions\SiteConfigExtension`). Zum Start den Haken entfernen.
- Einmalig auf dem Server: Zielordner mit `.env` anlegen (`SS_ENVIRONMENT_TYPE="live"`, Datenbank, `SS_BASE_URL`) und die Domain auf `<Zielordner>/public` zeigen lassen.

## Build
Run `yarn build` to build the project. The build artifacts will be stored in the `dist/` directory.

## Credits
- [Silverstripe](https://silverstripe.org/)
- [Vite](https://vitejs.dev/)

## Installed Modules
- [silverstripe/recipe-cms](https://github.com/silverstripe/recipe-cms) (Silverstripe CMS 6)
- [dnadesign/silverstripe-elemental](https://github.com/silverstripe/silverstripe-elemental)
- [silverstripe/linkfield](https://github.com/silverstripe/silverstripe-linkfield)
- [symbiote/silverstripe-gridfieldextensions](https://github.com/symbiote/silverstripe-gridfieldextensions)
- [silverstripe/display-logic](https://github.com/silverstripe/silverstripe-display-logic) – CMS-Felder abhängig von anderen ein-/ausblenden (`->displayIf('Feld')->isChecked()->end()`). Ergänzung für Datums-/Zeitfelder: `app/client/admin/display-logic-dates.js`
- [atwx/silverstripe-vitehelper](https://github.com/atwx/silverstripe-vitehelper)
- [atwx/silverstripe-projectinfo](https://github.com/atwx/silverstripe-projectinfo)
- [stevenpaw/silverstripe-cms-backend-theme](https://github.com/StevenPaw/silverstripe-cms-backend-theme) – CMS theme, configured in `app/_config/cmstheme.yml`
- [stevenpaw/stevens-silverstripe-icons](https://github.com/StevenPaw/stevens-silverstripe-icons) – icons for elements, pages and admins (`sp-icon-*`)

### Dev tools
- `composer lint` / `composer fix` – PHP_CodeSniffer
- `composer phpstan` – PHPStan with silverstan
- `composer rector` / `composer rector-dry` – Rector with Silverstripe rules
- silverleague/ideannotator – generates DataObject docblocks on dev/build

## Recommended Modules
| Module                                              | Description                                                     |
|--|--|
| undefinedoffset/sortablegridfield                   | A GridField extension for sortable GridFields                   |
| colymba/gridfield-bulk-editing-tools                | A Gridfield extension to allow bulk editing tools               |
| jonom/focuspoint                                    | A Image Extension to scale images into focus point based crops  |
| symbiote/silverstripe-grouped-cms-menu              | Group CMS menu items into a nested menu structure               |
| purplespider/silverstripe-basic-gallery-extension   | A simple gallery module for uploading many images to a page     |
